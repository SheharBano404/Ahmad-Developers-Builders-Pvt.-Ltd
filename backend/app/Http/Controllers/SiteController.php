<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class SiteController extends Controller
{
    public function __invoke(): Response
    {
        $document = config('site.document');
        if (is_file($document)) {
            return response(file_get_contents($document), headers: ['Content-Type' => 'text/html; charset=UTF-8', 'Cache-Control' => 'no-cache', 'X-ADB-Website' => '1']);
        }

        if (app()->environment('local', 'testing') && request()->is('/')) {
            return response()->view('welcome');
        }

        abort(503, 'The website build is unavailable.');
    }
}
