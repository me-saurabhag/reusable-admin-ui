@props([
    'name',
    'label' => null,
    'id' => null,
    'value' => null,
    'height' => 400,
    'placeholder' => 'Write your content here...',
    'uploadUrl' => null,
    'csrfToken' => csrf_token(),
    'uploadField' => 'image',
    'maxFileSize' => 5242880,
    'required' => false,
    'help' => null,
    'error' => null,
    'toolbar' => null,
])

@php
    $id = $id ?: 'rai-rich-editor-' . \Illuminate\Support\Str::uuid();
    $validationError = $error ?? (isset($errors) ? ($errors->first($name) ?: null) : null);
    $editorHeight = max(150, (int) $height);
    $editorToolbar = $toolbar ?? [
        ['style', ['style']],
        ['font', ['bold', 'italic', 'underline', 'clear']],
        ['fontname', ['fontname']],
        ['fontsize', ['fontsize']],
        ['color', ['color']],
        ['para', ['ul', 'ol', 'paragraph']],
        ['table', ['table']],
        ['insert', ['link', 'picture', 'video']],
        ['view', ['fullscreen', 'codeview', 'help']],
    ];
@endphp

<div {{ $attributes->class(['rai-rich-editor-field']) }}>
    @if ($label)
        <label class="rai-field__label" for="{{ $id }}">
            {{ $label }} @if ($required)<span class="rai-field__required" aria-hidden="true">*</span>@endif
        </label>
    @endif

    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        class="rai-rich-editor"
        data-rai-rich-editor
        data-upload-url="{{ $uploadUrl }}"
        data-csrf-token="{{ $csrfToken }}"
        data-upload-field="{{ $uploadField }}"
        data-max-file-size="{{ (int) $maxFileSize }}"
        data-toolbar="{{ json_encode($editorToolbar, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) }}"
        data-editor-height="{{ $editorHeight }}"
        placeholder="{{ $placeholder }}"
        @required($required)
    >{{ old($name, $value) }}</textarea>

    @if ($help || $validationError)
        <div class="rai-field__description">
            @if ($help)<span class="rai-field__help">{{ $help }}</span>@endif
            @if ($validationError)<span class="rai-field__error" role="alert">{{ $validationError }}</span>@endif
        </div>
    @endif
</div>

@once
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/summernote@0.9.1/dist/summernote-bs5.min.css">
    <style>
        .rai-rich-editor-field .note-editor.note-frame {
            border: 1px solid var(--rai-border, #dce1e8);
            border-radius: 8px;
            overflow: hidden;
        }
        .rai-rich-editor-field .note-toolbar {
            background: var(--rai-surface, #f8f9fb);
            border-bottom: 1px solid var(--rai-border, #dce1e8);
        }
        .rai-rich-editor-field .note-editable { background: #fff; }
        .rai-rich-editor-field .note-statusbar { border-top-color: var(--rai-border, #dce1e8); }
        .rai-rich-editor-field .note-editor.is-invalid { border-color: var(--bs-form-invalid-border-color, #dc3545); }
    </style>

    <script>
        (function () {
            'use strict';

            const JQUERY_URL = 'https://cdn.jsdelivr.net/npm/jquery@3.7.1/dist/jquery.min.js';
            const SUMMERNOTE_URL = 'https://cdn.jsdelivr.net/npm/summernote@0.9.1/dist/summernote-bs5.min.js';
            let loadingPromise = null;

            function loadScript(src) {
                return new Promise((resolve, reject) => {
                    const existing = Array.from(document.scripts).find(script => script.src === src);
                    if (existing) {
                        if (existing.dataset.loaded === 'true') return resolve();
                        existing.addEventListener('load', resolve, { once: true });
                        existing.addEventListener('error', reject, { once: true });
                        return;
                    }
                    const script = document.createElement('script');
                    script.src = src;
                    script.async = true;
                    script.onload = () => { script.dataset.loaded = 'true'; resolve(); };
                    script.onerror = () => reject(new Error('Unable to load editor dependency: ' + src));
                    document.head.appendChild(script);
                });
            }

            function loadEditor() {
                if (window.jQuery && window.jQuery.fn && window.jQuery.fn.summernote) {
                    return Promise.resolve(window.jQuery);
                }
                if (!loadingPromise) {
                    loadingPromise = (async () => {
                        if (!window.jQuery) await loadScript(JQUERY_URL);
                        await loadScript(SUMMERNOTE_URL);
                        if (!window.jQuery || !window.jQuery.fn.summernote) {
                            throw new Error('Summernote could not be initialized.');
                        }
                        return window.jQuery;
                    })().catch(error => {
                        loadingPromise = null;
                        throw error;
                    });
                }
                return loadingPromise;
            }

            function showError(editor, message) {
                const field = editor.closest('.rai-rich-editor-field');
                if (!field) return;
                let feedback = field.querySelector('[data-rai-editor-error]');
                if (!feedback) {
                    feedback = document.createElement('div');
                    feedback.className = 'rai-field__error';
                    feedback.dataset.raiEditorError = 'true';
                    feedback.setAttribute('role', 'alert');
                    field.appendChild(feedback);
                }
                feedback.textContent = message;
            }

            function clearError(editor) {
                const feedback = editor.closest('.rai-rich-editor-field')?.querySelector('[data-rai-editor-error]');
                if (feedback) feedback.remove();
            }

            function uploadImage(editor, file) {
                const uploadUrl = editor.dataset.uploadUrl;
                if (!uploadUrl) {
                    showError(editor, 'Configure the upload-url property to enable image uploads.');
                    return;
                }
                const maxSize = Number(editor.dataset.maxFileSize || 5242880);
                if (file.size > maxSize) {
                    showError(editor, 'Image size must not exceed ' + (maxSize / 1048576).toFixed(1) + ' MB.');
                    return;
                }
                if (!file.type.startsWith('image/')) {
                    showError(editor, 'Please select a valid image file.');
                    return;
                }

                const formData = new FormData();
                formData.append(editor.dataset.uploadField || 'image', file);
                const csrf = editor.dataset.csrfToken;
                const button = editor.closest('.rai-rich-editor-field')?.querySelector('.note-btn[data-original-title="Picture"]');
                if (button) button.disabled = true;
                clearError(editor);

                fetch(uploadUrl, {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin',
                    headers: Object.assign({ 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        csrf ? { 'X-CSRF-TOKEN': csrf } : {})
                })
                .then(async response => {
                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        const message = payload.message || Object.values(payload.errors || {}).flat()[0] || 'Image upload failed.';
                        throw new Error(message);
                    }
                    const imageUrl = payload.url || payload.data?.url || payload.image_url;
                    if (!imageUrl) throw new Error('Upload response must contain an image URL in "url".');
                    window.jQuery(editor).summernote('insertImage', imageUrl);
                })
                .catch(error => showError(editor, error.message || 'Unable to upload image.'))
                .finally(() => { if (button) button.disabled = false; });
            }

            function initialize(editor, $) {
                if (editor.dataset.raiEditorReady === 'true') return;
                editor.dataset.raiEditorReady = 'true';
                const toolbar = JSON.parse(editor.dataset.toolbar || '[]');
                $(editor).summernote({
                    height: Number(editor.dataset.editorHeight || 400),
                    placeholder: editor.placeholder || '',
                    toolbar,
                    dialogsInBody: true,
                    callbacks: {
                        onImageUpload: function (files) {
                            Array.from(files || []).forEach(file => uploadImage(editor, file));
                        },
                        onChange: function () { clearError(editor); }
                    }
                });
            }

            function initializeAll() {
                const editors = Array.from(document.querySelectorAll('textarea[data-rai-rich-editor]'))
                    .filter(editor => editor.dataset.raiEditorReady !== 'true');
                if (!editors.length) return;
                loadEditor()
                    .then($ => editors.forEach(editor => initialize(editor, $)))
                    .catch(error => editors.forEach(editor => showError(editor, error.message || 'Rich text editor failed to load.')));
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initializeAll, { once: true });
            } else {
                initializeAll();
            }
        })();
    </script>
@endonce
