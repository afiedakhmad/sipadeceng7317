<?php

namespace App\Http\Controllers;

use App\Models\KalenderKonten;
use Illuminate\View\View;

class KalenderController extends Controller
{
    /**
     * Daftar konten yang sudah terjadwal, diurutkan dari tanggal tayang terdekat.
     */
    public function index(): View
    {
        $kalender = KalenderKonten::with('permintaan')
            ->orderBy('tanggal_tayang')
            ->get();

        return view('kalender.index', compact('kalender'));
    }
}
