<?php
if (!defined('ABSPATH')) { exit; }

/**
 * Who may read / write what. The browser can ask for anything; this class decides.
 *
 * Principal: ['id' => string, 'role' => ?string, 'kind' => 'user'|'anon'|'guest', 'powers' => string[]]
 *   - role: owner | operations | supervisor | technician (null for customers and visitors)
 *   - powers: subset of read|write|manage granted to the role (owner has everything)
 */
final class Mutqan_Policy {
    const STAFF_ROLES = ['owner', 'operations', 'supervisor', 'technician'];
    const OWNER_ONLY_AI_KEYS = ['globalPolicy', 'permissions', 'providers', 'costs', 'privacy'];

    /** collection => [read, insert, update, delete]. See can() for each rule's meaning. */
    private static function rules($coll) {
        static $R = null;
        if ($R === null) {
            $pub = ['public', 'write', 'write', 'write'];
            $R = [
                'pricing' => $pub, 'offers' => $pub, 'ac_media' => $pub, 'products' => $pub, 'coverage' => $pub,
                'warranty_policy' => $pub, 'payment_methods' => $pub, 'wa_numbers' => $pub,
                'notify_settings' => $pub, 'ai_settings' => $pub,
                'used_ac' => $pub, 'schedule_cfg' => $pub,
                'used_ac_private' => ['read', 'write', 'write', 'write'], 'used_offers' => ['read', 'write', 'write', 'write'], 'order_seals' => ['read', 'write', 'write', 'write'], 'pay_links' => ['read', 'write', 'write', 'write'],
                'assignment_settings' => ['staff', 'write', 'write', 'write'], 'tech_pay' => ['staff', 'write', 'write', 'write'],
                'pricing_internal' => ['read', 'write', 'write', 'write'], 'site_logins' => ['read', 'write', 'write', 'write'], 'settlements' => ['tech_own', 'write', 'write', 'write'],
                // Per-technician money & terms (owner order 2026-11-22): mode (commission / prepaid), share, freeze, score boost,
                // payout account, contract. The office writes it; a technician reads his own only.
                'tech_wallet' => ['tech_own', 'write', 'write', 'owner'],
                // His «موافق» on the contract, written by himself, kept for ever.
                'tech_contract_acks' => ['tech_own', 'authed', 'owner', 'owner'],
                // Field notes / reminders / road warnings (Mutqan_Fieldops): the office reads them all, a technician through /field.
                'field_posts' => ['read', 'write', 'write', 'owner'],
                // «حوّل مستحقاتي»: asked by the technician (server-written), settled by the office.
                'payout_requests' => ['tech_own', 'write', 'write', 'owner'], 'order_msgs' => ['chat', 'anon_ok', 'write', 'write'], 'stock_items' => ['read', 'write', 'write', 'write'], 'stock_moves' => ['read', 'write', 'write', 'write'],
                'tech_profiles' => ['staff', 'authed', 'creator_or_write', 'owner'],
                'tech_applications' => ['creator_or_read', 'authed', 'write', 'write'],
                'orders' => ['orders', 'anon_ok', 'orders', 'owner'],   // delete: the owner only (owner order 2026-11-19)
                'customers' => ['creator_or_read', 'authed', 'creator_or_write', 'write'],
                'handoffs' => ['creator_or_read', 'anon_ok', 'staff_or_creator', 'write'],
                // A call is seen and answered by its caller, operations, and the one person it rings (`toUser`, set by Mutqan_Callnet).
                'calls' => ['call', 'anon_ok', 'call', 'write'],
                // Hotline register (written by operations): who called, the code given to the caller, and what he was linked to.
                'call_log' => ['read', 'write', 'write', 'write'], 'call_contacts' => ['read', 'write', 'write', 'write'],
                'notifications' => ['creator_or_read', 'authed', 'target_or_write', 'write'],
                'warranties' => ['read', 'write', 'write', 'owner'],
                // Yearly maintenance contracts (Mutqan_Growth, owner 2026-11-23): the office writes them, visits become orders.
                'contracts' => ['read', 'write', 'write', 'owner'],
                'warranty_claims' => ['creator_or_read', 'authed', 'write', 'write'],
                'wa_threads' => ['read', 'write', 'write', 'write'], 'wa_msgs' => ['read', 'write', 'write', 'write'], 'wa_bot' => ['read', 'write', 'write', 'write'],
                'wa_outbox' => ['read', 'write', 'write', 'write'],
                'customer_profiles' => ['read', 'write', 'write', 'write'],
                'shops' => ['staff', 'write', 'write', 'write'],
                // The permanent customer ledger (Mutqan_Ledger): read by the staff, written by the server, removed by the owner only.
                'client_ledger' => ['read', 'owner', 'owner', 'owner'],
                // Invoices (Mutqan_Invoice): issued by the server only, read by the staff, never deleted (voided by the owner).
                'invoices' => ['read', 'owner', 'owner', 'owner'],
                // Quotations and their saved wordings (Mutqan_Quote): written by the server, read by the staff.
                'quotes' => ['read', 'owner', 'owner', 'owner'],
                'quote_snippets' => ['read', 'owner', 'owner', 'owner'],
                // Customers & companies (Mutqan_Accounts) and their papers (Mutqan_Vault): through the server only.
                'accounts' => ['read', 'owner', 'owner', 'owner'],
                'vault_files' => ['owner', 'owner', 'owner', 'owner'],
                // The company's photos and videos of real work (Mutqan_Library): through the server only.
                'works' => ['read', 'owner', 'owner', 'owner'],
                // Pins the owner and operations drop on the map: a customer, an old customer, a technician, a shop…
                'client_pins' => ['read', 'write', 'write', 'write'],
                'wa_leads' => ['read', 'anon_ok', 'write', 'write'],
                'ai_logs' => ['read', 'anon_ok', 'write', 'write'],
                '_ai_usage' => ['read', 'anon_ok', 'write', 'write'],
                '_ai_audit' => ['read', 'anon_ok', 'write', 'write'],
                '_push' => ['never', 'never', 'never', 'never'],
                '_device_links' => ['never', 'never', 'never', 'never'],   // one-device activation links (codes): server-only
                'expenses' => ['read', 'write', 'write', 'write'],
                'phone_inbox' => ['read', 'never', 'write', 'write'],
                '_coach_tickets' => ['read', 'never', 'write', 'write'],   // requests for Claude Code to step in (Mutqan_Coach): written by the server   // WhatsApp notifications seen by team phones (Mutqan_Native): written by the server
                '_ai_memory' => ['never', 'never', 'never', 'never'],
                '_push_subs' => ['never', 'never', 'never', 'never'],
                '_relay' => ['never', 'never', 'never', 'never'],   // hotline voice clips in transit (10 minutes): server-only   // each device's Web Push subscription: server-only   // the order assistant's memory of customers and cases: server-only
            ];
        }
        return $R[$coll] ?? ['creator_or_read', 'authed', 'creator_or_write', 'write'];
    }

    public static function is_staff($p) { return !empty($p['role']) && in_array($p['role'], self::STAFF_ROLES, true); }
    public static function has_power($p, $power) {
        if (($p['role'] ?? null) === 'owner') { return true; }
        return in_array($power, $p['powers'] ?? [], true);
    }

    private static function jx($field) {
        $path = '$.' . $field;
        return Mutqan_Store::is_sqlite() ? "json_extract(data,'$path')" : "JSON_UNQUOTE(JSON_EXTRACT(data,'$path'))";
    }
    private static function jx_null($field) {
        $e = self::jx($field);
        return Mutqan_Store::is_sqlite() ? "$e IS NULL" : "($e IS NULL OR $e='null')";
    }

    /* ------------------------------------------------------------------ read scope (SQL) */

    /** @return array [string where-clause ('' = no restriction, '0' = nothing visible), array params] */
    /** Internal principal used by server code (push queue). Real ids are 'u-…' / 'anon-…', so nobody can claim it. */
    private static function is_system($p) { return ($p['id'] ?? '') === 'system'; }

    public static function read_clause($coll, $p) {
        if (self::is_system($p)) { return ['', []]; }
        $rule = self::rules($coll)[0];
        $me = $p['id'];
        $isUser = ($p['kind'] ?? '') !== 'guest';
        switch ($rule) {
            case 'public': return ['', []];
            case 'staff': return self::is_staff($p) ? ['', []] : ['0', []];
            case 'read': return self::has_power($p, 'read') ? ['', []] : ['0', []];
            // Money between the company and one technician: the office sees every line, a technician
            // sees his own and nobody else's — he needs to know what he handed over, not what a
            // colleague earned.
            case 'tech_own':
                if (self::has_power($p, 'read')) { return ['', []]; }
                return (($p['role'] ?? null) === 'technician' && $isUser) ? [self::jx('techId') . '=%s', [$me]] : ['0', []];
            case 'creator':
                return $isUser ? ['owner_id=%s', [$me]] : ['0', []];
            case 'creator_or_read':
                if (self::has_power($p, 'read')) { return ['', []]; }
                return $isUser ? ['(owner_id=%s OR visible_to=%s)', [$me, 'user:' . $me]] : ['0', []];
            case 'call':
                if (self::has_power($p, 'read')) { return ['', []]; }
                return $isUser ? ['(owner_id=%s OR ' . self::jx('toUser') . '=%s)', [$me, $me]] : ['0', []];
            case 'chat':
                // An order's conversation: its customer sees everything; its technician sees the technician channel; staff with read power see all.
                if (self::has_power($p, 'read')) { return ['', []]; }
                if (!$isUser) { return ['0', []]; }
                return ['(owner_id=%s OR ' . self::jx('clientId') . '=%s OR (' . self::jx('techId') . '=%s AND ' . self::jx('channel') . "='tech'))", [$me, $me, $me]];
            case 'orders':
                if (self::has_power($p, 'read')) { return ['', []]; }
                if (!$isUser) { return ['0', []]; }
                if (($p['role'] ?? null) === 'technician') {
                    return ['(owner_id=%s OR ' . self::jx('technicianId') . '=%s OR ' . self::jx_null('technicianId') . ')', [$me, $me]];
                }
                return ['(owner_id=%s OR ' . self::jx('clientId') . '=%s)', [$me, $me]];
        }
        return ['0', []];
    }

    /* ------------------------------------------------------------------ per-document checks */

    public static function can($action, $coll, $p, $row = null, $data = null) {
        if (self::is_system($p)) { return true; }
        $rules = self::rules($coll);
        $rule = $rules[['read' => 0, 'insert' => 1, 'update' => 2, 'delete' => 3][$action]];
        $me = $p['id'];
        $kind = $p['kind'] ?? 'guest';
        $creator = $row && $row['owner_id'] === $me && $kind !== 'guest';
        switch ($rule) {
            case 'public': return true;
            case 'anon_ok': return $kind !== 'guest';
            case 'authed': return $kind === 'user';
            case 'staff': return self::is_staff($p);
            case 'read': return self::has_power($p, 'read');
            case 'tech_own': {
                if (self::has_power($p, 'read')) { return true; }
                if (($p['role'] ?? null) !== 'technician' || !$row) { return false; }
                $d = json_decode($row['data'], true) ?: [];
                return ($d['techId'] ?? null) === $me;
            }
            case 'write': return self::has_power($p, 'write');
            case 'owner': return ($p['role'] ?? null) === 'owner';
            case 'creator_or_read': return $creator || self::has_power($p, 'read');
            case 'creator_or_write': return $creator || self::has_power($p, 'write');
            case 'staff_or_creator': return $creator || self::is_staff($p);
            case 'call': {
                if ($creator || (self::is_staff($p) && ($p['role'] ?? '') !== 'technician')) { return true; }
                if (!$row || $kind === 'guest') { return false; }
                $d = json_decode($row['data'], true) ?: [];
                return ($d['toUser'] ?? null) === $me;
            }
            case 'chat': {
                if (self::has_power($p, 'read') || $creator) { return true; }
                if (!$row) { return false; }
                $d = json_decode($row['data'], true) ?: [];
                return ($d['clientId'] ?? null) === $me || (($d['techId'] ?? null) === $me && ($d['channel'] ?? '') === 'tech');
            }
            case 'target_or_write':
                if (self::has_power($p, 'write')) { return true; }
                if (!$row) { return false; }
                return $row['visible_to'] === 'user:' . $me && self::fields_ok($row, $data);
            case 'orders':
                if (self::has_power($p, 'write')) { return true; }
                if ($kind === 'guest') { return false; }
                if ($creator) { return true; }
                if (!$row) { return false; }
                $old = json_decode($row['data'], true) ?: [];
                if (($p['role'] ?? null) === 'technician') {
                    $tid = $old['technicianId'] ?? null;
                    return $tid === null || $tid === $me;
                }
                return false;
        }
        return false;
    }

    private static function fields_ok($row, $patch) {
        if (!is_array($patch) || empty($row['writable_fields'])) { return true; }
        $allowed = json_decode($row['writable_fields'], true);
        if (!is_array($allowed)) { return true; }
        foreach (array_keys($patch) as $k) { if (!in_array($k, $allowed, true)) { return false; } }
        return true;
    }

    public static function require_can($action, $coll, $p, $row = null, $data = null) {
        if (!self::can($action, $coll, $p, $row, $data)) {
            throw new Mutqan_Error('forbidden', 'غير مسموح لك بهذا الإجراء.', ($p['kind'] ?? 'guest') === 'guest' ? 401 : 403);
        }
    }

    /** Non-privileged users may only create their own profile document (id == their user id). */
    public static function check_insert_id($coll, $id, $p) {
        if ($coll === 'tech_profiles' && !self::has_power($p, 'write') && $id !== $p['id']) {
            throw new Mutqan_Error('forbidden', 'غير مسموح لك بهذا الإجراء.', 403);
        }
        if ($coll === 'customers' && !self::has_power($p, 'write') && $id !== 'cust-' . $p['id']) {
            throw new Mutqan_Error('forbidden', 'غير مسموح لك بهذا الإجراء.', 403);
        }
    }

    /** Visibility a document is stored with, whatever the browser asked for. */
    public static function force_visibility($coll, $requested, $p) {
        $public = ['pricing', 'offers', 'ac_media', 'products', 'used_ac', 'schedule_cfg', 'coverage', 'warranty_policy', 'payment_methods', 'wa_numbers', 'notify_settings', 'ai_settings'];
        if (in_array($coll, $public, true)) { return 'everyone'; }
        if ($coll === 'tech_profiles' || $coll === 'assignment_settings') { return 'group'; }
        if ($coll === 'notifications') {
            if (self::is_staff($p) && preg_match('/^user:[A-Za-z0-9_.:@-]{1,48}$/', $requested)) { return $requested; }
            return $requested === 'user:' . $p['id'] ? $requested : 'creator-and-admin';
        }
        return 'creator-and-admin';
    }

    /* ------------------------------------------------------------------ write sanitising */

    /** Owner switch (pricing/ops_mode): when on, new customer orders are executed in-house. */
    public static function inhouse_mode() {
        try { $d = Mutqan_Store::peek_doc('pricing', 'ops_mode'); } catch (Throwable $e) { return false; }
        return !empty($d['inhouse']);
    }
    /** Owner switches (pricing/order_routing): where new orders go, and whether operations may create orders by hand. */
    public static function routing() {
        try { $d = Mutqan_Store::peek_doc('pricing', 'order_routing'); } catch (Throwable $e) { $d = []; }
        return ['mode' => (($d['mode'] ?? '') === 'operations') ? 'operations' : 'whatsapp', 'opsCreate' => !empty($d['opsCreate'])];
    }
    /** Payment links must be https and bounded; anything else is dropped. */
    public static function clean_pay_url($u) {
        if (!is_string($u)) { return null; }
        $u = trim($u);
        return (strlen($u) <= 600 && preg_match('#^https://[^\s<>"\']+$#i', $u)) ? $u : null;
    }
    private static function clean_pay_fields($coll, $data) {
        if ($coll === 'payment_methods' && array_key_exists('payUrl', $data) && $data['payUrl'] !== '') { $data['payUrl'] = self::clean_pay_url($data['payUrl']) ?? ''; }
        if ($coll === 'orders' && array_key_exists('payLink', $data) && $data['payLink'] !== null) { $data['payLink'] = self::clean_pay_url($data['payLink']); }
        return $data;
    }

    public static function order_brand($claimed, $priv) {
        if (!class_exists('Oxygen_Network')) { return 'oxygen'; }
        if ($priv && Oxygen_Network::valid($claimed)) { return $claimed; }
        $o = isset($_SERVER['HTTP_ORIGIN']) ? strtolower((string) wp_parse_url((string) $_SERVER['HTTP_ORIGIN'], PHP_URL_HOST)) : '';
        $from = $o !== '' ? Oxygen_Network::id_for_host($o) : Oxygen_Network::current_id();
        // A customer sent over from a brand's Blogger face orders inside the hub app (?via=<id>): keep that brand's tag.
        $on_hub = in_array(preg_replace('/^www\\./', '', $o), ['', Oxygen_Network::HUB_HOST], true);
        if ($on_hub && $from === 'oxygen' && Oxygen_Network::valid($claimed)) { return $claimed; }
        return $from;
    }

    public static function sanitize_insert($coll, $data, $p) {
        if (!is_array($data)) { return $data; }
        $data = self::clean_pay_fields($coll, $data);
        $priv = self::has_power($p, 'write');
        if ($coll === 'orders') {
            // Which of the 12 network faces took this order: the page's own origin wins (a client cannot claim another face), staff may set it.
            $data['brand'] = self::order_brand($data['brand'] ?? null, $priv);
            // «جاي منين»: what the page says about itself, plus the host that really sent the order (cannot be claimed)
            if (class_exists('Mutqan_Source')) {
                $oh = isset($_SERVER['HTTP_ORIGIN']) ? strtolower((string) wp_parse_url((string) $_SERVER['HTTP_ORIGIN'], PHP_URL_HOST)) : '';
                $data['origin'] = Mutqan_Source::clean_origin($data['origin'] ?? [], array_filter(['sentFrom' => $oh, 'orderSite' => $data['brand']]));
            }
            unset($data['routing']);
            $manual = (($data['source'] ?? '') === 'whatsapp_manual');
            if ($manual && !$priv) { unset($data['source']); }
            elseif ($manual && ($p['role'] ?? '') !== 'owner' && empty(self::routing()['opsCreate'])) { throw new Mutqan_Error('forbidden', 'إنشاء الطلبات اليدوية متوقف من المالك.', 403); }
            elseif ($manual) { $data['routing'] = 'operations'; }
            elseif (!$priv) { $data['routing'] = self::routing()['mode']; }
        }
        if ($coll === 'orders' && !$priv) {
            Mutqan_Limiter::hit('order_insert', 6, 3600);
            foreach (['technicianId', 'technicianName', 'price', 'paidAt', 'paymentMethod', 'paidRecordedBy', 'escalation_override'] as $k) { unset($data[$k]); }
            $data['status'] = 'new';
            $data['paymentStatus'] = 'unpaid';
            $data['clientId'] = ($p['kind'] ?? '') === 'user' ? $p['id'] : null;
            $dev = $data['deviceId'] ?? '';
            unset($data['remindedAt']);
            if (isset($data['appointmentAt']) && (!is_string($data['appointmentAt']) || !strtotime($data['appointmentAt']))) { unset($data['appointmentAt']); }
            unset($data['deviceId'], $data['welcomeDiscountPct'], $data['welcomeDiscountMax'], $data['payLink'], $data['inhouse'], $data['inhouseAt']);
            if (self::inhouse_mode()) { $data['inhouse'] = true; $data['inhouseAt'] = gmdate('c'); }
            $pct = Mutqan_Promo::valid_device($dev) ? Mutqan_Promo::consume($dev) : 0;
            if ($pct > 0) { $data['welcomeDiscountPct'] = $pct; $data['welcomeDiscountMax'] = Mutqan_Promo::MAX_OFF; }
            self::price_guard($data, $pct);
        }
        if ($coll === 'order_msgs') {
            $oid = (string) ($data['orderId'] ?? '');
            $ord = $oid !== '' ? Mutqan_Store::get_raw('orders', $oid) : null;
            if (!$ord) { throw new Mutqan_Error('bad_order', 'الطلب غير موجود.', 404); }
            $owner = Mutqan_Store::owner_of('orders', $oid);
            $me = $p['id'];
            $isClient = ($owner !== '' && $owner === $me) || (($ord['clientId'] ?? null) === $me);
            $isMyTech = ($p['role'] ?? null) === 'technician' && ($ord['technicianId'] ?? null) === $me;
            if (!$isClient && !$isMyTech && !$priv) { throw new Mutqan_Error('forbidden', 'غير مسموح لك بهذه المحادثة.', 403); }
            if (!self::is_staff($p)) { Mutqan_Limiter::hit('order_msg', 40, 600); }
            $from = $isClient && !self::is_staff($p) ? 'client' : (($p['role'] ?? '') === 'technician' ? 'tech' : 'ops');
            // The order assistant writes as itself, from the server only (no client can hold this principal).
            if (($p['id'] ?? '') === 'system:orderbot') { $from = 'ai'; }
            $kinds = $from === 'client' ? ['text', 'nudge', 'postpone_req'] : ($from === 'ai' ? ['text', 'system', 'eta_ask', 'postpone_req'] : ['text', 'eta', 'arrived', 'postponed', 'system']);
            $kind = in_array($data['kind'] ?? 'text', $kinds, true) ? $data['kind'] : 'text';
            $chan = ($data['channel'] ?? 'tech') === 'ops' ? 'ops' : 'tech';
            if ($from === 'tech') { $chan = 'tech'; }
            $data = [
                'orderId' => $oid, 'channel' => $chan, 'kind' => $kind, 'from' => $from, 'fromName' => mb_substr((string) ($p['name'] ?? ''), 0, 60),
                'text' => mb_substr(trim((string) ($data['text'] ?? '')), 0, 600), 'at' => gmdate('c'),
                'clientId' => $owner !== '' ? $owner : ($ord['clientId'] ?? null), 'techId' => $ord['technicianId'] ?? null,
                'reason' => isset($data['reason']) ? mb_substr((string) $data['reason'], 0, 80) : null, 'newTime' => isset($data['newTime']) ? mb_substr((string) $data['newTime'], 0, 80) : null,
                // A technician's estimate in minutes («فاضل لي 20 دقيقة»).
                'minutes' => $kind === 'eta' && isset($data['minutes']) && is_numeric($data['minutes']) ? max(1, min(240, (int) $data['minutes'])) : null,
                'intent' => $from === 'ai' && isset($data['intent']) ? mb_substr((string) $data['intent'], 0, 20) : null,
            ];
            if ($data['text'] === '' && !in_array($kind, ['nudge', 'eta', 'arrived'], true)) { throw new Mutqan_Error('empty', 'اكتب رسالة.', 400); }
        }
        if ($coll === 'tech_applications' && !$priv) {
            $data['status'] = 'pending';
            $data['userId'] = $p['id'];
            unset($data['reviewedAt'], $data['reviewedBy'], $data['reviewNote']);
        }
        if ($coll === 'tech_profiles' && !$priv) {
            $data['userId'] = $p['id'];
            unset($data['verified'], $data['approved']);
        }
        if ($coll === 'customers' && !$priv) { $data['userId'] = $p['id']; }
        if ($coll === 'handoffs' && !self::is_staff($p)) { Mutqan_Limiter::hit('handoff_insert', 10, 3600); }
        if (in_array($coll, ['orders', 'calls', 'handoffs'], true) && class_exists('Mutqan_Block')) { Mutqan_Block::check_row($data, $p); }
        if ($coll === 'calls' && !self::is_staff($p)) { Mutqan_Limiter::hit('call_insert', 8, 3600); }
        if ($coll === 'calls') { unset($data['toUser'], $data['orderId']); $data['to'] = 'ops'; $data['from'] = ['role' => Mutqan_Callnet::side_of($p), 'name' => mb_substr((string) ($data['name'] ?? ''), 0, 60), 'id' => (string) ($p['id'] ?? '')]; }
        return $data;
    }

    public static function sanitize_update($coll, $old, $patch, $p, $row) {
        $me = $p['id'];
        $patch = self::clean_pay_fields($coll, $patch);
        if ($coll === 'orders' && !self::is_system($p) && class_exists('Mutqan_Schedule')) { $patch = Mutqan_Schedule::guard($old, $patch); }
        if ($coll === 'ai_settings' && ($p['role'] ?? null) !== 'owner') {
            foreach (self::OWNER_ONLY_AI_KEYS as $k) {
                if (array_key_exists($k, $old)) { $patch[$k] = $old[$k]; } else { unset($patch[$k]); }
            }
        }
        if ($coll === 'orders' && !self::has_power($p, 'write')) {
            $deny = ['brand', 'price', 'agreedPrice', 'priceQuote', 'estimatedPrice', 'negotiated', 'welcomeDiscountPct', 'welcomeDiscountMax', 'deviceId', 'payLink', 'inhouse', 'inhouseAt', 'clientId', 'clientName', 'clientPhone', 'handler', 'escalation', 'transferLog', 'source', 'aiConversation', 'invoiceItems', 'photosBefore', 'photosAfter', 'technicianLocation', 'technicianDistanceM'];
            $creator = $row['owner_id'] === $me;
            // The technician is the one standing in front of the unit, so the final price is his to
            // write — and the form at the end of every job asks him for it. Stripping it with the rest
            // of the money fields meant the job closed at no price at all: his share read zero, the
            // accounts read zero, and the owner had nothing to collect. So it is let through, once, in
            // the same write that closes his own job, never below the owner's floor, and with the
            // quote it replaced kept next to it so a big jump is visible to whoever checks.
            $finalPrice = self::technician_final_price($old, $patch, $p);
            if ($creator && ($p['role'] ?? null) !== 'technician') {
                $deny = array_merge($deny, ['technicianId', 'technicianName', 'paymentStatus', 'paidAt', 'paymentMethod', 'paidRecordedBy']);
            }
            // the follow-up marks are the server's (Mutqan_Watch); the internal notes are the team's, never a customer's
            $deny = array_merge($deny, ['watch', 'skipTechIds', 'transferCount']);
            if (!self::is_staff($p)) { $deny[] = 'internalNotes'; }
            foreach ($deny as $k) { unset($patch[$k]); }
            if ($finalPrice !== null) { $patch = array_merge($patch, $finalPrice); }
            if (($p['role'] ?? null) === 'technician' && !$creator) {
                if (array_key_exists('technicianId', $patch) && $patch['technicianId'] !== null && $patch['technicianId'] !== $me && ($old['technicianId'] ?? null) !== $me) { unset($patch['technicianId'], $patch['technicianName']); }   // a technician may hand HIS OWN order to a colleague
                if (array_key_exists('technicianId', $patch) && $patch['technicianId'] === null && ($old['technicianId'] ?? null) !== $me) { unset($patch['technicianId'], $patch['technicianName']); }
            }
            if ($creator && !self::is_staff($p)) {
                $cancellable = in_array($old['status'] ?? 'new', ['new', 'forced', 'assigned', 'accepted'], true);
                if (!isset($patch['status']) || $patch['status'] !== 'cancelled' || !$cancellable) { unset($patch['status'], $patch['statusHistory']); }
            }
        }
        if ($coll === 'tech_applications' && !self::has_power($p, 'write')) { unset($patch['status'], $patch['reviewedAt'], $patch['reviewedBy'], $patch['reviewNote'], $patch['userId']); }
        if ($coll === 'orders' && !self::is_system($p)) { unset($patch['techCall']); }   // only Mutqan_Callnet (request / decide) writes it
        if ($coll === 'calls' && !self::is_system($p)) {
            unset($patch['to'], $patch['toUser'], $patch['from'], $patch['orderId']);
            // The person being rung may only answer, decline, hang up and send his half of the connection.
            if ($row['owner_id'] !== $me && !(self::is_staff($p) && ($p['role'] ?? '') !== 'technician')) {
                $patch = array_intersect_key($patch, array_flip(['sSig', 'cSig', 'status', 'answeredBy', 'answeredAt', 'endedAt']));
                if (isset($patch['status']) && !in_array($patch['status'], ['active', 'declined', 'ended'], true)) { unset($patch['status']); }
            }
        }
        return $patch;
    }

    /** What the customer was quoted before the visit, or 0 when the job was priced on site. */
    public static function quoted_total($o) {
        foreach ([$o['agreedPrice'] ?? null, $o['priceQuote']['total'] ?? null, $o['acQuote']['total'] ?? null] as $v) {
            if (is_numeric($v) && (float) $v > 0) { return (float) $v; }
        }
        return 0.0;
    }

    /**
     * The price a technician may set: on his own job, in the write that completes it, and only if
     * nobody has priced it yet. Returns the fields to keep, or null when this write is not that.
     */
    private static function technician_final_price($old, $patch, $p) {
        if (($p['role'] ?? null) !== 'technician') { return null; }
        if (($old['technicianId'] ?? null) !== ($p['id'] ?? '')) { return null; }
        if (($patch['status'] ?? null) !== 'completed') { return null; }
        if (!in_array($old['status'] ?? '', ['accepted', 'en_route', 'nearby', 'arrived', 'in_progress'], true)) { return null; }
        if (isset($old['price']) && is_numeric($old['price']) && (float) $old['price'] > 0) { return null; }   // ops or the owner already priced it
        $v = $patch['price'] ?? null;
        if (!is_numeric($v) || (float) $v <= 0) { return null; }
        $price = round((float) $v, 2);
        if ($price > 100000) { throw new Mutqan_Error('bad_price', 'السعر غير منطقي — راجع الرقم.', 422); }
        $floor = 0.0;
        $spec = $old['specialtyId'] ?? null;
        if (is_string($spec) && $spec !== '') {
            $floor = ($spec === 'ac' && isset($old['acQuote']) && is_array($old['acQuote'])) ? self::ac_floor($old['acQuote'])
                : self::floor_for($spec, $old['qty'] ?? 1, ($old['priority'] ?? '') === 'urgent');
            $pct = (int) ($old['welcomeDiscountPct'] ?? 0);
            if ($pct > 0) { $floor -= Mutqan_Promo::off($floor, $pct); }
        }
        if ($floor > 0 && $price < $floor - 1) {
            throw new Mutqan_Error('price_below_floor', 'السعر أقل من الحد الأدنى لهذه الخدمة (' . round($floor) . ' ر.س).', 422);
        }
        $quoted = self::quoted_total($old);
        $out = ['price' => $price, 'priceSetBy' => 'technician', 'priceSetAt' => gmdate('c'), 'quotedTotal' => $quoted];
        // Half again above what the customer was told is worth a second look before it is collected.
        if ($quoted > 0 && $price > $quoted * 1.5) { $out['priceReview'] = true; }
        return $out;
    }

    /* ------------------------------------------------------------------ price floor */

    private static $PRICE_BASE = [
        'ac' => 115, 'electric' => 90, 'plumbing' => 100, 'locks' => 150, 'appliances' => 120, 'satellite' => 130,
        'paint' => 200, 'tiling' => 250, 'cameras' => 180, 'fridge' => 140, 'cleaning' => 150, 'pest' => 120,
        'tanks' => 180, 'moving' => 300, 'solar' => 400, 'corporate' => 500, 'general' => 100, 'contracting' => 600,
    ];

    public static function price_bases() { return self::$PRICE_BASE; }

    /** The owner's AC price table merged over the built-in defaults (same keys as acPricing.js). */
    public static function ac_table() {
        $row = Mutqan_Store::get_raw('pricing', 'ac_calc') ?: [];
        $d = ['split1' => 100, 'split2' => 140, 'split3' => 200, 'win1' => 60, 'win2' => 100, 'win3' => 150, 'winExtra' => 50, 'other1' => 180,
              'innerOff1' => 10, 'innerOff2' => 20, 'innerOff3' => 40, 'w1' => 10, 'w2' => 20, 'w3' => 30, 'vatPct' => 15, 'maxDiscountPct' => 10,
              // big units (owner, 2026-11-23): inspection fee + rough range per unit; 0 = not set
              'bigInspectFee' => 0, 'concealedFrom' => 0, 'concealedTo' => 0, 'ductFrom' => 0, 'ductTo' => 0, 'packageFrom' => 0, 'packageTo' => 0, 'centralFrom' => 0, 'centralTo' => 0];
        $c = [];
        foreach ($d as $k => $fb) { $c[$k] = (isset($row[$k]) && is_numeric($row[$k])) ? max(0, (float) $row[$k]) : (float) $fb; }
        return $c;
    }

    /**
     * The big units' price words (owner, 2026-11-23): «السعر التقريبي من X لـ Y ر.س للوحدة، والمعاينة Z ر.س وبتتخصم لو نفذنا».
     * '' when the owner hasn't set a range for that type — the old «بعد المعاينة» then.
     */
    public static function big_price_text($type, $count = 1) {
        $c = self::ac_table();
        $t = in_array($type, ['concealed', 'duct', 'package', 'central'], true) ? $type : (in_array($type, ['standing', 'cassette'], true) ? 'concealed' : '');
        if ($t === '') { return ''; }
        $from = (float) $c[$t . 'From']; $to = (float) $c[$t . 'To']; $fee = (float) $c['bigInspectFee'];
        if ($from <= 0 && $fee <= 0) { return ''; }
        $n = max(1, (int) $count);
        $L = [];
        if ($from > 0) { $L[] = 'السعر التقريبي ' . ($to > $from ? 'من ' . (int) $from . ' لـ ' . (int) $to : 'يبدأ من ' . (int) $from) . ' ر.س للوحدة' . ($n > 1 ? ' (حوالي ' . (int) ($from * $n) . ($to > $from ? '–' . (int) ($to * $n) : '') . ' ر.س لـ ' . $n . ' وحدات)' : ''); }
        if ($fee > 0) { $L[] = 'المعاينة ' . (int) $fee . ' ر.س وبتتخصم من الفاتورة لو نفذنا'; }
        return implode('، ', $L) . '. السعر النهائي بيتأكد بعد المعاينة وقبل أي شغل.';
    }

    /** Port of pricing.js computeQuote (without add-ons): the lowest total negotiation may reach. */
    public static function floor_for($specialtyId, $qty, $urgent) {
        $base0 = (float) (self::$PRICE_BASE[$specialtyId] ?? 100);
        $row = Mutqan_Store::get_raw('pricing', $specialtyId) ?: [];
        $num = function ($v, $fb) { return (is_numeric($v) && $v !== '') ? (float) $v : $fb; };
        $base = max(0, $num($row['base'] ?? null, $base0));
        $min = max(0, min($num($row['min'] ?? null, round($base0 * 0.9)), $base));
        $discount = min(90, max(0, $num($row['discountPct'] ?? null, 10)));
        $visit = max(0, $num($row['visitFee'] ?? null, 0));
        $emerg = max(0, $num($row['emergencyPct'] ?? null, 25));
        $extra = min(100, max(0, $num($row['extraUnitPct'] ?? null, 80)));
        $ai = Mutqan_Store::get_raw('ai_settings', 'default') ?: [];
        $globalMax = isset($ai['globalPolicy']['maxDiscountPct']) && is_numeric($ai['globalPolicy']['maxDiscountPct']) ? (float) $ai['globalPolicy']['maxDiscountPct'] : 20.0;
        $q = max(1, min(50, (int) $qty ?: 1));
        $units = 1 + ($q - 1) * ($extra / 100);
        $service = $base * $units;
        $pct = min($discount, max(0, $globalMax));
        $serviceFloor = max($min * $units, $service * (1 - $pct / 100));
        $fixed = $visit + ($urgent ? $service * ($emerg / 100) : 0);
        $total = round($service + $fixed);
        return (int) min($total, round($serviceFloor + $fixed));
    }

    /** Port of acPricing.js acQuote/acFloor: recompute the AC total from the owner's price table and apply max discount. */
    public static function ac_floor($q) {
        // Mixed types (split + window …): each line by its own floor (the bulk band included), summed.
        if (!empty($q['items']) && is_array($q['items'])) {
            $sum = 0;
            foreach (array_slice($q['items'], 0, 10) as $it) { $sum += max(0, self::ac_floor(['mode' => 'wash', 'type' => (string) ($it['type'] ?? 'سبليت'), 'qty' => (int) ($it['qty'] ?? 1), 'full' => !isset($it['full']) || $it['full']]) + 1); }
            return $sum - 1;
        }
        $total = self::ac_total($q);
        if ($total <= 0) { return 0; }
        $row = Mutqan_Store::get_raw('pricing', 'ac_calc') ?: [];
        $md = (isset($row['maxDiscountPct']) && is_numeric($row['maxDiscountPct'])) ? max(0, (float) $row['maxDiscountPct']) : 10.0;
        $floor = (int) round(round($total) * (1 - $md / 100)) - 1;
        // 4+ split units (owner, 2026-11-20): the bulk band may go deeper than the percentage cap — six for 250 on a quiet day.
        if (class_exists('Mutqan_Deal') && empty($q['items']) && ($q['mode'] ?? 'wash') === 'wash' && ($q['type'] ?? 'سبليت') === 'سبليت' && (!isset($q['full']) || $q['full'])) {
            $qty = max(1, (int) ($q['qty'] ?? 1));
            if ($qty >= Mutqan_Deal::band()['fromQty']) { $floor = min($floor, Mutqan_Deal::bulk_floor($qty, (int) round($total), null) - 1); }
        }
        return $floor;
    }

    /** Official AC total (0 = priced after inspection). Same rules as acPricing.js. */
    public static function ac_total($q) {
        if (!empty($q['items']) && is_array($q['items'])) {
            $row = Mutqan_Store::get_raw('pricing', 'ac_calc') ?: [];
            $g = function ($k, $d) use ($row) { return (isset($row[$k]) && is_numeric($row[$k])) ? max(0, (float) $row[$k]) : (float) $d; };
            $sum = 0.0; $units = 0;
            foreach (array_slice($q['items'], 0, 10) as $it) {
                $line = ['mode' => 'wash', 'type' => (string) ($it['type'] ?? 'سبليت'), 'qty' => (int) ($it['qty'] ?? 1), 'full' => !isset($it['full']) || $it['full'], 'warranty' => 'بدون', 'vat' => false];
                $sum += self::ac_total($line);
                $units += max(1, min(50, $line['qty']));
            }
            $wmap = ['شهر' => $g('w1', 10), 'شهرين' => $g('w2', 20), '3 شهور' => $g('w3', 30)];
            $sum += $units * ($wmap[(string) ($q['warranty'] ?? '')] ?? 0);
            if (!empty($q['vat'])) { $sum *= 1 + $g('vatPct', 15) / 100; }
            return (float) $sum;
        }
        $row = Mutqan_Store::get_raw('pricing', 'ac_calc') ?: [];
        $d = ['split1' => 100, 'split2' => 140, 'split3' => 200, 'win1' => 60, 'win2' => 100, 'win3' => 150, 'winExtra' => 50, 'other1' => 180,
              'innerOff1' => 10, 'innerOff2' => 20, 'innerOff3' => 40, 'w1' => 10, 'w2' => 20, 'w3' => 30, 'vatPct' => 15, 'maxDiscountPct' => 10,
              // big units (owner, 2026-11-23): inspection fee + rough range per unit; 0 = not set
              'bigInspectFee' => 0, 'concealedFrom' => 0, 'concealedTo' => 0, 'ductFrom' => 0, 'ductTo' => 0, 'packageFrom' => 0, 'packageTo' => 0, 'centralFrom' => 0, 'centralTo' => 0];
        $c = [];
        foreach ($d as $k => $fb) { $c[$k] = (isset($row[$k]) && is_numeric($row[$k])) ? max(0, (float) $row[$k]) : (float) $fb; }
        $mode = (string) ($q['mode'] ?? 'wash');
        $type = (string) ($q['type'] ?? 'سبليت');
        $qty = max(1, min(50, (int) ($q['qty'] ?? 1)));
        $full = !isset($q['full']) || $q['full'];
        // owner's price page (2026-12-22): install / move / remove ladders for split units
        // the app sends mode=install with type = تركيب مكيف / فك ونقل وتركيب / فك مكيف
        $pcMode = $mode === 'install' ? ([ 'سبليت' => 'install', 'تركيب مكيف' => 'install', 'فك ونقل وتركيب' => 'move', 'فك مكيف' => 'remove' ][$type] ?? '') : ((in_array($mode, ['move', 'remove'], true) && in_array($type, ['سبليت', 'تركيب مكيف'], true)) ? $mode : '');
        $pc = ($pcMode !== '' && class_exists('Mutqan_PriceCenter')) ? Mutqan_PriceCenter::install_total($pcMode, $qty, $row) : 0;
        if ($pc > 0) {
            $base = $pc; $w = 0;
        } elseif ($mode !== 'wash') {
            $inst = $row['installPrices'][$type] ?? 0;
            $u = is_numeric($inst) ? (float) $inst : 0;
            if ($mode !== 'install' || $u <= 0) { return 0; }
            $base = $u * $qty;
            $w = 0;
        } else {
            $base = null;
            $offerKey = $q['offerKey'] ?? null;
            if ($offerKey && $full) {
                $o = Mutqan_Store::get_raw('offers', (string) $offerKey) ?: [];
                if (!empty($o['acMode']) && $o['acMode'] === 'wash' && (int) ($o['qty'] ?? 0) === $qty && ($o['acType'] ?? 'سبليت') === $type && ($o['active'] ?? true) !== false && is_numeric($o['price'] ?? null)) { $base = (float) $o['price']; }
            }
            if ($base === null) {
                if ($type === 'سبليت') {
                    $off = $full ? [0, 0, 0] : [$c['innerOff1'], $c['innerOff2'], $c['innerOff3']];
                    $p = [$c['split1'] - $off[0], $c['split2'] - $off[1], $c['split3'] - $off[2]];
                    $ws = class_exists('Mutqan_PriceCenter') ? Mutqan_PriceCenter::wash_split($qty, $full, $row) : null;
                    $base = $ws !== null ? $ws : ($qty <= 3 ? $p[$qty - 1] : $p[2] + ($qty - 3) * ($p[2] / 3));
                } elseif ($type === 'شباك') {
                    $base = $qty === 1 ? $c['win1'] : ($qty === 2 ? $c['win2'] : $c['win3'] + ($qty - 3) * $c['winExtra']);
                    if ($qty === 3) { $base = $c['win3']; }
                } else {
                    // owner's per-type wash price (prices page, 2026-12-23); falls back to the shared «other types» price
                    $tw = (array) ($row['typeWash'] ?? []);
                    $base = $qty * ((isset($tw[$type]) && is_numeric($tw[$type]) && $tw[$type] > 0) ? (float) $tw[$type] : $c['other1']);
                    $tov = (array) (((array) ($row['typeOv'] ?? []))[$type] ?? []);   // owner's hand-set total for this count
                    if (isset($tov[$qty]) && is_numeric($tov[$qty]) && $tov[$qty] > 0) { $base = (float) $tov[$qty]; }
                }
            }
            $wmap = ['شهر' => $c['w1'], 'شهرين' => $c['w2'], '3 شهور' => $c['w3']];
            $w = $qty * ($wmap[(string) ($q['warranty'] ?? '')] ?? 0);
        }
        $total = $base + $w;
        if (!empty($q['vat'])) { $total *= 1 + $c['vatPct'] / 100; }
        return (float) $total;
    }

    /** Reject orders whose agreed or quoted total is below what the owner's rules allow. */
    private static function price_guard($data, $pct = 0) {
        $spec = $data['specialtyId'] ?? null;
        if (!is_string($spec) || $spec === '') { return; }
        if ($spec === 'ac' && isset($data['acQuote']) && is_array($data['acQuote'])) {
            $floor = self::ac_floor($data['acQuote']);
        } else {
            $floor = self::floor_for($spec, $data['qty'] ?? 1, ($data['priority'] ?? '') === 'urgent');
        }
        if ($pct > 0) { $floor = $floor - Mutqan_Promo::off($floor, $pct); }
        $candidates = [];
        if (isset($data['agreedPrice']) && $data['agreedPrice'] !== null) { $candidates[] = $data['agreedPrice']; }
        if (isset($data['priceQuote']['total'])) { $candidates[] = $data['priceQuote']['total']; }
        if ($spec === 'ac' && isset($data['acQuote']['total'])) { $candidates[] = $data['acQuote']['total']; }
        foreach ($candidates as $v) {
            if (!is_numeric($v) || (float) $v < $floor - 1) {
                throw new Mutqan_Error('price_below_floor', 'السعر المرسل أقل من الحد المسموح لهذه الخدمة.', 422);
            }
        }
    }
}
