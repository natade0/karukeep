# Changelog

本ファイルは KaruKeep のバージョンごとの変更履歴を記録します。

フォーマットは [Keep a Changelog](https://keepachangelog.com/ja/1.1.0/) を参考にしています。

## [Unreleased]

## [1.0.0] - 2026-12-12

### Added

- レスポンシブ画像（`srcset`）候補の非破壊最適化機能を実装
  - `includes/srcset.php` に幅降順・単調容量フィルタ（`karukeep_filter_srcset_candidates()`）および `wp_calculate_image_srcset` 連携処理（`karukeep_filter_image_srcset()`）を実装
  - 添付ファイルメタデータの `filesize` を優先利用し、欠損時のみ `wp_filesize()` へフォールバック＋リクエスト内メモリキャッシュを実装
  - `karukeep.php` から `includes/srcset.php` を読み込み、`wp_calculate_image_srcset` フィルター（優先度 `20`）へ登録
- 外部依存なしの単体テストスクリプト（`tests/test-srcset.php`：12 ケース）を追加
- 配布用 ZIP 生成スクリプト（`scripts/build-zip.bat` / `scripts/build-zip.ps1`）を追加
- プロジェクト基盤およびドキュメントを整備（`LICENSE`（GPL-2.0-or-later）、`AGENTS.md`、`README.md`、`readme.txt`、`docs/`、`references/`、`tests/README.md`、`.gitignore`）

### Verified

- PHP 8.3.37（FreeBSD CLI）にて全 PHP ファイルの構文確認および単体テスト 12 件通過を確認
- WordPress 7.2 実機環境にて、既存記事の WebP 画像から元画像より大容量の縮小候補が `srcset` より自動除外されること、およびプラグイン無効化時に元の `srcset` へ即時復帰することを確認
