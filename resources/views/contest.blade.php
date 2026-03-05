@extends('layouts.app')
@section('title', $contest->title)

@section('content')
<div class="mb-4">
    <a href="{{ route('dashboard') }}" class="text-blue-500 text-sm hover:underline">← Orqaga</a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    {{-- Left: Leaderboard --}}
    <div class="lg:col-span-2">
        <div class="bg-white rounded-2xl shadow overflow-hidden">
            <div class="px-6 py-4 border-b flex justify-between items-center">
                <div>
                    <h1 class="font-bold text-xl text-gray-800">{{ $contest->title }}</h1>
                    <p class="text-sm text-gray-400 mt-0.5">{{ $contest->channel->title }}</p>
                </div>
                <span id="status-badge" class="text-xs px-3 py-1 rounded-full font-semibold
                    {{ $contest->status === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">
                    {{ $contest->status === 'active' ? '🟢 Faol' : '⚫ Tugadi' }}
                </span>
            </div>

            {{-- Live Leaderboard --}}
            <div id="leaderboard" class="divide-y">
                @foreach($contest->participants as $i => $participant)
                <div class="px-6 py-3 flex justify-between items-center">
                    <div class="flex items-center gap-3">
                        <span class="text-lg w-8 text-center">
                            @if($i === 0) 🥇
                            @elseif($i === 1) 🥈
                            @elseif($i === 2) 🥉
                            @else <span class="text-gray-400 text-sm">{{ $i + 1 }}</span>
                            @endif
                        </span>
                        <span class="font-medium text-gray-700">{{ $participant->getDisplayName() }}</span>
                    </div>
                    <span class="bg-blue-50 text-blue-700 font-bold px-3 py-1 rounded-full text-sm">
                        {{ $participant->vote_count }} ovoz
                    </span>
                </div>
                @endforeach

                @if($contest->participants->isEmpty())
                <div class="px-6 py-8 text-center text-gray-400 text-sm">
                    Hali ishtirokchi yo'q
                </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Right: Top 3 + Actions --}}
    <div class="space-y-4">

        {{-- Top 3 Winners --}}
        <div class="bg-white rounded-2xl shadow p-6">
            <h2 class="font-bold text-gray-700 mb-4">🏆 Top 3 G'oliblar</h2>
            @forelse($topThree as $i => $winner)
            <div class="flex items-center gap-3 mb-3 p-3 bg-gray-50 rounded-xl">
                <span class="text-2xl">
                    @if($i === 0) 🥇 @elseif($i === 1) 🥈 @else 🥉 @endif
                </span>
                <div class="flex-1">
                    <div class="font-semibold text-gray-800">{{ $winner->getDisplayName() }}</div>
                    <div class="text-xs text-gray-400">{{ $winner->vote_count }} ovoz</div>
                </div>
            </div>
            @empty
            <p class="text-sm text-gray-400">Hali g'olib yo'q</p>
            @endforelse
        </div>

        {{-- Contest Stats --}}
        <div class="bg-white rounded-2xl shadow p-6">
            <h2 class="font-bold text-gray-700 mb-4">📊 Statistika</h2>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-500">Ishtirokchilar</span>
                    <span class="font-semibold" id="total-participants">{{ $contest->participants->count() }}</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-500">Jami ovozlar</span>
                    <span class="font-semibold" id="total-votes">{{ $contest->votes()->count() }}</span>
                </div>
                @if($contest->ended_at)
                <div class="flex justify-between">
                    <span class="text-gray-500">Tugagan</span>
                    <span class="font-semibold">{{ $contest->ended_at->format('d.m.Y H:i') }}</span>
                </div>
                @endif
            </div>
        </div>

        {{-- End Contest Button (only if active) --}}
        @if($contest->isActive())
        <form action="{{ route('contest.end', $contest) }}" method="POST"
              onsubmit="return confirm('Konkursni tugatishga ishonchingiz komilmi?')">
            @csrf
            <button class="w-full bg-red-500 hover:bg-red-600 text-white font-semibold py-3 rounded-xl transition">
                🏁 Konkursni Tugatish
            </button>
        </form>
        @endif
    </div>
</div>

{{-- Live refresh script (only for active contests) --}}
@if($contest->isActive())
<script>
    const contestId = {{ $contest->id }};
    const apiUrl    = `/api/contest/${contestId}/leaderboard`;

    function refresh() {
        fetch(apiUrl)
            .then(r => r.json())
            .then(data => {
                if (data.status === 'ended') {
                    location.reload();
                    return;
                }

                const board = document.getElementById('leaderboard');
                board.innerHTML = data.participants.length === 0
                    ? '<div class="px-6 py-8 text-center text-gray-400 text-sm">Hali ishtirokchi yo\'q</div>'
                    : data.participants.map((p, i) => {
                        const medal = i === 0 ? '🥇' : i === 1 ? '🥈' : i === 2 ? '🥉'
                            : `<span class="text-gray-400 text-sm">${i + 1}</span>`;
                        return `
                        <div class="px-6 py-3 flex justify-between items-center">
                            <div class="flex items-center gap-3">
                                <span class="text-lg w-8 text-center">${medal}</span>
                                <span class="font-medium text-gray-700">${p.display}</span>
                            </div>
                            <span class="bg-blue-50 text-blue-700 font-bold px-3 py-1 rounded-full text-sm">
                                ${p.vote_count} ovoz
                            </span>
                        </div>`;
                    }).join('');
            })
            .catch(() => {});
    }

    // Refresh every 5 seconds
    setInterval(refresh, 5000);
</script>
@endif
@endsection