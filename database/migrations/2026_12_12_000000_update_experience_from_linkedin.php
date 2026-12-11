<?php

use App\Models\Experience;
use Database\Seeders\PortfolioSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * One-time data fix: brings the existing work history in line with LinkedIn
 * (titles, periods, highlights and tags). Jobs are matched by company name;
 * missing ones are skipped, and the seeder creates them on fresh installs.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('experiences')) {
            return;
        }

        foreach (PortfolioSeeder::experiences() as $job) {
            // Eloquent save, so ClearsPortfolioCache flushes the cached portfolio data.
            Experience::query()->where('company', $job['company'])->first()?->update([
                'role' => $job['role'],
                'period' => $job['period'],
                'is_current' => $job['is_current'],
                'highlights' => $job['highlights'],
                'tags' => $job['tags'],
            ]);
        }
    }

    public function down(): void
    {
        // The previous data was wrong, so there is nothing to restore.
    }
};
