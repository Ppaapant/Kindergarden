-- ============================================
-- ВСЕ В ОДНОМУ ФАЙЛІ ДЛЯ БАТЬКІВСЬКОГО КАБІНЕТУ
-- Просто скопіюйте весь цей файл і виконайте в phpMyAdmin
-- ============================================

USE kindergarten_db;

-- ============================================
-- 1. СТВОРЕННЯ ТАБЛИЦЬ (якщо їх немає)
-- ============================================

-- Таблиця сповіщень
CREATE TABLE IF NOT EXISTS Notifications (
    ID_Notification INT PRIMARY KEY AUTO_INCREMENT,
    ID_User INT NOT NULL,
    Title VARCHAR(255) NOT NULL,
    Message TEXT NOT NULL,
    Type ENUM('info', 'warning', 'success', 'error') DEFAULT 'info',
    Is_Read BOOLEAN DEFAULT FALSE,
    Created_At DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_read (ID_User, Is_Read),
    INDEX idx_created (Created_At)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Таблиця повідомлень
CREATE TABLE IF NOT EXISTS Messages (
    ID_Message INT PRIMARY KEY AUTO_INCREMENT,
    ID_From_User INT NOT NULL,
    ID_To_User INT NOT NULL,
    Subject VARCHAR(255) NULL,
    Message TEXT NOT NULL,
    Is_Read BOOLEAN DEFAULT FALSE,
    Created_At DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_to_user (ID_To_User, Is_Read),
    INDEX idx_from_user (ID_From_User),
    INDEX idx_created (Created_At)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Таблиця медичних записів
CREATE TABLE IF NOT EXISTS Medical_Records (
    ID_Record INT PRIMARY KEY AUTO_INCREMENT,
    ID_Dytyny INT NOT NULL,
    Record_Type ENUM('vaccination', 'allergy', 'chronic', 'note') NOT NULL,
    Description TEXT NOT NULL,
    Date DATE NOT NULL,
    INDEX idx_child (ID_Dytyny),
    INDEX idx_type (Record_Type),
    INDEX idx_date (Date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Таблиця меню
CREATE TABLE IF NOT EXISTS Menu (
    ID_Menu INT PRIMARY KEY AUTO_INCREMENT,
    Date DATE NOT NULL,
    Meal_Type ENUM('breakfast', 'lunch', 'snack', 'dinner') NOT NULL,
    Dish_Name VARCHAR(255) NOT NULL,
    Description TEXT,
    INDEX idx_date (Date),
    INDEX idx_meal_type (Meal_Type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Таблиця подій
CREATE TABLE IF NOT EXISTS Events (
    ID_Event INT PRIMARY KEY AUTO_INCREMENT,
    Title VARCHAR(255) NOT NULL,
    Description TEXT,
    Event_Date DATETIME NOT NULL,
    Event_Type ENUM('holiday', 'meeting', 'excursion', 'medical', 'other') DEFAULT 'other',
    ID_Grupy VARCHAR(10) NULL,
    Created_By INT NOT NULL,
    INDEX idx_date (Event_Date),
    INDEX idx_type (Event_Type),
    INDEX idx_grupy (ID_Grupy),
    INDEX idx_created_by (Created_By)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Таблиця зв'язку вчитель-група
CREATE TABLE IF NOT EXISTS Teacher_Groups (
    ID_Link INT PRIMARY KEY AUTO_INCREMENT,
    ID_User INT NOT NULL,
    ID_Grupy VARCHAR(10) NOT NULL,
    Is_Main_Teacher BOOLEAN DEFAULT FALSE,
    UNIQUE KEY unique_teacher_group (ID_User, ID_Grupy),
    INDEX idx_teacher (ID_User),
    INDEX idx_group (ID_Grupy)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 2. ДОДАВАННЯ КОЛОНОК (якщо їх немає)
-- ============================================

SET @dbname = DATABASE();

-- Додаємо Subject до Messages (якщо немає)
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'Messages' AND COLUMN_NAME = 'Subject');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE Messages ADD COLUMN Subject VARCHAR(255) NULL AFTER ID_To_User', 
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Додаємо Is_Read до Messages (якщо немає)
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'Messages' AND COLUMN_NAME = 'Is_Read');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE Messages ADD COLUMN Is_Read BOOLEAN DEFAULT FALSE', 
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Додаємо Reason_Absence до Zhurnal (якщо немає)
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'Zhurnal' AND COLUMN_NAME = 'Reason_Absence');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE Zhurnal ADD COLUMN Reason_Absence VARCHAR(255) NULL', 
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Додаємо Notes до Zhurnal (якщо немає)
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'Zhurnal' AND COLUMN_NAME = 'Notes');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE Zhurnal ADD COLUMN Notes TEXT NULL', 
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Додаємо ID_Teacher до Zhurnal (якщо немає)
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'Zhurnal' AND COLUMN_NAME = 'ID_Teacher');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE Zhurnal ADD COLUMN ID_Teacher INT NULL', 
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Додаємо індекс для ID_Teacher в Zhurnal (якщо немає)
SET @idx_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS 
    WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'Zhurnal' AND INDEX_NAME = 'idx_teacher');
SET @sql = IF(@idx_exists = 0, 
    'CREATE INDEX idx_teacher ON Zhurnal(ID_Teacher)', 
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Додаємо Is_Main_Teacher до Teacher_Groups (якщо немає)
SET @col_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = @dbname AND TABLE_NAME = 'Teacher_Groups' AND COLUMN_NAME = 'Is_Main_Teacher');
SET @sql = IF(@col_exists = 0, 
    'ALTER TABLE Teacher_Groups ADD COLUMN Is_Main_Teacher BOOLEAN DEFAULT FALSE', 
    'SELECT 1');
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- ============================================
-- 3. ОТРИМУЄМО ID КОРИСТУВАЧІВ ТА ДІТЕЙ
-- Спочатку знаходимо батьків, потім їх дітей
-- ============================================

-- Отримуємо батьків (parent1-parent5 або перших 5 батьків)
SET @parent1_id = (SELECT ID_User FROM Users WHERE Login = 'parent1' AND Role = 'parent' LIMIT 1);
SET @parent2_id = (SELECT ID_User FROM Users WHERE Login = 'parent2' AND Role = 'parent' LIMIT 1);
SET @parent3_id = (SELECT ID_User FROM Users WHERE Login = 'parent3' AND Role = 'parent' LIMIT 1);
SET @parent4_id = (SELECT ID_User FROM Users WHERE Login = 'parent4' AND Role = 'parent' LIMIT 1);
SET @parent5_id = (SELECT ID_User FROM Users WHERE Login = 'parent5' AND Role = 'parent' LIMIT 1);

-- Якщо батьків з такими логінами немає, беремо перших 5 батьків
SET @parent1_id = IFNULL(@parent1_id, (SELECT ID_User FROM Users WHERE Role = 'parent' ORDER BY ID_User LIMIT 1));
SET @parent2_id = IFNULL(@parent2_id, (SELECT ID_User FROM Users WHERE Role = 'parent' ORDER BY ID_User LIMIT 1 OFFSET 1));
SET @parent3_id = IFNULL(@parent3_id, (SELECT ID_User FROM Users WHERE Role = 'parent' ORDER BY ID_User LIMIT 1 OFFSET 2));
SET @parent4_id = IFNULL(@parent4_id, (SELECT ID_User FROM Users WHERE Role = 'parent' ORDER BY ID_User LIMIT 1 OFFSET 3));
SET @parent5_id = IFNULL(@parent5_id, (SELECT ID_User FROM Users WHERE Role = 'parent' ORDER BY ID_User LIMIT 1 OFFSET 4));

-- Отримуємо ID дітей для цих батьків
SET @child1_id = (SELECT ID_Dytyny FROM Users WHERE ID_User = @parent1_id AND Role = 'parent' LIMIT 1);
SET @child2_id = (SELECT ID_Dytyny FROM Users WHERE ID_User = @parent2_id AND Role = 'parent' LIMIT 1);
SET @child3_id = (SELECT ID_Dytyny FROM Users WHERE ID_User = @parent3_id AND Role = 'parent' LIMIT 1);
SET @child4_id = (SELECT ID_Dytyny FROM Users WHERE ID_User = @parent4_id AND Role = 'parent' LIMIT 1);
SET @child5_id = (SELECT ID_Dytyny FROM Users WHERE ID_User = @parent5_id AND Role = 'parent' LIMIT 1);

-- Якщо дітей немає, беремо перших 5 дітей
SET @child1_id = IFNULL(@child1_id, (SELECT ID_Dytyny FROM Dity ORDER BY ID_Dytyny LIMIT 1));
SET @child2_id = IFNULL(@child2_id, (SELECT ID_Dytyny FROM Dity ORDER BY ID_Dytyny LIMIT 1 OFFSET 1));
SET @child3_id = IFNULL(@child3_id, (SELECT ID_Dytyny FROM Dity ORDER BY ID_Dytyny LIMIT 1 OFFSET 2));
SET @child4_id = IFNULL(@child4_id, (SELECT ID_Dytyny FROM Dity ORDER BY ID_Dytyny LIMIT 1 OFFSET 3));
SET @child5_id = IFNULL(@child5_id, (SELECT ID_Dytyny FROM Dity ORDER BY ID_Dytyny LIMIT 1 OFFSET 4));

-- Оновлюємо ID_Dytyny для батьків якщо вони не встановлені
UPDATE Users SET ID_Dytyny = @child1_id WHERE ID_User = @parent1_id AND (ID_Dytyny IS NULL OR ID_Dytyny = 0);
UPDATE Users SET ID_Dytyny = @child2_id WHERE ID_User = @parent2_id AND (ID_Dytyny IS NULL OR ID_Dytyny = 0);
UPDATE Users SET ID_Dytyny = @child3_id WHERE ID_User = @parent3_id AND (ID_Dytyny IS NULL OR ID_Dytyny = 0);
UPDATE Users SET ID_Dytyny = @child4_id WHERE ID_User = @parent4_id AND (ID_Dytyny IS NULL OR ID_Dytyny = 0);
UPDATE Users SET ID_Dytyny = @child5_id WHERE ID_User = @parent5_id AND (ID_Dytyny IS NULL OR ID_Dytyny = 0);

-- Отримуємо вчителів
SET @teacher1_id = (SELECT ID_User FROM Users WHERE Role = 'teacher' ORDER BY ID_User LIMIT 1);
SET @teacher2_id = (SELECT ID_User FROM Users WHERE Role = 'teacher' ORDER BY ID_User LIMIT 1 OFFSET 1);
SET @teacher3_id = (SELECT ID_User FROM Users WHERE Role = 'teacher' ORDER BY ID_User LIMIT 1 OFFSET 2);

-- ============================================
-- 4. ВІДВІДУВАНІСТЬ З ПРИМІТКАМИ (Zhurnal)
-- ============================================

-- Видаляємо старі записи для знайдених дітей (останні 30 днів)
DELETE FROM Zhurnal 
WHERE ID_Dytyny IN (@child1_id, @child2_id, @child3_id, @child4_id, @child5_id)
AND ID_Dytyny IS NOT NULL
AND Data_Zapysu >= DATE_SUB(CURDATE(), INTERVAL 30 DAY);

-- Вставляємо дані для дитини 1 (останні 20 днів + поточний місяць)
INSERT IGNORE INTO Zhurnal (ID_Dytyny, Data_Zapysu, Status, Prymitka, Notes, ID_Teacher)
SELECT * FROM (
    SELECT @child1_id as ID_Dytyny, CURDATE() as Data_Zapysu, 'present' as Status, NULL as Prymitka, 'Активний на заняттях' as Notes, @teacher1_id as ID_Teacher
    UNION ALL SELECT @child1_id, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'present', NULL, 'Чудово працював на заняттях, допомагав іншим дітям', @teacher1_id
    UNION ALL SELECT @child1_id, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'present', NULL, 'Активний на фізкультурі, показав хороші результати', @teacher1_id
    UNION ALL SELECT @child1_id, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'present', NULL, NULL, @teacher1_id
    UNION ALL SELECT @child1_id, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'absent', 'Хвороба', 'Пропустив через застуду', @teacher1_id
    UNION ALL SELECT @child1_id, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'absent', 'Хвороба', NULL, @teacher1_id
    UNION ALL SELECT @child1_id, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'present', NULL, 'Повернувся після хвороби, добре почувається', @teacher1_id
    UNION ALL SELECT @child1_id, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'present', NULL, 'Відмінно виконав творче завдання', @teacher1_id
    UNION ALL SELECT @child1_id, DATE_SUB(CURDATE(), INTERVAL 8 DAY), 'present', NULL, NULL, @teacher1_id
    UNION ALL SELECT @child1_id, DATE_SUB(CURDATE(), INTERVAL 9 DAY), 'present', NULL, 'Допомагав прибирати іграшки', @teacher1_id
    UNION ALL SELECT @child1_id, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'present', NULL, NULL, @teacher1_id
    UNION ALL SELECT @child1_id, DATE_SUB(CURDATE(), INTERVAL 11 DAY), 'present', NULL, 'Добре спілкується з однолітками', @teacher1_id
    UNION ALL SELECT @child1_id, DATE_SUB(CURDATE(), INTERVAL 12 DAY), 'present', NULL, NULL, @teacher1_id
    UNION ALL SELECT @child1_id, DATE_SUB(CURDATE(), INTERVAL 13 DAY), 'present', NULL, 'Активний на заняттях', @teacher1_id
    UNION ALL SELECT @child1_id, DATE_SUB(CURDATE(), INTERVAL 14 DAY), 'present', NULL, NULL, @teacher1_id
    UNION ALL SELECT @child1_id, DATE_SUB(CURDATE(), INTERVAL 15 DAY), 'present', NULL, NULL, @teacher1_id
    UNION ALL SELECT @child1_id, DATE_SUB(CURDATE(), INTERVAL 16 DAY), 'present', NULL, 'Відмінно виконує завдання', @teacher1_id
    UNION ALL SELECT @child1_id, DATE_SUB(CURDATE(), INTERVAL 17 DAY), 'present', NULL, NULL, @teacher1_id
    UNION ALL SELECT @child1_id, DATE_SUB(CURDATE(), INTERVAL 18 DAY), 'present', NULL, NULL, @teacher1_id
    UNION ALL SELECT @child1_id, DATE_SUB(CURDATE(), INTERVAL 19 DAY), 'present', NULL, 'Добре адаптується в групі', @teacher1_id
    UNION ALL SELECT @child1_id, DATE_SUB(CURDATE(), INTERVAL 20 DAY), 'present', NULL, NULL, @teacher1_id
) as temp WHERE temp.ID_Dytyny IS NOT NULL;

-- Вставляємо дані для дитини 2
INSERT IGNORE INTO Zhurnal (ID_Dytyny, Data_Zapysu, Status, Prymitka, Notes, ID_Teacher)
SELECT * FROM (
    SELECT @child2_id as ID_Dytyny, CURDATE() as Data_Zapysu, 'present' as Status, NULL as Prymitka, 'Активна на заняттях' as Notes, @teacher1_id as ID_Teacher
    UNION ALL SELECT @child2_id, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'present', NULL, 'Дуже активна, бере участь у всіх іграх', @teacher1_id
    UNION ALL SELECT @child2_id, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'present', NULL, 'Чудово співає, брала участь у музичному занятті', @teacher1_id
    UNION ALL SELECT @child2_id, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'present', NULL, NULL, @teacher1_id
    UNION ALL SELECT @child2_id, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'present', NULL, 'Допомагала молодшим дітям', @teacher1_id
    UNION ALL SELECT @child2_id, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'present', NULL, NULL, @teacher1_id
    UNION ALL SELECT @child2_id, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'present', NULL, 'Відмінно малює, показала свої роботи', @teacher1_id
    UNION ALL SELECT @child2_id, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'present', NULL, NULL, @teacher1_id
    UNION ALL SELECT @child2_id, DATE_SUB(CURDATE(), INTERVAL 8 DAY), 'present', NULL, 'Активна на прогулянці', @teacher1_id
    UNION ALL SELECT @child2_id, DATE_SUB(CURDATE(), INTERVAL 9 DAY), 'present', NULL, NULL, @teacher1_id
    UNION ALL SELECT @child2_id, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'present', NULL, NULL, @teacher1_id
    UNION ALL SELECT @child2_id, DATE_SUB(CURDATE(), INTERVAL 11 DAY), 'present', NULL, 'Бере участь у всіх активностях', @teacher1_id
    UNION ALL SELECT @child2_id, DATE_SUB(CURDATE(), INTERVAL 12 DAY), 'present', NULL, NULL, @teacher1_id
    UNION ALL SELECT @child2_id, DATE_SUB(CURDATE(), INTERVAL 13 DAY), 'present', NULL, NULL, @teacher1_id
    UNION ALL SELECT @child2_id, DATE_SUB(CURDATE(), INTERVAL 14 DAY), 'present', NULL, NULL, @teacher1_id
    UNION ALL SELECT @child2_id, DATE_SUB(CURDATE(), INTERVAL 15 DAY), 'present', NULL, NULL, @teacher1_id
    UNION ALL SELECT @child2_id, DATE_SUB(CURDATE(), INTERVAL 16 DAY), 'present', NULL, 'Чудово спілкується', @teacher1_id
    UNION ALL SELECT @child2_id, DATE_SUB(CURDATE(), INTERVAL 17 DAY), 'present', NULL, NULL, @teacher1_id
    UNION ALL SELECT @child2_id, DATE_SUB(CURDATE(), INTERVAL 18 DAY), 'present', NULL, NULL, @teacher1_id
    UNION ALL SELECT @child2_id, DATE_SUB(CURDATE(), INTERVAL 19 DAY), 'present', NULL, 'Відмінно виконує завдання', @teacher1_id
    UNION ALL SELECT @child2_id, DATE_SUB(CURDATE(), INTERVAL 20 DAY), 'present', NULL, NULL, @teacher1_id
) as temp WHERE temp.ID_Dytyny IS NOT NULL;

-- Вставляємо дані для дитини 3
INSERT IGNORE INTO Zhurnal (ID_Dytyny, Data_Zapysu, Status, Prymitka, Notes, ID_Teacher)
SELECT * FROM (
    SELECT @child3_id as ID_Dytyny, CURDATE() as Data_Zapysu, 'present' as Status, NULL as Prymitka, 'Активний на заняттях' as Notes, @teacher2_id as ID_Teacher
    UNION ALL SELECT @child3_id, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'present', NULL, 'Добре розвивається, цікавиться малюванням', @teacher2_id
    UNION ALL SELECT @child3_id, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'present', NULL, 'Показав відмінні результати в логічних іграх', @teacher2_id
    UNION ALL SELECT @child3_id, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child3_id, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'present', NULL, 'Активний на заняттях, задає багато питань', @teacher2_id
    UNION ALL SELECT @child3_id, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child3_id, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'present', NULL, 'Допомагав організувати гру', @teacher2_id
    UNION ALL SELECT @child3_id, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child3_id, DATE_SUB(CURDATE(), INTERVAL 8 DAY), 'present', NULL, 'Чудово читає вірші', @teacher2_id
    UNION ALL SELECT @child3_id, DATE_SUB(CURDATE(), INTERVAL 9 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child3_id, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child3_id, DATE_SUB(CURDATE(), INTERVAL 11 DAY), 'present', NULL, 'Швидко вчиться', @teacher2_id
    UNION ALL SELECT @child3_id, DATE_SUB(CURDATE(), INTERVAL 12 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child3_id, DATE_SUB(CURDATE(), INTERVAL 13 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child3_id, DATE_SUB(CURDATE(), INTERVAL 14 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child3_id, DATE_SUB(CURDATE(), INTERVAL 15 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child3_id, DATE_SUB(CURDATE(), INTERVAL 16 DAY), 'present', NULL, 'Відмінно виконує завдання', @teacher2_id
    UNION ALL SELECT @child3_id, DATE_SUB(CURDATE(), INTERVAL 17 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child3_id, DATE_SUB(CURDATE(), INTERVAL 18 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child3_id, DATE_SUB(CURDATE(), INTERVAL 19 DAY), 'present', NULL, 'Добре спілкується', @teacher2_id
    UNION ALL SELECT @child3_id, DATE_SUB(CURDATE(), INTERVAL 20 DAY), 'present', NULL, NULL, @teacher2_id
) as temp WHERE temp.ID_Dytyny IS NOT NULL;

-- Вставляємо дані для дитини 4
INSERT IGNORE INTO Zhurnal (ID_Dytyny, Data_Zapysu, Status, Prymitka, Notes, ID_Teacher)
SELECT * FROM (
    SELECT @child4_id as ID_Dytyny, CURDATE() as Data_Zapysu, 'present' as Status, NULL as Prymitka, 'Активна на заняттях' as Notes, @teacher2_id as ID_Teacher
    UNION ALL SELECT @child4_id, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'present', NULL, 'Повернулася після хвороби, добре адаптується', @teacher2_id
    UNION ALL SELECT @child4_id, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child4_id, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'present', NULL, 'Активна на музичних заняттях', @teacher2_id
    UNION ALL SELECT @child4_id, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child4_id, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'present', NULL, 'Допомагала прибирати після обіду', @teacher2_id
    UNION ALL SELECT @child4_id, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child4_id, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'present', NULL, 'Відмінно виконує завдання', @teacher2_id
    UNION ALL SELECT @child4_id, DATE_SUB(CURDATE(), INTERVAL 8 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child4_id, DATE_SUB(CURDATE(), INTERVAL 9 DAY), 'present', NULL, 'Чудово танцює', @teacher2_id
    UNION ALL SELECT @child4_id, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child4_id, DATE_SUB(CURDATE(), INTERVAL 11 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child4_id, DATE_SUB(CURDATE(), INTERVAL 12 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child4_id, DATE_SUB(CURDATE(), INTERVAL 13 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child4_id, DATE_SUB(CURDATE(), INTERVAL 14 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child4_id, DATE_SUB(CURDATE(), INTERVAL 15 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child4_id, DATE_SUB(CURDATE(), INTERVAL 16 DAY), 'present', NULL, 'Відмінно спілкується', @teacher2_id
    UNION ALL SELECT @child4_id, DATE_SUB(CURDATE(), INTERVAL 17 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child4_id, DATE_SUB(CURDATE(), INTERVAL 18 DAY), 'present', NULL, NULL, @teacher2_id
    UNION ALL SELECT @child4_id, DATE_SUB(CURDATE(), INTERVAL 19 DAY), 'present', NULL, 'Добре виконує завдання', @teacher2_id
    UNION ALL SELECT @child4_id, DATE_SUB(CURDATE(), INTERVAL 20 DAY), 'present', NULL, NULL, @teacher2_id
) as temp WHERE temp.ID_Dytyny IS NOT NULL;

-- Вставляємо дані для дитини 5
INSERT IGNORE INTO Zhurnal (ID_Dytyny, Data_Zapysu, Status, Prymitka, Notes, ID_Teacher)
SELECT * FROM (
    SELECT @child5_id as ID_Dytyny, CURDATE() as Data_Zapysu, 'present' as Status, NULL as Prymitka, 'Готується до школи, показує відмінні результати' as Notes, @teacher3_id as ID_Teacher
    UNION ALL SELECT @child5_id, DATE_SUB(CURDATE(), INTERVAL 1 DAY), 'present', NULL, 'Відмінно читає та пише', @teacher3_id
    UNION ALL SELECT @child5_id, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 'present', NULL, NULL, @teacher3_id
    UNION ALL SELECT @child5_id, DATE_SUB(CURDATE(), INTERVAL 3 DAY), 'present', NULL, 'Допомагав молодшим дітям з завданнями', @teacher3_id
    UNION ALL SELECT @child5_id, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'present', NULL, NULL, @teacher3_id
    UNION ALL SELECT @child5_id, DATE_SUB(CURDATE(), INTERVAL 5 DAY), 'present', NULL, 'Активний лідер у групі', @teacher3_id
    UNION ALL SELECT @child5_id, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'present', NULL, NULL, @teacher3_id
    UNION ALL SELECT @child5_id, DATE_SUB(CURDATE(), INTERVAL 7 DAY), 'present', NULL, 'Чудово вирішує математичні задачі', @teacher3_id
    UNION ALL SELECT @child5_id, DATE_SUB(CURDATE(), INTERVAL 8 DAY), 'present', NULL, NULL, @teacher3_id
    UNION ALL SELECT @child5_id, DATE_SUB(CURDATE(), INTERVAL 9 DAY), 'present', NULL, NULL, @teacher3_id
    UNION ALL SELECT @child5_id, DATE_SUB(CURDATE(), INTERVAL 10 DAY), 'present', NULL, NULL, @teacher3_id
    UNION ALL SELECT @child5_id, DATE_SUB(CURDATE(), INTERVAL 11 DAY), 'present', NULL, NULL, @teacher3_id
    UNION ALL SELECT @child5_id, DATE_SUB(CURDATE(), INTERVAL 12 DAY), 'present', NULL, NULL, @teacher3_id
    UNION ALL SELECT @child5_id, DATE_SUB(CURDATE(), INTERVAL 13 DAY), 'present', NULL, NULL, @teacher3_id
    UNION ALL SELECT @child5_id, DATE_SUB(CURDATE(), INTERVAL 14 DAY), 'present', NULL, NULL, @teacher3_id
    UNION ALL SELECT @child5_id, DATE_SUB(CURDATE(), INTERVAL 15 DAY), 'present', NULL, NULL, @teacher3_id
    UNION ALL SELECT @child5_id, DATE_SUB(CURDATE(), INTERVAL 16 DAY), 'present', NULL, 'Відмінно виконує завдання', @teacher3_id
    UNION ALL SELECT @child5_id, DATE_SUB(CURDATE(), INTERVAL 17 DAY), 'present', NULL, NULL, @teacher3_id
    UNION ALL SELECT @child5_id, DATE_SUB(CURDATE(), INTERVAL 18 DAY), 'present', NULL, NULL, @teacher3_id
    UNION ALL SELECT @child5_id, DATE_SUB(CURDATE(), INTERVAL 19 DAY), 'present', NULL, 'Добре спілкується', @teacher3_id
    UNION ALL SELECT @child5_id, DATE_SUB(CURDATE(), INTERVAL 20 DAY), 'present', NULL, NULL, @teacher3_id
) as temp WHERE temp.ID_Dytyny IS NOT NULL;

-- ============================================
-- 5. СПОВІЩЕННЯ (Notifications)
-- ============================================

-- Видаляємо старі сповіщення
DELETE FROM Notifications 
WHERE ID_User IN (@parent1_id, @parent2_id, @parent3_id, @parent4_id, @parent5_id);

-- Вставляємо нові сповіщення
INSERT IGNORE INTO Notifications (ID_User, Title, Message, Type, Is_Read, Created_At)
SELECT * FROM (
    SELECT @parent1_id as ID_User, 'Важлива подія' as Title, 'Запрошуємо на святкування Дня матері 8 березня о 10:00. Будемо раді бачити вас!' as Message, 'info' as Type, FALSE as Is_Read, DATE_SUB(NOW(), INTERVAL 2 DAY) as Created_At
    UNION ALL SELECT @parent1_id, 'Нагадування', 'Не забудьте принести форму для фізкультури до п\'ятниці', 'warning', FALSE, DATE_SUB(NOW(), INTERVAL 1 DAY)
    UNION ALL SELECT @parent1_id, 'Святкування', 'У п\'ятницю святкуємо день народження в групі. Будемо раді вашій участі!', 'success', TRUE, DATE_SUB(NOW(), INTERVAL 5 DAY)
    UNION ALL SELECT @parent1_id, 'Екскурсія', 'Планується екскурсія до зоопарку наступного тижня. Потрібна згода батьків.', 'info', FALSE, DATE_SUB(NOW(), INTERVAL 3 DAY)
    UNION ALL SELECT @parent1_id, 'Медичний огляд', 'Заплановано медичний огляд дітей на наступному тижні', 'info', TRUE, DATE_SUB(NOW(), INTERVAL 7 DAY)
    UNION ALL SELECT @parent2_id, 'Важлива подія', 'Запрошуємо на святкування Дня матері 8 березня о 10:00', 'info', FALSE, DATE_SUB(NOW(), INTERVAL 2 DAY)
    UNION ALL SELECT @parent2_id, 'Нагадування', 'Не забудьте принести форму для фізкультури', 'warning', TRUE, DATE_SUB(NOW(), INTERVAL 1 DAY)
    UNION ALL SELECT @parent2_id, 'День народження', 'Марія завтра святкує день народження! Будемо раді бачити вас на святкуванні.', 'success', FALSE, DATE_SUB(NOW(), INTERVAL 0 DAY)
    UNION ALL SELECT @parent2_id, 'Творчий конкурс', 'Оголошується конкурс малюнків "Моя родина". Термін подачі - до кінця місяця.', 'info', FALSE, DATE_SUB(NOW(), INTERVAL 4 DAY)
    UNION ALL SELECT @parent2_id, 'Батьківські збори', 'Запрошуємо на батьківські збори 25 лютого о 18:00', 'info', TRUE, DATE_SUB(NOW(), INTERVAL 6 DAY)
    UNION ALL SELECT @parent3_id, 'Важлива подія', 'Запрошуємо на святкування Дня матері 8 березня о 10:00', 'info', FALSE, DATE_SUB(NOW(), INTERVAL 2 DAY)
    UNION ALL SELECT @parent3_id, 'Успіхи дитини', 'Дмитро показує відмінні результати в малюванні. Рекомендую продовжити розвиток вдома.', 'success', FALSE, DATE_SUB(NOW(), INTERVAL 1 DAY)
    UNION ALL SELECT @parent3_id, 'Екскурсія', 'Планується екскурсія до музею наступного тижня', 'info', FALSE, DATE_SUB(NOW(), INTERVAL 3 DAY)
    UNION ALL SELECT @parent3_id, 'Фотосесія', 'Планується групова фотосесія. Потрібна згода батьків.', 'info', TRUE, DATE_SUB(NOW(), INTERVAL 5 DAY)
    UNION ALL SELECT @parent4_id, 'Важлива подія', 'Запрошуємо на святкування Дня матері 8 березня о 10:00', 'info', FALSE, DATE_SUB(NOW(), INTERVAL 2 DAY)
    UNION ALL SELECT @parent4_id, 'Повернення після хвороби', 'Софія повернулася після хвороби і добре адаптується до групових занять.', 'info', TRUE, DATE_SUB(NOW(), INTERVAL 2 DAY)
    UNION ALL SELECT @parent4_id, 'Танцювальний конкурс', 'Оголошується конкурс танців. Реєстрація до кінця тижня.', 'info', FALSE, DATE_SUB(NOW(), INTERVAL 1 DAY)
    UNION ALL SELECT @parent4_id, 'Нагадування', 'Не забудьте принести зміну одягу', 'warning', FALSE, DATE_SUB(NOW(), INTERVAL 0 DAY)
    UNION ALL SELECT @parent5_id, 'Важлива подія', 'Запрошуємо на святкування Дня матері 8 березня о 10:00', 'info', FALSE, DATE_SUB(NOW(), INTERVAL 2 DAY)
    UNION ALL SELECT @parent5_id, 'Підготовка до школи', 'Артем готовий до школи. Всі навички відповідають вимогам. Рекомендую продовжити підготовку вдома.', 'success', FALSE, DATE_SUB(NOW(), INTERVAL 1 DAY)
    UNION ALL SELECT @parent5_id, 'Випускний', 'Планується випускний вечір для підготовчої групи. Деталі надамо пізніше.', 'info', FALSE, DATE_SUB(NOW(), INTERVAL 4 DAY)
    UNION ALL SELECT @parent5_id, 'Шкільна екскурсія', 'Організовується екскурсія до школи для знайомства з майбутніми вчителями.', 'info', TRUE, DATE_SUB(NOW(), INTERVAL 6 DAY)
) as temp WHERE temp.ID_User IS NOT NULL;

-- ============================================
-- 6. ПОВІДОМЛЕННЯ (Messages)
-- ============================================

-- Видаляємо старі повідомлення
DELETE FROM Messages 
WHERE ID_To_User IN (@parent1_id, @parent2_id, @parent3_id, @parent4_id, @parent5_id);

-- Вставляємо нові повідомлення
INSERT IGNORE INTO Messages (ID_From_User, ID_To_User, Subject, Message, Is_Read, Created_At)
SELECT * FROM (
    SELECT @teacher1_id as ID_From_User, @parent1_id as ID_To_User, 'Про поведінку дитини' as Subject, 'Олександр сьогодні чудово себе повів на заняттях. Брав активну участь у всіх іграх та допомагав іншим дітям. Молодець!' as Message, FALSE as Is_Read, DATE_SUB(NOW(), INTERVAL 1 DAY) as Created_At
    UNION ALL SELECT @teacher1_id, @parent1_id, 'Творчі успіхи', 'Олександр показав відмінні результати в малюванні. Його роботи будуть на виставці. Вітаю!', FALSE, DATE_SUB(NOW(), INTERVAL 3 DAY)
    UNION ALL SELECT @teacher1_id, @parent1_id, 'Повернення після хвороби', 'Олександр повернувся після хвороби і добре адаптується. Всі завдання виконує на відмінно.', TRUE, DATE_SUB(NOW(), INTERVAL 5 DAY)
    UNION ALL SELECT @teacher1_id, @parent1_id, 'Фізкультура', 'Олександр показав хороші результати на фізкультурі. Рекомендую продовжити фізичні вправи вдома.', FALSE, DATE_SUB(NOW(), INTERVAL 7 DAY)
    UNION ALL SELECT @teacher1_id, @parent2_id, 'День народження', 'Марія завтра святкує день народження. Будемо раді бачити вас на святкуванні о 15:00!', FALSE, DATE_SUB(NOW(), INTERVAL 0 DAY)
    UNION ALL SELECT @teacher1_id, @parent2_id, 'Музичні здібності', 'Марія чудово співає та брала активну участь у музичному занятті. Рекомендую розвивати цей талант.', FALSE, DATE_SUB(NOW(), INTERVAL 2 DAY)
    UNION ALL SELECT @teacher1_id, @parent2_id, 'Активність', 'Марія дуже активна та бере участь у всіх іграх. Допомагає молодшим дітям. Молодець!', TRUE, DATE_SUB(NOW(), INTERVAL 4 DAY)
    UNION ALL SELECT @teacher1_id, @parent2_id, 'Творчість', 'Марія відмінно малює. Її роботи будуть на виставці в групі.', FALSE, DATE_SUB(NOW(), INTERVAL 6 DAY)
    UNION ALL SELECT @teacher2_id, @parent3_id, 'Успіхи дитини', 'Дмитро показує відмінні результати в малюванні. Рекомендую продовжити розвиток цього таланту вдома.', TRUE, DATE_SUB(NOW(), INTERVAL 1 DAY)
    UNION ALL SELECT @teacher2_id, @parent3_id, 'Логічні ігри', 'Дмитро показав відмінні результати в логічних іграх. Він дуже кмітливий та швидко вчиться.', FALSE, DATE_SUB(NOW(), INTERVAL 3 DAY)
    UNION ALL SELECT @teacher2_id, @parent3_id, 'Активність', 'Дмитро активний на заняттях та задає багато питань. Це показує його зацікавленість у навчанні.', FALSE, DATE_SUB(NOW(), INTERVAL 5 DAY)
    UNION ALL SELECT @teacher2_id, @parent3_id, 'Читання', 'Дмитро чудово читає вірші. Він готується до участі в конкурсі читців.', TRUE, DATE_SUB(NOW(), INTERVAL 7 DAY)
    UNION ALL SELECT @teacher2_id, @parent4_id, 'Повернення після хвороби', 'Софія повернулася після хвороби і добре адаптується до групових занять. Всі завдання виконує на відмінно.', FALSE, DATE_SUB(NOW(), INTERVAL 2 DAY)
    UNION ALL SELECT @teacher2_id, @parent4_id, 'Танцювальні здібності', 'Софія чудово танцює та брала активну участь у танцювальному занятті. Рекомендую продовжити розвиток.', FALSE, DATE_SUB(NOW(), INTERVAL 4 DAY)
    UNION ALL SELECT @teacher2_id, @parent4_id, 'Музика', 'Софія активна на музичних заняттях. Вона має гарний слух та ритм.', TRUE, DATE_SUB(NOW(), INTERVAL 6 DAY)
    UNION ALL SELECT @teacher2_id, @parent4_id, 'Допомога', 'Софія допомагала прибирати після обіду. Дякую за виховання!', FALSE, DATE_SUB(NOW(), INTERVAL 8 DAY)
    UNION ALL SELECT @teacher3_id, @parent5_id, 'Підготовка до школи', 'Артем готовий до школи. Всі навички відповідають вимогам. Рекомендую продовжити підготовку вдома.', FALSE, DATE_SUB(NOW(), INTERVAL 1 DAY)
    UNION ALL SELECT @teacher3_id, @parent5_id, 'Читання та письмо', 'Артем відмінно читає та пише. Він показує високий рівень підготовки до школи.', FALSE, DATE_SUB(NOW(), INTERVAL 3 DAY)
    UNION ALL SELECT @teacher3_id, @parent5_id, 'Лідерські якості', 'Артем активний лідер у групі. Він допомагає молодшим дітям з завданнями. Молодець!', TRUE, DATE_SUB(NOW(), INTERVAL 5 DAY)
    UNION ALL SELECT @teacher3_id, @parent5_id, 'Математика', 'Артем чудово вирішує математичні задачі. Він готовий до шкільної програми.', FALSE, DATE_SUB(NOW(), INTERVAL 7 DAY)
) as temp WHERE temp.ID_From_User IS NOT NULL AND temp.ID_To_User IS NOT NULL;

-- ============================================
-- 7. МЕДИЧНІ ЗАПИСИ (Medical_Records)
-- ============================================

-- Видаляємо старі медичні записи
DELETE FROM Medical_Records 
WHERE ID_Dytyny IN (@child1_id, @child2_id, @child3_id, @child4_id, @child5_id);

-- Вставляємо нові медичні записи
INSERT IGNORE INTO Medical_Records (ID_Dytyny, Record_Type, Description, Date)
SELECT * FROM (
    SELECT @child1_id as ID_Dytyny, 'vaccination' as Record_Type, 'Щеплення АКДС - проведено 15.01.2024. Реакція нормальна.' as Description, '2024-01-15' as Date
    UNION ALL SELECT @child1_id, 'allergy', 'Алергія на цитрусові. Уникати апельсинів та мандаринів. При симптомах приймати антигістамінні.', '2023-09-01'
    UNION ALL SELECT @child1_id, 'note', 'Регулярний контроль ваги та зросту. Розвиток відповідає віку.', '2024-02-01'
    UNION ALL SELECT @child1_id, 'vaccination', 'Щеплення від кору - заплановано на березень 2024', '2024-03-01'
    UNION ALL SELECT @child2_id, 'vaccination', 'Щеплення від кору - проведено 20.01.2024. Реакція нормальна.', '2024-01-20'
    UNION ALL SELECT @child2_id, 'note', 'Відмінний стан здоров\'я. Регулярні профілактичні огляди.', '2024-02-01'
    UNION ALL SELECT @child2_id, 'vaccination', 'Всі щеплення за календарем виконані. Наступне - у вересні 2024.', '2024-01-20'
    UNION ALL SELECT @child3_id, 'chronic', 'Хронічний бронхіт. Потрібен контроль після фізичних навантажень. Уникати переохолодження.', '2023-09-01'
    UNION ALL SELECT @child3_id, 'note', 'Регулярний контроль дихальної системи. Стан стабільний.', '2024-02-01'
    UNION ALL SELECT @child3_id, 'vaccination', 'Щеплення від грипу - проведено 10.02.2024', '2024-02-10'
    UNION ALL SELECT @child4_id, 'allergy', 'Алергія на молочні продукти. Дотримуватися дієти. При симптомах приймати антигістамінні.', '2023-09-01'
    UNION ALL SELECT @child4_id, 'note', 'Після хвороби стан нормалізувався. Продовжуємо спостереження.', '2024-02-15'
    UNION ALL SELECT @child4_id, 'vaccination', 'Всі щеплення за календарем виконані', '2024-01-05'
    UNION ALL SELECT @child5_id, 'vaccination', 'Щеплення від грипу - проведено 10.02.2024. Реакція нормальна.', '2024-02-10'
    UNION ALL SELECT @child5_id, 'note', 'Відмінний стан здоров\'я. Готовий до школи. Всі медичні документи готові.', '2024-02-01'
    UNION ALL SELECT @child5_id, 'vaccination', 'Всі щеплення за календарем виконані. Медична картка готова для школи.', '2024-02-10'
) as temp WHERE temp.ID_Dytyny IS NOT NULL;

-- ============================================
-- ВИВІД РЕЗУЛЬТАТУ
-- ============================================

SELECT '=== ТЕСТОВІ ДАНІ ДЛЯ БАТЬКІВСЬКОГО КАБІНЕТУ УСПІШНО ДОДАНО ===' as Status;

SELECT 
    (SELECT COUNT(*) FROM Zhurnal WHERE ID_Dytyny IN (@child1_id, @child2_id, @child3_id, @child4_id, @child5_id) AND Notes IS NOT NULL) as 'Записи з примітками',
    (SELECT COUNT(*) FROM Zhurnal WHERE ID_Dytyny IN (@child1_id, @child2_id, @child3_id, @child4_id, @child5_id) AND Data_Zapysu >= DATE_SUB(CURDATE(), INTERVAL 20 DAY)) as 'Всього записів відвідуваності',
    (SELECT COUNT(*) FROM Notifications WHERE ID_User IN (@parent1_id, @parent2_id, @parent3_id, @parent4_id, @parent5_id)) as 'Сповіщення для батьків',
    (SELECT COUNT(*) FROM Messages WHERE ID_To_User IN (@parent1_id, @parent2_id, @parent3_id, @parent4_id, @parent5_id)) as 'Повідомлення для батьків',
    (SELECT COUNT(*) FROM Medical_Records WHERE ID_Dytyny IN (@child1_id, @child2_id, @child3_id, @child4_id, @child5_id)) as 'Медичні записи';
