/* Applied in <head> before the page paints: brightness (light / automatic / dark) and colour skin. */
(function () {
  var r = document.documentElement, m = 'light', s = '';
  try {
    m = localStorage.getItem('gh360_theme') || localStorage.getItem('ghs_theme') || 'light';
    s = localStorage.getItem('gh360_skin') || '';
  } catch (e) {}
  var dark = false; try { dark = window.matchMedia('(prefers-color-scheme: dark)').matches; } catch (e) {}
  r.setAttribute('data-theme', m === 'auto' ? (dark ? 'dark' : 'light') : (m === 'dark' ? 'dark' : 'light'));
  if (s) r.setAttribute('data-skin', s); else r.removeAttribute('data-skin');
})();
