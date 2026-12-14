<?php
if (!defined('ABSPATH')) { exit; }

/**
 * Firebase wake-ups for the Android apps (owner, 2026-12-14).
 *
 * The Android apps read the alert inbox from a background service, but Android stops it in Doze, after a swipe-away
 * and on phones that kill background work. A high-priority Firebase message always reaches a sleeping phone, so for
 * every alert each app device also gets one tiny data message ("wake"): the app then reads the inbox at once and shows
 * the alert with its usual tone and voice. No alert text goes through Google; the browser Web Push is unchanged.
 *
 *   - The service-account key is pasted by the owner in WP admin (Settings → إشعارات Firebase), kept in an option,
 *     never in code or GitHub, and never shown again after saving.
 *   - Devices are kept with the Web Push subscriptions (endpoint "fcm:<token>"), so targeting and app routing are shared.
 */
final class Mutqan_Fcm {
    const OPT = 'mutqan_fcm_sa';
    const TOKEN_T = 'mutqan_fcm_access';

    public static function init() {
        // One-shot «تجربة من السيرفر» (owner, 2026-12-14): two minutes after this release, three real alerts go to the
        // team the normal way (inbox → Firebase wake-up → the app shows / says it), once only.
        add_action('mutqan_alert_selftest', [__CLASS__, 'selftest']);
        add_action('init', function () {
            if (get_option('mutqan_alert_selftest_v1')) { return; }
            update_option('mutqan_alert_selftest_v1', time(), false);
            wp_schedule_single_event(time() + 120, 'mutqan_alert_selftest');
        }, 20);
        // «واتساب الإدارة» (the Android app that opens /wa-center/, a separate plugin): inside the app, hand the alert
        // service this site's session so WhatsApp alerts wake that app too (Firebase + voice). Nothing changes in the page.
        add_action('init', function () {
            $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
            if (strpos($uri, '/wa-center') !== 0 || is_admin()) { return; }
            ob_start(function ($html) { return stripos($html, '</body>') !== false ? str_ireplace('</body>', self::wa_center_js() . '</body>', $html) : $html; });
        }, 0);
        add_action('admin_menu', function () {
            add_options_page('إشعارات Firebase', 'إشعارات Firebase', 'manage_options', 'mutqan-fcm', [__CLASS__, 'page']);
        });
    }

    public static function wa_center_js() {
        // the 🤖 button (in the app and in a browser): opens the team assistant of this site
        $fab = "<a href=\"/app/#/staff/assistant\" aria-label=\"المساعد الداخلي\" style=\"position:fixed;left:12px;bottom:90px;z-index:99998;width:48px;height:48px;border-radius:50%;background:#7c3aed;color:#fff;font-size:22px;display:flex;align-items:center;justify-content:center;box-shadow:0 6px 18px rgba(0,0,0,.3);text-decoration:none\">🤖</a>";
        return $fab . "<script>(function(){var C=window.Capacitor;if(!C||!C.isNativePlatform||!C.isNativePlatform())return;var n=0;function go(){var t='';try{t=localStorage.getItem('mutqan_token')||''}catch(e){}if(!t){if(++n<12)setTimeout(go,5000);return}var u={};try{u=JSON.parse(localStorage.getItem('mutqan_user')||'{}')||{}}catch(e){}var o={endpoint:location.origin+'/wp-json/mutqan/v1',token:t,anon:(localStorage.getItem('mutqan_anon')||''),alerts:true,role:u.role||''};try{var p=typeof C.registerPlugin==='function'?C.registerPlugin('MqNative').configure(o):C.nativePromise('MqNative','configure',o);if(p&&p.catch)p.catch(function(){})}catch(e){}}setTimeout(go,1500)})();</script>";
    }

    public static function selftest() {
        $sys = ['id' => 'system', 'role' => 'owner', 'powers' => ['read', 'write', 'manage'], 'kind' => 'user'];
        $list = [
            ['🔔 تجربة من السيرفر', 'لو التنبيه ده وصلك والتطبيق مقفول، يبقى إشعارات النظام شغالة على الموبايل ده', 'high', 'test'],
            ['💬 عميل بدأ محادثة واتساب', 'تجربة — عميل جديد — من موقع أكسجين — بيقول: عندي مكيف محتاج غسيل', 'normal', 'wa_chat_start'],
            ['🏁 نهاية محادثة واتساب', 'تجربة — العميل وافق بس لسه ما بعتش الموقع', 'normal', 'wa_chat_end'],
        ];
        foreach ($list as $i => $a) {
            try { Mutqan_Store::insert('_push', ['target' => ['admins' => true], 'title' => $a[0], 'body' => $a[1], 'url' => '#/notifications', 'priority' => $a[2], 'event' => $a[3], 'from' => 'system'], null, ['expiresAt' => gmdate('c', time() + 86400)], $sys); } catch (Throwable $e) { error_log('[mutqan] selftest ' . $e->getMessage()); }
        }
    }

    public static function sa() {
        $j = json_decode((string) get_option(self::OPT, ''), true);
        return (is_array($j) && !empty($j['private_key']) && !empty($j['client_email']) && !empty($j['project_id'])) ? $j : null;
    }

    public static function ready() { return self::sa() !== null && function_exists('openssl_sign'); }

    /** OAuth access token from the service account (RS256 JWT), cached ~50 minutes. */
    private static function access() {
        $t = get_transient(self::TOKEN_T);
        if ($t) { return $t; }
        $sa = self::sa();
        if (!$sa) { return ''; }
        $now = time();
        $h = Mutqan_WebPush::b64u('{"alg":"RS256","typ":"JWT"}');
        $c = Mutqan_WebPush::b64u(wp_json_encode(['iss' => $sa['client_email'], 'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token', 'iat' => $now, 'exp' => $now + 3600], JSON_UNESCAPED_SLASHES));
        $sig = '';
        if (!openssl_sign($h . '.' . $c, $sig, $sa['private_key'], OPENSSL_ALGO_SHA256)) { return ''; }
        $r = wp_remote_post('https://oauth2.googleapis.com/token', ['timeout' => 10, 'body' => [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer', 'assertion' => $h . '.' . $c . '.' . Mutqan_WebPush::b64u($sig)]]);
        if (is_wp_error($r)) { return ''; }
        $j = json_decode((string) wp_remote_retrieve_body($r), true);
        if (empty($j['access_token'])) { error_log('[mutqan] fcm auth ' . substr((string) wp_remote_retrieve_body($r), 0, 200)); return ''; }
        set_transient(self::TOKEN_T, $j['access_token'], 50 * MINUTE_IN_SECONDS);
        return $j['access_token'];
    }

    /** One wake-up to one device. Returns an HTTP-like status: 2xx ok, 404 = token gone (drop it), 0 = not configured / offline. */
    public static function send($token, $urgency = 'normal', $ttl = 86400) {
        $sa = self::sa();
        $at = $sa ? self::access() : '';
        if ($at === '' || $token === '') { return 0; }
        $msg = ['message' => ['token' => $token, 'data' => ['w' => '1'],
            'android' => ['priority' => 'HIGH', 'ttl' => max(30, min(86400, (int) $ttl)) . 's']]];
        $r = wp_remote_post('https://fcm.googleapis.com/v1/projects/' . rawurlencode($sa['project_id']) . '/messages:send', [
            'timeout' => 10, 'headers' => ['Authorization' => 'Bearer ' . $at, 'Content-Type' => 'application/json'], 'body' => wp_json_encode($msg)]);
        if (is_wp_error($r)) { return 0; }
        $code = (int) wp_remote_retrieve_response_code($r);
        if ($code === 401) { delete_transient(self::TOKEN_T); }
        if ($code === 400 && strpos((string) wp_remote_retrieve_body($r), 'registration token') !== false) { return 404; }
        return $code;
    }

    public static function page() {
        if (!current_user_can('manage_options')) { return; }
        $msg = '';
        if (isset($_POST['mutqan_fcm_nonce']) && wp_verify_nonce($_POST['mutqan_fcm_nonce'], 'mutqan_fcm')) {
            if (!empty($_POST['clear'])) { delete_option(self::OPT); delete_transient(self::TOKEN_T); $msg = 'اتمسح المفتاح.'; }
            else {
                $raw = trim((string) wp_unslash($_POST['sa'] ?? ''));
                $j = json_decode($raw, true);
                if (is_array($j) && !empty($j['private_key']) && !empty($j['client_email']) && !empty($j['project_id'])) {
                    update_option(self::OPT, $raw, false); delete_transient(self::TOKEN_T);
                    $msg = self::access() !== '' ? 'اتحفظ واتأكد مع Google ✅' : 'اتحفظ، بس Google رفض المفتاح — اتأكد إنه مفتاح حساب الخدمة الصحيح.';
                } else { $msg = 'الملف مش مفتاح حساب خدمة صالح.'; }
            }
        }
        $sa = self::sa();
        echo '<div class="wrap" dir="rtl"><h1>إشعارات Firebase لتطبيقات أندرويد</h1>';
        if ($msg) { echo '<div class="notice notice-info"><p>' . esc_html($msg) . '</p></div>'; }
        echo '<p>الحالة: ' . ($sa ? 'مفعّل — مشروع <b>' . esc_html($sa['project_id']) . '</b>' : 'غير مفعّل') . '</p>';
        echo '<form method="post">'; wp_nonce_field('mutqan_fcm', 'mutqan_fcm_nonce');
        echo '<p>الصق محتوى ملف مفتاح حساب الخدمة (JSON) من Firebase ← إعدادات المشروع ← Service accounts ← Generate new private key. المفتاح مش هيظهر تاني بعد الحفظ.</p>';
        echo '<textarea name="sa" rows="8" style="width:100%;direction:ltr" placeholder="{ &quot;type&quot;: &quot;service_account&quot;, ... }"></textarea>';
        echo '<p><button class="button button-primary">حفظ</button> ';
        if ($sa) { echo '<button class="button" name="clear" value="1" onclick="return confirm(\'مسح المفتاح؟\')">مسح المفتاح</button>'; }
        echo '</p></form></div>';
    }
}
Mutqan_Fcm::init();
