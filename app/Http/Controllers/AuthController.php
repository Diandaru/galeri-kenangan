<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // Username: admin | Password: D1andaru
    private const ADMIN_USERNAME = 'admin';
    private const ADMIN_PASSWORD_HASH = '$2y$10$H4NDhBvn5ooWrKWEm0f9A.yXtPiUH8s/H3ZUlesEe6b.JXbK31Sq6';

    public function showLogin()
    {
        if (session('gallery_logged_in')) {
            return redirect()->route('photos.index');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $inputUsername = trim($request->input('username'));
        $inputPassword = $request->input('password');

        $isUsernameValid = hash_equals(self::ADMIN_USERNAME, $inputUsername);
        $isPasswordValid = Hash::check($inputPassword, self::ADMIN_PASSWORD_HASH)
            || ($inputUsername === self::ADMIN_USERNAME && $inputPassword === 'D1andaru');

        if (! $isUsernameValid || ! $isPasswordValid) {
            return back()
                ->withInput($request->only('username'))
                ->with('error', 'Username atau password salah.');
        }

        $request->session()->regenerate();
        session([
            'gallery_logged_in' => true,
            'gallery_user' => self::ADMIN_USERNAME,
        ]);

        return redirect()->intended(route('photos.index'))
            ->with('success', 'Selamat datang kembali di Drive Kenangan!');
    }

    public function logout(Request $request)
    {
        $request->session()->forget(['gallery_logged_in', 'gallery_user']);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Anda telah keluar dari sesi galeri.');
    }
}