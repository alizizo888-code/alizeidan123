<?php
if (!defined('ABSPATH')) exit;
/**
 * 🧭 جاي منين (علي 2027-01-01): via() = جملة واحدة في الرنة والقايمة والواتساب والطلب: جوجل، بلوجر، تيك توك، يوتيوب… والموقع والصفحة.
 * 🔔 الرن على علي من زرار «كلّمنا الآن» (علي 2027-01-01): المقالات والمواقع والصفحات.
 *  - السيرفر (call-center/server.js) بيقول هنا: مكالمة جديدة (new)، أو العميل طلب المسؤول (need، لحد 4 رنات). هنا بيطلع إشعار «مكالمة» على تطبيقات المالك.
 *  - شاشة /calls/ بترن رن تليفون (ring.js) عن طريق تذكرة watch على نفس السيرفر.
 *  - بيانات العميل من الشاشة (الاسم، الجوال، الموقع) بتتسجل على المكالمة وعلى الطلب: cc/site_info.
 */
class MWC_Ring {
    const OPT = 'mwc_ring';   // all = كل مكالمة بترن، need = لما العميل يطلب المسؤول بس
    static function mode() { return get_option(self::OPT, 'all') === 'need' ? 'need' : 'all'; }
    static function rest_watch($b) {
        MWC_CC::need_pow('listen'); MWC_CC::need_pow('dial'); if (isset($b['mode']) && MWC_Users::is_owner()) update_option(self::OPT, $b['mode'] === 'need' ? 'need' : 'all', false);
        return ['url' => 'wss' . substr(MWC_CC::URL, 5) . '/ws', 'ticket' => MWC_CC::ticket(['t' => 'watch']), 'mode' => self::mode()];
    }
    /** من السيرفر */
    static function srv($b) {
        $r = MWC_CC::touch($b); if ($r['test']) return ['ok' => true]; global $wpdb; $need = ($b['st'] ?? '') === 'need'; $n = max(1, (int) ($b['n'] ?? 1)); $a = self::ask($r);
        if (empty($a['src']) && $r['vid'] !== '' && is_array($s = get_transient('mwc_cc_src_' . $r['vid']))) { $a += $s; $r['ask'] = wp_json_encode($a, JSON_UNESCAPED_UNICODE); $wpdb->update(MWC_CC::t(), ['ask' => wp_json_encode($a, JSON_UNESCAPED_UNICODE)], ['id' => $r['id']]); }
        if (!$need && self::mode() !== 'all') return ['ok' => true]; if ($need && $n === 1) return ['ok' => true];   // أول رنة بتطلع من need نفسها
        self::push($need ? '📞 العميل مستنيك على الخط' : '📞 عميل بيتصل من الموقع', implode(' · ', array_filter([$a['name'] ?? '', $r['tail'] !== '' ? MWC_Calls::local($r['tail']) : '', $need ? MWC_Calls::s($b['why'] ?? '', 200) : 'الموظف الآلي معاه. افتح لو عايز ترد إنت', '🧭 ' . self::via($r)])), $r['uid']); return ['ok' => true];
    }
    static function push($t, $s, $uid) { if (!class_exists('Mutqan_Store')) return; try { Mutqan_Store::insert('_push', ['target' => ['role' => 'owner'], 'title' => $t, 'body' => mb_substr($s, 0, 300), 'url' => self::url($uid), 'sound' => 'call', 'priority' => 'high', 'event' => 'call_ring', 'from' => 'system'], null, ['expiresAt' => gmdate('c', time() + 90)], ['id' => 'system', 'role' => 'owner', 'powers' => ['read', 'write', 'manage'], 'kind' => 'user']); } catch (\Throwable $e) { error_log('[mwc-ring] ' . $e->getMessage()); } }
    static function url($uid) { return home_url('/calls/?join=' . $uid . '&ans=1#cc'); }
    static function ask($r) { $a = json_decode((string) $r['ask'], true); return is_array($a) ? $a : []; }

    /* ---------------- 🧭 العميل جاي منين ---------------- */
    const CH = ['google_ads' => 'إعلان جوجل الممول', 'google' => 'بحث جوجل', 'maps' => 'خرائط جوجل', 'bing' => 'بحث بينج', 'youtube' => 'يوتيوب', 'tiktok' => 'تيك توك', 'facebook' => 'فيسبوك', 'instagram' => 'إنستجرام', 'snapchat' => 'سناب شات', 'x' => 'إكس (تويتر)', 'threads' => 'ثريدز', 'whatsapp' => 'واتساب', 'telegram' => 'تليجرام', 'haraj' => 'حراج', 'blogger' => 'بلوجر', 'ai' => 'مساعد ذكاء اصطناعي (شات جي بي تي وأمثاله)', 'network' => 'موقع تاني من مواقعنا', 'other' => 'موقع خارجي', 'direct' => 'دخل الموقع مباشرة (مفيش مصدر ظاهر)'];
    /** من الزرار: القناة من قايمة ثابتة، والباقي نص متنضف */
    static function origin($b) {
        $s = is_array($b['from'] ?? null) ? $b['from'] : []; $h = function ($v) { $v = strtolower((string) (is_scalar($v) ? $v : '')); return preg_match('/^[a-z0-9.-]{3,80}$/', $v) ? $v : ''; }; $c = (string) ($s['c'] ?? ''); if (!isset(self::CH[$c])) $c = 'direct';
        return ['org' => array_filter(['channel' => $c, 'refHost' => $h($s['r'] ?? ''), 'host' => $h($s['h'] ?? ''), 'page' => 'call', 'utm' => array_filter(['source' => MWC_Calls::s($s['us'] ?? '', 40), 'campaign' => MWC_Calls::s($s['uc'] ?? '', 60)])]), 'brand' => trim(preg_replace('/[^\p{L}\p{N} ]/u', '', MWC_Calls::s($b['brand'] ?? '', 30)))];
    }
    static function via($r, $p = null) {
        $a = is_array($r) ? self::ask($r) : []; $o = is_array($a['org'] ?? null) ? $a['org'] : []; $said = trim((string) ($a['heard'] ?? '')); $x = [];
        if ($o) { $c = (string) ($o['channel'] ?? 'direct'); $t = self::CH[$c] ?? self::CH['direct']; if (in_array($c, ['blogger', 'other', 'network'], true) && !empty($o['refHost'])) $t .= ' (' . $o['refHost'] . ')'; if (!empty($o['utm']['campaign'])) $t .= ' (حملة ' . $o['utm']['campaign'] . ')'; if ($c === 'direct' && $said !== '') $t = ''; if ($t !== '') $x[] = $t; $x[] = 'موقع ' . (($a['brand'] ?? '') !== '' ? $a['brand'] : 'أكسجين') . ' (ووردبريس)'; if (!empty($a['src'])) $x[] = 'صفحة: ' . $a['src']; }
        elseif (($r['kind'] ?? '') === 'site') $x[] = 'زرار الموقع أو التطبيق';
        elseif (($r['tail'] ?? '') !== '') { $p = $p ?: MWC_Calls::people([$r['tail']])[$r['tail']]; if (($p['src'] ?? '') !== '') $x[] = (($p['conf'] ?? '') === 'sure' ? '' : 'غالبًا ') . $p['src']; }
        if ($said !== '') array_unshift($x, 'العميل قال: ' . $said); return $x ? implode(' ← ', $x) : 'اتصل على الرقم مباشرة (المصدر مش معروف)';
    }
    /** الموظف سأله «كيف وصلت لنا؟» */
    static function heard($b) { global $wpdb; $r = MWC_CC::touch($b); $t = MWC_Calls::s($b['place'] ?? '', 60); if ($t === '') throw new Exception('المصدر فاضي'); $a = self::ask($r); $a['heard'] = $t; $wpdb->update(MWC_CC::t(), ['ask' => wp_json_encode($a, JSON_UNESCAPED_UNICODE)], ['id' => $r['id']]); return ['ok' => true]; }

    /* ---------------- 👥 ضيف حد على المكالمة أو حوّلها له: لينك دخول على الواتساب، 30 دقيقة ومربوط بالمكالمة دي بس ---------------- */
    static function guest_link($uid, $name) { $k = strtolower(wp_generate_password(20, false)); set_transient('mwc_gst_' . $k, ['uid' => $uid, 'name' => $name], 30 * MINUTE_IN_SECONDS); return home_url('/call/?in=' . $k); }
    static function ask_in($r, $phone, $name, $why, $by) {
        $t = MWC_Calls::intl($phone); if (!preg_match('/^(9665\d{8}|(?!966)\d{11,14})$/', $t)) throw new Exception('الرقم مش مظبوط'); $a = self::ask($r); $GLOBALS['mwc_user_obj'] = $GLOBALS['mwc_user_obj'] ?? MWC_Users::owner();
        $x = implode("\n", array_filter(['📞 عميل على الخط الآن، ومطلوب تدخل المكالمة.', ($a['name'] ?? '') !== '' ? '👤 ' . $a['name'] : '', ($a['service'] ?? '') !== '' ? '🔧 ' . $a['service'] : '', $why !== '' ? '💬 ' . $why : '', $by !== '' ? 'الدعوة من: ' . $by : '', "\nاضغط وادخل بصوتك:\n" . self::guest_link($r['uid'], $name), '(اللينك لك إنت، وشغال 30 دقيقة)']));
        $e = MWC_CC::wa_send($t, $x); if ($e !== '') throw new Exception('الرسالة ما وصلتش: ' . $e); MWC_Store::log('cc', 'دعوة لدخول مكالمة: ' . $name);
    }
    /** العميل طلب المهندس: لينك الدخول بيوصله واتساب في نفس اللحظة */
    static function engineer($r, $why) { $c = MWC_CC::cfg(); if ($c['help'] === '') return; try { self::ask_in($r, $c['help'], $c['help_n'] !== '' ? $c['help_n'] : 'المهندس', $why, ''); } catch (\Throwable $e) { error_log('[mwc-ring] مهندس: ' . $e->getMessage()); } }
    static function rest_people() {
        MWC_CC::need_pow('dial'); $c = MWC_CC::cfg(); $o = []; $seen = []; $add = function ($n, $p, $t) use (&$o, &$seen) { $k = MWC_Calls::key($p); if (!preg_match('/^5\d{8}$/', $k) || isset($seen[$k])) return; $seen[$k] = 1; $o[] = ['name' => MWC_Calls::s($n, 40) ?: $t, 'phone' => MWC_Calls::local($k), 'type' => $t]; };
        if ($c['help'] !== '') $add($c['help_n'] ?: 'المهندس', $c['help'], 'الدعم الفني'); if (class_exists('Mutqan_Store')) { global $wpdb; foreach ($wpdb->get_col('SELECT data FROM ' . Mutqan_Store::table('docs') . " WHERE coll='tech_profiles' ORDER BY pk DESC LIMIT 100") ?: [] as $d) { $t = json_decode((string) $d, true); if (is_array($t) && empty($t['deleted'])) $add($t['displayName'] ?? ($t['name'] ?? ''), $t['phone'] ?? '', 'فني'); } } return ['list' => $o];
    }
    static function rest_invite($b) {
        MWC_CC::need_pow('dial'); $r = MWC_CC::row($b['uid'] ?? ''); if (!$r || $r['ts'] < time() - 7200) throw new Exception('المكالمة خلصت'); $k = 'mwc_inv_n_' . $r['id']; if (($n = (int) get_transient($k)) >= 12) throw new Exception('دعوات كتير على نفس المكالمة'); set_transient($k, $n + 1, 7200);
        self::ask_in($r, $b['phone'] ?? '', MWC_Calls::s($b['name'] ?? '', 40) ?: 'ضيف', MWC_Calls::s($b['why'] ?? '', 200), MWC_Users::name()); return ['ok' => true];
    }
    static function guest($q) {
        $b = $q->get_json_params() ?: []; $k = (string) ($b['k'] ?? ''); $g = preg_match('/^[a-z0-9]{20}$/', $k) ? get_transient('mwc_gst_' . $k) : null; if (!is_array($g)) throw new Exception('اللينك انتهى', 410);
        return ['url' => 'wss' . substr(MWC_CC::URL, 5) . '/ws', 'ticket' => MWC_CC::ticket(['t' => 'join', 'uid' => $g['uid'], 'guest' => 1, 'who' => $g['name']]), 'name' => $g['name']];
    }
    static function guest_page() {
        header('Content-Type: text/html; charset=utf-8'); header('X-LiteSpeed-Cache-Control: no-cache'); header('X-Robots-Tag: noindex'); nocache_headers(); $v = MWCA_VER . '-' . (int) @filemtime(__DIR__ . '/mate.js');
        echo '<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>دخول المكالمة</title><style>body{margin:0;min-height:100dvh;display:flex;align-items:center;justify-content:center;background:linear-gradient(160deg,#06281f,#0b141a 60%);color:#e9edef;font-family:Tajawal,Cairo,system-ui,Tahoma,sans-serif}main{width:min(420px,92vw);text-align:center}.p{width:110px;height:110px;border-radius:50%;background:#25c48f;margin:0 auto 18px;font-size:48px;display:flex;align-items:center;justify-content:center}h1{font-size:23px;margin:0 0 8px}p{color:#9aabb5;line-height:1.8;min-height:28px}button{width:100%;min-height:64px;border:0;border-radius:18px;font:inherit;font-size:20px;font-weight:800;margin-top:12px;cursor:pointer}#a{background:#25c48f;color:#06251b}#m{background:#202c33;color:#e9edef}#x{background:#5a2a33;color:#ffd5da}[hidden]{display:none!important}</style></head><body><main><div class="p">📞</div><h1 id="h">عميل على الخط ومستنيك</h1><p id="s" role="status">اضغط ادخل، واسمح بالميكروفون. المكالمة مسجلة.</p><button id="a">ادخل المكالمة</button><button id="m" hidden>اكتم صوتي</button><button id="x" hidden>اخرج من المكالمة</button></main><script>window.MWC_G=' . wp_json_encode(rest_url(MWC_NS . '/cc/guest')) . '</script><script src="' . esc_url(plugins_url('mate.js', __FILE__) . '?v=' . $v) . '"></script><script>(function(){var $=function(i){return document.getElementById(i)},c=null,say=function(t){$("s").textContent=t},done=function(t){say(t);$("m").hidden=$("x").hidden=true;$("a").hidden=false;$("a").textContent="ادخل تاني";$("a").disabled=false;c=null};$("a").onclick=function(){$("a").disabled=true;say("بيوصل…");var k=new URLSearchParams(location.search).get("in");c=MWCMate(function(){return fetch(window.MWC_G,{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({k:k})}).then(function(r){return r.json().then(function(j){if(!r.ok){var e=new Error(j.message||"اللينك انتهى");e.code=1;throw e}return j})})},function(e){if(e.ev==="join"){$("h").textContent="إنت مع العميل دلوقتي";say("اتكلم، العميل سامعك");$("a").hidden=true;$("m").hidden=$("x").hidden=false}else if(e.ev==="mates"&&e.list.length>1)say("على المكالمة معك: "+e.list.join("، "));else if(e.ev==="again")say("النت ضعيف، بنرجّعك للمكالمة…");else if(e.ev==="end")done("المكالمة خلصت");else if(e.ev==="no"||e.ev==="out")done(e.m)});c.take().catch(function(e){c.close();done(e.message)})};$("m").onclick=function(){$("m").textContent=c.mute()?"افتح صوتي":"اكتم صوتي"};$("x").onclick=function(){c.leave();done("خرجت من المكالمة")}})()</script></body></html>'; exit;
    }

    /* ---------------- 🩺 تليفون الرد الآلي واقف؟ تنبيه واحد لما يقف، وواحد لما يرجع ---------------- */
    static function health() {
        if (!MWC_CC::cfg()['on'] || (int) get_transient('mwc_ring_hl')) return; set_transient('mwc_ring_hl', 1, 110); $bad = '';
        foreach ((array) get_option('mwc_dev_st', []) as $d) { $at = (int) ($d['at'] ?? 0); $st = (string) ($d['st'] ?? ''); if ($at < time() - 2 * DAY_IN_SECONDS || strpos($st, 'auto=1') === false) continue; $v = function ($k) use ($st) { return preg_match('/\b' . $k . '=(-?\d+)/', $st, $m) ? (int) $m[1] : 1; };
            if ($at < time() - 900) $bad = 'التليفون مش بيكلّم السيستم من ' . MWC_Store::riyadh('H:i', $at) . '. افتح تطبيق أكسجين عليه، واتأكد إن النت شغال.'; elseif (!$v('line')) $bad = 'خط الصوت واقف. افتح Shizuku على التليفون ودوس Start، وبعدها افتح تطبيق أكسجين.'; elseif (!$v('way')) $bad = 'لسه ما أكدتش إن العميل بيسمع الموظف. افتح تطبيق أكسجين واعمل «تجربة المكالمة» وأكد إن الصوت واضح.'; elseif (!$v('acc') || !$v('mic')) $bad = 'إذن من أذونات التطبيق اتقفل. افتح تطبيق أكسجين وكمّل الخطوة الظاهرة.'; }
        $o = get_option('mwc_ring_bad', []); $o = is_array($o) ? $o : []; $was = (string) ($o['m'] ?? ''); $n = $bad !== '' ? (int) ($o['n'] ?? 0) + 1 : 0; $told = !empty($o['told']);
        if ($bad !== '' && $n >= 2 && (!$told || $was !== $bad)) { self::note('⚠️ الرد الآلي على التليفون واقف', $bad . ' لحد ما يرجع، المكالمات بترن عليك عادي.'); $told = true; } elseif ($bad === '' && $told) { self::note('✅ الرد الآلي على التليفون رجع شغال', 'المكالمات الجاية الموظف الآلي هيرد عليها.'); $told = false; } if ($bad !== $was || $n || $told !== !empty($o['told'])) update_option('mwc_ring_bad', ['m' => $bad, 'n' => min(99, $n), 'told' => $told], false);
    }
    static function note($t, $s) { if (!class_exists('Mutqan_Store')) return; try { Mutqan_Store::insert('_push', ['target' => ['role' => 'owner'], 'title' => $t, 'body' => $s, 'url' => home_url('/calls/#cc'), 'sound' => 'bell', 'priority' => 'high', 'event' => 'phone_health', 'from' => 'system'], null, ['expiresAt' => gmdate('c', time() + DAY_IN_SECONDS)], ['id' => 'system', 'role' => 'owner', 'powers' => ['read', 'write', 'manage'], 'kind' => 'user']); } catch (\Throwable $e) { error_log('[mwc-ring] ' . $e->getMessage()); } }

    /* ---------------- 📍 لينك تحديد الموقع بضغطة (في رسالة الواتساب) ---------------- */
    static function loc_link($r) { if (!empty(self::ask($r)['loc'])) return ''; $k = strtolower(wp_generate_password(14, false)); set_transient('mwc_loc_' . $k, (int) $r['id'], 7 * DAY_IN_SECONDS); return home_url('/call/?loc=' . $k); }
    static function loc_save($q) {
        global $wpdb; $b = $q->get_json_params() ?: []; $k = (string) ($b['k'] ?? ''); $i = preg_match('/^[a-z0-9]{14}$/', $k) ? (int) get_transient('mwc_loc_' . $k) : 0; $r = $i ? $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . MWC_CC::t() . ' WHERE id=%d', $i), ARRAY_A) : null; if (!$r) throw new Exception('اللينك انتهى. أرسل موقعك في الواتساب');
        $l = self::geo($b); if ($l === '') throw new Exception('ما وصل الموقع. جرّب مرة ثانية'); $a = self::ask($r); $a['loc'] = $l; $wpdb->update(MWC_CC::t(), ['ask' => wp_json_encode($a, JSON_UNESCAPED_UNICODE)], ['id' => $i]); if (preg_match('/^\d+$/', $r['ord'])) self::to_order($r['ord'], $a);
        if (!get_transient('mwc_locn_' . $i)) { set_transient('mwc_locn_' . $i, 1, HOUR_IN_SECONDS); MWC_CC::ring('العميل بعت موقعه' . ($r['ord'] !== '' ? ' لطلب ' . $r['ord'] : ''), $r['tail'], 'https://maps.google.com/?q=' . $l); } return ['ok' => true];
    }
    static function loc_page() {
        header('Content-Type: text/html; charset=utf-8'); header('X-LiteSpeed-Cache-Control: no-cache'); header('X-Robots-Tag: noindex'); nocache_headers();
        echo '<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>تحديد موقعك</title><style>body{margin:0;min-height:100dvh;display:flex;align-items:center;justify-content:center;background:#eef5fc;font-family:Tajawal,Cairo,system-ui,Tahoma,sans-serif;color:#10264a}main{background:#fff;border-radius:24px;padding:28px 22px;width:min(420px,92vw);text-align:center;box-shadow:0 18px 50px #0b3b8c22}h1{font-size:22px;margin:6px 0}p{line-height:1.8;color:#42587c}button{width:100%;min-height:64px;border:0;border-radius:18px;background:#1666d8;color:#fff;font:800 20px inherit;font-family:inherit}button:disabled{background:#0c6b41}</style></head><body><main><div style="font-size:52px">📍</div><h1>حدّد موقعك بضغطة واحدة</h1><p id="t" role="status">اضغط الزر واسمح بالموقع، ويوصل للفني تلقائيًا.</p><button id="b">تحديد موقعي وإرساله</button></main><script>var b=document.getElementById("b"),t=document.getElementById("t");b.onclick=function(){if(!navigator.geolocation){t.textContent="المتصفح لا يدعم الموقع. أرسله في الواتساب.";return}b.disabled=true;b.textContent="جارٍ تحديد موقعك…";var f=function(m){b.disabled=false;b.textContent="حاول مرة ثانية";t.textContent=m};navigator.geolocation.getCurrentPosition(function(p){fetch(' . wp_json_encode(rest_url(MWC_NS . '/cc/loc')) . ',{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify({k:new URLSearchParams(location.search).get("loc"),lat:p.coords.latitude,lng:p.coords.longitude})}).then(function(r){return r.json().then(function(j){if(!r.ok)throw new Error(j.message);b.textContent="وصل موقعك ✓";t.textContent="شكرًا لك. الفني يقدر يوصلك بسهولة."})}).catch(function(e){f(e.message||"تعذّر الإرسال")})},function(e){f(e.code===1?"اسمح بالموقع من إعدادات المتصفح ثم اضغط مرة ثانية":"تعذّر تحديد الموقع. شغّل الـGPS وجرّب مرة ثانية")},{enableHighAccuracy:true,timeout:20000,maximumAge:60000})}</script></body></html>'; exit;
    }
    static function geo($b) { if (!is_numeric($b['lat'] ?? null) || !is_numeric($b['lng'] ?? null)) return ''; $la = round((float) $b['lat'], 6); $ln = round((float) $b['lng'], 6); if ($la < 15 || $la > 33 || $ln < 34 || $ln > 56) throw new Exception('الموقع خارج السعودية'); return $la . ',' . $ln; }

    /** الاسم والجوال والموقع من شاشة العميل، أثناء المكالمة أو بعدها بساعتين */
    static function site_info($q) {
        global $wpdb; $b = $q->get_json_params() ?: []; MWC_CC::install(); $r = MWC_CC::row($b['uid'] ?? ''); if (!$r || $r['kind'] !== 'site' || $r['vid'] === '' || $r['vid'] !== MWC_CC::vid($b) || $r['ts'] < time() - 7200) throw new Exception('المكالمة انتهت من فترة. راسلنا واتساب');
        $k = 'mwc_cc_l_' . md5('inf|' . $r['uid']); if (($n = (int) get_transient($k)) >= 12) throw new Exception('وصلت الحد المسموح'); set_transient($k, $n + 1, 7200); $a = self::ask($r); $f = []; $o = ['ok' => true];
        $nm = trim(preg_replace('/[^\p{L}\p{N} ]/u', '', MWC_Calls::s($b['name'] ?? '', 40))); if ($nm !== '') $a['name'] = $nm;
        if (trim((string) ($b['phone'] ?? '')) !== '') { $t = MWC_Calls::intl($b['phone']); if (!preg_match('/^9665\d{8}$/', $t)) throw new Exception('اكتب رقم جوال سعودي صحيح، مثل 05xxxxxxxx'); $t = MWC_Calls::key($t); if (MWC_Calls::people([$t])[$t]['ban']) throw new Exception('تعذّر التسجيل. راسلنا واتساب'); if ($r['ord'] === '') { $f['tail'] = $r['tail'] = $t; } $o['phone'] = 1; }
        if (($l = self::geo($b)) !== '') { $a['loc'] = $l; $o['loc'] = 1; }
        $f['ask'] = wp_json_encode($a, JSON_UNESCAPED_UNICODE); $wpdb->update(MWC_CC::t(), $f, ['id' => $r['id']]); if (preg_match('/^\d+$/', $r['ord'])) self::to_order($r['ord'], $a); return $o;
    }
    static function loc($a) { return preg_match('/^(-?[\d.]+),(-?[\d.]+)$/', (string) ($a['loc'] ?? ''), $m) ? ['lat' => (float) $m[1], 'lng' => (float) $m[2]] : []; }
    /** الطلب نزل قبل ما يبعت موقعه: الموقع بيتحط عليه. لو الطلب عليه موقع أصلًا ما بيتغيرش */
    static function to_order($no, $a) {
        if (!class_exists('Mutqan_Store')) return; global $wpdb; $d = $wpdb->get_row($wpdb->prepare('SELECT doc_id, data FROM ' . Mutqan_Store::table('docs') . " WHERE coll='orders' AND data LIKE %s ORDER BY pk DESC LIMIT 1", '%"number":"' . $wpdb->esc_like((string) $no) . '"%'), ARRAY_A); if (!$d) return; $x = json_decode((string) $d['data'], true) ?: []; $p = [];
        if (!is_numeric($x['lat'] ?? null)) $p += self::loc($a); if (trim((string) ($x['clientName'] ?? '')) === '' && !empty($a['name'])) $p['clientName'] = $a['name']; if (!$p) return;
        try { Mutqan_Store::update('orders', $d['doc_id'], $p, ['id' => 'system', 'role' => 'owner', 'powers' => ['read', 'write', 'manage'], 'kind' => 'user']); } catch (\Throwable $e) { error_log('[mwc-ring] ' . $e->getMessage()); }
    }
    /** بعد كل نشر مرة واحدة: الزرار نازل في الصفحات فعلًا؟ النتيجة في سجل الأخطاء بتاع أكسجين */
    static function check() {
        if (get_option('mwc_ring_chk') === MWCA_VER) return; update_option('mwc_ring_chk', MWCA_VER, false); $o = [];
        foreach (['https://oxygen11.com/?p=12440', 'https://mutqan.oxygen11.com/?p=9791', 'https://khabeer-maintenance-general-contracting.oxygen11.com/?p=4290', 'https://itqan.oxygen11.com/', 'https://oxygen11.com/', 'https://oxygen11.com/wp-json/mwc/v1/cc/site_on'] as $u) { $r = wp_remote_get(add_query_arg('chk', time(), $u), ['timeout' => 15, 'sslverify' => false]); $h = is_wp_error($r) ? '' : (string) wp_remote_retrieve_body($r); $o[] = $u . ' ' . (is_wp_error($r) ? 'ERR' : wp_remote_retrieve_response_code($r)) . ' tags=' . substr_count($h, 'voice-site.js') . ' ' . (preg_match('/OXVOICE=\{[^}]*"brand":"([^"]*)"/', $h, $m) ? json_decode('"' . $m[1] . '"') : mb_substr($h, 0, 40)); }
        $n = is_callable(['Mutqan_WebPush', 'targets']) ? count((array) Mutqan_WebPush::targets(['role' => 'owner'])) : -1; error_log('[mwc-ring] check ' . MWCA_VER . ' | owner push devices=' . $n . ' | ' . implode(' | ', $o));
    }
    static function js() { return '<script src="' . esc_url(plugins_url('mate.js', __FILE__) . '?v=' . MWCA_VER . '-' . (int) @filemtime(__DIR__ . '/mate.js')) . '"></script><script src="' . esc_url(plugins_url('ring.js', __FILE__) . '?v=' . MWCA_VER . '-' . (int) @filemtime(__DIR__ . '/ring.js')) . '"></script>'; }
    static function routes() {
        $w = function ($f) { return function ($q) use ($f) { nocache_headers(); header('X-LiteSpeed-Cache-Control: no-cache'); try { return $f($q); } catch (\Throwable $e) { $c = (int) $e->getCode(); return new WP_Error('cc', $e->getMessage(), ['status' => $c >= 400 && $c < 500 ? $c : 400]); } }; };
        register_rest_route(MWC_NS, '/cc/ring', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => $w(function ($q) { MWC_CC::srv($q); return self::srv($q->get_json_params() ?: []); })]);
        register_rest_route(MWC_NS, '/cc/from', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => $w(function ($q) { MWC_CC::srv($q); return self::heard($q->get_json_params() ?: []); })]);
        register_rest_route(MWC_NS, '/cc/guest', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => $w(function ($q) { return self::guest($q); })]);
        foreach (['people', 'invite'] as $p) register_rest_route(MWC_NS, '/calls/cc_' . $p, ['methods' => 'POST', 'permission_callback' => ['MWC_Rest', 'auth'], 'callback' => $w(function ($q) use ($p) { return call_user_func([__CLASS__, 'rest_' . $p], $q->get_json_params() ?: []); })]);
        register_rest_route(MWC_NS, '/cc/loc', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => $w(function ($q) { return self::loc_save($q); })]);
        register_rest_route(MWC_NS, '/cc/site_info', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => $w(function ($q) { return self::site_info($q); })]);
        register_rest_route(MWC_NS, '/calls/cc_watch', ['methods' => 'POST', 'permission_callback' => ['MWC_Rest', 'auth'], 'callback' => $w(function ($q) { return self::rest_watch($q->get_json_params() ?: []); })]);
    }
}
add_action('rest_api_init', ['MWC_Ring', 'routes']); add_action('mwc_tick', ['MWC_Ring', 'check'], 90); add_action('mwc_tick', ['MWC_Ring', 'health'], 91);

add_action('mwc_tick', function () {
    if (get_option('mwc_dg') === 'd1') return; update_option('mwc_dg', 'd1', false); global $wpdb; $T = Mutqan_Store::table('docs'); $h = function ($s) { return preg_replace('/\d{7,}/', '#', mb_substr((string) $s, 0, 90)); }; $o = [];
    foreach ($wpdb->get_results("SELECT pk,data FROM $T WHERE coll='_push' ORDER BY pk DESC LIMIT 45", ARRAY_A) ?: [] as $r) { $d = json_decode($r['data'], true); $o[] = $r['pk'] . ' ' . ($d['createdAt'] ?? '') . ' ' . ($d['event'] ?? '') . ' ' . json_encode($d['target'] ?? '') . ' ' . $h($d['title'] ?? '') . ' / ' . $h($d['body'] ?? '') . ' / ' . $h($d['url'] ?? ''); } foreach (array_chunk($o, 9) as $c) error_log('[dg] ' . implode(' || ', $c));
    $o = []; foreach (MWC_Calls::orders()['n'] as $x) if (!in_array($x['status'], ['done', 'completed', 'cancelled', 'canceled', 'rejected', 'closed'], true)) $o[] = $x['no'] . ' ' . $x['status'] . ' ' . gmdate('m-d H:i', (int) $x['at']) . ' ' . $h($x['service']); foreach (array_chunk($o, 15) as $c) error_log('[dg] open ' . implode(' || ', $c));
    $c = MWC_CC::cfg(); error_log('[dg] cfg mode=' . $c['mode'] . ' rec_wa=' . $c['rec_wa'] . ' ai=' . $c['ai'] . ' order=' . $c['order'] . ' help=' . substr($c['help'], -4) . ' hours=' . json_encode($c['hours']) . ' lines=' . json_encode(array_map(function ($l) { return [$l['id'] ?? '', preg_replace('/\D/', '', (string) ($l['label'] ?? ''))]; }, MWC_Calls::line_list())) . ' beat=' . json_encode(get_option('mwc_dev_st')) . ' sender=' . json_encode(MWC_Line::sender()['id'] ?? 0));
    $o = []; foreach ($wpdb->get_results('SELECT * FROM ' . MWC_CC::t() . ' ORDER BY id DESC LIMIT 12', ARRAY_A) as $r) $o[] = $r['id'] . ' ' . $r['kind'] . ' ' . gmdate('H:i', $r['ts']) . ' ' . $r['dur'] . 's test=' . $r['test'] . ' tail=' . (int) ($r['tail'] !== '') . ' ord=' . $r['ord'] . ' st=' . $r['st'] . ' ask=' . $h(json_encode(array_intersect_key(json_decode((string) $r['ask'], true) ?: [], ['service' => 1, 'src' => 1]), 256)); error_log('[dg] calls ' . implode(' || ', $o));
}, 95);
