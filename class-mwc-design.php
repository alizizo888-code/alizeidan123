<?php
/**
 * 🎨 تصميمات أكسجين (علي 2026-12-21): كل صورة في المكتبة بيتعملها على سيرفر الـVPS
 *   - بوست مصمم 1080×1350 (بيتحفظ صورة جديدة في نفس الفولدر — الأصل ما بيتلمسش)
 *   - ريل 15 ثانية 1080×1920 (بيتحفظ في فولدر الفيديوهات، والنشيد بيتركب عليه أوتوماتيك)
 * بنفس ستايل ريل ClimaOps اللي علي بعته: كحلي + تركواز + مرجاني، عنوان بلونين، كروت عروض، لوجو وأرقام.
 */
if (!defined('ABSPATH')) exit;

class MWC_Design {
    const DONE = 'mwc_design_done';
    const CFG = 'mwc_design_cfg';
    /** [pill, سطر أبيض, سطر ملون, سطر صغير] لكل فولدر */
    const HEADS = [
        'ac-wash' => [['غسيل مكيفات • مكة وجدة', 'مكيفك محتاج', 'غسيل عميق؟', 'تبريد أقوى وفاتورة أقل من أول غسلة'],
                      ['غسيل مكيفات', 'التراب بيخنق', 'مكيفك وانت مش حاسس', 'غسيل الداخلية والخارجية بالضغط'],
                      ['غسيل سبليت وشباك', 'هوا أنضف', 'وريحة أحلى', 'نغسل الفلتر والكويلات والمروحة']],
        'ac-maint' => [['صيانة مكيفات • مكة وجدة', 'مكيفك شغال', 'ومش بيبرّد؟', 'فني متخصص يكشف ويصلّح في نفس اليوم'],
                       ['صيانة وإصلاح', 'صوت عالي؟', 'مية بتنقّط؟', 'نصلّح العطل من جذوره ومعاه ضمان'],
                       ['فريون وكمبروسر', 'تبريد ضعيف', 'وفاتورة نار؟', 'نكشف التسريب ونشحن الفريون صح']],
        'ac-install' => [['تركيب مكيفات • مكة وجدة', 'تركيب صح', 'من أول مرة', 'مواسير وعزل وتشطيب نظيف'],
                         ['تركيب ونقل', 'مكيف جديد؟', 'ركّبه مع أكسجين', 'سبليت وشباك ودولابي بضمان']],
        'cold-maint' => [['غرف تبريد وتجميد', 'غرفة التبريد', 'وقفت فجأة؟', 'صيانة وتركيب غرف التبريد في مكة وجدة'],
                         ['غرف تبريد', 'بضاعتك أمانة', 'خلي حرارتها مظبوطة', 'متابعة وصيانة دورية للمحلات والمستودعات']],
        'tips-general' => [['نصيحة أكسجين', 'معلومة تفرق', 'في فاتورتك', 'اعرف إزاي تحافظ على مكيفك'],
                           ['هل تعلم؟', 'مكيف نضيف', 'يوفّر كهربا', 'الغسيل الدوري بيرجّع كفاءة التبريد']],
        'tips-guide' => [['انتبه!', 'علامات', 'مكيفك بيستنجد', 'لو شفت واحدة منهم كلّمنا'],
                         ['تذكير أكسجين', 'قبل الصيف', 'جهّز مكيفك', 'غسيل وصيانة قبل ما الحر يشتد']],
        'brand' => [['أكسجين للصيانة', 'معلم مكيفات', 'في مكة وجدة', 'غسيل • صيانة • تركيب • غرف تبريد'],
                    ['عروض أكسجين', 'الحق العرض', 'قبل ما يخلص', 'فحص مجاني لحد وحدتين في الزيارة'],
                    ['شركة صيانة مكيفات', 'فني محترف', 'عند بابك', 'خدمة في نفس اليوم مع ضمان']],
    ];
    static function routes() {
        $r = function ($path, $m, $cb, $perm) { register_rest_route(MWC_NS, $path, ['methods' => $m, 'callback' => $cb, 'permission_callback' => $perm]); };
        $r('/status-media/design/jobs', 'GET', [__CLASS__, 'jobs'], '__return_true');
        $r('/status-media/design/done', 'POST', [__CLASS__, 'done'], '__return_true');
        $r('/status-media/design', 'GET', [__CLASS__, 'state'], ['MWC_Rest', 'auth']);
        $r('/status-media/design', 'POST', [__CLASS__, 'cfg_save'], ['MWC_Rest', 'auth']);
    }
    static function cfg() { $c = get_option(self::CFG, []); return array_merge(['on' => 1, 'img' => 1, 'vid' => 1], is_array($c) ? $c : []); }
    static function all() { $d = get_option(self::DONE, []); return is_array($d) ? $d : []; }
    static function put($d) { update_option(self::DONE, $d, false); }
    static function id($k) { return substr(sha1('dz/' . $k), 0, 16); }
    /** كل صور المكتبة اللي تتصمم: الجاهزة في فولدرات الصور (مش «غير مصنّفة»، ومش تصميم أصلاً) */
    static function todo() {
        $out = [];
        foreach (array_keys(MWC_Status::all_folders()) as $f) {
            if (in_array($f, ['inbox', MWC_Status::VF], true) || !class_exists('MWC_Social')) continue;
            foreach (MWC_Social::lib($f) as $x) { $m = MWC_Status::meta_of($f, $x['name']); if (($m['src'] ?? '') === 'design') continue; $out[$f . '/' . $x['name']] = $x['url']; }
        }
        return $out;
    }
    static function text($f, $n) {
        $H = self::HEADS[$f] ?? self::HEADS['brand']; $s = crc32($n); $h = $H[$s % count($H)];
        return ['pill' => $h[0], 'l1' => $h[1], 'l2' => $h[2], 'sub' => $h[3], 'k' => $s % 4];
    }
    static function state() {
        $todo = self::todo(); $d = self::all(); $ok = 0; $run = 0; $fail = 0;
        foreach ($todo as $k => $u) { $x = $d[$k] ?? null; if (!$x) continue; if (($x['st'] ?? '') === 'ok') $ok++; elseif (($x['st'] ?? '') === 'fail') $fail++; else $run++; }
        return ['cfg' => self::cfg(), 'total' => count($todo), 'done' => $ok, 'run' => $run, 'fail' => $fail];
    }
    static function cfg_save(WP_REST_Request $req) {
        if (!MWC_Users::can('settings')) return new WP_Error('mwc_perm', 'للمالك بس', ['status' => 403]);
        $p = $req->get_json_params() ?: []; $c = self::cfg();
        foreach (['on', 'img', 'vid'] as $k) if (isset($p[$k])) $c[$k] = (int) !empty($p[$k]);
        update_option(self::CFG, $c, false);
        if (!empty($p['retry'])) { $d = self::all(); foreach ($d as $k => $x) if (($x['st'] ?? '') === 'fail') unset($d[$k]); self::put($d); }
        return self::state();
    }
    static function jobs(WP_REST_Request $req) {
        if (!MWC_Social::key_ok($req)) return new WP_Error('forbidden', 'مفتاح غلط', ['status' => 403]);
        MWC_Social::nocache();
        $c = self::cfg(); if (empty($c['on'])) return ['jobs' => []];
        $d = self::all(); $out = [];
        foreach (self::todo() as $k => $url) {
            $x = $d[$k] ?? null;
            if ($x && (in_array($x['st'], ['ok', 'fail'], true) || ($x['st'] === 'run' && $x['t'] > time() - 1800))) continue;
            [$f, $n] = explode('/', $k, 2);
            $out[] = array_merge(['id' => self::id($k), 'url' => $url, 'img' => (int) $c['img'], 'vid' => (int) $c['vid']], self::text($f, $n));
            $d[$k] = ['st' => 'run', 't' => time(), 'tries' => (int) ($x['tries'] ?? 0) + 1];
            if ($d[$k]['tries'] > 3) { $d[$k]['st'] = 'fail'; array_pop($out); }
            if (count($out) >= 2) break;
        }
        self::put($d);
        return ['jobs' => $out];
    }
    static function key_of($id) { foreach (array_keys(self::todo()) as $k) if (self::id($k) === $id) return $k; return ''; }
    /** السيرفر بيبعت {id, kind: img|vid, i, n, data} على أجزاء 4 ميجا، أو {id, error} */
    static function done(WP_REST_Request $req) {
        if (!MWC_Social::key_ok($req)) return new WP_Error('forbidden', 'مفتاح غلط', ['status' => 403]);
        $p = $req->get_json_params() ?: []; $id = preg_replace('~[^a-f0-9]~', '', (string) ($p['id'] ?? '')); $k = $id ? self::key_of($id) : '';
        if (!$k) return new WP_Error('bad', 'job غير معروف', ['status' => 404]);
        $d = self::all(); [$f, $n] = explode('/', $k, 2);
        if (!empty($p['error'])) { $d[$k] = array_merge($d[$k] ?? [], ['st' => 'fail', 'msg' => mb_substr(sanitize_text_field((string) $p['error']), 0, 200)]); self::put($d); return ['ok' => 1]; }
        $kind = ($p['kind'] ?? '') === 'vid' ? 'vid' : 'img'; $i = (int) ($p['i'] ?? 0); $cnt = max(1, (int) ($p['n'] ?? 1));
        $bin = base64_decode((string) ($p['data'] ?? ''), true); if ($bin === false || $bin === '') return new WP_Error('bad', 'الجزء فاضي', ['status' => 400]);
        $tmp = MWC_Status::base()['dir'] . '/.tmp'; wp_mkdir_p($tmp);
        if (!file_exists($tmp . '/.htaccess')) { @file_put_contents($tmp . '/index.php', '<?php // silence'); @file_put_contents($tmp . '/.htaccess', "Require all denied\nDeny from all\n"); }
        $part = $tmp . '/dz-' . $id . '-' . $kind . '.part'; if ($i === 0) @unlink($part);
        file_put_contents($part, $bin, FILE_APPEND);
        if ($i < $cnt - 1) return ['ok' => 1];
        $stem = mb_substr(preg_replace('~^\d{8}-\d{6}-[a-f0-9]{6}-~', '', pathinfo($n, PATHINFO_FILENAME)), 0, 28) . '-oxy';
        $m = MWC_Status::meta_of($f, $n);
        if ($kind === 'img') {
            $r = MWC_Status::store($f, (string) file_get_contents($part), $stem . '.jpg', ['src' => 'design', 'of' => $n, 'cat' => $m['cat'] ?? 'ads', 'state' => 'ready', 'to' => $m['to'] ?? ['all']]);
            @unlink($part); $msg = is_wp_error($r) ? $r->get_error_message() : $r['name'];
            $d[$k]['img'] = $msg;
        } else {
            $fh = fopen($part, 'rb'); $head = (string) fread($fh, 16); fclose($fh);
            if (substr($head, 4, 4) !== 'ftyp') { @unlink($part); return new WP_Error('bad', 'فيديو غير صالح', ['status' => 400]); }
            $sha = sha1_file($part); $b = MWC_Status::base(); $dir = $b['dir'] . '/' . MWC_Status::VF; wp_mkdir_p($dir);
            $vn = gmdate('Ymd-His') . '-' . substr($sha, 0, 6) . '-' . sanitize_file_name($stem) . '.mp4';
            if (!@rename($part, $dir . '/' . $vn)) { @copy($part, $dir . '/' . $vn); @unlink($part); }
            MWC_Status::meta_put(MWC_Status::VF, $vn, ['src' => 'design', 'of' => $k, 'to' => ['all'], 'topic' => $f, 'sha' => $sha, 'added' => time(), 'size' => (int) filesize($dir . '/' . $vn)]);
            $d[$k]['vid'] = $vn;
        }
        $c = self::cfg(); if ((!$c['img'] || isset($d[$k]['img'])) && (!$c['vid'] || isset($d[$k]['vid']))) $d[$k]['st'] = 'ok';
        self::put($d);
        return ['ok' => 1];
    }
}
add_action('rest_api_init', ['MWC_Design', 'routes']);
