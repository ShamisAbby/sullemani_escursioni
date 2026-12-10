<?php

namespace App\Support;

class Money
{
    public const CURRENCIES = ['USD' => 'US Dollar (USD)', 'EUR' => 'Euro (EUR)', 'TZS' => 'Tanzanian Shilling (TZS)'];

    public static function format(float|string|null $amount, ?string $currency = 'USD'): string
    {
        if ($amount === null || $amount === '') {
            return 'Prezzo su richiesta';
        }

        $amount = (float) $amount;
        $decimals = fmod($amount, 1.0) === 0.0 ? 0 : 2;
        $number = number_format($amount, $decimals, ',', '.');

        return match (strtoupper((string) $currency)) {
            'EUR' => '€ '.$number,
            'USD' => 'US$ '.$number,
            default => $number.' '.strtoupper((string) $currency),
        };
    }
}
