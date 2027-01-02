<?php

use A17\Twill\Models\AppSetting;
use A17\Twill\Models\Media;
use A17\Twill\Repositories\BlockRepository;
use BrunosCode\TwillSeoGeo\TwillSeoGeoServiceProvider;

it('keeps the images of the SEO settings when they are saved', function () {
    migrateSeoGeo();
    $setting = AppSetting::create(['name' => 'seo']);
    $block = $setting->blocks()->create(['editor_name' => 'metadata', 'type' => 'appSettings.seo.metadata', 'position' => 1, 'content' => ['site_title' => ['en' => 'Demo']]]);

    foreach (['default_social_image', 'organization_logo'] as $role) {
        $media = Media::create(['uuid' => $role.'.jpg', 'filename' => $role.'.jpg', 'width' => 1200, 'height' => 627]);
        $block->medias()->attach($media->id, ['role' => $role, 'crop' => 'default', 'ratio' => 'default', 'crop_w' => 1200, 'crop_h' => 627, 'crop_x' => 0, 'crop_y' => 0, 'metadatas' => '{}', 'locale' => 'en']);
    }

    // What the form sends back with no change.
    $repository = app(BlockRepository::class);
    $repository->update($block->id, ['content' => ['site_title' => ['en' => 'Demo']], 'browsers' => [], 'medias' => $repository->getFormFields($block->fresh())['medias']]);

    expect($block->fresh()->medias->pluck('pivot.role')->sort()->values()->all())->toBe(['default_social_image', 'organization_logo']);
});

it('keeps the crops the app gives to the images of the settings', function () {
    $own = ['default' => [['name' => 'square', 'ratio' => 1]]];
    config(['twill.settings.crops' => ['hero' => $own, 'organization_logo' => $own]]);

    (fn () => $this->setTwillDefaults())->call(app()->getProvider(TwillSeoGeoServiceProvider::class));

    expect(config('twill.settings.crops'))->toHaveKeys(['hero', 'organization_logo', 'default_social_image'])
        ->and(config('twill.settings.crops.organization_logo'))->toBe($own)
        ->and(config('twill.settings.crops.default_social_image'))->toBe(['default' => config('seo-geo.features.meta.og_image_crops.default')]);
});
