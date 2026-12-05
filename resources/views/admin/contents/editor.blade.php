{{--
    Block editor partial (Worker 2).
    Included by the admin content create/edit views inside their <form>.
    Receives: $blocks (array of {"type": "...", "data": {...}}).
    On submit it POSTs the blocks as JSON in the hidden field `blocks_json`.
    Plain JS, no build step: public/js/block-editor.js
--}}
@php
    $editorBlocks = $blocks ?? [['type' => 'paragraph', 'data' => ['text' => '']]];
@endphp

<div class="block-editor" id="block-editor">
    <input type="hidden" name="blocks_json" id="blocks_json"
           value="{{ json_encode($editorBlocks, JSON_UNESCAPED_UNICODE) }}">

    {{-- Initial blocks for the JS editor (kept out of the input value to avoid quoting issues). --}}
    <script type="application/json" id="blocks-initial-data">{!! json_encode($editorBlocks, JSON_UNESCAPED_UNICODE) !!}</script>

    <div class="block-editor-toolbar">
        <label for="block-type-picker">إضافة كتلة:</label>
        <select id="block-type-picker">
            <option value="paragraph">فقرة</option>
            <option value="heading">عنوان</option>
            <option value="image">صورة</option>
            <option value="quote">اقتباس</option>
            <option value="list">قائمة</option>
            <option value="gallery">معرض صور</option>
            <option value="button">زر</option>
            <option value="divider">فاصل</option>
        </select>
        <button type="button" class="btn btn-sm" id="block-add-btn">+ إضافة كتلة</button>
    </div>

    <div class="block-editor-columns">
        <div class="block-editor-list" id="block-editor-list" aria-label="كتل المحتوى"></div>

        <div class="block-editor-preview">
            <h4>معاينة مباشرة</h4>
            <p class="preview-note">معاينة تقريبية داخل المتصفح — الشكل النهائي يظهر في صفحة الموقع.</p>
            <div class="block-preview-body" id="block-preview-body"></div>
        </div>
    </div>
</div>

<script src="{{ asset('js/block-editor.js') }}"></script>

<style>
    .block-editor-toolbar { display: flex; align-items: center; gap: 10px; margin-bottom: 16px; flex-wrap: wrap; }
    .block-editor-toolbar select { padding: 8px 10px; border: 1.5px solid #e2e8f0; border-radius: 8px; font-family: inherit; }
    .block-editor-columns { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; align-items: start; }
    .block-editor-list { display: flex; flex-direction: column; gap: 12px; }
    .block-item { border: 1.5px solid #e2e8f0; border-radius: 12px; padding: 12px; background: #fff; }
    .block-item-head { display: flex; align-items: center; gap: 8px; margin-bottom: 10px; }
    .block-item-head .block-type-label { font-weight: 700; color: #0f2a43; }
    .block-item-head .block-actions { margin-inline-start: auto; display: flex; gap: 4px; }
    .block-item-head .block-actions button { border: 1px solid #e2e8f0; background: #f8fafc; border-radius: 6px; padding: 4px 9px; cursor: pointer; font-family: inherit; }
    .block-item-head .block-actions button:hover { background: #e2e8f0; }
    .block-item-head .block-actions button.danger:hover { background: #fee2e2; border-color: #fca5a5; }
    .block-item input[type="text"], .block-item input[type="url"], .block-item input[type="number"], .block-item textarea, .block-item select { width: 100%; border: 1.5px solid #e2e8f0; border-radius: 8px; padding: 8px 10px; font-family: inherit; margin-bottom: 8px; }
    .block-item textarea { min-height: 70px; resize: vertical; }
    .block-item label { display: block; font-size: 13px; font-weight: 700; color: #475569; margin-bottom: 4px; }
    .block-item .list-items textarea { min-height: 90px; }
    .block-editor-preview { border: 1.5px solid #e2e8f0; border-radius: 12px; padding: 16px; background: #f8fafc; position: sticky; top: 16px; }
    .block-editor-preview h4 { margin: 0 0 4px; color: #0f2a43; }
    .preview-note { font-size: 12px; color: #64748b; margin: 0 0 12px; }
    .block-preview-body { background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px; min-height: 120px; }
    .block-preview-body .cms-divider { border: none; border-top: 2px solid #e2e8f0; margin: 18px 0; }
    .block-preview-body .cms-quote { border-inline-start: 4px solid #14b8a6; background: rgba(20,184,166,.07); margin: 14px 0; padding: 12px 16px; border-radius: 8px; }
    .block-preview-body .cms-button { display: inline-block; background: #14b8a6; color: #fff; padding: 10px 24px; border-radius: 10px; font-weight: 700; text-decoration: none; }
    .block-preview-body .cms-image-placeholder { background: linear-gradient(135deg, #0f2a43, #14b8a6); color: #fff; border-radius: 10px; padding: 40px 16px; text-align: center; font-weight: 700; }
    @media (max-width: 900px) { .block-editor-columns { grid-template-columns: 1fr; } }
</style>
