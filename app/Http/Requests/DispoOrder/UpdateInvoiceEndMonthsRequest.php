<?php

namespace App\Http\Requests\DispoOrder;

use App\Models\DispoOrder;
use App\Support\DispoOrder\InvoiceEndMonthsContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateInvoiceEndMonthsRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var DispoOrder $order */
        $order = $this->route('dispoOrder');

        return $this->user()?->can('updateInvoiceEndMonths', $order) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'lock_version' => ['required', 'integer', 'min:1'],
            'months' => [$this->boolean('restore_auto') ? 'sometimes' : 'present', 'array'],
            'months.*' => ['required'],
            'restore_auto' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->boolean('restore_auto')) {
                return;
            }

            $months = $this->input('months', []);
            if (! is_array($months)) {
                return;
            }

            $seen = [];
            $hasLegacy = false;
            $hasYearMonth = false;

            foreach ($months as $index => $month) {
                if (! InvoiceEndMonthsContract::isYearMonth($month)
                    && ! InvoiceEndMonthsContract::isLegacyMonth($month)
                ) {
                    $validator->errors()->add(
                        'months.'.$index,
                        'Rechnungsmonate müssen als Monat 1–12 oder als Jahr-Monat YYYY-MM angegeben werden.',
                    );

                    continue;
                }

                $key = InvoiceEndMonthsContract::isYearMonth($month)
                    ? (string) $month
                    : (string) (int) $month;
                if (isset($seen[$key])) {
                    $validator->errors()->add('months.'.$index, 'Rechnungsmonate dürfen nicht doppelt vorkommen.');
                }
                $seen[$key] = true;

                if (InvoiceEndMonthsContract::isYearMonth($month)) {
                    $hasYearMonth = true;
                } else {
                    $hasLegacy = true;
                }
            }

            if ($hasLegacy && $hasYearMonth) {
                $validator->errors()->add(
                    'months',
                    'Historische Monatsnummern und Jahr-Monate dürfen nicht gemischt werden.',
                );
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'lock_version' => 'Version',
            'months' => 'Rechnungsmonate',
            'months.*' => 'Rechnungsmonat',
            'restore_auto' => 'Automatischen Vorschlag wiederherstellen',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'months.required' => 'Die Monatsauswahl ist erforderlich.',
            'months.present' => 'Die Monatsauswahl ist erforderlich.',
            'months.array' => 'Die Monatsauswahl ist erforderlich.',
        ];
    }

    public function expectedLockVersion(): int
    {
        return (int) $this->validated('lock_version');
    }

    /**
     * @return list<int|string>
     */
    public function months(): array
    {
        /** @var list<mixed> $months */
        $months = $this->validated('months') ?? [];

        return array_map(
            static function (mixed $month): int|string {
                if (InvoiceEndMonthsContract::isYearMonth($month)) {
                    return (string) $month;
                }

                return (int) $month;
            },
            $months,
        );
    }

    public function restoreAuto(): bool
    {
        return $this->boolean('restore_auto');
    }
}
