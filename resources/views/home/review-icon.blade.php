@if ($source === \App\Enums\StoreReviewSource::Avito)
    <svg viewBox="0 0 30 30" aria-hidden="true" width="24" height="24"><circle cx="10.595" cy="5.225" fill="#965eeb" r="3.325"/><circle cx="22.245" cy="7.235" fill="#00aaff" r="7.235"/><circle cx="8.9" cy="18.6" fill="#04e061" r="8.9"/><circle cx="24.325" cy="21.005" fill="#ff4053" r="5.375"/></svg>
@elseif ($source === \App\Enums\StoreReviewSource::Yandex)
    <img src="{{ asset('yandex-maps-icon.png') }}" alt="" width="24" height="24">
@elseif ($source === \App\Enums\StoreReviewSource::TwoGis)
    <img src="{{ asset('2gis-map-icon.png') }}" alt="" width="24" height="24">
@endif
