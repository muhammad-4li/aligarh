<?php

namespace App\Http\Controllers\Spa;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

/** Serves the single-page app shell for every /app/* URL; Vue Router takes over from there. */
class SpaController extends Controller
{
    public function __invoke(): View
    {
        return view('spa');
    }
}
