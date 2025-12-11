<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Validator\Constraints\Collection;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Throwable;

/**
 * Сервіс для комплексної валідації вхідних даних запиту.
 * Включає перевірку наявності полів та валідацію за допомогою Symfony Constraints.
 */
class RequestCheckerService
{
    private ValidatorInterface $validator;

    public function __construct(ValidatorInterface $validator)
    {
        $this->validator = $validator;
    }

    /**
     * Перевіряє наявність усіх обов'язкових полів у масиві.
     *
     * @param array $content Вхідні дані (зазвичай з тіла запиту).
     * @param array $fields Масив назв полів, які є обов'язковими.
     * @return bool
     * @throws BadRequestHttpException Якщо відсутні обов'язкові поля.
     */
    public function check(array $content, array $fields): bool
    {
        $missedFields = [];

        if (empty($content)) {
            // Використовуємо 400 Bad Request, якщо тіло запиту порожнє.
            throw new BadRequestHttpException('Empty request content.', null, Response::HTTP_BAD_REQUEST);
        }

        foreach ($fields as $field) {
            // Перевіряємо, чи поле відсутнє, або якщо воно рядок, чи воно порожнє.
            if (!isset($content[$field]) || (is_string($content[$field]) && trim($content[$field]) === '')) {
                $missedFields[] = $field;
            }
        }

        if (!empty($missedFields)) {
            throw new BadRequestHttpException(
                'Required fields are missed: ' . implode(', ', $missedFields),
                null,
                Response::HTTP_BAD_REQUEST
            );
        }

        return true;
    }

    /**
     * Виконує деталізовану валідацію даних за допомогою Symfony Constraints.
     *
     * @param array|object $data Дані для валідації.
     * @param array|null $constraints Масив правил валідації Collection.
     * @param bool $removeSquareBracketFromPropertyPath Чи видаляти квадратні дужки з шляхів властивостей.
     * @return void
     * @throws UnprocessableEntityHttpException Якщо валідація не пройшла.
     */
    public function validateRequestDataByConstraints(
        array|object $data,
        ?array $constraints = null,
        bool $removeSquareBracketFromPropertyPath = false
    ): void {
        $constraintsObject = !empty($constraints) ? new Collection($constraints) : null;
        $errors = $this->validator->validate($data, $constraintsObject);

        if (count($errors) === 0) {
            return;
        }

        $validationErrors = [];
        foreach ($errors as $error) {
            $propertyPath = $error->getPropertyPath();
            $message = $error->getMessage();

            // Обробка шляху властивості
            if ($removeSquareBracketFromPropertyPath) {
                // Видаляємо дужки [імена] або просто [0]
                $key = preg_replace('/\[.*?\]/', '', $propertyPath);
            } else {
                // Замінюємо [ та ] на порожній рядок
                $key = str_replace(['[', ']'], ['', ''], $propertyPath);
            }

            // Групування помилок: якщо для одного поля є кілька помилок
            if (isset($validationErrors[$key])) {
                if (!is_array($validationErrors[$key])) {
                    $validationErrors[$key] = [$validationErrors[$key]];
                }
                $validationErrors[$key][] = $message;
            } else {
                $validationErrors[$key] = $message;
            }
        }

        // Кидаємо виняток, який буде перехоплений RuntimeConstraintExceptionListener (що ви створили)
        throw new UnprocessableEntityHttpException(
            json_encode($validationErrors),
            null,
            Response::HTTP_UNPROCESSABLE_ENTITY
        );
    }

    /**
     * Вбудований метод валідації, заснований на простих правилах.
     * Може використовуватися як альтернатива/доповнення до валідатора Symfony.
     *
     * @param array $data Вхідні дані.
     * @param array $rules Правила валідації (required, type, min/max_length, regex).
     * @return array Масив знайдених помилок.
     */
    public function validate(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $rule) {

            // 1. Перевірка на обов'язковість (required)
            if (!empty($rule['required'])) {
                $isMissingOrEmpty = !isset($data[$field]);
                $value = $data[$field] ?? null;

                if (is_string($value) && trim($value) === '') {
                    $isMissingOrEmpty = true;
                }

                if ($isMissingOrEmpty) {
                    $errors[$field][] = 'This field is required.';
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
                            // Використовуємо перевірку filter_var для рядків, які мають бути числами
                            if (!is_int($value) && filter_var($value, FILTER_VALIDATE_INT) === false && !is_null($value)) {
                                $isValidType = false;
                            }
                            break;

                        case 'float':
                        case 'decimal':
                            if (!is_float($value) && !is_int($value) && filter_var($value, FILTER_VALIDATE_FLOAT) === false && !is_null($value)) {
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
                            // Додатково перевіряємо, чи не є рядок "true"/"false" тощо, якщо не bool
                            if (!is_bool($value) && filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) === null && !is_null($value)) {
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
                if (is_string($value)) {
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
                    // Перевіряємо, чи коректний формат regex, щоб уникнути фатальної помилки
                    if (@preg_match($rule['regex'], $value) === false) {
                        // Якщо regex некоректний, логуємо помилку або ігноруємо
                    } elseif (!preg_match($rule['regex'], $value)) {
                        $errors[$field][] = "The format of this field is invalid.";
                    }
                }
            }
        }

        if (!empty($errors)) {
            // Кидаємо виняток, якщо є помилки валідації
            throw new UnprocessableEntityHttpException(
                json_encode($errors),
                null,
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        return $errors;
    }
}