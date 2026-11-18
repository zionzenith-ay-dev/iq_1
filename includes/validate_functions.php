<?php
/**
 * IQSkool — input validation with a rules array. Returns [clean data, errors].
 * Rules: required, string, email, phone, int, min:N, max:N, in:a|b|c
 * Spec: docs/build-guide.md §4
 */
declare(strict_types=1);

/** @return array{0:array,1:array<string,string>} */
function validate(array $input, array $rules): array
{
    $clean = [];
    $errors = [];
    foreach ($rules as $field => $ruleString) {
        $value = isset($input[$field]) ? trim((string) $input[$field]) : '';
        $fieldRules = explode('|', $ruleString);
        $required = in_array('required', $fieldRules, true);
        if ($value === '') {
            if ($required) {
                $errors[$field] = t('common.validation.required');
            }
            $clean[$field] = null;
            continue;
        }
        foreach ($fieldRules as $rule) {
            [$name, $arg] = array_pad(explode(':', $rule, 2), 2, null);
            $failed = match ($name) {
                'email' => filter_var($value, FILTER_VALIDATE_EMAIL) === false,
                'phone' => !preg_match('/^\+?[0-9 ()-]{7,20}$/', $value),
                'int'   => filter_var($value, FILTER_VALIDATE_INT) === false,
                'min'   => mb_strlen($value) < (int) $arg,
                'max'   => mb_strlen($value) > (int) $arg,
                'in'    => !in_array($value, explode(',', (string) $arg), true),
                default => false,
            };
            if ($failed) {
                $errors[$field] = t('common.validation.' . $name, ['n' => (string) $arg]);
                break;
            }
        }
        $clean[$field] = in_array('int', $fieldRules, true) ? (int) $value : $value;
    }
    return [$clean, $errors];
}
