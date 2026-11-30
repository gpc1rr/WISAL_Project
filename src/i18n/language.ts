import { EN, EN_PATTERNS } from './en';

/**
 * لغة العرض في الموقع (العربية أو الإنجليزية).
 * الاختيار ينحفظ في المتصفح، وعند التبديل تُعاد تحميل الصفحة.
 * الترجمة تتم على النصوص الظاهرة في الصفحة باستخدام قاموس en.ts،
 * فما نحتاج نعدّل كل صفحة لحالها.
 */
export type Lang = 'ar' | 'en';

const STORAGE_KEY = 'wisal_lang';

export function getLang(): Lang {
  try {
    return localStorage.getItem(STORAGE_KEY) === 'en' ? 'en' : 'ar';
  } catch {
    return 'ar';
  }
}

export function setLang(lang: Lang): void {
  try {
    localStorage.setItem(STORAGE_KEY, lang);
  } catch {
    /* تجاهل */
  }
  window.location.reload();
}

/** اللغة المستخدمة لتنسيق التواريخ والأرقام */
export function dateLocale(): string {
  return getLang() === 'en' ? 'en-GB' : 'ar-SA';
}

const ARABIC = /[؀-ۿ]/;

/** يترجم نص واحد للإنجليزية (إذا ما لقى ترجمة يرجعه زي ما هو) */
export function translateText(input: string): string {
  if (!ARABIC.test(input)) return input;
  const lead = input.match(/^\s*/)?.[0] ?? '';
  const trail = input.match(/\s*$/)?.[0] ?? '';
  const text = input.trim().replace(/\s+/g, ' ');
  const out = translateCore(text);
  return out === null ? input : lead + out + trail;
}

function translateCore(text: string): string | null {
  if (EN[text] !== undefined) return EN[text];

  for (const [re, rep] of EN_PATTERNS) {
    const m = text.match(re);
    if (m) {
      // الأجزاء المتغيرة (مثل اسم مقدم الخدمة) نترجمها إذا لها ترجمة
      return rep.replace(/\$(\d)/g, (_, i: string) => {
        const part = m[Number(i)] ?? '';
        return EN[part] ?? part;
      });
    }
  }

  // نص وبعده عدد بين قوسين، مثل: "مؤكد (3)"
  const count = text.match(/^(.*?)\s*\((\d+)\)$/);
  if (count && EN[count[1]] !== undefined) return `${EN[count[1]]} (${count[2]})`;

  // سعر ووحدة، مثل: "150 ريال / جولة"
  const price = text.match(/^([\d.,]+)\s+(ريال.*)$/);
  if (price) {
    const unit = translateCore(price[2]);
    if (unit !== null) return `${price[1]} ${unit}`;
  }
  const unit = text.match(/^ريال\s*\/\s*(.+)$/);
  if (unit) {
    const rest = translateCore(unit[1].trim());
    if (rest !== null) return `SAR / ${rest}`;
  }

  // قائمة مفصولة بفواصل عربية
  if (text.includes('،')) {
    const parts = text.split('،').map(p => p.trim()).filter(Boolean);
    const done = parts.map(p => translateCore(p));
    if (done.every(p => p !== null)) return done.join(', ');
  }
  return null;
}

const ATTRS = ['placeholder', 'title', 'aria-label', 'alt'];
const SKIP = new Set(['SCRIPT', 'STYLE', 'TEXTAREA', 'CODE', 'PRE']);

function shouldSkip(el: Element | null): boolean {
  while (el) {
    if (SKIP.has(el.tagName) || el.hasAttribute('data-no-translate')) return true;
    el = el.parentElement;
  }
  return false;
}

function translateNode(node: Node): void {
  if (node.nodeType === Node.TEXT_NODE) {
    const parent = node.parentElement;
    if (!parent || shouldSkip(parent)) return;
    const value = node.nodeValue ?? '';
    const next = translateText(value);
    if (next !== value) node.nodeValue = next;
    return;
  }
  if (node.nodeType !== Node.ELEMENT_NODE) return;
  const el = node as Element;
  if (shouldSkip(el)) return;
  for (const attr of ATTRS) {
    const v = el.getAttribute(attr);
    if (v && ARABIC.test(v)) {
      const t = translateText(v);
      if (t !== v) el.setAttribute(attr, t);
    }
  }
  el.childNodes.forEach(translateNode);
}

/** يشغّل الترجمة التلقائية إذا اللغة إنجليزي (يُستدعى مرة وحدة عند بداية الموقع) */
export function initLanguage(): void {
  const lang = getLang();
  const html = document.documentElement;
  html.lang = lang;
  html.dir = lang === 'en' ? 'ltr' : 'rtl';
  if (lang !== 'en') return;

  document.title = 'WISAL | Connecting you to services at the Grand Mosque of Makkah';

  // نترجم الرسائل المنبثقة (confirm / alert) كمان
  const nativeConfirm = window.confirm.bind(window);
  window.confirm = (msg?: string) => nativeConfirm(msg ? translateText(String(msg)) : msg);
  const nativeAlert = window.alert.bind(window);
  window.alert = (msg?: unknown) => nativeAlert(typeof msg === 'string' ? translateText(msg) : msg);

  const start = () => {
    translateNode(document.body);
    new MutationObserver(records => {
      for (const r of records) {
        if (r.type === 'characterData') translateNode(r.target);
        else if (r.type === 'attributes') translateNode(r.target);
        else r.addedNodes.forEach(translateNode);
      }
    }).observe(document.body, {
      subtree: true,
      childList: true,
      characterData: true,
      attributes: true,
      attributeFilter: ATTRS,
    });
  };
  if (document.body) start();
  else document.addEventListener('DOMContentLoaded', start);
}
