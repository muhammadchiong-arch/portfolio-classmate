<?php
declare(strict_types=1);

/** Files for search engines. They list only published portfolios whose owners turned discovery on. */

function page_sitemap(): void
{
    header('Content-Type: application/xml; charset=utf-8');
    $entry = static fn (string $address, string $changed): string => '<url><loc>' . e($address) . '</loc><lastmod>' . substr($changed, 0, 10) . "</lastmod></url>\n";
    $html = '';
    $last = null;
    foreach (sitemap_rows() as $row) {
        $owner = ['username' => $row['username']];
        if ($row['username'] !== $last) {
            $last = $row['username'];
            $html .= $entry(url('portfolio', $owner), $row['portfolio_changed']);
            $html .= $row['slug'] === null ? '' : $entry(url('projects', $owner), $row['portfolio_changed']);
        }
        if ($row['slug'] !== null) {
            $html .= $entry(url('project', $owner + ['slug' => $row['slug']]), $row['project_changed']);
        }
    }
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n$html</urlset>\n";
}

/** Crawlers must be able to open pages marked "noindex", or they never see the mark. So only the dashboard is closed. */
function page_robots(): void
{
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nDisallow: " . parse_url(dashboard_url(), PHP_URL_PATH) . "\n\nSitemap: " . url('sitemap') . "\n";
}
