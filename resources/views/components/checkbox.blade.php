@props(['name', 'checked' => true, 'span' => true])
<div @if($span) class="col-penuh" @endif>
    <label style="display: flex; align-items: center; gap: 11px; padding: 12px 14px; border: 1px solid #EEECE4; border-radius: 10px; cursor: pointer; font-size: 13.5px; color: #0E1F33;">
        <input type="hidden" name="{{ $name }}" value="0">
        <input type="checkbox" name="{{ $name }}" value="1" @if(old($name, $checked ? '1' : '0') === '1') checked @endif
               style="width: 17px; height: 17px; accent-color: #1A4F8A; flex: none;">
        <span>{{ $slot }}</span>
    </label>
</div>
