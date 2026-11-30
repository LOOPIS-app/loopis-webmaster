# Image Cleanup

The Image Cleanup and Image Conversion pages have separate scans and queues.
For scan selection, batching, resuming, logs and queue management, see
[Image Conversion: Scans](../image-conversion/README.md#scans) and
[Logs and queues](../image-conversion/README.md#logs-and-queues). Those
instructions apply to both tools, except for conversion-specific filename
planning and upgrade details.
Old staging directories and the former `uploads/migration/quarantine/`
directory are excluded from scans.

Cleanup scans the selected folder(s) and conservatively checks the entire site's content
and metadata for image IDs and filenames, including generated and backup
sizes. Images with possible references are left out, even if the match is
unrelated. Other sites and excluded uploads directories are not scanned.
Review the candidates, skip any to keep, and use **Accept all** to queue the
rest. Hover over or focus a path to load a preview; unsupported image formats
or inaccessible files may not preview in the browser. The attachment ID is
the WordPress media record ID, not necessarily the post ID in a filename.
Processing is a separate step: it rechecks references, registration
and file contents, moves files to `uploads/image-cleanup/quarantine/`, and deletes
the corresponding unused attachment records. Skips persist until a new scan.
Empty upload folders can be removed separately. There is no restore interface.

Test on staging first and verify a restorable database and uploads backup.
The scan inventories existing files, not missing attachment files;
it does not repair broken attachment records.
The cleanup lock does not prevent normal edits; a new reference can be added
between the final check and quarantine. Pause publishing and editing while
processing to avoid this race. This tool assumes images are used only by this
site's post/page content and metadata, not by external consumers or settings.
