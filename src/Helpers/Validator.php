<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Centralized input validation for asset data.
 *
 * Keeps validation logic out of the controller (SRP)
 * and makes rules reusable across create and update operations (DRY).
 */
class Validator
{
    /** Allowed values for the asset_type field */
    private const VALID_TYPES = [
        'laptop', 'monitor', 'keyboard', 'mouse',
        'headset', 'license', 'server', 'other',
    ];

    /** Allowed values for the status field */
    private const VALID_STATUSES = [
        'available', 'in_use', 'repair', 'retired',
    ];

    /**
     * Validates asset data and returns an array of error messages.
     * Returns an empty array if all data is valid.
     *
     * @param array<string, mixed> $data       The input data to validate
     * @param bool                 $isUpdate   If true, fields are optional (PATCH behavior)
     * @return string[]  List of validation error messages
     */
    public static function validateAsset(array $data, bool $isUpdate = false): array
    {
        $errors = [];

        // On create, required fields must be present
        if (!$isUpdate) {
            $requiredFields = ['asset_type', 'brand', 'model', 'serial_number'];

            foreach ($requiredFields as $field) {
                if (empty($data[$field])) {
                    $errors[] = "Field '{$field}' is required.";
                }
            }
        }

        // Validate asset_type if provided
        if (isset($data['asset_type']) && !in_array($data['asset_type'], self::VALID_TYPES, true)) {
            $errors[] = "Invalid asset type. Allowed: " . implode(', ', self::VALID_TYPES);
        }

        // Validate status if provided
        if (isset($data['status']) && !in_array($data['status'], self::VALID_STATUSES, true)) {
            $errors[] = "Invalid status. Allowed: " . implode(', ', self::VALID_STATUSES);
        }

        // Validate serial_number length
        if (isset($data['serial_number']) && strlen($data['serial_number']) > 100) {
            $errors[] = "Serial number must be 100 characters or less.";
        }

        // Validate purchase_date format if provided
        if (!empty($data['purchase_date'])) {
            $date = \DateTime::createFromFormat('Y-m-d', $data['purchase_date']);

            if (!$date || $date->format('Y-m-d') !== $data['purchase_date']) {
                $errors[] = "Invalid date format. Use YYYY-MM-DD.";
            }
        }

        return $errors;
    }

    /**
     * Sanitizes a string value to prevent XSS.
     * Trims whitespace and converts special characters to HTML entities.
     */
    public static function sanitize(string $value): string
    {
        return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
    }

    /**
     * Sanitizes all string values in an associative array.
     *
     * @param array<string, mixed> $data  Raw input data
     * @return array<string, mixed>       Sanitized data
     */
    public static function sanitizeAll(array $data): array
    {
        $sanitized = [];

        foreach ($data as $key => $value) {
            $sanitized[$key] = is_string($value) ? self::sanitize($value) : $value;
        }

        return $sanitized;
    }
}
