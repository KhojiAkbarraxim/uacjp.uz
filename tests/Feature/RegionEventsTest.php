<?php

namespace Tests\Feature;

use App\Models\News;
use App\Models\Region;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegionEventsTest extends TestCase
{
    use RefreshDatabase;

    private function region(string $slug, string $name): Region
    {
        return Region::create([
            'slug' => $slug,
            'name_en' => $name, 'name_uz' => $name,
            'short_name_en' => $name, 'short_name_uz' => $name,
            'image' => 'images/regions/placeholder.webp',
            'hero_image' => 'images/regions/placeholder.webp',
        ]);
    }

    private function article(string $slug, string $title, string $date): News
    {
        return News::create([
            'slug' => $slug,
            'title_en' => $title, 'title_uz' => $title,
            'date' => $date,
            'summary_uz' => 'Qisqaça mazmun.',
        ]);
    }

    /**
     * The whole point of the pivot: a meeting two chapters held together is
     * listed on both region pages rather than having to pick one.
     */
    public function test_a_joint_article_appears_on_both_region_pages(): void
    {
        $kansai = $this->region('kansai', 'UAC Kansai');
        $chubu = $this->region('chubu', 'UAC Chubu');

        $joint = $this->article('birgalikdagi-yigin', 'Birgalikdagi ilmiy yigin', '2026-01-24');
        $joint->regions()->sync([$kansai->id, $chubu->id]);

        foreach (['kansai', 'chubu'] as $slug) {
            $this->get("/regions/{$slug}")->assertOk()
                ->assertSee('Birgalikdagi ilmiy yigin')
                ->assertSee(route('news.show', 'birgalikdagi-yigin'), false);
        }
    }

    public function test_a_region_only_shows_its_own_articles(): void
    {
        $kansai = $this->region('kansai', 'UAC Kansai');
        $this->region('kyushu', 'UAC Kyushu');

        $this->article('kansai-yigilishi', 'Kansai yigilishi', '2025-09-20')
            ->regions()->sync([$kansai->id]);

        $this->get('/regions/kansai')->assertOk()->assertSee('Kansai yigilishi');
        $this->get('/regions/kyushu')->assertOk()->assertDontSee('Kansai yigilishi');
    }

    /**
     * A chapter with nothing behind it says so, rather than being filled with
     * invented "local activities" the way the page used to be.
     */
    public function test_a_region_without_articles_shows_an_honest_empty_state(): void
    {
        $this->region('kyushu', 'UAC Kyushu');

        $this->get('/regions/kyushu')->assertOk()
            ->assertSee('Bu hududda hali tadbir ötkazilmagan', false);
    }

    public function test_the_regions_index_counts_each_chapter_s_articles(): void
    {
        $kansai = $this->region('kansai', 'UAC Kansai');
        $this->region('kyushu', 'UAC Kyushu');

        foreach ([['a', '2025-01-01'], ['b', '2025-06-01'], ['c', '2026-01-01']] as [$slug, $date]) {
            $this->article($slug, "Tadbir {$slug}", $date)->regions()->sync([$kansai->id]);
        }

        $page = $this->get('/regions')->assertOk();

        // Three for Kansai, and no count chip at all for the empty chapter.
        $html = $page->getContent();
        $this->assertSame(1, substr_count($html, 'data-events-count="3"'));
        $this->assertSame(1, substr_count($html, 'data-events-count='));
    }

    public function test_articles_are_grouped_newest_year_first(): void
    {
        $kansai = $this->region('kansai', 'UAC Kansai');

        $this->article('eski', 'Eski tadbir', '2024-06-21')->regions()->sync([$kansai->id]);
        $this->article('yangi', 'Yangi tadbir', '2026-09-12')->regions()->sync([$kansai->id]);

        $html = $this->get('/regions/kansai')->assertOk()->getContent();

        $this->assertLessThan(
            strpos($html, 'Eski tadbir'),
            strpos($html, 'Yangi tadbir'),
            'The most recent year should come first on the region timeline.'
        );
    }
}
