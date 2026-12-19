<?php

declare(strict_types=1);

namespace App\Modules\Vehicles;

/**
 * Reads fill-ups from a CSV export. The columns are guessed from their headers, so that
 * exports from other apps mostly work as they are.
 *
 * @phpstan-type Mapping array<string, int|null>
 * @phpstan-type Row array{line: int, cells: list<string>}
 * @phpstan-type Entry array{date: string, odometer_km: int, litres: string, amount_cents: int, is_full: bool, missed_previous: bool, fuel_grade_id: null, station: string|null, notes: string|null}
 */
final class FuelCsv
{
    public const array FIELDS = ['date', 'odometer', 'litres', 'total', 'price_per_litre', 'full', 'missed', 'station', 'notes'];

    public const array DATE_FORMATS = ['ymd', 'dmy', 'mdy'];

    /** Lower case, without anything in brackets. The first name that matches a header wins. */
    private const array NAMES = [
        'date' => ['date', 'datum', 'data', 'fecha'],
        'odometer' => ['odometer', 'odo', 'odometer reading', 'mileage', 'kilometerstand', 'km stand', 'kmstand', 'tellerstand', 'km'],
        'litres' => ['litres', 'liters', 'liter', 'volume', 'quantity', 'fuel', 'aantal liter'],
        'total' => ['total cost', 'total price', 'total', 'amount', 'cost', 'price', 'bedrag', 'totaalbedrag'],
        'price_per_litre' => ['price / l', 'price/l', 'price per litre', 'price per liter', 'volumeprice', 'literprijs', 'prijs per liter'],
        'full' => ['full', 'full tank', 'volgetankt', 'volle tank'],
        'missed' => ['missed', 'missed fill-up', 'missed previous'],
        'station' => ['station', 'gas station', 'fuel station', 'tankstation', 'city', 'location', 'place'],
        'notes' => ['notes', 'note', 'comment', 'comments', 'remarks', 'opmerking', 'notitie'],
    ];

    /**
     * The header row and the rows below it. Some apps put several tables in one file, so
     * the header is the first row that names a date, an odometer and a volume.
     *
     * @return array{headers: list<string>, rows: list<Row>}
     */
    public static function read(string $content): array
    {
        if (str_starts_with($content, "\xFF\xFE") || str_starts_with($content, "\xFE\xFF")) {
            $content = (string) mb_convert_encoding($content, 'UTF-8', 'UTF-16');
        } elseif (! mb_check_encoding($content, 'UTF-8')) {
            $content = (string) mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $fallback = ['headers' => [], 'rows' => []];

        foreach ([',', ';', "\t"] as $delimiter) {
            $lines = self::lines($content, $delimiter);

            foreach ($lines as $index => $line) {
                $mapping = self::guess($line['cells']);

                if ($mapping['date'] !== null && $mapping['odometer'] !== null && $mapping['litres'] !== null) {
                    return ['headers' => $line['cells'], 'rows' => self::table($lines, $index + 1)];
                }
            }

            // Unknown headers: keep the reading that splits the first row best, so it can be mapped by hand.
            if ($lines !== [] && count($lines[0]['cells']) > count($fallback['headers'])) {
                $fallback = ['headers' => $lines[0]['cells'], 'rows' => self::table($lines, 1)];
            }
        }

        return $fallback;
    }

    /**
     * @param  list<string>  $headers
     * @return Mapping
     */
    public static function guess(array $headers): array
    {
        $names = array_map(fn (string $header): string => trim(mb_strtolower((string) preg_replace('/\(.*?\)/', '', $header))), $headers);
        $mapping = [];

        foreach (self::NAMES as $field => $candidates) {
            $mapping[$field] = null;

            foreach ($candidates as $candidate) {
                $column = array_search($candidate, $names, true);

                if ($column !== false) {
                    $mapping[$field] = $column;
                    break;
                }
            }
        }

        return $mapping;
    }

    /**
     * Day first unless the file says otherwise.
     *
     * @param  list<Row>  $rows
     */
    public static function guessDateFormat(array $rows, ?int $column): string
    {
        foreach ($rows as $row) {
            $parts = self::dateParts($row['cells'][$column ?? -1] ?? '');

            if ($parts === null) {
                continue;
            }

            if (strlen($parts[0]) === 4) {
                return 'ymd';
            }

            if ((int) $parts[1] > 12) {
                return 'mdy';
            }

            if ((int) $parts[0] > 12) {
                return 'dmy';
            }
        }

        return 'dmy';
    }

    /**
     * @param  list<string>  $cells
     * @param  Mapping  $mapping
     * @return Entry|string the fill-up, or the name of the first field that cannot be read
     */
    public static function entry(array $cells, array $mapping, string $dateFormat): array|string
    {
        $value = fn (string $field): string => trim($cells[$mapping[$field] ?? -1] ?? '');

        $date = self::date($value('date'), $dateFormat);

        if ($date === null) {
            return 'date';
        }

        $odometer = self::kilometres($value('odometer'));

        if ($odometer === null || $odometer > 9_999_999) {
            return 'odometer';
        }

        $millilitres = self::thousandths($value('litres'));

        if ($millilitres === null || $millilitres === 0 || $millilitres > 9_999_000) {
            return 'litres';
        }

        $total = self::thousandths($value('total'));
        $price = self::thousandths($value('price_per_litre'));
        $cents = match (true) {
            $total !== null => intdiv($total + 5, 10),
            $price !== null => intdiv($price * $millilitres + 5_000, 10_000),
            default => null,
        };

        if ($cents === null || $cents > 99_999_999) {
            return 'total';
        }

        $station = mb_substr($value('station'), 0, 100);
        $notes = mb_substr($value('notes'), 0, 5000);

        return [
            'date' => $date,
            'odometer_km' => $odometer,
            'litres' => sprintf('%d.%03d', intdiv($millilitres, 1000), $millilitres % 1000),
            'amount_cents' => $cents,
            'is_full' => ! in_array(mb_strtolower($value('full')), ['0', 'no', 'false', 'nee', 'partial'], true),
            'missed_previous' => in_array(mb_strtolower($value('missed')), ['1', 'yes', 'true', 'ja'], true),
            'fuel_grade_id' => null,
            'station' => $station === '' ? null : $station,
            'notes' => $notes === '' ? null : $notes,
        ];
    }

    /**
     * @return list<Row>
     */
    private static function lines(string $content, string $delimiter): array
    {
        $stream = fopen('php://temp', 'r+');
        assert($stream !== false);
        fwrite($stream, $content);
        rewind($stream);

        $lines = [];
        $number = 0;

        while (($cells = fgetcsv($stream, null, $delimiter, '"', '')) !== false) {
            $number++;
            $lines[] = ['line' => $number, 'cells' => array_map(fn (?string $cell): string => trim((string) $cell), $cells)];
        }

        fclose($stream);

        return $lines;
    }

    /**
     * A table ends at an empty line or at the next "## Section".
     *
     * @param  list<Row>  $lines
     * @return list<Row>
     */
    private static function table(array $lines, int $from): array
    {
        $rows = [];

        foreach (array_slice($lines, $from) as $line) {
            if (implode('', $line['cells']) === '' || str_starts_with($line['cells'][0], '##')) {
                break;
            }

            $rows[] = $line;
        }

        return $rows;
    }

    /**
     * @return array{string, string, string}|null
     */
    private static function dateParts(string $value): ?array
    {
        return preg_match('/^(\d{1,4})[-\/.](\d{1,2})[-\/.](\d{1,4})(?:$|[ T,])/', trim($value), $match) === 1
            ? [$match[1], $match[2], $match[3]]
            : null;
    }

    private static function date(string $value, string $format): ?string
    {
        $parts = self::dateParts($value);

        if ($parts === null) {
            return null;
        }

        [$year, $month, $day] = match (true) {
            strlen($parts[0]) === 4 => $parts,
            $format === 'mdy' => [$parts[2], $parts[0], $parts[1]],
            default => [$parts[2], $parts[1], $parts[0]],
        };
        $year = (int) $year + (strlen($year) === 2 ? 2000 : 0);

        return $year >= 1900 && checkdate((int) $month, (int) $day, $year)
            ? sprintf('%04d-%02d-%02d', $year, $month, $day)
            : null;
    }

    private static function kilometres(string $value): ?int
    {
        $value = (string) preg_replace('/[\s\x{00A0}]|km/iu', '', $value);

        // 123.456 is a hundred thousand kilometres, not a hundred and something.
        if (preg_match('/^\d{1,3}([.,]\d{3})+$/', $value) === 1) {
            return (int) str_replace(['.', ','], '', $value);
        }

        $thousandths = self::thousandths($value);

        return $thousandths === null ? null : intdiv($thousandths + 500, 1000);
    }

    /** "1.234,5", "1,234.5" and "€ 12,50" alike, as an integer number of thousandths. */
    private static function thousandths(string $value): ?int
    {
        $value = (string) preg_replace('/[^\d.,-]/', '', $value);

        if (preg_match('/^\d[\d.,]*$/', $value) !== 1) {
            return null;
        }

        $last = max((int) strrpos($value, '.'), (int) strrpos($value, ','));
        $separators = substr_count($value, '.') + substr_count($value, ',');
        $grouping = $separators > 1 && (substr_count($value, '.') === 0 || substr_count($value, ',') === 0);
        $decimals = $separators === 0 || $grouping ? '' : substr($value, $last + 1);
        $whole = str_replace(['.', ','], '', $decimals === '' ? $value : substr($value, 0, $last));

        if (strlen($whole) > 9) {
            return null;
        }

        return (int) $whole * 1000 + (int) str_pad(substr($decimals, 0, 3), 3, '0') + (($decimals[3] ?? '0') >= '5' ? 1 : 0);
    }
}
