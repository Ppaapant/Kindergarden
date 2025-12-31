-- ============================================
-- ВИПРАВЛЕННЯ ПАРОЛІВ ДЛЯ БАТЬКІВСЬКИХ АКАУНТІВ
-- Встановлюємо пароль "admin123" для всіх батьків (як у адміна)
-- ============================================

USE kindergarten_db;

-- Отримуємо хеш пароля з адміна (використовуємо той самий пароль що й адмін)
SET @admin_hash = (SELECT Password FROM Users WHERE Login = 'admin' AND Role = 'director' LIMIT 1);

-- Якщо хеш адміна не знайдено, використовуємо стандартний хеш для admin123
-- Хеш для "admin123": $2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy
SET @default_hash = '$2y$10$N9qo8uLOickgx2ZMRZoMyeIjZAgcfl7p92ldGxad68LJZdL17lhWy';
SET @password_hash = IFNULL(@admin_hash, @default_hash);

-- Оновлюємо паролі для всіх батьків
UPDATE Users 
SET Password = @password_hash
WHERE Role = 'parent';

-- Також оновлюємо паролі для вчителів (щоб всі мали однаковий пароль)
UPDATE Users 
SET Password = @password_hash
WHERE Role = 'teacher';

-- Перевірка
SELECT Login, Role, ID_Dytyny, Is_Active 
FROM Users 
WHERE Role = 'parent'
ORDER BY Login;

SELECT '=== ПАРОЛІ ОНОВЛЕНО ===' as Status;
SELECT 'Логін: parent1, Пароль: admin123' as 'Батько 1 (дитина: Олександр Іваненко)';
SELECT 'Логін: parent2, Пароль: admin123' as 'Батько 2 (дитина: Марія Сидоренко)';
SELECT 'Логін: parent3, Пароль: admin123' as 'Батько 3 (дитина: Дмитро Коваль)';
SELECT 'Логін: parent4, Пароль: admin123' as 'Батько 4 (дитина: Софія Мельник)';
SELECT 'Логін: parent5, Пароль: admin123' as 'Батько 5 (дитина: Артем Ткаченко)';
SELECT 'Логін: teacher1, Пароль: admin123' as 'Вчитель 1';
SELECT 'Логін: teacher2, Пароль: admin123' as 'Вчитель 2';
SELECT 'Логін: teacher3, Пароль: admin123' as 'Вчитель 3';
SELECT 'Логін: admin, Пароль: admin123' as 'Директор';

