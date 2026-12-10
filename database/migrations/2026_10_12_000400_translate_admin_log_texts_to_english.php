<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The admin area switched from Italian to English: translate the fixed texts already
 * stored in the activity log and booking history so old and new entries read the same.
 */
return new class extends Migration
{
    /** Exact texts */
    protected array $exact = [
        'Accesso effettuato' => 'Logged in',
        'Disconnessione' => 'Logged out',
        'Profilo aggiornato' => 'Profile updated',
        'FAQ generali aggiornate' => 'General FAQs updated',
        'Cache svuotata' => 'Cache cleared',
        'Password reimpostata tramite email' => 'Password reset by email',
        'Richiesta inviata dal sito web' => 'Request submitted on the website',
        'Prenotazione confermata' => 'Booking confirmed',
    ];

    /** Prefixes followed by a name or reference */
    protected array $prefixes = [
        'Accesso non riuscito per ' => 'Failed login for ',
        'Tour creato: ' => 'Tour created: ',
        'Tour aggiornato: ' => 'Tour updated: ',
        'Tour eliminato: ' => 'Tour deleted: ',
        'Tour duplicato: ' => 'Tour duplicated: ',
        'Pagina creata: ' => 'Page created: ',
        'Pagina aggiornata: ' => 'Page updated: ',
        'Pagina eliminata: ' => 'Page deleted: ',
        'Categoria creata: ' => 'Category created: ',
        'Categoria aggiornata: ' => 'Category updated: ',
        'Categoria eliminata: ' => 'Category deleted: ',
        'Destinazione creata: ' => 'Destination created: ',
        'Destinazione aggiornata: ' => 'Destination updated: ',
        'Destinazione eliminata: ' => 'Destination deleted: ',
        'Sezione homepage aggiornata: ' => 'Homepage section updated: ',
        'Voce di menu aggiunta: ' => 'Menu item added: ',
        'Voce di menu aggiornata: ' => 'Menu item updated: ',
        'Voce di menu eliminata: ' => 'Menu item deleted: ',
        'Impostazioni aggiornate: ' => 'Settings updated: ',
        'Amministratore creato: ' => 'Administrator created: ',
        'Amministratore aggiornato: ' => 'Administrator updated: ',
        'Amministratore eliminato: ' => 'Administrator deleted: ',
        'Immagine eliminata: ' => 'Image deleted: ',
        'Reindirizzamento eliminato: ' => 'Redirect deleted: ',
        'Reindirizzamento ' => 'Redirect ',
        'Nuovo tentativo di invio a ' => 'Retried sending to ',
        'Conferma reinviata per ' => 'Confirmation resent for ',
        'PDF rigenerato per ' => 'PDF regenerated for ',
        'Messaggio inviato per ' => 'Message sent for ',
        'Richiesta di ' => 'Inquiry from ',
        'Recensione importata da ' => 'Review imported from ',
        'Recensione di ' => 'Review by ',
        'Prenotazione ' => 'Booking ',
    ];

    public function up(): void
    {
        foreach ($this->exact as $it => $en) {
            DB::table('activity_logs')->where('description', $it)->update(['description' => $en]);
            DB::table('booking_status_histories')->where('note', $it)->update(['note' => $en]);
        }

        DB::table('activity_logs')->select(['id', 'description'])->orderBy('id')->chunkById(500, function ($rows) {
            foreach ($rows as $row) {
                foreach ($this->prefixes as $it => $en) {
                    if (str_starts_with($row->description, $it)) {
                        $text = $en.substr($row->description, strlen($it));
                        $text = str_replace([' modificata', ' confermata', ' eliminata'], [' edited', ' confirmed', ' deleted'], $text);
                        DB::table('activity_logs')->where('id', $row->id)->update(['description' => $text]);
                        break;
                    }
                }
            }
        });
    }

    public function down(): void
    {
        // Log texts are informational: nothing to restore.
    }
};
