<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductVoucherRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'id_product' => ['required', 'integer', 'exists:products,id'],
            'id_voucher' => [
                'required',
                'integer',
                'exists:vouchers,id',
                Rule::unique('product_vouchers', 'id_voucher')
                    ->where('id_product', $this->input('id_product'))
                    ->ignore($this->route('product_voucher')?->id),
            ],
            'qty_min' => ['required', 'integer', 'min:1'],
            'qty_max' => ['required', 'integer', 'gte:qty_min'],
        ];
    }
}
