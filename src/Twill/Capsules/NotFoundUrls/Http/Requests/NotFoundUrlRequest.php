<?php

namespace BrunosCode\TwillSeoGeo\Twill\Capsules\NotFoundUrls\Http\Requests;

use A17\Twill\Http\Requests\Admin\Request;

class NotFoundUrlRequest extends Request
{
    public function rulesForCreate(): array
    {
        return [];
    }

    public function rulesForUpdate(): array
    {
        return [];
    }
}
