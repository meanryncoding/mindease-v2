# MindEase v2.0

A student mental-wellness portal for Universiti Teknologi MARA (UiTM). Students can check in on how they feel through a short, private self-assessment and book a session with a counselor of the Pusat Psikologi & Kaunseling (PPK). Counselors manage their requests, open times and referrals in one place.

Built for **IMS611 – System Analysis and Design in Information Management**, Faculty of Information Science, UiTM Puncak Perdana.

![Sign-in page](docs/screenshots/login.jpg)


## Video guide
https://github.com/user-attachments/assets/8b325729-96b3-4673-8f0b-14c48e8422b6



## Features

### Student workspace
- **Wellness self-assessment:** ten questions in three parts (mood and worry, stress, support), based on short screening scales. The result is seen by the student only and is not a diagnosis.
- **Crisis support:** if the student reports thoughts of self-harm, emergency contacts (999, Befrienders KL, Talian Kasih, Talian HEAL) appear first.
- **Results & progress:** every earlier result, and a wellbeing chart on the dashboard.
- **Book a session:** choose a counselor, a 2-hour time and online or in person, with consent.
- **My sessions:** status, video link, cancel, and accept or decline a new time proposed by the counselor.
- **Referral consent:** when a counselor passes a request to a colleague, the student decides whether to move.
- **Support resources** and a guided 2-minute **breathing exercise**.
- **Profile:** update personal details and change the password.

### Counselor workspace
- **Care overview:** pending requests, today's sessions, referrals and student updates.
- **Appointments:** weekly view; confirm, suggest another time, decline or refer a request. Online sessions need a video link.
- **Manage availability:** 2-hour sessions between 8 AM and 5 PM that skip the lunch break and the Friday prayer break.
- **Calendar:** the month at a glance, with confirmed sessions, requests and free times.

### For everyone
- English and Bahasa Melayu
- Light and dark mode
- Accessibility settings: text size, high contrast, easy-to-read font, wider spacing and reduced motion
- In-app notifications

| Student dashboard | Assessment result |
|---|---|
| ![Student dashboard](docs/screenshots/student-dashboard.jpg) | ![Assessment result](docs/screenshots/result.jpg) |

| Care overview | Calendar |
|---|---|
| ![Care overview](docs/screenshots/care-overview.jpg) | ![Calendar](docs/screenshots/calendar.jpg) |

| Booking a session | Dark mode |
|---|---|
| ![Booking a session](docs/screenshots/booking.jpg) | ![Dark mode](docs/screenshots/dark-mode.jpg) |

## Tech stack

- PHP 8.3 and CakePHP 5
- MySQL 8 (or MariaDB)
- CakePHP Authentication plugin and Migrations
- Bootstrap 5 with a custom theme (`webroot/css/mindease.css`)
- Developed on Laragon (Windows)

## Getting started

1. **Clone the repository** into your web root, for example `C:\laragon\www\mindease-v2`:
   ```bash
   git clone https://github.com/meanryncoding/mindease-v2.git
   cd mindease-v2
   ```
2. **Install the libraries:**
   ```bash
   composer install
   ```
3. **Create the database.** Create an empty MySQL database named `mindease_v2` with the character set `utf8mb4`.
4. **Set up the connection.** Copy `config/app_local.example.php` to `config/app_local.php`, then fill in the database name, user and password and a new security salt. Never commit `app_local.php`; it is listed in `.gitignore`.
5. **Build the tables:**
   ```bash
   bin/cake migrations migrate
   ```
6. **Open the app.** With Laragon, go to `http://mindease-v2.test`. Otherwise run `bin/cake server -p 8765` and open `http://localhost:8765`.
7. **Create accounts.** Register a student from the sign-in page. A counselor registers with the PPK invitation code set by the administrator.

## Project structure

| Folder | Contents |
|---|---|
| `src/Controller` | Student, counselor, assessment, referral and calendar controllers |
| `src/Model` | Tables, entities and enums |
| `src/Service` | `AssessmentScorer`, which scores the self-assessment |
| `templates` | Page templates, layouts, elements and cells |
| `config/Migrations` | Database tables, built with migrations |
| `resources/locales/ms` | Bahasa Melayu translations |
| `webroot/css/mindease.css` | Theme and layout |

## Team

| Member | Role |
|---|---|
| Farah Ain binti Mohd Padzli | Project Leader |
| Puteri Nuryasmin Farhana binti Megat Mohd Zulkarnain | Developer and Database Designer |
| Nur Nashreen Syazwiena binti Mohd Nasarudin | Systems Analyst and Tester |
| Ahmad Raiyan Iman bin Azwan | Documentation Lead |

## Disclaimer

MindEase is an academic project. The self-assessment is a screening tool, not a diagnosis. Anyone in danger should call **999** or contact Befrienders KL at **03-7627 2929** (24 hours).
