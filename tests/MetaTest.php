<?php

use A17\Twill\Services\Forms\Fields\Select;
use BrunosCode\TwillSeoGeo\Meta\Forms\SeoFieldset;
use BrunosCode\TwillSeoGeo\Meta\Models\Metadata;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\Article;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\ChildTranslatedArticle;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\TypedArticle;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Models\UntranslatedArticle;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Repositories\ArticleRepository;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Repositories\ChildTranslatedArticleRepository;
use BrunosCode\TwillSeoGeo\Tests\Fixtures\Meta\Repositories\UntranslatedArticleRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    migrateSeoGeo();
    createArticlesTables();
    $this->repository = app(ArticleRepository::class);
    $this->article = $this->repository->create([
        'published' => true,
        'title' => ['en' => 'Hello', 'it' => 'Ciao'],
    ]);
});

it('creates the tables with the schema of twill-metadata, plus the page type', function () {
    expect(Schema::getColumnListing('seo_metadata'))->toEqualCanonicalizing([
        'id', 'og_type', 'og_image', 'card_type', 'noindex', 'nofollow',
        'meta_describable_id', 'meta_describable_type', 'created_at', 'updated_at', 'deleted_at',
        'schema_type',
    ])->and(Schema::getColumnListing('seo_metadata_translations'))->toEqualCanonicalizing([
        'id', 'metadata_id', 'deleted_at', 'created_at', 'updated_at', 'locale', 'active',
        'title', 'description', 'og_title', 'og_description', 'canonical_url',
    ]);
});

it('takes over the tables of twill-metadata with their rows', function () {
    $migration = require __DIR__.'/../database/migrations/2026_12_21_000001_create_seo_metadata_tables.php';
    $migration->down(); // the tables as twill-metadata leaves them, but for schema_type

    expect(Schema::hasTable('seo_metadata'))->toBeFalse()
        ->and(Schema::hasTable('metadata'))->toBeTrue();

    $id = DB::table('metadata')->insertGetId(['meta_describable_id' => 1, 'meta_describable_type' => 'App\Models\Page']);
    DB::table('metadata_translations')->insert(['metadata_id' => $id, 'locale' => 'en', 'active' => true, 'title' => 'Old title']);

    $migration->up();

    expect(Schema::hasTable('metadata'))->toBeFalse()
        ->and(Schema::hasTable('metadata_translations'))->toBeFalse()
        ->and(DB::table('seo_metadata')->count())->toBe(1)
        ->and(DB::table('seo_metadata_translations')->value('title'))->toBe('Old title')
        ->and(Schema::hasColumn('seo_metadata', 'schema_type'))->toBeTrue();
});

it('saves the translated SEO fields as Twill translations', function () {
    $this->repository->update($this->article->id, seoForm([
        'metadata[title]' => ['en' => 'SEO title', 'it' => 'Titolo SEO'],
        'metadata[description]' => ['en' => 'About', 'it' => 'Descrizione'],
        'metadata[noindex]' => true,
        'metadata[card_type]' => 'summary',
    ]));

    $metadata = $this->article->fresh()->metadata;

    expect($metadata->noindex)->toBeTrue()
        ->and($metadata->nofollow)->toBeFalse()
        ->and($metadata->card_type)->toBe('summary')
        ->and($metadata->translate('en')->title)->toBe('SEO title')
        ->and($metadata->translate('it')->title)->toBe('Titolo SEO')
        ->and($metadata->translate('it')->description)->toBe('Descrizione');
});

it('activates the metadata translations in the languages the model is published in', function () {
    $this->repository->update($this->article->id, seoForm([
        'metadata[title]' => ['en' => 'SEO title', 'it' => 'Titolo SEO'],
    ]));

    $translations = $this->article->fresh()->metadata->translations->keyBy('locale');

    expect((bool) $translations['en']->active)->toBeTrue()
        ->and((bool) $translations['it']->active)->toBeFalse();
});

it('updates the same metadata row on every save', function () {
    $this->repository->update($this->article->id, seoForm(['metadata[title]' => ['en' => 'One']]));
    $this->repository->update($this->article->id, seoForm(['metadata[title]' => ['en' => 'Two']]));

    expect(Metadata::count())->toBe(1)
        ->and($this->article->fresh()->metadata->translate('en')->title)->toBe('Two');
});

it('does not create metadata when the form has no SEO fields', function () {
    $this->repository->update($this->article->id, seoForm([]));

    expect(Metadata::count())->toBe(0);
});

it('loads the SEO fields into the form the way twill-metadata does', function () {
    $this->repository->update($this->article->id, seoForm([
        'metadata[title]' => ['en' => 'SEO title', 'it' => 'Titolo SEO'],
        'metadata[nofollow]' => true,
    ]));

    $fields = $this->repository->getFormFields($this->article->fresh());

    expect($fields['metadata']['nofollow'])->toBeTrue()
        ->and($fields['metadata']['noindex'])->toBeFalse()
        ->and($fields['translations']['metadata[title]'])->toBe(['en' => 'SEO title', 'it' => 'Titolo SEO'])
        ->and($fields['translations']['title'])->toBe(['en' => 'Hello', 'it' => 'Ciao']);
});

it('loads an empty SEO form without creating metadata', function () {
    $fields = $this->repository->getFormFields($this->article);

    expect($fields['metadata'])->toBe([])
        ->and(Metadata::count())->toBe(0);
});

it('reads the rows twill-metadata wrote', function () {
    $id = DB::table('seo_metadata')->insertGetId([
        'card_type' => 'summary_large_image',
        'noindex' => true,
        'meta_describable_id' => $this->article->id,
        'meta_describable_type' => Article::class,
    ]);
    DB::table('seo_metadata_translations')->insert([
        ['metadata_id' => $id, 'locale' => 'en', 'active' => true, 'title' => 'Old title'],
        ['metadata_id' => $id, 'locale' => 'it', 'active' => true, 'title' => 'Vecchio titolo'],
    ]);

    $metadata = $this->article->fresh()->metadata;

    expect($metadata->noindex)->toBeTrue()
        ->and($metadata->card_type)->toBe('summary_large_image')
        ->and($metadata->translate('it')->title)->toBe('Vecchio titolo');
});

it('fills empty og_type and card_type from the model defaults', function () {
    $article = (new class extends Article
    {
        public string $metadataDefaultOgType = 'article';
    })->newQuery()->find($this->article->id);

    $fields = $this->repository->getFormFields($article);

    expect($fields['metadata'])->toBe(['og_type' => 'article']);
});

it('adds the og_image media role and keeps the model roles', function () {
    expect($this->article->mediasParams)->toHaveKeys(['cover', 'og_image'])
        ->and($this->article->mediasParams['og_image']['default'][0]['minValues'])->toBe(['width' => 1200, 'height' => 627]);
});

it('keeps the og_image crops a model defines', function () {
    $article = new class extends Article
    {
        public $mediasParams = ['og_image' => ['square' => [['name' => 'square', 'ratio' => 1]]]];
    };

    expect(array_keys($article->mediasParams['og_image']))->toBe(['square']);
});

// ArticleRepository lists HandleSeoMetadata before HandleTranslations, as Pint sorts them.
it('keeps the translated SEO fields whatever order the repository lists HandleTranslations in', function () {
    $this->repository->update($this->article->id, seoForm(['metadata[title]' => ['en' => 'SEO title']]));

    $fields = $this->repository->getFormFields($this->article->fresh());

    expect($fields['translations']['metadata[title]']['en'])->toBe('SEO title')
        ->and($fields['translations']['title']['en'])->toBe('Hello');
});

it('saves the SEO fields of a model without translations', function () {
    $repository = app(UntranslatedArticleRepository::class);
    $article = $repository->create([
        'published' => true,
        'metadata[title]' => ['en' => 'SEO title'],
        'metadata[noindex]' => true,
    ]);

    $fields = $repository->getFormFields(UntranslatedArticle::find($article->id));

    expect($fields['translations']['metadata[title]']['en'])->toBe('SEO title')
        ->and($fields['metadata']['noindex'])->toBeTrue();
});

// The checklist flags this setup.
it('loses the translated SEO fields when HandleTranslations comes from a child class', function () {
    $repository = app(ChildTranslatedArticleRepository::class);
    $article = $repository->create(seoForm(['metadata[title]' => ['en' => 'SEO title']]));

    $fields = $repository->getFormFields(ChildTranslatedArticle::find($article->id));

    expect($fields['translations'])->not->toHaveKey('metadata[title]');
});

// Seeders unguard the models, and so does $guarded = [].
it('does not write the SEO fields as columns of an unguarded model', function () {
    $article = Model::unguarded(
        fn () => $this->repository->create(seoForm(['metadata[title]' => ['en' => 'SEO title']])),
    );

    expect($article->metadata->translate('en')->title)->toBe('SEO title');

    Model::unguarded(
        fn () => $this->repository->update($article->id, seoForm(['metadata[title]' => ['en' => 'New title']])),
    );

    expect($article->fresh()->metadata->translate('en')->title)->toBe('New title');
});

it('shows the page type select only for a model with choices', function () {
    $select = fn (?object $model) => collect(SeoFieldset::make($model)->fields)
        ->first(fn ($field) => $field instanceof Select && str_contains($field->render()->render(), 'metadata[schema_type]'));

    expect($select(new TypedArticle))->not->toBeNull()
        ->and($select(new Article))->toBeNull()
        ->and($select(null))->toBeNull();
});
