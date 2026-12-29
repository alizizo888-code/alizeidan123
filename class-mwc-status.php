<?php
if (!defined('ABSPATH')) exit;

/**
 * 1.8.3 (علي 2026-12-17):
 *  - «فولدرات الستوري»: صور الحالات (ستوري الواتساب) في 4 فولدرات على الموقع — رفع وتنزيل ومسح من المركز نفسه.
 *    السيرفر (مشروع wa-status على الـVPS) بيسحب القايمة من /status-media/feed وينشر 3 صور في اليوم على كل رقم متصل.
 *  - «الردود الجاهزة بالصوت»: قايمة رسايل جاهزة لكل الحالات (وصلنا، هنتأخر، عطل، فحص، مراجعة…) نص + رسالة صوتية.
 */
class MWC_Status {
    const BRIEF = 'أمر تنفيذ وربط مكتبة حالات واتساب أكسجين بمركز الواتساب

أنت مهندس برمجيات مسؤول عن تنفيذ وتطوير مشروع Oxygen11 الحالي، وليس إنشاء مشروع بديل.

1. الهدف

تنفيذ مكتبة صور ومحتوى لحالات واتساب وربطها بمركز الواتساب الموجود بالفعل:

https://oxygen11.com/wa-center/

المسار الأساسي المطلوب فحصه على VPS:

"/docker"

إضافة WordPress الحالية:

"mutqan-wa-center"

لا تنشئ مركز واتساب جديداً ولا تستبدل النظام الحالي.

2. ابدأ بالفحص قبل أي تعديل

- افحص بنية VPS والمجلد "/docker" بالكامل.
- اكتشف مجلدات الصيانة والغسيل والتركيب الموجودة.
- اعرض جميع الصور والملفات الموجودة وأعدادها وأحجامها.
- اكتشف الصور الجاهزة المخزنة مسبقاً، والتي تكفي شهراً أو شهرين.
- افحص إضافة "mutqan-wa-center" وواجهة مركز الواتساب وقاعدة بياناته.
- افحص قسم «فولدرات الستوري (حالات الواتساب)».
- افحص حسابات واتساب وأسماء الحسابات وأرقامها وربطها الحالي.
- افحص شعار Oxygen الرسمي وملفات الهوية البصرية.

لا تفترض أسماء مجلدات أو أرقام هواتف قبل اكتشافها فعلياً.

3. الحفاظ على الموجود

ممنوع منعاً باتاً:

- حذف أي ملف أو صورة أصلية.
- استبدال صور المستخدم الجاهزة.
- حذف أو تعديل بيانات حسابات واتساب.
- تغيير إعدادات الإرسال أو الحملات أو الرسائل.
- تعطيل الموقع أو مركز الواتساب.
- إنشاء نسخة بديلة من المشروع.
- تغيير التقنية الحالية دون ضرورة مثبتة.

أنشئ نسخة احتياطية قبل أي تعديل، واعمل داخل نسخة اختبار أولاً.

4. تنظيم مكتبة الصور

التخصصات الأساسية:

- صيانة المكيفات.
- غسيل وتنظيف المكيفات.
- تركيب المكيفات.

احتفظ بالمجلدات الحالية إن وجدت، ونظم الملفات داخلها دون نقل أو حذف النسخ الأصلية.

لكل تخصص أنشئ تصنيفات للمحتوى:

- إعلانات الخدمات.
- العروض والخصومات.
- النصائح والإرشادات.
- اكتشاف الأعطال وتشخيصها.
- الصيانة الوقائية.
- التذكير بمواعيد الصيانة.
- العبارات التحفيزية والشعارات.
- حالات واتساب الجاهزة للنشر.

5. شروط التصميم والصور

كل صورة إعلانية يجب أن تكون جاهزة للنشر وتحتوي بداخلها على:

- شعار Oxygen الرسمي الأصلي.
- اسم المؤسسة: أكسجين للصيانة والمقاولات العامة.
- رقم واتساب الصحيح للحساب الذي ستُنشر الحالة من خلاله.
- نص الإعلان أو النصيحة أو العرض.
- دعوة واضحة لطلب الخدمة والتواصل.

ممنوع استخدام شعار تخميني أو رقم غير مطابق للحساب.

ممنوع ظهور النساء أو البنات في الصور؛ استخدم الرجال والفنيين فقط.

المقاس المفضل لحالات واتساب 1080×1920، مع مراعاة وضوح النصوص على الهاتف.

لا تعِد توليد الصور الجاهزة الموجودة مسبقاً. استخدمها أولاً وصنّفها. لا تنشئ صوراً جديدة إلا إذا ثبت عدم وجود صور كافية وبعد الاحتفاظ بالأصل.

6. ربط المكتبة بمركز الواتساب

طوّر القسم الموجود «فولدرات الستوري (حالات الواتساب)» ليصبح مكتبة فعلية متصلة بالملفات.

المطلوب:

- عرض الصور المصنفة داخل القسم.
- عرض عدد الصور في كل تخصص.
- عرض الصور حسب حساب واتساب.
- ربط كل صورة بحساب النشر الصحيح.
- معاينة الصورة قبل النشر.
- عرض رقم الحساب المرتبط بالصورة.
- البحث والتصفية حسب التخصص والتصنيف والحساب.
- رفع الصور وإضافتها إلى المكتبة.
- الاحتفاظ بسجل الصور وتاريخ إضافتها.
- منع تكرار الصور.
- عرض حالة الصورة: جاهزة، مجدولة، منشورة، أو مؤرشفة.
- توفير إمكانية تعديل بيانات الصورة وتصنيفها.

يجب أن تكون الواجهة مناسبة للهاتف والتابلت.

7. الحسابات وأرقام واتساب

المركز يحتوي على عدة حسابات، منها حسابات بأسماء مثل:

- أكسجين 0536.
- متقن 3050.
- مبيعات 5320.
- مبيعات 5646.
- مبيعات 8890.

هذه أسماء ظاهرة في الفحص السابق وليست تفويضاً لاعتماد أرقامها للنشر.

استخرج الأرقام الفعلية من إعدادات الحسابات الحالية، واحتفظ بربط كل حساب كما هو.

لا تضع رقماً موحداً لجميع الحسابات إذا كانت الحسابات مختلفة.

8. الأمان والنشر

المطلوب تجهيز الصور والمكتبة فقط.

لا ترسل أي حالة واتساب تلقائياً، ولا تبدأ النشر أو الجدولة الفعلية دون موافقة مستقلة.

لا تطبع كلمات المرور أو مفاتيح API أو رموز الدخول في السجلات أو تقارير التنفيذ.

استخدم بيانات الاتصال المحفوظة في بيئة التشغيل الآمنة. لا تطلب مني نشر كلمات المرور أو المفاتيح الخاصة في المحادثة.

9. الاختبار والتنفيذ

نفذ بالترتيب:

1. فحص المشروع والمجلدات.
2. إعداد تقرير جرد بالصور والأرقام.
3. إنشاء نسخة احتياطية.
4. تصنيف الصور الجاهزة.
5. تجهيز ملفات المكتبة.
6. تطوير الربط مع قسم فولدرات الستوري.
7. اختبار عرض الصور على الهاتف.
8. اختبار ربط الحسابات بالأرقام الصحيحة.
9. التحقق من عدم تأثر الرسائل والحسابات والوظائف الحالية.
10. نشر التعديلات بعد نجاح الاختبار.

لا تعتبر المهمة مكتملة لمجرد إنشاء الكود؛ يجب رفع الملفات فعلياً والتحقق من وجودها وعملها.

10. التقرير النهائي الإلزامي

قدّم تقريراً يتضمن:

- المسارات الفعلية التي تم فحصها.
- عدد الصور الموجودة مسبقاً.
- عدد الصور في كل تخصص.
- عدد الصور التي تم تصنيفها.
- الملفات التي تمت إضافتها.
- الملفات التي تم تعديلها.
- مكان النسخة الاحتياطية.
- رابط المكتبة داخل مركز الواتساب.
- نتيجة اختبار الهاتف.
- ما تم رفعه فعلياً إلى VPS.
- أي مشاكل أو صلاحيات منعت إكمال التنفيذ.

ابدأ الآن بالفحص والجرد، ثم نفّذ المهمة على المشروع الموجود مع الحفاظ الكامل على بياناته وصوره وحساباته.';
    const FOLDERS = ['ac-maint' => 'صيانة وإصلاح المكيفات', 'ac-wash' => 'غسيل مكيفات', 'ac-install' => 'تركيب مكيفات', 'cold-maint' => 'غرف التبريد والتجميد',
        'brand' => 'إعلانات أكسجين العامة', 'tips-general' => 'نصائح عامة', 'tips-guide' => 'نصائح إرشادية (تنبيهات وجداول وتذكير)', 'designs' => '🎨 تصميمات أكسجين', 'inbox' => 'غير مصنّفة (محتاجة تصنيف)',
        'videos' => '🎬 فيديوهات (ريلز وستوري وبوست وحالة)'];
    /** جدول النشر اليومي (علي 2026-12-17): كل يوم صورة من كل تخصص وصورة من كل بند نصايح — بتوقيت الرياض */
    const PLAN = [['h' => 8, 'f' => 'ac-maint'], ['h' => 10, 'f' => 'ac-wash'], ['h' => 12, 'f' => 'ac-install'], ['h' => 14, 'f' => 'cold-maint'],
        ['h' => 16, 'f' => 'brand'], ['h' => 18, 'f' => 'tips-general'], ['h' => 20, 'f' => 'tips-guide'], ['h' => 21, 'f' => 'designs']];
    /** علي 2026-12-17: كل الأرقام بتتحدث مرة واحدة — كل رقم ياخد صورة من كل فولدر، والصور مختلفة بين الأرقام */
    const BURST_H = 8;
    const CFG = 'mwc_status_cfg';
    const READY = 'mwc_ready_replies';
    const EXT = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
    /** فولدر الفيديوهات (علي 2026-12-17): كل فيديو بيتنشر ريلز + ستوري + بوست على المنصات وحالة على الواتساب، ولكل فيديو «يروح لمين» */
    const VF = 'videos';
    const VEXT = ['mp4' => 'video/mp4', 'mov' => 'video/quicktime'];
    const VMAX = 250 * 1024 * 1024;
    static function exts($folder) { return $folder === self::VF ? self::VEXT : self::EXT; }
    static function is_video($name) { return isset(self::VEXT[strtolower(pathinfo((string) $name, PATHINFO_EXTENSION))]); }

    static function routes() {
        $auth = ['MWC_Rest', 'auth'];
        $r = function ($path, $methods, $cb, $perm) { register_rest_route(MWC_NS, $path, ['methods' => $methods, 'callback' => $cb, 'permission_callback' => $perm]); };
        $r('/status-media', 'GET', [__CLASS__, 'media_list'], $auth);
        $r('/status-media/upload', 'POST', [__CLASS__, 'upload'], $auth);
        $r('/status-media/delete', 'POST', [__CLASS__, 'delete'], $auth);
        $r('/status-media/trash', 'GET', [__CLASS__, 'trash_list'], $auth);
        $r('/status-media/trash', 'POST', [__CLASS__, 'trash_restore'], $auth);
        $r('/status-media/config', 'POST', [__CLASS__, 'config'], $auth);
        $r('/status-media/feed', 'GET', [__CLASS__, 'feed'], '__return_true');
        $r('/status-media/meta', 'POST', [__CLASS__, 'meta_save'], $auth);
        $r('/status-media/zip', 'POST', [__CLASS__, 'zip'], $auth);
        $r('/status-media/publish', 'POST', [__CLASS__, 'publish'], $auth);
        $r('/status-media/burst', 'POST', [__CLASS__, 'burst'], $auth);
        $r('/tmpfile', 'POST', [__CLASS__, 'tmpfile'], $auth);
        $r('/status-media/folder', 'POST', [__CLASS__, 'folder_save'], $auth);
        $r('/status-media/accf', 'POST', [__CLASS__, 'accf_save'], $auth);
        $r('/status-media/chunk', 'POST', [__CLASS__, 'chunk'], $auth);
        $r('/status-media/vdist', 'POST', [__CLASS__, 'vdist'], $auth);
        $r('/status-media/ext/zip', 'POST', [__CLASS__, 'ext_zip'], '__return_true');
        $r('/status-media/key', 'POST', [__CLASS__, 'key_make'], $auth);
        $r('/status-media/ext/brief', 'GET', [__CLASS__, 'ext_brief'], '__return_true');
        $r('/status-media/ext/upload', 'POST', [__CLASS__, 'ext_upload'], '__return_true');
        $r('/ready', 'GET', [__CLASS__, 'ready_get'], $auth);
        $r('/ready', 'POST', [__CLASS__, 'ready_save'], $auth);
        $r('/ready/voice', 'POST', [__CLASS__, 'voice'], $auth);
    }

    /* ---------------- الفولدرات ---------------- */
    /** فولدرات خاصة (علي 2026-12-17): مثلاً «الشعر» لصفحة فيسبوك معيّنة — بتتنشر بس على الحسابات اللي تختارها */
    static function custom() { $c = get_option('mwc_status_custom', []); return is_array($c) ? $c : []; }
    static function all_folders() { return self::FOLDERS + self::custom(); }
    static function folder_save(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        $p = $req->get_json_params() ?: []; $c = self::custom(); $name = trim(sanitize_text_field((string) ($p['name'] ?? '')));
        if (!empty($p['key'])) {
            $k = (string) $p['key']; if (!isset($c[$k])) return new WP_Error('bad', 'ده مش فولدر خاص', ['status' => 400]);
            if (!empty($p['remove'])) {
                if (self::files($k)) return new WP_Error('busy', 'الفولدر فيه صور — انقلها أو أرشفها الأول (الصور الأصلية ما بتتمسحش)', ['status' => 409]);
                unset($c[$k]);
            } elseif ($name !== '') $c[$k] = $name;
        } else {
            if ($name === '') return new WP_Error('bad', 'اكتب اسم الفولدر', ['status' => 400]);
            $k = 'x-' . substr(md5($name . microtime()), 0, 8); $c[$k] = $name; wp_mkdir_p(self::base()['dir'] . '/' . $k);
        }
        update_option('mwc_status_custom', $c, false);
        return ['ok' => 1, 'custom' => $c, 'key' => $k];
    }
    /** فولدرات كل رقم واتساب: «زي الكل» أو «مخصص» (قايمة فولدرات خاصة بيه) */
    static function accf() { $a = get_option('mwc_status_accf', []); return is_array($a) ? $a : []; }
    static function accf_save(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        $p = $req->get_json_params() ?: []; $a = self::accf(); $id = (int) ($p['id'] ?? 0); if (!$id) return new WP_Error('bad', 'رقم غير معروف', ['status' => 400]);
        if (($p['mode'] ?? '') === 'all') unset($a[$id]);
        else $a[$id] = ['mode' => 'custom', 'folders' => array_values(array_intersect((array) ($p['folders'] ?? []), array_keys(self::all_folders())))];
        update_option('mwc_status_accf', $a, false);
        return ['ok' => 1, 'accf' => $a];
    }
    static function base() { $u = wp_upload_dir(); return ['dir' => rtrim($u['basedir'], '/') . '/mwc-status', 'url' => rtrim($u['baseurl'], '/') . '/mwc-status']; }
    static function cfg() { $c = get_option(self::CFG, []); $c = is_array($c) ? $c : []; return ['cold' => array_key_exists('cold', $c) ? (int) !empty($c['cold']) : 1, 'off' => array_values((array) ($c['off'] ?? []))]; }
    static function plan() { $c = self::cfg(); return array_values(array_filter(self::PLAN, function ($p) use ($c) { return !in_array($p['f'], $c['off'], true) && ($p['f'] !== 'cold-maint' || $c['cold']); })); }
    static function enabled() { return array_values(array_unique(array_column(self::plan(), 'f'))); }

    /* ---------------- التصنيف التلقائي من اسم الملف/الفولدر (الزيب) ---------------- */
    static function an($t) { $t = preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', (string) $t); return str_replace(['أ', 'إ', 'آ', 'ة', 'ى', '_', '-'], ['ا', 'ا', 'ا', 'ه', 'ي', ' ', ' '], mb_strtolower($t)); }
    static function classify($path) {
        $n = self::an($path);
        $rules = [
            'cold-maint' => '/(غرف|غرفه|تجميد|ثلاجات|مخازن|مستودع|cold|freez)/u',   // «تبريد» لوحدها = نصيحة تكييف عادية
            'tips-guide' => '/(جدول|تنبيه|تذكير|علامات|قبل الصيف|خطوات|ارشاد|توجيه|guide|alert|remind|schedule)/u',
            'tips-general' => '/(نصيحه|نصائح|نصايح|هل تعلم|حراره|فاتوره|متي|معلومه|tips?\b|tip )/u',
            'ac-wash' => '/(غسيل|تنظيف|نظف|الوحده الخارجيه|wash|clean)/u',
            'ac-install' => '/(تركيب|مواسير|عزل|شباك|نقل|install)/u',
            'ac-maint' => '/(صيانه|اصلاح|اعطال|عطل|فريون|بيفصل|يفصل|ضغط|maint|repair|gas)/u',
            'brand' => '/(اكسجين|خدمات|خدماتنا|حجز|محلات|مكاتب|ليه|اعلان|oxygen|brand|offer|عرض)/u',
        ];
        foreach ($rules as $f => $re) if (preg_match($re, $n)) return $f;
        return 'inbox';
    }
    static function cat_of($path, $folder) {
        $n = self::an($path);
        if (preg_match('/(عرض|خصم|offer)/u', $n)) return 'offers';
        if (preg_match('/(تذكير|قبل الصيف|remind)/u', $n)) return 'reminder';
        if (preg_match('/(اصلاح|عطل|اعطال|بيفصل|علامات|مش بيبرد|بتنقط|صوت)/u', $n)) return 'faults';
        if (preg_match('/(دوريه|جدول الصيانه|وقائ)/u', $n)) return 'preventive';
        if ($folder === 'tips-general' || $folder === 'tips-guide') return 'tips';
        if ($folder === 'brand') return preg_match('/(ليه|اكسجين)$/u', trim($n)) ? 'slogans' : 'ads';
        return 'ads';
    }

    /** يفتح الزيب ويوزّع الصور على الفولدرات (ومن غير ما يكرر صورة موجودة). */
    static function import_zip($file, $src, $state) {
        if (!class_exists('ZipArchive')) return new WP_Error('zip', 'السيرفر مش بيفتح ZIP', ['status' => 500]);
        $z = new ZipArchive(); if ($z->open($file) !== true) return new WP_Error('zip', 'الملف مش ZIP سليم', ['status' => 400]);
        $rep = ['total' => 0, 'added' => 0, 'dup' => 0, 'skipped' => 0, 'by' => [], 'files' => []];
        @set_time_limit(300);
        for ($i = 0; $i < $z->numFiles; $i++) {
            $path = (string) $z->getNameIndex($i);
            if (substr($path, -1) === '/' || strpos($path, '__MACOSX') !== false || basename($path)[0] === '.') continue;
            if (!isset(self::EXT[strtolower(pathinfo($path, PATHINFO_EXTENSION))])) { $rep['skipped']++; continue; }
            $rep['total']++;
            $raw = $z->getFromIndex($i);
            $folder = self::classify($path);
            $res = self::store($folder, (string) $raw, basename($path), ['cat' => self::cat_of($path, $folder), 'state' => $folder === 'inbox' ? 'pending' : $state, 'src' => $src, 'orig' => mb_substr(basename($path), 0, 120)]);
            if (is_wp_error($res)) { $res->get_error_code() === 'dup' ? $rep['dup']++ : $rep['skipped']++; $rep['files'][] = ['name' => basename($path), 'error' => $res->get_error_message()]; continue; }
            $rep['added']++; $rep['by'][$folder] = ($rep['by'][$folder] ?? 0) + 1;
            $rep['files'][] = ['name' => basename($path), 'folder' => $folder, 'cat' => $res['meta']['cat']];
        }
        $z->close();
        $log = get_option('mwc_status_imports', []); $log = is_array($log) ? $log : [];
        array_unshift($log, ['at' => time(), 'src' => $src, 'total' => $rep['total'], 'added' => $rep['added'], 'dup' => $rep['dup'], 'by' => $rep['by']]);
        update_option('mwc_status_imports', array_slice($log, 0, 50), false);
        return $rep;
    }
    static function zip_from_req($req) {
        $f = $req->get_file_params();
        if (!empty($f['file']['tmp_name']) && is_uploaded_file($f['file']['tmp_name'])) return $f['file']['tmp_name'];
        $url = (string) ($req->get_param('url') ?? '');
        if (preg_match('#^https://#', $url)) {
            if (!function_exists('wp_tempnam')) require_once ABSPATH . 'wp-admin/includes/file.php';
            $tmp = wp_tempnam('mwc-zip');
            $r = wp_safe_remote_get($url, ['timeout' => 120, 'stream' => true, 'filename' => $tmp, 'limit_response_size' => 200 * 1024 * 1024]);
            if (!is_wp_error($r) && (int) wp_remote_retrieve_response_code($r) === 200) return $tmp;
        }
        return '';
    }
    static function zip(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        $tmp = self::zip_from_req($req); if (!$tmp) return new WP_Error('bad', 'ابعت الملف المضغوط (file) أو رابطه (url)', ['status' => 400]);
        return self::import_zip($tmp, 'zip', 'ready');
    }
    static function ext_zip(WP_REST_Request $req) {
        if (!self::key_ok($req)) return new WP_Error('forbidden', 'مفتاح غلط', ['status' => 403]);
        $tmp = self::zip_from_req($req); if (!$tmp) return new WP_Error('bad', 'ابعت الملف المضغوط (file) أو رابطه (url)', ['status' => 400]);
        return self::import_zip($tmp, 'chatgpt-zip', 'pending');
    }
    static function files($folder) {
        $b = self::base(); $d = $b['dir'] . '/' . $folder; $out = [];
        if (!is_dir($d)) return $out;
        foreach ((array) scandir($d) as $f) {
            $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
            if ($f[0] === '.' || !isset(self::exts($folder)[$ext])) continue;
            $out[] = ['name' => $f, 'url' => $b['url'] . '/' . $folder . '/' . rawurlencode($f), 'size' => (int) filesize($d . '/' . $f), 'ts' => (int) filemtime($d . '/' . $f)];
        }
        usort($out, function ($a, $b) { return strcmp($a['name'], $b['name']); });
        return $out;
    }
    static function guard() { return MWC_Users::can('settings') || MWC_Users::can('campaigns') ? null : new WP_Error('mwc_perm', 'فولدرات الستوري للمالك والإدارة', ['status' => 403]); }

    static function media_list(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        $out = [];
        $cus = self::custom();
        foreach (self::all_folders() as $k => $n) $out[] = ['key' => $k, 'name' => $n, 'custom' => isset($cus[$k]) ? 1 : 0, 'files' => array_map(function ($f) use ($k) { return $f + ['meta' => self::meta_of($k, $f['name']) + ['cat' => 'ready', 'acc' => 0, 'state' => 'ready', 'caption' => '', 'src' => 'center']]; }, self::files($k))];
        return ['folders' => $out, 'cfg' => self::cfg(), 'enabled' => self::enabled(), 'slots' => ['08:00' => 'صيانة', '13:00' => 'غسيل', '19:00' => 'تركيب'], 'cats' => self::CATS, 'states' => self::STATES, 'accounts' => self::accounts_pub(), 'has_key' => get_option(self::KEY, '') !== '', 'plan' => self::plan(), 'burst_hour' => self::BURST_H, 'burst' => (int) get_option('mwc_status_burst', 0), 'imports' => array_slice((array) get_option('mwc_status_imports', []), 0, 10), 'publog' => array_slice((array) get_option('mwc_status_publog', []), 0, 30), 'pubq' => count((array) get_option(self::PQ, [])), 'accf' => self::accf(), 'targets' => self::targets()];
    }

    static function upload(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        $p = $req->get_json_params() ?: [];
        $raw = base64_decode(preg_replace('#^data:[^,]+,#', '', (string) ($p['data'] ?? '')), true);
        $res = self::store((string) ($p['folder'] ?? ''), (string) $raw, (string) ($p['name'] ?? 'img'), array_merge(self::clean_meta($p), ['src' => 'center']));
        return is_wp_error($res) ? $res : ['ok' => 1, 'file' => $res];
    }

    static function delete(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        $p = $req->get_json_params() ?: [];
        $folder = (string) ($p['folder'] ?? ''); $name = basename((string) ($p['name'] ?? ''));
        if (!isset(self::all_folders()[$folder]) || $name === '' || !isset(self::exts($folder)[strtolower(pathinfo($name, PATHINFO_EXTENSION))])) return new WP_Error('bad', 'ملف غير معروف', ['status' => 400]);
        $f = self::base()['dir'] . '/' . $folder . '/' . $name;
        if (!is_file($f)) return new WP_Error('gone', 'الملف مش موجود', ['status' => 404]);
        if (empty($p['hard'])) { self::meta_put($folder, $name, ['state' => 'archived']); return ['ok' => 1]; }   // أرشفة
        // حذف (علي طلبه للحاجات اللي اترفعت غلط): الملف بيروح «المحذوفات» 30 يوم وبيترجع منها، وبعدها بيتمسح
        $t = self::trash_dir(); $id = wp_generate_password(10, false) ;
        if (!@rename($f, $t . '/' . $id . '.' . strtolower(pathinfo($name, PATHINFO_EXTENSION)))) return new WP_Error('mv', 'ما قدرتش أحذفه', ['status' => 500]);
        $m = self::metas(); $k = $folder . '/' . $name; $meta = $m[$k] ?? []; unset($m[$k]); update_option(self::META, $m, false);
        $T = self::trash(); $T[$id] = ['folder' => $folder, 'name' => $name, 'meta' => $meta, 'ts' => time()]; update_option('mwc_status_trash', $T, false);
        return ['ok' => 1, 'trash' => $id];
    }
    static function trash() { $t = get_option('mwc_status_trash', []); return is_array($t) ? $t : []; }
    static function trash_dir() {
        $t = self::base()['dir'] . '/.trash';
        if (!is_dir($t)) { wp_mkdir_p($t); @file_put_contents($t . '/.htaccess', "Require all denied\nDeny from all\n"); @file_put_contents($t . '/index.html', ''); }
        return $t;
    }
    static function trash_file($id, $x) { return self::trash_dir() . '/' . $id . '.' . strtolower(pathinfo($x['name'], PATHINFO_EXTENSION)); }
    static function trash_purge() {
        $T = self::trash(); $ch = false;
        foreach ($T as $id => $x) if (($x['ts'] ?? 0) < time() - 30 * DAY_IN_SECONDS) { @unlink(self::trash_file($id, $x)); unset($T[$id]); $ch = true; }
        if ($ch) update_option('mwc_status_trash', $T, false);
    }
    static function trash_list(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        $L = []; foreach (self::trash() as $id => $x) $L[] = ['id' => $id, 'folder' => $x['folder'], 'name' => $x['name'], 'ts' => (int) $x['ts'], 'video' => self::is_video($x['name']) ? 1 : 0];
        usort($L, function ($a, $b) { return $b['ts'] - $a['ts']; });
        return ['items' => $L];
    }
    static function trash_restore(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        $p = $req->get_json_params() ?: []; $id = (string) ($p['restore'] ?? ''); $T = self::trash();
        if (!isset($T[$id])) return new WP_Error('nf', 'مش موجود في المحذوفات', ['status' => 404]);
        $x = $T[$id]; $d = self::base()['dir'] . '/' . $x['folder']; wp_mkdir_p($d);
        $name = $x['name']; if (is_file($d . '/' . $name)) $name = pathinfo($name, PATHINFO_FILENAME) . '-' . time() . '.' . pathinfo($name, PATHINFO_EXTENSION);
        if (!@rename(self::trash_file($id, $x), $d . '/' . $name)) return new WP_Error('mv', 'ما قدرتش أرجّعه', ['status' => 500]);
        $m = self::metas(); $m[$x['folder'] . '/' . $name] = $x['meta']; update_option(self::META, $m, false);
        unset($T[$id]); update_option('mwc_status_trash', $T, false);
        return ['ok' => 1, 'folder' => $x['folder'], 'name' => $name];
    }

    static function config(WP_REST_Request $req) {
        if (!MWC_Users::can('settings')) return new WP_Error('mwc_perm', 'للمالك والإدارة', ['status' => 403]);
        $p = $req->get_json_params() ?: [];
        $c = self::cfg(); if (isset($p['cold'])) $c['cold'] = (int) !empty($p['cold']);
        if (isset($p['off'])) $c['off'] = array_values(array_intersect(array_keys(self::FOLDERS), (array) $p['off']));
        update_option(self::CFG, $c, false);
        return ['ok' => 1, 'cfg' => self::cfg(), 'enabled' => self::enabled(), 'plan' => self::plan()];
    }

    /** للسيرفر: صور عامة أصلًا (هتتنشر ستوري)، فالقايمة مفتوحة للقراية بس. */
    static function feed(WP_REST_Request $req) {
        $out = [];
        $inst = []; foreach (self::accounts_pub() as $a) $inst[$a['id']] = $a['instance'];
        foreach (array_unique(array_merge(self::enabled(), array_keys(self::custom()))) as $k) {
            $out[$k] = [];
            foreach (self::files($k) as $f) {
                $m = self::meta_of($k, $f['name']); $st = $m['state'] ?? 'ready';
                if (self::nopub($m)) continue;   // تحت المراجعة/مؤرشفة = ما تتنشرش
                $out[$k][] = ['name' => $f['name'], 'url' => $f['url'], 'acc' => (string) ($inst[(int) ($m['acc'] ?? 0)] ?? ''), 'caption' => (string) ($m['caption'] ?? ''), 'first' => empty($m['story']) ? 0 : 1];
            }
        }
        $af = []; foreach (self::accf() as $id => $x) if (isset($inst[(int) $id]) && ($x['mode'] ?? '') === 'custom') $af[$inst[(int) $id]] = array_values((array) $x['folders']);
        foreach (MWC_Store::accounts() as $a) if (!MWC_WS::mine($a['id'])) $af[(string) ($a['config']['instance'] ?? ('mwc' . $a['id']))] = ['-'];   // أرقام الحسابات التانية: السيرفر ما ينشرش عليها أي حالة لأكسجين
        $cp = []; $caps = ['brand' => 'أكسجين للصيانة والمقاولات العامة — مكة وجدة — راسلنا على الواتساب'];
        if (class_exists('MWC_PostLib')) foreach (array_keys($out) as $k) $cp[$k] = MWC_PostLib::pool($k, 'أكسجين للصيانة — مكة وجدة — راسلنا على الواتساب');
        foreach (self::all_folders() as $k => $n0) if (!isset($cp[$k]) && !in_array($k, ['inbox', self::VF], true) && class_exists('MWC_PostLib')) $cp[$k] = MWC_PostLib::pool($k, 'أكسجين للصيانة — مكة وجدة — راسلنا على الواتساب');
        return ['folders' => $out, 'videos' => self::vfeed($inst), 'vid_now' => array_values((array) get_option('mwc_vid_now', [])), 'enabled' => self::enabled(), 'acc_folders' => $af, 'cap_pool' => $cp, 'names' => self::all_folders(), 'plan' => self::plan(), 'mode' => 'burst', 'burst_hour' => self::BURST_H, 'burst' => (int) get_option('mwc_status_burst', 0), 'captions' => [
            'brand' => 'أكسجين للصيانة والمقاولات العامة — مكة وجدة — راسلنا على الواتساب', 'tips-general' => 'نصيحة من أكسجين للصيانة — راسلنا على الواتساب', 'tips-guide' => 'تنبيه من أكسجين للصيانة — راسلنا على الواتساب',
            'ac-maint' => 'صيانة مكيفات في مكة وجدة — راسلنا على الواتساب', 'ac-wash' => 'غسيل مكيفات في مكة وجدة — راسلنا على الواتساب',
            'ac-install' => 'تركيب مكيفات في مكة وجدة — راسلنا على الواتساب', 'cold-maint' => 'صيانة غرف تبريد وتجميد في مكة وجدة — راسلنا على الواتساب', 'designs' => 'أكسجين للصيانة — غسيل وصيانة وتركيب مكيفات وغرف تبريد في مكة وجدة — راسلنا على الواتساب']];
    }


    /* ---------------- مكتبة الحالات: تصنيفات + حالة كل صورة + حساب النشر ---------------- */
    const CATS = ['ads' => 'إعلانات الخدمات', 'offers' => 'العروض والخصومات', 'tips' => 'النصائح والإرشادات', 'faults' => 'اكتشاف الأعطال وتشخيصها',
        'preventive' => 'الصيانة الوقائية', 'reminder' => 'التذكير بمواعيد الصيانة', 'slogans' => 'العبارات التحفيزية والشعارات', 'ready' => 'حالات جاهزة للنشر'];
    const STATES = ['ready' => 'جاهزة', 'pending' => 'تحت المراجعة', 'scheduled' => 'مجدولة', 'published' => 'منشورة', 'archived' => 'مؤرشفة'];
    const META = 'mwc_status_meta';
    const KEY = 'mwc_status_key';
    /** ما يتنشرش: تحت المراجعة، مؤرشف، أو تصميم مناسبة بره ميعادها */
    static function nopub($m) { return in_array($m['state'] ?? 'ready', ['pending', 'archived'], true) || (class_exists('MWC_Season') && MWC_Season::blocked($m)); }
    static $MC = null;   // المكتبة بقت آلاف الملفات: قراية القايمة مرة واحدة في الطلب بدل مرة لكل ملف (2026-12-24)
    static function metas() {
        if (self::$MC === null) { $m = get_option(self::META, []); self::$MC = is_array($m) ? $m : []; }
        return self::$MC;
    }
    static function metas_flush() { self::$MC = null; }
    static function meta_of($folder, $name) { $m = self::metas(); return $m[$folder . '/' . $name] ?? []; }
    static function meta_put($folder, $name, $f) {
        $m = self::metas(); $k = $folder . '/' . $name;
        $m[$k] = array_merge(['cat' => 'ready', 'acc' => 0, 'state' => 'ready', 'caption' => '', 'added' => time(), 'src' => 'center', 'sha' => ''], $m[$k] ?? [], $f);
        update_option(self::META, $m, false);
        return $m[$k];
    }
    static function dup($sha) { foreach (self::metas() as $k => $v) if (($v['sha'] ?? '') === $sha) return $k; return ''; }
    /** يحفظ صورة في فولدر بعد ما يتأكد إنها صورة ومش مكررة (بصمة sha1). */
    static function store($folder, $raw, $fname, $meta) {
        if (!isset(self::all_folders()[$folder])) return new WP_Error('bad', 'فولدر غير معروف: ' . implode(' / ', array_keys(self::all_folders())), ['status' => 400]);
        if ($folder === self::VF) return new WP_Error('bad', 'فولدر الفيديوهات للفيديو بس — الصور في فولدرات الصور', ['status' => 400]);
        if (!$raw || strlen($raw) < 200) return new WP_Error('bad', 'الصورة فاضية', ['status' => 400]);
        if (strlen($raw) > 8 * 1024 * 1024) return new WP_Error('big', 'الصورة أكبر من 8 ميجا', ['status' => 400]);
        $info = @getimagesizefromstring($raw); $ext = array_search($info['mime'] ?? '', self::EXT, true);
        if (!$ext) return new WP_Error('bad', 'لازم تكون صورة JPG أو PNG أو WEBP', ['status' => 400]);
        if ($ext === 'jpeg') $ext = 'jpg';
        $sha = sha1($raw); if ($d = self::dup($sha)) return new WP_Error('dup', 'الصورة دي موجودة قبل كده: ' . $d, ['status' => 409]);
        $b = self::base(); $dir = $b['dir'] . '/' . $folder;
        if (!wp_mkdir_p($dir)) return new WP_Error('fs', 'تعذّر إنشاء الفولدر', ['status' => 500]);
        if (!file_exists($b['dir'] . '/index.php')) @file_put_contents($b['dir'] . '/index.php', '<?php // silence');
        $stem = sanitize_file_name(pathinfo((string) $fname, PATHINFO_FILENAME)) ?: 'img';
        $name = gmdate('Ymd-His') . '-' . substr($sha, 0, 6) . '-' . mb_substr($stem, 0, 40) . '.' . $ext;
        if (file_put_contents($dir . '/' . $name, $raw) === false) return new WP_Error('fs', 'تعذّر الحفظ', ['status' => 500]);
        $m = self::meta_put($folder, $name, array_merge($meta, ['sha' => $sha, 'added' => time(), 'w' => (int) ($info[0] ?? 0), 'h' => (int) ($info[1] ?? 0)]));
        return ['name' => $name, 'url' => $b['url'] . '/' . $folder . '/' . rawurlencode($name), 'meta' => $m];
    }
    static function clean_meta($p) {
        $o = [];
        if (isset($p['cat']) && isset(self::CATS[$p['cat']])) $o['cat'] = $p['cat'];
        if (isset($p['state']) && isset(self::STATES[$p['state']])) $o['state'] = $p['state'];
        if (isset($p['acc'])) $o['acc'] = (int) $p['acc'];
        if (isset($p['caption'])) $o['caption'] = mb_substr(sanitize_textarea_field((string) $p['caption']), 0, 700);
        if (isset($p['to'])) { $t = array_values(array_unique(array_filter(array_map('strval', (array) $p['to']), function ($x) { return (bool) preg_match('~^(all|wa:all|wa:\d+|[a-z]+-[\w.-]+)$~', $x); }))); $o['to'] = $t ?: ['all']; }
        if (isset($p['topic']) && isset(self::all_folders()[$p['topic']]) && !in_array($p['topic'], ['inbox', self::VF], true)) $o['topic'] = (string) $p['topic'];
        return $o;
    }
    static function meta_save(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        $p = $req->get_json_params() ?: [];
        $folder = (string) ($p['folder'] ?? ''); $name = basename((string) ($p['name'] ?? ''));
        if (!isset(self::all_folders()[$folder]) || !is_file(self::base()['dir'] . '/' . $folder . '/' . $name)) return new WP_Error('bad', 'ملف غير معروف', ['status' => 400]);
        $to = (string) ($p['move'] ?? '');
        if ($to !== '' && $to !== $folder && isset(self::all_folders()[$to]) && (($to === self::VF) !== ($folder === self::VF))) return new WP_Error('bad', 'الفيديو بيفضل في فولدر الفيديوهات، والصور في فولدرات الصور', ['status' => 400]);
        if ($to !== '' && $to !== $folder && isset(self::all_folders()[$to])) {
            $b = self::base(); wp_mkdir_p($b['dir'] . '/' . $to);
            if (!@rename($b['dir'] . '/' . $folder . '/' . $name, $b['dir'] . '/' . $to . '/' . $name)) return new WP_Error('fs', 'تعذّر النقل', ['status' => 500]);
            $m = self::metas(); $old = $m[$folder . '/' . $name] ?? []; unset($m[$folder . '/' . $name]); update_option(self::META, $m, false);
            $f = self::clean_meta($p); if (($old['state'] ?? '') === 'pending' && $folder === 'inbox' && !isset($f['state'])) $f['state'] = 'ready';
            return ['ok' => 1, 'moved' => $to, 'meta' => self::meta_put($to, $name, array_merge($old, $f))];
        }
        return ['ok' => 1, 'meta' => self::meta_put($folder, $name, self::clean_meta($p))];
    }
    static function accounts_pub() {
        $out = [];
        foreach (MWC_Store::accounts() as $a) if (!empty($a['active']) && MWC_WS::mine($a['id'])) $out[] = ['id' => (int) $a['id'], 'label' => (string) $a['label'], 'phone' => '0' . substr(preg_replace('/\D/', '', (string) $a['phone']), -9), 'instance' => (string) ($a['config']['instance'] ?? ''), 'status' => (string) $a['status'], 'provider' => (string) $a['provider']];
        return $out;
    }


    /* ---------------- النشر اليدوي «انشر الآن» (علي 2026-12-17): من غير ما يستنى المواعيد ---------------- */
    const PQ = 'mwc_status_pubq';
    static function evo_cfg($acc) {
        $c = is_array($acc['config'] ?? null) ? $acc['config'] : (json_decode((string) ($acc['config'] ?? ''), true) ?: []);
        $def = get_option('mwc_evo_default'); $def = is_array($def) ? $def : [];
        return ['base' => rtrim((string) (($c['base_url'] ?? '') ?: ($def['base_url'] ?? '')), '/'), 'key' => (string) (($c['apikey'] ?? '') ?: ($def['apikey'] ?? '')), 'inst' => (string) ($c['instance'] ?? ('mwc' . $acc['id']))];
    }
    /** الأرقام اللي تنشر عليها: المتصلة على السيرفر (Evolution)، رقم واحد لكل خط */
    static function pub_accounts($only = []) {
        $out = []; $seen = [];
        foreach (MWC_Store::accounts(true) as $a) {
            if (empty($a['active']) || ($a['provider'] ?? '') !== 'evolution' || ($a['status'] ?? '') !== 'open' || !MWC_WS::mine($a['id'])) continue;
            if ($only && !in_array((int) $a['id'], array_map('intval', $only), true)) continue;
            $t = substr(preg_replace('/\D/', '', (string) $a['phone']), -9); if (isset($seen[$t])) continue; $seen[$t] = 1;
            $out[] = $a;
        }
        return $out;
    }
    static function send_status($acc, $url, $caption) {
        $e = self::evo_cfg($acc); if ($e['base'] === '' || $e['key'] === '') return 'إعدادات سيرفر الواتساب ناقصة';
        // واتساب بيسقّط الحالة لو اتبعتت لقايمة جهات اتصال كبيرة (بتفضل PENDING ومحدش يشوفها): خطوطنا الأول + آخر جهات اتصال نشطة، 250 بالكتير
        $aud = [];
        foreach (MWC_Store::accounts() as $o) if (MWC_WS::of($o['id']) === MWC_WS::of($acc['id'])) { $d = preg_replace('/\D/', '', (string) $o['phone']); if ($d) $aud[] = $d . '@s.whatsapp.net'; }
        $c = wp_remote_post($e['base'] . '/chat/findContacts/' . rawurlencode($e['inst']), ['timeout' => 30, 'headers' => ['apikey' => $e['key'], 'Content-Type' => 'application/json'], 'body' => '{}']);
        $L = is_wp_error($c) ? [] : json_decode((string) wp_remote_retrieve_body($c), true);
        $L = array_values(array_filter(is_array($L) ? $L : [], function ($x) { return substr((string) ($x['remoteJid'] ?? ''), -15) === '@s.whatsapp.net'; }));
        usort($L, function ($a, $b) { return strcmp((string) ($b['updatedAt'] ?? ''), (string) ($a['updatedAt'] ?? '')); });
        foreach ($L as $x) { if (count($aud) >= 250) break; if (!in_array($x['remoteJid'], $aud, true)) $aud[] = $x['remoteJid']; }
        $aud = array_values(array_unique($aud));
        $r = wp_remote_post($e['base'] . '/message/sendStatus/' . rawurlencode($e['inst']), ['timeout' => 90, 'headers' => ['apikey' => $e['key'], 'Content-Type' => 'application/json'],
            'body' => wp_json_encode(['type' => self::is_video($url) ? 'video' : 'image', 'content' => $url, 'caption' => $caption, 'statusJidList' => $aud])]);
        if (is_wp_error($r)) return $r->get_error_message();
        $code = (int) wp_remote_retrieve_response_code($r);
        return $code >= 200 && $code < 300 ? true : ('HTTP ' . $code . ' ' . mb_substr(wp_strip_all_tags((string) wp_remote_retrieve_body($r)), 0, 120));
    }
    /** تطبيق الأندرويد: ملف جوه الصفحة (data:) بيتحول لرابط https مؤقت (ساعتين) عشان متصفح الجهاز يفتحه/ينزّله */
    static function tmpfile(WP_REST_Request $req) {
        $p = $req->get_json_params() ?: [];
        if (!preg_match('~^data:([\w.+/-]+)(?:;[^,]*)?;base64,(.+)$~s', (string) ($p['data'] ?? ''), $m)) return new WP_Error('bad', 'ملف غير صالح', ['status' => 400]);
        $ok = ['application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'video/mp4' => 'mp4', 'audio/ogg' => 'ogg', 'audio/mpeg' => 'mp3', 'audio/mp4' => 'm4a',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx', 'text/plain' => 'txt', 'text/csv' => 'csv', 'text/vcard' => 'vcf'];
        $ext = $ok[strtolower($m[1])] ?? ''; if (!$ext) return new WP_Error('type', 'نوع الملف ده مش مدعوم', ['status' => 415]);
        $bin = base64_decode($m[2], true); if ($bin === false || strlen($bin) > 25 * 1048576) return new WP_Error('size', 'الملف كبير أو تالف', ['status' => 413]);
        $u = wp_upload_dir(); $base = rtrim($u['basedir'], '/') . '/mwc-tmp';
        if (is_dir($base)) foreach ((array) glob($base . '/*', GLOB_ONLYDIR) as $d) if (filemtime($d) < time() - 7200) { array_map('unlink', (array) glob($d . '/*')); @rmdir($d); }
        $dir = wp_generate_password(20, false); wp_mkdir_p($base . '/' . $dir);
        if (!is_file($base . '/index.html')) @file_put_contents($base . '/index.html', '');
        $stem = sanitize_file_name(preg_replace('~\.[a-z0-9]{2,5}$~i', '', (string) ($p['name'] ?? '')) ?: 'file'); $fn = $stem . '.' . $ext;
        file_put_contents($base . '/' . $dir . '/' . $fn, $bin);
        return ['url' => rtrim($u['baseurl'], '/') . '/mwc-tmp/' . $dir . '/' . rawurlencode($fn)];
    }
    /** «انشر الكل على كل الأرقام دلوقتي»: الـVPS بيلقطها خلال دقيقة */
    static function burst(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        $last = (int) get_option('mwc_status_burst', 0);
        if ($last > time() - 600) return new WP_Error('wait', 'في نشر شغال من ' . ceil((time() - $last) / 60) . ' دقيقة — استنى 10 دقايق بين كل نشر والتاني', ['status' => 429]);
        update_option('mwc_status_burst', time(), false);
        $lg = (array) get_option('mwc_status_publog', []); array_unshift($lg, ['at' => time(), 'ok' => 1, 'acc' => 'كل الأرقام', 'f' => 'all', 'err' => 'طلب نشر الكل — ' . MWC_Users::name()]); update_option('mwc_status_publog', array_slice($lg, 0, 60), false);
        return ['ok' => 1, 'text' => 'اتطلب نشر الكل: كل رقم متصل هياخد صورة من كل فولدر (والصور مختلفة بين الأرقام). بيبدأ خلال دقيقة ويخلص في دقايق.'];
    }
    static function publish(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        $p = $req->get_json_params() ?: [];
        $items = [];
        if (!empty($p['folder']) && empty($p['name'])) {   // «انشر صورة من الفولدر ده دلوقتي» = الصورة الجاية في الدور
            $f = (string) $p['folder']; if (!isset(self::all_folders()[$f])) return new WP_Error('bad', 'فولدر غير معروف', ['status' => 400]);
            $L = array_values(array_filter(self::files($f), function ($x) use ($f) { $m = self::meta_of($f, $x['name']); return !self::nopub($m); }));
            if (!$L) return new WP_Error('empty', 'مفيش صور جاهزة في الفولدر ده', ['status' => 400]);
            $cur = (array) get_option('mwc_status_manual_cur', []); $i = (int) ($cur[$f] ?? 0); $cur[$f] = $i + 1; update_option('mwc_status_manual_cur', $cur, false);
            $items[] = [$f, $L[$i % count($L)]['name']];
        } else {
            $f = (string) ($p['folder'] ?? ''); $n = basename((string) ($p['name'] ?? ''));
            if (!isset(self::all_folders()[$f]) || !is_file(self::base()['dir'] . '/' . $f . '/' . $n)) return new WP_Error('bad', 'ملف غير معروف', ['status' => 400]);
            $items[] = [$f, $n];
        }
        $q = get_option(self::PQ, []); $q = is_array($q) ? $q : []; $n = 0;
        foreach ($items as [$f, $name]) {
            $m = self::meta_of($f, $name);
            $only = !empty($p['accounts']) ? (array) $p['accounts'] : (!empty($m['acc']) ? [(int) $m['acc']] : []);
            $accs = self::pub_accounts($only);
            if (!$accs) return new WP_Error('acc', 'مفيش رقم متصل للنشر عليه دلوقتي', ['status' => 400]);
            $url = self::base()['url'] . '/' . $f . '/' . rawurlencode($name);
            $cap = trim((string) ($m['caption'] ?? '')) ?: ((self::feed(new WP_REST_Request())['captions'][$f]) ?? '');
            foreach ($accs as $a) { $q[] = ['acc' => (int) $a['id'], 'f' => $f, 'n' => $name, 'url' => $url, 'cap' => $cap, 'by' => MWC_Users::name(), 'at' => time()]; $n++; }
            self::meta_put($f, $name, ['state' => 'scheduled']);
        }
        update_option(self::PQ, $q, false);
        $done = self::drain_pub(2);   // أول رقمين على طول، والباقي على نبض المركز كل دقيقة (فاصل بين الأرقام عشان ما تتحظرش)
        return ['ok' => 1, 'queued' => $n, 'sent_now' => $done, 'text' => 'اتبعت على ' . $done['ok'] . ' رقم دلوقتي' . ($n - $done['ok'] - $done['fail'] > 0 ? '، والباقي (' . ($n - $done['ok'] - $done['fail']) . ') خلال دقايق' : '') . ($done['fail'] ? ' — فشل ' . $done['fail'] . ': ' . $done['err'] : '')];
    }
    static function drain_pub($max = 2) {
        $res = ['ok' => 0, 'fail' => 0, 'err' => ''];
        $q = get_option(self::PQ, []); if (!is_array($q) || !$q) return $res;
        if (get_transient('mwc_pub_lock')) return $res; set_transient('mwc_pub_lock', 1, 170);
        $log = get_option('mwc_status_publog', []); $log = is_array($log) ? $log : [];
        for ($i = 0; $i < $max && $q; $i++) {
            $it = array_shift($q); update_option(self::PQ, $q, false);
            $acc = MWC_Store::account((int) $it['acc']); if (!$acc) continue;
            foreach (MWC_Store::accounts(true) as $a) if ((int) $a['id'] === (int) $it['acc']) { $acc = $a; break; }
            $r = self::send_status($acc, $it['url'], $it['cap']);
            if ($r === true) { $res['ok']++; self::meta_put($it['f'], $it['n'], ['state' => 'published', 'last_pub' => time()]); }
            else { $res['fail']++; $res['err'] = (string) $r; }
            array_unshift($log, ['at' => time(), 'acc' => (string) $acc['label'], 'f' => $it['f'], 'n' => $it['n'], 'ok' => $r === true, 'err' => $r === true ? '' : mb_substr((string) $r, 0, 140), 'by' => $it['by'] ?? '', 'manual' => 1]);
            if ($q && $i + 1 < $max) sleep(4);
        }
        update_option('mwc_status_publog', array_slice($log, 0, 200), false);
        delete_transient('mwc_pub_lock');
        return $res;
    }

    /* ---------------- 🎬 الفيديوهات ---------------- */
    /** الأماكن اللي الفيديو ممكن يروح لها: كل حساب منصة + كل رقم واتساب */
    static function targets() {
        $t = [];
        if (class_exists('MWC_Social')) foreach (MWC_Social::chans() as $c) if ($c['p'] !== 'x') $t[] = ['id' => $c['id'], 'name' => (MWC_Social::P[$c['p']] ?? $c['p']) . ' — ' . $c['name'], 'p' => $c['p']];
        foreach (self::accounts_pub() as $a) $t[] = ['id' => 'wa:' . $a['id'], 'name' => 'واتساب ' . $a['label'] . ' ' . $a['phone'], 'p' => 'whatsapp'];
        return $t;
    }
    static function goes_to($meta, $id) { $to = (array) ($meta['to'] ?? ['all']); return in_array('all', $to, true) || in_array($id, $to, true) || (strpos($id, 'wa:') === 0 && in_array('wa:all', $to, true)); }
    /** الفيديوهات الجاهزة (مش تحت المراجعة ولا مؤرشفة) */
    static function videos() {
        return array_values(array_filter(self::files(self::VF), function ($x) { $m = self::meta_of(self::VF, $x['name']); return !self::nopub($m); }));
    }
    /** للـVPS: كل فيديو + أرقام الواتساب اللي يروح لها (instance) */
    static function vfeed($inst) {
        $out = [];
        foreach (self::videos() as $v) {
            $m = self::meta_of(self::VF, $v['name']); $wa = [];
            if (self::goes_to($m, 'wa:all')) $wa = MWC_WS::map() ? array_values($inst) : ['*']; else foreach ($inst as $id => $in) if (self::goes_to($m, 'wa:' . $id)) $wa[] = $in;
            if ($wa) $out[] = ['name' => $v['name'], 'url' => $v['url'], 'caption' => (string) ($m['caption'] ?? ''), 'topic' => (string) ($m['topic'] ?? 'brand'), 'wa' => $wa, 'first' => empty($m['story']) ? 0 : 1];
        }
        return $out;
    }
    /** رفع فيديو على أجزاء (3 ميجا للجزء) — الموبايل يقدر يرفع فيديو كبير من غير ما الطلب يقع */
    static function chunk(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        $p = $req->get_json_params() ?: [];
        $id = preg_replace('~[^a-z0-9]~', '', strtolower((string) ($p['id'] ?? ''))); $i = (int) ($p['i'] ?? 0); $n = (int) ($p['n'] ?? 0); $off = (int) ($p['off'] ?? 0);
        if (strlen($id) < 8 || $n < 1 || $i < 0 || $i >= $n) return new WP_Error('bad', 'جزء غير صالح', ['status' => 400]);
        $bin = base64_decode(preg_replace('#^data:[^,]+,#', '', (string) ($p['data'] ?? '')), true); if ($bin === false || $bin === '') return new WP_Error('bad', 'الجزء فاضي', ['status' => 400]);
        $b = self::base(); $tmp = $b['dir'] . '/.tmp'; wp_mkdir_p($tmp);
        if (!file_exists($tmp . '/index.php')) { @file_put_contents($tmp . '/index.php', '<?php // silence'); @file_put_contents($tmp . '/.htaccess', "Require all denied\nDeny from all\n"); }
        $part = $tmp . '/' . $id . '.part';
        if ($i === 0) { foreach ((array) glob($tmp . '/*.part') as $old) if (filemtime($old) < time() - 86400) @unlink($old); @unlink($part); }
        clearstatcache(true, $part); $have = is_file($part) ? filesize($part) : 0;
        if ($have !== $off) return new WP_Error('order', 'الأجزاء وصلت بترتيب غلط — ارفع تاني', ['status' => 409]);
        if ($have + strlen($bin) > self::VMAX) { @unlink($part); return new WP_Error('big', 'الفيديو أكبر من 250 ميجا', ['status' => 400]); }
        file_put_contents($part, $bin, FILE_APPEND);
        if ($i < $n - 1) return ['ok' => 1, 'got' => $have + strlen($bin)];
        $fh = fopen($part, 'rb'); $head = fread($fh, 12); fclose($fh);
        if (substr($head, 4, 4) !== 'ftyp') { @unlink($part); return new WP_Error('bad', 'لازم يكون فيديو MP4 أو MOV', ['status' => 400]); }
        $sha = sha1_file($part); if ($d = self::dup($sha)) { @unlink($part); return new WP_Error('dup', 'الفيديو ده موجود قبل كده: ' . $d, ['status' => 409]); }
        $ext = strtolower(pathinfo((string) ($p['name'] ?? ''), PATHINFO_EXTENSION)) === 'mov' ? 'mov' : 'mp4';
        $dir = $b['dir'] . '/' . self::VF; wp_mkdir_p($dir);
        $stem = sanitize_file_name(pathinfo((string) ($p['name'] ?? 'video'), PATHINFO_FILENAME)) ?: 'video';
        $name = gmdate('Ymd-His') . '-' . substr($sha, 0, 6) . '-' . mb_substr($stem, 0, 40) . '.' . $ext;
        if (!@rename($part, $dir . '/' . $name)) return new WP_Error('fs', 'تعذّر الحفظ', ['status' => 500]);
        $m = self::meta_put(self::VF, $name, array_merge(['to' => ['all'], 'topic' => 'brand'], self::clean_meta($p), ['src' => 'center', 'sha' => $sha, 'added' => time(), 'size' => (int) filesize($dir . '/' . $name)]));
        return ['ok' => 1, 'file' => ['name' => $name, 'url' => $b['url'] . '/' . self::VF . '/' . rawurlencode($name), 'meta' => $m]];
    }
    /** «📤 وزّع دلوقتي»: الفيديو يروح حالا لكل اللي متعلّم عليهم (المنصات من هنا، والواتساب من السيرفر) */
    static function vdist(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        $n = basename((string) ($req->get_json_params()['name'] ?? '')); $file = self::base()['dir'] . '/' . self::VF . '/' . $n;
        if (!self::is_video($n) || !is_file($file)) return new WP_Error('bad', 'فيديو غير معروف', ['status' => 400]);
        $m = self::meta_of(self::VF, $n); if (self::nopub($m)) return new WP_Error('bad', 'الفيديو ده مش جاهز للنشر (تحت المراجعة أو مؤرشف)', ['status' => 400]);
        $wa = 0; foreach (self::accounts_pub() as $a) if (self::goes_to($m, 'wa:' . $a['id'])) $wa++;
        if ($wa) { $vn = array_values(array_filter((array) get_option('mwc_vid_now', []), function ($x) { return ($x['ts'] ?? 0) > time() - 86400; })); $vn[] = ['n' => $n, 'ts' => time()]; update_option('mwc_vid_now', $vn, false); }
        $soc = class_exists('MWC_Social') ? MWC_Social::queue_video($n) : 0;
        self::meta_put(self::VF, $n, ['state' => 'scheduled']);
        return ['ok' => 1, 'text' => 'اتحط ' . $soc . ' نشرة على المنصات (ريلز/ستوري/بوست)' . ($wa ? ' + حالة على ' . $wa . ' رقم واتساب (بتبدأ خلال دقيقة)' : '') . '.'];
    }

    /* ---------------- باب ChatGPT (أو أي أداة توليد): مفتاح سري بيعمله المالك من المركز ---------------- */
    static function key_ok($req) { $k = (string) get_option(self::KEY, ''); $g = (string) ($req->get_header('x_status_key') ?: $req->get_param('key')); return strlen($k) >= 24 && hash_equals($k, $g); }
    static function key_make(WP_REST_Request $req) {
        if (!MWC_Users::is_owner() && !MWC_Users::can('settings')) return new WP_Error('mwc_perm', 'للمالك بس', ['status' => 403]);
        $p = $req->get_json_params() ?: [];
        if (!empty($p['revoke'])) { delete_option(self::KEY); return ['ok' => 1, 'key' => '']; }
        $k = (string) get_option(self::KEY, '');
        if ($k === '' || !empty($p['new'])) { $k = wp_generate_password(40, false); update_option(self::KEY, $k, false); }
        return ['ok' => 1, 'key' => $k, 'brief' => rest_url(MWC_NS . '/status-media/ext/brief'), 'upload' => rest_url(MWC_NS . '/status-media/ext/upload')];
    }
    static function ext_brief(WP_REST_Request $req) {
        if (!self::key_ok($req)) return new WP_Error('forbidden', 'مفتاح غلط', ['status' => 403]);
        $counts = [];
        foreach (self::FOLDERS as $k => $n) { $c = ['total' => 0]; foreach (self::files($k) as $f) { $m = self::meta_of($k, $f['name']); $cat = $m['cat'] ?? 'ready'; $c[$cat] = ($c[$cat] ?? 0) + 1; $c['total']++; } $counts[$k] = $c; }
        return ['brief' => self::BRIEF, 'company' => 'أكسجين للصيانة والمقاولات العامة', 'logo' => self::logo(), 'size' => '1080x1920',
            'folders' => self::FOLDERS, 'categories' => self::CATS, 'accounts' => self::accounts_pub(), 'counts' => $counts,
            'upload' => ['url' => rest_url(MWC_NS . '/status-media/ext/upload'), 'method' => 'POST', 'key' => 'حط ?key=<المفتاح> في آخر الرابط (أو الهيدر X-Status-Key أو حقل key في الـJSON)',
                'json' => ['folder' => 'ac-maint|ac-wash|ac-install|cold-maint', 'category' => implode('|', array_keys(self::CATS)), 'account_id' => 'رقم الحساب من accounts (رقم الواتساب المكتوب في الصورة لازم يكون رقم الحساب ده)', 'caption' => 'نص الحالة', 'name' => 'اسم الملف', 'data' => 'الصورة base64 (أو data:image/...;base64,...)', 'url' => 'أو رابط https للصورة بدل data'],
                'note' => 'الصورة بتدخل «تحت المراجعة» وما بتتنشرش غير لما المالك يوافق عليها من مركز الواتساب. الصور المكررة بترجع 409.']];
    }
    static function logo() {
        $id = (int) get_theme_mod('custom_logo'); $u = $id ? wp_get_attachment_image_url($id, 'full') : '';
        if (!$u) $u = (string) get_site_icon_url(512);
        return $u;
    }
    static function ext_upload(WP_REST_Request $req) {
        if (!self::key_ok($req)) return new WP_Error('forbidden', 'مفتاح غلط', ['status' => 403]);
        if ((int) get_transient('mwc_ext_up_n') > 200) return new WP_Error('limit', 'كفاية النهارده (200 صورة) — كمّل بكرة', ['status' => 429]);
        $p = $req->get_json_params() ?: [];
        $raw = '';
        if (!empty($p['data'])) $raw = (string) base64_decode(preg_replace('#^data:[^,]+,#', '', (string) $p['data']), true);
        elseif (!empty($p['url']) && preg_match('#^https://#', (string) $p['url'])) {
            $r = wp_safe_remote_get((string) $p['url'], ['timeout' => 40, 'limit_response_size' => 9 * 1024 * 1024]);
            if (!is_wp_error($r) && (int) wp_remote_retrieve_response_code($r) === 200) $raw = (string) wp_remote_retrieve_body($r);
        }
        $acc = (int) ($p['account_id'] ?? 0);
        if ($acc && !MWC_Store::account($acc)) return new WP_Error('bad', 'account_id مش موجود — شوف accounts في brief', ['status' => 400]);
        $res = self::store((string) ($p['folder'] ?? ''), $raw, (string) ($p['name'] ?? 'gpt'), array_merge(self::clean_meta(['cat' => $p['category'] ?? 'ready', 'acc' => $acc, 'caption' => $p['caption'] ?? '']), ['state' => 'pending', 'src' => 'chatgpt']));
        if (is_wp_error($res)) return $res;
        set_transient('mwc_ext_up_n', (int) get_transient('mwc_ext_up_n') + 1, DAY_IN_SECONDS);
        return ['ok' => 1, 'file' => $res['name'], 'url' => $res['url'], 'state' => 'pending'];
    }

    /* ---------------- الردود الجاهزة بالصوت ---------------- */
    static function defaults() {
        $L = [
            ['arrived', '📍 الفني وصل', 'أهلاً {name}، الفني وصل عند موقعك الحين. ياليت تفتح له أو ترد على اتصاله، وشكراً لك.'],
            ['onway', '🚗 الفني في الطريق', 'أهلاً {name}، الفني {tech} في الطريق لك الحين، ويوصلك خلال {time} بإذن الله.'],
            ['late', '⏰ الفني هيتأخر', 'أهلاً {name}، نعتذر منك، الفني بيتأخر شوي بسبب الزحمة، ويوصلك خلال {time} بإذن الله. نقدّر صبرك.'],
            ['phone_off', '📵 جوال العميل مقفل', 'أهلاً {name}، الفني عند الموقع ويحاول يتصل عليك والجوال مقفل. بيستنى 20 دقيقة، وبعدها نرتب معك موعد ثاني.'],
            ['confirm', '📅 تأكيد الموعد', 'أهلاً {name}، نأكد لك موعد الصيانة {time}. لو تبي تغيّر الموعد رد علينا هنا.'],
            ['location', '🗺️ طلب اللوكيشن', 'أهلاً {name}، ياليت ترسل لنا موقعك (اللوكيشن) من الواتساب عشان الفني يوصلك بسهولة.'],
            ['inspect', '🔍 سيتم الفحص', 'أهلاً {name}، الفني بيفحص المكيف أول، ويشرح لك العطل والحل والتكلفة قبل أي شغل، وأنت تقرر.'],
            ['fault', '⚠️ فيه عطل', 'أهلاً {name}، بعد الفحص لقينا عطل في {fault}. الفني بيشرح لك الحل، وما نبدأ إلا بموافقتك.'],
            ['device', '🔧 الجهاز يحتاج قطعة', 'أهلاً {name}، المكيف يحتاج قطعة غيار ({fault}). نوفرها ونرجع لك في موعد نتفق عليه.'],
            ['review', '🧾 مراجعة الطلب', 'أهلاً {name}، طلبك تحت المراجعة الحين، ونرجع لك بالتفاصيل خلال وقت قصير.'],
            ['done', '✅ تم الإنجاز', 'أهلاً {name}، تم إنجاز الشغل بحمد الله. لو فيه أي ملاحظة على المكيف رد علينا هنا في أي وقت.'],
            ['warranty', '🛡️ الضمان', 'أهلاً {name}، شغلك عليه ضمان، ولو صار أي شي في المكيف تواصل معنا هنا ونخدمك.'],
            ['rate', '⭐ طلب تقييم', 'أهلاً {name}، شكراً لثقتك. يهمنا رأيك في الخدمة، ياليت تكتب لنا تقييمك بكلمتين.'],
            ['busy', '🙏 الزحمة / بنرد بعد شوي', 'أهلاً {name}، استلمنا رسالتك، وبنرد عليك خلال دقايق بإذن الله.'],
            // جمل قصيرة للكلام اليومي (علي 2026-12-28: كلمات مقترحة تتبعت صوت على طول)
            ['s_hi', 'أهلاً وسهلاً', 'أهلاً وسهلاً فيك، حياك الله. كيف نقدر نخدمك؟'],
            ['s_ok', 'أبشر', 'أبشر، من عيوني.'],
            ['s_need', 'غسيل ولا صيانة؟', 'تحتاج غسيل، ولا صيانة، ولا تركيب؟'],
            ['s_count', 'كم مكيف عندك؟', 'كم مكيف عندك، وإيش نوعها؟ سبليت ولا شباك؟'],
            ['s_fault', 'إيش المشكلة؟', 'إيش المشكلة بالضبط في المكيف؟'],
            ['s_photo', 'صورة أو فيديو', 'ياليت ترسل لنا صورة أو فيديو للمكيف.'],
            ['s_size', 'كم مقاس الغرفة؟', 'كم مقاس الغرفة؟ الطول والعرض والارتفاع.'],
            ['s_calc', 'نحسب لك السعر', 'لحظات، نحسب لك السعر ونرد عليك.'],
            ['s_price', 'السعر مناسب لك؟', 'السعر مناسب لك؟ نأكد لك الموعد؟'],
            ['s_when', 'أي وقت يناسبك؟', 'أي وقت يناسبك للموعد؟'],
            ['s_call', 'نتصل عليك الحين؟', 'نقدر نتصل عليك الحين؟'],
            ['s_sorry', 'نعتذر على التأخير', 'نعتذر منك على التأخير.'],
            ['s_thanks', 'شكراً لك', 'شكراً لك، وحياك الله في أي وقت.'],
        ];
        return array_map(function ($x) { return ['key' => $x[0], 'title' => $x[1], 'text' => $x[2]]; }, $L);
    }
    static function ready_list() { $r = get_option(self::READY); return is_array($r) && $r ? $r : self::defaults(); }
    static function ready_get(WP_REST_Request $req) {
        if (!MWC_Users::can('chat_view')) return new WP_Error('mwc_perm', 'مالكش صلاحية', ['status' => 403]);
        return ['replies' => array_map([__CLASS__, 'ready_out'], self::ready_list()), 'videos' => self::wash_videos(), 'vars' => ['{name}' => 'اسم العميل', '{tech}' => 'اسم الفني', '{time}' => 'الوقت/الموعد', '{fault}' => 'العطل', '{order}' => 'رقم الطلب', '{brand}' => 'اسم الشركة']];
    }
    /** الرد + الكلام اللي بيتقال (من غير اسم العميل، عشان الصوت يكون جاهز) + لينك الصوت لو متجهز + الخانات اللي محتاجة تتملي */
    static function ready_out($x) {
        preg_match_all('/\{(tech|time|fault|order)\}/', (string) $x['text'], $m); $x['needs'] = array_values(array_unique($m[1]));
        $x['say'] = class_exists('MWC_Ready_Warm') && !$x['needs'] ? MWC_Ready_Warm::text((string) $x['text']) : ''; $f = $x['say'] !== '' ? self::tts_file($x['say']) : null; $x['url'] = $f ? $f['url'] : ''; $x['dur'] = $f ? $f['dur'] : 0; return $x;
    }
    static function tts_args($text) { $v = class_exists('Mutqan_VoiceReply'); return [$v ? Mutqan_VoiceReply::speakable($text) : $text, 'Charon', $v ? Mutqan_VoiceReply::style(Mutqan_VoiceReply::cfg()['dialect'], 'ar') : null]; }
    /** نفس اسم الملف اللي في Mutqan_AI::tts */
    static function tts_file($text) {
        [$say, $vo, $st] = self::tts_args($text); $say = trim(mb_substr(preg_replace('/[*_#`]/u', '', $say), 0, 700)); $u = wp_upload_dir(); $n = md5($vo . '|' . $say . ($st ? '|' . $st : '')) . '.wav'; $f = rtrim($u['basedir'], '/') . '/mutqan-tts/' . $n;
        $old = is_readable($f) ? ['url' => rtrim($u['baseurl'], '/') . '/mutqan-tts/' . $n, 'dur' => max(1, (int) round((filesize($f) - 44) / 48000))] : null; return class_exists('MWC_Voice') ? MWC_Voice::pick($text, $old) : $old;   // استوديو الصوت (علي 2026-12-30)
    }
    /** نفس الصوت المعتمد (Charon). لو حصة الموديل الأساسي خلصت: 3.1-flash، ومحجوز له 8 في اليوم من حصة الفيديوهات (علي 2026-12-28) */
    static function tts($text) {
        if ($f = self::tts_file($text)) return ['ok' => true, 'url' => $f['url'], 'cached' => true]; if (class_exists('MWC_Voice') && ($v = MWC_Voice::quick($text))) return $v; $r = ['ok' => false, 'error' => 'HTTP 429 quota'];
        if (!get_transient('mwc_tts_out')) { $r = Mutqan_AI::tts(...self::tts_args($text)); if (!empty($r['ok']) && !empty($r['url'])) return $r; if (strpos((string) ($r['error'] ?? ''), '429') !== false) set_transient('mwc_tts_out', 1, 20 * MINUTE_IN_SECONDS); }
        if (get_transient('mwc_tts_out2')) return $r; [$say, $vo, $st] = self::tts_args($text); $say = trim(mb_substr(preg_replace('/[*_#`]/u', '', $say), 0, 700)); $key = (string) (Mutqan_AI::runtime()['providers']['gemini']['key'] ?? ''); if ($say === '' || $key === '') return $r;
        $h = wp_remote_post('https://generativelanguage.googleapis.com/v1beta/models/gemini-3.1-flash-tts-preview:generateContent', ['timeout' => 45, 'headers' => ['x-goog-api-key' => $key, 'Content-Type' => 'application/json'], 'body' => wp_json_encode(['contents' => [['role' => 'user', 'parts' => [['text' => ($st ? $st . "\n" : '') . $say]]]], 'generationConfig' => ['responseModalities' => ['AUDIO'], 'speechConfig' => ['voiceConfig' => ['prebuiltVoiceConfig' => ['voiceName' => $vo]]]]])]);
        if (is_wp_error($h)) return ['ok' => false, 'error' => $h->get_error_message()]; $code = (int) wp_remote_retrieve_response_code($h); if ($code === 429) set_transient('mwc_tts_out2', 1, 20 * MINUTE_IN_SECONDS);
        $raw = base64_decode((string) (json_decode(wp_remote_retrieve_body($h), true)['candidates'][0]['content']['parts'][0]['inlineData']['data'] ?? '')); if (strlen($raw) < 24000) return ['ok' => false, 'error' => 'HTTP ' . $code . ($code === 429 ? ' quota' : ' no audio')];
        if (substr($raw, 0, 4) !== 'RIFF') { $z = strlen($raw); $raw = 'RIFF' . pack('V', 36 + $z) . 'WAVEfmt ' . pack('VvvVVvv', 16, 1, 1, 24000, 48000, 2, 16) . 'data' . pack('V', $z) . $raw; }
        $u = wp_upload_dir(); $dir = rtrim($u['basedir'], '/') . '/mutqan-tts'; wp_mkdir_p($dir); if (@file_put_contents($dir . '/' . md5($vo . '|' . $say . ($st ? '|' . $st : '')) . '.wav', $raw) === false) return ['ok' => false, 'error' => 'fs'];
        return ($f = self::tts_file($text)) ? ['ok' => true, 'url' => $f['url']] : ['ok' => false, 'error' => 'fs'];
    }
    static function wash_videos() {
        $L = []; try { if (class_exists('Mutqan_Kit') && is_callable(['Mutqan_Kit', 'get'])) foreach ((array) (Mutqan_Kit::get()['washVideos'] ?? []) as $v) if (!empty($v['url']) && !isset($L[$v['type'] ?? ''])) $L[$v['type'] ?? ''] = $v; } catch (\Throwable $e) {}   // واحد لكل نوع
        $L = array_values($L); return $L ?: [['type' => 'split', 'label' => 'غسيل المكيف السبليت', 'url' => 'https://youtu.be/wvtQ_aztCrE'], ['type' => 'window', 'label' => 'غسيل المكيف الشباك', 'url' => 'https://youtu.be/qz8gaYjDHmI']];
    }
    /** إضافة أو تعديل أو مسح رسالة واحدة من المكتبة */
    static function ready_one($p) {
        $L = self::ready_list(); $x = (array) ($p['put'] ?? []); $k = sanitize_key((string) ($p['del'] ?? ($x['key'] ?? '')));
        if (!empty($p['del'])) $L = array_values(array_filter($L, function ($r) use ($k) { return $r['key'] !== $k; }));
        else {
            $t = mb_substr(trim(sanitize_textarea_field((string) ($x['text'] ?? ''))), 0, 600); if ($t === '') return new WP_Error('empty', 'اكتب الرسالة الأول', ['status' => 400]);
            $n = ['key' => $k ?: 'u' . base_convert((string) (int) (microtime(true) * 1000), 10, 36), 'title' => mb_substr(sanitize_text_field((string) ($x['title'] ?? '')), 0, 60) ?: mb_substr(preg_replace('/\s+/u', ' ', $t), 0, 26), 'text' => $t]; $hit = false;
            foreach ($L as $i => $r) if ($r['key'] === $n['key']) { $L[$i] = $n; $hit = true; } if (!$hit) array_unshift($L, $n); $k = $n['key'];
        }
        if (!$L) return new WP_Error('last', 'لازم تفضل رسالة واحدة على الأقل', ['status' => 400]);
        update_option(self::READY, array_slice($L, 0, 120), false); return ['replies' => array_map([__CLASS__, 'ready_out'], self::ready_list()), 'key' => $k];
    }
    static function ready_save(WP_REST_Request $req) {
        $q = $req->get_json_params() ?: []; if (isset($q['put']) || isset($q['del'])) return MWC_Users::can(empty($q['del']) && empty($q['put']['key']) ? 'chat_send' : 'settings') ? self::ready_one($q) : new WP_Error('mwc_perm', 'مالكش صلاحية', ['status' => 403]);
        if (!MWC_Users::can('settings')) return new WP_Error('mwc_perm', 'تعديل الردود للمالك والإدارة', ['status' => 403]);
        $p = $req->get_json_params() ?: [];
        if (!empty($p['reset'])) { delete_option(self::READY); return ['replies' => self::ready_list()]; }
        $out = [];
        foreach ((array) ($p['replies'] ?? []) as $i => $x) {
            $t = trim(sanitize_textarea_field((string) ($x['text'] ?? ''))); if ($t === '') continue;
            $out[] = ['key' => sanitize_key((string) ($x['key'] ?? '')) ?: 'r' . $i, 'title' => mb_substr(sanitize_text_field((string) ($x['title'] ?? '')), 0, 60) ?: mb_substr($t, 0, 24), 'text' => mb_substr($t, 0, 900)];
        }
        update_option(self::READY, array_slice($out, 0, 120), false);
        return ['replies' => self::ready_list()];
    }

    /** نص → رسالة صوتية (نفس جملة = نفس الملف، من غير ما تستهلك حصة تاني). */
    static function voice(WP_REST_Request $req) {
        if (!MWC_Users::can('chat_send')) return new WP_Error('mwc_perm', 'مالكش صلاحية الإرسال', ['status' => 403]);
        $p = $req->get_json_params() ?: [];
        $text = trim((string) ($p['text'] ?? ''));
        if ($text === '') return new WP_Error('empty', 'النص فاضي', ['status' => 400]);
        if (!class_exists('Mutqan_AI')) return new WP_Error('ai', 'محرك الصوت مش متاح على الموقع ده', ['status' => 503]);
        try { $r = self::tts($text); } catch (\Throwable $e) { $r = ['ok' => false, 'error' => $e->getMessage()]; }
        if (empty($r['ok']) || empty($r['url'])) return new WP_Error('tts', 'الصوت ما اتعملش دلوقتي (' . (string) ($r['error'] ?? 'حد Gemini اليومي') . ') — ابعت النص', ['status' => 503]);
        $f = self::tts_file($text); return ['url' => (string) $r['url'], 'cached' => !empty($r['cached']), 'dur' => $f ? $f['dur'] : 0];
    }
}
add_action('rest_api_init', ['MWC_Status', 'routes']);
add_action('mwc_tick', function () { MWC_Status::drain_pub(2); if (!get_transient('mwc_trash_purge')) { set_transient('mwc_trash_purge', 1, DAY_IN_SECONDS); MWC_Status::trash_purge(); } });

foreach (['update_option_', 'add_option_', 'delete_option_'] as $h) add_action($h . MWC_Status::META, ['MWC_Status', 'metas_flush']);

// 🎚️ استوديو الصوت: بيتحمّل من هنا (مش من الملف الرئيسي) عشان نشر أي جلسة تانية ما يشيلوش (2026-12-30)
if (is_file(__DIR__ . '/class-mwc-voice.php')) require_once __DIR__ . '/class-mwc-voice.php';
