@php
    $isEdit = isset($user);
    $selectedRole = old('role', $isEdit ? $user->roles->first()?->name : '');
@endphp

<div class="row g-4">
    <div class="col-md-6">
        <x-ui.input name="name" label="Nama Lengkap" :value="$isEdit ? $user->name : null" required />
    </div>
    <div class="col-md-6">
        <x-ui.input name="employee_id" label="NIP / ID Karyawan" :value="$isEdit ? $user->employee_id : null"
            placeholder="Contoh: GDG-014" />
    </div>
    <div class="col-md-6">
        <x-ui.input name="email" label="Email" type="email" :value="$isEdit ? $user->email : null"
            placeholder="nama@e-inventory.local" required />
    </div>
    <div class="col-md-6">
        <x-ui.input name="phone_number" label="Nomor WhatsApp" :value="$isEdit ? $user->phone_number : null"
            placeholder="08xxxxxxxxxx" />
    </div>

    <div class="col-md-6">
        <label for="role" class="form-label">Role</label>
        <select name="role" id="role" class="form-select @error('role') is-invalid @enderror" required>
            <option value="">Pilih role</option>
            @foreach ($roles as $value => $label)
                <option value="{{ $value }}" @selected($selectedRole === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('role')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <label for="primary_division" class="form-label">Divisi Utama</label>
        <select name="primary_division" id="primary_division"
            class="form-select @error('primary_division') is-invalid @enderror" required>
            <option value="">Pilih divisi</option>
            @foreach ($divisions as $value => $label)
                <option value="{{ $value }}"
                    @selected(old('primary_division', $isEdit ? $user->primary_division?->value : '') === $value)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
        @error('primary_division')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-12">
        <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1"
                @checked(old('is_active', $isEdit ? $user->is_active : true))>
            <label class="form-check-label" for="is_active">Akun aktif (dapat login)</label>
        </div>
        <div class="form-text">
            Akun dapat login dengan email/password. Passkey bersifat opsional; buat link pendaftaran passkey dari menu aksi pengguna.
        </div>
    </div>

    <div class="col-12"><hr class="my-2"></div>

    <div class="col-md-6">
        <x-ui.input name="password" :label="$isEdit ? 'Password Baru (opsional)' : 'Password'" type="password"
            autocomplete="new-password" :required="! $isEdit"
            placeholder="Min. 10 karakter, huruf besar/kecil, angka & simbol" />
    </div>
    <div class="col-md-6">
        <x-ui.input name="password_confirmation" label="Konfirmasi Password" type="password"
            autocomplete="new-password" :required="! $isEdit" />
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mt-4">
    <button type="submit" class="btn btn-primary">
        <i class="ti ti-device-floppy me-1"></i> {{ $isEdit ? 'Simpan Perubahan' : 'Buat Pengguna' }}
    </button>
    <a href="{{ route('security.users.index') }}" class="btn btn-white border">Batal</a>
</div>
