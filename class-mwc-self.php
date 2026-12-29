<?php
if (!defined('ABSPATH')) exit;
/**
 * 🤖 «كلّم نفسك» على خط المكتب (علي 2026-12-29): المالك بيكتب لنفسه على الرقم اللي آخره 31 (0536554731)،
 * والمساعد بيرد عليه في نفس المحادثة: عميل، طلب، فني، تقرير، رسالة لعميل… (مكتبة أوامر مساعد المكتب على الـVPS، بصلاحيات المالك،
 * وأي أمر بيغيّر حاجة بيستنى «أيوه»).
 * - بيشتغل على محادثة الرقم مع نفسه بس، وعلى الأرقام اللي في option mwc_self_lines (آخر 9 أرقام). الافتراضي 536554731.
 * - الرد بيبدأ بـ 🤖 وبيتبعت من المركز نفسه، فلما يرجع من الواتساب بيتربط برسالته وما بيتردش عليه تاني.
 * - الإيقاف: option mwc_self_on = 0.
 */
class MWC_Self {
    const MARK = '🤖 ';
    static function lines() { $l = get_option('mwc_self_lines', ['536554731']); return array_values(array_filter(array_map(function ($x) { return substr(preg_replace('/\D/', '', (string) $x), -9); }, (array) $l))); }
    static function t9($p) { return substr(preg_replace('/\D/', '', (string) $p), -9); }
    /** رسالة من الجوال: هي محادثة الخط مع نفسه؟ */
    static function from_phone($m, $chat, $acc) {
        if (get_option('mwc_self_on', '1') === '0' || !$chat || !$acc) return;
        $own = self::t9($acc['phone'] ?? ''); if ($own === '' || !in_array($own, self::lines(), true) || self::t9($chat['wa_id'] ?? '') !== $own) return;
        if (($m['type'] ?? '') !== 'text') { if (in_array($m['type'] ?? '', ['voice', 'audio'], true)) self::later((int) $chat['id'], '', 'لسه بفهم الكتابة بس. اكتبلي طلبك 🙏'); return; }
        $t = trim((string) ($m['body'] ?? '')); if ($t === '' || strpos($t, trim(self::MARK)) === 0) return;
        self::later((int) $chat['id'], $t, '', (int) $acc['id']);
    }
    /** الرد بعد ما الواتساب ياخد رده (الويبهوك ما يستناش المساعد) */
    static function later($chat_id, $text, $fixed = '', $acc_id = 0) {
        register_shutdown_function(function () use ($chat_id, $text, $fixed, $acc_id) {
            if (function_exists('litespeed_finish_request')) litespeed_finish_request(); elseif (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
            @set_time_limit(60); @ignore_user_abort(true);
            try { $r = $fixed !== '' ? $fixed : self::ask($text, $acc_id); } catch (Throwable $e) { $r = 'المساعد مش متاح دلوقتي: ' . mb_substr($e->getMessage(), 0, 120); }
            if (trim((string) $r) === '' || !class_exists('MWC_Rest')) return;
            MWC_Rest::do_send($chat_id, ['type' => 'text', 'body' => self::MARK . trim((string) $r)], 'المساعد الذكي');
        });
    }
    static function ask($text, $acc_id) {
        $h = class_exists('MWC_Route') ? MWC_Route::hub() : []; if (empty($h['url']) || empty($h['key'])) return 'مركز الواتساب مش مربوط بالسيرفر.';
        $r = wp_remote_post(rtrim($h['url'], '/') . '/center/ask', ['timeout' => 40, 'headers' => ['Content-Type' => 'application/json', 'X-Mwc-Key' => $h['key']], 'body' => wp_json_encode(['text' => mb_substr($text, 0, 1200), 'session' => 'acc' . $acc_id], JSON_UNESCAPED_UNICODE)]);
        if (is_wp_error($r)) return 'السيرفر مش بيرد: ' . $r->get_error_message();
        $code = (int) wp_remote_retrieve_response_code($r); $j = json_decode((string) wp_remote_retrieve_body($r), true);
        if ($code === 404) return 'المساعد لسه ما اتفعّلش على السيرفر.';
        if ($code !== 200 || !is_array($j)) return 'المساعد رد بخطأ ' . $code . '.';
        return (string) ($j['text'] ?? ($j['say'] ?? ''));
    }
}
add_action('mwc_from_phone', ['MWC_Self', 'from_phone'], 30, 3);
