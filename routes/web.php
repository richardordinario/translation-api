<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'name' => 'Translation Management Service',
        'status' => 'ok',
    ]);
});

Route::view('/docs/api', 'api-docs');

Route::get('/docs/openapi.yaml', function () {
    return response(
        file_get_contents(public_path('docs/openapi.yaml')),
        200,
        ['Content-Type' => 'application/x-yaml; charset=UTF-8']
    );
});
