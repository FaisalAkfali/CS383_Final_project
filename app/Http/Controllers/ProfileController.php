<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\Assignment;
use App\Models\Deck;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        DB::transaction(function () use ($user) {
            if ($user->hasRole('admin')) {
                Role::where('name', 'admin')->where('guard_name', 'web')->lockForUpdate()->firstOrFail();
                if (User::role('admin')->count() <= 1) {
                    throw ValidationException::withMessages([
                        'password' => __('The last administrator account cannot be deleted.'),
                    ])->errorBag('userDeletion');
                }
            }
            $deckIds = Deck::where('created_by', $user->id)->lockForUpdate()->pluck('id');
            if (Deck::whereIn('id', $deckIds)->whereHas('sessions')->exists()
                || Assignment::whereIn('deck_id', $deckIds)->exists()) {
                throw ValidationException::withMessages([
                    'password' => __('Your account owns decks with saved games or assignments and cannot be deleted.'),
                ])->errorBag('userDeletion');
            }
            Auth::logout();
            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
