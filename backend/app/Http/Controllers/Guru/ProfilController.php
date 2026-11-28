<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class ProfilController extends Controller
{
    public function index()
    {
        // Mengambil data pengguna (guru) yang sedang login dari guard guru
        $user = Auth::guard('guru')->user();
        if (!$user) {
            return redirect()->route('login');
        }

        return view('guru.profil.index', compact('user'));
    }
}
