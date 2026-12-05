<?php
if (!defined('ABSPATH')) { exit; }

/**
 * «مدير العمليات الذكي» (owner, 2026-11-28 — the Ilora-style idea): four workers that run by themselves every 10 minutes.
 *  🧾 الاستقبال  — an order the customer has not confirmed for 30 min → tells operations (once).
 *  🧭 الموزّع    — an order with no technician → finds the nearest free live technician and PROPOSES him; nothing is
 *                   assigned until the owner / operations press «وافق» (or the owner turns on «إسناد تلقائي»).
 *  📞 المتابع    — a technician who has not moved an order for 60 min (assigned / on the way) → tells operations.
 *  💰 المحاسب    — after 10 pm Riyadh: today's done jobs and money per technician, written to the log.
 * Everything it does is written to its log (last 300 lines) — the desk page «مدير العمليات الذكي» shows it.
 */
final class Mutqan_OpsAgent {

    const LOG = 'mutqan_opsagent_log';
    const SUG = 'mutqan_opsagent_sug';
    const CFG = 'mutqan_opsagent_cfg';

    public static function boot() { add_action('mutqan_remind', [__CLASS__, 'tick'], 30); }
    private static function sys() { return ['kind' => 'user', 'role' => 'owner', 'id' => 'system', 'name' => 'مدير العمليات الذكي', 'powers' => ['read', 'write', 'manage']]; }
    private static function opt_list($k) { $v = get_option($k, []); return is_array($v) ? array_filter($v, 'is_array') : []; }
    public static function cfg() { $c = get_option(self::CFG, []); return array_merge(['on' => true, 'autoAssign' => false, 'maxKm' => 15], is_array($c) ? $c : []); }

    private static function log($who, $text, $order = '') {
        $l = self::opt_list(self::LOG);
        $l[] = ['at' => gmdate('c'), 'who' => $who, 'text' => mb_substr($text, 0, 300), 'order' => (string) $order];
        if (count($l) > 300) { $l = array_slice($l, -300); }
        update_option(self::LOG, $l, false);
    }
    private static function mins($iso) { $t = strtotime((string) $iso); return $t ? (int) floor((time() - $t) / 60) : 0; }
    private static function flag($o, $k) { return !empty(((array) ($o['agent'] ?? []))[$k]); }
    private static function mark($o, $k) {
        $a = (array) ($o['agent'] ?? []); $a[$k] = gmdate('c');
        try { Mutqan_Store::update('orders', (string) $o['id'], ['agent' => $a], self::sys()); } catch (Throwable $e) { /* best effort */ }
    }
    private static function alert($title, $body, $o, $event) {
        if (class_exists('Mutqan_Rest') && method_exists('Mutqan_Rest', 'admin_alert')) {
            Mutqan_Rest::admin_alert($title, $body, '#/staff/order/' . $o['id'], $event, 'high', (string) $o['id']);
        }
    }

    public static function tick() {
        $c = self::cfg();
        if (!$c['on'] || get_transient('mq_opsagent_lock')) { return; }
        set_transient('mq_opsagent_lock', 1, 9 * MINUTE_IN_SECONDS);
        try {
            $open = Mutqan_Store::select('orders', ['status' => ['in' => ['new', 'forced', 'pending', 'unassigned', 'assigned', 'accepted', 'en_route', 'nearby']]], ['order' => '-createdAt', 'limit' => 300], self::sys());
            $fleet = null;
            $sug = self::opt_list(self::SUG);
            foreach ($open as $o) {
                $name = (string) ($o['clientName'] ?? 'عميل'); $svc = (string) ($o['serviceLabel'] ?? 'طلب');
                // 🧾 reception
                if (($o['customerConfirmed'] ?? null) === false && self::mins($o['createdAt'] ?? '') >= 30 && !self::flag($o, 'recv')) {
                    self::mark($o, 'recv');
                    self::log('الاستقبال', "$name ($svc) لسه ماأكدش الطلب من نص ساعة — محتاج حد يكلمه", $o['id']);
                    self::alert('🧾 الاستقبال: عميل ماأكدش', "$name — $svc", $o, 'agent_recv');
                }
                // 🧭 dispatcher
                if (in_array($o['status'] ?? '', ['new', 'forced'], true) && empty($o['technicianId']) && !empty($o['lat']) && !isset($sug[(string) $o['id']])) {
                    if ($fleet === null) { $fleet = class_exists('Mutqan_Route') ? Mutqan_Route::fleet() : ['techs' => []]; }
                    $best = null;
                    foreach ((array) ($fleet['techs'] ?? []) as $t) {
                        if (empty($t['lat']) || !empty($t['off']) || !empty($t['job']) || empty($t['live'])) { continue; }
                        $km = Mutqan_Route::km($t['lat'], $t['lng'], $o['lat'], $o['lng']);
                        if ($km <= $c['maxKm'] && (!$best || $km < $best['km'])) { $best = ['id' => (string) $t['id'], 'name' => (string) ($t['name'] ?? 'فني'), 'km' => round($km, 1)]; }
                    }
                    if ($best) {
                        if ($c['autoAssign']) {
                            try { Mutqan_Route::assign((string) $o['id'], $best['id'], self::sys()); self::log('الموزّع', "اسند $svc لـ {$best['name']} تلقائي (على بعد {$best['km']} كم)", $o['id']); }
                            catch (Throwable $e) { self::log('الموزّع', 'ماقدرتش أسند: ' . $e->getMessage(), $o['id']); }
                        } else {
                            $sug[(string) $o['id']] = ['order' => (string) $o['id'], 'client' => $name, 'svc' => $svc, 'tech' => $best['id'], 'techName' => $best['name'], 'km' => $best['km'], 'at' => gmdate('c')];
                            self::log('الموزّع', "أقترح {$best['name']} لطلب $name ($svc) — على بعد {$best['km']} كم. مستني موافقتك", $o['id']);
                        }
                    }
                }
                // 📞 follow-up
                if (in_array($o['status'] ?? '', ['assigned', 'accepted', 'en_route', 'nearby'], true) && self::mins($o['updatedAt'] ?? ($o['assignedAt'] ?? '')) >= 60 && !self::flag($o, 'follow')) {
                    self::mark($o, 'follow');
                    $tech = (string) ($o['technicianName'] ?? 'الفني');
                    self::log('المتابع', "$tech ماحركش طلب $name من ساعة — كلّمه أو حوّل الطلب", $o['id']);
                    self::alert('📞 المتابع: طلب واقف', "$tech — $name ($svc)", $o, 'agent_follow');
                    if (class_exists('Mutqan_AiCalls')) { $call = Mutqan_AiCalls::request((string) $o['id'], 'late', ['brand' => function_exists('get_bloginfo') ? get_bloginfo('name') : '', 'tech' => $tech, 'svc' => $svc]); if (!empty($call['locked'])) { self::log('المتابع', 'كان هيتصل بالعميل يعتذر (المكالمات مقفولة لحد موافقتك)', $o['id']); } }
                }
            }
            // drop proposals for orders that got a technician meanwhile
            $ids = array_column($open, 'id');
            foreach ($sug as $k => $s) { if (!in_array($k, $ids, true)) { unset($sug[$k]); } }
            update_option(self::SUG, $sug, false);
            // 💰 accountant, once a day after 22:00 Riyadh
            $h = (int) wp_date('G'); $d = wp_date('Y-m-d');
            if ($h >= 22 && get_option('mutqan_opsagent_acct') !== $d) {
                update_option('mutqan_opsagent_acct', $d, false);
                $done = Mutqan_Store::select('orders', ['status' => ['in' => ['completed', 'closed']]], ['order' => '-createdAt', 'limit' => 500], self::sys());
                $per = []; $tot = 0; $n = 0;
                foreach ($done as $o) {
                    $at = (string) ($o['completedAt'] ?? $o['updatedAt'] ?? '');
                    if (!$at || wp_date('Y-m-d', strtotime($at)) !== $d) { continue; }
                    $m = (float) ($o['finalPrice'] ?? $o['total'] ?? $o['price'] ?? 0); $tn = (string) ($o['technicianName'] ?? 'بدون فني');
                    $per[$tn] = ($per[$tn] ?? 0) + $m; $tot += $m; $n++;
                }
                $lines = []; foreach ($per as $k => $v) { $lines[] = "$k: " . round($v) . ' ر.س'; }
                self::log('المحاسب', "قفلة النهارده: $n طلب اكتمل بـ " . round($tot) . ' ر.س' . ($lines ? ' — ' . implode('، ', $lines) : ''));
            }
        } catch (Throwable $e) { self::log('النظام', 'خطأ: ' . $e->getMessage()); }
        finally { delete_transient('mq_opsagent_lock'); }
    }

    /** ops op «agent»: the page; «agent_ok»: approve / reject a proposal; «agent_cfg»: owner settings. */
    public static function op($op, $in, $p) {
        if ($op === 'agent') {
            if (!empty($in['run'])) { delete_transient('mq_opsagent_lock'); self::tick(); }
            return ['calls' => class_exists('Mutqan_AiCalls') ? Mutqan_AiCalls::status() : null, 'cfg' => self::cfg(), 'log' => array_values(array_reverse(self::opt_list(self::LOG))), 'sug' => array_values(self::opt_list(self::SUG))];
        }
        if ($op === 'agent_ok') {
            $sug = self::opt_list(self::SUG); $id = is_scalar($in['order'] ?? null) ? (string) $in['order'] : '';
            $s = $sug[$id] ?? null; if (!$s) { throw new Mutqan_Error('not_found', 'الاقتراح مش موجود (يمكن الطلب اتسند).', 404); }
            unset($sug[$id]); update_option(self::SUG, $sug, false);
            if (!empty($in['approve'])) {
                Mutqan_Route::assign($id, $s['tech'], $p);
                self::log('الموزّع', ($p['name'] ?? 'العمليات') . " وافق: {$s['svc']} لـ {$s['techName']}", $id);
                return ['ok' => true, 'assigned' => true];
            }
            self::log('الموزّع', ($p['name'] ?? 'العمليات') . " رفض اقتراح {$s['techName']} لطلب {$s['client']}", $id);
            return ['ok' => true];
        }
        if ($op === 'agent_cfg') {
            if (($p['role'] ?? '') !== 'owner') { throw new Mutqan_Error('forbidden', 'الإعداد ده للمالك بس.', 403); }
            $c = self::cfg();
            foreach (['on', 'autoAssign'] as $k) { if (array_key_exists($k, $in)) { $c[$k] = (bool) $in[$k]; } }
            if (isset($in['maxKm'])) { $c['maxKm'] = max(2, min(60, (int) $in['maxKm'])); }
            update_option(self::CFG, $c, false);
            return $c;
        }
        return null;
    }
}
Mutqan_OpsAgent::boot();
