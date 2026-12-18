<?php
if (!defined('ABSPATH')) { exit; }

/**
 * «حسابات جوجل» (owner, 2026-12-02): the pool of Gmail accounts the server works through on its own — Blogger publishing
 * and Search Console for every blog/sub-domain — without anybody logging in again.
 *
 * A Gmail joins in one of two ways: (1) «ربط جيميل» — the owner (or the account's own holder, from his phone) opens Google's
 * consent page once and Google sends the code back here; (2) «لصق مفتاح» — a refresh token got elsewhere (OAuth Playground)
 * is pasted into a write-only field. Either way only a long-lived refresh token is kept, encrypted (AES-256-GCM, key from the
 * site's salts) in a non-autoloaded option; it is never shown again. The VPS pulls the pool over a signed call
 * (HMAC-SHA256 of the body with a secret only the owner sees) and reports each account's health back, so one revoked or
 * throttled account stops by itself and the owner gets a push, while the others carry on.
 * Uses the Google OAuth client already saved for Blogger (Mutqan_Blogger::cfg()).
 */
final class Mutqan_GAccounts {
    const OPT = 'mutqan_gaccounts';
    // Extra Google OAuth clients (one per Google Cloud project). The Blogger API quota is per PROJECT: with every
    // Gmail on the one client, all 17 accounts stopped together at ~180 posts a day («429 Resource has been
    // exhausted»). Each extra client is its own project and its own quota; a Gmail is linked through one of them
    // and keeps it (its refresh token only works with the client that issued it).
    const OPT_CLIENTS = 'mutqan_gaccounts_clients';
    const SECRET = 'mutqan_gaccounts_secret';
    const SCOPES = ['blogger' => 'https://www.googleapis.com/auth/blogger', 'gsc' => 'https://www.googleapis.com/auth/webmasters',
        'analytics' => 'https://www.googleapis.com/auth/analytics.readonly', 'gmail' => 'https://www.googleapis.com/auth/gmail.readonly'];
    const DEFAULT = ['blogger', 'gsc', 'analytics', 'gmail'];   // every Gmail is asked for all four; WordPress/DNS are per-site, not Google scopes

    private static function sys() { return ['id' => 'system', 'role' => 'owner', 'powers' => ['read', 'write', 'manage'], 'kind' => 'user', 'name' => 'النظام']; }
    public static function redirect_uri() { return rest_url('mutqan/v1/gaccounts-oauth'); }

    public static function boot() {
        add_action('mutqan_gaccounts_cron', [__CLASS__, 'check_all']);
        if (function_exists('wp_next_scheduled') && !wp_next_scheduled('mutqan_gaccounts_cron')) { wp_schedule_event(time() + 600, 'twicedaily', 'mutqan_gaccounts_cron'); }
        add_action('rest_api_init', function () {
            $fail = function ($e) {
                if ($e instanceof Mutqan_Error) { return new WP_REST_Response(['error' => ['code' => $e->slug, 'message' => $e->getMessage()]], $e->status); }
                error_log('[mutqan gaccounts] ' . $e->getMessage());
                return new WP_REST_Response(['error' => ['code' => 'server_error', 'message' => 'تعذّر تنفيذ العملية.']], 500);
            };
            register_rest_route(Mutqan_Rest::NS, '/gaccounts', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => function ($req) use ($fail) {
                try { Mutqan_Auth::reset_memo(); return new WP_REST_Response(['data' => self::handle($req->get_json_params() ?: [], Mutqan_Auth::principal($req))], 200); } catch (Throwable $e) { return $fail($e); }
            }]);
            // The VPS: pull the pool / report health. Signed; no session.
            register_rest_route(Mutqan_Rest::NS, '/gaccounts-sync', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => function ($req) use ($fail) {
                try { return new WP_REST_Response(['data' => self::sync((string) $req->get_body(), (string) $req->get_header('x-mutqan-signature'))], 200); } catch (Throwable $e) { return $fail($e); }
            }]);
            register_rest_route(Mutqan_Rest::NS, '/gsignin', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => function ($req) use ($fail) {
                try { Mutqan_Auth::reset_memo(); return new WP_REST_Response(['data' => self::signin($req->get_json_params() ?: [], Mutqan_Auth::principal($req))], 200); } catch (Throwable $e) { return $fail($e); }
            }]);
            register_rest_route(Mutqan_Rest::NS, '/gaccounts-oauth', ['methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => [__CLASS__, 'callback']]);
        });
    }

    /* ---------------------------------------------------------------- storage (encrypted) */

    private static function key() { return hash('sha256', wp_salt('auth') . '|gaccounts', true); }
    public static function enc($plain) {
        $iv = random_bytes(12); $tag = '';
        $c = openssl_encrypt((string) $plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        return base64_encode($iv . $tag . $c);
    }
    public static function dec($blob) {
        $r = base64_decode((string) $blob, true);
        if ($r === false || strlen($r) < 29) { return ''; }
        $p = openssl_decrypt(substr($r, 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr($r, 0, 12), substr($r, 12, 16));
        return $p === false ? '' : $p;
    }
    private static function all() { return (array) get_option(self::OPT, []); }
    private static function put($a) { update_option(self::OPT, array_values($a), false); }
    public static function secret() {
        $s = (string) get_option(self::SECRET, '');
        if (strlen($s) < 32) { $s = bin2hex(random_bytes(24)); update_option(self::SECRET, $s, false); }
        return $s;
    }

    /** What the owner may see: never the token. */
    public static function view($a) {
        return ['id' => $a['id'], 'email' => $a['email'], 'label' => $a['label'], 'scopes' => $a['scopes'], 'owner' => (string) ($a['owner'] ?? ''), 'missing' => array_values(array_diff(['blogger', 'gsc'], (array) $a['scopes'])), 'optional' => array_values(array_diff(['analytics', 'gmail'], (array) $a['scopes'])), 'status' => $a['status'], 'error' => $a['error'], 'sites' => $a['sites'],
            'note' => $a['note'], 'connectedAt' => $a['connectedAt'], 'checkedAt' => $a['checkedAt'], 'via' => $a['via'], 'hasToken' => $a['rt'] !== '', 'client' => (string) ($a['ck'] ?? '')];
    }
    /** Every OAuth client: '' = the main one (Blogger settings), then the extra ones. */
    public static function clients() {
        $c = Mutqan_Blogger::cfg();
        $out = [['key' => '', 'label' => 'الأساسي', 'id' => (string) $c['client_id'], 'secret' => (string) $c['client_secret']]];
        foreach ((array) get_option(self::OPT_CLIENTS, []) as $x) {
            if (!is_array($x) || empty($x['key']) || empty($x['id'])) { continue; }
            $out[] = ['key' => (string) $x['key'], 'label' => (string) ($x['label'] ?? ''), 'id' => (string) $x['id'], 'secret' => self::dec((string) ($x['sec'] ?? ''))];
        }
        return $out;
    }
    public static function client_for($key) {
        foreach (self::clients() as $c) { if ($c['key'] === (string) $key && $c['id'] !== '' && $c['secret'] !== '') { return $c; } }
        $m = self::clients()[0];
        return $m;
    }
    /** A new Gmail goes to the ready client that carries the fewest live accounts — spreading the quota. */
    private static function pick_client() {
        $n = [];
        foreach (array_map([__CLASS__, 'norm'], self::all()) as $a) { if ($a['status'] !== 'revoked' && $a['rt'] !== '') { $n[$a['ck']] = ($n[$a['ck']] ?? 0) + 1; } }
        $best = null;
        foreach (self::clients() as $c) {
            if ($c['id'] === '' || $c['secret'] === '') { continue; }
            if ($best === null || ($n[$c['key']] ?? 0) < ($n[$best['key']] ?? 0)) { $best = $c; }
        }
        return $best;
    }
    private static function norm($a) {
        return array_merge(['id' => '', 'email' => '', 'label' => '', 'scopes' => self::DEFAULT, 'rt' => '', 'status' => 'new', 'error' => '', 'sites' => [], 'note' => '', 'connectedAt' => '', 'checkedAt' => '', 'via' => '', 'owner' => '', 'ck' => ''], (array) $a);
    }
    private static function scopes($keys) {
        $k = array_values(array_intersect((array) $keys, array_keys(self::SCOPES)));
        return $k ?: self::DEFAULT;
    }
    private static function sites($v) {
        $o = [];
        foreach ((array) $v as $s) { $s = mb_substr(trim((string) $s), 0, 120); if ($s !== '') { $o[] = $s; } }
        return array_slice(array_values(array_unique($o)), 0, 60);
    }

    /* ---------------------------------------------------------------- owner operations */

    public static function handle($in, $p) {
        if (($p['role'] ?? '') !== 'owner') { throw new Mutqan_Error('forbidden', 'للمالك فقط.', 403); }
        $op = (string) ($in['op'] ?? 'list');
        $list = array_map([__CLASS__, 'norm'], self::all());
        if ($op === 'client') {
            $id = trim((string) ($in['client_id'] ?? '')); $sec = trim((string) ($in['client_secret'] ?? ''));
            if (!preg_match('/^[\w.-]+\.apps\.googleusercontent\.com$/', $id) || strlen($sec) < 10) { throw new Mutqan_Error('bad_input', 'Client ID أو Client Secret مش مظبوطين.', 400); }
            $c = Mutqan_Blogger::cfg(); $c['client_id'] = $id; $c['client_secret'] = $sec;
            update_option(Mutqan_Blogger::OPT, $c, false);
        } elseif ($op === 'client_add') {
            $id = trim((string) ($in['client_id'] ?? '')); $sec = trim((string) ($in['client_secret'] ?? ''));
            if (!preg_match('/^[\w.-]+\.apps\.googleusercontent\.com$/', $id) || strlen($sec) < 10) { throw new Mutqan_Error('bad_input', 'Client ID أو Client Secret مش مظبوطين.', 400); }
            $all = (array) get_option(self::OPT_CLIENTS, []);
            foreach (self::clients() as $c) { if ($c['id'] === $id) { throw new Mutqan_Error('bad_input', 'الـClient ده متضاف قبل كده.', 400); } }
            if (count($all) >= 20) { throw new Mutqan_Error('bad_input', 'الحد 20 مشروع.', 400); }
            $all[] = ['key' => 'c' . substr(bin2hex(random_bytes(4)), 0, 6), 'label' => mb_substr(trim((string) ($in['label'] ?? '')), 0, 40), 'id' => $id, 'sec' => self::enc($sec), 'at' => gmdate('c')];
            update_option(self::OPT_CLIENTS, array_values($all), false);
        } elseif ($op === 'client_del') {
            $key = (string) ($in['key'] ?? '');
            foreach ($list as $a) { if ($a['ck'] === $key && $a['status'] !== 'revoked' && $a['rt'] !== '') { throw new Mutqan_Error('in_use', 'فيه جيميلات مربوطة بالمشروع ده — اربطها من جديد على مشروع تاني الأول.', 409); } }
            update_option(self::OPT_CLIENTS, array_values(array_filter((array) get_option(self::OPT_CLIENTS, []), function ($x) use ($key) { return ($x['key'] ?? '') !== $key; })), false);
        } elseif ($op === 'activate') {   // «حفظ وتنشيط»: the server pulls now, places the sites and runs a publishing pass at once
            update_option('mutqan_gaccounts_run', time(), false);
        } elseif ($op === 'cfg') {
            update_option('mutqan_gaccounts_cfg', ['cap' => (int) ($in['cap'] ?? 3), 'perSite' => (int) ($in['perSite'] ?? 15), 'auto' => !empty($in['auto']), 'rotate' => !empty($in['rotate']), 'parallel' => max(1, min(2, (int) ($in['parallel'] ?? 2)))], false);
        } elseif ($op === 'aikey') {
            $prov = (string) ($in['provider'] ?? ''); $key = trim((string) ($in['key'] ?? ''));
            if (!isset(self::AI[$prov]) || strlen($key) < 12 || preg_match('/\s/', $key)) { throw new Mutqan_Error('bad_input', 'اختار المزوّد والصق مفتاح صحيح.', 400); }
            $ks = self::ai_all(); $ks[] = ['id' => 'k' . substr(bin2hex(random_bytes(4)), 0, 7), 'provider' => $prov, 'label' => mb_substr(trim((string) ($in['label'] ?? '')), 0, 60), 'tail' => substr($key, -4), 'key' => self::enc($key), 'addedAt' => gmdate('c')];
            update_option(self::AIK, $ks, false);
        } elseif ($op === 'aikeydel') {
            update_option(self::AIK, array_values(array_filter(self::ai_all(), function ($k) use ($in) { return $k['id'] !== (string) ($in['id'] ?? ''); })), false);
        } elseif ($op === 'begin') { return ['url' => self::auth_url((string) ($in['label'] ?? ''), self::scopes($in['scopes'] ?? null), (string) ($in['hint'] ?? ''), isset($in['client']) ? (string) $in['client'] : null)]; }
        elseif ($op === 'apply') {
            foreach ((array) ($in['moves'] ?? []) as $m) {
                $host = mb_substr(trim((string) ($m['host'] ?? '')), 0, 120); $to = (string) ($m['account'] ?? '');
                if ($host === '') { continue; }
                foreach ($list as $i => $a) { $list[$i]['sites'] = array_values(array_diff($a['sites'], [$host])); }
                foreach ($list as $i => $a) { if ($a['id'] === $to) { $list[$i]['sites'][] = $host; $list[$i]['sites'] = self::sites($list[$i]['sites']); } }
            }
        } elseif ($op === 'paste') {
            $rt = trim((string) ($in['token'] ?? ''));
            if (strlen($rt) < 20) { throw new Mutqan_Error('bad_input', 'المفتاح ناقص.', 400); }
            $at = self::refresh($rt);
            $email = self::email_of($at);
            $list = self::upsert($list, $email, (string) ($in['label'] ?? ''), $rt, self::scopes($in['scopes'] ?? null), 'paste');
        } elseif ($op === 'update') {
            foreach ($list as $i => $a) {
                if ($a['id'] !== (string) ($in['id'] ?? '')) { continue; }
                if (isset($in['label'])) { $list[$i]['label'] = mb_substr(trim((string) $in['label']), 0, 80); }
                if (isset($in['note'])) { $list[$i]['note'] = mb_substr(trim((string) $in['note']), 0, 300); }
                if (isset($in['sites'])) { $list[$i]['sites'] = self::sites($in['sites']); }
                if (!empty($in['resume'])) { $list[$i]['status'] = 'new'; $list[$i]['error'] = ''; }
            }
        } elseif ($op === 'remove') {
            $id = (string) ($in['id'] ?? '');
            foreach ($list as $a) { if ($a['id'] === $id && $a['rt'] !== '') { wp_remote_post('https://oauth2.googleapis.com/revoke', ['timeout' => 10, 'body' => ['token' => self::dec($a['rt'])]]); } }
            $list = array_values(array_filter($list, function ($a) use ($id) { return $a['id'] !== $id; }));
        } elseif ($op === 'checkall') {
            if (time() - (int) get_option('mutqan_gaccounts_checked', 0) > 300 || !empty($in['force'])) { $list = array_map([__CLASS__, 'norm'], self::check_all()); }
        } elseif ($op === 'check') {
            foreach ($list as $i => $a) {
                if ($a['id'] !== (string) ($in['id'] ?? '') || $a['rt'] === '') { continue; }
                try { self::refresh(self::dec($a['rt']), $a['ck']); $list = self::mark($list, $a['id'], 'ok', ''); }
                catch (Throwable $e) { $list = self::mark($list, $a['id'], 'revoked', $e->getMessage()); }
            }
        } elseif (!in_array($op, ['list', 'client', 'apply', 'begin', 'cfg', 'aikey', 'aikeydel', 'activate', 'checkall'], true)) { throw new Mutqan_Error('bad_op', 'عملية غير معروفة.', 400); }
        self::put($list);
        $c = Mutqan_Blogger::cfg();
        $cn = []; foreach ($list as $a) { if ($a['status'] !== 'revoked' && $a['rt'] !== '') { $cn[$a['ck']] = ($cn[$a['ck']] ?? 0) + 1; } }
        $clients = array_map(function ($c) use ($cn) { return ['key' => $c['key'], 'label' => $c['label'], 'tail' => substr($c['id'], 0, 12), 'ready' => $c['id'] !== '' && $c['secret'] !== '', 'accounts' => $cn[$c['key']] ?? 0]; }, self::clients());
        return ['clients' => $clients, 'accounts' => array_map([__CLASS__, 'view'], $list), 'scopes' => array_keys(self::SCOPES), 'redirectUri' => self::redirect_uri(), 'clientReady' => $c['client_id'] !== '' && $c['client_secret'] !== '',
            'syncSecret' => self::secret(), 'syncUrl' => rest_url('mutqan/v1/gaccounts-sync'), 'plan' => self::plan($list), 'cfg' => self::cfg(),
            'ai' => array_map(function ($k) { return ['id' => $k['id'], 'provider' => $k['provider'], 'label' => $k['label'], 'tail' => $k['tail'], 'addedAt' => $k['addedAt']]; }, self::ai_all()), 'aiProviders' => array_keys(self::AI),
            'sync' => ['pullAt' => (string) get_option('mutqan_gaccounts_pull', ''), 'run' => (int) get_option('mutqan_gaccounts_run', 0), 'ack' => get_option('mutqan_gaccounts_ack', null)]];
    }

    const AI = ['gemini' => 'GEMINI_API_KEY', 'groq' => 'GROQ_API_KEY', 'openrouter' => 'OPENROUTER_API_KEY', 'mistral' => 'MISTRAL_API_KEY'];
    const AIK = 'mutqan_gaccounts_ai';
    /** Distribution settings: sites per Gmail (2–3 …), each site's daily limit, automatic assignment, daily rotation. */
    public static function cfg() {
        $c = array_merge(['cap' => 3, 'perSite' => 15, 'auto' => false, 'rotate' => true, 'parallel' => 2], (array) get_option('mutqan_gaccounts_cfg', []));
        return ['cap' => max(1, min(8, (int) $c['cap'])), 'perSite' => max(3, min(30, (int) $c['perSite'])), 'auto' => !empty($c['auto']), 'rotate' => !empty($c['rotate']), 'parallel' => max(1, min(2, (int) $c['parallel']))];
    }
    /** The first saved key per provider, decrypted, for the site's own AI engine (Mutqan_AI::runtime). */
    public static function shared_keys() {
        $out = [];
        foreach (self::ai_all() as $k) { $p = (string) ($k['provider'] ?? ''); if (isset(self::AI[$p]) && !isset($out[$p])) { $v = self::dec($k['key'] ?? ''); if ($v !== '') { $out[$p] = $v; } } }
        return $out;
    }
    private static function ai_all() { return array_values((array) get_option(self::AIK, [])); }
    /**
     * The automatic recommendation: every site not yet on an account, most active first (posts, then live blog before a plain
     * face), goes to the healthy account carrying the fewest sites (ties: the older account). Nothing is applied by itself —
     * the owner approves with «اعتماد». When every account is full, it says how many more accounts are needed.
     */
    public static function plan($list) {
        $known = []; foreach ((array) get_option('mutqan_gaccounts_hosts', []) as $h) { if (!empty($h['host'])) { $known[strtolower($h['host'])] = $h; } }
        if (class_exists('Oxygen_Network')) { foreach (array_keys(Oxygen_Network::registry()) as $id) { $h = strtolower((string) Oxygen_Network::host_of($id)); if ($h !== '' && !isset($known[$h])) { $known[$h] = ['host' => $h, 'posts' => 0, 'active' => false]; } } }
        $have = []; foreach ($list as $a) { foreach ($a['sites'] as $s) { $have[strtolower($s)] = true; } }
        $todo = array_values(array_filter($known, function ($h) use ($have) { return empty($have[strtolower($h['host'])]); }));
        usort($todo, function ($x, $y) { return [(int) !empty($y['active']), (int) ($y['posts'] ?? 0)] <=> [(int) !empty($x['active']), (int) ($x['posts'] ?? 0)]; });
        $acc = array_values(array_filter($list, function ($a) { return $a['rt'] !== '' && !in_array($a['status'], ['revoked', 'error'], true) && in_array('blogger', $a['scopes'], true); }));
        $load = []; foreach ($acc as $a) { $load[$a['id']] = count($a['sites']); }
        $out = []; $left = 0;
        foreach ($todo as $h) {
            $best = null;
            foreach ($acc as $a) { if ($load[$a['id']] < self::cfg()['cap'] && ($best === null || $load[$a['id']] < $load[$best['id']])) { $best = $a; } }
            if (!$best) { $left++; continue; }
            $load[$best['id']]++;
            $out[] = ['host' => $h['host'], 'account' => $best['id'], 'name' => $best['label'] !== '' ? $best['label'] : ($best['email'] ?: $best['id']), 'posts' => (int) ($h['posts'] ?? 0), 'active' => !empty($h['active'])];
        }
        return ['suggest' => $out, 'needMore' => $left ? (int) ceil($left / self::cfg()['cap']) : 0, 'unassigned' => count($todo), 'cap' => self::cfg()['cap']];
    }

    private static function upsert($list, $email, $label, $rt, $scopes, $via) {
        $now = gmdate('c');
        foreach ($list as $i => $a) {
            if ($email !== '' && strtolower($a['email']) === strtolower($email)) {
                $list[$i] = array_merge($a, ['rt' => self::enc($rt), 'scopes' => $scopes, 'status' => 'ok', 'error' => '', 'connectedAt' => $now, 'checkedAt' => $now, 'via' => $via] + ($label !== '' ? ['label' => mb_substr($label, 0, 80)] : []));
                return $list;
            }
        }
        $list[] = self::norm(['id' => 'g' . substr(bin2hex(random_bytes(5)), 0, 8), 'email' => $email, 'label' => mb_substr($label, 0, 80), 'scopes' => $scopes, 'rt' => self::enc($rt), 'status' => 'ok', 'connectedAt' => $now, 'checkedAt' => $now, 'via' => $via]);
        return $list;
    }
    private static function mark($list, $id, $status, $err) {
        foreach ($list as $i => $a) { if ($a['id'] === $id) { $list[$i]['status'] = $status; $list[$i]['error'] = mb_substr((string) $err, 0, 200); $list[$i]['checkedAt'] = gmdate('c'); } }
        return $list;
    }

    /* ---------------------------------------------------------------- Google */

    private static function auth_url($label, $scopes, $hint, $ck = null) {
        $c = $ck !== null && $ck !== '' ? self::client_for($ck) : self::pick_client();
        if (!$c || $c['id'] === '' || $c['secret'] === '') { throw new Mutqan_Error('no_client', 'احفظ Client ID و Client Secret بتوع جوجل الأول (إعدادات تطبيق أكسجين).', 409); }
        $state = bin2hex(random_bytes(12));
        set_transient('mq_gacc_state_' . $state, ['label' => mb_substr($label, 0, 80), 'scopes' => $scopes, 'ck' => $c['key']], 1800);
        $q = ['client_id' => $c['id'], 'redirect_uri' => self::redirect_uri(), 'response_type' => 'code', 'access_type' => 'offline', 'prompt' => 'consent select_account',
            'scope' => 'openid email ' . implode(' ', array_map(function ($k) { return self::SCOPES[$k]; }, $scopes)), 'state' => $state];
        if (filter_var($hint, FILTER_VALIDATE_EMAIL)) { $q['login_hint'] = $hint; }
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($q);
    }

    /** Google sends the account's holder back here (the owner, or the customer on his own phone). */
    public static function callback($req) {
        $state = preg_replace('/[^a-f0-9]/', '', (string) $req->get_param('state'));
        $st = $state === '' ? false : get_transient('mq_gacc_state_' . $state);
        if (!$st) { return self::html('الرابط ده انتهى أو مش صادر من الموقع. اطلب رابط ربط جديد.'); }
        delete_transient('mq_gacc_state_' . $state);
        if ($req->get_param('error')) { return self::html('اتلغى الربط من صفحة جوجل.'); }
        $c = Mutqan_Blogger::cfg();
        if (($st['purpose'] ?? '') === 'login') { return self::login_callback($req, $c); }
        $cc = self::client_for((string) ($st['ck'] ?? ''));
        $res = wp_remote_post('https://oauth2.googleapis.com/token', ['timeout' => 20, 'body' => ['code' => (string) $req->get_param('code'), 'client_id' => $cc['id'], 'client_secret' => $cc['secret'], 'redirect_uri' => self::redirect_uri(), 'grant_type' => 'authorization_code']]);
        $d = json_decode(wp_remote_retrieve_body($res), true);
        if (empty($d['refresh_token'])) { return self::html('جوجل ما رجّعش مفتاح دائم: ' . ($d['error_description'] ?? $d['error'] ?? 'خطأ غير معروف')); }
        $email = self::email_of((string) ($d['access_token'] ?? ''));
        $list = self::upsert(array_map([__CLASS__, 'norm'], self::all()), $email, (string) $st['label'], (string) $d['refresh_token'], (array) $st['scopes'], 'consent');
        foreach ($list as $i => $a) { if ($email !== '' && strtolower($a['email']) === strtolower($email)) { $list[$i]['ck'] = (string) $cc['key']; } }
        if (!empty($st['uid']) && $email !== '') {   // a team member lending his Gmail to the publishing pool
            foreach ($list as $i => $a) { if (strtolower($a['email']) === $email) { $list[$i]['owner'] = (string) $st['uid']; $list[$i]['via'] = 'staff'; if ($list[$i]['label'] === '') { $list[$i]['label'] = (string) ($st['label'] ?? ''); } } }
        }
        self::put($list);
        return self::html('تم ربط الحساب ' . ($email ?: '') . ' ✅', true);
    }

    private static function refresh($rt, $ck = '') {
        $c = self::client_for($ck);
        $res = wp_remote_post('https://oauth2.googleapis.com/token', ['timeout' => 20, 'body' => ['client_id' => $c['id'], 'client_secret' => $c['secret'], 'refresh_token' => $rt, 'grant_type' => 'refresh_token']]);
        $d = json_decode(wp_remote_retrieve_body($res), true);
        if (empty($d['access_token'])) { throw new Mutqan_Error('bad_token', 'جوجل رفض المفتاح: ' . ($d['error_description'] ?? $d['error'] ?? 'غير معروف'), 422); }
        return (string) $d['access_token'];
    }
    /** The scopes Google really granted to this token, as our keys (the list we stored is only what we asked for). */
    private static function granted($at) {
        $r = wp_remote_get('https://oauth2.googleapis.com/tokeninfo?access_token=' . rawurlencode($at), ['timeout' => 10]);
        $d = json_decode(wp_remote_retrieve_body($r), true);
        if (!is_array($d) || empty($d['scope'])) { return null; }
        $have = preg_split('/\s+/', (string) $d['scope']); $out = [];
        foreach (self::SCOPES as $k => $u) { if (in_array($u, $have, true)) { $out[] = $k; } }
        return $out;
    }
    /** Re-test every linked Gmail: token alive, and which permissions it truly has. Runs on page open and every 6 hours. */
    public static function check_all() {
        $list = array_map([__CLASS__, 'norm'], self::all());
        foreach ($list as $i => $a) {
            if ($a['rt'] === '' || $a['status'] === 'revoked') { continue; }
            try {
                $at = self::refresh(self::dec($a['rt']), $a['ck']);
                $g = self::granted($at);
                if ($g !== null) { $list[$i]['scopes'] = $g; }
                $list[$i]['status'] = 'ok'; $list[$i]['error'] = ''; $list[$i]['checkedAt'] = gmdate('c');
            } catch (Throwable $e) { $list[$i]['status'] = 'revoked'; $list[$i]['error'] = mb_substr($e->getMessage(), 0, 160); $list[$i]['checkedAt'] = gmdate('c'); }
        }
        self::put($list);
        update_option('mutqan_gaccounts_checked', time(), false);
        return $list;
    }
    private static function email_of($at) {
        if ($at === '') { return ''; }
        $r = function_exists('wp_remote_get') ? wp_remote_get('https://openidconnect.googleapis.com/v1/userinfo', ['timeout' => 10, 'headers' => ['authorization' => 'Bearer ' . $at]]) : null;
        $d = $r ? json_decode(wp_remote_retrieve_body($r), true) : null;
        return is_array($d) && !empty($d['email']) ? strtolower((string) $d['email']) : '';
    }
    private static function html($msg, $back = false) {
        header('Content-Type: text/html; charset=utf-8');
        $go = 'https://desk.oxygen11.com/desk.html#/staff/google-accounts';
        echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width">' . ($back ? '<meta http-equiv="refresh" content="2;url=' . esc_attr($go) . '">' : '')
            . '<body dir="rtl" style="font-family:sans-serif;padding:24px;font-size:18px">' . esc_html($msg) . ($back ? '<p><a href="' . esc_attr($go) . '">الرجوع لصفحة الحسابات</a></p>' : '') . '</body>';
        exit;
    }

    /* ---------------------------------------------------------------- team sign-in with Google (owner approves the Gmail first) */

    const SIGNIN = 'mutqan_gsignin';
    private static function si() { $v = get_option(self::SIGNIN, []); $v = is_array($v) ? $v : []; return ['allowed' => (array) ($v['allowed'] ?? []), 'pending' => (array) ($v['pending'] ?? [])]; }
    private static function si_put($v) { update_option(self::SIGNIN, $v, false); }
    private static function lower($e) { return strtolower(trim((string) $e)); }

    /** Where does this Gmail stand: approved for a team user, or still waiting for the owner. Pure and testable. */
    public static function signin_resolve($email) {
        $email = self::lower($email); $v = self::si();
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) { return ['state' => 'bad']; }
        if (!empty($v['allowed'][$email]['uid'])) { return ['state' => 'ok', 'uid' => (string) $v['allowed'][$email]['uid']]; }
        $v['pending'][$email] = ['at' => gmdate('c')];
        if (count($v['pending']) > 50) { $v['pending'] = array_slice($v['pending'], -50, null, true); }
        self::si_put($v);
        return ['state' => 'pending'];
    }
    private static function login_url() {
        $c = Mutqan_Blogger::cfg();
        if ($c['client_id'] === '' || $c['client_secret'] === '') { throw new Mutqan_Error('no_client', 'ربط جوجل لسه ما اتجهزش على الموقع.', 409); }
        $state = bin2hex(random_bytes(16));
        set_transient('mq_gacc_state_' . $state, ['purpose' => 'login'], 900);
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query(['client_id' => $c['client_id'], 'redirect_uri' => self::redirect_uri(), 'response_type' => 'code', 'scope' => 'openid email', 'prompt' => 'select_account', 'state' => $state]);
    }
    private static function login_callback($req, $c) {
        $go = 'https://desk.oxygen11.com/desk.html#/staff?gsi=';
        if ($req->get_param('error')) { header('Location: ' . $go . 'cancel'); exit; }
        $res = wp_remote_post('https://oauth2.googleapis.com/token', ['timeout' => 20, 'body' => ['code' => (string) $req->get_param('code'), 'client_id' => $c['client_id'], 'client_secret' => $c['client_secret'], 'redirect_uri' => self::redirect_uri(), 'grant_type' => 'authorization_code']]);
        $d = json_decode(wp_remote_retrieve_body($res), true);
        $email = self::email_of((string) ($d['access_token'] ?? ''));
        $r = self::signin_resolve($email);
        if ($r['state'] !== 'ok') { header('Location: ' . $go . ($r['state'] === 'pending' ? 'pending&e=' . rawurlencode($email) : 'bad')); exit; }
        $code = bin2hex(random_bytes(20));
        set_transient('mq_gsi_code_' . $code, $r['uid'], 120);   // one use, two minutes
        header('Location: ' . $go . 'ok&c=' . $code); exit;
    }

    /** One entry for the sign-in API. Public: begin, exchange. Signed-in team member: contribute, mine. Owner: list, allow, revoke. */
    public static function signin($in, $p) {
        $op = (string) ($in['op'] ?? '');
        if ($op === 'begin') { Mutqan_Limiter::hit('gsignin_begin', 30, 600); return ['url' => self::login_url()]; }
        if ($op === 'exchange') {
            Mutqan_Limiter::hit('gsignin_ex', 20, 600);
            $code = preg_replace('/[^a-f0-9]/', '', (string) ($in['code'] ?? ''));
            $uid = $code === '' ? false : get_transient('mq_gsi_code_' . $code);
            if (!$uid) { throw new Mutqan_Error('bad_code', 'انتهت صلاحية الدخول. جرّب تاني.', 401); }
            delete_transient('mq_gsi_code_' . $code);
            $u = Mutqan_Auth::user_row((string) $uid);
            if (!$u || ($u['status'] ?? '') !== 'active' || empty($u['role'])) { throw new Mutqan_Error('disabled', 'هذا الحساب موقوف أو مش ضمن الفريق.', 403); }
            return Mutqan_Auth::login_as($u);
        }
        Mutqan_Auth::require_user($p);
        if ($op === 'contribute') {   // a team member lends his Gmail to the publishing pool: all four permissions, linked to the server automatically
            if (empty($p['role'])) { throw new Mutqan_Error('forbidden', 'للفريق فقط.', 403); }
            return ['url' => self::contribute_url($p)];
        }
        if ($op === 'mine') {
            $mine = array_values(array_filter(array_map([__CLASS__, 'norm'], self::all()), function ($a) use ($p) { return ($a['owner'] ?? '') === $p['id']; }));
            return ['accounts' => array_map(function ($a) { return ['email' => $a['email'], 'status' => $a['status'], 'sites' => count($a['sites']), 'scopes' => $a['scopes']]; }, $mine)];
        }
        Mutqan_Auth::require_owner($p);
        $v = self::si();
        if ($op === 'allow') {
            $email = self::lower($in['email'] ?? ''); $uid = (string) ($in['userId'] ?? '');
            $u = Mutqan_Auth::user_row($uid);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !$u || empty($u['role'])) { throw new Mutqan_Error('bad_input', 'اكتب جيميل صحيح واختار عضو من الفريق.', 400); }
            $v['allowed'][$email] = ['uid' => $uid, 'at' => gmdate('c')]; unset($v['pending'][$email]); self::si_put($v);
        } elseif ($op === 'revoke') {
            unset($v['allowed'][self::lower($in['email'] ?? '')]); self::si_put($v);
        } elseif ($op !== 'list') { throw new Mutqan_Error('bad_op', 'عملية غير معروفة.', 400); }
        $v = self::si();
        $team = array_map(function ($m) { return ['id' => $m['id'], 'name' => $m['name'], 'role' => $m['role']]; }, Mutqan_Auth::staff_members());
        $names = []; foreach ($team as $m) { $names[$m['id']] = $m['name']; }
        return ['allowed' => array_values(array_map(function ($e, $x) use ($names) { return ['email' => $e, 'userId' => $x['uid'], 'name' => $names[$x['uid']] ?? '—']; }, array_keys($v['allowed']), $v['allowed'])),
            'pending' => array_keys($v['pending']), 'team' => $team];
    }
    private static function contribute_url($p) {
        $c = self::pick_client();
        if (!$c) { throw new Mutqan_Error('no_client', 'ربط جوجل لسه ما اتجهزش على الموقع.', 409); }
        $state = bin2hex(random_bytes(16));
        set_transient('mq_gacc_state_' . $state, ['label' => mb_substr((string) ($p['name'] ?? ''), 0, 80), 'scopes' => self::DEFAULT, 'uid' => (string) $p['id'], 'ck' => $c['key']], 1800);
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query(['client_id' => $c['id'], 'redirect_uri' => self::redirect_uri(), 'response_type' => 'code', 'access_type' => 'offline', 'prompt' => 'consent select_account',
            'scope' => 'openid email ' . implode(' ', array_map(function ($k) { return self::SCOPES[$k]; }, self::DEFAULT)), 'state' => $state]);
    }

    /* ---------------------------------------------------------------- the VPS */

    /** Signed body {ts, op: pull|report, ...}. pull → the whole pool with live refresh tokens; report → one account's health. */
    public static function sync($raw, $sig) {
        Mutqan_Limiter::hit('gaccounts_sync', 120, 3600);
        if (!is_string($sig) || $sig === '' || !hash_equals(hash_hmac('sha256', $raw, self::secret()), strtolower($sig))) { throw new Mutqan_Error('forbidden', 'توقيع غير صحيح.', 403); }
        $b = json_decode($raw, true);
        if (!is_array($b) || abs(time() - (int) ($b['ts'] ?? 0)) > 300) { throw new Mutqan_Error('forbidden', 'الطلب قديم.', 403); }
        $list = array_map([__CLASS__, 'norm'], self::all());
        if (($b['op'] ?? '') === 'ack') {   // the server's own report after a pass: who worked, who did not, who is new
            $a = (array) ($b['summary'] ?? []);
            update_option('mutqan_gaccounts_ack', ['at' => gmdate('c'), 'run' => (int) ($b['run'] ?? 0), 'accounts' => array_slice((array) ($a['accounts'] ?? []), 0, 100), 'newAccounts' => array_slice((array) ($a['newAccounts'] ?? []), 0, 50),
                'posts' => (int) ($a['posts'] ?? 0), 'skipped' => (int) ($a['skipped'] ?? 0), 'errors' => array_slice(array_map(function ($x) { return mb_substr((string) $x, 0, 120); }, (array) ($a['errors'] ?? [])), 0, 6)], false);
            return ['ok' => true];
        }
        if (($b['op'] ?? '') === 'hosts') {
            $h = []; foreach (array_slice((array) ($b['hosts'] ?? []), 0, 300) as $x) { $x = (array) $x; if (!empty($x['host'])) { $h[] = ['host' => strtolower(mb_substr((string) $x['host'], 0, 120)), 'posts' => (int) ($x['posts'] ?? 0), 'active' => !empty($x['active'])]; } }
            update_option('mutqan_gaccounts_hosts', $h, false);
            return ['ok' => true, 'n' => count($h)];
        }
        if (($b['op'] ?? '') === 'daily') {   // the publishing server's end-of-day report → the owner's reports (same signed channel, no n8n secret needed)
            $text = mb_substr(trim((string) ($b['text'] ?? '')), 0, 3500);
            if ($text === '') { throw new Mutqan_Error('bad_input', 'التقرير فاضي.', 400); }
            $day = preg_replace('/[^0-9-]/', '', (string) ($b['day'] ?? gmdate('Y-m-d')));
            if (get_transient('mq_blogger_daily_' . $day)) { return ['ok' => true, 'dup' => true]; }
            set_transient('mq_blogger_daily_' . $day, 1, 2 * DAY_IN_SECONDS);
            $n = class_exists('Mutqan_WA_Central') ? Mutqan_WA_Central::to_master($text, 'daily-blogger-' . $day) : 0;
            return ['ok' => true, 'sent' => (int) $n];
        }
        if (($b['op'] ?? '') === 'report') {
            $id = (string) ($b['id'] ?? ''); $st = in_array($b['status'] ?? '', ['ok', 'revoked', 'limited', 'error'], true) ? $b['status'] : 'error';
            foreach ($list as $a) {
                if ($a['id'] !== $id) { continue; }
                if ($a['status'] !== $st && $st !== 'ok' && $st !== 'limited') { self::alert($a, $st, (string) ($b['error'] ?? '')); }
                $list = self::mark($list, $id, $st, (string) ($b['error'] ?? ''));
            }
            self::put($list);
            return ['ok' => true];
        }
        $cfg = self::cfg();
        if ($cfg['auto']) {   // «تلقائي»: sites without an account are placed by the same recommendation, no approval needed
            foreach (self::plan($list)['suggest'] as $m) { foreach ($list as $i => $a) { if ($a['id'] === $m['account']) { $list[$i]['sites'][] = $m['host']; } } }
            self::put($list);
        }
        if ($cfg['rotate'] && count($list) > 1) { $r = (int) floor(time() / 86400) % count($list); $list = array_merge(array_slice($list, $r), array_slice($list, 0, $r)); }   // another account leads each day
        $c = Mutqan_Blogger::cfg(); $out = [];
        foreach ($list as $a) {
            if ($a['rt'] === '' || $a['status'] === 'revoked') { continue; }
            $row = ['id' => $a['id'], 'email' => $a['email'], 'label' => $a['label'], 'scopes' => $a['scopes'], 'sites' => $a['sites'], 'refresh_token' => self::dec($a['rt'])];
            if ($a['ck'] !== '') { $cc = self::client_for($a['ck']); $row['client_id'] = $cc['id']; $row['client_secret'] = $cc['secret']; $row['project'] = $a['ck']; }
            $out[] = $row;
        }
        $ai = [];
        foreach (self::ai_all() as $k) { $n = self::AI[$k['provider']] ?? ''; $v = self::dec($k['key']); if ($n !== '' && $v !== '') { $ai[$n] = isset($ai[$n]) ? $ai[$n] . ',' . $v : $v; } }
        // and the keys typed in the AI settings reach the article writer too (one key, every part of the system)
        if (class_exists('Mutqan_AI')) { foreach (Mutqan_AI::settings()['providers'] as $pid => $pc) { $n = self::AI[$pid] ?? ''; if ($n !== '' && !isset($ai[$n]) && (string) ($pc['key'] ?? '') !== '' && !empty($pc['enabled'])) { $ai[$n] = (string) $pc['key']; } } }
        update_option('mutqan_gaccounts_pull', gmdate('c'), false);
        $rev = md5(json_encode([array_map(function ($a) { return [$a['id'], $a['status'], $a['sites']]; }, self::all()), self::cfg(), array_map(function ($k) { return $k['id']; }, self::ai_all())]));
        return ['client_id' => $c['client_id'], 'client_secret' => $c['client_secret'], 'accounts' => $out, 'cfg' => $cfg, 'ai' => $ai, 'rev' => $rev, 'run' => (int) get_option('mutqan_gaccounts_run', 0)];
    }

    private static function alert($a, $st, $err) {
        $name = $a['label'] !== '' ? $a['label'] : ($a['email'] ?: $a['id']);
        Mutqan_Store::insert('_push', ['target' => ['role' => 'owner'], 'title' => 'حساب جوجل وقف: ' . $name, 'body' => ($st === 'revoked' ? 'الصلاحية اتلغت أو انتهت — اربطه تاني من «حسابات جوجل».' : 'السيرفر بيبلّغ عن خطأ: ' . mb_substr($err, 0, 100)) . ' باقي الحسابات شغالة.',
            'url' => '#/staff/google-accounts', 'sound' => 'bell', 'priority' => 'high', 'event' => 'gaccount', 'from' => 'system'], null, ['expiresAt' => gmdate('c', time() + 3 * 86400)], self::sys());
    }
}
