<?php
/**
 * 🎵 مكتبة الأناشيد (علي 2026-12-21):
 * - الصوت بيتسحب لوحده من الفيديوهات اللي دخلت المكتبة من لينك (زي فيديوهات تيك توك اللي عليها أناشيد) — السيرفر بيعمله بـ ffmpeg.
 * - أي فيديو في المكتبة من غير صوت بيتركّب عليه أنشودة من المكتبة (والملف نفسه بيتبدل، فيروح كده للمنصات والواتساب).
 * - فيديوهات يوتيوب المصنوعة من الصور بيتحط عليها أنشودة بدل الصمت.
 * المالك يسمع ويمسح أي صوت مش مناسب من «🎵 مكتبة الأناشيد».
 */
if (!defined('ABSPATH')) exit;

class MWC_Audio {
    const LIB = 'mwc_audio_lib';
    const JOBS = 'mwc_av_jobs';
    const CFG = 'mwc_audio_cfg';
    const USED = 'mwc_audio_used';
    /** أناشيد مفتوحة الترخيص (Pixabay Content License) من سلسلة Background Nasheed — I_read_quran: رقم=مسار */
    const OPEN = '17=2026/04/18/audio_1c6264a05d 13=2026/04/24/audio_e892d299d2 35=2026/04/18/audio_a3b6768982 56=2026/04/18/audio_2d317f7e0d 10=2026/03/18/audio_d93afc3b11 2=2026/03/18/audio_71483f3bd4 25=2026/03/10/audio_a8c52cd2b3 36=2026/03/10/audio_dbef1ea31a 54=2026/03/10/audio_63f9f01c41 60=2026/03/10/audio_042d96ae90 40=2026/03/10/audio_3dc06400a4 43=2026/04/24/audio_1ce3c078ec 23=2026/04/18/audio_33bc5b488f 12=2026/04/18/audio_6b420358d1 6=2026/03/18/audio_a406f346c6 4=2026/03/18/audio_0f2e35f976 1=2026/03/18/audio_56eb34ec36 57=2026/03/10/audio_9ef4c3e3cb 46=2026/03/10/audio_8927ec6142 49=2026/03/10/audio_11fbbd7bf5 29=2026/03/10/audio_bbf9190f56 39=2026/03/10/audio_05d9dc87b5 5=2026/04/24/audio_c035acc4d7 48=2026/04/24/audio_58ba71e63e 59=2026/04/18/audio_6329de9278 52=2026/03/18/audio_a88fa56cad 3=2026/03/18/audio_1963f4f230 37=2026/03/10/audio_47e3414fbe 38=2026/03/10/audio_69833d7dde 33=2026/03/10/audio_6d1cff43e0 44=2026/03/10/audio_71ed40235d 27=2026/03/10/audio_5d8acace89';
    /** طلب تحميل الأناشيد المفتوحة + تبديل نشيد الفيديوهات اللي لسه بالأصوات القديمة (مرة واحدة) */
    static function seed_open() {
        $j = self::jobs_all(); $l = self::lib(); $have = array_column($l, 'open'); $ch = false;
        if (!get_option('mwc_audio_open1')) {
            foreach (explode(' ', self::OPEN) as $x) { [$no, $path] = explode('=', $x); if (in_array($no, $have, true)) continue; $j['o' . $no] = ['type' => 'open', 'n' => '', 'no' => $no, 'url' => 'https://cdn.pixabay.com/download/audio/' . $path . '.mp3', 'at' => time(), 'tries' => 0]; $ch = true; }
            update_option('mwc_audio_open1', time(), false);
        }
        if (!get_option('mwc_audio_redub1') && count(self::tracks()) >= 15) {
            foreach (MWC_Status::videos() as $v) { $m = MWC_Status::meta_of(MWC_Status::VF, $v['name']); $mine = ($m['src'] ?? '') === 'design' || ($m['aud'] ?? '') === 'dubbed';
                if (!$mine || ($m['src'] ?? '') === 'link' || (int) ($m['added'] ?? 0) > (int) get_option('mwc_audio_open1')) continue;
                $j['d' . substr(sha1($v['name']), 0, 16)] = ['type' => 'dub', 'n' => $v['name'], 'at' => time(), 'force' => 1]; $ch = true; }
            update_option('mwc_audio_redub1', time(), false);
        }
        if ($ch) update_option(self::JOBS, $j, false);
    }
    /** لسه بنحمّل الأناشيد؟ ما نعملش فيديو بصوت قديم أو صامت (حد أقصى ساعتين) */
    static function warming() { return !empty(self::cfg()['on']) && !self::tracks() && (int) get_option('mwc_audio_open1', time()) > time() - 7200; }

    static function routes() {
        $auth = ['MWC_Rest', 'auth'];
        $r = function ($path, $m, $cb, $perm) { register_rest_route(MWC_NS, $path, ['methods' => $m, 'callback' => $cb, 'permission_callback' => $perm]); };
        $r('/status-media/audio', 'GET', [__CLASS__, 'state'], $auth);
        $r('/status-media/audio', 'POST', [__CLASS__, 'save'], $auth);
        $r('/status-media/av/jobs', 'GET', [__CLASS__, 'jobs'], '__return_true');
        $r('/status-media/av/done', 'POST', [__CLASS__, 'done'], '__return_true');
    }
    static function cfg() { $c = get_option(self::CFG, []); return array_merge(['on' => 1], is_array($c) ? $c : []); }
    static function lib() { $l = get_option(self::LIB, []); return is_array($l) ? $l : []; }
    static function dir() { $d = MWC_Status::base()['dir'] . '/audio'; wp_mkdir_p($d); if (!file_exists($d . '/index.php')) @file_put_contents($d . '/index.php', '<?php // silence'); return $d; }
    static function url($n) { return MWC_Status::base()['url'] . '/audio/' . rawurlencode($n); }
    static function tracks() { $out = []; foreach (self::lib() as $n => $x) if (!empty($x['open']) && is_file(self::dir() . '/' . $n)) $out[] = $n; return $out; }   // المفتوحة بس: الأصوات المسحوبة من فيديوهاتنا المنشورة ما بتتكررش
    /** أنشودة عشوائية من الأقل استخدامًا (نفس الفيديو = نفس الأنشودة لو الطلب اتعاد) */
    static function pick($key) {
        $t = self::tracks(); if (!$t || !self::cfg()['on']) return '';
        $u = get_option(self::USED, []); $u = is_array($u) ? $u : []; $k = substr(sha1((string) $key), 0, 12);
        if (isset($u[$k]) && in_array($u[$k], $t, true)) return self::url($u[$k]);
        $n = array_fill_keys($t, 0); foreach ($u as $x) if (isset($n[$x])) $n[$x]++;
        $low = array_keys($n, min($n), true); $x = $low[random_int(0, count($low) - 1)];
        $u[$k] = $x; update_option(self::USED, array_slice($u, -600, null, true), false); return self::url($x);
    }

    static function state() {
        if ($e = MWC_Status::guard()) return $e;
        $out = []; foreach (self::lib() as $n => $x) if (is_file(self::dir() . '/' . $n)) $out[] = ['name' => $n, 'url' => self::url($n), 'from' => $x['from'] ?? '', 'open' => !empty($x['open']), 'low' => $x['low'] ?? null, 'at' => $x['at'] ?? 0, 'size' => (int) filesize(self::dir() . '/' . $n)];
        $silent = 0; $dubbed = 0; foreach (MWC_Status::files(MWC_Status::VF) as $v) { $a = MWC_Status::meta_of(MWC_Status::VF, $v['name'])['aud'] ?? ''; if ($a === 'dubbed') $dubbed++; elseif ($a === 'wait' || $a === '') $silent++; }
        return ['tracks' => $out, 'cfg' => self::cfg(), 'jobs' => count(self::jobs_all()), 'dubbed' => $dubbed, 'unchecked' => $silent];
    }
    static function save(WP_REST_Request $req) {
        if ($e = MWC_Status::guard()) return $e;
        $p = $req->get_json_params() ?: [];
        if (isset($p['on'])) update_option(self::CFG, array_merge(self::cfg(), ['on' => (int) !empty($p['on'])]), false);
        if (!empty($p['delete'])) { $n = basename((string) $p['delete']); $l = self::lib(); unset($l[$n]); update_option(self::LIB, $l, false); @unlink(self::dir() . '/' . $n); }
        if (!empty($p['scan'])) { delete_transient('mwc_av_scan'); self::scan(); }
        return self::state();
    }

    /* ---------- الشغل للسيرفر ---------- */
    static function jobs_all() { $j = get_option(self::JOBS, []); return is_array($j) ? $j : []; }
    /** كل ساعة: صوت من فيديوهات اللينكات + أنشودة للفيديوهات الصامتة */
    static function scan() {
        if (get_transient('mwc_av_scan')) return; set_transient('mwc_av_scan', 1, HOUR_IN_SECONDS);
        $j = self::jobs_all(); $vf = MWC_Status::VF; $tracks = self::tracks();
        foreach (MWC_Status::files($vf) as $v) {
            $m = MWC_Status::meta_of($vf, $v['name']); $id = substr(sha1($v['name']), 0, 16);
            if (($m['src'] ?? '') !== 'link' && empty($m['aud']) && $tracks && self::cfg()['on'] && empty($j['d' . $id])) { $j['d' . $id] = ['type' => 'dub', 'n' => $v['name'], 'at' => time()]; MWC_Status::meta_put($vf, $v['name'], ['aud' => 'wait']); }
        }
        update_option(self::JOBS, $j, false);
    }
    static function jobs(WP_REST_Request $req) {
        if (!MWC_Social::key_ok($req)) return new WP_Error('forbidden', 'مفتاح غلط', ['status' => 403]);
        MWC_Social::nocache();
        $j = self::jobs_all(); $out = []; $ch = false; $vf = MWC_Status::VF; $b = MWC_Status::base();
        foreach ($j as $id => &$x) {
            if ($x['type'] === 'open') {
                if ($x['at'] < time() - 3 * 86400 || ($x['tries'] ?? 0) >= 4) { unset($j[$id]); $ch = true; continue; }
                if (count($out) >= 6 || (($x['t'] ?? 0) > time() - 900)) continue;
                $out[] = ['id' => $id, 'type' => 'open', 'url' => $x['url']]; $x['t'] = time(); $x['tries'] = ($x['tries'] ?? 0) + 1; $ch = true; continue;
            }
            if (!is_file(!empty($x['path']) ? $x['path'] : $b['dir'] . '/' . $vf . '/' . $x['n']) || $x['at'] < time() - 3 * 86400) { unset($j[$id]); $ch = true; continue; }
            if (count($out) >= 2 || (($x['t'] ?? 0) > time() - 900)) continue;
            $o = ['id' => $id, 'type' => $x['type'], 'video' => !empty($x['url']) ? $x['url'] : $b['url'] . '/' . $vf . '/' . rawurlencode($x['n'])];
            if ($x['type'] === 'dub') { $o['audio'] = !empty($x['audio']) ? $x['audio'] : self::pick($x['n'] !== '' ? $x['n'] : $id); if (!$o['audio']) { unset($j[$id]); $ch = true; continue; } $o['force'] = (int) !empty($x['force']); }
            $out[] = $o; $x['t'] = time(); $ch = true;
        }
        unset($x);
        if ($ch) update_option(self::JOBS, $j, false);
        if (class_exists('MWC_Check')) $out = array_merge($out, MWC_Check::jobs());
        return ['jobs' => $out];
    }
    /** {id, i, n, data} على أجزاء، أو {id, skip|error} */
    static function done(WP_REST_Request $req) {
        if (!MWC_Social::key_ok($req)) return new WP_Error('forbidden', 'مفتاح غلط', ['status' => 403]);
        $p = $req->get_json_params() ?: []; $id = preg_replace('~[^a-z0-9]~', '', (string) ($p['id'] ?? ''));
        if (isset($p['probe']) && class_exists('MWC_Check')) return MWC_Check::done($id, $p);
        $j = self::jobs_all(); if (!$id || empty($j[$id])) return new WP_Error('bad', 'job غير معروف', ['status' => 404]);
        $x = $j[$id]; $vf = MWC_Status::VF; $key = $x['type'] === 'extract' ? 'aud_x' : ($x['type'] === 'safe' ? 'enc' : 'aud');
        if ($x['type'] === 'open' && (!empty($p['skip']) || !empty($p['error']))) {   // فيها آلات أو التحميل فشل
            if (!empty($p['skip']) || ($x['tries'] ?? 0) >= 4) unset($j[$id]); else $j[$id]['t'] = 0;
            $j && isset($j[$id]) ? $j[$id]['msg'] = mb_substr(sanitize_text_field((string) $p['error']), 0, 120) : null; update_option(self::JOBS, $j, false); return ['ok' => 1];
        }
        $end = function ($st) use ($id, $x, $vf, $key) { $j = self::jobs_all(); unset($j[$id]); update_option(self::JOBS, $j, false); if ($x['n'] !== '') MWC_Status::meta_put($vf, $x['n'], [$key => $st]); return ['ok' => 1]; };
        if (!empty($p['skip'])) return $end(sanitize_key((string) $p['skip']));   // has_audio / no_audio
        if (!empty($p['error'])) return $end('fail');
        $i = (int) ($p['i'] ?? 0); $n = max(1, (int) ($p['n'] ?? 1));
        $bin = base64_decode((string) ($p['data'] ?? ''), true); if ($bin === false || $bin === '') return new WP_Error('bad', 'الجزء فاضي', ['status' => 400]);
        $tmp = MWC_Status::base()['dir'] . '/.tmp'; wp_mkdir_p($tmp);
        $part = $tmp . '/av-' . $id . '.part'; if ($i === 0) @unlink($part);
        if (class_exists('MWC_Design')) { if ($bad = MWC_Design::torn($part, $bin, $i, $n, $p)) return $bad; } else file_put_contents($part, $bin, FILE_APPEND);
        if ($i < $n - 1) return ['ok' => 1];
        $fh = fopen($part, 'rb'); $head = (string) fread($fh, 12); fclose($fh);
        if (substr($head, 4, 4) !== 'ftyp') { @unlink($part); return $end('fail'); }
        if ($x['type'] === 'extract' || $x['type'] === 'open') {
            $sha = sha1_file($part); foreach (self::lib() as $t) if (($t['sha'] ?? '') === $sha) { @unlink($part); return $end('dup'); }
            $name = gmdate('Ymd-His') . '-' . substr($sha, 0, 6) . '.m4a';
            if (!@rename($part, self::dir() . '/' . $name)) { @unlink($part); return $end('fail'); }
            $l = self::lib(); $l[$name] = ($x['type'] === 'open' ? ['open' => (string) $x['no'], 'from' => 'Background Nasheed ' . $x['no'] . ' — I_read_quran (Pixabay)', 'low' => (float) ($p['low'] ?? 0)] : []) + ['from' => $x['n'], 'at' => time(), 'sha' => $sha]; update_option(self::LIB, $l, false);
            return $end('done');
        }
        if (!empty($x['path'])) { $ok = @rename($part, $x['path']); if (!$ok) @unlink($part); elseif (class_exists('MWC_Esoo')) MWC_Esoo::on('esoo', function () use ($x) { MWC_Esoo::cleaned((string) $x['it']); }); return $end($ok ? 'dubbed' : 'fail'); }   // فيديو ESOO: الموسيقى اتشالت
        $dst = MWC_Status::base()['dir'] . '/' . $vf . '/' . $x['n'];   // نفس الاسم: الواتساب والمنصات ياخدوا النسخة اللي فيها صوت
        if (!@rename($part, $dst)) { @unlink($part); return $end('fail'); }
        MWC_Status::meta_put($vf, $x['n'], ['sha' => sha1_file($dst), 'size' => (int) filesize($dst)]);
        return $end('dubbed');
    }
}
add_action('rest_api_init', ['MWC_Audio', 'routes']);
add_action('mwc_tick', function () { MWC_Audio::seed_open(); MWC_Audio::scan(); }, 6);
