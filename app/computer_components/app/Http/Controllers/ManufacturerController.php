<?php

namespace App\Http\Controllers;

use App\Models\Manufacturer;
use Inertia\Inertia;
use Inertia\Response;

/** Manufacturers come from the parser and are matched by name, so they are only shown here, not edited. */
class ManufacturerController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Manufacturers/Index', [
            'manufacturers' => Manufacturer::withCount('motherboards')->orderBy('name')->get(['id', 'name']),
            'hidden' => config('builder.hidden_manufacturers'),
        ]);
    }
}
