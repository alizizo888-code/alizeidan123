<?php
/** 📖 حكايات إيسو بالشِّعر (علي 2026-12-29 «نضيف نمط الأشعار والأناشيد»): قصايد مصرية قصيرة عن الشعر والبشرة بشخصيات إيسو 3D.
 *  النص في esoo/poems.json، الصوت ستات مصريات (MWC_EsooVoice، نفس عدّاد الحصة)، الرسم على الـVPS (dz/poem.py)، والناتج في مكتبة إيسو لوحدها. من غير موسيقى. */
if (!defined('ABSPATH')) exit;
class MWC_EsooPoem {
    const OPT = 'esoo_poem', PER = 3, DAY = 2;   // 3 قصايد في التسجيلة، وتسجيلتين في اليوم بالكتير
    static function o() { $o = get_option(self::OPT, []); return array_merge(['done' => [], 'try' => [], 'day' => '', 'n' => 0, 'last' => ''], is_array($o) ? $o : []); }
    static function bank() { return json_decode((string) @file_get_contents(__DIR__ . '/esoo/poems.json'), true) ?: []; }
    static function tick() {
        if (!class_exists('MWC_Design') || !class_exists('MWC_EsooVoice') || empty(MWC_Design::cfg()['on']) || get_transient('esoo_poem_w')) return;
        $o = self::o(); $day = MWC_Story::pday(); if ($o['day'] !== $day) { $o['day'] = $day; $o['n'] = 0; } if ((int) $o['n'] >= self::DAY) return;
        foreach (MWC_Design::o(MWC_Design::Q) as $x) if (!empty($x['es'])) return;   // اللي في الرسم يخلص الأول
        $B = self::bank(); $P = []; foreach ($B as $k => $b) if (!isset($o['done'][$k]) && count($P) < self::PER) $P[$k] = ['k' => $k, 'va' => $b['va'] ?? 'Sulafat', 'vb' => $b['vb'] ?? 'Leda', 'l' => array_map(function ($s) { return ['w' => 'a', 't' => $s['ar'], 'st' => $s['s'] === 'poem' ? 'playful rhythmic nursery-rhyme recitation, clearly keeping the beat and the rhyme, expressive storyteller' : 'warm, friendly, inviting']; }, $b['l'])];
        if (!$P) return; set_transient('esoo_poem_w', 1, 900); $r = MWC_EsooVoice::rec(array_values($P));
        if (is_wp_error($r)) { $o['last'] = gmdate('m-d H:i ') . $r->get_error_message(); update_option(self::OPT, $o, false); return; }
        $o['n'] = (int) $o['n'] + 1; $d = MWC_EsooVoice::dir(); $ok = [];
        foreach ($P as $k => $p) {
            $q = MWC_EsooVoice::check($p); $o['qa'][$k] = is_wp_error($q) ? $q->get_error_message() : $q;
            if (!is_wp_error($q) && ((int) ($q['score'] ?? 9) < 5 || count((array) ($q['bad'] ?? [])) > 1 || (isset($q['female']) && !$q['female'])) && (int) ($o['try'][$k] ?? 0) < 2) { $o['try'][$k] = (int) ($o['try'][$k] ?? 0) + 1; continue; }
            $x = MWC_EsooVoice::o()['k'][$k] ?? null; $a = (string) @file_get_contents($d['dir'] . '/' . $k . '.pcm'); if (!$x || $a === '') continue; $w = str_repeat("\0\0", 6000);
            foreach ($x['g'] as $g) $w .= substr($a, 2 * (int) ($g[0] * MWC_EsooVoice::SR), 2 * (int) (($g[1] - $g[0]) * MWC_EsooVoice::SR)) . str_repeat("\0\0", 26400);   // سكتة واضحة بين كل بيتين
            $n = $k . '-' . substr(md5($w), 0, 8) . '.wav'; file_put_contents($d['dir'] . '/' . $n, MWC_Story::wav($w));
            MWC_Long::add(['k' => 'illus/story', 'top' => 'brand', 'vid' => 1, 'story' => $B[$k]['l'], 'voice' => $d['url'] . '/' . $n, 'vl' => null, 'vo' => 0, 'sk' => $k, 'es' => 1, 'esf' => $B[$k]['f'], 'cap' => $B[$k]['cap']]); $o['done'][$k] = time(); $ok[] = $k;
        }
        $o['last'] = gmdate('m-d H:i ') . 'ok ' . implode(' ', $ok); update_option(self::OPT, $o, false);
    }
    /** الفيديو أو الغلاف وصل من الـVPS ← مكتبة إيسو (مش مكتبة أكسجين) */
    static function store($x, $kind, $part) {
        return MWC_Esoo::on('esoo', function () use ($x, $kind, $part) {
            $h = (string) file_get_contents($part, false, null, 0, 12); if ($kind === 'vid' ? substr($h, 4, 4) !== 'ftyp' : substr($h, 0, 2) !== "\xff\xd8") return false;
            $b = MWC_Esoo::base(); wp_mkdir_p($b['dir']); $src = 'poem:' . $x['sk'] . ':' . $kind; $id = 'p' . substr(md5($src), 0, 9); $sl = class_exists('MWC_Titles') ? MWC_Titles::slug((string) ($x['story'][0]['ti'] ?? '') . ' ' . MWC_Esoo::ykw((string) $x['cap']), 44) : ''; $n = $id . ($sl !== '' ? '-' . $sl : '') . ($kind === 'vid' ? '.mp4' : '.jpg');
            if (!@rename($part, $b['dir'] . '/' . $n)) { if (!@copy($part, $b['dir'] . '/' . $n)) return false; @unlink($part); }
            $L = MWC_Esoo::get(MWC_Esoo::LIB); if (!in_array($src, array_column($L, 'src'), true)) { $L[] = ['id' => $id, 'file' => $n, 'f' => $x['esf'] ?? 'tips', 'cap' => (string) $x['cap'], 'src' => $src, 'at' => time(), 'used' => [], 'top' => 1] + ($kind === 'vid' ? ['v' => 1] : []); MWC_Esoo::put(MWC_Esoo::LIB, $L); }
            if ($kind === 'vid') MWC_Esoo::log('', '📖 قصيدة جديدة في المكتبة', true, (string) ($x['story'][0]['ti'] ?? '')); return $n;
        });
    }
}
add_action('mwc_tick', ['MWC_EsooPoem', 'tick'], 5);
