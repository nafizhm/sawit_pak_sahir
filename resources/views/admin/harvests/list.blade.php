<section class="harvest-summary mb-3" aria-label="Ringkasan panen">
    <div class="finance-total"><span>Jumlah Panen</span><strong>{{ number_format($count, 0, ',', '.') }} catatan</strong></div>
    <div class="finance-total"><span>Total Berat</span><strong class="text-primary">{{ number_format((float) $weight, 2, ',', '.') }} kg</strong></div>
</section>
<section class="panel operating-table-panel">
    <div class="table-responsive">
        <table class="table table-sm table-striped table-hover operating-table mb-0">
            <thead><tr><th class="operating-narrow text-center">No.</th><th class="operating-narrow">Tanggal / Periode</th><th>Bidang / Catatan</th><th>Pekerja</th><th>Pengawas</th><th class="operating-narrow text-right">Berat (kg)</th><th class="operating-narrow text-right">Tandan</th><th class="operating-narrow text-center">Aksi</th></tr></thead>
            <tbody>
                @forelse($harvests as $harvest)
                    <tr>
                        <td class="operating-narrow text-center">{{ $harvests->firstItem() + $loop->index }}</td>
                        <td class="operating-narrow"><strong>{{ $harvest->harvested_on->format('d/m/Y') }}</strong><small class="d-block text-muted">s/d {{ $harvest->period_end->format('d/m/Y') }}</small><small class="d-block text-muted">Berikutnya: {{ $harvest->harvested_on->addDays(20)->format('d/m/Y') }}</small></td>
                        <td><strong>{{ $harvest->plot->name }}</strong><small class="d-block text-muted">{{ $harvest->plot->estate->name }}</small>@if($harvest->notes)<span class="operating-description text-muted" title="{{ $harvest->notes }}">{{ $harvest->notes }}</span>@endif</td>
                        <td>{{ $harvest->worker->name }}</td>
                        <td>{{ $harvest->supervisor->name }}</td>
                        <td class="operating-narrow text-right text-primary font-weight-bold">{{ number_format((float) $harvest->weight_kg, 2, ',', '.') }} kg</td>
                        <td class="operating-narrow text-right">{{ $harvest->bunch_count ? number_format($harvest->bunch_count, 0, ',', '.') : '-' }}</td>
                        <td class="operating-narrow"><div class="operating-row-actions">
                            @if($harvest->attachment_path)<button class="btn btn-sm btn-outline-secondary" type="button" data-toggle="modal" data-target="#harvest-attachment-modal" data-url="{{ route('harvests.attachment', $harvest->id) }}" data-mime="{{ $harvest->attachment_mime }}" title="Lihat lampiran" aria-label="Lihat lampiran"><i class="fas fa-paperclip" aria-hidden="true"></i></button>@endif
                            @can('menu-access', ['harvests', 'update'])<button class="btn btn-sm btn-outline-primary" type="button" data-toggle="modal" data-target="#master-modal" data-url="{{ route('harvests.edit', $harvest->id) }}" title="Edit" aria-label="Edit"><i class="fas fa-pen" aria-hidden="true"></i></button>@endcan
                            @can('menu-access', ['harvests', 'delete'])<button class="btn btn-sm btn-outline-danger" type="button" data-master-delete="{{ route('harvests.destroy', $harvest->id) }}" data-name="Panen {{ $harvest->plot->name }} tanggal {{ $harvest->harvested_on->format('d/m/Y') }}" title="Hapus" aria-label="Hapus"><i class="fas fa-trash-alt" aria-hidden="true"></i></button>@endcan
                        </div></td>
                    </tr>
                @empty<tr><td colspan="8" class="text-center text-muted py-3">Belum ada catatan panen pada bulan ini.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    @include('admin.pagination', ['paginator' => $harvests])
</section>