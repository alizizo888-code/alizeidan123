<?php
/**
 * 📊 حالة المنصات (علي 2026-12-29 «في منصات ما بتنشرش، ومنصات ضعيفة، ومنصات واقعة خالص»):
 * كل حساب: نشر كام النهارده وآخر 7 أيام، آخر مرة نجح، سبب الوقوف، والحل. فحص حقيقي للربط كل 6 ساعات، وإشعار لو منصة وقفت يوم كامل.
 * الملخص (OPT) من غير أي مفتاح أو تصريح.
 */
if (!defined('ABSPATH')) exit;
class MWC_Health {
    const OPT = 'mwc_health'; const EVERY = 6 * 3600;
    const CONNECT = ['facebook' => 'meta', 'instagram' => 'instagram', 'threads' => 'threads', 'youtube' => 'google', 'tiktok' => 'tiktok', 'x' => 'x', 'snapchat' => 'snapchat'];
    const WANT = ['facebook', 'instagram', 'tiktok', 'youtube', 'threads', 'snapchat', 'x'];
    static function routes() {
        $r = function ($p, $m, $f) { register_rest_route(MWC_NS, $p, ['methods' => $m, 'callback' => [__CLASS__, $f], 'permission_callback' => [__CLASS__, 'auth']]); };
        $r('/health', 'GET', 'api'); $r('/health/check', 'POST', 'api_check');
    }
    static function auth($q) { return MWC_Snapman::auth($q); }
    static function o() { $o = get_option(self::OPT, []); return is_array($o) ? $o : []; }
    /** فحص الربط نفسه بأخف طلب عند كل منصة. '' = سليم */
    static function probe(&$c) {
        $t = function () use (&$c) { return (string) ($c['auth']['token'] ?? ''); };
        try {
            if (in_array($c['p'], ['haraj'], true)) return '';
            if ($c['p'] === 'snapchat') return empty($c['auth']['token']) ? 'manual' : '';
            if ($t() === '') return 'مفيش تصريح محفوظ';
            if ($c['p'] === 'facebook') MWC_Social::http('GET', MWC_Social::g($c['ext']) . '?' . http_build_query(['fields' => 'id', 'access_token' => $t()]), ['timeout' => 20]);
            elseif ($c['p'] === 'instagram') { MWC_Social::ig_fresh($c); MWC_Social::http('GET', MWC_Social::gc($c, $c['ext']) . '?' . http_build_query(['fields' => 'username', 'access_token' => $t()]), ['timeout' => 20]); }
            elseif ($c['p'] === 'threads') { MWC_Social::th_fresh($c); MWC_Social::http('GET', 'https://graph.threads.net/v1.0/me?' . http_build_query(['fields' => 'id', 'access_token' => $t()]), ['timeout' => 20]); }
            elseif ($c['p'] === 'x') { MWC_Social::x_fresh($c); }
            elseif ($c['p'] === 'tiktok') { MWC_Social::tt_fresh($c); $r = MWC_Social::http('POST', 'https://open.tiktokapis.com/v2/post/publish/creator_info/query/', ['timeout' => 20, 'headers' => ['Authorization' => 'Bearer ' . $t(), 'Content-Type' => 'application/json; charset=UTF-8'], 'body' => '{}']); $c['tt_priv'] = implode(',', (array) ($r['data']['privacy_level_options'] ?? [])); }
            elseif ($c['p'] === 'youtube') { MWC_Comments::yt('GET', 'channels', ['part' => 'id', 'mine' => 'true'], $c); }
        } catch (Throwable $e) { return mb_substr($e->getMessage(), 0, 180) ?: 'خطأ'; }
        return '';
    }
    /** السبب بالعربي + الحل. [الحالة: ok|weak|down|hand|off, السبب, الحل, نوع الزرار] */
    static function why($c, $e, $d) {
        $p = $c['p']; $l = (string) ($c['last']['msg'] ?? ''); $m = $e !== '' && $e !== 'manual' ? $e : (empty($c['last']['ok']) ? $l : '');
        if (empty($c['on'])) return ['off', 'الحساب مقفول من عندك', 'شغّله من مفتاح «شغال»', ''];
        if ($e === 'manual') return ['hand', 'سناب مش بيفتح النشر الآلي غير بموافقة منه', 'دفعات اليوم جاهزة، انشرها من الموبايل', 'snap'];
        if ($p === 'haraj') return ['hand', 'حراج مالوش نشر آلي', 'شارك الإعلان الجاهز من الموبايل', ''];
        if ($p === 'x' && preg_match('~402|credit~i', $l . $m)) return ['down', 'رصيد X خلص (النشر عليه مدفوع)', 'اشحن رصيد من حساب المطورين، أو سيبه مقفول', ''];
        if (MWC_Social::held($c)) return ['weak', 'المنصة قالت وصلت الحد، والحساب بيرتاح', 'بيرجع لوحده ' . MWC_Store::riyadh('H:i', (int) $c['hold']), ''];
        if ($e !== '' && $e !== 'manual') return preg_match('~timed out|cURL|HTTP 5\d\d~i', $e) ? ['weak', 'المنصة ما ردتش وقت الفحص', 'بيتجرب تاني لوحده', ''] : ['down', 'الربط انتهى أو اتسحب', 'اربط الحساب تاني، ضغطتين', 'connect'];
        if ($p === 'tiktok' && ($c['tt_mode'] ?? '') === 'inbox') return ['hand', 'تيك توك لسه ما وافقش على التطبيق، فالفيديو بيوصلك مسودة', 'افتح إشعار تيك توك ودوس «نشر»', ''];
        if ($d['ok7'] === 0) return ['down', $m !== '' ? $m : 'ما نشرش حاجة من أسبوع', 'بيتجرب تاني لوحده النهارده', ''];
        if ($d['bad'] > $d['ok']) return ['weak', $m !== '' ? $m : 'محاولات كتير فشلت النهارده', 'بيتجرب تاني لوحده', ''];
        return ['ok', '', '', ''];
    }
    static function run($probe = true) {
        $o = self::o(); $R = ['at' => time(), 'ch' => [], 'miss' => [], 'told' => (array) ($o['told'] ?? [])]; $log = (array) get_option(MWC_Social::LOG, []); $c = MWC_Social::chans(); $q = (array) get_option(MWC_Social::Q, []);
        $z = new DateTimeZone('Asia/Riyadh'); $day = (new DateTime('today', $z))->getTimestamp(); $H = (array) ($o['hist'] ?? []); $dk = MWC_Store::riyadh('Y-m-d');
        foreach ($c as $i => &$x) {
            $e = $probe ? self::probe($x) : (string) ($o['ch'][$x['id']]['e'] ?? '');
            $d = ['ok' => 0, 'bad' => 0, 'ok7' => 0, 'last' => (int) ($o['ch'][$x['id']]['last'] ?? 0), 'err' => '']; foreach ($log as $l) { if (($l['ch'] ?? '') !== $x['name']) continue; $dif = false; foreach ($c as $y) if ($y['name'] === $x['name'] && $y['id'] !== $x['id']) $dif = true;
                if (!empty($l['ok'])) { if ($l['at'] >= $day) $d['ok']++; $d['last'] = max($d['last'], (int) $l['at']); } else { if ($l['at'] >= $day) $d['bad']++; if ($d['err'] === '') $d['err'] = mb_substr((string) $l['msg'], 0, 140); } if ($dif) $d['same'] = 1; }
            if (!empty($x['last']['ok'])) $d['last'] = max($d['last'], (int) $x['last']['at']);
            $H[$x['id']][$dk] = max((int) ($H[$x['id']][$dk] ?? 0), $d['ok']); $H[$x['id']] = array_slice($H[$x['id']], -7, null, true); $d['ok7'] = array_sum($H[$x['id']]); if ($d['last'] > time() - 7 * DAY_IN_SECONDS) $d['ok7'] = max(1, $d['ok7']);
            $w = self::why($x, $e, $d); $n = 0; foreach ($q as $y) if (($y['ch'] ?? '') === $x['id']) $n++;
            $R['ch'][$x['id']] = ['p' => $x['p'], 'name' => $x['name'], 'st' => $w[0], 'why' => $w[1], 'fix' => $w[2], 'btn' => $w[3], 'e' => $e, 'app' => $x['p'] === 'instagram' && !MWC_Social::direct($x) ? 'meta' : (self::CONNECT[$x['p']] ?? ''), 'q' => $n] + $d;
        }
        unset($x);
        if ($probe) { $f = MWC_Social::chans(); foreach ($f as &$y) foreach ($c as $x) if ($x['id'] === $y['id'] && !empty($x['auth'])) { $y['auth'] = $x['auth']; if (isset($x['tt_priv'])) $y['tt_priv'] = $x['tt_priv']; } unset($y); MWC_Social::put_chans($f); }   // التصاريح اللي اتجددت وقت الفحص
        $have = array_column($R['ch'], 'p'); $apps = MWC_Social::apps(); foreach (self::WANT as $p) if (!in_array($p, $have, true)) $R['miss'][$p] = !empty($apps[self::CONNECT[$p]]['secret']) || $p === 'snapchat' ? 1 : 0;
        foreach ($R['ch'] as $id => $x) { $bad = $x['st'] === 'down'; if ($bad && empty($R['told'][$id])) { $R['told'][$id] = time(); if (class_exists('MWC_Watch') && !empty($o)) MWC_Watch::push(['app' => 'owner', 'tag' => 'soc' . crc32($id), 'title' => '⚠️ ' . (MWC_Social::P[$x['p']] ?? '') . ' واقف', 'body' => $x['name'] . ': ' . $x['why'] . '. ' . $x['fix'], 'url' => home_url('/publish/?health=1')]); } if (!$bad) unset($R['told'][$id]); }
        $R['hist'] = array_intersect_key($H, $R['ch']); $R['full'] = $probe ? time() : (int) ($o['full'] ?? 0); update_option(self::OPT, $R, false); return $R;
    }
    static function tick() {
        if (get_transient('mwc_health_w')) return; set_transient('mwc_health_w', 1, 900); $o = self::o(); self::run((int) ($o['full'] ?? 0) < time() - self::EVERY);
    }
    static function view() {
        $o = self::o(); if (!$o) $o = self::run(false); $L = array_values(array_map(function ($id, $x) { unset($x['e']); return ['id' => $id, 'pname' => MWC_Social::P[$x['p']] ?? $x['p']] + $x; }, array_keys($o['ch']), $o['ch']));
        $r = ['down' => 0, 'weak' => 1, 'hand' => 2, 'ok' => 3, 'off' => 4]; usort($L, function ($a, $b) use ($r) { return $r[$a['st']] <=> $r[$b['st']]; });
        $miss = []; foreach ((array) $o['miss'] as $p => $rd) $miss[] = ['p' => $p, 'pname' => MWC_Social::P[$p], 'app' => self::CONNECT[$p], 'ready' => $rd];
        return ['at' => $o['at'], 'ch' => $L, 'miss' => $miss];
    }
    static function api() { return self::view(); }
    static function api_check() { self::run(true); return self::view(); }
}
add_action('rest_api_init', ['MWC_Health', 'routes']);
add_action('mwc_tick', ['MWC_Health', 'tick'], 14);
