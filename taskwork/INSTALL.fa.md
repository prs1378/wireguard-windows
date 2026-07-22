# نصب «تسک‌ورک» با Docker

راه‌اندازی کامل برنامه (وب، دیتابیس، صف، وب‌سوکت و زمان‌بند) فقط با یک دستور.

## پیش‌نیازها

- Docker نسخه ۲۴ به بالا
- Docker Compose V2 (دستور `docker compose`)

## نصب سریع

```bash
cd taskwork
docker compose up -d --build
```

اولین اجرا چند دقیقه طول می‌کشد (دانلود ایمیج‌ها + ساخت فرانت‌اند). بعد از بالا آمدن:

- برنامه: **http://localhost:8080**
- ورود با کاربر نمونه: موبایل `09120000001` و رمز `password`

> کاربر نمونه فقط وقتی ساخته می‌شود که `SEED_DEMO=1` در فایل `.env.docker` باشد (پیش‌فرض روشن است). برای نصب خالی، قبل از اولین اجرا آن را `0` کنید.

## سرویس‌ها

| سرویس | نقش | پورت |
|---|---|---|
| `web` | وب‌سرور Nginx | `8080` |
| `app` | PHP-FPM + مایگریشن و راه‌اندازی اولیه | — |
| `mysql` | دیتابیس MySQL 8 | داخلی |
| `redis` | کش، سشن و صف | داخلی |
| `reverb` | وب‌سوکت (چت و اعلان لحظه‌ای) | `8081` |
| `horizon` | پردازش صف (اعلان‌ها و برادکست) | — |
| `scheduler` | زمان‌بند (یادآورها هر دقیقه + کارهای تکرارشونده) | — |

سیستم یادآوری (`reminders:dispatch`) و ساخت خودکار کارهای تکرارشونده (`recurrences:spawn`) داخل سرویس `scheduler` به‌صورت خودکار اجرا می‌شوند؛ نیازی به cron جداگانه نیست.

## دستورهای پرکاربرد

```bash
docker compose logs -f app        # لاگ برنامه
docker compose exec app php artisan migrate --force   # اجرای دستی مایگریشن
docker compose exec app php artisan tinker            # کنسول لاراول
docker compose down               # خاموش کردن (داده‌ها می‌مانند)
docker compose down -v            # خاموش کردن + پاک کردن کامل داده‌ها
```

## تنظیمات

همه تنظیمات در `.env.docker` است. مهم‌ترین‌ها:

- `APP_URL`: اگر روی سرور نصب می‌کنید، آدرس واقعی را بگذارید (مثلاً `http://192.168.1.10:8080`).
- `SEED_DEMO`: ساخت میزکار نمونه با ۱۱ کاربر و ۷ پروژه در اولین اجرا.
- رمزهای MySQL: در `docker-compose.yml` (سرویس `mysql`) و `.env.docker` هر دو باید یکسان تغییر کنند.

`APP_KEY` به‌صورت خودکار در اولین اجرا ساخته و در والیوم `app-storage` نگه‌داری می‌شود؛ لازم نیست دستی مقدار بدهید.

### نکته وب‌سوکت (چت لحظه‌ای)

کلید و پورت Reverb موقع **ساخت ایمیج** داخل فایل‌های جاوااسکریپت قرار می‌گیرد. اگر `REVERB_APP_KEY` یا پورت `8081` را عوض کردید، مقدارهای `args` سرویس `app` در `docker-compose.yml` را هم همان کنید و دوباره بسازید:

```bash
docker compose up -d --build --force-recreate
```

مرورگر به `آدرس-سرور:8081` وصل می‌شود؛ پس روی فایروال سرور، پورت `8081` را کنار `8080` باز کنید.

## استقرار روی دامنه با HTTPS (سرور واقعی)

فرض: دامنه `task.example.com` و سرور `185.213.164.230` که nginx روی آن نصب است.

**۱) DNS** — یک رکورد A بسازید: `task.example.com → 185.213.164.230`

**۲) تنظیمات تسک‌ورک** — در `.env.docker`:
```env
APP_URL=https://task.example.com
MEET_PEER_HOST=task.example.com
```
و در `docker-compose.yml`، بخش `args` سرویس `app` را این‌طور کنید (آدرس وب‌سوکت در build ثابت می‌شود):
```yaml
      args:
        VITE_REVERB_APP_KEY: taskwork-key
        VITE_REVERB_HOST: task.example.com
        VITE_REVERB_PORT: "443"
        VITE_REVERB_SCHEME: https
```

**۳) بلوک nginx روی خود سرور** (کنار همان کانفیگ peerjs؛ فایل جدید در `/etc/nginx/sites-enabled/taskwork`):
```nginx
server {
    listen 80;
    server_name task.example.com;

    client_max_body_size 32m;

    # وب‌سوکت Reverb (چت و realtime)
    location /app/ {
        proxy_pass http://127.0.0.1:8081;
        proxy_http_version 1.1;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection "Upgrade";
        proxy_set_header Host $host;
        proxy_read_timeout 3600s;
    }

    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_set_header Host $host;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```
سپس: `nginx -t && systemctl reload nginx`

**۴) SSL رایگان**:
```bash
certbot --nginx -d task.example.com
```
(certbot خودش بلوک را به HTTPS ارتقا می‌دهد.)

**۵) اجرا**:
```bash
docker compose up -d --build
```

با HTTPS فعال، اعلان‌های ویندوز/گوشی (Web Push)، دوربین جلسه آنلاین و PWA همگی روی دامنه کار می‌کنند. برای امنیت بیشتر می‌توانید در compose پورت‌ها را فقط روی loopback ببندید: `"127.0.0.1:8080:80"` و `"127.0.0.1:8081:8081"`.

## جلسه آنلاین با سرور خودتان (PeerJS + coturn)

اگر PeerJS Server و coturn دارید، در `.env.docker` این‌ها را پر کنید و `docker compose up -d` بزنید (نیازی به build دوباره نیست):

```env
MEET_PEER_HOST=meet.example.com   # آدرس سرور PeerJS
MEET_PEER_PORT=443
MEET_PEER_PATH=/                  # مقدار path سرور peer
MEET_PEER_KEY=peerjs              # مقدار key سرور peer
MEET_PEER_SECURE=true             # اگر TLS ندارید false
MEET_TURN_URL=turn:meet.example.com:3478
MEET_TURN_USERNAME=taskwork
MEET_TURN_CREDENTIAL=secret
```

بعد از آن، دکمه «جلسه آنلاین» هر پروژه یک اتاق ویدئویی داخلی با همان سرور شما باز می‌کند. تا وقتی `MEET_PEER_HOST` خالی باشد از اتاق عمومی Jitsi استفاده می‌شود.

## اعلان ویندوز/گوشی (Web Push)

اعلان‌های سیستمی (نوتیفیکیشن‌سنتر ویندوز و گوشی) خودکار فعال است: کاربر بعد از ورود، اجازه اعلان را تأیید می‌کند و از آن به بعد پیام‌ها و اعلان‌ها حتی وقتی سایت باز نیست می‌رسند. کلیدهای VAPID در اولین اجرا ساخته و در والیوم نگه‌داری می‌شوند.

دو نکته مهم:
- روی `localhost` بدون هیچ تنظیمی کار می‌کند؛ ولی روی سرور واقعی، مرورگرها Web Push را فقط روی **HTTPS** فعال می‌کنند — پس برای استفاده در شبکه/اینترنت باید دامنه + SSL داشته باشید.
- در آیفون باید سایت با «Add to Home Screen» به صفحه اصلی اضافه شود تا اعلان بیاید (محدودیت iOS).

## نصب روی سرور داخل ایران (بدون VPN)

۱) **آینه (mirror) داکر ایرانی** — فایل `/etc/docker/daemon.json` را بسازید/ویرایش کنید:
```json
{
  "registry-mirrors": [
    "https://docker.arvancloud.ir",
    "https://registry.docker.ir",
    "https://focker.ir"
  ]
}
```
سپس: `systemctl restart docker`

۲) build پروژه هیچ دانلودی از pecl ندارد (کلاینت ردیس predis است) و بقیه منابع (packagist، npm، alpine) معمولاً از ایران در دسترس‌اند. اگر composer کند بود، داخل `Dockerfile` قبل از `composer install` این خط را اضافه کنید:
```dockerfile
RUN composer config -g repos.packagist composer https://packagist.ir
```
و اگر npm کند بود، بعد از `WORKDIR /app` در مرحله assets:
```dockerfile
RUN npm config set registry https://registry.npmmirror.com
```

۳) بعد: `docker compose up -d --build`

## رفع اشکال

**خطای `pull access denied for taskwork-app`**: یعنی Docker سعی کرده ایمیج برنامه را از اینترنت بگیرد؛ این ایمیج محلی ساخته می‌شود. در نسخه فعلی compose با `pull_policy: never` حل شده. اگر باز دیدید، اول بسازید بعد بالا بیاورید:

```bash
docker compose build
docker compose up -d
```

## پشتیبان‌گیری

```bash
docker compose exec mysql mysqldump -utaskwork -ptaskwork taskwork > backup.sql
```

فایل‌های آپلودشده (پیوست‌ها) در والیوم `app-storage` هستند:

```bash
docker run --rm -v taskwork_app-storage:/s -v "$PWD":/b alpine tar czf /b/storage-backup.tgz -C /s .
```
