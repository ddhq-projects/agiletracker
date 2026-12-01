---
title: "Система модулей: laravel-modules + слой Actions/Filters"
type: rfc
status: done
created: 2026-05-30
updated: 2026-12-01
completed: 2026-12-01
---

# Система модулей: laravel-modules + слой Actions/Filters

## TL DR

AgileTracker расширяется модулями в `Modules/` на `nwidart/laravel-modules` ^13: генераторы, enable/disable, миграции, маршруты и переводы модуля работают из коробки, без самодельного загрузчика. Единственный новый механизм поверх существующего — именованные фильтры с приоритетами (`Hook::filter`); actions остаются событиями Laravel, поэтому второй шины в приложении не появляется. Ядро объявляет каталог точек расширения, Filament остаётся единственным UI-ядром и получает мост, который регистрирует компоненты модулей в существующих панелях, а администратор включает и выключает модули из settings-панели. Документ заменяет прежнюю версию RFC (собственные `plugins/` + `tormjens/eventy`) и задаёт объём Phase 2.

## Контекст

Сейчас расширять AgileTracker можно только правкой ядра: любой форк расходится с upstream при обновлении. В Phase 2 роадмапа записан `plugin-system`, и первая версия этого RFC предлагала собственный загрузчик `plugins/` с `plugin.json` и `tormjens/eventy`. Осложнение: такой загрузчик заново решает то, что уже решает зрелый пакет (обнаружение, статусы, генераторы, миграции, маршруты, переводы, конфиг), а Eventy встаёт третьей шиной рядом с Laravel Events и Filament Render Hooks — двумя системами, которые в приложении уже есть и которыми модули должны пользоваться.

Отсюда вопрос: как дать WordPress-подобный DX (хуки, включение/выключение, генераторы), не строя параллельную инфраструктуру? Ответ — взять `nwidart/laravel-modules` ^13 как рантайм модулей, добавить только один действительно отсутствующий механизм — фильтры с приоритетами, — а actions оставить событиями Laravel, доменные факты — Eloquent-событиями, UI — Filament Render Hooks.

## Назначение и цели

- **Ядро остаётся маленьким.** Фичи уровня «нужно 1% пользователей» (time tracking, интеграции, кастомные дашборды) живут модулями и не попадают в `app/`.
- **Модуль — обычный Laravel-пакет.** Свой провайдер, маршруты, миграции, вьюхи, переводы, конфиг. Разработчик не учит новый фреймворк и может вынести модуль в отдельный Composer-пакет.
- **Включение/выключение без правки кода.** Администратор — из settings-панели, разработчик — `php artisan module:enable|disable`. Отключённый модуль не регистрирует провайдеры и ничего не стоит на запросе.
- **Точки расширения — публичный контракт.** У каждого хука есть имя, тип, аргументы, владелец и тест. Имена стабильны, переименование — breaking change.
- **Никакого дублирования.** Факты → Laravel events, преобразования → filters, UI → Filament hooks и native API.
- **Совместимость.** Laravel 13 ↔ laravel-modules 13, PHP 8.4+, Filament 5. Отсутствие модулей не меняет поведение приложения.
- **Почему сейчас.** Phase 2 роадмапа; первый кандидат — time tracking (раздел Plugins в `ROADMAP.md`), второй — кастомные поля и дашборды.

## Составляющие и особенности

Декомпозиция — по слоям стека расширения, снизу вверх: рантайм модулей → перехват данных → точки расширения в ядре → UI-поверхность и администрирование. Слои не пересекаются: статус модуля хранит и меняет только рантайм, фильтр исполняет только движок, вызовы делает только ядро, показывает и переключает только Filament.

### 1. Рантайм модулей

`nwidart/laravel-modules` ^13 — единственная ветка пакета под Laravel 13. Пакет приносит с собой `wikimedia/composer-merge-plugin`, поэтому в `composer.json` добавляется `config.allow-plugins["wikimedia/composer-merge-plugin"] = true` и `extra.merge-plugin.include = ["Modules/*/composer.json"]`.

Ключевые решения:

- **`Modules/` — папка приложения, коммитится.** Модуль остаётся кодом проекта, а не `vendor/`; в `.gitignore` только `Modules/*/node_modules` и `Modules/*/vendor`.
- **Автозагрузка — официальная, через merge-plugin.** Каждый модуль объявляет свой PSR-4 (`Modules\Demo\` → `app/`) плюс фабрики, сидеры и тесты. Один общий `composer.json` не редактируется при появлении модуля; `module:make` сам вызывает `composer dump-autoload`.
- **Статус — файл `modules_statuses.json` (активатор `file`), коммитится.** Нет таблицы, нет запроса в БД на boot, нет кеша, который нужно сбрасывать. Значения пишет только пакет — через `module:enable|disable` и `Module::enable()/disable()`; приложение файл не редактирует.
- **`config/modules.php`** (публикуется `php artisan vendor:publish --provider="Nwidart\Modules\LaravelModulesServiceProvider"`) настраивает: `'skip_broken_modules' => true` (по умолчанию в пакете `false`), путь статусов из `env('MODULES_STATUSES_FILE', base_path('modules_statuses.json'))`, `stubs.path => base_path('stubs/modules')`.
- **Свои стабы.** Стаб провайдера в `stubs/modules/` уже содержит пример фильтра и render hook, поэтому `module:make Demo` даёт не пустой класс, а рабочий модуль с обоими механизмами.
- **`Modules/Example`** — эталонный модуль (баннер через render hook, фильтр в списке, одна страница). В поставке **выключен**: записи в `modules_statuses.json` нет, а отсутствие записи означает disabled. Тесты включают его через отдельный файл статусов (см. критерии).
- **Соглашения модуля.** Провайдер `Modules\Demo\Providers\DemoServiceProvider extends ModuleServiceProvider`; вьюхи — `resources/views` (namespace `demo::`), маршруты — `routes/web.php`, миграции — `database/migrations` и `php artisan module:migrate Demo`.

Ограничения, которые принимаем осознанно: Composer-зависимости всех модулей ставятся в общий `vendor/` (один `composer.lock`); `module:disable` не откатывает миграции и не удаляет данные; при закешированных маршрутах смена статуса применяется только после `php artisan optimize`; битый `module.json` при `skip_broken_modules` не валит приложение (модуль пропускается с записью в лог), а битый `modules_statuses.json` валит — файл лежит в git и диагностируется `module:list`.

### 2. Слой Actions и Filters

Единственная новая сущность приложения — реестр **фильтров**. Всё остальное остаётся там, где уже есть.

```php
Hook::addFilter(string $name, callable $listener, int $priority = 10, int $acceptedArgs = 1): void;
Hook::filter(string $name, mixed $value, mixed ...$args): mixed;
Hook::hasFilter(string $name): bool;
Hook::removeFilter(string $name, callable $listener): void;

Hook::action(string $name, mixed ...$args): void;        // = Event::dispatch($name, $args)
Hook::addAction(string $name, callable $listener): void; // = Event::listen($name, $listener)
```

Семантика фильтра:

- меньший `priority` выполняется раньше; при равном приоритете — порядок регистрации;
- слушатель получает значение первым аргументом и до `acceptedArgs - 1` дополнительных, обязан вернуть значение;
- `null` не затирает значение (защита от забытого `return`);
- без слушателей `filter()` возвращает вход как есть — нулевая цена на горячем пути;
- исключение слушателя в `local`/`testing` пробрасывается, в production логируется, и цепочка продолжается с последним корректным значением;
- менеджер stateless: слушатели регистрируются в `boot()` провайдеров, состояния запроса нет — безопасно для Octane.

**Actions — это сахар над событиями Laravel, а не вторая шина.** `Hook::action()` вызывает `Event::dispatch()`, `Hook::addAction()` — `Event::listen()`. Поэтому `Event::fake()`, queued listeners, wildcard-имена и broadcast работают без адаптеров, а у модуля одно правило: «действие — это событие». Приоритеты у actions осознанно не поддерживаются: если важен порядок — это фильтр.

Матрица выбора механизма:

| Задача | Механизм | Почему |
|---|---|---|
| Изменить запрос, коллекцию, схему, конфиг | filter | нужен возврат значения и порядок |
| Побочный эффект в названной точке кода | action = Laravel event | события уже есть, `Event::fake`, очереди, wildcard |
| Факт домена: создан/изменён/удалён | Eloquent event | уже существует; дублировать нельзя |
| Вставить HTML в макет | Filament Render Hook | 70+ нативных точек, `scopes` |
| Смена статуса модуля | события `modules.*.enabled` / `modules.*.disabled` | даёт пакет |

Правило против разрастания: хук добавляется только там, где у Filament или Laravel нет нативного расширения. Навигация, панельные действия, табличные actions, middleware — это native API Filament, а не фильтры.

Имена — `{домен}.{объект}.{точка}` в нижнем регистре: `items.table.query`, `dashboard.widgets`. Собственные точки модуля обязаны начинаться с имени модуля: `time-tracking.entry.saved`. Каталог ядра — константы в `App\Hooks\HookPoints` с phpdoc (тип, аргументы, контракт, место вызова).

Blade-директивы регистрируются в `HookServiceProvider::boot()`: `@action('item.show.sidebar', $item)` и `@filter('items.title.suffix', $item->title, $item)`.

DX: `php artisan hooks:list` печатает каталог с числом слушателей и приоритетами; архитектурный тест проверяет, что каждая константа `HookPoints` реально вызывается в `app/` хотя бы раз.

### 3. Каталог точек расширения ядра

В MVP ядро объявляет восемь фильтров. Все они — преобразование значения, поэтому фильтры, а не actions.

| Хук | Место вызова | Аргументы | Контракт |
|---|---|---|---|
| `items.table.query` | `ItemResource::getEloquentQuery()` | `Builder $query, ?User $user` | может сужать выборку; расширить видимость не может — см. инвариант ниже |
| `items.table.columns` | `ItemResource::table()` | `array $columns` | добавить/убрать/переставить колонки |
| `items.table.filters` | `ItemResource::table()` | `array $filters` | добавить фильтры таблицы |
| `items.form.schema` | `ItemResource::form()` | `array $components` | добавить поля; сохранение — на модуле (мутатор/`meta`) |
| `items.infolist.schema` | `ItemResource::infolist()` | `array $components` | добавить секции карточки |
| `items.global_search.attributes` | `ItemResource::getGloballySearchableAttributes()` | `array $attributes` | расширить поиск |
| `dashboard.widgets` | `Dashboard::getWidgets()` | `array $widgets` | добавить виджеты |
| `permissions.catalog` | `RolesAndPermissionsSeeder::run()` | `list<string> $permissions` | модуль добавляет свои permission-имена |

**Инвариант доступа.** Фильтр `items.table.query` не может показать restricted-item. Одного порядка вызовов для этого недостаточно: builder мутабелен, и `orWhere` фильтра оказывается соседом группы доступа (`1 = 1 OR id = X AND (access)`), что и было поймано тестом. Поэтому ограничения фильтра запечатываются в подзапрос, а `ItemAccess::scopeVisibleTo()` применяется к свежему внешнему запросу:

```php
public static function getEloquentQuery(): Builder
{
    $user = auth()->user();
    $base = parent::getEloquentQuery()->with(['to', 'cc', 'accessGroups']);

    if (! $user instanceof User) {
        return $base->whereRaw('1 = 0');
    }

    $filtered = Hook::filter(HookPoints::ITEMS_TABLE_QUERY, $base, $user);
    $narrowed = $filtered instanceof Builder ? $filtered : $base;

    $query = parent::getEloquentQuery()
        ->with(['to', 'cc', 'accessGroups'])
        ->whereIn('items.id', $narrowed->toBase()->select('items.id'));

    return app(ItemAccess::class)->scopeVisibleTo($query, $user);
}
```

Единственный верхнеуровневый `WHERE` внешнего запроса — ограничение видимости; фильтр может сужать выборку, но не расширять её.

**Новых action-точек MVP не добавляет.** Факты уже приходят Eloquent-событиями (`Item::created`, `Item::updated`, `Item::deleted`), статусы модулей — событиями `modules.{lowername}.enabled` / `modules.{lowername}.disabled` от пакета. `Hook::action()` доступен модулям для их собственных точек (`time-tracking.entry.saved`) и для Blade-слотов, у которых нет render hook.

**Карта UI-слотов** (используются нативно, без обёрток): `PAGE_AFTER` — блок под контентом страницы; `PAGE_HEADER_WIDGETS_BEFORE|AFTER`; `RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER` — под таблицей списка; `SIDEBAR_FOOTER`; `USER_MENU_BEFORE`; `TOPBAR_END`; `SCRIPTS_AFTER` / `STYLES_AFTER`; `HEAD_END` / `BODY_END`. Всё, что привязано к конкретной странице, регистрируется со `scopes: [PageClass::class]`.

### 4. Мост Filament и управление модулями

**Filament — единственное UI-ядро.** Модуль не приносит свой фронтенд-стек: его страницы — обычные `Resource`, `Page`, `Widget` с общей темой и панелью. Отдельного рендеринга, шаблонов макета или ассет-пайплайна у модулей нет.

**Регистрация компонентов.** Трейт `App\Filament\Concerns\RegistersModuleComponents` вызывается в `panel()` обоих провайдеров и обходит `Module::allEnabled()`:

```php
foreach (Module::allEnabled() as $module) {
    $base = $module->getAppPath().'/Filament';
    $ns = 'Modules\\'.$module->getName().'\\Filament';

    if (is_dir("{$base}/Resources")) {
        $panel->discoverResources(in: "{$base}/Resources", for: "{$ns}\\Resources");
    }
    if (is_dir("{$base}/Pages")) {
        $panel->discoverPages(in: "{$base}/Pages", for: "{$ns}\\Pages");
    }
    if (is_dir("{$base}/Widgets")) {
        $panel->discoverWidgets(in: "{$base}/Widgets", for: "{$ns}\\Widgets");
    }
}
```

Main-панель сканирует `Filament/{Resources,Pages,Widgets}`, settings-панель — `Filament/Settings/{Resources,Pages}`. Отсутствующая папка пропускается, поэтому модулю не нужен UI, чтобы существовать. Ошибка одного модуля не должна ломать панель: обход оборачивается в try/catch с записью в лог и бейджем «сломан» в админке.

**Панельные плагины.** Если модулю нужно менять саму панель (цвета, middleware, navigation groups), он объявляет плагин в `module.json`:

```json
{ "filament": { "plugins": ["Modules\\Demo\\Filament\\DemoPlugin"] } }
```

Трейт читает `$module->get('filament')['plugins'] ?? []` (ключ с точкой пакет не разбивает) и добавляет их в `$panel->plugins([...])`.

**Навигация.** Main-панель получает группу `Modules`; автообнаруженные страницы сами задают `$navigationGroup`, `$navigationSort` и `$navigationIcon` — модуль может войти в существующую группу (`Collections`) или в `Modules`.

**Страница управления** — `App\Filament\Settings\Pages\ModulesPage` (`/settings/modules`, группа Settings, sort 101, иконка `heroicon-o-puzzle-piece`):

- таблица обнаруженных модулей: имя, версия (`$module->get('version')`), описание (`getDescription()`), статус, приоритет, путь;
- действия `Enable` / `Disable` с подтверждением, `README` в модальном окне;
- переключение вызывает `Module::find($name)->enable()/disable()`, затем `Artisan::call('filament:clear-cached-components')`; ошибку записи файла (read-only FS) показывает нотификацией, а не 500;
- если `app()->routesAreCached()` — предупреждение «выполните `php artisan optimize`»;
- сломанные модули (`skip_broken_modules`) показываются бейджем с причиной, переключатель для них выключен;
- статус применяется на следующем запросе: провайдеры грузятся при boot, страница этого не имитирует и честно пишет об этом.

**Доступ.** Новый `PermissionName::ModulesManage = 'modules.manage'`. В матрицу `forRole()` он не входит — включать модули может только `admin` (через `Gate::before`). `ModulesPage::canAccess()` спрашивает `modules.manage`: панель settings и так admin-only, но два слоя сохраняются, как описано в `docs/specs/settings-panel.md`.

**Тестируемость статусов.** `MODULES_STATUSES_FILE` в `phpunit.xml` указывает на `storage/framework/testing/modules_statuses.json`; `Tests\TestCase::createApplication()` перед созданием приложения копирует туда фикстуру с `{"Example": true}`. Тесты не трогают файл в корне репозитория.

## Критерии приемки

### 1. Рантайм модулей

- [x] `composer require nwidart/laravel-modules:^13` проходит; `wikimedia/composer-merge-plugin` в `allow-plugins`; `composer validate` зелёный.
- [x] `extra.merge-plugin.include` содержит `Modules/*/composer.json`; класс из `Modules/Example` автозагружается без правки корневого `composer.json`.
- [x] `config/modules.php` содержит `skip_broken_modules => true` и путь статусов из `MODULES_STATUSES_FILE` с дефолтом `base_path('modules_statuses.json')`.
- [x] `modules_statuses.json` закоммичен; `Modules/Example` в нём отсутствует (disabled по умолчанию), `module:list` показывает его как Disabled.
- [x] `php artisan module:make Demo` создаёт модуль, чей провайдер наследует `ModuleServiceProvider`, а стаб содержит пример фильтра и render hook.
- [x] `module:enable Example` + новый boot регистрирует провайдер (страница/маршрут модуля доступны), `module:disable Example` + новый boot — 404 и отсутствие страницы (проверяется `refreshApplication()` в тесте на временном файле статусов).
- [x] Модуль с битым `module.json` пропускается с записью в лог, приложение отвечает 200, `module:list` помечает его как Broken.
- [x] Миграция модуля применяется `module:migrate Demo` и откатывается `module:migrate-rollback Demo`.

### 2. Слой Actions и Filters

- [x] Фильтры выполняются по возрастанию приоритета; при равном приоритете — в порядке регистрации (unit-тест).
- [x] `acceptedArgs` передаёт ровно объявленное число аргументов; `null`-возврат не затирает значение.
- [x] `Hook::action()` наблюдается через `Event::fake()` и через `Event::listen()`; `Hook::addAction()` регистрирует слушателя.
- [x] Директивы `@action` и `@filter` компилируются и рендерят ожидаемое (Blade-тест).
- [x] `hooks:list` печатает все константы `HookPoints` с числом слушателей; архитектурный тест подтверждает, что каждая константа вызывается в `app/` и `database/` (каталог permission-ов живёт в сидере).
- [x] Исключение слушателя в `testing` пробрасывается, в production-конфигурации логируется и цепочка продолжается.
- [x] Фильтр без слушателей возвращает вход без изменений (unit-тест).

### 3. Точки расширения ядра

- [x] Каждый из восьми фильтров имеет feature-тест: колонка из `items.table.columns` видна в `ListItems`, поле из `items.form.schema` — в `CreateItem`, секция из `items.infolist.schema` — в `ViewItem`, виджет из `dashboard.widgets` — на дашборде, permission из `permissions.catalog` создаётся сидером.
- [x] Фильтр `items.table.query`, пытающийся снять ограничение, не показывает restricted-item другому пользователю (тест на инвариант доступа).
- [x] Расширенный через `items.global_search.attributes` атрибут находится глобальным поиском.
- [x] Каталог хуков задокументирован: имя, тип, аргументы, контракт, место вызова (в `docs/specs/`).

### 4. Мост Filament и управление модулями

- [x] Включённый модуль с `app/Filament/Resources/FooResource.php` появляется в main-панели, его список открывается (Livewire-тест).
- [x] Страница модуля из `app/Filament/Settings/Pages` появляется только в settings-панели и закрыта без `modules.manage`.
- [x] `ModulesPage` перечисляет модули с версией, описанием и статусом; toggle вызывает `Module::enable()/disable()`, меняет временный файл статусов и сбрасывает кеш компонентов Filament.
- [x] Render hook модуля со `scopes:` вставляет контент только на указанной странице (Livewire-тест).
- [x] Сломанный модуль отображается бейджем, его переключатель недоступен, панель не падает.
- [x] При закешированных маршрутах после переключения показывается предупреждение про `php artisan optimize`.
- [x] `./vendor/bin/pint` и `php artisan test` зелёные.

## Дорожная карта

Шаги идут по зависимостям и повторяют порядок составляющих; новых сущностей не вводят.

1. **Рантайм.** Зависимости и `allow-plugins`, merge-plugin, `config/modules.php`, стабы, `Modules/Example` без UI, `modules_statuses.json`, `.gitignore`, тестовая инфраструктура статусов. Проверка: `module:make`, `module:list`, enable/disable на временном файле, битый `module.json`.
2. **Слой хуков.** `HookManager`, фасад `Hook`, `HookPoints`, Blade-директивы, `HookServiceProvider`, `hooks:list`, архитектурный тест. Зависит от шага 1 только тем, что `HookPoints` документирует точки ядра; сам движок от модулей не зависит.
3. **Точки расширения.** Восемь вызовов в ядре, инвариант доступа в `ItemResource`, фильтр в сидере, feature-тесты и документация каталога. Зависит от шага 2.
4. **Мост Filament и админка.** Трейт регистрации, панельные плагины из `module.json`, группа `Modules`, `ModulesPage`, `modules.manage`, UI эталонного модуля, тесты на временном файле статусов, `pint`, полный прогон. Зависит от шагов 1 и 2; с шагом 3 не пересекается и может идти параллельно.

## Итого и рекомендации

Берём `nwidart/laravel-modules` ^13 как рантайм модулей в `Modules/` и добавляем ровно один новый механизм — именованные фильтры с приоритетами. Actions остаются событиями Laravel, доменные факты — Eloquent-событиями, UI — Filament Render Hooks и native API; поэтому в приложении по-прежнему две системы расширения, а не три. Ядро владеет каталогом точек расширения и инвариантом доступа, Filament остаётся единственным UI-ядром с мостом для компонентов модулей, а включение и выключение доступно администратору из settings-панели. Прежний вариант с `plugins/` и Eventy этим документом заменяется; первый практический модуль — time tracking.

## Тест инструкции

### 1. Автотесты

Полный прогон (host-PHP требует лимит памяти выше 128M из-за экспорта OpenAPI в `ApiDocumentationTest`):

```bash
/opt/homebrew/bin/php -d memory_limit=1G vendor/bin/pest
/opt/homebrew/bin/php vendor/bin/pint
```

- [tests/Feature/Modules/ModuleRuntimeTest.php](../../tests/Feature/Modules/ModuleRuntimeTest.php) — статус по умолчанию, enable/disable страницы модуля, битый `module.json`, `module:migrate` / `module:migrate-rollback`.
- [tests/Unit/Hooks/HookManagerTest.php](../../tests/Unit/Hooks/HookManagerTest.php) — приоритеты, `acceptedArgs`, `null`-возврат, пустой хук, исключения в `testing` и в `production`, actions через `Event`, директивы `@action` / `@filter`.
- [tests/Unit/Hooks/HookPointsTest.php](../../tests/Unit/Hooks/HookPointsTest.php) — каждая константа `HookPoints` вызывается из `app/` или `database/`; формат имён.
- [tests/Feature/Modules/HookPointsTest.php](../../tests/Feature/Modules/HookPointsTest.php) — восемь точек расширения и инвариант доступа (`items.table.query` не показывает restricted-item).
- [tests/Feature/Modules/ModuleBridgeTest.php](../../tests/Feature/Modules/ModuleBridgeTest.php) — ресурс и settings-страница модуля, панельный плагин из `module.json`, render hook со `scopes`, `ModulesPage`, переключение статуса, предупреждение о кэше маршрутов, битый модуль.
- [tests/TestCase.php](../../tests/TestCase.php) — фикстура `MODULES_STATUSES_FILE` и `useModuleStatuses()` для перезагрузки приложения с другим набором модулей.

### 2. Рантайм модулей в CLI

- `php artisan module:list` — `Example` в статусе `[Disabled]`, файл `modules_statuses.json` пуст.
- `php artisan module:make Demo` — создаёт модуль; провайдер наследует `ModuleServiceProvider` и содержит живой пример фильтра ([stubs/modules/scaffold/provider.stub](../../stubs/modules/scaffold/provider.stub)).
- `php artisan module:enable Example` + новый запрос — появляются маршруты `examples` и `example-notes`; `php artisan module:disable Example` — они пропадают (`php artisan route:list --path=examples`).
- `php artisan hooks:list` — каталог `HookPoints` с числом слушателей и приоритетами; после включения `Example` у `items.table.columns` появляется один слушатель.

### 3. UI и администрирование

- [/settings/modules](http://agiletracker.localhost/settings/modules) — таблица модулей с версией, описанием, статусом, приоритетом и путём; кнопка `Enable`/`Disable` с подтверждением, кнопка `README` открывает модальное окно, битые модули показаны с причиной и без переключателя.
- [/settings/modules](http://agiletracker.localhost/settings/modules) под `manager` — 403; страница доступна только с `modules.manage` (в матрицу ролей не входит, только `admin`).
- Включить `Example` и открыть [/i](http://agiletracker.localhost/i) — под таблицей виден баннер модуля (render hook со `scopes: [ListItems::class]`), в списке колонок доступна «Added by Example»; на дашборде баннера нет.
- [/example-notes](http://agiletracker.localhost/example-notes) — ресурс модуля в main-панели; [/settings/example-module](http://agiletracker.localhost/settings/example-module) — страница модуля только в settings-панели.
- [/examples](http://agiletracker.localhost/examples) — собственная страница модуля; при выключенном модуле отвечает 404.

### 4. Инвариант доступа

- Фильтр `items.table.query`, оставляющий `OR` верхнего уровня, не показывает restricted-item другому пользователю: см. тест «never lets a query filter reveal a restricted item» в [tests/Feature/Modules/HookPointsTest.php](../../tests/Feature/Modules/HookPointsTest.php).
- Описание периметра и формы запроса — [docs/specs/access-control.md](../specs/access-control.md).

### 5. Документация

- [docs/specs/modules.md](../specs/modules.md) — фактическое состояние: рантайм, движок хуков, каталог точек, мост Filament, админка, отклонения от RFC и ограничения.
- [docs/specs/settings-panel.md](../specs/settings-panel.md) — страница `Modules` и второй слой авторизации.
- [docs/specs/access-control.md](../specs/access-control.md) — `modules.manage` в матрице ролей и подзапрос в `ItemResource::getEloquentQuery()`.

## Открытые вопросы

- **Права модулей.** `permissions.catalog` даёт имена, но интерфейса выдачи этих прав ролям (кроме admin) нет, как и политики отзыва при отключении модуля. Нужен ли экран матрицы ролей и как чистить осиротевшие права — не решено.
- **Хранилище статуса.** Файл выбран за простоту (нет запроса на boot, нет миграции). Для read-only FS или нескольких узлов понадобится DB-активатор с кешем; переезд не описан.
- **Совместимость модуля с ядром.** `module.json` не проверяется на требуемую версию приложения или каталога хуков. Вводить ли `requires.app` и блокировать включение несовместимого модуля — открыто.
- **Ассеты модуля.** Свой Vite-билд, публикация в `public/`, тема — вне MVP; модули используют общий бандл.
- **Filament-генераторы в модулях.** `make:filament-resource` пишет в папку панели приложения. Писать классы модуля вручную или добавить обёртку-генератор — не решено.
- **REST.** Как ресурсы модулей попадают в API (`lomkit/laravel-rest-api` discovery) — вне MVP.
- **Доставка модулей.** ZIP/`module:install`, обновления и подпись — вне MVP; пока модуль ставится папкой и `composer install`.
- **Контракт хуков.** Нужна ли политика депрекаций (хук объявлен deprecated, живёт N релизов) и версия каталога в `hooks:list`.

## Альтернативные варианты

**A. `nwidart/laravel-modules` + собственный слой фильтров (рекомендуется).**

Плюсы: генераторы, статусы, миграции, маршруты и переводы — из коробки; совместимость с Laravel 13 гарантирована мажором пакета; модуль остаётся обычным Laravel-пакетом; фильтры — единственная новая сущность, actions и UI не дублируются.

Минусы: зависимость от внешнего пакета и Composer-плагина; при закешированных маршрутах смена статуса требует `optimize`; один `vendor/` на все модули.

**B. Собственные `plugins/` + `tormjens/eventy` (прежняя версия RFC).**

Плюсы: полный контроль над загрузчиком; Eventy даёт готовый WordPress-API с приоритетами.

Минусы: заново реализуются обнаружение, статусы, генераторы, миграции и маршруты; Eventy — третья шина рядом с Laravel Events и Filament hooks, что и создаёт вопрос интеграции; больше кода в ядре, который придётся поддерживать.

**C. Только Filament panel plugins, без модулей.**

Плюсы: минимум кода, нативный механизм Filament.

Минусы: нет enable/disable, генераторов, собственных миграций и маршрутов; код живёт в `app/` и не изолирован; не отвечает цели «ядро остаётся маленьким».

**Рекомендация:** A. B отклонён как дублирующая инфраструктура, C — как недостаточный для Phase 2.

## Заметки

https://github.com/freescout-help-desk/freescout/wiki/Modules-Development https://nwidart.github.io/laravel-modules/

напиши rfcfilament as core, Hooks / Actions-FiltersНе полагайся только на Laravel Events. Сделай слой вроде Eventy (или свой лёгкий Action/Filter менеджер). Это даёт WordPress-подобный DX.nwidart/laravel-modules (самый близкий к FreeScout)
Модули в Modules/.
Enable/disable из коробки.
Есть генераторы (module:make).
Хорошо дружит с Filament через дополнительные пакеты или ручную регистрацию.

подумай про то как это можно интегрировать в существующую систему событий и хуков laravel/filament - которая у них есть уже из коробки
