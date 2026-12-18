<section class="consultation" aria-labelledby="consultation-title">
    <div class="consultation__art" aria-hidden="true"></div>
    <img class="consultation__mechanic" src="{{ Vite::asset('resources/images/home/mechanic.webp') }}" width="800" height="800" alt="" loading="lazy">
    <span class="consultation__tag">Консультация</span>
    <h2 id="consultation-title">Какой аккумулятор подойдёт вашему авто?</h2>
    <p>Перезвоним, подберём аккумулятор и назовём цену с учётом обмена.</p>
    <form method="post" action="{{ route('callback.store') }}" x-data="ajaxForm" data-metrika-goal="callback" @submit="submit">
        @csrf
        <input type="hidden" name="source" value="consultation">
        <input type="hidden" name="comment" value="Подобрать АКБ для автомобиля">
        <div x-show="!message">
            <div class="consultation__fields">
                <label>
                    <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="7" r="4"/><path d="M4 21a8 7 0 0 1 16 0"/></svg>
                    <input name="name" aria-label="Ваше имя" autocomplete="name" placeholder="Ваше имя" required maxlength="255" value="{{ old('name') }}">
                </label>
                <label>
                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M6 3H4Q2 3 3 8a18 18 0 0 0 13 13q5 1 5-2v-3l-5-2-2 2a14 14 0 0 1-6-6l2-2-2-5Z"/></svg>
                    <input name="phone" type="tel" autocomplete="tel" aria-label="Телефон" required placeholder="+7 (___) ___-__-__" x-phone-mask value="{{ old('phone') }}">
                </label>
                <button type="submit" :disabled="sending">Подобрать АКБ<svg aria-hidden="true" viewBox="0 0 24 24"><path d="M3 12h17m-7-7 7 7-7 7"/></svg></button>
            </div>
            <label class="consultation__consent">
                <input type="checkbox" name="consent" value="1" required>
                <span>Я даю согласие на <a href="{{ route('page.show', config('shop.checkout_agreement_page')) }}" target="_blank" rel="noopener">обработку персональных данных</a></span>
            </label>
            <div role="alert" class="consultation__error" x-text="error('name') || error('phone') || error('consent') || error('_form')">{{ $errors->first() }}</div>
        </div>
        <div role="status" x-text="message"></div>
    </form>
</section>
