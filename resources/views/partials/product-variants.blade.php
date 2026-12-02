{{-- Expects $product and $units. First pack price input has id="price" for the platform-fee preview. --}}
@php
    $variantRows = old('variants');
    if (! is_array($variantRows)) {
        $existing = $product->relationLoaded('variants') ? $product->variants : ($product->exists ? $product->variants()->get() : collect());
        if ($existing->isNotEmpty()) {
            $variantRows = $existing->map(fn ($v) => [
                'id' => $v->id,
                'pack_size' => $v->pack_size,
                'unit' => $v->unit?->value,
                'price' => $v->price,
                'stock_quantity' => $v->stock_quantity,
                'weight_kg' => $v->weight_kg,
            ])->all();
        } else {
            $variantRows = [[
                'id' => null,
                'pack_size' => $product->pack_size ?? '',
                'unit' => $product->unit?->value ?? 'kg',
                'price' => $product->price,
                'stock_quantity' => $product->stock_quantity ?? 0,
                'weight_kg' => $product->weight_kg,
            ]];
        }
    }
@endphp

<div class="product-variants" id="product-variants">
    <p class="variant-help">Each pack size has its own price and stock. The first pack is the default shown in the catalog.</p>

    <div class="variant-presets">
        <span>Quick add</span>
        <button type="button" class="variant-chip" data-size="1" data-unit="kg">1 Kg</button>
        <button type="button" class="variant-chip" data-size="3" data-unit="kg">3 Kg</button>
        <button type="button" class="variant-chip" data-size="5" data-unit="kg">5 Kg</button>
        <button type="button" class="variant-chip" data-size="10" data-unit="kg">10 Kg</button>
        <button type="button" class="variant-chip" data-size="1" data-unit="l">1 L</button>
        <button type="button" class="variant-chip" data-size="4" data-unit="l">4 L</button>
        <button type="button" class="variant-chip" data-size="10" data-unit="l">10 L</button>
        <button type="button" class="variant-chip" data-size="20" data-unit="l">20 L</button>
    </div>

    <div class="variant-list" id="variant-rows">
        @foreach($variantRows as $index => $row)
            @include('partials.product-variant-row', ['index' => $index, 'row' => $row, 'units' => $units])
        @endforeach
    </div>

    <button type="button" class="btn btn-default" id="add-variant">
        <i class="fas fa-plus"></i> Add another pack
    </button>
    @error('variants')
        <div class="text-danger text-sm mt-2">{{ $message }}</div>
    @enderror
</div>

<template id="variant-row-template">
    @include('partials.product-variant-row', ['index' => '__INDEX__', 'row' => ['id' => null, 'pack_size' => '', 'unit' => 'kg', 'price' => '', 'stock_quantity' => 0, 'weight_kg' => ''], 'units' => $units])
</template>

<script>
(function () {
    const rows = document.getElementById('variant-rows');
    const addBtn = document.getElementById('add-variant');
    const template = document.getElementById('variant-row-template');
    if (!rows || !addBtn || !template) return;

    function cards() {
        return rows.querySelectorAll('[data-variant-row]');
    }

    function summary(card) {
        const size = card.querySelector('.variant-size');
        const unit = card.querySelector('.variant-unit');
        const price = card.querySelector('.variant-price');
        const unitLabel = unit && unit.selectedOptions.length ? unit.selectedOptions[0].textContent : '';
        const bits = [];
        if (size && size.value) bits.push(String(size.value).replace(/\.0+$/, '') + ' ' + unitLabel);
        if (price && price.value) bits.push('₹' + Number(price.value).toFixed(2));
        const el = card.querySelector('.variant-summary');
        if (el) el.textContent = bits.join(' · ');
    }

    function reindex() {
        cards().forEach(function (card, i) {
            card.querySelectorAll('[name]').forEach(function (input) {
                input.name = input.name.replace(/variants\[[^\]]+\]/, 'variants[' + i + ']');
            });
            const title = card.querySelector('.variant-index');
            if (title) title.textContent = 'Pack ' + (i + 1);
            const badge = card.querySelector('.variant-badge');
            if (badge) badge.hidden = i !== 0;
            card.classList.toggle('is-default', i === 0);
            const price = card.querySelector('.variant-price');
            if (price) {
                if (i === 0) price.id = 'price';
                else if (price.id === 'price') price.removeAttribute('id');
            }
            const remove = card.querySelector('.variant-remove');
            if (remove) remove.disabled = cards().length <= 1;
            summary(card);
        });
        const price = document.getElementById('price');
        if (price) price.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function addCard(size, unit) {
        const html = template.innerHTML.replaceAll('__INDEX__', String(cards().length));
        const wrap = document.createElement('div');
        wrap.innerHTML = html.trim();
        const card = wrap.querySelector('[data-variant-row]');
        if (!card) return;
        if (size) {
            const sizeInput = card.querySelector('.variant-size');
            if (sizeInput) sizeInput.value = size;
        }
        if (unit) {
            const unitSelect = card.querySelector('.variant-unit');
            if (unitSelect) unitSelect.value = unit;
        }
        rows.appendChild(card);
        reindex();
        const price = card.querySelector('.variant-price');
        if (price) price.focus();
    }

    addBtn.addEventListener('click', function () { addCard('', 'kg'); });

    document.querySelectorAll('.variant-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            addCard(chip.dataset.size, chip.dataset.unit);
        });
    });

    rows.addEventListener('click', function (event) {
        const btn = event.target.closest('.variant-remove');
        if (!btn || cards().length <= 1) return;
        btn.closest('[data-variant-row]').remove();
        reindex();
    });

    rows.addEventListener('input', function (event) {
        const card = event.target.closest('[data-variant-row]');
        if (card) summary(card);
    });
    rows.addEventListener('change', function (event) {
        const card = event.target.closest('[data-variant-row]');
        if (card) summary(card);
    });

    reindex();
})();
</script>
