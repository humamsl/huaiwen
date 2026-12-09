<?php

namespace App\Services;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Writes rows to a temporary XLSX / CSV file and returns a download response.
 */
class SpreadsheetExporter
{
    /**
     * @param  array<int, string>  $headings
     * @param  iterable<array<int, mixed>>  $rows
     */
    public function download(string $filename, string $format, array $headings, iterable $rows): BinaryFileResponse
    {
        $format = $format === 'csv' ? 'csv' : 'xlsx';
        $path = tempnam(sys_get_temp_dir(), 'hwx').'.'.$format;

        $writer = $format === 'csv' ? new CsvWriter : new XlsxWriter;
        $writer->openToFile($path);

        $headerStyle = (new Style)->withFontBold(true)->withBackgroundColor('0B1F3A')->withFontColor('FFFFFF');
        $writer->addRow($format === 'csv' ? Row::fromValues($headings) : Row::fromValuesWithStyle($headings, $headerStyle));

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues(array_map(fn ($v) => $this->safeCell($v), $row)));
        }
        $writer->close();

        return response()->download($path, $filename.'.'.$format)->deleteFileAfterSend();
    }

    /** Neutralise spreadsheet formula injection (CSV injection). */
    protected function safeCell(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value ?? '';
    }
}
