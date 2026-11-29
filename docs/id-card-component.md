# ID Card Component

The ID card component provides a rounded, responsive preview for a generated identity-card image. It supports portrait and landscape layouts and renders a Generate action when no image URL is supplied, or a Download action when an image URL is available.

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
| `image-url` | `null` | URL of the generated ID card image. |
| `orientation` | `portrait` | `portrait` or `landscape`. |
| `title` | `Identity Card` | Card heading. |
| `empty-message` | Default instruction | Message shown when no image is available. |
| `download-label` | `Download ID Card` | Download button text. |
| `generate-label` | `Generate ID Card` | Generate button text. |
| `download-filename` | `id-card` | Filename hint exposed on the download button. |

Additional HTML attributes are applied to the outer component element.

## JavaScript integration contract

The component intentionally does not attach event listeners or execute actions. Buttons expose stable data attributes for the host application's JavaScript:

- `data-rai-id-card` identifies the component root.
- `data-rai-id-card-action="generate"` identifies the Generate button.
- `data-rai-id-card-action="download"` identifies the Download button.
- Download buttons also expose `data-image-url` and `data-filename`.

A future host-side helper can bind these buttons to `onGenerate()` and `onDownload()` callbacks without changing the Blade component API.

## Styling

The component stylesheet is imported by `resources/css/admin-ui.css` and is included in the package's existing `admin-ui-assets` publishing flow. Host applications that already import `vendor/admin-ui/admin-ui.css` receive the styles after refreshing package assets and rebuilding Vite.
