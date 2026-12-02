@props(['product'])
<a href="{{ route('product-question.create', [$product, 'topic' => 'delivery']) }}" class="btn delivery-inquiry" @click.prevent="$store.modal.open($el.href, 'Уточнить срок поставки')">Уточнить срок поставки</a>
