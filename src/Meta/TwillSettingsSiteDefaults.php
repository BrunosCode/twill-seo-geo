<?php

namespace BrunosCode\TwillSeoGeo\Meta;

use A17\Twill\Exceptions\Settings\SettingsDirectoryMissingException;
use A17\Twill\Exceptions\Settings\SettingsGroupDoesNotExistException;
use A17\Twill\Exceptions\Settings\SettingsSectionDoesNotExistException;
use A17\Twill\Facades\TwillAppSettings;
use A17\Twill\Models\Block;
use BrunosCode\TwillSeoGeo\Core\Head\ConfigSiteDefaults;
use Illuminate\Support\ItemNotFoundException;

/**
 * The site defaults from the Twill settings section of twill-metadata
 * (seo.metadata: site_title, default_social_image, site_twitter), falling
 * back to seo-geo.features.head when the section or a value is missing.
 */
class TwillSettingsSiteDefaults extends ConfigSiteDefaults
{
    protected Block|false|null $settings = null;

    public function siteName(): ?string
    {
        return $this->text($this->settings()?->translatedInput('site_title')) ?? parent::siteName();
    }

    public function defaultImage(): ?string
    {
        return $this->text($this->settings()?->socialImage('default_social_image', 'default', [], true)) ?? parent::defaultImage();
    }

    public function twitterSite(): ?string
    {
        return $this->text($this->settings()?->translatedInput('site_twitter')) ?? parent::twitterSite();
    }

    /** The settings block, read once; null when the app has no such section. */
    protected function settings(): ?Block
    {
        if ($this->settings === null) {
            [$group, $section] = explode('.', config('seo-geo.features.head.settings_section', 'seo.metadata'));

            try {
                $this->settings = TwillAppSettings::getGroupDataForSectionAndName($group, $section);
            } catch (SettingsGroupDoesNotExistException|SettingsDirectoryMissingException|SettingsSectionDoesNotExistException|ItemNotFoundException) {
                $this->settings = false;
            }
        }

        return $this->settings ?: null;
    }
}
