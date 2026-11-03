@extends('admin.layout')

@section('title', $page->exists ? 'Edit Landing Page' : 'Create Landing Page')

@section('content')
<div class="page-header mb-3">
  <h2 class="page-title">{{ $page->exists ? 'Edit Landing Page' : 'Create Landing Page' }}</h2>
</div>

<form action="{{ $page->exists ? route('admin.landing.update', $page) : route('admin.landing.store') }}" method="POST">
  @csrf
  @if($page->exists) @method('PUT') @endif
  <div class="row row-cards">
    <div class="col-lg-8">
      <div class="card">
        <div class="card-body">
          <div class="mb-3">
            <label class="form-label required">Landing Page Title (internal + slug)</label>
            <input type="text" name="title" value="{{ old('title', $page->title) }}" class="form-control" required>
            @if($page->exists)<div class="text-secondary small mt-1">URL: /lp/{{ $page->slug }} (slug does not change on edit)</div>@endif
          </div>
          <div class="mb-3">
            <label class="form-label required">Page Type</label>
            <select name="type" id="lp-type" class="form-select" onchange="toggleType()">
              <option value="product" {{ old('type', $page->type ?? 'product') === 'product' ? 'selected' : '' }}>Product Landing Page</option>
              <option value="donation" {{ old('type', $page->type ?? 'product') === 'donation' ? 'selected' : '' }}>Donation Landing Page</option>
            </select>
          </div>
          <div class="mb-3" id="field-product">
            <label class="form-label">Product <span class="product-req text-danger">*</span> <span class="text-secondary small" id="product-hint"></span></label>
            <select name="product_id" class="form-select">
              <option value="">Select product</option>
              @foreach($products as $product)
                <option value="{{ $product->id }}" {{ (string) old('product_id', $page->product_id) === (string) $product->id ? 'selected' : '' }}>
                  {{ $product->name }}, {{ bdt($product->final_price) }}
                </option>
              @endforeach
            </select>
          </div>
          <div id="donation-fields" style="display:none">
            <div class="row">
              <div class="col-md-4 mb-3">
                <label class="form-label">Goal Amount (Taka)</label>
                <input type="number" step="0.01" name="goal_amount" value="{{ old('goal_amount', $page->goal_amount) }}" class="form-control">
              </div>
              <div class="col-md-4 mb-3">
                <label class="form-label">Raised So Far (Taka)</label>
                <input type="number" step="0.01" name="raised_amount" value="{{ old('raised_amount', $page->raised_amount ?? 0) }}" class="form-control">
                <div class="text-secondary small">Auto-increases with each donation.</div>
              </div>
              <div class="col-md-4 mb-3">
                <label class="form-label">Preset Amounts (comma separated)</label>
                <input type="text" name="preset_amounts" value="{{ old('preset_amounts', $page->preset_amounts) }}" class="form-control" placeholder="100,500,1000,2000,5000">
              </div>
            </div>
          </div>
          <div class="mb-3">
            <label class="form-label required">Headline (big text on page)</label>
            <input type="text" name="headline" value="{{ old('headline', $page->headline) }}" class="form-control" placeholder="১০০% অরিজিনাল পণ্য, আজই অর্ডার করুন" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Sub Headline</label>
            <input type="text" name="sub_headline" value="{{ old('sub_headline', $page->sub_headline) }}" class="form-control" placeholder="সারা দেশে ক্যাশ অন ডেলিভারি">
          </div>
          <div class="mb-3">
            <label class="form-label">YouTube Video URL (optional, embed link)</label>
            <input type="text" name="video_url" value="{{ old('video_url', $page->video_url) }}" class="form-control" placeholder="https://www.youtube.com/embed/XXXX">
          </div>
          <div class="mb-3">
            <label class="form-label">Benefits / Features (one per line, shown as checklist)</label>
            <textarea name="features" rows="5" class="form-control" placeholder="১০০% অরিজিনাল পণ্যের নিশ্চয়তা&#10;পণ্য হাতে পেয়ে টাকা দিন&#10;৭ দিনের রিটার্ন সুবিধা">{{ old('features', $page->features) }}</textarea>
          </div>
          <div class="mb-3">
            <label class="form-label">Details Content</label>
            <textarea name="content" class="form-control rich-editor">{{ old('content', $page->content) }}</textarea>
            <div class="text-secondary small mt-1">Format text and insert images directly, drag &amp; drop or paste images into the editor.</div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="card">
        <div class="card-body">
          <div class="mb-3">
            <label class="form-label">Offer Price (blank = product price)</label>
            <input type="number" step="0.01" name="offer_price" value="{{ old('offer_price', $page->offer_price) }}" class="form-control">
          </div>
          <div class="mb-3">
            <label class="form-label">Order Button Text</label>
            <input type="text" name="cta_text" value="{{ old('cta_text', $page->cta_text ?? 'অর্ডার করতে চাই') }}" class="form-control">
          </div>
          <label class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" {{ old('is_active', $page->is_active ?? true) ? 'checked' : '' }}>
            <span class="form-check-label">Active</span>
          </label>
          <button class="btn btn-primary w-100">{{ $page->exists ? 'Update Landing Page' : 'Create Landing Page' }}</button>
          <a href="{{ route('admin.landing.index') }}" class="btn btn-outline-secondary w-100 mt-2">Cancel</a>
        </div>
      </div>
    </div>
  </div>
</form>

@include('admin.partials.editor')

@push('scripts')
<script>
function toggleType(){
  const isDonation = document.getElementById('lp-type').value === 'donation';
  document.getElementById('donation-fields').style.display = isDonation ? '' : 'none';
  document.querySelector('.product-req').style.display = isDonation ? 'none' : '';
  document.getElementById('product-hint').textContent = isDonation ? '(optional, image used as cause banner)' : '';
}
toggleType();
</script>
@endpush
@endsection
