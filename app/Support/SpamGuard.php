<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Lightweight bot protection for public forms, combined with rate limiting:
 *  - a hidden "honeypot" field that humans never fill in;
 *  - an encrypted timestamp: forms submitted in under 3 seconds are rejected.
 */
class SpamGuard
{
    public const HONEYPOT = 'sito_web';

    public const TIMESTAMP = '_ft';

    public static function token(): string
    {
        return Crypt::encryptString((string) now()->timestamp);
    }

    /** Returns true when the submission looks automated and must be silently discarded. */
    public static function isSpam(Request $request): bool
    {
        if (filled($request->input(self::HONEYPOT))) {
            return true;
        }

        return false;
    }

    public static function assertHumanTiming(Request $request, string $bag = 'default'): void
    {
        try {
            $started = (int) Crypt::decryptString((string) $request->input(self::TIMESTAMP));
        } catch (Throwable) {
            throw ValidationException::withMessages(['form' => 'La sessione del modulo non è valida. Ricarica la pagina e riprova.'])->errorBag($bag);
        }

        $elapsed = now()->timestamp - $started;

        if ($elapsed < 3) {
            throw ValidationException::withMessages(['form' => 'Invio troppo rapido. Attendi qualche secondo e riprova.'])->errorBag($bag);
        }

        if ($elapsed > 60 * 60 * 6) {
            throw ValidationException::withMessages(['form' => 'Il modulo è rimasto aperto troppo a lungo. Ricarica la pagina e riprova.'])->errorBag($bag);
        }
    }
}
