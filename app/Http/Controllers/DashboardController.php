<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\Contest;
use App\Services\ContestService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __construct(private ContestService $contestService) {}

    public function index()
    {
        $admin    = Auth::guard('admin')->user();
        $channels = Channel::where('owner_telegram_id', $admin->telegram_id)
            ->with(['contests' => fn($q) => $q->latest()->limit(5)])
            ->get();

        return view('dashboard.index', compact('channels'));
    }

    public function contest(Contest $contest)
    {
        $this->authorizeContest($contest);

        $contest->load(['participants' => fn($q) => $q->orderByDesc('vote_count'), 'channel']);
        $topThree = $contest->topThree();

        return view('dashboard.contest', compact('contest', 'topThree'));
    }

    public function endContest(Contest $contest)
    {
        $this->authorizeContest($contest);

        if ($contest->isActive()) {
            $this->contestService->endContest($contest);
        }

        return redirect()->route('contest', $contest)->with('success', 'Konkurs tugadi!');
    }

    // ─── API: live leaderboard refresh ───────────────────────────────────────
    public function leaderboard(Contest $contest)
    {
        $this->authorizeContest($contest);

        return response()->json([
            'participants' => $contest->participants()
                ->orderByDesc('vote_count')
                ->get()
                ->map(fn($p) => [
                    'id'         => $p->id,
                    'display'    => $p->getDisplayName(),
                    'vote_count' => $p->vote_count,
                ]),
            'status' => $contest->status,
        ]);
    }

    private function authorizeContest(Contest $contest): void
    {
        $admin   = Auth::guard('admin')->user();
        $channel = $contest->channel;

        abort_if($channel->owner_telegram_id !== $admin->telegram_id, 403);
    }
}