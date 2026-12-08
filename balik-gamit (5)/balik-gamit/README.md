# Balik-Gamit: Lost and Found System
PHP (PDO) + MySQL/MariaDB + HTML + CSS + JavaScript. No frameworks. Requires PHP 8.0 or newer.

## Prerequisites
- XAMPP (or any Apache + PHP 8.0+ + MySQL/MariaDB stack). PHP extensions needed: `pdo_mysql`, `fileinfo`, `mbstring` (all on by default in XAMPP).
- A browser. No Composer, npm or internet connection is needed.

## Setup with XAMPP
1. Copy the `balik-gamit` folder into `C:\xampp\htdocs\`.
2. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. Go to http://localhost/phpmyadmin, open **Import**, choose `database/balik_gamit.sql`, and click **Import** (or Go).
   This creates the `balik_gamit` database, its four tables, the categories and the two demo accounts.
4. *(Optional)* Import `database/sample_data.sql` the same way to add a few sample reports and one pending claim for the demo.
5. Open http://localhost/balik-gamit/ and log in with a demo account (below).

### Connection settings
`config/db.php` uses the XAMPP defaults: host `localhost`, database `balik_gamit`, user `root`, **empty** password.
If your MySQL has a password or runs elsewhere, edit the four `define(...)` lines at the top of that file
(or set the `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` environment variables).

### Without XAMPP (PHP built-in server)
```
mysql -u root < database/balik_gamit.sql
php -S localhost:8080        # run inside the balik-gamit folder
```
Then open http://localhost:8080/login.php

### Troubleshooting
| Message / symptom | Fix |
|---|---|
| "Database connection failed" | MySQL is not running, the SQL file was not imported, or the password in `config/db.php` is wrong. |
| Photo will not upload | Make sure the `uploads/` folder exists and is writable; photos must be JPG, PNG or WEBP, 2 MB or smaller. |
| "Your form expired..." | Refresh the page and submit again (the security token expired). |
| Blank page after login | Check you are on PHP 8.0 or newer (`php -v`). |

**Keeping existing data?** Do not re-import `balik_gamit.sql` (it erases data). Run `database/upgrade_claims.sql` in phpMyAdmin
instead; it adds the `claims` table and the `share_contact` column to an older database.

**Upgrading from the first version:** delete the old `htdocs\balik-gamit` folder, copy in this one, and
import the SQL again. Importing **erases existing reports**, so export a backup first if you need them.

## Demo accounts
| Role | Email | Password |
|---|---|---|
| Admin | admin@balikgamit.test | admin123 |
| User | user@balikgamit.test | user12345 |

Change these passwords (Profile page) or delete the accounts before real use.
If your MySQL has a password, edit `config/db.php`.

## Menus
- **User:** Browse Items, Report Lost/Found Item, Matched Items, My Claims, History, Profile
- **Admin:** Analytics, Item Verification, Claim Verification, Users, Profile

## How verification works
1. A user submits a report. It is **Pending** and visible only to that user and admins.
2. The admin approves it (it appears in Browse Items) or rejects it with remarks.
3. If the user edits a report, it returns to Pending.
4. The owner or an admin can mark an approved item as returned.

## Claiming an item
1. A user finds an approved, open **found** item that someone else reported (or a found item appears in **Matched Items** for their lost report) and presses **Claim this item**.
2. They describe something only the owner would know (10 to 500 characters). The claim is **Pending** and shows their name and ID number to the reporter and admins.
3. An admin checks it under **Claim Verification** (tabs: Pending, Approved, Rejected, Total claims).
4. **Approve:** the item becomes Returned, the claimant can now see the reporter's contact, and other pending claims on that item are rejected automatically.
   **Reject:** the admin must give a note, and the claimant sees it in **My Claims**.
5. A claimant can withdraw a pending claim. A menu badge on **My Claims** shows decisions they have not seen yet; admins see a badge of pending claims.

Rules: you cannot claim your own report or a lost report, only one pending claim per user per item, an item returned through an approved claim cannot be reopened, and an item with pending claims cannot be deleted.

## Matched items
Open, approved lost and found reports are paired when they share a meaningful word and score 3 or more:
shared words (up to 3), same category (2, not "Other"), shared place word (1), dates within 7 days (1).
Alternative names such as backpack/bag count as the same word. Each user sees only pairs that involve their own reports.

## Contact privacy
A report's contact (phone and email) is shown only to its owner, admins, a claimant whose claim was approved, and,
for a lost report whose owner ticked "let a finder see my contact", a user with a matching open found report.

## Admin extras
- **Analytics:** report totals, still open (and older than 30 days), returned, last 7 days, claims by status, items by category, accounts, recent reports.
- **Users:** **Reset password** creates a temporary password shown once (the account's other sessions end).

## CRUD
| Data | Create | Read | Update | Delete |
|---|---|---|---|---|
| Reports | create.php | index.php, history.php, verification.php, view.php, matches.php, analytics.php | edit.php, verify.php, toggle_status.php | delete.php |
| Claims | claim.php | my_claims.php, claims.php, view.php | claim_decide.php, claim_withdraw.php | (removed with the item or user) |
| Users (name, ID number, email, contact) | register.php, user_form.php | users.php, profile.php | user_form.php, profile.php | user_delete.php (admin) |

## Database tables
- `users` : accounts with unique ID number, role (user/admin) and status (active/disabled)
- `categories` : item categories
- `items` : reports, linked to `users` and `categories`
- `claims` : proof-of-ownership claims on found items, with status pending/approved/rejected/withdrawn

## Demonstration (CRUD walkthrough)
Log in as **user@balikgamit.test** and follow the screenshots in `docs/screenshots/`:

| Step | What to do | Screenshot |
|---|---|---|
| Login | Sign in with the demo user | `01-login.png` |
| **Read** | Browse Items: search, filter by type/category/status, pagination | `02-browse-items-read.png` |
| **Create** | Report Lost/Found Item, fill the form, **Save report** | `03-create-form.png`, `04-create-success-detail.png` |
| PHP validation | Submit a bad form (blank location, no category, future date); PHP lists every error | `05-php-validation-errors.png` |
| Read (own list) | History shows the new report | `06-history-list.png` |
| **Update** | Open the report, **Edit**, change the name, save (goes back to Pending) | `07-edit-form.png`, `08-update-success.png` |
| **Delete** | Press **Delete**; a confirmation dialog appears; confirm | `09-delete-confirmation.png`, `10-delete-success.png` |
| Matching and claims | Matched Items, My Claims | `11-matched-items.png`, `12-my-claims.png` |
| Admin | Log in as **admin@balikgamit.test**: Analytics, Item Verification, Claim Verification, Users | `13` to `16` |

Every change is saved in MySQL: after step Delete, the row is gone from the `items` table
(check with phpMyAdmin or `SELECT * FROM items;`).

## How the code is organized
- **Page files** (`index.php`, `create.php`, `edit.php`, `view.php`, ...) hold one task each: they check access, run the PDO query, then include the layout.
- **`delete.php`, `verify.php`, `claim_decide.php`, `user_delete.php`** are POST-only processing scripts with no HTML; they redirect with a message.
- **`includes/`** holds shared pieces: `functions.php` (helpers, validation, matching), `header.php` / `footer.php` (layout), `item_form.php` (form shared by create and edit).
- **`config/db.php`** is the only place that opens the database connection. **`database/`** has the SQL setup. **`assets/`** has CSS, JavaScript and fonts.
- **JavaScript** (`assets/js/app.js`): delete confirmation dialog, live search filter, description character counter, photo preview and size check, auto-hiding success messages.

## Security included
Hashed passwords, role-based access, prepared statements, output escaping, CSRF tokens,
image type and size checks. The `.htaccess` files work on Apache. Before putting this online,
use HTTPS, a dedicated database user, and stronger login rate limiting.
