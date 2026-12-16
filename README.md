# keyverse – an Eneba-style game key marketplace

[![CI](https://github.com/Sarthakw001/Eneba/actions/workflows/ci.yml/badge.svg)](https://github.com/Sarthakw001/Eneba/actions/workflows/ci.yml)

A marketplace web app for digital game keys, gift cards and subscriptions, built for the **Eneba Intern Assignment 2027**.
Many sellers offer the same product, the buyer compares their offers, pays (simulated) and gets the digital key right away.

- **Frontend:** React 19 + TypeScript (Vite), React Router, TanStack Query
- **Backend:** PHP 8.3, Symfony 7.4 (REST API), Doctrine ORM
- **Database:** MariaDB
- **Live demo:** https://keyverse-hazel.vercel.app
  - API: https://keyverse-api-krx7.onrender.com ([health check](https://keyverse-api-krx7.onrender.com/api/health?deep=1))
  - Free hosting: if nobody used it for 15 minutes, the first page load takes about a minute while the API wakes up.
- **Demo accounts** (the login page can fill them in for you):

  | Role | Email | Password | What you can do |
  |---|---|---|---|
  | Buyer | `demo@eneba.test` | `demo12345` | Shop, pay, reveal and refund keys |
  | Seller | `seller@eneba.test` | `seller12345` | Seller dashboard of the shop "PixelPeak" |
  | Admin | `admin@eneba.test` | `admin12345` locally (on the live demo: ask me) | Admin panel |

  Or create your own account: every account can open a seller shop.
- **Test card:** `4242 4242 4242 4242`, any future date, any CVC

![Homepage](docs/screenshots/homepage.jpg)

---

## What is inside

| Part of the assignment | What I built |
|---|---|
| **Store** | Catalog of 149 products. Filters for type, platform, region, genre, price range and "in stock". Each filter shows how many results it would give (facet counts). 7 sort orders, paging, search by name. All filters live in the URL, so a filtered page can be shared. |
| **Homepage** | The page has no content of its own. It asks the API for a list of blocks, then **each block loads from its own endpoint and its own backend service** (banner table, sales data, live offers, search log, ...). Order, titles and settings of the blocks are rows in the database. If one block fails, only that block disappears. |
| **Search** | Search box in the header on every page, with suggestions while you type. Handles **typos** ("cyberpnk", "hogwats"), **partial words** ("minecr"), **missing spaces** ("reddead") and **aliases** ("gta 5", "bg3"). Shows "Did you mean …?". Keyboard support (↑ ↓ Enter Esc, and `/` to focus). |
| **Product page** | Product details, activation info, and **all seller offers** with price, discount, stock and seller rating, cheapest first. "Featured offer" box, other editions of the same game, similar games. |
| **Checkout** | Cart (works for guests) → sign in → checkout → **keys are reserved for 15 minutes** → payment with a simulated provider (test cards for success and declines) → order page with the **digital keys**, hidden until you click "Reveal". |
| **Authentication** | Register, log in, log out. Checkout and order history need a signed-in user. Login has rate limiting. Three roles: buyer, seller, admin. |
| **Live stock and prices** | Nothing is fixed in the frontend. The product page and the cart ask the server again every 10–15 seconds, so a new price or new keys from a seller show up for buyers **without a reload** (the changed offer flashes). Shoppers see "Someone just bought …" pop-ups. |
| **Seller dashboard** (`/sell`) | Any user can open a shop. Sellers list a product (picked with the normal typo-tolerant search), set a price, **paste keys to raise stock**, change prices, pause an offer, and see sales and revenue. The dashboard shows the cheapest competing price. |
| **Admin panel** (`/admin`) | Shop numbers and latest orders. **Create, edit and hide products** (new products are searchable at once). **Edit the homepage**: banners (with start/end dates), block titles, order, settings, show/hide. Give sellers the "verified" badge. |
| **Refunds and account** | A key that was **never revealed** can be refunded for 30 days: the money goes back to the card and the key goes back on sale (stock +1). Account page with spending, name change and password change (other devices are signed out). |
| **Eneba styling** | Colors, font (Metropolis), sizes and components measured on eneba.com: purple background `#4618AC`, dark cards `#1F0A4D`, yellow actions `#FAD318`, teal regions, lime discounts, square corners. Works on mobile too. |

More screenshots: [search suggestions](docs/screenshots/search-suggestions.jpg) · [typo search](docs/screenshots/search-with-typo.jpg) · [product page](docs/screenshots/product-page.jpg) · [payment](docs/screenshots/payment.jpg) · [order and keys](docs/screenshots/order-keys.jpg) · [mobile](docs/screenshots/mobile.jpg) · [live stock](docs/screenshots/live-stock.jpg) · [refund](docs/screenshots/refund.jpg) · [seller dashboard](docs/screenshots/seller-dashboard.jpg) · [admin overview](docs/screenshots/admin-overview.jpg) · [admin homepage editor](docs/screenshots/admin-homepage.jpg)

---

## Run it on your Mac

### Option A – Docker (one command)

You need [Docker Desktop](https://www.docker.com/products/docker-desktop/).

```bash
docker compose up --build
```

Open http://localhost:8080. The first start creates the tables and loads the demo data.

### Option B – without Docker (for development)

The quick way (uses [Homebrew](https://brew.sh)):

```bash
./scripts/setup-mac.sh     # once: installs PHP, Composer, MariaDB, Node; creates the DB; loads demo data
./scripts/start-dev.sh     # every time: API on :8000 + React on :5173
```

Open http://localhost:5173.

<details>
<summary>The same steps by hand</summary>

```bash
brew install php composer mariadb node
brew services start mariadb
```

Create the database and a user. Homebrew's MariaDB lets your Mac user in without a password; if this gives "Access denied", run it with `sudo mariadb` instead:

```bash
mariadb -e "CREATE DATABASE eneba CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  CREATE USER 'eneba'@'localhost' IDENTIFIED BY 'eneba';
  CREATE USER 'eneba'@'127.0.0.1' IDENTIFIED BY 'eneba';
  GRANT ALL ON eneba.* TO 'eneba'@'localhost';  GRANT ALL ON eneba_test.* TO 'eneba'@'localhost';
  GRANT ALL ON eneba.* TO 'eneba'@'127.0.0.1';  GRANT ALL ON eneba_test.* TO 'eneba'@'127.0.0.1';"
```

Backend (terminal 1):

```bash
cd backend
composer install
php bin/console doctrine:migrations:migrate -n
php bin/console app:seed          # demo data: products, sellers, offers, keys, demo buyer/seller/admin
php -S 127.0.0.1:8000 -t public public/index.php
```

Frontend (terminal 2):

```bash
cd frontend
npm install
npm run dev
```

</details>

Vite sends `/api` calls to Symfony on port 8000, so no CORS setup is needed.
If your MariaDB uses other credentials, put your own `DATABASE_URL` in `backend/.env.local`.

The first `composer install` creates `backend/composer.lock`. Commit it, so every install (and the Docker image) uses the same package versions.

### Tests

```bash
cd backend && vendor/bin/phpunit       # 31 tests: unit + API tests on a real MariaDB test database
cd frontend && npm run build && npm run lint
```

The API tests create a fresh `eneba_test` database and seed it before running.

### Test cards (simulated payment)

| Card number | Result |
|---|---|
| `4242 4242 4242 4242` | Payment succeeds (Visa) |
| `5555 5555 5555 4444` | Payment succeeds (Mastercard) |
| `4000 0000 0000 0002` | Declined: card declined |
| `4000 0000 0000 9995` | Declined: insufficient funds |

Any future expiry date and any 3-digit CVC. The payment page has buttons that fill these in.

---

## Deploy for free: Vercel + Render + MariaDB Cloud

```mermaid
flowchart LR
    U[Browser] -->|React app| V[Vercel<br/>frontend/]
    U -->|/api calls, HTTPS| R[Render free web service<br/>Docker: Symfony + Apache]
    R -->|TLS| M[(MariaDB Cloud<br/>free serverless)]
```

| Part | Service | Config in the repo |
|---|---|---|
| Frontend (React) | Vercel, Hobby plan | `frontend/vercel.json` |
| API (Symfony) | Render, free web service | `render.yaml`, `Dockerfile` |
| Database | MariaDB Cloud, free serverless | `DATABASE_URL` + `DATABASE_SSL_CA` on Render |

Do the steps in this order, because each one needs an address from the step before.

### 1. Database: MariaDB Cloud

MariaDB Cloud has a free serverless database. It sleeps when nobody uses it and wakes up on the first query. The free one has a monthly compute limit; if it is used up, the database pauses until the next month.

1. Sign up at [cloud.mariadb.com](https://cloud.mariadb.com) and launch a new **Serverless** service. Pick a region close to Render's Frankfurt (an EU region).
2. When the service is ready, open **Connect** and note **host, port, user and password**.

### 2. API: Render

1. On [render.com](https://render.com): **New → Blueprint**, pick this GitHub repo. Render reads `render.yaml` and creates the web service `keyverse-api`.
2. It asks for two values:
   ```
   DATABASE_URL=mysql://USER:PASSWORD@HOST:PORT/eneba?serverVersion=11.4.2-MariaDB&charset=utf8mb4
   DATABASE_SSL_CA=/etc/ssl/certs/ca-certificates.crt
   ```
   - Use the port from the Connect dialog (it is not always 3306).
   - If the password has special characters (`@ : / ? # %`), URL-encode them, e.g. `@` → `%40`. Simpler: set a password with only letters, numbers, `-` and `_` (MariaDB Cloud wants upper and lower case, a number and a symbol), for example `SET PASSWORD FOR 'USER'@'%' = PASSWORD('Kv-...-X9_');` in the `mariadb` command line.
   - `DATABASE_SSL_CA` turns on TLS (MariaDB Cloud only accepts encrypted connections). The path is the list of trusted certificates inside the Docker image.
3. If the database has an IP allowlist: in Render open the service → **Connect → Outbound** and copy the IP ranges, then add them in MariaDB Cloud (security access / allowlist).
4. On start the container creates the `eneba` database (if the user may), runs the migrations and loads the demo data once (only when the database is empty).
5. Render makes a random `ADMIN_PASSWORD` (the password of `admin@eneba.test` on this server). Find it under **Environment**.

Check: `https://<your-service>.onrender.com/api/health?deep=1` → `{"status":"ok","database":"ok"}`. Render may add a suffix to the name (the live demo is `keyverse-api-krx7`).
On the free plan the first request after 15 quiet minutes takes about a minute, because the instance wakes up.

### 3. Frontend: Vercel

1. On [vercel.com](https://vercel.com): **Add New → Project**, import this repo.
2. **Root Directory:** `frontend` (Vercel then finds `vercel.json`: Vite build, output `dist`, every page goes to `index.html`).
3. **Environment variable:** `VITE_API_URL` = the Render address, e.g. `https://keyverse-api.onrender.com`.
4. Name the project **keyverse**, so its address matches `CORS_ALLOW_ORIGIN` on Render (`^https://keyverse(-[a-z0-9-]+)?\.vercel\.app$`, which also allows preview builds). With another name, change that variable on Render.

Every push to `main` deploys again on both Render and Vercel.

### Without an external database

Leave `DATABASE_URL` empty on Render and the container starts its own MariaDB with the demo data. This works right away, but new accounts and orders are lost when the free instance restarts or sleeps.

### Look at the data from your Mac

`mariadb --host HOST --port PORT --user USER -p --ssl-verify-server-cert eneba` (add your IP to the allowlist first, if there is one).

---

## How it works

### Architecture

```mermaid
flowchart LR
    subgraph Browser
        R[React app<br/>React Router + TanStack Query]
        LS[(localStorage<br/>cart + token)]
    end
    subgraph Server["Symfony API (PHP 8.3)"]
        C[Controllers<br/>/api/...]
        S[Services<br/>Catalog · Search · Homepage providers · Checkout · Payment]
        D[Doctrine ORM / DBAL]
    end
    DB[(MariaDB)]
    R -- JSON over HTTPS --> C
    R --- LS
    C --> S --> D --> DB
```

- **Controllers** are thin: they read the request and call a service.
- **Services** hold the logic. Writes use the Doctrine ORM (entities, transactions, row locks). The store listing uses plain SQL through Doctrine DBAL, because filters + sorting + facet counts are easier and faster in SQL.
- **Errors** always have the same JSON shape: `{"error": {"code": "out_of_stock", "message": "...", "details": {...}}}`. The frontend shows the message and the field errors.

### Data model

```mermaid
erDiagram
    PLATFORM ||--o{ PRODUCT : "activated on"
    REGION ||--o{ PRODUCT : "works in"
    GENRE }o--o{ PRODUCT : tags
    PRODUCT ||--o{ OFFER : "sold by many sellers"
    SELLER ||--o{ OFFER : has
    OFFER ||--o{ PRODUCT_KEY : "has keys"
    APP_USER ||--o{ PURCHASE_ORDER : places
    APP_USER ||--o{ API_TOKEN : "signed in with"
    PURCHASE_ORDER ||--o{ ORDER_ITEM : contains
    ORDER_ITEM ||--o{ PRODUCT_KEY : "delivers"
    HOMEPAGE_BLOCK }o--|| BANNER : "banners block reads"
```

- A **product** is one listing, like on Eneba: "Elden Ring (PC) Steam Key GLOBAL". The same game on Xbox is another product; products of one game share a `game_group`, which powers "Other editions".
- An **offer** is one seller's price for one product. `offer.stock` is a copy of the number of available keys, kept in sync in the same transaction that reserves or frees keys, so the store can filter and sort by price fast.
- A **product key** is `available`, `reserved` (in a pending order) or `sold`.
- Prices are stored as **integer cents** (no floating point money).
- An **order item** copies the title, seller name and price, so old orders stay correct if a product changes later.

### Homepage blocks

```mermaid
sequenceDiagram
    participant UI as React homepage
    participant API as /api/homepage
    participant B as /api/homepage/blocks/{key}
    participant P as Block provider service
    UI->>API: which blocks? (in order)
    API-->>UI: [hero, categories, best-sellers, hot-deals, ...]
    par each block on its own
        UI->>B: best-sellers
        B->>P: BestSellersProvider (paid orders, last 30 days)
        P-->>UI: products
    and
        UI->>B: hero
        B->>P: BannersProvider (banner table, start/end dates)
        P-->>UI: banners
    end
```

| Provider | Data source | Drawn as |
|---|---|---|
| `banners` | `banner` table (with campaign start/end dates) | hero slider + side tiles |
| `category_tiles` | product types + `platform` table with counts | icon row |
| `best_sellers` | paid `order_item` rows of the last N days (+ base popularity) | product rail |
| `deals` | live offers compared with the retail price | product rail |
| `new_releases` | release dates, one edition per game | product rail |
| `collection` | store filters saved in the block settings (e.g. gift cards) | product rail |
| `trending_searches` | `search_log` table (every store search is logged) | search chips |

Each provider is a Symfony service that implements `BlockProviderInterface` and is found by a tag (`#[AsTaggedItem('best_sellers')]`).
Admins change titles, order, settings and visibility of blocks, and the banners, in the admin panel (Homepage tab); the homepage API answers with an ETag, so browsers see a change on the next visit. To add a new kind of block: write one provider class, then add the block in the admin panel. The frontend only knows **how to draw** four display types; titles, order, links and content all come from the API. When you buy something, it moves up in "Best sellers".

### Search

The search runs in PHP over a small index of all products (cached for 5 minutes):

1. Text is normalized: lowercase, accents removed, punctuation removed (`Pokémon: Scarlet!` → `pokemon scarlet`).
2. Every query word is compared with the words of each product name and its aliases:
   exact match (1.0) → prefix "minecr" (0.9) → inside a word (0.65) → typo (0.8 minus 0.12 per edit) → typo in an unfinished word (0.62).
   Typos are measured with the Damerau-Levenshtein distance, so swapped letters count as one edit. Short words get no typo tolerance and numbers must be exact ("2" never finds "3").
3. Platform, region and genre words ("ps5", "steam", "rpg") also match, but count less than the name.
4. Missing spaces are handled by comparing without spaces ("reddead").
5. Words like "key", "the", "edition" are ignored when the query has other words.
6. If a word only matched through a typo fix, the API returns "Did you mean …".

Why not Elasticsearch? With a few hundred products this takes about a millisecond and needs no extra service. For a real catalog the `ProductSearch` service would be backed by Meilisearch or Elasticsearch, and the controllers would not change.

### Checkout and keys

```mermaid
stateDiagram-v2
    [*] --> pending: POST /api/orders<br/>keys reserved for 15 min
    pending --> paid: POST /pay (card approved)<br/>keys become sold
    pending --> pending: card declined (try again)
    pending --> expired: time is over<br/>keys back on sale
    pending --> cancelled: buyer cancels<br/>keys back on sale
    paid --> paid: one key refunded<br/>key back on sale
    paid --> refunded: every key refunded
    paid --> [*]
    refunded --> [*]
```

- The **cart lives in the browser**, so guests can fill it. It stores only offer ids and quantities. Prices and stock always come from `POST /api/cart/quote`; the frontend never trusts its own saved prices.
- **Creating an order** locks the offer rows and the keys it takes (`SELECT … FOR UPDATE`) inside one transaction. Two buyers can never get the same key. Offers are locked in id order to avoid deadlocks. If anything is missing, the whole transaction rolls back and the API answers `409 cart_changed` with the details.
- **Paying** locks the order row first. A double click or a retry waits for the first request and then just returns the paid order, so an order is never charged twice. The payment gateway also gets the order number as an idempotency key.
- **Expiry**: overdue reservations are released whenever orders are created or read, and by the console command `app:orders:expire` (for a cron job).
- **Keys** are hidden until the buyer clicks "Reveal". We save when a key was first revealed, because Eneba-style refunds are only for keys that were never seen.
- **Refunds** work one key at a time: only keys that were never revealed, only within 30 days. In one transaction the order and the offer are locked, the gateway refunds the money, the key becomes available again, the offer stock goes up by 1 and a `refund` row is saved (with the key masked). A revealed key answers `409 key_revealed`. When every key of an order is refunded, the order status becomes `refunded`.
- **Seller stock**: uploading keys locks the offer row, skips codes the offer already has, and raises `offer.stock` in the same transaction. Paused offers and hidden products are left out of the store, search, homepage and checkout.
- The card number and CVC are only used during the request. We save only the brand and the last 4 digits.

The payment provider is behind `PaymentGatewayInterface`. Today it is `SimulatedPaymentGateway`. A Stripe test-mode gateway can be added without changing the checkout code (with Stripe I would use PaymentIntents and confirm the order from a webhook).

### Authentication

- Symfony's built-in **access token authenticator** (`Authorization: Bearer <token>`), with a small `ApiTokenHandler`.
- Tokens are random 64-character strings. The database keeps only their **SHA-256 hash**, so a leaked database does not leak working tokens. Tokens expire after 30 days and logout deletes the token on the server.
- Passwords are hashed with Symfony's `auto` hasher (bcrypt/argon2).
- Login is limited to 10 tries per minute per email and IP.
- **Roles:** every user has `ROLE_USER`. Opening a shop adds `ROLE_SELLER` and links the user to a `seller` row. `ROLE_ADMIN` comes from the seed or from `php bin/console app:make-admin <email>`.
- `access_control` protects `/api/orders`, `/api/account` and `/api/seller` (signed in) and `/api/admin` (admins only). The seller API also checks that the offer belongs to the user's own shop (another shop's offer answers 404). In React, `ProtectedRoute` sends guests to the login page and back afterwards, and hides the admin panel from non-admins.

I chose opaque tokens over JWT because they can be revoked (logout really logs out), need no key files, and use only what Symfony already has.

---

## API

| Method | Path | Auth | What it does |
|---|---|---|---|
| GET | `/api/health` | – | App status (`?deep=1` also checks the database) |
| GET | `/api/navigation` | – | Links for the category bar |
| GET | `/api/homepage` | – | List of homepage blocks |
| GET | `/api/homepage/blocks/{key}` | – | Content of one block |
| GET | `/api/products` | – | Store: `q, platform, region, type, genre, priceMin, priceMax, inStock, sort, page, perPage` → items, total, facets, didYouMean |
| GET | `/api/products/{slug}` | – | Product, offers, other editions, similar products |
| GET | `/api/search/suggest?q=` | – | Suggestions for the search box |
| POST | `/api/cart/quote` | – | Current prices and stock for cart lines |
| POST | `/api/auth/register` | – | Create account → token |
| POST | `/api/auth/login` | – | Log in → token |
| POST | `/api/auth/logout` | user | Delete the current token |
| GET | `/api/auth/me` | user | Current user |
| POST | `/api/orders` | user | Create order and reserve keys |
| POST | `/api/orders/{ref}/pay` | user | Pay with a card |
| POST | `/api/orders/{ref}/cancel` | user | Cancel an unpaid order |
| GET | `/api/orders` | user | Order history |
| GET | `/api/orders/{ref}` | user | Order details with keys |
| POST | `/api/orders/{ref}/keys/{id}/reveal` | user | Show one key |
| POST | `/api/orders/{ref}/keys/{id}/refund` | user | Refund one key that was never revealed |
| GET | `/api/live/purchases?after=` | – | New purchases (no buyer data) for "Someone just bought …" |
| GET / PATCH | `/api/account` | user | Account with stats / change display name |
| POST | `/api/account/password` | user | Change password (signs out other devices) |
| POST | `/api/seller/shop` | user | Open a seller shop |
| GET | `/api/seller/dashboard` | seller | Shop, stats, offers (with cheapest competing price), latest sales |
| POST | `/api/seller/offers` | seller | List a product: `productId, priceCents, keys` |
| POST | `/api/seller/offers/{id}/keys` | seller | Upload more keys (one per line) → added, skipped, invalid |
| PATCH | `/api/seller/offers/{id}` | seller | Change `priceCents` or pause with `active` |
| GET | `/api/admin/overview` | admin | Shop numbers and latest orders |
| GET | `/api/admin/meta` | admin | Lists for the forms (platforms, regions, genres, types, block types) |
| GET / POST | `/api/admin/products` | admin | List (`q, status, page`) / create a product |
| GET / PUT / PATCH | `/api/admin/products/{id}` | admin | Read / edit / hide or show a product |
| GET / POST | `/api/admin/banners` | admin | Homepage banners |
| PUT / DELETE | `/api/admin/banners/{id}` | admin | Edit / delete a banner |
| GET / POST | `/api/admin/homepage-blocks` | admin | Homepage blocks |
| PUT / DELETE | `/api/admin/homepage-blocks/{id}` | admin | Edit (title, order, settings, shown) / delete a block |
| GET | `/api/admin/sellers` | admin | Sellers with stock and sales |
| PATCH | `/api/admin/sellers/{id}` | admin | Give or take the "verified" badge |
| GET | `/media/covers/{slug}.svg` | – | Generated cover picture |

Example:

```bash
curl "http://localhost:8000/api/products?q=eldn%20ring&platform=steam&sort=price_asc"
```

---

## Scope decisions and shortcuts

The assignment says a few features done well beat many small ones. So I spent most of the time on **search**, the **data-driven homepage**, and a **safe checkout with key reservation**. Things I left out on purpose:

| Shortcut | Why | How it would grow |
|---|---|---|
| Simulated payment | No real money, no external account needed to review | Add a Stripe test-mode gateway behind the same interface |
| Search index in PHP | Few hundred products, no extra service | Meilisearch/Elasticsearch behind `ProductSearch` |
| Generated SVG covers | Real box art is copyrighted | Upload real images from sellers/publishers |
| Brand name "keyverse" | I did not copy Eneba's logo | Change `BRAND_NAME` in `frontend/src/config.ts` |
| Only EUR, only English | Keeps the money logic simple | Currency table, prices per currency, i18n |
| Live updates by polling | Every 10–20 s, with ETags so an unchanged answer is a tiny `304`. Simple and works on any free host | Server-Sent Events or WebSockets (Mercure) for instant pushes |
| No seller payouts or checks | Sellers get no real money and anyone can open a shop | Payouts, seller identity checks, key validation with the platform |
| Seller ratings are demo data | New shops show "New seller" | Ratings from buyers after a purchase |
| Admin role from the seed or a command | No sign-up screen for admins on purpose. On the server the admin password comes from `ADMIN_PASSWORD` | Admin user management page |
| Cart in localStorage | Guests can shop without an account | Merge into a server cart on login |
| Free hosting plans | No cost for a demo. The API sleeps after 15 quiet minutes (first request then takes about a minute), the database has a monthly limit | Paid instance that never sleeps, bigger database plan |
| Keys stored as plain text | Demo data only | Encrypt keys at rest (e.g. libsodium) |

---

## Project structure

```
backend/                      Symfony API
  src/Controller/Api/         HTTP endpoints (thin)
  src/Entity/                 Doctrine entities (product, offer, key, order, ...)
  src/Service/Catalog/        store listing, filters, facets (SQL via DBAL)
  src/Service/Search/         normalizer, fuzzy matcher, search index
  src/Service/Homepage/       homepage layout + one provider per block
  src/Service/Checkout/       cart quote, orders, key reservation, refunds
  src/Service/Seller/         seller shop, offers, key upload
  src/Service/Admin/          product editing for the admin panel
  src/Service/Account/        user JSON for the frontend
  src/Service/Payment/        card validation + simulated gateway
  src/Security/               token authentication
  src/Command/                app:seed, app:orders:expire, app:make-admin
  src/DataFixtures/           demo catalog
  migrations/                 database schema
  tests/                      PHPUnit unit + API tests
frontend/                     React + TypeScript
  src/api/                    fetch client, endpoints, types
  src/state/                  auth, cart, toasts
  src/components/             header, search box, product card, rails ...
  src/pages/                  home (blocks), store, product, cart, checkout, payment, orders, auth, account
  src/pages/seller/           seller dashboard
  src/pages/admin/            admin panel (overview, products, homepage, sellers)
  src/styles/global.css       Eneba design tokens and all styles
docker/                       Apache, PHP and start-up script for the image
Dockerfile, docker-compose.yml, render.yaml
docs/                         screenshots, AI usage and chat log
```

## How I used AI

See [docs/AI_USAGE.md](docs/AI_USAGE.md) and the full chat log in [docs/AI_CHAT_LOG.md](docs/AI_CHAT_LOG.md).
