# std-ui-grid — табличный грид

- **Namespace:** `std\ui\grid` (+ slave `std\ui\grid\paginator`, `std\ui\grid\pagination`, `std\ui\grid\perPageSelector`)
- **Путь:** `modules/std-ui-grid`
- **Тип:** master
- **Зависимости:** Eloquent, `std\ui` (sortable/button/select/paginator), session/storage узла, JS `views/table.js`.

## Назначение

Универсальный грид по Eloquent-модели: колонки (в т.ч. из связей), сортировка, фильтры, eager-load, soft-delete, ordering (перетаскивание строк), пагинация, клики по строкам/ячейкам, кастомный рендер ячеек. **Настройки и состояние хранятся в session** узла, поэтому «липкие» между запросами.

## Параметры вызова

Грид вызывается как узел:

```php
$this->c('\std\ui\grid~:view|', [
    'defaults' => [...],   // применить один раз (при инициализации session)
    'set'      => [...],   // применить при каждом рендере
    'ra'       => [...],   // «сырой» ra() в session (перезапись/дополнение)
    'callbacks'=> [...],   // reload / rearrange
]);
```

| Параметр | Смысл |
|---|---|
| `defaults` | настройки по умолчанию; применяются **только при первом** обращении (когда session ещё не `initialized`) |
| `set` | настройки, применяемые **на каждом** рендере (переопределяют сохранённые) |
| `ra` | прямой `ra()` в session — для точечных/«сырых» правок |
| `callbacks.reload` | вызов после `reload()` |
| `callbacks.rearrange` | вызов после перетаскивания строк |

`main::update()` (`set` в session) существует, но помечен `todo`: `__create` стирает `set`, поэтому использовать осторожно.

### Ключи настроек (`set`/`defaults`)

Полный набор, который принимает `Instance::applySettings()`:

| Ключ | Тип | Описание |
|---|---|---|
| `model` | class-string | Eloquent-модель (обязательно) |
| `columns` | array | описание колонок (см. ниже) |
| `pager` | array | `['page' => 1, 'per_page' => 50]` |
| `sorter` | array | `['<columnId>' => 'ASC'\|'DESC']` |
| `filter` | array | фильтры (см. «Фильтры») |
| `filter_call` | call | внешний фильтр-вызов (получает `builder`) |
| `with` | string\|array | eager-load связей (`with(...)`) |
| `trashed` | `false\|'with'\|'only'` | soft-delete (для моделей с `SoftDeletes`) |
| `ordering` | array | `['<field>' => <filter>]` — условия подмножества для перестановки |
| `ordering_field` | string | поле порядка (если не задано — берётся первый ключ `ordering`) |
| `ordering_enabled` | bool | разрешить drag&drop строк |
| `columns_order` | array | порядок колонок (id) |
| `row_click_call` | call | клик по строке |
| `cells_click_calls` | array | `['<columnId>' => call]` — клик по ячейке |
| `rows_classes` | array | `['<class>' => [ids]]` — доп. классы строк |
| `row_class_renderer_call` | call | вызов, возвращающий класс строки |
| `callbacks` | array | `reload`, `rearrange` |

`call` — это `[path, data]` (или строка пути), разрешается относительно **вызывающего вызывающего** (`_caller()->_caller()`).

## Колонки

```php
'columns' => [
    'id'      => ['label' => 'ID', 'width' => '60'],
    'name'    => ['label' => 'Название', 'sortable' => true],
    'group'   => ['field' => 'group/name', 'label' => 'Группа', 'sortable' => true],
    'status'  => ['control' => ['>controls/status:view', ['%model']]],
    'hidden'  => ['visible' => false],
],
```

Поля колонки (`Instance::$columnDefault`):

| Поле | По умолчанию | Описание |
|---|---|---|
| `label` | `false` | подпись; если не задана — `columnId` |
| `label_visible` | `true` | показывать подпись в шапке |
| `field` | `true` | поле модели; `true` → имя колонки; `'rel/field'` → поле связи (relation + field) |
| `relation` | `false` | связь (вычисляется из `field` с `/` или задаётся явно) |
| `visible` | `true` | показывать колонку |
| `sortable` | `false` | сортировка (работает только если есть `field` и `visible`) |
| `class` | `false` | CSS-класс ячейки; по умолчанию — `columnId` |
| `hover` | `'hover'` | атрибут hover |
| `hover_listen` | `false` | `hover_listen="<значение>_<rowId>"` |
| `hover_broadcast` | `false` | `hover_broadcast="<значение>_<rowId>"` |
| `hover_group` | `false` | `hover_group="<значение>_<rowId>"` |
| `control` | `[]` | вызов-рендерер ячейки (вместо значения поля) |
| `other_value` | — | для `BelongsToMany`: значение pivot-поля, по которому брать `field` |
| `width` | — | строка ширин (см. ниже) |

Поведение:
- `field` c `/` (`'group/name'`) → `relation = 'group'`, `field = 'name'`.
- `control` — `[path, data]`; данные токенизируются (`%model`, `%value`, `%cell`…), результат вызова рендерится в ячейку.
- Для связей `BelongsToMany` значение берётся из pivot по `other_value` (см. `getCellValue`).

## Ширины колонок

Формат: `'<wrapperRule>[, <containerRule>]'`.

- `wrapperRule`:
  - `width` — фиксированная ширина;
  - `width max` — ширина + максимум;
  - `min width max` — минимум/ширина/максимум.
- `containerRule`:
  - `width`;
  - `min max`;
  - `min width max`.
- `-` — «не задано» (например, `'- 300'` = без минимума, max 300).
- Спец-значение `h` — ширина по заголовку (`width_by_header`, класс `tmp_max_width`).
- Если `container` не задан — наследует `wrapper` (с поправкой, что `container.min >= wrapper.min`).

Пример: `'width' => '120, 80 120 300'` (wrapper: width 120; container: min 80, width 120, max 300).

## Фильтры

`filter` — карта `поле => условие`:

```php
'filter' => [
    'enabled'      => 1,                                  // where('enabled', 1)
    'price'        => ['>' => 100],                        // where('price', '>', 100)
    'status'       => ['in' => ['new', 'paid']],           // whereIn
    'group/name'   => ['like' => 'VIP%'],                 // whereHas('group', ...)
    'tags/id'      => ['not_in' => [1, 2]],               // whereHas + whereNotIn
],
```

- Поле с `/` → `whereHas(<relation>, ...)`.
- `in` → `whereIn`, `not_in` → `whereNotIn`, остальные ключи — операторы `where`.
- Скаляр → `where(field, value)`.

`filter_call` — вызов, получающий `builder` (`_call(...)->ra(['builder' => $builder])`), может добавить произвольные условия.

## Сортировка, eager-load, soft-delete

- `sorter` — по **id колонки** (`'ASC'/'DESC'`). Для колонок-связей делается `leftJoin` связанной таблицы и `orderBy` по её полю. Если сортировка не задана — `orderBy(ordering_field)`.
- `with` — `with(<relations>)`; связи из колонок тоже подгружаются автоматически (формируется `relations`).
- `trashed` — `with` (с удалёнными) / `only` (только удалённые).

## Ordering (перестановка строк)

```php
'ordering'        => ['position' => ['cat_id' => 5]],  // поле + условия подмножества
'ordering_field'  => 'position',
'ordering_enabled'=> true,
```

Перетаскивание шлёт `placing = ['id', 'neighbor_id', 'side' => 'before'|'after']`; `xhr:arrangeRows` ставит элемент рядом с соседом (`±5`) и перенумеровывает подмножество шагом 10 (`SET @i := 0; ... @i := @i + 10`). После — `callbacks.rearrange`.

## Клики и токены данных

`row_click_call` / `cells_click_calls` / `control` / `row_class_renderer_call` получают данные с подстановками (`tokenizeData`):

| Токен | Значение |
|---|---|
| `%model` | модель строки |
| `%model_id` | `id` строки |
| `%pack`, `%xpack` | `pack_model` / `xpack_model` |
| `%cell` | упакованная «ячейка» (`pack_cell`) для колонки |
| `%model/<field>` | значение поля модели (подстановка в строку) |
| `%column_id` | id колонки (в `cells_click_calls`) |
| `%value` | значение ячейки (в `cells_click_calls`) |

## XHR-действия (`xhr`)

| Метод | Данные | Что делает |
|---|---|---|
| `setColumnWidth` | `column_id`, `width` | сохраняет ширину колонки в session |
| `arrangeColumns` | `sequence` | новый порядок видимых колонок |
| `setPage` | `page` | сменить страницу |
| `toggleColumnSort` | `column_id` | ASC → DESC → (снять через `disableColumnSort`) |
| `disableColumnSort` | `column_id` | убрать сортировку |
| `arrangeRows` | `placing` | перестановка строк (см. «Ordering») |

## Рендер

- `main::view()` — считает `count`; если страница вышла за пределы — корректирует `pager`; сохраняет `count` в session; рендерит `views/table` и `views/main`.
- `views/table` — шапка (сортировка/ширины), строки, привязка кликов (`std\ui button:bind`), drag&drop колонок (`std\ui sortable`), виджет с путями `setColumnWidth/toggleColumnSort/disableColumnSort/arrangeRows`.
- `views/main` — обёртка таблицы. Пагинатор в каркасе **закомментирован**; используется подмодуль `paginator`.
- Шаблон ячейки: `cell_wrapper > cell_container > cell_content` (двойные ширины wrapper/container).

## Подмодули пагинации

- **`paginator`** — пагинатор: читает `count`/`pager` из session **грида** (`s('^|')`), рендерит `\std\ui paginator` с кнопками страниц; `xhr:setPage` меняет страницу и перерисовывает.
- **`perPageSelector`** — селект «элементов на страницу»; `items` (по умолчанию `[5,10,15,20,25,30,50,100]`), `xhr:setPerPage`.
- **`pagination`** — обёртка, объединяющая `perPageSelector` + `paginator` (принимает `per_page_selector`, `paginator`).

Подключаются отдельно от грида (в каркасе страницы), напр.:

```php
$this->c('\std\ui\grid\pagination~:view|', [
    'per_page_selector' => [],
    'paginator'         => [],
]);
```

## Пример

```php
$this->c('\std\ui\grid~:view|', [
    'model'   => \App\Models\Order::class,
    'columns' => [
        'id'      => ['label' => '№', 'width' => '60'],
        'created' => ['label' => 'Дата', 'sortable' => true],
        'client'  => ['field' => 'client/name', 'label' => 'Клиент', 'sortable' => true],
        'sum'     => ['label' => 'Сумма', 'width' => '100, 80 - 200'],
        'status'  => [
            'label'   => 'Статус',
            'control' => ['>controls/status:view', ['%model']],
        ],
    ],
    'pager'   => ['page' => 1, 'per_page' => 50],
    'sorter'  => ['created' => 'DESC'],
    'filter'  => ['status' => ['in' => ['new', 'paid']]],
    'with'    => ['client'],
    'row_click_call' => ['>app:openOrder', ['order' => '%xpack']],
]);
```

## Замечания и ограничения

- Настройки **«липкие»** (session): сброс — `ewma-dev` → `resetGrids` (удаляет session-записи `std\ui\grid`).
- `ordering` использует условия подмножества (`ordering[field]`); без них перестановка может затронуть лишние строки.
- `cells_click_calls` для `BelongsToMany` работает через `other_value`/pivot — легко ошибиться.
- В `xhr` есть «временный» дубль `filter()`/`tmpFilter()` (`todo`).
- `main::update()` — `todo` (использовать `set` в вызове).
- `SleepingOwl includes()` заменён на `with()` (закомментировано).
- Своих таблиц у модуля нет (только session/storage).

## Связанные документы

- [../std-ui/README.md](../std-ui/README.md) — `sortable`, `button`, `select`, `paginator`.
- [../std-controls-grid/README.md](../std-controls-grid/README.md) — построение колонок из handler-описаний.
- `docs/architecture/nodes.md` — `d()/s()`, `_call()`, `widget()`.
