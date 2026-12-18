<?php

namespace App\Services\DispoOrder;

use App\Enums\DispoOrderStatus;
use App\Enums\Role;
use App\Exceptions\DispoOrderConflictException;
use App\Models\DispoOrder;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Crm\CrmOrderHeaderBinder;
use App\Support\DispoOrder\OperationalCampaignPeriodContract;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Atomare Aktualisierung operativer Dispo-Kopfdaten (PO-CALC-DISPO-UX-1 / PR3+PR5).
 *
 * Kunde (DISPO-01, PO 08.12.2026 überschreibt PO-UX-06): fehlender Kunde darf
 * nachgetragen, ein Freitextkunde per bewusster Auswahl einem bestehenden CRM-Account
 * zugeordnet werden; ein CRM-gebundener Kunde bleibt unveränderlich.
 * Die Quellkalkulation wird nie angefasst.
 * CRM-Agentur-/RE-Regeln über {@see CrmOrderHeaderBinder}
 * mit Dispo-Semantik: RE darf im Draft null bleiben (kein stilles customer-Default).
 * Operativer Kampagnenzeitraum: atomare Paar-Einheit (PO-PR5-01…06).
 *
 * Mediaberater (DISPO-02/03): `advisor_id`/`advisor_name` getrennt von
 * `created_by_id` (Ersteller des Dispoauftrags, unveränderlich). Berechtigungen hängen an
 * `created_by_id`/Rolle, nicht am Mediaberater.
 */
final class DispoOrderHeaderUpdateService
{
    private const CUSTOMER_KEYS = [
        'customer_name',
        'customer_account_id',
        'customer_create_provisional',
        'ensure_provisional_customer',
        'customer_billing_email',
        'customer_matching_domain',
    ];

    private const CUSTOMER_STATE_NONE = 'none';

    private const CUSTOMER_STATE_FREITEXT = 'freitext';

    private const CUSTOMER_STATE_BOUND = 'bound';

    public const CUSTOMER_ASSIGN_SET_MISSING = 'set_missing';

    public const CUSTOMER_ASSIGN_FREITEXT_TO_CRM = 'freitext_to_crm';

    public function __construct(
        private readonly CrmOrderHeaderBinder $crmHeaders,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function update(
        DispoOrder $order,
        User $user,
        int $expectedLockVersion,
        array $payload,
    ): DispoOrder {
        return DB::transaction(function () use ($order, $user, $expectedLockVersion, $payload): DispoOrder {
            $locked = DispoOrder::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->lock_version !== $expectedLockVersion) {
                throw new DispoOrderConflictException(
                    'Der Dispoauftrag wurde zwischenzeitlich geändert. Bitte die Seite neu laden.',
                );
            }

            if ($locked->status !== DispoOrderStatus::Draft) {
                throw ValidationException::withMessages([
                    'status' => 'Nur Entwürfe können bearbeitet werden.',
                ]);
            }

            $before = $this->snapshotForAudit($locked);

            // DISPO-CUSTOMER-01: fehlenden Kunden nachtragen bzw. Freitextkunden einem
            // CRM-Account zuordnen; ein CRM-gebundener Kunde bleibt unveränderlich.
            $customerState = $this->customerState($locked);
            $customerSent = array_intersect_key($payload, array_flip(self::CUSTOMER_KEYS)) !== [];
            $customerAssignment = $customerSent
                ? $this->assertCustomerAssignmentAllowed($customerState, $payload)
                : null;
            if (! $customerSent) {
                $payload = array_diff_key($payload, array_flip(self::CUSTOMER_KEYS));
            }

            // DISPO-ADVISOR-01: Mediaberater getrennt vom Ersteller.
            if (array_key_exists('advisor_id', $payload)) {
                $this->applyAdvisor($locked, (int) $payload['advisor_id']);
            }
            unset($payload['advisor_id']);

            $briefingProvided = array_key_exists('briefing', $payload);
            $briefingRaw = $briefingProvided ? $payload['briefing'] : $locked->briefing;
            unset($payload['briefing']);

            $campaignProvided = array_key_exists('campaign', $payload);
            $campaignRaw = $campaignProvided ? $payload['campaign'] : $locked->campaign;
            unset($payload['campaign']);

            $productTitleProvided = array_key_exists('product_title', $payload);
            $productTitleRaw = $productTitleProvided ? $payload['product_title'] : $locked->product_title;
            unset($payload['product_title']);

            // DISPO-UX-02 / REV-04: Gesamtkampagnenzeitraum nur aus Positionszeiträumen.
            // Unabhängige Header-Setzung wird abgelehnt; fehlende Keys = Preserve (Historie).
            $periodStartProvided = array_key_exists(OperationalCampaignPeriodContract::START_KEY, $payload);
            $periodEndProvided = array_key_exists(OperationalCampaignPeriodContract::END_KEY, $payload);
            if ($periodStartProvided || $periodEndProvided) {
                unset(
                    $payload[OperationalCampaignPeriodContract::START_KEY],
                    $payload[OperationalCampaignPeriodContract::END_KEY],
                );

                throw ValidationException::withMessages([
                    OperationalCampaignPeriodContract::START_KEY => 'Der Kampagnenzeitraum wird ausschließlich aus den Positionszeiträumen abgeleitet und kann nicht unabhängig gesetzt werden.',
                    OperationalCampaignPeriodContract::END_KEY => 'Der Kampagnenzeitraum wird ausschließlich aus den Positionszeiträumen abgeleitet und kann nicht unabhängig gesetzt werden.',
                ]);
            }

            // Agentur immer als „touched“ behandeln, wenn Agency-Keys fehlen:
            // Frontend sendet stets den vollständigen Agentur-Zustand.
            if (! $this->agencyTouched($payload)) {
                $payload['agency_name'] = $locked->agency_name;
                $payload['agency_account_id'] = $locked->agency_account_id;
            }

            if (! array_key_exists('invoice_recipient', $payload)) {
                $payload['invoice_recipient'] = $locked->invoice_recipient?->value;
            }

            $crm = $this->crmHeaders->resolveForCalculation(
                $payload,
                $user,
                allowFreitextProvisional: true,
                existing: $locked,
                allowUnsetInvoiceRecipient: true,
            );

            if ($customerAssignment !== null) {
                $locked->customer_name = $crm['customer_name'];
                $locked->customer_account_id = $crm['customer_account_id'];
                $locked->customer_version_id = $crm['customer_version_id'];
                $locked->customer_meridian_number = $crm['customer_meridian_number'];
                $locked->customer_salesforce_account_id = $crm['customer_salesforce_account_id'];
            }

            $locked->agency_name = $crm['agency_name'];
            $locked->agency_account_id = $crm['agency_account_id'];
            $locked->agency_version_id = $crm['agency_version_id'];
            $locked->agency_meridian_number = $crm['agency_meridian_number'];
            $locked->agency_salesforce_account_id = $crm['agency_salesforce_account_id'];
            $locked->invoice_recipient = $crm['invoice_recipient'];

            if ($briefingProvided) {
                $locked->briefing = $this->normalizeBriefing($briefingRaw);
            }

            if ($campaignProvided) {
                $locked->campaign = $this->normalizeBriefing($campaignRaw);
            }

            if ($productTitleProvided) {
                $locked->product_title = $this->normalizeBriefing($productTitleRaw);
            }

            if (! $locked->isDirty()) {
                return $this->reload($locked);
            }

            $locked->lock_version = $locked->lock_version + 1;
            $locked->save();

            $fresh = $this->reload($locked);
            $after = $this->snapshotForAudit($fresh);

            $this->audit->record(
                $fresh,
                'dispo_order.header_updated',
                $user,
                array_merge($before, ['lock_version' => $expectedLockVersion]),
                array_merge(
                    $after,
                    ['lock_version' => $fresh->lock_version],
                    $customerAssignment !== null ? ['customer_assignment' => $customerAssignment] : [],
                ),
            );

            return $fresh;
        });
    }

    /**
     * Aktive, als Mediaberater geeignete Nutzer; ein bereits zugeordneter, inzwischen
     * inaktiver/ungeeigneter Berater bleibt als historischer Eintrag sichtbar.
     *
     * @return list<array{id: int, name: string}>
     */
    public function advisorOptions(?int $currentAdvisorId = null): array
    {
        $users = User::query()
            ->where('is_active', true)
            ->whereIn('role', self::advisorRoleValues())
            ->orderBy('name')
            ->get(['id', 'name']);

        $options = $users->map(fn (User $user): array => [
            'id' => (int) $user->id,
            'name' => $user->name,
        ])->values()->all();

        // Bestehenden (ggf. inzwischen inaktiven) Berater sichtbar halten.
        if ($currentAdvisorId !== null && $users->doesntContain('id', $currentAdvisorId)) {
            $current = User::query()->find($currentAdvisorId, ['id', 'name']);
            if ($current !== null) {
                $options[] = ['id' => (int) $current->id, 'name' => $current->name.' (inaktiv/nicht mehr geeignet)'];
            }
        }

        return array_values($options);
    }

    /**
     * DISPO-03: Vertrieb, Geschäftsführung/Management, Admin, Produktmanagement – nicht Disposition.
     *
     * @return list<string>
     */
    private static function advisorRoleValues(): array
    {
        return [
            Role::Sales->value,
            Role::Management->value,
            Role::Admin->value,
            Role::ProductManagement->value,
        ];
    }

    private function applyAdvisor(DispoOrder $order, int $advisorId): void
    {
        if ($order->advisor_id !== null && (int) $order->advisor_id === $advisorId) {
            return;
        }

        $advisor = User::query()
            ->whereKey($advisorId)
            ->where('is_active', true)
            ->whereIn('role', self::advisorRoleValues())
            ->first();

        if ($advisor === null) {
            throw ValidationException::withMessages([
                'advisor_id' => 'Der gewählte Mediaberater ist nicht aktiv oder nicht geeignet.',
            ]);
        }

        // created_by_id bleibt unverändert (Ersteller = unveränderliche Historie).
        $order->advisor_id = $advisor->id;
        $order->advisor_name = $advisor->name;
    }

    private function customerState(DispoOrder $order): string
    {
        if ($order->customer_account_id !== null) {
            return self::CUSTOMER_STATE_BOUND;
        }

        return $order->customer_name !== null && trim($order->customer_name) !== ''
            ? self::CUSTOMER_STATE_FREITEXT
            : self::CUSTOMER_STATE_NONE;
    }

    /**
     * Freitextkunden nur per bewusster Auswahl eines bestehenden CRM-Accounts zuordnen
     * (kein Namensmatch, kein neues Provisorium); gebundene Kunden nie austauschen.
     *
     * @param  array<string, mixed>  $payload
     */
    private function assertCustomerAssignmentAllowed(string $state, array $payload): string
    {
        if ($state === self::CUSTOMER_STATE_BOUND) {
            throw ValidationException::withMessages([
                'customer_name' => 'Der Kunde kann im Dispoauftrag nicht geändert werden.',
            ]);
        }

        if ($state === self::CUSTOMER_STATE_NONE) {
            return self::CUSTOMER_ASSIGN_SET_MISSING;
        }

        $accountId = $payload['customer_account_id'] ?? null;
        $wantsProvisional = ! empty($payload['customer_create_provisional'])
            || ! empty($payload['ensure_provisional_customer']);
        if ($accountId === null || $accountId === '' || $wantsProvisional) {
            throw ValidationException::withMessages([
                'customer_account_id' => 'Bitte für den Freitextkunden einen bestehenden CRM-Account auswählen.',
            ]);
        }

        return self::CUSTOMER_ASSIGN_FREITEXT_TO_CRM;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function agencyTouched(array $payload): bool
    {
        foreach ([
            'agency_account_id',
            'agency_name',
            'agency_create_provisional',
            'ensure_provisional_agency',
        ] as $key) {
            if (array_key_exists($key, $payload)) {
                return true;
            }
        }

        return false;
    }

    private function normalizeBriefing(mixed $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $text = is_string($raw) ? $raw : (string) $raw;
        $trimmed = trim($text);

        return $trimmed === '' ? null : $text;
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshotForAudit(DispoOrder $order): array
    {
        return [
            'agency_name' => $order->agency_name,
            'agency_account_id' => $order->agency_account_id,
            'agency_version_id' => $order->agency_version_id,
            'agency_meridian_number' => $order->agency_meridian_number,
            'agency_salesforce_account_id' => $order->agency_salesforce_account_id,
            'invoice_recipient' => $order->invoice_recipient?->value,
            'briefing' => $order->briefing,
            'campaign' => $order->campaign,
            'product_title' => $order->product_title,
            'operational_campaign_starts_on' => OperationalCampaignPeriodContract::dateToIso(
                $order->operational_campaign_starts_on,
            ),
            'operational_campaign_ends_on' => OperationalCampaignPeriodContract::dateToIso(
                $order->operational_campaign_ends_on,
            ),
            'customer_name' => $order->customer_name,
            'customer_account_id' => $order->customer_account_id,
            'customer_version_id' => $order->customer_version_id,
            'advisor_id' => $order->advisor_id,
            'advisor_name' => $order->advisor_name,
            'created_by_id' => $order->created_by_id,
        ];
    }

    private function reload(DispoOrder $order): DispoOrder
    {
        $order->refresh();
        $order->load([
            'positions',
            'creator',
            'advisor',
            'calculation',
            'approvalRequests',
            'pendingApprovalRequest',
            'latestApprovalRequest',
        ]);

        return $order;
    }
}
