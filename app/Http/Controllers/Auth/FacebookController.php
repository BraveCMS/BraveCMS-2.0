<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;

class FacebookController extends Controller
{
  public function redirect()
  {
    return Socialite::driver('facebook')->redirect();
  }

  public function callback()
  {
    $facebookUser = Socialite::driver('facebook')->user();

    // Find an existing user by Facebook ID.
    $user = User::where('facebook_id', $facebookUser->getId())->first();

    if (!$user) {
      // Check whether the email already belongs to a user.
      $user = User::where('email', $facebookUser->getEmail())->first();

      if ($user) {
        abort(403, 'An account with this email already exists. Please log in using your existing login method.');
      }

      // Create a new user.
      $name = $facebookUser->getName();
      $nameParts = explode(' ', $name, 2);

      $user = new User();

      $user->role_id = 1;
      $user->first_name = $nameParts[0] ?? '';
      $user->last_name = $nameParts[1] ?? '';
      $user->email = $facebookUser->getEmail();
      $user->password = Hash::make(bin2hex(random_bytes(32)));
      $user->facebook_id = $facebookUser->getId();
      $user->active = 1;
    }

    // Check whether the account is active.
    if (!$user->active) {
      abort(403, 'Your account is inactive. Please contact the administrator.');
    }

    // Get the Facebook profile picture.
    $graphResponse = Http::get('https://graph.facebook.com/v23.0/me', [
      'fields' => 'id,name,email,picture.type(large)',
      'access_token' => $facebookUser->token,
    ]);

    $graphUser = $graphResponse->json();

    // Download Facebook profile picture if no local avatar exists.
    if (empty($user->avatar) || $user->avatar === 'default.png') {
      if (!empty($graphUser['picture']['data']['url'])) {
        $avatarResponse = Http::get(
          $graphUser['picture']['data']['url']
        );

        if ($avatarResponse->successful()) {
          $filename = Str::random(32) . '.jpg';

          file_put_contents(
            public_path('images/avatars/' . $filename),
            $avatarResponse->body()
          );

          $user->avatar = $filename;
        }
      }
    }

    $user->save();

    Auth::login($user, true);

    return redirect('/');
  }
}