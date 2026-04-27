# FilesBrowse
An Omeka Classic plugin that allows site admins to browse, sort, and filter files by MIME type and other stored attributes.

## Browse and Filter
- **MIME type filter** — dropdown with per-type file counts.
- **Filename search** — text filter with implicit AND (space-separated terms must all appear in the filename, e.g. `manuscript draft 2026` matches files containing all three strings).
- **Sortable columns** — Filename, MIME Type, Size, Added, Modified.
- **File details** — each row shows the file's Dublin Core title (if set) and a link to the item it belongs to.
- **Download link** — direct download of the original file using the original filename.

## Pagination
Respects Omeka's admin per-page setting.

## Access control
Granted to any user role that has the `makePublic` privilege on Items.

