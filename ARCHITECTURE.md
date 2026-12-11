# System Architecture

## Overview
The application follows a clean 3-tier monolithic architecture suited for single-server or local network kiosk deployment:

```
+-----------------------+        +------------------------+
|  Visitor Mobile/Web   |        |   Smart TV / Display   |
|  (public/index.php)   |        | (public/slideshow.php) |
+-----------+-----------+        +-----------+------------+
            | POST (XHR / Fetch)             | GET ?action=feed (3s poll)
            v                                v
+---------------------------------------------------------+
|               PHP Front Controller (api.php)            |
|  - CSRF Validation   - Session Auth   - Input Sanitizer |
+-----+---------------------+-----------------------+-----+
      |                     |                       |
      v                     v                       v
+---------------+   +---------------+   +-----------------+
| VisitorRepo   |   | PhotoService  |   | SlideshowService|
+-------+-------+   +-------+-------+   +--------+--------+
        |                   |                    |
        v                   v                    v
+-----------------------------------+   +-----------------+
|      SQLite 3 (WAL Mode)          |   | public/uploads/ |
|  visitors | photos | settings     |   | <32hex>.<ext>   |
+-----------------------------------+   +-----------------+
```

## Data Model
- **`visitors`**: Stores `id`, unique `visitor_code` (`VST-XXXXXXXX`), `display_name`, `consent_given`, and audit timestamps (`consent_timestamp`, `consent_withdrawn_at`).
- **`photos`**: Stores `id`, `visitor_id` (FK), randomized `stored_filename`, sanitized original name, verified `mime_type`, dimensions, `checksum_sha256` (for duplicate prevention), and `status` (`approved`, `hidden`, `deleted`).
- **`settings`**: Key-value store for live configuration (`slide_duration_seconds`, `slideshow_title`).
