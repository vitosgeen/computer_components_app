<?php

namespace App\Http\Controllers;

use App\Models\Manufacturer;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct() {}

    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        // manufacturers
        $manufacturers = Manufacturer::all();
        view()->share('manufacturers', $manufacturers);

        return view(theme_path('frontend', 'pages.home'));
    }
}
