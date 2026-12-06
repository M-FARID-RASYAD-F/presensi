<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Throwable;

class MyAttendanceController extends Controller
{
    /**
     * Tampilkan riwayat presensi pribadi guru.
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $startDate = $this->resolveDateFilter($request->query('start_date'), now()->startOfMonth());
        $endDate = $this->resolveDateFilter($request->query('end_date'), now()->endOfMonth());

        $attendances = Attendance::query()
            ->where('user_id', $user->id)
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->orderByDesc('date')
            ->paginate(15)
            ->withQueryString();

        $records = Attendance::query()
            ->where('user_id', $user->id)
            ->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate)
            ->get();

        $hadir = $records->where('status', 'hadir')->count();
        $terlambat = $records->where('status', 'terlambat')->count();
        $izin = $records->where('status', 'izin')->count();
        $alpa = $records->where('status', 'alpa')->count();
        $total = $records->count();

        return view('attendance.history', [
            'attendances' => $attendances,
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
            ],
            'stats' => [
                'hadir' => $hadir,
                'terlambat' => $terlambat,
                'izin' => $izin,
                'alpa' => $alpa,
                'total' => $total,
                'attendance_rate' => $total > 0 ? (int) round((($hadir + $terlambat) / $total) * 100) : 0,
            ],
        ]);
    }

    /**
     * Resolve a Y-m-d date filter safely, falling back on invalid input.
     */
    protected function resolveDateFilter(mixed $value, CarbonInterface $fallback): string
    {
        if (! is_string($value) || trim($value) === '') {
            return $fallback->toDateString();
        }

        try {
            $parsed = Carbon::createFromFormat('Y-m-d', trim($value));

            return $parsed !== false && $parsed->format('Y-m-d') === trim($value)
                ? $parsed->toDateString()
                : $fallback->toDateString();
        } catch (Throwable) {
            return $fallback->toDateString();
        }
    }
}
