<?php
/**
 * 🎨 مكتبة تصميمات أكسجين (علي 2026-12-21)
 * - كل صورة في المكتبة بيتعملها على سيرفر الـVPS بوست مصمم 1080×1350 + ريل 15 ثانية (ستايل ريل ClimaOps اللي علي بعته).
 * - التصميمات بتتجمع في فولدر خاص «🎨 تصميمات أكسجين» (الريلز في الفيديوهات) وبتدخل جدول النشر — الأصل ما بيتلمسش.
 * - بتطوّر نفسها: كل تصميم معاه «تركيبة» (شكل + ألوان + عنوان). كل يوم بنقيس التفاعل على فيسبوك وانستجرام،
 *   والتركيبات الأقوى بتاخد فرص أكتر، والعناوين الضعيفة بتتقاعد ويتولّد بدالها جديد، والتصميمات الضعيفة بتتأرشف (مش بتتمسح)،
 *   وكل يوم بتتعمل دفعة تصميمات جديدة.
 */
if (!defined('ABSPATH')) exit;

class MWC_Design {
    const FD = 'designs';
    const CFG = 'mwc_design_cfg', Q = 'mwc_design_q', SRC = 'mwc_design_src', HEADS_O = 'mwc_design_heads', STATS = 'mwc_design_stats', LOG = 'mwc_design_log';
    const LAYOUTS = ['card' => 'كارت', 'hero' => 'صورة كاملة', 'split' => 'نص ونص'];
    /** 🎨 رسومات جديدة (علي 2026-12-21: «نفس الفكرة بس عربي وصور مختلفة وجديدة»): مشاهد مرسومة على السيرفر، مش من المكتبة */
    const SCENES = ['gauges' => 'ac-maint', 'cooling' => 'brand', 'wash' => 'ac-wash', 'install' => 'ac-install', 'cold' => 'cold-maint', 'gas' => 'ac-maint', 'tools' => 'ac-maint', 'outdoor' => 'tips-general'];
    const PALS = ['teal' => 'تركواز', 'coral' => 'مرجاني', 'gold' => 'دهبي', 'green' => 'أخضر'];
    /** بنك العناوين — لهجة سعودية، والكلام الأول لأهل البيت (علي 2026-12-22: «بستهدف السعوديين وبالأخص النساء السعوديات»).
     *  [سطر أبيض، سطر ملون] بيمشوا مع بعض + سطور صغيرة + تيكتات. لما البنك يتغير زوّد BANK_V: القديم بيتأرشف وبيتعمل بداله. */
    const BANK_V = 'ksa1';
    const BANK = [
        'ac-wash' => ['pairs' => [['ريحة المكيف', 'مضايقتك؟'], ['متى آخر مرة', 'غسلتي مكيفك؟'], ['هواء نظيف', 'لبيتك وعيالك'], ['غبار المكيف', 'يوصل لغرفتك'], ['غسلة وحدة', 'وتحسين بالفرق'], ['قبل العزيمة', 'جهّزي مكيفاتك'], ['مكيفك يرجع', 'مثل الجديد']],
                      'subs' => ['غسيل عميق للوحدة الداخلية والخارجية', 'ننظف الفلتر والمروحة ومجرى التصريف', 'سبليت وشباك ودولابي في مكة وجدة', 'نحافظ على نظافة المكان وقت الشغل'],
                      'pills' => ['غسيل مكيفات • مكة وجدة', 'غسيل مكيفات البيت', 'نظافة مكيفك']],
        'ac-maint' => ['pairs' => [['المكيف شغال', 'وما يبرّد؟'], ['صوته عالي', 'وينقّط موية؟'], ['غرفتك حارة', 'والمكيف شغال؟'], ['المكيف يفصل', 'من نفسه؟'], ['لا تنتظرين', 'العطل يكبر'], ['فاتورة الكهرباء', 'مرتفعة عليك؟']],
                       'subs' => ['فني متخصص يوصلكم في نفس اليوم', 'نكشف السبب ونوضحه لك قبل نبدأ', 'فحص مجاني لحد مكيفين', 'إصلاح بضمان في مكة وجدة'],
                       'pills' => ['صيانة مكيفات • مكة وجدة', 'صيانة وإصلاح', 'فني مكيفات']],
        'ac-install' => ['pairs' => [['بيت جديد؟', 'مكيفاتك علينا'], ['شريتي مكيف؟', 'نركّبه لك صح'], ['ناقلين بيت؟', 'ننقل مكيفاتكم'], ['تركيب مرتب', 'من أول مرة']],
                         'subs' => ['تمديد نحاس وعزل وتشطيب مرتب', 'سبليت وشباك ودولابي بضمان', 'فك ونقل وتركيب في مكة وجدة'],
                         'pills' => ['تركيب مكيفات • مكة وجدة', 'فك ونقل وتركيب', 'تركيب مكيفات']],
        'cold-maint' => ['pairs' => [['غرفة التبريد', 'وقفت فجأة؟'], ['بضاعتك أمانة', 'لا تخاطر فيها'], ['ثلاجة المحل', 'ما تبرّد؟'], ['غرف تجميد', 'تشتغل بثبات']],
                         'subs' => ['صيانة وتركيب غرف التبريد في مكة وجدة', 'متابعة دورية للمحلات والمستودعات', 'كشف أعطال الكمبروسر والتسريب'],
                         'pills' => ['غرف تبريد وتجميد', 'غرف تبريد', 'للمحلات والمستودعات']],
        'tips-general' => ['pairs' => [['تبين فاتورة', 'كهرباء أقل؟'], ['مكيف نظيف', 'يوفّر عليك'], ['خلي مكيفك', 'على 24'], ['فلتر المكيف', 'متى تنظفينه؟']],
                           'subs' => ['نظفي الفلتر كل أسبوعين', 'الغسيل الدوري يرجّع قوة التبريد', 'نصايح أكسجين لبيت أبرد'],
                           'pills' => ['نصيحة أكسجين', 'تعرفين؟', 'معلومة تهمك']],
        'tips-guide' => ['pairs' => [['علامات تقول لك', 'المكيف يبي صيانة'], ['قبل الصيف', 'جهّزي مكيفات البيت'], ['كل 6 شهور', 'غسيل للمكيف'], ['انتبهي', 'لصوت المكيف']],
                         'subs' => ['لو لاحظتي وحدة منها تواصلي معنا', 'غسيل وصيانة قبل يشتد الحر', 'جدول بسيط يطوّل عمر المكيف'],
                         'pills' => ['انتبهي!', 'تذكير أكسجين', 'جدول الصيانة']],
        'brand' => ['pairs' => [['مكيفات بيتك', 'علينا'], ['راحة بيتك', 'تبدأ من هواه'], ['الحقي العرض', 'قبل ينتهي'], ['فني مكيفات', 'لين باب بيتك'], ['أكسجين', 'برودة تريّحك']],
                    'subs' => ['غسيل • صيانة • تركيب • غرف تبريد', 'فحص مجاني لحد مكيفين', 'خدمة في نفس اليوم مع ضمان'],
                    'pills' => ['أكسجين للصيانة', 'عروض أكسجين', 'مكة وجدة']],
    ];

    static function routes() {
        $r = function ($path, $m, $cb, $perm) { register_rest_route(MWC_NS, $path, ['methods' => $m, 'callback' => $cb, 'permission_callback' => $perm]); };
        $r('/status-media/design/jobs', 'GET', [__CLASS__, 'jobs'], '__return_true');
        $r('/status-media/design/done', 'POST', [__CLASS__, 'done'], '__return_true');
        $r('/status-media/design', 'GET', [__CLASS__, 'state'], ['MWC_Rest', 'auth']);
        $r('/status-media/design', 'POST', [__CLASS__, 'cfg_save'], ['MWC_Rest', 'auth']);
    }
    static function o($k, $d = []) { $v = get_option($k, $d); return is_array($v) ? $v : $d; }
    static function cfg() { return array_merge(['on' => 1, 'img' => 1, 'vid' => 1, 'daily' => 6, 'evolve' => 1, 'illus' => 10], self::o(self::CFG)); }
    static function logx($t) { $l = self::o(self::LOG); array_unshift($l, ['at' => time(), 't' => $t]); update_option(self::LOG, array_slice($l, 0, 60), false); }

    /* ---------- العناوين (بتتولد وتتقاعد) ---------- */
    static function heads() {
        $h = self::o(self::HEADS_O); self::rebank($h);
        if (!$h) { foreach (self::BANK as $f => $b) foreach ($b['pairs'] as $i => $p) $h[] = self::mk($f, $p, $b['subs'][$i % count($b['subs'])], $b['pills'][$i % count($b['pills'])]); update_option(self::HEADS_O, $h, false); }
        return $h;
    }
    /** البنك اتغير: نبدأ بعناوين جديدة، والتصميمات بالكلام القديم تتأرشف (مش بتتمسح) وصورها ترجع الطابور */
    static function rebank(&$h) {
        if (get_option('mwc_design_bankv') === self::BANK_V) return; update_option('mwc_design_bankv', self::BANK_V, false);
        update_option('mwc_design_heads_old', array_merge(self::o('mwc_design_heads_old'), $h), false); $h = []; $n = 0;
        $all = MWC_Status::metas();
        foreach ($all as $k => &$m) if (($m['src'] ?? '') === 'design' && ($m['state'] ?? '') !== 'archived') { $m['state'] = 'archived'; $m['why'] = 'bank-' . self::BANK_V; $n++; }
        unset($m); update_option(MWC_Status::META, $all, false);
        update_option(self::Q, [], false); update_option(self::SRC, [], false); delete_transient('mwc_dz_fill'); delete_option('mwc_design_illus0');
        self::logx('🇸🇦 محتوى سعودي جديد: اتأرشف ' . $n . ' تصميم قديم وبيتعمل بدالهم');
    }
    static function mk($f, $p, $sub, $pill) { return ['id' => substr(md5($f . $p[0] . $p[1] . $sub . $pill), 0, 8), 'f' => $f, 'l1' => $p[0], 'l2' => $p[1], 'sub' => $sub, 'pill' => $pill, 'born' => time(), 'off' => 0]; }
    static function topic($f) { return isset(self::BANK[$f]) ? $f : 'brand'; }
    /** عنوان جديد مختلف عن الموجود: [سطرين] × سطر صغير × تيكت */
    static function spawn($f, &$H) {
        $b = self::BANK[$f]; $have = array_column($H, 'id');
        for ($i = 0; $i < 30; $i++) {
            $x = self::mk($f, $b['pairs'][array_rand($b['pairs'])], $b['subs'][array_rand($b['subs'])], $b['pills'][array_rand($b['pills'])]);
            if (!in_array($x['id'], $have, true)) { $H[] = $x; return $x; }
        }
        return null;
    }

    /* ---------- الاختيار: الأقوى ياخد فرص أكتر (وربع الوقت تجربة) ---------- */
    static function arms() {
        $A = ['lay' => [], 'pal' => [], 'h' => []];
        foreach (self::o(self::STATS) as $s) { if (empty($s['v']) || empty($s['pubs'])) continue;
            foreach (['lay', 'pal', 'h'] as $k) { $id = (string) ($s['v'][$k] ?? ''); if ($id === '') continue; $A[$k][$id]['n'] = ($A[$k][$id]['n'] ?? 0) + 1; $A[$k][$id]['s'] = ($A[$k][$id]['s'] ?? 0) + (float) ($s['score'] ?? 0); } }
        return $A;
    }
    static function choose($opts, $arm) {
        if (!$opts) return null;
        if (mt_rand(1, 100) <= 25) return $opts[array_rand($opts)];
        $best = null; $bv = -1;
        foreach ($opts as $o) { $n = $arm[$o]['n'] ?? 0; $m = $n ? $arm[$o]['s'] / $n : 0; $v = $m + 2 / sqrt($n + 1) + mt_rand(0, 100) / 1000; if ($v > $bv) { $bv = $v; $best = $o; } }
        return $best;
    }
    static function variant($f) {
        $A = self::arms(); $t = self::topic($f);
        $H = array_values(array_filter(self::heads(), function ($h) use ($t) { return $h['f'] === $t && empty($h['off']) && empty($h['season']); }));
        return ['lay' => self::choose(array_keys(self::LAYOUTS), $A['lay']), 'pal' => self::choose(array_keys(self::PALS), $A['pal']), 'h' => self::choose(array_column($H, 'id'), $A['h'])];
    }

    /* ---------- المصادر والطابور ---------- */
    static function sources() {
        $out = [];
        foreach (array_keys(MWC_Status::all_folders()) as $f) {
            if (in_array($f, ['inbox', MWC_Status::VF, self::FD], true) || !class_exists('MWC_Social')) continue;
            foreach (MWC_Social::lib($f) as $x) { $m = MWC_Status::meta_of($f, $x['name']); if (($m['src'] ?? '') === 'design') continue; $out[$f . '/' . $x['name']] = $x['url']; }
        }
        return $out;
    }
    static function enqueue($k, $vid) {
        [$f] = explode('/', $k, 2); $v = self::variant($f); $q = self::o(self::Q);
        $id = substr(sha1($k . json_encode($v) . microtime()), 0, 16);
        $q[$id] = ['k' => $k, 'v' => $v, 'vid' => $vid ? 1 : 0, 'st' => 'wait', 't' => 0, 'tries' => 0, 'at' => time()];
        update_option(self::Q, $q, false); return $id;
    }
    static function enqueue_illus($n) {
        $Hs = self::heads(); $q = self::o(self::Q); $A = self::arms(); $sc = array_keys(self::SCENES);
        for ($i = 0; $i < $n; $i++) {
            $scene = $sc[($i + mt_rand(0, 99)) % count($sc)]; $t = self::SCENES[$scene];
            $H = array_values(array_filter($Hs, function ($h) use ($t) { return $h['f'] === $t && empty($h['off']) && empty($h['season']); }));
            $v = ['lay' => 'illus', 'pal' => self::choose(array_keys(self::PALS), $A['pal']), 'h' => self::choose(array_column($H, 'id'), $A['h'])];
            $id = substr(sha1($scene . microtime() . $i), 0, 16);
            $q[$id] = ['k' => 'illus/' . $scene, 'v' => $v, 'vid' => mt_rand(0, 1), 'seed' => mt_rand(1, 999999), 'st' => 'wait', 't' => 0, 'tries' => 0, 'at' => time()];
        }
        update_option(self::Q, $q, false); return $n;
    }
    /** أول مرة: كل صورة لسه ما اتصممتش تدخل الطابور */
    static function fill_base() {
        if (!get_option('mwc_design_illus0')) { update_option('mwc_design_illus0', 1, false); self::enqueue_illus(60); self::logx('🎨 أول دفعة رسومات جديدة: 60'); }
        $src = self::o(self::SRC); $q = self::o(self::Q); $queued = array_column($q, 'k'); $n = 0;
        foreach (self::sources() as $k => $u) if (empty($src[$k]) && !in_array($k, $queued, true)) { self::enqueue($k, true); $n++; }
        return $n;
    }
    /** دفعة اليوم: صور اتصممت أقل عدد مرات → تصميمات جديدة بتركيبات مختارة */
    static function wave($k) {
        $c = self::cfg(); $src = self::o(self::SRC); $S = self::sources(); if (!$S) return 0;
        $L = array_keys($S); usort($L, function ($a, $b) use ($src) { return ($src[$a] ?? 0) <=> ($src[$b] ?? 0) ?: mt_rand(-1, 1); });
        $n = 0; foreach (array_slice($L, 0, $k) as $x) { self::enqueue($x, !empty($c['vid']) && mt_rand(0, 1)); $n++; }
        return $n;
    }

    static function jobs(WP_REST_Request $req) {
        if (!MWC_Social::key_ok($req)) return new WP_Error('forbidden', 'مفتاح غلط', ['status' => 403]);
        MWC_Social::nocache();
        $c = self::cfg(); if (empty($c['on']) || (class_exists('MWC_Audio') && MWC_Audio::warming())) return ['jobs' => []];
        self::heads(); $q = self::o(self::Q); $S = self::sources(); $H = []; foreach (self::heads() as $h) $H[$h['id']] = $h;
        $out = []; $ch = false;
        // الأقسام بالتبادل: غسيل ← صيانة ← تركيب ← تبريد ← نصايح … عشان كل قسم يتملي بسرعة
        $lng = false; $seen = []; $rk = []; foreach ($q as $id => $x) { $tf = explode('/', $x['k'], 2)[0]; $seen[$tf] = ($seen[$tf] ?? 0) + 1; $rk[$id] = $seen[$tf]; }
        uksort($q, function ($a, $b) use ($rk, $q) { return [empty($q[$a]['story']), strpos((string) ($q[$a]['sk'] ?? ''), 'offer-') !== 0, !MWC_Story::hot($q[$a]['sk'] ?? ''), empty($q[$a]['long']), empty($q[$a]['simple']), $rk[$a]] <=> [empty($q[$b]['story']), strpos((string) ($q[$b]['sk'] ?? ''), 'offer-') !== 0, !MWC_Story::hot($q[$b]['sk'] ?? ''), empty($q[$b]['long']), empty($q[$b]['simple']), $rk[$b]]; });   // الريلز الطويلة (واحد في المرة) والشكل البسيط الأول
        foreach ($q as $id => &$x) {
            $il = strpos($x['k'], 'illus/') === 0;
            if ((!$il && !isset($S[$x['k']])) || $x['at'] < time() - 10 * 86400 || ($x['st'] === 'run' && $x['tries'] >= 6 && $x['t'] < time() - 1800)) { unset($q[$id]); $ch = true; continue; }
            if (count($out) >= 2 || ((!empty($x['long']) || !empty($x['story'])) && $lng) || !($x['st'] === 'wait' || ($x['st'] === 'run' && $x['t'] < time() - 1800))) continue;
            if (!empty($x['comp'])) {   // MWC_Comp: تجميعة حلقات جاهزة (بالليل بس)
                if (strpos((string) $req->get_param('cap'), 'x4') === false || (int) MWC_Store::riyadh('G') > 7) continue;
                $out[] = ['id' => $id, 'topic' => self::topic($x['top'] ?? 'brand'), 'img' => 1, 'vid' => 1, 'comp' => $x['comp'], 'ti' => $x['ti'], 'audio' => '']; $lng = true; $x['st'] = 'run'; $x['t'] = time(); $x['tries']++; $ch = true; continue;
            }
            if (!empty($x['story'][0]['vg']) && strpos((string) $req->get_param('cap'), preg_match('/[KBSMWG]/', implode('', array_column($x['story'], 'vg'))) ? 'cat' : 'veg') === false) continue;   // حارة الخضار: لحد ما سيرفر الرسم ياخد التحديث
            if (!empty($x['story']) && in_array('poem', array_column($x['story'], 's'), true) && strpos((string) $req->get_param('cap'), 'x5') === false) continue;   // ديوان أكسجين وحكايات إيسو بالشعر
            if (!empty($x['story']) && array_intersect(['srch', 'bill'], array_column($x['story'], 's')) && strpos((string) $req->get_param('cap'), 'x3') === false) continue;   // بحث الناس وفاتورة الإهمال
            if (!empty($x['story']) && array_intersect(['ntf', 'rate'], array_column($x['story'], 's')) && strpos((string) $req->get_param('cap'), 'x2') === false) continue;   // إشعارات المكيف والمكيف يقيّمك
            if (!empty($x['story']) && array_intersect(['ring', 'grp', 'stop'], array_column($x['story'], 's')) && strpos((string) $req->get_param('cap'), 'x1') === false) continue;   // النوعيات الجديدة
            if (!empty($x['story']) && in_array('offer', array_column($x['story'], 's'), true) && strpos((string) $req->get_param('cap'), 'offer') === false) continue;   // مشهد العرض والعدّاد
            if (!empty($x['story'])) {   // MWC_Story: ريل بصوت + صورة المشكلة والحل
                $out[] = ['id' => $id, 'topic' => self::topic($x['top'] ?? 'brand'), 'img' => 1, 'vid' => 1, 'story' => $x['story'], 'voice' => $x['voice'] ?? '', 'vl' => $x['vl'] ?? null, 'vo' => (int) ($x['vo'] ?? 0), 'audio' => '']; $lng = true; $x['st'] = 'run'; $x['t'] = time(); $x['tries']++; $ch = true; continue;
            }
            if (!empty($x['long']) || !empty($x['simple'])) {   // MWC_Long
                $o = ['id' => $id, 'topic' => self::topic($x['top'] ?? 'brand'), 'img' => empty($x['long']) ? 1 : 0, 'vid' => empty($x['long']) ? 0 : 1, 'audio' => !empty($x['long']) && class_exists('MWC_Audio') ? MWC_Audio::pick($id) : ''];
                if (!empty($x['long'])) { $o['long'] = $x['long']; $lng = true; } else $o['simple'] = $x['simple'];
                $out[] = $o; $x['st'] = 'run'; $x['t'] = time(); $x['tries']++; $ch = true; continue;
            }
            [$f, $sn] = explode('/', $x['k'], 2); if ($il) $f = $x['top'] ?? (self::SCENES[$sn] ?? 'brand'); $h = $H[$x['v']['h'] ?? ''] ?? null;
            if (!$h) { $x['v'] = self::variant($f); $h = $H[$x['v']['h']] ?? ['pill' => 'أكسجين للصيانة', 'l1' => 'مكيفات بيتك', 'l2' => 'علينا', 'sub' => 'غسيل • صيانة • تركيب • غرف تبريد']; }
            $out[] = ['id' => $id, 'url' => $il ? '' : $S[$x['k']], 'illus' => $il ? $sn : '', 'seed' => (int) ($x['seed'] ?? 0), 'img' => (int) $c['img'], 'vid' => (int) ($c['vid'] && $x['vid']), 'layout' => $x['v']['lay'], 'pal' => $x['v']['pal'],
                      'pill' => $h['pill'], 'l1' => $h['l1'], 'l2' => $h['l2'], 'sub' => $h['sub'], 'k' => crc32($x['k'] . $id) % 4, 'topic' => self::topic($f), 'audio' => class_exists('MWC_Audio') ? MWC_Audio::pick($id) : ''];
            $x['st'] = 'run'; $x['t'] = time(); $x['tries']++; $ch = true;
        }
        unset($x);
        if ($ch) update_option(self::Q, $q, false);
        return ['jobs' => $out];
    }
    /** جزء من ملف: يتأكد إن الأجزاء جاية بالترتيب، وفي الآخر إن الحجم والبصمة زي اللي على السيرفر. ناقص/تالف = 409 والسيرفر يعيد من الأول */
    static function torn($part, $bin, $i, $n, $p) {
        clearstatcache(true, $part); $sz = (int) ($p['size'] ?? 0); $bad = false;
        if ($sz && $i > 0 && (!is_file($part) || (int) filesize($part) !== $i * 4194304)) $bad = true;
        if (!$bad) { $w = file_put_contents($part, $bin, FILE_APPEND | LOCK_EX); if ($w !== strlen($bin)) $bad = true; clearstatcache(true, $part); }
        if (!$bad && $sz && $i === $n - 1 && ((int) filesize($part) !== $sz || (!empty($p['sum']) && !hash_equals((string) $p['sum'], (string) sha1_file($part))))) $bad = true;
        if (!$bad) return null;
        @unlink($part); return new WP_Error('torn', 'الملف وصل ناقص، ابعته تاني', ['status' => 409]);
    }
    /** السيرفر بيبعت {id, kind: img|vid, i, n, data} على أجزاء 4 ميجا، أو {id, error} */
    static function done(WP_REST_Request $req) {
        if (!MWC_Social::key_ok($req)) return new WP_Error('forbidden', 'مفتاح غلط', ['status' => 403]);
        $p = $req->get_json_params() ?: []; $id = preg_replace('~[^a-f0-9]~', '', (string) ($p['id'] ?? ''));
        $q = self::o(self::Q); if (!$id || empty($q[$id])) return new WP_Error('bad', 'job غير معروف', ['status' => 404]);
        $x = $q[$id]; [$f, $n] = explode('/', $x['k'], 2); $il = $f === 'illus'; if ($il) $f = $x['top'] ?? (self::SCENES[$n] ?? 'brand');
        if (!empty($p['error'])) { $q[$id]['st'] = 'wait'; $q[$id]['msg'] = mb_substr(sanitize_text_field((string) $p['error']), 0, 200); if ($q[$id]['tries'] >= 6) unset($q[$id]); update_option(self::Q, $q, false); return ['ok' => 1]; }
        $kind = ($p['kind'] ?? '') === 'vid' ? 'vid' : 'img'; $i = (int) ($p['i'] ?? 0); $cnt = max(1, (int) ($p['n'] ?? 1));
        $bin = base64_decode((string) ($p['data'] ?? ''), true); if ($bin === false || $bin === '') return new WP_Error('bad', 'الجزء فاضي', ['status' => 400]);
        $tmp = MWC_Status::base()['dir'] . '/.tmp'; wp_mkdir_p($tmp);
        if (!file_exists($tmp . '/.htaccess')) { @file_put_contents($tmp . '/index.php', '<?php // silence'); @file_put_contents($tmp . '/.htaccess', "Require all denied\nDeny from all\n"); }
        $part = $tmp . '/dz-' . $id . '-' . $kind . '.part'; if ($i === 0) @unlink($part);
        if ($bad = self::torn($part, $bin, $i, $cnt, $p)) return $bad;
        if ($i < $cnt - 1) return ['ok' => 1];
        $stem = mb_substr(preg_replace('~^\d{8}-\d{6}-[a-f0-9]{6}-~', '', pathinfo($n, PATHINFO_FILENAME)), 0, 24) . '-' . $x['v']['lay'];
        $hk = class_exists('MWC_Titles') ? MWC_Titles::slug(MWC_Titles::hook(['story' => !empty($x['story']) ? ($x['sk'] ?? '') : '', 'v' => $x['v'], 'caption' => $x['cap'] ?? ''])) : '';
        $stem = str_replace(' ', '-', self::kw(self::topic($f), $id, !empty($x['story']) ? ($x['sk'] ?? '') : '')) . ($hk !== '' ? '-' . $hk : '') . '-' . substr($id, 0, 4);   // اسم الملف كلمة بحث: صور جوجل بتقراه
        $meta = ['src' => 'design', 'of' => $x['k'], 'topic' => $f, 'v' => $x['v'], 'to' => ['all'], 'state' => 'ready'];
        if (!empty($x['cap'])) $meta['caption'] = $x['cap']; if (!empty($x['long'])) $meta += ['first' => 1, 'long' => 1]; if (!empty($x['story'])) $meta += ['first' => 1, 'story' => (string) ($x['sk'] ?? '1')];
        if (!empty($x['comp']) && class_exists('MWC_Comp')) $meta['to'] = MWC_Comp::to();
        $sz = $x['season'] ?? ''; if (!$sz) foreach (self::heads() as $hh) if ($hh['id'] === ($x['v']['h'] ?? '')) $sz = $hh['season'] ?? '';
        if ($sz) $meta['season'] = $sz;   // تصميم مناسبة: بينزل في ميعادها بس
        $St = self::o(self::STATS);
        if (!empty($x['es'])) {   // قصيدة إيسو: مكتبتها لوحدها
            $r = class_exists('MWC_EsooPoem') ? MWC_EsooPoem::store($x, $kind, $part) : false; if (!$r) { @unlink($part); return new WP_Error('bad', 'حفظ قصيدة إيسو فشل', ['status' => 400]); } $q[$id][$kind === 'img' ? 'img' : 'vid_done'] = $r;
        } elseif ($kind === 'img') {
            $r = MWC_Status::store(self::FD, (string) file_get_contents($part), $stem . '.jpg', $meta + ['cat' => $il ? 'ads' : (MWC_Status::meta_of($f, $n)['cat'] ?? 'ads')] + ($il ? ['illus' => $n] : []));
            @unlink($part); $q[$id]['img'] = is_wp_error($r) ? $r->get_error_message() : $r['name'];
            if (!is_wp_error($r)) $St[self::FD . '/' . $r['name']] = ['v' => $x['v'], 'at' => time(), 'pubs' => [], 'score' => 0];
        } else {
            $fh = fopen($part, 'rb'); $head = (string) fread($fh, 16); fclose($fh);
            if (substr($head, 4, 4) !== 'ftyp') { @unlink($part); return new WP_Error('bad', 'فيديو غير صالح', ['status' => 400]); }
            $sha = sha1_file($part); $dir = MWC_Status::base()['dir'] . '/' . MWC_Status::VF; wp_mkdir_p($dir);
            $vn = gmdate('Ymd-His') . '-' . substr($sha, 0, 6) . '-' . sanitize_file_name($stem) . '.mp4';
            if (!@rename($part, $dir . '/' . $vn)) { @copy($part, $dir . '/' . $vn); @unlink($part); }
            MWC_Status::meta_put(MWC_Status::VF, $vn, $meta + ['sha' => $sha, 'added' => time(), 'size' => (int) filesize($dir . '/' . $vn), 'aud' => 'own']);   // الريل نازل بنشيد + مؤثرات من السيرفر
            $q[$id]['vid_done'] = $vn; $St[MWC_Status::VF . '/' . $vn] = ['v' => $x['v'], 'at' => time(), 'pubs' => [], 'score' => 0];
        }
        update_option(self::STATS, $St, false);
        $c = self::cfg();
        if ((!$c['img'] || !empty($x['long']) || isset($q[$id]['img'])) && (!(($c['vid'] || !empty($x['story'])) && $x['vid']) || isset($q[$id]['vid_done']))) {
            unset($q[$id]); if (!$il) { $src = self::o(self::SRC); $src[$x['k']] = ($src[$x['k']] ?? 0) + 1; update_option(self::SRC, $src, false); }
        }
        update_option(self::Q, $q, false);
        return ['ok' => 1];
    }

    /* ---------- النشر والتفاعل ---------- */
    static function is_design($f, $n) { return $f === self::FD || ($f === MWC_Status::VF && (MWC_Status::meta_of($f, $n)['src'] ?? '') === 'design'); }
    /** بيتنده من طابور المنصات بعد أي نشر ناجح */
    static function published($ch, $it, $id) {
        if (!self::is_design($it['f'], $it['n']) || !in_array($ch['p'], ['facebook', 'instagram'], true)) return;
        $id = (string) $id; if (!preg_match('~^[\d_]+$~', $id)) return;
        $St = self::o(self::STATS); $k = $it['f'] . '/' . $it['n']; if (!isset($St[$k])) $St[$k] = ['v' => MWC_Status::meta_of($it['f'], $it['n'])['v'] ?? [], 'at' => time(), 'pubs' => [], 'score' => 0];
        $St[$k]['pubs'][] = ['p' => $ch['p'], 'ch' => $ch['id'], 'id' => $id, 'at' => time(), 's' => 0];
        update_option(self::STATS, $St, false);
    }
    static function metric($ch, $p) {
        $t = $ch['auth']['token'] ?? ''; if (!$t) return null; $g = MWC_Social::gc($ch, rawurlencode($p['id'])) . '?';
        try {
            if ($p['p'] === 'facebook') { $r = MWC_Social::http('GET', $g . http_build_query(['fields' => 'reactions.summary(total_count).limit(0),comments.summary(total_count).limit(0),shares', 'access_token' => $t]));
                return (int) ($r['reactions']['summary']['total_count'] ?? 0) + 2 * (int) ($r['comments']['summary']['total_count'] ?? 0) + 3 * (int) ($r['shares']['count'] ?? 0); }
            $r = MWC_Social::http('GET', $g . http_build_query(['fields' => 'like_count,comments_count', 'access_token' => $t]));
            return (int) ($r['like_count'] ?? 0) + 2 * (int) ($r['comments_count'] ?? 0);
        } catch (Exception $e) { return null; }
    }
    /** مرة في اليوم: قياس → ترتيب → تقاعد العناوين الضعيفة وتوليد جديد → أرشفة الضعيف → دفعة جديدة */
    static function evolve($force = false) {
        $c = self::cfg(); if (empty($c['on'])) return;
        $day = gmdate('Y-m-d', time() + 3 * 3600); if (!$force && get_option('mwc_design_day') === $day) return; update_option('mwc_design_day', $day, false);
        $chs = []; foreach (MWC_Social::chans() as $ch) $chs[$ch['id']] = $ch;
        $St = self::o(self::STATS); $m = 0;
        foreach ($St as $k => &$s) {
            $tot = 0;
            foreach ($s['pubs'] as &$p) { if ($p['at'] < time() - 14 * 86400 || $m >= 80) { $tot += $p['s']; continue; } $ch = $chs[$p['ch']] ?? null; if ($ch && ($v = self::metric($ch, $p)) !== null) { $p['s'] = $v; $m++; } $tot += $p['s']; }
            unset($p); $s['score'] = $s['pubs'] ? $tot / count($s['pubs']) : 0;
        }
        unset($s); update_option(self::STATS, $St, false);
        $rep = 'قياس ' . $m . ' نشرة';
        if (!empty($c['evolve'])) {
            $A = self::arms(); $mean = 0; $cn = 0;
            foreach ($A['h'] as $a) { $mean += $a['s']; $cn += $a['n']; } $mean = $cn ? $mean / $cn : 0;
            $H = self::heads(); $ret = 0; $new = 0;
            if ($mean > 0) foreach ($H as &$h) { $a = $A['h'][$h['id']] ?? null; if (!$h['off'] && $a && $a['n'] >= 3 && $a['s'] / $a['n'] < 0.5 * $mean) { $h['off'] = time(); $ret++; } }
            unset($h);
            foreach (array_keys(self::BANK) as $f) { $live = count(array_filter($H, function ($h) use ($f) { return $h['f'] === $f && empty($h['off']) && empty($h['season']); })); for ($i = $live; $i < 6; $i++) if (self::spawn($f, $H)) $new++; }
            if (mt_rand(0, 1)) foreach (array_keys(self::BANK) as $f) if (self::spawn($f, $H)) $new++;   // تجربة عنوان جديد كمان
            update_option(self::HEADS_O, $H, false);
            // أرشفة التصميمات الضعيفة (مش مسح): اتنشرت مرتين على الأقل من أسبوع وتفاعلها في آخر 20%
            $arch = 0; $sc = []; foreach ($St as $k => $s) if (count($s['pubs']) >= 2 && $s['at'] < time() - 7 * 86400) $sc[$k] = $s['score'];
            if (count($sc) >= 10 && max($sc) > 0) { asort($sc); foreach (array_slice(array_keys($sc), 0, (int) floor(count($sc) * 0.2)) as $k) { [$f, $n] = explode('/', $k, 2); if ((MWC_Status::meta_of($f, $n)['state'] ?? '') !== 'archived') { MWC_Status::meta_put($f, $n, ['state' => 'archived', 'why' => 'design-weak']); $arch++; } } }
            $rep .= ' • عناوين اتقاعدت ' . $ret . ' • عناوين جديدة ' . $new . ' • اتأرشف ' . $arch;
        }
        $w = self::wave(max(0, min(30, (int) $c['daily']))); $wi = self::enqueue_illus(max(0, min(40, (int) $c['illus']))); $rep .= ' • دفعة جديدة ' . $w . ' • رسومات جديدة ' . $wi;
        self::logx($rep);
    }
    /** مرة واحدة: التصميمات اللي اتعملت قبل الفولدر الخاص تتنقل له + حساب المصادر القديمة */
    static function migrate() {
        if (get_option('mwc_design_mig')) return; update_option('mwc_design_mig', 1, false);
        $src = self::o(self::SRC); foreach (self::o('mwc_design_done') as $k => $x) if (($x['st'] ?? '') === 'ok') $src[$k] = max(1, $src[$k] ?? 0); update_option(self::SRC, $src, false);
        $b = MWC_Status::base(); wp_mkdir_p($b['dir'] . '/' . self::FD); $St = self::o(self::STATS);
        foreach (array_keys(MWC_Status::all_folders()) as $f) {
            if (in_array($f, [self::FD, MWC_Status::VF], true)) continue;
            foreach (MWC_Status::files($f) as $x) { $m = MWC_Status::meta_of($f, $x['name']); if (($m['src'] ?? '') !== 'design') continue;
                if (!@rename($b['dir'] . '/' . $f . '/' . $x['name'], $b['dir'] . '/' . self::FD . '/' . $x['name'])) continue;
                $all = MWC_Status::metas(); unset($all[$f . '/' . $x['name']]); update_option(MWC_Status::META, $all, false);
                $v = ['lay' => 'card', 'pal' => 'teal', 'h' => '']; MWC_Status::meta_put(self::FD, $x['name'], array_merge($m, ['topic' => $f, 'v' => $v]));
                $St[self::FD . '/' . $x['name']] = ['v' => $v, 'at' => time(), 'pubs' => [], 'score' => 0]; }
        }
        update_option(self::STATS, $St, false);
    }
    static function tick() { self::migrate(); self::heads(); if (empty(self::cfg()['on'])) return; if (!get_transient('mwc_dz_fill')) { set_transient('mwc_dz_fill', 1, 600); self::fill_base(); } $h = (int) gmdate('G', time() + 3 * 3600); if ($h >= 3) self::evolve(); }

    /** أول سطر في بوست التصميم = عنوانه */
    /** كلمات البحث لكل قسم (اسم الملف + عنوان ونص الصورة في جوجل) — المدينتين مع بعض دايمًا (علي 2026-12-29) */
    const KW = ['ac-wash' => ['غسيل مكيفات', 'تنظيف مكيفات', 'غسيل وتنظيف مكيفات'], 'ac-maint' => ['صيانة مكيفات', 'إصلاح مكيفات', 'فني مكيفات'], 'ac-install' => ['تركيب مكيفات', 'فك وتركيب مكيفات'],
        'cold-maint' => ['صيانة غرف تبريد', 'صيانة غرف تبريد وتجميد', 'غرف تبريد وتجميد'], 'tips-general' => ['نصائح المكيفات', 'توفير كهرباء المكيف'], 'tips-guide' => ['متى أغسل المكيف', 'جدول صيانة المكيفات'], 'brand' => ['شركة صيانة مكيفات', 'عروض صيانة مكيفات']];
    /** كلمة البحث اللي مطابقة لجوه الفيديو: كل حكاية ليها كلمتها في البنك (tools/story/kw.py). علي 2026-12-26 «خلي الحاجة متناسقة» */
    static function kwm($sk) { $sk = (string) $sk; if ($sk === '') return ''; if (strpos($sk, 'offer-') === 0) return 'غسيل مكيفات سبليت'; if (strpos($sk, 'comp-') === 0) return 'صيانة مكيفات'; return (string) (MWC_Story::bank()[$sk]['kw'] ?? ''); }
    static function kw($topic, $seed, $sk = '') { $old = preg_match('~^(\d{8}-\d{4})~', (string) $seed, $z) && $z[1] < '20261229-1549'; /* الملفات القديمة عنوانها في المعرض وجوجل زي ما هو */ $L = self::KW[$topic] ?? self::KW['brand']; $h = crc32((string) $seed); return ((class_exists('MWC_Story') ? self::kwm($sk) : '') ?: $L[$h % count($L)]) . ' ' . ($old ? (intdiv($h, 7) % 2 ? 'جدة' : 'مكة') : 'مكة وجدة'); }
    static function gtitle($m, $name) { if (class_exists('MWC_Titles') && ($h = MWC_Titles::hook($m)) !== '') return MWC_Titles::join($h, self::kw(self::topic((string) ($m['topic'] ?? 'brand')), $name, $m['story'] ?? ''), 95); $t = trim(strtok(self::lead($m), "\n") ?: ''); return self::kw(self::topic((string) ($m['topic'] ?? 'brand')), $name, $m['story'] ?? '') . ($t !== '' ? ' — ' . $t : ''); }
    static function lead($m) {
        $id = (string) ($m['v']['h'] ?? ''); foreach (self::heads() as $h) if ($h['id'] === $id) return $h['l1'] . ' ' . $h['l2'] . "\n" . $h['sub'] . ' — أكسجين للصيانة في مكة وجدة';
        return '';
    }
    /* ---------- الأقسام (التخصصات) جوه المكتبة ---------- */
    const SECTIONS = ['ac-wash' => '🧼 غسيل', 'ac-maint' => '🔧 صيانة وإصلاح', 'ac-install' => '🛠️ تركيب', 'cold-maint' => '❄️ غرف تبريد', 'tips-general' => '💡 نصايح', 'tips-guide' => '⚠️ تنبيهات وجداول', 'brand' => '🏷️ أكسجين وعروض'];
    static function topic_of($n) { return self::topic((string) (MWC_Status::meta_of(self::FD, $n)['topic'] ?? 'brand')); }
    /** من الصور الفاضية في الدور: نختار من القسم اللي اتنشر منه أقل */
    static function balance($free, $used) {
        $cnt = array_fill_keys(array_keys(self::SECTIONS), 0); foreach (array_slice($used, -14) as $u) $cnt[self::topic_of($u)] = ($cnt[self::topic_of($u)] ?? 0) + 1;
        $cnt['cold-maint'] = $cnt['cold-maint'] * 2 + 1;   // غرف التبريد للمحلات مش للبيوت: نص التكرار
        $by = []; foreach ($free as $n) $by[self::topic_of($n)][] = $n; if (!$by) return $free;
        uksort($by, function ($a, $b) use ($cnt) { return ($cnt[$a] ?? 0) <=> ($cnt[$b] ?? 0); });
        return reset($by);
    }
    static function sections() {
        $o = []; foreach (self::SECTIONS as $k => $l) $o[$k] = ['name' => $l, 'img' => 0, 'vid' => 0];
        foreach (MWC_Social::lib(self::FD) as $x) $o[self::topic_of($x['name'])]['img']++;
        foreach (MWC_Status::files(MWC_Status::VF) as $x) { $m = MWC_Status::meta_of(MWC_Status::VF, $x['name']); if (($m['src'] ?? '') === 'design' && ($m['state'] ?? 'ready') !== 'archived') $o[self::topic((string) ($m['topic'] ?? 'brand'))]['vid']++; }
        return $o;
    }
    /** 🚀 أول نشر: من كل قسم تصميم على كل المنصات + ريل، وحالات واتساب (3 لكل رقم من أقسام مختلفة) */
    static function launch() {
        $pubs = []; foreach (self::o(self::STATS) as $k => $s) $pubs[$k] = count($s['pubs']);
        $by = []; foreach (MWC_Social::lib(self::FD) as $x) $by[self::topic_of($x['name'])][] = $x['name'];
        $soc = 0; $picked = []; $rep = [];
        foreach (self::SECTIONS as $t => $label) {
            if (empty($by[$t])) continue; $L = $by[$t]; usort($L, function ($a, $b) use ($pubs) { return ($pubs[self::FD . '/' . $a] ?? 0) <=> ($pubs[self::FD . '/' . $b] ?? 0); });
            $n = $L[0]; $picked[$t] = $n; $k = MWC_Recycle::queue_file(self::FD, $n); $soc += $k; $rep[] = $label;
        }
        $vids = 0; $vn = [];
        foreach (MWC_Status::files(MWC_Status::VF) as $x) { $m = MWC_Status::meta_of(MWC_Status::VF, $x['name']); if (($m['src'] ?? '') === 'design' && empty($vn[$m['topic'] ?? 'brand'])) $vn[$m['topic'] ?? 'brand'] = $x['name']; }
        foreach (array_slice($vn, 0, 3) as $n) $vids += MWC_Social::queue_video($n);
        // واتساب: 3 تصميمات لكل رقم من أقسام مختلفة
        $wa = 0; $accs = MWC_Status::pub_accounts([]); $P = array_values($picked); $q = get_option(MWC_Status::PQ, []); $q = is_array($q) ? $q : [];
        foreach ($accs as $i => $a) for ($j = 0; $j < min(3, count($P)); $j++) {
            $n = $P[($i + $j) % count($P)]; $t = self::topic_of($n);
            $q[] = ['acc' => (int) $a['id'], 'f' => self::FD, 'n' => $n, 'url' => MWC_Status::base()['url'] . '/' . self::FD . '/' . rawurlencode($n), 'cap' => MWC_Social::caption(self::FD, $n, 'whatsapp'), 'by' => 'تصميمات أكسجين', 'at' => time()]; $wa++;
        }
        update_option(MWC_Status::PQ, $q, false);
        $t = 'أول نشر لتصميمات أكسجين: ' . count($picked) . ' قسم (' . implode('، ', $rep) . ') • ' . $soc . ' نشرة على المنصات • ' . $vids . ' نشرة ريلز • ' . $wa . ' حالة واتساب على ' . count($accs) . ' رقم';
        self::logx($t); return $t;
    }

    /* ---------- الواجهة ---------- */
    static function state() {
        $A = self::arms(); $rank = function ($k, $names) use ($A) { $o = []; foreach ($A[$k] as $id => $a) $o[] = ['id' => $id, 'name' => $names[$id] ?? $id, 'n' => $a['n'], 'avg' => round($a['s'] / max(1, $a['n']), 1)]; usort($o, function ($a, $b) { return $b['avg'] <=> $a['avg']; }); return $o; };
        $hn = []; $live = 0; foreach (self::heads() as $h) { $hn[$h['id']] = $h['l1'] . ' ' . $h['l2']; if (empty($h['off'])) $live++; }
        $q = self::o(self::Q); $St = self::o(self::STATS);
        return ['cfg' => self::cfg(), 'sources' => count(self::sources()), 'designed' => count(self::o(self::SRC)), 'queue' => count($q), 'imgs' => count(MWC_Status::files(self::FD)),
                'vids' => count(array_filter(array_keys($St), function ($k) { return strpos($k, MWC_Status::VF . '/') === 0; })), 'pubs' => array_sum(array_map(function ($s) { return count($s['pubs']); }, $St)),
                'heads' => $live, 'lay' => $rank('lay', self::LAYOUTS + ['illus' => 'رسومات']), 'rasm' => count(array_filter(MWC_Status::files(self::FD), function ($x) { return !empty(MWC_Status::meta_of(self::FD, $x['name'])['illus']); })), 'pal' => $rank('pal', self::PALS), 'top' => array_slice($rank('h', $hn), 0, 5), 'sections' => self::sections(), 'seasons' => MWC_Season::plan(), 'log' => array_slice(self::o(self::LOG), 0, 8)];
    }
    static function cfg_save(WP_REST_Request $req) {
        if (!MWC_Users::can('settings')) return new WP_Error('mwc_perm', 'للمالك بس', ['status' => 403]);
        $p = $req->get_json_params() ?: []; $c = self::cfg();
        foreach (['on', 'img', 'vid', 'evolve'] as $k) if (isset($p[$k])) $c[$k] = (int) !empty($p[$k]);
        if (isset($p['daily'])) $c['daily'] = max(0, min(30, (int) $p['daily']));
        if (isset($p['illus'])) $c['illus'] = max(0, min(40, (int) $p['illus']));
        if (!empty($p['illus_now'])) self::logx('🎨 رسومات جديدة يدوي ' . self::enqueue_illus(max(1, min(60, (int) $p['illus_now']))));
        if (!empty($p['season']) && is_array($p['season'])) MWC_Season::save($p['season']);
        update_option(self::CFG, $c, false);
        if (!empty($p['wave'])) self::logx('دفعة يدوية ' . self::wave(max(1, (int) $c['daily'])));
        if (!empty($p['launch'])) return array_merge(self::state(), ['text' => self::launch()]);
        return self::state();
    }
}
add_action('rest_api_init', ['MWC_Design', 'routes']);
add_action('mwc_tick', ['MWC_Design', 'tick'], 7);

/** 📞 oxygen11.com/call و /wa (علي 2026-12-21: «تنشيط لما ينضغط عليها يحول للاتصال»): لينك بيتحط في البوستات — بيفتح الاتصال على طول */
add_action('init', function () {
    $p = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if (!in_array($p, ['/call', '/call2', '/wa'], true)) return;
    $n = $p === '/call2' ? '966536554731' : '966549423050';
    // قاعدة علي: لينك الواتساب يفتح التطبيق على طول، مش واتساب ويب
    $wa = 'whatsapp://send?phone=966549423050&text=' . rawurlencode('السلام عليكم، أبغى أحجز صيانة مكيف');
    nocache_headers(); header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>اتصل بأكسجين للصيانة</title>'
       . '<meta name="robots" content="noindex"><style>body{margin:0;font-family:system-ui,Tahoma;background:#06121f;color:#fff;display:flex;min-height:100vh;align-items:center;justify-content:center;text-align:center}'
       . 'a{display:block;margin:14px auto;padding:18px 22px;border-radius:40px;font-size:24px;font-weight:800;text-decoration:none;max-width:340px}.c{background:#2ec4d6;color:#06121f}.w{background:#25d366;color:#fff}.c2{background:#ff6354;color:#fff}</style></head><body><div>'
       . '<h1 style="font-size:26px">❄️ أكسجين للصيانة — مكة وجدة</h1><p style="opacity:.8">صيانة • إصلاح • غسيل • تركيب • غرف تبريد</p>'
       . '<a class="c" href="tel:+' . $n . '">📞 اتصل الآن 0' . substr($n, 3) . '</a>'
       . '<a class="c2" href="tel:+' . ($n === '966549423050' ? '966536554731' : '966549423050') . '">📞 رقم تاني 0' . substr($n === '966549423050' ? '966536554731' : '966549423050', 3) . '</a>'
       . '<a class="w" href="' . esc_attr($wa) . '">💬 واتساب</a></div>'
       . '<script>setTimeout(function(){location.href=' . wp_json_encode($p === '/wa' ? $wa : 'tel:+' . $n) . '},400)</script></body></html>';
    exit;
}, 1);
