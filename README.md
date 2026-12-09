# SiteWatch

**Website uptime, response time, SSL and DNS monitoring — a Laravel API with a React dashboard.**

SiteWatch checks a list of websites on a schedule, records every result, opens an incident and emails you the moment a site goes down, and emails again when it recovers. The dashboard shows uptime, response-time history, SSL certificate expiry and DNS records for each site.

**▶ [Open SiteWatch](https://mokinho.github.io/sitewatch/)** — create a free account with any email (up to 5 sites), or click **Try the demo** to explore with sample data, no sign-up.

![SiteWatch dashboard](docs/dashboard.png)

| Site detail | Mobile |
| --- | --- |
| ![Site detail](docs/site-detail.png) | ![Mobile](docs/mobile.png) |

---

## Why I built it

I look after 40+ production websites. Most outages I've dealt with — an expired certificate, a DNS change gone wrong, a host that quietly stopped answering — would have been caught minutes after they started by a tool like this. SiteWatch is that tool, built end to end: API, background jobs, scheduler, alerts, dashboard, tests and CI.

## Features

- **Scheduled checks** — each site has its own interval (1, 5, 15, 30 or 60 minutes); a scheduler queues only the sites that are due.
- **Uptime & response time** — every check is stored; the dashboard shows 24-hour uptime, average response time and a response-time chart with outages highlighted.
- **Incidents & email alerts** — a failed check opens an incident and emails the owner once; recovery closes it and sends a recovery email. No repeat alerts while a site stays down.
- **SSL expiry** — the certificate is read directly over TLS twice a day; certificates expiring within 14 days are flagged.
- **DNS lookup** — A, AAAA, CNAME, MX and NS records per site, cached for 10 minutes.
- **Check now** — run a check on demand (rate-limited).
- **Multi-user** — token authentication with Laravel Sanctum; users only ever see their own sites (enforced by a policy and covered by tests).
- **Housekeeping** — check results older than 30 days are pruned automatically.

## Architecture

```mermaid
flowchart LR
    subgraph Browser
        UI[React dashboard<br/>Vite + TypeScript + Recharts]
    end

    subgraph Laravel API
        API[REST API<br/>Sanctum tokens · Policies · Form Requests]
        SCH[Scheduler<br/>sites:check every minute]
        Q[(Queue)]
        JOB[CheckSite job]
        DB[(MySQL / SQLite)]
        MAIL[Mail notifications]
    end

    UI -- JSON over HTTPS --> API
    API --> DB
    SCH -- due sites --> Q --> JOB
    JOB -- HTTP request --> SITES[(Monitored websites)]
    JOB -- TLS handshake --> SITES
    JOB --> DB
    JOB -- down / recovered --> MAIL
```

| Layer | Tech |
| --- | --- |
| API | Laravel 13, PHP 8.3, Laravel Sanctum, Eloquent, queued jobs, task scheduler, notifications |
| Database | SQLite for local/dev, MySQL or PostgreSQL in production (driver-aware queries) |
| Dashboard | React 19, TypeScript, React Router, Recharts, Vite |
| Tests | PHPUnit feature tests (HTTP faked, SSL/DNS behind interfaces), Vitest + Testing Library |
| CI/CD | GitHub Actions — Pint code style, API tests, dashboard tests and build; demo deployed to GitHub Pages |

### Project layout

```
backend/                     Laravel API
  app/Jobs/CheckSite.php       one check: HTTP → record → incident/alert → SSL refresh
  app/Console/Commands/        sites:check — queues the sites that are due
  app/Services/                HttpChecker, SSL inspector, DNS resolver (behind interfaces)
  app/Http/Controllers/Api/    auth, sites, history (checks/incidents/DNS), summary
  app/Policies/SitePolicy.php  users can only touch their own sites
  tests/Feature/               API, job and scheduler tests
frontend/                    React dashboard
  src/api/http.ts              typed client for the Laravel API
  src/api/demo.ts              in-browser stand-in used by the public demo
  src/pages/                   login, dashboard, site detail
```

## API

All endpoints are under `/api` and return JSON. Everything except `register` and `login` needs a `Bearer` token.

| Method | Endpoint | Description |
| --- | --- | --- |
| `POST` | `/register` · `/login` | Get an API token |
| `POST` | `/logout` | Revoke the current token |
| `GET` | `/me` | Current user |
| `GET` | `/summary` | Totals: sites up/down/paused, 24 h uptime, average response, SSL expiring |
| `GET` `POST` | `/sites` | List sites (with 24 h stats) · add a site |
| `GET` `PATCH` `DELETE` | `/sites/{id}` | View · update · remove a site |
| `POST` | `/sites/{id}/check` | Run a check now |
| `GET` | `/sites/{id}/checks?hours=24` | Check history |
| `GET` | `/sites/{id}/incidents` | Incident history |
| `GET` | `/sites/{id}/dns` | Current DNS records |

## Live deployment (free tier)

| Piece | Runs on |
| --- | --- |
| React dashboard | GitHub Pages (`.github/workflows/demo.yml`) |
| Laravel API | Render free web service, Docker (`render.yaml`, `backend/Dockerfile`) |
| Database | Neon serverless Postgres |
| Scheduler | GitHub Actions every 15 min → `GET /api/cron/run` (`.github/workflows/scheduler.yml`) |
| Email | Brevo HTTPS API via a small custom Laravel mail transport (`app/Mail/BrevoTransport.php`) — Render's free tier blocks SMTP |

Free-tier trade-offs, on purpose: the API sleeps after 15 idle minutes (the dashboard shows a "waking up" message), checks run every 15 minutes rather than every minute, and each account can monitor 5 sites. New accounts confirm their email before they can sign in.

## Run it locally

**Requirements:** PHP 8.3+, Composer, Node 22+.

```bash
# API — installs, creates an SQLite database and seeds a demo account
cd backend
composer setup
php artisan serve              # http://localhost:8000

# In two more terminals, run the queue worker and the scheduler
php artisan queue:work
php artisan schedule:work

# Dashboard
cd ../frontend
cp .env.example .env           # VITE_API_URL=http://localhost:8000/api
npm install
npm run dev                    # http://localhost:5173
```

Sign in with `demo@sitewatch.test` / `password`. Alert emails go to `storage/logs/laravel.log` until you set the `MAIL_*` variables.

To run the dashboard on its own with sample data: `npm run dev -- --mode demo`.

## Tests

```bash
cd backend && php artisan test      # API, job and scheduler
cd frontend && npm test             # formatters, demo API, components
```

Outbound HTTP is faked with `Http::fake()`, and the SSL and DNS lookups sit behind interfaces that are swapped for fakes in tests, so the suite never touches the network.

## Deploying the API

Any PHP host works (Cloudways, Forge, a plain VPS):

1. `composer install --no-dev --optimize-autoloader`, set `.env` (database, `MAIL_*`, `APP_URL`), `php artisan migrate --force`.
2. Add the scheduler cron entry: `* * * * * cd /path/to/backend && php artisan schedule:run >> /dev/null 2>&1`
3. Keep a queue worker running with Supervisor: `php artisan queue:work --tries=1`
4. Build the dashboard with `VITE_API_URL=https://your-api.example.com/api npm run build` and serve `frontend/dist`.

## Author

**Faiq Zharfan** — full-stack web developer, Kuala Lumpur.
[Portfolio](https://mokinho.github.io) · [LinkedIn](https://www.linkedin.com/in/muhammadfaiqzharfanjohari1997/)
