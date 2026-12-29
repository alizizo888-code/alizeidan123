<?php
if (!defined('ABSPATH')) exit;
/**
 * 🖼️ صور التليفون (علي 2026-12-29): ألبومات الشغل اللي على التليفون بتظهر هنا مصغّرة، والأصل بيفضل على التليفون لحد ما حد يطلبه:
 *  لمكتبة النشر (تحت المراجعة، ما بتتنشرش لوحدها)، أو لعميل على الواتساب، أو تنزيل على الكمبيوتر.
 *  - صاحب التليفون بيختار الألبومات، وأي ألبوم مش متعلّم ما بيخرجش منه حاجة. التليفون بيشيل بيانات المكان من الصورة قبل ما يبعتها.
 *  - التليفون بيسأل عن المطلوب كل ربع ساعة، أو على طول لو التطبيق مفتوح.
 */
class MWC_Photos {
    const DB = '1', KEEP = 7, LATE = 12;
    static function t() { return MWC_Store::t('photos'); }
    static function dir() { $u = wp_upload_dir(); $d = rtrim($u['basedir'], '/') . '/mutqan-private/phone'; wp_mkdir_p($d); $r = dirname($d); if (!file_exists($r . '/.htaccess')) @file_put_contents($r . '/.htaccess', "Require all denied\nDeny from all\n"); if (!file_exists($r . '/index.html')) @file_put_contents($r . '/index.html', ''); return $d; }
    static function install() {
        if (get_option('mwc_photos_db') === self::DB) return; global $wpdb;
        $wpdb->query('CREATE TABLE IF NOT EXISTS ' . self::t() . " (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, dev INT UNSIGNED NOT NULL, mid BIGINT UNSIGNED NOT NULL, album VARCHAR(100) NOT NULL DEFAULT '', name VARCHAR(160) NOT NULL DEFAULT '', taken INT UNSIGNED NOT NULL DEFAULT 0, k CHAR(32) NOT NULL, full TINYINT(1) NOT NULL DEFAULT 0, full_at INT UNSIGNED NOT NULL DEFAULT 0, want TEXT NULL, want_at INT UNSIGNED NOT NULL DEFAULT 0, note VARCHAR(200) NOT NULL DEFAULT '',
            PRIMARY KEY (id), UNIQUE KEY one (dev, mid), KEY album (album), KEY taken (taken), KEY want_at (want_at)) " . $wpdb->get_charset_collate()); if ($wpdb->get_var("SHOW TABLES LIKE '" . self::t() . "'")) update_option('mwc_photos_db', self::DB);
    }
    static function f($r, $full = false) { return self::dir() . '/' . $r['k'] . ($full ? '-f' : '-t') . '.jpg'; }
    static function jpg($b64, $max) { $b = base64_decode((string) $b64, true); if ($b === false || strlen($b) < 100 || strlen($b) > $max) return ''; $i = @getimagesizefromstring($b); return ($i['mime'] ?? '') === 'image/jpeg' ? $b : ''; }

    /* ---------------- من التليفون ---------------- */
    /** items = صور جديدة مصغّرة، drop = ألبومات اتشالت علامتها، gone = صور اتمسحت من التليفون */
    static function dev_index($b, $dev) {
        global $wpdb; self::install(); $n = 0; foreach (array_slice((array) ($b['drop'] ?? []), 0, 50) as $a) self::drop($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::t() . ' WHERE dev=%d AND album=%s', $dev['id'], MWC_Calls::s($a, 100)), ARRAY_A)); if ($g = array_filter(array_map('intval', array_slice((array) ($b['gone'] ?? []), 0, 500)))) self::drop($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::t() . ' WHERE dev=%d AND mid IN (' . implode(',', $g) . ')', $dev['id']), ARRAY_A));
        foreach (array_slice((array) ($b['items'] ?? []), 0, 40) as $x) {
            $raw = self::jpg($x['b'] ?? '', 200000); $mid = (int) ($x['id'] ?? 0); if ($raw === '' || $mid < 1) continue; $k = bin2hex(random_bytes(16)); if (file_put_contents(self::dir() . "/$k-t.jpg", $raw) === false) throw new Exception('المساحة على السيرفر مش بتسجل');
            $ok = $wpdb->query($wpdb->prepare('INSERT IGNORE INTO ' . self::t() . ' (dev, mid, album, name, taken, k) VALUES (%d,%d,%s,%s,%d,%s)', $dev['id'], $mid, MWC_Calls::s($x['al'] ?? '', 100), MWC_Calls::s($x['nm'] ?? '', 160), max(0, min(time(), (int) ($x['t'] ?? 0))), $k)); if ($ok) $n++; else @unlink(self::dir() . "/$k-t.jpg");
        }
        return ['ok' => true, 'saved' => $n, 'want' => self::wants($dev)];
    }
    static function wants($dev) { global $wpdb; return array_map('intval', $wpdb->get_col($wpdb->prepare('SELECT mid FROM ' . self::t() . ' WHERE dev=%d AND want IS NOT NULL AND full=0 AND want_at>%d ORDER BY want_at LIMIT 30', $dev['id'], time() - self::LATE * HOUR_IN_SECONDS)) ?: []); }
    static function dev_wants($b, $dev) { self::install(); return ['want' => self::wants($dev)]; }
    static function dev_full($b, $dev) {
        global $wpdb; self::install(); $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::t() . ' WHERE dev=%d AND mid=%d', $dev['id'], (int) ($b['id'] ?? 0)), ARRAY_A); if (!$r || $r['want'] === null) throw new Exception('الصورة دي محدش طلبها');
        if (!empty($b['gone'])) { $wpdb->update(self::t(), ['want' => null, 'note' => 'الصورة مش على التليفون'], ['id' => $r['id']]); return ['ok' => true]; } $raw = self::jpg($b['b'] ?? '', 7 * 1024 * 1024); if ($raw === '') throw new Exception('الصورة وصلت ناقصة'); if (file_put_contents(self::f($r, true), $raw) === false) throw new Exception('المساحة على السيرفر مش بتسجل');
        $wpdb->update(self::t(), ['full' => 1, 'full_at' => time()], ['id' => $r['id']]); self::act($r); return ['ok' => true];
    }
    /** «مشاركة» من المعرض: على المكتبة طول الوقت، وتحت المراجعة */
    static function dev_share($b, $dev) {
        if (!class_exists('MWC_Status')) throw new Exception('مكتبة النشر مش شغالة'); $raw = self::jpg($b['b'] ?? '', 7 * 1024 * 1024); if ($raw === '') throw new Exception('الصورة وصلت ناقصة'); return self::lib($raw, (string) ($b['folder'] ?? 'inbox'), (string) ($b['nm'] ?? 'phone'), $dev['name']);
    }
    static function folders() { if (!class_exists('MWC_Status')) return []; $o = []; foreach (MWC_Status::all_folders() as $k => $n) if ($k !== MWC_Status::VF) $o[] = ['k' => (string) $k, 'n' => $n]; return $o; }
    static function lib($raw, $folder, $name, $who) {
        if ($folder === '' || $folder === MWC_Status::VF || !isset(MWC_Status::all_folders()[$folder])) $folder = 'inbox'; $x = MWC_Status::store($folder, $raw, $name, ['state' => 'pending', 'src' => 'phone', 'by' => mb_substr($who, 0, 80)]); if (is_wp_error($x)) { if (strpos($x->get_error_message(), 'موجودة قبل كده') !== false) return ['ok' => true, 'dup' => true]; throw new Exception($x->get_error_message()); } return ['ok' => true, 'folder' => $folder];
    }

    /* ---------------- الشاشة ---------------- */
    static function gate() { if (!MWC_Users::can('settings') && !MWC_Users::can('campaigns')) throw new Exception('صور التليفون للمالك والإدارة'); self::install(); }
    static function rest_photos($b) {
        global $wpdb; self::gate(); $a = (string) ($b['album'] ?? ''); $pg = max(0, min(500, (int) ($b['page'] ?? 0))); $w = $a !== '' ? $wpdb->prepare(' WHERE album=%s', $a) : ''; $R = $wpdb->get_results('SELECT * FROM ' . self::t() . "$w ORDER BY taken DESC, id DESC LIMIT " . ($pg * 48) . ', 49', ARRAY_A) ?: []; $more = count($R) > 48; $o = [];
        foreach (array_slice($R, 0, 48) as $r) { $t = self::f($r); $o[] = ['id' => (int) $r['id'], 'name' => $r['name'], 'at' => MWC_Store::riyadh('d/m/Y', (int) $r['taken']), 'full' => (int) $r['full'], 'wait' => $r['want'] !== null, 'note' => $r['note'], 'img' => is_file($t) ? 'data:image/jpeg;base64,' . base64_encode((string) file_get_contents($t)) : '']; }
        return ['photos' => $o, 'more' => $more, 'page' => $pg, 'albums' => $wpdb->get_results('SELECT album, COUNT(*) n FROM ' . self::t() . ' GROUP BY album ORDER BY n DESC LIMIT 60', ARRAY_A) ?: [], 'folders' => self::folders()];
    }
    static function rest_photo_want($b) {
        global $wpdb; self::gate(); $ids = array_slice(array_values(array_unique(array_filter(array_map('intval', (array) ($b['ids'] ?? []))))), 0, 30); if (!$ids) throw new Exception('اختار صورة الأول'); $to = (string) ($b['to'] ?? ''); $w = ['to' => $to, 'who' => MWC_Rest::who()];
        if ($to === 'lib') { if (!in_array($b['folder'] ?? '', array_column(self::folders(), 'k'), true)) throw new Exception('اختار الفولدر'); $w['folder'] = (string) $b['folder']; }
        elseif ($to === 'wa') { if (!MWC_Users::can('chat_send') || !class_exists('MWC_Do')) throw new Exception('مالكش صلاحية تبعت لعميل'); $chat = MWC_Do::chat(MWC_Calls::local(MWC_Calls::find($b['cust'] ?? ''))); $c = MWC_Store::chat($chat); if (!$c || !MWC_Users::can_account($c['account_id'])) throw new Exception('العميل ده مش على أرقامك'); $w['chat'] = $chat; $w['text'] = mb_substr(sanitize_textarea_field((string) ($b['text'] ?? '')), 0, 900); }
        elseif ($to !== 'get') throw new Exception('اختيار غير معروف'); $now = 0; $wait = 0; $err = '';
        foreach ($wpdb->get_results('SELECT * FROM ' . self::t() . ' WHERE id IN (' . implode(',', $ids) . ')', ARRAY_A) ?: [] as $i => $r) { $L = json_decode((string) $r['want'], true) ?: []; $L[] = ($i ? ['text' => ''] : []) + $w; $r['want'] = wp_json_encode(array_slice($L, -5), JSON_UNESCAPED_UNICODE); $has = $r['full'] && is_file(self::f($r, true)); $wpdb->update(self::t(), ['want' => $r['want'], 'want_at' => time(), 'note' => ''] + ($has ? [] : ['full' => 0]), ['id' => $r['id']]); if ($has) { $e = self::act($r); if ($e === '') $now++; else $err = $e; } else $wait++; }
        if ($err !== '') throw new Exception($err); return ['now' => $now, 'wait' => $wait];
    }
    /** الأصل وصل ← نفّذ اللي اتطلب */
    static function act($r) {
        global $wpdb; $e = ''; $raw = (string) @file_get_contents(self::f($r, true)); $keep = [];
        foreach (json_decode((string) $r['want'], true) ?: [] as $w) try {
            if ($w['to'] === 'lib') self::lib($raw, $w['folder'], $r['name'] ?: 'phone', $w['who']);
            elseif ($w['to'] === 'wa') { $u = MWC_Store::save_media_bytes($raw, 'image/jpeg', 'photo.jpg'); $x = MWC_Rest::do_send((int) $w['chat'], ['type' => 'image', 'body' => (string) $w['text'], 'media_url' => $u, 'mime' => 'image/jpeg', 'file_name' => 'photo.jpg'], $w['who']); if (is_wp_error($x)) throw new Exception($x->get_error_message()); if (($x['status'] ?? '') === 'failed') throw new Exception('الواتساب رفض الإرسال: ' . ($x['error'] ?? '')); }
        } catch (\Throwable $x) { $e = $x->getMessage(); }
        $wpdb->update(self::t(), ['want' => null, 'note' => mb_substr($e, 0, 200)], ['id' => $r['id']]); return $e;
    }
    static function rest_photo_get($b) { global $wpdb; self::gate(); $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::t() . ' WHERE id=%d', (int) ($b['id'] ?? 0)), ARRAY_A); if (!$r || !is_file(self::f($r, true))) throw new Exception('الصورة لسه ما وصلتش من التليفون'); return ['name' => (pathinfo($r['name'], PATHINFO_FILENAME) ?: 'photo') . '.jpg', 'data' => base64_encode((string) file_get_contents(self::f($r, true)))]; }
    static function drop($R) { global $wpdb; foreach ($R ?: [] as $r) { @unlink(self::f($r)); @unlink(self::f($r, true)); $wpdb->query($wpdb->prepare('DELETE FROM ' . self::t() . ' WHERE id=%d', $r['id'])); } }
    static function dev_off($id) { if (get_option('mwc_photos_db') === self::DB) { global $wpdb; self::drop($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::t() . ' WHERE dev=%d', $id), ARRAY_A)); } }
    static function tick() {
        if (get_option('mwc_photos_db') !== self::DB) return; global $wpdb; foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::t() . ' WHERE full=1 AND full_at<%d LIMIT 100', time() - self::KEEP * DAY_IN_SECONDS), ARRAY_A) ?: [] as $r) { @unlink(self::f($r, true)); $wpdb->update(self::t(), ['full' => 0], ['id' => $r['id']]); }
        // طلب قديم ما بيتنفذش متأخر: عميل ما يوصلوش صورة بعد نص يوم
        $wpdb->query($wpdb->prepare('UPDATE ' . self::t() . " SET want=NULL, note='التليفون ما بعتهاش في 12 ساعة، اطلبها تاني' WHERE want IS NOT NULL AND want_at<%d", time() - self::LATE * HOUR_IN_SECONDS));
    }
}
add_action('mwc_tick', ['MWC_Photos', 'tick'], 70);
