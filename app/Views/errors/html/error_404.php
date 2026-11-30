<?php
$homeUrl = '/';
try { $homeUrl = site_url('/'); } catch (Throwable $failure) {}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>404 — Page Not Found</title>
<style>
<?php require __DIR__ . '/server-error.css'; ?>
.lens { animation: search 10s ease-in-out infinite; }
.document { animation: float 6s ease-in-out infinite; }
.document.second { animation-delay:-3s; }
.route { stroke-dasharray:5 8; animation:flow 5s linear infinite; }
.missing { animation:dim 5s ease-in-out infinite; }
@keyframes search { 0%,100% {transform:translate(-55px,-8px)} 35% {transform:translate(-15px,8px)} 65%,80% {transform:translate(55px,-2px)} }
button.action { font-family:inherit; cursor:pointer; }
</style>
</head>
<body>
<main aria-labelledby="error-title">
<div class="server-scene" aria-hidden="true">
<svg viewBox="0 0 760 390" xmlns="http://www.w3.org/2000/svg" focusable="false">
<defs>
<pattern id="grid" width="30" height="30" patternUnits="userSpaceOnUse"><path d="M30 0H0V30" fill="none" stroke="#c9ddd9" stroke-opacity=".4"/></pattern>
<radialGradient id="glow"><stop stop-color="#cce9e4"/><stop offset="1" stop-color="#f5f9f8" stop-opacity="0"/></radialGradient>
<linearGradient id="screen" x2="0" y2="1"><stop stop-color="#fff"/><stop offset="1" stop-color="#e0eef2"/></linearGradient>
<linearGradient id="digits" x2="0" y2="1"><stop stop-color="#457c88"/><stop offset="1" stop-color="#234a54"/></linearGradient>
</defs>
<ellipse cx="380" cy="190" rx="350" ry="185" fill="url(#glow)"/>
<rect x="40" y="30" width="680" height="310" rx="50" fill="url(#grid)"/>
<ellipse cx="380" cy="328" rx="240" ry="22" fill="#bfd7d0" opacity=".3"/>
<ellipse cx="380" cy="190" rx="316" ry="148" fill="none" stroke="#aacdc7" stroke-dasharray="3 10"/>
<g class="orbit"><circle cx="380" cy="42" r="4" fill="#75bdb5"/></g>
<g class="arrive"><g class="rack">
<path d="m220 88 28-24h303v208l-28 25z" fill="#b8d3da" stroke="#94b7c3"/>
<rect x="214" y="84" width="310" height="216" rx="14" fill="url(#screen)" stroke="#98bcc7" stroke-width="2"/>
<path d="M214 120h310" stroke="#bdd6dd"/>
<g fill="#8ab3bd"><circle cx="230" cy="102" r="3"/><circle cx="242" cy="102" r="3"/><circle cx="254" cy="102" r="3"/></g>
<rect x="276" y="94" width="169" height="14" rx="7" fill="#dfedee"/>
<path d="M235 140h65m-65 12h45" stroke="#bcd4dc" stroke-width="4" stroke-linecap="round"/>
<rect x="235" y="174" width="74" height="89" rx="6" fill="#f5faf9" stroke="#c6ddda"/>
<path d="M249 191h45m-45 12h32m-32 12h41" stroke="#bdd8d2" stroke-width="3" stroke-linecap="round"/>
<rect x="330" y="146" width="171" height="117" rx="8" fill="none" stroke="#bad6d2" stroke-dasharray="5 7"/>
</g></g>
<path class="route" d="M134 229h45l24 31h111l27-47h90l29-27h134" fill="none" stroke="#478f8b" stroke-width="2"/>
<g class="document">
<path d="m92 169 17-14h57v79l-17 13z" fill="#c7dfdf"/>
<rect x="87" y="167" width="64" height="80" rx="8" fill="#f8fcfb" stroke="#a9cbc3"/>
<path d="M100 184h35m-35 12h27m-27 12h32m-32 12h20" stroke="#9fc5bf" stroke-width="3" stroke-linecap="round"/>
</g>
<g class="document second">
<rect x="579" y="125" width="73" height="94" rx="9" fill="#d6e7e3"/>
<rect x="573" y="119" width="73" height="94" rx="9" fill="#fffaf0" stroke="#c9ab70" stroke-dasharray="5 5"/>
<path d="M592 135h22l12 12v45h-34z" fill="#fff4d6" stroke="#b7975c"/>
<path d="M614 135v13h12" fill="none" stroke="#b7975c"/>
<circle class="missing" cx="609" cy="174" r="10" fill="none" stroke="#805800"/>
<path d="M609 168v7m0 3v1" stroke="#805800" stroke-width="2"/>
</g>
<g class="arrive code"><g class="digits" text-anchor="middle">
<text x="384" y="371" fill="#d0e4e1">404</text>
<text x="380" y="365" fill="url(#digits)">404</text>
</g></g>
<g class="lens">
<path d="m417 228 31 30" stroke="#6996a7" stroke-width="16" stroke-linecap="round"/>
<path d="m418 226 30 30" stroke="#98bcc7" stroke-width="8" stroke-linecap="round"/>
<circle cx="383" cy="192" r="51" fill="#eaf6f4" fill-opacity=".7" stroke="#6996a7" stroke-width="7"/>
<circle cx="383" cy="192" r="41" fill="none" stroke="#87b7b3" stroke-dasharray="4 8" class="missing"/>
<path d="M359 171q10-14 27-11" fill="none" stroke="#fff" stroke-width="6" stroke-linecap="round"/>
<path d="M374 190h18m-9-9v18" stroke="#408a89" stroke-width="2" opacity=".65"/>
</g>
<g class="particles" fill="#8abbb2"><circle cx="142" cy="83" r="4"/><circle cx="674" cy="277" r="4"/><circle cx="197" cy="326" r="3"/></g>
</svg>
</div>
<div class="content">
<p class="status"><span></span><span class="visually-hidden">404. </span>Page Not Found</p>
<h1 id="error-title">Oops! Page Not Found</h1>
<p class="description">The page you're looking for may have been moved, removed, or is temporarily unavailable.</p>
<div class="actions">
<a class="action primary" href="<?= htmlspecialchars($homeUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
<svg class="bi bi-house-door" viewBox="0 0 16 16" aria-hidden="true"><path d="M8 1 1 7v8h5v-5h4v5h5V7zm6 13h-3V9H5v5H2V7.5l6-5.2 6 5.2z"/></svg>Back to Home</a>
<a class="action secondary" id="go-back" href="<?= htmlspecialchars($homeUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
<svg class="bi bi-arrow-left" viewBox="0 0 16 16" aria-hidden="true"><path d="m7 2 .7.7L3.4 7H15v1H3.4l4.3 4.3-.7.7-5.5-5.5z"/></svg>Go Back</a>
</div>
<p class="support">Please check the URL or return to the home page.</p>
</div>
</main>
<script>
(() => {
    // A new GET to a validated referrer avoids history-based form resubmission.
    try {
        const previous = new URL(document.referrer);
        const current = new URL(window.location.href);
        if (previous.origin === current.origin && previous.pathname !== current.pathname
            && !previous.username && !previous.password) {
            document.getElementById('go-back').href = previous.href;
        }
    } catch (error) {}
    const updateMotion = () => { document.body.dataset.paused = String(document.hidden); };
    document.addEventListener('visibilitychange', updateMotion);
    updateMotion();
})();
</script>
</body>
</html>
