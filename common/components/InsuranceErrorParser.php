<?php

namespace common\components;

use backend\modules\policy\models\Company;

/**
 * InsuranceErrorParser - Sug'urta kompaniyalaridan kelgan xatoliklarni
 * o'zbek tiliga tarjima qilish va foydalanuvchilarga tushunarli qilib chiqarish
 *
 * @author Claude AI
 * @version 1.0
 */
class InsuranceErrorParser
{
    /**
     * Xatolik turlari
     */
    const ERROR_TYPE_VEHICLE_NOT_FOUND = 'vehicle_not_found';
    const ERROR_TYPE_DRIVER_NOT_FOUND = 'driver_not_found';
    const ERROR_TYPE_APPLICANT_NOT_FOUND = 'applicant_not_found';
    const ERROR_TYPE_SERVICE_UNAVAILABLE = 'service_unavailable';
    const ERROR_TYPE_VALIDATION_ERROR = 'validation_error';
    const ERROR_TYPE_LICENSE_NOT_FOUND = 'license_not_found';
    const ERROR_TYPE_DOCUMENT_NOT_FOUND = 'document_not_found';
    const ERROR_TYPE_ORGANIZATION_NOT_FOUND = 'organization_not_found';
    const ERROR_TYPE_SYSTEM_ERROR = 'system_error';
    const ERROR_TYPE_PASSPORT_NOT_FOUND = 'passport_not_found';
    const ERROR_TYPE_UNKNOWN = 'unknown';

    /**
     * Kompaniya nomlari
     */
    const COMPANY_MY = Company::COMPANY_MY;
    const COMPANY_EUROASIA = Company::COMPANY_EUROASIA;
    const COMPANY_GROSS = Company::COMPANY_GROSS;
    const COMPANY_ALSKOM = Company::COMPANY_ALSKOM;
    const COMPANY_NEO = Company::COMPANY_NEO;

    /**
     * O'zbekcha xabarlar
     */
    private static $messages = [
        self::ERROR_TYPE_VEHICLE_NOT_FOUND => "Transport vositasi ma`lumotlari topilmadi. Iltimos, texnik passport ma`lumotlarini tekshiring.",
        self::ERROR_TYPE_DRIVER_NOT_FOUND => "Haydovchi ma`lumotlari topilmadi. Iltimos, passport yoki PINFL yoki tug`ilgan kun ma`lumotlarini tekshiring.",
        self::ERROR_TYPE_APPLICANT_NOT_FOUND => "Ariza beruvchi ma`lumotlari topilmadi. Iltimos, shaxsiy ma`lumotlarni tekshiring.",
        self::ERROR_TYPE_SERVICE_UNAVAILABLE => "Tizim vaqtincha ishlamayapti. Iltimos, bir ozdan so`ng qayta urinib ko`ring.",
        self::ERROR_TYPE_VALIDATION_ERROR => "Ma`lumotlarda xatolik bor. Iltimos, barcha maydonlarni to`g'ri to`ldiring.",
        self::ERROR_TYPE_LICENSE_NOT_FOUND => "Haydovchilik guvohnomasi topilmadi. Iltimos, guvohnoma ma`lumotlarini tekshiring.",
        self::ERROR_TYPE_DOCUMENT_NOT_FOUND => "Hujjat ma`lumotlari topilmadi. Iltimos, hujjat ma`lumotlarini tekshiring.",
        self::ERROR_TYPE_ORGANIZATION_NOT_FOUND => "Tashkilot ma`lumotlari topilmadi. Iltimos, INN ma`lumotlarini tekshiring.",
        self::ERROR_TYPE_SYSTEM_ERROR => "Tizimda xatolik yuz berdi. Iltimos, bir ozdan so`ng qayta urinib ko`ring.",
        self::ERROR_TYPE_PASSPORT_NOT_FOUND => "Kiritilgan ma`lumotlar bo`yicha natija topilmadi. Iltimos, passport ma`lumotlarini tekshiring.",
        self::ERROR_TYPE_UNKNOWN => "Noma`lum xatolik yuz berdi. Iltimos, operatorga murojaat qiling.",
    ];

    /**
     * Xatolikni aniqlash va parse qilish uchun pattern'lar
     */
    private static $errorPatterns = [
        // Transport vositasi topilmadi
        self::ERROR_TYPE_VEHICLE_NOT_FOUND => [
            '/GET_VEHICLE returned no data/i',
            '/vehicle not found/i',
            '/Failed to find vehicle/i',
            '/transport vositasi topilmadi/i',
            '/avtomobil topilmadi/i',
        ],
        // Haydovchi topilmadi
        self::ERROR_TYPE_DRIVER_NOT_FOUND => [
            '/Driver summary not found/i',
            '/Failed to find driver/i',
            '/Error while building driver/i',
            '/GET_DRIVERSUMMARY/i',
            '/haydovchi topilmadi/i',
            '/driver not found/i',
            '/person not found/i',
            '/PersonInfo.*Not found/i',
        ],
        // Ariza beruvchi topilmadi
        self::ERROR_TYPE_APPLICANT_NOT_FOUND => [
            '/applicant.*not found/i',
            '/applicant_address/i',
            '/Failed to refresh.*owner data/i',
            '/failed to refresh person/i',
        ],
        // Tizim ishlamayapti
        self::ERROR_TYPE_SERVICE_UNAVAILABLE => [
            '/503 Service Unavailable/i',
            '/external system temporarily unavailable/i',
            '/service unavailable/i',
            '/tizim vaqtincha ishlamayapti/i',
        ],
        // Validatsiya xatoliklari
        self::ERROR_TYPE_VALIDATION_ERROR => [
            '/must submit valid form/i',
            '/cannot be blank/i',
            '/is required/i',
            '/validation error/i',
            '/422\./i',
        ],
        // Guvohnoma topilmadi
        self::ERROR_TYPE_LICENSE_NOT_FOUND => [
            '/driver license is nil/i',
            '/license not found/i',
            '/guvohnoma topilmadi/i',
        ],
        // Hujjat topilmadi
        self::ERROR_TYPE_DOCUMENT_NOT_FOUND => [
            '/driver document is nil/i',
            '/document not found/i',
            '/hujjat topilmadi/i',
        ],
        // Tashkilot topilmadi
        self::ERROR_TYPE_ORGANIZATION_NOT_FOUND => [
            '/organization is nil/i',
            '/organization not found/i',
            '/tashkilot topilmadi/i',
        ],
        // Passport bo'yicha ma'lumot topilmadi
        self::ERROR_TYPE_PASSPORT_NOT_FOUND => [
            '/Данных по предоставленным параметрам не найдено/i',
            '/passport.*not found/i',
            '/person.*not found/i',
            '/fondcode.*404/i',
            '/natija topilmadi/i',
            '/mijoz topilmadi/i',
        ],
        // Tizim xatoligi
        self::ERROR_TYPE_SYSTEM_ERROR => [
            '/ORA-\d+/i',
            '/NULL SELF argument/i',
            '/method dispatch on NULL/i',
            '/internal server error/i',
            '/error.*500/i',
        ],
    ];

    /**
     * Xatolikni parse qilish va o'zbekchaga tarjima qilish
     *
     * @param mixed $error Xatolik (string yoki array)
     * @param string|null $company Kompaniya nomi
     * @return array Standardlashtirilgan xatolik
     */
    public static function parse($error, ?string $company = null): array
    {
        // Agar error string bo'lsa, JSON deb o'qishga harakat qilamiz
        if (is_string($error)) {
            $decoded = json_decode($error, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                $error = $decoded;
            }
        }

        // Xatolik matnini olish
        $errorMessage = self::extractErrorMessage($error);

        // Xatolik turini aniqlash
        $errorType = self::detectErrorType($errorMessage);

        // O'zbekcha xabarni olish
        $uzMessage = self::getUzbekMessage($errorType, $error);

        // Qo'shimcha ma`lumotlarni olish
        $extra = self::extractExtraInfo($error);

        return [
            'success' => false,
            'error_type' => $errorType,
            'message' => $uzMessage,
            'original_message' => $errorMessage,
            'company' => $company,
            'extra' => $extra,
        ];
    }

    /**
     * MY kompaniyasidan kelgan xatolikni parse qilish
     *
     * @param mixed $error
     * @return array
     */
    public static function parseMyError($error): array
    {
        return self::parse($error, self::COMPANY_MY);
    }

    /**
     * EUROASIA kompaniyasidan kelgan xatolikni parse qilish
     *
     * @param mixed $error
     * @return array
     */
    public static function parseEuroasiaError($error): array
    {
        return self::parse($error, self::COMPANY_EUROASIA);
    }

    /**
     * Xatolik matnini olish
     *
     * @param mixed $error
     * @return string
     */
    private static function extractErrorMessage($error): string
    {
        if (is_string($error)) {
            return $error;
        }

        if (is_array($error)) {
            // MY format
            if (isset($error['error_message'])) {
                return $error['error_message'];
            }
            // MY format 2
            if (isset($error['result_message'])) {
                return $error['result_message'];
            }
            // EUROASIA format
            if (isset($error['error'])) {
                return $error['error'];
            }
            if (isset($error['message'])) {
                return $error['message'];
            }
            // Umumiy format
            if (isset($error['error_text'])) {
                return $error['error_text'];
            }
        }

        return json_encode($error);
    }

    /**
     * Xatolik turini aniqlash
     *
     * @param string $message
     * @return string
     */
    private static function detectErrorType(string $message): string
    {
        foreach (self::$errorPatterns as $type => $patterns) {
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $message)) {
                    return $type;
                }
            }
        }

        return self::ERROR_TYPE_UNKNOWN;
    }

    /**
     * O'zbekcha xabarni olish
     *
     * @param string $errorType
     * @param mixed $originalError
     * @return string
     */
    private static function getUzbekMessage(string $errorType, $originalError): string
    {
        $baseMessage = self::$messages[$errorType] ?? self::$messages[self::ERROR_TYPE_UNKNOWN];

        // Validatsiya xatoliklari uchun qo'shimcha ma'lumot
        if ($errorType === self::ERROR_TYPE_VALIDATION_ERROR && is_array($originalError)) {
            $fields = self::extractValidationFields($originalError);
            if (!empty($fields)) {
                $baseMessage .= " Quyidagi maydonlarni tekshiring: " . implode(', ', $fields);
            }
        }

        // Haydovchi xatoliklari uchun indeksni ko'rsatish
        if (in_array($errorType, [self::ERROR_TYPE_DRIVER_NOT_FOUND, self::ERROR_TYPE_LICENSE_NOT_FOUND, self::ERROR_TYPE_DOCUMENT_NOT_FOUND])) {
            if (is_array($originalError) && isset($originalError['extra']['driver_index'])) {
                $driverNum = (int)$originalError['extra']['driver_index'] + 1;
                $baseMessage = "{$driverNum}-haydovchi: " . $baseMessage;
            }
        }

        return $baseMessage;
    }

    /**
     * Validatsiya xatoliklaridan maydon nomlarini olish
     *
     * @param array $error
     * @return array
     */
    private static function extractValidationFields($error): array
    {
        $fields = [];
        $message = self::extractErrorMessage($error);

        // "field.name is required" formatidagi xatoliklarni topish
        preg_match_all('/(\w+\.\w+)\s+(?:is required|cannot be blank)/i', $message, $matches);
        if (!empty($matches[1])) {
            $fields = array_merge($fields, $matches[1]);
        }

        // Maydon nomlarini o'zbekchaga tarjima qilish
        $fieldTranslations = [
            'cost.seasonalInsuranceId' => 'Mavsumiy sug\'urta',
            'person.regionId' => 'Viloyat',
            'person.districtId' => 'Tuman',
            'vehicle.govNumber' => 'Davlat raqami',
            'vehicle.techPassport' => 'Texnik passport',
            'driver.pinfl' => 'PINFL',
            'driver.seria' => 'Passport seriyasi',
            'driver.number' => 'Passport raqami',
            'applicant.phone' => 'Telefon raqami',
            'applicant.address' => 'Manzil',
        ];

        return array_map(function($field) use ($fieldTranslations) {
            return $fieldTranslations[$field] ?? $field;
        }, $fields);
    }

    /**
     * Qo'shimcha ma'lumotlarni olish
     *
     * @param mixed $error
     * @return array|null
     */
    private static function extractExtraInfo($error): ?array
    {
        if (!is_array($error)) {
            return null;
        }

        $extra = [];

        // Step ma'lumoti
        if (isset($error['step'])) {
            $extra['step'] = $error['step'];
        }

        // Extra ma'lumotlar
        if (isset($error['extra'])) {
            $extra['details'] = $error['extra'];
        }

        // Error code
        if (isset($error['error'])) {
            $extra['error_code'] = $error['error'];
        }
        if (isset($error['result'])) {
            $extra['result_code'] = $error['result'];
        }

        return !empty($extra) ? $extra : null;
    }

    /**
     * Foydalanuvchiga ko'rsatish uchun oddiy xabar olish
     *
     * @param mixed $error
     * @param string|null $company
     * @return string
     */
    public static function getSimpleMessage($error, ?string $company = null): string
    {
        $parsed = self::parse($error, $company);
        return $parsed['message'];
    }

    /**
     * Xatolikni log qilish uchun formatlash
     *
     * @param mixed $error
     * @param string|null $company
     * @return string
     */
    public static function formatForLog($error, ?string $company = null): string
    {
        $parsed = self::parse($error, $company);

        $logMessage = sprintf(
            "[%s] %s | Type: %s | Original: %s",
            $company ?? 'UNKNOWN',
            $parsed['message'],
            $parsed['error_type'],
            $parsed['original_message']
        );

        if (!empty($parsed['extra'])) {
            $logMessage .= " | Extra: " . json_encode($parsed['extra'], JSON_UNESCAPED_UNICODE);
        }

        return $logMessage;
    }

    /**
     * Bir nechta xatoliklarni parse qilish
     *
     * @param array $errors
     * @param string|null $company
     * @return array
     */
    public static function parseMultiple(array $errors, ?string $company = null): array
    {
        return array_map(function($error) use ($company) {
            return self::parse($error, $company);
        }, $errors);
    }

    /**
     * Xatolik turini tekshirish
     *
     * @param mixed $error
     * @param string $type
     * @return bool
     */
    public static function isErrorType($error, string $type): bool
    {
        $parsed = self::parse($error);
        return $parsed['error_type'] === $type;
    }

    /**
     * Transport vositasi topilmadi xatoligimi?
     *
     * @param mixed $error
     * @return bool
     */
    public static function isVehicleNotFound($error): bool
    {
        return self::isErrorType($error, self::ERROR_TYPE_VEHICLE_NOT_FOUND);
    }

    /**
     * Haydovchi topilmadi xatoligimi?
     *
     * @param mixed $error
     * @return bool
     */
    public static function isDriverNotFound($error): bool
    {
        return self::isErrorType($error, self::ERROR_TYPE_DRIVER_NOT_FOUND);
    }

    /**
     * Tizim ishlamayaptimi?
     *
     * @param mixed $error
     * @return bool
     */
    public static function isServiceUnavailable($error): bool
    {
        return self::isErrorType($error, self::ERROR_TYPE_SERVICE_UNAVAILABLE);
    }

    /**
     * Validatsiya xatosimi?
     *
     * @param mixed $error
     * @return bool
     */
    public static function isValidationError($error): bool
    {
        return self::isErrorType($error, self::ERROR_TYPE_VALIDATION_ERROR);
    }
}