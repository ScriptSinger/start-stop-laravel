<div
    x-data="{ instructions: {{ Js::from($instructions) }}, selected: '' }"
    x-init="const field = document.querySelector('form select[name=format]'); if (field) { selected = field.value; field.addEventListener('change', () => selected = field.value); }"
    class="alert alert-info"
>
    <div class="alert-content">
        <strong>Правила выбранного формата</strong>
        <p x-show="instructions[selected]" x-text="instructions[selected]"></p>
        <p x-show="!instructions[selected]">Выберите формат прайса, чтобы увидеть правила загрузки.</p>
    </div>
</div>
