-- ============================================================
-- الجنس + الحظر التلقائي لمقدم الخدمة صاحب التقييم المنخفض
-- يُشغَّل مرة وحدة في phpMyAdmin على قاعدة wesal-app_wisal
-- ============================================================

-- 1) خانة الجنس لمقدم الخدمة (المستفيد عنده الخانة من قبل في beneficiary_profiles)
ALTER TABLE `providers`
  ADD COLUMN `gender` ENUM('male','female','unspecified') NOT NULL DEFAULT 'unspecified' AFTER `nationality`;

-- مقدمي الخدمة الحاليين (ريان وسليمان) رجال
UPDATE `providers` SET `gender` = 'male' WHERE `id` IN (4, 5);

-- 2) سبب إيقاف الحساب (عشان نعرض رسالة واضحة لما ينحظر بسبب التقييم)
ALTER TABLE `users`
  ADD COLUMN `deactivation_reason` VARCHAR(50) NULL DEFAULT NULL AFTER `is_active`;

-- 3) الحظر التلقائي:
--    بعد كل تقييم جديد، إذا صار عند مقدم الخدمة تقييمين أو أكثر
--    ومتوسطها أقل من 2 ← يتوقف حسابه (ما يقدر يدخل) وتختفي كل خدماته
DROP TRIGGER IF EXISTS `trg_ratings_auto_ban`;

DELIMITER $$
CREATE TRIGGER `trg_ratings_auto_ban` AFTER INSERT ON `ratings` FOR EACH ROW
BEGIN
  DECLARE v_count INT DEFAULT 0;
  DECLARE v_avg DECIMAL(4,2) DEFAULT 0;

  IF NEW.provider_id IS NOT NULL THEN
    SELECT COUNT(*), COALESCE(AVG(rating), 0)
      INTO v_count, v_avg
      FROM ratings
     WHERE provider_id = NEW.provider_id AND is_visible = 1;

    IF v_count >= 2 AND v_avg < 2 THEN
      UPDATE users u
        JOIN providers p ON p.user_id = u.id
         SET u.is_active = 0, u.deactivation_reason = 'low_rating'
       WHERE p.id = NEW.provider_id;

      UPDATE services SET is_active = 0 WHERE provider_id = NEW.provider_id;
    END IF;
  END IF;
END$$
DELIMITER ;
