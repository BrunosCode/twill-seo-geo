<?php

namespace BrunosCode\TwillSeoGeo\Core\Redirects;

/**
 * What goes wrong in a set of redirects: two rules for one source, a rule
 * leading to the source of another (a chain, two hops for the browser),
 * rules leading back to themselves (a loop).
 */
class RedirectProblems
{
    /** @param  list<RedirectRule>  $rules */
    public function __construct(private readonly array $rules) {}

    /** @return list<string> The sources with more than one rule. */
    public function duplicates(): array
    {
        $counts = array_count_values(array_map(fn (RedirectRule $rule) => $rule->key(), $this->rules));

        return array_keys(array_filter($counts, fn (int $count) => $count > 1));
    }

    /** @return list<string> "a → b → c" for each rule whose destination redirects again, loops excluded. */
    public function chains(): array
    {
        $chains = [];

        foreach ($this->bySource() as $key => $rule) {
            $path = $this->follow($key);

            if ($path !== null && count($path) > 2) {
                $chains[] = $this->label($path);
            }
        }

        return $chains;
    }

    /** @return list<string> "a → b → a" for each rule that leads back to a source already passed. */
    public function loops(): array
    {
        $loops = [];

        foreach (array_keys($this->bySource()) as $key) {
            if ($this->follow($key) === null) {
                $loops[] = $this->label($this->walk($key));
            }
        }

        return $loops;
    }

    /** @return list<string>|null The keys from $key to the final destination; null on a loop. */
    private function follow(string $key): ?array
    {
        $path = $this->walk($key);

        return count($path) !== count(array_unique($path)) ? null : $path;
    }

    /** @return list<string> */
    private function walk(string $key): array
    {
        $rules = $this->bySource();
        $path = [$key];

        while (isset($rules[$key]) && ($next = $rules[$key]->destinationKey()) !== null) {
            $path[] = $next;

            if (count($path) !== count(array_unique($path))) {
                break;
            }

            $key = $next;
        }

        return $path;
    }

    /** @return array<string, RedirectRule> The rule that wins for each source. */
    private function bySource(): array
    {
        $rules = [];

        foreach ($this->rules as $rule) {
            $rules[$rule->key()] ??= $rule;
        }

        return $rules;
    }

    /** @param  list<string>  $path */
    private function label(array $path): string
    {
        return implode(' → ', array_map(fn (string $key) => '/'.$key, $path));
    }
}
