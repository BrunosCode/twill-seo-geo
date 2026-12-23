<?php

namespace BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Http\Requests;

use A17\Twill\Http\Requests\Admin\Request;
use BrunosCode\TwillSeoGeo\Core\Redirects\RedirectRule;
use BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Models\Redirect;
use BrunosCode\TwillSeoGeo\Twill\Capsules\Redirects\Repositories\RedirectRepository;
use Closure;
use Illuminate\Validation\Rule;

class RedirectRequest extends Request
{
    public function rulesForCreate(): array
    {
        return $this->redirectRules();
    }

    public function rulesForUpdate(): array
    {
        return $this->redirectRules();
    }

    /** @return array<string, mixed> */
    private function redirectRules(): array
    {
        $source = (string) $this->input('source');
        $notTheSource = function (string $attribute, mixed $value, Closure $fail) use ($source) {
            if (! RedirectRule::isAbsolute((string) $value) && RedirectRule::path((string) $value) === RedirectRule::path($source)) {
                $fail('The destination is the source: the browser would loop.');
            }
        };

        return [
            'source' => ['required', 'string', 'max:255', function (string $attribute, mixed $value, Closure $fail) {
                if (RedirectRule::isAbsolute((string) $value) && parse_url((string) $value, PHP_URL_HOST) !== parse_url((string) config('app.url'), PHP_URL_HOST)) {
                    $fail('The source is a path of this site.');
                }
            }],
            RedirectRepository::DESTINATION_TYPE => ['nullable', Rule::in(['record', 'path'])],
            'browsers.'.Redirect::TARGET_FIELD => ['exclude_unless:'.RedirectRepository::DESTINATION_TYPE.',record', 'required', 'array', 'min:1'],
            'destination' => ['exclude_if:'.RedirectRepository::DESTINATION_TYPE.',record', 'required', 'string', 'max:2048', $notTheSource],
            RedirectRepository::FALLBACK => ['exclude_unless:'.RedirectRepository::DESTINATION_TYPE.',record', 'nullable', 'string', 'max:2048', $notTheSource],
            'status' => ['nullable', Rule::in(array_keys(Redirect::STATUSES))],
        ];
    }
}
