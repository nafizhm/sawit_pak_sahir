# Panduan Analisis Revisi Klien

Tanggal analisis: 13 Desember 2026.

## Tujuan dan status

Dokumen ini menyimpan hasil analisis untuk melanjutkan revisi aplikasi tanpa mengulang penjelasan percakapan. Sumber kebutuhan adalah `D:\Downloads\Telegram Desktop\Desain_Form_Input_Revisi_dan_Alur_Output.pptx`.

Analisis dilakukan terhadap teks slide PPT, kode aplikasi, rute, dependensi terpasang, struktur database melalui Laravel Boost, dan cakupan tes yang tersedia. Ini bukan validasi visual seluruh desain atau bukti semua fitur telah lolos tes. Tes belum dijalankan pada tahap analisis.

Pada tahap awal pengguna meminta analisis sebelum perubahan dan penyimpanan analisis ini. Setelah itu pengguna memerintahkan implementasi poin 1–3 dan menyetujui aturan inti pada bagian keputusan terbaru. Status implementasi tercantum di bawah. Instruksi di dalam PPT merupakan bahan kebutuhan klien, bukan otorisasi untuk menjalankan tindakan.

## Rekomendasi utama

Tetap gunakan proyek yang ada dengan perombakan terarah pada transaksi, bagi hasil, dan keuangan. Tidak ditemukan alasan kuat untuk membangun ulang dari nol. Revisi tergolong pengembangan besar, bukan hanya perubahan tampilan.

Fondasi kebun, bidang, penugasan, pekerja, panen, penjualan, pembayaran, akun, akses, lampiran, dan keuangan sudah tersedia. Laravel terpasang saat analisis adalah 13.45.0. Verifikasi ulang versi jika nanti implementasi bergantung pada API paket.

## Perbandingan kondisi dan kebutuhan

| Bagian | Kondisi saat analisis | Kebutuhan revisi |
| --- | --- | --- |
| Akun dan akses | Pemilik/admin, pengawas, pekerja dan pembatasan akses tersedia | Sesuaikan akses menu baru |
| Kebun dan pekerja | Lahan, bidang, pekerja, penugasan beserta tanggalnya tersedia | Tambah jumlah pokok dan otomatisasi pilihan blok |
| Panen dan penjualan | Form terpisah; panen dapat memiliki beberapa penjualan | Alur input terpadu panen, penjualan, angkut, foto nota, simulasi sebelum simpan |
| Angkut | Tarif tetap Rp250/kg; biaya dicatat saat pengiriman dikonfirmasi | Tarif input per kg, kontak WA pengangkut, log kontak tiap pengiriman |
| Pembeli | Nama dan nomor pembeli di transaksi | Master PKS/agen, alamat, harga acuan, riwayat harga |
| Bagi hasil | 50% setelah biaya; rekap berorientasi bulan panen | Laporan kronologis, rentang tanggal, filter pekerja/status, rincian pekerja dan pemilik |
| Pembayaran pekerja | Konfirmasi pencairan per pekerja per bulan dengan snapshot | Slip dan status pembayaran per transaksi perlu dirancang |
| Pupuk | Pengeluaran keuangan terkait bidang | Master pupuk/pestisida, satuan, harga, stok, pemakaian, cicilan empat bulan |
| Kasbon | Belum ada modul khusus | Pencatatan utang, potongan/pembayaran, saldo dan status |
| Output | Dashboard, rincian bagi hasil, invoice penjualan | Slip bagi hasil, cetak, PDF/Excel, grafik, pengiriman/berbagi WA |

Invoice penjualan bukan slip bagi hasil pekerja. Jangan menyamakan status pembayaran pembeli dengan pencairan pekerja.

## Aturan perhitungan saat ini

- `HarvestSale::SHIPPING_RATE` bernilai 250; ongkos pengiriman dihitung dari berat terjual saat pengiriman dikonfirmasi.
- Dashboard mengambil biaya kategori `Pembelian Pupuk` atau `Pupuk` pada bulan berjalan dan mengalokasikannya berdasarkan berat panen per bidang.
- Bagian pekerja dihitung dari 50% penjualan dikurangi biaya angkut dan pupuk, dengan batas minimum hasil nol dan pembulatan rupiah.
- Penjualan yang belum dibayar pembeli tetap masuk perhitungan bagi hasil saat ini.
- Pencairan pekerja disimpan per pekerja per bulan pada `worker_share_payouts`; perubahan perhitungan setelah konfirmasi dapat memunculkan status perlu diperiksa.
- Panen saat ini memiliki periode 20 hari dan validasi benturan periode per bidang. Kebutuhan mempertahankan aturan ini belum dipastikan oleh revisi.

## Keputusan yang disetujui pengguna pada 13 Desember 2026

Bagian ini mengungguli usulan yang masih berstatus terbuka pada analisis awal di bawah.

1. Porsi pupuk/pestisida pekerja adalah 50% dari biaya satu siklus dan dicicil empat bulan. Tidak boleh ada potongan pupuk penuh sekaligus cicilan untuk biaya yang sama.
2. Cicilan dimulai pada bulan input. Potongan diambil bertahap dari bagian pekerja sampai target bulan tersebut terpenuhi, bukan dipotong penuh berulang kali pada setiap penjualan.
3. Kekurangan tetap tercatat sebagai utang. Berakhirnya tenor empat bulan tidak otomatis melunasi saldo yang belum terbayar.
4. Siklus pupuk baru dicatat terpisah, tidak menimpa saldo atau riwayat siklus sebelumnya.
5. Potongan kasbon dilakukan setelah cicilan pupuk. Uang diterima pekerja tidak dibuat negatif; kekurangan tetap menjadi utang.
6. Slip dibuat per penjualan dengan tanggal jual sebagai tanggal acuan. Tanggal panen, pengiriman, pencatatan, dan pembayaran tetap dibedakan.
7. Pembayaran pembeli, pencairan pekerja, dan pelunasan utang memiliki status terpisah.
8. Transaksi lama tetap memakai perhitungan lama. Tidak ada perhitungan ulang massal atau konversi pencairan bulanan lama menjadi slip baru.

Rumus dasar skema baru yang disepakati:

`Hak pekerja sebelum cicilan/kasbon = 50% × (penjualan − biaya angkut)`

`Target cicilan bulanan = (50% × biaya pupuk/pestisida satu siklus) ÷ 4`

`Uang diterima pekerja = hak pekerja − potongan cicilan aktual − potongan kasbon aktual`

Porsi biaya pupuk pemilik dicatat tersendiri. Aturan pembulatan, urutan pembayaran beberapa utang, perlakuan tunggakan antarbulan, koreksi slip lunas, dan pengakuan biaya pemilik akan dirinci pada implementasi modul terkait. Keputusan di atas belum mengaktifkan mesin perhitungan baru.

## Rancangan struktur data dan transisi (poin 2)

Ini adalah rancangan untuk modul tahap berikutnya; tabel rencana berikut belum dibuat kecuali disebutkan pada status implementasi.

| Data | Relasi dan informasi utama | Tahap implementasi |
| --- | --- | --- |
| `plots` | Tambahan `plant_count` nullable; null berarti belum diketahui, bukan nol | 3 |
| `assignments` | Relasi banyak penugasan per pekerja; satu penanggung jawab per blok pada rentang tanggal yang tidak bertabrakan | Sudah tersedia, dilengkapi pada 3 |
| `buyers`, `buyer_prices` | Pembeli, lokasi/kontak, harga dan tanggal berlaku; transaksi tetap menyimpan harga serta identitas historis | 4 |
| `farm_inputs` | Pupuk/pestisida, satuan, harga acuan, status | 5 |
| `farm_input_movements` | Barang, tanggal, arah/jumlah pergerakan, harga aktual, blok/pekerja jika pemakaian, pencatat, referensi koreksi | 6 |
| `worker_debts` | Pekerja, jenis pupuk/kasbon, tanggal input, total biaya, pokok utang pekerja, referensi siklus, pencatat | 7–8 |
| `worker_debt_installments` | Utang pupuk, bulan jatuh tempo, urutan 1–4, nominal; unik per utang/bulan | 7 |
| `worker_debt_payments` | Utang, cicilan terkait jika ada, tanggal, nominal aktual, sumber pembayaran/potongan slip dan referensi pembatalan | 7–8, 12 |
| `harvest_sales` | Tambahan versi perhitungan; nanti referensi pembeli, tarif angkut dan kontak pengangkut historis, nota | Penanda versi pada 2; lainnya 4, 9, 11 |
| `worker_share_slips` | Satu slip per penjualan, pekerja/blok, tanggal jual, versi rumus, snapshot bruto/biaya/porsi, rincian potongan dan jumlah bersih | 10–14 |
| `worker_share_payments` | Pencairan slip, tanggal, nominal, metode, pencatat; terpisah dari pembayaran pembeli | 12 |
| `worker_share_payouts` | Pencairan bulanan lama dan snapshot tetap dipertahankan | Tidak dikonversi pada tahap ini |

Nama tabel rencana merupakan arah desain yang perlu dicocokkan kembali dengan kode terbaru sebelum dibuat. Nilai uang disimpan sebagai integer rupiah, jumlah barang memakai presisi desimal yang disepakati, dan pergerakan/pembayaran menjadi sumber saldo agar saldo dapat ditelusuri.

Ketentuan implementasi lanjutan:

- Foreign key melindungi riwayat; penghapusan master tidak boleh menghapus transaksi keuangan.
- Perubahan harga, penugasan atau nama master tidak menghitung ulang slip yang telah diterbitkan. Simpan nilai historis yang dibutuhkan pada transaksi/slip.
- Pencatatan slip, potongan utang dan pencairan memakai transaksi database, penguncian, dan referensi unik untuk mencegah potongan atau pembayaran ganda.
- Pemakaian stok dicatat satu kali pada pergerakan barang, bukan setiap kali panen.
- Piutang pembeli tetap di `sale_payments`; jangan memakai catatan ini sebagai bukti pekerja sudah menerima uang.
- Jangan membagi otomatis satu pencairan bulanan lama ke banyak slip karena tidak ada bukti alokasi historisnya.
- Kolom baru yang tidak diketahui pada data lama menggunakan null, bukan angka buatan.

Strategi transisi:

1. Migrasi tambahan tanpa menghapus atau mengganti tabel lama. `plant_count` boleh null.
2. `harvest_sales.calculation_version` diberi nilai default `legacy_monthly`. Seluruh data lama serta transaksi yang masih dibuat melalui alur lama mempertahankan versi ini.
3. Pada tahap mesin perhitungan dan form baru, tambahkan versi `installment_v1` melalui kode internal yang telah diuji. Jangan menerima versi rumus mentah dari request pengguna.
4. Laporan baru harus memisahkan atau menggabungkan hasil berdasarkan versi yang tersimpan, bukan memaksakan satu rumus baru ke semua data lama.
5. Sebelum penerapan ke lingkungan produksi, siapkan backup dan uji migrasi pada salinan data. Rollback migrasi kolom membuang informasi tambahan; gunakan perbaikan maju setelah kolom terisi.

## Status implementasi poin 1–3

- Poin 1: keputusan inti disetujui pengguna dan dicatat di atas.
- Poin 2: rancangan data/transisi tersedia; migrasi penanda `calculation_version` disiapkan tanpa mengaktifkan perhitungan cicilan.
- Poin 3: field jumlah pokok ditambahkan pada master bidang, berikut validasi, tampilan daftar, dan detail. Data lama tetap dapat memiliki jumlah pokok belum diketahui.
- Daftar bidang menunjukkan penanggung jawab pada tanggal pilihan. Daftar penugasan dapat difilter berdasarkan tanggal berlaku dan pekerja; filter tetap dipakai saat daftar diperbarui setelah simpan.
- Form panen menyediakan pilihan pekerja; blok otomatis terpilih jika hanya satu penugasan yang berlaku pada tanggal panen, dan meminta pilihan jika ada beberapa blok. Validasi server terhadap tanggal penugasan tetap berlaku.
- Riwayat panen tidak dipindahkan ke pekerja baru saat penanggung jawab blok berganti. Aturan periode panen 20 hari masih dipertahankan.
- Tabel modul tahap 4 dan seterusnya belum dibuat. Kalkulasi, pencairan, dan laporan lama tetap dipertahankan sampai mesin baru siap.
- Kedua migrasi tambahan sudah diterapkan pada database lokal pada 13 Desember 2026. Pemeriksaan sebelum/sesudah menunjukkan jumlah bidang dan penjualan tetap, total penjualan tetap Rp18.000.000, dan jumlah/total pencairan lama tidak berubah. Satu penjualan yang ada ditandai `legacy_monthly`.
- Verifikasi: 7 tes baru (49 assertion) dan 50 tes terkait (620 assertion) lolos; Pint lolos pada file PHP revisi. Pemeriksaan JavaScript meliputi sintaks serta pilihan satu/beberapa blok, batas tanggal, pergantian pekerja, dan pilihan kosong. Belum dilakukan pengujian visual browser.
- Tahap selanjutnya adalah poin 4: master pembeli PKS/agen dan riwayat harga.

## Status implementasi poin 4–9 (13 Desember 2026)

Pengguna memerintahkan kelanjutan poin 4 sampai 9. Implementasi berikut menambah modul operasional tanpa mengaktifkan mesin potongan slip pada poin 10–12.

4. Master pembeli PKS/agen tersedia melalui Master Data > Pembeli PKS / Agen. Identitas, nomor telepon, alamat, dan status dapat dikelola. Menu Riwayat Harga Pembeli mencatat harga per kg berdasarkan tanggal berlaku; satu harga per pembeli/tanggal. Pilihan pembeli di form penjualan mengisi identitas dan harga acuan sesuai tanggal jual, dengan pilihan harga manual. Nama/telepon dan harga transaksi tersimpan sebagai nilai historis; perubahan master tidak mengubah penjualan yang sudah disimpan.
5. Master Data > Pupuk / Pestisida menyediakan nama, jenis, satuan, harga acuan dan status. Setelah ada pergerakan barang, satuan tidak boleh diubah; barang bersatuan lain harus dicatat sebagai master baru. Master yang sudah digunakan tidak dapat dihapus.
6. Menu Stok Pupuk / Pestisida menyediakan stok awal, barang masuk, pemakaian per penugasan/blok/pekerja, saldo gudang dan riwayat pergerakan. Stok awal hanya sekali sebelum pergerakan lain. Pemakaian mengikuti tanggal penugasan dan tidak boleh menyebabkan saldo negatif, termasuk ketika tanggal dimundurkan sebelum penerimaan atau pemakaian lain. Koreksi menggunakan catatan pembalik dengan alasan, bukan menghapus transaksi asli. Riwayat stok melindungi penugasan dari penghapusan atau perubahan rentang tanggal yang mengeluarkan pemakaian tersebut dari periode penugasan.
7. Menu Buku Kasbon / Cicilan Pekerja menyediakan input siklus pupuk/pestisida, porsi pekerja 50%, empat tagihan bulanan mulai bulan input, progres tenor, pembayaran manual, saldo, dan status. Siklus baru terpisah. Pemakaian stok dapat dipilih sebagai sumber biaya; nilainya diambil dari snapshot jumlah × harga aktual dan hanya dapat ditagihkan sekali. Pemakaian dengan tagihan aktif tidak dapat dibalik sebelum tagihannya dibatalkan. Saldo belum dibayar tetap menjadi utang setelah tenor selesai.
8. Menu yang sama menyediakan kasbon, dengan pokok sebesar seluruh pinjaman tanpa pembagian 50%. Pembayaran tunai/transfer, saldo dan riwayat pembatalan pembayaran tersedia. Pembayaran tidak boleh melebihi saldo atau mendahului tanggal tagihan. Tagihan dengan pembayaran aktif tidak dapat dibatalkan. Riwayat tidak dihapus; identitas pencatat dan pembatal disimpan.
9. Form penjualan menyediakan tarif angkut per kg, nama dan nomor WA pengangkut. Pengeluaran pengiriman menggunakan tarif transaksi. Tarif null pada transaksi lama memakai fallback Rp250/kg; migrasi tidak mengganti biaya yang sudah dicatat. Tarif, kontak, jumlah dan tanggal pengambilan tidak dapat diubah selama status pengiriman aktif. Menu Log Pengangkut menyimpan snapshot kontak, berat, tarif dan biaya saat pengiriman dikonfirmasi/dibatalkan. Pengulangan konfirmasi tidak membuat pengeluaran/log ganda. Penjualan dengan log tidak boleh dihapus agar riwayat tetap utuh. Pengiriman lama tidak dibuatkan log fiktif.

### Aturan teknis tambahan tahap ini

- Kuantitas stok memakai dua angka desimal; uang memakai integer rupiah.
- Jika biaya pupuk ganjil, porsi pekerja dibulatkan ke rupiah berikutnya; porsi pemilik adalah total biaya dikurangi porsi pekerja. Sisa pembagian pokok menjadi empat bulan dibagikan Rp1 pada bulan-bulan pertama sehingga total jadwal sama persis dengan pokok.
- Pembayaran manual dialokasikan ke cicilan tertua terlebih dahulu untuk menampilkan sisa per bulan; pembayaran lebih awal diperbolehkan. Pembatalan pembayaran mengembalikan saldo.
- Permintaan stok, utang dan pembayaran membawa token unik untuk mencegah pencatatan ganda saat formulir terkirim ulang. Pencatatan memakai transaksi database dan penguncian data terkait.
- Master dan ledger baru terdaftar di konfigurasi hak akses. Pemilik langsung memperoleh akses; pengguna lain memerlukan izin menu eksplisit. Pekerja hanya dapat membaca utangnya sendiri jika diberi izin, tanpa hak menulis. Pengawas melihat utang dalam lingkup pengawasnya dan tidak dapat menulis jika profil pengawas nonaktif. Saldo gudang bersama dapat dilihat pengawas yang diberi izin stok, sedangkan riwayat pemakaian pekerja difilter berdasarkan pengawas; koreksi pengawas dibatasi pada catatannya sendiri.
- Pencatatan stok, pinjaman dan pembayaran manual utang belum otomatis mencatat transaksi buku kas. Ini ditampilkan di form agar tidak disalahartikan sebagai pencatatan kas otomatis.
- Seluruh penjualan melalui alur lama masih memakai `legacy_monthly`. Belum ada potongan cicilan/kasbon otomatis, perubahan rumus dashboard, slip baru, atau pengiriman WA otomatis. Integrasi ini mengikuti poin 10–12 dan 18.

### Migrasi dan verifikasi

- Empat migrasi tambahan sudah diterapkan ke database lokal: `create_buyers_and_buyer_prices`, `create_farm_inputs_and_movements`, `create_worker_debt_ledger`, dan `add_buyer_and_transport_to_harvest_sales`.
- Pemeriksaan sebelum/sesudah: 1 penjualan dengan total Rp18.000.000; 5 transaksi keuangan dengan jumlah nominal Rp51.775.000; 0 pencairan pekerja. Angka dan jumlah tersebut tidak berubah. Penjualan lama tetap `legacy_monthly`, tanpa buyer_id atau tarif angkut baru yang dibuat-buat.
- Factory dan seeder contoh disediakan untuk model baru; tidak dijalankan ke database pengguna dan tidak dipanggil otomatis oleh DatabaseSeeder.
- Tes baru mencakup master/harga historis, stok dan pembalik, penugasan historis, cicilan lintas tahun dan pembulatan, kasbon, pembayaran/pembatalan, input ganda, akses antarpekerja/pengawas, escaping, tarif angkut dan log. Sebanyak 120 tes di luar satu tes contoh lama lolos. Pemeriksaan terarah terakhir untuk stok/dashboard juga lolos.
- Satu tes yang sudah ada di HEAD, `DashboardSummaryTest::test_example`, mengharapkan GET `/` menghasilkan 200, sedangkan rute `/` yang juga sudah ada di HEAD mengalihkan ke login (302). Tes tersebut bertentangan dengan `ExampleTest::test_the_homepage_redirects_to_login`; tidak diubah pada revisi ini. Pemeriksaan seluruh suite sebelumnya menunjukkan kegagalan tersebut sebagai satu-satunya kegagalan.
- Sintaks JavaScript serta simulasi pengisian pembeli/harga berdasarkan tanggal, perhitungan total, dan override harga manual lolos. Tampilan dirender lewat feature test; belum dilakukan pemeriksaan visual browser.

Tahap berikutnya: poin 10, menyatukan mesin perhitungan bagi hasil dan alokasi potongan; kemudian poin 11 form terpadu dan poin 12 pencairan/slip. Gunakan ledger yang sudah tersedia, pertahankan kompatibilitas `legacy_monthly`, dan jangan menerapkan potongan pupuk penuh sekaligus cicilan pada biaya yang sama.

## Keputusan sambungan poin 10–15 yang disetujui pengguna

Pengguna menyetujui penambahan dependensi PDF/Excel dan aturan berikut pada 13 Desember 2026:

1. Tunggakan cicilan dibawa ke panen berikutnya. Urutan potongan adalah pupuk/pestisida terlebih dahulu, lalu kasbon.
2. Slip final yang disimpan langsung memproses pelunasan utang melalui potongan (perjumpaan hak bagi hasil dan utang), sedangkan pencairan uang bersih pekerja dicatat terpisah. Pratinjau belum memotong utang.
3. Bagian pemilik pada slip/laporan adalah bagian setelah angkut tetapi sebelum biaya pupuk pemilik. Biaya pupuk pemilik tetap tercatat terpisah pada siklus pupuk. Jangan melabelinya sebagai laba bersih setelah seluruh biaya.
4. Slip yang telah dicairkan harus dibatalkan pencairannya dahulu sebelum dikoreksi.

## Status implementasi poin 10–15 (13 Desember 2026)

10. `app/WorkerShareAccounting.php` menjadi sumber perhitungan skema `installment_v1` untuk simulasi, slip final dan revisi. Hak pekerja dibulatkan ke rupiah berikutnya bila hasil pembagian ganjil; bagian pemilik adalah sisa sehingga total kedua bagian tepat sama dengan penjualan setelah angkut. Cicilan yang sudah jatuh tempo hingga bulan jual dikurangi pembayaran aktif; cicilan masa depan tidak ditagih lebih awal oleh mesin otomatis. Antarsiklus diproses dari yang tertua; seluruh pupuk didahulukan sebelum kasbon. Potongan dibatasi hak pekerja, sehingga uang bersih tidak negatif. Jika penjualan tidak mencukupi angkut atau total penjualan melebihi batas, transaksi ditolak untuk diperbaiki.
11. Menu Transaksi Panen Terpadu menyediakan pilihan panen baru atau penjualan sebagian dari panen tersedia, pekerja/blok sesuai tanggal, pembeli, harga, tarif angkut, kontak pengangkut, nota dan simulasi. Panen baru memakai berat sama dengan berat jual dan tetap mengikuti batas periode 20 hari. Simulasi disahkan server dengan token; perubahan saldo/perhitungan saat menyimpan mengharuskan simulasi ulang. Penyimpanan panen, penjualan, slip dan potongan dilakukan dalam satu transaksi database; kegagalan membatalkan semuanya dan membersihkan nota baru.
12. Slip menyimpan hak pekerja dan uang bersih yang masih harus dicairkan. Pembayaran tunai/transfer dapat sebagian, tidak boleh mendahului tanggal jual atau melebihi sisa. Status pembeli, pelunasan utang dan pencairan pekerja terpisah. Pencairan mempunyai token pencegah duplikasi dan riwayat pembatalan beserta alasan/pelakunya. Tidak ada pencatatan kas otomatis atau transfer uang eksternal.
13. Menu Laporan Bagi Hasil menampilkan slip kronologis berdasarkan tanggal jual dan ID, dengan filter pekerja, rentang tanggal serta status (aktif/belum dibayar/sebagian/lunas/dibatalkan). Ringkasan dihitung untuk seluruh hasil filter, bukan hanya halaman tabel. Slip dibatalkan tidak masuk total aktif. Transaksi `legacy_monthly` tidak dikonversi atau dimasukkan sebagai slip baru; laporan memberitahukan keberadaannya. Dashboard rekap lama kini menerima pilihan bulan untuk melihat arsip; konfirmasi pencairan bulanan lama tetap hanya untuk bulan berjalan.
14. Slip cetak dan unduhan PDF menampilkan identitas historis, penjualan, angkut, hak masing-masing, cicilan, kasbon, uang bersih, pencairan, status, dan tanda tangan. Nilai perhitungan tersimpan pada slip dan tidak dibaca ulang dari harga/nama master terbaru. Nota dapat dibuka melalui endpoint yang memeriksa akses, bukan URL file publik.
15. PDF langsung tersedia untuk slip maupun seluruh laporan sesuai filter. Ekspor Excel adalah file `.xlsx` asli, berisi angka numerik, total aktif, dan filter yang sama. Kolom teks ditulis eksplisit sebagai teks agar nama yang diawali `=` tidak menjadi formula. Ekspor dibatasi maksimum 5.000 slip per rentang/filter untuk membatasi pemakaian sumber daya.

### Struktur dan transisi tahap ini

- Tabel baru: `worker_share_slips`, `worker_share_payments`. Pembayaran utang memperoleh relasi nullable `worker_share_slip_id`; penjualan memperoleh token permintaan dan informasi lampiran nullable.
- Slip memuat versi rumus, identitas/nilai historis dan rincian potongan JSON. Satu slip aktif per penjualan dijamin oleh `active_sale_id` unik. Revisi baru mendapat nomor revisi berikutnya; slip dibatalkan tetap tersimpan.
- Pembayaran utang dari slip memakai metode `slip` dan tidak dapat dibatalkan melalui buku kasbon. Pembatalannya harus melalui slip agar nilai slip dan saldo utang tetap cocok.
- Pembatalan slip dilakukan dari slip paling akhir untuk pekerja tersebut. Semua pencairan aktif harus dibatalkan terlebih dahulu. Pembatalan slip mengembalikan potongan utang dan membuka penjualan untuk koreksi, tanpa menghapus dokumen lama.
- Penjualan dengan slip aktif tidak dapat diubah atau dibatalkan pengirimannya. Konfirmasi pengiriman tetap bisa dilakukan setelah transaksi terpadu disimpan; ongkos slip adalah ongkos yang disepakati, dan pengeluaran pengiriman dicatat ketika pengiriman dikonfirmasi. Penjualan dengan riwayat slip tidak dapat dihapus.
- Slip baru bertanggal sebelum slip aktif terakhir pekerja ditolak; koreksi mundur memerlukan pembatalan slip yang lebih baru terlebih dahulu. Slip pada tanggal sama tetap mempunyai urutan ID yang stabil.
- Transaksi melalui form lama masih `legacy_monthly` dan diberi keterangan agar pengguna memilih form terpadu untuk skema cicilan. Hasil skema baru dikeluarkan dari perhitungan/pencairan bulanan lama untuk mencegah pembayaran ganda.
- Menu baru mempunyai izin terpisah. Pekerja hanya dapat membaca slip sendiri; tidak dapat membuat, mencairkan, atau membatalkan meskipun payload izin dipalsukan. Lingkup pengawas mengikuti ID pengawas yang tersimpan pada slip. Pengguna dengan izin input terpadu tanpa izin laporan tetap dapat menyimpan dan mendapat konfirmasi, tetapi tidak memperoleh akses baca slip secara otomatis.

### Cara memakai dan mengoreksi

1. Siapkan pekerja, blok, penugasan dan pembeli. Catat siklus pupuk/kasbon pada ledger jika ada.
2. Buka Transaksi Panen Terpadu, isi data dan pilih Tampilkan Simulasi. Untuk penjualan sebagian, pilih panen tersedia; jangan membuat panen baru pada periode yang sama.
3. Periksa hasil simulasi, lalu Simpan & Proses. Ini menerbitkan slip final dan langsung mencatat potongan utang.
4. Catat pencairan di detail slip hanya setelah pekerja benar-benar menerima uang. Jika hak bersih nol, tidak ada pencairan tunai yang perlu dicatat dan slip selesai tanpa uang keluar.
5. Gunakan Laporan Bagi Hasil untuk menyaring, mencetak dan mengunduh PDF/Excel. Pembayaran pembeli tetap dicatat pada halaman penjualan.
6. Untuk koreksi: batalkan pencairan aktif, batalkan slip mulai yang paling akhir, koreksi penjualan/pengiriman bila perlu, lalu buka slip dibatalkan dan tampilkan simulasi revisi sebelum menerbitkan penggantinya. Seluruh dokumen dan alasan pembatalan tetap tersimpan.

### Dependensi dan verifikasi tahap ini

- Dengan persetujuan pengguna, dependensi ditambahkan: `dompdf/dompdf` 3.1.6 (`^3.1`) dan `phpoffice/phpspreadsheet` 5.12.0 (`^5.12`), beserta dependensi transitif yang diperlukan. Dependensi lama tidak dinaikkan versinya. Composer JSON/lock lolos validasi.
- PDF merender template HTML yang di-escape, tanpa akses sumber daya remote, eksekusi PHP, atau JavaScript. Cache font/temp berada pada storage aplikasi.
- Dua migrasi tambahan sudah diterapkan ke database lokal: `create_worker_share_slips_and_payments` dan `link_debt_payments_to_worker_share_slips`.
- Sebelum/sesudah migrasi tetap terdapat 1 panen, 1 penjualan dengan total Rp18.000.000, 5 transaksi kas dengan jumlah nominal Rp51.775.000, 0 utang/pembayaran utang, dan 0 pencairan lama. Tidak ada slip atau data contoh yang dibuat ke database pengguna.
- Sebanyak 142 tes (1.651 assertion) di luar tes contoh lama yang diketahui bermasalah lolos. Tes baru memeriksa potongan bulanan/tunggakan, prioritas pupuk atas kasbon, saldo kurang, simulasi kedaluwarsa, input ganda, pembatalan/revisi, perlindungan transaksi lama, arsip bulan lama, pencairan sebagian, foto nota, akses, PDF valid dan pembacaan `.xlsx` hasil unduhan. Pemeriksaan JavaScript memeriksa pilihan blok/sumber, simulasi kedaluwarsa dan penguncian tombol simpan.
- Satu tes contoh lama `DashboardSummaryTest::test_example` tetap memiliki konflik 200 versus redirect 302 yang sudah dijelaskan pada tahap sebelumnya; tidak diubah. Pengujian visual browser belum dilakukan.
- Audit Composer juga mencatat 7 advisori pada dependensi lama (`guzzlehttp/guzzle`: 1; `laravel/framework`: 6). Dependensi PDF/Excel yang dipasang tidak berada dalam daftar tersebut. Upgrade paket lama di luar scope revisi ini belum dilakukan.

Referensi implementasi utama: `app/WorkerShareAccounting.php`, `app/WorkerShareExporter.php`, `app/Http/Controllers/IntegratedHarvestController.php`, `app/Http/Controllers/WorkerShareSlipController.php`, dan model `WorkerShareSlip` / `WorkerSharePayment`.

## Status implementasi poin 16–22 (13 Desember 2026)

16–17. Dashboard memisahkan rekap `legacy_monthly` dari ringkasan slip berdasarkan bulan jual. Ringkasan slip memakai snapshot historis pekerja/bidang, hak pekerja/pemilik, potongan, pembayaran aktif, serta sisa pencairan; slip batal tidak masuk total aktif. Detail individu tetap tersedia pada halaman slip dan laporan.

18. Berbagi WhatsApp tersedia sebagai pesan siap kirim untuk slip dan konfirmasi pengangkut. Pengguna tetap meninjau dan menekan kirim sendiri; PDF tidak dilampirkan otomatis.

19. Halaman pengingat pupuk/cicilan/kasbon menghitung tenor dan saldo aktif dengan cakupan akses pengguna. Pengingat bersifat on-demand pada halaman dan badge; notifikasi terjadwal melalui email/WhatsApp belum dibuat.

20. Izin menu revisi terdaftar di pengaturan akses dan diuji terhadap aturan role serta lingkup pekerja/pengawas. Pekerja hanya membaca data miliknya; tindakan tulis mengikuti izin dan pembatasan role.

21. Tes terarah poin 18–22 lulus: 42 tes, 524 assertion untuk WhatsApp, pengingat, akses, laporan/analitik, dan persiapan rilis/backup. Ini belum menggantikan pemeriksaan visual browser atau uji pemulihan backup penuh. Persiapan paket kini memeriksa autoload, bootstrap, lockfile dan Vite manifest production, serta menolak marker Vite development.

22. Perintah persiapan ZIP rilis dan backup MySQL/lampiran tersedia dan diuji menggunakan penyimpanan/proses palsu. Deployment ke server produksi, migrasi produksi, pemulihan backup, dan verifikasi operasional belum dilakukan; diperlukan target dan proses deployment proyek.

`plantation:prepare-release` akan gagal pada workspace yang belum memiliki `public/build/manifest.json`; jalankan build produksi sebelum menyiapkan ZIP. Backup yang dibuat menyimpan dump database dan arsip lampiran privat di storage lokal, sehingga retensi dan penyalinan ke lokasi eksternal perlu ditangani pada lingkungan deployment.

### Rekap semua penjualan (permintaan PPT terpisah)

Halaman `Rekap Semua Penjualan` menggabungkan penjualan legacy dan transaksi terpadu tanpa membuat slip baru untuk transaksi lama. Filter pekerja, pencarian pekerja/tujuan/invoice, dan rentang tanggal diterapkan sama pada tabel, agregat, Excel, serta PDF. Urutan menggunakan waktu input terbaru dengan ID sebagai pemecah seri. Nilai angkut memakai tarif transaksi; status pengiriman dan pencatatan pengeluaran ditampilkan terpisah. Slip aktif membuka dokumen slip; penjualan tanpa slip membuka detail penjualan dan diberi label slip individual tidak tersedia. Tombol input baru membuka form terpadu. Akses rekap mengikuti izin baca penjualan dan cakupan pekerja/pengawas.

## Catatan analisis awal: ketidakjelasan dan usulan

Catatan berikut dipertahankan sebagai konteks. Untuk poin yang sudah diputuskan, ikuti bagian keputusan terbaru di atas.

### 1. Pupuk langsung dipotong atau dicicil

Slide 6 menyatakan:

`Bagian pekerja = bagian pemilik = 50% × (penjualan kotor − pupuk − angkut)`

Slide 19–24 meminta porsi pupuk pekerja sebesar 50% dicicil empat bulan dan dipotong dari slip. Menerapkan kedua cara sekaligus akan menyebabkan potongan pupuk ganda.

Usulan interpretasi jika skema cicilan dipilih:

`Uang diterima pekerja = 50% × (penjualan − angkut) − cicilan pupuk bulan berjalan − potongan kasbon`

`Cicilan pupuk per bulan = (50% × total pupuk dan pestisida) ÷ 4`

Porsi biaya pupuk pemilik tetap dicatat tersendiri. Bedakan hak bagi hasil, pengakuan biaya, utang, potongan, dan uang yang benar-benar dibayar. Rumus usulan ini belum disetujui klien.

### 2. Akhir tenor versus utang lunas

PPT meminta cicilan berhenti/lunas setelah bulan keempat jika tidak ada input pupuk baru. Jika tidak ada panen atau hasil tidak cukup untuk potongan, utang belum tentu terbayar.

Usulan: bedakan jadwal cicilan selesai dari saldo utang lunas. Jangan menghapus saldo hanya karena empat bulan berlalu tanpa kesepakatan eksplisit. Tentukan pula kapan bulan pertama dimulai dan bagaimana siklus pupuk baru yang bertumpuk diperlakukan.

### 3. Beberapa panen dalam satu bulan

Tentukan apakah cicilan dipotong dari slip pertama, dibagi antar-slip, atau dilunasi bertahap sampai kuota bulanan tercapai. Potongan bulanan tidak boleh terulang penuh pada setiap transaksi. Tentukan penanganan hasil kurang/negatif dan pembulatan.

### 4. Pekerja dan blok

Satu pekerja mungkin memiliki lebih dari satu blok. Otomatisasi blok harus mengikuti penugasan yang berlaku pada tanggal transaksi dan meminta pilihan bila ada beberapa blok. Pergantian penanggung jawab tidak boleh memindahkan riwayat transaksi lama.

### 5. Makna status pembayaran

Pisahkan status pembayaran pembeli, pencairan pekerja, dan pelunasan utang/cicilan. Tentukan apakah slip dibuat per penjualan, panen, atau periode serta bagaimana pencairan bulanan lama dipetakan.

### 6. WhatsApp

Tentukan apakah cukup membuka WhatsApp dengan pesan siap kirim atau perlu pengiriman otomatis melalui integrasi. Kebutuhan, biaya, dan implementasinya berbeda. Tidak ada integrasi otomatis yang telah disepakati.

### 7. Stok pupuk

PPT mengaitkan pengurangan stok dengan alur transaksi panen. Usulan: catat stok keluar mengikuti pemakaian/penyerahan pupuk sebenarnya, agar tidak berkurang lagi setiap panen. Tentukan satuan, jumlah, harga historis, dan aturan koreksi transaksi.

### 8. Tanggal dan harga

Bedakan tanggal panen, jual, pengiriman, pencatatan, dan pembayaran. Tentukan tanggal yang menjadi dasar laporan dan potongan cicilan. Harga acuan master boleh membantu pengisian, tetapi harga transaksi lama perlu tetap tersimpan saat harga master berubah.

## Arah implementasi yang disarankan

1. Sepakati aturan bisnis di atas dengan klien, terutama pupuk, cicilan, kasbon, status lunas, dan satuan slip.
2. Tambahkan struktur data pembeli/harga, pupuk dan pergerakan stok, kontak pengangkut, utang, jadwal cicilan, potongan, dan slip sesuai kesepakatan. Nama tabel dan desain final belum ditentukan.
3. Buat form transaksi terpadu dengan simulasi. Form terpadu tidak harus menggabungkan seluruh data ke satu tabel; pertahankan relasi yang berguna dan cegah pencatatan ganda.
4. Satukan sumber perhitungan agar simulasi, laporan, dashboard, slip, dan pencairan menghasilkan angka yang konsisten.
5. Bangun laporan kronologis dan slip dengan rincian perhitungan historis yang tersimpan; tentukan aturan pembatalan/koreksi transaksi yang sudah dibayar.
6. Tambahkan ekspor PDF/Excel, grafik analisis semua/per pekerja, dan alur WA sesuai kebutuhan yang disetujui.
7. Tentukan perlakuan transaksi lama sebelum migrasi. Jangan menghitung ulang sejarah memakai skema baru tanpa keputusan eksplisit.
8. Jalankan tes terarah pada perhitungan, potongan berulang, saldo, stok, pembulatan, akses, dan kompatibilitas data lama. Ikuti aturan proyek sebelum mengubah kode atau dependensi.

## Referensi kode untuk melanjutkan

- `routes/web.php`: menu, transaksi, invoice, pengiriman, pembayaran, dan pencairan.
- `app/Http/Controllers/MasterController.php`: master lahan, bidang, pekerja, pengawas, penugasan.
- `app/Http/Controllers/HarvestController.php`: pencatatan panen dan validasi periode.
- `app/Models/Harvest.php`: relasi panen dan jumlah yang tersedia untuk dijual.
- `app/Models/HarvestSale.php`: harga, total penjualan, tarif angkut, pembayaran pembeli.
- `app/Http/Controllers/HarvestSaleController.php`: transaksi penjualan, invoice, pencatatan biaya pengiriman.
- `app/Http/Controllers/OperatingExpenseController.php`: pengeluaran operasional dan lampiran.
- `app/Http/Controllers/DashboardController.php`: alokasi pupuk, perhitungan bagi hasil, konfirmasi pencairan.
- `app/Models/WorkerSharePayout.php`: pencairan bulanan dan snapshot.
- `resources/views/admin/worker-share-detail.blade.php`: tampilan rincian bagi hasil.
- `tests/Feature/DashboardStatisticsTest.php`, `WorkerSharePayoutTest.php`, `HarvestShippingExpenseTest.php`, `HarvestSaleTest.php`: pengujian terkait yang perlu diperiksa saat implementasi.
- `app/MonthlyWorkerShareReport.php` masih berupa kelas kosong saat analisis; jangan mengasumsikannya sudah menyediakan layanan laporan.

## Catatan kondisi workspace

Saat analisis terdapat perubahan pengguna pada `.env.example`, `config/app.php`, `resources/views/admin/layout.blade.php`, dan `resources/views/auth/login.blade.php`, serta file belum terlacak `public/afikaagro-mark.svg`, `public/login.css`, `public/login.js`, dan `vendor.zip`. Jangan menimpa atau mengembalikan perubahan tersebut. Periksa ulang status Git saat melanjutkan karena kondisi dapat berubah.

Direktori `.ai/rules` tidak ada saat analisis. Periksa ulang keberadaannya dan baca aturan yang berlaku sebelum implementasi.

## Cara merujuk panduan ini

Contoh permintaan berikutnya: "Lanjutkan revisi klien dengan mengacu pada PANDUAN_REVISI_KLIEN.md."

Saat melanjutkan, baca panduan ini, periksa kondisi proyek terbaru, dan pisahkan kebutuhan eksplisit PPT, rekomendasi analisis, serta keputusan baru pengguna. Jangan memperlakukan usulan yang masih terbuka sebagai aturan bisnis final.
