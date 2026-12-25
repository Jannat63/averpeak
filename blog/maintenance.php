<?php
/**
 * Site-wide Maintenance Mode handler and renderer.
 * When `maintenance_mode` === '1', every public page, post, case study, feed,
 * sitemap, llms.txt, and chat endpoint returns HTTP 503 with only the scheduled
 * maintenance screen. Only /admin (login + backend panel) remains accessible.
 */

function is_maintenance_mode(bool $refresh = false): bool {
    static $cached = null;
    if ($cached !== null && !$refresh) return $cached;
    try {
        $cached = cfg('maintenance_mode') === '1';
    } catch (Throwable $e) {
        $cached = false;
    }
    return $cached;
}

function maintenance_is_admin_request(): bool {
    if (defined('ALLOW_DURING_MAINTENANCE') && ALLOW_DURING_MAINTENANCE) return true;
    $script = basename((string)($_SERVER['SCRIPT_FILENAME'] ?? $_SERVER['PHP_SELF'] ?? ''));
    if ($script === 'admin.php') return true;
    $uriPath = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?? '/');
    return (bool)preg_match('~^/(admin|blog/admin\.php)(/|$)~i', $uriPath);
}

function maintenance_enforce(): void {
    if (PHP_SAPI === 'cli') return;
    if (maintenance_is_admin_request()) return;
    if (!is_maintenance_mode()) return;

    if (defined('MAINTENANCE_JSON_RESPONSE') && MAINTENANCE_JSON_RESPONSE) {
        http_response_code(503);
        header('Retry-After: 3600');
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => false,
            'maintenance' => true,
            'error' => 'Averpeak is currently under scheduled maintenance. Please check back shortly.',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    render_maintenance_page(true);
    exit;
}

function render_maintenance_page(bool $sendStatus = true): void {
    if ($sendStatus) {
        http_response_code(503);
        header('Retry-After: 3600');
    }
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
    header('Expires: 0');
    header('Content-Type: text/html; charset=utf-8');

    $fav = function_exists('favicon_links') ? favicon_links() : '';
    $email = function_exists('public_email') ? public_email() : 'hello@averpeak.com';
    $customNote = '';
    try {
        $customNote = trim((string)cfg('maintenance_message'));
    } catch (Throwable $e) {
        $customNote = '';
    }
    $bodyCopy = $customNote !== ''
        ? '<span>' . nl2br(h($customNote)) . '</span>'
        : '<span>Averpeak is temporarily offline while we improve the experience.</span><span>We’ll be back shortly.</span>';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Averpeak | Scheduled maintenance</title>
<?= $fav ?>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{min-height:100vh;min-height:100svh;display:flex;flex-direction:column;align-items:center;overflow-x:hidden;background:#f8f9fe;color:#03114a;font-family:Outfit,system-ui,sans-serif;text-align:center}
.wave{position:fixed;z-index:-1;width:max(34vw,280px);pointer-events:none;animation:drift 11s ease-in-out infinite alternate}
.tr{top:0;right:0;transform-origin:100% 0}
.bl{bottom:0;left:0;transform-origin:0 100%;rotate:180deg;animation-delay:-5s}
@keyframes drift{to{scale:1.14 1.07}}
main{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:8px 20px}
.scene{width:min(660px,100%,62vh);overflow:visible;translate:var(--x,0) var(--y,0);transition:translate .4s ease-out}
.float{animation:float 6s ease-in-out infinite alternate}
.shadow{animation:shade 6s ease-in-out infinite alternate;transform-origin:330px 318px}
@keyframes float{from{transform:translateY(-7px)}to{transform:translateY(9px)}}
@keyframes shade{from{transform:scaleX(.82);opacity:.5}}
.swirl{animation:spin 14s linear infinite;transform-origin:330px 155px}
@keyframes spin{to{rotate:360deg}}
.plus{stroke:#9db9f5;stroke-width:2;animation:twinkle 3.2s ease-in-out infinite;transform-box:fill-box;transform-origin:center}
@keyframes twinkle{50%{scale:.5;rotate:90deg;opacity:.4}}
.badge{display:inline-flex;align-items:center;gap:12px;padding:9px 22px;border-radius:40px;background:#dce8fd;color:#0a4fd6;font-weight:500}
.badge i{width:13px;height:13px;border-radius:50%;background:#1673f5;animation:pulse 1.8s infinite}
@keyframes pulse{from{box-shadow:0 0 0 0 #1673f599}to{box-shadow:0 0 0 12px #1673f500}}
h1{font-size:clamp(2.6rem,min(6.2vw,10vh),6rem);line-height:.98;letter-spacing:-.025em;margin:2vh 0}
h1 span{display:block}
h1 b{background:linear-gradient(100deg,#0756e8 35%,#4fb0ff 50%,#0756e8 65%) 0 0/250% 100%;-webkit-background-clip:text;background-clip:text;color:transparent;animation:shine 5s linear infinite}
@keyframes shine{from{background-position:100% 0}to{background-position:-66% 0}}
p{color:#4d5a85;font-size:clamp(1rem,1.7vw,1.4rem);line-height:1.45;max-width:44em}
p span{display:block}
.btn{display:inline-flex;align-items:center;gap:13px;margin-top:2.6vh;padding:15px 40px;border-radius:40px;background:#0b57e6;color:#fff;text-decoration:none;font-weight:500;font-size:1.15rem;box-shadow:0 10px 24px #0b57e650;transition:transform .2s,box-shadow .2s}
.btn:hover{transform:translateY(-3px);box-shadow:0 16px 30px #0b57e670}
.btn:focus-visible{outline:3px solid #03114a;outline-offset:3px}
.btn svg{transition:rotate .2s}.btn:hover svg{rotate:-10deg}
footer{display:flex;align-items:center;gap:28px;width:min(960px,90%);padding:12px 0 3vh;color:#4d5a85}
footer::before,footer::after{content:"";flex:1;height:1px;background:#c3cdea}
.in{animation:in .8s cubic-bezier(.2,.8,.2,1) backwards;animation-delay:var(--d)}
@keyframes in{from{opacity:0;translate:0 18px}}
@media (prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}
</style>
</head>
<body>
<svg class="wave tr" viewBox="0 0 500 270" aria-hidden="true"><g fill="#3b82f6"><path opacity=".22" d="M0 0C120 90 200 230 500 270V0Z"/><path opacity=".3" d="M160 0C230 120 330 200 500 212V0Z"/></g></svg>
<svg class="wave bl" viewBox="0 0 500 270" aria-hidden="true"><g fill="#3b82f6"><path opacity=".22" d="M0 0C120 90 200 230 500 270V0Z"/><path opacity=".3" d="M160 0C230 120 330 200 500 212V0Z"/></g></svg>
<main>
<svg class="scene" viewBox="0 0 660 330" aria-hidden="true">
<defs>
<radialGradient id="o" cx=".38" cy=".55" r=".65"><stop stop-color="#0a3db5"/><stop offset=".5" stop-color="#1769ee"/><stop offset=".85" stop-color="#4aa8ff"/><stop offset="1" stop-color="#bfe6ff"/></radialGradient>
<linearGradient id="r"><stop stop-color="#3b82f6"/><stop offset=".5" stop-color="#d6ebff"/><stop offset="1" stop-color="#6ba6fa"/></linearGradient>
<clipPath id="c"><circle cx="330" cy="155" r="130"/></clipPath>
<filter id="b" x="-50%" y="-200%" width="200%" height="500%"><feGaussianBlur stdDeviation="10"/></filter>
</defs>
<ellipse class="shadow" cx="330" cy="318" rx="100" ry="10" fill="#4a90f5" opacity=".55" filter="url(#b)"/>
<path class="plus" d="M96 90h36m-18-18v36"/><path class="plus" style="animation-delay:-1.6s" d="M522 236h32m-16-16v32"/>
<g class="float">
<g transform="rotate(-18 330 165)" fill="none">
<path d="M10 165A320 90 0 0 1 650 165" stroke="#dbe5fb" stroke-width="2"/>
<path d="M45 165A285 55 0 0 1 615 165" stroke="url(#r)" stroke-width="4" opacity=".6"/>
</g>
<g id="back"></g>
<circle cx="330" cy="155" r="130" fill="url(#o)"/>
<g clip-path="url(#c)"><g class="swirl"><ellipse cx="270" cy="90" rx="110" ry="45" fill="#6cc4ff" opacity=".45" filter="url(#b)"/><ellipse cx="390" cy="225" rx="100" ry="38" fill="#072a8c" opacity=".4" filter="url(#b)"/></g></g>
<ellipse cx="375" cy="68" rx="48" ry="24" transform="rotate(32 375 68)" fill="#fff" opacity=".65" filter="url(#b)"/>
<g transform="rotate(-18 330 165)" fill="none">
<path d="M650 165A320 90 0 0 1 10 165" stroke="#dbe5fb" stroke-width="2"/>
<path d="M615 165A285 55 0 0 1 45 165" stroke="url(#r)" stroke-width="7"/>
</g>
<g id="front">
<circle id="s1" r="23" fill="url(#o)"/><circle id="s2" r="14" fill="url(#o)" opacity=".6"/>
</g>
</g>
</svg>
<div class="badge in" style="--d:.15s"><i></i>Scheduled Maintenance</div>
<h1 class="in" style="--d:.3s"><span>We’re making</span><span>things <b>better.</b></span></h1>
<p class="in" style="--d:.45s"><?= $bodyCopy ?></p>
<a class="btn in" style="--d:.6s" href="mailto:<?= h($email) ?>"><svg width="24" height="18" viewBox="0 0 24 18" aria-hidden="true"><rect width="24" height="18" rx="3" fill="#fff"/><path d="M2 3l10 8 10-8" fill="none" stroke="#0b57e6" stroke-width="2"/></svg>Contact us</a>
</main>
<footer>© Averpeak · Digital Growth Consultancy</footer>
<script>
const still=matchMedia('(prefers-reduced-motion: reduce)').matches,a=-18*Math.PI/180;
const sats=[[document.getElementById('s1'),285,55,-.62,.55],[document.getElementById('s2'),320,90,2.35,.34]];
const back=document.getElementById('back'),front=document.getElementById('front');
function draw(t){
  for(const [el,rx,ry,start,speed] of sats){
    const q=start+(still?0:t/1000*speed),x=rx*Math.cos(q),y=ry*Math.sin(q);
    el.setAttribute('cx',330+x*Math.cos(a)-y*Math.sin(a));
    el.setAttribute('cy',165+x*Math.sin(a)+y*Math.cos(a));
    const layer=Math.sin(q)<-.05?back:front;
    if(el.parentNode!==layer)layer.appendChild(el);
  }
  if(!still)requestAnimationFrame(draw);
}
draw(0);
if(!still)addEventListener('pointermove',e=>{
  const s=document.querySelector('.scene').style;
  s.setProperty('--x',(e.clientX/innerWidth-.5)*24+'px');
  s.setProperty('--y',(e.clientY/innerHeight-.5)*14+'px');
});
</script>
</body>
</html>
<?php
}
