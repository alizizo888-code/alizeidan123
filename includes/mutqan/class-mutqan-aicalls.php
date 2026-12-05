<?php
if (!defined('ABSPATH')) { exit; }

/**
 * «مكالمات الذكاء الاصطناعي» (owner, 2026-11-28): wired into the system but LOCKED until the owner says yes.
 * Real phone calls need a paid carrier (Twilio Voice / a SIP line) — the free open-source voice agents (Dograh, LiveKit)
 * still ride on one. Until the owner enables it and enters the carrier, every call request answers «مقفولة» and is only
 * written to the agent log, so the dispatcher / follow-up workers can already «want» to call and the owner sees how often.
 * Purposes: confirm (appointment), late (technician running late), after (3 days after the job). Script per purpose.
 */
final class Mutqan_AiCalls {
    const CFG = 'mutqan_aicalls_cfg';
    const SCRIPTS = [
        'confirm' => 'السلام عليكم، معاك المساعد الذكي من {brand}. بنأكد ميعاد {svc} النهارده — الفني جاي في الميعاد؟ قول نعم أو عايز تغيّر.',
        'late' => 'السلام عليكم، معاك {brand}. الفني {tech} متأخر شوية عن ميعادك وجاي في الطريق، نعتذر عن التأخير. تحب نكمل ولا نأجل؟',
        'after' => 'السلام عليكم، معاك {brand}. بنطمن على {svc} اللي اتعمل من 3 أيام — كله تمام ولا محتاج زيارة ضمان؟',
    ];
    public static function cfg() { $c = get_option(self::CFG, []); return array_merge(['enabled' => false, 'provider' => 'twilio', 'from' => '', 'voice' => 'ar-SA-male'], is_array($c) ? $c : []); }
    /** @return array ['ok' => bool, 'locked' => bool, 'text' => string] */
    public static function request($orderId, $purpose, $vars = []) {
        $script = strtr(self::SCRIPTS[$purpose] ?? '', array_combine(array_map(function ($k) { return '{' . $k . '}'; }, array_keys($vars)), array_values($vars)));
        $c = self::cfg();
        $n = (int) get_option('mutqan_aicalls_wanted', 0); update_option('mutqan_aicalls_wanted', $n + 1, false);
        if (!$c['enabled'] || !$c['from']) { return ['ok' => false, 'locked' => true, 'text' => $script]; }
        // carrier adapter goes here once the owner picks one (Twilio <Say>/<Gather> or a SIP voice agent)
        return ['ok' => false, 'locked' => true, 'text' => $script];
    }
    public static function status() { return self::cfg() + ['wanted' => (int) get_option('mutqan_aicalls_wanted', 0)]; }
}
