# KaruKeep 開発状況（Development Status）

本ファイルは、開発セッション間および複数の AI エージェント・開発者間での引き継ぎを目的として、現在の開発状況を記録するものです。

## 1. 現在の開発段階

- **フェーズ**: WordPress.org 公式プラグインディレクトリ審査待ち（v1.0.0 申請完了・自動スキャン Pass）
- **現在バージョン**: `1.0.0`
- **最終更新日**: 2026-12-12

## 2. 完了した作業

- リポジトリ初期状態の確認（空の Git リポジトリ、`main` ブランチ、コミット未作成）
- プラグインのディレクトリ構成を整備（`includes/`, `languages/`, `tests/`, `docs/`）
- 最小構成のエントリーポイント [karukeep.php](../karukeep.php) を作成（プラグインヘッダー、直接アクセス防止、基本定数定義のみ・画像や DB への変更なし）
- 公式の GNU General Public License v2.0 全文を [LICENSE](../LICENSE) として設置
- 開発・運用ドキュメントを作成
  - [AGENTS.md](../AGENTS.md)（AI 開発ルールおよび Conventional Commits 規約）
  - [docs/specification.md](./specification.md)（仕様書：確定事項・未確定事項の分離）
  - [docs/design.md](./design.md)（設計方針および 13 項目の技術検討事項）
  - [docs/development-status.md](./development-status.md)（本ファイル）
  - [tests/README.md](../tests/README.md)（テスト方針）
  - [README.md](../README.md)（GitHub 向け紹介・日英併記）
  - [readme.txt](../readme.txt)（WordPress 公式ディレクトリ形式の初期ドラフト）
  - [CHANGELOG.md](../CHANGELOG.md)（変更履歴）
  - [.gitignore](../.gitignore)（PHP / WordPress プラグイン開発向け除外設定）
- 開発経緯となる既存の参考実装を保存し、関連ドキュメントへ反映
  - [references/mishou_remove_larger_webp_subsizes.php](../references/mishou_remove_larger_webp_subsizes.php)（原文そのまま保管）
  - [references/README.md](../references/README.md)（由来・処理概要・課題・利用方針の整理）
  - `AGENTS.md` / `docs/specification.md` / `docs/design.md` へ参考実装の参照・取り扱いルールを追記
- 初回コミット作成（`8700896`）および「1作業ごとに必ずコミットする」ルールを `AGENTS.md` へ明記
- プロジェクトのゴールおよび v0.1.0（MVP）の大方針を合意し、`docs/specification.md`・`docs/design.md` へ反映
  - ゴール：作者自身の WordPress サイトでの実用および GitHub でのオープンソース公開（公式ディレクトリ品質も意識して維持）
  - v0.1.0 範囲：`wp_calculate_image_srcset` による `srcset` 最適化に集中（`src` 置換等は v0.2.0 以降で検討）
  - 容量取得：`filesize` メタデータ優先、欠損時のみ `wp_filesize()` フォールバック＋同一リクエスト内メモリキャッシュ
  - 管理画面：v0.1.0 では設定画面なし（ゼロコンフィグ）
- WordPress コアの一次仕様調査を実施し、`docs/design.md`・`docs/specification.md` に v0.1.0 詳細設計を整理
  - `wp_calculate_image_srcset()` の挙動確認（`wp_image_matches_ratio()` による事前アスペクト比フィルタ、`count( $sources ) < 2` での `false` 返却、`$image_meta['file']`＝`-scaled` 側が最大候補になる仕様）
  - `wp_filesize()` および添付ファイルメタデータ `filesize` の仕様確認（WordPress 6.0 導入、失敗時は `false` ではなく `0` を返却するため `> 0` で判定）
  - v0.1.0 の詳細設計案（幅降順・単調容量フィルタ、`>=` 判定、容量不明候補の安全保持、優先度 `20`、`includes/srcset.php` のモジュール構成、ターゲット WP 6.0+ / PHP 7.4+ 案）を確定案として記載
- v0.1.0 コア機能を実装（PHP CLI 不在のため構文チェック・実機確認は未実施）
  - [includes/srcset.php](../includes/srcset.php) を新規作成（純粋比較関数 `karukeep_filter_srcset_candidates()`、`karukeep_resolve_filesize()`、`karukeep_extract_basename_from_url()`、`karukeep_build_metadata_file_info()`、`karukeep_filter_image_srcset()`）
  - [karukeep.php](../karukeep.php) から `includes/srcset.php` を読み込み、`wp_calculate_image_srcset`（優先度 `20`）へフック登録
  - 不要になった `includes/.gitkeep` を削除し、`docs/design.md`・`README.md`・`CHANGELOG.md` の整合性を更新
- 外部依存なしの単体テストスクリプトを整備（PHP CLI 不在のため実行は未実施）
  - [tests/test-srcset.php](../tests/test-srcset.php) を新規作成（12 ケース：実例再現、縮小同士の逆転、同容量、部分欠損、非 `w` 記述子、メタデータ優先、欠損フォールバック＆キャッシュ、CDN 保護、日本語ファイル名・クエリ文字列・`-scaled`、オフロード不在時）
  - [tests/README.md](../tests/README.md) に実行コマンドを追記
- PHP 8.3.37（FreeBSD / さくらレンタルサーバー CLI）にて構文チェック・単体テストを実行し全件通過を確認
  - `php -l karukeep.php`：エラーなし
  - `php -l includes/srcset.php`：エラーなし
  - `php -l tests/test-srcset.php`：エラーなし
  - `php tests/test-srcset.php`：`12 passed, 0 failed`（警告・エラーなし）
- 配布用 ZIP 生成スクリプトを追加し動作確認を完了
  - [scripts/build-zip.bat](../scripts/build-zip.bat) / [scripts/build-zip.ps1](../scripts/build-zip.ps1)（許可リスト方式・`/` パス区切り・`dist/karukeep.zip` 生成）
  - `.\scripts\build-zip.bat` 実行により `dist/karukeep.zip` 生成と収録エントリを確認済み
- WordPress 7.2 実機環境（PHP 8.3.37）にて結合・動作確認を実施
  - `dist/karukeep.zip` を管理画面からアップロード・有効化して正常動作を確認
  - 既存記事（`2026/08` の WebP 画像）にて、元画像（`1672w`）より大容量の縮小候補 5 件（`1536w` / `1024w` / `768w` / `752w` / `640w`）が `srcset` から自動除外され、元画像 `1672w` と軽量候補 `320w`・`240w` のみが残ることを確認
  - プラグイン無効化時に元の `srcset` 出力へ即座に戻る（非破壊・可逆性）ことを確認
  - 実機確認での気づき（高解像度の元画像をブラウザ側で大きく縮小表示した際のエイリアシング歪み）を注意点・トレードオフとして `README.md`・`readme.txt`・`docs/design.md` へ明記
- 検証結果を `karukeep.php`・`readme.txt`・`README.md`・`CHANGELOG.md`・`docs/specification.md`・`docs/design.md` へ反映
- GitHub リポジトリ（`https://github.com/natade0/karukeep`）を Public 化し、`karukeep.php` に `Author URI` を追記（`Plugin URI` は WordPress.org 標準の「詳細を表示」と重複させないため省略）
- WordPress.org アカウント `natade` を作成し、初回公開版としてバージョンを `1.0.0` へ統一（`karukeep.php`・`includes/srcset.php`・`readme.txt`・`CHANGELOG.md`・`README.md`・`docs/`）
- WordPress.org 公開前チェックを通過
  - 公式ツール **Plugin Check (PCP)** にて全 5 カテゴリー（一般・プラグインリポジトリ・セキュリティ・パフォーマンス・アクセシビリティ）を実行し、エラー・警告 0 件を確認
  - 公式 **Readme Validator** にて `readme.txt` を検証し、エラー・警告 0 件（任意項目 3 件の通知のみ）を確認
- WordPress.org 公式プラグインディレクトリへ `karukeep.zip`（v1.0.0）を審査申請（2026-12-12）
  - 割り当てスラッグ：`karukeep`
  - 自動スキャン（Automated Plugin Scanning）：**Pass**
  - ステータス：`Awaiting Review`（手動レビュー待ち）

## 3. 未完了の作業

- WordPress.org プラグインレビューチームによる手動審査の完了待ち（メール通知対応）
- 承認後の SVN リポジトリ（`trunk/`・`tags/1.0.0/`）へのコミットおよび公開確認
- （任意）公開ページ用アセット（アイコン・バナー）および `translate.wordpress.org` での日本語訳登録
- 追加の実機バリエーション確認（新規アップロード画像、JPEG / PNG / AVIF、`-scaled` 画像、切り抜き画像、他画像最適化プラグイン併用時など）
- WordPress 6.0〜7.1 および PHP 7.4〜8.2 の旧バージョン環境での個別検証（未実施）

## 4. 次に行う作業

1. **WordPress.org 審査メールの待機・対応**
   - `plugins@wordpress.org` からのメール（件名：`[WordPress Plugin Directory] Review in Progress: KaruKeep` 等）を確認する。
   - 修正依頼があれば対応して審査ページから更新 ZIP を再提出する。
2. **承認後の SVN リリース**
   - 承認メールに案内される SVN リポジトリの `trunk/` と `tags/1.0.0/` へコミットして公開する。
   - 必要に応じて `assets/`（アイコン・バナー）の追加や `translate.wordpress.org` での日本語訳登録を行う。
3. **実運用での観察と v1.1.0 以降の検討**
   - 実運用しながら新規アップロード画像（JPEG / PNG / AVIF を含む）やキャッシュ環境での挙動を観察し、必要に応じて `src` 置換・エイリアシング緩和しきい値・カスタムフィルター・翻訳ファイルを検討する。

## 5. 未解決の技術的課題（実機検証・次期版向け）

- WordPress 実機での確認項目：
  - ブロックエディタ / クラシックエディタ / `wp_get_attachment_image()` / アイキャッチでの `srcset` 出力確認
  - キャッシュプラグイン・`<picture>` 変換系プラグイン・CDN / オフロード系プラグイン併用時の動作確認
  - WordPress / PHP の最終対応バージョン確定（現状ターゲット案：WP 6.0+ / PHP 7.4+）
- v1.1.0 以降の検討課題：
  - `src` 属性が重い縮小画像かつ絞り込み後に残候補が 1 件のみになるケース（WordPress コアが `srcset` を省略するケース）への対策（`wp_content_img_tag` による `src` 置換等）
  - 高倍率縮小時のエイリアシング歪み緩和に向けた許容しきい値（容量差・縮小倍率）の要否
  - 開発者向けカスタムフィルターや動作確認用の軽量な診断手段の要否

## 6. 実装時に注意する事項

- **非破壊の厳守**: 画像ファイルの削除・再エンコードや、投稿本文・メタデータの書き換えを行わないこと。
- **参考実装（`references/`）の分離**: `references/` 配下のファイルは元のコードを変更せず資料として扱い、プラグイン実行時に読み込まないこと・配布用 ZIP に含めないこと。
- **未確定仕様の独断確定禁止**: `docs/specification.md` の未確定事項をコード上で暗黙に決める場合は、必ず事前に方針合意または設計書更新を行うこと。
- **コーディング規約**: WordPress Coding Standards（PHP）に従い、グローバル関数には `karukeep_` 接頭辞、PHPDoc 概要は簡潔な日本語の体言止めとする。
- **コミット規約**: 1作業ごとに必ずコミットし、メッセージ先頭に `feat:`, `fix:`, `docs:`, `chore:` などのプレフィックスを付ける（`AGENTS.md` 参照）。
- **虚偽の検証記録禁止**: 未実行の構文チェックやテストを完了・成功扱いにしないこと。
