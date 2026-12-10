<?php

/*
| Categories and destinations. Destination descriptions contain only general,
| well-established information about the places, never claims about the company's services.
*/

return [
    'categories' => [
        [
            'slug' => 'tour-zanzibar', 'name' => 'Tour di Zanzibar', 'sort_order' => 1,
            'summary' => 'Escursioni sull\'isola e nel suo mare: atolli e banchi di sabbia, Stone Town, foreste, spezie e villaggi.',
            'description' => "<p>Zanzibar è molto più di una spiaggia da cartolina. Le nostre escursioni sull'isola uniscono il mare turchese di Mnemba, Nakupenda e Pungume alla storia di Stone Town e di Prison Island, alla natura della Jozani Forest e alla vita autentica dei villaggi.</p>\n<p>Scegli l'esperienza che preferisci e chiedici la disponibilità per le tue date.</p>",
            'seo_title' => 'Escursioni a Zanzibar: mare, isole, Stone Town e natura',
            'seo_description' => 'Tutte le escursioni a Zanzibar: Mnemba, Nakupenda, Prison Island, Stone Town, Safari Blue, Pungume, Jozani Forest e il sud dell\'isola. Con guida locale.',
        ],
        [
            'slug' => 'safari-in-tanzania', 'name' => 'Safari in Tanzania', 'sort_order' => 2,
            'summary' => 'Dalla spiaggia alla savana: safari di uno o più giorni nei parchi della Tanzania, con partenza da Zanzibar.',
            'description' => "<p>Durante una vacanza a Zanzibar è possibile vivere anche l'emozione di un safari africano. Proponiamo safari di un giorno nei parchi più vicini, come Mikumi e Nyerere, e itinerari di più giorni nel nord della Tanzania tra Tarangire, Ngorongoro e Serengeti.</p>",
            'seo_title' => 'Safari in Tanzania da Zanzibar: Serengeti, Ngorongoro, Mikumi',
            'seo_description' => 'Safari in Tanzania con partenza da Zanzibar: safari di un giorno a Mikumi e Nyerere e itinerari di più giorni tra Tarangire, Ngorongoro e Serengeti.',
        ],
        [
            'slug' => 'escursioni-in-mare', 'name' => 'Escursioni in mare', 'sort_order' => 3,
            'summary' => 'Snorkeling, banchi di sabbia e isole: le escursioni in barca nell\'Oceano Indiano.',
            'description' => "<p>Barche, maschera e boccaglio, banchi di sabbia bianchissima e acque dai mille toni di turchese: le escursioni in mare sono il modo più bello per vivere l'Oceano Indiano intorno a Zanzibar.</p>",
            'seo_title' => 'Escursioni in barca e snorkeling a Zanzibar',
            'seo_description' => 'Escursioni in mare a Zanzibar: snorkeling a Mnemba, banco di sabbia di Nakupenda, Safari Blue, Pungume Island e Prison Island.',
        ],
        [
            'slug' => 'esperienze-culturali', 'name' => 'Esperienze culturali', 'sort_order' => 4,
            'summary' => 'Stone Town, l\'Isola delle Spezie e la vita dei villaggi: la Zanzibar autentica.',
            'description' => "<p>Storia, tradizioni e incontri: le esperienze culturali raccontano Zanzibar attraverso il centro storico di Stone Town, la storia di Prison Island, il patrimonio delle spezie e la vita quotidiana dei villaggi.</p>",
            'seo_title' => 'Esperienze culturali a Zanzibar: Stone Town, spezie e villaggi',
            'seo_description' => 'Esperienze culturali a Zanzibar: visita di Stone Town, tour delle spezie, villaggi locali e Prison Island, con una guida locale.',
        ],
        [
            'slug' => 'natura-e-avventura', 'name' => 'Natura e avventura', 'sort_order' => 5,
            'summary' => 'Foreste, grotte, spiagge nascoste e percorsi in quad nell\'entroterra.',
            'description' => "<p>Per chi vuole scoprire il lato più naturale e avventuroso dell'isola: la Jozani Forest, le grotte del sud, le spiagge appartate e la campagna di Zanzibar in quad.</p>",
            'seo_title' => 'Natura e avventura a Zanzibar: Jozani, grotte e quad',
            'seo_description' => 'Escursioni nella natura di Zanzibar: Jozani Forest, grotte e spiagge del sud, The Rock e tour in quad tra i villaggi.',
        ],
    ],

    'destinations' => [
        // Zanzibar
        [
            'slug' => 'stone-town', 'name' => 'Stone Town', 'region' => 'zanzibar', 'sort_order' => 1,
            'summary' => 'Il cuore storico di Zanzibar, patrimonio mondiale dell\'UNESCO.',
            'description' => "<p>Stone Town è la parte antica di Zanzibar City e dal 2000 è patrimonio mondiale dell'UNESCO. Le sue vie strette, le porte intagliate, i palazzi e i mercati raccontano secoli di scambi tra Africa, mondo arabo, India ed Europa.</p>\n<p>Passeggiare per Stone Town significa scoprire la storia e l'anima swahili dell'isola.</p>",
        ],
        [
            'slug' => 'prison-island', 'name' => 'Prison Island', 'region' => 'zanzibar', 'sort_order' => 2,
            'summary' => 'La piccola isola delle tartarughe giganti, a breve distanza da Stone Town.',
            'description' => "<p>Prison Island, chiamata anche Changuu, è una piccola isola di fronte a Stone Town. Deve il suo nome a un edificio costruito alla fine dell'Ottocento come prigione, poi utilizzato come stazione di quarantena.</p>\n<p>Oggi è famosa soprattutto per le tartarughe giganti di Aldabra che vivono sull'isola.</p>",
        ],
        [
            'slug' => 'nakupenda', 'name' => 'Nakupenda', 'region' => 'zanzibar', 'sort_order' => 3,
            'summary' => 'Il banco di sabbia bianca più fotografato di Zanzibar.',
            'description' => "<p>Nakupenda è un banco di sabbia bianchissima che emerge dal mare al largo di Stone Town. In swahili il suo nome significa «ti amo».</p>\n<p>Circondato da acque cristalline, è un luogo ideale per fare il bagno, lo snorkeling e godersi il sole.</p>",
        ],
        [
            'slug' => 'nyange', 'name' => 'Nyange', 'region' => 'zanzibar', 'sort_order' => 4,
            'summary' => 'Acque turchesi e banchi di sabbia di fronte alla costa di Zanzibar.',
            'description' => "<p>Nyange è una delle aree di mare dove fare il bagno e lo snorkeling durante le escursioni in barca, abbinata alla visita di Prison Island o di Stone Town.</p>",
        ],
        [
            'slug' => 'mnemba', 'name' => 'Mnemba', 'region' => 'zanzibar', 'sort_order' => 5,
            'summary' => 'L\'atollo al largo della costa nord-orientale, paradiso dello snorkeling.',
            'description' => "<p>Mnemba è un piccolo atollo al largo della costa nord-orientale di Zanzibar. L'isola è privata, ma le acque che la circondano, protette come area marina di conservazione, sono tra le più apprezzate dell'arcipelago per lo snorkeling.</p>",
        ],
        [
            'slug' => 'jozani-forest', 'name' => 'Jozani Forest', 'region' => 'zanzibar', 'sort_order' => 6,
            'summary' => 'La foresta del Parco Nazionale Jozani Chwaka Bay, casa del colobo rosso di Zanzibar.',
            'description' => "<p>La Jozani Forest fa parte del Jozani Chwaka Bay National Park, l'unico parco nazionale di Zanzibar. È l'habitat del colobo rosso di Zanzibar, una scimmia che vive solo sull'isola, e ospita anche un'area di mangrovie.</p>",
        ],
        [
            'slug' => 'sud-zanzibar', 'name' => 'Sud di Zanzibar', 'region' => 'zanzibar', 'sort_order' => 7,
            'summary' => 'Grotte, spiagge appartate e The Rock, il ristorante sulla roccia nel mare.',
            'description' => "<p>Il sud di Zanzibar è la parte più tranquilla e naturale dell'isola, con spiagge appartate come Mtende, grotte e alcuni luoghi diventati simbolo dell'isola, come The Rock, il ristorante costruito su una roccia affacciata sull'oceano.</p>",
        ],
        [
            'slug' => 'pungume', 'name' => 'Pungume Island', 'region' => 'zanzibar', 'sort_order' => 8,
            'summary' => 'Un\'isola poco frequentata, tra grotte, mangrovie e banchi di sabbia.',
            'description' => "<p>Pungume è un'isola lontana dalle zone più affollate, dove si alternano grotte, mangrovie, fondali per lo snorkeling e un banco di sabbia appartato dove si incontrano le stelle marine.</p>",
        ],
        // Tanzania
        [
            'slug' => 'mikumi', 'name' => 'Mikumi', 'region' => 'tanzania', 'sort_order' => 20,
            'summary' => 'Un parco nazionale della Tanzania raggiungibile anche con un safari in giornata da Zanzibar.',
            'description' => "<p>Il Parco Nazionale di Mikumi si trova nel centro-sud della Tanzania. Le sue pianure aperte sono abitate da elefanti, giraffe, zebre, leoni e molte altre specie, e lo rendono una meta ideale per un primo safari.</p>",
        ],
        [
            'slug' => 'nyerere', 'name' => 'Nyerere (Selous)', 'region' => 'tanzania', 'sort_order' => 21,
            'summary' => 'Il grande parco del sud della Tanzania, un tempo parte della Riserva del Selous.',
            'description' => "<p>Il Parco Nazionale di Nyerere, istituito nel 2019, comprende gran parte di quella che era la Riserva del Selous, una delle aree protette più vaste dell'Africa. Il fiume Rufiji attraversa paesaggi selvaggi popolati da numerose specie animali.</p>",
        ],
        [
            'slug' => 'tarangire', 'name' => 'Tarangire', 'region' => 'tanzania', 'sort_order' => 22,
            'summary' => 'Baobab secolari e grandi branchi di elefanti nel nord della Tanzania.',
            'description' => "<p>Il Parco Nazionale del Tarangire, nel nord della Tanzania, è celebre per i suoi baobab e per i numerosi elefanti che si radunano lungo il fiume Tarangire.</p>",
        ],
        [
            'slug' => 'ngorongoro', 'name' => 'Ngorongoro', 'region' => 'tanzania', 'sort_order' => 23,
            'summary' => 'Il celebre cratere vulcanico e la sua area di conservazione, patrimonio UNESCO.',
            'description' => "<p>L'Area di Conservazione di Ngorongoro, patrimonio mondiale dell'UNESCO, ospita il famoso cratere: un'enorme caldera vulcanica che custodisce un ecosistema ricchissimo di fauna.</p>",
        ],
        [
            'slug' => 'serengeti', 'name' => 'Serengeti', 'region' => 'tanzania', 'sort_order' => 24,
            'summary' => 'Le pianure sconfinate della grande migrazione.',
            'description' => "<p>Il Parco Nazionale del Serengeti è una delle aree naturali più famose del mondo: pianure sconfinate, predatori e la grande migrazione di gnu e zebre che ogni anno attraversa l'ecosistema.</p>",
        ],
    ],
];
