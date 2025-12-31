-- ============================================
-- ДОДАВАННЯ FOREIGN KEY (опціонально)
-- Виконайте цей скрипт ПОСЛЯ того як всі таблиці створені
-- ============================================

USE kindergarten_db;

-- Додаємо Foreign Key для Users -> Personal (якщо таблиця Personal існує)
-- Перевіряємо чи існує таблиця Personal
SET @personal_exists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'Personal'
);

-- Додаємо Foreign Key тільки якщо Personal існує
SET @sql = IF(@personal_exists > 0,
    'ALTER TABLE Users ADD CONSTRAINT Users_ibfk_1 FOREIGN KEY (ID_Personalu) REFERENCES Personal(ID_Personalu) ON DELETE SET NULL',
    'SELECT "Table Personal does not exist, skipping FK" as message'
);
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Додаємо Foreign Key для Users -> Dity (якщо таблиця Dity існує)
SET @dity_exists = (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES 
    WHERE TABLE_SCHEMA = DATABASE() 
    AND TABLE_NAME = 'Dity'
);

SET @sql2 = IF(@dity_exists > 0,
    'ALTER TABLE Users ADD CONSTRAINT Users_ibfk_2 FOREIGN KEY (ID_Dytyny) REFERENCES Dity(ID_Dytyny) ON DELETE SET NULL',
    'SELECT "Table Dity does not exist, skipping FK" as message'
);
PREPARE stmt2 FROM @sql2;
EXECUTE stmt2;
DEALLOCATE PREPARE stmt2;

-- Додаємо Foreign Key для Sessions -> Users
ALTER TABLE Sessions 
ADD CONSTRAINT Sessions_ibfk_1 FOREIGN KEY (ID_User) REFERENCES Users(ID_User) ON DELETE CASCADE;

-- Додаємо Foreign Key для Zhurnal -> Users (ID_Teacher)
ALTER TABLE Zhurnal 
ADD CONSTRAINT Zhurnal_ibfk_teacher FOREIGN KEY (ID_Teacher) REFERENCES Users(ID_User) ON DELETE SET NULL;

-- Додаємо Foreign Key для Notifications -> Users
ALTER TABLE Notifications 
ADD CONSTRAINT Notifications_ibfk_1 FOREIGN KEY (ID_User) REFERENCES Users(ID_User) ON DELETE CASCADE;

-- Додаємо Foreign Key для Events -> Users та Grupy (якщо існують)
SET @grupy_exists = (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'Grupy');
SET @sql3 = IF(@grupy_exists > 0,
    'ALTER TABLE Events ADD CONSTRAINT Events_ibfk_1 FOREIGN KEY (ID_Grupy) REFERENCES Grupy(ID_Grupy) ON DELETE SET NULL',
    'SELECT "Table Grupy does not exist, skipping FK" as message'
);
PREPARE stmt3 FROM @sql3;
EXECUTE stmt3;
DEALLOCATE PREPARE stmt3;

ALTER TABLE Events 
ADD CONSTRAINT Events_ibfk_2 FOREIGN KEY (Created_By) REFERENCES Users(ID_User) ON DELETE RESTRICT;

-- Додаємо Foreign Key для Medical_Records -> Dity (якщо існує)
SET @sql4 = IF(@dity_exists > 0,
    'ALTER TABLE Medical_Records ADD CONSTRAINT Medical_Records_ibfk_1 FOREIGN KEY (ID_Dytyny) REFERENCES Dity(ID_Dytyny) ON DELETE CASCADE',
    'SELECT "Table Dity does not exist, skipping FK" as message'
);
PREPARE stmt4 FROM @sql4;
EXECUTE stmt4;
DEALLOCATE PREPARE stmt4;

-- Додаємо Foreign Key для Payments -> Dity (якщо існує)
SET @sql5 = IF(@dity_exists > 0,
    'ALTER TABLE Payments ADD CONSTRAINT Payments_ibfk_1 FOREIGN KEY (ID_Dytyny) REFERENCES Dity(ID_Dytyny) ON DELETE CASCADE',
    'SELECT "Table Dity does not exist, skipping FK" as message'
);
PREPARE stmt5 FROM @sql5;
EXECUTE stmt5;
DEALLOCATE PREPARE stmt5;

-- Додаємо Foreign Key для Messages -> Users
ALTER TABLE Messages 
ADD CONSTRAINT Messages_ibfk_1 FOREIGN KEY (ID_From_User) REFERENCES Users(ID_User) ON DELETE CASCADE;

ALTER TABLE Messages 
ADD CONSTRAINT Messages_ibfk_2 FOREIGN KEY (ID_To_User) REFERENCES Users(ID_User) ON DELETE CASCADE;

-- Додаємо Foreign Key для Teacher_Groups -> Users та Grupy
ALTER TABLE Teacher_Groups 
ADD CONSTRAINT Teacher_Groups_ibfk_1 FOREIGN KEY (ID_User) REFERENCES Users(ID_User) ON DELETE CASCADE;

SET @sql6 = IF(@grupy_exists > 0,
    'ALTER TABLE Teacher_Groups ADD CONSTRAINT Teacher_Groups_ibfk_2 FOREIGN KEY (ID_Grupy) REFERENCES Grupy(ID_Grupy) ON DELETE CASCADE',
    'SELECT "Table Grupy does not exist, skipping FK" as message'
);
PREPARE stmt6 FROM @sql6;
EXECUTE stmt6;
DEALLOCATE PREPARE stmt6;

