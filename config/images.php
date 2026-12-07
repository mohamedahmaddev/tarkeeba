<?php

// Free-licence photography used across the site. Every file lives in
// public/assets/img and was downscaled and re-compressed for the free instance.
// The credit list drives /credits; keep it in step with the files on disk.
return [
    'photos' => [
        'oud2' => [
            'title' => 'Agarwood (Kyara)',
            'author' => 'Prof. sc. gen. Stephan Alexander Peter',
            'license' => 'CC0',
            'license_url' => 'https://creativecommons.org/publicdomain/zero/1.0/',
            'source_url' => 'https://commons.wikimedia.org/wiki/File:Highend_Agarwood_Kyara.jpg',
        ],
        'rose' => [
            'title' => 'Dried rose petals',
            'author' => 'Fumikas Sagisavas',
            'license' => 'CC0',
            'license_url' => 'https://creativecommons.org/publicdomain/zero/1.0/',
            'source_url' => 'https://commons.wikimedia.org/wiki/File:Dried_rose_petals.jpg',
        ],
        'jasmine' => [
            'title' => 'Jasmine flower buds',
            'author' => 'Maina Tudu',
            'license' => 'CC0',
            'license_url' => 'https://creativecommons.org/publicdomain/zero/1.0/',
            'source_url' => 'https://commons.wikimedia.org/wiki/File:Jasmine_flowers_bud.jpg',
        ],
        'citrus' => [
            'title' => 'Bergamot, Jardin des Plantes de Toulouse',
            'author' => 'Krzysztof Golik',
            'license' => 'CC BY-SA 4.0',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
            'source_url' => 'https://commons.wikimedia.org/wiki/File:Citrus_%C3%97_bergamia_in_Jardin_des_Plantes_de_Toulouse_03.jpg',
        ],
        'sandal' => [
            'title' => 'Sandalwood and incense materials, Kurmi Market Kano',
            'author' => 'Fatima Bukar',
            'license' => 'CC BY-SA 4.0',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
            'source_url' => 'https://commons.wikimedia.org/wiki/File:Sandalwood_and_incense_materials_at_Kurmi_Market_Kano.jpg',
        ],
        'resin' => [
            'title' => 'Frankincense (olibanum) resin',
            'author' => 'Peter Presslein',
            'license' => 'CC BY-SA 3.0',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/3.0/',
            'source_url' => 'https://commons.wikimedia.org/wiki/File:Olibanum_resin.jpg',
        ],
        'attar_shop' => [
            'title' => 'Perfume bottles at a shop near Charminar, Hyderabad',
            'author' => 'Dev Jadiya',
            'license' => 'CC BY-SA 4.0',
            'license_url' => 'https://creativecommons.org/licenses/by-sa/4.0/',
            'source_url' => 'https://commons.wikimedia.org/wiki/File:Perfume_bottles_displayed_at_a_shop_near_Charminar_in_Hyderabad,_India.jpg',
        ],
        'glass' => [
            'title' => 'Laboratory glassware',
            'author' => 'Belikov Maxim',
            'license' => 'CC BY 4.0',
            'license_url' => 'https://creativecommons.org/licenses/by/4.0/',
            'source_url' => 'https://commons.wikimedia.org/wiki/File:Laboratory_equipment.jpg',
        ],
        'bottle' => [
            'title' => 'Amber glass perfume flask',
            'author' => 'Retired electrician',
            'license' => 'CC0',
            'license_url' => 'https://creativecommons.org/publicdomain/zero/1.0/',
            'source_url' => 'https://commons.wikimedia.org/wiki/File:Perfume_flask_with_ground-in_stopper_plug,_13.5_cm_03.jpg',
        ],
    ],

    'materials' => [
        ['photo' => 'oud2', 'image' => '/assets/img/material-oud.jpg', 'ar' => 'عود', 'en' => 'Oud'],
        ['photo' => 'rose', 'image' => '/assets/img/material-rose.jpg', 'ar' => 'ورد', 'en' => 'Rose'],
        ['photo' => 'jasmine', 'image' => '/assets/img/material-jasmine.jpg', 'ar' => 'ياسمين', 'en' => 'Jasmine'],
        ['photo' => 'citrus', 'image' => '/assets/img/material-citrus.jpg', 'ar' => 'برغموت', 'en' => 'Bergamot'],
        ['photo' => 'sandal', 'image' => '/assets/img/material-sandal.jpg', 'ar' => 'صندل', 'en' => 'Sandalwood'],
        ['photo' => 'resin', 'image' => '/assets/img/material-resin.jpg', 'ar' => 'لبان', 'en' => 'Frankincense'],
    ],

    'banners' => [
        'formulas' => ['photo' => 'attar_shop', 'image' => '/assets/img/banner-formulas.jpg'],
        'experiments' => ['photo' => 'glass', 'image' => '/assets/img/banner-experiments.jpg'],
        'oils' => ['photo' => 'bottle', 'image' => '/assets/img/banner-oils.jpg'],
    ],
];
