<?php
// Form rendering helpers (all output escaped).
function f_input(string $label, string $name, $value = '', array $o = []): string {
    $type = $o['type'] ?? 'text'; $req = !empty($o['required']) ? ' required' : '';
    $extra = $o['attrs'] ?? ''; $hint = isset($o['hint']) ? '<small>' . e($o['hint']) . '</small>' : '';
    $err = isset($GLOBALS['_errors'][$name]) ? '<small class="err">' . e($GLOBALS['_errors'][$name]) . '</small>' : '';
    return '<label class="fld' . (isset($o['class']) ? ' ' . e($o['class']) : '') . '"><span>' . e($label) . ($req ? ' <i>*</i>' : '') . '</span><input type="' . e($type) . '" name="' . e($name) . '" value="' . e($value) . '"' . $req . ' ' . $extra . '>' . $hint . $err . '</label>';
}
function f_text(string $label, string $name, $value = '', array $o = []): string {
    $rows = $o['rows'] ?? 4; $req = !empty($o['required']) ? ' required' : '';
    $hint = isset($o['hint']) ? '<small>' . e($o['hint']) . '</small>' : '';
    $err = isset($GLOBALS['_errors'][$name]) ? '<small class="err">' . e($GLOBALS['_errors'][$name]) . '</small>' : '';
    return '<label class="fld' . (isset($o['class']) ? ' ' . e($o['class']) : '') . '"><span>' . e($label) . ($req ? ' <i>*</i>' : '') . '</span><textarea name="' . e($name) . '" rows="' . (int)$rows . '"' . $req . '>' . e($value) . '</textarea>' . $hint . $err . '</label>';
}
/** $options: [value => label] */
function f_select(string $label, string $name, array $options, $value = '', array $o = []): string {
    $req = !empty($o['required']) ? ' required' : ''; $h = '';
    if (!isset($o['no_blank'])) { $h .= '<option value="">' . e($o['blank'] ?? '— choose —') . '</option>'; }
    foreach ($options as $k => $v) { $h .= '<option value="' . e($k) . '"' . selected($k, $value) . '>' . e($v) . '</option>'; }
    $err = isset($GLOBALS['_errors'][$name]) ? '<small class="err">' . e($GLOBALS['_errors'][$name]) . '</small>' : '';
    return '<label class="fld' . (isset($o['class']) ? ' ' . e($o['class']) : '') . '"><span>' . e($label) . ($req ? ' <i>*</i>' : '') . '</span><select name="' . e($name) . '"' . $req . ' ' . ($o['attrs'] ?? '') . '>' . $h . '</select>' . $err . '</label>';
}
function opts(array $rows, string $k = 'id', string $v = 'name'): array { $o = []; foreach ($rows as $r) { $o[$r[$k]] = $r[$v]; } return $o; }
function form_open(string $action, string $extra = ''): string { return '<form method="post" action="' . e(url($action)) . '" ' . $extra . '>' . csrf_field(); }
function icon(string $n): string {
    static $i = [
        'home' => '<path d="M3 11l9-8 9 8M5 10v10h5v-6h4v6h5V10"/>', 'ticket' => '<path d="M3 8a2 2 0 0 0 0 8v3h18v-3a2 2 0 0 1 0-8V5H3zM9 5v14" />',
        'box' => '<path d="M21 8l-9-5-9 5v8l9 5 9-5zM3 8l9 5 9-5M12 13v8"/>', 'book' => '<path d="M4 4h12a3 3 0 0 1 3 3v13H7a3 3 0 0 1-3-3zM4 17a3 3 0 0 1 3-3h12"/>',
        'swap' => '<path d="M4 8h14l-3-3M20 16H6l3 3"/>', 'pulse' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>', 'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2 20c0-4 3-6 7-6s7 2 7 6M17 5a3 3 0 0 1 0 6M19 14c2 .6 3 2.5 3 5"/>',
        'chart' => '<path d="M4 20V4M4 20h16M8 16v-5M12 16V8M16 16v-3"/>', 'cog' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M19 5l-2 2M7 17l-2 2"/>',
        'bell' => '<path d="M6 16V11a6 6 0 0 1 12 0v5l2 2H4zM10 21h4"/>', 'shield' => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/>', 'db' => '<ellipse cx="12" cy="6" rx="8" ry="3"/><path d="M4 6v12c0 1.7 3.6 3 8 3s8-1.3 8-3V6M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>',
        'sync' => '<path d="M4 12a8 8 0 0 1 14-5l2 2M20 12a8 8 0 0 1-14 5l-2-2M20 4v5h-5M4 20v-5h5"/>', 'out' => '<path d="M9 4H5v16h4M16 8l4 4-4 4M20 12H9"/>', 'plus' => '<path d="M12 5v14M5 12h14"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>', 'moon' => '<path d="M20 14A8 8 0 1 1 10 4a7 7 0 0 0 10 10z"/>', 'search' => '<circle cx="11" cy="11" r="6"/><path d="M20 20l-4-4"/>',
    ];
    return '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($i[$n] ?? '') . '</svg>';
}
