(function () {
  function buatToggle(index) {
    const toggle = document.createElement('button');
    toggle.type = 'button';
    toggle.className = 'nav-drawer-toggle';
    toggle.setAttribute('aria-label', 'Buka menu navigasi');
    toggle.setAttribute('aria-expanded', 'false');
    toggle.setAttribute('aria-controls', `nav-drawer-${index}`);
    toggle.innerHTML = '<span class="nav-drawer-toggle-bars" aria-hidden="true"><span></span><span></span><span></span></span>';
    return toggle;
  }

  function buatLinkDrawer(original, tutupDrawer) {
    const link = document.createElement('a');
    link.className = 'nav-drawer-link';
    link.setAttribute('href', original.getAttribute('href') || '#');
    if (original.classList.contains('active') || original.getAttribute('aria-current') === 'page') {
      link.classList.add('active');
      link.setAttribute('aria-current', 'page');
    }
    link.innerHTML = original.innerHTML;

    link.addEventListener('click', (event) => {
      const href = original.getAttribute('href');
      if (original.hasAttribute('data-page') || href === '#') {
        event.preventDefault();
        tutupDrawer();
        original.click();
        return;
      }
      tutupDrawer();
    });

    return link;
  }

  function buatActionDrawer(original, tutupDrawer) {
    const link = document.createElement('a');
    link.className = 'nav-drawer-action';
    if (original.classList.contains('btn-primary')) {
      link.classList.add('nav-drawer-action-primary');
    }
    link.setAttribute('href', original.getAttribute('href') || '#');
    link.innerHTML = original.innerHTML;
    link.addEventListener('click', () => tutupDrawer());
    return link;
  }

  function initHeader(header, index) {
    const sourceSelector = header.getAttribute('data-nav-source');
    const source = sourceSelector ? document.querySelector(sourceSelector) : header.querySelector('nav');
    if (!source) return;

    const originalLinks = Array.from(source.querySelectorAll('a'));
    const originalActions = Array.from(header.querySelectorAll('.nav-actions a'));
    if (!originalLinks.length && !originalActions.length) return;

    const toggle = buatToggle(index);
    const sebelum = header.querySelector('.profile-account, .profile, .profile-ortu, .profile-kader, .nav-actions, .btn-logout, .ai-badge-top');
    if (sebelum && sebelum.parentElement === header) {
      header.insertBefore(toggle, sebelum);
    } else {
      header.appendChild(toggle);
    }

    const overlay = document.createElement('div');
    overlay.className = 'nav-drawer-overlay';
    overlay.hidden = true;

    const drawer = document.createElement('aside');
    drawer.className = 'nav-drawer';
    drawer.id = `nav-drawer-${index}`;
    drawer.setAttribute('role', 'dialog');
    drawer.setAttribute('aria-modal', 'true');
    drawer.setAttribute('aria-label', 'Menu navigasi');

    const drawerHeader = document.createElement('div');
    drawerHeader.className = 'nav-drawer-header';

    const title = document.createElement('h2');
    title.className = 'nav-drawer-title';
    title.textContent = 'Menu Navigasi';

    const closeButton = document.createElement('button');
    closeButton.type = 'button';
    closeButton.className = 'nav-drawer-close';
    closeButton.setAttribute('aria-label', 'Tutup menu navigasi');
    closeButton.textContent = '\u00d7';

    drawerHeader.append(title, closeButton);
    drawer.appendChild(drawerHeader);

    let sebelumnyaFokus = null;
    let tutupDrawer = () => {};

    const list = document.createElement('nav');
    list.className = 'nav-drawer-links';
    list.setAttribute('aria-label', 'Navigasi menu');
    originalLinks.forEach((original) => {
      list.appendChild(buatLinkDrawer(original, () => tutupDrawer()));
    });
    drawer.appendChild(list);

    if (originalActions.length) {
      const actions = document.createElement('div');
      actions.className = 'nav-drawer-actions';
      originalActions.forEach((original) => {
        actions.appendChild(buatActionDrawer(original, () => tutupDrawer()));
      });
      drawer.appendChild(actions);
    }

    overlay.appendChild(drawer);
    document.body.appendChild(overlay);

    const sinkronkanAktif = () => {
      const linksNow = Array.from(source.querySelectorAll('a'));
      linksNow.forEach((original, linkIndex) => {
        const item = list.children[linkIndex];
        if (!item) return;
        const aktif = original.classList.contains('active') || original.getAttribute('aria-current') === 'page';
        item.classList.toggle('active', aktif);
        if (aktif) item.setAttribute('aria-current', 'page');
        else item.removeAttribute('aria-current');
      });
    };

    const buka = () => {
      sinkronkanAktif();
      sebelumnyaFokus = document.activeElement;
      overlay.hidden = false;
      document.body.classList.add('nav-drawer-open');
      toggle.setAttribute('aria-expanded', 'true');
      closeButton.focus();
    };

    tutupDrawer = (kembalikanFokus = false) => {
      if (overlay.hidden) return;
      overlay.hidden = true;
      document.body.classList.remove('nav-drawer-open');
      toggle.setAttribute('aria-expanded', 'false');
      if (kembalikanFokus && sebelumnyaFokus && typeof sebelumnyaFokus.focus === 'function') {
        sebelumnyaFokus.focus();
      }
    };

    toggle.addEventListener('click', (event) => {
      event.preventDefault();
      if (overlay.hidden) buka();
      else tutupDrawer(false);
    });

    overlay.addEventListener('click', (event) => {
      if (event.target === overlay) tutupDrawer(true);
    });

    closeButton.addEventListener('click', () => tutupDrawer(true));

    drawer.addEventListener('keydown', (event) => {
      if (event.key !== 'Tab') return;
      const focusable = Array.from(drawer.querySelectorAll('a[href], button:not([disabled])'));
      if (!focusable.length) return;
      const first = focusable[0];
      const last = focusable[focusable.length - 1];
      if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    });

    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && !overlay.hidden) {
        tutupDrawer(true);
      }
    });
  }

  function init() {
    document.querySelectorAll('[data-nav-drawer]').forEach((header, index) => {
      initHeader(header, index);
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
