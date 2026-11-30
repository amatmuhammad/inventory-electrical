@php
    use App\Enums\ToolStatusEnum;

    $tool = $tool ?? null;
@endphp

<div class="row g-4">
    <div class="col-lg-8">
        <div class="card card-lg">
            <div class="card-header border-bottom px-4 py-3">
                <h5 class="mb-0"><i class="ti ti-tools me-1"></i> Data Alat</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <x-ui.input name="tool_code" label="Kode Unik Alat" class="mono"
                            value="{{ $tool?->tool_code }}" placeholder="ELK-FLK-001" required />
                    </div>
                    <div class="col-md-6">
                        <x-ui.input name="tool_name" label="Nama Alat" value="{{ $tool?->tool_name }}"
                            placeholder="Tang Ampere Fluke 376" required />
                    </div>
                    <div class="col-md-6">
                        <x-ui.input name="brand_model" label="Merek / Tipe" value="{{ $tool?->brand_model }}" />
                    </div>
                    <div class="col-md-6">
                        <x-ui.input name="serial_number" label="Nomor Seri" class="mono" value="{{ $tool?->serial_number }}" />
                    </div>
                    <div class="col-md-6">
                        <x-ui.input name="category" label="Kategori" value="{{ $tool?->category }}"
                            placeholder="Alat Ukur" />
                    </div>
                    <div class="col-md-6">
                        <x-ui.input name="next_calibration_date" label="Jadwal Kalibrasi Berikutnya" type="date"
                            value="{{ $tool?->next_calibration_date?->format('Y-m-d') }}" />
                    </div>
                    <div class="col-md-6">
                        <x-ui.input name="total_stock" label="Total Stok" type="number" min="0"
                            value="{{ $tool?->total_stock ?? 1 }}" required />
                    </div>
                    <div class="col-md-6">
                        <label for="status" class="form-label">Status Operasional</label>
                        <select name="status" id="status" class="form-select @error('status') is-invalid @enderror" required>
                            @foreach (ToolStatusEnum::options() as $value => $label)
                                <option value="{{ $value }}" @selected(old('status', $tool?->status?->value ?? 'AVAILABLE') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="notes" class="form-label">Catatan</label>
                        <textarea name="notes" id="notes" rows="3" class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $tool?->notes) }}</textarea>
                        @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card card-lg mb-4">
            <div class="card-header border-bottom px-4 py-3">
                <h5 class="mb-0"><i class="ti ti-photo me-1"></i> Foto Alat</h5>
            </div>
            <div class="card-body">
                @if ($tool?->image_path)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($tool->image_path) }}" alt="{{ $tool->tool_name }}"
                        class="rounded-3 w-100 mb-3" style="aspect-ratio:4/3;object-fit:cover">
                @endif
                <input type="file" name="image" accept="image/*"
                    class="form-control @error('image') is-invalid @enderror">
                @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <div class="text-secondary small mt-2">JPG, PNG, atau WEBP maksimal 4 MB.</div>
            </div>
        </div>

        <div class="card card-lg">
            <div class="card-body">
                <div class="alert alert-info border-0 small mb-4">
                    <i class="ti ti-info-circle me-1"></i>
                    Total stok menjadi acuan ketersediaan. Stok tersedia dihitung otomatis dari unit yang sedang dipinjam.
                </div>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="ti ti-device-floppy me-1"></i> Simpan Alat
                </button>
                <a href="{{ $tool ? route('electrical.tools.show', $tool) : route('electrical.tools.index') }}"
                    class="btn btn-white border w-100 mt-2">Batal</a>
            </div>
        </div>
    </div>
</div>
