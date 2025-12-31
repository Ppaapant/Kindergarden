# 🚀 ШВИДКА ШПАРГАЛКА ДЛЯ ЗАХИСТУ КУРСОВОЇ

## 📊 ВСІ ТАБЛИЦІ (14 штук)

### Існуючі (5):
1. **Dity** - діти
2. **Grupy** - групи  
3. **Personal** - персонал
4. **Posady** - посади
5. **Zhurnal** - журнал відвідуваності (розширена)

### Нові (9):
6. **Users** - користувачі системи
7. **Sessions** - сесії
8. **Notifications** - сповіщення
9. **Events** - події/календар
10. **Menu** - меню харчування
11. **Medical_Records** - медичні записи
12. **Payments** - платежі
13. **Messages** - повідомлення
14. **Teacher_Groups** - зв'язок викладач-група

---

## 🔑 КЛЮЧОВІ ПОЛЯ КОЖНОЇ ТАБЛИЦІ

| Таблиця | PRIMARY KEY | Основні поля |
|---------|-------------|--------------|
| **Dity** | `ID_Dytyny` | Prizvyshche, Imya, ID_Grupy |
| **Grupy** | `ID_Grupy` | Nazva_Grupy, Vikova_Kategoriya |
| **Personal** | `ID_Personalu` | Prizvyshche, Imya, ID_Posady |
| **Posady** | `ID_Posady` | Nazva_Posady |
| **Zhurnal** | `ID_Zapysu` | ID_Dytyny, Data_Zapysu, Status, ID_Teacher |
| **Users** | `ID_User` | Login (UNIQUE), Password, Role, ID_Personalu, ID_Dytyny |
| **Sessions** | `ID_Session` | ID_User, Token (UNIQUE), Expires_At |
| **Notifications** | `ID_Notification` | ID_User, Title, Message, Is_Read |
| **Events** | `ID_Event` | Title, Event_Date, ID_Grupy, Created_By |
| **Menu** | `ID_Menu` | Date, Meal_Type, Dish_Name |
| **Medical_Records** | `ID_Record` | ID_Dytyny, Record_Type, Description |
| **Payments** | `ID_Payment` | ID_Dytyny, Amount, Month_Paid, Status |
| **Messages** | `ID_Message` | ID_From_User, ID_To_User, Message, Is_Read |
| **Teacher_Groups** | `ID_Link` | ID_User, ID_Grupy (UNIQUE) |

---

## 🔗 ОСНОВНІ ЗВ'ЯЗКИ

### Users (центральна таблиця):
- → Personal (ID_Personalu) - для викладачів
- → Dity (ID_Dytyny) - для батьків
- → Sessions, Notifications, Messages, Events, Zhurnal, Teacher_Groups

### Dity:
- → Grupy (ID_Grupy)
- → Zhurnal, Medical_Records, Payments

### Grupy:
- ← Dity
- ← Teacher_Groups (через проміжну таблицю)
- ← Events

### Teacher_Groups (проміжна таблиця):
- → Users (ID_User)
- → Grupy (ID_Grupy)
- **Призначення:** багато-до-багатьох між викладачами та групами

---

## 📝 ТИПИ ЗВ'ЯЗКІВ

**1:1 (один-до-одного):**
- Users ↔ Personal
- Users ↔ Dity

**1:N (один-до-багатьох):**
- Grupy → Dity
- Dity → Zhurnal
- Users → Sessions, Notifications, Messages

**N:M (багато-до-багатьох):**
- Users ↔ Grupy (через Teacher_Groups)
- Users ↔ Users (через Messages)

---

## 🛠️ ЯК СТВОРЮВАЛИСЬ ТАБЛИЦІ

1. **Існуючі таблиці** - вже були в БД
2. **CREATE TABLE IF NOT EXISTS** - створення нових таблиць
3. **ALTER TABLE** - розширення Zhurnal (додано Temperature, Reason_Absence, Notes, ID_Teacher)
4. **ALTER TABLE + FOREIGN KEY** - додавання зв'язків після створення таблиць
5. **Перевірка через INFORMATION_SCHEMA** - щоб не було помилок при повторному виконанні

---

## 💡 ОСОБЛИВОСТІ

1. **Поліморфний зв'язок в Users:**
   - ID_Personalu для викладачів
   - ID_Dytyny для батьків
   - Один завжди NULL

2. **Безпека:**
   - Паролі хешовані (VARCHAR(255))
   - Сесії через токени
   - Is_Active для м'якого видалення

3. **Проміжна таблиця Teacher_Groups:**
   - Дозволяє викладачу працювати з кількома групами
   - UNIQUE (ID_User, ID_Grupy) - запобігає дублюванню

---

## 🎯 ЩО РОЗПОВІСТИ НА ЗАХИСТІ

### Про структуру:
"База даних складається з 14 таблиць. 5 таблиць (Dity, Grupy, Personal, Posady, Zhurnal) вже існували, а 9 таблиць були створені для системи авторизації та управління. Центральною таблицею є Users, яка зв'язує всіх користувачів системи."

### Про зв'язки:
"Використано три типи зв'язків: один-до-одного для зв'язку користувачів з персоналом та дітьми, один-до-багатьох для більшості зв'язків (група-діти, дитина-записи), та багато-до-багатьох через проміжну таблицю Teacher_Groups для зв'язку викладачів з групами."

### Про безпеку:
"Система використовує хешування паролів через password_hash PHP, сесії через унікальні токени, та Foreign Keys з правилами ON DELETE CASCADE/SET NULL для забезпечення цілісності даних."

### Про розширення:
"Таблиця Zhurnal була розширена додаванням полів Temperature, Reason_Absence, Notes та ID_Teacher через ALTER TABLE, що дозволило зберегти існуючі дані та додати новий функціонал."

---

## ❓ МОЖЛИВІ ПИТАННЯ ТА ВІДПОВІДІ

**Q: Чому використано проміжну таблицю Teacher_Groups?**  
A: Для реалізації зв'язку багато-до-багатьох між викладачами та групами. Один викладач може працювати з кількома групами, а одна група може мати кілька викладачів.

**Q: Як реалізована авторизація?**  
A: Через таблицю Sessions, яка зберігає унікальні токени для кожного користувача. При вході генерується токен, який зберігається в сесії та перевіряється при кожному запиті.

**Q: Чому в Users два поля для зв'язку (ID_Personalu та ID_Dytyny)?**  
A: Це поліморфний зв'язок. Для викладачів використовується ID_Personalu, для батьків - ID_Dytyny. Один з них завжди NULL залежно від ролі.

**Q: Як забезпечується цілісність даних?**  
A: Через Foreign Keys з правилами ON DELETE CASCADE (видалення дочірніх записів), ON DELETE SET NULL (встановлення NULL), та ON DELETE RESTRICT (заборона видалення).

**Q: Які індекси використано і навіщо?**  
A: Індекси на Login для швидкого пошуку користувачів, на Role для фільтрації, на датах для сортування, та складений індекс (ID_User, Is_Read) для швидкого пошуку непрочитаних повідомлень.

---

## 📌 ШВИДКІ ФАКТИ

- **Движок:** InnoDB (підтримка транзакцій та Foreign Keys)
- **Кодування:** utf8mb4_unicode_ci (підтримка української мови)
- **Автоінкремент:** Всі PRIMARY KEY мають AUTO_INCREMENT (крім Grupy)
- **UNIQUE обмеження:** Login в Users, Token в Sessions, комбінація в Teacher_Groups
- **ENUM типи:** Role, Status, Event_Type, Meal_Type, Record_Type, Payment Status

---

**Успіхів на захисті! 🎓**

