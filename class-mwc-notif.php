<?php
if (!defined('ABSPATH')) exit;
/**
 * 🔔 كل تطبيق بإشعاراته (علي 2027-01-01):
 *  - تطبيق المكالمات: رنة الموقع، العميل عايز حد، ملخص المكالمة، الفايتة، حالة التليفون، تحديث التطبيق، أوامر المساعد. ومفيش غيرهم.
 *  - تطبيق المالك: الطلبات والعمليات والفلوس وتنبيهات النشر. المكالمات ما بتروحلوش.
 *  - تطبيق الواتساب: المحادثات واللي محتاج رد، والرقم أو السيرفر اللي اتفصل.
 *  لو تطبيق المكالمات ما سألش عن الجديد من 10 دقايق (مقفول، أو المالك خارج منه)، إشعار المكالمة بيروح لتطبيق المالك عشان ما يضيعش.
 */
class MWC_Notif {
    const OPT = 'mwc_call_notes', AT = 'mwc_hub_at';
    static function seen() { if ((int) get_option(self::AT, 0) < time() - 60) update_option(self::AT, time(), false); }
    static function alive() { return (int) get_option(self::AT, 0) > time() - 600; }
    static function sys() { return ['id' => 'system', 'role' => 'owner', 'powers' => ['read', 'write', 'manage'], 'kind' => 'user']; }
    static function owner($ev, $t, $s, $url, $ttl = DAY_IN_SECONDS, $x = []) { if (!class_exists('Mutqan_Store')) return; try { Mutqan_Store::insert('_push', $x + ['target' => ['role' => 'owner'], 'title' => $t, 'body' => mb_substr($s, 0, 300), 'url' => $url, 'sound' => 'bell', 'priority' => 'high', 'event' => $ev, 'from' => 'system'], null, ['expiresAt' => gmdate('c', time() + $ttl)], self::sys()); } catch (\Throwable $e) { error_log('[mwc-notif] ' . $e->getMessage()); } }
    /** إشعار يخص المكالمات */
    static function call($ev, $t, $s, $url, $ttl = DAY_IN_SECONDS, $x = []) {
        if (!self::alive()) { self::owner($ev, $t, $s, $url, $ttl, $x); return; } global $wpdb; $wpdb->get_var("SELECT GET_LOCK('mwc_notes', 5)"); if (function_exists('wp_cache_delete')) wp_cache_delete(self::OPT, 'options'); $o = self::all(); $id = (int) ($o['n'] ?? 0) + 1;
        $L = array_slice((array) ($o['l'] ?? []), -59); $L[] = ['id' => $id, 'ts' => time(), 'x' => time() + $ttl, 't' => $t, 's' => mb_substr($s, 0, 400), 'u' => $url, 'tel' => (string) ($x['tel'] ?? '')]; update_option(self::OPT, ['n' => $id, 'l' => $L], false); $wpdb->get_var("SELECT RELEASE_LOCK('mwc_notes')");
    }
    static function all() { $o = get_option(self::OPT, []); return is_array($o) ? $o : []; }
    /** إشعار يخص الواتساب: لتطبيق الواتساب بس */
    static function wa($chat, $t, $s, $url) { $c = MWC_Store::chat((int) $chat); if ($c && class_exists('MWC_Push')) try { MWC_Push::notify_account((int) $c['account_id'], ['title' => $t, 'body' => mb_substr($s, 0, 300), 'tag' => 'need' . (int) $chat, 'url' => $url]); } catch (\Throwable $e) { error_log('[mwc-notif] ' . $e->getMessage()); } }
    /** المالك شغّل إشعارات تطبيق الواتساب = رسايل الواتساب ما ترنش في تطبيق المالك. العلامة دي بتقول لمقسّم متقن (app_wants) إن عنده تطبيق واتساب، وما بيتبعتلهاش حاجة (من غير مفاتيح) */
    static function split() {
        if (get_transient('mwc_notif_sp') || !is_callable(['Mutqan_WebPush', 'targets'])) return; set_transient('mwc_notif_sp', 1, 600); global $wpdb; $own = array_column(array_filter((array) MWC_Users::all(), function ($u) { return ($u['role'] ?? '') === 'owner'; }), 'id'); $on = false; foreach ($wpdb->get_col('SELECT user_id FROM ' . MWC_Store::t('push')) ?: [] as $u) if (in_array((string) $u, array_map('strval', $own), true)) $on = true;
        $ids = []; $have = []; foreach ((array) Mutqan_WebPush::targets(['role' => 'owner']) as $s) { $u = (string) ($s['userId'] ?? ''); if ($u === '') continue; if (($s['endpoint'] ?? '') === 'wa-center') $have[$u] = 1; else $ids[$u] = 1; }
        foreach ($on ? array_keys(array_diff_key($ids, $have)) : [] as $u) try { Mutqan_Store::insert(Mutqan_WebPush::SUBS, ['endpoint' => 'wa-center', 'p256dh' => '', 'auth' => '', 'userId' => (string) $u, 'role' => 'owner', 'admin' => true, 'app' => 'wa', 'ua' => 'wa-center', 'at' => gmdate('c')], 'ps:wac-' . substr(md5((string) $u), 0, 20), [], self::sys(), true); delete_transient('mq_apps_' . md5((string) $u)); } catch (\Throwable $e) { error_log('[mwc-notif] ' . $e->getMessage()); }
        if (!$on) foreach (array_keys($have) as $u) try { Mutqan_Store::delete(Mutqan_WebPush::SUBS, 'ps:wac-' . substr(md5((string) $u), 0, 20), self::sys(), true); delete_transient('mq_apps_' . md5((string) $u)); } catch (\Throwable $e) {}
    }
    /** تحويل وصل ولسه ما اتربطش بطلب: لتطبيق المالك */
    static function money() {
        if (!get_option('mwc_money_db') || !class_exists('MWC_Pay')) return; global $wpdb; $t = MWC_Store::t('money'); $c = get_option('mwc_money_cur', null); $m = (int) $wpdb->get_var("SELECT MAX(id) FROM $t"); if ($c === null || $c === false) { update_option('mwc_money_cur', $m, false); return; } if ($m <= (int) $c) return; update_option('mwc_money_cur', $m, false);
        foreach ($wpdb->get_results($wpdb->prepare("SELECT * FROM $t WHERE id>%d AND dir='in' AND ord='' AND ts>%d ORDER BY id LIMIT 10", (int) $c, time() - 7200), ARRAY_A) ?: [] as $r) self::owner('order_money', '💰 وصل ' . MWC_Pay::cash($r), $r['party'] !== '' ? 'من ' . $r['party'] : $r['bank'], home_url('/calls/#money'));
    }
    /** بعد كل نشر مرة واحدة: مين بيستقبل إيه (أعداد بس) */
    static function check() {
        if (get_option('mwc_notif_chk') === MWCA_VER || !class_exists('Mutqan_Store')) return; update_option('mwc_notif_chk', MWCA_VER, false); global $wpdb; $E = []; foreach ($wpdb->get_col('SELECT data FROM ' . Mutqan_Store::table('docs') . " WHERE coll='_push' ORDER BY pk DESC LIMIT 400") ?: [] as $d) { $d = json_decode((string) $d, true) ?: []; $k = (($d['target']['role'] ?? '') ?: (empty($d['target']['user']) ? '?' : 'user')) . ':' . ($d['event'] ?? '-'); $E[$k] = ($E[$k] ?? 0) + 1; }
        $S = []; foreach (is_callable(['Mutqan_WebPush', 'targets']) ? (array) Mutqan_WebPush::targets(['role' => 'owner']) : [] as $s) { $k = (string) ($s['app'] ?? 'web'); $S[$k] = ($S[$k] ?? 0) + 1; }
        error_log('[mwc-notif] ' . MWCA_VER . ' أحداث ' . wp_json_encode($E) . ' | أجهزة المالك ' . wp_json_encode($S) . ' | أجهزة الواتساب ' . (int) $wpdb->get_var('SELECT COUNT(*) FROM ' . MWC_Store::t('push')) . ' | تطبيق المكالمات سأل من ' . (($a = (int) get_option(self::AT, 0)) ? time() - $a . 'ث' : 'أبدًا') . ' | مكالمات شغالة ' . (int) (((array) get_option('mwc_cc_seen', []))['active'] ?? 0));
    }
}
add_action('mwc_tick', ['MWC_Notif', 'check'], 98); add_action('mwc_tick', ['MWC_Notif', 'money'], 97); add_action('mwc_tick', ['MWC_Notif', 'split'], 96);
