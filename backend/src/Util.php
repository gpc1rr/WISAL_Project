<?php
declare(strict_types=1);

namespace Wisal;

use PDO;

/**
 * أدوات مشتركة بين ملفات الـ API
 */
final class Util
{
    public static function fail(int $status, string $code, string $message): never
    {
        Response::json($status, [
            'success' => false,
            'error' => ['code' => $code, 'message' => $message],
        ]);
    }

    public static function ok(mixed $data, int $status = 200): never
    {
        Response::json($status, ['success' => true, 'data' => $data]);
    }

    public static function invalid(string $message): never
    {
        self::fail(422, 'VALIDATION_ERROR', $message);
    }

    public static function len(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }

    /** نص اختياري: يرجّع null لو فاضي */
    public static function optText(array $data, string $field, int $max): ?string
    {
        $value = $data[$field] ?? null;
        if ($value === null) return null;
        if (!is_string($value)) self::invalid('الحقل ' . $field . ' غير صالح');
        $value = trim($value);
        if ($value === '') return null;
        if (self::len($value) > $max) self::invalid('الحقل ' . $field . ' طويل جداً');
        return $value;
    }

    /** نص مطلوب */
    public static function text(array $data, string $field, int $min, int $max, string $label): string
    {
        $value = $data[$field] ?? null;
        if (!is_string($value)) self::invalid($label . ' مطلوب');
        $value = trim($value);
        $length = self::len($value);
        if ($length < $min || $length > $max) self::invalid('طول ' . $label . ' غير صالح');
        return $value;
    }

    /** رقم صحيح اختياري */
    public static function optInt(array $data, string $field, int $min, int $max): ?int
    {
        if (!array_key_exists($field, $data) || $data[$field] === null || $data[$field] === '') return null;
        $v = filter_var($data[$field], FILTER_VALIDATE_INT);
        if ($v === false || $v < $min || $v > $max) self::invalid('القيمة غير صحيحة: ' . $field);
        return $v;
    }

    /** قائمة نصوص (مثل المميزات ونقاط الالتقاء) */
    public static function textList(array $data, string $field, int $maxItems, int $maxLen): array
    {
        $value = $data[$field] ?? [];
        if (!is_array($value)) self::invalid('الحقل ' . $field . ' يجب أن يكون قائمة');
        $out = [];
        foreach ($value as $item) {
            if (!is_string($item)) self::invalid('عناصر ' . $field . ' غير صالحة');
            $item = trim($item);
            if ($item === '') continue;
            if (self::len($item) > $maxLen) self::invalid('أحد عناصر ' . $field . ' طويل جداً');
            if (!in_array($item, $out, true)) $out[] = $item;
        }
        if (count($out) > $maxItems) self::invalid('عدد عناصر ' . $field . ' كبير جداً');
        return $out;
    }

    /**
     * المستخدم الحالي من الجلسة (أو null لو ما فيه تسجيل دخول)
     * يرجّع: id, user_type, provider_id
     */
    public static function sessionUser(): ?array
    {
        Auth::start();
        $userId = (int)($_SESSION['user_id'] ?? 0);
        if ($userId <= 0) return null;
        $stmt = Database::connect()->prepare(
            'SELECT u.id, u.name, u.phone, u.user_type, p.id AS provider_id
             FROM users u LEFT JOIN providers p ON p.user_id = u.id
             WHERE u.id = ? AND u.is_active = 1 LIMIT 1'
        );
        $stmt->execute([$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public static function requireUser(): array
    {
        $user = self::sessionUser();
        if ($user === null) self::fail(401, 'UNAUTHENTICATED', 'يرجى تسجيل الدخول أولاً');
        return $user;
    }

    /** يرجّع رقم اللغة من جدول languages حسب الاسم العربي أو الإنجليزي أو الرمز */
    public static function languageId(PDO $db, ?string $name): ?int
    {
        if ($name === null || $name === '') return null;
        $stmt = $db->prepare('SELECT id FROM languages WHERE name_ar = ? OR name_en = ? OR language_code = ? LIMIT 1');
        $stmt->execute([$name, $name, $name]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int)$id;
    }

    /** يضيف إشعار لمستخدم (ما يوقف العملية لو فشل) */
    public static function notify(PDO $db, int $userId, ?int $bookingId, string $title, string $body, string $type = 'booking'): void
    {
        try {
            $stmt = $db->prepare('INSERT INTO notifications (user_id, booking_id, title, body, notification_type) VALUES (?, ?, ?, ?, ?)');
            $stmt->execute([$userId, $bookingId, $title, $body, $type]);
        } catch (\Throwable $e) {
            error_log('WISAL notify failed: ' . $e->getMessage());
        }
    }

    /** يحسب من جديد متوسط تقييم الخدمة ومقدمها */
    public static function refreshRatings(PDO $db, int $serviceId): void
    {
        $db->prepare(
            'UPDATE services s SET
                s.average_rating = COALESCE((SELECT ROUND(AVG(r.rating), 2) FROM ratings r WHERE r.service_id = s.id AND r.is_visible = 1), 0),
                s.ratings_count = (SELECT COUNT(*) FROM ratings r WHERE r.service_id = s.id AND r.is_visible = 1)
             WHERE s.id = ?'
        )->execute([$serviceId]);
        $stmt = $db->prepare('SELECT provider_id FROM services WHERE id = ?');
        $stmt->execute([$serviceId]);
        $providerId = $stmt->fetchColumn();
        if ($providerId === false) return;
        $db->prepare(
            'UPDATE providers SET
                average_rating = COALESCE((SELECT ROUND(AVG(r.rating), 2) FROM ratings r JOIN services s2 ON s2.id = r.service_id WHERE s2.provider_id = ? AND r.is_visible = 1), 0),
                ratings_count = (SELECT COUNT(*) FROM ratings r JOIN services s2 ON s2.id = r.service_id WHERE s2.provider_id = ? AND r.is_visible = 1)
             WHERE id = ?'
        )->execute([$providerId, $providerId, $providerId]);
    }
}
