<div align="center">

# 🎬 Cinema Ticket Booking System

**A complete, working cinema ticketing web application.** Browse what is showing, pick seats on a live seat map,
hold them for ten minutes, pay, and walk in with a single-use QR ticket.

[![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?logo=php&logoColor=white)](#-tech-stack)
[![MySQL](https://img.shields.io/badge/MySQL%205.7%2B%20%7C%20MariaDB%2010.2%2B-4479A1?logo=mysql&logoColor=white)](#-tech-stack)
[![Dependencies](https://img.shields.io/badge/dependencies-none-2fbf71)](#-tech-stack)
[![Course project](https://img.shields.io/badge/Benha%20University-Software%20Engineering-f0c14b)](#-academic-context)

</div>

---

## 🎓 Academic context

This repository is the implementation of a **university project for the Software Engineering course**.

| | |
|---|---|
| **University** | Benha University |
| **Faculty** | Faculty of Computers and Artificial Intelligence |
| **Course** | Software Engineering |
| **Supervisor** | Dr. Tarek Elshishtawy |
| **Section** | 4 |

### Team members

| # | Name |
|:-:|------|
| 1 | عبدالرحمن هلال |
| 2 | كيرلس سامي ثابت ابراهيم |
| 3 | فولباتير مدحت ربيعي |
| 4 | عبدالله فتيح محمد فتيح |
| 5 | علاء عنتر يونس محمود |

The project report contains the full analysis: functional and non-functional requirements, use case diagram,
activity diagrams, state machine diagrams, class diagram, sequence diagrams, data flow diagrams and the ERD.
The code in this repository follows that design one-to-one: the same layers, the same classes, the same tables.

---

## 📑 Table of contents

- [Screenshots](#-screenshots)
- [What the system does](#-what-the-system-does)
- [Features](#-features)
- [Architecture](#-architecture)
- [Data model](#-data-model)
- [Tech stack](#-tech-stack)
- [Getting started](#-getting-started)
- [Demo accounts](#-demo-accounts)
- [Project structure](#-project-structure)
- [Database schema](#-database-schema)
- [Configuration](#-configuration)
- [Testing](#-testing)
- [Limitations and roadmap](#-limitations-and-roadmap)
- [References](#-references)

---

## 📸 Screenshots

| Customer catalogue | Movie details and showtimes |
|---|---|
| ![Home page](docs/screenshots/home.png) | ![Movie details](docs/screenshots/movie-details.png) |

| Interactive seat map (VIP / Standard / Held / Sold / Blocked) | Review, coupon and countdown |
|---|---|
| ![Seat map](docs/screenshots/seat-map.png) | ![Checkout](docs/screenshots/checkout.png) |

| Sandbox payment gateway | Confirmed booking with one QR per seat |
|---|---|
| ![Payment gateway](docs/screenshots/payment-gateway.png) | ![Booking confirmed](docs/screenshots/booking-confirmed.png) |

| Printable ticket | Customer booking history |
|---|---|
| ![Ticket](docs/screenshots/ticket-qr.png) | ![My bookings](docs/screenshots/my-bookings.png) |

| Administration dashboard | Sales, refunds and occupancy reports |
|---|---|
| ![Dashboard](docs/screenshots/admin-dashboard.png) | ![Reports](docs/screenshots/admin-reports.png) |

| Hall and seat layout management | Box office (cash sales) |
|---|---|
| ![Seat layout](docs/screenshots/seat-layout.png) | ![Box office](docs/screenshots/box-office.png) |

| QR verification at the entrance | Responsive on mobile |
|---|---|
| ![Scanner](docs/screenshots/scanner.png) | <img src="docs/screenshots/mobile-home.png" width="240" alt="Mobile layout"> |

---

## 🎯 What the system does

A cinema company runs several branches, each with several halls and many showtimes a day. Selling tickets only
at the box office causes queues, double-booked seats, seats blocked by customers who never pay, and no reliable
sales data.

This application replaces that with one online system for all branches:

- **Customers** browse now-showing and coming-soon movies, search and filter, open a live seat map, hold seats
  for 10 minutes, apply a coupon, pay online, and receive one QR ticket per seat.
- **Box office staff** sell seats for cash, find a booking by reference or phone number, resend tickets, and
  cancel under the same policy as customers.
- **Ticket inspectors** scan a QR code at the hall entrance; the system accepts it only for a valid, unused
  ticket of the right branch, inside the entry window.
- **Administrators and cinema managers** manage movies, branches, halls, seat layouts, showtimes, staff accounts
  and coupons, and read sales, refund and occupancy reports (exportable as CSV).

---

## ✨ Features

### Customer

- Registration and login with unique email; after **5 failed attempts the account is locked for 15 minutes**.
- **Now Showing / Coming Soon** lists with search by title and filters by genre, language, branch and date, plus
  a clear empty-state message.
- Movie page with poster, description, duration, language, age rating, trailer link and showtimes grouped by
  branch and date.
- **Live seat map** showing every seat as Available, Held, Sold or Blocked, with Standard/VIP type and price.
- **1 to 10 seats per booking** and a *Suggest adjacent seats* action that finds N free neighbouring seats in one
  row without crossing an aisle.
- **10-minute hold** with a live countdown. All requested seats are held together or none of them are.
- Review screen with coupon field, price breakdown and total before paying.
- Online payment through a gateway; a failed payment creates no ticket and can be retried while the hold lasts.
- **One QR ticket per seat**, a printable ticket page, and an email copy of the tickets (written to a log file in
  this sandbox).
- Booking history split into upcoming and past, with tickets, payments and refunds.
- Self-service cancellation with the refund policy applied automatically.

### Box office / staff

- Cash sale on the same seat map (the booking is confirmed the moment the money is taken).
- Search any booking by reference, phone or email.
- Resend tickets, cancel a booking, print a ticket.
- Manager role that only sees its own branch.

### Administration

- Dashboard: revenue today, bookings today, upcoming showtimes, latest bookings.
- Movies CRUD with genres, poster and trailer.
- Branches CRUD with a guard: a branch with future confirmed bookings cannot be deactivated.
- Halls and seat layouts: rows, seats per row, aisle position, VIP rows, block/unblock a single seat (broken
  seats), add or remove a row (removal is refused while a seat in it is booked for a future show).
- Showtimes with automatic **overlap detection including a 20-minute cleaning interval**; reschedule or cancel a
  showtime, which cancels and fully refunds its paid bookings and expires its unpaid holds.
- Staff accounts (Counter, Inspector, Manager) created by the administrator only, and can be disabled.
- Coupons with percentage, expiry date and usage limit.
- Reports: gross revenue, refunds, net, bookings, seats sold, revenue by day, revenue by movie, occupancy per
  showtime, and a **CSV export**.

### System guarantees

- **A seat is never sold twice.** A generated column plus a unique index
  (`booking_seat.active_key`) allows at most one `Locked` or `Sold` row per showtime and seat, so a second
  concurrent request fails at the database level instead of creating a double booking.
- **Holds expire on their own.** Expired holds are released lazily whenever a seat map is opened or a new hold is
  created, and by an optional housekeeping script.
- **Money is never silently lost.** If a payment arrives after the hold expired, the booking is not confirmed and
  the full amount is recorded as refunded.
- **Every gateway callback is processed once.** Callbacks are keyed by event id in `payment_event`.
- **A ticket is used once.** Verification is a conditional `UPDATE ... WHERE status = 'Valid'`, so two scanners
  cannot both accept the same ticket.
- **Payments, bookings and cancellations run inside transactions** and roll back on failure.

---

## 🏗 Architecture

The application is a layered monolith, exactly as described in the project report:

| Layer | Contents |
|---|---|
| **Interfaces** | Customer web app, admin dashboard, box office screen, QR scanner screen |
| **Controllers** | `AuthController`, `MovieController`, `BookingController`, `PaymentController`, `TicketController`, `StaffController`, `AdminController`, `ReportController` |
| **Services** | `AuthService`, `MovieService`, `ShowtimeService`, `SeatLockService`, `BookingService`, `PaymentService`, `TicketService`, `NotificationService`, `ReportService`, `CatalogService` |
| **Data & external** | MySQL (InnoDB, foreign keys) and the payment gateway |

```mermaid
flowchart TD
    A["<b>Interfaces</b><br/>customer web app · admin dashboard<br/>box office screen · QR scanner"]
    B["<b>Controllers</b><br/>Auth · Movie · Booking · Payment<br/>Ticket · Staff · Admin · Report"]
    C["<b>Services</b><br/>Auth · Movie · Showtime · SeatLock · Booking<br/>Payment · Ticket · Notification · Report · Catalog"]
    D[("MySQL<br/>13 tables + 2 helpers")]
    E["Payment gateway<br/>(sandbox)"]

    A --> B --> C
    C --> D
    C --> E
```

**Request lifecycle**

1. Every request enters `index.php` (front controller); `.htaccess` rewrites pretty URLs to it.
2. `App` boots the autoloader, configuration, timezone and session, then `Router` matches the path to
   `Controller@action`.
3. The controller validates input, checks the session role, and calls one or more services.
4. Services own the business rules and the SQL (PDO prepared statements). Nothing else talks to the database.
5. The controller renders a view inside the shared layout, or redirects with a flash message.

The seat-hold path is the one worth reading first:

```text
BookingController@hold
  └─ BookingService::create()          validate showtime, seats, limits, price
       ├─ BookingService::expireHolds()  release stale holds first
       ├─ INSERT booking                 status = PendingPayment, hold_expires_at = NOW() + 10 min
       └─ SeatLockService::lockSeats()   INSERT booking_seat rows (Locked)
            └─ unique index on active_key  → duplicate key = "Seat no longer available"
```

---

## 🗃 Data model

```mermaid
erDiagram
    CINEMA ||--o{ BRANCH : has
    BRANCH ||--o{ HALL : contains
    BRANCH ||--o{ USER : employs
    HALL ||--o{ SEAT : contains
    HALL ||--o{ SHOWTIME : hosts
    MOVIE ||--o{ SHOWTIME : screens
    MOVIE ||--o{ MOVIE_GENRE : has
    SHOWTIME ||--o{ BOOKING : booked_for
    BOOKING ||--o{ BOOKING_SEAT : includes
    SEAT ||--o{ BOOKING_SEAT : holds
    BOOKING ||--o{ PAYMENT : paid_by
    BOOKING }o--o| COUPON : applies
    BOOKING }o--o| USER : made_by
    BOOKING_SEAT ||--o| TICKET : issues

    BOOKING {
        int booking_id PK
        string reference UK
        int customer_id FK
        int employee_id FK
        int showtime_id FK
        int coupon_id FK
        enum status
        decimal total_amount
        datetime hold_expires_at
        boolean full_refund_allowed
    }
    BOOKING_SEAT {
        int booking_seat_id PK
        int booking_id FK
        int showtime_id FK
        int seat_id FK
        decimal price
        enum status
        string active_key UK
    }
    TICKET {
        int ticket_id PK
        int booking_seat_id FK
        string qr_token UK
        enum status
        datetime used_at
    }
```

Two database-level rules carry most of the weight:

1. **`(showtime_id, seat_id)` is unique among `Locked` and `Sold` rows.** Implemented as a stored generated
   column `active_key = CONCAT(showtime_id, '-', seat_id)` that is `NULL` for released rows, plus a unique index.
   MySQL allows many `NULL`s in a unique index, so released rows do not collide.
2. **Only a confirmed booking has valid tickets.** A ticket row exists only after payment succeeds, and its
   status moves `Valid → Used` exactly once.

Booking statuses: `PendingPayment → Confirmed → Completed`, with `Expired`, `Cancelled`, `RefundPending`,
`Refunded` and `PaymentProcessing` as the other states of the lifecycle described in the report.
Seat statuses per showtime: `Locked → Sold` (or `Released`). Ticket statuses: `Valid → Used`, or `Cancelled` /
`Expired`.

---

## 🧰 Tech stack

| Layer | Choice | Why |
|---|---|---|
| Language | **PHP 8.0+** (tested on 8.3), plain PHP with namespaces and an autoloader | runs on any XAMPP/WAMP/LAMP install, no build step |
| Database | **MySQL 5.7+ / MariaDB 10.2+**, InnoDB, foreign keys, generated columns | matches the relational design and the course material |
| Server | Apache with `mod_rewrite` (XAMPP default) | pretty URLs; the app also works without it |
| Frontend | Hand-written CSS and vanilla JavaScript | no CDN, no npm, works offline |
| QR codes | `App\Support\QrCode` — a QR encoder written from scratch (byte mode, ECC level M, versions 1-10, SVG output) | no Composer package, no GD/Imagick requirement |
| Dependencies | **none** — no Composer, no npm, no framework | clone, import, run |

---

## 🚀 Getting started

### Requirements

- PHP 8.0 or newer with `pdo_mysql`, `mbstring` and `session` (all enabled by default in XAMPP)
- MySQL 5.7+ or MariaDB 10.2+
- Apache with `mod_rewrite` (optional but recommended)

### 1. Place the project in the web root

```text
C:\xampp\htdocs\cinema\index.php
```

### 2. Start Apache and MySQL

Open the XAMPP Control Panel and start both.

### 3. Create the database

Either import through phpMyAdmin (`http://localhost/phpmyadmin` → **Import**):

1. `database/schema.sql` — creates the `cinema` database and all tables
2. `database/seed.sql` — demo data: 2 branches, 4 halls, 200 seats, 6 movies and a week of showtimes

or from the command line:

```bash
cd C:\xampp\htdocs\cinema
C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
C:\xampp\mysql\bin\mysql.exe -u root < database\seed.sql
```

### 4. Check the database credentials

`config/config.php` defaults to `root` with an empty password on `127.0.0.1:3306`, which is the XAMPP default.

```php
'db' => [
    'host' => '127.0.0.1',
    'port' => 3306,
    'name' => 'cinema',
    'user' => 'root',
    'pass' => '',
],
```

### 5. Open the site

```text
http://localhost/cinema
```

**Troubleshooting 404s.** If every link returns 404, `mod_rewrite` is disabled. In
`C:\xampp\apache\conf\httpd.conf` uncomment `LoadModule rewrite_module modules/mod_rewrite.so`, make sure the
`htdocs` directory allows `AllowOverride All`, and restart Apache. Without rewriting you can still use URLs such
as `http://localhost/cinema/index.php/movies`.

**Running without Apache.** For a quick look you can use PHP's built-in server:

```bash
php -S localhost:8000 -t .
```

Note that `.htaccess` is ignored by that server, so use `http://localhost:8000/index.php/movies` style URLs.

A shorter Arabic setup guide is in [`docs/README.ar.md`](docs/README.ar.md).

---

## 🔑 Demo accounts

| Role | Email | Password | Sees |
|---|---|---|---|
| Administrator | `admin@cinema.test` | `Admin@123` | everything |
| Cinema Manager | `manager@cinema.test` | `Manager@123` | showtimes and reports for the Downtown branch only |
| Box office (Counter) | `counter@cinema.test` | `Counter@123` | cash sales, booking search, resend, cancel |
| Ticket Inspector | `inspector@cinema.test` | `Inspector@123` | QR verification for the Downtown branch |
| Customer | `customer@cinema.test` | `Customer@123` | booking, payment, history |

Coupons available in the seed data: **`CINEMA10`** (10% off) and **`STUDENT25`** (25% off).

> The demo passwords are stored with `password_hash()` (bcrypt). Change them before deploying anything real.

---

## 📁 Project structure

```text
cinema/
├── index.php                  Front controller: boots the app and dispatches the route
├── .htaccess                  Pretty URLs, denies direct access to .sql/.md/.log
├── config/
│   ├── config.php             Database, hold time, cleaning gap, VIP multiplier, gateway, mail
│   └── routes.php             Route table
├── app/
│   ├── Core/
│   │   ├── App.php            Bootstrap, autoloader, session, error handling
│   │   ├── Router.php         Pattern router (/movie/{id})
│   │   ├── DB.php             PDO wrapper, prepared statements, nested transactions
│   │   ├── Auth.php           Session identity and role guards
│   │   ├── Csrf.php           Per-session CSRF tokens
│   │   ├── Validator.php      Small input validation helper
│   │   ├── View.php           Template rendering
│   │   ├── Flash.php          One-shot messages
│   │   └── Config.php         Dot-notation configuration access
│   ├── Controllers/           HTTP layer: validate, authorize, call services, render
│   ├── Services/              Business rules and SQL
│   ├── Support/
│   │   ├── QrCode.php         QR encoder (byte mode, ECC M, versions 1-10, SVG)
│   │   └── helpers.php        e(), url(), asset(), money(), dt(), media(), status_badge()
│   └── Views/                 Pages, layout and partials
├── assets/
│   ├── css/app.css            Single stylesheet (dark cinema theme, responsive, print styles)
│   ├── js/app.js              Seat selection, countdown, confirm dialogs
│   └── img/posters/           Demo posters (SVG)
├── database/
│   ├── schema.sql             Tables, keys, constraints
│   ├── seed.sql               Demo data (showtimes are generated relative to CURDATE())
│   └── jobs/expire_holds.php  Housekeeping: expired holds, finished shows, expired tickets
├── docs/
│   ├── README.ar.md           Arabic setup guide
│   └── screenshots/           Images used by this README
├── storage/mail/              Notifications written by the sandbox mailer
└── tests/run_tests.php        53 integration checks
```

---

## 🧱 Database schema

Thirteen tables follow the ERD of the report; two small helper tables support idempotency and notifications.

| Table | Purpose | Notable columns and rules |
|---|---|---|
| `cinema` | The company | `cinema_id`, `name` |
| `branch` | Cinema branches | `cinema_id` FK, `city`, `address`, `phone`, `active` |
| `hall` | Halls inside a branch | `branch_id` FK, unique `(branch_id, name)` |
| `seat` | Physical seat layout | `hall_id` FK, `row_label`, `seat_number`, `type` (`Standard`/`VIP`), `aisle_after`, `blocked`, unique `(hall_id, row_label, seat_number)` |
| `movie` | Catalogue | `title`, `duration`, `language`, `age_rating`, `poster_url`, `trailer_url`, `status` (`NowShowing`/`ComingSoon`) |
| `movie_genre` | Multi-valued genres | PK `(movie_id, genre)` |
| `showtime` | A screening | `movie_id`, `hall_id`, `start_time`, `base_price`, `status` (`Scheduled`/`Cancelled`/`Finished`) |
| `user` | All account types | `email` unique, `password_hash`, `role` (`Customer`/`Employee`/`Admin`), `staff_role` (`Counter`/`Inspector`/`Manager`), `branch_id`, `failed_attempts`, `locked_until`, `active` |
| `coupon` | Discount codes | `code` unique, `discount_percent`, `expiry_date`, `usage_limit`, `used_count` |
| `booking` | A reservation | `reference` unique, `customer_id`, `employee_id`, `showtime_id`, `coupon_id`, `status`, `total_amount`, `hold_expires_at`, `full_refund_allowed` |
| `booking_seat` | One row per seat in a booking | `price`, `status` (`Locked`/`Sold`/`Released`), generated `active_key` + unique index |
| `payment` | Gateway and cash payments | `amount`, `method` (`Online`/`Cash`), `status`, `gateway_ref` unique, `refund_amount`, `refunded_at` |
| `ticket` | One digital ticket per sold seat | `booking_seat_id` unique, `qr_token` unique, `status` (`Valid`/`Used`/`Cancelled`/`Expired`), `used_at` |
| `payment_event` | Gateway callback log | `event_id` PK — makes repeated callbacks harmless |
| `notification` | Everything the system would email | `user_id`, `booking_id`, `subject`, `body`, `sent_at` |

Enumerations used by the code and the schema:

| Enumeration | Values |
|---|---|
| `BookingStatus` | `PendingPayment`, `PaymentProcessing`, `Confirmed`, `Completed`, `Expired`, `Cancelled`, `RefundPending`, `Refunded` |
| `HoldStatus` | `Locked`, `Sold`, `Released` |
| `PaymentStatus` | `Pending`, `Success`, `Failed`, `RefundPending`, `Refunded` |
| `TicketStatus` | `Valid`, `Used`, `Cancelled`, `Expired` |
| `SeatType` | `Standard`, `VIP` |
| `ShowStatus` | `Scheduled`, `Cancelled`, `Finished` |
| `StaffRole` | `Counter`, `Inspector`, `Manager` |

---

## ⚙️ Configuration

Everything tunable lives in `config/config.php`:

| Key | Default | Meaning |
|---|---|---|
| `booking.hold_minutes` | `10` | How long seats are held before payment |
| `booking.cleaning_minutes` | `20` | Minimum gap enforced between two shows in the same hall |
| `booking.max_seats_per_booking` | `10` | Upper limit per booking |
| `booking.vip_multiplier` | `1.5` | VIP seat price = showtime base price × this |
| `booking.entry_window_minutes_before` | `30` | A QR ticket is accepted from 30 minutes before the show |
| `booking.entry_window_minutes_after` | `15` | ... and until 15 minutes after the movie ends |
| `auth.max_failed_attempts` / `auth.lock_minutes` | `5` / `15` | Account lockout rule |
| `mail.driver` | `log` | `log` writes to `storage/mail/notifications.log`; `mail` uses PHP `mail()` |
| `gateway.mode` / `gateway.callback_secret` | `mock` / sandbox secret | Sandbox payment gateway and its HMAC secret |

Housekeeping job (optional — holds also expire lazily):

```bash
C:\xampp\php\php.exe C:\xampp\htdocs\cinema\database\jobs\expire_holds.php
```

It releases expired holds, completes finished bookings, marks past showtimes as `Finished` and expires old
tickets. Point Windows Task Scheduler (or cron) at it every few minutes if you want it on a timer.

---

## ✅ Testing

The repository ships with **53 integration checks** that exercise the rules most likely to break:

```bash
# 1. create and fill a scratch database (cinema_test) from schema.sql + seed.sql
C:\xampp\php\php.exe tests\setup_test_db.php

# 2. run the checks against it
C:\xampp\php\php.exe tests\run_tests.php
```

The suite runs against its own database, so the demo data is never touched. `tests/README.txt` has the details.
Covered areas:

| Area | Checks |
|---|---|
| Accounts | duplicate email, wrong password, lockout after 5 attempts, login after the lock expires, admin-created staff |
| Seats | seat map and VIP pricing, double-hold rejected, more than 10 seats rejected, blocked seat rejected, adjacent suggestion stays in one row |
| Holds | expiry releases the seat and marks the booking `Expired` |
| Payments | successful payment confirms and issues one ticket per seat, repeated callback processed once, payment after expiry refunded instead of confirmed |
| Tickets | accepted inside the window, second scan rejected, wrong-branch ticket rejected |
| Cancellation | 100% ≥ 24h, 50% between 2h and 24h, refused under 2h, refused when a ticket was used, showtime cancellation refunds |
| Scheduling | overlapping showtime rejected, show inside the cleaning gap rejected, show after the gap accepted |
| Coupons | percentage applied, expired coupon refused |
| Guards | branch with future bookings cannot be deactivated, booked seat cannot be blocked, booked row cannot be removed |
| Reports | revenue and seats sold |
| QR | matrix geometry, finder patterns, SVG output |

The QR encoder was additionally verified by decoding generated codes with an independent decoder
(OpenCV `QRCodeDetector`) across several payload sizes and QR versions.

---

## ⚠️ Limitations and roadmap

This is an academic project, not a hardened production system.

- **Payments are a sandbox.** `gateway/...` is a stand-in page with *Pay* and *Simulate failure* buttons, signed
  with an HMAC secret. Swapping in a real provider (Paymob, Stripe, ...) means replacing
  `PaymentService::start()` and `PaymentService::handleResult()`; nothing else changes.
- **Emails are logged, not sent.** Tickets are written to `storage/mail/notifications.log` and the
  `notification` table. Set `mail.driver` to `mail` to use PHP's `mail()`, or plug in SMTP.
- **QR tokens are random, not signed.** Each ticket carries a 160-bit random token with a unique index and
  single-use enforcement, but the token is stored as-is. HMAC-signing the token (and hashing it at rest) is the
  next step for a real deployment.
- **Holds expire lazily** unless the housekeeping job is scheduled.
- **Single cinema group, seeded demo data.** Branches and halls are data, so adding more is a UI operation.
- **English UI**, EGP prices, Egypt timezone by default — all configurable.
- **No rate limiting beyond the login lockout**, no HTTPS enforcement, no audit log of admin actions.
- Possible next steps: real gateway, SMTP delivery, seat-map zoom for very large halls, refunds to the original
  payment method, loyalty points and snack pre-orders (as suggested in the report's future work).

---

## 📚 References

1. I. Sommerville, *Software Engineering*, 10th ed., Pearson, 2015.
2. R. S. Pressman and B. R. Maxim, *Software Engineering: A Practitioner's Approach*, 8th ed., McGraw-Hill, 2014.
3. Object Management Group, *Unified Modeling Language (UML), version 2.5.1*, 2017.
4. Mermaid diagramming tool documentation — <https://mermaid.js.org/>
5. OWASP Cheat Sheet Series — <https://cheatsheetseries.owasp.org/>

---

<div align="center">

Built for the Software Engineering course at Benha University.
Academic project — please ask the team before reusing the report or its diagrams.

</div>
