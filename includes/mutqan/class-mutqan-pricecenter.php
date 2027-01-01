<?php
if (!defined('ABSPATH')) { exit; }

/**
 * «أسعار الخدمات» — one owner page for every customer price (owner, 2026-12-22).
 *
 * Writes into the places the system already reads, so the site, the order page, the AI assistant and the WhatsApp bot
 * all follow it at once:
 *   - pricing/ac_calc (Mutqan_Store): AC wash table 1–5, install / move / remove ladders, VAT, max discount.
 *   - Mutqan_Sales policy: the haggling cap (same max discount).
 *   - Mutqan_Kit «بيانات الخدمة»: the repair / fault price list (from–to), shown to customers and given to the bot.
 * Shortcode [oxygen_price_table] prints the customer price table with VAT and a «tax invoice» request link.
 */
final class Mutqan_PriceCenter {
    const SLUG = 'oxygen-prices';
    const WASH = ['split1' => 'مكيف واحد', 'split2' => 'مكيفين', 'split3' => '3 مكيفات', 'split4' => '4 مكيفات', 'split5' => '5 مكيفات'];
    const INST = ['inst1' => 'مكيف واحد', 'inst2' => 'مكيفين', 'inst3' => '3 مكيفات', 'inst4' => '4 مكيفات'];
    // faults the owner asked for (2026-12-22): added to the repair list once, unpriced until he sets a price
    const FAULTS = [
        ['id' => 'f_pressure', 'label' => 'ضبط ضغوط المكيف', 'words' => ['ضبط ضغوط', 'ضبط الضغط', 'ضغوط']],
        ['id' => 'f_ice', 'label' => 'عطل: المكيف بيعمل تلج', 'words' => ['يعمل تلج', 'بيعمل تلج', 'يثلج', 'تلج', 'ثلج']],
        ['id' => 'f_leak', 'label' => 'عطل: المكيف بينزل مية', 'words' => ['ينزل مية', 'بينزل مية', 'ينقط', 'تنقيط', 'يسرب ماء', 'ينزل ماء']],
        ['id' => 'f_noise', 'label' => 'عطل: المكيف بيعمل صوت عالي', 'words' => ['صوت عالي', 'صوت مزعج', 'ازعاج', 'يطقطق']],
        ['id' => 'f_airflow', 'label' => 'عطل: المروحة مش بتطلع هوا', 'words' => ['ما يطلع هوا', 'مش بيطلع هوا', 'الهوا ضعيف', 'دفع الهواء', 'ما فيه هوا']],
        ['id' => 'f_shock', 'label' => 'عطل: المكيف بيكهرب', 'words' => ['يكهرب', 'بيكهرب', 'كهربا في المكيف']],
        ['id' => 'f_dead', 'label' => 'عطل: المكيف مش شغال خالص (كهرباء)', 'words' => ['مش شغال', 'ما يشتغل', 'ميت', 'ما يشغل', 'طافي']],
    ];

    public static function boot() {
        add_action('admin_menu', function () {
            add_menu_page('خدمات وأسعار المكيفات', '❄️ خدمات وأسعار المكيفات', 'manage_options', self::SLUG, [__CLASS__, 'page'], 'dashicons-money-alt', 3);
        }, 30);
        add_shortcode('oxygen_price_table', [__CLASS__, 'shortcode']);
        add_action('init', [__CLASS__, 'ensure_page'], 40);
        // the owner's own system (desk «الأسعار الآلية» page) — rules in, every quantity worked out here
        add_action('rest_api_init', function () {
            register_rest_route('mutqan/v1', '/prices', ['methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => [__CLASS__, 'rest']]);
        });
    }

    private static function r5($x) { return (float) (round($x / 5) * 5); }
    /** price for unit q from a rule: first-unit price + pct of it for each extra unit */
    public static function at($base, $pct, $q) { return self::r5($base * (1 + (max(1, (int) $q) - 1) * $pct / 100)); }

    public static function rest($req) {
        try {
            $p = class_exists('Mutqan_Auth') ? Mutqan_Auth::principal($req) : [];
            if (!in_array((string) ($p['role'] ?? ''), ['owner', 'operations'], true)) { return new WP_REST_Response(['error' => ['code' => 'forbidden', 'message' => 'للمالك ومشرف العمليات بس — سجّل دخول الديسك الأول.']], 403); }
            $in = (array) $req->get_json_params(); $op = (string) ($in['op'] ?? 'get');
            $msg = '';
            if ($op === 'apply') {
                $R = (array) ($in['rules'] ?? []); $f = [];
                $num = function ($a, $k) { return isset($a[$k]) && is_numeric($a[$k]) ? max(0, (float) $a[$k]) : null; };
                foreach (['wash' => ['split', 5, 'splitExtra'], 'win' => ['win', 3, 'winExtra'], 'inst' => ['inst', 4, 'instExtra']] as $svc => $cfg) {
                    $r = (array) ($R[$svc] ?? []); $b = $num($r, 'base'); $pc = $num($r, 'pct');
                    if (!$b || $pc === null) { continue; }
                    for ($q = 1; $q <= $cfg[1]; $q++) { $f[$cfg[0] . $q] = self::at($b, $pc, $q); }
                    $f[$cfg[2]] = self::r5($b * $pc / 100);
                }
                foreach (['movePct', 'removeUnit', 'maxDiscountPct', 'vatPct', 'other1', 'visitFee', 'innerOff1', 'innerOff2', 'innerOff3', 'w1', 'w2', 'w3'] as $k) { $v = $num($R, $k); if ($v !== null) { $f[$k] = $v; } }
                $pipe = $num($R, 'pipe');
                if (!empty($in['delFaults'])) { $f['del_items'] = array_map('strval', (array) $in['delFaults']); }
                foreach ((array) ($in['faults'] ?? []) as $i => $x) {
                    $x = (array) $x;
                    if (empty($x['id'])) { if (trim((string) ($x['label'] ?? '')) !== '') { $f['new_items'][] = $x; } continue; }   // new fault rows (hand-added or auto-generated)
                    $f['p_id'][$i] = (string) $x['id']; $f['p_label'][$i] = (string) ($x['label'] ?? '');
                    $f['p_from'][$i] = (string) ($x['from'] ?? ''); $f['p_to'][$i] = (string) ($x['to'] ?? ''); if (!empty($x['noPrice'])) { $f['p_np'][$i] = 1; }
                }
                $msg = self::save($f);
                $row = self::row(); $row['priceRules'] = array_merge((array) ($row['priceRules'] ?? []), array_filter($R, function ($x) { return $x !== null && $x !== ''; }));   // a rule not touched this time is kept
                // hand-set prices from the preview table: {wash:{q:price}, inst:{q:price}, win:{q:price}} (full map each save; a missing count goes back to the rule)
                if (isset($in['overrides']) && is_array($in['overrides'])) {
                    $OV = []; $PR = (array) ($row['priceRules'] ?? []);
                    foreach (['wash' => ['split', 10, 5], 'inst' => ['inst', 10, 4], 'win' => ['win', 3, 3]] as $svc => $c) {
                        $set = (array) ($in['overrides'][$svc] ?? []); $old = (array) (($row['priceOverrides'] ?? [])[$svc] ?? []);
                        $rule = (array) ($PR[$svc] ?? []); $rb = (float) ($rule['base'] ?? 0); $rp = (float) ($rule['pct'] ?? 0);
                        for ($q = 1; $q <= $c[1]; $q++) {
                            $k = $c[0] . $q; $v = isset($set[$q]) && is_numeric($set[$q]) ? max(0, (float) $set[$q]) : null;
                            if ($v !== null && $v > 0) { $row[$k] = $v; $OV[$svc][$q] = $v; }
                            elseif (isset($old[$q])) { $row[$k] = $q > $c[2] ? 0 : ($rb > 0 ? self::at($rb, $rp, $q) : ($row[$k] ?? 0)); }   // released: back to the rule
                        }
                    }
                    $row['priceOverrides'] = $OV;
                    if (!empty($row['inst1'])) { $ip = (array) ($row['installPrices'] ?? []); $ip['تركيب مكيف'] = (float) $row['inst1']; $ip['فك ونقل وتركيب'] = (float) round($row['inst1'] * (1 + (float) ($row['movePct'] ?? 0) / 100)); $row['installPrices'] = $ip; }
                }
                // per AC type (2026-12-23): wash price per unit, and a % on the repair list for that type (split = the table itself)
                foreach (['typeWash' => [0, 5000], 'typeFix' => [-90, 500]] as $tk => $lim) {
                    if (!isset($in[$tk]) || !is_array($in[$tk])) { continue; }
                    $m = [];
                    foreach ($in[$tk] as $t => $v) { $t = mb_substr(trim((string) $t), 0, 30); if ($t === '' || !is_numeric($v)) { continue; } $v = max($lim[0], min($lim[1], (float) $v)); if ($v != 0) { $m[$t] = $v; } }
                    $row[$tk] = $m;
                }
                // per type by count (owner, 2026-12-23): typeOv {type:{q:price}} hand-set totals; typeFaults {type:{faultId:[from,to]}} repair prices for that type
                if (isset($in['typeOv']) && is_array($in['typeOv'])) {
                    $m = [];
                    foreach ($in['typeOv'] as $t => $qs) { $t = mb_substr(trim((string) $t), 0, 30); if ($t === '' || !is_array($qs)) { continue; } foreach ($qs as $q => $v) { $q = (int) $q; if ($q >= 1 && $q <= 10 && is_numeric($v) && $v > 0) { $m[$t][$q] = min(50000, (float) $v); } } }
                    $row['typeOv'] = $m;
                }
                if (isset($in['typeFaults']) && is_array($in['typeFaults'])) {
                    $m = [];
                    foreach ($in['typeFaults'] as $t => $fs) { $t = mb_substr(trim((string) $t), 0, 30); if ($t === '' || !is_array($fs)) { continue; } foreach ($fs as $fid => $v) { $fid = substr(preg_replace('/[^A-Za-z0-9_-]/', '', (string) $fid), 0, 40); $v = array_values((array) $v); $a = (int) ($v[0] ?? 0); $b = (int) ($v[1] ?? 0); if ($a <= 0 && $b > 0) { $a = $b; } if ($fid !== '' && $a > 0) { $m[$t][$fid] = [min(50000, $a), min(50000, max($a, $b))]; } } }
                    $row['typeFaults'] = $m;
                }
                if ($pipe !== null) { $ip = (array) ($row['installPrices'] ?? []); $ip['تأسيس مواسير نحاس'] = $pipe; $row['installPrices'] = $ip; }
                Mutqan_Store::upsert('pricing', $row, 'ac_calc', ['groupId' => 'main', 'visibleTo' => 'group', 'writableBy' => 'admins'], self::sys());
                if (!empty($in['publish'])) { $msg .= ' ' . self::publish(); }
            } elseif ($op === 'publish') { $msg = self::publish(); }
            // «العروض» (same ‘offers’ collection the order page and the bot already read): add / edit / delete in one call
            if (in_array($op, ['apply', 'offers'], true) && isset($in['offers']) && is_array($in['offers'])) {
                $n = 0;
                foreach (array_slice($in['offers'], 0, 60) as $o) {
                    $o = (array) $o; $id = (string) ($o['id'] ?? '');
                    if (!empty($o['delete'])) { if ($id !== '') { Mutqan_Store::delete('offers', $id, self::sys()); $n++; } continue; }
                    $d = ['title' => mb_substr((string) ($o['title'] ?? 'عرض'), 0, 90), 'acMode' => in_array(($o['acMode'] ?? ''), ['wash', 'install', 'maintenance'], true) ? $o['acMode'] : 'wash',
                        'acType' => mb_substr((string) ($o['acType'] ?? 'سبليت'), 0, 30), 'qty' => max(1, (int) ($o['qty'] ?? 1)), 'price' => max(0, (float) ($o['price'] ?? 0)),
                        'badge' => mb_substr((string) ($o['badge'] ?? ''), 0, 60), 'warranty' => mb_substr((string) ($o['warranty'] ?? ''), 0, 40), 'active' => !empty($o['active']), 'sort' => (int) ($o['sort'] ?? 0), 'specialtyId' => 'ac',
                        // owner, 2026-12-23: terms shown in the offer popup + a countdown that can renew itself
                        'terms' => mb_substr(trim((string) ($o['terms'] ?? '')), 0, 2000), 'days' => max(0, min(365, (int) ($o['days'] ?? 0))),
                        'startAt' => preg_match('/^\d{4}-\d{2}-\d{2}T/', (string) ($o['startAt'] ?? '')) ? (string) $o['startAt'] : '', 'renew' => !empty($o['renew']),
                        'oldPrice' => max(0, (float) ($o['oldPrice'] ?? 0)),
                        // gift offers (owner, 2026-12-23): buy N + M more at a gift price (free / half / % / fixed), plus free extras
                        'kind' => (($o['kind'] ?? '') === 'gift') ? 'gift' : 'price', 'buyQty' => max(0, min(50, (int) ($o['buyQty'] ?? 0))), 'giftQty' => max(0, min(20, (int) ($o['giftQty'] ?? 0))),
                        'giftMode' => in_array(($o['giftMode'] ?? ''), ['free', 'half', 'pct', 'fixed'], true) ? $o['giftMode'] : 'free', 'giftValue' => max(0, min(5000, (float) ($o['giftValue'] ?? 0))),
                        'giftUnit' => max(0, min(5000, (float) ($o['giftUnit'] ?? 0))), 'giftNormal' => max(0, min(5000, (float) ($o['giftNormal'] ?? 0))),
                        'extras' => array_values(array_slice(array_filter(array_map(function ($x) { return mb_substr(trim((string) $x), 0, 80); }, (array) ($o['extras'] ?? []))), 0, 12))];
                    if (isset($o['image']) && (string) $o['image'] === '' || (isset($o['image']) && preg_match('#^https://[^\s"<>]+$#', (string) $o['image']))) { $d['image'] = (string) $o['image']; }   // picked from the media library
                    // no twins: a new offer identical to one that exists (double press / saved twice) updates it instead of adding another
                    if ($id === '') { if (!isset($exist)) { $exist = []; try { foreach ((array) Mutqan_Store::select('offers', [], ['limit' => 100], $p, false) as $eo) { if (empty($eo['deleted']) && !empty($eo['id'])) { $exist[] = $eo; } } } catch (Throwable $e) {} }
                        foreach ($exist as $eo) { if (trim((string) ($eo['title'] ?? '')) === trim($d['title']) && (float) ($eo['price'] ?? 0) == $d['price'] && (int) ($eo['qty'] ?? 1) === $d['qty'] && ($eo['acMode'] ?? 'wash') === $d['acMode']) { $id = (string) $eo['id']; break; } } }
                    if ($id !== '') { Mutqan_Store::update('offers', $id, $d, self::sys()); } else { Mutqan_Store::insert('offers', $d + ['image' => ''] + (isset($d['image']) ? [] : []), null, ['groupId' => 'main', 'writableBy' => 'admins'], self::sys()); }
                    $n++;
                }
                if ($op === 'offers') { $msg = 'اتحفظت العروض ✅ (' . $n . ')'; if (function_exists('delete_transient')) { delete_transient('mq_hub_cfg'); } }
            }
            $offers = [];
            try { foreach ((array) Mutqan_Store::select('offers', [], ['limit' => 100], $p, false) as $o) { if (empty($o['deleted'])) { $offers[] = ['id' => $o['id'] ?? '', 'title' => $o['title'] ?? '', 'acMode' => $o['acMode'] ?? 'wash', 'acType' => $o['acType'] ?? 'سبليت', 'qty' => (int) ($o['qty'] ?? 1), 'price' => (float) ($o['price'] ?? 0), 'badge' => $o['badge'] ?? '', 'warranty' => $o['warranty'] ?? '', 'active' => ($o['active'] ?? true) !== false, 'sort' => (int) ($o['sort'] ?? 0), 'image' => $o['image'] ?? '', 'terms' => $o['terms'] ?? '', 'days' => (int) ($o['days'] ?? 0), 'startAt' => $o['startAt'] ?? '', 'renew' => !empty($o['renew']), 'oldPrice' => (float) ($o['oldPrice'] ?? 0), 'kind' => $o['kind'] ?? 'price', 'buyQty' => (int) ($o['buyQty'] ?? 0), 'giftQty' => (int) ($o['giftQty'] ?? 0), 'giftMode' => $o['giftMode'] ?? 'free', 'giftValue' => (float) ($o['giftValue'] ?? 0), 'giftUnit' => (float) ($o['giftUnit'] ?? 0), 'giftNormal' => (float) ($o['giftNormal'] ?? 0), 'extras' => array_values((array) ($o['extras'] ?? []))]; } } } catch (Throwable $e) { error_log('[price-center] offers ' . $e->getMessage()); }
            usort($offers, function ($a, $b) { return $a['sort'] <=> $b['sort']; });
            $row = self::row();
            $prev = [];
            for ($q = 1; $q <= 10; $q++) {
                $w = $q <= 3 ? self::n($row, 'split' . $q) : self::wash_split($q, true, $row);
                $wn = $q <= 3 ? self::n($row, 'win' . $q) : (self::n($row, 'win3') > 0 ? self::n($row, 'win3') + ($q - 3) * (self::n($row, 'winExtra') ?: self::n($row, 'win3') / 3) : 0);
                if ($w === null && $q > 3 && self::n($row, 'split3') > 0) { $w = self::n($row, 'split3') + ($q - 3) * (self::n($row, 'split3') / 3); }   // the old rule the app uses when 4/5 are not set
                $prev[] = ['q' => $q, 'win' => (float) round($wn), 'wash' => $w === null ? null : (float) round($w), 'install' => self::install_total('install', $q, $row), 'move' => self::install_total('move', $q, $row), 'remove' => self::install_total('remove', $q, $row)];
            }
            $faults = class_exists('Mutqan_Kit') ? array_values(array_map(function ($x) { return ['id' => $x['id'] ?? '', 'label' => $x['label'] ?? '', 'from' => (int) ($x['from'] ?? 0) + (int) ($x['fit'] ?? 0), 'to' => (int) ($x['to'] ?? 0) + (int) ($x['fit'] ?? 0), 'noPrice' => !empty($x['noPrice'])]; } /* customer price = part + fitting, same as the public table; saving folds it into one number */, (array) Mutqan_Kit::get()['parts'])) : [];
            $res = new WP_REST_Response(['data' => ['msg' => $msg, 'rules' => $row['priceRules'] ?? null, 'row' => $row, 'preview' => $prev, 'faults' => $faults, 'offers' => $offers, 'overrides' => $row['priceOverrides'] ?? new stdClass(), 'publishedAt' => get_option('oxp_published_at', '')]], 200);
        } catch (Throwable $e) {
            error_log('[price-center] rest ' . $e->getMessage());
            $res = new WP_REST_Response(['error' => ['code' => 'server_error', 'message' => 'حصل خطأ في السيرفر.']], 500);
        }
        $res->header('Cache-Control', 'no-store');
        return $res;
    }

    /** Once (owner, 2026-12-22): a public «prices» page with the table, linked in the header menu. */
    public static function ensure_page() {
        if (get_option('oxp_page_v1') || !function_exists('wp_insert_post')) { return; }
        update_option('oxp_page_v1', time(), false);
        $p = get_page_by_path('oxygen-prices', OBJECT, 'page');
        $id = $p ? (int) $p->ID : (int) wp_insert_post(['post_type' => 'page', 'post_status' => 'publish', 'post_name' => 'oxygen-prices',
            'post_title' => 'أسعار خدمات أكسجين — غسيل وتركيب وصيانة المكيفات في مكة وجدة',
            'post_content' => "<!-- wp:paragraph -->\n<p>أسعار أكسجين الرسمية لغسيل وتركيب وصيانة المكيفات في مكة المكرمة وجدة، بالسعر وشامل ضريبة القيمة المضافة.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:shortcode -->\n[oxygen_price_table]\n<!-- /wp:shortcode -->"]);
        if ($id <= 0) { return; }
        update_option('oxp_page_id', $id, false);
        // header menu (block theme navigation): one link, added once
        $navs = get_posts(['post_type' => 'wp_navigation', 'post_status' => 'publish', 'numberposts' => 5]);
        foreach ($navs as $n) {
            if (strpos((string) $n->post_content, 'oxygen-prices') !== false) { continue; }
            $link = '<!-- wp:navigation-link {"label":"الأسعار","type":"page","id":' . $id . ',"url":"' . esc_url_raw(get_permalink($id)) . '","kind":"post-type"} /-->';
            wp_update_post(['ID' => $n->ID, 'post_content' => $link . "\n" . $n->post_content]);
        }
    }

    private static function sys() { return ['kind' => 'user', 'role' => 'owner', 'id' => 'system', 'powers' => ['read', 'write', 'manage']]; }

    public static function row() { return class_exists('Mutqan_Store') ? (Mutqan_Store::get_raw('pricing', 'ac_calc') ?: []) : []; }
    private static function n($row, $k, $d = 0) { return (isset($row[$k]) && is_numeric($row[$k])) ? (float) $row[$k] : (float) $d; }

    /** Install / move / remove price for qty units (0 = not set: «after inspection»). */
    public static function install_total($mode, $qty, $row = null) {
        $row = $row ?? self::row();
        $q = max(1, (int) $qty);
        $t = [1 => self::n($row, 'inst1'), 2 => self::n($row, 'inst2'), 3 => self::n($row, 'inst3'), 4 => self::n($row, 'inst4')];
        if ($t[1] <= 0) { return 0.0; }
        // owner's hand-set price for this exact count (preview table, 2026-12-23)
        if ($mode !== 'remove' && $q > 4 && $q <= 10 && self::n($row, 'inst' . $q) > 0) { $b = self::n($row, 'inst' . $q); if ($mode === 'move') { $b *= 1 + self::n($row, 'movePct', 0) / 100; } return (float) round($b); }
        if ($mode === 'remove') { $u = self::n($row, 'removeUnit'); return $u > 0 ? $u * $q : 0.0; }
        $last = 1; foreach ($t as $i => $v) { if ($v > 0) { $last = $i; } }
        if ($q <= $last) { $base = $t[$q] > 0 ? $t[$q] : $t[1] * $q; }
        else { $ex = self::n($row, 'instExtra'); $base = $t[$last] + ($q - $last) * ($ex > 0 ? $ex : $t[$last] / $last); }
        if ($mode === 'move') { $base *= 1 + self::n($row, 'movePct', 0) / 100; }
        return (float) round($base);
    }

    /** Split wash for qty units when the owner set the 4/5 steps; null = use the old rule. */
    public static function wash_split($qty, $full, $row = null) {
        $row = $row ?? self::row();
        $q = max(1, (int) $qty);
        if ($q > 5 && $q <= 10 && self::n($row, 'split' . $q) > 0) { return self::n($row, 'split' . $q) - ($full ? 0 : self::n($row, 'innerOff3', 40)); }   // hand-set price for this count
        if ($q < 4 || self::n($row, 'split4') <= 0) { return null; }
        $off = $full ? 0 : self::n($row, 'innerOff3', 40);
        if ($q === 4) { return self::n($row, 'split4') - $off; }
        $s5 = self::n($row, 'split5');
        if ($q === 5 && $s5 > 0) { return $s5 - $off; }
        $top = $s5 > 0 ? $s5 : self::n($row, 'split4'); $topQ = $s5 > 0 ? 5 : 4;
        $ex = self::n($row, 'splitExtra');
        return $top + ($q - $topQ) * ($ex > 0 ? $ex : $top / $topQ) - $off;
    }

    private static function ensure_faults() {
        if (!class_exists('Mutqan_Kit')) { return; }
        $k = Mutqan_Kit::get(); $ids = array_column((array) $k['parts'], 'id'); $add = false;
        foreach (self::FAULTS as $f) { if (!in_array($f['id'], $ids, true)) { $k['parts'][] = $f + ['from' => 0, 'to' => 0, 'fit' => 0, 'noPrice' => true]; $add = true; } }
        if ($add) { Mutqan_Kit::set(['parts' => $k['parts']], 'price-center'); }
    }

    public static function page() {
        if (!current_user_can('manage_options')) { return; }
        self::ensure_faults();
        // one price button (owner, 2026-12-23): prices live in ONE page in his own system, not here
        if (empty($_GET['legacy'])) {
            echo '<div class="wrap" dir="rtl"><h1>❄️ خدمات وأسعار المكيفات</h1><p>كل الأسعار والعروض بقت في مكان واحد في الديسك.</p><p><a class="button button-primary button-hero" href="https://desk.oxygen11.com/prices">افتح صفحة الأسعار</a></p></div><script>location.replace("https://desk.oxygen11.com/prices")</script>';
            return;
        }
        $msg = '';
        if (isset($_POST['oxp_nonce']) && wp_verify_nonce($_POST['oxp_nonce'], 'oxp_save')) { $msg = self::save(wp_unslash($_POST)); if (!empty($_POST['oxp_publish'])) { $msg .= ' ' . self::publish(); } }
        elseif (isset($_POST['oxp_pub_nonce']) && wp_verify_nonce($_POST['oxp_pub_nonce'], 'oxp_pub')) { $msg = self::publish(); }
        $r = self::row();
        $v = function ($k, $d = '') use ($r) { return isset($r[$k]) && is_numeric($r[$k]) ? (0 + $r[$k]) : $d; };
        $vat = (float) $v('vatPct', 15);
        echo '<div class="wrap" dir="rtl" style="max-width:980px"><h1>💰 أسعار الخدمات</h1>';
        echo '<p>أي رقم تغيّره هنا يمشي عليه الموقع وصفحة الطلب والمساعد الذكي وبوت الواتساب فورًا. الأسعار من غير ضريبة، والضريبة بتتحسب لوحدها لو العميل طلب فاتورة ضريبية.</p>';
        if ($msg) { echo '<div class="notice notice-success"><p>' . esc_html($msg) . '</p></div>'; }
        echo '<form method="post">'; wp_nonce_field('oxp_save', 'oxp_nonce');
        $in = function ($name, $val, $w = 90) { return '<input type="number" min="0" step="1" name="' . esc_attr($name) . '" value="' . esc_attr($val) . '" style="width:' . (int) $w . 'px">'; };
        $withVat = function ($x) use ($vat) { return is_numeric($x) && $x > 0 ? (int) round($x * (1 + $vat / 100)) . ' ر.س' : '—'; };

        echo '<h2>🧼 غسيل مكيف سبليت (داخلي وخارجي)</h2><table class="widefat striped" style="max-width:640px"><thead><tr><th>العدد</th><th>السعر</th><th>شامل الضريبة</th></tr></thead><tbody>';
        foreach (self::WASH as $k => $lb) { echo '<tr><td>' . esc_html($lb) . '</td><td>' . $in($k, $v($k)) . ' ر.س</td><td>' . esc_html($withVat($v($k))) . '</td></tr>'; }
        echo '<tr><td>كل مكيف زيادة بعد كده</td><td>' . $in('splitExtra', $v('splitExtra')) . ' ر.س</td><td>' . esc_html($withVat($v('splitExtra'))) . '</td></tr>';
        echo '</tbody></table><p class="description">سيب 4 و5 فاضيين لو عايز النظام القديم (ثلث سعر التلاتة لكل مكيف زيادة).</p>';

        echo '<h2>🪟 غسيل شباك وباقي الأنواع</h2><p>شباك: 1 = ' . $in('win1', $v('win1', 60)) . ' · 2 = ' . $in('win2', $v('win2', 100)) . ' · 3 = ' . $in('win3', $v('win3', 150)) . ' · كل زيادة ' . $in('winExtra', $v('winExtra', 50)) . '<br>كاسيت / مخفي / دولابي للوحدة: ' . $in('other1', $v('other1', 180)) . ' ر.س</p>';

        echo '<h2>🔧 تركيب مكيف سبليت</h2><table class="widefat striped" style="max-width:640px"><thead><tr><th>العدد</th><th>السعر</th><th>شامل الضريبة</th></tr></thead><tbody>';
        foreach (self::INST as $k => $lb) { echo '<tr><td>' . esc_html($lb) . '</td><td>' . $in($k, $v($k)) . ' ر.س</td><td>' . esc_html($withVat($v($k))) . '</td></tr>'; }
        echo '<tr><td>كل مكيف زيادة بعد كده</td><td>' . $in('instExtra', $v('instExtra')) . ' ر.س</td><td>' . esc_html($withVat($v('instExtra'))) . '</td></tr>';
        echo '<tr><td>فك ونقل وتركيب (زيادة على سعر التركيب)</td><td>' . $in('movePct', $v('movePct', 0), 70) . ' %</td><td></td></tr>';
        echo '<tr><td>فك فقط (للمكيف)</td><td>' . $in('removeUnit', $v('removeUnit')) . ' ر.س</td><td>' . esc_html($withVat($v('removeUnit'))) . '</td></tr>';
        echo '</tbody></table>';

        $sales = class_exists('Mutqan_Sales') ? Mutqan_Sales::settings()['pricing'] : [];
        echo '<h2>🤝 الفصال (الذكاء الاصطناعي والرد الآلي)</h2><p>أقصى خصم من السعر المكتوب: ' . $in('maxDiscountPct', $v('maxDiscountPct', 10), 70) . ' % — البوت ما ينزلش تحت كده أبدًا (مثال: 400 بخصم 12.5% = 350).<br>';
        echo 'ضريبة القيمة المضافة: ' . $in('vatPct', $vat, 70) . ' %<br><small>الحد المحفوظ في العقل التجاري حاليًا: ' . esc_html((string) ($sales['maxDiscountPct'] ?? '—')) . '% — بيتظبط تلقائي على نفس الرقم.</small></p>';

        echo '<h2>🛠️ صيانة وأعطال المكيفات (السعر اللي يتقال للعميل — حل العطل كامل)</h2>';
        echo '<table class="widefat striped"><thead><tr><th>العطل / الخدمة</th><th>من</th><th>إلى</th><th>بعد الكشف</th><th>شامل الضريبة</th></tr></thead><tbody>';
        $parts = class_exists('Mutqan_Kit') ? (array) Mutqan_Kit::get()['parts'] : [];
        foreach ($parts as $i => $p) {
            $from = (int) ($p['from'] ?? 0) + (int) ($p['fit'] ?? 0); $to = (int) ($p['to'] ?? 0) + (int) ($p['fit'] ?? 0); $np = !empty($p['noPrice']);
            echo '<tr><td><input type="hidden" name="p_id[' . $i . ']" value="' . esc_attr($p['id'] ?? '') . '"><input type="text" name="p_label[' . $i . ']" value="' . esc_attr($p['label'] ?? '') . '" style="width:100%"></td>';
            echo '<td>' . $in('p_from[' . $i . ']', $np ? '' : $from) . '</td><td>' . $in('p_to[' . $i . ']', $np ? '' : $to) . '</td>';
            echo '<td><input type="checkbox" name="p_np[' . $i . ']" value="1"' . ($np ? ' checked' : '') . '></td>';
            echo '<td>' . ($np ? 'بعد الكشف' : esc_html($withVat($from) . ($to > $from ? ' – ' . $withVat($to) : ''))) . '</td></tr>';
        }
        echo '<tr><td><input type="text" name="new_label" placeholder="➕ عطل أو خدمة جديدة" style="width:100%"></td><td>' . $in('new_from', '') . '</td><td>' . $in('new_to', '') . '</td><td></td><td></td></tr>';
        echo '</tbody></table><p class="description">«من» و«إلى» = السعر النهائي للعميل (القطعة والتركيب والضمان). لو العطل محتاج كشف الأول علّم «بعد الكشف».</p>';

        echo '<p style="display:flex;gap:10px;flex-wrap:wrap;align-items:center"><button class="button button-primary button-hero">حفظ الأسعار</button>'
            . '<button class="button button-hero" name="oxp_publish" value="1" style="background:#16a34a;color:#fff;border-color:#15803d">🔄 حفظ + تحديث وتعميم على كل المواقع</button>'
            . '<button type="button" class="button button-hero" id="oxp-gen" style="background:#f59e0b;color:#111;border-color:#d97706">⚡ توليد آلي</button></p></form>';
        echo '<p class="description">⚡ توليد آلي: تكتب سعر أول مكيف ونسبة الزيادة لكل مكيف، والجدول يتملا لوحده (تقدر تعدّل أي رقم قبل الحفظ). 🔄 التعميم: كل المواقع (متقن والـ 22 وش والديسك والتطبيق) بتقرا الأسعار من نفس المركز، الزرار بيمسح الكاش في المركز ويبعت أمر مسح الكاش لكل مواقع الشبكة.</p>';
        echo '<script>document.getElementById("oxp-gen").onclick=function(){var k=prompt("توليد آلي — اكتب الخدمة: غسيل أو تركيب","تركيب");if(!k)return;var w=/غسيل/.test(k),f=function(n){return document.querySelector("input[name=\\""+n+"\\"]")};var b=Number(prompt("سعر أول مكيف (ر.س)",(f(w?"split1":"inst1")||{}).value||(w?100:200)));if(!(b>0))return;var p=Number(prompt("كل مكيف زيادة = كام % من سعر الأول؟ (مثال 75)","75"));if(!(p>0))return;var r=function(x){return Math.round(x/5)*5},at=function(q){return r(b*(1+(q-1)*p/100))};var keys=w?["split1","split2","split3","split4","split5"]:["inst1","inst2","inst3","inst4"];keys.forEach(function(n,i){var el=f(n);if(el)el.value=at(i+1)});var ex=f(w?"splitExtra":"instExtra");if(ex)ex.value=r(b*p/100);alert("اتملى الجدول ✅ — راجع الأرقام ودوس حفظ")};</script>';
        echo '<hr><p>🧾 جدول الأسعار للعملاء (فيه الضريبة وطلب الفاتورة الضريبية): حط الكود ده في أي صفحة: <code>[oxygen_price_table]</code></p></div>';
    }

    /** «تحديث وتعميم»: every site reads prices from this hub, so clear the hub cache and tell every network site to clear its own. */
    private static function publish() {
        if (function_exists('delete_transient')) { delete_transient('mq_hub_cfg'); }
        if (function_exists('wp_cache_flush')) { wp_cache_flush(); }
        $out = [];
        try {
            if (class_exists('Oxygen_Network') && method_exists('Oxygen_Network', 'is_hub') && Oxygen_Network::is_hub() && method_exists('Oxygen_Network', 'purge_network')) { Oxygen_Network::purge_network(); $out[] = 'المركز + أمر مسح الكاش لكل مواقع الشبكة'; }
            elseif (class_exists('Oxygen_Network') && method_exists('Oxygen_Network', 'purge_local')) { Oxygen_Network::purge_local(); $out[] = 'الموقع ده'; }
        } catch (Throwable $e) { error_log('[price-center] publish ' . $e->getMessage()); }
        update_option('oxp_published_at', gmdate('c'), false);
        return '🔄 اتعمم: ' . ($out ? implode('، ', $out) : 'الكاش المحلي') . ' — الأسعار نفسها بتتقري من المركز في كل المواقع والتطبيقات.';
    }

    private static function save($in) {
        $row = self::row();
        $keys = array_merge(array_keys(self::WASH), array_keys(self::INST), ['splitExtra', 'win1', 'win2', 'win3', 'winExtra', 'other1', 'instExtra', 'movePct', 'removeUnit', 'maxDiscountPct', 'vatPct', 'visitFee', 'innerOff1', 'innerOff2', 'innerOff3', 'w1', 'w2', 'w3']);
        $lim = ['maxDiscountPct' => 60, 'movePct' => 300, 'vatPct' => 30];
        foreach ($keys as $k) {
            if (!isset($in[$k])) { continue; }
            $x = trim((string) $in[$k]);
            if ($x === '') { if (in_array($k, ['split4', 'split5', 'splitExtra', 'instExtra', 'removeUnit'], true) || isset(self::INST[$k])) { $row[$k] = 0; } continue; }
            if (!is_numeric($x)) { continue; }
            $row[$k] = max(0, min($lim[$k] ?? 100000, (float) $x));
        }
        // keep the app's per-unit install price in step (its calculator still multiplies one unit price)
        if (!empty($row['inst1'])) { $ip = (array) ($row['installPrices'] ?? []); unset($ip['سبليت']); $ip['تركيب مكيف'] = (float) $row['inst1']; $ip['فك ونقل وتركيب'] = (float) round($row['inst1'] * (1 + (float) ($row['movePct'] ?? 0) / 100)); if (!empty($row['removeUnit'])) { $ip['فك مكيف'] = (float) $row['removeUnit']; } $row['installPrices'] = $ip; }
        $row['priceCenterAt'] = gmdate('c');
        Mutqan_Store::upsert('pricing', $row, 'ac_calc', ['groupId' => 'main', 'visibleTo' => 'group', 'writableBy' => 'admins'], self::sys());
        if (class_exists('Mutqan_Sales') && isset($row['maxDiscountPct'])) { Mutqan_Sales::save(['pricing' => ['maxDiscountPct' => $row['maxDiscountPct']]]); }
        if (class_exists('Mutqan_Kit')) {
            $k = Mutqan_Kit::get(); $byId = [];
            foreach ((array) $k['parts'] as $p) { $byId[$p['id'] ?? ''] = $p; }
            foreach ((array) ($in['p_id'] ?? []) as $i => $id) {
                if (!isset($byId[$id])) { continue; }
                $p = $byId[$id];
                $lb = trim((string) ($in['p_label'][$i] ?? '')); if ($lb !== '') { $p['label'] = mb_substr($lb, 0, 80); }
                $np = !empty($in['p_np'][$i]); $f = trim((string) ($in['p_from'][$i] ?? '')); $t = trim((string) ($in['p_to'][$i] ?? ''));
                if (!(is_numeric($f) && (float) $f > 0) && is_numeric($t) && (float) $t > 0) { $f = $t; }   // only «to» typed
                // a typed price always wins: the «after inspection» tick no longer drops it (owner, 2026-12-23)
                if (is_numeric($f) && (float) $f > 0) { $p['from'] = (int) $f; $p['to'] = (is_numeric($t) && (int) $t >= (int) $f) ? (int) $t : (int) $f; $p['fit'] = 0; $p['noPrice'] = false; }
                elseif ($np) { $p['noPrice'] = true; }
                $byId[$id] = $p;
            }
            foreach ((array) ($in['new_items'] ?? []) as $x) {
                $lb = mb_substr(trim((string) ($x['label'] ?? '')), 0, 80); if ($lb === '') { continue; }
                $id = 'x' . substr(md5($lb), 0, 8); if (isset($byId[$id])) { continue; }
                $fr = (int) ($x['from'] ?? 0); $to = (int) ($x['to'] ?? 0); $np = !empty($x['noPrice']) || $fr <= 0;
                $words = array_values(array_filter(array_map('trim', (array) ($x['words'] ?? [])))); $words[] = preg_replace('/^عطل:\s*/u', '', $lb);
                $byId[$id] = ['id' => $id, 'label' => $lb, 'words' => array_slice(array_unique($words), 0, 8), 'from' => $np ? 0 : $fr, 'to' => $np ? 0 : max($fr, $to), 'fit' => 0, 'noPrice' => $np];
            }
            if (isset($in['del_items'])) { foreach ((array) $in['del_items'] as $did) { unset($byId[(string) $did]); } }
            $nl = trim((string) ($in['new_label'] ?? ''));
            if ($nl !== '') {
                $f = (int) ($in['new_from'] ?? 0); $t = (int) ($in['new_to'] ?? 0);
                $byId['x' . substr(md5($nl), 0, 8)] = ['id' => 'x' . substr(md5($nl), 0, 8), 'label' => mb_substr($nl, 0, 80), 'words' => [$nl], 'from' => $f, 'to' => max($f, $t), 'fit' => 0, 'noPrice' => $f <= 0];
            }
            Mutqan_Kit::set(['parts' => array_values($byId)], 'price-center');
        }
        if (function_exists('delete_transient')) { delete_transient('mq_hub_cfg'); }
        return 'اتحفظت الأسعار ✅ — الموقع والبوت هيمشوا عليها من دلوقتي.';
    }

    /** Customer price table with VAT and a tax-invoice request. */
    public static function shortcode() {
        $r = self::row(); $vat = self::n($r, 'vatPct', 15);
        $cell = function ($x) use ($vat) { return $x > 0 ? '<td>' . (int) round($x) . ' ر.س</td><td>' . (int) round($x * (1 + $vat / 100)) . ' ر.س</td>' : '<td colspan="2">بعد المعاينة</td>'; };
        $h = '<div class="oxp-table" dir="rtl" style="font-family:inherit"><style>.oxp-table table{width:100%;border-collapse:collapse;margin:10px 0 22px}.oxp-table th,.oxp-table td{border:1px solid #e2e8f0;padding:8px;text-align:center}.oxp-table th{background:#0e7490;color:#fff}.oxp-table h3{margin:18px 0 6px}</style>';
        $h .= '<h3>🧼 غسيل المكيفات السبليت</h3><table><tr><th>العدد</th><th>السعر</th><th>شامل الضريبة ' . (int) $vat . '%</th></tr>';
        $ws = [self::n($r, 'split1', 100), self::n($r, 'split2', 140), self::n($r, 'split3', 200), self::n($r, 'split4'), self::n($r, 'split5')];
        foreach (array_values(self::WASH) as $i => $lb) { if ($i >= 3 && $ws[$i] <= 0) { continue; } $h .= '<tr><td>' . $lb . '</td>' . $cell($ws[$i]) . '</tr>'; }
        $h .= '</table><h3>🔧 تركيب المكيفات السبليت</h3><table><tr><th>العدد</th><th>السعر</th><th>شامل الضريبة ' . (int) $vat . '%</th></tr>';
        foreach (self::INST as $k => $lb) { $h .= '<tr><td>' . $lb . '</td>' . $cell(self::n($r, $k)) . '</tr>'; }
        $h .= '</table><h3>🛠️ صيانة وإصلاح الأعطال (سعر حل العطل بالضمان)</h3><table><tr><th>العطل</th><th>السعر</th><th>شامل الضريبة ' . (int) $vat . '%</th></tr>';
        foreach ((class_exists('Mutqan_Kit') ? (array) Mutqan_Kit::get()['parts'] : []) as $p) {
            $a = (int) ($p['from'] ?? 0) + (int) ($p['fit'] ?? 0); $b = (int) ($p['to'] ?? 0) + (int) ($p['fit'] ?? 0);
            if (!empty($p['noPrice']) || $a <= 0) { $h .= '<tr><td>' . esc_html($p['label'] ?? '') . '</td><td colspan="2">بعد الكشف</td></tr>'; continue; }
            $t = function ($x) use ($vat) { return (int) round($x * (1 + $vat / 100)); };
            $h .= '<tr><td>' . esc_html($p['label'] ?? '') . '</td><td>' . ($b > $a ? $a . ' – ' . $b : $a) . ' ر.س</td><td>' . ($b > $a ? $t($a) . ' – ' . $t($b) : $t($a)) . ' ر.س</td></tr>';
        }
        $wa = 'https://wa.me/966536554731?text=' . rawurlencode('السلام عليكم، أحتاج فاتورة ضريبية لخدمتي من أكسجين');
        $h .= '</table><p>✅ الكشف مجاني لحد مكيفين · الأسعار النهائية بيأكدها الفني قبل أي شغل.</p><p>🧾 محتاج <b>فاتورة ضريبية</b>؟ <a href="' . esc_url($wa) . '" target="_blank" rel="noopener">اطلبها على واتساب</a> وبنضيف الضريبة ' . (int) $vat . '% على الفاتورة.</p></div>';
        return $h;
    }
}
Mutqan_PriceCenter::boot();
