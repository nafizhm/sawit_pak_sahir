<a class="sidebar-brand" href="{{ route('dashboard') }}">
    <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i></span>
    <span>{{ config('app.name') }}</span>
</a>
<nav aria-label="Menu utama">
    <a class="nav-link {{ request()->routeIs('dashboard') ? 'selected' : '' }}" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif><span class="nav-icon" aria-hidden="true">▦</span> Dashboard</a>
    <details class="nav-group" open>
        <summary><span class="nav-icon" aria-hidden="true">▤</span> Master Data</summary>
        @foreach (\App\Http\Controllers\MasterController::LABELS as $menu => $label)
            @php($selected = request()->route('master') === $menu)
            <a class="nav-link sub-link {{ $selected ? 'selected' : '' }}" href="{{ route('master.index', $menu) }}" @if($selected) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </details>
</nav>
<div class="sidebar-account">
    <div class="account-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
    <div class="account-details"><strong>{{ auth()->user()->name }}</strong><small>Super Admin</small></div>
    <form method="post" action="{{ route('logout') }}">
        @csrf
        <button class="logout" type="submit">Keluar</button>
    </form>
</div>
