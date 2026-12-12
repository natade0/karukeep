# KaruKeep 設計方針・検討事項

> [!NOTE]
> 本ドキュメントは KaruKeep v1.0.0 の設計および将来の検討事項をまとめた資料です。v1.0.0 の中核仕様（`wp_calculate_image_srcset` による非破壊最適化、`filesize` メタ優先＋欠損時フォールバック＆リクエスト内キャッシュ、設定画面なし）は実装および WordPress 7.2 / PHP 8.3.37 での実機確認済みです。

## 1. 全体アーキテクチャ方針（基本原則）

- **小規模・シンプル志向**: プラグインの責務を「非効率な画像候補の配信抑制」に絞り、過剰なクラス階層やフレームワーク的抽象化を行わない。
- **ファイル構成方針**:
  - `karukeep.php`: プラグインヘッダー、直接アクセス防止、定数定義、初期化のエントリーポイント。
  - `includes/`: 機能実装ファイル（責務ごとに最小限に分割）。
  - `languages/`: 翻訳ファイル（`.pot` / `.po` / `.mo` 等）。
  - `tests/`: 単体試験・結合試験。
  - `scripts/`: 配布用 ZIP 作成などのローカル補助スクリプト（プラグイン実行時には読み込まず、配布用 ZIP にも含めない）。
  - `references/`: 開発経緯・設計検討用の参考実装（プラグイン実行時には読み込まず、配布用 ZIP にも含めない）。
- **WordPress 標準 API 優先**: 独自の画像解析や独自 HTML パースを安易に導入せず、WordPress 標準のメディアメタデータ・レスポンシブ画像生成フックを優先的に検討する。
- **非破壊・可逆性**: 配信時のフィルタリングを基本アプローチとし、ファイル削除やデータベース書き換えを行わないことで、プラグイン無効化時の即時復旧を保証する。

## 2. 設計方針と検討事項（v1.0.0 詳細設計）

WordPress コア実装（`wp-includes/media.php` の `wp_calculate_image_srcset()` および `wp_filesize()` 等）の調査結果を踏まえ、v1.0.0 の詳細設計と残る確認事項を整理する。

### 2.1 WordPress のフィルターフックの選定

- **v1.0.0 採用方針（合意済み）**: `wp_calculate_image_srcset` を利用して `srcset` 候補配列 `$sources` をフィルタリングする。
  - フックシグネチャ: `apply_filters( 'wp_calculate_image_srcset', $sources, $size_array, $image_src, $image_meta, $attachment_id )`
- **実行優先度（設計案）**: `20`（標準の `10` よりやや後ろ）。
  - 他プラグインが優先度 `10` で候補配列へ追加・調整した後の最終候補に対して容量比較を行えるようにするため。
- **検証項目**: ブロックエディタ出力、クラシックエディタ出力、`wp_get_attachment_image()`、アイキャッチ画像で期待通り動作することを実機確認する。

### 2.2 レスポンシブ画像の配信候補の制御（コア挙動の調査結果）

WordPress コアの `wp_calculate_image_srcset()` は、フィルター実行後に以下の判定を行うことを確認した。

```php
if ( ! $src_matched || ! is_array( $sources ) || count( $sources ) < 2 ) {
    return false;
}
```

- **影響と整理**:
  - 絞り込み後に候補が **2 件以上** 残る場合、最適化された `srcset` が出力される。
  - 絞り込み後に候補が **1 件以下** になる場合、WordPress コアが `false` を返し、`srcset` 属性自体が省略される。
    - `src` 属性がすでに軽い元画像（`full`）であれば、`srcset` 省略でも元画像が配信されるため問題ない。
    - 一方、`src` 属性が「除外対象となった重い縮小画像」であり、かつ絞り込み後に残る候補が元画像 1 件のみになるケースでは、`srcset` 自体が消えて重い `src` がそのまま使われる可能性がある。
  - **v1.0.0 の扱い**: `wp_calculate_image_srcset` フィルター単体でシンプルに実装し、この「`src` が重い縮小画像かつ残候補 1 件のみ」の境界ケースについては既知の制約として記録する（実機運用で影響が大きい場合、v1.1.0 以降で `wp_content_img_tag` 等による `src` 置換を検討する）。
- **記述子（`descriptor`）の扱い**:
  - `wp_calculate_image_srcset()` が標準で生成する候補は `descriptor === 'w'`（幅ベース）である。
  - 他プラグインが `'x'`（画素密度）記述子などを混在させている場合は比較対象外とし、安全のためそのまま残す。

### 2.3 ファイル容量の取得方法

- **v1.0.0 採用方針（合意済み）**:
  1. **優先**: 添付ファイルメタデータ（`$image_meta['filesize']` および `$image_meta['sizes'][ $size_name ]['filesize']`）を利用する（WordPress 6.0 以降で標準保存、ディスク I/O なし）。正の整数（`> 0`）のみ有効とみなす。
  2. **フォールバック**: メタデータに有効な `filesize` が存在しない場合（WordPress 6.0 未満でアップロードされた既存画像等）のみ、ローカルファイルパスを組み立てて `is_file()` を確認したうえで `wp_filesize()` を呼び出す。
     - **一次調査での注意点**: WordPress 6.0 導入の `wp_filesize()` は失敗時・ファイル不在時に `false` ではなく **`0`（`int`）** を返す。したがって有効判定は必ず `> 0` で行う。
     - `wp_filesize()` は内部で `pre_wp_filesize` / `wp_filesize` フィルターを通るため、オフロード系プラグインとも調和しやすい。念のため `function_exists( 'wp_filesize' )` ガードも設ける。
  3. **リクエスト内キャッシュ**: フォールバックで取得したファイルパスごとの容量は、同一リクエスト内で静的配列にキャッシュし、重複するディスク I/O を防ぐ。
  4. **取得失敗時の安全扱い**: ローカルファイルが存在しない（S3 等のオフロード環境を含む）場合や容量が `0` / 取得不能な場合はエラーにせず、「容量不明」として安全に残す（除外しない）。

### 2.4 WordPress の画像メタデータの利用（コア挙動の調査結果）

WordPress コアの `wp_calculate_image_srcset()` の処理を確認した結果、以下が明確になった。

- **`-scaled` 画像と `original_image` の扱い**:
  - `wp_calculate_image_srcset()` が最大候補として `$image_sizes[]` に追加するのは、常に `$image_meta['file']`（2560px 超で自動縮小された場合は `-scaled` 画像）・`$image_meta['width']`・`$image_meta['height']` であり、`$image_meta['original_image']` は `srcset` 候補には含まれない。
  - また `$image_meta['filesize']` も `$image_meta['file']`（`-scaled` があれば `-scaled` 側）の容量を保持する。
  - したがって v1.0.0 では `$image_meta['file']` をフルサイズ基準として扱い、`$sources` に実在する候補同士を比較すれば整合が取れる。
- **`$sources` と `$image_meta` の対応付け方法（設計案）**:
  - `$image_meta['file']`（ベース名）および `$image_meta['sizes'][ $size_name ]['file']` から「ファイルベース名 → メタデータ情報（`filesize`, `file` 等）」のルックアップ表を組み立てる。
  - 各 `$sources[ $width ]['url']` に対して `wp_parse_url( $url, PHP_URL_PATH )` から `wp_basename()` でファイル名を抽出し（クエリ文字列付き URL にも対応）、ルックアップ表と照合する。
  - 照合できない URL（CDN の動的リサイズ URL 等）は容量不明として安全に残す。
  - フォールバックで実ファイルパスを組み立てる際は、`get_attached_file( $attachment_id )` のディレクトリ（`dirname()`）と `wp_basename( $file )` を結合する。

### 2.5 解像度とファイル容量の比較アルゴリズム（v1.0.0 設計案）

- **比較アルゴリズム（幅降順・単調容量フィルタ）**:
  1. `$sources` のうち、`descriptor === 'w'` かつ `value > 0` の候補を幅（`value`）の**降順**（高解像度 → 低解像度）に並べる。
  2. 走査中に観測した有効容量の最小値 `$min_filesize`（初期値 `null`）を保持する。
  3. 各候補について：
     - 容量が取得できない（`null` または `<= 0`）場合：**除外せず残す**（`$min_filesize` も更新しない）。
     - `$min_filesize !== null` かつ `候補の容量 >= $min_filesize` の場合：**非効率（低解像度なのに同等以上の容量）と判定して除外する**。
     - それ以外の場合：候補を残し、`$min_filesize = 候補の容量` に更新する。
- **設計上の決定根拠**:
  - **解像度指標**: `srcset` の `w` 記述子ではブラウザが幅ベースで選択し、かつ WordPress 側でアスペクト比が一致する候補に絞られているため、幅（`value`）の降順比較で十分かつ一貫性がある。
  - **同容量時の扱い（`>=`）**: 同じファイル容量であれば高解像度な画像を配信する方が画質面で有利なため、`>=` で低解像度側を除外する（参考実装とも一貫）。
  - **しきい値**: v1.0.0 では単純明快な大小比較（しきい値なし）とする。
  - **実機確認で得られたトレードオフ（v1.1.0 以降の検討メモ）**:
    - WordPress 7.2 実機確認において、中間サイズが複数除外され高解像度な元画像（例：`1672×941`）がブラウザ側で大きく縮小表示（例：`500×281`）された際、ブラウザの簡易縮小によるエイリアシング歪み（ジャギー・モアレ）が目立つ場合があることを確認した。
    - v1.0.0 では仕様上のトレードオフとして `README.md`・`readme.txt` に注意点を明記し、将来必要に応じて容量差の許容しきい値や縮小倍率上限などを検討対象とする。

### 2.6 縮小画像同士の比較

- 2.5 の幅降順・単調容量フィルタにより、元画像と縮小画像の比較だけでなく、縮小画像同士の容量逆転も単一のアルゴリズムで統一的に処理できる。
  - 例：`1600w (200KB)` → `min=200KB`（残す）、`1024w (90KB)` → `min=90KB`（残す）、`768w (110KB)` → `110 >= 90`（**除外**）、`300w (40KB)` → `min=40KB`（残す）。

### 2.7 アスペクト比や切り抜き画像の扱い（コア挙動の調査結果）

- WordPress コアの `wp_calculate_image_srcset()` は、フィルター呼び出し前に `wp_image_matches_ratio()` を用いて要求サイズとアスペクト比が一致する候補のみを `$sources` に収録していることを確認した。
- そのため、16:9 画像の `srcset` に正方形ハードクロップ（150×150 等）が混ざることは WordPress 標準の仕様上発生せず、正方形画像が表示される場合は正方形候補同士のみが `$sources` に入って比較される。
- したがって v1.0.0 では WordPress コアのアスペクト比フィルタリングをそのまま信頼し、独自のアスペクト比再計算は行わない（シンプルさ優先）。

### 2.8 画像形式が異なる場合の扱い

- WordPress 5.8 以降の `image_editor_output_format` 等により、元画像（例：JPEG）と縮小画像（例：WebP / AVIF）で MIME タイプが異なる場合でも、`<img srcset>` 自体には `type` 属性が存在せず、ブラウザは解像度ベースで選択する。
- 縮小画像が元画像より軽ければそのまま残り、縮小画像の方が重ければ除外されてより高解像度かつ軽量な候補が使われるため、v1.0.0 では MIME タイプで分割せず単純に幅とファイル容量で比較する。
- なお、`<picture>` 要素を用いてフォーマット別に `<source>` を出し分ける他プラグインと併用した際の挙動は実機確認の対象とする。

### 2.9 既存記事に直接記載された画像 URL の扱い

- **v1.0.0 方針（合意済み）**: v1.0.0 では記事本文の `<img src="...">` 属性の書き換えは行わず、`srcset` 候補の制御に集中してシンプルさと安全性を優先する。
- **今後の検討ポイント（v1.1.0 以降）**:
  - 記事本文の `<img>` タグに `src="...-1024x576.webp"` のように縮小画像 URL が直接記載されており、その縮小画像が元画像（`full`）より容量が大きいケース。
  - `srcset` 候補が 1 件以下になり `srcset` 属性自体が省略された場合や、`srcset` 非対応環境で `src` が直接参照されるケースについて、実機運用で課題が出るか確認し、必要であれば出力時フィルター（例：`wp_content_img_tag` 等）での非破壊な動的置換を検討する（保存時の記事本文書き換えは行わない）。

### 2.10 キャッシュとの互換性

- ページキャッシュ（静的 HTML キャッシュ、Nginx FastCGI Cache、キャッシュプラグイン、CDN キャッシュ）環境での動作：
  - HTML 生成時に `srcset` が最適化されれば、そのままキャッシュされて配信されるため原則として高い互換性が見込める。
  - ただし、プラグイン有効化・無効化直後は既存のページキャッシュをクリアしないと変更が反映されない点をドキュメントで案内する必要がある。
- オブジェクトキャッシュ環境でのメタデータ参照への影響も確認する。

### 2.11 他の画像最適化プラグインとの競合

- 以下の種類のプラグインとの併用時に想定される影響を確認する。
  - WebP / AVIF 変換・`<picture>` 書き換え系プラグイン
  - 画像圧縮プラグイン（アップロード時圧縮・一括圧縮）
  - CDN / 画像リサイズプロキシ系プラグイン（URL 書き換えを行うもの）
  - オフロードメディア系プラグイン（ローカルファイルが存在しないもの）
- 他プラグインがフック実行順序や URL を書き換える場合でも、致命的なエラーを出さず安全にフォールバックする設計方針を定める。

### 2.12 パフォーマンスへの影響

- 1 ページあたり数十枚の画像を含む一覧ページ・記事ページにおいて、処理時間・メモリ使用量・ファイル I/O の増加を最小限に抑える。
- 同一添付ファイル ID が 1 リクエスト内で複数回処理される場合の簡易メモ化（静的変数等）の要否を検討する。
- メタデータに `filesize` が存在しない場合に毎回 `filesize()` を叩くと I/O 負荷になり得るため、その挙動を慎重に設計する。

### 2.13 WordPress および PHP の対応バージョン

- **一次調査結果**: 添付ファイルメタデータへの `filesize` 自動保存および `wp_filesize()` は **WordPress 6.0** で導入されたことを確認した。
- **v1.0.0 対応バージョン要件**:
  - **Requires at least**: WordPress `6.0`
  - **Tested up to**: WordPress `7.2`（実機検証済み）
  - **Requires PHP**: `7.4`（PHP `8.3.37` にて構文確認・単体テスト・実機検証済み）
- `readme.txt` および `karukeep.php` プラグインヘッダーへ反映済み（WordPress 6.0〜7.1 および PHP 7.4〜8.2 での個別実機検証は今後必要に応じて実施）。

### 2.14 v1.0.0 実装モジュール構成

過剰なクラス分割や抽象化を避け、テストしやすい最小構成とする。

- `karukeep.php`: プラグインヘッダー、直接アクセス防止、定数定義、`includes/srcset.php` の読み込みおよび `wp_calculate_image_srcset` フック登録（優先度 `20`）。
- `includes/srcset.php`:
  - `karukeep_filter_srcset_candidates( array $sources, array $filesize_by_key )`: **WordPress 非依存の純粋関数**（幅降順・単調容量フィルタ。単体テストの主対象）。
  - `karukeep_resolve_filesize( $file_path, $reset = false )`: `wp_filesize()` フォールバックとリクエスト内静的キャッシュ。
  - `karukeep_extract_basename_from_url( $url )`: クエリ文字列等を除いた URL からのベース名抽出。
  - `karukeep_build_metadata_file_info( array $image_meta )`: `$image_meta` から既知ファイル一覧およびメタデータ容量マップを構築。
  - `karukeep_filter_image_srcset( $sources, $size_array, $image_src, $image_meta, $attachment_id )`: `wp_calculate_image_srcset` フィルターのコールバック関数。

## 3. 参考資料

設計検討時には、以下の WordPress 公式開発チケットおよび公式ドキュメントを確認する。

- **WordPress Core Trac #57781**: https://core.trac.wordpress.org/ticket/57781
- **WordPress Core Trac #36477**: https://core.trac.wordpress.org/ticket/36477
  - レスポンシブ画像（`srcset`）や生成された縮小画像のファイル容量が元画像より大きくなる問題に関連する議論。
- **WordPress Core Trac #61597**: https://core.trac.wordpress.org/ticket/61597
  - 縮小画像のファイル容量が元画像より大きくなるケースに関連する議論。
- **WordPress Developer Resources**: https://developer.wordpress.org/
- **WordPress Plugin Handbook**: https://developer.wordpress.org/plugins/
- **リポジトリ内の参考実装**: [references/README.md](../references/README.md) / [references/mishou_remove_larger_webp_subsizes.php](../references/mishou_remove_larger_webp_subsizes.php)
  - 生成時フック（`wp_generate_attachment_metadata`）で破壊的削除・メタデータ変更を行う前身実装とその課題（`get_attached_file()` と `-scaled` 画像の差異等）の整理資料。KaruKeep では配信時フィルタリング等の非破壊方式を検討する際の比較基準として参照する。
