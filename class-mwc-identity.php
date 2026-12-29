<?php
/**
 * هوية أكسجين في بحث جوجل والذكاء الاصطناعي (علي 2026-12-21):
 * - كيان واحد واضح (HVACBusiness) فيه الاسم والشعار والرقم والمدن وكل حساباتنا الشغالة (sameAs) — بيتضاف لجراف Yoast على كل صفحة.
 * - معرض عام قابل للفهرسة /oxygen-gallery/ لكل صور المكتبة وفيديوهات يوتيوب، بنص بديل وعناوين باسمنا + ImageObject/VideoObject.
 * - خرايط صور وفيديو، و/llms.txt (حقائق الشركة لـ ChatGPT وGemini وClaude)، وإشعار IndexNow (Bing = مصدر بحث ChatGPT).
 * - مفيش لمس للقالب: صفحات مستقلة من الإضافة.
 */
if (!defined('ABSPATH')) exit;

class MWC_Identity {
    const OPT = 'mwc_identity';
    const VIDS = 'mwc_identity_videos';
    const BASE = 'oxygen-gallery';
    const SKIP = ['inbox', 'videos'];

    static function cfg() {
        $c = get_option(self::OPT, []); $c = is_array($c) ? $c : [];
        return array_merge([
            'name' => 'مجموعة أكسجين للصيانة والمقاولات العامة',
            'alt' => ['أكسجين', 'أكسجين للصيانة', 'Oxygen', 'Oxygen Maintenance', 'OXYGEN11', 'أكسجين للتكييف والتبريد'],
            'desc' => 'مجموعة أكسجين للصيانة والمقاولات العامة: صيانة وإصلاح وغسيل وتركيب المكيفات بكل أنواعها، وصيانة وتركيب غرف التبريد والتجميد، وخدمات الصيانة المنزلية والتجارية في مكة المكرمة وجدة.',
            'phone' => '+966536554731',
            'wa' => '966536554731',
            'cities' => ['مكة المكرمة', 'جدة'],
            'extra' => ['https://www.tiktok.com/@oxygen11.com'],
            'services' => ['صيانة المكيفات', 'إصلاح المكيفات', 'غسيل وتنظيف المكيفات', 'تركيب وفك ونقل المكيفات', 'بيع وشراء المكيفات المستعملة', 'صيانة غرف التبريد والتجميد', 'تركيب غرف التبريد والتجميد', 'صيانة منزلية وتجارية'],
        ], $c);
    }
    static function home() { return home_url('/'); }
    static function oid() { return self::home() . '#organization'; }
    static function logo() { return plugins_url('assets/oxygen-logo-512.png', __FILE__); }
    static function gurl($f = '') { return home_url('/' . self::BASE . '/' . ($f !== '' ? $f . '/' : '')); }

    /** كل حساباتنا الشغالة فعلًا (المربوطة والمفعّلة) + روابط ثابتة */
    static function same_as() {
        $out = [];
        if (class_exists('MWC_Social')) foreach (MWC_Social::chans() as $c) {
            if (empty($c['on']) || in_array($c['p'], ['haraj', 'tiktok'], true)) continue;
            $u = MWC_Social::view_url($c); if ($u) $out[] = $u;
        }
        foreach ((array) self::cfg()['extra'] as $u) if (wp_http_validate_url($u)) $out[] = $u;
        return array_values(array_unique($out));
    }

    static function org() {
        $c = self::cfg();
        $areas = array_map(function ($n) { return ['@type' => 'City', 'name' => $n]; }, (array) $c['cities']);
        return [
            '@type' => ['HVACBusiness', 'LocalBusiness', 'Organization'], '@id' => self::oid(),
            'name' => $c['name'], 'alternateName' => array_values((array) $c['alt']), 'description' => $c['desc'],
            'url' => self::home(), 'telephone' => $c['phone'],
            'logo' => ['@type' => 'ImageObject', '@id' => self::home() . '#logo', 'url' => self::logo(), 'contentUrl' => self::logo(), 'width' => 512, 'height' => 512, 'caption' => $c['name']],
            'image' => ['@id' => self::home() . '#logo'],
            'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'مكة المكرمة', 'addressRegion' => 'منطقة مكة المكرمة', 'addressCountry' => 'SA'],
            'areaServed' => $areas, 'priceRange' => '$$', 'currenciesAccepted' => 'SAR',
            'openingHoursSpecification' => [['@type' => 'OpeningHoursSpecification', 'dayOfWeek' => ['Saturday', 'Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'], 'opens' => '00:00', 'closes' => '23:59']],
            'contactPoint' => [['@type' => 'ContactPoint', 'telephone' => $c['phone'], 'contactType' => 'customer service', 'areaServed' => 'SA', 'availableLanguage' => ['ar', 'en']]],
            'knowsAbout' => array_values((array) $c['services']),
            'makesOffer' => array_map(function ($s) { return ['@type' => 'Offer', 'itemOffered' => ['@type' => 'Service', 'name' => $s, 'areaServed' => 'مكة المكرمة، جدة']]; }, (array) $c['services']),
            'subOrganization' => ['@type' => 'LocalBusiness', 'name' => 'متقن للصيانة والمقاولات العامة', 'url' => 'https://mutqan.oxygen11.com/'],
            'sameAs' => self::same_as(),
        ];
    }

    /* ---------- Yoast: الكيان على كل صفحة ---------- */
    static function graph($g) {
        if (!is_array($g)) return $g;
        foreach ($g as &$n) {
            $t = (array) ($n['@type'] ?? []);
            if (in_array('WebSite', $t, true)) { $n['publisher'] = ['@id' => self::oid()]; $n['name'] = 'أكسجين'; $n['alternateName'] = self::cfg()['name']; }
            if (in_array('WebPage', $t, true) && is_front_page()) $n['about'] = ['@id' => self::oid()];
        }
        unset($n);
        $g[] = self::org();
        return $g;
    }

    /* ---------- المكتبة ---------- */
    static function title_of($name) {
        $s = preg_replace('~^\d{8}-\d{6}-[0-9a-f]{6}-~', '', pathinfo($name, PATHINFO_FILENAME));
        $s = trim(preg_replace('~[_\-]+~u', ' ', $s));
        $s = trim(preg_replace('~\s+[0-9a-f]{4}$~', '', $s));   // لاحقة التمييز
        if (preg_match('~^[a-z]+\s*\d*$~i', $s) || strpos($s, 'rasm ') === 0) $s = '';   // tip 11 / offer 4 → بلا معنى
        return $s;
    }
    static function cap_of($folder, $name) {
        $m = class_exists('MWC_Status') ? MWC_Status::meta_of($folder, $name) : [];
        $t = trim(preg_replace('~#\S+~u', '', strtok((string) ($m['caption'] ?? ''), "\n") ?: ''));
        return mb_substr($t, 0, 160);
    }
    static function folders() {
        $out = [];
        if (!class_exists('MWC_Status')) return $out;
        foreach (MWC_Status::all_folders() as $k => $label) if (!in_array($k, self::SKIP, true)) $out[$k] = $label;
        return $out;
    }
    static function images($folder) {
        if (!class_exists('MWC_Status')) return [];
        $out = []; $c = self::cfg(); $brand = 'أكسجين للصيانة';
        $label = self::folders()[$folder] ?? '';
        foreach (MWC_Status::files($folder) as $f) {
            $m = MWC_Status::meta_of($folder, $f['name']);
            if (MWC_Status::nopub($m)) continue;
            $t = self::title_of($f['name']);
            $dz = ($m['src'] ?? '') === 'design' && class_exists('MWC_Design'); if ($dz) $t = MWC_Design::gtitle($m, $f['name']);
            $sq = $dz && class_exists('MWC_Titles') ? MWC_Titles::search($m) : ''; $alt = $dz ? $t . ($sq !== '' ? ' — ' . $sq : '') . ' — ' . $brand : trim(($t ? $t . ' — ' : '') . $label . ' — ' . $brand . ' مكة وجدة');
            $out[] = ['url' => $f['url'], 'name' => $f['name'], 'alt' => $alt, 'title' => $t ?: $label, 'cap' => self::cap_of($folder, $f['name']) ?: $c['name'], 'ts' => $f['ts'], 'w' => (int) ($m['w'] ?? 0), 'h' => (int) ($m['h'] ?? 0)];
        }
        usort($out, function ($a, $b) { return $b['ts'] <=> $a['ts']; });
        return $out;
    }
    /** فيديوهات يوتيوب اللي اتنشرت (بتتحفظ دايمًا — السجل بيتقص بعد 300) */
    static function videos() {
        $v = get_option(self::VIDS, []); $v = is_array($v) ? $v : []; $add = 0;
        if (class_exists('MWC_Social')) {
            $yt = [];
            foreach (MWC_Social::chans() as $c) if ($c['p'] === 'youtube') $yt[$c['name']] = 1;
            foreach ((array) get_option(MWC_Social::LOG, []) as $l) {
                if (empty($l['ok']) || empty($yt[$l['ch'] ?? ''])) continue;
                if (!preg_match('~([A-Za-z0-9_-]{11})\s*$~', (string) ($l['msg'] ?? ''), $m) || isset($v[$m[1]])) continue;
                $fl = self::folders()[$l['f'] ?? ''] ?? 'فيديو';
                $t = self::title_of((string) ($l['n'] ?? ''));
                $v[$m[1]] = ['id' => $m[1], 'at' => (int) $l['at'], 'ch' => (string) $l['ch'], 'f' => (string) ($l['f'] ?? ''), 't' => mb_substr(($t && !preg_match('~[A-Za-z]{6,}~', $t) ? $t . ' — ' : '') . $fl . ' | أكسجين للصيانة مكة وجدة', 0, 95)];
                $add++;
            }
        }
        if ($add) { uasort($v, function ($a, $b) { return $b['at'] <=> $a['at']; }); $v = array_slice($v, 0, 500, true); update_option(self::VIDS, $v, false); }
        $T = get_option('mwc_yt_titles', []); foreach ($v as $k => &$x) { if (!empty($T[$k])) $x['t'] = $T[$k]; else $x['t'] = trim(preg_replace('~🎬[^|]*|🎨 تصميمات أكسجين~u', 'صيانة مكيفات', $x['t'])); $x['t'] = trim(preg_replace(['~\s(?:split|hero|card|oxy|illus|rasm)(?=\s|$)~iu', '~\s{2,}~u'], ['', ' '], $x['t'])); } unset($x);   // عنوان يوتيوب نفسه
        return array_values($v);
    }
    static function vschema($x) {
        $c = self::cfg();
        return ['@type' => 'VideoObject', 'name' => $x['t'], 'description' => $x['t'] . ' — ' . $c['desc'], 'thumbnailUrl' => 'https://i.ytimg.com/vi/' . $x['id'] . '/hqdefault.jpg',
            'uploadDate' => gmdate('c', $x['at']), 'contentUrl' => 'https://www.youtube.com/shorts/' . $x['id'], 'embedUrl' => 'https://www.youtube.com/embed/' . $x['id'],
            'publisher' => ['@id' => self::oid()], 'creator' => ['@id' => self::oid()], 'inLanguage' => 'ar'];
    }
    static function ischema($i) {
        $c = self::cfg();
        return ['@type' => 'ImageObject', 'contentUrl' => $i['url'], 'url' => $i['url'], 'name' => $i['title'], 'caption' => $i['alt'], 'description' => $i['cap'],
            'creator' => ['@id' => self::oid()], 'copyrightHolder' => ['@id' => self::oid()], 'creditText' => $c['name'],
            'copyrightNotice' => '© ' . $c['name'], 'license' => self::gurl() . '#license', 'acquireLicensePage' => self::home() . 'wa', 'uploadDate' => gmdate('c', $i['ts'])];
    }

    /* ---------- الصفحات العامة ---------- */
    static function route() {
        $path = trim((string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH), '/');
        if ($path === 'llms.txt') self::out('text/plain', self::llms());
        if ($path === 'oxygen-image-sitemap.xml') self::out('application/xml', self::img_sitemap());
        if ($path === 'oxygen-video-sitemap.xml') self::out('application/xml', self::vid_sitemap());
        $k = self::ixkey(); if ($path === $k . '.txt') self::out('text/plain', $k);
        if ($path === self::BASE) self::page('');
        if (strpos($path, self::BASE . '/') === 0) {
            $f = substr($path, strlen(self::BASE) + 1);
            if ($f === 'videos') self::page('videos');
            if (isset(self::folders()[$f])) self::page($f);
        }
    }
    static function out($type, $body) {
        status_header(200); nocache_headers(); header('Content-Type: ' . $type . '; charset=utf-8'); header('X-Robots-Tag: index, follow');
        header('Cache-Control: public, max-age=3600');
        echo $body; exit;
    }
    static function e($s) { return esc_html((string) $s); }
    static function a($s) { return esc_attr((string) $s); }

    static function page($f) {
        $c = self::cfg(); $fl = self::folders(); $vids = self::videos();
        if ($f === 'videos') { $title = 'فيديوهات ' . $c['name'] . ' — صيانة مكيفات وغرف تبريد مكة وجدة'; }
        elseif ($f !== '') { $title = $fl[$f] . ' في مكة وجدة — صور ' . $c['name']; }
        else { $title = 'معرض صور وفيديوهات أكسجين للصيانة — ' . $c['name']; }
        $canon = $f === '' ? self::gurl() : self::gurl($f);
        $graph = [self::org()];
        $body = '';
        $first = '';
        $sections = $f === '' ? array_keys($fl) : ($f === 'videos' ? [] : [$f]);
        foreach ($sections as $k) {
            $imgs = self::images($k); if (!$imgs) continue;
            if ($f === '') $imgs = array_slice($imgs, 0, 12);
            $first = $first ?: $imgs[0]['url'];
            $body .= '<section><h2><a href="' . self::a(self::gurl($k)) . '">' . self::e($fl[$k]) . '</a></h2><div class="g">';
            foreach ($imgs as $n => $i) {
                $body .= '<figure><a href="' . self::a($i['url']) . '"><img src="' . self::a($i['url']) . '" alt="' . self::a($i['alt']) . '" title="' . self::a($i['title']) . '"' . ($i['w'] ? ' width="' . $i['w'] . '" height="' . $i['h'] . '"' : '') . ($n > 3 ? ' loading="lazy"' : '') . ' decoding="async"></a><figcaption>' . self::e($i['title']) . '<small>' . self::e($i['cap']) . '</small></figcaption></figure>';
                $graph[] = self::ischema($i);
            }
            $body .= '</div>' . ($f === '' ? '<p class="more"><a href="' . self::a(self::gurl($k)) . '">كل صور ' . self::e($fl[$k]) . ' ←</a></p>' : '') . '</section>';
        }
        if ($f === '' || $f === 'videos') {
            $list = $f === '' ? array_slice($vids, 0, 12) : $vids;
            if ($list) {
                $body .= '<section><h2><a href="' . self::a(self::gurl('videos')) . '">فيديوهات أكسجين على يوتيوب</a></h2><div class="g v">';
                foreach ($list as $x) {
                    $th = 'https://i.ytimg.com/vi/' . $x['id'] . '/hqdefault.jpg';
                    $first = $first ?: $th;
                    $body .= '<figure><a href="https://www.youtube.com/shorts/' . self::a($x['id']) . '" target="_blank" rel="noopener"><img src="' . self::a($th) . '" alt="' . self::a($x['t']) . '" loading="lazy" decoding="async"><span class="pl">▶</span></a><figcaption>' . self::e($x['t']) . '</figcaption></figure>';
                    $graph[] = self::vschema($x);
                }
                $body .= '</div>' . ($f === '' ? '<p class="more"><a href="' . self::a(self::gurl('videos')) . '">كل الفيديوهات ←</a></p>' : '') . '</section>';
            }
        }
        $nav = '<nav><a href="' . self::a(self::gurl()) . '">الكل</a>';
        foreach ($fl as $k => $l) $nav .= '<a href="' . self::a(self::gurl($k)) . '"' . ($k === $f ? ' class="on"' : '') . '>' . self::e($l) . '</a>';
        $nav .= '<a href="' . self::a(self::gurl('videos')) . '"' . ($f === 'videos' ? ' class="on"' : '') . '>فيديوهات</a></nav>';
        $links = '';
        foreach (self::same_as() as $u) { $h = preg_replace('~^www\.~', '', (string) wp_parse_url($u, PHP_URL_HOST)); $links .= '<a href="' . self::a($u) . '" rel="me noopener" target="_blank">' . self::e($h) . '</a>'; }
        $graph[] = ['@type' => 'CollectionPage', '@id' => $canon . '#page', 'url' => $canon, 'name' => $title, 'inLanguage' => 'ar', 'about' => ['@id' => self::oid()], 'publisher' => ['@id' => self::oid()], 'isPartOf' => ['@id' => self::home() . '#website']];
        $desc = $c['desc'];
        $ld = wp_json_encode(['@context' => 'https://schema.org', '@graph' => $graph], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        status_header(200); header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: public, max-age=1800');
        ?><!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?php echo self::e($title); ?></title><meta name="description" content="<?php echo self::a($desc); ?>"><link rel="canonical" href="<?php echo self::a($canon); ?>">
<meta name="robots" content="index,follow,max-image-preview:large,max-video-preview:-1"><meta property="og:type" content="website"><meta property="og:site_name" content="أكسجين"><meta property="og:title" content="<?php echo self::a($title); ?>"><meta property="og:description" content="<?php echo self::a($desc); ?>"><meta property="og:url" content="<?php echo self::a($canon); ?>"><meta property="og:image" content="<?php echo self::a($first ?: self::logo()); ?>"><meta name="twitter:card" content="summary_large_image"><link rel="icon" href="<?php echo self::a(self::logo()); ?>">
<script type="application/ld+json"><?php echo $ld; ?></script>
<style>body{margin:0;font-family:Tahoma,system-ui,sans-serif;background:#f6f7f9;color:#1d2430}header{background:#fff;padding:18px 16px;display:flex;gap:14px;align-items:center;border-bottom:3px solid #d71920}header img{width:64px;height:64px;border-radius:14px}h1{font-size:20px;margin:0 0 4px}header p{margin:0;font-size:14px;color:#555}nav{display:flex;gap:8px;overflow:auto;padding:10px 16px;background:#fff}nav a{white-space:nowrap;padding:6px 12px;border-radius:99px;background:#eef0f3;color:#1d2430;text-decoration:none;font-size:14px}nav a.on{background:#d71920;color:#fff}main{padding:8px 16px 40px;max-width:1200px;margin:auto}h2{font-size:18px}h2 a{color:#d71920;text-decoration:none}.g{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:12px}figure{margin:0;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 1px 3px #0001;position:relative}figure img{width:100%;height:auto;aspect-ratio:1/1;object-fit:cover;display:block}.v figure img{aspect-ratio:9/16}.pl{position:absolute;top:8px;left:8px;background:#d71920;color:#fff;border-radius:99px;width:30px;height:30px;display:grid;place-items:center}figcaption{padding:8px;font-size:13px;font-weight:bold}figcaption small{display:block;font-weight:normal;color:#666;margin-top:3px}.more a{color:#d71920}.cta{display:flex;gap:10px;flex-wrap:wrap;margin:12px 0}.cta a{background:#25d366;color:#fff;padding:10px 16px;border-radius:10px;text-decoration:none;font-weight:bold}.cta a.t{background:#1d2430}.links{display:flex;gap:8px;flex-wrap:wrap;font-size:13px}.links a{color:#1d2430}footer{padding:20px 16px;font-size:13px;color:#555;background:#fff}</style></head><body>
<header><img src="<?php echo self::a(self::logo()); ?>" alt="شعار <?php echo self::a($c['name']); ?>" width="64" height="64"><div><h1><?php echo self::e($title); ?></h1><p><?php echo self::e($desc); ?></p></div></header>
<?php echo $nav; ?><main><div class="cta"><a href="whatsapp://send?phone=<?php echo self::a($c['wa']); ?>">واتساب أكسجين</a><a class="t" href="tel:<?php echo self::a($c['phone']); ?>">اتصال <?php echo self::e($c['phone']); ?></a><a class="t" href="<?php echo self::a(self::home()); ?>">oxygen11.com</a></div>
<?php echo $body; ?></main>
<footer id="license"><p>كل الصور والفيديوهات ملك <?php echo self::e($c['name']); ?> (أكسجين — oxygen11.com). إعادة الاستخدام بإذن من الشركة.</p><div class="links"><?php echo $links; ?></div></footer></body></html><?php
        exit;
    }

    /* ---------- خرايط الصور والفيديو ---------- */
    static function img_sitemap() {
        $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">';
        $x .= '<url><loc>' . esc_url(self::gurl()) . '</loc><image:image><image:loc>' . esc_url(self::logo()) . '</image:loc></image:image></url>';
        foreach (array_keys(self::folders()) as $k) {
            $imgs = self::images($k); if (!$imgs) continue;
            $x .= '<url><loc>' . esc_url(self::gurl($k)) . '</loc><lastmod>' . gmdate('c', $imgs[0]['ts']) . '</lastmod>';
            foreach (array_slice($imgs, 0, 1000) as $i) $x .= '<image:image><image:loc>' . esc_url($i['url']) . '</image:loc></image:image>';
            $x .= '</url>';
        }
        return $x . '</urlset>';
    }
    static function vid_sitemap() {
        $x = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">';
        $v = self::videos();
        if ($v) {
            $x .= '<url><loc>' . esc_url(self::gurl('videos')) . '</loc>';
            foreach (array_slice($v, 0, 500) as $i) {
                $x .= '<video:video><video:thumbnail_loc>' . esc_url('https://i.ytimg.com/vi/' . $i['id'] . '/hqdefault.jpg') . '</video:thumbnail_loc><video:title>' . esc_html($i['t']) . '</video:title><video:description>' . esc_html($i['t'] . ' — ' . self::cfg()['name']) . '</video:description><video:player_loc>' . esc_url('https://www.youtube.com/embed/' . $i['id']) . '</video:player_loc><video:publication_date>' . gmdate('c', $i['at']) . '</video:publication_date><video:uploader info="' . esc_url(self::home()) . '">أكسجين</video:uploader></video:video>';
            }
            $x .= '</url>';
        }
        return $x . '</urlset>';
    }
    static function maps() { return [home_url('/oxygen-image-sitemap.xml'), home_url('/oxygen-video-sitemap.xml')]; }
    static function robots($txt) {
        $add = '';
        foreach (self::maps() as $m) if (strpos($txt, $m) === false) $add .= "Sitemap: $m\n";
        return rtrim($txt) . "\n" . $add;
    }
    static function yoast_index($s) {
        foreach (self::maps() as $m) $s .= '<sitemap><loc>' . esc_url($m) . '</loc><lastmod>' . gmdate('c') . '</lastmod></sitemap>';
        return $s;
    }

    /* ---------- llms.txt: حقائق الشركة للذكاء الاصطناعي ---------- */
    static function llms() {
        $c = self::cfg();
        $t = '# ' . $c['name'] . " (أكسجين — Oxygen)\n\n> " . $c['desc'] . "\n\n";
        $t .= "## حقائق أساسية\n- الاسم الرسمي: " . $c['name'] . "\n- أسماء أخرى: " . implode('، ', (array) $c['alt']) . "\n- الموقع الرسمي: " . self::home() . "\n- مدن الخدمة: " . implode(' و', (array) $c['cities']) . " (المملكة العربية السعودية)\n- الهاتف وواتساب: " . $c['phone'] . "\n- الشعار: " . self::logo() . "\n- العلامة الشقيقة: متقن للصيانة والمقاولات العامة — https://mutqan.oxygen11.com/\n\n";
        $t .= "## الخدمات\n"; foreach ((array) $c['services'] as $s) $t .= '- ' . $s . "\n";
        $t .= "\n## الحسابات الرسمية\n"; foreach (self::same_as() as $u) $t .= '- ' . $u . "\n";
        $t .= "\n## صور وفيديوهات رسمية\n- [معرض أكسجين](" . self::gurl() . ")\n";
        foreach (self::folders() as $k => $l) $t .= '- [' . $l . '](' . self::gurl($k) . ")\n";
        $t .= '- [فيديوهات](' . self::gurl('videos') . ")\n\n## الطلب\n- اطلب خدمة من التطبيق: " . home_url('/app/') . "\n- واتساب: " . self::home() . "wa" . "\n";
        return $t;
    }

    /* ---------- IndexNow (Bing/Yandex — ChatGPT بيبحث بـ Bing) ---------- */
    static function ixkey() {
        $k = get_option('mwc_indexnow_key');
        if (!$k) { $k = bin2hex(random_bytes(16)); update_option('mwc_indexnow_key', $k, true); }
        return $k;
    }
    static function ping() {
        if (get_transient('mwc_ident_ping')) return;
        set_transient('mwc_ident_ping', 1, 12 * HOUR_IN_SECONDS);
        $urls = array_merge([self::gurl(), self::gurl('videos'), home_url('/llms.txt'), self::home()], array_map([__CLASS__, 'gurl'], array_keys(self::folders())));
        $host = wp_parse_url(self::home(), PHP_URL_HOST); $k = self::ixkey();
        $r = wp_remote_post('https://api.indexnow.org/indexnow', ['timeout' => 10, 'headers' => ['Content-Type' => 'application/json; charset=utf-8'],
            'body' => wp_json_encode(['host' => $host, 'key' => $k, 'keyLocation' => home_url('/' . $k . '.txt'), 'urlList' => $urls])]);
        update_option('mwc_ident_ping_last', ['at' => time(), 'code' => is_wp_error($r) ? $r->get_error_message() : wp_remote_retrieve_response_code($r), 'n' => count($urls)], false);
    }

    /* ---------- حالة للمالك (من غير أسرار) ---------- */
    static function rest() {
        register_rest_route(MWC_NS, '/identity', ['methods' => 'GET', 'permission_callback' => ['MWC_Rest', 'auth'], 'callback' => function () {
            if (!MWC_Users::can('settings')) return new WP_Error('mwc_perm', 'للمالك بس', ['status' => 403]);
            $n = 0; foreach (array_keys(self::folders()) as $k) $n += count(self::images($k));
            return ['org' => self::org(), 'gallery' => self::gurl(), 'images' => $n, 'videos' => count(self::videos()), 'maps' => self::maps(), 'llms' => home_url('/llms.txt'), 'ping' => get_option('mwc_ident_ping_last')];
        }]);
    }
}

add_action('init', ['MWC_Identity', 'route'], 2);
add_filter('wpseo_schema_graph', ['MWC_Identity', 'graph'], 20);
add_filter('robots_txt', ['MWC_Identity', 'robots'], 99);
add_filter('wpseo_sitemap_index', ['MWC_Identity', 'yoast_index']);
add_action('rest_api_init', ['MWC_Identity', 'rest']);
add_action('mwc_tick', ['MWC_Identity', 'ping']);
