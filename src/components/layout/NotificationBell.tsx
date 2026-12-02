import React from 'react';
import { Link } from 'react-router-dom';
import { Bell } from 'lucide-react';
import { useAuth } from '@/hooks/useAuth';
import { useNotifications } from '@/hooks/useNotifications';

/** جرس الإشعارات مع رقم أحمر بعدد الإشعارات الجديدة */
export const NotificationBell: React.FC<{ className?: string }> = ({ className = '' }) => {
  const { user } = useAuth();
  const { unreadCount } = useNotifications();
  if (!user) return null;

  const path = user.role === 'provider' ? '/provider/notifications' : '/beneficiary/notifications';

  return (
    <Link
      to={path}
      aria-label="الإشعارات"
      title="الإشعارات"
      className={`relative inline-flex items-center justify-center w-10 h-10 rounded-xl border border-[#D0DBD5] bg-white text-emerald-800 hover:bg-emerald-50 hover:border-emerald-600/40 transition-colors ${className}`}
    >
      <Bell className="w-5 h-5" />
      {unreadCount > 0 && (
        <span
          data-no-translate
          className="absolute -top-1.5 -left-1.5 min-w-[20px] h-5 px-1 rounded-full bg-rose-600 text-white text-[11px] font-bold leading-5 text-center shadow-sm"
        >
          {unreadCount > 99 ? '99+' : unreadCount}
        </span>
      )}
    </Link>
  );
};
