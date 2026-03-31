## Smart Clinic (Patient–Doctor Portal)

This is a small PHP + MySQL web app for a **smart clinic** in Wayanad:

- **Patient side**: signup, login, select hospital, specialist, doctor, check availability, chat, and book appointment.
- **Doctor side**: signup with special ID, specialist, hospital in Wayanad, set available days, see patient list, chat, and manage appointments.

### 1. Requirements

- XAMPP (Apache + MySQL) on Windows
- PHP 8.0+ (comes with recent XAMPP)
- Composer (optional, only if you want to install extra PHP packages)

### 2. Setup

1. **Copy project**
   - Place this folder as `c:\\xampp\\htdocs\\smart_clinic`.

2. **Create database**
   - Open phpMyAdmin and run:

```sql
CREATE DATABASE smart_clinic CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smart_clinic;
```

3. **Create tables**

Run this SQL (you can also find it in `schema.sql` once created).  
This also creates an **admin** table so an admin user can control the whole site.

```sql
USE smart_clinic;

CREATE TABLE hospitals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  location VARCHAR(100) NOT NULL DEFAULT 'Wayanad'
);

INSERT INTO hospitals (name, location) VALUES
('Wayanad District Hospital', 'Wayanad'),
('Wayanad Medical Center', 'Wayanad'),
('Green Valley Clinic', 'Wayanad');

CREATE TABLE doctor_specialties (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL
);

INSERT INTO doctor_specialties (name) VALUES
('General Medicine'),
('Cardiology'),
('Dermatology'),
('Pediatrics'),
('Orthopedics');

CREATE TABLE patients (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE doctors (
  id INT AUTO_INCREMENT PRIMARY KEY,
  special_id VARCHAR(50) NOT NULL UNIQUE,
  name VARCHAR(100) NOT NULL,
  specialty_id INT NOT NULL,
  hospital_id INT NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (specialty_id) REFERENCES doctor_specialties(id),
  FOREIGN KEY (hospital_id) REFERENCES hospitals(id)
);

CREATE TABLE doctor_availability (
  id INT AUTO_INCREMENT PRIMARY KEY,
  doctor_id INT NOT NULL,
  day_of_week TINYINT NOT NULL, -- 0 = Sunday, 6 = Saturday
  is_available TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (doctor_id) REFERENCES doctors(id) ON DELETE CASCADE
);

CREATE TABLE appointments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  doctor_id INT NOT NULL,
  hospital_id INT NOT NULL,
  appointment_datetime DATETIME NOT NULL,
  status ENUM('pending','confirmed','completed','cancelled') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (patient_id) REFERENCES patients(id),
  FOREIGN KEY (doctor_id) REFERENCES doctors(id),
  FOREIGN KEY (hospital_id) REFERENCES hospitals(id)
);

CREATE TABLE chat_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  doctor_id INT NOT NULL,
  patient_id INT NOT NULL,
  sender ENUM('patient','doctor') NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (doctor_id) REFERENCES doctors(id),
  FOREIGN KEY (patient_id) REFERENCES patients(id)
);

-- Optional moderation fields (for admin approve/block)
ALTER TABLE patients
  ADD COLUMN status ENUM('pending','approved','blocked') NOT NULL DEFAULT 'approved';

ALTER TABLE doctors
  ADD COLUMN status ENUM('pending','approved','blocked') NOT NULL DEFAULT 'approved';
```

4. **Configure database connection**

- Edit `db.php` (will be created) and set:

```php
$db_host = 'localhost';
$db_user = 'root';
$db_pass = ''; // your MySQL password
$db_name = 'smart_clinic';
```

5. **Run app**

- Start Apache and MySQL in XAMPP.
- Open browser at `http://localhost/smart_clinic/index.php`.

### 3. Main pages

- `index.php` – landing page, choose Patient or Doctor (and a small Admin link).
- `patient_register.php`, `patient_login.php` – patient signup/login.
- `doctor_register.php`, `doctor_login.php` – doctor signup/login (with special ID, specialist, hospital, days).
- `admin_login.php` – **single fixed admin** login (no signup page).
- `admin_dashboard.php` – admin overview of patients, doctors and appointments.
- `patient_dashboard.php` – select hospital, specialist, doctor, check availability, book appointment, and chat.
- `doctor_dashboard.php` – see patient list, appointments, and chat.
- `chat.php` – shared chat screen for both roles.

### 4. Admin login (fixed, single user)

- Admin access is intentionally very simple and controlled:
  - Username and password are **fixed in code** in `admin_login.php` (search for `$ADMIN_USERNAME` and `$ADMIN_PASSWORD`).
  - There is **no signup page** for admin.
  - Only one person who knows this password can log in as admin.
- For security, change the default password in `admin_login.php` to a strong value before using in production.

### 5. Styling and animations

- The UI uses modern responsive layout with:
  - Soft gradients and glassmorphism cards
  - Hover transitions
  - Subtle entrance animations for forms and cards
  - Smooth button and link animations

