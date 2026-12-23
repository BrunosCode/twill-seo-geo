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
use Workbench\App\Models\Concerns\HasPublicPage;
use Workbench\App\Models\Translations\ProductTranslation;

/** Demo of a node of the model's own: a Product with its offer. */
class Product extends Model implements Linkable, ProvidesMarkdown, ProvidesSeoData, ProvidesStructuredData
{
    use HasMedias, HasPublicPage, HasSeoMetadata, HasTranslation;

    public const AVAILABILITY = ['InStock' => 'In stock', 'OutOfStock' => 'Out of stock', 'PreOrder' => 'Pre-order'];

    protected $fillable = ['published', 'title', 'description', 'sku', 'brand', 'price', 'currency', 'availability'];

    public $translatedAttributes = ['title', 'description', 'active'];

    public $translationModel = ProductTranslation::class;

    public $mediasParams = [];

    public $metadataDefaultOgType = 'product';

    public $metadataFallbacks = ['description' => 'description'];

    /** The facts an assistant answers with: brand, code, price, availability. */
    public function toMarkdown(): string
    {
        return implode("\n", array_filter([
            $this->brand ? "- Brand: {$this->brand}" : null,
            $this->sku ? "- SKU: {$this->sku}" : null,
            $this->price !== null ? '- Price: '.number_format((float) $this->price, 2, '.', '').' '.($this->currency ?: 'EUR') : null,
            '- Availability: '.(self::AVAILABILITY[$this->availability ?: 'InStock'] ?? $this->availability),
        ]));
    }

    public function structuredData(): array
    {
        $url = $this->publicUrl();

        return [array_filter([
            '@type' => 'Product',
            '@id' => $url !== null ? $url.'#product' : null,
            'mainEntityOfPage' => $url !== null ? ['@id' => $url.'#webpage'] : null,
            'name' => $this->title,
            'description' => $this->description,
            'image' => $this->seoData()->ogImage,
            'sku' => $this->sku,
            'brand' => $this->brand ? ['@type' => 'Brand', 'name' => $this->brand] : null,
            'offers' => $this->price !== null ? [
                '@type' => 'Offer',
                'url' => $url,
                'price' => number_format((float) $this->price, 2, '.', ''),
                'priceCurrency' => $this->currency ?: 'EUR',
                'availability' => 'https://schema.org/'.($this->availability ?: 'InStock'),
            ] : null,
        ])];
    }
}
