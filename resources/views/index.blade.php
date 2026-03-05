@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<h1 class="text-2xl font-bold text-gray-800 mb-6">Mening Kanallarim</h1>

@if($channels->isEmpty())
<div class="bg-white rounded-2xl shadow p-10 text-center text-gray-400">
    <div class="text-5xl mb-4">📢</div>
    <p class="text-lg font-medium">Hali kanal yo'q</p>
    <p class="text-sm mt-2">Botni kanalingizga admin sifatida qo'shing va u avtomatik chiqadi.</p>
    <div class="mt-6 bg-gray-50 rounded-xl p-4 text-left text-sm text-gray-600">
        <p class="font-semibold mb-2">Qanday boshlash:</p>
        <ol class="list-decimal list-inside space-y-1">
            <li>Kanalga boring → Sozlamalar → Adminlar</li>
            <li>@{{ config('telegram.bot_username') }} ni admin qiling</li>
            <li>Kanalda: <code class="bg-gray-200 px-1 rounded">/newcontest Konkurs nomi</code> yozing</li>
        </ol>
    </div>
</div>
@else
<div class="space-y-6">
    @foreach($channels as $channel)
    <div class="bg-white rounded-2xl shadow overflow-hidden">
        <div class="px-6 py-4 border-b flex justify-between items-center">
            <div>
                <h2 class="font-bold text-lg text-gray-800">{{ $channel->title }}</h2>
                @if($channel->channel_username)
                    <a href="https://t.me/{{ $channel->channel_username }}" target="_blank"
                       class="text-blue-500 text-sm hover:underline">@{{ $channel->channel_username }}</a>
                @endif
            </div>
        </div>

        @if($channel->contests->isEmpty())
        <div class="px-6 py-4 text-gray-400 text-sm">Hali konkurs yo'q.</div>
        @else
        <div class="divide-y">
            @foreach($channel->contests as $contest)
            <div class="px-6 py-4 flex justify-between items-center">
                <div>
                    <span class="font-medium text-gray-700">{{ $contest->title }}</span>
                    <span class="ml-3 text-xs px-2 py-1 rounded-full font-medium
                        {{ $contest->status === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                        {{ $contest->status === 'active' ? '🟢 Faol' : '⚫ Tugadi' }}
                    </span>
                </div>
                <a href="{{ route('contest', $contest) }}"
                   class="text-sm bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                    Ko'rish
                </a>
            </div>
            @endforeach
        </div>
        @endif
    </div>
    @endforeach
</div>
@endif
@endsection