<?php
declare(strict_types=1);

namespace Wisal;

use PDO;

/**
 * الخدمات
 * GET    /api/services            كل الخدمات المفعّلة (+ خدمات مقدم الخدمة نفسه حتى لو موقوفة)
 * GET    /api/services/{id}
 * POST   /api/services            إضافة خدمة (مقدم خدمة)
 * PUT    /api/services/{id}       تعديل خدمة (صاحبها فقط)
 * DELETE /api/services/{id}       حذف خدمة (صاحبها فقط، وما عليها حجوزات أو تقييمات)
 */
final class Services
{
    private static function notFound(): never
    {
        Util::fail(404, 'NOT_FOUND', 'الخدمة غير موجودة');
    }

    private static function baseQuery(): string
    {
        return '
            SELECT
                s.id, s.provider_id, s.service_name, s.description, s.price, s.price_unit,
                s.duration, s.location, s.cover_image_url, s.average_rating, s.ratings_count,
                s.is_active, s.is_featured, s.created_at,
                c.category_key, c.name_ar AS category_name,
                u.name AS provider_name, u.avatar_url AS provider_avatar,
                p.service_type, p.experience_years, p.languages, p.bio AS provider_bio,
                p.is_verified AS provider_verified, p.average_rating AS provider_rating,
                p.ratings_count AS provider_ratings_count
            FROM services s
            INNER JOIN providers p ON p.id = s.provider_id
            INNER JOIN users u ON u.id = p.user_id
            LEFT JOIN service_categories c ON c.id = s.category_id
        ';
    }

    /** يجيب المميزات ونقاط الالتقاء لمجموعة خدمات بطلب واحد */
    private static function extras(PDO $db, array $ids): array
    {
        $features = [];
        $points = [];
        if ($ids === []) return [$features, $points];
        $in = implode(',', array_fill(0, count($ids), '?'));

        $stmt = $db->prepare("SELECT service_id, feature_text FROM service_features WHERE service_id IN ($in) ORDER BY sort_order, id");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) $features[(int)$r['service_id']][] = $r['feature_text'];

        $stmt = $db->prepare("SELECT smp.service_id, mp.name_ar FROM service_meeting_points smp JOIN meeting_points mp ON mp.id = smp.meeting_point_id WHERE smp.service_id IN ($in) ORDER BY mp.sort_order, mp.id");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) $points[(int)$r['service_id']][] = $r['name_ar'];

        return [$features, $points];
    }

    private static function format(array $row, array $features, array $points): array
    {
        $id = (int)$row['id'];
        return [
            'id' => $id,
            'providerId' => (int)$row['provider_id'],
            'serviceName' => $row['service_name'],
            'description' => $row['description'] ?? '',
            'price' => (float)$row['price'],
            'priceUnit' => $row['price_unit'] ?? 'ريال / خدمة',
            'duration' => $row['duration'] ?? '',
            'location' => $row['location'] ?? '',
            'imageUrl' => $row['cover_image_url'] ?? '',
            'categoryKey' => $row['category_key'] ?? '',
            'categoryName' => $row['category_name'] ?? '',
            'isActive' => (bool)$row['is_active'],
            'isFeatured' => (bool)$row['is_featured'],
            'features' => $features[$id] ?? [],
            'meetingPoints' => $points[$id] ?? [],
            'averageRating' => (float)$row['average_rating'],
            'ratingsCount' => (int)$row['ratings_count'],
            'createdAt' => $row['created_at'],
            'providerName' => $row['provider_name'],
            'providerAvatar' => $row['provider_avatar'] ?? '',
            'providerBio' => $row['provider_bio'] ?? '',
            'providerVerified' => (bool)$row['provider_verified'],
            'providerRating' => (float)$row['provider_rating'],
            'providerRatingsCount' => (int)$row['provider_ratings_count'],
            'serviceType' => $row['service_type'],
            'experienceYears' => (int)$row['experience_years'],
            'languages' => empty($row['languages']) ? [] : explode(',', $row['languages']),
        ];
    }

    private static function formatRows(PDO $db, array $rows): array
    {
        $ids = array_map(fn($r) => (int)$r['id'], $rows);
        [$features, $points] = self::extras($db, $ids);
        return array_map(fn($r) => self::format($r, $features, $points), $rows);
    }

    public static function index(): never
    {
        $db = Database::connect();
        $user = Util::sessionUser();
        $providerId = $user && $user['provider_id'] !== null ? (int)$user['provider_id'] : 0;

        $sql = self::baseQuery() . ' WHERE (s.is_active = 1 OR s.provider_id = ?)';
        $params = [$providerId];
        $category = $_GET['category'] ?? null;
        if (is_string($category) && $category !== '' && $category !== 'all') {
            $sql .= ' AND c.category_key = ?';
            $params[] = $category;
        }
        $sql .= ' ORDER BY s.is_featured DESC, s.id DESC';

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        Util::ok(self::formatRows($db, $stmt->fetchAll(PDO::FETCH_ASSOC)));
    }

    public static function show(int $id, int $status = 200): never
    {
        if ($id <= 0) self::notFound();
        $db = Database::connect();
        $stmt = $db->prepare(self::baseQuery() . ' WHERE s.id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) self::notFound();
        Util::ok(self::formatRows($db, [$row])[0], $status);
    }

    /** يتحقق من بيانات الخدمة ويرجّعها جاهزة للحفظ */
    private static function validate(PDO $db, array $data): array
    {
        $name = Util::text($data, 'serviceName', 2, 180, 'اسم الخدمة');
        $description = Util::optText($data, 'description', 10000) ?? '';

        $price = $data['price'] ?? null;
        if ((!is_string($price) && !is_int($price) && !is_float($price)) || !is_numeric($price)
            || (float)$price < 0 || (float)$price > 99999999.99) {
            Util::invalid('سعر الخدمة غير صالح');
        }
        $price = round((float)$price, 2);

        $categoryId = null;
        $categoryKey = Util::optText($data, 'categoryKey', 60);
        if ($categoryKey !== null) {
            $stmt = $db->prepare('SELECT id FROM service_categories WHERE category_key = ? LIMIT 1');
            $stmt->execute([$categoryKey]);
            $found = $stmt->fetchColumn();
            if ($found === false) Util::invalid('تصنيف الخدمة غير موجود');
            $categoryId = (int)$found;
        }

        $isActive = array_key_exists('isActive', $data) ? (bool)$data['isActive'] : true;

        return [
            'category_id' => $categoryId,
            'service_name' => $name,
            'description' => $description,
            'price' => $price,
            'price_unit' => Util::optText($data, 'priceUnit', 100) ?? 'ريال / خدمة',
            'duration' => Util::optText($data, 'duration', 100),
            'location' => Util::optText($data, 'location', 255),
            'cover_image_url' => Util::optText($data, 'imageUrl', 1000),
            'is_active' => $isActive ? 1 : 0,
            'features' => Util::textList($data, 'features', 20, 500),
            'meeting_points' => Util::textList($data, 'meetingPoints', 20, 180),
        ];
    }

    /** يحفظ المميزات ونقاط الالتقاء (يمسح القديم ويحط الجديد) */
    private static function saveExtras(PDO $db, int $serviceId, array $v): void
    {
        $db->prepare('DELETE FROM service_features WHERE service_id = ?')->execute([$serviceId]);
        $ins = $db->prepare('INSERT INTO service_features (service_id, feature_text, sort_order) VALUES (?, ?, ?)');
        foreach ($v['features'] as $i => $text) $ins->execute([$serviceId, $text, $i + 1]);

        $db->prepare('DELETE FROM service_meeting_points WHERE service_id = ?')->execute([$serviceId]);
        $find = $db->prepare('SELECT id FROM meeting_points WHERE name_ar = ? LIMIT 1');
        $addPoint = $db->prepare('INSERT INTO meeting_points (name_ar, description, is_active, sort_order) VALUES (?, ?, 1, 100)');
        $link = $db->prepare('INSERT IGNORE INTO service_meeting_points (service_id, meeting_point_id) VALUES (?, ?)');
        foreach ($v['meeting_points'] as $name) {
            $find->execute([$name]);
            $pointId = $find->fetchColumn();
            if ($pointId === false) {
                // نقطة التقاء جديدة كتبها مقدم الخدمة
                $addPoint->execute([$name, 'أضافها مقدم خدمة']);
                $pointId = $db->lastInsertId();
            }
            $link->execute([$serviceId, (int)$pointId]);
        }
    }

    public static function create(): never
    {
        $providerId = Auth::requireProvider();
        $data = Auth::body();
        $db = Database::connect();
        $v = self::validate($db, $data);

        $db->beginTransaction();
        try {
            $stmt = $db->prepare(
                'INSERT INTO services (provider_id, category_id, service_name, description, price, price_unit, duration, location, cover_image_url, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([$providerId, $v['category_id'], $v['service_name'], $v['description'], $v['price'],
                $v['price_unit'], $v['duration'], $v['location'], $v['cover_image_url'], $v['is_active']]);
            $id = (int)$db->lastInsertId();
            self::saveExtras($db, $id, $v);
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        self::show($id, 201);
    }

    private static function requireOwnership(PDO $db, int $serviceId, int $providerId): void
    {
        $stmt = $db->prepare('SELECT id FROM services WHERE id = ? AND provider_id = ? LIMIT 1');
        $stmt->execute([$serviceId, $providerId]);
        if (!$stmt->fetchColumn()) self::notFound();
    }

    public static function update(int $id): never
    {
        $providerId = Auth::requireProvider();
        $db = Database::connect();
        self::requireOwnership($db, $id, $providerId);
        $v = self::validate($db, Auth::body());

        $db->beginTransaction();
        try {
            $stmt = $db->prepare(
                'UPDATE services SET category_id = ?, service_name = ?, description = ?, price = ?, price_unit = ?,
                    duration = ?, location = ?, cover_image_url = ?, is_active = ?
                 WHERE id = ? AND provider_id = ?'
            );
            $stmt->execute([$v['category_id'], $v['service_name'], $v['description'], $v['price'], $v['price_unit'],
                $v['duration'], $v['location'], $v['cover_image_url'], $v['is_active'], $id, $providerId]);
            self::saveExtras($db, $id, $v);
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        self::show($id);
    }

    public static function delete(int $id): never
    {
        $providerId = Auth::requireProvider();
        $db = Database::connect();
        self::requireOwnership($db, $id, $providerId);

        $db->beginTransaction();
        try {
            $stmt = $db->prepare(
                'SELECT (SELECT COUNT(*) FROM bookings WHERE service_id = ?) AS b,
                        (SELECT COUNT(*) FROM ratings WHERE service_id = ?) AS r'
            );
            $stmt->execute([$id, $id]);
            $counts = $stmt->fetch(PDO::FETCH_ASSOC);
            if ((int)$counts['b'] > 0 || (int)$counts['r'] > 0) {
                $db->rollBack();
                Util::fail(409, 'SERVICE_HAS_HISTORY',
                    'لا يمكن حذف خدمة مرتبطة بحجوزات أو تقييمات حفاظاً على السجلات. تقدر توقفها بدل الحذف.');
            }
            // المفضلة والمميزات ونقاط الالتقاء تنحذف تلقائياً (ON DELETE CASCADE)
            $db->prepare('DELETE FROM services WHERE id = ? AND provider_id = ?')->execute([$id, $providerId]);
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        Util::ok(['deleted' => true, 'id' => $id]);
    }
}
