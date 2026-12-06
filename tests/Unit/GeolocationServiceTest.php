<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Models\SchoolSetting;
use App\Services\GeolocationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class GeolocationServiceTest extends TestCase
{
    use RefreshDatabase;

    private GeolocationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new GeolocationService;
    }

    public function test_calculate_distance_returns_zero_for_identical_coordinates(): void
    {
        $lat = -6.200000;
        $lng = 106.816667;

        $distance = $this->service->calculateDistance($lat, $lng, $lat, $lng);

        $this->assertEquals(0.0, $distance);
    }

    public function test_calculate_distance_matches_haversine_approximation(): void
    {
        // Titik A: Monas (-6.175392, 106.827153)
        // Titik B: Bundaran HI (-6.194957, 106.823118)
        // Jarak riil garis lurus sekitar ~2220 meter
        $distance = $this->service->calculateDistance(-6.175392, 106.827153, -6.194957, 106.823118);

        $this->assertGreaterThan(2100, $distance);
        $this->assertLessThan(2300, $distance);
    }

    public function test_is_within_radius_returns_true_when_inside_range(): void
    {
        $setting = SchoolSetting::create([
            'school_latitude' => -6.20000000,
            'school_longitude' => 106.81666667,
            'radius_meter' => 50,
            'work_start_time' => '06:30:00',
            'late_threshold' => '07:15:00',
            'work_end_time' => '15:00:00',
        ]);

        // Perangkat berjarak ~15 meter dari pusat sekolah
        $deviceLat = -6.20010000;
        $deviceLng = 106.81666667;

        $result = $this->service->isWithinRadius($deviceLat, $deviceLng, $setting);

        $this->assertTrue($result['is_valid']);
        $this->assertLessThanOrEqual(50.0, $result['distance']);
        $this->assertEquals(50, $result['radius_meter']);
        $this->assertEquals(-6.20000000, $result['school_latitude']);
        $this->assertEquals(106.81666667, $result['school_longitude']);
    }

    public function test_is_within_radius_returns_false_when_outside_range(): void
    {
        $setting = SchoolSetting::create([
            'school_latitude' => -6.20000000,
            'school_longitude' => 106.81666667,
            'radius_meter' => 50,
            'work_start_time' => '06:30:00',
            'late_threshold' => '07:15:00',
            'work_end_time' => '15:00:00',
        ]);

        // Perangkat berjarak ~500 meter dari pusat sekolah
        $deviceLat = -6.20500000;
        $deviceLng = 106.81666667;

        $result = $this->service->isWithinRadius($deviceLat, $deviceLng, $setting);

        $this->assertFalse($result['is_valid']);
        $this->assertGreaterThan(50.0, $result['distance']);
    }

    public function test_is_within_radius_throws_exception_if_settings_missing(): void
    {
        $this->expectException(RuntimeException::class);

        $this->service->isWithinRadius(-6.200000, 106.816667);
    }
}
