<?php
if (!defined('ABSPATH')) exit;
/**
 * 🔔 الرن على علي من زرار «كلّمنا الآن» (علي 2027-01-01): المقالات والمواقع والصفحات.
 *  - السيرفر (call-center/server.js) بيقول هنا: مكالمة جديدة (new)، أو العميل طلب المسؤول (need، لحد 4 رنات). هنا بيطلع إشعار «مكالمة» على تطبيقات المالك.
 *  - شاشة /calls/ بترن رن تليفون (ring.js) عن طريق تذكرة watch على نفس السيرفر.
 *  - بيانات العميل من الشاشة (الاسم، الجوال، الموقع) بتتسجل على المكالمة وعلى الطلب: cc/site_info.
 */
class MWC_Ring {
    const OPT = 'mwc_ring';   // all = كل مكالمة بترن، need = لما العميل يطلب المسؤول بس
    static function mode() { return get_option(self::OPT, 'all') === 'need' ? 'need' : 'all'; }
    static function rest_watch($b) {
        MWC_CC::need_pow('listen'); MWC_CC::need_pow('dial'); if (isset($b['mode']) && MWC_Users::is_owner()) update_option(self::OPT, $b['mode'] === 'need' ? 'need' : 'all', false);
        return ['url' => 'wss' . substr(MWC_CC::URL, 5) . '/ws', 'ticket' => MWC_CC::ticket(['t' => 'watch']), 'mode' => self::mode()];
    }
    /** من السيرفر */
    static function srv($b) {
        $r = MWC_CC::touch($b); if ($r['test']) return ['ok' => true]; global $wpdb; $need = ($b['st'] ?? '') === 'need'; $n = max(1, (int) ($b['n'] ?? 1)); $a = self::ask($r);
        if (empty($a['src']) && $r['vid'] !== '' && ($s = get_transient('mwc_cc_src_' . $r['vid']))) { $a['src'] = (string) $s; $wpdb->update(MWC_CC::t(), ['ask' => wp_json_encode($a, JSON_UNESCAPED_UNICODE)], ['id' => $r['id']]); }
        if (!$need && self::mode() !== 'all') return ['ok' => true]; if ($need && $n === 1) return ['ok' => true];   // أول رنة بتطلع من need نفسها
        self::push($need ? '📞 العميل مستنيك على الخط' : '📞 عميل بيتصل من الموقع', implode(' · ', array_filter([$a['name'] ?? '', $r['tail'] !== '' ? MWC_Calls::local($r['tail']) : '', $need ? MWC_Calls::s($b['why'] ?? '', 200) : 'الموظف الآلي معاه. افتح لو عايز ترد إنت', isset($a['src']) ? 'من: ' . $a['src'] : ''])), $r['uid']); return ['ok' => true];
    }
    static function push($t, $s, $uid) { if (!class_exists('Mutqan_Store')) return; try { Mutqan_Store::insert('_push', ['target' => ['role' => 'owner'], 'title' => $t, 'body' => mb_substr($s, 0, 300), 'url' => self::url($uid), 'sound' => 'call', 'priority' => 'high', 'event' => 'call_ring', 'from' => 'system'], null, ['expiresAt' => gmdate('c', time() + 90)], ['id' => 'system', 'role' => 'owner', 'powers' => ['read', 'write', 'manage'], 'kind' => 'user']); } catch (\Throwable $e) { error_log('[mwc-ring] ' . $e->getMessage()); } }
    static function url($uid) { return home_url('/calls/?join=' . $uid . '&ans=1#cc'); }
    static function ask($r) { $a = json_decode((string) $r['ask'], true); return is_array($a) ? $a : []; }

    /** الاسم والجوال والموقع من شاشة العميل، أثناء المكالمة أو بعدها بساعتين */
    static function site_info($q) {
        global $wpdb; $b = $q->get_json_params() ?: []; MWC_CC::install(); $r = MWC_CC::row($b['uid'] ?? ''); if (!$r || $r['kind'] !== 'site' || $r['vid'] === '' || $r['vid'] !== MWC_CC::vid($b) || $r['ts'] < time() - 7200) throw new Exception('المكالمة انتهت من فترة. راسلنا واتساب');
        $k = 'mwc_cc_l_' . md5('inf|' . $r['uid']); if (($n = (int) get_transient($k)) >= 12) throw new Exception('وصلت الحد المسموح'); set_transient($k, $n + 1, 7200); $a = self::ask($r); $f = []; $o = ['ok' => true];
        $nm = trim(preg_replace('/[^\p{L}\p{N} ]/u', '', MWC_Calls::s($b['name'] ?? '', 40))); if ($nm !== '') $a['name'] = $nm;
        if (trim((string) ($b['phone'] ?? '')) !== '') { $t = MWC_Calls::intl($b['phone']); if (!preg_match('/^9665\d{8}$/', $t)) throw new Exception('اكتب رقم جوال سعودي صحيح، مثل 05xxxxxxxx'); $t = MWC_Calls::key($t); if (MWC_Calls::people([$t])[$t]['ban']) throw new Exception('تعذّر التسجيل. راسلنا واتساب'); if ($r['ord'] === '') { $f['tail'] = $r['tail'] = $t; } $o['phone'] = 1; }
        if (is_numeric($b['lat'] ?? null) && is_numeric($b['lng'] ?? null)) { $la = round((float) $b['lat'], 6); $ln = round((float) $b['lng'], 6); if ($la < 15 || $la > 33 || $ln < 34 || $ln > 56) throw new Exception('الموقع خارج السعودية'); $a['loc'] = $la . ',' . $ln; $o['loc'] = 1; }
        $f['ask'] = wp_json_encode($a, JSON_UNESCAPED_UNICODE); $wpdb->update(MWC_CC::t(), $f, ['id' => $r['id']]); if (preg_match('/^\d+$/', $r['ord'])) self::to_order($r['ord'], $a); return $o;
    }
    static function loc($a) { return preg_match('/^(-?[\d.]+),(-?[\d.]+)$/', (string) ($a['loc'] ?? ''), $m) ? ['lat' => (float) $m[1], 'lng' => (float) $m[2]] : []; }
    /** الطلب نزل قبل ما يبعت موقعه: الموقع بيتحط عليه. لو الطلب عليه موقع أصلًا ما بيتغيرش */
    static function to_order($no, $a) {
        if (!class_exists('Mutqan_Store')) return; global $wpdb; $d = $wpdb->get_row($wpdb->prepare('SELECT doc_id, data FROM ' . Mutqan_Store::table('docs') . " WHERE coll='orders' AND data LIKE %s ORDER BY pk DESC LIMIT 1", '%"number":"' . $wpdb->esc_like((string) $no) . '"%'), ARRAY_A); if (!$d) return; $x = json_decode((string) $d['data'], true) ?: []; $p = [];
        if (!is_numeric($x['lat'] ?? null)) $p += self::loc($a); if (trim((string) ($x['clientName'] ?? '')) === '' && !empty($a['name'])) $p['clientName'] = $a['name']; if (!$p) return;
        try { Mutqan_Store::update('orders', $d['doc_id'], $p, ['id' => 'system', 'role' => 'owner', 'powers' => ['read', 'write', 'manage'], 'kind' => 'user']); } catch (\Throwable $e) { error_log('[mwc-ring] ' . $e->getMessage()); }
    }
    /** بعد كل نشر مرة واحدة: الزرار نازل في الصفحات فعلًا؟ النتيجة في سجل الأخطاء بتاع أكسجين */
    static function check() {
        if (get_option('mwc_ring_chk') === MWCA_VER) return; update_option('mwc_ring_chk', MWCA_VER, false); $o = [];
        foreach (['https://oxygen11.com/?p=12440', 'https://mutqan.oxygen11.com/?p=9791', 'https://khabeer-maintenance-general-contracting.oxygen11.com/?p=4290', 'https://itqan.oxygen11.com/', 'https://oxygen11.com/', 'https://oxygen11.com/wp-json/mwc/v1/cc/site_on'] as $u) { $r = wp_remote_get(add_query_arg('chk', time(), $u), ['timeout' => 15, 'sslverify' => false]); $h = is_wp_error($r) ? '' : (string) wp_remote_retrieve_body($r); $o[] = $u . ' ' . (is_wp_error($r) ? 'ERR' : wp_remote_retrieve_response_code($r)) . ' tags=' . substr_count($h, 'voice-site.js') . ' ' . (preg_match('/OXVOICE=\{[^}]*"brand":"([^"]*)"/', $h, $m) ? json_decode('"' . $m[1] . '"') : mb_substr($h, 0, 40)); }
        $n = is_callable(['Mutqan_WebPush', 'targets']) ? count((array) Mutqan_WebPush::targets(['role' => 'owner'])) : -1; error_log('[mwc-ring] check ' . MWCA_VER . ' | owner push devices=' . $n . ' | ' . implode(' | ', $o));
    }
    static function js() { return '<script src="' . esc_url(plugins_url('ring.js', __FILE__) . '?v=' . MWCA_VER . '-' . (int) @filemtime(__DIR__ . '/ring.js')) . '"></script>'; }
    static function routes() {
        $w = function ($f) { return function ($q) use ($f) { nocache_headers(); header('X-LiteSpeed-Cache-Control: no-cache'); try { return $f($q); } catch (\Throwable $e) { $c = (int) $e->getCode(); return new WP_Error('cc', $e->getMessage(), ['status' => $c >= 400 && $c < 500 ? $c : 400]); } }; };
        register_rest_route(MWC_NS, '/cc/ring', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => $w(function ($q) { MWC_CC::srv($q); return self::srv($q->get_json_params() ?: []); })]);
        register_rest_route(MWC_NS, '/cc/site_info', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => $w(function ($q) { return self::site_info($q); })]);
        register_rest_route(MWC_NS, '/calls/cc_watch', ['methods' => 'POST', 'permission_callback' => ['MWC_Rest', 'auth'], 'callback' => $w(function ($q) { return self::rest_watch($q->get_json_params() ?: []); })]);
    }
}
add_action('rest_api_init', ['MWC_Ring', 'routes']); add_action('mwc_tick', ['MWC_Ring', 'check'], 90);
