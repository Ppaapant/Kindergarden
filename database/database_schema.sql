-- ============================================
-- СХЕМА БАЗИ ДАНИХ ІС "ДИТЯЧИЙ САДОЧОК"
-- З усіма зв'язками між таблицями
-- ============================================

-- Використовуємо існуючу базу даних
USE kindergarten_db;

-- ============================================
-- ІСНУЮЧІ ТАБЛИЦІ (вже є в системі)
-- ============================================
-- Dity (ID_Dytyny, Prizvyshche, Imya, Data_Narodzhennya, Stat, Data_Vstupu, Imya_Batkiv, Telefon_Batkiv, ID_Grupy)
-- Grupy (ID_Grupy, Nazva_Grupy, Vikova_Kategoriya, Mistkist, Kilkist_Ditey)
-- Personal (ID_Personalu, Prizvyshche, Imya, Telefon, ID_Posady)
-- Posady (ID_Posady, Nazva_Posady)
-- Zhurnal (ID_Zapysu, ID_Dytyny, Data_Zapysu, Status, Prymitka)

-- ============================================
-- НОВІ ТАБЛИЦІ З ЗВ'ЯЗКАМИ
-- ============================================

-- 1. ТАБЛИЦЯ КОРИСТУВАЧІВ (зв'язана з Personal та Dity)
-- Спочатку створюємо таблицю БЕЗ Foreign Key
CREATE TABLE IF NOT EXISTS Users (
    ID_User INT PRIMARY KEY AUTO_INCREMENT,
    Login VARCHAR(50) UNIQUE NOT NULL,
    Password VARCHAR(255) NOT NULL,
    Role ENUM('director', 'teacher', 'parent') NOT NULL,
    ID_Personalu INT NULL, -- для викладачів (зв'язок з Personal)
    ID_Dytyny INT NULL, -- для батьків (зв'язок з Dity)
    Email VARCHAR(100),
    Phone VARCHAR(20),
    Created_At DATETIME DEFAULT CURRENT_TIMESTAMP,
    Last_Login DATETIME NULL,
    Is_Active BOOLEAN DEFAULT TRUE,
    INDEX idx_login (Login),
    INDEX idx_role (Role),
    INDEX idx_personalu (ID_Personalu),
    INDEX idx_dytyny (ID_Dytyny)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Додаємо Foreign Key після створення таблиці (якщо таблиці Personal та Dity існують)
-- Перевіряємо чи існує таблиця Personal перед додаванням FK
SET @fk_exists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
    WHERE CONSTRAINT_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'Users' 
    AND CONSTRAINT_NAME = 'Users_ibfk_1'
);

SET @personal_exists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'Personal'
);

SET @sql = IF(@personal_exists > 0 AND @fk_exists = 0,
    'ALTER TABLE Users ADD CONSTRAINT Users_ibfk_1 FOREIGN KEY (ID_Personalu) REFERENCES Personal(ID_Personalu) ON DELETE SET NULL',
    'SELECT 1'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Перевіряємо чи існує таблиця Dity перед додаванням FK
SET @fk_exists2 = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
    WHERE CONSTRAINT_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'Users' 
    AND CONSTRAINT_NAME = 'Users_ibfk_2'
);

SET @dity_exists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'Dity'
);

SET @sql2 = IF(@dity_exists > 0 AND @fk_exists2 = 0,
    'ALTER TABLE Users ADD CONSTRAINT Users_ibfk_2 FOREIGN KEY (ID_Dytyny) REFERENCES Dity(ID_Dytyny) ON DELETE SET NULL',
    'SELECT 1'
);
PREPARE stmt2 FROM @sql2;
EXECUTE stmt2;
DEALLOCATE PREPARE stmt2;

-- 2. ТАБЛИЦЯ СЕСІЙ (зв'язана з Users)
CREATE TABLE IF NOT EXISTS Sessions (
    ID_Session INT PRIMARY KEY AUTO_INCREMENT,
    ID_User INT NOT NULL,
    Token VARCHAR(255) UNIQUE NOT NULL,
    Expires_At DATETIME NOT NULL,
    Created_At DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_token (Token),
    INDEX idx_expires (Expires_At),
    INDEX idx_user (ID_User)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Додаємо Foreign Key для Sessions після створення таблиці Users
SET @fk_sessions = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
    WHERE CONSTRAINT_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'Sessions' 
    AND CONSTRAINT_NAME = 'Sessions_ibfk_1'
);

SET @sql_sessions = IF(@fk_sessions = 0,
    'ALTER TABLE Sessions ADD CONSTRAINT Sessions_ibfk_1 FOREIGN KEY (ID_User) REFERENCES Users(ID_User) ON DELETE CASCADE',
    'SELECT 1'
);
PREPARE stmt_sessions FROM @sql_sessions;
EXECUTE stmt_sessions;
DEALLOCATE PREPARE stmt_sessions;

-- 3. РОЗШИРЕННЯ ТАБЛИЦІ ЖУРНАЛУ (додаємо нові поля)
-- Перевіряємо чи колонки вже існують перед додаванням
SET @dbname = DATABASE();
SET @tablename = "Zhurnal";
SET @columnname = "Temperature";
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (table_name = @tablename)
      AND (table_schema = @dbname)
      AND (column_name = @columnname)
  ) > 0,
  "SELECT 1",
  CONCAT("ALTER TABLE ", @tablename, " ADD COLUMN ", @columnname, " DECIMAL(3,1) NULL")
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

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

-- Додаємо foreign key якщо його немає
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
    WHERE
      (TABLE_SCHEMA = @dbname)
      AND (TABLE_NAME = @tablename)
      AND (COLUMN_NAME = @columnname)
      AND (REFERENCED_TABLE_NAME = 'Users')
  ) > 0,
  "SELECT 1",
  CONCAT("ALTER TABLE ", @tablename, " ADD FOREIGN KEY (", @columnname, ") REFERENCES Users(ID_User) ON DELETE SET NULL")
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- 4. ТАБЛИЦЯ СПОВІЩЕНЬ (зв'язана з Users)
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

-- Додаємо Foreign Key для Notifications
SET @fk_notif = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
    WHERE CONSTRAINT_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'Notifications' 
    AND CONSTRAINT_NAME = 'Notifications_ibfk_1'
);

SET @sql_notif = IF(@fk_notif = 0,
    'ALTER TABLE Notifications ADD CONSTRAINT Notifications_ibfk_1 FOREIGN KEY (ID_User) REFERENCES Users(ID_User) ON DELETE CASCADE',
    'SELECT 1'
);
PREPARE stmt_notif FROM @sql_notif;
EXECUTE stmt_notif;
DEALLOCATE PREPARE stmt_notif;

-- 5. ТАБЛИЦЯ ПОДІЙ/КАЛЕНДАРЯ (зв'язана з Users та Grupy)
CREATE TABLE IF NOT EXISTS Events (
    ID_Event INT PRIMARY KEY AUTO_INCREMENT,
    Title VARCHAR(255) NOT NULL,
    Description TEXT,
    Event_Date DATETIME NOT NULL,
    Event_Type ENUM('holiday', 'meeting', 'excursion', 'medical', 'other') DEFAULT 'other',
    ID_Grupy VARCHAR(10) NULL, -- NULL = для всіх груп (зв'язок з Grupy)
    Created_By INT NOT NULL, -- хто створив (зв'язок з Users)
    INDEX idx_date (Event_Date),
    INDEX idx_type (Event_Type),
    INDEX idx_grupy (ID_Grupy),
    INDEX idx_created_by (Created_By)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Додаємо Foreign Key для Events
SET @grupy_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Grupy');
SET @fk_events1 = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'Events' AND CONSTRAINT_NAME = 'Events_ibfk_1');
SET @sql_events1 = IF(@grupy_exists > 0 AND @fk_events1 = 0, 'ALTER TABLE Events ADD CONSTRAINT Events_ibfk_1 FOREIGN KEY (ID_Grupy) REFERENCES Grupy(ID_Grupy) ON DELETE SET NULL', 'SELECT 1');
PREPARE stmt_events1 FROM @sql_events1;
EXECUTE stmt_events1;
DEALLOCATE PREPARE stmt_events1;

SET @fk_events2 = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'Events' AND CONSTRAINT_NAME = 'Events_ibfk_2');
SET @sql_events2 = IF(@fk_events2 = 0, 'ALTER TABLE Events ADD CONSTRAINT Events_ibfk_2 FOREIGN KEY (Created_By) REFERENCES Users(ID_User) ON DELETE RESTRICT', 'SELECT 1');
PREPARE stmt_events2 FROM @sql_events2;
EXECUTE stmt_events2;
DEALLOCATE PREPARE stmt_events2;

-- 6. ТАБЛИЦЯ МЕНЮ ХАРЧУВАННЯ
CREATE TABLE IF NOT EXISTS Menu (
    ID_Menu INT PRIMARY KEY AUTO_INCREMENT,
    Date DATE NOT NULL,
    Meal_Type ENUM('breakfast', 'lunch', 'snack', 'dinner') NOT NULL,
    Dish_Name VARCHAR(255) NOT NULL,
    Description TEXT,
    INDEX idx_date (Date),
    INDEX idx_meal_type (Meal_Type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. ТАБЛИЦЯ МЕДИЧНИХ ЗАПИСІВ (зв'язана з Dity)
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

-- Додаємо Foreign Key для Medical_Records
SET @dity_exists_mr = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Dity');
SET @fk_mr = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'Medical_Records' AND CONSTRAINT_NAME = 'Medical_Records_ibfk_1');
SET @sql_mr = IF(@dity_exists_mr > 0 AND @fk_mr = 0, 'ALTER TABLE Medical_Records ADD CONSTRAINT Medical_Records_ibfk_1 FOREIGN KEY (ID_Dytyny) REFERENCES Dity(ID_Dytyny) ON DELETE CASCADE', 'SELECT 1');
PREPARE stmt_mr FROM @sql_mr;
EXECUTE stmt_mr;
DEALLOCATE PREPARE stmt_mr;

-- 8. ТАБЛИЦЯ ПЛАТЕЖІВ (зв'язана з Dity)
CREATE TABLE IF NOT EXISTS Payments (
    ID_Payment INT PRIMARY KEY AUTO_INCREMENT,
    ID_Dytyny INT NOT NULL,
    Amount DECIMAL(10,2) NOT NULL,
    Payment_Date DATE NOT NULL,
    Month_Paid VARCHAR(20) NOT NULL, -- формат: "2024-01"
    Status ENUM('pending', 'paid', 'overdue') DEFAULT 'pending',
    Notes TEXT,
    INDEX idx_child (ID_Dytyny),
    INDEX idx_status (Status),
    INDEX idx_month (Month_Paid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Додаємо Foreign Key для Payments
SET @dity_exists_pay = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Dity');
SET @fk_pay = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'Payments' AND CONSTRAINT_NAME = 'Payments_ibfk_1');
SET @sql_pay = IF(@dity_exists_pay > 0 AND @fk_pay = 0, 'ALTER TABLE Payments ADD CONSTRAINT Payments_ibfk_1 FOREIGN KEY (ID_Dytyny) REFERENCES Dity(ID_Dytyny) ON DELETE CASCADE', 'SELECT 1');
PREPARE stmt_pay FROM @sql_pay;
EXECUTE stmt_pay;
DEALLOCATE PREPARE stmt_pay;

-- 9. ТАБЛИЦЯ ПОВІДОМЛЕНЬ (зв'язок між викладачами та батьками)
CREATE TABLE IF NOT EXISTS Messages (
    ID_Message INT PRIMARY KEY AUTO_INCREMENT,
    ID_From_User INT NOT NULL, -- від кого (викладач)
    ID_To_User INT NOT NULL, -- кому (батьки)
    Subject VARCHAR(255),
    Message TEXT NOT NULL,
    Is_Read BOOLEAN DEFAULT FALSE,
    Created_At DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_to_user (ID_To_User, Is_Read),
    INDEX idx_from_user (ID_From_User),
    INDEX idx_created (Created_At)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Додаємо Foreign Key для Messages
SET @fk_msg1 = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'Messages' AND CONSTRAINT_NAME = 'Messages_ibfk_1');
SET @sql_msg1 = IF(@fk_msg1 = 0, 'ALTER TABLE Messages ADD CONSTRAINT Messages_ibfk_1 FOREIGN KEY (ID_From_User) REFERENCES Users(ID_User) ON DELETE CASCADE', 'SELECT 1');
PREPARE stmt_msg1 FROM @sql_msg1;
EXECUTE stmt_msg1;
DEALLOCATE PREPARE stmt_msg1;

SET @fk_msg2 = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'Messages' AND CONSTRAINT_NAME = 'Messages_ibfk_2');
SET @sql_msg2 = IF(@fk_msg2 = 0, 'ALTER TABLE Messages ADD CONSTRAINT Messages_ibfk_2 FOREIGN KEY (ID_To_User) REFERENCES Users(ID_User) ON DELETE CASCADE', 'SELECT 1');
PREPARE stmt_msg2 FROM @sql_msg2;
EXECUTE stmt_msg2;
DEALLOCATE PREPARE stmt_msg2;

-- 10. ТАБЛИЦЯ ЗВ'ЯЗКУ ВИКЛАДАЧ-ГРУПА (багато-до-багатьох)
CREATE TABLE IF NOT EXISTS Teacher_Groups (
    ID_Link INT PRIMARY KEY AUTO_INCREMENT,
    ID_User INT NOT NULL, -- викладач (зв'язок з Users)
    ID_Grupy VARCHAR(10) NOT NULL, -- група (зв'язок з Grupy)
    Is_Main_Teacher BOOLEAN DEFAULT FALSE, -- головний викладач групи
    UNIQUE KEY unique_teacher_group (ID_User, ID_Grupy),
    INDEX idx_teacher (ID_User),
    INDEX idx_group (ID_Grupy)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Додаємо Foreign Key для Teacher_Groups
SET @fk_tg1 = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'Teacher_Groups' AND CONSTRAINT_NAME = 'Teacher_Groups_ibfk_1');
SET @sql_tg1 = IF(@fk_tg1 = 0, 'ALTER TABLE Teacher_Groups ADD CONSTRAINT Teacher_Groups_ibfk_1 FOREIGN KEY (ID_User) REFERENCES Users(ID_User) ON DELETE CASCADE', 'SELECT 1');
PREPARE stmt_tg1 FROM @sql_tg1;
EXECUTE stmt_tg1;
DEALLOCATE PREPARE stmt_tg1;

SET @grupy_exists_tg = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Grupy');
SET @fk_tg2 = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'Teacher_Groups' AND CONSTRAINT_NAME = 'Teacher_Groups_ibfk_2');
SET @sql_tg2 = IF(@grupy_exists_tg > 0 AND @fk_tg2 = 0, 'ALTER TABLE Teacher_Groups ADD CONSTRAINT Teacher_Groups_ibfk_2 FOREIGN KEY (ID_Grupy) REFERENCES Grupy(ID_Grupy) ON DELETE CASCADE', 'SELECT 1');
PREPARE stmt_tg2 FROM @sql_tg2;
EXECUTE stmt_tg2;
DEALLOCATE PREPARE stmt_tg2;

-- ============================================
-- ПОЧАТКОВІ ДАНІ
-- ============================================

-- Створення адміністратора (директора)
-- Пароль: admin123 (хешований через password_hash)
-- Генерується через: password_hash('admin123', PASSWORD_DEFAULT)
INSERT INTO Users (Login, Password, Role, Email, Is_Active) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'director', 'director@kindergarten.ua', TRUE)
ON DUPLICATE KEY UPDATE Login=Login;

-- Примітка: Пароль 'admin123' захешований. Для зміни пароля використовуйте:
-- UPDATE Users SET Password = '$2y$10$...' WHERE Login = 'admin';
-- або змініть через інтерфейс системи після входу

-- ============================================
-- ВИВІД СХЕМИ ЗВ'ЯЗКІВ
-- ============================================
-- 
-- Users (ID_User)
--   ├── ID_Personalu -> Personal (ID_Personalu) [для викладачів]
--   ├── ID_Dytyny -> Dity (ID_Dytyny) [для батьків]
--   └── Role: director/teacher/parent
--
-- Sessions (ID_Session)
--   └── ID_User -> Users (ID_User)
--
-- Zhurnal (ID_Zapysu)
--   ├── ID_Dytyny -> Dity (ID_Dytyny)
--   └── ID_Teacher -> Users (ID_User) [новий зв'язок]
--
-- Notifications (ID_Notification)
--   └── ID_User -> Users (ID_User)
--
-- Events (ID_Event)
--   ├── ID_Grupy -> Grupy (ID_Grupy)
--   └── Created_By -> Users (ID_User)
--
-- Medical_Records (ID_Record)
--   └── ID_Dytyny -> Dity (ID_Dytyny)
--
-- Payments (ID_Payment)
--   └── ID_Dytyny -> Dity (ID_Dytyny)
--
-- Messages (ID_Message)
--   ├── ID_From_User -> Users (ID_User)
--   └── ID_To_User -> Users (ID_User)
--
-- Teacher_Groups (ID_Link)
--   ├── ID_User -> Users (ID_User)
--   └── ID_Grupy -> Grupy (ID_Grupy)
--
-- Dity (ID_Dytyny)
--   └── ID_Grupy -> Grupy (ID_Grupy) [існуючий зв'язок]
--
-- Personal (ID_Personalu)
--   └── ID_Posady -> Posady (ID_Posady) [існуючий зв'язок]
--

