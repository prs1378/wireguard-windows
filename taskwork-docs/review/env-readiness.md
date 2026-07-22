همه بررسی‌ها انجام شد. گزارش نهایی:

## گزارش آمادگی سندباکس — Laravel 12 + Inertia 2 + Vue 3 + Tailwind + Reverb

### آماده (READY)
| مورد | وضعیت |
|---|---|
| Node | v22.22.2 (مناسب Vite/Tailwind) |
| npm | 10.9.7 — `npm ping` موفق (PONG 295ms) |
| PHP | 8.4.19 CLI (مناسب Laravel 12) |
| Composer | نصب و متصل به Packagist (خروجی `composer show -a laravel/framework` موفق) |
| افزونه‌های PHP | pdo_mysql, pdo_sqlite, sqlite3, redis, gd, intl, zip, mbstring, exif — همه موجود |
| Redis | باینری `redis-server` و `redis-cli` در `/usr/bin` موجود (فقط اجرا نشده) |
| دیسک | ۳۰ گیگ آزاد روی `/` (کافی) |
| پکیج استارتر | `laravel/vue-starter-kit` روی Packagist موجود و قابل create-project |
| شبکه | Packagist (200)، npm registry (200)، raw.githubusercontent.com (200) — دانلود فونت وزیرمتن ممکن است |

### ناموجود (MISSING) + راه‌حل عملی
| مورد | وضعیت | راه‌حل |
|---|---|---|
| MySQL/MariaDB | باینری و پروسس هیچ‌کدام نیست | از **SQLite** برای dev/test استفاده شود (`pdo_sqlite` موجود؛ `DB_CONNECTION=sqlite` پیش‌فرض Laravel 12 هم هست). کد با `pdo_mysql` سازگار بماند تا در production روی MySQL برود |
| باینری `sqlite3` (CLI) | نیست | مهم نیست — افزونه PHP موجود است و Laravel به CLI نیاز ندارد |
| افزونه `bcmath` | نیست | هسته Laravel به آن نیاز ندارد؛ اگر پکیجی خواست، از `ext-gmp`/ریاضی float یا نصب `php8.4-bcmath` (apt) استفاده شود |
| پروسس redis-server | در حال اجرا نیست | قبل از تست: `redis-server --daemonize yes` (باینری هست)؛ یا fallback: `CACHE_STORE=file`, `QUEUE_CONNECTION=database/sync` |
| Reverb (WebSocket) | پکیج نصب‌شدنی است ولی سرویس دائمی در CI عملی نیست | در CI/test از `BROADCAST_CONNECTION=log` (یا `null`) استفاده شود؛ برای dev دستی `php artisan reverb:start` قابل اجراست |
| `laravel` installer | نیست | به‌جایش: `composer create-project laravel/vue-starter-kit` یا `composer create-project laravel/laravel` |

### نکات جانبی
- Composer هشدار «plugins disabled / running as root» می‌دهد — برای نصب پکیج‌هایی با plugin احتمالاً `COMPOSER_ALLOW_SUPERUSER=1` لازم می‌شود.
- مسیر `github.com/.../raw/...` با ریدایرکت 403 داد، ولی دامنه مستقیم `raw.githubusercontent.com` سالم است — فونت‌ها را مستقیم از آنجا دانلود کنید.
- شبکه از پروکسی agent عبور می‌کند (CA: `/root/.ccr/ca-bundle.crt`)؛ npm/pypi در noProxy هستند و مستقیم می‌روند.

**جمع‌بندی:** سندباکس برای build و توسعه آماده است؛ فقط DB را روی SQLite بگذارید، Redis را دستی daemon کنید (یا file/database driver)، و Broadcast را در CI روی log بگذارید.