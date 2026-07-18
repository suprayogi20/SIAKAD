@props(['label', 'name', 'type' => 'text', 'value' => '', 'required' => false, 'span' => false, 'placeholder' => ''])
<div @if($span) class="col-penuh" @endif>
    <label class="lbl" for="f-{{ $name }}">{{ $label }} @if($required)<span class="wajib">*</span>@endif</label>
    <input id="f-{{ $name }}" name="{{ $name }}" type="{{ $type }}" placeholder="{{ $placeholder }}"
           value="{{ old($name, $value) }}" @if($required) required @endif
           class="fld @error($name) is-invalid @enderror">
    @error($name)<p class="err">{{ $message }}</p>@enderror
</div>
