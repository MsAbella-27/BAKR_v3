/*
 * BAKR as an installable app (PWA). Loaded on every page by resources/views/partials/pwa-head.
 *  1. Registers the service worker (public/sw.js; URL from this script's data-sw).
 *  2. "Install app" buttons ([data-pwa-install], partials/pwa-install) are always visible and always answer
 *     a tap: the browser's install prompt when it offered one (Chrome / Edge / Android: beforeinstallprompt),
 *     the "Add to Home Screen" steps on iPhone / iPad, otherwise a help line ([data-pwa-help]) saying why
 *     and how (needs https, already installed, Firefox, Safari, browser menu). Not shown inside the installed app.
 */
(function () {
    'use strict';

    var script = document.currentScript;
    var swUrl = script && script.getAttribute('data-sw');

    if ('serviceWorker' in navigator && swUrl && window.isSecureContext) {
        window.addEventListener('load', function () {
            navigator.serviceWorker.register(swUrl).catch(function () { /* the site works without it */ });
        });
    }

    var standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    if (standalone) {
        document.documentElement.classList.add('is-installed-app');
        prefetchLinks();
        return;
    }

    /*
     * Faster page changes in the app: Chrome / Edge start fetching a BAKR page the moment a finger
     * touches (or the mouse rests on) its link, so it is usually ready when the tap ends.
     * Prefetch only (no prerender: no page script runs early). Never: downloads, file previews,
     * new tabs, other sites, or links marked data-no-busy. Sign-out is a form (POST), so never prefetched.
     */
    function prefetchLinks() {
        if (!window.HTMLScriptElement || !HTMLScriptElement.supports || !HTMLScriptElement.supports('speculationrules')) return;
        var rules = document.createElement('script');
        rules.type = 'speculationrules';
        rules.textContent = JSON.stringify({
            prefetch: [{
                source: 'document',
                eagerness: 'moderate',
                where: { and: [
                    { href_matches: '/*' },
                    // (patterns checked in Chrome: a "*" after "?" or after a (group) changes their meaning)
                    { not: { href_matches: { search: '*inline=*' } } },
                    { not: { href_matches: ['/*/file', '/*/template*', '/*/download*', '/*/export*'] } },
                    { not: { href_matches: '/*logout*' } },
                    { not: { selector_matches: '[download], [target="_blank"], [data-no-busy], [data-open-dialog]' } }
                ] }
            }]
        });
        document.head.appendChild(rules);
    }

    var isIos = /iphone|ipad|ipod/i.test(navigator.userAgent)
        || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    var deferredPrompt = null;

    function buttons() {
        return document.querySelectorAll('[data-pwa-install]');
    }

    function show(on) {
        buttons().forEach(function (btn) { btn.hidden = !on; });
    }

    var installed = false;

    /** Opens / closes one of the hint lines under a button (iOS steps or the help text). */
    function toggleHint(btn, selector, text) {
        var hint = btn.parentElement && btn.parentElement.querySelector(selector);
        if (!hint) return;
        if (text) hint.textContent = text;
        hint.hidden = !hint.hidden;
        btn.setAttribute('aria-expanded', String(!hint.hidden));
    }

    /** Why the browser offered no install prompt, and how to install BAKR here instead. */
    function helpText() {
        var ua = navigator.userAgent;
        if (!window.isSecureContext) {
            return 'Installing needs BAKR\'s secure address (https://). Open BAKR from its https link, then tap Install again.';
        }
        if (installed) {
            return 'BAKR is already installed. Open it from your home screen or apps list.';
        }
        if (/firefox|fxios/i.test(ua)) {
            return /android/i.test(ua)
                ? 'In Firefox, open the menu (⋮) and tap Install or Add to Home screen.'
                : 'Firefox on a computer cannot install apps. Open BAKR in Chrome or Edge to install it.';
        }
        if (/safari/i.test(ua) && !/chrome|crios|edg|android/i.test(ua)) {
            return 'In Safari, choose File › Add to Dock.';
        }
        return 'If BAKR is already installed, open it from your apps. If not, open your browser menu (⋮) and choose Install BAKR or Add to Home screen.';
    }

    window.addEventListener('beforeinstallprompt', function (event) {
        event.preventDefault();
        deferredPrompt = event;
        show(true);
    });

    window.addEventListener('appinstalled', function () {
        deferredPrompt = null;
        installed = true;
    });

    document.addEventListener('click', function (event) {
        var btn = event.target.closest('[data-pwa-install]');
        if (!btn) return;
        event.preventDefault();

        if (deferredPrompt) {
            var prompt = deferredPrompt;
            deferredPrompt = null; // a prompt can be shown only once
            prompt.prompt();
            prompt.userChoice.then(function (choice) {
                if (choice && choice.outcome === 'accepted') installed = true;
            }).catch(function () { /* nothing to do */ });
        } else if (isIos) {
            toggleHint(btn, '[data-pwa-ios-hint]');
        } else {
            toggleHint(btn, '[data-pwa-help]', helpText());
        }
    });
})();
