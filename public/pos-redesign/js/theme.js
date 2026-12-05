/* Kingdom Key POS — appearance bridge.
   These are the same theme colours UltimatePOS already exposes in
   Business Settings → System Settings → Theme Color (config/theme_colors.php). */
(function () {
  'use strict';

  var THEMES = {
    primary: { label: 'Blue',    700: '#004EEB', 800: '#0040C1', 900: '#00359E' },
    indigo:  { label: 'Indigo',  700: '#4338CA', 800: '#3730A3', 900: '#312E81' },
    violet:  { label: 'Violet',  700: '#6D28D9', 800: '#5B21B6', 900: '#4C1D95' },
    purple:  { label: 'Purple',  700: '#5925DC', 800: '#4A1FB8', 900: '#3E1C96' },
    teal:    { label: 'Teal',    700: '#0F766E', 800: '#115E59', 900: '#134E4A' },
    emerald: { label: 'Emerald', 700: '#047857', 800: '#065F46', 900: '#064E3B' },
    green:   { label: 'Green',   700: '#067647', 800: '#085D3A', 900: '#074D31' },
    sky:     { label: 'Sky',     700: '#026AA2', 800: '#065986', 900: '#0B4A6F' },
    pink:    { label: 'Pink',    700: '#BE185D', 800: '#9D174D', 900: '#831843' },
    rose:    { label: 'Rose',    700: '#BE123C', 800: '#9F1239', 900: '#881337' },
    red:     { label: 'Red',     700: '#B42318', 800: '#912018', 900: '#7A271A' },
    orange:  { label: 'Orange',  700: '#B93815', 800: '#932F19', 900: '#772917' },
    yellow:  { label: 'Yellow',  700: '#B54708', 800: '#93370D', 900: '#7A2E0E' },
    slate:   { label: 'Slate',   700: '#334155', 800: '#1E293B', 900: '#0F172A' }
  };

  var KEY = 'kk-appearance-v1';
  /* UltimatePOS owns the business theme colour. When the Blade shell provides
     one, it wins over any colour stored on this device. */
  var SERVER_COLOR = window.KK_SERVER_THEME && THEMES[window.KK_SERVER_THEME] ? window.KK_SERVER_THEME : null;
  var DEFAULT = { color: SERVER_COLOR || 'green', mode: 'light' };
  var mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;
  var current = read();

  function read() {
    try {
      var raw = JSON.parse(localStorage.getItem(KEY) || 'null');
      if (!raw || typeof raw !== 'object') return Object.assign({}, DEFAULT);
      return {
        color: SERVER_COLOR || (THEMES[raw.color] ? raw.color : DEFAULT.color),
        mode: ['light', 'dark', 'system'].indexOf(raw.mode) > -1 ? raw.mode : DEFAULT.mode
      };
    } catch (err) {
      return Object.assign({}, DEFAULT);
    }
  }

  function resolveMode(mode) {
    if (mode === 'system') return mq && mq.matches ? 'dark' : 'light';
    return mode === 'dark' ? 'dark' : 'light';
  }

  function apply(next, persist) {
    var prefs = {
      color: next && THEMES[next.color] ? next.color : current.color,
      mode: next && ['light', 'dark', 'system'].indexOf(next.mode) > -1 ? next.mode : current.mode
    };
    var theme = THEMES[prefs.color];
    var root = document.documentElement;
    var mode = resolveMode(prefs.mode);

    root.style.setProperty('--theme-700', theme[700]);
    root.style.setProperty('--theme-800', theme[800]);
    root.style.setProperty('--theme-900', theme[900]);
    root.setAttribute('data-mode', mode);
    root.setAttribute('data-mode-choice', prefs.mode);
    root.style.colorScheme = mode;
    document.body && (document.body.dataset.mode = mode);

    var meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', mode === 'dark' ? theme[900] : theme[800]);

    current = prefs;
    if (persist) {
      try { localStorage.setItem(KEY, JSON.stringify(prefs)); } catch (err) { /* storage can be full */ }
    }
    document.dispatchEvent(new CustomEvent('kk:appearance', { detail: Object.assign({}, prefs, { resolvedMode: mode }) }));
    return prefs;
  }

  if (mq) {
    var onChange = function () { if (current.mode === 'system') apply(current, false); };
    if (mq.addEventListener) mq.addEventListener('change', onChange);
    else if (mq.addListener) mq.addListener(onChange);
  }

  window.KKTheme = {
    THEMES: THEMES,
    KEY: KEY,
    DEFAULT: DEFAULT,
    read: read,
    apply: apply,
    resolveMode: resolveMode,
    get current() { return Object.assign({}, current); }
  };

  apply(current, false);
})();
