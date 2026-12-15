<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#173e32">
    <title>Masuk | {{ config('app.name') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('afikaagro-mark.svg') }}">
    <link rel="stylesheet" href="{{ asset('login.css') }}">
</head>
<body>
    <main class="login-shell">
        <aside class="brand-panel" aria-label="Tentang afikaagro.com">
            <a class="brand" href="{{ route('login') }}" aria-label="{{ config('app.name') }} ? halaman masuk">
                <img src="{{ asset('afikaagro-mark.svg') }}" width="48" height="48" alt="">
                <span>{{ config('app.name') }}<small>PLANTATION MANAGEMENT</small></span>
            </a>
            <div class="brand-story">
                <span class="eyebrow"><span></span> TUMBUH DENGAN TERARAH</span>
                <h1>Dari lahan yang terawat,<br>untuk hasil yang<br><em>lebih berarti.</em></h1>
                <p>Kelola kebun, pantau panen, dan bagikan hasil dengan lebih mudah dalam satu tempat.</p>
                <div class="brand-topics"><span>Lahan</span><span>Panen</span><span>Bagi hasil</span></div>
            </div>
            <div class="brand-bottom"><span>Berakar pada kepercayaan.</span><span>AFIKA AGRO</span></div>
        </aside>
        <section class="form-panel" aria-labelledby="login-heading">
            <a class="mobile-brand" href="{{ route('login') }}"><img src="{{ asset('afikaagro-mark.svg') }}" width="42" height="42" alt=""><span>{{ config('app.name') }}</span></a>
            <div class="login-form-wrap">
                <div class="welcome-mark" aria-hidden="true"><img src="{{ asset('afikaagro-mark.svg') }}" width="52" height="52" alt=""></div>
                <p class="form-eyebrow">SELAMAT DATANG KEMBALI</p>
                <h2 id="login-heading">Masuk ke akun Anda</h2>
                <p class="form-intro">Langkah kecil untuk kebun yang lebih produktif.</p>
                <form method="post" action="{{ route('login.store') }}">
                    @csrf
                    <div class="form-field">
                        <label for="username">Username</label>
                        <input id="username" name="username" value="{{ old('username') }}" placeholder="Masukkan username" autocomplete="username" autocapitalize="none" spellcheck="false" required maxlength="255" @error('username') aria-invalid="true" aria-describedby="username-error" @enderror>
                        @error('username')<p class="field-error" id="username-error" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <div class="form-field">
                        <label for="password">Kata sandi</label>
                        <div class="password-wrap">
                            <input id="password" name="password" type="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required maxlength="255" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                            <button class="password-toggle" type="button" aria-controls="password" aria-pressed="false" aria-label="Tampilkan kata sandi" hidden>
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                            </button>
                        </div>
                        @error('password')<p class="field-error" id="password-error" role="alert">{{ $message }}</p>@enderror
                    </div>
                    <button class="submit-button" type="submit">Masuk <span aria-hidden="true">?</span></button>
                </form>
                <div class="account-help"><span class="help-line"></span><span>Belum memiliki akses?</span><span class="help-line"></span></div>
                <p class="contact-help">Hubungi pengelola untuk mendapatkan akun<br>atau bantuan masuk.</p>
            </div>
            <footer class="login-footer"><span>&copy; {{ today()->year }} {{ config('app.name') }}</span><span>Manajemen perkebunan</span></footer>
        </section>
    </main>
    <script src="{{ asset('login.js') }}" defer></script>
</body>
</html>
