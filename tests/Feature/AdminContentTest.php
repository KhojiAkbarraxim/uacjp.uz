<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Member;
use App\Models\News;
use App\Models\Region;
use App\Models\SiteSetting;
use App\Support\ImageConverter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AdminContentTest extends TestCase
{
    use RefreshDatabase;

    /** 1×1 transparent PNG, so uploads work without the GD extension. */
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withSession(['admin_authenticated' => true, 'admin_email' => 'admin@uacjp.uz']);
    }

    public function test_seeded_content_screens_render(): void
    {
        $this->artisan('static:seed')->assertSuccessful();

        $region = Region::first();
        $member = Member::first();
        $event = Event::first();
        $news = News::first();

        foreach ([
            '/admin/dashboard', '/admin/settings',
            '/admin/regions', '/admin/regions/create', "/admin/regions/{$region->id}/edit",
            '/admin/members', '/admin/members/create', "/admin/members/{$member->id}/edit",
            '/admin/events', '/admin/events/create', "/admin/events/{$event->id}/edit",
            '/admin/news', '/admin/news/create', "/admin/news/{$news->id}/edit",
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get("/admin/regions/{$region->id}/edit")->assertSee($region->secretaries->first()->name);
    }

    public function test_region_can_be_created_with_secretaries_and_lists(): void
    {
        $this->post(route('admin.regions.store'), [
            'name_uz' => 'UAC Şikoku',
            'short_name_uz' => 'Şikoku',
            'universities_uz' => "Ehime universiteti\nKoçi universiteti",
            'universities_ja' => "愛媛大学\n高知大学",
            'activities' => '[{"title": {"uz": "Uçraşuv"}}]',
            'secretaries' => [
                ['name' => 'Jasur Aliev', 'role_uz' => 'Mintaqaviy kotib', 'telegram' => '@jasur'],
                ['name' => ''],
            ],
        ])->assertRedirect(route('admin.regions.index'));

        // The slug is transliterated from the Uzbek name: S -> S, c -> c.
        $region = Region::where('slug', 'uac-sikoku')->firstOrFail();

        // Uzbek is the spine of the list; an untranslated line reuses it.
        $this->assertSame(
            ['uz' => 'Koçi universiteti', 'en' => 'Koçi universiteti', 'ja' => '高知大学'],
            $region->universities[1],
        );
        $this->assertSame('Uçraşuv', $region->activities[0]['title']['uz']);
        $this->assertSame(['Jasur Aliev'], $region->secretaries->pluck('name')->all());

        $this->get('/regions/uac-sikoku')->assertOk()->assertSee('UAC Şikoku')->assertSee('Jasur Aliev');
    }

    public function test_region_rejects_invalid_json_and_duplicate_slug(): void
    {
        Region::create(['slug' => 'kanto', 'name_uz' => 'UAC Kanto', 'short_name_uz' => 'Kanto']);

        // A slug the admin typed is never renumbered - the clash is reported.
        $this->post(route('admin.regions.store'), [
            'slug' => 'kanto',
            'name_uz' => 'Boşqa',
            'short_name_uz' => 'Boşqa',
            'gallery' => '{not json',
        ])->assertSessionHasErrors(['slug', 'gallery']);
    }

    public function test_region_lists_keep_japanese_characters_whole(): void
    {
        $region = Region::create(['slug' => 'kanto', 'name_uz' => 'UAC Kanto', 'short_name_uz' => 'Kanto']);

        // 慶 is E6 85 B6: a byte-mode \R split treats the 0x85 as a line break
        // and leaves malformed UTF-8 that cannot be saved as JSON.
        $this->put(route('admin.regions.update', $region), [
            'slug' => 'kanto',
            'name_uz' => 'UAC Kanto',
            'short_name_uz' => 'Kanto',
            'universities_uz' => "Keyo universiteti\nTokio universiteti",
            'universities_ja' => "慶應義塾大学\n東京大学",
        ])->assertRedirect(route('admin.regions.index'));

        $this->assertSame(['慶應義塾大学', '東京大学'], array_column($region->fresh()->universities, 'ja'));
    }

    public function test_region_update_replaces_secretaries_and_delete_cascades(): void
    {
        $region = Region::create(['slug' => 'kansai', 'name_uz' => 'UAC Kansai', 'short_name_uz' => 'Kansai']);
        $region->secretaries()->create(['name' => 'Old Person']);

        $this->put(route('admin.regions.update', $region), [
            'slug' => 'kansai',
            'name_uz' => 'UAC Kansai',
            'short_name_uz' => 'Kansai',
            'secretaries' => [['name' => 'New Person']],
        ])->assertRedirect(route('admin.regions.index'));

        $this->assertSame(['New Person'], $region->fresh()->secretaries->pluck('name')->all());

        $this->delete(route('admin.regions.destroy', $region))->assertRedirect(route('admin.regions.index'));
        $this->assertDatabaseCount('region_secretaries', 0);
    }

    public function test_member_crud_generates_filter_keys(): void
    {
        $this->post(route('admin.members.store'), [
            'name' => 'Laylo Karimova',
            // The members page renders Executive / Ambassador / Staff; a member
            // saved under one of the legacy types would not appear at all.
            'type' => 'Executive',
            'field_uz' => 'Maʼlumotlar fani',
            'region_uz' => 'Kanto',
        ])->assertRedirect(route('admin.members.index'));

        $member = Member::firstOrFail();
        $this->assertSame('malumotlar-fani', $member->field_slug);
        $this->assertSame('kanto', $member->region_slug);

        $this->get('/members')->assertOk()->assertSee('Laylo Karimova');

        $this->put(route('admin.members.update', $member), ['name' => 'Laylo K.', 'type' => 'Staff'])->assertRedirect();
        $this->assertSame('Staff', $member->fresh()->type);

        $this->delete(route('admin.members.destroy', $member))->assertRedirect();
        $this->assertDatabaseCount('members', 0);
    }

    public function test_event_past_flag_follows_date(): void
    {
        $base = ['title_uz' => 'Forum', 'location_uz' => 'Tokio', 'type_uz' => 'Forum'];

        $this->post(route('admin.events.store'), $base + ['date' => now()->subDay()->toDateString()]);
        $this->post(route('admin.events.store'), $base + ['date' => now()->addMonth()->toDateString()]);

        $this->assertSame([true, false], Event::orderBy('date')->pluck('is_past')->all());
        $this->get('/activities')->assertOk()->assertSee('Forum');
    }

    public function test_news_image_upload_is_stored_and_removed(): void
    {
        $this->post(route('admin.news.store'), [
            'title_uz' => 'Katta eʼlon',
            'date' => '2026-11-01',
            'thumbnail_file' => UploadedFile::fake()->createWithContent('cover.png', base64_decode(self::PNG)),
        ])->assertRedirect(route('admin.news.index'));

        $news = News::firstOrFail();
        $this->assertStringStartsWith('uploads/news/', $news->thumbnail);
        $this->assertFileExists(public_path($news->thumbnail));

        $this->get('/')->assertOk()->assertSee('Katta eʼlon');

        $this->delete(route('admin.news.destroy', $news));
        $this->assertFileDoesNotExist(public_path($news->thumbnail));
    }

    public function test_uploaded_images_are_converted_to_webp(): void
    {
        if (! ImageConverter::available()) {
            $this->markTestSkipped('GD with WebP support is not installed here.');
        }

        $this->post(route('admin.news.store'), [
            'title_uz' => 'WebP sinovi',
            'date' => '2026-11-01',
            'thumbnail_file' => UploadedFile::fake()->createWithContent('cover.png', base64_decode(self::PNG)),
        ])->assertRedirect(route('admin.news.index'));

        $news = News::firstOrFail();
        $this->assertStringEndsWith('.webp', $news->thumbnail);
        $this->assertFileExists(public_path($news->thumbnail));
        $this->assertSame('image/webp', mime_content_type(public_path($news->thumbnail)));
    }

    public function test_news_gallery_images_are_added_and_removed(): void
    {
        $this->post(route('admin.news.store'), [
            'title_uz' => 'Galereyali maqola',
            'date' => '2026-11-01',
            'gallery_images' => [
                UploadedFile::fake()->createWithContent('a.png', base64_decode(self::PNG)),
                UploadedFile::fake()->createWithContent('b.png', base64_decode(self::PNG)),
                UploadedFile::fake()->createWithContent('c.png', base64_decode(self::PNG)),
            ],
        ])->assertRedirect(route('admin.news.index'));

        $news = News::firstOrFail();
        $this->assertCount(3, $news->images);
        $this->assertSame([1, 2, 3], $news->images->pluck('sort_order')->all());
        foreach ($news->images as $image) {
            $this->assertFileExists(public_path($image->path));
        }

        $this->get('/news/'.$news->slug)->assertOk();

        $firstImage = $news->images->first();
        $this->put(route('admin.news.update', $news), [
            'title_uz' => 'Galereyali maqola',
            'date' => '2026-11-01',
            'delete_images' => [$firstImage->id],
        ])->assertRedirect(route('admin.news.index'));

        $news->refresh();
        $this->assertCount(2, $news->images);
        $this->assertFileDoesNotExist(public_path($firstImage->path));

        $this->delete(route('admin.news.destroy', $news));
        foreach ($news->images as $image) {
            $this->assertFileDoesNotExist(public_path($image->path));
        }
    }

    public function test_news_gallery_is_capped_at_seven_images(): void
    {
        $files = array_map(
            fn ($i) => UploadedFile::fake()->createWithContent("g{$i}.png", base64_decode(self::PNG)),
            range(1, 8),
        );

        $this->post(route('admin.news.store'), [
            'title_uz' => 'Toʻlib ketgan galereya',
            'date' => '2026-11-01',
            'gallery_images' => $files,
        ])->assertSessionHasErrors(['gallery_images']);

        $this->assertSame(0, News::count());
    }

    public function test_news_article_page_shows_full_text(): void
    {
        $this->post(route('admin.news.store'), [
            'title_uz' => 'Bahorgi uçraşuv',
            'date' => '2026-04-01',
            'summary_uz' => 'Qisqa matn.',
            'body_uz' => "Birinçi abzas.\n\nIkkinçi abzas.",
        ])->assertRedirect(route('admin.news.index'));

        $this->assertSame('bahorgi-ucrasuv', News::firstOrFail()->slug);

        $this->get('/')->assertSee('Qisqa matn.')->assertSee(route('news.show', 'bahorgi-ucrasuv'));
        $this->get('/news/bahorgi-ucrasuv')->assertOk()->assertSee('Ikkinçi abzas.');
    }

    public function test_static_seed_imports_the_real_article(): void
    {
        $this->artisan('static:seed')->assertSuccessful();

        $news = News::where('slug', '2024-05-27-first-meeting-of-the-year')->sole();
        $this->assertFileExists(public_path($news->thumbnail));
        $this->get('/news/'.$news->slug)->assertOk()->assertSee('Tsukuba');
    }

    public function test_settings_update_public_footer(): void
    {
        $this->put(route('admin.settings.update'), [
            'contact_email' => 'info@uacjp.uz',
            'social_telegram' => 'https://t.me/uacjp',
            'hero_caption_en' => 'Custom caption',
        ])->assertRedirect();

        $this->assertSame('info@uacjp.uz', SiteSetting::get('contact.email'));

        $this->get('/')->assertOk()
            ->assertSee('info@uacjp.uz')
            ->assertSee('https://t.me/uacjp')
            ->assertSee('Custom caption');
    }

    /**
     * The client asked for the ambassadors' Facebook/Instagram/Telegram links
     * to be fillable from the admin panel, so a link saved on the form has to
     * reach the member's card on the public page.
     */
    public function test_contact_links_saved_in_the_admin_reach_the_members_page(): void
    {
        $this->post(route('admin.members.store'), [
            'name' => 'Link Probe',
            'type' => 'Ambassador',
            'facebook_url' => 'https://facebook.com/linkprobe',
            'telegram_url' => 'https://t.me/linkprobe',
        ])->assertRedirect(route('admin.members.index'));

        $member = Member::where('name', 'Link Probe')->firstOrFail();

        $this->assertSame('https://facebook.com/linkprobe', $member->facebook_url);
        $this->assertNull($member->instagram_url);

        $this->get('/members')->assertOk()
            ->assertSee('https://facebook.com/linkprobe', false)
            ->assertSee('https://t.me/linkprobe', false);
    }

    public function test_a_contact_link_that_is_not_a_url_is_rejected(): void
    {
        $this->post(route('admin.members.store'), [
            'name' => 'Bad Link',
            'type' => 'Ambassador',
            'facebook_url' => 'not a url',
        ])->assertSessionHasErrors('facebook_url');

        $this->assertDatabaseMissing('members', ['name' => 'Bad Link']);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(public_path('uploads/news'));

        parent::tearDown();
    }
}
