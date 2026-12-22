<?php

namespace BrunosCode\TwillSeoGeo\Core\Redirects\Commands;

use BrunosCode\TwillSeoGeo\Core\Redirects\NginxRedirects;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class NginxRedirectsCommand extends Command
{
    protected $signature = 'seo-geo:redirects:nginx {--output= : The file to write; without it the rules are printed}';

    protected $description = 'Write the redirects as nginx rules, to include in the server block';

    public function handle(NginxRedirects $nginx): int
    {
        $rules = $nginx->render();
        $output = $this->option('output');

        if (! is_string($output) || $output === '') {
            $this->output->write($rules);
        } else {
            File::ensureDirectoryExists(dirname($output));
            File::put($output, $rules);
            $this->components->info("Redirects written to {$output}.");
        }

        foreach ($nginx->skipped as $source) {
            $this->components->warn("Skipped {$source}: characters nginx can't take, or a record without a URL; left to the middleware.");
        }

        return self::SUCCESS;
    }
}
