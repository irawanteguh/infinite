<?php
// The root route already directs signed-in users to Welcome.
$homeUrl = '/';
$loginUrl = null;
try {
    $homeUrl = site_url('/');
    $loginUrl = site_url('auth/login');
    $signInPath = parse_url(site_url('auth/signin'), PHP_URL_PATH);
} catch (Throwable $failure) {
    // Keep rendering if application URL configuration is unavailable.
}
$isGet = ($_SERVER['REQUEST_METHOD'] ?? '') === 'GET';
$requestPath = explode('?', $_SERVER['REQUEST_URI'] ?? '', 2)[0];
$isSignIn = isset($signInPath) && $requestPath === $signInPath;
$retryUrl = $isGet ? '' : ($isSignIn ? $loginUrl : $homeUrl);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>500 — Internal Server Error</title>
    <style><?php require __DIR__ . '/server-error.css'; ?></style>
</head>
<body>
<main aria-labelledby="error-title">
    <div class="server-scene" aria-hidden="true">
        <svg viewBox="0 0 760 390" xmlns="http://www.w3.org/2000/svg" focusable="false">
            <defs>
                <pattern id="grid" width="28" height="28" patternUnits="userSpaceOnUse">
                    <path d="M28 0H0V28" fill="none" stroke="#a9cbc3" stroke-opacity=".42"/>
                </pattern>
                <radialGradient id="glow">
                    <stop stop-color="#cce9e4"/><stop offset="1" stop-color="#eaf6f4" stop-opacity="0"/>
                </radialGradient>
                <radialGradient id="grid-fade">
                    <stop offset=".36" stop-color="white"/><stop offset="1" stop-color="black"/>
                </radialGradient>
                <mask id="grid-mask"><ellipse cx="380" cy="181" rx="373" ry="192" fill="url(#grid-fade)"/></mask>
                <linearGradient id="rack-front" x2="0" y2="1">
                    <stop stop-color="#fcfefe"/><stop offset="1" stop-color="#d5e8e9"/>
                </linearGradient>
                <linearGradient id="rack-side" x2="1" y2="1">
                    <stop stop-color="#accbd4"/><stop offset="1" stop-color="#6996a7"/>
                </linearGradient>
                <linearGradient id="digits" x2="0" y2="1">
                    <stop stop-color="#457c88"/><stop offset="1" stop-color="#234a54"/>
                </linearGradient>
                <linearGradient id="scan" x2="0" y2="1">
                    <stop stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-color="#80e0d8" stop-opacity=".6"/>
                </linearGradient>
                <clipPath id="rack-clip"><rect x="273" y="80" width="186" height="223" rx="13"/></clipPath>
                <g id="module">
                    <rect width="162" height="33" rx="6" fill="#e0eef2" stroke="#b8d1d9"/>
                    <path d="M15 12h45m-45 9h28" stroke="#91b0be" stroke-width="2.5" stroke-linecap="round"/>
                    <path d="M111 11v11m5-11v11m5-11v11" stroke="#a9c4cd" stroke-width="2" stroke-linecap="round"/>
                    <circle cx="145" cy="16.5" r="3.5" fill="#187f82" class="led"/>
                </g>
            </defs>
            <ellipse cx="380" cy="192" rx="345" ry="188" fill="url(#glow)"/>
            <rect width="760" height="375" fill="url(#grid)" mask="url(#grid-mask)"/>
            <g class="rings" fill="none" stroke="#aacdc7">
                <ellipse cx="380" cy="191" rx="316" ry="148" stroke-dasharray="3 10"/>
                <ellipse cx="380" cy="191" rx="286" ry="124" opacity=".62"/>
            </g>
            <g class="orbit" fill="#75bdb5"><circle cx="380" cy="44" r="4"/></g>
            <g class="particles" fill="#8abbb2">
                <circle cx="134" cy="73" r="4"/><circle cx="677" cy="102" r="3"/>
                <circle cx="175" cy="317" r="4"/><circle cx="616" cy="315" r="5"/>
            </g>
            <ellipse class="shadow" cx="385" cy="324" rx="134" ry="21" fill="#89b5b1" opacity=".32"/>
            <ellipse cx="385" cy="329" rx="97" ry="12" fill="#99beba" opacity=".25"/>
            <g fill="none" stroke="#9ec6c3" stroke-width="2" stroke-linejoin="round">
                <path d="M97 257h110l20-22h50m211-51h32l25 25h17m21 0h59m-154 49h54l24-20h41"/>
                <path d="M97 257h110l20-22h30m231-51h32l25 25h17m21 0h59" class="processing"/>
            </g>
            <path d="m567 205 8 8m0-8-8 8" stroke="#b47927" stroke-width="2" stroke-linecap="round"/>
            <circle class="packet" cx="0" cy="0" r="4" fill="#087e82"/>
            <circle class="packet inbound" cx="0" cy="0" r="4" fill="#087e82"/>
            <g class="arrive">
                <g class="rack">
                    <path d="m273 84 42-31h170l15 10-41 32z" fill="#ecf6f7" stroke="#a8c6cf"/>
                    <path d="m459 94 41-31v216l-41 31z" fill="url(#rack-side)" stroke="#8db1bd"/>
                    <path d="m470 104 19-14m-19 22 19-14m-19 22 19-14m-19 169 19-14m-19 22 19-14" fill="none" stroke="#4f7e8e" stroke-width="2" stroke-linecap="round"/>
                    <rect x="273" y="80" width="186" height="230" rx="13" fill="url(#rack-front)" stroke="#98bcc7" stroke-width="2"/>
                    <path d="M291 94h28m7 0h7" stroke="#94b6c2" stroke-width="2" stroke-linecap="round"/>
                    <use href="#module" x="285" y="105" class="module"/>
                    <use href="#module" x="285" y="148" class="module"/>
                    <g class="module">
                        <rect x="285" y="191" width="162" height="33" rx="6" fill="#fff4d6" stroke="#d3ad66"/>
                        <path d="M300 203h45m-45 9h28m56-9h17" stroke="#bf9856" stroke-width="2.5" stroke-linecap="round"/>
                        <circle cx="430" cy="207.5" r="12" fill="none" stroke="#b97920" class="warning-ring"/>
                        <circle cx="430" cy="207.5" r="4" fill="#a86c1c" class="led"/>
                    </g>
                    <use href="#module" x="285" y="234" class="module"/>
                    <path d="M319 284h94m-87 7h80" stroke="#9abcc6" stroke-width="2" stroke-linecap="round"/>
                    <g clip-path="url(#rack-clip)"><rect class="scanner" x="274" y="90" width="184" height="20" fill="url(#scan)"/></g>
                </g>
            </g>
            <g class="arrive panel-left">
                <g class="panel">
                    <rect x="89" y="117" width="152" height="94" rx="12" fill="#cfe5e1"/>
                    <rect x="83" y="111" width="152" height="94" rx="12" fill="#f8fcfb" stroke="#a9cbc3"/>
                    <path d="M97 127h38m-38 63h120" fill="none" stroke="#c8dedb" stroke-width="3" stroke-linecap="round"/>
                    <path d="M98 169h21l8-10 13 20 16-31 13 18h12l9-9 8 12h17" fill="none" stroke="#268889" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="waveform"/>
                    <circle cx="213" cy="127" r="3.5" fill="#258889" class="led"/>
                </g>
            </g>
            <g class="arrive panel-right">
                <g class="panel">
                    <rect x="547" y="110" width="124" height="77" rx="12" fill="#cfe5e1"/>
                    <rect x="541" y="104" width="124" height="77" rx="12" fill="#f8fcfb" stroke="#a9cbc3"/>
                    <circle cx="565" cy="130" r="13" fill="#fff4d6"/>
                    <path d="m565 122-8 14h16zM565 127v4m0 2v.5" fill="none" stroke="#805800" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/>
                    <path d="M589 126h55m-55 9h36m-71 26h92" stroke="#d0e3df" stroke-width="3" stroke-linecap="round"/>
                    <path d="M554 161h57" class="progress" stroke="#79b6af" stroke-width="3" stroke-linecap="round"/>
                </g>
            </g>
            <g class="arrive code">
                <g class="digits" text-anchor="middle">
                    <text x="384" y="371" fill="#d0e4e1">500</text>
                    <text x="380" y="365" fill="url(#digits)">500</text>
                </g>
            </g>
            <path d="M219 349h41m240 0h41" stroke="#b0ceca" stroke-width="1.5" stroke-dasharray="3 5"/>
        </svg>
    </div>
    <div class="content">
        <p class="status" role="status"><span></span><span class="visually-hidden">500. </span><span id="error-status">Internal Server Error</span></p>
        <h1 id="error-title">Something Went Wrong</h1>
        <p class="description">We encountered an unexpected error while processing your request. Please try again in a moment.</p>
        <?php if (! $isGet && ! $isSignIn): ?>
            <p class="guidance">If you submitted changes, check whether they were saved before submitting again.</p>
        <?php endif ?>
        <div class="actions">
            <a class="action primary" id="error-retry" href="<?= htmlspecialchars($retryUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <svg class="bi bi-arrow-clockwise" viewBox="0 0 16 16" aria-hidden="true">
                    <path fill-rule="evenodd" d="M8 3a5 5 0 1 0 4.546 2.914.5.5 0 0 1 .908-.417A6 6 0 1 1 8 2z"/>
                    <path d="M8 4.466V.534a.25.25 0 0 1 .41-.192l2.36 1.966c.12.1.12.284 0 .384L8.41 4.658A.25.25 0 0 1 8 4.466"/>
                </svg>
                <span id="retry-label">Try Again</span>
            </a>
            <a class="action secondary" href="<?= htmlspecialchars($homeUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <svg class="bi bi-house-door" viewBox="0 0 16 16" aria-hidden="true">
                    <path d="M8.354 1.146a.5.5 0 0 0-.708 0l-6 6A.5.5 0 0 0 1.5 7.5v7a.5.5 0 0 0 .5.5h4.5a.5.5 0 0 0 .5-.5v-4h2v4a.5.5 0 0 0 .5.5H14a.5.5 0 0 0 .5-.5v-7a.5.5 0 0 0-.146-.354L13 5.793V2.5a.5.5 0 0 0-.5-.5h-1a.5.5 0 0 0-.5.5v1.293zM2.5 14V7.707l5.5-5.5 5.5 5.5V14H10v-4a.5.5 0 0 0-.5-.5h-3a.5.5 0 0 0-.5.5v4z"/>
                </svg>
                Back to Home
            </a>
        </div>
        <p id="error-countdown" class="guidance">Next retry in 10 seconds</p>
        <p class="support">If the problem persists, please contact your system administrator.</p>
    </div>
</main>
<script>
    (() => {
        const retry = document.getElementById('error-retry');
        const status = document.getElementById('error-status');
        const label = document.getElementById('retry-label');

        const countdown = document.getElementById('error-countdown');
        let timer;
        let deadline;
        const startCountdown = () => {
            window.clearTimeout(timer);
            deadline = Date.now() + 10000;
            tick();
        };
        const tick = () => {
            if (document.hidden) return;
            const remaining = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
            countdown.textContent = 'Next retry in ' + remaining + ' seconds';
            if (!remaining) {
                retry.click();
                return;
            }
            timer = window.setTimeout(tick, 250);
        };

        retry.addEventListener('click', (event) => {
            if (retry.hasAttribute('aria-disabled')) {
                event.preventDefault();
                return;
            }
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;

            window.clearTimeout(timer);
            countdown.textContent = '';
            retry.setAttribute('aria-disabled', 'true');
            document.body.dataset.retrying = 'true';
            status.textContent = label.textContent = 'Trying Again…';
        });

        window.addEventListener('pageshow', () => {
            retry.removeAttribute('aria-disabled');
            delete document.body.dataset.retrying;
            status.textContent = 'Internal Server Error';
            label.textContent = 'Try Again';
            startCountdown();
        });

        const updateMotion = () => { document.body.dataset.paused = String(document.hidden); };
        document.addEventListener('visibilitychange', () => {
            updateMotion();
            window.clearTimeout(timer);
            if (!document.hidden && !retry.hasAttribute('aria-disabled')) startCountdown();
        });
        window.addEventListener('pagehide', () => window.clearTimeout(timer));
        updateMotion();
    })();
</script>
</body>
</html>
