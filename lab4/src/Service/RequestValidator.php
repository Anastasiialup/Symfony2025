<?php

namespace App\Service;

/**
 * Сервіс для базової валідації даних, що приходять у запиті,
 * на основі простих правил (required, type, min/max length).
 */
class RequestValidator
{
    /**
     * Виконує валідацію вхідних даних відповідно до наданих правил.
     * @param array $data Вхідні дані (зазвичай з тіла запиту).
     * @param array $rules Правила валідації.
     * @return array Масив помилок, де ключ - це назва поля, а значення - масив повідомлень про помилки.
     */
    public function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $rule) {

            // 1. Перевірка на обов'язковість (required)
            if (!empty($rule['required'])) {
                $isMissingOrEmpty = !isset($data[$field]);
                $value = $data[$field] ?? null;

                // Додаткова перевірка: якщо це рядок, перевіряємо, чи він не є порожнім або складається лише з пробілів.
                if (is_string($value) && trim($value) === '') {
                    $isMissingOrEmpty = true;
                }

                // Перевірка на відсутність або порожнє значення
                if ($isMissingOrEmpty) {
                    $errors[$field][] = 'This field is required.';
                    // Якщо поле відсутнє, інші перевірки для нього можуть бути пропущені
                    continue;
                }
            }

            // Якщо поле існує, виконуємо перевірку типу та довжини
            if (isset($data[$field])) {
                $value = $data[$field];

                // 2. Перевірка типу (type)
                if (isset($rule['type'])) {
                    $type = $rule['type'];
                    $isValidType = true;

                    switch ($type) {
                        case 'int':
                            if (!is_int($value) && filter_var($value, FILTER_VALIDATE_INT) === false) {
                                $isValidType = false;
                            }
                            break;

                        case 'float':
                        case 'decimal':
                            if (!is_float($value) && !is_int($value) && filter_var($value, FILTER_VALIDATE_FLOAT) === false) {
                                $isValidType = false;
                            }
                            break;

                        case 'string':
                            if (!is_string($value)) {
                                $isValidType = false;
                            }
                            break;

                        case 'bool':
                        case 'boolean':
                            if (!is_bool($value) && filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) === null) {
                                $isValidType = false;
                            }
                            break;

                        case 'array':
                            if (!is_array($value)) {
                                $isValidType = false;
                            }
                            break;
                    }

                    if (!$isValidType) {
                        $errors[$field][] = "This field must be of type '{$type}'.";
                    }
                }

                // 3. Перевірка довжини (тільки для рядків)
                if (isset($rule['type']) && $rule['type'] === 'string') {
                    $stringValue = (string) $value;

                    // Максимальна довжина (max_length)
                    if (isset($rule['max_length'])) {
                        $maxLength = (int)$rule['max_length'];
                        if (mb_strlen($stringValue) > $maxLength) {
                            $errors[$field][] = "This field cannot be longer than $maxLength characters.";
                        }
                    }

                    // Мінімальна довжина (min_length)
                    if (isset($rule['min_length'])) {
                        $minLength = (int)$rule['min_length'];
                        if (mb_strlen($stringValue) < $minLength) {
                            $errors[$field][] = "This field must be at least $minLength characters.";
                        }
                    }
                }

                // 4. Перевірка формату (regex)
                if (isset($rule['regex']) && is_string($value)) {
                    if (!preg_match($rule['regex'], $value)) {
                        $errors[$field][] = "The format of this field is invalid.";
                    }
                }
            }
        }

        return $errors;
    }
}