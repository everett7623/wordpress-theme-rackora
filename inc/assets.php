<?php
/**
 * 前台资源：样式、脚本模块、配色预渲染脚本与按需加载的核心区块样式。
 *
 * @package Rackora
 */

defined( 'ABSPATH' ) || exit;

/**
 * 当前生效的默认配色：auto、light 或 dark。
 *
 * @return string
 */
function rackora_color_scheme() {
	$scheme = rackora_option( 'color_scheme' );
	return in_array( $scheme, array( 'auto', 'light', 'dark' ), true ) ? $scheme : 'auto';
}

/**
 * 在 <html> 上声明默认配色，供 CSS 与配色切换脚本读取。
 *
 * @param string $output  语言属性。
 * @param string $doctype 文档类型。
 * @return string
 */
function rackora_language_attributes( $output, $doctype ) {
	if ( is_admin() || is_feed() || 'html' !== $doctype ) {
		return $output;
	}
	return $output . ' data-color-scheme="' . esc_attr( rackora_color_scheme() ) . '"';
}
add_filter( 'language_attributes', 'rackora_language_attributes', 10, 2 );

/**
 * 加载全局样式与脚本模块。
 *
 * 脚本按 Script Modules 注册，模块间通过 WordPress 生成的 import map 互相引用，
 * 每个文件都带版本号；代码高亮库为动态依赖，只在正文含代码块时下载。
 */
function rackora_enqueue_assets() {
	$version = RACKORA_VERSION;

	wp_enqueue_style( 'rackora-theme', get_theme_file_uri( 'assets/css/theme.css' ), array(), $version );

	wp_register_script_module( 'rackora/shared', get_theme_file_uri( 'assets/js/shared.js' ), array(), $version );
	wp_enqueue_script_module( 'rackora/theme', get_theme_file_uri( 'assets/js/theme.js' ), array( 'rackora/shared' ), $version );

	// 目录、代码高亮、阅读计数与分享栏脚本仅加载于单篇内容（文章与页面）。
	if ( ! is_singular() ) {
		return;
	}

	wp_register_script_module( 'rackora/highlight', get_theme_file_uri( 'assets/vendor/highlight.min.js' ), array(), $version );
	wp_register_script_module( 'rackora/post-toc', get_theme_file_uri( 'assets/js/post-toc.js' ), array( 'rackora/shared' ), $version );
	wp_register_script_module(
		'rackora/post-code',
		get_theme_file_uri( 'assets/js/post-code.js' ),
		array(
			'rackora/shared',
			array(
				'id'     => 'rackora/highlight',
				'import' => 'dynamic',
			),
		),
		$version
	);
	wp_enqueue_script_module(
		'rackora/post',
		get_theme_file_uri( 'assets/js/post.js' ),
		array( 'rackora/shared', 'rackora/post-toc', 'rackora/post-code' ),
		$version
	);
}
// 晚于全局样式（优先级 10）加载，同等优先级的选择器以主题样式为准。
add_action( 'wp_enqueue_scripts', 'rackora_enqueue_assets', 20 );

/**
 * 核心区块按需样式清单（与 assets/css/blocks/*.css 保持一致，由 scripts/validate-theme.mjs 校验）。
 *
 * @return string[]
 */
function rackora_core_block_style_slugs() {
	return array(
		'breadcrumbs',
		'categories',
		'comments',
		'navigation',
		'post-content',
		'post-navigation-link',
		'post-terms',
		'search',
		'social-links',
		'tag-cloud',
	);
}

/**
 * 按需加载核心区块的主题样式：assets/css/blocks/{name}.css 对应 core/{name}，
 * 只有页面实际渲染该区块时才输出。
 */
function rackora_enqueue_core_block_styles() {
	foreach ( rackora_core_block_style_slugs() as $name ) {
		wp_enqueue_block_style(
			'core/' . $name,
			array(
				'handle' => 'rackora-core-' . $name,
				'src'    => get_theme_file_uri( 'assets/css/blocks/' . $name . '.css' ),
				'path'   => get_theme_file_path( 'assets/css/blocks/' . $name . '.css' ),
				'ver'    => RACKORA_VERSION,
			)
		);
	}
}
add_action( 'init', 'rackora_enqueue_core_block_styles' );

/**
 * 读取当前生效风格变体（或全局样式自定义）的浅色纸面色，供 theme-color 使用。
 *
 * @return string 十六进制颜色值。
 */
function rackora_light_paper_color() {
	if ( function_exists( 'wp_get_global_settings' ) ) {
		$palettes = wp_get_global_settings( array( 'color', 'palette' ) );
		if ( is_array( $palettes ) ) {
			foreach ( array( 'custom', 'theme' ) as $origin ) {
				if ( empty( $palettes[ $origin ] ) || ! is_array( $palettes[ $origin ] ) ) {
					continue;
				}
				foreach ( $palettes[ $origin ] as $item ) {
					if ( is_array( $item ) && isset( $item['slug'], $item['color'] ) && 'paper' === $item['slug'] ) {
						$hex = sanitize_hex_color( (string) $item['color'] );
						if ( $hex ) {
							return $hex;
						}
					}
				}
			}
		}
	}
	return '#f4f6f4';
}

/**
 * 在样式之前恢复访客上次选择的配色并同步浏览器状态栏颜色，避免首屏闪烁。
 */
function rackora_print_color_scheme_script() {
	$light_color   = rackora_light_paper_color();
	$default_color = 'dark' === rackora_color_scheme() ? '#111312' : $light_color;
	printf( '<meta name="theme-color" content="%s" />' . "\n", esc_attr( $default_color ) );

	$script = sprintf(
		'(function(){try{var d=document.documentElement,s=localStorage.getItem("rackora-color-scheme");if(s==="light"||s==="dark"){d.setAttribute("data-color-scheme",s);}var m=document.querySelector(\'meta[name="theme-color"]\');if(m){var c=d.getAttribute("data-color-scheme"),k=c==="dark"||(c!=="light"&&window.matchMedia("(prefers-color-scheme: dark)").matches);m.setAttribute("content",k?"#111312":%s);}}catch(e){}})();',
		wp_json_encode( $light_color )
	);
	wp_print_inline_script_tag( $script, array( 'id' => 'rackora-color-scheme' ) );
}
add_action( 'wp_head', 'rackora_print_color_scheme_script', 2 );

/**
 * 预加载正文字体，缩短首屏文字的替换时间。
 */
function rackora_preload_fonts() {
	printf(
		'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin />' . "\n",
		esc_url( get_theme_file_uri( 'assets/fonts/ibm-plex-sans-latin-400-normal.woff2' ) )
	);
}
add_action( 'wp_head', 'rackora_preload_fonts', 3 );

/**
 * 输出前台脚本配置：按页面类型精简输出界面文案与阅读计数接口。
 */
function rackora_print_script_config() {
	$i18n = array(
		'switchToLight' => __( 'Switch to light mode', 'rackora' ),
		'switchToDark'  => __( 'Switch to dark mode', 'rackora' ),
	);

	$config = array(
		'i18n' => $i18n,
	);

	if ( is_singular() ) {
		$post_id     = (int) get_queried_object_id();
		$track_views = $post_id > 0 && rackora_views_trackable( $post_id );

		$config['postId']     = $post_id;
		$config['trackViews'] = $track_views;
		if ( $track_views ) {
			$config['restUrl'] = esc_url_raw( rest_url( 'rackora/v1/views/' ) );
			if ( is_user_logged_in() ) {
				$config['nonce'] = wp_create_nonce( 'wp_rest' );
			}
		}

		$config['i18n'] = array_merge(
			$i18n,
			array(
				'section'      => __( 'Section', 'rackora' ),
				/* translators: %s: heading text. */
				'linkTo'       => __( 'Copy link to %s', 'rackora' ),
				'contents'     => __( 'Contents', 'rackora' ),
				'onThisPage'   => __( 'On this page', 'rackora' ),
				'close'        => __( 'Close', 'rackora' ),
				'copyCode'        => __( 'Copy code', 'rackora' ),
				'copy'            => __( 'Copy', 'rackora' ),
				'copied'          => __( 'Copied', 'rackora' ),
				'copyFailed'      => __( 'Copy failed', 'rackora' ),
				/* translators: %s: number of lines in a code block. */
				'linesCount'      => __( '%s lines', 'rackora' ),
				'expandCode'      => __( 'Expand code', 'rackora' ),
				'collapseCode'    => __( 'Collapse code', 'rackora' ),
				'linkCopied'      => __( 'Link copied', 'rackora' ),
				'productTable'    => __( 'Product comparison table', 'rackora' ),
				'dataTable'       => __( 'Data table', 'rackora' ),
				'sponsored'       => __( 'Sponsored', 'rackora' ),
				'zoomImage'       => __( 'View larger image', 'rackora' ),
				'viewOriginal'    => __( 'View original', 'rackora' ),
				'imageLoadFailed' => __( 'Failed to load image', 'rackora' ),
			)
		);
	}

	wp_print_inline_script_tag(
		wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
		array(
			'type' => 'application/json',
			'id'   => 'rackora-config',
		)
	);
}
add_action( 'wp_head', 'rackora_print_script_config', 4 );

/**
 * 文章与页面顶部的阅读进度条。
 */
function rackora_render_reading_progress() {
	if ( is_singular( 'post' ) && ! post_password_required() ) {
		echo '<div class="reading-progress" aria-hidden="true"><span data-reading-progress></span></div>';
	}
}
add_action( 'wp_body_open', 'rackora_render_reading_progress' );

/**
 * 全站返回顶部按钮。
 */
function rackora_render_back_to_top() {
	printf(
		'<button class="back-to-top" type="button" title="%1$s" aria-label="%1$s" data-back-to-top>%2$s</button>',
		esc_attr__( 'Back to top', 'rackora' ),
		rackora_icon( 'chevron-up' ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- 静态内联 SVG。
	);
}
add_action( 'wp_footer', 'rackora_render_back_to_top' );
