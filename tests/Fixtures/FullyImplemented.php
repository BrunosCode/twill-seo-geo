<?php

namespace BrunosCode\TwillSeoGeo\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

class FullyImplemented extends Model implements HasFakeSeo
{
    use FakeSeoTrait;
}
