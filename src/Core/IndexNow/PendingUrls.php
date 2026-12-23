<?php

namespace BrunosCode\TwillSeoGeo\Core\IndexNow;

/**
 * The URLs changed during a request or a command, submitted together when it
 * ends: a save that touches several locales makes one submission.
 */
class PendingUrls
{
    /** @var array<string, true> */
    private array $urls = [];

    public function __construct(private readonly IndexNow $indexNow) {}

    public function add(?string ...$urls): void
    {
        if (! $this->indexNow->submits()) {
            return;
        }

        foreach ($urls as $url) {
            if (is_string($url) && $url !== '') {
                $this->urls[$url] = true;
            }
        }
    }

    /** @return list<string> */
    public function all(): array
    {
        return array_keys($this->urls);
    }

    /**
     * Called when the request or the command ends, after the response: runs
     * the submission now, or queues it on `queue_connection` when set.
     */
    public function flush(): void
    {
        if ($this->urls === []) {
            return;
        }

        $job = new SubmitUrls(array_keys($this->urls));
        $this->urls = [];
        $connection = config('seo-geo.features.indexnow.queue_connection');

        if ($connection === null) {
            dispatch_sync($job);

            return;
        }

        dispatch($job->onConnection($connection)->onQueue(config('seo-geo.features.indexnow.queue')));
    }
}
