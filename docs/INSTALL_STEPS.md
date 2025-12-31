# 🔧 Покрокова інструкція встановлення

## ⚠️ Якщо виникає помилка Foreign Key

### Крок 1: Видаліть таблицю Users (якщо вона є з помилкою)

В phpMyAdmin виконайте:
```sql
DROP TABLE IF EXISTS Users;
DROP TABLE IF EXISTS Sessions;
DROP TABLE IF EXISTS Notifications;
DROP TABLE IF EXISTS Events;
DROP TABLE IF EXISTS Menu;
DROP TABLE IF EXISTS Medical_Records;
DROP TABLE IF EXISTS Payments;
DROP TABLE IF EXISTS Messages;
DROP TABLE IF EXISTS Teacher_Groups;
```

### Крок 2: Виконайте спрощений скрипт

1. Відкрийте phpMyAdmin
2. Виберіть базу `kindergarten_db`
3. Перейдіть на вкладку **SQL**
4. Відкрийте файл `database_schema_simple.sql`
5. Скопіюйте весь вміст
6. Вставте в SQL вікно
7. Натисніть **Go** (Виконати)

Цей скрипт створює всі таблиці **БЕЗ Foreign Key** - це дозволить уникнути помилок.

### Крок 3: (Опціонально) Додайте Foreign Key

Якщо хочете додати Foreign Key пізніше:
1. Відкрийте файл `FIX_FOREIGN_KEYS.sql`
2. Виконайте його в phpMyAdmin

**Примітка:** Foreign Key не обов'язкові для роботи системи. Система працюватиме і без них.

## ✅ Перевірка

Після виконання `database_schema_simple.sql` перевірте:

1. Таблиця `Users` створена
2. В таблиці `Users` є запис з логіном `admin`
3. Можете увійти в систему

## 🚀 Швидкий старт

1. Виконайте `database_schema_simple.sql`
2. Відкрийте `http://localhost/kindergarten/login.php`
3. Увійдіть: `admin` / `admin123`

Готово! 🎉

