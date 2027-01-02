<?php
/**
 * 通用辅助函数：设置读取、图标、链接、计数与文案。
 *
 * @package Rackora
 */

defined( 'ABSPATH' ) || exit;

/**
 * 主题设置默认值（外观 → Rackora）。
 *
 * 只保存 WordPress 没有原生位置的选项；配色、字体、版宽在「样式」中调整，
 * 页面结构在站点编辑器中调整。
 *
 * @return array<string, mixed>
 */
function rackora_settings_defaults() {
	static $defaults = null;
	if ( is_array( $defaults ) ) {
		return $defaults;
	}

	$social = array();
	foreach ( array_keys( rackora_social_platforms() ) as $key ) {
		$social[ $key ] = '';
	}

	$defaults = array(
		'color_scheme'        => 'auto',
		'dark_logo'           => '',
		'views_enabled'       => true,
		'views_posts_only'    => false,
		'launch_date'         => '',
		'icp_number'          => '',
		'icp_url'             => 'https://beian.miit.gov.cn/',
		'psb_number'          => '',
		'psb_url'             => '',
		'license_name'        => 'CC BY-NC-SA 4.0',
		'license_url'         => 'https://creativecommons.org/licenses/by-nc-sa/4.0/',
		'share_targets'       => array( 'twitter', 'facebook', 'linkedin', 'reddit', 'telegram', 'whatsapp', 'weibo', 'email' ),
		'share_copy'          => true,
		'ad_disclosure'       => '',
		'seo_enabled'         => true,
		'seo_description'     => '',
		'noindex_tags'        => true,
		'noindex_archives'    => true,
		'google_verification' => '',
		'bing_verification'   => '',
		'baidu_verification'  => '',
		'organization_name'   => '',
		'organization_logo'   => '',
		'about_url'           => '',
		'social_profiles'     => $social,
		'social_other'        => '',
		'analytics_enabled'          => false,
		'analytics_exclude_logged_in' => true,
		'ga4_id'                     => '',
		'clarity_id'          => '',
		'baidu_analytics_id'  => '',
	);

	return $defaults;
}

/**
 * 社交主页预设平台（用于设置页与 Organization sameAs）。
 *
 * @return array<string, string> 平台键 => 显示名。
 */
function rackora_social_platforms() {
	return array(
		'github'    => 'GitHub',
		'x'         => 'X',
		'weibo'     => __( 'Weibo', 'rackora' ),
		'bilibili'  => 'Bilibili',
		'zhihu'     => __( 'Zhihu', 'rackora' ),
		'telegram'  => 'Telegram',
		'youtube'   => 'YouTube',
		'mastodon'  => 'Mastodon',
		'linkedin'  => 'LinkedIn',
	);
}

/**
 * 根据 URL 猜测社交平台键，无法识别时返回空字符串。
 *
 * @param string $url 完整地址。
 * @return string
 */
function rackora_guess_social_platform( $url ) {
	$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
	$host = preg_replace( '/^www\./', '', $host );

	$map = array(
		'github.com'        => 'github',
		'x.com'             => 'x',
		'twitter.com'       => 'x',
		'weibo.com'         => 'weibo',
		'bilibili.com'      => 'bilibili',
		'space.bilibili.com'=> 'bilibili',
		'zhihu.com'         => 'zhihu',
		't.me'              => 'telegram',
		'telegram.me'       => 'telegram',
		'youtube.com'       => 'youtube',
		'youtu.be'          => 'youtube',
		'linkedin.com'      => 'linkedin',
	);

	if ( isset( $map[ $host ] ) ) {
		return $map[ $host ];
	}

	if ( false !== strpos( $host, 'mastodon.' ) || preg_match( '/^mastodon\./', $host ) ) {
		return 'mastodon';
	}

	return '';
}

/**
 * Organization sameAs 地址列表：预设平台 + 其他 + 旧版 same_as 兼容。
 *
 * @return string[]
 */
function rackora_same_as_urls() {
	$urls     = array();
	$profiles = rackora_option( 'social_profiles' );
	if ( ! is_array( $profiles ) ) {
		$profiles = array();
	}

	foreach ( array_keys( rackora_social_platforms() ) as $key ) {
		$url = isset( $profiles[ $key ] ) ? trim( (string) $profiles[ $key ] ) : '';
		if ( '' !== $url ) {
			$urls[] = $url;
		}
	}

	$other = (string) rackora_option( 'social_other' );
	foreach ( preg_split( '/\r\n|\r|\n/', $other ) as $line ) {
		$line = trim( $line );
		if ( '' !== $line ) {
			$urls[] = $line;
		}
	}

	// 旧版「每行一个」文本框：尚未迁移到预设槽时继续输出。
	if ( ! $urls ) {
		$saved = get_option( 'rackora_settings', array() );
		if ( is_array( $saved ) && ! empty( $saved['same_as'] ) ) {
			foreach ( preg_split( '/\r\n|\r|\n/', (string) $saved['same_as'] ) as $line ) {
				$line = trim( $line );
				if ( '' !== $line ) {
					$urls[] = $line;
				}
			}
		}
	}

	$urls = array_values(
		array_unique(
			array_filter(
				array_map( 'esc_url_raw', $urls ),
				static function ( $url ) {
					return (bool) preg_match( '#^https?://#i', $url );
				}
			)
		)
	);

	return $urls;
}

/**
 * 读取单个主题设置，未保存时回退到默认值（请求内静态缓存，设置更新时自动重置）。
 *
 * @param string $key   设置键名。
 * @param bool   $reset 是否清空请求内静态缓存。
 * @return mixed
 */
function rackora_option( $key, $reset = false ) {
	static $saved = null;

	if ( $reset ) {
		$saved = null;
		return null;
	}

	if ( null === $saved ) {
		$raw   = get_option( 'rackora_settings', array() );
		$saved = is_array( $raw ) ? $raw : array();
	}

	if ( array_key_exists( $key, $saved ) ) {
		return $saved[ $key ];
	}

	$defaults = rackora_settings_defaults();
	return isset( $defaults[ $key ] ) ? $defaults[ $key ] : null;
}

/**
 * 主题设置增删改时清空请求内静态缓存。
 */
function rackora_flush_option_cache() {
	rackora_option( '', true );
}
add_action( 'add_option_rackora_settings', 'rackora_flush_option_cache' );
add_action( 'update_option_rackora_settings', 'rackora_flush_option_cache' );
add_action( 'delete_option_rackora_settings', 'rackora_flush_option_cache' );

/**
 * 输出内联 Lucide 图标。
 *
 * @param string $name 图标名。
 * @param int    $size 显示尺寸（像素）。
 * @return string
 */
function rackora_icon( $name, $size = 18 ) {
	$nodes = rackora_icon_nodes();
	if ( ! isset( $nodes[ $name ] ) ) {
		return '';
	}

	return sprintf(
		'<svg class="rackora-icon" xmlns="http://www.w3.org/2000/svg" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%2$s</svg>',
		(int) $size,
		$nodes[ $name ]
	);
}

/**
 * 主题默认图标地址，用于 Logo、站点图标与结构化数据的最终回退。
 *
 * @return string
 */
function rackora_mark_url() {
	return get_theme_file_uri( 'assets/images/rackora-mark.svg' );
}

/**
 * 站点 Logo 图片地址：站点 Logo → 主题默认图标。
 *
 * @return string
 */
function rackora_site_logo_url() {
	$logo_id = (int) get_theme_mod( 'custom_logo' );
	$logo    = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';
	return $logo ? $logo : rackora_mark_url();
}

/**
 * 批量解析并缓存全部 Rackora 页面模板对应的页面 ID。
 *
 * 优先匹配手动选择了 page-{$template} 模板的已发布页面，其次匹配别名为 $template 的顶层页面。
 *
 * @param bool $reset 是否清空静态与 transient 缓存。
 * @return array<string, int>
 */
function rackora_template_page_map( $reset = false ) {
	static $map = null;

	if ( $reset ) {
		$map = null;
		delete_transient( 'rackora_template_pages' );
		return array();
	}

	if ( is_array( $map ) ) {
		return $map;
	}

	$cached = get_transient( 'rackora_template_pages' );
	if ( is_array( $cached ) ) {
		$map = $cached;
		return $map;
	}

	$templates   = array( 'archives', 'categories', 'tags', 'links', 'about' );
	$map         = array_fill_keys( $templates, 0 );
	$meta_values = array_map(
		static function ( $slug ) {
			return 'page-' . $slug;
		},
		$templates
	);

	$by_template = get_posts(
		array(
			'post_type'        => 'page',
			'post_status'      => 'publish',
			'posts_per_page'   => 20,
			'no_found_rows'    => true,
			'suppress_filters' => false,
			'meta_query'       => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'     => '_wp_page_template',
					'value'   => $meta_values,
					'compare' => 'IN',
				),
			),
		)
	);

	foreach ( $by_template as $page ) {
		$slug = preg_replace( '/^page-/', '', (string) get_page_template_slug( $page->ID ) );
		if ( isset( $map[ $slug ] ) && 0 === $map[ $slug ] ) {
			$map[ $slug ] = (int) $page->ID;
		}
	}

	$missing = array_keys(
		array_filter(
			$map,
			static function ( $id ) {
				return 0 === $id;
			}
		)
	);

	if ( $missing ) {
		$by_slug = get_posts(
			array(
				'post_type'        => 'page',
				'post_status'      => 'publish',
				'posts_per_page'   => count( $missing ),
				'post_name__in'    => $missing,
				'post_parent'      => 0,
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);
		foreach ( $by_slug as $page ) {
			$slug = (string) $page->post_name;
			if ( isset( $map[ $slug ] ) && 0 === $map[ $slug ] ) {
				$map[ $slug ] = (int) $page->ID;
			}
		}
	}

	set_transient( 'rackora_template_pages', $map, DAY_IN_SECONDS );
	return $map;
}

/**
 * 查找使用指定 Rackora 页面模板的已发布页面。
 *
 * 优先匹配手动选择了 page-{$template} 模板的页面，其次匹配别名为 $template 的页面
 * （模板层级会自动为其套用 page-{$template}）。
 *
 * @param string $template 模板名：archives、categories、tags、links、about。
 * @return int 页面 ID，未找到时为 0。
 */
function rackora_template_page_id( $template ) {
	$map = rackora_template_page_map();
	return isset( $map[ $template ] ) ? (int) $map[ $template ] : 0;
}

/**
 * 指定 Rackora 页面模板对应页面的链接，未创建时返回空字符串。
 *
 * @param string $template 模板名。
 * @return string
 */
function rackora_template_page_url( $template ) {
	$page_id = rackora_template_page_id( $template );
	return $page_id ? (string) get_permalink( $page_id ) : '';
}

/**
 * 判断当前页面是否使用了指定的 Rackora 页面模板。
 *
 * @param string $template 模板名。
 * @return bool
 */
function rackora_is_template_page( $template ) {
	if ( ! is_page() ) {
		return false;
	}
	return (int) get_queried_object_id() === rackora_template_page_id( $template )
		|| 'page-' . $template === get_page_template_slug( get_queried_object_id() );
}

/**
 * 当前分页页码（从 1 开始）。
 *
 * @return int
 */
function rackora_current_page() {
	return max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
}

/**
 * 为列表页地址追加分页段，兼容朴素链接与固定链接。
 *
 * @param string $base  第 1 页地址。
 * @param int    $paged 目标页码。
 * @return string
 */
function rackora_paged_url( $base, $paged ) {
	global $wp_rewrite;

	$paged = (int) $paged;
	if ( $paged <= 1 || '' === $base ) {
		return $base;
	}

	if ( $wp_rewrite->using_permalinks() && false === strpos( $base, '?' ) ) {
		return user_trailingslashit( trailingslashit( $base ) . $wp_rewrite->pagination_base . '/' . $paged, 'paged' );
	}

	return add_query_arg( 'paged', $paged, $base );
}

/**
 * 文章的主分类（第一个分类）。
 *
 * @param int $post_id 文章 ID。
 * @return WP_Term|null
 */
function rackora_primary_category( $post_id ) {
	$categories = get_the_category( $post_id );
	return $categories ? $categories[0] : null;
}

/**
 * 去除空白与标签后的正文字符数（请求内按文章 ID 缓存）。
 *
 * @param int|WP_Post|null $post 文章。
 * @return int
 */
function rackora_word_count( $post = null ) {
	$post = get_post( $post );
	if ( ! $post || post_password_required( $post ) ) {
		return 0;
	}

	static $cache = array();
	if ( isset( $cache[ $post->ID ] ) ) {
		return $cache[ $post->ID ];
	}

	$text = wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
	$text = (string) preg_replace( '/\s+/u', '', $text );

	$cache[ $post->ID ] = function_exists( 'mb_strlen' ) ? mb_strlen( $text, 'UTF-8' ) : (int) preg_match_all( '/./u', $text );
	return $cache[ $post->ID ];
}

/**
 * 去除空白后按字符数估算阅读时长（分钟）。
 *
 * 中文界面按每分钟 450 字、其他语言按每分钟 900 字符计算，与 Halo 版保持一致。
 *
 * @param int|WP_Post|null $post 文章。
 * @return int
 */
function rackora_reading_minutes( $post = null ) {
	$post = get_post( $post );
	if ( ! $post || post_password_required( $post ) ) {
		return 0;
	}

	$speed = 0 === strpos( determine_locale(), 'zh' ) ? 450 : 900;

	return max( 1, (int) ceil( rackora_word_count( $post ) / $speed ) );
}

/**
 * 文章是否在发布后被修改过。
 *
 * @param int|WP_Post|null $post 文章。
 * @return bool
 */
function rackora_is_modified( $post = null ) {
	return (int) get_post_modified_time( 'U', true, $post ) > (int) get_post_time( 'U', true, $post );
}

/**
 * 「N 阅读」文案。
 *
 * @param int $count 阅读数。
 * @return string
 */
function rackora_views_label( $count ) {
	/* translators: %s: number of views. */
	return sprintf( _n( '%s view', '%s views', $count, 'rackora' ), number_format_i18n( $count ) );
}

/**
 * 「N 评论」文案。
 *
 * @param int $count 评论数。
 * @return string
 */
function rackora_comments_label( $count ) {
	/* translators: %s: number of comments. */
	return sprintf( _n( '%s comment', '%s comments', $count, 'rackora' ), number_format_i18n( $count ) );
}

/**
 * 「N 篇相关内容」文案。
 *
 * @param int $count 文章数。
 * @return string
 */
function rackora_related_count_label( $count ) {
	/* translators: %s: number of posts. */
	return sprintf( _n( '%s related post', '%s related posts', $count, 'rackora' ), number_format_i18n( $count ) );
}

/**
 * 输出空状态提示。
 *
 * @param string $title       标题。
 * @param string $description 说明。
 * @return string
 */
function rackora_empty_state( $title, $description ) {
	return sprintf(
		'<div class="empty-state"><h2>%1$s</h2><p>%2$s</p></div>',
		esc_html( $title ),
		esc_html( $description )
	);
}

/**
 * 判断当前是否处于编辑器的服务端渲染预览请求中。
 *
 * @return bool
 */
function rackora_is_editor_preview() {
	return defined( 'REST_REQUEST' ) && REST_REQUEST;
}

/**
 * 将可能包含 HTML 标签或字符实体的文本转为规范化纯文本。
 *
 * 用于 meta 标签、JSON-LD、分享链接与使用 esc_html() 输出的标题/摘要，避免二次转义或实体字面量泄露。
 *
 * @param string $text 原始文本。
 * @return string
 */
function rackora_plain_text( $text ) {
	$charset = get_bloginfo( 'charset' );
	$text    = wp_strip_all_tags( (string) $text );
	$text    = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, '' !== $charset ? $charset : 'UTF-8' );
	return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
}

/**
 * 解析当前日期归档的年、月、日（兼容朴素固定链接 ?m=YYYYMMDD）。
 *
 * @return array{year: int, month: int, day: int}
 */
function rackora_date_archive_parts() {
	$year  = (int) get_query_var( 'year' );
	$month = (int) get_query_var( 'monthnum' );
	$day   = (int) get_query_var( 'day' );
	$m     = (string) get_query_var( 'm' );

	if ( ! $year && '' !== $m ) {
		$year  = (int) substr( $m, 0, 4 );
		$month = (int) substr( $m, 4, 2 );
		$day   = (int) substr( $m, 6, 2 );
	}

	return array(
		'year'  => $year,
		'month' => $month,
		'day'   => $day,
	);
}

/**
 * 校验并清洗 http(s) 绝对地址，拒绝普通文本与非 HTTP 协议。
 *
 * esc_url_raw() 会给普通文本自动补全 http://，因此必须先校验完整的协议与主机前缀。
 *
 * @param mixed $url 原始地址。
 * @return string 合法时返回清洗后的地址，否则返回空字符串。
 */
function rackora_sanitize_http_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url || ! preg_match( '#^https?://[^\s/]+#i', $url ) ) {
		return '';
	}
	$clean = esc_url_raw( $url, array( 'http', 'https' ) );
	return preg_match( '#^https?://[^\s/]+#i', $clean ) ? $clean : '';
}

/**
 * 校验 YYYY-MM-DD 格式及日历日期有效性（如拦截 2026-02-31）。
 *
 * @param mixed $value 待校验值。
 * @return bool
 */
function rackora_is_valid_ymd( $value ) {
	$value = trim( (string) $value );
	if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $value, $matches ) ) {
		return false;
	}
	return checkdate( (int) $matches[2], (int) $matches[3], (int) $matches[1] );
}

/**
 * 当前日期归档的干净标题（不含站点名与分页后缀）。
 *
 * @return string
 */
function rackora_date_archive_title() {
	$parts = rackora_date_archive_parts();
	$tz    = wp_timezone();
	if ( $parts['year'] >= 1 && $parts['year'] <= 9999 ) {
		if ( $parts['day'] && checkdate( $parts['month'], $parts['day'], $parts['year'] ) ) {
			$date = new DateTimeImmutable( sprintf( '%04d-%02d-%02d 00:00:00', $parts['year'], $parts['month'], $parts['day'] ), $tz );
			return wp_date( (string) get_option( 'date_format' ), $date->getTimestamp(), $tz );
		}
		if ( $parts['month'] && checkdate( $parts['month'], 1, $parts['year'] ) ) {
			$date = new DateTimeImmutable( sprintf( '%04d-%02d-01 00:00:00', $parts['year'], $parts['month'] ), $tz );
			return wp_date( _x( 'F Y', 'monthly archives date format', 'rackora' ), $date->getTimestamp(), $tz );
		}
	}
	return $parts['year'] ? (string) $parts['year'] : '';
}

/**
 * 将标题文本转为 URL 锚点片段。
 *
 * @param string $text 标题文本。
 * @return string
 */
function rackora_slugify_heading( $text ) {
	$text = rackora_plain_text( $text );
	$text = function_exists( 'mb_strtolower' ) ? mb_strtolower( $text, 'UTF-8' ) : strtolower( $text );
	$text = preg_replace( '/[^\p{L}\p{N}\s-]+/u', '', $text );
	$text = preg_replace( '/[\s_]+/u', '-', $text );
	$text = preg_replace( '/-+/', '-', $text );
	$text = trim( $text, '-' );
	return '' !== $text ? $text : 'section';
}

/**
 * 为 HTML 中的 H2 / H3 注入稳定 id，并返回目录大纲。
 *
 * @param string $html 文章 HTML。
 * @return array{0: string, 1: array<int, array{level: int, id: string, text: string}>}
 */
function rackora_inject_heading_ids( $html ) {
	$outline = array();
	$used    = array();

	$html = preg_replace_callback(
		'/(?:<(pre|script|style|textarea)\b[^>]*>.*?<\/\1>)(*SKIP)(*FAIL)|<h([23])(\s[^>]*)?>(.*?)<\/h\2>/is',
		static function ( $matches ) use ( &$outline, &$used ) {
			$level = (int) $matches[2];
			$attrs = (string) $matches[3];
			$inner = $matches[4];
			$text  = rackora_plain_text( $inner );
			if ( '' === $text ) {
				return $matches[0];
			}

			$id = '';
			if ( preg_match( '/\sid=(["\'])([^"\']+)\1/i', $attrs, $id_match ) ) {
				$id = $id_match[2];
			}

			$base = '' !== $id ? $id : rackora_slugify_heading( $text );
			$candidate = $base;
			$n         = 2;
			while ( isset( $used[ $candidate ] ) ) {
				$candidate = $base . '-' . $n;
				++$n;
			}
			$used[ $candidate ] = true;
			$id                 = $candidate;

			if ( preg_match( '/\sid=/i', $attrs ) ) {
				$attrs = preg_replace( '/\sid=(["\'])[^"\']*\1/i', ' id="' . esc_attr( $id ) . '"', $attrs, 1 );
			} else {
				$attrs .= ' id="' . esc_attr( $id ) . '"';
			}

			$outline[] = array(
				'level' => $level,
				'id'    => $id,
				'text'  => $text,
			);

			return '<h' . $level . $attrs . '>' . $inner . '</h' . $level . '>';
		},
		$html
	);

	return array( $html, $outline );
}

/**
 * 当前文章的目录大纲（请求内缓存，与正文标题 id 共用）。
 *
 * @param int|null $post_id 文章 ID。
 * @return array<int, array{level: int, id: string, text: string}>
 */
function rackora_post_heading_outline( $post_id = null ) {
	$post_id = $post_id ? (int) $post_id : (int) get_the_ID();
	if ( $post_id <= 0 ) {
		return array();
	}

	$post = get_post( $post_id );
	if ( ! $post || post_password_required( $post ) ) {
		return array();
	}

	$global_key = 'rackora_heading_outline_' . $post_id;
	if ( ! empty( $GLOBALS[ $global_key ] ) && is_array( $GLOBALS[ $global_key ] ) ) {
		return $GLOBALS[ $global_key ];
	}

	static $cache = array();
	if ( isset( $cache[ $post_id ] ) ) {
		return $cache[ $post_id ];
	}

	if ( false === stripos( $post->post_content, '<h' ) && false === strpos( $post->post_content, '<!-- wp:block' ) && false === strpos( $post->post_content, '[' ) ) {
		$cache[ $post_id ]      = array();
		$GLOBALS[ $global_key ] = array();
		return array();
	}

	$html = do_blocks( $post->post_content );
	if ( false !== strpos( $html, '[' ) ) {
		$html = do_shortcode( $html );
	}
	if ( false === stripos( $html, '<h' ) ) {
		$cache[ $post_id ]      = array();
		$GLOBALS[ $global_key ] = array();
		return array();
	}

	list( , $outline )     = rackora_inject_heading_ids( $html );
	$cache[ $post_id ]     = $outline;
	$GLOBALS[ $global_key ] = $outline;
	return $outline;
}

/**
 * 按既有大纲顺序为正文 H2 / H3 写入相同 id。
 *
 * @param string                                                               $html    正文 HTML。
 * @param array<int, array{level: int, id: string, text: string}> $outline 大纲。
 * @return string
 */
function rackora_apply_heading_outline_ids( $html, $outline ) {
	$index = 0;
	return preg_replace_callback(
		'/(?:<(pre|script|style|textarea)\b[^>]*>.*?<\/\1>)(*SKIP)(*FAIL)|<h([23])(\s[^>]*)?>(.*?)<\/h\2>/is',
		static function ( $matches ) use ( &$index, $outline ) {
			$inner = $matches[4];
			if ( '' === rackora_plain_text( $inner ) ) {
				return $matches[0];
			}
			if ( ! isset( $outline[ $index ] ) ) {
				return $matches[0];
			}
			$level = (int) $matches[2];
			$attrs = (string) $matches[3];
			$id    = $outline[ $index ]['id'];
			++$index;

			if ( preg_match( '/\sid=/i', $attrs ) ) {
				$attrs = preg_replace( '/\sid=(["\'])[^"\']*\1/i', ' id="' . esc_attr( $id ) . '"', $attrs, 1 );
			} else {
				$attrs .= ' id="' . esc_attr( $id ) . '"';
			}

			return '<h' . $level . $attrs . '>' . $inner . '</h' . $level . '>';
		},
		$html
	);
}

/**
 * 在正文输出时注入与目录一致的标题 id。
 *
 * @param string $content 正文 HTML。
 * @return string
 */
function rackora_annotate_content_headings( $content ) {
	if ( ! is_singular() || ! in_the_loop() || ! is_main_query() || post_password_required() || false === stripos( $content, '<h' ) ) {
		return $content;
	}

	$post_id    = (int) get_the_ID();
	$global_key = 'rackora_heading_outline_' . $post_id;

	if ( ! empty( $GLOBALS[ $global_key ] ) && is_array( $GLOBALS[ $global_key ] ) ) {
		return rackora_apply_heading_outline_ids( $content, $GLOBALS[ $global_key ] );
	}

	list( $content, $outline ) = rackora_inject_heading_ids( $content );
	if ( $post_id > 0 ) {
		$GLOBALS[ $global_key ] = $outline;
	}
	return $content;
}
add_filter( 'the_content', 'rackora_annotate_content_headings', 12 );
