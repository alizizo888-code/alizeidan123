<?php
/**
 * «محادثات الذكاء الاصطناعي مع العملاء» (owner 2026-11-28): every question a customer asks the site assistant and the
 * answer he got, grouped by visit, so the owner and operations can read how the bot is treating customers.
 * Kept 30 days (expiresAt), no IP. WhatsApp bot conversations stay in the WhatsApp centre where they already live.
 */
if (!defined('ABSPATH')) { exit; }

final class Mutqan_ChatLog {
    const COLL = '_ai_chats';
    const DAYS = 30;

    private static function sys() { return ['id' => 'system', 'role' => 'owner', 'powers' => ['read', 'write', 'manage'], 'kind' => 'user', 'name' => 'سجل المحادثات']; }
    private static function clean($s, $n) { return is_scalar($s) ? mb_substr(trim(wp_strip_all_tags((string) $s)), 0, $n) : ''; }

    public static function boot() {
        add_action('rest_api_init', function () {
            register_rest_route(Mutqan_Rest::NS, '/chatlog', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => function ($req) {
                try { Mutqan_Auth::reset_memo(); self::log($req->get_json_params() ?: [], Mutqan_Auth::principal($req)); } catch (Throwable $e) { /* logging never breaks the chat */ }
                return new WP_REST_Response(['ok' => true], 200);
            }]);
        });
    }

    /** One exchange: {sid, q, a, site, url, kind?}. Staff testing the bot are not logged. */
    public static function log($in, $p) {
        if (!is_array($in)) { return false; }
        $role = (string) ($p['role'] ?? '');
        if (in_array($role, ['owner', 'operations', 'supervisor', 'technician'], true)) { return false; }
        $sid = preg_replace('/[^a-z0-9]/i', '', is_scalar($in['sid'] ?? null) ? (string) $in['sid'] : '');
        $q = self::clean($in['q'] ?? '', 800); $a = self::clean($in['a'] ?? '', 1500);
        if (strlen($sid) < 6 || ($q === '' && $a === '')) { return false; }
        Mutqan_Limiter::hit('chatlog', 120, 600, substr($sid, 0, 24));
        Mutqan_Store::insert(self::COLL, [
            'sid' => substr($sid, 0, 24), 'q' => $q, 'a' => $a, 'site' => self::clean($in['site'] ?? '', 60),
            'url' => self::clean($in['url'] ?? '', 200), 'via' => self::clean($in['kind'] ?? 'ai', 20),
            'userId' => ($p['kind'] ?? '') === 'user' ? (string) ($p['id'] ?? '') : '', 'name' => self::clean($p['name'] ?? '', 60), 'at' => gmdate('c'),
        ], null, ['expiresAt' => gmdate('c', time() + self::DAYS * 86400)], self::sys(), true);
        return true;
    }

    /** For owner / operations: the visits (newest first) with their messages. */
    public static function list($p, $in = []) {
        if (!in_array((string) ($p['role'] ?? ''), ['owner', 'operations', 'supervisor'], true)) { throw new Mutqan_Error('forbidden', 'للمالك والعمليات.', 403); }
        global $wpdb;
        $t = Mutqan_Store::table('docs');
        $q = is_scalar($in['q'] ?? null) ? mb_substr(trim((string) $in['q']), 0, 100) : '';
        $sql = "SELECT * FROM $t WHERE coll = %s" . ($q !== '' ? " AND data LIKE %s" : '') . " ORDER BY created_at DESC LIMIT 1500";
        $rows = $wpdb->get_results($q !== '' ? $wpdb->prepare($sql, self::COLL, '%' . $wpdb->esc_like($q) . '%') : $wpdb->prepare($sql, self::COLL), ARRAY_A) ?: [];
        $by = [];
        foreach ($rows as $r) {
            $d = Mutqan_Store::row_to_doc($r);
            $s = (string) ($d['sid'] ?? '');
            if (!isset($by[$s])) { $by[$s] = ['sid' => $s, 'site' => $d['site'] ?? '', 'name' => $d['name'] ?? '', 'last' => $d['at'] ?? '', 'first' => $d['at'] ?? '', 'msgs' => []]; }
            $by[$s]['first'] = $d['at'] ?? $by[$s]['first'];
            if (!$by[$s]['name'] && !empty($d['name'])) { $by[$s]['name'] = $d['name']; }
            $by[$s]['msgs'][] = ['q' => $d['q'] ?? '', 'a' => $d['a'] ?? '', 'at' => $d['at'] ?? '', 'via' => $d['via'] ?? 'ai', 'url' => $d['url'] ?? ''];
        }
        foreach ($by as &$v) { $v['msgs'] = array_reverse($v['msgs']); $v['count'] = count($v['msgs']); }
        return ['visits' => array_slice(array_values($by), 0, 200), 'days' => self::DAYS];
    }
}
