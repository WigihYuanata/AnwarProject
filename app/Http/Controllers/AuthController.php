<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin() { return view('auth.login'); }
    public function showRegister() { return view('auth.register'); }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email'=>'required|email','password'=>'required|string']);
        $credentials['status_aktif'] = 1;
        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();
            return redirect()->intended(route('dashboard'));
        }
        return back()->withErrors(['email'=>'Email atau password tidak sesuai, atau akun tidak aktif.'])->onlyInput('email');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'nama_pemilik'=>'required|string|max:100', 'nama_usaha'=>'required|string|max:150',
            'email'=>'required|email|max:191|unique:pengguna,email', 'password'=>'required|string|min:8|confirmed',
            'alamat_usaha'=>'nullable|string', 'jenis_usaha'=>'nullable|string|max:80',
        ]);
        $data['password'] = Hash::make($data['password']);
        $data['status_aktif'] = 1;
        $user = Pengguna::create($data);
        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('dashboard')->with('success','Akun UMKM berhasil dibuat.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
