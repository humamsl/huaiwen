<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportSerialsRequest;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\SerialNumber;
use App\Services\SerialImportService;
use App\Services\SpreadsheetExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class ImportExportController extends Controller
{
    public function __construct(protected SpreadsheetExporter $exporter) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('data.import') || $request->user()->can('data.export'), 403);

        return view('admin.import-export.index', [
            'columns' => SerialImportService::COLUMNS,
            'products' => Product::query()->orderBy('name')->get(['id', 'name', 'model_number']),
            'report' => session('import_report'),
        ]);
    }

    public function importSerials(ImportSerialsRequest $request, SerialImportService $importer): RedirectResponse
    {
        $file = $request->file('file');

        try {
            $report = $importer->import(
                $file->getRealPath(),
                $file->getClientOriginalExtension(),
                $request->boolean('update_existing'),
                $request->user()->id,
            );
        } catch (RuntimeException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors(['file' => 'The file could not be read. Make sure it is a valid .xlsx or .csv file based on the template.']);
        }

        $report['filename'] = $file->getClientOriginalName();
        $message = sprintf('Import finished: %d imported, %d updated, %d failed.', $report['imported'], $report['updated'], count($report['failed']));

        return redirect()->route('admin.import-export.index')
            ->with('import_report', $report)
            ->with(count($report['failed']) ? 'warning' : 'success', $message);
    }

    public function template(string $format): BinaryFileResponse
    {
        $example = Product::query()->orderBy('id')->value('model_number') ?? 'HW-DT-001';

        return $this->exporter->download('serial-number-import-template', $format, array_keys(SerialImportService::COLUMNS), [
            ['HWEXAMPLE0001', $example, now()->toDateString(), 24, now()->toDateString(), 'Example Customer', 'Standard Warranty', 'Delete this example row'],
        ]);
    }

    public function exportSerials(Request $request): BinaryFileResponse
    {
        $filters = $request->validate([
            'format' => ['nullable', 'in:xlsx,csv'],
            'status' => ['nullable', 'in:active,expired,pending'],
            'product' => ['nullable', 'integer'],
        ]);

        $query = SerialNumber::query()
            ->with(['product.category', 'warranty'])
            ->when($filters['product'] ?? null, fn ($q, $p) => $q->where('product_id', $p))
            ->withWarrantyStatus($filters['status'] ?? null)
            ->orderBy('serial_number');

        $rows = (function () use ($query) {
            foreach ($query->lazy(500) as $s) {
                yield [
                    $s->serial_number,
                    $s->product->name,
                    $s->product->model_number,
                    $s->product->category?->name,
                    $s->warranty?->start_date?->toDateString(),
                    $s->warranty?->duration_months,
                    $s->warranty?->end_date?->toDateString(),
                    $s->warrantyStatus()->label(),
                    $s->warranty?->remainingDays(),
                    $s->warranty?->coverage,
                    $s->purchase_date?->toDateString(),
                    $s->customer_name,
                    $s->notes,
                    $s->created_at->toDateTimeString(),
                ];
            }
        })();

        ActivityLog::record('exported', 'Exported serial numbers'.(! empty($filters['status']) ? " ({$filters['status']})" : ''), properties: $filters ?: null);

        return $this->exporter->download('huaiwen-serial-numbers-'.now()->format('Ymd-His'), $filters['format'] ?? 'xlsx', [
            'Serial Number', 'Product', 'Model Number', 'Category', 'Warranty Start', 'Duration (Months)', 'Warranty End',
            'Status', 'Remaining Days', 'Coverage', 'Purchase Date', 'Customer Name', 'Internal Notes', 'Registered At',
        ], $rows);
    }

    public function exportProducts(Request $request): BinaryFileResponse
    {
        $format = $request->validate(['format' => ['nullable', 'in:xlsx,csv']])['format'] ?? 'xlsx';

        $rows = Product::query()->with(['category', 'specifications'])->withCount('serialNumbers')->orderBy('name')->get()
            ->map(fn (Product $p) => [
                $p->name, $p->model_number, $p->category->name, $p->status->label(), $p->is_featured ? 'Yes' : 'No',
                $p->default_warranty_months, $p->serial_numbers_count, $p->short_description,
                $p->specifications->map(fn ($s) => "{$s->label}: {$s->value}")->implode(' | '),
                $p->url(),
            ]);

        ActivityLog::record('exported', 'Exported products');

        return $this->exporter->download('huaiwen-products-'.now()->format('Ymd-His'), $format, [
            'Product Name', 'Model Number', 'Category', 'Status', 'Featured', 'Default Warranty (Months)',
            'Registered SNs', 'Short Description', 'Specifications', 'URL',
        ], $rows);
    }
}
