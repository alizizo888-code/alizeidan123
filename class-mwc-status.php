<?php
if (!defined('ABSPATH')) exit;

/**
 * 1.8.3 (علي 2026-12-17):
 *  - «فولدرات الستوري»: صور الحالات (ستوري الواتساب) في 4 فولدرات على الموقع — رفع وتنزيل ومسح من المركز نفسه.
 *    السيرفر (مشروع wa-status على الـVPS) بيسحب القايمة من /status-media/feed وينشر 3 صور في اليوم على كل رقم متصل.
 *  - «الردود الجاهزة بالصوت»: قايمة رسايل جاهزة لكل الحالات (وصلنا، هنتأخر، عطل، فحص، مراجعة…) نص + رسالة صوتية.
 */
class MWC_Status {
    const FOLDERS = ['ac-maint' => 'صيانة مكيفات', 'ac-wash' => 'غسيل مكيفات', 'ac-install' => 'تركيب مكيفات', 'cold-maint' => 'صيانة غرف التبريد والتجميد'];
    const CFG = 'mwc_status_cfg';
    const READY = 'mwc_ready_replies';
    const EXT = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];

    static function routes() {
        $auth = ['MWC_Rest', 'auth'];
        $r = function ($path, $methods, $cb, $perm) { register_rest_route(MWC_NS, $path, ['methods' => $methods, 'callback' => $cb, 'permission_callback' => $perm]); };
        $r('/status-media', 'GET', [__CLASS__, 'media_list'], $auth);
        $r('/status-media/upload', 'POST', [__CLASS__, 'upload'], $auth);
        $r('/status-media/delete', 'POST', [__CLASS__, 'delete'], $auth);
        $r('/status-media/config', 'POST', [__CLASS__, 'config'], $auth);
        $r('/status-media/feed', 'GET', [__CLASS__, 'feed'], '__return_true');
        $r('/ready', 'GET', [__CLASS__, 'ready_get'], $auth);
        $r('/ready', 'POST', [__CLASS__, 'ready_save'], $auth);
        $r('/ready/voice', 'POST', [__CLASS__, 'voice'], $auth);
    }

    /* ---------------- الفولدرات ---------------- */
    static function base() { $u = wp_upload_dir(); return ['dir' => rtrim($u['basedir'], '/') . '/mwc-status', 'url' => rtrim($u['baseurl'], '/') . '/mwc-status']; }
    static function cfg() { $c = get_option(self::CFG, []); $c = is_array($c) ? $c : []; return ['cold' => (int) !empty($c['cold'])]; }
    static function enabled() { $c = self::cfg(); return array_values(array_filter(array_keys(self::FOLDERS), function ($f) use ($c) { return $f !== 'cold-maint' || $c['cold']; })); }
    static function files($folder) {
        $b = self::base(); $d = $b['dir'] . '/' . $folder; $out = [];
        if (!is_dir($d)) return $out;
        foreach ((array) scandir($d) as $f) {
            $ext = strtolower(pathinfo($f, PATHINFO_EXTENSION));
            if ($f[0] === '.' || !isset(self::EXT[$ext])) continue;
            $out[] = ['name' => $f, 'url' => $b['url'] . '/' . $folder . '/' . rawurlencode($f), 'size' => (int) filesize($d . '/' . $f), 'ts' => (int) filemtime($d . '/' . $f)];
        }
        usort($out, function ($a, $b) { return strcmp($a['name'], $b['name']); });
        return $out;
    }
    static function guard() { return MWC_Users::can('settings') || MWC_Users::can('campaigns') ? null : new WP_Error('mwc_perm', 'فولدرات الستوري للمالك والإدارة', ['status' => 403]); }

    static function media_list(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        $out = [];
        foreach (self::FOLDERS as $k => $n) $out[] = ['key' => $k, 'name' => $n, 'files' => self::files($k)];
        return ['folders' => $out, 'cfg' => self::cfg(), 'enabled' => self::enabled(), 'slots' => ['08:00' => 'صيانة', '13:00' => 'غسيل', '19:00' => 'تركيب']];
    }

    static function upload(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        $p = $req->get_json_params() ?: [];
        $folder = (string) ($p['folder'] ?? '');
        if (!isset(self::FOLDERS[$folder])) return new WP_Error('bad', 'فولدر غير معروف', ['status' => 400]);
        $raw = base64_decode(preg_replace('#^data:[^,]+,#', '', (string) ($p['data'] ?? '')), true);
        if (!$raw || strlen($raw) < 200) return new WP_Error('bad', 'الصورة فاضية', ['status' => 400]);
        if (strlen($raw) > 8 * 1024 * 1024) return new WP_Error('big', 'الصورة أكبر من 8 ميجا', ['status' => 400]);
        $info = @getimagesizefromstring($raw);
        $mime = $info['mime'] ?? '';
        $ext = array_search($mime, self::EXT, true);
        if (!$ext) return new WP_Error('bad', 'لازم تكون صورة JPG أو PNG أو WEBP', ['status' => 400]);
        if ($ext === 'jpeg') $ext = 'jpg';
        $b = self::base(); $d = $b['dir'] . '/' . $folder;
        if (!wp_mkdir_p($d)) return new WP_Error('fs', 'تعذّر إنشاء الفولدر', ['status' => 500]);
        if (!file_exists($b['dir'] . '/index.php')) @file_put_contents($b['dir'] . '/index.php', '<?php // silence');
        $stem = sanitize_file_name(pathinfo((string) ($p['name'] ?? 'img'), PATHINFO_FILENAME)) ?: 'img';
        $name = gmdate('Ymd-His') . '-' . substr(md5($raw), 0, 6) . '-' . mb_substr($stem, 0, 40) . '.' . $ext;
        if (file_put_contents($d . '/' . $name, $raw) === false) return new WP_Error('fs', 'تعذّر الحفظ', ['status' => 500]);
        return ['ok' => 1, 'file' => ['name' => $name, 'url' => $b['url'] . '/' . $folder . '/' . rawurlencode($name)]];
    }

    static function delete(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        $p = $req->get_json_params() ?: [];
        $folder = (string) ($p['folder'] ?? ''); $name = basename((string) ($p['name'] ?? ''));
        if (!isset(self::FOLDERS[$folder]) || $name === '' || !isset(self::EXT[strtolower(pathinfo($name, PATHINFO_EXTENSION))])) return new WP_Error('bad', 'ملف غير معروف', ['status' => 400]);
        $f = self::base()['dir'] . '/' . $folder . '/' . $name;
        if (is_file($f)) @unlink($f);
        return ['ok' => 1];
    }

    static function config(WP_REST_Request $req) {
        if (!MWC_Users::can('settings')) return new WP_Error('mwc_perm', 'للمالك والإدارة', ['status' => 403]);
        $p = $req->get_json_params() ?: [];
        $c = self::cfg(); if (isset($p['cold'])) $c['cold'] = (int) !empty($p['cold']);
        update_option(self::CFG, $c, false);
        return ['ok' => 1, 'cfg' => self::cfg(), 'enabled' => self::enabled()];
    }

    /** للسيرفر: صور عامة أصلًا (هتتنشر ستوري)، فالقايمة مفتوحة للقراية بس. */
    static function feed(WP_REST_Request $req) {
        $out = [];
        foreach (self::enabled() as $k) $out[$k] = array_map(function ($f) { return ['name' => $f['name'], 'url' => $f['url']]; }, self::files($k));
        return ['folders' => $out, 'enabled' => self::enabled(), 'captions' => [
            'ac-maint' => 'صيانة مكيفات في مكة وجدة — راسلنا على الواتساب', 'ac-wash' => 'غسيل مكيفات في مكة وجدة — راسلنا على الواتساب',
            'ac-install' => 'تركيب مكيفات في مكة وجدة — راسلنا على الواتساب', 'cold-maint' => 'صيانة غرف تبريد وتجميد في مكة وجدة — راسلنا على الواتساب']];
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
        ];
        return array_map(function ($x) { return ['key' => $x[0], 'title' => $x[1], 'text' => $x[2]]; }, $L);
    }
    static function ready_list() { $r = get_option(self::READY); return is_array($r) && $r ? $r : self::defaults(); }
    static function ready_get(WP_REST_Request $req) {
        if (!MWC_Users::can('chat_view')) return new WP_Error('mwc_perm', 'مالكش صلاحية', ['status' => 403]);
        return ['replies' => self::ready_list(), 'vars' => ['{name}' => 'اسم العميل', '{tech}' => 'اسم الفني', '{time}' => 'الوقت/الموعد', '{fault}' => 'العطل', '{order}' => 'رقم الطلب', '{brand}' => 'اسم الشركة']];
    }
    static function ready_save(WP_REST_Request $req) {
        if (!MWC_Users::can('settings')) return new WP_Error('mwc_perm', 'تعديل الردود للمالك والإدارة', ['status' => 403]);
        $p = $req->get_json_params() ?: [];
        if (!empty($p['reset'])) { delete_option(self::READY); return ['replies' => self::ready_list()]; }
        $out = [];
        foreach ((array) ($p['replies'] ?? []) as $i => $x) {
            $t = trim(sanitize_textarea_field((string) ($x['text'] ?? ''))); if ($t === '') continue;
            $out[] = ['key' => sanitize_key((string) ($x['key'] ?? '')) ?: 'r' . $i, 'title' => mb_substr(sanitize_text_field((string) ($x['title'] ?? '')), 0, 60) ?: mb_substr($t, 0, 24), 'text' => mb_substr($t, 0, 900)];
        }
        update_option(self::READY, array_slice($out, 0, 80), false);
        return ['replies' => self::ready_list()];
    }

    /** نص → رسالة صوتية (نفس جملة = نفس الملف، من غير ما تستهلك حصة تاني). */
    static function voice(WP_REST_Request $req) {
        if (!MWC_Users::can('chat_send')) return new WP_Error('mwc_perm', 'مالكش صلاحية الإرسال', ['status' => 403]);
        $p = $req->get_json_params() ?: [];
        $text = trim((string) ($p['text'] ?? ''));
        if ($text === '') return new WP_Error('empty', 'النص فاضي', ['status' => 400]);
        if (!class_exists('Mutqan_AI')) return new WP_Error('ai', 'محرك الصوت مش متاح على الموقع ده', ['status' => 503]);
        $dialect = class_exists('Mutqan_VoiceReply') ? Mutqan_VoiceReply::cfg()['dialect'] : 'saudi';
        $say = class_exists('Mutqan_VoiceReply') ? Mutqan_VoiceReply::speakable($text) : $text;
        $style = class_exists('Mutqan_VoiceReply') ? Mutqan_VoiceReply::style($dialect, 'ar') : null;
        try { $r = Mutqan_AI::tts($say, 'Charon', $style); } catch (\Throwable $e) { $r = ['ok' => false, 'error' => $e->getMessage()]; }
        if (empty($r['ok']) || empty($r['url'])) return new WP_Error('tts', 'الصوت ما اتعملش دلوقتي (' . (string) ($r['error'] ?? 'حد Gemini اليومي') . ') — ابعت النص', ['status' => 503]);
        return ['url' => (string) $r['url'], 'cached' => !empty($r['cached'])];
    }
}
add_action('rest_api_init', ['MWC_Status', 'routes']);
