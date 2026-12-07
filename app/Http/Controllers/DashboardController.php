<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\FaceProfileStatus;
use App\Models\Attendance;
use App\Models\SchoolSetting;
use App\Models\TeacherFaceProfile;
use App\Models\User;
use App\Services\AbsenceCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(protected AbsenceCalculator $absenceCalculator) {}

    /**
     * Tampilkan Dashboard Utama dengan ringkasan KPI, gauge biometrik, dan grafik bulanan.
     */
    public function index(Request $request): View|JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $period = $this->resolvePeriod($request->query('period'));
        $isManagement = $user->hasRole(['admin', 'tu']);
        $setting = SchoolSetting::current();

        $dashboard = $this->buildDashboardData($user, $isManagement, $period, $setting);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'period' => $period,
                'period_label' => $dashboard['periodLabel'],
                'stats' => $dashboard['stats'],
                'gauge' => $dashboard['gauge'],
                'monthly_series' => $dashboard['monthlySeries'],
            ]);
        }

        return view('dashboard.index', [
            'user' => $user,
            'isManagement' => $isManagement,
            'period' => $period,
            'periodOptions' => $this->periodOptions(),
            'schoolSetting' => $setting,
            ...$dashboard,
        ]);
    }

    /**
     * Resolve validated period key.
     */
    protected function resolvePeriod(mixed $value): string
    {
        return in_array($value, ['month', 'week', 'semester'], true) ? $value : 'month';
    }

    /**
     * Period options for the interactive header dropdown.
     *
     * @return array<string, string>
     */
    protected function periodOptions(): array
    {
        $year = now()->year;

        return [
            'month' => 'Ringkasan Bulan Ini',
            'week' => 'Ringkasan Minggu Ini',
            'semester' => "Laporan Semester {$year}",
        ];
    }

    /**
     * Build role-aware dashboard metrics and chart datasets.
     *
     * @return array<string, mixed>
     */
    protected function buildDashboardData(User $user, bool $isManagement, string $period, ?SchoolSetting $setting): array
    {
        $now = CarbonImmutable::now();
        [$rangeStart, $rangeEnd] = match ($period) {
            'week' => [$now->startOfWeek(), $now->endOfWeek()],
            'semester' => [$now->month <= 6 ? $now->startOfYear() : $now->setMonth(7)->startOfMonth(), $now->month <= 6 ? $now->setMonth(6)->endOfMonth() : $now->endOfYear()],
            default => [$now->startOfMonth(), $now->endOfMonth()],
        };

        $periodLabels = $this->periodOptions();
        $totalTeachers = $isManagement
            ? User::query()->where('role', 'guru')->where('is_active', true)->count()
            : 1;

        $baseQuery = Attendance::query()
            ->when($isManagement, function (Builder $query): void {
                $query->whereHas('user', function (Builder $u): void {
                    $u->where('role', 'guru')->where('is_active', true);
                });
            }, function (Builder $query) use ($user): void {
                $query->where('user_id', $user->id);
            });

        $periodRecords = (clone $baseQuery)
            ->whereDate('date', '>=', $rangeStart->toDateString())
            ->whereDate('date', '<=', $rangeEnd->toDateString())
            ->get();

        $todayRecords = (clone $baseQuery)
            ->whereDate('date', $now->toDateString())
            ->get();

        $hadir = $periodRecords->where('status', 'hadir')->count();
        $terlambat = $periodRecords->where('status', 'terlambat')->count();
        $izin = $periodRecords->where('status', 'izin')->count();
        $alpaRecorded = $periodRecords->where('status', 'alpa')->count();

        $todayHadir = $todayRecords->where('status', 'hadir')->count();
        $todayTerlambat = $todayRecords->where('status', 'terlambat')->count();
        $todayPresent = $todayHadir + $todayTerlambat;

        $pendingFaces = $isManagement
            ? TeacherFaceProfile::query()->where('status', FaceProfileStatus::Pending->value)->count()
            : ($user->faceProfile && ! $user->isFaceApproved() ? 1 : 0);

        // Alpa dihitung dari hari kerja yang sudah berjalan pada periode ini tanpa catatan hadir, terlambat, atau izin.
        $alpaDisplay = $this->absenceCalculator->countAbsences(
            $rangeStart,
            $rangeEnd->greaterThan($now) ? $now : $rangeEnd,
            $isManagement ? null : $user,
        );

        // Semua hari kerja yang diharapkan: catatan presensi ditambah hari tanpa catatan (alpa).
        $expectedTotal = $periodRecords->count() - $alpaRecorded + $alpaDisplay;
        $periodTotal = max(1, $expectedTotal);

        $hadirPct = $expectedTotal > 0 ? (int) round(($hadir / $periodTotal) * 100) : 0;
        $terlambatPct = $expectedTotal > 0 ? (int) round(($terlambat / $periodTotal) * 100) : 0;
        $alpaPct = $expectedTotal > 0 ? (int) round(($alpaDisplay / $periodTotal) * 100) : 0;
        $verifikasiPct = $totalTeachers > 0 && $isManagement
            ? min(100, (int) round((($izin + $pendingFaces) / max(1, $totalTeachers)) * 100))
            : ($expectedTotal > 0 ? (int) round(($izin / $periodTotal) * 100) : 0);

        $gaugeRate = $isManagement
            ? ($totalTeachers > 0 ? (int) round(($todayPresent / $totalTeachers) * 100) : 0)
            : ($expectedTotal > 0 ? (int) round((($hadir + $terlambat) / $periodTotal) * 100) : 0);

        $myTodayAttendance = Attendance::query()
            ->where('user_id', $user->id)
            ->whereDate('date', $now->toDateString())
            ->first();

        $latestBiometric = Attendance::query()
            ->when(! $isManagement, fn (Builder $q): Builder => $q->where('user_id', $user->id))
            ->whereNotNull('confidence_score')
            ->latest('date')
            ->latest('id')
            ->first();

        $monthlySeries = $this->buildMonthlySeries($baseQuery, $now);

        $recentAttendances = (clone $baseQuery)
            ->with('user')
            ->orderByDesc('date')
            ->orderByDesc('check_in_time')
            ->limit(5)
            ->get();

        return [
            'periodLabel' => $periodLabels[$period] ?? 'Ringkasan Bulan Ini',
            'stats' => [
                'hadir' => $hadir,
                'terlambat' => $terlambat,
                'alpa' => $alpaDisplay,
                'izin' => $izin,
                'pending_faces' => $pendingFaces,
                'total_teachers' => $totalTeachers,
                'hadir_pct' => $hadirPct,
                'terlambat_pct' => $terlambatPct,
                'alpa_pct' => $alpaPct,
                'verifikasi_pct' => $verifikasiPct,
                'today_present' => $todayPresent,
            ],
            'gauge' => [
                'rate' => $gaugeRate,
                'present_count' => $isManagement ? $todayPresent : ($hadir + $terlambat),
                'target_count' => $isManagement ? $totalTeachers : $expectedTotal,
                'radius_meter' => $setting?->radius_meter ?? 50,
                'liveness_enabled' => $setting?->require_liveness ?? true,
            ],
            'myTodayAttendance' => $myTodayAttendance,
            'latestBiometric' => $latestBiometric,
            'monthlySeries' => $monthlySeries,
            'recentAttendances' => $recentAttendances,
        ];
    }

    /**
     * Build 8-month attendance rate series for the interactive bar chart.
     *
     * @return list<array{key: string, label: string, rate: int, total: int, present: int, active: bool}>
     */
    protected function buildMonthlySeries(Builder $baseQuery, CarbonImmutable $now): array
    {
        $startMonth = $now->subMonths(7)->startOfMonth();
        $records = (clone $baseQuery)
            ->whereDate('date', '>=', $startMonth->toDateString())
            ->whereDate('date', '<=', $now->endOfMonth()->toDateString())
            ->get(['date', 'status']);

        $grouped = $records->groupBy(fn (Attendance $item): string => $item->date?->format('Y-m') ?? '');
        $series = [];
        $bestRateIndex = 0;
        $bestRate = -1;

        for ($offset = 7; $offset >= 0; $offset--) {
            $month = $now->subMonths($offset);
            $key = $month->format('Y-m');
            $monthRows = $grouped->get($key, collect());
            $total = $monthRows->count();
            $present = $monthRows->whereIn('status', ['hadir', 'terlambat'])->count();
            $rate = $total > 0 ? (int) round(($present / $total) * 100) : 0;

            $index = count($series);
            if ($rate > $bestRate || ($rate === $bestRate && $total > 0)) {
                $bestRate = $rate;
                $bestRateIndex = $index;
            }

            $series[] = [
                'key' => $key,
                'label' => $month->translatedFormat('M'),
                'rate' => $rate,
                'total' => $total,
                'present' => $present,
                'active' => false,
            ];
        }

        if ($series !== []) {
            $activeIdx = $bestRate > 0 ? $bestRateIndex : count($series) - 1;
            $series[$activeIdx]['active'] = true;
        }

        return $series;
    }
}
