import { ChatMessage } from '@/types';
import { apiRequest, apiUpload, API_URL } from '../api/client';

/**
 * المحادثة بين المستفيد ومقدم الخدمة داخل الحجز.
 * الرسائل محفوظة في قاعدة البيانات (جدول booking_messages)،
 * فتظهر نفس المحادثة في الموقع والتطبيق.
 */

export interface ChatThread {
  messages: ChatMessage[];
  canSend: boolean;
}

export const messageRepository = {
  /**
   * جلب رسائل الحجز.
   * afterId: لو أرسلناه، يرجّع الخادم الرسائل الأحدث منه فقط.
   */
  list: (bookingId: string, afterId?: string): Promise<ChatThread> => {
    const query = afterId ? `?after=${encodeURIComponent(afterId)}` : '';
    return apiRequest<ChatThread>(`/api/bookings/${bookingId}/messages${query}`);
  },

  send: (bookingId: string, body: string): Promise<ChatMessage> => {
    return apiRequest<ChatMessage>(
      `/api/bookings/${bookingId}/messages`,
      'POST',
      { body }
    );
  },

  /** إرسال صورة (مثل إيصال التحويل) مع نص اختياري */
  sendImage: (bookingId: string, image: Blob, body = ''): Promise<ChatMessage> => {
    const form = new FormData();
    form.append('image', image, 'image.jpg');
    form.append('body', body);
    return apiUpload<ChatMessage>(`/api/bookings/${bookingId}/messages`, form);
  },

  /** رابط الصورة الكامل (الصورة ما تنفتح إلا لطرفي الحجز) */
  imageSrc: (imageUrl: string): string => `${API_URL}${imageUrl}`,
};
