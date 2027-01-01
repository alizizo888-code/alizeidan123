<?php
if (!defined('ABSPATH')) exit;
/**
 * 📱 التليفون وسيط (علي 2026-12-29): تطبيق «مكالمات أكسجين» بيبقى بين علي والسيستم والواتساب.
 *  - hub_feed: كل إشعارات المالك في قايمة واحدة (طلبات وعمليات، واتساب، فلوس، مكالمات) + الأوامر المستنية التليفون.
 *  - hub_ask: نفس مساعد واتس 31 (MWC_Self) بنفس الأدوات وبنفس «أيوه» قبل أي حاجة بتوصل لعميل. الرد بيتجهز في الخلفية وبيتسحب بـ hub_ans.
 *  - phone_call: المساعد (من التطبيق أو واتس 31) يجهّز المكالمة على التليفون، وعلي بيضغط. مفيش مكالمة بتطلع لوحدها.
 *  - المساعد والإشعارات محتاجين دخول المالك فوق ربط الجهاز، فتليفون موظف مربوط ما يشوفهمش.
 */
class MWC_Phone {
    const DB = '1';
    const TOOLS = ['phone_call' => 'يجهّز مكالمة على تليفون علي: بيظهرله اسم العميل وزرار «اتصل». استعملها لما يقول «اتصل بـ / كلّم فلان بالتليفون». لو قال اسم مش رقم، هات الرقم الأول بـ customer_find. {"phone":""}', 'deal_call' => MWC_Deal::TOOL];
    static function t() { return MWC_Store::t('phone_do'); }
    static function install() {
        if (get_option('mwc_phone_db') === self::DB) return; global $wpdb;
        $wpdb->query('CREATE TABLE IF NOT EXISTS ' . self::t() . " (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, kind VARCHAR(12) NOT NULL, tail VARCHAR(20) NOT NULL DEFAULT '', label VARCHAR(160) NOT NULL DEFAULT '', at INT UNSIGNED NOT NULL, done INT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (id), KEY at (at)) " . $wpdb->get_charset_collate()); if ($wpdb->get_var("SHOW TABLES LIKE '" . self::t() . "'")) update_option('mwc_phone_db', self::DB);
    }
    static function owner() { if (!MWC_Users::is_owner()) throw new Exception('ده للمالك بس'); }
    static function tool($in) {
        global $wpdb; self::install(); $t = MWC_Calls::find($in['phone'] ?? ''); $p = MWC_Calls::people([$t])[$t]; if ($p['ban']) throw new Exception('العميل ده «ممنوع التعامل»'); $wpdb->insert(self::t(), ['kind' => 'call', 'tail' => $t, 'label' => mb_substr($p['label'], 0, 160), 'at' => time()]);
        return ['ready' => true, 'who' => $p['label'], 'phone' => $p['phone'], 'note' => 'ظهرت على تليفون علي وهو اللي بيضغط اتصل. ما تقولش إن المكالمة تمت.'];
    }
    /** كل حاجة جديدة، الأقدم الأول. المؤشر رقم لكل مصدر عشان مفيش إشعار يضيع أو يتكرر */
    static function hub_feed($b) {
        global $wpdb; self::owner(); self::install(); MWC_Calls::install(); $c = is_array($b['cur'] ?? null) ? $b['cur'] : null; $o = []; $n = []; $now = time(); $doc = class_exists('Mutqan_Store') ? Mutqan_Store::table('docs') : '';
        $src = [
            'ops' => $doc ? [$doc, 'pk', "coll='_push'"] : null, 'money' => get_option('mwc_money_db') ? [MWC_Store::t('money'), 'id', "dir='in'"] : null, 'call' => [MWC_Store::t('calls'), 'id', "dir='miss' AND tail<>''"], 'do' => [self::t(), 'id', 'done=0'],
        ];
        foreach ($src as $k => $s) { if (!$s) continue; [$tb, $id, $w] = $s; if (!isset($c[$k])) { $n[$k] = (int) $wpdb->get_var("SELECT MAX($id) FROM $tb"); continue; }   // أول مرة: من دلوقتي، من غير القديم
            $R = $wpdb->get_results($wpdb->prepare("SELECT * FROM $tb WHERE $w AND $id>%d ORDER BY $id LIMIT 40", (int) $c[$k]), ARRAY_A) ?: []; $n[$k] = $R ? (int) end($R)[$id] : (int) $c[$k];
            $P = in_array($k, ['call'], true) && $R ? MWC_Calls::people(array_column($R, 'tail')) : [];
            foreach ($R as $r) {
                if ($k === 'ops') { $d = json_decode((string) $r['data'], true); $role = (string) ($d['target']['role'] ?? ''); if (!is_array($d) || !in_array($role, ['owner', 'operations'], true)) continue; $u = (string) ($d['url'] ?? ''); if (($d['event'] ?? '') === 'call_ring' && $now - (int) ($d['rt'] ?? 0) > 75) continue; /* رنة مكالمة خلصت ما تجيش متأخر */ if (($d['event'] ?? '') === 'order_waiting' && !($d = self::waiting($d, $u))) continue; $o[$d['title'] . '|' . ($d['body'] ?? '')] = ['k' => ($d['event'] ?? '') === 'order_pay_match' || ($d['event'] ?? '') === 'order_pay_proof' ? 'money' : 'ops', 'id' => 'o' . $r['pk'], 'ts' => $now, 'title' => (string) $d['title'], 'body' => mb_substr((string) ($d['body'] ?? ''), 0, 400), 'url' => $u === '' ? 'https://desk.oxygen11.com/' : ($u[0] === '#' ? 'https://desk.oxygen11.com/desk.html' . $u : $u)]; }
                elseif ($k === 'money') $o[] = ['k' => 'money', 'id' => 'm' . $r['id'], 'ts' => (int) $r['ts'], 'title' => 'وصل ' . MWC_Pay::cash($r), 'body' => $r['party'] !== '' ? 'من ' . $r['party'] : $r['bank'], 'url' => home_url('/calls/#money')];
                elseif ($k === 'call') { $p = $P[$r['tail']]; if (in_array($p['kind'], ['staff', 'other'], true) || $now - (int) $r['ts'] > 7200) continue; $o[] = ['k' => 'call', 'id' => 'c' . $r['id'], 'ts' => (int) $r['ts'], 'title' => 'مكالمة فايتة: ' . $p['label'], 'body' => implode(' · ', array_filter([$p['basis'], $p['topic']])), 'tel' => $p['phone'], 'url' => home_url('/calls/')]; }
                elseif ($now - (int) $r['at'] < 900) $o[] = ['k' => 'do', 'id' => 'd' . $r['id'], 'ts' => (int) $r['at'], 'title' => 'اتصل: ' . $r['label'], 'body' => 'المكالمة جاهزة، اضغط اتصل', 'tel' => MWC_Calls::local($r['tail']), 'do' => (int) $r['id']];
            }
        }
        $A = array_filter((array) get_option('mwc_stage_alerts', []), 'is_array'); $max = (int) get_option('mwc_stage_seq', 0); if (isset($c['wa'])) foreach ($A as $a) if ((int) $a['id'] > (int) $c['wa']) $o[] = ['k' => 'wa', 'id' => 'w' . $a['id'], 'ts' => (int) $a['ts'], 'title' => (string) $a['title'], 'body' => mb_substr((string) $a['body'], 0, 400), 'url' => class_exists('MWC_Line') && !empty($a['chat']) ? MWC_Line::link($a['chat']) : home_url('/wa-center/')]; $n['wa'] = max($max, (int) ($c['wa'] ?? 0));
        $o = array_values($o); usort($o, function ($x, $y) { return $x['ts'] <=> $y['ts']; }); $r = ['items' => $o, 'cur' => $n]; if (!empty($b['sum'])) $r['sum'] = self::sum(); return $r;
    }
    /** «طلب منتظر»: برقم الطلب الحقيقي واسم العميل، ومن غير الطلبات اللي اتمسحت أو خلصت (علي 2026-12-30: «إشعارات وهمية») */
    static function waiting($d, $u) {
        if (!preg_match('~/order/([\w-]+)~', $u, $m)) return $d; $o = null; foreach (MWC_Calls::orders()['n'] as $x) if ($x['id'] === $m[1]) { $o = $x; break; }
        if (!$o || in_array($o['status'], ['done', 'completed', 'cancelled', 'canceled', 'rejected', 'closed'], true)) return null; $h = $o['at'] ? (int) floor((time() - $o['at']) / 3600) : 0;
        $d['title'] = 'طلب ' . $o['no'] . ' لسه من غير فني'; $d['body'] = implode(' · ', array_filter([$o['name'], $o['service'], $h >= 48 ? 'من ' . intdiv($h, 24) . ' يوم' : ($h ? 'من ' . $h . ' ساعة' : '')])); return $d;
    }
    static function sum() { $r = MWC_Calls::report([]); $m = MWC_Money::report([]); $t = $m['tot']['SAR'] ?? ['in' => 0, 'open' => 0]; return ['calls' => $r['calls']['in'], 'work' => $r['n']['work'], 'back' => $r['n']['back'], 'ask' => $r['n']['ask'], 'wa' => $r['n']['wa'], 'money' => $t['in'], 'open' => $t['open'], 'receipts' => count($m['receipts'])]; }
    static function hub_done($b) { global $wpdb; self::owner(); self::install(); $wpdb->update(self::t(), ['done' => time()], ['id' => (int) ($b['id'] ?? 0)]); return ['ok' => true]; }

    static function hub_ask($b) {
        self::owner(); if (!class_exists('MWC_Self') || !class_exists('MWC_Do')) throw new Exception('المساعد مش شغال على الموقع ده'); $t = trim(mb_substr(sanitize_textarea_field((string) ($b['text'] ?? '')), 0, 2000)); if ($t === '') throw new Exception('اكتب أو قول الأمر'); if (get_transient('mwc_hub_busy')) throw new Exception('لسه شغال على الأمر اللي قبله، ثواني');
        global $wpdb; self::install(); $id = bin2hex(random_bytes(12)); set_transient('mwc_hub_busy', 1, 240); set_transient('mwc_hub_a_' . $id, ['st' => 'run'], 900); $from = (int) $wpdb->get_var('SELECT MAX(id) FROM ' . self::t()); $me = $GLOBALS['mwc_user_obj'] ?? null;
        register_shutdown_function(function () use ($id, $t, $from, $me) {
            if (function_exists('litespeed_finish_request')) litespeed_finish_request(); elseif (function_exists('fastcgi_finish_request')) fastcgi_finish_request(); @set_time_limit(280); @ignore_user_abort(true); if ($me) $GLOBALS['mwc_user_obj'] = $me; self::work($id, $t, $from);
        });
        return ['id' => $id];
    }
    static function work($id, $t, $from) {
        global $wpdb; try { MWC_Self::$chat = 0; $say = (string) MWC_Self::turn($t); foreach (MWC_Self::$cards as $c) $say .= "\n\n" . $c['text']; $e = false; } catch (\Throwable $x) { $say = 'ما كملش: ' . mb_substr($x->getMessage(), 0, 200); $e = true; }
        $A = array_map(function ($r) { return ['do' => (int) $r['id'], 'label' => $r['label'], 'tel' => MWC_Calls::local($r['tail'])]; }, $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::t() . ' WHERE id>%d AND done=0 ORDER BY id LIMIT 5', $from), ARRAY_A) ?: []);
        $p = get_option(MWC_Self::PEND, []); set_transient('mwc_hub_a_' . $id, ['st' => 'done', 'say' => trim($say), 'acts' => $A, 'yes' => !$e && !empty($p['items']) && time() - (int) $p['at'] < 300, 'err' => $e], 900); delete_transient('mwc_hub_busy');
    }
    static function hub_ans($b) { self::owner(); $a = get_transient('mwc_hub_a_' . preg_replace('/[^a-f0-9]/', '', (string) ($b['id'] ?? ''))); if (!$a) throw new Exception('الرد ضاع، ابعت الأمر تاني'); return $a; }
}

/**
 * 🎙️ تسجيلات المكالمات (علي 2026-12-29: «قانونية موثقة»).
 *  - أندرويد بيمنع أي تطبيق خارجي يسجل المكالمة؛ المصدر = المسجّل الأصلي في تطبيق الهاتف (سامسونج مثلًا)، والتطبيق بياخد ملف مكالمة خط الشغل بس.
 *  - النظام السعودي: التسجيل من غير علم الطرف التاني خطر قانوني. فمفيش تسجيل بيتقبل هنا غير لما اللي كلّم العميل يأكد إنه بلّغه، والتأكيد بيتحفظ مع التسجيل. مفيش مفتاح بيتخطى ده.
 *  - التوثيق: بصمة sha256 من التليفون بتتراجع هنا، ووقت الاستلام، وسجل بكل فتح وتفريغ ومسح. التسجيل بيتمسح لوحده بعد مدة، إلا «محفوظ كدليل».
 *  - التفريغ بضغطة بس: الصوت ساعتها بيروح لخدمة ذكاء بره السيستم.
 */
class MWC_Rec {
    const DB = '1', CFG = 'mwc_rec', MAX = 40; const SAY = 'المكالمة دي مسجلة لجودة الخدمة وحفظ حقوق الطرفين. تحب نكمّل؟';
    static function t($n = 'recs') { return MWC_Store::t($n); }
    static function cfg() { $c = get_option(self::CFG, []); $c = is_array($c) ? $c : []; return ['on' => (int) !empty($c['on']), 'say' => ($c['say'] ?? '') ?: self::SAY, 'days' => max(7, min(730, (int) ($c['days'] ?? 90)))]; }
    static function install() {
        if (get_option('mwc_rec_db') === self::DB) return; global $wpdb; $c = $wpdb->get_charset_collate();
        $wpdb->query('CREATE TABLE IF NOT EXISTS ' . self::t() . " (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, dev INT UNSIGNED NOT NULL, uid CHAR(40) NOT NULL, account_id BIGINT UNSIGNED NOT NULL DEFAULT 0, tail VARCHAR(20) NOT NULL, dir VARCHAR(4) NOT NULL, ts INT UNSIGNED NOT NULL, dur INT UNSIGNED NOT NULL DEFAULT 0, k CHAR(32) NOT NULL, mime VARCHAR(40) NOT NULL, size INT UNSIGNED NOT NULL, sha CHAR(64) NOT NULL,
            told_by VARCHAR(80) NOT NULL, told_at INT UNSIGNED NOT NULL, told_txt VARCHAR(300) NOT NULL, got INT UNSIGNED NOT NULL, hold TINYINT(1) NOT NULL DEFAULT 0, note VARCHAR(500) NOT NULL DEFAULT '', txt TEXT NULL, gone INT UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (id), UNIQUE KEY one (dev, uid), KEY tail (tail), KEY got (got)) $c");
        $wpdb->query('CREATE TABLE IF NOT EXISTS ' . self::t('rec_log') . " (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, rec BIGINT UNSIGNED NOT NULL, at INT UNSIGNED NOT NULL, who VARCHAR(80) NOT NULL, act VARCHAR(200) NOT NULL, PRIMARY KEY (id), KEY rec (rec)) $c"); if ($wpdb->get_var("SHOW TABLES LIKE '" . self::t('rec_log') . "'")) update_option('mwc_rec_db', self::DB);
    }
    static function log($id, $act, $who = '') { global $wpdb; $wpdb->insert(self::t('rec_log'), ['rec' => $id, 'at' => time(), 'who' => mb_substr($who ?: MWC_Rest::who(), 0, 80), 'act' => mb_substr($act, 0, 200)]); }
    static function dir() { $d = dirname(MWC_Photos::dir()) . '/calls'; wp_mkdir_p($d); return $d; }
    static function f($k) { return self::dir() . '/' . $k . '.bin'; }
    const MIME = ['audio/mp4', 'audio/m4a', 'audio/x-m4a', 'audio/mpeg', 'audio/amr', 'audio/3gpp', 'audio/ogg', 'audio/wav', 'audio/x-wav', 'audio/aac'];
    static function head($b) { return substr($b, 4, 4) === 'ftyp' || strncmp($b, 'ID3', 3) === 0 || strncmp($b, '#!AMR', 5) === 0 || strncmp($b, 'OggS', 4) === 0 || strncmp($b, 'RIFF', 4) === 0 || (strlen($b) > 1 && ord($b[0]) === 0xFF && (ord($b[1]) & 0xE0) === 0xE0); }

    /** أجزاء 1.5 ميجا. كل جزء بيعدّي على نفس الشروط */
    static function dev_rec($b, $dev) {
        global $wpdb; self::install(); $c = self::cfg(); if (!$c['on']) throw new Exception('تسجيل المكالمات مقفول في السيستم'); $told = (int) ($b['told'] ?? 0); if (empty($b['told_yes']) || $told < 1) throw new Exception('التسجيل محتاج تأكيد إن العميل اتبلّغ'); $uid = (string) ($b['uid'] ?? ''); $sha = (string) ($b['sha'] ?? ''); $mime = strtolower((string) ($b['mime'] ?? '')); if (!preg_match('/^[a-f0-9]{40}$/', $uid) || !preg_match('/^[a-f0-9]{64}$/', $sha) || !in_array($mime, self::MIME, true)) throw new Exception('ملف التسجيل مش مفهوم');
        if ($wpdb->get_var($wpdb->prepare('SELECT id FROM ' . self::t() . ' WHERE dev=%d AND uid=%s', $dev['id'], $uid))) return ['ok' => true, 'dup' => true];
        // لازم يكون لمكالمة اتسجلت فعلًا من التليفون ده على خط شغل
        $ms = (int) ($b['t'] ?? 0); $call = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . MWC_Store::t('calls') . " WHERE dev=%d AND ms=%s AND dir<>'miss' LIMIT 1", $dev['id'], (string) $ms), ARRAY_A); if (!$call) throw new Exception('المكالمة دي مش في سجل المكالمات');
        $i = (int) ($b['i'] ?? 0); $n = (int) ($b['n'] ?? 0); $raw = base64_decode((string) ($b['b'] ?? ''), true); if ($raw === false || $raw === '' || $n < 1 || $i < 0 || $i >= $n || strlen($raw) > 2 * 1024 * 1024) throw new Exception('جزء غير صالح'); $part = self::dir() . '/' . (int) $dev['id'] . '-' . $uid . '.part'; if ($i === 0) { if (!self::head($raw)) throw new Exception('ده مش ملف صوت'); foreach ((array) glob(self::dir() . '/*.part') as $x) if (filemtime($x) < time() - 86400) @unlink($x); @unlink($part); }
        clearstatcache(true, $part); $have = is_file($part) ? filesize($part) : 0; if ($have !== (int) ($b['off'] ?? 0)) throw new Exception('الأجزاء وصلت بترتيب غلط'); if ($have + strlen($raw) > self::MAX * 1048576) { @unlink($part); throw new Exception('التسجيل أكبر من ' . self::MAX . ' ميجا'); } if (file_put_contents($part, $raw, FILE_APPEND) === false) throw new Exception('المساحة على السيرفر مش بتسجل'); if ($i < $n - 1) return ['ok' => true];
        if (hash_file('sha256', $part) !== $sha) { @unlink($part); throw new Exception('بصمة الملف مش مطابقة، هيتبعت تاني'); } $k = bin2hex(random_bytes(16)); rename($part, self::f($k)); $who = 'تليفون ' . $dev['name'];
        $wpdb->insert(self::t(), ['dev' => $dev['id'], 'uid' => $uid, 'account_id' => $call['account_id'], 'tail' => $call['tail'], 'dir' => $call['dir'], 'ts' => $call['ts'], 'dur' => $call['dur'], 'k' => $k, 'mime' => $mime, 'size' => filesize(self::f($k)), 'sha' => $sha, 'told_by' => mb_substr($who, 0, 80), 'told_at' => min(time(), intdiv($told, 1000)), 'told_txt' => mb_substr(MWC_Calls::s($b['told_txt'] ?? '', 300) ?: $c['say'], 0, 300), 'got' => time()]); self::log((int) $wpdb->insert_id, 'وصل من التليفون، والبصمة مطابقة. اتأكد إن العميل اتبلّغ', $who); return ['ok' => true];
    }
    static function gate() { if (!MWC_Users::is_owner()) throw new Exception('التسجيلات للمالك بس'); self::install(); }
    static function row($id) { global $wpdb; $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . self::t() . ' WHERE id=%d AND gone=0', (int) $id), ARRAY_A); if (!$r) throw new Exception('التسجيل مش موجود أو اتمسح'); return $r; }
    static function rest_recs($b) {
        global $wpdb; self::gate(); $t = MWC_Calls::key($b['id'] ?? ''); $w = ''; if ($t !== '') { $T = array_merge([$t], $wpdb->get_col($wpdb->prepare('SELECT tail FROM ' . MWC_Store::t('call_nums') . ' WHERE main=%s', $t)) ?: []); $w = $wpdb->prepare(' AND tail IN (' . implode(',', array_fill(0, count($T), '%s')) . ')', ...array_map('strval', $T)); } $R = $wpdb->get_results('SELECT * FROM ' . self::t() . " WHERE gone=0$w ORDER BY ts DESC LIMIT 100", ARRAY_A) ?: []; $P = $R ? MWC_Calls::people(array_column($R, 'tail')) : []; $c = self::cfg();
        return ['cfg' => $c, 'recs' => array_map(function ($r) use ($P, $c) { return ['id' => (int) $r['id'], 'label' => $P[$r['tail']]['label'], 'at' => MWC_Store::riyadh('d/m/Y H:i', (int) $r['ts']), 'dir' => $r['dir'], 'dur' => (int) $r['dur'], 'hold' => (int) $r['hold'], 'note' => $r['note'], 'txt' => $r['txt'], 'told' => $r['told_by'] . '، ' . MWC_Store::riyadh('d/m/Y H:i', (int) $r['told_at']), 'told_txt' => $r['told_txt'], 'sha' => $r['sha'], 'until' => $r['hold'] ? '' : MWC_Store::riyadh('d/m/Y', (int) $r['got'] + $c['days'] * DAY_IN_SECONDS)]; }, $R)];
    }
    static function rest_rec_cfg($b) {
        self::gate(); $c = self::cfg(); if (!empty($b['on']) && !$c['on'] && empty($b['ok'])) throw new Exception('لازم توافق إن كل عميل هيتبلّغ بالتسجيل قبل ما تشغّله'); $say = trim(MWC_Calls::s($b['say'] ?? $c['say'], 300)); if (mb_strlen($say) < 10 || !preg_match('/سج|record/iu', $say)) throw new Exception('جملة التنبيه لازم تقول إن المكالمة مسجلة');
        update_option(self::CFG, ['on' => (int) !empty($b['on']), 'say' => $say, 'days' => max(7, min(730, (int) ($b['days'] ?? $c['days'])))], false); MWC_Store::log('rec', (!empty($b['on']) ? 'تشغيل' : 'إيقاف') . ' تسجيل المكالمات'); return self::cfg();
    }
    static function rest_rec_get($b) { self::gate(); $r = self::row($b['id'] ?? 0); $f = (string) @file_get_contents(self::f($r['k'])); if ($f === '' || hash('sha256', $f) !== $r['sha']) { self::log((int) $r['id'], 'تحذير: الملف ناقص أو بصمته اتغيّرت'); throw new Exception('الملف ناقص أو اتغيّر عن اللي وصل من التليفون'); } self::log((int) $r['id'], !empty($b['dl']) ? 'اتنزّل' : 'اتسمع'); return ['mime' => $r['mime'], 'name' => 'call-' . MWC_Store::riyadh('Ymd-Hi', (int) $r['ts']) . '.' . (strpos($r['mime'], 'mpeg') ? 'mp3' : (strpos($r['mime'], 'amr') ? 'amr' : (strpos($r['mime'], 'wav') ? 'wav' : (strpos($r['mime'], 'ogg') ? 'ogg' : 'm4a')))), 'data' => base64_encode($f)]; }
    static function rest_rec_log($b) { global $wpdb; self::gate(); return ['log' => array_map(function ($r) { return ['at' => MWC_Store::riyadh('d/m/Y H:i:s', (int) $r['at']), 'who' => $r['who'], 'act' => $r['act']]; }, $wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::t('rec_log') . ' WHERE rec=%d ORDER BY id DESC LIMIT 100', (int) ($b['id'] ?? 0)), ARRAY_A) ?: [])]; }
    static function rest_rec_save($b) {
        global $wpdb; self::gate(); $r = self::row($b['id'] ?? 0); $id = (int) $r['id'];
        if (!empty($b['del'])) { $why = MWC_Calls::s($b['why'] ?? '', 150); if ($why === '') throw new Exception('اكتب سبب المسح، بيتحفظ في السجل'); if ($r['hold']) throw new Exception('التسجيل محفوظ كدليل. شيل العلامة الأول'); self::erase($r, 'اتمسح: ' . $why); return ['ok' => true]; }
        if (isset($b['hold'])) { $wpdb->update(self::t(), ['hold' => (int) !empty($b['hold'])], ['id' => $id]); self::log($id, !empty($b['hold']) ? 'اتحفظ كدليل' : 'اتشالت علامة الدليل'); } if (isset($b['note'])) { $wpdb->update(self::t(), ['note' => MWC_Calls::s($b['note'], 500)], ['id' => $id]); self::log($id, 'ملاحظة: ' . MWC_Calls::s($b['note'], 120)); }
        if (!empty($b['text'])) { if (!class_exists('Mutqan_AI') || !method_exists('Mutqan_AI', 'transcribe')) throw new Exception('التفريغ مش متاح'); if ((int) $r['size'] > 15 * 1048576) throw new Exception('التسجيل أطول من اللي التفريغ بيقبله'); self::log($id, 'اتبعت لخدمة التفريغ'); $t = trim((string) Mutqan_AI::transcribe((string) @file_get_contents(self::f($r['k'])), $r['mime'])); if ($t === '') throw new Exception('التفريغ ما نجحش، جرّب بعد شوية'); $wpdb->update(self::t(), ['txt' => $t], ['id' => $id]); return ['ok' => true, 'txt' => $t]; } return ['ok' => true];
    }
    static function erase($r, $why, $who = '') { global $wpdb; @unlink(self::f($r['k'])); $wpdb->update(self::t(), ['gone' => time(), 'txt' => null], ['id' => $r['id']]); self::log((int) $r['id'], $why, $who); }
    static function tick() { if (get_option('mwc_rec_db') !== self::DB) return; global $wpdb; foreach ($wpdb->get_results($wpdb->prepare('SELECT * FROM ' . self::t() . ' WHERE gone=0 AND hold=0 AND got<%d LIMIT 50', time() - self::cfg()['days'] * DAY_IN_SECONDS), ARRAY_A) ?: [] as $r) self::erase($r, 'اتمسح لوحده، مدته خلصت', 'النظام'); }
}
add_action('mwc_tick', ['MWC_Rec', 'tick'], 75);
