<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DriverDeliveryController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $myDeliveries = Transaction::with('items')
            ->where('driver_id', $user->id)
            ->whereIn('shipping_status', ['diproses', 'dalam_pengiriman', 'terkirim'])
            ->latest()
            ->get();

        $availableOrders = Transaction::with('items')
            ->whereNull('driver_id')
            ->where('shipping_status', 'diproses')
            ->latest()
            ->get();

        $activeDeliveries = $myDeliveries->where('shipping_status', 'dalam_pengiriman');
        $activeCount = $activeDeliveries->count();
        $queuedCount = $myDeliveries->where('shipping_status', 'diproses')->count();
        $completedCount = $myDeliveries->where('shipping_status', 'terkirim')->count();

        $latestTracked = $activeDeliveries->first(fn (Transaction $t) => $t->driver_latitude !== null && $t->driver_longitude !== null);
        $isLiveSharing = $activeDeliveries->contains(fn (Transaction $t) => (bool) $t->is_live_sharing);

        return view('driver.pengiriman', compact(
            'user',
            'myDeliveries',
            'availableOrders',
            'activeCount',
            'queuedCount',
            'completedCount',
            'latestTracked',
            'isLiveSharing'
        ));
    }

    public function startDelivery(Request $request, Transaction $transaction): RedirectResponse
    {
        $user = Auth::user();

        if ($transaction->driver_id !== null && $transaction->driver_id !== $user->id) {
            abort(403, 'Pesanan ini sudah ditugaskan ke driver lain.');
        }

        if ($transaction->shipping_status !== 'diproses') {
            return back()->with('error', 'Hanya pesanan berstatus Diproses Gudang yang dapat dimulai pengirimannya.');
        }

        $validated = $request->validate([
            'tracking_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $transaction->update([
            'driver_id' => $user->id,
            'shipping_status' => 'dalam_pengiriman',
            'tracking_notes' => $validated['tracking_notes'] ?? ('Pesanan sedang dalam perjalanan diantar oleh driver '.$user->name.'.'),
        ]);

        return back()->with('status', 'Pengiriman untuk '.$transaction->invoice_code.' dimulai! Aktifkan Live Share Lokasi agar pembeli dapat melacak posisi Anda.');
    }

    public function updateLocation(Request $request): JsonResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'is_live_sharing' => ['required', 'boolean'],
            'transaction_id' => ['nullable', 'exists:transactions,id'],
        ]);

        $query = Transaction::where('driver_id', $user->id)
            ->where('shipping_status', 'dalam_pengiriman');

        if (! empty($validated['transaction_id'])) {
            $query->where('id', $validated['transaction_id']);
        }

        $updatedCount = $query->update([
            'driver_latitude' => $validated['latitude'],
            'driver_longitude' => $validated['longitude'],
            'driver_location_updated_at' => now(),
            'is_live_sharing' => $validated['is_live_sharing'],
        ]);

        return response()->json([
            'status' => 'ok',
            'updated_count' => $updatedCount,
            'latitude' => (float) $validated['latitude'],
            'longitude' => (float) $validated['longitude'],
            'is_live_sharing' => (bool) $validated['is_live_sharing'],
            'updated_at' => now()->diffForHumans(),
        ]);
    }

    public function updateNotes(Request $request, Transaction $transaction): RedirectResponse
    {
        $user = Auth::user();

        if ($transaction->driver_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses ke pengiriman ini.');
        }

        $validated = $request->validate([
            'tracking_notes' => ['required', 'string', 'max:500'],
        ], [
            'tracking_notes.required' => 'Catatan perjalanan wajib diisi.',
            'tracking_notes.max' => 'Catatan perjalanan maksimal 500 karakter.',
        ]);

        $transaction->update([
            'tracking_notes' => $validated['tracking_notes'],
        ]);

        return back()->with('status', 'Catatan pelacakan pengiriman '.$transaction->invoice_code.' berhasil diperbarui.');
    }

    public function completeDelivery(Request $request, Transaction $transaction): RedirectResponse
    {
        $user = Auth::user();

        if ($transaction->driver_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses menyelesaikan pengiriman ini.');
        }

        if ($transaction->shipping_status !== 'dalam_pengiriman') {
            return back()->with('error', 'Hanya pesanan berstatus Dalam Pengiriman yang dapat diselesaikan.');
        }

        $validated = $request->validate([
            'tracking_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $transaction->update([
            'shipping_status' => 'terkirim',
            'is_live_sharing' => false,
            'tracking_notes' => $validated['tracking_notes'] ?? ('Pesanan telah sampai dan diterima oleh '.$transaction->customer_name.'.'),
        ]);

        return back()->with('status', 'Pengiriman '.$transaction->invoice_code.' telah diselesaikan (Terkirim).');
    }

    public function getTransactionLocation(Transaction $transaction): JsonResponse
    {
        $user = Auth::user();

        $isAuthorized = $user->isAdmin()
            || $transaction->user_id === $user->id
            || ($user->isDriver() && $transaction->driver_id === $user->id);

        if (! $isAuthorized) {
            abort(403, 'Akses pelacakan lokasi tidak diizinkan.');
        }

        $transaction->loadMissing('driver');

        return response()->json([
            'shipping_status' => $transaction->shipping_status,
            'is_live_sharing' => (bool) $transaction->is_live_sharing,
            'driver_name' => $transaction->driver?->name,
            'driver_phone' => $transaction->driver?->phone,
            'latitude' => $transaction->driver_latitude !== null ? (float) $transaction->driver_latitude : null,
            'longitude' => $transaction->driver_longitude !== null ? (float) $transaction->driver_longitude : null,
            'updated_at' => $transaction->driver_location_updated_at?->diffForHumans(),
            'updated_at_iso' => $transaction->driver_location_updated_at?->toIso8601String(),
            'tracking_notes' => $transaction->tracking_notes,
        ]);
    }
}
