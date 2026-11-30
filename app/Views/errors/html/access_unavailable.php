<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connection Lost</title>
    <link rel="stylesheet" href="<?= base_url('assets/routingsystem/css/style.bundle.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/plugins/bootstrap-icons/bootstrap-icons.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/root/theme-palette.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/root/button-theme.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/errors/access-unavailable.css') ?>">
</head>
<body class="connection-page" data-state="disconnected" data-retry-seconds="10">
<main class="connection-experience" aria-labelledby="connection-title">
    <div class="network-scene" aria-hidden="true">
        <svg viewBox="-35 0 835 380" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <pattern id="grid" width="38" height="38" patternUnits="userSpaceOnUse"><path d="M38 0H0V38" fill="none" stroke="#c9ddd9" stroke-opacity=".45"/></pattern>
                <linearGradient id="display" x2="1" y2="1"><stop stop-color="#eaf6f4"/><stop offset="1" stop-color="#c5e1da"/></linearGradient>
                <radialGradient id="signal-glow"><stop class="signal-glow-stop" stop-opacity=".7"/><stop offset="1" class="signal-glow-stop" stop-opacity="0"/></radialGradient>
            </defs>
            <rect x="22" y="25" width="756" height="330" rx="50" fill="url(#grid)"/>
            <ellipse cx="400" cy="342" rx="325" ry="32" fill="#dcebe7" opacity=".4"/>
            <circle cx="400" cy="190" r="155" fill="url(#signal-glow)"/>
            <circle cx="400" cy="190" r="166" fill="none" stroke="#bdd8d2" stroke-dasharray="4 12"/>
            <circle cx="400" cy="190" r="135" fill="none" stroke="#d2e3df"/>
            <path d="M216 190H584" fill="none" stroke="#d6e3df" stroke-width="12"/>
            <path d="M216 190H343M457 190H584" class="network-wire" fill="none" stroke-width="3"/>
            <path d="M343 190H457" class="network-bridge" fill="none" stroke-width="3"/>
            <circle r="5" class="data-packet" fill="#75bdb5"><animateMotion dur="3s" repeatCount="indefinite" path="M216 190H343"/></circle>
            <circle r="5" class="data-packet second" fill="#75bdb5"><animateMotion dur="3.7s" repeatCount="indefinite" path="M584 190H457"/></circle>
            <circle r="5" class="restored-packet" fill="#087e82"><animateMotion dur="3s" repeatCount="indefinite" path="M216 190H584"/></circle>
            <g transform="translate(-50 0)"><g class="workstation-entrance"><g class="workstation">
                <ellipse cx="150" cy="285" rx="130" ry="19" fill="#bfd7d0" opacity=".3"/>
                <path d="m44 91 17-13h190l15 13v145l-16 14H44Z" fill="#91b7ad"/>
                <rect x="34" y="91" width="216" height="150" rx="17" fill="#fff" stroke="#a9cbc3" stroke-width="2"/>
                <rect x="46" y="103" width="192" height="125" rx="10" fill="url(#display)"/>
                <rect x="57" y="115" width="169" height="16" rx="4" fill="#fff" opacity=".9"/>
                <circle cx="65" cy="123" r="2.5" fill="#75bdb5"/><circle cx="74" cy="123" r="2.5" fill="#75bdb5"/>
                <rect x="57" y="139" width="47" height="75" rx="5" fill="#f5f9f8"/>
                <path d="M66 153h28m-28 13h22m-22 13h28m-28 13h18" stroke="#a9cbc3" stroke-width="3" stroke-linecap="round"/>
                <rect x="113" y="139" width="113" height="75" rx="5" fill="#fff" opacity=".85"/>
                <path d="m124 191 17-15 14 8 20-25 17 14 23-23" fill="none" stroke="#75bdb5" stroke-width="3" class="screen-activity"/>
                <path d="M124 202h91" stroke="#d4e8e3" stroke-width="2"/>
                <circle cx="142" cy="233" r="2.5" fill="#75bdb5"/>
                <path d="M125 242h34l6 25h-46Z" fill="#a9cbc3"/>
                <rect x="97" y="267" width="91" height="11" rx="5" fill="#bdd8d2"/>
                <rect x="72" y="297" width="141" height="14" rx="5" fill="#d6e8e2" stroke="#a9cbc3"/>
            </g></g>
            </g>
            <g transform="translate(-1 0)"><g class="server-entrance"><g class="server">
                <ellipse cx="663" cy="315" rx="117" ry="18" fill="#bfd7d0" opacity=".3"/>
                <path d="m585 92 41-25h113l26 23-33 24Z" fill="#dfede8" stroke="#a9cbc3"/>
                <path d="m732 114 33-24v207l-33 22Z" fill="#a9cbc3"/>
                <rect x="585" y="92" width="147" height="219" rx="13" fill="#f8fbfa" stroke="#a9cbc3" stroke-width="2"/>
                <g fill="#d4e8e1"><rect x="597" y="106" width="123" height="43" rx="6"/><rect x="597" y="156" width="123" height="43" rx="6"/><rect x="597" y="206" width="123" height="43" rx="6"/><rect x="597" y="256" width="123" height="43" rx="6"/></g>
                <g stroke="#a1c5b9" stroke-width="3" stroke-linecap="round"><path d="M612 119h51m-51 12h37M612 169h51m-51 12h37M612 219h51m-51 12h37M612 269h51m-51 12h37"/></g>
                <g class="server-leds"><circle cx="702" cy="127" r="5"/><circle cx="702" cy="177" r="5"/><circle cx="702" cy="227" r="5"/><circle cx="702" cy="277" r="5"/></g>
                <g fill="#a9cbc3"><circle cx="686" cy="127" r="3.5"/><circle cx="686" cy="177" r="3.5"/><circle cx="686" cy="227" r="3.5"/><circle cx="686" cy="277" r="3.5"/></g>
            </g></g>
            </g>
            <g class="signal">
                <circle cx="400" cy="190" r="102" class="signal-ring"/>
                <circle cx="400" cy="190" r="86" class="signal-ring second"/>
                <circle cx="400" cy="190" r="59" class="signal-core" stroke-width="2"/>
                <g class="disconnected-symbol" fill="none" stroke="currentColor" stroke-width="5" stroke-linecap="round"><path class="signal-bar signal-bar-outer" d="M371 176q29-27 58 0"/>
                    <path class="signal-bar signal-bar-middle" d="M381 188q19-18 38 0"/>
                    <path class="signal-bar signal-bar-inner" d="M392 201q8-8 16 0"/>
                    <path d="M366 155l68 70"/><circle cx="400" cy="215" r="3" fill="currentColor" stroke="none"/></g>
                <path class="success-symbol" d="m378 191 16 16 30-35" fill="none" stroke="#087e82" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
            </g>
            <g class="ambient-particles" fill="#a9cbc3"><circle cx="71" cy="55" r="5"/><circle cx="273" cy="270" r="7"/><circle cx="738" cy="61" r="6"/><circle cx="100" cy="324" r="5"/></g>
            <g class="orbit"><circle cx="400" cy="24" r="5" fill="#75bdb5"/></g>
            <g class="orbit reverse"><circle cx="400" cy="325" r="4" fill="#a9cbc3"/></g>
        </svg>
    </div>
    <div class="connection-content">
        <div class="connection-status" role="status" aria-live="polite"><span class="status-dot"></span><span id="connection-status">Connection interrupted</span></div>
        <h1 id="connection-title">Connection Lost</h1>
        <p id="connection-description">We're unable to connect to the server. Please check your network connection and try again.</p>
        <button type="button" id="connection-retry" class="btn btn-primary"><i class="bi bi-arrow-clockwise me-2" aria-hidden="true"></i><span id="connection-button-label">Try Again</span></button>
        <div class="retry-information">
            <p id="connection-retry-status" aria-live="polite">Automatically checking connection…</p>
            <p id="connection-countdown">Next retry in 10 seconds</p>
            <div class="retry-track" role="progressbar" aria-label="Time until next connection check" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><span id="connection-progress"></span></div>
        </div>
        <noscript><p>Automatic checking requires JavaScript. Refresh this page to try again.</p></noscript>
    </div>
</main>
<script src="<?= base_url('assets/js/errors/access-unavailable.js') ?>"></script>
</body>
</html>
