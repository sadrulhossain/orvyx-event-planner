<?php

namespace Database\Seeders\Site;

use App\Models\Testimonial;
use Illuminate\Database\Seeder;

/** Sample testimonials (invented people and businesses). Run by hand (see SiteSettingsSeeder). */
class SiteTestimonialsSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['Farhana Yasmin', 'Bride, Dhaka', 'কনে, ঢাকা', 'Three hundred guests and not one thing went wrong. My family only had to show up and enjoy.', 'তিনশ অতিথি, অথচ কোনো কিছুই এলোমেলো হয়নি। আমার পরিবারকে শুধু আসতে আর উপভোগ করতে হয়েছে।'],
            ['Tanvir Ahmed', 'Admin Manager, Padma Textiles', 'অ্যাডমিন ম্যানেজার, পদ্মা টেক্সটাইলস', 'Online registration and the QR check-in saved us two hours at the door of our annual dinner.', 'অনলাইন নিবন্ধন আর কিউআর চেক-ইন আমাদের বার্ষিক নৈশভোজের প্রবেশদ্বারে দুই ঘণ্টা বাঁচিয়েছে।'],
            ['Imran Chowdhury', 'Organiser, Dhaka Tech Meetup', 'আয়োজক, ঢাকা টেক মিটআপ', 'Sessions, speakers and tickets in one place. We sold out in four days.', 'সেশন, বক্তা ও টিকিট এক জায়গায়। আমরা চার দিনে সব টিকিট বিক্রি করেছি।'],
        ];

        foreach ($rows as $i => [$name, $role, $role2, $quote, $quote2]) {
            Testimonial::query()->updateOrCreate(['author_name' => $name], [
                'author_role' => $role,
                'author_role_2nd' => $role2,
                'quote' => $quote,
                'quote_2nd' => $quote2,
                'sort_order' => ($i + 1) * 10,
                'is_visible' => true,
            ]);
        }
    }
}
