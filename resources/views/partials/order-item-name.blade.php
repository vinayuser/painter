{{-- Expects an order item as $item --}}
<strong>{{ $item->product_name }}</strong>
@if($item->packLabel())
    <div class="text-muted" style="font-size:.85rem;color:#64748b;">Pack: {{ $item->packLabel() }}</div>
@endif
