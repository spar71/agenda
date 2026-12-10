<?php

declare(strict_types=1);

function icon(string $name): string
{
    $paths = [
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'month' => '<rect x="3.5" y="4.5" width="17" height="16" rx="2"/><path d="M3.5 9h17M8 3.5v3M16 3.5v3"/>',
        'week' => '<path d="M5 6h14M5 12h14M5 18h14"/>',
        'day' => '<rect x="4" y="3.5" width="16" height="17" rx="2"/><path d="M8 3v3M16 3v3M4 8.5h16"/>',
        'list' => '<path d="M9 7h11M9 12h11M9 17h11M4.5 7h.01M4.5 12h.01M4.5 17h.01"/>',
        'logo' => '<rect x="3" y="4.5" width="18" height="16" rx="2"/><path d="M3 9.5h18M8 3.2v3.2M16 3.2v3.2M8 14h4M8 17.5h8"/>',
    ];
    if (!isset($paths[$name])) {
        return '';
    }
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[$name] . '</svg>';
}
