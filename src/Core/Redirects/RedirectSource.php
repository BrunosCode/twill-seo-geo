<?php

namespace BrunosCode\TwillSeoGeo\Core\Redirects;

/** Where the redirects come from. */
interface RedirectSource
{
    /**
     * The active redirects. With two rules for the same source the first wins.
     *
     * @return list<RedirectRule>
     */
    public function rules(): array;
}
