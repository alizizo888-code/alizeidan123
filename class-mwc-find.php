<?php
if (!defined('ABSPATH')) exit;
/**
 * 🔎 «هات لي الراجل اللي كلمني امبارح عن…» (علي 2026-12-29).
 * البحث القديم (wa_inbox) بيدوّر في الاسم وآخر رسالة بس، فعميل طلب غرفة تبريد وبعدها بعت لينك موقعه ما كانش بيطلع.
 * هنا: كل رسايل المحادثة + كلام الريكوردات (بيتفرّغ مرة ويتحفظ في mwc_tx) + اسم العميل + آخر طلب.
 * - بيتستبعد: أرقامنا، رسايل الحملات والبوت، والردود الآلية للشركات.
 * - الكارت (الرقم، العنوان، الموعد، الاتفاق، لينك المحادثة) بيتبني هنا من الداتا نفسها، والذكاء بيكتب الملخص بس.
 * - الإيقاف: option mwc_tx_on = 0 يوقف تفريغ الريكوردات في الخلفية.
 */
class MWC_Find {
    const DB = '1', DAYS = 14, PER = 5;
    static function tx() { return MWC_Store::t('tx'); }
    static function boot() {
        if (get_option('mwc_tx_db') !== self::DB) {
            global $wpdb; $wpdb->query('CREATE TABLE IF NOT EXISTS ' . self::tx() . ' (msg_id bigint(20) unsigned NOT NULL, chat_id bigint(20) unsigned NOT NULL, txt text, tries tinyint NOT NULL DEFAULT 0, at int(10) unsigned NOT NULL DEFAULT 0, PRIMARY KEY (msg_id), KEY chat (chat_id)) ' . $wpdb->get_charset_collate());
            update_option('mwc_tx_db', self::DB, false);
        }
        if (!wp_next_scheduled('mwc_tx_tick')) wp_schedule_event(time() + 60, 'mwc_tx5', 'mwc_tx_tick');
    }

    /* ---------------- الكلام ---------------- */
    static function norm($s) {
        $s = mb_strtolower((string) $s); $s = preg_replace('/[\x{064B}-\x{0652}\x{0640}\x{200E}\x{200F}]/u', '', $s);
        $s = strtr($s, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ة' => 'ه', 'ى' => 'ي', 'ؤ' => 'و', 'ئ' => 'ي', 'ث' => 'ت', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
        return trim((string) preg_replace('/\s+/u', ' ', $s));
    }
    /** كلمات بمعنى واحد: علي بيقول «تلاجة تبريد» والعميل بيكتب «غرفة تبريد» */
    const SAME = [['تلاجه', 'تلاجات', 'غرفه تبريد', 'غرف تبريد', 'غرفه تجميد', 'تبريد', 'تجميد', 'فريزر', 'براد'], ['مقاس', 'مقاسات', 'المقاس', 'قياس', 'ابعاد', 'الماسات'],
        ['سبليت', 'اسبليت', 'اسبيليت', 'سبلت', 'اسبلت'], ['غسيل', 'غسل', 'اغسل', 'تنظيف'], ['تركيب', 'يركب', 'اركب', 'ركب'], ['ينقط', 'تنقيط', 'يسرب', 'تسريب', 'يهرب'], ['سعر', 'اسعار', 'بكم', 'بكام', 'تكلفه', 'عرض سعر'], ['شباك', 'شبابيك'], ['نقل', 'فك']];
    /** مدخلات الأداة ← مجموعات: كل مجموعة صفة واحدة بكل مرادفاتها */
    static function groups($w) {
        $G = [];
        foreach ((array) $w as $g) {
            if (is_string($g)) $g = preg_split('/[|،,\/]+/u', $g); $o = [];
            foreach ((array) $g as $x) { if (!is_scalar($x)) continue; $x = self::norm($x); if (mb_strlen($x) < 2) continue; $o[$x] = 1; foreach (self::SAME as $S) if (in_array($x, $S, true) || in_array(preg_replace('/^ال/u', '', $x), $S, true)) foreach ($S as $y) $o[$y] = 1; }
            if ($o) $G[] = array_map('strval', array_keys($o));
        }
        return array_slice($G, 0, 8);
    }
    static function ours() { $o = []; foreach (MWC_Store::accounts() as $a) if (($t = MWC_Line::tail($a['phone'])) !== '') $o[$t] = 1; return $o; }
    /** مش كلام بني آدم: حملة، بوت، نظام */
    static function machine($sender) { return $sender === 'المساعد الذكي' || preg_match('/^(حملة|ترويج|النظام|طلب أسعار)/u', (string) $sender); }

    /* ---------------- الريكوردات ← كلام ---------------- */
    static function hear($m) {
        global $wpdb; $t = MWC_Self::hear((string) $m['media_url'], (string) $m['mime'], 0);
        $wpdb->query($wpdb->prepare('INSERT INTO ' . self::tx() . ' (msg_id, chat_id, txt, tries, at) VALUES (%d,%d,%s,1,%d) ON DUPLICATE KEY UPDATE txt=VALUES(txt), tries=tries+1, at=VALUES(at)', $m['id'], $m['chat_id'], $t, time()));
        return $t;
    }
    static function pending($chat = 0, $lim = 4) {
        global $wpdb; $us = array_keys(self::ours()); $w = $chat ? $wpdb->prepare(' AND m.chat_id=%d', $chat) : '';
        foreach ($us as $t) $w .= $wpdb->prepare(' AND k.wa_id NOT LIKE %s', '%' . $t);
        return $wpdb->get_results($wpdb->prepare('SELECT m.id, m.chat_id, m.media_url, m.mime, c.account_id FROM ' . MWC_Store::t('messages') . ' m JOIN ' . MWC_Store::t('chats') . ' c ON c.id=m.chat_id JOIN ' . MWC_Store::t('contacts') . ' k ON k.id=c.contact_id LEFT JOIN ' . self::tx() . " x ON x.msg_id=m.id
            WHERE m.type IN ('voice','audio') AND m.media_url<>'' AND m.ts>%d AND m.sender<>'المساعد الذكي' AND m.sender NOT LIKE 'حملة%%' AND m.sender NOT LIKE 'ترويج%%' AND (x.msg_id IS NULL OR (x.txt='' AND x.tries<3 AND x.at<%d))$w ORDER BY m.id DESC LIMIT %d", time() - self::DAYS * 86400, time() - 3600, $lim), ARRAY_A) ?: [];
    }
    static function tick() {
        if (get_option('mwc_tx_on', '1') === '0' || get_transient('mwc_tx_lock')) return; set_transient('mwc_tx_lock', 1, 240); $t0 = time();
        foreach (self::pending() as $m) { if (time() - $t0 > 60) break; if (MWC_Line::mine($m['account_id'])) self::hear($m); }
        delete_transient('mwc_tx_lock');
    }

    /* ---------------- البحث ---------------- */
    static function at($f, $ts) { return wp_date($f, (int) $ts, new DateTimeZone('Asia/Riyadh')); }   // الموقع نفسه على UTC
    static function day($s, $end = false) { if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $s)) return 0; try { return (new DateTime($s . ($end ? ' 23:59:59' : ' 00:00:00'), new DateTimeZone('Asia/Riyadh')))->getTimestamp(); } catch (Throwable $e) { return 0; } }
    static function search($in) {
        global $wpdb; $G = self::groups($in['words'] ?? []); $ph = preg_replace('/\D/', '', self::norm($in['phone'] ?? '')); if (strlen($ph) > 9) $ph = substr($ph, -9); $ph = ltrim($ph, '0');
        $from = self::day($in['from'] ?? '') ?: time() - 30 * 86400; $to = self::day($in['to'] ?? '', true) ?: time() + 60;
        if (!$G && $ph === '') return ['error' => 'محتاج words (كلام عن العميل أو اسمه) أو phone (جزء من رقمه)'];
        $R = self::scan($G, $ph, $from, $to); $wide = false;
        if (!$R && $from > time() - 29 * 86400) { $R = self::scan($G, $ph, time() - 30 * 86400, time() + 60); $wide = (bool) $R; }   // التاريخ ممكن علي يكون ناسيه
        $t0 = time(); $o = [];
        foreach (array_slice($R, 0, self::PER) as $i => $r) {
            if ($i < 1) foreach (self::pending($r['chat'], 6) as $m) { if (time() - $t0 > 8) break; self::hear($m); }   // الأقرب بس وبسقف 8ث (كان 35)؛ الباقي بيتسمع في الخلفية كل 5 دقايق
            $o[] = self::file($r['chat']) + ['matched' => $r['hit'] . ' من ' . max(1, count($G)), 'why' => $r['why']];
        }
        return ['found' => count($R), 'note' => (!$R ? 'مفيش حد مطابق' : ($wide ? 'مفيش حد في التاريخ المطلوب، ودي نتايج آخر 30 يوم' : 'مترتبين من الأقرب')), 'voices_not_heard_yet' => count(self::pending(0, 200)), 'customers' => $o];
    }
    static function scan($G, $ph, $from, $to) {
        global $wpdb; $us = self::ours(); $C = [];
        $w = $ph !== '' ? $wpdb->prepare(' AND k.wa_id LIKE %s', '%' . $ph . '%') : '';
        $rows = $wpdb->get_results($wpdb->prepare('SELECT m.chat_id, m.direction, m.type, m.sender, m.ts, LEFT(m.body,700) body, x.txt, k.id cid, k.wa_id, k.name, k.push_name, c.account_id FROM ' . MWC_Store::t('messages') . ' m JOIN ' . MWC_Store::t('chats') . ' c ON c.id=m.chat_id JOIN ' . MWC_Store::t('contacts') . ' k ON k.id=c.contact_id LEFT JOIN ' . self::tx() . ' x ON x.msg_id=m.id WHERE m.ts BETWEEN %d AND %d' . $w . ' ORDER BY m.id DESC LIMIT 12000', $from, $to), ARRAY_A) ?: [];
        foreach ($rows as $r) {
            if (isset($us[MWC_Line::tail($r['wa_id'])]) || !MWC_Line::mine($r['account_id'])) continue; $in = $r['direction'] === 'in';
            if (!$in && self::machine($r['sender'])) continue; $txt = in_array($r['type'], ['voice', 'audio'], true) ? (string) $r['txt'] : (string) $r['body'];
            if ($in && $r['type'] === 'text' && class_exists('MWC_Promo') && MWC_Promo::robot($txt)) continue;
            $k = (int) $r['chat_id']; if (!isset($C[$k])) $C[$k] = ['chat' => $k, 'g' => [], 'last' => 0, 'in' => 0, 'loc' => 0, 'why' => '', 'nm' => self::norm($r['name'] . ' ' . $r['push_name'])]; $c = &$C[$k];
            $c['last'] = max($c['last'], (int) $r['ts']); if ($in) $c['in']++; if ($in && ($r['type'] === 'location' || preg_match(MWC_Line::MAPLINK, $txt))) $c['loc'] = 1;
            if ($r['type'] !== 'location') { $n = self::norm($txt); foreach ($G as $i => $g) foreach ($g as $x) if ($n !== '' && mb_strpos($n, $x) !== false) { $p = $in ? 3 : 2; if ($p > ($c['g'][$i] ?? 0)) { $c['g'][$i] = $p; if ($in || $c['why'] === '') $c['why'] = mb_substr(trim($txt), 0, 120); } break; } }
            unset($c);
        }
        $o = [];
        foreach ($C as $c) {
            foreach ($G as $i => $g) foreach ($g as $x) if (mb_strpos($c['nm'], $x) !== false) { $c['g'][$i] = max(2, $c['g'][$i] ?? 0); break; }
            if ($G ? !$c['g'] : !$c['in']) continue; $c['hit'] = count($c['g']); $c['s'] = $c['hit'] * 10 + array_sum($c['g']) + $c['loc'] * 2 + ($c['in'] ? 2 : 0); $o[] = $c;
        }
        usort($o, function ($a, $b) { return $b['s'] <=> $a['s'] ?: $b['last'] <=> $a['last']; }); return $o;
    }

    /* ---------------- ملف العميل ---------------- */
    static function order($tail) {
        if (!class_exists('Mutqan_Store') || $tail === '') return null; global $wpdb;
        $d = $wpdb->get_var($wpdb->prepare('SELECT data FROM ' . Mutqan_Store::table('docs') . " WHERE coll='orders' AND data LIKE %s ORDER BY pk DESC LIMIT 1", '%"clientPhone":"%' . $tail . '"%')); $o = $d ? json_decode($d, true) : null; return is_array($o) ? $o : null;
    }
    /** الموقع: اللي العميل بعته، وبعده العنوان المكتوب على خرائط جوجل */
    static function place($chats, $tail) {
        global $wpdb; $in = implode(',', array_map('intval', $chats)) ?: '0'; $o = ['address' => '', 'map' => '', 'sent' => false];
        foreach ($wpdb->get_results('SELECT type, body FROM ' . MWC_Store::t('messages') . " WHERE chat_id IN ($in) AND direction='in' AND (type='location' OR body LIKE '%maps%') ORDER BY id DESC LIMIT 5", ARRAY_A) ?: [] as $r) {
            if ($r['type'] === 'location') { $l = json_decode((string) $r['body'], true); if (empty($l['lat'])) continue; $o = ['address' => trim((string) ($l['address'] ?? '')) ?: MWC_Line::area($l['lat'], $l['lng']), 'map' => 'https://maps.google.com/?q=' . $l['lat'] . ',' . $l['lng'], 'sent' => true]; break; }
            if ($l = MWC_Line::maplink($r['body'])) { $o = ['address' => trim(($l['lat'] ? MWC_Line::area($l['lat'], $l['lng']) : '') . ($l['place'] !== '' ? ' — ' . $l['place'] : ''), ' —'), 'map' => $l['url'], 'sent' => true]; break; }
        }
        if ($o['address'] === '' || !$o['sent']) { $d = $wpdb->get_row($wpdb->prepare('SELECT extra FROM ' . MWC_Store::t('leads') . ' WHERE phone LIKE %s ORDER BY id DESC LIMIT 1', '%' . $tail), ARRAY_A); $x = $d ? json_decode((string) $d['extra'], true) : null;
            if ($x) { if ($o['address'] === '') $o['address'] = trim((string) ($x['address'] ?? '')); if ($o['map'] === '' && !empty($x['lat'])) $o['map'] = 'https://maps.google.com/?q=' . $x['lat'] . ',' . $x['lng']; } }
        return $o;
    }
    static function file($chat_id) {
        global $wpdb; $mt = MWC_Store::t('messages'); $c = $wpdb->get_row($wpdb->prepare('SELECT c.id, c.account_id, c.contact_id, c.last_ts, k.wa_id, k.name, k.push_name, k.source FROM ' . MWC_Store::t('chats') . ' c JOIN ' . MWC_Store::t('contacts') . ' k ON k.id=c.contact_id WHERE c.id=%d', $chat_id), ARRAY_A); if (!$c) return [];
        $tail = MWC_Line::tail($c['wa_id']); $all = array_filter($wpdb->get_results($wpdb->prepare('SELECT c.id, c.account_id FROM ' . MWC_Store::t('chats') . ' c JOIN ' . MWC_Store::t('contacts') . ' k ON k.id=c.contact_id WHERE k.wa_id LIKE %s', '%' . $tail), ARRAY_A) ?: [], function ($x) { return MWC_Line::mine($x['account_id']); });
        $ids = array_map('intval', array_column($all, 'id')) ?: [(int) $chat_id]; $T = [];
        foreach (array_reverse($wpdb->get_results($wpdb->prepare("SELECT m.direction, m.type, m.sender, m.ts, m.body, x.txt FROM $mt m LEFT JOIN " . self::tx() . ' x ON x.msg_id=m.id WHERE m.chat_id=%d ORDER BY m.id DESC LIMIT 40', $chat_id), ARRAY_A) ?: []) as $m) {
            if ($m['direction'] === 'out' && preg_match('/^حملة/u', (string) $m['sender'])) continue; $v = in_array($m['type'], ['voice', 'audio'], true); if ($v && $m['sender'] === 'المساعد الذكي') continue;
            $b = $v ? '🎤 ' . (trim((string) $m['txt']) !== '' ? $m['txt'] : '(ريكورد لسه ما اتسمعش)') : ($m['type'] === 'text' ? (string) $m['body'] : '[' . (['image' => 'صورة', 'video' => 'فيديو', 'location' => 'لوكيشن', 'document' => 'ملف', 'contact' => 'جهة اتصال', 'sticker' => 'ملصق'][$m['type']] ?? $m['type']) . ']');
            if (trim($b) === '' || preg_match('/^\[[a-zA-Z]+\]$/', trim($b))) continue; $T[] = self::at('d/m H:i', $m['ts']) . ' ' . ($m['direction'] === 'in' ? 'العميل' : (self::machine($m['sender']) ? 'البوت' : 'علي')) . ': ' . mb_substr(preg_replace('/\s+/u', ' ', trim($b)), 0, 320);
        }
        $o = self::order($tail); $p = self::place($ids, $tail); $acc = MWC_Store::account((int) $c['account_id']);
        $r = ['chat' => (int) $chat_id, 'name' => $c['name'] ?: (string) $c['push_name'], 'phone' => MWC_Line::local($c['wa_id']), 'address' => trim((string) preg_replace('/[\x{200E}\x{200F}\x{202A}-\x{202E}]/u', '', $p['address'])), 'map' => $p['map'], 'customer_sent_location' => $p['sent'], 'line' => $acc ? MWC_Line::name($acc) : '', 'source' => MWC_Line::src($c['source']), 'last' => self::at('Y-m-d H:i', $c['last_ts']), 'talk' => array_slice($T, -24)];
        if ($o) $r['order'] = array_filter(['number' => (string) ($o['number'] ?? ''), 'service' => (string) ($o['serviceLabel'] ?? ''), 'status' => (string) ($o['status'] ?? ''), 'time' => (string) (($o['appointmentAt'] ?? '') ?: ($o['preferredTime'] ?? '')), 'price' => (string) (($o['agreedPrice'] ?? '') ?: ($o['acQuote']['total'] ?? '')), 'at' => (string) ($o['createdAt'] ?? '')], 'strlen');
        return $r;
    }

    /** الكارت اللي علي بيشوفه: الأرقام واللينكات من الداتا، و need / time / deal من المحادثة */
    static function card($chat_id, $x = []) {
        $f = self::file($chat_id); if (!$f) return null; $o = $f['order'] ?? []; $s = function ($k) use ($x) { return trim(mb_substr((string) (is_scalar($x[$k] ?? null) ? $x[$k] : ''), 0, 500)); };
        $L = ['👤 *' . ($f['name'] !== '' ? $f['name'] : 'من غير اسم') . '*', '📱 ' . $f['phone']];
        $L[] = '📍 العنوان: ' . ($f['address'] !== '' ? $f['address'] : 'مش مكتوب') . ($f['customer_sent_location'] ? '' : ($f['address'] !== '' ? ' (من خرائط جوجل، العميل ما بعتش لوكيشن)' : ' (العميل ما بعتش لوكيشن)')); if ($f['map'] !== '') $L[] = '🗺️ ' . $f['map'];
        if ($s('need') !== '') $L[] = '🛠️ طالب: ' . $s('need');
        $L[] = '📅 الموعد: ' . ($s('time') !== '' ? $s('time') : 'لسه ما اتحددش'); $L[] = '🤝 الاتفاق: ' . ($s('deal') !== '' ? $s('deal') : 'مفيش اتفاق مكتوب');
        if ($o) $L[] = '📋 طلب في السيستم: #' . ($o['number'] ?? '') . (!empty($o['price']) ? ' بـ' . $o['price'] . ' ر.س' : '');
        if ($f['source'] !== '') $L[] = '🧭 جاي من: ' . $f['source']; $L[] = '🕐 آخر رسالة: ' . $f['last']; $L[] = '💬 المحادثة على: ' . $f['line']; $L[] = '👉 افتح محادثته: ' . MWC_Line::link($chat_id);
        return ['text' => implode("\n", $L), 'phone' => $f['phone']];
    }
}
add_filter('cron_schedules', function ($s) { $s['mwc_tx5'] = ['interval' => 300, 'display' => 'كل 5 دقايق']; return $s; });
add_action('init', ['MWC_Find', 'boot'], 25); add_action('mwc_tx_tick', ['MWC_Find', 'tick']);
