<x-app-layout>
    <x-slot name="header"><h1 class="ui-heading">{{ isset($template) ? 'Ubah pesan umpan balik' : 'Tambah pesan umpan balik' }}</h1></x-slot>
    <div class="admin-content-page admin-form-wrap">
        <x-ui.alert type="info" title="Gunakan bahasa yang mendukung">Hindari kata yang merendahkan atau menghakimi. Pesan akan dibaca siswa saat mereka memperbaiki mind map.</x-ui.alert>
        @if (! isset($template) && empty($availableRules))
        <x-ui.empty-state title="Delapan aturan sudah memiliki pesan" description="Ubah atau hapus pesan yang tersedia sebelum menambahkan pesan baru."><x-ui.button variant="secondary" :href="route('admin.feedback-templates.index')">Kembali ke daftar</x-ui.button></x-ui.empty-state>
        @else
        <x-ui.card>
            <form method="POST" action="{{ isset($template) ? route('admin.feedback-templates.update', $template) : route('admin.feedback-templates.store') }}" class="admin-form-stack">
                @csrf @if (isset($template)) @method('PUT') @endif
                <div class="ui-field"><label class="ui-label" for="aturan_no">Nomor aturan</label><select class="ui-select" id="aturan_no" name="aturan_no" required @if(isset($template)) disabled @endif>@if(isset($template))<option value="{{ $template->aturan_no }}">Aturan {{ $template->aturan_no }}</option>@else @foreach($availableRules as $rule)<option value="{{ $rule }}" @selected(old('aturan_no') == $rule)>Aturan {{ $rule }}</option>@endforeach @endif</select>@if(isset($template))<input type="hidden" name="aturan_no" value="{{ $template->aturan_no }}">@endif @error('aturan_no')<p class="ui-error">{{ $message }}</p>@enderror</div>
                <div class="ui-field"><label class="ui-label" for="pesan">Isi pesan</label><textarea class="ui-textarea" id="pesan" name="pesan" rows="4" required maxlength="500">{{ old('pesan', $template->pesan ?? '') }}</textarea><p class="ui-help">Maksimal 500 karakter. Placeholder yang diperbolehkan dapat berupa {cabang}, {node}, dan {kata_kunci}.</p>@error('pesan')<p class="ui-error" role="alert">{{ $message }}</p>@enderror</div>
                <label class="admin-check"><input type="checkbox" name="aktif" value="1" @checked(old('aktif', $template->aktif ?? true))><span>Gunakan pesan ini</span></label>
                <div class="admin-form-actions"><x-ui.button type="submit">Simpan pesan</x-ui.button><x-ui.button variant="secondary" :href="route('admin.feedback-templates.index')">Kembali</x-ui.button></div>
            </form>
        </x-ui.card>
        @endif
    </div>
</x-app-layout>
