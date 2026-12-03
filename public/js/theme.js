(function () {
  const root = document.documentElement;
  const storageKey = 'streamrip-theme';
  const media = window.matchMedia('(prefers-color-scheme: light)');

  function readStoredTheme() {
    try {
      const value = window.localStorage.getItem(storageKey);
      return value === 'light' || value === 'dark' ? value : null;
    } catch (error) {
      return null;
    }
  }

  function storeTheme(theme) {
    try {
      window.localStorage.setItem(storageKey, theme);
    } catch (error) {
      return;
    }
  }

  function systemTheme() {
    return media.matches ? 'light' : 'dark';
  }

  function applyTheme(theme) {
    const isLight = theme === 'light';

    root.setAttribute('data-theme', theme);

    document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
      const label = isLight ? button.dataset.labelDark : button.dataset.labelLight;

      if (label) {
        button.setAttribute('aria-label', label);
      }

      const icon = button.querySelector('.icon');

      if (icon) {
        icon.textContent = isLight ? 'dark_mode' : 'light_mode';
      }
    });
  }

  function currentTheme() {
    return root.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
  }

  function toggleTheme() {
    const next = currentTheme() === 'light' ? 'dark' : 'light';

    storeTheme(next);
    applyTheme(next);
  }

  applyTheme(readStoredTheme() || systemTheme());

  document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
    button.addEventListener('click', toggleTheme);
  });

  document.body.addEventListener('click', function (event) {
    var icon = event.target.closest('.auth-form__input-trailing');

    if (!icon) {
      return;
    }

    var input = icon.parentElement.querySelector('input[type="password"], input[type="text"]');

    if (!input) {
      return;
    }

    if (input.type === 'password') {
      input.type = 'text';
      icon.textContent = 'visibility_off';
    } else {
      input.type = 'password';
      icon.textContent = 'visibility';
    }
  });

  function handleSystemChange(event) {
    if (!readStoredTheme()) {
      applyTheme(event.matches ? 'light' : 'dark');
    }
  }

  if (typeof media.addEventListener === 'function') {
    media.addEventListener('change', handleSystemChange);
  } else if (typeof media.addListener === 'function') {
    media.addListener(handleSystemChange);
  }
})();
