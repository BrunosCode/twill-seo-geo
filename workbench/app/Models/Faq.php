<?php

namespace Workbench\App\Models;

use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Model;
use BrunosCode\TwillSeoGeo\Core\Head\ProvidesSeoData;
use BrunosCode\TwillSeoGeo\Core\Llms\ProvidesMarkdown;
use BrunosCode\TwillSeoGeo\Core\Sitemap\Linkable;
use BrunosCode\TwillSeoGeo\Core\StructuredData\ProvidesStructuredData;
use BrunosCode\TwillSeoGeo\Core\StructuredData\Schema;
use BrunosCode\TwillSeoGeo\Meta\Models\Behaviours\HasSeoMetadata;
use Workbench\App\Models\Concerns\HasPublicPage;
use Workbench\App\Models\Translations\FaqTranslation;

/** Demo of Schema::faq(): the questions of a JSON repeater, in the current locale. */
class Faq extends Model implements Linkable, ProvidesMarkdown, ProvidesSeoData, ProvidesStructuredData
{
    use HasMedias, HasPublicPage, HasSeoMetadata, HasTranslation;

    protected $fillable = ['published', 'title', 'questions'];

    protected $casts = ['questions' => 'array'];

    /** Its section of llms.txt, instead of "Faqs". */
    public $llmsSection = 'FAQ';

    public $translatedAttributes = ['title', 'active'];

    public $translationModel = FaqTranslation::class;

    public $mediasParams = [];

    /** @return array<string, string> question => answer, in the current locale */
    public function questionsInLocale(): array
    {
        $locale = app()->getLocale();
        $translated = fn ($value) => is_array($value) ? (string) ($value[$locale] ?? '') : (string) $value;

        return collect($this->questions ?? [])
            ->mapWithKeys(fn (array $item) => [$translated($item['question'] ?? '') => $translated($item['answer'] ?? '')])
            ->filter(fn (string $answer, string $question) => $question !== '' && $answer !== '')
            ->all();
    }

    /** Each question as a heading, its answer under it. */
    public function toMarkdown(): string
    {
        return collect($this->questionsInLocale())
            ->map(fn (string $answer, string $question) => "## {$question}\n\n{$answer}")
            ->implode("\n\n");
    }

    public function structuredData(): array
    {
        $questions = $this->questionsInLocale();

        return $questions === [] ? [] : [Schema::faq($questions)];
    }
}
