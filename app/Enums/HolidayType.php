<?php

declare(strict_types=1);

namespace App\Enums;

enum HolidayType: string
{
    case Nasional = 'nasional';
    case Sekolah = 'sekolah';
    case CutiBersama = 'cuti_bersama';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Nasional => 'Libur Nasional',
            self::Sekolah => 'Libur Sekolah',
            self::CutiBersama => 'Cuti Bersama',
        };
    }
}
