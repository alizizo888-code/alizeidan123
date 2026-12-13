<?php
if (!defined('ABSPATH')) { exit; }

/**
 * «زوار الإعلانات» (owner, 2026-12-03): the visitors of the isolated paid-ad pages — /ac/ (AC) and /cold/ (cold & freezer rooms) —
 * kept for good (unlike Mutqan_Presence's 15 minutes), with where they came from (ad / campaign / keyword / article / Blogger / search),
 * roughly where they are (city only — the IP is looked up once and never stored), their device, and what they did
 * (WhatsApp, call, order). Staff read a report per page; the owner enters the day's ad spend and the Google Ads conversion tag ids.
 *
 * Public endpoints (no login, nothing personal is accepted): POST /adv (visit / event beacon), GET /gads (the tag ids the page needs).
 */
final class Mutqan_AdVisits {
    const LOG = 'mutqan_adv_log';      // [ "sid:land" => visit ]  newest kept, capped
    const DAYS = 'mutqan_adv_days';    // [ land => [ Y-m-d => counters ] ]  90 days
    const CFG = 'mutqan_adv_cfg';      // Google tag + conversion labels
    const SPEND = 'mutqan_adv_spend';  // [ land => [ Y-m-d => [cost, clicks, impr] ] ]
    const CAP = 4000;
    const LANDS = ['ac' => 'المكيفات', 'cold' => 'غرف التبريد والتجميد'];
    const EVENTS = ['wa', 'call', 'order', 'ai'];
    const STAFF = ['owner', 'operations', 'supervisor'];

    public static function boot() {
        add_action('rest_api_init', function () {
            register_rest_route('mutqan/v1', '/adv', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => function ($req) {
                try { self::record(json_decode((string) $req->get_body(), true)); } catch (Throwable $e) { /* a beacon never fails loudly */ }
                return self::cors(new WP_REST_Response(['ok' => true], 200));
            }]);
            register_rest_route('mutqan/v1', '/gads', ['methods' => 'GET', 'permission_callback' => '__return_true', 'callback' => function () {
                $c = self::cfg();
                return self::cors(new WP_REST_Response(['tag' => $c['tag'], 'labels' => $c['labels']], 200));
            }]);
        });
    }

    private static function cors($r) { $r->header('Access-Control-Allow-Origin', '*'); return $r; }
    private static function clean($s, $n = 80) { return mb_substr(trim(wp_strip_all_tags((string) $s)), 0, $n); }
    private static function land($s) { $s = strtolower((string) $s); return isset(self::LANDS[$s]) ? $s : ''; }

    public static function cfg() {
        $c = get_option(self::CFG, []); if (!is_array($c)) { $c = []; }
        $l = isset($c['labels']) && is_array($c['labels']) ? $c['labels'] : [];
        return ['tag' => (string) ($c['tag'] ?? ''), 'labels' => ['wa' => (string) ($l['wa'] ?? ''), 'call' => (string) ($l['call'] ?? ''), 'order' => (string) ($l['order'] ?? '')]];
    }

    /**
     * City / country of a visitor, looked up once per address a day, the address itself is never kept.
     * (owner 2026-12-12) Saudi mobile networks leave the country through gateways in Jeddah/Riyadh, so an IP city on a
     * mobile line is only the operator's gateway: it is shown as the region, marked «تقريبي». Data-centre / proxy addresses
     * (ad reviewers, link previewers, crawlers that hide their name — the «San Francisco» visits) are flagged and left out.
     * @return array [city, country, flag]  flag: '' | 'approx' | 'bot'
     */
    private static function geo() {
        $ip = (string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ($_SERVER['REMOTE_ADDR'] ?? '')));
        $ip = trim(explode(',', $ip)[0]);
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) { return ['', '']; }
        $k = 'mq_geo2_' . md5($ip . wp_salt());
        $hit = get_transient($k);
        if (is_array($hit)) { return $hit; }
        $out = ['', '', ''];
        if (!(defined('MUTQAN_TESTING') && MUTQAN_TESTING)) {
            $r = wp_remote_get('http://ip-api.com/json/' . rawurlencode($ip) . '?fields=status,country,countryCode,city,regionName,mobile,proxy,hosting&lang=ar', ['timeout' => 1.5]);
            if (!is_wp_error($r)) { $j = json_decode((string) wp_remote_retrieve_body($r), true); if (is_array($j) && ($j['status'] ?? '') === 'success') { $out = self::geo_from($j); } }
        }
        set_transient($k, $out, DAY_IN_SECONDS);
        return $out;
    }

    /** ip-api answer → [city, country, flag]. Public for the tests. */
    public static function geo_from($j) {
        $country = self::clean($j['country'] ?? '', 40);
        if (!empty($j['hosting']) || !empty($j['proxy'])) { return [self::clean($j['city'] ?? '', 40), $country, 'bot']; }
        $city = self::clean(($j['city'] ?? '') ?: ($j['regionName'] ?? ''), 40);
        if (!empty($j['mobile']) && strtoupper((string) ($j['countryCode'] ?? '')) === 'SA') {
            $reg = self::clean($j['regionName'] ?? '', 40);
            return [$reg !== '' ? $reg : $city, $country, 'approx'];
        }
        return [$city, $country, ''];
    }

    /**
     * The browser says more than its user-agent: an iPad reports itself as a Mac («desktop») but has a touch screen,
     * and the site blocks real computers — so a «desktop» with touch is a tablet/phone.
     */
    public static function device($ua, $touch = 0, $sw = 0) {
        $ua = strtolower($ua); $touch = (int) $touch; $sw = (int) $sw;
        if (preg_match('#(ipad|tablet)#', $ua)) { return 'tablet'; }
        if (preg_match('#(mobile|android|iphone)#', $ua)) { return 'mobile'; }
        if ($touch > 1) { return ($sw && $sw < 600) ? 'mobile' : 'tablet'; }
        return 'desktop';
    }

    /** Neighbourhood + city from the coordinates the visitor's browser already shares (never asked for here). Free OSM lookup, cached. */
    private static function area($lat, $lng) {
        $lat = round((float) $lat, 3); $lng = round((float) $lng, 3);
        if ($lat < 16 || $lat > 33 || $lng < 34 || $lng > 56) { return ['', '']; }   // Saudi Arabia only
        $k = 'mq_area_' . md5($lat . ',' . $lng);
        $hit = get_transient($k); if (is_array($hit)) { return $hit; }
        $out = ['', ''];
        if (!(defined('MUTQAN_TESTING') && MUTQAN_TESTING)) {
            $r = wp_remote_get('https://nominatim.openstreetmap.org/reverse?format=jsonv2&zoom=16&accept-language=ar&lat=' . $lat . '&lon=' . $lng,
                ['timeout' => 2.5, 'headers' => ['User-Agent' => 'oxygen11.com visitor report (owner)']]);
            if (!is_wp_error($r)) { $j = json_decode((string) wp_remote_retrieve_body($r), true); $a = is_array($j) ? (array) ($j['address'] ?? []) : [];
                $out = [self::clean($a['suburb'] ?? ($a['neighbourhood'] ?? ($a['quarter'] ?? ($a['city_district'] ?? ''))), 50), self::clean($a['city'] ?? ($a['town'] ?? ($a['state'] ?? '')), 40)]; }
        }
        set_transient($k, $out, 30 * DAY_IN_SECONDS);
        return $out;
    }

    /** Where the visitor came from, as a short channel + the detail that matters (campaign, keyword, referrer host). */
    public static function channel($ref, $q) {
        parse_str(ltrim((string) $q, '?'), $p);
        $ref = strtolower((string) $ref);
        $host = (string) wp_parse_url($ref, PHP_URL_HOST);
        if (!empty($p['gclid']) || !empty($p['gbraid']) || !empty($p['wbraid']) || (strtolower((string) ($p['utm_source'] ?? '')) === 'google' && preg_match('/cpc|ppc|paid/i', (string) ($p['utm_medium'] ?? '')))) { return 'ad'; }
        if (strtolower((string) ($p['utm_source'] ?? '')) === 'article') { $m = strtolower((string) ($p['utm_medium'] ?? '')); return $m === 'blogger' ? 'blogger' : ($m === 'wp' ? 'wordpress' : 'article'); }
        if (!empty($p['utm_source'])) { return 'campaign'; }
        if ($ref === '') { return 'direct'; }
        if (preg_match('#(blogspot\.|blogger\.|//blog(-[a-z]+)?\.oxygen11\.com)#', $ref)) { return 'blogger'; }
        if (preg_match('#(google\.|bing\.|duckduckgo|yahoo\.)#', $host)) { return 'search'; }
        if (preg_match('#(wa\.me|whatsapp)#', $host)) { return 'whatsapp'; }
        if (preg_match('#(tiktok|facebook|instagram|snapchat|t\.co|twitter|x\.com|youtube|haraj)#', $host)) { return 'social'; }
        if (strpos($host, 'oxygen11.com') !== false) { return 'article'; }
        return 'other';
    }

    public static function record($in) {
        if (!is_array($in)) { return; }
        $land = self::land($in['land'] ?? ''); if ($land === '') { return; }
        $sid = substr(preg_replace('/[^a-z0-9]/i', '', (string) ($in['sid'] ?? '')), 0, 24); if (strlen($sid) < 8) { return; }
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        if (preg_match('#(bot|crawl|spider|slurp|lighthouse|headless|google-read|adsbot)#i', $ua)) { return; }
        $type = (string) ($in['type'] ?? 'visit'); if ($type !== 'visit' && $type !== 'loc' && !in_array($type, self::EVENTS, true)) { return; }
        $now = time(); $day = wp_date('Y-m-d');
        $log = get_option(self::LOG, []); if (!is_array($log)) { $log = []; }
        $k = $sid . ':' . $land;
        $v = $log[$k] ?? null;
        $new = !$v;
        if ($new) {
            parse_str(ltrim((string) ($in['q'] ?? ''), '?'), $q);
            [$city, $country, $flag] = self::geo() + ['', '', ''];
            $v = [
                'id' => $sid, 'land' => $land, 'at' => $now, 'last' => $now, 'day' => $day,
                'ch' => self::channel($in['ref'] ?? '', $in['q'] ?? ''), 'camp' => self::clean($q['utm_campaign'] ?? '', 60), 'kw' => self::clean($q['utm_term'] ?? '', 60),
                'ad' => !empty($q['gclid']) || !empty($q['gbraid']) || !empty($q['wbraid']),
                'ref' => self::clean((string) wp_parse_url((string) ($in['ref'] ?? ''), PHP_URL_HOST), 50), 'refp' => self::clean((string) wp_parse_url((string) ($in['ref'] ?? ''), PHP_URL_PATH), 90),
                'city' => $city, 'country' => $country, 'tz' => self::clean($in['tz'] ?? '', 40), 'lang' => self::clean($in['lang'] ?? '', 12),
                'approx' => $flag === 'approx', 'bot' => $flag === 'bot', 'area' => '',
                'dev' => self::device($ua, $in['touch'] ?? 0, $in['sw'] ?? 0), 'ev' => ['wa' => 0, 'call' => 0, 'order' => 0, 'ai' => 0], 'pages' => 1, 'new' => empty($in['returning']),
            ];
        }
        $v['last'] = $now;
        if (isset($in['lat'], $in['lng']) && empty($v['area'])) {
            [$area, $acity] = self::area($in['lat'], $in['lng']);
            if ($area !== '' || $acity !== '') { $v['area'] = $area; if ($acity !== '') { $v['city'] = $acity; } $v['approx'] = false; }
        }
        if ($type === 'loc') { $log[$k] = $v; update_option(self::LOG, $log, false); return; }
        if ($type !== 'visit') { $v['ev'][$type] = (int) ($v['ev'][$type] ?? 0) + 1; }
        $log[$k] = $v;
        if (count($log) > self::CAP) { uasort($log, function ($a, $b) { return $b['last'] <=> $a['last']; }); $log = array_slice($log, 0, self::CAP, true); }
        update_option(self::LOG, $log, false);

        $d = get_option(self::DAYS, []); if (!is_array($d)) { $d = []; }
        $c = $d[$land][$day] ?? ['v' => 0, 'wa' => 0, 'call' => 0, 'order' => 0, 'ai' => 0, 'ad' => 0];
        if ($new && empty($v['bot'])) { $c['v']++; if ($v['ch'] === 'ad') { $c['ad']++; } }
        if ($type !== 'visit') { $c[$type] = (int) ($c[$type] ?? 0) + 1; }
        $d[$land][$day] = $c;
        if (count($d[$land]) > 90) { ksort($d[$land]); $d[$land] = array_slice($d[$land], -90, null, true); }
        update_option(self::DAYS, $d, false);
    }

    private static function tally(&$arr, $key) { $key = $key === '' ? '—' : $key; $arr[$key] = ($arr[$key] ?? 0) + 1; }
    private static function top($arr, $n = 12) { arsort($arr); $o = []; foreach (array_slice($arr, 0, $n, true) as $k => $c) { $o[] = ['k' => (string) $k, 'n' => $c]; } return $o; }

    public static function report($land, $days = 7) {
        $land = self::land($land) ?: 'ac'; $days = max(1, min(90, (int) $days));
        $from = strtotime('-' . ($days - 1) . ' days', strtotime(wp_date('Y-m-d') . ' 00:00:00'));
        $log = get_option(self::LOG, []); if (!is_array($log)) { $log = []; }
        $all = array_values(array_filter($log, function ($v) use ($land, $from) { return $v['land'] === $land && (int) $v['at'] >= $from; }));
        $rows = array_values(array_filter($all, function ($v) { return empty($v['bot']); }));
        $bots = count($all) - count($rows);
        usort($rows, function ($a, $b) { return $b['last'] <=> $a['last']; });
        $ch = $camp = $kw = $city = $dev = $ref = []; $tot = ['wa' => 0, 'call' => 0, 'order' => 0, 'ai' => 0, 'engaged' => 0];
        foreach ($rows as $v) {
            self::tally($ch, $v['ch']); if ($v['camp'] !== '') { self::tally($camp, $v['camp']); } if ($v['kw'] !== '') { self::tally($kw, $v['kw']); }
            $place = !empty($v['area']) ? $v['area'] . '، ' . $v['city'] : trim($v['city'] . ($v['city'] ? '' : ($v['country'] ?? '')));
            if (!empty($v['approx'])) { $place .= ' (تقريبي — شبكة الجوال)'; }
            self::tally($city, $place); self::tally($dev, $v['dev']);
            if ($v['ref'] !== '') { self::tally($ref, $v['ref'] . $v['refp']); }
            $any = 0; foreach (['wa', 'call', 'order', 'ai'] as $e) { $tot[$e] += (int) $v['ev'][$e]; $any += (int) $v['ev'][$e]; }
            if ($any) { $tot['engaged']++; }
        }
        $dd = get_option(self::DAYS, []); $series = [];
        for ($i = $days - 1; $i >= 0; $i--) { $d = wp_date('Y-m-d', strtotime('-' . $i . ' days')); $series[] = ['day' => $d] + ($dd[$land][$d] ?? ['v' => 0, 'wa' => 0, 'call' => 0, 'order' => 0, 'ai' => 0, 'ad' => 0]); }
        $sp = get_option(self::SPEND, []); $cost = 0; $clicks = 0; $impr = 0; $spend = [];
        foreach ($series as $s) { $x = $sp[$land][$s['day']] ?? null; if ($x) { $cost += (float) $x['cost']; $clicks += (int) $x['clicks']; $impr += (int) $x['impr']; $spend[] = ['day' => $s['day']] + $x; } }
        $leads = $tot['wa'] + $tot['call'] + $tot['order'];
        $last = array_map(function ($v) { unset($v['id']); return $v; }, array_slice($rows, 0, 80));
        return [
            'land' => $land, 'label' => self::LANDS[$land], 'days' => $days, 'visits' => count($rows), 'events' => $tot,
            'by_channel' => self::top($ch), 'campaigns' => self::top($camp), 'keywords' => self::top($kw), 'places' => self::top($city, 15), 'devices' => self::top($dev), 'referrers' => self::top($ref, 15),
            'series' => $series, 'last' => $last, 'ads_visits' => count(array_filter($rows, function ($v) { return $v['ch'] === 'ad'; })),
            'spend' => ['cost' => round($cost, 2), 'clicks' => $clicks, 'impr' => $impr, 'rows' => $spend, 'cpl' => $leads ? round($cost / $leads, 2) : null, 'cpc' => $clicks ? round($cost / $clicks, 2) : null],
            'bots' => $bots, 'precise' => count(array_filter($rows, function ($v) { return !empty($v['area']); })), 'updated' => time(), 'conv_rate' => count($rows) ? round(100 * $leads / max(1, count($rows)), 1) : 0, 'cfg' => self::cfg(),
        ];
    }

    /** Staff operations: adv_report · adv_spend · adv_cfg (owner). */
    public static function op($op, $in, $p) {
        $role = (string) ($p['role'] ?? '');
        if (!in_array($role, self::STAFF, true)) { throw new Mutqan_Error('forbidden', 'للإدارة والعمليات فقط.', 403); }
        if ($op === 'adv_report') { return self::report($in['land'] ?? 'ac', $in['days'] ?? 7); }
        if ($op === 'adv_spend') {
            $land = self::land($in['land'] ?? ''); $day = (string) ($in['day'] ?? '');
            if ($land === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) { throw new Mutqan_Error('bad_input', 'اختر الصفحة واليوم.', 400); }
            $all = get_option(self::SPEND, []); if (!is_array($all)) { $all = []; }
            $all[$land][$day] = ['cost' => max(0, round((float) ($in['cost'] ?? 0), 2)), 'clicks' => max(0, (int) ($in['clicks'] ?? 0)), 'impr' => max(0, (int) ($in['impr'] ?? 0))];
            update_option(self::SPEND, $all, false);
            return ['ok' => true, 'saved' => $all[$land][$day]];
        }
        if ($op === 'adv_cfg') {
            if ($role !== 'owner') { throw new Mutqan_Error('forbidden', 'للمالك فقط.', 403); }
            if (array_key_exists('tag', $in)) {
                $tag = strtoupper(trim((string) $in['tag']));
                if ($tag !== '' && !preg_match('/^(AW|G)-[A-Z0-9]{6,20}$/', $tag)) { throw new Mutqan_Error('bad_input', 'معرّف الوسم يبدأ بـ AW- ثم أرقام (مثال AW-123456789).', 400); }
                $labels = []; foreach (['wa', 'call', 'order'] as $e) { $x = trim((string) ($in['labels'][$e] ?? '')); if ($x !== '' && !preg_match('/^[A-Za-z0-9_-]{6,40}$/', $x)) { throw new Mutqan_Error('bad_input', 'تسمية التحويل غير صحيحة: ' . $e, 400); } $labels[$e] = $x; }
                update_option(self::CFG, ['tag' => $tag, 'labels' => $labels], false);
            }
            return ['ok' => true, 'cfg' => self::cfg()];
        }
        throw new Mutqan_Error('bad_op', 'عملية غير معروفة.', 400);
    }
}
Mutqan_AdVisits::boot();
