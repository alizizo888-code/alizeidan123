<?php
if (!defined('ABSPATH')) { exit; }

/**
 * «أسعار الخدمات» — one owner page for every customer price (owner, 2026-12-22). Mutqan copy: same page and ladders
 * as oxygen11.com, without creating a public page on its own (the brand chooses where to show [oxygen_price_table]).
 *   - pricing/ac_calc (Mutqan_Store): AC wash table 1–5, install / move / remove ladders, VAT, max discount.
 *   - Mutqan_Sales policy: the haggling cap (same max discount).
 *   - Mutqan_Kit «بيانات الخدمة»: the repair / fault price list (from–to).
 */
final class Mutqan_PriceCenter {
    const SLUG = 'oxygen-prices';
    const WASH = ['split1' => 'مكيف واحد', 'split2' => 'مكيفين', 'split3' => '3 مكيفات', 'split4' => '4 مكيفات', 'split5' => '5 مكيفات'];
    const INST = ['inst1' => 'مكيف واحد', 'inst2' => 'مكيفين', 'inst3' => '3 مكيفات', 'inst4' => '4 مكيفات'];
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
        // one price button (owner, 2026-12-23): prices live in ONE page in his own system
        if (empty($_GET['legacy'])) {
            echo '<div class="wrap" dir="rtl"><h1>❄️ خدمات وأسعار المكيفات</h1><p>كل الأسعار والعروض بقت في مكان واحد في الديسك.</p><p><a class="button button-primary button-hero" href="https://desk.oxygen11.com/prices">افتح صفحة الأسعار</a></p></div><script>location.replace("https://desk.oxygen11.com/prices")</script>';
            return;
        }
        $msg = '';
        if (isset($_POST['oxp_nonce']) && wp_verify_nonce($_POST['oxp_nonce'], 'oxp_save')) { $msg = self::save(wp_unslash($_POST)); }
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

        echo '<p><button class="button button-primary button-hero">حفظ الأسعار</button></p></form>';
        echo '<hr><p>🧾 جدول الأسعار للعملاء (فيه الضريبة وطلب الفاتورة الضريبية): حط الكود ده في أي صفحة: <code>[oxygen_price_table]</code></p></div>';
    }

    private static function save($in) {
        $row = self::row();
        $keys = array_merge(array_keys(self::WASH), array_keys(self::INST), ['splitExtra', 'win1', 'win2', 'win3', 'winExtra', 'other1', 'instExtra', 'movePct', 'removeUnit', 'maxDiscountPct', 'vatPct']);
        $lim = ['maxDiscountPct' => 60, 'movePct' => 300, 'vatPct' => 30];
        foreach ($keys as $k) {
            if (!isset($in[$k])) { continue; }
            $x = trim((string) $in[$k]);
            if ($x === '') { if (in_array($k, ['split4', 'split5', 'splitExtra', 'instExtra', 'removeUnit'], true) || isset(self::INST[$k])) { $row[$k] = 0; } continue; }
            if (!is_numeric($x)) { continue; }
            $row[$k] = max(0, min($lim[$k] ?? 100000, (float) $x));
        }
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
                if (!$np && is_numeric($f) && (float) $f > 0) { $p['from'] = (int) $f; $p['to'] = (is_numeric($t) && (int) $t >= (int) $f) ? (int) $t : (int) $f; $p['fit'] = 0; $p['noPrice'] = false; }
                elseif ($np) { $p['noPrice'] = true; }
                $byId[$id] = $p;
            }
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

    /** Customer price table with VAT and a tax-invoice request (this site's own WhatsApp number). */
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
        $bc = get_option('oxygen_business_control', []);
        $num = preg_replace('/\D+/', '', (string) (is_array($bc) ? ($bc['whatsapp'] ?? '') : ''));
        $h .= '</table><p>✅ الكشف مجاني لحد مكيفين · الأسعار النهائية بيأكدها الفني قبل أي شغل.</p>';
        if ($num !== '') {
            $wa = 'https://wa.me/' . $num . '?text=' . rawurlencode('السلام عليكم، أحتاج فاتورة ضريبية لخدمتي من ' . get_bloginfo('name'));
            $h .= '<p>🧾 محتاج <b>فاتورة ضريبية</b>؟ <a href="' . esc_url($wa) . '" target="_blank" rel="noopener">اطلبها على واتساب</a> وبنضيف الضريبة ' . (int) $vat . '% على الفاتورة.</p>';
        }
        return $h . '</div>';
    }
}
Mutqan_PriceCenter::boot();
