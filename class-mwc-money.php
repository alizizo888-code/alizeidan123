<?php
if (!defined('ABSPATH')) exit;
/**
 * 💵 التحويلات (علي 2026-12-29): تطبيق التليفون بيقرا إشعار البنك ويفهمه جوه التليفون، وبيبعت هنا المبلغ والاتجاه واسم المحوّل وآخر أرقام الحساب بس.
 *  - نص الرسالة نفسه، ورسايل الهوية والإقامة، ورموز التحقق: ما بتخرجش من التليفون.
 *  - الربط بالعميل: «مؤكد» لو جوال المحوّل مكتوب في التحويل أو علي أكّد. غير كده اقتراح وبس، وما بيتحسبش على العميل.
 *  - قفل الطلب بالدفع شغل class-mwc-pay.php. للمالك بس.
 */
class MWC_Money {
    const DB = '1';
    const TOOLS = ['money_report' => 'التحويلات اللي وصلت على البنك (من إشعارات التليفون): كام، من مين، ولأنهي عميل، واللي لسه مش مربوط. {"from":"YYYY-MM-DD","to":"YYYY-MM-DD"}'];
    static function t() { return MWC_Store::t('money'); }
    static function install() {
        if (get_option('mwc_money_db') === self::DB) return; global $wpdb;
        $wpdb->query('CREATE TABLE IF NOT EXISTS ' . self::t() . " (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, dev INT UNSIGNED NOT NULL, uid CHAR(40) NOT NULL, ts INT UNSIGNED NOT NULL, dir VARCHAR(4) NOT NULL, amt DECIMAL(12,2) NOT NULL, cur VARCHAR(4) NOT NULL DEFAULT 'SAR',
            party VARCHAR(120) NOT NULL DEFAULT '', pkey VARCHAR(120) NOT NULL DEFAULT '', ph VARCHAR(20) NOT NULL DEFAULT '', acct VARCHAR(8) NOT NULL DEFAULT '', bank VARCHAR(60) NOT NULL DEFAULT '', cust VARCHAR(20) NOT NULL DEFAULT '', st VARCHAR(6) NOT NULL DEFAULT '', who VARCHAR(80) NOT NULL DEFAULT '', ord VARCHAR(20) NOT NULL DEFAULT '',
            PRIMARY KEY (id), UNIQUE KEY one (dev, uid), KEY ts (ts), KEY cust (cust), KEY pkey (pkey)) " . $wpdb->get_charset_collate());
        if ($wpdb->get_var("SHOW TABLES LIKE '" . self::t() . "'")) update_option('mwc_money_db', self::DB);
    }
    static function norm($s) { $s = mb_strtolower((string) $s); $s = preg_replace('/[\x{064B}-\x{0652}\x{0640}]/u', '', $s); $s = strtr($s, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي']); return trim((string) preg_replace('/\s+/u', ' ', preg_replace('/[^\p{L}\s]/u', ' ', $s))); }
    static function words($s) { return array_values(array_filter(explode(' ', self::norm($s)), function ($w) { return mb_strlen($w) > 2 && !in_array($w, ['ابو', 'عبد', 'bin', 'bint', 'مؤسسه', 'شركه'], true); })); }

    static function push($b, $dev) {
        global $wpdb; self::install(); $n = 0; $now = time();
        foreach (array_slice((array) ($b['money'] ?? []), 0, 100) as $m) {
            $d = (string) ($m['dir'] ?? ''); $a = round((float) ($m['amt'] ?? 0), 2); $ts = intdiv((int) ($m['t'] ?? 0), 1000); $uid = (string) ($m['id'] ?? ''); if (!in_array($d, ['in', 'out'], true) || $a <= 0 || $a > 99999999 || !preg_match('/^[a-f0-9]{40}$/', $uid) || $ts < $now - 400 * DAY_IN_SECONDS || $ts > $now + 86400) continue;
            $p = MWC_Calls::s($m['party'] ?? '', 120); $k = self::norm($p); $ac = substr(MWC_Calls::digits($m['acct'] ?? ''), -4); $bank = MWC_Calls::s($m['bank'] ?? '', 60); $cur = preg_match('/^[A-Z]{3}$/', (string) ($m['cur'] ?? '')) ? $m['cur'] : 'SAR'; $ph = MWC_Calls::key($m['ph'] ?? ''); if (strlen($ph) < 9) $ph = '';
            // نفس التحويل من رسالة البنك ومن تطبيق البنك، أو على تليفونين
            if ($wpdb->get_var($wpdb->prepare('SELECT id FROM ' . self::t() . " WHERE dir=%s AND amt=%s AND cur=%s AND ts BETWEEN %d AND %d AND (dev<>%d OR bank<>%s) AND (acct='' OR %s='' OR acct=%s) AND (pkey='' OR %s='' OR pkey=%s) LIMIT 1", $d, number_format($a, 2, '.', ''), $cur, $ts - 300, $ts + 300, $dev['id'], $bank, $ac, $ac, $k, $k))) continue;
            $n += (int) $wpdb->query($wpdb->prepare('INSERT IGNORE INTO ' . self::t() . ' (dev, uid, ts, dir, amt, cur, party, pkey, ph, acct, bank) VALUES (%d,%s,%d,%s,%s,%s,%s,%s,%s,%s,%s)', $dev['id'], $uid, $ts, $d, number_format($a, 2, '.', ''), $cur, $p, $k, $ph, $ac, $bank));
        }
        $wpdb->update(MWC_Store::t('call_devs'), ['seen' => $now], ['id' => $dev['id']]);
        if ($n && class_exists('MWC_Pay')) wp_schedule_single_event($now + 5, 'mwc_pay_now'); return ['ok' => true, 'saved' => $n];
    }

    /** اسم ← أرقام عملاء (من الواتساب والطلبات) */
    static function names() {
        global $wpdb; $o = []; $since = time() - 120 * DAY_IN_SECONDS;
        foreach ($wpdb->get_results($wpdb->prepare('SELECT k.wa_id, k.name, k.push_name FROM ' . MWC_Store::t('contacts') . ' k JOIN ' . MWC_Store::t('chats') . ' c ON c.contact_id=k.id WHERE c.last_in_ts>%d GROUP BY k.id LIMIT 6000', $since), ARRAY_A) ?: [] as $r) if (strpos($r['wa_id'], 'lid:') !== 0) foreach ([$r['name'], $r['push_name']] as $n) if (count($w = self::words($n)) > 1) $o[] = [MWC_Calls::key($r['wa_id']), $w];
        foreach (MWC_Calls::orders()['t'] as $t => $L) if ($L[0]['at'] > $since && count($w = self::words($L[0]['name'])) > 1) $o[] = [(string) $t, $w];
        foreach ($wpdb->get_results('SELECT tail, main, name FROM ' . MWC_Store::t('call_nums') . " WHERE name<>''", ARRAY_A) ?: [] as $r) if (count($w = self::words($r['name'])) > 1) $o[] = [$r['main'] ?: $r['tail'], $w]; return $o;
    }
    static function suggest($m, $names) {
        global $wpdb; if ($m['ph'] !== '') return ['id' => $m['ph'], 'why' => 'جواله مكتوب في التحويل', 'sure' => true];
        if ($m['pkey'] !== '') { $c = $wpdb->get_col($wpdb->prepare('SELECT DISTINCT cust FROM ' . self::t() . " WHERE pkey=%s AND st='cust' AND cust<>''", $m['pkey'])); if (count($c) === 1) return ['id' => $c[0], 'why' => 'نفس الاسم اللي ربطته قبل كده', 'sure' => false]; }
        $w = self::words($m['party']); $hit = []; if (count($w) > 1) foreach ($names as [$t, $x]) if (count(array_intersect($w, $x)) > 1) $hit[$t] = 1; $hit = array_map('strval', array_keys($hit)); if (count($hit) === 1) return ['id' => $hit[0], 'why' => 'الاسم شبه اسم العميل', 'sure' => false];
        $am = []; if ($m['cur'] === 'SAR') foreach (MWC_Calls::orders()['n'] as $o) if ($o['tail'] !== '' && $o['price'] > 0 && abs($o['price'] - (float) $m['amt']) < .01 && $o['at'] <= $m['ts'] && $o['at'] > $m['ts'] - 10 * DAY_IN_SECONDS && !in_array($o['status'], ['cancelled', 'canceled', 'rejected'], true) && (!$hit || in_array($o['tail'], $hit, true))) $am[$o['tail']] = $o['no'];
        if (count($am) === 1) return ['id' => (string) array_key_first($am), 'why' => 'نفس مبلغ طلب ' . reset($am), 'sure' => false]; return null;
    }
    static function report($b) {
        global $wpdb; if (!MWC_Users::is_owner()) throw new Exception('التحويلات للمالك بس'); self::install(); [$from, $to] = MWC_Calls::span($b);
        $R = $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::t() . ' WHERE ts BETWEEN %d AND %d ORDER BY ts DESC LIMIT 1000', $from, $to), ARRAY_A) ?: []; $names = $R ? self::names() : []; $S = []; $ids = [];
        foreach ($R as $r) { $s = $r['st'] === '' && $r['dir'] === 'in' ? self::suggest($r, $names) : ($r['st'] === 'cust' ? ['id' => $r['cust'], 'why' => $r['ord'] !== '' ? 'قفل طلب ' . $r['ord'] : ($r['who'] === 'الإيصال' ? 'مطابق للإيصال' : 'مربوط بالإيد'), 'sure' => true] : null); $S[$r['id']] = $s; if ($s) $ids[] = $s['id']; }
        $P = $ids ? MWC_Calls::people($ids) : []; $T = []; $L = [];
        foreach ($R as $r) {
            $s = $S[$r['id']]; $c = $r['cur']; $T[$c] = $T[$c] ?? ['in' => 0, 'out' => 0, 'cust' => 0, 'open' => 0]; $a = (float) $r['amt']; $T[$c][$r['dir']] += $a; if ($r['dir'] === 'in') { if ($s && $s['sure']) $T[$c]['cust'] += $a; elseif ($r['st'] === '') $T[$c]['open'] += $a; }
            $L[] = ['id' => (int) $r['id'], 'at' => MWC_Store::riyadh('d/m H:i', (int) $r['ts']), 'dir' => $r['dir'], 'amt' => $a, 'cur' => $c, 'party' => $r['party'], 'bank' => $r['bank'], 'acct' => $r['acct'], 'st' => $r['st'], 'ord' => $r['ord'], 'cust' => $s ? ['id' => $P[$s['id']]['id'], 'label' => $P[$s['id']]['label'], 'why' => $s['why'], 'sure' => $s['sure']] : null];
        }
        return ['from' => MWC_Store::riyadh('Y-m-d', $from), 'to' => MWC_Store::riyadh('Y-m-d', $to), 'tot' => $T, 'list' => $L, 'receipts' => class_exists('MWC_Pay') ? MWC_Pay::open_list() : [], 'cut' => count($R) >= 1000];
    }
    static function rest_money($b) { return self::report($b); }
    static function rest_money_link($b) {
        global $wpdb; if (!MWC_Users::is_owner()) throw new Exception('التحويلات للمالك بس'); self::install(); $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::t() . ' WHERE id=%d', (int) ($b['id'] ?? 0)), ARRAY_A); if (!$r) throw new Exception('التحويل مش موجود');
        $st = (string) ($b['st'] ?? ''); if (!in_array($st, ['', 'cust', 'not'], true)) throw new Exception('اختيار غير معروف'); if ($r['ord'] !== '') throw new Exception('التحويل ده قافل طلب ' . $r['ord'] . '، ارجع في الدفع الأول'); $c = ''; if ($st === 'cust') { $c = MWC_Calls::find($b['cust'] ?? ''); $n = MWC_Calls::nums([$c])[$c] ?? []; if (($n['main'] ?? '') !== '') $c = $n['main']; }
        $wpdb->update(self::t(), ['st' => $st, 'cust' => $c, 'who' => mb_substr(MWC_Rest::who(), 0, 80)], ['id' => (int) $r['id']]); return ['ok' => true, 'order' => $st === 'cust' && $r['dir'] === 'in' && class_exists('MWC_Pay') ? MWC_Pay::settle($c, $r) : ''];
    }
    /** فلوس العميل في كارته: المؤكد بس */
    static function of($tails) {
        if (!MWC_Users::is_owner() || get_option('mwc_money_db') !== self::DB || !$tails) return []; global $wpdb; $q = implode(',', array_fill(0, count($tails), '%s'));
        return array_map(function ($r) { return ['at' => MWC_Store::riyadh('d/m/Y H:i', (int) $r['ts']), 'amt' => (float) $r['amt'], 'cur' => $r['cur'], 'party' => $r['party']]; }, $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::t() . " WHERE dir='in' AND ((st='cust' AND cust IN ($q)) OR (st='' AND ph IN ($q))) ORDER BY ts DESC LIMIT 20", ...array_merge($tails, $tails)), ARRAY_A) ?: []);
    }
    static function tool($in) {
        $r = self::report($in); return ['from' => $r['from'], 'to' => $r['to'], 'totals' => $r['tot'], 'note' => 'cust = مؤكد إنه من عميل، open = وارد لسه مش مربوط. guess = اقتراح مش مؤكد', 'link' => home_url('/calls/#money'),
            'incoming' => array_map(function ($m) { return array_filter(['at' => $m['at'], 'amount' => $m['amt'] . ' ' . $m['cur'], 'from' => $m['party'], 'customer' => $m['cust'] && $m['cust']['sure'] ? $m['cust']['label'] : '', 'guess' => $m['cust'] && !$m['cust']['sure'] ? $m['cust']['label'] . ' (' . $m['cust']['why'] . ')' : '', 'not_customer' => $m['st'] === 'not']); }, array_slice(array_values(array_filter($r['list'], function ($m) { return $m['dir'] === 'in'; })), 0, 40))];
    }
}
