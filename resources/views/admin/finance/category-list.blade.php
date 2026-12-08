<section class="panel"><div class="table-responsive">
    <table id="categories-table" class="table table-striped table-hover w-100">
        <thead><tr><th>Nama Kategori</th><th>Jenis</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>@foreach($categories as $category)
            <tr><td>{{ $category->name }}</td><td><span class="badge {{ $category->type === 'income' ? 'badge-success' : 'badge-danger' }}">{{ $category->typeLabel() }}</span></td><td>{{ $category->active ? 'Aktif' : 'Nonaktif' }}</td>
                <td><div class="actions">
                    @can('menu-access', ['finance_categories', 'update'])<button type="button" class="btn btn-sm btn-outline-primary" data-toggle="modal" data-target="#finance-modal" data-url="{{ route('finance.categories.edit', $category) }}">Edit</button>@endcan
                    @can('menu-access', ['finance_categories', 'delete'])<button type="button" class="btn btn-sm btn-outline-danger" data-finance-delete="{{ route('finance.categories.destroy', $category) }}" data-name="{{ $category->name }}">Hapus</button>@endcan
                </div></td>
            </tr>
        @endforeach</tbody>
    </table>
</div></section>
