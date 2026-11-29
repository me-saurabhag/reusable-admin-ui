# ID Card Component

The ID card component provides a rounded, responsive preview for a generated identity-card image. Pass a public storage path such as `/storage/idCard/image.png`; the component resolves it with Laravel's `asset()` helper. It supports portrait and landscape layouts and renders a Generate action when no image path is supplied, or a Download action when an image path is available.

The component is presentation-only. It does not generate, fetch, or download files itself. The host application handles button actions in its page JavaScript.

## Portrait card

```blade
<x-admin-ui::id-card
    orientation="portrait"
    :image-url="$idCardUrl"
    download-filename="journalist-id-card.png"
/>
```

## Landscape card

```blade
<x-admin-ui::id-card
    orientation="landscape"
    :image-url="$idCardUrl"
/>
```

## Not generated yet

Omit `image-url` or pass `null`. The component displays the empty-state message and Generate button.

```blade
<x-admin-ui::id-card
    orientation="portrait"
    empty-message="ID card is not generated. Kindly Generate ID Card and then download."
    generate-label="Generate ID Card"
/>
```

## Properties

| Property | Default | Description |
| --- | --- | --- |
| `image-url` | `null` | Public path or URL of the generated ID card image. Example: `/storage/idCard/image.png`. |
| `orientation` | `portrait` | `portrait` or `landscape`. |
| `title` | `Identity Card` | Card heading. |
| `empty-message` | Default instruction | Message shown when no image is available. |
| `download-label` | `Download ID Card` | Download button text. |
| `generate-label` | `Generate ID Card` | Generate button text. |
| `download-filename` | `id-card` | Filename hint exposed on the download button. |

Additional HTML attributes are applied to the outer component element.

## JavaScript integration contract

The component intentionally does not attach event listeners or execute actions. The image preview and download button both receive the Laravel-resolved asset URL. Buttons expose stable data attributes for the host application's JavaScript:

- `data-rai-id-card` identifies the component root.
- `data-rai-id-card-action="generate"` identifies the Generate button.
- `data-rai-id-card-action="download"` identifies the Download button.
- Download buttons also expose `data-image-url` and `data-filename`.

Use the package helper from the Host page JavaScript. The helper is published to `resources/js/vendor/admin-ui/components/IdCard.js` by `php artisan admin-ui:install --force`. It binds actions using event delegation, so multiple cards can share one helper instance. The Host owns generation/API requests; the helper does not generate ID cards on its own.

```js
import IdCard from '../../vendor/admin-ui/components/IdCard.js';

const idCards = new IdCard({
    onGenerate: async (card, setImage) => {
        // Call your Host Laravel endpoint here and read its response.
        const response = await fetch('/admin/id-card/generate', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
            },
        });

        if (!response.ok) throw new Error('Unable to generate ID card.');

        const data = await response.json();
        setImage(data.image_path, 'user-id-card.png');
    },
    onDownload: (imageUrl, filename, card) => {
        // Optional custom download flow. If omitted, the helper
        // downloads the image automatically.
    },
});

// When the page is disposed:
// idCards.destroy();
```

The `setImage(imagePath, filename)` callback updates only the card whose Generate button was clicked. Pass a public path such as `/storage/idCard/image.png`; the helper resolves it against the current page URL. The optional filename controls the downloaded file name. The component's `download-label` and `download-filename` settings are preserved when the empty state changes to the generated state.

## Styling

The component stylesheet is imported by `resources/css/admin-ui.css` and is included in the package's existing `admin-ui-assets` publishing flow. Host applications that already import `vendor/admin-ui/admin-ui.css` receive the styles after refreshing package assets and rebuilding Vite.
