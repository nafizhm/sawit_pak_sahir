        <div><label for="name">Nama</label><input id="name" name="name" value="{{ old('name', $account->name) }}" maxlength="255" required></div>
        <div><label for="username">Username</label><input id="username" name="username" value="{{ old('username', $account->username) }}" maxlength="100" autocomplete="off" pattern="[a-zA-Z0-9._-]+" required><small class="muted">Huruf, angka, titik, garis bawah, atau tanda minus.</small></div>
        <div><label for="user_type">Jenis Pengguna</label><select id="user_type" name="user_type" required>@foreach(config('access.types') as $key => $label)<option value="{{ $key }}" @selected(old('user_type', $account->user_type ?? 'admin') === $key)>{{ $label }}</option>@endforeach</select></div>
        <div><label for="active">Status Akun</label><select id="active" name="active" required><option value="1" @selected((string) old('active', (int) ($account->active ?? true)) === '1')>Aktif</option><option value="0" @selected((string) old('active', (int) ($account->active ?? true)) === '0')>Nonaktif</option></select></div>
        <div class="full" id="worker-account-field">
            <label for="worker_id">Data Pekerja <span class="muted">(wajib untuk jenis Pekerja)</span></label>
            <select id="worker_id" name="worker_id"><option value="">Pilih pekerja</option>@foreach($workers as $worker)<option value="{{ $worker->id }}" @selected((string) old('worker_id', $account->worker_id) === (string) $worker->id)>{{ $worker->name }} / {{ $worker->phone }}{{ $worker->active ? '' : ' (Nonaktif)' }}</option>@endforeach</select>
            <small class="muted">Satu data pekerja hanya dapat dihubungkan dengan satu akun login. Kelola data pekerja melalui Master Data &rarr; Pekerja.</small>
        </div>
        <div class="full" id="supervisor-account-field">
            <label for="supervisor_id">Data Pengawas <span class="muted">(wajib untuk jenis Pengawas)</span></label>
            <select id="supervisor_id" name="supervisor_id"><option value="">Pilih pengawas</option>@foreach($supervisors as $supervisor)<option value="{{ $supervisor->id }}" @selected((string) old('supervisor_id', $account->supervisor_id) === (string) $supervisor->id)>{{ $supervisor->name }}{{ $supervisor->active ? '' : ' (Nonaktif)' }}</option>@endforeach</select>
            <small class="muted">Hubungkan akun agar pengawas hanya melihat panen pada penugasannya sendiri.</small>
        </div>
        <div class="full"><label for="email">Email <span class="muted">(opsional)</span></label><input type="email" id="email" name="email" maxlength="255" value="{{ old('email', $account->email) }}"></div>
        <div><label for="password">Kata Sandi</label><input id="password" name="password" type="password" minlength="8" maxlength="255" autocomplete="new-password" @required(!$account->exists)><small class="muted">Minimal 8 karakter.{{ $account->exists ? ' Kosongkan jika tidak diganti.' : '' }}</small></div>
        <div><label for="password_confirmation">Konfirmasi Kata Sandi</label><input id="password_confirmation" name="password_confirmation" type="password" minlength="8" maxlength="255" autocomplete="new-password" @required(!$account->exists)></div>
        <div class="full"><p class="muted">Jenis akun tidak otomatis memberikan izin menu. Atur izin melalui Pengaturan &rarr; Hak Akses. Akun baru mendapat izin melihat Dasbor Analisa Kebun.</p></div>
