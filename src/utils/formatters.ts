import { dateLocale, getLang } from '@/i18n/language';

export function formatCurrency(amount: number): string {
  if (getLang() === 'en') return `${amount.toLocaleString('en-US')} SAR`;
  return `${amount.toLocaleString('ar-SA')} ر.س`;
}

export function formatDateArabic(dateStr: string): string {
  try {
    const d = new Date(dateStr);
    return d.toLocaleDateString(dateLocale(), {
      weekday: 'long',
      year: 'numeric',
      month: 'long',
      day: 'numeric',
    });
  } catch {
    return dateStr;
  }
}

export function formatShortDate(dateStr: string): string {
  try {
    const d = new Date(dateStr);
    return d.toLocaleDateString(dateLocale(), {
      year: 'numeric',
      month: 'numeric',
      day: 'numeric',
    });
  } catch {
    return dateStr;
  }
}
