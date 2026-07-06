# CondoLense

> *"We mourn bad leads so you don't have to."*

[![CI](https://github.com/MJAguda/condolense/actions/workflows/ci.yml/badge.svg)](https://github.com/MJAguda/condolense/actions/workflows/ci.yml)
[![PHP](https://img.shields.io/badge/PHP-8.4-777BB4?logo=php&logoColor=white)](https://www.php.net/)
[![Laravel](https://img.shields.io/badge/Laravel-12.x-FF2D20?logo=laravel&logoColor=white)](https://laravel.com/)
[![Livewire](https://img.shields.io/badge/Livewire-4.x-4E56A6?logo=livewire&logoColor=white)](https://livewire.laravel.com/)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4.x-06B6D4?logo=tailwindcss&logoColor=white)](https://tailwindcss.com/)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)

An AI-powered condo buyer lead finder for real estate agents in Metro Manila. CondoLense scans social media posts from Reddit, Telegram, and Facebook, classifies buyer signals with Groq AI, scores leads 0–100, and drafts personalized outreach messages in the buyer's own language — all in one inbox.

---

## Table of Contents

- [Stack](#stack)
- [Features](#features)
- [Local Development](#local-development)
- [Key Commands](#key-commands)
- [Environment Variables](#environment-variables)
- [Production Deployment (EC2)](#production-deployment-ec2)

---

## Features

- 🔍 **Multi-platform capture** — pulls buyer posts from Reddit, Telegram, and Facebook Pages
- 🤖 **AI classification** — Groq (`llama-3.3-70b-versatile`) scores buyer intent 0–100 and extracts budget/location signals
- ✍️ **Personalized outreach** — drafts messages that mirror the agent's own tone, in the buyer's language
- 🏢 **Unit matching** — matches classified leads against an agent's own project/unit inventory
- 💬 **Messenger auto-reply** — answers buyer questions using unit contract context
- 📊 **Sales tracking** — TCP, commission, and incentive tracking once a lead converts

---

## Stack

| Layer | Technology | Version |
|---|---|---|
| Language | PHP | 8.4 |
| Framework | Laravel | 12.x |
| Reactive UI | Livewire | 4.x |
| CSS | Tailwind CSS | 4.x |
| Database | MySQL | 8.0 |
| AI | Groq (`llama-3.3-70b-versatile`) | — |
| Containers | Docker / Laravel Sail | — |

---

## Local Development

### Requirements

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) — running before you begin
- [Groq API key](https://console.groq.com/) — free tier available

### Step 1 — Clone and configure

```bash
git clone <repo-url> condolense
cd condolense
cp .env.example .env
```

Open `.env` and set your Groq API key:

```env
GROQ_API_KEY=your-key-here
```

### Step 2 — Start the application

```bash
docker compose up -d
```

| Container | URL | Notes |
|---|---|---|
| Laravel app | http://localhost:8000 | Main app |
| MySQL 8.0 | port 3306 | Database |
| phpMyAdmin | http://localhost:8080 | user: `condolense` / pass: `password` |

### Step 3 — Migrate and seed

```bash
docker compose exec laravel.test php artisan migrate --seed
```

### Step 4 — Open the app

Visit **[http://localhost:8000](http://localhost:8000)**

---

## Key Commands

```bash
# Pull leads from all platforms
docker compose exec laravel.test php artisan postdata:refresh

# Reddit only, skip AI classification
docker compose exec laravel.test php artisan postdata:pull:reddit --no-classify

# Run PHP (Pest) tests
docker compose exec laravel.test php artisan test --compact

# Run Playwright E2E tests (requires php8.4-sqlite3 on the host)
npm run test:e2e

# Playwright interactive UI mode
npm run test:e2e:ui

# Debug a single E2E test
npm run test:e2e:debug -- tests/e2e/lead-inbox.spec.ts

# Stream app logs
docker compose logs -f laravel.test

# Open a shell inside the container
docker compose exec laravel.test bash

# Reset database
docker compose exec laravel.test php artisan migrate:fresh --seed
```

---

## Environment Variables

| Variable | Required | Description |
|---|---|---|
| `GROQ_API_KEY` | Yes | Groq API key for all AI features |
| `REDDIT_CLIENT_ID` / `SECRET` | Yes | Reddit OAuth (agent Connect button) |
| `TELEGRAM_BOT_TOKEN` / `USERNAME` | Yes | Telegram Login Widget |
| `FACEBOOK_APP_ID` / `SECRET` | Yes | Facebook page pulling |
| `POSTIMPORTER_SCHEDULE_CRON` | No | Cron schedule for auto-pulls (default: `0 */6 * * *`) |

---

## Production Deployment (EC2)

### SSH Access

```bash
ssh -i ~/.ssh/condolense.pem ubuntu@18.138.255.182
/var/www/condolense
```

> Key must have restricted permissions: `chmod 400 ~/.ssh/condolense.pem`

### Scheduler Setup

Add a single cron entry — Laravel handles the rest:

```bash
crontab -e
```

```
* * * * * cd /var/www/condolense && php artisan schedule:run >> /dev/null 2>&1
```

### Schedule Frequency

Set `POSTIMPORTER_SCHEDULE_CRON` in the production `.env`. Examples:

```env
POSTIMPORTER_SCHEDULE_CRON="0 0 * * *"      # once a day at midnight UTC (8 AM Manila)
POSTIMPORTER_SCHEDULE_CRON="0 */6 * * *"    # every 6 hours (default)
POSTIMPORTER_SCHEDULE_CRON="0 */12 * * *"   # twice a day
```

After editing `.env`, clear the config cache:

```bash
php artisan config:clear
php artisan schedule:list   # verify the new cron expression
```

### Deployment Checklist

- [ ] `.env` configured with all required keys
- [ ] `php artisan migrate --force` run
- [ ] `php artisan config:cache` run
- [ ] `php artisan route:cache` run
- [ ] `npm run build` assets compiled
- [ ] Scheduler cron entry added (`crontab -e`)

---

*Built for Metro Manila real estate agents · Philippines · 2026*
