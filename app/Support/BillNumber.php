<?php

namespace App\Support;

class BillNumber
{
    /**
     * Split a bill number "starting" value into its prefix, starting number and
     * zero-padding width.
     *
     * "AK003" => ["AK", 3, 3], "TYN" => ["TYN", 1, 4].
     *
     * @return array{0: string, 1: int, 2: int}
     */
    public static function parse(?string $starting): array
    {
        $starting = (string) $starting;

        if (preg_match('/^(.*?)(\d+)$/', $starting, $matches)) {
            return [$matches[1], (int) $matches[2], strlen($matches[2])];
        }

        return [$starting, 1, 4];
    }

    public static function format(string $prefix, int $width, int $number): string
    {
        return $prefix.str_pad((string) $number, $width, '0', STR_PAD_LEFT);
    }

    /**
     * Return the next bill number for a starting value without changing any
     * of the numbers that have already been stored.
     *
     * Existing numbers are only considered when they use the current
     * starting value's prefix. This means changing "TT003" to "TT008"
     * starts future sales at TT008 while the old TT003-TT005 invoices stay
     * exactly as they were.
     *
     * @param iterable<string|null> $existingNumbers
     */
    public static function next(?string $starting, iterable $existingNumbers): string
    {
        [$prefix, $startNumber, $width] = self::parse($starting);

        $maxNumber = 0;
        foreach ($existingNumbers as $existingNumber) {
            if ($existingNumber === null || ! str_starts_with($existingNumber, $prefix)) {
                continue;
            }

            if (preg_match('/(\d+)$/', $existingNumber, $matches)) {
                $maxNumber = max($maxNumber, (int) $matches[1]);
            }
        }

        $nextNumber = $maxNumber > 0
            ? max($startNumber, $maxNumber + 1)
            : $startNumber;

        return self::format($prefix, $width, $nextNumber);
    }

    /**
     * Rewrite a stored number created by the legacy scheme (the full
     * "starting" value used as a literal prefix plus a zero-padded counter,
     * e.g. "AK003001") into the current scheme ("AK003").
     *
     * Returns null when the stored value is not in legacy form.
     */
    public static function convert(string $billPrefix, string $stored): ?string
    {
        if ($billPrefix === '' || ! str_starts_with($stored, $billPrefix)) {
            return null;
        }

        $counter = substr($stored, strlen($billPrefix));

        if ($counter === '' || ! ctype_digit($counter)) {
            return null;
        }

        [$prefix, $start, $width] = self::parse($billPrefix);

        return self::format($prefix, $width, max($start, $start + (int) $counter - 1));
    }
}
