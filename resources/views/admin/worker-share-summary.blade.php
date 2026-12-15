<p><strong>{{ $slip->number }}</strong> / {{ $slip->sale_date->format('d/m/Y') }} / <strong>{{ $slip->status() }}</strong></p>
<p>Pekerja: <strong>{{ $slip->worker_name }}</strong></p><p>Kebun / Blok: {{ $slip->estate_name }} / {{ $slip->plot_name }}</p><p>Pembeli: {{ $slip->buyer_name }}</p>
@if($slip->cancelled_at)<p class="text-danger">Dibatalkan pada {{ $slip->cancelled_at->format('d/m/Y H:i') }}: {{ $slip->cancellation_reason }}</p>@endif
<table class="table table-sm mt-3"><tbody>
<tr><td>Penjualan ({{ number_format((float) $slip->quantity_kg, 2, ',', '.') }} kg &times; Rp{{ number_format($slip->unit_price, 0, ',', '.') }})</td><td class="text-right">Rp{{ number_format($slip->gross_amount, 0, ',', '.') }}</td></tr>
<tr><td>Biaya angkut bersama</td><td class="text-right">Rp{{ number_format($slip->shipping_amount, 0, ',', '.') }}</td></tr>
<tr><td>Hak pekerja 50% sebelum cicilan / kasbon</td><td class="text-right">Rp{{ number_format($slip->worker_share, 0, ',', '.') }}</td></tr>
<tr><td>Bagian pemilik 50% sebelum biaya pupuk pemilik</td><td class="text-right">Rp{{ number_format($slip->owner_share, 0, ',', '.') }}</td></tr>
<tr><td>Potongan cicilan pupuk / pestisida dan tunggakan</td><td class="text-right">&minus; Rp{{ number_format($slip->fertilizer_deduction, 0, ',', '.') }}</td></tr>
<tr><td>Potongan kasbon</td><td class="text-right">&minus; Rp{{ number_format($slip->cash_advance_deduction, 0, ',', '.') }}</td></tr>
<tr><th>Uang bersih pekerja</th><th class="text-right">Rp{{ number_format($slip->net_payable, 0, ',', '.') }}</th></tr>
<tr><td>Sudah dicairkan ke pekerja</td><td class="text-right">Rp{{ number_format($slip->paidAmount(), 0, ',', '.') }}</td></tr>
<tr><th>Sisa pencairan</th><th class="text-right">Rp{{ number_format($slip->balance(), 0, ',', '.') }}</th></tr>
</tbody></table>
@if(count($slip->deductions ?? []))<h3 class="h6">Rincian Potongan</h3><ul>@foreach($slip->deductions as $deduction)<li>Utang #{{ $deduction['debt_id'] }} / {{ $deduction['kind'] === 'fertilizer' ? 'Pupuk & Pestisida' : 'Kasbon' }} / {{ $deduction['description'] }}: Rp{{ number_format($deduction['amount'], 0, ',', '.') }}</li>@endforeach</ul>@endif
<p class="text-muted small">Porsi biaya pupuk pemilik dicatat terpisah pada buku siklus pupuk. Potongan utang diproses saat slip final diterbitkan. Status lunas di slip berarti pencairan pekerja selesai; pembayaran pembeli dicatat terpisah.</p>
