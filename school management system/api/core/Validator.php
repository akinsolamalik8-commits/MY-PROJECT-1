<?php
declare(strict_types=1);

/**
 * Small server-side validator.   Validator::check($input, ['field' => 'required|string|max:60'])
 * returns [cleanData, errors].  Client-side checks exist for convenience only - this is the real gate.
 */
final class Validator
{
    /** @return array{0:array<string,mixed>,1:array<string,string>} */
    public static function check(array $input, array $rules): array
    {
        $clean  = [];
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $rules_ = explode('|', $ruleString);
            $value  = $input[$field] ?? null;
            if (is_string($value)) {
                $value = trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
            }

            if ($value === null || $value === '') {
                if (in_array('required', $rules_, true)) {
                    $errors[$field] = 'This field is required.';
                } else {
                    $clean[$field] = null;
                }
                continue;
            }

            foreach ($rules_ as $rule) {
                if ($rule === 'required' || $rule === '') {
                    continue;
                }
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
                $problem = self::apply($name, $arg, $value);
                if ($problem !== null) {
                    $errors[$field] = $problem;
                    break;
                }
            }

            if (!isset($errors[$field])) {
                if (in_array('phone', $rules_, true)) {
                    $value = preg_replace('/[^\d+]/', '', (string) $value);
                }
                if (in_array('email', $rules_, true)) {
                    $value = strtolower((string) $value);
                }
                if (in_array('int', $rules_, true) || in_array('exists_region', $rules_, true)) {
                    $value = (int) $value;
                }
                $clean[$field] = $value;
            }
        }
        return [$clean, $errors];
    }

    private static function apply(string $rule, ?string $arg, mixed $value): ?string
    {
        switch ($rule) {
            case 'string':
                return is_string($value) ? null : 'Invalid text.';
            case 'max':
                return mb_strlen((string) $value) > (int) $arg ? "Must not be longer than {$arg} characters." : null;
            case 'min':
                return mb_strlen((string) $value) < (int) $arg ? "Must be at least {$arg} characters." : null;
            case 'name':
                return preg_match("/^[\p{L}][\p{L}\p{M} '.\-]*$/u", (string) $value) ? null : 'Use letters, spaces, hyphens and apostrophes only.';
            case 'email':
                return filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Enter a valid email address.';
            case 'phone':
                $digits = preg_replace('/\D/', '', (string) $value);
                return (preg_match('/^\+?[\d\s\-()]{7,20}$/', (string) $value) && strlen($digits) >= 7 && strlen($digits) <= 15)
                    ? null : 'Enter a valid phone number (7-15 digits).';
            case 'date':
                return self::parseDate($value) ? null : 'Enter a valid date (YYYY-MM-DD).';
            case 'dob':
                $d = self::parseDate($value);
                if (!$d) {
                    return 'Enter a valid date (YYYY-MM-DD).';
                }
                $today = new DateTimeImmutable('today');
                if ($d > $today) {
                    return 'Date of birth cannot be in the future.';
                }
                if ($d < $today->modify('-130 years')) {
                    return 'Date of birth is not realistic.';
                }
                return null;
            case 'in':
                return in_array((string) $value, explode(',', (string) $arg), true) ? null : 'Choose one of the listed options.';
            case 'numeric':
                return is_numeric($value) ? null : 'Must be a number.';
            case 'int':
                return (is_int($value) || (is_string($value) && preg_match('/^-?\d+$/', $value))) ? null : 'Must be a whole number.';
            case 'between':
                [$lo, $hi] = array_map('intval', explode(',', (string) $arg));
                return ((int) $value >= $lo && (int) $value <= $hi) ? null : "Must be between {$lo} and {$hi}.";
            case 'exists_region':
                if (!(is_int($value) || (is_string($value) && ctype_digit($value)))) {
                    return 'Choose a valid option.';
                }
                return Db::count('SELECT COUNT(*) FROM regions WHERE id = ? AND is_active = 1', [(int) $value]) > 0
                    ? null : 'Choose a valid option.';
        }
        return null;
    }

    public static function parseDate(mixed $value): ?DateTimeImmutable
    {
        if (!is_string($value)) {
            return null;
        }
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return ($d && $d->format('Y-m-d') === $value) ? $d : null;
    }
}
