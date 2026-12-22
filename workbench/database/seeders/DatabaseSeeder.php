<?php

namespace Workbench\Database\Seeders;

use A17\Twill\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Workbench\App\Repositories\EventRepository;
use Workbench\App\Repositories\FaqRepository;
use Workbench\App\Repositories\HomepageRepository;
use Workbench\App\Repositories\PageRepository;
use Workbench\App\Repositories\PostRepository;
use Workbench\App\Repositories\ProductRepository;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $email = 'test@test.test';
        $password = 'test@test.test';

        $user = User::create([
            'name' => 'Admin',
            'email' => $email,
            'role' => 'SUPERADMIN',
            'published' => true,
        ]);

        $user->password = Hash::make($password);
        $user->save();

        $this->seedPages();
        $this->seedStructuredDataDemos();
    }

    /** One page with SEO fields, one with only its page type, to see both in the admin. */
    private function seedPages(): void
    {
        $languages = [
            ['value' => 'en', 'published' => true],
            ['value' => 'it', 'published' => true],
        ];

        app(PageRepository::class)->create([
            'published' => true,
            'title' => ['en' => 'About us', 'it' => 'Chi siamo'],
            'languages' => $languages,
            'metadata[title]' => ['en' => 'About us | Demo', 'it' => 'Chi siamo | Demo'],
            'metadata[description]' => ['en' => 'Who we are.', 'it' => 'Chi siamo.'],
            'metadata[card_type]' => 'summary_large_image',
            'metadata[schema_type]' => 'AboutPage',
        ]);

        app(PageRepository::class)->create([
            'published' => true,
            'title' => ['en' => 'Contacts', 'it' => 'Contatti'],
            'languages' => $languages,
            'metadata[schema_type]' => 'ContactPage',
        ]);
    }

    /** The home singleton, and one record per structured data type: BlogPosting, Product, Event, FAQPage. */
    private function seedStructuredDataDemos(): void
    {
        $languages = [
            ['value' => 'en', 'published' => true],
            ['value' => 'it', 'published' => true],
        ];

        app(HomepageRepository::class)->create([
            'published' => true,
            'title' => ['en' => 'Home', 'it' => 'Home'],
            'description' => ['en' => 'The demo site of the package.', 'it' => 'Il sito demo del pacchetto.'],
            'languages' => $languages,
        ]);

        app(PostRepository::class)->create([
            'published' => true,
            'title' => ['en' => 'Our new website', 'it' => 'Il nostro nuovo sito'],
            'description' => ['en' => 'Why we rebuilt it.', 'it' => 'Perché lo abbiamo rifatto.'],
            'publish_start_date' => '2026-12-01 09:00:00',
            'languages' => $languages,
        ]);

        app(ProductRepository::class)->create([
            'published' => true,
            'title' => ['en' => 'Steel bottle', 'it' => 'Borraccia in acciaio'],
            'description' => ['en' => 'A 750 ml bottle.', 'it' => 'Una borraccia da 750 ml.'],
            'sku' => 'BTL-750',
            'brand' => 'Demo',
            'price' => '24.90',
            'currency' => 'EUR',
            'availability' => 'InStock',
            'languages' => $languages,
        ]);

        app(EventRepository::class)->create([
            'published' => true,
            'title' => ['en' => 'Open day', 'it' => 'Porte aperte'],
            'description' => ['en' => 'Visit our offices.', 'it' => 'Visita i nostri uffici.'],
            'starts_at' => '2027-03-14 10:00:00',
            'ends_at' => '2027-03-14 18:00:00',
            'venue' => 'Demo HQ',
            'street' => 'Via Roma 1',
            'city' => 'Milano',
            'country' => 'IT',
            'online_url' => 'https://example.com/live',
            'languages' => $languages,
        ]);

        app(FaqRepository::class)->create([
            'published' => true,
            'title' => ['en' => 'Shipping FAQ', 'it' => 'Domande sulle spedizioni'],
            'questions' => [
                [
                    'question' => ['en' => 'How long does shipping take?', 'it' => 'Quanto dura la spedizione?'],
                    'answer' => ['en' => 'Two to four working days.', 'it' => 'Da due a quattro giorni lavorativi.'],
                ],
                [
                    'question' => ['en' => 'Can I return an order?', 'it' => 'Posso restituire un ordine?'],
                    'answer' => ['en' => 'Yes, within 30 days.', 'it' => 'Sì, entro 30 giorni.'],
                ],
            ],
            'languages' => $languages,
        ]);
    }
}
