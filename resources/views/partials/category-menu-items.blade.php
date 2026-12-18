{{-- Пункты меню категорий (menu1 темы): в шапке и в прилипающей шапке. --}}
@php
    $categoryIcons = [
        'akkumulyatori' => 'battery', 'moto-akkumulyatori' => 'moto',
        'gruzovie-akkumulyatori' => 'truck', 'avtomasla' => 'oil',
        'avtotovari' => 'accessories', 'avtokhimiya-i-tekhnicheskie-zhidkosti' => 'chemistry',
        'zaryadnie-ustroystva' => 'charger', 'akkumu' => 'traction',
        'klemmi' => 'terminal', 'lampi' => 'bulb',
    ];
@endphp
@foreach ($categoryMenu as ['category' => $menuCategory, 'children' => $children])
    <li class="menu__level-1-li {{ $children !== [] ? 'has-children' : '' }}">
        <a class="menu__level-1-a" href="{{ route('category.show', $menuCategory) }}">
            @if (isset($categoryIcons[$menuCategory->slug]))
                <img class="menu-symbol" src="{{ Vite::asset('resources/images/menu/'.$categoryIcons[$menuCategory->slug].'.svg') }}" alt="" width="20" height="20">
            @elseif ($menuCategory->hasFontIcon())
                <i class="menu__level-1-icon {{ $menuCategory->icon }} fa-fw"></i>
            @elseif ($menuCategory->icon)
                <img src="{{ Illuminate\Support\Facades\Storage::disk('public')->url($menuCategory->icon) }}" alt="{{ $menuCategory->name }}" class="menu__level-1-img" loading="lazy" />
            @endif
            @if ($mobileLabel = config('shop.mobile_category_labels.'.$menuCategory->slug))
                <span class="visible-xs-inline visible-sm-inline">{{ $mobileLabel }}</span><span class="hidden-xs hidden-sm">{{ $menuCategory->name }}</span>
            @else
                {{ $menuCategory->name }}
            @endif
        </a>
        @if ($children !== [])
            <button type="button" class="menu__pm menu__level-1-pm visible-xs visible-sm" aria-expanded="false" aria-label="Разделы: {{ $menuCategory->name }}"><i class="fa fa-plus" aria-hidden="true"></i><i class="fa fa-minus" aria-hidden="true"></i></button>
            <div class="menu__level-2 {{ count($children) > 12 ? 'column-3' : 'column-1' }}">
                @foreach ($children as $child)
                    <div class="menu__level-2-ul {{ count($children) > 12 ? 'col-md-4' : 'col-md-12' }}">
                        <a class="menu__level-2-a" href="{{ $child['url'] }}">{{ $child['title'] }}</a>
                    </div>
                @endforeach
            </div>
        @endif
    </li>
@endforeach
