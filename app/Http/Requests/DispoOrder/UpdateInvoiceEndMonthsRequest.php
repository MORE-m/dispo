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

            foreach ($months as $index => $month) {
                if (InvoiceEndMonthsContract::isLegacyMonth($month)) {
                    $validator->errors()->add(
                        'months.'.$index,
                        'Neue Rechnungsmonate müssen als Jahr-Monat YYYY-MM angegeben werden.',
                    );

                    continue;
                }

                if (! InvoiceEndMonthsContract::isYearMonth($month)) {
                    $validator->errors()->add(
                        'months.'.$index,
                        'Rechnungsmonate müssen als Jahr-Monat YYYY-MM angegeben werden.',
                    );

                    continue;
                }

                $key = (string) $month;
                if (isset($seen[$key])) {
                    $validator->errors()->add('months.'.$index, 'Rechnungsmonate dürfen nicht doppelt vorkommen.');
                }
                $seen[$key] = true;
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
     * @return list<string>
     */
    public function months(): array
    {
        /** @var list<mixed> $months */
        $months = $this->validated('months') ?? [];

        return array_map(
            static fn (mixed $month): string => (string) $month,
            $months,
        );
    }

    public function restoreAuto(): bool
    {
        return $this->boolean('restore_auto');
    }
}
