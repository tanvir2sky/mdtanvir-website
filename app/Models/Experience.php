<?php

namespace App\Models;

use App\Models\Concerns\ClearsPortfolioCache;
use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Experience extends Model
{
    use ClearsPortfolioCache, HasTranslations;

    protected $fillable = [
        'company', 'url', 'role', 'period', 'is_current',
        'focus', 'highlights', 'tags', 'sort_order',
    ];

    protected array $translatable = ['role', 'focus', 'highlights'];

    /** Month abbreviations used in periods such as "Nov 2023 - Present". */
    private const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

    protected function casts(): array
    {
        return [
            'role' => 'array',
            'focus' => 'array',
            'highlights' => 'array',
            'tags' => 'array',
            'is_current' => 'boolean',
        ];
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /** The period in the current locale, e.g. "Nov 2023 - Present" → "Nov. 2023 - Heute". */
    public function displayPeriod(): string
    {
        return preg_replace_callback(
            '/\b(Present|'.implode('|', self::MONTHS).')\b/',
            fn (array $match) => __($match[1]),
            (string) $this->period
        );
    }

    /**
     * Length of a finished job, e.g. "5 yrs" or "5 mos", from a period like
     * "Mar 2018 - Nov 2023" or "2018 - 2020". Null when it can't be worked out.
     */
    public function duration(): ?string
    {
        $month = '(?:('.implode('|', self::MONTHS).')\s+)?';

        if (! preg_match('/^'.$month.'(\d{4})\s*[-–]\s*'.$month.'(\d{4})$/', trim((string) $this->period), $m)) {
            return null;
        }

        $toMonths = fn (string $name, string $year) => (int) $year * 12 + ($name === '' ? 0 : array_search($name, self::MONTHS));
        $months = $toMonths($m[3], $m[4]) - $toMonths($m[1], $m[2]);

        if ($months <= 0) {
            return null;
        }

        return $months < 12
            ? trans_choice(':count mo|:count mos', $months)
            : trans_choice(':count yr|:count yrs', intdiv($months, 12));
    }
}
