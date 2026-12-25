<?php

namespace App\Http\Controllers;

use App\Models\DeliveryZone;
use App\Models\Page;
use App\Models\ServiceOffer;
use App\Services\Catalog\ServicePriceTable;
use App\Services\Catalog\TradeInTable;
use App\Services\Seo\TrackingParams;
use Artesaos\SEOTools\Facades\SEOTools;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PageController extends Controller
{
    public function redirectDelivery(Request $request): RedirectResponse
    {
        return redirect()->route('page.show', [
            'page' => Page::DELIVERY_SLUG,
            ...TrackingParams::from($request),
        ], 301);
    }

    public function show(Page $page): View
    {
        // Таблица скидок на странице «Трейд-ин» строится из типов корпусов (см. TradeInTable).
        $content = TradeInTable::render((string) $page->description, always: $page->slug === config('shop.trade_in.page_slug'));
        // Таблица цен на обслуживание строится из service_prices (см. ServicePriceTable).
        $content = ServicePriceTable::render($content, always: $page->slug === config('shop.service_prices.page_slug'));

        SEOTools::setTitle($page->meta_title ?: $page->title, appendDefault: ! $page->meta_title);
        SEOTools::setDescription($page->meta_description ?: $this->description($page, $content));

        return view(match ($page->slug) {
            'uslugi' => 'services',
            Page::DELIVERY_SLUG => 'delivery',
            default => 'page',
        }, [
            'page' => $page,
            'content' => $content,
            'zoneGroups' => $page->slug === Page::DELIVERY_SLUG ? $this->deliveryZoneGroups() : collect(),
            'offers' => $page->slug === 'uslugi' ? ServiceOffer::query()->active()->ordered()->get() : collect(),
        ]);
    }

    /**
     * Районы доставки, сгруппированные по цене: сначала бесплатные, дальше
     * по возрастанию. Внутри группы порядок районов задан в админке.
     *
     * @return Collection<int, Collection<int, DeliveryZone>>
     */
    private function deliveryZoneGroups(): Collection
    {
        return DeliveryZone::query()->active()->ordered()->get()->groupBy('price')->sortKeys();
    }

    /**
     * Описание для сниппета, когда своего нет: начало текста страницы, а у
     * страниц без текста — название и магазин.
     */
    private function description(Page $page, string $content): string
    {
        // «Услуги» выводят предложения из shop.service_offers, а не текст страницы.
        if ($page->slug === 'uslugi') {
            $titles = ServiceOffer::query()->active()->ordered()->pluck('title')->map(fn (string $title): string => mb_strtolower($title))->implode(', ');

            return Str::limit('Услуги магазина «'.config('shop.name')."» в Уфе: {$titles}.", 200, preserveWords: true);
        }

        $text = (string) Str::of(html_entity_decode(strip_tags((string) preg_replace('~\[\[[^\]]+\]\]~', ' ', $content)), ENT_QUOTES | ENT_HTML5))
            ->replace("\u{00A0}", ' ')
            ->squish()
            ->limit(200, preserveWords: true);

        return $text !== '' ? $text : "{$page->title} — магазин «".config('shop.name').'» в Уфе.';
    }
}
