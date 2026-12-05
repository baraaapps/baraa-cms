{{--
    Shared content form (create + edit).
    Expects: $content (nullable), $types, $categories, $tags, $pages.
    The block editor (Worker 2) posts the blocks as JSON in `blocks_json`.
--}}
@php
    // Normalise: create views include this partial without $content.
    $content = $content ?? null;
    $isEdit = $content !== null;
    $typeSlug = old('type_slug', $content?->type?->slug);
    $customValues = old('custom_fields', $content?->customData() ?? []);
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

<div class="form-grid">
    <div class="form-main">
        <div class="field">
            <label for="title">العنوان *</label>
            <input type="text" name="title" id="title" value="{{ old('title', $content?->title) }}" required>
        </div>

        <div class="field">
            <label for="slug">الرابط (slug)</label>
            <input type="text" name="slug" id="slug" value="{{ old('slug', $content?->slug) }}" dir="ltr" placeholder="يُنشأ تلقائيًا من العنوان إن تُرك فارغًا">
        </div>

        <div class="field">
            <label for="excerpt">المقتطف</label>
            <textarea name="excerpt" id="excerpt" rows="2">{{ old('excerpt', $content?->excerpt) }}</textarea>
        </div>

        <div class="field">
            <label>كتل المحتوى</label>
            @include('admin.contents.editor', ['blocks' => old('blocks', $content?->blocksArray() ?? [])])
        </div>

        <div class="field">
            <label for="meta_title">عنوان SEO</label>
            <input type="text" name="meta_title" id="meta_title" value="{{ old('meta_title', $content?->meta_title) }}">
        </div>

        <div class="field">
            <label for="meta_description">وصف SEO</label>
            <textarea name="meta_description" id="meta_description" rows="2">{{ old('meta_description', $content?->meta_description) }}</textarea>
        </div>
    </div>

    <div class="form-side">
        @if(!$isEdit)
            <div class="field">
                <label for="content_type_id">نوع المحتوى *</label>
                <select name="content_type_id" id="content_type_id" required>
                    @foreach($types as $type)
                        <option value="{{ $type->id }}" @selected(old('content_type_id') == $type->id) data-type-slug="{{ $type->slug }}">{{ $type->name }}</option>
                    @endforeach
                </select>
            </div>
        @else
            <div class="field">
                <label>نوع المحتوى</label>
                <p><strong>{{ $content->type?->name }}</strong></p>
            </div>
        @endif

        <div class="field">
            <label for="status">الحالة</label>
            <select name="status" id="status">
                @foreach(\App\Models\Content::statusLabels() as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $content?->status ?? 'draft') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="parent_id">الصفحة الأب (للصفحات المتداخلة)</label>
            <select name="parent_id" id="parent_id">
                <option value="">— بدون أب —</option>
                @foreach($pages as $page)
                    <option value="{{ $page->id }}" @selected(old('parent_id', $content?->parent_id) == $page->id)>{{ $page->title }}</option>
                @endforeach
            </select>
        </div>

        <div class="field">
            <label for="featured_image_id">الصورة البارزة (معرّف الوسائط)</label>
            <input type="number" name="featured_image_id" id="featured_image_id" value="{{ old('featured_image_id', $content?->featured_image_id) }}" min="1">
        </div>

        <div class="field">
            <label for="sort_order">الترتيب</label>
            <input type="number" name="sort_order" id="sort_order" value="{{ old('sort_order', $content?->sort_order ?? 0) }}">
        </div>

        @foreach($types as $type)
            @if($type->fieldDefinitions())
                <div class="custom-fields" data-type-slug="{{ $type->slug }}" @if($typeSlug && $typeSlug !== $type->slug) style="display:none" @endif>
                    <h4>حقول «{{ $type->name }}» المخصصة</h4>
                    @foreach($type->fieldDefinitions() as $field)
                        <div class="field">
                            <label>{{ $field['label'] }} @if($field['required'] ?? false) * @endif</label>
                            @if(($field['type'] ?? 'text') === 'select')
                                <select name="custom_fields[{{ $field['key'] }}]">
                                    <option value="">— اختر —</option>
                                    @foreach($field['options'] ?? [] as $option)
                                        <option value="{{ $option }}" @selected(($customValues[$field['key']] ?? null) == $option)>{{ $option }}</option>
                                    @endforeach
                                </select>
                            @elseif(($field['type'] ?? 'text') === 'number')
                                <input type="number" name="custom_fields[{{ $field['key'] }}]" value="{{ $customValues[$field['key']] ?? '' }}">
                            @elseif(($field['type'] ?? 'text') === 'textarea')
                                <textarea name="custom_fields[{{ $field['key'] }}]" rows="3">{{ $customValues[$field['key']] ?? '' }}</textarea>
                            @else
                                <input type="text" name="custom_fields[{{ $field['key'] }}]" value="{{ $customValues[$field['key']] ?? '' }}">
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        @endforeach

        <div class="field">
            <label>التصنيفات</label>
            @foreach($categories as $category)
                <label class="check">
                    <input type="checkbox" name="categories[]" value="{{ $category->id }}"
                        @checked(in_array($category->id, old('categories', $content?->categories->pluck('id')->all() ?? [])))>
                    {{ $category->name }}
                </label>
            @endforeach
        </div>

        <div class="field">
            <label>الوسوم</label>
            @foreach($tags as $tag)
                <label class="check">
                    <input type="checkbox" name="tags[]" value="{{ $tag->id }}"
                        @checked(in_array($tag->id, old('tags', $content?->tags->pluck('id')->all() ?? [])))>
                    {{ $tag->name }}
                </label>
            @endforeach
        </div>

        @if($isEdit && auth()->user()->canPublish() && $content->status !== \App\Models\Content::STATUS_PUBLISHED)
            <div class="field">
                <label for="scheduled_at">جدولة النشر (تاريخ ووقت)</label>
                <input type="datetime-local" name="scheduled_at" id="scheduled_at" value="{{ old('scheduled_at', $content->scheduled_at?->format('Y-m-d\TH:i')) }}">
            </div>
        @endif
    </div>
</div>

<script>
document.getElementById('content_type_id')?.addEventListener('change', function (e) {
    var slug = e.target.selectedOptions[0]?.dataset.typeSlug;
    document.querySelectorAll('.custom-fields').forEach(function (el) {
        el.style.display = el.dataset.typeSlug === slug ? '' : 'none';
    });
});
</script>
