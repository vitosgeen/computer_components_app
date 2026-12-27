<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

/** Visitors sign in with Google. Those with a password stay apart and use the page "login". Only the command
 * app:make-admin makes an admin of an account, of either kind. */
class GoogleController extends Controller
{
    /** The page with the button. "to" is where to go back: only to a build that is being saved. */
    public function page(Request $request): View|RedirectResponse
    {
        abort_unless((bool) config('services.google.client_id'), 404);
        if (Auth::check()) {
            return redirect()->route('builds.mine');
        }
        $to = $request->query('to');
        if (is_string($to) && preg_match('~^/builds/new\?[a-z0-9=&]+$~D', $to)) {
            $request->session()->put('url.intended', url($to));
        }

        return view(theme_path('frontend', 'pages.sign-in'));
    }

    public function redirect(): SymfonyRedirect
    {
        abort_unless((bool) config('services.google.client_id'), 404);

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless((bool) config('services.google.client_id'), 404);
        if ($request->has('error')) { // "Cancel" was pressed at Google
            return $this->failed('You did not sign in.');
        }
        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            // the address of this page was opened by itself or too late: not a fault of the site
            if (! $e instanceof InvalidStateException) {
                report($e);
            }

            return $this->failed('Google did not confirm the sign-in. Please try again.');
        }
        $id = (string) $google->getId();
        $email = mb_strtolower((string) $google->getEmail());
        if ($id === '' || $email === '' || ($google->getRaw()['email_verified'] ?? false) !== true) {
            return $this->failed('Google has not confirmed the email of this account.');
        }
        $user = User::whereNull('password')->firstWhere('google_id', $id);
        if (! $user) {
            // an account with a password is never opened this way
            if (User::where('email', $email)->orWhere('google_id', $id)->exists()) {
                return $this->failed('There is already another account with this email.');
            }
            $user = (new User)->forceFill([
                'google_id' => $id,
                'name' => mb_substr($google->getName() ?: 'Visitor', 0, 255),
                'email' => $email,
                'email_verified_at' => now(),
            ]);
            $user->save();
        }
        Auth::login($user, remember: true); // gives the session a new id too

        return redirect()->intended(route('builds.mine'));
    }

    private function failed(string $why): RedirectResponse
    {
        return redirect()->route('sign-in')->with('failed', $why);
    }
}
