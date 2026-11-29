import type { Gender } from '@/types';

/**
 * الصورة الافتراضية للمستخدم حسب الجنس.
 * إذا كان للمستخدم صورة محفوظة في قاعدة البيانات نعرضها،
 * وإذا ما له صورة نعرض صورة رجل أو امرأة حسب الجنس.
 */
export const GENDER_AVATARS: Record<Gender, string> = {
  male: '/avatars/male.svg',
  female: '/avatars/female.svg',
  unspecified: '/avatars/user.svg',
};

export function defaultAvatar(gender?: string | null): string {
  if (gender === 'male' || gender === 'female') return GENDER_AVATARS[gender];
  return GENDER_AVATARS.unspecified;
}

export function avatarFor(avatar?: string | null, gender?: string | null): string {
  return avatar && avatar.trim() !== '' ? avatar : defaultAvatar(gender);
}

export const GENDER_LABELS: Record<Gender, string> = {
  male: 'ذكر',
  female: 'أنثى',
  unspecified: 'غير محدد',
};
