/* Navbar utama: hamburger di layar < 1024px; di desktop menu yang tidak muat dipindah ke dropdown "Lainnya"
   supaya navbar selalu satu baris. Tanpa JavaScript menu tetap tampil (boleh membungkus). */
(function () {
    'use strict';

    var header = document.querySelector('.site-header');
    if (!header) { return; }

    var DESKTOP = window.matchMedia('(min-width: 1024px)');
    var container = header.querySelector('.header-container');
    var toggle = header.querySelector('.nav-toggle');
    var menu = header.querySelector('.header-menu');
    var list = header.querySelector('[data-nav-list]');
    var more = header.querySelector('[data-nav-more]');
    var moreToggle = more.querySelector('.nav-more-toggle');
    var moreList = more.querySelector('[data-nav-more-list]');
    var moreCurrent = more.querySelector('[data-nav-more-current]');
    var scheduled = false;

    /* ---------- Hamburger (< 1024px) ---------- */
    function setMenu(open) {
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        menu.classList.toggle('is-open', open);
    }

    toggle.addEventListener('click', function () {
        setMenu(toggle.getAttribute('aria-expanded') !== 'true');
    });

    menu.addEventListener('click', function (e) {
        if (!DESKTOP.matches && e.target.closest('a')) { setMenu(false); }
    });

    /* ---------- Dropdown "Lainnya" ---------- */
    function setMore(open) {
        moreToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        moreList.hidden = !open;
    }

    moreToggle.addEventListener('click', function () { setMore(moreList.hidden); });

    more.addEventListener('focusout', function (e) {
        if (e.relatedTarget && !more.contains(e.relatedTarget)) { setMore(false); }
    });

    document.addEventListener('click', function (e) {
        if (!more.contains(e.target)) { setMore(false); }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') { return; }
        if (!moreList.hidden) {
            setMore(false);
            moreToggle.focus();
        } else if (!DESKTOP.matches && toggle.getAttribute('aria-expanded') === 'true') {
            setMenu(false);
            toggle.focus();
        }
    });

    /* ---------- Satu baris di desktop ---------- */
    function items() {
        return Array.prototype.filter.call(list.children, function (li) { return li !== more; });
    }

    function overflows() {
        return list.scrollWidth > list.clientWidth + 1;
    }

    function restore() {
        while (moreList.firstElementChild) { list.insertBefore(moreList.firstElementChild, more); }
        more.hidden = true;
        setMore(false);
        moreToggle.classList.remove('is-current');
        moreCurrent.hidden = true;
    }

    function layout() {
        scheduled = false;
        restore();

        if (DESKTOP.matches && overflows()) {
            more.hidden = false;                 // tombol "Lainnya" ikut memakan ruang
            var visible = items();
            while (visible.length && overflows()) {
                moreList.insertBefore(visible.pop(), moreList.firstElementChild);
            }
            var current = moreList.querySelector('[aria-current="page"]');
            moreToggle.classList.toggle('is-current', !!current);
            moreCurrent.hidden = !current;
        }

        header.classList.add('nav-ready');
    }

    function schedule() {
        if (!scheduled) {
            scheduled = true;
            window.requestAnimationFrame(layout);
        }
    }

    if ('ResizeObserver' in window) {
        new ResizeObserver(schedule).observe(container);
    } else {
        window.addEventListener('resize', schedule);
    }

    if (DESKTOP.addEventListener) {
        DESKTOP.addEventListener('change', function () { setMenu(false); schedule(); });
    }

    if (document.fonts && document.fonts.ready) { document.fonts.ready.then(schedule); }

    layout();
})();