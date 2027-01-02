<?php
if (!defined('ABSPATH')) exit;
/**
 * 🎛️ السيرفرات (علي 2027-01-02): الرد على المكالمات = وضعية واحدة من WAYS. 1 = الموظف الآلي مباشر، 2 = بالأزرار، 3 = معاودة الاتصال (MWC_Deal)، 4 = بعد الخدمة (MWC_After). تحت: الأرقام القديمة لسيرفر الاتصالات (1 و2 للرد، 3 لمكالمة التقييم).
 *  1 = الموظف الآلي اللي بيتكلم (MWC_CC). 2 = خدمة العملاء بالأرقام: اضغط 1، اضغط 2 (call-center/menu.js). لو الاتنين شغالين في نفس الوقت، 2 اللي بيرد.
 *  3 = مكالمة تقييم بعد ما الطلب يخلص. التليفون اللي عليه التطبيق (3.6) هو اللي بيتصل، بمهمة من jobs().
 *  - كمان: خطوط التحويل بالترتيب، تحويل عميل الموقع لخط تاني (bridge)، والرن على متصفح العميل.
 */
class MWC_Sys {
    const WHEN = ['always' => 'دايمًا', 'work' => 'في أوقات الدوام', 'off' => 'خارج أوقات الدوام'], JOBS = 'mwc_out_jobs', MENU = 'أهلًا بك في أكسجين للصيانة، والمكالمة مسجلة لجودة الخدمة. اضغط الرقم المطلوب، أو قله بصوتك.';
    /** وضعيات الرد على المكالمات (علي 2027-01-02): وضعية واحدة شغالة، وبيتنقل بينهم بضغطة. time = وضعية للدوام ووضعية لغير الدوام */
    const WAYS = ['ai' => 'الموظف الآلي مباشر', 'menu' => 'بالأزرار (اضغط 1، اضغط 2)', 'closed' => 'رسالة خارج الدوام', 'time' => 'حسب وقت الدوام', 'off' => 'مقفول، بيرن عليّ عادي'];
    static function cfg() {
        $c = get_option(MWC_CC::CFG, []); $c = is_array($c) ? $c : []; $s = is_array($c['sys'] ?? null) ? $c['sys'] : []; $w = function ($k, $d) use ($s) { return isset(self::WHEN[$s[$k] ?? '']) ? $s[$k] : $d; }; $sub = function ($k, $d) use ($s) { return isset(self::WAYS[$s[$k] ?? '']) && $s[$k] !== 'time' ? $s[$k] : $d; };
        $m = isset(self::WAYS[$s['m'] ?? '']) ? $s['m'] : (!empty($s['on2']) ? 'menu' : (empty($c['on']) ? 'off' : (['closed' => 'closed', 'auto' => 'time'][$c['mode'] ?? ''] ?? 'ai'))); $on4 = (int) ($s['on4'] ?? 1); $rby = ($s['rby'] ?? '') === 'call' ? 'call' : 'wa';
        return ['m' => $m, 'win' => $sub('win', 'ai'), 'wout' => $sub('wout', 'closed'), 'web' => (int) ($s['web'] ?? 1), 'call' => (int) ($s['call'] ?? 1), 'on4' => $on4, 'rby' => $rby, 'on2' => (int) in_array('menu', $m === 'time' ? [$sub('win', 'ai'), $sub('wout', 'closed')] : [$m], true), 'on3' => (int) ($on4 && $rby === 'call'), 'redial' => (int) ($s['redial'] ?? 1), 'w3' => $w('w3', 'always'), 'delay' => max(5, min(1440, (int) ($s['delay'] ?? 60))), 'since' => (int) ($s['since'] ?? 0), 'lines' => array_values(array_filter((array) ($s['lines'] ?? []), 'is_string'))];
    }
    /** الوضعية اللي شغالة في اللحظة دي: ai / menu / closed / off */
    static function way($ts = 0) { $s = self::cfg(); if ($s['m'] !== 'time') return $s['m']; $h = get_option(MWC_CC::CFG, []); $h = is_array($h['hours'] ?? null) ? $h['hours'] : array_fill(0, 7, ['07:00', '22:00']); return MWC_CC::open(['mode' => 'auto', 'hours' => $h], $ts) ? $s['win'] : $s['wout']; }
    static function live($w, $c = null) { if ($w === 'always') return true; $o = MWC_CC::open(['mode' => 'auto'] + ($c ?: MWC_CC::cfg())); return $w === 'work' ? $o : !$o; }
    /** أنهي سيستم بيرد دلوقتي: 0 مفيش، والمكالمة بترن عادي */
    static function active($c = null) { return ['off' => 0, 'menu' => 2][self::way()] ?? 1; }
    static function save($b) {
        $s = self::cfg(); $o = $s; if (isset($b['w3'], self::WHEN[$b['w3']])) $s['w3'] = $b['w3']; foreach (['web', 'call', 'on4'] as $k) if (isset($b[$k])) $s[$k] = (int) !empty($b[$k]); if (isset($b['rby'])) $s['rby'] = $b['rby'] === 'call' ? 'call' : 'wa';
        if (isset($b['m'])) { if (!isset(self::WAYS[$b['m']])) throw new Exception('وضعية غير معروفة'); if ($b['m'] !== 'off' && !get_option(MWC_CC::KEY)) throw new Exception('السيرفر لسه ما اتربطش'); $s['m'] = $b['m']; } foreach (['win', 'wout'] as $k) if (isset($b[$k])) { if (!isset(self::WAYS[$b[$k]]) || $b[$k] === 'time') throw new Exception('وضعية غير معروفة'); $s[$k] = $b[$k]; } if (isset($b['redial'])) $s['redial'] = (int) !empty($b['redial']); if (isset($b['delay'])) $s['delay'] = max(5, min(1440, (int) $b['delay']));
        if (isset($b['lines'])) { $L = []; foreach (preg_split('/[\s,،]+/u', (string) $b['lines'], -1, PREG_SPLIT_NO_EMPTY) as $x) { $t = MWC_Calls::intl($x); if (!preg_match('/^966\d{9}$/', $t)) throw new Exception('رقم التحويل ' . $x . ' مش مظبوط'); $L[] = MWC_Calls::local($t); } $s['lines'] = array_slice(array_values(array_unique($L)), 0, 6); }
        if ($s['on4'] && !$o['on4']) { $s['since'] = time(); update_option('mwc_after_since', time(), false); }   // اللي خلص قبل التشغيل ما بيتبعتلوش
        unset($s['on2'], $s['on3']); MWC_CC::save(['sys' => $s]); MWC_Store::log('cc', 'أنظمة الرد: ' . wp_json_encode(array_diff_assoc(array_map('wp_json_encode', $s), array_map('wp_json_encode', $o)))); return $s;
    }
    /** رقم التحويل الأساسي الأول، وبعده باقي الخطوط لو مشغول أو ما ردش */
    static function helpers($c = null) {
        $c = $c ?: MWC_CC::cfg(); if ($c['help'] === '') return []; $o = [[$c['help'], $c['help_n'] !== '' ? $c['help_n'] : 'المهندس']]; $l = self::cfg()['lines']; if (!$l) foreach (MWC_Calls::lines() as $x) if (preg_match('/(05\d{8})\s*$/', $x, $m)) $l[] = $m[1];
        foreach ($l as $n) if (!in_array($n, array_column($o, 0), true)) $o[] = [$n, 'خط ' . substr($n, -4)]; return array_slice($o, 0, 5);
    }

    /* ---------------- مهام التليفون: يتصل بعميل للتقييم، أو بخط من خطوطنا ويدخله على مكالمة الموقع ---------------- */
    static function jobs() { return array_values(array_filter((array) get_option(self::JOBS, []), function ($j) { return is_array($j) && $j['exp'] > time(); })); }
    static function add($j) { $L = self::jobs(); foreach ($L as $x) if ($x['key'] === $j['key']) return false; $L[] = $j + ['id' => bin2hex(random_bytes(8)), 'st' => 'new', 'at' => time()]; update_option(self::JOBS, $L, false); return true; }
    static function phone_ok() { foreach ((array) get_option('mwc_dev_st', []) as $id => $d) if (($d['at'] ?? 0) > time() - 420 && version_compare((string) ($d['ver'] ?? '0'), '3.6', '>=') && preg_match('/auto=1\b.*\bline=1\b.*\bway=[1-9]/', (string) ($d['st'] ?? ''))) return (int) $id; return 0; }
    /** عميل الموقع طلب حد: التليفون يتصل بالخط التاني ويدخله عليه */
    static function bridge($r, $why) { $H = self::helpers(); if (!$H || !self::phone_ok()) return false; return self::add(['key' => 'b' . $r['uid'], 'kind' => 'bridge', 'to' => $H, 'uid' => $r['uid'], 'label' => 'عميل الموقع: ' . mb_substr($why, 0, 60), 'exp' => time() + 100]); }
    static function dev_job($b, $dev) {
        if (!empty($b['done']) && $b['done'][0] === 'd' && strlen((string) $b['done']) === 17) return MWC_Deal::done($b['done'], (string) ($b['r'] ?? ''));
        $L = self::jobs(); if (!empty($b['done'])) { foreach ($L as $i => $j) if ($j['id'] === $b['done']) { unset($L[$i]); update_option(self::JOBS, array_values($L), false); self::result($j, (string) ($b['r'] ?? '')); } return ['ok' => true]; }
        $ds = ((array) get_option('mwc_dev_st', []))[$dev['id']] ?? null; if ($ds && !preg_match('/auto=1\b.*\bline=1\b.*\bway=[1-9]/', (string) ($ds['st'] ?? ''))) $L = [];   // تليفون للمكالمات الطالعة بس، أو خط الصوت واقف
        foreach ($L as $i => $j) { if ($j['st'] !== 'new') continue; if ($j['kind'] === 'rate' && (!self::cfg()['on3'] || !self::hour())) continue; $L[$i]['st'] = 'sent'; $L[$i]['exp'] = time() + 900; update_option(self::JOBS, $L, false); $sid = bin2hex(random_bytes(12));
            $t = ['t' => 'solo', 'line' => 1, 'sid' => $sid, 'exp' => time() + 300] + ($j['kind'] === 'bridge' ? ['bridge' => $j['uid'], 'who' => 'الدعم الفني'] : ['from' => $j['to'][0][0], 'mode' => 'rate', 'about' => $j['no']]);
            return ['id' => $j['id'], 'kind' => $j['kind'], 'label' => $j['label'], 'to' => $j['to'], 'url' => 'wss' . substr(MWC_CC::URL, 5) . '/ws', 'ticket' => MWC_CC::ticket($t)]; }
        if ($j = MWC_Deal::next($b, $dev)) return $j;
        return ['ok' => true] + (MWC_Calls::up_due((int) $dev['id'], $b['ver'] ?? '') ? ['up' => 1] : []);
    }
    static function result($j, $r) {
        if ($j['kind'] !== 'rate') return; $T = (array) get_option('mwc_rate_try', []); $k = (string) $j['no']; $T[$k] = ['n' => (int) ($T[$k]['n'] ?? 0) + ($r === 'busy' || $r === 'line' ? 0 : 1), 'at' => time(), 'r' => $r]; update_option('mwc_rate_try', array_slice($T, -400, null, true), false);
    }

    /* ---------------- ⭐ سيستم 3: التقييم ---------------- */
    /** مهما كان الإعداد، مفيش اتصال بعميل بدري أو بالليل */
    static function hour() { $h = (int) MWC_Store::riyadh('G'); return $h >= 9 && $h < 22; }
    static function tick() {
        $s = self::cfg(); if (!$s['on3'] || !self::live($s['w3']) || !self::hour() || !self::phone_ok() || !class_exists('Mutqan_Store')) return; foreach (self::jobs() as $j) if ($j['kind'] === 'rate') return;   // واحدة واحدة
        global $wpdb; $T = (array) get_option('mwc_rate_try', []); foreach ($wpdb->get_results('SELECT doc_id, data FROM ' . Mutqan_Store::table('docs') . " WHERE coll='orders' ORDER BY pk DESC LIMIT 300", ARRAY_A) ?: [] as $d) {
            $o = json_decode((string) $d['data'], true); if (!is_array($o) || !empty($o['deleted']) || !empty($o['rating']) || !in_array($o['status'] ?? '', ['completed', 'closed', 'done'], true)) continue; $at = 0; foreach ((array) ($o['statusHistory'] ?? []) as $h) if (in_array($h['status'] ?? '', ['completed', 'closed', 'done'], true)) $at = $at ?: (int) strtotime((string) ($h['at'] ?? '')); $at = $at ?: (int) strtotime((string) ($o['completedAt'] ?? ''));
            if (!$at || $at < $s['since'] || $at > time() - $s['delay'] * 60 || $at < time() - 3 * DAY_IN_SECONDS) continue; $no = (string) ($o['number'] ?? ''); $x = $T[$no] ?? null; if ($no === '' || ($x && ($x['n'] >= 2 || $x['at'] > time() - 3 * HOUR_IN_SECONDS))) continue;
            $t = MWC_Calls::intl($o['clientPhone'] ?? ''); if (!preg_match('/^9665\d{8}$/', $t)) continue; $k = MWC_Calls::key($t); $p = MWC_Calls::people([$k])[$k]; if ($p['ban'] || in_array($p['kind'], ['staff', 'private', 'other'], true)) continue;
            self::add(['key' => 'r' . $no, 'kind' => 'rate', 'to' => [[MWC_Calls::local($t), $p['label']]], 'no' => $no, 'label' => 'تقييم طلب ' . $no, 'exp' => time() + 1800]); return;
        }
    }
    /** نتيجة التقييم من السيرفر: على الطلب، ورسالة وإشعار لعلي */
    static function rated($b) {
        $no = MWC_Calls::s($b['no'] ?? '', 20); $n = max(0, min(5, (int) ($b['stars'] ?? 0))); $T = (array) get_option('mwc_rate_try', []); if (!$n) return ['ok' => true]; $T[$no] = ['n' => 9, 'at' => time(), 'r' => 'ok']; update_option('mwc_rate_try', $T, false);
        $note = MWC_Calls::s($b['note'] ?? '', 600); $w = in_array($b['work'] ?? '', ['نعم', 'لا'], true) ? $b['work'] : ''; $o = MWC_Calls::orders()['n'][$no] ?? null; $bad = $n <= 2 || $w === 'لا';
        $R = (array) get_option('mwc_rates', []); $R[] = ['at' => time(), 'no' => $no, 'n' => $n, 'work' => $w, 'note' => $note, 'name' => $o['name'] ?? '']; update_option('mwc_rates', array_slice($R, -300), false);
        if ($o) try { $d = json_decode((string) $GLOBALS['wpdb']->get_var($GLOBALS['wpdb']->prepare('SELECT data FROM ' . Mutqan_Store::table('docs') . " WHERE coll='orders' AND doc_id=%s", $o['id'])), true); if (is_array($d) && empty($d['rating'])) Mutqan_Store::update('orders', $o['id'], ['rating' => ['stars' => $n, 'note' => $note, 'at' => gmdate('c'), 'by' => ($b['by'] ?? '') === 'whatsapp' ? 'whatsapp' : 'phone']], ['id' => 'system', 'role' => 'owner', 'powers' => ['read', 'write', 'manage'], 'kind' => 'user']); } catch (\Throwable $e) { error_log('[mwc-sys] تقييم: ' . $e->getMessage()); }
        $x = implode("\n", array_filter([($bad ? '🔴 تقييم سيئ أو شكوى' : '⭐ تقييم عميل') . ': ' . str_repeat('⭐', $n) . ' (' . $n . ' من 5)', '📋 طلب ' . $no, $o && $o['name'] !== '' ? '👤 ' . $o['name'] : '', $o && $o['tail'] !== '' ? '📱 ' . MWC_Calls::local($o['tail']) : '', $o ? '🔧 ' . $o['service'] : '', $w !== '' ? 'الشغل خلص زي ما هو عايز: ' . $w : '', $note !== '' ? '💬 ' . $note : '']));
        MWC_CC::room($x); if ($bad) MWC_Ring::note('🔴 عميل مش راضي: طلب ' . $no, $n . ' من 5' . ($note !== '' ? '. ' . $note : '')); return ['ok' => true];
    }

    /* ---------------- صوت القايمة وكلام العميل ---------------- */
    static function say($b) { $t = trim(MWC_Calls::s($b['t'] ?? '', 500)); if ($t === '' || !is_callable(['MWC_Status', 'tts_file'])) return ['url' => '']; if ($f = MWC_Status::tts_file($t)) return ['url' => $f['url']]; $r = class_exists('MWC_Voice') && is_callable(['MWC_Voice', 'quick']) ? MWC_Voice::quick($t) : null; return ['url' => !empty($r['ok']) ? $r['url'] : '']; }
    /* ---------------- 🪜 سلّم البدايل: كل مفاتيح Gemini، وبعدها باقي الـAPI، وبعدها كلود (الحسابين)، وبعدها الشات بوت (call-center/brain.js) ---------------- */
    /** المفتاح الأساسي، وكل مفاتيح Gemini المتسجلة على حسابات جوجل في الديسك */
    static function keys() {
        $o = []; $k = MWC_CC::gem(); if ($k !== '') $o[] = $k; if (class_exists('Mutqan_GAccounts')) foreach ((array) get_option('mutqan_gaccounts_ai', []) as $x) { if (!is_array($x) || ($x['provider'] ?? '') !== 'gemini') continue; try { $v = (string) Mutqan_GAccounts::dec($x['key'] ?? ''); if ($v !== '') $o[] = $v; } catch (\Throwable $e) { /* مفتاح تالف */ } } return array_slice(array_values(array_unique($o)), 0, 12);
    }
    /** رد واحد من باقي الـAPI المجانية، ولو كلها واقفة من كلود. القلب بيختار ويعدّي على اللي حصته خلصت */
    static function think($b) {
        $p = mb_substr((string) ($b['prompt'] ?? ''), -29000); if (trim($p) === '') throw new Exception('فاضي');
        $r = Mutqan_AI::run($p, ['json' => true, 'tier' => 'low', 'feature' => 'voice_call', 'budget' => 8, 'temperature' => 0.4, 'max_tokens' => 600], ['id' => 'system', 'role' => 'owner', 'powers' => ['read', 'write', 'manage'], 'kind' => 'user']); $o = $r['json'] ?? null; if (!is_array($o)) throw new Exception('رد مش مفهوم');
        return ['o' => ['say' => MWC_Calls::s(is_scalar($o['say'] ?? '') ? $o['say'] : '', 600), 'act' => MWC_Calls::s(is_scalar($o['act'] ?? '') ? $o['act'] : '', 20), 'args' => (object) (is_array($o['args'] ?? null) ? $o['args'] : [])], 'by' => (string) ($r['provider'] ?? '')];
    }
    /** للشاشة: كل درجة جاهزة ولا لأ */
    static function ladder() {
        $c = get_transient('mwc_ladder'); if (is_array($c)) return $c; $seen = (array) get_option('mwc_cc_seen', []); $b = (array) ($seen['brain'] ?? []); $L = []; try { $L = array_values(array_diff(Mutqan_AI::live_providers(), ['gemini', 'claude_sub', 'anthropic'])); } catch (\Throwable $e) { $L = []; } $all = 0; $u = ''; try { foreach ((array) (Mutqan_AI::runtime()['providers'] ?? []) as $id => $x) if (!in_array($id, ['gemini', 'claude_sub', 'anthropic'], true) && !empty($x['key'])) $all++; $u = (string) (Mutqan_AI::settings()['providers']['claude_sub']['url'] ?? ''); } catch (\Throwable $e) { error_log('[mwc-sys] ' . $e->getMessage()); }
        $cl = []; if (preg_match('#^https://#', $u)) { $h = wp_remote_get(rtrim($u, '/') . '/health', ['timeout' => 5]); $j = is_wp_error($h) ? null : json_decode((string) wp_remote_retrieve_body($h), true); foreach ((array) ($j['accounts'] ?? []) as $a) $cl[] = ['n' => (int) $a['n'], 'ok' => !empty($a['ready'])]; }
        $s = false; try { $s = class_exists('MWC_Voice') && MWC_Voice::on(); } catch (\Throwable $e) { $s = false; }
        $o = ['gem' => [max(0, count(self::keys()) - (int) ($b['rest'] ?? 0)), count(self::keys())], 'api' => [count($L), $all, $L], 'claude' => [count(array_filter(array_column($cl, 'ok'))), count($cl)], 'studio' => $s ? 1 : 0]; set_transient('mwc_ladder', $o, 120); return $o;
    }
    static function note_ladder() { if (get_option('mwc_ladder_log') === MWCA_VER) return; update_option('mwc_ladder_log', MWCA_VER, false); $o = self::ladder(); $t = microtime(true); try { $r = self::think(['prompt' => 'رجّع JSON بس: {"say":"تمام","act":"","args":{}}']); $x = $r['by'] . ' ' . round(microtime(true) - $t, 1) . 'ث'; } catch (\Throwable $e) { $x = 'وقف: ' . $e->getMessage(); } $t = microtime(true); $v = self::say(['t' => 'تجربة صوت رقم ' . wp_rand(100, 999)]); error_log('[mwc-sys] السلّم: ' . wp_json_encode($o, JSON_UNESCAPED_UNICODE) . ' | تفكير: ' . $x . ' | نطق: ' . ($v['url'] !== '' ? round(microtime(true) - $t, 1) . 'ث' : 'وقف')); }
    /** كلام العميل: Groq أو Gemini، ولو الاتنين وقفوا التفريغ اللي على سيرفرنا */
    static function hear($b) { $x = base64_decode((string) ($b['b'] ?? ''), true); if (!$x || strlen($x) > 2000000) throw new Exception('صوت غير صالح'); $t = ''; try { $t = trim((string) Mutqan_AI::transcribe($x, 'audio/mpeg')); } catch (\Throwable $e) { error_log('[mwc-sys] سمع: ' . $e->getMessage()); } if ($t === '' && class_exists('MWC_Voice') && MWC_Voice::on()) try { $t = trim((string) (MWC_Voice::call('stt', ['audio' => base64_encode($x)], 22)['text'] ?? '')); } catch (\Throwable $e) { error_log('[mwc-sys] سمع محلي: ' . $e->getMessage()); } return ['text' => MWC_Calls::s($t, 500)]; }

    /* ---------------- 🌐 الرن على متصفح العميل وهو لسه فاتح الصفحة ---------------- */
    static function back_poll($q) { $b = $q->get_json_params() ?: []; $v = MWC_CC::vid($b); $r = MWC_CC::row($b['uid'] ?? ''); if ($v === '' || !$r || $r['vid'] !== $v || $r['ts'] < time() - 7200) return ['stop' => 1]; set_transient('mwc_on_' . $v, 1, 25); $k = get_transient('mwc_bk_' . $v); return ['ring' => is_array($k) && empty($k['uid']) ? 1 : 0]; }
    static function online($r) { return $r['kind'] === 'site' && $r['vid'] !== '' && get_transient('mwc_on_' . $r['vid']) ? 1 : 0; }
    static function rest_back($b) {
        MWC_CC::need_pow('dial'); global $wpdb; $r = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . MWC_CC::t() . ' WHERE id=%d', (int) ($b['id'] ?? 0)), ARRAY_A); if (!$r || $r['vid'] === '') throw new Exception('المكالمة دي مش من متصفح'); $k = 'mwc_bk_' . $r['vid'];
        if (!empty($b['stop'])) { delete_transient($k); return ['ok' => true]; } if (!empty($b['ask'])) { $x = get_transient($k); return ['uid' => is_array($x) ? (string) ($x['uid'] ?? '') : '', 'online' => self::online($r)]; } if (!self::online($r)) throw new Exception('العميل قفل الصفحة'); set_transient($k, ['at' => time()], 70); return ['ok' => true];
    }
    /** العميل رد على الرنة: المكالمة الجديدة بتستنى علي */
    static function waiting($vid) { return $vid !== '' && is_array(get_transient('mwc_bk_' . $vid)); }
    static function caught($r) { if ($r['vid'] !== '' && is_array($k = get_transient('mwc_bk_' . $r['vid'])) && empty($k['uid'])) { set_transient('mwc_bk_' . $r['vid'], ['uid' => $r['uid']] + $k, 70); return true; } return false; }

    /** إشعار الديسك كان بيلزق اللينك على صفحته فتفتح الإدارة فاضية: اللينك الكامل يفتح زي ما هو. مرة بعد كل نسخة */
    static function desk_fix() {
        if (get_option('mwc_desk_fix') === MWCA_VER) return; update_option('mwc_desk_fix', MWCA_VER, false); $n = [];
        foreach (['desk/sw-desk.js', 'app/sw.js'] as $f) { $p = ABSPATH . $f; $s = is_file($p) ? (string) file_get_contents($p) : ''; if ($s === '' || strpos($s, 'mq-abs') !== false) { $n[] = $f . ($s === '' ? ' مش موجود' : ' تمام'); continue; } $x = preg_replace('~(addEventListener\(\'notificationclick\', \(e\) => \{\s*e\.notification\.close\(\)\s*const url = [^\n]+\n)~', "$1  if (/^https:\\/\\//.test(url)) { e.waitUntil(clients.openWindow(url)); return } // mq-abs\n", $s, 1, $c); if ($c && file_put_contents($p, $x)) $n[] = $f . ' اتصلح'; else $n[] = $f . ' ما اتغيّرش'; }
        foreach (['desk.html', 'desk-ops.html', 'desk-tech.html', 'desk-wa.html'] as $f) { $p = ABSPATH . 'desk/' . $f; $s = is_file($p) ? (string) file_get_contents($p) : ''; if ($s === '' || strpos($s, 'mq-abs') !== false || strpos($s, '<head>') === false) continue; $x = preg_replace('~<head>~', '<head><script>/*mq-abs*/(function(){var g=function(){var h=decodeURI(location.hash.slice(1));if(/^https:\/\/([a-z0-9-]+\.)*oxygen11\.com\//.test(h)){location.replace(h)}};g();addEventListener("hashchange",g)})()</script>', $s, 1); if (strlen($x) > strlen($s) && file_put_contents($p, $x)) $n[] = $f; }
        error_log('[mwc-sys] الديسك: ' . implode(' | ', $n));
    }
    static function routes() {
        $w = function ($f) { return function ($q) use ($f) { nocache_headers(); header('X-LiteSpeed-Cache-Control: no-cache'); try { return $f($q); } catch (\Throwable $e) { $c = (int) $e->getCode(); return new WP_Error('cc', $e->getMessage(), ['status' => $c >= 400 && $c < 500 ? $c : 400]); } }; };
        foreach (['say' => 'say', 'hear' => 'hear', 'think' => 'think', 'rate' => 'rated'] as $p => $m) register_rest_route(MWC_NS, '/cc/' . $p, ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => $w(function ($q) use ($m) { MWC_CC::srv($q); return call_user_func([__CLASS__, $m], $q->get_json_params() ?: []); })]);
        register_rest_route(MWC_NS, '/cc/site_back', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => $w(function ($q) { return self::back_poll($q); })]);
        register_rest_route(MWC_NS, '/calls/servers', ['methods' => 'POST', 'permission_callback' => ['MWC_Rest', 'auth'], 'callback' => $w(function ($q) { return MWC_After::rest($q->get_json_params() ?: []); })]);
        register_rest_route(MWC_NS, '/calls/cc_back', ['methods' => 'POST', 'permission_callback' => ['MWC_Rest', 'auth'], 'callback' => $w(function ($q) { return self::rest_back($q->get_json_params() ?: []); })]);
        register_rest_route(MWC_NS, '/calls/dev_job', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => $w(function ($q) { $d = MWC_Calls::dev($q); if (!$d) throw new Exception('التليفون ده مش مربوط، أو اتفصل من السيستم', 401); return self::dev_job($q->get_json_params() ?: [], $d); })]);
    }
}
add_action('rest_api_init', ['MWC_Sys', 'routes']); add_action('mwc_tick', ['MWC_Sys', 'tick'], 92); add_action('mwc_tick', ['MWC_Sys', 'desk_fix'], 93); add_action('mwc_tick', ['MWC_Sys', 'note_ladder'], 94); add_action('mwc_tick', function () { if (class_exists('MWC_Calls')) try { MWC_Calls::app_check(); } catch (\Throwable $e) { error_log('[calls] ' . $e->getMessage()); } }, 95);
