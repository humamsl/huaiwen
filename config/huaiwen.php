<?php

return [
    // Public warranty / serial number lookup throttling (per IP).
    'warranty_rate_per_minute' => (int) env('WARRANTY_RATE_PER_MINUTE', 10),
    'warranty_rate_per_day' => (int) env('WARRANTY_RATE_PER_DAY', 200),

    // Uploaded product images are re-encoded to WebP with these bounds.
    'image_max_width' => 1600,
    'thumbnail_width' => 640,
    'image_quality' => 82,

    // Maximum rows accepted per serial number import file.
    'import_max_rows' => 5000,

    'products_per_page' => 12,
];
