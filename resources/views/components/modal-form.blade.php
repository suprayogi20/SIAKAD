@props(['id' => 'modal-form', 'title', 'subtitle' => '', 'action', 'lebar' => '600px'])
{{-- Modal form tambah/ubah. Tombol pembuka memakai data-form="#{{ $id }}";
     tombol Ubah menambah data-action + data-method=PUT + data-f-<field>. --}}
<div id="{{ $id }}" class="modal-backdrop @if($errors->any() && old('_modal') === $id) terbuka @endif">
    <div class="modal-card" style="max-width: {{ $lebar }};">
        <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; padding: 22px 24px 16px; border-bottom: 1px solid #EEECE4;">
            <div>
                <h3 data-judul style="font-size: 19px; font-weight: 600; letter-spacing: -.02em; margin: 0 0 4px;">{{ $title }}</h3>
                @if($subtitle)<p style="margin: 0; font-size: 13px; color: #5B6B7E;">{{ $subtitle }}</p>@endif
            </div>
            <button type="button" data-modal-close style="flex: none; width: 34px; height: 34px; border-radius: 8px; border: 1px solid #EEECE4; background: #fff; color: #5B6B7E; cursor: pointer; font-size: 17px;">×</button>
        </div>
        <form method="post" action="{{ old('_modal') === $id ? old('_action', $action) : $action }}" data-store-action="{{ $action }}">
            @csrf
            <input type="hidden" name="_method" value="{{ old('_modal') === $id ? old('_method', 'POST') : 'POST' }}">
            <input type="hidden" name="_action" value="{{ old('_modal') === $id ? old('_action', $action) : $action }}">
            <input type="hidden" name="_modal" value="{{ $id }}">
            <div class="modal-grid">
                {{ $slot }}
            </div>
            <div style="display: flex; align-items: center; justify-content: flex-end; gap: 10px; padding: 16px 24px; border-top: 1px solid #EEECE4;">
                <button type="button" data-modal-close class="btn-secondary">Batal</button>
                <button type="submit" class="btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
