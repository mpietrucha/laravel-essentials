<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

if (! config('essentials.favicon.route.enabled')) {
    return;
}

$faviconRoute = Route::get(
    config()->string('essentials.favicon.route.path'),
    config()->string('essentials.favicon.route.controller'),
);

$faviconRoute->where('domain', '[^/]+');

config()->string('essentials.favicon.route.name') |> $faviconRoute->name(...);

config()->array('essentials.favicon.route.middleware') |> $faviconRoute->middleware(...);
