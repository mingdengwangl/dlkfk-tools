<?php
require_once __DIR__ . '/includes/config.php';
$xml = '<?xml version="1.0" encoding="UTF-8"?>\n';
$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n';
// 首页
$xml .= '<url><loc>https://www.adlkwl.com/</loc><lastmod>2026-09-07</lastmod><changefreq>daily</changefreq><priority>1.0</priority></url>\n';
$xml .= '<url><loc>https://www.adlkwl.com/products.php</loc><lastmod>2026-09-07</lastmod><changefreq>daily</changefreq><priority>0.9</priority></url>\n';
$xml .= '<url><loc>https://www.adlkwl.com/blog.php</loc><lastmod>2026-09-07</lastmod><changefreq>daily</changefreq><priority>0.8</priority></url>\n';
// 产品
$products = db()->fetchAll("SELECT slug, updated_at FROM vk_products WHERE status IN (1,2)");
foreach($products as $p){
    $xml .= '<url><loc>https://www.adlkwl.com/product/'.$p['slug'].'.html</loc><lastmod>'.date('Y-m-d',strtotime($p['updated_at'])).'</lastmod><changefreq>weekly</changefreq><priority>0.9</priority></url>\n';
}
// 文章
$articles = db()->fetchAll("SELECT slug, updated_at FROM vk_articles WHERE status=1 ORDER BY id DESC");
foreach($articles as $a){
    $xml .= '<url><loc>https://www.adlkwl.com/article/'.$a['slug'].'.html</loc><lastmod>'.date('Y-m-d',strtotime($a['updated_at'])).'</lastmod><changefreq>weekly</changefreq><priority>0.7</priority></url>\n';
}
$xml .= '</urlset>';
file_put_contents(__DIR__ . '/sitemap.xml', $xml);
echo "生成完成，共" . (count($products) + count($articles) + 3) . "个URL\n";
?>
