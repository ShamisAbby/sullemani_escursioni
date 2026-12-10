<?php

/*
|--------------------------------------------------------------------------
| Initial tour packages
|--------------------------------------------------------------------------
| Source: info/ZANZIBAR TOURS & EXCURSIONS.pdf (18 packages, English).
| Rewritten in Italian and organised for the website WITHOUT adding facts that
| are not in the source: no prices, times, pick-up points or durations were invented.
|
| - Items marked "[to be confirmed]" in the PDF are imported with review => true:
|   they stay visible to the team in the admin but are hidden on the public site and in PDFs.
| - PDF packages 1 and 2 (Mnemba with / without lunch) describe the same excursion and are
|   imported as ONE tour with two options, to avoid two near-identical pages.
| - Itineraries list the stops in the order given by the PDF, without times.
*/

$common = "Price not given in the PDF: enter it, or leave it empty to show «Prezzo su richiesta» (price on request).\n"
    ."Times, meeting point / pick-up and duration are not given in the PDF.\n"
    ."Services marked «to confirm» (hidden on the website) must be checked: untick them once confirmed.";

$standardExcluded = ['Spese personali', 'Tutto ciò che non è espressamente indicato come incluso'];
$safariExcluded = ['Spese personali', 'Assicurazione di viaggio', 'Tutto ciò che non è espressamente indicato come incluso'];

$tours = [

    /* ================================================================
     | ESCURSIONI IN MARE
     * ================================================================ */

    [
        'source_ref' => 'PDF n. 1 e 2',
        'slug' => 'mnemba-snorkeling-zanzibar',
        'title' => 'Mnemba: snorkeling nell\'atollo più famoso di Zanzibar',
        'tagline' => 'Acque cristalline, vita marina e relax nell\'Oceano Indiano',
        'category' => 'tour-zanzibar',
        'categories' => ['escursioni-in-mare'],
        'destination' => 'mnemba',
        'featured' => true,
        'summary' => 'Un\'escursione in barca nelle acque di Mnemba, una delle aree marine più spettacolari di Zanzibar: snorkeling tra pesci tropicali, bagni e tempo per rilassarsi. Disponibile con o senza pranzo.',
        'overview' => <<<'HTML'
<p>Le acque che circondano l'isola di Mnemba sono tra le più belle di Zanzibar: un mare limpido dalle mille sfumature di turchese, fondali ricchi di vita e un paesaggio tropicale che sembra uscito da una cartolina.</p>
<p>L'escursione si svolge in barca nell'area di Mnemba ed è pensata per chi ama il mare: si fa snorkeling in acque cristalline, si scopre la vita marina colorata dell'Oceano Indiano e resta tutto il tempo per nuotare e godersi la giornata.</p>
<p>Puoi scegliere tra due versioni: <strong>con pranzo</strong>, per una giornata completa all'insegna del mare e dei sapori locali, oppure <strong>senza pranzo</strong>, se preferisci organizzarti in autonomia per i pasti.</p>
HTML,
        'highlights' => [
            'Escursione in barca nell\'area di Mnemba',
            'Snorkeling in acque cristalline',
            'La vita marina colorata di Zanzibar',
            'Tempo libero per nuotare e rilassarsi',
            'Una giornata immersa in un paesaggio tropicale',
        ],
        'activities' => ['Gita in barca', 'Snorkeling', 'Nuoto'],
        'itinerary' => [
            ['title' => 'Uscita in barca verso Mnemba', 'description' => 'Si parte in barca per raggiungere le acque intorno all\'isola di Mnemba.', 'location' => 'Mnemba'],
            ['title' => 'Snorkeling e scoperta della vita marina', 'description' => 'Maschera e boccaglio per osservare i fondali e i pesci tropicali in acque limpidissime.', 'location' => 'Area marina di Mnemba'],
            ['title' => 'Bagni e relax', 'description' => 'Tempo libero per nuotare e godersi lo scenario tropicale. Nella versione con pranzo è previsto anche il pranzo durante l\'escursione.'],
        ],
        'included' => [
            ['Gita in barca', true],
            ['Attrezzatura per lo snorkeling', true],
            ['Guida', true],
            ['Trasferimenti dall\'hotel', true],
        ],
        'excluded' => $standardExcluded,
        'options' => [
            ['name' => 'Con pranzo', 'description' => 'Una giornata completa di mare, relax e sapori locali, con pranzo incluso durante l\'escursione.', 'duration_label' => 'Giornata intera', 'included' => ['Pranzo'], 'is_default' => true],
            ['name' => 'Senza pranzo', 'description' => 'La stessa esperienza in mare, senza pranzo: ideale se preferisci organizzare i pasti in autonomia.', 'included' => []],
        ],
        'faqs' => [
            ['Il pranzo è incluso?', 'Dipende dall\'opzione che scegli: nella versione «Con pranzo» il pranzo è incluso, nella versione «Senza pranzo» no.'],
            ['Che cosa non è compreso?', 'Le spese personali e tutto ciò che non è indicato come incluso. Gli altri servizi (barca, attrezzatura, guida e trasferimenti) ti vengono confermati per iscritto insieme alla disponibilità.'],
            ['Posso fare questa escursione anche se non ho mai fatto snorkeling?', 'Scrivici prima di prenotare: ti spiegheremo come si svolge l\'attività in acqua e valuteremo insieme se fa al caso tuo.'],
        ],
        'related' => ['safari-blue-zanzibar', 'nakupenda-prison-island', 'pungume-island-seafood'],
        'seo_title' => 'Escursione a Mnemba: snorkeling a Zanzibar, con o senza pranzo',
        'seo_description' => 'Escursione in barca a Mnemba, Zanzibar: snorkeling in acque cristalline, vita marina e relax. Scegli la versione con o senza pranzo e chiedi la disponibilità.',
        'seo_keywords' => "tour Mnemba\nescursione Mnemba Zanzibar\nsnorkeling Mnemba\nMnemba island escursione",
        'review_notes' => "In the PDF these are two separate packages (no. 1 without lunch, no. 2 with lunch): here they are one tour with two options.\nThe PDF only says «full day» for the version with lunch.\n".$common,
    ],

    [
        'source_ref' => 'PDF n. 3',
        'slug' => 'nyange-prison-island',
        'title' => 'Nyange e Prison Island con pranzo',
        'tagline' => 'Mare turchese, natura e storia in un\'unica giornata',
        'category' => 'tour-zanzibar',
        'categories' => ['escursioni-in-mare', 'esperienze-culturali'],
        'destination' => 'prison-island',
        'destinations' => ['nyange'],
        'summary' => 'Una giornata tra il mare turchese di Nyange e la visita a Prison Island, famosa per le tartarughe giganti di Aldabra e per la sua storia. Bagni, snorkeling e pranzo incluso.',
        'overview' => <<<'HTML'
<p>Questa escursione unisce due anime di Zanzibar: il mare e la storia. Si parte in barca per godersi le acque turchesi di Nyange, dove c'è tempo per fare il bagno e lo snorkeling.</p>
<p>La giornata prosegue con la visita a Prison Island, l'isola celebre per le tartarughe giganti di Aldabra e per il suo passato affascinante. Un'occasione unica per vedere da vicino questi animali straordinari.</p>
<p>Il pranzo è incluso, per vivere la giornata con calma tra mare, natura e racconti dell'isola.</p>
HTML,
        'highlights' => [
            'Escursione in barca',
            'Il mare cristallino intorno a Nyange',
            'Visita a Prison Island',
            'Le tartarughe giganti di Aldabra',
            'Bagno e snorkeling',
            'Pranzo incluso',
        ],
        'activities' => ['Gita in barca', 'Snorkeling', 'Nuoto', 'Visita storica', 'Osservazione della fauna'],
        'itinerary' => [
            ['title' => 'Partenza in barca', 'description' => 'Uscita in barca verso le acque di Nyange.'],
            ['title' => 'Il mare di Nyange', 'description' => 'Tempo per godersi il mare, fare il bagno e lo snorkeling.', 'location' => 'Nyange'],
            ['title' => 'Visita a Prison Island', 'description' => 'Visita dell\'isola e incontro con le tartarughe giganti di Aldabra.', 'location' => 'Prison Island'],
            ['title' => 'Pranzo', 'description' => 'Il pranzo è incluso nell\'escursione.'],
        ],
        'included' => [
            ['Pranzo', false],
            ['Gita in barca', true],
            ['Ingresso a Prison Island', true],
            ['Guida', true],
            ['Trasferimenti dall\'hotel', true],
        ],
        'excluded' => $standardExcluded,
        'faqs' => [
            ['Il pranzo è incluso?', 'Sì, il pranzo è compreso nell\'escursione.'],
            ['Si vedono davvero le tartarughe giganti?', 'La visita a Prison Island prevede l\'incontro con le tartarughe giganti di Aldabra, una delle attrazioni più amate di Zanzibar.'],
            ['L\'ingresso a Prison Island è compreso?', 'Te lo confermiamo per iscritto insieme alla disponibilità, così sai esattamente cosa è incluso prima di partire.'],
        ],
        'related' => ['nakupenda-prison-island', 'nyange-stone-town', 'mnemba-snorkeling-zanzibar'],
        'seo_title' => 'Escursione Nyange e Prison Island con pranzo a Zanzibar',
        'seo_description' => 'Escursione in barca a Zanzibar tra il mare turchese di Nyange e Prison Island, con le tartarughe giganti di Aldabra. Snorkeling e pranzo incluso.',
        'seo_keywords' => "escursione Prison Island\nPrison Island Zanzibar tartarughe\nNyange sandbank\nescursioni Zanzibar in barca",
        'review_notes' => $common,
    ],

    [
        'source_ref' => 'PDF n. 4',
        'slug' => 'nyange-stone-town',
        'title' => 'Nyange e Stone Town con pranzo',
        'tagline' => 'Dal mare turchese alle vie storiche di Stone Town',
        'category' => 'tour-zanzibar',
        'categories' => ['escursioni-in-mare', 'esperienze-culturali'],
        'destination' => 'stone-town',
        'destinations' => ['nyange'],
        'summary' => 'Mattina di mare a Nyange e poi alla scoperta di Stone Town, la città storica di Zanzibar patrimonio UNESCO: vicoli, monumenti e cultura swahili. Pranzo incluso.',
        'overview' => <<<'HTML'
<p>Un itinerario che racconta Zanzibar in modo completo: prima il mare, poi la storia. L'escursione inizia in barca verso Nyange, dove c'è tempo per nuotare e rilassarsi nelle sue acque turchesi.</p>
<p>Si continua con la visita di Stone Town, il cuore storico dell'isola e patrimonio mondiale dell'UNESCO. Passeggiando tra le sue vie si scoprono la storia e la cultura di Zanzibar, i suoi luoghi simbolo e l'atmosfera unica di una città crocevia di popoli e tradizioni.</p>
<p>Il pranzo è incluso nell'escursione.</p>
HTML,
        'highlights' => [
            'Escursione in barca a Nyange',
            'Bagno e relax nel mare turchese',
            'Visita di Stone Town, patrimonio UNESCO',
            'La storia e la cultura di Zanzibar',
            'Passeggiata tra vie storiche e luoghi simbolo',
            'Pranzo incluso',
        ],
        'activities' => ['Gita in barca', 'Nuoto', 'Visita guidata della città'],
        'itinerary' => [
            ['title' => 'Escursione in barca a Nyange', 'description' => 'Uscita in barca e tempo per nuotare e rilassarsi.', 'location' => 'Nyange'],
            ['title' => 'Visita di Stone Town', 'description' => 'Alla scoperta della storia e della cultura di Zanzibar tra le vie storiche e i luoghi più rappresentativi della città.', 'location' => 'Stone Town'],
            ['title' => 'Pranzo', 'description' => 'Il pranzo è incluso nell\'escursione.'],
        ],
        'included' => [
            ['Pranzo', false],
            ['Gita in barca', true],
            ['Guida', true],
            ['Trasferimenti dall\'hotel', true],
            ['Biglietti d\'ingresso', true],
        ],
        'excluded' => $standardExcluded,
        'faqs' => [
            ['Il pranzo è incluso?', 'Sì, il pranzo è compreso nell\'escursione.'],
            ['Stone Town si visita a piedi?', 'Il centro storico si scopre passeggiando tra le sue vie: è il modo migliore per apprezzarne l\'atmosfera.'],
            ['Gli ingressi ai monumenti sono compresi?', 'Te lo confermiamo per iscritto insieme alla disponibilità.'],
        ],
        'related' => ['nakupenda-stone-town', 'nyange-prison-island', 'jozani-spice-tour'],
        'seo_title' => 'Escursione Nyange e Stone Town con pranzo – Zanzibar',
        'seo_description' => 'Mare turchese a Nyange e visita di Stone Town, patrimonio UNESCO: un\'escursione a Zanzibar tra natura, storia e cultura swahili, con pranzo incluso.',
        'seo_keywords' => "tour Stone Town\nStone Town escursione\nescursioni Zanzibar\nNyange Zanzibar",
        'review_notes' => $common,
    ],

    [
        'source_ref' => 'PDF n. 5',
        'slug' => 'nakupenda-prison-island',
        'title' => 'Nakupenda e Prison Island con pranzo',
        'tagline' => 'Banco di sabbia, acque cristalline e tartarughe giganti',
        'category' => 'tour-zanzibar',
        'categories' => ['escursioni-in-mare'],
        'destination' => 'nakupenda',
        'destinations' => ['prison-island'],
        'featured' => true,
        'summary' => 'Due delle attrazioni più amate di Zanzibar in una sola giornata: il celebre banco di sabbia di Nakupenda e Prison Island con le sue tartarughe giganti. Bagni, snorkeling e pranzo incluso.',
        'overview' => <<<'HTML'
<p>Nakupenda è uno dei luoghi più fotografati di Zanzibar: una lingua di sabbia bianchissima che emerge in mezzo a un mare dai colori incredibili. Qui ci si rilassa, si nuota e si fa snorkeling in acque cristalline.</p>
<p>La giornata continua con la visita a Prison Island, famosa per le tartarughe giganti, che si possono osservare da vicino.</p>
<p>Un'escursione perfetta per chi vuole vivere in un solo giorno due esperienze iconiche dell'isola, con un gustoso pranzo incluso.</p>
HTML,
        'highlights' => [
            'Gita in barca fino a Nakupenda',
            'Relax sul meraviglioso banco di sabbia',
            'Bagno e snorkeling',
            'Visita a Prison Island',
            'Incontro con le tartarughe giganti',
            'Pranzo incluso',
        ],
        'activities' => ['Gita in barca', 'Snorkeling', 'Nuoto', 'Osservazione della fauna'],
        'itinerary' => [
            ['title' => 'In barca verso Nakupenda', 'description' => 'Partenza in barca verso il banco di sabbia di Nakupenda.', 'location' => 'Nakupenda'],
            ['title' => 'Relax, bagni e snorkeling', 'description' => 'Tempo libero sul banco di sabbia, tra nuotate e snorkeling.', 'location' => 'Nakupenda'],
            ['title' => 'Prison Island', 'description' => 'Visita dell\'isola e incontro con le tartarughe giganti.', 'location' => 'Prison Island'],
            ['title' => 'Pranzo', 'description' => 'Il pranzo è incluso nell\'escursione.'],
        ],
        'included' => [
            ['Pranzo', false],
            ['Gita in barca', true],
            ['Ingresso a Prison Island', true],
            ['Attrezzatura per lo snorkeling', true],
            ['Trasferimenti dall\'hotel', true],
            ['Guida', true],
        ],
        'excluded' => $standardExcluded,
        'faqs' => [
            ['Il pranzo è incluso?', 'Sì, il pranzo è compreso nell\'escursione.'],
            ['Che cos\'è Nakupenda?', 'È un banco di sabbia bianca in mezzo al mare, uno dei luoghi più spettacolari e fotografati di Zanzibar, ideale per fare il bagno e rilassarsi.'],
            ['Quali altri servizi sono compresi?', 'Barca, attrezzatura per lo snorkeling, ingresso a Prison Island, guida e trasferimenti ti vengono confermati per iscritto insieme alla disponibilità.'],
        ],
        'related' => ['nakupenda-stone-town', 'nyange-prison-island', 'safari-blue-zanzibar'],
        'seo_title' => 'Tour Nakupenda e Prison Island con pranzo – Zanzibar',
        'seo_description' => 'Escursione a Zanzibar sul banco di sabbia di Nakupenda e a Prison Island tra le tartarughe giganti: bagni, snorkeling e pranzo incluso.',
        'seo_keywords' => "tour Nakupenda\nNakupenda sandbank\nescursione Prison Island\nNakupenda Prison Island",
        'review_notes' => $common,
    ],

    [
        'source_ref' => 'PDF n. 6',
        'slug' => 'nakupenda-stone-town',
        'title' => 'Nakupenda e Stone Town con pranzo',
        'tagline' => 'Spiaggia, cultura e storia nella stessa giornata',
        'category' => 'tour-zanzibar',
        'categories' => ['escursioni-in-mare', 'esperienze-culturali'],
        'destination' => 'nakupenda',
        'destinations' => ['stone-town'],
        'summary' => 'Relax e bagni sul famoso banco di sabbia di Nakupenda, poi la visita di Stone Town per scoprire la storia e la cultura di Zanzibar. Pranzo incluso.',
        'overview' => <<<'HTML'
<p>La combinazione perfetta tra mare e cultura. La giornata comincia in barca verso Nakupenda, il celebre banco di sabbia di Zanzibar, dove ci si rilassa e si nuota circondati da acque trasparenti.</p>
<p>Si prosegue con la visita di Stone Town per scoprire la storia e la cultura dell'isola, tra le vie e i luoghi che raccontano secoli di incontri tra Africa, Oriente ed Europa.</p>
<p>Il pranzo è incluso nell'escursione.</p>
HTML,
        'highlights' => [
            'Escursione in barca',
            'Relax e bagni a Nakupenda',
            'Tempo libero sul banco di sabbia',
            'Visita di Stone Town',
            'Storia e cultura locale',
            'Pranzo incluso',
        ],
        'activities' => ['Gita in barca', 'Nuoto', 'Visita guidata della città'],
        'itinerary' => [
            ['title' => 'Escursione in barca a Nakupenda', 'description' => 'Relax, bagni e tempo libero sul banco di sabbia.', 'location' => 'Nakupenda'],
            ['title' => 'Visita di Stone Town', 'description' => 'Alla scoperta della storia e della cultura locale.', 'location' => 'Stone Town'],
            ['title' => 'Pranzo', 'description' => 'Il pranzo è incluso nell\'escursione.'],
        ],
        'included' => [
            ['Pranzo', false],
            ['Gita in barca', true],
            ['Guida', true],
            ['Trasferimenti dall\'hotel', true],
            ['Biglietti d\'ingresso', true],
        ],
        'excluded' => $standardExcluded,
        'faqs' => [
            ['Il pranzo è incluso?', 'Sì, il pranzo è compreso nell\'escursione.'],
            ['È adatta a chi vuole vedere sia il mare sia la città?', 'Sì: è pensata proprio per unire in una giornata il banco di sabbia di Nakupenda e il centro storico di Stone Town.'],
        ],
        'related' => ['nyange-stone-town', 'nakupenda-prison-island', 'mnemba-snorkeling-zanzibar'],
        'seo_title' => 'Escursione Nakupenda e Stone Town con pranzo – Zanzibar',
        'seo_description' => 'Banco di sabbia di Nakupenda e visita di Stone Town in un\'unica escursione a Zanzibar: mare, relax, storia e cultura, con pranzo incluso.',
        'seo_keywords' => "tour Nakupenda\ntour Stone Town\nNakupenda Stone Town\nescursioni Zanzibar",
        'review_notes' => $common,
    ],

    /* ================================================================
     | SUD DI ZANZIBAR, NATURA E CULTURA
     * ================================================================ */

    [
        'source_ref' => 'PDF n. 7',
        'slug' => 'tour-sud-zanzibar-jozani-the-rock',
        'title' => 'Tour del sud di Zanzibar: Jozani, grotte, Mtende e The Rock',
        'tagline' => 'Foresta, grotte, spiagge segrete e il ristorante più iconico dell\'isola',
        'category' => 'tour-zanzibar',
        'categories' => ['natura-e-avventura'],
        'destination' => 'sud-zanzibar',
        'destinations' => ['jozani-forest'],
        'featured' => true,
        'duration_label' => 'Giornata intera',
        'summary' => 'Una giornata intera nel sud di Zanzibar: la foresta di Jozani, la grotta Salam o Garden Cave, la spiaggia segreta di Mtende e il celebre ristorante The Rock. Con o senza pranzo.',
        'overview' => <<<'HTML'
<p>Il sud di Zanzibar mostra il volto più naturale e autentico dell'isola. Questo tour di un'intera giornata riunisce alcuni dei suoi luoghi più affascinanti: la foresta pluviale, le grotte, le spiagge spettacolari e l'iconico The Rock Restaurant.</p>
<p>Si inizia dalla <strong>Jozani Forest</strong>, per scoprire l'ambiente naturale e la fauna unica di Zanzibar. Poi si entra nel mondo sotterraneo della <strong>Salam Cave / Garden Cave</strong>, prima di raggiungere <strong>Mtende Secret Beach</strong>, una delle spiagge più belle e appartate del sud. La giornata si chiude a <strong>The Rock</strong>, uno dei luoghi simbolo dell'isola.</p>
<p>Natura, avventura e paesaggi spettacolari: un'ottima introduzione al sud di Zanzibar. Il tour è disponibile con pranzo incluso oppure senza pranzo, per chi preferisce organizzarsi in autonomia.</p>
HTML,
        'highlights' => [
            'Jozani Forest: l\'ambiente naturale e la fauna di Zanzibar',
            'Salam Cave / Garden Cave: un affascinante mondo sotterraneo',
            'Mtende Secret Beach, una delle spiagge più belle e appartate del sud',
            'The Rock Restaurant, uno dei luoghi più iconici di Zanzibar',
        ],
        'activities' => ['Visita naturalistica', 'Visita a una grotta', 'Spiaggia', 'Tour panoramico'],
        'itinerary' => [
            ['title' => 'Jozani Forest', 'description' => 'Alla scoperta dell\'ambiente naturale e della fauna unica di Zanzibar.', 'location' => 'Jozani Forest'],
            ['title' => 'Salam Cave / Garden Cave', 'description' => 'Esplorazione dell\'affascinante mondo sotterraneo della grotta.', 'location' => 'Sud di Zanzibar'],
            ['title' => 'Mtende Secret Beach', 'description' => 'Sosta in una delle spiagge più belle e appartate del sud dell\'isola.', 'location' => 'Mtende'],
            ['title' => 'The Rock Restaurant', 'description' => 'Visita a uno dei luoghi più iconici di Zanzibar.', 'location' => 'The Rock'],
        ],
        'included' => [
            ['Trasporto', true],
            ['Guida', true],
            ['Biglietti d\'ingresso', true],
        ],
        'excluded' => $standardExcluded,
        'options' => [
            ['name' => 'Con pranzo (7A)', 'description' => 'Il tour completo con pranzo incluso durante la giornata.', 'duration_label' => 'Giornata intera', 'included' => ['Pranzo'], 'is_default' => true],
            ['name' => 'Senza pranzo (7B)', 'description' => 'La stessa esperienza senza pranzo, ideale per chi preferisce organizzare i pasti in autonomia.', 'duration_label' => 'Giornata intera', 'included' => []],
        ],
        'faqs' => [
            ['Il pranzo è compreso?', 'Solo nell\'opzione «Con pranzo». Nell\'opzione «Senza pranzo» il pranzo non è incluso.'],
            ['Si mangia a The Rock?', 'Il programma prevede la visita al ristorante The Rock. Se desideri pranzare o cenare lì, scrivicelo nella richiesta e ti daremo tutte le informazioni.'],
            ['Si visitano entrambe le grotte?', 'Il programma indica «Salam Cave / Garden Cave»: ti confermiamo quale grotta è prevista nella tua data insieme alla disponibilità.'],
        ],
        'related' => ['jozani-spice-tour', 'jozani-villaggio-locale', 'village-tour-quad'],
        'seo_title' => 'Tour del sud di Zanzibar: Jozani, Mtende e The Rock',
        'seo_description' => 'Tour di un giorno nel sud di Zanzibar: Jozani Forest, Salam Cave o Garden Cave, la spiaggia segreta di Mtende e The Rock Restaurant. Con o senza pranzo.',
        'seo_keywords' => "tour Jozani Forest\nThe Rock Zanzibar\nMtende beach\ncosa vedere a Zanzibar\nsud di Zanzibar escursione",
        'review_notes' => "Clarify whether the tour visits Salam Cave, Garden Cave or both.\n".$common,
    ],

    [
        'source_ref' => 'PDF n. 8',
        'slug' => 'jozani-spice-tour',
        'title' => 'Jozani Forest e tour delle spezie',
        'tagline' => 'La fauna di Zanzibar e l\'eredità dell\'Isola delle Spezie',
        'category' => 'tour-zanzibar',
        'categories' => ['natura-e-avventura', 'esperienze-culturali'],
        'destination' => 'jozani-forest',
        'featured' => true,
        'summary' => 'La foresta di Jozani con la sua fauna e la flora locale, poi un percorso tra le spezie per scoprire perché Zanzibar è chiamata «l\'Isola delle Spezie». Pranzo non incluso.',
        'overview' => <<<'HTML'
<p>Zanzibar è conosciuta in tutto il mondo come «l'Isola delle Spezie». Questa escursione permette di capire il perché, unendo la natura della Jozani Forest a un'esperienza dedicata alle spezie.</p>
<p>Nella foresta di Jozani si scoprono la flora e la fauna locali. Durante il tour delle spezie si impara a riconoscere piante aromatiche, medicinali e tradizionali, e si conoscono le tradizioni e il patrimonio naturale che hanno reso famosa l'isola.</p>
<p>Un'esperienza adatta a tutti, per vivere Zanzibar oltre il mare. Il pranzo non è incluso.</p>
HTML,
        'highlights' => [
            'Visita alla Jozani Forest',
            'Flora e fauna locali',
            'Esperienza delle spezie',
            'Piante aromatiche, medicinali e tradizionali',
            'Tradizioni e patrimonio naturale di Zanzibar',
        ],
        'activities' => ['Visita naturalistica', 'Tour delle spezie'],
        'itinerary' => [
            ['title' => 'Jozani Forest', 'description' => 'Alla scoperta della flora e della fauna locali.', 'location' => 'Jozani Forest'],
            ['title' => 'Esperienza delle spezie', 'description' => 'Piante aromatiche, medicinali e tradizionali, tradizioni locali e patrimonio naturale dell\'isola.'],
        ],
        'included' => [
            ['Trasporto', true],
            ['Guida', true],
            ['Biglietti d\'ingresso', true],
        ],
        'excluded' => array_merge(['Pranzo'], $standardExcluded),
        'faqs' => [
            ['Il pranzo è incluso?', 'No, il pranzo non è compreso in questa escursione.'],
            ['Perché Zanzibar è chiamata «Isola delle Spezie»?', 'Lo scoprirai durante il tour: la parte dedicata alle spezie racconta le piante aromatiche e medicinali e le tradizioni legate alla loro coltivazione sull\'isola.'],
        ],
        'related' => ['jozani-villaggio-locale', 'tour-sud-zanzibar-jozani-the-rock', 'nyange-stone-town'],
        'seo_title' => 'Tour delle spezie e Jozani Forest a Zanzibar',
        'seo_description' => 'Escursione a Zanzibar tra la Jozani Forest e un tour delle spezie: flora e fauna locali, piante aromatiche e medicinali e le tradizioni dell\'Isola delle Spezie.',
        'seo_keywords' => "tour delle spezie Zanzibar\ntour Jozani Forest\nspice tour Zanzibar\nescursioni Zanzibar natura",
        'review_notes' => $common,
    ],

    [
        'source_ref' => 'PDF n. 9',
        'slug' => 'jozani-villaggio-locale',
        'title' => 'Jozani Forest e villaggio locale',
        'tagline' => 'Zanzibar oltre le spiagge',
        'category' => 'tour-zanzibar',
        'categories' => ['esperienze-culturali', 'natura-e-avventura'],
        'destination' => 'jozani-forest',
        'summary' => 'La natura della Jozani Forest e la vita quotidiana di un villaggio locale: un incontro autentico con la comunità e le tradizioni di Zanzibar. Pranzo non incluso.',
        'overview' => <<<'HTML'
<p>Per conoscere davvero Zanzibar bisogna andare oltre le spiagge. Questa escursione unisce la bellezza naturale della Jozani Forest all'esperienza della vita quotidiana in un villaggio locale.</p>
<p>Dopo la visita alla foresta, dove si scoprono la fauna e la natura dell'isola, si raggiunge un villaggio per incontrare alcuni membri della comunità e conoscere da vicino gli stili di vita tradizionali e la cultura locale.</p>
<p>Un'esperienza autentica, adatta a chi vuole portare a casa ricordi diversi da quelli delle classiche cartoline. Il pranzo non è incluso.</p>
HTML,
        'highlights' => [
            'Visita alla Jozani Forest',
            'Fauna e natura locali',
            'Visita a un villaggio',
            'Incontro con la comunità locale',
            'Stili di vita tradizionali e cultura di Zanzibar',
        ],
        'activities' => ['Visita naturalistica', 'Visita a un villaggio', 'Incontro culturale'],
        'itinerary' => [
            ['title' => 'Jozani Forest', 'description' => 'Alla scoperta della fauna e della natura locali.', 'location' => 'Jozani Forest'],
            ['title' => 'Villaggio locale', 'description' => 'Incontro con la comunità e scoperta degli stili di vita tradizionali e della cultura locale.'],
        ],
        'included' => [
            ['Trasporto', true],
            ['Guida', true],
            ['Biglietti d\'ingresso', true],
        ],
        'excluded' => array_merge(['Pranzo'], $standardExcluded),
        'faqs' => [
            ['Il pranzo è incluso?', 'No, il pranzo non è compreso in questa escursione.'],
            ['È adatta alle famiglie?', 'Raccontaci chi viaggia con te nella richiesta: ti daremo tutte le indicazioni per vivere l\'esperienza al meglio.'],
        ],
        'related' => ['jozani-spice-tour', 'village-tour-quad', 'tour-sud-zanzibar-jozani-the-rock'],
        'seo_title' => 'Jozani Forest e visita a un villaggio locale – Zanzibar',
        'seo_description' => 'Escursione a Zanzibar tra la natura della Jozani Forest e la vita quotidiana di un villaggio: incontro con la comunità locale e le sue tradizioni.',
        'seo_keywords' => "tour Jozani Forest\nvillaggio Zanzibar\nesperienze culturali Zanzibar\nguida locale Zanzibar",
        'review_notes' => $common,
    ],

    [
        'source_ref' => 'PDF n. 10',
        'slug' => 'village-tour-quad',
        'title' => 'Tour dei villaggi in quad',
        'tagline' => 'Avventura nella campagna di Zanzibar, lontano dai soliti percorsi',
        'category' => 'tour-zanzibar',
        'categories' => ['natura-e-avventura', 'esperienze-culturali'],
        'summary' => 'In quad attraverso villaggi e paesaggi rurali di Zanzibar: un modo diverso e avventuroso di scoprire la vita quotidiana dell\'isola. Pranzo non incluso.',
        'overview' => <<<'HTML'
<p>Un modo emozionante e fuori dal comune per esplorare la campagna di Zanzibar. A bordo di un quad si attraversano villaggi locali e paesaggi rurali, lontano dalle rotte turistiche più battute.</p>
<p>L'esperienza unisce avventura e incontro culturale: si scopre la vita di tutti i giorni sull'isola e un volto di Zanzibar che molti visitatori non vedono.</p>
<p>Il pranzo non è incluso.</p>
HTML,
        'highlights' => [
            'Esperienza in quad',
            'Percorso tra i villaggi locali',
            'Paesaggi rurali di Zanzibar',
            'La vita quotidiana sull\'isola',
            'Avventura e incontro culturale',
        ],
        'activities' => ['Quad', 'Visita a un villaggio'],
        'itinerary' => [
            ['title' => 'In quad tra i villaggi', 'description' => 'Percorso in quad attraverso villaggi locali e paesaggi rurali, alla scoperta della vita quotidiana di Zanzibar.'],
        ],
        'included' => [
            ['Quad', true],
            ['Attrezzatura di sicurezza', true],
            ['Guida', true],
            ['Trasporto', true],
        ],
        'excluded' => array_merge(['Pranzo'], $standardExcluded),
        'important_info' => [],
        'faqs' => [
            ['Il pranzo è incluso?', 'No, il pranzo non è compreso in questa escursione.'],
            ['Servono una patente o requisiti particolari per guidare il quad?', 'Te lo indichiamo con precisione insieme alla disponibilità: scrivici nella richiesta chi guiderà e l\'età dei partecipanti.'],
        ],
        'related' => ['jozani-villaggio-locale', 'tour-sud-zanzibar-jozani-the-rock', 'jozani-spice-tour'],
        'seo_title' => 'Tour in quad tra i villaggi di Zanzibar',
        'seo_description' => 'Escursione in quad nella campagna di Zanzibar: villaggi locali, paesaggi rurali e la vita quotidiana dell\'isola, lontano dai percorsi turistici.',
        'seo_keywords' => "quad Zanzibar\ntour in quad Zanzibar\nescursioni avventura Zanzibar",
        'review_notes' => "Location not given in the PDF: no destination assigned.\nCheck the quad driving requirements (age, licence) before publishing them.\n".$common,
    ],

    [
        'source_ref' => 'PDF n. 11',
        'slug' => 'pungume-island-seafood',
        'title' => 'Pungume Island con pranzo di pesce',
        'tagline' => 'Un paradiso nascosto lontano dalla folla',
        'category' => 'tour-zanzibar',
        'categories' => ['escursioni-in-mare'],
        'destination' => 'pungume',
        'duration_label' => 'Giornata intera',
        'summary' => 'Una giornata intera a Pungume Island tra grotte, mangrovie, snorkeling in acque spettacolari, un banco di sabbia appartato e stelle marine. Pranzo di pesce fresco incluso.',
        'overview' => <<<'HTML'
<p>Pungume è uno dei segreti meglio custoditi di Zanzibar: un'isola dove vivere un'avventura marina autentica, lontano dalle zone più frequentate.</p>
<p>Durante la giornata si esplorano le grotte dell'isola e l'area delle mangrovie, si fa snorkeling in alcune delle acque più belle di Zanzibar e ci si rilassa su un banco di sabbia remoto, dove è possibile vedere le stelle marine.</p>
<p>A completare l'esperienza, un pranzo a base di pesce fresco.</p>
HTML,
        'highlights' => [
            'Le grotte dell\'isola',
            'L\'area delle mangrovie',
            'Snorkeling in acque cristalline',
            'Alcuni dei fondali più belli di Zanzibar',
            'Relax su un banco di sabbia lontano dalla folla',
            'Le stelle marine',
            'Pranzo di pesce fresco',
        ],
        'activities' => ['Gita in barca', 'Snorkeling', 'Esplorazione di grotte', 'Mangrovie', 'Nuoto'],
        'itinerary' => [
            ['title' => 'Grotte e mangrovie', 'description' => 'Esplorazione delle grotte dell\'isola e dell\'area delle mangrovie.', 'location' => 'Pungume'],
            ['title' => 'Snorkeling', 'description' => 'Snorkeling in acque cristalline, tra i fondali più belli di Zanzibar.'],
            ['title' => 'Banco di sabbia e stelle marine', 'description' => 'Relax su un banco di sabbia appartato, dove scoprire le stelle marine.'],
            ['title' => 'Pranzo di pesce', 'description' => 'Pranzo a base di pesce fresco, incluso.'],
        ],
        'included' => [
            ['Pranzo di pesce', false],
            ['Gita in barca', true],
            ['Attrezzatura per lo snorkeling', true],
            ['Guida', true],
            ['Trasferimenti dall\'hotel', true],
        ],
        'excluded' => $standardExcluded,
        'faqs' => [
            ['Il pranzo è incluso?', 'Sì, è incluso un pranzo a base di pesce fresco.'],
            ['Posso chiedere un pranzo diverso se non mangio pesce?', 'Indicalo nelle richieste particolari al momento della prenotazione: ti risponderemo con le alternative possibili.'],
        ],
        'related' => ['safari-blue-zanzibar', 'mnemba-snorkeling-zanzibar', 'nakupenda-prison-island'],
        'seo_title' => 'Escursione a Pungume Island con pranzo di pesce – Zanzibar',
        'seo_description' => 'Giornata a Pungume Island, Zanzibar: grotte, mangrovie, snorkeling, banco di sabbia con stelle marine e pranzo di pesce fresco. Lontano dalla folla.',
        'seo_keywords' => "Pungume island\nescursione Pungume\nescursioni in mare Zanzibar\nsnorkeling Zanzibar",
        'review_notes' => $common,
    ],

    [
        'source_ref' => 'PDF n. 12',
        'slug' => 'safari-blue-zanzibar',
        'title' => 'Safari Blue con pranzo',
        'tagline' => 'Acque turchesi, banchi di sabbia, snorkeling e sapori di Zanzibar',
        'category' => 'tour-zanzibar',
        'categories' => ['escursioni-in-mare'],
        'featured' => true,
        'duration_label' => 'Giornata intera',
        'summary' => 'Una delle esperienze marine più famose di Zanzibar: un\'intera giornata in barca tra snorkeling, banchi di sabbia, laguna e un gustoso pranzo locale.',
        'overview' => <<<'HTML'
<p>Il Safari Blue è una delle escursioni marine più celebri di Zanzibar: un'intera giornata dedicata all'esplorazione del mare, al relax e a paesaggi indimenticabili.</p>
<p>In barca si raggiungono acque cristalline dove fare snorkeling e nuotare, ci si ferma su un meraviglioso banco di sabbia e si esplorano la laguna e le aree marine circostanti.</p>
<p>Il pranzo con i sapori della cucina locale è incluso: il modo perfetto per vivere tutta la bellezza dell'Oceano Indiano.</p>
HTML,
        'highlights' => [
            'Escursione in barca',
            'Snorkeling',
            'Bagno in acque cristalline',
            'Relax su un meraviglioso banco di sabbia',
            'La laguna e le aree marine circostanti',
            'Pranzo con i sapori della cucina locale',
            'Una giornata intera nell\'Oceano Indiano',
        ],
        'activities' => ['Gita in barca', 'Snorkeling', 'Nuoto', 'Laguna'],
        'itinerary' => [
            ['title' => 'Escursione in barca', 'description' => 'Partenza in barca per una giornata intera in mare.'],
            ['title' => 'Snorkeling e bagni', 'description' => 'Snorkeling e nuotate in acque cristalline.'],
            ['title' => 'Banco di sabbia e laguna', 'description' => 'Relax su un banco di sabbia ed esplorazione della laguna e delle aree marine circostanti.'],
            ['title' => 'Pranzo locale', 'description' => 'Pranzo con i sapori della cucina locale, incluso.'],
        ],
        'included' => [
            ['Pranzo', false],
            ['Gita in barca', true],
            ['Attrezzatura per lo snorkeling', true],
            ['Guida', true],
            ['Trasferimenti dall\'hotel', true],
        ],
        'excluded' => $standardExcluded,
        'faqs' => [
            ['Il pranzo è incluso?', 'Sì, il pranzo con specialità locali è compreso.'],
            ['Quanto dura il Safari Blue?', 'È un\'escursione di un\'intera giornata. Gli orari esatti ti vengono comunicati con la conferma.'],
        ],
        'related' => ['mnemba-snorkeling-zanzibar', 'pungume-island-seafood', 'nakupenda-prison-island'],
        'seo_title' => 'Safari Blue Zanzibar con pranzo: escursione in barca',
        'seo_description' => 'Safari Blue a Zanzibar: un\'intera giornata in barca tra snorkeling, banchi di sabbia, laguna e pranzo locale incluso. Chiedi la disponibilità per le tue date.',
        'seo_keywords' => "Safari Blue Zanzibar\nSafari Blue escursione\nescursioni in barca Zanzibar",
        'review_notes' => "Departure point not given in the PDF: no destination assigned.\n".$common,
    ],

    /* ================================================================
     | SAFARI IN TANZANIA
     * ================================================================ */

    [
        'source_ref' => 'PDF n. 13',
        'slug' => 'safari-mikumi',
        'title' => 'Safari a Mikumi',
        'tagline' => 'Dalle spiagge di Zanzibar alla savana africana',
        'category' => 'safari-in-tanzania',
        'destination' => 'mikumi',
        'featured' => true,
        'summary' => 'Un vero safari africano nel Parco Nazionale di Mikumi, partendo da Zanzibar: in fuoristrada 4x4 con una guida esperta alla ricerca di elefanti, giraffe, zebre e leoni. In giornata, in 2 giorni in treno o in 3 giorni.',
        'overview' => <<<'HTML'
<p>Vivere l'emozione di un vero safari africano anche durante una vacanza a Zanzibar è possibile. Il Parco Nazionale di Mikumi è la meta ideale per chi vuole scoprire la fauna e i paesaggi della Tanzania senza rinunciare al soggiorno sull'isola.</p>
<p>Il parco si esplora a bordo di un fuoristrada 4x4 con una guida esperta, alla ricerca di elefanti, giraffe, zebre, leoni e di tanti altri animali, nello scenario spettacolare della savana.</p>
<p>Puoi scegliere tra tre formule: il <strong>safari in giornata</strong>, perfetto se hai poco tempo; i <strong>2 giorni / 1 notte con viaggio in treno</strong>, più rilassati e con un pernottamento; oppure i <strong>3 giorni / 2 notti</strong>, per un'esperienza più completa con più game drive e tempo per godersi la natura.</p>
HTML,
        'highlights' => [
            'Un vero safari africano partendo da Zanzibar',
            'Game drive in fuoristrada 4x4 con guida esperta',
            'Elefanti, giraffe, zebre, leoni e molti altri animali',
            'I paesaggi spettacolari della savana',
            'Tre formule: 1 giorno, 2 giorni in treno, 3 giorni',
        ],
        'activities' => ['Safari', 'Game drive in 4x4', 'Osservazione della fauna'],
        'itinerary' => [],
        'included' => [
            ['Trasferimenti Zanzibar–Tanzania continentale', true],
            ['Biglietti del treno, dove previsto', true],
            ['Fuoristrada 4x4 per il safari', true],
            ['Guida professionale per il safari', true],
            ['Pernottamento, dove previsto', true],
            ['Pasti', true],
            ['Ingressi al parco', true],
        ],
        'excluded' => $safariExcluded,
        'options' => [
            ['name' => 'Safari in giornata a Mikumi', 'description' => 'Un\'intera giornata di safari: l\'opzione ideale per chi ha poco tempo ma non vuole rinunciare alla natura selvaggia africana.', 'duration_label' => '1 giorno', 'included' => [], 'is_default' => true],
            ['name' => '2 giorni / 1 notte in treno', 'description' => 'Un safari più rilassato con pernottamento: si raggiunge la Tanzania continentale in treno e si unisce l\'esperienza del safari a una notte di soggiorno.', 'duration_label' => '2 giorni / 1 notte', 'included' => []],
            ['name' => '3 giorni / 2 notti', 'description' => 'Più tempo per esplorare Mikumi: un\'esperienza più immersiva, con più game drive e momenti di relax.', 'duration_label' => '3 giorni / 2 notti', 'included' => []],
        ],
        'faqs' => [
            ['Si può fare un safari in giornata partendo da Zanzibar?', 'Sì, una delle opzioni è il safari in giornata a Mikumi, pensato proprio per chi soggiorna a Zanzibar e ha poco tempo.'],
            ['Quali animali si possono vedere?', 'Durante i game drive si cercano elefanti, giraffe, zebre, leoni e molti altri animali. Trattandosi di animali selvatici, gli avvistamenti non possono essere garantiti.'],
            ['Cosa non è incluso?', 'Spese personali, assicurazione di viaggio e tutto ciò che non è espressamente indicato. Trasferimenti, ingressi, pasti e pernottamenti ti vengono confermati per iscritto in base all\'opzione scelta.'],
        ],
        'related' => ['safari-nyerere-giornata', 'safari-nyerere-3-giorni', 'safari-tarangire-ngorongoro-3-giorni'],
        'seo_title' => 'Safari a Mikumi da Zanzibar: 1, 2 o 3 giorni',
        'seo_description' => 'Safari nel Parco Nazionale di Mikumi partendo da Zanzibar: game drive in 4x4 con guida esperta. Safari di un giorno, 2 giorni in treno o 3 giorni.',
        'seo_keywords' => "safari Mikumi\nsafari Tanzania da Zanzibar\nsafari di un giorno Tanzania\nsafari Mikumi da Zanzibar",
        'review_notes' => "Train option: stations and times are not given in the PDF.\nOvernight options: type of accommodation not given.\n".$common,
    ],

    [
        'source_ref' => 'PDF n. 14',
        'slug' => 'safari-tarangire-ngorongoro-3-giorni',
        'title' => 'Safari di 3 giorni: Tarangire e Ngorongoro',
        'tagline' => 'Tre giorni indimenticabili nel nord della Tanzania',
        'category' => 'safari-in-tanzania',
        'destination' => 'tarangire',
        'destinations' => ['ngorongoro'],
        'duration_unit' => 'days',
        'duration_value' => 3,
        'duration_label' => '3 giorni',
        'summary' => 'Un safari breve ma intenso nel nord della Tanzania: il Parco Nazionale del Tarangire e l\'Area di Conservazione di Ngorongoro, tra savana, paesaggi spettacolari e tanti animali.',
        'overview' => <<<'HTML'
<p>Tre giorni per scoprire alcuni dei paesaggi e degli animali più spettacolari del nord della Tanzania. Un safari pensato per chi ha pochi giorni a disposizione ma vuole vivere l'emozione della savana africana.</p>
<p>Il primo giorno è dedicato al <strong>Parco Nazionale del Tarangire</strong>, il secondo all'<strong>Area di Conservazione di Ngorongoro</strong>. Il terzo giorno prevede un ultimo safari prima della partenza.</p>
<p>Game drive nella savana, panorami grandiosi e l'occasione di osservare una grande varietà di animali selvatici.</p>
HTML,
        'highlights' => [
            'Game drive nella savana africana',
            'Paesaggi spettacolari',
            'Una grande varietà di animali selvatici',
            'Il Parco Nazionale del Tarangire',
            'L\'Area di Conservazione di Ngorongoro',
        ],
        'activities' => ['Safari', 'Game drive in 4x4', 'Osservazione della fauna'],
        'itinerary' => [
            ['day' => 1, 'title' => 'Parco Nazionale del Tarangire', 'description' => 'Primo giorno di safari nel Tarangire.', 'location' => 'Tarangire'],
            ['day' => 2, 'title' => 'Area di Conservazione di Ngorongoro', 'description' => 'Giornata dedicata all\'Area di Conservazione di Ngorongoro.', 'location' => 'Ngorongoro'],
            ['day' => 3, 'title' => 'Safari e partenza', 'description' => 'Ultimo safari e partenza.'],
        ],
        'included' => [
            ['Trasporto per il safari', true],
            ['Fuoristrada 4x4', true],
            ['Guida professionale', true],
            ['Pernottamento', true],
            ['Pasti', true],
            ['Tasse di ingresso ai parchi e all\'area di conservazione', true],
        ],
        'excluded' => $safariExcluded,
        'faqs' => [
            ['Questo safari include il Serengeti?', 'No: il programma di 3 giorni comprende il Parco Nazionale del Tarangire e l\'Area di Conservazione di Ngorongoro. Se vuoi visitare anche il Serengeti, guarda il safari di 5 giorni / 4 notti.'],
            ['Cosa non è incluso?', 'Spese personali, assicurazione di viaggio e tutto ciò che non è espressamente indicato come incluso.'],
        ],
        'related' => ['safari-serengeti-ngorongoro-tarangire-5-giorni', 'safari-serengeti-5-giorni', 'safari-mikumi'],
        'seo_title' => 'Safari Tarangire e Ngorongoro di 3 giorni – Tanzania',
        'seo_description' => 'Safari di 3 giorni nel nord della Tanzania: Parco Nazionale del Tarangire e Area di Conservazione di Ngorongoro, con game drive in 4x4 e guida esperta.',
        'seo_keywords' => "safari Ngorongoro\nsafari Tarangire\nsafari Tanzania 3 giorni\nsafari Tanzania",
        'review_notes' => "CONFLICT IN THE PDF: the package is called «Serengeti Safari – 3 Days», but the itinerary only covers Tarangire (day 1) and Ngorongoro (day 2), with no Serengeti. It is published with the corrected title «Tarangire e Ngorongoro»: please confirm.\nDay 3: safari location not given.\nNumber of nights not given in the PDF.\n".$common,
    ],

    [
        'source_ref' => 'PDF n. 15',
        'slug' => 'safari-serengeti-ngorongoro-tarangire-5-giorni',
        'title' => 'Safari Serengeti, Ngorongoro e Tarangire – 5 giorni / 4 notti',
        'tagline' => 'Il grande safari del nord della Tanzania',
        'category' => 'safari-in-tanzania',
        'destination' => 'serengeti',
        'destinations' => ['ngorongoro', 'tarangire'],
        'featured' => true,
        'duration_unit' => 'days',
        'duration_value' => 5,
        'duration_label' => '5 giorni / 4 notti',
        'summary' => 'Il safari più completo nel nord della Tanzania: Tarangire, l\'Area di Conservazione di Ngorongoro e il Serengeti, con numerosi game drive e quattro notti di pernottamento.',
        'overview' => <<<'HTML'
<p>Un itinerario completo per chi sogna di esplorare tre delle destinazioni più iconiche della Tanzania: il Parco Nazionale del <strong>Tarangire</strong>, l'Area di Conservazione di <strong>Ngorongoro</strong> e il Parco Nazionale del <strong>Serengeti</strong>.</p>
<p>Cinque giorni attraverso alcuni degli ecosistemi più spettacolari dell'Africa orientale, con diverse giornate dedicate all'osservazione degli animali e all'esplorazione. Quattro notti di pernottamento sono incluse.</p>
HTML,
        'highlights' => [
            'Parco Nazionale del Tarangire',
            'Area di Conservazione di Ngorongoro',
            'Parco Nazionale del Serengeti',
            'Numerosi game drive',
            'Quattro notti di pernottamento',
        ],
        'activities' => ['Safari', 'Game drive in 4x4', 'Osservazione della fauna'],
        'itinerary' => [],
        'included' => [
            ['4 notti di pernottamento', false],
            ['Trasporto per il safari', true],
            ['Fuoristrada 4x4', true],
            ['Guida professionale', true],
            ['Pasti', true],
            ['Tasse di ingresso ai parchi e all\'area di conservazione', true],
        ],
        'excluded' => $safariExcluded,
        'faqs' => [
            ['Il pernottamento è incluso?', 'Sì, sono incluse quattro notti di pernottamento.'],
            ['Qual è il programma giorno per giorno?', 'Il safari tocca Tarangire, Ngorongoro e Serengeti. Il programma dettagliato giorno per giorno ti viene inviato insieme alla proposta.'],
        ],
        'related' => ['safari-serengeti-5-giorni', 'safari-tarangire-ngorongoro-3-giorni', 'safari-nyerere-3-giorni'],
        'seo_title' => 'Safari Serengeti e Ngorongoro 5 giorni / 4 notti',
        'seo_description' => 'Safari di 5 giorni e 4 notti in Tanzania: Tarangire, Ngorongoro e Serengeti con numerosi game drive e pernottamenti inclusi. Richiedi il programma completo.',
        'seo_keywords' => "safari Serengeti\nsafari Ngorongoro\nsafari Tanzania 5 giorni\nsafari Serengeti Ngorongoro",
        'review_notes' => "Day-by-day programme not given in the PDF (add it to the itinerary if available).\nType of accommodation not given.\n".$common,
    ],

    [
        'source_ref' => 'PDF n. 16',
        'slug' => 'safari-serengeti-5-giorni',
        'title' => 'Safari solo Serengeti – 5 giorni / 4 notti',
        'tagline' => 'Cinque giorni interamente dedicati al Serengeti',
        'category' => 'safari-in-tanzania',
        'destination' => 'serengeti',
        'duration_unit' => 'days',
        'duration_value' => 5,
        'duration_label' => '5 giorni / 4 notti',
        'summary' => 'Per chi vuole rallentare e vivere a fondo il Serengeti: più giorni di game drive in diverse aree del parco, albe e tramonti spettacolari e quattro notti di pernottamento.',
        'overview' => <<<'HTML'
<p>Il Serengeti è una delle destinazioni più leggendarie dell'Africa. Questo safari è pensato per chi desidera prendersi il tempo di esplorarlo con calma, dedicandogli cinque giorni interi.</p>
<p>Più giornate di game drive permettono di esplorare diverse aree del parco alla ricerca degli animali simbolo dell'Africa, di vivere albe e tramonti spettacolari e di immergersi davvero nella natura selvaggia. Quattro notti di pernottamento sono incluse.</p>
HTML,
        'highlights' => [
            'Diversi giorni di game drive',
            'Diverse aree del Serengeti',
            'Gli animali simbolo dell\'Africa',
            'Albe e tramonti spettacolari',
            'Un\'esperienza immersiva nella natura selvaggia',
            'Quattro notti di pernottamento',
        ],
        'activities' => ['Safari', 'Game drive in 4x4', 'Osservazione della fauna'],
        'itinerary' => [],
        'included' => [
            ['4 notti di pernottamento', false],
            ['Trasporto per il safari', true],
            ['Fuoristrada 4x4', true],
            ['Guida professionale', true],
            ['Pasti', true],
            ['Ingressi al parco', true],
        ],
        'excluded' => $safariExcluded,
        'faqs' => [
            ['Perché scegliere un safari solo nel Serengeti?', 'Dedicare più giorni a un solo parco permette di esplorarne aree diverse con calma e di vivere un\'esperienza più immersiva.'],
            ['Il pernottamento è incluso?', 'Sì, sono incluse quattro notti di pernottamento.'],
        ],
        'related' => ['safari-serengeti-ngorongoro-tarangire-5-giorni', 'safari-tarangire-ngorongoro-3-giorni', 'safari-mikumi'],
        'seo_title' => 'Safari nel Serengeti di 5 giorni / 4 notti – Tanzania',
        'seo_description' => 'Safari di 5 giorni interamente nel Serengeti: game drive in diverse aree del parco, albe e tramonti spettacolari e 4 notti di pernottamento incluse.',
        'seo_keywords' => "safari Serengeti\nsafari Serengeti 5 giorni\nsafari privato Tanzania",
        'review_notes' => "Day-by-day programme not given in the PDF.\nType of accommodation not given.\n".$common,
    ],

    [
        'source_ref' => 'PDF n. 17',
        'slug' => 'safari-nyerere-giornata',
        'title' => 'Safari di un giorno a Nyerere (Selous)',
        'tagline' => 'Una giornata nel cuore selvaggio della Tanzania meridionale',
        'category' => 'safari-in-tanzania',
        'destination' => 'nyerere',
        'featured' => true,
        'duration_unit' => 'days',
        'duration_value' => 1,
        'duration_label' => 'In giornata',
        'summary' => 'Un autentico safari africano in giornata partendo da Zanzibar: trasferimento in Tanzania continentale, safari nel Parco Nazionale di Nyerere (ex Selous) e rientro sull\'isola.',
        'overview' => <<<'HTML'
<p>Un'opzione perfetta per chi soggiorna a Zanzibar e vuole vivere un vero safari africano senza lasciare l'isola per più giorni.</p>
<p>Dopo il trasferimento da Zanzibar alla Tanzania continentale, si entra nel <strong>Parco Nazionale di Nyerere</strong>, l'ex Selous, per un safari tra animali selvatici e paesaggi naturali spettacolari. Al termine della giornata si rientra a Zanzibar.</p>
HTML,
        'highlights' => [
            'Trasferimento da Zanzibar alla Tanzania continentale',
            'Safari nel Parco Nazionale di Nyerere',
            'Osservazione degli animali',
            'Paesaggi naturali spettacolari',
            'Rientro a Zanzibar in giornata',
        ],
        'activities' => ['Safari', 'Osservazione della fauna'],
        'itinerary' => [
            ['title' => 'Trasferimento in Tanzania continentale', 'description' => 'Partenza da Zanzibar verso la Tanzania continentale.'],
            ['title' => 'Safari nel Parco Nazionale di Nyerere', 'description' => 'Safari alla ricerca degli animali tra paesaggi naturali spettacolari.', 'location' => 'Nyerere (Selous)'],
            ['title' => 'Rientro a Zanzibar', 'description' => 'Al termine del safari si rientra sull\'isola.'],
        ],
        'included' => [
            ['Trasferimenti Zanzibar–Tanzania continentale', true],
            ['Safari', true],
            ['Guida professionale', true],
            ['Ingressi al parco', true],
            ['Pasti', true],
        ],
        'excluded' => $safariExcluded,
        'faqs' => [
            ['Nyerere e Selous sono la stessa cosa?', 'Sì: il Parco Nazionale di Nyerere comprende gran parte di quella che era la Riserva del Selous, per questo molti lo conoscono ancora con il vecchio nome.'],
            ['Si rientra a Zanzibar in giornata?', 'Sì, il programma prevede il rientro a Zanzibar al termine del safari.'],
        ],
        'related' => ['safari-nyerere-3-giorni', 'safari-mikumi', 'safari-tarangire-ngorongoro-3-giorni'],
        'seo_title' => 'Safari di un giorno a Nyerere (Selous) da Zanzibar',
        'seo_description' => 'Safari in giornata da Zanzibar al Parco Nazionale di Nyerere, l\'ex Selous: trasferimento in Tanzania, osservazione degli animali e rientro sull\'isola.',
        'seo_keywords' => "safari Selous da Zanzibar\nsafari Nyerere\nsafari di un giorno Tanzania\nsafari Tanzania da Zanzibar",
        'review_notes' => "Means of transfer to mainland Tanzania not given in the PDF.\n".$common,
    ],

    [
        'source_ref' => 'PDF n. 18',
        'slug' => 'safari-nyerere-3-giorni',
        'title' => 'Safari a Nyerere (Selous) – 3 giorni / 2 notti',
        'tagline' => 'Tre giorni nel cuore selvaggio della Tanzania meridionale',
        'category' => 'safari-in-tanzania',
        'destination' => 'nyerere',
        'duration_unit' => 'days',
        'duration_value' => 3,
        'duration_label' => '3 giorni / 2 notti',
        'summary' => 'Un safari più completo nel Parco Nazionale di Nyerere (ex Selous): due notti in Tanzania, più game drive e il tempo per godersi senza fretta l\'atmosfera della natura selvaggia.',
        'overview' => <<<'HTML'
<p>Per chi desidera dedicare più tempo al safari, questa formula di tre giorni e due notti permette di esplorare il <strong>Parco Nazionale di Nyerere</strong> senza fretta.</p>
<p>Più game drive, più occasioni per osservare gli animali nel loro habitat naturale e il tempo per godersi davvero i paesaggi e l'atmosfera della natura selvaggia africana. Due notti di pernottamento sono incluse.</p>
HTML,
        'highlights' => [
            'Due notti in Tanzania',
            'Più game drive',
            'Esplorazione del Parco Nazionale di Nyerere',
            'Animali nel loro habitat naturale',
            'Più tempo per godersi i paesaggi della natura selvaggia',
        ],
        'activities' => ['Safari', 'Game drive in 4x4', 'Osservazione della fauna'],
        'itinerary' => [],
        'included' => [
            ['2 notti di pernottamento', false],
            ['Trasferimenti Zanzibar–Tanzania continentale', true],
            ['Fuoristrada 4x4', true],
            ['Guida professionale per il safari', true],
            ['Pasti', true],
            ['Ingressi al parco', true],
        ],
        'excluded' => $safariExcluded,
        'faqs' => [
            ['Il pernottamento è incluso?', 'Sì, sono incluse due notti di pernottamento.'],
            ['Meglio il safari in giornata o quello di 3 giorni?', 'Il safari in giornata è ideale se hai poco tempo; i 3 giorni permettono più game drive e un\'esperienza più rilassata e immersiva.'],
        ],
        'related' => ['safari-nyerere-giornata', 'safari-mikumi', 'safari-serengeti-ngorongoro-tarangire-5-giorni'],
        'seo_title' => 'Safari Nyerere (Selous) di 3 giorni / 2 notti',
        'seo_description' => 'Safari di 3 giorni e 2 notti nel Parco Nazionale di Nyerere, ex Selous: più game drive, animali nel loro habitat e pernottamenti inclusi. Partenza da Zanzibar.',
        'seo_keywords' => "safari Selous\nsafari Nyerere 3 giorni\nsafari Tanzania da Zanzibar",
        'review_notes' => "Day-by-day programme and type of accommodation not given in the PDF.\n".$common,
    ],
];

/*
| Safari programmes from info/New Note 1-3.pdf (Italian brochures, October 2026):
| Note 1 completes PDF n. 15 (day-by-day programme and accommodation), Notes 2 and 3 are new packages.
*/
$notes = require __DIR__.'/safari_notes.php';
foreach ($tours as $i => $tour) {
    if (isset($notes[$tour['slug']])) {
        $tours[$i] = array_merge($tour, $notes[$tour['slug']]);
        $tours[$i]['review_notes'] = $notes[$tour['slug']]['review_notes'].$common;
        unset($notes[$tour['slug']]);
    }
}
foreach ($notes as $slug => $tour) {
    $tour['excluded'] = $safariExcluded;
    $tours[] = $tour;
}

/*
| Safari packages and prices from info/Safaris.pdf (November 2026): new packages + prices
| for existing ones, so a fresh installation gets the same result as the data migration.
*/
$safaris = require __DIR__.'/safaris_pdf.php';
foreach ($tours as $i => $tour) {
    $p = $safaris['prices'][$tour['slug']] ?? null;
    if (! $p) {
        continue;
    }
    $tours[$i]['currency'] = 'EUR';
    $tours[$i]['price_basis'] = 'per_person';
    if (isset($p['group_prices'])) {
        $tours[$i]['group_prices'] = $p['group_prices'];
    }
    if (isset($p['duration_label']) && ($tour['duration_label'] ?? null) === $p['duration_label']['from']) {
        $tours[$i]['duration_label'] = $p['duration_label']['to'];
    }
    if (isset($p['options']) && empty($tour['options'])) {
        $tours[$i]['options'] = $p['options'];
    }
    foreach ($p['option_prices'] ?? [] as $name => [$price, $newName]) {
        foreach ($tours[$i]['options'] ?? [] as $k => $opt) {
            if ($opt['name'] === $name) {
                $tours[$i]['options'][$k]['price'] = $price;
                $tours[$i]['options'][$k]['price_basis'] = 'per_person';
                $tours[$i]['options'][$k]['name'] = $newName ?? $name;
            }
        }
    }
    $tours[$i]['review_notes'] = trim('Prices from info/Safaris.pdf ('.$p['pdf'].'). '.($p['note'] ?? '')."\n".($tour['review_notes'] ?? ''));
}
foreach ($safaris['new'] as $tour) {
    $tours[] = $tour;
}

return $tours;
