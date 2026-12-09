<?php

namespace App\Http\Controllers;

use App\Enums\WarrantyStatus;
use App\Http\Requests\WarrantyCheckRequest;
use App\Models\SerialNumber;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Public serial number verification. Only an exact SN match is returned and only
 * public product + warranty facts are exposed (no customer data, notes or other SNs).
 */
class WarrantyCheckController extends Controller
{
    public function show(Request $request): View
    {
        $this->seo();

        return view('pages.warranty', [
            'result' => null,
            'serial' => SerialNumber::normalize($request->query('sn')),
        ]);
    }

    public function check(WarrantyCheckRequest $request): View|Response
    {
        $serialInput = $request->validated('serial_number');

        $serial = SerialNumber::query()
            ->exact($serialInput)
            ->with(['warranty', 'product.category', 'product.specifications'])
            ->first();

        $result = $this->buildResult($serialInput, $serial);

        if ($request->ajax()) {
            return response()->view('pages.partials.warranty-result', ['result' => $result])
                ->header('Cache-Control', 'no-store, private')
                ->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $this->seo()->noindex();

        return view('pages.warranty', ['result' => $result, 'serial' => $serialInput]);
    }

    protected function buildResult(string $serialInput, ?SerialNumber $serial): array
    {
        if (! $serial || ! $serial->warranty) {
            return ['found' => false, 'serial' => $serialInput, 'status' => WarrantyStatus::Invalid];
        }

        $warranty = $serial->warranty;
        $product = $serial->product;

        return [
            'found' => true,
            'serial' => $serial->serial_number,
            'status' => $warranty->status(),
            'product' => $product,
            'warranty' => $warranty,
            'productVisible' => $product->isPublished(),
        ];
    }

    protected function seo()
    {
        return seo()->title('Product Warranty Verification – Check Huaiwen PC Serial Number')
            ->description('Verify your Huaiwen PC product specifications and warranty status online. Enter the serial number (SN) printed on your device label.')
            ->canonical(route('warranty.show'))
            ->breadcrumbs(['Warranty Check' => route('warranty.show')]);
    }
}
