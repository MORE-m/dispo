<?php

namespace App\Http\Requests\DispoOrder;

use Illuminate\Foundation\Http\FormRequest;

final class UpdatePeriodUnknownRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'lock_version' => ['required', 'integer', 'min:0'],
            'period_unknown_exception' => ['required', 'boolean'],
            'period_unknown_reason' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function expectedLockVersion(): int
    {
        return (int) $this->validated('lock_version');
    }

    public function exception(): bool
    {
        return (bool) $this->boolean('period_unknown_exception');
    }

    public function reason(): ?string
    {
        $raw = $this->validated('period_unknown_reason') ?? null;

        return $raw === null ? null : (string) $raw;
    }
}
