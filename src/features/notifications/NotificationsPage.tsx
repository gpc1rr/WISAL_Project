import React, { useEffect, useRef } from 'react';
import { Link } from 'react-router-dom';
import { Bell, CalendarCheck, MessageCircle, Star, Info } from 'lucide-react';
import { DashboardLayout } from '@/components/layout/DashboardLayout';
import { EmptyState } from '@/components/shared/EmptyState';
import { useNotifications } from '@/hooks/useNotifications';
import { dateLocale } from '@/i18n/language';

function formatWhen(value: string): string {
  const d = new Date(value.replace(' ', 'T'));
  if (Number.isNaN(d.getTime())) return value;
  return d.toLocaleString(dateLocale(), { day: 'numeric', month: 'short', hour: 'numeric', minute: '2-digit' });
}

const ICONS: Record<string, React.ElementType> = {
  booking: CalendarCheck,
  message: MessageCircle,
  rating: Star,
};

/** صفحة الإشعارات (للمستفيد ومقدم الخدمة) */
export const NotificationsPage: React.FC<{ role: 'beneficiary' | 'provider' }> = ({ role }) => {
  const { items, loading, markAllRead } = useNotifications();
  const marked = useRef(false);

  // أول ما تنفتح الصفحة وتوصل الإشعارات، نعلّمها كمقروءة
  useEffect(() => {
    if (!loading && !marked.current && items.some(n => !n.isRead)) {
      marked.current = true;
      const t = window.setTimeout(markAllRead, 1500);
      return () => window.clearTimeout(t);
    }
  }, [loading, items, markAllRead]);

  const bookingsPath = role === 'provider' ? '/provider/bookings' : '/beneficiary/bookings';

  return (
    <DashboardLayout
      role={role}
      title="الإشعارات"
      subtitle="آخر التحديثات على حجوزاتك وتقييماتك ورسائلك."
    >
      {loading ? (
        <div className="space-y-3">
          {[0, 1, 2].map(i => (
            <div key={i} className="h-20 rounded-2xl bg-white border border-[#E3E8E5] animate-pulse" />
          ))}
        </div>
      ) : items.length === 0 ? (
        <EmptyState
          icon={<Bell className="w-8 h-8" />}
          title="لا توجد إشعارات حالياً"
          description="ستظهر هنا إشعارات الحجوزات الجديدة وتغيّر حالتها والتقييمات."
        />
      ) : (
        <div className="space-y-3">
          {items.map(n => {
            const Icon = ICONS[n.type] || Info;
            return (
              <div
                key={n.id}
                className={`flex items-start gap-4 p-4 sm:p-5 rounded-2xl border transition-colors ${
                  n.isRead ? 'bg-white border-[#E3E8E5]' : 'bg-emerald-50/70 border-emerald-200'
                }`}
              >
                <div
                  className={`w-11 h-11 shrink-0 rounded-xl flex items-center justify-center ${
                    n.isRead ? 'bg-stone-100 text-charcoal-500' : 'bg-emerald-700 text-gold-300'
                  }`}
                >
                  <Icon className="w-5 h-5" />
                </div>
                <div className="flex-1 min-w-0">
                  <div className="flex flex-wrap items-center gap-2">
                    <h3 className="text-sm sm:text-base font-bold text-charcoal-900">{n.title}</h3>
                    {!n.isRead && (
                      <span className="text-[10px] font-bold text-white bg-rose-600 px-2 py-0.5 rounded-full">جديد</span>
                    )}
                  </div>
                  <p className="text-xs sm:text-sm text-charcoal-600 mt-1 break-words">{n.body}</p>
                  <div className="flex flex-wrap items-center gap-3 mt-2">
                    <span className="text-[11px] text-charcoal-400">{formatWhen(n.createdAt)}</span>
                    {n.bookingId && (
                      <Link to={bookingsPath} className="text-[11px] font-bold text-emerald-700 hover:underline">
                        عرض الحجز
                      </Link>
                    )}
                  </div>
                </div>
              </div>
            );
          })}
        </div>
      )}
    </DashboardLayout>
  );
};
