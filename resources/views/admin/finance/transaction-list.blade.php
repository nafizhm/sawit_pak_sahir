<section class="finance-summary" aria-label="Ringkasan bulan {{ $month }}">
    <a class="finance-total finance-total-filter" href="{{ route('finance.transactions.index', ['month' => $month, 'type' => 'income']) }}" @if($type === 'income') aria-current="true" @endif><span>Pemasukan</span><strong class="text-primary">Rp {{ number_format($income, 0, ',', '.') }}</strong><small>Lihat pemasukan</small></a>
    <a class="finance-total finance-total-filter" href="{{ route('finance.transactions.index', ['month' => $month, 'type' => 'expense']) }}" @if($type === 'expense') aria-current="true" @endif><span>Pengeluaran</span><strong class="text-danger">Rp {{ number_format($expense, 0, ',', '.') }}</strong><small>Lihat pengeluaran</small></a>
    <div class="finance-total"><span>Saldo</span><strong class="{{ $balance < 0 ? 'text-danger' : 'text-primary' }}">Rp {{ number_format($balance, 0, ',', '.') }}</strong></div>
</section>
<section class="panel">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-2"><h2>{{ $type === 'income' ? 'Daftar Pemasukan' : ($type === 'expense' ? 'Daftar Pengeluaran' : 'Daftar Transaksi') }}</h2><span class="muted small">{{ $transactions->count() }} transaksi</span></div>
    @if($type)<p class="mb-3"><a href="{{ route('finance.transactions.index', ['month' => $month]) }}">Tampilkan semua transaksi</a></p>@endif
    <ul class="finance-records">
        @forelse($transactions as $transaction)
            <li class="finance-record">
                <div class="finance-record-top"><strong>{{ $transaction->category->name }}</strong><span class="finance-amount {{ $transaction->category->type === 'income' ? 'text-primary' : 'text-danger' }}">{{ $transaction->category->type === 'income' ? '+' : '-' }} Rp {{ number_format($transaction->amount, 0, ',', '.') }}</span></div>
                <p class="finance-description">{{ $transaction->description }}</p>
                @if($transaction->plot)<p class="muted small mb-2">Bidang: {{ $transaction->plot->name }}</p>@endif
                @if($transaction->worker_name || $transaction->workerDebt?->worker)<p class="muted small mb-2">Pekerja: {{ $transaction->worker_name ?? $transaction->workerDebt->worker->name }}</p>@endif
                <div class="finance-record-bottom"><span class="muted small">{{ $transaction->category->typeLabel() }} &middot; {{ $transaction->transaction_date->format('d/m/Y') }}</span>
                    <div class="actions">
                        @if($transaction->attachment_path)<button class="btn btn-sm btn-outline-secondary" type="button" data-toggle="modal" data-target="#attachment-modal" data-url="{{ route('finance.transactions.attachment', $transaction) }}" data-mime="{{ $transaction->attachment_mime }}" title="Lihat lampiran" aria-label="Lihat lampiran"><i class="fas fa-paperclip" aria-hidden="true"></i></button>@endif
                        @if($transaction->worker_debt_id)
                            @can('menu-access', ['worker_debts', 'read'])<a class="btn btn-sm btn-outline-primary" href="{{ route('worker-debts.index', ['worker_id' => $transaction->workerDebt->worker_id]) }}#debt-{{ $transaction->worker_debt_id }}">Tagihan Pupuk</a>@else<span class="muted small">Dari tagihan pupuk</span>@endcan
                        @elseif($transaction->workerSharePayment)
                            <span class="muted small">Dari pencairan slip bagi hasil</span>
                        @elseif(!$transaction->salePayment)
                            @can('menu-access', ['finance_transactions', 'update'])<button class="btn btn-sm btn-outline-primary" type="button" data-toggle="modal" data-target="#finance-modal" data-url="{{ route('finance.transactions.edit', $transaction) }}">Edit</button>@endcan
                            @can('menu-access', ['finance_transactions', 'delete'])<button class="btn btn-sm btn-outline-danger" type="button" data-finance-delete="{{ route('finance.transactions.destroy', $transaction) }}" data-name="{{ $transaction->description }}">Hapus</button>@endcan
                        @else
                            @can('menu-access', ['harvest_sales', 'read'])<a class="btn btn-sm btn-outline-primary" href="{{ route('harvest-sales.show', $transaction->salePayment->harvest_sale_id) }}">Penjualan</a>@endcan
                        @endif
                    </div>
                </div>
            </li>
        @empty<li class="empty py-4 text-center">{{ $type === 'income' ? 'Belum ada pemasukan pada bulan ini.' : ($type === 'expense' ? 'Belum ada pengeluaran pada bulan ini.' : 'Belum ada transaksi pada bulan ini.') }}</li>@endforelse
    </ul>
</section>
