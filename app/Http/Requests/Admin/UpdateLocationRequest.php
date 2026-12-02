<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLocationRequest extends FormRequest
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
            'province' => trim((string) $this->input('province', '')),
            'city' => trim((string) $this->input('city', '')),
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
            'province' => ['required', 'string', 'max:100'],
            'city' => [
                'required',
                'string',
                'max:100',
                Rule::unique('locations', 'city')
                    ->where('province', $this->input('province'))
                    ->ignore($this->route('location')?->id),
            ],
        ];
    }
}
