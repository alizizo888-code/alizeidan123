<?php
if (!defined('ABSPATH')) exit;
/**
 * 🧹 تنضيف اللي نزل (علي 2026-12-26 «فيديوهات كتير في اليوتيوب موسيقى وآهات من غير صوت» و«خلي الحاجة متناسقة»):
 * - يوتيوب: فيديوهاتنا اللي اتعملت من صور + نشيد أو مؤثرات بس بتتحول «خاص» (مش بتتمسح، وبترجع من يوتيوب ستوديو). اللي فيها كلام عنوانها بيتظبط على اللي جواها.
 * - فيسبوك: بيعمل قايمة باللي من غير كلام بس. المسح محتاج موافقة علي.
 * - فيديوهات القناة اللي النظام ما رفعهاش ما بتتلمسش.
 */
class MWC_Clean {
    const OPT = 'mwc_clean', DAY = 90, GO = 1, OLD = 1;   // OLD: شرايح النظام القديم قبل 22 ديسمبر (9 أو 15-16 ثانية). فيديوهات علي المرفوعة مدتها مختلفة وما بتتلمسش
    /** اللي اتراجع بالإيد: صور + نشيد أو مؤثرات من غير كلام */
    const PRIV = 'SeabrcyRihk tRXFzmmAVIo 73unI6WTAKE -FMiZYiG04c _LugSJmG3cE m3aKwqRJ_5k 4xQxwjRiABM 5Hmu9KPXoII i89fAxRUqqY g6jwNPUn39U 5MXDl4c6dTg dLjvn1rnoD4 e7C1Y0Vbltw 5X5tKmvLuFY 8cNd-I3QQUs YctM9WZoWwM 2hpTV3haC2w HqYlKfdRjzU qUYys2EBTLw eimKMcHnn4k M43WS0vKqOo e836zaPglMU hSuR8DfWquk 07eU3xqyjAI dyJyyH1v0Bk 5CI5Dtx4Bkc 7PiL9AINSWo';
    /** حكايات بصوت كابشنها اتغير بعد النشر */
    const SK = ['q_HXl683g8Q' => 'صيانة مكيفات', 'I3akMnO-IjQ' => 'صيانة مكيفات', 'UEVpIgaL7X4' => 'صيانة مكيفات', '7d4-HNun3vs' => 'غسيل مكيفات', 'fEhreYRuEak' => 'غسيل مكيفات', '_uy-qtCSUZ8' => 'صيانة مكيفات سبليت', 'Mtw9JuB0gFk' => 'غسيل مكيفات كونسول', 'HOlGxmX1HQ4' => 'غسيل مكيفات كونسول', '9537ufed8NA' => 'صيانة مكيفات', 'XADaQmN3QqQ' => 'صيانة مكيفات', 'gg7I0l99Hg8' => 'غسيل مكيفات سبليت', 'qvL9MDhk-cE' => 'صيانة مكيفات VRF', 'vN6wrQknvaA' => 'غسيل مكيفات'];
    static function o() { $o = get_option(self::OPT, []); return array_merge(['yt' => [], 'fb' => [], 'v' => 0, 'd' => '', 'n' => 0], is_array($o) ? $o : []); }
    static function nz($t) { $t = preg_replace('~[\x{064B}-\x{0652}\x{0640}]~u', '', (string) $t); return preg_replace('~[^\p{Arabic}\p{L}\p{N}]+~u', '', strtr($t, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا'])); }
    /** الحكاية اللي الكابشن ده بتاعها. '' = مش حكاية بصوت */
    static function story($text) {
        static $M = null; if ($M === null) { $M = []; foreach (MWC_Story::bank() as $k => $b) { $s = self::nz(implode(' ', array_slice(explode("\n", (string) $b['cap']), 0, 2))); if (mb_strlen($s) >= 14) $M[$k] = mb_substr($s, 0, 44); } }
        $t = self::nz($text); if (strpos($t, self::nz('حلقات ورا بعض')) !== false) return 'comp'; $best = ''; $l = 0; foreach ($M as $k => $s) if (mb_strlen($s) > $l && strpos($t, $s) !== false) { $best = $k; $l = mb_strlen($s); }
        if ($best === '') {   // صياغة قديمة أو عنوان خاطف: أول سطر أو الجملة، في أول الكلام بس (الجمل الثابتة آخر البوست بتتكرر في كله)
            static $H = null; if ($H === null) { $H = []; foreach (MWC_Story::bank() as $k => $b) foreach ([strtok((string) $b['cap'], "\n"), $b['hk'] ?? ''] as $s) { $s = self::nz($s); if (mb_strlen($s) >= 15) $H[$s] = isset($H[$s]) && $H[$s] !== $k ? '' : $k; } }
            $t = self::nz(mb_substr((string) $text, 0, 230)); foreach ($H as $s => $k) if ($k !== '' && mb_strlen($s) > $l && strpos($t, (string) $s) !== false) { $best = $k; $l = mb_strlen($s); }
        }
        return $best;
    }
    const MUTED = ['ntf-1' => 1, 'rate-1' => 1];   // النسخ اللي نزلت قبل ما يتسجلوا بصوت
    static function tick() {
        if (get_transient('mwc_clean_w') || !class_exists('MWC_Comments') || substr(MWC_Status::base()['dir'], -19) !== '/uploads/mwc-status') return; set_transient('mwc_clean_w', 1, 100); $o = self::o(); $C = []; foreach (MWC_Social::chans() as $c) $C[$c['id']] = $c;
        if ($o['v'] < 1) { $o['v'] = 1; update_option(self::OPT, $o, false); self::library(); $o = self::scan($o, $C); update_option(self::OPT, $o, false); return; }
        if ($o['v'] < 2) {   // المراجعة اليدوية للقايمة قبل أي تغيير
            $o['v'] = 2; $P = array_flip(explode(' ', self::PRIV));
            foreach ($o['yt'] as $id => &$x) { if ($x['act'] !== 'private') continue; if (isset(self::SK[$id])) { if (mb_strpos($x['t'], self::SK[$id] . ' حي') === 0) { unset($o['yt'][$id]); continue; } $x['act'] = 'title'; $x['kw'] = self::SK[$id]; } elseif (!isset($P[$id])) unset($o['yt'][$id]); } unset($x);
            $q = MWC_Check::o(); foreach ($q['r'] as $id => $x) if ($x['w'] === 'old' && !isset($x['o'])) { $z = $o['fb'][substr($x['n'], 4)] ?? []; if (($z['at'] ?? '9') > '2026-12-22T13' || ($z['t'] ?? '') === '') unset($q['r'][$id]); } update_option(MWC_Check::OPT, $q, false); update_option(self::OPT, $o, false); return;
        }
        if (self::OLD && $o['v'] < 4) { $o['v'] = 4; foreach ($o['yt'] as &$x) $x['tr'] = 0; unset($x); $T = array_filter((array) ($o['other'] ?? []), function ($t) { return (bool) preg_match('~راسلنا على الواتساب|━━~u', $t); }); $yc = null; foreach ($C as $c) if ($c['p'] === 'youtube') { $yc = $c; break; }
            if ($yc) foreach (array_chunk(array_keys($T), 50) as $ids) try { foreach ((array) (MWC_Comments::yt('GET', 'videos', ['part' => 'contentDetails,snippet', 'id' => implode(',', $ids)], $yc)['items'] ?? []) as $v) { $id = $v['id']; $o['len'][$id] = $v['contentDetails']['duration'] ?? ''; $cid = ''; foreach ($C as $c) if ($c['p'] === 'youtube' && $c['ext'] === ($v['snippet']['channelId'] ?? '')) $cid = $c['id'];
                if ($cid !== '' && preg_match('~^PT(9|1[56])S$~', $o['len'][$id])) $o['yt'][$id] = ['c' => $cid, 'act' => 'private', 't' => $T[$id], 's' => 'old']; } } catch (Throwable $e) { $o['e']['old'] = mb_substr($e->getMessage(), 0, 160); }
            update_option(self::OPT, $o, false); return; }
        if (!self::GO) return; $day = MWC_Store::riyadh('Y-m-d'); if ($o['d'] !== $day) { $o['d'] = $day; $o['n'] = 0; } $k = 0;
        if (($o['wait'] ?? 0) > time()) return;
        foreach ($o['yt'] as $id => &$x) {
            if ($x['act'] === 'title' || isset($x['done']) || ($x['tr'] ?? 0) >= 3 || $k >= 6 || $o['n'] >= self::DAY) continue; $k++; $o['n']++; $x['tr'] = ($x['tr'] ?? 0) + 1;
            try { $x['done'] = $x['act'] === 'private' ? self::hide($C[$x['c']] ?? self::owner($C, $id), $id) : self::retitle($C[$x['c']], $id, $x['kw']); unset($x['e']); } catch (Throwable $e) { $x['e'] = mb_substr($e->getMessage(), 0, 160); if (stripos($x['e'], 'insufficient') !== false || strpos($x['e'], 'HTTP 401') === 0) { $x['tr'] = 0; $o['n']--; $o['need'] = $x['c']; $o['wait'] = time() + 600; break; } if (stripos($x['e'], 'quota') !== false) { $o['n'] = self::DAY; $x['tr']--; break; } }
        }
        unset($x); if ($k) { update_option(self::OPT, $o, false); if (!array_filter($o['yt'], function ($x) { return $x['act'] !== 'title' && !isset($x['done']); })) MWC_Design::logx('🧹 يوتيوب اتنضف: ' . count(array_filter($o['yt'], function ($x) { return $x['act'] === 'private'; })) . ' خاص • ' . count(array_filter($o['yt'], function ($x) { return $x['act'] === 'title'; })) . ' عنوان اتظبط'); }
    }
    static function scan($o, $C) {
        $ours = (array) get_option('mwc_yt_titles', []);
        foreach ($C as $c) try {
            if ($c['p'] === 'youtube') foreach (MWC_Comments::info_list($c) as $x) {
                $s = self::story($x['t'] . ' ' . $x['d']); $mine = isset($ours[$x['id']]) || strpos($x['d'], 'oxygen-gallery') !== false; if (!$mine) { $o['other'][$x['id']] = mb_substr($x['t'], 0, 90); continue; }
                if ($s === '' || isset(self::MUTED[$s])) { $o['yt'][$x['id']] = ['c' => $c['id'], 'act' => 'private', 't' => $x['t'], 's' => $s]; continue; }
                $kw = $s === 'comp' ? '' : (string) (MWC_Story::bank()[$s]['kw'] ?? ''); if ($kw !== '' && mb_strpos($x['t'], $kw . ' ') !== 0) $o['yt'][$x['id']] = ['c' => $c['id'], 'act' => 'title', 't' => $x['t'], 's' => $s, 'kw' => $kw]; else $o['good'] = ($o['good'] ?? 0) + 1;
            }
            if ($c['p'] === 'facebook') foreach (['videos', 'video_reels'] as $e) { $af = '';
                for ($i = 0; $i < 5; $i++) { $r = MWC_Comments::q($c['ext'] . '/' . $e, array_filter(['limit' => 50, 'fields' => 'id,description,length,created_time,source,permalink_url', 'after' => $af]), $c);
                    foreach ((array) ($r['data'] ?? []) as $x) { if (isset($o['fb'][$x['id']]) || isset($o['fbok'][$x['id']])) continue; $s = self::story($x['description'] ?? ''); if ($s !== '' && !isset(self::MUTED[$s])) { $o['fbok'][$x['id']] = $s; continue; }
                        $o['fb'][$x['id']] = ['t' => mb_substr((string) ($x['description'] ?? ''), 0, 90), 'l' => round((float) ($x['length'] ?? 0)), 'at' => substr((string) ($x['created_time'] ?? ''), 0, 16), 'u' => (string) ($x['permalink_url'] ?? '')];
                        if (!empty($x['source']) && $s === '') { $q = MWC_Check::o(); MWC_Check::add($q, 'fbv-' . $x['id'], 'old', $x['source']); update_option(MWC_Check::OPT, $q, false); } }
                    $af = (string) ($r['paging']['cursors']['after'] ?? ''); if ($af === '' || empty($r['paging']['next'])) break; } }
        } catch (Throwable $e) { $o['e'][$c['id']] = mb_substr($e->getMessage(), 0, 200); }
        return $o;
    }
    /** القناة صاحبة الفيديو (القديم مش متسجل قناته) */
    static function owner($C, $id) { foreach ($C as $c) if ($c['p'] === 'youtube') { $ch = MWC_Comments::yt('GET', 'videos', ['part' => 'snippet', 'id' => $id], $c)['items'][0]['snippet']['channelId'] ?? ''; foreach ($C as $d) if ($d['p'] === 'youtube' && $d['ext'] === $ch) return $d; break; } throw new Exception('القناة مش معروفة'); }
    static function hide($c, $id) {
        $v = MWC_Comments::yt('GET', 'videos', ['part' => 'status', 'id' => $id], $c)['items'][0]['status'] ?? null; if (!$v) return 'gone'; if (($v['privacyStatus'] ?? '') === 'private') return 'private';
        MWC_Comments::yt('PUT', 'videos', ['part' => 'status'], $c, ['id' => $id, 'status' => ['privacyStatus' => 'private', 'embeddable' => $v['embeddable'] ?? true, 'license' => $v['license'] ?? 'youtube', 'publicStatsViewable' => $v['publicStatsViewable'] ?? true, 'selfDeclaredMadeForKids' => false]]);
        return (string) (MWC_Comments::yt('GET', 'videos', ['part' => 'status', 'id' => $id], $c)['items'][0]['status']['privacyStatus'] ?? '?');
    }
    static function retitle($c, $id, $kw) {
        $v = MWC_Comments::yt('GET', 'videos', ['part' => 'snippet', 'id' => $id], $c)['items'][0]['snippet'] ?? null; if (!$v) return 'gone';
        [$h, $r] = array_pad(explode(' | ', (string) $v['title'], 2), 2, ''); if (!preg_match('~(?:حي .+ )?(?:مكة وجدة|مكة|جدة)$~u', trim(str_replace('#Shorts', '', $h)), $m)) return 'skip';
        $nh = $kw . ' ' . $m[0]; $sh = strpos($v['title'], '#Shorts') !== false ? ' #Shorts' : ''; $r = trim(str_replace('#Shorts', '', $r)); $t = $nh . ($r !== '' ? ' | ' . $r : ''); while (mb_strlen($t . $sh) > 98 && mb_strrpos($t, ' ') > 40) $t = mb_substr($t, 0, mb_strrpos($t, ' ')); $t .= $sh;
        $s = array_intersect_key($v, array_flip(['categoryId', 'tags', 'defaultLanguage', 'defaultAudioLanguage'])); $old = trim(str_replace('#Shorts', '', $h)); $s['title'] = $t; $s['description'] = str_replace($old, $nh, (string) $v['description']); $g = (array) ($s['tags'] ?? []); if ($g) { $g[0] = $nh; $s['tags'] = $g; }
        MWC_Comments::yt('PUT', 'videos', ['part' => 'snippet'], $c, ['id' => $id, 'snippet' => $s]); $T = (array) get_option('mwc_yt_titles', []); if (isset($T[$id])) { $T[$id] = trim(str_replace('#Shorts', '', $t)); update_option('mwc_yt_titles', $T, false); }
        return $t;
    }
    /** المكتبة: أي فيديو من تصميمنا مش حكاية بصوت بيتأرشف (مش بيتمسح)، والحكايتين اللي مشهدهم الأول مكيف وكلامهم تبريد يترسموا من جديد */
    static function library() {
        $all = MWC_Status::metas(); $z = 0; $re = [];
        foreach ($all as $k => $m) { if (strpos($k, MWC_Status::VF . '/') !== 0 || ($m['src'] ?? '') !== 'design' || ($m['state'] ?? '') === 'archived') continue; $s = (string) ($m['story'] ?? '');
            if ($s === '') { $all[$k]['state'] = 'archived'; $all[$k]['why'] = 'nospeech'; $z++; } elseif (in_array($s, ['cater', 'warehouse', 'hangar-11'], true)) { $all[$k]['state'] = 'archived'; $all[$k]['why'] = 'mismatch'; $re[] = $s; } }
        if ($z || $re) update_option(MWC_Status::META, $all, false); if ($re) { $s = MWC_Story::o(); foreach ($re as $k) unset($s['done'][$k]); MWC_Story::put(['done' => $s['done']]); }
        $q = get_option(MWC_Social::Q, []); if (is_array($q)) { $q = array_values(array_filter($q, function ($x) use ($all) { return ($all[$x['f'] . '/' . ($x['n'] ?? '')]['state'] ?? '') !== 'archived'; })); update_option(MWC_Social::Q, $q, false); }
        MWC_Design::logx('🧹 المكتبة: ' . $z . ' فيديو من غير كلام اتأرشف • ' . count($re) . ' بيترسم من جديد');
    }
}
add_action('mwc_tick', ['MWC_Clean', 'tick'], 15);
