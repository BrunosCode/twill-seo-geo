<?php

arch('it will not use debugging functions')
    ->expect(['dd', 'dump', 'ray'])
    ->each->not->toBeUsed();

// Core must stay free of Twill, so it can become a Laravel package of its own.
arch('core does not depend on Twill')
    ->expect('BrunosCode\TwillSeoGeo\Core')
    ->not->toUse(['A17\Twill', 'BrunosCode\TwillSeoGeo\Meta', 'BrunosCode\TwillSeoGeo\Sitemap', 'BrunosCode\TwillSeoGeo\Twill', 'BrunosCode\TwillSeoGeo\Http', 'BrunosCode\TwillSeoGeo\TwillSeoGeoServiceProvider']);
