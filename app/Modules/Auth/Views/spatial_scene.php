<div class="spatial-scene" data-scene="<?= esc($scene, 'attr') ?>">
    <svg class="scene-orbits" viewBox="0 0 640 460" fill="none" aria-hidden="true">
        <g stroke="currentColor">
            <ellipse cx="320" cy="230" rx="304" ry="149" transform="rotate(-22 320 230)"/>
            <ellipse cx="320" cy="230" rx="310" ry="152" transform="rotate(-22 320 230)" stroke-dasharray="1 7" stroke-width="2"/>
            <ellipse cx="320" cy="230" rx="280" ry="192" transform="rotate(28 320 230)" stroke-dasharray="6 6"/>
            <circle cx="320" cy="230" r="212" stroke-opacity=".55"/>
        </g>
        <g fill="currentColor">
            <circle cx="108" cy="230" r="4"/><circle cx="469" cy="79" r="4"/>
            <circle cx="303" cy="441" r="3"/><circle cx="532" cy="230" r="3"/>
        </g>
    </svg>
    <svg class="scene-fallback" aria-hidden="true" viewBox="0 0 640 460" fill="none">
        <defs>
            <linearGradient id="scene-glass" x1="0" x2=".9" y1=".8" y2=".1">
                <stop stop-color="var(--sp-night)"/><stop offset=".3" stop-color="var(--sp-teal)"/>
                <stop offset=".54" stop-color="var(--sp-mint)"/><stop offset=".77" stop-color="var(--sp-teal)"/>
                <stop offset="1" stop-color="var(--sp-ice)"/>
            </linearGradient>
            <path id="scene-loop" d="M320 230C430 54 570 96 570 230S430 406 320 230S70 54 70 230S210 406 320 230Z"/>
        </defs>
        <g transform="rotate(-12 320 230)">
            <use href="#scene-loop" stroke="url(#scene-glass)" stroke-width="76"/>
            <use href="#scene-loop" stroke="var(--sp-mint)" stroke-opacity=".5" stroke-width="32"/>
            <use href="#scene-loop" stroke="var(--sp-gold)" stroke-width="4"/>
            <use href="#scene-loop" stroke="white" stroke-opacity=".8" stroke-width="3" transform="translate(0 -18)"/>
        </g>
    </svg>
    <canvas class="scene-canvas" aria-hidden="true"></canvas>
    <?php if ($scene === 'ecosystem'): ?>
        <a class="scene-node node-quality" href="#modul-qi"><i class="bi bi-clipboard2-pulse" aria-hidden="true"></i>Mutu layanan</a>
        <a class="scene-node node-service" href="#modul-pe"><i class="bi bi-chat-heart" aria-hidden="true"></i>Pengalaman pasien</a>
        <a class="scene-node node-bridge" href="#modul-satusehat"><i class="bi bi-intersect" aria-hidden="true"></i>SATUSEHAT</a>
    <?php endif; ?>
    <?php if ($scene !== 'loading'): ?>
        <button type="button" class="scene-motion" aria-label="Jeda animasi 3D" hidden>
            <i class="bi bi-pause-fill" aria-hidden="true"></i>
        </button>
    <?php endif; ?>
</div>
