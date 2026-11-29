@props([
    'imageUrl' => null,
    'orientation' => 'portrait',
    'title' => 'Identity Card',
    'emptyMessage' => 'ID card is not generated. Kindly Generate ID Card and then download.',
    'downloadLabel' => 'Download ID Card',
    'generateLabel' => 'Generate ID Card',
    'downloadFilename' => 'id-card',
])

@php
    if (! in_array($orientation, ['portrait', 'landscape'], true)) {
        throw new \InvalidArgumentException('ID card orientation must be portrait or landscape.');
    }

    $hasImage = filled($imageUrl);
    $resolvedImageUrl = $hasImage ? asset($imageUrl) : null;
@endphp

<section
    {{ $attributes->class(['rai-id-card']) }}
    data-rai-id-card
    data-orientation="{{ $orientation }}"
    data-state="{{ $hasImage ? 'generated' : 'empty' }}"
    data-download-filename="{{ $downloadFilename }}"
    data-download-label="{{ $downloadLabel }}"
>
    <div class="rai-id-card__header">
        <h3 class="rai-id-card__title">{{ $title }}</h3>

        <span class="rai-id-card__status {{ $hasImage ? 'rai-id-card__status--generated' : 'rai-id-card__status--empty' }}">
            <span class="rai-id-card__status-dot" aria-hidden="true"></span>
            {{ $hasImage ? 'Generated' : 'Not Generated' }}
        </span>
    </div>

    <div class="rai-id-card__preview">
        @if ($hasImage)
            <img
                class="rai-id-card__image"
                src="{{ $resolvedImageUrl }}"
                alt="{{ $title }} preview"
                loading="lazy"
                data-rai-id-card-image
            >
        @else
            <div class="rai-id-card__empty" role="status">
                <span class="rai-id-card__empty-icon" aria-hidden="true">
                    <svg viewBox="0 0 48 48" fill="none">
                        <rect x="5.5" y="9.5" width="37" height="29" rx="4.5" stroke="currentColor" stroke-width="2.2"/>
                        <circle cx="17" cy="21" r="4" stroke="currentColor" stroke-width="2.2"/>
                        <path d="M10.5 32c1.3-3.2 3.5-4.8 6.5-4.8s5.2 1.6 6.5 4.8M28 19h9M28 25h9M28 31h5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                    </svg>
                </span>

                <h4 class="rai-id-card__empty-title">ID Card Not Generated</h4>
                <p class="rai-id-card__empty-message">{{ $emptyMessage }}</p>
            </div>
        @endif
    </div>

    <div class="rai-id-card__actions">
        @if ($hasImage)
            <button
                type="button"
                class="rai-id-card__button"
                data-rai-id-card-action="download"
                data-image-url="{{ $resolvedImageUrl }}"
                data-filename="{{ $downloadFilename }}"
            >
                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="M10 2.75v9m0 0 3.5-3.5M10 11.75l-3.5-3.5M3.5 13v3A1.5 1.5 0 0 0 5 17.5h10a1.5 1.5 0 0 0 1.5-1.5v-3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                {{ $downloadLabel }}
            </button>
        @else
            <button
                type="button"
                class="rai-id-card__button"
                data-rai-id-card-action="generate"
            >
                <svg viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                </svg>
                {{ $generateLabel }}
            </button>
        @endif
    </div>
</section>
