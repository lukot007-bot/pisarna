<?php

namespace App\Http\Controllers;

class HelpController extends Controller
{
    public function __invoke()
    {
        return view('help', ['version' => trim((string) @file_get_contents(base_path('VERSION')))]);
    }
}
