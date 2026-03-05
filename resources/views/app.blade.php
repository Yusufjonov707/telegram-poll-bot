<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Contest Bot Panel')</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">

<nav class="bg-white shadow-sm border-b">
    <div class="max-w-5xl mx-auto px-4 py-3 flex justify-between items-center">
        <a href="{{ route('dashboard') }}" class="font-bold text-lg text-blue-600">🏆 Contest Bot</a>
        @auth('admin')
        <div class="flex items-center gap-4">
            <span class="text-sm text-gray-600">
                @if(Auth::guard('admin')->user()->username)
                    @{{ Auth::guard('admin')->user()->username }}
                @else
                    {{ Auth::guard('admin')->user()->first_name }}
                @endif
            </span>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button class="text-sm text-red-500 hover:underline">Chiqish</button>
            </form>
        </div>
        @endauth
    </div>
</nav>

<main class="max-w-5xl mx-auto px-4 py-8">
    @if(session('success'))
        <div class="bg-green-100 text-green-700 px-4 py-3 rounded mb-4">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="bg-red-100 text-red-700 px-4 py-3 rounded mb-4">{{ session('error') }}</div>
    @endif

    @yield('content')
</main>

</body>
</html>