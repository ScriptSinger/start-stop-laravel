<?php

namespace App\View\Composers;

use App\Enums\StoreReviewSource;
use App\Models\StoreReview;
use Illuminate\View\View;

class StoreReviewComposer
{
    public function compose(View $view): void
    {
        $published = StoreReview::query()->active()->ordered()->groupLimit(30, 'source');
        $reviews = StoreReview::query()->fromSub($published, 'store_reviews')->ordered()->get();
        $bySource = $reviews->groupBy(fn (StoreReview $review) => $review->source->value);
        $sources = array_filter(StoreReviewSource::cases(), fn (StoreReviewSource $source): bool => $bySource->has($source->value));

        // При одинаковом приоритете начинаем с разных площадок и отзыва с фото.
        $first = $reviews->where('sort_order', $reviews->first()?->sort_order);
        $featured = $first->sortByDesc(fn (StoreReview $review): bool => ! empty($review->photo_paths) || ! empty($review->photo_urls))
            ->unique(fn (StoreReview $review) => $review->source->value);

        $view->with([
            'storeReviews' => $featured->concat($reviews->except($featured->modelKeys())),
            'reviewSources' => $sources,
            'reviewPlatforms' => array_filter($sources, fn (StoreReviewSource $source): bool => $source->reviewsUrl() !== null),
        ]);
    }
}
