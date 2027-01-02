<?php

namespace BrunosCode\TwillSeoGeo\Meta;

use A17\Twill\Exceptions\Settings\SettingsDirectoryMissingException;
use A17\Twill\Exceptions\Settings\SettingsGroupDoesNotExistException;
use A17\Twill\Exceptions\Settings\SettingsSectionDoesNotExistException;
use A17\Twill\Facades\TwillAppSettings;
use A17\Twill\Models\Block;
use BrunosCode\LaravelSeoGeo\Head\ConfigSiteDefaults;
use BrunosCode\LaravelSeoGeo\Head\Verification;
use Illuminate\Support\ItemNotFoundException;

/**
 * The site defaults from the Twill settings section of twill-metadata
 * (seo.metadata: site_title, default_social_image, site_twitter) and the
 * fields of the package (default_description, organization_*...), falling back to the config
 * (seo-geo.features.head, seo-geo.features.structured_data.organization)
 * when the section or a value is missing.
 */
class TwillSettingsSiteDefaults extends ConfigSiteDefaults
{
    protected Block|false|null $settings = null;

    public function siteName(): ?string
    {
        return $this->text($this->settings()?->translatedInput('site_title')) ?? parent::siteName();
    }

    public function defaultDescription(): ?string
    {
        return $this->text($this->settings()?->translatedInput('default_description')) ?? parent::defaultDescription();
    }

    public function defaultImage(): ?string
    {
        return $this->text($this->settings()?->socialImage('default_social_image', 'default', [], true)) ?? parent::defaultImage();
    }

    public function twitterSite(): ?string
    {
        return $this->text($this->settings()?->translatedInput('site_twitter')) ?? parent::twitterSite();
    }

    public function organization(): array
    {
        $settings = $this->settings();
        $config = parent::organization();

        if ($settings === null) {
            return $config;
        }

        $input = fn (string $name) => $this->text($settings->input("organization_{$name}"));
        $lines = fn (string $name) => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $input($name)) ?: [])));
        $address = array_filter([
            'street' => $input('street'),
            'postal_code' => $input('postal_code'),
            'city' => $input('city'),
            'region' => $input('region'),
            'country' => $input('country'),
        ]);

        return array_merge($config, array_filter([
            'type' => $input('type'),
            'name' => $input('name'),
            'legal_name' => $input('legal_name'),
            'logo' => $this->text($settings->image('organization_logo', 'default', [], true)),
            'same_as' => $lines('same_as'),
            'email' => $input('email'),
            'telephone' => $input('telephone'),
            'vat_id' => $input('vat_id'),
            // The address is one value: filled fields replace the config's.
            'address' => $address,
            'opening_hours' => $lines('opening_hours'),
        ]));
    }

    public function llms(): array
    {
        $settings = $this->settings();
        $config = parent::llms();

        return [
            'summary' => $this->text($settings?->input('llms_summary')) ?? $config['summary'],
            'details' => $this->text($settings?->input('llms_details')) ?? $config['details'],
        ];
    }

    public function verifications(): array
    {
        $settings = $this->settings();
        $codes = parent::verifications();

        foreach (array_keys(Verification::SERVICES) as $service) {
            $codes[$service] = Verification::code($settings?->input("verification_{$service}")) ?? ($codes[$service] ?? null);
        }

        return $codes;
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
