<?php
if (!defined('ABSPATH')) exit;
/**
 * 🔎 فحص الفيديوهات (علي 2026-12-26 «الفيديوهات المرفوعة على الفيس كلها من غير صوت» و«حتى التيك توك تالف»):
 * الـVPS بيفتح النسخة اللي نزلت فعلًا على فيسبوك ونسختنا في المكتبة، ويقيس الصوت وسواد الصورة والترميز.
 */
class MWC_Check {
    const OPT = 'mwc_check', HOLD = 1;   // HOLD: الفيديوهات واقفة لحد ما الإصلاح يخلص (الصور والنصوص شغالة عادي)
    static function o() { $o = get_option(self::OPT, []); return array_merge(['r' => []], is_array($o) ? $o : []); }
    static function hold() { return self::HOLD && substr(MWC_Status::base()['dir'], -19) === '/uploads/mwc-status'; }
    static function add(&$o, $n, $w, $url) { $id = 'q' . substr(sha1($w . $n), 0, 15); if (isset($o['r'][$id])) return; $o['r'][$id] = ['n' => $n, 'w' => $w, 'url' => $url, 'at' => time(), 't' => 0, 'tr' => 0]; }
    static function tick() {
        if (get_transient('mwc_check_w') || !class_exists('MWC_Social')) return; set_transient('mwc_check_w', 1, 240); $o = self::o(); $fb = null; foreach (MWC_Social::chans() as $c) if ($c['p'] === 'facebook') { $fb = $c; break; }
        $b = MWC_Status::base(); $k = 0;
        foreach ((array) get_option(MWC_Social::LOG, []) as $l) {
            if ($k >= 8 || $l['at'] < time() - 36 * 3600) break; if (empty($l['ok']) || ($l['f'] ?? '') !== MWC_Status::VF || !$fb || $l['ch'] !== $fb['name']) continue; $w = preg_split('~\s+~', trim((string) $l['msg'])); $id = end($w); if (!ctype_digit($id)) continue; $k++;
            if (isset($o['r']['q' . substr(sha1('fb' . $id . $l['n']), 0, 15)])) continue;
            try { $r = MWC_Social::http('GET', MWC_Social::g($id) . '?' . http_build_query(['fields' => 'source,length,status', 'access_token' => $fb['auth']['token']])); if (!empty($r['source'])) self::add($o, $l['n'], 'fb' . $id, $r['source']); else $o['e'] = $id . ' ' . mb_substr(wp_json_encode($r), 0, 200); }
            catch (Throwable $e) { $o['e'] = $id . ' ' . mb_substr($e->getMessage(), 0, 200); }
            self::add($o, $l['n'], 'lib', $b['url'] . '/' . MWC_Status::VF . '/' . rawurlencode($l['n']));
        }
        if (count($o['r']) > 200) $o['r'] = array_slice($o['r'], -200, null, true); update_option(self::OPT, $o, false);
    }
    static function jobs() {
        $o = self::o(); $out = []; foreach ($o['r'] as $id => &$x) { if (isset($x['o']) || $x['tr'] >= 3 || $x['t'] > time() - 900 || count($out) >= 5) continue; $x['t'] = time(); $x['tr']++; $out[] = ['id' => $id, 'type' => 'probe', 'video' => $x['url'], 'n' => $x['w'] . ' ' . mb_substr($x['n'], -12)]; }
        unset($x); if ($out) update_option(self::OPT, $o, false); return $out;
    }
    static function done($id, $p) { $o = self::o(); if (isset($o['r'][$id])) { $o['r'][$id]['o'] = array_map(function ($v) { return is_scalar($v) ? mb_substr((string) $v, 0, 400) : ''; }, (array) $p); unset($o['r'][$id]['url']); update_option(self::OPT, $o, false); } return ['ok' => 1]; }
}
add_action('mwc_tick', ['MWC_Check', 'tick'], 11);
