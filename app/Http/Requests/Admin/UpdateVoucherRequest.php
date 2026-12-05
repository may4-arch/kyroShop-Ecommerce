<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateVoucherRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => Str::upper(trim((string) $this->input('code', ''))),
            'type_voucher' => $this->input('type_voucher', 'general'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('vouchers', 'code')->ignore($this->route('voucher')?->id),
            ],
            'type' => ['required', 'in:percent,fixed'],
            'type_voucher' => ['required', 'in:general,products'],
            'value' => [
                'required',
                'numeric',
                'min:0',
                'max:9999999999.99',
                Rule::when($this->input('type') === 'percent', ['max:100']),
            ],
            'min_order' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'quota' => ['required', 'integer', 'min:0'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ];
    }
}
