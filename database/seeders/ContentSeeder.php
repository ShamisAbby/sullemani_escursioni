<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\HomeSection;
use App\Models\MenuItem;
use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Initial Italian website content (pages, homepage, menus, general FAQ).
 * Safe to run again: existing records are never overwritten.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $this->pages();
        $this->homeSections();
        $this->menus();
        $this->faqs();
    }

    protected function pages(): void
    {
        $pages = [
            [
                'slug' => 'chi-siamo', 'title' => 'Chi siamo', 'template' => 'about', 'status' => 'published', 'sort_order' => 1,
                'excerpt' => 'Sullemani Escursioni Zanzibar: escursioni, tour e safari organizzati da una guida locale con 12 anni di esperienza.',
                'body' => <<<'HTML'
<p>Dietro Sullemani Escursioni Zanzibar c'è una guida locale con <strong>12 anni di esperienza</strong> nel turismo, formata allo <strong>Zanzibar Institute of Tourism Development (ZIToD)</strong>.</p>
<p>Organizziamo escursioni sull'isola e nel suo mare – da Mnemba a Nakupenda, da Stone Town alla Jozani Forest – e safari nei parchi della Tanzania, per far vivere ai viaggiatori una Zanzibar autentica, al di là delle cartoline.</p>
<h2>Come lavoriamo</h2>
<p>Ogni richiesta viene letta e gestita personalmente. Prima di confermare un'escursione verifichiamo la disponibilità per le tue date e ti inviamo una conferma scritta con tutti i dettagli, così sai sempre cosa aspettarti.</p>
<p>Hai un'idea di viaggio particolare? Scrivici: possiamo costruire insieme un programma su misura.</p>
HTML,
                'seo_title' => 'Chi siamo – guida locale a Zanzibar con 12 anni di esperienza',
                'seo_description' => 'Sullemani Escursioni Zanzibar: escursioni e safari organizzati da una guida locale con 12 anni di esperienza, formata allo Zanzibar Institute of Tourism Development.',
                'review_notes' => "The «About» PDF only contains: name, 12 years of experience, ZIToD training.\nTo add: founder's name and story, languages spoken by the guides (Italian?), licences, team photos.",
            ],
            [
                'slug' => 'privacy-policy', 'title' => 'Privacy Policy', 'template' => 'legal', 'status' => 'published', 'show_in_footer' => true, 'sort_order' => 10,
                'excerpt' => 'Come trattiamo i dati personali che ci affidi attraverso questo sito.',
                'body' => <<<'HTML'
<h2>Titolare del trattamento</h2>
<p>Il titolare del trattamento è [titolare]. Per qualsiasi richiesta relativa ai tuoi dati puoi contattarci tramite [contatto].</p>
<h2>Quali dati raccogliamo</h2>
<ul>
<li><strong>Richieste di prenotazione</strong>: nome e cognome, email, telefono/WhatsApp, paese di residenza, escursione, opzione e data scelte, numero di partecipanti, hotel o zona di soggiorno, richieste particolari, metodo di contatto preferito.</li>
<li><strong>Richieste di informazioni e preventivi</strong>: nome, email, telefono (facoltativo), escursione di interesse, date, numero di viaggiatori e messaggio.</li>
<li><strong>Recensioni</strong>: nome, email (non pubblicata), città o paese, valutazione e testo della recensione.</li>
<li><strong>Dati tecnici</strong>: indirizzo IP e informazioni sul browser, registrati per sicurezza e per prevenire abusi dei moduli.</li>
</ul>
<h2>Perché li trattiamo</h2>
<p>Usiamo i dati per rispondere alle tue richieste, verificare la disponibilità, organizzare e confermare le escursioni, inviarti le comunicazioni relative alla prenotazione e, nel caso delle recensioni, pubblicarle dopo la moderazione. La base giuridica è l'esecuzione di misure precontrattuali e contrattuali richieste da te e, per le recensioni, il tuo consenso.</p>
<h2>Per quanto tempo</h2>
<p>Conserviamo i dati per il tempo necessario a gestire la richiesta e la prenotazione e ad adempiere agli obblighi di legge, dopodiché vengono cancellati o resi anonimi.</p>
<h2>Con chi li condividiamo</h2>
<p>I dati non vengono venduti. Possono essere comunicati, solo per quanto necessario, ai fornitori dei servizi inclusi nell'escursione (ad esempio trasporti o strutture) e ai fornitori tecnici che gestiscono il sito e l'invio delle email.</p>
<h2>I tuoi diritti</h2>
<p>Puoi chiedere in qualsiasi momento l'accesso ai tuoi dati, la loro rettifica o cancellazione, la limitazione del trattamento, la portabilità e opporti al trattamento, scrivendoci tramite [contatto]. Se risiedi nell'Unione Europea puoi inoltre proporre reclamo all'autorità di controllo del tuo paese (in Italia, il Garante per la protezione dei dati personali).</p>
<h2>Cookie</h2>
<p>Per informazioni sui cookie consulta la <a href="/cookie-policy">Cookie Policy</a>.</p>
HTML,
                'seo_title' => 'Privacy Policy',
                'seo_description' => 'Informativa sul trattamento dei dati personali raccolti tramite il sito di Sullemani Escursioni Zanzibar.',
                'review_notes' => "Base text written to match how the website actually works: have it checked by a privacy adviser.\nFill in the legal company name and public email in Settings › Company (they automatically replace [titolare] and [contatto]).\nState the exact data retention periods.",
            ],
            [
                'slug' => 'cookie-policy', 'title' => 'Cookie Policy', 'template' => 'legal', 'status' => 'published', 'show_in_footer' => true, 'sort_order' => 11,
                'excerpt' => 'Quali cookie utilizza questo sito e come gestirli.',
                'body' => <<<'HTML'
<h2>Cookie tecnici</h2>
<p>Questo sito utilizza cookie tecnici indispensabili al suo funzionamento: un cookie di sessione, che mantiene i dati inseriti nei moduli durante la navigazione, e un cookie di sicurezza che protegge i moduli da invii non autorizzati. Questi cookie non richiedono il consenso e vengono eliminati alla fine della sessione o dopo poche ore.</p>
<h2>Cookie statistici</h2>
<p>Se attivato dal titolare, il sito può utilizzare Google Analytics 4 per raccogliere statistiche aggregate sulle visite. Questi cookie vengono installati <strong>solo dopo il tuo consenso</strong>, espresso tramite il banner. Puoi cambiare scelta in qualsiasi momento con il link «Preferenze cookie» in fondo alla pagina.</p>
<p>La tua scelta viene ricordata nella memoria locale del browser, senza cookie aggiuntivi.</p>
<h2>Collegamenti esterni</h2>
<p>I pulsanti WhatsApp aprono il servizio di WhatsApp solo quando li tocchi: da quel momento si applicano le condizioni e l'informativa di WhatsApp.</p>
<h2>Come gestire i cookie</h2>
<p>Puoi eliminare o bloccare i cookie dalle impostazioni del tuo browser. Bloccando i cookie tecnici alcune funzioni del sito, come l'invio dei moduli, potrebbero non funzionare.</p>
<p>Titolare: [titolare] – contatti: [contatto].</p>
HTML,
                'seo_title' => 'Cookie Policy',
                'seo_description' => 'Informativa sui cookie utilizzati dal sito di Sullemani Escursioni Zanzibar.',
                'review_notes' => 'Base text matching how the website works: have it checked by a privacy adviser.',
            ],
            [
                'slug' => 'termini-e-condizioni', 'title' => 'Termini e condizioni', 'template' => 'legal', 'status' => 'draft', 'show_in_footer' => true, 'sort_order' => 12,
                'excerpt' => 'Condizioni generali per la richiesta e la prenotazione delle escursioni.',
                'body' => <<<'HTML'
<h2>Richieste di prenotazione</h2>
<p>L'invio di una richiesta tramite il sito, l'email o WhatsApp non costituisce una prenotazione definitiva. La prenotazione è confermata solo con la nostra conferma scritta, che riporta un codice di prenotazione e i dettagli del servizio.</p>
<h2>Prezzi</h2>
<p>[Da completare: valuta, cosa comprendono i prezzi, eventuali supplementi.]</p>
<h2>Pagamento</h2>
<p>[Da completare: modalità e tempi di pagamento, eventuale acconto.]</p>
<h2>Modifiche e cancellazioni</h2>
<p>Per modifiche e cancellazioni consulta la Politica di cancellazione.</p>
<h2>Responsabilità e sicurezza</h2>
<p>[Da completare.]</p>
<h2>Condizioni meteo e del mare</h2>
<p>[Da completare: cosa succede se un'escursione non può svolgersi per maltempo o maree.]</p>
HTML,
                'seo_title' => 'Termini e condizioni',
                'seo_description' => 'Termini e condizioni per la prenotazione delle escursioni di Sullemani Escursioni Zanzibar.',
                'review_notes' => 'UNPUBLISHED DRAFT: the commercial terms (prices, payments, liability, weather) are not in the documents provided. Complete and publish.',
            ],
            [
                'slug' => 'politica-di-cancellazione', 'title' => 'Politica di cancellazione', 'template' => 'legal', 'status' => 'draft', 'show_in_footer' => true, 'sort_order' => 13,
                'excerpt' => 'Come modificare o annullare una prenotazione.',
                'body' => <<<'HTML'
<h2>Cancellazione da parte del cliente</h2>
<p>[Da completare: termini di preavviso ed eventuali penali.]</p>
<h2>Cancellazione da parte nostra</h2>
<p>[Da completare: ad esempio per maltempo o condizioni del mare non sicure.]</p>
<h2>Come richiedere una modifica o una cancellazione</h2>
<p>Scrivici indicando il codice di prenotazione tramite [contatto].</p>
HTML,
                'seo_title' => 'Politica di cancellazione',
                'seo_description' => 'Politica di cancellazione e modifica delle prenotazioni di Sullemani Escursioni Zanzibar.',
                'review_notes' => 'UNPUBLISHED DRAFT: the cancellation policy is not in the documents provided. Complete and publish.',
            ],

            // System pages: editable intro texts and SEO for fixed routes
            [
                'slug' => 'escursioni', 'title' => 'Escursioni a Zanzibar e safari in Tanzania', 'template' => 'system', 'status' => 'published',
                'excerpt' => 'Mare, isole, cultura e natura a Zanzibar, e safari nei parchi della Tanzania. Scegli l\'esperienza e chiedici la disponibilità per le tue date.',
                'seo_title' => 'Tutte le escursioni a Zanzibar e i safari in Tanzania',
                'seo_description' => 'Escursioni a Zanzibar e safari in Tanzania con guida locale: Mnemba, Nakupenda, Prison Island, Stone Town, Safari Blue, Jozani, Mikumi, Serengeti e Nyerere.',
            ],
            [
                'slug' => 'destinazioni', 'title' => 'Destinazioni', 'template' => 'system', 'status' => 'published',
                'excerpt' => 'Dalle isole e dai banchi di sabbia di Zanzibar ai grandi parchi della Tanzania: i luoghi delle nostre escursioni.',
                'seo_title' => 'Cosa vedere a Zanzibar e in Tanzania: le destinazioni',
                'seo_description' => 'Le destinazioni delle nostre escursioni: Stone Town, Mnemba, Nakupenda, Prison Island, Jozani Forest, il sud di Zanzibar e i parchi della Tanzania.',
            ],
            [
                'slug' => 'tour-privati', 'title' => 'Tour privati e su misura', 'template' => 'system', 'status' => 'published',
                'excerpt' => 'Preferisci un\'esperienza riservata al tuo gruppo o un programma costruito intorno ai tuoi interessi? Raccontaci il viaggio che hai in mente.',
                'body' => "<p>Che tu viaggi in coppia, in famiglia o con un gruppo di amici, possiamo studiare insieme un programma su misura: più escursioni combinate, ritmi diversi, safari abbinati al soggiorno sull'isola.</p>\n<p>Indicaci nella richiesta di preventivo le date, il numero di persone, dove alloggi e cosa ti piacerebbe fare: ti risponderemo con una proposta e i relativi prezzi.</p>",
                'seo_title' => 'Tour privati e su misura a Zanzibar e in Tanzania',
                'seo_description' => 'Tour privati e programmi su misura a Zanzibar e in Tanzania: escursioni e safari organizzati per il tuo gruppo da una guida locale.',
                'review_notes' => 'Mark on each tour (tick «Available as a private tour») which excursions are really available privately: the PDF does not say.',
            ],
            [
                'slug' => 'faq', 'title' => 'Domande frequenti', 'template' => 'system', 'status' => 'published',
                'excerpt' => 'Le risposte alle domande più comuni su richieste, conferme ed escursioni.',
                'seo_title' => 'Domande frequenti su escursioni e prenotazioni',
                'seo_description' => 'Domande frequenti su come richiedere e prenotare escursioni a Zanzibar e safari in Tanzania con Sullemani Escursioni.',
            ],
            [
                'slug' => 'contatti', 'title' => 'Contatti', 'template' => 'system', 'status' => 'published',
                'excerpt' => 'Hai una domanda su un\'escursione o vuoi organizzare il tuo soggiorno a Zanzibar? Scrivici: ti rispondiamo personalmente.',
                'seo_title' => 'Contatti',
                'seo_description' => 'Contatta Sullemani Escursioni Zanzibar per informazioni su escursioni, tour privati e safari in Tanzania.',
            ],
            [
                'slug' => 'richiedi-preventivo', 'title' => 'Richiedi un preventivo', 'template' => 'system', 'status' => 'published',
                'excerpt' => 'Indicaci le escursioni che ti interessano, le date e il numero di viaggiatori: ti invieremo una proposta con disponibilità e prezzi.',
                'seo_title' => 'Richiedi un preventivo per escursioni a Zanzibar',
                'seo_description' => 'Richiedi un preventivo gratuito per escursioni a Zanzibar, tour privati e safari in Tanzania.',
            ],
        ];

        foreach ($pages as $data) {
            Page::firstOrCreate(['slug' => $data['slug']], $data);
        }
    }

    protected function homeSections(): void
    {
        $sections = [
            [
                'key' => 'hero', 'label' => 'Intestazione', 'sort_order' => 1,
                'title' => 'Zanzibar e la Tanzania, con una guida locale',
                'subtitle' => 'Isole, banchi di sabbia, Stone Town e safari nei grandi parchi: escursioni organizzate da una guida locale con 12 anni di esperienza.',
                'data' => [
                    'cta_primary_label' => 'Scopri le escursioni', 'cta_primary_url' => '/escursioni',
                    'cta_secondary_label' => 'Richiedi un preventivo', 'cta_secondary_url' => '/richiedi-preventivo',
                    'slides' => [],
                ],
            ],
            [
                'key' => 'intro', 'label' => 'Presentazione', 'sort_order' => 2,
                'title' => 'Un\'isola da scoprire con chi la conosce',
                'subtitle' => 'Dal mare di Mnemba ai vicoli di Stone Town, fino alla savana della Tanzania: ti accompagniamo nelle esperienze più belle, organizzate con cura.',
                'body' => "Sullemani Escursioni Zanzibar nasce dall'esperienza di una guida locale che lavora nel turismo da 12 anni e si è formata allo Zanzibar Institute of Tourism Development.\n\nOgni richiesta viene seguita personalmente: verifichiamo la disponibilità, rispondiamo alle tue domande e ti confermiamo tutto per iscritto prima della partenza.",
                'data' => ['cta_primary_label' => 'Chi siamo', 'cta_primary_url' => '/chi-siamo'],
            ],
            [
                'key' => 'featured_zanzibar', 'label' => 'Tour di Zanzibar in evidenza', 'sort_order' => 3,
                'title' => 'Escursioni a Zanzibar',
                'subtitle' => 'Mare cristallino, isole e cultura swahili: le esperienze più amate dell\'isola.',
                'data' => ['cta_primary_label' => 'Tutte le escursioni', 'cta_primary_url' => '/categorie/tour-zanzibar'],
            ],
            [
                'key' => 'experiences', 'label' => 'Tipi di esperienza', 'sort_order' => 4,
                'title' => 'Che viaggio stai sognando?',
                'subtitle' => 'Scegli il tipo di esperienza e trova l\'escursione giusta per te.',
                'data' => ['items' => [
                    ['title' => 'Escursioni in mare', 'text' => 'Snorkeling, banchi di sabbia e isole nell\'Oceano Indiano.', 'icon' => 'boat', 'url' => '/categorie/escursioni-in-mare'],
                    ['title' => 'Cultura e storia', 'text' => 'Stone Town, l\'Isola delle Spezie e la vita dei villaggi.', 'icon' => 'flag', 'url' => '/categorie/esperienze-culturali'],
                    ['title' => 'Natura e avventura', 'text' => 'Jozani Forest, grotte, spiagge nascoste e quad.', 'icon' => 'leaf', 'url' => '/categorie/natura-e-avventura'],
                    ['title' => 'Safari in Tanzania', 'text' => 'Dalla spiaggia alla savana, in giornata o per più giorni.', 'icon' => 'binoculars', 'url' => '/categorie/safari-in-tanzania'],
                ]],
            ],
            [
                'key' => 'featured_safari', 'label' => 'Safari in evidenza', 'sort_order' => 5,
                'title' => 'Safari in Tanzania',
                'subtitle' => 'Dalla spiaggia alla savana: safari di un giorno o di più giorni, con partenza da Zanzibar.',
                'data' => ['cta_primary_label' => 'Tutti i safari', 'cta_primary_url' => '/categorie/safari-in-tanzania'],
            ],
            [
                'key' => 'why_us', 'label' => 'Perché viaggiare con noi', 'sort_order' => 6,
                'title' => 'Perché viaggiare con Sullemani',
                'subtitle' => 'Un modo semplice e trasparente di organizzare le tue escursioni.',
                'data' => ['items' => [
                    ['title' => 'Guida locale esperta', 'text' => '12 anni di esperienza nel turismo e una formazione allo Zanzibar Institute of Tourism Development.', 'icon' => 'compass'],
                    ['title' => 'Conferma scritta', 'text' => 'Ogni prenotazione confermata riceve un documento PDF con codice, data, partecipanti e dettagli del servizio.', 'icon' => 'shield'],
                    ['title' => 'Programmi su misura', 'text' => 'Puoi combinare più escursioni o chiederci un programma costruito intorno ai tuoi interessi.', 'icon' => 'heart'],
                    ['title' => 'Contatto diretto', 'text' => 'Parli direttamente con noi, via email o WhatsApp, prima, durante e dopo il viaggio.', 'icon' => 'chat'],
                ]],
            ],
            [
                'key' => 'destinations', 'label' => 'Destinazioni', 'sort_order' => 7,
                'title' => 'Dove ti portiamo',
                'subtitle' => 'Le isole e i luoghi di Zanzibar, e i grandi parchi della Tanzania.',
            ],
            [
                'key' => 'how_it_works', 'label' => 'Come funziona', 'sort_order' => 8,
                'title' => 'Come funziona la prenotazione',
                'subtitle' => 'Nessun pagamento online: prima verifichiamo la disponibilità, poi confermiamo.',
                'data' => ['items' => [
                    ['title' => 'Scegli l\'esperienza', 'text' => 'Sfoglia le escursioni e scegli opzione, data e numero di partecipanti.'],
                    ['title' => 'Invia la richiesta', 'text' => 'Compila il modulo (ti arriva subito un\'email di riepilogo) oppure scrivici su WhatsApp.'],
                    ['title' => 'Verifichiamo e confermiamo', 'text' => 'Controlliamo la disponibilità e ti inviamo la conferma con il PDF della prenotazione.'],
                    ['title' => 'Parti all\'avventura', 'text' => 'Il giorno dell\'escursione hai tutti i dettagli a portata di mano.'],
                ]],
            ],
            [
                'key' => 'reviews', 'label' => 'Recensioni', 'sort_order' => 9,
                'title' => 'Cosa dicono i viaggiatori',
                'subtitle' => 'Solo recensioni reali, pubblicate dopo una verifica del nostro team.',
            ],
            [
                'key' => 'faq', 'label' => 'Domande frequenti', 'sort_order' => 10,
                'title' => 'Domande frequenti',
                'subtitle' => 'Le risposte alle domande che ci fanno più spesso.',
                'data' => ['faq_ids' => []],
            ],
            [
                'key' => 'whatsapp', 'label' => 'Contatto WhatsApp', 'sort_order' => 11,
                'title' => 'Hai già in mente le date?',
                'subtitle' => 'Scrivici su WhatsApp o richiedi un preventivo: ti aiutiamo a scegliere le escursioni più adatte al tuo soggiorno.',
            ],
        ];

        foreach ($sections as $data) {
            HomeSection::firstOrCreate(['key' => $data['key']], $data + ['is_visible' => true]);
        }
    }

    protected function menus(): void
    {
        if (MenuItem::exists()) {
            return;
        }

        $escursioni = MenuItem::create(['location' => 'header', 'label' => 'Escursioni', 'url' => '/escursioni', 'sort_order' => 1]);
        foreach ([
            ['Tour di Zanzibar', '/categorie/tour-zanzibar'],
            ['Escursioni in mare', '/categorie/escursioni-in-mare'],
            ['Esperienze culturali', '/categorie/esperienze-culturali'],
            ['Natura e avventura', '/categorie/natura-e-avventura'],
            ['Tour privati', '/tour-privati'],
        ] as $i => [$label, $url]) {
            MenuItem::create(['location' => 'header', 'label' => $label, 'url' => $url, 'parent_id' => $escursioni->id, 'sort_order' => $i + 1]);
        }

        foreach ([
            ['Safari in Tanzania', '/categorie/safari-in-tanzania'],
            ['Destinazioni', '/destinazioni'],
            ['Chi siamo', '/chi-siamo'],
            ['Contatti', '/contatti'],
        ] as $i => [$label, $url]) {
            MenuItem::create(['location' => 'header', 'label' => $label, 'url' => $url, 'sort_order' => $i + 2]);
        }

        foreach ([
            ['Tutte le escursioni', '/escursioni'],
            ['Tour di Zanzibar', '/categorie/tour-zanzibar'],
            ['Safari in Tanzania', '/categorie/safari-in-tanzania'],
            ['Esperienze culturali', '/categorie/esperienze-culturali'],
            ['Tour privati', '/tour-privati'],
            ['Destinazioni', '/destinazioni'],
        ] as $i => [$label, $url]) {
            MenuItem::create(['location' => 'footer_explore', 'label' => $label, 'url' => $url, 'sort_order' => $i + 1]);
        }

        foreach ([
            ['Chi siamo', '/chi-siamo'],
            ['Recensioni', '/recensioni'],
            ['Domande frequenti', '/faq'],
            ['Contatti', '/contatti'],
            ['Richiedi un preventivo', '/richiedi-preventivo'],
        ] as $i => [$label, $url]) {
            MenuItem::create(['location' => 'footer_info', 'label' => $label, 'url' => $url, 'sort_order' => $i + 1]);
        }
    }

    /** General FAQs: only facts about how requests and confirmations work on this website. */
    protected function faqs(): void
    {
        if (Faq::general()->exists()) {
            return;
        }

        $faqs = [
            ['Prenotazioni', 'Come funziona la prenotazione?', "Scegli l'escursione, l'opzione, la data e il numero di partecipanti e invia la richiesta dal sito (riceverai subito un'email di riepilogo), via email o su WhatsApp. Verifichiamo la disponibilità e, se tutto è a posto, ti inviamo la conferma definitiva con un documento PDF."],
            ['Prenotazioni', 'La richiesta inviata dal sito è già una prenotazione?', "No. La richiesta diventa una prenotazione solo quando ricevi la nostra conferma scritta con il codice di prenotazione e il PDF allegato."],
            ['Prenotazioni', 'Devo pagare quando invio la richiesta?', "No, il sito non richiede alcun pagamento. Le modalità di pagamento ti vengono comunicate insieme alla conferma."],
            ['Prenotazioni', 'Cosa succede se la data che ho scelto non è disponibile?', "Ti contattiamo per proporti una data o un'esperienza alternativa. Nessuna prenotazione viene confermata senza il tuo accordo."],
            ['Prezzi', 'Perché alcune escursioni riportano «Prezzo su richiesta»?', "Per alcune esperienze il prezzo dipende dal numero di persone, dalla data o dall'opzione scelta: in questi casi ti inviamo un preventivo personalizzato."],
            ['Prezzi', 'Il totale mostrato nel modulo è definitivo?', "Il totale nel modulo è indicativo e viene calcolato sui prezzi pubblicati. Il prezzo definitivo è quello riportato nella conferma scritta."],
            ['Escursioni', 'Posso organizzare un tour privato o su misura?', "Sì: usa il modulo «Richiedi un preventivo» indicando date, numero di persone e cosa ti piacerebbe fare, e ti invieremo una proposta."],
            ['Escursioni', 'Posso combinare un safari con il soggiorno a Zanzibar?', "Sì: proponiamo safari in giornata, come Mikumi e Nyerere, e safari di più giorni nel nord della Tanzania, con partenza da Zanzibar."],
        ];

        foreach ($faqs as $i => [$group, $q, $a]) {
            Faq::create(['tour_id' => null, 'group' => $group, 'question' => $q, 'answer' => $a, 'is_published' => true, 'sort_order' => $i]);
        }
    }
}
