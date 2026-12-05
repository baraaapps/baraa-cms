/**
 * Baraa CMS — Block editor (plain JS, no build step).
 *
 * Reads the initial blocks from #blocks-initial-data, renders an editable
 * list (add / edit inline / move up-down / delete), keeps the hidden
 * #blocks_json input in sync, and re-renders a client-side live preview
 * that mirrors BlockService output (preview-only; server rendering is
 * authoritative). All preview text is escaped.
 */
(function () {
    'use strict';

    var root = document.getElementById('block-editor');
    if (!root) return;

    var listEl = document.getElementById('block-editor-list');
    var previewEl = document.getElementById('block-preview-body');
    var hiddenInput = document.getElementById('blocks_json');
    var picker = document.getElementById('block-type-picker');
    var addBtn = document.getElementById('block-add-btn');
    var initialEl = document.getElementById('blocks-initial-data');

    var TYPE_LABELS = {
        paragraph: 'فقرة',
        heading: 'عنوان',
        image: 'صورة',
        quote: 'اقتباس',
        list: 'قائمة',
        gallery: 'معرض صور',
        button: 'زر',
        divider: 'فاصل'
    };

    var blocks = [];
    try {
        blocks = JSON.parse(initialEl ? initialEl.textContent : '[]') || [];
    } catch (e) {
        blocks = [];
    }
    if (!Array.isArray(blocks) || blocks.length === 0) {
        blocks = [{ type: 'paragraph', data: { text: '' } }];
    }

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function newBlock(type) {
        var data = {
            paragraph: { text: '' },
            heading: { text: '', level: 2 },
            image: { media_id: '' },
            quote: { text: '', cite: '' },
            list: { items: [''], ordered: false },
            gallery: { media_ids: '' },
            button: { text: '', url: '' },
            divider: {}
        };
        return { type: type, data: data[type] || {} };
    }

    function sync() {
        hiddenInput.value = JSON.stringify(blocks);
        renderPreview();
    }

    /* ---------------- Preview (client-side mirror of BlockService) ---------------- */
    function renderPreview() {
        var html = '';
        blocks.forEach(function (block) {
            var d = block.data || {};
            switch (block.type) {
                case 'paragraph':
                    html += '<p>' + escapeHtml(d.text || '') + '</p>';
                    break;
                case 'heading': {
                    var level = [2, 3, 4].indexOf(parseInt(d.level, 10)) !== -1 ? parseInt(d.level, 10) : 2;
                    html += '<h' + level + '>' + escapeHtml(d.text || '') + '</h' + level + '>';
                    break;
                }
                case 'image':
                    html += '<div class="cms-image-placeholder">صورة (معرّف الوسائط: ' + escapeHtml(d.media_id || '—') + ')</div>';
                    break;
                case 'quote':
                    html += '<blockquote class="cms-quote"><p>' + escapeHtml(d.text || '') + '</p>' +
                        (d.cite ? '<cite>— ' + escapeHtml(d.cite) + '</cite>' : '') + '</blockquote>';
                    break;
                case 'list': {
                    var tag = d.ordered ? 'ol' : 'ul';
                    html += '<' + tag + '>' + (d.items || []).map(function (item) {
                        return '<li>' + escapeHtml(item) + '</li>';
                    }).join('') + '</' + tag + '>';
                    break;
                }
                case 'gallery': {
                    var ids = String(d.media_ids || '').split(',').map(function (s) { return s.trim(); }).filter(Boolean);
                    html += '<div class="cms-image-placeholder">معرض صور (' + ids.length + ' صورة)</div>';
                    break;
                }
                case 'button':
                    html += '<p style="text-align:center"><a class="cms-button" href="' + escapeHtml(d.url || '#') + '">' + escapeHtml(d.text || 'زر') + '</a></p>';
                    break;
                case 'divider':
                    html += '<hr class="cms-divider">';
                    break;
            }
        });
        previewEl.innerHTML = html || '<p style="color:#94a3b8">لا توجد كتل بعد.</p>';
    }

    /* ---------------- Editor rows ---------------- */
    function field(label, inputHtml) {
        return '<label>' + escapeHtml(label) + '</label>' + inputHtml;
    }

    function textInput(value, dataKey, placeholder) {
        return '<input type="text" data-key="' + dataKey + '" value="' + escapeHtml(value || '') + '"' +
            (placeholder ? ' placeholder="' + escapeHtml(placeholder) + '"' : '') + '>';
    }

    function renderEditor() {
        listEl.innerHTML = '';
        blocks.forEach(function (block, index) {
            var d = block.data || {};
            var item = document.createElement('div');
            item.className = 'block-item';
            item.dataset.index = index;

            var head = '<div class="block-item-head">' +
                '<span class="block-type-label">' + escapeHtml(TYPE_LABELS[block.type] || block.type) + '</span>' +
                '<span class="block-actions">' +
                '<button type="button" data-action="up" title="نقل لأعلى" ' + (index === 0 ? 'disabled' : '') + '>↑</button>' +
                '<button type="button" data-action="down" title="نقل لأسفل" ' + (index === blocks.length - 1 ? 'disabled' : '') + '>↓</button>' +
                '<button type="button" data-action="delete" class="danger" title="حذف">✕</button>' +
                '</span></div>';

            var body = '';
            switch (block.type) {
                case 'paragraph':
                    body = field('النص', '<textarea data-key="text">' + escapeHtml(d.text || '') + '</textarea>');
                    break;
                case 'heading':
                    body = field('النص', textInput(d.text, 'text')) +
                        field('المستوى', '<select data-key="level">' +
                            [2, 3, 4].map(function (lvl) {
                                return '<option value="' + lvl + '"' + (parseInt(d.level, 10) === lvl ? ' selected' : '') + '>عنوان ' + lvl + '</option>';
                            }).join('') + '</select>');
                    break;
                case 'image':
                    body = field('معرّف الوسائط (media_id)', '<input type="number" min="1" data-key="media_id" value="' + escapeHtml(d.media_id || '') + '">') +
                        '<p style="font-size:12px;color:#64748b;margin:0">اختر الصورة من مكتبة الوسائط وأدخل معرّفها هنا.</p>';
                    break;
                case 'quote':
                    body = field('نص الاقتباس', '<textarea data-key="text">' + escapeHtml(d.text || '') + '</textarea>') +
                        field('المصدر (اختياري)', textInput(d.cite, 'cite'));
                    break;
                case 'list': {
                    var itemsText = (d.items || []).join('\n');
                    body = field('العناصر (عنصر في كل سطر)', '<textarea class="list-items" data-key="items">' + escapeHtml(itemsText) + '</textarea>') +
                        '<label><input type="checkbox" data-key="ordered"' + (d.ordered ? ' checked' : '') + '> قائمة مرقّمة</label>';
                    break;
                }
                case 'gallery':
                    body = field('معرّفات الوسائط (مفصولة بفواصل)', textInput(d.media_ids, 'media_ids', 'مثال: 1, 2, 3')) +
                        '<p style="font-size:12px;color:#64748b;margin:0">أدخل معرّفات الصور مفصولة بفاصلة.</p>';
                    break;
                case 'button':
                    body = field('نص الزر', textInput(d.text, 'text')) +
                        field('الرابط', '<input type="url" data-key="url" value="' + escapeHtml(d.url || '') + '" placeholder="https://…">');
                    break;
                case 'divider':
                    body = '<p style="font-size:13px;color:#64748b;margin:0">خط فاصل أفقي بين الكتل.</p>';
                    break;
            }

            item.innerHTML = head + body;
            listEl.appendChild(item);
        });
        sync();
    }

    /* ---------------- Events (delegated) ---------------- */
    function applyFieldChange(target) {
        var key = target.dataset.key;
        if (!key) return;
        var item = target.closest('.block-item');
        var index = parseInt(item.dataset.index, 10);
        var block = blocks[index];
        if (!block) return;

        if (key === 'items') {
            block.data.items = target.value.split('\n').map(function (s) { return s.trim(); }).filter(Boolean);
        } else if (key === 'ordered') {
            block.data.ordered = target.checked;
        } else if (key === 'level') {
            block.data.level = parseInt(target.value, 10);
        } else if (key === 'media_id') {
            block.data.media_id = target.value === '' ? '' : parseInt(target.value, 10);
        } else if (key === 'media_ids') {
            block.data.media_ids = target.value;
        } else {
            block.data[key] = target.value;
        }
        sync();
    }

    listEl.addEventListener('input', function (event) {
        applyFieldChange(event.target);
    });

    // Checkboxes/selects fire change rather than input in some browsers.
    listEl.addEventListener('change', function (event) {
        applyFieldChange(event.target);
    });

    listEl.addEventListener('click', function (event) {
        var btn = event.target.closest('button[data-action]');
        if (!btn) return;
        var item = btn.closest('.block-item');
        var index = parseInt(item.dataset.index, 10);
        var action = btn.dataset.action;

        if (action === 'delete') {
            blocks.splice(index, 1);
            if (blocks.length === 0) blocks.push(newBlock('paragraph'));
        } else if (action === 'up' && index > 0) {
            var tmp = blocks[index - 1];
            blocks[index - 1] = blocks[index];
            blocks[index] = tmp;
        } else if (action === 'down' && index < blocks.length - 1) {
            var tmp2 = blocks[index + 1];
            blocks[index + 1] = blocks[index];
            blocks[index] = tmp2;
        }
        renderEditor();
    });

    addBtn.addEventListener('click', function () {
        blocks.push(newBlock(picker.value));
        renderEditor();
        var last = listEl.querySelector('.block-item:last-child input, .block-item:last-child textarea');
        if (last) last.focus();
    });

    // Keep the hidden JSON in sync if the surrounding form is submitted
    // without an input event firing first (e.g. programmatic submit).
    var form = root.closest('form');
    if (form) {
        form.addEventListener('submit', function () {
            // Normalize gallery media_ids ("1, 2, 3" -> [1,2,3]) before submit.
            blocks.forEach(function (block) {
                if (block.type === 'gallery' && typeof block.data.media_ids === 'string') {
                    block.data.media_ids = block.data.media_ids.split(',')
                        .map(function (s) { return parseInt(s.trim(), 10); })
                        .filter(function (n) { return !isNaN(n) && n > 0; });
                }
            });
            sync();
        });
    }

    renderEditor();
})();
