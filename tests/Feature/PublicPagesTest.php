<?php

namespace Tests\Feature;

use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    public function test_public_pages_render_successfully(): void
    {
        $routes = [
            '/',
            '/regions',
            '/regions/kanto',
            '/news',
            '/activities',
            '/members',
            '/about',
            '/about/tariximiz',
            '/partners',
            '/contact',
            '/join',
            '/news/2024-05-27-first-meeting-of-the-year',
        ];

        foreach ($routes as $route) {
            $this->get($route)->assertOk()->assertDontSee('href="#"', false);
        }
    }

    public function test_members_page_lists_the_officers_and_not_the_old_samples(): void
    {
        $this->get('/members')
            ->assertOk()
            ->assertSee('Umirdinov Alisher')
            ->assertSee('Otabek Buriev')
            ->assertSee('Nodira Umaralieva')
            ->assertDontSee('Dilshod Abdullaev');
    }

    /**
     * Every name on the old /members/secretary page was invented, down to the
     * president@uacjp.uz style addresses, so the page went rather than being
     * refilled. The real officers live on /members, out of the admin panel.
     */
    public function test_the_invented_leadership_page_is_gone(): void
    {
        $this->get('/members/secretary')->assertNotFound();

        $members = $this->get('/members')->assertOk();

        foreach ([
            'Alisher Usmanov',
            'Nargiza Karimova',
            'Rustam Rakhimov',
            'Kamola Iskandarova',
            'Dilshod Abdullaev',
            'Malika Rustamova',
            'Nilufar Ergasheva',
            'Timur Ibragimov',
        ] as $invented) {
            $members->assertDontSee($invented);
        }
    }

    /**
     * The "Message from the President" panel carried a generic paragraph with
     * no name, photo or signature behind it, and the club has no president.
     */
    public function test_the_about_page_has_no_unattributed_president_message(): void
    {
        $this->get('/about')->assertOk()
            ->assertDontSee('Prezident murojaati')
            ->assertDontSee('Message from the President')
            ->assertDontSee('placeholder');
    }

    /**
     * The Kansai seat used to be drawn as an empty card straight from the
     * template, which the client could not remove from the admin panel.
     */
    public function test_members_page_has_no_hardcoded_vacant_seat(): void
    {
        $this->get('/members')->assertOk()
            ->assertDontSee('Being appointed')
            ->assertDontSee('Aniqlaştirilmoqda');
    }

    /**
     * The client's confirmed list: one partner and two sponsors. Everything
     * else that used to be listed was placeholder content.
     */
    public function test_only_the_confirmed_partner_and_sponsors_are_listed(): void
    {
        foreach (['/', '/partners'] as $route) {
            $page = $this->get($route)->assertOk();

            $page->assertSee('Embassy of the Republic of Uzbekistan in Japan', false)
                ->assertSee('Global Silk Road')
                ->assertSee('Baraka Group');

            // All three have a logo file, so every card shows one.
            foreach ([
                'images/partners/embassy-of-uzbekistan-japan.webp',
                'images/partners/global-silk-road.webp',
                'images/partners/baraka-group.webp',
            ] as $logo) {
                $page->assertSee($logo, false);
                $this->assertFileExists(public_path($logo));
            }

            foreach ([
                'Academic Bridges Foundation',
                'Future Research Lab',
                'Japan-Uzbek Innovation Forum',
                'Japanese Universities Network',
                'Research Institutes Alliance',
                'International Scholar Partners',
                'Ministry of Higher Education',
                'Vatandoshlar',
                'WAYU',
            ] as $removed) {
                $page->assertDontSee($removed, false);
            }
        }
    }

    public function test_the_hero_heading_and_footer_name_students_and_researchers(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Connecting Uzbek students and researchers Across Japan', false)
            ->assertSee('Connecting Uzbek students, researchers, and academic partners across Japan.', false)
            ->assertDontSee('Connecting Uzbek Scholars Across Japan', false);
    }

    public function test_hero_has_no_become_partner_button(): void
    {
        // The partner CTA stays in the closing block, so it must still appear once.
        $home = $this->get('/')->assertOk();

        $this->assertSame(1, substr_count($home->getContent(), 'data-i18n-en="Become a Partner"'));
    }

    public function test_unknown_news_returns_not_found(): void
    {
        $this->get('/news/no-such-article')->assertNotFound();
    }

    public function test_unknown_region_returns_not_found(): void
    {
        $this->get('/regions/unknown-region')->assertNotFound();
    }
}
