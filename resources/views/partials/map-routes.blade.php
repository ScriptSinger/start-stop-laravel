@php([$latitude, $longitude] = config('shop.map_coordinates'))
<div class="map-routes" aria-label="Построить маршрут">
    <a href="https://yandex.ru/maps/?rtext=~{{ $latitude }},{{ $longitude }}&amp;rtt=auto" target="_blank" rel="noopener noreferrer" data-map-route="yandex" data-map-route-location="{{ $location }}">Яндекс Карты <i class="fas fa-external-link-alt" aria-hidden="true"></i></a>
    <a href="https://2gis.ru/ufa/directions/points/%7C{{ $longitude }}%2C{{ $latitude }}" target="_blank" rel="noopener noreferrer" data-map-route="2gis" data-map-route-location="{{ $location }}">2ГИС <i class="fas fa-external-link-alt" aria-hidden="true"></i></a>
</div>
