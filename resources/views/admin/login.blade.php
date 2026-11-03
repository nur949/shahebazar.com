<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Admin Login | {{ setting('site_name', config('app.name')) }}</title>
@if ($fav = brand_favicon())<link rel="icon" type="image/png" href="{{ $fav }}">@endif
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Inter','Segoe UI',sans-serif;min-height:100vh;display:flex;background:#fff}
.brand-panel{flex:1;background:linear-gradient(145deg,#12434d 0%,#1E5A66 45%,#0077BE 100%);color:#fff;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:3rem 2.5rem;position:relative;overflow:hidden;border-right:3px solid #2E8B57}
.brand-panel::before,.brand-panel::after{content:"";position:absolute;border-radius:50%;border:1px solid rgba(255,255,255,.08)}
.brand-panel::before{width:520px;height:520px;top:-140px;left:-140px}
.brand-panel::after{width:420px;height:420px;bottom:-120px;right:-120px}
.brand-inner{position:relative;z-index:1;max-width:440px;text-align:center}
.logo-box{display:flex;align-items:center;justify-content:center;margin:0 auto 2rem}
.logo-box img{height:150px;width:auto;background:#fff;border-radius:16px;padding:8px}
.brand-swap{display:inline-grid;line-height:0}.brand-swap>img{grid-area:1/1}.brand-swap>img+img{animation:logoSwap 8s ease-in-out infinite}
@keyframes logoSwap{0%,42%{opacity:0}50%,92%{opacity:1}100%{opacity:0}}
.brand-swap>img:first-child{animation:logoSwapA 8s ease-in-out infinite}
@keyframes logoSwapA{0%,42%{opacity:1}50%,92%{opacity:0}100%{opacity:1}}
.form-box>.brand-swap{display:grid;justify-content:center}
.form-logo{display:none;height:110px;width:auto;margin:0 auto 1.6rem}
@media(max-width:900px){.form-logo{display:block}}
.logo-text{font-size:1.6rem;font-weight:800;color:#fff}
.logo-text span{color:#2E8B57}
.brand-panel h1{font-size:2.2rem;font-weight:800;line-height:1.2;margin-bottom:1rem}
.brand-panel h1 .accent{color:#7fd6a4}
.brand-panel .tagline{color:rgba(255,255,255,.82);font-size:.98rem;line-height:1.6;margin-bottom:2.2rem}
.feature{display:flex;align-items:center;gap:.9rem;background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.14);border-radius:12px;padding:.9rem 1.1rem;margin-bottom:.8rem;text-align:left}
.feature .ic{width:40px;height:40px;border-radius:10px;background:rgba(46,139,87,.18);display:flex;align-items:center;justify-content:center;flex-shrink:0;color:#7fd6a4}
.feature strong{display:block;font-size:.95rem}
.feature small{color:rgba(255,255,255,.72);font-size:.82rem}
.brand-footer{position:absolute;bottom:1.2rem;left:0;right:0;text-align:center;color:rgba(255,255,255,.5);font-size:.8rem;z-index:1}
.form-panel{flex:1;display:flex;align-items:center;justify-content:center;padding:2.5rem}
.form-box{width:100%;max-width:440px}
.welcome{color:#2E8B57;font-weight:700;letter-spacing:.18em;font-size:.8rem;text-transform:uppercase;margin-bottom:.5rem}
.form-box h2{font-size:2rem;font-weight:800;color:#1E5A66;margin-bottom:.4rem}
.form-box .sub{color:#6b7280;margin-bottom:2rem}
label.field-label{display:block;font-size:.78rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:#374151;margin-bottom:.45rem}
.input-wrap{position:relative;margin-bottom:1.4rem}
.input-wrap .ic{position:absolute;left:1rem;top:50%;transform:translateY(-50%);color:#2f7577;display:flex}
.input-wrap input{width:100%;padding:.95rem 2.8rem .95rem 3rem;border:2px solid #e5e7eb;border-radius:12px;font-size:1rem;font-family:inherit;outline:none;transition:.15s;background:#f9fafb}
.input-wrap input:focus{border-color:#2E8B57;background:#fff;box-shadow:0 0 0 4px rgba(46,139,87,.18)}
.toggle-pass{position:absolute;right:1rem;top:50%;transform:translateY(-50%);background:none;border:0;color:#9ca3af;cursor:pointer;display:flex}
.row-between{display:flex;justify-content:space-between;align-items:center;margin-bottom:1.6rem}
.remember{display:flex;align-items:center;gap:.45rem;color:#374151;font-size:.9rem;cursor:pointer}
.remember input{width:16px;height:16px;accent-color:#2E8B57}
.forgot{color:#2f7577;font-weight:700;font-size:.9rem;text-decoration:none}
.forgot:hover{text-decoration:underline}
.btn-signin{width:100%;padding:1rem;border:0;border-radius:12px;background:#1E5A66;color:#fff;font-size:1.05rem;font-weight:700;font-family:inherit;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:.6rem;transition:.15s}
.btn-signin:hover{background:#2f7577;box-shadow:0 8px 20px rgba(10,27,51,.3)}
.auth-note{text-align:center;color:#9ca3af;font-size:.85rem;margin-top:1.8rem;border-top:1px solid #f3f4f6;padding-top:1.4rem}
.auth-note strong{color:#2f7577}
.alert{padding:.8rem 1rem;border-radius:10px;font-size:.9rem;margin-bottom:1.2rem;background:#fef2f2;border:1px solid #fecaca;color:#b91c1c}
@media(max-width:900px){.brand-panel{display:none}.form-panel{min-height:100vh}}
</style>
</head>
<body>

<div class="brand-panel">
  <div class="brand-inner">
    <div class="logo-box">
      {!! brand_logo_html('', setting('site_name', config('app.name'))) !!}
    </div>
    <h1>Your complete<br><span class="accent">E-Commerce</span><br>platform</h1>
    <p class="tagline">Manage orders, products, call center agents,<br>billing and analytics, all in one place.</p>

    <div class="feature">
      <span class="ic">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 19m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0"/><path d="M17 19m-2 0a2 2 0 1 0 4 0a2 2 0 1 0 -4 0"/><path d="M17 17h-11v-14h-2"/><path d="M6 5l14 1l-1 7h-13"/></svg>
      </span>
      <div>
        <strong>Order Management</strong>
        <small>Track orders, statuses and courier dispatch</small>
      </div>
    </div>
    <div class="feature">
      <span class="ic">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14v-3a8 8 0 1 1 16 0v3"/><path d="M18 19c0 1.657 -2.686 3 -6 3"/><path d="M4 14a2 2 0 0 1 2 -2h1a2 2 0 0 1 2 2v3a2 2 0 0 1 -2 2h-1a2 2 0 0 1 -2 -2v-3z"/><path d="M15 14a2 2 0 0 1 2 -2h1a2 2 0 0 1 2 2v3a2 2 0 0 1 -2 2h-1a2 2 0 0 1 -2 -2v-3z"/></svg>
      </span>
      <div>
        <strong>Call Center</strong>
        <small>Distribute orders and track agent performance</small>
      </div>
    </div>
    <div class="feature">
      <span class="ic">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M20 18v3"/><path d="M16 16v5"/><path d="M12 13v8"/><path d="M8 16v5"/><path d="M3 11c6 0 5 -5 9 -5s3 5 9 5"/></svg>
      </span>
      <div>
        <strong>Live Dashboard</strong>
        <small>Revenue, sales trends and reports</small>
      </div>
    </div>
  </div>
  <div class="brand-footer">{{ setting('site_name', config('app.name')) }} | Internal Admin | {{ date('Y') }}<br>Developed by <a href="https://faraitltd.com" target="_blank" rel="noopener" style="color:inherit">Fara IT Fusion Ltd.</a></div>
</div>

<div class="form-panel">
  <div class="form-box">
    {!! brand_logo_html('form-logo', setting('site_name', config('app.name'))) !!}
    <div class="welcome">Welcome Back</div>
    <h2>Sign in to your account</h2>
    <p class="sub">Enter your credentials to access the admin panel</p>

    @if(session('error'))
      <div class="alert">{{ session('error') }}</div>
    @endif
    @if($errors->any())
      <div class="alert">{{ $errors->first() }}</div>
    @endif

    <form action="{{ route('admin.login.submit') }}" method="POST">
      @csrf
      <label class="field-label" for="email">Email Address</label>
      <div class="input-wrap">
        <span class="ic">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2 -2h14a2 2 0 0 1 2 2v10a2 2 0 0 1 -2 2h-14a2 2 0 0 1 -2 -2v-10z"/><path d="M3 7l9 6l9 -6"/></svg>
        </span>
        <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="you@example.com" required autofocus>
      </div>

      <label class="field-label" for="password">Password</label>
      <div class="input-wrap">
        <span class="ic">
          <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 13a2 2 0 0 1 2 -2h10a2 2 0 0 1 2 2v6a2 2 0 0 1 -2 2h-10a2 2 0 0 1 -2 -2v-6z"/><path d="M11 16a1 1 0 1 0 2 0a1 1 0 0 0 -2 0"/><path d="M8 11v-4a4 4 0 1 1 8 0v4"/></svg>
        </span>
        <input type="password" id="password" name="password" placeholder="Your password" required>
        <button type="button" class="toggle-pass" onclick="togglePass()" aria-label="Show password">
          <svg id="eye-icon" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 12a2 2 0 1 0 4 0a2 2 0 0 0 -4 0"/><path d="M21 12c-2.4 4 -5.4 6 -9 6c-3.6 0 -6.6 -2 -9 -6c2.4 -4 5.4 -6 9 -6c3.6 0 6.6 2 9 6"/></svg>
        </button>
      </div>

      <div class="row-between">
        <label class="remember">
          <input type="checkbox" name="remember">
          Remember me
        </label>
        <a href="#" class="forgot" onclick="alert('Contact the super admin to reset your password.');return false">Forgot password?</a>
      </div>

      <button type="submit" class="btn-signin">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 8v-2a2 2 0 0 1 2 -2h7a2 2 0 0 1 2 2v12a2 2 0 0 1 -2 2h-7a2 2 0 0 1 -2 -2v-2"/><path d="M3 12h13l-3 -3"/><path d="M13 15l3 -3"/></svg>
        Sign In
      </button>
    </form>

    <div class="auth-note">Authorised access only: <strong>{{ setting('site_name', config('app.name')) }}</strong></div>
  </div>
</div>

<script>
function togglePass(){
  const input = document.getElementById('password');
  input.type = input.type === 'password' ? 'text' : 'password';
}
</script>
</body>
</html>
