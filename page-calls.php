<?php
/** 📞 «سجل المكالمات»: /calls/ — الشاشة بتاعة class-mwc-calls.php. نفس دخول مركز الواتساب. */
if (!defined('ABSPATH')) exit;
function mwca_calls_apk() {
    $f = __DIR__ . '/calls-app.apk'; nocache_headers(); if (strpos((string) $_SERVER['REQUEST_URI'], '/calls/app.apk') !== false) { header('Cache-Control: no-store'); wp_safe_redirect(home_url('/calls/app-' . MWC_Calls::APP . '.apk'), 302); exit; } header('X-LiteSpeed-Cache-Control: no-cache');
    if (!is_file($f)) { status_header(404); exit('app not found'); }
    status_header(200); header('Content-Type: application/vnd.android.package-archive'); header('Content-Disposition: attachment; filename="oxygen-' . MWC_Calls::APP . '.apk"'); header('Content-Length: ' . filesize($f)); readfile($f); exit;
}
function mwca_calls_page() {
    $js = plugins_url('calls.js', __FILE__) . '?v=' . MWCA_VER . '-' . (int) @filemtime(__DIR__ . '/calls.js');
    status_header(200); nocache_headers(); header('Content-Type: text/html; charset=utf-8'); header('X-LiteSpeed-Cache-Control: no-cache');
    ?><!doctype html>
<html lang="ar" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="robots" content="noindex,nofollow"><meta name="theme-color" content="#111b21"><title>المكالمات والتحويلات</title>
<style>
:root{--bg:#0b141a;--panel:#111b21;--p2:#202c33;--p3:#2a3942;--line:#26343c;--text:#e9edef;--muted:#9aabb5;--ok:#25c48f;--warn:#f2b84b;--bad:#ff7b88;--link:#6cc8f0}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font:15px/1.6 system-ui,-apple-system,"Segoe UI",Tahoma,sans-serif;padding-bottom:env(safe-area-inset-bottom)}
button,input,select,textarea{font:inherit;color:inherit}button{cursor:pointer;border:0;background:none}a{color:var(--link)}
input,select,textarea{width:100%;background:var(--p2);border:1px solid var(--line);border-radius:10px;padding:10px 12px;min-height:44px}textarea{min-height:76px;resize:vertical}
:focus-visible{outline:2px solid var(--link);outline-offset:2px}
header{position:sticky;top:0;z-index:5;background:var(--panel);border-bottom:1px solid var(--line);display:flex;align-items:center;gap:6px;padding:10px 14px}header h1{font-size:18px;margin:0;flex:1}
header a,header button{min-height:44px;padding:0 12px;border-radius:10px;background:var(--p2);color:var(--text);text-decoration:none;display:inline-flex;align-items:center;font-size:14px}
main{max-width:860px;margin:0 auto;padding:14px}
.chips{display:flex;gap:8px;overflow-x:auto;padding-bottom:4px;margin-bottom:10px;scrollbar-width:none}.chips button,.chips select{flex:none;width:auto;min-height:40px;padding:0 14px;border-radius:20px;background:var(--p2);border:1px solid var(--line)}.chips .on{background:var(--text);color:#0b141a;border-color:var(--text);font-weight:600}
.dates{display:flex;gap:8px;margin-bottom:10px}
.hero{background:var(--panel);border:1px solid var(--line);border-radius:14px;padding:16px;margin-bottom:12px}.hero p{margin:0}.hero .big{font-size:21px;font-weight:700;line-height:1.5}.hero .sub{color:var(--muted);margin-top:4px}
.kpis{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin-bottom:12px}.kpis button{background:var(--panel);border:1px solid var(--line);border-radius:12px;padding:10px 8px;text-align:center}.kpis b{display:block;font-size:24px;line-height:1.3;font-variant-numeric:tabular-nums}.kpis span{font-size:13px;color:var(--muted)}.kpis .on{border-color:var(--text);background:var(--p2)}
@media(max-width:520px){.kpis{grid-template-columns:repeat(2,1fr)}}
.row{display:flex;gap:12px;align-items:center;width:100%;text-align:right;padding:12px 14px;border-bottom:1px solid var(--line)}.row:last-child{border:0}.list{background:var(--panel);border:1px solid var(--line);border-radius:14px;overflow:hidden}
.row .g{flex:1;min-width:0}.row b,.row small{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.row small{color:var(--muted);font-size:13px}.row .e{text-align:left;flex:none;font-size:13px;color:var(--muted)}
.tag{display:inline-block;border-radius:7px;padding:1px 8px;font-size:12.5px;background:var(--p3)}.tag.work{background:#0d3b2e;color:#7ff0c6}.tag.ask{background:#41330f;color:#ffd98a}.tag.back{background:#47202a;color:#ffb3bc}
.ltr{direction:ltr;unicode-bidi:isolate;font-variant-numeric:tabular-nums}
h2{font-size:15px;margin:20px 0 8px}.src{padding:6px 14px}.src button{display:grid;grid-template-columns:1fr auto;gap:2px 10px;width:100%;text-align:right;padding:8px 0}.src i{grid-column:1/-1;height:6px;border-radius:3px;background:var(--ok);min-width:4px}
.muted{color:var(--muted)}.empty{padding:28px 18px;text-align:center;color:var(--muted)}.empty b{color:var(--text);display:block;margin-bottom:4px}
.btn{min-height:46px;padding:0 18px;border-radius:12px;background:var(--ok);color:#06251b;font-weight:700;display:inline-flex;align-items:center;justify-content:center;text-decoration:none}.btn.g{background:var(--p2);color:var(--text);border:1px solid var(--line);font-weight:500}.btn.r{background:none;color:var(--bad);border:1px solid #5a2a33;font-weight:500}.btns{display:flex;gap:8px;flex-wrap:wrap;margin:12px 0}
.sheet{position:fixed;inset:0;background:#000b;z-index:20;display:flex;align-items:flex-end;justify-content:center}.sheet>div{background:var(--panel);width:min(620px,100%);max-height:92dvh;overflow-y:auto;border-radius:18px 18px 0 0;padding:6px 16px calc(18px + env(safe-area-inset-bottom))}@media(min-width:700px){.sheet{align-items:center}.sheet>div{border-radius:18px}}
.sheet .top{position:sticky;top:0;background:var(--panel);display:flex;align-items:center;gap:8px;padding:8px 0;z-index:1}.sheet .top h3{margin:0;flex:1;font-size:18px}.x{width:44px;height:44px;font-size:20px}
.fld{margin:12px 0}.fld>label,.fld>span{display:block;font-size:14px;color:var(--muted);margin-bottom:5px}.seg{display:grid;grid-template-columns:repeat(3,1fr);gap:6px}.seg button{min-height:44px;border-radius:10px;background:var(--p2);border:1px solid var(--line)}.seg .on{background:var(--ok);color:#06251b;font-weight:700}
.pics{display:grid;grid-template-columns:repeat(auto-fill,minmax(105px,1fr));gap:6px}.pics button{position:relative;aspect-ratio:1;border-radius:10px;overflow:hidden;background:var(--p2);border:3px solid transparent;padding:0}.pics img{width:100%;height:100%;object-fit:cover;display:block}.pics span{position:absolute;inset:auto 0 0;background:#000a;font-size:12px;padding:2px 6px}.pics .on{border-color:var(--ok)}.bar{position:sticky;bottom:10px;display:flex;align-items:center;justify-content:space-between;background:var(--p2);border:1px solid var(--line);border-radius:14px;padding:8px 12px;margin-top:12px}.bar[hidden]{display:none}
[hidden]{display:none!important}.tabs{grid-auto-flow:column;grid-template-columns:none;grid-auto-columns:minmax(max-content,1fr);overflow-x:auto;font-size:14px;margin-bottom:12px}.tabs .on{background:var(--p3);color:var(--text);border-color:var(--text)}
.log{border-top:1px solid var(--line);margin-top:14px}.log div{display:flex;gap:10px;padding:8px 0;border-bottom:1px solid var(--line);font-size:14px}.log span:nth-child(2){flex:1}.code{font-size:38px;font-weight:700;letter-spacing:4px;text-align:center;padding:12px 0}
#toast{position:fixed;bottom:24px;left:50%;transform:translateX(-50%);background:#000e;padding:11px 18px;border-radius:10px;z-index:99;opacity:0;pointer-events:none;transition:opacity .2s;max-width:92vw}#toast.show{opacity:1}
.sw{touch-action:pan-y;position:relative;user-select:none;-webkit-user-select:none;-webkit-touch-callout:none}.swd{position:absolute;inset:0;display:flex;align-items:center;justify-content:space-between;padding:0 20px;background:#5a1f2a;color:#ffd5da;font-weight:700}.swb{position:relative;overflow:hidden}.swb>.row{background:var(--panel);transition:transform .18s}.swb.mv>.row{transition:none}.swb+.swb>.row{border-top:1px solid var(--line)}.swb>.row{border-bottom:0}.row.hold{background:var(--p2)}
.row small.w{white-space:normal}#undo{position:fixed;inset-inline:12px;bottom:calc(18px + env(safe-area-inset-bottom));z-index:30;background:var(--p3);border-radius:14px;padding:8px 8px 8px 8px;display:flex;align-items:center;gap:10px;max-width:520px;margin:auto}#undo span{flex:1;padding-inline-start:10px}.cmds{display:grid;grid-template-columns:1fr 1fr;gap:8px;margin:10px 0}.cmds .btn{padding:0 10px;text-align:center}
@media(prefers-reduced-motion:reduce){.swb>.row{transition:none}}
#login{max-width:360px;margin:12vh auto}
</style></head><body>
<header><h1>المكالمات</h1><button id="devs" hidden>التليفونات</button><a href="<?php echo esc_url(home_url('/wa-center/')); ?>">الواتساب</a></header>
<main id="main"></main><div id="toast" role="status"></div>
<script>window.MWC_API = <?php echo wp_json_encode(rtrim(rest_url(MWC_NS), '/')); ?>;</script><script src="<?php echo esc_url(plugins_url('cc.js', __FILE__) . '?v=' . MWCA_VER . '-' . (int) @filemtime(__DIR__ . '/cc.js')); ?>"></script><script src="<?php echo esc_url(plugins_url('hand.js', __FILE__) . '?v=' . MWCA_VER . '-' . (int) @filemtime(__DIR__ . '/hand.js')); ?>"></script><script src="<?php echo esc_url($js); ?>"></script><?php if (class_exists('MWC_Ring')) echo MWC_Ring::js(); ?>
</body></html><?php
    exit;
}
