<div class="variant-card" data-variant-row>
    @if(!empty($row['id']))
        <input type="hidden" name="variants[{{ $index }}][id]" value="{{ $row['id'] }}">
    @endif
    <div class="variant-card-head">
        <div class="variant-card-title">
            <span class="variant-index">Pack {{ (int) $index + 1 }}</span>
            <span class="variant-badge" hidden>Default</span>
            <span class="variant-summary"></span>
        </div>
        <button type="button" class="btn btn-sm btn-default variant-remove" title="Remove this pack">
            <i class="fas fa-trash-alt"></i> Remove
        </button>
    </div>
    <div class="variant-fields">
        <div class="form-group">
            <label>Size</label>
            <input type="number" step="0.01" min="0.01" class="form-control variant-size" name="variants[{{ $index }}][pack_size]"
                   value="{{ $row['pack_size'] ?? '' }}" required placeholder="10">
        </div>
        <div class="form-group">
            <label>Unit</label>
            <select class="form-control variant-unit" name="variants[{{ $index }}][unit]" required>
                @foreach($units as $unit)
                    <option value="{{ $unit->value }}" @selected(($row['unit'] ?? 'kg') === $unit->value)>{{ $unit->label() }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group">
            <label>Price (₹)</label>
            <input type="number" step="0.01" min="0" class="form-control variant-price" name="variants[{{ $index }}][price]"
                   value="{{ $row['price'] ?? '' }}" required placeholder="450.00" @if((int) $index === 0) id="price" @endif>
        </div>
        <div class="form-group">
            <label>Stock (packs)</label>
            <input type="number" min="0" class="form-control" name="variants[{{ $index }}][stock_quantity]"
                   value="{{ $row['stock_quantity'] ?? 0 }}" required placeholder="0">
        </div>
        <div class="form-group">
            <label>Weight (kg)</label>
            <input type="number" step="0.001" min="0.001" class="form-control" name="variants[{{ $index }}][weight_kg]"
                   value="{{ $row['weight_kg'] ?? '' }}" placeholder="Same as size">
        </div>
    </div>
</div>
