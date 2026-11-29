<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** Halaman Notifikasi (semua role): tandai dibaca, hapus. */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return view('notifications.index', ['notifications' => $request->user()->notifications()->paginate(10)]);
    }

    public function read(Request $request, string $id)
    {
        $request->user()->notifications()->findOrFail($id)->markAsRead();

        return back()->with('success', '1 Pesan Telah Terbaca');
    }

    /** Buka tautan notifikasi sekaligus menandai dibaca. */
    public function open(Request $request, string $id)
    {
        $n = $request->user()->notifications()->findOrFail($id);
        $n->markAsRead();

        return redirect($n->data['url'] ?? route('notifications'));
    }

    public function readAll(Request $request)
    {
        $belum = $request->user()->unreadNotifications;
        $jumlah = $belum->count();
        $belum->markAsRead();

        return back()->with($jumlah ? 'success' : 'info', $jumlah ? "{$jumlah} Pesan Telah Terbaca" : 'Tidak ada pesan yang belum dibaca.');
    }

    public function destroy(Request $request, string $id)
    {
        $request->user()->notifications()->findOrFail($id)->delete();

        return back()->with('success', '1 Pesan Telah Dihapus');
    }
}
