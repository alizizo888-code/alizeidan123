<?php
/**
 * الحسابات المنفصلة (علي 2026-12-24): أكسجين، ESOO، وأي حساب جديد — من نفس مركز الواتساب ونفس الزرار.
 * كل حساب: أرقام واتساب ومحادثات وعملاء وحملات وردود جاهزة وسجل لوحده (هنا)، ومنصات ومكتبة وجدول لوحده (MWC_Esoo).
 * الواجهة بتبعت mwc_ws مع كل طلب. من غيره (تطبيقات قديمة، الإشعارات) كل حاجة زي الأول. وطول ما مفيش رقم متضاف لحساب تاني، أكسجين ما بيتغيرش فيه أي حاجة.
 */
if (!defined('ABSPATH')) exit;

class MWC_WS {
    const L = 'mwc_ws', WA = 'mwc_ws_wa', OPTS = ['mwc_config', 'mwc_routing', 'mwc_ready_replies', 'mwc_bot_pause', 'mwc_hub'], TABLES = 'leads|campaigns|items|jobs|logs';
    static $w = '';           // الحساب المفتوح في الطلب ده (غير أكسجين)
    static $own = false;      // المالك هو اللي فاتح (الدور بيتبدّل مؤقتًا عشان الفلترة)

    static function extra() { $l = get_option(self::L, null); return is_array($l) ? $l : ['esoo' => ['name' => 'ESOO', 'color' => '#a8455f']]; }
    static function all() { return ['oxygen' => ['name' => 'أكسجين', 'color' => '#00a884']] + self::extra(); }
    static function ok($w) { return is_string($w) && isset(self::all()[$w]); }
    static function map() { $m = get_option(self::WA, []); return is_array($m) ? $m : []; }
    static function of($acc) { $m = self::map(); $w = (string) ($m[(int) $acc] ?? ''); return $w !== '' && isset(self::extra()[$w]) ? $w : 'oxygen'; }
    /** رقم واتساب تابع لأكسجين؟ كل محركات أكسجين (الحالات، الترويج، المساعد) بتسأل هنا */
    static function mine($acc) { return self::of($acc) === 'oxygen'; }
    static function ids($w) { $o = []; foreach (MWC_Store::accounts() as $a) if (self::of($a['id']) === $w) $o[] = (int) $a['id']; return $o; }
    static function tbl($w, $n) { global $wpdb; return $wpdb->prefix . 'mwcw_' . str_replace('-', '', $w) . '_' . $n; }
    static function tables($w) {
        global $wpdb; if (get_option('mwcw_t_' . $w)) return;
        foreach (explode('|', self::TABLES) as $n) $wpdb->query('CREATE TABLE IF NOT EXISTS ' . self::tbl($w, $n) . ' LIKE ' . $wpdb->prefix . 'mwc_' . $n);
        update_option('mwcw_t_' . $w, 1, false);
    }
    static function defaults($o, $w) {
        $n = self::extra()[$w]['name'] ?? $w;
        if ($o === 'mwc_hub') return ['url' => '', 'key' => '', 'on' => 0];   // بوت أكسجين عمره ما يشوف رسايل حساب تاني
        if ($o === 'mwc_config') return ['quick_replies' => [['key' => 'ترحيب', 'text' => 'أهلًا بيكي في {brand} 🌸 نقدر نساعدك في إيه؟'], ['key' => 'موعد', 'text' => 'تمام، معادك {date}. مستنيينك.'], ['key' => 'شكر', 'text' => 'شكرًا لتواصلك مع {brand} 🌸']],
            'labels' => [['name' => 'حجز جديد', 'color' => '#25d366'], ['name' => 'متابعة', 'color' => '#ffb02e'], ['name' => 'تمت الجلسة', 'color' => '#53bdeb'], ['name' => 'شكوى', 'color' => '#ea0038']], 'actions' => [], 'vars' => ['brand' => $n, 'site' => ''], 'staff' => ['المالك'], 'sound' => 'whatsapp'];
        if ($o === 'mwc_ready_replies') return [['key' => 'hi', 'title' => 'ترحيب', 'text' => 'أهلًا {name}، معاكي ' . $n . '. نقدر نساعدك في إيه؟']];
        return [];
    }

    /* ---------- النطاق: الإعدادات والجداول بتاعة الحساب ده بس، طول الطلب ---------- */
    static function scope($w) {
        if ($w === 'oxygen' || !self::ok($w) || self::$w !== '') return; self::tables($w); self::$w = $w; add_filter('query', [__CLASS__, 'sql'], 1);
        foreach (self::OPTS as $o) { add_filter('pre_option_' . $o, [__CLASS__, 'opt'], 1, 2); add_filter('pre_update_option_' . $o, [__CLASS__, 'opt_put'], 1, 3); }
    }
    static function unscope() {
        if (self::$w === '') return; self::$w = ''; remove_filter('query', [__CLASS__, 'sql'], 1);
        foreach (self::OPTS as $o) { remove_filter('pre_option_' . $o, [__CLASS__, 'opt'], 1); remove_filter('pre_update_option_' . $o, [__CLASS__, 'opt_put'], 1); }
    }
    static function sql($q) { global $wpdb; return preg_replace('~(?<![\w])(`?)' . preg_quote($wpdb->prefix, '~') . 'mwc_(' . self::TABLES . ')\b~', '${1}' . $wpdb->prefix . 'mwcw_' . str_replace('-', '', self::$w) . '_$2', $q); }
    static function opt($pre, $o) { $v = get_option($o . '__' . self::$w, null); return $v === null ? self::defaults($o, self::$w) : $v; }
    static function opt_put($v, $old, $o) { if ($o !== 'mwc_hub') update_option($o . '__' . self::$w, $v, false); return $old; }

    static function before($res, $req, $route) {
        if (strpos($route, '/' . MWC_NS . '/') !== 0) return $res;
        if (strpos($route, '/webhook/evolution') !== false) {   // رسالة جاية: الحساب بيتعرف من الرقم نفسه
            $i = (string) (($req->get_json_params() ?: [])['instance'] ?? ''); if ($i === '' || !self::map()) return $res;
            $a = MWC_Store::account_by('instance', $i); $id = $a ? (int) $a['id'] : (preg_match('/^mwc(\d+)$/', $i, $m) ? (int) $m[1] : 0); if ($id) self::scope(self::of($id)); return $res;
        }
        $w = (string) $req->get_param('mwc_ws'); if (!self::ok($w) || preg_match('~/(users|login|server|esoo|ws|social)(/|$)~', $route)) return $res;
        if ($w === 'oxygen' && !self::map()) return $res;
        if ($w !== 'oxygen' && preg_match('~/maps/~', $route) && $req->get_method() !== 'GET') return new WP_Error('ws', 'السحب من الخرائط شغال لحساب أكسجين بس', ['status' => 400]);
        $u = MWC_Users::current(); $ids = self::ids($w); self::$own = ($u['role'] ?? '') === 'owner';
        $al = MWC_Users::allowed_accounts(); if ($al !== null) $ids = array_values(array_intersect($ids, $al));
        $u['accounts'] = $ids; if (self::$own) { $u['role'] = 'ws_owner'; $u['perms'] = array_keys(MWC_Users::PERMS); }
        $GLOBALS['mwc_user_obj'] = $u; self::scope($w); return $res;
    }
    static function after($r, $h, $req) {
        $route = $req->get_route(); if (strpos($route, '/' . MWC_NS . '/') !== 0) return $r;
        if (self::$own && is_array($r)) { if (isset($r['user']['role'])) $r['user']['role'] = 'owner'; elseif (($r['role'] ?? '') === 'ws_owner') $r['role'] = 'owner'; }
        $w = (string) $req->get_param('mwc_ws');
        if ($w !== 'oxygen' && self::ok($w) && $req->get_method() === 'POST' && $route === '/' . MWC_NS . '/accounts' && !is_wp_error($r)) {
            $id = (int) (is_array($r) ? ($r['id'] ?? 0) : 0); if ($id) self::link($id, $w);
        }
        self::unscope(); self::$own = false; return $r;
    }
    /** «outreach» = محركات التوزيع والتحويل بتاعة أكسجين بتتخطى الرقم */
    static function link($id, $w) {
        global $wpdb; $m = self::map(); if ($w === 'oxygen') unset($m[$id]); else { $m[$id] = $w; $wpdb->update(MWC_Store::t('accounts'), ['role' => 'outreach'], ['id' => $id]); } update_option(self::WA, $m, false);
    }

    /** رد ترحيب بسيط للحساب (اختياري من صفحة إدارته): مرة كل 12 ساعة للعميلة */
    static function hello($m, $chat, $acc) {
        if (self::$w === '') return; $t = trim((string) (MWC_Esoo::on(self::$w, function () { return MWC_Esoo::cfg()['auto'] ?? ''; }))); if ($t === '') return;
        global $wpdb; $last = (int) $wpdb->get_var($wpdb->prepare('SELECT MAX(ts) FROM ' . MWC_Store::t('messages') . " WHERE chat_id=%d AND direction='out'", (int) $chat['id']));
        if ($last > time() - 12 * 3600) return; MWC_Rest::do_send((int) $chat['id'], ['type' => 'text', 'body' => $t], 'رد آلي');
    }
    static function tick() { if (!self::map()) return; foreach (array_unique(array_values(self::map())) as $w) { if (!self::ok($w)) continue; self::scope($w); try { MWC_Campaigns::tick(); } catch (Throwable $e) {} self::unscope(); } }

    /* ---------- REST ---------- */
    static function routes() {
        $a = ['MWC_Rest', 'auth']; $own = function () { return MWC_Users::is_owner() ? null : new WP_Error('mwc_perm', 'للمالك بس', ['status' => 403]); };
        register_rest_route(MWC_NS, '/ws', [['methods' => 'GET', 'permission_callback' => $a, 'callback' => [__CLASS__, 'out']], ['methods' => 'POST', 'permission_callback' => $a, 'callback' => function ($q) use ($own) {
            if ($e = $own()) return $e; $p = $q->get_json_params() ?: []; $l = self::extra(); $n = mb_substr(trim(sanitize_text_field((string) ($p['name'] ?? ''))), 0, 40); $id = (string) ($p['id'] ?? '');
            if ($n === '') return new WP_Error('bad', 'اكتب اسم الحساب', ['status' => 400]); if ($id !== '' && !isset($l[$id])) return new WP_Error('bad', 'حساب غير معروف', ['status' => 400]);
            if ($id === '') { if (count($l) >= 12) return new WP_Error('bad', 'الحد 12 حساب', ['status' => 400]); do { $id = 'w' . strtolower(wp_generate_password(5, false)); } while (isset($l[$id])); }
            $l[$id] = ['name' => $n, 'color' => sanitize_hex_color((string) ($p['color'] ?? '')) ?: ($l[$id]['color'] ?? '#7c5cbf')]; update_option(self::L, $l, false); self::tables($id); return ['id' => $id] + self::out();
        }]]);
        register_rest_route(MWC_NS, '/ws/wa', ['methods' => 'POST', 'permission_callback' => $a, 'callback' => function ($q) use ($own) {
            if ($e = $own()) return $e; $p = $q->get_json_params() ?: []; if (!self::ok((string) ($p['ws'] ?? '')) || !MWC_Store::account((int) ($p['acc'] ?? 0))) return new WP_Error('bad', 'اختار الرقم والحساب', ['status' => 400]);
            self::link((int) $p['acc'], (string) $p['ws']); return self::out();
        }]);
        register_rest_route(MWC_NS, '/ws/chat', ['methods' => 'GET', 'permission_callback' => $a, 'callback' => function ($q) { $c = MWC_Store::chat((int) $q->get_param('id')); return ['ws' => $c && MWC_Users::can_account($c['account_id']) ? self::of($c['account_id']) : '']; }]);
    }
    static function out() {
        $al = MWC_Users::allowed_accounts(); $o = []; $A = MWC_Store::accounts();
        foreach (self::all() as $k => $x) { $n = 0; foreach ($A as $a) if ($a['active'] && self::of($a['id']) === $k && ($al === null || in_array($a['id'], $al, true))) $n++; if ($al === null || $n) $o[] = ['id' => $k, 'name' => $x['name'], 'color' => $x['color'], 'wa' => $n]; }
        return ['list' => $o, 'owner' => MWC_Users::is_owner()];
    }
    /** بيتحط في أول الصفحة قبل أي طلب: كل نداء للـAPI بيروح ومعاه الحساب المختار */
    static function head() { return '<script>(function(){var w="oxygen";try{w=localStorage.getItem("mwc_ws")||w}catch(e){}window.MWC_WS=w;function x(u){return typeof u==="string"&&window.MWC_API&&u.indexOf(window.MWC_API)===0&&u.indexOf("mwc_ws=")<0?u+(u.indexOf("?")<0?"?":"&")+"mwc_ws="+encodeURIComponent(window.MWC_WS):u}var f=window.fetch;window.fetch=function(u,o){return f.call(this,x(u),o)};var p=XMLHttpRequest.prototype,q=p.open;p.open=function(m,u){arguments[1]=x(u);return q.apply(this,arguments)}})()</script>'; }
}
add_action('rest_api_init', ['MWC_WS', 'routes']);
add_filter('rest_dispatch_request', ['MWC_WS', 'before'], 5, 3);
add_filter('rest_request_after_callbacks', ['MWC_WS', 'after'], 50, 3);
add_action('mwc_bot_incoming', ['MWC_WS', 'hello'], 50, 3);
add_action('mwc_tick', ['MWC_WS', 'tick'], 60);
