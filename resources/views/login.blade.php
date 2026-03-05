@extends('layouts.app')
@section('title', 'Login')

@section('content')
<div class="flex items-center justify-center min-h-[60vh]">
    <div class="bg-white rounded-2xl shadow p-10 text-center w-full max-w-sm">
        <div class="text-5xl mb-4">🏆</div>
        <h1 class="text-2xl font-bold text-gray-800 mb-2">Contest Bot Panel</h1>
        <p class="text-gray-500 mb-8 text-sm">Telegram orqali kiring</p>

        <!-- Telegram Login Widget -->
        <script async src="https://telegram.org/js/telegram-widget.js?22"
            data-telegram-login="{{ config('telegram.bot_username') }}"
            data-size="large"
            data-auth-url="{{ route('auth.telegram') }}"
            data-request-access="write">
        </script>

        @if(session('error'))
            <p class="mt-4 text-sm text-red-500">{{ session('error') }}</p>
        @endif
    </div>
</div>
@endsection