@if (session('sukses'))
    <div class="flash flash-sukses">
        <span class="ikon">✓</span>
        <span style="flex: 1;">{{ session('sukses') }}</span>
        <button type="button" onclick="this.parentElement.remove()" style="background: transparent; border: none; color: inherit; font-size: 18px; cursor: pointer; line-height: 1; opacity: .6;">×</button>
    </div>
@endif
@if (session('gagal'))
    <div class="flash flash-gagal">
        <span class="ikon">!</span>
        <span style="flex: 1;">{{ session('gagal') }}</span>
        <button type="button" onclick="this.parentElement.remove()" style="background: transparent; border: none; color: inherit; font-size: 18px; cursor: pointer; line-height: 1; opacity: .6;">×</button>
    </div>
@endif
@if ($errors->any() && ! old('_modal'))
    <div class="flash flash-gagal">
        <span class="ikon">!</span>
        <span style="flex: 1;">{{ $errors->first() }}</span>
    </div>
@endif
