# CondoLense

> *"We mourn bad leads so you don't have to."*

An AI-powered condo buyer lead finder for real estate agents in Metro Manila. CondoLense scans social media posts from Reddit, Telegram, and Facebook, classifies buyer signals with Groq AI, scores leads 0–100, and drafts personalized outreach messages in the buyer's own language — all in one inbox.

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
