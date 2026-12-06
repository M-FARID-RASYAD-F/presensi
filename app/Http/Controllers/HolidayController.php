<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreHolidayRequest;
use App\Http\Requests\UpdateHolidayRequest;
use App\Models\Holiday;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HolidayController extends Controller
{
    /**
     * Tampilkan daftar hari libur.
     */
    public function index(Request $request): View
    {
        $selectedYear = (string) $request->query('year', '');

        $holidays = Holiday::query()
            ->when($selectedYear !== '', function ($query) use ($selectedYear) {
                $query->whereYear('date', (int) $selectedYear);
            })
            ->orderByDesc('date')
            ->paginate(20)
            ->withQueryString();

        return view('holidays.index', [
            'holidays' => $holidays,
            'year' => $selectedYear,
        ]);
    }

    /**
     * Tampilkan formulir tambah hari libur.
     */
    public function create(): View
    {
        return view('holidays.create');
    }

    /**
     * Simpan hari libur baru.
     */
    public function store(StoreHolidayRequest $request, AuditLogger $auditLogger): RedirectResponse
    {
        $holiday = Holiday::query()->create($request->validated());

        $auditLogger->log('holiday.created', $holiday, [], $holiday->toArray());

        return redirect()
            ->route('holidays.index')
            ->with('status', 'Hari libur berhasil ditambahkan.');
    }

    /**
     * Tampilkan formulir ubah hari libur.
     */
    public function edit(Holiday $holiday): View
    {
        return view('holidays.edit', [
            'holiday' => $holiday,
        ]);
    }

    /**
     * Perbarui data hari libur.
     */
    public function update(UpdateHolidayRequest $request, Holiday $holiday, AuditLogger $auditLogger): RedirectResponse
    {
        $oldValues = $holiday->toArray();

        $holiday->update($request->validated());

        $auditLogger->log('holiday.updated', $holiday, $oldValues, $holiday->fresh()?->toArray() ?? []);

        return redirect()
            ->route('holidays.index')
            ->with('status', 'Hari libur berhasil diperbarui.');
    }

    /**
     * Hapus hari libur.
     */
    public function destroy(Holiday $holiday, AuditLogger $auditLogger): RedirectResponse
    {
        $auditLogger->log('holiday.deleted', $holiday, $holiday->toArray(), []);

        $holiday->delete();

        return redirect()
            ->route('holidays.index')
            ->with('status', 'Hari libur berhasil dihapus.');
    }
}
