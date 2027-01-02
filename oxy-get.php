<?php
/**
 * علي 2027-01-02: صفحة تثبيت تطبيق العميل (/get) لمتقن وكل المواقع الفرعية، باسم الموقع ولوجوه. نفس فكرة oxygen-install-page.php بتاعة أكسجين.
 * العميل ما بينزلش ملف APK خالص (تثبيت من المتصفح نفسه)، فتحذير كروم «قد يكون هذا الملف ضارًا» ما يظهرلوش.
 * بيتحمل من mu-plugins/oxy-get-loader.php على كل موقع. تطبيقات الفريق (أسماء ملفات تانية) زي ما هي. الرجوع: امسح اللودر.
 */
if (!defined('ABSPATH')) { exit; }
if (!function_exists('oxy_get_name')) {
function oxy_get_host() { return preg_replace('/[^a-z0-9.-]/', '', strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''))); }
function oxy_get_name() { $n = trim((string) preg_split('/\s*(?:للصيانة|لصيانة|\||—|-)/u', strip_tags((string) get_option('blogname')))[0]); return htmlspecialchars($n !== '' ? $n : 'الصيانة', ENT_QUOTES, 'UTF-8'); }
add_action('muplugins_loaded', function () {
    $p = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH); $m = $_SERVER['REQUEST_METHOD'] ?? 'GET'; if ($m !== 'GET' && $m !== 'HEAD') { return; }
    $wv = strpos((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), '; wv)') !== false;   // جوه تطبيق متثبت: من غير تحويل
    if (rtrim($p, '/') === '/app/get' || (!$wv && preg_match('~/mutqan/v1/apk/?$~', $p) && ($_GET['f'] ?? '') === 'oxygen-app.apk')) { header('Cache-Control: no-store'); header('X-LiteSpeed-Cache-Control: no-cache'); header('Location: /get', true, 302); exit; }
    if (rtrim($p, '/') === '/get') { oxy_get_page(); exit; }
    if ($m !== 'GET' || !in_array($p, ['/', '/app/', '/app/index.html'], true)) { return; }
    ob_start(function ($h) {   // زرار «تطبيق أندرويد (APK)» بتاع العميل ← صفحة التثبيت
        if (strpos($h, '/app/manifest.webmanifest') === false || strpos($h, 'id="oxy-get"') !== false || ($i = strripos($h, '</body>')) === false) { return $h; }
        $js = <<<'J'
<script id="oxy-get">(function(){var S='a[href$="/oxygen-app.apk"],a[href*="apk?f=oxygen-app.apk"]',U='/get';if(/; wv\)/.test(navigator.userAgent))return;
document.addEventListener('click',function(e){var a=e.target&&e.target.closest&&e.target.closest(S);if(a){e.preventDefault();e.stopPropagation();location.href=U}},true);
function chk(){var n=0,t=setInterval(function(){if(location.hash.indexOf('#/install')!==0||++n>20){clearInterval(t);return}if(document.querySelector(S)){clearInterval(t);location.replace(U)}},100)}
window.addEventListener('hashchange',chk);var ps=history.pushState;history.pushState=function(){var r=ps.apply(this,arguments);chk();return r};chk()})();</script>
J;
        return substr($h, 0, $i) . $js . substr($h, $i);
    });
}, 0);
function oxy_get_page() {
    $n = oxy_get_name(); $h = oxy_get_host();
    http_response_code(200); header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-cache, no-store, must-revalidate'); header('X-LiteSpeed-Cache-Control: no-cache'); header('X-Robots-Tag: noindex');
    ?><!doctype html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>تثبيت تطبيق <?php echo $n; ?></title><meta name="theme-color" content="#0f3b5c"><meta name="description" content="ثبّت تطبيق <?php echo $n; ?> على جوالك">
<meta property="og:title" content="تطبيق <?php echo $n; ?>"><meta property="og:description" content="ثبّت التطبيق على جوالك بضغطة"><meta property="og:image" content="https://<?php echo $h; ?>/app/icon-512.png">
<link rel="manifest" href="/app/manifest.webmanifest"><link rel="icon" href="/app/icon-192.png"><link rel="apple-touch-icon" href="/app/icon-192.png"><meta name="apple-mobile-web-app-title" content="<?php echo $n; ?>">
<style>
*{box-sizing:border-box}body{margin:0;min-height:100vh;background:#0f3b5c;color:#fff;font-family:system-ui,"Segoe UI",Tahoma,sans-serif;display:flex;align-items:center;justify-content:center;padding:24px;text-align:center}
main{width:100%;max-width:380px}img{width:104px;height:104px;border-radius:24px;background:#fff}h1{font-size:26px;margin:18px 0 6px}p{margin:0 0 22px;line-height:1.7;color:#d5e4ee;font-size:16px}
.b{display:block;width:100%;border:0;border-radius:16px;padding:18px;font-family:inherit;font-size:20px;font-weight:700;line-height:1.3;background:#fff;color:#0f3b5c;text-decoration:none;cursor:pointer}.b[disabled]{opacity:.65}.b:focus-visible,.l:focus-visible{outline:3px solid #7fd1ff;outline-offset:3px}
.l{display:inline-block;margin-top:18px;padding:10px;color:#d5e4ee;font-size:15px}ol{text-align:right;background:rgba(255,255,255,.1);border-radius:16px;padding:18px 40px 18px 18px;margin:0;line-height:2;font-size:17px}[hidden]{display:none!important}
</style></head><body><main>
<img src="/app/icon-192.png" alt="<?php echo $n; ?>" width="104" height="104"><h1>تطبيق <?php echo $n; ?></h1><p id="m" role="status">اطلب الصيانة وتابع طلبك من جوالك</p>
<button class="b" id="go" disabled>لحظة…</button><a class="b" id="ch" hidden>افتح في Chrome للتثبيت</a>
<ol id="and" hidden><li>اضغط ⋮ أعلى المتصفح</li><li>اختر «تثبيت التطبيق» أو «إضافة إلى الشاشة الرئيسية»</li><li>اضغط «تثبيت»</li></ol>
<ol id="ios" hidden><li>افتح الصفحة في Safari</li><li>اضغط زر المشاركة</li><li>اختر «إضافة إلى الشاشة الرئيسية»</li><li>اضغط «إضافة»</li></ol>
<a class="l" href="/app/">الدخول من غير تثبيت</a></main><script>
(function(){var $=function(i){return document.getElementById(i)},ev=null,done=false,ua=navigator.userAgent;
var ios=/iphone|ipad|ipod/i.test(ua)||(/Macintosh/.test(ua)&&navigator.maxTouchPoints>1),android=/android/i.test(ua);
if('serviceWorker' in navigator)navigator.serviceWorker.register('/app/sw.js',{scope:'/app/'}).catch(function(){});
function show(id){['go','ch','and','ios'].forEach(function(x){$(x).hidden=x!==id})}
if(ios){show('ios');$('m').textContent='ثبّت التطبيق على الآيفون بأربع خطوات';return}
if(android&&/FBAN|FBAV|Instagram|TikTok|musical_ly|BytedanceWebview|Snapchat|; wv\)/i.test(ua)){show('ch');$('ch').href='intent://'+location.host+'/get#Intent;scheme=https;package=com.android.chrome;end';return}
function ready(){show('go');$('go').disabled=false;$('go').textContent='تثبيت التطبيق'}
window.addEventListener('beforeinstallprompt',function(e){e.preventDefault();ev=e;if(!done)ready()});
window.addEventListener('appinstalled',function(){done=true;$('go').hidden=$('and').hidden=true;$('m').textContent='تم التثبيت ✅ أيقونة التطبيق على شاشة جوالك.'});
$('go').onclick=function(){if(!ev){$('m').textContent='لو التطبيق مثبت عندك من قبل، افتحه من أيقونته. لو لأ، ثبّته بهذه الخطوات:';show('and');return}var e=ev;ev=null;e.prompt();e.userChoice.then(function(r){if(r.outcome==='accepted'){$('go').disabled=true;$('go').textContent='جاري التثبيت…'}else if(!done)show('and')})};
setTimeout(function(){if(!ev&&!done)ready()},2500)})();
</script></body></html><?php
}
}
