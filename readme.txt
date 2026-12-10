=== KaruKeep ===
Contributors: natade
Tags: images, responsive-images, srcset, performance, optimization
Requires at least: TBD
Tested up to: TBD
Requires PHP: TBD
Stable tag: 0.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Optimizes responsive image delivery without recompression. Keep optimized images lightweight.

== Description ==

**Development Notice:** KaruKeep is currently in the initial setup and design phase. The responsive image delivery optimization features described below are planned and not yet implemented in version 0.1.0. Minimum supported WordPress and PHP versions will be determined after implementation and testing.

KaruKeep ("Karu" = lightweight in Japanese + "Keep") is a lightweight WordPress plugin designed to keep already optimized images lightweight during responsive image delivery.

When WordPress generates resized sub-sizes for an already optimized image, re-encoding can sometimes produce smaller-resolution images with larger file sizes than the original image. Because standard responsive image selection does not directly consider file sizes, browsers may download a heavier, lower-resolution image.

= Planned Concepts =

* Prevent delivery of resized sub-sizes that are larger in file size than the original image.
* Handle file-size inversions between resized sub-sizes.
* Support multiple formats such as JPEG, PNG, WebP, and AVIF.
* Use standard WordPress responsive image mechanisms without recompressing images.
* Non-destructive: do not modify image files or existing post content.
* Reversible: deactivating the plugin restores default WordPress behavior.
* No external services or external network dependencies.
* Simple and lightweight with no complex configuration required.

== Installation ==

*Note: This plugin is under initial development and not yet ready for production use.*

1. Upload the `karukeep` directory to the `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.

== Frequently Asked Questions ==

= Does KaruKeep recompress or modify my image files? =

No. KaruKeep is designed to be non-destructive and will not recompress, overwrite, or delete image files or edit existing posts.

= Can I revert to default WordPress behavior? =

Yes. Deactivating KaruKeep restores standard WordPress behavior.

== Changelog ==

= 0.1.0 (Initial Setup - In Development) =
* Initialized plugin directory structure, minimal entry point, documentation, and GPL-2.0-or-later license.
* Core responsive image optimization features are not yet implemented.
