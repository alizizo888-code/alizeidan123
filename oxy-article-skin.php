<?php
/**
 * قوالب علي للمقالات على كل المواقع من ملف واحد (أكسجين + متقن + الفرعيين) — 2027-01-01.
 * كل قوالب علي شغالة بالدور (59):
 *   1..40  = قوالب 12 ديسمبر (8 تصميمات × 5 أشكال) = wp-content/oxy-tpl/oxygen-article-template-v4.php على أكسجين. 5 من كل 10.
 *   41..49 = القوالب التسعة (oxy-article-kit.php) بلون الموقع، والرأس والمتن والخلفية بيتبدلوا. 3 من كل 10.
 *   50..59 = قوالب العشر مواقع الكاملة (إتقان، أمانة، السريع…) بألوانها. 2 من كل 10.
 *   مقالات الخزانات والتنظيف والكور: من 41..59 بس.
 * - المقال من 2026-12-26 وطالع. الأقدم زي ما هو. عرض بس: المخزّن والروابط ما بيتغيروش. القالب الأبيض ما يتستخدمش للجديد.
 * معاينة: ?oxyv=1..59 (من غير فهرسة). الإيقاف لموقع: update_option('oxy_skin_articles','0').
 */
if (!defined('ABSPATH')) { exit; }
if (!class_exists('Oxy_Article_Skin')) {
final class Oxy_Article_Skin {
    const TPL = '/home/u283616892/domains/oxygen11.com/public_html/wp-content/oxy-tpl/oxygen-article-template-v4.php';
    const APP = 'https://oxygen11.com/wp-content/plugins/oxygen-ac-automation-new/app/index.html';
    const NINE = ['engaz', 'hboob', 'app', 'siantak', 'frost', 'guide', 'pack', 'areas', 'alfa'];
    const TEN = [['engaz', '#a02f16'], ['hboob', '#a07f16'], ['app', '#71a016'], ['siantak', '#21a016'], ['frost', '#16a05c'], ['guide', '#1694a0'], ['pack', '#1644a0'], ['areas', '#3916a0'], ['engaz', '#8a16a0'], ['hboob', '#a01667']];   // إتقان، أمانة، السريع، الحجاز، بروج، النخيل، روابي، الفجر، المرسى، ثقة
    static function boot() { add_action('template_redirect', [__CLASS__, 'route'], 0); }
    static function kit() { if (!class_exists('Oxy_Article_Kit')) { $f = __DIR__ . '/oxy-article-kit.php'; if (!is_readable($f)) { return false; } require_once $f; } return class_exists('Oxygen_Network'); }
    static function route() {
        if (!is_singular('post') || is_admin() || is_feed() || is_preview() || isset($_GET['oxyskin']) || isset($_GET['oxyt']) || isset($_GET['oxytpl']) || get_option('oxy_skin_articles', '1') === '0') { return; }
        $prev = isset($_GET['oxyv']) ? (int) $_GET['oxyv'] : 0; if ($prev < 1 || $prev > 59) { $prev = 0; } $h = '';
        try {
            if (!self::kit()) { return; } $p = get_queried_object(); if (post_password_required($p) || (!$prev && !Oxy_Article_Kit::article_wanted($p))) { return; }
            $t = $prev ?: self::pick($p); $k = $t > 40 && $t < 50 ? self::NINE[$t - 41] : ''; if ($t >= 50) { list($k, $c) = self::TEN[$t - 50]; Oxy_Article_Kit::$force = [$k, $c]; }
            $h = Oxy_Article_Kit::article_page($p, $k ?: Oxy_Article_Kit::article_plan($p)['skin'], $prev > 0);
            if ($t <= 40) { try { $x = self::tpl($p, $t, $h); if ($x !== '') { $h = $x; } } catch (Throwable $e) { error_log('oxy-article-skin 40: ' . $e->getMessage()); } }
        } catch (Throwable $e) { error_log('oxy-article-skin: ' . $e->getMessage()); rewind_posts(); return; }   // أي عطل: القالب العادي يشتغل
        status_header(200); header('Content-Type: text/html; charset=utf-8'); echo $h; exit;
    }
    /** رقم القالب 1..59. المقالات ورا بعض بتتبدل بين المجموعات (40 ← تسعة ← 40 ← عشرة…)، ومفيش قالب بيتكرر في نفس اليوم، وكل يوم بيكمّل الدور من مكان تاني. */
    static function pick($p) {
        $m = (array) get_post_meta($p->ID, '_oxyd', true); $f = ($m['type'] ?? '') === 'field';
        $d = intdiv((int) strtotime(substr((string) $p->post_date, 0, 10) . ' 00:00:00 UTC'), 86400); return self::slot($d, (int) sprintf('%u', crc32('t59|' . home_url('/'))), Oxy_Article_Kit::article_ordinal($p), $f);
    }
    static function slot($d, $s, $n, $f = false) {
        $o = ($s + $d * 3) % 10; $c = ['T' => 0, 'K' => 0, 'S' => 0]; $w = 'T';
        for ($i = 0; $i <= $n; $i++) { $w = 'TKTSTKTSTK'[($o + $i) % 10]; $c[$w]++; }
        if ($w === 'T' && !$f) { $t = $s % 40 + $d * 15 + $c['T']; return ($t * 11) % 40 + 1; }   // 11: تصميم غير وشكل غير كل مرة، وبيلف على الأربعين كلهم
        if ($w === 'T') { return 41 + ($s + $d * 4 + 4 + $n) % 9; }
        return $w === 'K' ? 41 + ($s + $d * 4 + $c['K']) % 9 : 50 + ($s + $d * 3 + $c['S'] * 3) % 10;
    }
    static function body($c) {   // متن المقال للقالب: من غير مسار الصفحة، والأسئلة بالشكل اللي القالب بيحوّله أكورديون
        $c = preg_replace('#<nav class="oxyd-crumbs">.*?</nav>#su', '', do_shortcode((string) $c)); $q = '';
        $c = preg_replace_callback('#<details class="oxyd-q">\s*<summary>(.*?)</summary>\s*<p>(.*?)</p>\s*</details>#su', function ($m) use (&$q) { $q .= '<h3>' . $m[1] . '</h3><p>' . $m[2] . '</p>'; return ''; }, $c);
        $c = preg_replace('#<div class="oxyd-cta">.*?</div>#su', '', $c);
        return $q === '' ? $c : preg_replace('#<h2[^>]*>\s*أسئلة شائعة\s*</h2>(\s*<div class="oxyd-faq">\s*</div>)?#u', '', $c, 1) . '<h2>أسئلة شائعة</h2>' . $q;
    }
    static function tpl($p, $t, $page) {
        if (!class_exists('Oxy_Article_Tpl2')) { if (!is_readable(self::TPL)) { return ''; } require_once self::TPL; }
        $title = get_the_title($p); $host = preg_replace('#^www\.#', '', (string) wp_parse_url(home_url('/'), PHP_URL_HOST)); $ox = $host === 'oxygen11.com'; $cold = (bool) preg_match('/غرف|ثلاج|فريزر|تجميد/u', $title);
        // نوع العميل: من العنوان بعد ما نشيل «شركة» بتاعتنا، وإلا اختيار ثابت للمقال
        $cl = preg_replace('/(أفضل\s+)?شركة/u', '', $title); $seg = '';
        foreach (['hospital' => 'مستشفى|عيادة|عيادات', 'hotel' => 'فندق|فنادق', 'factory' => 'مصنع|مصانع|ورش', 'warehouse' => 'مستودع|مخازن', 'shop' => 'محل|مطعم|مطاعم|سوبر|مقاهي', 'company' => 'شركات|مكتب|مكاتب', 'home' => 'منزل|منازل|فيلا|فلل|شقق|بيت'] as $k => $r) { if (preg_match("/$r/u", $cl)) { $seg = $k; break; } }
        if ($seg === '') { $P = $cold ? ['warehouse', 'shop', 'hotel', 'factory'] : ['home', 'company', 'hotel', 'shop', 'home', 'home', 'factory']; $seg = $P[abs(crc32('seg' . $p->ID)) % count($P)]; }
        $tf = function ($x) use ($cold) { return $cold ? $x : str_replace(['التبريد', 'تبريد'], ['البرودة', 'برودة'], $x); };   // «ضعف التبريد» في مقال مكيف مش غرفة تبريد
        $G = $_GET; $_GET['oxyt'] = (string) $t; $_GET['oxyseg'] = $seg; add_filter('the_title', $tf, 99);
        if (have_posts()) { the_post(); } $o = Oxy_Article_Tpl2::filter(self::body($p->post_content)); remove_filter('the_title', $tf, 99); $_GET = $G; rewind_posts();
        if (strpos($o, 'class="oxt2 ') === false) { return ''; }
        $e = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
        // العنوان الحقيقي هو عنوان الصفحة الكبير، وجملة القطاع تحته
        $o = preg_replace_callback('#<p class="oxt2-h">(.*?)</p>#su', function ($m) use ($e, $title) { return '<h1 class="oxt2-h">' . $e($title) . '</h1><p class="oxt2-sub">' . $m[1] . '</p>'; }, $o, 1);
        $o = preg_replace('#(id="oxt-art">.*?<h2 class="oxt2-st">).*?</h2>#su', '$1تفاصيل الخدمة</h2>', $o, 1);
        $o = preg_replace('#<section class="oxt2-faq oxt2-pfaq".*?</section>#su', '', $o);   // علي: الأسئلة قليلة — أسئلة المقال نفسه بس
        // التصميم النحيف كان أوله من غير أزرار طلب: نحط نفس الأزرار تحت المقدمة
        if (strpos($o, '<section class="oxt2-slim">') !== false && preg_match('#<div class="oxt2-btns">.*?</div>#su', $o, $B)) { $o = preg_replace_callback('#(<section class="oxt2-slim">.*?<p class="oxt2-lead">.*?</p>)#su', function ($m) use ($B) { return $m[1] . $B[0]; }, $o, 1); }
        // رقم المقال من نفس جدول الأرقام بتاع باقي القوالب
        if (preg_match('#href="tel:(\d+)"#', $page, $a) && preg_match('#wa\.me/(\d+)#', $page, $b)) { $N = Oxy_Article_Tpl2::nums($p->ID); $o = str_replace([$N['wa'] . '?', 'data-wa="' . $N['wa'] . '"', 'tel:' . $N['phone'] . '"', '>' . $N['phone'] . '<', '</svg>' . $N['phone'] . '</a>'], [$b[1] . '?', 'data-wa="' . $b[1] . '"', 'tel:' . $a[1] . '"', '>' . $a[1] . '<', '</svg>' . $a[1] . '</a>'], $o); }
        if (!$ox) {   // باقي المواقع: اسم الموقع وتطبيقه، ومشهد مرسوم بدل البانر (البانرات عليها اسم أكسجين)
            $id = Oxygen_Network::current_id(); $br = Oxygen_Network::registry()[$id]['name'] ?? get_bloginfo('name');
            $o = str_replace([self::APP, rawurlencode('أكسجين'), 'أكسجين'], [Oxy_Article_Kit::app(), rawurlencode($br), $br], $o);
            if (strpos($o, '-img">') === false && class_exists('Oxygen_Visuals')) {
                $u = $e(Oxygen_Visuals::url($cold ? 'fridge' : 'ac', Oxygen_Visuals::variant_for($p->ID), true)); $img = '<img src="' . $u . '" alt="' . $e($title) . '" width="1200" height="630" decoding="async" fetchpriority="high">';
                $o = str_replace(['<section class="oxt2-hb">', '<section class="oxt2-hero">', '<section class="oxt2-hd">'], ['<section class="oxt2-hb"><div class="oxt2-hb-img">' . $img . '</div>', '<section class="oxt2-hero"><div class="oxt2-hero-img">' . $img . '</div>', '<section class="oxt2-hd"><div class="oxt2-hd-bg" style="background-image:url(' . $u . ')"></div>'], $o);
            }
        }
        // الصفحة: رأس وذيل الموقع من القالب الجاهز، والوسط = القالب المختار
        $i = strpos($page, '<header class="top'); $f = strpos($page, '<footer>'); if ($i === false || $f === false || !preg_match('#<nav class="nav w">.*?</nav>#su', $page, $nav)) { return ''; }
        $head = str_replace('</head>', '<style>' . self::CSS . '</style></head>', substr($page, 0, $i)); $head = preg_replace('#<div class="tbar">.*$#su', '', $head);
        $foot = preg_replace('#<nav class="fbar">.*?</nav>#su', '', substr($page, $f));
        return $head . '<header class="top t40 t40-' . (intdiv($t - 1, 8)) . '">' . $nav[0] . '</header><main class="w t40-main">' . $o . '</main>' . $foot;
    }
    const CSS = '.t40{background:#0e7490!important;color:#fff!important;border:0!important;position:sticky;top:0;z-index:60;box-shadow:0 4px 16px rgba(15,23,42,.18)}.t40-1{background:#0b0b0f!important}.t40-2{background:#fbfbfd!important;color:#1d1d1f!important}.t40-3{background:#064e3b!important}.t40-4{background:#1f2937!important}.t40 .nav{padding:10px 16px}.t40 .nav a{color:inherit!important}.t40 .navcall{background:#f59e0b!important;color:#1f1300!important}.t40 .dot{background:#f59e0b}.t40-main{max-width:1080px;padding-top:14px}.t40-main .oxt2 .oxt2-h{margin:0 0 6px}.oxt2-sub{font-weight:800;font-size:16px;margin:0 0 8px;color:var(--a)}.oxt2-hero .oxt2-sub,.oxt2-hb .oxt2-sub,.oxt2-slim .oxt2-sub{color:var(--p)}.t40-main .oxt2 .oxt2-hd .oxt2-sub{color:#fde68a}.t40-main h2{margin:26px 0 10px}.t40-main section{scroll-margin-top:80px}.t40-main .oxt2-art .oxyd-card,.t40-main .oxt2-art .oxyd-box{margin:0 0 12px}.t40-main .oxyd-cols,.t40-main .oxyd-grid{grid-template-columns:1fr}.t40-main .oxyd-steps>li:before{display:none!important}.t40-main .oxt2-art ol ul li{counter-increment:none;background:var(--bg);padding:9px 34px 9px 12px}.t40-main .oxt2-art ol ul li:before{content:"";right:12px;top:18px;width:10px;height:10px;background:var(--p)}.t40-main .oxyd-steps>li{padding:12px 14px!important}@media(max-width:760px){.t40-main{padding-left:10px;padding-right:10px}.t40-main .oxt2-hero,.t40-main .oxt2-hd{padding:20px 16px}.t40-main .oxt2-btns{display:grid;grid-template-columns:1fr 1fr;width:100%}.t40-main .oxt2-b{justify-content:center;padding:13px 8px}.t40-main .oxt2 section .oxt2-b.book{order:-1;grid-column:1/-1;background:#f59e0b!important;color:#1f1300!important;border:0;font-size:17px}.t40-main .oxt2-b.ai{grid-column:1/-1}.t40-main .oxt2-art{padding:16px 14px}#oxc-fab{bottom:86px!important;width:48px!important;height:48px!important;font-size:22px!important}}';
}
Oxy_Article_Skin::boot();
}
if (is_readable(__DIR__ . '/oxy-call.php')) { require_once __DIR__ . '/oxy-call.php'; }   // زرار «كلّمنا الآن» على كل المواقع
