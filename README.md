# 🎓 College Management System (CMS)

> A complete web-based College Management System built with **PHP** and **MySQL**, designed for managing students, teachers, attendance, results, and more — tailored for intermediate-level (11th & 12th grade) government colleges.

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-MariaDB-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white)
![Chart.js](https://img.shields.io/badge/Chart.js-4.x-FF6384?style=for-the-badge&logo=chartdotjs&logoColor=white)
![License](https://img.shields.io/badge/License-MIT-green?style=for-the-badge)

---

## 📋 Table of Contents

- [Overview](#overview)
- [Features](#features)
- [Screenshots](#screenshots)
- [Tech Stack](#tech-stack)
- [Project Structure](#project-structure)
- [Database Schema](#database-schema)
- [Installation](#installation)
- [Default User Roles](#default-user-roles)
- [Usage Guide](#usage-guide)
- [Contributing](#contributing)
- [License](#license)
- [Author](#author)

---

## Overview

**College Management System (CMS)** is a lightweight, role-based web application built to streamline the day-to-day administrative tasks of a government college. It handles student records, teacher assignments, attendance tracking, exam results, fee dues, and generates visual analytics dashboards — all accessible through different role-based panels.

Originally developed for **Govt. Graduate College Chishtian**, this system is designed to be easily adaptable for any intermediate or degree-level educational institution.

---

## Features

### 🏠 Public Dashboard
- Visual analytics charts (students per year, teachers per subject, result distribution)
- Group distribution breakdown (Pre-Medical, Pre-Engineering, ICS, FA-IT, FA)
- Student lookup by admission year and BISE roll number
- Individual student reports with marks and attendance charts

### 👨‍💼 Admin Panel (`/controller`)
- **Student Management** — Add, update, delete, bulk upload students (CSV)
- **Teacher Management** — Add teachers, assign to students/subjects, view teacher-student mappings
- **Subject Enrollment** — Enroll students in subjects, view enrollment reports
- **Results Management** — Add individual or bulk results, view result reports, college-wide result analysis
- **Attendance** — Mark attendance, view attendance records
- **User Management** — Create/manage user accounts, view activity logs, reset passwords
- **Test Results** — Internal test datesheet and result management
- **Award Lists** — Generate printable award lists
- **Dues Management** — Track and manage student fee dues
- **Seating Plans** — Exam seating plan with room and invigilator assignments

### 👩‍🏫 Teacher Panel (`/teacher`)
- Personal dashboard with pass/fail/absent statistics per admission year
- Mark attendance for assigned students
- View attendance records and summaries
- Enter and view internal test marks
- View BISE results for assigned students
- Change login credentials

### 📝 Clerk Panel (`/clerk`)
- Add and update student records
- Manage student dues
- Add individual and bulk exam results

### 🔒 Security
- Role-based access control (Admin, Teacher, Clerk)
- Password hashing with `password_verify()`
- Session-based authentication
- User activity logging

---

## Tech Stack

| Layer         | Technology                         |
|---------------|-------------------------------------|
| **Backend**   | PHP 8.x (Vanilla — no framework)   |
| **Database**  | MySQL / MariaDB                     |
| **Frontend**  | HTML5, CSS3, Bootstrap 5.3          |
| **Charts**    | Chart.js                            |
| **JavaScript**| Vanilla JS, jQuery                  |

---

## Project Structure

```
ggc/
├── index.php                  # Public dashboard with analytics charts
├── login.php                  # Login page
├── user.php                   # User login handler (role-based redirect)
├── student.php                # Public student info & analytics lookup
│
├── controller/                # 👨‍💼 Admin panel (53 files)
│   ├── index.php              #   Admin dashboard with charts
│   ├── menu.php               #   Admin navigation bar
│   ├── add_student.php        #   Add a new student
│   ├── upload_student.php     #   Bulk upload students (CSV)
│   ├── update_student.php     #   Update individual student
│   ├── delete_student.php     #   Delete students
│   ├── view_students.php      #   View all students
│   ├── students_by_subject.php#   Students filtered by subject
│   ├── add_teacher.php        #   Add a teacher
│   ├── view_teachers.php      #   View all teachers
│   ├── assign_teacher.php     #   Assign teachers to students
│   ├── add_results.php        #   Add bulk results
│   ├── update_results.php     #   Add/update individual result
│   ├── view_results.php       #   View results
│   ├── college_result.php     #   College-wide result analysis
│   ├── result_report.php      #   Detailed result reports
│   ├── manage_users.php       #   User management
│   ├── add_user.php           #   Create user accounts
│   ├── reset_passwords.php    #   Reset user passwords
│   ├── active.php             #   User activity logs
│   ├── submit_dues.php        #   Manage student dues
│   ├── view_dues.php          #   View paid dues
│   └── ...                    #   And more
│
├── teacher/                   # 👩‍🏫 Teacher panel (20 files)
│   ├── index.php              #   Teacher dashboard with result charts
│   ├── menu.php               #   Teacher navigation bar
│   ├── attendance.php         #   Mark attendance
│   ├── show_attendance.php    #   View attendance records
│   ├── summary.php            #   Attendance summary
│   ├── enter_test_marks.php   #   Enter internal test marks
│   ├── teacher_result.php     #   View student results
│   ├── change_credentials.php #   Change password
│   └── ...
│
├── clerk/                     # 📝 Clerk panel (13 files)
│   ├── index.php              #   Clerk dashboard
│   ├── menu.php               #   Clerk navigation bar
│   ├── add_student.php        #   Add student
│   ├── update_student.php     #   Update student
│   ├── add_results.php        #   Add bulk results
│   ├── submit_dues.php        #   Manage dues
│   └── ...
│
├── student/                   # 🎓 Student panel
│   └── index.php              #   Student info page
│
├── other/                     # 🚫 Inactive teacher redirect
│   └── ...
│
├── includes/                  # ⚙️ Core includes
│   ├── db_connection.php      #   MySQLi database connection
│   └── Database.php           #   PDO database wrapper class
│
├── database/
│   └── cms.sql                # 📦 Full database schema (SQL dump)
│
├── css/                       # 🎨 Stylesheets
│   ├── style.css              #   Custom styles
│   └── bootstrap*.css         #   Bootstrap CSS files
│
└── js/                        # 📜 JavaScript
    ├── jquery.min.js
    └── bootstrap*.js          #   Bootstrap JS files
```

---

## Database Schema

The system uses **14 tables** with proper foreign key relationships:

```
┌─────────────────────┐     ┌──────────────────────┐     ┌─────────────────┐
│      students       │────▶│  student_subjects     │◀────│    subjects      │
│  - student_id (PK)  │     │  - student_id (FK)    │     │  - subject_id    │
│  - reg_no           │     │  - subject_id (FK)    │     │  - subject_name  │
│  - name             │     └──────────────────────┘     │  - subject_type  │
│  - father_name      │                                   │  - total_marks   │
│  - bise_roll_no     │     ┌──────────────────────┐     └─────────────────┘
│  - cnic             │────▶│ student_teacher_      │              │
│  - admission_year   │     │   assignments         │              │
│  - enrollment_status│     │  - student_id (FK)    │     ┌─────────────────┐
└─────────────────────┘     │  - subject_id (FK)    │◀────│    teachers      │
                            │  - teacher_id (FK)    │     │  - teacher_id    │
                            └──────────────────────┘     │  - teacher_name  │
                                                          │  - cnic          │
┌─────────────────────┐     ┌──────────────────────┐     │  - subject_id    │
│     attendance      │     │      results          │     │  - user_id       │
│  - student_id (FK)  │     │  - bise_roll_no (FK)  │     │  - teacher_status│
│  - subject_id (FK)  │     │  - subject_id (FK)    │     └─────────────────┘
│  - teacher_id (FK)  │     │  - marks_obtained     │
│  - attendance_date  │     │  - total_marks        │     ┌─────────────────┐
│  - attendance_status│     │  - result_status      │     │      users       │
└─────────────────────┘     │  - is_absent          │     │  - user_id       │
                            └──────────────────────┘     │  - username      │
                                                          │  - password      │
┌─────────────────────┐     ┌──────────────────────┐     │  - user_role     │
│       dues          │     │    test_results       │     │  - teacher_id    │
│  - student_id (FK)  │     │  - student_id (FK)    │     └─────────────────┘
│  - due_amount       │     │  - subject_id (FK)    │
│  - due_status       │     │  - test_date          │     ┌─────────────────┐
│  - due_date         │     │  - marks_obtained     │     │   seating_plans  │
└─────────────────────┘     │  - is_absent          │     │   rooms          │
                            └──────────────────────┘     │   room_invi...   │
                                                          │   seating_plan...│
┌─────────────────────┐     ┌──────────────────────┐     └─────────────────┘
│   test_datesheet    │     │  user_activity_log    │
│  - subject_id (FK)  │     │  - user_id (FK)       │
│  - test_date        │     │  - activity           │
│  - admission_year   │     │  - log_time           │
└─────────────────────┘     └──────────────────────┘
```

---

## Installation

### Prerequisites

- **PHP** 8.0 or higher
- **MySQL** 5.7+ or **MariaDB** 10.4+
- **Apache** (with `mod_rewrite`) or any PHP-compatible web server
- A tool like **XAMPP**, **WAMP**, **MAMP**, or **Laragon** for local development

### Step-by-Step Setup

1. **Clone the repository**
   ```bash
   git clone https://github.com/msohaibwaqas/ggc.git
   ```

2. **Move to your web server directory**
   ```bash
   # For XAMPP (Windows)
   mv college-management-system C:/xampp/htdocs/cms

   # For XAMPP (Linux/Mac)
   mv college-management-system /opt/lampp/htdocs/cms
   ```

3. **Create the database**
   - Open **phpMyAdmin** (usually at `http://localhost/phpmyadmin`)
   - Create a new database named `cms`
   - Import the SQL file:
     ```
     database/cms.sql
     ```
   - Or via command line:
     ```bash
     mysql -u root -p -e "CREATE DATABASE cms;"
     mysql -u root -p cms < database/cms.sql
     ```

4. **Configure database connection**

   Edit `includes/db_connection.php` with your database credentials:
   ```php
   $servername = "localhost";
   $username   = "root";
   $password   = "";       // your MySQL password
   $dbname     = "cms";
   ```

5. **Create initial admin user**

   Run this SQL query in phpMyAdmin to create your first admin account:
   ```sql
   INSERT INTO users (username, password, user_role)
   VALUES ('admin', '$2y$10$YOUR_HASHED_PASSWORD', 'admin');
   ```
   
   To generate the hashed password, run this PHP command:
   ```bash
   php -r "echo password_hash('your_password', PASSWORD_DEFAULT);"
   ```

6. **Access the application**
   ```
   http://localhost/cms/             → Public Dashboard
   http://localhost/cms/user.php     → Login Page
   ```

---

## Default User Roles

| Role        | Access Level                              | Login Redirect        |
|-------------|-------------------------------------------|-----------------------|
| **Admin**   | Full access — students, teachers, results, users | `/controller/index.php` |
| **Teacher** | Attendance, test marks, results (own students)   | `/teacher/index.php`    |
| **Clerk**   | Add students, manage dues, add results            | `/clerk/index.php`      |

> **Note:** Teachers with status `transferred`, `retired`, or `left` are redirected to `/other/index.php` instead of the active teacher panel.

---

## Usage Guide

### Adding Students
1. Login as **Admin** → Navigate to **Students → Add Student**
2. Fill in student details (Name, Father Name, BISE Roll No, Admission Year)
3. Assign subjects during or after creation
4. For bulk uploads, use **Students → Upload Students** with a CSV file

### Managing Teachers
1. Go to **Teachers → Add Teacher** to register a new teacher
2. Use **Teachers → Assign Teacher** to map teachers to students by subject
3. Teacher accounts are automatically linked via `user_id`

### Recording Results
1. Go to **Results → Add Student Result** for individual result entry
2. Use **Results → Add Multiple Results** for bulk result entry per subject
3. View analytics at **Results → College Result** or **Result Report**

### Tracking Attendance
1. Teachers can mark daily attendance from their panel (**Attendance**)
2. View attendance summaries and records under **Attendance Records**

### Student Lookup (Public)
1. From the homepage, click **🎓 Student Section**
2. Select admission year and enter BISE roll number
3. View student details, marks comparison chart, and attendance graph

---

## Contributing

Contributions are welcome! Here's how you can help:

1. **Fork** the repository
2. **Create** a feature branch
   ```bash
   git checkout -b feature/your-feature-name
   ```
3. **Commit** your changes
   ```bash
   git commit -m "Add: your feature description"
   ```
4. **Push** to the branch
   ```bash
   git push origin feature/your-feature-name
   ```
5. Open a **Pull Request**

### Ideas for Contribution
- [ ] Add student photo upload
- [ ] Implement email notifications for results
- [ ] Add PDF export for result cards and award lists
- [ ] Build a REST API layer
- [ ] Add multi-language support (Urdu/English)
- [ ] Implement SMS alerts for parents
- [ ] Add dark mode theme
- [ ] Write unit tests
- [ ] Add input validation and CSRF protection
- [ ] Mobile-responsive improvements

---

## License

This project is licensed under the **MIT License** — see the [LICENSE](LICENSE) file for details.

You are free to use, modify, and distribute this project for personal, educational, or commercial purposes.

---

## Author

**Sohaib Waqas**

- 🌐 [Facebook](https://www.facebook.com/m.sohaib.waqas)
- 💻 [GitHub](https://github.com/msohaibwaqas)

---

## ⭐ Support

If you find this project useful, please consider giving it a **star** ⭐ on GitHub. It motivates me to keep improving it!

---

<p align="center">
  Made with ❤️ for education in Pakistan 🇵🇰
</p>
