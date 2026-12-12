---
paths:
  - 'app/Filament/**'
  - 'app/Providers/Filament/**'
---

# Filament

## Never hardcode the Filament panel URL
Nothing may hardcode the admin panel path or any internal URL (e.g. `/admin/...`, `Str::startsWith(Request::path(), 'admin')`); the panel path changes. Use `Resource::getUrl('page', [...])` / `Page::getUrl([...])` for links, and `Filament::serving()` for "only on panel requests" logic instead of checking the request path. Applies to `app/Providers/Filament/**` too.
