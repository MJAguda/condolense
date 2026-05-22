# CondoLense

> *"We mourn bad leads so you don't have to."*

An AI-powered condo buyer lead finder for real estate agents in Metro Manila. CondoLense scans social media posts, classifies buyer signals with Gemini AI, scores leads 0–100, and drafts personalized outreach messages in Filipino/Taglish/English — all in one inbox.

---

## Quick Start for Judges

### Requirements

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) — running before you begin
- [Google Gemini API key](https://aistudio.google.com/) — free, no credit card required
- Git

---

### Step 1 — Clone

```bash
git clone <repo-url> condolense
cd condolense
```

### Step 2 — Configure environment

```bash
cp .env.example .env
```

Open `.env` and add your Gemini API key (get one free at [aistudio.google.com](https://aistudio.google.com/)):

```env
GEMINI_API_KEY=your-key-here
```

No other changes needed — the database, ports, and credentials are pre-configured for Docker.

### Step 3 — Start the application

```bash
docker compose up -d
```

This builds and starts three containers:

| Container | URL | Notes |
|---|---|---|
| Laravel app (PHP 8.4) | http://localhost:8000 | Main app |
| MySQL 8.0 | port 3306 | Database |
| phpMyAdmin | http://localhost:8080 | DB UI (user: `condolense` / pass: `password`) |

> **First run** takes 3–5 minutes to build the PHP image. Subsequent starts are instant.

### Step 4 — Run migrations and seed demo data

Wait for containers to be healthy, then:

```bash
docker compose exec laravel.test php artisan migrate --seed
```

This creates all tables and loads 40 pre-classified Metro Manila buyer posts.

### Step 5 — Open the app

Visit **[http://localhost:8000](http://localhost:8000)**

---

## What to Try

### Demo Inbox — `http://localhost:8000/demo`

- Browse 40 synthetic Metro Manila social media posts, pre-classified by Gemini AI
- Filter by signal: **Buyers / Sellers / Noise / All**
- Filter by minimum AI score (40+, 60+, 80+)
- Sort by score or most recent
- Each lead card shows: buyer profile, budget range (₱), location tags, unit type, urgency level, and AI score 0–100

### Draft Outreach — click "Draft Outreach" on any buyer lead

- Gemini 1.5 Flash writes a personalized first message in Filipino/Taglish/English
- References the buyer's actual post details (location, budget, unit type)
- One-click copy to clipboard
- Click "Redraft" to get a new version

### Submit a Post — `http://localhost:8000/submit`

- Paste any real or synthetic social media post
- Gemini 1.5 Flash classifies it and adds it to the inbox

---

## AI Features

| Feature | Model | What it does |
|---|---|---|
| Classification | Gemini 1.5 Flash | Detects buyer/seller/noise signal, extracts budget, locations, unit type, urgency, and score 0–100 |
| Buyer Profile | Gemini 1.5 Flash | Writes a 1-paragraph summary of the buyer's needs |
| Outreach Drafting | Gemini 1.5 Flash | Drafts a personalized message in the buyer's language |

---

## Tech Stack

| Layer | Technology | Version |
|---|---|---|
| Language | PHP | 8.4 |
| Framework | Laravel | 12.x |
| Reactive UI | Livewire (Volt) | 4.x |
| CSS | Tailwind CSS | 4.x |
| Database | MySQL | 8.0 |
| AI | Gemini 1.5 Flash | Google AI Studio (free) |
| Containers | Docker / Laravel Sail | — |

---

## Useful Commands

```bash
# Stop everything
docker compose down

# Stream app logs
docker compose logs -f laravel.test

# Run any artisan command inside Docker
docker compose exec laravel.test php artisan <command>

# Reset database and re-seed demo data
docker compose exec laravel.test php artisan migrate:fresh --seed

# Open a shell inside the container
docker compose exec laravel.test bash
```

---

## Project Structure

```
app/
├── Actions/
│   ├── ClassifyPostAction.php       # Gemini: classify a post
│   ├── DraftOutreachAction.php      # Gemini: draft outreach
│   └── PullRedditPostsAction.php    # Fetch + store Reddit posts
├── Http/Controllers/
│   ├── DemoController.php           # /demo page
│   ├── SubmitPostController.php     # /submit form handler
│   └── LeadController.php           # draft + status API
├── Models/
│   ├── Post.php                     # Raw social post
│   └── Lead.php                     # Classified buyer lead
└── Services/
    ├── GeminiService.php            # Gemini API wrapper
    └── RedditService.php            # Reddit public JSON fetcher
database/
├── migrations/                      # Table schemas
└── seeders/
    └── DemoPostsSeeder.php          # 40 synthetic Metro Manila posts
resources/views/
├── components/
│   ├── ⚡lead-inbox.blade.php       # Livewire: filterable lead list
│   └── ⚡lead-card.blade.php        # Livewire: individual lead + draft
├── demo.blade.php                   # Lead inbox page
├── submit.blade.php                 # Post submission form
└── welcome.blade.php                # Landing page
```

---

*Built for the Laravel Hackathon · Metro Manila, Philippines · 2026*
