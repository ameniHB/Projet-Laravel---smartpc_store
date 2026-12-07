# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

# SmartPC Store — project notes

Laravel 13 / PHP 8.3 school project (2 GLID): a PC hardware e-commerce store with Fortify authentication, spatie roles/permissions, a protected admin back-office, a cart and a French-language recommendation chatbot. UI is Bootstrap 5 (CDN) in Blade. UI text, flash messages, comments and PHPDoc are in French (`APP_LOCALE=fr`, `lang/fr`); prices are in Tunisian dinars, displayed as `number_format($price, 3, ',', ' ') . ' DT'`. Runs locally under Laragon (MySQL, see `.env.example`).

## Commands

- First-time setup: `composer run setup`; then `php artisan migrate:fresh --seed` (roles, demo users, catalogue — all seeders are idempotent)
- Dev server + Vite: `composer run dev`
- Tests: `php artisan test --compact`; single file `php artisan test --compact tests/Feature/CartTest.php`; single test `--filter="merges the guest cart"`
- Format: `vendor/bin/pint --dirty --format agent`

Tests run on in-memory SQLite (`phpunit.xml`), while dev uses MySQL — raw SQL (e.g. `whereRaw('LOWER(...)')` in `ProductService`) must stay portable across both. Laragon's PHP 8.3 does not enable `pdo_sqlite` by default; without it every DB test fails with "could not find driver".

## Architecture

- **Two parallel storefronts.** `HomeController::ProductList/ProductDetail` (routes `/`, `products/{product}`, names `product.*`) is the older simple listing; `ProductController` (`/catalogue`, names `catalogue.*`) is the filtered catalogue. Both render `products/index` and `products/show`, but pass different variables (`catalogue` also passes `categories`, `brands`, `criteria`) — keep the views tolerant of both.
- **Auth (Fortify)**: features in `config/fortify.php` (registration, password reset, profile/password update, 2FA with confirm + confirmPassword, passkeys; email verification off). Views are wired in `FortifyServiceProvider` to `resources/views/auth/*`, built from the Blade components `x-auth-card`, `x-form`, `x-input` (supports error `bag`), `x-button`, `x-checkbox`; `components/passkey-script` is a dependency-free WebAuthn client. `AccountController` + `account/show` is the "Mon compte" page (profile, password, 2FA, passkeys); Fortify status strings are mapped to French messages in that view.
- **Roles (spatie)**: `RolePermissionSeeder` holds the permission/role matrix (`admin` = all; `manager` = category/product manage + order.view + order.manage; `support` = order.view + review.moderate; `customer` = none). `CreateNewUser` assigns `User::CUSTOMER_ROLE` with `Role::findOrCreate`, so registration works even on an unseeded DB. Middleware aliases `role`/`permission`/`role_or_permission` are registered in `bootstrap/app.php`.
- **Admin** (`admin.` prefix, `auth` + `permission:category.manage` / `permission:product.manage` / `permission:order.view`, and `permission:order.manage` on `admin.order.update-status`): resource controllers in `app/Http/Controllers/Admin` with singular route names `admin.category.*` / `admin.product.*`; views in `resources/views/admin/`. Header and admin sidebar links are gated with `@can`. `resources/views/errors/403.blade.php` is the French 403 page.
- **Cart** (`CartController` → `CartService`): guests keep `[product_id => qty]` in the session key `cart`; logged-in users use `Cart`/`CartItem` rows. A `Login` event listener in `AppServiceProvider` merges the session cart into the DB cart (capped by stock, unavailable products dropped). `AddToCartRequest::after()` checks `Product::isPurchasable()` and that cart qty + requested qty ≤ stock. The header count comes from a `View::composer('header')`. Reusable button: `<x-add-to-cart :product="$product" [with-quantity] />`.
- **Orders / checkout** (`OrderService`, auth required): cash on delivery is the only payment method (`Payment::METHOD_CASH_ON_DELIVERY`, enforced by `CheckoutRequest`). `placeOrder()` runs in a transaction with `lockForUpdate`, re-checks availability/stock (errors under the `cart` key), freezes `unit_price` on `order_product`, decrements stock, creates a pending `Payment`, saves the default `Address`, then clears the cart. Statuses and allowed transitions are constants on `Order` (`STATUS_TRANSITIONS`); `changeStatus()` marks the payment paid on `delivered` and restocks + cancels the payment on `cancelled`. Customers see only their own orders (`OrderPolicy`, 404 otherwise) and may cancel only while pending. The shipping address is stored on the order itself (`shipping_*` columns).
- **Chatbot** (`/chatbot`, open to guests; `POST /chatbot/message` is `throttle:20,1`):
  - `ChatbotController::send` validates via `SendChatMessageRequest` and returns JSON (`reply`, `criteria`, `recommendations[]` with `id`, `name`, `price`, `price_formatted`, `image_url`, `score`, `reason`, `url`, `add_to_cart_url`); non-JSON posts redirect back to the page (no-JS fallback). The page script is `resources/js/chatbot.js` (Vite input, loaded only on that page via `@push('head')`); the server-rendered card `chatbot/partials/recommendation` and the JS card builder must stay in sync.
  - Conversation ownership: guests are keyed by a UUID in session (`ChatbotController::SESSION_KEY`), not the session ID, so it survives login regeneration. The `Login` listener in `AppServiceProvider` attaches that guest conversation to the user. Logged-in users always see their own latest conversation (`whereBelongsTo`); guests only see conversations with `user_id = null`.
  - `ChatbotService::handleMessage()` stores the user message, criteria, `ProductRecommendation` rows and the assistant reply.
  - `OpenAIService`: every API call goes through `chatCompletion()`, which returns null (and logs a warning) when there is no key, on connection errors or on any non-2xx status; callers then use `fallbackCriteria()` (regex + synonyms: budget in DT, RAM/storage, laptop/pc/component, RTX/GTX, gaming/programmation/montage…) and a locally built reply. `NO_MATCH_REPLY` is the "Aucun produit correspondant…" message.
  - `ProductRecommendationService::recommend()` only considers available products (`status`, `stock > 0`) and scores them out of 100 (budget 30, CPU 20, RAM 20, storage 15, GPU/usage 15). Products above 115 % of `max_price` are dropped, and when the type/brand/keyword filters match nothing, only products satisfying at least one criterion are kept — so an unmatched request yields no recommendation instead of the whole catalogue.
  - Tests set `services.openai.key` to null and use `Http::preventStrayRequests()` / `Http::fake()`; `TestCase` calls `withoutVite()`.
- **Schema evolution:** the original course tables were extended in the `2026_11_28_*` migrations (brands, sku, `product_type`, `status`, specifications, images, carts, payments, reviews, addresses, chatbot tables) and `2026_12_06_*` (2FA columns, passkeys, permission tables, checkout columns on `orders` + `order_product.unit_price`). Never edit old migrations; add new ones, guarding with `Schema::hasColumn` when altering existing tables.
- **Leftover course exercises** remain in `HomeController` and its views (`about`, `contact`, `category`, `user`, `article`, `home`) and are kept on purpose.

## Testing conventions

- Feature tests use `RefreshDatabase` per file and factories (`ProductFactory` has `outOfStock()` / `inactive()` states).
- `userWithRole('manager')` (in `tests/Pest.php`) seeds roles and returns a user with that role — use it for anything behind `/admin`.
- Demo accounts (`{admin,manager,support,customer}@smartpc.test`, password `password`) come from `DemoUserSeeder`.

## Gotchas

- `notes` view is referenced but missing (`HomeController::moyenne`, unrouted).
- `products.category_id` and `order_product.product_id` cascade on delete: deleting a category deletes its products, and deleting a product removes it from past orders (order totals stay correct, but lines disappear). Prefer deactivating a product (`status = false`) over deleting it.
- Pest datasets: a test parameter typed `Closure` receives the dataset closure as-is (it is not invoked), so don't wrap it in an extra `fn () =>`.
- Passkeys derive the relying party from `APP_URL`; it must match the host opened in the browser.
- `npm run build` needs network access: the `laravel:fonts` plugin in `vite.config.js` downloads Bunny fonts at build time. `resources/css/app.css` is Tailwind and is not loaded by the Bootstrap layout — don't add it to `layouts/template`.
- `CategoryController` still validates inline (no FormRequest), unlike products.

<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

The Laravel Boost guidelines are specifically curated by Laravel maintainers for this application. These guidelines should be followed closely to ensure the best experience when building Laravel applications.

## Foundational Context

This application is a Laravel application running on PHP 8.3. You are an expert with the Laravel ecosystem. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If the user doesn't see a frontend change reflected in the UI, it could mean they need to run `npm run build`, `npm run dev`, or `composer run dev`. Ask them.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

## Replies

- Be concise in your explanations - focus on what's important rather than explaining obvious details.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists (settled decisions, non-obvious traps, standing constraints). Framework and package guidelines that only apply to specific paths (testing, frontend, components) also live there, under `.ai/rules/boost` — this is not just recorded decisions, it is load-bearing guidance you have not seen inline. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.
- Record a rule with `record-rule` only when the user explicitly asks for one. Instructions for the work at hand are not rules, no matter how emphatic: "remove this typo", "use X here" are work to do, not rules to record. Never record a rule on your own initiative, as a byproduct of a change, or to summarize what you just did. When the user does ask, pass a `glob` (e.g. `app/Http/Controllers/**`), a short `title`, and a few-line `note`. Use `record-rule` rather than your native memory or notes tool, because native memory is personal and session-scoped, while only `.ai/rules` is shared with the team and persists in the repo.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

## Vite Error

- If you receive an "Illuminate\Foundation\ViteException: Unable to locate file in Vite manifest" error, you can run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.
- After the feature tests pass, ask the user to run the complete suite with `php artisan test --compact`.

</laravel-boost-guidelines>
