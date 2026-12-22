# File storage on Cloudflare R2

Every uploaded file is stored on Cloudflare R2, not on the Laravel server:
lesson videos and files, chat attachments (and video thumbnails), assignment files, student submissions, question images and exam answer images.

## How files are served

1. The client asks the API for a file link (for example `GET /lessons/{id}/assets/{asset}/signed-url`). The API checks enrollment, lesson locks, plan and ownership as before.
2. The API returns its own signed link (`/api/v1/media/...?signature=...`), valid for `LMS_SIGNED_URL_MINUTES`.
3. Opening that link checks the signature, then answers **302** to a presigned R2 link valid for `LMS_TEMPORARY_URL_MINUTES`.
4. The browser, video player or app downloads straight from R2. File bytes never pass through the Laravel server. R2 supports range requests, so video seeking works.

The bucket stays **private**. Nobody can open a file without going through the API.

All storage calls live in `App\Support\FileStorage` (`put`, `delete`, `serve`, `withLocalCopy`, `putLocalFile`).

## Setup

1. Cloudflare dashboard → R2 → create a bucket (for example `mujtahid-lms`). Leave public access off.
2. R2 → Manage API tokens → create a token with **Object Read & Write** on that bucket. Copy the Access Key ID and Secret Access Key.
3. Fill `.env`:

```env
LMS_UPLOAD_DISK=r2
R2_ACCOUNT_ID=your-cloudflare-account-id
R2_ACCESS_KEY_ID=...
R2_SECRET_ACCESS_KEY=...
R2_BUCKET=mujtahid-lms
```

4. Run `php artisan config:clear`.

### Bucket CORS (only for fetch/XHR)

`<video>`, `<img>` and download links work without CORS. If the frontend reads files with `fetch()` or XHR, add a CORS rule on the bucket:

```json
[{ "AllowedOrigins": ["https://app.example.com"], "AllowedMethods": ["GET", "HEAD"], "AllowedHeaders": ["*"], "MaxAgeSeconds": 3600 }]
```

## Settings

| Key | Default | Notes |
| --- | --- | --- |
| `LMS_UPLOAD_DISK` | `r2` | `local` stores in `storage/app/private`, for offline development only. Tests use `local`. |
| `LMS_TEMPORARY_URL_MINUTES` | `120` | Life of the presigned R2 link. Keep it at least as long as a video. |
| `R2_ACCOUNT_ID` | | Builds the endpoint `https://<id>.r2.cloudflarestorage.com`. |
| `R2_ENDPOINT` | | Optional, overrides the endpoint (for example an EU jurisdiction endpoint). |
| `R2_REGION` | `auto` | |
| `R2_USE_PATH_STYLE_ENDPOINT` | `true` | |

## Notes

- Chat video thumbnails: the queue job downloads a temporary copy, runs `ffprobe`/`ffmpeg`, and uploads the thumbnail to R2. The queue worker needs `ffmpeg` installed.
- Files already uploaded to the local disk before this change are not moved to R2 automatically.
