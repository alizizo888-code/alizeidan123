<?php
/**
 * علي 2027-01-01 «رجع»: يوم 10 ديسمبر Oxygen_Domain_Guard غيّر روابط 2912 مقال بلاحقة -dN من غير ما الدومين يتغير.
 * بيرجّع كل مقال لرابطه الأصلي لو الرابط ده كان بتاعه فعلًا (_wp_old_slug) ومش مستخدم. الحالي بيبقى تحويل. الكلام والعنوان والتاريخ ما بيتلمسوش.
 * النسخة الاحتياطية: جدول oxy_url_backup. الرجوع عنه: Oxy_UrlBack::undo(). أكسجين بس.
 */
if (!defined('ABSPATH')) exit;
class Oxy_UrlBack {
    const DONE = 'oxy_urlback_done';
    static function rows($n) { global $wpdb; return $wpdb->get_results($wpdb->prepare("SELECT p.ID, p.post_name FROM {$wpdb->posts} p WHERE p.post_type='post' AND p.post_status='publish' AND p.post_name REGEXP '-d[0-9]+$' AND EXISTS (SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id=p.ID AND m.meta_key='_wp_old_slug' AND m.meta_value=REGEXP_REPLACE(p.post_name,'-d[0-9]+$','')) AND NOT EXISTS (SELECT 1 FROM {$wpdb->posts} q WHERE q.post_name=REGEXP_REPLACE(p.post_name,'-d[0-9]+$','') AND q.ID<>p.ID AND q.post_status NOT IN ('trash','auto-draft')) ORDER BY p.ID LIMIT %d", $n), ARRAY_A); }
    static function move($id, $from, $to) {
        global $wpdb; $old = get_permalink($id);
        if ($wpdb->update($wpdb->posts, ['post_name' => $to], ['ID' => $id, 'post_name' => $from]) !== 1) return false;
        $wpdb->delete($wpdb->postmeta, ['post_id' => $id, 'meta_key' => '_wp_old_slug', 'meta_value' => $to]); $wpdb->delete($wpdb->postmeta, ['post_id' => $id, 'meta_key' => '_wp_old_slug', 'meta_value' => $from]);
        $wpdb->insert($wpdb->postmeta, ['post_id' => $id, 'meta_key' => '_wp_old_slug', 'meta_value' => $from]); clean_post_cache($id); $new = get_permalink($id);
        $wpdb->update($wpdb->prefix . 'yoast_indexable', ['permalink' => $new, 'permalink_hash' => strlen($new) . ':' . md5($new)], ['object_id' => $id, 'object_type' => 'post']);   // الـcanonical وخريطة الموقع
        $wpdb->query($wpdb->prepare("UPDATE IGNORE {$wpdb->prefix}mutqan_fp SET url=%s WHERE url=%s", mb_substr($new, 0, 255), mb_substr($old, 0, 255))); return true;
    }
    static function tick() {
        if (get_option(self::DONE) || get_transient('oxy_urlback_lock') || preg_replace('#^www\.#', '', (string) wp_parse_url(home_url('/'), PHP_URL_HOST)) !== 'oxygen11.com') return;
        set_transient('oxy_urlback_lock', 1, 240); global $wpdb; $t = $wpdb->prefix . 'oxy_url_backup'; $wpdb->query("CREATE TABLE IF NOT EXISTS $t (id BIGINT UNSIGNED NOT NULL PRIMARY KEY, was VARCHAR(200) NOT NULL, now VARCHAR(200) NOT NULL, at DATETIME NOT NULL) " . $wpdb->get_charset_collate());
        $end = microtime(true) + 45; $err = '';
        while (microtime(true) < $end) { $R = self::rows(100); if (!$R) { update_option(self::DONE, ['at' => time(), 'n' => (int) $wpdb->get_var("SELECT COUNT(*) FROM $t")], false); do_action('litespeed_purge_all'); break; }
            $ok = 0; foreach ($R as $r) { $to = preg_replace('/-d\d+$/', '', $r['post_name']); if ($wpdb->replace($t, ['id' => $r['ID'], 'was' => $r['post_name'], 'now' => $to, 'at' => current_time('mysql', true)]) === false) { $err = $wpdb->last_error; break 2; } if (self::move((int) $r['ID'], $r['post_name'], $to)) $ok++; }
            if (!$ok) { $err = 'ولا رابط اتغير'; break; } }
        if ($err) { update_option(self::DONE, ['at' => time(), 'err' => $err], false); } delete_transient('oxy_urlback_lock');
    }
    /** مقالات كان رابطها الأصلي نفسه آخره -dNNN: الأصل = أقدم _wp_old_slug بنفس الاسم. مرة واحدة. */
    static function rest() {
        if (!get_option(self::DONE) || get_option('oxy_urlback_rest') !== false || preg_replace('#^www\.#', '', (string) wp_parse_url(home_url('/'), PHP_URL_HOST)) !== 'oxygen11.com') return;
        global $wpdb; $n = 0; update_option('oxy_urlback_rest', 0, false);
        foreach ($wpdb->get_results("SELECT ID, post_name FROM {$wpdb->posts} WHERE post_type='post' AND post_status='publish' AND post_name REGEXP '-d[1-9]$'", ARRAY_A) as $r) {
            $to = (string) $wpdb->get_var($wpdb->prepare("SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id=%d AND meta_key='_wp_old_slug' ORDER BY meta_id LIMIT 1", $r['ID']));
            if (!preg_match('/-d\d{2,}$/', $to) || preg_replace('/-d\d+$/', '', $to) !== preg_replace('/-d\d+$/', '', $r['post_name'])) continue;
            if ($wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_name=%s AND ID<>%d AND post_status NOT IN ('trash','auto-draft') LIMIT 1", $to, $r['ID']))) continue;
            if ($wpdb->replace($wpdb->prefix . 'oxy_url_backup', ['id' => $r['ID'], 'was' => $r['post_name'], 'now' => $to, 'at' => current_time('mysql', true)]) && self::move((int) $r['ID'], $r['post_name'], $to)) $n++;
        }
        update_option('oxy_urlback_rest', $n, false); do_action('litespeed_purge_all');
    }
    /** الروابط الداخلية جوه المقالات: وقت العرض بس، المخزّن ما بيتغيرش. */
    static function links($c) {
        if (is_admin() || strpos((string) $c, '-d') === false || !get_option(self::DONE) || preg_replace('#^www\.#', '', (string) wp_parse_url(home_url('/'), PHP_URL_HOST)) !== 'oxygen11.com') return $c;
        $re = '#(https?://(?:www\.)?oxygen11\.com/)([^"\'\s<>/?\#]+?)-d\d+(?=[/"\'?\#])#i'; if (!preg_match_all($re, $c, $m)) return $c;
        $norm = function ($x) { return strtolower(preg_match('/[^\x00-\x7f]/', $x) ? rawurlencode($x) : $x); };
        global $wpdb; $S = array_values(array_unique(array_map($norm, $m[2]))); $ok = array_flip((array) $wpdb->get_col($wpdb->prepare("SELECT now FROM {$wpdb->prefix}oxy_url_backup WHERE now IN (" . implode(',', array_fill(0, count($S), '%s')) . ")", $S)));
        $r = preg_replace_callback($re, function ($x) use ($ok, $norm) { return isset($ok[$norm($x[2])]) ? $x[1] . $x[2] : $x[0]; }, $c); return $r === null ? $c : $r;
    }
    static function undo() { global $wpdb; foreach ($wpdb->get_results("SELECT * FROM {$wpdb->prefix}oxy_url_backup", ARRAY_A) as $r) self::move((int) $r['id'], $r['now'], $r['was']); do_action('litespeed_purge_all'); }
}
add_action('mwc_tick', ['Oxy_UrlBack', 'tick'], 30);
add_filter('the_content', ['Oxy_UrlBack', 'links'], 99);
add_action('mwc_tick', ['Oxy_UrlBack', 'rest'], 31);
