{{-- Expects: $commissionRates (map "type:gradeId" => percent), $categoryTypes (id => type) --}}
<div class="commission-preview alert alert-info mb-0" id="commission-preview" style="display:none;">
    <div class="d-flex align-items-start" style="gap:.75rem;">
        <i class="fas fa-info-circle mt-1"></i>
        <div>
            <strong>Platform fee</strong>
            <div id="commission-preview-text" class="text-sm"></div>
        </div>
    </div>
</div>
<div class="commission-preview alert alert-warning mb-0" id="commission-preview-missing" style="display:none;">
    <i class="fas fa-exclamation-triangle"></i>
    <span id="commission-preview-missing-text">Select category, grade, and price to see platform fee.</span>
</div>

<script>
(function () {
    const rates = @json($commissionRates ?? []);
    const categoryTypes = @json($categoryTypes ?? []);
    const categorySelect = document.getElementById('category_id');
    const gradeSelect = document.getElementById('grade_id');
    const priceInput = document.getElementById('price');
    const box = document.getElementById('commission-preview');
    const text = document.getElementById('commission-preview-text');
    const missing = document.getElementById('commission-preview-missing');
    const missingText = document.getElementById('commission-preview-missing-text');

    if (!categorySelect || !gradeSelect || !box || !text) return;

    function money(n) {
        return '₹' + Number(n).toFixed(2);
    }

    function update() {
        const categoryId = categorySelect.value;
        const gradeId = gradeSelect.value;
        const type = categoryTypes[categoryId] || categoryTypes[String(categoryId)];
        const price = parseFloat(priceInput && priceInput.value ? priceInput.value : '0') || 0;

        if (!categoryId || !gradeId) {
            box.style.display = 'none';
            missing.style.display = 'block';
            missingText.textContent = 'Select category and grade to see platform fee.';
            return;
        }

        if (!type) {
            box.style.display = 'none';
            missing.style.display = 'block';
            missingText.textContent = 'This category has no brand type set. Ask admin to set Type A/B/C on the category.';
            return;
        }

        const key = type + ':' + gradeId;
        const percent = rates[key];

        if (percent === undefined || percent === null) {
            box.style.display = 'none';
            missing.style.display = 'block';
            missingText.textContent = 'No platform fee rate for this category type + grade. Ask admin to configure it under Commission.';
            return;
        }

        if (price <= 0) {
            box.style.display = 'none';
            missing.style.display = 'block';
            missingText.textContent = 'Enter the product price to see platform fee and your earning.';
            return;
        }

        const platformFee = price * percent / 100;
        const yourEarning = price - platformFee;

        missing.style.display = 'none';
        box.style.display = 'block';
        text.innerHTML =
            'Platform fee: <strong>' + money(platformFee) + '</strong> · Your earning: <strong>' + money(yourEarning) + '</strong>' +
            '<br><span class="text-muted">On selling price ' + money(price) + '</span>';
    }

    categorySelect.addEventListener('change', update);
    gradeSelect.addEventListener('change', update);
    if (priceInput) priceInput.addEventListener('input', update);
    update();
})();
</script>
