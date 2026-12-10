# Sullemani Escursioni Zanzibar

Sito turistico dinamico in italiano (escursioni a Zanzibar e safari in Tanzania) con pannello di amministrazione **in inglese** su `/admin`, gestione prenotazioni con conferma PDF via email, richieste/preventivi, recensioni moderate e SEO tecnico.

**Stack:** Laravel 12 · PHP 8.2+ · MariaDB/MySQL · Blade + Tailwind CSS 4 + Alpine.js (Vite) · barryvdh/laravel-dompdf · PHPUnit.

---

## 1. Requisiti

| Software | Versione | Note |
|---|---|---|
| PHP | 8.2 – 8.4 | XAMPP 8.2.4 va bene. Estensioni: ctype, curl, dom, fileinfo, gd, mbstring, openssl, pdo_mysql, tokenizer, xml, zip |
| Composer | 2.x | `composer.json` fissa la piattaforma a PHP 8.2.4, quindi i pacchetti installati funzionano con XAMPP anche se Composer gira con un PHP più recente |
| MariaDB / MySQL | MariaDB 10.4+ / MySQL 8+ | XAMPP: MariaDB 10.4.28 |
| Node.js + npm | 18+ | Solo per ricompilare CSS/JS. La cartella `public/build` è già compilata |

> Laravel 13 richiede PHP 8.3: per questo il progetto usa Laravel 12 (compatibile con XAMPP PHP 8.2).

## 2. Installazione locale (XAMPP su macOS)

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/Sullemani_escursioni

# 1. Dipendenze PHP (e, se vuoi ricompilare gli asset, quelle JS)
composer install
npm install && npm run build        # facoltativo: public/build è già incluso

# 2. Configurazione
cp .env.example .env
/Applications/XAMPP/xamppfiles/bin/php artisan key:generate
```

### Database

1. Avvia **MySQL** dal pannello XAMPP (manager-osx).
2. Crea il database (utf8mb4):
   ```bash
   /Applications/XAMPP/xamppfiles/bin/mysql -u root -e "CREATE DATABASE sullemani_escursioni CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
   ```
3. Controlla in `.env`: `DB_CONNECTION=mariadb`, `DB_DATABASE=sullemani_escursioni`, `DB_USERNAME=root`, `DB_PASSWORD=` (vuota di default in XAMPP).
4. Tabelle e contenuti iniziali:
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
   Il seed crea pagine, menu, homepage, FAQ, 5 categorie, 13 destinazioni e i **17 tour** ricavati dal PDF (vedi §6).

### Primo Super Admin

```bash
php artisan admin:create-super-admin
```
Chiede nome, email e password (nessuna password di default è scritta nel codice). Il comando rifiuta di creare un secondo Super Admin.

### Avvio

**Opzione A – server di sviluppo di Laravel (consigliata in locale):**
```bash
php artisan serve
```
Apri http://127.0.0.1:8000 e http://127.0.0.1:8000/admin

> Se usi il PHP di XAMPP: `/Applications/XAMPP/xamppfiles/bin/php artisan serve`.

**Opzione B – Apache di XAMPP con virtual host.** Non aprire il progetto come `http://localhost/Sullemani_escursioni/`: esporrebbe file che devono restare privati. Punta un virtual host alla cartella `public`:

1. In `/Applications/XAMPP/xamppfiles/etc/httpd.conf` togli il commento a `Include etc/extra/httpd-vhosts.conf`.
2. In `/Applications/XAMPP/xamppfiles/etc/extra/httpd-vhosts.conf` aggiungi:
   ```apache
   <VirtualHost *:80>
       ServerName sullemani.test
       DocumentRoot "/Applications/XAMPP/xamppfiles/htdocs/Sullemani_escursioni/public"
       <Directory "/Applications/XAMPP/xamppfiles/htdocs/Sullemani_escursioni/public">
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```
3. Aggiungi `127.0.0.1 sullemani.test` a `/etc/hosts`, riavvia Apache e imposta `APP_URL=http://sullemani.test` nel `.env`.

## 3. Configurazione (`.env`)

| Chiave | Significato |
|---|---|
| `APP_ENV` | `local` in sviluppo, `production` online. **Finché non è `production`, robots.txt e i meta tag bloccano l'indicizzazione** |
| `APP_DEBUG` | `false` in produzione |
| `APP_URL` | Indirizzo completo del sito (serve per link nelle email, sitemap e canonical) |
| `QUEUE_CONNECTION` | `sync` = email e PDF elaborati subito (semplice, locale). `database` = elaborati dalla coda (produzione) |
| `MAIL_*` | Configurazione SMTP (vedi §5) |
| `SESSION_SECURE_COOKIE` | `true` in produzione con HTTPS |

Tutto il resto (nome azienda, email pubblica, WhatsApp, social, notifiche, SEO, Google Analytics, condizioni del PDF) si gestisce da **Admin › Impostazioni**, senza toccare il codice.

## 4. Pannello di amministrazione (`/admin`)

- **Lingua:** il pannello (menu, moduli, messaggi, errori di validazione, email di notifica allo staff, comandi `artisan`) è in **inglese**; il sito pubblico, le email ai clienti e i PDF di conferma restano in **italiano**. I contenuti che compaiono sul sito (tour, pagine, FAQ, testi della homepage, testi alternativi delle immagini) vanno quindi scritti in italiano: i moduli lo ricordano con l'indicazione «(Italian)».

- **Ruoli:** un solo **Super Admin** (accesso completo) e più **Amministratori** con permessi per modulo: tour, categorie/destinazioni, prenotazioni, richieste, recensioni, media, contenuti, SEO. Impostazioni globali, account e registro attività sono riservati al Super Admin.
- **Unicità del Super Admin:** garantita sia dal database (indice univoco su `users.super_admin_slot`) sia dall'applicazione (il ruolo non è assegnabile da form né via mass assignment; il Super Admin non può essere eliminato, disattivato o declassato).
- **Recupero di emergenza** (solo con accesso al server):
  ```bash
  php artisan admin:recover-super-admin email@account-esistente.it
  ```
  trasferisce il ruolo a un amministratore esistente.
- I permessi sono verificati lato server (middleware `permission:*` e `can:super-admin`), non solo nascondendo i menu.
- Password dimenticata: link «Password dimenticata?» nella pagina di accesso (richiede email funzionanti).

### Moduli
Dashboard (con elenco «Da completare») · Tour ed escursioni (opzioni e prezzi, itinerario, inclusi/esclusi, FAQ, galleria, collegamenti, SEO, duplica, anteprima, pubblica/ritira) · Categorie · Destinazioni · FAQ generali · Prenotazioni · Registro email · Richieste e contatti · Recensioni · Libreria media · Homepage · Pagine (incluse quelle legali) · Menu · SEO e reindirizzamenti · Impostazioni · Amministratori · Registro attività · Manutenzione e backup.

### Statistiche e modalità manutenzione

- **Analytics** (`/admin/statistiche` e sezione nella dashboard): visitatori, pagine viste, richieste di prenotazione e tasso di conversione per *Oggi / 7 giorni / 30 giorni / 12 mesi* o per un intervallo di date personalizzato; tour e pagine più visti, sorgenti di traffico, dispositivi e lingue. Statistiche senza cookie: IP e user agent non vengono salvati (solo un hash che cambia ogni giorno); bot e staff loggato non sono conteggiati. I dati più vecchi di 25 mesi vengono cancellati da `model:prune` (scheduler). Permesso: *Website analytics*.
- **Modalità manutenzione** (*Maintenance & backup*, solo Super Admin): interruttore on/off. I visitatori vedono una pagina "Torniamo subito" (HTTP 503 + `Retry-After`), l'area admin resta accessibile e lo staff loggato può continuare a navigare il sito. Messaggio personalizzabile e anteprima.

## 5. Prenotazioni, email e PDF

1. Il viaggiatore invia la richiesta dalla pagina del tour → stato **In attesa**, codice univoco (es. `SEZ-26-7KQ4MX`).
   Il totale è calcolato **sul server** dai prezzi in database; se il prezzo non esiste resta «da definire».
2. Email automatiche: riepilogo al cliente (con link firmato per vedere lo stato) e notifica allo staff (indirizzi in *Impostazioni › Contatti*).
3. Dal pannello si verifica, si contatta il cliente (WhatsApp/email/telefono), si aggiungono note e si cambia stato.
4. **Conferma prenotazione** (azione esplicita con casella di verifica): imposta data, partecipanti, prezzo finale e pick-up, genera il **PDF** (salvato in `storage/app/private/confirmations`, non accessibile dal web) e lo invia **in allegato** al cliente. Ripetere l'azione non invia doppioni; per reinviare c'è «Reinvia conferma».
5. Ogni email è registrata in *Registro email*: se l'invio fallisce la prenotazione resta salvata, l'errore è visibile e si può premere **Riprova**.

### Configurare l'invio delle email
Nel `.env`, ad esempio:
```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.tuoprovider.com
MAIL_PORT=587
MAIL_USERNAME=prenotazioni@tuodominio.com
MAIL_PASSWORD=********
MAIL_FROM_ADDRESS=prenotazioni@tuodominio.com
MAIL_FROM_NAME="Sullemani Escursioni Zanzibar"
```
Poi `php artisan config:clear` e prova da *Impostazioni › Email › Invia un'email di prova*. Con `MAIL_MAILER=log` (default) le email vengono solo scritte in `storage/logs`.

### Coda e cron in produzione
Con `QUEUE_CONNECTION=database` aggiungi **un** cron sul server:
```
* * * * * cd /percorso/del/progetto && php artisan schedule:run >> /dev/null 2>&1
```
Lo scheduler elabora la coda ogni minuto (`queue:work --stop-when-empty`) e ritenta le email fallite ogni 15 minuti (`emails:retry-failed`). In alternativa, su un VPS, un processo permanente `php artisan queue:work --tries=3` gestito da Supervisor.

## 6. Contenuti dei tour (import dal PDF)

Fonte: `info/ZANZIBAR TOURS & EXCURSIONS.pdf` (18 pacchetti). I testi italiani sono in `database/seeders/data/tours.php`.

- I pacchetti 1 e 2 (Mnemba con/senza pranzo) sono **un solo tour con due opzioni**, per evitare due pagine quasi identiche.
- **Nessun prezzo, orario, punto di ritrovo o durata è stato inventato**: dove il PDF non lo indica, il campo è vuoto e il sito mostra «Prezzo su richiesta».
- I servizi segnati «[to be confirmed]» sono importati come **«da confermare»**: visibili al team, **nascosti** sul sito e nei PDF.
- Ogni tour ha le **Note da verificare** (es. il conflitto del pacchetto 14, intitolato «Serengeti» ma con itinerario Tarangire + Ngorongoro).

Import ripetibile, senza duplicati:
```bash
php artisan content:import-tours            # crea solo i tour mancanti, non tocca quelli modificati
php artisan content:import-tours --update   # sovrascrive con i testi del file (le foto restano)
```

### Programmi safari (info/New Note 1-3.pdf)

- `database/seeders/data/safari_notes.php`: testi italiani dei programmi safari presi dalle note (nessun prezzo inventato, foto non importate).
- New Note 1 completa il safari di 5 giorni (PDF n. 15) con programma giorno per giorno e alloggi; New Note 2 (6 giorni / 5 notti) e New Note 3 (2 giorni / 1 notte) sono nuovi tour.
- Su un sito già installato basta `php artisan migrate`: i nuovi tour vengono creati e il tour di 5 giorni viene aggiornato solo nei campi non modificati dall'admin (gli altri sono segnalati nelle note da verificare).

## 7. SEO

Title e meta description per pagina (modificabili), canonical, Open Graph/Twitter, breadcrumb, JSON-LD (`TravelAgency`, `WebSite`, `TouristTrip`, `BreadcrumbList`, `FAQPage`). `Offer` e `AggregateRating` compaiono **solo** con prezzi reali e recensioni approvate. Sitemap `/sitemap.xml`, `/robots.txt`, reindirizzamenti 301 automatici quando cambia uno slug, pagina 404 personalizzata, verifica Google Search Console e GA4 (caricato solo dopo il consenso cookie) da *Impostazioni › SEO*.

Le frasi di ricerca su cui è pensata ogni pagina sono nel campo interno «Ricerche target» di ciascun tour: sono ipotesi da validare con Search Console / strumenti di keyword research, non dati di volume verificati. Nessun posizionamento può essere garantito.

## 8. Test automatici

```bash
php artisan test
```
53 test (370 asserzioni) su: pagine pubbliche e SEO, prezzi calcolati sul server, validazione e anti-spam, doppio invio, conferma con PDF e invio unico, permessi, unicità e protezione del Super Admin, comandi di setup/recupero, recensioni moderate, richieste, media, import idempotente. I test usano SQLite in memoria: non toccano il database di XAMPP.

## 9. Messa online

1. Hosting con PHP 8.2+, MySQL/MariaDB, accesso SSH e possibilità di puntare il dominio alla cartella `public`.
2. Carica il progetto **senza** `node_modules`; esegui `composer install --no-dev --optimize-autoloader`.
3. `.env` di produzione: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://tuodominio`, credenziali DB e SMTP, `SESSION_SECURE_COOKIE=true`, `QUEUE_CONNECTION=database`.
4. `php artisan key:generate` (solo la prima volta), `php artisan migrate --force --seed`, `php artisan storage:link`, `php artisan admin:create-super-admin`.
5. `php artisan config:cache && php artisan route:cache && php artisan view:cache`.
6. Cron dello scheduler (§5) e certificato HTTPS.
7. Permessi di scrittura per il web server su `storage/` e `bootstrap/cache/`.

## 10. Backup e ripristino

- **Database** (ogni giorno): `mysqldump -u UTENTE -p sullemani_escursioni > backup-$(date +%F).sql`
- **File:** `storage/app/public` (foto) e `storage/app/private` (PDF di conferma).
- **`.env`:** copia sicura offline (contiene `APP_KEY`: senza, link firmati e dati cifrati non sono più validi).
- **Ripristino:** crea il DB vuoto → `mysql -u UTENTE -p sullemani_escursioni < backup.sql` → ripristina le cartelle `storage/app/*` → `php artisan storage:link` → `php artisan optimize:clear`.

## 11. Problemi comuni

| Problema | Soluzione |
|---|---|
| Pagina bianca / errore 500 | Controlla `storage/logs/laravel-*.log`; verifica permessi di `storage/` e `bootstrap/cache/` |
| `SQLSTATE[HY000] [2002]` | MySQL di XAMPP non avviato, oppure `DB_HOST`/`DB_PORT` errati |
| Foto non visibili | `php artisan storage:link` e `APP_URL` corretto |
| Stile assente | `npm run build` (o verifica che esista `public/build/manifest.json`) |
| Email non arrivano | `MAIL_MAILER` non è `log`? Controlla *Registro email* e usa «Riprova» |
| Modifiche al `.env` ignorate | `php artisan config:clear` |
| «Pagina scaduta» (419) inviando un modulo | Sessione scaduta: ricarica la pagina |
| Troppi tentativi (429) | Limite anti-spam/accessi: attendi un minuto |

## Struttura essenziale

```
app/Http/Controllers         pagine pubbliche (+ Admin/ per il pannello)
app/Services                 prenotazioni, prezzi, PDF, email, media, tour
app/Models, app/Enums        modello dati e stati
database/migrations          schema
database/seeders/data        contenuti iniziali (tour, categorie, destinazioni)
resources/views/public       sito pubblico      resources/views/admin  pannello
resources/views/emails, pdf  email e PDF di conferma
docs/PHASE1_INSPECTION.md    analisi iniziale e informazioni da verificare
info/                        materiali originali (non modificati)
```
