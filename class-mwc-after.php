<?php
if (!defined('ABSPATH')) exit;
/**
 * 🧩 السيرفرات الأربعة (علي 2027-01-02):
 *  1 و2 = الرد على المكالمات، بوضعيات بيتنقل بينها: مباشر (الموظف الآلي)، بالأزرار، خارج الدوام، حسب وقت الدوام، مقفول. الاختيار نفسه في MWC_Sys::way().
 *  3 = معاودة الاتصال: MWC_Deal، وهنا قايمة «مين محتاج نتصل بيه وليه» (leads).
 *  4 = بعد الخدمة على الواتساب، هنا: بعد ساعة من انتهاء الشغل (الطلب اكتمل، أو علي داس «تمت») رسالة واحدة فيها التقييم والضمان ومراحل كوبون الولاء والعروض. ورد العميل بـ1–5 بيتسجل.
 *      وكمان رسالة المكالمة الفايتة بسببها: ما لحقناش نرد / الخط مشغول / خارج الدوام.
 *  - الأرقام في الرسالة حقيقية: الضمان من الطلب أو الإعداد، ومراحل الولاء من الطلبات اللي خلصت فعلًا، والهدية زي ما علي كتبها (من غير هدية مكتوبة ما بيتوعدش بحاجة محددة).
 */
class MWC_After {
    const Q = 'mwc_after_q', L = 'mwc_loyal', OPT = 'mwc_after_cfg', BY = 'النظام: بعد الخدمة', DONE = ['completed', 'closed', 'done'];
    const TEXT = [
        'busy' => "السلام عليكم، معك أكسجين للصيانة 🌷\nاتصلت بنا وكان الخط مشغول بمكالمة ثانية. اكتب لنا الخدمة المطلوبة وموقعك، ونتواصل معك.\nأو كلّم مساعدنا الآلي بصوتك الآن:\n{اللينك}",
        'off' => "السلام عليكم، معك أكسجين للصيانة 🌷\nوصلنا اتصالك خارج أوقات العمل. دوامنا {الدوام}. اكتب لنا الخدمة المطلوبة وموقعك، ونتواصل معك أول الدوام.\nأو كلّم مساعدنا الآلي بصوتك الآن:\n{اللينك}",
    ];
    static function cfg() {
        $c = get_option(self::OPT, []); $c = is_array($c) ? $c : []; $n = function ($k, $d, $a, $b) use ($c) { return max($a, min($b, (int) ($c[$k] ?? $d))); };
        return ['rate' => $n('rate', 1, 0, 1), 'war' => $n('war', 1, 0, 1), 'days' => $n('days', 15, 0, 730), 'loy' => $n('loy', 1, 0, 1), 'all' => $n('all', 4, 2, 12), 'per' => $n('per', 2, 1, 12), 'gift' => (string) ($c['gift'] ?? ''), 'more' => $n('more', 1, 0, 1), 'link' => ($c['link'] ?? '') ?: home_url('/'), 'busy' => ($c['busy'] ?? '') ?: self::TEXT['busy'], 'off' => ($c['off'] ?? '') ?: self::TEXT['off']];
    }
    static function save($b) {
        $c = (array) get_option(self::OPT, []); foreach (['rate', 'war', 'loy', 'more'] as $k) if (isset($b[$k])) $c[$k] = (int) !empty($b[$k]); foreach (['days', 'all', 'per'] as $k) if (isset($b[$k])) $c[$k] = (int) MWC_Deal::num($b[$k]); foreach (['busy', 'off'] as $k) if (isset($b[$k])) $c[$k] = trim(mb_substr(sanitize_textarea_field((string) $b[$k]), 0, 600)); if (isset($b['gift'])) $c['gift'] = trim(MWC_Calls::s($b['gift'], 160));
        if (isset($b['link'])) { $u = trim((string) $b['link']); if ($u !== '' && !preg_match('#^https://[^\s<>"]+$#', $u)) throw new Exception('لينك العروض لازم يبدأ بـhttps://'); $c['link'] = $u; } update_option(self::OPT, $c, false); $n = self::cfg(); if ($n['per'] > $n['all']) { $c['per'] = $n['all']; update_option(self::OPT, $c, false); } MWC_Store::log('cc', 'سيرفر 4: ' . implode('، ', array_keys($b)));
    }

    /* ---------------- الطابور ---------------- */
    static function q() { return array_filter((array) get_option(self::Q, []), 'is_array'); }
    static function edit($f) { global $wpdb; $wpdb->get_var("SELECT GET_LOCK('mwc_after', 5)"); try { if (function_exists('wp_cache_delete')) wp_cache_delete(self::Q, 'options'); $q = self::q(); $r = $f($q); update_option(self::Q, array_slice($q, -400, null, true), false); return $r; } finally { $wpdb->get_var("SELECT RELEASE_LOCK('mwc_after')"); } }
    static function raw($no) { $o = MWC_Calls::orders()['n'][(string) $no] ?? null; if (!$o) return null; global $wpdb; $d = json_decode((string) $wpdb->get_var($wpdb->prepare('SELECT data FROM ' . Mutqan_Store::table('docs') . " WHERE coll='orders' AND doc_id=%s", $o['id'])), true); return is_array($d) ? $d : null; }
    static function ended($o) { $at = 0; foreach ((array) ($o['statusHistory'] ?? []) as $h) if (in_array($h['status'] ?? '', self::DONE, true)) $at = $at ?: (int) strtotime((string) ($h['at'] ?? '')); return $at ?: (int) strtotime((string) ($o['completedAt'] ?? '')); }
    /** الشغلانة تمت: من الطلب نفسه، أو بموافقة علي من الشاشة. ما بيغيّرش حالة الطلب */
    static function done($no, $at, $by, $wait = null) {
        $no = (string) $no; $d = self::raw($no); if (!$d) throw new Exception('الطلب ده مش موجود'); $t = MWC_Calls::intl($d['clientPhone'] ?? ''); if (!preg_match('/^9665\d{8}$/', $t)) throw new Exception('الطلب ده من غير رقم جوال'); $k = MWC_Calls::key($t); $p = MWC_Calls::people([$k])[$k]; if ($p['ban']) throw new Exception('العميل ده «ممنوع التعامل»');
        $w = $wait === null ? MWC_Sys::cfg()['delay'] * 60 : $wait; return self::edit(function (&$q) use ($no, $d, $k, $at, $by, $w) { if (isset($q[$no]) && $q[$no]['st'] === 'sent') throw new Exception('الرسالة اتبعتت للطلب ده قبل كده'); $q[$no] = ['no' => $no, 'tail' => $k, 'name' => MWC_Calls::s($d['clientName'] ?? '', 60), 'svc' => MWC_Calls::s($d['service'] ?? '', 120), 'end' => $at, 'at' => $at + $w, 'by' => $by, 'st' => 'wait', 'stars' => 0]; return $q[$no]; });
    }
    static function since() { $s = (int) get_option('mwc_after_since', 0); if (!$s) { $s = time(); update_option('mwc_after_since', $s, false); } return $s; }
    static function tick() {
        $s = self::since(); if (!MWC_Sys::cfg()['on4'] || !class_exists('Mutqan_Store')) return; global $wpdb; $q = self::q();
        foreach ($wpdb->get_results('SELECT doc_id, data FROM ' . Mutqan_Store::table('docs') . " WHERE coll='orders' ORDER BY pk DESC LIMIT 300", ARRAY_A) ?: [] as $r) { $o = json_decode((string) $r['data'], true); if (!is_array($o) || !empty($o['deleted']) || !in_array($o['status'] ?? '', self::DONE, true)) continue; $no = (string) ($o['number'] ?? ''); $at = self::ended($o); if ($no === '' || isset($q[$no]) || !$at || $at < $s || $at < time() - 3 * DAY_IN_SECONDS) continue; $k = MWC_Calls::key($o['clientPhone'] ?? ''); if ($k === '') continue; $p = MWC_Calls::people([$k])[$k]; if ($p['ban'] || in_array($p['kind'], ['private', 'other'], true)) continue; try { self::done($no, $at, 'order'); } catch (\Throwable $e) { error_log('[mwc-after] ' . $no . ': ' . $e->getMessage()); } }
        if (!MWC_Sys::hour()) return; $n = 0; foreach (self::q() as $x) if ($x['st'] === 'wait' && $x['at'] <= time() && $n++ < 3) try { self::send($x['no']); } catch (\Throwable $e) { error_log('[mwc-after] ' . $x['no'] . ': ' . $e->getMessage()); }
    }

    /* ---------------- الرسالة ---------------- */
    static function mr($n) { return $n === 1 ? 'مرحلة واحدة' : ($n === 2 ? 'مرحلتين' : $n . ($n > 10 ? ' مرحلة' : ' مراحل')); }
    /** المراحل بعد الطلب ده: [وصل كام، كود لو كمّلها] */
    static function stage($L, $no, $c) { $n = (int) ($L['n'] ?? 0); if (!in_array((string) $no, (array) ($L['on'] ?? []), true)) $n += $c['per']; return min($c['all'], $n); }
    static function text($x, $d, $c, $n, $code = '', $ask = true) {
        $nm = trim($x['name']); $o = [($nm !== '' && !preg_match('/^[\d+\s]+$/', $nm) ? 'شكرًا لك ' . $nm : 'شكرًا لك') . ' 🌷', 'تم إنجاز طلبك رقم ' . $x['no'] . ($x['svc'] !== '' ? ': ' . $x['svc'] : '') . '.'];
        if ($ask && $c['rate']) $o[] = "\n⭐ كيف كانت الخدمة؟ رد علينا برقم من 1 إلى 5 (5 ممتازة)."; $w = isset($d['warrantyDays']) && is_numeric($d['warrantyDays']) ? (int) $d['warrantyDays'] : $c['days']; if ($c['war'] && $w > 0) $o[] = "\n🛡️ ضمانك " . $w . ($w > 10 ? ' يوم' : ' أيام') . '، إلى ' . MWC_Store::riyadh('Y/m/d', $x['end'] + $w * DAY_IN_SECONDS) . '. لو ظهرت أي ملاحظة على الشغل، راسلنا هنا.';
        if ($c['loy']) { $r = $c['all'] - $n; $o[] = $r > 0 ? "\n🎁 كوبون الولاء: تخطيت " . self::mr($n) . ' من ' . $c['all'] . '، وباقي لك ' . self::mr($r) . ($c['gift'] !== '' ? ' وتحصل على: ' . $c['gift'] : '') . '.' : "\n🎉 مبروك، اكتملت مراحل كوبون الولاء! " . ($code !== '' ? 'هديتك: ' . $c['gift'] . "\nكود الكوبون: " . $code . ' (أرسله لنا مع طلبك الجاي).' : 'فريقنا يتواصل معك بتفاصيل هديتك.'); }
        if ($c['more']) $o[] = "\n✨ للعروض والخدمات: " . $c['link']; return implode("\n", $o) . "\n\nأكسجين للصيانة";
    }
    /** الطلب اتقيّم، أو البوت القديم سأله بعد ما الشغل خلص: ما نسألوش تاني */
    static function asked($x, $d) { if (!empty($d['rating'])) return true; global $wpdb; return (bool) $wpdb->get_var($wpdb->prepare('SELECT m.id FROM ' . MWC_Store::t('messages') . ' m JOIN ' . MWC_Store::t('chats') . ' c ON c.id=m.chat_id JOIN ' . MWC_Store::t('contacts') . " k ON k.id=c.contact_id WHERE k.wa_id=%s AND m.direction='out' AND m.ts>=%d AND m.body LIKE %s LIMIT 1", MWC_Calls::intl($x['tail']), $x['end'] - 600, '%قيّم الخدمة%')); }
    static function send($no) {
        $x = self::edit(function (&$q) use ($no) { if (($q[$no]['st'] ?? '') !== 'wait') return null; $q[$no]['st'] = 'go'; return $q[$no]; }); if (!$x) throw new Exception('الرسالة دي مش مستنية'); $set = function ($f) use ($no) { self::edit(function (&$q) use ($no, $f) { $q[$no] = $f + $q[$no]; }); };
        try {
            $c = self::cfg(); $d = self::raw($no); if (!$d) throw new Exception('الطلب مش موجود'); $A = (array) get_option(self::L, []); $L = (array) ($A[$x['tail']] ?? []); $n = self::stage($L, $no, $c); $code = ''; $full = $c['loy'] && $n >= $c['all']; if ($full && $c['gift'] !== '') $code = 'OX-' . random_int(10000, 99999);
            $call = MWC_Sys::cfg()['on3']; $ask = !$call && $c['rate'] && !self::asked($x, $d); $GLOBALS['mwc_user_obj'] = MWC_Users::owner(); $e = MWC_CC::wa_send(MWC_Calls::intl($x['tail']), self::text($x, $d, $c, $n, $code, $ask)); if ($e !== '') throw new Exception($e);
        } catch (\Throwable $e) { $set(['st' => 'fail', 'why' => mb_substr($e->getMessage(), 0, 120)]); MWC_Ring::note('رسالة بعد الخدمة ما وصلتش: طلب ' . $no, $e->getMessage()); throw $e; }
        $set(['st' => 'sent', 'sent' => time(), 'ask' => $ask ? 1 : 0, 'why' => '']);
        if ($c['loy']) { $L['on'] = array_slice(array_values(array_unique(array_merge((array) ($L['on'] ?? []), [(string) $no]))), -50); $L['n'] = $full ? 0 : $n; $L['name'] = $x['name']; if ($code !== '') $L['codes'][] = ['c' => $code, 'g' => $c['gift'], 'at' => time(), 'used' => 0]; $A = (array) get_option(self::L, []); $A[$x['tail']] = $L; update_option(self::L, $A, false); if ($full) MWC_CC::room("🎉 عميل كمّل مراحل كوبون الولاء\n👤 " . ($x['name'] ?: MWC_Calls::local($x['tail'])) . "\n📱 " . MWC_Calls::local($x['tail']) . ($code !== '' ? "\n🎁 " . $c['gift'] . "\n🔖 " . $code : "\n⚠️ مفيش هدية مكتوبة في سيرفر 4. كلّمه بهديته.")); }
    }

    /* ---------------- رد العميل بالتقييم ---------------- */
    static function stars($t) { $t = trim(MWC_Deal::ar((string) $t)); if (preg_match('/^(⭐️?\s*){1,5}$/u', $t)) return mb_substr_count($t, '⭐'); $t = trim(preg_replace('/[️⃣.!،]+/u', '', $t)); return preg_match('~^([1-5])(\s*(/|من)\s*5)?(\s*(نجوم|نجمة|نجمه))?$~u', $t, $m) ? (int) $m[1] : 0; }
    static function incoming($m, $chat, $acc) {
        $k = MWC_Calls::key((string) ($chat['wa_id'] ?? '')); $x = null; foreach (self::q() as $y) if ($y['tail'] === $k && $y['st'] === 'sent' && !empty($y['ask']) && $y['sent'] > time() - 3 * DAY_IN_SECONDS) $x = $y; if (!$x || ($m['type'] ?? '') !== 'text') return; $b = (string) ($m['body'] ?? ''); $n = $x['stars'] ? 0 : self::stars($b); $note = !$n && $x['stars'] && !empty($x['tell']) && $x['tell'] > time() - 1800; if (!$n && !$note) return;
        remove_all_actions('mwc_bot_incoming'); remove_action('mwc_incoming', ['MWC_Cont', 'incoming'], 0); if (class_exists('MWC_Promo')) remove_action('mwc_incoming', ['MWC_Promo', 'reply'], 3); $bad = $n && $n <= 3;
        self::edit(function (&$q) use ($x, $n, $bad) { if ($n) $q[$x['no']]['stars'] = $n; $q[$x['no']]['tell'] = $bad ? time() : 0; }); $GLOBALS['mwc_user_obj'] = MWC_Users::owner();
        try { $say = function ($t) use ($chat) { $r = MWC_Rest::do_send((int) $chat['id'], ['type' => 'text', 'body' => $t], self::BY); if (is_wp_error($r)) error_log('[mwc-after] ' . $r->get_error_message()); };
            if ($note) { MWC_CC::room("💬 ملاحظة العميل على طلب " . $x['no'] . "\n👤 " . ($x['name'] ?: MWC_Calls::local($k)) . "\n📱 " . MWC_Calls::local($k) . "\n\n" . MWC_Calls::s($b, 600)); $say('وصلت ملاحظتك، والإدارة تتواصل معك.'); return; }
            $say($bad ? 'شكرًا لصراحتك، ونعتذر منك 🙏 اكتب لنا وش اللي صار، ويوصل للإدارة مباشرة.' : 'شكرًا لك، ونسعد بخدمتك دايم 🌷'); MWC_Sys::rated(['no' => $x['no'], 'stars' => $n, 'by' => 'whatsapp']); } catch (\Throwable $e) { error_log('[mwc-after] تقييم: ' . $e->getMessage()); }
    }

    /* ---------------- المكالمة الفايتة: السبب الحقيقي ---------------- */
    static function why($tail, $ts, $rej) { if ($rej) return 'busy'; global $wpdb; if ($wpdb->get_var($wpdb->prepare('SELECT 1 FROM ' . MWC_Store::t('calls') . ' WHERE tail<>%s AND dur>0 AND ts<=%d AND ts+dur>=%d AND ts>%d LIMIT 1', $tail, $ts, $ts, $ts - 7200))) return 'busy'; return MWC_CC::open(['mode' => 'auto'] + MWC_CC::cfg(), $ts) ? 'miss' : 'off'; }
    static function hours($ts = 0) { $h = MWC_CC::cfg()['hours'][(int) MWC_Store::riyadh('w', $ts ?: time())] ?? null; return is_array($h) ? 'من ' . $h[0] . ' إلى ' . $h[1] : 'غير متاح اليوم'; }
    /** من غير لينك شغال، سطر اللينك والسطر اللي بيقدّمه بيتشالوا */
    static function miss_text($why, $link) { $c = self::cfg(); $t = $why === 'miss' ? MWC_CC::cfg()['miss_text'] : $c[$why]; $t = str_replace('{الدوام}', self::hours(), $t); return $link !== '' ? str_replace('{اللينك}', $link, $t) : trim(preg_replace('/\n?[^\n]*:\s*\n\{اللينك\}|\n?[^\n]*\{اللينك\}[^\n]*/u', '', $t)); }

    /* ---------------- 📲 سيرفر 3: مين محتاج نتصل بيه ---------------- */
    static function leads() {
        global $wpdb; $now = time(); $o = []; $put = function ($t, $why, $about, $role, $at, $pri) use (&$o) { if (!preg_match('/^5\d{8}$/', (string) $t) || (isset($o[$t]) && $o[$t]['pri'] <= $pri)) return; $o[$t] = ['tail' => (string) $t, 'why' => $why, 'about' => $about, 'role' => $role, 'at' => (int) $at, 'pri' => $pri]; };
        foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . MWC_CC::t() . " WHERE test=0 AND tail<>'' AND ord='' AND dir='in' AND ts>%d" . MWC_Hand::live() . ' ORDER BY id DESC LIMIT 200', $now - 14 * DAY_IN_SECONDS), ARRAY_A) ?: [] as $r) { $p = json_decode((string) $r['rep'], true) ?: []; $a = json_decode((string) $r['ask'], true) ?: []; $s = trim((string) (($a['service'] ?? '') ?: ($p['sum'] ?? ''))); if (($p['state'] ?? '') === 'مش عميل') continue;
            if (($p['state'] ?? '') === 'شايف السعر غالي') $put($r['tail'], 'عايز سعر أقل' . ($s !== '' ? ': ' . $s : ''), 'العميل سأل عن ' . ($s ?: 'الخدمة') . ' وشاف السعر غالي. نعرض عليه سعر أفضل ونكمل الطلب.', 'cs', $r['ts'], 1); else $put($r['tail'], 'كلّمنا وما كمّلش' . ($s !== '' ? ': ' . $s : ''), 'العميل كلّمنا وما اكتمل الطلب' . ($s !== '' ? ' (' . $s . ')' : '') . '. نكمل معه الطلب.', 'resume', $r['ts'], 2); }
        foreach (MWC_Calls::orders()['n'] as $x) { if ($x['at'] < $now - 30 * DAY_IN_SECONDS || in_array($x['status'], self::DONE, true)) continue; if (preg_match('/cancel|reject/', $x['status'])) $put($x['tail'], 'طلبه ' . $x['no'] . ' اتلغى: ' . $x['service'], 'العميل كان طالب ' . $x['service'] . ' والطلب اتلغى. نعرف السبب ونعرض نكمله.', 'cs', $x['at'], 3); elseif ($x['at'] < $now - DAY_IN_SECONDS) $put($x['tail'], 'طلبه ' . $x['no'] . ' لسه مفتوح: ' . $x['service'], 'العميل له طلب رقم ' . $x['no'] . ' (' . $x['service'] . '). نأكد معه الموعد ونكمل الطلب.', 'resume', $x['at'], 3); }
        foreach ($wpdb->get_results($wpdb->prepare('SELECT c.tail, MAX(c.ts) ts FROM ' . MWC_Store::t('calls') . ' c WHERE c.dir=%s AND c.ts>%d AND c.tail<>%s AND NOT EXISTS (SELECT 1 FROM ' . MWC_Store::t('calls') . ' d WHERE d.tail=c.tail AND d.dur>0 AND d.ts>=c.ts) GROUP BY c.tail ORDER BY ts DESC LIMIT 80', 'miss', $now - 7 * DAY_IN_SECONDS, ''), ARRAY_A) ?: [] as $r) $put($r['tail'], 'رن علينا وما رديناش', 'العميل اتصل بنا وما رديناش عليه. نعتذر له ونسأله عن الخدمة المطلوبة ونسجل الطلب.', 'cs', $r['ts'], 4);
        if (!$o) return []; $P = MWC_Calls::people(array_map('strval', array_keys($o))); $no = (array) get_option(MWC_Deal::NO, []); $busy = []; foreach (MWC_Deal::all() as $d) if (in_array($d['st'], ['wait', 'call'], true) || $d['mk'] > $now - DAY_IN_SECONDS) $busy[] = $d['tail']; $R = [];
        foreach ($o as $t => $x) { $p = $P[$t] ?? null; if (!$p || $p['ban'] || MWC_Block::hit($t, $p['id']) !== '' || in_array($p['kind'], ['staff', 'private', 'other'], true) || in_array((string) $t, $no, true) || in_array((string) $t, $busy, true)) continue; $R[] = ['phone' => MWC_Calls::local((string) $t), 'label' => $p['label'], 'name' => $p['name'], 'at' => $x['at'], 'when' => MWC_Store::riyadh('d/m H:i', $x['at'])] + $x; } usort($R, function ($a, $b) { return $b['at'] <=> $a['at']; }); return array_slice($R, 0, 40);
    }

    /* ---------------- الشاشة والتطبيق ---------------- */
    static function rest($b) {
        MWC_CC::need_pow('manage'); if (is_array($b['sys'] ?? null)) MWC_Sys::save($b['sys']); if (is_array($b['after'] ?? null)) self::save($b['after']); if (isset($b['miss'])) MWC_CC::rest_save(['miss' => $b['miss']]); if (isset($b['miss_text'])) MWC_CC::rest_save(['miss_text' => $b['miss_text']]);
        if (!empty($b['done'])) self::done($b['done'], time(), 'owner'); if (!empty($b['now'])) { $no = (string) $b['now']; if (!isset(self::q()[$no]) || self::q()[$no]['st'] !== 'wait') self::done($no, time(), 'owner', 0); self::send($no); } if (!empty($b['stop'])) self::edit(function (&$q) use ($b) { $n = (string) $b['stop']; if (($q[$n]['st'] ?? '') !== 'wait') throw new Exception('الرسالة دي مش مستنية'); $q[$n]['st'] = 'stop'; });
        if (!empty($b['used'])) { $A = (array) get_option(self::L, []); $ok = false; foreach ($A as &$l) foreach ((array) ($l['codes'] ?? []) as $i => $z) if ($z['c'] === (string) $b['used'] && !$z['used']) { $l['codes'][$i]['used'] = time(); $ok = true; } unset($l); if (!$ok) throw new Exception('الكوبون مش موجود أو اتستعمل قبل كده'); update_option(self::L, $A, false); }
        return self::state(!empty($b['full']));
    }
    static function state($full = true) {
        $s = MWC_Sys::cfg(); $w = MWC_Sys::way(); $r = ['m' => $s['m'], 'win' => $s['win'], 'wout' => $s['wout'], 'web' => $s['web'], 'way' => $w, 'now' => MWC_Sys::WAYS[$w], 'work' => MWC_CC::open(['mode' => 'auto'] + MWC_CC::cfg()) ? 1 : 0, 'call' => $s['call'], 'redial' => $s['redial'], 'on4' => $s['on4'], 'delay' => $s['delay'], 'rby' => $s['rby'], 'miss' => MWC_CC::cfg()['miss'], 'ways' => MWC_Sys::WAYS, 'phone' => self::phone()]; if (!$full) return $r + ['todo' => count(self::leads()), 'wait' => count(array_filter(self::q(), function ($x) { return $x['st'] === 'wait'; }))];
        $c = self::cfg(); $q = self::q(); $open = []; foreach (MWC_Calls::orders()['n'] as $x) if (!isset($q[$x['no']]) && $x['tail'] !== '' && $x['at'] > time() - 45 * DAY_IN_SECONDS && !preg_match('/cancel|reject/', $x['status']) && count($open) < 30) $open[] = ['no' => $x['no'], 'name' => $x['name'] ?: MWC_Calls::local($x['tail']), 'svc' => $x['service']];
        $K = []; foreach ((array) get_option(self::L, []) as $t => $l) foreach ((array) ($l['codes'] ?? []) as $z) $K[] = ['c' => $z['c'], 'g' => $z['g'], 'who' => ($l['name'] ?? '') ?: MWC_Calls::local((string) $t), 'used' => $z['used'] ? 1 : 0]; $ex = ['no' => '1040', 'name' => 'أبو محمد', 'svc' => 'غسيل 3 مكيفات سبليت', 'end' => time()];
        return $r + ['after' => $c, 'miss_text' => MWC_CC::cfg()['miss_text'], 'q' => array_map(function ($x) { return ['no' => $x['no'], 'name' => $x['name'] ?: MWC_Calls::local($x['tail']), 'svc' => $x['svc'], 'st' => $x['st'], 'at' => MWC_Store::riyadh('d/m H:i', (int) ($x['sent'] ?? $x['at'])), 'stars' => (int) $x['stars'], 'why' => $x['why'] ?? '']; }, array_reverse(array_values(array_slice($q, -25, null, true)))), 'open' => $open, 'codes' => array_slice(array_reverse($K), 0, 30), 'sample' => self::text($ex, [], $c, min($c['all'], $c['per']), $c['gift'] !== '' && $c['per'] >= $c['all'] ? 'OX-12345' : ''), 'leads' => self::leads()];
    }
    /** ليه التليفون مش بيرد على المكالمات، أو فاضي لو شغال */
    static function phone() { $n = 0; foreach ((array) get_option('mwc_dev_st', []) as $d) { $s = (string) ($d['st'] ?? ''); $n++; if (($d['at'] ?? 0) <= time() - 420) $w = 'تطبيق المكالمات مش متصل دلوقتي. افتحه على التليفون'; elseif (!preg_match('/\bauto=1\b/', $s)) $w = 'الرد مقفول من التطبيق نفسه. افتح التطبيق واختار الوضعية من هناك'; elseif (!preg_match('/\bline=1\b/', $s)) $w = 'خط الصوت واقف. شغّل Shizuku وافتح التطبيق'; elseif (!preg_match('/\bway=[1-9]/', $s)) $w = 'التطبيق محتاج «جرّب مكالمة حقيقية» مرة'; else return ''; } return $n ? $w : 'مفيش تليفون مربوط'; }
}
add_action('mwc_incoming', ['MWC_After', 'incoming'], -5, 3); add_action('mwc_tick', ['MWC_After', 'tick'], 97);
