<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WarrantyStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\SerialNumber;
use App\Models\WarrantyRecord;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WarrantyController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:active,expired,pending'],
            'product' => ['nullable', 'integer'],
            'date_field' => ['nullable', 'in:start_date,end_date'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $dateField = $filters['date_field'] ?? 'end_date';

        $records = WarrantyRecord::query()
            ->select('warranty_records.*')
            ->join('serial_numbers', 'serial_numbers.id', '=', 'warranty_records.serial_number_id')
            ->with(['serialNumber.product'])
            ->status($filters['status'] ?? null)
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where('serial_numbers.serial_number', 'like', '%'.addcslashes($term, '%_\\').'%'))
            ->when($filters['product'] ?? null, fn ($q, $p) => $q->where('serial_numbers.product_id', $p))
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate("warranty_records.{$dateField}", '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate("warranty_records.{$dateField}", '<=', $d))
            ->orderBy('warranty_records.end_date')
            ->paginate(20)
            ->withQueryString();

        $counts = [
            'all' => WarrantyRecord::count(),
            'active' => WarrantyRecord::active()->count(),
            'pending' => WarrantyRecord::pending()->count(),
            'expired' => WarrantyRecord::expired()->count(),
        ];

        $products = Product::query()->orderBy('name')->get(['id', 'name', 'model_number']);

        return view('admin.warranties.index', compact('records', 'counts', 'products', 'filters'));
    }

    public function show(SerialNumber $serialNumber): View
    {
        $serialNumber->load(['product.category', 'product.specifications', 'warranty', 'creator']);
        abort_unless($serialNumber->warranty, 404);

        return view('admin.warranties.show', [
            'serial' => $serialNumber,
            'warranty' => $serialNumber->warranty,
            'status' => $serialNumber->warranty->status(),
            'statuses' => WarrantyStatus::recordStatuses(),
        ]);
    }
}
