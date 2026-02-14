# AI Resume Builder SaaS

A Laravel 11 powered AI Resume Builder with Vue.js (Inertia), Tailwind CSS, and Docker.

---

## Prerequisites

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) installed and running

---

## Quick Start

### 1. Build and Start Containers

```bash
docker-compose up -d --build
```

This starts 4 services:

| Service   | Port   | Purpose                |
|-----------|--------|------------------------|
| `app`     | `8000` | Laravel + PHP 8.3      |
| `mysql`   | `3306` | MySQL 8.0 Database     |
| `redis`   | `6379` | Cache & Queue          |
| `mailpit` | `8025` | Local Email Testing UI |

### 2. Run the Setup Script

```bash
docker-compose exec app bash setup.sh
```

This will automatically:
- Install Laravel 11
- Configure `.env` for Docker services
- Install Laravel Breeze with **Vue.js (Inertia)** + **Tailwind CSS**
- Install NPM dependencies
- Generate application key
- Run all database migrations

### 3. Start Development Servers

Open **two terminals** and run:

```bash
# Terminal 1 — Laravel backend
docker-compose exec app php artisan serve --host=0.0.0.0

# Terminal 2 — Vite frontend (HMR)
docker-compose exec app npm run dev -- --host 0.0.0.0
```

### 4. Open the App

🌐 **App:** [http://localhost:8000](http://localhost:8000)  
📧 **Mailpit:** [http://localhost:8025](http://localhost:8025)

---

## Project Architecture

```
app/
├── Http/Controllers/
│   └── ResumeController.php      # CRUD: index, create, store, edit, update, destroy
├── Models/
│   ├── User.php                   # hasMany → Resume
│   ├── Resume.php                 # belongsTo → User, hasMany → Exp/Edu/Skills
│   ├── ResumeExperience.php       # belongsTo → Resume
│   ├── ResumeEducation.php        # belongsTo → Resume
│   └── ResumeSkill.php            # belongsTo → Resume
database/
├── migrations/
│   ├── 2026_02_14_150001_create_resumes_table.php
│   ├── 2026_02_14_150002_create_resume_experiences_table.php
│   ├── 2026_02_14_150003_create_resume_educations_table.php
│   └── 2026_02_14_150004_create_resume_skills_table.php
routes/
└── resume.php                     # Resource routes (auth + verified)
```

### Entity Relationships

```
User (1) ──→ (∞) Resume
Resume (1) ──→ (∞) ResumeExperience
Resume (1) ──→ (∞) ResumeEducation
Resume (1) ──→ (∞) ResumeSkill
```

### Route List

| Method   | URI                    | Action  |
|----------|------------------------|---------|
| GET      | `/resumes`             | index   |
| GET      | `/resumes/create`      | create  |
| POST     | `/resumes`             | store   |
| GET      | `/resumes/{resume}/edit` | edit  |
| PUT      | `/resumes/{resume}`    | update  |
| DELETE   | `/resumes/{resume}`    | destroy |

---

## Useful Commands

```bash
# Enter the app container
docker-compose exec app bash

# Run migrations
docker-compose exec app php artisan migrate

# Rollback migrations
docker-compose exec app php artisan migrate:rollback

# Clear all caches
docker-compose exec app php artisan optimize:clear

# List all routes
docker-compose exec app php artisan route:list

# Stop all containers
docker-compose down

# Stop and remove volumes (reset database)
docker-compose down -v
```

---

## Database Credentials

| Key      | Value         |
|----------|---------------|
| Host     | `mysql`       |
| Port     | `3306`        |
| Database | `resume_saas` |
| Username | `resume_user` |
| Password | `secret`      |

---

## License

This project is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
