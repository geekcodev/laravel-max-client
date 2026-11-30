---
tags: [ logging, middleware, redirect, level, masking, webapp, tests, gate ]
date: 2026-11-30
---

## Проблема

Интегратор сообщил `production.ERROR: MAX response ... status: 302` на POST-запросе подтверждения контакта: это штатный
redirect на следующий экран мини-приложения. `LogMaxRequestsMiddleware::logResponse()` раскладывал уровни как
`isSuccessful() ? info : (isClientError() ? warning : error)`: 2xx покрывались, 4xx — warning, а 1xx/3xx проваливались
в `error`. При `LOG_STACK=daily,alert` каждая авторизация мини-приложения уходила в `AlertEmailHandler` (порог Error).

## Решение

- Уровень: `match (true)` — `isServerError()` → `error`, `isClientError()` → `warning`, иначе `info`. 3xx больше не
  считается сбоем.
- URL: новый `logUrl()` прогоняет query через `maskSensitiveData()` (рекурсивно) и собирает URL заново (RFC3986). В
  список чувствительных ключей добавлены `webappdata` и `hash`: `WebAppData` несёт пользователя и подписанный hash
  мини-приложения (живёт `webapp.max_age`, по умолчанию 86400 с), логировать его нельзя (A09).
- Документация: README (раздел «Логирование»), `examples/logging.php`, комментарий `config/laravel-max-client.php`.

## Тесты

Новые: `testRedirectResponseIsLoggedAsInfo` (302 → info), `testMasksSensitiveQueryParametersInUrl` (WebAppData/hash
маскируются, обычные параметры остаются). Полный прогон: 395 тестов / 1027 утверждений.

## Нюансы

- Маскирование query пересобирает строку в RFC3986: порядок параметров сохраняется, кодировка может отличаться от
  исходной — для диагностики неважно.
- Ключ `hash` маскируется и в теле апдейта: для разбора инцидентов поле не нужно, а как артефакт подписи опасно.
- Интегратору после релиза нужен bump зависимости и передеплой; до этого у него остаётся прежняя раскладка уровней.

## Gate

- `php-cs-fixer --dry-run`: 0 из 80 файлов.
- PHPStan max: 0 ошибок (`--memory-limit=1G`: в `php:8.4-cli` дефолтных 128M не хватает).
- PHPUnit: 395 тестов / 1027 утверждений, зелёные.
- Покрытие: 96.99% строк (1417/1461), методы 89.72%, порог 95% пройден (`laravel-max-client-app` с Xdebug).
- `composer audit`: 0 уязвимостей. До этого локальный dev-lock держал `symfony/*` 8.1.10/8.1.11 с advisories от
  2026-11-25; обновлены до 8.2.0 (`composer update symfony/... --with-all-dependencies`). `composer.lock` в пакете в
  `.gitignore`, поэтому в коммит попадает только код.
- Интеграционный смоук (`--group integration`) не запускался: в окружении нет `MAX_API_TOKEN`.
