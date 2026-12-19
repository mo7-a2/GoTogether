<?php
/**
 * GoTogether — Validator
 * Path: app/Core/Validator.php
 *
 * Responsibility: server-side validation with field-level error messages.
 * Rules (pipe-separated strings) supported in P2:
 *   required | email | min:N | max:N | in:a,b,c | matches:field | regex:/…/
 *   phone        → optional +, digits, 8–15 chars
 * Returns array of errors keyed by field; empty array = valid.
 *
 * Dependencies: none.
 */

declare(strict_types=1);

namespace App\Core;

class Validator
{
    /**
     * @param array<string, mixed>  $data
     * @param array<string, string> $rules  field => "rule|rule|…"
     * @return array<string, string> field errors
     */
    public static function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $value = $data[$field] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            $label = ucwords(str_replace(['_', '.'], ' ', $field));

            foreach (explode('|', $ruleString) as $rule) {
                if ($rule === '') {
                    continue;
                }
                [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);

                $isEmpty = ($value === null || $value === '' || (is_array($value) && $value === []));

                if ($name !== 'required' && $isEmpty) {
                    continue; // non-required rules are skipped for empty values
                }

                switch ($name) {
                    case 'required':
                        if ($isEmpty) {
                            $errors[$field] = "{$label} is required.";
                        }
                        break;

                    case 'email':
                        if (!is_string($value) || filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                            $errors[$field] = 'Please enter a valid email address.';
                        }
                        break;

                    case 'min':
                        if (!is_string($value) || mb_strlen($value) < (int)$arg) {
                            $errors[$field] = "{$label} must be at least {$arg} characters.";
                        }
                        break;

                    case 'max':
                        if (!is_string($value) || mb_strlen($value) > (int)$arg) {
                            $errors[$field] = "{$label} must be at most {$arg} characters.";
                        }
                        break;

                    case 'in':
                        if (!in_array((string)$value, explode(',', (string)$arg), true)) {
                            $errors[$field] = "{$label} contains an invalid value.";
                        }
                        break;

                    case 'matches':
                        if ((string)$value !== (string)($data[$arg] ?? null)) {
                            $errors[$field] = "{$label} does not match.";
                        }
                        break;

                    case 'phone':
                        if (!is_string($value) || preg_match('/^\+?[0-9]{8,15}$/', $value) !== 1) {
                            $errors[$field] = 'Please enter a valid phone number (digits, optional leading +).';
                        }
                        break;

                    case 'regex':
                        $pattern = is_string($arg) ? $arg : '';
                        if ($pattern !== '' && @preg_match($pattern, (string)$value) !== 1) {
                            $errors[$field] = "{$label} has an invalid format.";
                        }
                        break;
                }

                if (isset($errors[$field])) {
                    break; // report the first error per field
                }
            }
        }

        return $errors;
    }
}
