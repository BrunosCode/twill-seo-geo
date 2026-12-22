<?php

use Illuminate\Support\Facades\Route;
use Workbench\App\Http\Controllers\PageController;

Route::get('/', function () {
    return redirect(route('admin.login'));
});

Route::get('/{locale}/{module}/{id}/{slug?}', [PageController::class, 'show'])
    ->whereIn('locale', ['en', 'it'])
    ->whereIn('module', array_keys(PageController::MODULES))
    ->whereNumber('id');
