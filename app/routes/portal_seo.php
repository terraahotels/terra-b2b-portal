<?php
declare(strict_types=1);

function handle_robots_txt(): void
{
    header('Content-Type: text/plain; charset=utf-8');
    $noindex = setting('noindex', '0') === '1';
    echo "User-agent: *\n";
    if ($noindex) {
        echo "Disallow: /\n";
    } else {
        echo "Allow: /\n";
        echo "Disallow: /admin\n";
        echo "Disallow: /enquiry/thanks/\n";
        echo "\nSitemap: " . base_url('/sitemap.xml') . "\n";
    }
}

function handle_sitemap_xml(): void
{
    header('Content-Type: application/xml; charset=utf-8');
    $hotels = db()->query(
        "SELECT slug, updated_at FROM hotels WHERE status = 'published' AND link_mode = 'internal' AND coming_soon = 0 ORDER BY sort_order ASC"
    )->fetchAll();

    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    echo "  <url>\n";
    echo '    <loc>' . e(base_url('/')) . "</loc>\n";
    echo "    <changefreq>weekly</changefreq>\n";
    echo "    <priority>1.0</priority>\n";
    echo "  </url>\n";

    foreach ($hotels as $h) {
        $lastmod = !empty($h['updated_at']) ? date('Y-m-d', strtotime((string)$h['updated_at'])) : date('Y-m-d');
        echo "  <url>\n";
        echo '    <loc>' . e(base_url('/hotel/' . $h['slug'])) . "</loc>\n";
        echo '    <lastmod>' . e($lastmod) . "</lastmod>\n";
        echo "    <changefreq>weekly</changefreq>\n";
        echo "    <priority>0.8</priority>\n";
        echo "  </url>\n";
    }
    echo "</urlset>\n";
}
