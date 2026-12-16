<?php
/**
 * Plugin Name: مركز الواتساب — إضافات (ردود جاهزة بالصوت + فولدرات الستوري)
 * Description: «🎙️ ردود جاهزة» نص + صوت لكل الحالات، تتبعت في المحادثة أو لرقم تاني؛ و«🖼️ فولدرات الستوري» رفع/تنزيل صور حالات الواتساب اللي بتتنشر 3 مرات في اليوم. بيشتغل فوق «مركز الواتساب» من غير ما يعدّل ملفاته — قفل الإضافة دي = رجوع كامل.
 * Version: 1.0.0
 * Author: Oxygen / Mutqan
 * Requires PHP: 7.4
 */
if (!defined('ABSPATH')) exit;
define('MWCA_VER', '1.0.0');

add_action('plugins_loaded', function () {
    if (!defined('MWC_NS') || !class_exists('MWC_Users')) return;   // مركز الواتساب لازم يكون شغال
    require_once __DIR__ . '/class-mwc-status.php';
}, 20);

/* حقن السكربت في صفحة المركز (/wa-center/) قبل ما «مركز الواتساب» يطبعها ويقفل — من غير تعديل ملفاته */
add_action('template_redirect', function () {
    if (!defined('MWC_NS')) return;
    if ((!get_query_var('mwc_app') && !isset($_GET['mwc_app'])) || isset($_GET['versions'])) return;
    $src = plugins_url('ready.js', __FILE__) . '?v=' . MWCA_VER . '-' . (int) @filemtime(__DIR__ . '/ready.js');
    ob_start(function ($html) use ($src) {
        if (strpos($html, '</body>') === false || strpos($html, 'ready.js') !== false) return $html;
        return str_replace('</body>', '<script src="' . esc_url($src) . '"></script></body>', $html);
    });
}, 0);
