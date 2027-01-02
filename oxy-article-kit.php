<?php
// ملف مولّد: tools/article-skin/build.py — عدّل هناك مش هنا.
if (!defined('ABSPATH')) { exit; }

/**
 * Landing kit for the A/C + cold-room-only sites (registry 'only' => 'cooling', owner 2026-12-11).
 *
 * The owner asked that these ten sites NOT look like the Oxygen app pages, but like the local-service sites he sent
 * (engazmakkah.com, hboob.com, an app-promo page like alarabiya.sa/nhtem, siantak.com). Four skins, one per site in
 * rotation, so neighbouring sites never share a look:
 *   engaz   — local service company: hero with call/WhatsApp, service cards, why-us, 4 steps, FAQ, district list
 *   hboob   — corporate HVAC: top bar, solution blocks, sectors, brand strip, quote CTA, articles
 *   app     — app promo: phone mockup, value props, service rows, "order from the app" CTAs
 *   siantak — fast local: badge «وصول سريع», trust badges, request builder (WhatsApp), Makkah + Jeddah districts
 *   frost   — cold rooms first (B2B): dark steel hero, room types, what we check, emergency line, then the A/C side
 *   guide   — content-first: hero with a search-like box, "دليل" guide cards per problem, then services
 *   pack    — periodic-maintenance packages (no prices): home / building / restaurant plans, each ordering in the app
 *   areas   — area-first: city tabs (Makkah / Jeddah), district grid, every specialty per city
 * Every page carries the AI assistant (the hub's chat, oxygen11.com/wp-json/oxygen/v1/chat) and every order button opens
 * the app's new-order screen with the specialty already chosen (#/new?specialty=…&kind=…&note=…&land=<site>).
 *
 * Pages served (no rewrite rules — matched on the path at init, before the app takes the root):
 *   /                          the site's home in its skin
 *   /khidma/<sid>/             one specialty (A/C wash, repair, install, buy & sell, cleaning, cold rooms…)
 *   /khidma/<sid>/<makkah|jeddah>/   the specialty in one city
 * The number shown on every page comes from the company's sales pool (Mutqan_Lines::public_for), spread by page and
 * rotated weekly like the articles, so every number gets its share of every site — old and new.
 * No invented reviews, counts or prices: the page speaks about the service, the warranty and the steps only.
 */
final class Oxy_Article_Kit {

    const P = '/home/u283616892/domains/oxygen11.com/public_html/wp-content/plugins/oxygen-ac-automation-new';
    public static $force = [];
    const MOB = '.top .navcall,.top.tn-light .nav a.navcall{color:#fff!important;background:var(--c)!important}.b.app{background:#f59e0b!important;color:#1f1300!important}@media(max-width:760px){.abody{grid-template-columns:minmax(0,1fr)!important}.abody>*{min-width:0;max-width:100%}.toc{min-width:0;max-width:100%}.hero,.hv-photo .ahero,.hv-box .ahero{padding-top:14px!important;padding-bottom:26px!important}.bx,.hcard{padding:18px 16px}.top .btns{display:grid;grid-template-columns:1fr 1fr;gap:10px}.top .btns .b{justify-content:center;padding:13px 8px;font-size:15px;text-align:center}.top .btns .b.app{grid-column:1/-1;order:-1;font-size:18px;padding:15px}.atext{padding:16px 15px}.toc:not(.abox){flex-direction:row;flex-wrap:nowrap;overflow-x:auto;gap:8px;padding:10px;align-items:center}.toc:not(.abox) b{display:none}.toc:not(.abox) a{flex:none;background:#fff;border:1px solid var(--line);border-radius:99px;padding:5px 12px;font-size:13px}.abody{margin-top:16px}.chips4{margin-top:-14px}#oxc-fab{width:48px!important;height:48px!important;font-size:22px!important;bottom:70px!important}}';
    const SKINS = ['engaz', 'hboob', 'app', 'siantak', 'frost', 'guide', 'pack', 'areas'];
    const CITIES = ['makkah' => 'مكة المكرمة', 'jeddah' => 'جدة'];
    /** what each site offers, in the order the owner listed it: A/C (install, wash, repair, buy & sell, cleaning) then cold rooms */
    const ORDER = ['ac-install', 'ac-wash', 'ac-repair', 'ac-buysell', 'ac-clean', 'ac-maint', 'ac-central', 'cold-room', 'cold-repair', 'cold-install', 'freezer-room'];

    public static function init() { add_action('init', [__CLASS__, 'route'], 1); self::article_hook(); }

    /** This site is one of the cooling-only faces. */
    public static function active($id = null) {
        if (!class_exists('Oxygen_Network')) { return false; }
        $id = $id ?: Oxygen_Network::current_id();
        return (Oxygen_Network::registry()[$id]['only'] ?? '') === 'cooling';
    }

    public static function skin($id) {
        $sat = array_values(array_filter(array_keys(Oxygen_Network::registry()), function ($k) { return self::active($k); }));
        $i = array_search($id, $sat, true);
        return self::SKINS[($i === false ? 0 : (int) $i) % count(self::SKINS)];
    }

    private static function data($name) {
        static $c = [];
        if (!isset($c[$name])) { $f = self::P . '/includes/seo/data-' . $name . '.php'; $c[$name] = is_file($f) ? (array) include $f : []; }
        return $c[$name];
    }

    public static function services() {
        $all = array_merge(self::data('services'), self::data('net-services'));
        $out = [];
        foreach (self::ORDER as $sid) { if (isset($all[$sid])) { $out[$sid] = $all[$sid]; } }
        return $out;
    }

    /** [path kind, sid, city] for a request path, or null when the kit does not serve it. */
    public static function match_path($path) {
        $path = '/' . trim((string) $path, '/');
        if ($path === '/') { return ['home', '', '']; }
        if (preg_match('#^/khidma/([a-z-]{3,20})(?:/(makkah|jeddah))?$#', $path, $m)) {
            if (!isset(self::services()[$m[1]])) { return null; }
            return ['service', $m[1], $m[2] ?? ''];
        }
        return null;
    }

    public static function route() {
        if (!self::active()) { return; }
        if (is_admin() || (defined('REST_REQUEST') && REST_REQUEST) || (defined('DOING_CRON') && DOING_CRON) || (defined('WP_CLI') && WP_CLI)) { return; }
        $m = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($m !== 'GET' && $m !== 'HEAD') { return; }
        if (!empty($_GET['site'])) { return; }
        foreach (array_keys($_GET) as $k) { if (!preg_match('/^(utm_[a-z_]+|fbclid|gclid|gbraid|wbraid|gad_source|gad_campaignid|city|ref|source|v)$/i', (string) $k)) { return; } }
        $uri = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $home = (string) parse_url(home_url('/'), PHP_URL_PATH);
        if ($home !== '/' && strpos($uri, rtrim($home, '/')) === 0) { $uri = substr($uri, strlen(rtrim($home, '/'))); }
        $r = self::match_path($uri);
        if (!$r) { return; }
        status_header(200);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: public, max-age=600');
        echo self::page($r[0], $r[1], $r[2]);
        exit;
    }

    /** The number for this page: the sales pool spread by page and rotated weekly; the site's own when the pool is empty. */
    public static function contact($id, $key) {
        if (class_exists('Mutqan_Lines')) {
            $r = Mutqan_Lines::public_for($id, (int) sprintf('%u', crc32('landing|' . $key)), 'articles');
            if (($r['wa'] ?? '') !== '') { return ['wa' => $r['wa'], 'phone' => $r['phone']]; }
        }
        $c = Oxygen_Network::contacts($id);
        $local = $c['phone'] !== '' && strpos($c['phone'], '966') === 0 ? '0' . substr($c['phone'], 3) : $c['phone'];
        return ['wa' => $c['wa'], 'phone' => $local];
    }

    /** The whole page, as HTML. Public so tests can render every skin without a web server. */
    public static function page($kind, $sid = '', $city = '', $id = null) {
        $id = $id ?: Oxygen_Network::current_id();
        $reg = Oxygen_Network::registry()[$id];
        $brand = $reg['name']; $color = $reg['color'] ?? '#0e7490';
        $skin = self::skin($id);
        $sv = self::services();
        $hook = class_exists('Oxygen_Network_SEO') && isset(Oxygen_Network_SEO::HOOKS[$id]) ? Oxygen_Network_SEO::HOOKS[$id] : 'خدمة موثوقة بضمان مكتوب';
        $cityName = $city !== '' ? self::CITIES[$city] : 'مكة المكرمة وجدة';
        $c = self::contact($id, $kind . '|' . $sid . '|' . $city);
        $s = $sid !== '' ? $sv[$sid] : null;
        $url = home_url($kind === 'home' ? '/' : '/khidma/' . $sid . '/' . ($city !== '' ? $city . '/' : ''));
        if ($s) {
            $h1 = $s['n'] . ' في ' . $cityName;
            $title = $h1 . ' | ' . $brand;
            $intro = $s['svc'] . ' في ' . $cityName . '. ' . $hook . '، والفني يشخّص ويقولك السعر قبل أي شغل.';
        } else {
            $h1 = $brand . ' لصيانة المكيفات وغرف التبريد والتجميد';
            $title = $h1 . ' في مكة وجدة';
            $intro = 'تركيب وغسيل وإصلاح وبيع وشراء وتنظيف المكيفات، وصيانة وإصلاح وتركيب غرف التبريد والتجميد في مكة المكرمة وجدة — ' . $hook . '.';
        }
        $desc = mb_substr($intro, 0, 158);
        $waText = 'السلام عليكم، أحتاج ' . ($s ? $s['n'] : 'خدمة مكيفات') . ' في ' . ($city !== '' ? self::CITIES[$city] : 'مكة/جدة') . ' — من موقع ' . $brand;
        $wa = $c['wa'] !== '' ? 'https://wa.me/' . $c['wa'] . '?text=' . rawurlencode($waText) : '';
        $tel = $c['phone'] !== '' ? 'tel:' . $c['phone'] : '';
        $ctx = compact('id', 'brand', 'color', 'skin', 'sv', 'hook', 'cityName', 'c', 's', 'sid', 'city', 'url', 'h1', 'title', 'intro', 'wa', 'tel', 'kind');

        $e = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
        $faq = $s ? (array) ($s['faq'] ?? []) : self::home_faq();
        $ld = [
            ['@context' => 'https://schema.org', '@type' => 'HVACBusiness', '@id' => home_url('/') . '#org', 'name' => $brand, 'url' => home_url('/'), 'description' => $desc, 'areaServed' => array_values(self::CITIES), 'priceRange' => '$$'] + ($c['phone'] !== '' ? ['telephone' => $c['phone']] : []),
        ];
        if ($s) { $ld[] = ['@context' => 'https://schema.org', '@type' => 'Service', 'name' => $s['n'], 'serviceType' => $s['n'], 'areaServed' => $cityName, 'provider' => ['@id' => home_url('/') . '#org'], 'description' => $s['svc']]; }
        if ($faq) { $ld[] = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(function ($f) { return ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]]; }, $faq)]; }

        $o = '<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
        $o .= '<title>' . $e($title) . '</title><meta name="description" content="' . $e($desc) . '"><link rel="canonical" href="' . $e($url) . '"><meta name="robots" content="index,follow,max-image-preview:large">';
        $o .= '<meta property="og:type" content="website"><meta property="og:locale" content="ar_SA"><meta property="og:title" content="' . $e($title) . '"><meta property="og:description" content="' . $e($desc) . '"><meta property="og:url" content="' . $e($url) . '"><meta name="theme-color" content="' . $e($color) . '">';
        $o .= '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=' . self::font($skin) . '&display=swap" rel="stylesheet">';
        $o .= '<style>' . self::css($skin, $color) . '</style>';
        foreach ($ld as $x) { $o .= '<script type="application/ld+json">' . json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>'; }
        $o .= '</head><body class="sk-' . $skin . '">';
        $o .= self::{'skin_' . $skin}($ctx, $e, $faq);
        $o .= self::float_bar($ctx, $e);
        $o .= self::assistant($ctx);
        $o .= '</body></html>';
        return $o;
    }

    private static function font($skin) {
        return ['engaz' => 'Cairo:wght@400;700;900', 'hboob' => 'Tajawal:wght@400;500;800', 'app' => 'Almarai:wght@400;700;800', 'siantak' => 'IBM+Plex+Sans+Arabic:wght@400;600;700', 'frost' => 'Readex+Pro:wght@400;600;700', 'guide' => 'Noto+Kufi+Arabic:wght@400;600;800', 'pack' => 'Changa:wght@400;600;800', 'areas' => 'El+Messiri:wght@400;600;700'][$skin];
    }

    private static function home_faq() {
        return [
            ['هل تخدمون مكة وجدة؟', 'نعم، نخدم مكة المكرمة وجدة وأحياءهما، والفني يوصلك في نفس اليوم حسب الموعد المتاح.'],
            ['هل السعر واضح قبل الشغل؟', 'نعم، الفني يشخّص ويقولك السعر قبل أي عمل، ولا يبدأ إلا بموافقتك.'],
            ['هل يوجد ضمان؟', 'كل خدمة عليها ضمان مكتوب في الفاتورة، ومدته حسب نوع الخدمة.'],
            ['هل تشترون المكيفات المستعملة؟', 'نعم، نعاين المكيف ونقيّمه ونشتريه، ونبيع مكيفات مستعملة مفحوصة بضمان.'],
            ['هل تركبون غرف تبريد وتجميد؟', 'نعم، نصمم ونركب ونصلح غرف التبريد والتجميد للمطاعم والمحلات والمستودعات.'],
        ];
    }

    /* ------------------------------------------------------------------ shared blocks */

    /** The app's new-order screen with this service already chosen, tagged with the site it came from. */
    public static function app() {
        static $u = null; if ($u !== null) { return $u; }
        foreach (['oxygen-ac-automation', 'oxygen-ac-automation-new'] as $d) { if (preg_replace('#^www\.#', '', (string) wp_parse_url(home_url('/'), PHP_URL_HOST)) !== 'oxygen11.com' && is_file(WP_PLUGIN_DIR . "/$d/app/index.html")) { return $u = plugins_url("$d/app/index.html"); } }
        return $u = home_url('/app/');
    }

    /** المجالات الجديدة مش مكيفات: كلامها وطلبها وخدماتها غير. */
    const JOBS = ['tank' => ['فني تنظيف خزانات', 'tanks', 'تنظيف خزانات المياه', 'اكتب نوع الخزان وحالته'], 'clean' => ['فريق تنظيف', 'cleaning', 'تنظيف الشقق والفلل', 'اكتب نوع المكان وما يحتاجه'], 'core' => ['فني تخريم خرسانة', '', 'تخريم الخرسانة بالكور', 'اكتب مكان الفتحة وقطرها'], 'move' => ['فريق نقل عفش', 'moving', 'نقل العفش والأثاث', 'اكتب من أين وإلى أين وحجم العفش']];
    private static $job = null;

    public static function order_link($sid, $city = '', $id = '') {
        $map = ['ac-install' => ['ac', 'install'], 'ac-wash' => ['ac', 'wash'], 'ac-clean' => ['ac', 'wash'], 'ac-repair' => ['ac', 'maintenance'], 'ac-maint' => ['ac', 'maintenance'],
            'ac-central' => ['ac', 'maintenance'], 'ac-buysell' => ['ac', ''], 'cold-room' => ['fridge', 'maintenance'], 'cold-repair' => ['fridge', 'maintenance'], 'cold-install' => ['fridge', 'install'], 'freezer-room' => ['fridge', 'maintenance']];
        if (self::$job && $sid === 'ac-maint') { return self::app() . '#/new?' . http_build_query(array_filter(['specialty' => self::$job[1], 'note' => self::$job[2], 'land' => $id])); }
        $sv = self::services(); $m = $map[$sid] ?? ['ac', ''];
        $q = ['specialty' => $m[0]];
        if ($m[1] !== '') { $q['kind'] = $m[1]; }
        if (isset($sv[$sid])) { $q['note'] = $sv[$sid]['n'] . ($city !== '' ? ' — ' . self::CITIES[$city] : ''); }
        $q['land'] = $id ?: (class_exists('Oxygen_Network') ? Oxygen_Network::current_id() : '');
        return self::app() . '#/new?' . http_build_query($q);
    }

    private static function link_svc($sid, $city = '') { return home_url('/khidma/' . $sid . '/' . ($city !== '' ? $city . '/' : '')); }

    private static function btns($x, $e, $cls = '') {
        $b = '<div class="btns ' . $cls . '">';
        if ($x['wa']) { $b .= '<a class="b wa" href="' . $e($x['wa']) . '" rel="noopener">واتساب</a>'; }
        if ($x['tel']) { $b .= '<a class="b call" href="' . $e($x['tel']) . '">اتصل الآن ' . $e($x['c']['phone']) . '</a>'; }
        $b .= '<a class="b app" href="' . $e(self::order_link($x['sid'] ?: 'ac-maint', $x['city'], $x['id'])) . '">اطلب الفني الآن</a></div>';
        return $b;
    }

    private static function cards($x, $e, $only = null) {
        $h = '<div class="cards">';
        foreach ($x['sv'] as $sid => $s) {
            if ($only && !in_array($s['spec'] ?? '', $only, true)) { continue; }
            $h .= '<a class="card" href="' . $e(self::link_svc($sid, $x['city'])) . '"><span class="ic">' . self::icon($sid) . '</span><h3>' . $e($s['n']) . '</h3><p>' . $e($s['svc']) . '</p><span class="more">التفاصيل ←</span></a>';
        }
        return $h . '</div>';
    }

    private static function steps($e) {
        $st = [['تواصل معنا', 'واتساب أو اتصال أو من التطبيق'], ['معاينة وتشخيص', 'يحدد الفني المشكلة ويخبرك بالسعر'], ['التنفيذ', 'عمل نظيف بعد موافقتك'], ['التسليم', 'تجربة أمامك قبل مغادرة الفني']];
        $h = '<ol class="steps">';
        foreach ($st as $i => $s) { $h .= '<li><b>' . ($i + 1) . '</b><h4>' . $e($s[0]) . '</h4><p>' . $e($s[1]) . '</p></li>'; }
        return $h . '</ol>';
    }

    private static function faq_block($faq, $e) {
        $h = '';
        foreach ($faq as $f) { $h .= '<details><summary>' . $e($f[0]) . '</summary><p>' . $e($f[1]) . '</p></details>'; }
        return $h;
    }

    private static function service_detail($x, $e) {
        $s = $x['s']; if (!$s) { return ''; }
        $h = '<section class="w detail"><div class="two"><div><h2>تشمل الخدمة</h2><ul class="ticks">';
        foreach ((array) ($s['items'] ?? []) as $it) { $h .= '<li>' . $e($it) . '</li>'; }
        $h .= '</ul></div><div><h2>متى تحتاجها؟</h2><ul class="dots">';
        foreach ((array) ($s['signs'] ?? []) as $it) { $h .= '<li>' . $e($it) . '</li>'; }
        $h .= '</ul></div></div>';
        if ($x['city'] === '') {
            $h .= '<p class="cities">الخدمة في: ';
            foreach (self::CITIES as $ck => $cn) { $h .= '<a href="' . $e(self::link_svc($x['sid'], $ck)) . '">' . $e($x['s']['n'] . ' في ' . $cn) . '</a> '; }
            $h .= '</p>';
        }
        return $h . '</section>';
    }

    private static function districts($x, $e, $limit = 40) {
        $h = '';
        foreach (['makkah' => 'districts', 'jeddah' => 'districts-jeddah'] as $ck => $f) {
            if ($x['city'] !== '' && $x['city'] !== $ck) { continue; }
            $d = array_slice(self::data($f), 0, $limit);
            if (!$d) { continue; }
            $h .= '<h3>أحياء ' . $e(self::CITIES[$ck]) . '</h3><p class="areas">' . $e(implode('، ', $d)) . '</p>';
        }
        return $h;
    }

    private static function posts($e, $n = 6) {
        if (!function_exists('get_posts')) { return ''; }
        $ps = get_posts(['numberposts' => $n, 'post_status' => 'publish']);
        if (!$ps) { return ''; }
        $h = '<div class="posts">';
        foreach ($ps as $p) {
            $img = function_exists('get_the_post_thumbnail_url') ? (string) get_the_post_thumbnail_url($p, 'medium') : '';
            $h .= '<a class="post" href="' . $e(get_permalink($p)) . '">' . ($img ? '<img loading="lazy" src="' . $e($img) . '" alt="">' : '<span class="ph"></span>') . '<span>' . $e(get_the_title($p)) . '</span></a>';
        }
        return $h . '</div>';
    }

    private static function footer($x, $e) {
        $h = '<footer><div class="w fcols"><div><b>' . $e($x['brand']) . '</b><p>' . $e($x['hook']) . ' — مكيفات وغرف تبريد وتجميد في مكة المكرمة وجدة.</p></div><div><b>الخدمات</b>';
        foreach (array_slice($x['sv'], 0, 6, true) as $sid => $s) { $h .= '<a href="' . $e(self::link_svc($sid)) . '">' . $e($s['n']) . '</a>'; }
        $h .= '</div><div><b>تواصل</b>' . ($x['tel'] ? '<a href="' . $e($x['tel']) . '">' . $e($x['c']['phone']) . '</a>' : '') . ($x['wa'] ? '<a href="' . $e($x['wa']) . '">واتساب</a>' : '') . '<a href="' . $e(self::app()) . '">التطبيق</a><a href="' . $e(home_url('/blog/')) . '">المقالات</a></div></div><p class="copy">© ' . gmdate('Y') . ' ' . $e($x['brand']) . '</p></footer>';
        return $h;
    }

    private static function float_bar($x, $e) {
        $spec = 'ac'; $h = '<nav class="fbar">';
        if (!self::$job) { $h .= '<a class="fq" href="https://oxygen11.com/calc/?spec=' . $spec . '" data-mq-calc="' . $spec . '" style="background:#0284c7;color:#fff">🧮 الأسعار</a>'; }
        if ($x['tel']) { $h .= '<a class="fc" href="' . $e($x['tel']) . '">📞 اتصال</a>'; }
        if ($x['wa']) { $h .= '<a class="fw" href="' . $e($x['wa']) . '" rel="noopener">واتساب</a>'; }
        $h .= '</nav>'; if (!self::$job) { $h .= '<script>window.__mqCalcEmbed=1;window.__mqCalcSpec=' . json_encode($spec) . '</script><script src="https://oxygen11.com/mq-calc.js?v=20261227e" defer></script>'; }
        return $h;
    }

    /** The AI assistant on every page: the same chat widget as the hub, talking to the hub's chat (one brain, one order flow). */
    public static function assistant($x) {
        $file = self::P . '/assets/oxygen-chat-widget.html';
        $tpl = is_readable($file) ? (string) file_get_contents($file) : '';
        if ($tpl === '') { return ''; }
        $hub = 'https://' . (class_exists('Oxygen_Network') ? Oxygen_Network::HUB_HOST : 'oxygen11.com');
        $cfg = json_encode(['endpoint' => $hub . '/wp-json/oxygen/v1/chat', 'hub' => $hub . '/wp-json/mutqan/v1', 'botName' => 'مساعد ' . $x['brand'], 'whatsapp' => $x['c']['wa']], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return str_replace('/*OXC_CONFIG*/{}', $cfg, $tpl);
    }

    private static function icon($sid) {
        $p = [
            'ac-install' => '<path d="M3 6h18v7H3z"/><path d="M7 17v3M12 17v3M17 17v3"/>',
            'ac-wash' => '<path d="M3 6h18v7H3z"/><path d="M8 16c0 2 1 3 1 3M12 16c0 2 1 3 1 3M16 16c0 2 1 3 1 3"/>',
            'ac-repair' => '<path d="M14 6a4 4 0 0 0 5 5L11 19l-3-3z"/><path d="M3 21l5-5"/>',
            'ac-buysell' => '<path d="M4 7h13l-3-3M20 17H7l3 3"/>',
            'ac-clean' => '<path d="M12 3v6M8 5l8 0M6 11h12l-1 10H7z"/>',
            'ac-maint' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M5 5l2 2M17 17l2 2M5 19l2-2M17 7l2-2"/>',
            'ac-central' => '<path d="M3 4h18v6H3zM6 10v10M18 10v10M3 20h18"/>',
            'cold-room' => '<path d="M5 3h14v18H5z"/><path d="M12 7v10M8 9l8 6M16 9l-8 6"/>',
            'cold-repair' => '<path d="M5 3h14v18H5z"/><path d="M9 12h6M12 9v6"/>',
            'cold-install' => '<path d="M4 21V8l8-5 8 5v13z"/><path d="M9 21v-6h6v6"/>',
            'freezer-room' => '<path d="M12 2v20M4 7l16 10M20 7L4 17"/>',
        ];
        return '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($p[$sid] ?? $p['ac-maint']) . '</svg>';
    }

    private static function nav($x, $e) {
        return '<nav class="nav w"><a class="logo" href="' . $e(home_url('/')) . '"><span class="dot"></span>' . $e($x['brand']) . '</a><div class="links"><a href="' . $e(home_url('/')) . '#svc">الخدمات</a><a href="' . $e(home_url('/')) . '#how">طريقة العمل</a><a href="' . $e(home_url('/blog/')) . '">المقالات</a><a href="' . $e(self::app()) . '">التطبيق</a></div>' . ($x['tel'] ? '<a class="navcall" href="' . $e($x['tel']) . '">' . $e($x['c']['phone']) . '</a>' : '') . '</nav>';
    }

    /* ------------------------------------------------------------------ skins */

    /** engazmakkah-style: local company, repeated call/WhatsApp, cards, why-us, steps, FAQ, districts. */
    private static function skin_engaz($x, $e, $faq) {
        $h = '<header class="top">' . self::nav($x, $e) . '<div class="w hero"><div><p class="kick">' . $e($x['hook']) . '</p><h1>' . $e($x['h1']) . '</h1><p class="lead">' . $e($x['intro']) . '</p>' . self::btns($x, $e) . '<ul class="badges"><li>خدمة في نفس اليوم</li><li>معاينة وتشخيص قبل السعر</li><li>ضمان مكتوب</li><li>فنيون معتمدون</li></ul></div><div class="art">' . self::art('engaz') . '</div></div></header>';
        $h .= '<main>' . self::service_detail($x, $e);
        $h .= '<section class="w" id="svc"><h2>خدمات المكيفات</h2>' . self::cards($x, $e, ['ac']) . '<h2>غرف التبريد والتجميد</h2>' . self::cards($x, $e, ['fridge']) . '</section>';
        $h .= '<section class="band"><div class="w why"><h2>ليه ' . $e($x['brand']) . '؟</h2><div class="cols4"><div><h4>تشخيص دقيق</h4><p>نقيس ونفحص قبل أي قطعة.</p></div><div><h4>سعر قبل الشغل</h4><p>تعرف التكلفة وتوافق الأول.</p></div><div><h4>نظافة المكان</h4><p>نغطي ونرتب بعد الشغل.</p></div><div><h4>ضمان مكتوب</h4><p>على نفس العطل حسب الخدمة.</p></div></div></div></section>';
        $h .= '<section class="w" id="how"><h2>طريقة العمل</h2>' . self::steps($e) . '</section>';
        $h .= '<section class="w"><h2>أسئلة شائعة</h2>' . self::faq_block($faq, $e) . '</section>';
        $h .= '<section class="w"><h2>مناطق الخدمة</h2>' . self::districts($x, $e) . self::btns($x, $e) . '</section>';
        if ($p = self::posts($e)) { $h .= '<section class="w"><h2>من مقالاتنا</h2>' . $p . '</section>'; }
        return $h . '</main>' . self::footer($x, $e);
    }

    /** hboob-style: corporate HVAC — top bar, solution blocks, sectors, brands, quote CTA, articles. */
    private static function skin_hboob($x, $e, $faq) {
        $h = '<div class="tbar"><div class="w"><span>📍 مكة المكرمة · جدة</span>' . ($x['tel'] ? '<a href="' . $e($x['tel']) . '">' . $e($x['c']['phone']) . '</a>' : '') . ($x['wa'] ? '<a href="' . $e($x['wa']) . '">واتساب المبيعات</a>' : '') . '</div></div>';
        $h .= '<header class="top">' . self::nav($x, $e) . '<div class="w hero"><div><h1>' . $e($x['h1']) . '</h1><p class="lead">' . $e($x['intro']) . '</p><div class="btns"><a class="b quote" href="' . $e($x['wa'] ?: self::app()) . '">اطلب عرض سعر</a>' . ($x['tel'] ? '<a class="b call" href="' . $e($x['tel']) . '">اتصل الآن</a>' : '') . '</div></div><div class="art">' . self::art('hboob') . '</div></div></header><main>';
        $h .= self::service_detail($x, $e);
        $h .= '<section class="w sol"><div class="solb"><h3>حلول المكيفات</h3><p>تركيب وغسيل وإصلاح وبيع وشراء وتنظيف — سبليت وشباك ومركزي.</p><a href="#svc">استكشف</a></div><div class="solb"><h3>غرف التبريد والتجميد</h3><p>تصميم وتركيب وصيانة وإصلاح للمطاعم والمحلات والمستودعات.</p><a href="' . $e(self::link_svc('cold-install')) . '">استكشف</a></div></section>';
        $h .= '<section class="w" id="svc"><h2>خدماتنا</h2>' . self::cards($x, $e) . '</section>';
        $h .= '<section class="band"><div class="w"><h2>قطاعات نخدمها</h2><div class="chips"><span>الفلل والشقق</span><span>العمائر والأبراج</span><span>المطاعم والمخابز</span><span>المحلات والسوبرماركت</span><span>المستودعات</span><span>المكاتب والشركات</span><span>المساجد</span><span>الفنادق</span></div><h2>نتعامل مع الماركات</h2><div class="chips brands"><span>كارير</span><span>جري</span><span>إل جي</span><span>سامسونج</span><span>دايكن</span><span>ميديا</span><span>تي سي إل</span><span>هايسنس</span><span>الزامل</span></div></div></section>';
        $h .= '<section class="w" id="how"><h2>من الطلب للتسليم</h2>' . self::steps($e) . '</section>';
        if ($p = self::posts($e)) { $h .= '<section class="w"><h2>المدونة</h2>' . $p . '</section>'; }
        $h .= '<section class="w"><h2>أسئلة شائعة</h2>' . self::faq_block($faq, $e) . '</section>';
        $h .= '<section class="cta"><div class="w"><h2>محتاج عرض سعر لمشروعك أو بيتك؟</h2>' . self::btns($x, $e) . '</div></section>';
        return $h . '</main>' . self::footer($x, $e);
    }

    /** app-promo style: phone mockup, value props, service rows, order from the app. */
    private static function skin_app($x, $e, $faq) {
        $rows = '';
        foreach (array_slice($x['sv'], 0, 6, true) as $sid => $s) { $rows .= '<a class="srow" href="' . $e(self::link_svc($sid, $x['city'])) . '"><span class="ic">' . self::icon($sid) . '</span><span><b>' . $e($s['n']) . '</b><small>' . $e(mb_substr($s['svc'], 0, 60)) . '</small></span></a>'; }
        $h = '<header class="top">' . self::nav($x, $e) . '<div class="w hero"><div><p class="kick">لا تشيل هم، إحنا نهتم</p><h1>' . $e($x['h1']) . '</h1><p class="lead">' . $e($x['intro']) . '</p><div class="btns"><a class="b app" href="' . $e(self::app()) . '">افتح التطبيق واطلب</a>' . ($x['wa'] ? '<a class="b wa" href="' . $e($x['wa']) . '">واتساب</a>' : '') . '</div></div><div class="phone"><div class="scr"><div class="sbar">' . $e($x['brand']) . '</div>' . $rows . '</div></div></div></header><main>';
        $h .= self::service_detail($x, $e);
        $h .= '<section class="w props"><div><h4>الجودة</h4><p>فنيون مدرّبون وقطع أصلية.</p></div><div><h4>الراحة</h4><p>اطلب وتابع طلبك من جوالك.</p></div><div><h4>الأسعار</h4><p>السعر واضح قبل الشغل.</p></div><div><h4>خدمة العملاء</h4><p>رد سريع على الواتساب.</p></div></section>';
        $h .= '<section class="w" id="svc"><h2>كل خدماتنا</h2>' . self::cards($x, $e) . '</section>';
        $h .= '<section class="band"><div class="w"><h2>من التطبيق تقدر</h2><ul class="feat"><li>تختار الخدمة ونوع المكيف وعدده</li><li>تحدد الموعد والموقع على الخريطة</li><li>تتابع الفني خطوة بخطوة</li><li>تشوف الفاتورة والضمان في أي وقت</li></ul><a class="b app" href="' . $e(self::app()) . '">ابدأ الآن مجانًا</a></div></section>';
        $h .= '<section class="w" id="how"><h2>طريقة العمل</h2>' . self::steps($e) . '</section><section class="w"><h2>أسئلة شائعة</h2>' . self::faq_block($faq, $e) . '</section>';
        if ($p = self::posts($e, 4)) { $h .= '<section class="w"><h2>اعرف كل جديد</h2>' . $p . '</section>'; }
        return $h . '</main>' . self::footer($x, $e);
    }

    /** siantak-style: fast local service, badge, trust badges, request builder that writes the WhatsApp message, districts. */
    private static function skin_siantak($x, $e, $faq) {
        $opts = ''; foreach ($x['sv'] as $sid => $s) { $opts .= '<option' . ($sid === $x['sid'] ? ' selected' : '') . '>' . $e($s['n']) . '</option>'; }
        $h = '<header class="top">' . self::nav($x, $e) . '<div class="w hero center"><span class="pill">⚡ وصول سريع — خدمة على مدار اليوم</span><h1>' . $e($x['h1']) . '</h1><p class="lead">' . $e($x['intro']) . '</p>' . self::btns($x, $e) . '<ul class="badges"><li>ضمان مكتوب</li><li>قطع أصلية</li><li>فنيون معتمدون</li><li>طوارئ غرف التبريد</li></ul></div></header><main>';
        $h .= self::service_detail($x, $e);
        $h .= '<section class="w" id="svc"><h2>خدماتنا</h2>' . self::cards($x, $e) . '</section>';
        $h .= '<section class="band"><div class="w"><h2>اطلب في 4 خطوات</h2><form class="rb" onsubmit="return mqSend(this)"><label>الخدمة<select name="s">' . $opts . '</select></label><label>المشكلة / التفاصيل<input name="p" placeholder="مثال: ٣ مكيفات سبليت ما تبرد"></label><label>الاستعجال<select name="u"><option>اليوم</option><option>بكرة</option><option>موعد يناسبني</option></select></label><label>المدينة<select name="c"><option' . ($x['city'] === 'makkah' ? ' selected' : '') . '>مكة المكرمة</option><option' . ($x['city'] === 'jeddah' ? ' selected' : '') . '>جدة</option></select></label><button class="b wa" type="submit">أرسل الطلب على واتساب</button><p class="note">الفني يأكد السعر بعد المعاينة — لا تبدأ أي خدمة إلا بموافقتك.</p></form></div></section>';
        $h .= '<script>function mqSend(f){var t="السلام عليكم، أحتاج "+f.s.value+" — "+(f.p.value||"")+" — "+f.u.value+" — "+f.c.value+" (من موقع ' . $e($x['brand']) . ')";var u=' . json_encode($x['c']['wa'] ? 'https://wa.me/' . $x['c']['wa'] . '?text=' : '') . ';if(u){location.href=u+encodeURIComponent(t);}return false}</script>';
        $h .= '<section class="w" id="how"><h2>كيف نشتغل</h2>' . self::steps($e) . '</section>';
        $h .= '<section class="w"><h2>نغطي مكة وجدة</h2>' . self::districts($x, $e, 30) . '</section>';
        $h .= '<section class="w"><h2>أسئلة شائعة</h2>' . self::faq_block($faq, $e) . '</section>';
        $h .= '<section class="cta"><div class="w"><h2>جاهز نصلح مكيفك اليوم؟</h2>' . self::btns($x, $e) . '</div></section>';
        if ($p = self::posts($e, 3)) { $h .= '<section class="w"><h2>المدونة</h2>' . $p . '</section>'; }
        return $h . '</main>' . self::footer($x, $e);
    }


    /** cold rooms first, B2B: dark steel hero, room types, inspection list, emergency line, then the A/C side. */
    private static function skin_frost($x, $e, $faq) {
        $h = '<header class="top">' . self::nav($x, $e) . '<div class="w hero"><div><span class="pill">❄️ طوارئ غرف التبريد — البضاعة ما تستنى</span><h1>' . $e($x['h1']) . '</h1><p class="lead">' . $e($x['intro']) . '</p>' . self::btns($x, $e) . '</div><div class="art">' . self::art('frost') . '</div></div></header><main>';
        $h .= self::service_detail($x, $e);
        $h .= '<section class="w"><h2>غرف التبريد والتجميد</h2><div class="types"><div><b>+2 إلى +8°م</b><span>غرف تبريد الخضار والألبان والمشروبات</span></div><div><b>-18 إلى -25°م</b><span>غرف تجميد اللحوم والدواجن والآيس كريم</span></div><div><b>مخابز ومطاعم</b><span>غرف صغيرة وثلاجات عرض وفريزرات تجارية</span></div><div><b>مستودعات</b><span>غرف كبيرة بأنظمة تبريد مزدوجة</span></div></div>' . self::cards($x, $e, ['fridge']) . '</section>';
        $h .= '<section class="band"><div class="w"><h2>بنفحص في كل زيارة</h2><ul class="ticks cols">' . '<li>الحرارة الفعلية مقابل المضبوطة</li><li>الكمبروسر والمكثف والمبخر</li><li>ضغط الغاز وكشف التسريب</li><li>الأبواب والجوانات والعزل</li><li>دورات إذابة الثلج والثرموستات</li><li>اللوحة الكهربائية والحساسات</li></ul></div></section>';
        $h .= '<section class="w" id="svc"><h2>وكمان المكيفات</h2>' . self::cards($x, $e, ['ac']) . '</section>';
        $h .= '<section class="w" id="how"><h2>طريقة العمل</h2>' . self::steps($e) . '</section><section class="w"><h2>أسئلة شائعة</h2>' . self::faq_block($faq, $e) . '</section>';
        $h .= '<section class="cta"><div class="w"><h2>غرفتك وقفت؟ كلمنا دلوقتي</h2>' . self::btns($x, $e) . '</div></section>';
        return $h . '</main>' . self::footer($x, $e);
    }

    /** content-first: a «what is your problem» box that opens the assistant, guide cards per problem, services after. */
    private static function skin_guide($x, $e, $faq) {
        $probs = [['المكيف ما يبرد', 'ac-repair'], ['المكيف يطلع مويه', 'ac-repair'], ['ريحة من المكيف', 'ac-clean'], ['أبي أنقل مكيفي', 'ac-install'], ['أبي أبيع مكيف قديم', 'ac-buysell'], ['غرفة التبريد حرارتها عالية', 'cold-repair'], ['ثلج كثير في غرفة التجميد', 'cold-repair'], ['أبي غرفة تبريد جديدة', 'cold-install']];
        $h = '<header class="top">' . self::nav($x, $e) . '<div class="w hero center"><h1>' . $e($x['h1']) . '</h1><p class="lead">' . $e($x['intro']) . '</p><button class="ask" type="button" onclick="var b=document.getElementById(\'oxc-fab\');if(b){b.click()}">اكتب مشكلتك… المساعد الذكي يرد عليك حالًا</button>' . self::btns($x, $e) . '</div></header><main>';
        $h .= self::service_detail($x, $e);
        $h .= '<section class="w"><h2>دليل المشاكل الشائعة</h2><div class="guide">';
        foreach ($probs as $pr) { $h .= '<a href="' . $e(self::link_svc($pr[1], $x['city'])) . '"><b>' . $e($pr[0]) . '</b><span>' . $e($x['sv'][$pr[1]]['n'] ?? '') . ' ←</span></a>'; }
        $h .= '</div></section>';
        if ($p = self::posts($e, 6)) { $h .= '<section class="w"><h2>اقرأ قبل ما تطلب</h2>' . $p . '</section>'; }
        $h .= '<section class="w" id="svc"><h2>الخدمات</h2>' . self::cards($x, $e) . '</section>';
        $h .= '<section class="w" id="how"><h2>طريقة العمل</h2>' . self::steps($e) . '</section><section class="w"><h2>أسئلة شائعة</h2>' . self::faq_block($faq, $e) . '</section>';
        return $h . '</main>' . self::footer($x, $e);
    }

    /** periodic-maintenance packages without prices: each plan orders in the app with its note. */
    private static function skin_pack($x, $e, $faq) {
        $packs = [
            ['للبيوت والشقق', ['غسيل كل المكيفات', 'فحص الفريون والكهرباء', 'تنظيف التصريف والصينية', 'تذكير بالموعد الجاي'], 'ac-wash'],
            ['للعمائر والمكاتب', ['جدول زيارات دوري', 'صيانة سبليت ومركزي', 'تقرير بعد كل زيارة', 'أولوية في الأعطال'], 'ac-maint'],
            ['للمطاعم والمحلات', ['صيانة غرف التبريد والتجميد', 'فحص الكمبروسر والغاز', 'طوارئ لحماية البضاعة', 'تقرير حرارة ومتابعة'], 'cold-room'],
        ];
        $h = '<header class="top">' . self::nav($x, $e) . '<div class="w hero"><div><p class="kick">عقود وباقات صيانة دورية</p><h1>' . $e($x['h1']) . '</h1><p class="lead">' . $e($x['intro']) . '</p>' . self::btns($x, $e) . '</div><div class="art">' . self::art('engaz') . '</div></div></header><main>';
        $h .= self::service_detail($x, $e);
        $h .= '<section class="w"><h2>اختار الباقة اللي تناسبك</h2><div class="packs">';
        foreach ($packs as $i => $pk) {
            $h .= '<div class="pk' . ($i === 1 ? ' hot' : '') . '"><h3>' . $e($pk[0]) . '</h3><ul class="ticks">';
            foreach ($pk[1] as $li) { $h .= '<li>' . $e($li) . '</li>'; }
            $h .= '</ul><a class="b app" href="' . $e(self::order_link($pk[2], $x['city'], $x['id'])) . '">اطلب الباقة</a><small>السعر حسب العدد والنوع بعد المعاينة</small></div>';
        }
        $h .= '</div></section><section class="w" id="svc"><h2>أو اطلب خدمة واحدة</h2>' . self::cards($x, $e) . '</section>';
        $h .= '<section class="w" id="how"><h2>طريقة العمل</h2>' . self::steps($e) . '</section><section class="w"><h2>أسئلة شائعة</h2>' . self::faq_block($faq, $e) . '</section>';
        return $h . '</main>' . self::footer($x, $e);
    }

    /** area-first: city tabs, districts, every specialty per city. */
    private static function skin_areas($x, $e, $faq) {
        $h = '<header class="top">' . self::nav($x, $e) . '<div class="w hero center"><span class="pill">📍 نغطي كل أحياء مكة المكرمة وجدة</span><h1>' . $e($x['h1']) . '</h1><p class="lead">' . $e($x['intro']) . '</p>' . self::btns($x, $e) . '</div></header><main>';
        $h .= self::service_detail($x, $e);
        $h .= '<section class="w"><div class="tabs">';
        foreach (self::CITIES as $ck => $cn) {
            if ($x['city'] !== '' && $x['city'] !== $ck) { continue; }
            $h .= '<div class="city"><h2>' . $e($cn) . '</h2><div class="cl">';
            foreach ($x['sv'] as $sid => $sv) { $h .= '<a href="' . $e(self::link_svc($sid, $ck)) . '">' . $e($sv['n']) . '</a>'; }
            $d = array_slice(self::data($ck === 'makkah' ? 'districts' : 'districts-jeddah'), 0, 48);
            $h .= '</div><div class="dg">';
            foreach ($d as $dn) { $h .= '<span>' . $e($dn) . '</span>'; }
            $h .= '</div></div>';
        }
        $h .= '</div></section><section class="w" id="svc"><h2>الخدمات</h2>' . self::cards($x, $e) . '</section>';
        $h .= '<section class="w" id="how"><h2>طريقة العمل</h2>' . self::steps($e) . '</section><section class="w"><h2>أسئلة شائعة</h2>' . self::faq_block($faq, $e) . '</section>';
        return $h . '</main>' . self::footer($x, $e);
    }

    /** a light illustration per skin (inline SVG, no external image) */
    private static function art($skin) {
        if ($skin === 'frost') { return '<svg viewBox="0 0 320 240" role="img" aria-label="غرفة تبريد"><rect x="40" y="30" width="240" height="190" rx="12" fill="#fff" opacity=".1" stroke="#fff" stroke-opacity=".5"/><rect x="70" y="60" width="90" height="160" rx="6" fill="#fff" opacity=".9"/><circle cx="148" cy="140" r="5" fill="currentColor"/><path d="M230 80v80M195 100l70 40M265 100l-70 40" stroke="#fff" stroke-width="6" stroke-linecap="round"/></svg>'; }
        if ($skin === 'hboob') { return '<svg viewBox="0 0 320 220" role="img" aria-label="وحدة تكييف"><rect x="20" y="30" width="280" height="90" rx="14" fill="#fff" opacity=".95"/><rect x="40" y="95" width="240" height="8" rx="4" fill="currentColor" opacity=".35"/><circle cx="270" cy="55" r="6" fill="currentColor"/><path d="M70 140c0 30 20 40 20 60M160 140c0 30 20 40 20 60M250 140c0 30-20 40-20 60" stroke="#fff" stroke-width="5" fill="none" opacity=".7" stroke-linecap="round"/></svg>'; }
        return '<svg viewBox="0 0 320 240" role="img" aria-label="مكيف وغرفة تبريد"><rect x="30" y="20" width="200" height="70" rx="12" fill="#fff"/><rect x="45" y="70" width="170" height="6" rx="3" fill="currentColor" opacity=".4"/><path d="M70 100v30M130 100v40M190 100v30" stroke="#fff" stroke-width="6" stroke-linecap="round" opacity=".8"/><rect x="180" y="120" width="110" height="110" rx="10" fill="#fff" opacity=".9"/><path d="M235 140v70M205 155l60 40M265 155l-60 40" stroke="currentColor" stroke-width="5" stroke-linecap="round"/></svg>';
    }

    /* ------------------------------------------------------------------ articles in the new skins (owner 2026-12-26) */
    //
    // «بلاش القالب القديم — اشتغل على القوالب الجديدة» (owner, 2026-12-26): every NEW article (published from SKIN_SINCE on) is
    // served in one of the eight skins instead of the old WordPress theme. Old articles keep their look and their links.
    // The skin is picked per article (stable hash of site + post), so two neighbouring articles rarely share a look.
    // Preview on any article: ?oxyskin=<skin> (noindex, canonical to the article itself).
    const SKIN_SINCE = '2026-12-26 00:00:00';

    public static function article_hook() { add_action('template_redirect', [__CLASS__, 'article_route'], 1); }

    // article skins = the eight landing skins + 'alfa' (articles only; drawn on top of the 'guide' base so landing pages are untouched)
    const ASKINS = ['engaz', 'hboob', 'app', 'siantak', 'frost', 'guide', 'pack', 'areas', 'alfa'];
    const HEROES = ['band', 'center', 'split', 'card', 'photo', 'box', 'alfa'];
    const BODIES = ['side', 'single', 'wide', 'start', 'card'];
    const TONES = ['brand', 'light', 'dark'];

    /** Position of the article among the articles published the same day on this site (0 = first of the day). */
    public static function article_ordinal($post) {
        static $memo = [];
        if (isset($memo[$post->ID])) { return $memo[$post->ID]; }
        global $wpdb;
        $pd = (string) $post->post_date; $day = substr($pd, 0, 10);
        $n = (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='post' AND post_status='publish' AND post_date >= %s AND (post_date < %s OR (post_date = %s AND ID < %d))", $day . ' 00:00:00', $pd, $pd, (int) $post->ID));
        return $memo[$post->ID] = $n;
    }

    /**
     * «كل يوم عدد جديد مختلف ومنوع» (owner 2026-12-26): each day has its own plan per site. The day's articles walk through
     * a day-shuffled list of the nine skins, and hero / body / closing blocks / tone advance with co-prime steps, so no two
     * articles of the same day share the same look, and tomorrow's batch starts from a different mix. An article's look
     * never changes after it is published (it depends only on its date and its place in that day).
     */
    public static function article_plan($post) {
        $id = class_exists('Oxygen_Network') ? Oxygen_Network::current_id() : 'site';
        $day = substr((string) $post->post_date, 0, 10);
        $n = self::article_ordinal($post);
        $seed = (int) sprintf('%u', crc32('d3|' . $id . '|' . $day));
        $order = self::ASKINS;
        usort($order, function ($a, $b) use ($seed) { return strcmp(sprintf('%u', crc32($seed . $a)), sprintf('%u', crc32($seed . $b))); });
        $p = [
            'skin' => $order[$n % 9],
            'hero' => self::HEROES[($seed % 7 + $n * 3) % 7],
            'body' => self::BODIES[(intdiv($seed, 7) % 5 + $n * 2) % 5],
            'blocks' => (intdiv($seed, 35) % 6 + $n) % 6,
            'tone' => self::TONES[(intdiv($seed, 210) % 3 + intdiv($n, 2)) % 3],
            'n' => $n,
        ];
        if ($p['skin'] === 'alfa') { $p['tone'] = 'light'; }
        return $p;
    }

    public static function article_skin($pid) { $p = get_post($pid); return $p ? self::article_plan($p)['skin'] : 'engaz'; }

    /** The article's plan, with preview overrides (only when ?oxyskin= is there): oxyhero, oxybody, oxyblocks 0-5, oxytone. */
    public static function article_variant($post) {
        $v = self::article_plan($post);
        if (isset($_GET['oxyskin'])) {
            if (in_array($_GET['oxyhero'] ?? '', self::HEROES, true)) { $v['hero'] = $_GET['oxyhero']; }
            if (in_array($_GET['oxybody'] ?? '', self::BODIES, true)) { $v['body'] = $_GET['oxybody']; }
            if (in_array($_GET['oxytone'] ?? '', self::TONES, true)) { $v['tone'] = $_GET['oxytone']; }
            if (isset($_GET['oxyblocks']) && ctype_digit((string) $_GET['oxyblocks']) && (int) $_GET['oxyblocks'] < 6) { $v['blocks'] = (int) $_GET['oxyblocks']; }
        }
        return $v;
    }

    public static function article_wanted($post) {
        if (!$post || $post->post_type !== 'post' || $post->post_status !== 'publish') { return false; }
        $since = (string) get_option('oxy_skin_since', self::SKIN_SINCE);
        return strcmp((string) $post->post_date, $since) >= 0;
    }

    public static function article_route() {
        if (!is_singular('post') || is_admin() || is_feed() || is_preview()) { return; }
        $post = get_queried_object();
        $prev = isset($_GET['oxyskin']) ? preg_replace('/[^a-z]/', '', (string) $_GET['oxyskin']) : '';
        if ($prev !== '' && !in_array($prev, self::ASKINS, true)) { $prev = ''; }
        if ($prev === '' && !self::article_wanted($post)) { return; }
        if ($prev === '' && get_option('oxy_skin_articles', '1') === '0') { return; }
        status_header(200);
        header('Content-Type: text/html; charset=utf-8');
        echo self::article_page($post, $prev ?: self::article_plan($post)['skin'], $prev !== '');
        exit;
    }

    /** One article, as a whole page in one of the eight skins. */
    public static function article_page($post, $skin, $preview = false) {
        $base = $skin === 'alfa' ? 'guide' : $skin;
        $id = class_exists('Oxygen_Network') ? Oxygen_Network::current_id() : 'site';
        $reg = class_exists('Oxygen_Network') ? (Oxygen_Network::registry()[$id] ?? []) : [];
        $brand = $reg['name'] ?? get_bloginfo('name');
        $color = $id === 'oxygen' ? '#0284c7' : ($reg['color'] ?? '#0e7490');
        $hook = class_exists('Oxygen_Network_SEO') && defined('Oxygen_Network_SEO::HOOKS') && isset(Oxygen_Network_SEO::HOOKS[$id]) ? Oxygen_Network_SEO::HOOKS[$id] : 'فنيون مختصون وسعر واضح قبل العمل';
        // the article's number from today's table (equal shares, fixed for the Makkah day), with the article code
        $ln = class_exists('Mutqan_Lines') && method_exists('Mutqan_Lines', 'article_line') ? Mutqan_Lines::article_line($id, $post) : null;
        if (self::$force) { $color = self::$force[1]; }   // قالب من العشر مواقع بلونه
        $c = $ln && ($ln['wa'] ?? '') !== '' ? ['wa' => $ln['wa'], 'phone' => $ln['phone']] : self::contact($id, 'article|' . $post->ID);
        if ($c['phone'] === '' && $c['wa'] === '') { $c = ['wa' => '966536554731', 'phone' => '0536554731']; }
        $refCode = (string) ($ln['ref'] ?? '');
        $e = function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); };
        $title = get_the_title($post);
        $url = get_permalink($post);
        $desc = trim(wp_strip_all_tags((string) $post->post_excerpt));
        if ($desc === '') { $desc = wp_trim_words(wp_strip_all_tags((string) $post->post_content), 28, '…'); }
        $desc = mb_substr($desc, 0, 158);
        $m = (array) get_post_meta($post->ID, '_oxyd', true); self::$job = ($m['type'] ?? '') === 'field' ? (self::JOBS[$m['k'] ?? ''] ?? null) : null; $jn = self::$job ? self::$job[0] : 'فني مكيفات';
        if (self::$job) { $m['city'] = 'mk'; }
        $cityKey = ($m['city'] ?? '') === 'jd' ? 'jeddah' : (($m['city'] ?? '') === 'mk' ? 'makkah' : '');
        $d = (string) ($m['d'] ?? '');
        $place = $d !== '' ? 'حي ' . $d . ' ' . ($cityKey === 'jeddah' ? 'بجدة' : 'بمكة') : 'مكة المكرمة وجدة';
        $waText = 'السلام عليكم، قرأت مقال «' . $title . '» وأحتاج ' . $jn . ' في ' . $place . ' — من موقع ' . $brand . ($refCode !== '' ? ' (كود ' . $refCode . ')' : '');
        $wa = $c['wa'] !== '' ? 'https://wa.me/' . $c['wa'] . '?text=' . rawurlencode($waText) : '';
        $tel = $c['phone'] !== '' ? 'tel:' . $c['phone'] : '';
        $x = ['id' => $id, 'brand' => $brand, 'color' => $color, 'skin' => $skin, 'sv' => self::services(), 'hook' => $hook, 'c' => $c, 's' => null, 'sid' => 'ac-maint', 'city' => $cityKey, 'url' => $url, 'wa' => $wa, 'tel' => $tel];
        $body = do_shortcode((string) $post->post_content);
        $date = get_the_date('j F Y', $post); $mod = get_the_modified_date('j F Y', $post);
        $img = (string) get_the_post_thumbnail_url($post, 'large');

        $ld = [['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $title, 'description' => $desc, 'mainEntityOfPage' => $url, 'datePublished' => get_post_time('c', true, $post), 'dateModified' => get_post_modified_time('c', true, $post), 'inLanguage' => 'ar',
            'author' => ['@type' => 'Organization', 'name' => $brand, 'url' => home_url('/')], 'publisher' => ['@type' => 'Organization', 'name' => $brand, 'url' => home_url('/')]] + ($img ? ['image' => $img] : [])];
        $faq = [];
        if (preg_match_all('#<summary>(.*?)</summary>\s*<p>(.*?)</p>#su', $body, $mm, PREG_SET_ORDER)) { foreach ($mm as $q) { $faq[] = ['@type' => 'Question', 'name' => wp_strip_all_tags($q[1]), 'acceptedAnswer' => ['@type' => 'Answer', 'text' => wp_strip_all_tags($q[2])]]; } }
        if ($faq) { $ld[] = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_slice($faq, 0, 10)]; }
        $crumb = [['@type' => 'ListItem', 'position' => 1, 'name' => 'الرئيسية', 'item' => home_url('/')]];
        $crumb[] = ['@type' => 'ListItem', 'position' => 2, 'name' => $title, 'item' => $url];
        $ld[] = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $crumb];

        $o = '<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">';
        $o .= '<title>' . $e($title . ' | ' . $brand) . '</title><meta name="description" content="' . $e($desc) . '"><link rel="canonical" href="' . $e($url) . '">';
        $o .= '<meta name="robots" content="' . ($preview ? 'noindex,follow' : 'index,follow,max-image-preview:large,max-snippet:-1') . '">';
        $o .= '<meta property="og:type" content="article"><meta property="og:locale" content="ar_SA"><meta property="og:site_name" content="' . $e($brand) . '"><meta property="og:title" content="' . $e($title) . '"><meta property="og:description" content="' . $e($desc) . '"><meta property="og:url" content="' . $e($url) . '">' . ($img ? '<meta property="og:image" content="' . $e($img) . '">' : '');
        $o .= '<meta property="article:published_time" content="' . $e(get_post_time('c', true, $post)) . '"><meta property="article:modified_time" content="' . $e(get_post_modified_time('c', true, $post)) . '"><meta name="theme-color" content="' . $e($color) . '">';
        if (class_exists('Oxygen_SEO_Engine') && method_exists('Oxygen_SEO_Engine', 'gsc_meta_html')) { try { $o .= Oxygen_SEO_Engine::gsc_meta_html(); } catch (Throwable $t) { /* optional */ } }
        $icon = function_exists('get_site_icon_url') ? (string) get_site_icon_url(192) : '';
        if ($icon !== '') { $o .= '<link rel="icon" href="' . $e($icon) . '">'; }
        $o .= '<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=' . self::font($base) . '&display=swap" rel="stylesheet">';
        $o .= '<style>' . self::css($base, $color) . self::article_css($skin) . self::MOB . '</style>';
        foreach ($ld as $j) { $o .= '<script type="application/ld+json">' . json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) . '</script>'; }
        $o .= '</head><body class="sk-' . $e($base) . ($base !== $skin ? ' sk-' . $e($skin) : '') . ' sk-article">';
        if ($skin === 'hboob') { $o .= '<div class="tbar"><div class="w">' . ($tel ? '<a href="' . $e($tel) . '">📞 ' . $e($c['phone']) . '</a>' : '') . '<span>' . $e($hook) . '</span></div></div>'; }

        // header: the skin's own colours, in one of four hero shapes
        $v = self::article_variant($post); if (self::$force) { $v['tone'] = 'brand'; }
        if ($skin === 'alfa') { $v['tone'] = 'light'; }
        $kick = self::$job ? self::$job[2] : ['engaz' => 'دليل ' . $brand, 'hboob' => 'حلول التكييف', 'app' => 'اقرأ واطلب من التطبيق', 'siantak' => 'وصول سريع', 'frost' => 'خبرة التبريد', 'guide' => 'دليل عملي', 'pack' => 'صيانة دورية', 'areas' => $place, 'alfa' => 'مشاريع وصيانة التكييف'][$skin];
        $kickH = $skin === 'frost' || $skin === 'areas' || $skin === 'siantak' ? '<span class="pill">' . $e($kick) . '</span>' : $e($kick);
        $metaH = '<p class="meta">' . $e($brand) . ' · ' . $e($date) . ($mod !== $date ? ' · تم التحديث ' . $e($mod) : '') . '</p>';
        $bg = $v['hero'] === 'photo' ? ' style="background:linear-gradient(rgba(8,22,44,.74),rgba(8,22,44,.74)),' . ($img ? 'url(' . $e($img) . ') center/cover' : 'linear-gradient(135deg,' . $e($color) . ',#0b1f3a)') . '"' : '';
        $o .= '<header class="top hv-' . $v['hero'] . ' tn-' . $v['tone'] . '"' . $bg . '>' . self::article_nav($x, $e);
        $crumbH = '<nav class="crumb"><a href="' . $e(home_url('/')) . '">الرئيسية</a> › <span>' . $e(mb_strimwidth($title, 0, 60, '…')) . '</span></nav>';
        if ($v['hero'] === 'photo') {
            // like a long-form blog: dark photo band, breadcrumb, category pill, centred title
            $o .= '<div class="w hero center ahero">' . $crumbH . '<p class="kick"><span class="pill">' . $e($kick) . '</span></p><h1>' . $e($title) . '</h1>' . $metaH . self::btns($x, $e) . '</div>';
        } elseif ($v['hero'] === 'box') {
            // badge + title + buttons inside a framed box, service chips riding on the band's lower edge
            $o .= '<div class="w hero ahero"><div class="bx"><span class="badge">' . $e($brand) . '</span><h1>' . $e($title) . '</h1><p class="lead">' . $e($desc) . '</p>' . self::btns($x, $e) . $metaH . '</div></div>';
        } elseif ($v['hero'] === 'alfa') {
            // clean corporate opener: big title, short lead, three plain promise boxes
            $o .= '<div class="w hero ahero"><div>' . $crumbH . '<h1>' . $e($title) . '</h1><p class="lead">' . $e($desc) . '</p>' . self::btns($x, $e) . '</div><div class="feat3"><div><b>تشخيص قبل السعر</b><span>تعرف المشكلة والتكلفة قبل العمل</span></div><div><b>فنيون مختصون</b><span>' . (self::$job ? 'في مكة المكرمة' : 'تكييف وتبريد في مكة وجدة') . '</span></div><div><b>متابعة بعد الخدمة</b><span>تأكيد ومتابعة على واتساب</span></div></div></div>';
        } elseif ($v['hero'] === 'split') {
            $o .= '<div class="w hero"><div><p class="kick">' . $kickH . '</p><h1>' . $e($title) . '</h1><p class="lead">' . $e($desc) . '</p>' . $metaH . self::btns($x, $e) . '</div><div class="art">' . ($img ? '<img class="himg" src="' . $e($img) . '" alt="' . $e($title) . '">' : self::art($skin)) . '</div></div>';
        } elseif ($v['hero'] === 'center') {
            $o .= '<div class="w hero center ahero"><p class="kick">' . $kickH . '</p><h1>' . $e($title) . '</h1><p class="lead">' . $e($desc) . '</p>' . $metaH . self::btns($x, $e) . '</div>';
        } elseif ($v['hero'] === 'card') {
            $o .= '<div class="w hero ahero"><div class="hcard"><p class="kick">' . $kickH . '</p><h1>' . $e($title) . '</h1><p class="lead">' . $e($desc) . '</p>' . $metaH . self::btns($x, $e) . '</div></div>';
        } else {
            $o .= '<div class="w hero ahero"><div><p class="kick">' . $kickH . '</p><h1>' . $e($title) . '</h1><p class="lead">' . $e($desc) . '</p>' . $metaH . self::btns($x, $e) . '</div></div>';
        }
        $o .= '</header>';
        if ($v['hero'] === 'box') {
            $o .= '<div class="w chips4">';
            foreach (array_slice($x['sv'], 0, 4, true) as $sid => $s) { $o .= '<a href="' . $e(self::order_link($sid, $cityKey, $id)) . '"><span class="ic">' . self::icon($sid) . '</span>' . $e($s['n']) . '</a>'; }
            $o .= '</div>';
        }
        // key points (the article's own first bullets) on two of every four bodies
        $pts = [];
        if (preg_match_all('#<li>(.*?)</li>#su', $body, $lm)) { $pts = array_slice(array_map('wp_strip_all_tags', $lm[1]), 0, 4); }
        $keyBox = $pts && in_array($v['body'], ['wide', 'start'], true) ? '<div class="keys"><b>أهم النقاط</b><ul>' . implode('', array_map(function ($t) use ($e) { return '<li>' . $e($t) . '</li>'; }, $pts)) . '</ul></div>' : '';

        // body: four shapes — sidebar at the end, single column, wide with key points, sidebar at the start
        $side = in_array($v['body'], ['side', 'start'], true);
        $cardImg = $v['body'] === 'card' && $img && $v['hero'] !== 'split' ? '<img class="cimg" src="' . $e($img) . '" alt="' . $e($title) . '">' : '';
        $toc = self::article_toc($body);
        $o .= '<main class="w abody bv-' . $v['body'] . ' ' . ($side ? 'side' : 'single') . '"><article class="atext">' . $cardImg . $keyBox;
        if (!$side && $toc['list'] !== '') { $o .= '<nav class="toc"><b>محتوى المقال</b>' . $toc['list'] . '</nav>'; }
        $o .= $toc['html'] . '</article>';
        if ($side) {
            $o .= '<aside class="aside"><div class="abox"><b>تحتاج فني الآن؟</b><p>' . $e($hook) . '. يفحص الفني المشكلة ويخبرك بالسعر قبل أي عمل.</p>' . self::btns($x, $e, 'stack') . '</div>';
            if ($toc['list'] !== '') { $o .= '<div class="abox toc"><b>محتوى المقال</b>' . $toc['list'] . '</div>'; }
            $o .= '</aside>';
        }
        $o .= '</main>';

        // blocks under the article: one of six pairs, so the end of the page differs too
        $B = [
            'steps' => '<section class="w"><h2>اطلب في 4 خطوات</h2>' . self::steps($e) . '</section>',
            'svc' => '<section class="w"><h2>خدمات ' . $e($brand) . '</h2>' . self::article_services($x, $e) . '</section>',
            'areas' => '<section class="w"><h2>نخدمك في مكة وجدة</h2>' . self::districts($x, $e, 24) . '</section>',
            'why' => '<section class="band"><div class="w"><h2>لماذا ' . $e($brand) . '؟</h2><div class="cols4"><div><h4>تشخيص قبل السعر</h4><p>يحدد الفني المشكلة ويخبرك بالسعر قبل أن يبدأ.</p></div><div><h4>عمل نظيف</h4><p>حماية للمكان وتنظيف بعد الانتهاء.</p></div><div><h4>مواعيد واضحة</h4><p>تأكيد الموعد على واتساب ومتابعة الطلب.</p></div><div><h4>ضمان على العمل</h4><p>حسب نوع الخدمة.</p></div></div></div></section>',
            'app' => '<section class="w"><div class="appbox"><div><h2>اطلب من تطبيق ' . $e($brand) . '</h2><p>اختر الخدمة، وحدد موقعك بضغطة، وتابع طلبك حتى وصول الفني، دون تسجيل.</p></div><a class="b app" href="' . $e(self::order_link('ac-maint', $cityKey, $id)) . '">افتح التطبيق واطلب</a></div></section>',
        ];
        $pairs = [['steps', 'areas'], ['svc', 'why'], ['why', 'areas'], ['app', 'steps'], ['svc', 'areas'], ['app', 'why']];
        foreach (self::$job ? ['app', 'why'] : $pairs[$v['blocks']] as $k) { $o .= $B[$k]; }
        if ($v['body'] === 'card') { $o .= '<section class="w"><div class="askbar"><div><h2>' . $e('تحتاج ' . $jn . ' في ' . $place . '؟') . '</h2><p>' . $e(self::$job ? self::$job[3] : 'اكتب نوع المكيف والمشكلة') . '، ونرد عليك بالموعد والسعر قبل بدء العمل.</p></div>' . self::btns($x, $e) . '</div></section>'; }
        $o .= '<section class="w"><h2>' . ($v['n'] % 2 ? 'مقالات مرتبطة' : 'مقالات أخرى') . '</h2>' . self::article_more($post, $e) . '</section>';
        $o .= '<section class="cta"><div class="w"><h2>' . $e($jn . ' في ' . $place) . '</h2><p>' . $e($hook) . '</p>' . self::btns($x, $e) . '</div></section>';
        $o .= self::article_footer($x, $e);
        $o .= self::float_bar($x, $e);
        $o .= self::assistant($x);
        $o .= '</body></html>';
        return $o;
    }

    private static function article_nav($x, $e) {
        $h = '<nav class="nav w"><a class="logo" href="' . $e(home_url('/')) . '"><span class="dot"></span>' . $e($x['brand']) . '</a><div class="links">';
        $h .= '<a href="' . $e(home_url('/')) . '">الرئيسية</a>';
        foreach (['makkah-ac-districts' => 'مكيفات مكة', 'jeddah-ac-districts' => 'مكيفات جدة'] as $slug => $label) { $p = get_page_by_path($slug); if ($p && $p->post_status === 'publish') { $h .= '<a href="' . $e(get_permalink($p)) . '">' . $e($label) . '</a>'; } }
        $h .= '<a href="' . $e(self::app()) . '">التطبيق</a></div>' . ($x['tel'] ? '<a class="navcall" href="' . $e($x['tel']) . '">' . $e($x['c']['phone']) . '</a>' : '') . '</nav>';
        return $h;
    }

    /** ids on the article's h2s + a table of contents (only when the article has 3+ sections). */
    private static function article_toc($html) {
        $list = ''; $i = 0;
        $html = preg_replace_callback('#<h2>(.*?)</h2>#su', function ($m) use (&$list, &$i) { $i++; $id = 's' . $i; $list .= '<a href="#' . $id . '">' . wp_strip_all_tags($m[1]) . '</a>'; return '<h2 id="' . $id . '">' . $m[1] . '</h2>'; }, $html);
        return ['html' => $html, 'list' => $i >= 3 ? $list : ''];
    }

    private static function article_services($x, $e) {
        $h = '<div class="cards">';
        foreach (array_slice($x['sv'], 0, 8, true) as $sid => $s) { $h .= '<a class="card" href="' . $e(self::order_link($sid, $x['city'], $x['id'])) . '"><span class="ic">' . self::icon($sid) . '</span><h3>' . $e($s['n']) . '</h3><p>' . $e($s['svc']) . '</p><span class="more">اطلب الآن ←</span></a>'; }
        return $h . '</div>';
    }

    private static function article_more($post, $e) {
        $ps = get_posts(['numberposts' => 6, 'post_status' => 'publish', 'exclude' => [$post->ID]]);
        if (!$ps) { return ''; }
        $h = '<div class="posts">';
        foreach ($ps as $p) { $img = (string) get_the_post_thumbnail_url($p, 'medium'); $h .= '<a class="post" href="' . $e(get_permalink($p)) . '">' . ($img ? '<img loading="lazy" src="' . $e($img) . '" alt="">' : '<span class="ph"></span>') . '<span>' . $e(get_the_title($p)) . '</span></a>'; }
        return $h . '</div>';
    }

    private static function article_footer($x, $e) {
        $h = '<footer><div class="w fcols"><div><b>' . $e($x['brand']) . '</b><p>' . $e($x['hook']) . ' — صيانة وغسيل وتركيب المكيفات في مكة المكرمة وجدة.</p></div><div><b>اطلب خدمة</b>';
        foreach (array_slice($x['sv'], 0, 5, true) as $sid => $s) { $h .= '<a href="' . $e(self::order_link($sid, '', $x['id'])) . '">' . $e($s['n']) . '</a>'; }
        $h .= '</div><div><b>تواصل</b>' . ($x['tel'] ? '<a href="' . $e($x['tel']) . '">' . $e($x['c']['phone']) . '</a>' : '') . ($x['wa'] ? '<a href="' . $e($x['wa']) . '">واتساب</a>' : '') . '<a href="' . $e(self::app()) . '">التطبيق</a></div></div><p class="copy">© ' . gmdate('Y') . ' ' . $e($x['brand']) . '</p></footer>';
        return $h;
    }

    private static function article_css($skin) {
        $a = '.ahero{grid-template-columns:1fr;padding-bottom:40px}.ahero h1{max-width:900px}.meta{font-size:14px;opacity:.8;margin:6px 0 0}'
            . '.abody{display:grid;gap:28px;margin-top:28px}.abody.side{grid-template-columns:minmax(0,1fr) 300px}@media(max-width:900px){.abody.side{grid-template-columns:1fr}}.abody.single{max-width:820px}'
            . '.atext{background:#fff;border:1px solid var(--line);border-radius:18px;padding:22px 24px;font-size:17px;line-height:2}.atext h2{font-size:clamp(20px,3vw,25px);margin:30px 0 10px;color:var(--ink)}.atext h3{margin:20px 0 6px}.atext ul,.atext ol{padding-inline-start:22px}.atext li{margin:4px 0}'
            . '.aside{display:flex;flex-direction:column;gap:14px}.abox{background:#fff;border:1px solid var(--line);border-radius:16px;padding:16px;position:sticky;top:14px}.abox p{margin:6px 0;color:var(--mut);font-size:14px}.btns.stack{flex-direction:column}.btns.stack .b{justify-content:center}'
            . '.toc{display:flex;flex-direction:column;gap:4px;background:var(--bg);border:1px solid var(--line);border-radius:14px;padding:12px 16px;margin-bottom:16px}.abox.toc{position:static}.toc a{text-decoration:none;color:var(--c);font-weight:700;font-size:15px}'
            . '.oxyd-crumbs{font-size:14px;margin:0 0 12px;color:var(--mut)}.oxyd-crumbs a{color:var(--c);text-decoration:none}.oxyd-lead{font-size:18px;font-weight:600}.oxyd-steps{counter-reset:s;list-style:none;padding:0}.oxyd-steps>li{counter-increment:s;border-inline-start:4px solid var(--c);padding:.6em 1em;margin:1em 0;background:var(--bg);border-radius:10px}.oxyd-steps>li h2:before{content:counter(s) ". ";color:var(--c)}'
            . '.oxyd-card{border:1px solid var(--line);border-radius:14px;padding:1em;margin:1em 0;background:var(--bg)}.oxyd-box{background:var(--bg);border-inline-start:5px solid var(--c);border-radius:12px;padding:1em 1.2em}.oxyd-cols{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1em}.oxyd-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:.8em}'
            . '.oxyd-cta{display:flex;flex-wrap:wrap;gap:.8em;align-items:center;justify-content:space-between;background:var(--c);color:#fff;padding:1em 1.2em;border-radius:14px;margin:1.5em 0}.oxyd-btn{background:#fff;color:var(--c)!important;padding:.5em 1.2em;border-radius:999px;font-weight:800;text-decoration:none}'
            . '.oxyd-faq details{margin-bottom:8px}.oxyd-links,.oxyd-new{border-top:2px solid var(--line);margin-top:1.5em;padding-top:1em}.oxyd-links a{color:var(--c);font-weight:700;text-decoration:none}.oxyd-city{columns:3 160px}';
        $sk = [
            'engaz' => '.atext h2{border-inline-start:5px solid var(--c);padding-inline-start:10px}',
            'hboob' => '.atext{border-top:5px solid var(--c)}.top .ahero{padding:28px 24px}',
            'app' => '.atext{border-radius:26px;box-shadow:0 14px 34px rgba(15,23,42,.08);border:0}',
            'siantak' => '.atext h2{background:var(--bg);border-radius:10px;padding:6px 12px}',
            'frost' => 'body{background:#eef2f7}.atext h2{color:var(--c)}.abox{background:#0f172a;color:#e2e8f0;border:0}.abox p{color:#cbd5e1}',
            'guide' => '.atext{border-inline-start:6px solid var(--c)}.toc{border:2px solid var(--c)}',
            'pack' => '.atext{counter-reset:h}.atext>h2:before,.atext .oxyd>h2:before{counter-increment:h;content:counter(h);display:inline-grid;place-items:center;width:30px;height:30px;border-radius:8px;background:var(--c);color:#fff;font-size:16px;margin-inline-end:8px}',
            'areas' => '.atext{border-radius:12px}.abox{border:2px solid var(--c)}',
            'alfa' => 'body.sk-alfa{background:#fff}.sk-alfa .top{border-bottom:1px solid var(--line)}.sk-alfa .top h1{color:#0f2747!important;font-weight:800}.sk-alfa .atext{border:0;box-shadow:0 0 0 1px var(--line),0 10px 30px rgba(15,39,71,.06)}.sk-alfa .atext h2{color:#0f2747}.sk-alfa .atext h2:after{content:"";display:block;width:56px;height:4px;background:var(--c);border-radius:4px;margin-top:8px}.sk-alfa .abox{border-top:4px solid var(--c)}.sk-alfa .cta{background:#0f2747}',
        ];
        $v = '.hv-center .ahero{text-align:center}.hv-center .lead{margin:0 auto}.hv-center .btns{justify-content:center}'
            . '.hv-split .hero{padding-bottom:44px}.himg{width:100%;max-width:420px;border-radius:20px;aspect-ratio:4/3;object-fit:cover;box-shadow:0 20px 40px rgba(0,0,0,.25)}'
            . '.hcard{background:rgba(255,255,255,.96);color:var(--ink);border-radius:24px;padding:24px 26px;box-shadow:0 18px 40px rgba(15,23,42,.18);max-width:900px}.hcard .meta{color:var(--mut)}'
            . '.bv-start.side{grid-template-columns:300px minmax(0,1fr)}.bv-start .aside{order:-1}@media(max-width:900px){.bv-start.side{grid-template-columns:1fr}.bv-start .aside{order:2}}'
            . '.bv-wide{max-width:1120px}.bv-wide .atext{border:0;background:transparent;padding:0}.bv-wide .atext h2{background:#fff;border:1px solid var(--line);border-radius:12px;padding:10px 14px}'
            . '.keys{background:var(--c);color:#fff;border-radius:16px;padding:14px 18px;margin-bottom:18px}.keys ul{margin:6px 0 0;padding-inline-start:20px}.keys li{margin:3px 0}'
            . '.top.tn-light{background:#f6f9fc!important;color:#0f172a!important}.top.tn-light h1,.top.tn-light .lead,.top.tn-light .meta,.top.tn-light .kick,.top.tn-light .nav a{color:#0f172a!important}.top.tn-light .lead{opacity:.85}'
            . '.top.tn-dark{background:radial-gradient(1200px 400px at 80% -10%,color-mix(in srgb,var(--c) 45%,transparent),transparent),#0b1726!important;color:#fff!important}.top.tn-dark h1,.top.tn-dark .lead,.top.tn-dark .meta,.top.tn-dark .nav a{color:#fff!important}'
            . '.hv-photo,.hv-photo h1,.hv-photo .meta,.hv-photo .nav a,.hv-photo .crumb a,.hv-photo .crumb{color:#fff!important}.hv-photo .ahero{padding:60px 20px 70px}.crumb{font-size:14px;margin:0 0 12px;opacity:.9}.crumb a{text-decoration:none;color:inherit}'
            . '.bx{border:2px solid rgba(255,255,255,.45);border-radius:24px;padding:26px 28px;max-width:820px}.tn-light .bx{border-color:var(--line);background:#fff}.badge{display:inline-block;background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.4);border-radius:999px;padding:4px 14px;font-weight:700;font-size:14px;margin-bottom:8px}.tn-light .badge{background:var(--bg);border-color:var(--line);color:var(--c)}.hv-box .ahero{padding-bottom:70px}'
            . '.chips4{display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-top:-40px;position:relative;z-index:2}.chips4 a{display:flex;align-items:center;gap:10px;background:#fff;border:1px solid var(--line);border-radius:18px;padding:14px;font-weight:800;text-decoration:none;color:var(--ink);box-shadow:0 10px 24px rgba(15,23,42,.08)}.chips4 .ic{display:grid;place-items:center;width:44px;height:44px;border-radius:50%;background:var(--c);color:#fff;flex:none}.chips4 .ic svg{width:24px;height:24px}@media(max-width:760px){.chips4{grid-template-columns:1fr 1fr}}'
            . '.hv-alfa .ahero{grid-template-columns:1fr;gap:18px}.feat3{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}.feat3>div{background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.3);border-radius:16px;padding:14px 16px;display:flex;flex-direction:column;gap:4px}.feat3 span{font-size:14px;opacity:.85}.tn-light .feat3>div{background:#fff;border-color:var(--line);border-top:4px solid var(--c)}@media(max-width:760px){.feat3{grid-template-columns:1fr}}'
            . '.bv-card{max-width:1000px}.bv-card .atext{border-radius:24px;padding:24px;box-shadow:0 12px 34px rgba(15,23,42,.07)}.cimg{width:100%;border-radius:18px;aspect-ratio:16/8;object-fit:cover;margin-bottom:18px}'
            . '.askbar{display:flex;flex-wrap:wrap;gap:16px;align-items:center;justify-content:space-between;border:1px solid var(--line);border-inline-start:6px solid var(--c);background:#fff;border-radius:20px;padding:20px 24px}.askbar h2{margin:0 0 4px}.askbar p{margin:0;color:var(--mut)}'
            . '.appbox{display:flex;flex-wrap:wrap;gap:16px;align-items:center;justify-content:space-between;background:linear-gradient(135deg,var(--c),#0f172a);color:#fff;border-radius:22px;padding:22px 26px}.appbox h2{margin:0 0 6px}.appbox p{margin:0;opacity:.9}';
        return $a . $v . ($sk[$skin] ?? '');
    }

    /* ------------------------------------------------------------------ styles */

    private static function css($skin, $c) {
        $font = ['engaz' => 'Cairo', 'hboob' => 'Tajawal', 'app' => 'Almarai', 'siantak' => 'IBM Plex Sans Arabic', 'frost' => 'Readex Pro', 'guide' => 'Noto Kufi Arabic', 'pack' => 'Changa', 'areas' => 'El Messiri'][$skin];
        $base = ':root{--c:' . $c . ';--ink:#0f172a;--mut:#475569;--bg:#f8fafc;--card:#fff;--line:#e2e8f0}*{box-sizing:border-box}body{margin:0;font-family:"' . $font . '",system-ui,Tahoma,sans-serif;color:var(--ink);background:var(--bg);line-height:1.8;padding-bottom:64px}a{color:inherit}img{max-width:100%}.w{max-width:1120px;margin:0 auto;padding:0 16px}h1{font-size:clamp(26px,5vw,44px);line-height:1.35;margin:.2em 0}h2{font-size:clamp(21px,3.4vw,28px);margin:44px 0 16px}h3{margin:6px 0}section{scroll-margin-top:70px}'
            . '.nav{display:flex;align-items:center;gap:16px;padding:14px 16px}.logo{font-weight:900;font-size:22px;text-decoration:none;display:flex;align-items:center;gap:8px}.dot{width:14px;height:14px;border-radius:50%;background:var(--c);display:inline-block}.links{display:flex;gap:18px;margin-inline-start:auto}.links a{text-decoration:none;font-weight:600;opacity:.85}.navcall{text-decoration:none;font-weight:800;padding:8px 14px;border-radius:10px;background:var(--c);color:#fff}@media(max-width:760px){.links{display:none}.navcall{margin-inline-start:auto}}'
            . '.hero{display:grid;grid-template-columns:1.2fr .8fr;gap:24px;align-items:center;padding:28px 16px 56px}.hero.center{display:block;text-align:center}.art{color:var(--c)}@media(max-width:760px){.hero{grid-template-columns:1fr}.art,.phone{display:none}}.lead{font-size:17px;opacity:.92;max-width:640px}.center .lead{margin:0 auto}.kick{font-weight:800;opacity:.9;margin:0}'
            . '.btns{display:flex;gap:10px;flex-wrap:wrap;margin:18px 0}.center .btns{justify-content:center}.b{display:inline-flex;align-items:center;gap:6px;padding:13px 22px;border-radius:12px;font-weight:800;text-decoration:none;border:0;cursor:pointer;font:inherit;font-weight:800}.b.wa{background:#25d366;color:#fff}.b.call{background:#fff;color:var(--ink);border:2px solid var(--c)}.b.app,.b.quote{background:var(--c);color:#fff}'
            . '.badges{display:flex;flex-wrap:wrap;gap:8px;padding:0;margin:8px 0 0;list-style:none}.center .badges{justify-content:center}.badges li{background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.3);padding:6px 12px;border-radius:999px;font-size:14px;font-weight:600}'
            . '.cards{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:14px}.card{display:block;text-decoration:none;background:var(--card);border:1px solid var(--line);border-radius:16px;padding:18px;transition:transform .15s,box-shadow .15s}.card:hover{transform:translateY(-3px);box-shadow:0 10px 24px rgba(15,23,42,.08)}.card .ic{color:var(--c)}.card p{margin:0;color:var(--mut);font-size:14px}.card .more{display:inline-block;margin-top:8px;font-weight:800;color:var(--c);font-size:14px}'
            . '.band{background:#fff;border-block:1px solid var(--line);padding:8px 0 36px;margin-top:40px}.cols4,.props{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px}.cols4>div,.props>div{background:var(--bg);border-radius:14px;padding:16px}.props{margin-top:30px}.props>div{background:#fff;border:1px solid var(--line)}h4{margin:0 0 4px;font-size:17px}.cols4 p,.props p{margin:0;color:var(--mut);font-size:14px}'
            . '.steps{list-style:none;padding:0;margin:0;display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:14px;counter-reset:s}.steps li{background:#fff;border:1px solid var(--line);border-radius:16px;padding:16px}.steps b{display:inline-grid;place-items:center;width:34px;height:34px;border-radius:50%;background:var(--c);color:#fff}.steps p{margin:0;color:var(--mut);font-size:14px}'
            . 'details{background:#fff;border:1px solid var(--line);border-radius:12px;padding:12px 16px;margin-bottom:8px}summary{font-weight:800;cursor:pointer}.areas{color:var(--mut);font-size:14px}.chips{display:flex;flex-wrap:wrap;gap:8px}.chips span{background:var(--bg);border:1px solid var(--line);border-radius:999px;padding:7px 14px;font-weight:600}'
            . '.detail .two{display:grid;grid-template-columns:1fr 1fr;gap:20px}@media(max-width:760px){.detail .two{grid-template-columns:1fr}}.ticks,.dots{padding:0;list-style:none}.ticks li,.dots li{background:#fff;border:1px solid var(--line);border-radius:12px;padding:10px 14px;margin-bottom:8px}.ticks li:before{content:"✓ ";color:var(--c);font-weight:900}.dots li:before{content:"• ";color:var(--c);font-weight:900}.cities a{display:inline-block;margin:4px;padding:7px 12px;background:#fff;border:1px solid var(--line);border-radius:10px;text-decoration:none;font-weight:700}'
            . '.posts{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:14px}.post{display:block;background:#fff;border:1px solid var(--line);border-radius:14px;overflow:hidden;text-decoration:none}.post img,.post .ph{display:block;width:100%;aspect-ratio:16/9;object-fit:cover;background:linear-gradient(135deg,var(--c),#0f172a)}.post span{display:block;padding:10px 12px;font-weight:700;font-size:15px}'
            . '.cta{background:var(--c);color:#fff;text-align:center;padding:30px 0;margin-top:44px}.cta .btns{justify-content:center}.cta .b.app{background:#0f172a}'
            . 'footer{background:#0f172a;color:#cbd5e1;margin-top:48px;padding:30px 0 10px}.fcols{display:grid;grid-template-columns:2fr 1fr 1fr;gap:20px}@media(max-width:760px){.fcols{grid-template-columns:1fr}}footer a{display:block;text-decoration:none;color:#e2e8f0;margin:4px 0}footer b{color:#fff}.copy{text-align:center;font-size:13px;opacity:.7}'
            . '.fbar{position:fixed;inset-inline:0;bottom:0;display:flex;z-index:50;box-shadow:0 -4px 14px rgba(0,0,0,.12)}.fbar a{flex:1;text-align:center;padding:14px;font-weight:800;text-decoration:none;color:#fff}.fc{background:var(--c)}.fw{background:#25d366}#oxc-root,#oxc-fab,#oxc-panel{--oxc-main:var(--c)!important}@media(min-width:900px){.fbar{inset-inline:18px auto;bottom:18px;border-radius:16px;overflow:hidden;flex-direction:column}.fbar a{padding:12px 20px}}';
        $sk = [
            'engaz' => '.top{background:linear-gradient(135deg,#0b1d33,var(--c));color:#fff}.top .navcall{background:#fff;color:var(--ink)}',
            'hboob' => 'body{background:#f5f5f5}.tbar{background:#0f172a;color:#e2e8f0;font-size:14px}.tbar .w{display:flex;gap:16px;padding:7px 16px}.tbar a{text-decoration:none}.top{background:#fff;border-bottom:4px solid var(--c)}.top .hero{background:linear-gradient(120deg,var(--c),#0f172a);color:#fff;border-radius:22px;margin-bottom:24px}.sol{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-top:24px}@media(max-width:760px){.sol{grid-template-columns:1fr}}.solb{background:#fff;border-radius:16px;padding:22px;border-top:5px solid var(--c)}.solb a{font-weight:800;color:var(--c);text-decoration:none}.brands span{background:#fff}',
            'app' => '.top{background:radial-gradient(circle at 20% 20%,var(--c),#0f172a 70%);color:#fff}.phone{justify-self:center;width:250px;height:470px;border-radius:38px;background:#0f172a;padding:12px;box-shadow:0 30px 60px rgba(0,0,0,.35)}.scr{background:#f8fafc;color:var(--ink);border-radius:28px;height:100%;overflow:hidden}.sbar{background:var(--c);color:#fff;font-weight:800;padding:14px;text-align:center}.srow{display:flex;gap:10px;align-items:center;padding:10px 12px;border-bottom:1px solid var(--line);text-decoration:none}.srow .ic{color:var(--c)}.srow small{display:block;color:var(--mut);font-size:11px;line-height:1.5}.srow b{font-size:13px}.feat{columns:2;padding-inline-start:18px}@media(max-width:760px){.feat{columns:1}}',
            'frost' => '.top{background:linear-gradient(160deg,#0b1220,#1e293b 60%,var(--c));color:#fff}.pill{display:inline-block;background:rgba(255,255,255,.12);border:1px solid rgba(255,255,255,.3);padding:6px 14px;border-radius:999px;font-weight:700}.types{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-bottom:16px}.types div{background:#0f172a;color:#e2e8f0;border-radius:14px;padding:16px}.types b{display:block;font-size:20px;color:#fff}.ticks.cols{columns:2}@media(max-width:760px){.ticks.cols{columns:1}}',
            'guide' => '.top{background:linear-gradient(135deg,#f1f5f9,#fff);border-bottom:1px solid var(--line)}.top .navcall{background:var(--c)}.ask{display:block;width:min(640px,100%);margin:18px auto 0;padding:16px 20px;border-radius:16px;border:2px solid var(--c);background:#fff;font:inherit;font-weight:700;color:var(--mut);text-align:start;cursor:pointer;box-shadow:0 8px 24px rgba(15,23,42,.06)}.guide{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:10px}.guide a{display:flex;flex-direction:column;background:#fff;border:1px solid var(--line);border-inline-start:5px solid var(--c);border-radius:12px;padding:14px;text-decoration:none}.guide span{color:var(--c);font-weight:700;font-size:14px}',
            'pack' => '.top{background:linear-gradient(135deg,var(--c),#111827);color:#fff}.packs{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:14px}.pk{background:#fff;border:1px solid var(--line);border-radius:18px;padding:20px;display:flex;flex-direction:column;gap:6px}.pk.hot{border:2px solid var(--c);box-shadow:0 14px 30px rgba(15,23,42,.1)}.pk small{color:var(--mut)}.pk .b{justify-content:center}',
            'areas' => '.top{background:linear-gradient(180deg,#fff,#eef2f7);border-bottom:1px solid var(--line)}.top .navcall{background:var(--c)}.pill{display:inline-block;background:var(--c);color:#fff;font-weight:700;padding:6px 14px;border-radius:999px}.tabs{display:grid;grid-template-columns:1fr 1fr;gap:16px}@media(max-width:760px){.tabs{grid-template-columns:1fr}}.city{background:#fff;border:1px solid var(--line);border-radius:18px;padding:4px 18px 18px}.cl{display:flex;flex-wrap:wrap;gap:6px}.cl a{background:var(--bg);border:1px solid var(--line);border-radius:10px;padding:6px 10px;text-decoration:none;font-weight:700;font-size:14px}.dg{display:grid;grid-template-columns:repeat(auto-fill,minmax(110px,1fr));gap:6px;margin-top:12px}.dg span{font-size:13px;color:var(--mut);background:var(--bg);border-radius:8px;padding:5px 8px;text-align:center}',
            'siantak' => '.top{background:linear-gradient(180deg,var(--c),#0b3b3b);color:#fff}.pill{display:inline-block;background:#fff;color:var(--c);font-weight:800;padding:7px 16px;border-radius:999px;margin-top:10px}.rb{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;background:var(--bg);padding:18px;border-radius:18px}.rb label{display:flex;flex-direction:column;font-weight:700;gap:4px}.rb input,.rb select{font:inherit;padding:11px;border-radius:10px;border:1px solid var(--line);background:#fff}.rb .note{grid-column:1/-1;margin:0;color:var(--mut);font-size:13px}',
        ];
        return $base . $sk[$skin];
    }
}
