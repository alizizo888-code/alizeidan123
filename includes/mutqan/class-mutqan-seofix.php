<?php
/**
 * «مشاكل جوجل سيرش كونسول» (owner 2026-11-28): on mutqan.oxygen11.com Yoast SEO printed every article's canonical,
 * og:url and schema with WordPress's internal placeholder `{9328…}` in place of each «%» of the Arabic URL — Google
 * was told the real page lives at an address that does not exist («Duplicate, Google chose different canonical»).
 * The bad values sit in Yoast's own tables. Once a day per site we put the «%» back (and Yoast's permalink hash),
 * then purge the page cache so Google sees the fixed head at once. Self-healing if anything writes them again.
 * No «%» is ever passed through esc_sql/prepare here (that is what creates the placeholder): CHAR(37) is used instead.
 */
if (!defined('ABSPATH')) { exit; }

final class Mutqan_SeoFix {
    // v2: the placeholder is random per request (hash_hmac over uniqid), so the stored ones are matched by shape
    const FLAG = 'mq_seofix_day2';
    const RX = '/\{?[a-f0-9]{64}\}?/';

    public static function boot() {
        add_action('init', function () {
            if (get_transient(self::FLAG)) { return; }
            set_transient(self::FLAG, 1, DAY_IN_SECONDS);
            try { self::run(); } catch (Throwable $e) { error_log('[mutqan seofix] ' . $e->getMessage()); }
        }, 99);
        add_action('rest_api_init', function () {
            register_rest_route('mutqan/v1', '/seofix', ['methods' => 'GET', 'permission_callback' => '__return_true',
                'callback' => function () { return ['ok' => true, 'last' => get_option('mq_seofix_last', null)]; }]);
        });
    }

    /** SQL literal for $v with every «%» written as CHAR(37), so nothing on the way can turn it into a placeholder. */
    public static function lit($v) {
        $parts = array_map(function ($p) { return "'" . esc_sql($p) . "'"; }, explode('%', (string) $v));
        return count($parts) === 1 ? $parts[0] : 'CONCAT(' . implode(', CHAR(37), ', $parts) . ')';
    }

    public static function clean($v) { return preg_replace(self::RX, '%', (string) $v); }

    /** Repairs one column; $extra(fixed) may return more SET pieces. */
    private static function col($table, $pk, $col, $where = '1=1', $extra = null) {
        global $wpdb;
        $n = 0;
        for ($pass = 0; $pass < 10; $pass++) {
            $rows = $wpdb->get_results("SELECT `$pk` AS k, `$col` AS v FROM `$table` WHERE $where AND `$col` REGEXP '[a-f0-9]{64}' LIMIT 1000", ARRAY_A);
            if (!$rows) { break; }
            $done = 0;
            foreach ($rows as $r) {
                $fixed = self::clean($r['v']);
                if ($fixed === $r['v']) { continue; }
                $set = "`$col` = " . self::lit($fixed) . ($extra ? ', ' . $extra($fixed) : '');
                $done += (int) $wpdb->query("UPDATE `$table` SET $set WHERE `$pk` = " . (int) $r['k']);
            }
            $n += $done;
            if ($done === 0 || count($rows) < 1000) { break; }
        }
        return $n;
    }

    /** Returns how many rows were repaired. */
    public static function run() {
        global $wpdb;
        $exists = function ($t) use ($wpdb) { return (bool) $wpdb->get_var("SHOW TABLES LIKE '" . str_replace('_', '\\_', $t) . "'"); };
        $n = 0;
        $t = $wpdb->prefix . 'yoast_indexable';
        if ($exists($t)) {
            $n += self::col($t, 'id', 'permalink', '1=1', function ($f) { return "permalink_hash = '" . strlen($f) . ':' . md5($f) . "'"; });
            foreach (['canonical', 'open_graph_image', 'twitter_image', 'open_graph_image_source', 'breadcrumb_title'] as $c) {
                if ($wpdb->get_var("SHOW COLUMNS FROM `$t` LIKE '$c'")) { $n += self::col($t, 'id', $c); }
            }
        }
        $l = $wpdb->prefix . 'yoast_seo_links';
        if ($exists($l)) { $n += self::col($l, 'id', 'url'); }
        $n += self::col($wpdb->postmeta, 'meta_id', 'meta_value', "LEFT(meta_key, 7) = '_yoast_'");
        $n += self::col($wpdb->posts, 'ID', 'guid');
        update_option('mq_seofix_last', ['at' => gmdate('c'), 'rows' => $n], false);
        if ($n > 0) {
            do_action('litespeed_purge_all');
            if (function_exists('wp_cache_flush')) { wp_cache_flush(); }
        }
        return $n;
    }
}
Mutqan_SeoFix::boot();
