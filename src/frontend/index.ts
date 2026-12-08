/**
 * Advercio Visual Builder frontend runtime.
 *
 * Progressive enhancement only: every widget renders usable HTML without
 * JavaScript. This script adds keyboard-accessible interactivity, respects
 * prefers-reduced-motion and never evaluates content from the page.
 * `window.AVBFrontend.init(root)` is idempotent and is also used by the editor
 * canvas for server-rendered previews.
 */

interface FrontendConfig {
  rest: string;
  nonce: string;
  i18n: Record<string, string>;
}

declare global {
  interface Window {
    avbFrontend?: FrontendConfig;
    AVBFrontend?: { init: (root: ParentNode) => void };
  }
}

const cfg = (): FrontendConfig => window.avbFrontend ?? { rest: '/wp-json/avb/v1/', nonce: '', i18n: {} };
const t = (k: string, fallback: string): string => cfg().i18n[k] || fallback;
const reduced = (): boolean => window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
const inEditor = (): boolean => document.body.classList.contains('avb-editor-screen');

function once(el: Element, feature: string): boolean {
  const key = `avb${feature}`;
  const ds = (el as HTMLElement).dataset;
  if (ds[key]) return false;
  ds[key] = '1';
  return true;
}

function storage(kind: 'local' | 'session'): Storage | null {
  try {
    return kind === 'local' ? window.localStorage : window.sessionStorage;
  } catch {
    return null;
  }
}

/* ---------------------------------------------------------------- tabs */

function tabs(root: ParentNode): void {
  root.querySelectorAll<HTMLElement>('.avb-tabs').forEach((box) => {
    if (!once(box, 'Tabs')) return;
    const list = box.querySelector<HTMLElement>('[role="tablist"]');
    if (!list) return;
    const all = () => Array.from(list.querySelectorAll<HTMLButtonElement>('[role="tab"]'));
    const activate = (tab: HTMLButtonElement, focus = true) => {
      for (const b of all()) {
        const on = b === tab;
        b.setAttribute('aria-selected', String(on));
        b.tabIndex = on ? 0 : -1;
        const panel = document.getElementById(b.getAttribute('aria-controls') ?? '');
        if (panel) panel.hidden = !on;
      }
      if (focus) tab.focus();
    };
    list.addEventListener('click', (e) => {
      const tab = (e.target as HTMLElement).closest<HTMLButtonElement>('[role="tab"]');
      if (tab) activate(tab);
    });
    list.addEventListener('keydown', (e) => {
      const tabsList = all();
      const i = tabsList.indexOf(document.activeElement as HTMLButtonElement);
      if (i < 0) return;
      const vertical = list.getAttribute('aria-orientation') === 'vertical';
      // Right-to-left: the arrow keys follow the visual order (WAI-ARIA APG).
      const rtl = isRtl(list);
      const next = vertical ? 'ArrowDown' : rtl ? 'ArrowLeft' : 'ArrowRight';
      const prev = vertical ? 'ArrowUp' : rtl ? 'ArrowRight' : 'ArrowLeft';
      let j = -1;
      if (e.key === next) j = (i + 1) % tabsList.length;
      else if (e.key === prev) j = (i - 1 + tabsList.length) % tabsList.length;
      else if (e.key === 'Home') j = 0;
      else if (e.key === 'End') j = tabsList.length - 1;
      if (j < 0) return;
      e.preventDefault();
      activate(tabsList[j]);
    });
  });
}

/* ------------------------------------------------------------ accordion */

function accordions(root: ParentNode): void {
  root.querySelectorAll<HTMLElement>('.avb-accordion[data-multiple="0"]').forEach((acc) => {
    if (!once(acc, 'Acc')) return;
    acc.addEventListener(
      'toggle',
      (e) => {
        const d = e.target as HTMLDetailsElement;
        if (d.tagName !== 'DETAILS' || !d.open) return;
        acc.querySelectorAll<HTMLDetailsElement>(':scope > details[open]').forEach((o) => {
          if (o !== d) o.open = false;
        });
      },
      true,
    );
  });
}

/** Whether an element is laid out right-to-left (from `dir`/`direction`, inherited). */
function isRtl(el: Element): boolean {
  return getComputedStyle(el).direction === 'rtl';
}

/* ------------------------------------------------------------- carousel */

function carousels(root: ParentNode): void {
  root.querySelectorAll<HTMLElement>('.avb-carousel').forEach((box) => {
    if (!once(box, 'Carousel')) return;
    const track = box.querySelector<HTMLElement>('.avb-carousel-track');
    if (!track) return;
    const slides = () => Array.from(track.children) as HTMLElement[];
    if (slides().length < 2) return;
    // Distance of a slide from the track's inline start, in either direction.
    // (RTL scrollLeft runs from 0 down to negative values, so offsetLeft can't be used.)
    const fromStart = (el: HTMLElement) => {
      const t = track.getBoundingClientRect();
      const r = el.getBoundingClientRect();
      return isRtl(track) ? t.right - r.right : r.left - t.left;
    };
    const go = (i: number) => {
      const s = slides();
      const target = s[(i + s.length) % s.length];
      const d = fromStart(target);
      track.scrollTo({ left: track.scrollLeft + (isRtl(track) ? -d : d), behavior: reduced() ? 'auto' : 'smooth' });
    };
    const current = () => {
      const s = slides();
      let best = 0;
      s.forEach((el, i) => {
        if (Math.abs(fromStart(el)) < Math.abs(fromStart(s[best]))) best = i;
      });
      return best;
    };
    if (box.dataset.arrows === '1') {
      const prev = document.createElement('button');
      prev.type = 'button';
      prev.className = 'avb-carousel-prev';
      prev.setAttribute('aria-label', t('prev', 'Previous slide'));
      prev.innerHTML = '<span aria-hidden="true">‹</span>';
      const next = prev.cloneNode(true) as HTMLButtonElement;
      next.className = 'avb-carousel-next';
      next.setAttribute('aria-label', t('next', 'Next slide'));
      next.innerHTML = '<span aria-hidden="true">›</span>';
      prev.addEventListener('click', () => go(current() - 1));
      next.addEventListener('click', () => go(current() + 1));
      box.append(prev, next);
    }
    let dots: HTMLButtonElement[] = [];
    if (box.dataset.dots === '1') {
      const nav = document.createElement('div');
      nav.className = 'avb-carousel-dots';
      dots = slides().map((_, i) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.setAttribute('aria-label', t('goto', 'Go to slide %d').replace('%d', String(i + 1)));
        b.addEventListener('click', () => go(i));
        nav.appendChild(b);
        return b;
      });
      box.appendChild(nav);
      const sync = () => {
        const c = current();
        dots.forEach((d, i) => d.setAttribute('aria-current', String(i === c)));
      };
      track.addEventListener('scroll', () => window.requestAnimationFrame(sync), { passive: true });
      sync();
    }
    track.addEventListener('keydown', (e) => {
      const step = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
      if (step) go(current() + (isRtl(track) ? -step : step));
      else return;
      e.preventDefault();
    });
    const seconds = parseInt(box.dataset.autoplay ?? '0', 10);
    if (seconds > 0 && !reduced() && !inEditor()) {
      let paused = false;
      const pause = () => (paused = true);
      const resume = () => (paused = false);
      box.addEventListener('mouseenter', pause);
      box.addEventListener('mouseleave', resume);
      box.addEventListener('focusin', pause);
      box.addEventListener('focusout', resume);
      window.setInterval(() => {
        if (!paused && !document.hidden) go(current() + 1);
      }, seconds * 1000);
    }
  });
}

/* --------------------------------------------------------------- ticker */

function tickers(root: ParentNode): void {
  root.querySelectorAll<HTMLElement>('.avb-ticker').forEach((box) => {
    if (!once(box, 'Ticker')) return;
    const track = box.querySelector<HTMLElement>('.avb-ticker-track');
    const btn = box.querySelector<HTMLButtonElement>('.avb-ticker-pause');
    if (!track) return;
    if (reduced()) {
      box.classList.add('is-static');
      btn?.remove();
      return;
    }
    // Duplicate items (hidden from assistive tech) for a seamless loop.
    Array.from(track.children).forEach((li) => {
      const c = li.cloneNode(true) as HTMLElement;
      c.setAttribute('aria-hidden', 'true');
      c.querySelectorAll('a').forEach((a) => (a.tabIndex = -1));
      track.appendChild(c);
    });
    const width = track.scrollWidth / 2;
    track.style.setProperty('--avb-ticker-duration', `${Math.max(10, Math.round(width / 60))}s`);
    box.classList.add('is-running');
    const set = (paused: boolean) => {
      box.classList.toggle('is-paused', paused);
      if (btn) {
        btn.setAttribute('aria-pressed', String(paused));
        const sr = btn.querySelector('.screen-reader-text');
        if (sr) sr.textContent = paused ? t('play', 'Play ticker') : t('pause', 'Pause ticker');
      }
    };
    btn?.addEventListener('click', () => set(!box.classList.contains('is-paused')));
    box.addEventListener('focusin', () => box.classList.add('is-hold'));
    box.addEventListener('focusout', () => box.classList.remove('is-hold'));
  });
}

/* -------------------------------------------------------------- counter */

function counters(root: ParentNode): void {
  const els = Array.from(root.querySelectorAll<HTMLElement>('.avb-counter-value')).filter((el) => once(el, 'Counter'));
  if (!els.length) return;
  const fmt = (n: number, decimals: number) => n.toLocaleString(document.documentElement.lang || undefined, { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
  const run = (el: HTMLElement) => {
    const start = parseFloat(el.dataset.start ?? '0');
    const end = parseFloat(el.dataset.end ?? '0');
    const dur = parseInt(el.dataset.duration ?? '1500', 10);
    const decimals = (el.dataset.end?.split('.')[1] ?? '').length;
    if (reduced() || dur <= 0) {
      el.textContent = fmt(end, decimals);
      return;
    }
    const t0 = performance.now();
    const step = (now: number) => {
      const p = Math.min(1, (now - t0) / dur);
      const eased = 1 - Math.pow(1 - p, 3);
      el.textContent = fmt(start + (end - start) * eased, decimals);
      if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  };
  if (!('IntersectionObserver' in window)) return els.forEach(run);
  const io = new IntersectionObserver((entries) => {
    for (const e of entries)
      if (e.isIntersecting) {
        io.unobserve(e.target);
        run(e.target as HTMLElement);
      }
  });
  els.forEach((el) => io.observe(el));
}

/* ------------------------------------------------------------ countdown */

function countdowns(root: ParentNode): void {
  root.querySelectorAll<HTMLElement>('.avb-countdown').forEach((box) => {
    if (!once(box, 'Countdown')) return;
    const due = parseInt(box.dataset.due ?? '0', 10) * 1000;
    if (!due) return;
    const units = {
      days: box.querySelector('[data-unit="days"]'),
      hours: box.querySelector('[data-unit="hours"]'),
      minutes: box.querySelector('[data-unit="minutes"]'),
      seconds: box.querySelector('[data-unit="seconds"]'),
    };
    // The live region is only updated once per minute to avoid noisy announcements.
    box.setAttribute('aria-live', 'off');
    const tick = (): boolean => {
      const left = Math.max(0, Math.floor((due - Date.now()) / 1000));
      if (units.days) units.days.textContent = String(Math.floor(left / 86400));
      if (units.hours) units.hours.textContent = String(Math.floor((left % 86400) / 3600)).padStart(2, '0');
      if (units.minutes) units.minutes.textContent = String(Math.floor((left % 3600) / 60)).padStart(2, '0');
      if (units.seconds) units.seconds.textContent = String(left % 60).padStart(2, '0');
      if (left === 0) {
        const msg = box.dataset.expired;
        if (msg) {
          const p = document.createElement('p');
          p.className = 'avb-countdown-expired';
          p.textContent = msg;
          box.replaceChildren(p);
        }
        return false;
      }
      return true;
    };
    if (tick()) {
      const id = window.setInterval(() => {
        if (!box.isConnected || !tick()) window.clearInterval(id);
      }, 1000);
    }
  });
}

/* ---------------------------------------------------------------- video */

function videos(root: ParentNode): void {
  root.querySelectorAll<HTMLElement>('.avb-video-lazy').forEach((box) => {
    if (!once(box, 'Video')) return;
    box.querySelector('.avb-video-play')?.addEventListener('click', () => {
      if (inEditor()) return;
      const src = box.dataset.embed ?? '';
      if (!/^https:\/\/(www\.youtube-nocookie\.com|player\.vimeo\.com)\//.test(src)) return;
      const f = document.createElement('iframe');
      f.src = src;
      f.title = box.dataset.title || 'Video';
      f.allow = 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen';
      f.allowFullscreen = true;
      f.setAttribute('loading', 'lazy');
      box.replaceChildren(f);
      box.classList.remove('avb-video-lazy');
      f.focus();
    });
  });
}

/* ------------------------------------------------------------------ map */

/** Click-to-load Google Maps: nothing is requested from Google before the click. */
const MAP_CONSENT_KEY = 'avb-map-consent';

/** Whether the visitor already agreed to load Google Maps in this tab. */
function mapConsentGiven(): boolean {
  try {
    return window.sessionStorage.getItem(MAP_CONSENT_KEY) === '1';
  } catch {
    return false; // storage blocked: ask every time
  }
}

function loadMap(box: HTMLElement, focus: boolean): void {
  const src = box.dataset.embed ?? '';
  if (!/^https:\/\/maps\.google\.com\/maps\?/.test(src)) return;
  const f = document.createElement('iframe');
  f.className = 'avb-map-frame';
  f.src = src;
  f.title = box.dataset.title || 'Map';
  f.referrerPolicy = 'no-referrer-when-downgrade';
  box.replaceWith(f);
  if (focus) f.focus();
}

function maps(root: ParentNode): void {
  root.querySelectorAll<HTMLElement>('.avb-map-consent').forEach((box) => {
    if (!once(box, 'Map')) return;
    // Consent is remembered in sessionStorage: for this tab, until it is closed, so the
    // visitor is not asked again on every map and page.
    if (!inEditor() && mapConsentGiven()) return loadMap(box, false);
    box.querySelector('.avb-map-load')?.addEventListener('click', () => {
      if (inEditor()) return;
      try {
        window.sessionStorage.setItem(MAP_CONSENT_KEY, '1');
      } catch {
        /* storage blocked: consent applies to this map only */
      }
      loadMap(box, true);
      document.querySelectorAll<HTMLElement>('.avb-map-consent').forEach((other) => loadMap(other, false));
    });
  });
}

/* ------------------------------------------------------------- lightbox */

let lightbox: HTMLDialogElement | null = null;

function openLightbox(items: HTMLAnchorElement[], index: number): void {
  if (!lightbox) {
    lightbox = document.createElement('dialog');
    lightbox.className = 'avb-lightbox';
    lightbox.setAttribute('aria-label', 'Image viewer');
    lightbox.innerHTML =
      '<figure><img alt=""><figcaption></figcaption></figure><button type="button" class="avb-lb-prev"><span aria-hidden="true">‹</span></button><button type="button" class="avb-lb-next"><span aria-hidden="true">›</span></button><button type="button" class="avb-lb-close"><span aria-hidden="true">×</span></button>';
    lightbox.querySelector('.avb-lb-close')!.setAttribute('aria-label', t('close', 'Close'));
    lightbox.querySelector('.avb-lb-prev')!.setAttribute('aria-label', t('prev', 'Previous'));
    lightbox.querySelector('.avb-lb-next')!.setAttribute('aria-label', t('next', 'Next'));
    document.body.appendChild(lightbox);
    lightbox.addEventListener('click', (e) => {
      if (e.target === lightbox || (e.target as HTMLElement).closest('.avb-lb-close')) lightbox!.close();
    });
  }
  const lb = lightbox;
  let i = index;
  const img = lb.querySelector('img')!;
  const cap = lb.querySelector('figcaption')!;
  const show = () => {
    const a = items[i];
    const inner = a.querySelector('img');
    img.src = a.href;
    img.alt = inner?.alt ?? '';
    cap.textContent = a.querySelector('figcaption')?.textContent ?? '';
    lb.querySelectorAll<HTMLButtonElement>('.avb-lb-prev,.avb-lb-next').forEach((b) => (b.hidden = items.length < 2));
  };
  (lb.querySelector('.avb-lb-prev') as HTMLButtonElement).onclick = () => {
    i = (i - 1 + items.length) % items.length;
    show();
  };
  (lb.querySelector('.avb-lb-next') as HTMLButtonElement).onclick = () => {
    i = (i + 1) % items.length;
    show();
  };
  lb.onkeydown = (e) => {
    const forward = isRtl(lb) ? 'ArrowLeft' : 'ArrowRight';
    const back = isRtl(lb) ? 'ArrowRight' : 'ArrowLeft';
    if (e.key === forward) (lb.querySelector('.avb-lb-next') as HTMLButtonElement).click();
    else if (e.key === back) (lb.querySelector('.avb-lb-prev') as HTMLButtonElement).click();
  };
  const opener = items[index];
  lb.onclose = () => opener.focus();
  show();
  lb.showModal();
}

function lightboxes(root: ParentNode): void {
  root.querySelectorAll<HTMLAnchorElement>('a[data-avb-lightbox]').forEach((a) => {
    if (!once(a, 'Lb')) return;
    a.addEventListener('click', (e) => {
      if (inEditor() || typeof HTMLDialogElement === 'undefined') return;
      e.preventDefault();
      const group = Array.from(document.querySelectorAll<HTMLAnchorElement>(`a[data-avb-lightbox="${CSS.escape(a.dataset.avbLightbox ?? '')}"]`));
      openLightbox(group, group.indexOf(a));
    });
  });
}

/* ------------------------------------------------------------------ nav */

function navs(root: ParentNode): void {
  root.querySelectorAll<HTMLElement>('.avb-nav').forEach((nav) => {
    if (!once(nav, 'Nav')) return;
    const toggle = nav.querySelector<HTMLButtonElement>('.avb-nav-toggle');
    const panel = nav.querySelector<HTMLElement>('.avb-nav-panel');
    const setOpen = (open: boolean, focusToggle = false) => {
      toggle?.setAttribute('aria-expanded', String(open));
      nav.classList.toggle('is-open', open);
      if (!open && focusToggle) toggle?.focus();
    };
    toggle?.addEventListener('click', () => {
      // A mobile-navigation template, when published, replaces the built-in panel.
      const custom = document.getElementById('avb-popup-mobile-nav');
      if (custom) return openPopup(custom, toggle);
      setOpen(toggle.getAttribute('aria-expanded') !== 'true');
      if (nav.classList.contains('is-open')) panel?.querySelector<HTMLElement>('a')?.focus();
    });
    nav.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && nav.classList.contains('is-open')) {
        setOpen(false, true);
        e.stopPropagation();
      }
    });
    document.addEventListener('click', (e) => {
      if (nav.classList.contains('is-open') && !nav.contains(e.target as Node)) setOpen(false);
    });
    // Sub-menu toggles for keyboard and touch users.
    nav.querySelectorAll<HTMLLIElement>('li.menu-item-has-children').forEach((li, i) => {
      const sub = li.querySelector<HTMLElement>(':scope > .sub-menu');
      const link = li.querySelector<HTMLAnchorElement>(':scope > a');
      if (!sub || !link) return;
      sub.id ||= `${panel?.id ?? 'avb-nav'}-sub-${i}`;
      const b = document.createElement('button');
      b.type = 'button';
      b.className = 'avb-submenu-toggle';
      b.setAttribute('aria-expanded', 'false');
      b.setAttribute('aria-controls', sub.id);
      b.innerHTML = '<span aria-hidden="true">▾</span>';
      b.setAttribute('aria-label', `${link.textContent?.trim() ?? ''}: submenu`);
      link.after(b);
      b.addEventListener('click', () => {
        const open = b.getAttribute('aria-expanded') !== 'true';
        b.setAttribute('aria-expanded', String(open));
        li.classList.toggle('is-open', open);
      });
      li.addEventListener('focusout', (e) => {
        if (!li.contains(e.relatedTarget as Node)) {
          b.setAttribute('aria-expanded', 'false');
          li.classList.remove('is-open');
        }
      });
    });
  });
}

/* --------------------------------------------------------------- popups */

const FOCUSABLE = 'a[href],button:not([disabled]),input:not([disabled]):not([type="hidden"]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])';
let openStack: { el: HTMLElement; opener: Element | null }[] = [];

function freqKey(popup: HTMLElement): string {
  return `avb-popup-${popup.dataset.popupId ?? popup.id}`;
}

function allowedByFrequency(popup: HTMLElement): boolean {
  const f = popup.dataset.frequency ?? 'session';
  if (f === 'always') return true;
  if (f === 'session') return !storage('session')?.getItem(freqKey(popup));
  const v = storage('local')?.getItem(freqKey(popup));
  if (!v) return true;
  if (f === 'once') return false;
  const days = parseInt(popup.dataset.days ?? '7', 10);
  return Date.now() - parseInt(v, 10) > days * 86400000;
}

function remember(popup: HTMLElement): void {
  const f = popup.dataset.frequency ?? 'session';
  if (f === 'session') storage('session')?.setItem(freqKey(popup), '1');
  else if (f !== 'always') storage('local')?.setItem(freqKey(popup), String(Date.now()));
}

export function openPopup(popup: HTMLElement, opener: Element | null = document.activeElement): void {
  if (!popup.hidden) return;
  popup.hidden = false;
  openStack.push({ el: popup, opener });
  document.documentElement.classList.add('avb-popup-open');
  remember(popup);
  const dialog = popup.querySelector<HTMLElement>('.avb-popup-dialog') ?? popup;
  requestAnimationFrame(() => {
    popup.classList.add('is-open');
    (dialog.querySelector<HTMLElement>(FOCUSABLE) ?? dialog).focus();
  });
  init(popup);
}

function closePopup(popup: HTMLElement): void {
  if (popup.hidden) return;
  popup.classList.remove('is-open');
  popup.hidden = true;
  const entry = openStack.find((x) => x.el === popup);
  openStack = openStack.filter((x) => x.el !== popup);
  if (!openStack.length) document.documentElement.classList.remove('avb-popup-open');
  // Stop media playing inside the popup.
  popup.querySelectorAll('video,audio').forEach((m) => (m as HTMLMediaElement).pause());
  (entry?.opener as HTMLElement | null)?.focus?.();
}

function popups(): void {
  if (inEditor()) return;
  document.querySelectorAll<HTMLElement>('.avb-popup').forEach((popup) => {
    if (!once(popup, 'Popup')) return;
    popup.addEventListener('click', (e) => {
      const closer = (e.target as HTMLElement).closest('[data-avb-close]');
      if (!closer) return;
      if (closer.classList.contains('avb-popup-overlay') && popup.dataset.closeOverlay === '0') return;
      closePopup(popup);
    });
    popup.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') {
        e.stopPropagation();
        closePopup(popup);
      } else if (e.key === 'Tab') {
        const f = Array.from(popup.querySelectorAll<HTMLElement>(FOCUSABLE)).filter((x) => x.offsetParent !== null);
        if (!f.length) return e.preventDefault();
        const first = f[0];
        const last = f[f.length - 1];
        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        }
      }
    });
    const trigger = popup.dataset.trigger ?? 'delay';
    if (trigger === 'click' || !allowedByFrequency(popup)) return;
    if (trigger === 'load') openPopup(popup, null);
    else if (trigger === 'delay') window.setTimeout(() => openPopup(popup, null), parseInt(popup.dataset.delay ?? '3', 10) * 1000);
    else if (trigger === 'scroll') {
      const pct = parseInt(popup.dataset.scroll ?? '50', 10);
      const onScroll = () => {
        const max = document.documentElement.scrollHeight - window.innerHeight;
        if (max <= 0 || (window.scrollY / max) * 100 >= pct) {
          window.removeEventListener('scroll', onScroll);
          openPopup(popup, null);
        }
      };
      window.addEventListener('scroll', onScroll, { passive: true });
    } else if (trigger === 'exit') {
      const onOut = (e: MouseEvent) => {
        if (e.clientY <= 0 && !e.relatedTarget) {
          document.removeEventListener('mouseout', onOut);
          openPopup(popup, null);
        }
      };
      document.addEventListener('mouseout', onOut);
    }
  });
  // Links like <a href="#avb-popup-123"> open popups.
  document.addEventListener('click', (e) => {
    const a = (e.target as HTMLElement).closest<HTMLAnchorElement>('a[href^="#avb-popup-"]');
    if (!a) return;
    const p = document.getElementById(a.getAttribute('href')!.slice(1));
    if (p?.classList.contains('avb-popup')) {
      e.preventDefault();
      openPopup(p, a);
    }
  });
}

/* ---------------------------------------------------------- interactions */

function interactions(root: ParentNode): void {
  root.querySelectorAll<HTMLElement>('[data-avb-click]').forEach((el) => {
    if (!once(el, 'Click')) return;
    const action = el.dataset.avbClick;
    const target = el.dataset.avbTarget ?? '';
    if (!target) return;
    if (!el.matches('a,button') && !el.querySelector('a,button')) {
      el.setAttribute('role', 'button');
      el.tabIndex = 0;
    }
    if (action === 'toggle') el.setAttribute('aria-controls', target);
    const run = (e: Event) => {
      if (inEditor()) return;
      if (action === 'popup') {
        const p = document.getElementById(`avb-popup-${target}`) ?? document.getElementById(target);
        if (p) {
          e.preventDefault();
          openPopup(p, el);
        }
      } else if (action === 'scroll') {
        const dest = document.getElementById(target);
        if (dest) {
          e.preventDefault();
          dest.scrollIntoView({ behavior: reduced() ? 'auto' : 'smooth', block: 'start' });
          if (!dest.hasAttribute('tabindex')) dest.tabIndex = -1;
          dest.focus({ preventScroll: true });
        }
      } else if (action === 'toggle') {
        const dest = document.getElementById(target);
        if (dest) {
          e.preventDefault();
          dest.hidden = !dest.hidden;
          el.setAttribute('aria-expanded', String(!dest.hidden));
        }
      }
    };
    el.addEventListener('click', run);
    el.addEventListener('keydown', (e) => {
      if ((e.key === 'Enter' || e.key === ' ') && el.getAttribute('role') === 'button') run(e);
    });
  });
}

/* ----------------------------------------------------------- animations */

function animations(root: ParentNode): void {
  const els = Array.from(root.querySelectorAll<HTMLElement>('[data-avb-animation]')).filter((el) => once(el, 'Anim'));
  if (!els.length) return;
  if (reduced() || inEditor() || !('IntersectionObserver' in window)) {
    els.forEach((el) => el.classList.add('avb-animated'));
    return;
  }
  els.forEach((el) => el.classList.add('avb-anim-pending'));
  const io = new IntersectionObserver(
    (entries) => {
      for (const e of entries)
        if (e.isIntersecting) {
          io.unobserve(e.target);
          e.target.classList.remove('avb-anim-pending');
          e.target.classList.add('avb-animated');
        }
    },
    { rootMargin: '0px 0px -10% 0px' },
  );
  els.forEach((el) => io.observe(el));
}

/* ---------------------------------------------------------------- forms */

function forms(root: ParentNode): void {
  root.querySelectorAll<HTMLFormElement>('form.avb-form').forEach((form) => {
    if (!once(form, 'Form')) return;
    const status = form.querySelector<HTMLElement>('.avb-form-status');
    const submit = form.querySelector<HTMLButtonElement>('button[type="submit"]');
    const clearErrors = () => {
      form.querySelectorAll('.avb-field-error').forEach((n) => n.remove());
      form.querySelectorAll('[aria-invalid]').forEach((n) => n.removeAttribute('aria-invalid'));
    };
    const fieldError = (input: Element, msg: string) => {
      const id = `${(input as HTMLInputElement).id || (input as HTMLInputElement).name}-err`;
      input.setAttribute('aria-invalid', 'true');
      input.setAttribute('aria-describedby', id);
      const p = document.createElement('p');
      p.className = 'avb-field-error';
      p.id = id;
      p.textContent = msg;
      (input.closest('.avb-field') ?? input.parentElement)?.appendChild(p);
    };
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (inEditor()) return;
      clearErrors();
      // Client-side validation mirrors the server rules; the server re-validates everything.
      let firstInvalid: HTMLElement | null = null;
      form.querySelectorAll<HTMLInputElement | HTMLTextAreaElement | HTMLSelectElement>('input,textarea,select').forEach((f) => {
        if (f.type === 'hidden' || f.name === '_avb_hp') return;
        let msg = '';
        if (f.type === 'checkbox' || f.type === 'radio') {
          if (f.closest('[aria-required="true"]') && !form.querySelector(`[name="${CSS.escape(f.name)}"]:checked`)) msg = t('required', 'This field is required.');
        } else if (f.required && !f.value.trim()) msg = t('required', 'This field is required.');
        else if (f.type === 'email' && f.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(f.value)) msg = t('email', 'Please enter a valid email address.');
        if (msg && !f.hasAttribute('aria-invalid')) {
          fieldError(f, msg);
          firstInvalid ??= f;
        }
      });
      if (firstInvalid) {
        (firstInvalid as HTMLElement).focus();
        return;
      }
      if (submit) {
        submit.disabled = true;
        submit.setAttribute('aria-busy', 'true');
      }
      if (status) {
        status.className = 'avb-form-status';
        status.textContent = t('sending', 'Sending…');
      }
      try {
        const headers: Record<string, string> = { Accept: 'application/json' };
        if (cfg().nonce) headers['X-WP-Nonce'] = cfg().nonce;
        const res = await fetch(`${cfg().rest}forms/submit`, { method: 'POST', body: new FormData(form), credentials: 'same-origin', headers });
        const data = (await res.json().catch(() => ({}))) as { success?: boolean; message?: string; data?: { fields?: Record<string, string> } };
        if (res.ok && data.success) {
          form.reset();
          if (status) {
            status.classList.add('is-success');
            status.textContent = data.message || form.dataset.success || '';
          }
        } else {
          const fields = data.data?.fields ?? {};
          for (const [name, msg] of Object.entries(fields)) {
            const input = form.querySelector(`[name="${CSS.escape(name)}"],[name="${CSS.escape(name)}[]"]`);
            if (input) fieldError(input, msg);
          }
          if (status) {
            status.classList.add('is-error');
            status.textContent = data.message || form.dataset.error || '';
          }
        }
      } catch {
        if (status) {
          status.classList.add('is-error');
          status.textContent = form.dataset.error || '';
        }
      } finally {
        if (submit) {
          submit.disabled = false;
          submit.removeAttribute('aria-busy');
        }
      }
    });
  });
}

/* --------------------------------------------------------- announcements */

function announcements(): void {
  document.querySelectorAll<HTMLElement>('.avb-announcement[data-dismissible="1"]').forEach((bar) => {
    if (!once(bar, 'Ann')) return;
    const key = `avb-announcement-${bar.dataset.avbAnnouncement}`;
    if (storage('local')?.getItem(key)) {
      bar.remove();
      return;
    }
    bar.querySelector('.avb-announcement-close')?.addEventListener('click', () => {
      storage('local')?.setItem(key, '1');
      bar.remove();
    });
  });
}

/* ---------------------------------------------------------- sticky header */

function stickyHeader(): void {
  const h = document.querySelector<HTMLElement>('.avb-sticky-header');
  if (!h || !once(h, 'Sticky')) return;
  const onScroll = () => h.classList.toggle('is-stuck', window.scrollY > 4);
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();
}

/* ------------------------------------------------------------------ init */

export function init(root: ParentNode = document): void {
  tabs(root);
  accordions(root);
  carousels(root);
  tickers(root);
  counters(root);
  countdowns(root);
  videos(root);
  maps(root);
  lightboxes(root);
  navs(root);
  interactions(root);
  animations(root);
  forms(root);
}

window.AVBFrontend = { init };

const start = () => {
  init(document);
  popups();
  announcements();
  stickyHeader();
};
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
else start();
