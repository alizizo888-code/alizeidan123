<?php
/**
 * Plugin Name: مركز الواتساب — إضافات (ردود جاهزة بالصوت + فولدرات الستوري)
 * Description: «🤖 مساعد الواتساب» بينفّذ أوامر جوه المركز بس (بحث، إرسال، جماعي، إيقاف/تشغيل الرد الآلي)؛ «🎙️ ردود جاهزة» نص + صوت لكل الحالات، تتبعت في المحادثة أو لرقم تاني؛ و«🖼️ فولدرات الستوري» رفع/تنزيل صور حالات الواتساب اللي بتتنشر 3 مرات في اليوم. بيشتغل فوق «مركز الواتساب» من غير ما يعدّل ملفاته — قفل الإضافة دي = رجوع كامل.
 * Version: 1.85.0
 * Author: Oxygen / Mutqan
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) exit;
define('MWCA_VER', '1.85.0');

add_action('plugins_loaded', function () {
    if (!defined('MWC_NS') || !class_exists('MWC_Users')) return;   // مركز الواتساب لازم يكون شغال
    require_once __DIR__ . '/class-mwc-ws.php';   // الحسابات المنفصلة (أكسجين / ESOO / جديد)
    require_once __DIR__ . '/class-mwc-status.php';
    require_once __DIR__ . '/class-mwc-agent.php';
    require_once __DIR__ . '/class-mwc-social.php';
    require_once __DIR__ . '/class-mwc-postlib.php';
    require_once __DIR__ . '/page-publish.php';
    require_once __DIR__ . '/class-mwc-identity.php';
    require_once __DIR__ . '/class-mwc-recycle.php';
    require_once __DIR__ . '/class-mwc-audio.php';
    require_once __DIR__ . '/class-mwc-design.php';
    require_once __DIR__ . '/class-mwc-season.php';
    require_once __DIR__ . '/class-mwc-watch.php';
    require_once __DIR__ . '/class-mwc-promo.php';
    require_once __DIR__ . '/class-mwc-long.php';
    require_once __DIR__ . '/class-mwc-offers.php';   // العروض المحدودة
    require_once __DIR__ . '/class-mwc-check.php';   // فحص صوت وصورة الفيديوهات
    require_once __DIR__ . '/class-mwc-clean.php';   // تنضيف اللي نزل من غير كلام وضبط العناوين
    require_once __DIR__ . '/class-mwc-titles.php';   // العناوين الخاطفة وكلمات البحث
    require_once __DIR__ . '/class-mwc-comp.php';   // تجميعات طويلة ليوتيوب وفيسبوك
    require_once __DIR__ . '/class-mwc-learn.php';   // النظام بيتعلم من التفاعل
    require_once __DIR__ . '/class-mwc-story.php';
    require_once __DIR__ . '/class-mwc-esoo.php';   // سيستم ESOO المعزول: /esoo/
    require_once __DIR__ . '/class-mwc-esoo-voice.php';   // صوت الشرح والحوارات لـ ESOO
    require_once __DIR__ . '/class-mwc-esoo-poem.php';   // حكايات إيسو بالشعر
    require_once __DIR__ . '/class-mwc-comments.php';   // التعليقات والرد الآلي + بيانات الفيديوهات
    require_once __DIR__ . '/class-mwc-wsbot.php';   // الرد الآلي للحسابات المنفصلة + الربط بكود
    if (is_file(__DIR__ . '/class-mwc-line.php')) require_once __DIR__ . '/class-mwc-line.php';   // «واتس رقم كام» ولينك المحادثة
    if (is_file(__DIR__ . '/class-mwc-cold.php')) require_once __DIR__ . '/class-mwc-cold.php';   // أسئلة وسعر غرف التبريد
    require_once __DIR__ . '/class-mwc-num.php';   // «عميل رقم» والعلامات وقرار البوت والتحويل لطلب
    require_once __DIR__ . '/class-mwc-snap.php';
    require_once __DIR__ . '/oxy-urlback.php';   // رجوع روابط المقالات الأصلية (مرة واحدة)
    require_once __DIR__ . '/oxy-fields.php';   // مجالات مكة الجديدة: خزانات، تنظيف، تخريم خرسانة (متقن بيحمّل نفس الملف)
    require_once __DIR__ . '/class-mwc-snapman.php';   // إدارة سناب شات: مهام يومية، بروفايل، تتبع، ونشر رسمي بعد الموافقة
    require_once __DIR__ . '/class-mwc-health.php';   // حالة المنصات
    if (is_file(__DIR__ . '/class-mwc-self.php')) require_once __DIR__ . '/class-mwc-self.php';   // «كلّم نفسك» على خط المكتب: المساعد بيرد   // صور سناب شات أكسجين
    if (is_file(__DIR__ . '/class-mwc-calls.php')) { require_once __DIR__ . '/class-mwc-calls.php'; require_once __DIR__ . '/page-calls.php'; }   // 📞 سجل المكالمات: /calls/ + تطبيق التليفونات
    if (is_file(__DIR__ . '/class-mwc-partners.php')) require_once __DIR__ . '/class-mwc-partners.php';   // حملة شركاء التعاون الأوتوماتيك (2026-12-26)
    // عميل الإعلان الممول: ملف اتضاف على السيرفر مباشرة من جلسة تانية (2026-12-22)، ومش في المستودع لسه
    if (is_file(__DIR__ . '/class-mwc-adflow.php')) require_once __DIR__ . '/class-mwc-adflow.php';
}, 20);

/* «مركز النشر» صفحة مستقلة: /publish/ */
add_action('init', function () {
    $path = rtrim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/');
    if ($path === '/publish' && function_exists('mwca_publish_page')) mwca_publish_page();
    if ($path === '/calls' && function_exists('mwca_calls_page')) mwca_calls_page();
    if ($path === '/call' && class_exists('MWC_CC')) MWC_CC::site_page();   // الخط الصوتي للعملاء
    // نفس الخط جوه الموقع: زرار عائم، والخط الساخن، والمساعد الذكي
    if (class_exists('MWC_CC') && ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && !is_admin() && !wp_doing_ajax() && strpos((string) ($_SERVER['HTTP_HOST'] ?? ''), 'desk.') !== 0 && !preg_match('~^/(wp-|calls|publish|wa-center|desk|esoo|feed)|\.\w{2,5}$~', $path) && !isset($_GET['mwc_app']) && !isset($_GET['rest_route']))
        ob_start(function ($h) { $p = strripos($h, '</body>'); return $p === false || strpos($h, 'voice-site.js') !== false || stripos(substr($h, 0, 300), '<html') === false ? $h : substr($h, 0, $p) . MWC_CC::site_tag() . substr($h, $p); });
    if (preg_match('~^/calls/app(-[\d.]+)?\.apk$~', $path) && function_exists('mwca_calls_apk')) mwca_calls_apk();
}, 1);

/* حقن السكربت في صفحة المركز (/wa-center/) — بنفس طريقة زرار 🤖: من العنوان، buffer بيتحقن قبل </body> */
add_action('init', function () {
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
    $app = strpos($uri, '/wa-center') === 0 || (isset($_GET['mwc_app']) && !isset($_GET['versions']));
    if (!$app || is_admin() || strpos($uri, 'sw.js') !== false || isset($_GET['mwc_sw']) || isset($_GET['mwc_manifest'])) return;
    $src = plugins_url('ready.js', __FILE__) . '?v=' . MWCA_VER . '-' . (int) @filemtime(__DIR__ . '/ready.js');
    $lib = plugins_url('lib-publish.js', __FILE__) . '?v=' . MWCA_VER . '-' . (int) @filemtime(__DIR__ . '/lib-publish.js');
    $cm = plugins_url('comments.js', __FILE__) . '?v=' . MWCA_VER . '-' . (int) @filemtime(__DIR__ . '/comments.js');
    $ws = plugins_url('ws.js', __FILE__) . '?v=' . MWCA_VER . '-' . (int) @filemtime(__DIR__ . '/ws.js');
    $skin = plugins_url('skin.js', __FILE__) . '?v=' . (int) @filemtime(__DIR__ . '/skin.js'); $skinc = plugins_url('skin.css', __FILE__) . '?v=' . (int) @filemtime(__DIR__ . '/skin.css');   // شكل المركز (علي 2026-12-28). الرجوع: امسح skin.css وskin.js
    $has = is_file(__DIR__ . '/skin.css') && is_file(__DIR__ . '/skin.js');
    $num = plugins_url('num.js', __FILE__) . '?v=' . MWCA_VER . '-' . (int) @filemtime(__DIR__ . '/num.js');
    do_action('litespeed_control_set_nocache', 'wa-center'); header('X-LiteSpeed-Cache-Control: no-cache');   // عشان أي تعديل يظهر على طول
    ob_start(function ($html) use ($src, $lib, $ws, $cm, $num, $skin, $skinc, $has) {
        if (stripos($html, '</body>') === false || strpos($html, 'mutqan-wa-addon/ready.js') !== false) return $html;
        if (class_exists('MWC_WS')) $html = preg_replace('~<head[^>]*>~i', '$0' . str_replace(['\\', '$'], ['\\\\', '\\$'], MWC_WS::head()), $html, 1);
        return str_ireplace('</body>', '<script src="' . esc_url($lib) . '"></script><script src="' . esc_url($cm) . '"></script><script src="' . esc_url($src) . '"></script><script src="' . esc_url($num) . '"></script><script src="' . esc_url($ws) . '"></script>' . ($has ? '<link rel="stylesheet" href="' . esc_url($skinc) . '"><script src="' . esc_url($skin) . '"></script><script src="' . esc_url(plugins_url('voice.js', __FILE__) . '?v=' . (int) @filemtime(__DIR__ . '/voice.js')) . '"></script>' : '') . '</body>', $html);
    });
}, 0);
