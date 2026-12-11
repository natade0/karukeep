# KaruKeep 開発状況（Development Status）

本ファイルは、開発セッション間および複数の AI エージェント・開発者間での引き継ぎを目的として、現在の開発状況を記録するものです。

## 1. 現在の開発段階

- **フェーズ**: Phase 1（設計詳細化フェーズ）— 初期整備および v0.1.0 MVP 大方針の合意完了
- **現在バージョン**: `0.1.0`（開発中・画像配信最適化機能は未実装）
- **最終更新日**: 2026-12-11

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

## 3. 未完了の作業

- PHP 実行環境での `karukeep.php` 構文チェック（`php -l`）
  - **状況**: 現在の作業環境に `php` コマンドが存在しないため**未実施**。
- WordPress コアコードおよび参考 Trac チケット（#57781, #36477, #61597）の詳細精査
- 設計方針の確定（`docs/design.md` の各検討事項の意思決定）
- 対応 WordPress バージョン・PHP バージョンの確定および `readme.txt` / `karukeep.php` への反映
- コア機能（比較アルゴリズムおよび WordPress フック連携）の実装
- 単体試験・WordPress 結合試験の整備および実行

## 4. 次に行う作業

1. **検証環境の準備と構文確認（Step 1）**
   - ローカル検証環境（PHP CLI および WordPress 環境：LocalWP / wp-env / Docker / XAMPP 等）を決め、PHP CLI で `php -l karukeep.php` を実行して結果を本ファイルへ記録する。
   - 「元画像より縮小画像が大きくなる」現象を再現できる検証用画像セット（WebP / JPEG / PNG / AVIF、切り抜き用、2560px 超の `-scaled` 発生用）を用意する。
2. **WordPress コア実装と Trac チケットの調査（Step 2）**
   - `wp_calculate_image_srcset()`、`wp_image_matches_ratio()`、添付ファイルメタデータの `filesize` 仕様（WordPress 6.0 以降を含む）を確認する。
   - Trac #57781 / #36477 / #61597 の詳細を確認し、`docs/design.md` に一次情報として反映する。
3. **v0.1.0 詳細設計の確定（Step 3）**
   - 残る詳細論点を決定し、`docs/specification.md` と `docs/design.md` を更新する。
     1. 比較アルゴリズムの境界条件（幅 vs 面積、同容量時 `>=` / `>` の扱い、一部候補のみ容量不明時の扱い）
     2. `-scaled` 画像と `original_image` の比較基準、および `$sources` と `$image_meta` の対応付け方法
     3. `srcset` 候補が 1 件以下になった場合の WordPress コア挙動と安全策
     4. MIME タイプ混在時および切り抜き画像の扱い、フック優先度
   - 対応 WordPress / PHP の最小バージョンを確定する。
4. **コアロジック実装と単体試験（Step 4）**
   - WordPress 非依存の純粋な比較関数を `includes/` に切り出し、`tests/` で境界値テストを行う。
5. **WordPress フック結合・実機検証・仕上げ（Step 5〜6）**
   - `karukeep.php` からフックを登録し、新規・既存画像、複数形式、キャッシュ、プラグイン無効化時の復帰を実機確認する。
   - `readme.txt` の対応バージョン確定、`CHANGELOG.md` 更新、配布 ZIP 除外対象（`references/` 等）の整理を行う。

## 5. 未解決の技術的課題

詳細は [docs/design.md](./design.md) を参照。v0.1.0 実装に向けて残る主な未解決課題は以下の通り。

- 比較アルゴリズムの境界条件（`>=` か `>` か、一部候補のみ容量不明時の扱い）
- `srcset` 候補が 1 件以下になった際の WordPress コア挙動と整合性
- `-scaled` 画像と `original_image` が存在する場合の比較基準、および `$sources` と `$image_meta` の対応付け方法
- ハードクロップ画像・アスペクト比が異なる画像のエッジケース
- 同一添付ファイル内で複数フォーマット（JPEG / WebP / AVIF 等）が混在する場合の比較可否
- キャッシュプラグイン・画像変換プラグイン・CDN 系プラグインとの共存とフック優先度
- WordPress / PHP の最小対応バージョン決定
- （v0.2.0 以降検討）記事本文に直接記載された `src` 属性や `image_downsize` の扱い

## 6. 実装時に注意する事項

- **非破壊の厳守**: 画像ファイルの削除・再エンコードや、投稿本文・メタデータの書き換えを行わないこと。
- **参考実装（`references/`）の分離**: `references/` 配下のファイルは元のコードを変更せず資料として扱い、プラグイン実行時に読み込まないこと・配布用 ZIP に含めないこと。
- **未確定仕様の独断確定禁止**: `docs/specification.md` の未確定事項をコード上で暗黙に決める場合は、必ず事前に方針合意または設計書更新を行うこと。
- **コーディング規約**: WordPress Coding Standards（PHP）に従い、グローバル関数には `karukeep_` 接頭辞、PHPDoc 概要は簡潔な日本語の体言止めとする。
- **コミット規約**: 1作業ごとに必ずコミットし、メッセージ先頭に `feat:`, `fix:`, `docs:`, `chore:` などのプレフィックスを付ける（`AGENTS.md` 参照）。
- **虚偽の検証記録禁止**: 未実行の構文チェックやテストを完了・成功扱いにしないこと。
