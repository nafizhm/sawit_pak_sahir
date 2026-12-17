<section class="panel operating-total"><span class="muted small">Total Biaya Sesuai Filter</span><h2 class="text-danger mt-1">Rp {{ number_format($total, 0, ',', '.') }}</h2><p class="muted small mt-1">{{ $count }} transaksi · {{ \Illuminate\Support\Carbon::parse($filters['date_from'])->format('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($filters['date_to'])->format('d/m/Y') }}</p></section>
<section class="panel operating-table-panel">
    <div class="table-responsive">
        <table class="table table-sm table-striped table-hover operating-table mb-0">
            <thead><tr><th class="operating-narrow text-center">No.</th><th class="operating-narrow">Tanggal</th><th>Bidang</th><th>Biaya / Keterangan</th><th class="operating-narrow text-right">Nominal</th><th class="operating-narrow text-center">Aksi</th></tr></thead>
            <tbody>
                @forelse($expenses as $expense)
                    <tr>
                        <td class="operating-narrow text-center">{{ $expenses->firstItem() + $loop->index }}</td>
                        <td class="operating-narrow">{{ $expense->transaction_date->format('d/m/Y') }}</td>
                        <td><strong>{{ $expense->plot?->name ?? 'Umum / tanpa bidang' }}</strong><small class="d-block text-muted">@if($expense->supervisor){{ $expense->supervisor->name }}@endif</small></td>
                        <td><strong>{{ $expense->category->name }}</strong><span class="operating-description text-muted" title="{{ $expense->description }}">{{ $expense->description }}</span></td>
                        <td class="operating-narrow text-right text-danger font-weight-bold">Rp {{ number_format($expense->amount, 0, ',', '.') }}</td>
                        <td class="operating-narrow"><div class="operating-row-actions">
                            @if($expense->attachment_path)<button class="btn btn-sm btn-outline-secondary" type="button" data-toggle="modal" data-target="#harvest-attachment-modal" data-url="{{ route('operating-expenses.attachment', $expense->id) }}" data-mime="{{ $expense->attachment_mime }}" title="Lihat lampiran" aria-label="Lihat lampiran"><i class="fas fa-paperclip" aria-hidden="true"></i></button>@endif
                            @if($expense->worker_debt_id)
                                @can('menu-access', ['worker_debts', 'read'])<a class="btn btn-sm btn-outline-primary" href="{{ route('worker-debts.index', ['worker_id' => $expense->workerDebt->worker_id]) }}#debt-{{ $expense->worker_debt_id }}" title="Lihat tagihan pupuk pekerja" aria-label="Lihat tagihan pupuk pekerja"><i class="fas fa-leaf" aria-hidden="true"></i></a>@else<span class="text-muted small">Otomatis</span>@endcan
                            @elseif($expense->plot_id)
                                @can('menu-access', ['operating_expenses', 'update'])<button class="btn btn-sm btn-outline-primary" type="button" data-toggle="modal" data-target="#master-modal" data-url="{{ route('operating-expenses.edit', $expense->id) }}" title="Edit" aria-label="Edit"><i class="fas fa-pen" aria-hidden="true"></i></button>@endcan
                                @can('menu-access', ['operating_expenses', 'delete'])<button class="btn btn-sm btn-outline-danger" type="button" data-master-delete="{{ route('operating-expenses.destroy', $expense->id) }}" data-name="{{ $expense->description }}" title="Hapus" aria-label="Hapus"><i class="fas fa-trash-alt" aria-hidden="true"></i></button>@endcan
                            @else
                                @can('menu-access', ['finance_transactions', 'read'])<a class="btn btn-sm btn-outline-primary" href="{{ route('finance.transactions.index', ['month' => $expense->transaction_date->format('Y-m'), 'type' => 'expense']) }}" title="Kelola melalui Buku Kas" aria-label="Kelola melalui Buku Kas"><i class="fas fa-book" aria-hidden="true"></i></a>@endcan
                            @endif
                        </div></td>
                    </tr>
                @empty<tr><td colspan="6" class="text-center text-muted py-3">Belum ada biaya operasional untuk bidang dan periode yang dipilih.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    @include('admin.pagination', ['paginator' => $expenses])
</section>
