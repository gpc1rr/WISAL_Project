import { useCallback, useEffect, useState } from 'react';
import { useAuth } from '@/hooks/useAuth';
import { AppNotification, notificationRepository } from '@/data/repositories/notificationRepository';

/** حدث نرسله لما تتعلّم الإشعارات كمقروءة، عشان يتحدث رقم الجرس في كل مكان */
export const NOTIFICATIONS_READ_EVENT = 'wisal:notifications-read';

const POLL_MS = 30000;

/** يجيب إشعارات المستخدم ويحدّثها كل 30 ثانية */
export function useNotifications() {
  const { user } = useAuth();
  const [items, setItems] = useState<AppNotification[]>([]);
  const [loading, setLoading] = useState(true);

  const load = useCallback(async () => {
    if (!user) {
      setItems([]);
      setLoading(false);
      return;
    }
    try {
      setItems(await notificationRepository.list());
    } catch {
      /* نتجاهل الخطأ ونحاول في المرة الجاية */
    } finally {
      setLoading(false);
    }
  }, [user]);

  useEffect(() => {
    load();
    const timer = window.setInterval(load, POLL_MS);
    const onRead = () => setItems(prev => prev.map(n => ({ ...n, isRead: true })));
    window.addEventListener(NOTIFICATIONS_READ_EVENT, onRead);
    return () => {
      window.clearInterval(timer);
      window.removeEventListener(NOTIFICATIONS_READ_EVENT, onRead);
    };
  }, [load]);

  const unreadCount = items.filter(n => !n.isRead).length;

  const markAllRead = useCallback(async () => {
    if (!items.some(n => !n.isRead)) return;
    try {
      await notificationRepository.markAllRead();
      window.dispatchEvent(new Event(NOTIFICATIONS_READ_EVENT));
    } catch {
      /* تجاهل */
    }
  }, [items]);

  return { items, loading, unreadCount, reload: load, markAllRead };
}
