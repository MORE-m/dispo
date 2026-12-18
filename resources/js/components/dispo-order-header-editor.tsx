import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import {
    CrmAccountPicker,
    crmPickerFromCalculation,
    crmPickerToPayload,
    type CrmAccountPickerValue,
} from '@/components/crm-account-picker';
import { ErrorState } from '@/components/feedback/states';
import {
    FormField,
    formSelectClass,
    formTextareaClass,
} from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { flushDispoOrderInertiaCache } from '@/lib/dispo-order-inertia-cache';
import {
    firstValidationMessage,
    mapValidationErrors,
} from '@/lib/validation-errors';

export type DispoOrderHeaderEditorOrder = {
    id: number;
    lock_version: number;
    status: string;
    customer_name: string | null;
    customer_account_id?: number | null;
    advisor_id?: number | null;
    advisor_name?: string | null;
    agency_name: string | null;
    agency_account_id?: number | null;
    agency_meridian_number?: string | null;
    invoice_recipient?: string | null;
    briefing: string | null;
    campaign?: string | null;
    product_title?: string | null;
    operational_campaign_starts_on?: string | null;
    operational_campaign_ends_on?: string | null;
    /** DISPO-UX-02: positionsabgeleiteter Zeitraum (Anzeige, nicht manuell überschreiben). */
    derived_campaign_period_label?: string | null;
    derived_campaign_period_status_label?: string | null;
};

export type DispoOrderAdvisorOption = { id: number; name: string };

function customerIsCrmBound(order: DispoOrderHeaderEditorOrder): boolean {
    return order.customer_account_id != null;
}

function customerIsFreitextOnly(order: DispoOrderHeaderEditorOrder): boolean {
    return (
        order.customer_account_id == null &&
        order.customer_name != null &&
        order.customer_name.trim() !== ''
    );
}

function agencyIsSet(value: CrmAccountPickerValue): boolean {
    return (
        value.mode === 'account' ||
        value.mode === 'freitext' ||
        value.mode === 'legacy_freitext'
    );
}

function invoiceLabel(value: string | null | undefined): string {
    if (value === 'agency') {
        return 'Agentur';
    }
    if (value === 'customer') {
        return 'Kunde';
    }
    return 'Noch nicht festgelegt';
}

function formatOperationalPeriod(
    start: string | null | undefined,
    end: string | null | undefined,
): string | null {
    if (!start && !end) {
        return null;
    }
    if (start && end) {
        return `${start} – ${end}`;
    }

    return start || end || null;
}

export function DispoOrderHeaderEditor({
    order,
    canEdit,
    advisorOptions = [],
}: {
    order: DispoOrderHeaderEditorOrder;
    canEdit: boolean;
    advisorOptions?: DispoOrderAdvisorOption[];
}) {
    // DISPO-CUSTOMER-01: fehlenden Kunden nachtragen oder Freitext→CRM zuordnen;
    // CRM-gebundener Kunde bleibt unveränderlich.
    const customerEditable = !customerIsCrmBound(order);
    const freitextOnly = customerIsFreitextOnly(order);
    const [customerPicker, setCustomerPicker] = useState<CrmAccountPickerValue>(
        () =>
            freitextOnly
                ? crmPickerFromCalculation({
                      accountId: null,
                      name: order.customer_name,
                      meridianNumber: null,
                  })
                : { mode: 'empty' },
    );
    const [advisorId, setAdvisorId] = useState<string>(
        order.advisor_id != null ? String(order.advisor_id) : '',
    );
    const [agencyPicker, setAgencyPicker] = useState<CrmAccountPickerValue>(
        () =>
            crmPickerFromCalculation({
                accountId: order.agency_account_id,
                name: order.agency_name,
                meridianNumber: order.agency_meridian_number,
            }),
    );
    const [invoiceRecipient, setInvoiceRecipient] = useState<
        '' | 'customer' | 'agency'
    >(
        order.invoice_recipient === 'agency' ||
            order.invoice_recipient === 'customer'
            ? order.invoice_recipient
            : '',
    );
    const [briefing, setBriefing] = useState(order.briefing ?? '');
    const [campaign, setCampaign] = useState(order.campaign ?? '');
    const [productTitle, setProductTitle] = useState(order.product_title ?? '');
    const [periodStart, setPeriodStart] = useState(
        order.operational_campaign_starts_on ?? '',
    );
    const [periodEnd, setPeriodEnd] = useState(
        order.operational_campaign_ends_on ?? '',
    );
    const [saving, setSaving] = useState(false);
    const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
    const [formError, setFormError] = useState<string | null>(null);

    useEffect(() => {
        setAgencyPicker(
            crmPickerFromCalculation({
                accountId: order.agency_account_id,
                name: order.agency_name,
                meridianNumber: order.agency_meridian_number,
            }),
        );
        setInvoiceRecipient(
            order.invoice_recipient === 'agency' ||
                order.invoice_recipient === 'customer'
                ? order.invoice_recipient
                : '',
        );
        setBriefing(order.briefing ?? '');
        setCampaign(order.campaign ?? '');
        setProductTitle(order.product_title ?? '');
        setPeriodStart(order.operational_campaign_starts_on ?? '');
        setPeriodEnd(order.operational_campaign_ends_on ?? '');
        setCustomerPicker({ mode: 'empty' });
        setAdvisorId(order.advisor_id != null ? String(order.advisor_id) : '');
        setFieldErrors({});
        setFormError(null);
    }, [
        order.id,
        order.lock_version,
        order.customer_account_id,
        order.customer_name,
        order.advisor_id,
        order.agency_account_id,
        order.agency_name,
        order.agency_meridian_number,
        order.invoice_recipient,
        order.briefing,
        order.campaign,
        order.product_title,
        order.operational_campaign_starts_on,
        order.operational_campaign_ends_on,
    ]);

    const agencySet = agencyIsSet(agencyPicker);
    const initialInvoice: '' | 'customer' | 'agency' =
        order.invoice_recipient === 'agency' ||
        order.invoice_recipient === 'customer'
            ? order.invoice_recipient
            : '';
    const initialAdvisorId =
        order.advisor_id != null ? String(order.advisor_id) : '';
    const initialStart = order.operational_campaign_starts_on ?? '';
    const initialEnd = order.operational_campaign_ends_on ?? '';
    const dirty =
        JSON.stringify(crmPickerToPayload('agency', agencyPicker)) !==
            JSON.stringify(
                crmPickerToPayload(
                    'agency',
                    crmPickerFromCalculation({
                        accountId: order.agency_account_id,
                        name: order.agency_name,
                        meridianNumber: order.agency_meridian_number,
                    }),
                ),
            ) ||
        invoiceRecipient !== initialInvoice ||
        briefing !== (order.briefing ?? '') ||
        campaign !== (order.campaign ?? '') ||
        productTitle !== (order.product_title ?? '') ||
        periodStart !== initialStart ||
        periodEnd !== initialEnd ||
        (customerEditable && customerPicker.mode !== 'empty') ||
        advisorId !== initialAdvisorId;

    function onAgencyChange(next: CrmAccountPickerValue) {
        setAgencyPicker(next);
        if (next.mode === 'empty' && invoiceRecipient === 'agency') {
            setInvoiceRecipient('');
        }
    }

    function save() {
        if (saving || !canEdit) {
            return;
        }

        setSaving(true);
        setFieldErrors({});
        setFormError(null);

        const start = periodStart.trim();
        const end = periodEnd.trim();

        router.patch(
            `/dispoauftraege/${order.id}/kopfdaten`,
            {
                lock_version: order.lock_version,
                ...crmPickerToPayload('agency', agencyPicker),
                ...(customerEditable && customerPicker.mode !== 'empty'
                    ? crmPickerToPayload('customer', customerPicker)
                    : {}),
                ...(advisorId !== '' && advisorId !== initialAdvisorId
                    ? { advisor_id: Number(advisorId) }
                    : {}),
                invoice_recipient:
                    invoiceRecipient === '' ? null : invoiceRecipient,
                briefing: briefing.trim() === '' ? null : briefing,
                campaign: campaign.trim() === '' ? null : campaign,
                product_title: productTitle.trim() === '' ? null : productTitle,
                operational_campaign_starts_on: start === '' ? null : start,
                operational_campaign_ends_on: end === '' ? null : end,
            },
            {
                preserveScroll: true,
                onFinish: () => setSaving(false),
                onSuccess: () => {
                    flushDispoOrderInertiaCache(order.id);
                },
                onError: (errors) => {
                    const mapped = mapValidationErrors(
                        errors as Record<string, string | string[]>,
                    );
                    const next: Record<string, string> = {};
                    for (const [key, messages] of Object.entries(mapped)) {
                        if (messages[0]) {
                            next[key] = messages[0];
                        }
                    }
                    setFieldErrors(next);
                    setFormError(
                        firstValidationMessage(mapped) ??
                            'Speichern fehlgeschlagen.',
                    );
                },
                onHttpException: (response) => {
                    if (response.status === 409) {
                        setFormError(
                            'Der Dispoauftrag wurde zwischenzeitlich geändert. Bitte die Seite neu laden.',
                        );
                        return;
                    }
                    setFormError('Speichern fehlgeschlagen.');
                },
            },
        );
    }

    if (!canEdit) {
        return (
            <div
                className="grid gap-4 sm:grid-cols-2"
                data-test="dispo-order-header-readonly"
            >
                <ReadOnlyDetail label="Kunde" value={order.customer_name} />
                <ReadOnlyDetail label="Agentur" value={order.agency_name} />
                <ReadOnlyDetail
                    label="Rechnungsempfänger"
                    value={invoiceLabel(order.invoice_recipient)}
                    testId="dispo-order-invoice-recipient-readonly"
                />
                <ReadOnlyDetail
                    label="Kampagne"
                    value={order.campaign}
                    testId="dispo-order-campaign-readonly"
                />
                <ReadOnlyDetail
                    label="Produkt / Titel"
                    value={order.product_title}
                    testId="dispo-order-product-title-readonly"
                />
                <div
                    className="sm:col-span-2"
                    data-test="dispo-order-briefing-readonly"
                >
                    <ReadOnlyDetail
                        label="Briefing-Text"
                        value={order.briefing}
                        multiline
                    />
                </div>
                <div
                    className="sm:col-span-2"
                    data-test="dispo-order-operational-campaign-period-readonly"
                >
                    <ReadOnlyDetail
                        label="Kampagnenzeitraum (operativ)"
                        value={formatOperationalPeriod(
                            order.operational_campaign_starts_on,
                            order.operational_campaign_ends_on,
                        )}
                    />
                </div>
            </div>
        );
    }

    return (
        <div className="grid gap-4" data-test="dispo-order-header-editor">
            {customerEditable ? (
                <div data-test="dispo-customer-editable">
                    <CrmAccountPicker
                        label="Kunde"
                        type="customer"
                        testIdPrefix="dispo-crm-customer"
                        value={customerPicker}
                        optional
                        onChange={setCustomerPicker}
                    />
                    <p className="text-muted-foreground mt-1 text-xs">
                        {freitextOnly
                            ? 'Freitextkunde vorhanden: bitte bewusst einen CRM-Account zuordnen. Die Kalkulation bleibt unverändert.'
                            : 'Kein Kunde hinterlegt: einmalig nachtragen (CRM oder Freitext). Die Kalkulation bleibt unverändert.'}
                    </p>
                    {fieldErrors.customer_name ||
                    fieldErrors.customer_account_id ? (
                        <ErrorState
                            message={
                                fieldErrors.customer_name ??
                                fieldErrors.customer_account_id ??
                                'Kunde ungültig.'
                            }
                        />
                    ) : null}
                </div>
            ) : (
                <ReadOnlyDetail label="Kunde" value={order.customer_name} />
            )}
            <FormField
                label="Mediaberater"
                htmlFor="dispo-advisor"
                error={fieldErrors.advisor_id}
                hint="Standardmäßig der Ersteller dieses Dispoauftrags; der Ersteller bleibt bei einem Wechsel unverändert."
            >
                <select
                    id="dispo-advisor"
                    data-test="dispo-advisor"
                    className={formSelectClass}
                    value={advisorId}
                    onChange={(event) => setAdvisorId(event.target.value)}
                >
                    {advisorId === '' ? (
                        <option value="">Nicht festgelegt</option>
                    ) : null}
                    {advisorOptions.map((option) => (
                        <option key={option.id} value={String(option.id)}>
                            {option.name}
                        </option>
                    ))}
                </select>
            </FormField>
            <CrmAccountPicker
                label="Agentur"
                type="agency"
                testIdPrefix="dispo-crm-agency"
                value={agencyPicker}
                optional
                onChange={onAgencyChange}
            />
            {fieldErrors.agency_name || fieldErrors.agency_account_id ? (
                <ErrorState
                    message={
                        fieldErrors.agency_name ??
                        fieldErrors.agency_account_id ??
                        'Agentur ungültig.'
                    }
                />
            ) : null}
            <FormField
                label="Rechnungsempfänger"
                htmlFor="dispo-invoice-recipient"
                error={fieldErrors.invoice_recipient}
            >
                <select
                    id="dispo-invoice-recipient"
                    data-test="dispo-invoice-recipient"
                    className={formSelectClass}
                    value={invoiceRecipient}
                    onChange={(event) =>
                        setInvoiceRecipient(
                            event.target.value as '' | 'customer' | 'agency',
                        )
                    }
                >
                    <option value="">Noch nicht festgelegt</option>
                    <option value="customer">Kunde</option>
                    <option value="agency" disabled={!agencySet}>
                        Agentur
                    </option>
                </select>
            </FormField>
            <FormField
                label="Kampagne"
                htmlFor="dispo-campaign"
                error={fieldErrors.campaign}
                hint="Aus der Kalkulation übernommen; im Dispoauftrag ergänz- und änderbar. Keine Rückschreibung in die Kalkulation."
            >
                <Input
                    id="dispo-campaign"
                    data-test="dispo-campaign"
                    value={campaign}
                    onChange={(event) => setCampaign(event.target.value)}
                    placeholder="Kampagnenname"
                />
            </FormField>
            <FormField
                label="Produkt / Titel"
                htmlFor="dispo-product-title"
                error={fieldErrors.product_title}
            >
                <Input
                    id="dispo-product-title"
                    data-test="dispo-product-title"
                    value={productTitle}
                    onChange={(event) => setProductTitle(event.target.value)}
                    placeholder="Produkt / Titel"
                />
            </FormField>
            <FormField
                label="Briefing-Text (optional)"
                htmlFor="dispo-briefing"
                error={fieldErrors.briefing}
            >
                <textarea
                    id="dispo-briefing"
                    data-test="dispo-briefing"
                    className={formTextareaClass}
                    rows={4}
                    value={briefing}
                    onChange={(event) => setBriefing(event.target.value)}
                    placeholder="Operativer Briefing-Text – nicht die Upload-Kategorie Briefing."
                />
            </FormField>
            <div
                className="space-y-1"
                data-test="dispo-order-campaign-period-primary"
            >
                <ReadOnlyDetail
                    label="Kampagnenzeitraum"
                    value={
                        order.derived_campaign_period_label ??
                        formatOperationalPeriod(
                            order.operational_campaign_starts_on,
                            order.operational_campaign_ends_on,
                        )
                    }
                    testId="dispo-order-campaign-period-value"
                />
                {order.derived_campaign_period_status_label ? (
                    <p
                        className="text-muted-foreground text-xs"
                        data-test="dispo-order-campaign-period-status"
                    >
                        {order.derived_campaign_period_status_label}
                    </p>
                ) : null}
                <p className="text-muted-foreground text-xs">
                    Automatisch aus den Werbemittelpositionen. Änderungen am
                    Gesamtzeitraum erfolgen über die Positionszeiträume – keine
                    unabhängige manuelle Überschreibung.
                </p>
            </div>
            {/* Legacy-Felder bleiben für API/Tests erhalten, aber nicht als parallele UX. */}
            <input
                type="hidden"
                data-test="dispo-operational-campaign-starts-on"
                value={periodStart}
                readOnly
            />
            <input
                type="hidden"
                data-test="dispo-operational-campaign-ends-on"
                value={periodEnd}
                readOnly
            />
            {formError ? <ErrorState message={formError} /> : null}
            <div className="flex justify-end">
                <Button
                    type="button"
                    data-test="dispo-order-header-save"
                    disabled={saving || !dirty}
                    onClick={save}
                >
                    {saving ? 'Speichern…' : 'Kopfdaten speichern'}
                </Button>
            </div>
        </div>
    );
}

function ReadOnlyDetail({
    label,
    value,
    multiline = false,
    testId,
}: {
    label: string;
    value: string | null | undefined;
    multiline?: boolean;
    testId?: string;
}) {
    return (
        <div data-test={testId}>
            <p className="text-muted-foreground text-xs font-medium tracking-wide uppercase">
                {label}
            </p>
            {value != null && value !== '' ? (
                <p
                    className={
                        multiline
                            ? 'mt-1 text-sm whitespace-pre-wrap'
                            : 'mt-1 text-sm font-medium'
                    }
                >
                    {value}
                </p>
            ) : (
                <p className="text-muted-foreground mt-1 text-sm">–</p>
            )}
        </div>
    );
}
