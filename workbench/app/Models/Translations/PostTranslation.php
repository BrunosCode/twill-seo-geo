<?php

namespace Workbench\App\Models\Translations;

use A17\Twill\Models\Model;
use Workbench\App\Models\Post;

class PostTranslation extends Model
{
    protected $baseModuleModel = Post::class;
}
