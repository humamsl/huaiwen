<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SpecificationAttributeRequest;
use App\Models\SpecificationAttribute;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SpecificationAttributeController extends Controller
{
    public function index(): View
    {
        $attributes = SpecificationAttribute::query()->ordered()->withCount('specifications')->get();

        return view('admin.specifications.index', compact('attributes'));
    }

    public function create(): View
    {
        return view('admin.specifications.form', ['attribute' => new SpecificationAttribute(['is_default' => true])]);
    }

    public function store(SpecificationAttributeRequest $request): RedirectResponse
    {
        SpecificationAttribute::create($request->validated());

        return redirect()->route('admin.specifications.index')->with('success', 'Specification attribute created.');
    }

    public function edit(SpecificationAttribute $specification): View
    {
        return view('admin.specifications.form', ['attribute' => $specification]);
    }

    public function update(SpecificationAttributeRequest $request, SpecificationAttribute $specification): RedirectResponse
    {
        $specification->update($request->validated());

        return redirect()->route('admin.specifications.index')->with('success', 'Specification attribute updated.');
    }

    public function destroy(SpecificationAttribute $specification): RedirectResponse
    {
        // Product specification rows keep their label/value (FK is set to null).
        $specification->delete();

        return redirect()->route('admin.specifications.index')->with('success', 'Specification attribute deleted. Existing product specifications were kept.');
    }
}
