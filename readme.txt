=== KaruKeep ===
Contributors: natade
Tags: images, responsive-images, srcset, performance, optimization
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Optimizes responsive image delivery without recompression. Keep optimized images lightweight.

== Description ==

KaruKeep ("Karu" = lightweight in Japanese + "Keep") is a lightweight WordPress plugin that keeps already optimized images lightweight during responsive image delivery.

When WordPress generates resized sub-sizes for an already optimized image, re-encoding can sometimes produce lower-resolution images with larger file sizes than the original image or higher-resolution variants. Because standard responsive image selection does not directly consider file sizes, browsers may download a heavier, lower-resolution image.

KaruKeep filters `wp_calculate_image_srcset` non-destructively so that inefficient resized candidates are excluded from `srcset` delivery without recompressing images, deleting files, or modifying post content.

= Key Features =

* Prevents delivery of resized sub-sizes that are equal to or larger in file size than the original image.
* Handles file-size inversions between resized sub-sizes themselves.
* Format-agnostic: works across JPEG, PNG, WebP, AVIF, and other image formats.
* Works on both newly uploaded images and already uploaded Media Library images.
* Non-destructive: never recompresses, overwrites, or deletes image files or edits post content.
* Reversible: deactivating the plugin immediately restores standard WordPress `srcset` output.
* Lightweight: uses attachment `filesize` metadata first, with an in-request cached fallback when metadata is missing.
* Zero configuration and no external services or network requests.

== Installation ==

1. Upload the `karukeep` directory to `/wp-content/plugins/`, or upload `karukeep.zip` via **Plugins > Add New > Upload Plugin**.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. If you use a page caching plugin or CDN cache, clear the cache once so updated `srcset` attributes are served.

== Frequently Asked Questions ==

= Does KaruKeep recompress or modify my image files? =

No. KaruKeep is completely non-destructive and does not recompress, overwrite, or delete image files or edit existing posts.

= Can I revert to default WordPress behavior? =

Yes. Deactivating KaruKeep immediately restores standard WordPress behavior (clear your page cache if applicable).

= Does it work on images uploaded before installing KaruKeep? =

Yes. Because KaruKeep filters `srcset` dynamically when pages are rendered, it applies automatically to existing images as well.

= Why do some images show slight aliasing (jaggies or moire) when displayed smaller? =

When KaruKeep excludes heavier intermediate sizes, browsers may downscale a higher-resolution original image directly to a much smaller display size. Because browsers perform fast downscaling without strong server-side low-pass filtering, fine lines, charts, or text can sometimes show aliasing. This is a trade-off for keeping transfer sizes small; deactivating the plugin immediately restores default WordPress behavior if you prefer server-resampled thumbnails.

== Changelog ==

= 0.1.0 =
* Initial release.
* Added non-destructive `wp_calculate_image_srcset` filtering to exclude resized image candidates whose file size is equal to or larger than higher-resolution candidates.
* Added attachment `filesize` metadata lookup with in-request cached `wp_filesize()` fallback for older images missing filesize metadata.
* Verified on WordPress 7.2 and PHP 8.3.37.
