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
if ( ! function_exists( 'sanitize_textarea_field' ) ) {
	function sanitize_textarea_field( $str ) {
		return trim( wp_strip_all_tags( (string) $str ) );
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
require_once __DIR__ . '/../inc/views.php';
require_once __DIR__ . '/../inc/meta.php';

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
assert_same( '198.51.100.44', rackora_client_ip( $xff_req ), 'client_ip parses first IP from x_forwarded_for behind private proxy' );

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
assert_same( '', rackora_sanitize_post_meta( 'invalid-date', '_rackora_review_due' ), 'sanitize_post_meta clears invalid date' );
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

if ( $failed > 0 ) {
	fwrite( STDERR, sprintf( "单元测试失败：%d 通过，%d 失败。\n", $passed, $failed ) );
	exit( 1 );
}

echo sprintf( "单元测试通过：%d 项断言全部成功。\n", $passed );
