<?php
/*
 * Shared Italian texts from info/New Note 1-3.pdf (safari programmes), reused by tours.php and the
 * 2026_10_23 data migration. Rewritten from the source without adding facts (no prices invented).
 */

$noteCommon = "Price not given in the notes: enter it, or leave it empty to show «Prezzo su richiesta» (price on request).\n"
    ."Photos in the notes are not imported (lodge/stock photos: rights unknown). Upload your own photos in the media library.";

$crater = "<p>Il cratere di <strong>Ngorongoro</strong> si trova a circa 2.200 metri sul livello del mare, misura oltre 16 chilometri di diametro e occupa un'area di circa 265 chilometri quadrati. È la più vasta caldera ininterrotta al mondo e una delle meraviglie naturali d'Africa: con circa 30.000 grandi mammiferi che vi risiedono tutto l'anno e moltissime specie di uccelli, è unico per la concentrazione di fauna. La vegetazione all'interno è bassa e rende facile l'avvistamento degli animali… predatori compresi!</p>";

$safariInBreve = [
    'Guide safari professionali che parlano italiano e inglese',
    'Safari privato',
    'Fuoristrada 4x4 Toyota Land Cruiser',
    'Programma e itinerario 100% su misura',
];

return [
    // ---------------------------------------------------------------- Note 1 (enriches PDF n. 15)
    'safari-serengeti-ngorongoro-tarangire-5-giorni' => [
        'source_ref' => 'PDF n. 15 · New Note 1',
        'tagline' => 'Karatu, cratere di Ngorongoro, Serengeti Centrale e Tarangire',
        'summary' => 'Il safari più completo nel nord della Tanzania: il cratere di Ngorongoro, il Serengeti Centrale e il Tarangire in 5 giorni e 4 notti, con safari privato in 4x4, guida che parla italiano e pensione completa in lodge e campo tendato.',
        'overview' => <<<'HTML'
<p>Un programma pensato per scoprire le destinazioni più famose della Tanzania: il <strong>cratere di Ngorongoro</strong>, il Parco Nazionale del <strong>Serengeti</strong> e il Parco Nazionale del <strong>Tarangire</strong>. Cinque giorni di safari fotografico, con quattro notti tra Karatu e il Serengeti Centrale.</p>
<p>All'arrivo all'aeroporto del Kilimanjaro trovi la tua guida ad attenderti. Il secondo giorno si scende nel cratere di Ngorongoro e si prosegue verso il Serengeti, dove si trascorre un'intera giornata alla ricerca della fauna selvatica; dopo un'ultima mattinata di game drive si torna a Karatu attraversando gli altopiani di Ngorongoro, e l'ultimo giorno è dedicato al Tarangire prima del trasferimento in aeroporto.</p>
<h3>Il safari in breve</h3>
<ul>
<li><strong>Destinazioni:</strong> Ngorongoro, Serengeti e Tarangire</li>
<li><strong>Guida:</strong> guide safari professionali che parlano italiano e inglese</li>
<li><strong>Tipo di safari:</strong> privato</li>
<li><strong>Trasporto:</strong> fuoristrada 4x4 Toyota Land Cruiser</li>
<li><strong>Programma e itinerario:</strong> 100% su misura</li>
</ul>
<h3>Dove si dorme</h3>
<table>
<thead><tr><th>Alloggio</th><th>Località</th><th>Trattamento</th><th>Notti</th></tr></thead>
<tbody>
<tr><td>Marera Valley Lodge</td><td>Karatu</td><td>Pensione completa</td><td>1</td></tr>
<tr><td>Tanzania Bush Camps</td><td>Serengeti Centrale</td><td>Pensione completa</td><td>2</td></tr>
<tr><td>Baghayo Garden Suites</td><td>Karatu</td><td>Pensione completa</td><td>1</td></tr>
</tbody>
</table>
<p>Pensione completa: cena, pernottamento, colazione e pranzo. Le sistemazioni indicate sono quelle di categoria standard del programma.</p>
HTML,
        'highlights' => [
            'Discesa nel cratere di Ngorongoro, la più vasta caldera intatta al mondo',
            'Un\'intera giornata di safari nel Serengeti Centrale',
            'Il Tarangire, il parco dei grandi branchi di elefanti e dei baobab',
            'Safari privato in 4x4 Toyota Land Cruiser',
            'Guida che parla italiano e inglese',
            'Pensione completa in lodge e campo tendato',
        ],
        'activities' => ['Safari fotografico', 'Game drive in 4x4', 'Osservazione della fauna'],
        'departure_info' => 'Accoglienza della guida all\'arrivo all\'aeroporto del Kilimanjaro.',
        'return_info' => 'Trasferimento all\'aeroporto nel tardo pomeriggio del quinto giorno, dopo il safari al Tarangire.',
        'itinerary' => [
            ['day' => 1, 'title' => 'Arrivo e trasferimento a Karatu', 'location' => 'Karatu', 'description' => 'All\'arrivo all\'aeroporto del Kilimanjaro la guida vi accoglie e vi accompagna al lodge. Se avrete tempo ed energie potremo fare un giro in città per iniziare a scoprire la Tanzania, altrimenti relax al lodge. Cena e pernottamento al Marera Valley Lodge (Karatu).'],
            ['day' => 2, 'title' => 'Cratere di Ngorongoro – Serengeti', 'location' => 'Ngorongoro · Serengeti', 'description' => 'Dopo colazione si parte presto per la Ngorongoro Conservation Area. Prima della discesa nel cratere ci si ferma per qualche foto panoramica, poi fotosafari all\'interno: al centro c\'è il lago Magadi, dove si osservano fenicotteri, gru coronate, gnu e zebre, e spesso leoni e iene. Pranzo al sacco nel parco e, nel pomeriggio, foto safari lungo la strada verso il Serengeti. Rientro al campo verso le 18:30. Cena e pernottamento al Tanzania Bush Camps (Serengeti Centrale).'],
            ['day' => 3, 'title' => 'Intera giornata al Serengeti', 'location' => 'Serengeti', 'description' => 'Giornata dedicata all\'avvistamento della fauna selvatica nel Parco Nazionale del Serengeti, una delle regioni più rappresentative della savana africana, con pranzo pic-nic. Rientro al campo per cena e pernottamento al Tanzania Bush Camps (Serengeti Centrale).'],
            ['day' => 4, 'title' => 'Serengeti – Karatu', 'location' => 'Serengeti · Karatu', 'description' => 'Game drive nel Serengeti fino al pomeriggio, pranzo e poi rientro a Karatu attraversando gli altopiani di Ngorongoro. Cena e pernottamento al Baghayo Garden Suites (Karatu).'],
            ['day' => 5, 'title' => 'Parco Nazionale del Tarangire e partenza', 'location' => 'Tarangire', 'description' => 'Dopo colazione fotosafari nel Parco Nazionale del Tarangire, famoso per i branchi di elefanti e i baobab millenari. Nel tardo pomeriggio si lascia il parco per raggiungere l\'aeroporto, dove termina il safari.'],
        ],
        // [text, needs review]
        'included' => [
            ['4 notti in lodge e campo tendato (sistemazione standard)', false],
            ['Pensione completa (cena, pernottamento, colazione e pranzo)', false],
            ['Safari privato in fuoristrada 4x4 Toyota Land Cruiser', false],
            ['Guida safari professionale che parla italiano e inglese', false],
            ['Accoglienza all\'aeroporto del Kilimanjaro e trasferimento in aeroporto a fine safari', false],
            ['Tasse di ingresso ai parchi e all\'area di conservazione', true],
        ],
        'faqs' => [
            ['Il pernottamento è incluso?', 'Sì: quattro notti in pensione completa, una al Marera Valley Lodge (Karatu), due al Tanzania Bush Camps (Serengeti Centrale) e una al Baghayo Garden Suites (Karatu).'],
            ['La guida parla italiano?', 'Sì, le guide safari del programma parlano italiano e inglese.'],
            ['Posso modificare il programma?', 'Sì: programma e itinerario sono 100% su misura. Scrivici le tue date e le tue preferenze e adattiamo il safari.'],
        ],
        'important_info' => [
            'Arrivo e partenza dall\'aeroporto del Kilimanjaro',
            'Programma 100% su misura: giorni, alloggi e tappe possono essere adattati',
            'Il prezzo dipende da date, numero di partecipanti e alloggi scelti: richiedi un preventivo',
        ],
        'review_notes' => "Day-by-day programme and accommodation added from info/New Note 1.pdf.\nPark/conservation fees: not mentioned in the notes – confirm, then untick «to confirm».\n",
    ],

    // ---------------------------------------------------------------- Note 2 (new)
    'safari-tanzania-6-giorni' => [
        'source_ref' => 'New Note 2',
        'slug' => 'safari-tanzania-6-giorni',
        'title' => 'Tanzania Wild Safari – 6 giorni / 5 notti',
        'tagline' => 'Ngorongoro, Serengeti, Tarangire e la città di Arusha',
        'category' => 'safari-in-tanzania',
        'destination' => 'serengeti',
        'destinations' => ['ngorongoro', 'tarangire'],
        'duration_unit' => 'days',
        'duration_value' => 6,
        'duration_label' => '6 giorni / 5 notti',
        'summary' => 'Sei giorni nel nord della Tanzania: il cratere di Ngorongoro, due notti nel Serengeti Centrale, il Tarangire e una visita ad Arusha con i suoi mercati, con safari privato in 4x4 e guida che parla italiano.',
        'overview' => <<<'HTML'
<p>Il programma più completo per scoprire le destinazioni più famose della Tanzania: il <strong>cratere di Ngorongoro</strong>, il Parco Nazionale del <strong>Serengeti</strong> e il Parco Nazionale del <strong>Tarangire</strong>, con un ultimo giorno dedicato alla città di <strong>Arusha</strong>.</p>
<p>Dopo l'arrivo all'aeroporto del Kilimanjaro e la prima notte a Karatu, si scende nel cratere di Ngorongoro e si prosegue verso il Serengeti, dove si trascorrono due notti. Si torna a Karatu attraversando gli altopiani di Ngorongoro, si visita il Tarangire e si chiude con un giro ad Arusha tra quartieri vivaci e mercati locali, prima del trasferimento in aeroporto.</p>
<h3>Il safari in breve</h3>
<ul>
<li><strong>Destinazioni:</strong> Ngorongoro, Serengeti e Tarangire</li>
<li><strong>Guida:</strong> guide safari professionali che parlano italiano e inglese</li>
<li><strong>Tipo di safari:</strong> privato</li>
<li><strong>Trasporto:</strong> fuoristrada 4x4 Toyota Land Cruiser</li>
<li><strong>Programma e itinerario:</strong> 100% su misura</li>
</ul>
<h3>Dove si dorme</h3>
<table>
<thead><tr><th>Alloggio</th><th>Località</th><th>Trattamento</th><th>Notti</th></tr></thead>
<tbody>
<tr><td>Marera Valley Lodge</td><td>Karatu</td><td>Pensione completa</td><td>1</td></tr>
<tr><td>Serengeti Heritage Camp</td><td>Serengeti Centrale</td><td>Pensione completa</td><td>2</td></tr>
<tr><td>Baghayo Garden Suites</td><td>Karatu</td><td>Pensione completa</td><td>1</td></tr>
<tr><td>Planet Lodge</td><td>Arusha</td><td>Mezza pensione</td><td>1</td></tr>
</tbody>
</table>
<p>Pensione completa: cena, pernottamento, colazione e pranzo. Mezza pensione: cena, pernottamento e colazione. Le sistemazioni indicate sono quelle di categoria standard del programma.</p>
HTML,
        'highlights' => [
            'Discesa nel cratere di Ngorongoro',
            'Due notti nel Serengeti Centrale',
            'Il Tarangire e i suoi branchi di elefanti',
            'Visita di Arusha e dei suoi mercati locali',
            'Safari privato in 4x4 con guida che parla italiano',
        ],
        'activities' => ['Safari fotografico', 'Game drive in 4x4', 'Osservazione della fauna', 'Visita della città'],
        'departure_info' => 'Accoglienza della guida all\'arrivo all\'aeroporto del Kilimanjaro.',
        'return_info' => 'Trasferimento all\'aeroporto il sesto giorno, dopo la visita di Arusha e il pranzo.',
        'itinerary' => [
            ['day' => 1, 'title' => 'Arrivo e trasferimento a Karatu', 'location' => 'Karatu', 'description' => 'All\'arrivo all\'aeroporto del Kilimanjaro la guida vi accoglie e vi accompagna al lodge. Se avrete tempo ed energie potremo fare un giro in città per iniziare a scoprire la Tanzania, altrimenti relax al lodge. Cena e pernottamento al Marera Valley Lodge (Karatu).'],
            ['day' => 2, 'title' => 'Cratere di Ngorongoro – Serengeti', 'location' => 'Ngorongoro · Serengeti', 'description' => 'Partenza al mattino presto per la Ngorongoro Conservation Area e fotosafari nel cratere, con il lago Magadi dove si osservano fenicotteri, gru coronate, gnu e zebre, e spesso leoni e iene. Pranzo al sacco nel parco e foto safari lungo la strada verso il Serengeti. Rientro al campo verso le 18:30. Cena e pernottamento al Serengeti Heritage Camp (Serengeti Centrale).'],
            ['day' => 3, 'title' => 'Intera giornata al Serengeti', 'location' => 'Serengeti', 'description' => 'Giornata dedicata all\'avvistamento della fauna selvatica nel Parco Nazionale del Serengeti, con pranzo pic-nic. Rientro al campo per cena e pernottamento al Serengeti Heritage Camp (Serengeti Centrale).'],
            ['day' => 4, 'title' => 'Serengeti – Karatu', 'location' => 'Serengeti · Karatu', 'description' => 'Game drive nel Serengeti fino al pomeriggio, pranzo e rientro a Karatu attraversando gli altopiani di Ngorongoro. Cena e pernottamento al Baghayo Garden Suites (Karatu).'],
            ['day' => 5, 'title' => 'Parco Nazionale del Tarangire', 'location' => 'Tarangire · Arusha', 'description' => 'Fotosafari nel Parco Nazionale del Tarangire, tra branchi di elefanti, baobab millenari e oltre 500 specie di uccelli. Nel tardo pomeriggio trasferimento ad Arusha. Cena e pernottamento al Planet Lodge (Arusha).'],
            ['day' => 6, 'title' => 'Visita di Arusha e trasferimento all\'aeroporto', 'location' => 'Arusha', 'description' => 'Al mattino giro della città di Arusha e, se c\'è tempo, dei mercati locali insieme alla guida. Dopo pranzo trasferimento all\'aeroporto, dove termina la vacanza.'],
        ],
        'included' => [
            ['5 notti in lodge e campo tendato (sistemazione standard)', false],
            ['Pensione completa per 4 notti e mezza pensione ad Arusha', false],
            ['Safari privato in fuoristrada 4x4 Toyota Land Cruiser', false],
            ['Guida safari professionale che parla italiano e inglese', false],
            ['Accoglienza all\'aeroporto del Kilimanjaro e trasferimento in aeroporto a fine viaggio', false],
            ['Tasse di ingresso ai parchi e all\'area di conservazione', true],
        ],
        'excluded' => 'safari',
        'faqs' => [
            ['Quali pasti sono inclusi?', 'Pensione completa (cena, pernottamento, colazione e pranzo) a Karatu e nel Serengeti; mezza pensione (cena, pernottamento e colazione) la notte ad Arusha.'],
            ['La guida parla italiano?', 'Sì, le guide safari del programma parlano italiano e inglese.'],
            ['Posso modificare il programma?', 'Sì: programma e itinerario sono 100% su misura.'],
        ],
        'important_info' => [
            'Arrivo all\'aeroporto del Kilimanjaro',
            'Programma 100% su misura: giorni, alloggi e tappe possono essere adattati',
            'Il prezzo dipende da date, numero di partecipanti e alloggi scelti: richiedi un preventivo',
        ],
        'related' => ['safari-serengeti-ngorongoro-tarangire-5-giorni', 'safari-ngorongoro-tarangire-2-giorni', 'safari-tarangire-ngorongoro-3-giorni'],
        'seo_title' => 'Safari Tanzania 6 giorni / 5 notti: Ngorongoro, Serengeti, Tarangire',
        'seo_description' => 'Safari privato di 6 giorni in Tanzania con guida che parla italiano: cratere di Ngorongoro, due notti nel Serengeti, Tarangire e visita di Arusha.',
        'seo_keywords' => "safari Tanzania 6 giorni\nsafari Serengeti Ngorongoro Tarangire\nsafari Tanzania guida italiana",
        'review_notes' => "Source: info/New Note 2.pdf.\nPark/conservation fees: not mentioned in the notes – confirm, then untick «to confirm».\nThe notes do not say which airport is used for the final transfer.\n",
    ],

    // ---------------------------------------------------------------- Note 3 (new)
    'safari-ngorongoro-tarangire-2-giorni' => [
        'source_ref' => 'New Note 3',
        'slug' => 'safari-ngorongoro-tarangire-2-giorni',
        'title' => 'Safari di 2 giorni: Ngorongoro e Tarangire',
        'tagline' => 'Il cratere di Ngorongoro e il Tarangire in 2 giorni e 1 notte',
        'category' => 'safari-in-tanzania',
        'destination' => 'ngorongoro',
        'destinations' => ['tarangire'],
        'duration_unit' => 'days',
        'duration_value' => 2,
        'duration_label' => '2 giorni / 1 notte',
        'summary' => 'Un safari breve e intenso: il cratere di Ngorongoro con i suoi 30.000 animali e il Parco Nazionale del Tarangire, con una notte a Karatu, safari privato in 4x4 e guida che parla italiano.',
        'overview' => <<<'HTML'
<p>Due giorni per vivere due delle destinazioni più famose della Tanzania: il <strong>cratere di Ngorongoro</strong> e il Parco Nazionale del <strong>Tarangire</strong>.</p>
<p>Il primo giorno la guida ti accoglie all'aeroporto e ti porta direttamente al cratere di Ngorongoro per un game drive fino al tardo pomeriggio, poi cena e pernottamento a Karatu. Il secondo giorno è dedicato al Tarangire, prima del trasferimento in aeroporto.</p>
<h3>Il safari in breve</h3>
<ul>
<li><strong>Destinazioni:</strong> Ngorongoro e Tarangire</li>
<li><strong>Guida:</strong> guida safari professionale che parla italiano e inglese</li>
<li><strong>Tipo di safari:</strong> privato</li>
<li><strong>Trasporto:</strong> fuoristrada 4x4 Toyota Land Cruiser</li>
<li><strong>Programma e itinerario:</strong> 100% su misura</li>
</ul>
<h3>Dove si dorme</h3>
<p><strong>Eileen's Tree Inn Lodge</strong> a Karatu, sistemazione standard in pensione completa (cena, pernottamento, colazione e pranzo).</p>
HTML,
        'highlights' => [
            'Game drive nel cratere di Ngorongoro',
            'I «Big Five» e circa 30.000 animali nel cratere',
            'Il Tarangire, il parco degli elefanti e dei baobab',
            'Safari privato in 4x4 con guida che parla italiano',
        ],
        'activities' => ['Safari fotografico', 'Game drive in 4x4', 'Osservazione della fauna'],
        'departure_info' => 'Accoglienza della guida all\'arrivo in aeroporto.',
        'return_info' => 'Trasferimento all\'aeroporto nel tardo pomeriggio del secondo giorno.',
        'itinerary' => [
            ['day' => 1, 'title' => 'Il cratere di Ngorongoro', 'location' => 'Ngorongoro · Karatu', 'description' => 'All\'arrivo la guida vi accoglie in aeroporto e vi porta al cratere di Ngorongoro per un fotosafari fino al tardo pomeriggio. Il cratere, la più vasta caldera intatta al mondo, ospita circa 30.000 animali e una grande varietà di uccelli: qui si possono vedere i «Big Five». Cena e pernottamento all\'Eileen\'s Tree Inn Lodge (Karatu).'],
            ['day' => 2, 'title' => 'Parco Nazionale del Tarangire e partenza', 'location' => 'Tarangire', 'description' => 'Dopo colazione fotosafari nel Parco Nazionale del Tarangire, famoso per i branchi di elefanti e i baobab millenari. Nel tardo pomeriggio si lascia il parco per raggiungere l\'aeroporto, dove termina il safari.'],
        ],
        'included' => [
            ['1 notte all\'Eileen\'s Tree Inn Lodge, Karatu (sistemazione standard)', false],
            ['Pensione completa (cena, pernottamento, colazione e pranzo)', false],
            ['Safari privato in fuoristrada 4x4 Toyota Land Cruiser', false],
            ['Guida safari professionale che parla italiano e inglese', false],
            ['Accoglienza in aeroporto e trasferimento in aeroporto a fine safari', false],
            ['Tasse di ingresso al parco e all\'area di conservazione', true],
        ],
        'excluded' => 'safari',
        'faqs' => [
            ['Quante notti dura il safari?', 'Due giorni e una notte, a Karatu all\'Eileen\'s Tree Inn Lodge.'],
            ['La guida parla italiano?', 'Sì, la guida safari parla italiano e inglese.'],
            ['Posso aggiungere giorni o il Serengeti?', 'Sì: il programma è 100% su misura. Puoi anche guardare il safari di 5 o 6 giorni.'],
        ],
        'important_info' => [
            'Programma 100% su misura',
            'Il prezzo dipende da date, numero di partecipanti e alloggio: richiedi un preventivo',
        ],
        'related' => ['safari-tarangire-ngorongoro-3-giorni', 'safari-serengeti-ngorongoro-tarangire-5-giorni', 'safari-tanzania-6-giorni'],
        'seo_title' => 'Safari di 2 giorni Ngorongoro e Tarangire – Tanzania',
        'seo_description' => 'Safari privato di 2 giorni e 1 notte in Tanzania: game drive nel cratere di Ngorongoro e nel Tarangire, notte a Karatu e guida che parla italiano.',
        'seo_keywords' => "safari Ngorongoro 2 giorni\nsafari Tarangire\nsafari breve Tanzania",
        'review_notes' => "Source: info/New Note 3.pdf.\nCONFLICT IN THE NOTES: the title says «2 giorni 1 notte» but the accommodation table says «2 Notti» at Eileen's Tree Inn. Published as 1 night: please confirm.\nThe notes do not say which airport is used (arrival and departure).\nPark/conservation fees: not mentioned in the notes – confirm, then untick «to confirm».\n",
    ],
];
