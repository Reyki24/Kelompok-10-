<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

abstract class Controller
{
    protected function asyncShell(Request $request, string $title, string $header, string $variant): ?View
    {
        if ($request->header('X-Async-Component') === 'true' || $request->boolean('server_render')) {
            return null;
        }

        return view('async.shell', compact('title', 'header', 'variant'));
    }
}
