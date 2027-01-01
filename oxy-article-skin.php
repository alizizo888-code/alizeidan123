<?php
/**
 * علي 2027-01-01 «بالله دي طريقة عرض لمقالة تجذب عميل»: قالب المقالات الجديد على كل المواقع من ملف واحد (أكسجين + متقن + الفرعيين).
 * - المقال اللي اتنشر من 2026-12-26 (أو من خيار oxy_skin_since) بيتعرض كامل بالقالب الجديد: oxy-article-kit.php.
 * - الأقدم بيفضل زي ما هو (أمر علي: سيب اللي فات). القوالب: engaz, hboob, app, siantak, frost, guide, pack, areas, alfa × 7 هيدر × 5 أجسام. القالب الأبيض ما يتستخدمش للجديد.
 * العرض بس: المخزّن والروابط والعناوين ما بيتغيروش. الإيقاف لموقع: update_option('oxy_skin_articles','0') أو امسح الملف.
 */
if (!defined('ABSPATH')) { exit; }
if (!class_exists('Oxy_Article_Skin')) {
final class Oxy_Article_Skin {
    static function boot() { add_action('template_redirect', [__CLASS__, 'route'], 0); }
    static function kit() { if (!class_exists('Oxy_Article_Kit')) { $f = __DIR__ . '/oxy-article-kit.php'; if (!is_readable($f)) { return false; } require_once $f; } return class_exists('Oxygen_Network'); }
    static function route() {
        if (!is_singular('post') || is_admin() || is_feed() || is_preview() || isset($_GET['oxyskin']) || get_option('oxy_skin_articles', '1') === '0') { return; }
        try { if (!self::kit()) { return; } $p = get_queried_object(); if (!Oxy_Article_Kit::article_wanted($p) || post_password_required($p)) { return; } $h = Oxy_Article_Kit::article_page($p, Oxy_Article_Kit::article_plan($p)['skin']); }
        catch (Throwable $e) { error_log('oxy-article-skin: ' . $e->getMessage()); return; }   // أي عطل: القالب العادي يشتغل
        status_header(200); header('Content-Type: text/html; charset=utf-8'); echo $h; exit;
    }
}
Oxy_Article_Skin::boot();
}
