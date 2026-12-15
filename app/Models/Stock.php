<?php

namespace App\Models;

use App\Models\Concerns\HasPriceChange;
use Database\Factories\StockFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property string $ticker
 * @property-read float|null $price_change
 * @property-read float|null $price_change_percent
 */
class Stock extends Model
{
    /** @use HasFactory<StockFactory> */
    use HasFactory, HasPriceChange;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'price' => 'float',
            'previous_close' => 'float',
            'market_cap' => 'float',
            'pe_ratio' => 'float',
            'dividend_yield' => 'float',
            'revenue_growth' => 'float',
            'pb_ratio' => 'float',
            'is_lq45' => 'boolean',
            'is_active' => 'boolean',
            'data_date' => 'date',
            'as_of' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'ticker';
    }

    protected function latestLevel(): ?float
    {
        return $this->price === null ? null : (float) $this->price;
    }

    public function prices(): HasMany
    {
        return $this->hasMany(StockPrice::class);
    }

    public function quote(): HasOne
    {
        return $this->hasOne(StockQuote::class);
    }

    public function intradayPoints(): HasMany
    {
        return $this->hasMany(IntradayPoint::class);
    }

    public function corporateEvents(): HasMany
    {
        return $this->hasMany(CorporateEvent::class);
    }

    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    /**
     * Stocks in the Universe that are not Inactive.
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function watchers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'watchlist_items')->withTimestamps();
    }

    /**
     * Match ticker or name, case-insensitively.
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($term)).'%';

        $query->where(function (Builder $q) use ($like) {
            $q->whereRaw('LOWER(ticker) LIKE ? ESCAPE ?', [$like, '\\'])
                ->orWhereRaw('LOWER(name) LIKE ? ESCAPE ?', [$like, '\\']);
        });
    }
}
