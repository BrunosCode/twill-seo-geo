<?php

namespace BrunosCode\TwillSeoGeo\Core\Images;

/**
 * A model that lists the images of its page itself, instead of the package
 * reading its Twill medias: for the image sitemap and the alt text advice.
 */
interface ProvidesSeoImages
{
    /**
     * The images of the page in the current locale.
     *
     * @return list<SeoImage>
     */
    public function seoImages(): array;
}
