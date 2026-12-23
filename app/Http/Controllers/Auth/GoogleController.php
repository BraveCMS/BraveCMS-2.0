<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class GoogleController extends Controller
{
  public function redirect()
  {
    return Socialite::driver('google')->redirect();
  }

  public function callback()
  {
    $googleUser = Socialite::driver('google')->user();

    // Find an existing user by Google ID.
    $user = User::where('google_id', $googleUser->getId())->first();

    if (!$user) {
      // Check whether the email already belongs to a user.
      $user = User::where('email', $googleUser->getEmail())->first();

      if ($user) {
        // Do not automatically link accounts.
        abort(403, 'An account with this email already exists. Please log in using your existing login method.');
      }

      // Create a new user.
      $user = new User();

      $user->role_id = 1;
      $user->first_name = $googleUser->user['given_name'] ?? $googleUser->getName();
      $user->last_name = $googleUser->user['family_name'] ?? '';
      $user->email = $googleUser->getEmail();
      $user->password = Hash::make(bin2hex(random_bytes(32)));
      $user->google_id = $googleUser->getId();
      $user->active = 1;
    }

    // Download Google profile picture if no local avatar exists.
    if (empty($user->avatar) || $user->avatar === 'default.png') {
      $avatarUrl = $googleUser->getAvatar();

      if ($avatarUrl) {
        $response = Http::get($avatarUrl);

        if ($response->successful()) {
          $filename = Str::random(32) . '.jpg';

          file_put_contents(
            public_path('images/avatars/' . $filename),
            $response->body()
          );

          $user->avatar = $filename;
        }
      }
    }

    $user->save();

    if (!$user->active) {
      abort(403, 'Your account is inactive. Please contact the administrator.');
    }

    Auth::login($user, true);

    return redirect('/');
  }
}
