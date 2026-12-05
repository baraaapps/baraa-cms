{{-- Shared menu form fields. Receives $menu (Menu|null). --}}
@php
    $items = old('items', $menu?->items ?? [['label' => '', 'url' => '', 'sort' => 1]]);
@endphp

@if($errors->any())
    <div class="alert alert-danger">
        <ul>
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="field">
    <label for="menu-name">اسم القائمة</label>
    <input id="menu-name" type="text" name="name" value="{{ old('name', $menu?->name) }}" required maxlength="255">
</div>

<h3>عناصر القائمة</h3>
<p class="form-note">أضف عنصراً في كل صف: التسمية والرابط والترتيب.</p>

<div id="menu-items">
    @foreach($items as $i => $item)
        <div class="menu-item-row">
            <input type="text" name="items[{{ $i }}][label]" value="{{ $item['label'] ?? '' }}" placeholder="التسمية" maxlength="255">
            <input type="text" name="items[{{ $i }}][url]" value="{{ $item['url'] ?? '' }}" placeholder="الرابط (مثال: /blog)" maxlength="500" dir="ltr">
            <input type="number" name="items[{{ $i }}][sort]" value="{{ $item['sort'] ?? $i + 1 }}" placeholder="الترتيب" min="1" style="width:90px">
        </div>
    @endforeach
</div>

<button type="button" class="btn btn-outline" id="menu-add-item">+ إضافة عنصر</button>

<style>
    .menu-item-row { display: flex; gap: 10px; margin-bottom: 10px; }
    .menu-item-row input { flex: 1; border: 1.5px solid #e2e8f0; border-radius: 8px; padding: 8px 10px; font-family: inherit; }
</style>

<script>
(function () {
    var container = document.getElementById('menu-items');
    var addBtn = document.getElementById('menu-add-item');
    if (!container || !addBtn) return;
    addBtn.addEventListener('click', function () {
        var index = container.querySelectorAll('.menu-item-row').length;
        var row = document.createElement('div');
        row.className = 'menu-item-row';
        row.innerHTML =
            '<input type="text" name="items[' + index + '][label]" placeholder="التسمية" maxlength="255">' +
            '<input type="text" name="items[' + index + '][url]" placeholder="الرابط (مثال: /blog)" maxlength="500" dir="ltr">' +
            '<input type="number" name="items[' + index + '][sort]" value="' + (index + 1) + '" min="1" style="width:90px">';
        container.appendChild(row);
    });
})();
</script>
