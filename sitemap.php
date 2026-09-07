<?php
require_once __DIR__ . '/includes/config.php';
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>';
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
// 首页
echo '<url><loc>https://www.adlkwl.com/</loc><changefreq>daily</changefreq><priority>1.0</priority></url>';
echo '<url><loc>https://www.adlkwl.com/products.php</loc><changefreq>daily</changefreq><priority>0.9</priority></url>';
// 产品
$products = db()->fetchAll("SELECT slug, updated_at FROM vk_products WHERE status IN (1,2)");
foreach($products as $p){
    echo '<url><loc>https://www.adlkwl.com/product/'.$p['slug'].'.html</loc><lastmod>'.date('Y-m-d',strtotime($p['updated_at'])).'</lastmod><changefreq>weekly</changefreq><priority>0.8</priority></url>';
}
// 文章
$articles = db()->fetchAll("SELECT slug, updated_at FROM vk_articles WHERE status=1");
foreach($articles as $a){
    echo '<url><loc>https://www.adlkwl.com/article/'.$a['slug'].'.html</loc><lastmod>'.date('Y-m-d',strtotime($a['updated_at'])).'</lastmod><changefreq>weekly</changefreq><priority>0.7</priority></url>';
}
echo '</urlset>';
