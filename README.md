# Lawazem — Laravel procurement workspace

A Laravel 12 application inspired by Lawazem's business purchasing experience, with an original, Modernize-inspired responsive interface. Uses PHP 8.2+, Blade, MySQL, Spatie Laravel Permission 6, and the Stripe PHP SDK. No purchased Modernize theme files are included.

## Run locally

This workspace already has dependencies installed, a generated application key, the original SQLite data, and sample products. MySQL is now configured as the application database. Complete the one-time transfer below before visiting the app.

```sh
php artisan serve
```

Open http://lawaz.test (Valet) or http://localhost:8000 (`php artisan serve`). Register at `/register` to create your own company and start a **14-day free trial**, without a card. For Laravel Valet or Herd, point the site at `public/` and set `APP_URL` to your local URL.

## Switch this workspace to MySQL

The application is configured for MySQL at `127.0.0.1:3306`, database `lawazem`, username `root`, and an empty password. Set `DB_USERNAME` and `DB_PASSWORD` in `.env` if your local server requires different credentials.

Run once in your terminal:

```sh
php artisan config:clear
php artisan lawazem:import-sqlite --create-database
```

The command creates the database when missing, runs migrations, and copies the existing companies, users, password hashes, products, orders, roles, permissions, trial dates, and billing state from `database/database.sqlite`. It refuses to import into populated application tables, verifies row counts, and rolls back data changes on failure. The original SQLite file is unchanged. Sessions and caches are not transferred, so sign in again at http://lawaz.test. Do not register accounts on the new database before importing.

The sandbox could not connect to your local MySQL server, so the actual transfer must be run from your terminal.

## Fresh checkout

Create the MySQL database and configure `.env` before migration:

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

### Frontend assets for production

Production uses the compiled Vite assets committed in `public/build/`. A production checkout includes the manifest and the assets it references, so the server does not need Node or npm.

When frontend source files or dependencies change, run `npm ci` and `npm run build` on your development machine. Commit the updated `public/build/` directory with the source changes, including any generated files Vite removed.

## Included

- Marketing homepage, login, registration, forgot/reset password, and account settings.
- Company workspaces with isolated orders, membership, and roles.
- Four built-in roles plus creation, editing, assignment, and deletion of custom roles through Spatie.
- Dashboard with real database totals, six-month purchasing trends, category breakdowns, and recent orders. Empty states for new companies.
- Searchable, filterable, paginated sample marketplace; session cart and editable quantities.
- Orders with server-calculated prices, 15% sample VAT, delivery information, and approval/decline actions.
- Trial days remaining and server-enforced expiry. Billing, account settings, and logout remain available after expiry; workspace data is preserved.
- Stripe-hosted recurring subscription checkout, billing portal, and signed, idempotent subscription webhooks.
- Responsive sidebar, mobile navigation, accessible forms, password visibility controls, confirmation dialogs, and local assets.

## Roles

| Role | Access |
| --- | --- |
| Admin | Platform subscriptions, users, products, roles, and orders across all companies |
| Owner | All workspace permissions; protected against reassignment and deletion |
| Manager | Dashboard, marketplace, place orders, approve orders |
| Buyer | Dashboard, marketplace, place orders |
| Viewer | Dashboard and marketplace |
| Custom | Any selected workspace permissions |

Roles are scoped to the current company using Spatie teams (`company_id`). Backend middleware enforces permissions independently of navigation visibility. Company Owners cannot edit built-in role permissions; create a custom role instead. Platform administrators can adjust Manager, Buyer, and Viewer permissions, while Owner and Admin remain protected. Users with team or role management permissions are trusted workspace administrators.

## Platform administration

The protected **Admin** role manages all companies from **http://lawaz.test/en/dashboard**. It has a dedicated sidebar and dashboard and remains available independently of customer trials or subscriptions.

After updating the code, run these commands against your configured MySQL database:

```sh
php artisan migrate
php artisan lawazem:admin admin@lawazem.test
```

This grants the existing demo account platform access without changing its password or removing its workspace Owner role. Substitute your own existing account email if preferred. Sign out and sign back in to be redirected to the localized dashboard (`/en/dashboard` or `/ar/dashboard`). From a customer workspace, administrators can also use the **Platform administration** sidebar link.

To create a standalone administrator with no customer company:

```sh
php artisan lawazem:admin your-email@example.com --create --name="Platform Admin"
```

The command prompts for a strong password. Public registration and workspace role forms cannot grant platform access. Platform roles use Spatie's reserved team context `0`; company role assignments remain scoped to their own company IDs. There is no global authorization bypass for administrators on customer routes.

The admin area includes:

- **Overview:** platform totals, recent orders, and administrative activity.
- **Subscriptions:** company details and plans, trial dates, dated complimentary access, suspension/restoration, and Stripe billing portal access. A reason is required for access changes. Complimentary grants never mark a subscription as paid; suspension takes precedence over all customer access.
- **Users:** searchable company accounts; create users in existing companies or create a company and its Owner; update profiles, passwords, and workspace roles; activate/deactivate accounts. Deactivation revokes sessions and remembered sign-ins. Admin accounts cannot be deactivated or deleted here, and the last active company Owner cannot be demoted.
- **Products:** searchable catalog; create/edit product details and prices, categories, SKUs, pack sizes, optional photos, and visibility. Inactive products disappear from the marketplace. Products used in orders cannot be deleted.
- **Roles:** company-specific custom roles and permission editing for Manager, Buyer, and Viewer. Owner and platform Admin permissions are protected. Assigned roles cannot be deleted.
- **Orders:** cross-company order details and validated transitions from pending to approval, processing, shipping, and delivery; rejection/cancellation where allowed. Stored order prices and totals are preserved.

Changes are recorded in `admin_actions` with the acting administrator. Passwords and password hashes are excluded from these records. Product photos use `storage/app/public/products` and the `public/storage` link (`php artisan storage:link` if needed).

The sandbox prevented applying the migration or promotion to the local MySQL server. The commands above must be run locally. Automated admin feature tests use an isolated SQLite test database; no production or demo records are changed by the tests.

## Optional local demo

A local demo workspace has been created with `admin@lawazem.test`, an individually generated password, and clearly named demonstration orders. The password is provided in the task handoff and is not committed to source.

To create another demo workspace:

```sh
php artisan lawazem:demo --email=another@lawazem.test
```

The command prompts for a password. Alternatively add `--generate-password` to print a generated temporary password. Demo creation is restricted to `local` and `testing` environments. A demo account receives the same 14-day trial as a normal registration.

## Subscription behavior

Each company receives exactly 14 days at registration. Access is checked on every protected request, so trial expiry does not depend on a scheduled job. Once the trial expires, choose a subscription to continue. No local button or checkout redirect can activate a paid subscription; a valid webhook must confirm it.

The Starter (SAR 149/month) and Growth (SAR 349/month) prices are **editable example prices** in `config/subscriptions.php`. Both plans currently share the same feature access; plan-specific limits are not implemented.

To enable paid billing:

1. Configure a Stripe account and monthly recurring prices in SAR matching your chosen commercial pricing.
2. Set these variables in `.env`:

   ```dotenv
   STRIPE_SECRET=sk_test_...
   STRIPE_WEBHOOK_SECRET=whsec_...
   STRIPE_STARTER_PRICE=price_...
   STRIPE_GROWTH_PRICE=price_...
   ```

3. Register `https://your-domain/stripe/webhook` for `customer.subscription.created`, `customer.subscription.updated`, and `customer.subscription.deleted`. Configure the endpoint with API version **2024-06-20**, matching the installed SDK's subscription shape (`current_period_end`).
4. Enable Stripe's customer billing portal for invoices, payment methods, plan changes, and cancellation.
5. Set the correct `APP_URL` and run `php artisan config:clear` after configuration changes.

Checkout preserves the existing trial end when at least 49 hours remain. For shorter remaining trials, checkout asks the user to subscribe after expiry, avoiding an early charge or a second trial. Active/trialing subscriptions with a future period end grant access; failed, canceled, or expired subscriptions do not. Scheduled cancellation retains access until the end of the paid period. Existing subscribers are directed to the portal to manage their plan.

Stripe is an implemented integration choice; a provider account and credentials are not included. Real payment and portal calls require network access and were not exercised here. Choose a payment provider supported by your operating country before configuring production billing.

## Password reset email

Local mail defaults to `MAIL_MAILER=log`; reset emails and links appear in `storage/logs/laravel.log`. Configure an SMTP mailer and a real `MAIL_FROM_ADDRESS` for delivered emails. Reset tokens use Laravel's password broker and are single-use. Passwords require eight characters, mixed case, and a number. Authentication and password-reset routes are rate-limited.

## English and Arabic

English and Arabic public pages use /en and /ar, including marketing pages, public forms, and sign-in and password reset flows. An explicit URL locale takes precedence over the saved preference. The supported locales and default are in config/localization.php.

Legacy public GET and HEAD URLs redirect permanently to the default locale and preserve query strings. Existing unprefixed POST URLs remain available for clients with older forms. The language switcher resolves a localized page by route name and preserves its path parameters and query string. Workspace and admin pages retain their existing paths and use the selected session or cookie locale. Stripe webhooks and checkout return paths retain their existing contracts.

Public pages emit localized canonical and alternate URLs. The /sitemap.xml index lists a separate sitemap for each supported language. Authentication and internal preview pages are excluded. English and Arabic share stable public slugs today.

This uses Laravel localization: UI strings live in `lang/en.json` and `lang/ar.json`; framework validation, authentication, password reset, pagination, pluralized team counts, and administrative activity labels live in the corresponding PHP language files. Dates and month names follow the selected language. Database role names, permission identifiers, and order status values remain unchanged.

Company names, custom roles, and entered product content are displayed as entered. Product translations are separate content management work if bilingual catalog content is needed. Language switching requires no additional database migration.

## Validation

```sh
php artisan test
php artisan view:cache
```

Feature tests cover registration, authentication, password reset, trial expiry, paid access, role restrictions, cross-company isolation, cart/order totals, approval transitions, team/custom role management, profile/password updates, and valid/invalid/duplicate/stale Stripe webhooks. Additional admin tests cover platform authorization, scoped role assignment, product management and photos, user deactivation, protected administrators and Owners, order workflow transitions, audited subscription grants/suspension, and command-line admin promotion. All public and authenticated pages are also rendered through Laravel's HTTP kernel.

This execution environment prevented binding a local web server and launching Chromium. Browser screenshots and interactive desktop/mobile verification could not be completed; the PHP rendering and automated feature checks passed.

## Scope and deployment

This is a working procurement application foundation. The catalog is sample data; orders record internal requests and approvals. Supplier fulfillment, product payments, shipping integrations, ERP integrations, and additional Lawazem modules are not connected.

For production, serve only `public/`, use HTTPS, set `APP_ENV=production`, `APP_DEBUG=false`, and secure session cookies; configure real mail and billing, back up the database, and review the example pricing/VAT and workspace terms for your business. Keep `.env` and database files out of version control. Do not deploy the local demonstration database.

## Architecture audit and implementation roadmap

The local baseline is PHP 8.2.32, Laravel 12.70, Spatie Permission 6.25, and Stripe PHP 15.10. Blade serves the public site and application, and the layouts load scripts and styles from `public/`. Vite 7 builds the Vue 3 homepage carousel as a dedicated entry point. Blade renders the banner images, localized copy, and CTA links from the existing homepage editor. Vue mounts when there are multiple banners and receives translated control labels from Blade.

1. **Foundation.** Public routes now resolve locale from the URL and share one set of route declarations. The rollout covers authentication, reset links, quote resumption, form redirects, and localized indexing. Keep using Blade for server-rendered content and shared components. Introduce Vue 3 through Vite for a bounded interactive feature, with Laravel-provided translations and server-side validation and authorization.
2. **Dynamic content.** Extend the existing validated bilingual homepage editor incrementally. Its revision number prevents stale saves, and its singleton JSON row still drives several public pages. Pilot structured pages, locale-specific content and slugs, and typed sections on one landing page. Separate editing from publication with dedicated permissions. Keep catalog and pricing data in their own domains.
3. **SEO and performance.** Canonical URLs, reciprocal alternates, and localized sitemaps are in place. Move page-specific SEO metadata into the publishing workflow as content becomes manageable. Instrument requests before caching. Review the schema check on each homepage content read and the six separate monthly dashboard queries. Cache published content by locale and invalidate it after writes commit. Verify the appropriate queue backend and add retry-safe jobs when email, image processing, or publishing needs them.
4. **Quality and operations.** Expand integration tests around locale routing, publishing, permission boundaries, cache invalidation, and billing. Validate translations and production asset builds in CI. Confirm worker supervision, failed-job alerts, monitoring, backups, and recovery procedures against the actual deployment environment.

### Platform authorization

Spatie uses the `web` guard and reserves team `0` for platform access. Positive team IDs correspond to customer workspaces. The existing protected `Admin` role acts as Super Admin for the explicit platform abilities in `PlatformAccess::PERMISSIONS`. Its Gate hook applies only in platform context. Resource policies still enforce guard, team, and protected-role checks.

Platform administrators can create and edit delegable roles, assign or revoke them by email, and review recorded changes under **Platform roles**. Homepage content, website inquiries, and catalog management each have a separate permission. Platform-role management and user administration are privileged capabilities outside the delegation list. Seed optional **Content Manager** and **Product Manager** defaults with `php artisan db:seed --class=PlatformRoleSeeder`. Re-running the seeder preserves edited roles and assigns no users.

Use permission middleware and Blade `@can` together for new modules. Register platform permissions centrally and add only explicitly approved permissions to the delegation list. Use Spatie role and permission APIs for writes, and invalidate permission caches after committed changes. Record sensitive changes with the actor and affected resource in `admin_actions`.

## Vendor procurement reminders

Both checkout flows create a procurement task and inbox notice per eligible vendor inside the purchase transaction. Existing orders are not backfilled. Vendors can acknowledge receipt from Orders or Procurement notifications. This closes only that vendor's reminders. Leaving the pending order state closes all open reminder tasks for the order. When a vendor no longer owns any line on a pending order, the dispatcher closes that task and starts tasks for newly assigned vendors. The admin stop control records a reason and closes a notification task without modifying order ownership or status.

Run migrations on deployment. Keep the Laravel scheduler running every minute and a queue worker running for immediate WhatsApp dispatch. For local development use separate terminals.

```sh
php artisan schedule:work
php artisan queue:work
```

The scheduled command is `php artisan procurement:tick`. It also processes queued notices if a worker missed dispatch. In-app notices are stored independently of WhatsApp delivery. Admins with order access can manage defaults under Orders → Procurement reminders. The initial notice is immediate. Subsequent reminders default to six hours apart, limited to four, with an admin sidebar alert and priority placement after the third. Tasks expire after 48 hours. Expiry and escalation apply to reminders only. A daily window uses Asia/Riyadh time by default, includes the start and excludes the end. Matching times allow all day. Overnight windows are supported. Missed intervals do not cause catch-up bursts.

### WhatsApp setup

Sending defaults to off. Set the procurement variables listed in `.env.example` using your Meta WhatsApp Cloud API credentials. Supply a supported Graph version including the v prefix, a sender phone number ID, a token, and two approved templates in the configured language. Each template must accept one body text parameter for the order number. Use the vendor's designated WhatsApp field. Store international numbers with country code or Saudi mobile numbers starting with 05.

Register the public HTTPS path `/whatsapp/webhook` for delivery status updates. Configure the verification token and app secret. Set `PROCUREMENT_WHATSAPP_ENABLED=true` after setup, refresh cached configuration and restart workers. Provider acceptance is logged separately from confirmed delivery. Transient failures retry after 5, 10 and 20 minutes by default, capped at six hours per interval. Missing configuration, invalid recipients and permanent failures remain visible in the delivery log. A newer reminder supersedes pending retries for an older notice. An already submitted message cannot be recalled.

Run `php artisan test --filter=ProcurementRemindersTest` to exercise the flow with fake provider responses.
