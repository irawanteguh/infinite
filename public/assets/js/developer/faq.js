(function () {
    'use strict';
    const root = document.getElementById('help-center');
    if (!root) return;
    const search = root.querySelector('#help-search');
    const articles = Array.from(root.querySelectorAll('[data-help-article]'));
    const links = Array.from(root.querySelectorAll('[data-help-nav]'));
    const anchors = Array.from(root.querySelectorAll('[data-help-anchor]'));
    const branches = Array.from(root.querySelectorAll('.help-tree details'));
    const normalize = value => value.normalize('NFKD').toLocaleLowerCase('id').trim();
    const content = articles.map(article => normalize(article.textContent));
    const menuText = articles.map(article => normalize(links.filter(link => link.dataset.helpNav === article.dataset.helpArticle).map(link => link.textContent).join(' ')));
    let moduleId = '';
    let selectedLink = null;

    function update() {
        const terms = normalize(search.value).split(/\s+/).filter(Boolean);
        let count = 0;
        articles.forEach((article, index) => {
            article.hidden = !((!moduleId || article.dataset.helpArticle === moduleId)
                && terms.every(term => (content[index] + ' ' + menuText[index]).includes(term)));
            if (!article.hidden) count++;
        });
        links.forEach(link => {
            const active = selectedLink ? link === selectedLink : link.dataset.helpNav === moduleId;
            if (active) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
        });
        root.querySelector('#help-count').textContent = count + ' panduan ditampilkan';
        root.querySelector('#help-empty').hidden = count !== 0;
        const selection = root.querySelector('#help-selection');
        selection.hidden = !selectedLink || !selectedLink.dataset.helpMenu;
        if (!selection.hidden) {
            root.querySelector('#help-selection-title').textContent = selectedLink.dataset.helpMenu;
            const open = root.querySelector('#help-selection-open');
            open.hidden = !selectedLink.dataset.helpUrl;
            if (open.hidden) open.removeAttribute('href');
            else open.href = selectedLink.dataset.helpUrl;
        }
        spy();
    }
    function reset() {
        moduleId = '';
        selectedLink = null;
        search.value = '';
        update();
    }
    function spy() {
        const visible = articles.filter(article => !article.hidden);
        let active = null;
        visible.forEach(article => article.querySelectorAll('.help-section').forEach(section => {
            if (section.getBoundingClientRect().top <= 255) active = section;
        }));
        if (!active && visible[0]) active = visible[0].querySelector('.help-section');
        anchors.forEach(anchor => {
            const current = active && anchor.hash === '#' + active.id;
            anchor.classList.toggle('active', Boolean(current));
            if (current) anchor.setAttribute('aria-current', 'location');
            else anchor.removeAttribute('aria-current');
        });
    }
    let scheduled = false;
    window.addEventListener('scroll', () => {
        if (scheduled) return;
        scheduled = true;
        window.requestAnimationFrame(() => { spy(); scheduled = false; });
    }, {passive: true});
    window.addEventListener('resize', spy);
    search.addEventListener('input', () => { moduleId = ''; selectedLink = null; update(); });
    links.forEach(link => link.addEventListener('click', () => {
        moduleId = link.dataset.helpNav;
        selectedLink = link;
        search.value = '';
        update();
    }));
    root.querySelector('[data-help-all]').addEventListener('click', reset);
    root.querySelector('#help-reset').addEventListener('click', () => {
        reset();
        history.replaceState(null, '', location.pathname + location.search);
        search.focus();
    });
    root.querySelector('#help-expand').addEventListener('click', () => branches.forEach(branch => { branch.open = true; }));
    root.querySelector('#help-collapse').addEventListener('click', () => branches.forEach(branch => { branch.open = false; }));
    function restoreHash() {
        if (!location.hash || location.hash === '#help-articles') { reset(); return; }
        const target = document.getElementById(location.hash.slice(1));
        const article = target && target.closest('[data-help-article]');
        if (article && moduleId !== article.dataset.helpArticle) {
            const wasHidden = article.hidden;
            moduleId = article.dataset.helpArticle;
            selectedLink = null;
            search.value = '';
            update();
            if (wasHidden) window.requestAnimationFrame(() => target.scrollIntoView());
        }
    }
    window.addEventListener('hashchange', restoreHash);
    update();
    restoreHash();
})();
