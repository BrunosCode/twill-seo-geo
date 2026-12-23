<?php

namespace BrunosCode\TwillSeoGeo\Core\Llms;

use Illuminate\Http\Response;

/** /llms.txt */
class LlmsController
{
    public function __invoke(LlmsSource $source): Response
    {
        return response($source->llmsTxt(), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
