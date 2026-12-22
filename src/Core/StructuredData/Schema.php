<?php

namespace BrunosCode\TwillSeoGeo\Core\StructuredData;

/** Nodes the projects often add, for ProvidesStructuredData or SeoContext::addStructuredData(). */
final class Schema
{
    /**
     * A FAQPage from questions and answers (answers may hold simple HTML).
     *
     * @param  array<string, string>  $questions  question => answer
     * @return array<string, mixed>
     */
    public static function faq(array $questions): array
    {
        return [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (string $question, string $answer) => [
                '@type' => 'Question',
                'name' => $question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $answer],
            ], array_keys($questions), array_values($questions)),
        ];
    }
}
