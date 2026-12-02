<?php
declare(strict_types=1);

namespace Wisal;

use PDO;

/**
 * المفضلة والتقييمات والإشعارات
 *
 * GET    /api/favorites                    أرقام الخدمات المفضلة للمستفيد
 * POST   /api/favorites        {serviceId} إضافة للمفضلة
 * DELETE /api/favorites/{serviceId}        حذف من المفضلة
 *
 * GET    /api/ratings?serviceId=..         تقييمات خدمة (أو بدون serviceId: تقييماتي)
 * POST   /api/ratings  {bookingId, score, comment}  تقييم حجز مكتمل
 *
 * GET    /api/notifications                إشعاراتي
 * POST   /api/notifications/read           تعليم الكل كمقروء
 */
final class Engagement
{
    // ================= المفضلة =================

    public static function favorites(): never
    {
        $userId = Auth::requireBeneficiary();
        $stmt = Database::connect()->prepare('SELECT service_id FROM favorites WHERE beneficiary_id = ? ORDER BY id DESC');
        $stmt->execute([$userId]);
        Util::ok(array_map(fn($v) => (string)$v, $stmt->fetchAll(PDO::FETCH_COLUMN)));
    }

    public static function addFavorite(): never
    {
        $userId = Auth::requireBeneficiary();
        $data = Auth::body();
        $serviceId = filter_var($data['serviceId'] ?? null, FILTER_VALIDATE_INT);
        if ($serviceId === false || $serviceId <= 0) Util::invalid('معرّف الخدمة غير صالح');
        $db = Database::connect();
        $stmt = $db->prepare('SELECT id FROM services WHERE id = ? LIMIT 1');
        $stmt->execute([$serviceId]);
        if (!$stmt->fetchColumn()) Util::fail(404, 'NOT_FOUND', 'الخدمة غير موجودة');
        $db->prepare('INSERT IGNORE INTO favorites (beneficiary_id, service_id) VALUES (?, ?)')->execute([$userId, $serviceId]);
        Util::ok(['serviceId' => (string)$serviceId, 'favorite' => true], 201);
    }

    public static function removeFavorite(int $serviceId): never
    {
        $userId = Auth::requireBeneficiary();
        Database::connect()->prepare('DELETE FROM favorites WHERE beneficiary_id = ? AND service_id = ?')->execute([$userId, $serviceId]);
        Util::ok(['serviceId' => (string)$serviceId, 'favorite' => false]);
    }

    // ================= التقييمات =================

    private static function formatRating(array $r): array
    {
        return [
            'id' => (string)$r['id'],
            'bookingId' => $r['booking_id'] === null ? '' : (string)$r['booking_id'],
            'serviceId' => (string)$r['service_id'],
            'providerId' => $r['provider_id'] === null ? '' : (string)$r['provider_id'],
            'beneficiaryId' => (string)$r['user_id'],
            'beneficiaryName' => $r['beneficiary_name'],
            'score' => (int)$r['rating'],
            'comment' => $r['comment'],
            'createdAt' => $r['created_at'],
        ];
    }

    public static function ratings(): never
    {
        $db = Database::connect();
        $sql = 'SELECT r.*, u.name AS beneficiary_name FROM ratings r JOIN users u ON u.id = r.user_id WHERE r.is_visible = 1';
        $serviceId = filter_var($_GET['serviceId'] ?? null, FILTER_VALIDATE_INT);
        if (($_GET['all'] ?? '') === '1') {
            // كل التقييمات الظاهرة (لعرضها في صفحات الخدمات)
            $stmt = $db->query($sql . ' ORDER BY r.id DESC LIMIT 500');
        } elseif ($serviceId !== false && $serviceId !== null && $serviceId > 0) {
            $stmt = $db->prepare($sql . ' AND r.service_id = ? ORDER BY r.id DESC');
            $stmt->execute([$serviceId]);
        } else {
            // بدون serviceId: تقييمات المستخدم الحالي (المستفيد: اللي كتبها، مقدم الخدمة: اللي وصلته)
            $user = Util::requireUser();
            if ($user['user_type'] === 'provider') {
                $stmt = $db->prepare($sql . ' AND r.service_id IN (SELECT id FROM services WHERE provider_id = ?) ORDER BY r.id DESC');
                $stmt->execute([(int)$user['provider_id']]);
            } else {
                $stmt = $db->prepare($sql . ' AND r.user_id = ? ORDER BY r.id DESC');
                $stmt->execute([(int)$user['id']]);
            }
        }
        Util::ok(array_map([self::class, 'formatRating'], $stmt->fetchAll(PDO::FETCH_ASSOC)));
    }

    public static function addRating(): never
    {
        $userId = Auth::requireBeneficiary();
        $data = Auth::body();
        $bookingId = filter_var($data['bookingId'] ?? null, FILTER_VALIDATE_INT);
        if ($bookingId === false || $bookingId <= 0) Util::invalid('معرّف الحجز غير صالح');
        $score = filter_var($data['score'] ?? null, FILTER_VALIDATE_INT);
        if ($score === false || $score < 1 || $score > 5) Util::invalid('التقييم يكون من 1 إلى 5');
        $comment = Util::text($data, 'comment', 3, 2000, 'التعليق');

        $db = Database::connect();
        $stmt = $db->prepare('SELECT b.id, b.service_id, b.status, s.provider_id FROM bookings b JOIN services s ON s.id = b.service_id WHERE b.id = ? AND b.user_id = ? LIMIT 1');
        $stmt->execute([$bookingId, $userId]);
        $booking = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$booking) Util::fail(404, 'NOT_FOUND', 'الحجز غير موجود');
        if ($booking['status'] !== 'completed') Util::fail(409, 'NOT_COMPLETED', 'تقدر تقيّم الخدمة بعد ما تكتمل');

        $db->beginTransaction();
        try {
            $db->prepare('INSERT INTO ratings (booking_id, user_id, service_id, provider_id, rating, comment) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$bookingId, $userId, (int)$booking['service_id'], (int)$booking['provider_id'], $score, $comment]);
            $id = (int)$db->lastInsertId();
            Util::refreshRatings($db, (int)$booking['service_id']);
            $stmt = $db->prepare('SELECT u.id FROM providers p JOIN users u ON u.id = p.user_id WHERE p.id = ?');
            $stmt->execute([(int)$booking['provider_id']]);
            $providerUser = $stmt->fetchColumn();
            if ($providerUser !== false) Util::notify($db, (int)$providerUser, $bookingId, 'تقييم جديد', 'وصلك تقييم ' . $score . ' من 5 على خدمتك', 'rating');
            $db->commit();
        } catch (\PDOException $e) {
            if ($db->inTransaction()) $db->rollBack();
            if ($e->getCode() === '23000') Util::fail(409, 'ALREADY_RATED', 'قيّمت هذا الحجز من قبل');
            throw $e;
        }
        $stmt = $db->prepare('SELECT r.*, u.name AS beneficiary_name FROM ratings r JOIN users u ON u.id = r.user_id WHERE r.id = ?');
        $stmt->execute([$id]);
        Util::ok(self::formatRating($stmt->fetch(PDO::FETCH_ASSOC)), 201);
    }

    // ================= الإشعارات =================

    public static function notifications(): never
    {
        $user = Util::requireUser();
        $stmt = Database::connect()->prepare(
            'SELECT id, booking_id, title, body, notification_type, is_read, created_at
             FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 100'
        );
        $stmt->execute([(int)$user['id']]);
        Util::ok(array_map(fn($n) => [
            'id' => (string)$n['id'],
            'bookingId' => $n['booking_id'] === null ? null : (string)$n['booking_id'],
            'title' => $n['title'],
            'body' => $n['body'],
            'type' => $n['notification_type'],
            'isRead' => (bool)$n['is_read'],
            'createdAt' => $n['created_at'],
        ], $stmt->fetchAll(PDO::FETCH_ASSOC)));
    }

    public static function readNotifications(): never
    {
        $user = Util::requireUser();
        Database::connect()->prepare('UPDATE notifications SET is_read = 1, read_at = NOW() WHERE user_id = ? AND is_read = 0')
            ->execute([(int)$user['id']]);
        Util::ok(['read' => true]);
    }
}
