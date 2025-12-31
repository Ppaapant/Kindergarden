-- ============================================
-- ВИПРАВЛЕННЯ ТИПУ КОЛОНКИ ID_Personalu
-- Якщо в таблиці Personal ID_Personalu має тип VARCHAR (наприклад "S001"),
-- потрібно змінити тип колонки в таблиці Users на VARCHAR
-- ============================================

USE kindergarten_db;

-- КРОК 1: Знаходимо назву Foreign Key (якщо він існує)
-- Виконайте цей запит окремо, щоб дізнатися назву FK:
-- SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
-- WHERE CONSTRAINT_SCHEMA = DATABASE() 
-- AND TABLE_NAME = 'Users' 
-- AND CONSTRAINT_NAME LIKE '%personalu%';

-- КРОК 2: Видаліть Foreign Key (замініть 'Users_ibfk_1' на реальну назву з КРОК 1)
-- ALTER TABLE Users DROP FOREIGN KEY Users_ibfk_1;

-- КРОК 3: Змінюємо тип колонки ID_Personalu в таблиці Users на VARCHAR(20)
-- Це дозволить зберігати значення типу "S001", "S002" тощо
ALTER TABLE Users MODIFY COLUMN ID_Personalu VARCHAR(20) NULL;

-- КРОК 4 (опціонально): Додаємо Foreign Key назад
-- ALTER TABLE Users ADD CONSTRAINT Users_ibfk_personalu 
-- FOREIGN KEY (ID_Personalu) REFERENCES Personal(ID_Personalu) ON DELETE SET NULL;

