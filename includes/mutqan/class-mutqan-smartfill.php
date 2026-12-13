<?php
/**
 * «الكتابة الذاتية» (owner, 2026-12-13): he pastes (or dictates) whatever text he has about a job — a WhatsApp chat,
 * a customer's message, his own notes — and it is sorted into the quote / invoice by itself: the customer and the
 * company data, every item with its count and price, VAT, payment, terms and notes.
 *
 * Two layers, so it never «does nothing» again:
 *  1. rules (always, instant, no AI): phones, e-mail, VAT number, CR, national address, city, district, items with
 *     their count and price, VAT wording, payment way, the terms lines;
 *  2. the AI (when a provider answers): better item names / specs and wording — but every number it returns must be
 *     in his text (a phone, a VAT number, a price), otherwise the rule-read value (or nothing) is kept.
 * When no AI provider answers (quota spent), the rules alone fill the form and he is told so.
 */
if (!defined('ABSPATH')) { exit; }

class Mutqan_SmartFill {

    const CITIES = ['مكة المكرمة' => 'مكة المكرمة', 'مكه المكرمه' => 'مكة المكرمة', 'مكة' => 'مكة المكرمة', 'مكه' => 'مكة المكرمة', 'جدة' => 'جدة', 'جده' => 'جدة',
        'الرياض' => 'الرياض', 'المدينة المنورة' => 'المدينة المنورة', 'المدينه' => 'المدينة المنورة', 'الطائف' => 'الطائف', 'رابغ' => 'رابغ', 'الدمام' => 'الدمام',
        'الخبر' => 'الخبر', 'الجموم' => 'الجموم', 'الليث' => 'الليث', 'ينبع' => 'ينبع', 'تبوك' => 'تبوك', 'أبها' => 'أبها', 'ابها' => 'أبها', 'جازان' => 'جازان', 'القصيم' => 'القصيم', 'بريدة' => 'بريدة'];
    const UNITS = 'مكيف|مكيفات|وحدة|وحدات|حبة|حبات|قطعة|قطع|جهاز|أجهزة|اجهزة|متر|م|طن|غرفة|غرف|نقطة|نقاط|لوح|ألواح|الواح|كرتون|علبة|لفة|لفات|رول|مضخة|طلمبة|كمبروسر|كمبريسور|ثلاجة|ثلاجات|سخان|كاميرا|كاميرات|خدمة|زيارة|ساعة|يوم|مشوار';

    public static function d($t) {
        return strtr((string) $t, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٫' => '.', '٬' => ',']);
    }
    private static function s($v, $n = 200) { return mb_substr(trim(preg_replace('/[ \t]+/u', ' ', is_scalar($v) ? (string) $v : '')), 0, $n); }
    private static function ptrim($v) { return (string) preg_replace('/^[\s:\/\-–—،,.]+|[\s:\/\-–—،,.]+$/u', '', (string) $v); }
    private static function num($v) { return (float) str_replace(',', '', self::d((string) $v)); }

    /** 0501234567 from any way of writing a Saudi mobile (+966 5…, 00966…, 5… with spaces/dashes). */
    public static function phone($v) {
        $x = preg_replace('/\D/', '', self::d((string) $v));
        if (preg_match('/^(?:00966|966)(5\d{8})$/', $x, $m)) { return '0' . $m[1]; }
        if (preg_match('/^0?(5\d{8})$/', $x, $m)) { return '0' . $m[1]; }
        return '';
    }

    /* ------------------------------------------------------------------ the rules */

    public static function parse($text, $kind = 'quote') {
        $raw = str_replace("\r", '', (string) $text);
        $t = self::d($raw);
        // digits split by spaces/dashes inside a long number (VAT «3001 2345 …») are joined for the number search only
        $joined = preg_replace_callback('/\d[\d \-]{8,}\d/u', function ($m) { return preg_replace('/[ \-]/', '', $m[0]); }, $t);
        $c = [];
        $used = [];   // the lines spent on the customer, so they are not read again as items

        if (preg_match('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', $t, $m)) { $c['email'] = $m[0]; }
        if (preg_match('/(?<!\d)3\d{13}3(?!\d)/', $joined, $m)) { $c['vatNo'] = $m[0]; }
        if (preg_match('/(?:سجل(?:\s*تجاري)?|س\s*\.?\s*ت|السجل|CR)\D{0,15}(\d{10})(?!\d)/u', $joined, $m)) { $c['crNo'] = $m[1]; }
        elseif (preg_match('/(?<!\d)([1247]\d{9})(?!\d)/', $joined, $m)) { $c['crNo'] = $m[1]; }
        if (preg_match_all('/(?<![\d])(?:\+?966|00966|0)?\s*5\d(?:[\s\-]?\d){7}(?!\d)/u', $t, $mm)) {
            foreach ($mm[0] as $ph) { $p = self::phone($ph); if ($p !== '') { $c['phone'] = $p; break; } }
        }
        if (preg_match('/(?:الرمز\s*البريدي|رمز\s*بريدي|الرمز|ص\s*\.?\s*ب|zip)\D{0,10}(\d{5})(?!\d)/ui', $t, $m)) { $c['zip'] = $m[1]; }
        if (preg_match('/(?:رقم\s*المبنى|رقم\s*مبنى|المبنى|مبنى)\D{0,8}(\d{4})(?!\d)/u', $t, $m)) { $c['building'] = $m[1]; }
        if (preg_match('/(?:الرقم\s*الإضافي|الرقم\s*الاضافي|رقم\s*إضافي|رقم\s*اضافي|الإضافي|الاضافي)\D{0,8}(\d{4})(?!\d)/u', $t, $m)) { $c['addNo'] = $m[1]; }
        foreach (self::CITIES as $k => $v) { if (preg_match('/(?:^|[\s،,(\-ب])' . preg_quote($k, '/') . '(?:$|[\s،,.)\-])/u', $t)) { $c['city'] = $v; break; } }
        if (preg_match('/(?:^|[\s،,])حي\s+(?:ال)?([^\s،,.\n\d]+(?:\s+(?!بمكة|بجدة|مكة|جدة|في|شارع|مبنى)[^\s،,.\n\d]+)?)/u', $t, $m)) { $d = trim($m[0]); $d = preg_replace('/^[\s،,]+/u', '', $d); $c['district'] = self::s($d, 60); }
        if (preg_match('/(?:^|[\s،,])شارع\s+((?:(?!\s(?:مبنى|رقم|الرمز|ص\s*ب|حي|بجوار|جوار))[^،,\n\d])+)/u', $t, $m)) { $c['street'] = self::s('شارع ' . trim($m[1]), 80); }

        $lines = self::lines($raw);
        foreach ($lines as $i => $ln) {
            $L = self::d($ln);
            if (empty($c['name']) && preg_match('/^[\s\-–—*•:#>]*(?:اسم\s*العميل|العميل|اسم\s*الشركة|الشركة|المؤسسة|اسم\s*المؤسسة|لصالح|السادة|السيد|المكرم|الى|إلى|العميل\s*الكريم)\s*[:\-\/]?\s*(.{2,80})$/u', $L, $m)) {
                $n = self::clean_name($m[1]); if ($n !== '') { $c['name'] = $n; $used[$i] = 1; continue; }
            }
            if (empty($c['name']) && preg_match('/^[\s\-–—*•:#>]*((?:شركة|مؤسسة|مصنع|فندق|مستشفى|مستوصف|مجمع|مطعم|مطاعم|مكتب|مدارس|مدرسة|جمعية|مركز)\s+[^\d\n]{2,70})$/u', $L, $m)) {
                $n = self::clean_name($m[1]); if ($n !== '') { $c['name'] = $n; $used[$i] = 1; continue; }
            }
            if (empty($c['responsible']) && preg_match('/^[\s\-–—*•:#>]*(?:المسؤول|المسئول|اسم\s*المسؤول|التواصل\s*مع|المهندس|م\s*\/|م\s*\.|الأستاذ|الاستاذ|أ\s*\/|أ\s*\.|مدير\s*المشتريات|المدير)\s*[:\-\/]?\s*([^\d\n،,]{2,50})/u', $L, $m)) {
                $c['responsible'] = self::s(self::ptrim($m[1]), 120); $used[$i] = 1; continue;
            }
            // a line that is only customer data (phone / VAT / CR / address / email) is not an item
            if (preg_match('/^[\s\-–—*•:#>]*(?:جوال|الجوال|رقم\s*الجوال|موبايل|هاتف|تليفون|واتس|واتساب|الرقم\s*الضريبي|رقم\s*ضريبي|ضريبي|السجل|سجل|س\s*\.?\s*ت|العنوان|الإيميل|الايميل|البريد|ايميل|العنوان\s*الوطني|الحي|حي|المدينة|الرمز|رقم\s*المبنى|المبنى|الرقم\s*الإضافي|الرقم\s*الاضافي|شارع)(?=[\s:\-،,.]|$)/u', $L)) { $used[$i] = 1; }
        }
        // a sentence like «عميل اسمه شركة النور …» inside running text
        if (empty($c['name']) && preg_match('/(?:عميل|العميل|لشركة|لمؤسسة)\s+(?:اسمه|اسمها|اسم)?\s*((?:شركة|مؤسسة|مصنع|فندق|مطعم|مستشفى|مجمع|مكتب)?\s*[^\d\n،,.]{2,50}?)(?=\s+(?:عايز|عاوز|يريد|طالب|طلب|محتاج|يحتاج|بدها|بده)|[،,.\n]|$)/u', self::d($raw), $m)) {
            $n = self::clean_name($m[1]); if ($n !== '' && mb_strlen($n) > 1) { $c['name'] = $n; }
        }

        // VAT / payment
        $tax = null; $inclusive = null;
        if (preg_match('/(?:بدون|من\s*غير|بلا|غير\s*خاضع)\s*(?:ال)?ضريب/u', $t)) { $tax = false; }
        elseif (preg_match('/(?:شامل|شاملة|شاملا|شاملاً|متضمن|مع)\s*(?:ال)?ضريب/u', $t)) { $tax = true; $inclusive = true; }
        elseif (preg_match('/(?:قبل|غير\s*شامل|غير\s*شاملة|\+)\s*(?:ال)?ضريب/u', $t)) { $tax = true; $inclusive = false; }
        $pay = '';
        foreach (['credit' => '/آجل|(?<!\p{L})اجل(?!\p{L})|على\s*الحساب|دفع\s*لاحق/u', 'transfer' => '/تحويل|حوالة|آيبان|ايبان/u', 'card' => '/شبكة|مدى|بطاقة|فيزا/u', 'cheque' => '/شيك/u', 'cash' => '/نقد|نقدي|كاش|نقدا|نقداً/u'] as $k => $re) {
            if (preg_match($re, $t)) { $pay = $k; break; }
        }

        // terms (quote) / note (invoice)
        $terms = []; $validDays = 0; $notes = [];
        foreach ($lines as $i => $ln) {
            if (isset($used[$i])) { continue; }
            $L = self::d($ln);
            if (preg_match('/^[\s\-–—*•:#>]*(?:وذلك\s*مقابل|مقابل|وصف\s*الفاتورة|البيان)\s*[:\-]?\s*(.+)$/u', $ln, $m)) { $notes[] = preg_match('/^\s*وذلك/u', $ln) ? trim($ln) : 'وذلك مقابل ' . trim($m[1]); $used[$i] = 1; continue; }
            if (preg_match('/(?:صلاحية|ساري|سارية|مدة\s*العرض)\D{0,20}(\d{1,3})\s*(?:يوم|أيام|ايام)/u', $L, $m)) { $validDays = (int) $m[1]; $used[$i] = 1; continue; }
            if (preg_match('/^[\s\-–—*•:#>]*(?:الدفع|طريقة\s*الدفع|الضمان|ضمان|مدة\s*التنفيذ|التنفيذ\s*خلال|التسليم|التوريد\s*خلال|نطاق\s*العمل|يشمل\s*العرض|العرض\s*يشمل|لا\s*يشمل|ملاحظة|ملاحظات|شروط|الشروط)/u', $L)
                || (preg_match('/(?:مقدم|دفعة|دفعات|ضمان|خلال\s+\d+\s*(?:يوم|أيام|ايام|اسبوع|أسبوع|شهر))/u', $L) && !self::looks_item($L))) {
                $used[$i] = 1;
                if (preg_match('/^[\s\-–—*•:#>]*(?:ملاحظة|ملاحظات)\s*[:\-]?\s*(.+)$/u', $ln, $m)) { $notes[] = trim($m[1]); continue; }
                $terms[] = self::term($ln);
            }
        }

        // items
        $items = [];
        foreach ($lines as $i => $ln) {
            if (isset($used[$i])) { continue; }
            foreach (self::chunks($ln) as $ch) { $it = self::item($ch); if ($it) { $items[] = $it; } }
        }
        // the same job said twice (the customer asks «غسيل 4 مكيفات», he answers «4 × غسيل مكيف بـ 80»): the priced one stays
        $first = function ($n) { $w = preg_split('/\s+/u', trim($n)); return $w[0] ?? ''; };
        $items = array_values(array_filter($items, function ($it) use ($items, $first) {
            if ($it['price'] > 0) { return true; }
            foreach ($items as $o) { if ($o['price'] > 0 && $o['qty'] == $it['qty'] && $first($o['name']) === $first($it['name'])) { return false; } }
            return true;
        }));
        $out = ['client' => array_filter($c, function ($v) { return $v !== '' && $v !== null; }), 'items' => array_slice($items, 0, 40),
            'terms' => array_values(array_unique(array_filter($terms))), 'extraNote' => self::s(implode(' — ', $notes), 800), 'note' => '', 'intro' => '',
            'pay' => $pay, 'validDays' => $validDays, 'warnings' => []];
        if ($tax !== null) { $out['tax'] = $tax; }
        if ($inclusive !== null) { $out['inclusive'] = $inclusive; }
        if ($kind === 'invoice') { $out['note'] = self::s(implode(' — ', array_merge($notes, $terms)), 400); }
        return $out;
    }

    private static function lines($raw) {
        $raw = preg_replace('/^\[?\d{1,2}[\/.]\d{1,2}[\/.]\d{2,4},?\s*\d{1,2}:\d{2}(?:\s*[صمAPap][Mm]?)?\]?\s*(?:-\s*)?(?:[^:\n]{1,30}:\s)?/mu', '', $raw);   // WhatsApp chat stamps «[13/12/2026, 4:05 م] علي: »
        $parts = preg_split('/\n|؛|;|•|·|▪|◾|✔️|✅|\*\s/u', $raw);
        $out = [];
        foreach ($parts as $p) { $p = trim(preg_replace('/^\s*(?:[-–—*#>]+|\d{1,2}\s*[-.)]\s+)/u', '', $p)); if ($p !== '' && mb_strlen($p) > 1) { $out[] = $p; } }
        return $out;
    }

    /** One line often carries several items: «2 مكيف سبليت 18 بـ 1500 و 3 مكيف شباك بـ 900». */
    private static function chunks($ln) {
        $L = self::d($ln);
        $parts = preg_split('/\s*(?:،|,|\s\+\s|(?<=\d)\s+و\s*(?=\d|[^\s]+\s+\d)|\s+و(?=\s*(?:تركيب|توريد|صيانة|غسيل|تنظيف|فك|نقل|تعبئة|شحن|تغيير|استبدال)))\s*/u', $L);
        $priced = array_filter($parts, function ($x) { return self::looks_item($x); });
        return count($priced) > 1 ? array_values($priced) : [$L];
    }

    private static function looks_item($L) {
        return (bool) preg_match('/(?:(?<!\p{L})(?:بسعر|السعر|سعر|بـ\s*\d|ب\s*\d)|\d\s*(?:ريال|ر\s*\.?\s*س|SAR|رس(?=[\s،,.:)\-]|$))|\d\s*(?:ألف|الف)|عدد\s*\d|\d+\s*(?:x|×|\*)|(?:x|×|\*)\s*\d|(?<!\d)\d+\s+(?:' . self::UNITS . ')(?=[\s،,.:)\-]|$))/ui', $L);
    }

    private static function item($L) {
        $L = trim($L);
        if ($L === '' || !self::looks_item($L)) { return null; }
        $qty = 0; $price = 0.0; $unitP = false; $totalP = false;
        // price: «بسعر 1500» «بـ 52 ألف» «1500 ريال» «السعر 900 للحبة»
        $pre = '(?<!\p{L})(?:بسعر|السعر|سعره|سعرها|سعر|بقيمة|بمبلغ|المبلغ|بـ|ب)';
        if (preg_match('/' . $pre . '\s*[:\-]?\s*(\d[\d,]*(?:\.\d+)?)\s*(ألف|الف|آلاف|الاف|k)?/ui', $L, $m)
            || preg_match('/(\d[\d,]*(?:\.\d+)?)\s*(ألف|الف|آلاف|الاف)?\s*(?:ريال|ر\s*\.?\s*س|SAR|رس(?=[\s،,.:)\-]|$))/ui', $L, $m)
            || preg_match('/(\d[\d,]*(?:\.\d+)?)\s*(ألف|الف|آلاف|الاف)(?!\w)/u', $L, $m)) {
            $price = self::num($m[1]) * (!empty($m[2]) ? 1000 : 1);
            $L2 = str_replace($m[0], ' ', $L);
        } else { $L2 = $L; }
        if (preg_match('/(?:للواحد|للحبة|للوحدة|للقطعة|للمكيف|الواحد|الحبة|للجهاز|للمتر|للغرفة|لكل)/u', $L)) { $unitP = true; }
        if (preg_match('/(?:الإجمالي|الاجمالي|إجمالي|اجمالي|الكل|للكل|المجموع|مجموع|كلهم|جميعا|جميعاً)/u', $L)) { $totalP = true; }
        // count: «عدد 3» «3 ×» «× 3» «3 مكيف»
        if (preg_match('/(?:عدد|العدد|الكمية|كمية)\s*[:\-]?\s*(\d+(?:\.\d+)?)/u', $L2, $m)) { $qty = self::num($m[1]); $L2 = str_replace($m[0], ' ', $L2); }
        elseif (preg_match('/(\d+(?:\.\d+)?)\s*(?:x|×|\*)|(?:x|×|\*)\s*(\d+(?:\.\d+)?)/ui', $L2, $m)) { $qty = self::num($m[1] !== '' ? $m[1] : $m[2]); $L2 = str_replace($m[0], ' ', $L2); }
        elseif (preg_match('/(?<![\d.])(\d+)\s+(?=(?:' . self::UNITS . ')(?=[\s،,.:)\-]|$))/u', $L2, $m)) { $qty = self::num($m[1]); $L2 = preg_replace('/' . preg_quote($m[0], '/') . '/u', ' ', $L2, 1); }
        elseif (preg_match('/^\s*(\d{1,3})\s+(?=\p{L})(?!ريال|ر\s*\.?\s*س|ألف|الف|آلاف|متر|طن|شهر|شهور|أشهر|يوم|أيام|ايام|سنة|سنوات|اسبوع|أسبوع|ساعة|ساعات|فولت|بار|جالون|حصان|وات|كيلو)/u', $L2, $m)) { $qty = self::num($m[1]); $L2 = mb_substr($L2, mb_strlen($m[0])); }
        elseif (preg_match('/(?:^|\s)(اتنين|اثنين|إثنين|ثلاث|تلات|ثلاثة|تلاتة|أربع|اربع|أربعة|اربعة|خمس|خمسة|ست|ستة|سبع|سبعة|ثمان|تمن|ثمانية|تمانية|تسع|تسعة|عشر|عشرة)\s+(?=\S)/u', $L2, $m)) {
            $w = ['اتنين' => 2, 'اثنين' => 2, 'إثنين' => 2, 'ثلاث' => 3, 'تلات' => 3, 'ثلاثة' => 3, 'تلاتة' => 3, 'أربع' => 4, 'اربع' => 4, 'أربعة' => 4, 'اربعة' => 4, 'خمس' => 5, 'خمسة' => 5, 'ست' => 6, 'ستة' => 6, 'سبع' => 7, 'سبعة' => 7, 'ثمان' => 8, 'تمن' => 8, 'ثمانية' => 8, 'تمانية' => 8, 'تسع' => 9, 'تسعة' => 9, 'عشر' => 10, 'عشرة' => 10];
            $qty = $w[$m[1]] ?? 0; $L2 = str_replace($m[0], ' ', $L2);
        }
        if ($qty <= 0) { $qty = 1; }
        if ($totalP && !$unitP && $qty > 1 && $price > 0) { $price = round($price / $qty, 4); }
        $unit = 'عدد';
        if (preg_match('/\d\s*(متر|م\.?ط|طن|ساعة|يوم|نقطة|لفة|رول|كرتون)(?!\p{L})/u', $L, $m)) { $unit = $m[1] === 'م.ط' || $m[1] === 'مط' ? 'متر' : $m[1]; }
        $name = preg_replace('/(?:ريال|ر\s*\.?\s*س|SAR|للواحد|للحبة|للوحدة|للقطعة|للجهاز|للمتر|للغرفة|لكل\s*\S+|الإجمالي|الاجمالي|إجمالي|اجمالي|للكل|المجموع|كلهم|شامل\s*(?:ال)?ضريبة|قبل\s*(?:ال)?ضريبة|بدون\s*(?:ال)?ضريبة|غير\s*شامل(?:ة)?(?:\s*(?:ال)?ضريبة)?)/ui', ' ', $L2);
        $name = preg_replace('/^.*?(?:عايز|عاوز|يريد|محتاج|طالب|ابغى|أبغى|نبغى|ابي|أبي|ابشر)\s+/u', '', $name);
        $name = preg_replace('/^\s*(?:و|عايز|عاوز|يريد|محتاج|طالب|نبغى|ابغى|أبغى|ابي|أبي|المطلوب|مطلوب|توريد\s+و\s*تركيب)\s+/u', '', $name);
        $name = self::ptrim(preg_replace('/\s{2,}/u', ' ', $name));
        $name = preg_replace('/\s+(?:بـ|ب|و)$/u', '', $name);
        if (mb_strlen($name) < 2) { return null; }
        return ['name' => self::s($name, 300), 'specs' => '', 'unit' => $unit, 'qty' => $qty, 'price' => $price > 0 ? $price : 0];
    }

    private static function term($ln) {
        $x = trim(preg_replace('/\s+/u', ' ', $ln));
        if (preg_match('/^(الدفع|طريقة\s*الدفع|الضمان|ضمان|مدة\s*التنفيذ|التسليم|نطاق\s*العمل|شروط|الشروط)\s*[:\-]?\s*(.*)$/u', $x, $m) && $m[2] !== '') {
            $k = preg_replace('/\s+/u', ' ', $m[1]); $k = $k === 'ضمان' ? 'الضمان' : $k;
            return self::s($k . ' : ' . $m[2], 600);
        }
        return self::s($x, 600);
    }

    private static function clean_name($n) {
        $n = self::d($n);
        $n = preg_replace('/(?:\s+(?:رقم|جوال|الجوال|ج\s*:|ت\s*:|هاتف|الرقم\s*الضريبي|ضريبي|سجل|س\s*\.?\s*ت|في|بمكة|بجدة)(?!\p{L}).*)$/u', '', $n);
        $n = preg_replace('/[\d+]{5,}.*$/u', '', $n);
        return self::s(self::ptrim($n), 200);
    }

    /* ------------------------------------------------------------------ rules + AI */

    public static function fill($in, $p) {
        if (!Mutqan_Policy::has_power($p, 'write')) { throw new Mutqan_Error('forbidden', 'للمالك والعمليات.', 403); }
        $kind = (($in['kind'] ?? '') === 'invoice') ? 'invoice' : 'quote';
        $text = mb_substr(trim(str_replace("\r", '', is_scalar($in['text'] ?? null) ? (string) $in['text'] : '')), 0, 8000);
        if ($text === '') { throw new Mutqan_Error('bad_input', 'الصق الكلام أو اكتبه الأول.', 400); }
        $loc = self::parse($text, $kind);
        $ai = null; $why = '';
        if (empty($in['rulesOnly']) && class_exists('Mutqan_AI')) {
            try { $ai = self::ai($text, $kind, $in, $p); } catch (Throwable $e) { $why = $e->getMessage(); }
        }
        $out = $ai ? self::merge($ai, $loc, $text) : $loc;
        $out['mode'] = $ai ? 'ai' : 'rules';
        if (!$ai) {
            $out['warnings'][] = $why !== '' ? 'الذكاء الاصطناعي مش متاح دلوقتي (' . self::s($why, 80) . ') — الكلام اتوزّع بالقواعد التلقائية، راجع أسماء الأصناف.' : 'اتوزّع بالقواعد التلقائية.';
        }
        if (!$out['items']) { $out['warnings'][] = 'ما لقيتش أصناف بسعر أو عدد في الكلام — اكتب كل صنف في سطر: «2 مكيف سبليت 18 بسعر 1500».'; }
        elseif (array_filter($out['items'], function ($x) { return $x['price'] <= 0; })) { $out['warnings'][] = 'فيه أصناف من غير سعر — اكتب السعر قبل الحفظ.'; }
        if (!empty($out['client']['vatNo']) && !preg_match('/^3\d{13}3$/', $out['client']['vatNo'])) { unset($out['client']['vatNo']); }
        $out['warnings'] = array_values(array_unique($out['warnings']));
        return $out;
    }

    private static function ai($text, $kind, $in, $p) {
        $doc = $kind === 'invoice' ? 'فاتورة' : 'عرض سعر';
        $style = '';
        if ($kind === 'quote' && class_exists('Mutqan_Quote')) {
            $sn = array_slice(array_map(function ($s) { return '- ' . mb_substr($s['text'], 0, 300); }, Mutqan_Quote::snippets()), 0, 8);
            if ($sn) { $style = "\nصيغ محفوظة يفضّلها صاحب المؤسسة (التزم بأسلوبها في الشروط):\n" . implode("\n", $sn) . "\n"; }
        }
        $prompt = "أنت مساعد مكتب في مؤسسة صيانة ومقاولات سعودية (تكييف، غرف تبريد وتجميد، كهرباء، سباكة، مضخات). صاحب المؤسسة لصق الكلام ده (ممكن يكون محادثة واتساب أو ملاحظاته) عشان يتوزع في " . $doc . ":\n«" . $text . "»\n\n"
            . "وزّع الكلام على الحقول. القواعد:\n"
            . "- لا تخترع أي رقم (جوال، رقم ضريبي، سجل، سعر، عدد) غير موجود في الكلام. الحقل اللي مش موجود يفضل فاضي.\n"
            . "- السعر كما قاله (52 ألف = 52000). لو قال سعر إجمالي لكذا قطعة اقسمه على العدد في price واكتب ده في warnings.\n"
            . "- اسم الصنف رسمي بالعربية مع الاسم الإنجليزي التقني بين قوسين عند اللزوم، والمواصفات المعروفة لهذا النوع فقط في سطور قصيرة (بدون ماركة لم يذكرها).\n"
            . "- «شامل الضريبة» inclusive=true، «قبل الضريبة/غير شامل» inclusive=false، «بدون ضريبة» tax=false، غير كده null.\n"
            . "- pay واحد من: cash, transfer, card, cheque, credit أو فاضي.\n"
            . ($kind === 'quote' ? "- terms: الدفع، مدة التنفيذ، نطاق العمل، الضمان — من كلامه فقط، بصيغة «العنوان : النص».\n" : "- note: «وذلك مقابل …» أو ملاحظة الفاتورة من كلامه.\n")
            . $style
            . "\nأعد JSON فقط:\n{\"client\":{\"name\":\"\",\"responsible\":\"\",\"phone\":\"\",\"email\":\"\",\"vatNo\":\"\",\"crNo\":\"\",\"city\":\"\",\"district\":\"\",\"street\":\"\",\"building\":\"\",\"zip\":\"\",\"addNo\":\"\"},\"items\":[{\"name\":\"\",\"specs\":\"\",\"unit\":\"عدد\",\"qty\":1,\"price\":0}],\"tax\":null,\"inclusive\":null,\"pay\":\"\",\"intro\":\"\",\"terms\":[],\"extraNote\":\"\",\"note\":\"\",\"validDays\":0,\"warnings\":[]}";
        $r = Mutqan_AI::run($prompt, ['json' => true, 'feature' => 'quote_write', 'tier' => 'high', 'long' => true, 'budget' => 40, 'max_tokens' => 3000, 'temperature' => 0.2], $p);
        $j = is_array($r['json'] ?? null) ? $r['json'] : Mutqan_AI::extract_json((string) ($r['text'] ?? ''));
        if (!is_array($j)) { throw new Mutqan_Error('ai_failed', 'رد مش مفهوم', 502); }
        $j['_provider'] = (string) ($r['provider'] ?? '');
        return $j;
    }

    /** The AI's wording, the rules' numbers: a number the AI gives is kept only when it is in his text. */
    private static function merge($j, $loc, $text) {
        $digits = preg_replace('/\D/', '', self::d($text));
        $has = function ($v) use ($digits) { $x = preg_replace('/\D/', '', self::d((string) $v)); return $x !== '' && strpos($digits, $x) !== false; };
        $said = class_exists('Mutqan_Quote') && method_exists('Mutqan_Quote', 'said_numbers') ? Mutqan_Quote::said_numbers($text) : [];
        $jc = is_array($j['client'] ?? null) ? $j['client'] : [];
        $c = $loc['client'];
        foreach (['name' => 200, 'responsible' => 120, 'city' => 60, 'district' => 60, 'street' => 80, 'email' => 120] as $k => $n) {
            $v = self::s($jc[$k] ?? '', $n); if ($v !== '' && ($k !== 'email' || filter_var($v, FILTER_VALIDATE_EMAIL))) { $c[$k] = $v; }
        }
        foreach (['vatNo' => 15, 'crNo' => 10, 'zip' => 5, 'building' => 4, 'addNo' => 4] as $k => $n) {
            if (!empty($c[$k])) { continue; }
            $v = substr(preg_replace('/\D/', '', self::d((string) ($jc[$k] ?? ''))), 0, $n); if ($v !== '' && $has($v)) { $c[$k] = $v; }
        }
        if (empty($c['phone'])) { $v = self::phone($jc['phone'] ?? ''); if ($v !== '' && $has(substr($v, 1))) { $c['phone'] = $v; } }
        $items = [];
        foreach ((array) ($j['items'] ?? []) as $i => $it) {
            if (!is_array($it)) { continue; }
            $name = self::s($it['name'] ?? '', 300); if ($name === '') { continue; }
            $mp = (float) self::num($it['price'] ?? 0); $q = max(0, (float) self::num($it['qty'] ?? 1)) ?: 1;
            $ok = $mp > 0 && array_filter($said, function ($n) use ($mp, $q) { return abs($n - $mp) <= max(0.01, $mp * 0.001) || abs($n - $mp * $q) <= max(0.01, $mp * $q * 0.001); });
            $lp = isset($loc['items'][$i]) ? (float) $loc['items'][$i]['price'] : 0;
            $items[] = ['name' => $name, 'specs' => mb_substr(trim((string) ($it['specs'] ?? '')), 0, 1500), 'unit' => self::s($it['unit'] ?? 'عدد', 20) ?: 'عدد', 'qty' => $q, 'price' => $ok ? $mp : $lp];
        }
        if (!$items) { $items = $loc['items']; }
        $out = ['client' => array_filter($c, function ($v) { return $v !== '' && $v !== null; }), 'items' => array_slice($items, 0, 40),
            'terms' => array_values(array_filter(array_map(function ($x) { return self::s($x, 600); }, (array) ($j['terms'] ?? [])))) ?: $loc['terms'],
            'intro' => mb_substr(trim((string) ($j['intro'] ?? '')), 0, 1500), 'extraNote' => self::s($j['extraNote'] ?? '', 800) ?: $loc['extraNote'],
            'note' => self::s($j['note'] ?? '', 400) ?: $loc['note'],
            'pay' => in_array($j['pay'] ?? '', ['cash', 'transfer', 'card', 'cheque', 'credit'], true) ? $j['pay'] : $loc['pay'],
            'validDays' => ($vd = (int) ($j['validDays'] ?? 0)) > 0 && $has($vd) ? $vd : $loc['validDays'],
            'warnings' => array_values(array_filter(array_map(function ($x) { return self::s($x, 200); }, (array) ($j['warnings'] ?? [])))), 'provider' => (string) ($j['_provider'] ?? '')];
        if (isset($j['tax']) && is_bool($j['tax'])) { $out['tax'] = $j['tax']; } elseif (isset($loc['tax'])) { $out['tax'] = $loc['tax']; }
        if (isset($j['inclusive']) && is_bool($j['inclusive'])) { $out['inclusive'] = $j['inclusive']; } elseif (isset($loc['inclusive'])) { $out['inclusive'] = $loc['inclusive']; }
        return $out;
    }
}
