<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Collection as ProductCollection;
use App\Models\HomepageBanner;
use App\Models\HomepageSection;
use App\Models\HomepageSectionItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        $now = now();

        $heroBanners = HomepageBanner::query()
            ->active()
            ->where('placement', 'hero')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $homepageSections = HomepageSection::query()
            ->where('is_active', true)
            ->where(function (Builder $query) use ($now) {
                $query->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', $now);
            })
            ->where(function (Builder $query) use ($now) {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>=', $now);
            })
            ->with([
                'items' => function ($query) {
                    $query->where('is_active', true)
                        ->orderBy('sort_order')
                        ->orderBy('id');
                },
            ])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $categories = Category::query()
            ->where('status', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->limit(12)
            ->get();

        $newArrivals = $this->publishedProducts()
            ->orderByDesc('published_at')
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        $featuredProducts = $this->publishedProducts()
            ->where('featured', true)
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        $weeklyProducts = $this->publishedProducts()
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        return view('store.home', compact(
            'heroBanners',
            'homepageSections',
            'categories',
            'newArrivals',
            'featuredProducts',
            'weeklyProducts'
        ));
    }

    private function publishedProducts(): Builder
    {
        return Product::query()
            ->where('status', true)
            ->where(function (Builder $query) {
                $query->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            })
            ->with([
                'media' => function ($query) {
                    $query->where('status', true)
                        ->where('type', 'image')
                        ->orderByDesc('is_primary')
                        ->orderBy('sort_order')
                        ->orderBy('id');
                },
            ]);
    }
}