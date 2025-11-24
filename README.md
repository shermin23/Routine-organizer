# 📚 **Student Routine Organizer**

A web-based application designed to help students manage daily routines, schedules, and activities efficiently. This project was originally developed collaboratively as a group assignment, and **my personal contributions focus on the Habit Tracker module**.

---

## 🌟 **Overview**

This is a comprehensive full-stack web application integrating **five core modules** (Exercise, Diary, Money, and Habit Trackers) to centralize and streamline student personal and academic routine management.

### Key Features & Contributions:

* Engineered **robust CRUD (Create, Read, Update, Delete)** functionality across all four tracking modules, ensuring accurate and controlled data management.
* Implemented **secure user authentication**, including:

  * Account registration
  * Login system
  * Password reset
  * Session management
* Designed **advanced data retrieval capabilities** with:

  * Search
  * Filtering
  * Sorting (date, numerical range, type, category)
  * Applied within Exercise and Money Tracker modules
* Built a **Habit Tracker** featuring:

  * Support for “create” and “destroy” habits
  * Categorization by type (health, study, lifestyle, etc.)
  * Data visualization through tables and charts to display habit progress trends
* Managed **diverse data types**, including:

  * Physical activity tracking (Duration, Calories Burned)
  * Financial transactions (Income/Expense, Category, Amount)
  * Multimedia diary entries (Title, Mood, Photo Upload)
* Developed an **Admin Dashboard** with privileged access, allowing:

  * User account management (e.g., deletion)
  * Viewing summarized insights and full data across all modules

---

## 🛠️ **Tech Stack**

**Frontend:** HTML, CSS, JavaScript
**Backend:** PHP
**Database:** MySQL
**Tools:** Git, GitHub, XAMPP

---

## 🚀 **Getting Started**

Follow the steps below to set up and run the application locally.

---

### 1️⃣ **Clone the Repository**

```bash
git clone https://github.com/YOUR_USERNAME/student-routine-organizer.git
cd student-routine-organizer
```

---

### 2️⃣ **Import the Database**

1. Open **phpMyAdmin**:
   `http://localhost/phpmyadmin`
2. Create a new database (example):

   ```
   student_routine_db
   ```
3. Import the SQL file:

   ```
   student_routine_organizer.sql
   ```

---

### 3️⃣ **Configure Database Credentials**

Open your database configuration file (`config.php`, `db.php`, etc.) and update:

```php
$host = "localhost";
$user = "root";
$password = "";
$database = "student_routine_db";
```

---

### 4️⃣ **Run the Application**

#### **If using XAMPP:**

1. Copy the project folder into:

   ```
   C:\xampp\htdocs\
   ```
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Visit the application in your browser:

```
http://localhost/student-routine-organizer
```

---
