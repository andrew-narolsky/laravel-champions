# Як оновлювати дані (нові клуби, сезони)

Усі дані лежать у JSON у `database/data/`. Щоб додати на сайт **лише нове** (не чіпаючи решту), використовуються
два файли в папках з роком і два окремі сідери. Повний `db:seed` для цього не потрібен.

| Що | Файл | Сідер |
|---|---|---|
| Нові клуби | `database/data/clubs/2026/new-clubs.json` | `NewClubs2026Seeder` |
| Нові сезони (результати) | `database/data/seasons/2026/new-seasons.json` | `NewSeasons2026Seeder` |

Наступного року: створити папки `clubs/2027/` і `seasons/2027/` та сідери за зразком (`NewClubs2027Seeder`, `NewSeasons2027Seeder`).
Повні `ClubSeeder` і `SeasonSeeder` теж читають ці папки (`<4 цифри>/*.json`), тож при повному сідуванні нічого не губиться.

## Порядок оновлення

1. **Нові клуби** (якщо клубу з результату ще немає в базі) — додати в `clubs/2026/new-clubs.json`.
2. **Сезони** — додати в `seasons/2026/new-seasons.json`.
3. Локально:
   ```
   docker exec cms-workspace php artisan db:seed --class=NewClubs2026Seeder
   docker exec cms-workspace php artisan db:seed --class=NewSeasons2026Seeder
   docker exec cms-workspace php artisan cache:clear
   ```
4. Перевірити на сайті, закомітити, на проді виконати ті самі три команди (без `docker exec`, якщо там немає докера).
5. Щоб оновити `lastmod` у сайтмапі: `php artisan sitemap:generate` (він і так запускається щодня).

Клуби завжди перед сезонами: результат прив'язується до клубу за точною назвою.

## Новий клуб (`clubs/2026/new-clubs.json`)

Масив клубів. Структура така сама, як у файлах країн, плюс поле `"country"` (slug країни).

```jsonc
{
    "country": "iceland",                 // slug країни
    "name": "Afturelding",                // slug клубу = Str::slug(name), саме так його шукатимуть
    "description": "Iceland · Founded: 1909",
    "country_id": 24,                     // або масив id, якщо клуб в кількох країнах
    "primary_country_id": 24,
    "nickname": "UMFA",
    "content": "<p>…</p>",                // 2–3 абзаци з Вікіпедії
    "founded_at": "1909-04-11",           // невідомі місяць/день — "1909-00-00"
    "destroyed_at": "",                   // для існуючого клубу порожньо
    "stadium": "Varmárvöllur, Cap. 2,500",
    "city": "Mosfellsbær",
    "names": []                           // історичні назви: {"name","from_year","to_year","note"}
}
```

- **Логотип:** `database/data/images/clubs/<country>/<slug>.webp`, висота ~250 px (з Вікіпедії; якщо там немає, з Transfermarkt).
- **Історичні назви (`names`):** лише з джерел і з роками. `from_year` = рік назви, `to_year` = рік наступної, у поточної `null`.
- Перед додаванням перевір, що клубу справді немає в базі (за містом і за написанням рідною мовою).
- Клуби не дублюються: сідер шукає за slug (`updateOrCreate`), повторний запуск лише оновлює.

## Новий сезон (`seasons/2026/new-seasons.json`)

Масив сезонів. Структура така сама, як у `seasons/<country>.json`.

```jsonc
{
    "_country": "iceland",                // лише підказка, сідер ігнорує
    "_competition": "Besta deild karla",  // лише підказка, сідер ігнорує
    "name": "2026",                       // календарний рік або "2025-26" для осінь–весна
    "competition_id": 71,                 // id змагання (див. competitions у БД)
    "result": {
        "score": null,                    // для кубків рахунок фіналу, напр. "2-1" або "3-3, pen. 4-2"
        "places": {
            "champion": ["Víkingur Reykjavík"],
            "runner_up": ["KR Reykjavík"],
            "third_place": ["Fram Reykjavík"]   // у кубків немає
        }
    }
}
```

- **Назви клубів** у `places` мають збігатися з `clubs.name` у базі буква в букву. Якщо клуба не знайдено, сідер мовчки пропускає його, тож місце не зʼявиться. Перевірка: `select name from clubs where name = '…'`.
- Сезон ідентифікується парою `name` + `competition_id`. Повторний запуск оновлює результат, дублів не буде.
- **Не заливай порожні записи** (з `champion: []`): створиться порожній сезон. Заповни або прибери їх.
- **Формат назви сезону залежить від змагання.** Весна–осінь (Білорусь, Естонія, Фарери, Фінляндія, Грузія, Ісландія, Казахстан, Латвія, Литва, Норвегія, Ірландія, Швеція) мають «2026». Кубки Білорусі, Естонії, Норвегії та Швеції йдуть через два роки: наступний «2026-27».
- **Усі `competition_id` у файлах країн** збігаються з порядком змагань у `database/data/competitions/*.json` (за алфавітом файлів).

## Скільки це займає на проді

`NewClubs2026Seeder` і `NewSeasons2026Seeder` проганяють лише свої файли (кілька записів), тому працюють за секунди. Повний `db:seed` / `migrate:fresh --seed` — це лише для розгортання з нуля (там уже є `EuroSeeder` для єврокубків).
