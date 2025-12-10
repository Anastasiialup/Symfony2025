<?php

namespace App\EventListener;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Validator\ConstraintViolationList;
use Throwable;

class RuntimeConstraintExceptionListener
{
    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        $code = $this->getCode($exception);
        $errors = $this->getErrors($exception);

        // Якщо помилка не є помилкою 500, ми її форматуємо
        if (!($exception instanceof HttpExceptionInterface && $code >= 500)) {
            $event->setResponse(new JsonResponse([
                "data" => [
                    "code" => $code,
                    "errors" => $errors
                ]
            ], $code));
        }
        // Інакше залишаємо стандартну обробку Symfony для 500
    }

    /**
     * @param Throwable $exception
     * @return int
     */
    public function getCode(Throwable $exception): int
    {
        // Використовуємо getStatusCode() для HTTP-винятків
        if ($exception instanceof HttpExceptionInterface) {
            return array_key_exists($exception->getStatusCode(), Response::$statusTexts) ?
                $exception->getStatusCode() :
                Response::HTTP_UNPROCESSABLE_ENTITY; // 422
        }

        // Для інших винятків намагаємося використати getCode()
        $code = $exception->getCode();
        return array_key_exists($code, Response::$statusTexts) ?
            $code :
            Response::HTTP_UNPROCESSABLE_ENTITY; // 422
    }

    /**
     * @param Throwable $exception
     * @return array
     */
    public function getErrors(Throwable $exception): array
    {
        $errors = [];

        // Обробка помилок валідації (коли валідація проводиться вручну)
        if (method_exists($exception, "getConstraintViolationList") && $exception->getConstraintViolationList() instanceof ConstraintViolationList) {
            return $this->getAssociativeErrorsForConstraintViolationList($exception->getConstraintViolationList(), $errors);
        }

        // Обробка помилок, які ми самі кодуємо в JSON (наприклад, з RequestCheckerService)
        if ($tmpErrors = json_decode($exception->getMessage(), true)) {
            // Перевіряємо, чи це вже наш формат з "data" => ["errors" => ...]
            if (isset($tmpErrors["data"]["errors"])) {
                return $this->getAssociativeErrors($tmpErrors["data"]["errors"], $errors);
            }
            // Або просто масив помилок
            return $this->getAssociativeErrors($tmpErrors, $errors);
        }

        // Обробка простих повідомлень про помилки
        $errors[] = $exception->getMessage();
        return $errors;
    }

    /**
     * Перетворює масив помилок на асоціативний
     * @param array $tmpErrors
     * @param array $errors
     * @return array
     */
    public function getAssociativeErrors(array $tmpErrors, array $errors): array
    {
        foreach ($tmpErrors as $key => $error) {
            if (is_array($error)) {
                // Рекурсивна обробка вкладених масивів
                $errors[$key] = $this->getAssociativeErrors($error, []);
            } else {
                // Додаємо помилку як значення
                $errors[$key] = $error;
            }
        }
        return $errors;
    }

    /**
     * Перетворює ConstraintViolationList на асоціативний масив помилок
     * @param ConstraintViolationList $list
     * @param array $errors
     * @return array
     */
    public function getAssociativeErrorsForConstraintViolationList(ConstraintViolationList $list, array $errors): array
    {
        foreach ($list as $error) {
            $propertyPath = $error->getPropertyPath();
            // Якщо для одного шляху вже є помилка, додаємо її як масив
            if (isset($errors[$propertyPath])) {
                if (!is_array($errors[$propertyPath])) {
                    $errors[$propertyPath] = [$errors[$propertyPath]];
                }
                $errors[$propertyPath][] = $error->getMessage();
            } else {
                $errors[$propertyPath] = $error->getMessage();
            }
        }
        return $errors;
    }
}