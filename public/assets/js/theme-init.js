/*
 * Runs in <head> before the page is painted, so a saved dark theme does not
 * flash white first. Also marks the page as "JavaScript available" (.js) so
 * the CSS can enable the theme button, the mobile menu and animations.
 */
(function () {
    var root = document.documentElement;
    root.classList.add('js');
    try {
        var saved = window.localStorage.getItem('theme');
        if (saved === 'light' || saved === 'dark') {
            root.setAttribute('data-theme', saved);
        }
    } catch (e) {
        // localStorage can be blocked (private mode); the system theme is used.
    }
})();
