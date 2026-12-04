<?php

namespace Database\Seeders\Site;

use App\Models\Service;
use Illuminate\Database\Seeder;

/** Sample services: the three kinds of event the planner organises for clients (no images; add them in the admin). Run by hand (see SiteSettingsSeeder). */
class SiteServicesSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['Wedding planning', 'বিবাহ পরিকল্পনা', 'Holud, akd and reception: venue, catering, decor, photography and a day-of coordinator, handled end to end so the family can enjoy the day.', 'হলুদ, আকদ ও বৌভাত: ভেন্যু, খাবার, সাজসজ্জা, ফটোগ্রাফি ও অনুষ্ঠানের দিনের সমন্বয়কারী, শুরু থেকে শেষ পর্যন্ত আমরা সামলাই যেন পরিবার দিনটি উপভোগ করতে পারে।'],
            ['Corporate events', 'কর্পোরেট অনুষ্ঠান', 'Annual dinners, product launches, conferences and team days with registration, ticketing and check-in built in.', 'বার্ষিক নৈশভোজ, পণ্য উন্মোচন, সম্মেলন ও টিম ডে, নিবন্ধন, টিকিট ও চেক-ইনসহ।'],
            ['Birthday and family celebrations', 'জন্মদিন ও পারিবারিক উৎসব', 'Milestone birthdays, aqiqah and anniversaries for ten to two hundred guests, with themes, music and a menu to match.', 'দশ থেকে দুইশ অতিথির জন্য বিশেষ জন্মদিন, আকিকা ও বার্ষিকী, থিম, গান ও মানানসই খাবারসহ।'],
        ];

        foreach ($rows as $i => [$title, $title2, $description, $description2]) {
            Service::query()->updateOrCreate(['title' => $title], [
                'title_2nd' => $title2,
                'description' => $description,
                'description_2nd' => $description2,
                'sort_order' => ($i + 1) * 10,
                'is_visible' => true,
            ]);
        }
    }
}
