<?php
/**
 * 元画像より容量が大きいWebP縮小画像の削除
 *
 * @param array  $metadata      画像メタデータ
 * @param int    $attachment_id 添付ファイルID
 * @param string $context       メタデータ生成処理
 * @return array 処理後の画像メタデータ
 */
function mishou_remove_larger_webp_subsizes($metadata, $attachment_id, $context)
{
    if (
        get_post_mime_type($attachment_id) !== 'image/webp' ||
        empty($metadata['sizes']) ||
        !is_array($metadata['sizes'])
    ) {
        return $metadata;
    }

    $original_path = get_attached_file($attachment_id);

    if (!$original_path || !is_file($original_path)) {
        return $metadata;
    }

    $original_filesize = wp_filesize($original_path);

    if (!$original_filesize) {
        return $metadata;
    }

    $upload_directory = dirname($original_path);

    foreach ($metadata['sizes'] as $size_name => $size_data) {
        if (empty($size_data['file'])) {
            continue;
        }

        $subsize_path = trailingslashit($upload_directory)
            . wp_basename($size_data['file']);

        if (!is_file($subsize_path)) {
            continue;
        }

        $subsize_filesize = wp_filesize($subsize_path);

        if (
            $subsize_filesize !== false &&
            $subsize_filesize >= $original_filesize
        ) {
            wp_delete_file($subsize_path);
            unset($metadata['sizes'][$size_name]);
        }
    }

    return $metadata;
}

add_filter(
    'wp_generate_attachment_metadata',
    'mishou_remove_larger_webp_subsizes',
    10,
    3
);
