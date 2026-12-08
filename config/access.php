<?php

return [
    'types' => ['admin' => 'Admin', 'pengawas' => 'Pengawas', 'pekerja' => 'Pekerja'],
    'actions' => ['create' => 'Tambah', 'read' => 'Lihat', 'update' => 'Ubah', 'delete' => 'Hapus'],
    'menus' => [
        'dashboard' => ['label' => 'Dashboard', 'actions' => ['read']],
        'harvests' => ['label' => 'Manajemen Panen', 'actions' => ['create', 'read', 'update', 'delete']],
        'harvest_sales' => ['label' => 'Penjualan Hasil Panen', 'actions' => ['create', 'read', 'update', 'delete']],
        'sale_payments' => ['label' => 'Pembayaran Penjualan / Termin', 'actions' => ['create', 'read', 'update', 'delete']],
        'operating_expenses' => ['label' => 'Biaya Operasional', 'actions' => ['create', 'read', 'update', 'delete']],
        'finance_transactions' => ['label' => 'Keuangan / Transaksi', 'actions' => ['create', 'read', 'update', 'delete']],
        'finance_categories' => ['label' => 'Keuangan / Kategori Transaksi', 'actions' => ['create', 'read', 'update', 'delete']],
        'master_lahan' => ['label' => 'Master Data / Lahan', 'actions' => ['create', 'read', 'update', 'delete']],
        'master_bidang' => ['label' => 'Master Data / Bidang', 'actions' => ['create', 'read', 'update', 'delete']],
        'master_pekerja' => ['label' => 'Master Data / Pekerja', 'actions' => ['create', 'read', 'update', 'delete']],
        'master_pengawas' => ['label' => 'Master Data / Pengawas', 'actions' => ['create', 'read', 'update', 'delete']],
        'master_penugasan' => ['label' => 'Master Data / Penugasan Pekerja', 'actions' => ['create', 'read', 'update', 'delete']],
        'settings_users' => ['label' => 'Pengaturan / Pengaturan Pengguna', 'actions' => ['create', 'read', 'update', 'delete']],
        'settings_access' => ['label' => 'Pengaturan / Hak Akses', 'actions' => ['read', 'update']],
    ],
];
