<?php

namespace App\Http\Requests;

use App\Models\Tour;
use App\Models\TourOption;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'full_name' => trim((string) $this->input('full_name')),
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'phone' => trim((string) $this->input('phone')),
            'children' => $this->input('children', 0) === null || $this->input('children') === '' ? 0 : $this->input('children'),
        ]);
    }

    public function rules(): array
    {
        /** @var Tour $tour */
        $tour = $this->route('tour');
        $hasOptions = $tour->activeOptions()->exists();

        return [
            'tour_option_id' => [
                $hasOptions ? 'required' : 'nullable',
                'integer',
                Rule::exists('tour_options', 'id')->where('tour_id', $tour->id)->where('is_active', true),
            ],
            'travel_date' => ['required', 'date_format:Y-m-d', 'after:today', 'before:'.now()->addYears(2)->toDateString()],
            'adults' => ['required', 'integer', 'min:1', 'max:60'],
            'children' => ['nullable', 'integer', 'min:0', 'max:40'],
            'full_name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'phone' => ['required', 'string', 'max:40', 'regex:/^\+?[0-9\s().\-]{6,40}$/'],
            'country' => ['nullable', 'string', 'max:80'],
            'pickup_location' => ['nullable', 'string', 'max:190'],
            'special_requests' => ['nullable', 'string', 'max:2000'],
            'preferred_contact' => ['required', Rule::in(['email', 'whatsapp', 'phone'])],
            'privacy' => ['accepted'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var Tour $tour */
                $tour = $this->route('tour');
                $option = $this->filled('tour_option_id') ? TourOption::find($this->integer('tour_option_id')) : null;
                $total = $this->integer('adults') + $this->integer('children');

                $min = $option?->min_participants ?? $tour->min_participants;
                $max = $option?->max_participants ?? $tour->max_participants;

                if ($min && $total < $min) {
                    $validator->errors()->add('adults', "Questa esperienza richiede almeno {$min} partecipanti.");
                }
                if ($max && $total > $max) {
                    $validator->errors()->add('adults', "Questa esperienza accetta al massimo {$max} partecipanti.");
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'tour_option_id.required' => 'Scegli una delle opzioni disponibili.',
            'travel_date.after' => 'Scegli una data a partire da domani.',
            'travel_date.before' => 'Puoi richiedere date fino a due anni da oggi.',
            'phone.regex' => 'Inserisci un numero di telefono valido, con prefisso internazionale (es. +39 …).',
            'privacy.accepted' => 'Per inviare la richiesta devi accettare l\'informativa sulla privacy.',
        ];
    }

    public function attributes(): array
    {
        return [
            'tour_option_id' => 'opzione',
            'travel_date' => 'data preferita',
            'adults' => 'adulti',
            'children' => 'bambini',
            'full_name' => 'nome e cognome',
            'pickup_location' => 'hotel o luogo di partenza',
            'special_requests' => 'richieste particolari',
            'preferred_contact' => 'metodo di contatto preferito',
        ];
    }
}
