<?php

namespace Database\Seeders\Site;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/** Sample business details (invented). Run by hand: php artisan db:seed --class="Database\Seeders\Site\SiteSettingsSeeder" */
class SiteSettingsSeeder extends Seeder
{
    public function run(): void
    {
        $day = ['open' => '10:00', 'close' => '19:00', 'closed' => false];
        $half = ['open' => '10:00', 'close' => '14:00', 'closed' => false];
        $off = ['open' => null, 'close' => null, 'closed' => true];

        Setting::current()->update([
            'site_name' => 'Orvyx Events',
            'site_name_2nd' => 'অর্ভিক্স ইভেন্টস',
            'tagline' => 'Weddings, corporate events and conferences, planned end to end',
            'tagline_2nd' => 'বিয়ে, কর্পোরেট অনুষ্ঠান ও সম্মেলন, শুরু থেকে শেষ পর্যন্ত পরিকল্পিত',
            'address' => "House 24, Road 11, Banani\nDhaka 1213",
            'address_2nd' => "বাড়ি ২৪, রোড ১১, বনানী\nঢাকা ১২১৩",
            'phone' => '+880 1700 000000',
            'email' => 'hello@events.example.test',
            'currency' => 'BDT',
            'currency_symbol' => '৳',
            'hours' => ['sun' => $day, 'mon' => $day, 'tue' => $day, 'wed' => $day, 'thu' => $day, 'fri' => $off, 'sat' => $half],
            'social_links' => [
                'facebook' => 'https://facebook.com/orvyx.events.example',
                'instagram' => 'https://instagram.com/orvyx.events.example',
            ],
        ]);
    }
}
