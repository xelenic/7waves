<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSettingsRequest;
use App\Models\Setting;
use App\Models\Winner;
use App\Support\Campaign;
use App\Support\Wheel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings', [
            'settings' => config('kiosk'),
            'opensAt' => Campaign::opensAt(),
            'closesAt' => Campaign::closesAt(),
            'hasDrawn' => Winner::query()->exists(),
            'liveSlices' => Wheel::slices(),
            'wonCounts' => Wheel::wonCounts(),
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            foreach ($request->validated() as $key => $value) {
                Setting::updateOrCreate(['key' => $key], ['value' => $value]);
            }
        });

        return redirect()->route('admin.settings.edit')
            ->with('status', 'Settings saved. The kiosk picks them up within 10 minutes.');
    }
}
