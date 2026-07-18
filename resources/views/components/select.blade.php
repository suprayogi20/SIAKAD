@props(['label', 'name', 'required' => false, 'span' => false])
<div @if($span) class="col-penuh" @endif>
    <label class="lbl" for="f-{{ $name }}">{{ $label }} @if($required)<span class="wajib">*</span>@endif</label>
    <select id="f-{{ $name }}" name="{{ $name }}" @if($required) required @endif
            class="fld @error($name) is-invalid @enderror" style="cursor: pointer;">
        {{ $slot }}
    </select>
    @error($name)<p class="err">{{ $message }}</p>@enderror
</div>
