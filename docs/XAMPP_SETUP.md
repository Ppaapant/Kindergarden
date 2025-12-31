# 🚀 Налаштування для XAMPP

## Крок 1: Запуск XAMPP

1. Відкрийте **XAMPP Control Panel**
2. Запустіть **Apache** (кнопка Start)
3. Запустіть **MySQL** (кнопка Start)

## Крок 2: Створення бази даних

1. Відкрийте браузер
2. Перейдіть на: `http://localhost/phpmyadmin`
3. Натисніть **"New"** (Створити нову базу даних)
4. Назва бази: `kindergarten_db`
5. Collation: `utf8mb4_unicode_ci`
6. Натисніть **"Create"**

## Крок 3: Імпорт структури БД

1. В phpMyAdmin виберіть базу `kindergarten_db`
2. Перейдіть на вкладку **"Import"** (Імпорт)
3. Натисніть **"Choose File"** (Вибрати файл)
4. Виберіть файл `database_schema.sql`
5. Натисніть **"Go"** (Виконати)

АБО скопіюйте весь вміст файлу `database_schema.sql` і виконайте в phpMyAdmin на вкладці **"SQL"**

## Крок 4: Перевірка налаштувань

Відкрийте файл `config.php` і переконайтеся:

```php
define('DB_HOST', 'localhost');      // Для XAMPP завжди localhost
define('DB_USER', 'root');            // За замовчуванням в XAMPP
define('DB_PASS', '');                // Порожній пароль (за замовчуванням)
define('DB_NAME', 'kindergarten_db'); // Назва вашої бази
```

## Крок 5: Розміщення файлів

1. Скопіюйте всю папку `kindergarten` в:
   ```
   C:\xampp\htdocs\kindergarten
   ```

2. Або якщо у вас інша структура, файли повинні бути в папці `htdocs`

## Крок 6: Відкриття системи

1. Відкрийте браузер
2. Перейдіть на: `http://localhost/kindergarten/`
3. Або: `http://localhost/kindergarten/index.php`

## Крок 7: Перший вхід

- **Логін:** `admin`
- **Пароль:** `admin123`

⚠️ **ВАЖЛИВО:** Змініть пароль після першого входу!

## 🔧 Якщо виникають проблеми

### Проблема: "Помилка підключення до БД"
**Рішення:**
- Перевірте чи запущений MySQL в XAMPP
- Перевірте налаштування в `config.php`
- Перевірте чи створена база `kindergarten_db`

### Проблема: "Access denied for user 'root'"
**Рішення:**
- В XAMPP за замовчуванням пароль порожній
- Якщо ви встановили пароль, змініть його в `config.php`

### Проблема: "Table doesn't exist"
**Рішення:**
- Переконайтеся що виконали `database_schema.sql`
- Перевірте чи вибрана правильна база `kindergarten_db`

### Проблема: "Сторінка не відкривається"
**Рішення:**
- Перевірте чи запущений Apache в XAMPP
- Перевірте шлях до файлів (мають бути в `htdocs`)
- Перевірте чи файл називається `index.php`

## 📋 Швидка перевірка

1. ✅ XAMPP Control Panel відкритий
2. ✅ Apache запущений (зелений)
3. ✅ MySQL запущений (зелений)
4. ✅ База `kindergarten_db` створена
5. ✅ SQL скрипт виконано
6. ✅ Файли в папці `htdocs/kindergarten`
7. ✅ `config.php` налаштований правильно

## 🎯 Структура папок для XAMPP

```
C:\xampp\
└── htdocs\
    └── kindergarten\
        ├── config.php
        ├── auth.php
        ├── login.php
        ├── index.php
        ├── database_schema.sql
        └── ... (всі інші файли)
```

## 💡 Корисні посилання

- **phpMyAdmin:** `http://localhost/phpmyadmin`
- **Головна сторінка:** `http://localhost/kindergarten/`
- **Вхід в систему:** `http://localhost/kindergarten/login.php`

## ✅ Готово!

Після виконання всіх кроків система повинна працювати!

Якщо щось не працює - перевірте логи:
- Apache logs: `C:\xampp\apache\logs\error.log`
- MySQL logs: `C:\xampp\mysql\data\*.err`

