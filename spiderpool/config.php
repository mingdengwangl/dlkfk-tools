<?php
// ============ 蜘蛛池配置 ============

// 从 settings.json 加载自定义配置
$_spSettings = [];
$_spSettingsFile = __DIR__ . '/data/settings.json';
if (file_exists($_spSettingsFile)) {
    $_spSettings = json_decode(file_get_contents($_spSettingsFile), true) ?: [];
}

define('MAIN_SITE', $_spSettings['main_site'] ?? 'https://www.adlkwl.com');
// 动态识别当前访问的主域名（支持dlkfk.cn/dlkseo.com/yinliutools.com）
$_host = $_SERVER['HTTP_HOST'] ?? '';
if (preg_match('/(dlkfk\.cn|dlkseo\.com|yinliutools\.com)$/i', $_host, $_m)) {
    define('SPIDER_DOMAIN', strtolower($_m[1]));
} else {
    define('SPIDER_DOMAIN', $_spSettings['spider_domain'] ?? 'dlkfk.cn');
}

define('CACHE_DIR', __DIR__ . '/cache');
define('KEYWORD_DIR', __DIR__ . '/keywords');
define('USE_CACHE', ($_spSettings['use_cache'] ?? '1') === '1');
define('CACHE_TIME', (int)(($_spSettings['cache_time_days'] ?? 7) * 86400));

define('RELATED_COUNT', (int)($_spSettings['related_count'] ?? 8));

// 子站配置：slug => [显示名, 分类, 关键词文件, 描述]
$GLOBALS['subdomains'] = [
    // 国内平台专区（对应主站商品线）
    'douyin'     => ['抖音引流专区', '抖音引流', 'douyin.txt', '抖音评论区截流、直播间采集、私信群发、矩阵克隆工具'],
    'xiaohongshu'=> ['小红书引流专区', '小红书引流', 'xiaohongshu.txt', '小红书笔记截流、评论采集、私信群发、AI矩阵克隆'],
    'kuaishou'   => ['快手引流专区', '快手引流', 'kuaishou.txt', '快手评论区采集、直播间截流、群控留痕、数据采集'],
    'bilibili'   => ['B站引流专区', 'B站引流', 'bilibili.txt', 'B站评论截流、弹幕采集、私信群发、UP主获客'],
    'dysixin'    => ['抖音私信专区', '抖音私信', 'dysixin.txt', '抖音私信群发、批量导入、多账号轮换、话术管理'],
    'xhsbiji'    => ['小红书笔记专区', '小红书笔记', 'xhsbiji.txt', '小红书笔记克隆、AI改写、批量发布、矩阵运营'],
    'kszhibo'    => ['快手直播专区', '快手直播', 'kszhibo.txt', '快手直播间截流、观众采集、实时监控、精准获客'],
    'dyjuzhen'   => ['抖音矩阵专区', '抖音矩阵', 'dyjuzhen.txt', '抖音矩阵克隆、多账号群控、批量发布、指纹防封'],
    'xhsjuzhen'  => ['小红书矩阵专区', '小红书矩阵', 'xhsjuzhen.txt', '小红书矩阵克隆、群控留痕、批量运营、防关联'],
    'pingtai'    => ['多平台聚合专区', '多平台获客', 'pingtai.txt', '抖音小红书快手B站多平台统一获客、聚合管理'],
    // 功能工具专区（中英混合关键词）
    'jieliu'     => ['截流工具大全', '截流工具', 'jieliu.txt', '全平台评论区截流、直播间截流、搜索截流工具'],
    'yinliu'     => ['引流工具大全', '引流工具', 'yinliu.txt', '全平台引流获客工具、私域引流、精准获客'],
    'huoke'      => ['获客工具大全', '获客工具', 'huoke.txt', '全平台精准获客、客户采集、私信群发工具'],
    'pinglun'    => ['评论区截流', '评论截流', 'pinglun.txt', '抖音小红书快手B站评论区自动私信截流'],
    'sixin'      => ['私信群发工具', '私信群发', 'sixin.txt', '全平台自动私信群发、批量触达、精准获客'],
    'caiji'      => ['数据采集工具', '数据采集', 'caiji.txt', '粉丝采集、评论采集、直播间数据采集工具'],
    'zhibo'      => ['直播间引流', '直播引流', 'zhibo.txt', '直播间截流、弹幕采集、观众引流工具'],
    'danmu'      => ['弹幕采集工具', '弹幕采集', 'danmu.txt', '直播弹幕实时采集、观众数据抓取工具'],
    'qunkong'    => ['矩阵群控工具', '矩阵群控', 'qunkong.txt', '多账号矩阵管理、批量发布、群控系统'],
    'ai'         => ['AI矩阵创作', 'AI创作', 'ai.txt', 'AI批量生成内容、矩阵克隆发布、智能创作工具'],
    // 教程方法专区（SEO长尾内容）
    'jiaocheng'  => ['引流教程中心', '引流教程', 'jiaocheng.txt', '全平台引流截流获客实操教程'],
    'fangfa'     => ['获客方法大全', '获客方法', 'fangfa.txt', '各平台精准获客方法与技巧'],
    'jiqiao'     => ['引流技巧分享', '引流技巧', 'jiqiao.txt', '实战引流技巧与运营经验分享'],
    'gonglue'    => ['平台运营攻略', '运营攻略', 'gonglue.txt', '抖音小红书快手B站运营攻略'],
    'shizhan'    => ['实操案例分享', '实操案例', 'shizhan.txt', '引流截流获客真实案例与数据复盘'],
    'wenzhang'   => ['引流文章中心', '引流文章', 'wenzhang.txt', '引流截流获客干货文章'],
    'baike'      => ['引流百科', '引流百科', 'baike.txt', '引流截流获客知识百科'],
    'wenda'      => ['引流问答', '引流问答', 'wenda.txt', '引流截流获客常见问题解答'],
    'zixun'      => ['行业资讯', '行业资讯', 'zixun.txt', '引流获客行业最新资讯动态'],
    'tool'       => ['工具导航', '工具导航', 'tool.txt', '全平台引流截流获客工具导航大全'],
    'shipinhao' => ['视频号引流专区', '视频号引流', 'shipinhao.txt', '微信视频号截流、评论采集、私信群发、矩阵运营工具'],
    'zhihu' => ['知乎引流专区', '知乎引流', 'zhihu.txt', '知乎回答截流、文章推广、精准获客、盐值提升工具'],
    'weibo' => ['微博引流专区', '微博引流', 'weibo.txt', '微博超话截流、评论采集、私信群发、热点营销工具'],
    'xianyu' => ['闲鱼引流专区', '闲鱼引流', 'xianyu.txt', '闲鱼商品截流、私信群发、鱼塘引流、批量发布工具'],
    'yanghao' => ['账号养号专区', '养号技术', 'yanghao.txt', '抖音小红书快手新号养号、权重提升、防封养号教程与工具'],
    'fangfeng' => ['防封技术专区', '防封技术', 'fangfeng.txt', '账号防封、环境隔离、指纹浏览器、IP代理防封方案'],
    'huashu' => ['营销话术专区', '营销话术', 'huashu.txt', '私信话术、评论话术、直播间话术、成交话术模板与生成工具'],
    'dailiip' => ['代理IP专区', '代理IP', 'dailiip.txt', '静态住宅IP、动态IP代理、指纹浏览器搭配、多账号IP隔离方案'],
    'dianshang' => ['电商引流专区', '电商引流', 'dianshang.txt', '淘宝拼多多京东电商引流、站外获客、私域转化工具'],
    'jiaoyu' => ['教育引流专区', '教育引流', 'jiaoyu.txt', '教育培训获客、课程推广、招生引流、精准家长客户获取'],
    'yimei' => ['医美引流专区', '医美引流', 'yimei.txt', '医美机构获客、项目推广、精准客户引流、私域运营工具'],
    'qiche' => ['汽车引流专区', '汽车引流', 'qiche.txt', '汽车销售获客、二手车引流、4S店推广、精准客户采集工具'],
    'fangchan' => ['房产引流专区', '房产引流', 'fangchan.txt', '房产中介获客、楼盘推广、租房引流、精准客户采集工具'],
    'jinrong' => ['金融引流专区', '金融引流', 'jinrong.txt', '金融贷款获客、理财推广、保险引流、精准客户获取工具'],
    'fuzhuang' => ['服装引流专区', '服装引流', 'fuzhuang.txt', '服装批发零售获客、穿搭推广、私域运营、精准客户引流'],
    'meishi' => ['美食引流专区', '美食引流', 'meishi.txt', '餐饮获客、外卖推广、探店引流、私域复购运营工具'],
    'lvyou' => ['旅游引流专区', '旅游引流', 'lvyou.txt', '旅行社获客、景点推广、定制游引流、精准客户采集工具'],
    'jiuye' => ['就业招聘引流', '招聘引流', 'jiuye.txt', '招聘获客、猎头引流、求职者采集、人力资源推广工具'],
    'ziyuan' => ['资源分享专区', '资源分享', 'ziyuan.txt', '引流工具资源、教程素材、软件下载、行业资料分享中心'],
    'gongjubox' => ['引流工具箱', '工具箱', 'gongjubox.txt', '全平台引流工具合集、软件下载、使用教程、工具对比测评'],

];

// 主站产品链接映射
$GLOBALS['main_products'] = [
    'douyin'     => MAIN_SITE . '/products.php?cat=douyin',
    'xiaohongshu'=> MAIN_SITE . '/products.php?cat=xiaohongshu',
    'kuaishou'   => MAIN_SITE . '/products.php?cat=kuaishou',
    'bilibili'   => MAIN_SITE . '/products.php?cat=bilibili',
    'dysixin'    => MAIN_SITE . '/products.php?cat=douyin',
    'xhsbiji'    => MAIN_SITE . '/products.php?cat=xiaohongshu',
    'kszhibo'    => MAIN_SITE . '/products.php?cat=kuaishou',
    'dyjuzhen'   => MAIN_SITE . '/products.php?cat=douyin',
    'xhsjuzhen'  => MAIN_SITE . '/products.php?cat=xiaohongshu',
    'pingtai'    => MAIN_SITE . '/products.php',
    'jieliu'     => MAIN_SITE . '/products.php',
    'yinliu'     => MAIN_SITE . '/products.php',
    'huoke'      => MAIN_SITE . '/products.php',
    'pinglun'    => MAIN_SITE . '/products.php?cat=douyin',
    'sixin'      => MAIN_SITE . '/products.php',
    'caiji'      => MAIN_SITE . '/products.php',
    'zhibo'      => MAIN_SITE . '/products.php?cat=douyin',
    'danmu'      => MAIN_SITE . '/products.php',
    'qunkong'    => MAIN_SITE . '/products.php?cat=juzhen',
    'ai'         => MAIN_SITE . '/products.php?cat=ai-tools',
    'jiaocheng'  => MAIN_SITE . '/blog.php',
    'fangfa'     => MAIN_SITE . '/blog.php',
    'jiqiao'     => MAIN_SITE . '/blog.php',
    'gonglue'    => MAIN_SITE . '/blog.php',
    'shizhan'    => MAIN_SITE . '/blog.php',
    'wenzhang'   => MAIN_SITE . '/blog.php',
    'baike'      => MAIN_SITE . '/blog.php',
    'wenda'      => MAIN_SITE . '/blog.php',
    'zixun'      => MAIN_SITE . '/blog.php',
    'tool'       => MAIN_SITE . '/products.php',
    'shipinhao' => MAIN_SITE . '/products.php',
    'zhihu' => MAIN_SITE . '/products.php',
    'weibo' => MAIN_SITE . '/products.php',
    'xianyu' => MAIN_SITE . '/products.php',
    'yanghao' => MAIN_SITE . '/products.php',
    'fangfeng' => MAIN_SITE . '/products.php',
    'huashu' => MAIN_SITE . '/products.php',
    'dailiip' => MAIN_SITE . '/products.php',
    'dianshang' => MAIN_SITE . '/products.php',
    'jiaoyu' => MAIN_SITE . '/products.php',
    'yimei' => MAIN_SITE . '/products.php',
    'qiche' => MAIN_SITE . '/products.php',
    'fangchan' => MAIN_SITE . '/products.php',
    'jinrong' => MAIN_SITE . '/products.php',
    'fuzhuang' => MAIN_SITE . '/products.php',
    'meishi' => MAIN_SITE . '/products.php',
    'lvyou' => MAIN_SITE . '/products.php',
    'jiuye' => MAIN_SITE . '/products.php',
    'ziyuan' => MAIN_SITE . '/products.php',
    'gongjubox' => MAIN_SITE . '/products.php',

];

// ============ 辅助函数 ============

function get_current_sub() {
    $sub = $_SERVER['SUBDOMAIN'] ?? '';
    if (!$sub || $sub === 'www') {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $parts = explode('.', $host);
        if (count($parts) > 2) $sub = $parts[0];
    }
    if (!$sub || $sub === 'www') $sub = 'douyin';

    $subs = $GLOBALS['subdomains'];
    if (isset($subs[$sub])) return $sub;

    $keys = array_keys($subs);
    return $keys[abs(crc32($sub)) % count($keys)];
}

function get_keywords($sub) {
    static $cache = [];
    if (isset($cache[$sub])) return $cache[$sub];

    $config = $GLOBALS['subdomains'][$sub] ?? null;
    if (!$config) return [];

    $file = KEYWORD_DIR . '/' . $config[2];
    if (!file_exists($file)) return [];

    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $lines = array_filter(array_map('trim', $lines));
    $cache[$sub] = array_values($lines);
    return $cache[$sub];
}

// ============ 商品库（用于关键词精准匹配） ============
// slug => [商品名, 价格, 匹配权重词组]
$GLOBALS['product_catalog'] = [
    // 抖音线（4个产品）
    'deb1dcb0' => ['抖音综合引流工具', 258, ['抖音综合', '抖音引流', '抖音截流', '抖音获客', '抖音直播间', '抖音养号', '评论区截流', '评论截流', '抖音监控', '抖音采集']],
    'b2fb6387' => ['抖音群控私信系统', 238, ['抖音群控', '抖音多账号', '抖音批量私信', '抖音群发', '群控私信', '抖音关注', '抖音点赞']],
    'ai-ai' => ['抖音AI矩阵克隆发布工具', 238, ['抖音矩阵', '抖音克隆', '抖音ai', '抖音批量发布', 'ai改写', '指纹防封', 'ai矩阵', '视频搬运', '图文克隆']],
    'aa7bc2f7' => ['抖音评论区自动私信工具', 238, ['抖音评论', '抖音私信', '评论自动回复', '自动首评', '抖音评论采集', '评论区私信']],
    // 小红书线（3个产品）
    'e72a8751' => ['小红书综合引流工具', 258, ['小红书综合', '小红书引流', '小红书截流', '小红书获客', '小红书笔记', '小红书养号', '小红书采集', '小红书监控']],
    'ai-ai-2' => ['小红书AI矩阵克隆发布工具', 238, ['小红书矩阵', '小红书克隆', '小红书ai', '小红书批量发布', '笔记克隆', '笔记搬运', '指纹防封', 'ai改写']],
    'ai-100-ai' => ['小红书AI图文创作发布工具', 238, ['小红书创作', 'ai图文', '小红书发布', '过检测', 'ai写作', '图文创作', '手机扫码发布']],
    // B站（1个）
    'b-bilibili' => ['B站综合引流获客工具', 238, ['b站', 'bilibili', '哔哩', '弹幕', 'b站引流', 'b站截流', '弹幕采集', 'b站私信']],
    // 快手（1个）
    'e64b2b11' => ['快手综合引流工具', 238, ['快手综合', '快手引流', '快手截流', '快手获客', '快手直播间', '快手养号', '快手评论', '快手采集']],
];

// 子站默认商品（无关键词命中时的兜底）
$GLOBALS['sub_default_product'] = [
    // 平台专区
    'douyin' => 'deb1dcb0', 'xiaohongshu' => 'e72a8751', 'kuaishou' => 'e64b2b11', 'bilibili' => 'b-bilibili',
    'dysixin' => 'aa7bc2f7', 'xhsbiji' => 'ai-ai-2', 'kszhibo' => 'e64b2b11', 'dyjuzhen' => 'ai-ai',
    'xhsjuzhen' => 'ai-ai-2', 'pingtai' => 'deb1dcb0',
    // 功能专区
    'jieliu' => 'deb1dcb0', 'yinliu' => 'e72a8751', 'huoke' => 'e64b2b11', 'pinglun' => 'aa7bc2f7',
    'sixin' => 'b2fb6387', 'caiji' => 'deb1dcb0', 'zhibo' => 'e64b2b11', 'danmu' => 'b-bilibili',
    'qunkong' => 'b2fb6387', 'ai' => 'ai-ai',
    // 内容专区
    'jiaocheng' => 'deb1dcb0', 'fangfa' => 'e72a8751', 'jiqiao' => 'deb1dcb0', 'gonglue' => 'ai-ai',
    'shizhan' => 'e64b2b11', 'wenzhang' => 'e72a8751', 'baike' => 'deb1dcb0', 'wenda' => 'deb1dcb0',
    'zixun' => 'ai-ai', 'tool' => 'deb1dcb0',
    // 新平台
    'shipinhao' => 'deb1dcb0', 'zhihu' => 'e72a8751', 'weibo' => 'b2fb6387', 'xianyu' => 'e72a8751',
    // 技术细分
    'yanghao' => 'deb1dcb0', 'fangfeng' => 'ai-ai', 'huashu' => 'b2fb6387', 'dailiip' => 'ai-ai',
    // 行业垂直（全部推抖音综合工具，因为是最通用的获客工具）
    'dianshang' => 'deb1dcb0', 'jiaoyu' => 'e72a8751', 'yimei' => 'e72a8751', 'qiche' => 'deb1dcb0',
    'fangchan' => 'e72a8751', 'jinrong' => 'b2fb6387', 'fuzhuang' => 'e72a8751', 'meishi' => 'e64b2b11',
    'lvyou' => 'e72a8751', 'jiuye' => 'b2fb6387',
    // 资源工具
    'ziyuan' => 'deb1dcb0', 'gongjubox' => 'deb1dcb0',
];

/**
 * 关键词 → 具体商品 精准匹配（打分制，命中越多越优先）
 * 返回 [slug, 商品名, 价格]
 */
function match_product($sub, $keyword = '') {
    $catalog = $GLOBALS['product_catalog'];
    $best = null;
    $bestScore = 0;

    if ($keyword) {
        $kw = mb_strtolower($keyword, 'UTF-8');
        foreach ($catalog as $slug => $info) {
            $score = 0;
            foreach ($info[2] as $needle) {
                if (mb_stripos($kw, $needle, 0, 'UTF-8') !== false) {
                    // 长词权重更高，避免"ai"误命中"ai矩阵"
                    $score += mb_strlen($needle, 'UTF-8');
                }
            }
            if ($score > $bestScore) { $bestScore = $score; $best = $slug; }
        }
    }

    if ($best === null) {
        $best = $GLOBALS['sub_default_product'][$sub] ?? 'all-platform-group';
    }

    $info = $catalog[$best];
    return ['slug' => $best, 'name' => $info[0], 'price' => $info[1]];
}

/**
 * 关键词 → 商品详情页直达链接（不再落泛列表页）
 */
function get_main_product_link($sub, $keyword = '') {
    $p = match_product($sub, $keyword);
    return MAIN_SITE . '/product.php?slug=' . $p['slug'];
}

function get_related_keywords($currentSub, $currentKw, $count = 8) {
    $related = [];
    $sameKws = get_keywords($currentSub);
    $sameKws = array_diff($sameKws, [$currentKw]);

    if (count($sameKws) >= $count) {
        $sameKws = array_values(array_unique($sameKws));
        $pick = min($count, count($sameKws));
        $keys = array_rand(array_flip($sameKws), $pick);
        foreach ((array)$keys as $kw) {
            $related[] = ['sub' => $currentSub, 'keyword' => $kw];
        }
    } else {
        foreach ($sameKws as $kw) {
            $related[] = ['sub' => $currentSub, 'keyword' => $kw];
        }
        $need = $count - count($related);
        $otherSubs = array_diff(array_keys($GLOBALS['subdomains']), [$currentSub]);
        shuffle($otherSubs);
        foreach ($otherSubs as $os) {
            if ($need <= 0) break;
            $okws = get_keywords($os);
            if ($okws) {
                $rk = $okws[array_rand($okws)];
                $related[] = ['sub' => $os, 'keyword' => $rk];
                $need--;
            }
        }
    }
    return $related;
}
