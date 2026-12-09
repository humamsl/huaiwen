<?php

namespace App\Http\Controllers\Admin;

use App\Enums\WarrantyStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\SerialNumber;
use App\Models\WarrantyRecord;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $categories = ProductCategory::query()->ordered()->withCount('products')->get();

        $countBySlugLike = fn (string $needle) => $categories
            ->filter(fn ($c) => str_contains($c->slug, $needle))->sum('products_count');

        $warranty = [
            WarrantyStatus::Active->value => WarrantyRecord::active()->count(),
            WarrantyStatus::Pending->value => WarrantyRecord::pending()->count(),
            WarrantyStatus::Expired->value => WarrantyRecord::expired()->count(),
        ];

        $stats = [
            'products' => Product::count(),
            'published' => Product::published()->count(),
            'desktop' => $countBySlugLike('desktop'),
            'aio' => $countBySlugLike('all-in-one'),
            'serials' => SerialNumber::count(),
            'active' => $warranty['active'],
            'expired' => $warranty['expired'],
            'pending' => $warranty['pending'],
            'expiring_soon' => WarrantyRecord::active()
                ->whereDate('end_date', '<=', WarrantyRecord::today()->addDays(30)->toDateString())->count(),
        ];

        $topProducts = Product::query()->withCount('serialNumbers')
            ->orderByDesc('serial_numbers_count')->orderBy('name')->take(6)->get(['id', 'name', 'model_number']);

        // Registrations over the last 6 months.
        $months = collect(range(5, 0))->map(fn ($i) => now()->startOfMonth()->subMonths($i));
        $registrations = SerialNumber::query()
            ->where('created_at', '>=', $months->first())
            ->get(['created_at'])
            ->groupBy(fn ($s) => $s->created_at->format('Y-m'))
            ->map->count();

        $charts = [
            'categories' => [
                'type' => 'doughnut',
                'labels' => $categories->pluck('name'),
                'data' => $categories->pluck('products_count'),
            ],
            'warranty' => [
                'type' => 'doughnut',
                'labels' => collect(WarrantyStatus::recordStatuses())->map->label(),
                'data' => collect(WarrantyStatus::recordStatuses())->map(fn ($s) => $warranty[$s->value]),
                'colors' => collect(WarrantyStatus::recordStatuses())->map->chartColor(),
            ],
            'topProducts' => [
                'type' => 'bar',
                'horizontal' => true,
                'label' => 'Serial numbers',
                'labels' => $topProducts->map(fn ($p) => $p->model_number),
                'tooltips' => $topProducts->pluck('name'),
                'data' => $topProducts->pluck('serial_numbers_count'),
            ],
            'registrations' => [
                'type' => 'line',
                'label' => 'Registrations',
                'labels' => $months->map(fn ($m) => $m->format('M Y')),
                'data' => $months->map(fn ($m) => $registrations[$m->format('Y-m')] ?? 0),
            ],
        ];

        $recentSerials = SerialNumber::query()->with(['product', 'warranty'])->latest()->take(6)->get();
        $recentActivity = auth()->user()->can('logs.view')
            ? ActivityLog::query()->with('user')->latest('id')->take(6)->get()
            : collect();

        return view('admin.dashboard', compact('stats', 'charts', 'recentSerials', 'recentActivity'));
    }
}
