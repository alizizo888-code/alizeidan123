<?php
/**
 * 🎛 التحكم (علي 2027-01-02: «نظام مسح الذاكرة والطلبات، والحذف الفردي بالسحب، والضغط المستمر على الطلب، وأوامر رقم العميل والإجراء المتخذ، والتسعير والفصال، وزر تلقائي يتحدث من السيستم ومتقن وأكسجين»).
 *  - الطلبات هي طلبات متقن نفسها. المسح بيروح «سلة المحذوفات» بتاعة متقن (90 يوم) وبيرجع بزرار. المكالمات الممسوحة بترجع خلال 30 يوم، وبعدها التسجيل بيتمسح نهائي.
 *  - المحفوظ كدليل ما بيتمسحش من هنا.
 *  - «تلقائي»: الموظف الصوتي بياخد حد الفصال وطرق الدفع والأرقام وأسلوب الكلام من إعدادات متقن لحظة بلحظة، فمفيش نسخة تانية تتنسي. «يدوي»: اللي مكتوب في شاشة التعليم.
 */
if (!defined('ABSPATH')) exit;

class MWC_Hand {
    const DB = '1', KEEP = 30, MEM = 'mwc_cc_forget', BATCH = 'mwc_hand_batch', KBAK = 'mwc_cc_know_bak', TOP = 20;   // أقصى خصم صوتي مهما كان السيستم (علي 2026-12-30: «15% أو 20%»)
    const DONE = ['completed', 'closed', 'done'], DEAD = ['cancelled', 'canceled', 'rejected', 'closed_cancelled'];
    const ST = ['new' => 'جديد', 'forced' => 'عاجل', 'assigned' => 'مُسند', 'accepted' => 'الفني قبل', 'en_route' => 'في الطريق', 'nearby' => 'قريب', 'arrived' => 'وصل', 'in_progress' => 'جاري التنفيذ', 'completed' => 'تم', 'closed' => 'مقفول', 'cancelled' => 'ملغي'];
    static function t() { return MWC_Store::t('acts'); }
    static function install() {
        if (get_option('mwc_hand_db') === self::DB) return; global $wpdb; MWC_CC::install(); $wpdb->query('CREATE TABLE IF NOT EXISTS ' . self::t() . ' (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, tail VARCHAR(20) NOT NULL DEFAULT \'\', ord VARCHAR(20) NOT NULL DEFAULT \'\', at INT UNSIGNED NOT NULL, who VARCHAR(80) NOT NULL DEFAULT \'\', what VARCHAR(300) NOT NULL, KEY tail (tail), KEY ord (ord)) ' . $wpdb->get_charset_collate());
        if (!$wpdb->get_var('SHOW COLUMNS FROM ' . MWC_CC::t() . " LIKE 'gone'")) $wpdb->query('ALTER TABLE ' . MWC_CC::t() . ' ADD gone INT UNSIGNED NOT NULL DEFAULT 0');
        if ($wpdb->get_var("SHOW TABLES LIKE '" . self::t() . "'") && $wpdb->get_var('SHOW COLUMNS FROM ' . MWC_CC::t() . " LIKE 'gone'")) update_option('mwc_hand_db', self::DB);
    }
    /** شرط «مش ممسوحة»، وفاضي لو العمود لسه ما اتعملش */
    static function live($a = ' AND ') { return get_option('mwc_hand_db') === self::DB ? $a . 'gone=0' : ($a === ' AND ' ? '' : $a . '1=1'); }
    static function log($tail, $ord, $what) { global $wpdb; self::install(); $wpdb->insert(self::t(), ['tail' => (string) $tail, 'ord' => (string) $ord, 'at' => time(), 'who' => mb_substr(MWC_Rest::who(), 0, 80), 'what' => mb_substr($what, 0, 300)]); }
    static function me() { return ['id' => 'system', 'role' => 'owner', 'powers' => ['read', 'write', 'manage'], 'kind' => 'user', 'name' => MWC_Rest::who() . ' (السنترال)']; }
    static function at($x) { $t = is_numeric($x) ? (int) $x : (int) strtotime((string) $x); return $t ? MWC_Store::riyadh('d/m H:i', $t) : ''; }

    /* ---------------- الطلبات ---------------- */
    static function docs() {
        if (!class_exists('Mutqan_Store')) throw new Exception('نظام الطلبات مش متاح'); global $wpdb; $o = [];
        foreach ($wpdb->get_results('SELECT doc_id, data FROM ' . Mutqan_Store::table('docs') . " WHERE coll='orders' ORDER BY pk DESC LIMIT 1000", ARRAY_A) ?: [] as $r) { $d = json_decode((string) $r['data'], true); if (is_array($d) && empty($d['deleted'])) $o[] = ['id' => (string) $r['doc_id']] + $d; } return $o;
    }
    static function doc($id) { foreach (self::docs() as $d) if ($d['id'] === (string) $id) return $d; throw new Exception('الطلب مش موجود، أو اتمسح'); }
    static function grp($s) { return in_array($s, self::DEAD, true) ? 'dead' : (in_array($s, self::DONE, true) ? 'done' : 'open'); }
    static function no($d) { return (string) ($d['number'] ?? '') ?: substr((string) $d['id'], -5); }
    static function row($d, $L = []) {
        $t = MWC_Calls::key($d['clientPhone'] ?? ''); $s = (string) ($d['status'] ?? ''); $no = self::no($d); $a = $L['o' . $no] ?? null; if (!$a) { $r = array_values(array_filter((array) ($d['route'] ?? []), 'is_array')); $x = end($r); if ($x) $a = (string) ($x['text'] ?? ($x['label'] ?? '')); }
        return ['id' => $d['id'], 'no' => $no, 'name' => MWC_Calls::s($d['clientName'] ?? '', 60), 'tail' => $t, 'phone' => $t !== '' ? MWC_Calls::local($t) : '', 'svc' => MWC_Calls::s($d['service'] ?? '', 120), 'st' => $s, 'state' => self::ST[$s] ?? ($s ?: 'جديد'), 'g' => self::grp($s), 'price' => MWC_Calls::price($d), 'paid' => (int) (($d['paymentStatus'] ?? '') === 'paid'), 'at' => self::at($d['createdAt'] ?? ''), 'act' => (string) $a];
    }
    /** آخر إجراء على كل طلب */
    static function last($col, $K) { global $wpdb; $K = array_values(array_filter(array_unique($K), 'strlen')); if (!$K) return []; $o = []; foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::t() . " WHERE id IN (SELECT MAX(id) FROM " . self::t() . " WHERE $col IN (" . implode(',', array_fill(0, count($K), '%s')) . ") GROUP BY $col)", $K), ARRAY_A) ?: [] as $r) $o[($col === 'ord' ? 'o' : '') . $r[$col]] = $r['what'] . ' · ' . self::at($r['at']); return $o; }
    static function can($w = false) { self::install(); MWC_CC::need_pow($w ? 'manage' : 'view'); }
    static function rest_orders($b) {
        self::can(); $own = MWC_Users::is_owner(); $f = (string) ($b['f'] ?? 'open'); $q = trim((string) ($b['q'] ?? '')); $qd = ltrim(MWC_Calls::digits($q), '0'); $n = ['open' => 0, 'done' => 0, 'dead' => 0]; $R = [];
        foreach (self::docs() as $d) { $g = self::grp((string) ($d['status'] ?? '')); $n[$g]++; if ($f !== 'bin' && ($q !== '' ? (mb_stripos(($d['clientName'] ?? '') . ' ' . ($d['service'] ?? ''), $q) !== false || ($qd !== '' && (strpos(self::no($d), $qd) === 0 || (strlen($qd) >= 4 && strpos(MWC_Calls::digits($d['clientPhone'] ?? ''), $qd) !== false)))) : $g === $f)) $R[] = $d; }
        $R = array_slice($R, 0, 150); $L = self::last('ord', array_map([__CLASS__, 'no'], $R)); $bin = $own ? self::bin() : [];
        return ['owner' => $own, 'cc' => 1, 'edit' => MWC_CC::can('manage') ? 1 : 0, 'dial' => MWC_CC::can('dial') ? 1 : 0, 'f' => $f, 'n' => $n + ['bin' => count($bin)], 'list' => $f === 'bin' ? $bin : array_map(function ($d) use ($L) { return self::row($d, $L); }, $R), 'days' => 90];
    }
    static function bin() { if (!class_exists('Mutqan_Trash')) return []; $o = []; foreach (Mutqan_Trash::list() as $x) if ($x['coll'] === 'orders') $o[] = ['tid' => (int) $x['id'], 'id' => $x['docId'], 'label' => $x['label'], 'by' => $x['by'], 'at' => self::at($x['at'])]; return array_slice($o, 0, 150); }
    static function rest_order($b) {
        $a = (string) ($b['act'] ?? ''); self::can($a !== ''); 
        if ($a === 'restore') { MWC_CC::boss(); $x = self::restore((int) ($b['tid'] ?? 0)); return ['ok' => true, 'no' => $x]; }
        $d = self::doc($b['id'] ?? ''); $no = self::no($d); $t = MWC_Calls::key($d['clientPhone'] ?? '');
        if ($a === 'del') { MWC_CC::boss(); return ['ok' => true, 'no' => $no, 'tid' => self::drop($d)]; }
        $up = function ($f, $what) use ($d, $no, $t) { Mutqan_Store::update('orders', $d['id'], $f, self::me()); MWC_Calls::$ORD = null; self::log($t, $no, $what); };
        if ($a === 'status') {
            $s = (string) ($b['to'] ?? ''); if (!in_array($s, ['new', 'completed', 'cancelled'], true)) throw new Exception('حالة غير معروفة'); if ($s === (string) ($d['status'] ?? '')) throw new Exception('الطلب أصلًا «' . self::ST[$s] . '»'); if (($d['paymentStatus'] ?? '') === 'paid' && $s === 'cancelled') throw new Exception('الطلب مدفوع، فما يتلغيش من هنا. ارجع في الدفع الأول');
            $up(['status' => $s, 'statusHistory' => array_merge(array_values((array) ($d['statusHistory'] ?? [])), [['status' => $s, 'at' => gmdate('c'), 'by' => 'owner']])] + ($s === 'completed' ? ['completedAt' => gmdate('c')] : []), ['new' => 'رجّع الطلب مفتوح', 'completed' => 'علّم الطلب «تم»', 'cancelled' => 'لغى الطلب'][$s]);
        } elseif ($a === 'price') {
            $p = MWC_Deal::num($b['to'] ?? 0); if ($p < 1 || $p > 200000) throw new Exception('اكتب السعر رقم'); if (($d['paymentStatus'] ?? '') === 'paid') throw new Exception('الطلب مدفوع، فالسعر ما يتغيرش'); $f = ['agreedPrice' => $p]; foreach (['price', 'finalPrice'] as $k) if (!empty($d[$k])) $f[$k] = $p; $old = MWC_Calls::price($d); $up($f, 'السعر بقى ' . $p . ' ريال' . ($old ? ' بدل ' . (0 + $old) : ''));
        } elseif ($a === 'time') { $x = MWC_Calls::s($b['to'] ?? '', 120); if ($x === '') throw new Exception('اكتب الموعد'); $up(['preferredTime' => $x], 'الموعد بقى: ' . $x);
        } elseif ($a === 'note') { $x = MWC_Calls::s($b['to'] ?? '', 300); if ($x === '') throw new Exception('اكتب الملاحظة'); $up(['note' => trim((string) ($d['note'] ?? '') . "\n📝 " . MWC_Store::riyadh('d/m H:i') . ' ' . $x)], 'ملاحظة: ' . $x);
        } elseif ($a === 'paid') { if (($d['paymentStatus'] ?? '') === 'paid') throw new Exception('الطلب متسجل مدفوع أصلًا'); $m = ($b['to'] ?? '') === 'transfer' ? 'bank_transfer' : 'cash'; $up(['paymentStatus' => 'paid', 'paymentMethod' => $m, 'paidAt' => gmdate('c'), 'paidRecordedBy' => 'owner'], 'اتسجل مدفوع ' . ($m === 'cash' ? 'كاش' : 'تحويل'));
        } elseif ($a === 'pay_wa') { self::wa($t, self::pay_text($d)); self::log($t, $no, 'اتبعتله طرق الدفع واتساب');
        } elseif ($a !== '') throw new Exception('أمر غير معروف');
        $d = self::doc($d['id']); $D = []; foreach (['الخدمة' => $d['service'] ?? '', 'العدد' => $d['qty'] ?? '', 'العنوان' => $d['address'] ?? '', 'الموعد' => $d['preferredTime'] ?? '', 'الفني' => $d['technicianName'] ?? '', 'الضمان' => !empty($d['warrantyDays']) ? $d['warrantyDays'] . ' يوم' : '', 'المصدر' => MWC_Calls::order_src($d), 'ملاحظات' => $d['note'] ?? ''] as $k => $v) if (is_scalar($v) && trim((string) $v) !== '') $D[] = [$k, mb_substr(trim((string) $v), 0, 900)];
        $q = MWC_After::q()[$no] ?? null; return ['o' => self::row($d, self::last('ord', [$no])), 'd' => $D, 'map' => !empty($d['lat']) && !empty($d['lng']) ? (float) $d['lat'] . ',' . (float) $d['lng'] : '', 'owner' => MWC_Users::is_owner(), 'edit' => MWC_CC::can('manage') ? 1 : 0, 'after' => $q ? $q['st'] : '', 'on4' => MWC_Sys::cfg()['on4'], 'delay' => MWC_Sys::cfg()['delay'], 'trail' => self::trail($t, $d), 'cust' => $t !== '' ? self::cust($t) : null];
    }
    static function drop($d) {
        if (!class_exists('Mutqan_Trash')) throw new Exception('سلة المحذوفات مش متاحة، فما مسحتش حاجة'); $no = self::no($d); Mutqan_Store::delete('orders', $d['id'], self::me()); MWC_Calls::$ORD = null; $id = 0; foreach (Mutqan_Trash::list() as $x) if ($x['coll'] === 'orders' && $x['docId'] === $d['id']) { $id = (int) $x['id']; break; }
        if ((MWC_After::q()[$no]['st'] ?? '') === 'wait') MWC_After::edit(function (&$q) use ($no) { $q[$no]['st'] = 'stop'; });   // طلب اتمسح: العميل ما توصلوش رسالة تقييم عنه
        self::log(MWC_Calls::key($d['clientPhone'] ?? ''), $no, 'مسح الطلب'); return $id;
    }
    static function restore($tid) { if (!class_exists('Mutqan_Trash')) throw new Exception('سلة المحذوفات مش متاحة'); $x = null; foreach (self::bin() as $r) if ($r['tid'] === $tid) $x = $r; if (!$x) throw new Exception('الطلب مش في سلة المحذوفات'); Mutqan_Trash::restore($tid, self::me()); MWC_Calls::$ORD = null; $d = self::doc($x['id']); self::log(MWC_Calls::key($d['clientPhone'] ?? ''), self::no($d), 'رجّع الطلب من المحذوفات'); return self::no($d); }

    /* ---------------- رقم العميل: أوامره والإجراءات اللي اتاخدت ---------------- */
    static function wa($t, $x) { $w = MWC_Calls::intl($t); if (!preg_match('/^9665\d{8}$/', $w)) throw new Exception('مش رقم جوال سعودي'); if (MWC_Calls::people([$t])[$t]['ban']) throw new Exception('العميل ده «ممنوع التعامل»'); if (trim($x) === '') throw new Exception('مفيش حاجة تتبعت'); $e = MWC_CC::wa_send($w, $x); if (is_string($e) && $e !== '') throw new Exception($e); }
    static function contact($t) { global $wpdb; $w = MWC_Calls::intl($t); return $w === '' ? null : ($wpdb->get_row($wpdb->prepare('SELECT * FROM ' . MWC_Store::t('contacts') . ' WHERE wa_id=%s LIMIT 1', $w), ARRAY_A) ?: null); }
    static function cust($t) {
        $p = MWC_Calls::people([$t])[$t]; $k = self::contact($t); return ['tail' => $t, 'label' => $p['label'], 'phone' => MWC_Calls::local($t), 'intl' => MWC_Calls::intl($t), 'ban' => (int) $p['ban'], 'chat' => class_exists('MWC_Num') ? (int) ((MWC_Num::by_tail($t) ?: [])['chat'] ?? 0) : 0, 'bot' => $k ? (($k['bot'] ?? '') === 'off' ? 0 : 1) : null, 'nocall' => (int) in_array($t, (array) get_option(MWC_Deal::NO, []), true), 'block' => MWC_Block::of($t), 'forgot' => (int) isset(self::mem()['t'][$t]), 'dial' => MWC_CC::can('dial') ? 1 : 0, 'orders' => array_map(function ($o) { return ['id' => $o['id'], 'no' => $o['no'], 's' => $o['service'], 'st' => self::ST[$o['status']] ?? $o['status']]; }, array_slice($p['orders'], 0, 8))];
    }
    /** كل اللي اتعمل مع الرقم ده، الأحدث الأول */
    static function trail($t, $d = null) {
        global $wpdb; $o = []; $no = $d ? self::no($d) : ''; $w = []; if ($t !== '') $w[] = $wpdb->prepare('tail=%s', $t); if ($no !== '') $w[] = $wpdb->prepare('ord=%s', $no);
        if ($w) foreach ($wpdb->get_results('SELECT * FROM ' . self::t() . ' WHERE ' . implode(' OR ', $w) . ' ORDER BY id DESC LIMIT 30', ARRAY_A) ?: [] as $r) $o[] = [(int) $r['at'], $r['who'] . ': ' . $r['what'] . ($r['ord'] !== '' && $r['ord'] !== $no ? ' (طلب ' . $r['ord'] . ')' : '')];
        foreach ($d ? (array) ($d['route'] ?? []) : [] as $x) if (is_array($x) && ($s = (string) ($x['text'] ?? ($x['label'] ?? ''))) !== '' && mb_strpos((string) ($x['by'] ?? ''), '(السنترال)') === false) $o[] = [(int) strtotime((string) ($x['at'] ?? '')), $s . (!empty($x['by']) ? ' · ' . $x['by'] : '')];
        if ($t !== '') { foreach (MWC_Deal::all() as $x) if ($x['tail'] === $t) $o[] = [(int) ($x['from'] ?? $x['mk']), 'مكالمة من الموظف الآلي: ' . MWC_Deal::ST[$x['st']] . ($x['why'] !== '' ? '، ' . $x['why'] : '')]; if (MWC_CC::can('listen')) foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . MWC_CC::t() . ' WHERE tail=%s AND test=0' . self::live() . ' ORDER BY id DESC LIMIT 15', $t), ARRAY_A) ?: [] as $r) $o[] = [(int) $r['ts'], 'كلّم السنترال: ' . preg_replace('/^[^:]+:\d+: /u', '', MWC_CC::brief($r))]; }
        foreach (MWC_After::q() as $x) if ((string) $x['tail'] === $t && $x['st'] === 'sent') $o[] = [(int) ($x['sent'] ?? $x['at']), 'اتبعتله تقييم وضمان طلب ' . $x['no'] . ($x['stars'] ? '، وقيّم ' . $x['stars'] . ' من 5' : '')];
        usort($o, function ($a, $b) { return $b[0] <=> $a[0]; }); return array_map(function ($x) { return ['at' => self::at($x[0]), 't' => mb_substr($x[1], 0, 300)]; }, array_slice($o, 0, 40));
    }
    static function rest_cust($b) {
        $a = (string) ($b['act'] ?? ''); self::can($a !== ''); $t = MWC_Calls::find((string) ($b['phone'] ?? '')); 
        if ($a === 'bot' || $a === 'nobot') { $k = self::contact($t); if (!$k || !class_exists('MWC_Num')) throw new Exception('العميل ده مالوش محادثة واتساب عندنا'); MWC_Num::rest_decide(['cid' => (int) $k['id'], 'do' => $a === 'bot' ? 'resume' : 'stop']); self::log($t, '', $a === 'bot' ? 'رجّع رد البوت على الواتساب' : 'وقّف رد البوت على الواتساب'); }
        elseif ($a === 'call' || $a === 'nocall') { $N = array_values(array_diff(array_map('strval', (array) get_option(MWC_Deal::NO, [])), [$t])); if ($a === 'nocall') { $N[] = $t; foreach (MWC_Deal::all() as $d) if ($d['tail'] === $t && $d['st'] === 'wait') MWC_Deal::stop($d['id']); } update_option(MWC_Deal::NO, array_slice($N, -2000), false); self::log($t, '', $a === 'nocall' ? 'منع اتصال الموظف الآلي بيه' : 'سمح للموظف الآلي يتصل بيه'); }
        elseif ($a === 'forget' || $a === 'recall') { MWC_CC::boss(); $m = self::mem(); if ($a === 'forget') $m['t'][$t] = time(); else unset($m['t'][$t]); $m['t'] = array_slice($m['t'], -3000, null, true); update_option(self::MEM, $m, false); self::log($t, '', $a === 'forget' ? 'الموظف الآلي نسي مكالماته القديمة' : 'رجّع ذاكرة مكالماته'); }
        elseif ($a === 'wa') { $x = trim(sanitize_textarea_field((string) ($b['text'] ?? ''))); if (mb_strlen($x) > 900) throw new Exception('الرسالة طويلة'); self::wa($t, $x); self::log($t, '', 'اتبعتله واتساب: ' . mb_substr($x, 0, 120)); }
        elseif ($a === 'pay') { self::wa($t, self::pay_text()); self::log($t, '', 'اتبعتله طرق الدفع واتساب'); }
        elseif ($a === 'did') { $x = MWC_Calls::s($b['text'] ?? '', 250); if ($x === '') throw new Exception('اكتب الإجراء'); self::log($t, '', $x); }
        elseif ($a !== '') throw new Exception('أمر غير معروف');
        return ['c' => self::cust($t), 'trail' => self::trail($t), 'owner' => MWC_Users::is_owner(), 'edit' => MWC_CC::can('manage') ? 1 : 0];
    }

    /* ---------------- مسح الذاكرة والمكالمات والطلبات ---------------- */
    static function mem() { $m = get_option(self::MEM, []); $m = is_array($m) ? $m : []; return ['all' => (int) ($m['all'] ?? 0), 't' => (array) ($m['t'] ?? [])]; }
    /** الموظف الآلي بيفتكر من بعد الوقت ده بس */
    static function since($tail) { $m = self::mem(); return max($m['all'], (int) ($m['t'][$tail] ?? 0)); }
    static function rest_gone($b) {
        global $wpdb; self::can(true); MWC_CC::boss(); $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . MWC_CC::t() . ' WHERE id=%d', (int) ($b['id'] ?? 0)), ARRAY_A); if (!$r) throw new Exception('المكالمة مش موجودة');
        if (!empty($b['back'])) { $wpdb->update(MWC_CC::t(), ['gone' => 0], ['id' => $r['id']]); return ['ok' => true]; } if ($r['hold']) throw new Exception('المكالمة دي محفوظة كدليل. شيل العلامة الأول'); $wpdb->update(MWC_CC::t(), ['gone' => time()], ['id' => $r['id']]); MWC_Store::log('cc', 'مسح مكالمة ' . $r['id']); return ['ok' => true];
    }
    static function rest_mem($b) {
        global $wpdb; self::can(true); MWC_CC::boss(); $a = (string) ($b['act'] ?? ''); $T = MWC_CC::t(); $did = '';
        if ($a === 'forget') { $m = self::mem(); $m['all'] = time(); update_option(self::MEM, $m, false); $did = 'الموظف الآلي نسي كل المكالمات القديمة'; }
        elseif ($a === 'recall') { update_option(self::MEM, ['all' => 0] + self::mem(), false); $did = 'الذاكرة رجعت'; }
        elseif ($a === 'calls') { $d = (int) ($b['days'] ?? 30); if (!in_array($d, [0, 7, 30, 90], true)) throw new Exception('مدة غير معروفة'); $now = time(); $n = (int) $wpdb->query($wpdb->prepare("UPDATE $T SET gone=%d WHERE gone=0 AND hold=0 AND st NOT IN ('left','work') AND ts<%d", $now, $d ? $now - $d * DAY_IN_SECONDS : $now - 300)); update_option(self::BATCH, ['k' => 'calls', 'at' => $now, 'n' => $n], false); $did = 'اتمسح ' . $n . ' مكالمة'; }
        elseif ($a === 'know') { if (!class_exists('MWC_Teach') || !($K = MWC_Teach::know())) throw new Exception('مفيش معلومات متعلّمها'); update_option(self::KBAK, $K, false); update_option(MWC_Teach::KNOW, [], false); $did = 'اتمسح ' . count($K) . ' معلومة'; }
        elseif ($a === 'know_back') { $K = (array) get_option(self::KBAK, []); if (!$K) throw new Exception('مفيش حاجة ترجع'); update_option(MWC_Teach::KNOW, array_slice(array_merge(array_values($K), MWC_Teach::know()), 0, 80), false); update_option(self::KBAK, [], false); $did = 'المعلومات رجعت'; }
        elseif ($a === 'orders') {   // دفعات صغيرة عشان الاستضافة ما تقطعش في النص؛ الشاشة بتكرر لحد ما يخلص
            $g = (string) ($b['g'] ?? ''); if (!in_array($g, ['dead', 'done', 'all'], true)) throw new Exception('اختار الطلبات'); if (!class_exists('Mutqan_Trash')) throw new Exception('سلة المحذوفات مش متاحة، فما مسحتش حاجة'); $B = (array) get_option(self::BATCH, []); if (empty($b['more']) || ($B['k'] ?? '') !== 'orders') $B = ['k' => 'orders', 'at' => time(), 'n' => 0, 'ids' => []]; $L = array_values(array_filter(self::docs(), function ($d) use ($g) { return $g === 'all' || self::grp((string) ($d['status'] ?? '')) === $g; }));
            foreach (array_slice($L, 0, 25) as $d) { $B['ids'][] = self::drop($d); $B['n']++; } update_option(self::BATCH, $B, false); $did = 'اتمسح ' . $B['n'] . ' طلب'; $left = max(0, count($L) - 25);
        } elseif ($a === 'undo') {
            $B = (array) get_option(self::BATCH, []); if (!$B) throw new Exception('مفيش مسحة ترجع'); if ($B['k'] === 'calls') { $n = (int) $wpdb->query($wpdb->prepare("UPDATE $T SET gone=0 WHERE gone=%d", $B['at'])); update_option(self::BATCH, [], false); $did = 'رجع ' . $n . ' مكالمة'; }
            else { foreach (array_slice($B['ids'], 0, 25) as $i) { try { self::restore((int) $i); } catch (\Throwable $e) { error_log('[mwc-hand] ' . $e->getMessage()); } } $B['ids'] = array_slice($B['ids'], 25); $left = count($B['ids']); update_option(self::BATCH, $left ? $B : [], false); $did = 'الطلبات رجعت'; }
        } elseif ($a !== '') throw new Exception('أمر غير معروف');
        if ($did !== '') MWC_Store::log('cc', $did); $c = ['open' => 0, 'done' => 0, 'dead' => 0]; try { foreach (self::docs() as $d) $c[self::grp((string) ($d['status'] ?? ''))]++; } catch (\Throwable $e) {} $n = function ($d) use ($wpdb, $T) { return (int) $wpdb->get_var("SELECT COUNT(*) FROM $T WHERE gone=0 AND hold=0 AND ts<" . (time() - $d * DAY_IN_SECONDS)); }; $B = (array) get_option(self::BATCH, []);
        return ['did' => $did, 'left' => $left ?? 0, 'since' => self::mem()['all'] ? self::at(self::mem()['all']) : '', 'calls' => [0 => $n(0), 7 => $n(7), 30 => $n(30), 90 => $n(90)], 'hold' => (int) $wpdb->get_var("SELECT COUNT(*) FROM $T WHERE hold=1"), 'know' => class_exists('MWC_Teach') ? count(MWC_Teach::know()) : 0, 'kbak' => count((array) get_option(self::KBAK, [])), 'orders' => $c, 'undo' => $B && $B['n'] ? ($B['k'] === 'calls' ? $B['n'] . ' مكالمة' : $B['n'] . ' طلب') : ''];
    }
    static function tick() { if (get_option('mwc_hand_db') !== self::DB) return; global $wpdb; foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . MWC_CC::t() . ' WHERE gone>0 AND gone<%d AND hold=0 LIMIT 40', time() - self::KEEP * DAY_IN_SECONDS), ARRAY_A) ?: [] as $r) { MWC_CC::wipe($r); $wpdb->query($wpdb->prepare('DELETE FROM ' . MWC_CC::t() . ' WHERE id=%d', $r['id'])); } }

    /* ---------------- التلقائي: التسعير والفصال والدفع والتواصل وأسلوب الكلام من متقن ---------------- */
    static function auto() { $c = get_option(MWC_CC::CFG, []); return (int) ((is_array($c) ? $c : [])['auto'] ?? 1); }
    static function cap() { $p = class_exists('Mutqan_Sales') ? (float) (Mutqan_Sales::settings()['pricing']['maxDiscountPct'] ?? 15) : MWC_CC::cfg()['disc']['max']; if (class_exists('MWC_Teach') && is_numeric($a = MWC_Teach::row()['maxDiscountPct'] ?? (class_exists('Mutqan_Policy') ? 10 : null))) $p = min($p, (float) $a); return min(self::TOP, max(0, $p)); }   // متقن عنده رقمين: سياسة البيع وجدول الأسعار، والأقل هو اللي بيمشي
    /** أقل سعر للموظف الصوتي حسب سياسة متقن، أو null لو يدوي. السقف 20% فوق كل حاجة */
    static function floor($m, $t, $n, $full, $top) {
        if (!self::auto() || !class_exists('Mutqan_Policy') || $top <= 0) return null; $up = function ($v) { return (int) (ceil(round($v, 4) / 5) * 5); };
        try {
            $B = class_exists('Mutqan_Deal') ? Mutqan_Deal::band() : null; if ($B && $B['mode'] === 'fixed') return $top; $cap = $top * (1 - self::cap() / 100); $q = ['mode' => $m, 'type' => $t, 'qty' => $n, 'full' => $full]; $f = $cap;
            if ($m === 'wash') { $e = Mutqan_Policy::ac_floor($q) + 1; $f = $B && $t === 'سبليت' && $full && $n >= $B['fromQty'] ? $e : max($cap, $e); } return min($top, max($up($f), $up($top * (1 - self::TOP / 100))));
        } catch (\Throwable $e) { error_log('[mwc-hand] ' . $e->getMessage()); return null; }
    }
    static function pays() { $o = []; try { foreach (Mutqan_Store::select('payment_methods', [], ['limit' => 100], self::me()) as $m) if (empty($m['deleted']) && (!isset($m['enabled']) || $m['enabled'])) $o[] = ['n' => MWC_Calls::s($m['name'] ?? ($m['bankName'] ?? ''), 60), 'k' => (string) ($m['type'] ?? '')]; } catch (\Throwable $e) {} return array_values(array_filter($o, function ($x) { return $x['n'] !== ''; })); }
    static function pay_text($d = null) { $x = class_exists('Mutqan_PayChoice') ? trim(Mutqan_PayChoice::accounts_text()) : ''; if ($x === '') throw new Exception('مفيش حسابات دفع شغالة في متقن، «طرق الدفع»'); $p = $d ? MWC_Calls::price($d) : 0; return '💳 طرق الدفع' . ($d ? '، طلب ' . self::no($d) : '') . ($p ? "\nالمبلغ: " . (0 + $p) . ' ريال' : '') . "\n\n" . $x . "\n\nبعد التحويل أرسل صورة الإيصال هنا 🌷"; }
    static function style() { $s = class_exists('Mutqan_Sales') ? Mutqan_Sales::settings() : []; $o = []; foreach (array_slice((array) ($s['notes'] ?? []), -12) as $n) { $x = MWC_Calls::s(is_array($n) ? ($n['text'] ?? '') : $n, 220); if ($x !== '') $o[] = $x; } return $o; }
    /** أسئلة وأجوبة العملاء من متقن. اللي فيه سعر ما بيدخلش: السعر من أداة price بس */
    static function faq() { $o = []; try { $a = Mutqan_Store::get_raw('ai_settings', 'default') ?: []; foreach ((array) ($a['faq'] ?? []) as $f) { if (!is_array($f) || !empty($f['internal']) || (($u = (array) ($f['audience'] ?? [])) && !array_intersect($u, ['customer', 'client', 'all']))) continue; $x = MWC_Calls::s($f['a'] ?? '', 200); $q = MWC_Calls::s($f['q'] ?? '', 90); if ($x === '' || $q === '' || preg_match('/ريال|ر\.?\s?س|\d{2,}|https?:/u', $x)) continue; $o[] = [$q, $x]; if (count($o) >= 12) break; } } catch (\Throwable $e) {} return $o; }
    static function prompt() {
        if (!self::auto()) return ''; $x = ''; $P = self::pays(); $L = MWC_Calls::lines();
        if ($P) $x .= "\nطرق الدفع الشغالة الآن (لا تذكر غيرها): " . implode('، ', array_column($P, 'n')) . '. الدفع بعد ما يخلص الشغل.' . (array_filter($P, function ($m) { return in_array($m['k'], ['bank_transfer', 'wallet_app'], true); }) ? ' لو طلب رقم الحساب أو الآيبان لا تقرأه في المكالمة: نادِ send_whatsapp، وقل له يكتب «طرق الدفع» في المحادثة وتوصله الحسابات.' : '');
        if ($L) $x .= "\nأرقامنا للتواصل اتصال وواتساب (قل رقم واحد بس ولو طلبه، رقم رقم بهدوء): " . implode('، ', array_slice(array_values(array_filter(array_map(function ($l) { return preg_match('/0?5\d{8}|9665\d{8}/', preg_replace('/\D/', '', $l), $m) ? MWC_Calls::local($m[0]) : ''; }, $L))), 0, 3)) . '. الموقع: oxygen11.com';
        if ($S = self::style()) $x .= "\nأسلوب الكلام والفصال اللي طلبه المالك (الأرقام من أداة price بس):\n- " . implode("\n- ", $S); if ($F = self::faq()) $x .= "\nإجابات جاهزة:\n" . implode("\n", array_map(function ($f) { return '- ' . $f[0] . ' ← ' . $f[1]; }, $F)); return mb_substr($x, 0, 5000);
    }
    static function rest_price($b) {
        self::can(true); MWC_CC::boss(); $did = '';
        if (isset($b['auto'])) { MWC_CC::save(['auto' => $b['auto'] ? 1 : 0]); $did = $b['auto'] ? 'التلقائي اشتغل' : 'بقى يدوي'; }
        if (is_array($b['band'] ?? null)) { if (!class_exists('Mutqan_Deal')) throw new Exception('نظام الفصال مش متاح'); $p = []; foreach (['minUnit', 'maxUnit'] as $k) if (isset($b['band'][$k])) { $v = MWC_Deal::num($b['band'][$k]); if ($v < 20 || $v > 200) throw new Exception('سعر المكيف الواحد من 20 لـ200 ريال'); $p[$k] = $v; } if (isset($b['band']['mode'])) $p['mode'] = (string) $b['band']['mode']; Mutqan_Deal::set_band($p, self::me()); $did = 'حد الفصال اتحفظ'; }
        if (isset($b['cap']) && MWC_Deal::num($b['cap']) !== (int) round(self::cap())) { if (!class_exists('Mutqan_Sales')) throw new Exception('سياسة البيع مش متاحة'); $v = MWC_Deal::num($b['cap']); if ($v < 0 || $v > self::TOP) throw new Exception('أقصى خصم من 0 لـ' . self::TOP . '%'); Mutqan_Sales::save(['pricing' => ['maxDiscountPct' => $v]]); MWC_Teach::put(['maxDiscountPct' => $v]); delete_transient('mq_hub_cfg'); $did = 'أقصى خصم اتحفظ'; }
        if (!empty($b['note'])) { if (!class_exists('Mutqan_Sales')) throw new Exception('سياسة البيع مش متاحة'); $x = MWC_Calls::s($b['note'], 300); if (preg_match('/سج\S*/u', $x) && preg_match('/(ما|لا|بلاش|من غير|بدون)\s*\S*\s*(تقول|تذكر|تبلغ|يقول)/u', $x)) throw new Exception('جملة إن المكالمة مسجلة لازم تتقال'); Mutqan_Sales::save(['note' => $x]); $did = 'اتضاف'; }
        if (isset($b['note_del']) && class_exists('Mutqan_Sales')) { $N = (array) Mutqan_Sales::settings()['notes']; foreach ($N as $i => $n) if (MWC_Calls::s($n['text'] ?? '', 220) === (string) $b['note_del']) { Mutqan_Sales::save(['removeNote' => $i]); $did = 'اتمسح'; break; } }
        if ($did !== '') MWC_Store::log('cc', 'التسعير والفصال: ' . $did); $c = MWC_CC::cfg(); $ex = [];
        foreach ([['wash', 'غسيل مكيف', 1, true], ['wash', 'غسيل 2', 2, true], ['wash', 'غسيل 4', 4, true], ['wash', 'غسيل 6', 6, true], ['wash', 'غسيل 4 داخلي بس', 4, false], ['install', 'تركيب مكيف', 1, true], ['install', 'تركيب 2', 2, true], ['remove', 'فك مكيف', 1, true]] as [$m, $l, $n, $full]) { $p = class_exists('Mutqan_Policy') ? (int) round(Mutqan_Policy::ac_total(['mode' => $m, 'type' => 'سبليت', 'qty' => $n, 'full' => $full])) : 0; if ($p <= 0) continue; $o = $m === 'wash' && class_exists('MWC_Offers') ? (MWC_Offers::live()[$n . ($full ? 'f' : 'i')] ?? null) : null; if ($o && $o[0] < $p) { $ex[] = ['l' => $l, 'p' => (int) $o[0], 'f' => (int) $o[0], 'o' => 1]; continue; } $f = self::floor($m, 'سبليت', $n, $full, $p); $ex[] = ['l' => $l, 'p' => $p, 'f' => $f ?? min($p, (int) (ceil(round($p * (1 - $c['disc']['max'] / 100), 4) / 5) * 5))]; }
        $B = class_exists('Mutqan_Deal') ? Mutqan_Deal::band() : null; return ['did' => $did, 'auto' => self::auto(), 'ex' => $ex, 'cap' => self::cap(), 'top' => self::TOP, 'step' => $c['disc']['step'], 'disc' => $c['disc']['max'], 'band' => $B ? array_intersect_key($B, array_flip(['mode', 'minUnit', 'maxUnit', 'fromQty', 'busyAt'])) : null, 'day' => $B ? Mutqan_Deal::demand()['label'] : '', 'pays' => array_column(self::pays(), 'n'), 'lines' => array_values(MWC_Calls::lines()), 'style' => self::style(), 'faq' => count(self::faq()), 'at' => MWC_Store::riyadh('H:i')];
    }
    static function routes() {
        $w = function ($f) { return function ($q) use ($f) { try { return self::$f($q->get_json_params() ?: []); } catch (\Throwable $e) { return new WP_Error('mwc', $e->getMessage(), ['status' => $e->getCode() === 403 ? 403 : 400]); } }; };
        foreach (['orders', 'order', 'cust', 'gone', 'mem', 'price'] as $p) register_rest_route(MWC_NS, '/calls/' . $p, ['methods' => 'POST', 'permission_callback' => ['MWC_Rest', 'auth'], 'callback' => $w('rest_' . $p)]);
    }
}
add_action('rest_api_init', ['MWC_Hand', 'routes']); add_action('mwc_tick', ['MWC_Hand', 'tick'], 98);
