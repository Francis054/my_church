// Sets light or dark before the first paint, so the page never flashes.
// Loaded from <head> as a plain blocking script: no defer, no async.
// It is a file, not inline, because the Content Security Policy forbids inline
// scripts. resources/js/lib/theme.js takes over once the app starts.
(function () {
    var match = document.cookie.match(/(?:^|;\s*)appearance=(light|dark)/);
    var dark = match ? match[1] === 'dark' : window.matchMedia('(prefers-color-scheme: dark)').matches;
    document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
})();
