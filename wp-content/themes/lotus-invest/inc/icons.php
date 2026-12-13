<?php
/** Inner SVG shapes for the amenity and service icons. */
function li_shapes() {
    return [
        'garage' => '<path d="M5 16v-4l2-5h10l2 5v4zM5 12h14M7 16v3M17 16v3"/><path d="M8.5 14h.01M15.5 14h.01"/>',
        'camera' => '<path d="m3 8 13-4 2 6-13 4zM18 7l3-1 1 3-3 1M8 13l2 5H4M4 15v6"/>',
        'home' => '<path d="M3 11 12 3l9 8M5 10v11h14V10"/><path d="M9 14a4.5 4.5 0 0 1 6 0M12 17.5h.01"/>',
        'cool' => '<path d="M12 2v20M3.300 7l17.4 10M20.700 7 3.300 17M9 4l3 2 3-2M9 20l3-2 3 2"/>',
        'lift' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="m7 11 2.500-3 2.500 3M12 13l2.500 3 2.500-3"/>',
        'play' => '<path d="M4 21 8 4h8l4 17M10 4v10M14 4v10M9 14h6"/>',
        'tree' => '<path d="M12 21v-7M12 14c-5 0-7-3-6-7 1 0 2 .3 2.500 1C8 4 10 3 12 3s4 1 3.500 5c.5-.7 1.500-1 2.500-1 1 4-1 7-6 7zM6 21h12"/>',
        'shop' => '<path d="M4 10v11h16V10M3 10l2-6h14l2 6a3 3 0 0 1-6 0 3 3 0 0 1-6 0 3 3 0 0 1-6 0zM10 21v-6h4v6"/>',
        'check' => '<path d="m5 12 5 5L20 7"/>',
        'service0' => '<circle cx="12" cy="5" r="2"/><path d="M11 6.8 5 21M13 6.8 19 21M7.4 15.4a9 9 0 0 0 9.2 0"/>',
        'service1' => '<path d="M6 21V3l15 5H6M6 3 3 8h3M17 8v5M15 13h4v3h-4zM3 21h9"/>',
        'service2' => '<path d="M3 21h18M5 21v-7h4v7M10 21V9h4v12M15 21V4h4v17"/>',
    ];
}

function li_icon($key, $class = 'ic') {
    $shapes = li_shapes();
    return '<svg class="' . esc_attr($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($shapes[$key] ?? $shapes['check']) . '</svg>';
}
