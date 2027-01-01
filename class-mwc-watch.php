<?php
/**
 * 🚨 حارس السيرفر (1.18.0): الموقع بيفحص سيرفر الواتساب كل 5 دقايق (نبضه من استضافة الموقع، مش من السيرفر نفسه)،
 * ولو وقع أو رقم اتفصل بيبعت إشعار لجهاز المالك، وإشعار تاني لما يرجع.
 */
if (!defined('ABSPATH')) exit;
class MWC_Watch {
    const OPT = 'mwc_watch'; const EVERY = 270; const FAILS = 2;

    static function tick() {
        $s = get_option(self::OPT, []); if (!is_array($s)) $s = [];
        if (time() - (int) ($s['at'] ?? 0) < self::EVERY) return;
        $s['at'] = time(); update_option(self::OPT, $s, false);   // قبل الفحص عشان نبضتين مع بعض ما يفحصوش مرتين
        $accs = self::accounts();
        $up = self::up($accs); if ($up === null) return;
        [$s, $msgs] = self::step($s, $up, $up ? $accs : []);
        update_option(self::OPT, $s, false);
        foreach ($msgs as $m) self::push($m);
    }

    /** المنطق لوحده عشان يتجرب: الحالة + (السيرفر شغال؟) + الأرقام → الحالة الجديدة + الإشعارات */
    static function step($s, $up, $accs) {
        $msgs = []; $now = (int) ($s['at'] ?? time());
        if (!$up) {
            $s['fail'] = (int) ($s['fail'] ?? 0) + 1; if ($s['fail'] === 1) $s['since'] = $now;
            if ($s['fail'] >= self::FAILS && empty($s['down'])) { $s['down'] = (int) $s['since']; $msgs[] = ['tag' => 'vps', 'title' => '🚨 سيرفر الواتساب واقف', 'body' => 'مش بيرد من ' . self::hm($s['down']) . '. الإرسال والرد الآلي واقفين لحد ما يرجع.']; }
            return [$s, $msgs];
        }
        if (!empty($s['down'])) $msgs[] = ['tag' => 'vps', 'title' => '✅ سيرفر الواتساب رجع', 'body' => 'كان واقف حوالي ' . max(1, (int) round(($now - $s['down']) / 60)) . ' دقيقة.'];
        $s['fail'] = 0; $s['down'] = 0;
        // الأرقام: تنبيه بس لو رقم كان متصل واتفصل فحصين ورا بعض (الأرقام اللي مستنية QR من الأول مش بتزن)
        $old = (array) ($s['acc'] ?? []); $new = [];
        foreach ($accs as $a) {
            $id = (int) $a['id']; $o = (array) ($old[$id] ?? ['ok' => 0, 'off' => 0, 'told' => 0]);
            if ($a['status'] === 'open') { if (!empty($o['told'])) $msgs[] = ['tag' => 'acc' . $id, 'title' => '✅ رقم رجع اتصل', 'body' => $a['label']]; $o = ['ok' => 1, 'off' => 0, 'told' => 0]; }
            elseif (!empty($o['ok'])) { $o['off']++; if ($o['off'] >= self::FAILS && empty($o['told'])) { $o['told'] = 1; $msgs[] = ['tag' => 'acc' . $id, 'title' => '⚠️ رقم واتساب اتفصل', 'body' => $a['label'] . ($a['status'] === 'qr' ? ' — محتاج مسح QR من المركز.' : ' — بيحاول يتصل.')]; } }
            $new[$id] = $o;
        }
        $s['acc'] = $new;
        return [$s, $msgs];
    }

    static function hm($t) { return gmdate('H:i', $t + 3 * 3600); }
    static function accounts() { return array_values(array_filter((array) MWC_Store::accounts(true), function ($a) { return !empty($a['active']) && ($a['provider'] ?? '') === 'evolution'; })); }

    /** true شغال / false واقف / null مفيش عنوان نفحصه */
    static function up($accs) {
        $base = ''; foreach ($accs as $a) { $e = MWC_Status::evo_cfg($a); if (!empty($e['base'])) { $base = $e['base']; break; } }
        if (!$base) return null;
        $r = wp_remote_get($base . '/', ['timeout' => 12, 'redirection' => 0]);
        $c = is_wp_error($r) ? 0 : (int) wp_remote_retrieve_response_code($r);
        return $c > 0 && $c < 500 && $c !== 404;   // 404 = traefik شغال وEvolution واقف
    }

    static function push($m) {
        if (($m['app'] ?? '') === 'owner' && class_exists('MWC_Notif')) { MWC_Notif::owner('social_alert', $m['title'], $m['body'], $m['url'] ?? home_url('/publish/')); $l = (array) get_option('mwc_watch_log', []); array_unshift($l, ['at' => time(), 't' => $m['title'] . ' — ' . $m['body']]); update_option('mwc_watch_log', array_slice($l, 0, 40), false); return; }   // النشر والتعليقات لتطبيق المالك، والأرقام والسيرفر للواتساب
        global $wpdb; if (!class_exists('MWC_Push')) return;
        foreach ((array) $wpdb->get_results('SELECT * FROM ' . MWC_Store::t('push') . ' ORDER BY id DESC LIMIT 60', ARRAY_A) as $d) {
            $u = MWC_Users::get($d['user_id']); if (!$u || $u['role'] !== 'owner') continue;
            MWC_Push::send($d, $m + ['url' => home_url('/wa-center/')]);
        }
        $l = (array) get_option('mwc_watch_log', []); array_unshift($l, ['at' => time(), 't' => $m['title'] . ' — ' . $m['body']]); update_option('mwc_watch_log', array_slice($l, 0, 40), false);
    }
}
add_action('mwc_tick', ['MWC_Watch', 'tick'], 1);
