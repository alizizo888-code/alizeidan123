<?php
if (!defined('ABSPATH')) { exit; }

/**
 * The internal engine: owner and operations commands that need no model at all.
 *
 * The usual commands ("اسند طلب 1024 لمحمود", "نضف المواقع كلها من الكاش", "الطلبات الجديدة", "فين الفنيين")
 * are recognised by plain rules here and run straight away through the same closed tool list the assistant uses.
 * No provider, no queue, no daily limit and no points, so they answer in a fraction of a second even on the day
 * every AI provider is busy. Anything the rules do not recognise goes on to the model as before.
 *
 * Changes that the assistant would ask to confirm (WhatsApp messages, DNS, settings…) still wait for «تنفيذ».
 */
final class Mutqan_Quick {

    public static function norm($s) {
        $s = mb_strtolower(trim((string) $s));
        $s = preg_replace('/[\x{064B}-\x{065F}\x{0640}]/u', '', $s);
        $s = strtr($s, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه', 'ؤ' => 'و', 'ئ' => 'ي',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9']);
        return trim(preg_replace('/\s+/u', ' ', $s));
    }

    /** The message part as the user wrote it (after «:» when there is one), not its normalised form. */
    private static function tail($text, $fallback) { $pp = preg_split('/[:،]/u', (string) $text, 2); return isset($pp[1]) && trim($pp[1]) !== '' ? trim($pp[1]) : trim((string) $fallback); }

    private static function has($n, $words) { foreach ((array) $words as $w) { if (mb_strpos($n, $w) !== false) { return true; } } return false; }

    /** What the rules understood: ['kind' => 'agent'|'ops'|'self', 'tool' => …, 'input' => […]] or null. */
    public static function match($text) {
        $n = self::norm($text);
        if ($n === '' || mb_strlen($n) > 300) { return null; }

        if (preg_match('/^(مساعده|الاوامر|اوامر|help|\?|ايه الاوامر|تقدر تعمل ايه)$/u', $n)) { return ['kind' => 'self', 'tool' => 'help', 'input' => []]; }

        // «امسح فيديوهات الغسيل» (owner, 2026-11-23): the bot stops sending video links
        if (preg_match('/(امسح|شيل|الغي|وقف)\S*\s.*(فيديو|لينكات)/u', $n) && self::has($n, ['فيديو', 'لينك'])) { return ['kind' => 'agent', 'tool' => 'kit_video', 'input' => ['clear' => true]]; }
        if (self::has($n, ['بيانات الخدمه', 'بيانات الخدمات', 'فيديوهات الغسيل', 'اسعار الاصلاح', 'اسعار القطع'])) { return ['kind' => 'agent', 'tool' => 'kit_get', 'input' => []]; }
        // ليميت الأسعار (owner/operations, 2026-11-20): ارفع / قلل / ثبت / رسمي بس / تلقائي / من 45 لـ 60 / الليميت كام
        if (self::has($n, ['ممنوع فصال', 'بدون فصال', 'من غير فصال', 'الاسعار الرسميه بس', 'الرسمي بس', 'وقف الفصال', 'اقفل الفصال'])) {
            return ['kind' => 'agent', 'tool' => 'price_band_set', 'input' => ['mode' => 'fixed']];
        }
        if (self::has($n, ['ليميت', 'ليمت', 'limit', 'المينيمم', 'الماكسيمم', 'مينيمم', 'ماكسيمم', 'حد الفصال', 'حد الاسعار', 'حدود الاسعار', 'الحد الادني', 'رنج الاسعار', 'رينج'])) {
            preg_match_all('/\d{2,3}/', $n, $nums); $nums = array_map('intval', $nums[0]);
            $in = [];
            if (preg_match('/(مينيمم|الحد الادني|الادني)\D{0,12}(\d{2,3})/u', $n, $a)) { $in['minUnit'] = (int) $a[2]; }
            if (preg_match('/(ماكسيمم|الاقصي|الحد الاعلي)\D{0,12}(\d{2,3})/u', $n, $a)) { $in['maxUnit'] = (int) $a[2]; }
            if (!$in && count($nums) >= 2 && preg_match('/(من|بين)\s*\d{2,3}\s*(ل|لـ|الي|لحد|و|-)\s*\d{2,3}/u', $n)) { $in['minUnit'] = min($nums[0], $nums[1]); $in['maxUnit'] = max($nums[0], $nums[1]); }
            if (self::has($n, ['ارفع', 'زود', 'علي ', 'عللي', 'رفع'])) { $in['step'] = $nums && !isset($in['minUnit']) ? min(50, $nums[0]) : 5; }
            elseif (self::has($n, ['قلل', 'نزل', 'خفض', 'وطي', 'نقص', 'قلل'])) { $in['step'] = -($nums && !isset($in['minUnit']) ? min(50, $nums[0]) : 5); }
            if (self::has($n, ['ثبت', 'امسك', 'ماسك'])) { $in['mode'] = 'tight'; }
            elseif (self::has($n, ['رسمي', 'فيكس', 'fixed'])) { $in['mode'] = 'fixed'; }
            elseif (self::has($n, ['تلقايي', 'اوتوماتيك', 'حسب الشغل', 'فك', 'رجعه عادي', 'رجع عادي', 'auto'])) { $in['mode'] = 'auto'; }
            elseif (self::has($n, ['مرن', 'سيبه', 'افتح'])) { $in['mode'] = 'loose'; }
            if (preg_match('/(\d{1,2})\s*(ساعه|ساعات|ساعة)/u', $n, $h)) { $in['hours'] = (int) $h[1]; }
            if (!$in) { return ['kind' => 'agent', 'tool' => 'price_band', 'input' => []]; }
            return ['kind' => 'agent', 'tool' => 'price_band_set', 'input' => $in];
        }
        if (preg_match('/^(ثبت|امسك)\s*(في)?\s*(ال)?(اسعار|سعر)/u', $n)) { return ['kind' => 'agent', 'tool' => 'price_band_set', 'input' => ['mode' => 'tight']]; }

        if (self::has($n, ['كاش', 'cache', 'الكاشات']) && self::has($n, ['نضف', 'نظف', 'امسح', 'مسح', 'فضي', 'فرغ', 'clear', 'purge', 'شيل', 'تنظيف'])) {
            $all = self::has($n, ['كل', 'المواقع', 'الشبكه', 'all']);
            return ['kind' => 'self', 'tool' => 'cache_purge', 'input' => ['all' => $all]];
        }

        if (self::has($n, ['نقاط', 'رصيد التوكن', 'التوكن', 'توكنز'])) { return ['kind' => 'self', 'tool' => 'points', 'input' => []]; }

        if (self::has($n, ['حاله الذكاء', 'المزودين', 'اختبر الذكاء', 'صحي الذكاء', 'شغل الذكاء', 'الذكاء واقف', 'جرب المزودين'])) {
            return ['kind' => 'agent', 'tool' => 'ai_engine', 'input' => ['test' => true]];
        }

        // ── «المساعد الداخلي» (owner, 2026-12-14): more commands, still with no model at all ──
        // الفني: مهامي / شغلي / طلباتي
        if (preg_match('/^(مهامي|شغلي|طلباتي|المهام بتاعتي|الشغل بتاعي|ايه شغلي)$/u', $n)) { return ['kind' => 'agent', 'tool' => 'my_jobs', 'input' => []]; }
        // الفني: في الطريق / وصلت / بدات / خلصت طلب 1024
        if (preg_match('/^(في الطريق|ماشي|طالع|اتحركت|وصلت|بدات|بشتغل|شغال|خلصت|انتهيت|تم)\s*(ل|علي)?\s*(ال)?(طلب)?\s*(رقم)?\s*#?(\d{1,10})\s*(.*)$/u', $n, $m)) {
            $st = ['في الطريق' => 'en_route', 'ماشي' => 'en_route', 'طالع' => 'en_route', 'اتحركت' => 'en_route', 'وصلت' => 'arrived', 'بدات' => 'in_progress', 'بشتغل' => 'in_progress', 'شغال' => 'in_progress', 'خلصت' => 'completed', 'انتهيت' => 'completed', 'تم' => 'completed'][$m[1]];
            return ['kind' => 'self', 'tool' => 'job', 'input' => ['number' => $m[6], 'status' => $st, 'report' => trim($m[7])]];
        }
        // الفني: مشكله في طلب 1024: القطعه ناقصه
        if (preg_match('/^(مشكله|بلاغ)\s*(في)?\s*(ال)?(طلب)?\s*#?(\d{1,10})\s*[:،,-]?\s*(.{2,300})$/u', $n, $m)) {
            return ['kind' => 'self', 'tool' => 'job_problem', 'input' => ['number' => $m[5], 'text' => self::tail($text, $m[6])]];
        }
        // ابعت (رساله) لـ عميل طلب 1024 / 05xxxxxxxx : الرساله
        if (preg_match('/^(ابعت|ارسل|راسل|كلم)\s*(رساله|واتساب|واتس)?\s*(ل|الي|لل)\s*(العميل|عميل)?\s*(بتاع)?\s*(ال)?(طلب)?\s*(رقم)?\s*#?([\d+ ]{4,16})\s*[:،,-]\s*(.{2,600})$/u', $n, $m)) {
            return ['kind' => 'self', 'tool' => 'send', 'input' => ['to' => preg_replace('/\s+/', '', $m[9]), 'byOrder' => trim($m[7]) !== '' || mb_strlen(preg_replace('/\D/', '', $m[9])) < 9, 'text' => (($pp = preg_split('/[:،,]/u', (string) $text, 2)) && isset($pp[1]) && trim($pp[1]) !== '' ? trim($pp[1]) : trim($m[10]))]];
        }
        // اجّل / انقل طلب 1024 لبكره
        if (preg_match('/^(اجل|انقل|خلي|ارحل)\s*(ال)?(طلب)?\s*(رقم)?\s*#?(\d{1,10})\s*(ل|الي)?\s*(بكره|بكرا|بعد بكره)/u', $n, $m)) {
            return ['kind' => 'self', 'tool' => 'postpone', 'input' => ['number' => $m[5], 'days' => $m[7] === 'بعد بكره' ? 2 : 1]];
        }
        // بلّغ العمليات / الفنيين: ...
        if (preg_match('/^(بلغ|بلّغ|قول|نبه|ابعت)\s*(لل)?(العمليات|عمليات|الفنيين|فنيين|المشرفين)\s*(ب|ان|:)?\s*(.{2,300})$/u', $n, $m)) {
            $role = mb_strpos($m[3], 'فني') !== false ? 'technician' : (mb_strpos($m[3], 'مشرف') !== false ? 'supervisor' : 'operations');
            return ['kind' => 'self', 'tool' => 'tell', 'input' => ['role' => $role, 'text' => self::tail($text, $m[5])]];
        }

        // اسند / اسناد / حوّل / ادّي طلب 1024 لمحمود
        if (preg_match('/(اسند|اسناد|سند|حول|ادي|اعطي|وزع|ابعت)\s*(ال)?(طلب)?\s*(رقم)?\s*#?(\d{1,10})\s*(ل|الي|علي|لل|لـ)\s*(الفني|فني)?\s*(.{2,40})$/u', $n, $m)) {
            return ['kind' => 'self', 'tool' => 'assign', 'input' => ['number' => $m[5], 'tech' => trim($m[8])]];
        }

        // امسح طلب 1024 / امسح الطلبات الملغية / امسح الطلبات التجريبية (للمالك، بتأكيد)
        if (self::has($n, ['امسح', 'احذف', 'مسح', 'حذف', 'شيل', 'الغي نهائي']) && self::has($n, ['طلب', 'الطلبات', 'طلبات'])) {
            preg_match_all('/\d{2,10}/', $n, $mm);
            $f = self::has($n, ['كل الطلبات', 'الطلبات كلها', 'جميع الطلبات']) ? 'all' : (self::has($n, ['ملغي', 'الملغيه', 'الملغاه', 'اللاغيه']) ? 'cancelled' : (self::has($n, ['تجريب', 'تجربه', 'التجربه', 'اختبار', 'test']) ? 'test' : ''));
            if ($mm[0] || $f !== '') { return ['kind' => 'agent', 'tool' => 'orders_delete', 'input' => array_filter(['numbers' => $mm[0], 'filter' => $f])]; }
        }
        // هات طلب 1024 / افتح الطلب 1024 / وريني طلب 1024 → الطلب + رابط
        if (preg_match('/(هات|هاتلي|جيب|جيبلي|افتح|افتحلي|عايز|ابغي|ابي)\s*(لي)?\s*(ال)?طلب\s*(رقم)?\s*#?(\d{2,10})/u', $n, $m)) {
            return ['kind' => 'agent', 'tool' => 'order_open', 'input' => ['ref' => $m[5]]];
        }
        // ابحث عن … / دور على … / فتش عن …
        if (preg_match('/^(ابحث|ابحثلي|دور|دورلي|فتش|search|find)\s*(لي)?\s*(عن|علي)?\s*(.{2,80})$/u', $n, $m)) {
            return ['kind' => 'agent', 'tool' => 'find', 'input' => ['q' => trim($m[4])]];
        }
        // افتح صفحة الأسعار / وديني على الخريطة
        if (preg_match('/^(افتح|افتحلي|وديني|روح|خدني|ودني)\s*(لي)?\s*(علي|ل|الي|عند)?\s*(صفحه)?\s*(.{2,60})$/u', $n, $m) && !preg_match('/طلب\s*#?\d/u', $n)) {
            return ['kind' => 'agent', 'tool' => 'find', 'input' => ['q' => trim($m[5])]];
        }
        // سعر غسيل السبليت / بكام الشباك / تسعير الكهرباء
        if (preg_match('/^(سعر|اسعار|بكام|تسعير|كام سعر)\s*(.{2,60})$/u', $n, $m)) {
            return ['kind' => 'agent', 'tool' => 'find', 'input' => ['q' => trim($m[2])]];
        }

        // طلب 1024 / تفاصيل طلب 1024 / قصة الطلب 1024
        if (preg_match('/^(تفاصيل|قصه|فين|حاله|اعرض|وريني)?\s*(ال)?طلب\s*(رقم)?\s*#?(\d{1,10})$/u', $n, $m)) {
            return ['kind' => 'ops', 'tool' => 'order_story', 'input' => ['number' => $m[4]]];
        }

        // خط سير محمود / مهام على طريق سامي / تتبع ف-03 / الخريطة الحية
        if (self::has($n, ['خط سير', 'مسار', 'تتبع', 'علي طريق', 'في طريق'])) {
            $who = trim(preg_replace('/^.*?(خط سير|مسار|تتبع|علي طريق|في طريق)\s*(الفني)?\s*(ل|لـ)?\s*/u', '', $n));
            return ['kind' => 'self', 'tool' => 'route', 'input' => ['name' => $who]];
        }
        if (self::has($n, ['الخريطه الحيه', 'مين علي الطريق', 'مين ماشي', 'فين الفنيين', 'الفنيين فين', 'مكان الفنيين', 'اماكن الفنيين', 'مواقع الفنيين'])) { return ['kind' => 'self', 'tool' => 'route', 'input' => ['name' => '']]; }
        if (self::has($n, ['فين المشرفين', 'المشرفين فين'])) { return ['kind' => 'ops', 'tool' => 'where_supervisors', 'input' => []]; }
        if (self::has($n, ['تنبيهات', 'التنبيهات', 'المشاكل', 'متاخر', 'المتاخره'])) { return ['kind' => 'ops', 'tool' => 'alerts', 'input' => []]; }
        if (self::has($n, ['فلوس', 'الايراد', 'ايرادات', 'المصاريف', 'الربح', 'الخزنه', 'الحسابات'])) {
            $days = self::has($n, ['الشهر', 'شهر']) ? 30 : (self::has($n, ['الاسبوع', 'اسبوع']) ? 7 : 1);
            return ['kind' => 'ops', 'tool' => 'money_report', 'input' => ['days' => $days]];
        }
        if (self::has($n, ['ايه اللي حصل', 'سجل', 'النشاط', 'activity'])) { return ['kind' => 'ops', 'tool' => 'activity_log', 'input' => ['hours' => 24, 'limit' => 25]]; }
        if (self::has($n, ['الوضع', 'ملخص', 'نظره عامه', 'الدنيا عامله', 'اخبار الشغل', 'تقرير اليوم'])) { return ['kind' => 'ops', 'tool' => 'ops_overview', 'input' => []]; }

        if (self::has($n, ['الطلبات', 'طلبات'])) {
            if (self::has($n, ['جديد', 'مش متوزع', 'من غير فني', 'منتظر'])) { return ['kind' => 'agent', 'tool' => 'orders_list', 'input' => ['status' => 'new', 'limit' => 15]]; }
            if (self::has($n, ['مفتوح', 'شغاله', 'الحاليه'])) { return ['kind' => 'ops', 'tool' => 'ops_overview', 'input' => []]; }
            return ['kind' => 'agent', 'tool' => 'orders_list', 'input' => ['limit' => 15]];
        }
        if (self::has($n, ['الفنيين', 'فنيين', 'الفنين'])) { return ['kind' => 'agent', 'tool' => 'techs_list', 'input' => []]; }
        if (self::has($n, ['واتساب', 'رسايل', 'رسائل', 'المحادثات'])) { return ['kind' => 'agent', 'tool' => 'wa_recent', 'input' => ['limit' => 10]]; }
        if (self::has($n, ['احصائيات', 'الارقام', 'ارقام الطلبات'])) { return ['kind' => 'agent', 'tool' => 'stats_summary', 'input' => ['days' => self::has($n, ['شهر']) ? 30 : 7]]; }
        return null;
    }

    /**
     * Runs a recognised command for the owner / operations. Returns the assistant's usual reply shape, or null when the
     * rules did not recognise the text (the caller then asks the model).
     */
    public static function try_run($text, $p, $from = 'agent') {
        $m = self::match($text);
        if (!$m) { return null; }
        $role = (string) ($p['role'] ?? '');
        if ($role === 'technician') {
            if (!in_array($m['tool'], ['my_jobs', 'job', 'job_problem', 'help'], true)) { return ['text' => 'الأمر ده للعمليات. أوامرك: مهامي — في الطريق طلب 1024 — وصلت طلب 1024 — بدأت طلب 1024 — خلصت طلب 1024 — مشكلة في طلب 1024: …', 'steps' => [], 'pending' => null, 'engine' => 'internal']; }
        } elseif (!in_array($role, ['owner', 'operations', 'supervisor'], true)) { return null; }
        // The operations manager tab is read-only: anything that changes something stays on the control assistant.
        if ($from === 'ops' && ($m['kind'] === 'agent' && Mutqan_Agent::needs_confirm($m['tool'], $m['input']) || in_array($m['tool'], ['assign', 'cache_purge'], true))) {
            return ['text' => 'ده أمر تنفيذ — اكتبه في تبويب «أوامر» وهيتنفذ على طول.', 'steps' => [], 'pending' => null, 'engine' => 'internal'];
        }
        try {
            $out = self::run($m, $p);
        } catch (Throwable $e) {
            return ['text' => 'ما اتنفذش: ' . $e->getMessage(), 'steps' => [['tool' => $m['tool'], 'status' => 'error']], 'pending' => null, 'engine' => 'internal'];
        }
        if (class_exists('Mutqan_Points')) { Mutqan_Points::internal(); }
        return $out + ['engine' => 'internal'];
    }

    private static function run($m, $p) {
        $tool = $m['tool']; $in = $m['input'];
        if ($m['kind'] === 'agent') {
            if (class_exists('Mutqan_Command') && !Mutqan_Command::allowed($tool, $p)) { throw new Exception('الأمر ده مش من صلاحياتك.'); }
            if (Mutqan_Agent::needs_confirm($tool, $in)) {
                return ['text' => 'جاهز — راجع وأكّد.', 'steps' => [['tool' => $tool, 'status' => 'pending']], 'pending' => Mutqan_Agent::park_public($tool, $in, $p)];
            }
            $out = Mutqan_Agent::run_tool($tool, $in, $p);
            Mutqan_Agent::audit_public($tool, $in, true, $p);
            $said = class_exists('Mutqan_Command') ? Mutqan_Command::say($tool, $out) : null;
            return ['text' => $said ?? self::say($tool, $out), 'steps' => [['tool' => $tool, 'status' => 'done']], 'pending' => null, 'links' => class_exists('Mutqan_Command') ? Mutqan_Command::links($tool, $out) : []];
        }
        if ($m['kind'] === 'ops') {
            $out = Mutqan_Ops::run_tool($tool, $in);
            return ['text' => self::say($tool, $out), 'steps' => [['tool' => $tool, 'status' => 'done']], 'pending' => null, 'links' => class_exists('Mutqan_Command') ? Mutqan_Command::links($tool, $out) : []];
        }
        switch ($tool) {
            case 'help': return ['text' => self::help(), 'steps' => [], 'pending' => null];
            case 'route': {
                $name = (string) ($in['name'] ?? '');
                if (preg_match('/^ف\s*-?\s*(\d{1,3})$/u', $name, $mm)) { $name = 'ف-' . str_pad($mm[1], 2, '0', STR_PAD_LEFT); }
                return ['text' => Mutqan_Route::brief(Mutqan_Route::fleet(), $name), 'steps' => [['tool' => 'fleet', 'status' => 'done']], 'pending' => null];
            }
            case 'points': {
                $s = Mutqan_Points::state();
                $t = $s['unlimited'] ? 'النقاط: بدون حد شهري.' : 'رصيد النقاط: ' . number_format($s['balance']) . ' من ' . number_format((int) $s['monthly'] + (int) $s['topup']) . ' الشهر ده.';
                return ['text' => $t . "\nاتصرف: " . number_format((int) $s['used']) . ' نقطة في ' . (int) $s['calls'] . ' طلب لـ Claude، و' . (int) $s['internal'] . ' أمر اتنفذ داخلي ببلاش.', 'steps' => [], 'pending' => null, 'points' => $s];
            }
            case 'cache_purge': {
                if (!in_array((string) ($p['role'] ?? ''), ['owner', 'operations', 'supervisor'], true)) { throw new Exception('للمالك والعمليات والمشرف فقط.'); }
                if (!empty($in['all']) && Oxygen_Network::is_hub()) {
                    $r = Oxygen_Network::purge_network();
                    Mutqan_Agent::audit_public('cache_purge', $in, true, $p);
                    return ['text' => 'اتمسح الكاش في المركز، واتبعت أمر المسح لـ ' . ($r['count'] - 1) . ' موقع تاني — كل موقع بيتأكد من المركز وبيمسح كاشه خلال ثواني.', 'steps' => [['tool' => 'cache_purge', 'status' => 'done']], 'pending' => null];
                }
                $done = Oxygen_Network::purge_local();
                Mutqan_Agent::audit_public('cache_purge', $in, true, $p);
                return ['text' => 'اتمسح كاش الموقع ده' . ($done ? ' (' . implode('، ', $done) . ')' : '') . '.', 'steps' => [['tool' => 'cache_purge', 'status' => 'done']], 'pending' => null];
            }
            case 'job': case 'job_problem': {
                $o = self::find_order($in['number']);
                if (!$o) { throw new Exception('مفيش طلب رقم ' . $in['number'] . '.'); }
                $args = $tool === 'job' ? ['id' => (string) $o['id'], 'status' => $in['status']] + ($in['report'] !== '' ? ['report' => $in['report']] : []) : ['id' => (string) $o['id'], 'text' => $in['text']];
                $out = Mutqan_Agent::run_tool($tool === 'job' ? 'job_status' : 'job_problem', $args, $p);
                $said = class_exists('Mutqan_Command') ? Mutqan_Command::say($tool === 'job' ? 'job_status' : 'job_problem', $out) : null;
                return ['text' => $said ?: 'تم ✓', 'steps' => [['tool' => $tool, 'status' => 'done']], 'pending' => null];
            }
            case 'send': {
                $phone = $in['to'];
                if (!empty($in['byOrder'])) { $o = self::find_order($in['to']); if (!$o || trim((string) ($o['clientPhone'] ?? '')) === '') { throw new Exception('مش لاقي رقم عميل للطلب ' . $in['to'] . '.'); } $phone = (string) $o['clientPhone']; }
                if (class_exists('Mutqan_Command') && !Mutqan_Command::allowed('wa_send', $p) && ($p['role'] ?? '') !== 'owner') { throw new Exception('الأمر ده مش من صلاحياتك.'); }
                return ['text' => 'جاهز — راجع الرسالة وأكّد.', 'steps' => [['tool' => 'wa_send', 'status' => 'pending']], 'pending' => Mutqan_Agent::park_public('wa_send', ['phone' => $phone, 'text' => $in['text']], $p)];
            }
            case 'postpone': {
                $o = self::find_order($in['number']);
                if (!$o) { throw new Exception('مفيش طلب رقم ' . $in['number'] . '.'); }
                $at = gmdate('c', strtotime(wp_date('Y-m-d', time() + 86400 * (int) $in['days']) . ' 10:00:00 Asia/Riyadh'));
                Mutqan_Agent::run_tool('order_update', ['id' => (string) $o['id'], 'appointmentAt' => $at], $p);
                Mutqan_Agent::audit_public('order_update', ['id' => $o['id'], 'appointmentAt' => $at], true, $p);
                return ['text' => 'تم ✓ الطلب #' . ($o['number'] ?? $in['number']) . ' اتأجل لـ' . ($in['days'] == 2 ? 'بعد بكره' : 'بكره') . ' الساعة 10 الصبح.', 'steps' => [['tool' => 'order_update', 'status' => 'done']], 'pending' => null];
            }
            case 'tell': {
                $sys = ['id' => 'system', 'role' => 'owner', 'powers' => ['read', 'write', 'manage'], 'kind' => 'user'];
                Mutqan_Store::insert('_push', ['target' => ['role' => $in['role']], 'title' => '📣 تعليمات من ' . ((string) ($p['name'] ?? '') ?: 'الإدارة'), 'body' => mb_substr($in['text'], 0, 300), 'url' => '#/notifications', 'priority' => 'high', 'event' => 'ops_note', 'from' => (string) ($p['id'] ?? 'system')], null, ['expiresAt' => gmdate('c', time() + 2 * 86400)], $sys);
                return ['text' => 'اتبعت ✓ لـ' . ['operations' => 'العمليات', 'technician' => 'الفنيين', 'supervisor' => 'المشرفين'][$in['role']] . '.', 'steps' => [['tool' => 'tell', 'status' => 'done']], 'pending' => null];
            }
            case 'assign': {
                $o = self::find_order($in['number']);
                if (!$o) { throw new Exception('مفيش طلب رقم ' . $in['number'] . '.'); }
                $techs = Mutqan_Agent::run_tool('techs_list', [], $p);
                $want = self::norm($in['tech']); $hits = [];
                foreach ($techs as $t) { $nm = self::norm($t['name']); if ($nm !== '' && (mb_strpos($nm, $want) !== false || mb_strpos($want, $nm) !== false)) { $hits[] = $t; } }
                if (!$hits) { throw new Exception('مفيش فني اسمه «' . $in['tech'] . '». الفنيين: ' . implode('، ', array_slice(array_column($techs, 'name'), 0, 12))); }
                if (count($hits) > 1) { throw new Exception('فيه أكتر من فني بالاسم ده: ' . implode('، ', array_column($hits, 'name')) . ' — اكتب الاسم كامل.'); }
                $t = $hits[0];
                Mutqan_Agent::run_tool('order_assign', ['id' => (string) $o['id'], 'techId' => $t['id']], $p);
                Mutqan_Agent::audit_public('order_assign', ['id' => $o['id'], 'techId' => $t['id']], true, $p);
                return ['text' => 'تم ✓ الطلب #' . ($o['number'] ?? $in['number']) . ' (' . ($o['clientName'] ?? 'عميل') . ') اتسند لـ ' . $t['name'] . ($t['active'] ? ' — معاه ' . $t['active'] . ' شغل مفتوح.' : '.'), 'steps' => [['tool' => 'order_assign', 'status' => 'done']], 'pending' => null];
            }
        }
        throw new Exception('أمر غير معروف.');
    }

    public static function find_order($num) {
        $num = (string) $num;
        $sys = ['id' => 'system', 'role' => 'owner', 'powers' => ['read', 'write', 'manage'], 'kind' => 'user'];
        $r = Mutqan_Store::select('orders', ['number' => $num], ['limit' => 1], $sys);
        if ($r) { return $r[0]; }
        if (is_numeric($num)) { $r = Mutqan_Store::select('orders', ['number' => (int) $num], ['limit' => 1], $sys); if ($r) { return $r[0]; } }
        $o = Mutqan_Store::get_raw('orders', $num);
        if ($o) { return $o; }
        foreach (Mutqan_Store::select('orders', [], ['order' => '-createdAt', 'limit' => 400], $sys) as $x) { if (substr((string) $x['id'], -strlen($num)) === $num) { return $x; } }
        return null;
    }

    public static function help() {
        return "أوامر بتتنفذ فورًا من غير ذكاء اصطناعي:\n"
            . "• اسند طلب 1024 لمحمود\n• طلب 1024 (قصة الطلب كاملة)\n• الطلبات الجديدة / الطلبات\n• الوضع (ملخص العمليات)\n• التنبيهات\n"
            . "• فين الفنيين / خط سير محمود / تتبع ف-03 / مهام على طريق سامي\n• الفنيين\n• فلوس النهارده / فلوس الأسبوع / فلوس الشهر\n• رسايل الواتساب\n• ايه اللي حصل (سجل 24 ساعة)\n"
            . "• هات طلب 1024 / ابحث عن العزيزية / افتح صفحة الأسعار / سعر غسيل السبليت\n• امسح طلب 1024 / امسح الطلبات الملغية (للمالك، بتأكيد)\n• الليميت كام / ارفع الليميت / قلل الليميت / ثبت الأسعار / الليميت من 45 لـ 60 / ممنوع فصال / رجّع الليميت تلقائي\n• نضف المواقع كلها من الكاش\n• حالة الذكاء (اختبار المزودين)\n• النقاط (رصيد توكن Claude)\n"
            . "• ابعت لطلب 1024: الفني في الطريق ليك (رسالة واتساب للعميل — بتستنى تنفيذ)\n• ابعت لـ 0555123456: …\n• حوّل طلب 1024 لمحمود\n• أجّل طلب 1024 لبكره\n• بلّغ العمليات: … / بلّغ الفنيين: …\n"
            . "للفني: مهامي — في الطريق طلب 1024 — وصلت طلب 1024 — بدأت طلب 1024 — خلصت طلب 1024 — مشكلة في طلب 1024: …";
    }

    /* ------------------------------------------------------------------ wording without a model */

    private static function ago($iso) {
        $t = is_numeric($iso) ? (int) $iso : strtotime((string) $iso);
        if (!$t) { return ''; }
        $d = time() - $t;
        if ($d < 60) { return 'من لحظات'; }
        if ($d < 3600) { return 'من ' . floor($d / 60) . ' دقيقة'; }
        if ($d < 86400) { return 'من ' . floor($d / 3600) . ' ساعة'; }
        return 'من ' . floor($d / 86400) . ' يوم';
    }

    public static function say($tool, $o) {
        $o = is_array($o) ? $o : [];
        switch ($tool) {
            case 'orders_list':
                if (!$o) { return 'مفيش طلبات.'; }
                return "آخر الطلبات (" . count($o) . "):\n" . implode("\n", array_map(function ($x) {
                    return '• #' . ($x['number'] ?? substr((string) ($x['id'] ?? ''), -6)) . ' ' . ($x['clientName'] ?? '') . ' — ' . (Mutqan_Ops::STATUS[$x['status'] ?? ''] ?? ($x['status'] ?? '')) . (($x['technicianId'] ?? '') !== '' ? '' : ' (من غير فني)') . ' · ' . self::ago($x['createdAt'] ?? '');
                }, $o));
            case 'techs_list':
                if (!$o) { return 'مفيش فنيين مسجلين.'; }
                return "الفنيين (" . count($o) . "):\n" . implode("\n", array_map(function ($t) {
                    return '• ' . $t['name'] . ($t['available'] ? ' ✓ متاح' : ' ✕ مش متاح') . ' · شغل مفتوح: ' . (int) $t['active'] . ($t['lastSeenAt'] ? ' · آخر ظهور ' . self::ago($t['lastSeenAt']) : '');
                }, $o));
            case 'wa_recent':
                if (!$o) { return 'مفيش محادثات واتساب.'; }
                return "آخر محادثات الواتساب:\n" . implode("\n", array_map(function ($t) {
                    return '• ' . (($t['name'] ?? '') ?: ($t['phone'] ?? '')) . (!empty($t['unread']) ? ' (' . (int) $t['unread'] . ' جديدة)' : '') . ': ' . mb_substr((string) ($t['lastText'] ?? ''), 0, 70) . ' · ' . self::ago($t['updatedAt'] ?? '');
                }, $o));
            case 'stats_summary':
                $st = []; foreach ((array) ($o['by']['status'] ?? []) as $k => $v) { $st[] = $k . ': ' . $v; }
                return 'آخر ' . (int) ($o['days'] ?? 7) . ' أيام: ' . (int) ($o['orders'] ?? 0) . " طلب\n" . implode(' · ', $st);
            case 'ai_engine':
                $lines = [];
                foreach ((array) ($o['test'] ?? []) as $id => $r) { if ($r !== 'غير مفعّل') { $lines[] = '• ' . ($o['providers'][$id]['label'] ?? $id) . ': ' . $r; } }
                return ($o['available'] ? 'محرك الذكاء مفعّل.' : 'مفيش مزود ذكاء مفعّل — حط مفتاح مجاني (Groq أو Gemini) من «إعدادات البوت».') . ($lines ? "\nنتيجة الاختبار:\n" . implode("\n", $lines) : '') . "\nالمزودين اللي نجحوا اتشالت عنهم فترة التهدئة.";
            case 'ops_overview':
                $st = []; foreach ((array) ($o['openByStatus'] ?? []) as $k => $v) { $st[] = $k . ' ' . $v; }
                $u = array_map(function ($x) { return '• #' . ($x['number'] ?? '') . ' ' . ($x['client'] ?? '') . ' مستني من ' . (int) ($x['waitingMin'] ?? 0) . ' دقيقة'; }, array_slice((array) ($o['unassigned'] ?? []), 0, 8));
                return 'الوضع ' . ($o['now'] ?? '') . ":\nالنهارده: " . (int) ($o['todayCreated'] ?? 0) . ' طلب جديد، ' . (int) ($o['todayDone'] ?? 0) . ' خلص، إيراد ' . (float) ($o['todayRevenue'] ?? 0) . " ر.س\n"
                    . 'المفتوح: ' . ($st ? implode(' · ', $st) : 'مفيش') . "\nالفنيين المتاحين: " . (int) ($o['availableTechs'] ?? 0) . ' من ' . (int) ($o['totalTechs'] ?? 0) . ' · تنبيهات: ' . (int) ($o['alertsCount'] ?? 0)
                    . ($u ? "\nمن غير فني:\n" . implode("\n", $u) : '');
            case 'alerts':
                if (!$o) { return 'مفيش تنبيهات دلوقتي ✓'; }
                $ic = ['high' => '🔴', 'mid' => '🟠', 'low' => '🟡'];
                return "التنبيهات (" . count($o) . "):\n" . implode("\n", array_map(function ($a) use ($ic) { return ($ic[$a['level'] ?? ''] ?? '•') . ' ' . ($a['text'] ?? ''); }, array_slice($o, 0, 20)));
            case 'where_techs':
                if (!$o) { return 'مفيش فنيين.'; }
                return implode("\n", array_map(function ($t) {
                    $pos = $t['position'] ?? null;
                    return '• ' . $t['name'] . ': ' . ($pos ? 'آخر موقع من ' . $pos['minutesAgo'] . ' دقيقة ' . $pos['map'] : ($t['positionNote'] ?? '')) . (!empty($t['openJobs']) ? ' · شغل: ' . implode('، ', array_map(function ($j) { return '#' . $j['number'] . ' ' . $j['status']; }, $t['openJobs'])) : '');
                }, $o));
            case 'where_supervisors':
                if (isset($o['note'])) { return $o['note']; }
                return implode("\n", array_map(function ($x) { return '• ' . $x['name'] . ' (' . $x['role'] . '): من ' . $x['minutesAgo'] . ' دقيقة ' . $x['map']; }, $o));
            case 'money_report':
                $pay = []; foreach ((array) ($o['byPayment'] ?? []) as $k => $v) { $pay[] = $k . ' ' . $v; }
                return 'الفلوس من ' . ($o['from'] ?? '') . ' لـ ' . ($o['to'] ?? '') . ":\nطلبات خلصت: " . (int) ($o['doneOrders'] ?? 0) . ' · الإيراد: ' . ($o['revenue'] ?? 0) . ' ر.س (منه مش مدفوع ' . ($o['unpaidOfDone'] ?? 0) . ")\n"
                    . 'عمولة الفنيين: ' . ($o['techCommission'] ?? 0) . ' · المصاريف: ' . ($o['expensesTotal'] ?? 0) . ' · الصافي: ' . ($o['net'] ?? 0) . ' ر.س' . ($pay ? "\nحسب الدفع: " . implode(' · ', $pay) : '') . (!empty($o['note']) ? "\n" . $o['note'] : '');
            case 'activity_log':
                $ev = $o;
                if (!$ev) { return 'مفيش نشاط في آخر 24 ساعة.'; }
                return implode("\n", array_map(function ($e) { return '• ' . ($e['at'] ?? '') . ' ' . ($e['order'] ?? '') . ' ' . ($e['what'] ?? '') . (($e['by'] ?? '') !== '' ? ' — ' . $e['by'] : ''); }, array_slice((array) $ev, 0, 25)));
            case 'order_story':
                $lines = ['طلب #' . ($o['number'] ?? '') . ' — ' . ($o['client'] ?? ($o['clientName'] ?? '')) . ' · ' . ($o['status'] ?? '')];
                foreach (['service' => 'الخدمة', 'amount' => 'المبلغ', 'tech' => 'الفني', 'address' => 'العنوان', 'payment' => 'الدفع', 'created' => 'اتسجل', 'appointment' => 'الموعد'] as $k => $l) { if (isset($o[$k]) && !is_array($o[$k]) && $o[$k] !== '') { $lines[] = $l . ': ' . $o[$k]; } }
                if (isset($o['cost']['net'])) { $lines[] = 'الصافي بعد العمولة والمصاريف: ' . $o['cost']['net'] . ' ر.س'; }
                foreach (array_slice((array) ($o['steps'] ?? []), 0, 15) as $s) { $lines[] = '• ' . ($s['at'] ?? '') . ' ' . ($s['what'] ?? '') . (($s['by'] ?? '') !== '' ? ' — ' . $s['by'] : '') . (isset($s['afterMin']) ? ' (بعد ' . $s['afterMin'] . ' دقيقة)' : ''); }
                return implode("\n", $lines);
        }
        return mb_substr(wp_json_encode($o, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), 0, 3000);
    }
}
