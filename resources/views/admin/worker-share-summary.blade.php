<div class="slip-meta">
    <div><span>Nomor slip</span><strong>{{ $slip->number }}</strong></div>
    <div><span>Tanggal transaksi</span><strong>{{ $slip->sale_date->format('d/m/Y') }}</strong></div>
    <div><span>Status pencairan</span><strong class="status {{ $slip->cancelled_at ? 'status-cancelled' : ($slip->balance() === 0 ? 'status-paid' : 'status-pending') }}">{{ $slip->status() }}</strong></div>
</div>
@if($slip->cancelled_at)<div class="notice notice-danger"><strong>Slip dibatalkan</strong><br>{{ $slip->cancelled_at->format('d/m/Y H:i') }} · {{ $slip->cancellation_reason }}</div>@endif
<section class="people-grid">
    <div class="person-card"><span>Pekerja</span><strong>{{ $slip->worker_name }}</strong><small>Bidang {{ $slip->plot_name }}</small></div>
    <div class="person-card"><span>Pemilik kebun</span><strong>{{ config('app.name') }}</strong><small>Pembeli: {{ $slip->buyer_name }}</small></div>
</section>
<section class="calculation-card">
    <h3>Rincian transaksi dan pembagian</h3>
    <table class="calculation-table"><tbody>
        <tr><td><strong>Hasil penjualan</strong><small>{{ number_format((float) $slip->quantity_kg, 2, ',', '.') }} kg × Rp{{ number_format($slip->unit_price, 0, ',', '.') }}/kg</small></td><td class="text-right">Rp{{ number_format($slip->gross_amount, 0, ',', '.') }}</td></tr>
        <tr><td>Biaya angkut bersama</td><td class="text-right">Rp{{ number_format($slip->shipping_amount, 0, ',', '.') }}</td></tr>
        <tr class="share-row"><td><strong>{{ ($compact ?? false) ? 'Hak pekerja (50%)' : 'Hak pekerja sebelum potongan (50%)' }}</strong></td><td class="text-right"><strong>Rp{{ number_format($slip->worker_share, 0, ',', '.') }}</strong></td></tr>
        <tr class="share-row"><td><strong>{{ ($compact ?? false) ? 'Pemilik (50%), sebelum pupuk' : 'Bagian pemilik sebelum biaya pupuk (50%)' }}</strong></td><td class="text-right"><strong>Rp{{ number_format($slip->owner_share, 0, ',', '.') }}</strong></td></tr>
        <tr class="deduction-row"><td>{{ ($compact ?? false) ? 'Cicilan pupuk / pestisida' : 'Potongan cicilan pupuk / pestisida dan tunggakan' }}</td><td class="text-right">− Rp{{ number_format($slip->fertilizer_deduction, 0, ',', '.') }}</td></tr>
        <tr class="deduction-row"><td>Potongan kasbon</td><td class="text-right">− Rp{{ number_format($slip->cash_advance_deduction, 0, ',', '.') }}</td></tr>
    </tbody></table>
</section>
<section class="payout-grid">
    <div class="payout-card payout-worker"><span>Hak bersih pekerja</span><strong>Rp{{ number_format($slip->net_payable, 0, ',', '.') }}</strong></div>
    <div class="payout-card"><span>Sudah dicairkan</span><strong>Rp{{ number_format($slip->paidAmount(), 0, ',', '.') }}</strong></div>
    <div class="payout-card payout-balance"><span>Sisa pencairan</span><strong>Rp{{ number_format($slip->balance(), 0, ',', '.') }}</strong></div>
</section>
@if(count($slip->deductions ?? []))
    <section class="deduction-details"><h3>Rincian potongan utang</h3><table><thead><tr><th>Jenis</th><th>Keterangan</th><th class="text-right">Nominal</th></tr></thead><tbody>@foreach($slip->deductions as $deduction)<tr><td>{{ $deduction['kind'] === 'fertilizer' ? 'Pupuk & pestisida' : 'Kasbon' }}</td><td>Utang #{{ $deduction['debt_id'] }} · {{ $deduction['description'] }}</td><td class="text-right">Rp{{ number_format($deduction['amount'], 0, ',', '.') }}</td></tr>@endforeach</tbody></table></section>
@endif
@if($compact ?? false)
<p class="document-note">Bagian pemilik sebelum biaya pupuk. Status lunas berarti hak pekerja sudah dicairkan.</p>
@else
<p class="document-note">Porsi biaya pupuk pemilik dicatat terpisah pada buku siklus pupuk. Potongan utang diproses saat slip final diterbitkan. Status lunas pada slip berarti hak pekerja telah dicairkan; pembayaran pembeli dicatat terpisah.</p>
@endif
