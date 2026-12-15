<?php

namespace App\Console\Commands;

use App\Models\NewsItem;
use App\Services\News\ListingEventDetector;
use App\Services\News\NewsTagger;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('news:retag')]
class RetagNews extends Command
{
    protected $description = 'Recompute ticker tags and the Listing Event flag of every stored News Item (after editing the stoplist, keywords or Universe)';

    public function handle(NewsTagger $tagger, ListingEventDetector $listingEvents): int
    {
        $count = 0;

        NewsItem::query()->chunkById(200, function ($items) use ($tagger, $listingEvents, &$count): void {
            foreach ($items as $item) {
                $matches = $tagger->tag($item->headline, $item->snippet);

                $item->stocks()->sync(array_map(fn ($type) => ['matched_on' => $type->value], $matches));
                $item->update(['is_listing_event' => $listingEvents->matches($item->headline)]);
                $count++;
            }
        });

        $this->info("Retagged {$count} items.");

        return self::SUCCESS;
    }
}
