<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Recipes\SyncRecipePrimaryImage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileDeleteRequest;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\Recipe;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the user's profile settings page.
     */
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => $request->user() instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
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

        return to_route('profile.edit');
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(ProfileDeleteRequest $request, SyncRecipePrimaryImage $images): RedirectResponse
    {
        $user = $request->user();

        // The database cascades the recipes away, but not their photo files.
        $photoFiles = $user->recipes()->with('images')->get()
            ->flatMap(fn (Recipe $recipe): array => $images->filesForRecipe($recipe))
            ->all();

        Auth::logout();

        $user->delete();
        $images->cleanup($photoFiles);

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
