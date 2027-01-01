<?php
if (!defined('ABSPATH')) exit;
/**
 * ☎️ الخط الساخن (علي 2027-01-01): oxygen11.com/call، الموظف الآلي بيرد عليه من المتصفح من غير رقم.
 *  - page(): شرح بسيط تحت زرار المكالمة: إزاي يطلب، إزاي يبعت موقعه، وأزرار الاتصال والواتساب.
 *  - profiles(): اللينك في صفحات فيسبوك وقنوات يوتيوب اللي ربطها يسمح. القديم بيتحفظ في mwc_hot_old. انستجرام وتيك توك مالهمش تعديل بروفايل من الـAPI، فبيتحطوا بإيد المالك.
 *  - dm(): في الرسايل الخاصة بس، اللينك بعد الرد. التعليقات العامة من غير روابط.
 */
class MWC_Hot {
    const URL = 'https://oxygen11.com/call', LINE = '☎️ الخط الساخن (رد آلي فوري): ';
    static function link($p = '') { return self::URL . ($p !== '' ? '?utm_source=' . $p . '&utm_medium=bio' : ''); }
    static function ok() { return class_exists('MWC_CC') && MWC_CC::site_ok(); }
    static function dm($r, $p, $k) { return $r !== '' && in_array($p, ['messenger', 'igdm'], true) && in_array($k, ['price', 'book', 'phone', 'fault', 'hours', 'area'], true) && strpos($r, self::URL) === false && self::ok() ? $r . "\n\n☎️ أو كلّم الخط الساخن الآن، المساعد الآلي يرد عليك ويسجل طلبك:\n" . self::URL . '?utm_source=' . ($p === 'igdm' ? 'instagram' : 'facebook') . '&utm_medium=chat' : $r; }

    static function page() {
        $i = function ($n, $t, $s) { return '<li><b>' . $n . '</b><div><h3>' . $t . '</h3><p>' . $s . '</p></div></li>'; }; $P = MWC_PostLib::PHONES;
        return '<style>body{display:flex;flex-direction:column}.ho{order:2;width:100%;box-sizing:border-box;font-family:Tajawal,Cairo,system-ui,-apple-system,"Segoe UI",Tahoma,sans-serif;direction:rtl;max-width:440px;margin:0 auto;padding:0 20px 48px;color:#10264a;line-height:1.7}.ho *{box-sizing:border-box}.ho h2{font-size:21px;margin:26px 0 10px}.ho ol{list-style:none;margin:0;padding:0}.ho li{display:flex;gap:14px;padding:14px 0;border-bottom:1px solid #cfdcee}.ho li>b{flex:none;width:36px;height:36px;border-radius:50%;background:#1666d8;color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px}.ho h3{margin:3px 0 2px;font-size:17.5px}.ho p{margin:0;font-size:16px;color:#33496c}.ho a{display:flex;align-items:center;justify-content:center;min-height:54px;margin-top:10px;border-radius:16px;background:#fff;border:1.5px solid #b9cae2;color:#0b3b8c;font-weight:800;font-size:18px;text-decoration:none}.ho a.w{background:#e6f6ee;border-color:#9fd6ba;color:#0c6b41}.ho :focus-visible{outline:3px solid #f2a93b;outline-offset:2px}</style>'
            . '<main class="ho"><h2>كيف تطلب من الخط الساخن</h2><ol>'
            . $i(1, 'اضغط زر المكالمة', 'المكالمة من المتصفح. اسمح بالميكروفون لما يسألك.')
            . $i(2, 'يرد عليك المساعد الآلي', 'قل طلبك بكلامك، مثل: «أبغى غسيل مكيفين سبليت في العوالي». ولو طلب منك رقم، اضغطه أو قله بصوتك.')
            . $i(3, 'اعرف السعر وثبّت الموعد', 'الغسيل والتركيب والنقل سعرهم يوصلك في المكالمة. الأعطال تحتاج كشف، والفني يوضح لك السعر قبل الشغل.')
            . $i(4, 'حدّد موقعك', 'يوصلك رابط على الواتساب، اضغطه ويتحدد موقعك، ونكمل معك هناك.')
            . $i(5, 'تبي شخص من الفريق؟', 'قل «أبغى أكلم موظف» ونوصلك، أو نسجل رقمك ونتصل بك.')
            . '</ol><h2>تفضّل تتصل أو تكتب؟</h2>' . implode('', array_map(function ($n) { return '<a href="tel:+966' . substr($n, 1) . '" dir="ltr">' . $n . '</a>'; }, $P)) . '<a class="w" href="https://oxygen11.com/wa">واتساب</a><p style="margin-top:16px">المكيفات وغرف التبريد والتجميد في مكة وجدة. المكالمة مسجلة لجودة الخدمة.</p></main>';
    }

    /** مرة واحدة: اللينك في البروفايلات اللي الربط يسمح بيها */
    static function profiles() {
        if (get_option('mwc_hot_v') === '1' || !class_exists('MWC_Social') || !self::ok()) return; update_option('mwc_hot_v', '1', false); $old = (array) get_option('mwc_hot_old', []); $L = []; $C = MWC_Social::chans(); $save = false;
        foreach ($C as $i => $c) { $p = (string) ($c['p'] ?? ''); $nm = mb_substr((string) ($c['name'] ?? ''), 0, 30); try {
            if ($p === 'facebook') {
                $g = MWC_Social::gc($c, (string) $c['ext']); $t = $c['auth']['token'] ?? ''; $r = MWC_Social::http('GET', $g . '?' . http_build_query(['fields' => 'website,about,phone', 'access_token' => $t]), ['timeout' => 20]); $old[$c['id']] = $old[$c['id']] ?? array_intersect_key($r, array_flip(['website', 'about', 'phone']));
                if (strpos((string) ($r['website'] ?? ''), self::URL) === false) MWC_Social::http('POST', $g, ['timeout' => 20, 'body' => ['website' => self::link('facebook'), 'access_token' => $t]]); $L[] = "فيسبوك $nm: تمام";
            } elseif ($p === 'youtube') {
                if (($c['auth']['exp'] ?? 0) < time()) { $a = MWC_Social::apps()['google'] ?? []; $t = MWC_Social::g_token(['client_id' => $a['id'], 'client_secret' => $a['secret'], 'refresh_token' => $c['auth']['refresh'] ?? '', 'grant_type' => 'refresh_token']); $C[$i]['auth']['token'] = $c['auth']['token'] = $t['access_token']; $C[$i]['auth']['exp'] = time() + (int) ($t['expires_in'] ?? 3600) - 120; $save = true; }
                $h = ['Authorization' => 'Bearer ' . $c['auth']['token'], 'Content-Type' => 'application/json']; $r = MWC_Social::http('GET', 'https://www.googleapis.com/youtube/v3/channels?part=brandingSettings&mine=true', ['timeout' => 20, 'headers' => $h]); $x = $r['items'][0] ?? null; if (!$x) throw new Exception('القناة ما رجعتش'); $b = $x['brandingSettings']['channel'] ?? []; $d = (string) ($b['description'] ?? '');
                if (strpos($d, self::URL) === false) { $old[$c['id']] = ['description' => $d]; $b['description'] = mb_substr(self::LINE . self::link('youtube') . "\nاضغط الرابط وكلّم المساعد الآلي: يعرف طلبك ويعطيك السعر ويحجز لك. مكة وجدة." . ($d !== '' ? "\n\n" . $d : ''), 0, 950); MWC_Social::http('PUT', 'https://www.googleapis.com/youtube/v3/channels?part=brandingSettings', ['timeout' => 20, 'headers' => $h, 'body' => wp_json_encode(['id' => $x['id'], 'brandingSettings' => ['channel' => $b]], JSON_UNESCAPED_UNICODE)]); } $L[] = "يوتيوب $nm: تمام";
            } else $L[] = (MWC_Social::P[$p] ?? $p) . " $nm: بالإيد";
        } catch (\Throwable $e) { $L[] = (MWC_Social::P[$p] ?? $p) . " $nm: " . mb_substr(preg_replace('/[A-Za-z0-9_\-]{30,}/', '#', $e->getMessage()), 0, 140); } }
        update_option('mwc_hot_old', $old, false); if ($save) { $N = MWC_Social::chans(); foreach ($N as $k => $n) foreach ($C as $c) if ($n['id'] === $c['id'] && ($c['p'] ?? '') === 'youtube') $N[$k]['auth'] = $c['auth']; MWC_Social::put_chans($N); } update_option('mwc_hot_log', $L, false); error_log('[mwc-hot] ' . implode(' | ', $L));
    }
}
add_action('mwc_tick', ['MWC_Hot', 'profiles'], 99);
