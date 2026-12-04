{{-- Форма вопроса о товаре для вкладки, окна и отдельной страницы. --}}
@php($fieldPrefix = $fieldPrefix ?? 'question')
<form method="post" action="{{ route('product-question.store', $product) }}" class="uni-form" x-data="ajaxForm" data-metrika-goal="product_question" @submit="submit">
    @csrf
    <div class="alert alert-success" x-show="message" x-text="message" x-cloak></div>
    <div x-show="!message">
        <div class="help-block text-danger" x-show="error('_form')" x-text="error('_form')" x-cloak></div>
        @if ($showProductName ?? true)
            <p><strong>{{ $product->name }}</strong></p>
        @endif
        <x-form-group name="name" label="Ваше имя" :for="$fieldPrefix.'-name'" required>
            <input type="text" name="name" id="{{ $fieldPrefix }}-name" value="{{ old('name') }}" class="form-control" autocomplete="name" required />
        </x-form-group>
        <x-form-group name="phone" label="Контактный номер телефона" :for="$fieldPrefix.'-phone'" required>
            <input type="tel" name="phone" id="{{ $fieldPrefix }}-phone" value="{{ old('phone') }}" class="form-control" autocomplete="tel" placeholder="+7 (999) 999-99-99" required x-phone-mask />
        </x-form-group>
        <x-form-group name="comment" label="Ваш вопрос" :for="$fieldPrefix.'-comment'" required>
            <textarea name="comment" id="{{ $fieldPrefix }}-comment" rows="4" class="form-control" required>{{ old('comment', request()->query('topic') === 'delivery' ? 'Когда товар будет доступен для заказа?' : '') }}</textarea>
        </x-form-group>
        <button type="submit" class="btn btn-lg btn-primary" :disabled="sending">Отправить</button>
    </div>
</form>
