<?php
/**
 * علي 2027-01-02: خريطة «الجديد» لجوجل: /new-articles-sitemap.xml على أكسجين ومتقن.
 * المقالات من 26 ديسمبر وطالع + صفحات الخدمات والأحياء بس (أقل من 1000 رابط)، بدل ما الجديد يتوه وسط آلاف القديم. مضافة في robots.txt وفهرس Yoast.
 */
if (!defined('ABSPATH')) { exit; }
if (!class_exists('Oxy_New_Map')) {
final class Oxy_New_Map {
    const PATH = '/new-articles-sitemap.xml', SINCE = '2026-12-26 00:00:00';
    static function boot() {
        add_action('init', [__CLASS__, 'route'], 1);
        add_filter('robots_txt', function ($t) { return strpos($t, self::PATH) === false ? rtrim($t) . "\nSitemap: " . home_url(self::PATH) . "\n" : $t; }, 99);
        add_filter('wpseo_sitemap_index', function ($x) { return $x . '<sitemap><loc>' . esc_url(home_url(self::PATH)) . '</loc><lastmod>' . esc_html(self::last()) . '</lastmod></sitemap>'; });
    }
    static function last() { global $wpdb; $d = (string) $wpdb->get_var("SELECT MAX(post_modified_gmt) FROM {$wpdb->posts} WHERE post_status='publish' AND post_type='post'"); return gmdate('c', $d !== '' ? strtotime($d . ' UTC') : time()); }
    static function rows() {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare("SELECT p.ID, p.post_modified_gmt m FROM {$wpdb->posts} p WHERE p.post_status='publish' AND p.post_password='' AND ((p.post_type='post' AND p.post_date >= %s) OR (p.post_type='page' AND EXISTS (SELECT 1 FROM {$wpdb->postmeta} x WHERE x.post_id=p.ID AND x.meta_key='_oxyd'))) AND NOT EXISTS (SELECT 1 FROM {$wpdb->postmeta} y WHERE y.post_id=p.ID AND y.meta_key='_yoast_wpseo_meta-robots-noindex' AND y.meta_value='1') ORDER BY p.post_date DESC LIMIT 1000", self::SINCE));
    }
    static function route() {
        if ((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) !== self::PATH) { return; }
        $r = self::rows(); _prime_post_caches(array_map('intval', array_column($r, 'ID')), false, false);
        status_header(200); header('Content-Type: application/xml; charset=utf-8'); header('X-LiteSpeed-Cache-Control: no-cache'); header('Cache-Control: public, max-age=900');
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($r as $x) { echo '<url><loc>' . esc_url(get_permalink((int) $x->ID)) . '</loc><lastmod>' . gmdate('c', strtotime($x->m . ' UTC')) . "</lastmod></url>\n"; }
        echo '</urlset>'; exit;
    }
}
Oxy_New_Map::boot();
}
