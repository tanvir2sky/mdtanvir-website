<?php

namespace Tests\Feature;

use App\Models\Experience;
use Database\Seeders\PortfolioSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CvTest extends TestCase
{
    use RefreshDatabase;

    public function test_cv_page_shows_profile_experience_and_education(): void
    {
        $this->seed(PortfolioSeeder::class);

        $this->get(route('cv'))
            ->assertOk()
            ->assertSee('noindex, follow', false)
            ->assertSee('Senior Software Engineer')
            ->assertSee('Full-stack Developer')
            ->assertSee('Altruan GmbH')
            ->assertSee('Nov 2023 - Present')
            ->assertSee('Mar 2018 - Nov 2023')
            ->assertSee('Oct 2017 - Mar 2018')
            ->assertSee('+8801401440847')
            ->assertSee('tel:+8801401440847', false)
            ->assertSee('Dhaka, Bangladesh')
            ->assertSee('American International University-Bangladesh')
            ->assertSee('Selected projects')
            ->assertSee('9+ years')
            ->assertDontSee('QUADRA');
    }

    public function test_cv_page_is_translated_to_german(): void
    {
        $this->seed(PortfolioSeeder::class);

        $this->get(lroute('cv', [], 'de'))
            ->assertOk()
            ->assertSee('Lebenslauf')
            ->assertSee('Senior Softwareentwickler')
            ->assertSee('Full-Stack-Entwickler')
            ->assertSee('Nov. 2023 - Heute')
            ->assertSee('März 2018 - Nov. 2023')
            ->assertSee('Ausbildung');
    }

    public function test_cv_is_linked_from_home_but_not_listed_in_sitemap(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee(route('cv'), false)
            ->assertSee('View CV');

        $this->get(route('sitemap'))
            ->assertOk()
            ->assertDontSee('/cv<', false);
    }

    public function test_pdf_download_is_linked_from_home_cv_page_and_palette(): void
    {
        $this->assertFileExists(public_path(config('portfolio.cv_path')), 'The CV PDF is committed.');
        $this->assertStringNotContainsString('cv/', dirname(config('portfolio.cv_path')).'/', 'A public "cv" folder would hide the /cv page.');

        $pdf = asset(config('portfolio.cv_path'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Download CV')
            ->assertSee($pdf, false);

        $this->get(route('cv'))
            ->assertOk()
            ->assertSee('Download PDF')
            ->assertSee($pdf, false);
    }

    public function test_migration_brings_old_experience_rows_in_line_with_linkedin(): void
    {
        $old = Experience::query()->create([
            'company' => 'Altruan GmbH',
            'role' => ['en' => 'Software Engineer', 'de' => 'Softwareentwickler'],
            'period' => 'Present',
            'is_current' => true,
            'highlights' => ['en' => ['Old bullet.']],
            'tags' => ['Laravel'],
            'sort_order' => 1,
        ]);

        $migration = require database_path('migrations/2026_12_12_000000_update_experience_from_linkedin.php');
        $migration->up();

        $old->refresh();
        $this->assertSame('Full-stack Developer', $old->t('role', 'en'));
        $this->assertSame('Nov 2023 - Present', $old->period);
        $this->assertContains('Liquid', $old->tags);
        $this->assertSame(1, Experience::query()->count(), 'Missing companies are not created.');
    }

    public function test_period_display_and_duration(): void
    {
        $job = new Experience(['period' => 'Mar 2018 - Nov 2023']);
        $this->assertSame('5 yrs', $job->duration());

        $job->period = 'Oct 2017 - Mar 2018';
        $this->assertSame('5 mos', $job->duration());

        $job->period = '2018 - 2020';
        $this->assertSame('2 yrs', $job->duration());

        $job->period = 'Nov 2023 - Present';
        $this->assertNull($job->duration());

        app()->setLocale('de');
        $this->assertSame('Nov. 2023 - Heute', $job->displayPeriod());
    }
}
