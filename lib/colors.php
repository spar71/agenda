<?php

declare(strict_types=1);

function color_palette(): array
{
    return [
        '#2f5d8c' => 'Bleu',
        '#1b5e45' => 'Vert',
        '#c4554a' => 'Terracotta',
        '#a67c2d' => 'Miel',
        '#6b4c9a' => 'Violet',
        '#c46b2f' => 'Orange',
        '#3d6b7a' => 'Pétrole',
        '#8c3d5b' => 'Prune',
    ];
}

function color_valid(string $hex): bool
{
    $hex = strtolower($hex);
    foreach (array_keys(color_palette()) as $known) {
        if ($known === $hex) {
            return true;
        }
    }
    return false;
}

function color_class(string $hex): string
{
    $hex = strtolower($hex);
    if (!color_valid($hex)) {
        return 'c-2f5d8c';
    }
    return 'c-' . substr($hex, 1);
}

function next_color(array $used): string
{
    $used = array_map('strtolower', $used);
    foreach (array_keys(color_palette()) as $color) {
        if (!in_array($color, $used, true)) {
            return $color;
        }
    }
    return '#2f5d8c';
}

function initial(string $name): string
{
    $char = mb_substr(trim($name), 0, 1, 'UTF-8');
    return mb_strtoupper($char, 'UTF-8');
}
