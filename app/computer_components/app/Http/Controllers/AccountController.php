<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** The account of a visitor who signed in with Google. */
class AccountController extends Controller
{
    /** Deletes the account with all its builds, and signs it out everywhere. */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user->password !== null, 403); // it is deleted in the profile, which asks for the password

        Auth::logout();
        $user->delete(); // the database deletes the builds
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))->table(config('session.table'))->where('user_id', $user->id)->delete();
        }
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route(config('services.google.client_id') ? 'sign-in' : 'home')->with('done', 'Your account and its builds are deleted.');
    }
}
