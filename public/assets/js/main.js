/*
 * Progressive enhancement only: every page works without this file.
 * 1. Light / dark theme button  2. Mobile menu  3. Reveal-on-scroll animation
 */
(function () {
    'use strict';

    var root = document.documentElement;

    // 1. Theme ---------------------------------------------------------------
    var themeButton = document.querySelector('.theme-toggle');

    function currentTheme() {
        var explicit = root.getAttribute('data-theme');
        if (explicit) {
            return explicit;
        }
        return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }

    function updateThemeButton() {
        if (!themeButton) {
            return;
        }
        var dark = currentTheme() === 'dark';
        // The label says what the button will do next.
        // No aria-pressed: "Switch to light theme, pressed" would be contradictory (review R8).
        themeButton.setAttribute('aria-label', dark ? themeButton.dataset.labelLight : themeButton.dataset.labelDark);
        // Make the theme explicit so the sun/moon icon CSS matches the active theme.
        root.setAttribute('data-theme', currentTheme());
    }

    if (themeButton) {
        updateThemeButton();
        themeButton.addEventListener('click', function () {
            var next = currentTheme() === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-theme', next);
            try {
                window.localStorage.setItem('theme', next);
            } catch (e) {
                // Not saved, but the theme still changes for this page.
            }
            updateThemeButton();
        });
    }

    // 2. Mobile menu ---------------------------------------------------------
    var menuButton = document.querySelector('.menu-toggle');
    var nav = document.getElementById('site-nav');

    if (menuButton && nav) {
        menuButton.addEventListener('click', function () {
            var open = menuButton.getAttribute('aria-expanded') === 'true';
            menuButton.setAttribute('aria-expanded', open ? 'false' : 'true');
            nav.classList.toggle('is-open', !open);
            if (!open) {
                var firstLink = nav.querySelector('a');
                if (firstLink) {
                    firstLink.focus();
                }
            }
        });

        document.addEventListener('keydown', function (event) {
            // Only when focus is in the menu, not while typing in a form (review R8).
            var inMenu = nav.contains(document.activeElement) || document.activeElement === menuButton;
            if (event.key === 'Escape' && inMenu && menuButton.getAttribute('aria-expanded') === 'true') {
                menuButton.setAttribute('aria-expanded', 'false');
                nav.classList.remove('is-open');
                menuButton.focus();
            }
        });
    }

    // 3. Reveal on scroll ----------------------------------------------------
    var items = document.querySelectorAll('.reveal');
    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    if (!('IntersectionObserver' in window) || reduceMotion) {
        items.forEach(function (item) {
            item.classList.add('is-visible');
        });
        return;
    }

    // Sections are hidden only from here on, so a failed script never hides content (review R9).
    root.classList.add('reveal-ready');
    var observer = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            }
        });
    }, { rootMargin: '0px 0px -40px 0px', threshold: 0.05 });

    items.forEach(function (item) {
        observer.observe(item);
    });
})();
