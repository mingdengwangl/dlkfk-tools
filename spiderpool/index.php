<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/templates.php';

$sub = get_current_sub();
$subConfig = $GLOBALS['subdomains'][$sub];
$siteName = $subConfig[0];
$category = $subConfig[1];
$description = $subConfig[3];

$kw = trim($_GET['kw'] ?? '');
$kw = preg_replace('/[^\p{Han}a-zA-Z0-9\s\-]/u', '', $kw);
$kw = mb_substr($kw, 0, 60);

// 品牌名加长：子站名 + DLK引流工具站
$brandName = $siteName . '_DLK引流工具站_海外华人短视频引流获客平台';
$siteNameDisplay = $siteName . ' - DLK引流工具站';

// 首页：文章列表 + 分页
if (!$kw) {
    $page = max(1, intval($_GET['page'] ?? 1));
    $perPage = 12;
    $cacheKey = SPIDER_DOMAIN . '_' . $sub . '_home_p' . $page;
    $cacheFile = CACHE_DIR . '/' . $cacheKey . '.html';

    if (USE_CACHE && file_exists($cacheFile) && (time() - filemtime($cacheFile)) < CACHE_TIME) {
        header('Content-Type: text/html; charset=utf-8');
        readfile($cacheFile);
        exit;
    }

    $html = render_homepage($sub, $siteName, $siteNameDisplay, $brandName, $category, $description, $page, $perPage);

    if (USE_CACHE) {
        if (!is_dir(CACHE_DIR)) mkdir(CACHE_DIR, 0755, true);
        file_put_contents($cacheFile, $html);
    }
    echo $html;
    exit;
}

$cacheKey = SPIDER_DOMAIN . '_' . $sub . '_' . md5($kw);
$cacheFile = CACHE_DIR . '/' . $cacheKey . '.html';

if (USE_CACHE && file_exists($cacheFile) && (time() - filemtime($cacheFile)) < CACHE_TIME) {
    header('Content-Type: text/html; charset=utf-8');
    readfile($cacheFile);
    exit;
}

$article = generate_article($kw, $sub, $category, $siteName);
$matched = match_product($sub, $kw);
$productLink = MAIN_SITE . '/product.php?slug=' . $matched['slug'];
$related = get_related_keywords($sub, $kw, RELATED_COUNT);
$html = render_template($article, $kw, $sub, $siteNameDisplay, $category, $description, $productLink, $related, $matched);

if (USE_CACHE) {
    if (!is_dir(CACHE_DIR)) mkdir(CACHE_DIR, 0755, true);
    file_put_contents($cacheFile, $html);
}

echo $html;

function generate_article($kw, $sub, $category, $siteName) {
    $year = date('Y');

    $kwc = kw_core($kw);   // 核心名词，用于直接拼接的句式
    $titles = [
        // 带分隔符 —— 用完整关键词，保留长尾完整性
        "{$kw} - {$year}年最新工具推荐与使用教程",
        "{$kw}：{$year}完整指南与实操建议",
        "一文搞懂{$kw}：工具选择、操作方法与效果提升",
        "{$kw}｜{$year}最新方案与数据参考",
        "关于{$kw}，这篇讲清了所有关键问题",
        "{$kw} - 实测数据与经验复盘",
        // 直接拼接 —— 用核心名词，避免病句
        "{$year}年{$kwc}完全攻略：从入门到精通",
        "{$kwc}哪个好？{$year}最新推荐与实测对比",
        "{$kwc}怎么做？{$year}最全实操指南",
        "{$kwc}实操教程：从零开始的完整流程",
        "{$year}最全{$kwc}攻略，实战经验分享",
        "{$kwc}工具测评：主流方案对比与选择建议",
        "{$kwc}值得做吗？成本、效果与风险全解析",
        "{$kwc}深度解析：原理、方法与常见误区",
        "做{$kwc}前必看：{$year}年最新规则与应对策略",
        "{$kwc}避坑指南：这些错误千万别犯",
        "{$kwc}实测报告：真实数据与效果复盘",
        "{$kwc}从入门到放量：完整执行路线图",
        "{$year}{$kwc}选型指南：怎么挑不踩坑",
        "{$kwc}操作全流程拆解：每一步该做什么",
        "{$kwc}效率提升方案：省时省力的实操技巧",
        "{$kwc}进阶玩法：老手都在用的方法",
    ];

    // 仅真正的疑问句关键词走问句标题，避免"XX推荐？"这类误判
    $qMarks = ['吗', '怎么', '如何', '哪个', '哪家', '多少钱', '为什么', '什么', '会不会', '能不能', '是否'];
    $isQuestion = false;
    foreach ($qMarks as $qm) {
        if (mb_strpos($kw, $qm, 0, 'UTF-8') !== false) { $isQuestion = true; break; }
    }

    if ($isQuestion) {
        // 原词本身是完整问句，直接作为标题主体，不再叠加句式
        $qTitles = [
            "{$kw}？{$year}年最新解答",
            "{$kw}？一文讲清关键要点",
            "{$kw}？实测数据与经验分享",
            "{$kw}？{$year}完整指南",
            "{$kw}？看完这篇就明白了",
            "关于「{$kw}」的详细解答",
        ];
        $title = $qTitles[abs(crc32($kw . $sub . 'q')) % count($qTitles)];
    } else {
        $titleIdx = abs(crc32($kw . $sub . 't')) % count($titles);
        $title = $titles[$titleIdx];
    }

    $matched = match_product($sub, $kw);
    $skeleton = get_skeleton_type($sub, $category);
    $pool = get_paragraph_pool($skeleton, $kw, $category, $year, $matched['name']);
    $paragraphs = pick_paragraphs($pool, $kw, $sub, 6);

    return [
        'title' => $title,
        'meta_desc' => build_meta_desc($kw, $sub, $category, $year, $matched['name']),
        'paragraphs' => $paragraphs,
    ];
}

/**
 * meta description 差异化（12套句式轮换）
 */
function build_meta_desc($kw, $sub, $category, $year, $pName) {
    $tpls = [
        "{$kw}怎么做？本文详细拆解操作流程、工具选择和注意事项，附{$year}年最新实测数据参考。",
        "{$year}年{$kw}完整指南：从目标筛选到话术设计，逐步讲清每个环节的关键要点。",
        "关于{$kw}的工具对比与选型建议，包含成本测算、效果参考和账号安全注意事项。",
        "{$kw}实操教程，覆盖准备工作、执行节奏、数据复盘全流程，新手也能照着做。",
        "{$kw}值得投入吗？本文从成本、效果、风险三个维度做完整分析，附真实数据区间。",
        "{$year}最新{$kw}方法总结，重点讲解精准筛选、话术优化和转化承接三个核心环节。",
        "做{$kw}容易踩哪些坑？这里汇总了最常见的问题和对应的解决思路。",
        "{$kw}深度解析：底层逻辑、主流工具、操作细节和效果评估标准一次讲清。",
        "{$kw}怎么选工具？{$category}方案对比，含功能清单、价格区间和适用场景说明。",
        "{$kw}从零到放量的完整路线：养号、测试、执行、优化四个阶段的具体做法。",
        "{$kw}效果如何评估？本文给出分层数据指标和常见问题的定位方法。",
        "{$year}年{$kw}规则变化与应对策略，帮你在收紧的环境下保持稳定产出。",
    ];
    $i = abs(crc32($kw . $sub . 'm')) % count($tpls);
    return $tpls[$i];
}

/**
 * 从段落池中按关键词稳定抽取 N 段（同一关键词结果固定，不同关键词组合不同）
 */
function pick_paragraphs($pool, $kw, $sub, $count = 6) {
    $total = count($pool);
    if ($total <= $count) return $pool;

    $seed = abs(crc32($kw . '|' . $sub));
    $idx = range(0, $total - 1);

    // 基于种子的确定性洗牌
    for ($i = $total - 1; $i > 0; $i--) {
        $seed = ($seed * 1103515245 + 12345) & 0x7FFFFFFF;
        $j = $seed % ($i + 1);
        $tmp = $idx[$i]; $idx[$i] = $idx[$j]; $idx[$j] = $tmp;
    }

    $picked = array_slice($idx, 0, $count);
    sort($picked);

    // 首段固定为池内第一段（概念定义），保证开篇合理
    if (!in_array(0, $picked)) {
        array_pop($picked);
        array_unshift($picked, 0);
    }

    $out = [];
    foreach ($picked as $i) $out[] = $pool[$i];
    return $out;
}

function get_paragraphs_legacy($kw, $category, $siteName, $year) {
    $sets = [
        [
            "h2" => "什么是{$kw}？",
            "p" => "在{$year}年的互联网营销环境下，{$kw}已经成为获客引流的核心手段之一。无论你是做电商、知识付费、本地服务还是品牌推广，掌握{$kw}的方法和工具都能帮你大幅降低获客成本、提高转化效率。特别是对于海外华人从业者，{$kw}更是打通国内外流量的关键环节。"
        ],
        [
            "h2" => "为什么{$kw}越来越重要？",
            "p" => "随着各平台流量红利的消退，自然流量越来越难获取。{$kw}通过精准触达目标用户，能够在竞争激烈的环境中找到突破口。相比付费投放，{$kw}的成本更低、用户更精准、转化率更高。尤其是评论区截流、私信群发、AI矩阵等玩法，已经被大量成功案例验证过效果。"
        ],
        [
            "h2" => "{$kw}有哪些主流工具？",
            "p" => "目前市面上{$kw}相关的工具有很多，质量参差不齐。好的工具需要具备几个核心能力：自动化程度高、防封号机制完善、支持多账号管理、数据采集精准。DLK全平台引流系统就是一款经过大量用户验证的专业工具，涵盖评论区截流、私信群发、AI矩阵克隆、直播间采集等全套功能。"
        ],
        [
            "h2" => "{$kw}的具体操作步骤",
            "p" => "做{$kw}的核心步骤包括：第一步，确定目标平台和目标用户画像；第二步，选择合适的工具并完成配置；第三步，准备优质的话术和内容素材；第四步，设置自动化任务并监控数据；第五步，根据数据反馈持续优化策略。整个流程一旦跑通，就能实现半自动化的持续获客。"
        ],
        [
            "h2" => "{$kw}的效果与数据参考",
            "p" => "根据{$year}年的实测数据，使用专业工具做{$kw}，日均获客量可达50-500+，具体取决于平台选择、内容质量和操作策略。以评论区截流为例，平均转化率在3%-8%之间；私信群发的回复率通常在10%-25%。矩阵号玩法则可以通过批量发布内容实现流量的指数级增长。"
        ],
        [
            "h2" => "{$kw}需要注意什么？",
            "p" => "做{$kw}时有几个关键要点：第一，遵守平台规则，避免过度营销导致封号；第二，选择有防封机制的专业工具，不要用粗糙的脚本；第三，话术要自然真诚，不要硬广；第四，控制频率节奏，模拟真实用户行为；第五，多账号矩阵操作分散风险。工具选对了，执行到位，效果是立竿见影的。"
        ],
        [
            "h2" => "{$kw}常见问题解答",
            "p" => "很多人关心{$kw}会不会封号？用专业工具配合正确操作方法，封号率可以控制在很低的水平。效果多久能看到？一般3-7天就能看到明显数据。需要多少预算？工具费用通常在几十到几百元，比投流便宜得多。新手能上手吗？好的工具都有详细教程和售后支持，零基础也能快速上手。"
        ],
        [
            "h2" => "{$year}年{$kw}趋势与展望",
            "p" => "展望{$year}年，{$kw}的几个趋势值得关注：AI内容生成让矩阵号运营效率大幅提升；跨平台引流成为标配；私域沉淀越来越重要；短视频+直播的组合玩法持续火爆。抓住这些趋势，配合专业工具，你的获客效率将远超同行。"
        ],
    ];

    return $sets;
}

function shuffle_paragraphs(&$paragraphs, $kw) {
    $seed = abs(crc32($kw));
    mt_srand($seed);
    $first = array_shift($paragraphs);
    $last = array_pop($paragraphs);
    usort($paragraphs, function() { return mt_rand(-1, 1); });
    array_unshift($paragraphs, $first);
    $paragraphs[] = $last;
    mt_srand();
}


/**
 * 子站首页：文章列表 + 分页
 */
function render_homepage($sub, $siteName, $siteNameDisplay, $brandName, $category, $description, $page, $perPage) {
    $domain = SPIDER_DOMAIN;
    $mainSite = MAIN_SITE;
    $keywords = get_keywords($sub);
    $total = count($keywords);
    $totalPages = max(1, ceil($total / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;
    $pageKeywords = array_slice($keywords, $offset, $perPage);

    $tpl = abs(crc32($sub)) % 3;
    $themes = [
        ['#6366f1','#8b5cf6','#f0f0ff','#faf5ff','#667eea','#764ba2'],
        ['#0ea5e9','#06b6d4','#ecfeff','#f0f9ff','#0284c7','#0891b2'],
        ['#f97316','#ef4444','#fff7ed','#fef2f2','#ea580c','#dc2626'],
    ];
    $t = $themes[$tpl];
    $accent = $t[0]; $accent2 = $t[1]; $bg1 = $t[2]; $bg2 = $t[3]; $grad1 = $t[4]; $grad2 = $t[5];
    $logos = ['V','D','L'];
    $logoChar = $logos[$tpl];

    $siteNameSafe = htmlspecialchars($siteNameDisplay, ENT_QUOTES, 'UTF-8');
    $brandSafe = htmlspecialchars($brandName, ENT_QUOTES, 'UTF-8');
    $catSafe = htmlspecialchars($category, ENT_QUOTES, 'UTF-8');
    $date = date('Y年m月d日');

    // 生成文章列表
    $listHtml = '';
    // 长标题模板池
    $longTitles = [
        '2026年###KW###行业深度报告：市场格局与趋势洞察',
        '###KW###迎来新变革，从业者该如何应对？',
        '实地探访###KW###产业链：谁在真正赚钱？',
        '###KW###工具横评：我们测了5款主流产品',
        '海外华人做###KW###，这些坑一定要避开',
        '###KW###实操手记：从0到月入过万的完整路径',
        '为什么越来越多人选择###KW###？背后逻辑揭秘',
        '###KW###乱象调查：低价工具背后藏着什么风险',
        '2026年###KW###怎么做？资深从业者说出实话',
        '###KW###效果到底怎么样？我们用30天做了实测',
        '###KW###平台规则再收紧，新玩法已经出现',
        '深度：###KW###的底层逻辑与长期价值',
        '###KW###新手入门指南：少走弯路的10条建议',
        '###KW###成本全拆解：投入产出比到底有多高',
        '专访###KW###资深玩家：这些经验值千金',
        '###KW###常见误区盘点：90%的人都在犯',
        '###KW###工具怎么选？内行人教你看这3个指标',
        '###KW###运营实战：单日获客500的方法分享',
        '###KW###行业观察：2026年将迎来三大变化',
        '###KW###安全操作手册：封号风险这样规避',
        '###KW###数据复盘：哪种玩法转化率最高？',
        '###KW###进阶玩法：普通玩家和高手的差距在哪',
        '###KW###工具推荐：这几款口碑确实不错',
        '###KW###新手必看：第一次操作前请读完这篇',
        '###KW###市场分析：需求爆发背后的商业机会',
        '###KW###实操技巧：效率提升3倍的方法',
        '###KW###防封攻略：账号稳定运行的核心秘诀',
        '###KW###案例拆解：一个账号如何做到月增万粉',
        '###KW###工具对比：贵的就一定好吗？',
        '###KW###未来趋势：AI将如何改变这个行业',
    ];
    foreach ($pageKeywords as $idx => $kw) {
        $kwSafe = htmlspecialchars($kw, ENT_QUOTES, 'UTF-8');
        $kwEnc = urlencode($kw);
        $views = abs(crc32($kw . $sub . date('Ymd'))) % 4700 + 300;
        $articleIdx = $offset + $idx + 1;
        // 生成长标题
        $ltIdx = abs(crc32($kw . $sub . 'lt')) % count($longTitles);
        $longTitle = $longTitles[$ltIdx];
        $longTitle = str_replace('###KW###', $kw, $longTitle);
        $titleSafe = htmlspecialchars($longTitle, ENT_QUOTES, 'UTF-8');
        // 生成摘要
        $kwc = kw_core($kw);
        $summaries = [
            "{$kwc}怎么做？本文详细拆解操作流程、工具选择和注意事项，附最新实测数据参考。",
            "关于{$kwc}的工具对比与选型建议，包含成本测算、效果参考和账号安全注意事项。",
            "{$kwc}实操教程，覆盖准备工作、执行节奏、数据复盘全流程，新手也能照着做。",
            "{$kwc}深度解析：底层逻辑、主流工具、操作细节和效果评估标准一次讲清。",
            "做{$kwc}容易踩哪些坑？这里汇总了最常见的问题和对应的解决思路。",
        ];
        $summary = $summaries[abs(crc32($kw . $sub)) % count($summaries)];
        $summarySafe = htmlspecialchars($summary, ENT_QUOTES, 'UTF-8');

        $listHtml .= <<<ITEM
<a href="/{$kwEnc}.html" class="article-card">
<div class="card-num">{$articleIdx}</div>
<div class="card-body">
<h3>{$titleSafe}</h3>
<p>{$summarySafe}</p>
<div class="card-meta">📅 {$date} · 👀 {$views} 阅读 · 📂 {$catSafe}</div>
</div>
</a>
ITEM;
    }

    // 分页
    $paginationHtml = '';
    if ($totalPages > 1) {
        $paginationHtml .= '<div class="pagination">';
        if ($page > 1) {
            $paginationHtml .= '<a href="/?page=' . ($page - 1) . '" class="page-btn">上一页</a>';
        }
        $start = max(1, $page - 2);
        $end = min($totalPages, $page + 2);
        if ($start > 1) {
            $paginationHtml .= '<a href="/?page=1" class="page-btn">1</a>';
            if ($start > 2) $paginationHtml .= '<span class="page-dots">...</span>';
        }
        for ($i = $start; $i <= $end; $i++) {
            if ($i == $page) {
                $paginationHtml .= '<span class="page-btn active">' . $i . '</span>';
            } else {
                $paginationHtml .= '<a href="/?page=' . $i . '" class="page-btn">' . $i . '</a>';
            }
        }
        if ($end < $totalPages) {
            if ($end < $totalPages - 1) $paginationHtml .= '<span class="page-dots">...</span>';
            $paginationHtml .= '<a href="/?page=' . $totalPages . '" class="page-btn">' . $totalPages . '</a>';
        }
        if ($page < $totalPages) {
            $paginationHtml .= '<a href="/?page=' . ($page + 1) . '" class="page-btn">下一页</a>';
        }
        $paginationHtml .= '</div>';
    }

    // 底部子站导航
    $coreSubs = ['douyin','xiaohongshu','kuaishou','bilibili','dysixin','xhsbiji','dyjuzhen','xhsjuzhen','ai','jieliu','huoke','yinliu','pinglun','sixin','caiji','zhibo','qunkong','fangfeng','yanghao','shipinhao'];
    $subNavHtml = '';
    foreach ($coreSubs as $sk) {
        if ($sk === $sub || !isset($GLOBALS['subdomains'][$sk])) continue;
        $sv = $GLOBALS['subdomains'][$sk];
        $subNavHtml .= '<a href="https://' . $sk . '.' . $domain . '/">' . htmlspecialchars($sv[0], ENT_QUOTES, 'UTF-8') . '</a> ';
    }

    $matched = match_product($sub, '');
    $productLink = MAIN_SITE . '/product.php?slug=' . $matched['slug'];
    $pName = $matched['name'];
    $pPrice = $matched['price'];

    $html = <<<HTML
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$brandSafe}</title>
<meta name="description" content="{$siteNameSafe}，专注海外华人私域流量运营，提供抖音小红书快手B站引流截流获客工具，正版授权持续更新。">
<meta name="keywords" content="{$siteName}, DLK引流工具站, 引流获客, 截流工具, 私信群发, 矩阵群控, 海外华人引流">
<meta name="robots" content="index, follow">
<link rel="canonical" href="https://{$sub}.{$domain}/">
<meta property="og:title" content="{$brandSafe}">
<meta property="og:description" content="{$siteNameSafe}，专注海外华人私域流量运营。">
<meta property="og:type" content="website">
<meta property="og:url" content="https://{$sub}.{$domain}/">
<meta property="og:site_name" content="{$siteNameSafe}">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","PingFang SC","Microsoft YaHei",sans-serif;background:#f8fafc;color:#1e293b;line-height:1.8}
a{color:{$accent};text-decoration:none}a:hover{color:{$accent2}}
.header{background:#fff;border-bottom:1px solid #e2e8f0;padding:16px 0}
.header-inner{max-width:900px;margin:0 auto;padding:0 20px;display:flex;align-items:center;justify-content:space-between}
.logo{font-size:1.1rem;font-weight:700;color:#1e293b;display:flex;align-items:center;gap:8px}
.logo-icon{width:28px;height:28px;background:linear-gradient(135deg,{$accent},{$accent2});border-radius:6px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:.75rem}
.nav a{margin-left:16px;color:#64748b;font-size:.85rem}
.nav a:hover{color:{$accent}}
.hero{background:linear-gradient(135deg,{$grad1},{$grad2});color:#fff;padding:48px 20px;text-align:center}
.hero h1{font-size:1.8rem;font-weight:700;margin-bottom:12px}
.hero p{opacity:.9;font-size:1rem;max-width:600px;margin:0 auto}
.container{max-width:900px;margin:0 auto;padding:24px 20px}
.article-list{display:flex;flex-direction:column;gap:16px}
.article-card{display:flex;gap:16px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:20px;transition:all .2s}
.article-card:hover{border-color:{$accent};box-shadow:0 4px 12px rgba(0,0,0,.06);transform:translateY(-2px)}
.card-num{width:40px;height:40px;background:linear-gradient(135deg,{$accent},{$accent2});color:#fff;border-radius:8px;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:1rem;flex-shrink:0}
.card-body{flex:1;min-width:0}
.card-body h3{font-size:1.05rem;font-weight:600;color:#1e293b;margin-bottom:6px}
.card-body p{font-size:.85rem;color:#64748b;margin-bottom:8px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.card-meta{font-size:.75rem;color:#94a3b8}
.pagination{display:flex;justify-content:center;align-items:center;gap:8px;margin-top:32px;flex-wrap:wrap}
.page-btn{display:inline-block;padding:8px 16px;background:#fff;border:1px solid #e2e8f0;border-radius:8px;font-size:.85rem;color:#64748b;transition:all .2s}
.page-btn:hover{border-color:{$accent};color:{$accent}}
.page-btn.active{background:linear-gradient(135deg,{$accent},{$accent2});color:#fff;border-color:transparent}
.page-dots{color:#94a3b8;padding:0 4px}
.cta-bottom{background:linear-gradient(135deg,{$grad1},{$grad2});border-radius:12px;padding:28px;margin-top:32px;text-align:center;color:#fff}
.cta-bottom h3{font-size:1.1rem;margin-bottom:8px}
.cta-bottom p{opacity:.9;font-size:.9rem;margin-bottom:16px}
.cta-bottom a{display:inline-block;background:#fff;color:{$accent};padding:10px 28px;border-radius:8px;font-weight:600;font-size:.9rem}
.footer{background:#0f172a;color:#94a3b8;padding:32px 0;margin-top:40px}
.footer-inner{max-width:900px;margin:0 auto;padding:0 20px}
.footer-links{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px;font-size:.8rem}
.footer-links a{color:#94a3b8;padding:2px 8px;border:1px solid #1e293b;border-radius:4px}
.footer-links a:hover{color:#fff;border-color:{$accent}}
.footer-main a{color:#94a3b8;margin-right:16px;font-size:.85rem}
.footer-main a:hover{color:#fff}
.footer-copy{margin-top:16px;font-size:.75rem;color:#475569}
@media(max-width:640px){.hero h1{font-size:1.3rem}.article-card{padding:16px}.header-inner{flex-direction:column;gap:8px}}
</style>
</head>
<body>
<header class="header">
<div class="header-inner">
<a href="/" class="logo"><div class="logo-icon">{$logoChar}</div>{$siteNameSafe}</a>
<nav class="nav"><a href="{$mainSite}">商城首页</a><a href="{$mainSite}/products.php">全部工具</a><a href="{$mainSite}/blog.php">新闻资讯</a></nav>
</div>
</header>
<section class="hero">
<h1>{$brandSafe}</h1>
<p>专注海外华人私域流量运营，提供抖音、小红书、快手、B站全平台引流截流获客工具，正版授权持续更新，专业技术团队维护</p>
</section>
<div class="container">
<div class="article-list">
{$listHtml}
</div>
{$paginationHtml}
<div class="cta-bottom">
<h3>{$pName}</h3>
<p>覆盖抖音、小红书、快手、B站全平台，评论区截流、私信触达、AI矩阵克隆、批量发布，正版授权持续更新，专业技术团队维护</p>
<a href="{$productLink}" target="_blank" rel="noopener">了解产品详情 ¥{$pPrice} →</a>
</div>
</div>
<footer class="footer">
<div class="footer-inner">
<div class="footer-main">
<a href="{$mainSite}">DLK引流工具站</a>
<a href="{$mainSite}/products.php">全部工具</a>
<a href="{$mainSite}/blog.php">新闻资讯</a>
<a href="tencent://message/?uin=3639780070">QQ客服:3639780070</a>
</div>
<div style="margin:12px 0;font-size:.8rem;color:#64748b">主站: www.adlkwl.com | 客服QQ: 3639780070</div>
<div style="font-size:.8rem;color:#64748b;margin-bottom:12px">专注海外华人私域流量运营，提供抖音小红书快手B站引流截流获客工具。</div>
<div class="footer-links">{$subNavHtml}</div>
<div class="footer-copy">© 2026 {$siteNameSafe}. All rights reserved.</div>
</div>
</footer>
</body>
</html>
HTML;
    return $html;
}

function render_template($article, $kw, $sub, $siteName, $category, $description, $productLink, $related, $matched = null) {
    if ($matched === null) $matched = match_product($sub, $kw);
    $pName = htmlspecialchars($matched['name'], ENT_QUOTES, 'UTF-8');
    $pPrice = (int)$matched['price'];
    $productLink = htmlspecialchars($productLink, ENT_QUOTES, 'UTF-8');
    $domain = SPIDER_DOMAIN;
    $mainSite = MAIN_SITE;
    $year = date('Y');
    $date = date('Y年m月d日');
    $views = abs(crc32($kw . $sub . date('Ymd'))) % 4700 + 300;
    $title = htmlspecialchars($article['title'], ENT_QUOTES, 'UTF-8');
    $metaDesc = htmlspecialchars($article['meta_desc'], ENT_QUOTES, 'UTF-8');
    $kwSafe = htmlspecialchars($kw, ENT_QUOTES, 'UTF-8');
    $catSafe = htmlspecialchars($category, ENT_QUOTES, 'UTF-8');
    $siteNameSafe = htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8');

    $tpl = abs(crc32($sub)) % 3;
    $themes = [
        ['#6366f1','#8b5cf6','#f0f0ff','#faf5ff','#667eea','#764ba2'],
        ['#0ea5e9','#06b6d4','#ecfeff','#f0f9ff','#0284c7','#0891b2'],
        ['#f97316','#ef4444','#fff7ed','#fef2f2','#ea580c','#dc2626'],
    ];
    $t = $themes[$tpl];
    $accent = $t[0]; $accent2 = $t[1]; $bg1 = $t[2]; $bg2 = $t[3]; $grad1 = $t[4]; $grad2 = $t[5];

    $logos = ['V','D','L'];
    $logoChar = $logos[$tpl];

    $bodyHtml = '';
    $ctaInserted = false;
    foreach ($article['paragraphs'] as $i => $para) {
        $bodyHtml .= '<h2>' . htmlspecialchars($para['h2'], ENT_QUOTES, 'UTF-8') . '</h2>';
        $bodyHtml .= '<p>' . htmlspecialchars($para['p'], ENT_QUOTES, 'UTF-8') . '</p>';
        if ($i === 2 && !$ctaInserted) {
            $plSafe = $productLink;
            $bodyHtml .= '<div class="cta-box"><h3>' . $pName . '</h3>'
            . '<p>全平台引流获客解决方案，评论截流、私信触达、AI矩阵运营，正版授权持续更新</p>'
            . '<a href="' . $productLink . '" target="_blank" rel="noopener">了解详情 ¥' . $pPrice . ' →</a></div>';
            $ctaInserted = true;
        }
    }

    $relatedHtml = '';
    foreach ($related as $r) {
        $rKwEnc = urlencode($r['keyword']);
        $rKwSafe = htmlspecialchars($r['keyword'], ENT_QUOTES, 'UTF-8');
        $rSub = $r['sub'];
        $relatedHtml .= '<li><a href="https://' . $rSub . '.' . $domain . '/' . $rKwEnc . '.html">' . $rKwSafe . '</a></li>';
    }

    $coreSubs = ['douyin','xiaohongshu','kuaishou','bilibili','dysixin','xhsbiji','dyjuzhen','xhsjuzhen','ai','jieliu','huoke','yinliu','pinglun','sixin','caiji','zhibo','qunkong','fangfeng','yanghao','shipinhao'];
    $subNavHtml = '';
    foreach ($coreSubs as $sk) {
        if ($sk === $sub || !isset($GLOBALS['subdomains'][$sk])) continue;
        $sv = $GLOBALS['subdomains'][$sk];
        $subNavHtml .= '<a href="https://' . $sk . '.' . $domain . '/">' . htmlspecialchars($sv[0], ENT_QUOTES, 'UTF-8') . '</a> ';
    }

    $canonical = 'https://' . $sub . '.' . $domain . '/' . urlencode($kw) . '.html';

    $html = <<<HTML
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$title}_{$siteNameSafe}</title>
<meta name="description" content="{$metaDesc}">
<meta name="keywords" content="{$kwSafe}, {$catSafe}, 截流工具, 引流获客, 私信群发, 评论区截流, 矩阵群控">
<meta name="robots" content="index, follow">
<link rel="canonical" href="{$canonical}">
<link rel="alternate" type="application/rss+xml" title="{$siteNameSafe} RSS" href="https://{$sub}.{$domain}/feed.xml">
<meta property="og:title" content="{$title}_{$siteNameSafe}">
<meta property="og:description" content="{$metaDesc}">
<meta property="og:type" content="article">
<meta property="og:url" content="{$canonical}">
<meta property="og:site_name" content="{$siteNameSafe}">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","PingFang SC","Microsoft YaHei",sans-serif;background:#f8fafc;color:#1e293b;line-height:1.8}
a{color:{$accent};text-decoration:none}a:hover{color:{$accent2}}
.header{background:#fff;border-bottom:1px solid #e2e8f0;padding:16px 0}
.header-inner{max-width:800px;margin:0 auto;padding:0 20px;display:flex;align-items:center;justify-content:space-between}
.logo{font-size:1.1rem;font-weight:700;color:#1e293b;display:flex;align-items:center;gap:8px}
.logo-icon{width:28px;height:28px;background:linear-gradient(135deg,{$accent},{$accent2});border-radius:6px;display:flex;align-items:center;justify-content:center;color:#fff;font-size:.75rem}
.nav a{margin-left:16px;color:#64748b;font-size:.85rem}
.nav a:hover{color:{$accent}}
.container{max-width:800px;margin:0 auto;padding:24px 20px}
.breadcrumb{font-size:.8rem;color:#94a3b8;margin-bottom:16px}
.breadcrumb a{color:#64748b}
.article{background:#fff;border-radius:12px;padding:32px;border:1px solid #e2e8f0}
.article h1{font-size:1.5rem;font-weight:700;line-height:1.4;margin-bottom:12px;color:#1e293b}
.meta{font-size:.8rem;color:#94a3b8;margin-bottom:24px;padding-bottom:16px;border-bottom:1px solid #f1f5f9}
.article h2{font-size:1.15rem;font-weight:600;margin:24px 0 10px;color:#1e293b}
.article p{margin-bottom:16px;color:#334155;font-size:.95rem}
.cta-box{background:linear-gradient(135deg,{$bg1},{$bg2});border-radius:10px;padding:20px 24px;margin:20px 0;text-align:center}
.cta-box h3{font-size:1rem;font-weight:700;color:#1e293b;margin-bottom:6px}
.cta-box p{font-size:.85rem;color:#64748b;margin-bottom:10px}
.cta-box a{display:inline-block;background:linear-gradient(135deg,{$accent},{$accent2});color:#fff;padding:8px 24px;border-radius:8px;font-weight:600;font-size:.9rem}
.cta-box a:hover{opacity:.9;color:#fff}
.related{margin-top:28px;padding-top:20px;border-top:1px solid #f1f5f9}
.related h3{font-size:1rem;font-weight:600;margin-bottom:12px}
.related ul{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.related li{list-style:none}
.related a{font-size:.85rem;color:{$accent};display:block;padding:6px 0}
.cta-bottom{background:linear-gradient(135deg,{$grad1},{$grad2});border-radius:12px;padding:28px;margin-top:24px;text-align:center;color:#fff}
.cta-bottom h3{font-size:1.1rem;margin-bottom:8px}
.cta-bottom p{opacity:.9;font-size:.9rem;margin-bottom:16px}
.cta-bottom a{display:inline-block;background:#fff;color:{$accent};padding:10px 28px;border-radius:8px;font-weight:600;font-size:.9rem}
.footer{background:#0f172a;color:#94a3b8;padding:32px 0;margin-top:40px}
.footer-inner{max-width:800px;margin:0 auto;padding:0 20px}
.footer-links{display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px;font-size:.8rem}
.footer-links a{color:#94a3b8;padding:2px 8px;border:1px solid #1e293b;border-radius:4px}
.footer-links a:hover{color:#fff;border-color:{$accent}}
.footer-main a{color:#94a3b8;margin-right:16px;font-size:.85rem}
.footer-main a:hover{color:#fff}
.footer-copy{margin-top:16px;font-size:.75rem;color:#475569}
@media(max-width:640px){.article{padding:20px}.related ul{grid-template-columns:1fr}.header-inner{flex-direction:column;gap:8px}}
</style>
</head>
<body>
<header class="header">
<div class="header-inner">
<a href="/" class="logo"><div class="logo-icon">{$logoChar}</div>{$siteNameSafe}</a>
<nav class="nav"><a href="{$mainSite}">商城首页</a><a href="{$mainSite}/products.php">全部工具</a><a href="https://jiaocheng.{$domain}/">教程中心</a><a href="https://tool.{$domain}/">工具导航</a></nav>
</div>
</header>
<div class="container">
<div class="breadcrumb"><a href="/">{$siteNameSafe}</a> › {$kwSafe}</div>
<article class="article">
<h1>{$title}</h1>
<div class="meta">📅 {$date} · 📂 {$catSafe} · 👀 {$views} 阅读</div>
{$bodyHtml}
<div class="related">
<h3>🔗 相关推荐</h3>
<ul>{$relatedHtml}</ul>
</div>
</article>
<div class="cta-bottom">
<h3>{$pName}</h3>
<p>覆盖抖音、小红书、快手、B站全平台，评论区截流、私信触达、AI矩阵克隆、批量发布，正版授权持续更新，专业技术团队维护</p>
<a href="{$productLink}" target="_blank" rel="noopener">了解产品详情 ¥{$pPrice} →</a>
</div>
</div>
<footer class="footer">
<div class="footer-inner">
<div class="footer-main">
<a href="{$mainSite}">DLK引流工具站</a>
<a href="{$mainSite}/products.php">全部工具</a>
<a href="{$mainSite}/blog.php">新闻资讯</a>
<a href="tencent://message/?uin=3639780070&Site=qq&Menu=yes">QQ客服:3639780070</a>
</div>
<div style="margin-top:12px;font-size:0.8rem;color:#64748b;line-height:1.6">
主站: <a href="{$mainSite}" style="color:#94a3b8">www.adlkwl.com</a> | 客服QQ: 3639780070<br>
专注海外华人私域流量运营，提供抖音小红书快手B站引流截流获客工具
</div>
<div class="footer-links" style="margin-top:16px">{$subNavHtml}</div>
<div class="footer-copy">&copy; {$year} {$siteNameSafe}. All rights reserved.</div>
</div>
</footer>
</body>
</html>
HTML;

    return $html;
}
