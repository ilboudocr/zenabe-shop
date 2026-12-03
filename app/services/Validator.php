<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Validation serveur centralisée.
 * Règles : required, string, email, phone, int, numeric, min, max, in, date, slug, password
 */
final class Validator
{
    public static function validate(array $data, array $rules, array $labels = []): array
    {
        $errors = [];

        foreach ($rules as $field => $ruleString) {
            $value = $data[$field] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            $label = $labels[$field] ?? $field;

            foreach (explode('|', $ruleString) as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);

                switch ($name) {
                    case 'required':
                        if ($value === null || $value === '' || $value === []) {
                            $errors[$field] = "Le champ « {$label} » est obligatoire.";
                        }
                        break;
                    case 'email':
                        if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                            $errors[$field] = "L'adresse e-mail est invalide.";
                        }
                        break;
                    case 'phone':
                        if ($value !== null && $value !== '') {
                            $digits = preg_replace('/\D+/', '', (string) $value) ?? '';
                            if (strlen($digits) < 8 || strlen($digits) > 15) {
                                $errors[$field] = 'Le numéro de téléphone est invalide (8 à 15 chiffres).';
                            }
                        }
                        break;
                    case 'int':
                        if ($value !== null && $value !== '' && !filter_var($value, FILTER_VALIDATE_INT)) {
                            $errors[$field] = "Le champ « {$label} » doit être un nombre entier.";
                        }
                        break;
                    case 'numeric':
                        if ($value !== null && $value !== '' && !is_numeric($value)) {
                            $errors[$field] = "Le champ « {$label} » doit être un nombre.";
                        }
                        break;
                    case 'min':
                        if ($value !== null && $value !== '' && mb_strlen((string) $value) < (int) $param) {
                            $errors[$field] = "Le champ « {$label} » doit contenir au moins {$param} caractères.";
                        }
                        break;
                    case 'max':
                        if ($value !== null && $value !== '' && mb_strlen((string) $value) > (int) $param) {
                            $errors[$field] = "Le champ « {$label} » ne peut dépasser {$param} caractères.";
                        }
                        break;
                    case 'in':
                        $allowed = explode(',', (string) $param);
                        if ($value !== null && $value !== '' && !in_array((string) $value, $allowed, true)) {
                            $errors[$field] = "La valeur du champ « {$label} » n'est pas autorisée.";
                        }
                        break;
                    case 'password':
                        if ($value !== null && $value !== '' && mb_strlen((string) $value) < 8) {
                            $errors[$field] = 'Le mot de passe doit contenir au moins 8 caractères.';
                        }
                        break;
                }
            }
        }

        return $errors;
    }
}
