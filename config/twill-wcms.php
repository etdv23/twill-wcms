<?php

return [
    'pages' => [
        'url_prefix' => '',
        'templates' => [
            'default' => ['label' => 'Default', 'contained' => true, 'header' => true, 'footer' => true],
            'full-width' => ['label' => 'Full-width', 'contained' => false, 'header' => true, 'footer' => true],
            'blank' => ['label' => 'Blank', 'contained' => false, 'header' => false, 'footer' => false],
        ],
        // Extra metadata keys: key => ['translated' => bool, 'type' => string|integer|float|boolean|array, 'rules' => [...]].
        // The admin field for each key is yours to add to the form.
        'metadata' => [],
    ],
    'posts' => [
        'url_prefix' => 'blog',
        'templates' => [
            'default' => ['label' => 'Default', 'contained' => true, 'header' => true, 'footer' => true],
            'full-width' => ['label' => 'Full-width', 'contained' => false, 'header' => true, 'footer' => true],
            'blank' => ['label' => 'Blank', 'contained' => false, 'header' => false, 'footer' => false],
        ],
        'metadata' => [],
    ],
    'embed' => [
        // Key profiles by the exact HTTPS script URL, without a query or fragment.
        // Optional: title; companion => [tag => 'div' or 'blockquote', attributes => [name => regex]];
        // resources => [CSP resource directive => list of HTTPS origins].
        'script_providers' => [],
    ],
    'default_crops' => [
        'image_media' => [
            'default' => [
                [
                    'name' => 'default',
                    'ratio' => 0,
                ],
            ],
            'mobile' => [
                [
                    'name' => 'mobile',
                    'ratio' => 1,
                ],
            ],
            'flexible' => [
                [
                    'name' => 'free',
                    'ratio' => 0,
                ],
                [
                    'name' => 'landscape',
                    'ratio' => 16 / 9,
                ],
                [
                    'name' => 'portrait',
                    'ratio' => 3 / 5,
                ],
            ],
        ],
    ],
];
