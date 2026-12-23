<?php

use A17\Twill\Models\Block;
use BrunosCode\TwillSeoGeo\Core\Head\Verification;
use BrunosCode\TwillSeoGeo\Core\Status\FeatureRegistry;
use BrunosCode\TwillSeoGeo\Meta\TwillSettingsSiteDefaults;
use Illuminate\Support\Facades\Blade;

it('reads the code from the code or from the whole tag', function () {
    expect(Verification::code('abc123'))->toBe('abc123')
        ->and(Verification::code('<meta name="google-site-verification" content="xyz-789" />'))->toBe('xyz-789')
        ->and(Verification::code("<meta name='msvalidate.01' content='B1C2'>"))->toBe('B1C2')
        ->and(Verification::code('<script>'))->toBeNull()
        ->and(Verification::code('  '))->toBeNull()
        ->and(Verification::code(null))->toBeNull();
});

it('prints the verification tags in the head', function () {
    config(['seo-geo.features.head.verification' => ['google' => 'g-code', 'bing' => '<meta name="msvalidate.01" content="b-code" />', 'unknown' => 'x']]);
    $this->get('/en/hello');

    expect(Blade::render('<x-seo-geo::head />'))
        ->toContain('<meta name="google-site-verification" content="g-code">')
        ->toContain('<meta name="msvalidate.01" content="b-code">')
        ->not->toContain('content="x"');
});

it('takes the codes from the SEO settings over the config', function () {
    config(['seo-geo.features.head.verification' => ['google' => 'from-config', 'bing' => 'bing-config']]);
    $block = Mockery::mock(Block::class)->makePartial();
    $block->content = ['verification_google' => '<meta name="google-site-verification" content="from-settings">', 'verification_bing' => ''];
    $defaults = new class($block) extends TwillSettingsSiteDefaults
    {
        public function __construct(private Block $block) {}

        protected function settings(): ?Block
        {
            return $this->block;
        }
    };

    expect($defaults->verifications())->toMatchArray(['google' => 'from-settings', 'bing' => 'bing-config', 'yandex' => null]);
});

it('checks the verification and links the webmaster tools', function () {
    config(['app.url' => 'https://www.example.test']);
    app()->forgetInstance(FeatureRegistry::class);
    $feature = app(FeatureRegistry::class)->get('head');

    expect(collect($feature->checks())->pluck('passed', 'label')->all())->toHaveKey('The site is verified for no webmaster tool', false)
        ->and($feature->links())->toBe([
            'Google Search Console' => 'https://search.google.com/search-console?resource_id=https%3A%2F%2Fwww.example.test%2F',
            'Bing Webmaster Tools' => 'https://www.bing.com/webmasters?siteUrl=https%3A%2F%2Fwww.example.test%2F',
        ]);

    config(['seo-geo.features.head.verification.google' => 'g-code']);
    app()->forgetScopedInstances();

    expect(collect(app(FeatureRegistry::class)->get('head')->checks())->pluck('passed', 'label')->all())->toHaveKey('The site is verified for Google Search Console', true);
});
