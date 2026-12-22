<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PageController extends Controller
{
    public function guides(): View
    {
        return view(theme_path('frontend', 'pages.guides'));
    }

    public function support(): View
    {
        return view(theme_path('frontend', 'pages.support'));
    }
}
