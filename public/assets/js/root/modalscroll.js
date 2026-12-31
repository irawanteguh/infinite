/**
 * Select2 & native <select> inside Bootstrap scrollable modals:
 * - dropdownParent from data-dropdown-parent (KTApp.initSelect2 ignores this)
 * - focus trap no longer steals focus from Select2
 * - mousedown on Select2 does not bubble to the modal backdrop
 */
(function () {
    if (typeof jQuery === "undefined" || !jQuery.fn.select2) {
        return;
    }

    const $ = jQuery;

    function select2Options($el) {
        const options = {
            dir: document.body.getAttribute("direction") || "ltr"
        };
        const parentSelector = $el.attr("data-dropdown-parent");
        if (parentSelector) {
            const $parent = $(parentSelector);
            if ($parent.length) {
                options.dropdownParent = $parent;
            }
        }
        if ($el.attr("data-hide-search") === "true") {
            options.minimumResultsForSearch = Infinity;
        }
        const placeholder = $el.attr("data-placeholder");
        if (placeholder) {
            options.placeholder = placeholder;
            const allowClear = $el.attr("data-allow-clear");
            options.allowClear = allowClear !== undefined
                ? allowClear === "true"
                : ($el.prop("multiple") || $el.find("option[value='']").length > 0);
        }
        return options;
    }

    function initSelect2InModal($modal) {
        $modal.find('[data-control="select2"], [data-kt-select2="true"]').each(function () {
            const $el = $(this);
            if ($el.hasClass("select2-hidden-accessible")) {
                $el.select2("destroy");
            }
            $el.select2(select2Options($el));
        });
    }

    document.addEventListener(
        "focusin",
        function (e) {
            if (e.target.closest(".select2-container") || e.target.closest(".select2-dropdown")) {
                e.stopImmediatePropagation();
            }
        },
        true
    );

    $(document).on("mousedown", ".select2-container, .select2-dropdown", function (e) {
        e.stopPropagation();
    });

    function patchSelect2AfterKtApp() {
        $(document)
            .find('[data-control="select2"][data-dropdown-parent], [data-kt-select2="true"][data-dropdown-parent]')
            .each(function () {
                const $el = $(this);
                if (!$el.hasClass("select2-hidden-accessible")) {
                    return;
                }
                $el.select2("destroy");
                $el.select2(select2Options($el));
            });
    }

    $(document).on("shown.bs.modal", ".modal", function () {
        initSelect2InModal($(this));
    });

    $(function () {
        patchSelect2AfterKtApp();
    });
})();

// Shared Bootstrap modal lifecycle, independent of Select2 availability.
(function () {
    'use strict';
    const root = document.documentElement;
    if (root.dataset.appModalScrollReady) return;
    root.dataset.appModalScrollReady = 'true';
    const active = new Map();
    let page = null;
    const property = (element, name) => ({element, name, value:element.style.getPropertyValue(name), priority:element.style.getPropertyPriority(name)});
    const restore = item => {
        if (item.value) item.element.style.setProperty(item.name, item.value, item.priority);
        else item.element.style.removeProperty(item.name);
    };
    const preparePage = () => {
        if (page) return;
        const body = document.body;
        const bodyStyle = getComputedStyle(body);
        const bodyScrolls = /^(auto|scroll)$/.test(bodyStyle.overflowY) && body.scrollHeight > body.clientHeight;
        const fixed = Array.from(document.querySelectorAll('.fixed-top,.fixed-bottom,.is-fixed,.sticky-top')).map(element => ({
            element, marked:element.classList.contains('app-modal-fixed-scrollbar'),
            padding:getComputedStyle(element).paddingRight, margin:getComputedStyle(element).marginRight,
            properties:['padding-right','margin-right','--app-modal-fixed-padding-right','--app-modal-fixed-margin-right'].map(name => property(element,name)),
        }));
        page = {
            x:window.scrollX, y:window.scrollY, bodyX:body.scrollLeft, bodyY:body.scrollTop,
            marked:root.classList.contains('app-modal-scroll-active'), fixed,
            properties:[property(root,'--app-modal-page-overflow'),property(root,'--app-modal-page-padding-right'),property(root,'--app-modal-body-overflow-y'),property(body,'overflow'),property(body,'padding-right')],
        };
        root.style.setProperty('--app-modal-page-overflow', root.scrollHeight > root.clientHeight || window.innerWidth > root.clientWidth ? 'scroll' : 'auto');
        root.style.setProperty('--app-modal-page-padding-right', getComputedStyle(body).paddingRight);
        root.style.setProperty('--app-modal-body-overflow-y', bodyScrolls ? bodyStyle.overflowY : 'visible');
        root.classList.add('app-modal-scroll-active');
        fixed.forEach(item => {
            item.element.style.setProperty('--app-modal-fixed-padding-right',item.padding);
            item.element.style.setProperty('--app-modal-fixed-margin-right',item.margin);
            item.element.classList.add('app-modal-fixed-scrollbar');
        });
    };
    const releaseModal = modal => {
        const state = active.get(modal);
        if (!state) return;
        state.properties.forEach(restore);
        if (!state.marked) modal.classList.remove('app-modal-scrollbar');
        active.delete(modal);
    };
    const releasePage = () => {
        if (!page || active.size || document.querySelector('.modal.show') || document.body.classList.contains('swal2-shown')) return;
        const saved = page;
        page = null;
        saved.fixed.forEach(item => {
            item.properties.forEach(restore);
            if (!item.marked) item.element.classList.remove('app-modal-fixed-scrollbar');
        });
        saved.properties.forEach(restore);
        if (!saved.marked) root.classList.remove('app-modal-scroll-active');
        document.body.classList.remove('modal-open');
        window.scrollTo(saved.x,saved.y);
        document.body.scrollLeft = saved.bodyX;
        document.body.scrollTop = saved.bodyY;
    };
    document.addEventListener('show.bs.modal', event => {
        const modal = event.target;
        if (event.defaultPrevented || !modal.matches('.modal') || active.has(modal)) return;
        preparePage();
        const style = getComputedStyle(modal);
        active.set(modal, {marked:modal.classList.contains('app-modal-scrollbar'), properties:[property(modal,'--app-modal-padding-left'),property(modal,'--app-modal-padding-right')]});
        modal.style.setProperty('--app-modal-padding-left',style.paddingLeft);
        modal.style.setProperty('--app-modal-padding-right',style.paddingRight);
        modal.classList.add('app-modal-scrollbar');
    });
    document.addEventListener('hidden.bs.modal', event => {
        releaseModal(event.target);
        if (active.size) {
            document.body.classList.add('modal-open');
            document.body.style.setProperty('overflow','hidden');
        }
        releasePage();
    });
    window.addEventListener('scroll', () => {
        if (page && (window.scrollX !== page.x || window.scrollY !== page.y)) window.scrollTo(page.x,page.y);
    }, {passive:true});
    document.body.addEventListener('scroll', () => {
        if (!page) return;
        if (document.body.scrollLeft !== page.bodyX) document.body.scrollLeft = page.bodyX;
        if (document.body.scrollTop !== page.bodyY) document.body.scrollTop = page.bodyY;
    }, {passive:true});
    new MutationObserver(() => {
        if (!page) return;
        active.forEach((state, modal) => { if (!modal.isConnected) releaseModal(modal); });
        releasePage();
    }).observe(document.body,{attributes:true,attributeFilter:['class'],childList:true,subtree:true});
})();
