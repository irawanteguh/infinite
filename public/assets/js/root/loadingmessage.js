(() => {
    'use strict';

    const overlay = document.getElementById('data-loading');
    const pending = new Map();

    // Existing callers also start the loader immediately before $.ajax().
    function onRequest(xhr, start) {
        if (xhr) {
            start(xhr);
            return;
        }
        const bind = (event, request) => start(request);
        $(document).one('ajaxSend.dataLoading', bind);
        // A cancelled beforeSend must not attach to an unrelated later request.
        queueMicrotask(() => $(document).off('ajaxSend.dataLoading', bind));
    }

    function renderLoading() {
        if (!pending.size) {
            if (overlay.open) overlay.close();
            return;
        }
        const current = Array.from(pending.values()).pop();
        overlay.querySelector('#data-loading-title').textContent = current.title;
        overlay.querySelector('#data-loading-description').textContent = current.description;
        if (!overlay.open) overlay.showModal();
        if (overlay.dataset.renderer) {
            const script = document.createElement('script');
            script.src = overlay.dataset.renderer;
            delete overlay.dataset.renderer;
            document.head.appendChild(script);
        }
    }

    overlay.addEventListener('cancel', event => event.preventDefault());
    overlay.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
        }
    });
    window.addEventListener('pagehide', () => {
        pending.clear();
        renderLoading();
    });

    window.showDataLoading = function (title = 'Menyiapkan data', description = 'Memuat data pada periode terpilih.', xhr) {
        onRequest(xhr, request => {
            pending.set(request, {title, description});
            renderLoading();
            request.always(() => {
                if (pending.delete(request)) renderLoading();
            });
        });
    };

    // Writes keep their existing feedback, independently of the search overlay.
    window.showActionLoading = function (title, description, xhr) {
        onRequest(xhr, request => {
            Swal.fire({
                titleText: title,
                html: '<div class="report-progress" role="status" aria-live="polite">' +
                    '<p class="app-loading-description"></p>' +
                    '<div class="progress report-progress-meter app-loading-meter" aria-label="Data sedang diproses"><div class="progress-bar"></div></div>' +
                    '<p class="app-loading-caption">Sedang memproses data…</p></div>',
                customClass: {popup: 'report-progress-popup app-loading-popup'},
                allowOutsideClick: false, allowEscapeKey: false, showConfirmButton: false,
                didOpen: popup => {
                    popup.querySelector('.app-loading-description').textContent = description;
                }
            });
            const popup = Swal.getPopup();
            request.always(() => {
                if (Swal.getPopup() === popup) Swal.close();
            });
        });
    };
})();
