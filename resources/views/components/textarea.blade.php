@props(['label', 'name', 'value' => '', 'required' => false, 'span' => true, 'placeholder' => '', 'rows' => 3])
<div @if($span) class="col-penuh" @endif>
    <label class="lbl" for="f-{{ $name }}">{{ $label }} @if($required)<span class="wajib">*</span>@endif</label>
    <textarea id="f-{{ $name }}" name="{{ $name }}" rows="{{ $rows }}" placeholder="{{ $placeholder }}"
              class="fld @error($name) is-invalid @enderror">{{ old($name, $value) }}</textarea>
    @error($name)<p class="err">{{ $message }}</p>@enderror
</div>
