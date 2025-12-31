# 📚 ПІДГОТОВКА ДО КУРСОВОЇ РОБОТИ
## База даних системи "Дитячий Садочок"

---

## 🗄️ ЗАГАЛЬНА ІНФОРМАЦІЯ

**Назва бази даних:** `kindergarten_db`  
**Движок:** InnoDB  
**Кодування:** utf8mb4_unicode_ci  
**Загальна кількість таблиць:** 14 таблиць

---

## 📋 СПИСОК ВСІХ ТАБЛИЦЬ

### ІСНУЮЧІ ТАБЛИЦІ (були створені раніше):
1. **Dity** - діти
2. **Grupy** - групи
3. **Personal** - персонал
4. **Posady** - посади
5. **Zhurnal** - журнал відвідуваності (базова таблиця, потім розширена)

### НОВІ ТАБЛИЦІ (створені для системи):
6. **Users** - користувачі системи
7. **Sessions** - сесії користувачів
8. **Notifications** - сповіщення
9. **Events** - події/календар
10. **Menu** - меню харчування
11. **Medical_Records** - медичні записи
12. **Payments** - платежі
13. **Messages** - повідомлення
14. **Teacher_Groups** - зв'язок викладач-група

---

## 📊 ДЕТАЛЬНИЙ ОПИС ТАБЛИЦЬ

### 1. **Dity** (Діти) - ІСНУЮЧА ТАБЛИЦЯ
**Призначення:** Зберігає інформацію про дітей у садочку

**Поля:**
- `ID_Dytyny` (INT, PRIMARY KEY, AUTO_INCREMENT) - унікальний ідентифікатор дитини
- `Prizvyshche` (VARCHAR) - прізвище
- `Imya` (VARCHAR) - ім'я
- `Data_Narodzhennya` (DATE) - дата народження
- `Stat` (ENUM) - стать
- `Data_Vstupu` (DATE) - дата вступу
- `Imya_Batkiv` (VARCHAR) - імена батьків
- `Telefon_Batkiv` (VARCHAR) - телефон батьків
- `ID_Grupy` (VARCHAR(10)) - зв'язок з групою

**Зв'язки:**
- `ID_Grupy` → `Grupy(ID_Grupy)` - багато дітей належать до однієї групи

---

### 2. **Grupy** (Групи) - ІСНУЮЧА ТАБЛИЦЯ
**Призначення:** Групи дітей у садочку

**Поля:**
- `ID_Grupy` (VARCHAR(10), PRIMARY KEY) - унікальний ідентифікатор групи
- `Nazva_Grupy` (VARCHAR) - назва групи
- `Vikova_Kategoriya` (VARCHAR) - вікова категорія
- `Mistkist` (INT) - місткість групи
- `Kilkist_Ditey` (INT) - кількість дітей

**Зв'язки:**
- Зв'язана з `Dity` (один-до-багатьох)
- Зв'язана з `Teacher_Groups` (багато-до-багатьох через проміжну таблицю)
- Зв'язана з `Events` (один-до-багатьох)

---

### 3. **Personal** (Персонал) - ІСНУЮЧА ТАБЛИЦЯ
**Призначення:** Персонал садочку (викладачі, няні тощо)

**Поля:**
- `ID_Personalu` (INT, PRIMARY KEY, AUTO_INCREMENT) - унікальний ідентифікатор
- `Prizvyshche` (VARCHAR) - прізвище
- `Imya` (VARCHAR) - ім'я
- `Telefon` (VARCHAR) - телефон
- `ID_Posady` (INT) - зв'язок з посадою

**Зв'язки:**
- `ID_Posady` → `Posady(ID_Posady)` - багато працівників на одній посаді
- Зв'язана з `Users` через `ID_Personalu` (один-до-одного)

---

### 4. **Posady** (Посади) - ІСНУЮЧА ТАБЛИЦЯ
**Призначення:** Посади персоналу

**Поля:**
- `ID_Posady` (INT, PRIMARY KEY, AUTO_INCREMENT) - унікальний ідентифікатор
- `Nazva_Posady` (VARCHAR) - назва посади

**Зв'язки:**
- Зв'язана з `Personal` (один-до-багатьох)

---

### 5. **Zhurnal** (Журнал відвідуваності) - ІСНУЮЧА ТАБЛИЦЯ (РОЗШИРЕНА)
**Призначення:** Журнал відвідуваності дітей

**Початкові поля:**
- `ID_Zapysu` (PRIMARY KEY) - унікальний ідентифікатор запису
- `ID_Dytyny` (INT) - зв'язок з дитиною
- `Data_Zapysu` (DATE) - дата запису
- `Status` (ENUM: 'present', 'absent') - статус відвідування
- `Prymitka` (TEXT) - примітка

**Додані поля (через ALTER TABLE):**
- `Temperature` (DECIMAL(3,1), NULL) - температура дитини
- `Reason_Absence` (VARCHAR(255), NULL) - причина відсутності
- `Notes` (TEXT, NULL) - додаткові примітки
- `ID_Teacher` (INT, NULL) - зв'язок з викладачем

**Зв'язки:**
- `ID_Dytyny` → `Dity(ID_Dytyny)` - багато записів для однієї дитини
- `ID_Teacher` → `Users(ID_User)` - багато записів від одного викладача

**Індекси:**
- `idx_teacher` на `ID_Teacher` для швидкого пошуку

---

### 6. **Users** (Користувачі) - НОВА ТАБЛИЦЯ
**Призначення:** Користувачі системи (директор, викладачі, батьки)

**Поля:**
- `ID_User` (INT, PRIMARY KEY, AUTO_INCREMENT) - унікальний ідентифікатор
- `Login` (VARCHAR(50), UNIQUE, NOT NULL) - логін (унікальний)
- `Password` (VARCHAR(255), NOT NULL) - хешований пароль
- `Role` (ENUM: 'director', 'teacher', 'parent', NOT NULL) - роль користувача
- `ID_Personalu` (INT, NULL) - для викладачів (зв'язок з Personal)
- `ID_Dytyny` (INT, NULL) - для батьків (зв'язок з Dity)
- `Email` (VARCHAR(100), NULL) - електронна пошта
- `Phone` (VARCHAR(20), NULL) - телефон
- `Created_At` (DATETIME, DEFAULT CURRENT_TIMESTAMP) - дата створення
- `Last_Login` (DATETIME, NULL) - останній вхід
- `Is_Active` (BOOLEAN, DEFAULT TRUE) - чи активний користувач

**Індекси:**
- `idx_login` на `Login` - для швидкого пошуку за логіном
- `idx_role` на `Role` - для фільтрації за роллю
- `idx_personalu` на `ID_Personalu`
- `idx_dytyny` на `ID_Dytyny`

**Зв'язки:**
- `ID_Personalu` → `Personal(ID_Personalu)` ON DELETE SET NULL - для викладачів
- `ID_Dytyny` → `Dity(ID_Dytyny)` ON DELETE SET NULL - для батьків
- Зв'язана з `Sessions` (один-до-багатьох)
- Зв'язана з `Notifications` (один-до-багатьох)
- Зв'язана з `Messages` як відправник і отримувач (багато-до-багатьох)
- Зв'язана з `Teacher_Groups` (багато-до-багатьох через проміжну таблицю)
- Зв'язана з `Events` через `Created_By` (один-до-багатьох)
- Зв'язана з `Zhurnal` через `ID_Teacher` (один-до-багатьох)

**Особливості:**
- Використовується поліморфний зв'язок: `ID_Personalu` для викладачів, `ID_Dytyny` для батьків
- Пароль зберігається у хешованому вигляді (password_hash PHP)

---

### 7. **Sessions** (Сесії) - НОВА ТАБЛИЦЯ
**Призначення:** Зберігає активні сесії користувачів для авторизації

**Поля:**
- `ID_Session` (INT, PRIMARY KEY, AUTO_INCREMENT) - унікальний ідентифікатор
- `ID_User` (INT, NOT NULL) - зв'язок з користувачем
- `Token` (VARCHAR(255), UNIQUE, NOT NULL) - унікальний токен сесії
- `Expires_At` (DATETIME, NOT NULL) - час закінчення сесії
- `Created_At` (DATETIME, DEFAULT CURRENT_TIMESTAMP) - час створення

**Індекси:**
- `idx_token` на `Token` - для швидкого пошуку за токеном
- `idx_expires` на `Expires_At` - для очищення застарілих сесій
- `idx_user` на `ID_User`

**Зв'язки:**
- `ID_User` → `Users(ID_User)` ON DELETE CASCADE - при видаленні користувача видаляються всі його сесії

**Особливості:**
- Використовується для безпечної авторизації без зберігання паролів у cookies
- Токен генерується випадково і є унікальним

---

### 8. **Notifications** (Сповіщення) - НОВА ТАБЛИЦЯ
**Призначення:** Системні сповіщення для користувачів

**Поля:**
- `ID_Notification` (INT, PRIMARY KEY, AUTO_INCREMENT) - унікальний ідентифікатор
- `ID_User` (INT, NOT NULL) - кому призначено сповіщення
- `Title` (VARCHAR(255), NOT NULL) - заголовок
- `Message` (TEXT, NOT NULL) - текст сповіщення
- `Type` (ENUM: 'info', 'warning', 'success', 'error', DEFAULT 'info') - тип сповіщення
- `Is_Read` (BOOLEAN, DEFAULT FALSE) - чи прочитано
- `Created_At` (DATETIME, DEFAULT CURRENT_TIMESTAMP) - час створення

**Індекси:**
- `idx_user_read` на `(ID_User, Is_Read)` - складений індекс для швидкого пошуку непрочитаних
- `idx_created` на `Created_At` - для сортування за датою

**Зв'язки:**
- `ID_User` → `Users(ID_User)` ON DELETE CASCADE - при видаленні користувача видаляються всі сповіщення

---

### 9. **Events** (Події/Календар) - НОВА ТАБЛИЦЯ
**Призначення:** Події та заходи в садочку

**Поля:**
- `ID_Event` (INT, PRIMARY KEY, AUTO_INCREMENT) - унікальний ідентифікатор
- `Title` (VARCHAR(255), NOT NULL) - назва події
- `Description` (TEXT, NULL) - опис
- `Event_Date` (DATETIME, NOT NULL) - дата та час події
- `Event_Type` (ENUM: 'holiday', 'meeting', 'excursion', 'medical', 'other', DEFAULT 'other') - тип події
- `ID_Grupy` (VARCHAR(10), NULL) - для якої групи (NULL = для всіх)
- `Created_By` (INT, NOT NULL) - хто створив подію

**Індекси:**
- `idx_date` на `Event_Date` - для сортування за датою
- `idx_type` на `Event_Type` - для фільтрації за типом
- `idx_grupy` на `ID_Grupy` - для фільтрації за групою
- `idx_created_by` на `Created_By`

**Зв'язки:**
- `ID_Grupy` → `Grupy(ID_Grupy)` ON DELETE SET NULL - якщо групу видалено, подія залишається для всіх
- `Created_By` → `Users(ID_User)` ON DELETE RESTRICT - не можна видалити користувача, якщо він створив події

---

### 10. **Menu** (Меню харчування) - НОВА ТАБЛИЦЯ
**Призначення:** Меню харчування на кожен день

**Поля:**
- `ID_Menu` (INT, PRIMARY KEY, AUTO_INCREMENT) - унікальний ідентифікатор
- `Date` (DATE, NOT NULL) - дата меню
- `Meal_Type` (ENUM: 'breakfast', 'lunch', 'snack', 'dinner', NOT NULL) - тип прийому їжі
- `Dish_Name` (VARCHAR(255), NOT NULL) - назва страви
- `Description` (TEXT, NULL) - опис страви

**Індекси:**
- `idx_date` на `Date` - для пошуку меню за датою
- `idx_meal_type` на `Meal_Type` - для фільтрації за типом прийому їжі

**Зв'язки:**
- Немає Foreign Keys - незалежна таблиця

---

### 11. **Medical_Records** (Медичні записи) - НОВА ТАБЛИЦЯ
**Призначення:** Медична інформація про дітей

**Поля:**
- `ID_Record` (INT, PRIMARY KEY, AUTO_INCREMENT) - унікальний ідентифікатор
- `ID_Dytyny` (INT, NOT NULL) - зв'язок з дитиною
- `Record_Type` (ENUM: 'vaccination', 'allergy', 'chronic', 'note', NOT NULL) - тип запису
- `Description` (TEXT, NOT NULL) - опис запису
- `Date` (DATE, NOT NULL) - дата запису

**Індекси:**
- `idx_child` на `ID_Dytyny` - для швидкого пошуку записів дитини
- `idx_type` на `Record_Type` - для фільтрації за типом
- `idx_date` на `Date` - для сортування за датою

**Зв'язки:**
- `ID_Dytyny` → `Dity(ID_Dytyny)` ON DELETE CASCADE - при видаленні дитини видаляються всі медичні записи

---

### 12. **Payments** (Платежі) - НОВА ТАБЛИЦЯ
**Призначення:** Платежі за садочок

**Поля:**
- `ID_Payment` (INT, PRIMARY KEY, AUTO_INCREMENT) - унікальний ідентифікатор
- `ID_Dytyny` (INT, NOT NULL) - зв'язок з дитиною
- `Amount` (DECIMAL(10,2), NOT NULL) - сума платежу
- `Payment_Date` (DATE, NOT NULL) - дата платежу
- `Month_Paid` (VARCHAR(20), NOT NULL) - за який місяць (формат: "2024-01")
- `Status` (ENUM: 'pending', 'paid', 'overdue', DEFAULT 'pending') - статус платежу
- `Notes` (TEXT, NULL) - примітки

**Індекси:**
- `idx_child` на `ID_Dytyny` - для пошуку платежів дитини
- `idx_status` на `Status` - для фільтрації за статусом
- `idx_month` на `Month_Paid` - для пошуку за місяцем

**Зв'язки:**
- `ID_Dytyny` → `Dity(ID_Dytyny)` ON DELETE CASCADE - при видаленні дитини видаляються всі платежі

---

### 13. **Messages** (Повідомлення) - НОВА ТАБЛИЦЯ
**Призначення:** Повідомлення між викладачами та батьками

**Поля:**
- `ID_Message` (INT, PRIMARY KEY, AUTO_INCREMENT) - унікальний ідентифікатор
- `ID_From_User` (INT, NOT NULL) - від кого (викладач)
- `ID_To_User` (INT, NOT NULL) - кому (батьки)
- `Subject` (VARCHAR(255), NULL) - тема повідомлення
- `Message` (TEXT, NOT NULL) - текст повідомлення
- `Is_Read` (BOOLEAN, DEFAULT FALSE) - чи прочитано
- `Created_At` (DATETIME, DEFAULT CURRENT_TIMESTAMP) - час створення

**Індекси:**
- `idx_to_user` на `(ID_To_User, Is_Read)` - складений індекс для швидкого пошуку непрочитаних
- `idx_from_user` на `ID_From_User` - для пошуку відправлених повідомлень
- `idx_created` на `Created_At` - для сортування за датою

**Зв'язки:**
- `ID_From_User` → `Users(ID_User)` ON DELETE CASCADE - при видаленні відправника видаляються повідомлення
- `ID_To_User` → `Users(ID_User)` ON DELETE CASCADE - при видаленні отримувача видаляються повідомлення

**Особливості:**
- Реалізує зв'язок багато-до-багатьох між викладачами та батьками

---

### 14. **Teacher_Groups** (Зв'язок викладач-група) - НОВА ТАБЛИЦЯ
**Призначення:** Проміжна таблиця для зв'язку багато-до-багатьох між викладачами та групами

**Поля:**
- `ID_Link` (INT, PRIMARY KEY, AUTO_INCREMENT) - унікальний ідентифікатор зв'язку
- `ID_User` (INT, NOT NULL) - викладач
- `ID_Grupy` (VARCHAR(10), NOT NULL) - група
- `Is_Main_Teacher` (BOOLEAN, DEFAULT FALSE) - чи є головним викладачем групи

**Обмеження:**
- `UNIQUE KEY unique_teacher_group (ID_User, ID_Grupy)` - один викладач не може бути двічі в одній групі

**Індекси:**
- `idx_teacher` на `ID_User` - для пошуку груп викладача
- `idx_group` на `ID_Grupy` - для пошуку викладачів групи

**Зв'язки:**
- `ID_User` → `Users(ID_User)` ON DELETE CASCADE - при видаленні викладача видаляються всі зв'язки
- `ID_Grupy` → `Grupy(ID_Grupy)` ON DELETE CASCADE - при видаленні групи видаляються всі зв'язки

**Особливості:**
- Проміжна таблиця для реалізації зв'язку багато-до-багатьох
- Дозволяє одному викладачу працювати з кількома групами
- Дозволяє одній групі мати кілька викладачів

---

## 🔗 СХЕМА ЗВ'ЯЗКІВ МІЖ ТАБЛИЦЯМИ

```
Users (ID_User)
├── ID_Personalu → Personal (ID_Personalu) [один-до-одного, для викладачів]
├── ID_Dytyny → Dity (ID_Dytyny) [один-до-одного, для батьків]
│
├── Sessions (ID_User) [один-до-багатьох]
├── Notifications (ID_User) [один-до-багатьох]
├── Messages (ID_From_User, ID_To_User) [багато-до-багатьох]
├── Teacher_Groups (ID_User) [багато-до-багатьох через проміжну таблицю]
├── Events (Created_By) [один-до-багатьох]
└── Zhurnal (ID_Teacher) [один-до-багатьох]

Dity (ID_Dytyny)
├── ID_Grupy → Grupy (ID_Grupy) [багато-до-одного]
├── Zhurnal (ID_Dytyny) [один-до-багатьох]
├── Medical_Records (ID_Dytyny) [один-до-багатьох]
└── Payments (ID_Dytyny) [один-до-багатьох]

Grupy (ID_Grupy)
├── Dity (ID_Grupy) [один-до-багатьох]
├── Teacher_Groups (ID_Grupy) [багато-до-багатьох через проміжну таблицю]
└── Events (ID_Grupy) [один-до-багатьох]

Personal (ID_Personalu)
├── ID_Posady → Posady (ID_Posady) [багато-до-одного]
└── Users (ID_Personalu) [один-до-одного]

Posady (ID_Posady)
└── Personal (ID_Posady) [один-до-багатьох]
```

---

## 🛠️ ЯК БУЛИ СТВОРЕНІ ТАБЛИЦІ

### Етап 1: Існуючі таблиці
Таблиці `Dity`, `Grupy`, `Personal`, `Posady`, `Zhurnal` вже існували в базі даних до розробки системи.

### Етап 2: Створення нових таблиць
Використовувався файл `database_schema.sql`, який містить:

1. **CREATE TABLE IF NOT EXISTS** - створення таблиць з перевіркою існування
2. **ALTER TABLE** - розширення існуючої таблиці `Zhurnal` додаванням нових колонок
3. **Перевірка перед додаванням Foreign Keys** - використовується `INFORMATION_SCHEMA` для перевірки існування таблиць та обмежень

### Етап 3: Додавання Foreign Keys
Foreign Keys додаються **після** створення таблиць через `ALTER TABLE`, оскільки:
- Потрібно переконатися, що всі таблиці існують
- Потрібно перевірити, що Foreign Key ще не додано (щоб уникнути помилок)

### Етап 4: Розширення таблиці Zhurnal
Таблиця `Zhurnal` була розширена додаванням колонок:
```sql
ALTER TABLE Zhurnal ADD COLUMN Temperature DECIMAL(3,1) NULL;
ALTER TABLE Zhurnal ADD COLUMN Reason_Absence VARCHAR(255) NULL;
ALTER TABLE Zhurnal ADD COLUMN Notes TEXT NULL;
ALTER TABLE Zhurnal ADD COLUMN ID_Teacher INT NULL;
```

---

## 📝 ТИПИ ЗВ'ЯЗКІВ

### 1. **Один-до-одного (1:1)**
- `Users` ↔ `Personal` (через `ID_Personalu`)
- `Users` ↔ `Dity` (через `ID_Dytyny`)

### 2. **Один-до-багатьох (1:N)**
- `Grupy` → `Dity` (одна група має багато дітей)
- `Dity` → `Zhurnal` (одна дитина має багато записів відвідуваності)
- `Users` → `Sessions` (один користувач має багато сесій)
- `Users` → `Notifications` (один користувач має багато сповіщень)
- `Dity` → `Medical_Records` (одна дитина має багато медичних записів)
- `Dity` → `Payments` (одна дитина має багато платежів)
- `Posady` → `Personal` (одна посада має багато працівників)

### 3. **Багато-до-багатьох (N:M)**
- `Users` ↔ `Grupy` через `Teacher_Groups` (викладачі можуть працювати з кількома групами, групи можуть мати кілька викладачів)
- `Users` ↔ `Users` через `Messages` (викладачі та батьки можуть обмінюватися повідомленнями)

---

## 🔐 ОБМЕЖЕННЯ ТА ІНДЕКСИ

### PRIMARY KEY
Всі таблиці мають PRIMARY KEY для унікальної ідентифікації записів.

### UNIQUE
- `Users.Login` - унікальний логін
- `Sessions.Token` - унікальний токен сесії
- `Teacher_Groups(ID_User, ID_Grupy)` - унікальна комбінація викладач-група

### FOREIGN KEY
Всі зв'язки між таблицями реалізовані через Foreign Keys з відповідними правилами:
- **ON DELETE CASCADE** - при видаленні батьківського запису видаляються дочірні
- **ON DELETE SET NULL** - при видаленні батьківського запису дочірній запис отримує NULL
- **ON DELETE RESTRICT** - забороняє видалення батьківського запису, якщо є дочірні

### ІНДЕКСИ
Індекси створені для:
- Швидкого пошуку за часто використовуваними полями (`Login`, `Role`, `Date`)
- Оптимізації JOIN операцій (`ID_User`, `ID_Dytyny`, `ID_Grupy`)
- Складених запитів (`ID_User, Is_Read` для непрочитаних повідомлень)

---

## 💡 ОСОБЛИВОСТІ РЕАЛІЗАЦІЇ

1. **Поліморфний зв'язок в Users**: 
   - `ID_Personalu` для викладачів
   - `ID_Dytyny` для батьків
   - Один з них завжди NULL

2. **Безпека паролів**: 
   - Паролі зберігаються у хешованому вигляді (password_hash PHP)
   - Довжина VARCHAR(255) для підтримки різних алгоритмів хешування

3. **М'яке видалення**: 
   - Поле `Is_Active` в `Users` дозволяє деактивувати користувача без видалення

4. **Автоматичні дати**: 
   - `Created_At` автоматично встановлюється через `DEFAULT CURRENT_TIMESTAMP`

5. **Проміжна таблиця Teacher_Groups**: 
   - Дозволяє одному викладачу працювати з кількома групами
   - Поле `Is_Main_Teacher` позначає головного викладача групи

---

## 📌 ВИКОРИСТАНІ SQL КОМАНДИ

### Створення таблиці:
```sql
CREATE TABLE IF NOT EXISTS TableName (
    ID INT PRIMARY KEY AUTO_INCREMENT,
    Field VARCHAR(255) NOT NULL,
    ...
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Додавання Foreign Key:
```sql
ALTER TABLE ChildTable 
ADD CONSTRAINT FK_Name 
FOREIGN KEY (ChildField) 
REFERENCES ParentTable(ParentField) 
ON DELETE CASCADE;
```

### Додавання колонки:
```sql
ALTER TABLE TableName 
ADD COLUMN NewColumn TYPE NULL;
```

### Створення індексу:
```sql
CREATE INDEX idx_name ON TableName(Field);
```

---

## ✅ ПЕРЕВІРКА ПЕРЕД ДОДАВАННЯМ

Система використовує `INFORMATION_SCHEMA` для перевірки:
- Чи існує таблиця перед додаванням Foreign Key
- Чи існує колонка перед додаванням нової колонки
- Чи існує Foreign Key перед додаванням обмеження

Це дозволяє виконувати скрипти багато разів без помилок.

---

## 🎯 ВИСНОВОК

База даних реалізована з використанням:
- **Нормалізації** - дані розподілені по таблицях без дублювання
- **Цілісності даних** - Foreign Keys забезпечують правильність зв'язків
- **Продуктивності** - індекси оптимізують запити
- **Безпеки** - паролі хешовані, використовуються сесії
- **Гнучкості** - можливість розширення через ALTER TABLE

Загальна структура дозволяє ефективно управляти всіма аспектами роботи дитячого садочку.

