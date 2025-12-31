-- ============================================
-- СТВОРЕННЯ ВІДСУТНІХ ТАБЛИЦЬ
-- Виконайте цей скрипт якщо є помилки про відсутні таблиці
-- ============================================

USE kindergarten_db;

-- ============================================
-- 1. ТАБЛИЦЯ СПОВІЩЕНЬ (Notifications)
-- ============================================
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

-- ============================================
-- 2. ТАБЛИЦЯ ПОВІДОМЛЕНЬ (Messages)
-- ============================================
CREATE TABLE IF NOT EXISTS Messages (
    ID_Message INT PRIMARY KEY AUTO_INCREMENT,
    ID_From_User INT NOT NULL,
    ID_To_User INT NOT NULL,
    Subject VARCHAR(255),
    Message TEXT NOT NULL,
    Is_Read BOOLEAN DEFAULT FALSE,
    Created_At DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_to_user (ID_To_User, Is_Read),
    INDEX idx_from_user (ID_From_User),
    INDEX idx_created (Created_At)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Додаємо колонки якщо їх немає
SET @dbname = DATABASE();
SET @tablename = "Messages";

-- Колонка Subject
SET @columnname = "Subject";
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  "SELECT 1",
  CONCAT("ALTER TABLE ", @tablename, " ADD COLUMN ", @columnname, " VARCHAR(255) NULL AFTER ID_To_User")
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Колонка Is_Read
SET @columnname = "Is_Read";
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  "SELECT 1",
  CONCAT("ALTER TABLE ", @tablename, " ADD COLUMN ", @columnname, " BOOLEAN DEFAULT FALSE")
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- ============================================
-- 3. ТАБЛИЦЯ МЕДИЧНИХ ЗАПИСІВ (Medical_Records)
-- ============================================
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

-- ============================================
-- 4. ТАБЛИЦЯ МЕНЮ ХАРЧУВАННЯ (Menu)
-- ============================================
CREATE TABLE IF NOT EXISTS Menu (
    ID_Menu INT PRIMARY KEY AUTO_INCREMENT,
    Date DATE NOT NULL,
    Meal_Type ENUM('breakfast', 'lunch', 'snack', 'dinner') NOT NULL,
    Dish_Name VARCHAR(255) NOT NULL,
    Description TEXT,
    INDEX idx_date (Date),
    INDEX idx_meal_type (Meal_Type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 5. ТАБЛИЦЯ ПОДІЙ (Events)
-- ============================================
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

-- ============================================
-- 6. ТАБЛИЦЯ ЗВ'ЯЗКУ ВИКЛАДАЧ-ГРУПА (Teacher_Groups)
-- ============================================
CREATE TABLE IF NOT EXISTS Teacher_Groups (
    ID_Link INT PRIMARY KEY AUTO_INCREMENT,
    ID_User INT NOT NULL,
    ID_Grupy VARCHAR(10) NOT NULL,
    Is_Main_Teacher BOOLEAN DEFAULT FALSE,
    UNIQUE KEY unique_teacher_group (ID_User, ID_Grupy),
    INDEX idx_teacher (ID_User),
    INDEX idx_group (ID_Grupy)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Додаємо колонку Is_Main_Teacher якщо її немає
SET @tablename = "Teacher_Groups";
SET @columnname = "Is_Main_Teacher";
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  "SELECT 1",
  CONCAT("ALTER TABLE ", @tablename, " ADD COLUMN ", @columnname, " BOOLEAN DEFAULT FALSE")
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- ============================================
-- 7. РОЗШИРЕННЯ ТАБЛИЦІ ЖУРНАЛУ (Zhurnal)
-- Додаємо нові колонки якщо їх немає
-- ============================================
SET @tablename = "Zhurnal";

-- Reason_Absence
SET @columnname = "Reason_Absence";
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  "SELECT 1",
  CONCAT("ALTER TABLE ", @tablename, " ADD COLUMN ", @columnname, " VARCHAR(255) NULL")
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Notes
SET @columnname = "Notes";
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  "SELECT 1",
  CONCAT("ALTER TABLE ", @tablename, " ADD COLUMN ", @columnname, " TEXT NULL")
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- ID_Teacher
SET @columnname = "ID_Teacher";
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  "SELECT 1",
  CONCAT("ALTER TABLE ", @tablename, " ADD COLUMN ", @columnname, " INT NULL")
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- Додаємо індекс для ID_Teacher якщо його немає
SET @indexExists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
    WHERE table_schema = @dbname
    AND table_name = @tablename
    AND index_name = 'idx_teacher'
);
SET @sqlIndex = IF(@indexExists = 0,
    'CREATE INDEX idx_teacher ON Zhurnal(ID_Teacher)',
    'SELECT 1'
);
PREPARE stmtIndex FROM @sqlIndex;
EXECUTE stmtIndex;
DEALLOCATE PREPARE stmtIndex;

-- ============================================
-- ВИВІД РЕЗУЛЬТАТУ
-- ============================================
SELECT '=== ТАБЛИЦІ УСПІШНО СТВОРЕНІ/ПЕРЕВІРЕНІ ===' as Status;
SELECT 'Notifications' as Table_Name, COUNT(*) as Row_Count FROM Notifications
UNION ALL
SELECT 'Messages', COUNT(*) FROM Messages
UNION ALL
SELECT 'Medical_Records', COUNT(*) FROM Medical_Records
UNION ALL
SELECT 'Menu', COUNT(*) FROM Menu
UNION ALL
SELECT 'Events', COUNT(*) FROM Events
UNION ALL
SELECT 'Teacher_Groups', COUNT(*) FROM Teacher_Groups;

