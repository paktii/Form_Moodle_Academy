@if($useRadio ?? false)
<fieldset class="radio-fieldset project-type-fieldset @if($fullWidth ?? false) col-span-full @endif">
    <legend>รูปแบบรายการ <span class="required-indicator" aria-hidden="true">*</span></legend>
    <div class="radio-options">
        <label><input type="radio" name="item_mode" value="SINGLE" @checked($value('item_mode') === 'SINGLE') required>1 รายการ - กรอกข้อมูลในแบบฟอร์ม</label>
        <label><input type="radio" name="item_mode" value="BATCH" @checked($value('item_mode') === 'BATCH') required>มากกว่า 1 รายการ - อัปโหลดไฟล์</label>
    </div>
    @error('item_mode')<span class="field-error">{{ $message }}</span>@enderror
</fieldset>
@else
<label class="form-label @if($fullWidth ?? false) form-label--wide col-span-full @endif" for="item_mode">รูปแบบรายการ <span class="required-indicator" aria-hidden="true">*</span>
    <select id="item_mode" name="item_mode" class="form-field @error('item_mode') form-field--error @enderror" required>
        <option value="SINGLE" @selected($value('item_mode', 'SINGLE') === 'SINGLE')>1 รายการ - กรอกข้อมูลในแบบฟอร์ม</option>
        <option value="BATCH" @selected($value('item_mode') === 'BATCH')>มากกว่า 1 รายการ - อัปโหลดไฟล์</option>
    </select>
    @error('item_mode')<span class="field-error">{{ $message }}</span>@enderror
</label>
@endif
@if($showItemCount ?? true)
<x-portal-field name="item_count" label="จำนวนรายการ" type="number" :value="$value('item_count', 1)" :required="true" min="1" />
@endif
