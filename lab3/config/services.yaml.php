# config/services.yaml
# Це лише необхідні налаштування. Інший вміст config/services.yaml повинен залишатися незмінним.

services:
# 2) Декларація RuntimeConstraintExceptionListener як слухача
App\EventListener\RuntimeConstraintExceptionListener:
tags:
# kernel.exception перехоплює винятки
# priority: 10 гарантує, що він спрацює раніше інших слухачів
- { name: kernel.event_listener, event: kernel.exception, priority: 10 }

# 3) Декларація RequestCheckerService
App\Service\RequestCheckerService:
# Автоматичне підключення залежностей (autowire)

# 4) Декларація ProductService
App\Service\ProductService:
# Автоматичне підключення залежностей (autowire)