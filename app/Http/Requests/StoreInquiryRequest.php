<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => mb_strtolower(trim((string) $this->input('email'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^\+?[0-9\s().\-]{6,40}$/'],
            'tour_id' => ['nullable', 'integer', Rule::exists('tours', 'id')->where('status', 'published')->whereNull('deleted_at')],
            'preferred_dates' => ['nullable', 'string', 'max:120'],
            'travelers' => ['nullable', 'integer', 'min:1', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:4000'],
            'privacy' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'Inserisci un numero di telefono valido, con prefisso internazionale (es. +39 …).',
            'privacy.accepted' => 'Per inviare il messaggio devi accettare l\'informativa sulla privacy.',
            'message.min' => 'Scrivi qualche dettaglio in più (almeno 10 caratteri).',
        ];
    }

    public function attributes(): array
    {
        return [
            'tour_id' => 'escursione',
            'preferred_dates' => 'date preferite',
            'travelers' => 'numero di viaggiatori',
            'message' => 'messaggio',
        ];
    }
}
