-- ============================================
-- ПРОСТИЙ СКРИПТ ДЛЯ СТВОРЕННЯ ТАБЛИЦЬ
-- Виконайте цей скрипт в phpMyAdmin
-- ============================================

USE kindergarten_db;

-- 1. ТАБЛИЦЯ КОРИСТУВАЧІВ
CREATE TABLE Users (
    ID_User INT PRIMARY KEY AUTO_INCREMENT,
    Login VARCHAR(50) UNIQUE NOT NULL,
    Password VARCHAR(255) NOT NULL,
    Role ENUM('director', 'teacher', 'parent') NOT NULL,
    ID_Personalu INT NULL,
    ID_Dytyny INT NULL,
    Email VARCHAR(100),
    Phone VARCHAR(20),
    Created_At DATETIME DEFAULT CURRENT_TIMESTAMP,
    Last_Login DATETIME NULL,
    Is_Active BOOLEAN DEFAULT TRUE,
    INDEX idx_login (Login),
    INDEX idx_role (Role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. ТАБЛИЦЯ СЕСІЙ
CREATE TABLE Sessions (
    ID_Session INT PRIMARY KEY AUTO_INCREMENT,
    ID_User INT NOT NULL,
    Token VARCHAR(255) UNIQUE NOT NULL,
    Expires_At DATETIME NOT NULL,
    Created_At DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_token (Token),
    INDEX idx_expires (Expires_At),
    INDEX idx_user (ID_User)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. РОЗШИРЕННЯ ТАБЛИЦІ ЖУРНАЛУ
-- Додаємо нові колонки (якщо їх немає, буде помилка - це нормально)
ALTER TABLE Zhurnal ADD COLUMN Temperature DECIMAL(3,1) NULL;
ALTER TABLE Zhurnal ADD COLUMN Reason_Absence VARCHAR(255) NULL;
ALTER TABLE Zhurnal ADD COLUMN Notes TEXT NULL;
ALTER TABLE Zhurnal ADD COLUMN ID_Teacher INT NULL;
CREATE INDEX idx_teacher ON Zhurnal(ID_Teacher);

-- 4. ТАБЛИЦЯ СПОВІЩЕНЬ
CREATE TABLE Notifications (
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

-- 5. ТАБЛИЦЯ ПОДІЙ/КАЛЕНДАРЯ
CREATE TABLE Events (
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

-- 6. ТАБЛИЦЯ МЕНЮ ХАРЧУВАННЯ
CREATE TABLE Menu (
    ID_Menu INT PRIMARY KEY AUTO_INCREMENT,
    Date DATE NOT NULL,
    Meal_Type ENUM('breakfast', 'lunch', 'snack', 'dinner') NOT NULL,
    Dish_Name VARCHAR(255) NOT NULL,
    Description TEXT,
    INDEX idx_date (Date),
    INDEX idx_meal_type (Meal_Type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. ТАБЛИЦЯ МЕДИЧНИХ ЗАПИСІВ
CREATE TABLE Medical_Records (
    ID_Record INT PRIMARY KEY AUTO_INCREMENT,
    ID_Dytyny INT NOT NULL,
    Record_Type ENUM('vaccination', 'allergy', 'chronic', 'note') NOT NULL,
    Description TEXT NOT NULL,
    Date DATE NOT NULL,
    INDEX idx_child (ID_Dytyny),
    INDEX idx_type (Record_Type),
    INDEX idx_date (Date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. ТАБЛИЦЯ ПЛАТЕЖІВ
CREATE TABLE Payments (
    ID_Payment INT PRIMARY KEY AUTO_INCREMENT,
    ID_Dytyny INT NOT NULL,
    Amount DECIMAL(10,2) NOT NULL,
    Payment_Date DATE NOT NULL,
    Month_Paid VARCHAR(20) NOT NULL,
    Status ENUM('pending', 'paid', 'overdue') DEFAULT 'pending',
    Notes TEXT,
    INDEX idx_child (ID_Dytyny),
    INDEX idx_status (Status),
    INDEX idx_month (Month_Paid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. ТАБЛИЦЯ ПОВІДОМЛЕНЬ
CREATE TABLE Messages (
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

-- 10. ТАБЛИЦЯ ЗВ'ЯЗКУ ВИКЛАДАЧ-ГРУПА
CREATE TABLE Teacher_Groups (
    ID_Link INT PRIMARY KEY AUTO_INCREMENT,
    ID_User INT NOT NULL,
    ID_Grupy VARCHAR(10) NOT NULL,
    Is_Main_Teacher BOOLEAN DEFAULT FALSE,
    UNIQUE KEY unique_teacher_group (ID_User, ID_Grupy),
    INDEX idx_teacher (ID_User),
    INDEX idx_group (ID_Grupy)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- СТВОРЕННЯ АДМІНІСТРАТОРА
-- ============================================
INSERT INTO Users (Login, Password, Role, Email, Is_Active) 
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'director', 'director@kindergarten.ua', TRUE);

