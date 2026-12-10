<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;

class RegisterRequest extends FormRequest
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
            'name' => trim((string) $this->input('name', '')),
            'email' => Str::lower(trim((string) $this->input('email', ''))),
            'phone' => trim((string) $this->input('phone', '')),
            'recipient_name' => trim((string) $this->input('recipient_name', '')),
            'address_phone' => trim((string) $this->input('address_phone', '')),
            'address' => trim((string) $this->input('address', '')),
            'postal_code' => $this->filled('postal_code')
                ? trim((string) $this->input('postal_code'))
                : null,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $googleEmail = Str::lower((string) session('google_register.email', ''));
        $isGoogle = filled(session('google_register.google_id'))
            && $googleEmail !== ''
            && $googleEmail === Str::lower((string) $this->input('email', ''));

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{8,20}$/', 'unique:'.User::class],
            'password' => $isGoogle
                ? ['nullable', 'string']
                : ['required', 'confirmed', Rules\Password::defaults()],
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'recipient_name' => ['required', 'string', 'max:100'],
            'address_phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{8,20}$/'],
            'address' => ['required', 'string'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Format nomor telepon tidak valid.',
            'address_phone.regex' => 'Format nomor telepon penerima tidak valid.',
            'location_id.required' => 'Kota / Kabupaten wajib dipilih.',
            'location_id.exists' => 'Lokasi yang dipilih tidak valid.',
        ];
    }
}
