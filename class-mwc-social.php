<?php
/**
 * النشر على المنصات (علي 2026-12-17): نفس فولدرات مكتبة الحالات ونفس الجدولة المفتوحة،
 * بتتنشر على فيسبوك وانستجرام وX وتيك توك بالربط الرسمي لكل منصة (OAuth)، وحراج كقناة يدوية (باقة جاهزة للنسخ).
 * - المفاتيح (App ID/Secret) والتوكنات بتتحفظ على السيرفر بس، وعمرها ما بترجع للمتصفح.
 * - كل قناة ليها دورتها الخاصة في كل فولدر: من أول صورة اترفعت لآخر صورة، ولما تخلص تبدأ من الأول، والجديد بيدخل في الدور.
 * - النشر اليومي الساعة 8ص الرياض على نبض المركز (mwc_tick)، وزر «انشر دلوقتي».
 */
if (!defined('ABSPATH')) exit;
/** المنصة لسه بتجهز الملف — الطابور يرجع للعنصر ده بعد $wait ثانية ومعاه $data (زي رقم الحاوية في انستجرام) */
class MWC_Later extends Exception { public $data; public $wait; function __construct($data, $wait = 60) { parent::__construct('later'); $this->data = $data; $this->wait = $wait; } }

class MWC_Social {
    const APPS = 'mwc_social_apps';
    const CH = 'mwc_social_channels';
    const Q = 'mwc_social_queue';
    const LOG = 'mwc_social_log';
    const PACK = 'mwc_social_packs';
    const GV = 'v24.0';
    const HOUR = 8;
    const P = ['facebook' => 'فيسبوك', 'instagram' => 'انستجرام', 'x' => 'X (تويتر)', 'tiktok' => 'تيك توك', 'youtube' => 'يوتيوب', 'threads' => 'ثريدز', 'haraj' => 'حراج', 'snapchat' => 'سناب شات'];
    const VID = 'mwc_render_jobs';
    static $ws = '';   // «esoo» = الربط اتفتح من سيستم ESOO المعزول (class-mwc-esoo.php)
    static $pg = '';   // صفحة الفيسبوك اللي بيتحفظ انستجرامها دلوقتي

    static function routes() {
        $auth = ['MWC_Rest', 'auth'];
        $r = function ($path, $m, $cb, $perm) { register_rest_route(MWC_NS, $path, ['methods' => $m, 'callback' => $cb, 'permission_callback' => $perm]); };
        $r('/social', 'GET', [__CLASS__, 'state'], $auth);
        $r('/social/apps', 'POST', [__CLASS__, 'apps_save'], $auth);
        $r('/social/connect', 'POST', [__CLASS__, 'connect'], $auth);
        $r('/social/channel', 'POST', [__CLASS__, 'channel_save'], $auth);
        $r('/social/group', 'POST', [__CLASS__, 'group_save'], $auth);
        $r('/social/now', 'POST', [__CLASS__, 'now'], $auth);
        $r('/social/pack', 'POST', [__CLASS__, 'pack_done'], $auth);
        $r('/social/cb/(?P<p>meta|x|tiktok|google|threads|instagram|snapchat)', 'GET', [__CLASS__, 'callback'], '__return_true');
        $r('/social/render/jobs', 'GET', [__CLASS__, 'render_jobs'], '__return_true');
        $r('/social/render/done', 'POST', [__CLASS__, 'render_done'], '__return_true');
    }
    static function guard() { return MWC_Users::can('settings') ? null : new WP_Error('mwc_perm', 'ربط المنصات للمالك بس', ['status' => 403]); }
    static function redirect($p) { return rest_url(MWC_NS . '/social/cb/' . $p); }
    static function apps() { $a = get_option(self::APPS, []); return is_array($a) ? $a : []; }
    /** حسابات أكسجين بس: صفحة ESOO ليها سيستم لوحدها ومحجوبة عن كل المحركات هنا */
    static function chans() { $c = get_option(self::CH, []); $c = is_array($c) ? $c : []; return class_exists('MWC_Esoo') ? array_values(array_filter($c, function ($x) { return ($x['p'] ?? '') !== 'facebook' || (string) ($x['ext'] ?? '') !== MWC_Esoo::PAGE; })) : $c; }
    static function put_chans($c) { update_option(self::CH, array_values($c), false); }
    static function log($ch, $f, $n, $ok, $msg = '') {
        $l = get_option(self::LOG, []); $l = is_array($l) ? $l : [];
        array_unshift($l, ['at' => time(), 'ch' => $ch, 'f' => $f, 'n' => $n, 'ok' => $ok ? 1 : 0, 'msg' => mb_substr((string) $msg, 0, 200)]);
        update_option(self::LOG, array_slice($l, 0, 300), false);
    }

    /* ---------- الحالة للواجهة (من غير أي سر) ---------- */
    static function state() {
        if ($e = self::guard()) return $e;
        $a = self::apps(); $apps = [];
        foreach (['meta', 'instagram', 'x', 'tiktok', 'google', 'threads', 'snapchat'] as $k) $apps[$k] = ['id' => (string) ($a[$k]['id'] ?? ''), 'config' => (string) ($a[$k]['config'] ?? ''), 'has_secret' => !empty($a[$k]['secret']), 'redirect' => self::redirect($k)];
        $ch = array_map(function ($c) {
            return ['id' => $c['id'], 'p' => $c['p'], 'pname' => self::P[$c['p']] ?? $c['p'], 'name' => $c['name'], 'src' => self::src_of($c), 'direct' => self::direct($c) ? 1 : 0, 'warm' => self::warm_left($c), 'on' => !empty($c['on']), 'per_day' => (int) ($c['per_day'] ?? 0), 'mode' => $c['mode'] ?? 'all', 'story' => self::wants($c, 'story'), 'vid' => self::wants($c, 'vid'), 'folders' => ($c['mode'] ?? 'all') === 'custom' ? array_values((array) ($c['folders'] ?? [])) : MWC_Status::enabled(),
                'last' => $c['last'] ?? null, 'note' => trim((self::held($c) ? '😴 الحساب وصل حد المنصة وبيرتاح لحد ' . wp_date('j/n g:i a', (int) $c['hold'], new DateTimeZone('Asia/Riyadh')) . '. ' : '') . ($c['note'] ?? '')), 'hold' => self::held($c) ? (int) $c['hold'] : 0, 'progress' => self::progress($c), 'view' => self::view_url($c), 'last_post' => self::last_post($c)];
        }, self::chans());
        $packs = get_option(self::PACK, []); $packs = is_array($packs) ? array_values(array_filter($packs, function ($x) { return empty($x['done']); })) : [];
        return ['apps' => $apps, 'channels' => $ch, 'folders' => MWC_Status::all_folders(), 'custom' => MWC_Status::custom(), 'enabled' => MWC_Status::enabled(), 'hour' => self::HOUR,
            'queue' => count((array) get_option(self::Q, [])), 'log' => array_slice((array) get_option(self::LOG, []), 0, 60), 'packs' => array_slice($packs, 0, 40),
            'domain' => wp_parse_url(home_url(), PHP_URL_HOST), 'site' => home_url('/'), 'texts' => class_exists('MWC_Recycle') ? MWC_Recycle::tcfg() : null];
    }
    /** «👁️ معاينة»: صفحة الحساب نفسه على المنصة (علي 2026-12-21) */
    static function view_url($c) {
        $n = ltrim((string) ($c['name'] ?? ''), '@'); $x = (string) ($c['ext'] ?? '');
        switch ($c['p']) {
            case 'facebook': return 'https://www.facebook.com/' . rawurlencode($x);
            case 'instagram': return 'https://www.instagram.com/' . rawurlencode($n) . '/';
            case 'x': return 'https://x.com/' . rawurlencode($n);
            case 'threads': return 'https://www.threads.net/@' . rawurlencode($n);
            case 'youtube': return 'https://www.youtube.com/channel/' . rawurlencode($x);
            case 'tiktok': return 'https://www.tiktok.com/search/user?q=' . rawurlencode((string) $c['name']);   // تيك توك ما بيدّيش اسم المستخدم بصلاحية user.info.basic
            case 'haraj': return 'https://haraj.com.sa/';
            case 'snapchat': return 'https://www.snapchat.com/add/' . rawurlencode($x);
        }
        return '';
    }
    /** رابط آخر بوست نجح للحساب ده (من السجل) */
    static function last_post($c) {
        foreach ((array) get_option(self::LOG, []) as $l) {
            if (($l['ch'] ?? '') !== $c['name'] || empty($l['ok'])) continue;
            if (!preg_match('~([0-9]+_[0-9]+|[A-Za-z0-9_-]{6,})\s*$~u', (string) ($l['msg'] ?? ''), $m)) continue;
            $id = $m[1];
            if ($c['p'] === 'facebook') return ['url' => 'https://www.facebook.com/' . rawurlencode($id), 'at' => (int) $l['at']];
            if ($c['p'] === 'youtube') return ['url' => 'https://www.youtube.com/shorts/' . rawurlencode($id), 'at' => (int) $l['at']];
            if ($c['p'] === 'x') return ['url' => 'https://x.com/i/web/status/' . rawurlencode($id), 'at' => (int) $l['at']];
            if (in_array($c['p'], ['instagram', 'threads'], true) && ctype_digit($id) && !empty($c['auth']['token'])) {
                $k = 'mwc_pl_' . md5($id); $u = get_transient($k);
                if ($u === false) {
                    try { $r = self::http('GET', ($c['p'] === 'threads' ? 'https://graph.threads.net/v1.0/' : self::gc($c, '')) . $id . '?' . http_build_query(['fields' => 'permalink', 'access_token' => $c['auth']['token']]), ['timeout' => 8]); $u = (string) ($r['permalink'] ?? ''); }
                    catch (Exception $e) { $u = ''; }
                    set_transient($k, $u, $u ? WEEK_IN_SECONDS : HOUR_IN_SECONDS);
                }
                return $u ? ['url' => $u, 'at' => (int) $l['at']] : null;
            }
            return null;
        }
        return null;
    }
    static function progress($c) {
        $out = [];
        foreach (self::eff($c) as $f) { $n = count(self::lib($f)); $u = count(array_intersect((array) ($c['used'][$f] ?? []), array_column(self::lib($f), 'name'))); $out[$f] = ['done' => $u, 'of' => $n, 'round' => (int) ($c['round'][$f] ?? 1)]; }
        return $out;
    }

    static function apps_save(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        $p = $req->get_json_params() ?: []; $a = self::apps(); $k = (string) ($p['app'] ?? '');
        if (!in_array($k, ['meta', 'instagram', 'x', 'tiktok', 'google', 'threads', 'snapchat'], true)) return new WP_Error('bad', 'منصة غير معروفة', ['status' => 400]);
        $a[$k] = $a[$k] ?? [];
        if (isset($p['id'])) $a[$k]['id'] = sanitize_text_field((string) $p['id']);
        if (isset($p['config'])) $a[$k]['config'] = preg_replace('~\D~', '', (string) $p['config']);
        if (!empty($p['secret'])) $a[$k]['secret'] = trim((string) $p['secret']);   // فاضي = سيب القديم
        if (!empty($p['clear'])) $a[$k] = [];
        update_option(self::APPS, $a, false);
        return self::state();
    }

    /* ---------- الربط الرسمي (OAuth) ---------- */
    static function connect(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        $p = $req->get_json_params() ?: []; $k = (string) ($p['app'] ?? ''); $a = self::apps()[$k] ?? [];
        if ($k === 'snapchat' && empty($p['api'])) {   // Snap بتفتح النشر الأوتوماتيك بموافقة خاصة على التطبيق: لحد ساعتها باقة جاهزة بتتشارك بضغطة من الموبايل
            $u = strtolower(preg_replace('~[^A-Za-z0-9._-]~', '', (string) ($p['name'] ?? ''))); if (strlen($u) < 3) return new WP_Error('bad', 'اكتب يوزر سناب شات صح', ['status' => 400]);
            $c = self::chans(); foreach ($c as $x) if ($x['p'] === 'snapchat' && $x['ext'] === $u) return self::state();
            $c[] = MWC_Snapman::fresh_acc($u);
            self::put_chans($c); return self::state();
        }
        if ($k === 'haraj') {   // حراج مالوش ربط رسمي: قناة يدوية بباقة يومية جاهزة
            $c = self::chans(); $c[] = ['id' => 'haraj-' . wp_generate_password(6, false), 'p' => 'haraj', 'name' => sanitize_text_field((string) ($p['name'] ?? 'حراج')) ?: 'حراج', 'on' => 1, 'folders' => MWC_Status::enabled(), 'used' => [], 'round' => []];
            self::put_chans($c); return self::state();
        }
        if (empty($a['id']) || empty($a['secret'])) return new WP_Error('noapp', 'حط بيانات التطبيق (App ID و Secret) للمنصة دي الأول', ['status' => 400]);
        $state = wp_generate_password(24, false); $ver = wp_generate_password(64, false);
        $S = array_filter((array) get_option('mwc_soc_states', []), function ($x) { return ($x['at'] ?? 0) > time() - 3600; }); $S[$state] = ['app' => $k, 'ver' => $ver, 'at' => time(), 'ws' => self::$ws]; update_option('mwc_soc_states', $S, false);   // option مش transient: أضمن لو كاش الاستضافة مسح الـtransient قبل ما الموافقة ترجع
        $cb = self::redirect($k);
        if ($k === 'meta') $url = 'https://www.facebook.com/' . self::GV . '/dialog/oauth?' . http_build_query(['client_id' => $a['id'], 'redirect_uri' => $cb, 'state' => $state, 'response_type' => 'code']
            + ['auth_type' => 'rerequest']
            + (!empty($a['config']) ? ['config_id' => $a['config'], 'override_default_response_type' => 'true']   // تطبيقات Business: تسجيل دخول فيسبوك للأعمال بيستخدم «تكوين» بدل scope
               : ['scope' => 'pages_show_list,pages_read_engagement,pages_manage_posts,pages_read_user_content,pages_manage_engagement,pages_messaging,instagram_basic,instagram_content_publish,instagram_manage_comments,instagram_manage_messages,business_management']));
        elseif ($k === 'x') $url = 'https://x.com/i/oauth2/authorize?' . http_build_query(['force_login' => 'true', 'response_type' => 'code', 'client_id' => $a['id'], 'redirect_uri' => $cb, 'state' => $state,
            'scope' => 'tweet.read tweet.write users.read media.write offline.access', 'code_challenge' => self::b64u(hash('sha256', $ver, true)), 'code_challenge_method' => 'S256'], '', '&', PHP_QUERY_RFC3986);
        elseif ($k === 'google') $url = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query(['client_id' => $a['id'], 'redirect_uri' => $cb, 'response_type' => 'code', 'state' => $state,
            'scope' => 'openid email https://www.googleapis.com/auth/youtube.upload https://www.googleapis.com/auth/youtube.readonly https://www.googleapis.com/auth/youtube.force-ssl', 'access_type' => 'offline', 'prompt' => 'select_account consent', 'include_granted_scopes' => 'true',
            'code_challenge' => self::b64u(hash('sha256', $ver, true)), 'code_challenge_method' => 'S256']);
        elseif ($k === 'instagram') $url = 'https://www.instagram.com/oauth/authorize?' . http_build_query(['force_reauth' => 'true', 'client_id' => $a['id'], 'redirect_uri' => $cb, 'response_type' => 'code', 'state' => $state,   // دخول بيوزر انستجرام نفسه، من غير صفحة فيسبوك (علي 2026-12-29)
            'scope' => 'instagram_business_basic,instagram_business_content_publish,instagram_business_manage_comments,instagram_business_manage_messages'], '', '&', PHP_QUERY_RFC3986);
        elseif ($k === 'snapchat') $url = MWC_Snapman::url($a, $cb, $state);
        elseif ($k === 'threads') $url = 'https://threads.net/oauth/authorize?' . http_build_query(['client_id' => $a['id'], 'redirect_uri' => $cb, 'scope' => 'threads_basic,threads_content_publish', 'response_type' => 'code', 'state' => $state]);
        else $url = 'https://www.tiktok.com/v2/auth/authorize/?' . http_build_query(['client_key' => $a['id'], 'response_type' => 'code', 'redirect_uri' => $cb, 'state' => $state,
            'scope' => 'user.info.basic,video.publish,video.upload', 'disable_auto_auth' => 1, 'code_challenge' => self::b64u(hash('sha256', $ver, true)), 'code_challenge_method' => 'S256']);
        return ['url' => $url];
    }
    static function b64u($s) { return rtrim(strtr(base64_encode($s), '+/', '-_'), '='); }

    static function callback(WP_REST_Request $req) {
        $k = (string) $req['p']; $st = (string) $req->get_param('state'); $S = (array) get_option('mwc_soc_states', []); $t = ($st && isset($S[$st]) && ($S[$st]['at'] ?? 0) > time() - 3600) ? $S[$st] : false;
        // الموبايل أحيانًا بيفتح رابط الرجوع مرتين (تطبيق المنصة + المتصفح) — المرة التانية ما تبوّظش الربط اللي نجح (علي 2026-12-18)
        $done = (array) get_option('mwc_soc_done', []);
        if (!$t && $st && isset($done[$st])) return self::page('✅ اتربط', 'الحساب اتربط خلاص. ارجع لصفحة النشر ← 🌐 المنصات ودوس 🔄.');
        if (!$t || $t['app'] !== $k) return self::page('❌ الربط ما كملش', 'رابط الموافقة قديم (أكتر من ساعة) أو اتفتح من صفحة ربط قديمة. ارجع لصفحة النشر ← 🌐 المنصات ودوس زرار الإضافة تاني، وكمّل الموافقة من نفس المتصفح.');
        if ($req->get_param('error')) return self::page('❌ المنصة رفضت', esc_html((string) ($req->get_param('error_description') ?: $req->get_param('error')))
            . ($k === 'tiktok' ? '<br><br>تطبيق تيك توك لسه في وضع التجربة (Sandbox): أي حساب تيك توك جديد لازم يتضاف الأول في «Target users» في صفحة المطورين (لحد 10 حسابات)، أو التطبيق ياخد موافقة تيك توك.' : ''));
        self::$ws = (string) ($t['ws'] ?? '');
        $code = (string) $req->get_param('code'); $a = self::apps()[$k] ?? []; $cb = self::redirect($k);
        try {
            if ($k === 'meta') $n = self::meta_link($a, $code, $cb);
            elseif ($k === 'x') $n = self::x_link($a, $code, $cb, $t['ver']);
            elseif ($k === 'google') $n = self::yt_link($a, $code, $cb, $t['ver']);
            elseif ($k === 'threads') $n = self::th_link($a, $code, $cb);
            elseif ($k === 'instagram') $n = self::ig_link($a, $code, $cb);
            elseif ($k === 'snapchat') $n = MWC_Snapman::link($a, $code, $cb);
            else $n = self::tt_link($a, $code, $cb, $t['ver']);
        } catch (Exception $e) { return self::page('❌ الربط ما كملش', esc_html($e->getMessage())); }
        unset($S[$st]); update_option('mwc_soc_states', $S, false); $done[$st] = time(); $done = array_filter($done, function ($x) { return $x > time() - 3600; }); update_option('mwc_soc_done', $done, false);
        self::$more = $k; if (self::$ws !== '') return self::page('✅ اتربط', 'ارجع لصفحة إدارة الحساب ودوس «فحص الربط».');
        return self::page('✅ اتربط', 'اتضاف ' . (int) $n . ' حساب. ارجع لمركز الواتساب ← 🖼️ ← 🌐 المنصات.');
    }
    static function page($h, $msg) {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width"><body style="font-family:system-ui;direction:rtl;text-align:center;padding:40px"><h2>' . esc_html($h) . '</h2><p>' . $msg . '</p>' . (self::$more !== '' ? '<p><a style="display:inline-block;background:#00a884;color:#fff;padding:14px 22px;border-radius:12px;text-decoration:none;font-size:18px" href="' . esc_url(home_url(self::$ws !== '' ? '/esoo/?ws=' . self::$ws : '/publish/?connect=' . self::$more)) . '">➕ ضيف حساب تاني</a></p>' : '') . '<p><a href="' . esc_url(home_url(self::$ws !== '' ? '/esoo/?ws=' . self::$ws : '/wa-center/')) . '">' . (self::$ws !== '' ? 'رجوع لإدارة الحساب' : 'رجوع لمركز الواتساب') . '</a></p><script>try{window.opener&&window.opener.postMessage("mwc-social","*")}catch(e){}</script>';
        exit;
    }
    static $more = '';   // المنصة اللي لسه مربوطة: زرار «ضيف حساب تاني» في صفحة النجاح
    static $src = '';    // الحساب الرئيسي (جيميل / فيسبوك) اللي جاب الحسابات دي
    static function upsert($p, $ext, $name, $auth) {
        if (class_exists('MWC_Esoo') && !MWC_Esoo::route($p, $ext, $name, $auth, self::$ws, self::$pg)) return;   // حساب ESOO عمره ما يدخل قايمة أكسجين
        $c = self::chans(); $found = false;
        foreach ($c as &$x) if ($x['p'] === $p && ($x['ext'] ?? '') === (string) $ext) { $x['name'] = $name; $x['auth'] = $auth; $x['note'] = ''; unset($x['hold']); if (self::$src !== '') $x['src'] = self::$src; $found = true; }
        unset($x);
        if (!$found) $c[] = ['id' => $p . '-' . $ext, 'p' => $p, 'ext' => (string) $ext, 'name' => $name, 'auth' => $auth, 'src' => self::$src, 'added' => time(), 'on' => 1, 'folders' => MWC_Status::enabled(), 'used' => [], 'round' => []];
        self::put_chans($c);
    }

    /* ---------- HTTP ---------- */
    static function http($method, $url, $args = []) {
        $args = array_merge(['method' => $method, 'timeout' => 60], $args);
        $r = wp_remote_request($url, $args);
        if (is_wp_error($r)) throw new Exception($r->get_error_message());
        $code = wp_remote_retrieve_response_code($r); $raw = (string) wp_remote_retrieve_body($r); $b = json_decode($raw, true);
        $err = $code >= 300;
        if (is_array($b) && isset($b['error'])) $err = $err || is_string($b['error']) || (is_array($b['error']) && ($b['error']['code'] ?? 'x') !== 'ok');
        if ($err) {
            $m = $raw;
            if (is_array($b)) {
                if (is_array($b['error'] ?? null)) $m = (string) ($b['error']['message'] ?? $b['error']['code'] ?? $raw);
                elseif (isset($b['error_description'])) $m = (string) $b['error_description'];
                elseif (isset($b['detail'])) $m = (string) $b['detail'];
                elseif (isset($b['title'])) $m = (string) $b['title'];
                elseif (is_string($b['error'] ?? null)) $m = $b['error'];
            }
            throw new Exception('HTTP ' . $code . ': ' . mb_substr($m, 0, 220));
        }
        return is_array($b) ? $b : [];
    }

    /* ---------- Meta: فيسبوك + انستجرام ---------- */
    static function meta_link($a, $code, $cb) {
        $g = 'https://graph.facebook.com/' . self::GV;
        $t = self::http('GET', $g . '/oauth/access_token?' . http_build_query(['client_id' => $a['id'], 'client_secret' => $a['secret'], 'redirect_uri' => $cb, 'code' => $code]));
        $l = self::http('GET', $g . '/oauth/access_token?' . http_build_query(['grant_type' => 'fb_exchange_token', 'client_id' => $a['id'], 'client_secret' => $a['secret'], 'fb_exchange_token' => $t['access_token']]));
        try { $me = self::http('GET', $g . '/me?' . http_build_query(['fields' => 'name', 'access_token' => $l['access_token']])); self::$src = 'فيسبوك: ' . ($me['name'] ?? ''); } catch (Exception $e) { self::$src = 'فيسبوك'; }
        $n = 0; $all = []; $aft = '';
        for ($i = 0; $i < 6; $i++) {   // كل الصفحات مهما كان عددها، مش أول 50 بس
            $pg = self::http('GET', $g . '/me/accounts?' . http_build_query(array_filter(['fields' => 'id,name,access_token,instagram_business_account{id,username}', 'limit' => 50, 'after' => $aft, 'access_token' => $l['access_token']])));
            $all = array_merge($all, (array) ($pg['data'] ?? [])); $aft = empty($pg['paging']['next']) ? '' : (string) ($pg['paging']['cursors']['after'] ?? ''); if ($aft === '') break;
        }
        foreach ($all as $p) {
            self::$pg = (string) $p['id']; self::upsert('facebook', $p['id'], $p['name'], ['token' => $p['access_token']]); $n++;
            if (!empty($p['instagram_business_account']['id'])) { $ig = $p['instagram_business_account']; self::upsert('instagram', $ig['id'], '@' . ($ig['username'] ?? $ig['id']), ['token' => $p['access_token']]); $n++; }
        }
        if (!$n) throw new Exception('مفيش صفحات فيسبوك اتسمح بيها. وانت بتوافق، اختار الصفحة (والحساب الانستجرام المربوط بيها).');
        return $n;
    }
    static function fb_post($c, $url, $cap) {
        // الصورة بتترفع نفسها لفيسبوك بدل ما فيسبوك ييجي يجيبها من الموقع: الاستضافة كانت بترد عليه «429 كتير» فالبوست يفشل (2026-12-20)
        $file = self::url_file($url);
        if ($file) {
            $bd = 'mwc' . wp_generate_password(16, false); $mime = wp_check_filetype($file)['type'] ?: 'image/jpeg'; $body = '';
            foreach (['message' => $cap, 'access_token' => $c['auth']['token']] as $k => $v) $body .= "--$bd\r\nContent-Disposition: form-data; name=\"$k\"\r\n\r\n$v\r\n";
            $body .= "--$bd\r\nContent-Disposition: form-data; name=\"source\"; filename=\"" . basename($file) . "\"\r\nContent-Type: $mime\r\n\r\n" . file_get_contents($file) . "\r\n--$bd--\r\n";
            $r = self::http('POST', 'https://graph.facebook.com/' . self::GV . '/' . $c['ext'] . '/photos', ['headers' => ['Content-Type' => 'multipart/form-data; boundary=' . $bd], 'body' => $body]);
            return $r['post_id'] ?? $r['id'] ?? 'ok';
        }
        $r = self::http('POST', 'https://graph.facebook.com/' . self::GV . '/' . $c['ext'] . '/photos', ['body' => ['url' => $url, 'message' => $cap, 'access_token' => $c['auth']['token']]]);
        return $r['post_id'] ?? $r['id'] ?? 'ok';
    }
    /** رابط ملف في مكتبة الحالات ← مساره على السيرفر (لو موجود) */
    static function url_file($url) {
        $b = MWC_Status::base(); if (class_exists('MWC_Esoo')) foreach (MWC_Esoo::wss() as $w) { $x = MWC_Esoo::on($w, function () { return MWC_Esoo::base(); }); if (strpos($url, $x['url'] . '/') === 0) $b = $x; }
        if (strpos($url, $b['url'] . '/') !== 0) return '';
        $rel = rawurldecode(substr($url, strlen($b['url']) + 1)); if (strpos($rel, '..') !== false) return '';
        $f = $b['dir'] . '/' . $rel; return is_file($f) ? $f : '';
    }
    /** حساب انستجرام مربوط بيوزره مباشرة (Instagram Login) من غير صفحة فيسبوك: ليه سيرفر لوحده */
    static function direct($c) { return ($c['p'] ?? '') === 'instagram' && !empty($c['auth']['ig']); }
    static function gc($c, $path) { return self::direct($c) ? 'https://graph.instagram.com/' . self::GV . '/' . $path : self::g($path); }
    static function ig_link($a, $code, $cb) {
        $t = self::http('POST', 'https://api.instagram.com/oauth/access_token', ['body' => ['client_id' => $a['id'], 'client_secret' => $a['secret'], 'grant_type' => 'authorization_code', 'redirect_uri' => $cb, 'code' => preg_replace('~#_$~', '', $code)]]);
        if (isset($t['data'][0])) $t = $t['data'][0]; if (empty($t['access_token'])) throw new Exception('انستجرام ما رجعش تصريح. جرّب تاني.');
        if (!empty($t['permissions']) && strpos(implode(',', (array) $t['permissions']), 'content_publish') === false) throw new Exception('لازم توافق على صلاحية النشر وانت بتربط الحساب.');
        $l = self::http('GET', 'https://graph.instagram.com/access_token?' . http_build_query(['grant_type' => 'ig_exchange_token', 'client_secret' => $a['secret'], 'access_token' => $t['access_token']]));
        $tok = $l['access_token'] ?? $t['access_token'];
        $me = self::http('GET', 'https://graph.instagram.com/' . self::GV . '/me?' . http_build_query(['fields' => 'user_id,username', 'access_token' => $tok])); if (isset($me['data'][0])) $me = $me['data'][0];
        $id = (string) ($me['user_id'] ?? $t['user_id'] ?? ''); if ($id === '') throw new Exception('انستجرام ما رجعش رقم الحساب. لازم الحساب يكون احترافي (Business أو Creator).');
        self::$src = 'انستجرام مباشر'; self::$pg = ''; self::upsert('instagram', $id, '@' . ($me['username'] ?? $id), ['token' => $tok, 'ig' => 1, 'exp' => time() + (int) ($l['expires_in'] ?? 3600)]);
        return 1;
    }
    /** تصريح انستجرام المباشر 60 يوم وبيتجدد لوحده قبلها بعشر أيام */
    static function ig_fresh(&$c) {
        if (!self::direct($c) || ($c['auth']['exp'] ?? 0) > time() + 10 * DAY_IN_SECONDS) return;
        if (($c['auth']['exp'] ?? 0) < time()) throw new Exception('ربط انستجرام انتهى. اربطه تاني.');
        try { $r = self::http('GET', 'https://graph.instagram.com/refresh_access_token?' . http_build_query(['grant_type' => 'ig_refresh_token', 'access_token' => $c['auth']['token']])); }
        catch (Exception $e) { return; }   // لسه صالح: يتجرب المرة الجاية
        if (!empty($r['access_token'])) $c['auth'] = ['token' => $r['access_token'], 'ig' => 1, 'exp' => time() + (int) ($r['expires_in'] ?? 5184000)];
    }
    /** الحساب الجديد بيتسخّن: تلت المعدل أول 3 أيام، وتلتينه لحد أسبوع، عشان المنصة ما تعتبروش سبام */
    static function warm($c, $n) { $n = (int) $n; $d = time() - (int) ($c['added'] ?? 0); if (empty($c['added']) || $n < 2) return $n; return $d < 3 * DAY_IN_SECONDS ? (int) ceil($n / 3) : ($d < 7 * DAY_IN_SECONDS ? (int) ceil($n * 2 / 3) : $n); }
    static function warm_left($c) { $e = (int) ($c['added'] ?? 0) + 7 * DAY_IN_SECONDS; return !empty($c['added']) && $e > time() ? (int) ceil(($e - time()) / DAY_IN_SECONDS) : 0; }
    /** الحساب الرئيسي اللي موزّع على الحساب ده */
    static function src_of($c) { if (!empty($c['src'])) return (string) $c['src']; return ['facebook' => 'فيسبوك', 'instagram' => 'فيسبوك', 'youtube' => 'Gmail'][$c['p']] ?? (self::P[$c['p']] ?? $c['p']); }
    /** تحكم في كل الحسابات اللي تحت حساب رئيسي واحد مرة واحدة */
    static function group_save(WP_REST_Request $req) {
        if ($e = self::guard()) return $e; $p = $req->get_json_params() ?: []; $s = (string) ($p['src'] ?? ''); if ($s === '') return new WP_Error('bad', 'اختار الحساب الرئيسي', ['status' => 400]);
        $c = self::chans(); foreach ($c as &$x) if (self::src_of($x) === $s) { if (isset($p['on'])) $x['on'] = (int) !empty($p['on']); if (isset($p['per_day'])) $x['per_day'] = max(0, min(48, (int) $p['per_day'])); } unset($x);
        self::put_chans($c); return self::state();
    }
    static function ig_post(&$c, $url, $cap) {
        self::ig_fresh($c); $g = self::gc($c, $c['ext']);
        $m = self::http('POST', $g . '/media', ['body' => ['image_url' => $url, 'caption' => $cap, 'access_token' => $c['auth']['token']]]);
        for ($i = 0; $i < 6; $i++) {   // الصورة بتتجهز عندهم الأول
            $s = self::http('GET', self::gc($c, $m['id']) . '?' . http_build_query(['fields' => 'status_code', 'access_token' => $c['auth']['token']]));
            if (($s['status_code'] ?? '') === 'FINISHED') break;
            if (($s['status_code'] ?? '') === 'ERROR') throw new Exception('انستجرام رفض الصورة');
            sleep(3);
        }
        $p = self::http('POST', $g . '/media_publish', ['body' => ['creation_id' => $m['id'], 'access_token' => $c['auth']['token']]]);
        return $p['id'] ?? 'ok';
    }

    /* ---------- X ---------- */
    static function x_token($a, $body) {
        return self::http('POST', 'https://api.x.com/2/oauth2/token', ['headers' => ['Authorization' => 'Basic ' . base64_encode($a['id'] . ':' . $a['secret']), 'Content-Type' => 'application/x-www-form-urlencoded'], 'body' => $body]);
    }
    /* ---------- ثريدز (Threads من ميتا، علي 2026-12-20) ---------- */
    static function th_link($a, $code, $cb) {
        $t = self::http('POST', 'https://graph.threads.net/oauth/access_token', ['body' => ['client_id' => $a['id'], 'client_secret' => $a['secret'], 'grant_type' => 'authorization_code', 'redirect_uri' => $cb, 'code' => $code]]);
        // التوكن القصير (ساعة) بيتبدّل بتوكن 60 يوم، وبيتجدد لوحده قبل ما يخلص
        $l = self::http('GET', 'https://graph.threads.net/access_token?' . http_build_query(['grant_type' => 'th_exchange_token', 'client_secret' => $a['secret'], 'access_token' => $t['access_token']]));
        $tok = $l['access_token'] ?? $t['access_token'];
        $me = self::http('GET', 'https://graph.threads.net/v1.0/me?' . http_build_query(['fields' => 'id,username', 'access_token' => $tok]));
        self::upsert('threads', (string) ($me['id'] ?? $t['user_id']), '@' . ($me['username'] ?? 'threads'), ['token' => $tok, 'exp' => time() + (int) ($l['expires_in'] ?? 3600)]);
        return 1;
    }
    static function th_fresh(&$c) {
        if (($c['auth']['exp'] ?? 0) > time() + 7 * DAY_IN_SECONDS) return;
        if (($c['auth']['exp'] ?? 0) < time()) throw new Exception('ربط ثريدز انتهى — اربطه تاني');
        $r = self::http('GET', 'https://graph.threads.net/refresh_access_token?' . http_build_query(['grant_type' => 'th_refresh_token', 'access_token' => $c['auth']['token']]));
        $c['auth'] = ['token' => $r['access_token'], 'exp' => time() + (int) ($r['expires_in'] ?? 5184000)];
    }
    /** صورة أو فيديو: بيتعمل «حاوية»، نستنى لحد ما ثريدز يجهزها، وبعدين ننشرها */
    static function th_media(&$c, $it, $url, $cap, $vid) {
        self::th_fresh($c); $g = 'https://graph.threads.net/v1.0/'; $tok = $c['auth']['token'];
        $cid = (string) ($it['th_id'] ?? '');
        if ($cid === '') {
            $b = ['media_type' => $vid ? 'VIDEO' : 'IMAGE', 'text' => mb_substr($cap, 0, 500), 'access_token' => $tok]; $b[$vid ? 'video_url' : 'image_url'] = $url;
            $m = self::http('POST', $g . $c['ext'] . '/threads', ['body' => $b]); $cid = (string) ($m['id'] ?? '');
            if ($cid === '') throw new Exception('ثريدز ما رجعش رقم البوست');
        }
        $s = self::http('GET', $g . $cid . '?' . http_build_query(['fields' => 'status,error_message', 'access_token' => $tok]));
        $st = (string) ($s['status'] ?? '');
        if ($st === 'ERROR' || $st === 'EXPIRED') throw new Exception('ثريدز رفض الملف: ' . (string) ($s['error_message'] ?? $st));
        if ($st !== 'FINISHED') throw new MWC_Later(['th_id' => $cid], $vid ? 60 : 30);
        $p = self::http('POST', $g . $c['ext'] . '/threads_publish', ['body' => ['creation_id' => $cid, 'access_token' => $tok]]);
        return $p['id'] ?? 'ok';
    }
    static function x_link($a, $code, $cb, $ver) {
        $t = self::x_token($a, ['grant_type' => 'authorization_code', 'code' => $code, 'redirect_uri' => $cb, 'code_verifier' => $ver, 'client_id' => $a['id']]);
        $me = self::http('GET', 'https://api.x.com/2/users/me', ['headers' => ['Authorization' => 'Bearer ' . $t['access_token']]]);
        self::upsert('x', $me['data']['id'], '@' . $me['data']['username'], ['token' => $t['access_token'], 'refresh' => $t['refresh_token'] ?? '', 'exp' => time() + (int) ($t['expires_in'] ?? 7200) - 120]);
        return 1;
    }
    static function x_fresh(&$c) {
        if (($c['auth']['exp'] ?? 0) > time()) return;
        $a = self::apps()['x'] ?? []; if (empty($c['auth']['refresh'])) throw new Exception('الربط انتهى — اربط X تاني');
        $t = self::x_token($a, ['grant_type' => 'refresh_token', 'refresh_token' => $c['auth']['refresh'], 'client_id' => $a['id']]);
        $c['auth'] = ['token' => $t['access_token'], 'refresh' => $t['refresh_token'] ?? $c['auth']['refresh'], 'exp' => time() + (int) ($t['expires_in'] ?? 7200) - 120];
    }
    static function x_post(&$c, $file, $cap) {
        self::x_fresh($c);
        $bd = 'mwc' . wp_generate_password(16, false); $mime = wp_check_filetype($file)['type'] ?: 'image/jpeg';
        $body = "--$bd\r\nContent-Disposition: form-data; name=\"media_category\"\r\n\r\ntweet_image\r\n--$bd\r\nContent-Disposition: form-data; name=\"media\"; filename=\"" . basename($file) . "\"\r\nContent-Type: $mime\r\n\r\n" . file_get_contents($file) . "\r\n--$bd--\r\n";
        $m = self::http('POST', 'https://api.x.com/2/media/upload', ['headers' => ['Authorization' => 'Bearer ' . $c['auth']['token'], 'Content-Type' => 'multipart/form-data; boundary=' . $bd], 'body' => $body]);
        $mid = $m['data']['id'] ?? $m['media_id_string'] ?? ''; if (!$mid) throw new Exception('X ما رجعش رقم الصورة');
        $txt = mb_substr(preg_replace('~https?://\S+~u', '', $cap), 0, 270);   // من غير روابط: البوست اللي فيه رابط أغلى بكتير على X
        $t = self::http('POST', 'https://api.x.com/2/tweets', ['headers' => ['Authorization' => 'Bearer ' . $c['auth']['token'], 'Content-Type' => 'application/json'], 'body' => wp_json_encode(['text' => $txt, 'media' => ['media_ids' => [(string) $mid]]])]);
        return $t['data']['id'] ?? 'ok';
    }

    /* ---------- تيك توك ---------- */
    static function tt_token($body) {
        return self::http('POST', 'https://open.tiktokapis.com/v2/oauth/token/', ['headers' => ['Content-Type' => 'application/x-www-form-urlencoded'], 'body' => $body]);
    }
    static function tt_link($a, $code, $cb, $ver) {
        $t = self::tt_token(['client_key' => $a['id'], 'client_secret' => $a['secret'], 'code' => $code, 'grant_type' => 'authorization_code', 'redirect_uri' => $cb, 'code_verifier' => $ver]);
        $name = $t['open_id'];
        try { $u = self::http('GET', 'https://open.tiktokapis.com/v2/user/info/?fields=open_id,display_name', ['headers' => ['Authorization' => 'Bearer ' . $t['access_token']]]); $name = $u['data']['user']['display_name'] ?? $name; } catch (Exception $e) {}
        self::upsert('tiktok', $t['open_id'], $name, ['token' => $t['access_token'], 'refresh' => $t['refresh_token'], 'exp' => time() + (int) $t['expires_in'] - 300]);
        return 1;
    }
    static function tt_post(&$c, $url, $cap) {
        if (($c['auth']['exp'] ?? 0) < time()) {
            $a = self::apps()['tiktok'] ?? [];
            $t = self::tt_token(['client_key' => $a['id'], 'client_secret' => $a['secret'], 'grant_type' => 'refresh_token', 'refresh_token' => $c['auth']['refresh']]);
            $c['auth'] = ['token' => $t['access_token'], 'refresh' => $t['refresh_token'] ?? $c['auth']['refresh'], 'exp' => time() + (int) $t['expires_in'] - 300];
        }
        $h = ['Authorization' => 'Bearer ' . $c['auth']['token'], 'Content-Type' => 'application/json; charset=UTF-8'];
        if (($c['tt_mode'] ?? '') === 'inbox') return self::tt_inbox($c, $h, $url, $cap, false);
        $ci = self::http('POST', 'https://open.tiktokapis.com/v2/post/publish/creator_info/query/', ['headers' => $h, 'body' => '{}']);
        $opts = (array) ($ci['data']['privacy_level_options'] ?? []);
        $priv = in_array('PUBLIC_TO_EVERYONE', $opts, true) ? 'PUBLIC_TO_EVERYONE' : ($opts[0] ?? 'SELF_ONLY');
        try { $r = self::http('POST', 'https://open.tiktokapis.com/v2/post/publish/content/init/', ['headers' => $h, 'body' => wp_json_encode([
            'post_info' => ['title' => mb_substr($cap, 0, 85), 'description' => mb_substr($cap, 0, 2000), 'privacy_level' => $priv, 'auto_add_music' => true],
            'source_info' => ['source' => 'PULL_FROM_URL', 'photo_cover_index' => 0, 'photo_images' => [$url]], 'post_mode' => 'DIRECT_POST', 'media_type' => 'PHOTO'])]); }
        catch (Exception $e) { if (!self::tt_unaudited($e)) throw $e; $c['tt_mode'] = 'inbox'; return self::tt_inbox($c, $h, $url, $cap, false); }
        if ($priv !== 'PUBLIC_TO_EVERYONE') $c['note'] = 'تيك توك بينشر «لصاحب الحساب بس» لحد ما التطبيق ياخد موافقة تيك توك (audit).';
        return $r['data']['publish_id'] ?? 'ok';
    }

    /* ---------- يوتيوب (Shorts): الصورة بتتحول لفيديو قصير على الـVPS، وبعدين بيترفع من هنا ---------- */
    static function g_token($body) {
        return self::http('POST', 'https://oauth2.googleapis.com/token', ['headers' => ['Content-Type' => 'application/x-www-form-urlencoded'], 'body' => $body]);
    }
    static function yt_link($a, $code, $cb, $ver) {
        $t = self::g_token(['code' => $code, 'client_id' => $a['id'], 'client_secret' => $a['secret'], 'redirect_uri' => $cb, 'grant_type' => 'authorization_code', 'code_verifier' => $ver]);
        $ch = self::http('GET', 'https://www.googleapis.com/youtube/v3/channels?part=snippet&mine=true', ['headers' => ['Authorization' => 'Bearer ' . $t['access_token']]]);
        $n = 0; $em = json_decode((string) base64_decode(strtr(explode('.', (string) ($t['id_token'] ?? ''))[1] ?? '', '-_', '+/')), true); self::$src = 'Gmail: ' . (is_array($em) && !empty($em['email']) ? $em['email'] : 'يوتيوب');
        foreach ((array) ($ch['items'] ?? []) as $c) { delete_transient('mwc_cm_yt_' . md5('youtube-' . $c['id'])); self::upsert('youtube', $c['id'], $c['snippet']['title'] ?? $c['id'], ['token' => $t['access_token'], 'refresh' => $t['refresh_token'] ?? '', 'exp' => time() + (int) ($t['expires_in'] ?? 3600) - 120]); $n++; }
        if (!$n) throw new Exception('الحساب ده مالوش قناة يوتيوب — اعمل قناة الأول');
        return $n;
    }
    static function vid_id($f, $n) { return substr(sha1($f . '/' . $n), 0, 16); }
    static function vid_url($id) { $u = wp_upload_dir(); return rtrim($u['baseurl'], '/') . '/mwc-status-video/' . $id . '.mp4'; }
    static function vid_path($id) { $u = wp_upload_dir(); return rtrim($u['basedir'], '/') . '/mwc-status-video/' . $id . '.mp4'; }
    static function vid_need($f, $n) {
        $id = self::vid_id($f, $n); if (is_file(self::vid_path($id))) return $id;
        $j = get_option(self::VID, []); $j = is_array($j) ? $j : [];
        if (empty($j[$id])) { $j[$id] = ['f' => $f, 'n' => $n, 'url' => MWC_Status::base()['url'] . '/' . $f . '/' . rawurlencode($n), 'urls' => self::slides($f, $n), 'at' => time()]; update_option(self::VID, $j, false); }
        return null;
    }
    /** فيديو يوتيوب المصنوع = أكتر من صورة (علي 2026-12-21): الصورة الأساسية + 3 من نفس الفولدر (بالدور) + صورة من «أكسجين العامة» في الآخر */
    static function slides($f, $n) {
        $b = MWC_Status::base()['url']; $u = function ($ff, $nn) use ($b) { return $b . '/' . $ff . '/' . rawurlencode($nn); };
        $out = [$u($f, $n)]; $L = array_values(array_diff(array_column(self::lib($f), 'name'), [$n]));
        if ($L) { $s = crc32($n); for ($i = 0; $i < min(3, count($L)); $i++) $out[] = $u($f, $L[($s + $i * 7) % count($L)]); }
        if ($f !== 'brand' && ($B = array_column(self::lib('brand'), 'name'))) $out[] = $u('brand', $B[crc32($n . 'b') % count($B)]);
        return array_values(array_unique($out));
    }
    static function key_ok(WP_REST_Request $req) { $k = (string) get_option('mwc_render_key', ''); return $k !== '' && hash_equals($k, (string) ($req->get_param('key') ?: $req->get_header('x-render-key'))); }
    /** كاش LiteSpeed كان بيخزن ردود REST: السيرفر كان بياخد قايمة شغل فاضية قديمة (2026-12-21) */
    static function nocache() { do_action('litespeed_control_set_nocache', 'mwc jobs'); if (!headers_sent()) { nocache_headers(); header('X-LiteSpeed-Cache-Control: no-cache'); } }
    static function render_jobs(WP_REST_Request $req) {
        if (!self::key_ok($req)) return new WP_Error('forbidden', 'مفتاح غلط', ['status' => 403]);
        self::nocache();
        if (class_exists('MWC_Audio') && MWC_Audio::warming()) return ['jobs' => []];   // استنى الأناشيد الجديدة بدل ما نعمل فيديو صامت
        $all = (array) get_option(self::VID, []); $d = MWC_Status::base()['dir']; $out = []; $keep = [];
        foreach ($all as $id => $j) { if (!is_file(!empty($j['path']) ? $j['path'] : $d . '/' . $j['f'] . '/' . $j['n']) || ($j['at'] ?? 0) < time() - 3 * 86400) continue; $keep[$id] = $j; $out[] = ['id' => $id, 'url' => $j['url'], 'urls' => $j['urls'] ?? [$j['url']], 'audio' => class_exists('MWC_Audio') ? MWC_Audio::pick($j['n']) : '']; }   // صورة اتنقلت أو اتشالت = الطلب يتلغي
        if (count($keep) !== count($all)) update_option(self::VID, $keep, false);
        return ['jobs' => array_slice($out, 0, 10)];
    }
    static function render_done(WP_REST_Request $req) {
        if (!self::key_ok($req)) return new WP_Error('forbidden', 'مفتاح غلط', ['status' => 403]);
        $p = $req->get_json_params() ?: []; $id = preg_replace('~[^a-f0-9]~', '', (string) ($p['id'] ?? ''));
        $j = (array) get_option(self::VID, []); if (!$id || empty($j[$id])) return new WP_Error('bad', 'job غير معروف', ['status' => 404]);
        $bin = base64_decode((string) ($p['data'] ?? ''), true); if (!$bin || strlen($bin) < 1000 || substr($bin, 4, 4) !== 'ftyp') return new WP_Error('bad', 'فيديو غير صالح', ['status' => 400]);
        wp_mkdir_p(dirname(self::vid_path($id))); file_put_contents(self::vid_path($id), $bin);
        unset($j[$id]); update_option(self::VID, $j, false);
        return ['ok' => 1];
    }
    static function yt_post(&$c, $f, $n, $cap) {
        $id = self::vid_need($f, $n); if (!$id) return null;   // لسه بيتعمل فيديو
        if (($c['auth']['exp'] ?? 0) < time()) {
            $a = self::apps()['google'] ?? []; if (empty($c['auth']['refresh'])) throw new Exception('الربط انتهى — اربط يوتيوب تاني');
            $t = self::g_token(['client_id' => $a['id'], 'client_secret' => $a['secret'], 'refresh_token' => $c['auth']['refresh'], 'grant_type' => 'refresh_token']);
            $c['auth']['token'] = $t['access_token']; $c['auth']['exp'] = time() + (int) ($t['expires_in'] ?? 3600) - 120;
        }
        return self::yt_upload($c, self::vid_path($id), $cap, 'video/mp4', false);
    }
    static function yt_upload(&$c, $file, $cap, $mime = 'video/mp4', $fresh = true) {
        if ($fresh && ($c['auth']['exp'] ?? 0) < time()) {
            $a = self::apps()['google'] ?? []; if (empty($c['auth']['refresh'])) throw new Exception('الربط انتهى — اربط يوتيوب تاني');
            $t = self::g_token(['client_id' => $a['id'], 'client_secret' => $a['secret'], 'refresh_token' => $c['auth']['refresh'], 'grant_type' => 'refresh_token']);
            $c['auth']['token'] = $t['access_token']; $c['auth']['exp'] = time() + (int) ($t['expires_in'] ?? 3600) - 120;
        }
        $len = filesize($file);
        // العنوان = أول سطرين كلام بس (من غير فواصل ━ ولا إيموجي زيادة) + المدينة، عشان بحث يوتيوب
        $hl = trim(preg_replace('~\s+~u', ' ', preg_replace('~https?://\S+|#[^\s#]+|[\x{2190}-\x{2BFF}\x{FE0F}\x{1F000}-\x{1FAFF}]~u', '', explode('━', $cap)[0])));
        $ck = class_exists('MWC_Titles') ? MWC_Titles::of_cap($cap) : ''; if ($ck !== '') self::$kw = $ck;
        $Y = self::yt_meta($hl, self::$topic, $c['id'] . '|' . $file . '|' . $cap, self::$kw);
        $meta = ['snippet' => ['title' => $Y['title'], 'description' => $Y['kw'] . "\n\n" . $cap . "\n\n🖼️ أعمالنا: " . home_url('/oxygen-gallery/'), 'tags' => $Y['tags'], 'categoryId' => '26', 'defaultLanguage' => 'ar', 'defaultAudioLanguage' => 'ar'], 'status' => ['privacyStatus' => 'public', 'selfDeclaredMadeForKids' => false]];
        $r = wp_remote_post('https://www.googleapis.com/upload/youtube/v3/videos?uploadType=resumable&part=snippet,status', ['timeout' => 60, 'headers' => ['Authorization' => 'Bearer ' . $c['auth']['token'],
            'Content-Type' => 'application/json; charset=UTF-8', 'X-Upload-Content-Type' => $mime, 'X-Upload-Content-Length' => (string) $len], 'body' => wp_json_encode($meta)]);
        if (is_wp_error($r)) throw new Exception($r->get_error_message());
        $loc = wp_remote_retrieve_header($r, 'location');
        if (!$loc) { $b = json_decode(wp_remote_retrieve_body($r), true); throw new Exception('HTTP ' . wp_remote_retrieve_response_code($r) . ': ' . mb_substr((string) ($b['error']['message'] ?? wp_remote_retrieve_body($r)), 0, 200)); }
        $v = self::http('PUT', $loc, ['timeout' => 280, 'headers' => ['Authorization' => 'Bearer ' . $c['auth']['token'], 'Content-Type' => $mime], 'body' => file_get_contents($file)]);
        if (($v['status']['privacyStatus'] ?? '') !== 'public') $c['note'] = 'يوتيوب بينزل الفيديو «خاص» لحد ما جوجل يراجع التطبيق (YouTube API audit).';
        if (!empty($v['id'])) { $T = get_option('mwc_yt_titles', []); $T = is_array($T) ? $T : []; $T[$v['id']] = trim(str_replace('#Shorts', '', $Y['title'])); update_option('mwc_yt_titles', array_slice($T, -500, null, true), false); }
        return $v['id'] ?? 'ok';
    }
    /** عنوان وكلمات يوتيوب (2026-12-22): الناس بتبحث «الخدمة + الحي + المدينة» ← ده أول العنوان، وبعده جملة التصميم */
    static function yt_meta($hl, $topic, $seed, $own = '') {
        $KW = class_exists('MWC_Design') ? MWC_Design::KW : ['brand' => ['شركة صيانة مكيفات']]; $L = $KW[$topic] ?? $KW['brand']; $h = crc32((string) $seed);
        $k = $own !== '' ? $own : $L[intdiv($h, 5) % count($L)];
        $loc = (class_exists('MWC_Titles') ? MWC_Titles::$loc : '') ?: MWC_PostLib::area($seed, 52 - mb_strlen($k));
        $kw = $k . ' ' . $loc; $hk = class_exists('MWC_Titles') ? MWC_Titles::$hook : ''; $q = $hk !== '' ? MWC_Titles::$q : ''; $room = 90 - mb_strlen($kw) - 3; $t = trim((string) preg_replace('~^[\s\-|—.،]+|[\s\-|—.،]+$~u', '', $hl));
        if (mb_strlen($t) > $room) { $t = mb_substr($t, 0, $room); $sp = mb_strrpos($t, ' '); if ($sp > 12) $t = mb_substr($t, 0, $sp); }
        $tags = []; $n = 0; foreach (array_merge(array_filter([$k . ' مكة', $k . ' جدة', $q, $k . ' مكة وجدة']), array_map(function ($x, $i) { return $x . ($i % 2 ? ' جدة' : ' مكة'); }, $sp = MWC_PostLib::seeded_pick(MWC_PostLib::SPEC, $seed . 'sp', 12), array_keys($sp)), ['أكسجين للصيانة', 'فني مكيفات مكة', 'فني مكيفات جدة']) as $x) { $n += mb_strlen($x) + 3; if ($n > 420) break; $tags[$x] = $x; }
        return ['title' => (class_exists('MWC_Titles') ? MWC_Titles::join($hk !== '' ? $hk : $t, $kw, 90) : $kw . ($t !== '' ? ' | ' . $t : '')) . ' #Shorts', 'kw' => $kw . ' — أكسجين للصيانة' . ($q !== '' ? "\n🔎 " . $q : ''), 'tags' => array_values($tags)];
    }

    /* ---------- 🎬 فيديو / ريلز / ستوري (علي 2026-12-17): كل حاجة بتتنشر بوست وستوري وريلز في نفس الوقت ---------- */
    /** بيرجّع رقم النشر، أو false لو المنصة مالهاش النوع ده، أو بيرمي MWC_Later لو المنصة لسه بتجهز */
    static function media(&$c, $it, $file, $url, $cap, $vid, $fmt) {
        $p = $c['p'];
        if ($p === 'facebook') return $vid ? ($fmt === 'story' ? self::fb_vstory($c, $url) : self::fb_reel($c, $url, $cap)) : ($fmt === 'story' ? self::fb_pstory($c, $url) : self::fb_post($c, $url, $cap));
        if ($p === 'threads') return $fmt === 'story' ? false : self::th_media($c, $it, $url, $cap, $vid);   // ثريدز مالوش ستوري
        if ($p === 'instagram') return self::ig_media($c, $it, $url, $cap, $vid ? ($fmt === 'story' ? 'STORIES' : 'REELS') : ($fmt === 'story' ? 'STORIES' : 'IMAGE'), $vid);
        if (!$vid || $fmt === 'story') return false;   // تيك توك ويوتيوب وحراج مالهمش ستوري من بره
        if ($p === 'tiktok') return self::tt_video($c, $url, $cap);
        if ($p === 'youtube') return self::yt_upload($c, $file, $cap, strtolower(pathinfo($file, PATHINFO_EXTENSION)) === 'mov' ? 'video/quicktime' : 'video/mp4');
        if ($p === 'haraj' || $p === 'snapchat') { self::pack($c, $it['f'], $it['n'], $url, $cap); return 'باقة جاهزة'; }
        return false;   // X: الفيديو لسه مش مفعّل
    }
    static function g($path) { return 'https://graph.facebook.com/' . self::GV . '/' . $path; }
    /** فيسبوك: رفع فيديو من رابط على سيرفر فيسبوك للفيديو (rupload) */
    static function rupload($c, $vid_id, $url) {
        // الفيديو بيترفع نفسه (بايتات) بدل ما فيسبوك ييجي يجيبه: الاستضافة كانت بترد عليه 429 (2026-12-20)
        $f = self::url_file($url); $sz = $f ? (int) filesize($f) : 0;
        if ($f && $sz > 0 && $sz <= 80 * MB_IN_BYTES) {
            self::http('POST', 'https://rupload.facebook.com/video-upload/' . self::GV . '/' . $vid_id, ['timeout' => 160, 'headers' => ['Authorization' => 'OAuth ' . $c['auth']['token'], 'offset' => '0', 'file_size' => (string) $sz, 'Content-Type' => 'application/octet-stream'], 'body' => file_get_contents($f)]);
            return;
        }
        self::http('POST', 'https://rupload.facebook.com/video-upload/' . self::GV . '/' . $vid_id, ['timeout' => 120, 'headers' => ['Authorization' => 'OAuth ' . $c['auth']['token'], 'file_url' => $url]]);
    }
    static function fb_reel($c, $url, $cap) {
        $t = $c['auth']['token'];
        $lf = self::url_file($url); if ($lf && class_exists('MWC_Comp') && MWC_Comp::is(MWC_Status::meta_of(MWC_Status::VF, basename($lf))['story'] ?? '')) {   // التجميعة أطول من 90 ثانية: فيديو صفحة عادي مش ريلز
            $r = self::http('POST', self::g($c['ext'] . '/videos'), ['timeout' => 120, 'body' => ['file_url' => $url, 'description' => $cap, 'access_token' => $t]]); return $r['id'] ?? '';
        }
        $s = self::http('POST', self::g($c['ext'] . '/video_reels'), ['body' => ['upload_phase' => 'start', 'access_token' => $t]]);
        self::rupload($c, $s['video_id'], $url);
        self::http('POST', self::g($c['ext'] . '/video_reels'), ['body' => ['upload_phase' => 'finish', 'video_id' => $s['video_id'], 'video_state' => 'PUBLISHED', 'description' => $cap, 'access_token' => $t]]);
        return $s['video_id'];
    }
    static function fb_vstory($c, $url) {
        $t = $c['auth']['token'];
        $s = self::http('POST', self::g($c['ext'] . '/video_stories'), ['body' => ['upload_phase' => 'start', 'access_token' => $t]]);
        self::rupload($c, $s['video_id'], $url);
        $r = self::http('POST', self::g($c['ext'] . '/video_stories'), ['body' => ['upload_phase' => 'finish', 'video_id' => $s['video_id'], 'access_token' => $t]]);
        return $r['post_id'] ?? $s['video_id'];
    }
    static function fb_pstory($c, $url) {
        $t = $c['auth']['token'];
        $ph = self::http('POST', self::g($c['ext'] . '/photos'), ['body' => ['url' => $url, 'published' => 'false', 'access_token' => $t]]);
        $r = self::http('POST', self::g($c['ext'] . '/photo_stories'), ['body' => ['photo_id' => $ph['id'], 'access_token' => $t]]);
        return $r['post_id'] ?? $ph['id'];
    }
    /** انستجرام: REELS (وبتظهر في الفيد كمان) / STORIES / IMAGE — الفيديو بياخد وقت يتجهز عندهم، فبنرجع له */
    static function ig_media(&$c, $it, $url, $cap, $type, $vid) {
        self::ig_fresh($c); $t = $c['auth']['token']; $cid = $it['cid'] ?? '';
        if (!$cid) {
            $b = ['access_token' => $t];
            // الفيديو بيترفع لانستجرام نفسه (resumable) بدل ما انستجرام ييجي يجيبه من الموقع — الاستضافة كانت بترد 429
            $f = $vid ? self::url_file($url) : ''; $sz = $f ? (int) filesize($f) : 0; $up = empty($it['nu']) && !self::direct($c) && $f && $sz > 0 && $sz <= 80 * MB_IN_BYTES;   // الرفع المباشر لحسابات فيسبوك بس، والربط المباشر بياخد رابط الفيديو
            $src = $vid ? ($up ? ['upload_type' => 'resumable'] : ['video_url' => $url]) : ['image_url' => $url];
            if ($type === 'REELS') $b += ['media_type' => 'REELS', 'caption' => $cap, 'share_to_feed' => 'true', 'thumb_offset' => 1500] + $src;
            elseif ($type === 'STORIES') $b += ['media_type' => 'STORIES'] + $src;
            else $b += ['image_url' => $url, 'caption' => $cap];
            $m = self::http('POST', self::gc($c, $c['ext'] . '/media'), ['body' => $b]); $cid = $m['id'];
            if ($vid && $up) try { self::http('POST', $m['uri'] ?? ('https://rupload.facebook.com/ig-api-upload/' . self::GV . '/' . $cid), ['timeout' => 160, 'headers' => ['Authorization' => 'OAuth ' . $t, 'offset' => '0', 'file_size' => (string) $sz, 'Content-Type' => 'application/octet-stream'], 'body' => file_get_contents($f)]); }
            catch (Exception $e) { if (strpos($e->getMessage(), 'ProcessingFailed') === false) throw $e; throw new MWC_Later(['cid' => '', 'nu' => 1], 120); }   // انستجرام ما عرفش يجهز الرفع: محاولة تانية برابط الفيديو
        }
        for ($i = 0; $i < ($vid ? 8 : 6); $i++) {
            $s = self::http('GET', self::gc($c, $cid) . '?' . http_build_query(['fields' => 'status_code', 'access_token' => $t]));
            if (($s['status_code'] ?? '') === 'FINISHED') return self::http('POST', self::gc($c, $c['ext'] . '/media_publish'), ['body' => ['creation_id' => $cid, 'access_token' => $t]])['id'] ?? 'ok';
            if (($s['status_code'] ?? '') === 'ERROR' && self::direct($c) && (int) ($it['re'] ?? 0) < 2) throw new MWC_Later(['cid' => '', 're' => (int) ($it['re'] ?? 0) + 1], 180);   // ما عرفش يجيب الملف من الموقع: محاولة تانية
            if (($s['status_code'] ?? '') === 'ERROR') throw new Exception('انستجرام رفض ' . ($vid ? 'الفيديو (لازم MP4/MOV، 3 ثواني لـ 15 دقيقة للريلز، و60 ثانية للستوري)' : 'الصورة'));
            sleep(4);
        }
        throw new MWC_Later(['cid' => $cid], 60);
    }
    static function tt_fresh(&$c) {
        if (($c['auth']['exp'] ?? 0) >= time()) return;
        $a = self::apps()['tiktok'] ?? [];
        $t = self::tt_token(['client_key' => $a['id'], 'client_secret' => $a['secret'], 'grant_type' => 'refresh_token', 'refresh_token' => $c['auth']['refresh']]);
        $c['auth'] = ['token' => $t['access_token'], 'refresh' => $t['refresh_token'] ?? $c['auth']['refresh'], 'exp' => time() + (int) $t['expires_in'] - 300];
    }
    /** تيك توك بيرفض النشر المباشر (403) من تطبيق لسه ما خدش موافقتهم (audit) على حساب عام */
    static function tt_unaudited(Exception $e) { $m = $e->getMessage(); return strpos($m, 'HTTP 403') === 0 && (stripos($m, 'guidelines') !== false || stripos($m, 'unaudited') !== false); }
    /** بديل لحد الموافقة: البوست/الفيديو بيوصل صندوق الوارد في تطبيق تيك توك (إشعار) — تفتحه وتدوس «نشر» */
    static function tt_inbox(&$c, $h, $url, $cap, $vid) {
        try {
            if ($vid) $r = self::http('POST', 'https://open.tiktokapis.com/v2/post/publish/inbox/video/init/', ['headers' => $h, 'body' => wp_json_encode(['source_info' => ['source' => 'PULL_FROM_URL', 'video_url' => $url]])]);
            else $r = self::http('POST', 'https://open.tiktokapis.com/v2/post/publish/content/init/', ['headers' => $h, 'body' => wp_json_encode([
                'post_info' => ['title' => mb_substr($cap, 0, 85), 'description' => mb_substr($cap, 0, 2000)],
                'source_info' => ['source' => 'PULL_FROM_URL', 'photo_cover_index' => 0, 'photo_images' => [$url]], 'post_mode' => 'MEDIA_UPLOAD', 'media_type' => 'PHOTO'])]);
        } catch (Exception $e) {
            if (strpos($e->getMessage(), 'HTTP 401') === 0 || stripos($e->getMessage(), 'scope') !== false) throw new Exception('تيك توك محتاج صلاحية «رفع كمسودة» (video.upload): اربط حساب تيك توك تاني من «➕ حساب تيك توك»');
            throw $e;
        }
        $c['note'] = 'تيك توك لسه ما وافقش على التطبيق (audit)، فالبوستات بتوصلك مسودة في تطبيق تيك توك (إشعار/صندوق الوارد) — افتحها ودوس «نشر».';
        return 'مسودة ' . ($r['data']['publish_id'] ?? 'ok');
    }
    static function tt_video(&$c, $url, $cap) {
        self::tt_fresh($c);
        $h = ['Authorization' => 'Bearer ' . $c['auth']['token'], 'Content-Type' => 'application/json; charset=UTF-8'];
        if (($c['tt_mode'] ?? '') === 'inbox') return self::tt_inbox($c, $h, $url, $cap, true);
        $ci = self::http('POST', 'https://open.tiktokapis.com/v2/post/publish/creator_info/query/', ['headers' => $h, 'body' => '{}']);
        $opts = (array) ($ci['data']['privacy_level_options'] ?? []); $priv = in_array('PUBLIC_TO_EVERYONE', $opts, true) ? 'PUBLIC_TO_EVERYONE' : ($opts[0] ?? 'SELF_ONLY');
        try { $r = self::http('POST', 'https://open.tiktokapis.com/v2/post/publish/video/init/', ['headers' => $h, 'body' => wp_json_encode([
            'post_info' => ['title' => mb_substr($cap, 0, 2000), 'privacy_level' => $priv, 'disable_duet' => false, 'disable_comment' => false, 'disable_stitch' => false],
            'source_info' => ['source' => 'PULL_FROM_URL', 'video_url' => $url]])]); }
        catch (Exception $e) { if (!self::tt_unaudited($e)) throw $e; $c['tt_mode'] = 'inbox'; return self::tt_inbox($c, $h, $url, $cap, true); }
        if ($priv !== 'PUBLIC_TO_EVERYONE') $c['note'] = 'تيك توك بينشر «لصاحب الحساب بس» لحد ما التطبيق ياخد موافقة تيك توك (audit).';
        return $r['data']['publish_id'] ?? 'ok';
    }

    /* ---------- المكتبة والدور ---------- */
    static function lib($f) {
        return array_values(array_filter(MWC_Status::files($f), function ($x) use ($f) { $m = MWC_Status::meta_of($f, $x['name']); return !MWC_Status::nopub($m) && empty($m['acc']); }));
    }
    /** الصورة اللي عليها الدور للقناة دي في الفولدر ده: اللي لسه ما اتنشرتش في الدورة، ولما الدورة تخلص نبدأ من الأول */
    static function pick(&$c, $f, $k, $L = null) {
        if ($L === null) $L = array_column(self::lib($f), 'name');
        $L = array_values(array_filter($L, function ($n) use ($f) { return empty(MWC_Status::meta_of($f, $n)['season']); }));   // المناسبات ليها جدولها، والدور العادي يفضل عادي
        if (!$L) return null;
        $sea = array_values(array_filter((array) ($c['used'][$f] ?? []), function ($n) use ($f) { return !empty(MWC_Status::meta_of($f, $n)['season']); }));
        $used = array_values(array_intersect((array) ($c['used'][$f] ?? []), $L));
        $free = array_values(array_diff($L, $used));
        if (!$free && $f === MWC_Status::VF) return null;   // فيديو اتنشر على الحساب ده = ما يتكررش (علي 2026-12-22)
        if (!$free) { $used = []; $free = $L; $c['round'][$f] = (int) ($c['round'][$f] ?? 1) + 1; }
        $free0 = $free;
        if ($f === 'designs' && class_exists('MWC_Design')) $free = MWC_Design::balance($free, $used);   // التخصصات بالدور: غسيل ← صيانة ← تركيب ← تبريد ← نصايح ← عامة
        if (($f === 'designs' && count($used) % 2 === 0) || $f === MWC_Status::VF) { $pr = array_values(array_filter($free0, function ($n) use ($f) { return !empty(MWC_Status::meta_of($f, $n)['first']); })); if ($pr) $free = $pr; }   // الصور اللي علي طلب يبدأ بيها: دور ودور مع الباقي
        $n = $free[$k % count($free)];   // القنوات بتبدأ من أماكن مختلفة عشان ما تنشرش نفس الصورة في نفس اليوم
        $used[] = $n; $c['used'][$f] = array_merge($sea, $used);
        return $n;
    }
    static $kw = '';   // كلمة البحث المطابقة لمحتوى الفيديو
    static $topic = 'brand';   // قسم آخر كابشن (يوتيوب بيبني منه العنوان والكلمات)
    static function caption($f, $n, $platform = 'facebook') {
        $m = MWC_Status::meta_of($f, $n); $own = (string) ($m['caption'] ?? '');
        if (($m['src'] ?? '') === 'design' && trim($own) === '' && class_exists('MWC_Design')) $own = MWC_Design::lead($m); if (class_exists('MWC_Titles')) { $own = MWC_Titles::first($m, $own); }   // التصميم: عنوانه هو أول سطر في البوست
        if ($f === MWC_Status::VF || $f === 'designs' || (!empty($m['topic']) && isset(MWC_Status::custom()[$f]))) $f = (string) ($m['topic'] ?? 'brand'); self::$topic = (string) $f; self::$kw = class_exists('MWC_Design') ? MWC_Design::kwm($m['story'] ?? '') : ''; $fd = MWC_Status::feed(new WP_REST_Request()); $fb = $fd['captions'][$f] ?? 'أكسجين للصيانة — مكة وجدة';
        if (!class_exists('MWC_PostLib')) return trim($own) ?: $fb;
        MWC_PostLib::$sz = !empty($m['season']) ? MWC_Season::pack($m['season'], $n . $platform) : null; MWC_PostLib::$ht = self::$kw !== '' ? MWC_PostLib::tagify(self::$kw) : ''; $r = MWC_PostLib::compose($platform, $f, $n, $own, $fb); MWC_PostLib::$sz = null; MWC_PostLib::$ht = '';
        if (preg_match('~esoo|01035350894|درشابة|سمخراط|الرحمانية|كفر غنيم|البحيرة|فرد شعر|بروتين~iu', $r)) throw new Exception('اتمنع: النص فيه كلام خاص بـESOO');   // العزل من الناحيتين (علي 2026-12-24)
        return $r;
    }
    /** «زي الكل» = فولدرات النشر العامة، «مخصص» = اللي متعلّم عليه للحساب ده (ممكن فيه فولدرات خاصة) */
    /** يوتيوب وتيك توك: فيديوهات بصوت بس. الصور كانت بتتحول شرايح + نشيد، وشرايحها من أقسام مختلفة عن العنوان (علي 2026-12-26) */
    static function vonly($c) { return in_array($c['p'] ?? '', ['youtube', 'tiktok'], true); }
    static function eff($c) { if (self::vonly($c) && class_exists('MWC_Check') && MWC_Check::main()) return []; return ($c['mode'] ?? 'all') === 'custom' ? array_values(array_diff(array_intersect((array) ($c['folders'] ?? []), array_keys(MWC_Status::all_folders())), [MWC_Status::VF, 'inbox'])) : MWC_Status::enabled(); }
    /** الحساب ده عايز إيه: story = كل صورة/فيديو يتنشر ستوري كمان (فيسبوك وانستجرام)، vid = ياخد من فولدر الفيديوهات */
    static function wants($c, $k) {
        if ($k === 'story') return in_array($c['p'], ['facebook', 'instagram'], true) && (!isset($c['story']) || !empty($c['story']));
        if ($k === 'vid') return in_array($c['p'], ['facebook', 'instagram', 'tiktok', 'youtube', 'threads', 'haraj', 'snapchat'], true) && (!isset($c['vid']) || !empty($c['vid']));
        return false;
    }
    /** الفيديوهات اللي متعلّم عليها إنها تروح للحساب ده */
    /** النشر الآلي: من غير الفيديوهات اللي جاية من لينكات صفحاتنا (منشورة أصلاً) — «وزّع دلوقتي» اليدوي لسه بيشتغل عليها */
    static function auto_vids($c) { return array_values(array_filter(self::vids_for($c), function ($n) { $m = MWC_Status::meta_of(MWC_Status::VF, $n); return ($m['src'] ?? '') !== 'link' && empty($m['season']) && (!class_exists('MWC_Check') || MWC_Check::ok($m)); })); }
    static function vids_for($c) {
        return array_values(array_map(function ($x) { return $x['name']; }, array_filter(MWC_Status::videos(), function ($x) use ($c) { return MWC_Status::goes_to(MWC_Status::meta_of(MWC_Status::VF, $x['name']), $c['id']); })));
    }
    /** صورة = بوست (+ ستوري)، فيديو = ريلز (+ ستوري) — كلهم في نفس الوقت */
    static function push(&$q, $ch, $f, $n, $why) {
        $tw = 0; if ($why !== 'manual') foreach ($q as $z) if (($z['n'] ?? '') === $n && ($z['f'] ?? '') === $f && ($z['fmt'] ?? '') !== 'story' && $z['ch'] !== $ch['id'] && strpos((string) $z['ch'], $ch['p'] . '-') === 0) $tw++;
        $due = $tw ? ['due' => time() + $tw * 5400] : [];   // نفس الملف على حساب تاني من نفس المنصة: ساعة ونص فرق، مش في نفس اللحظة
        $q[] = ['ch' => $ch['id'], 'f' => $f, 'n' => $n, 'why' => $why, 'fmt' => MWC_Status::is_video($n) ? 'reel' : 'post'] + $due;
        if (self::wants($ch, 'story') && !($f === MWC_Status::VF && class_exists('MWC_Comp') && MWC_Comp::is(MWC_Status::meta_of($f, $n)['story'] ?? ''))) { $q[] = ['ch' => $ch['id'], 'f' => $f, 'n' => $n, 'why' => $why, 'fmt' => 'story'] + $due; return 2; }
        return 1;
    }
    /** «📤 وزّع دلوقتي» من فولدر الفيديوهات */
    static function queue_video($n) {
        $c = self::chans(); $q = get_option(self::Q, []); $q = is_array($q) ? $q : []; $k = 0;
        foreach ($c as $ch) if (!empty($ch['on']) && self::wants($ch, 'vid') && in_array($n, self::vids_for($ch), true)) $k += self::push($q, $ch, MWC_Status::VF, $n, 'manual');
        update_option(self::Q, $q, false); return $k;
    }
    static function queue_all($why) {
        $c = self::chans(); $q = get_option(self::Q, []); $q = is_array($q) ? $q : []; $n = 0;
        foreach ($c as $k => &$ch) {
            if (empty($ch['on']) || self::held($ch) || $ch['p'] === 'snapchat') continue;   // سناب ليه مهامه: MWC_Snapman
            if ($why === 'daily' && !empty($ch['per_day'])) continue;   // الحساب ده ليه معدل خاص بيتوزع على اليوم
            foreach (self::eff($ch) as $f) {
                $name = self::pick($ch, $f, $k); if (!$name) continue;
                $n += self::push($q, $ch, $f, $name, $why);
            }
            if (self::wants($ch, 'vid') && ($name = self::pick($ch, MWC_Status::VF, $k, self::auto_vids($ch)))) $n += self::push($q, $ch, MWC_Status::VF, $name, $why);
        }
        unset($ch);
        self::put_chans($c); update_option(self::Q, $q, false);
        return $n;
    }
    static function tick() {
        $now = new DateTime('now', new DateTimeZone('Asia/Riyadh'));
        if ((int) $now->format('G') >= self::HOUR && get_option('mwc_social_day') !== $now->format('Y-m-d')) {
            update_option('mwc_social_day', $now->format('Y-m-d'), false);
            if (self::chans()) self::queue_all('daily');
        }
        self::rate_tick($now);
        self::drain(3);
    }
    /** معدل خاص لكل حساب: N بوست في اليوم متوزعين من 8ص لـ 10م، كل بوست من الفولدر اللي عليه الدور */
    static function rate_tick(DateTime $now) {
        $c = self::chans(); $q = get_option(self::Q, []); $q = is_array($q) ? $q : []; $day = $now->format('Y-m-d'); $mins = (int) $now->format('G') * 60 + (int) $now->format('i'); $ch_changed = false;
        foreach ($c as $k => &$ch) {
            $n = self::warm($ch, $ch['per_day'] ?? 0); if (empty($ch['on']) || $n < 1 || $ch['p'] === 'snapchat') continue;
            if (($ch['rate_day'] ?? '') !== $day) { $ch['rate_day'] = $day; $ch['rate_done'] = 0; $ch_changed = true; }
            $start = self::HOUR * 60; $span = 22 * 60 - $start; $step = $n > 1 ? $span / $n : 0;
            $due = $mins < $start ? 0 : min($n, (int) floor(($mins - $start) / max(1, $step)) + 1);
            if ($n === 1) $due = $mins >= $start ? 1 : 0;
            if (self::held($ch)) { if ((int) $ch['rate_done'] < $due) { $ch['rate_done'] = $due; $ch_changed = true; } continue; }   // من غير تعويض دفعة واحدة بعد الراحة
            $fs = self::eff($ch); if (self::wants($ch, 'vid') && array_diff(self::auto_vids($ch), (array) ($ch['used'][MWC_Status::VF] ?? []))) { $im = $fs; $fs = []; foreach ($im as $z) array_push($fs, MWC_Status::VF, MWC_Status::VF, $z); if (!$fs) $fs = [MWC_Status::VF]; } if (!$fs && self::vonly($ch)) { if ((int) $ch['rate_done'] < $due) { $ch['rate_done'] = $due; $ch_changed = true; } continue; } if (!$fs) continue;   // الفيديو قبل الصور: فيديوهين وبعدهم صورة (علي 2026-12-26)
            while ((int) $ch['rate_done'] < $due) {
                $i = (int) ($ch['rate_i'] ?? 0); $ch['rate_i'] = $i + 1; $f = $fs[$i % count($fs)];
                $name = $f === MWC_Status::VF ? self::pick($ch, $f, $k, self::auto_vids($ch)) : self::pick($ch, $f, $k);
                if (!$name && $f === MWC_Status::VF && ($e = self::eff($ch))) { $f = $e[0]; $name = self::pick($ch, $f, $k); }   // مفيش فيديو جديد: صورة جديدة بداله
                $ch['rate_done'] = (int) $ch['rate_done'] + 1; $ch_changed = true;
                if ($name) self::push($q, $ch, $f, $name, 'rate');
            }
        }
        unset($ch);
        if ($ch_changed) { self::put_chans($c); update_option(self::Q, $q, false); }
    }
    /** ترتيب الحساب وسط حسابات نفس المنصة (0 = الأول، وده نصوصه زي ما هي) */
    static function nth_of($ch) { $i = 0; foreach (self::chans() as $x) { if ($x['id'] === $ch['id']) return $i; if ($x['p'] === $ch['p']) $i++; } return 0; }
    static $cur = null; static $fin = false;
    /** المنصة قالت «وصلت الحد» ← الحساب يرتاح (ساعات) بدل ما نفضل نخبط ونحرق المحتوى (2026-12-22) */
    const LIMITS = ['~too many actions|request limit|rate.?limit|HTTP 429~i' => 8, '~exceeded the number of videos|quotaExceeded|uploadLimit~i' => 12, '~pending_share~i' => 24, '~credits depleted|HTTP 402~i' => 24];
    static function limit_hours($m) { foreach (self::LIMITS as $re => $h) if (preg_match($re, (string) $m)) return $h; return 0; }
    static function held($c) { return (int) ($c['hold'] ?? 0) > time(); }
    /** المحتوى اللي ما اتنشرش يرجع للدور */
    static function unuse(&$c, $f, $n) { if (!empty($c['used'][$f])) $c['used'][$f] = array_values(array_diff((array) $c['used'][$f], [$n])); }
    /**
     * 🚦 حد النشر (علي 2026-12-29 «اعتمد كل حاجة انت شايفها صح»): صفحة جديدة بتنزل 50 حاجة في اليوم = سبام عند ميتا، فالوصول كله بيقع والطابور بيتأخر.
     * لكل حساب فيسبوك/انستجرام: عدد في اليوم لكل نوع، ومسافة بين الريلز، والريلز في أوقات الذروة بس. الزيادة بترجع للمكتبة (ما بتتحرقش)، والستوري الزيادة بتتشال.
     * «وزّع دلوقتي» اليدوي مش عليه حد. التعديل من option mwc_soc_budget بنفس الشكل.
     */
    const BUDGET = [
        'facebook' => ['reel' => 3, 'post' => 1, 'story' => 1, 'text' => 1, 'gap' => 2.5, 'peak' => [12, 13, 14, 19, 20, 21, 22]],
        'instagram' => ['reel' => 2, 'post' => 1, 'story' => 1, 'text' => 0, 'gap' => 4, 'peak' => [12, 13, 14, 19, 20, 21, 22]],
    ];
    static function budget($p) { $o = get_option('mwc_soc_budget', []); $b = self::BUDGET[$p] ?? null; if (!$b) return null; return is_array($o) && !empty($o[$p]) && is_array($o[$p]) ? array_merge($b, $o[$p]) : $b; }
    static function gate($ch, &$it, $txt) {
        if (($it['why'] ?? '') === 'manual' || !($b = self::budget($ch['p'] ?? ''))) return 'go';
        $k = $txt ? 'text' : (($it['fmt'] ?? 'post') === 'story' ? 'story' : ((($it['fmt'] ?? 'post') === 'reel' || MWC_Status::is_video((string) ($it['n'] ?? ''))) ? 'reel' : 'post'));
        $now = new DateTime('now', new DateTimeZone('Asia/Riyadh')); $day = $now->format('Y-m-d'); $h = (int) $now->format('G');
        $g = get_option('mwc_soc_gate', []); if (!is_array($g) || ($g['day'] ?? '') !== $day) $g = ['day' => $day, 'n' => [], 'last' => $g['last'] ?? [], 'drop' => 0];
        $id = $ch['id']; $done = (int) ($g['n'][$id][$k] ?? 0);
        if ($done >= (int) $b[$k]) { $g['drop'] = (int) $g['drop'] + 1; update_option('mwc_soc_gate', $g, false); return 'drop'; }
        if ($k === 'reel') {
            $peak = (array) $b['peak']; $wait = 0;
            if (!in_array($h, $peak, true)) { $nx = null; foreach ($peak as $x) if ($x > $h) { $nx = $x; break; } $t = clone $now; if ($nx === null) { $t->modify('+1 day'); $nx = $peak[0]; } $t->setTime($nx, wp_rand(0, 20)); $wait = $t->getTimestamp() - time(); }
            $last = (int) ($g['last'][$id] ?? 0); $gap = (int) round((float) $b['gap'] * 3600); if ($last && time() - $last < $gap) $wait = max($wait, $last + $gap - time());
            if ($wait > 0) { $it['due'] = time() + $wait; return 'later'; }
            $g['last'][$id] = time();
        }
        $g['n'][$id][$k] = $done + 1; update_option('mwc_soc_gate', $g, false); return 'go';
    }
    static function fb_nolinks($cap) { return trim((string) preg_replace(['~^.*https?://\S+.*$\n?~mu', '~\n{3,}~u'], ['', "\n\n"], (string) $cap)); }
    /** أول كومنت على بوست/ريلز فيسبوك فيه لينك الاتصال والواتساب (لو الصفحة مش مدية صلاحية الكومنت، النشر نفسه ما بيتأثرش) */
    static function fb_link_comment($ch, $id) {
        $id = trim((string) $id); if (!preg_match('~^[\d_]{8,}$~', $id)) return;
        try { self::http('POST', self::g($id . '/comments'), ['timeout' => 15, 'body' => ['message' => "📞 اتصال مباشر: https://oxygen11.com/call\n💬 واتساب: https://oxygen11.com/wa", 'access_token' => $ch['auth']['token'] ?? '']]); } catch (Throwable $e) {}
    }
    static function drain($max) {
        $q = get_option(self::Q, []); if (!is_array($q) || !$q) return;
        if (get_transient('mwc_soc_lock')) return; set_transient('mwc_soc_lock', 1, 170);
        @set_time_limit(170); @ignore_user_abort(true); self::$fin = false;   // a post can wait on the platform (Instagram polls, uploads): don't die at 30s
        // a request that dies mid-post (timeout, memory) used to lose the item without a word: write it down and free the lock
        register_shutdown_function(function () {
            if (!self::$cur || self::$fin) return; $c = self::$cur; self::$cur = null; $e = error_get_last();
            self::log($c['ch'], $c['f'], $c['n'], false, $c['tag'] . ': اتقطع — ' . ($e ? mb_substr($e['message'], 0, 180) : 'الطلب وقف قبل ما يخلص'));
            delete_transient('mwc_soc_lock');
        });
        // الأولوية للفيديوهات (علي 2026-12-21): الفيديو قبل الصور، والنصوص في الآخر — الترتيب جوه كل نوع زي ما هو
        $rank = function ($it) { $f = $it['fmt'] ?? 'post'; return MWC_Status::is_video((string) ($it['n'] ?? '')) ? 0 : (in_array($f, ['text', 'headline', 'slogan', 'info', 'promo'], true) ? 2 : 1); };
        $q = array_values($q); $ix = array_keys($q); usort($ix, function ($a, $b2) use ($q, $rank) { return [$rank($q[$a]), $a] <=> [$rank($q[$b2]), $b2]; }); $q = array_map(function ($i) use ($q) { return $q[$i]; }, $ix);
        $b = MWC_Status::base(); $done = 0; $seen = 0; $total = count($q);
        while ($done < $max && $seen < $total && $q) {
            $it = array_shift($q); $seen++;
            if (($it['due'] ?? 0) > time()) { $q[] = $it; continue; }
            update_option(self::Q, $q, false);
            $c = self::chans(); $idx = array_search($it['ch'], array_column($c, 'id'), true); if ($idx === false) continue;
            if (self::held($c[$idx])) { self::unuse($c[$idx], $it['f'], $it['n'] ?? ''); self::put_chans($c); continue; }   // الحساب بيرتاح: التصميم يستنى دوره من جديد
            $ch = $c[$idx]; $file = $b['dir'] . '/' . $it['f'] . '/' . $it['n']; $url = $b['url'] . '/' . $it['f'] . '/' . rawurlencode($it['n']);
            if ($ch['p'] === 'x' && ($it['fmt'] ?? 'post') === 'post' && !MWC_Status::is_video((string) $it['n'])) { $it['fmt'] = 'text'; $it['topic'] = $it['f']; }   // X: نص وهاشتاجات بس (علي 2026-12-21)
            $txt = in_array($it['fmt'] ?? '', ['text', 'headline', 'slogan', 'info', 'promo'], true);
            if (MWC_Season::blocked($txt ? ['season' => $it['season'] ?? ''] : MWC_Status::meta_of($it['f'], $it['n']))) continue;   // المناسبة خلصت والمنشور لسه في الطابور: ما ينزلش
            $gk = self::gate($ch, $it, $txt);   // حد يومي ومسافة وأوقات ذروة لفيسبوك وانستجرام (علي 2026-12-29)
            if ($gk === 'later') { $q[] = $it; continue; }
            if ($gk === 'drop') { if (!$txt && ($it['fmt'] ?? '') !== 'story') { $c[$idx] = $ch; self::unuse($c[$idx], $it['f'], $it['n'] ?? ''); self::put_chans($c); } continue; }
            if (!$txt && !is_file($file)) { self::log($ch['name'], $it['f'], $it['n'], false, 'الملف اتشال من المكتبة'); continue; }
            if (!$txt && self::vonly($ch) && !MWC_Status::is_video($it['n']) && ($it['why'] ?? '') !== 'manual') continue;
            $done++;
            $vid = !$txt && MWC_Status::is_video($it['n']); $fmt = $it['fmt'] ?? 'post'; $tag = ($vid ? '🎬 ' : '') . (['post' => 'بوست', 'story' => 'ستوري', 'reel' => 'ريلز', 'text' => '📝 نص', 'headline' => '📰 مانشيت', 'slogan' => '📣 شعار', 'info' => '💡 معلومة', 'promo' => '🎁 عرض'][$fmt] ?? $fmt);
            self::$cur = ['ch' => $ch['name'], 'f' => $it['f'], 'n' => $it['n'], 'tag' => $tag];
            try {
                if ($txt) {
                    $id = MWC_Recycle::text_post($ch, $it);
                    if ($id === false) { self::log($ch['name'], $it['f'], $it['n'], false, $tag . ': ' . self::P[$ch['p']] . ' مالوش بوست نص بس'); continue; }
                } else {
                MWC_PostLib::$acc = self::nth_of($ch) ? $ch['id'] : ''; $cap = self::caption($it['f'], $it['n'], $ch['p']); MWC_PostLib::$acc = '';
                if ($ch['p'] === 'facebook') $cap = self::fb_nolinks($cap);   // اللينك في البوست بيقلل وصول فيسبوك: بيروح أول كومنت
                if ($vid || $fmt !== 'post') {
                    $id = self::media($ch, $it, $file, $url, $cap, $vid, $fmt);
                    if ($id === false) { self::log($ch['name'], $it['f'], $it['n'], false, $tag . ': ' . self::P[$ch['p']] . ' مالوش النوع ده'); continue; }
                }
                elseif ($ch['p'] === 'facebook') $id = self::fb_post($ch, $url, $cap);
                elseif ($ch['p'] === 'instagram') $id = self::ig_post($ch, $url, $cap);
                elseif ($ch['p'] === 'x') $id = self::x_post($ch, $file, $cap);
                elseif ($ch['p'] === 'threads') $id = self::th_media($ch, $it, $url, $cap, false);
                elseif ($ch['p'] === 'youtube' || $ch['p'] === 'tiktok') {   // تيك توك (علي 2026-12-21): الصورة تتحول فيديو صور مدمجة + نشيد زي يوتيوب
                    if ($ch['p'] === 'youtube') $id = self::yt_post($ch, $it['f'], $it['n'], $cap);
                    else { $vi = self::vid_need($it['f'], $it['n']); $id = $vi ? self::tt_video($ch, self::vid_url($vi), $cap) : null; }
                    if ($id === null) { $it['tries'] = (int) ($it['tries'] ?? 0) + 1; $done--;
                        if ($it['tries'] < 60) { $it['due'] = time() + 90; $q[] = $it; update_option(self::Q, $q, false); }
                        else self::log($ch['name'], $it['f'], $it['n'], false, 'الفيديو ما اتعملش على السيرفر (الـVPS) خلال ساعة ونص');
                        continue; }
                }
                else { self::pack($ch, $it['f'], $it['n'], $url, $cap); $id = 'باقة جاهزة'; }
                }
                if (!$txt && $ch['p'] === 'facebook' && $fmt !== 'story') self::fb_link_comment($ch, $id);
                $ch['last'] = ['at' => time(), 'ok' => 1, 'msg' => '']; self::log($ch['name'], $it['f'], $it['n'], true, $tag . ' ' . (string) $id); if (class_exists('MWC_Design')) MWC_Design::published($ch, $it, $id); if (class_exists('MWC_Learn')) MWC_Learn::published($ch, $it, $id);
                if (!$txt && in_array(MWC_Status::meta_of($it['f'], $it['n'])['state'] ?? 'ready', ['ready', 'scheduled'], true)) MWC_Status::meta_put($it['f'], $it['n'], ['state' => 'published', 'pub_at' => time()]);   // المكتبة تبيّن اللي اتنشر
            } catch (MWC_Later $l) {   // المنصة لسه بتجهّز الفيديو: نرجع له بعد شوية
                $done--; $it = array_merge($it, $l->data); $it['tries'] = (int) ($it['tries'] ?? 0) + 1; $it['due'] = time() + $l->wait;
                if ($it['tries'] < 30) { $q[] = $it; update_option(self::Q, $q, false); } else self::log($ch['name'], $it['f'], $it['n'], false, $tag . ': المنصة ما خلّصتش تجهيز الفيديو');
            } catch (Throwable $e) {   // any failure (even a PHP error) is written down, never a silent drop (2026-12-20)
                $ch['last'] = ['at' => time(), 'ok' => 0, 'msg' => mb_substr($e->getMessage(), 0, 200)]; $hrs = self::limit_hours($e->getMessage()); if ($hrs) $ch['hold'] = time() + $hrs * 3600;
                self::log($ch['name'], $it['f'], $it['n'], false, $tag . ': ' . $e->getMessage() . ($hrs ? ' — الحساب هيرتاح ' . $hrs . ' ساعة والتصميم رجع للدور' : ''));
            }
            self::$cur = null;
            $c = self::chans(); $idx = array_search($it['ch'], array_column($c, 'id'), true);
            if ($idx !== false) { if (isset($ch['tt_mode'])) $c[$idx]['tt_mode'] = $ch['tt_mode']; $c[$idx]['auth'] = $ch['auth'] ?? null; $c[$idx]['last'] = $ch['last']; if (self::held($ch)) { $c[$idx]['hold'] = $ch['hold']; self::unuse($c[$idx], $it['f'], $it['n'] ?? ''); } $c[$idx]['note'] = $ch['note'] ?? ''; self::put_chans($c); }
        }
        update_option(self::Q, $q, false);
        self::$fin = true; self::$cur = null;   // خلص عادي: ما نسجلش «اتقطع» غلط (بند يوتيوب مستني السيرفر بيكمّل بـcontinue)
        delete_transient('mwc_soc_lock');
    }
    /** حراج: مالوش نشر أوتوماتيك رسمي، فالسيستم بيجهز الإعلان (صورة + نص) وانت تنسخه وتنزله */
    static function pack($ch, $f, $n, $url, $cap) {
        $p = get_option(self::PACK, []); $p = is_array($p) ? $p : [];
        array_unshift($p, ['id' => wp_generate_password(8, false), 'at' => time(), 'p' => $ch['p'], 'ch' => $ch['name'], 'f' => $f, 'n' => $n, 'url' => $url, 'cap' => $cap, 'done' => 0]);
        update_option(self::PACK, array_slice($p, 0, 150), false);
    }
    static function pack_done(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        $id = (string) ($req->get_json_params()['id'] ?? ''); $p = (array) get_option(self::PACK, []);
        foreach ($p as &$x) if ($x['id'] === $id) $x['done'] = 1; unset($x);
        update_option(self::PACK, $p, false); return self::state();
    }
    static function channel_save(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        $p = $req->get_json_params() ?: []; $c = self::chans();
        foreach ($c as $i => &$x) {
            if ($x['id'] !== ($p['id'] ?? '')) continue;
            if (!empty($p['remove'])) { unset($c[$i]); break; }
            if (isset($p['on'])) $x['on'] = (int) !empty($p['on']);
            if (isset($p['mode'])) $x['mode'] = $p['mode'] === 'custom' ? 'custom' : 'all';
            if (isset($p['per_day'])) $x['per_day'] = max(0, min(48, (int) $p['per_day']));
            if (isset($p['story'])) $x['story'] = (int) !empty($p['story']);
            if (isset($p['vid'])) $x['vid'] = (int) !empty($p['vid']);
            if (isset($p['folders'])) $x['folders'] = array_values(array_intersect((array) $p['folders'], array_keys(MWC_Status::all_folders())));
        }
        unset($x);
        self::put_chans($c); return self::state();
    }
    static function now(WP_REST_Request $req) {
        if ($e = self::guard()) return $e;
        if (get_transient('mwc_soc_now')) return new WP_Error('wait', 'في نشر لسه شغال — استنى 10 دقايق', ['status' => 429]);
        set_transient('mwc_soc_now', 1, 600);
        $n = self::queue_all('manual'); self::drain(2);
        $s = self::state(); $s['text'] = 'اتحط ' . $n . ' بوست في الطابور — بيتنشروا خلال دقايق (3 كل دقيقة).'; return $s;
    }
}
add_action('rest_api_init', ['MWC_Social', 'routes']);
add_action('mwc_tick', ['MWC_Social', 'tick']);
