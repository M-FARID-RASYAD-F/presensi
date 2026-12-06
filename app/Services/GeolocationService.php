<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SchoolSetting;
use RuntimeException;

class GeolocationService
{
    /**
     * Jari-jari rata-rata bumi dalam satuan meter.
     */
    public const EARTH_RADIUS_METERS = 6371000.0;

    /**
     * Menghitung jarak matematis antara dua koordinat GPS menggunakan formula Haversine.
     *
     * @param  float  $latitudeFrom  Latitude titik asal
     * @param  float  $longitudeFrom  Longitude titik asal
     * @param  float  $latitudeTo  Latitude titik tujuan
     * @param  float  $longitudeTo  Longitude titik tujuan
     * @return float Jarak dalam satuan meter (dibulatkan 2 desimal)
     */
    public function calculateDistance(
        float $latitudeFrom,
        float $longitudeFrom,
        float $latitudeTo,
        float $longitudeTo
    ): float {
        $latFrom = deg2rad($latitudeFrom);
        $lonFrom = deg2rad($longitudeFrom);
        $latTo = deg2rad($latitudeTo);
        $lonTo = deg2rad($longitudeTo);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $haversine = sin($latDelta / 2) ** 2
            + cos($latFrom) * cos($latTo) * (sin($lonDelta / 2) ** 2);

        $angle = 2 * asin(min(1.0, sqrt($haversine)));

        return round($angle * self::EARTH_RADIUS_METERS, 2);
    }

    /**
     * Memverifikasi apakah koordinat GPS perangkat berada di dalam radius toleransi sekolah.
     *
     * @param  float  $lat  Latitude perangkat guru
     * @param  float  $lng  Longitude perangkat guru
     * @param  SchoolSetting|null  $setting  Opsional instans SchoolSetting (default mengambil dari database)
     * @return array{
     *     is_valid: bool,
     *     distance: float,
     *     radius_meter: int,
     *     school_latitude: float,
     *     school_longitude: float
     * }
     *
     * @throws RuntimeException Jika konfigurasi school_settings belum tersedia
     */
    public function isWithinRadius(float $lat, float $lng, ?SchoolSetting $setting = null): array
    {
        $schoolSetting = $setting ?? SchoolSetting::current();

        if (! $schoolSetting) {
            throw new RuntimeException('Konfigurasi lokasi sekolah (school_settings) belum ditentukan.');
        }

        $distance = $this->calculateDistance(
            $lat,
            $lng,
            $schoolSetting->school_latitude,
            $schoolSetting->school_longitude
        );

        $isValid = $distance <= $schoolSetting->radius_meter;

        return [
            'is_valid' => $isValid,
            'distance' => $distance,
            'radius_meter' => $schoolSetting->radius_meter,
            'school_latitude' => $schoolSetting->school_latitude,
            'school_longitude' => $schoolSetting->school_longitude,
        ];
    }
}
