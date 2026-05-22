# CondoLense

> *"We mourn bad leads so you don't have to."*

An AI-powered lead finder for real estate agents in Metro Manila. CondoLense scans buyer signals, classifies them with Claude AI, scores leads 0–100, and drafts personalized outreach messages in Filipino, Taglish, or English — all in one inbox.

---

## Requirements

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (Windows/Mac/Linux)
- An [Anthropic API key](https://console.anthropic.com/) (for Claude AI features)
- Git

---

## Judge Setup (5 minutes)

### 1. Clone the repository

```bash
git clone <repo-url> condolense
cd condolense
```

### 2. Configure environment

```bash
cp .env.example .env
```

Open `.env` and fill in your Anthropic API key:

```env
ANTHROPIC_API_KEY=sk-ant-your-key-here
```

> All other values are pre-configured for Docker. No database setup needed.

### 3. Start the application

```bash
docker compose up -d
```

This starts three containers:
- **Laravel app** → `http://localhost:8000`
- **MySQL 8.0** → port 3306
- **phpMyAdmin** → `http://localhost:8080`

First run takes ~5 minutes to build the PHP image. Subsequent starts are instant.

### 4. Run migrations and seed demo data

```bash
docker compose exec laravel.test php artisan migrate --seed
```

### 5. Open the app

Visit **http://localhost:8000** in your browser.

Click **"Try Demo"** — no account or Facebook login required.

---

## Demo Mode Walkthrough

1. Click **"Try Demo"** on the landing page
2. CondoLense loads 40 synthetic Metro Manila Facebook-style posts
3. Claude Haiku classifies each post in real time: `buyer / seller / noise`
4. Open the **Lead Inbox** — leads are ranked by AI score (highest first)
5. Click any lead card to expand — see budget (PHP), location, unit type, urgency
6. Click **"Draft Message"** — Claude Sonnet writes a personalized outreach in the buyer's language
7. Copy the message with one click

---

## AI Features

| Feature | Model | Purpose |
|---|---|---|
| Lead Classification | Claude Haiku (`claude-haiku-4-5-20251001`) | Classifies buyer/seller/noise, extracts budget, location, unit type, urgency |
| Outreach Drafting | Claude Sonnet (`claude-sonnet-4-6`) | Writes a personalized first message matching buyer's language |
| Buyer Profile | Claude Haiku | Generates a 2-sentence human-readable summary per lead |

---

## Scoring System

| Signal | Points |
|---|---|
| Budget explicitly mentioned (e.g. ₱4.5M) | +30 |
| Named Metro Manila location (BGC, Makati, etc.) | +25 |
| Urgency / timeline stated (ASAP, this month) | +20 |
| Unit type specified (1BR, 2BR, studio) | +15 |
| Contact readiness (PM me, DM, tawagan) | +10 |

Only leads scoring **≥ 50** appear in the inbox by default.

---

## Tech Stack

| Layer | Technology | Version |
|---|---|---|
| Language | PHP | 8.4 |
| Framework | Laravel | 12.x |
| UI Components | Livewire | 4.x |
| CSS | Tailwind CSS | 4.x |
| Database | MySQL | 8.0 |
| AI — Classification | Claude Haiku | claude-haiku-4-5-20251001 |
| AI — Drafting | Claude Sonnet | claude-sonnet-4-6 |
| Containers | Docker / Laravel Sail | — |

---

## Useful Commands

```bash
# Stop containers
docker compose down

# View logs
docker compose logs -f laravel.test

# Run artisan commands
docker compose exec laravel.test php artisan <command>

# Fresh database with demo data
docker compose exec laravel.test php artisan migrate:fresh --seed

# Access phpMyAdmin
open http://localhost:8080
# Username: condolense / Password: password
```

---

## Project Structure

```
app/
├── Actions/
│   ├── ClassifyPostAction.php    # Claude Haiku classification
│   └── DraftOutreachAction.php   # Claude Sonnet outreach drafting
├── Livewire/
│   ├── LeadInbox.php             # Filterable lead list
│   └── LeadCard.php              # Individual lead + draft button
├── Models/
│   ├── Post.php                  # Raw buyer signal
│   └── Lead.php                  # Classified and scored lead
└── Services/
    └── AnthropicService.php      # Claude API wrapper
database/
├── migrations/                   # All table schemas
└── seeders/
    └── DemoPostsSeeder.php       # 40 synthetic Metro Manila posts
```

---

*Built with Anthropic Claude · Laravel 12 · Livewire 4 · Docker*
*Metro Manila, Philippines — 2026*
