<?php

namespace App\Support;

use App\Models\AuthenticityCode;

/**
 * Serial numbers printed on genuine products. Customers check one on the
 * storefront's Check Authenticity page; each check is counted, and a code
 * checked more than SAFE_SCANS times may have been copied onto a fake.
 * Staff add codes by importing a CSV in the admin (Catalog > Authenticity codes).
 */
class AuthenticityCodes
{
    public const SAFE_SCANS = 5;

    /** Letters and digits with at least one digit, so headings are skipped. */
    private const FORMAT = '/^(?=.*\d)[A-Z0-9]{4,32}$/';

    /** Upper case, without spaces, dashes or other marks. */
    public static function normalize(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
    }

    /**
     * Records a check of a code.
     *
     * @return array{status: 'authentic'|'warning'|'not-found', scans?: int, first_scanned_at?: string}
     */
    public function check(string $code): array
    {
        $record = AuthenticityCode::where('code', self::normalize($code))->first();

        if (! $record) {
            return ['status' => 'not-found'];
        }

        $now = now();
        $record->increment('scans', 1, [
            'first_scanned_at' => $record->first_scanned_at ?? $now,
            'last_scanned_at' => $now,
        ]);
        $record->refresh();

        return [
            'status' => $record->scans > self::SAFE_SCANS ? 'warning' : 'authentic',
            'scans' => $record->scans,
            'first_scanned_at' => $record->first_scanned_at->toIso8601String(),
        ];
    }

    /**
     * Adds the codes in a CSV file: every cell holding a code counts, so one
     * code per row and many per row both work. Codes already stored are kept
     * as they are, with their check counts.
     *
     * @return array{added: int, existing: int, skipped: int}
     */
    public function import(string $path, string $batch): array
    {
        $codes = [];
        $skipped = 0;
        $file = fopen($path, 'r');

        while (($row = fgetcsv($file, escape: '')) !== false) {
            foreach ($row as $cell) {
                $code = self::normalize((string) $cell);

                if ($code === '') {
                    continue;
                }

                if (preg_match(self::FORMAT, $code)) {
                    $codes[$code] = true;
                } else {
                    $skipped++;
                }
            }
        }

        fclose($file);

        $now = now();
        $added = 0;

        foreach (array_chunk(array_keys($codes), 1000) as $chunk) {
            $added += AuthenticityCode::insertOrIgnore(array_map(fn (string $code) => [
                'code' => $code,
                'batch' => $batch,
                'created_at' => $now,
                'updated_at' => $now,
            ], $chunk));
        }

        return ['added' => $added, 'existing' => count($codes) - $added, 'skipped' => $skipped];
    }
}
