# KaruKeep（カルキープ）

**せっかく軽くした画像を、軽いまま届ける。**  
**Keep optimized images lightweight.**

> [!NOTE]
> **現在の開発状況 / Development Status**  
> `1.0.0` のコア機能（`wp_calculate_image_srcset` による非破壊 `srcset` 最適化）を実装し、**WordPress 7.2 / PHP 8.3.37** にて実機動作確認（既存記事での重い縮小候補の除外および無効化時の即時復帰）と単体テスト（12 件）の通過を確認済みです。

---

## 日本語（Japanese）

### 概要

**KaruKeep（カルキープ）** は、WordPress のレスポンシブ画像配信において、ファイル容量が元画像やより高解像度な画像よりも大きくなってしまった縮小画像の配信を防ぐことを目的とした WordPress プラグインです。

画像を再圧縮して軽量化するのではなく、**既に存在する画像の中から、解像度とファイル容量の観点で効率のよい画像が選ばれるようにすること**を目指しています。

### 名前の由来

日本語の「**軽い（Karu）**」と英語の「**維持する（Keep）**」を組み合わせた造語です。

### 開発背景と解決しようとしている問題

WordPress では画像のアップロード時に複数サイズの縮小画像が自動生成されます。しかし、あらかじめ最適化された画像をアップロードした場合、WordPress による再エンコードの結果として、解像度が低いにもかかわらずファイル容量が元画像より大きくなることがあります。

実際に発生した例：

| 画像 | 解像度 | ファイル容量 |
|---|---|---:|
| 元画像 | 1672×941 | 82.6KB |
| 縮小画像 | 1024×576 | 108KB |

WordPress 標準のレスポンシブ画像機能（`srcset`）は表示幅やデバイスピクセル比などから画像を選択しますが、候補画像のファイル容量は直接考慮されません。その結果、スマートフォンなどでの閲覧時に、元画像より容量が大きい縮小画像が選択され、無駄な通信量が発生することがあります。

KaruKeep は、この課題に対する以前の試み（WebP 縮小画像の容量比較関数 `mishou_remove_larger_webp_subsizes`）を発展させ、独立した WordPress プラグインとして開発するプロジェクトです。

### 開発コンセプト

- 元画像より容量が大きい縮小画像の配信を防ぐ
- 縮小画像同士の容量の逆転にも対応する
- WebP に限定せず、JPEG、PNG、AVIF などにも対応する
- WordPress 標準のレスポンシブ画像機能を活用する
- 画像の再圧縮や再エンコードを行わない
- 画像ファイルや既存記事を破壊的に変更しない
- 既存のアップロード済み画像にも適用できるようにする
- プラグインを無効化することで元の動作に戻せるようにする
- 外部サービスや外部通信に依存しない
- サーバーへの処理負荷を極力抑える
- 設定や操作が不要なシンプルなプラグインを目指す

### 現在の実装機能・開発予定

#### v1.0.0 実装・動作確認済み（WordPress 7.2 / PHP 8.3.37）

- `wp_calculate_image_srcset` フィルターを用いた `srcset` 候補からの非効率な縮小画像の除外（元画像比較＋縮小画像同士の容量逆転に対応）
- JPEG / PNG / WebP / AVIF 等フォーマット非依存での容量・幅比較
- 添付ファイルメタデータ（`filesize`）優先利用＋欠損時のみ `wp_filesize()` フォールバック＆リクエスト内メモリキャッシュによる既存画像対応
- 設定画面なしのゼロコンフィグ・非破壊・無効化時の即時復帰

#### v1.1.0 以降の検討事項（未実装）

- 記事本文の `<img src="...">` 直接指定 URL や `image_downsize` への非破壊対応（実機運用で必要性を評価のうえ検討）
- 開発者向けカスタムフィルターや動作確認用の軽量な診断手段の要否

### インストール・配布用 ZIP の作成

Windows 環境では `scripts/build-zip.bat` を実行すると、`references/` や `tests/` などの開発用ファイルを除いた WordPress 導入用 ZIP（`dist/karukeep.zip`）が生成されます。WordPress 管理画面の「プラグイン → 新規プラグインを追加 → プラグインのアップロード」から導入できます。

### 注意点（通信量と縮小表示画質のトレードオフ）

- 元画像よりファイル容量が大きい中間サイズを `srcset` から除外した結果、**高解像度の元画像をブラウザ側で大きく縮小表示する**（例：幅 1672px の画像を幅 500px の枠に表示する等）ケースが発生します。
- ブラウザの縮小処理はサーバー側リサイズ（ローパスフィルタ付き縮小）と異なり高速描画を優先するため、**細い線・文字・グラフ・表などを含む画像ではエイリアシング歪み（ジャギーやモアレ）が目立つ場合**があります。
- これはファイル容量削減を優先する仕様上のトレードオフです。表示品質が気になる場合は、プラグインを無効化（および必要に応じてページキャッシュを削除）することで直ちに WordPress 標準の配信へ戻せます。

設計上の検討事項や開発状況の詳細は以下を参照してください。

- [仕様書（docs/specification.md）](./docs/specification.md)
- [設計方針・検討事項（docs/design.md）](./docs/design.md)
- [開発状況（docs/development-status.md）](./docs/development-status.md)

---

## English

### Overview

**KaruKeep** is a WordPress plugin under development designed to prevent inefficient responsive image delivery—specifically, cases where WordPress-generated resized sub-sizes end up with a larger file size than the original image or higher-resolution variants.

Rather than recompressing images, KaruKeep aims to ensure that **efficient images are delivered from the already existing image files** based on both resolution and file size.

### Name Origin

"KaruKeep" combines the Japanese word **Karu** (軽い, *lightweight*) and the English word **Keep** (*to maintain*).

### Background & Problem

When an already optimized image is uploaded to WordPress, WordPress automatically generates multiple resized sub-sizes. Due to re-encoding, a lower-resolution sub-size can occasionally become larger in file size than the original image.

Observed example:

| Image | Resolution | File Size |
|---|---|---:|
| Original | 1672×941 | 82.6KB |
| Resized sub-size | 1024×576 | 108KB |

WordPress responsive images (`srcset`) let browsers choose candidates based on viewport width and pixel density without directly factoring in file size. As a result, visitors on smaller screens may end up downloading a lower-resolution image that is actually heavier than the original.

### Concept

- Prevent delivery of sub-sizes larger in file size than the original image
- Handle file-size inversions among sub-sizes themselves
- Support multiple image formats (JPEG, PNG, WebP, AVIF, etc.), not limited to WebP
- Leverage WordPress standard responsive image features
- No recompression or re-encoding of images
- Non-destructive: never alter existing image files or post content
- Applicable to already uploaded images
- Fully reversible by deactivating the plugin
- No external services or network requests
- Minimal server overhead and a simple, zero-configuration experience

### Current Status & Features

- **Implemented & verified for v1.0.0 (tested on WordPress 7.2 / PHP 8.3.37):**
  - Filtering inefficient resized image candidates via `wp_calculate_image_srcset` (handles both original-vs-subsize and subsize-vs-subsize file size inversions)
  - Format-agnostic width and file-size comparison across JPEG, PNG, WebP, AVIF, etc.
  - Non-destructive support for existing images using attachment `filesize` metadata with cached `wp_filesize()` fallback
  - Zero-configuration activation and immediate reversibility on deactivation
- **Under consideration for v1.1.0+ (not yet implemented):**
  - Handling direct `<img src="...">` URLs or `image_downsize` if needed after real-world testing
  - Optional tolerance/threshold strategies to balance file size reduction with downscaling visual quality

### Notes & Trade-offs

- When larger intermediate sub-sizes are excluded from `srcset`, browsers may end up downscaling a higher-resolution original image directly to fit a smaller display box (e.g., displaying a `1672px` original in a `500px` slot).
- Because browser downscaling prioritizes rendering speed over server-side low-pass filtered resampling, **aliasing artifacts (jaggies or moiré) can become noticeable on images with fine lines, charts, or small text**.
- This is an inherent trade-off between transfer size and downscaling smoothness. Deactivating the plugin (and clearing page cache if used) immediately restores WordPress default image delivery.

---

## ライセンス / License

`GPL-2.0-or-later`（GNU General Public License v2.0 or later）

ライセンス全文は [LICENSE](./LICENSE) を参照してください。

## 作者 / Author

- **natade**
