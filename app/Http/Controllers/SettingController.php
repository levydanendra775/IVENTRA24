<?php

namespace App\Http\Controllers;

use App\Models\InventorySetting;
use App\Services\InventoryCalculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(InventoryCalculationService $calc): View
    {
        $settings = InventorySetting::orderBy('id')->get();
        $computed = $calc->getSettings();

        return view('settings.index', compact('settings', 'computed'));
    }

    public function update(Request $request, InventoryCalculationService $calc): RedirectResponse
    {
        $data = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['required', 'numeric'],
        ]);

        foreach ($data['settings'] as $key => $val) {
            InventorySetting::where('key', $key)->update(['value' => (float) $val]);
        }

        $calc->clearSettingsCache();
        $calc->syncNotifications();

        return redirect()->route('settings.index')->with('success', 'Parameter pengendalian persediaan (ROP, Safety Stock, Kedaluwarsa) berhasil diperbarui.');
    }
}
