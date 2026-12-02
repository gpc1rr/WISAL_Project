import { apiRequest } from '@/data/api/client';

/** إشعار من الخادم (GET /api/notifications) */
export interface AppNotification {
  id: string;
  bookingId: string | null;
  title: string;
  body: string;
  type: string;
  isRead: boolean;
  createdAt: string;
}

const isDemo = import.meta.env.VITE_AUTH_MODE === 'demo';

export const notificationRepository = {
  async list(): Promise<AppNotification[]> {
    if (isDemo) return [];
    return apiRequest<AppNotification[]>('/api/notifications');
  },

  async markAllRead(): Promise<void> {
    if (isDemo) return;
    await apiRequest('/api/notifications/read', 'POST', {});
  },
};
