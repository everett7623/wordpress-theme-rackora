<?php
/**
 * 主题初始化：语言包、编辑器样式、模式分类、Logo 回退与精简输出。
 *
 * @package Rackora
 */

defined( 'ABSPATH' ) || exit;

/**
 * 加载翻译并声明编辑器样式。
 *
 * 区块主题已自动启用 post-thumbnails、responsive-embeds、editor-styles、html5 与
 * automatic-feed-links，这里只补充主题自身需要的部分。
 */
function rackora_setup() {
	load_theme_textdomain( 'rackora', get_template_directory() . '/languages' );

	// 页面的手动摘要用作关于页导语与归档、分类等索引页的简介。
	add_post_type_support( 'page', 'excerpt' );

	add_editor_style(
		array(
			'assets/css/theme.css',
			'assets/css/blocks/post-content.css',
		)
	);
}
add_action( 'after_setup_theme', 'rackora_setup' );

/**
 * 注册主题的区块模式分类。
 */
function rackora_register_pattern_categories() {
	register_block_pattern_category(
		'rackora',
		array(
			'label'       => __( 'Rackora', 'rackora' ),
			'description' => __( 'Layouts and components provided by the Rackora theme.', 'rackora' ),
		)
	);
}
add_action( 'init', 'rackora_register_pattern_categories' );

/**
 * 启用 WordPress 自带的链接管理器，作为友情链接页面的数据来源。
 *
 * 链接分类对应 Halo 版的友链分组。
 */
add_filter( 'pre_option_link_manager_enabled', '__return_true' );

/**
 * 未设置站点 Logo 时回退到主题默认图标，与 Halo 版的 Logo 回退顺序一致。
 *
 * 站点 Logo 区块通过 get_custom_logo() 取图，因此页头、资料卡与关于页都会生效。
 * 不需要 Logo 时，在站点编辑器中移除站点 Logo 区块即可。
 *
 * @param string $html 原始 Logo 标记。
 * @return string
 */
function rackora_custom_logo_fallback( $html ) {
	if ( '' !== $html || is_admin() ) {
		return $html;
	}

	return sprintf(
		'<a href="%1$s" class="custom-logo-link rackora-logo-fallback" rel="home"><img class="custom-logo" src="%2$s" width="64" height="64" alt="%3$s" decoding="async" fetchpriority="high" /></a>',
		esc_url( home_url( '/' ) ),
		esc_url( rackora_mark_url() ),
		esc_attr( rackora_plain_text( get_bloginfo( 'name', 'display' ) ) )
	);
}
add_filter( 'get_custom_logo', 'rackora_custom_logo_fallback' );

/**
 * 为站点 Logo 标记注入深色模式替代图片，由 CSS 根据当前配色自动切换。
 *
 * 继承浅色图片的 alt（避免首页空 alt 被覆盖成重复站点名）、fetchpriority 与缺失时的固有尺寸，
 * 降低深色模式下的水平布局偏移（CLS）。
 *
 * @param string      $html          原始 Logo HTML。
 * @param string      $dark_logo_url 深色模式 Logo 地址。
 * @param string|null $alt           替代文本，为 null 时继承浅色图片 alt。
 * @param int         $width         深色 Logo 固有宽度（像素），为 0 时回退继承浅色图片。
 * @param int         $height        深色 Logo 固有高度（像素），为 0 时回退继承浅色图片。
 * @return string
 */
function rackora_inject_dark_logo_markup( $html, $dark_logo_url, $alt = null, $width = 0, $height = 0 ) {
	$html          = (string) $html;
	$dark_logo_url = rackora_sanitize_http_url( $dark_logo_url );
	if ( '' === $html || '' === $dark_logo_url || false !== strpos( $html, 'rackora-logo-dark' ) ) {
		return $html;
	}

	if ( ! preg_match( '/<img\b[^>]*>/i', $html, $match ) ) {
		return $html;
	}

	$light_img = $match[0];
	if ( preg_match( '/\bclass=(["\'])(.*?)\1/i', $light_img ) ) {
		$marked_light = preg_replace( '/\bclass=(["\'])(.*?)\1/i', 'class=$1$2 rackora-logo-light$1', $light_img, 1 );
	} else {
		$marked_light = preg_replace( '/^<img\b/i', '<img class="rackora-logo-light"', $light_img, 1 );
	}

	if ( null === $alt ) {
		$alt = preg_match( '/\balt=(["\'])(.*?)\1/i', $light_img, $alt_match )
			? html_entity_decode( $alt_match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' )
			: '';
	}

	$width  = (int) $width;
	$height = (int) $height;
	if ( $width <= 0 && preg_match( '/\bwidth=(["\'])(\d+)\1/i', $light_img, $w_match ) ) {
		$width = (int) $w_match[2];
	}
	if ( $height <= 0 && preg_match( '/\bheight=(["\'])(\d+)\1/i', $light_img, $h_match ) ) {
		$height = (int) $h_match[2];
	}

	$extra = '';
	if ( $width > 0 ) {
		$extra .= sprintf( ' width="%d"', $width );
	}
	if ( $height > 0 ) {
		$extra .= sprintf( ' height="%d"', $height );
	}
	if ( preg_match( '/\bfetchpriority=(["\'])(high|low|auto)\1/i', $light_img, $fp_match ) ) {
		$extra .= sprintf( ' fetchpriority="%s"', esc_attr( strtolower( $fp_match[2] ) ) );
	}

	$dark_img = sprintf(
		'<img class="custom-logo rackora-logo-dark" src="%1$s"%2$s alt="%3$s" decoding="async" />',
		esc_url( $dark_logo_url ),
		$extra,
		esc_attr( (string) $alt )
	);

	return str_replace( $light_img, $marked_light . $dark_img, $html );
}

/**
 * 前台输出站点 Logo 时自动附加可选的深色模式 Logo。
 *
 * @param string $html 原始 Logo 标记。
 * @return string
 */
function rackora_custom_logo_dark_variant( $html ) {
	if ( '' === $html || is_admin() ) {
		return $html;
	}

	$dark_logo = rackora_sanitize_http_url( rackora_option( 'dark_logo' ) );
	if ( '' === $dark_logo ) {
		return $html;
	}

	$width  = 0;
	$height = 0;
	if ( function_exists( 'attachment_url_to_postid' ) && function_exists( 'rackora_attachment_image_meta' ) ) {
		$dark_id = (int) attachment_url_to_postid( $dark_logo );
		if ( $dark_id > 0 ) {
			$meta   = rackora_attachment_image_meta( $dark_id );
			$width  = $meta['width'];
			$height = $meta['height'];
		}
	}

	return rackora_inject_dark_logo_markup( $html, $dark_logo, null, $width, $height );
}
add_filter( 'get_custom_logo', 'rackora_custom_logo_dark_variant', 20 );

/**
 * 页面变更时刷新 Rackora 页面模板的映射缓存（忽略非页面内容变更）。
 *
 * @param int          $post_id 内容 ID。
 * @param WP_Post|null $post    内容对象（deleted_post 钩子提供）。
 */
function rackora_flush_template_page_cache( $post_id = 0, $post = null ) {
	$post_type = $post instanceof WP_Post ? $post->post_type : ( $post_id ? (string) get_post_type( $post_id ) : '' );
	if ( '' !== $post_type && 'page' !== $post_type ) {
		return;
	}
	rackora_template_page_map( true );
}
add_action( 'save_post_page', 'rackora_flush_template_page_cache', 10, 2 );
add_action( 'deleted_post', 'rackora_flush_template_page_cache', 10, 2 );
add_action( 'trashed_post', 'rackora_flush_template_page_cache' );
add_action( 'untrashed_post', 'rackora_flush_template_page_cache' );

/**
 * 页面模板元数据单独变更时刷新映射缓存。
 *
 * @param int|string $meta_id   元数据行 ID。
 * @param int        $object_id 文章 ID。
 * @param string     $meta_key  元数据键名。
 */
function rackora_flush_template_page_cache_on_meta( $meta_id, $object_id, $meta_key ) {
	if ( '_wp_page_template' === $meta_key ) {
		rackora_template_page_map( true );
	}
}
add_action( 'added_post_meta', 'rackora_flush_template_page_cache_on_meta', 10, 3 );
add_action( 'updated_post_meta', 'rackora_flush_template_page_cache_on_meta', 10, 3 );
add_action( 'deleted_post_meta', 'rackora_flush_template_page_cache_on_meta', 10, 3 );

/**
 * 未设置站点图标时输出主题 SVG 图标作为 favicon。
 */
function rackora_favicon_fallback() {
	if ( has_site_icon() ) {
		return;
	}
	printf(
		'<link rel="icon" type="image/svg+xml" href="%s" />' . "\n",
		esc_url( rackora_mark_url() )
	);
}
add_action( 'wp_head', 'rackora_favicon_fallback', 99 );

/**
 * 摘要结尾使用省略号，与文章卡片的两行截断配合。
 *
 * @return string
 */
function rackora_excerpt_more() {
	return '…';
}
add_filter( 'excerpt_more', 'rackora_excerpt_more' );

/**
 * 移除表情检测脚本与样式：现代浏览器均原生支持 emoji，可减少每页的内联脚本。
 *
 * 需要旧版表情图片回退时，用 add_filter( 'rackora_disable_emoji', '__return_false' ) 恢复。
 */
function rackora_disable_emoji() {
	if ( ! apply_filters( 'rackora_disable_emoji', true ) ) {
		return;
	}
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	add_filter( 'emoji_svg_url', '__return_false' );
}
add_action( 'init', 'rackora_disable_emoji' );
