-- ============================================================
-- صور المحادثة (مثل إيصال التحويل)
-- تُشغَّل مرة وحدة في phpMyAdmin على قاعدة wesal-app_wisal
-- الصورة نفسها تنحفظ في السيرفر (مجلد storage/chat)، والقاعدة تحفظ اسم الملف فقط
-- ============================================================
USE `wesal-app_wisal`;

ALTER TABLE `booking_messages`
  ADD COLUMN `attachment_path` VARCHAR(64) NULL DEFAULT NULL AFTER `body`,
  ADD COLUMN `attachment_mime` VARCHAR(30) NULL DEFAULT NULL AFTER `attachment_path`;
