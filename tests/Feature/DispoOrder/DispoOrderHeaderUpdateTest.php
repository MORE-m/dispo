<?php

namespace Tests\Feature\DispoOrder;

use App\Enums\DispoOrderStatus;
use App\Enums\InvoiceRecipient;
use App\Enums\Role;
use App\Models\AuditEvent;
use App\Models\Calculation;
use App\Models\CrmAccount;
use App\Models\DispoOrder;
use App\Models\User;
use App\Services\DispoOrder\DispoOrderWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesSavedCalculation;
use Tests\Concerns\CreatesSpotClassicCatalog;
use Tests\Concerns\EnsuresCustomerConfirmationException;
use Tests\TestCase;

class DispoOrderHeaderUpdateTest extends TestCase
{
    use CreatesSavedCalculation;
    use CreatesSpotClassicCatalog;
    use EnsuresCustomerConfirmationException;
    use RefreshDatabase;

    /**
     * @return array{calculation: Calculation, order: DispoOrder, creator: User}
     */
    private function draftOrder(?User $creator = null): array
    {
        $catalog = $this->createSpotClassicCatalog();
        $creator ??= User::factory()->role(Role::Sales)->create();
        $calculation = $this->createSavedCalculation(
            $catalog,
            [['inventory_id' => $catalog['hamburg']->id]],
            $creator,
        );

        $this->actingAs($creator)->post(route('dispo-orders.store', $calculation), [
            'position_ids' => $calculation->positions()->pluck('id')->all(),
        ])->assertRedirect();

        return [
            'calculation' => $calculation->fresh(),
            'order' => DispoOrder::query()->latest('id')->firstOrFail(),
            'creator' => $creator,
        ];
    }

    public function test_sales_can_set_agency_invoice_recipient_and_briefing(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrder();
        $agency = CrmAccount::query()->where('type', 'agency')->firstOrFail();

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'agency_name' => $agency->currentVersion?->name ?? 'Agentur',
            'agency_account_id' => $agency->id,
            'invoice_recipient' => 'agency',
            'briefing' => 'Operatives Briefing',
        ])->assertRedirect(route('dispo-orders.show', $order));

        $order->refresh();
        $this->assertSame($agency->id, $order->agency_account_id);
        $this->assertSame(InvoiceRecipient::Agency, $order->invoice_recipient);
        $this->assertSame('Operatives Briefing', $order->briefing);
        $this->assertSame(2, $order->lock_version);
    }

    public function test_draft_allows_null_invoice_recipient(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrder();

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'agency_name' => $order->agency_name,
            'agency_account_id' => $order->agency_account_id,
            'invoice_recipient' => null,
            'briefing' => $order->briefing,
        ])->assertRedirect();

        $order->refresh();
        $this->assertNull($order->invoice_recipient);
    }

    public function test_sales_can_create_provisional_agency_via_header(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrder();
        $before = CrmAccount::query()->count();
        $name = 'PR3 Provisional Agentur '.uniqid('', true);

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'agency_name' => $name,
            'agency_account_id' => null,
            'invoice_recipient' => 'agency',
            'briefing' => null,
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame($before + 1, CrmAccount::query()->count());
        $this->assertNotNull($order->agency_account_id);
        $account = CrmAccount::query()->findOrFail($order->agency_account_id);
        $this->assertTrue($account->is_provisional);
        $this->assertSame($name, $order->agency_name);
        $this->assertSame(InvoiceRecipient::Agency, $order->invoice_recipient);

        // Wiederholtes Speichern darf keinen zweiten Provisional anlegen.
        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'agency_name' => $name,
            'agency_account_id' => $order->agency_account_id,
            'invoice_recipient' => 'agency',
            'briefing' => null,
        ])->assertRedirect();
        $this->assertSame($before + 1, CrmAccount::query()->count());
    }

    public function test_clearing_agency_with_agency_recipient_sets_recipient_null(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrder();
        $agency = CrmAccount::query()->where('type', 'agency')->firstOrFail();

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'agency_name' => $agency->currentVersion?->name ?? 'Agentur',
            'agency_account_id' => $agency->id,
            'invoice_recipient' => 'agency',
            'briefing' => null,
        ])->assertRedirect();

        $order->refresh();
        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'agency_name' => null,
            'agency_account_id' => null,
            'invoice_recipient' => null,
            'briefing' => null,
        ])->assertRedirect();

        $order->refresh();
        $this->assertNull($order->agency_account_id);
        $this->assertNull($order->agency_name);
        $this->assertNull($order->agency_version_id);
        $this->assertNull($order->agency_meridian_number);
        $this->assertNull($order->agency_salesforce_account_id);
        $this->assertNull($order->invoice_recipient);
        $this->assertNotNull($order->customer_account_id);
    }

    public function test_clearing_agency_keeps_customer_invoice_recipient(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrder();
        $this->assertSame(InvoiceRecipient::Customer, $order->invoice_recipient);

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'agency_name' => null,
            'agency_account_id' => null,
            'invoice_recipient' => 'customer',
            'briefing' => null,
        ])->assertRedirect();

        $order->refresh();
        $this->assertNull($order->agency_account_id);
        $this->assertSame(InvoiceRecipient::Customer, $order->invoice_recipient);
    }

    public function test_agency_recipient_without_agency_is_rejected(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrder();

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'agency_name' => null,
            'agency_account_id' => null,
            'invoice_recipient' => 'agency',
            'briefing' => null,
        ])->assertSessionHasErrors('invoice_recipient');
    }

    public function test_customer_cannot_be_changed_via_header_update(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrder();
        $originalCustomer = $order->customer_name;

        $this->actingAs($creator)->from(route('dispo-orders.show', $order))
            ->patch(route('dispo-orders.update-header', $order), [
                'lock_version' => $order->lock_version,
                'customer_name' => 'Hacker GmbH',
                'customer_account_id' => null,
                'agency_name' => $order->agency_name,
                'agency_account_id' => $order->agency_account_id,
                'invoice_recipient' => 'customer',
                'briefing' => null,
            ])->assertSessionHasErrors('customer_name');

        $order->refresh();
        $this->assertSame($originalCustomer, $order->customer_name);
    }

    public function test_disposition_cannot_update_header(): void
    {
        ['order' => $order] = $this->draftOrder();
        $disposition = User::factory()->role(Role::Disposition)->create();

        $this->actingAs($disposition)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'agency_name' => null,
            'agency_account_id' => null,
            'invoice_recipient' => null,
            'briefing' => 'x',
        ])->assertForbidden();
    }

    public function test_non_draft_status_rejects_header_update(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrder();
        $order = $this->seedCustomerConfirmationException($order, $creator);

        $this->actingAs($creator)->postJson(route('dispo-orders.submit', $order), [
            'lock_version' => $order->lock_version,
        ])->assertOk();

        $order->refresh();
        $this->assertSame(DispoOrderStatus::AwaitingSalesApproval, $order->status);

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'agency_name' => $order->agency_name,
            'agency_account_id' => $order->agency_account_id,
            'invoice_recipient' => 'customer',
            'briefing' => 'blocked',
        ])->assertForbidden();
    }

    public function test_approval_rejected_rejects_in_place_header_update(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrder();
        $order->status = DispoOrderStatus::ApprovalRejected;
        $order->save();

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'agency_name' => $order->agency_name,
            'agency_account_id' => $order->agency_account_id,
            'invoice_recipient' => 'customer',
            'briefing' => 'blocked',
        ])->assertForbidden();
    }

    public function test_stale_lock_version_conflicts(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrder();

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version + 5,
            'agency_name' => $order->agency_name,
            'agency_account_id' => $order->agency_account_id,
            'invoice_recipient' => 'customer',
            'briefing' => 'x',
        ])->assertStatus(409);
    }

    public function test_submit_requires_invoice_recipient(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrder();
        $order = $this->seedCustomerConfirmationException($order, $creator);

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'agency_name' => $order->agency_name,
            'agency_account_id' => $order->agency_account_id,
            'invoice_recipient' => null,
            'briefing' => null,
        ])->assertRedirect();

        $order->refresh();
        $this->actingAs($creator)->postJson(route('dispo-orders.submit', $order), [
            'lock_version' => $order->lock_version,
        ])->assertStatus(422)->assertJsonValidationErrors(['invoice_recipient']);

        $order->refresh();
        $this->assertSame(DispoOrderStatus::Draft, $order->status);
    }

    public function test_revision_inherits_operative_header_from_predecessor(): void
    {
        ['order' => $order, 'creator' => $creator, 'calculation' => $calculation] = $this->draftOrder();
        $agency = CrmAccount::query()->where('type', 'agency')->firstOrFail();

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'agency_name' => $agency->currentVersion?->name ?? 'Agentur',
            'agency_account_id' => $agency->id,
            'invoice_recipient' => 'customer',
            'briefing' => 'Dispo-Briefing nach Edit',
        ])->assertRedirect();
        $order->refresh();

        // Calc ändern: andere Agentur/Briefing – Revision darf diese nicht übernehmen.
        $calculation->agency_name = 'Calc-Agentur-alt';
        $calculation->briefing = 'Calc-Briefing';
        $calculation->invoice_recipient = InvoiceRecipient::Customer;
        $calculation->save();

        $order->status = DispoOrderStatus::ApprovalRejected;
        $order->save();

        $result = app(DispoOrderWriter::class)->createRevision(
            $order->fresh(),
            $calculation->fresh(['positions']),
            $calculation->positions()->pluck('id')->all(),
            $creator,
        );
        $revision = $result->order;

        $this->assertSame($agency->id, $revision->agency_account_id);
        $this->assertSame('Dispo-Briefing nach Edit', $revision->briefing);
        $this->assertSame(InvoiceRecipient::Customer, $revision->invoice_recipient);
        $this->assertNotSame('Calc-Briefing', $revision->briefing);
        $this->assertNotSame('Calc-Agentur-alt', $revision->agency_name);
    }

    public function test_revision_preserves_null_invoice_recipient_from_predecessor(): void
    {
        ['order' => $order, 'creator' => $creator, 'calculation' => $calculation] = $this->draftOrder();

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'agency_name' => $order->agency_name,
            'agency_account_id' => $order->agency_account_id,
            'invoice_recipient' => null,
            'briefing' => 'x',
        ])->assertRedirect();
        $order->refresh();

        $order->status = DispoOrderStatus::ApprovalRejected;
        $order->save();

        $result = app(DispoOrderWriter::class)->createRevision(
            $order->fresh(),
            $calculation->fresh(['positions']),
            $calculation->positions()->pluck('id')->all(),
            $creator,
        );

        $this->assertNull($result->order->invoice_recipient);
        $this->assertSame('x', $result->order->briefing);
    }

    public function test_revision_inherits_direct_agency_switch_a_to_b(): void
    {
        ['order' => $order, 'creator' => $creator, 'calculation' => $calculation] = $this->draftOrder();
        $agencyA = CrmAccount::query()->where('type', 'agency')->firstOrFail();
        // Zweite Agentur über Header-Freitext erzeugen (A→B).
        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'agency_name' => $agencyA->currentVersion?->name ?? 'Agentur A',
            'agency_account_id' => $agencyA->id,
            'invoice_recipient' => 'agency',
            'briefing' => 'A',
        ])->assertRedirect();
        $order->refresh();

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'agency_name' => 'Agentur B Switch',
            'agency_account_id' => null,
            'invoice_recipient' => 'agency',
            'briefing' => 'B',
        ])->assertRedirect();
        $order->refresh();
        $agencyBId = $order->agency_account_id;
        $this->assertNotNull($agencyBId);
        $this->assertNotSame($agencyA->id, $agencyBId);

        $order->status = DispoOrderStatus::ApprovalRejected;
        $order->save();

        $revision = app(DispoOrderWriter::class)->createRevision(
            $order->fresh(),
            $calculation->fresh(['positions']),
            $calculation->positions()->pluck('id')->all(),
            $creator,
        )->order;

        $this->assertSame($agencyBId, $revision->agency_account_id);
        $this->assertSame('B', $revision->briefing);
        $this->assertSame(InvoiceRecipient::Agency, $revision->invoice_recipient);
    }

    public function test_multistep_revision_inherits_latest_operative_header_a_b_c(): void
    {
        ['order' => $order, 'creator' => $creator, 'calculation' => $calculation] = $this->draftOrder();
        $agencies = CrmAccount::query()->where('type', 'agency')->orderBy('id')->get();
        $this->assertGreaterThanOrEqual(1, $agencies->count());
        $agency = $agencies->first();

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'agency_name' => $agency->currentVersion?->name ?? 'Agentur',
            'agency_account_id' => $agency->id,
            'invoice_recipient' => 'customer',
            'briefing' => 'Stufe-A',
        ])->assertRedirect();
        $order->refresh();

        $order->status = DispoOrderStatus::ApprovalRejected;
        $order->save();
        $revB = app(DispoOrderWriter::class)->createRevision(
            $order->fresh(),
            $calculation->fresh(['positions']),
            $calculation->positions()->pluck('id')->all(),
            $creator,
        )->order;
        $this->assertSame('Stufe-A', $revB->briefing);

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $revB), [
            'lock_version' => $revB->lock_version,
            'agency_name' => $agency->currentVersion?->name ?? 'Agentur',
            'agency_account_id' => $agency->id,
            'invoice_recipient' => 'agency',
            'briefing' => 'Stufe-B',
        ])->assertRedirect();
        $revB->refresh();

        $revB->status = DispoOrderStatus::ApprovalRejected;
        $revB->save();
        $revC = app(DispoOrderWriter::class)->createRevision(
            $revB->fresh(),
            $calculation->fresh(['positions']),
            $calculation->positions()->pluck('id')->all(),
            $creator,
        )->order;

        $this->assertSame('Stufe-B', $revC->briefing);
        $this->assertSame(InvoiceRecipient::Agency, $revC->invoice_recipient);
        $this->assertSame($agency->id, $revC->agency_account_id);
        $this->assertNotSame('Stufe-A', $revC->briefing);
    }

    /**
     * DISPO-CUSTOMER-01: Dispo ohne Kunden (Calc hatte keinen) simulieren.
     *
     * @return array{order: DispoOrder, creator: User, calculation: Calculation, customer: CrmAccount}
     */
    private function draftOrderWithoutCustomer(): array
    {
        $ctx = $this->draftOrder();
        $customer = CrmAccount::query()->findOrFail($ctx['order']->customer_account_id);

        $ctx['order']->forceFill([
            'customer_name' => null,
            'customer_account_id' => null,
            'customer_version_id' => null,
            'customer_meridian_number' => null,
            'customer_salesforce_account_id' => null,
            'invoice_recipient' => null,
        ])->save();

        return [...$ctx, 'order' => $ctx['order']->fresh(), 'customer' => $customer];
    }

    public function test_customer_can_be_set_later_when_order_has_none(): void
    {
        ['order' => $order, 'creator' => $creator, 'calculation' => $calculation, 'customer' => $customer]
            = $this->draftOrderWithoutCustomer();
        $calcCustomerBefore = $calculation->customer_name;

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'customer_name' => $customer->currentVersion?->name,
            'customer_account_id' => $customer->id,
            'invoice_recipient' => 'customer',
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame($customer->id, $order->customer_account_id);
        $this->assertNotNull($order->customer_version_id);
        $this->assertSame($customer->currentVersion?->name, $order->customer_name);
        $this->assertSame(InvoiceRecipient::Customer, $order->invoice_recipient);
        $this->assertSame($creator->id, $order->created_by_id);
        // Historischer Calc-Snapshot bleibt unberührt.
        $this->assertSame($calcCustomerBefore, $calculation->fresh()->customer_name);

        $audit = AuditEvent::query()
            ->where('auditable_id', $order->id)
            ->where('action', 'dispo_order.header_updated')
            ->latest('id')
            ->firstOrFail();
        $this->assertNull($audit->old_values['customer_account_id']);
        $this->assertSame($customer->id, $audit->new_values['customer_account_id']);
    }

    public function test_customer_set_later_keeps_agency_and_invoice_recipient_separate(): void
    {
        ['order' => $order, 'creator' => $creator, 'customer' => $customer] = $this->draftOrderWithoutCustomer();
        $agency = CrmAccount::query()->where('type', 'agency')->firstOrFail();

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'customer_name' => $customer->currentVersion?->name,
            'customer_account_id' => $customer->id,
            'agency_name' => $agency->currentVersion?->name,
            'agency_account_id' => $agency->id,
            'invoice_recipient' => 'agency',
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame($customer->id, $order->customer_account_id);
        $this->assertSame($agency->id, $order->agency_account_id);
        $this->assertNotSame($order->customer_account_id, $order->agency_account_id);
        $this->assertSame(InvoiceRecipient::Agency, $order->invoice_recipient);
    }

    public function test_customer_recipient_without_customer_is_rejected_and_submit_still_requires_recipient(): void
    {
        ['order' => $order, 'creator' => $creator, 'customer' => $customer] = $this->draftOrderWithoutCustomer();

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'invoice_recipient' => 'customer',
        ])->assertSessionHasErrors('invoice_recipient');

        // Kunde nachtragen ohne RE: Entwurf ok, Einreichung weiterhin blockiert.
        $order = $this->seedCustomerConfirmationException($order->fresh(), $creator);
        $order->forceFill(['invoice_recipient' => null])->save();
        $order->refresh();
        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'customer_name' => $customer->currentVersion?->name,
            'customer_account_id' => $customer->id,
            'invoice_recipient' => null,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $order->refresh();
        $this->assertNotNull($order->customer_account_id);
        $this->assertNull($order->invoice_recipient);
        $this->actingAs($creator)->postJson(route('dispo-orders.submit', $order), [
            'lock_version' => $order->lock_version,
        ])->assertStatus(422)->assertJsonValidationErrors(['invoice_recipient']);
    }

    public function test_customer_can_be_created_as_provisional_account_when_order_has_none(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrderWithoutCustomer();
        $name = 'Nachgetragener Kunde '.uniqid('', true);

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'customer_name' => $name,
            'customer_account_id' => null,
            'invoice_recipient' => 'customer',
        ])->assertRedirect();

        $order->refresh();
        $this->assertNotNull($order->customer_account_id);
        $this->assertTrue(CrmAccount::query()->findOrFail($order->customer_account_id)->is_provisional);
        $this->assertSame($name, $order->customer_name);
    }

    public function test_existing_customer_cannot_be_replaced_even_by_another_account(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrder();
        $originalAccountId = $order->customer_account_id;
        $other = CrmAccount::query()->where('type', 'customer')->where('id', '!=', $originalAccountId)->first()
            ?? CrmAccount::query()->where('type', 'agency')->firstOrFail();

        $this->actingAs($creator)->from(route('dispo-orders.show', $order))
            ->patch(route('dispo-orders.update-header', $order), [
                'lock_version' => $order->lock_version,
                'customer_name' => $other->currentVersion?->name,
                'customer_account_id' => $other->id,
            ])->assertSessionHasErrors('customer_name');

        $this->assertSame($originalAccountId, $order->fresh()->customer_account_id);
    }

    public function test_customer_cannot_be_set_on_non_draft_order(): void
    {
        ['order' => $order, 'creator' => $creator, 'customer' => $customer] = $this->draftOrderWithoutCustomer();
        $order->status = DispoOrderStatus::ApprovalRejected;
        $order->save();

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'customer_name' => $customer->currentVersion?->name,
            'customer_account_id' => $customer->id,
        ])->assertForbidden();

        $this->assertNull($order->fresh()->customer_account_id);
    }

    public function test_revision_keeps_customer_set_later_on_predecessor(): void
    {
        ['order' => $order, 'creator' => $creator, 'calculation' => $calculation, 'customer' => $customer]
            = $this->draftOrderWithoutCustomer();
        $calculation->forceFill([
            'customer_name' => null,
            'customer_account_id' => null,
            'customer_version_id' => null,
            'customer_meridian_number' => null,
            'customer_salesforce_account_id' => null,
        ])->save();

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'customer_name' => $customer->currentVersion?->name,
            'customer_account_id' => $customer->id,
            'invoice_recipient' => 'customer',
        ])->assertRedirect();
        $order->refresh();
        $order->status = DispoOrderStatus::ApprovalRejected;
        $order->save();

        $revision = app(DispoOrderWriter::class)->createRevision(
            $order->fresh(),
            $calculation->fresh(['positions']),
            $calculation->positions()->pluck('id')->all(),
            $creator,
        )->order;

        $this->assertSame($customer->id, $revision->customer_account_id);
        $this->assertSame(InvoiceRecipient::Customer, $revision->invoice_recipient);
        $this->assertNull($calculation->fresh()->customer_account_id);
    }

    public function test_advisor_defaults_to_dispo_creator_not_calculation_advisor(): void
    {
        $catalog = $this->createSpotClassicCatalog();
        $calcOwner = User::factory()->role(Role::Sales)->create(['name' => 'Calc Owner']);
        $dispoCreator = User::factory()->role(Role::Sales)->create(['name' => 'Dispo Creator']);
        $calculation = $this->createSavedCalculation(
            $catalog,
            [['inventory_id' => $catalog['hamburg']->id]],
            $calcOwner,
        );
        $this->assertSame($calcOwner->id, $calculation->advisor_id);

        $this->actingAs($dispoCreator)->post(route('dispo-orders.store', $calculation), [
            'position_ids' => $calculation->positions()->pluck('id')->all(),
        ])->assertRedirect();

        $order = DispoOrder::query()->latest('id')->firstOrFail();
        $this->assertSame($dispoCreator->id, $order->created_by_id);
        $this->assertSame($dispoCreator->id, $order->advisor_id);
        $this->assertSame('Dispo Creator', $order->advisor_name);
        $this->assertNotSame($calcOwner->id, $order->advisor_id);
    }

    public function test_advisor_can_be_changed_without_touching_creator_or_access(): void
    {
        ['order' => $order, 'creator' => $creator, 'calculation' => $calculation] = $this->draftOrder();
        $newAdvisor = User::factory()->role(Role::Sales)->create(['name' => 'Berta Berater']);

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'advisor_id' => $newAdvisor->id,
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame($newAdvisor->id, $order->advisor_id);
        $this->assertSame('Berta Berater', $order->advisor_name);
        $this->assertSame($creator->id, $order->created_by_id);
        $this->assertSame($creator->id, $calculation->fresh()->advisor_id);
        $this->assertSame(2, $order->lock_version);

        $audit = AuditEvent::query()
            ->where('auditable_id', $order->id)
            ->where('action', 'dispo_order.header_updated')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame($creator->id, $audit->old_values['advisor_id']);
        $this->assertSame($newAdvisor->id, $audit->new_values['advisor_id']);

        // Der neue Berater erhält dadurch keine Bearbeitungsrechte aus dem Advisor-Feld
        // (Policy hängt an Rolle, nicht an advisor_id) – Disposition-Rolle bleibt ausgeschlossen.
        $dispositionAdvisor = User::factory()->role(Role::Disposition)->create();
        $this->actingAs($creator)->from(route('dispo-orders.show', $order))
            ->patch(route('dispo-orders.update-header', $order), [
                'lock_version' => $order->lock_version,
                'advisor_id' => $dispositionAdvisor->id,
            ])->assertSessionHasErrors('advisor_id');
        $this->assertSame($newAdvisor->id, $order->fresh()->advisor_id);

        // Berater-Wechsel macht den Berater nicht zum Ersteller: Freigabe-Trennung bleibt an created_by_id.
        $this->assertFalse($newAdvisor->can('revise', $order->fresh()));
        $this->assertTrue($creator->can('update', $order->fresh()));
    }

    public function test_advisor_must_be_active_and_suitable(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrder();
        $inactive = User::factory()->role(Role::Sales)->inactive()->create();
        $disposition = User::factory()->role(Role::Disposition)->create();

        foreach ([$inactive->id, $disposition->id, 999999] as $badId) {
            $this->actingAs($creator)->from(route('dispo-orders.show', $order))
                ->patch(route('dispo-orders.update-header', $order), [
                    'lock_version' => $order->lock_version,
                    'advisor_id' => $badId,
                ])->assertSessionHasErrors('advisor_id');
        }

        $this->assertSame($creator->id, $order->fresh()->advisor_id);
        $this->assertSame(1, $order->fresh()->lock_version);
    }

    public function test_product_management_is_selectable_as_advisor(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrder();
        $pm = User::factory()->role(Role::ProductManagement)->create(['name' => 'Paula PM']);

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'advisor_id' => $pm->id,
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame($pm->id, $order->advisor_id);
        $this->assertSame('Paula PM', $order->advisor_name);
        $this->assertSame($creator->id, $order->created_by_id);
    }

    public function test_freitext_customer_can_be_bound_to_crm_account(): void
    {
        ['order' => $order, 'creator' => $creator, 'customer' => $customer]
            = $this->draftOrderWithoutCustomer();

        $order->forceFill([
            'customer_name' => 'Freitext Kunde XY',
            'customer_account_id' => null,
            'customer_version_id' => null,
        ])->save();

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->fresh()->lock_version,
            'customer_name' => $customer->currentVersion?->name,
            'customer_account_id' => $customer->id,
            'invoice_recipient' => 'customer',
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame($customer->id, $order->customer_account_id);
        $this->assertNotNull($order->customer_version_id);
        $this->assertSame($customer->currentVersion?->name, $order->customer_name);

        $audit = AuditEvent::query()
            ->where('auditable_id', $order->id)
            ->where('action', 'dispo_order.header_updated')
            ->latest('id')
            ->firstOrFail();
        $this->assertSame('freitext_to_crm', $audit->new_values['customer_assignment'] ?? null);
    }

    public function test_freitext_customer_cannot_be_replaced_by_another_freitext(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrderWithoutCustomer();
        $order->forceFill([
            'customer_name' => 'Freitext Kunde XY',
            'customer_account_id' => null,
        ])->save();

        $this->actingAs($creator)->from(route('dispo-orders.show', $order))
            ->patch(route('dispo-orders.update-header', $order), [
                'lock_version' => $order->fresh()->lock_version,
                'customer_name' => 'Anderer Freitext',
                'customer_account_id' => null,
            ])->assertSessionHasErrors('customer_account_id');

        $this->assertSame('Freitext Kunde XY', $order->fresh()->customer_name);
        $this->assertNull($order->fresh()->customer_account_id);
    }

    public function test_unchanged_advisor_is_a_noop(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrder();

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'advisor_id' => $creator->id,
            'invoice_recipient' => 'customer',
        ])->assertRedirect();

        $this->assertSame(1, $order->fresh()->lock_version);
    }

    public function test_advisor_cannot_be_changed_on_non_draft_order(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrder();
        $other = User::factory()->role(Role::Sales)->create();
        $order->status = DispoOrderStatus::ApprovalRejected;
        $order->save();

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'advisor_id' => $other->id,
        ])->assertForbidden();
    }

    public function test_revision_inherits_advisor_from_predecessor(): void
    {
        ['order' => $order, 'creator' => $creator, 'calculation' => $calculation] = $this->draftOrder();
        $newAdvisor = User::factory()->role(Role::Management)->create();

        $this->actingAs($creator)->patch(route('dispo-orders.update-header', $order), [
            'lock_version' => $order->lock_version,
            'advisor_id' => $newAdvisor->id,
        ])->assertRedirect();
        $order->refresh();
        $order->status = DispoOrderStatus::ApprovalRejected;
        $order->save();

        $revision = app(DispoOrderWriter::class)->createRevision(
            $order->fresh(),
            $calculation->fresh(['positions']),
            $calculation->positions()->pluck('id')->all(),
            $creator,
        )->order;

        $this->assertSame($newAdvisor->id, $revision->advisor_id);
        $this->assertSame($creator->id, $revision->created_by_id);
    }

    public function test_show_exposes_advisor_options_only_for_active_suitable_users(): void
    {
        ['order' => $order, 'creator' => $creator] = $this->draftOrder();
        User::factory()->role(Role::Sales)->inactive()->create(['name' => 'Inaktiv Ina']);
        User::factory()->role(Role::Disposition)->create(['name' => 'Dispo Dirk']);

        $this->actingAs($creator)->get(route('dispo-orders.show', $order))
            ->assertInertia(fn ($page) => $page
                ->where('order.advisor_id', $creator->id)
                ->has('advisorOptions')
                ->where('advisorOptions', fn ($options) => collect($options)->pluck('name')->doesntContain('Inaktiv Ina')
                    && collect($options)->pluck('name')->doesntContain('Dispo Dirk')
                    && collect($options)->pluck('id')->contains($creator->id)));
    }
}
