-- ============================================================
-- بيانات التحويل البنكي لمقدم الخدمة
-- تُشغَّل مرة وحدة في phpMyAdmin على قاعدة wesal-app_wisal
-- ============================================================
USE `wesal-app_wisal`;

ALTER TABLE `providers`
  ADD COLUMN `bank_name` VARCHAR(100) NULL DEFAULT NULL,
  ADD COLUMN `iban` VARCHAR(34) NULL DEFAULT NULL,
  ADD COLUMN `account_holder` VARCHAR(150) NULL DEFAULT NULL;
