# AI-Assisted Development Log

1. **Prompt 1 — Architecture & Stack Selection**: Asked AI to design a beginner-explainable PHP + SQLite architecture avoiding heavy frameworks while supporting live TV updates. *Decision*: Selected `PDO_SQLITE` with WAL mode and a single `api.php` JSON endpoint polled every 3 seconds.
2. **Prompt 2 — Privacy-Conscious Visitor Identification**: Evaluated cookies vs. email login vs. short visitor codes. *Decision*: Adopted `VST-XXXXXXXX` random codes so visitors can switch from phone to laptop or withdraw consent without storing passwords or emails.
3. **Prompt 3 — Secure Upload Validation**: Prompted for server-side file validation against disguised executables. *Decision*: Combined `finfo(FILEINFO_MIME_TYPE)`, `getimagesize()`, SHA-256 deduplication, and `bin2hex(random_bytes(16))` filenames.
4. **Prompt 4 — AI Error Identified & Fixed (Multi-File `$_FILES` Structure)**:
   - *AI Mistake*: Initial upload handler assumed `$_FILES['photos']` was always an array of associative arrays (`foreach ($_FILES['photos'] as $file)`), which fails in PHP because PHP groups multi-file uploads by attribute (`$_FILES['photos']['name'][0]`, `$_FILES['photos']['tmp_name'][0]`).
   - *Identification & Fix*: Caught during upload testing when `tmp_name` resolved to `null`. Added `PhotoService::normalizeFilesArray()` to transpose PHP's native `$_FILES` structure cleanly.
5. **Prompt 5 — AI Error Identified & Fixed (SQLite Database Lock Under Simultaneous Uploads)**:
   - *AI Mistake*: Initial `PDO` connection used SQLite's default `DELETE` rollback journal without a busy timeout, causing `SQLSTATE[HY000]: database is locked` when two visitors uploaded simultaneously.
   - *Identification & Fix*: Added `PRAGMA journal_mode = WAL;` and `PRAGMA busy_timeout = 5000;` in `src/bootstrap.php` so concurrent readers (TV polling) and writers (visitor uploads) do not block each other.
6. **Prompt 6 — Cross-Fade TV Transition & New-Photo Priority**: Prompted for smooth dual-buffer image transitions (`#slide-a` / `#slide-b`) with `Image()` preloading so high-resolution photos never flicker mid-render on smart TVs.
