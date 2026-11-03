@foreach ($products as $product)
    @include('site.partials.product-card')
@endforeach
@if (empty($bare) && count($products) === 0)
    <div class="empty-state" style="grid-column:1/-1">
        {!! icon('basket') !!}
        <p>No products match yet. Try another filter or category.</p>
    </div>
@endif
