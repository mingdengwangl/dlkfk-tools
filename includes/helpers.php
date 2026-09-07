<?php
/**
 * 展示层辅助函数
 *
 * 只在前端做处理，不改动数据库：商品名、SEO 字段全部保持原样，
 * 完整名称仍用于 <title> 与详情页 h1，搜索引擎收录不受影响。
 */

/**
 * 商品名主标题
 *
 * 库里的商品名形如：
 *   抖音综合引流工具｜评论区采集+直播间截流+新评监控+养号一体化获客系统
 * 卡片上只显示「｜」之前的主名称，避免 40+ 字挤满卡片。
 */
function product_title_main($name, $max = 22) {
    $name = (string)$name;
    $parts = preg_split('/[｜|]/u', $name, 2);
    $main = trim($parts[0]);
    if ($main === '') $main = $name;
    if (mb_strlen($main, 'UTF-8') > $max) {
        $main = rtrim(mb_substr($main, 0, $max, 'UTF-8')) . '…';
    }
    return $main;
}

/**
 * 从商品名后半段提取卖点短标签（「+」分隔的功能点）
 * @return string[] 最多 $limit 个
 */
function product_tags($name, $limit = 3, $maxLen = 8) {
    // 商品名可能含多个竖线，如「A｜B+C｜D」。
    // 原先 preg_split 限制 2 段，第二段会残留后续竖线，
    // 导致标签渲染成「话术模板轮播｜私」这种带分隔符的畸形值。
    // 这里按全部竖线切分，取第 2 段之后的所有内容再按「+」拆分。
    $segments = preg_split('/[｜|]/u', (string)$name);
    if (count($segments) < 2) return [];

    $rest = implode('+', array_slice($segments, 1));

    $tags = [];
    foreach (preg_split('/[+＋]/u', $rest) as $t) {
        $t = trim($t);
        if ($t === '') continue;
        // 超长的整词直接丢弃，不做截断——截断会切出「关键词精准定位视」这类半个词
        if (mb_strlen($t, 'UTF-8') > $maxLen) continue;
        $tags[] = $t;
        if (count($tags) >= $limit) break;
    }
    return $tags;
}

/**
 * 无图商品的占位视觉：由 slug 稳定推导渐变色
 * 同一商品每次渲染颜色一致，不同商品之间有区分度。
 */
function product_placeholder_style($seed) {
    $palettes = [
        ['#6366f1', '#8b5cf6'], ['#0ea5e9', '#06b6d4'],
        ['#f97316', '#f43f5e'], ['#10b981', '#0d9488'],
        ['#8b5cf6', '#d946ef'], ['#f59e0b', '#f97316'],
    ];
    $i = abs(crc32((string)$seed)) % count($palettes);
    return 'background:linear-gradient(135deg,' . $palettes[$i][0] . ',' . $palettes[$i][1] . ')';
}

/**
 * 占位图上的首字
 */
function product_initial($name) {
    $main = preg_split('/[｜|]/u', (string)$name, 2)[0];
    return mb_substr(trim($main), 0, 1, 'UTF-8');
}

/**
 * 商品图片 URL
 *
 * 目前 vk_products 表尚无 image 字段，本函数对缺字段的情况安全返回 null，
 * 调用方会回退到 product_placeholder_style() 占位方案。
 * 后续加上 image 字段后无需改动调用点。
 */
function product_image_url($product) {
    $img = $product['image'] ?? '';
    if (!$img) return null;
    // 只接受站内相对路径，防止数据库被写入外链
    if (!preg_match('#^/uploads/[A-Za-z0-9_./-]+$#', $img)) return null;
    if (strpos($img, '..') !== false) return null;
    return $img;
}
