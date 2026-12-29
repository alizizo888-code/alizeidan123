<?php
if (!defined('ABSPATH')) exit;
/**
 * 🔎 فحص الفيديوهات قبل النشر (علي 2026-12-26 «الفيديوهات المرفوعة على الفيس كلها من غير صوت» و«حتى التيك توك تالف»):
 * - أي فيديو من تصميمنا ما ينزلش تلقائي غير بعد ما الـVPS يجهزه بالصيغة المتوافقة مع كل المنصات ويقيس صوته وصورته.
 * - لو صامت أو أسود أو ما فيهوش كلام: بيتأرشف (مش بيتمسح) ويتكتب في السجل.
 * - اللي نزل فعلًا على فيسبوك بيتفتح ويتقاس هو كمان.
 */
class MWC_Check {
    const OPT = 'mwc_check', HEAR = 170;
    static function o() { $o = get_option(self::OPT, []); return array_merge(['r' => []], is_array($o) ? $o : []); }
    static function main() { return substr(MWC_Status::base()['dir'], -19) === '/uploads/mwc-status'; }
    /** ينفع ينزل تلقائي؟ لازم فيه كلام: تصميمنا = حكاية بصوت اتفحصت، واللي مرفوع = اتسمع وفيه كلام. «وزّع دلوقتي» اليدوي ما بيقفش هنا */
    static function ok($m) { if (!self::main()) return true; if (($m['src'] ?? '') !== 'design') return (string) ($m['spk'] ?? '') === '1'; return !empty($m['story']) && !empty($m['enc']) && $m['enc'] !== 'fail' && (string) ($m['spk'] ?? '') !== '0'; }
    static function add(&$o, $n, $w, $url) { $id = 'q' . substr(sha1($w . $n), 0, 15); if (isset($o['r'][$id])) return; $o['r'][$id] = ['n' => $n, 'w' => $w, 'url' => $url, 'at' => time(), 't' => 0, 'tr' => 0]; }
    static function tick() {
        if (get_transient('mwc_check_w') || !class_exists('MWC_Social') || !self::main()) return; set_transient('mwc_check_w', 1, 100); $o = self::o(); $fb = null; $tt = [];
        foreach (MWC_Social::chans() as $c) { if ($c['p'] === 'facebook' && !$fb) $fb = $c; if ($c['p'] === 'tiktok') $tt[$c['name']] = $c; }
        if (empty($o['v3'])) {   // «الرحمن..» نشيد كان بيتحسب كلام: المرفوع يتسمع من جديد
            $o['v3'] = 1; foreach ($o['r'] as $i => $x) if ($x['w'] === 'up') unset($o['r'][$i]); $all = MWC_Status::metas(); foreach ($all as $k => $m) if (isset($m['spk']) && ($m['src'] ?? '') !== 'design') unset($all[$k]['spk']); update_option(MWC_Status::META, $all, false);
        }
        if (empty($o['v2'])) { $o['v2'] = 1; $o['r'] = []; self::voiceless(); }
        $k = 0; $td = 0; $b = MWC_Status::base();
        foreach ((array) get_option(MWC_Social::LOG, []) as $l) {
            if ($l['at'] < time() - 30 * 3600) break; if (empty($l['ok']) || ($l['f'] ?? '') !== MWC_Status::VF) continue; $w = preg_split('~\s+~', trim((string) $l['msg'])); $id = end($w);
            if (isset($tt[$l['ch']]) && $td < 3) { $td++; if (!isset($o['tt'][$id])) $o['tt'][$id] = self::tiktok($tt[$l['ch']], $id); continue; }
            if ($k >= 5 || !$fb || $l['ch'] !== $fb['name'] || !ctype_digit($id) || mb_strpos((string) $l['msg'], 'ستوري') !== false) continue; $k++; if (isset($o['r']['q' . substr(sha1('fb' . $id . $l['n']), 0, 15)])) continue;
            try { $r = MWC_Social::http('GET', MWC_Social::g($id) . '?' . http_build_query(['fields' => 'source', 'access_token' => $fb['auth']['token']])); if (!empty($r['source'])) self::add($o, $l['n'], 'fb' . $id, $r['source']); }
            catch (Throwable $e) { $o['e'] = $id . ' ' . mb_substr($e->getMessage(), 0, 200); }
        }
        $u = 0; foreach (MWC_Status::metas() as $mk => $m) if ($u < 6 && strpos($mk, MWC_Status::VF . '/') === 0 && !in_array($m['src'] ?? '', ['design', 'link'], true) && ($m['state'] ?? '') !== 'archived' && (string) ($m['spk'] ?? '') === '') { $n = substr($mk, strlen(MWC_Status::VF) + 1); if (is_file($b['dir'] . '/' . MWC_Status::VF . '/' . $n) && !isset($o['r']['q' . substr(sha1('up' . $n), 0, 15)])) { $u++; self::add($o, $n, 'up', $b['url'] . '/' . MWC_Status::VF . '/' . rawurlencode($n)); } }
        if (count($o['r']) > 300) $o['r'] = array_slice($o['r'], -300, null, true); if (isset($o['tt'])) $o['tt'] = array_slice($o['tt'], -20, null, true); update_option(self::OPT, $o, false); self::prepare();
    }
    /** وصل تيك توك سليم؟ */
    static function tiktok($c, $id) {
        try { MWC_Social::tt_fresh($c); $r = MWC_Social::http('POST', 'https://open.tiktokapis.com/v2/post/publish/status/fetch/', ['headers' => ['Authorization' => 'Bearer ' . $c['auth']['token'], 'Content-Type' => 'application/json; charset=UTF-8'], 'body' => wp_json_encode(['publish_id' => $id])]); return mb_substr(wp_json_encode($r['data'] ?? $r), 0, 300); }
        catch (Throwable $e) { return mb_substr($e->getMessage(), 0, 200); }
    }
    /** حكايات اتعملت مؤثرات بس من غير كلام: تتأرشف وتتسجل من جديد بصوت (مرة واحدة) */
    static function voiceless() {
        $all = MWC_Status::metas(); $z = [];
        foreach ($all as $k => $m) if (strpos($k, MWC_Status::VF . '/') === 0 && preg_match('/^(ntf|rate)-\d+$/', (string) ($m['story'] ?? '')) && ($m['state'] ?? '') !== 'archived') { $all[$k]['state'] = 'archived'; $all[$k]['why'] = 'mute'; $z[] = $m['story']; }
        if (!$z) return; update_option(MWC_Status::META, $all, false); $s = MWC_Story::o(); foreach ($z as $k) unset($s['done'][$k]); MWC_Story::put(['done' => $s['done']]); MWC_Design::logx('🔇 حكايات من غير كلام رجعت تتسجل بصوت: ' . implode('، ', $z));
    }
    /** يجهز الفيديوهات اللي عليها الدور، نوعية من كل صنف، بالكتير 4 مستنيين */
    static function prepare() {
        $j = MWC_Audio::jobs_all(); $w = 0; foreach ($j as $x) if ($x['type'] === 'safe') $w++; if ($w >= 4) return; $G = []; $rd = []; $dir = MWC_Status::base()['dir'] . '/' . MWC_Status::VF . '/';
        foreach (MWC_Status::metas() as $k => $m) { if (strpos($k, MWC_Status::VF . '/') !== 0 || ($m['src'] ?? '') !== 'design' || ($m['state'] ?? '') === 'archived') continue; $y = MWC_Story::type($m['story'] ?? ''); if (!empty($m['enc'])) { if (empty($m['xp']) && ($m['state'] ?? '') !== 'published' && self::ok($m)) $rd[$y] = ($rd[$y] ?? 0) + 1; continue; } $n = substr($k, strlen(MWC_Status::VF) + 1); if (is_file($dir . $n)) $G[!empty($m['xp']) || ($m['state'] ?? '') === 'published' ? '~' : $y][] = $n; }
        $old = $G['~'] ?? []; unset($G['~']); $xt = (array) (MWC_Story::o()['xt'] ?? []);
        uksort($G, function ($a, $b) use ($rd, $xt) { return [$a !== 'offer', $rd[$a] ?? 0, $xt[$a] ?? 0] <=> [$b !== 'offer', $rd[$b] ?? 0, $xt[$b] ?? 0]; });   // النوعية اللي مالهاش جاهز الأول: قبل كده القديم كان بيسد الطابور على المسلسلات الجديدة
        $L = []; for ($i = 0; $G && $i < 4; $i++) foreach ($G as $a) if (isset($a[$i])) $L[] = $a[$i]; if (!$L) $L = $old;
        foreach ($L as $n) { $id = 's' . substr(sha1($n), 0, 15); if (isset($j[$id])) continue; $j[$id] = ['type' => 'safe', 'n' => $n, 'at' => time()]; if (++$w >= 4) break; } update_option(MWC_Audio::JOBS, $j, false);
    }
    static function jobs() {
        $o = self::o(); $out = []; uasort($o['r'], function ($a, $b) { $w = ['up' => 0, 'old' => 1]; return ($w[$a['w']] ?? 2) <=> ($w[$b['w']] ?? 2); }); foreach ($o['r'] as $id => &$x) { if (isset($x['o']) || $x['tr'] >= 3 || $x['t'] > time() - 900 || count($out) >= 4) continue; $x['t'] = time(); $x['tr']++; $out[] = ['id' => $id, 'type' => 'probe', 'video' => $x['url'], 'n' => $x['w'] . ' ' . mb_substr($x['n'], -12)]; }
        unset($x); if ($out) update_option(self::OPT, $o, false); return $out;
    }
    /** نتيجة القياس. n = فيديو من المكتبة اتجهز */
    static function done($id, $p) {
        $q = array_map(function ($v) { return is_scalar($v) ? mb_substr((string) $v, 0, 400) : ''; }, (array) $p['probe']); $o = self::o(); $td = MWC_Store::riyadh('Y-m-d'); if (($o['hd'] ?? '') !== $td) { $o['hd'] = $td; $o['hn'] = 0; }
        $n = basename((string) ($p['n'] ?? '')); $h = null; if (!empty($p['hear']) && $o['hn'] < self::HEAR) { $o['hn']++; $h = self::hear((string) $p['hear']); if ($h) $q['said'] = $h[1]; }
        if ($h && !$h[0] && $n !== '' && mb_strlen($h[1]) > 6 && MWC_Story::verse(MWC_Status::meta_of(MWC_Status::VF, $n)['story'] ?? '')) $h[0] = 1;   // شعر متقال بصوت بني آدم: كلام
        $bad = !isset($q['error']) && (($q['max'] ?? '') === 'none' || (float) ($q['mean'] ?? 0) < -35 || (float) ($q['black'] ?? 0) > 3 || empty($q['clean']));
        if ($n !== '') {
            $m = MWC_Status::meta_of(MWC_Status::VF, $n); if (!$m || isset($q['error'])) return ['ok' => 1];
            MWC_Status::meta_put(MWC_Status::VF, $n, ['spk' => $h ? $h[0] : '', 'vol' => $q['mean'] ?? ''] + ($bad || ($h && !$h[0]) ? ['state' => 'archived', 'why' => $bad ? 'bad' : 'mute'] : []));
            if ($bad || ($h && !$h[0])) MWC_Design::logx(($bad ? '⚠️ فيديو تالف اتوقف قبل النشر: ' : '🔇 فيديو من غير كلام اتوقف قبل النشر: ') . $n);
            $o['lib'] = array_slice([$n => $q] + (array) ($o['lib'] ?? []), 0, 30, true);
        } elseif (isset($o['r'][$id])) { if ($o['r'][$id]['w'] !== 'up' || !empty($q['clean'])) $q += []; else $bad = false; if ($h) $q['spk'] = $h[0]; $o['r'][$id]['o'] = $q; unset($o['r'][$id]['url']); if ($o['r'][$id]['w'] === 'up' && $h) MWC_Status::meta_put(MWC_Status::VF, $o['r'][$id]['n'], ['spk' => $h[0]]); if ($o['r'][$id]['w'] === 'old') $bad = false; if ($bad) MWC_Design::logx('⚠️ فيديو نزل على فيسبوك وفيه مشكلة: ' . $o['r'][$id]['n']); }
        update_option(self::OPT, $o, false); return ['ok' => 1];
    }
    /** Gemini يسمع: فيه كلام بشري؟ [0|1, النص] أو null */
    static function hear($b64) {
        $c = (array) (Mutqan_AI::runtime()['providers']['gemini'] ?? []); if (empty($c['key']) || strlen($b64) > 900000) return null;
        foreach (['gemini-3.5-flash-lite', 'gemini-2.5-flash'] as $md) {
            $r = wp_remote_post('https://generativelanguage.googleapis.com/v1beta/models/' . $md . ':generateContent', ['timeout' => 60, 'headers' => ['x-goog-api-key' => $c['key'], 'Content-Type' => 'application/json'], 'body' => wp_json_encode(['contents' => [['role' => 'user', 'parts' => [['inlineData' => ['mimeType' => 'audio/mp3', 'data' => $b64]], ['text' => 'Listen. Is there a person TALKING (dialogue or narration)? A nasheed, singing, chanting, humming, vocal "aah" melodies, music or sound effects do NOT count as talking, even when they have words. Return JSON only: {"speech": true only for talking, "kind": "talk|nasheed|music|effects|silent", "text": "the first words you hear, verbatim, or empty"}']]]], 'generationConfig' => ['responseMimeType' => 'application/json', 'temperature' => 0]])]);
            if (is_wp_error($r) || (int) wp_remote_retrieve_response_code($r) !== 200) continue; $j = json_decode(wp_remote_retrieve_body($r), true); $a = json_decode((string) ($j['candidates'][0]['content']['parts'][0]['text'] ?? ''), true); if (is_array($a) && isset($a['speech'])) return [$a['speech'] ? 1 : 0, mb_substr((string) ($a['text'] ?? ''), 0, 160)];
        }
        return null;
    }
}
add_action('mwc_tick', ['MWC_Check', 'tick'], 11);
