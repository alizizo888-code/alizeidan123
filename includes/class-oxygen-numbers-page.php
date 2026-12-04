<?php
if (!defined('ABSPATH')) { exit; }

/**
 * «أرقام خدمة العملاء» — a real, server-rendered, crawlable page that prints every one of the company's active
 * numbers as readable text with a tel: and a wa.me link beside each.
 *
 * Why it exists (owner, 2026-12-04): Google approves a call asset only once it finds that number written on the
 * advertiser's site. The app is a single-page app and printed no number at all, so every call asset but one was
 * rejected with «رقم الهاتف غير متحقَّق منه». This page gives the crawler one plain HTML page carrying all of
 * them, next to the service names the ads are bought on, and it is submitted to Search Console for indexing.
 *
 * Served at /numbers/ and /ارقامنا/ on every site of the network.
 */
class Oxygen_Numbers_Page {
    /** The services written beside the numbers — the same wording the campaigns are bought on. */
    const SERVICES = [
        'صيانة مكيفات',
        'تصليح مكيفات وإصلاح الأعطال',
        'غسيل وتنظيف مكيفات بالبخار',
        'تركيب وفك ونقل المكيفات',
        'تعبئة فريون وكشف تسريب الغاز',
        'صيانة التكييف المركزي والسبليت',
        'صيانة غرف التبريد والتجميد',
        'صيانة ثلاجات المطاعم والفنادق',
        'صيانة المستودعات المبردة والمجمدة',
        'عقود صيانة للشركات والمصانع والفنادق',
    ];

    public static function init() {
        add_action('template_redirect', [__CLASS__, 'render'], 1);
    }

    private static function wanted() {
        $p = trim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/');
        $p = rawurldecode($p);
        return in_array($p, ['numbers', 'ارقامنا', 'أرقامنا'], true);
    }

    public static function render() {
        if (!self::wanted() || !class_exists('Mutqan_Lines')) { return; }
        $list = Mutqan_Lines::public_list();
        if (!$list) { return; }

        $brand = class_exists('Oxygen_SEO_Engine') ? Oxygen_SEO_Engine::brand() : get_bloginfo('name');
        $url = home_url('/numbers/');
        $title = 'أرقام خدمة العملاء — ' . $brand . ' | صيانة مكيفات وغرف تبريد بمكة وجدة';
        $desc = 'أرقام التواصل المباشر مع ' . $brand . ' لصيانة المكيفات وغرف التبريد والتجميد في مكة المكرمة وجدة: '
            . implode('، ', array_map(function ($n) { return $n['local']; }, array_slice($list, 0, 6)))
            . '. اتصال وواتساب على مدار الساعة.';

        $e = 'esc_html';
        $ld = [
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
            '@id' => home_url('/') . '#org',
            'name' => $brand,
            'url' => home_url('/'),
            'description' => $desc,
            'areaServed' => ['مكة المكرمة', 'جدة'],
            'telephone' => array_values(array_map(function ($n) { return '+' . $n['wa']; }, $list)),
            'contactPoint' => array_values(array_map(function ($n) {
                return ['@type' => 'ContactPoint', 'telephone' => '+' . $n['wa'], 'contactType' => 'customer service', 'name' => $n['label'], 'areaServed' => 'SA', 'availableLanguage' => 'ar'];
            }, $list)),
        ];

        // This path is not a WordPress post, so the query is a 404 and core prints «noindex, follow» into wp_head —
        // which made Search Console refuse to index the page. Tell the query it is a real page and print our own robots.
        global $wp_query;
        if ($wp_query instanceof WP_Query) { $wp_query->is_404 = false; $wp_query->is_home = false; }
        remove_action('wp_head', 'wp_robots');
        remove_action('wp_head', 'rel_canonical');
        status_header(200);
        header('Content-Type: text/html; charset=utf-8');
        ob_start(); wp_head(); $head = ob_get_clean();
        ob_start(); wp_footer(); $foot = ob_get_clean();

        echo '<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
        echo '<title>' . $e($title) . '</title><meta name="description" content="' . esc_attr($desc) . '">';
        echo '<link rel="canonical" href="' . esc_url($url) . '"><meta name="robots" content="index,follow,max-image-preview:large">';
        echo '<meta property="og:type" content="website"><meta property="og:locale" content="ar_SA"><meta property="og:title" content="' . esc_attr($title) . '"><meta property="og:description" content="' . esc_attr($desc) . '"><meta property="og:url" content="' . esc_url($url) . '">';
        echo '<meta name="theme-color" content="#0ea5e9">';
        echo '<style>:root{--c:#0ea5e9}*{box-sizing:border-box}body{margin:0;font-family:system-ui,"Segoe UI",Tahoma,sans-serif;color:#0f172a;background:#f8fafc;line-height:1.9}a{color:inherit}.w{max-width:900px;margin:0 auto;padding:0 16px}header.h{background:linear-gradient(135deg,#0b1220,#0c4a6e);color:#fff;padding:48px 0 40px;text-align:center}header.h h1{font-size:clamp(22px,4.6vw,34px);margin:0 0 10px;line-height:1.5}header.h p{margin:0 auto;max-width:620px;opacity:.9;font-size:15px}h2{font-size:21px;margin:36px 0 12px}.n{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:14px 16px;margin-bottom:10px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px}.n .t{min-width:200px}.n .lbl{font-size:13px;color:#475569;margin:0 0 2px}.n .num{font-size:23px;font-weight:800;letter-spacing:1px;direction:ltr;display:inline-block;text-decoration:none}.n .b{display:inline-block;padding:9px 18px;border-radius:999px;font-weight:800;text-decoration:none;font-size:14px;margin-inline-start:8px}.b.call{background:var(--c);color:#04121f}.b.wa{background:#25d366;color:#04210f}ul.s{list-style:none;padding:0;margin:0;display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:8px}ul.s li{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:10px 14px;font-weight:700;font-size:14px}footer{margin-top:44px;background:#0b1220;color:#cbd5e1;text-align:center;padding:22px 16px;font-size:13px}</style>';
        echo $head . '<script type="application/ld+json">' . wp_json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script></head><body>';

        echo '<header class="h"><div class="w"><h1>أرقام خدمة العملاء — ' . $e($brand) . '</h1>';
        echo '<p>صيانة المكيفات وغرف التبريد والتجميد في مكة المكرمة وجدة. اضغط على أي رقم للاتصال المباشر أو راسلنا على واتساب، على مدار الساعة طوال أيام الأسبوع.</p></div></header>';

        echo '<main class="w"><h2>أرقام التواصل المباشر</h2>';
        foreach ($list as $n) {
            $tel = 'tel:+' . $n['wa'];
            echo '<div class="n"><div class="t"><p class="lbl">' . $e($n['label']) . ' · ' . $e($brand) . '</p>';
            echo '<a class="num" href="' . esc_attr($tel) . '">' . $e($n['local']) . '</a></div><div>';
            echo '<a class="b call" href="' . esc_attr($tel) . '">اتصال ' . $e($n['local']) . '</a>';
            echo '<a class="b wa" href="https://wa.me/' . esc_attr($n['wa']) . '" rel="noopener">واتساب ' . $e($n['local']) . '</a>';
            echo '</div></div>';
        }

        echo '<h2>الخدمات التي تغطيها هذه الأرقام</h2><ul class="s">';
        foreach (self::SERVICES as $s) { echo '<li>' . $e($s) . '</li>'; }
        echo '</ul>';

        echo '<h2>متى تتصل بنا؟</h2><p>إذا توقف المكيف عن التبريد أو ظهر تسريب للمياه أو ارتفعت فاتورة الكهرباء بدون سبب، أو إذا تغيّرت درجة الحرارة داخل غرفة التبريد أو التجميد وبدأت البضاعة تتأثر، فالاتصال المبكر يوفّر عليك كلفة أكبر. اتصل على أي رقم من الأرقام أعلاه ويصلك فني مختص في مكة المكرمة أو جدة.</p>';

        echo '<h2>أرقامنا كاملة</h2><p>' . $e(implode(' · ', array_map(function ($x) { return $x['local']; }, $list))) . '</p>';
        echo '<p>جميع الأرقام أعلاه تخص ' . $e($brand) . ' لخدمات صيانة المكيفات وخدمات التكييف وغرف التبريد والتجميد، وتستقبل الاتصال والواتساب.</p>';
        echo '</main>';

        echo '<footer>' . $e($brand) . ' — صيانة مكيفات وغرف تبريد · مكة المكرمة وجدة</footer>';
        echo $foot . '</body></html>';
        exit;
    }
}

Oxygen_Numbers_Page::init();
