<?php

namespace Workbench\App\Models;

use A17\Twill\Models\Behaviors\HasMedias;
use A17\Twill\Models\Behaviors\HasTranslation;
use A17\Twill\Models\Model;
use BrunosCode\TwillSeoGeo\Core\Head\ProvidesSeoData;
use BrunosCode\TwillSeoGeo\Core\Llms\ProvidesMarkdown;
use BrunosCode\TwillSeoGeo\Core\Sitemap\Linkable;
use BrunosCode\TwillSeoGeo\Core\StructuredData\ProvidesStructuredData;
use BrunosCode\TwillSeoGeo\Meta\Models\Behaviours\HasSeoMetadata;
use DateTimeInterface;
use Workbench\App\Models\Concerns\HasPublicPage;
use Workbench\App\Models\Translations\EventTranslation;

/** Demo of a node of the model's own: an Event in a place, online, or both. */
class Event extends Model implements Linkable, ProvidesMarkdown, ProvidesSeoData, ProvidesStructuredData
{
    use HasMedias, HasPublicPage, HasSeoMetadata, HasTranslation;

    protected $fillable = ['published', 'title', 'description', 'starts_at', 'ends_at', 'venue', 'street', 'city', 'country', 'online_url'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime'];

    public $translatedAttributes = ['title', 'description', 'active'];

    public $translationModel = EventTranslation::class;

    public $mediasParams = [];

    public $metadataFallbacks = ['description' => 'description'];

    /** When and where. */
    public function toMarkdown(): string
    {
        $place = implode(', ', array_filter([$this->venue, $this->street, $this->city, $this->country]));

        return implode("\n", array_filter([
            $this->starts_at ? '- Starts: '.$this->starts_at->format('Y-m-d H:i') : null,
            $this->ends_at ? '- Ends: '.$this->ends_at->format('Y-m-d H:i') : null,
            $place !== '' ? "- Where: {$place}" : null,
            $this->online_url ? "- Online: <{$this->online_url}>" : null,
        ]));
    }

    public function structuredData(): array
    {
        $url = $this->publicUrl();
        $home = rtrim((string) config('app.url'), '/').'/';
        $place = $this->venue ? array_filter([
            '@type' => 'Place',
            'name' => $this->venue,
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'streetAddress' => $this->street,
                'addressLocality' => $this->city,
                'addressCountry' => $this->country,
            ]),
        ]) : null;
        $online = $this->online_url ? ['@type' => 'VirtualLocation', 'url' => $this->online_url] : null;
        $mode = match (true) {
            $place !== null && $online !== null => 'MixedEventAttendanceMode',
            $online !== null => 'OnlineEventAttendanceMode',
            default => 'OfflineEventAttendanceMode',
        };

        return [array_filter([
            '@type' => 'Event',
            '@id' => $url !== null ? $url.'#event' : null,
            'mainEntityOfPage' => $url !== null ? ['@id' => $url.'#webpage'] : null,
            'name' => $this->title,
            'description' => $this->description,
            'image' => $this->seoData()->ogImage,
            'startDate' => $this->starts_at?->format(DateTimeInterface::ATOM),
            'endDate' => $this->ends_at?->format(DateTimeInterface::ATOM),
            'eventStatus' => 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => 'https://schema.org/'.$mode,
            'location' => array_values(array_filter([$place, $online])) ?: null,
            'organizer' => ['@id' => $home.'#organization'],
        ])];
    }
}
