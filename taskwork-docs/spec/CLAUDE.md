# CLAUDE.md — پروژه «تسک‌ورک» (سیستم مدیریت کار تیمی)

سیستم مدیریت کار تیمی فارسی/RTL شبیه میزیتو (mizito.ir): میزکار چندمستاجری، پروژه‌ها با بورد کانبان و چت گروهی، وظایف وزن‌دار با یادآوری و تکرار، گفتگوی real-time، داشبورد و نوتیفیکیشن زنده.

**استک قطعی:** Laravel 12 · Inertia.js 2 · Vue 3 · Laravel Reverb · MySQL 8 · Redis · Tailwind CSS

---

## ۰) نحوه کار تو (قواعد ایجنت)

1. **فاز به فاز** طبق بخش ۱۰ پیش برو. در پایان هر فاز: تست‌ها را اجرا کن، گزارش کوتاه بده، و **قبل از شروع فاز بعد منتظر تایید بمان.**
2. زبان گفتگو با کاربر: **فارسی**. کد، کامنت‌های کد و پیام کامیت: **انگلیسی**.
3. کامیت‌های کوچک و معنادار: `feat(tasks): task creation modal` — بعد از هر قابلیت کامل.
4. **هیچ پکیجی خارج از لیست بخش ۲ اضافه نکن** مگر با پرسیدن و تایید.
5. اگر جزئیاتی در این سند مبهم بود، ساده‌ترین تفسیر سازگار با سند را پیاده کن و در گزارش فاز ذکرش کن. برای تصمیم‌های معماری بزرگ حتماً بپرس.
6. Definition of Done هر فاز: `php artisan migrate:fresh --seed` بدون خطا · `php artisan test` سبز · `npm run build` موفق · `vendor/bin/pint` اجرا شده · سناریوهای پذیرش فاز در مرورگر کار کنند.
7. رشته‌های فارسی UI را **دقیقاً** از بخش ۸ بردار؛ از خودت متن فارسی جدید نساز مگر لازم باشد.

---

## ۱) محصول در یک نگاه

- **میزکار (Workspace):** فضای کاری تیمی. هر کاربر می‌تواند عضو چند میزکار باشد و بین‌شان سوییچ کند. هر عضو: سمت شغلی (متن آزاد مثل «مدیر انفورماتیک»)، نقش (owner/admin/member)، پیام وضعیت، وضعیت آنلاین.
- **پروژه:** داخل میزکار. اعضای خودش را دارد. سه نما: **گروه پروژه** (چت + پنل آمار)، **وظایف پروژه** (لیست گروه‌بندی‌شده)، **بورد پروژه** (کانبان با ستون‌های سفارشی).
- **وظیفه:** عنوان، توضیح، پیوست، چک‌لیست، مسئول(ها)، **وزن** (برای محاسبه درصد پیشرفت)، تاریخ شروع/مهلت (نمایش جلالی)، یادآوری، فوریت، برچسب، تکرارشونده، کامنت.
- **گفتگو:** دایرکت و گروهی، real-time با Reverb. چتِ هر پروژه هم همین سیستم است (`type=project`).
- **داشبورد:** خلاصه کارهای امروز/تاخیردار/قابل‌پیگیری + لیست کارهای من + «پیگیری از دیگران» (کارهایی که من ساخته‌ام و مسئولش دیگران‌اند).
- **نوتیفیکیشن:** زنده (broadcast) + ذخیره در DB + badgeهای سایدبار.
- فازهای آخر: یادداشت‌ها، نامه‌های داخلی، جلسه آنلاین، نظرسنجی در چت.

---

## ۲) راه‌اندازی و پکیج‌ها

```bash
laravel new taskwork --vue      # استارتر کیت رسمی Vue: Inertia 2 + Vue 3 (TS) + Tailwind
cd taskwork
# انتخاب‌ها: Pest برای تست، بدون SSR

composer require laravel/reverb laravel/horizon
composer require spatie/laravel-permission spatie/laravel-activitylog
composer require hekmatinasser/verta intervention/image

npm i laravel-echo pusher-js vuedraggable@next @vueuse/core date-fns-jalali vue3-persian-datetime-picker
```

نکته‌های کیت: TypeScript پیش‌فرض کیت را نگه دار. کامپوننت‌های آماده کیت (دکمه/اینپوت/دیالوگ) را بازاستفاده کن.

### env توسعه — فازهای ۰ تا ۲ (بدون نیاز به Redis)

```env
APP_LOCALE=fa
DB_CONNECTION=mysql  DB_DATABASE=taskwork  DB_USERNAME=root  DB_PASSWORD=
QUEUE_CONNECTION=sync
BROADCAST_CONNECTION=log
CACHE_STORE=database
FILESYSTEM_DISK=public
```

از فاز ۳: `php artisan install:broadcasting` (نصب Reverb) و سوییچ به:

```env
QUEUE_CONNECTION=redis
BROADCAST_CONNECTION=reverb
CACHE_STORE=redis
REVERB_APP_ID=taskwork  REVERB_APP_KEY=local-key  REVERB_APP_SECRET=local-secret
REVERB_HOST=localhost  REVERB_PORT=8080  REVERB_SCHEME=http
```

### دستورات روزمره

```bash
composer run dev            # serve + queue + vite با هم
php artisan reverb:start    # از فاز ۳، ترمینال جدا
php artisan schedule:work   # از فاز ۵
php artisan test · vendor/bin/pint
```

---

## ۳) کانونشن‌های کد

- **Backend:** Controllerهای لاغر → منطق در `app/Actions/{Domain}/` (کلاس‌های تک‌متدی `handle()`). اعتبارسنجی فقط با FormRequest. خروجی به Inertia فقط از طریق API Resource (مثل `TaskResource`). هر مدل Policy دارد.
- **Frontend:** `<script setup lang="ts">` · صفحات در `resources/js/pages/` · کامپوننت‌های دامنه در `resources/js/components/{task,board,chat,ui}/` · composableها در `resources/js/composables/`.
- **RTL:** در `app.blade.php`: `<html dir="rtl" lang="fa">`. فونت **وزیرمتن** (فایل woff2 لوکال در `public/fonts/`، بدون CDN — اینترنت ایران). در Tailwind **فقط** کلاس‌های logical: `ms-* me-* ps-* pe-* start-* end-* text-start` — هرگز `ml/mr/pl/pr/left/right`.
- **تاریخ:** در DB همیشه میلادی. نمایش جلالی: هلپر سرور با Verta داخل Resourceها (`due_date_jalali`) + کامپوننت `<JalaliDate>` سمت کلاینت با date-fns-jalali. اعداد UI فارسی (`toLocaleString('fa-IR')` در یک هلپر `faNum`).
- **تست:** Pest. برای هر Action دامنه‌ای یک Feature test. Factory برای همه مدل‌ها.

---

## ۴) قانون طلایی امنیت — Multi-tenancy

**هیچ کوئری و هیچ route model binding نباید بدون scope میزکار اجرا شود.**

- میزکار جاری: `current_workspace_id` در session + Middleware `SetCurrentWorkspace` که آن را resolve و در container ثبت می‌کند (`app('workspace')`) و به همه صفحات Inertia share می‌کند.
- trait `BelongsToWorkspace` روی مدل‌ها: global scope روی `workspace_id` جاری + پر کردن خودکار هنگام ساخت.
- Policyها عضویت را چک می‌کنند: دیدن پروژه ⇐ عضو پروژه؛ ویرایش/حذف وظیفه ⇐ سازنده یا مسئول یا admin؛ مدیریت میزکار ⇐ owner/admin.
- برای هر Policy تست بنویس که کاربرِ میزکارِ دیگر ۴۰۳ بگیرد.

---

## ۵) مدل داده (مرجع کامل)

```
users
  id, name, email(unique), mobile(nullable unique), password,
  avatar(nullable), last_seen_at(nullable), timestamps

workspaces
  id, name, slug(unique), logo(nullable), owner_id→users, timestamps

workspace_members
  id, workspace_id, user_id, job_title(nullable),
  role ENUM(owner,admin,member) DEFAULT member,
  status_message(nullable), UNIQUE(workspace_id,user_id)

workspace_invitations
  id, workspace_id, token(unique), created_by, expires_at, used_by(nullable)

projects
  id, workspace_id, name, color(7), avatar_text(varchar 3),
  description(nullable), is_archived(bool), created_by, timestamps
  INDEX(workspace_id)

project_user
  project_id, user_id, role ENUM(manager,member), UNIQUE(project_id,user_id)

board_columns
  id, project_id, title, color, position(smallint),
  is_default(bool), timestamps, INDEX(project_id,position)

tasks
  id, workspace_id, project_id(nullable→کار شخصی), board_column_id(nullable),
  creator_id, title, description(text null),
  weight TINYINT DEFAULT 1,
  priority ENUM(normal,urgent,very_urgent) DEFAULT normal,
  start_date(date null), due_date(date null),
  reminder_at(datetime null), reminder_sent(bool default false),
  position(int), completed_at(datetime null), completed_by(nullable),
  recurrence_id(nullable→task_recurrences), timestamps, softDeletes
  INDEX(project_id,board_column_id,position)
  INDEX(workspace_id,due_date) · INDEX(creator_id)

task_user           -- مسئولین (چندنفره)
  task_id, user_id, UNIQUE(task_id,user_id)

checklist_items
  id, task_id, title, is_done(bool), position

task_comments
  id, task_id, user_id, body, reply_to_id(nullable), timestamps

labels
  id, workspace_id, title, color
label_task
  label_id, task_id

task_recurrences    -- الگوی وظیفه تکرارشونده
  id, workspace_id, project_id(null), board_column_id(null),
  title, description(null), weight, assignee_ids(json),
  frequency ENUM(daily,weekly,monthly), time(time),
  days_of_week(json null), day_of_month(null),
  next_run_at(date), is_active(bool), created_by, timestamps

conversations
  id, workspace_id, type ENUM(direct,group,project),
  name(nullable), avatar(nullable),
  project_id(nullable UNIQUE),   -- چت پروژه؛ همراه ساخت پروژه ایجاد می‌شود
  created_by, timestamps

conversation_user
  conversation_id, user_id, role ENUM(owner,member),
  last_read_message_id(nullable), is_muted(bool), joined_at
  UNIQUE(conversation_id,user_id)

messages
  id, conversation_id, user_id(nullable→سیستمی),
  type ENUM(text,file,image,video,poll,system,task),
  body(text null), reply_to_id(null),
  task_id(nullable),             -- پیام تبدیل‌شده به وظیفه
  meta(json null), edited_at(null), deleted_at(null), created_at
  INDEX(conversation_id,id)

attachments         -- polymorphic: Task, Message, TaskComment
  id, attachable_type, attachable_id, uploader_id,
  disk, path, original_name, mime, size(bigint), created_at

notes
  id, workspace_id, user_id, title(null), body, color, is_pinned, timestamps

letters             -- فاز ۶
  id, workspace_id, number, subject, body(longtext html),
  from_user_id, to_users(json), cc(json), status, timestamps

notifications       -- جدول استاندارد لاراول
activity_log        -- جدول spatie/activitylog (روی Task و Project لاگ کن)
```

قواعد رفتاری مدل‌ها:
- ساخت Project ⇒ خودکار: یک `board_columns` با `title=«برای انجام»، is_default=true` + یک `conversations(type=project)` با همه اعضای پروژه.
- عضو شدن/خروج از پروژه ⇒ سینک participants همان conversation.
- تکمیل وظیفه ⇒ `completed_at=now, completed_by=auth` + activity log (برای «آخرین وظیفه انجام‌شده»).

---

## ۶) منطق‌های دامنه (پیاده‌سازی دقیق)

**پیشرفت وزنی:** `progress = Σ weight(completed) / Σ weight(all)` — با یک کوئری تجمیعی، کش ۶۰ ثانیه با کلید `project:{id}:stats`. سه خروجی: کل پروژه، «وظایف من» (فیلتر مسئول=کاربر)، «کارهای دیگران». هر کدام ۴ جزء: انجام‌شده / دارای پیشرفت (باز و حداقل یک آیتم چک‌لیست تیک‌خورده) / دارای تاخیر / باقیمانده.

**تاخیر — ذخیره نکن، محاسبه کن:**
```php
public function scopeDelayed($q) {
    return $q->whereNull('completed_at')->whereDate('due_date', '<', today());
}
// accessor: days_delay = (int) $this->due_date->diffInDays(today())
```

**شمارنده‌های داشبورد (کاربر جاری):**
- کارهای امروز = مسئول منم ∧ باز ∧ (due_date=امروز ∨ تاریخ reminder_at=امروز)
- دارای تاخیر = scope بالا ∧ مسئول منم
- قابل پیگیری = `creator_id = me` ∧ حداقل یک مسئول ≠ من ∧ باز

**تکرارشونده:** کامند `recurrences:spawn` (روزانه ۰۰:۱۰): هر رکورد فعال با `next_run_at <= today` ⇒ ساخت یک Task واقعی (مسئولین از `assignee_ids`، `reminder_at = today + time`، `recurrence_id` ست شود) ⇒ جلو بردن `next_run_at` طبق frequency.

**یادآوری:** کامند `reminders:dispatch` (هر دقیقه): وظایف `reminder_at <= now ∧ !reminder_sent ∧ باز` ⇒ Notification به مسئولین با کانال `['database','broadcast']` ⇒ `reminder_sent=true`.

```php
// routes/console.php
Schedule::command('reminders:dispatch')->everyMinute();
Schedule::command('recurrences:spawn')->dailyAt('00:10');
```

**خوانده‌نشده چت:** شمارش `messages.id > conversation_user.last_read_message_id` به‌ازای هر گفتگو (یک کوئری group by). باز کردن گفتگو ⇒ آپدیت پوینتر + رویداد `MessageRead`.

**جابجایی کارت بورد:** position عدد صحیح؛ در `TaskMoved` داخل transaction: آپدیت `board_column_id` و reindex کردن positionهای ستون(های) درگیر.

---

## ۷) Real-time با Reverb (فاز ۳ به بعد)

### کانال‌ها — `routes/channels.php`

| کانال | نوع | مصرف |
|---|---|---|
| `workspace.{id}` | **Presence** | آنلاین/آفلاین اعضا در پنل «همکارانم» |
| `user.{id}` | Private | نوتیفیکیشن‌ها + سینک badgeها |
| `conversation.{id}` | Private | پیام جدید/ویرایش/حذف، read receipt، تایپینگ (whisper) |
| `project.{id}` | Private | سینک زنده بورد و لیست وظایف |

```php
Broadcast::channel('workspace.{id}', fn ($user, $id) =>
    $user->workspaces()->whereKey($id)->exists()
        ? ['id' => $user->id, 'name' => $user->name, 'avatar' => $user->avatar_url]
        : false);

Broadcast::channel('conversation.{id}', fn ($user, $id) =>
    Conversation::whereKey($id)->whereHas('participants', fn ($q) => $q->whereKey($user->id))->exists());

Broadcast::channel('project.{id}', fn ($user, $id) =>
    Project::whereKey($id)->whereHas('members', fn ($q) => $q->whereKey($user->id))->exists());

Broadcast::channel('user.{id}', fn ($user, $id) => (int) $user->id === (int) $id);
```

### ایونت‌ها (همه `ShouldBroadcast`، صف redis)

| Event | کانال | نکته |
|---|---|---|
| `MessageSent` | conversation.{id} | MessageResource کامل |
| `MessageRead` | conversation.{id} | user_id + last_read_message_id |
| `TaskCreated / TaskUpdated / TaskCompleted` | project.{id} | TaskResource |
| `TaskMoved` | project.{id} | task_id, from/to column, position — با `broadcast(...)->toOthers()` |
| `TaskAssigned` | user.{id} هر مسئول | + Notification |
| `ReminderFired` | user.{id} | + Notification |
| `BadgeSync` | user.{id} | شمارنده‌های سایدبار |

تایپینگ: client whisper روی همان کانال conversation — بدون سرور.

### کلاینت — `resources/js/echo.ts`

```ts
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';
(window as any).Pusher = Pusher;
(window as any).Echo = new Echo({
  broadcaster: 'reverb',
  key: import.meta.env.VITE_REVERB_APP_KEY,
  wsHost: import.meta.env.VITE_REVERB_HOST,
  wsPort: Number(import.meta.env.VITE_REVERB_PORT ?? 80),
  wssPort: Number(import.meta.env.VITE_REVERB_PORT ?? 443),
  forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
  enabledTransports: ['ws', 'wss'],
});
```

composableها: `useEcho(channel, events)` با leave خودکار در unmount · `usePresence(workspaceId)` خروجی: لیست آنلاین‌ها · `useUnread()`.

---

## ۸) مشخصات UI صفحه‌به‌صفحه (مرجع دقیق — رشته‌ها را عیناً استفاده کن)

### ۸.۱ Layout سراسری
- **نوار بالا** (سرمه‌ای تیره): سمت راست لوگو «تسک‌ورک» + سوییچر میزکار («رایان ▾») + آیکن منو؛ وسط: باکس «جستجو»؛ سمت چپ: آیکن گفتگو (با badge)، راهنما، نشان‌شده‌ها، آواتار کاربر.
- **سایدبار راست:** آیتم‌ها با آیکن: «داشبورد»، «گفتگو»، «پروژه‌ها» (badge خوانده‌نشده)، «وظایف» (badge سبز=باز + badge قرمز=تاخیر)، «نامه‌ها»، «یادداشت‌های من». آیتم فعال هایلایت.
- **پنل «همکارانم»** زیر سایدبار: لیست اعضای میزکار — آواتار + نقطه سبز اگر آنلاین + نام + خط دوم خاکستری = status_message. کلیک ⇒ دایرکت با آن فرد.
- محتوای اصلی سمت چپِ سایدبار (چیدمان RTL).

### ۸.۲ داشبورد (`/dashboard`)
- تیتر: «میزکار «{نام میزکار}»» + دکمه‌های «پشتیبانی» و «راهنما».
- کارت پروفایل: آواتار، نام، سمت شغلی، «● آنلاین»، سلام زمان‌دار («شب بخیر! سه‌شنبه ۱۶ تیر» — صبح/ظهر/عصر/شب بخیر بر اساس ساعت)، «سایر میزکارهای شما:» با لینک سوییچ.
- سه کارت آمار (کلیک ⇒ لیست فیلترشده): «کارهای امروز من» · «کارهای دارای تاخیر» · «کارهای قابل پیگیری» — هر کدام آیکن + عدد فارسی.
- ردیف «همکاران من:» = آواتارهای اعضا.
- دو ستون لیست:
  - **«کارهای من ({n} مورد)»** — هدر سبز. هر ردیف: چک‌باکس (تیک ⇒ تکمیل با آپدیت خوش‌بینانه) + عنوان بولد + حباب آخرین کامنت با آواتار نویسنده + آیکن توضیحات + آیکن پیوست.
  - **«پیگیری از دیگران ({n} مورد)»** — هدر قرمز. ردیف‌ها + چیپ «{x} روز تاخیر» + آیکن 🔁 اگر تکرارشونده + آواتار مسئولین.
  - زیر هر لیست دکمه «مشاهده همه».
- کلیک روی عنوان هر وظیفه در کل اپ ⇒ باز شدن مودال جزئیات وظیفه.

### ۸.۳ مودال ایجاد/ویرایش وظیفه
- تیتر: «ایجاد وظیفه» + منوی ⋮.
- فیلد اصلی: لیبل «عنوان فعالیت»، placeholder «عنوان فعالیت جدید...»، الزامی — خطا: «این فیلد الزامی است.» (خط قرمز زیر فیلد).
- ردیف ابزار: «افزودن توضیحات» (textarea باز می‌کند) · آیکن چک‌لیست (آیتم‌های قابل‌افزودن/تیک/حذف/جابجایی) · آیکن پیوست (آپلود چندفایل، حداکثر ۲۰MB) · «بدون زمان یادآوری» (⇒ دیت‌تایم‌پیکر جلالی) · «مسؤول انجام: خودم» (انتخاب چند عضو).
- ردیف دوم: «وزن وظیفه:» (عدد، پیش‌فرض ۱، حداقل ۱) · «شروع انجام از» (دیت‌پیکر جلالی) · «مهلت انجام» (دیت‌پیکر جلالی).
- انتخاب‌گر پروژه/ستون: چیپ «● {نام پروژه}» ⇒ dropdown پروژه‌های من + ستون مقصد (پیش‌فرض ستون is_default). خالی = کار شخصی.
- دکمه‌ها: «ایجاد» (primary) · «انصراف».
- در حالت ویرایش/جزئیات: همه فیلدها + کامنت‌ها با پاسخ + فوریت + برچسب‌ها + دکمه تکمیل.

### ۸.۴ پروژه‌ها (`/projects`)
- تیتر «پروژه‌ها» + «+ ایجاد پروژه جدید» + «فیلتر عنوان پروژه ...» + دکمه «مانیتورینگ پروژه‌ها» (فاز ۶).
- گرید کارت‌ها؛ هر کارت: badge خوانده‌نشده گوشه، دایره رنگی با `avatar_text`، نام + آیکن تنظیمات، «وضعیت کل پروژه:» progress bar با ٪ فارسی، «وظایف من:» progress bar (اگر کاربر وظیفه‌ای ندارد: آیکن تیک ✓✓ به‌جای bar)، «آخرین وظیفه انجام شده: {نسبی جلالی مثل ۱۴ ساعت قبل}»، «وظایف انجام شده: {done} از {total}».
- کارت خط‌چین «+» برای ساخت پروژه. مودال ساخت: نام، رنگ (پالت)، `avatar_text` (پیش‌فرض دو حرف اول نام)، انتخاب اعضا.

### ۸.۵ صفحه پروژه (`/projects/{id}`) — سه تب
تب‌ها بالای صفحه: «گروه پروژه» · «وظایف پروژه» · «بورد پروژه». هدر: نام و آواتار پروژه، «اعضا:» استک آواتار + افزودن عضو، دکمه «جلسه آنلاین» (فاز ۶).

**الف) گروه پروژه:** چپ = چت (مشخصات ۸.۷) با دو دکمه اضافه در composer: «+ وظیفه» (متن پیام ⇒ عنوان مودال وظیفه، پیام به task لینک شود) و «+ صورتجلسه». راست = پنل آمار:
- «وضعیت کلی پروژه (بر اساس وزن وظایف)»: یک bar انباشته + لِجند: «انجام شده {٪}» / «دارای پیشرفت {٪}» / «دارای تاخیر {٪}» / «باقیمانده {٪}».
- «کارهای من»: نمودار دونات + همان ۴ لِجند. «کارهای دیگران»: دونات دوم.
- «وضعیت پیشرفت بورد پروژه»: به‌ازای هر ستون یک bar با درصد.

**ب) وظایف پروژه:** نوار ابزار: «نمایش: کارهای انجام نشده ▾» (انجام‌نشده/انجام‌شده/همه) · «+ ایجاد وظیفه» · «مشاهده فایل‌ها» (گالری همه پیوست‌های پروژه — فاز ۵) · «فیلتر» · «مرتب‌سازی: پیش‌فرض» · آیکن پرینت.
گروه‌ها به ترتیب: «وظایف دارای تاخیر ({n} مورد)» با لبه قرمز راست + چیپ «{x} روز تاخیر» + چیپ قرمز «مهلت: {تاریخ جلالی}» + چیپ فوریت «خیلی فوری» · «وظایف امروز ({n} مورد)» با لبه زرد + ساعت یادآوری «۰۸:۰۰» · «وظایف بدون زمان ({n} مورد)».
هر ردیف: چک‌باکس، عنوان بولد، پیش‌نمایش توضیح/آخرین کامنت، mini-progress چک‌لیست («۱/۷»)، آواتار مسئولین، آیکن پیوست.

**ج) بورد پروژه:** ستون‌های افقی RTL — ستون اول از راست = پیش‌فرض. هدر ستون: رنگ اختصاصی + «{عنوان} ({تعداد})» + منوی ستون (تغییر نام/رنگ/حذف/جابجایی). زیر هدر: «+ وظیفه جدید».
کارت: عنوان + آیکن سند، snippet توضیح، آیتم‌های چک‌لیست inline با علامت تیک، آواتار مسئول گوشه، چیپ زرد «یادآوری: {تاریخ} - {ساعت}»، چیپ قرمز «مهلت: {تاریخ}». کارت تکمیل‌شده: تیک سبزآبی + کم‌رنگ.
درگ‌اند‌دراپ با vuedraggable بین/داخل ستون‌ها ⇒ ذخیره فوری + broadcast. هر ستون ۳۰ کارت + دکمه «نمایش بیشتر». دکمه «+ ستون جدید» انتهای بورد.

### ۸.۶ وظایف سراسری (`/tasks`)
- هدر سبز «وظایف». تب‌ها: «کارهای من» · «پیگیری از دیگران» · «انجام شده روزانه» · «تقویم» (فاز ۶ — فعلاً placeholder).
- فیلترها: «دسته‌بندی کارها ▾» (بر اساس پروژه) · «برچسب‌ها ▾» · «+ ایجاد وظیفه» · «فیلتر نمایش وظایف» · «مرتب‌سازی: پیش‌فرض» · پرینت.
- ردیف‌ها مثل ۸.۵‑ب + چیپ پروژه «● {نام پروژه}». گروه «وظایف دارای تاخیر» همیشه بالا.

### ۸.۷ گفتگو (`/chat`)
- ستون لیست (راستِ ناحیه چت): سه تب آیکنی «همه / گروه‌ها / افراد»، باکس «فیلتر»، دکمه +.
- ردیف گفتگو: آواتار، نام، خط دوم آبی = سمت شغلی (دایرکت) یا آخرین پیام (گروه)، badge خوانده‌نشده، مرتب بر اساس آخرین پیام. پایین: دکمه «گروه جدید» + لینک «نمایش کاربران حذف شده».
- Empty state وسط: «برای شروع مکالمه یک مخاطب را انتخاب کنید».
- پنجره پیام: هدر (آواتار، نام، سمت/تعداد اعضا، وضعیت آنلاین یا «در حال نوشتن...»)، «فیلتر پیام‌ها:» با آیکن نوع (فایل/عکس/ویدیو/سند/وظیفه)، جداکننده تاریخ جلالی («دوشنبه ۱۵ تیر»)، حباب‌های پیام با نام فرستنده (در گروه) + ساعت فارسی + تیک خوانده‌شدن، پاسخ به پیام، پیام نوع task با کارت کوچک وظیفه.
- Composer: «پیام خود را بگذارید...» + پیوست + منشن @ + ایموجی + Enter=ارسال، Shift+Enter=خط جدید. اسکرول بی‌نهایت تاریخچه با cursor pagination (Inertia `WhenVisible`/merge props).

---

## ۹) Seeder نمایشی (الزامی از فاز ۰، تکمیل تدریجی)

- کاربر دمو: `admin@taskwork.test` / `password` — owner میزکار «رایان».
- ۱۱ عضو دیگر با نام و سمت فارسی (مدیر عامل، مدیر فروش، حسابدار ×۲، مسئول سایت، کارشناس فروش ×۲، فروش سازمانی، مدیر مالی، انباردار، مدیر توسعه بازار) + status_message نمونه.
- پروژه‌ها: «فروش» (ستون‌ها: برای انجام/تماس/پیگیری/پیگیری ۲/پیش فاکتور/فروش حضوری)، «حسابداری»، «فروش آنلاین (سایت)»، «انبار»، «گارانتی»، «سایت جدید»، «همایش» — با رنگ و avatar_text.
- ~۲۰۰ وظیفه با Factory: وزن ۱–۵، ~۷۰٪ تکمیل‌شده در گذشته، چندتا تاخیردار (مهلت گذشته)، چندتا امروز با یادآوری ۰۸:۰۰، چک‌لیست و کامنت روی بعضی، ۲–۳ الگوی تکرارشونده روزانه با عنوان «پیگیری مجدد».
- گفتگوها: چند دایرکت و یک گروه با پیام‌های نمونه فارسی (گزارش روزانه فروش: «تماس ۱۰ نفر»، «فاکتور برای ... ۸۵/۰۰۰/۰۰۰ت»).

---

## ۱۰) فازهای اجرا و معیار پذیرش

### فاز ۰ — زیرساخت و میزکار
راه‌اندازی کیت + پکیج‌ها · RTL و وزیرمتن و layout سراسری (۸.۱) · مدل‌های User/Workspace/Member/Invitation · Middleware `SetCurrentWorkspace` + trait `BelongsToWorkspace` · ساخت میزکار، سوییچ، دعوت با لینک (`/invite/{token}`) · مدیریت اعضا (سمت، نقش، حذف) · صفحات خالی routeها · Seeder پایه.
**پذیرش:** ثبت‌نام/ورود ✓ ساخت دو میزکار و سوییچ ✓ عضویت با لینک دعوت ✓ سایدبار RTL با پنل همکاران ✓ تست‌های scoping (کاربر میزکار دیگر ⇒ ۴۰۳/۴۰۴) ✓

### فاز ۱ — پروژه و وظیفه (بدون real-time)
CRUD پروژه + اعضا + ساخت خودکار ستون پیش‌فرض و conversation · مودال کامل وظیفه (۸.۳) با چک‌لیست/پیوست/مسئولین/وزن/تاریخ‌های جلالی · تکمیل/بازکردن وظیفه · کامنت با پاسخ · لیست وظایف پروژه (۸.۵‑ب) و صفحه وظایف سراسری (۸.۶ — دو تب اول) · حذف نرم.
**پذیرش:** ساخت پروژه ⇒ ستون پیش‌فرض دارد ✓ ساخت وظیفه با همه فیلدها و نمایش جلالی صحیح ✓ گروه‌بندی تاخیر/امروز/بدون‌زمان درست ✓ «پیگیری از دیگران» فقط ساخته‌های من با مسئول دیگر ✓ آپلود پیوست و دانلود ✓

### فاز ۲ — بورد کانبان و آمار
مدیریت ستون‌ها · درگ‌اند‌دراپ با ذخیره position (تراکنشی) · کارت طبق ۸.۵‑ج · محاسبات وزنی + کش · پر شدن واقعی کارت‌های صفحه پروژه‌ها (۸.۴) و پنل آمار (۸.۵‑الف بدون real-time).
**پذیرش:** جابجایی کارت بعد از refresh پابرجاست ✓ درصدها با فرمول وزنی می‌خواند (تست واحد) ✓ bar ستون‌ها درست ✓ RTL اسکرول افقی بورد سالم ✓

### فاز ۳ — Real-time (Reverb) و گفتگو
`install:broadcasting` + سوییچ env به redis/reverb · کانال‌ها و ایونت‌های بخش ۷ · چت کامل (۸.۷): دایرکت/گروه/گروه پروژه، خوانده‌نشده، تایپینگ، read receipt · presence «همکارانم» · سینک زنده بورد (TaskMoved با toOthers) · اسکرول بی‌نهایت پیام‌ها.
**پذیرش:** دو مرورگر: پیام و تایپینگ و آنلاین‌شدن زنده ✓ جابجایی کارت در مرورگر دوم بدون refresh دیده می‌شود ✓ badge خوانده‌نشده درست کم‌وزیاد می‌شود ✓

### فاز ۴ — داشبورد و نوتیفیکیشن
داشبورد کامل (۸.۲) · Notificationهای database+broadcast (واگذاری کار، تکمیل کار من توسط دیگری، پیام در گروه) · دراپ‌داون زنگوله + badgeهای سایدبار زنده (`BadgeSync`).
**پذیرش:** اعداد سه کارت با داده seeder می‌خواند (تست) ✓ واگذاری کار ⇒ نوتیف زنده به مسئول ✓ تیک‌زدن کار ⇒ آمار داشبورد بدون refresh آپدیت ✓

### فاز ۵ — اتوماسیون و ابزارها
دو کامند scheduler (بخش ۶) · CRUD تکرارشونده‌ها + نمایش 🔁 · برچسب‌ها + فیلتر/مرتب‌سازی/نمایش‌ها · تبدیل پیام⇒وظیفه · جستجوی سراسری ساده (LIKE روی وظیفه/پروژه/پیام، dropdown نتایج) · «مشاهده فایل‌ها» · «انجام شده روزانه».
**پذیرش:** الگوی روزانه ⇒ فردا وظیفه جدید با یادآوری ساخته می‌شود (تست با travel) ✓ رسیدن reminder_at ⇒ نوتیف ✓ تبدیل پیام به وظیفه با لینک دوطرفه ✓

### فاز ۶ — تکمیلی
یادداشت‌های من (گرید نوت رنگی + پین) · نامه‌ها (فرم ساخت، شماره خودکار، صندوق دریافتی/ارسالی، چاپ) · صورتجلسه (پیام system سنجاق‌شده) · «جلسه آنلاین» (لینک قابل تنظیم/اتاق Jitsi به‌ازای پروژه) · نظرسنجی در چت · مانیتورینگ پروژه‌ها · تقویم وظایف (ماهانه جلالی) · نمای پرینت.
**پذیرش:** دموی کامل همه ماژول‌ها ✓

---

## ۱۱) نبایدها

- ❌ کوئری بدون scope میزکار / route binding بدون Policy.
- ❌ پکیج جدید بدون تایید. ❌ API جدا یا SPA جدا — فقط Inertia.
- ❌ ذخیره تاریخ جلالی یا رشته فارسی تاریخ در DB.
- ❌ کلاس‌های جهت‌دار Tailwind (`ml/mr/pl/pr/left-/right-`).
- ❌ CDN برای فونت/کتابخانه (شبکه ایران) — همه asset لوکال.
- ❌ localStorage برای state دامنه‌ای.
- ❌ N+1 — با `->with()` و در تست‌های حساس `Model::preventLazyLoading()`.
- ❌ رد شدن از نوشتن تست برای منطق‌های بخش ۶.

## ۱۲) دیپلوی نهایی (مرجع، اجرا در پایان پروژه)

Nginx: پراکسی `location /app` به `127.0.0.1:8080` با هدرهای Upgrade/Connection برای WebSocket · Supervisor: سه پروسه `reverb:start`، `horizon`، و کرون `schedule:run` هر دقیقه · SSL روی دامنه اصلی (wss از همان) · `REVERB_SCALING_ENABLED=true` فقط در حالت چند نود با Redis مشترک.
