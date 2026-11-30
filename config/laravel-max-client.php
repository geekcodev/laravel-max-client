<?php

declare(strict_types=1);

use GeekCo\LaravelMaxClient\Enums\MaxChatPermission;
use GeekCo\LaravelMaxClient\Enums\MaxUserPermission;

return [

    /*
    |--------------------------------------------------------------------------
    | API token
    |--------------------------------------------------------------------------
    |
    | Access token бота. Передаётся в заголовке Authorization без префикса Bearer.
    |
    */

    'api_token' => env('MAX_API_TOKEN', ''),

    /*
    |--------------------------------------------------------------------------
    | Base URI
    |--------------------------------------------------------------------------
    |
    | Базовый URI API MAX. По умолчанию https://platform-api2.max.ru (домен platform-api2).
    |
    */

    'base_uri' => env('MAX_BASE_URI', 'https://platform-api2.max.ru'),

    /*
    |--------------------------------------------------------------------------
    | HTTP client options
    |--------------------------------------------------------------------------
    |
    | Опции Guzzle по умолчанию (используются, если в контейнере не зарегистрирован
    | собственный PSR-18 клиент Psr\Http\Client\ClientInterface).
    |
    */

    'http' => [
        'options' => [
            'timeout' => 30.0,
            'connect_timeout' => 10.0,
            'verify' => true,
            'http_errors' => false,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Retry strategy
    |--------------------------------------------------------------------------
    |
    | Экспоненциальный бэкофф: 429 / 5xx / сетевые сбои / attachment.not.ready.
    |
    */

    'retry' => [
        'max_attempts' => (int) env('MAX_RETRY_MAX_ATTEMPTS', 3),
        'base_delay_seconds' => (float) env('MAX_RETRY_BASE_DELAY', 1.0),
        'max_delay_seconds' => (float) env('MAX_RETRY_MAX_DELAY', 30.0),
        'factor' => (float) env('MAX_RETRY_FACTOR', 2.0),
        'retry_on_non_idempotent' => filter_var(
            env('MAX_RETRY_ON_NON_IDEMPOTENT', false),
            FILTER_VALIDATE_BOOLEAN,
        ),
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate limit
    |--------------------------------------------------------------------------
    |
    | Token bucket 2 req/s на диалог/чат/канал (лимит API MAX).
    |
    */

    'rate_limit' => [
        'tokens_per_second' => (float) env('MAX_RATE_LIMIT_TOKENS_PER_SECOND', 2.0),
        'max_tokens' => (float) env('MAX_RATE_LIMIT_MAX_TOKENS', 2.0),
    ],

    /*
    |--------------------------------------------------------------------------
    | Global rate limit
    |--------------------------------------------------------------------------
    |
    | Глобальный token bucket 30 req/s на весь API (platform-api2.max.ru),
    | применяется к каждому запросу, включая ретраи и загрузку медиа.
    | При исчерпании запрос ожидает пополнения бакета (ядро HttpClient).
    |
    */

    'global_rate_limit' => [
        'tokens_per_second' => (float) env('MAX_GLOBAL_RATE_LIMIT_TOKENS_PER_SECOND', 30.0),
        'max_tokens' => (float) env('MAX_GLOBAL_RATE_LIMIT_MAX_TOKENS', 30.0),
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook
    |--------------------------------------------------------------------------
    |
    | Роут регистрируется только при enabled=true и заданном secret (fail-closed).
    | allowed_hosts — allow-list хостов для подписок/загрузок (пусто — разрешены только
    | домены API MAX, https://).
    |
    */

    'webhook' => [
        'enabled' => filter_var(env('MAX_WEBHOOK_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'secret' => env('MAX_WEBHOOK_SECRET', ''),
        'queue' => env('MAX_WEBHOOK_QUEUE', 'default'),
        'path' => env('MAX_WEBHOOK_PATH', '/max/webhook'),
        'middleware' => ['throttle:60,1'],
        'allowed_hosts' => [],

        /*
         |--------------------------------------------------------------------------
         | Типы апдейтов для webhook-подписки
         |--------------------------------------------------------------------------
         |
         | max:subscribe передаёт их в update_types при создании подписки. Строка через
         | запятую (env MAX_WEBHOOK_UPDATE_TYPES) либо массив в конфиге; пустое значение —
         | дефолтный список пакета (Config::DEFAULT_WEBHOOK_UPDATE_TYPES, 13 типов).
         | Фильтр действует только на доставку подписки — Long Polling типы не фильтрует.
         |
         */

        'update_types' => env('MAX_WEBHOOK_UPDATE_TYPES'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Long Polling
    |--------------------------------------------------------------------------
    |
    | Только для локальной разработки: вебхук требует публичного домена с HTTPS
    | и доверенным CA. Активная webhook-подписка отключает Long Polling.
    | Запуск: php artisan max:listen (--once — одна партия апдейтов).
    |
    */

    'long_polling' => [
        'limit' => (int) env('MAX_POLLING_LIMIT', 100),
        'timeout' => (int) env('MAX_POLLING_TIMEOUT', 30),
        'break_on_failure' => filter_var(env('MAX_POLLING_BREAK_ON_FAILURE', true), FILTER_VALIDATE_BOOLEAN),
    ],

    /*
    |--------------------------------------------------------------------------
    | WebAppData (мини-приложение)
    |--------------------------------------------------------------------------
    |
    | Верификация стартовых данных мини-приложения (HMAC-SHA256, ядро
    | WebAppDataValidator). max_age — срок жизни auth_date в секундах
    | (replay-защита; 0 — не проверять свежесть).
    |
    | strict — если true, middleware max.webapp возвращает 403 при открытии
    | без валидного WebAppData. session — имена ключей сессии, в которые
    | middleware кладёт user_id/chat_id; contact_confirmed — ключ флага
    | подтверждённого контакта (значение — user_id, WebAppSession::confirm()).
    |
    | Подтверждённый контакт из моста window.WebApp.requestContact() пакет
    | сохраняет в max_users.phone с phone_verified_at через
    | PersistWebAppContactPhoneListener. Отдельной настройки нет: контакт уже
    | проверен подписью WebAppContactVerifier.
    |
    */

    'webapp' => [
        'max_age' => (int) env('MAX_WEBAPP_MAX_AGE', 86400),
        'strict' => filter_var(env('MAX_WEBAPP_STRICT', false), FILTER_VALIDATE_BOOLEAN),
        'session' => [
            'user_id' => (string) env('MAX_WEBAPP_SESSION_USER_ID', 'user_id'),
            'chat_id' => (string) env('MAX_WEBAPP_SESSION_CHAT_ID', 'chat_id'),
            'contact_confirmed' => (string) env('MAX_WEBAPP_SESSION_CONTACT_CONFIRMED', 'contact_confirmed'),
        ],
        'frame_ancestors' => [
            'enabled' => filter_var(env('MAX_WEBAPP_CSP_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
            'hosts' => array_values(array_filter(array_map(
                'trim',
                explode(',', (string) env('MAX_WEBAPP_FRAME_ANCESTORS', 'https://max.ru,https://web.max.ru')),
            ))),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Реестр пользователей (max_users)
    |--------------------------------------------------------------------------
    |
    | При chats.enabled=true пакет создаёт/обновляет записи в max_users
    | при получении bot_added/bot_started с объектом user. Таблица создаётся
    | миграцией пакета, публикация не требуется. model — класс модели
    | (для переопределения).
    |
    */

    'users' => [
        'model' => (string) env('MAX_USERS_MODEL', \GeekCo\LaravelMaxClient\Models\MaxUser::class),
        'profile_from_active_chats' => filter_var(env('MAX_USERS_PROFILE_FROM_ACTIVE_CHATS', true), FILTER_VALIDATE_BOOLEAN),
        'profile_batch_size' => (int) env('MAX_USERS_PROFILE_BATCH_SIZE', 50),
        'profile_check_interval' => (int) env('MAX_USERS_PROFILE_CHECK_INTERVAL', 86400),
    ],

    /*
    |--------------------------------------------------------------------------
    | Реестр чатов (max_chats)
    |--------------------------------------------------------------------------
    |
    | Готовая реализация документированной практики MAX: chat_id хранить через
    | подписку на bot_added/bot_started (getChats удалён в ядре v2.0.0). При enabled=true
    | пакет регистрирует слушателя MaxUpdateReceived, который обновляет таблицу
    | max_chats (одна строка на чат), связи с пользователями — в max_chat_users,
    | профили — в max_users. Миграции подгружаются провайдером из каталога
    | database/migrations пакета, публикация не нужна: php artisan migrate.
    | model — класс модели чата, chat_users_model — класс модели связи
    | (для переопределения).
    |
    */

    'chats' => [
        'enabled' => filter_var(env('MAX_CHATS_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'model' => (string) env('MAX_CHATS_MODEL', \GeekCo\LaravelMaxClient\Models\MaxChat::class),
        'chat_users_model' => (string) env('MAX_CHAT_USERS_MODEL', \GeekCo\LaravelMaxClient\Models\MaxChatUser::class),
        'fetch_metadata' => filter_var(env('MAX_CHATS_FETCH_METADATA', true), FILTER_VALIDATE_BOOLEAN),
        // Прежнее имя MAX_CHATS_TITLE_CHECK_INTERVAL действовало в v1.1.4, поэтому
        // остаётся рабочим, пока новое не задано. Пустая строка в .env — это «не
        // задано» (так заполнен .env.example), а явный 0 («проверять всегда») — это
        // значение, и оно побеждает прежнее имя.
        'chat_check_interval' => (int) (\in_array(env('MAX_CHATS_CHAT_CHECK_INTERVAL'), [null, ''], true)
            ? env('MAX_CHATS_TITLE_CHECK_INTERVAL', 0)
            : env('MAX_CHATS_CHAT_CHECK_INTERVAL')),
    ],

    /*
    |--------------------------------------------------------------------------
    | Права на локальные записи (Policy)
    |--------------------------------------------------------------------------
    |
    | Пакет регистрирует Gate::policy для моделей users.model и chats.model.
    | Код ресурса (max_user / max_chat) — префикс permission-строки, ability —
    | view.any / view / edit / delete / manage. Значения проверяются через
    | Gate::forUser(...)->allows(), поэтому работают spatie/laravel-permission и
    | обычные Gate::define. Управление записью (edit/delete) и синхронизация
    | (manage) разделены. Создание в контракт не входит: реестр наполняется
    | вебхуками, ручное создание пакетом не поддерживается.
    |
    | ability view.any хранится ключом view_any, потому что точка в ключе
    | массива ломает доступ через config().
    |
    */

    'permissions' => [
        'max_user' => [
            'view_any' => (string) env('MAX_PERMISSION_USER_VIEW_ANY', MaxUserPermission::ViewAny->value),
            'view' => (string) env('MAX_PERMISSION_USER_VIEW', MaxUserPermission::View->value),
            'edit' => (string) env('MAX_PERMISSION_USER_EDIT', MaxUserPermission::Edit->value),
            'delete' => (string) env('MAX_PERMISSION_USER_DELETE', MaxUserPermission::Delete->value),
            'manage' => (string) env('MAX_PERMISSION_USER_MANAGE', MaxUserPermission::Manage->value),
        ],
        'max_chat' => [
            'view_any' => (string) env('MAX_PERMISSION_CHAT_VIEW_ANY', MaxChatPermission::ViewAny->value),
            'view' => (string) env('MAX_PERMISSION_CHAT_VIEW', MaxChatPermission::View->value),
            'edit' => (string) env('MAX_PERMISSION_CHAT_EDIT', MaxChatPermission::Edit->value),
            'delete' => (string) env('MAX_PERMISSION_CHAT_DELETE', MaxChatPermission::Delete->value),
            'manage' => (string) env('MAX_PERMISSION_CHAT_MANAGE', MaxChatPermission::Manage->value),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Logging
    |--------------------------------------------------------------------------
    |
    | Логирование HTTP-запросов/ответов (middleware max.log) и обработки
    | апдейтов. По умолчанию выключено (fail-safe, без накладных расходов).
    |
    | При enabled=true пакет автоматически подключает middleware к роуту вебхука;
    | для остальных роутов (например, /webapp) подключай alias 'max.log'
    | вручную в списке middleware роута.
    |
    | channel — канал Laravel; если не определён — fallback_channel, затем stack.
    | Уровни ответа: 2xx/3xx → info, 4xx → warning, 5xx → error (3xx — штатный
    | POST-redirect-GET мини-приложений, не сбой).
    | log_request_body / log_response_body — включать тело (OWASP A09: тело и
    | возможные секреты логируются только при явном включении). Секретные ключи
    | в теле и query (token, secret, password, WebAppData, hash и т.п.) всегда
    | маскируются.
    | exclude_*_paths — пути, для которых тело/логирование пропускается
    | (LIKE-сравнение по подстроке, как в Laravel request path()).
    |
    */

    'logging' => [
        'enabled' => filter_var(env('MAX_LOGGING_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
        'channel' => (string) env('MAX_LOGGING_CHANNEL', 'stack'),
        'fallback_channel' => (string) env('MAX_LOGGING_FALLBACK_CHANNEL', 'laravel-max-client'),
        'log_request_body' => filter_var(env('MAX_LOGGING_LOG_REQUEST_BODY', false), FILTER_VALIDATE_BOOLEAN),
        'log_response_body' => filter_var(env('MAX_LOGGING_LOG_RESPONSE_BODY', false), FILTER_VALIDATE_BOOLEAN),
        'log_response_body_max_length' => (int) env('MAX_LOGGING_LOG_RESPONSE_BODY_MAX_LENGTH', 1000),
        'exclude_paths' => [],
        'exclude_request_body_paths' => [],
        'exclude_response_body_paths' => [],
    ],

];
