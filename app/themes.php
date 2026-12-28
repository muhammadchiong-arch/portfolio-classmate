<?php
declare(strict_types=1);

/**
 * The four portfolio themes, with the colors the server needs to check a custom accent.
 * work: how projects are laid out. shown: how many appear on the portfolio page before "View all projects".
 */
return [
    'dark-minimalist' => [
        'label' => 'Dark Minimalist',
        'dark' => true,
        'accent' => '#648CFF',
        'on_accent' => '#0B0D10',
        'backgrounds' => ['#0B0D10', '#141820', '#1C222C'],
        'work' => 'mixed',
        'shown' => 6,
    ],
    'light-corporate' => [
        'label' => 'Light Corporate',
        'dark' => false,
        'accent' => '#1F4FD8',
        'on_accent' => '#FFFFFF',
        'backgrounds' => ['#F6F7F9', '#FFFFFF', '#ECEFF3'],
        'work' => 'even',
        'shown' => 6,
    ],
    'modern-blue' => [
        'label' => 'Modern Blue',
        'dark' => true,
        'accent' => '#7FB2FF',
        'on_accent' => '#0A1530',
        'backgrounds' => ['#0A1530', '#111F42', '#182A56'],
        'work' => 'lead',
        'shown' => 5,
    ],
    'neutral-professional' => [
        'label' => 'Neutral Professional',
        'dark' => false,
        'accent' => '#1E6B52',
        'on_accent' => '#FFFFFF',
        'backgrounds' => ['#EFF0EF', '#FAFAFA', '#E3E5E3'],
        'work' => 'list',
        'shown' => 6,
    ],
];
