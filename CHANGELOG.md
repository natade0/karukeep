# Changelog

本ファイルは KaruKeep のバージョンごとの変更履歴を記録します。

フォーマットは [Keep a Changelog](https://keepachangelog.com/ja/1.1.0/) を参考にしています。

## [Unreleased]

### Added

- 初期整備（`0.1.0` 開発準備）として以下を構築
  - WordPress プラグインのディレクトリ構成（`includes/`, `languages/`, `tests/`, `docs/`）
  - 最小構成のエントリーポイント `karukeep.php`（プラグインヘッダー、直接アクセス防止、基本定数定義）
  - GNU General Public License v2.0 全文（`LICENSE`、`GPL-2.0-or-later` 明記）
  - AI 継続開発ルールおよび Git コミット規約（`AGENTS.md`）
  - 仕様書（`docs/specification.md`）、設計方針・検討事項（`docs/design.md`）、開発状況管理（`docs/development-status.md`）
  - テスト方針ドキュメント（`tests/README.md`）
  - GitHub 向け README（`README.md`）および WordPress 公式形式の初期 `readme.txt`
  - `.gitignore`

### Notes

- 現時点では初期整備段階であり、レスポンシブ画像配信の最適化機能そのものは未実装です。
