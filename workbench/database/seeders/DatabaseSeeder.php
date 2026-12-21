<?php

namespace Workbench\Database\Seeders;

use A17\Twill\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Workbench\App\Repositories\PageRepository;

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
    }

    /** One page with SEO fields, one without, to see both in the admin. */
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
        ]);

        app(PageRepository::class)->create([
            'published' => true,
            'title' => ['en' => 'Contacts', 'it' => 'Contatti'],
            'languages' => $languages,
        ]);
    }
}
