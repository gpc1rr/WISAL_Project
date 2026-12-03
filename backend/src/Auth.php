<?php
declare(strict_types=1);
namespace Wisal;

use PDO;
use PDOException;
use Throwable;

final class Auth
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) return;
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
        session_start();
    }

    public static function csrf(): string
    {
        self::start();
        if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
        return $_SESSION['csrf'];
    }

    public static function verifyCsrf(): void
    {
        self::start();
        $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!is_string($sent) || !hash_equals(self::csrf(), $sent)) {
            Response::json(419, ['success' => false, 'error' => ['code' => 'CSRF_FAILED', 'message' => 'انتهت الجلسة الأمنية؛ يرجى تحديث الصفحة والمحاولة مجدداً']]);
        }
    }

    public static function body(): array
    {
        if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') === false) self::invalid('مطلوب JSON');
        $raw = file_get_contents('php://input', false, null, 0, 16385);
        if (!is_string($raw) || strlen($raw) > 16384) self::invalid('حجم الطلب غير صالح');
        $data = json_decode($raw, true);
        if (!is_array($data) || array_is_list($data)) self::invalid('بيانات الطلب غير صحيحة');
        return $data;
    }

    private static function invalid(string $message): never
    {
        Response::json(422, ['success' => false, 'error' => ['code' => 'VALIDATION_ERROR', 'message' => $message]]);
    }

    private static function field(array $data, string $field, int $min, int $max): string
    {
        $value = $data[$field] ?? null;
        if (!is_string($value)) self::invalid('الحقل ' . $field . ' مطلوب');
        $value = trim($value);
        $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
        if ($length < $min || $length > $max) self::invalid('طول الحقل ' . $field . ' غير صالح');
        return $value;
    }

    private static function phone(array $data): string
    {
        $phone = preg_replace('/[\s\-()]/', '', self::field($data, 'phone', 8, 30));
        if (!preg_match('/^\+?[0-9]{8,15}$/', $phone)) self::invalid('رقم الجوال غير صالح');
        return $phone;
    }

    private static function password(array $data): string
    {
        $pass = $data['password'] ?? null;
        if (!is_string($pass) || strlen($pass) < 8 || strlen($pass) > 72) self::invalid('كلمة المرور يجب أن تكون من 8 إلى 72 حرفاً');
        return $pass;
    }

    private static function number(array $data, string $field, int $min, int $max): int
    {
        $v = filter_var($data[$field] ?? null, FILTER_VALIDATE_INT);
        if ($v === false || $v < $min || $v > $max) self::invalid('القيمة غير صحيحة: ' . $field);
        return $v;
    }

    /** الجنس: ذكر أو أنثى (مطلوب في التسجيل) */
    private static function gender(array $data, bool $required = true): ?string
    {
        $g = $data['gender'] ?? null;
        if (!$required && ($g === null || $g === '')) return null;
        if (!in_array($g, ['male', 'female'], true)) self::invalid('اختر الجنس: ذكر أو أنثى');
        return $g;
    }

    /** رابط الصورة الافتراضية حسب الجنس (محفوظة في السيرفر داخل public/images/avatars) */
    public static function defaultAvatar(string $gender): string
    {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
        $host = $_SERVER['HTTP_HOST'] ?? 'wesal-app.alwaysdata.net';
        return ($https ? 'https' : 'http') . '://' . $host . '/images/avatars/' . ($gender === 'female' ? 'female' : 'male') . '.png';
    }

    /** هل الصورة الحالية وحدة من الصور الافتراضية (عشان نغيرها لو تغير الجنس) */
    private static function isDefaultAvatar(?string $url): bool
    {
        return $url === null || $url === '' || str_contains($url, '/images/avatars/');
    }

    /** جنس مقدم الخدمة نعرفه من صورته الافتراضية (جدول providers ما فيه عمود للجنس) */
    private static function genderFromAvatar(?string $url): ?string
    {
        if ($url === null) return null;
        if (str_contains($url, '/images/avatars/female')) return 'female';
        if (str_contains($url, '/images/avatars/male')) return 'male';
        return null;
    }

    private static function current(PDO $db, int $id): ?array
    {
        $stmt = $db->prepare(
            'SELECT u.id, u.name, u.phone, u.email, u.user_type, u.avatar_url, u.created_at,
                    l.name_ar AS preferred_language,
                    bp.age AS b_age, bp.nationality AS b_nationality, bp.gender AS b_gender,
                    p.id AS provider_id, p.age AS p_age, p.nationality AS p_nationality, p.service_type,
                    p.experience_years, p.languages, p.bio, p.is_verified, p.verification_status,
                    p.average_rating, p.ratings_count, p.bank_name, p.iban, p.account_holder
             FROM users u
             LEFT JOIN languages l ON l.id = u.preferred_language_id
             LEFT JOIN beneficiary_profiles bp ON bp.user_id = u.id
             LEFT JOIN providers p ON p.user_id = u.id
             WHERE u.id = ? AND u.is_active = 1 LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) return null;
        $isProvider = $row['user_type'] === 'provider';
        $age = $isProvider ? $row['p_age'] : $row['b_age'];
        $user = [
            'id' => (int)$row['id'],
            'fullName' => $row['name'],
            'phone' => $row['phone'],
            'email' => $row['email'],
            'role' => $row['user_type'],
            'avatar' => $row['avatar_url'] ?? '',
            'age' => $age === null ? null : (int)$age,
            'nationality' => $isProvider ? $row['p_nationality'] : $row['b_nationality'],
            'gender' => $isProvider
                ? self::genderFromAvatar($row['avatar_url'])
                : (in_array($row['b_gender'], ['male', 'female'], true) ? $row['b_gender'] : self::genderFromAvatar($row['avatar_url'])),
            'preferredLanguage' => $row['preferred_language'],
            'createdAt' => $row['created_at'],
        ];
        $provider = null;
        if ($isProvider && $row['provider_id'] !== null) {
            $provider = [
                'id' => (int)$row['provider_id'],
                'userId' => (int)$row['id'],
                'fullName' => $row['name'],
                'phone' => $row['phone'],
                'age' => (int)$row['p_age'],
                'nationality' => $row['p_nationality'],
                'serviceType' => $row['service_type'],
                'experienceYears' => (int)$row['experience_years'],
                'languages' => $row['languages'] === '' || $row['languages'] === null ? [] : explode(',', $row['languages']),
                'bio' => $row['bio'] ?? '',
                'isVerified' => (bool)$row['is_verified'],
                'verificationStatus' => $row['verification_status'],
                'rating' => (float)$row['average_rating'],
                'reviewsCount' => (int)$row['ratings_count'],
                'bankName' => $row['bank_name'] ?? '',
                'iban' => $row['iban'] ?? '',
                'accountHolder' => $row['account_holder'] ?? '',
                'avatar' => $row['avatar_url'] ?? '',
                'gender' => self::genderFromAvatar($row['avatar_url']),
            ];
        }
        return ['user' => $user, 'provider' => $provider];
    }

    private static function establish(int $id): array
    {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $id;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        $db = Database::connect();
        $db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$id]);
        return self::current($db, $id);
    }

    /** يقرأ اللغات المختارة من الطلب */
    private static function languagesList(array $data, bool $required): array
    {
        if (!isset($data['languages'])) {
            if ($required) self::invalid('اختر لغة واحدة على الأقل');
            return [];
        }
        if (!is_array($data['languages']) || count($data['languages']) > 8) self::invalid('اللغات غير صالحة');
        $langs = [];
        foreach ($data['languages'] as $lang) {
            if (!is_string($lang) || trim($lang) === '' || str_contains($lang, ',')) self::invalid('اللغات غير صالحة');
            $langs[] = trim($lang);
        }
        $langs = array_values(array_unique($langs));
        if ($required && count($langs) < 1) self::invalid('اختر لغة واحدة على الأقل');
        if (strlen(implode(',', $langs)) > 255) self::invalid('اللغات طويلة جداً');
        return $langs;
    }

    /** يحفظ لغات مقدم الخدمة في جدول provider_languages (اللغات المعروفة فقط) */
    private static function saveProviderLanguages(PDO $db, int $providerId, array $langs): void
    {
        $db->prepare('DELETE FROM provider_languages WHERE provider_id = ?')->execute([$providerId]);
        $ins = $db->prepare('INSERT IGNORE INTO provider_languages (provider_id, language_id) VALUES (?, ?)');
        foreach ($langs as $lang) {
            $langId = Util::languageId($db, $lang);
            if ($langId !== null) $ins->execute([$providerId, $langId]);
        }
    }

    public static function register(string $role): never
    {
        $data = self::body();
        $name = self::field($data, 'fullName', 2, 150);
        $phone = self::phone($data);
        $password = self::password($data);
        $nationality = Util::optText($data, 'nationality', 100);
        $prefLang = Util::optText($data, 'preferredLanguage', 100);
        // الجنس: التطبيق يرسله دائماً، والموقع إذا ما أرسله يكمل التسجيل عادي بدون صورة
        $gender = self::gender($data, false);
        if ($role === 'provider') {
            $age = self::number($data, 'age', 18, 100);
            $serviceType = self::field($data, 'serviceType', 2, 150);
            $experience = self::number($data, 'experienceYears', 0, 80);
            $langs = self::languagesList($data, true);
            $bio = Util::optText($data, 'bio', 5000);
        } else {
            $age = Util::optInt($data, 'age', 1, 120);
        }
        $db = Database::connect();
        try {
            $db->beginTransaction();
            $stmt = $db->prepare('INSERT INTO users (name, phone, password, user_type, avatar_url, preferred_language_id) VALUES (?, ?, ?, ?, ?, ?)');
            $stmt->execute([$name, $phone, password_hash($password, PASSWORD_DEFAULT), $role, $gender === null ? null : self::defaultAvatar($gender), Util::languageId($db, $prefLang)]);
            $id = (int)$db->lastInsertId();
            if ($role === 'provider') {
                $stmt = $db->prepare('INSERT INTO providers (user_id, age, nationality, service_type, experience_years, languages, bio) VALUES (?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([$id, $age, $nationality, $serviceType, $experience, implode(',', $langs), $bio]);
                self::saveProviderLanguages($db, (int)$db->lastInsertId(), $langs);
            } else {
                $stmt = $db->prepare('INSERT INTO beneficiary_profiles (user_id, age, nationality, gender) VALUES (?, ?, ?, ?)');
                $stmt->execute([$id, $age, $nationality, $gender ?? 'unspecified']);
            }
            $db->commit();
        } catch (PDOException $e) {
            if ($db->inTransaction()) $db->rollBack();
            if ($e->getCode() === '23000') Response::json(409, ['success' => false, 'error' => ['code' => 'PHONE_EXISTS', 'message' => 'رقم الجوال مسجل مسبقاً']]);
            throw $e;
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        Response::json(201, ['success' => true, 'data' => self::establish($id)]);
    }

    /** تعديل الملف الشخصي للمستخدم الحالي: PUT /api/auth/profile */
    /** بيانات التحويل البنكي لمقدم الخدمة (اختيارية): اسم البنك، الآيبان، اسم صاحب الحساب */
    private static function bankInfo(array $data): array
    {
        $iban = strtoupper(preg_replace('/\s+/', '', (string)($data['iban'] ?? '')));
        if ($iban === '') return [null, null, null];
        if (!preg_match('/^SA[0-9]{22}$/', $iban)) self::invalid('رقم الآيبان غير صحيح، لازم يبدأ بـ SA وبعده 22 رقم');
        $bank = self::field($data, 'bankName', 2, 100);
        $holder = self::field($data, 'accountHolder', 2, 150);
        return [$bank, $iban, $holder];
    }

    public static function updateProfile(): never
    {
        $me = Util::requireUser();
        $id = (int)$me['id'];
        $data = self::body();
        $name = self::field($data, 'fullName', 2, 150);
        $phone = self::phone($data);
        $nationality = Util::optText($data, 'nationality', 100);
        $prefLang = Util::optText($data, 'preferredLanguage', 100);
        $gender = self::gender($data, false);
        $db = Database::connect();
        try {
            $db->beginTransaction();
            if ($gender !== null) {
                // نغير الصورة للصورة الافتراضية الجديدة بس إذا ما كانت صورة شخصية مرفوعة
                $stmt = $db->prepare('SELECT avatar_url FROM users WHERE id = ?');
                $stmt->execute([$id]);
                if (self::isDefaultAvatar($stmt->fetchColumn() ?: null)) {
                    $db->prepare('UPDATE users SET avatar_url = ? WHERE id = ?')->execute([self::defaultAvatar($gender), $id]);
                }
            }
            $db->prepare('UPDATE users SET name = ?, phone = ?, preferred_language_id = COALESCE(?, preferred_language_id) WHERE id = ?')
                ->execute([$name, $phone, Util::languageId($db, $prefLang), $id]);
            if ($me['user_type'] === 'provider') {
                $age = self::number($data, 'age', 18, 100);
                $serviceType = self::field($data, 'serviceType', 2, 150);
                $experience = self::number($data, 'experienceYears', 0, 80);
                $langs = self::languagesList($data, true);
                $bio = Util::optText($data, 'bio', 5000);
                $db->prepare('UPDATE providers SET age = ?, nationality = COALESCE(?, nationality), service_type = ?, experience_years = ?, languages = ?, bio = ? WHERE user_id = ?')
                    ->execute([$age, $nationality, $serviceType, $experience, implode(',', $langs), $bio, $id]);
                if ($me['provider_id'] !== null) self::saveProviderLanguages($db, (int)$me['provider_id'], $langs);
                if (array_key_exists('iban', $data)) {
                    [$bankName, $iban, $holder] = self::bankInfo($data);
                    $db->prepare('UPDATE providers SET bank_name = ?, iban = ?, account_holder = ? WHERE user_id = ?')
                        ->execute([$bankName, $iban, $holder, $id]);
                }
            } else {
                $age = Util::optInt($data, 'age', 1, 120);
                $db->prepare('INSERT INTO beneficiary_profiles (user_id, age, nationality, gender) VALUES (?, ?, ?, COALESCE(?, \'unspecified\'))
                              ON DUPLICATE KEY UPDATE age = VALUES(age), nationality = VALUES(nationality),
                              gender = COALESCE(?, gender)')
                    ->execute([$id, $age, $nationality, $gender, $gender]);
            }
            $db->commit();
        } catch (PDOException $e) {
            if ($db->inTransaction()) $db->rollBack();
            if ($e->getCode() === '23000') Response::json(409, ['success' => false, 'error' => ['code' => 'PHONE_EXISTS', 'message' => 'رقم الجوال مسجل لمستخدم آخر']]);
            throw $e;
        }
        Response::json(200, ['success' => true, 'data' => self::current($db, $id)]);
    }

    public static function login(): never
    {
        $data = self::body();
        $phone = self::phone($data);
        $pass = $data['password'] ?? '';
        $db = Database::connect();
        $stmt = $db->prepare('SELECT id, password, is_active FROM users WHERE phone = ? LIMIT 1');
        $stmt->execute([$phone]);
        $row = $stmt->fetch();
        if (!is_string($pass) || !$row || !password_verify($pass, $row['password'])) {
            Response::json(401, ['success' => false, 'error' => ['code' => 'INVALID_CREDENTIALS', 'message' => 'رقم الجوال أو كلمة المرور غير صحيحة']]);
        }
        if ((int)$row['is_active'] !== 1) {
            Response::json(403, ['success' => false, 'error' => ['code' => 'ACCOUNT_DISABLED', 'message' => 'هذا الحساب موقوف، تواصل مع إدارة المنصة']]);
        }
        Response::json(200, ['success' => true, 'data' => self::establish((int)$row['id'])]);
    }

    public static function me(): never
    {
        self::start();
        $id = (int)($_SESSION['user_id'] ?? 0);
        if ($id === 0) Response::json(401, ['success' => false, 'error' => ['code' => 'UNAUTHENTICATED', 'message' => 'يرجى تسجيل الدخول']]);
        $data = self::current(Database::connect(), $id);
        if (!$data) {
            $_SESSION = [];
            Response::json(401, ['success' => false, 'error' => ['code' => 'UNAUTHENTICATED', 'message' => 'الجلسة لم تعد صالحة']]);
        }
        Response::json(200, ['success' => true, 'data' => $data]);
    }

    public static function logout(): never
    {
        self::start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', ['expires' => time() - 3600, 'path' => $params['path'], 'secure' => $params['secure'], 'httponly' => true, 'samesite' => 'Lax']);
        }
        session_destroy();
        Response::json(200, ['success' => true, 'data' => ['loggedOut' => true]]);
    }

    public static function requireProvider(): int
    {
        self::start();

        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if ($userId <= 0) {
            Response::json(401, [
                'success' => false,
                'error' => [
                    'code' => 'UNAUTHENTICATED',
                    'message' => 'يرجى تسجيل الدخول أولاً',
                ],
            ]);
        }

        $db = Database::connect();

        $stmt = $db->prepare(
            'SELECT p.id
            FROM providers p
            INNER JOIN users u ON u.id = p.user_id
            WHERE u.id = ?
            AND u.user_type = ?
            LIMIT 1'
        );

        $stmt->execute([$userId, 'provider']);

        $providerId = $stmt->fetchColumn();

        if ($providerId === false) {
            Response::json(403, [
                'success' => false,
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'هذه العملية متاحة لمقدمي الخدمات فقط',
                ],
            ]);
        }

        return (int) $providerId;
    }
    
    /**
     * Return the authenticated beneficiary user ID.
     *
     * The identity comes exclusively from the PHP session
     * and is verified against MariaDB.
     */
    public static function requireBeneficiary(): int
    {
        self::start();

        $userId = (int) ($_SESSION['user_id'] ?? 0);

        if ($userId <= 0) {
            Response::json(401, [
                'success' => false,
                'error' => [
                    'code' => 'UNAUTHENTICATED',
                    'message' => 'يرجى تسجيل الدخول أولاً',
                ],
            ]);
        }

        $db = Database::connect();

        $stmt = $db->prepare(
            'SELECT id
             FROM users
             WHERE id = ?
               AND user_type = ?
             LIMIT 1'
        );

        $stmt->execute([
            $userId,
            'beneficiary',
        ]);

        $beneficiaryId = $stmt->fetchColumn();

        if ($beneficiaryId === false) {
            Response::json(403, [
                'success' => false,
                'error' => [
                    'code' => 'FORBIDDEN',
                    'message' => 'هذه العملية متاحة للمستفيدين فقط',
                ],
            ]);
        }

        return (int) $beneficiaryId;
    }

}
