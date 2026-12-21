<?php

use BrunosCode\TwillSeoGeo\Core\Robots\RobotsFeature;

// config for BrunosCode/TwillSeoGeo

return [
    /*
    |--------------------------------------------------------------------------
    | Legacy Twill navigation
    |--------------------------------------------------------------------------
    | Set to true to auto-register the SEO entries via the legacy
    | twill-navigation config array. Leave false if your app uses the
    | TwillNavigation builder API and you register the entries yourself.
    */
    'legacy-twill-navigation' => true,

    /*
    |--------------------------------------------------------------------------
    | Features
    |--------------------------------------------------------------------------
    | Every feature can be switched off with `enabled`, or swapped for your own
    | class implementing BrunosCode\TwillSeoGeo\Core\Status\Feature. The other
    | keys of an entry are the feature's options. The SEO checklist in the
    | admin lists the features in this order.
    */
    'features' => [
        'robots' => [
            'enabled' => true,
            'class' => RobotsFeature::class,
            // Environments search engines may crawl: everywhere else
            // /robots.txt disallows everything.
            'indexable_environments' => ['production'],
            // The robots.txt served in those environments.
            'file' => resource_path('robots/production.txt'),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Models
    |--------------------------------------------------------------------------
    | The models the SEO checklist inspects, one per type of public page:
    | for each of them it shows which per-model features they implement.
    */
    'models' => [
        // App\Models\Page::class,
    ],
];
