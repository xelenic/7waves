<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Spin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SpinHandoverController extends Controller
{
    /**
     * Mark a prize as handed over, or undo that.
     */
    public function update(Request $request, Spin $spin): RedirectResponse
    {
        $request->validate(['claimed' => ['required', 'boolean']]);

        abort_if($spin->prize === null, 404);

        $spin->update(['claimed_at' => $request->boolean('claimed') ? now() : null]);

        return back();
    }
}
