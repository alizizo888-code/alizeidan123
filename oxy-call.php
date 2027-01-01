<?php
/**
 * ☎️ زرار «كلّمنا الآن» (الرد الآلي الصوتي) في المقالات وصفحات كل المواقع، مكان زرار الاتصال (علي 2027-01-01).
 * سكريبت واحد من أكسجين (voice-site.js) بيتحط قبل </body>. المخزّن والقوالب ما بيتغيروش، ولو الخط مقفول الزرار بيفضل اتصال عادي.
 * برّه: التطبيق (ليه زراره)، صفحات الإدارة (noindex,nofollow)، ESOO، وصفحات الإعلان /ac/ و/cold/. الإيقاف لموقع: update_option('oxy_call_off','1').
 */
if (!defined('ABSPATH')) { exit; }
if (!class_exists('Oxy_Call')) {
final class Oxy_Call {
    const JS = '/home/u283616892/domains/oxygen11.com/public_html/wp-content/plugins/mutqan-wa-addon/voice-site.js';
    static function boot() { add_action('init', [__CLASS__, 'start'], 0); }
    static function start() {
        if (is_admin() || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET' || wp_doing_ajax() || wp_doing_cron() || (defined('WP_CLI') && WP_CLI)) { return; }
        $p = strtolower((string) wp_parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH));
        if (preg_match('#^/(wp-|app|calls?|ac|cold|esoo|desk|publish|comments|studio|oxy-art|_vps|calc|feed)(/|-|$)#', $p) || preg_match('#\.(xml|json|txt|svg|js|css|html)$|/feed/?$#', $p) || isset($_GET['rest_route']) || get_option('oxy_call_off') === '1') { return; }
        ob_start([__CLASS__, 'add']);
    }
    static function add($h) {
        if (!is_string($h) || stripos(substr($h, 0, 400), '<html') === false || strpos($h, 'voice-site.js') !== false || strpos($h, 'id="root"') !== false || preg_match('#<meta name="robots" content="noindex, ?nofollow#i', substr($h, 0, 8000))) { return $h; }
        $e = strripos($h, '</body>'); if ($e === false) { return $h; } $b = '';
        if (class_exists('Oxygen_Network')) { $b = (string) (Oxygen_Network::registry()[Oxygen_Network::current_id()]['name'] ?? ''); } if ($b === '') { $b = (string) get_bloginfo('name'); }
        if (preg_replace('#^www\.#', '', (string) wp_parse_url(home_url('/'), PHP_URL_HOST)) === 'oxygen11.com') { $b = 'أكسجين'; }
        $t = '<script>window.OXVOICE=' . wp_json_encode(['api' => 'https://oxygen11.com/wp-json/mwc/v1', 'wa' => '966536554731', 'brand' => $b, 'src' => 1]) . ';</script><script defer src="https://oxygen11.com/wp-content/plugins/mutqan-wa-addon/voice-site.js?v=' . (int) @filemtime(self::JS) . '"></script>';
        return substr($h, 0, $e) . $t . substr($h, $e);
    }
}
Oxy_Call::boot();
}
