<section class="finance-summary" aria-label="Ringkasan tanggal {{ $date }}">
    <div class="finance-total"><span>Pemasukan</span><strong class="text-primary">Rp {{ number_format($income, 0, ',', '.') }}</strong></div>
    <div class="finance-total"><span>Pengeluaran</span><strong class="text-danger">Rp {{ number_format($expense, 0, ',', '.') }}</strong></div>
    <div class="finance-total"><span>Saldo</span><strong class="{{ $balance < 0 ? 'text-danger' : 'text-primary' }}">Rp {{ number_format($balance, 0, ',', '.') }}</strong></div>
</section>
<section class="panel">
    <div class="d-flex justify-content-between align-items-center mb-2"><h2>Daftar Transaksi</h2><span class="muted small">{{ $transactions->count() }} transaksi</span></div>
    <ul class="finance-records">
        @forelse($transactions as $transaction)
            <li class="finance-record">
                <div class="finance-record-top"><strong>{{ $transaction->category->name }}</strong><span class="finance-amount {{ $transaction->category->type === 'income' ? 'text-primary' : 'text-danger' }}">{{ $transaction->category->type === 'income' ? '+' : '-' }} Rp {{ number_format($transaction->amount, 0, ',', '.') }}</span></div>
                <p class="finance-description">{{ $transaction->description }}</p>
                @if($transaction->plot)<p class="muted small mb-2">Bidang: {{ $transaction->plot->estate->name }} / {{ $transaction->plot->name }}</p>@endif
                <div class="finance-record-bottom"><span class="muted small">{{ $transaction->category->typeLabel() }} &middot; {{ $transaction->transaction_date->format('d/m/Y') }}</span>
                    <div class="actions">
                        @if($transaction->attachment_path)<button class="btn btn-sm btn-outline-secondary" type="button" data-toggle="modal" data-target="#attachment-modal" data-url="{{ route('finance.transactions.attachment', $transaction) }}" data-mime="{{ $transaction->attachment_mime }}" title="Lihat lampiran" aria-label="Lihat lampiran"><i class="fas fa-paperclip" aria-hidden="true"></i></button>@endif
                        @if(!$transaction->salePayment)
                            @can('menu-access', ['finance_transactions', 'update'])<button class="btn btn-sm btn-outline-primary" type="button" data-toggle="modal" data-target="#finance-modal" data-url="{{ route('finance.transactions.edit', $transaction) }}">Edit</button>@endcan
                            @can('menu-access', ['finance_transactions', 'delete'])<button class="btn btn-sm btn-outline-danger" type="button" data-finance-delete="{{ route('finance.transactions.destroy', $transaction) }}" data-name="{{ $transaction->description }}">Hapus</button>@endcan
                        @else
                            @can('menu-access', ['harvest_sales', 'read'])<a class="btn btn-sm btn-outline-primary" href="{{ route('harvest-sales.show', $transaction->salePayment->harvest_sale_id) }}">Penjualan</a>@endcan
                        @endif
                    </div>
                </div>
            </li>
        @empty<li class="empty py-4 text-center">Belum ada transaksi pada tanggal ini.</li>@endforelse
    </ul>
</section>
