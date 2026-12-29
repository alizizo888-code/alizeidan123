<?php
if (!defined('ABSPATH')) exit;
/**
 * 🧠 النظام بيتعلم (علي 2026-12-26 «طور و كمل»): بيقيس الفيديوهات اللي نزلت (مشاهدات يوتيوب، وتفاعل انستجرام) وبيشوف كل نوعية شغالة إزاي،
 * والنوعية الأقوى دورها بيرجع أسرع والأضعف بيستنى أكتر. عدد النشر اليومي ما بيتغيرش، ومفيش نوعية بتقف خالص.
 */
class MWC_Learn {
    const OPT = 'mwc_learn', KEEP = 1200, MINN = 4;
    static function o() { $o = get_option(self::OPT, []); return array_merge(['p' => [], 'rk' => [], 'day' => '', 'bf' => 0], is_array($o) ? $o : []); }
    static function add(&$o, $ch, $n, $id, $at) {
        if (!in_array($ch['p'], ['youtube', 'instagram', 'facebook'], true)) return; $sk = (string) (MWC_Status::meta_of(MWC_Status::VF, $n)['story'] ?? ''); if ($sk === '') return;
        $id = (string) $id; if (!preg_match($ch['p'] === 'youtube' ? '~^[\w-]{11}$~' : '~^\d{10,}$~', $id)) return;
        $o['p'][$ch['p'] . $id] = ['p' => $ch['p'], 'c' => $ch['id'], 'i' => $id, 'k' => $sk, 'at' => (int) $at, 'v' => null];
    }
    /** بعد كل نشر ناجح لفيديو */
    static function published($ch, $it, $id) {
        if (($it['f'] ?? '') !== MWC_Status::VF || ($it['fmt'] ?? '') === 'story') return; $o = self::o(); self::add($o, $ch, $it['n'], $id, time());
        if (count($o['p']) > self::KEEP) $o['p'] = array_slice($o['p'], -self::KEEP, null, true); update_option(self::OPT, $o, false);
    }
    static function tick() {
        if (!class_exists('MWC_Social') || !class_exists('MWC_Story')) return; $day = MWC_Store::riyadh('Y-m-d'); $o = self::o(); if ($o['p'] && ($o['rv'] ?? 0) < 2) { $o['rk'] = self::rank($o['p'], time()); $o['rv'] = 2; update_option(self::OPT, $o, false); } if ($o['day'] === $day || (int) MWC_Store::riyadh('G') < 5) return;
        $o['day'] = $day; update_option(self::OPT, $o, false); $C = []; foreach (MWC_Social::chans() as $c) $C[$c['id']] = $c;
        if (empty($o['bf'])) {   // أول مرة: اللي نزل قبل كده من سجل المنصات
            $o['bf'] = 1; $by = []; foreach ($C as $c) $by[$c['name']][] = $c;
            foreach (array_reverse((array) get_option(MWC_Social::LOG, [])) as $l) if (!empty($l['ok']) && ($l['f'] ?? '') === MWC_Status::VF && mb_strpos((string) $l['msg'], 'ستوري') === false) { $w = preg_split('~\s+~', trim((string) $l['msg'])); foreach ($by[$l['ch']] ?? [] as $c) self::add($o, $c, $l['n'], end($w), $l['at']); }
        }
        $now = time(); $yt = []; $ig = 0; $fbn = 0;
        foreach ($o['p'] as $k => $x) { $age = $now - $x['at']; if ($age < 20 * 3600 || $age > 14 * 86400 || !isset($C[$x['c']])) continue;
            if ($x['p'] === 'youtube') $yt[$x['c']][$x['i']] = $k;
            elseif ($x['p'] === 'facebook') { if ($fbn++ >= 40) continue; try {   // مشاهدات ريلز فيسبوك (علي 2026-12-29): بيدخل في ترتيب النوعيات زي يوتيوب
                $r = MWC_Social::http('GET', 'https://graph.facebook.com/' . MWC_Social::GV . '/' . $x['i'] . '/video_insights?' . http_build_query(['metric' => 'blue_reels_play_count', 'access_token' => $C[$x['c']]['auth']['token'] ?? '']));
                $v = (int) ($r['data'][0]['values'][0]['value'] ?? -1); if ($v < 0) { $r = MWC_Social::http('GET', 'https://graph.facebook.com/' . MWC_Social::GV . '/' . $x['i'] . '?' . http_build_query(['fields' => 'views', 'access_token' => $C[$x['c']]['auth']['token'] ?? ''])); $v = (int) ($r['views'] ?? 0); }
                $o['p'][$k]['v'] = $v; } catch (Throwable $e) {} }
            elseif ($ig < 40) { $ig++; try { $r = MWC_Social::http('GET', MWC_Social::gc($C[$x['c']], $x['i']) . '?' . http_build_query(['fields' => 'like_count,comments_count', 'access_token' => $C[$x['c']]['auth']['token'] ?? ''])); $o['p'][$k]['v'] = 1 + (int) ($r['like_count'] ?? 0) + 3 * (int) ($r['comments_count'] ?? 0); } catch (Throwable $e) {} } }
        foreach ($yt as $c => $ids) foreach (array_chunk($ids, 50, true) as $part) try {
            $r = MWC_Comments::yt('GET', 'videos', ['part' => 'statistics', 'id' => implode(',', array_keys($part)), 'maxResults' => 50], $C[$c]);
            foreach ((array) ($r['items'] ?? []) as $z) if (isset($part[$z['id']])) { $k = $part[$z['id']]; $o['p'][$k]['v'] = (int) ($z['statistics']['viewCount'] ?? 0) + 10 * (int) ($z['statistics']['likeCount'] ?? 0) + 25 * (int) ($z['statistics']['commentCount'] ?? 0); }
        } catch (Throwable $e) { MWC_Design::logx('🧠 قياس يوتيوب ما كملش: ' . mb_substr($e->getMessage(), 0, 90)); }
        $o['rk'] = self::rank($o['p'], $now); update_option(self::OPT, $o, false);
        $t = []; foreach ($o['rk'] as $y => $z) if ($z[1] >= self::MINN) $t[$y] = $z[0]; arsort($t); $m = count(array_filter($o['p'], function ($x) { return $x['v'] !== null; }));
        MWC_Design::logx('🧠 تعلّم من ' . $m . ' فيديو' . (count($t) >= 4 ? ' • الأقوى: ' . implode('، ', array_slice(array_keys($t), 0, 2)) . ' • الأضعف: ' . implode('، ', array_slice(array_keys($t), -2)) : ' • لسه البيانات قليلة'));
    }
    /** قوة كل نوعية = متوسط (الفيديو ÷ متوسط قناته) بعد تهدئة العمر والقيم الشاذة. 1 = عادي */
    static function rank($P, $now) {
        $M = []; $S = []; foreach ($P as $x) if ($x['v'] !== null) { $s = sqrt($x['v'] / max(1, min(7, ($now - $x['at']) / 86400))); $S[] = [$x, $s]; $M[$x['c']][] = $s; }
        $T = []; foreach ($S as [$x, $s]) { $a = array_sum($M[$x['c']]) / count($M[$x['c']]); if ($a > 0) $T[MWC_Story::type($x['k'])][] = min(3, $s / $a); }
        $all = array_merge(...array_values($T ?: [[1]])); $g = max(.01, array_sum($all) / count($all));   // المتوسط العام = 1 بالظبط
        $r = []; foreach ($T as $y => $a) { $a = array_map(function ($v) use ($g) { return $v / $g; }, $a); $r[$y] = [round((array_sum($a) + 2) / (count($a) + 2), 2), count($a)]; } return $r;   // +2 عادي: عينة صغيرة ما تحكمش
    }
    /** بعد كام ساعة النوعية ترجع في الدور. 0 = مالهاش أولوية */
    static function hours($y, $base) {
        static $r = null; if ($r === null) $r = self::o()['rk']; if (empty($r[$y]) || $r[$y][1] < self::MINN) return $base; $q = (float) $r[$y][0];
        if ($base > 0) return max(2, min(14, $base * ($q >= 1.3 ? .6 : ($q >= 1.1 ? .8 : ($q <= .6 ? 2 : ($q <= .85 ? 1.4 : 1))))));
        return $q >= 1.3 ? 8 : 0;
    }
}
add_action('mwc_tick', ['MWC_Learn', 'tick'], 14);
