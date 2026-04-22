<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CompleteProfileRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'phone_number' => ['required', 'string', 'min:10', 'max:20'],

            // User profile data
            'full_name' => ['required', 'string', 'max:255'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'address' => ['required', 'string'],
            'country' => ['required', 'string', 'size:2'],
            'id_type' => ['required', 'string', Rule::in(['KTP', 'passport'])],
            'id_number' => ['required', 'string', 'max:255'],

            // Bank account data
            'bank_full_name' => ['required', 'string', 'max:255'],
            'bank_date_of_birth' => ['required', 'date', 'before:today'],
            'bank_address' => ['required', 'string'],
            'bank_country' => ['required', 'string', 'size:2'],
            'bank_id_type' => ['required', 'string', Rule::in(['KTP', 'passport'])],
            'bank_id_number' => ['required', 'string', 'max:255', 'different:id_number'],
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
            'phone_number.required' => 'Phone number is required',
            'phone_number.min' => 'Phone number must be at least 10 characters',
            'phone_number.max' => 'Phone number must not exceed 20 characters',

            'full_name.required' => 'Full name is required',
            'date_of_birth.required' => 'Date of birth is required',
            'date_of_birth.before' => 'Date of birth must be in the past',
            'address.required' => 'Address is required',
            'country.required' => 'Country code is required',
            'country.size' => 'Country code must be 2 characters',
            'id_type.required' => 'ID type is required',
            'id_type.in' => 'ID type must be either KTP or passport',
            'id_number.required' => 'ID number is required',

            'bank_full_name.required' => 'Bank account full name is required',
            'bank_date_of_birth.required' => 'Bank account date of birth is required',
            'bank_date_of_birth.before' => 'Bank account date of birth must be in the past',
            'bank_address.required' => 'Bank account address is required',
            'bank_country.required' => 'Bank account country code is required',
            'bank_country.size' => 'Bank account country code must be 2 characters',
            'bank_id_type.required' => 'Bank account ID type is required',
            'bank_id_type.in' => 'Bank account ID type must be either KTP or passport',
            'bank_id_number.required' => 'Bank account ID number is required',
            'bank_id_number.different' => 'Bank account ID number must be different from profile ID number',
        ];
    }
}
