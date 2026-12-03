<?php
declare(strict_types=1);

namespace Wisal;

use PDO;

/**
 * الحجوزات
 * GET   /api/bookings              حجوزاتي (المستفيد: حجوزاته، مقدم الخدمة: الطلبات الواردة له)
 * GET   /api/bookings/{id}
 * POST  /api/bookings              حجز جديد (مستفيد)
 * PATCH /api/bookings/{id}/status  تغيير حالة الحجز
 */
final class Bookings
{
    private static function query(): string
    {
        return '
            SELECT
                b.id, b.booking_number, b.user_id, b.service_id, b.provider_id AS b_provider_id,
                b.booking_date, b.time_slot, b.meeting_location, b.meeting_location_text,
                b.beneficiary_name_snapshot, b.beneficiary_phone_snapshot,
                b.provider_name_snapshot, b.provider_phone_snapshot, b.service_name_snapshot,
                b.total_price, b.currency, b.notes, b.status, b.cancellation_reason, b.created_at,
                s.service_name, s.price,
                p.id AS provider_id, p.bank_name, p.iban, p.account_holder,
                pu.id AS provider_user_id, pu.name AS provider_name, pu.phone AS provider_phone,
                bu.name AS beneficiary_name, bu.phone AS beneficiary_phone,
                EXISTS(SELECT 1 FROM ratings r WHERE r.booking_id = b.id) AS rated
            FROM bookings b
            INNER JOIN services s ON s.id = b.service_id
            INNER JOIN providers p ON p.id = s.provider_id
            INNER JOIN users pu ON pu.id = p.user_id
            INNER JOIN users bu ON bu.id = b.user_id
        ';
    }

    private static function format(array $row): array
    {
        $date = new \DateTimeImmutable($row['booking_date']);
        return [
            'id' => (string)$row['id'],
            'bookingNumber' => $row['booking_number']
                ?: 'WSL-' . $date->format('Y') . '-' . str_pad((string)$row['id'], 6, '0', STR_PAD_LEFT),
            'serviceId' => (string)$row['service_id'],
            'serviceTitle' => $row['service_name_snapshot'] ?: $row['service_name'],
            'providerId' => (string)$row['provider_id'],
            'providerName' => $row['provider_name_snapshot'] ?: $row['provider_name'],
            'providerPhone' => $row['provider_phone_snapshot'] ?: $row['provider_phone'],
            'beneficiaryId' => (string)$row['user_id'],
            'beneficiaryName' => $row['beneficiary_name_snapshot'] ?: $row['beneficiary_name'],
            'beneficiaryPhone' => $row['beneficiary_phone_snapshot'] ?: $row['beneficiary_phone'],
            'date' => $date->format('Y-m-d'),
            'timeSlot' => $row['time_slot'] ?: $date->format('H:i'),
            'meetingPoint' => $row['meeting_location'] ?? $row['meeting_location_text'] ?? '',
            'notes' => $row['notes'] ?? '',
            'totalPrice' => (float)($row['total_price'] > 0 ? $row['total_price'] : $row['price']),
            'currency' => $row['currency'] ?? 'SAR',
            'status' => $row['status'],
            'cancellationReason' => $row['cancellation_reason'],
            'createdAt' => $row['created_at'],
            'rated' => (bool)$row['rated'],
            // بيانات التحويل تظهر بعد ما يتأكد الحجز فقط
            'providerPayment' => in_array($row['status'], ['confirmed', 'completed'], true) && !empty($row['iban'])
                ? ['bankName' => $row['bank_name'], 'iban' => $row['iban'], 'accountHolder' => $row['account_holder']]
                : null,
        ];
    }

    public static function index(): never
    {
        $user = Util::requireUser();
        $db = Database::connect();
        if ($user['user_type'] === 'provider') {
            $stmt = $db->prepare(self::query() . ' WHERE p.id = ? ORDER BY b.id DESC');
            $stmt->execute([(int)$user['provider_id']]);
        } else {
            $stmt = $db->prepare(self::query() . ' WHERE b.user_id = ? ORDER BY b.id DESC');
            $stmt->execute([(int)$user['id']]);
        }
        Util::ok(array_map([self::class, 'format'], $stmt->fetchAll(PDO::FETCH_ASSOC)));
    }

    /** يجيب الحجز لو المستخدم صاحبه (المستفيد أو مقدم الخدمة) */
    private static function findForUser(PDO $db, int $id, array $user, bool $lock = false): array
    {
        $stmt = $db->prepare(self::query() . ' WHERE b.id = ? LIMIT 1' . ($lock ? ' FOR UPDATE' : ''));
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) Util::fail(404, 'NOT_FOUND', 'الحجز غير موجود');
        $isBeneficiary = $user['user_type'] === 'beneficiary' && (int)$row['user_id'] === (int)$user['id'];
        $isProvider = $user['user_type'] === 'provider' && (int)$row['provider_id'] === (int)$user['provider_id'];
        if (!$isBeneficiary && !$isProvider) Util::fail(404, 'NOT_FOUND', 'الحجز غير موجود');
        $row['_is_beneficiary'] = $isBeneficiary;
        return $row;
    }

    public static function show(int $id, int $status = 200): never
    {
        $user = Util::requireUser();
        $row = self::findForUser(Database::connect(), $id, $user);
        Util::ok(self::format($row), $status);
    }

    public static function create(): never
    {
        $beneficiaryId = Auth::requireBeneficiary();
        $data = Auth::body();

        $serviceId = filter_var($data['serviceId'] ?? null, FILTER_VALIDATE_INT);
        if ($serviceId === false || $serviceId <= 0) Util::invalid('معرّف الخدمة غير صالح');

        $date = $data['bookingDate'] ?? null;
        if (!is_string($date) || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $date)) {
            Util::invalid('صيغة موعد الحجز غير صحيحة');
        }
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $date);
        if (!$parsed || $parsed->format('Y-m-d H:i:s') !== $date || $parsed <= new \DateTimeImmutable()) {
            Util::invalid('موعد الحجز لازم يكون في المستقبل');
        }

        $location = Util::text($data, 'meetingLocation', 1, 255, 'نقطة الالتقاء');
        $timeSlot = Util::optText($data, 'timeSlot', 100);
        $notes = Util::optText($data, 'notes', 2000);
        $nameSnap = Util::optText($data, 'beneficiaryName', 150);
        $phoneSnap = Util::optText($data, 'beneficiaryPhone', 25);

        $db = Database::connect();
        $stmt = $db->prepare(
            'SELECT s.id, s.service_name, s.price, s.is_active, p.id AS provider_id, pu.id AS provider_user_id,
                    pu.name AS provider_name, pu.phone AS provider_phone, bu.name AS b_name, bu.phone AS b_phone
             FROM services s
             JOIN providers p ON p.id = s.provider_id
             JOIN users pu ON pu.id = p.user_id
             JOIN users bu ON bu.id = ?
             WHERE s.id = ? LIMIT 1'
        );
        $stmt->execute([$beneficiaryId, $serviceId]);
        $svc = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$svc) Util::fail(404, 'NOT_FOUND', 'الخدمة غير موجودة');
        if ((int)$svc['is_active'] !== 1) Util::fail(409, 'SERVICE_INACTIVE', 'هذه الخدمة موقوفة حالياً');

        $find = $db->prepare('SELECT id FROM meeting_points WHERE name_ar = ? LIMIT 1');
        $find->execute([$location]);
        $pointId = $find->fetchColumn();

        $db->beginTransaction();
        try {
            $insert = $db->prepare(
                'INSERT INTO bookings
                    (booking_number, user_id, service_id, provider_id, booking_date, time_slot, meeting_point_id,
                     meeting_location, beneficiary_name_snapshot, beneficiary_phone_snapshot,
                     provider_name_snapshot, provider_phone_snapshot, service_name_snapshot, total_price, notes, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $id = 0;
            for ($try = 0; $try < 5 && $id === 0; $try++) {
                // رقم حجز مثل WSL-2026-483920
                $number = 'WSL-' . $parsed->format('Y') . '-' . random_int(100000, 999999);
                try {
                    $insert->execute([
                        $number, $beneficiaryId, $serviceId, (int)$svc['provider_id'], $date, $timeSlot,
                        $pointId === false ? null : (int)$pointId, $location,
                        $nameSnap ?? $svc['b_name'], $phoneSnap ?? $svc['b_phone'],
                        $svc['provider_name'], $svc['provider_phone'], $svc['service_name'],
                        (float)$svc['price'], $notes, 'pending',
                    ]);
                    $id = (int)$db->lastInsertId();
                } catch (\PDOException $e) {
                    if ($e->getCode() !== '23000' || $try === 4) throw $e; // تكرار رقم الحجز: نجرب رقم ثاني
                }
            }
            $db->prepare('INSERT INTO booking_status_history (booking_id, changed_by_user_id, old_status, new_status, change_note) VALUES (?, ?, NULL, ?, ?)')
                ->execute([$id, $beneficiaryId, 'pending', 'إنشاء الحجز']);
            Util::notify($db, (int)$svc['provider_user_id'], $id, 'طلب حجز جديد',
                'وصلك طلب حجز جديد لخدمة: ' . $svc['service_name']);
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        self::show($id, 201);
    }

    public static function updateStatus(int $id): never
    {
        $user = Util::requireUser();
        $data = Auth::body();
        $newStatus = $data['status'] ?? null;
        if (!is_string($newStatus) || !in_array($newStatus, ['confirmed', 'rejected', 'cancelled', 'completed'], true)) {
            Util::invalid('حالة الحجز غير صالحة');
        }
        $reason = Util::optText($data, 'reason', 500);

        $db = Database::connect();
        $db->beginTransaction();
        try {
            $booking = self::findForUser($db, $id, $user, true);
            $isBeneficiary = $booking['_is_beneficiary'];
            $old = $booking['status'];
            $allowed = $isBeneficiary
                ? ['pending' => ['cancelled'], 'confirmed' => ['cancelled']]
                : ['pending' => ['confirmed', 'rejected', 'cancelled'], 'confirmed' => ['completed', 'cancelled']];
            if (!in_array($newStatus, $allowed[$old] ?? [], true)) {
                $db->rollBack();
                Util::fail(409, 'INVALID_STATUS_TRANSITION', 'لا يمكن تغيير الحجز إلى الحالة المطلوبة');
            }

            if ($newStatus === 'cancelled') {
                $db->prepare('UPDATE bookings SET status = ?, cancelled_by_user_id = ?, cancellation_reason = ? WHERE id = ?')
                    ->execute([$newStatus, (int)$user['id'], $reason, $id]);
            } else {
                $db->prepare('UPDATE bookings SET status = ? WHERE id = ?')->execute([$newStatus, $id]);
            }
            $db->prepare('INSERT INTO booking_status_history (booking_id, changed_by_user_id, old_status, new_status, change_note) VALUES (?, ?, ?, ?, ?)')
                ->execute([$id, (int)$user['id'], $old, $newStatus, $reason]);

            $labels = ['confirmed' => 'تم تأكيد حجزك', 'rejected' => 'تم رفض حجزك', 'cancelled' => 'تم إلغاء الحجز', 'completed' => 'اكتملت الخدمة'];
            $notifyUser = $isBeneficiary ? (int)$booking['provider_user_id'] : (int)$booking['user_id'];
            $service = $booking['service_name_snapshot'] ?: $booking['service_name'];
            Util::notify($db, $notifyUser, $id, $labels[$newStatus],
                $labels[$newStatus] . ' - ' . $service . ' (' . ($booking['booking_number'] ?? '') . ')');
            $db->commit();
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        self::show($id);
    }
}
