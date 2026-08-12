<?php

namespace Database\Seeders;

use App\Models\JobPosting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class JobPostingSeeder extends Seeder
{
    public function run(): void
    {
        $jobs = [
            ['title' => 'Community Manager', 'department' => 'Operations', 'location' => 'New York', 'country' => ['us'], 'wfh' => 'remote', 'employment_type' => 'full_time', 'sort_order' => 1],
            ['title' => 'Jr Product Designer', 'department' => 'Design', 'location' => 'Florida', 'country' => ['us'], 'wfh' => 'hybrid', 'employment_type' => 'full_time', 'sort_order' => 1],
            ['title' => 'Sr Product Designer', 'department' => 'Design', 'location' => 'Hyderabad', 'country' => ['in'], 'wfh' => 'office', 'employment_type' => 'full_time', 'sort_order' => 2],
            ['title' => 'Full Stack Developer', 'department' => 'Engineering', 'location' => 'Florida', 'country' => ['us', 'in'], 'wfh' => 'hybrid', 'employment_type' => 'full_time', 'sort_order' => 1],
            ['title' => 'Front-end Developer', 'department' => 'Engineering', 'location' => 'Hyderabad', 'country' => ['in'], 'wfh' => 'office', 'employment_type' => 'full_time', 'sort_order' => 2],
            ['title' => 'Brand & Content Lead', 'department' => 'Marketing', 'location' => 'London', 'country' => ['gb'], 'wfh' => 'remote', 'employment_type' => 'full_time', 'sort_order' => 1],
            ['title' => 'Growth Marketing Manager', 'department' => 'Marketing', 'location' => 'Hyderabad', 'country' => ['in'], 'wfh' => 'office', 'employment_type' => 'full_time', 'sort_order' => 2],
            ['title' => 'Operations Coordinator', 'department' => 'Operations', 'location' => 'Austin', 'country' => ['us'], 'wfh' => 'remote', 'employment_type' => 'full_time', 'sort_order' => 2],
            ['title' => 'Logistics Manager', 'department' => 'Operations', 'location' => 'Chicago', 'country' => ['us'], 'wfh' => 'remote', 'employment_type' => 'full_time', 'sort_order' => 3],
        ];

        foreach ($jobs as $job) {
            $slug = Str::slug($job['title']);

            JobPosting::updateOrCreate(
                ['slug' => $slug],
                array_merge($job, [
                    'slug' => $slug,
                    'description' => '<h2>About the Role</h2><p>Join Takshila and help build the world\'s first peer-to-peer luxury collectible platform.</p><h2>What You Will Do</h2><p>Collaborate with a cross-functional team to deliver high-quality work and contribute to our mission.</p><h2>Tools &amp; Skills</h2><p>Strong communication, ownership mindset, and passion for craftsmanship and design.</p>',
                    'is_published' => true,
                    'published_at' => now(),
                ])
            );
        }
    }
}
