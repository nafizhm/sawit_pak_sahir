<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk | {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('plantation.css') }}">
</head>
<body class="login-page">
    <main class="login-card">
        <div class="login-brand">
            <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>
            <span>{{ config('app.name') }}</span>
        </div>
        <h1>Masuk</h1>
        <p class="muted">Masuk dengan akun pemilik, admin, pengawas, atau pekerja.</p>
        <form method="post" action="{{ route('login.store') }}">
            @csrf
            <label for="username">Username</label>
            <input id="username" name="username" value="{{ old('username') }}" autocomplete="username" required maxlength="255" @error('username') aria-invalid="true" aria-describedby="username-error" @enderror>
            @error('username')
                <p class="field-error" id="username-error" role="alert">{{ $message }}</p>
            @enderror

            <label for="password">Kata sandi</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required maxlength="255" @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
            @error('password')
                <p class="field-error" id="password-error" role="alert">{{ $message }}</p>
            @enderror

            <button class="button primary" type="submit">Masuk</button>
        </form>
    </main>
</body>
</html>
