<?php
declare(strict_types=1);

/** Pieces of the public pages that appear more than once. */

/** A project card for visitors. $sizes tells the browser how wide the picture will be. */
function work_card(array $project, Closure $link, string $sizes, int $heading, bool $eager = false): string
{
    $id = $project['cover_public_id'];
    return component('project-card', [
        'title' => $project['title'], 'description' => $project['short_description'], 'heading' => $heading, 'eager' => $eager,
        'href' => $link('project', ['slug' => $project['slug']]),
        // Drafts appear only in the owner's preview.
        'status' => $project['is_published'] ? $project['dev_status'] : 'Draft, hidden from visitors',
        'tags' => array_slice(split_list($project['technologies']), 0, 4),
        'image' => $id === null ? null : ['src' => media_url($id), 'srcset' => media_srcset($id, (int) $project['cover_width'], (int) $project['cover_height']),
            'sizes' => $sizes, 'alt' => $project['cover_alt'], 'width' => $project['cover_width'], 'height' => $project['cover_height']],
    ]);
}

/** $layout: mixed, even, lead or list. */
function work_list(array $projects, string $layout, Closure $link, int $heading, int $eager = 0): string
{
    $html = '';
    foreach (array_values($projects) as $i => $project) {
        $sizes = ['mixed' => '58vw', 'even' => '50vw', 'lead' => $i === 0 ? '60vw' : '33vw', 'list' => '16rem'][$layout];
        $html .= work_card($project, $link, "(min-width: 48rem) $sizes, 100vw", $heading, $i < $eager) . "\n";
    }
    return "<div class=\"work work--$layout\">$html</div>";
}

/** One job or school. $lists: heading => text with one item per line. */
function entry(string $title, string $place, string $period, ?string $description, array $lists, ?string $type = null): string
{
    $html = '<li class="entry">' . ($period === '' ? '' : '<p class="entry__period small muted">' . e($period) . '</p>') . '<div class="entry__body stack"><div><h3>' . e($title) . '</h3>'
        . ($place === '' ? '' : '<p class="muted">' . e($place) . '</p>') . '</div>'
        . ($type === null ? '' : '<p>' . component('tag', ['label' => $type]) . '</p>') . text_html($description);
    foreach (array_filter($lists) as $heading => $text) {
        $items = array_filter(array_map('trim', explode("\n", $text)), static fn (string $line): bool => $line !== '');
        $html .= '<div><h4 class="entry__heading">' . e($heading) . '</h4><ul><li>' . implode('</li><li>', array_map(e(...), $items)) . '</li></ul></div>';
    }
    return "$html</div></li>";
}
