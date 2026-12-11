<?php
/**
 * «ملف الشركة ومكتبة الأعمال» (owner, 2026-12-11, D in the handover): the company's own photos and videos of real work,
 * in fixed folders —
 *   مكيفات/ غسيل · صيانة · تركيب · فريون-وتهريب      غرف-تبريد-وتجميد/ صيانة · تركيب
 * Operations upload, order, caption, delete (to the trash, so it comes back) and download a whole folder (zip).
 * Public pages: /a3malna/ (all) and /a3malna/ac/ · /a3malna/cold/ — the work, the explanation, a QR code and the button
 * «حمّل ملف الشركة PDF», which opens /company-profile/ (general, ac, cold) built from the data every time (always current).
 * The assistant and the WhatsApp bot link the right folder from the customer's words (Mutqan_Library::links_for()).
 * Only what Ali uploads: no stock or generated pictures presented as the company's work.
 */
if (!defined('ABSPATH')) { exit; }

final class Mutqan_Library {
    const COLL = 'works';
    const OPT = 'mutqan_library_cfg';
    const SECTIONS = [
        'ac' => ['label' => 'مكيفات', 'dir' => 'مكيفات', 'subs' => ['wash' => ['غسيل', 'غسيل'], 'maint' => ['صيانة', 'صيانة'], 'install' => ['تركيب', 'تركيب'], 'freon' => ['فريون وتهريب', 'فريون-وتهريب']]],
        'cold' => ['label' => 'غرف تبريد وتجميد', 'dir' => 'غرف-تبريد-وتجميد', 'subs' => ['maint' => ['صيانة', 'صيانة'], 'install' => ['تركيب', 'تركيب']]],
    ];
    // what a customer says → the folder that shows it (the bot and the assistant send that link)
    const WORDS = [   // cold rooms first: «تركيب غرفة تجميد» is not an AC installation
        'cold/install' => ['تركيب غرفة', 'غرفة تبريد جديدة', 'غرفة تجميد جديدة', 'تركيب غرف'],
        'cold/maint' => ['غرفة تبريد', 'غرف تبريد', 'غرفة تجميد', 'ثلاجة تجارية', 'فريزر', 'كولد روم'],
        'ac/wash' => ['غسيل', 'غسل', 'تنظيف', 'بتغسلوا', 'تغسلون', 'نظافة المكيف'],
        'ac/freon' => ['فريون', 'فريون', 'تهريب', 'يهرب', 'بيهرب', 'تسريب', 'غاز', 'تعبئة'],
        'ac/install' => ['تركيب مكيف', 'تركيب', 'تركبون', 'بتركبوا', 'فك وتركيب', 'نقل مكيف'],
        'ac/maint' => ['صيانة مكيف', 'عطل', 'ما يبرد', 'مش بيبرد', 'بيفصل', 'يفصل', 'يطلع ماي', 'بيطلع مية', 'صيانة'],
    ];
    const IMG = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    const VID = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'];

    public static function defaults() {
        return [
            'about' => '',          // نبذة: Ali writes it (nothing invented here)
            'specialties' => ['صيانة وغسيل وتركيب المكيفات بكل أنواعها', 'تعبئة الفريون وكشف التسريب', 'صيانة وتركيب غرف التبريد والتجميد'],
            'areas' => ['مكة المكرمة', 'جدة'],
            'warranty' => 'ضمان 15 يوم مجاني، وكل شهر ضمان زيادة بـ10 ريال.',
            'phones' => [],         // empty = the public number of the site (Mutqan_Lines) + the invoice phones
        ];
    }

    public static function cfg() {
        $c = get_option(self::OPT, []);
        return array_merge(self::defaults(), is_array($c) ? $c : []);
    }

    private static function s($v, $n = 200) { return mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $v)), 0, $n); }
    private static function sys() { return ['id' => 'system', 'role' => 'owner', 'powers' => ['read', 'write', 'manage'], 'kind' => 'user', 'name' => 'النظام']; }

    /** 'ac/wash' → true when it is one of the fixed folders. */
    public static function valid($folder) {
        $f = explode('/', (string) $folder);
        return count($f) === 2 && isset(self::SECTIONS[$f[0]]['subs'][$f[1]]);
    }
    public static function folder_label($folder) { $f = explode('/', (string) $folder); return self::valid($folder) ? self::SECTIONS[$f[0]]['label'] . ' — ' . self::SECTIONS[$f[0]]['subs'][$f[1]][0] : ''; }
    /** The path as Ali named it: مكيفات/غسيل … */
    public static function folder_path($folder) { $f = explode('/', (string) $folder); return self::valid($folder) ? self::SECTIONS[$f[0]]['dir'] . '/' . self::SECTIONS[$f[0]]['subs'][$f[1]][1] : ''; }

    private static function updir() {
        $up = wp_upload_dir();
        return ['dir' => trailingslashit($up['basedir']) . 'mutqan-works', 'url' => trailingslashit($up['baseurl']) . 'mutqan-works'];
    }

    public static function items($folder = '') {
        $rows = Mutqan_Store::select(self::COLL, $folder !== '' ? ['folder' => (string) $folder] : [], ['limit' => 2000], self::sys());
        $out = [];
        foreach ($rows as $r) {
            if (!self::valid($r['folder'] ?? '')) { continue; }
            $out[] = ['id' => (string) $r['id'], 'folder' => $r['folder'], 'kind' => $r['kind'] ?? 'image', 'url' => $r['url'] ?? '', 'caption' => (string) ($r['caption'] ?? ''),
                'order' => (int) ($r['order'] ?? 0), 'at' => (string) ($r['at'] ?? ''), 'size' => (int) ($r['size'] ?? 0), 'by' => (string) ($r['by'] ?? '')];
        }
        usort($out, function ($a, $b) { return [$a['order'], $a['at']] <=> [$b['order'], $b['at']]; });
        return $out;
    }

    /** The tree with counts and a cover picture, for the screen and the public page. */
    public static function tree() {
        $all = self::items(); $by = [];
        foreach ($all as $it) { $by[$it['folder']][] = $it; }
        $out = [];
        foreach (self::SECTIONS as $sid => $s) {
            $subs = [];
            foreach ($s['subs'] as $k => $l) {
                $f = $sid . '/' . $k; $list = $by[$f] ?? [];
                $cover = ''; foreach ($list as $it) { if ($it['kind'] === 'image') { $cover = $it['url']; break; } }
                $subs[] = ['folder' => $f, 'label' => $l[0], 'path' => self::folder_path($f), 'count' => count($list), 'images' => count(array_filter($list, function ($x) { return $x['kind'] === 'image'; })), 'videos' => count(array_filter($list, function ($x) { return $x['kind'] === 'video'; })), 'cover' => $cover];
            }
            $out[] = ['id' => $sid, 'label' => $s['label'], 'path' => $s['dir'], 'subs' => $subs];
        }
        return $out;
    }

    /** POST /mutqan/v1/works/upload (multipart: file, folder, caption): operations and the owner. */
    public static function h_upload($req, $p) {
        if (!Mutqan_Policy::has_power($p, 'write')) { throw new Mutqan_Error('forbidden', 'رفع الأعمال للمالك والعمليات.', 403); }
        $folder = (string) $req->get_param('folder');
        if (!self::valid($folder)) { throw new Mutqan_Error('bad_input', 'اختار الفولدر.', 400); }
        Mutqan_Limiter::hit('works_upload', 300, 3600);
        $f = ($req->get_file_params())['file'] ?? null;
        if (!$f || !isset($f['tmp_name']) || $f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) {
            $big = $f && in_array($f['error'] ?? 0, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);
            throw new Mutqan_Error($big ? 'too_large' : 'no_file', $big ? 'الملف أكبر من المسموح على السيرفر — قصّر الفيديو أو ابعته بجودة أقل.' : 'لم يصل ملف.', $big ? 413 : 400);
        }
        $mime = function_exists('finfo_open') ? (string) finfo_file(finfo_open(FILEINFO_MIME_TYPE), $f['tmp_name']) : '';
        $kind = isset(self::IMG[$mime]) ? 'image' : (isset(self::VID[$mime]) ? 'video' : '');
        if ($kind === '') { throw new Mutqan_Error('bad_type', 'صور (jpg / png / webp) أو فيديو (mp4 / mov / webm) بس.', 415); }
        $max = $kind === 'image' ? 15 * 1024 * 1024 : 300 * 1024 * 1024;
        if ($f['size'] > $max) { throw new Mutqan_Error('too_large', $kind === 'image' ? 'الصورة أكبر من 15 ميجا.' : 'الفيديو أكبر من 300 ميجا.', 413); }
        $u = self::updir(); $sub = str_replace('/', '-', $folder);
        if (!wp_mkdir_p($u['dir'] . '/' . $sub)) { throw new Mutqan_Error('server_error', 'تعذر حفظ الملف.', 500); }
        @file_put_contents($u['dir'] . '/index.html', '');
        $name = gmdate('Ymd') . '-' . bin2hex(random_bytes(6)) . '.' . (self::IMG[$mime] ?? self::VID[$mime]);
        if (!move_uploaded_file($f['tmp_name'], $u['dir'] . '/' . $sub . '/' . $name)) { throw new Mutqan_Error('server_error', 'تعذر حفظ الملف.', 500); }
        $last = self::items($folder); $order = $last ? max(array_column($last, 'order')) + 1 : 1;
        $doc = ['folder' => $folder, 'kind' => $kind, 'url' => $u['url'] . '/' . $sub . '/' . $name, 'file' => $sub . '/' . $name, 'mime' => $mime, 'size' => (int) $f['size'],
            'caption' => self::s($req->get_param('caption'), 300), 'order' => $order, 'at' => gmdate('c'), 'by' => (string) ($p['name'] ?? '')];
        $r = Mutqan_Store::insert(self::COLL, $doc, null, ['groupId' => 'main', 'visibleTo' => 'group', 'writableBy' => 'admins'], self::sys());
        return ['id' => (string) $r['id']] + $doc;
    }

    /** A folder as one zip, for «نزّل الفولدر». */
    public static function zip($folder) {
        if (!self::valid($folder)) { throw new Mutqan_Error('bad_input', 'فولدر غير معروف.', 400); }
        if (!class_exists('ZipArchive')) { throw new Mutqan_Error('unavailable', 'الضغط مش متاح على السيرفر.', 503); }
        $items = self::items($folder);
        if (!$items) { throw new Mutqan_Error('empty', 'الفولدر فاضي.', 404); }
        $u = self::updir(); wp_mkdir_p($u['dir'] . '/_zip');
        foreach ((array) glob($u['dir'] . '/_zip/*.zip') as $old) { if (is_file($old) && filemtime($old) < time() - 3600) { @unlink($old); } }  // links live one hour
        $zn = str_replace('/', '-', $folder) . '-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(5)) . '.zip';
        $z = new ZipArchive();
        if ($z->open($u['dir'] . '/_zip/' . $zn, ZipArchive::CREATE) !== true) { throw new Mutqan_Error('server_error', 'تعذر عمل الملف المضغوط.', 500); }
        $n = 0;
        foreach ($items as $i => $it) {
            $path = $u['dir'] . '/' . ltrim((string) (Mutqan_Store::get_raw(self::COLL, $it['id'])['file'] ?? ''), '/');
            if (is_file($path)) { $z->addFile($path, self::folder_path($folder) . '/' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT) . '-' . basename($path)); $n++; }
        }
        $z->close();
        return ['url' => $u['url'] . '/_zip/' . $zn, 'files' => $n, 'name' => str_replace('/', '-', self::folder_path($folder)) . '.zip'];
    }

    public static function cfg_set($in, $p) {
        if (($p['role'] ?? '') !== 'owner') { throw new Mutqan_Error('forbidden', 'بيانات ملف الشركة للمالك بس.', 403); }
        $c = self::cfg();
        if (isset($in['about'])) { $c['about'] = mb_substr(trim(str_replace("\r", '', (string) $in['about'])), 0, 3000); }
        if (isset($in['warranty'])) { $c['warranty'] = self::s($in['warranty'], 300); }
        foreach (['specialties' => 120, 'areas' => 60] as $k => $n) { if (isset($in[$k])) { $c[$k] = array_values(array_filter(array_map(function ($x) use ($n) { return self::s($x, $n); }, (array) $in[$k]))); } }
        if (isset($in['phones'])) { $c['phones'] = array_values(array_filter(array_map(function ($x) { return substr(preg_replace('/\D/', '', (string) $x), 0, 15); }, (array) $in['phones']))); }
        update_option(self::OPT, $c, false);
        return self::cfg();
    }

    public static function op($op, $in, $p) {
        $read = Mutqan_Policy::has_power($p, 'read'); $write = Mutqan_Policy::has_power($p, 'write');
        if (!$read) { throw new Mutqan_Error('forbidden', 'للفريق بس.', 403); }
        switch ($op) {
            case 'lib_tree': return ['tree' => self::tree(), 'cfg' => self::cfg(), 'company' => self::company(), 'pages' => self::pages()];
            case 'lib_list': return ['items' => self::items((string) ($in['folder'] ?? ''))];
            case 'lib_cfg_set': return self::cfg_set((array) ($in['cfg'] ?? []), $p);
            case 'lib_zip': return self::zip((string) ($in['folder'] ?? ''));
        }
        if (!$write) { throw new Mutqan_Error('forbidden', 'للمالك والعمليات.', 403); }
        switch ($op) {
            case 'lib_caption':
                $r = Mutqan_Store::get_raw(self::COLL, (string) ($in['id'] ?? '')); if (!$r) { throw new Mutqan_Error('not_found', 'الملف مش موجود.', 404); }
                Mutqan_Store::update(self::COLL, (string) $in['id'], ['caption' => self::s($in['caption'] ?? '', 300)], self::sys()); return ['ok' => true];
            case 'lib_order':
                $folder = (string) ($in['folder'] ?? ''); if (!self::valid($folder)) { throw new Mutqan_Error('bad_input', 'فولدر غير معروف.', 400); }
                $mine = array_column(self::items($folder), 'id'); $i = 0;
                foreach ((array) ($in['ids'] ?? []) as $id) { if (in_array((string) $id, $mine, true)) { Mutqan_Store::update(self::COLL, (string) $id, ['order' => ++$i], self::sys()); } }
                return ['items' => self::items($folder)];
            case 'lib_move':
                $to = (string) ($in['to'] ?? ''); if (!self::valid($to)) { throw new Mutqan_Error('bad_input', 'فولدر غير معروف.', 400); }
                if (!Mutqan_Store::get_raw(self::COLL, (string) ($in['id'] ?? ''))) { throw new Mutqan_Error('not_found', 'الملف مش موجود.', 404); }
                Mutqan_Store::update(self::COLL, (string) $in['id'], ['folder' => $to, 'order' => count(self::items($to)) + 1], self::sys()); return ['ok' => true];
            case 'lib_delete':
                // to the trash (Mutqan_Trash keeps «works»): the file stays on the server, so «استرجاع» brings it back
                if (!Mutqan_Store::get_raw(self::COLL, (string) ($in['id'] ?? ''))) { throw new Mutqan_Error('not_found', 'الملف مش موجود.', 404); }
                Mutqan_Store::delete(self::COLL, (string) $in['id'], self::sys()); return ['ok' => true];
        }
        throw new Mutqan_Error('bad_input', 'عملية غير معروفة.', 400);
    }

    /* ---------------------------------------------------------------- public: «أعمالنا» + company profile */

    public static function pages() {
        return ['all' => home_url('/a3malna/'), 'ac' => home_url('/a3malna/ac/'), 'cold' => home_url('/a3malna/cold/'),
            'profile' => home_url('/company-profile/'), 'profile_ac' => home_url('/company-profile/ac/'), 'profile_cold' => home_url('/company-profile/cold/')];
    }

    /** The company as printed: name, CR, VAT and logo from the invoice settings; phones = the site's public number + his. */
    public static function company() {
        $i = class_exists('Mutqan_Invoice') ? Mutqan_Invoice::cfg() : [];
        $c = self::cfg(); $phones = $c['phones'];
        if (!$phones) {
            $line = class_exists('Mutqan_Lines') ? (array) Mutqan_Lines::public_for('', 0, '') : [];
            $phones = array_values(array_unique(array_filter(array_merge([preg_replace('/\D/', '', (string) ($line['phone'] ?? ''))], (array) ($i['phones'] ?? [])))));
        }
        return ['name' => (string) ($i['nameAr'] ?? ''), 'nameEn' => (string) ($i['nameEn'] ?? ''), 'brand' => (string) ($i['brand'] ?? ''), 'crNo' => (string) ($i['crNo'] ?? ''), 'vatNo' => (string) ($i['vatNo'] ?? ''),
            'logo' => (string) ($i['logo'] ?? ''), 'phones' => $phones, 'wa' => (string) ($phones[0] ?? '')];
    }

    /** Links for what the customer wrote (bot / assistant): the folder of the service + «أعمالنا» + the company file. */
    public static function links_for($text) {
        $t = mb_strtolower((string) $text); $hit = '';
        foreach (self::WORDS as $folder => $words) { foreach ($words as $w) { if (mb_strpos($t, $w) !== false) { $hit = $folder; break 2; } } }
        $who = preg_match('/(انتو مين|إنتو مين|انتم مين|من انتم|مين انتو|شغلكم (ايه|إيه|ايش|وش)|(ايش|وش|ايه|إيه) شغلكم|اعمالكم|أعمالكم|صور شغلكم|سابقة اعمال|سابقة أعمال|ملف الشركة|بروفايل الشركة)/u', $t);
        if ($hit === '' && !$who) { return null; }
        $out = ['folder' => $hit, 'label' => $hit ? self::folder_label($hit) : '', 'count' => $hit ? count(self::items($hit)) : 0];
        $sec = $hit ? explode('/', $hit)[0] : '';
        $out['page'] = $hit ? home_url('/a3malna/' . $sec . '/') . '#' . str_replace('/', '-', $hit) : home_url('/a3malna/');
        $out['profile'] = home_url('/company-profile/' . ($sec ? $sec . '/' : ''));
        $out['text'] = $hit && $out['count'] ? 'شوف شغلنا الحقيقي في ' . $out['label'] . ': ' . $out['page'] : ($who ? 'دي أعمالنا: ' . $out['page'] . "\nوملف الشركة: " . $out['profile'] : 'دي أعمالنا: ' . $out['page']);
        return $out;
    }

    public static function boot() {
        add_action('init', function () {
            if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST) || empty($_SERVER['REQUEST_URI'])) { return; }
            $path = (string) wp_parse_url(wp_unslash($_SERVER['REQUEST_URI']), PHP_URL_PATH);
            $base = rtrim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
            self::route(substr($path, strlen($base)));
        }, 3);
    }

    /** /a3malna/ · /a3malna/ac/ · /a3malna/cold/ · /company-profile/[ac|cold]/ — returns false when it is none of them. */
    public static function route($rel) {
        if (isset($_SERVER['REQUEST_METHOD']) && !in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) { return false; }
        if (preg_match('#^/a3malna(?:/(ac|cold))?/?$#', $rel, $m)) { self::serve_works($m[1] ?? ''); return true; }
        if (preg_match('#^/company-profile(?:/(ac|cold))?/?$#', $rel, $m)) { self::serve_profile($m[1] ?? ''); return true; }
        return false;
    }

    private static function intl($d) { $d = preg_replace('/\D/', '', (string) $d); return strpos($d, '966') === 0 ? $d : '966' . ltrim($d, '0'); }
    private static function e($v) { return esc_html((string) $v); }
    private static function head($title, $desc, $canon) {
        if (!headers_sent()) { status_header(200); header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: public, max-age=300'); }
        $qr = plugins_url('assets/vendor/qrcode.min.js', dirname(__DIR__, 2) . '/oxygen-ac-automation.php');
        return '<!doctype html><html dir="rtl" lang="ar"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . self::e($title) . '</title>'
            . '<meta name="description" content="' . esc_attr($desc) . '"><link rel="canonical" href="' . esc_url($canon) . '"><script src="' . esc_url($qr) . '"></script>'
            . '<style>*{box-sizing:border-box}body{margin:0;font-family:Tajawal,"Segoe UI",Tahoma,Arial,sans-serif;background:#f1f5f9;color:#0f172a}a{color:inherit}.w{max-width:1100px;margin:0 auto;padding:16px}'
            . '.hero{background:linear-gradient(135deg,#0f3d5e,#12a39a);color:#fff;border-radius:20px;padding:22px 18px;margin-bottom:14px}.hero h1{margin:0 0 6px;font-size:26px}.hero p{margin:0;opacity:.9;line-height:1.7}'
            . '.btns{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}.b{display:inline-flex;align-items:center;gap:6px;border-radius:14px;padding:11px 16px;font-weight:800;text-decoration:none;font-size:15px}.b.g{background:#22c55e;color:#04120a}.b.c{background:#fff;color:#0f3d5e}.b.p{background:#f59e0b;color:#1c1003}'
            . '.tabs{display:flex;gap:8px;flex-wrap:wrap;margin:0 0 12px}.tabs a{background:#fff;border-radius:12px;padding:8px 14px;text-decoration:none;font-weight:700;border:1px solid #e2e8f0}.tabs a.on{background:#0f3d5e;color:#fff}'
            . 'section{background:#fff;border-radius:18px;padding:14px;margin-bottom:14px;box-shadow:0 1px 3px rgba(0,0,0,.06)}section h2{margin:0 0 4px;font-size:20px}section h3{margin:0 0 10px;font-size:16px;color:#0f3d5e}'
            . '.g4{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:10px}.g4 figure{margin:0;background:#f8fafc;border-radius:12px;overflow:hidden}.g4 img,.g4 video{width:100%;aspect-ratio:4/3;object-fit:cover;display:block;background:#0f172a}.g4 figcaption{padding:6px 8px;font-size:13px;color:#334155}'
            . '.empty{color:#64748b;font-size:14px;padding:6px 0}.qr{display:flex;gap:14px;align-items:center;flex-wrap:wrap}.qr canvas{background:#fff;border-radius:10px;padding:6px}small{color:#64748b}'
            . '@media print{.noprint{display:none!important}body{background:#fff}section{box-shadow:none;border:1px solid #e2e8f0}}</style></head><body>';
    }
    private static function qr_js($url, $id) { return '<script>try{QRCode.toCanvas(document.getElementById(' . wp_json_encode($id) . '),' . wp_json_encode($url) . ',{width:150,margin:1})}catch(e){}</script>'; }

    public static function serve_works($sec) {
        $co = self::company(); $tree = self::tree(); $pages = self::pages();
        $label = $sec ? self::SECTIONS[$sec]['label'] : 'أعمالنا';
        $url = $sec ? $pages[$sec] : $pages['all'];
        $title = ($sec ? 'أعمالنا في ' . $label : 'أعمالنا') . ' — ' . ($co['brand'] ?: $co['name']);
        $desc = 'صور وفيديوهات من شغلنا الحقيقي في ' . ($sec ? $label : 'المكيفات وغرف التبريد والتجميد') . ' في ' . implode(' و', self::cfg()['areas']) . '.';
        $wa = $co['wa'] ? 'https://wa.me/' . self::intl($co['wa']) : '';
        $h = self::head($title, $desc, $url) . '<div class="w"><div class="hero"><h1>' . self::e($sec ? 'أعمالنا — ' . $label : 'أعمالنا') . '</h1><p>' . self::e($desc) . '</p><div class="btns noprint">'
            . ($co['wa'] ? '<a class="b c" href="tel:' . esc_attr($co['wa']) . '">📞 اتصل بنا</a><a class="b g" href="' . esc_url($wa) . '">💬 واتساب</a>' : '')
            . '<a class="b p" href="' . esc_url($sec ? $pages['profile_' . $sec] : $pages['profile']) . '">📄 حمّل ملف الشركة PDF</a></div></div>'
            . '<div class="tabs noprint"><a href="' . esc_url($pages['all']) . '"' . ($sec === '' ? ' class="on"' : '') . '>الكل</a><a href="' . esc_url($pages['ac']) . '"' . ($sec === 'ac' ? ' class="on"' : '') . '>المكيفات</a><a href="' . esc_url($pages['cold']) . '"' . ($sec === 'cold' ? ' class="on"' : '') . '>غرف التبريد والتجميد</a></div>';
        foreach ($tree as $s) {
            if ($sec !== '' && $s['id'] !== $sec) { continue; }
            $h .= '<section><h2>' . self::e($s['label']) . '</h2>';
            foreach ($s['subs'] as $sub) {
                $h .= '<div id="' . esc_attr(str_replace('/', '-', $sub['folder'])) . '" style="margin-top:10px"><h3>' . self::e($sub['label']) . '</h3>';
                $items = self::items($sub['folder']);
                if (!$items) { $h .= '<div class="empty">قريبًا صور وفيديوهات من شغلنا في ' . self::e($sub['label']) . '.</div></div>'; continue; }
                $h .= '<div class="g4">';
                foreach ($items as $it) {
                    $cap = $it['caption'] !== '' ? '<figcaption>' . self::e($it['caption']) . '</figcaption>' : '';
                    $h .= $it['kind'] === 'video' ? '<figure><video src="' . esc_url($it['url']) . '" controls preload="metadata" playsinline></video>' . $cap . '</figure>'
                        : '<figure><a href="' . esc_url($it['url']) . '" target="_blank" rel="noopener"><img src="' . esc_url($it['url']) . '" alt="' . esc_attr($it['caption'] ?: $sub['label']) . '" loading="lazy"></a>' . $cap . '</figure>';
                }
                $h .= '</div></div>';
            }
            $h .= '</section>';
        }
        $h .= '<section class="qr"><canvas id="qr"></canvas><div><b>امسح الكود</b><br><small>يفتح الصفحة دي على أي موبايل</small></div></section></div>' . self::qr_js($url, 'qr') . '</body></html>';
        echo $h; exit;
    }

    public static function serve_profile($sec) {
        $co = self::company(); $c = self::cfg(); $pages = self::pages(); $tree = self::tree();
        $label = $sec ? self::SECTIONS[$sec]['label'] : '';
        $url = $sec ? $pages['profile_' . $sec] : $pages['profile'];
        $works = $sec ? $pages[$sec] : $pages['all'];
        $spec = $sec === 'ac' ? array_values(array_filter($c['specialties'], function ($x) { return mb_strpos($x, 'غرف') === false; })) : ($sec === 'cold' ? array_values(array_filter($c['specialties'], function ($x) { return mb_strpos($x, 'غرف') !== false; })) : $c['specialties']);
        $svc = [];
        foreach ($tree as $s) { if ($sec !== '' && $s['id'] !== $sec) { continue; } foreach ($s['subs'] as $sub) { $svc[] = $s['label'] . ' — ' . $sub['label']; } }
        $covers = [];
        foreach ($tree as $s) { if ($sec !== '' && $s['id'] !== $sec) { continue; } foreach ($s['subs'] as $sub) { foreach (self::items($sub['folder']) as $it) { if ($it['kind'] === 'image') { $covers[] = $it; break; } } } }
        $title = 'ملف الشركة' . ($label ? ' — ' . $label : '') . ' — ' . ($co['brand'] ?: $co['name']);
        $li = function ($a) { return '<ul>' . implode('', array_map(function ($x) { return '<li>' . self::e($x) . '</li>'; }, $a)) . '</ul>'; };
        $h = self::head($title, 'ملف الشركة: من نحن، التخصصات، الخدمات، الضمان، المناطق وأرقام التواصل.', $url)
            . '<style>@page{size:A4;margin:12mm}.w{max-width:820px}.pg ul{margin:4px 0;padding-right:20px;line-height:1.9}.ph{direction:ltr;display:inline-block;font-weight:800}.cv{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}.cv img{width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:10px}</style>'
            . '<div class="w pg"><div class="noprint btns" style="margin-bottom:10px"><button class="b g" style="border:0;cursor:pointer" onclick="print()">⬇️ حفظ PDF / طباعة</button><a class="b c" style="border:1px solid #e2e8f0" href="' . esc_url($works) . '">🖼 أعمالنا</a></div>'
            . '<div class="hero"><h1>' . self::e($co['brand'] ?: $co['name']) . '</h1><p>' . self::e($co['name']) . ($co['nameEn'] ? '<br><small style="color:#e2e8f0">' . self::e($co['nameEn']) . '</small>' : '') . '</p>'
            . '<p style="margin-top:8px">' . self::e($label ? 'ملف الشركة — ' . $label : 'ملف الشركة') . '</p></div>'
            . ($c['about'] !== '' ? '<section><h2>من نحن</h2><p style="line-height:1.9;margin:0">' . nl2br(self::e($c['about'])) . '</p></section>' : '')
            . ($spec ? '<section><h2>التخصصات</h2>' . $li($spec) . '</section>' : '')
            . '<section><h2>الخدمات</h2>' . $li($svc) . '</section>'
            . ($covers ? '<section><h2>من شغلنا</h2><div class="cv">' . implode('', array_map(function ($it) { return '<img src="' . esc_url($it['url']) . '" alt="">'; }, array_slice($covers, 0, 6))) . '</div></section>' : '')
            . '<section><h2>الضمان</h2><p style="margin:0">' . self::e($c['warranty']) . '</p></section>'
            . '<section><h2>المناطق</h2><p style="margin:0">' . self::e(implode(' · ', $c['areas'])) . '</p></section>'
            . '<section><h2>التواصل</h2>' . ($co['phones'] ? '<p>📞 ' . implode(' · ', array_map(function ($x) { return '<span class="ph">' . self::e($x) . '</span>'; }, $co['phones'])) . '</p>' : '')
            . ($co['crNo'] ? '<p>السجل التجاري: <span class="ph">' . self::e($co['crNo']) . '</span>' . ($co['vatNo'] ? ' · الرقم الضريبي: <span class="ph">' . self::e($co['vatNo']) . '</span>' : '') . '</p>' : '')
            . '<div class="qr"><canvas id="qr"></canvas><div><b>أعمالنا بالصور والفيديو</b><br><small>' . self::e($works) . '</small></div></div></section></div>'
            . self::qr_js($works, 'qr') . '</body></html>';
        echo $h; exit;
    }
}
