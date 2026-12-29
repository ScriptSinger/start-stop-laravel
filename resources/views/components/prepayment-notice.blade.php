@props(['compact' => false])

<div @class(['prepayment-notice', 'prepayment-notice--compact' => $compact])>
    @if ($compact)
        <i class="fas fa-info-circle" aria-hidden="true"></i>
        <div><strong>Заказ по предоплате</strong>Менеджер позвонит и согласует с вами условия.</div>
    @else
        <strong>Для товаров «Под заказ» нужна предоплата.</strong>
        Менеджер позвонит и согласует с вами сумму и способ оплаты.
    @endif
</div>
