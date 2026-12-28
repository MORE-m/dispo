<?php

namespace App\Http\Controllers\Administration;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * UX-GATE-D Teilfreigabe: Dyn-Felder + Katalog (ADV-001b) + Inventar-Admin (BL-P2-01a)
 * + Preislisten-Admin-Lifecycle (BL-P4-01a) und Excel-Import (BL-P4-01b, ohne Auto-Aktivierung)
 * + Kombinationstabellen-Admin (BL-P2-02a / PO-BLP202A-1)
 * + Produktionspreise (BL-P5-02a).
 */
class AdministrationHubController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $this->authorize('access-administration');

        $canManageSpecialApprove = $request->user()?->can('manage-special-approve-rights') ?? false;
        $canManageUsers = $request->user()?->can('manage-users') ?? false;
        $canViewNotificationOutbox = $request->user()?->can('view-notification-outbox') ?? false;
        $canManageOaTkp = $request->user()?->can('manage-oa-tkp-master-data') ?? false;

        return Inertia::render('administration/index', [
            'modules' => [
                [
                    'key' => 'dynamic-fields',
                    'title' => 'Dynamische Felder',
                    'description' => 'Systemfeld-Revisionen und Kern-Feldset-Versionen (DF-3.1).',
                    'href' => '/administration/dynamische-felder',
                    'available' => true,
                ],
                [
                    'key' => 'inventories',
                    'title' => 'Inventare / Kombis',
                    'description' => 'Inventare und Kombis anlegen, bearbeiten und aktivieren.',
                    'href' => '/administration/inventare',
                    'available' => true,
                ],
                [
                    'key' => 'combinations',
                    'title' => 'Kombinationstabelle',
                    'description' => 'Inventar × Werbemittel: Buchungskennzeichen, Einplanung und Hinweise (MAT-CORE).',
                    'href' => '/administration/kombinationen',
                    'available' => true,
                ],
                [
                    'key' => 'catalog',
                    'title' => 'Werbemittel / Kategorien',
                    'description' => 'Oberkategorien und Werbemittel verwalten (ADV-001b / UX-GATE-D Teilfreigabe).',
                    'href' => '/administration/katalog',
                    'available' => true,
                ],
                [
                    'key' => 'price-lists',
                    'title' => 'Preislisten',
                    'description' => 'Jahresversionen anlegen, kopieren, Excel importieren und veröffentlichen.',
                    'href' => '/administration/preislisten',
                    'available' => true,
                ],
                [
                    'key' => 'spot-length-indexes',
                    'title' => 'Spotlängenindex',
                    'description' => 'Jahresabhängige Standard- und Inventarstaffeln versionieren, prüfen und aktivieren.',
                    'href' => '/administration/spotlaengenindex',
                    'available' => true,
                ],
                [
                    'key' => 'production-prices',
                    'title' => 'Produktionspreise',
                    'description' => 'Inventarspezifische Spotproduktionspreise je Jahr anlegen, aktivieren und archivieren.',
                    'href' => '/administration/produktionspreise',
                    'available' => true,
                ],
                [
                    'key' => 'social-service-types',
                    'title' => 'Social-Leistungsarten',
                    'description' => 'Leistungsarten je Social-Medium pflegen (WP-P2-03 / S02).',
                    'href' => '/administration/social-leistungsarten',
                    'available' => true,
                ],
                [
                    'key' => 'influencers',
                    'title' => 'Influencer',
                    'description' => 'Influencer-Stamm mit Inventar- und Social-Plattform-Zuordnung (SOCIAL-V2).',
                    'href' => '/administration/influencer',
                    'available' => true,
                ],

                [
                    'key' => 'swf-schedules',
                    'title' => 'SWF-Zeitschienen',
                    'description' => 'Feste Zeitschienen für Trailer, Promo und Pay-Off pflegen (SWF-008).',
                    'href' => '/administration/swf-zeitschienen',
                    'available' => true,
                ],
                [
                    'key' => 'social-prices',
                    'title' => 'Social-Standardpreise',
                    'description' => 'Admin-Standardpreise je Inventar, Leistungsart und Preisjahr (P2-PO-02).',
                    'href' => '/administration/social-preise',
                    'available' => true,
                ],
                [
                    'key' => 'social-addon-policies',
                    'title' => 'Social-Zusatzbereiche',
                    'description' => 'Booster, Influencer-Unterpositionen und Zusatzkosten je Social-Medium, Inventar und Leistungsart ausblenden, optional anbieten oder verpflichtend machen (SOCIAL-CONFIG-01).',
                    'href' => '/administration/social-zusatzbereiche',
                    'available' => true,
                ],
                [
                    'key' => 'social-booster-prices',
                    'title' => 'Social-Booster-Standardbeträge',
                    'description' => 'Versionierte Standardbeträge für den Booster je Inventar, Medium, Jahr und optional Leistungsart (SOCIAL-CONFIG-02).',
                    'href' => '/administration/social-booster-betraege',
                    'available' => true,
                ],
                [
                    'key' => 'online-audio',
                    'title' => 'Online Audio',
                    'description' => 'OA-TKP-Preislisten, Targetings, Plattformen und Medienzuordnungen pflegen (nur Admin).',
                    'href' => $canManageOaTkp ? '/administration/online-audio' : null,
                    'available' => $canManageOaTkp,
                ],
                [
                    'key' => 'crm-import',
                    'title' => 'CRM / Salesforce-Import',
                    'description' => 'Salesforce-CSV importieren, Vorschau prüfen und Stammdaten/Meridian-Nachtrag anwenden (BL-P2-03a).',
                    'href' => ($request->user()?->can('import-crm-accounts') ?? false)
                        ? '/administration/crm/import'
                        : null,
                    'available' => $request->user()?->can('import-crm-accounts') ?? false,
                ],
                [
                    'key' => 'users',
                    'title' => 'Benutzer',
                    'description' => 'Benutzer anlegen und pflegen: Rolle, Rabattgrenze, Sonderfreigabe, Aktivstatus (nur Admin).',
                    'href' => $canManageUsers ? '/administration/benutzer' : null,
                    'available' => $canManageUsers,
                ],
                [
                    'key' => 'special-approve-rights',
                    'title' => 'Sonderfreigaberechte',
                    'description' => 'Kaufmännisches Sonderfreigaberecht für Vertrieb vergeben oder entziehen (nur Admin).',
                    'href' => $canManageSpecialApprove
                        ? '/administration/sonderfreigaben'
                        : null,
                    'available' => $canManageSpecialApprove,
                ],
                [
                    'key' => 'notification-outbox',
                    'title' => 'Benachrichtigungen / Outbox',
                    'description' => 'Lesende Sicht auf Versandstatus und unterdrückte Benachrichtigungen (nur Admin).',
                    'href' => $canViewNotificationOutbox
                        ? '/administration/benachrichtigungen'
                        : null,
                    'available' => $canViewNotificationOutbox,
                ],
            ],
        ]);
    }
}
