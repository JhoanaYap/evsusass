# Student Attendance System (Web-Based)

## Stack
- PHP 8+
- MySQL (XAMPP)
- Bootstrap 5
- Apache (XAMPP)

## Setup
1. Start Apache and MySQL from XAMPP.
2. Open phpMyAdmin and import `setup.sql`.
3. Place folder under htdocs.
4. Open in browser:
   - `http://localhost/Student%20Attendance%20System%20-%20Web-Based/attendance-system/`

## Default Login
- Username: admin
- Password: admin123

- Username: teacher1
- Password: teacher123

Default account is auto-created on first login if there are no users yet.

## Features
- Authentication: register, login, logout, role-based sessions (Admin/Teacher)
- Dashboard with students, teachers, subjects, and today attendance summaries
- Student CRUD with validation, filters, sorting, and CSV export
- Subject management (CRUD) with teacher assignment
- Schedule management per subject (day, start/end time)
- Attendance recording by subject + schedule + date
- Reports with subject/teacher/student/program/year/section filters and CSV export
- Student attendance history with subject/time breakdown and attendance percentages

## Feature Documentation

### 1) Authentication and Access Control
- User registration with role selection (`Admin` or `Teacher`)
- Login using username or email plus password
- Session-based route/page protection for authenticated users
- Role-based authorization helpers (`require_login`, `require_admin`, role checks)
- Auto-seeding of a default admin account on first login when no users exist

### 2) Role-Based Visibility
- `Admin` users can access and manage all records
- `Teacher` users are restricted to their assigned subjects/classes
- Teacher-scoped access is consistently enforced across students, attendance, reports, and history

### 3) Dashboard
- Total student count
- Active student count
- Total subject count
- Total teacher count
- Current-day attendance summary by status (`Present`, `Absent`, `Late`, `Excused`)

### 4) Student Management
- Create, update, and delete student records
- Input validation for student ID pattern (`YYYY-XXXXX`), required names, and allowed enums
- Filters for program, year level, section, and status
- Keyword search by student ID or name
- Sort options (student ID or name)
- CSV export of filtered student lists
- Dynamic section options based on selected year level

### 5) Subject Management
- Create, update, and delete subjects
- Subject fields: code, name, teacher, year level, section
- Validation for year-level/section consistency
- Search/filter support
- Admin assignment control for teacher ownership

### 6) Schedule Management
- Add and delete class schedules per subject
- Day and time range validation (`day_of_week`, `start_time`, `end_time`)
- Role-aware ownership checks before schedule modification

### 7) Subject Assignment to Students
- Assign subjects by class grouping (year level + section)
- Assign subjects to all active students
- Ownership and permission checks are applied before assignment

### 8) Attendance Recording
- Attendance entry by date, subject, and schedule
- Bulk actions: mark all as `Present`, `Absent`, `Late`, or `Excused`
- Upsert save behavior (existing records are updated, new ones are inserted)
- Reset attendance for a selected date/subject/schedule
- Search within attendance list by student ID/name

### 9) Reports and Export
- Attendance report view with multi-filter support:
   - exact date / from date / to date
   - student ID / name
   - subject / teacher
   - program / year level / section
   - attendance status
- Status summary counters (`Present`, `Absent`, `Late`, `Excused`)
- CSV export of the filtered report result set

### 10) Student Attendance History
- Search and select a student profile
- Detailed attendance log by date, subject, and class time
- Status totals and computed attendance percentage
- Subject-level attendance summary (present vs total and percent)

### 11) Demo Data Seeding
- `seed_sample_data.php` for quick starter dataset
- `seed_full_demo_data.php` for larger demo population including users, students, subjects, schedules, mappings, and attendance

### 12) UI and UX
- Responsive admin layout with sidebar and mobile toggle
- Flash messages for success, warning, and error feedback
- Password visibility toggle on auth forms
- Student ID input masking assistance
- Maroon/Poppins-based visual theme with subtle load animations

### 13) Technical Foundations
- PHP strict typing (`declare(strict_types=1)`)
- PDO prepared statements for database operations
- Shared utility helpers for sanitization, escaping, date validation, status badges, time formatting, and CSV download
- Centralized system constants for programs, years, sections, genders, statuses, and schedule days

## Notes
- DB settings are in `includes/config.php`.
- The app uses prepared statements through PDO.
- If you are upgrading from the old schema, rerun `setup.sql` or just open the app and schema auto-upgrade will run.
