@php([$latitude, $longitude] = config('shop.map_coordinates'))
<div class="map-routes" data-map-route-view="{{ $location }}" aria-label="Построить маршрут">
    <a href="https://yandex.ru/maps/?rtext=~{{ $latitude }},{{ $longitude }}&amp;rtt=auto" target="_blank" rel="noopener noreferrer" data-map-route="yandex" data-map-route-location="{{ $location }}"><img class="map-routes__icon" src="{{ asset('yandex-maps-icon.png') }}" alt="" width="24" height="24"> Яндекс Карты <i class="fas fa-external-link-alt" aria-hidden="true"></i></a>
    <a href="https://2gis.ru/ufa/directions/points/%7C{{ $longitude }}%2C{{ $latitude }}" target="_blank" rel="noopener noreferrer" data-map-route="2gis" data-map-route-location="{{ $location }}"><img class="map-routes__icon" src="{{ asset('2gis-map-icon.png') }}" alt="" width="24" height="24"> 2ГИС <i class="fas fa-external-link-alt" aria-hidden="true"></i></a>
</div>
