<nav aria-label="Menu utama">
    <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
        @can('menu-access', ['plantation_analytics', 'read'])
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('plantation-analytics.*') ? 'active' : '' }}" href="{{ route('plantation-analytics.index') }}" @if(request()->routeIs('plantation-analytics.*')) aria-current="page" @endif><i class="nav-icon fas fa-chart-line" aria-hidden="true"></i><p>Dasbor Analisa Kebun</p></a></li>
        @endcan
        @can('menu-access', ['plantation_reminders', 'read'])
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('plantation-reminders.*') ? 'active' : '' }}" href="{{ route('plantation-reminders.index') }}" @if(request()->routeIs('plantation-reminders.*')) aria-current="page" @endif><i class="nav-icon fas fa-bell" aria-hidden="true"></i><p>Pengingat @if(($reminderCount ?? 0) > 0)<span class="badge badge-warning right">{{ $reminderCount }}</span>@endif</p></a></li>
        @endcan
        @if(auth()->user()->can('menu-access', ['integrated_harvests', 'create']) || auth()->user()->can('menu-access', ['harvest_sales', 'read']) || auth()->user()->can('menu-access', ['harvests', 'read']))
            <li class="nav-header">TRANSAKSI HARIAN</li>
        @endif
        @can('menu-access', ['integrated_harvests', 'create'])
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('integrated-harvests.*') ? 'active' : '' }}" href="{{ route('integrated-harvests.create') }}" @if(request()->routeIs('integrated-harvests.*')) aria-current="page" @endif><i class="nav-icon fas fa-plus-circle" aria-hidden="true"></i><p>Transaksi Panen Terpadu</p></a></li>
        @endcan
        @can('menu-access', ['harvest_sales', 'read'])
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('harvest-sales.index', 'harvest-sales.show', 'harvest-sales.edit', 'sale-payments.*') ? 'active' : '' }}" href="{{ route('harvest-sales.index') }}" @if(request()->routeIs('harvest-sales.index', 'harvest-sales.show', 'harvest-sales.edit', 'sale-payments.*')) aria-current="page" @endif><i class="nav-icon fas fa-truck" aria-hidden="true"></i><p>Bayar &amp; Kirim</p></a></li>
        @endcan
        @can('menu-access', ['harvests', 'read'])
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('harvests.*') ? 'active' : '' }}" href="{{ route('harvests.index') }}" @if(request()->routeIs('harvests.*')) aria-current="page" @endif><i class="nav-icon fas fa-seedling" aria-hidden="true"></i><p>Panen Tersedia</p></a></li>
        @endcan
        @if(auth()->user()->can('menu-access', ['worker_shares', 'read']) || auth()->user()->can('menu-access', ['harvest_sales', 'read']))
            <li class="nav-header">LAPORAN</li>
        @endif
        @can('menu-access', ['worker_shares', 'read'])
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('worker-shares.*') ? 'active' : '' }}" href="{{ route('worker-shares.index') }}" @if(request()->routeIs('worker-shares.*')) aria-current="page" @endif><i class="nav-icon fas fa-file-invoice" aria-hidden="true"></i><p>Laporan Bagi Hasil</p></a></li>
        @endcan
        @can('menu-access', ['harvest_sales', 'read'])
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('sales-recap.*') ? 'active' : '' }}" href="{{ route('sales-recap.index') }}" @if(request()->routeIs('sales-recap.*')) aria-current="page" @endif><i class="nav-icon fas fa-list-alt" aria-hidden="true"></i><p>Rekap Semua Penjualan</p></a></li>
        @endcan
        @can('menu-access', ['harvest_sales', 'read'])
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('harvest-sales.shipping-log') ? 'active' : '' }}" href="{{ route('harvest-sales.shipping-log') }}" @if(request()->routeIs('harvest-sales.shipping-log')) aria-current="page" @endif><i class="nav-icon fas fa-address-book" aria-hidden="true"></i><p>Log Pengangkut</p></a></li>
        @endcan
        @if(auth()->user()->can('menu-access', ['worker_debts', 'read']) || auth()->user()->can('menu-access', ['farm_stock', 'read']) || auth()->user()->can('menu-access', ['operating_expenses', 'read']) || auth()->user()->can('menu-access', ['finance_transactions', 'read']))
            <li class="nav-header">KEUANGAN & PERSEDIAAN</li>
        @endif
        @can('menu-access', ['worker_debts', 'read'])
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('worker-debts.*') ? 'active' : '' }}" href="{{ route('worker-debts.index') }}" @if(request()->routeIs('worker-debts.*')) aria-current="page" @endif><i class="nav-icon fas fa-book" aria-hidden="true"></i><p>Kasbon / Cicilan Pekerja</p></a></li>
        @endcan
        @can('menu-access', ['farm_stock', 'read'])
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('farm-stock.*') ? 'active' : '' }}" href="{{ route('farm-stock.index') }}" @if(request()->routeIs('farm-stock.*')) aria-current="page" @endif><i class="nav-icon fas fa-warehouse" aria-hidden="true"></i><p>Stok Pupuk / Pestisida</p></a></li>
        @endcan
        @can('menu-access', ['operating_expenses', 'read'])
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('operating-expenses.*') ? 'active' : '' }}" href="{{ route('operating-expenses.index') }}" @if(request()->routeIs('operating-expenses.*')) aria-current="page" @endif><i class="nav-icon fas fa-receipt" aria-hidden="true"></i><p>Biaya Operasional</p></a></li>
        @endcan
        @can('menu-access', ['finance_transactions', 'read'])
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('finance.transactions.*') ? 'active' : '' }}" href="{{ route('finance.transactions.index') }}" @if(request()->routeIs('finance.transactions.*')) aria-current="page" @endif><i class="nav-icon fas fa-wallet" aria-hidden="true"></i><p>Buku Kas Umum</p></a></li>
        @endcan
        @if(auth()->user()->can('menu-access', ['buyer_prices', 'read']) || auth()->user()->can('menu-access', ['finance_categories', 'read']) || collect(\App\Http\Controllers\MasterController::LABELS)->contains(fn ($label, $menu) => auth()->user()->can('menu-access', ['master_'.$menu, 'read'])))
            <li class="nav-header">DATA REFERENSI</li>
        @endif
        @can('menu-access', ['buyer_prices', 'read'])
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('buyer-prices.*') ? 'active' : '' }}" href="{{ route('buyer-prices.index') }}" @if(request()->routeIs('buyer-prices.*')) aria-current="page" @endif><i class="nav-icon fas fa-tags" aria-hidden="true"></i><p>Riwayat Harga Pembeli</p></a></li>
        @endcan
        @can('menu-access', ['finance_categories', 'read'])
            <li class="nav-item"><a class="nav-link {{ request()->routeIs('finance.categories.*') ? 'active' : '' }}" href="{{ route('finance.categories.index') }}" @if(request()->routeIs('finance.categories.*')) aria-current="page" @endif><i class="nav-icon fas fa-tags" aria-hidden="true"></i><p>Kategori Keuangan</p></a></li>
        @endcan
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
            <li class="nav-header">ADMINISTRASI</li>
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
