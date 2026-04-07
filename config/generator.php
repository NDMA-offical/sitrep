<?php

return [
    /**
     * If any input file(image) as default will use options below.
     */
    "image" => [
        /**
         * Path for store the image.
         *
         * Available options:
         * 1. public
         * 2. storage
         * 3. S3
         */
        "disk" => "storage",

        /**
         * Will be used if image is nullable and default value is null.
         */
        "default" => "https://via.placeholder.com/350?text=No+Image+Avaiable",

        /**
         * Crop the uploaded image using intervention image.
         */
        "crop" => true,

        /**
         * When set to true the uploaded image aspect ratio will still original.
         */
        "aspect_ratio" => true,

        /**
         * Crop image size.
         */
        "width" => 500,
        "height" => 500,
    ],

    "format" => [
        /**
         * Will be used to first year on select, if any column type year.
         */
        "first_year" => 1970,

        /**
         * If any date column type will cast and display used this format, but for input date still will used Y-m-d format.
         *
         * another most common format:
         * - M d Y
         * - d F Y
         * - Y m d
         */
        "date" => "Y-m-d",

        /**
         * If any input type month will cast and display used this format.
         */
        "month" => "Y/m",

        /**
         * If any input type time will cast and display used this format.
         */
        "time" => "H:i",

        /**
         * If any datetime column type or datetime-local on input, will cast and display used this format.
         */
        "datetime" => "Y-m-d H:i:s",

        /**
         * Limit string on index view for any column type text or long text.
         */
        "limit_text" => 100,
    ],

    /**
     * It will be used for generator to manage and showing menus on sidebar views.
     *
     * Example:
     * [
     *   'header' => 'Main',
     *
     *   // All permissions in menus[] and submenus[]
     *   'permissions' => ['test view'],
     *
     *   menus' => [
     *       [
     *          'title' => 'Main Data',
     *          'icon' => '<i class="bi bi-collection-fill"></i>',
     *          'route' => null,
     *
     *          // permission always null when isset submenus
     *          'permission' => null,
     *
     *          // All permissions on submenus[] and will empty[] when submenus equals to []
     *          'permissions' => ['test view'],
     *
     *          'submenus' => [
     *                 [
     *                     'title' => 'Tests',
     *                     'route' => '/tests',
     *                     'permission' => 'test view'
     *                  ]
     *               ],
     *           ],
     *       ],
     *  ],
     *
     * This code below always changes when you use a generator, and maybe you must format the code.
     */
    "sidebars" => [
    [
        'header' => 'Main',
        'permissions' => [
            'test view',
            'province view',
            'district view',
            'road view',
            'bridge view',
            'flood relief activity view',
            'sitrep view',
            'cause view',
            'relief category view',
            'agriculture view',
            'union council view',
            'tehsil view',
            'inundation view'
        ],
        'menus' => [
            [
                'title' => 'Provinces',
                'icon' => '<i class="bi bi-geo-alt"></i>',
                'route' => '/provinces',
                'permission' => 'province view',
                'permissions' => [],
                'submenus' => []
            ],
            [
                'title' => 'Districts',
                'icon' => '<i class="bi bi-pin-map"></i>',
                'route' => '/districts',
                'permission' => 'district view',
                'permissions' => [],
                'submenus' => []
            ],
            [
                'title' => 'Tehsils',
                'icon' => '<i class="bi bi-map"></i>',
                'route' => '/tehsils',
                'permission' => 'tehsil view',
                'permissions' => [],
                'submenus' => []
            ],
            [
                'title' => 'Union Councils',
                'icon' => '<i class="bi bi-compass"></i>',
                'route' => '/union-councils',
                'permission' => 'union council view',
                'permissions' => [],
                'submenus' => []
            ],
            [
                'title' => 'Road Parameters',
                'icon' => '<i class="bi bi-sign-stop-lights"></i>',
                'route' => '/roads',
                'permission' => 'road view',
                'permissions' => [],
                'submenus' => []
            ],
            [
                'title' => 'Bridge Parameters',
                'icon' => '<i class="bi bi-map"></i>',
                'route' => '/bridges',
                'permission' => 'bridge view',
                'permissions' => [],
                'submenus' => []
            ],
            [
                'title' => 'Flood Relief Activities',
                'icon' => '<i class="bi bi-activity"></i>',
                'route' => '/flood-relief-activities',
                'permission' => 'flood relief activity view',
                'permissions' => [],
                'submenus' => []
            ],
            [
                'title' => 'Causes Parameters',
                'icon' => '<i class="bi bi-bullseye"></i>',
                'route' => '/causes',
                'permission' => 'cause view',
                'permissions' => [],
                'submenus' => []
            ],
            [
                'title' => 'Sitreps',
                'icon' => '<i class="bi bi-card-list"></i>',
                'route' => '/sitreps',
                'permission' => 'sitrep view',
                'permissions' => [],
                'submenus' => []
            ],
            [
                'title' => 'Relief Categories',
                'icon' => '<i class="bi bi-list-ol"></i>',
                'route' => '/relief-categories',
                'permission' => 'relief category view',
                'permissions' => [],
                'submenus' => []
            ],
            [
                'title' => 'Access Agricultures',
                'icon' => '<i class="bi bi-flower1"></i>',
                'route' => '/agricultures',
                'permission' => 'agriculture view',
                'permissions' => [],
                'submenus' => []
            ],
            [
                'title' => 'Inundations',
                'icon' => '<i class="bi bi-water"></i>',
                'route' => '/inundations',
                'permission' => 'inundation view',
                'permissions' => [],
                'submenus' => []
            ]
        ]
    ],
    [
        'header' => 'Users',
        'permissions' => [
            'user view',
            'role & permission view'
        ],
        'menus' => [
            [
                'title' => 'Users',
                'icon' => '<i class="bi bi-people-fill"></i>',
                'route' => '/users',
                'permission' => 'user view',
                'permissions' => [],
                'submenus' => []
            ],
            [
                'title' => 'Roles & permissions',
                'icon' => '<i class="bi bi-person-check-fill"></i>',
                'route' => '/roles',
                'permission' => 'role & permission view',
                'permissions' => [],
                'submenus' => []
            ]
        ]
    ]
]
];