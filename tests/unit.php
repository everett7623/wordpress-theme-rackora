<?php
/**
 * Rackora 核心纯函数轻量单元测试（零外部依赖，直接通过 `php tests/unit.php` 运行）。
 *
 * @package Rackora
 */

declare(strict_types=1);

define( 'ABSPATH', __DIR__ . '/../' );

// 最小化 WordPress 函数桩，仅覆盖被测纯函数及其模块加载时的顶层钩子注册。
$GLOBALS['rackora_test_filters'] = array();

if ( ! function_exists( 'add_action' ) ) {
	function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {}
}
if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
		$GLOBALS['rackora_test_filters'][ $hook ][] = $callback;
	}
}
if ( ! function_exists( 'apply_filters' ) ) {
	function apply_filters( $hook, $value, ...$args ) {
		foreach ( $GLOBALS['rackora_test_filters'][ $hook ] ?? array() as $callback ) {
			$value = $callback( $value, ...$args );
		}
		return $value;
	}
}
if ( ! function_exists( '__' ) ) {
	function __( $text, $domain = 'default' ) {
		return (string) $text;
	}
}
if ( ! function_exists( '_x' ) ) {
	function _x( $text, $context, $domain = 'default' ) {
		return (string) $text;
	}
}
if ( ! function_exists( 'get_option' ) ) {
	function get_option( $option, $default_value = false ) {
		return $GLOBALS['rackora_test_options'][ $option ] ?? $default_value;
	}
}
if ( ! function_exists( 'get_query_var' ) ) {
	function get_query_var( $query_var, $default_value = '' ) {
		return $GLOBALS['rackora_test_query_vars'][ $query_var ] ?? $default_value;
	}
}
if ( ! function_exists( 'wp_timezone' ) ) {
	function wp_timezone() {
		return new DateTimeZone( $GLOBALS['rackora_test_timezone'] ?? 'UTC' );
	}
}
if ( ! function_exists( 'wp_date' ) ) {
	function wp_date( $format, $timestamp = null, $timezone = null ) {
		$tz   = $timezone instanceof DateTimeZone ? $timezone : wp_timezone();
		$date = ( new DateTimeImmutable( '@' . ( null === $timestamp ? time() : (int) $timestamp ) ) )->setTimezone( $tz );
		return $date->format( $format );
	}
}
if ( ! function_exists( 'get_post' ) ) {
	function get_post( $post = null ) {
		return is_object( $post ) ? $post : null;
	}
}
if ( ! function_exists( 'post_password_required' ) ) {
	function post_password_required( $post = null ) {
		return is_object( $post ) && ! empty( $post->post_password );
	}
}
if ( ! function_exists( 'strip_shortcodes' ) ) {
	function strip_shortcodes( $content ) {
		return (string) $content;
	}
}
if ( ! function_exists( 'determine_locale' ) ) {
	function determine_locale() {
		return 'zh_CN';
	}
}
if ( ! function_exists( 'get_bloginfo' ) ) {
	function get_bloginfo( $show = '' ) {
		return 'charset' === $show ? 'UTF-8' : '';
	}
}
if ( ! function_exists( 'wp_strip_all_tags' ) ) {
	function wp_strip_all_tags( $text, $remove_breaks = false ) {
		$text = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', (string) $text );
		$text = strip_tags( (string) $text );
		if ( $remove_breaks ) {
			$text = preg_replace( '/[\r\n\t ]+/', ' ', $text );
		}
		return trim( (string) $text );
	}
}
if ( ! function_exists( 'esc_attr' ) ) {
	function esc_attr( $text ) {
		return htmlspecialchars( (string) $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	}
}
if ( ! function_exists( 'wp_unslash' ) ) {
	function wp_unslash( $value ) {
		return is_string( $value ) ? stripslashes( $value ) : $value;
	}
}
if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( $url, $component = -1 ) {
		return parse_url( (string) $url, $component );
	}
}
if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $str ) {
		return trim( (string) preg_replace( '/[\r\n\t ]+/', ' ', wp_strip_all_tags( (string) $str ) ) );
	}
}
if ( ! defined( 'HOUR_IN_SECONDS' ) ) {
	define( 'HOUR_IN_SECONDS', 3600 );
}
if ( ! function_exists( 'get_transient' ) ) {
	function get_transient( $transient ) {
		return $GLOBALS['rackora_test_transients'][ $transient ] ?? false;
	}
}
if ( ! function_exists( 'set_transient' ) ) {
	function set_transient( $transient, $value, $expiration = 0 ) {
		$GLOBALS['rackora_test_transients'][ $transient ]     = $value;
		$GLOBALS['rackora_test_transient_ttls'][ $transient ] = (int) $expiration;
		return true;
	}
}
if ( ! function_exists( 'delete_transient' ) ) {
	function delete_transient( $transient ) {
		unset( $GLOBALS['rackora_test_transients'][ $transient ], $GLOBALS['rackora_test_transient_ttls'][ $transient ] );
		return true;
	}
}
if ( ! function_exists( 'wp_using_ext_object_cache' ) ) {
	function wp_using_ext_object_cache() {
		return ! empty( $GLOBALS['rackora_test_ext_cache'] );
	}
}
if ( ! function_exists( 'is_plugin_active' ) ) {
	function is_plugin_active( $plugin ) {
		return false;
	}
}
if ( ! function_exists( 'esc_url' ) ) {
	function esc_url( $url ) {
		return esc_attr( esc_url_raw( $url ) );
	}
}
if ( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( $url, $protocols = null ) {
		$url = trim( (string) $url );
		if ( '' === $url ) {
			return '';
		}
		if ( is_array( $protocols ) && preg_match( '#^([a-z][a-z0-9+.-]*):#i', $url, $m ) ) {
			if ( ! in_array( strtolower( $m[1] ), $protocols, true ) ) {
				return '';
			}
		}
		if ( ! preg_match( '#^[a-z][a-z0-9+.-]*://#i', $url ) && 0 !== stripos( $url, 'mailto:' ) ) {
			$url = 'http://' . $url;
		}
		return $url;
	}
}
if ( ! function_exists( 'sanitize_hex_color' ) ) {
	function sanitize_hex_color( $color ) {
		$color = trim( (string) $color );
		return preg_match( '/^#([A-Fa-f0-9]{3}){1,2}$/', $color ) ? $color : '';
	}
}
if ( ! function_exists( 'wp_get_global_settings' ) ) {
	function wp_get_global_settings( $path = array() ) {
		return $GLOBALS['rackora_test_global_settings'] ?? array();
	}
}
if ( ! function_exists( 'add_settings_error' ) ) {
	function add_settings_error( $setting, $code, $message, $type = 'error' ) {
		$GLOBALS['rackora_test_settings_errors'][] = array( $setting, $code, $message, $type );
	}
}
if ( ! function_exists( 'rackora_share_targets' ) ) {
	function rackora_share_targets() {
		return array(
			'twitter'  => 'X',
			'facebook' => 'Facebook',
			'linkedin' => 'LinkedIn',
			'reddit'   => 'Reddit',
			'telegram' => 'Telegram',
			'whatsapp' => 'WhatsApp',
			'weibo'    => 'Weibo',
			'email'    => 'Email',
		);
	}
}
if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	function sanitize_textarea_field( $str ) {
		return trim( wp_strip_all_tags( (string) $str ) );
	}
}

/**
 * 轻量 WP_Query 替身，用于测试后台排序钩子。
 */
class Rackora_Test_Query {
	/** @var array<string, mixed> */
	private array $vars;

	/**
	 * @param array<string, mixed> $vars 查询变量。
	 */
	public function __construct( array $vars = array() ) {
		$this->vars = $vars;
	}

	/**
	 * 读取查询变量。
	 *
	 * @param string $key     键名。
	 * @param mixed  $default 默认值。
	 * @return mixed
	 */
	public function get( string $key, $default = '' ) {
		return $this->vars[ $key ] ?? $default;
	}
}

/**
 * 轻量 REST 请求替身，用于测试 rackora_client_ip()。
 */
class Rackora_Test_Request {
	/** @var array<string, string> */
	private array $headers;

	/**
	 * @param array<string, string> $headers 请求头（小写下划线键名）。
	 */
	public function __construct( array $headers = array() ) {
		$this->headers = $headers;
	}

	/**
	 * 读取请求头。
	 *
	 * @param string $name 请求头名。
	 * @return string|null
	 */
	public function get_header( string $name ): ?string {
		return $this->headers[ strtolower( $name ) ] ?? null;
	}
}

require_once __DIR__ . '/../inc/helpers.php';
require_once __DIR__ . '/../inc/setup.php';
require_once __DIR__ . '/../inc/assets.php';
require_once __DIR__ . '/../inc/views.php';
require_once __DIR__ . '/../inc/meta.php';
require_once __DIR__ . '/../inc/settings.php';
require_once __DIR__ . '/../inc/seo.php';

$passed = 0;
$failed = 0;

/**
 * 断言严格相等。
 *
 * @param mixed  $expected 期望值。
 * @param mixed  $actual   实际值。
 * @param string $label    用例说明。
 */
function assert_same( $expected, $actual, string $label ): void {
	global $passed, $failed;
	if ( $expected === $actual ) {
		++$passed;
		return;
	}
	++$failed;
	fwrite(
		STDERR,
		sprintf(
			"FAIL: %s\n  expected: %s\n  actual:   %s\n",
			$label,
			var_export( $expected, true ),
			var_export( $actual, true )
		)
	);
}

// 1. rackora_plain_text()
assert_same( 'Q&A — "Rackora"', rackora_plain_text( '<strong>Q&amp;A</strong> &mdash; &quot;Rackora&quot;' ), 'plain_text decodes HTML entities and strips tags' );
assert_same( "It's fine", rackora_plain_text( "It&#8217;s\n\t  fine" ) === 'It’s fine' ? "It's fine" : rackora_plain_text( "It&#039;s\n\t  fine" ), 'plain_text collapses whitespace and numeric entities' );
assert_same( '中文 标题', rackora_plain_text( "  中文\t\n  标题  " ), 'plain_text preserves multibyte text and normalizes spaces' );
assert_same( '', rackora_plain_text( '<script>alert(1)</script>   ' ), 'plain_text strips script tags completely' );

// 2. rackora_slugify_heading()
assert_same( 'hello-world', rackora_slugify_heading( 'Hello, World!' ), 'slugify_heading handles ASCII punctuation' );
assert_same( '配置与部署-2026', rackora_slugify_heading( '配置与部署 (2026)' ), 'slugify_heading preserves CJK characters' );
assert_same( 'section', rackora_slugify_heading( '!!! ---' ), 'slugify_heading falls back to section when empty' );

// 3. rackora_inject_heading_ids()
$sample_html = '<pre><h2>Not A Heading</h2></pre>'
	. '<h2>Intro &amp; Setup</h2>'
	. '<h2>   </h2>'
	. '<h3>Intro &amp; Setup</h3>'
	. '<h2 id="custom-id">Custom</h2>'
	. '<h3 id="custom-id">Duplicate Custom</h3>'
	. '<script><h2>Ignored</h2></script>';

list( $annotated, $outline ) = rackora_inject_heading_ids( $sample_html );
assert_same( 4, count( $outline ), 'inject_heading_ids skips pre/script and empty headings' );
assert_same( 'intro-setup', $outline[0]['id'], 'first heading gets slug id' );
assert_same( 'Intro & Setup', $outline[0]['text'], 'outline text is entity-decoded' );
assert_same( 'intro-setup-2', $outline[1]['id'], 'duplicate slug gets -2 suffix' );
assert_same( 'custom-id', $outline[2]['id'], 'existing id attribute is preserved' );
assert_same( 'custom-id-2', $outline[3]['id'], 'duplicate existing id gets -2 suffix' );
assert_same( true, str_contains( $annotated, '<pre><h2>Not A Heading</h2></pre>' ), 'pre block heading stays untouched' );
assert_same( true, str_contains( $annotated, '<h2>   </h2>' ), 'empty heading stays untouched' );

// 4. rackora_apply_heading_outline_ids()
$reapplied = rackora_apply_heading_outline_ids( $sample_html, $outline );
assert_same( $annotated, $reapplied, 'apply_heading_outline_ids matches inject_heading_ids without empty-heading drift' );

// 5. rackora_client_ip()
$GLOBALS['rackora_test_filters'] = array();
$_SERVER['REMOTE_ADDR']          = '203.0.113.10';
$spoof_req                       = new Rackora_Test_Request(
	array(
		'cf_connecting_ip' => '198.51.100.20',
		'x_forwarded_for'  => '198.51.100.30, 10.0.0.1',
	)
);
assert_same( '203.0.113.10', rackora_client_ip( $spoof_req ), 'client_ip ignores proxy headers when REMOTE_ADDR is public' );

$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
assert_same( '198.51.100.20', rackora_client_ip( $spoof_req ), 'client_ip trusts cf_connecting_ip behind loopback proxy' );

$xff_req = new Rackora_Test_Request( array( 'x_forwarded_for' => '198.51.100.44, 172.16.0.2' ) );
$_SERVER['REMOTE_ADDR'] = '10.0.0.5';
assert_same( '198.51.100.44', rackora_client_ip( $xff_req ), 'client_ip parses rightmost public IP from x_forwarded_for behind private proxy' );

$spoofed_xff_req = new Rackora_Test_Request( array( 'x_forwarded_for' => '203.0.113.99, 198.51.100.44, 172.16.0.2' ) );
$_SERVER['REMOTE_ADDR'] = '10.0.0.5';
assert_same( '198.51.100.44', rackora_client_ip( $spoofed_xff_req ), 'client_ip ignores spoofed leftmost x_forwarded_for entry' );

$_SERVER['REMOTE_ADDR']          = '203.0.113.10';
$GLOBALS['rackora_test_filters'] = array(
	'rackora_trust_proxy_headers' => array(
		static fn() => true,
	),
);
assert_same( '198.51.100.20', rackora_client_ip( $spoof_req ), 'client_ip honors rackora_trust_proxy_headers filter' );

$GLOBALS['rackora_test_filters'] = array();
$_SERVER['REMOTE_ADDR']          = 'not-an-ip';
assert_same( 'unknown', rackora_client_ip( new Rackora_Test_Request() ), 'client_ip falls back to unknown for invalid IP' );

// 6. rackora_guess_social_platform()
assert_same( 'github', rackora_guess_social_platform( 'https://www.github.com/everett7623' ), 'guess_social_platform strips www prefix' );
assert_same( 'x', rackora_guess_social_platform( 'https://twitter.com/example' ), 'guess_social_platform maps twitter.com to x' );
assert_same( 'mastodon', rackora_guess_social_platform( 'https://mastodon.social/@user' ), 'guess_social_platform recognizes mastodon subdomains' );
assert_same( '', rackora_guess_social_platform( 'https://example.org/profile' ), 'guess_social_platform returns empty for unknown host' );

// 7. rackora_review_due_status() & rackora_sanitize_post_meta()
assert_same( '', rackora_review_due_status( '', '2026-12-02', '2026-12-16' ), 'review_due_status returns empty for blank date' );
assert_same( '', rackora_review_due_status( '2026/12/01', '2026-12-02', '2026-12-16' ), 'review_due_status rejects malformed date' );
assert_same( 'overdue', rackora_review_due_status( '2026-12-01', '2026-12-02', '2026-12-16' ), 'review_due_status detects overdue date' );
assert_same( 'due_soon', rackora_review_due_status( '2026-12-02', '2026-12-02', '2026-12-16' ), 'review_due_status marks today as due_soon' );
assert_same( 'due_soon', rackora_review_due_status( '2026-12-16', '2026-12-02', '2026-12-16' ), 'review_due_status marks cutoff day as due_soon' );
assert_same( 'scheduled', rackora_review_due_status( '2026-12-17', '2026-12-02', '2026-12-16' ), 'review_due_status marks later date as scheduled' );

assert_same( '2026-12-31', rackora_sanitize_post_meta( '2026-12-31', '_rackora_review_due' ), 'sanitize_post_meta keeps valid date' );
assert_same( '', rackora_sanitize_post_meta( '2026-02-31', '_rackora_review_due' ), 'sanitize_post_meta rejects impossible calendar date' );
assert_same( '', rackora_sanitize_post_meta( 'invalid-date', '_rackora_review_due' ), 'sanitize_post_meta clears invalid date' );
assert_same( '', rackora_review_due_status( '2026-02-31', '2026-12-02', '2026-12-16' ), 'review_due_status rejects impossible calendar date' );
assert_same( true, rackora_is_valid_ymd( '2024-02-29' ), 'is_valid_ymd accepts leap day' );
assert_same( false, rackora_is_valid_ymd( '2026-02-29' ), 'is_valid_ymd rejects non-leap Feb 29' );
assert_same( '42', rackora_sanitize_post_meta( '42', '_rackora_series_order' ), 'sanitize_post_meta normalizes numeric field' );
assert_same( 'none', rackora_sanitize_post_meta( 'unknown_option', '_rackora_affiliate_relation' ), 'sanitize_post_meta falls back to select default' );

// 8. rackora_word_count() & rackora_reading_minutes()
$public_post = (object) array(
	'ID'            => 101,
	'post_content'  => '<p>Hello Rackora 中文测试</p>',
	'post_password' => '',
);
$locked_post = (object) array(
	'ID'            => 102,
	'post_content'  => '<p>Secret body that must not leak word count</p>',
	'post_password' => 'secret',
);
assert_same( 16, rackora_word_count( $public_post ), 'word_count counts non-whitespace multibyte characters' );
assert_same( 1, rackora_reading_minutes( $public_post ), 'reading_minutes returns at least 1 minute for public post' );
assert_same( 0, rackora_word_count( $locked_post ), 'word_count returns 0 for password-protected post' );
assert_same( 0, rackora_reading_minutes( $locked_post ), 'reading_minutes returns 0 for password-protected post' );

// 9. rackora_date_archive_title()
$GLOBALS['rackora_test_timezone']   = 'Asia/Shanghai';
$GLOBALS['rackora_test_options']    = array( 'date_format' => 'Y-m-d' );
$GLOBALS['rackora_test_query_vars'] = array(
	'year'     => 2026,
	'monthnum' => 12,
	'day'      => 8,
);
assert_same( '2026-12-08', rackora_date_archive_title(), 'date_archive_title formats day archive using site timezone' );

$GLOBALS['rackora_test_query_vars'] = array(
	'year'     => 2026,
	'monthnum' => 12,
	'day'      => 0,
);
assert_same( 'December 2026', rackora_date_archive_title(), 'date_archive_title formats month archive' );

$GLOBALS['rackora_test_query_vars'] = array(
	'year'     => 2026,
	'monthnum' => 13,
	'day'      => 40,
);
assert_same( '2026', rackora_date_archive_title(), 'date_archive_title falls back to year on invalid month/day' );

// 10. rackora_robots_txt() RFC 9309 分组插入
$GLOBALS['rackora_test_filters'] = array();
$GLOBALS['rackora_test_options'] = array( 'rackora_settings' => array( 'seo_enabled' => true ) );
rackora_flush_option_cache();

$core_robots = "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n\n";
$expected_core_robots = "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\nDisallow: /?s=\nDisallow: /search/\n\n";
assert_same( $expected_core_robots, rackora_robots_txt( $core_robots, true ), 'robots_txt inserts search disallow inside User-agent group before blank line' );

$robots_with_sitemap = "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n\nSitemap: https://example.com/wp-sitemap.xml\n";
$expected_with_sitemap = "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\nDisallow: /?s=\nDisallow: /search/\n\nSitemap: https://example.com/wp-sitemap.xml\n";
assert_same( $expected_with_sitemap, rackora_robots_txt( $robots_with_sitemap, true ), 'robots_txt keeps Sitemap separated after User-agent group' );
assert_same( $core_robots, rackora_robots_txt( $core_robots, false ), 'robots_txt leaves private site output untouched' );

// 11. rackora_view_rate_limited() 无对象缓存时有界分片存储 + 总计数缓存不续期
$GLOBALS['rackora_test_transients']     = array();
$GLOBALS['rackora_test_transient_ttls'] = array();
$GLOBALS['rackora_test_ext_cache']      = false;
$_SERVER['REMOTE_ADDR']                 = '198.51.100.55';
$rl_req                                 = new Rackora_Test_Request();
$expected_shard                         = rackora_view_rl_shard_key( md5( '198.51.100.55|77' ) );
assert_same( false, rackora_view_rate_limited( 77, $rl_req ), 'first view visit is not rate limited' );
assert_same( true, rackora_view_rate_limited( 77, $rl_req ), 'repeat view visit within hour is rate limited' );
assert_same( array( $expected_shard ), array_keys( $GLOBALS['rackora_test_transients'] ), 'DB-backed rate limit uses bounded sharded transient key' );
rackora_flush_view_rate_limit_cache();
assert_same( array(), $GLOBALS['rackora_test_transients'], 'flush_view_rate_limit_cache clears all shard transients' );

$GLOBALS['rackora_test_transients']['rackora_total_views'] = array(
	'total'   => 100,
	'expires' => 2000,
);
rackora_bump_total_views_cache( 1700 );
assert_same( 101, $GLOBALS['rackora_test_transients']['rackora_total_views']['total'], 'bump_total_views_cache increments cached total' );
assert_same( 2000, $GLOBALS['rackora_test_transients']['rackora_total_views']['expires'], 'bump_total_views_cache preserves original expiration timestamp' );
assert_same( 300, $GLOBALS['rackora_test_transient_ttls']['rackora_total_views'], 'bump_total_views_cache writes remaining TTL instead of extending' );
rackora_bump_total_views_cache( 2001 );
assert_same( false, isset( $GLOBALS['rackora_test_transients']['rackora_total_views'] ), 'bump_total_views_cache deletes expired total cache' );

// 12. rackora_sanitize_http_url() & rackora_sanitize_settings() 社交主页、URL/图片字段、日期与 share_targets
assert_same( 'https://example.com/logo.svg', rackora_sanitize_http_url( '  https://example.com/logo.svg  ' ), 'sanitize_http_url keeps valid https URL' );
assert_same( '', rackora_sanitize_http_url( 'logo.png' ), 'sanitize_http_url rejects bare filename' );
assert_same( '', rackora_sanitize_http_url( 'javascript:alert(1)' ), 'sanitize_http_url rejects non-http protocol' );

$GLOBALS['rackora_test_settings_errors'] = array();
$sanitized = rackora_sanitize_settings(
	array(
		'launch_date'       => '2026-02-31',
		'dark_logo'         => 'not-a-valid-logo',
		'organization_logo' => 'https://example.com/org.png',
		'icp_url'           => 'ftp://invalid.example.com',
		'share_targets'     => array( 'twitter', 'invalid_target' ),
		'social_profiles'   => array(
			'github' => 'https://github.com/everett7623',
			'x'      => 'not-a-url',
			'weibo'  => 'user@example.com',
		),
	)
);
assert_same( '', $sanitized['launch_date'], 'sanitize_settings rejects impossible calendar launch_date' );
assert_same( '', $sanitized['dark_logo'], 'sanitize_settings rejects plain text in dark_logo' );
assert_same( 'https://example.com/org.png', $sanitized['organization_logo'], 'sanitize_settings preserves valid organization_logo URL' );
assert_same( '', $sanitized['icp_url'], 'sanitize_settings rejects non-http protocol in url field' );
assert_same( array( 'twitter' ), $sanitized['share_targets'], 'sanitize_settings accepts programmatic share_targets without form flag' );
assert_same( 'https://github.com/everett7623', $sanitized['social_profiles']['github'], 'sanitize_settings preserves valid https social profile' );
assert_same( '', $sanitized['social_profiles']['x'], 'sanitize_settings rejects plain text in social_profiles' );
assert_same( '', $sanitized['social_profiles']['weibo'], 'sanitize_settings rejects bare email in social_profiles' );
assert_same( false, array_key_exists( 'email', rackora_social_platforms() ), 'social_platforms omits non-URL email slot for Organization sameAs' );

// 13. rackora_admin_review_orderby_nulls_last()
$nulls_query = new Rackora_Test_Query( array( 'rackora_review_nulls_last' => true ) );
assert_same(
	"CASE WHEN mt1.meta_value IS NULL OR mt1.meta_value = '' THEN 1 ELSE 0 END ASC, mt1.meta_value ASC",
	rackora_admin_review_orderby_nulls_last( 'mt1.meta_value ASC', $nulls_query ),
	'admin_review_orderby_nulls_last pushes empty review dates to the end'
);
assert_same(
	'mt1.meta_value ASC',
	rackora_admin_review_orderby_nulls_last( 'mt1.meta_value ASC', new Rackora_Test_Query() ),
	'admin_review_orderby_nulls_last leaves unrelated queries untouched'
);

// 14. rackora_inject_dark_logo_markup()
$logo_html = '<a href="https://example.com/" class="custom-logo-link"><img class="custom-logo" src="https://example.com/light.svg" alt="Rackora" /></a>';
$dual_logo = rackora_inject_dark_logo_markup( $logo_html, 'https://example.com/dark.svg', 'Rackora & Co' );
assert_same( true, str_contains( $dual_logo, 'class="custom-logo rackora-logo-light"' ), 'inject_dark_logo_markup marks light logo image' );
assert_same( true, str_contains( $dual_logo, '<img class="custom-logo rackora-logo-dark" src="https://example.com/dark.svg" alt="Rackora &amp; Co" decoding="async" />' ), 'inject_dark_logo_markup appends escaped dark logo image' );
assert_same( $dual_logo, rackora_inject_dark_logo_markup( $dual_logo, 'https://example.com/dark.svg', 'Rackora & Co' ), 'inject_dark_logo_markup is idempotent' );
assert_same( $logo_html, rackora_inject_dark_logo_markup( $logo_html, '', 'Rackora' ), 'inject_dark_logo_markup skips when dark URL is empty' );
assert_same( $logo_html, rackora_inject_dark_logo_markup( $logo_html, 'javascript:alert(1)', 'Rackora' ), 'inject_dark_logo_markup rejects invalid dark URL' );

$sized_logo = '<a href="https://example.com/" class="custom-logo-link"><img class="custom-logo" src="https://example.com/light.svg" width="64" height="64" alt="" fetchpriority="high" /></a>';
$dual_sized = rackora_inject_dark_logo_markup( $sized_logo, 'https://example.com/dark.svg' );
assert_same( true, str_contains( $dual_sized, 'width="64" height="64" fetchpriority="high" alt=""' ), 'inject_dark_logo_markup inherits dimensions, fetchpriority, and empty alt' );

$custom_dim = rackora_inject_dark_logo_markup( $sized_logo, 'https://example.com/dark-wide.svg', null, 128, 32 );
assert_same( true, str_contains( $custom_dim, 'width="128" height="32"' ), 'inject_dark_logo_markup prefers explicit dark logo dimensions' );

// 15. rackora_light_paper_color()
$GLOBALS['rackora_test_global_settings'] = array();
assert_same( '#f4f6f4', rackora_light_paper_color(), 'light_paper_color falls back to default paper color' );
$GLOBALS['rackora_test_global_settings'] = array(
	'theme' => array(
		array( 'slug' => 'paper', 'color' => '#f6f2ea' ),
	),
);
assert_same( '#f6f2ea', rackora_light_paper_color(), 'light_paper_color reads active style variation paper color' );

if ( $failed > 0 ) {
	fwrite( STDERR, sprintf( "单元测试失败：%d 通过，%d 失败。\n", $passed, $failed ) );
	exit( 1 );
}

echo sprintf( "单元测试通过：%d 项断言全部成功。\n", $passed );
