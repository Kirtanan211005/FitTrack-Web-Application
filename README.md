# FitTrack-Web-Application

🏋️ FitTrack – Health & Fitness Tracker

FitTrack is a PHP + MySQL web application for tracking workouts, calories, food intake, body weight and fitness goals. Users can register, log in, record their activity, view charts and earn achievement badges as they stay consistent.

🚀 Features
User authentication: register, login, logout, forgot/reset password (token-based)
Dashboard: total workouts and calories, weekly summary and chart, recent workouts, workout streak, best week, daily calorie goal
Workout log: add and view workouts (name, duration, calories, date)
Food log: record meals and their calories
Progress & goals: log weight over time, set a target weight, see progress percentage and weight change
Profile & BMI: save age, height and weight, with automatic BMI calculation and category
Achievements: badges awarded automatically by workout count
Badge	Requirement
👟 First Step	1 workout
🌱 Beginner	5 workouts
💪 Regular	10 workouts
🔥 Pro	20 workouts
⚡ Elite	50 workouts
🏆 Legend	100 workouts
Smart recommendations: workout suggestions based on the user's activity and goals
Statistics page: overview of all user data
CSV export: download your workout history
🛠 Technologies Used
PHP (PDO and MySQLi)
MySQL / MariaDB
HTML, CSS, JavaScript
Chart.js for charts
Google Fonts (Syne, DM Sans, Bebas Neue)
📁 Project Structure
ass/
├── index.php                  # Entry point (redirects to login or dashboard)
├── Fittrack.php               # Dashboard
├── add_workout.php            # Add a workout
├── workout_list.php           # View workouts
├── food.php                   # Food calorie log
├── progress.php               # Weight tracking & goals
├── profile.php                # Profile & BMI calculator
├── achievements.php           # Badges
├── statistics.php             # All statistics
├── export_csv.php             # Export workouts to CSV
├── database_setup.sql         # Database schema
├── auth/                      # Auth logic (login, register, forgot, reset, logout)
├── views/                     # Auth pages (login, register, forgot, reset, verify)
└── config/                    # DB connections and helper functions
    ├── config.php             # PDO connection
    ├── database.php           # MySQLi connection (auth scripts)
    ├── dashboard_functions.php
    ├── progress_functions.php
    ├── profile_functions.php
    └── achievement_functions.php
🗄️ Database

The schema in database_setup.sql creates the project_db database with these tables:

users, workouts, progress, goals, calorie_goals, achievements, food_log

All user-owned tables reference users(id) with ON DELETE CASCADE.

⚙️ Installation & Setup
Requirements
XAMPP / WAMP / MAMP (or any PHP 7.4+ and MySQL setup)
Steps
Clone the repository into your web server's root folder (e.g. htdocs for XAMPP):
bash
git clone https://github.com/<your-username>/<your-repo>.git
Start Apache and MySQL from the XAMPP control panel.
Create the database. Either:
open phpMyAdmin, go to the Import tab and import ass/database_setup.sql, or
run from the terminal:
bash
mysql -u root < ass/database_setup.sql
Check the database credentials in config/config.php and config/database.php. The defaults are:
Host: localhost
Database: project_db
User: root
Password: (empty)
Open the app in your browser:
http://localhost/<your-repo>/ass/
Register a new account and start tracking.
🔑 Password Reset on Localhost

The forgot-password flow uses PHP's mail(). On a local setup mail() usually isn't configured, so the app falls back to showing a simulated reset link on the page so you can still test the flow. For production, configure a real mail server or SMTP.

⚠️ Notes
Default database credentials use root with no password. Change these before deploying anywhere public.
Passwords are stored hashed with password_hash().
Intended as an academic / learning project.
👥 Contributors

This project was built as a team project with separate modules (authentication, dashboard, workouts, progress & goals, profile & BMI, achievements & food log).

<!-- Add team member names here -->
Name 1
Name 2
📄 License

This project is for educational purposes. Add a license (e.g. MIT) if you plan to share it publicly.
