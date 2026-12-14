<?php

namespace App\Http\Controllers;

use App\Models\InventoryNotification;
use App\Services\InventoryCalculationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $showResolved = $request->boolean('resolved');

        $notifications = InventoryNotification::with(['material.supplier', 'batch'])
            ->when(!$showResolved, fn ($q) => $q->where('is_resolved', false))
            ->orderByDesc('created_at')
            ->get()
            ->filter(function ($n) use ($user) {
                if ($user->role === 'owner') {
                    return true;
                }
                return in_array($user->role, $n->target_roles ?? [], true);
            })
            ->values();

        return view('notifications.index', compact('notifications', 'showResolved'));
    }

    public function sync(InventoryCalculationService $calc): RedirectResponse
    {
        $count = $calc->syncNotifications();

        return redirect()->route('notifications.index')
            ->with('success', "Pemeriksaan stok & kedaluwarsa selesai. Ditemukan {$count} peringatan aktif.");
    }
}
