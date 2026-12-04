<?php

namespace Database\Seeders\Site;

use App\Models\Section;
use Illuminate\Database\Seeder;

/** Sample section copy; turns every section on. Run by hand (see SiteSettingsSeeder). */
class SiteSectionsSeeder extends Seeder
{
    public function run(): void
    {
        $copy = [
            'hero' => ['Events people remember', 'যে অনুষ্ঠান মনে থাকে', 'We plan weddings, corporate events and conferences, and we run registration, tickets and check-in for open events.', 'আমরা বিয়ে, কর্পোরেট অনুষ্ঠান ও সম্মেলন পরিকল্পনা করি, এবং উন্মুক্ত অনুষ্ঠানের নিবন্ধন, টিকিট ও চেক-ইন চালাই।'],
            'events' => ['Upcoming events', 'আসন্ন অনুষ্ঠান', 'Pick an event, choose your ticket and register in a minute.', 'একটি অনুষ্ঠান বেছে নিন, টিকিট নিন এবং এক মিনিটে নিবন্ধন করুন।'],
            'about' => ['About us', 'আমাদের সম্পর্কে', "Orvyx Events started in Banani in 2014 with one wedding and a very long checklist.\n\nToday our team plans family celebrations and runs public events for companies, communities and charities across Bangladesh.", "অর্ভিক্স ইভেন্টস ২০১৪ সালে বনানীতে একটি বিয়ে আর একটি অনেক লম্বা চেকলিস্ট নিয়ে শুরু হয়েছিল।\n\nআজ আমাদের দল পারিবারিক উৎসব পরিকল্পনা করে এবং সারা বাংলাদেশে কোম্পানি, সংগঠন ও দাতব্য প্রতিষ্ঠানের জন্য উন্মুক্ত অনুষ্ঠান চালায়।"],
            'services' => ['What we plan', 'আমরা যা পরিকল্পনা করি', 'Three kinds of event, planned end to end.', 'তিন ধরনের অনুষ্ঠান, শুরু থেকে শেষ পর্যন্ত পরিকল্পিত।'],
            'testimonials' => ['What clients say', 'ক্লায়েন্টরা যা বলেন', 'Brides, organisers and companies we have worked with.', 'যাদের সাথে আমরা কাজ করেছি সেই কনে, আয়োজক ও কোম্পানির কথা।'],
            'gallery' => ['Gallery', 'গ্যালারি', 'Moments from our events.', 'আমাদের অনুষ্ঠানের কিছু মুহূর্ত।'],
            'team' => ['Meet the team', 'আমাদের দলের সাথে পরিচিত হন', 'The people who run your day.', 'যারা আপনার দিনটি চালান।'],
            'contact' => ['Get in touch', 'যোগাযোগ করুন', 'Questions about an event or a booking? We reply within one working day.', 'কোনো অনুষ্ঠান বা বুকিং নিয়ে প্রশ্ন? আমরা এক কার্যদিবসের মধ্যে উত্তর দিই।'],
        ];

        $order = 0;

        foreach ($copy as $key => [$title, $title2, $content, $content2]) {
            Section::query()->updateOrCreate(['key' => $key], [
                'title' => $title,
                'title_2nd' => $title2,
                'content' => $content,
                'content_2nd' => $content2,
                'sort_order' => $order += 10,
                'is_visible' => true,
            ]);
        }
    }
}
