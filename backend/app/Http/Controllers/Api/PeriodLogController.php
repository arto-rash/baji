<?php

namespace App\Http\Controllers\Api;

use App\Models\PeriodLog;
use App\Support\Cycle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PeriodLogController extends Controller
{
    private const MAX_DAYS = 15;

    public function index(Request $request): JsonResponse
    {
        return $this->summary($request);
    }

    public function store(Request $request): JsonResponse
    {
        // One day of slack: Baku is ahead of the server's UTC clock.
        $data = $request->validate(['started_on' => ['required', 'date', 'before_or_equal:+1 day', 'after:-5 years']]);
        $user = $request->user();

        if ($user->periodLogs()->whereDate('started_on', '<=', $data['started_on'])
            ->whereDate('started_on', '>=', now()->parse($data['started_on'])->subDays(self::MAX_DAYS - 1))
            ->where(fn ($q) => $q->whereNull('ended_on')->orWhereDate('ended_on', '>=', $data['started_on']))->exists()) {
            throw ValidationException::withMessages(['started_on' => 'overlaps']);
        }

        $user->periodLogs()->create($data);

        return $this->summary($request, 201);
    }

    public function update(Request $request, PeriodLog $log): JsonResponse
    {
        abort_unless($log->user_id === $request->user()->id, 404);

        $data = $request->validate(['ended_on' => ['required', 'date', 'after_or_equal:'.$log->started_on->toDateString(), 'before_or_equal:+1 day']]);

        if ($log->started_on->diffInDays($data['ended_on']) >= self::MAX_DAYS) {
            throw ValidationException::withMessages(['ended_on' => 'too_long']);
        }

        $log->update($data);

        return $this->summary($request);
    }

    public function destroy(Request $request, PeriodLog $log): JsonResponse
    {
        abort_unless($log->user_id === $request->user()->id, 404);
        $log->delete();

        return $this->summary($request);
    }

    private function summary(Request $request, int $status = 200): JsonResponse
    {
        $logs = $request->user()->periodLogs()->orderByDesc('started_on')->limit(36)->get();

        return response()->json(['data' => [
            'logs' => $logs->map(fn (PeriodLog $l) => [
                'id' => $l->id,
                'started_on' => $l->started_on->toDateString(),
                'ended_on' => $l->ended_on?->toDateString(),
            ])->values(),
            'stats' => Cycle::stats($logs),
        ]], $status);
    }
}
