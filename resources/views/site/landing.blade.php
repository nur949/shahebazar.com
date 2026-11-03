@php
    $siteName = setting('site_name', 'Shahe Bazar');
    $product = $page->product;
    $favicon = brand_favicon();
    $hotline = setting('hotline') ?: setting('phone');
    $cta = $page->cta_text ?: ($page->isDonation() ? 'Donate now' : 'Order now');
    // YouTube and Vimeo watch links become embed links; direct video files play in a <video> tag.
    $video = $page->video_url;
    $embed = null;
    if ($video && preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([\w-]{6,})~', $video, $m)) {
        $embed = 'https://www.youtube-nocookie.com/embed/'.$m[1];
    } elseif ($video && preg_match('~vimeo\.com/(\d+)~', $video, $m)) {
        $embed = 'https://player.vimeo.com/video/'.$m[1];
    }
@endphp
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $page->title }} | {{ $siteName }}</title>
@if ($page->sub_headline)<meta name="description" content="{{ \Illuminate\Support\Str::limit($page->sub_headline, 160) }}">@endif
<meta property="og:title" content="{{ $page->headline ?: $page->title }}">
@if ($product?->image)<meta property="og:image" content="{{ media($product->image) }}">@endif
@if ($favicon)<link rel="icon" type="image/png" href="{{ $favicon }}">@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&family=Hind+Siliguri:wght@400;600&display=swap" rel="stylesheet">
<style>
:root{--g:#0b3a25;--g2:#0e6b38;--gold:#b88a3e;--ink:#1d2420;--muted:#66706b;--line:#e4e8e5;--bg:#f7f5f0}
*{box-sizing:border-box}
body{margin:0;font-family:Manrope,'Hind Siliguri',system-ui,sans-serif;color:var(--ink);background:var(--bg);line-height:1.6}
img{max-width:100%;height:auto;display:block}
a{color:var(--g2)}
.wrap{max-width:920px;margin:0 auto;padding:0 16px}
.top{background:#fff;border-bottom:1px solid var(--line);padding:10px 0}
.top .wrap{display:flex;align-items:center;justify-content:space-between;gap:12px}
.top img{height:54px;width:auto}
.brand-swap{display:inline-grid;line-height:0}.brand-swap>img{grid-area:1/1}.brand-swap>img+img{animation:logoSwap 8s ease-in-out infinite}
@keyframes logoSwap{0%,42%{opacity:0}50%,92%{opacity:1}100%{opacity:0}}
.brand-swap>img:first-child{animation:logoSwapA 8s ease-in-out infinite}
@keyframes logoSwapA{0%,42%{opacity:1}50%,92%{opacity:0}100%{opacity:1}}
.top a.call{font-weight:700;text-decoration:none;white-space:nowrap}
.hero{background:var(--g);color:#fff;padding:40px 0 44px;text-align:center}
.hero h1{font-size:clamp(1.5rem,4.4vw,2.5rem);line-height:1.2;margin:0 0 10px;font-weight:800}
.hero p{margin:0 auto 20px;max-width:640px;opacity:.9;font-size:1.05rem}
.btn{display:inline-block;background:var(--gold);color:#fff;border:0;border-radius:12px;padding:14px 30px;font:700 1.05rem Manrope,sans-serif;text-decoration:none;cursor:pointer}
.btn:hover{background:#a3782f}
.btn.block{width:100%;text-align:center}
.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:20px;margin:20px 0}
.grid{display:grid;gap:22px;grid-template-columns:minmax(0,1fr)}
@media(min-width:720px){.grid{grid-template-columns:minmax(0,1fr) minmax(0,1fr);align-items:center}}
.shot{border-radius:14px;border:1px solid var(--line);background:#fff}
.price{border:2px dashed var(--g2);border-radius:14px;padding:16px;text-align:center;margin:14px 0}
.price s{color:#9aa39e;font-size:1.2rem;margin-right:8px}
.price strong{font-size:2rem;color:var(--g2)}
.price small{display:block;color:var(--muted)}
.feat{display:flex;gap:10px;align-items:flex-start;padding:10px 0;border-bottom:1px solid var(--line);font-weight:600}
.feat:last-child{border-bottom:0}
.feat svg{flex-shrink:0;margin-top:3px}
.video{position:relative;padding-bottom:56.25%;border-radius:14px;overflow:hidden;background:#000}
.video iframe,.video video{position:absolute;inset:0;width:100%;height:100%;border:0}
.rich img{border-radius:10px}
.order-head{background:var(--g2);color:#fff;margin:-20px -20px 18px;padding:14px 20px;border-radius:16px 16px 0 0;font-weight:800;font-size:1.15rem;text-align:center}
label{display:block;font-weight:700;margin:0 0 6px;font-size:.92rem}
.input{width:100%;border:1px solid #cfd6d2;border-radius:10px;padding:12px 14px;font:inherit;background:#fff}
.input:focus{outline:2px solid rgba(14,107,56,.25);border-color:var(--g2)}
.row2{display:grid;gap:14px;grid-template-columns:minmax(0,1fr)}
@media(min-width:620px){.row2{grid-template-columns:minmax(0,1fr) minmax(0,1fr)}}
.field{margin-bottom:14px}
.opts{display:flex;gap:10px;flex-wrap:wrap}
.opt{flex:1 1 140px;border:1px solid #cfd6d2;border-radius:10px;padding:10px 12px;display:flex;gap:8px;align-items:center;font-weight:600;cursor:pointer;background:#fff}
.opt input{accent-color:var(--g2)}
.total{display:flex;justify-content:space-between;border-top:1px solid var(--line);padding-top:14px;margin:6px 0 16px;font-size:1.15rem;font-weight:800}
.err{background:#fdecea;color:#912018;border-radius:10px;padding:10px 14px;margin-bottom:14px}
.bar{height:12px;background:#e7ebe9;border-radius:99px;overflow:hidden;margin:10px 0}
.bar span{display:block;height:100%;background:var(--g2)}
.chips{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:12px}
.chips button{border:1px solid #cfd6d2;background:#fff;border-radius:99px;padding:8px 14px;font:600 .95rem Manrope,sans-serif;cursor:pointer}
.foot{text-align:center;color:var(--muted);font-size:.86rem;padding:24px 0 90px}
.foot a{font-weight:700}
.sticky{position:fixed;left:0;right:0;bottom:0;background:#fff;border-top:1px solid var(--line);padding:10px 16px;display:flex;gap:10px;z-index:20}
.sticky .btn{flex:1;text-align:center;padding:12px}
.sticky a.alt{flex:0 0 auto;border:1px solid var(--line);border-radius:12px;padding:12px 16px;text-decoration:none;font-weight:700}
@media(min-width:900px){.sticky{display:none}.foot{padding-bottom:28px}}
</style>
@if ($ga = setting('ga_id'))
<script async src="https://www.googletagmanager.com/gtag/js?id={{ $ga }}"></script>
<script nonce="{{ $cspNonce ?? '' }}">window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config',@json($ga));</script>
@endif
@if ($px = setting('fb_pixel_id'))
<script nonce="{{ $cspNonce ?? '' }}">!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init',@json($px));fbq('track','PageView');fbq('track','ViewContent',{content_name:@json($page->title),value:{{ (float) $page->price }},currency:'BDT'});</script>
@endif
</head>
<body>

<header class="top">
  <div class="wrap">
    <a href="{{ route('home') }}">@if (logo_url()){!! brand_logo_html('', $siteName) !!}@else<strong>{{ $siteName }}</strong>@endif</a>
    @if ($hotline)<a class="call" href="tel:{{ $hotline }}">Call {{ $hotline }}</a>@endif
  </div>
</header>

<section class="hero">
  <div class="wrap">
    <h1>{{ $page->headline ?: $page->title }}</h1>
    @if ($page->sub_headline)<p>{{ $page->sub_headline }}</p>@endif
    <a href="#order" class="btn">{{ $cta }}</a>
  </div>
</section>

<main class="wrap">
  @if ($page->isDonation())
    <div class="card">
      @if ($product?->image)<img src="{{ media($product->image) }}" alt="" class="shot" style="margin-bottom:14px">@endif
      @if ($page->goal_amount > 0)
        <div class="bar"><span style="width:{{ $page->raised_percent }}%"></span></div>
        <div style="display:flex;justify-content:space-between;font-weight:700">
          <span>{{ money($page->raised_amount) }} raised</span><span>Goal {{ money($page->goal_amount) }}</span>
        </div>
        <div style="color:var(--muted)">{{ number_format($page->donor_count) }} people have given</div>
      @endif
    </div>
  @else
    <div class="card grid">
      <div>@if ($product->image)<img src="{{ media($product->image) }}" alt="{{ $product->name }}" class="shot">@endif</div>
      <div>
        <h2 style="margin:0 0 4px;font-size:1.5rem">{{ $product->name }}</h2>
        @if ($product->unit)<div style="color:var(--muted)">{{ $product->unit }}</div>@endif
        <div class="price">
          @if ((float) $product->price > $page->price)<s>{{ money($product->price) }}</s>@endif
          <strong>{{ money($page->price) }}</strong>
          <small>Cash on delivery. Pay when the parcel reaches you.</small>
        </div>
        <a href="#order" class="btn block">{{ $cta }}</a>
      </div>
    </div>
  @endif

  @if ($page->feature_list)
    <div class="card">
      <h3 style="margin:0 0 6px">Why you will love it</h3>
      @foreach ($page->feature_list as $feature)
        <div class="feat"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0e6b38" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5l10 -10"/></svg>{{ $feature }}</div>
      @endforeach
    </div>
  @endif

  @if ($video)
    <div class="video" style="margin:20px 0">
      @if ($embed)
        <iframe src="{{ $embed }}" title="Video" allowfullscreen loading="lazy"></iframe>
      @else
        <video src="{{ $video }}" controls preload="metadata"></video>
      @endif
    </div>
  @endif

  @if ($page->content)
    <div class="card rich">{!! $page->content !!}</div>
  @endif

  <div class="card" id="order">
    <div class="order-head">{{ $page->isDonation() ? 'Fill in the form to give' : 'Fill in the form to order' }}</div>
    @if ($errors->any())<div class="err">{{ $errors->first() }}</div>@endif

    @if ($page->isDonation())
      <form action="{{ route('landing.donate', $page->slug) }}" method="POST">
        @csrf
        <div class="field">
          <label for="amount">Amount</label>
          <div class="chips">@foreach ($page->preset_list as $preset)<button type="button" data-amount="{{ $preset }}">{{ money($preset) }}</button>@endforeach</div>
          <input class="input" type="number" id="amount" name="amount" min="10" value="{{ old('amount', $page->preset_list[1] ?? 500) }}" required>
        </div>
        <div class="row2">
          <div class="field"><label for="customer_name">Your name</label><input class="input" id="customer_name" name="customer_name" value="{{ old('customer_name') }}" required autocomplete="name"></div>
          <div class="field"><label for="phone">Mobile number</label><input class="input" type="tel" id="phone" name="phone" value="{{ old('phone') }}" placeholder="01XXXXXXXXX" required autocomplete="tel"></div>
        </div>
        <div class="field"><label for="address">Address (optional)</label><textarea class="input" id="address" name="address" rows="2">{{ old('address') }}</textarea></div>
        <button class="btn block" type="submit">{{ $cta }}</button>
      </form>
    @else
      <form action="{{ route('landing.order', $page->slug) }}" method="POST" id="lp-form" data-price="{{ (float) $page->price }}" data-inside="{{ $shipInside }}" data-outside="{{ $shipOutside }}" data-symbol="{{ setting('currency_symbol', 'Tk') }}">
        @csrf
        <div class="row2">
          <div class="field"><label for="customer_name">Your name</label><input class="input" id="customer_name" name="customer_name" value="{{ old('customer_name') }}" required autocomplete="name"></div>
          <div class="field"><label for="phone">Mobile number</label><input class="input" type="tel" id="phone" name="phone" value="{{ old('phone') }}" placeholder="01XXXXXXXXX" required autocomplete="tel"></div>
        </div>
        <div class="field"><label for="address">Full address</label><textarea class="input" id="address" name="address" rows="2" required>{{ old('address') }}</textarea></div>
        <div class="row2">
          <div class="field">
            <label for="qty">Quantity</label>
            <select class="input" id="qty" name="qty">@for ($n = 1; $n <= 10; $n++)<option value="{{ $n }}" @selected((int) old('qty', 1) === $n)>{{ $n }}</option>@endfor</select>
          </div>
          <div class="field">
            <label>Delivery area</label>
            <div class="opts">
              <label class="opt"><input type="radio" name="area" value="inside" @checked(old('area', 'inside') === 'inside')> Inside Dhaka ({{ money($shipInside) }})</label>
              <label class="opt"><input type="radio" name="area" value="outside" @checked(old('area') === 'outside')> Outside Dhaka ({{ money($shipOutside) }})</label>
            </div>
          </div>
        </div>
        <div class="total"><span>Total with delivery</span><span id="lp-total"></span></div>
        <button class="btn block" type="submit">{{ $cta }}</button>
      </form>
    @endif
  </div>

  @if ($hotline)
    <p style="text-align:center;color:var(--muted)">Prefer to order by phone? Call <a href="tel:{{ $hotline }}">{{ $hotline }}</a></p>
  @endif
</main>

<footer class="foot">
  &copy; {{ date('Y') }} {{ $siteName }}. Developed by <a href="https://faraitltd.com" target="_blank" rel="noopener">Fara IT Fusion Ltd.</a>
</footer>

<div class="sticky">
  @if ($hotline)<a class="alt" href="tel:{{ $hotline }}">Call</a>@endif
  <a href="#order" class="btn">{{ $cta }}</a>
</div>

<script nonce="{{ $cspNonce ?? '' }}">
(function () {
  var f = document.getElementById('lp-form');
  if (f) {
    var price = parseFloat(f.dataset.price), ship = { inside: parseFloat(f.dataset.inside), outside: parseFloat(f.dataset.outside) };
    var out = document.getElementById('lp-total');
    var calc = function () {
      var qty = parseInt(f.elements.qty.value, 10) || 1;
      var area = (f.querySelector('input[name=area]:checked') || {}).value || 'inside';
      out.textContent = f.dataset.symbol + ' ' + (price * qty + ship[area]).toLocaleString('en-US');
    };
    f.addEventListener('change', calc);
    calc();
  }
  document.querySelectorAll('[data-amount]').forEach(function (b) {
    b.addEventListener('click', function () { document.getElementById('amount').value = b.dataset.amount; });
  });
})();
</script>
</body>
</html>
