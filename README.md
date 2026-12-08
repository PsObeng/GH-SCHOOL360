# GH-SCHOOL360 — School website + management web app for Ghanaian basic schools

One application that serves both:

- **The public school website**: home, about, academics, admissions with online application and status tracking, fees, news, calendar, contact, report-card verification and a privacy notice.
- **The school management system**: Creche → Nursery → KG → Primary (B1–B6) → JHS (B7–B9). It covers admissions, pupils and guardians, timetables, attendance, assessment and report cards, promotion, fees with Mobile Money, SMS, health, welfare and safeguarding, staff, transport, library, inventory, reports and an audit trail.
- **A parent and pupil portal**: results, attendance, homework, fees with MoMo payment, and event consent.

It was built from the GH-SCHOOL360 single-file specification (`GH-SCHOOL360_School_Management_System.html`). That prototype runs in the browser on local storage; this build turns it into a multi-user, server-backed system with the same modules, roles and rules.

## Stack — and a deliberate deviation

| | Specification prototype | This build |
|---|---|---|
| Runtime | Single HTML file, browser `localStorage` | **Plain PHP 8.0 + MariaDB 10.4 on XAMPP (Apache)** |
| Dependencies | none | **none** — no Composer, no framework, no CDN |
| Data | one browser, one user | shared database, many users, role-based access |

**Why the stack differs from the prototype:** a school needs many staff and parents working on the same data at the same time. It also needs fees and results that cannot be altered on one person's laptop, and SMS and MoMo integrations that need a server. The XAMPP/PHP/MariaDB stack runs on the cheapest Ghanaian shared hosting and on a single office PC. It is easy for local developers to maintain.

The front end needs no JavaScript to work. JavaScript only adds conveniences such as filters, live mark totals, "mark all present" and theme switching.

## Install (Windows + XAMPP)

1. Put this folder at `C:\xampp\htdocs\school360` and start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Create the database with demo data:
   ```
   C:\xampp\php\php.exe C:\xampp\htdocs\school360\database\install.php --fresh
   ```
   Options:
   - `--empty`: schema only, with no demo data.
   - `DB_NAME=other_db`: install into a different database.
3. Open **http://localhost/school360/**.

If you install under a different folder, change `base_path` in `config.php` and `RewriteBase` in `.htaccess`.

### Demo accounts (demo data only — change or remove before real use)

| Who | Username | Password |
|---|---|---|
| Super administrator | `admin` | `school123` |
| Proprietor / Headteacher / Coordinator | `proprietor` / `head` / `coordinator` | `school123` |
| Administrator (office) | `office` | `school123` |
| Bursar / Accountant / Auditor | `bursar` / `accountant` / `auditor` | `school123` |
| Class teacher (Primary 4) / Maths teacher | `teacher` / `maths` | `school123` |
| Nurse / Welfare lead / Librarian / Transport | `nurse` / `welfare` / `librarian` / `transport` | `school123` |
| Parent (two children) | `0244000001` | `parent123` |
| Pupil (JHS) | `pupil` | `pupil123` |

The demo school is **Hansua Model School, Techiman (Bono East)**. It has 270 pupils, two academic years, 60 days of registers, published and in-progress results, invoices, MoMo payments awaiting verification, and welfare and clinic records. All names and numbers are fictitious.

## Going live — checklist

1. Create `config.local.php` (denied by `.htaccess`) and set the values below. It returns an array that overrides `config.php`, for example:
   ```php
   <?php return ['env' => 'production', 'demo_mode' => false, 'app_secret' => 'long-random-string',
     'db' => ['host' => '127.0.0.1', 'port' => '3306', 'name' => 'gh_school360', 'user' => 'school', 'pass' => '…'],
     'sms' => ['driver' => 'arkesel', 'sender_id' => 'YOURSCHOOL', 'api_key' => '…']];
   ```
   - `env => 'production'` hides error details.
   - `demo_mode => false` removes the demo banner and the MoMo sandbox.
   - Set a long random `app_secret`.
   - Give the database user a password.
2. Install with `--empty`. Then, in **School settings**, enter the school details, the years and terms, and the rules. Create staff logins in **Users & roles**.
3. **SMS**: the `log` driver keeps every message in *Messages & SMS → Outbox* and marks it Sent without contacting anyone. Set `sms.driver` to `arkesel` (needs `api_key`) or `hubtel` (needs `client_id` and `client_secret`), and register your sender ID with the provider.
4. **Mobile Money in the portal**: in demo mode, *Pay with Mobile Money* creates a Pending payment and shows a sandbox approval page. For real collections, connect a provider such as the Hubtel or MTN MoMo collection API. Its callback must call `Finance::confirmed()` after setting the payment to `Successful` (see `portal_sandbox()` in `app/controllers/portal.php`). Office MoMo and bank payments always stay **Pending** until an accountant matches the reference on the statement.
5. Serve over **HTTPS**. Back up the database daily (`mysqldump gh_school360`) and keep a copy off-site.
6. Delete all demo accounts if you ever loaded demo data.

## How it is organised

```
index.php                 front controller (route table, CSRF on every POST, error handling)
config.php                defaults; secrets via env vars or config.local.php
app/bootstrap.php         session, autoload of libs and services
app/lib/                  db, security (CSP, CSRF, throttling, hash-chained audit), helpers, rbac, view (+ SVG charts)
app/services/             business rules — Admissions, Attendance, Results, Finance, Messaging, Operations
app/controllers/          public site, staff app (/app/<module>), portal, print
app/views/                layouts, public, app, portal, print
assets/                   css/app.css (Kente design, light/dark, print), js/app.js, crest
database/                 schema.sql, seed.php (demo school), install.php
tests/                    smoke.sh, flows.sh, academic.sh, run.sh
```

## Rules the system enforces

- **Roles** follow the specification: Super admin, Proprietor, Headteacher, Coordinator, Administrator, Class teacher, Subject teacher, Bursar, Accountant, Nurse, Welfare lead, Librarian, Transport officer, Auditor (read-only), Parent and Pupil.
  - Teachers see only their own classes.
  - Parents see only their linked children; a guardian link can be *restricted* by a court order.
- **Separation of duties**:
  - A cashier cannot verify or reverse their own payment, or approve their own day-closing.
  - Nobody approves an expense, a discount or a leave request of their own.
  - Bulk messages above the threshold need the headteacher's approval.
  - Attendance corrections need approval.
- **Results** move through these stages: Draft → Teacher Submitted → Reviewed → Approved → Published → Locked.
  - Published marks change only through an *amendment* with a reason.
  - Report cards publish only when every subject sheet is published.
  - Each card carries a verification code that anyone can check at `/verify`.
- **Assessment**: CA 50% + exam 50% by default (configurable). JHS uses the 1–9 grading scale and Primary uses A–F. Creche and Nursery use developmental ratings, not scores.
- **Promotion**: by default a pupil needs an average of at least 40% and attendance of at least 70%, with an 8-point conditional band. The steps are Calculated → Teacher recommended → Reviewed → Approved → Applied. Activating the new academic year then moves pupils into their new classes.
- **Fees**:
  - Money is stored in pesewas and never edited. Corrections are made by credit note, cancellation of an unpaid invoice, reversal or refund, and each needs a reason.
  - A reference number is accepted only once.
  - Younger siblings get a 5% tuition discount.
- **Exits** need academic, finance, library and assets clearance before a transfer certificate is issued.
- **Privacy**: Ghana's Data Protection Act, 2012 (Act 843).
  - Safeguarding cases are visible only to the safeguarding lead, the reporter and the assignee, and every view is logged.
  - Every change is written to a SHA-256 hash-chained audit trail, verifiable under *Audit trail → Verify chain integrity*.
- **Calendar**: registers are not expected at weekends, on public holidays (e.g. Farmers' Day), during mid-term breaks or outside term.

## Tests

With XAMPP running, in Git Bash:

```
bash tests/run.sh
```

The script does the following, in order:

1. Lints every PHP file.
2. Signs in as every role and loads every page; any PHP warning or non-200 response fails the run.
3. Runs about 30 write flows over HTTP: payments, verification, day closing, expenses, reminders, message approval, welfare, clinic, library, users, the MoMo sandbox, consent, access control, CSRF, the audit chain, registers and corrections, the mark-sheet lifecycle with amendment, report publishing, promotion and homework.
4. Reinstalls the demo data.
