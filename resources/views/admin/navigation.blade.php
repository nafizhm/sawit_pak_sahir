<nav aria-label="Menu utama">
    <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
        @can('menu-access', ['dashboard', 'read'])
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif><i class="nav-icon fas fa-tachometer-alt" aria-hidden="true"></i><p>Dashboard</p></a></li>
        @endcan
        @can('menu-access', ['harvests', 'read'])
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('harvests.*') ? 'active' : '' }}" href="{{ route('harvests.index') }}"><i class="nav-icon fas fa-seedling" aria-hidden="true"></i><p>Manajemen Panen</p></a></li>
        @endcan
        @can('menu-access', ['harvest_sales', 'read'])
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('harvest-sales.*', 'sale-payments.*') ? 'active' : '' }}" href="{{ route('harvest-sales.index') }}"><i class="nav-icon fas fa-file-invoice-dollar" aria-hidden="true"></i><p>Penjualan Hasil Panen</p></a></li>
        @endcan
        @can('menu-access', ['operating_expenses', 'read'])
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('operating-expenses.*') ? 'active' : '' }}" href="{{ route('operating-expenses.index') }}"><i class="nav-icon fas fa-receipt" aria-hidden="true"></i><p>Biaya Operasional</p></a></li>
        @endcan
        @if(auth()->user()->can('menu-access', ['finance_transactions', 'read']) || auth()->user()->can('menu-access', ['finance_categories', 'read']))
            <li class="nav-item {{ request()->routeIs('finance.*') ? 'menu-open' : '' }}">
                <a class="nav-link {{ request()->routeIs('finance.*') ? 'active' : '' }}" href="#"><i class="nav-icon fas fa-wallet" aria-hidden="true"></i><p>Keuangan<i class="right fas fa-angle-left" aria-hidden="true"></i></p></a>
                <ul class="nav nav-treeview">
                    @can('menu-access', ['finance_transactions', 'read'])
                        <li class="nav-item"><a class="nav-link {{ request()->routeIs('finance.transactions.*') ? 'active' : '' }}" href="{{ route('finance.transactions.index') }}"><i class="nav-icon fas fa-exchange-alt" aria-hidden="true"></i><p>Transaksi</p></a></li>
                    @endcan
                    @can('menu-access', ['finance_categories', 'read'])
                        <li class="nav-item"><a class="nav-link {{ request()->routeIs('finance.categories.*') ? 'active' : '' }}" href="{{ route('finance.categories.index') }}"><i class="nav-icon fas fa-tags" aria-hidden="true"></i><p>Kategori Transaksi</p></a></li>
                    @endcan
                </ul>
            </li>
        @endif
        @php($masterMenus = collect(\App\Http\Controllers\MasterController::LABELS)->filter(fn ($label, $menu) => auth()->user()->can('menu-access', ['master_'.$menu, 'read'])))
        @if($masterMenus->isNotEmpty())
        <li class="nav-item {{ request()->routeIs('master.*', 'assignment.*') ? 'menu-open' : '' }}">
            <a class="nav-link {{ request()->routeIs('master.*', 'assignment.*') ? 'active' : '' }}" href="#"><i class="nav-icon fas fa-database" aria-hidden="true"></i><p>Master Data<i class="right fas fa-angle-left" aria-hidden="true"></i></p></a>
            <ul class="nav nav-treeview">
                @foreach ($masterMenus as $menu => $label)
                    @php($selected = request()->route('master') === $menu)
                    <li class="nav-item"><a class="nav-link {{ $selected ? 'active' : '' }}" href="{{ route('master.index', $menu) }}" @if($selected) aria-current="page" @endif><i class="far fa-circle nav-icon" aria-hidden="true"></i><p>{{ $label }}</p></a></li>
                @endforeach
            </ul>
        </li>
        @endif
        @if(auth()->user()->can('menu-access', ['settings_users', 'read']) || auth()->user()->can('menu-access', ['settings_access', 'read']))
            <li class="nav-item {{ request()->routeIs('settings.*') ? 'menu-open' : '' }}">
                <a class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" href="#"><i class="nav-icon fas fa-cog" aria-hidden="true"></i><p>Pengaturan<i class="right fas fa-angle-left" aria-hidden="true"></i></p></a>
                <ul class="nav nav-treeview">
                    @can('menu-access', ['settings_users', 'read'])
                        <li class="nav-item"><a class="nav-link {{ request()->routeIs('settings.users.*') ? 'active' : '' }}" href="{{ route('settings.users.index') }}"><i class="nav-icon fas fa-users" aria-hidden="true"></i><p>Pengaturan Pengguna</p></a></li>
                    @endcan
                    @can('menu-access', ['settings_access', 'read'])
                        <li class="nav-item"><a class="nav-link {{ request()->routeIs('settings.access.*') ? 'active' : '' }}" href="{{ route('settings.access.index') }}"><i class="nav-icon fas fa-user-shield" aria-hidden="true"></i><p>Hak Akses</p></a></li>
                    @endcan
                </ul>
            </li>
        @endif
    </ul>
</nav>
