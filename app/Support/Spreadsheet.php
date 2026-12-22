<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class Spreadsheet
{
    /**
     * Read the first sheet into associative rows keyed by the (lower-cased) header row.
     *
     * @return list<array<string, string>>
     */
    public static function read(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->extension());
        $reader = in_array($extension, ['xlsx', 'xls'], true) ? new XlsxReader : new CsvReader;
        $reader->open($file->getRealPath());

        $headers = null;
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $values = array_map(fn ($v) => is_scalar($v) ? trim((string) $v) : '', $row->toArray());
                if ($headers === null) {
                    $headers = array_map(fn ($h) => strtolower(preg_replace('/^\xEF\xBB\xBF/', '', $h) ?? $h), $values);

                    continue;
                }
                if (implode('', $values) === '') {
                    continue;
                }
                $assoc = [];
                foreach ($headers as $i => $header) {
                    $assoc[$header] = $values[$i] ?? '';
                }
                $rows[] = $assoc;
            }
            break;
        }
        $reader->close();

        return $rows;
    }

    /**
     * @param  list<string>  $headers
     * @param  iterable<array<int, mixed>>  $rows
     */
    public static function download(string $baseName, string $format, array $headers, iterable $rows): BinaryFileResponse
    {
        $format = $format === 'xlsx' ? 'xlsx' : 'csv';
        $path = tempnam(sys_get_temp_dir(), 'lms').'.'.$format;
        $writer = $format === 'xlsx' ? new XlsxWriter : new CsvWriter;
        $writer->openToFile($path);
        $writer->addRow(Row::fromValues($headers));
        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues(array_map(fn ($v) => $v === null ? '' : $v, array_values($row))));
        }
        $writer->close();

        return response()->download($path, "{$baseName}.{$format}")->deleteFileAfterSend();
    }
}
