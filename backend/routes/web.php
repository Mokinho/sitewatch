<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json([
    'app' => 'SiteWatch API',
    'docs' => 'https://github.com/Mokinho/sitewatch',
    'health' => url('/up'),
]));
