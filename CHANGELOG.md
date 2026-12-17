# Changelog

## [1.4.2] - 2026-12-17

### Исправлено
- Совместимость с `webonyx/graphql-php` 15.53: поля `$types` и `$fields` родительских типов стали
  `protected array`, и классы `FieldcollectionType`, `OpenDxpObjectType`, `DocumentTreeType` и
  `DocumentType` падали при загрузке — не отвечал ни один запрос.

### Изменено
- Минимальная версия `webonyx/graphql-php` — 15.53.3: в более ранних есть известные уязвимости
  (исчерпание памяти и процессора запросом).

## [1.4.1] - 2026-11-08

### Изменено
- `url` ассета по умолчанию отдаётся без url-кодирования пути: `frontend_prefixes.source` + путь как
  есть. Так ссылку получали клиенты до 1.4.0 и кодировали её у себя; закодированная ссылка у них
  кодировалась бы второй раз. Закодированная ссылка ядра (`Asset::getFrontendFullPath()`) — по
  аргументу: `url(encoded: true)`.
- Уточнение к 1.4.0: `fullpath` без `thumbnail` не относительный путь — в веб-запросе ядро отдаёт
  `Asset::getFullPath()` = `getFrontendFullPath()`, то есть то же, что `url(encoded: true)`.

## [1.4.0] - 2026-11-07

### Добавлено
- Ассет отдаёт `url` — абсолютную ссылку на оригинал, `Asset::getFrontendFullPath()` ядра
  (`opendxp.assets.frontend_prefixes.source` + путь с url-кодированием), — и `checksum`
  (`Asset::getChecksum()`). `fullpath` по-прежнему относительный. Раньше приложениям приходилось
  подменять фабрику типа ассета ради этих двух полей.

## [1.3.0] - 2026-11-07

### Добавлено
- Типы данных ядра OpenDXP, у которых не было генератора Data Hub. Колонка такого типа молча
  выпадала из схемы, без ошибки. Значение отдаётся в форме объекта ядра:
  - `numericRange` → `NumericRange { minimum maximum }` (`NumericRange::toArray()`), запись — `NumericRangeInput`;
  - `quantityValueRange` → `QuantityValueRange { minimum maximum unit toString }`, запись —
    `QuantityValueRangeInput` (`unitId` или `unit`, как у `QuantityValueInput`);
  - `dateRange` → `DateRange { start end }` (даты в том же виде, что у поля `date`), запись —
    `DateRangeInput` (timestamp или строка, как у мутации `date`);
  - `geopolyline` → список `Geopoint`, как `geopolygon`;
  - `consent` → `Consent { consent noteId }`;
  - `user` → `String` (id пользователя), запись строкой.
- Не поддерживаются намеренно: `password` (хеш пароля наружу не отдаётся), `encryptedField`
  (расшифрованное значение наружу — отдельное решение), `localizedfields`/`objectbricks` —
  контейнеры, их поля отдаются своими генераторами.

## [1.2.3] - 2026-10-29

### Исправлено
- Большой ответ GraphQL падал по `memory_limit` при записи в output-cache: `Allowed memory size …
  exhausted` в `DefaultMarshaller.php`, HTTP 500. Ответ уже собран, но перед записью он целиком
  декодируется (`isCacheableResponse()`) и сериализуется, то есть в памяти появляются ещё две его
  полные копии. На страницах листинга около 100 МБ при лимите 256 МБ это детерминированный 500.
  Теперь ответ длиннее `graphql.output_cache_max_size` (по умолчанию 5 МБ, `0` — без
  ограничения) в кэш не кладётся, и длина проверяется до декодирования.
  Заодно большие страницы листингов перестают уходить в Redis. Пользы от них в кэше и не было:
  ключ точный (query + variables), а у каждой страницы выгрузки свой `after`.

## [1.2.2] - 2026-10-21

### Исправлено
- Любой фильтр листинга с `$in` (`{"code": {"$in": [...]}}`) падал «Internal server error»
  (`Helper::buildInCondition(): Argument #4 ($fieldMappingTable) must be of type array, null
  given`). `QueryType` передавал в `Helper::addJoins()` по ссылке необъявленную карту полей, она
  приходила `null` и доходила до типизированного `buildInCondition(array)`, появившегося в 1.1.0
  вместе с закрытием SQL-инъекций. Карта теперь заводится пустой, а `addJoins()` сам приводит
  `null` к `[]`. Ответ с ошибкой приходил с HTTP 200, поэтому в логах сервера его не видно.

## [1.2.1] - 2026-10-20

### Исправлено
- «Duplicate component id plugin_opendxp_datahub_configpanel_panel_<имя>» при повторном клике
  по конфигу (бар «Идёт выполнение» или узел дерева), пока его панель ещё грузится. Адаптер
  проверяет открытую панель, но создаёт её только после ответа сервера, так что второй клик до
  ответа создавал панель второй раз. Теперь, пока конфиг открывается, повторные клики по нему
  игнорируются, а уже открытая панель просто становится активной.

## [1.2.0] - 2026-10-20

### Добавлено
- Индикатор «Идёт выполнение» под деревом конфигов: по прогресс-бару на каждый выполняющийся
  конфиг (клик открывает конфиг), иконка загрузки и процент у узла в дереве. Прогресс отдают
  бандлы адаптеров через `RunningExecutionProviderInterface` (тег
  `opendxp.datahub.running_execution_provider` ставит autoconfigure). Подключение
  необязательно. Эндпоинт `GET /admin/opendxpdatahub/config/running-executions` отдаёт сводку,
  кешированную на `cache_ttl` секунд для всех пользователей, и отфильтрованную по праву `read`
  на конфиг. Вкладка опрашивает его, только пока она активна и окно браузера видно, и после
  каждого опроса бросает на `document` событие `opendxp.datahub.runningExecutions`.
  Настройки — `opendxp_data_hub.running_executions` (`enabled`, `cache_ttl`, `cache_pool`,
  `active_poll_interval`, `idle_poll_interval`). Документация: `doc/25_Running_Executions.md`.

## [1.1.2] - 2026-09-28

### Добавлено
- Кнопка «Сохранить ключи» на вкладке «Безопасность» GraphQL-конфига и эндпоинт
  `POST /admin/opendxpdatahub/config/save-api-keys` (`name`, `apikey` — ключи через перевод строки,
  пустое значение удаляет все ключи). Ключи хранятся в `plugin_datahub_api_keys`, поэтому
  сохранение не зависит от того, доступен ли конфиг для записи: при `write_target: symfony-config`
  и выключенном `APP_DEBUG` общая кнопка «Сохранить» неактивна, а ключи менять можно. Файл конфига
  не перезаписывается и `config/services.yaml` не трогается, значит контейнер не пересобирается.
  Право — как у ключей в общем сохранении: `update` на конфиг и администратор Data Hub.

## [1.1.1] - 2026-09-28

### Исправлено
- `graphql.max_first: 0` отключает лимит, как и `0` у `query_depth_limit` /
  `query_complexity_limit`. В 1.1.0 листинг без аргумента `first` получал `setLimit(0)`, то есть
  `LIMIT 0` и пустой `edges` (`getProductListing`, `getAssetListing`, `getTranslationListing`).
  Теперь без `first` лимит не ставится, любой `first` принимается.

### Инфраструктура
- PHPStan уровня 5 проходит без ошибок и без baseline; шаг в CI стал блокирующим.
  Попутно исправлены места, которые он подсветил: guard на `Concrete` в
  `ObjectTreeType::resolveType`, проверка типа поля в
  `ReverseManyToManyObjectRelation::getResolver`, явный `?ResolveInfo` в
  `OpenDxpObjectType` (PHP 8.4), тип `MutationType::$documentElementTypes`,
  docblock'и фабрик в `GraphQL\Service`, убраны `method_exists` на методах, которые
  всегда есть. Два класса предупреждений (`new static` в синглтонах типов и
  неиспользуемые параметры конструкторов типов) отключены по идентификатору с
  обоснованием в `phpstan.neon.dist`.
- Единый прогон php-cs-fixer по `src` и `tests` (104 файла, только форматирование);
  проверка стиля в CI стала блокирующей.
- `tests/Stubs/constants.php` объявляет `OPENDXP_CONFIGURATION_DIRECTORY` для
  анализа и тестов без поднятого ядра.

## [1.1.0] - 2026-09-25

### Безопасность
- **SQL-инъекция через аргумент `filter`** (`GraphQL\Helper::buildSqlCondition`): строка внутри
  JSON-фильтра возвращалась в SQL как есть (`{"$or": "1=1"}` снимало условие воркспейса).
  Теперь любой не-объект в фильтре отвергается `ClientSafeException`, список скаляров у поля
  трактуется как `$in`, имена колонок проверяются по маске `name` / `table.name`, скалярные
  операторы не принимают массивы. Унаследовано от Pimcore data-hub 1.9.5.
- **SQL-инъекция через `ids` в `getAssetListing`**: значение вставлялось без квотирования.
  Теперь разбивается и квотируется так же, как у объектов.
- `sortBy` в листингах объектов, ассетов и переводов проверяется по маске имени колонки;
  `objectTypes` у `children`/`_siblings` ограничен `object|folder|variant`.
- **Утечка ошибок**: внешний `catch` в `WebserviceController` и поля `message` мутаций отдавали
  `getMessage()` любого исключения. Теперь клиенту уходят только `ClientAware`-безопасные
  сообщения (и всё — в debug-режиме), остальное пишется в лог.
- **CORS**: любой `Origin` отражался вместе с `Access-Control-Allow-Credentials: true`.
  Credentials теперь выдаются только origin'ам из нового списка `graphql.cors_origins`.
- **CSRF**: `/admin/opendxpdatahub/config/{delete,add,clone}` принимали GET и обходили
  CSRF-защиту админки. Теперь только POST; JS админки шлёт POST явно.
- **Эскалация через `update` на конфигурацию**: не-администратор мог переписать блоки
  `security` (включая `skipPermissionCheck`), `workspaces` и `sqlObjectCondition`. Изменение
  этих секций требует `admin` или права `plugin_datahub_admin` (иначе HTTP 403).
- Страница GraphQL Explorer больше не помечается `public` с TTL до завтра: `private, no-store`.
- Передача ключа в `?apikey=` объявлена устаревшей (предупреждение в логе); используйте
  заголовок `X-API-Key`.
- Лимиты запросов: `graphql.query_depth_limit` (15), `graphql.query_complexity_limit` (1000),
  `graphql.max_first` (1000). `first` больше лимита — ошибка потребителю, без `first`
  подставляется лимит. `DisableIntrospection` передаётся в набор валидаторов запроса, а не в
  глобальный реестр `DocumentValidator`.

### Исправлено
- **Бандл зависел от класса приложения `App\Service\DataHub\ApiKeyService`** и не собирался
  вне MDM. Сервис перенесён в бандл (`Service\ApiKeyService` + `ApiKeyServiceInterface`),
  сравнение ключей — `hash_equals` по всем ключам без раннего выхода; ключи из YAML-конфига
  продолжают работать как fallback. `Installer` создаёт `plugin_datahub_api_keys`, получил
  `uninstall()` и возвращает последнюю миграцию.
- **`WorkspaceHelper::isAllowed` игнорировал запрещающие воркспейсы**: срабатывала первая же
  строка с флагом `1` от корня вниз. Теперь решает самый глубокий воркспейс на пути к элементу,
  как и в SQL-условии листинга. Результат кэшируется на запрос. Унаследовано от upstream.
- Остаток LIKE-экранирования (`str_replace('_', '\\_')`) в `isAllowed` ломал чтение папок
  с `_` в пути (правило «потомок даёт read предку» никогда не срабатывало).
- `WorkspaceConditionBuilder` сравнивает пути по границе сегмента: `/foo` больше не покрывает
  `/foobar/…`; хвостовой слэш в `cpath` из YAML нормализуется. Условие для листинга и
  PHP-проверка теперь согласованы.
- `modifyWorkspaceRowByType`: `str_contains` заменён на `str_starts_with` (переименование `/b`
  задевало воркспейс `/a/b/x`), удаление строк — после цикла.
- `DataChangeListener` сохранял конфигурацию через `save()` и падал без админ-пользователя
  (мутации GraphQL, CLI). Добавлен `Configuration::saveAsSystem()`.
- Output cache: кэшируются только операции `query` с успешным ответом без `errors`; в ключ
  входят `variables` и `operationName`; multipart-запросы не кэшируются; кэш инвалидируется
  по тегу `datahub` при любом изменении элементов.
- `getAssetListing`: `edges` и `totalCount` вычисляются лениво, как у объектов (лишний
  `COUNT(*)` на каждый запрос).
- `Helper::addJoins` подключает только brick-таблицы, к полям которых обращается фильтр.
- Резолверы ассетов (`path`, `data`, `srcset`, …) возвращают `null` вместо PHP Error, если
  права на ассет отсутствуют.
- `getBy<Field>`-ветка в getter'е объекта была мёртвой (результат никогда не массив);
  теперь работает, в том числе для localized-идентификаторов.
- `filter: "[]"`/`"0"` больше не отвергаются как «JSON error: No error»; отсутствующий
  `columnConfig` не даёт Warning.
- `DataObjectInputProcessor\Date`: невалидная дата — ошибка потребителю, а не 1970-01-01.
- Миграция `Version20221212152145` искала scope `pimcore_data_hub`; теперь оба scope.
- `Version20211108160248::down()` удалял все права от найденного индекса до конца.

### Изменено
- Публичные пути роутов: `/opendxp-graphql-webservices/{clientname}` и
  `/opendxp-datahub-webservices/explorer/{clientname}`. Старые `/pimcore-…` пути обслуживаются
  как legacy-алиасы.
- Удалены мёртвые классы `ManyToOneRelation` (генератор и input-процессор), мёртвый сервис
  `DocumentElementType\ImageDataType`, ветка совместимости `class_exists("\\OpenDxp\\Db\\Connection")`.
- Лицензионные шапки PCL в 11 файлах заменены на GPL-шапку OpenDXP.

### Инфраструктура
- `.gitignore`, `phpstan.neon.dist`, `.php-cs-fixer.dist.php`, GitHub Actions (`php -l`,
  `composer validate`, phpunit, phpstan, cs-fixer) на PHP 8.3/8.4.
- `composer.json`: убраны `kernel/Kernel.php`, Codeception и `symfony/phpunit-bridge`;
  PHPUnit `^10.5 || ^11.0`; скрипты `test`, `phpstan`, `cs-check`, `cs-fix`.
- Юнит-тесты запускаются без ядра OpenDXP (`tests/bootstrap.php` подставляет заглушки
  `OpenDxp\Db` и `GraphQL\Error\ClientAware`): фильтр листинга, лимиты, условие воркспейса
  (граница сегмента, deny внутри allow, корень), сравнение API-ключей.
- Документация: имя пакета, пути эндпоинтов, `data_hub`, хранение ключей, лимиты и CORS.

## [1.0.5] - 2026-09-22

### Оптимизировано
- Условие прав воркспейса в листингах GraphQL (`QueryType::resolveListing` для объектов и
  `AssetListing::resolveListing` для ассетов) больше не собирается из двух коррелированных
  подзапросов к `plugin_datahub_workspaces_*`. MySQL выполнял каждый подзапрос — вместе с его
  `ORDER BY LENGTH(cpath) DESC LIMIT 1` — для КАЖДОЙ строки листинга, поэтому стоимость запроса
  не зависела ни от размера страницы, ни от смещения.

  Строк воркспейса всегда единицы, поэтому они вычитываются один раз и разворачиваются в
  константное выражение `CASE` (новый `GraphQL\WorkspaceConditionBuilder`). Если конфигурация
  даёт `read` на корень `/` и не содержит ни одной запрещающей строки, условие тождественно
  истинно и в запрос не добавляется вовсе.

  Замеры на боевой базе (693 110 объектов, конфигурация `team-small-kz` — 13 воркспейсов, без
  корня), `SELECT COUNT(*)` с условием прав:

  | Запрос | Было | Стало |
  |---|---|---|
  | `objects` целиком | 60,6 с | 2,3 с |
  | `object_localized_Product_ru` (394 362 строки) | 35,4 с | 2,8 с |

  Результаты совпадают дословно, включая отсечение (691 734 из 693 110 объектов). Сильнее всего
  это заметно на поле `totalCount`: оно считается отдельным `COUNT(*)` на каждой странице, где
  его запросили, и раньше в одиночку определяло время ответа — страница на 187 объектов и
  страница на 3000 отвечали одинаково долго.

  Семантика сохранена: побеждает воркспейс с самым длинным `cpath` (сортировка по длине в
  БАЙТАХ, как у `LENGTH()` в MySQL), совпадение ищется в обе стороны (воркспейс — предок
  элемента и элемент — предок воркспейса), сравнение осталось на `LOCATE(...) = 1`.
  Конфигурация без единой строки воркспейса по-прежнему не отдаёт ничего.

## [1.0.4] - 2026-09-16

### Исправлено
- Миграция, помечающая бандл установленным, писала флаг `BUNDLE_INSTALLED__…` в scope
  `pimcore`, а не `opendxp`. Идентификатор при порте переименовали, а четвёртый аргумент
  `SettingsStore::set()` — строковый литерал — остался прежним, и свип неймспейсов его
  не увидел. `SettingsStoreAwareInstaller::isInstalled()` читает scope `opendxp`, поэтому
  бандл навсегда числился неустановленным: в админке предлагалась установка, которая на
  уже существующих правах падает дублем ключа. Обнаружено на переключении stage.

## [1.0.3] - 2026-09-16

### Исправлено
- Миграция `PimcoreX\Version20230329133119` падала на деплое с `Class "Pimcore" not found`,
  роняя весь `doctrine:migrations:migrate`. Она дёргала глобальный класс `\Pimcore`, которого
  в OpenDXP нет (там `\OpenDxp`). Свип порта ищет `Pimcore\` — с обратным слэшем ПОСЛЕ слова,
  — а здесь слэш стоит ПЕРЕД (`\Pimcore::getContainer()`), поэтому место осталось незамеченным.
  Ни `php -l`, ни статанализ, ни юнит-тесты такого не видят: падает только при выполнении
  миграции. Обнаружено на переключении stage: pre-upgrade хук Helm свалился с
  `BackoffLimitExceeded`, деплой откатился, окружение осталось на старом образе.

## [1.0.2] - 2026-09-15

### Добавлено
- Строгая сверка имени превью в GraphQL (`ThumbnailNameValidator`). Имя конфига ищется
  регистронезависимо (ci-коллация `settings_store`), но в путь превью попадает та строка,
  которую написал потребитель, поэтому `thumbnail: "small"` при конфиге `Small` не ошибка
  на первый взгляд — превью отдаётся, но лежит в отдельной ветке
  `image-thumb__<id>__small/`, мимо прогрева, и генерируется заново на каждый запрос.
  Теперь такое имя отвергается, а совпадение без учёта регистра попадает в текст ошибки
  как подсказка. Логирование опционально (`NullLogger` по умолчанию) — канал и маркер
  подставляет приложение.
- Сверка вызывается из всех путей, принимающих имя от потребителя: `getAssetThumbnail()`
  и `Resolver\AssetType::resolveDimensions()` (последний уходит в
  `Asset::getThumbnail()`/`getImageThumbnail()` напрямую, мимо хелпера).

### Исправлено
- Алиасные запросы превью шли в `Asset::getThumbnail()` напрямую с зашитым `deferred=false`,
  то есть аргумент `deferred` из запроса не действовал вовсе; теперь идут через
  `getAssetFieldHelper()->getAssetThumbnail()`, где работают и сверка имени, и аргумент.
  Дефолты сохранены: `false` для алиасной ветки, `true` для не-алиасного `fullpath`
  (в AST дефолты схемы не попадают, а `Asset::getThumbnail()` без второго аргумента
  подразумевает `deferred=true`).

### Примечание к переносу на OpenDXP
Имена системных превью отличаются от Pimcore и переименованы вместе с классом:
`pimcore-system-treepreview` → `opendxp-system-treepreview`,
префикс `pimcore-download-` → `opendxp-download-` (сверено с
`OpenDxp\Model\Asset\Image\Thumbnail\Config` и `DownloadImageThumbnailHandler`).
Со старыми именами валидатор отвергал бы легитимные служебные превью.

