<?php

namespace App\Services;

use App\Models\Barangay;
use App\Models\Farmer;

class RsbsaNumberGenerator
{
    public const REGION = '07';
    public const PROVINCE = '12';
    public const MUNICIPALITY = '12';
    public const DEFAULT_BARANGAY = '007'; // El Salvador (Brgy 7)

    /**
     * Generate the next sequential RSBSA number matching the Carmen, Bohol format:
     * 07-12-12-BBB-SSSSSS
     */
    public static function generate(?int $barangayId = null): string
    {
        $barangayCode = self::resolveBarangayCode($barangayId);
        $nextSequence = self::nextSequence();

        return sprintf(
            '%s-%s-%s-%s-%s',
            self::REGION,
            self::PROVINCE,
            self::MUNICIPALITY,
            $barangayCode,
            $nextSequence
        );
    }

    /**
     * Resolve the 3-digit barangay code from barangay ID or fallback.
     */
    public static function resolveBarangayCode(?int $barangayId = null): string
    {
        if (! $barangayId) {
            return self::DEFAULT_BARANGAY;
        }

        $barangay = Barangay::find($barangayId);
        if ($barangay) {
            $name = trim($barangay->name);
            if (strcasecmp($name, 'Nueva Vida Norte') === 0) {
                return '022';
            }
            if (strcasecmp($name, 'Nueva Vida Sur') === 0) {
                return '021';
            }
        }

        return sprintf('%03d', min(max($barangayId, 1), 999));
    }

    /**
     * Calculate the next 6-digit zero-padded sequence number based on existing records.
     */
    public static function nextSequence(): string
    {
        $highest = 0;

        $numbers = Farmer::withTrashed()
            ->whereNotNull('rsbsa_number')
            ->pluck('rsbsa_number');

        foreach ($numbers as $number) {
            if (preg_match('/-(\d{6})$/', (string) $number, $matches)) {
                $seq = (int) $matches[1];
                if ($seq > $highest) {
                    $highest = $seq;
                }
            }
        }

        return sprintf('%06d', $highest + 1);
    }
}
