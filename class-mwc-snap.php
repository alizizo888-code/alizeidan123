<?php
/** سناب شات أكسجين (2026-12-24): 15 صورة بالطول الكامل 1080×1920 في فولدر خاص بيه، بتتسجل مرة واحدة على السيرفر */
if (!defined('ABSPATH')) exit;
class MWC_Snap {
    const F = 'x-snapox', FLAG = 'mwc_snap_seed';
    const L = [
        'wash-01' => ['ac-wash', 'المكيف ريحته كتمة؟ يبي له غسيل.'],
        'maint-01' => ['ac-maint', 'مكيفك يبرّد شوي شوي؟ خلنا نفحصه قبل ما تزيد فريون.'],
        'install-01' => ['ac-install', 'نقلت بيت جديد؟ نفك المكيف وننقله ونركّبه لك.'],
        'tips-01' => ['tips-general', 'كم درجة مكيفك الحين؟ جرّب 24.'],
        'cold-01' => ['cold-maint', 'غرفة التبريد حرارتها طالعة؟ نفحصها قبل ما البضاعة تتأثر.'],
        'wash-02' => ['ac-wash', 'نظّف فلتر المكيف كل أسبوعين.'],
        'maint-02' => ['ac-maint', 'ينقّط موية جوا الغرفة؟ غالبًا التصريف مسدود.'],
        'install-02' => ['ac-install', 'قبل ما تركّب المكيف اختار له مكان بعيد عن الشمس.'],
        'tips-02' => ['tips-general', 'قفّل الباب والشباك وخلّ البرودة جوا.'],
        'cold-02' => ['cold-maint', 'تركيب وصيانة غرف التبريد والتجميد للمطاعم والمستودعات.'],
        'wash-03' => ['ac-wash', 'متى آخر مرة غسلت مكيفك؟'],
        'maint-03' => ['ac-maint', 'صوت المكيف مزعج بالليل؟ افصله وكلّمنا.'],
        'install-03' => ['ac-install', 'سبليت أو شباك أو مركزي؟ نركّبها كلها.'],
        'tips-03' => ['brand', 'الكشف مجاني لحد مكيفين.'],
        'maint-04' => ['ac-maint', 'المكيف يفصل لحاله؟ نعرف السبب قبل أي تغيير قطع.'],
    ];
    static function seed() {
        if (get_option(self::FLAG) || get_transient('mwc_snap_lock')) return;
        set_transient('mwc_snap_lock', 1, 300);
        $c = MWC_Status::custom(); if (!isset($c[self::F])) { $c[self::F] = '👻 سناب شات أكسجين'; update_option('mwc_status_custom', $c, false); }
        $n = 0;
        foreach (self::L as $k => $x) {
            $r = MWC_Status::store(self::F, (string) @file_get_contents(__DIR__ . '/snap/snap-' . $k . '.jpg'), 'snap-' . $k . '.jpg', ['cat' => 'ready', 'state' => 'ready', 'topic' => $x[0], 'caption' => $x[1], 'src' => 'snap']);
            if (!is_wp_error($r)) $n++;
        }
        if (!$n) { delete_transient('mwc_snap_lock'); return; }
        update_option(self::FLAG, $n, false);
        $ch = MWC_Social::chans(); $hit = false;
        foreach ($ch as &$x) if ($x['p'] === 'snapchat') { $x['mode'] = 'custom'; $x['folders'] = [self::F]; $x['vid'] = 1; $hit = true; } unset($x);
        if ($hit) MWC_Social::put_chans($ch);
        // الباقات اللي لسه ما اتشاركتش بالنص الطويل القديم: نصها يتكتب من جديد
        $p = (array) get_option(MWC_Social::PACK, []);
        foreach ($p as &$x) if (($x['p'] ?? '') === 'snapchat' && empty($x['done']) && mb_strlen($x['cap']) > 160) $x['cap'] = MWC_Social::caption($x['f'], $x['n'], 'snapchat'); unset($x);
        update_option(MWC_Social::PACK, $p, false);
        delete_transient('mwc_snap_lock');
    }
}
add_action('mwc_tick', ['MWC_Snap', 'seed'], 5);
