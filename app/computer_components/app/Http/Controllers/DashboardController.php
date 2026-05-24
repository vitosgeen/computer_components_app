<?php

namespace App\Http\Controllers;

use App\Models\Manufacturer;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

/**
 * Class DashboardController for admin dashboard
 */
class DashboardController extends Controller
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
        // user
        $user = Auth::user()->only(['id', 'name', 'email']);

        return Inertia::render('Dashboard', [
            'user' => $user,
            'manufacturers' => $manufacturers,
        ]);
    }
}
