<?php
declare(strict_types=1);

namespace Wisal;

use PDO;

/**
 * أداة صيانة مؤقتة (تنحذف بعد الاستخدام):
 * تنقل خدمات ريان الشريف وسليمان الهذلي (provider 4 و 5) لمقدمي الخدمة الجدد حسب المجال.
 * GET /api/maintenance/reassign?token=...          معاينة بدون تغيير
 * GET /api/maintenance/reassign?token=...&apply=1  تنفيذ
 */
final class Maintenance
{
    private const TOKEN = 'CHANGE_ME'; // الرمز الحقيقي محفوظ في نسخة الخادم فقط

    private const PICK = "(SELECT p.id FROM providers p
       WHERE p.id NOT IN (4, 5) AND (
            (c.category_key = 'escort_guidance'    AND (p.service_type LIKE '%مرافق%' OR p.service_type LIKE '%إرشاد%'))
         OR (c.category_key = 'translation'        AND (p.service_type LIKE '%ترجم%' OR p.service_type LIKE '%لغ%'))
         OR (c.category_key = 'elderly_assistance' AND (p.service_type LIKE '%كبار%' OR p.service_type LIKE '%مرافق%'))
         OR (c.category_key = 'mobility_support'   AND (p.service_type LIKE '%تنقل%' OR p.service_type LIKE '%عرب%'))
         OR (c.category_key = 'support_care'       AND (p.service_type LIKE '%مساند%' OR p.service_type LIKE '%دعم%' OR p.service_type LIKE '%رعاي%'))
       ) ORDER BY p.id DESC LIMIT 1)";

    private const FALLBACK = "(SELECT p2.id FROM providers p2 WHERE p2.id NOT IN (4, 5) ORDER BY p2.id DESC LIMIT 1)";

    public static function reassign(): never
    {
        if (!hash_equals(self::TOKEN, (string)($_GET['token'] ?? ''))) {
            Util::fail(404, 'NOT_FOUND', 'Endpoint not found');
        }
        $db = Database::connect();
        $apply = ($_GET['apply'] ?? '') === '1';

        $providers = $db->query('SELECT p.id, u.name, p.service_type FROM providers p JOIN users u ON u.id = p.user_id ORDER BY p.id')
            ->fetchAll(PDO::FETCH_ASSOC);

        // توزيع يدوي: map=5:12,6:11 (رقم الخدمة:رقم مقدم الخدمة)
        $map = [];
        foreach (array_filter(explode(',', (string)($_GET['map'] ?? ''))) as $pair) {
            [$sid, $pid] = array_map('intval', explode(':', $pair) + [1 => 0]);
            if ($sid > 0 && $pid > 0) $map[$sid] = $pid;
        }

        if ($apply) {
            $db->beginTransaction();
            $db->exec("UPDATE services SET category_id = (SELECT id FROM service_categories WHERE category_key = 'elderly_assistance')
                       WHERE id = 12 AND category_id IS NULL");
            if ($map) {
                $exists = $db->prepare('SELECT COUNT(*) FROM providers WHERE id = ?');
                $upd = $db->prepare('UPDATE services SET provider_id = ? WHERE id = ?');
                foreach ($map as $sid => $pid) {
                    $exists->execute([$pid]);
                    if ((int)$exists->fetchColumn() === 1) $upd->execute([$pid, $sid]);
                }
            } else {
                $db->exec('UPDATE services s LEFT JOIN service_categories c ON c.id = s.category_id
                           SET s.provider_id = COALESCE(' . self::PICK . ', ' . self::FALLBACK . ', s.provider_id)
                           WHERE s.provider_id IN (4, 5)');
            }
            $db->commit();
        }

        $rows = $db->query('SELECT s.id, s.service_name, c.category_key, s.provider_id, u.name AS provider,
                   COALESCE(' . self::PICK . ', ' . self::FALLBACK . ') AS proposed_provider_id
                 FROM services s
                 LEFT JOIN service_categories c ON c.id = s.category_id
                 JOIN providers pp ON pp.id = s.provider_id
                 JOIN users u ON u.id = pp.user_id
                 ORDER BY s.id')->fetchAll(PDO::FETCH_ASSOC);

        Util::ok(['applied' => $apply, 'providers' => $providers, 'services' => $rows]);
    }
}
