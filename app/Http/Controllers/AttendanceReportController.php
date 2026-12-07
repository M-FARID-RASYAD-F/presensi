<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use App\Services\AbsenceCalculator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceReportController extends Controller
{
    /**
     * Menampilkan dashboard monitoring dan riwayat rekapitulasi presensi.
     */
    public function index(Request $request, AbsenceCalculator $absenceCalculator): View
    {
        $today = now()->toDateString();

        // 1. Kartu Statistik Real-time Hari Ini
        $totalTeachers = User::query()
            ->where('role', 'guru')
            ->where('is_active', true)
            ->count();

        $todayAttendances = Attendance::query()
            ->whereDate('date', $today)
            ->whereHas('user', function (Builder $query): void {
                $query->where('role', 'guru')
                    ->where('is_active', true);
            })
            ->get();

        $countHadir = $todayAttendances->where('status', 'hadir')->count();
        $countTerlambat = $todayAttendances->where('status', 'terlambat')->count();
        $countIzin = $todayAttendances->where('status', 'izin')->count();

        // Guru aktif yang belum presensi atau belum tercatat izin dihitung sebagai alpa/belum hadir,
        // tetapi hanya pada hari kerja: hari libur dan akhir pekan tidak menghasilkan alpa.
        $countAlpa = $absenceCalculator->countAbsences(now(), now());

        $stats = [
            'total_teachers' => $totalTeachers,
            'hadir' => $countHadir,
            'terlambat' => $countTerlambat,
            'izin' => $countIzin,
            'alpa' => $countAlpa,
        ];

        // 2. Query Data Riwayat dengan Filter Interaktif
        $query = $this->buildFilterQuery($request);

        $attendances = $query
            ->with('user')
            ->orderBy('date', 'desc')
            ->orderBy('check_in_time', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('reports.index', [
            'stats' => $stats,
            'attendances' => $attendances,
            'filters' => [
                'search' => $request->query('search', ''),
                'status' => $request->query('status', ''),
                'start_date' => $request->query('start_date', ''),
                'end_date' => $request->query('end_date', ''),
            ],
        ]);
    }

    /**
     * Mengekspor data rekapitulasi presensi ke format CSV (kompatibel Excel).
     */
    public function export(Request $request): StreamedResponse
    {
        $query = $this->buildFilterQuery($request);
        $records = $query
            ->with('user')
            ->orderBy('date', 'desc')
            ->orderBy('check_in_time', 'desc')
            ->get();

        $filename = 'rekap_presensi_guru_'.now()->format('Ymd_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($records) {
            $handle = fopen('php://output', 'w');

            // Tulis UTF-8 Byte Order Mark (BOM) agar Microsoft Excel membaca encoding UTF-8 dengan benar
            fwrite($handle, "\xEF\xBB\xBF");

            // Header Kolom CSV
            fputcsv($handle, [
                'No',
                'Tanggal',
                'NIP',
                'Nama Guru',
                'Jam Masuk',
                'Jam Pulang',
                'Status',
                'Terlambat (menit)',
                'Durasi Kerja (menit)',
                'Skor Keyakinan',
                'Jarak Wajah',
                'Latitude',
                'Longitude',
                'Catatan',
            ]);

            $no = 1;
            foreach ($records as $row) {
                fputcsv($handle, [
                    $no++,
                    $row->date?->format('Y-m-d') ?? '-',
                    $this->sanitizeCsvCell((string) ($row->user?->nip ?? '-')),
                    $this->sanitizeCsvCell((string) ($row->user?->name ?? '-')),
                    $row->check_in_time ?? '-',
                    $row->check_out_time ?? '-',
                    ucfirst((string) $row->status),
                    $row->late_minutes ?? 0,
                    $row->work_duration_minutes ?? '-',
                    $row->confidence_score !== null ? number_format((float) $row->confidence_score, 2) : '-',
                    $row->distance_metric !== null ? number_format((float) $row->distance_metric, 2) : '-',
                    $row->latitude !== null ? (string) $row->latitude : '-',
                    $row->longitude !== null ? (string) $row->longitude : '-',
                    $this->sanitizeCsvCell((string) ($row->notes ?? '-')),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Prevent spreadsheet formula injection while preserving plain '-' placeholders.
     */
    protected function sanitizeCsvCell(string $value): string
    {
        if ($value === '' || $value === '-') {
            return $value;
        }

        if (preg_match('/^[=+@\t\r]/', $value) === 1 || (str_starts_with($value, '-') && ! is_numeric($value))) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * Membangun query Eloquent dengan filter yang diterapkan.
     */
    protected function buildFilterQuery(Request $request): Builder
    {
        $query = Attendance::query();

        // Filter berdasarkan pencarian Nama atau NIP
        if ($search = $request->query('search')) {
            $query->whereHas('user', function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%");
            });
        }

        // Filter berdasarkan Status presensi
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        // Filter rentang Tanggal
        if ($startDate = $request->query('start_date')) {
            $query->whereDate('date', '>=', $startDate);
        }

        if ($endDate = $request->query('end_date')) {
            $query->whereDate('date', '<=', $endDate);
        }

        return $query;
    }
}
