@php
    $menuIcons = [
        'fa-cog' => 'parts', 'fa-tools' => 'service', 'fa-shipping-fast' => 'delivery',
        'fa-recycle' => 'trade', 'fa-briefcase' => 'business', 'fa-map-marker-alt' => 'location',
    ];
    $siteMenuItems = [['title' => 'Автозапчасти', 'href' => route('parts'), 'icon' => 'fas fa-cog', 'children' => []]];
    $businessItem = ['title' => 'Для организаций', 'href' => route('business'), 'icon' => 'fas fa-briefcase', 'children' => []];
    foreach ($mainMenu as $item) {
        if ($item->href() === route('contact')) {
            $siteMenuItems[] = $businessItem;
        }
        $siteMenuItems[] = ['title' => $item->title, 'href' => $item->href(), 'icon' => $item->icon, 'children' => $item->children];
    }
    if (! $mainMenu->contains(fn ($item) => $item->href() === route('contact'))) {
        $siteMenuItems[] = $businessItem;
    }
@endphp

@foreach ($siteMenuItems as $item)
    @php($isCurrent = $item['href'] !== null && url()->current() === strtok($item['href'], '?'))
    @php($menuIcon = $menuIcons[Illuminate\Support\Str::afterLast((string) $item['icon'], ' ')] ?? null)
    @if ($mobile)
        @if ($item['href'])
            <a href="{{ $item['href'] }}" @if ($isCurrent) aria-current="page" @endif><span class="mobile-site-menu__icon" aria-hidden="true">@if ($menuIcon)<img class="menu-symbol" src="{{ Vite::asset('resources/images/menu/'.$menuIcon.'.svg') }}" width="20" height="20" alt="">@elseif ($item['icon'])<i class="{{ $item['icon'] }}"></i>@endif</span>{{ $item['title'] }}</a>
        @else
            <span class="mobile-site-menu__subheading">{{ $item['title'] }}</span>
        @endif
        @foreach ($item['children'] as $child)
            <a href="{{ $child->href() }}"><span class="mobile-site-menu__icon" aria-hidden="true"></span>{{ $child->title }}</a>
        @endforeach
    @else
        <li @class(['menu__level-1-li', 'has-children' => count($item['children']) > 0, 'is-active' => $isCurrent])>
            <a class="menu__level-1-a" @if ($item['href']) href="{{ $item['href'] }}" @endif @if ($isCurrent) aria-current="page" @endif>@if ($menuIcon)<img class="menu-symbol" src="{{ Vite::asset('resources/images/menu/'.$menuIcon.'.svg') }}" width="20" height="20" alt="">@elseif ($item['icon'])<i class="menu__level-1-icon {{ $item['icon'] }} fa-fw" aria-hidden="true"></i> @endif{{ $item['title'] }}</a>
            @if (count($item['children']) > 0)
                <span class="menu__pm menu__level-1-pm visible-xs visible-sm"><i class="fa fa-plus"></i><i class="fa fa-minus"></i></span>
                <div class="menu__level-2 column-1"><ul class="menu__level-2-ul col-md-12">
                    @foreach ($item['children'] as $child)
                        <li class="menu__level-2-li"><a class="menu__level-2-a" href="{{ $child->href() }}">{{ $child->title }}</a></li>
                    @endforeach
                </ul></div>
            @endif
        </li>
    @endif
@endforeach
