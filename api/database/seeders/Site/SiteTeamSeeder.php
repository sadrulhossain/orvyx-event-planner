<?php

namespace Database\Seeders\Site;

use App\Models\TeamMember;
use Illuminate\Database\Seeder;

/** Sample team (invented people, no photos; add them in the admin). Run by hand (see SiteSettingsSeeder). */
class SiteTeamSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['Nasrin Sultana', 'Founder and Lead Planner', 'প্রতিষ্ঠাতা ও প্রধান পরিকল্পনাকারী', 'Nasrin has planned over four hundred weddings and corporate events across Dhaka, Sylhet and Chattogram.', 'নাসরিন ঢাকা, সিলেট ও চট্টগ্রামে চারশর বেশি বিয়ে ও কর্পোরেট অনুষ্ঠান পরিকল্পনা করেছেন।'],
            ['Rafiqul Islam', 'Head of Operations', 'অপারেশনস প্রধান', 'Rafiq runs the day itself: vendors, run sheets and the door.', 'রফিক অনুষ্ঠানের দিনটি চালান: ভেন্ডর, রান শিট ও প্রবেশদ্বার।'],
            ['Mim Akter', 'Design and Decor', 'ডিজাইন ও সাজসজ্জা', 'Mim turns a bare hall into the theme the client imagined.', 'মিম একটি ফাঁকা হলকে ক্লায়েন্টের কল্পনার থিমে রূপ দেন।'],
            ['Sabbir Hossain', 'Registration and Ticketing', 'নিবন্ধন ও টিকিটিং', 'Sabbir looks after guest lists, tickets and check-in.', 'সাব্বির অতিথি তালিকা, টিকিট ও চেক-ইন দেখেন।'],
        ];

        foreach ($rows as $i => [$name, $role, $role2, $bio, $bio2]) {
            TeamMember::query()->updateOrCreate(['name' => $name], [
                'role' => $role,
                'role_2nd' => $role2,
                'bio' => $bio,
                'bio_2nd' => $bio2,
                'sort_order' => ($i + 1) * 10,
                'is_visible' => true,
            ]);
        }
    }
}
