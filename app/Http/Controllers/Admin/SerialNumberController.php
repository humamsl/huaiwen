<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WarrantyStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SerialNumberRequest;
use App\Models\Product;
use App\Models\SerialNumber;
use App\Services\SerialNumberService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SerialNumberController extends Controller
{
    public function __construct(protected SerialNumberService $service) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'product' => ['nullable', 'integer'],
            'status' => ['nullable', 'in:active,expired,pending'],
        ]);

        $serials = SerialNumber::query()
            ->with(['product', 'warranty'])
            ->search($filters['q'] ?? null)
            ->when($filters['product'] ?? null, fn ($q, $p) => $q->where('product_id', $p))
            ->withWarrantyStatus($filters['status'] ?? null)
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $products = Product::query()->orderBy('name')->get(['id', 'name', 'model_number']);

        return view('admin.serials.index', compact('serials', 'products', 'filters'));
    }

    public function create(Request $request): View
    {
        $serial = new SerialNumber(['product_id' => $request->integer('product') ?: null]);

        return $this->form($serial);
    }

    public function store(SerialNumberRequest $request): RedirectResponse
    {
        $serial = $this->service->create($request->validated(), $request->user()->id);

        if ($request->boolean('add_another')) {
            return redirect()->route('admin.serial-numbers.create', ['product' => $serial->product_id])
                ->with('success', "Serial number {$serial->serial_number} registered.");
        }

        return redirect()->route('admin.serial-numbers.show', $serial)->with('success', 'Serial number registered successfully.');
    }

    public function show(SerialNumber $serialNumber): View
    {
        $serialNumber->load(['product.category', 'warranty', 'creator']);

        return view('admin.serials.show', ['serial' => $serialNumber]);
    }

    public function edit(SerialNumber $serialNumber): View
    {
        return $this->form($serialNumber->load('warranty'));
    }

    public function update(SerialNumberRequest $request, SerialNumber $serialNumber): RedirectResponse
    {
        $this->service->update($serialNumber, $request->validated());

        return redirect()->route('admin.serial-numbers.show', $serialNumber)->with('success', 'Serial number updated.');
    }

    public function destroy(SerialNumber $serialNumber): RedirectResponse
    {
        $serialNumber->delete();

        return redirect()->route('admin.serial-numbers.index')->with('success', "Serial number {$serialNumber->serial_number} deleted.");
    }

    protected function form(SerialNumber $serial): View
    {
        $products = Product::query()->orderBy('name')->get(['id', 'name', 'model_number', 'default_warranty_months']);

        return view('admin.serials.form', [
            'serial' => $serial,
            'products' => $products,
            'statuses' => WarrantyStatus::recordStatuses(),
        ]);
    }
}
