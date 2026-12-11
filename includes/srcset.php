<?php
/**
 * レスポンシブ画像（srcset）の候補最適化処理。
 *
 * @package KaruKeep
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * srcset 候補配列から容量逆転した縮小画像の除外。
 *
 * 幅（`w` 記述子）の降順に走査し、より高解像度な候補の最小ファイル容量以上となる
 * 低解像度候補を除外する。容量が不明な候補および `w` 以外の記述子は安全のため維持する。
 *
 * @since 0.1.0
 *
 * @param array $sources         WordPress の srcset 候補配列。
 * @param array $filesize_by_key `$sources` の各キーに対応するファイル容量（バイト）の連想配列。
 * @return array 最適化後の srcset 候補配列。
 */
function karukeep_filter_srcset_candidates( array $sources, array $filesize_by_key ) {
	if ( count( $sources ) < 2 ) {
		return $sources;
	}

	$width_candidates = array();

	foreach ( $sources as $key => $source ) {
		if ( ! is_array( $source ) ) {
			continue;
		}

		if ( ! isset( $source['descriptor'], $source['value'] ) ) {
			continue;
		}

		if ( 'w' !== $source['descriptor'] ) {
			continue;
		}

		$width = (int) $source['value'];

		if ( $width <= 0 ) {
			continue;
		}

		$width_candidates[] = array(
			'key'   => $key,
			'width' => $width,
		);
	}

	if ( count( $width_candidates ) < 2 ) {
		return $sources;
	}

	usort(
		$width_candidates,
		static function ( $a, $b ) {
			return $b['width'] <=> $a['width'];
		}
	);

	$min_filesize = null;

	foreach ( $width_candidates as $candidate ) {
		$key = $candidate['key'];

		if ( ! isset( $filesize_by_key[ $key ] ) ) {
			continue;
		}

		$filesize = (int) $filesize_by_key[ $key ];

		if ( $filesize <= 0 ) {
			continue;
		}

		if ( null !== $min_filesize && $filesize >= $min_filesize ) {
			unset( $sources[ $key ] );
			continue;
		}

		$min_filesize = $filesize;
	}

	return $sources;
}

/**
 * ローカル画像ファイルの容量取得とリクエスト内キャッシュ。
 *
 * 同一リクエスト内での重複したファイルシステム参照を抑えるため、結果を静的配列へ保持する。
 *
 * @since 0.1.0
 *
 * @param string $file_path ファイルの絶対パス。
 * @param bool   $reset     キャッシュを初期化するか（テスト用）。
 * @return int ファイル容量（バイト）。取得できない場合は `0`。
 */
function karukeep_resolve_filesize( $file_path, $reset = false ) {
	static $cache = array();

	if ( $reset ) {
		$cache = array();
	}

	if ( ! is_string( $file_path ) || '' === $file_path ) {
		return 0;
	}

	if ( array_key_exists( $file_path, $cache ) ) {
		return $cache[ $file_path ];
	}

	if ( function_exists( 'wp_filesize' ) ) {
		$size = (int) wp_filesize( $file_path );
	} elseif ( is_file( $file_path ) && is_readable( $file_path ) ) {
		$raw_size = filesize( $file_path );
		$size     = ( false !== $raw_size ) ? (int) $raw_size : 0;
	} else {
		$size = 0;
	}

	$cache[ $file_path ] = ( $size > 0 ) ? $size : 0;

	return $cache[ $file_path ];
}

/**
 * URL からのファイルベース名抽出。
 *
 * クエリ文字列やフラグメントを除いたパス部分からファイル名を取得する。
 *
 * @since 0.1.0
 *
 * @param string $url 画像 URL。
 * @return string ファイルベース名。抽出できない場合は空文字。
 */
function karukeep_extract_basename_from_url( $url ) {
	if ( ! is_string( $url ) || '' === $url ) {
		return '';
	}

	$path = wp_parse_url( $url, PHP_URL_PATH );

	if ( ! is_string( $path ) || '' === $path ) {
		return '';
	}

	return wp_basename( $path );
}

/**
 * 添付ファイルメタデータからのファイル名別情報マップ生成。
 *
 * フルサイズ（`-scaled` を含む `$image_meta['file']`）および各縮小サイズについて、
 * 既知ファイル一覧とメタデータ内の `filesize`（正の整数のみ）を抽出する。
 *
 * @since 0.1.0
 *
 * @param array $image_meta `wp_get_attachment_metadata()` 形式の画像メタデータ。
 * @return array {
 *     ファイルベース名をキーとした情報配列。
 *
 *     @type array $known_files 既知のファイルベース名マップ（`basename => true`）。
 *     @type array $filesizes   メタデータ由来のファイル容量マップ（`basename => int`）。
 * }
 */
function karukeep_build_metadata_file_info( array $image_meta ) {
	$known_files = array();
	$filesizes   = array();

	if ( ! empty( $image_meta['file'] ) && is_string( $image_meta['file'] ) ) {
		$main_basename                 = wp_basename( $image_meta['file'] );
		$known_files[ $main_basename ] = true;

		if ( isset( $image_meta['filesize'] ) && is_numeric( $image_meta['filesize'] ) ) {
			$main_filesize = (int) $image_meta['filesize'];

			if ( $main_filesize > 0 ) {
				$filesizes[ $main_basename ] = $main_filesize;
			}
		}
	}

	if ( ! empty( $image_meta['sizes'] ) && is_array( $image_meta['sizes'] ) ) {
		foreach ( $image_meta['sizes'] as $size_data ) {
			if ( ! is_array( $size_data ) || empty( $size_data['file'] ) || ! is_string( $size_data['file'] ) ) {
				continue;
			}

			$size_basename                 = wp_basename( $size_data['file'] );
			$known_files[ $size_basename ] = true;

			if ( isset( $filesizes[ $size_basename ] ) ) {
				continue;
			}

			if ( isset( $size_data['filesize'] ) && is_numeric( $size_data['filesize'] ) ) {
				$size_filesize = (int) $size_data['filesize'];

				if ( $size_filesize > 0 ) {
					$filesizes[ $size_basename ] = $size_filesize;
				}
			}
		}
	}

	return array(
		'known_files' => $known_files,
		'filesizes'   => $filesizes,
	);
}

/**
 * wp_calculate_image_srcset フィルター用の候補最適化処理。
 *
 * 添付ファイルメタデータの `filesize` を優先利用し、欠損している既知ファイルのみ
 * `wp_filesize()` へフォールバックして容量逆転した縮小画像を除外する。
 *
 * @since 0.1.0
 *
 * @param array  $sources       srcset 候補配列。
 * @param int[]  $size_array    要求された幅と高さの配列。
 * @param string $image_src     画像の `src` URL。
 * @param array  $image_meta    画像のメタデータ配列。
 * @param int    $attachment_id 添付ファイル ID。
 * @return array 最適化後の srcset 候補配列。
 */
function karukeep_filter_image_srcset( $sources, $size_array, $image_src, $image_meta, $attachment_id ) {
	if ( ! is_array( $sources ) || count( $sources ) < 2 ) {
		return $sources;
	}

	if ( ! is_array( $image_meta ) ) {
		return $sources;
	}

	$meta_info   = karukeep_build_metadata_file_info( $image_meta );
	$known_files = $meta_info['known_files'];
	$meta_sizes  = $meta_info['filesizes'];

	if ( empty( $known_files ) ) {
		return $sources;
	}

	$attachment_id   = (int) $attachment_id;
	$upload_dir      = null;
	$filesize_by_key = array();

	foreach ( $sources as $key => $source ) {
		if ( ! is_array( $source ) ) {
			continue;
		}

		if ( ! isset( $source['descriptor'], $source['value'], $source['url'] ) ) {
			continue;
		}

		if ( 'w' !== $source['descriptor'] || (int) $source['value'] <= 0 ) {
			continue;
		}

		$basename = karukeep_extract_basename_from_url( $source['url'] );

		if ( '' === $basename ) {
			continue;
		}

		$matched_basename = '';

		if ( isset( $known_files[ $basename ] ) ) {
			$matched_basename = $basename;
		} else {
			$decoded_basename = rawurldecode( $basename );

			if ( isset( $known_files[ $decoded_basename ] ) ) {
				$matched_basename = $decoded_basename;
			}
		}

		if ( '' === $matched_basename ) {
			continue;
		}

		if ( isset( $meta_sizes[ $matched_basename ] ) ) {
			$filesize_by_key[ $key ] = $meta_sizes[ $matched_basename ];
			continue;
		}

		if ( $attachment_id <= 0 ) {
			continue;
		}

		if ( null === $upload_dir ) {
			$attached_file = get_attached_file( $attachment_id );
			$upload_dir    = ( is_string( $attached_file ) && '' !== $attached_file )
				? trailingslashit( dirname( $attached_file ) )
				: '';
		}

		if ( '' === $upload_dir ) {
			continue;
		}

		$resolved_size = karukeep_resolve_filesize( $upload_dir . $matched_basename );

		if ( $resolved_size > 0 ) {
			$filesize_by_key[ $key ] = $resolved_size;
		}
	}

	if ( count( $filesize_by_key ) < 2 ) {
		return $sources;
	}

	return karukeep_filter_srcset_candidates( $sources, $filesize_by_key );
}
