<?php
if (!defined('ABSPATH')) exit;

/**
 * علي 2026-12-26: حملة «شركاء التعاون — مكة» أوتوماتيك.
 * أي شركة نقل عفش / محل مكيفات بتتسحب من الخرايط تحت تصنيف «شركاء تعاون» بتدخل الحملة لوحدها،
 * والحملة بتبعت في مواعيدها (1 الضهر – 8 بالليل) وبحدها اليومي. لو الحملة خلصت ودخل جديد بترجع تشتغل.
 * لو انت وقفتها مؤقتًا أو نهائيًا من مركز الواتساب ما بنلمسهاش.
 * ردود «1» و«2» بيمسكها MWC_Leads::on_incoming (موافق ⭐ / استبعاد + حظر).
 */
class MWCA_Partners {
    const CAT = 'شركاء تعاون';

    static function tick() {
        if (!class_exists('MWC_Campaigns') || !class_exists('MWC_Store')) return;
        if (get_transient('mwca_partners_lock')) return;
        set_transient('mwca_partners_lock', 1, 600);   // مرة كل 10 دقايق تكفي
        $cid = (int) get_option('mwca_partners_cid', 25);   // حملة رقم 25 في مركز الواتساب
        if (!$cid) return;
        $c = MWC_Campaigns::get($cid);
        if (!$c || in_array($c['status'], ['stopped', 'paused'], true)) return;
        if ($c['status'] === 'draft') { MWC_Campaigns::start($cid); return; }   // لسه مفيش نتايج → بيرجع خطأ ويستنى المرة الجاية
        global $wpdb;
        $lt = MWC_Store::t('leads'); $it = MWC_Store::t('items');
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT id, phone, name FROM $lt WHERE category=%s AND status='new' AND kind IN ('mobile','intl')
             AND id NOT IN (SELECT lead_id FROM $it WHERE campaign_id=%d) ORDER BY id LIMIT 200", self::CAT, $cid), ARRAY_A);
        if (!$rows) return;
        $acc = array_values((array) ($c['data']['accounts'] ?? []));
        if (!$acc) return;
        $n = (int) $c['total'];
        foreach ($rows as $i => $l) {
            $wpdb->query($wpdb->prepare("INSERT IGNORE INTO $it (campaign_id, lead_id, phone, name, account_id, status) VALUES (%d,%d,%s,%s,%d,'queued')",
                $cid, $l['id'], $l['phone'], $l['name'], $acc[($n + $i) % count($acc)]));
        }
        $ids = implode(',', array_map('intval', array_column($rows, 'id')));
        $wpdb->query("UPDATE $lt SET status='queued' WHERE id IN ($ids) AND status='new'");
        $wpdb->query($wpdb->prepare("UPDATE " . MWC_Store::t('campaigns') . " SET total=total+%d, status='running', finished=0 WHERE id=%d", count($rows), $cid));
        MWC_Store::log('campaign', 'شركاء التعاون: اتضاف ' . count($rows) . ' شركة/محل للحملة أوتوماتيك', 'النظام');
    }
}
add_action('mwc_tick', ['MWCA_Partners', 'tick'], 25);
