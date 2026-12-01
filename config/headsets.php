<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Maximum Number Of Headsets
    |--------------------------------------------------------------------------
    |
    | The lab owns at most this many headsets: the admin cannot add more.
    |
    */

    'max' => 5,

    /*
    |--------------------------------------------------------------------------
    | Headset Models
    |--------------------------------------------------------------------------
    |
    | The headset models the lab owns, shown on the home page with a 3D
    | preview. The key is stored in the "model" column of each headset.
    |
    */

    'models' => [
        'quest-2' => [
            'name' => 'Meta Quest 2',
            'description' => 'Il visore del 2020: leggero e semplice da usare, ideale per giochi ed esperienze in realtà virtuale. Mostra l\'ambiente intorno in bianco e nero.',
            'specs' => [
                'Schermo LCD, 1832 × 1920 pixel per occhio',
                'Lenti di Fresnel',
                'Visione dell\'ambiente in bianco e nero',
                'Controller Touch con anello di tracciamento',
            ],
        ],

        'quest-3' => [
            'name' => 'Meta Quest 3',
            'description' => 'Il visore del 2023: più sottile e nitido, con visione a colori dell\'ambiente per la realtà mista, cioè oggetti virtuali nella stanza reale.',
            'specs' => [
                'Schermo LCD, 2064 × 2208 pixel per occhio',
                'Lenti pancake, più sottili e nitide',
                'Visione dell\'ambiente a colori per la realtà mista',
                'Controller Touch Plus, senza anello',
            ],
        ],
    ],

];
