<?php

namespace BrunosCode\TwillSeoGeo\Core\Status;

/**
 * How much of a feature a model implements, from the feature's model checks.
 */
enum Coverage: string
{
    case Implemented = 'implemented';
    case Partial = 'partial';
    case Missing = 'missing';

    /**
     * @param  list<Check>  $checks
     */
    public static function of(array $checks): self
    {
        $passed = count(array_filter($checks, fn (Check $check) => $check->passed));

        return match (true) {
            $checks === [] || $passed === 0 => self::Missing,
            $passed === count($checks) => self::Implemented,
            default => self::Partial,
        };
    }
}
