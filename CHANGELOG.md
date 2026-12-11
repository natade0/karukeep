# Changelog

本ファイルは KaruKeep のバージョンごとの変更履歴を記録します。

フォーマットは [Keep a Changelog](https://keepachangelog.com/ja/1.1.0/) を参考にしています。

## [Unreleased]

### Added

- v0.1.0 コア機能としてレスポンシブ画像（`srcset`）候補の最適化処理を実装
  - `includes/srcset.php` に幅降順・単調容量フィルタ（`karukeep_filter_srcset_candidates()`）および `wp_calculate_image_srcset` 連携処理（`karukeep_filter_image_srcset()`）を実装
  - 添付ファイルメタデータの `filesize` を優先利用し、欠損時のみ `wp_filesize()` へフォールバック＋リクエスト内メモリキャッシュを実装
  - `karukeep.php` から `includes/srcset.php` を読み込み、`wp_calculate_image_srcset` フィルター（優先度 `20`）へ登録
- 初期整備（`0.1.0` 開発準備）として以下を構築
  - WordPress プラグインのディレクトリ構成（`includes/`, `languages/`, `tests/`, `docs/`, `references/`）
  - エントリーポイント `karukeep.php`（プラグインヘッダー、直接アクセス防止、基本定数定義）
  - GNU General Public License v2.0 全文（`LICENSE`、`GPL-2.0-or-later` 明記）
  - AI 継続開発ルールおよび Git コミット規約（`AGENTS.md`）
  - 仕様書（`docs/specification.md`）、設計方針・検討事項（`docs/design.md`）、開発状況管理（`docs/development-status.md`）
  - テスト方針ドキュメント（`tests/README.md`）
  - GitHub 向け README（`README.md`）および WordPress 公式形式の初期 `readme.txt`
  - `.gitignore`

### Notes

- PHP 8.3.37 にて全 PHP ファイルの構文確認および単体テスト 12 件の通過を確認済みです。
- WordPress 実機環境での動作検証は未実施です。
