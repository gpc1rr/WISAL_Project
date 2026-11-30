import React from 'react';
import { Languages } from 'lucide-react';
import { getLang, setLang } from './language';

/** زر تغيير لغة العرض (العربية ⇄ English) */
export const LanguageToggle: React.FC<{ className?: string }> = ({ className = '' }) => {
  const lang = getLang();
  const next = lang === 'en' ? 'ar' : 'en';
  return (
    <button
      type="button"
      data-no-translate
      onClick={() => setLang(next)}
      title={lang === 'en' ? 'تغيير اللغة إلى العربية' : 'Change language to English'}
      className={`inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-[#D0DBD5] bg-white text-xs font-bold text-emerald-800 hover:bg-emerald-50 hover:border-emerald-600/40 transition-colors ${className}`}
    >
      <Languages className="w-4 h-4" />
      <span>{lang === 'en' ? 'العربية' : 'English'}</span>
    </button>
  );
};
