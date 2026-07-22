<?php

namespace Database\Seeders;

use App\Models\BoardColumn;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo dataset per spec §9: the «رایان» workspace with 12 Persian members
     * and the base projects. Tasks/conversations arrive in later phases.
     */
    public function run(): void
    {
        $owner = User::factory()->create([
            'name' => 'محمد پارسا پرسته',
            'mobile' => '09120000001',
            'email' => 'admin@taskwork.test',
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
            $user = User::factory()->create([
                'name' => $name,
                'mobile' => sprintf('091200000%02d', $i + 2),
                'email' => null,
                'email_verified_at' => null,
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
