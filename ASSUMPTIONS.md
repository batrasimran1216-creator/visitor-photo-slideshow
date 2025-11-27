# Design Assumptions & Requirement Decisions

1. **Returning-Visitor Identification**: Uses an 8-character uppercase alphanumeric Visitor Code (`VST-XXXXXXXX`, excluding visually ambiguous characters `0, O, 1, I`) rather than email/passwords. This avoids collecting PII while allowing visitors to re-enable previous photos or revoke consent across devices.
2. **Photo Display Duration**: Defaults to `6` seconds per slide (configurable between `2` and `60` seconds in `.env` and live via `admin.php`).
3. **Consent & Removal Policy**: Explicit opt-in checkbox is enforced server-side before registration or upload. Withdrawing consent immediately sets `consent_given = 0`, marks all visitor photos `deleted` in SQLite, and unlinks the files from `public/uploads/`.
4. **Upload Limits & Formats**: Accepts `image/jpeg`, `image/png`, `image/webp`, and `image/gif` up to `5 MB` per file and `5` files per batch (`50x50` to `8000x8000` pixels).
5. **Concurrent Upload Handling**: SQLite runs in `WAL` (Write-Ahead Logging) mode with a `5000ms` busy timeout. Uploaded files are written to `.tmp_<hex>` and atomically renamed only after validation succeeds, ensuring partial writes never appear in the slideshow.
6. **Slideshow Ordering & Failure Handling**: Slides advance sequentially by `photos.id ASC`; when new photos arrive during a poll cycle, the display jumps smoothly to the first newly added photo on the next transition. Missing or broken files are filtered out server-side and skipped client-side via `Image.onerror`.
