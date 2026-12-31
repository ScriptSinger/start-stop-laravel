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
        $counts = $reviews->countBy(fn (StoreReview $review) => $review->source->value);

        $view->with([
            'storeReviews' => $reviews,
            'reviewCounts' => $counts,
            'reviewSources' => array_filter(StoreReviewSource::cases(), fn ($source) => $counts->has($source->value)),
        ]);
    }
}
