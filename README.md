# Champions Review

Сайт з історією європейського футболу на Laravel 12: клуби (з історичними назвами), національні ліги й кубки
по країнах, сезони з призерами, Ліга чемпіонів / Ліга Європи / Ліга конференцій по сезонах.
Продакшн: https://championsreview.com

Усі дані лежать у JSON у `database/data/` і завантажуються сідерами. Окрема адмінка в `/admin`.

## Стек

- PHP 8.2+, Laravel 12, MariaDB
- Vite 7 + Sass + Bootstrap 5 (фронт і адмінка)
- Docker (nginx, php-fpm workspace, mariadb, memcached) у `docker/`
- `spatie/laravel-sitemap` для `sitemap.xml`

## Локальне розгортання (Docker)

1. Налаштувати Docker-оточення:
   ```
   cd docker
   cp env-example .env        # за потреби змінити паролі/порти
   make build                 # збирає й запускає контейнери (потім: make up / make stop / make down)
   ```
   Контейнери: `<PROJECT_NAME>-nginx`, `-workspace` (PHP), `-mariadb`, `-memcached`.
   Дані MariaDB лежать у `data/mariadb` (папка не в git).
2. Налаштувати Laravel (у корені проєкту):
   ```
   cp .env.example .env
   ```
   У `.env` вказати БД так, щоб вона збігалася з `docker/.env`: `DB_CONNECTION=mysql`, `DB_HOST=mariadb`,
   `DB_PORT=3306`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`; `APP_URL=https://localhost`.
3. Усередині workspace-контейнера (`make exec` у `docker/`, або `docker exec <PROJECT_NAME>-workspace …`):
   ```
   composer install
   php artisan key:generate
   php artisan migrate --seed          # схема + усі дані (див. нижче), лише для порожньої БД
   php artisan storage:link
   ```
4. Фронтенд (на хості або в контейнері):
   ```
   npm install
   npm run build        # або npm run dev для розробки
   ```
5. Сайт: https://localhost (nginx слухає 80/443). Адмінка: `/admin`, логін створює `UserSeeder`.

Скинути все й завантажити з нуля: `php artisan migrate:fresh --seed`.

## Що робить `db:seed`

`DatabaseSeeder` викликає по черзі: `UserSeeder`, `CountrySeeder`, `CompetitionSeeder`, `ClubSeeder`, `SeasonSeeder`, `EuroSeeder`.

| Сідер | Дані |
|---|---|
| `CountrySeeder` | `database/data/countries.json` |
| `CompetitionSeeder` | `database/data/competitions/<країна>.json`, логотипи `database/data/images/competitions/` |
| `ClubSeeder` | `database/data/clubs/<країна>.json`, нові клуби `clubs/new-clubs.json` і `clubs/<рік>/*.json`, логотипи `database/data/images/clubs/<країна>/<slug>.webp`, історичні назви (`names`) |
| `SeasonSeeder` | `database/data/seasons/<країна>.json` і `seasons/<рік>/*.json` (результати: чемпіон, друге, третє місце) |
| `EuroSeeder` | усі `database/data/euro/*/*.json` (єврокубки, імпорт через `euro:import --force`) |

- Усі сідери, крім `UserSeeder`, ідемпотентні (`updateOrCreate`): повторний запуск оновлює записи й не дублює їх.
  `UserSeeder` кожного разу створює адміна, тому `db:seed` повністю запускають лише на порожній базі.
- ID змагань у JSON сезонів (`competition_id`) відповідають порядку створення змагань, тобто порядку файлів
  у `database/data/competitions/` (за алфавітом). Нові змагання додавати лише в кінець, щоб id не зсунулись.
- Країни, закоментовані в `config/countries.php`, пропускаються (там список «відключених» країн для часткового сідування).
- Формат єврокубків: `database/data/euro/README.md`.

## Продакшн: розгортання й оновлення коду

```
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci && npm run build            # або залити готовий public/build
php artisan storage:link           # лише вперше
php artisan optimize:clear         # скинути кеш після змін
```

На сервері потрібен cron для планувальника:
```
* * * * * cd /шлях/до/проєкту && php artisan schedule:run >> /dev/null 2>&1
```
Він щодня виконує `sitemap:generate` (файл `public/sitemap.xml`, у git його немає).

## Оновлення даних 2026 року (лише нове)

Для нових даних **не запускають повний `db:seed`**. Є дві папки з роком і два окремі сідери, які заливають тільки нове
й не чіпають решту бази.

| Що | Файл з даними | Сідер |
|---|---|---|
| Нові клуби 2026 | `database/data/clubs/2026/new-clubs.json` | `NewClubs2026Seeder` |
| Сезони 2026 з результатами | `database/data/seasons/2026/new-seasons.json` | `NewSeasons2026Seeder` |

### Порядок

1. **Клуби** (якщо переможця або фіналіста ще немає в базі): додати запис у `clubs/2026/new-clubs.json`
   і логотип `database/data/images/clubs/<країна>/<slug>.webp` (висота ~250 px). Клуб = slug від назви (`Str::slug(name)`),
   поле `"country"` = slug країни, історичні назви в `names` (лише з джерел і з роками).
2. **Сезони**: у `seasons/2026/new-seasons.json` заповнити `places` (`champion`, `runner_up`, `third_place`; у кубків без
   `third_place`, але з `score` фіналу, напр. `"2-1"` або `"3-3, pen. 4-2"`). Назви клубів мають збігатися з `clubs.name`
   у базі буква в букву, інакше клуб мовчки пропуститься. Записи з порожнім `champion` залити не можна (створиться
   порожній сезон): заповнити або прибрати.
3. Залити (спочатку клуби, потім сезони):
   ```
   php artisan db:seed --class=NewClubs2026Seeder
   php artisan db:seed --class=NewSeasons2026Seeder
   php artisan cache:clear
   ```
   Локально з Docker: `docker exec <PROJECT_NAME>-workspace php artisan …`.
4. Перевірити сторінки клубу й змагання, закомітити (включно з логотипами), на проді виконати ті самі команди.
5. За потреби оновити дати в сайтмапі: `php artisan sitemap:generate`.

### Формат і правила

- Сезони весна–осінь (Білорусь, Естонія, Фарери, Фінляндія, Грузія, Ісландія, Казахстан, Латвія, Литва, Норвегія,
  Ірландія, Швеція) називаються `"2026"`. Кубки Білорусі, Естонії, Норвегії та Швеції йдуть через два роки, тому їхній
  наступний сезон `"2026-27"`.
- Сезон ідентифікується парою `name` + `competition_id`, тому повторне завантаження оновлює результат, а не дублює його.
- Ключі `_country` і `_competition` у `new-seasons.json` лише підказки, сідер їх ігнорує.
- Приклади записів клубу й сезону та перелік типових помилок: `database/data/README.md`.
- Повні `ClubSeeder` / `SeasonSeeder` також читають ці папки (`<4 цифри>/*.json`), тож при повному сідуванні нічого не губиться.
- На наступний рік: створити `clubs/2027/`, `seasons/2027/` і сідери за зразком `NewClubs2026Seeder` / `NewSeasons2026Seeder`.

### Історичні назви й сайтмап

- `names` клубу показуються на сторінках сезонів за роком початку сезону (`Club::nameAt($year)`). Нова назва клубу
  (перейменування) не змінює `updated_at` клубу автоматично, тому `lastmod` у сайтмапі для нього не оновиться,
  поки клуб не буде перезбережено.

## Корисні команди

```
php artisan euro:import database/data/euro/champions-league/2025-26.json --force   # один єврокубковий сезон
php artisan sitemap:generate                                                       # перегенерувати sitemap.xml
php artisan cache:clear                                                            # скинути кеш після змін даних
```
