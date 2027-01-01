<?php
if (!defined('ABSPATH')) { exit; }

/**
 * «ChatGPT مدير جوه السيستم» (owner, 2026-12-18): ChatGPT (a custom GPT with an Action) runs the office through
 * the same tools the in-app assistant uses — quotes, invoices, orders, technicians, WhatsApp — instead of trying
 * to open pages it can't log into.
 *
 * - One secret key, made by the owner on /gpt-setup/ (shown once, kept here only as a hash), sent by ChatGPT as
 *   «Authorization: Bearer …». Revoking it cuts ChatGPT off at once.
 * - ChatGPT acts as «العمليات» by default (no deleting orders, changing prices, DNS or settings); the owner can
 *   switch it to «المالك» on the same page. It is never WordPress admin, files or the server.
 * - Anything that sends to a customer, issues a numbered paper or changes money waits for a confirm token: the
 *   first call returns what will happen, ChatGPT asks Ali, and only the second call (with the token) does it.
 * - Every call is logged (last 300) and visible on the setup page.
 */
final class Mutqan_GPT {
    const OPT = 'mutqan_gpt';          // ['hash','at','mode','last']
    const LOG = 'mutqan_gpt_log';
    const NS = 'mutqan/v1';
    /** Always need Ali's yes (on top of the in-app assistant's own list). */
    const CONFIRM = ['wa_send', 'wa_pdf_link', 'invoice_create', 'order_create', 'order_assign', 'tech_notify', 'customer_notify', 'order_hold', 'order_update', 'expense_add', 'quote_create'];

    public static function boot() {
        add_action('rest_api_init', [__CLASS__, 'routes']);
        add_action('init', [__CLASS__, 'serve_setup'], 3);
    }

    private static function cfg() { $c = get_option(self::OPT, []); return is_array($c) ? $c : []; }
    private static function mode() { return (self::cfg()['mode'] ?? 'operations') === 'owner' ? 'owner' : 'operations'; }
    private static function who() {
        $m = self::mode();
        $pw = array_values(array_unique(array_merge(class_exists('Mutqan_Auth') ? (array) Mutqan_Auth::powers_for($m) : [], ['read', 'write'])));
        return ['id' => 'chatgpt', 'role' => $m, 'kind' => 'user', 'powers' => $pw, 'name' => 'ChatGPT', 'handle' => 'chatgpt'];
    }
    private static function err($code, $msg, $status) { return new WP_REST_Response(['ok' => false, 'error' => $code, 'message' => $msg], $status); }

    /* ------------------------------------------------------------------ REST */

    public static function routes() {
        register_rest_route(self::NS, '/gpt/openapi.json', ['methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => [__CLASS__, 'openapi']]);
        register_rest_route(self::NS, '/gpt/tools', ['methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function ($req) { return self::gate($req, function () { return ['mode' => self::mode(), 'tools' => self::catalog()]; }); }]);
        // MCP door (owner, 2026-12-18 — from the «oxygen-mcp-bridge» ChatGPT drafted): the same tools and the same key for
        // any MCP chat (Mistral Le Chat on the free plan, Claude…). /mcp with «Authorization: Bearer», or /mcp/<key> for a
        // chat that can't send a header.
        register_rest_route(self::NS, '/mcp', ['methods' => 'GET, POST, DELETE', 'permission_callback' => '__return_true', 'callback' => [__CLASS__, 'mcp']]);
        register_rest_route(self::NS, '/mcp/(?P<k>mqgpt_[a-f0-9]{48})', ['methods' => 'GET, POST, DELETE', 'permission_callback' => '__return_true', 'callback' => [__CLASS__, 'mcp']]);
        register_rest_route(self::NS, '/gpt/run', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => function ($req) { return self::gate($req, function () use ($req) { return self::run((array) ($req->get_json_params() ?: [])); }); }]);
    }

    private static function key_ok($req) {
        $h = (string) (self::cfg()['hash'] ?? '');
        if ($h === '') { return false; }
        $a = (string) $req->get_header('authorization');
        $k = preg_match('/^Bearer\s+(\S+)$/i', $a, $m) ? $m[1] : (string) $req->get_header('x-api-key');
        if ($k === '') { $k = (string) $req->get_param('k'); }
        return $k !== '' && hash_equals($h, hash('sha256', $k));
    }

    private static function gate($req, $fn) {
        if (!self::key_ok($req)) { return self::err('unauthorized', 'مفتاح ChatGPT غلط أو اتلغى. اعمل مفتاح جديد من oxygen11.com/gpt-setup', 401); }
        // 150 calls per 10 minutes is far above a person talking to ChatGPT; a loop stops here
        $n = (int) get_transient('mq_gpt_rate');
        if ($n > 150) { return self::err('rate', 'طلبات كتير في وقت قصير — استنى دقايق.', 429); }
        set_transient('mq_gpt_rate', $n + 1, 600);
        try {
            if (class_exists('Mutqan_Auth')) { Mutqan_Auth::reset_memo(); }
            $out = $fn();
            return new WP_REST_Response($out, 200);
        } catch (Mutqan_Error $e) {
            return self::err($e->slug, $e->getMessage(), 200);   // 200 so ChatGPT reads the reason instead of a bare failure
        } catch (Throwable $e) {
            return self::err('failed', $e->getMessage(), 200);
        }
    }

    /* ------------------------------------------------------------------ the tools */

    private static function own_tools() {
        $o = function ($props, $req = []) { return ['type' => 'object', 'properties' => (object) $props, 'required' => $req]; };
        $s = ['type' => 'string']; $n = ['type' => 'number'];
        $client = ['type' => 'object', 'description' => 'name (إجباري)، responsible (بعناية مين)، phone، city، district، vatNo', 'properties' => (object) ['name' => $s, 'responsible' => $s, 'phone' => $s, 'city' => $s, 'district' => $s, 'vatNo' => $s]];
        $items = ['type' => 'array', 'items' => ['type' => 'object', 'properties' => (object) ['name' => $s, 'specs' => $s, 'qty' => $n, 'price' => $n, 'unit' => $s], 'required' => ['name', 'price']]];
        return [
            ['name' => 'quote_create', 'description' => 'عرض سعر جديد (بيترقّم ويتسجل في «عروض الأسعار»): client، items [{name, specs (تفاصيل الشغل سطر لكل بند), qty, price}]، tax (false = بدون ضريبة)، extraNote (ملاحظة تحت الإجمالي)، stamped (بالختم)، validTill (YYYY-MM-DD). يحتاج تأكيد.', 'input_schema' => $o(['client' => $client, 'items' => $items, 'tax' => ['type' => 'boolean'], 'extraNote' => $s, 'remark' => $s, 'stamped' => ['type' => 'boolean'], 'validTill' => $s, 'branch' => $s], ['client', 'items'])],
            ['name' => 'quote_list', 'description' => 'سجل عروض الأسعار: q بحث بالاسم أو الرقم أو الجوال، status.', 'input_schema' => $o(['q' => $s, 'status' => $s])],
            ['name' => 'quote_get', 'description' => 'تفاصيل عرض سعر بالـ id.', 'input_schema' => $o(['id' => $s], ['id'])],
            ['name' => 'invoice_create', 'description' => 'فاتورة جديدة: type = normal (عادية) أو tax (ضريبية)، client {name, phone, vatNo}، items [{name, qty, price}]، pay (cash/transfer/card…)، orderId اختياري، stamped. بترجع viewUrl لينك الفاتورة للعميل. يحتاج تأكيد.', 'input_schema' => $o(['type' => ['type' => 'string', 'enum' => ['normal', 'tax']], 'client' => $client, 'items' => $items, 'pay' => $s, 'note' => $s, 'orderId' => $s, 'stamped' => ['type' => 'boolean']], ['client', 'items'])],
            ['name' => 'invoice_list', 'description' => 'سجل الفواتير: q بحث، type normal أو tax.', 'input_schema' => $o(['q' => $s, 'type' => $s])],
            ['name' => 'invoice_get', 'description' => 'تفاصيل فاتورة بالـ id ولينكها.', 'input_schema' => $o(['id' => $s], ['id'])],
            ['name' => 'order_create', 'description' => 'طلب صيانة جديد في السيستم (بيظهر في غرفة العمليات): name، phone (إجباري)، service (الخدمة)، address، time (الموعد المفضل)، units (عدد المكيفات)، note. يحتاج تأكيد.', 'input_schema' => $o(['name' => $s, 'phone' => $s, 'service' => $s, 'address' => $s, 'time' => $s, 'units' => $n, 'note' => $s, 'brand' => $s], ['phone', 'service'])],
            ['name' => 'wa_send', 'description' => 'رسالة واتساب لعميل أو فني من رقم الشركة في مركز الواتساب: phone، text. يحتاج تأكيد.', 'input_schema' => $o(['phone' => $s, 'text' => $s], ['phone', 'text'])],
            ['name' => 'wa_inbox', 'description' => 'آخر محادثات مركز الواتساب (اسم/رقم العميل، آخر رسالة، الرقم اللي جت عليه): limit، q بحث.', 'input_schema' => $o(['limit' => $n, 'q' => $s])],
        ];
    }

    /** Everything ChatGPT may call right now: our own tools + the in-app assistant's, filtered by the mode. */
    public static function catalog($p = null) {
        $p = $p ?: self::who(); $own = self::own_tools(); $names = array_column($own, 'name');
        $agent = class_exists('Mutqan_Agent') ? Mutqan_Agent::tools() : [];
        foreach ($agent as $t) {
            if (in_array($t['name'], $names, true)) { continue; }
            if (class_exists('Mutqan_Command') && !Mutqan_Command::allowed($t['name'], $p)) { continue; }
            if (in_array($t['name'], ['my_jobs', 'job_status', 'job_problem'], true)) { continue; }
            $own[] = $t; $names[] = $t['name'];
        }
        return array_map(function ($t) { return ['name' => $t['name'], 'description' => $t['description'], 'confirm' => $t['name'] === 'wp_update' || self::needs_confirm($t['name'], []), 'input' => $t['input_schema']]; }, $own);
    }

    private static function needs_confirm($name, $in) {
        if (in_array($name, self::CONFIRM, true)) { return true; }
        if (class_exists('Mutqan_Agent') && Mutqan_Agent::needs_confirm($name, (array) $in)) { return true; }
        return false;
    }

    private static function sig($tool, $in) { return hash('sha256', $tool . '|' . wp_json_encode($in)); }

    public static function run($b) {
        $tool = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($b['tool'] ?? '')));
        $in = is_array($b['input'] ?? null) ? $b['input'] : [];
        if ($tool === '') { throw new Mutqan_Error('bad_input', 'اكتب اسم الأداة (tool). هات القايمة من listTools.', 400); }
        if (!in_array($tool, array_column(self::catalog(), 'name'), true)) { throw new Mutqan_Error('forbidden', 'الأداة «' . $tool . '» مش متاحة لـ ChatGPT في الوضع ده (' . (self::mode() === 'owner' ? 'المالك' : 'العمليات') . ').', 403); }
        if (self::needs_confirm($tool, $in)) {
            $tok = preg_replace('/[^A-Za-z0-9]/', '', (string) ($b['confirm_token'] ?? ''));
            $want = get_transient('mq_gpt_c_' . $tok);   // the token has capitals too: dropping them made every confirmed action ask again
            if ($tok === '' || $want !== self::sig($tool, $in)) {
                $tok = wp_generate_password(16, false, false);
                set_transient('mq_gpt_c_' . $tok, self::sig($tool, $in), 1800);
                self::log($tool, $in, 'asked', '');
                return ['ok' => false, 'needs_confirmation' => true, 'confirm_token' => $tok,
                    'summary' => self::summary($tool, $in),
                    'next' => 'اعرض الملخص على علي واستنى موافقته الصريحة، وبعدها ابعت نفس tool ونفس input بالظبط ومعاهم confirm_token ده (صالح 30 دقيقة).'];
            }
            delete_transient('mq_gpt_c_' . $tok);
        }
        try {
            $out = self::exec($tool, $in);
            self::log($tool, $in, 'ok', '');
            return ['ok' => true, 'tool' => $tool, 'result' => $out];
        } catch (Throwable $e) {
            self::log($tool, $in, 'error', $e->getMessage());
            throw $e;
        }
    }

    private static function summary($tool, $in) {
        $j = function ($v) { return mb_substr(wp_json_encode($v, JSON_UNESCAPED_UNICODE), 0, 400); };
        $sum = function ($items) { $t = 0; foreach ((array) $items as $it) { $t += (float) ($it['qty'] ?? 1) * (float) ($it['price'] ?? 0); } return $t; };
        switch ($tool) {
            case 'quote_create': return 'عرض سعر جديد لـ «' . ($in['client']['name'] ?? '') . '» — ' . count((array) ($in['items'] ?? [])) . ' بند، الإجمالي قبل الضريبة ' . $sum($in['items'] ?? []) . ' ر.س' . (array_key_exists('tax', $in) && !$in['tax'] ? ' (بدون ضريبة)' : '');
            case 'invoice_create': return 'فاتورة ' . (($in['type'] ?? '') === 'tax' ? 'ضريبية' : 'عادية') . ' لـ «' . ($in['client']['name'] ?? '') . '» بـ ' . $sum($in['items'] ?? []) . ' ر.س — بتترقّم ومش بتتمسح (تتلغى بس).';
            case 'order_create': return 'طلب جديد: ' . ($in['name'] ?? '') . ' ' . ($in['phone'] ?? '') . ' — ' . ($in['service'] ?? '') . ' — ' . ($in['address'] ?? '');
            case 'wa_send': return 'واتساب إلى ' . ($in['phone'] ?? '') . ': «' . mb_substr((string) ($in['text'] ?? ''), 0, 300) . '»';
        }
        return $tool . ' ' . $j($in);
    }

    private static function exec($tool, $in, $p = null) {
        $p = $p ?: self::who();
        switch ($tool) {
            case 'quote_create':
                $in['staff'] = ['name' => (string) ($in['staffName'] ?? 'مهندس على')];
                $q = Mutqan_Quote::save($in, $p);
                return ['id' => $q['id'], 'number' => $q['number'] ?? '', 'totals' => $q['totals'] ?? null, 'open' => home_url('/staff/quotes'), 'note' => 'العرض اتسجل. ملف الـPDF بيتعمل من التطبيق: «عروض الأسعار» ← العرض ← حفظ PDF / واتساب PDF.'];
            case 'quote_list': return ['items' => array_slice(Mutqan_Quote::lst($in), 0, 40)];
            case 'quote_get': return Mutqan_Quote::get((string) ($in['id'] ?? ''));
            case 'invoice_create':
                $inv = Mutqan_Invoice::save($in, $p);
                return ['id' => $inv['id'], 'number' => $inv['number'] ?? '', 'type' => $inv['type'] ?? '', 'totals' => $inv['totals'] ?? null, 'viewUrl' => Mutqan_Invoice::view_url((string) $inv['id'])];
            case 'invoice_list': return ['items' => array_slice(Mutqan_Invoice::lst($in), 0, 40)];
            case 'invoice_get': return Mutqan_Invoice::get((string) ($in['id'] ?? ''));
            case 'order_create': return self::order_create($in);
            case 'wa_send': return self::wa_send((string) ($in['phone'] ?? ''), (string) ($in['text'] ?? ''));
            case 'wa_inbox': return self::wa_inbox($in);
        }
        if (!class_exists('Mutqan_Agent')) { throw new Mutqan_Error('unavailable', 'المساعد مش متحمّل.', 503); }
        $out = Mutqan_Agent::run_tool($tool, $in, $p);
        return $out;
    }

    private static function phone($v) {
        $d = preg_replace('/\D/', '', class_exists('Mutqan_Auth') ? Mutqan_Auth::fold_digits((string) $v) : (string) $v);
        if (strpos($d, '00') === 0) { $d = substr($d, 2); }
        if (strpos($d, '05') === 0 && strlen($d) === 10) { $d = '966' . substr($d, 1); } elseif (strlen($d) === 9 && $d[0] === '5') { $d = '966' . $d; }
        return $d;
    }

    private static function wa_send($phone, $text) {
        if (!class_exists('MWC_Route') || !class_exists('MWC_Rest') || !class_exists('MWC_Store')) { throw new Mutqan_Error('unavailable', 'مركز الواتساب مش على الموقع ده.', 503); }
        $phone = self::phone($phone); $text = trim($text);
        if (strlen($phone) < 11) { throw new Mutqan_Error('bad_input', 'رقم الواتساب ناقص.', 400); }
        if ($text === '') { throw new Mutqan_Error('bad_input', 'الرسالة فاضية.', 400); }
        $acc = MWC_Route::manager_account();
        if (!$acc) { throw new Mutqan_Error('unavailable', 'مفيش رقم واتساب متوصل في المركز دلوقتي.', 503); }
        $cid = MWC_Store::contact_upsert($phone, []);
        $chat = MWC_Store::chat_get_or_create($acc['id'], $cid);
        $GLOBALS['mwc_user_obj'] = MWC_Users::owner() + ['name' => 'ChatGPT'];
        $r = MWC_Rest::do_send($chat, ['type' => 'text', 'body' => mb_substr($text, 0, 3000)], 'ChatGPT');
        if (is_wp_error($r)) { throw new Mutqan_Error('send_failed', 'الإرسال فشل: ' . $r->get_error_message(), 502); }
        if (($r['status'] ?? '') === 'failed') { throw new Mutqan_Error('send_failed', 'الواتساب رفض الإرسال: ' . (string) ($r['error'] ?? ''), 502); }
        return ['sent' => true, 'to' => $phone, 'from' => (string) ($acc['phone'] ?? ''), 'line' => (string) ($acc['label'] ?? '')];
    }

    private static function wa_inbox($in) {
        if (!class_exists('MWC_Store')) { throw new Mutqan_Error('unavailable', 'مركز الواتساب مش على الموقع ده.', 503); }
        global $wpdb;
        $C = MWC_Store::t('chats'); $K = MWC_Store::t('contacts'); $A = MWC_Store::t('accounts');
        $lim = max(1, min(40, (int) ($in['limit'] ?? 15))); $q = trim((string) ($in['q'] ?? ''));
        $w = $q !== '' ? $wpdb->prepare(' AND (k.name LIKE %s OR k.push_name LIKE %s OR k.wa_id LIKE %s OR c.preview LIKE %s)', ...array_fill(0, 4, '%' . $wpdb->esc_like($q) . '%')) : '';
        $rows = $wpdb->get_results("SELECT c.id, c.last_ts, c.preview, k.wa_id, k.name, k.push_name, a.label FROM $C c JOIN $K k ON k.id=c.contact_id LEFT JOIN $A a ON a.id=c.account_id WHERE 1=1$w ORDER BY c.last_ts DESC LIMIT $lim", ARRAY_A);
        return ['chats' => array_map(function ($r) { return ['name' => $r['name'] ?: (string) $r['push_name'], 'phone' => (string) $r['wa_id'], 'line' => (string) $r['label'], 'last' => wp_date('Y-m-d H:i', (int) $r['last_ts']), 'preview' => mb_substr((string) $r['preview'], 0, 160)]; }, (array) $rows)];
    }

    private static function order_create($in) {
        $phone = self::phone($in['phone'] ?? '');
        if (strlen($phone) < 11) { throw new Mutqan_Error('bad_input', 'رقم العميل ناقص.', 400); }
        $service = mb_substr(trim((string) ($in['service'] ?? '')), 0, 160);
        if ($service === '') { throw new Mutqan_Error('bad_input', 'اكتب الخدمة.', 400); }
        $sys = ['id' => 'system', 'role' => 'owner', 'powers' => ['read', 'write', 'manage'], 'kind' => 'user'];
        // a price said to ChatGPT is a note for operations, never the order's price: the floor rules stay with the app
        $order = array_filter([
            'status' => 'new', 'source' => 'chatgpt', 'clientName' => mb_substr(trim((string) ($in['name'] ?? '')), 0, 80), 'clientPhone' => $phone,
            'service' => $service, 'address' => mb_substr(trim((string) ($in['address'] ?? '')), 0, 160), 'preferredTime' => mb_substr(trim((string) ($in['time'] ?? '')), 0, 120),
            'brand' => preg_replace('/[^a-z0-9]/', '', strtolower((string) ($in['brand'] ?? ''))) ?: 'oxygen', 'qty' => is_numeric($in['units'] ?? null) ? (int) $in['units'] : null,
            'note' => trim('🤖 اتسجل من ChatGPT' . (trim((string) ($in['note'] ?? '')) !== '' ? "\n" . mb_substr(trim((string) $in['note']), 0, 400) : '')),
            'createdAt' => gmdate('c'), 'statusHistory' => [['status' => 'new', 'at' => gmdate('c'), 'by' => 'chatgpt']],
        ], static function ($v) { return $v !== null && $v !== ''; });
        $doc = Mutqan_Store::insert('orders', $order, null, [], $sys);
        $id = (string) ($doc['id'] ?? '');
        $o = $id ? Mutqan_Store::get_raw('orders', $id) : [];
        return ['id' => $id, 'number' => $o['number'] ?? ($o['orderNumber'] ?? ''), 'open' => home_url('/staff/order/' . rawurlencode($id)), 'next' => 'لو عايز توجّهه لفني: order_assign بـ id ده و techId من techs_list.'];
    }

    /* ------------------------------------------------------------------ MCP (streamable HTTP, JSON answers) */

    private static function rpc($id, $result, $err = null) {
        $b = ['jsonrpc' => '2.0', 'id' => $id];
        if ($err) { $b['error'] = $err; } else { $b['result'] = $result; }
        return $b;
    }

    public static function mcp($req) {
        if (!self::key_ok($req)) { return new WP_REST_Response(['error' => 'unauthorized', 'message' => 'مفتاح غلط أو اتلغى — اعمل مفتاح من oxygen11.com/gpt-setup'], 401); }
        if ($req->get_method() === 'GET') { $r = new WP_REST_Response(['error' => 'no SSE stream; POST JSON-RPC here'], 405); $r->header('Allow', 'POST, DELETE'); return $r; }
        if ($req->get_method() === 'DELETE') { return new WP_REST_Response(null, 204); }
        $n = (int) get_transient('mq_gpt_rate');
        if ($n > 150) { return new WP_REST_Response(self::rpc(null, null, ['code' => -32000, 'message' => 'طلبات كتير — استنى دقايق.']), 429); }
        set_transient('mq_gpt_rate', $n + 1, 600);
        $body = json_decode((string) $req->get_body(), true);
        if (!is_array($body)) { return new WP_REST_Response(self::rpc(null, null, ['code' => -32700, 'message' => 'Parse error']), 400); }
        $batch = isset($body[0]); $out = [];
        foreach ($batch ? $body : [$body] as $m) {
            $r = is_array($m) ? self::mcp_one($m) : self::rpc(null, null, ['code' => -32600, 'message' => 'Invalid request']);
            if ($r !== null) { $out[] = $r; }
        }
        if (!$out) { return new WP_REST_Response(null, 202); }
        $res = new WP_REST_Response($batch ? $out : $out[0], 200);
        $res->header('Mcp-Session-Id', 'oxygen'); $res->header('Cache-Control', 'no-store');
        return $res;
    }

    private static function mcp_one($m) {
        $id = $m['id'] ?? null; $method = (string) ($m['method'] ?? ''); $p = is_array($m['params'] ?? null) ? $m['params'] : [];
        if (!array_key_exists('id', $m)) { return null; }   // a notification: nothing to answer
        switch ($method) {
            case 'initialize':
                $want = (string) ($p['protocolVersion'] ?? '');
                return self::rpc($id, ['protocolVersion' => in_array($want, ['2024-11-05', '2025-03-26', '2025-06-18', '2025-11-25'], true) ? $want : '2025-06-18',
                    'capabilities' => ['tools' => ['listChanged' => false]], 'serverInfo' => ['name' => 'oxygen-mutqan', 'version' => '1.0.0'],
                    'instructions' => self::instructions()]);
            case 'ping': return self::rpc($id, (object) []);
            case 'tools/list':
                $tools = [];
                foreach (self::catalog() as $t) {
                    $sch = is_array($t['input']) ? $t['input'] : ['type' => 'object'];
                    $props = (array) ($sch['properties'] ?? []);
                    // the yes-token rides along as one more argument, so a chat that only fills the schema can send it back
                    if ($t['confirm']) { $props['confirm_token'] = ['type' => 'string', 'description' => 'فاضي في أول مرة. بعد ما علي يوافق على الملخص: الـconfirm_token اللي رجع.']; }
                    $sch['properties'] = (object) $props;
                    if (empty($sch['required'])) { unset($sch['required']); }
                    $tools[] = ['name' => $t['name'], 'description' => $t['description'] . ($t['confirm'] ? ' (يحتاج موافقة علي: أول نداء بيرجع ملخص و confirm_token)' : ''), 'inputSchema' => $sch];
                }
                return self::rpc($id, ['tools' => $tools]);
            case 'tools/call':
                $args = is_array($p['arguments'] ?? null) ? $p['arguments'] : [];
                $tok = isset($args['confirm_token']) ? (string) $args['confirm_token'] : '';
                unset($args['confirm_token']);
                if (isset($args['input']) && is_array($args['input']) && count($args) === 1) { $args = $args['input']; }
                try {
                    if (class_exists('Mutqan_Auth')) { Mutqan_Auth::reset_memo(); }
                    $r = self::run(['tool' => (string) ($p['name'] ?? ''), 'input' => $args, 'confirm_token' => $tok]);
                    return self::rpc($id, ['content' => [['type' => 'text', 'text' => wp_json_encode($r, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]], 'structuredContent' => $r, 'isError' => false]);
                } catch (Throwable $e) {
                    return self::rpc($id, ['content' => [['type' => 'text', 'text' => $e->getMessage()]], 'isError' => true]);
                }
        }
        return self::rpc($id, null, ['code' => -32601, 'message' => 'Method not found: ' . $method]);
    }

    /* ------------------------------------------------------------------ log */

    private static function log($tool, $in, $st, $err) {
        $L = get_option(self::LOG, []); $L = is_array($L) ? $L : [];
        $L[] = ['at' => time(), 'tool' => $tool, 'st' => $st, 'err' => mb_substr((string) $err, 0, 200), 'in' => mb_substr(wp_json_encode($in, JSON_UNESCAPED_UNICODE), 0, 300)];
        update_option(self::LOG, array_slice($L, -300), false);
        $c = self::cfg(); $c['last'] = time(); update_option(self::OPT, $c, false);
    }

    /* ------------------------------------------------------------------ owner side (through /ops, logged-in owner) */

    public static function op($op, $in, $p) {
        if ($op === 'gpt_paste' || $op === 'gpt_prompt') { return self::paste_op($op, $in, $p); }
        if (($p['role'] ?? '') !== 'owner') { throw new Mutqan_Error('forbidden', 'ربط ChatGPT للمالك بس.', 403); }
        $c = self::cfg();
        switch ($op) {
            case 'gpt_status': break;
            case 'gpt_key':
                $k = 'mqgpt_' . bin2hex(random_bytes(24));
                $c['hash'] = hash('sha256', $k); $c['at'] = time(); update_option(self::OPT, $c, false);
                return self::status() + ['key' => $k];
            case 'gpt_revoke': unset($c['hash']); update_option(self::OPT, $c, false); break;
            case 'gpt_mode': $c['mode'] = ($in['mode'] ?? '') === 'owner' ? 'owner' : 'operations'; update_option(self::OPT, $c, false); break;
            default: throw new Mutqan_Error('bad_input', 'أمر غير معروف.', 400);
        }
        return self::status();
    }
    /* ------------------------------------------------------------------ «أوامر ChatGPT» (free ChatGPT, copy and paste) */

    /** The tools worth pasting: the ones that do something (reads stay in the app). */
    const PASTE = ['quote_create', 'invoice_create', 'order_create', 'wa_send', 'order_assign', 'order_hold', 'order_update', 'tech_notify', 'customer_notify', 'expense_add', 'intake_set'];

    /** Every «<<<OXYGEN … OXYGEN>>>» block (or a bare JSON command / list) in what ChatGPT wrote. */
    public static function parse($text) {
        $text = str_replace(["\r", '“', '”'], ['', '"', '"'], (string) $text);
        $blocks = preg_match_all('/<<<\s*OXYGEN\s*(.*?)\s*OXYGEN\s*>>>/su', $text, $m) ? $m[1] : [];
        if (!$blocks && preg_match('/```(?:json)?\s*(.*?)```/su', $text, $mm)) { $blocks = [$mm[1]]; }
        if (!$blocks) { $blocks = [$text]; }
        $out = [];
        foreach ($blocks as $b) {
            $j = json_decode(trim($b), true);
            if (!is_array($j)) { $out[] = ['error' => 'الأمر مش مكتوب صح (JSON). اطلب من ChatGPT يكتبه تاني بالشكل المتفق عليه.']; continue; }
            foreach (isset($j['tool']) ? [$j] : (isset($j[0]) ? $j : (isset($j['commands']) ? (array) $j['commands'] : [$j])) as $c) {
                $out[] = is_array($c) && !empty($c['tool']) ? ['tool' => preg_replace('/[^a-z0-9_]/', '', strtolower((string) $c['tool'])), 'input' => is_array($c['input'] ?? null) ? $c['input'] : []] : ['error' => 'أمر من غير اسم أداة (tool).'];
            }
        }
        return array_slice($out, 0, 10);
    }

    private static function paste_op($op, $in, $p) {
        if (!in_array($p['role'] ?? '', ['owner', 'operations'], true)) { throw new Mutqan_Error('forbidden', 'أوامر ChatGPT للمالك والعمليات.', 403); }
        $allowed = array_values(array_intersect(self::PASTE, array_column(self::catalog($p), 'name')));
        if ($op === 'gpt_prompt') { return ['prompt' => self::paste_prompt($p, $allowed)]; }
        $cmds = self::parse((string) ($in['text'] ?? ''));
        $run = !empty($in['run']);
        $res = [];
        foreach ($cmds as $c) {
            if (isset($c['error'])) { $res[] = ['ok' => false, 'error' => $c['error']]; continue; }
            if (!in_array($c['tool'], $allowed, true)) { $res[] = ['ok' => false, 'tool' => $c['tool'], 'error' => 'الأمر «' . $c['tool'] . '» مش من أوامر اللصق المسموحة.']; continue; }
            $row = ['tool' => $c['tool'], 'summary' => self::summary($c['tool'], $c['input'])];
            if ($run) {
                try { $row['result'] = self::exec($c['tool'], $c['input'], $p + ['name' => $p['name'] ?? 'ChatGPT']); $row['ok'] = true; self::log('paste:' . $c['tool'], $c['input'], 'ok', ''); }
                catch (Throwable $e) { $row['ok'] = false; $row['error'] = $e->getMessage(); self::log('paste:' . $c['tool'], $c['input'], 'error', $e->getMessage()); }
            } else { $row['ok'] = true; }
            $res[] = $row;
        }
        return ['run' => $run, 'items' => $res];
    }

    private static function paste_prompt($p, $allowed) {
        $by = []; foreach (self::catalog($p) as $t) { $by[$t['name']] = $t; }
        $lines = [];
        foreach ($allowed as $n) {
            $props = array_keys((array) ($by[$n]['input']['properties'] ?? []));
            $lines[] = '- ' . $n . ' — ' . preg_replace('/\s*يحتاج تأكيد\.?/u', '', $by[$n]['description']) . ' (الحقول: ' . implode(', ', $props) . ')';
        }
        return "إنت مساعد مكتب لشركة أكسجين/أكسجين لصيانة المكيفات في مكة وجدة. صاحب الشغل علي، وبيكلمك بالمصري.\n"
            . "لما علي يطلب حاجة تتنفذ في السيستم (عرض سعر، فاتورة، طلب، رسالة واتساب، توجيه لفني…) اكتب الأمر في بلوك بالشكل ده بالظبط، وهو هينسخه ويلزقه في «أوامر ChatGPT» في تطبيق أكسجين:\n"
            . "<<<OXYGEN\n{\"tool\": \"اسم_الأمر\", \"input\": { … }}\nOXYGEN>>>\n"
            . "- JSON سليم بس جوه البلوك، من غير تعليقات. ممكن أكتر من بلوك لو أكتر من أمر.\n"
            . "- ما تألفش أرقام ولا أسعار ولا أرقام تليفونات: لو حاجة ناقصة اسأل علي الأول.\n"
            . "- العملة ريال سعودي، والتليفون زي ما علي كتبه (05xxxxxxxx).\n"
            . "- مثال عرض سعر: <<<OXYGEN\n{\"tool\":\"quote_create\",\"input\":{\"client\":{\"name\":\"أرامكس - فرع\",\"responsible\":\"المهندس رائد\"},\"items\":[{\"name\":\"صيانة مكيف دولابي\",\"specs\":\"فحص الكهرباء\\nشحن فريون\",\"qty\":1,\"price\":3000}],\"tax\":false,\"extraNote\":\"في حالة طلب الضريبة يضاف 15%\",\"stamped\":true}}\nOXYGEN>>>\n"
            . "الأوامر المتاحة:\n" . implode("\n", $lines);
    }

    private static function status() {
        $c = self::cfg(); $L = get_option(self::LOG, []);
        return ['linked' => !empty($c['hash']), 'at' => (int) ($c['at'] ?? 0), 'last' => (int) ($c['last'] ?? 0), 'mode' => self::mode(), 'schema' => rest_url(self::NS . '/gpt/openapi.json'),
            'tools' => count(self::catalog()), 'log' => array_reverse(array_slice(is_array($L) ? $L : [], -40))];
    }

    /* ------------------------------------------------------------------ OpenAPI for the GPT Action */

    public static function openapi() {
        $names = array_column(self::catalog(), 'name');
        $spec = [
            'openapi' => '3.1.0',
            'info' => ['title' => 'Oxygen / Mutqan office', 'version' => '1.0.0', 'description' => 'Run the Oxygen/Mutqan AC maintenance office: quotes, invoices, orders, technicians, WhatsApp.'],
            'servers' => [['url' => rtrim(rest_url(self::NS), '/')]],
            'paths' => [
                '/gpt/tools' => ['get' => ['operationId' => 'listTools', 'summary' => 'List the tools you can run, with their inputs. Call it first in every conversation.',
                    'responses' => ['200' => ['description' => 'tools', 'content' => ['application/json' => ['schema' => ['type' => 'object']]]]]]],
                '/gpt/run' => ['post' => ['operationId' => 'runTool', 'summary' => 'Run one tool. If the answer has needs_confirmation, show summary to the user, wait for an explicit yes, then call again with the same tool, the same input and confirm_token.',
                    'x-openai-isConsequential' => true,
                    'requestBody' => ['required' => true, 'content' => ['application/json' => ['schema' => ['type' => 'object', 'required' => ['tool'], 'properties' => [
                        'tool' => ['type' => 'string', 'enum' => $names],
                        'input' => ['type' => 'object', 'description' => 'The tool input as listTools describes it.', 'additionalProperties' => true],
                        'confirm_token' => ['type' => 'string', 'description' => 'Only on the second call of a tool that needed confirmation.'],
                    ]]]]],
                    'responses' => ['200' => ['description' => 'result', 'content' => ['application/json' => ['schema' => ['type' => 'object']]]]]]],
            ],
            'components' => ['schemas' => (object) [], 'securitySchemes' => ['bearer' => ['type' => 'http', 'scheme' => 'bearer']]],
            'security' => [['bearer' => []]],
        ];
        $r = new WP_REST_Response($spec, 200); $r->header('Cache-Control', 'no-store');
        return $r;
    }

    /* ------------------------------------------------------------------ /gpt-setup/ page */

    public static function instructions() {
        return "إنت «مدير المكتب» لشركة أكسجين/أكسجين لصيانة المكيفات في مكة وجدة، وبتشتغل جوه السيستم بتاعها عن طريق الأكشن (listTools و runTool). صاحب الشغل اسمه علي، وبيكلمك بالمصري.\n"
            . "- في أول كل محادثة نادي listTools عشان تعرف الأدوات ومدخلاتها، وما تخمنش أسماء أدوات.\n"
            . "- أي حاجة عن الطلبات أو العملاء أو الفنيين أو الفواتير أو العروض أو الواتساب: هاتها من السيستم بالأدوات، وما تألفش أرقام ولا أسماء ولا أسعار.\n"
            . "- لما الرد يرجع needs_confirmation: اعرض summary على علي بالحرف واستنى «أيوه/موافق» صريحة، وبعدين ابعت نفس tool ونفس input بالظبط ومعاهم confirm_token. ما تأكدش من نفسك أبدًا.\n"
            . "- عرض السعر: quote_create بـ client {name, responsible} و items [{name, specs, qty, price}] و tax=false لو بدون ضريبة، و extraNote لأي ملاحظة زي «في حالة طلب الضريبة يضاف 15%». بعدها قول لعلي رقم العرض وإن الـPDF من التطبيق.\n"
            . "- الفاتورة: invoice_create، وابعت لعلي viewUrl. توجيه طلب لفني: techs_list وبعدين order_assign. رسالة لعميل أو فني: wa_send.\n"
            . "- لو أداة رجّعت error، قول لعلي السبب زي ما هو وما تعيدش نفس الطلب أكتر من مرة.\n"
            . "- ردودك قصيرة بالمصري.";
    }

    public static function serve_setup() {
        $path = trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
        if ($path !== 'gpt-setup') { return; }
        nocache_headers(); header('Content-Type: text/html; charset=utf-8'); header('X-Robots-Tag: noindex');
        $api = esc_url(rest_url('mutqan/v1/ops')); $schema = esc_url(rest_url(self::NS . '/gpt/openapi.json'));
        $ins = wp_json_encode(self::instructions(), JSON_UNESCAPED_UNICODE);
        echo '<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ربط ChatGPT</title><style>'
            . 'body{font-family:system-ui,Tahoma;background:#0b141a;color:#e9edef;margin:0;padding:16px;line-height:1.7}main{max-width:720px;margin:auto}h1{font-size:20px}.c{background:#1f2c34;border-radius:14px;padding:14px;margin:12px 0}'
            . 'button{background:#00a884;color:#111;border:0;border-radius:10px;padding:10px 14px;font:inherit;font-weight:700;cursor:pointer;margin:4px 0}button.g{background:#2a3942;color:#e9edef}button.r{background:#dc2626;color:#fff}'
            . 'code,textarea,input{direction:ltr;display:block;width:100%;box-sizing:border-box;background:#111b21;color:#e9edef;border:1px solid #2a3942;border-radius:8px;padding:8px;font:13px monospace;word-break:break-all}textarea{height:150px;direction:rtl;font-family:inherit}'
            . 'ol li{margin:6px 0}.m{color:#8696a0;font-size:13px}.ok{color:#22c55e}.no{color:#f59e0b}table{width:100%;font-size:12.5px;border-collapse:collapse}td{border-bottom:1px solid #2a3942;padding:4px}</style></head><body><main>'
            . '<h1>🤖 ربط ChatGPT بالسيستم</h1><div id="b" class="c">جاري التحميل…</div>'
            . '<div class="c"><b>الخطوات (مرة واحدة، من الكمبيوتر أسهل)</b><ol>'
            . '<li>ادخل <b>chatgpt.com</b> ← Explore GPTs ← <b>Create</b> ← تبويب <b>Configure</b>. (عمل GPT خاص بيحتاج اشتراك ChatGPT مدفوع زي Plus).</li>'
            . '<li>Name: «مدير أكسجين». وفي <b>Instructions</b> الصق النص ده:<textarea id="ins" readonly></textarea><button class="g" data-cp="ins">📋 نسخ التعليمات</button></li>'
            . '<li>تحت ← <b>Create new action</b> ← <b>Import from URL</b> والصق:<code id="sch">' . $schema . '</code><button class="g" data-cp="sch">📋 نسخ الرابط</button></li>'
            . '<li><b>Authentication</b> ← API Key ← Auth Type: <b>Bearer</b> ← والصق المفتاح اللي هيظهر فوق لما تدوس «اعمل مفتاح».</li>'
            . '<li>Privacy policy: <code>' . esc_html(home_url('/')) . '</code></li>'
            . '<li>دوس <b>Create</b> واختار <b>Only me</b> (ما تخليهوش عام — المفتاح بيدير شغلك).</li>'
            . '<li>جرّب تقوله: «هات طلبات النهارده» أو «اعمل عرض سعر لفرع أرامكس…».</li></ol>'
            . '<div class="c"><b>🔌 ربط أي شات بيدعم MCP (زي Le Chat من Mistral — مجاني)</b><p>عنوان MCP:</p><code id="mcp">' . esc_url(rest_url(self::NS . '/mcp')) . '</code><button class="g" data-cp="mcp">📋 نسخ</button><p class="m">والمصادقة Bearer بنفس المفتاح. لو الشات ما فيهوش خانة مفتاح: استخدم العنوان ده وزوّد في آخره <code style="display:inline">/</code> + المفتاح.</p></div>'
            . '<p class="m">ChatGPT بيسألك «Allow» قبل أي أمر، والسيستم نفسه بيرجع له ملخص ويستنى موافقتك قبل أي رسالة لعميل أو فاتورة أو عرض أو طلب أو إسناد.</p></div>'
            . '<script>const API=' . wp_json_encode($api) . ',INS=' . $ins . ';const $=s=>document.querySelector(s);$("#ins").value=INS;'
            . 'document.querySelectorAll("[data-cp]").forEach(b=>b.onclick=()=>{const e=$("#"+b.dataset.cp);navigator.clipboard.writeText(e.value||e.textContent);b.textContent="✅ اتنسخ";});'
            . 'const esc=t=>String(t??"").replace(/[&<>"]/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;","\\"":"&quot;"}[c]));'
            . 'async function op(o,x){const h={"Content-Type":"application/json"};try{if(localStorage.mutqan_token)h["X-Mutqan-Token"]=localStorage.mutqan_token;if(localStorage.mutqan_anon)h["X-Mutqan-Anon"]=localStorage.mutqan_anon}catch(e){}const r=await fetch(API,{method:"POST",headers:h,body:JSON.stringify(Object.assign({op:o},x||{}))});const j=await r.json();if(j.error)throw new Error(j.error.message||j.error.code);return j.data}'
            . 'function draw(s,key){const d=t=>t?new Date(t*1000).toLocaleString("ar-EG"):"—";$("#b").innerHTML=(s.linked?"<p class=ok>✅ فيه مفتاح شغال (اتعمل "+d(s.at)+") — آخر استخدام: "+d(s.last)+"</p>":"<p class=no>⚠️ لسه مفيش مفتاح — ChatGPT مش هيقدر يدخل.</p>")'
            . '+(key?"<p><b>المفتاح (بيظهر مرة واحدة بس — انسخه دلوقتي وحطه في ChatGPT):</b></p><code id=k>"+esc(key)+"</code><button class=g data-cp=k>📋 نسخ المفتاح</button>":"")'
            . '+"<p>صلاحية ChatGPT: <b>"+(s.mode==="owner"?"المالك (كل حاجة، والمهم بتأكيدك)":"العمليات (من غير مسح طلبات ولا تغيير أسعار ولا إعدادات)")+"</b> — "+s.tools+" أداة</p>"'
            . '+"<button id=mk>"+(s.linked?"🔄 اعمل مفتاح جديد (القديم يتلغي)":"🔑 اعمل مفتاح")+"</button> "+(s.linked?"<button class=r id=rv>⛔ اقطع ChatGPT</button> ":"")+"<button class=g id=md>"+(s.mode==="owner"?"خليه «العمليات»":"خليه «المالك»")+"</button>"'
            . '+(s.log.length?"<p><b>آخر اللي عمله:</b></p><table>"+s.log.map(l=>"<tr><td>"+d(l.at)+"</td><td>"+esc(l.tool)+"</td><td>"+(l.st==="ok"?"✅":l.st==="asked"?"❓ مستني موافقتك":"❌ "+esc(l.err))+"</td></tr>").join("")+"</table>":"");'
            . 'document.querySelectorAll("#b [data-cp]").forEach(b=>b.onclick=()=>{navigator.clipboard.writeText($("#"+b.dataset.cp).textContent);b.textContent="✅ اتنسخ";});'
            . '$("#mk").onclick=async()=>{if(s.linked&&!confirm("المفتاح القديم هيبطل وهتحتاج تحط الجديد في ChatGPT. تكمل؟"))return;try{const r=await op("gpt_key");draw(r,r.key)}catch(e){alert(e.message)}};'
            . 'if($("#rv"))$("#rv").onclick=async()=>{if(!confirm("تقطع ChatGPT عن السيستم دلوقتي؟"))return;draw(await op("gpt_revoke"))};'
            . '$("#md").onclick=async()=>{const m=s.mode==="owner"?"operations":"owner";if(m==="owner"&&!confirm("ChatGPT هيقدر كمان يمسح طلبات ويغيّر الأسعار والإعدادات (بعد موافقتك على كل أمر). تكمل؟"))return;draw(await op("gpt_mode",{mode:m}))};}'
            . 'op("gpt_status").then(s=>draw(s)).catch(e=>{$("#b").innerHTML="<p class=no>"+esc(e.message)+"</p><p>افتح الصفحة دي من نفس المتصفح اللي داخل منه على التطبيق بحساب المالك (oxygen11.com).</p>"});</script></main></body></html>';
        exit;
    }
}
