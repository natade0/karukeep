<?php
/**
 * KaruKeep srcset フィルタ処理の単体テストスクリプト。
 *
 * 外部テストライブラリを使用せず、`php tests/test-srcset.php` で直接実行できる。
 *
 * @package KaruKeep
 */

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', dirname( __DIR__ ) . '/' );
}

$GLOBALS['karukeep_test_stub'] = array(
	'attached_files' => array(),
	'filesizes'      => array(),
	'filesize_calls' => array(),
);

if ( ! function_exists( 'wp_parse_url' ) ) {
	/**
	 * WordPress 標準 `wp_parse_url()` のテスト用スタブ。
	 *
	 * @param string $url       解析対象 URL。
	 * @param int    $component 取得する構成要素。
	 * @return mixed 解析結果。
	 */
	function wp_parse_url( $url, $component = -1 ) {
		return parse_url( $url, $component );
	}
}

if ( ! function_exists( 'wp_basename' ) ) {
	/**
	 * WordPress 標準 `wp_basename()` のテスト用スタブ。
	 *
	 * @param string $path   ファイルパス。
	 * @param string $suffix 除去する接尾辞。
	 * @return string ベース名。
	 */
	function wp_basename( $path, $suffix = '' ) {
		$path = str_replace( '\\', '/', (string) $path );
		$path = rtrim( $path, '/' );
		$pos  = strrpos( $path, '/' );
		$base = ( false === $pos ) ? $path : substr( $path, $pos + 1 );

		if ( '' !== $suffix && substr( $base, -strlen( $suffix ) ) === $suffix ) {
			$base = substr( $base, 0, -strlen( $suffix ) );
		}

		return $base;
	}
}

if ( ! function_exists( 'trailingslashit' ) ) {
	/**
	 * WordPress 標準 `trailingslashit()` のテスト用スタブ。
	 *
	 * @param string $value 対象文字列。
	 * @return string 末尾にスラッシュを付与した文字列。
	 */
	function trailingslashit( $value ) {
		return rtrim( (string) $value, '/\\' ) . '/';
	}
}

if ( ! function_exists( 'get_attached_file' ) ) {
	/**
	 * WordPress 標準 `get_attached_file()` のテスト用スタブ。
	 *
	 * @param int $attachment_id 添付ファイル ID。
	 * @return string|false ファイルパス、未登録時は `false`。
	 */
	function get_attached_file( $attachment_id ) {
		$map = $GLOBALS['karukeep_test_stub']['attached_files'];

		return isset( $map[ $attachment_id ] ) ? $map[ $attachment_id ] : false;
	}
}

if ( ! function_exists( 'wp_filesize' ) ) {
	/**
	 * WordPress 標準 `wp_filesize()` のテスト用スタブ。
	 *
	 * @param string $path ファイルパス。
	 * @return int ファイル容量（バイト）、存在しない場合は `0`。
	 */
	function wp_filesize( $path ) {
		$GLOBALS['karukeep_test_stub']['filesize_calls'][] = $path;
		$map = $GLOBALS['karukeep_test_stub']['filesizes'];

		return isset( $map[ $path ] ) ? (int) $map[ $path ] : 0;
	}
}

require_once dirname( __DIR__ ) . '/includes/srcset.php';

/**
 * テストスタブとキャッシュの初期化。
 *
 * @return void
 */
function karukeep_test_reset_state() {
	$GLOBALS['karukeep_test_stub'] = array(
		'attached_files' => array(),
		'filesizes'      => array(),
		'filesize_calls' => array(),
	);

	karukeep_resolve_filesize( '', true );
}

/**
 * テスト用 srcset 候補エントリの生成。
 *
 * @param int    $width      画像幅。
 * @param string $filename   ファイル名または完全 URL。
 * @param string $descriptor 記述子（既定 `'w'`）。
 * @return array 候補エントリ。
 */
function karukeep_test_make_source( $width, $filename, $descriptor = 'w' ) {
	$url = ( 0 === strpos( $filename, 'http' ) )
		? $filename
		: 'https://example.com/wp-content/uploads/2026/12/' . $filename;

	return array(
		'url'        => $url,
		'descriptor' => $descriptor,
		'value'      => $width,
	);
}

/**
 * アサーション結果の検証と記録。
 *
 * @param bool   $condition 検証条件。
 * @param string $label     テスト項目名。
 * @param array  $results   結果集計配列（参照渡し）。
 * @return void
 */
function karukeep_test_assert( $condition, $label, array &$results ) {
	if ( $condition ) {
		$results['passed']++;
		echo "[PASS] {$label}\n";
		return;
	}

	$results['failed']++;
	echo "[FAIL] {$label}\n";
}

$results = array(
	'passed' => 0,
	'failed' => 0,
);

// 1. 実例再現: 元画像 1672w (82.6KB) > 縮小 1024w (108KB) を除外し、300w (15KB) は残す。
$sources = array(
	1672 => karukeep_test_make_source( 1672, 'photo.webp' ),
	1024 => karukeep_test_make_source( 1024, 'photo-1024x576.webp' ),
	300  => karukeep_test_make_source( 300, 'photo-300x169.webp' ),
);
$filtered = karukeep_filter_srcset_candidates(
	$sources,
	array(
		1672 => 82600,
		1024 => 108000,
		300  => 15000,
	)
);
karukeep_test_assert(
	array( 1672, 300 ) === array_keys( $filtered ),
	'実例再現: 元画像より重い 1024w を除外し 1672w と 300w を維持',
	$results
);

// 2. 縮小画像同士の容量逆転: 1600w(200KB), 1024w(90KB), 768w(110KB), 300w(40KB)。
$sources = array(
	1600 => karukeep_test_make_source( 1600, 'sample.jpg' ),
	1024 => karukeep_test_make_source( 1024, 'sample-1024x576.jpg' ),
	768  => karukeep_test_make_source( 768, 'sample-768x432.jpg' ),
	300  => karukeep_test_make_source( 300, 'sample-300x169.jpg' ),
);
$filtered = karukeep_filter_srcset_candidates(
	$sources,
	array(
		1600 => 200000,
		1024 => 90000,
		768  => 110000,
		300  => 40000,
	)
);
karukeep_test_assert(
	array( 1600, 1024, 300 ) === array_keys( $filtered ),
	'縮小画像同士の逆転: 1024w より重い 768w を除外',
	$results
);

// 3. 同容量 (>=) の場合は低解像度側を除外。
$sources = array(
	1600 => karukeep_test_make_source( 1600, 'equal.png' ),
	1024 => karukeep_test_make_source( 1024, 'equal-1024x576.png' ),
	300  => karukeep_test_make_source( 300, 'equal-300x169.png' ),
);
$filtered = karukeep_filter_srcset_candidates(
	$sources,
	array(
		1600 => 80000,
		1024 => 80000,
		300  => 20000,
	)
);
karukeep_test_assert(
	array( 1600, 300 ) === array_keys( $filtered ),
	'同容量判定: 同容量の低解像度候補 1024w を除外',
	$results
);

// 4. 健全な単調減少は全候補を維持。
$filtered = karukeep_filter_srcset_candidates(
	$sources,
	array(
		1600 => 120000,
		1024 => 70000,
		300  => 18000,
	)
);
karukeep_test_assert(
	array( 1600, 1024, 300 ) === array_keys( $filtered ),
	'正常系: 容量が単調減少していれば全候補を維持',
	$results
);

// 5. 中間に容量不明候補があるケース: 不明候補は残し、下位の逆転候補のみ除外。
$sources = array(
	1600 => karukeep_test_make_source( 1600, 'mix.avif' ),
	1200 => karukeep_test_make_source( 1200, 'mix-1200x675.avif' ),
	1024 => karukeep_test_make_source( 1024, 'mix-1024x576.avif' ),
	300  => karukeep_test_make_source( 300, 'mix-300x169.avif' ),
);
$filtered = karukeep_filter_srcset_candidates(
	$sources,
	array(
		1600 => 80000,
		1024 => 100000,
		300  => 20000,
	)
);
karukeep_test_assert(
	array( 1600, 1200, 300 ) === array_keys( $filtered ),
	'部分欠損（中間）: 容量不明の 1200w を維持しつつ 1024w を除外',
	$results
);

// 6. 最大幅が容量不明のケース: 最大幅は残し、下位同士の逆転を判定。
$filtered = karukeep_filter_srcset_candidates(
	$sources,
	array(
		1200 => 90000,
		1024 => 110000,
		300  => 20000,
	)
);
karukeep_test_assert(
	array( 1600, 1200, 300 ) === array_keys( $filtered ),
	'部分欠損（最大幅）: 1600w を維持しつつ 1200w より重い 1024w を除外',
	$results
);

// 7. すべて容量不明または 0 以下の場合はそのまま維持。
$filtered = karukeep_filter_srcset_candidates(
	$sources,
	array(
		1600 => 0,
		1200 => -10,
	)
);
karukeep_test_assert(
	array( 1600, 1200, 1024, 300 ) === array_keys( $filtered ),
	'異常値・全欠損: 0 や負数の容量は無視して全候補を維持',
	$results
);

// 8. `x` 記述子混在時は `x` 記述子を除外しない。
$sources_with_x = array(
	1600 => karukeep_test_make_source( 1600, 'retina.webp', 'w' ),
	1024 => karukeep_test_make_source( 1024, 'retina-1024x576.webp', 'w' ),
	'2x' => karukeep_test_make_source( 2, 'retina-2x.webp', 'x' ),
);
$filtered = karukeep_filter_srcset_candidates(
	$sources_with_x,
	array(
		1600 => 50000,
		1024 => 90000,
		'2x' => 120000,
	)
);
karukeep_test_assert(
	array( 1600, '2x' ) === array_keys( $filtered ),
	'非 w 記述子: x 記述子候補を安全に維持',
	$results
);

// 9. メタデータ filesize 優先（wp_filesize を一切呼ばない）。
karukeep_test_reset_state();
$image_meta = array(
	'width'    => 1672,
	'height'   => 941,
	'file'     => '2026/12/photo.webp',
	'filesize' => 82600,
	'sizes'    => array(
		'large'     => array(
			'file'     => 'photo-1024x576.webp',
			'width'    => 1024,
			'height'   => 576,
			'filesize' => 108000,
		),
		'medium'    => array(
			'file'     => 'photo-300x169.webp',
			'width'    => 300,
			'height'   => 169,
			'filesize' => 15000,
		),
		'thumbnail' => array(
			'file'     => 'photo-150x150.webp',
			'width'    => 150,
			'height'   => 150,
			'filesize' => 9000,
		),
	),
);
$sources = array(
	1672 => karukeep_test_make_source( 1672, 'photo.webp' ),
	1024 => karukeep_test_make_source( 1024, 'photo-1024x576.webp' ),
	300  => karukeep_test_make_source( 300, 'photo-300x169.webp' ),
);
$filtered = karukeep_filter_image_srcset( $sources, array( 1024, 576 ), $sources[1024]['url'], $image_meta, 101 );
karukeep_test_assert(
	array( 1672, 300 ) === array_keys( $filtered ) && 0 === count( $GLOBALS['karukeep_test_stub']['filesize_calls'] ),
	'メタデータ優先: wp_filesize を呼ばずに 1024w を除外',
	$results
);

// 10. メタデータ欠損時のフォールバック、キャッシュ、未使用クロップ除外、外部 CDN 保護。
karukeep_test_reset_state();
$GLOBALS['karukeep_test_stub']['attached_files'][202] = '/var/www/uploads/2026/12/legacy.png';
$GLOBALS['karukeep_test_stub']['filesizes']           = array(
	'/var/www/uploads/2026/12/legacy.png'          => 60000,
	'/var/www/uploads/2026/12/legacy-1024x576.png' => 95000,
	'/var/www/uploads/2026/12/legacy-300x169.png'  => 14000,
	'/var/www/uploads/2026/12/legacy-150x150.png'  => 8000,
);
$legacy_meta = array(
	'width'  => 1600,
	'height' => 900,
	'file'   => '2026/12/legacy.png',
	'sizes'  => array(
		'large'     => array(
			'file'   => 'legacy-1024x576.png',
			'width'  => 1024,
			'height' => 576,
		),
		'medium'    => array(
			'file'   => 'legacy-300x169.png',
			'width'  => 300,
			'height' => 169,
		),
		'thumbnail' => array(
			'file'   => 'legacy-150x150.png',
			'width'  => 150,
			'height' => 150,
		),
	),
);
$legacy_sources = array(
	1600 => karukeep_test_make_source( 1600, 'legacy.png' ),
	1024 => karukeep_test_make_source( 1024, 'legacy-1024x576.png' ),
	500  => karukeep_test_make_source( 500, 'https://cdn.example.net/dynamic/legacy-500.png' ),
	300  => karukeep_test_make_source( 300, 'legacy-300x169.png' ),
);
$first_run  = karukeep_filter_image_srcset( $legacy_sources, array( 1024, 576 ), $legacy_sources[1024]['url'], $legacy_meta, 202 );
$second_run = karukeep_filter_image_srcset( $legacy_sources, array( 1024, 576 ), $legacy_sources[1024]['url'], $legacy_meta, 202 );
karukeep_test_assert(
	array( 1600, 500, 300 ) === array_keys( $first_run )
		&& array( 1600, 500, 300 ) === array_keys( $second_run )
		&& 3 === count( $GLOBALS['karukeep_test_stub']['filesize_calls'] ),
	'欠損フォールバック＆キャッシュ: 対象3ファイルのみ初回取得し2回目はキャッシュ利用・CDN候補と未使用クロップを安全扱い',
	$results
);

// 11. クエリ文字列付き URL・URL エンコード日本語ファイル名・-scaled 画像の照合。
karukeep_test_reset_state();
$jp_meta = array(
	'width'          => 2560,
	'height'         => 1440,
	'file'           => '2026/12/写真-scaled.webp',
	'original_image' => '写真.webp',
	'filesize'       => 120000,
	'sizes'          => array(
		'large'  => array(
			'file'     => '写真-1024x576.webp',
			'width'    => 1024,
			'height'   => 576,
			'filesize' => 150000,
		),
		'medium' => array(
			'file'     => '写真-300x169.webp',
			'width'    => 300,
			'height'   => 169,
			'filesize' => 25000,
		),
	),
);
$jp_sources = array(
	2560 => karukeep_test_make_source( 2560, '%E5%86%99%E7%9C%9F-scaled.webp?v=1' ),
	1024 => karukeep_test_make_source( 1024, '%E5%86%99%E7%9C%9F-1024x576.webp?v=1' ),
	300  => karukeep_test_make_source( 300, '%E5%86%99%E7%9C%9F-300x169.webp?v=1' ),
);
$filtered = karukeep_filter_image_srcset( $jp_sources, array( 1024, 576 ), $jp_sources[1024]['url'], $jp_meta, 303 );
karukeep_test_assert(
	array( 2560, 300 ) === array_keys( $filtered ),
	'日本語ファイル名・クエリ文字列・-scaled 画像: 正しく照合し 1024w を除外',
	$results
);

// 12. オフロード環境等でローカルファイル不在（wp_filesize が 0 を返す）の場合は安全に全候補維持。
karukeep_test_reset_state();
$GLOBALS['karukeep_test_stub']['attached_files'][404] = '/var/www/uploads/2026/12/offloaded.jpg';
$offload_meta = array(
	'width'  => 1600,
	'height' => 900,
	'file'   => '2026/12/offloaded.jpg',
	'sizes'  => array(
		'large' => array(
			'file'   => 'offloaded-1024x576.jpg',
			'width'  => 1024,
			'height' => 576,
		),
	),
);
$offload_sources = array(
	1600 => karukeep_test_make_source( 1600, 'offloaded.jpg' ),
	1024 => karukeep_test_make_source( 1024, 'offloaded-1024x576.jpg' ),
);
$filtered = karukeep_filter_image_srcset( $offload_sources, array( 1024, 576 ), $offload_sources[1024]['url'], $offload_meta, 404 );
karukeep_test_assert(
	array( 1600, 1024 ) === array_keys( $filtered ),
	'ローカル不在（wp_filesize = 0）: 誤除外せず全候補を安全に維持',
	$results
);

echo "\nSummary: {$results['passed']} passed, {$results['failed']} failed.\n";

exit( $results['failed'] > 0 ? 1 : 0 );
