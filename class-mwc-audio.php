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
    static function tracks() { $out = []; foreach (self::lib() as $n => $x) if (is_file(self::dir() . '/' . $n)) $out[] = $n; return $out; }
    /** أنشودة بالدور (نفس المفتاح = نفس الأنشودة) */
    static function pick($key) { $t = self::tracks(); if (!$t || !self::cfg()['on']) return ''; return self::url($t[crc32((string) $key) % count($t)]); }

    static function state() {
        if ($e = MWC_Status::guard()) return $e;
        $out = []; foreach (self::lib() as $n => $x) if (is_file(self::dir() . '/' . $n)) $out[] = ['name' => $n, 'url' => self::url($n), 'from' => $x['from'] ?? '', 'at' => $x['at'] ?? 0, 'size' => (int) filesize(self::dir() . '/' . $n)];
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
            if (($m['src'] ?? '') === 'link' && empty($m['aud_x']) && empty($j['x' . $id])) { $j['x' . $id] = ['type' => 'extract', 'n' => $v['name'], 'at' => time()]; MWC_Status::meta_put($vf, $v['name'], ['aud_x' => 'wait']); }
            elseif (($m['src'] ?? '') !== 'link' && empty($m['aud']) && $tracks && self::cfg()['on'] && empty($j['d' . $id])) { $j['d' . $id] = ['type' => 'dub', 'n' => $v['name'], 'at' => time()]; MWC_Status::meta_put($vf, $v['name'], ['aud' => 'wait']); }
        }
        update_option(self::JOBS, $j, false);
    }
    static function jobs(WP_REST_Request $req) {
        if (!MWC_Social::key_ok($req)) return new WP_Error('forbidden', 'مفتاح غلط', ['status' => 403]);
        MWC_Social::nocache();
        $j = self::jobs_all(); $out = []; $ch = false; $vf = MWC_Status::VF; $b = MWC_Status::base();
        foreach ($j as $id => &$x) {
            if (!is_file($b['dir'] . '/' . $vf . '/' . $x['n']) || $x['at'] < time() - 3 * 86400) { unset($j[$id]); $ch = true; continue; }
            if (count($out) >= 2 || (($x['t'] ?? 0) > time() - 900)) continue;
            $o = ['id' => $id, 'type' => $x['type'], 'video' => $b['url'] . '/' . $vf . '/' . rawurlencode($x['n'])];
            if ($x['type'] === 'dub') { $o['audio'] = self::pick($x['n']); if (!$o['audio']) { unset($j[$id]); $ch = true; continue; } }
            $out[] = $o; $x['t'] = time(); $ch = true;
        }
        unset($x);
        if ($ch) update_option(self::JOBS, $j, false);
        return ['jobs' => $out];
    }
    /** {id, i, n, data} على أجزاء، أو {id, skip|error} */
    static function done(WP_REST_Request $req) {
        if (!MWC_Social::key_ok($req)) return new WP_Error('forbidden', 'مفتاح غلط', ['status' => 403]);
        $p = $req->get_json_params() ?: []; $id = preg_replace('~[^a-z0-9]~', '', (string) ($p['id'] ?? ''));
        $j = self::jobs_all(); if (!$id || empty($j[$id])) return new WP_Error('bad', 'job غير معروف', ['status' => 404]);
        $x = $j[$id]; $vf = MWC_Status::VF; $key = $x['type'] === 'extract' ? 'aud_x' : 'aud';
        $end = function ($st) use ($id, $x, $vf, $key) { $j = self::jobs_all(); unset($j[$id]); update_option(self::JOBS, $j, false); MWC_Status::meta_put($vf, $x['n'], [$key => $st]); return ['ok' => 1]; };
        if (!empty($p['skip'])) return $end(sanitize_key((string) $p['skip']));   // has_audio / no_audio
        if (!empty($p['error'])) return $end('fail');
        $i = (int) ($p['i'] ?? 0); $n = max(1, (int) ($p['n'] ?? 1));
        $bin = base64_decode((string) ($p['data'] ?? ''), true); if ($bin === false || $bin === '') return new WP_Error('bad', 'الجزء فاضي', ['status' => 400]);
        $tmp = MWC_Status::base()['dir'] . '/.tmp'; wp_mkdir_p($tmp);
        $part = $tmp . '/av-' . $id . '.part'; if ($i === 0) @unlink($part);
        file_put_contents($part, $bin, FILE_APPEND);
        if ($i < $n - 1) return ['ok' => 1];
        $fh = fopen($part, 'rb'); $head = (string) fread($fh, 12); fclose($fh);
        if (substr($head, 4, 4) !== 'ftyp') { @unlink($part); return $end('fail'); }
        if ($x['type'] === 'extract') {
            $sha = sha1_file($part); foreach (self::lib() as $t) if (($t['sha'] ?? '') === $sha) { @unlink($part); return $end('dup'); }
            $name = gmdate('Ymd-His') . '-' . substr($sha, 0, 6) . '.m4a';
            if (!@rename($part, self::dir() . '/' . $name)) { @unlink($part); return $end('fail'); }
            $l = self::lib(); $l[$name] = ['from' => $x['n'], 'at' => time(), 'sha' => $sha]; update_option(self::LIB, $l, false);
            return $end('done');
        }
        $dst = MWC_Status::base()['dir'] . '/' . $vf . '/' . $x['n'];   // نفس الاسم: الواتساب والمنصات ياخدوا النسخة اللي فيها صوت
        if (!@rename($part, $dst)) { @unlink($part); return $end('fail'); }
        MWC_Status::meta_put($vf, $x['n'], ['sha' => sha1_file($dst), 'size' => (int) filesize($dst)]);
        return $end('dubbed');
    }
}
add_action('rest_api_init', ['MWC_Audio', 'routes']);
add_action('mwc_tick', function () { MWC_Audio::scan(); }, 6);
