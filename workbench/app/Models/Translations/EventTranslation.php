<?php

namespace Workbench\App\Models\Translations;

use A17\Twill\Models\Model;
use Workbench\App\Models\Event;

class EventTranslation extends Model
{
    protected $baseModuleModel = Event::class;
}
