<x-app-layout>
    <x-slot name="header"><h1 class="ui-heading">{{ isset($revisionLog) ? 'Ubah catatan revisi' : 'Tambah catatan revisi' }}</h1></x-slot>
    <div class="admin-content-page admin-form-wrap">
        <x-ui.card><form method="POST" action="{{ isset($revisionLog) ? route('admin.revision-logs.update', $revisionLog) : route('admin.revision-logs.store') }}" class="admin-form-stack">
            @csrf @if(isset($revisionLog)) @method('PUT') @endif
            <div class="ui-field"><label class="ui-label" for="temuan">Temuan</label><textarea class="ui-textarea" id="temuan" name="temuan" rows="4" required>{{ old('temuan', $revisionLog->temuan ?? '') }}</textarea>@error('temuan')<p class="ui-error">{{ $message }}</p>@enderror</div>
            <x-ui.field name="sumber" label="Sumber" :value="$revisionLog->sumber ?? ''" placeholder="Contoh: hasil uji tampilan 360 px" />
            <div class="ui-field"><label class="ui-label" for="tindakan">Tindakan</label><textarea class="ui-textarea" id="tindakan" name="tindakan" rows="4">{{ old('tindakan', $revisionLog->tindakan ?? '') }}</textarea>@error('tindakan')<p class="ui-error">{{ $message }}</p>@enderror</div>
            <div class="ui-field"><label class="ui-label" for="status">Status</label><select class="ui-select" id="status" name="status"><option value="baru" @selected(old('status', $revisionLog->status ?? 'baru') === 'baru')>Baru</option><option value="dikerjakan" @selected(old('status', $revisionLog->status ?? '') === 'dikerjakan')>Dikerjakan</option><option value="selesai" @selected(old('status', $revisionLog->status ?? '') === 'selesai')>Selesai</option></select>@error('status')<p class="ui-error">{{ $message }}</p>@enderror</div>
            <x-ui.field name="tanggal" label="Tanggal" type="date" :value="isset($revisionLog) ? $revisionLog->tanggal?->format('Y-m-d') : now()->format('Y-m-d')" required />
            <div class="admin-form-actions"><x-ui.button type="submit">Simpan catatan</x-ui.button><x-ui.button variant="secondary" :href="route('admin.revision-logs.index')">Kembali</x-ui.button></div>
        </form></x-ui.card>
    </div>
</x-app-layout>
