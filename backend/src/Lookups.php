<?php
declare(strict_types=1);

namespace Wisal;

use PDO;

/**
 * القوائم الثابتة من قاعدة البيانات: التصنيفات، نقاط الالتقاء، الفترات، اللغات
 * GET /api/lookups
 */
final class Lookups
{
    public static function index(): never
    {
        $db = Database::connect();

        $categories = $db->query(
            'SELECT id, category_key, name_ar, name_en, description, icon_name
             FROM service_categories WHERE is_active = 1 ORDER BY sort_order, id'
        )->fetchAll(PDO::FETCH_ASSOC);

        $points = $db->query(
            'SELECT id, name_ar, name_en, description, latitude, longitude
             FROM meeting_points WHERE is_active = 1 ORDER BY sort_order, id'
        )->fetchAll(PDO::FETCH_ASSOC);

        $slots = $db->query(
            'SELECT id, slot_key, name_ar, name_en, start_time, end_time
             FROM booking_time_slots WHERE is_active = 1 ORDER BY sort_order, id'
        )->fetchAll(PDO::FETCH_ASSOC);

        $languages = $db->query(
            'SELECT id, name_ar, name_en, language_code FROM languages ORDER BY id'
        )->fetchAll(PDO::FETCH_ASSOC);

        Util::ok([
            'categories' => array_map(fn($r) => [
                'id' => (int)$r['id'],
                'key' => $r['category_key'],
                'nameAr' => $r['name_ar'],
                'nameEn' => $r['name_en'],
                'description' => $r['description'] ?? '',
                'icon' => $r['icon_name'],
            ], $categories),
            'meetingPoints' => array_map(fn($r) => [
                'id' => (int)$r['id'],
                'nameAr' => $r['name_ar'],
                'nameEn' => $r['name_en'],
                'description' => $r['description'] ?? '',
                'latitude' => $r['latitude'] === null ? null : (float)$r['latitude'],
                'longitude' => $r['longitude'] === null ? null : (float)$r['longitude'],
            ], $points),
            'timeSlots' => array_map(fn($r) => [
                'id' => (int)$r['id'],
                'key' => $r['slot_key'],
                'nameAr' => $r['name_ar'],
                'nameEn' => $r['name_en'],
                'startTime' => $r['start_time'] === null ? null : substr($r['start_time'], 0, 5),
                'endTime' => $r['end_time'] === null ? null : substr($r['end_time'], 0, 5),
            ], $slots),
            'languages' => array_map(fn($r) => [
                'id' => (int)$r['id'],
                'nameAr' => $r['name_ar'],
                'nameEn' => $r['name_en'],
                'code' => $r['language_code'],
            ], $languages),
        ]);
    }
}
