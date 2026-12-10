<?php

/*
|--------------------------------------------------------------------------
| Safari packages and prices from info/Safaris.pdf (November 2026)
|--------------------------------------------------------------------------
| The PDF gives, for each package: name, length and the TOTAL price by number of people (EUR).
| It does NOT give a day-by-day programme, accommodation, meals, transfers or included services:
| none of these are invented here. Texts are short and in simple Italian.
|
| 'new'    → packages that did not exist on the website yet (created by content:import-tours)
| 'prices' → prices for packages that already exist (added only where no price was entered)
*/

$pdfNote = "Source: info/Safaris.pdf (prices in EUR, total price for the whole group by number of people).\n"
    ."NOT in the PDF – please complete in the admin if you want them on the page: day-by-day programme, accommodation, meals, transfers/flights, included and excluded services, departure point and times.\n"
    ."The booking total counts children as people (the PDF only says «number of people»): check if children have a different price.";

$safariExcluded = ['Spese personali', 'Assicurazione di viaggio', 'Tutto ciò che non è espressamente indicato come incluso'];

return [

    'new' => [

        /* ---------------------------------------------------------- PDF n. 1 */
        [
            'source_ref' => 'Safaris.pdf n. 1',
            'slug' => 'safari-tarangire-2-giorni',
            'title' => 'Safari al Tarangire – 2 giorni / 1 notte',
            'tagline' => 'Elefanti e baobab nel nord della Tanzania',
            'category' => 'safari-in-tanzania',
            'destination' => 'tarangire',
            'duration_unit' => 'days',
            'duration_value' => 2,
            'duration_label' => '2 giorni / 1 notte',
            'currency' => 'EUR',
            'price_basis' => 'per_person',
            'group_prices' => [
                ['people' => 2, 'total' => 2250], ['people' => 3, 'total' => 3300], ['people' => 4, 'total' => 3700],
                ['people' => 5, 'total' => 4575], ['people' => 6, 'total' => 5030],
            ],
            'summary' => 'Un safari breve nel Parco Nazionale del Tarangire: due giorni e una notte tra elefanti, baobab giganti e la savana del nord della Tanzania.',
            'overview' => <<<'HTML'
<p>Hai poco tempo ma vuoi vivere un vero safari? Questo è il safari giusto per te.</p>
<p>Il <strong>Parco Nazionale del Tarangire</strong> si trova nel nord della Tanzania. È famoso per i suoi <strong>grandi gruppi di elefanti</strong> e per i <strong>baobab</strong>, alberi enormi e antichissimi. Il fiume Tarangire attraversa il parco e attira molti animali.</p>
<p>In due giorni e una notte fai i game drive e scopri la savana con calma.</p>
HTML,
            'highlights' => [
                'Un safari breve: 2 giorni e 1 notte',
                'Il Parco Nazionale del Tarangire',
                'Grandi gruppi di elefanti',
                'I baobab giganti',
                'Il prezzo a persona scende se il gruppo è più grande',
            ],
            'activities' => ['Safari', 'Game drive', 'Osservazione della fauna'],
            'itinerary' => [],
            'included' => [],
            'excluded' => $safariExcluded,
            'faqs' => [
                ['Quanto costa?', 'Il prezzo dipende dal numero di persone: per esempio € 2.250 in totale per 2 persone (€ 1.125 a persona) e € 5.030 in totale per 6 persone. Trovi tutti i prezzi nella tabella «Prezzi per numero di persone».'],
                ['Siamo più di 6 persone: possiamo prenotare?', 'Sì. Scrivici o invia la richiesta: ti mandiamo un preventivo per il tuo gruppo.'],
            ],
            'related' => ['safari-tarangire-ngorongoro-3-giorni', 'safari-ngorongoro-tarangire-2-giorni', 'safari-serengeti-ngorongoro-4-giorni'],
            'seo_title' => 'Safari al Tarangire di 2 giorni / 1 notte – Tanzania',
            'seo_description' => 'Safari di 2 giorni e 1 notte nel Parco Nazionale del Tarangire: elefanti, baobab e savana. Prezzi da € 838 a persona in base al numero di persone.',
            'seo_keywords' => "safari Tarangire\nsafari Tanzania 2 giorni\nsafari breve Tanzania",
            'review_notes' => $pdfNote,
        ],

        /* ---------------------------------------------------------- PDF n. 3 */
        [
            'source_ref' => 'Safaris.pdf n. 3',
            'slug' => 'safari-serengeti-ngorongoro-4-giorni',
            'title' => 'Safari Serengeti e Ngorongoro – 4 giorni / 3 notti',
            'tagline' => 'Le grandi pianure del Serengeti e il cratere di Ngorongoro',
            'category' => 'safari-in-tanzania',
            'destination' => 'serengeti',
            'destinations' => ['ngorongoro'],
            'duration_unit' => 'days',
            'duration_value' => 4,
            'duration_label' => '4 giorni / 3 notti',
            'currency' => 'EUR',
            'price_basis' => 'per_person',
            'group_prices' => [
                ['people' => 2, 'total' => 3950], ['people' => 3, 'total' => 5690], ['people' => 4, 'total' => 6100],
                ['people' => 5, 'total' => 7550], ['people' => 6, 'total' => 8680],
            ],
            'summary' => 'Quattro giorni e tre notti nei due luoghi più famosi della Tanzania: il Parco Nazionale del Serengeti e il cratere di Ngorongoro.',
            'overview' => <<<'HTML'
<p>Questo safari unisce i due luoghi più famosi della Tanzania.</p>
<p>Il <strong>Serengeti</strong> è un parco enorme, con pianure che sembrano senza fine. Qui vivono leoni, ghepardi, elefanti, giraffe, zebre e gnu. È uno dei posti migliori al mondo per vedere gli animali selvatici.</p>
<p>Il <strong>cratere di Ngorongoro</strong> è un grande cratere vulcanico. Sul fondo vivono moltissimi animali tutto l'anno, quindi è più facile vederli da vicino.</p>
<p>In quattro giorni e tre notti hai il tempo di vivere il safari senza fretta.</p>
HTML,
            'highlights' => [
                'Il Parco Nazionale del Serengeti',
                'Il cratere di Ngorongoro',
                'Leoni, elefanti, giraffe, zebre e molti altri animali',
                '4 giorni e 3 notti di safari',
                'Il prezzo a persona scende se il gruppo è più grande',
            ],
            'activities' => ['Safari', 'Game drive', 'Osservazione della fauna'],
            'itinerary' => [],
            'included' => [],
            'excluded' => $safariExcluded,
            'faqs' => [
                ['Quanto costa?', 'Il prezzo dipende dal numero di persone: per esempio € 3.950 in totale per 2 persone (€ 1.975 a persona) e € 8.680 in totale per 6 persone. Trovi tutti i prezzi nella tabella «Prezzi per numero di persone».'],
                ['Vedremo sicuramente tutti gli animali?', 'Gli animali sono selvatici e liberi, quindi nessuno può garantire gli avvistamenti. Serengeti e Ngorongoro però sono tra i posti migliori dell\'Africa per vederli.'],
                ['Siamo più di 6 persone: possiamo prenotare?', 'Sì. Scrivici o invia la richiesta: ti mandiamo un preventivo per il tuo gruppo.'],
            ],
            'related' => ['safari-serengeti-ngorongoro-tarangire-5-giorni', 'safari-tanzania-6-giorni', 'safari-serengeti-volo-2-notti'],
            'seo_title' => 'Safari Serengeti e Ngorongoro di 4 giorni / 3 notti',
            'seo_description' => 'Safari di 4 giorni e 3 notti in Tanzania: Parco Nazionale del Serengeti e cratere di Ngorongoro. Prezzi da € 1.447 a persona in base al numero di persone.',
            'seo_keywords' => "safari Serengeti Ngorongoro\nsafari Tanzania 4 giorni\nsafari Serengeti",
            'review_notes' => $pdfNote,
        ],

        /* ---------------------------------------------------------- PDF n. 6 */
        [
            'source_ref' => 'Safaris.pdf n. 6',
            'slug' => 'safari-serengeti-volo-2-notti',
            'title' => 'Serengeti in volo – 2 notti (fly-in safari)',
            'tagline' => 'Con un volo diretto arrivi subito nel Serengeti',
            'category' => 'safari-in-tanzania',
            'destination' => 'serengeti',
            'duration_label' => '2 notti · volo diretto',
            'currency' => 'EUR',
            'price_basis' => 'per_person',
            'group_prices' => [
                ['people' => 2, 'total' => 3820], ['people' => 3, 'total' => 4650], ['people' => 4, 'total' => 5440],
            ],
            'summary' => 'Un safari nel Serengeti con volo diretto: niente lunghi viaggi in auto, più tempo per vedere gli animali. Due notti nel parco più famoso della Tanzania.',
            'overview' => <<<'HTML'
<p>Vuoi vedere il Serengeti ma non vuoi passare molte ore in auto? Con il <strong>fly-in safari</strong> prendi un <strong>volo diretto per il Serengeti</strong>.</p>
<p>Così arrivi subito nel parco e hai più tempo per il safari. Restano <strong>due notti</strong> per scoprire le grandi pianure del Serengeti e i suoi animali: leoni, ghepardi, elefanti, giraffe, zebre e gnu.</p>
<p>È una buona scelta se hai pochi giorni o se vuoi un viaggio più comodo.</p>
HTML,
            'highlights' => [
                'Volo diretto per il Serengeti',
                'Meno ore in auto, più tempo per il safari',
                'Due notti nel Serengeti',
                'Le grandi pianure e i loro animali',
                'Il prezzo a persona scende se il gruppo è più grande',
            ],
            'activities' => ['Safari', 'Volo diretto', 'Game drive', 'Osservazione della fauna'],
            'itinerary' => [],
            'included' => [],
            'excluded' => $safariExcluded,
            'faqs' => [
                ['Quanto costa?', 'Il prezzo dipende dal numero di persone: € 3.820 in totale per 2 persone (€ 1.910 a persona), € 4.650 per 3 persone e € 5.440 per 4 persone.'],
                ['Da dove parte il volo?', 'Ti diamo tutti i dettagli del volo quando confermiamo la prenotazione. Scrivici se hai domande prima di prenotare.'],
                ['Siamo più di 4 persone: possiamo prenotare?', 'Sì. Scrivici o invia la richiesta: ti mandiamo un preventivo per il tuo gruppo.'],
            ],
            'related' => ['safari-serengeti-ngorongoro-4-giorni', 'safari-serengeti-5-giorni', 'safari-serengeti-ngorongoro-tarangire-5-giorni'],
            'seo_title' => 'Fly-in safari nel Serengeti – 2 notti con volo diretto',
            'seo_description' => 'Safari nel Serengeti con volo diretto: 2 notti nel parco, meno ore in auto e più tempo per gli animali. Prezzi da € 1.360 a persona in base al gruppo.',
            'seo_keywords' => "fly-in safari Serengeti\nsafari in volo Tanzania\nsafari Serengeti volo",
            'review_notes' => "Fly-in: the PDF says only «2 Nights – Direct Flight to Serengeti». Departure airport, flight times, number of days and luggage limits are not given: complete them before customers ask.\n".$pdfNote,
        ],
    ],

    /*
    | Prices for packages that already exist on the website.
    | Applied only where the package has no price yet, so prices entered in the admin are never changed.
    */
    'prices' => [
        // PDF n. 2 – Tarangire & Ngorongoro, 3 days / 2 nights
        'safari-tarangire-ngorongoro-3-giorni' => [
            'pdf' => 'n. 2',
            'duration_label' => ['from' => '3 giorni', 'to' => '3 giorni / 2 notti'],
            'group_prices' => [
                ['people' => 2, 'total' => 2850], ['people' => 3, 'total' => 3350], ['people' => 4, 'total' => 4180],
                ['people' => 5, 'total' => 5180], ['people' => 6, 'total' => 5450],
            ],
        ],
        // PDF n. 4 – Tarangire, Serengeti & Ngorongoro, 5 days / 4 nights
        'safari-serengeti-ngorongoro-tarangire-5-giorni' => [
            'pdf' => 'n. 4',
            'group_prices' => [
                ['people' => 2, 'total' => 5150], ['people' => 3, 'total' => 7500], ['people' => 4, 'total' => 8100],
                ['people' => 5, 'total' => 10050], ['people' => 6, 'total' => 11130],
            ],
        ],
        // PDF n. 5 – Serengeti Safari, 5 days / 4 nights (price given only for 2 people)
        'safari-serengeti-5-giorni' => [
            'pdf' => 'n. 5',
            'group_prices' => [['people' => 2, 'total' => 5150]],
            'note' => 'The PDF gives the price only for 2 people: other group sizes show «price on request».',
        ],
        // PDF n. 7 – Serengeti, Tarangire & Ngorongoro, 6 days / 5 nights (price given only for 2 people)
        'safari-tanzania-6-giorni' => [
            'pdf' => 'n. 7',
            'group_prices' => [['people' => 2, 'total' => 5500]],
            'note' => 'Matched to «Tanzania Wild Safari – 6 giorni / 5 notti» (same parks and length): please check it is the same programme. The PDF gives the price only for 2 people.',
        ],
        // PDF – Selous (Nyerere National Park): shared and private day trip, 2 people
        'safari-nyerere-giornata' => [
            'pdf' => 'Selous',
            'options' => [
                ['name' => 'Safari condiviso', 'description' => 'Fai il safari insieme ad altri viaggiatori: è la scelta più economica.', 'group_prices' => [['people' => 2, 'total' => 900]], 'is_default' => true],
                ['name' => 'Safari privato', 'description' => 'Il fuoristrada e la guida sono solo per voi: decidete voi il ritmo della giornata.', 'group_prices' => [['people' => 2, 'total' => 1150]]],
            ],
            'note' => 'The PDF gives the Selous prices for 2 people only: «Shared Safari» € 900 (€ 450 per person) and «Private Day Trip» € 1,150 (€ 575 per person). It does not say the shared safari is a day trip: it was added as an option of the day trip, please check. «3 Days / 2 nights» is listed without a price, so the 3-day Nyerere safari still shows «price on request».',
        ],
        // PDF – Mikumi National Park: prices per person for the three existing options
        'safari-mikumi' => [
            'pdf' => 'Mikumi',
            'option_prices' => [
                // option name on the website => [price per person, new name]
                'Safari in giornata a Mikumi' => [400, 'Safari in giornata a Mikumi (condiviso)'],
                '2 giorni / 1 notte in treno' => [550, null],
                '3 giorni / 2 notti' => [700, null],
            ],
            'note' => 'Mikumi prices from the PDF are per person: shared day trip € 400, 2 days € 550, 3 days / 2 nights € 700. The PDF does not mention the train for the 2-day safari: check the option description.',
        ],
    ],
];
