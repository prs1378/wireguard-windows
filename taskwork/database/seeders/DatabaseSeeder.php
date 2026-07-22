<?php

namespace Database\Seeders;

use App\Models\BoardColumn;
use App\Models\Customer;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo dataset per spec §9: the «رایان» workspace with 12 Persian members
     * and the base projects. Tasks/conversations arrive in later phases.
     */
    public function run(): void
    {
        $owner = $this->makeUser([
            'name' => 'محمد پارسا پرسته',
            'mobile' => '09120000001',
            'email' => 'admin@taskwork.test',
            'email_verified_at' => now(),
            'avatar_color' => '#1a5f96',
            'last_seen_at' => now(),
        ]);

        $workspace = Workspace::create([
            'name' => 'رایان',
            'slug' => 'rayan',
            'owner_id' => $owner->id,
        ]);

        $workspace->members()->create([
            'user_id' => $owner->id,
            'role' => 'owner',
            'job_title' => 'مدیر انفورماتیک',
            'status_message' => 'در حال توسعه تسک‌ورک',
        ]);

        $team = [
            ['مرتضی محمدی', 'مدیرعامل', 'جلسه تا ساعت ۱۲', true],
            ['مصطفی احمدی', 'مدیر فروش', null, true],
            ['امیر کریمی', 'مدیر مالی', 'پیگیری حساب‌ها', false],
            ['رضا موسوی', 'حسابدار', null, true],
            ['اسما رضایی', 'حسابدار', null, false],
            ['آرزو حسینی', 'کارشناس فروش', 'تماس با مشتریان', false],
            ['آرمین نادری', 'کارشناس فروش', null, true],
            ['عرفان صادقی', 'فروش سازمانی', null, false],
            ['میثاق قاسمی', 'مسئول سایت', 'به‌روزرسانی سایت', false],
            ['سیدعلی طباطبایی', 'انباردار', null, false],
            ['نیما شریفی', 'مدیر توسعه بازار', null, false],
        ];

        foreach ($team as $i => [$name, $jobTitle, $status, $online]) {
            $user = $this->makeUser([
                'name' => $name,
                'mobile' => sprintf('091200000%02d', $i + 2),
                'last_seen_at' => $online ? now() : now()->subHours(3),
            ]);

            $workspace->members()->create([
                'user_id' => $user->id,
                'role' => $i === 0 ? 'admin' : 'member',
                'job_title' => $jobTitle,
                'status_message' => $status,
            ]);
        }

        $this->seedProjects($workspace, $owner);
        $this->seedCustomers($workspace, $owner);
    }

    /**
     * Factory-free user creation: the production image ships without dev
     * dependencies (faker), so the demo seeder must not touch factories.
     */
    private function makeUser(array $attributes): User
    {
        static $password = null;
        $password ??= Hash::make('password');

        return User::forceCreate($attributes + [
            'email' => null,
            'email_verified_at' => null,
            'password' => $password,
            'avatar_color' => User::AVATAR_COLORS[array_rand(User::AVATAR_COLORS)],
            'remember_token' => Str::random(10),
        ]);
    }

    private function seedCustomers(Workspace $workspace, User $owner): void
    {
        $sales = $workspace->members()->whereIn('job_title', ['مدیر فروش', 'کارشناس فروش'])->pluck('user_id');

        $customers = [
            ['شرکت آریا تجارت', 'آقای محمدی', 'active', ['عمده', 'تهران'], 85_000_000, 0],
            ['فروشگاه مرکزی', 'خانم اکبری', 'active', ['خرده‌فروشی'], 42_500_000, 12_000_000],
            ['شرکت پارس‌فولاد', 'آقای رستمی', 'pending', ['صنعتی'], 0, 0],
            ['بازرگانی مهرگان', 'آقای مهرگان', 'pending', ['واردات'], 0, 0],
            ['پخش تبریز', 'آقای عبدی', 'active', ['شهرستان'], 18_000_000, 5_500_000],
            ['گروه ساختمانی البرز', 'خانم صالحی', 'inactive', ['پروژه‌ای'], 230_000_000, 0],
        ];

        foreach ($customers as $i => [$name, $contact, $status, $tags, $value, $debt]) {
            $customer = Customer::create([
                'workspace_id' => $workspace->id,
                'name' => $name,
                'avatar_text' => mb_substr($name, 0, 2),
                'color' => ['#2b90d9', '#1f9d63', '#e0a020', '#d95a2b', '#7b5cd6', '#1a5f96'][$i % 6],
                'contact_name' => $contact,
                'phone' => sprintf('021-4451%02d00', $i + 1),
                'mobile' => sprintf('09355550%03d', $i + 1),
                'status' => $status,
                'owner_id' => $owner->id,
                'tags' => $tags,
                'contracts_value' => $value,
                'debt' => $debt,
                'last_contact_at' => now()->subDays($i * 2),
            ]);

            $customer->users()->sync($sales);

            $customer->customerActivities()->create([
                'user_id' => $sales->first() ?? $owner->id,
                'type' => 'call_out',
                'report' => "تماس اولیه با {$contact} انجام شد؛ کاتالوگ محصولات ارسال شد.",
                'happened_at' => now()->subDays($i * 2),
                'led_to_sale' => $value > 0,
                'invoice_amount' => $value > 0 ? $value : null,
                'invoice_date' => $value > 0 ? today()->subDays($i * 2) : null,
            ]);

            if ($debt > 0) {
                $customer->cheques()->create([
                    'amount' => $debt,
                    'due_date' => today()->addDays(10 + $i * 5),
                    'status' => 'pending',
                    'description' => 'چک تسویه بدهی',
                ]);
            }
        }
    }

    private function seedProjects(Workspace $workspace, User $owner): void
    {
        $projects = [
            ['فروش', '#1a5f96', ['برای انجام', 'تماس', 'پیگیری', 'پیگیری ۲', 'پیش فاکتور', 'فروش حضوری']],
            ['حسابداری', '#7c3aed', ['برای انجام']],
            ['فروش آنلاین (سایت)', '#0d9488', ['برای انجام']],
            ['انبار', '#a16207', ['برای انجام']],
            ['گارانتی', '#be123c', ['برای انجام']],
            ['سایت جدید', '#2b90d9', ['برای انجام']],
            ['همایش', '#ea580c', ['برای انجام']],
        ];

        $columnColors = ['#2b90d9', '#7c3aed', '#e0a020', '#0d9488', '#be123c', '#1f9d63'];
        $memberIds = $workspace->members()->pluck('user_id');

        foreach ($projects as [$name, $color, $columns]) {
            $project = Project::create([
                'workspace_id' => $workspace->id,
                'name' => $name,
                'color' => $color,
                'avatar_text' => mb_substr($name, 0, 2),
                'created_by' => $owner->id,
            ]);

            foreach ($columns as $position => $title) {
                BoardColumn::create([
                    'project_id' => $project->id,
                    'title' => $title,
                    'color' => $columnColors[$position % count($columnColors)],
                    'position' => $position,
                    'is_default' => $position === 0,
                ]);
            }

            $project->members()->create([
                'user_id' => $owner->id,
                'role' => 'manager',
            ]);

            // Spread three teammates across each project as regular members.
            foreach ($memberIds->filter(fn ($id) => $id !== $owner->id)->shuffle()->take(3) as $userId) {
                $project->members()->firstOrCreate(
                    ['user_id' => $userId],
                    ['role' => 'member'],
                );
            }
        }
    }
}
