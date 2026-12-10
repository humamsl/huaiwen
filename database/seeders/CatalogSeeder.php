<?php

namespace Database\Seeders;

use App\Models\ProductCategory;
use App\Models\SpecificationAttribute;
use Illuminate\Database\Seeder;

/** Base catalog structure: product categories + specification attributes. */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['slug' => 'desktop-pc', 'name' => 'Desktop PC', 'icon' => 'pc-case', 'sort_order' => 1,
                'tagline' => 'Performance towers for work and creativity',
                'description' => 'Huaiwen desktop PCs combine dependable performance, easy serviceability and efficient cooling for offices, education and professional workloads.',
                'meta_title' => 'Huaiwen Desktop PC – Reliable Desktop Computers',
                'meta_description' => 'Explore Huaiwen Desktop PC models with detailed specifications, built for productivity, reliability and long-term business use.'],
            ['slug' => 'all-in-one-pc', 'name' => 'All-in-One PC', 'icon' => 'monitor', 'sort_order' => 2,
                'tagline' => 'Space-saving computing with a stunning display',
                'description' => 'Huaiwen All-in-One PCs integrate the computer and display into one elegant design – ideal for clean workspaces, front offices and classrooms.',
                'meta_title' => 'Huaiwen All in One PC – Elegant AIO Computers',
                'meta_description' => 'Discover Huaiwen All-in-One PC models: integrated displays, clean design and dependable performance for modern workspaces.'],
            ['slug' => 'accessories', 'name' => 'Accessories', 'icon' => 'keyboard', 'sort_order' => 3,
                'tagline' => 'Keyboards, webcams and essentials for your setup',
                'description' => 'Complete your workspace with accessories from Huaiwen PC – RGB gaming keyboards, keyboard and mouse combos, webcams, USB hubs and mouse pads.',
                'meta_title' => 'Huaiwen PC Accessories – Keyboards, Webcams & More',
                'meta_description' => 'Shop Huaiwen PC accessories: RGB gaming keyboards, keyboard and mouse combos, Full HD webcams, USB hubs and mouse pads for your desktop or all-in-one PC.'],
        ];
        foreach ($categories as $c) {
            ProductCategory::updateOrCreate(['slug' => $c['slug']], $c + ['is_active' => true]);
        }

        $attributes = [
            ['Processor', 'Performance', 'e.g. Intel Core i5-13400', true],
            ['Memory (RAM)', 'Performance', 'e.g. 16GB DDR4 3200MHz', true],
            ['Storage', 'Performance', 'e.g. 512GB NVMe SSD', true],
            ['Graphics', 'Performance', 'e.g. Intel UHD Graphics 730', true],
            ['Display', 'Display', 'e.g. 23.8" FHD IPS (1920×1080)', true],
            ['Operating System', 'Software', 'e.g. Windows 11 Pro', true],
            ['Connectivity', 'Connectivity', 'e.g. Wi-Fi 6, Bluetooth 5.2, Gigabit LAN', true],
            ['Power Supply', 'Power', 'e.g. 300W 80+ Bronze', true],
            ['Ports', 'Connectivity', 'e.g. 4× USB 3.2, 2× USB 2.0, HDMI, DisplayPort', false],
            ['Camera', 'Display', 'e.g. 5MP webcam with privacy shutter', false],
            ['Audio', 'Multimedia', 'e.g. 2× 3W stereo speakers', false],
            ['Dimensions', 'Physical', 'e.g. 290 × 160 × 360 mm', false],
            ['Weight', 'Physical', 'e.g. 5.2 kg', false],
            ['Included Accessories', 'Physical', 'e.g. USB keyboard and mouse', false],
        ];
        foreach ($attributes as $i => [$name, $group, $placeholder, $default]) {
            SpecificationAttribute::updateOrCreate(['name' => $name], [
                'group' => $group, 'placeholder' => $placeholder, 'is_default' => $default, 'sort_order' => $i + 1,
            ]);
        }
    }
}
