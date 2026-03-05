<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function loginPage()
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('dashboard');
        }
        return view('auth.login');
    }

    public function telegramCallback(Request $request)
    {
        $data = $request->all();

        // Verify Telegram hash
        if (!$this->verifyTelegramHash($data)) {
            return redirect()->route('login')->with('error', 'Telegram login failed. Try again.');
        }

        // Check login is not too old (5 minutes)
        if ((time() - $data['auth_date']) > 300) {
            return redirect()->route('login')->with('error', 'Login expired. Try again.');
        }

        // Create or update admin
        $admin = Admin::updateOrCreate(
            ['telegram_id' => (string) $data['id']],
            [
                'username'      => $data['username'] ?? null,
                'first_name'    => $data['first_name'] ?? null,
                'last_name'     => $data['last_name'] ?? null,
                'photo_url'     => $data['photo_url'] ?? null,
                'last_login_at' => now(),
            ]
        );

        Auth::guard('admin')->login($admin, true);

        return redirect()->route('dashboard');
    }

    public function logout()
    {
        Auth::guard('admin')->logout();
        return redirect()->route('login');
    }

    private function verifyTelegramHash(array $data): bool
    {
        $hash   = $data['hash'] ?? '';
        $token  = config('telegram.bot_token');
        $secret = hash('sha256', $token, true);

        unset($data['hash']);
        ksort($data);

        $checkString = implode("\n", array_map(
            fn($k, $v) => "{$k}={$v}",
            array_keys($data),
            array_values($data)
        ));

        $expectedHash = hash_hmac('sha256', $checkString, $secret);

        return hash_equals($expectedHash, $hash);
    }
}