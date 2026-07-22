# ممیزی شکاف مدل داده — TaskWork (draft_3.yaml در برابر UI و CLAUDE.md §۵/§۶)

## A) موجودیت/فیلدهایی که UI نشان می‌دهد ولی در draft_3.yaml نیستند

1. **Poll و رأی‌ها** — چت: پیام نظرسنجی `{pollQ, pollOpts, pollVoted}` با رأی یکتای هر کاربر (`onVote`) و `sendPoll` (بخش script). draft_3 فقط `Message.type=poll` و `meta:json` دارد؛ **یکتایی رأی هر کاربر قابل ثبت نیست**. پیشنهاد: جدول `poll_votes (message_id FK, user_id FK, option_index tinyInteger, unique(message_id,user_id))`؛ گزینه‌ها در `messages.meta` بمانند.
2. **پیام پین‌شده گفتگو** — «صورتجلسه ۲۷ تیر …» بالای پنجره چت پروژه (script، و §۸.۷). پیشنهاد: `conversations.pinned_message_id: id foreign:messages nullable` (یا `messages.pinned_at`).
3. **Seen-tracking وظیفه** — مودال View: «بازدیدکنندگان وظیفه» با شمارنده + **تاریخچه** زمان‌های بازدید هر نفر (`modal.v.seen.rows[].hist`، بخش modals). پیشنهاد: `task_views (task_id, user_id, viewed_at timestamp, index(task_id,user_id))` — هر بازدید یک ردیف (تاریخچه لازم است، pivot یکتا کافی نیست).
4. **Presence / تایم‌لاین حضور** — صفحه مانیتورینگ: بازه‌های حضور ۸–۱۶ per-member با مدت (`presence.rows[].spans`, `dur`) + نقطه آنلاین لحظه‌ای (monitor-letters). پیشنهاد: `presence_sessions (workspace_id, user_id, started_at, ended_at nullable, index(workspace_id,user_id,started_at))`؛ آنلاین لحظه‌ای از `users.last_seen_at` (بند A7).
5. **Notification** — popover اعلان‌ها، badge نخوانده، `markAll` (auth-shell)؛ تریگرها: واگذاری/یادآوری/تکمیل/منشن (script). draft_3 هیچ جدولی ندارد؛ CLAUDE.md جدول استاندارد Laravel را می‌خواهد → `php artisan notifications:table` (خارج از Blueprint، بند C3).
6. **وضعیت خواندن نامه‌ها + Forward** — نامه‌ها: تب دریافتی/ارسالی، هایلایت آیتم، «ارجاع (Forward)» (monitor-letters). `Letter.to_users:json` نه read_at per-recipient می‌دهد نه کوئری inbox ایندکس‌پذیر. پیشنهاد: pivot `letter_recipients (letter_id, user_id, kind enum:to,cc, read_at nullable, unique(letter_id,user_id))` به‌جای json؛ و `forwarded_from_id nullable` جدا از `reply_to_id` (reply و forward در UI دو اکشن مجزایند). پیوست نامه در UI نیست؛ در صورت نیاز `Attachment` polymorphic پوشش می‌دهد.
7. **فیلدهای users** — login با موبایل+رمز (auth-shell)، افزودن عضو فقط با نام+موبایل (مدیریت میزکار)، رنگ آواتار همه‌جا (`m.color`)، وضعیت آنلاین/`last_seen_at` (topbar، پنل همکاران). draft_3 اصلاً مدل User ندارد → migration دستی: `mobile string:20 unique`, `email nullable` (ثبت عضو ایمیل ندارد!), `avatar nullable`, `avatar_color string:7`, `last_seen_at timestamp nullable` (بند C1).
8. **کاربران حذف‌شده** — لینک «نمایش کاربران حذف شده» در چت (chat-customers) → `softDeletes` روی users یا `left_at` روی `workspace_members`؛ هیچ‌کدام موجود نیست.
9. **جلسه آنلاین** — لینک اتاق per-project (`meet.taskwork.ir/rayan/{projId}`) + اتاق mock (project-tasks، modals). حداقل: لینک مشتق از `workspaces.slug`+`projects.id` (بدون فیلد)؛ اگر persist لازم شد `projects.meeting_link nullable`. زیرساخت WebRTC خارج از مدل داده.
10. **دسته‌بندی وظایف** — چیپ «دسته‌بندی کارها ▾» در وظایف سراسری (project-tasks، بدون handler). اگر با Label یکی نیست، موجودیت `Category` لازم است — **ابهام؛ تصمیم محصول لازم**.
11. **یادداشت‌های مشتری** — تایم‌لاین پرونده مشتری `notes[{by,body,time}]` + `addNote` جدا از پیام‌ها (script). قابل نگاشت به `CustomerActivity(type=note)` است ولی `report` و `happened_at` اجباری‌اند؛ یا این نگاشت را مستند کنید یا `CustomerNote` بسازید.
12. **Bookmark** — دکمه «نشان‌شده‌ها» topbar (بدون handler، auth-shell). اگر قرار است زنده شود: `bookmarks (user_id, bookmarkable morphs, unique(user_id,bookmarkable_type,bookmarkable_id))` — فعلاً اولویت پایین.
13. **activity_log** — «آخرین وظیفه انجام شده» کارت پروژه (dash-projects) طبق CLAUDE.md از spatie/activitylog می‌آید؛ در draft_3 نیست (migration پکیج، بند C4).

## B) اختلاف draft_3.yaml با CLAUDE.md §۵

**در CLAUDE.md هست، در draft_3 نیست:**
- `users` (mobile/avatar/last_seen_at) — draft_3 مدل User ندارد.
- `project_user` با `role ENUM(manager,member)` — draft_3 فقط `belongsToMany: User` (pivot بدون role). حیاتی است: قاعده تکمیل در هدر خود draft_3 («project managers may always complete») به همین role وابسته است.
- `notifications` و `activity_log`.

**در draft_3 هست، در CLAUDE.md §۵ نیست:**
- `TaskCompleter` (task_completers) — UI آن را لازم دارد (زیربخش completers مودال وظیفه، modals)؛ draft_3 درست اضافه کرده، CLAUDE.md باید به‌روز شود.
- **کل بلوک CRM**: `Customer, CustomerActivity, CustomerMessage, Cheque` (+ pivot customer_user) — §۵ هیچ‌کدام را ندارد؛ UI کاملاً نشانشان می‌دهد (chat-customers، customer-report، script: بدهی/چک‌ها/access).
- `Letter.reply_to_id` (در §۵ letters فاقد آن است) و enum صریح `status: draft,sent,archived` (در §۵ فقط «status»).
- جزئی: §۵ برای `messages`/`attachments` فقط `created_at` دارد؛ Blueprint هر دو timestamps کامل می‌سازد.

## C) چیزهایی که Blueprint به‌تنهایی نمی‌سازد (اقدام دستی)

1. **تغییر جدول users**: migration دستی `add_profile_fields_to_users` (mobile unique, avatar, avatar_color, last_seen_at, email→nullable, احتمالاً softDeletes).
2. **ستون role روی project_user**: `belongsToMany` فقط pivot خام می‌سازد. یا migration دستی برای افزودن `role enum + unique(project_id,user_id)`، یا مدل صریح `ProjectMember` مثل `WorkspaceMember` تعریف کنید (تمیزتر).
3. **notifications**: `php artisan notifications:table`.
4. **activity_log**: `vendor:publish` مهاجرت spatie/laravel-activitylog.
5. **Unique index روی pivotهای Blueprint**: `task_user`, `label_task`, `customer_user` بدون `unique(a,b)` و بدون `index(user_id)` ساخته می‌شوند — دستی اضافه شود (task_user.user_id برای شمارنده‌های داشبورد/nav badge پرترافیک‌ترین کوئری است).
6. **BelongsToWorkspace trait + global scope** — طبق نُت خود فایل، دستی.
7. جداول جدید بندهای A (poll_votes، task_views، presence_sessions، letter_recipients) — یا به YAML اضافه شوند یا migration دستی.

## D) نکات ریز ناسازگار با رفتار UI

1. **WorkspaceInvitation تک‌مصرفه است** (`used_by` تکی) ولی UI می‌گوید «هر کس با این لینک به‌عنوان "عضو" وارد می‌شود» + اعتبار ۷ روز (مدیریت میزکار) → لینک چندمصرفه: `used_by` حذف و `invitation_uses (invitation_id, user_id, used_at)` یا حداقل `uses_count`؛ فیلد `role default:member` هم برای آینده مفید است.
2. **mobile باید identifier اصلی باشد**: CLAUDE.md آن را nullable گرفته ولی login و افزودن عضو فقط با موبایل‌اند → `mobile` عملاً required/unique و `email` nullable.
3. **Letter.number بدون unique**: شماره خودکار سالانه «۱۴۰۵/۱۲۶» (نامه‌ها) → `unique(workspace_id, number)` + تخصیص سریال در transaction (یا جدول `letter_sequences(workspace_id, jalali_year, last_no)`)؛ رشته «۱۴۰۵/۱۲۶» را با دو فیلد `year_jalali smallInteger` + `seq integer` ذخیره کنید تا sort/uniqueness درست باشد.
4. **یکتایی گفتگوی direct**: پنل همکاران «ساخت/بازکردن direct» (script) — هیچ constraint ای مانع دو conversation تکراری بین همان دو نفر نیست → فیلد `direct_key string unique nullable` (hash مرتب‌شده دو user_id) یا enforcement در سرویس.
5. **ایندکس completed_at**: تب «انجام شده روزانه» و گزارش‌گیری (project-tasks، customer-report) روی `completed_at` فیلتر می‌کنند → `index(workspace_id, completed_at)` به Task اضافه شود.
6. **enum وضعیت مشتری**: `pending` در UI یعنی «در حال مذاکره» (chat-customers) — نام `negotiating` گویاتر است؛ اگر `pending` می‌ماند، نگاشت مستند شود. `Cheque.status=bounced` در UI نیست (فقط pending/passed) — اشکالی ندارد ولی UI برایش state ندارد.
7. **CustomerActivity.report اجباری** با اعتبارسنجی UI («این فیلد الزامی است»، مودال گزارش تماس) سازگار است ✓؛ ولی `type` چهار حالته است در حالی که toggle UI فقط `in/out` دارد — `meeting/note` از کجا ست می‌شوند؟ (مبهم؛ بند A11).
8. **Task.priority/recurring/reminder در فرم Create ورودی ندارند** (فقط در View نمایش داده می‌شوند — modals) — شکاف UI است نه مدل، ولی یعنی این ستون‌ها فعلاً فقط از seeder/recurrence پر می‌شوند.
9. **weight بدون قید بازه**: UI مقدار ۱..۵ فرض می‌کند (script) و input فرم هاردکد «۱» است — validation اپلیکیشن `between:1,5` لازم است.
10. **onArchive در دمو حذف می‌کند نه آرشیو** (script) — مدل `is_archived` درست است؛ پیاده‌سازی باید از مدل پیروی کند نه از mock.
11. **آمار «دارای پیشرفت»** (باز + حداقل یک checklist تیک‌خورده — §۶ و پنل آمار پروژه): کوئری تجمیعی به `checklist_items(task_id, is_done)` نیاز دارد → `index(task_id, is_done)` روی checklist_items بی‌ضرر و مفید.
12. **جستجوی سراسری LIKE** (topbar): حداقل `index(workspace_id, title)` روی tasks و `fulltext/like` روی messages.body در scope گفتگوهای کاربر — در حجم بالا کند می‌شود؛ فعلاً قابل قبول طبق فاز ۵.
13. **Conversation.avatar و name برای direct** nullable اند ✓ ولی رنگ آواتار گروه (`convAv`) جایی ذخیره نمی‌شود → یا `conversations.color string:7 nullable` یا اشتقاق از id.
14. **boost آماری seed** (script) معادل مدل ندارد — نباید وارد schema شود؛ فقط seeder واقعی‌تر بسازد (طبق §۹ CLAUDE.md).

**جمع‌بندی بحرانی‌ترین‌ها:** (۱) role روی project_user، (۲) فیلدهای users/موبایل‌محور شدن auth، (۳) poll_votes، (۴) task_views، (۵) letter_recipients + سریال نامه، (۶) چندمصرفه شدن invitation، (۷) presence_sessions، (۸) notifications/activity_log خارج از Blueprint.

فایل‌های مرجع: /root/.claude/uploads/9bf6e05c-cc47-5262-b38b-5e2e0ae2d60e/89fb610f-draft_3.yaml · /root/.claude/uploads/9bf6e05c-cc47-5262-b38b-5e2e0ae2d60e/cb04c6dd-CLAUDE_2.md (§۵ خطوط 102–197، §۶ خطوط 206–236)