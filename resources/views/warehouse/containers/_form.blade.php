@php
    use App\Enums\ContainerStatusEnum;

    $isEdit = isset($container);
    $arrivalValue = old('arrival_date', $isEdit ? $container->arrival_date?->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i'));
    $statusValue = old('status', $isEdit ? $container->status->value : ContainerStatusEnum::DRAFT->value);
@endphp

<div class="row g-4">
    <div class="col-md-6">
        <x-ui.input name="container_number" label="Nomor Kontainer" :value="$isEdit ? $container->container_number : null"
            placeholder="MSKU-908214-2" class="mono" required />
        <div class="ei-hint mt-1">Gunakan format standar ISO kontainer.</div>
    </div>
    <div class="col-md-6">
        <x-ui.input name="seal_number" label="Nomor Segel" :value="$isEdit ? $container->seal_number : null"
            placeholder="SL-882019" class="mono" />
    </div>

    <div class="col-md-6">
        <label for="arrival_date" class="form-label">Tanggal &amp; Jam Kedatangan</label>
        <input type="datetime-local" name="arrival_date" id="arrival_date" value="{{ $arrivalValue }}"
            class="form-control @error('arrival_date') is-invalid @enderror" required>
        @error('arrival_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-6">
        <label for="status" class="form-label">Status</label>
        <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
            @foreach (ContainerStatusEnum::options() as $value => $label)
                <option value="{{ $value }}" @selected($statusValue === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>

    <div class="col-md-6">
        <x-ui.input name="supplier_name" label="Nama Supplier" :value="$isEdit ? $container->supplier_name : null"
            placeholder="PT Sinergi Daya Nusantara" />
    </div>
    <div class="col-md-6">
        <x-ui.input name="delivery_note_number" label="Nomor Surat Jalan" :value="$isEdit ? $container->delivery_note_number : null"
            placeholder="SJ/2026/11/0012" class="mono" />
    </div>

    <div class="col-12">
        <label for="manifest" class="form-label">Dokumen Manifest (PDF / Gambar)</label>
        <input type="file" name="manifest" id="manifest" accept=".pdf,.jpg,.jpeg,.png,.webp"
            class="form-control @error('manifest') is-invalid @enderror">
        @error('manifest')<div class="invalid-feedback">{{ $message }}</div>@enderror
        <div class="ei-hint mt-1">Maksimal 10 MB. Format PDF, JPG, PNG, atau WEBP.</div>

        @if ($isEdit && $container->manifest_doc_path)
            <div class="d-flex align-items-center gap-2 mt-2">
                <a href="{{ route('warehouse.containers.manifest', $container) }}" class="btn btn-sm btn-white border">
                    <i class="ti ti-file-download me-1"></i> Unduh manifest saat ini
                </a>
                <span class="text-muted small">Unggah file baru untuk mengganti.</span>
            </div>
        @endif
    </div>

    <div class="col-12">
        <label for="notes" class="form-label">Catatan</label>
        <textarea name="notes" id="notes" rows="3" class="form-control @error('notes') is-invalid @enderror"
            placeholder="Kondisi kontainer, instruksi bongkar, atau catatan lain">{{ old('notes', $isEdit ? $container->notes : '') }}</textarea>
        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mt-4">
    <button type="submit" class="btn btn-primary">
        <i class="ti ti-device-floppy me-1"></i> {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Kontainer' }}
    </button>
    <a href="{{ $isEdit ? route('warehouse.containers.show', $container) : route('warehouse.containers.index') }}"
        class="btn btn-white border">Batal</a>
</div>
