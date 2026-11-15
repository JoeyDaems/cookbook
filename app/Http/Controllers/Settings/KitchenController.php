<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\KitchenUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * How the app behaves in the user's kitchen: for now, the staples they
 * always have, which the shopping list leaves off.
 */
class KitchenController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('settings/Kitchen', [
            'staples' => $request->user()->staples ?? [],
        ]);
    }

    public function update(KitchenUpdateRequest $request): RedirectResponse
    {
        $request->user()->update([
            'staples' => array_values(array_unique(array_map(
                fn (string $staple): string => mb_strtolower(trim($staple)),
                $request->validated('staples', []),
            ))),
        ]);

        return to_route('kitchen.edit');
    }
}
