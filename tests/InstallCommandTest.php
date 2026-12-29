<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\ServiceProvider;

beforeEach(function () {
    $this->target = sys_get_temp_dir().'/twill-seo-geo-install-'.uniqid();
    $this->publishGroups = ServiceProvider::$publishGroups;

    // Publish into a temporary folder: the skeleton is shared with the workbench.
    foreach (['twill-seo-geo-config', 'seo-geo-settings'] as $tag) {
        ServiceProvider::$publishGroups[$tag] = array_map(
            fn (string $path) => $this->target.'/'.basename($path),
            ServiceProvider::$publishGroups[$tag],
        );
    }
});

afterEach(function () {
    ServiceProvider::$publishGroups = $this->publishGroups;
    File::deleteDirectory($this->target);
});

it('publishes the config and the view of the SEO settings', function () {
    $this->artisan('twill-seo-geo:install')->assertSuccessful();

    expect($this->target.'/seo-geo.php')->toBeFile()
        ->and($this->target.'/metadata.blade.php')->toBeFile();
});

it('keeps a settings view the app already has', function () {
    File::ensureDirectoryExists($this->target);
    File::put($this->target.'/metadata.blade.php', 'edited');

    $this->artisan('twill-seo-geo:install')->assertSuccessful();

    expect(File::get($this->target.'/metadata.blade.php'))->toBe('edited');
});
