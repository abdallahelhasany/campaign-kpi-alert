<?php

namespace App\Services\Metrics;

class CsvMetricParser
{
    public const MAX_ROWS = 5000;

    /**
     * Read a metrics CSV into rows keyed by their file line number.
     * Accepts comma or semicolon separated files, with or without a UTF-8 BOM.
     *
     * @return array<int, array<string, string|null>>
     *
     * @throws CsvFormatException
     */
    public function parse(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new CsvFormatException('The file could not be read.');
        }

        try {
            $first = fgets($handle);
            if ($first === false || trim($first) === '') {
                throw new CsvFormatException('The file is empty.');
            }

            $first = preg_replace('/^\xEF\xBB\xBF/', '', $first);
            $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
            $header = array_map(fn ($h) => strtolower(trim((string) $h)), str_getcsv($first, $delimiter, '"', ''));

            $missing = array_values(array_diff(MetricIngestor::COLUMNS, $header));
            if ($missing !== []) {
                throw new CsvFormatException('Missing columns: '.implode(', ', $missing).'. Expected: '.implode(', ', MetricIngestor::COLUMNS).'.');
            }

            $rows = [];
            $line = 1;

            while (($fields = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
                $line++;

                if ($fields === [null] || count(array_filter($fields, fn ($f) => trim((string) $f) !== '')) === 0) {
                    continue;
                }

                if (count($rows) >= self::MAX_ROWS) {
                    throw new CsvFormatException('Too many rows. The limit is '.self::MAX_ROWS.' per file.');
                }

                $row = [];
                foreach ($header as $i => $name) {
                    if (in_array($name, MetricIngestor::COLUMNS, true)) {
                        $row[$name] = $fields[$i] ?? null;
                    }
                }
                $rows[$line] = $row;
            }

            if ($rows === []) {
                throw new CsvFormatException('The file has a header but no data rows.');
            }

            return $rows;
        } finally {
            fclose($handle);
        }
    }
}
