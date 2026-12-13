# Lavage Auto — Quotation Generator

Lavage Auto is a local web application for a car-washing business. Customers browse products and services, preview a price, save a quotation, and view, print, or download its proforma. The website is in French.

Roman Salamzada developed this project for **BTS SIO SLAM** (*Services Informatiques aux Organisations, option Solutions Logicielles et Applications Métiers*). It demonstrates PHP and MVC, relational data access with PDO, form validation, JavaScript interactions, business rules and transactions, defensive programming, document generation, and Git.

[Installation](#installation-on-xampp) · [Usage](#usage) · [Architecture](#architecture) · [Database](#database) · [Defensive controls](#defensive-controls) · [Verification](#verification-and-limitations) · [Learning guide](#learning-guide)

## Project scope

| Page | Purpose |
| --- | --- |
| Accueil | Links to both catalogues and the quotation form |
| Nos prestations | Lists five car-washing services with illustrations, characteristics, and prices |
| Nos produits | Lists six car-care products with illustrations, characteristics, and prices |
| Faire un devis | Collects name, address, telephone number, and email, then previews a selected product or service |

The teacher's brief calls for these four pages, a JavaScript-driven quotation form with a product quantity, and a proforma as a page, a downloadable document, or both. This project provides both. The student also approved persistent quotations, session-based document access, repeat-submission protection, and browser printing. Accounts, shopping carts, payments, stock management, and administration are outside the quotation project scope.

## Technology

| Component | Verified version or role |
| --- | --- |
| XAMPP on Windows | Standard local Apache and MariaDB installation |
| PHP | 8.2.12, 64-bit |
| Apache | 2.4.58 on port 80 |
| MariaDB | 10.4.32 on port 3306 |
| PDO | Prepared SQL and transactions |
| HTML5, CSS3, JavaScript | Server-rendered pages, responsive styling, and a dynamic quotation form |
| Composer | 2.10.3, run as a local PHAR |
| Dompdf | 3.1.6 for PDF attachments |
| Git | Version control |

The Composer manifest declares PHP `^8.2`. Use a 64-bit PHP runtime because the supported price and quantity ranges can produce totals beyond a 32-bit integer. The application explicitly requires `PDO`, `pdo_mysql`, and `mbstring`. The installed dependency checks also require `dom` and `iconv`. Standard PHP facilities used by the application, including sessions and `ctype`, were available in the verified XAMPP distribution. The PHP and JavaScript run without frameworks. Node.js was used only for JavaScript syntax verification.

## Installation on XAMPP

### 1. Start XAMPP

Place the project in `C:\xampp\htdocs\lavage-auto-devis`. Start **Apache** and **MySQL** in the XAMPP Control Panel. Run the following commands in PowerShell from the project directory. Git is useful if obtaining the project from a repository.

### 2. Initialize an empty database

> **First installation only.** Use a new empty database. Reimporting these scripts into an existing populated database requires an appropriate maintenance plan.

Use the XAMPP MariaDB client. Run each line in order and stop if a command reports an error.

```powershell
$mysql = 'C:\xampp\mysql\bin\mysql.exe'
& $mysql --user=root --default-character-set=utf8mb4 --execute="CREATE DATABASE lavageauto CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
& $mysql --user=root --default-character-set=utf8mb4 --database=lavageauto --execute="SOURCE Database/schema.sql"
& $mysql --user=root --default-character-set=utf8mb4 --database=lavageauto --execute="SOURCE Database/migration_001.sql"
& $mysql --user=root --default-character-set=utf8mb4 --database=lavageauto --execute="SOURCE Database/seed.sql"
```

[schema.sql](Database/schema.sql) creates the base tables and quantity triggers. [migration_001.sql](Database/migration_001.sql) adds the historical fields and price checks and extends the telephone field. [seed.sql](Database/seed.sql) loads six products and five services.

### 3. Check the PDO settings

[Config/database.php](Config/database.php) uses `localhost:3306`, the `lavageauto` database, and `utf8mb4`. The verified educational setup used the local XAMPP `root` account with an empty password. Keep this configuration restricted to the local exercise. PDO raises exceptions, returns associative arrays, uses native prepared statements, and enables `STRICT_TRANS_TABLES` for its own connection.

### 4. Install the locked PHP dependencies

[composer.json](composer.json) declares the dependencies. [composer.lock](composer.lock) records the exact versions. Composer installs them in the ignored `vendor/` directory and generates `vendor/autoload.php` so the application can load Dompdf.

Use these commands when Composer is on `PATH` and the intended PHP runtime is selected.

```powershell
composer install --no-dev --prefer-dist
composer check-platform-reqs --no-dev
composer audit --locked --no-dev
```

Alternatively, run a local Composer PHAR with XAMPP PHP. Replace the PHAR path with its location on your computer.

```powershell
$php = 'C:\xampp\php\php.exe'
$composer = 'C:\path\to\composer.phar'
& $php $composer install --no-dev --prefer-dist --no-interaction --no-plugins --no-scripts
& $php $composer check-platform-reqs --no-dev
& $php $composer audit --locked --no-dev
```

### 5. Open the application

Open [http://localhost/lavage-auto-devis/](http://localhost/lavage-auto-devis/). An isolated copy also worked at [http://localhost/lavageAuto/](http://localhost/lavageAuto/) from `C:\xampp\htdocs\lavageAuto`. The application uses relative URLs under standard XAMPP. The verified Apache setup used port 80 and read the project's `.htaccess` under `htdocs`.

## Usage

1. Open **Faire un devis** and enter a name, first name, address, telephone number, and email address. Use synthetic contact information for demonstrations.
2. Select **Produit** or **Prestation**. PHP has already loaded the catalogue into escaped HTML templates. [devis.js](Public/js/devis.js) fills the article list, clears the previous selection when the category changes, and displays the selected item and estimated amounts. These updates use the data already present on the page.
3. For a product, enter a positive integer quantity. A service uses one unit. For example, select **Coffret lavage prémium** and enter `2`. The estimate is **42,00 € HT**, **8,40 € TVA**, and **50,40 € TTC**.
4. Click **Établir le devis**. The browser sends a regular POST. PHP validates the request, checks the price against MariaDB, computes the official totals, and saves the quotation.
5. The browser follows a **303 See Other** redirect to the saved proforma. Use **Imprimer le devis** or **Télécharger le PDF** from the authorized browser session. The quotation URL requires that session to open.

## Architecture

Lavage Auto uses strict **Model–View–Controller (MVC)**. Its procedural controllers, explicit includes, and ordinary PDO models follow the style of [GSB ApplicationFrais](https://github.com/HajiKing-ops/ApplicationFrais), a programming reference for the student.

```text
Browser → index.php → Controller → Model → PDO / MariaDB
Browser ← View      ← Controller ← Model ← PDO / MariaDB
```

- **Models** retrieve catalogue and quotation data, calculate official totals, and save both quotation records in one transaction.
- **Views** render the French pages and shared proforma, with escaping for text and attributes.
- **Controllers** validate requests, call models, prepare view data, manage quotation sessions, authorize documents, and coordinate PDF responses.

The homepage can render directly from its controller and view. Configuration, static assets, SQL scripts, and Composer dependencies support the three MVC layers.

### Project structure

```text
lavage-auto-devis/
├── Config/
│   ├── config.php
│   ├── database.php
│   └── session.php
├── Controllers/
│   ├── controleurAccueil.php
│   ├── controleurDevis.php
│   ├── controleurPrestation.php
│   └── controleurProduit.php
├── Database/
│   ├── schema.sql
│   ├── migration_001.sql
│   └── seed.sql
├── Models/
│   ├── devisModel.php
│   ├── prestationModel.php
│   └── produitModel.php
├── Public/
│   ├── css/
│   │   ├── proforma.css
│   │   └── style.css
│   ├── images/
│   │   ├── entretien.jpg
│   │   └── lavage.jpg
│   └── js/
│       ├── devis.js
│       └── imprimer.js
├── View/
│   ├── accueil.php
│   ├── confirmationDevis.php
│   ├── devis.php
│   ├── prestations.php
│   ├── produits.php
│   └── layouts/
│       ├── documentDevis.php
│       ├── footer.php
│       └── header.php
├── .gitignore
├── .htaccess
├── AGENTS.md
├── composer.json
├── composer.lock
├── index.php
└── README.md
```

[Config/config.php](Config/config.php) defines the tax rate, integer limit, form lifetime, and session revision. [Config/session.php](Config/session.php) sets up session cookies for quotations. [controleurDevis.php](Controllers/controleurDevis.php) coordinates the form, saving, and document requests. [confirmationDevis.php](View/confirmationDevis.php) wraps the shared quotation document with browser actions. [.htaccess](.htaccess) controls Apache access, and [AGENTS.md](AGENTS.md) records development conventions.

### Routes

[index.php](index.php) uses a `switch` to map a fixed set of page names to fixed controller paths. A missing `page` parameter selects the homepage.

| Route | Behavior |
| --- | --- |
| `index.php` or `index.php?page=accueil` | Homepage |
| `index.php?page=produits` | Product catalogue |
| `index.php?page=prestations` | Service catalogue |
| `index.php?page=devis` | GET displays the form. POST validates and saves a quotation |
| `index.php?page=devis&id=ID` or `index.php?page=devis&id=ID&format=html` | Session-authorized HTML proforma |
| `index.php?page=devis&id=ID&format=pdf` | Session-authorized PDF attachment |

Document GET and HEAD requests are read-only and use the same authorization checks. Quotation errors include `403` for an invalid or expired form token, `404` for an unavailable document, `405` for an unsupported method, `409` for a stale price or incomplete or inconsistent saved document, and `422` for invalid form values. Malformed requests can return `400`, and unexpected failures return a generic `500` response.

## Database

The `lavageauto` schema preserves the original table names and keys.

| Table | Primary key | Purpose and relationships |
| --- | --- | --- |
| `produit` | `idProduit` | Product name, characteristics, quotation description, unit price, and illustration path |
| `prestation` | `idPrestation` | Service name, characteristics, quotation description, unit price, and illustration path |
| `deviProfoma` | `idDeviProfoma` | Quotation header with customer fields `nom`, `prenom`, `adresse`, `telephone`, `mail`, and archived values |
| `Asso_3` | (`idPrestation`, `idDeviProfoma`) | Service quotation line. Foreign keys to `prestation` and `deviProfoma`. Stores `deviPrix` |
| `Asso_4` | (`idDeviProfoma`, `idProduit`) | Product quotation line. Foreign keys to `deviProfoma` and `produit`. Stores `quantite_` and `deviPrix` |

```text
prestation 1 ── many Asso_3 many ── 1 deviProfoma
produit    1 ── many Asso_4 many ── 1 deviProfoma
```

Customer details belong to the quotation header. The foreign keys link each line to a catalogue item and header. The application enforces one article per quotation by inserting either a product line or a service line.

All five tables use InnoDB. Four `CHECK` constraints reject negative prices in the catalogues and association tables. The `verifier_quantite_insert` and `verifier_quantite_update` triggers reject `NULL`, zero, and negative product quantities before an insert or update. PHP validates the quantity before writing.

### Historical values

The header keeps `creeLe`, `nomArticle`, `descriptionArticle`, `tauxTvaBp`, `totalHtCentimes`, `tvaCentimes`, and `totalTtcCentimes`. The association's `deviPrix` is the accepted unit price. The creation timestamp is stored in UTC and displayed in Europe/Paris time. The document reads archived values, checks their consistency using the saved price, quantity, and VAT rate, and rejects incomplete or inconsistent amounts without changing them.

### Money and transactions

The student approved two educational assumptions beyond the brief: catalogue prices are before tax (HT), and initial VAT is **20%**. The calculation uses integer cents and stores the tax rate in basis points. A rate of 2,000 basis points means `2000 / 10000 = 20%`. VAT rounds half up to the nearest cent. Splitting large amounts before multiplication keeps the intermediate arithmetic within the supported integer range.

```text
Total HT  = unit price HT × quantity
VAT       = total HT × VAT rate, rounded to the nearest cent
Total TTC = total HT + VAT
```

For **Coffret lavage prémium × 2**, the unit price is **€21.00**, total HT is **€42.00**, VAT at **20%** is **€8.40**, and total TTC is **€50.40**. The website formats these amounts in French. JavaScript gives an estimate only when it can represent the result exactly. PHP calculates and stores the official amounts.

[devisModel.php](Models/devisModel.php) starts a transaction with `beginTransaction()`, locks the article with `SELECT FOR UPDATE`, and compares the expected price to the database price. If they match, it calculates the amounts, inserts the header, obtains the new ID through `lastInsertId()`, and inserts the appropriate line. `commit()` saves both rows together. `rollBack()` cancels an active transaction on failure so a quotation cannot be left without its line.

## Proforma, printing, and PDF

The controller retrieves authorized saved data and passes it to [documentDevis.php](View/layouts/documentDevis.php). This shared fragment supplies the content for all three outputs.

```text
Saved quotation → shared document fragment
                  ├─ Browser HTML
                  ├─ Browser print output
                  └─ Dompdf attachment
```

The browser wrapper provides the action buttons. [imprimer.js](Public/js/imprimer.js) calls `window.print()`, and [proforma.css](Public/css/proforma.css) hides website controls when printing and defines the A4 layout. The controller loads Dompdf for PDF requests and returns an attachment such as `devis-42.pdf`. All document actions leave the saved quotation unchanged.

## Defensive controls

| Area | Measures |
| --- | --- |
| Database and form | Prepared statements, bound parameters, fixed SQL, and validation of contact fields, category, ID, quantity, and database column lengths of 50, 50, 100, 35, and 150 characters for name, first name, address, telephone, and email respectively. The telephone rule accepts 4–15 digits with common separators and an optional leading plus sign. This is an application decision |
| Rendering | `htmlspecialchars()` for text and attributes, `textContent` for dynamic display, and an allowlist for local catalogue images |
| Form and access | Random session-based CSRF tokens checked with `hash_equals()`, ownership checks before reading a quotation, and shared authorization for HTML, PDF, and HEAD |
| Repeat submissions | The completed form token retains its quotation ID. PHP's session lock protects the normal submission sequence, and the 303 redirect makes a page refresh a read |
| Session cookies | Cookie-only session IDs, strict mode, HttpOnly, SameSite=Lax, a project-relative cookie path, Secure on HTTPS, and `Cache-Control: no-store` for session-backed quotation responses |
| PDF | Remote resources, embedded PHP, and embedded JavaScript are disabled. The renderer restricts document resource protocols and local file access, uses a fixed local stylesheet, and returns a generic error if generation fails |
| Apache | Local access, disabled directory listings, and an allowlist for the root entry point and public assets. Internal source, SQL scripts, Git metadata, and Composer files are protected |

### Session lifecycle and maintenance

During quotation requests, the application expires unused forms that are at least two hours old and whose PHP session is still active. Completed form tokens stay for the session lifetime to support authorized document access and normal retries. Independent forms can create independent quotations.

```php
const DUREE_FORMULAIRE_DEVIS = 2 * 60 * 60;
const REVISION_SESSION_DEVIS = 2;
```

The revision changes the application's session cookie name. Old server-side session data can still exist, so the revision is one part of a maintenance procedure. Keep the application unavailable during a restoration or reset, effectively invalidate old sessions using an application-scoped procedure, and increase the revision to a value never used by that installation before reopening. Preserve the newer revision when restoring source or database backups. Customers need fresh sessions and forms, and previously authorized links can become unavailable. Verify the exact session invalidation procedure before any real restoration. A database restoration was outside the verification.

## Troubleshooting

| Symptom | Check |
| --- | --- |
| Site unreachable or page missing | Confirm Apache is running and the URL matches the folder under `htdocs` |
| Database connection error | Confirm MariaDB is running and review `Config/database.php` for the host, port, account, and database name |
| Empty catalogue | Confirm the selected database contains the expected rows. For a new empty installation, review the SQL import sequence |
| Missing `vendor/autoload.php` or PDF unavailable | Check that the local Composer installation finished and that platform requirements pass. Refer to the private Apache/PHP log for PDF errors |
| Expired or invalid form | Open a fresh quotation form in the same browser |
| Saved quotation unavailable | Open it in the browser session that created it while that session is still active |

## Verification and limitations

Stage 11 used ordinary functional tests with synthetic data and a defensive source-code review.

| Verification category | Result |
| --- | --- |
| Executed acceptance cases | 125 passed, 0 failed |
| Configuration and syntax checks | 27 passed, 0 failed |
| Source-review findings corrected | 4 |
| Residual design or operational findings | 4 |
| Explicitly unexecuted verification conditions | 7 |

Acceptance scenarios and configuration checks were counted separately. Static findings and earlier test runs are outside those totals. Coverage included the teacher's requirements, all eleven catalogue items, the dynamic form, validation, exact calculations, transactions and rollback, historical consistency, session handling, document authorization, HTML, print and PDF output, responsive layouts, Apache access rules, and the alternate XAMPP directory. Composer's audit reported no known advisories for the locked dependencies during verification.

The four corrections added pending-form expiry, a maintenance revision for the cookie namespace, full checks of archived totals, and clearer PDF errors with output buffering. The database comparison confirmed five tables, five primary keys, four foreign keys, four price checks, two quantity triggers, six products, and five services. All synthetic quotation records were removed by identifier. Table and trigger definitions and data checksums matched the baseline. The quotation auto-increment counter advanced during testing.

- The catalogue uses shared illustrations. Screenshots and synthetic PDFs produced during testing were kept outside the repository.
- This is a local educational application. Quotation access depends on the originating PHP session. Repeat-submission protection is session-scoped, and an interruption between database commit and session persistence can leave a saved quotation without its retry mapping.
- Database restoration requires the session maintenance procedure above. Extreme monetary combinations can exceed the browser's safe integer range. The form clears the estimate and disables submission in those cases.
- Chrome and Dompdf can paginate long documents differently. Physical printing, live HTTPS, access from another machine, a full fresh database import, actual database restoration, simulated server interruption, and forced internal renderer failures were outside final testing. Ordinary missing-resource PDF failures were verified. The project has no production security certification.

## Learning guide

| Start with | What to study |
| --- | --- |
| [Config/database.php](Config/database.php) and [index.php](index.php) | Creating a PDO connection and routing requests with a switch |
| [produitModel.php](Models/produitModel.php) and [prestationModel.php](Models/prestationModel.php) | Classes, constructors, SELECT statements, and bound parameters |
| [controleurProduit.php](Controllers/controleurProduit.php) and [produits.php](View/produits.php) | Passing model data to a view, looping over rows, and escaping HTML |
| [devis.js](Public/js/devis.js) and [devisModel.php](Models/devisModel.php) | DOM events, calculation previews, authoritative integer arithmetic, and transactions |
| [Config/session.php](Config/session.php) and [controleurDevis.php](Controllers/controleurDevis.php) | Cookies, CSRF, session authorization, and HTTP responses |
| [documentDevis.php](View/layouts/documentDevis.php) and [proforma.css](Public/css/proforma.css) | A reusable document template, responsive layout, and print rules |

The project was developed through separate local Git commits. Earlier implementations remain in Git history.

## Author

**Roman Salamzada** — BTS SIO SLAM student. Lavage Auto is an educational software development project. A project license has yet to be declared.
