<?php

use A17\Twill\Facades\TwillRoutes;

TwillRoutes::singleton('homepage');
TwillRoutes::module('pages');
TwillRoutes::module('posts');
TwillRoutes::module('products');
TwillRoutes::module('events');
TwillRoutes::module('faqs');
