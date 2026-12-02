<?php
if (!defined('ABSPATH')) { exit; }

/**
 * «الاشتراكات والتجديدات» (owner, 2026-12-02): one page that knows every subscription we pay for — the two Claude accounts,
 * the VPS, the hosting, the domains, the two GitHub accounts — with the renewal date, the expiry date, the alert schedule,
 * and tells the owner before it happens (a loud push to the owner, once per alert).
 *
 * Each item: group (claude|vps|hosting|domain|github|other), name, renewAt, expiresAt (YYYY-MM-DD), limitAt (when the
 * usage limit resets / ends — Claude), alerts (days before: e.g. [4,1,0]), note. GitHub also: used / total minutes
 * (free Actions minutes, 2000) — an alert at 80 %, at 100 %, and on the reset date.
 * A cron checks every hour; the alert sent is remembered (item|date-kind|offset|date) so each fires once.
 * No secrets are kept here — only names, dates and numbers.
 */
final class Mutqan_Renewals {

    const OPT = 'mutqan_renewals';
    const SENT = 'mutqan_renewals_sent';
    const CRON = 'mutqan_renewals_check';
    const GROUPS = ['claude' => 'Claude', 'vps' => 'سيرفر VPS', 'hosting' => 'استضافة', 'domain' => 'دومين', 'github' => 'GitHub', 'other' => 'أخرى'];
    const DAYS = ['claude' => [4, 1, 0], 'vps' => [7, 0], 'hosting' => [7, 0], 'domain' => [7, 0], 'github' => [3, 0], 'other' => [7, 0]];

    public static function boot() {
        add_action(self::CRON, [__CLASS__, 'check']);
        add_action('init', function () { if (!wp_next_scheduled(self::CRON)) { wp_schedule_event(time() + 600, 'hourly', self::CRON); } }, 5);
        add_action('rest_api_init', function () {
            register_rest_route(Mutqan_Rest::NS, '/renewals', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => function ($req) {
                try {
                    Mutqan_Auth::reset_memo();
                    $p = Mutqan_Auth::principal($req);
                    return new WP_REST_Response(['data' => self::handle($req->get_json_params() ?: [], $p)], 200);
                } catch (Mutqan_Error $e) {
                    return new WP_REST_Response(['error' => ['code' => $e->slug, 'message' => $e->getMessage()]], $e->status);
                } catch (Throwable $e) {
                    error_log('[mutqan renewals] ' . $e->getMessage());
                    return new WP_REST_Response(['error' => ['code' => 'server_error', 'message' => 'تعذّر تنفيذ العملية.']], 500);
                }
            }]);
        });
    }

    private static function sys() { return ['kind' => 'user', 'role' => 'owner', 'id' => 'system', 'powers' => ['read', 'write', 'manage']]; }

    private static function seed() {
        $mk = function ($id, $g, $name) { return ['id' => $id, 'group' => $g, 'name' => $name, 'renewAt' => '', 'expiresAt' => '', 'limitAt' => '', 'alerts' => self::DAYS[$g], 'note' => '', 'used' => null, 'total' => $g === 'github' ? 2000 : null]; };
        return [
            $mk('claude-alizeidan', 'claude', 'Claude — حساب alizeidan (الحالي)'),
            $mk('claude-www', 'claude', 'Claude — حساب www.التكييف.com'),
            $mk('vps', 'vps', 'سيرفر VPS'),
            $mk('hosting', 'hosting', 'استضافة Hostinger'),
            $mk('github-alizeidan', 'github', 'GitHub — alizeidan123 (دقائق Actions)'),
            $mk('github-www', 'github', 'GitHub — حساب www (دقائق Actions)'),
        ];
    }

    public static function items() {
        $a = get_option(self::OPT, null);
        if (!is_array($a)) { $a = self::seed(); update_option(self::OPT, $a, false); }
        return $a;
    }

    private static function clean($it, $old = []) {
        $date = function ($v) { $v = trim((string) $v); return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : ''; };
        $g = isset(self::GROUPS[$it['group'] ?? '']) ? $it['group'] : ($old['group'] ?? 'other');
        $al = [];
        foreach ((array) ($it['alerts'] ?? self::DAYS[$g]) as $d) { $d = (int) $d; if ($d >= 0 && $d <= 60) { $al[$d] = $d; } }
        rsort($al);
        return [
            'id' => (string) ($old['id'] ?? ($it['id'] ?? ('x' . wp_generate_password(8, false)))),
            'group' => $g,
            'name' => mb_substr(sanitize_text_field((string) ($it['name'] ?? ($old['name'] ?? ''))), 0, 80) ?: 'اشتراك',
            'renewAt' => $date($it['renewAt'] ?? ''), 'expiresAt' => $date($it['expiresAt'] ?? ''), 'limitAt' => $date($it['limitAt'] ?? ''),
            'alerts' => array_values($al) ?: self::DAYS[$g],
            'note' => mb_substr(sanitize_text_field((string) ($it['note'] ?? '')), 0, 160),
            'url' => preg_match('#^https://[^\s]{4,300}$#', trim((string) ($it['url'] ?? ($old['url'] ?? '')))) ? trim((string) ($it['url'] ?? ($old['url'] ?? ''))) : '',
            'used' => isset($it['used']) && $it['used'] !== '' && $it['used'] !== null ? max(0, (int) $it['used']) : null,
            'total' => isset($it['total']) && $it['total'] !== '' && $it['total'] !== null ? max(1, (int) $it['total']) : ($g === 'github' ? 2000 : null),
        ];
    }

    /** POST /renewals — {op:list|save|remove|check, item?, id?}: owner only. */
    public static function handle($in, $p) {
        if (($p['role'] ?? '') !== 'owner') { throw new Mutqan_Error('forbidden', 'للمالك فقط.', 403); }
        $items = self::items();
        $op = (string) ($in['op'] ?? 'list');
        if ($op === 'save') {
            $it = (array) ($in['item'] ?? []);
            $found = false;
            foreach ($items as $i => $o) { if ($o['id'] === (string) ($it['id'] ?? '')) { $items[$i] = self::clean($it, $o); $found = true; } }
            if (!$found) { $items[] = self::clean($it); }
            update_option(self::OPT, $items, false);
            self::check();
        } elseif ($op === 'remove') {
            $id = (string) ($in['id'] ?? '');
            $items = array_values(array_filter($items, function ($o) use ($id) { return $o['id'] !== $id; }));
            update_option(self::OPT, $items, false);
        } elseif ($op === 'check') {
            $n = self::check(true);
            return ['items' => self::view($items), 'sent' => $n, 'groups' => self::GROUPS];
        }
        return ['items' => self::view($items), 'groups' => self::GROUPS];
    }

    private static function today() { return (new DateTime('now', new DateTimeZone('Asia/Riyadh')))->setTime(0, 0); }
    private static function left($ymd) { if ($ymd === '') { return null; } try { return (int) self::today()->diff(new DateTime($ymd . ' 00:00', new DateTimeZone('Asia/Riyadh')))->format('%r%a'); } catch (Throwable $e) { return null; } }

    /** Where the owner presses «تجديد»: the provider's own renewal page (the payment itself is always his click there). */
    const PAY = ['claude' => 'https://claude.ai/settings/billing', 'vps' => 'https://hpanel.hostinger.com/billing/subscriptions', 'hosting' => 'https://hpanel.hostinger.com/billing/subscriptions',
        'domain' => 'https://hpanel.hostinger.com/billing/subscriptions', 'github' => 'https://github.com/settings/billing/summary'];

    private static function view($items) {
        foreach ($items as &$it) {
            $it['renewUrl'] = ($it['url'] ?? '') !== '' ? $it['url'] : (self::PAY[$it['group']] ?? '');
            $it['leftRenew'] = self::left($it['renewAt']); $it['leftExpire'] = self::left($it['expiresAt']); $it['leftLimit'] = self::left($it['limitAt']);
            $it['pct'] = ($it['used'] !== null && $it['total']) ? (int) round($it['used'] * 100 / $it['total']) : null;
        }
        return $items;
    }

    /** What has to be said now: [[key, title, body], …]. */
    private static function due($it) {
        $out = [];
        $g = self::GROUPS[$it['group']] ?? '';
        foreach ([['renewAt', 'تجديد', 'موعد التجديد'], ['expiresAt', 'انتهاء', 'انتهاء الاشتراك'], ['limitAt', 'ليمت', $it['group'] === 'github' ? 'تصفير الدقائق' : 'انتهاء الليمت']] as [$k, $kind, $label]) {
            $left = self::left((string) $it[$k]);
            if ($left === null || $left < 0) { continue; }
            foreach ($it['alerts'] as $d) {
                if ($left === (int) $d) {
                    $when = $d === 0 ? 'النهارده' : ($d === 1 ? 'بكرة' : "بعد {$d} أيام");
                    $out[] = [$k . '|' . $d . '|' . $it[$k], ($d <= 1 ? '🚨 ' : '⏰ ') . $it['name'] . ' — ' . $label . ' ' . $when, $label . ': ' . $it[$k] . "\n" . ($d === 0 ? 'ادخل جدّد دلوقتي.' : 'جهّز التجديد.')];
                }
            }
        }
        if ($it['group'] === 'github' && $it['used'] !== null && $it['total']) {
            $pct = (int) floor($it['used'] * 100 / $it['total']);
            $mon = gmdate('Y-m');
            if ($pct >= 100) { $out[] = ['full|' . $mon, '🚨 ' . $it['name'] . ' — الدقائق خلصت (' . $it['used'] . ' / ' . $it['total'] . ')', 'الأتمتة والنشر بـ Actions هتقف لحد التصفير.']; }
            elseif ($pct >= 80) { $out[] = ['near|' . $mon, '⚠️ ' . $it['name'] . ' — قربت تخلص (' . $pct . '% — ' . $it['used'] . ' / ' . $it['total'] . ')', 'وفّر الدقائق أو جهّز البديل قبل ما تقف.']; }
        }
        return $out;
    }

    /** Hourly: fire what is due and has not fired. Returns how many were sent. */
    public static function check($force = false) {
        $sent = get_option(self::SENT, []); $sent = is_array($sent) ? $sent : [];
        $n = 0;
        foreach (self::items() as $it) {
            foreach (self::due($it) as [$key, $title, $body]) {
                $k = $it['id'] . '|' . $key;
                if (isset($sent[$k])) { continue; }
                try {
                    Mutqan_Store::insert('_push', ['target' => ['role' => 'owner'], 'title' => $title, 'body' => $body, 'url' => '#/staff/renewals', 'sound' => 'bell', 'priority' => 'high', 'event' => 'renewal', 'from' => 'system'], null, ['expiresAt' => gmdate('c', time() + 3 * 86400)], self::sys());
                    $sent[$k] = gmdate('c'); $n++;
                } catch (Throwable $e) { /* try again next hour */ }
            }
        }
        if (count($sent) > 400) { $sent = array_slice($sent, -300, null, true); }
        update_option(self::SENT, $sent, false);
        return $n;
    }
}
