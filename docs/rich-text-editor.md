# Rich Text Editor (Summernote)

The package provides an opt-in Summernote Bootstrap 5 editor:

```blade
<x-admin-ui::rich-text-editor
    name="content"
    label="Article Content"
    :value="old('content', $article->content ?? '')"
    :upload-url="route('admin.articles.upload-image')"
    height="420"
    help="Write and format the article content."
/>
```

## Image upload contract

The Host Application owns the upload endpoint, authentication, authorization, validation, storage disk, and cleanup policy. The editor sends a multipart POST request using the field name `image` by default and includes the Laravel CSRF token.

Return JSON containing a publicly reachable image URL:

```json
{ "url": "https://example.com/storage/articles/photo.jpg" }
```

The component also accepts `data.url` or `image_url` for compatibility. It does not create routes or write files itself.

Example Host route/controller:

```php
Route::post('/admin/articles/upload-image', [ArticleController::class, 'uploadImage'])
    ->middleware(['web', 'auth'])
    ->name('admin.articles.upload-image');

public function uploadImage(Request $request)
{
    $request->validate([
        'image' => ['required', 'image', 'max:5120'],
    ]);

    $path = $request->file('image')->store('articles', 'public');

    return response()->json([
        'url' => asset('storage/' . $path),
        'path' => $path,
    ]);
}
```

Ensure `php artisan storage:link` has been run when using Laravel's public disk. Apply your own permission checks and consider removing unused uploaded images when an article is deleted or its content is replaced.

## Properties

| Property | Default | Description |
|---|---|---|
| `name` | required | Form field name |
| `label` | null | Field label |
| `id` | generated | Unique textarea ID |
| `value` | null | Initial HTML content |
| `height` | 400 | Editor height in pixels (minimum 150) |
| `placeholder` | Write your content here... | Empty editor hint |
| `upload-url` | null | Host image-upload endpoint |
| `upload-field` | image | Multipart file field name |
| `max-file-size` | 5242880 | Client-side max image size in bytes |
| `required` | false | Native required attribute |
| `help` | null | Helper text |
| `error` | validation bag | Validation message |
| `toolbar` | package toolbar | Summernote toolbar groups |

## Dependencies and loading

Summernote 0.9.1 and jQuery 3.7.1 are loaded from jsDelivr only when the first editor is present. The Bootstrap 5 Summernote build is used. If the Host already loads a compatible jQuery instance, the component reuses it. The editor assets are not added to the global Admin UI runtime.

Because the editor stores HTML, sanitize submitted content on the server before rendering it to users. Never trust editor HTML as safe input.
