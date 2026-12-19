<div align="center">

# LinguEdu Server

### REST API for an online language course with levels, quizzes and certification

The backend of **LinguEdu**, a web learning platform where members buy a language package, study lesson by lesson
(video, theory, quiz), unlock the next level when every quiz is passed, and finish with a certification exam and a certificate.
This repository is the Laravel API and the PostgreSQL schema. The web interface lives in
**[linguedu-frontend](https://github.com/claraanjelitakd/linguedu-frontend)**.

[![Laravel](https://img.shields.io/badge/Laravel-12-B4235C?style=for-the-badge&logo=laravel&logoColor=white)](#tech-stack)
[![PHP](https://img.shields.io/badge/PHP-8.2-C2457E?style=for-the-badge&logo=php&logoColor=white)](#tech-stack)
[![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16-A0407E?style=for-the-badge&logo=postgresql&logoColor=white)](#database-design-erd)
[![Sanctum](https://img.shields.io/badge/Auth-Sanctum-8E4FB8?style=for-the-badge)](#authentication)
[![Postman](https://img.shields.io/badge/Postman-30_requests_passing-7A4A8E?style=for-the-badge&logo=postman&logoColor=white)](#testing)

<img src="docs/api-demo.png" alt="A real request to POST /api/kuis/1/submit with the raw JSON body on the left and the 201 Created raw JSON response on the right, showing score 100 and status Lulus." width="100%">

</div>

## Contents

1. [The problem](#the-problem)
2. [What the API does](#what-the-api-does)
3. [Learning flow](#learning-flow)
4. [Tech stack](#tech-stack)
5. [Architecture (C4)](#architecture-c4)
6. [Database design (ERD)](#database-design-erd)
7. [Getting started](#getting-started)
8. [Demo accounts](#demo-accounts)
9. [Authentication](#authentication)
10. [API reference](#api-reference)
11. [Request and response examples (raw JSON)](#request-and-response-examples-raw-json)
12. [Testing](#testing)
13. [Known issues](#known-issues)
14. [Development process (Agile)](#development-process-agile)
15. [Project structure](#project-structure)
16. [Team and my role](#team-and-my-role)

## The problem

Small language courses often run on chat groups and spreadsheets: payment proofs arrive by message, an admin has to
check each one by hand, lessons are shared as loose links, and nobody can see at a glance which student has finished
which lesson or who is ready for the final exam. Certificates are made one by one.

LinguEdu puts the whole course in one place. A student registers for a **package** (Basic, Intermediate,
Advanced + Sertifikasi) in a **language** (English, Japanese, Korean), uploads a payment proof, and waits for an admin to
activate the account. From then on the system tracks every lesson, every quiz attempt and the certification result,
and the admin sees the numbers on a dashboard.

## What the API does

**Registration and accounts**

- Course registration in one request: creates the member, finds or creates the course (package + language),
  stores the payment method and an optional payment-proof image, and records the price to pay
- Login with email and password, returning a Laravel Sanctum token; members cannot log in until an admin activates them
- Admin user management: list (with each member's latest registration and payment proof), create, edit, delete,
  and one-click activate or deactivate

**Course content (admin)**

- Packages (`paket`) and languages (`bahasa`) CRUD
- Lessons (`materi`) per course and level 1 to 3, with a YouTube link or an uploaded video file (mp4, webm, ogg, mov, avi, up to 200 MB);
  the lesson type (`video`, `teori`, `campuran`, `kosong`) is worked out automatically
- Structured theory for each lesson: overview, why it matters, core concept, practical example, summary
- Multiple-choice quizzes (A to D) per lesson, with add, edit and delete per question

**Learning (member)**

- Lesson list for the member's course with progress per lesson (50% for finishing the lesson, 50% for passing its quiz)
- Lesson, theory and quiz pages addressed by slug (`{id}-{title}`)
- Quiz grading on the server: score out of 100, pass mark 60; a pass marks the lesson as complete
- Level unlocking: a level opens only when every lesson in the previous level is complete

**Certification**

- One certification test per course with its own question bank and pass mark (KKM, default 70)
- The member can take the exam once; a second attempt returns the stored result
- Certificate template per course (title, description, signer name and position)

**Admin dashboard**

- Members waiting for activation, total members, new members in the last 7 days
- Registrations per package, per language and per course, ready for Chart.js

## Learning flow

```mermaid
flowchart LR
    A[Choose package<br/>and language] --> B[POST /registrasi<br/>with payment proof]
    B --> C{Admin activates<br/>account?}
    C -- no --> C1[Login returns 403]
    C -- yes --> D[POST /login]
    D --> E[Level 1 lessons]
    E --> F[Video] --> G[Theory] --> H[Quiz]
    H -- score below 60 --> H
    H -- score 60 or more --> I[Lesson complete]
    I --> J{All lessons in<br/>level done?}
    J -- no --> E
    J -- yes --> K[POST /member/level-up]
    K --> L{Level 3<br/>finished?}
    L -- no --> E
    L -- yes --> M[Certification exam<br/>once, KKM 70]
    M -- Lulus --> N[Certificate]
```

## Tech stack

| Layer | Technology |
|---|---|
| Language and framework | PHP 8.2, Laravel 12 |
| Database | PostgreSQL (tested on 16); the default `sqlite` connection also boots for a quick look |
| Authentication | Laravel Sanctum personal access tokens |
| File storage | Laravel `public` disk for payment proofs (`foto_bukti/`) and lesson videos (`materi-video/`) |
| CORS | `config/cors.php`, allowing the front end on `http://127.0.0.1:8001` and `http://localhost:8001` |
| API testing | Postman collection run with Newman |
| Front end | [linguedu-frontend](https://github.com/claraanjelitakd/linguedu-frontend) (Laravel Blade, Tailwind, Bootstrap) |

## Architecture (C4)

The system is split into two Laravel applications. The browser talks to the
[front end](https://github.com/claraanjelitakd/linguedu-frontend), and the front end and its page scripts call this
API over HTTP. Both applications point at the same PostgreSQL database, because a few front-end pages (member
dashboard, certificate) read progress tables directly.

<img src="docs/diagrams/c4-1-context.svg" alt="C4 level 1, system context: Member and Admin use LinguEdu; LinguEdu embeds YouTube videos; the browser loads UI libraries from public CDNs." width="100%">

<img src="docs/diagrams/c4-2-containers.svg" alt="C4 level 2, containers: front end on port 8001 and page scripts call the Server API on port 8000 over HTTP JSON; the API reads and writes PostgreSQL." width="100%">

<img src="docs/diagrams/c4-3-components.svg" alt="C4 level 3, components of the Server API: routes/api.php dispatches to Auth and Users, Course content, Quiz and progress, Certification and Dashboard controllers, which use Eloquent models over PostgreSQL." width="100%">

A use case diagram and walkthrough videos of the member and admin flows are in the
[front-end README](https://github.com/claraanjelitakd/linguedu-frontend#demo).

## Database design (ERD)

The diagram shows the tables the application uses today, taken from the schema after all 32 migrations on PostgreSQL.
Learners and admins both live in `users` (column `role`). The early tables `admin`, `member` and `sertifikat` are still
created by the first migrations but are no longer written to by the code.

```mermaid
erDiagram
    users ||--o{ registrasi_kursus : "registers"
    users ||--o{ hasil_tes : "takes quiz"
    users ||--o{ riwayat_materis : "progress"
    users ||--o{ hasil_sertifikasi : "takes exam"
    paket ||--o{ kursus : ""
    bahasa ||--o{ kursus : ""
    kursus ||--o{ registrasi_kursus : ""
    kursus ||--o{ materi : "has lessons"
    kursus ||--o| uji_sertifikasi : "has exam"
    kursus ||--o| template_sertifikat : "certificate"
    materi ||--o| teori : "theory"
    materi ||--o| kuis : "quiz"
    materi ||--o{ riwayat_materis : ""
    kuis ||--o{ soal_kuis : "questions"
    kuis ||--o{ hasil_tes : "attempts"
    uji_sertifikasi ||--o{ soal_sertifikasi : "questions"
    uji_sertifikasi ||--o{ hasil_sertifikasi : "results"

    users {
        bigint id PK
        string name
        string email UK
        timestamp email_verified_at "null = not activated"
        string role "admin | member"
        string password
    }
    paket {
        bigint id PK
        string nama_paket
        text desc
        int harga
    }
    bahasa {
        bigint id PK
        string nama_bahasa
        text desc
    }
    kursus {
        bigint id_course PK
        bigint id_bahasa FK
        bigint id_paket FK
        text deskripsi
    }
    registrasi_kursus {
        bigint id PK
        bigint id_member FK
        bigint id_admin FK
        bigint id_course FK
        date tgl_trans
        string metode_bayar
        int total_byr
        string bukti_byr "payment proof path"
        int progress "0-100"
        string level
        int last_unlocked_level "1-4"
        bool is_cert_passed
    }
    materi {
        bigint id_materi PK
        bigint id_course FK
        int level "1-3"
        string judul
        string tipe "video | teori | campuran | kosong"
        string url_video
        string video_path
        text teks_teori
    }
    teori {
        bigint id PK
        bigint id_materi FK
        text overview
        text kenapa_penting
        text konsep_dasar
        text contoh_praktik
        text ringkasan
    }
    kuis {
        bigint id_kuis PK
        bigint id_materi FK
        bigint id_course FK
    }
    soal_kuis {
        bigint id_soal_kuis PK
        bigint id_kuis FK
        text pertanyaan
        text opsi_a
        text opsi_b
        text opsi_c
        text opsi_d
        string jawaban_bnr "A-D"
    }
    hasil_tes {
        bigint id_hasil PK
        bigint id_kuis FK
        bigint id_member FK
        bigint id_course FK
        int skor
        date tanggal
        text desc "Lulus | Tidak lulus"
    }
    riwayat_materis {
        bigint id PK
        bigint id_member FK
        bigint id_materi FK
        bool is_completed
        bool has_passed_quiz
    }
    uji_sertifikasi {
        bigint kode_tes PK
        bigint id_course FK
        date tgl
        int kkm "default 70"
    }
    soal_sertifikasi {
        bigint id_soal PK
        bigint kode_tes FK
        text pertanyaan
        text opsi_a
        text opsi_b
        text opsi_c
        text opsi_d
        string jawaban_benar "A-D"
    }
    hasil_sertifikasi {
        bigint id_hasil PK
        bigint kode_tes FK
        bigint id_member FK
        bigint id_course FK
        int skor
        date tanggal
        string status
    }
    template_sertifikat {
        bigint id PK
        bigint id_course FK
        string judul
        text deskripsi
        string nama_penandatangan
        string jabatan_penandatangan
    }
```

## Getting started

### Requirements

- PHP **8.2** with the `pdo_pgsql` extension (the committed `composer.lock` pins `lcobucci/clock` 2.3, which only installs on PHP 8.1 or 8.2)
- Composer 2
- PostgreSQL 14 or newer

### Setup

```bash
git clone https://github.com/claraanjelitakd/linguedu-api.git
cd linguedu-api

composer install            # on PHP 8.3+: composer install --ignore-platform-req=php
cp .env.example .env
php artisan key:generate

# create the database first, for example: createdb linguedu
php artisan migrate --seed
php artisan storage:link    # serves payment proofs and uploaded videos

php artisan serve --port=8000
```

Check that it is up:

```bash
curl http://127.0.0.1:8000/api/check
# {"message":"API is working"}
```

Then start the [front end](https://github.com/claraanjelitakd/linguedu-frontend#getting-started) on port 8001 with the
same database settings.

### What the seeders load

`php artisan migrate --seed` loads two users, three languages (English, Japanese, Korean) and three packages
(Basic Rp150.000, Intermediate Rp300.000, Advanced + Sertifikasi Rp500.000). The course and lesson seeders skip their
rows (they look up names that do not match the seeded packages), so lessons, quizzes and the certification test are
created from the admin pages or with the [Postman collection](#testing).

## Demo accounts

| Role | Email | Password | Note |
|---|---|---|---|
| Admin | `admin@gmail.com` | `password123` | Admins can log in without activation |
| Member | `member@gmail.com` | `password123` | Seeded as not activated: login returns 403 until the admin activates it (`PATCH /api/admin/users/2/toggle-verify`) |

## Authentication

`POST /api/login` returns a Sanctum token (`"token": "1|..."`). Send it as `Authorization: Bearer <token>` to the
protected routes:

- **Admin**: every `/api/admin/...` route needs the token of a user with the `admin` role. Without a token the answer
  is `401`, with a member's token `403`. `/api/admin/profile` and `/api/admin/logout` accept any signed-in user.
- **Member**: lessons list, level-up, quiz, exam and quiz history need a token. The member is always taken from the
  token; an `id_member` in the request is ignored.
- **Public**: health check, packages, languages, registration, login, and single lesson, video and theory pages.

## API reference

Base URL: `http://127.0.0.1:8000/api`. All responses are JSON. Send `Accept: application/json` so validation errors
come back as `422` JSON instead of a redirect.

### Public and member

Rows marked 🔒 need a token.

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/check` | Health check |
| GET | `/paket` | List packages |
| GET | `/bahasa` | List languages |
| POST | `/registrasi` | Register a member for a package + language (JSON or multipart with `bukti_byr` image) |
| POST | `/register` | Plain account sign-up without a course |
| POST | `/login` | Log in, returns a Sanctum token |
| GET | `/member/materi-list` | 🔒 Lessons of the member's course with progress per lesson |
| GET | `/materi/{slug}` | One lesson (video) |
| GET | `/member/video/{slug}` | Same as above, used by the video page |
| GET | `/teori/{slug}` | Lesson with its structured theory |
| GET | `/kuis/{slug}` | 🔒 Lesson with its quiz and questions, without the answer key |
| POST | `/kuis/{id_kuis}/submit` | 🔒 Grade a quiz attempt |
| POST | `/member/level-up` | 🔒 Unlock the next level when every lesson in the current one is complete |
| GET | `/member/hasil-tes` | 🔒 The member's own quiz history |
| GET | `/sertifikasi/soal` | 🔒 Certification questions for the member's course, without the answer key |
| POST | `/sertifikasi/{kode_tes}/submit` | 🔒 Grade the certification exam (one attempt) |

### Admin (`/admin` prefix)

All need an admin token, except the Profile row, which needs any signed-in user.

| Resource | Endpoints |
|---|---|
| Dashboard | `GET /dashboard/summary` |
| Users | `GET /users` · `POST /users` · `PUT /users/{id}` · `DELETE /users/{id}` · `PATCH /users/{id}/toggle-verify` |
| Packages | `GET /paket` · `GET /paket/{id}` · `POST /paket` · `PUT /paket/{id}` · `DELETE /paket/{id}` |
| Languages | `GET /bahasa` · `GET /bahasa/{id}` · `POST /bahasa` · `PUT /bahasa/{id}` · `DELETE /bahasa/{id}` |
| Courses | `GET /kursus` |
| Lessons | `GET /materi` · `GET /materi/filter?paket=&bahasa=&level=` · `POST /materi` · `PUT /materi/{id}` · `DELETE /materi/{id}` |
| Theory | `GET /teori` · `GET /teori/{id}` · `POST /teori` (one per lesson, upsert) · `PUT /teori/{id}` · `DELETE /teori/{id}` |
| Quizzes | `GET /kuis` · `GET /kuis/{id}` · `POST /kuis` · `POST /kuis/{id}/soal` · `PUT /soal-kuis/{id}` · `DELETE /soal-kuis/{id}` · `DELETE /kuis/{id}` |
| Quiz results | `GET /hasil-tes?member=&course=` · `POST /kuis/{id}/submit` |
| Certification tests | `GET /sertifikasi/tes` · `POST /sertifikasi/tes` · `DELETE /sertifikasi/tes/{kode_tes}` |
| Certification questions | `GET /sertifikasi/soal` · `GET /sertifikasi/soal/{kode_tes}` · `POST /sertifikasi/soal` (bulk) · `POST /sertifikasi/soal/add` · `PUT /sertifikasi/soal/{id}` · `DELETE /sertifikasi/soal/{id}` |
| Certification results | `GET /hasil-sertifikasi?member=&course=` |
| Certificate template | `GET /template-sertifikat?id_paket=&id_bahasa=` · `POST /template-sertifikat` |
| Profile (token) | `GET /profile` · `PUT /profile` · `POST /logout` |
| Misc | `GET /status` |

## Request and response examples (raw JSON)

Every example below was sent to a local run (PostgreSQL 16, fresh migrations and seeders) and the response is
copied as returned. To keep the examples short, nested `course` / `materi` objects and `created_at` / `updated_at`
are left out, and long lists are cut to their first items. Nothing else is edited.

### 1. Register for a course

```http
POST /api/registrasi
Accept: application/json
Content-Type: application/json

{
  "name": "Nadia Putri",
  "email": "nadia@linguedu.test",
  "password": "rahasia123",
  "id_paket": 1,
  "id_bahasa": 1,
  "metode_bayar": "Transfer BCA"
}
```
Response `201 Created`
```json
{
  "message": "Registrasi berhasil",
  "user": {
    "name": "Nadia Putri",
    "email": "nadia@linguedu.test",
    "role": "member",
    "updated_at": "2026-12-19T05:00:06.000000Z",
    "created_at": "2026-12-19T05:00:06.000000Z",
    "id": 3
  },
  "kursus": {
    "id_paket": 1,
    "id_bahasa": 1,
    "deskripsi": "Kursus Bahasa Inggris - Paket Basic",
    "updated_at": "2026-12-19T05:00:06.000000Z",
    "created_at": "2026-12-19T05:00:06.000000Z",
    "id_course": 1,
    "paket": {
      "id": 1,
      "nama_paket": "Basic",
      "desc": "8x modul video interaktif, latihan soal setiap bab, sertifikat A1–A2, akses 3 bulan",
      "harga": 150000,
      "created_at": null,
      "updated_at": null
    },
    "bahasa": {
      "id": 1,
      "nama_bahasa": "Bahasa Inggris",
      "desc": "Grammar kompleks, writing & speaking profesional.",
      "created_at": "2026-12-19T04:59:18.000000Z",
      "updated_at": "2026-12-19T04:59:18.000000Z"
    }
  },
  "registrasi": {
    "id_admin": 1,
    "id_member": 3,
    "id_course": 1,
    "tgl_trans": "2026-12-19T05:00:06.506508Z",
    "metode_bayar": "Transfer BCA",
    "total_byr": 150000,
    "bukti_byr": null,
    "progress": 0,
    "level": "Basic",
    "updated_at": "2026-12-19T05:00:06.000000Z",
    "created_at": "2026-12-19T05:00:06.000000Z",
    "id": 1
  }
}
```

Validation errors come back as `422`:

```http
POST /api/registrasi
Accept: application/json
Content-Type: application/json

{
  "name": "Nadia Putri",
  "email": "nadia@linguedu.test",
  "password": "x"
}
```
Response `422 Unprocessable Content`
```json
{
  "message": "The email has already been taken. (and 4 more errors)",
  "errors": {
    "email": [
      "The email has already been taken."
    ],
    "password": [
      "The password field must be at least 6 characters."
    ],
    "id_paket": [
      "The id paket field is required."
    ],
    "id_bahasa": [
      "The id bahasa field is required."
    ],
    "metode_bayar": [
      "The metode bayar field is required."
    ]
  }
}
```

### 2. Login before and after activation

```http
POST /api/login
Accept: application/json
Content-Type: application/json

{
  "email": "nadia@linguedu.test",
  "password": "rahasia123"
}
```
Response `403 Forbidden`
```json
{
  "message": "Akun Anda belum aktif. Silakan hubungi admin."
}
```

```http
POST /api/login
Accept: application/json
Content-Type: application/json

{
  "email": "nadia@linguedu.test",
  "password": "salah"
}
```
Response `401 Unauthorized`
```json
{
  "message": "Invalid credentials"
}
```

The admin activates the account:

```http
PATCH /api/admin/users/3/toggle-verify
Authorization: Bearer <admin token>
Accept: application/json
```
Response `200 OK`
```json
{
  "message": "Status verifikasi diubah",
  "user": {
    "id": 3,
    "name": "Nadia Putri",
    "email": "nadia@linguedu.test",
    "email_verified_at": "2026-12-19T05:00:07.000000Z",
    "role": "member",
    "created_at": "2026-12-19T05:00:06.000000Z",
    "updated_at": "2026-12-19T05:00:07.000000Z"
  }
}
```

```http
POST /api/login
Accept: application/json
Content-Type: application/json

{
  "email": "nadia@linguedu.test",
  "password": "rahasia123"
}
```
Response `200 OK`
```json
{
  "message": "Login success",
  "token": "1|4gOMXAlui0NHQo6QMkJ5XFKQu2fYDOY7VeNsQ9Fs8cefbaad",
  "user": {
    "id": 3,
    "name": "Nadia Putri",
    "email": "nadia@linguedu.test",
    "email_verified_at": "2026-12-19T05:00:07.000000Z",
    "role": "member",
    "created_at": "2026-12-19T05:00:06.000000Z",
    "updated_at": "2026-12-19T05:00:07.000000Z"
  }
}
```

### 3. Admin creates a lesson, its theory and its quiz

```http
POST /api/admin/materi
Authorization: Bearer <admin token>
Accept: application/json
Content-Type: application/json

{
  "id_paket": 1,
  "id_bahasa": 1,
  "level": 1,
  "judul": "Greetings and Introductions",
  "teks_teori": "Learn how to greet people and introduce yourself in formal and informal situations.",
  "url_video": "https://www.youtube.com/watch?v=hSTrP4Sx5yI"
}
```
Response `201 Created`
```json
{
  "message": "Materi created",
  "data": {
    "id_course": 1,
    "level": 1,
    "judul": "Greetings and Introductions",
    "url_video": "https://www.youtube.com/watch?v=hSTrP4Sx5yI",
    "teks_teori": "Learn how to greet people and introduce yourself in formal and informal situations.",
    "tipe": "campuran",
    "id_materi": 1,
    "video_url": null
  }
}
```

```http
POST /api/admin/teori
Authorization: Bearer <admin token>
Accept: application/json
Content-Type: application/json

{
  "id_materi": 1,
  "overview": "Greetings are the first words we use when we meet someone.",
  "kenapa_penting": "A good greeting builds a friendly first impression.",
  "konsep_dasar": "Formal: Good morning, How do you do? Informal: Hi, Hey, What's up?",
  "contoh_praktik": "A: Hi, I'm Nadia. Nice to meet you.\nB: Nice to meet you too, I'm Raka.",
  "ringkasan": "Match the greeting to the situation: formal at work, informal with friends."
}
```
Response `201 Created`
```json
{
  "message": "Teori disimpan",
  "data": {
    "id_materi": 1,
    "overview": "Greetings are the first words we use when we meet someone.",
    "kenapa_penting": "A good greeting builds a friendly first impression.",
    "konsep_dasar": "Formal: Good morning, How do you do? Informal: Hi, Hey, What's up?",
    "contoh_praktik": "A: Hi, I'm Nadia. Nice to meet you.\nB: Nice to meet you too, I'm Raka.",
    "ringkasan": "Match the greeting to the situation: formal at work, informal with friends.",
    "id": 1
  }
}
```

```http
POST /api/admin/kuis
Authorization: Bearer <admin token>
Accept: application/json
Content-Type: application/json

{
  "id_materi": 1,
  "soal": [
    {
      "pertanyaan": "Which greeting is the most formal?",
      "opsi_a": "Hey!",
      "opsi_b": "What's up?",
      "opsi_c": "Good morning, sir.",
      "opsi_d": "Yo!",
      "jawaban_bnr": "C"
    },
    {
      "pertanyaan": "Choose the correct reply to 'Nice to meet you.'",
      "opsi_a": "Nice to meet you too.",
      "opsi_b": "I am fine.",
      "opsi_c": "Goodbye.",
      "opsi_d": "Yes, please.",
      "jawaban_bnr": "A"
    }
  ]
}
```
Response `201 Created`
```json
{
  "message": "Kuis created",
  "data": {
    "id_materi": 1,
    "id_course": 1,
    "id_kuis": 1,
    "soals": [
      {
        "id_soal_kuis": 1,
        "id_kuis": 1,
        "pertanyaan": "Which greeting is the most formal?",
        "jawaban_bnr": "C",
        "opsi_a": "Hey!",
        "opsi_b": "What's up?",
        "opsi_c": "Good morning, sir.",
        "opsi_d": "Yo!"
      }
    ]
  }
}
```

### 4. Member opens the quiz

```http
GET /api/kuis/1-greetings-and-introductions
Authorization: Bearer <member token>
Accept: application/json
```
Response `200 OK`
```json
{
  "status": "success",
  "data": {
    "materi": {
      "id_materi": 1,
      "id_course": 1,
      "level": 1,
      "judul": "Greetings and Introductions",
      "tipe": "campuran",
      "url_video": "https://www.youtube.com/watch?v=hSTrP4Sx5yI",
      "teks_teori": "Learn how to greet people and introduce yourself in formal and informal situations.",
      "video_path": null,
      "video_url": null
    },
    "kuis_info": {
      "id_kuis": 1,
      "id_materi": 1,
      "id_course": 1
    },
    "soal": [
      {
        "id_soal_kuis": 1,
        "id_kuis": 1,
        "pertanyaan": "Which greeting is the most formal?",
        "opsi_a": "Hey!",
        "opsi_b": "What's up?",
        "opsi_c": "Good morning, sir.",
        "opsi_d": "Yo!"
      }
    ]
  }
}
```

The `soal` list is trimmed to the first question here.

### 5. Submit the quiz

A wrong answer on one of two questions scores 50 and does not pass (pass mark 60):

```http
POST /api/kuis/2/submit
Authorization: Bearer <member token>
Accept: application/json
Content-Type: application/json

{
  "answers": [
    {
      "id_soal_kuis": 3,
      "jawaban": "B"
    },
    {
      "id_soal_kuis": 4,
      "jawaban": "A"
    }
  ]
}
```
Response `201 Created`
```json
{
  "message": "Hasil tes disimpan",
  "data": {
    "hasil": {
      "id_kuis": 2,
      "id_member": 3,
      "id_admin": null,
      "id_course": 1,
      "skor": 50,
      "tanggal": "2026-12-19",
      "desc": "Tidak lulus",
      "updated_at": "2026-12-19T05:00:09.000000Z",
      "created_at": "2026-12-19T05:00:09.000000Z",
      "id_hasil": 2
    },
    "benar": 1,
    "total": 2,
    "skor": 50,
    "status": "Tidak lulus"
  }
}
```

```http
POST /api/kuis/2/submit
Authorization: Bearer <member token>
Accept: application/json
Content-Type: application/json

{
  "answers": [
    {
      "id_soal_kuis": 3,
      "jawaban": "C"
    },
    {
      "id_soal_kuis": 4,
      "jawaban": "A"
    }
  ]
}
```
Response `201 Created`
```json
{
  "message": "Hasil tes disimpan",
  "data": {
    "hasil": {
      "id_kuis": 2,
      "id_member": 3,
      "id_admin": null,
      "id_course": 1,
      "skor": 100,
      "tanggal": "2026-12-19",
      "desc": "Lulus",
      "updated_at": "2026-12-19T05:00:09.000000Z",
      "created_at": "2026-12-19T05:00:09.000000Z",
      "id_hasil": 3
    },
    "benar": 2,
    "total": 2,
    "skor": 100,
    "status": "Lulus"
  }
}
```

### 6. Lesson list with progress

```http
GET /api/member/materi-list
Authorization: Bearer <member token>
Accept: application/json
```
Response `200 OK`
```json
{
  "data": [
    {
      "id_materi": 1,
      "judul": "Greetings and Introductions",
      "level": 1,
      "url_video": "https://www.youtube.com/watch?v=hSTrP4Sx5yI",
      "video_url": null,
      "progress": 100,
      "is_unlocked": true,
      "slug": "1-greetings-and-introductions"
    },
    {
      "id_materi": 2,
      "judul": "Simple Present Tense",
      "level": 1,
      "url_video": "https://www.youtube.com/watch?v=9HtyQ8Jr2qA",
      "video_url": null,
      "progress": 100,
      "is_unlocked": true,
      "slug": "2-simple-present-tense"
    },
    {
      "id_materi": 3,
      "judul": "Past Tense Stories",
      "level": 2,
      "url_video": "https://www.youtube.com/watch?v=PqE6gF3sTeE",
      "video_url": null,
      "progress": 0,
      "is_unlocked": true,
      "slug": "3-past-tense-stories"
    }
  ]
}
```

Trimmed to the first three lessons.

### 7. Unlock the next level

```http
POST /api/member/level-up
Authorization: Bearer <member token>
Accept: application/json
Content-Type: application/json

{
  "current_level": 1
}
```
Response `200 OK`
```json
{
  "message": "Selamat! Level 2 berhasil dibuka!",
  "new_level": 2
}
```

```http
POST /api/member/level-up
Authorization: Bearer <member token>
Accept: application/json
Content-Type: application/json

{
  "current_level": 2
}
```
Response `403 Forbidden`
```json
{
  "message": "Eits, selesaikan semua materi & kuis dulu ya!"
}
```

### 8. Certification exam

```http
POST /api/sertifikasi/1/submit
Authorization: Bearer <member token>
Accept: application/json
Content-Type: application/json

{
  "answers": [
    {
      "id_soal": 1,
      "jawaban": "B"
    },
    {
      "id_soal": 2,
      "jawaban": "C"
    },
    {
      "id_soal": 3,
      "jawaban": "C"
    }
  ]
}
```
Response `201 Created`
```json
{
  "message": "Hasil ujian sertifikasi disimpan.",
  "data": {
    "id_hasil": 1,
    "skor": 100,
    "status": "Lulus",
    "kkm": 70,
    "benar": 3,
    "total": 3
  }
}
```

```http
POST /api/sertifikasi/1/submit
Authorization: Bearer <member token>
Accept: application/json
Content-Type: application/json

{
  "answers": [
    {
      "id_soal": 1,
      "jawaban": "A"
    }
  ]
}
```
Response `422 Unprocessable Content`
```json
{
  "message": "Ujian sertifikasi hanya bisa diikuti sekali.",
  "data": {
    "skor": 100,
    "status": "Lulus",
    "kkm": 70,
    "already_taken": true
  }
}
```

### 9. Admin dashboard summary

```http
GET /api/admin/dashboard/summary
Authorization: Bearer <admin token>
Accept: application/json
```
Response `200 OK`
```json
{
  "pending_verifications": 5,
  "total_members": 6,
  "new_members_this_week": 6,
  "paket": {
    "labels": [
      "Intermediate",
      "Basic",
      "Advanced + Sertifikasi"
    ],
    "data": [
      2,
      2,
      1
    ]
  },
  "bahasa": {
    "labels": [
      "Bahasa Inggris",
      "Bahasa Korea",
      "Bahasa Jepang"
    ],
    "data": [
      3,
      1,
      1
    ]
  },
  "kursus": {
    "labels": [
      "Bahasa Inggris - Basic",
      "Bahasa Inggris - Intermediate",
      "Bahasa Korea - Advanced + Sertifikasi",
      "Bahasa Jepang - Intermediate"
    ],
    "data": [
      2,
      1,
      1,
      1
    ]
  }
}
```

## Testing

### Postman / Newman

[`docs/postman/LinguEdu.postman_collection.json`](docs/postman/LinguEdu.postman_collection.json) walks through the
whole flow with assertions: registration, duplicate registration (422), login before activation (403), wrong password
(401), admin endpoints without a token (401) and with a member token (403), activation, login, lesson, theory, quiz, a failed and a passed attempt, progress, level unlock, certification
test and questions, exam submission, second attempt (422), dashboard and user list.

Each run registers a new member (`member<timestamp>@linguedu.test`), so it can be repeated on the same database.

```bash
php artisan serve --port=8000          # in another terminal
npx newman run docs/postman/LinguEdu.postman_collection.json
```

Result on a fresh database (`migrate:fresh --seed`). This run used MySQL 8.4 with two PostgreSQL-only migrations adapted:

```text
│              iterations │                 1 │                 0 │
│                requests │                30 │                 0 │
│            test-scripts │                30 │                 0 │
│      prerequest-scripts │                 3 │                 0 │
│              assertions │                48 │                 0 │
```

### PHPUnit

`php artisan test`: 9 passed. They check that every admin endpoint rejects guests and members, that member endpoints need a
token, and that quizzes and exams hide the answer key and save results for the token owner.

### Screenshots of the front end

The redesigned front end running against this API on a local MySQL 8.4 database with demo data.

| Admin dashboard (`/api/admin/dashboard/summary`) | Member lessons (`/api/member/materi-list`) |
|---|---|
| <img src="docs/screenshots/admin-dashboard.png" alt="Admin dashboard with members waiting for activation, total members, and charts per package, language and course." width="100%"> | <img src="docs/screenshots/member-materi.png" alt="Member lesson page with Level 1 lessons at 100 percent progress and the Level 2 tab unlocked." width="100%"> |

More screens are in the [front-end README](https://github.com/claraanjelitakd/linguedu-frontend#screenshots).

## Known issues

Found while running and testing the code for this documentation. These are still open; the missing login checks and the exposed answer keys have been fixed.

| Area | Issue |
|---|---|
| Certification | `POST /api/sertifikasi/{kode_tes}/submit` does not check that the member finished Level 3 or belongs to that course; only the front end does. |
| Broken route | `PUT /api/admin/sertifikasi/tes/{kode_tes}` returns 500: `UjiSertifikasiController::update()` does not exist. |
| Broken route | `GET /api/admin/profile` returns 500: `ProfileController::show()` does not exist (the second route definition overrides the working closure). `PUT /api/admin/profile` reads `session('user')`, which an API request does not have. |
| Broken route | `DELETE /api/admin/template-sertifikat/{id}` returns 500: `TemplateSertifikatController::destroy()` does not exist. |
| Data | `DELETE /api/admin/kuis/{id}` deletes the questions first and then fails with a foreign-key error (500) if the quiz already has results, leaving a quiz with no questions. Deleting a lesson with a quiz fails the same way. |
| Seeders | `KursusSeeder` and `MateriSeeder` skip every row (they look up names that do not match the seeded packages); the soal and hasil seeders are commented out. |
| Seeders | The seeded member account has no `email_verified_at`, so it cannot log in until activated. |
| Setup | `composer.lock` pins `lcobucci/clock` 2.3 (PHP 8.1 to 8.2 only); on PHP 8.3+ use `--ignore-platform-req=php` or run `composer update`. |
| Setup | No `.env.example` was committed; one is added with this documentation. |
| Routes | `GET /api/admin/kursus` is defined twice; the second definition (`KursusController@index`) wins. |

## Development process (Agile)

The project was run with Agile in short sprints, from mid November to mid December 2025. Each sprint shipped the
API endpoints and the matching screens together, tested by hand in the browser and with Postman.

The table is **reconstructed from the commit history** of the original repositories
([FE_LinguEdu](https://github.com/Adhioffc/FE_LinguEdu), [Server_LinguEdu](https://github.com/Adhioffc/Server_LinguEdu)):
the dates are commit dates and the items are what those commits delivered, grouped into one-week sprints.

| Sprint | Dates | Sprint goal | Delivered | By |
|---|---|---|---|---|
| 1 | 17 to 23 Nov 2025 | Foundation | Laravel front-end and API projects, database schema (users, packages, languages, courses, lessons, quizzes, results, certification), repositories | Clara |
| 2 | 24 to 30 Nov 2025 | Accounts and master data | Course registration with payment proof, login by role, user management with activation status and transaction total, payment-proof review, package and language CRUD | Clara |
| 3 | 1 to 7 Dec 2025 | Learning content | Lesson CRUD per package, language and level with video links; quizzes with A to D questions and grading; admin dashboard with charts and pending-activation notice; certification questions and certificate template; theory and quiz page styling | Clara, with styling by Dex |
| 4 | 8 to 15 Dec 2025 | Learning flow and certification | Level lock and unlock with lesson progress (Dex); structured theory CRUD, video upload (MP4), certification exam and results, certificate page with PDF download, progress report, final UI polish (Clara) | Clara, Dex |

```mermaid
gantt
    title LinguEdu sprints (reconstructed from commits)
    dateFormat YYYY-MM-DD
    axisFormat %d %b
    section Sprints
    Sprint 1 Foundation                 :s1, 2025-11-17, 7d
    Sprint 2 Accounts and master data   :s2, 2025-11-24, 7d
    Sprint 3 Learning content           :s3, 2025-12-01, 7d
    Sprint 4 Learning flow and certification :s4, 2025-12-08, 8d
```

## Project structure

```text
app/
  Http/Controllers/
    AuthController.php              registration, login, packages and languages for the sign-up form
    UserController.php              admin user management and activation
    PaketController.php             package CRUD
    BahasaController.php            language CRUD
    KursusController.php            course list
    MateriController.php            lesson CRUD, video upload, member lesson list, level-up
    TeoriController.php             structured theory per lesson
    KuisController.php              quizzes and questions
    HasilTesController.php          quiz grading and progress update
    UjiSertifikasiController.php    certification test per course
    SoalSertifikasiController.php   certification questions
    HasilSertifikasiController.php  member exam questions, grading, results
    TemplateSertifikatController.php certificate template per course
    AdminDashboardController.php    dashboard summary
  Models/                           Eloquent models for every table above
database/
  migrations/                       32 migrations (Nov to Dec 2025)
  seeders/                          users, languages, packages and sample content
routes/
  api.php                           all API routes
docs/
  api-demo.png                      request and response preview
  postman/                          Postman collection
  screenshots/                      screens from a local run
  diagrams/                         C4 and use case diagrams (SVG)
```

## Team and my role

LinguEdu was a three-person software engineering (Rekayasa Perangkat Lunak) course project, November to December 2025.
The original repositories are [Adhioffc/FE_LinguEdu](https://github.com/Adhioffc/FE_LinguEdu) and
[Adhioffc/Server_LinguEdu](https://github.com/Adhioffc/Server_LinguEdu); this repository is my copy of the server.
A later merged, deploy-ready version is kept at [Stylenecy/SI_LinguEdu](https://github.com/Stylenecy/SI_LinguEdu).

**I was the lead developer and built most of the system, front end and back end.** I set up both projects on
18 Nov 2025 and wrote 29 of the 36 front-end commits and 19 of the 22 server commits (merge commits excluded):

- registration with payment proof, login by role and the member activation rule
- user management with activation status, payment proof and transaction total
- package, language and lesson management, including YouTube links and MP4 upload
- structured theory per lesson
- quizzes and server-side grading
- certification tests, the exam, results, certificate templates and the certificate page with PDF download
- the admin dashboard with charts and notifications, and the member progress report
- every admin page in the front end, and the member video, theory, exam and certificate pages

| Member | GitHub | Contribution (from the commit history) |
|---|---|---|
| Clara Angelita | [@claraanjelitakd](https://github.com/claraanjelitakd) | Lead developer, full stack: everything listed above |
| Dex | [@Stylenecy](https://github.com/Stylenecy) | Joined in the last sprint: level lock and unlock, lesson progress tracking, and styling of the member lesson, theory and quiz pages (7 commits, 2 to 8 Dec); later made the merged deploy version |
| Adhi | [@adhioffc](https://github.com/adhioffc) | Hosted the original repositories; profile pages and member layout in one commit (8 Dec) |
