(function () {
  'use strict';

  const toc = document.querySelector('.eq-toc');
  if (!toc) {
    return;
  }

  const links = Array.from(toc.querySelectorAll('a[href^="#"]'));
  const items = links
    .map((link) => {
      const href = link.getAttribute('href') || '';
      const target = document.getElementById(href.slice(1));
      return target ? { link, target } : null;
    })
    .filter(Boolean);

  if (!items.length) {
    return;
  }

  let currentId = '';

  function setActive(id) {
    if (id === currentId) {
      return;
    }

    currentId = id;

    for (const item of items) {
      const active = item.target.id === id;
      item.link.classList.toggle('is-active', active);

      if (active) {
        item.link.setAttribute('aria-current', 'location');
      } else {
        item.link.removeAttribute('aria-current');
      }
    }
  }

  function update() {
    let active = items[0].target.id;

    for (const item of items) {
      if (item.target.getBoundingClientRect().top <= 140) {
        active = item.target.id;
      } else {
        break;
      }
    }

    setActive(active);
  }

  let scheduled = false;

  function onScroll() {
    if (scheduled) {
      return;
    }

    scheduled = true;
    requestAnimationFrame(() => {
      scheduled = false;
      update();
    });
  }

  window.addEventListener('scroll', onScroll, { passive: true });
  window.addEventListener('resize', onScroll, { passive: true });
  window.addEventListener('load', update);

  update();
})();
