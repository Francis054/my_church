# My Church

A web app for running a church office. It keeps the members, tithes, dues, events
and announcements in one place, and gives every church its own public website in
its own colours.

![The branding studio, with the controls beside a live preview of the church website](docs/screenshots/branding-studio.png)

## What it does

A church registers, and the person who registers becomes its admin. From the
dashboard the staff keep their records. The public sees the church's website at
`/c/<church-name>`, which fills itself from those records.

Each church chooses how both the dashboard and the website look: logo, cover
photo, two colours, light or dark, heading font and corner style.

## Features

- **Members**: a searchable list with a position filter, a profile page for each
  member, a grouped add and edit form, and a CSV download.
- **Tithes**: record what each member gives, correct or delete an entry, search
  by member and see the total.
- **Dues**: set the amount for a year, record payments, and read the statement
  of who has paid, who has paid part and who still owes. The payment form shows
  what the member still owes, and a payment that would go over is refused.
- **Dashboard**: figures and a monthly chart of tithes and dues. The chart has a
  table view for people who cannot read it. A secretary sees a version with no
  money on it.
- **Events and announcements**: each one is either on the website or for staff
  only.
- **Branding studio**: controls beside a live preview that changes as you choose.
  There are suggested palettes, and any colour can be picked.
- **Church website**: cover, logo, welcome line, about text, service times,
  upcoming events, news, contact details and social links. A church can hide any
  section, and empty sections stay off the page.
- **Staff accounts and roles**: admin, treasurer and secretary (see the table
  below).
- **Light and dark**: the church sets a default, and each person can switch for
  themselves.

### Any colour stays readable

A church may pick yellow, white or black. So the app never uses the chosen colour
directly for text. `resources/js/lib/color.js` works out, from the colour:

- black or white text, whichever reads better on top of it;
- a hover shade;
- a darker or lighter shade of the same hue that reaches a contrast of 4.5 to 1
  as text on the light surfaces and on the dark ones.

## Screenshots

| | |
|---|---|
| ![Dashboard](docs/screenshots/dashboard.png) Dashboard | ![Dashboard in dark mode](docs/screenshots/dashboard-dark.png) Dashboard, dark |
| ![Members list](docs/screenshots/members.png) Members | ![Dues statement](docs/screenshots/dues-statement.png) Dues statement |
| ![Church website](docs/screenshots/church-website.png) Church website | ![Home page](docs/screenshots/home.png) Home page |

<img src="docs/screenshots/church-website-phone.png" alt="Church website on a phone, in dark mode" width="260">

All screenshots show the invented demo church from the seeder.

## Built with

- **Backend**: PHP 8.2 or newer, Laravel 12, Laravel Sanctum (session cookie for
  the website, tokens for other clients), MySQL or MariaDB.
- **Frontend**: Vue 3 with vue-router, built by Vite. Plain JavaScript and plain
  CSS. The only runtime packages are `vue` and `vue-router`: there is no CSS
  framework, no icon package, no web font and no state library.
- **Design**: a small token-based design system in `resources/css` (glass cards,
  a sidebar and topbar shell, light and dark themes). The icon shapes are from
  [Tabler Icons](https://github.com/tabler/tabler-icons) (MIT licence), kept as
  inline SVG paths in `resources/js/lib/icons.js`.

### Security notes

- The server sends a strict Content Security Policy (`style-src 'self'`,
  `script-src 'self'`). The frontend has no inline scripts or styles and never
  uses `v-html`. Church colours are applied through CSS custom properties.
- The API checks the role on every request. The frontend also hides what a role
  cannot use and guards the routes, but only for convenience.
- The CSV download puts a quote in front of cells that start with `=`, `+`, `-`
  or `@`, so a spreadsheet does not run them as formulas.
- Every change and every refused request is written to `storage/logs/security-*.log`
  with the time, person, church and address, never a password. Logs are kept for
  90 days.
- Passwords need 10 characters. On a live site, passwords known from leaks are
  refused too.
- Money is sent as text like `"12.50"` and added up in whole pesewas, never as
  decimal numbers.

## Setup

You need PHP 8.2+, Composer, Node 20+ and a MySQL or MariaDB database.

```bash
composer install
npm install

cp .env.example .env
php artisan key:generate
```

Create an empty database and put its name, user and password in `.env`
(`DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`). Then:

```bash
php artisan migrate --seed   # tables, plus the demo church
php artisan storage:link     # lets uploaded logos and covers be served
npm run build
php artisan serve
```

Open <http://localhost:8000>. If you serve the app on another host or port, add
it to `SANCTUM_STATEFUL_DOMAINS` in `.env`, or signing in will not work.

While you work on the frontend, run `npm run dev` beside `php artisan serve` for
hot reloading.

### Demo accounts

The seeder makes one church, Grace Chapel Demo, with a few members, tithes, dues,
events and an announcement. Its website is at `/c/grace-chapel-demo`.

| Email | Password | Role |
|---|---|---|
| `admin@example.com` | `password` | Admin |
| `treasurer@example.com` | `password` | Treasurer |
| `secretary@example.com` | `password` | Secretary |

The seeder refuses to run in production, because these passwords are public.

## Putting it online

- Set `APP_ENV=production`, `APP_DEBUG=false` and `SESSION_SECURE_COOKIE=true`,
  and serve the site over https only.
- Point the web server at the `public` folder, never at the project folder.
- Put your address in `APP_URL` and `SANCTUM_STATEFUL_DOMAINS`.
- Behind a proxy or load balancer, set Laravel's trusted proxies. Otherwise every
  visitor seems to come from one address and shares one sign-in limit.
- Give the app its own database user, not `root`, and back the database up.

## Tests and checks

```bash
php artisan test               # backend feature tests
npm run lint                   # ESLint
npm run format:check           # Prettier
npm run build                  # production build
```

The backend tests cover sign in, roles, members, giving, branding and events.
The frontend has no automated tests yet (see "Not built yet").

## Roles

| | Admin | Treasurer | Secretary |
|---|:-:|:-:|:-:|
| See the dashboard | yes | yes | yes, without money |
| See members, events and announcements | yes | yes | yes |
| Add, edit and delete members | yes | no | yes |
| Add, edit and delete events and announcements | yes | no | yes |
| Tithes, dues and the dues statement | yes | yes | no |
| Branding, church details and staff accounts | yes | no | no |

## Project structure

```
app/
  Http/Controllers/API/   one controller per resource; validation rules live here
  Http/Middleware/        role check and security headers
  Http/Resources/         the JSON shape of each model
  Repositories/           database work, behind the interfaces in app/Interfaces
  Support/Money.php       pesewa maths on the server
routes/api.php            every API route, grouped by role
tests/Feature/            backend tests

public/theme-init.js      sets light or dark before the first paint

resources/css/
  tokens.css              every colour, radius and spacing value, light and dark
  crystalline.css         the design system: shell, cards, buttons, forms, tables
  extensions.css          app-specific pieces built from the same tokens
  landing.css, site.css, studio.css, giving.css   one file per area

resources/js/
  app.js, router.js       start-up, routes and route guards
  lib/                    plain modules with no components:
    api.js                fetch wrapper: CSRF token, errors, one retry on 419
    session.js            who is signed in, and what their role may do
    color.js              contrast maths for church colours
    branding.js           church choices -> design token values
    theme.js              light or dark, and applying a church's tokens
    money.js, format.js, csv.js, form.js, resource.js, toast.js, confirm.js
  components/             shared pieces: form field, table, dialog, icon, chart
  components/site/        the church website and its live preview
  layouts/                the dashboard shell and the standalone layout
  pages/                  one file per screen
```

## Not built yet

- Resetting a forgotten password by email, and checking that an email address is
  real. Today an admin has to delete and re-create a staff account.
- A second step at sign in (such as a code from a phone).
- Alerts. The security log is written, but nobody is told when something looks wrong.
- Automated frontend tests. The pages were checked by hand and with browser
  scripts, but none of those scripts are in the repository.
- Paging. Every list loads in full, which is fine for hundreds of rows and will
  be slow for many thousands.
- Reports to print or download for tithes and dues. Only the member list has a
  CSV download.
- Photos of members, attendance records and family links between members.
- Giving online. The app records money that was received; it does not take
  payments.
- A custom web address for a church website. Every site lives under `/c/`.
- Email or SMS messages to members.
- Languages other than English.

## Licence

GNU General Public License v3.0. See [LICENSE](LICENSE).
