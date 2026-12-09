<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\SerialNumber;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Validator;
use OpenSpout\Reader\CSV\Options;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use RuntimeException;
use Throwable;

/**
 * Bulk import of serial numbers + warranty data from XLSX / CSV.
 * Each row is validated individually; a report of imported and failed rows is returned.
 */
class SerialImportService
{
    public const COLUMNS = [
        'serial_number' => 'Required. Unique serial number (letters, numbers, - _ / .)',
        'model_number' => 'Required. Must match an existing product model number',
        'warranty_start_date' => 'Required. Format YYYY-MM-DD (e.g. 2026-01-01)',
        'warranty_duration_months' => 'Optional. Months (1–120). Defaults to the product warranty',
        'purchase_date' => 'Optional. Format YYYY-MM-DD',
        'customer_name' => 'Optional. Private – never shown publicly',
        'coverage' => 'Optional. e.g. Standard Warranty',
        'notes' => 'Optional. Internal notes – never shown publicly',
    ];

    protected const ALIASES = [
        'sn' => 'serial_number', 'serial' => 'serial_number', 'serial_no' => 'serial_number',
        'model' => 'model_number', 'model_no' => 'model_number',
        'start_date' => 'warranty_start_date', 'warranty_start' => 'warranty_start_date',
        'duration' => 'warranty_duration_months', 'warranty_months' => 'warranty_duration_months',
        'warranty_duration' => 'warranty_duration_months', 'months' => 'warranty_duration_months',
        'customer' => 'customer_name',
    ];

    public function __construct(protected SerialNumberService $serials) {}

    /**
     * @return array{total: int, imported: int, updated: int, failed: array<int, array{row: int, serial: string, errors: array<int, string>}>}
     */
    public function import(string $path, string $extension, bool $updateExisting = false, ?int $userId = null): array
    {
        $rows = $this->readRows($path, strtolower($extension));

        $report = ['total' => count($rows), 'imported' => 0, 'updated' => 0, 'failed' => []];
        if ($rows === []) {
            return $report;
        }

        $products = Product::query()->get(['id', 'model_number', 'default_warranty_months'])
            ->keyBy(fn ($p) => strtoupper($p->model_number));

        $serialsInFile = array_map(fn ($r) => SerialNumber::normalize($r['data']['serial_number'] ?? ''), $rows);
        $existing = SerialNumber::query()->whereIn('serial_number', array_filter(array_unique($serialsInFile)))
            ->with('warranty')->get()->keyBy('serial_number');

        $seen = [];

        // Per-row model events are suppressed; a single summary entry is logged instead.
        Model::withoutEvents(function () use ($rows, $products, $existing, $updateExisting, $userId, &$seen, &$report) {
            foreach ($rows as $row) {
                $data = $row['data'];
                $serial = SerialNumber::normalize($data['serial_number'] ?? '');
                $data['serial_number'] = $serial;
                $data['warranty_start_date'] = $this->parseDate($data['warranty_start_date'] ?? null);
                $data['purchase_date'] = $this->parseDate($data['purchase_date'] ?? null);

                $errors = $this->validateRow($data);
                $product = $products->get(strtoupper(trim((string) ($data['model_number'] ?? ''))));

                if (! $errors && ! $product) {
                    $errors[] = "Model number \"{$data['model_number']}\" does not match any product.";
                }
                if ($serial !== '' && isset($seen[$serial])) {
                    $errors[] = "Duplicate serial number in file (first seen on row {$seen[$serial]}).";
                }
                $isExisting = $existing->has($serial);
                if ($isExisting && ! $updateExisting) {
                    $errors[] = 'Serial number already registered.';
                }

                if ($errors) {
                    $report['failed'][] = ['row' => $row['line'], 'serial' => $serial ?: '—', 'errors' => $errors];
                    if ($serial !== '') {
                        $seen[$serial] ??= $row['line'];
                    }

                    continue;
                }

                $seen[$serial] = $row['line'];
                $payload = [
                    'serial_number' => $serial,
                    'product_id' => $product->id,
                    'warranty_start_date' => $data['warranty_start_date'],
                    'warranty_duration_months' => (int) ($data['warranty_duration_months'] ?: $product->default_warranty_months),
                    'customer_name' => $data['customer_name'] ?: null,
                    'purchase_date' => $data['purchase_date'] ?: null,
                    'coverage' => $data['coverage'] ?: null,
                    'notes' => $data['notes'] ?: null,
                ];

                try {
                    if ($isExisting) {
                        $this->serials->update($existing->get($serial), $payload);
                        $report['updated']++;
                    } else {
                        $this->serials->create($payload, $userId);
                        $report['imported']++;
                    }
                } catch (Throwable $e) {
                    report($e);
                    $report['failed'][] = ['row' => $row['line'], 'serial' => $serial, 'errors' => ['Could not be saved (database error).']];
                }
            }
        });

        ActivityLog::record('imported', sprintf(
            'Imported serial numbers: %d new, %d updated, %d failed (of %d rows)',
            $report['imported'], $report['updated'], count($report['failed']), $report['total'],
        ), properties: ['failed_rows' => array_slice(array_column($report['failed'], 'row'), 0, 100)]);

        return $report;
    }

    protected function validateRow(array $data): array
    {
        $validator = Validator::make($data, [
            'serial_number' => ['required', 'string', 'min:4', 'max:64', 'regex:/^[A-Z0-9\-_\/.]+$/'],
            'model_number' => ['required', 'string', 'max:60'],
            'warranty_start_date' => ['required', 'date_format:Y-m-d'],
            'warranty_duration_months' => ['nullable', 'integer', 'min:1', 'max:120'],
            'purchase_date' => ['nullable', 'date_format:Y-m-d'],
            'customer_name' => ['nullable', 'string', 'max:150'],
            'coverage' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'serial_number.regex' => 'Serial number may only contain letters, numbers, dashes, underscores, slashes and dots.',
            'warranty_start_date.required' => 'Warranty start date is missing or not a valid date (use YYYY-MM-DD).',
            'warranty_start_date.date_format' => 'Warranty start date is not a valid date (use YYYY-MM-DD).',
            'purchase_date.date_format' => 'Purchase date is not a valid date (use YYYY-MM-DD).',
        ]);

        return $validator->errors()->all();
    }

    /** @return array<int, array{line: int, data: array<string, mixed>}> */
    protected function readRows(string $path, string $extension): array
    {
        $reader = match ($extension) {
            'xlsx' => new XlsxReader,
            'csv', 'txt' => new CsvReader(new Options(FIELD_DELIMITER: $this->detectDelimiter($path))),
            default => throw new RuntimeException('Unsupported file type. Please upload an .xlsx or .csv file.'),
        };

        $reader->open($path);
        $rows = [];
        $map = null;
        $line = 0;
        $max = (int) config('huaiwen.import_max_rows', 5000);

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $line++;
                    $values = $row->toArray();
                    if ($this->isBlank($values)) {
                        continue;
                    }

                    if ($map === null) {
                        $map = $this->mapHeader($values);

                        continue;
                    }

                    if (count($rows) >= $max) {
                        throw new RuntimeException("The file exceeds the maximum of {$max} data rows per import.");
                    }

                    $data = array_fill_keys(array_keys(self::COLUMNS), null);
                    foreach ($map as $index => $column) {
                        $value = $values[$index] ?? null;
                        $data[$column] = is_string($value) ? trim($value) : $value;
                    }
                    $rows[] = ['line' => $line, 'data' => $data];
                }
                break; // first sheet only
            }
        } finally {
            $reader->close();
        }

        if ($map === null) {
            throw new RuntimeException('The file is empty.');
        }

        return $rows;
    }

    protected function mapHeader(array $values): array
    {
        $map = [];
        foreach ($values as $i => $heading) {
            $key = str((string) $heading)->lower()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->toString();
            $key = self::ALIASES[$key] ?? $key;
            if (array_key_exists($key, self::COLUMNS)) {
                $map[$i] = $key;
            }
        }

        $missing = array_diff(['serial_number', 'model_number', 'warranty_start_date'], $map);
        if ($missing) {
            throw new RuntimeException('Missing required column(s): '.implode(', ', $missing).'. Please use the import template.');
        }

        return $map;
    }

    /** Accepts real dates, Excel serial numbers and common text formats; returns Y-m-d or the raw invalid value. */
    protected function parseDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if ($value instanceof DateTimeInterface) {
            return CarbonImmutable::instance($value)->toDateString();
        }
        if (is_numeric($value) && (float) $value > 20000 && (float) $value < 80000) {
            return CarbonImmutable::create(1899, 12, 30)->addDays((int) $value)->toDateString();
        }

        $value = trim((string) $value);
        foreach (['Y-m-d', 'Y/m/d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'Y-m-d H:i:s'] as $format) {
            try {
                $date = CarbonImmutable::createFromFormat('!'.$format, $value);
            } catch (Throwable) {
                $date = null;
            }
            if ($date && $date->format($format) === $value) {
                return $date->toDateString();
            }
        }

        return $value; // left as-is so validation reports it
    }

    protected function isBlank(array $values): bool
    {
        foreach ($values as $v) {
            if ($v !== null && trim((string) ($v instanceof DateTimeInterface ? 'x' : $v)) !== '') {
                return false;
            }
        }

        return true;
    }

    protected function detectDelimiter(string $path): string
    {
        $first = (string) fgets(fopen($path, 'r'));

        return substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
    }
}
