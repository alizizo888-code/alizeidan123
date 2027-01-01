<?php
/**
 * Article boost: on every single post (and the articles hub) — a rotating banner carousel (the live offers), a moving gallery strip
 * (the admin's media), and a floating contact button + WhatsApp button on the side. Pure inline CSS/JS, no extra requests, no AI.
 */
if (!defined('ABSPATH')) { exit; }

final class Oxygen_Article_Boost {
    public static function boot() {
        add_filter('the_content', [__CLASS__, 'content'], 30);
        add_action('wp_footer', [__CLASS__, 'floating'], 50);
        add_action('wp_head', [__CLASS__, 'mobile_template'], 99);
    }

    private static function brand() { return class_exists('Oxygen_SEO_Engine') ? Oxygen_SEO_Engine::brand() : get_bloginfo('name'); }
    private static function applies() {
        if (is_admin() || is_feed()) { return false; }
        if (is_singular('post')) { return true; }
        $hub = get_page_by_path('oxygen-seo-archive');
        return ($hub && is_page($hub->ID)) || is_home() || is_category() || is_tag();
    }
    private static function app_url() { return plugins_url('app/index.html', dirname(__DIR__) . '/oxygen-ac-automation.php') . '#/'; }

    /** WhatsApp / phone: article settings → business control → first enabled number of the app. */
    public static function contact($pid = 0) {
        // An article shows one of the company's sales numbers, chosen by the article and moved weekly (Mutqan_Lines),
        // so the numbers spread over the articles and never sit fixed. Pages that are not articles keep the site's own.
        if (!$pid && function_exists('is_singular') && is_singular('post')) { $pid = (int) get_the_ID(); }
        if ($pid && class_exists('Mutqan_Lines')) {
            $site = class_exists('Oxygen_Network') ? Oxygen_Network::current_id() : '';
            $r = method_exists('Mutqan_Lines', 'article_line') ? Mutqan_Lines::article_line($site, $pid) : Mutqan_Lines::public_for($site, $pid, 'articles');
            if ($r['wa'] !== '') { return ['wa' => $r['wa'], 'phone' => $r['phone']]; }
        }
        static $c = null; if ($c !== null) { return $c; }
        $wa = ''; $phone = '';
        if (class_exists('Oxygen_SEO_Engine')) { $s = Oxygen_SEO_Engine::settings(); $wa = preg_replace('/\D/', '', (string) ($s['wa'] ?? '')); }
        $b = get_option('oxygen_business_control', []);
        if (is_array($b)) { if (!$wa) { $wa = preg_replace('/\D/', '', (string) ($b['whatsapp'] ?? '')); } $phone = preg_replace('/[^\d+]/', '', (string) ($b['phone'] ?? '')); }
        if (class_exists('Mutqan_Store')) {
            try { $d = Mutqan_Store::peek_doc('pricing', 'contact_numbers'); if (is_array($d)) { $dw = preg_replace('/\D/', '', (string) ($d['whatsapp'] ?? '')); $dp = preg_replace('/[^\d+]/', '', (string) ($d['phone'] ?? '')); if ($dw) { $wa = $dw; } if ($dp) { $phone = $dp; } } } catch (Throwable $e) { /* optional */ }
        }
        if (!$wa && class_exists('Mutqan_Store') && class_exists('Mutqan_WA')) {
            try {
                $rows = Mutqan_Store::select('wa_numbers', [], ['limit' => 20, 'order' => 'sort'], Mutqan_WA::sys());
                foreach ((array) $rows as $r) { if (!empty($r['phone']) && empty($r['deleted']) && ($r['enabled'] ?? true) !== false) { $wa = preg_replace('/\D/', '', (string) $r['phone']); break; } }
            } catch (Throwable $e) { /* optional */ }
        }
        return $c = ['wa' => $wa, 'phone' => $phone];
    }

    /** Live offers + gallery images from the app's own collections (cached 10 minutes). */
    private static function data() {
        $k = 'oxy_boost_data_v1';
        $d = get_transient($k);
        if (is_array($d)) { return $d; }
        $d = ['offers' => [], 'imgs' => []];
        if (class_exists('Mutqan_Store') && class_exists('Mutqan_WA')) {
            try {
                $sys = Mutqan_WA::sys();
                foreach ((array) Mutqan_Store::select('offers', [], ['limit' => 12, 'order' => '-createdAt'], $sys) as $o) {
                    if (empty($o['title'])) { continue; }
                    $d['offers'][] = ['id' => (string) ($o['key'] ?? $o['id'] ?? ''), 'title' => (string) $o['title'], 'sub' => (string) ($o['sub'] ?? ''), 'price' => $o['price'] ?? '', 'old' => $o['oldPrice'] ?? '', 'img' => (string) ($o['image'] ?? ''), 'tag' => (string) ($o['tag'] ?? '')];
                    if (!empty($o['image'])) { $d['imgs'][] = (string) $o['image']; }
                }
                foreach ((array) Mutqan_Store::select('ac_media', [], ['limit' => 60, 'order' => 'sort'], $sys) as $m) { if (!empty($m['url'])) { $d['imgs'][] = (string) $m['url']; } }
            } catch (Throwable $e) { /* optional */ }
        }
        $b = get_option('oxygen_business_control', []);
        if (is_array($b) && !empty($b['gallery_urls'])) { foreach (preg_split('/\R+/', (string) $b['gallery_urls']) as $u) { $u = trim($u); if ($u) { $d['imgs'][] = $u; } } }
        $d['imgs'] = array_slice(array_values(array_unique(array_filter($d['imgs'], function ($u) { return preg_match('#^(https?:)?//|^/#', $u); }))), 0, 16);
        set_transient($k, $d, 10 * MINUTE_IN_SECONDS);
        return $d;
    }

    /** Mobile-first article template: one readable column, big type, full-width call-to-action buttons, scrollable tables. Applies to every single post. */
    public static function mobile_template() {
        if (!is_singular('post')) { return; }
        echo '<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">' . "\n";
        echo '<style id="oxy-article-tpl">'
            . 'body.single-post{overflow-x:hidden;padding-bottom:84px}'
            . 'body.single-post #secondary,body.single-post .sidebar,body.single-post .widget-area,body.single-post aside.sidebar{display:none!important}'
            . 'body.single-post #primary,body.single-post .content-area,body.single-post main,body.single-post .site-main{width:100%!important;max-width:760px!important;margin-left:auto!important;margin-right:auto!important;float:none!important}'
            . 'body.single-post article,body.single-post .entry-content,body.single-post .post-content{max-width:100%!important;padding-left:16px!important;padding-right:16px!important;box-sizing:border-box}'
            . 'body.single-post .entry-content{direction:rtl;text-align:right;font-size:17px;line-height:1.95;color:#1e293b;overflow-wrap:anywhere;word-break:normal}'
            . 'body.single-post .entry-title,body.single-post h1.entry-title,body.single-post .post-title{font-size:clamp(22px,6vw,34px)!important;line-height:1.5!important;font-weight:800;text-align:right;margin:14px 0 8px}'
            . '.entry-content h2{font-size:clamp(19px,5vw,25px);line-height:1.6;font-weight:800;color:#075985;margin:30px 0 10px;padding-right:12px;border-right:5px solid #0ea5e9}'
            . '.entry-content h3{font-size:clamp(17px,4.4vw,20px);line-height:1.6;font-weight:700;color:#0f172a;margin:20px 0 6px}'
            . '.entry-content p{margin:0 0 14px}.entry-content ul,.entry-content ol{margin:0 0 16px;padding-right:22px;padding-left:0}.entry-content li{margin-bottom:8px}'
            . '.entry-content img,.entry-content video,.entry-content iframe{max-width:100%!important;height:auto;border-radius:12px}'
            . '.entry-content table{display:block;overflow-x:auto;max-width:100%;border-collapse:collapse}.entry-content td,.entry-content th{padding:8px 10px;border:1px solid #e2e8f0}'
            . '.entry-content a{color:#0369a1;text-decoration:underline;text-underline-offset:3px}'
            . '.entry-content .oxy-seo-cta{display:flex;flex-direction:column;gap:10px;margin:18px 0;padding:0;font-size:0}'
            . '.entry-content .oxy-seo-cta a{display:block;text-align:center;text-decoration:none;font-weight:800;font-size:17px;padding:14px 16px;border-radius:14px;background:#0ea5e9;color:#fff}'
            . '.entry-content .oxy-seo-cta a+a,.entry-content .oxy-seo-cta a:nth-of-type(2){background:#25d366}'
            . '.entry-content .oxy-mainsite{position:static}.entry-content .oxy-mainsite-cta{font-size:15px}'
            . '.entry-content .oxy-seo-updated{font-size:14px}'
            . '@media(min-width:700px){.entry-content .oxy-seo-cta{flex-direction:row}.entry-content .oxy-seo-cta a{flex:1}body.single-post .entry-content{font-size:18px}}'
            . '@media(max-width:480px){body.single-post .site-header,body.single-post header.site-header{position:static!important}}'
            . '</style>' . "\n";
    }

    private static function css() {
        static $done = false; if ($done) { return ''; } $done = true;
        return '<style id="oxy-boost-css">'
            . '.oxb{--c:#0ea5e9;--d:#075985;direction:rtl;font-family:inherit;margin:22px 0}'
            . '.oxb-car{position:relative;overflow:hidden;border-radius:18px;background:linear-gradient(120deg,#0b3b73,#0a2a55 55%,#071a33);color:#fff;box-shadow:0 8px 24px rgba(7,26,51,.25)}'
            . '.oxb-track{display:flex;transition:transform .55s ease;direction:ltr}'
            . '.oxb-slide{direction:rtl;flex:0 0 100%;min-height:clamp(150px,34vw,210px);max-height:260px;padding:18px 18px 20px;position:relative;display:flex;flex-direction:column;justify-content:center;gap:6px;background-size:cover;background-position:center}'
            . '.oxb-slide::before{content:"";position:absolute;inset:0;background:linear-gradient(to left,rgba(7,26,51,.92) 40%,rgba(7,26,51,.35))}'
            . '.oxb-slide>*{position:relative}'
            . '.oxb-tag{align-self:flex-start;background:#fbbf24;color:#4a2c00;font-size:11px;font-weight:800;border-radius:99px;padding:2px 10px}'
            . '.oxb-t{font-size:19px;font-weight:800;line-height:1.5;margin:0;color:#fff}.oxb-s{font-size:13px;opacity:.85;margin:0;color:#fff}'
            . '.oxb-p{font-size:22px;font-weight:900;color:#7dd3fc}.oxb-p del{font-size:13px;opacity:.6;margin-right:8px;color:#fff}'
            . '.oxb-cta{align-self:flex-start;background:var(--c);color:#fff!important;text-decoration:none!important;border-radius:99px;padding:8px 18px;font-weight:800;font-size:14px}'
            . '.oxb-dots{position:absolute;bottom:7px;left:0;right:0;display:flex;justify-content:center;gap:6px}.oxb-dots i{width:7px;height:7px;border-radius:99px;background:rgba(255,255,255,.4);cursor:pointer}.oxb-dots i.on{background:#fff;width:18px}'
            . '.oxb-gal{overflow:hidden;border-radius:16px;background:#f0f9ff;border:1px solid #bae6fd;padding:10px 0}.oxb-gal h4{margin:0 14px 8px;font-size:14px;color:#075985}'
            . '.oxb-mq{display:flex;gap:10px;width:max-content;animation:oxbm 38s linear infinite;direction:ltr}.oxb-gal:hover .oxb-mq{animation-play-state:paused}'
            . '.oxb-mq img{width:clamp(130px,38vw,190px);height:clamp(88px,25vw,125px);object-fit:cover;border-radius:12px;flex:none;margin:0!important}'
            . '@keyframes oxbm{to{transform:translateX(-50%)}}'
            . '.oxb-fab{position:fixed;z-index:99990;left:12px;top:50%;transform:translateY(-50%);display:flex;flex-direction:column;align-items:center;gap:10px;direction:rtl}'
            . '.oxb-fab a,.oxb-fab button{width:52px;height:52px;border-radius:50%;border:0;display:flex;align-items:center;justify-content:center;color:#fff!important;box-shadow:0 6px 18px rgba(0,0,0,.28);cursor:pointer;text-decoration:none!important;transition:transform .15s}'
            . '.oxb-fab a:active,.oxb-fab button:active{transform:scale(.92)}'
            . '.oxb-main{background:var(--c);width:56px!important;height:56px!important}.oxb-wa{background:#25d366}.oxb-call{background:#0369a1}.oxb-app{background:#f59e0b}'
            . '.oxb-menu{display:flex;flex-direction:column;gap:10px}.oxb-wa{width:60px!important;height:60px!important}'
            . '.oxb-lbl{position:absolute;left:62px;background:#0f172a;color:#fff;font-size:12px;border-radius:8px;padding:3px 9px;white-space:nowrap;opacity:1;pointer-events:none;transition:opacity .15s}'
            . '.oxb-menu>div{position:relative}.oxb-menu>div:hover .oxb-lbl{opacity:1}'
            . '.oxb-home{position:fixed;z-index:99989;left:50%;transform:translateX(-50%);bottom:max(14px,env(safe-area-inset-bottom));width:48px;height:48px;display:flex;align-items:center;justify-content:center;background:#0f172a;color:#fff!important;text-decoration:none!important;border-radius:50%;box-shadow:0 6px 18px rgba(0,0,0,.35);border:2px solid #fff}.oxb-home:active{transform:translateX(-50%) scale(.92)}'
            . '.oxb-now{position:fixed;z-index:99988;right:10px;bottom:calc(86px + env(safe-area-inset-bottom,0px));display:flex;align-items:center;gap:6px;background:linear-gradient(270deg,#dc2626,#f97316);color:#fff!important;text-decoration:none!important;font-weight:800;font-size:11px;line-height:1;border-radius:99px;padding:7px 11px 7px 9px;box-shadow:0 4px 12px rgba(220,38,38,.4);direction:rtl;border:1px solid #fff}.oxb-now svg{flex:none}'
            . '.oxf{direction:rtl;margin:0 0 6px}.oxf h2.oxf-h{font-size:clamp(18px,4.8vw,23px);margin:26px 0 12px;padding:0 12px 0 0;border-right:5px solid #0ea5e9;color:#075985;line-height:1.6}'
            . '.oxf-hero{position:relative;overflow:hidden;border-radius:20px;background:linear-gradient(135deg,#0b3b73,#0c4a6e 60%,#0ea5e9);color:#fff;padding:22px 18px 20px;text-align:center;box-shadow:0 10px 26px rgba(7,26,51,.28)}'
            . '.oxf-hero .oxf-k{display:inline-block;background:#fbbf24;color:#4a2c00;font-weight:800;font-size:12px;border-radius:99px;padding:2px 12px;margin-bottom:8px}'
            . '.oxf-hero .oxf-t{font-size:clamp(20px,5.4vw,30px);font-weight:900;line-height:1.5;margin:0 0 6px;color:#fff}.oxf-hero .oxf-s{margin:0 auto 14px;max-width:560px;font-size:14px;opacity:.92;color:#fff}'
            . '.oxf-cards{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin:14px 0 0}'
            . '.oxf-card{display:flex;flex-direction:column;align-items:center;gap:4px;border-radius:16px;padding:12px 6px;color:#fff!important;text-decoration:none!important;font-weight:900;font-size:13px;box-shadow:0 6px 16px rgba(2,6,23,.18)}'
            . '.oxf-card small{font-weight:600;font-size:10px;opacity:.9}.oxf-card b{font-size:22px;line-height:1}'
            . '.oxf-c1{background:linear-gradient(135deg,#f43f5e,#db2777)}.oxf-c2{background:linear-gradient(135deg,#0ea5e9,#2563eb)}.oxf-c3{background:linear-gradient(135deg,#10b981,#16a34a)}'
            . '.oxf-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:9px}.oxf-tile{display:flex;flex-direction:column;align-items:center;gap:3px;background:#fff;border:1px solid #bae6fd;border-radius:14px;padding:10px 4px;text-align:center;text-decoration:none!important;color:#0f172a!important;font-weight:800;font-size:12px;line-height:1.4}'
            . '.oxf-tile span{font-size:24px}.oxf-tile.hot{background:linear-gradient(180deg,#e0f2fe,#fff);border-color:#38bdf8}'
            . '.oxf-dest{display:flex;flex-wrap:wrap;gap:8px}.oxf-dest a{background:#f0f9ff;border:1px solid #bae6fd;border-radius:99px;padding:6px 13px;font-size:13px;font-weight:700;color:#075985!important;text-decoration:none!important}.oxf-dest a.mk{background:#0ea5e9;border-color:#0ea5e9;color:#fff!important}'
            . '.oxf-expl{margin:34px 0 8px;padding:14px 14px 4px;border-top:3px dashed #bae6fd}.oxf-expl .oxf-h{margin-top:4px}'
            . '@media(max-width:480px){.oxf-grid{grid-template-columns:repeat(3,1fr)}.oxf-card{font-size:12px}}'
            . '@media(max-width:520px){.oxb-t{font-size:16px}.oxb-fab{left:8px}}'
            . '</style>';
    }

    private static function carousel($offset = 0) {
        $d = self::data(); $brand = self::brand(); $c = self::contact(); $app = esc_url(self::app_url());
        $slides = [];
        foreach ($d['offers'] as $o) { $slides[] = ['tag' => $o['tag'] ?: 'عرض', 'title' => $o['title'], 'sub' => $o['sub'], 'price' => $o['price'], 'old' => $o['old'], 'img' => $o['img'], 'href' => $app . 'new?offer=' . rawurlencode($o['id']), 'cta' => 'اطلب العرض الآن']; }
        if (!$slides) {
            $slides = [
                ['tag' => 'حجز سريع', 'title' => 'اطلب فني صيانة الآن بدون تسجيل', 'sub' => 'سعر واضح قبل التنفيذ وضمان على العمل — مكة وجدة', 'price' => '', 'old' => '', 'img' => '', 'href' => $app . 'new', 'cta' => 'اطلب الخدمة'],
                ['tag' => 'ضمان', 'title' => 'غسيل وصيانة المكيفات بضمان معتمد', 'sub' => 'فنيون مدرّبون وتأكيد على واتساب', 'price' => '', 'old' => '', 'img' => '', 'href' => $app . 'services', 'cta' => 'تصفح الخدمات'],
                ['tag' => 'على مدار الساعة', 'title' => 'طوارئ التسربات والكهرباء', 'sub' => 'فريق جاهز للاستجابة السريعة في مكة وجدة', 'price' => '', 'old' => '', 'img' => '', 'href' => $c['wa'] ? 'https://wa.me/' . $c['wa'] : $app . 'new', 'cta' => 'تواصل الآن'],
            ];
        }
        if ($offset && count($slides) > 1) { $o = $offset % count($slides); $slides = array_merge(array_slice($slides, $o), array_slice($slides, 0, $o)); }
        $h = '<div class="oxb oxb-car-wrap" aria-label="عروض ' . esc_attr($brand) . '"><div class="oxb-car"><div class="oxb-track">';
        foreach ($slides as $s) {
            $bg = $s['img'] ? ' style="background-image:url(' . esc_url($s['img']) . ')"' : '';
            $h .= '<div class="oxb-slide"' . $bg . '><span class="oxb-tag">' . esc_html($s['tag']) . '</span><p class="oxb-t">' . esc_html($s['title']) . '</p>'
                . ($s['sub'] ? '<p class="oxb-s">' . esc_html($s['sub']) . '</p>' : '')
                . ($s['price'] !== '' ? '<div class="oxb-p">' . esc_html($s['price']) . ' ر.س' . ($s['old'] ? '<del>' . esc_html($s['old']) . '</del>' : '') . '</div>' : '')
                . '<a class="oxb-cta" href="' . esc_url($s['href']) . '" rel="nofollow">' . esc_html($s['cta']) . '</a></div>';
        }
        $h .= '</div><div class="oxb-dots">' . str_repeat('<i></i>', count($slides)) . '</div></div></div>';
        return $h;
    }

    private static function gallery() {
        $d = self::data(); if (count($d['imgs']) < 3) { return apply_filters('oxygen_gallery_extra', ''); }
        $imgs = $d['imgs']; shuffle($imgs); $imgs = array_slice($imgs, 0, 12);
        $row = ''; foreach ($imgs as $u) { $row .= '<img src="' . esc_url($u) . '" alt="من أعمال ' . esc_attr(self::brand()) . '" loading="lazy" width="170" height="112">'; }
        return '<div class="oxb"><div class="oxb-gal"><h4>📸 من أعمالنا</h4><div class="oxb-mq">' . $row . $row . '</div></div></div>' . apply_filters('oxygen_gallery_extra', '');
    }

    /** The shop front shown at the top of every article: the same blocks as the app's home (hero + direct contact, offers banner, specialties, destinations, gallery). */
    private static function storefront($spec, $topic, $pid) {
        $brand = self::brand(); $c = self::contact(); $app = self::app_url(); $lbl = (class_exists('Oxygen_Visuals') ? (Oxygen_Visuals::specs()[$spec][0] ?? 'خدماتنا') : 'خدماتنا');
        $kw = (string) get_post_meta($pid, '_oxy_seo_kw', true);
        $msg = rawurlencode('السلام عليكم، أحتاج خدمة' . ($kw ? ' (' . $kw . ')' : '') . ' من ' . $brand);
        $wa = $c['wa'] ? 'https://wa.me/' . $c['wa'] . '?text=' . $msg : $app . 'contact';
        $tel = $c['phone'] ? 'tel:' . $c['phone'] : $app . 'contact';
        $h = '<section class="oxf" aria-label="واجهة ' . esc_attr($brand) . '">';
        $h .= '<div class="oxf-hero"><span class="oxf-k">' . esc_html($brand) . ' · مكة وجدة</span><p class="oxf-t">' . esc_html($topic) . '</p>'
            . '<p class="oxf-s">فنيون ومهندسون مختصون، حجز مباشر بلا تسجيل، وتأكيد فوري على واتساب. اتصل الآن أو اطلب فنيًا لموقعك.</p>'
            . '<div class="oxf-cards"><a class="oxf-card oxf-c1" href="' . esc_attr($tel) . '"><b>📞</b>اتصال مباشر<small>تحدث مع خدمة العملاء</small></a>'
            . '<a class="oxf-card oxf-c2" href="' . esc_url($app . 'new') . '" rel="nofollow"><b>🛠️</b>اطلب فني الآن<small>خدمة سريعة 24 ساعة</small></a>'
            . '<a class="oxf-card oxf-c3" href="' . esc_url($wa) . '" rel="nofollow noopener"><b>💬</b>تواصل واتساب<small>رد سريع وفوري</small></a></div></div>';
        $h .= self::carousel(0);
        // specialties — cooling first (the daily focus), then the rest
        $tiles = [['ac', '❄️', 'تكييف: غسيل وصيانة وتركيب', 1], ['fridge', '🧊', 'غرف التبريد والتجميد والثلاجات', 1], ['electric', '⚡', 'كهرباء', 0], ['plumbing', '🚿', 'سباكة', 0], ['appliances', '🧺', 'أجهزة منزلية', 0], ['cleaning', '🧽', 'تنظيف وتعقيم', 0],
            ['pest', '🐜', 'مكافحة الحشرات', 0], ['tanks', '🚰', 'خزانات المياه', 0], ['locks', '🔐', 'أقفال ذكية', 0], ['cameras', '📹', 'كاميرات مراقبة', 0], ['paint', '🎨', 'دهان وديكور', 0], ['tiling', '🧱', 'تبليط وترميم', 0],
            ['moving', '📦', 'نقل الأثاث', 0], ['solar', '☀️', 'طاقة شمسية', 0], ['satellite', '📡', 'دش وساتلايت', 0], ['corporate', '🏢', 'خدمات الشركات', 0]];
        $h .= '<h2 class="oxf-h">تخصصاتنا</h2><div class="oxf-grid">';
        foreach ($tiles as $t) { $h .= '<a class="oxf-tile' . ($t[3] ? ' hot' : '') . '" href="' . esc_url($app . 'new?specialty=' . $t[0]) . '" rel="nofollow"><span>' . $t[1] . '</span>' . esc_html($t[2]) . '</a>'; }
        $h .= '</div>';
        // destinations — Makkah first (70 % of the chips), then Jeddah
        $pl = @include __DIR__ . '/seo/data-places.php'; $pl = is_array($pl) ? $pl : [];
        $mk = array_slice((array) ($pl['mk_districts'] ?? []), 0, 14); $jd = array_slice((array) ($pl['jd_districts'] ?? []), 0, 6);
        $h .= '<h2 class="oxf-h">وجهاتنا: نصلك أينما كنت</h2><div class="oxf-dest"><a class="mk" href="' . esc_url(home_url('/?s=' . rawurlencode($lbl . ' مكة'))) . '">مكة المكرمة</a>';
        foreach ($mk as $d) { $h .= '<a class="mk" href="' . esc_url(home_url('/?s=' . rawurlencode($lbl . ' ' . $d))) . '">حي ' . esc_html($d) . '</a>'; }
        $h .= '<a href="' . esc_url(home_url('/?s=' . rawurlencode($lbl . ' جدة'))) . '">جدة</a>';
        foreach ($jd as $d) { $h .= '<a href="' . esc_url(home_url('/?s=' . rawurlencode($lbl . ' ' . $d))) . '">حي ' . esc_html($d) . '</a>'; }
        $h .= '</div>' . self::gallery() . '</section>';
        return $h;
    }

    public static function content($c) {
        if (!is_singular('post') || !in_the_loop() || !is_main_query() || strpos($c, 'oxb-car') !== false) { return $c; }
        $css = self::css();
        $pid = get_the_ID();
        $art = $pid && (get_post_meta($pid, '_oxy_seo_key', true) || get_post_meta($pid, '_oxy_pa_key', true));
        $hero = ''; $spec = 'general';
        if ($art && class_exists('Oxygen_Visuals')) {
            $spec = (string) get_post_meta($pid, '_oxy_pa_spec', true);
            if (!$spec || !isset(Oxygen_Visuals::specs()[$spec])) { $spec = Oxygen_Visuals::detect(get_the_title($pid) . ' ' . get_post_meta($pid, '_oxy_seo_kw', true)); }
            $c = preg_replace('#<p>\s*<img[^>]*width="1200"[^>]*height="630"[^>]*>\s*</p>#u', '', $c, 1);
            $hero = Oxygen_Visuals::hero($spec, wp_strip_all_tags(get_the_title($pid)), (string) $pid);
        }
        $last = self::carousel(1);
        $front = '';
        if ($art) {
            // articles are laid out like the app's home page: banners, offers, specialties, destinations and gallery first; the article text itself comes last
            $front = $css . self::storefront($spec, wp_strip_all_tags(get_the_title($pid)), $pid);
        } else {
            $first = self::carousel(0);
            $gal = self::gallery();
            // banner after the first paragraph
            $pos = stripos($c, '</p>');
            $c = $pos !== false ? substr($c, 0, $pos + 4) . $css . $first . substr($c, $pos + 4) : $css . $first . $c;
            // gallery before the 3rd section heading (or at the end for short posts)
            if ($gal) {
                $p = 0; $n = 0;
                while (($p = stripos($c, '<h2', $p)) !== false) { if (++$n === 3) { break; } $p += 3; }
                $c = ($n === 3 && $p !== false) ? substr($c, 0, $p) . $gal . substr($c, $p) : $c . $gal;
            }
        }
        if ($art && class_exists('Oxygen_Visuals')) {
            $cc = self::contact((int) $pid); $app = esc_url(self::app_url()); $topic = wp_strip_all_tags(get_the_title($pid));
            $lbl = Oxygen_Visuals::specs()[$spec][0] ?? 'خدماتنا';
            $caps = [['مشهد من عالم ' . $lbl . ' — خبرة تصنع الفرق', 2], ['فريق مختص بخدمة ' . $lbl . ' في مكة وجدة', 5], ['جودة وإتقان في ' . $lbl, 7]];
            $promo = Oxygen_Visuals::promo(self::brand(), $app, $cc['wa'], $cc['phone'], $topic);
            // inline figures / promo at section boundaries (counted on <h2> from the end so earlier inserts do not shift the positions)
            $heads = []; $p = 0; while (($p = stripos($c, '<h2', $p)) !== false) { $heads[] = $p; $p += 3; }
            $ins = [];
            foreach ($caps as $i => $cp) { if (isset($heads[$cp[1]])) { $ins[$heads[$cp[1]]] = Oxygen_Visuals::figure($spec, $pid . $i, $cp[0], $cp[0] . ' — ' . $topic); } }
            if (isset($heads[3])) { $ins[$heads[3]] = ($ins[$heads[3]] ?? '') . $promo; }
            krsort($ins);
            foreach ($ins as $pos => $html) { $c = substr($c, 0, $pos) . $html . substr($c, $pos); }
            $last = $promo . $last;
            $ph = class_exists('Oxygen_Visuals') ? Oxygen_Visuals::photos($spec, 4) : [];
            if ($ph) { $g = '<div class="oxb"><div class="oxb-gal"><h4>📷 صور من عالم ' . esc_html($lbl) . '</h4><div class="oxb-mq">'; foreach ($ph as $x) { $g .= '<img src="' . esc_url($x['src']) . '" alt="' . esc_attr($x['alt']) . '" loading="lazy" width="170" height="112">'; } $g .= '</div></div><p class="oxv-credit">' . esc_html($ph[0]['credit']) . '</p></div>'; $last = $g . $last; }
        }
        if ($art) {
            $expl = '<div class="oxf-expl"><h2 class="oxf-h">شرح المقال: ' . esc_html(wp_strip_all_tags(get_the_title($pid))) . '</h2></div>';
            return '<div class="oxy-art">' . $front . $expl . $hero . $c . $last . '</div>' . self::js();
        }
        return '<div class="oxy-art">' . $hero . $c . $last . '</div>' . self::js();
    }

    private static function js() {
        static $done = false; if ($done) { return ''; } $done = true;
        return '<script id="oxb-js">(function(){function init(w){var t=w.querySelector(".oxb-track"),dots=w.querySelectorAll(".oxb-dots i"),n=dots.length,i=0,timer;if(!t||n<2){if(dots[0])dots[0].className="on";return}function go(k){i=(k+n)%n;t.style.transform="translateX("+(i*100)+"%)";for(var j=0;j<n;j++)dots[j].className=j===i?"on":""}function start(){stop();timer=setInterval(function(){go(i+1)},4500)}function stop(){clearInterval(timer)}for(var j=0;j<n;j++)(function(k){dots[k].onclick=function(){go(k);start()}})(j);w.addEventListener("touchstart",stop,{passive:true});w.addEventListener("touchend",start);w.addEventListener("mouseenter",stop);w.addEventListener("mouseleave",start);go(0);start()}function run(){var a=document.querySelectorAll(".oxb-car");for(var k=0;k<a.length;k++){if(!a[k].__oxb){a[k].__oxb=1;init(a[k])}}}if(document.readyState==="loading")document.addEventListener("DOMContentLoaded",run);else run()})();</script>';
    }

    public static function floating() {
        if (!self::applies()) { return; }
        $c = self::contact(); $app = esc_url(self::app_url() . 'new');
        $title = is_singular() ? wp_strip_all_tags(get_the_title()) : '';
        $text = rawurlencode('مرحباً، أحتاج خدمة' . ($title ? ' (من مقال: ' . $title . ')' : ''));
        $wa = $c['wa'] ? 'https://wa.me/' . $c['wa'] . '?text=' . $text : '';
        $ic = [
            'chat' => '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/></svg>',
            'wa' => '<svg width="30" height="30" viewBox="0 0 24 24" fill="#fff"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.2 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.2-4.6-4.1-4.7-4.3-.1-.2-1.1-1.5-1.1-2.8s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.3 0 .5l-.3.4-.4.4c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.3 2.4 1.5.3.1.4.1.6-.1l.7-.9c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.2.1.7-.1 1.3z"/></svg>',
            'call' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/></svg>',
            'app' => '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.4-.6-.6-2.4z"/></svg>',
        ];
        $menu = '<div><a class="oxb-app" href="' . $app . '" rel="nofollow" aria-label="تقديم طلب">' . $ic['app'] . '</a><span class="oxb-lbl">تقديم طلب</span></div>';
        $contact_page = esc_url(self::app_url() . 'contact');
        $menu .= $wa
            ? '<div><a class="oxb-wa" href="' . esc_url($wa) . '" target="_blank" rel="noopener nofollow" aria-label="واتساب">' . $ic['wa'] . '</a><span class="oxb-lbl">واتساب</span></div>'
            : '<div><a class="oxb-wa" href="' . $contact_page . '" rel="nofollow" aria-label="واتساب">' . $ic['wa'] . '</a><span class="oxb-lbl">واتساب</span></div>';
        $menu .= '<div><a class="oxb-call" href="' . ($c['phone'] ? 'tel:' . esc_attr($c['phone']) : $contact_page) . '" aria-label="اتصال هاتفي">' . $ic['call'] . '</a><span class="oxb-lbl">اتصال هاتفي</span></div>';
        $home = class_exists('Oxygen_Domain_Guard') ? esc_url(Oxygen_Domain_Guard::main_url()) : esc_url(home_url('/'));
        echo self::css();
        echo '<div class="oxb-fab open" id="oxb-fab"><div class="oxb-menu">' . $menu . '</div></div>';
        $now_href = $c['wa'] ? 'https://wa.me/' . $c['wa'] . '?text=' . rawurlencode('🚨 أحتاج خدمة فورية الآن' . ($title ? ' (من مقال: ' . $title . ')' : '')) : $app;
        $bolt = '<svg width="13" height="13" viewBox="0 0 24 24" fill="#fff"><path d="M13 2 4 14h6l-1 8 9-12h-6z"/></svg>';
        echo '<a class="oxb-now" href="' . esc_url($now_href) . '"' . ($c['wa'] ? ' target="_blank" rel="noopener nofollow"' : ' rel="nofollow"') . ' aria-label="طلب خدمة فورية">' . $bolt . 'طلب خدمة فورية</a>';
        echo '<a class="oxb-home" href="' . $home . '" aria-label="الرئيسية" title="الرئيسية"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11.5 12 4l9 7.5"/><path d="M5 10v10h5v-6h4v6h5V10"/></svg></a>';
        echo self::js();
    }
}
Oxygen_Article_Boost::boot();
