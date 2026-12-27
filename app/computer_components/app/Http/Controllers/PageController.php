<?php

namespace App\Http\Controllers;

use App\Services\Builder\ChipFacts;
use App\Services\Builder\PartSections;
use Illuminate\View\View;

class PageController extends Controller
{
    public function guides(): View
    {
        return view(theme_path('frontend', 'pages.guides'));
    }

    public function privacy(): View
    {
        return view(theme_path('frontend', 'pages.privacy'));
    }

    public function support(): View
    {
        return view(theme_path('frontend', 'pages.support'));
    }

    /** The power supply and the length of the cards with each chip. */
    public function gpuChart(PartSections $sections): View
    {
        $chips = ChipFacts::chart($sections);

        return view(theme_path('frontend', 'pages.gpu-chart'), ['chips' => $chips, 'cards' => $chips->flatten(1)->sum(fn (array $row) => $row[1]->count())]);
    }
}
