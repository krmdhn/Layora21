<?php
// backend/helpers/validation.php
// Layora21 Logistics System — Input Validation Helpers
// Requirements: 12.3, 12.4

/**
 * Check that all required fields are present and non-empty in $data.
 *
 * @param array $fields List of required field names
 * @param array $data   Input data array (e.g. parsed JSON body)
 * @return string|null  Null if all fields valid, or the name of the first missing/empty field
 */
function requireFields(array $fields, array $data): ?string {
    foreach ($fields as $field) {
        if (!isset($data[$field]) || $data[$field] === '' || $data[$field] === null) {
            return $field;
        }
    }
    return null;
}

/**
 * Validate that a string value does not exceed a maximum length.
 *
 * @param string $value     The value to validate
 * @param int    $max       Maximum allowed length in characters
 * @param string $fieldName Human-readable field name for error messages
 * @return string|null      Null if valid, error message string if invalid
 */
function validateLength(string $value, int $max, string $fieldName): ?string {
    if (mb_strlen($value) > $max) {
        return "Field '$fieldName' tidak boleh melebihi $max karakter.";
    }
    return null;
}

/**
 * Validate that a value is an integer within [min, max] bounds.
 *
 * @param mixed  $value     The value to validate (will be cast to int for comparison)
 * @param int    $min       Minimum allowed value (inclusive)
 * @param int    $max       Maximum allowed value (inclusive)
 * @param string $fieldName Human-readable field name for error messages
 * @return string|null      Null if valid, error message string if invalid
 */
function validateInt(mixed $value, int $min, int $max, string $fieldName): ?string {
    if (!is_numeric($value)) {
        return "Field '$fieldName' harus berupa angka.";
    }
    $intVal = (int) $value;
    if ($intVal < $min || $intVal > $max) {
        return "Field '$fieldName' harus antara $min dan " . number_format($max, 0, ',', '.') . ".";
    }
    return null;
}
