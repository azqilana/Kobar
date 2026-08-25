/*!
 * kobar-dom v0.1.0
 * DOM DSL ringan — el, build, observer
 * https://github.com/azqilana/kobar
 * GPL-V3 © azqilana
 */

(function (global, factory) {
  // UMD — support script tag, CommonJS, ESM
  if (typeof module !== 'undefined' && module.exports) {
    // CommonJS (require)
    module.exports = factory();
    // Untuk interop ESM: module.exports.default = module.exports
    module.exports.default = module.exports;
  } else if (typeof define === 'function' && define.amd) {
    // AMD
    define([], factory);
  } else {
    // Browser global — <script src="kobar-dom.js">
    global.Kobar = factory();
  }
})(typeof globalThis !== 'undefined' ? globalThis : typeof window !== 'undefined' ? window : this, function () {
  'use strict';

  // ============================================================
  // UTILS
  // ============================================================

  const _obsConfig = { childList: true, subtree: true };

  const isCamelCase = (str) => /^[a-zA-Z0-9]+$/.test(str) && !/[-_\s]/.test(str);

  const toKebab = (str) =>
    str.split(/(?=[A-Z])/).map((w) => w.toLowerCase()).join('-');

  const parseKey = (prefix, key) => {
    const raw = key.slice(prefix.length);
    return raw.charAt(0).toLowerCase() + raw.slice(1);
  };

  const splitByMarker = (str, marker) => {
    const idx = str.indexOf(marker);
    if (idx === -1) return { name: str, value: null };
    return { name: str.slice(0, idx), value: str.slice(idx + marker.length) };
  };

  const convertValue = (value) => {
    if (!value) return value;
    if (/pct$/i.test(value)) return value.replace(/pct$/i, '%');
    return value.charAt(0).toLowerCase() + value.slice(1);
  };

  const requireArg = (value, key) => {
    if (value === undefined || value === null || value === '')
      throw new Error(`[kobar] Argumen wajib tidak dikirim pada "${key}"`);
  };

  const unknownMethod = (key) => {
    throw new Error(`[kobar] Method "${key}" tidak dikenali`);
  };

  const parseText = (rawValue) =>
    rawValue.split(/(?=[A-Z])/).join(' ').trim();

  // ============================================================
  // theElement — querySelector wrapper
  // ============================================================

  const _typeMap = {
    all: (s) => document.querySelectorAll(s),
    id: (s) => document.getElementById(s),
    class: (s) => document.getElementsByClassName(s),
    tag: (s) => document.getElementsByTagName(s),
    name: (s) => document.getElementsByName(s),
  };

  function theElement(selector) {
    if (!selector) return null;
    if (!selector.includes(':')) return document.querySelector(selector);
    const [type, ...rest] = selector.split(':');
    const sel = rest.join(':');
    const fn = _typeMap[type.toLowerCase()];
    if (!fn) throw new Error(`[kobar] Prefix "${type}" tidak dikenal. Gunakan: ${Object.keys(_typeMap).join(', ')}`);
    return fn(sel);
  }

  // ============================================================
  // createProxy — DSL proxy untuk getEl
  // ============================================================

  function createProxy(target) {
    const handler = {
      get(target, key) {
        if (typeof key !== 'string') return undefined;

        if (key in target)
          return typeof target[key] === 'function'
            ? (...args) => {
                const result = target[key].bind(target)(...args);
                return result === target ? proxy : result;
              }
            : target[key];

        if (!isCamelCase(key)) throw new Error(`[kobar] "${key}" harus camelCase.`);

        const chain = (fn) => (...args) => { fn(...args); return proxy; };

        // — onThe —
        if (key.startsWith('onThe')) {
          const raw = parseKey('onThe', key);
          if (!['class', 'attr', 'style', 'data', 'text', 'html'].some((p) => raw.startsWith(p)))
            return (fn) => { requireArg(fn, key); return target.onTheEvents(raw, fn); };
          if (raw.startsWith('class'))
            return chain(() => target.onClass(toKebab(parseKey('class', raw))));
          if (raw.startsWith('attr')) {
            const rest = parseKey('attr', raw);
            const m = rest.match(/its/i);
            if (m) {
              const { name, value } = splitByMarker(rest, m[0]);
              return chain(() => target.onAttr(name, value ?? ''));
            }
            return (value) => { requireArg(value, key); return target.onAttr(rest, value); };
          }
          if (raw.startsWith('style')) {
            const rest = parseKey('style', raw);
            const m = rest.match(/its/i);
            if (m) {
              const { name, value } = splitByMarker(rest, m[0]);
              return chain(() => target.onStyle(toKebab(name), convertValue(value)));
            }
            unknownMethod(key);
          }
          if (raw.startsWith('data')) {
            const rest = parseKey('data', raw);
            const m = rest.match(/its/i);
            if (m) {
              const { name, value } = splitByMarker(rest, m[0]);
              return chain(() => target.setData(toKebab(name), value));
            }
            unknownMethod(key);
          }
          if (raw.startsWith('text')) {
            const rawValue = raw.slice('text'.length);
            if (rawValue) return chain(() => target.setText(parseText(rawValue)));
            return (value) => { requireArg(value, key); return target.setText(value); };
          }
          if (raw === 'html')
            return (value) => { requireArg(value, key); return target.setHtml(value); };
          unknownMethod(key);
        }

        // — offThe —
        if (key.startsWith('offThe')) {
          const raw = parseKey('offThe', key);
          if (raw.startsWith('class')) return chain(() => target.offClass(toKebab(parseKey('class', raw))));
          if (raw.startsWith('attr')) return chain(() => target.offAttr(parseKey('attr', raw)));
          if (raw.startsWith('style')) return chain(() => target.offStyle(toKebab(parseKey('style', raw))));
          if (raw.startsWith('data')) return chain(() => target.removeData(toKebab(parseKey('data', raw))));
          if (raw.startsWith('text')) return chain(() => target.setText(''));
          return (fn) => { requireArg(fn, key); return target.offTheEvents(raw, fn); };
        }

        // — toggleThe —
        if (key.startsWith('toggleThe')) {
          const raw = parseKey('toggleThe', key);
          if (raw.startsWith('class')) {
            const rest = parseKey('class', raw);
            const withMatch = rest.match(/With([A-Z][a-zA-Z]*)/);
            if (withMatch) {
              const classA = toKebab(rest.slice(0, rest.indexOf('With')));
              const classB = toKebab(withMatch[1]);
              return chain(() => {
                if (target.checkClass(classA)) { target.offClass(classA); target.onClass(classB); }
                else { target.offClass(classB); target.onClass(classA); }
              });
            }
            return chain(() => target.toggleClass(toKebab(rest)));
          }
          if (raw.startsWith('style')) {
            const rest = parseKey('style', raw);
            const m = rest.match(/Its([A-Z][a-zA-Z]*)With([A-Z][a-zA-Z]*)/);
            if (m) {
              const prop = toKebab(rest.slice(0, rest.search(/Its/i)));
              const valA = convertValue(m[1]), valB = convertValue(m[2]);
              return chain(() => target.onStyle(prop, target.getStyle(prop) === valA ? valB : valA));
            }
            unknownMethod(key);
          }
          if (raw.startsWith('attr')) {
            const rest = parseKey('attr', raw);
            const m = rest.match(/Its([A-Z][a-zA-Z]*)With([A-Z][a-zA-Z]*)/);
            if (m) {
              const name = rest.slice(0, rest.search(/Its/i));
              const valA = m[1].charAt(0).toLowerCase() + m[1].slice(1);
              const valB = m[2].charAt(0).toLowerCase() + m[2].slice(1);
              return chain(() => target.onAttr(name, target.getAttr(name) === valA ? valB : valA));
            }
            unknownMethod(key);
          }
          if (raw.startsWith('data')) {
            const rest = parseKey('data', raw);
            const m = rest.match(/Its([A-Z][a-zA-Z]*)With([A-Z][a-zA-Z]*)/);
            if (m) {
              const name = toKebab(rest.slice(0, rest.search(/Its/i)));
              const valA = m[1].charAt(0).toLowerCase() + m[1].slice(1);
              const valB = m[2].charAt(0).toLowerCase() + m[2].slice(1);
              return chain(() => target.setData(name, target.getData(name) === valA ? valB : valA));
            }
            unknownMethod(key);
          }
          if (raw.startsWith('text')) {
            const rest = raw.slice('text'.length);
            const m = rest.match(/^([A-Z][a-zA-Z]*)With([A-Z][a-zA-Z]*)$/);
            if (m) {
              const textA = parseText(m[1]), textB = parseText(m[2]);
              return chain(() => target.setText(target.getText() === textA ? textB : textA));
            }
            unknownMethod(key);
          }
          unknownMethod(key);
        }

        // — changeThe —
        if (key.startsWith('changeThe')) {
          const raw = parseKey('changeThe', key);
          if (raw.startsWith('text')) {
            const rawValue = raw.slice('text'.length);
            if (rawValue) return chain(() => target.setText(parseText(rawValue)));
            return (value) => { requireArg(value, key); return target.setText(value); };
          }
          if (raw.startsWith('html'))
            return (value) => { requireArg(value, key); return target.setHtml(value); };
          if (raw.startsWith('class')) {
            const rest = parseKey('class', raw);
            const m = rest.match(/To([A-Z][a-zA-Z]*)$/);
            if (m) return chain(() => target.replaceClass(toKebab(rest.slice(0, rest.lastIndexOf('To'))), toKebab(m[1])));
            unknownMethod(key);
          }
          if (raw.startsWith('style')) {
            const rest = parseKey('style', raw);
            const m = rest.match(/To([A-Z][a-zA-Z]*)$/);
            if (m) return chain(() => target.onStyle(toKebab(rest.slice(0, rest.lastIndexOf('To'))), convertValue(m[1])));
            unknownMethod(key);
          }
          if (raw.startsWith('attr')) {
            const rest = parseKey('attr', raw);
            const m = rest.match(/To([A-Z][a-zA-Z]*)$/);
            if (m) return chain(() => target.onAttr(rest.slice(0, rest.lastIndexOf('To')), m[1].charAt(0).toLowerCase() + m[1].slice(1)));
            unknownMethod(key);
          }
          if (raw.startsWith('data')) {
            const rest = parseKey('data', raw);
            const m = rest.match(/To([A-Z][a-zA-Z]*)$/);
            if (m) return chain(() => target.setData(toKebab(rest.slice(0, rest.lastIndexOf('To'))), m[1].charAt(0).toLowerCase() + m[1].slice(1)));
            unknownMethod(key);
          }
          unknownMethod(key);
        }

        // — checkThe —
        if (key.startsWith('checkThe')) {
          const raw = parseKey('checkThe', key);
          if (raw.startsWith('class')) return () => target.checkClass(toKebab(parseKey('class', raw)));
          if (raw.startsWith('attr')) {
            const rest = parseKey('attr', raw);
            const m = rest.match(/its/i);
            if (m) { const { name, value } = splitByMarker(rest, m[0]); return () => target.getAttr(name) === value; }
            return () => target.checkAttr(rest);
          }
          if (raw.startsWith('style')) {
            const rest = parseKey('style', raw);
            const m = rest.match(/its/i);
            if (m) { const { name, value } = splitByMarker(rest, m[0]); return () => target.getStyle(toKebab(name)) === convertValue(value); }
            return () => !!target.getStyle(toKebab(rest));
          }
          if (raw.startsWith('data')) {
            const rest = parseKey('data', raw);
            const m = rest.match(/its/i);
            if (m) { const { name, value } = splitByMarker(rest, m[0]); return () => target.getData(toKebab(name)) === value; }
            return () => !!target.getData(toKebab(rest));
          }
          if (raw.startsWith('text')) {
            const rawValue = raw.slice('text'.length);
            if (rawValue) return () => target.getText() === parseText(rawValue);
            return (value) => { requireArg(value, key); return target.getText() === value; };
          }
          if (raw === 'html') return (value) => { requireArg(value, key); return target.getHtml() === value; };
          unknownMethod(key);
        }

        // — dom (akses DOM native langsung) —
        if (key.startsWith('dom')) {
          const domRaw = key.slice(3);
          const itsIndex = domRaw.search(/Its[A-Z]/);
          if (itsIndex !== -1) {
            const prop = domRaw.slice(0, itsIndex).charAt(0).toLowerCase() + domRaw.slice(0, itsIndex).slice(1);
            const value = domRaw.slice(itsIndex + 3).charAt(0).toLowerCase() + domRaw.slice(itsIndex + 3).slice(1);
            return () => {
              if (!target.el) throw new Error(`[kobar] Element belum tersedia`);
              if (prop in target.el) { target.el[prop] = value; return proxy; }
              throw new Error(`[kobar] "${prop}" bukan properti DOM yang valid`);
            };
          }
          const methodOrProp = domRaw.charAt(0).toLowerCase() + domRaw.slice(1);
          return (...args) => {
            if (!target.el) throw new Error(`[kobar] Element belum tersedia`);
            if (typeof target.el[methodOrProp] === 'function') {
              const result = target.el[methodOrProp](...args);
              return result ?? proxy;
            }
            if (methodOrProp in target.el) {
              if (args.length > 0) { target.el[methodOrProp] = args[0]; return proxy; }
              return target.el[methodOrProp];
            }
            throw new Error(`[kobar] "${methodOrProp}" bukan method atau properti DOM yang valid`);
          };
        }

        if (/^(selector|el|action|awaitElement)$/.test(key)) return undefined;
        unknownMethod(key);
      },
    };

    const proxy = new Proxy(target, handler);
    return proxy;
  }

  // ============================================================
  // getEl — class utama
  // ============================================================

  class getEl {
    constructor(el, selector) {
      this.el = el;
      this.selector = selector;
      this.action = [];
      this._waitForEl();
      return createProxy(this);
    }

    // Helper — jalankan fn ke semua elemen (handle array dan single)
    _each(fn) {
      if (!this.el) return;
      if (Array.isArray(this.el)) this.el.forEach((el) => fn(el));
      else fn(this.el);
    }

    // Ambil elemen tunggal (first) dari el — untuk getter
    _single() {
      if (!this.el) return null;
      if (Array.isArray(this.el)) return this.el[0] ?? null;
      return this.el;
    }

    _waitForEl() {
      if (this.el) return;
      if (!this.selector) return;
      const obs = new MutationObserver(() => {
        this.el = theElement(this.selector);
        if (this.el) {
          obs.disconnect();
          this.action.forEach((fn) => fn());
          this.action = [];
        }
      });
      obs.observe(document.body, _obsConfig);
    }

    awaitElement(items, callback, persistent = false) {
      const createObs = (fn) => {
        const obs = new MutationObserver(fn);
        obs.observe(document.body, _obsConfig);
        return obs;
      };
      if (items !== undefined) {
        const seen = persistent ? new WeakSet() : null;
        const check = (collection) => {
          const arr = Array.isArray(collection) ? collection : [collection];
          arr.forEach((item, index) => {
            if (seen?.has(item)) return;
            seen?.add(item);
            if (document.contains(item)) {
              callback?.(item, index);
            } else if (!persistent) {
              const obs = createObs(() => {
                if (document.contains(item)) { obs.disconnect(); callback?.(item, index); }
              });
            }
          });
        };
        check(items);
        if (persistent) {
          createObs(() => {
            const fresh = theElement(this.selector);
            if (fresh instanceof NodeList || fresh instanceof HTMLCollection)
              check(Array.from(fresh));
          });
        }
      }
    }

    // — Events —
    onTheEvents(event, action) {
      if (this.el) this._each((el) => el.addEventListener(event, action));
      else this.action.push(() => this._each((el) => el.addEventListener(event, action)));
      return this;
    }
    offTheEvents(event, action) {
      this._each((el) => el.removeEventListener(event, action));
      return this;
    }

    // — Class —
    onClass(nama) {
      if (this.el) this._each((el) => el.classList.add(nama));
      else this.action.push(() => this._each((el) => el.classList.add(nama)));
      return this;
    }
    offClass(nama) {
      if (this.el) this._each((el) => el.classList.remove(nama));
      else this.action.push(() => this._each((el) => el.classList.remove(nama)));
      return this;
    }
    toggleClass(nama) {
      if (this.el) this._each((el) => el.classList.toggle(nama));
      else this.action.push(() => this._each((el) => el.classList.toggle(nama)));
      return this;
    }
    replaceClass(oldNama, newNama) {
      if (this.el) this._each((el) => el.classList.replace(oldNama, newNama));
      else this.action.push(() => this._each((el) => el.classList.replace(oldNama, newNama)));
      return this;
    }
    // FIX: pakai _single() bukan langsung this.el — aman untuk array
    checkClass(nama) {
      const el = this._single();
      return el ? el.classList.contains(nama) : false;
    }

    // — Style —
    onStyle(property, value) {
      if (this.el) this._each((el) => el.style.setProperty(property, value.toLowerCase()));
      else this.action.push(() => this._each((el) => el.style.setProperty(property, value.toLowerCase())));
      return this;
    }
    offStyle(property) {
      if (this.el) this._each((el) => el.style.removeProperty(property));
      else this.action.push(() => this._each((el) => el.style.removeProperty(property)));
      return this;
    }
    getStyle(property) {
      const el = this._single();
      return el ? el.style.getPropertyValue(property) : null;
    }

    // — Content —
    setText(value) {
      if (this.el) this._each((el) => (el.textContent = value));
      else this.action.push(() => this._each((el) => (el.textContent = value)));
      return this;
    }
    getText() {
      const el = this._single();
      return el ? el.textContent : null;
    }
    setHtml(value) {
      if (this.el) this._each((el) => (el.innerHTML = value));
      else this.action.push(() => this._each((el) => (el.innerHTML = value)));
      return this;
    }
    getHtml() {
      const el = this._single();
      return el ? el.innerHTML : null;
    }

    // — Attr —
    onAttr(nama, value) {
      if (this.el) this._each((el) => el.setAttribute(nama, value));
      else this.action.push(() => this._each((el) => el.setAttribute(nama, value)));
      return this;
    }
    offAttr(nama) {
      if (this.el) this._each((el) => el.removeAttribute(nama));
      else this.action.push(() => this._each((el) => el.removeAttribute(nama)));
      return this;
    }
    getAttr(nama) {
      const el = this._single();
      return el ? el.getAttribute(nama) : null;
    }
    checkAttr(nama) {
      const el = this._single();
      return el ? el.hasAttribute(nama) : false;
    }

    // — Data —
    setData(key, value) {
      if (this.el) this._each((el) => el.setAttribute(`data-${key}`, value));
      else this.action.push(() => this._each((el) => el.setAttribute(`data-${key}`, value)));
      return this;
    }
    getData(key) {
      const el = this._single();
      return el ? el.getAttribute(`data-${key}`) : null;
    }
    removeData(key) {
      if (this.el) this._each((el) => el.removeAttribute(`data-${key}`));
      else this.action.push(() => this._each((el) => el.removeAttribute(`data-${key}`)));
      return this;
    }

    // — Each —
    onTheEach(callback) {
      const run = () => {
        const isElement = this.el instanceof Element;
        const items = isElement ? [this.el] : Array.from(this.el);
        this.awaitElement(items, (el, index) => callback(new getEl(el, null), index), !isElement);
      };
      if (this.el) run();
      else this.action.push(() => run());
      return this;
    }

    // — Traversal —
    goToParent() { return this.el ? new getEl(this._single().parentElement, null) : this; }
    goToNext() { return this.el ? new getEl(this._single().nextElementSibling, null) : this; }
    goToPrev() { return this.el ? new getEl(this._single().previousElementSibling, null) : this; }
    goToFirstChild() { return this.el ? new getEl(this._single().firstElementChild, null) : this; }
    goToLastChild() { return this.el ? new getEl(this._single().lastElementChild, null) : this; }
    goToClosest(selector) { return this.el ? new getEl(this._single().closest(selector), null) : this; }
    goToChildren(index) {
      const el = this._single();
      if (!el) return new getEl(index !== undefined ? null : [], null);
      const col = Array.from(el.children);
      if (index !== undefined) return new getEl(col[index] ?? null, null);
      return new getEl(col, null);
    }
    goToSiblings(index) {
      const el = this._single();
      if (!el || !el.parentElement) return new getEl(index !== undefined ? null : [], null);
      const col = Array.from(el.parentElement.children).filter((c) => c !== el);
      if (index !== undefined) return new getEl(col[index] ?? null, null);
      return new getEl(col, null);
    }

    // — Insertion —
    putInside(nodeOrString) {
      const run = () => {
        const el = this._single();
        if (!el) return;
        if (typeof nodeOrString === 'string') el.insertAdjacentHTML('beforeend', nodeOrString);
        else el.appendChild(nodeOrString);
      };
      this.el ? run() : this.action.push(run);
      return this;
    }
    putInsideFirst(nodeOrString) {
      const run = () => {
        const el = this._single();
        if (!el) return;
        if (typeof nodeOrString === 'string') el.insertAdjacentHTML('afterbegin', nodeOrString);
        else el.prepend(nodeOrString);
      };
      this.el ? run() : this.action.push(run);
      return this;
    }
    putBefore(nodeOrString) {
      const run = () => {
        const el = this._single();
        if (!el) return;
        if (typeof nodeOrString === 'string') el.insertAdjacentHTML('beforebegin', nodeOrString);
        else el.before(nodeOrString);
      };
      this.el ? run() : this.action.push(run);
      return this;
    }
    putAfter(nodeOrString) {
      const run = () => {
        const el = this._single();
        if (!el) return;
        if (typeof nodeOrString === 'string') el.insertAdjacentHTML('afterend', nodeOrString);
        else el.after(nodeOrString);
      };
      this.el ? run() : this.action.push(run);
      return this;
    }
    takeOut() {
      const run = () => this._single()?.remove();
      this.el ? run() : this.action.push(run);
      return this;
    }
    swapWith(nodeOrString) {
      const run = () => {
        const el = this._single();
        if (!el) return;
        if (typeof nodeOrString === 'string') el.outerHTML = nodeOrString;
        else el.replaceWith(nodeOrString);
      };
      this.el ? run() : this.action.push(run);
      return this;
    }

    // — Form & Input —
    getValue() { return this._single()?.value ?? null; }
    setValue(val) {
      const run = () => { const el = this._single(); if (el) el.value = val; };
      this.el ? run() : this.action.push(run);
      return this;
    }
    clearValue() { return this.setValue(''); }
    focusIt() {
      const run = () => this._single()?.focus();
      this.el ? run() : this.action.push(run);
      return this;
    }
    blurIt() {
      const run = () => this._single()?.blur();
      this.el ? run() : this.action.push(run);
      return this;
    }
    checkIfEmpty() {
      const el = this._single();
      if (!el) return true;
      if ('value' in el) return el.value.trim() === '';
      return el.textContent.trim() === '';
    }
    serializeIt() {
      const el = this._single();
      if (!el) return {};
      const result = {};
      el.querySelectorAll('[name]').forEach((input) => {
        const { name, type, value, checked } = input;
        if (!name) return;
        if (type === 'checkbox') result[name] = checked;
        else if (type === 'radio') { if (checked) result[name] = value; }
        else result[name] = value;
      });
      return result;
    }

    // — Scroll —
    scrollTo(options = { behavior: 'smooth', block: 'start' }) {
      const run = () => this._single()?.scrollIntoView(options);
      this.el ? run() : this.action.push(run);
      return this;
    }
    scrollUp() {
      const run = () => { const el = this._single(); if (el) el.scrollTop = 0; };
      this.el ? run() : this.action.push(run);
      return this;
    }
    scrollDown() {
      const run = () => { const el = this._single(); if (el) el.scrollTop = el.scrollHeight; };
      this.el ? run() : this.action.push(run);
      return this;
    }
    getScrollTop() { return this._single()?.scrollTop ?? 0; }

    // — Animasi & Visibility —
    showIt(display = '') {
      const run = () => { const el = this._single(); if (el) el.style.display = display; };
      this.el ? run() : this.action.push(run);
      return this;
    }
    hideIt() {
      const run = () => { const el = this._single(); if (el) el.style.display = 'none'; };
      this.el ? run() : this.action.push(run);
      return this;
    }
    fadeIn(duration = 300) {
      const run = () => {
        const el = this._single();
        if (!el) return;
        el.style.opacity = '0';
        el.style.display = '';
        el.style.transition = `opacity ${duration}ms`;
        requestAnimationFrame(() => { el.style.opacity = '1'; });
      };
      this.el ? run() : this.action.push(run);
      return this;
    }
    fadeOut(duration = 300) {
      const run = () => {
        const el = this._single();
        if (!el) return;
        el.style.transition = `opacity ${duration}ms`;
        el.style.opacity = '0';
        setTimeout(() => { if (el) el.style.display = 'none'; }, duration);
      };
      this.el ? run() : this.action.push(run);
      return this;
    }
    checkIfVisible() {
      const el = this._single();
      if (!el) return false;
      const style = getComputedStyle(el);
      return style.display !== 'none' && style.visibility !== 'hidden' && style.opacity !== '0';
    }

    // — Ukuran & Posisi —
    getSize() {
      const el = this._single();
      if (!el) return { width: 0, height: 0 };
      const { width, height } = el.getBoundingClientRect();
      return { width, height };
    }
    getPosition() {
      const el = this._single();
      if (!el) return { top: 0, left: 0, right: 0, bottom: 0 };
      const { top, left, right, bottom } = el.getBoundingClientRect();
      return { top, left, right, bottom };
    }
    getRect() { return this._single()?.getBoundingClientRect() ?? null; }

    // — Clone & Clipboard —
    cloneIt(deep = true) {
      const el = this._single();
      return el ? new getEl(el.cloneNode(deep), null) : this;
    }
    copyTextToClipboard() {
      const el = this._single();
      if (!el) return this;
      const text = 'value' in el ? el.value : el.textContent;
      navigator.clipboard?.writeText(text).catch(console.error);
      return this;
    }

    // — Utilitas —
    getTag() { return this._single()?.tagName.toLowerCase() ?? null; }
    matches(selector) { return this._single()?.matches(selector) ?? false; }
    getRaw() { return this._single(); }
    checkIfExists() { return !!this._single(); }
  }

  // ============================================================
  // injectData
  // ============================================================

  function injectData(htmlString, data) {
    const doc = new DOMParser().parseFromString(htmlString, 'text/html');
    doc.querySelectorAll('*').forEach((el) => {
      for (const attr of [...el.attributes]) {
        if (attr.name.startsWith('this-data-')) {
          const attrName = attr.name.slice('this-data-'.length);
          const key = attr.value;
          if (key in data) el.setAttribute(attrName, data[key]);
          el.removeAttribute(attr.name);
        }
      }
    });
    doc.querySelectorAll('[this-data]').forEach((el) => {
      const key = el.getAttribute('this-data');
      if (!(key in data)) return;
      if (el.tagName.toLowerCase() === 'meta') {
        const temp = document.createElement('template');
        temp.innerHTML = data[key];
        el.replaceWith(temp.content.cloneNode(true));
      } else {
        el.removeAttribute('this-data');
        el.setAttribute(`data-${key}`, data[key]);
      }
    });
    return doc.body.innerHTML;
  }

  // ============================================================
  // build — element builder
  // ============================================================

  const _selfClosing = new Set(['area','base','br','col','embed','hr','img','input','link','meta','param','source','track','wbr']);

  class El {
    constructor(input) { this._input = input; this._data = {}; }
    data(obj) { this._data = obj; return this; }
    _buildEl(obj) {
      const { tag = 'div', class: cls, attr = {}, children } = obj;
      let attrString = cls ? ` class="${cls}"` : '';
      for (const [key, val] of Object.entries(attr)) attrString += ` ${key}="${val}"`;
      if (_selfClosing.has(tag)) return `<${tag}${attrString} />`;
      let inner = '';
      if (Array.isArray(children)) inner = children.map((c) => this._buildEl(c)).join('');
      else if (children !== undefined) inner = String(children);
      const html = `<${tag}${attrString}>${inner}</${tag}>`;
      return Object.keys(this._data).length > 0 ? injectData(html, this._data) : html;
    }
    _toHtmlString() {
      return Array.isArray(this._input)
        ? this._input.map((obj) => this._buildEl(obj)).join('')
        : this._buildEl(this._input);
    }
    done() {
      const string = this._toHtmlString();
      const template = document.createElement('template');
      template.innerHTML = string;
      return { string, node: template.content.cloneNode(true) };
    }
  }

  function _parseMethodName(key) {
    const parts = key.slice('build'.length).split('With');
    const tag = parts[0].toLowerCase() || 'div';
    let cls;
    const attr = {};
    for (let i = 1; i < parts.length; i++) {
      const part = parts[i];
      if (part.startsWith('Class') && part.slice(5).startsWith('This'))
        cls = part.slice(9).toLowerCase();
      else if (part.startsWith('Attr') && part.slice(4).startsWith('This')) {
        const afterThis = part.slice(8);
        const itsIndex = afterThis.indexOf('Its');
        if (itsIndex !== -1)
          attr[afterThis.slice(0, itsIndex).toLowerCase()] = afterThis.slice(itsIndex + 3).toLowerCase();
      }
    }
    return { tag, class: cls, attr };
  }

  // ============================================================
  // domProxy — selector via method name
  // ============================================================

  const _prefixMap = {
    ById: 'id',
    Class: 'class',
    Tag: 'tag',
    Name: 'name',
    All: 'all',
  };
  const _prefixKeys = Object.keys(_prefixMap);

  function _parseSelector(key) {
    for (const prefix of _prefixKeys) {
      if (key.startsWith(`getElement${prefix}`)) {
        const raw = key.slice(`getElement${prefix}`.length);
        const name = raw.charAt(0).toLowerCase() + raw.slice(1);
        return `${_prefixMap[prefix]}:${name}`;
      }
    }
    if (key.startsWith('getElement')) {
      const raw = key.slice('getElement'.length);
      return raw.charAt(0).toLowerCase() + raw.slice(1);
    }
    return null;
  }

  const _domProxy = new Proxy({}, {
    get(_, key) {
      if (typeof key !== 'string') return undefined;
      const selector = _parseSelector(key);
      if (!selector) return undefined;
      return () => new getEl(theElement(selector), selector);
    },
  });

  // ============================================================
  // KobarDOM — class utama yang diekspos
  // ============================================================

  class KobarDOM {
    /**
     * Seleksi elemen via CSS selector
     * Kobar.getElement('#btn')
     * Kobar.getElement('#a', '#b', '#c')  — multi selector, return array
     * Kobar.getElement('all:.card')
     */
    getElement(...selectors) {
      if (selectors.length !== 1)
        return selectors.map((s) => new getEl(theElement(s), s));
      return new getEl(theElement(selectors[0]), selectors[0]);
    }
  }

  const _instance = new KobarDOM();

  const KobarProxy = new Proxy(_instance, {
    get(target, key) {
      // Method asli KobarDOM
      if (key in target) {
        const val = target[key];
        return typeof val === 'function' ? val.bind(target) : val;
      }
      // Kobar.getElementByIdMainBtn(), Kobar.getElementClassCard(), Kobar.getElementAllCard()...
      if (typeof key === 'string' && key.startsWith('getElement'))
        return _domProxy[key];
      // Kobar.build({ ... }), Kobar.buildDiv(), Kobar.buildSpanWithClassThis...
      if (typeof key === 'string' && key === 'build')
        return (options = {}) => new El(options);
      if (typeof key === 'string' && key.startsWith('build'))
        return (options = {}) => new El({ ..._parseMethodName(key), ...options });
      return undefined;
    }
  });

  return KobarProxy;
});
