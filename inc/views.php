<?php
/**
 * 阅读计数：前台脚本在会话内对每篇内容发送一次 REST 请求，开启页面缓存时同样有效。
 *
 * 计数保存在 _rackora_views 元数据中；站点总访问量为全部计数之和，缓存一小时。
 *
 * @package Rackora
 */

defined( 'ABSPATH' ) || exit;

/**
 * 指定内容是否参与阅读计数。
 *
 * @param int $post_id 内容 ID。
 * @return bool
 */
function rackora_views_trackable( $post_id ) {
	if ( ! rackora_option( 'views_enabled' ) ) {
		return false;
	}

	$post = get_post( $post_id );

	return $post
		&& 'publish' === $post->post_status
		&& '' === $post->post_password
		&& is_post_type_viewable( $post->post_type )
		&& ( ! rackora_option( 'views_posts_only' ) || 'post' === $post->post_type );
}

/**
 * 读取内容的阅读数。
 *
 * @param int $post_id 内容 ID。
 * @return int
 */
function rackora_get_views( $post_id ) {
	$views = (int) get_post_meta( $post_id, '_rackora_views', true );

	/**
	 * 过滤显示的阅读数，可用于对接其他计数插件。
	 *
	 * @param int $views   阅读数。
	 * @param int $post_id 内容 ID。
	 */
	return (int) apply_filters( 'rackora_post_views', $views, $post_id );
}

/**
 * 站点总阅读数。
 *
 * 使用固定截止时间缓存一小时，增量更新不无限续期，保证至少每小时自校准一次。
 *
 * @return int
 */
function rackora_total_views() {
	$cached = get_transient( 'rackora_total_views' );
	if ( is_array( $cached ) && isset( $cached['total'], $cached['expires'] ) && (int) $cached['expires'] > time() ) {
		return max( 0, (int) $cached['total'] );
	}
	if ( is_numeric( $cached ) ) {
		return max( 0, (int) $cached );
	}

	global $wpdb;
	if ( rackora_option( 'views_posts_only' ) ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- 聚合查询，结果写入 transient 缓存。
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT SUM(CAST(pm.meta_value AS UNSIGNED)) FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND p.post_status = 'publish' AND p.post_type = 'post'",
				'_rackora_views'
			)
		);
	} else {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- 聚合查询，结果写入 transient 缓存。
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT SUM(CAST(pm.meta_value AS UNSIGNED)) FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND p.post_status = 'publish'",
				'_rackora_views'
			)
		);
	}

	$total = max( 0, $total );
	set_transient(
		'rackora_total_views',
		array(
			'total'   => $total,
			'expires' => time() + HOUR_IN_SECONDS,
		),
		HOUR_IN_SECONDS
	);

	return $total;
}

/**
 * 递增站点总阅读数缓存，但严格保持原始过期时间不续期，防止长期运行漂移。
 *
 * @param int|null $now 当前时间戳（便于单元测试注入）。
 */
function rackora_bump_total_views_cache( $now = null ) {
	$now    = null === $now ? time() : (int) $now;
	$cached = get_transient( 'rackora_total_views' );
	if ( false === $cached ) {
		return;
	}

	if ( is_array( $cached ) && isset( $cached['total'], $cached['expires'] ) ) {
		$remaining = (int) $cached['expires'] - $now;
		if ( $remaining <= 0 ) {
			delete_transient( 'rackora_total_views' );
			return;
		}
		$cached['total'] = max( 0, (int) $cached['total'] ) + 1;
		set_transient( 'rackora_total_views', $cached, $remaining );
		return;
	}

	if ( is_numeric( $cached ) ) {
		set_transient(
			'rackora_total_views',
			array(
				'total'   => max( 0, (int) $cached ) + 1,
				'expires' => $now + HOUR_IN_SECONDS,
			),
			HOUR_IN_SECONDS
		);
	}
}

/**
 * 判断这次请求是否应计入阅读数。
 *
 * 默认跳过能编辑该内容的登录用户（作者自查不计数，前台脚本会附带 REST nonce 以识别登录状态）
 * 与明显的爬虫、无头浏览器请求；同一浏览器会话的重复访问已由前台脚本去重。
 *
 * @param WP_Post         $post    被访问的内容。
 * @param WP_REST_Request $request 计数请求。
 * @return bool
 */
function rackora_should_count_view( $post, $request ) {
	if ( current_user_can( 'edit_post', $post->ID ) ) {
		return false;
	}

	$agent = (string) $request->get_header( 'user_agent' );
	if ( '' === $agent || preg_match( '/bot|crawl|spider|slurp|headless|lighthouse|facebookexternalhit|curl|wget|python-requests/i', $agent ) ) {
		return false;
	}

	/**
	 * 过滤是否计入本次阅读。
	 *
	 * @param bool            $count   是否计数。
	 * @param WP_Post         $post    被访问的内容。
	 * @param WP_REST_Request $request 计数请求。
	 */
	return (bool) apply_filters( 'rackora_should_count_view', true, $post, $request );
}

/**
 * 已发布内容删除时清理站点总阅读数缓存。
 *
 * @param int          $post_id 内容 ID。
 * @param WP_Post|null $post    内容对象。
 */
function rackora_flush_total_views_cache( $post_id = 0, $post = null ) {
	if ( $post instanceof WP_Post && 'publish' !== $post->post_status ) {
		return;
	}
	delete_transient( 'rackora_total_views' );
}
add_action( 'deleted_post', 'rackora_flush_total_views_cache', 10, 2 );

/**
 * 仅在内容状态跨越 publish 边界时清理站点总阅读数缓存，避免日常编辑与自动保存击穿缓存。
 *
 * @param string $new_status 新状态。
 * @param string $old_status 旧状态。
 */
function rackora_flush_total_views_cache_on_transition( $new_status, $old_status ) {
	if ( $new_status === $old_status ) {
		return;
	}
	if ( 'publish' === $new_status || 'publish' === $old_status ) {
		delete_transient( 'rackora_total_views' );
	}
}
add_action( 'transition_post_status', 'rackora_flush_total_views_cache_on_transition', 10, 2 );

/**
 * 判断 IP 是否属于内网或保留网段。
 *
 * @param string $ip IP 地址。
 * @return bool
 */
function rackora_is_private_or_reserved_ip( $ip ) {
	return '' !== $ip
		&& false !== filter_var( $ip, FILTER_VALIDATE_IP )
		&& false === filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
}

/**
 * 识别访客客户端 IP。
 *
 * 默认优先使用 REMOTE_ADDR，防止客户端直接伪造转发头绕过限流；仅当远程地址属于内网/保留网段
 * （如反向代理或容器网关）或通过 rackora_trust_proxy_headers 显式信任时，才读取 CDN / 代理转发头。
 * 解析 X-Forwarded-For 时从右向左跳过内网/保留网段代理跳点，避免客户端伪造最左侧首段绕过限流。
 *
 * @param WP_REST_Request $request 请求。
 * @return string
 */
function rackora_client_ip( $request ) {
	$remote_addr      = ! empty( $_SERVER['REMOTE_ADDR'] ) ? trim( (string) wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	$is_trusted_proxy = rackora_is_private_or_reserved_ip( $remote_addr );

	/**
	 * 过滤是否信任 CDN / 反向代理转发的客户端 IP 请求头。
	 *
	 * @param bool            $trust       是否信任转发头。
	 * @param string          $remote_addr 原始 REMOTE_ADDR。
	 * @param WP_REST_Request $request     REST 请求。
	 */
	$trust_headers = (bool) apply_filters( 'rackora_trust_proxy_headers', $is_trusted_proxy, $remote_addr, $request );

	$candidates = $trust_headers
		? array(
			array( $request->get_header( 'cf_connecting_ip' ), false ),
			array( $request->get_header( 'x_real_ip' ), false ),
			array( $request->get_header( 'x_forwarded_for' ), true ),
			array( $remote_addr, false ),
		)
		: array( array( $remote_addr, false ) );

	$ip = '';
	foreach ( $candidates as $entry ) {
		list( $raw, $is_chain ) = $entry;
		if ( ! is_string( $raw ) || '' === trim( $raw ) ) {
			continue;
		}
		if ( $is_chain ) {
			$hops     = array_reverse( array_map( 'trim', explode( ',', $raw ) ) );
			$fallback = '';
			foreach ( $hops as $hop ) {
				if ( false === filter_var( $hop, FILTER_VALIDATE_IP ) ) {
					continue;
				}
				if ( '' === $fallback ) {
					$fallback = $hop;
				}
				if ( ! rackora_is_private_or_reserved_ip( $hop ) ) {
					$ip = $hop;
					break;
				}
			}
			if ( '' === $ip && '' !== $fallback ) {
				$ip = $fallback;
			}
			if ( '' !== $ip ) {
				break;
			}
		} else {
			$first = trim( explode( ',', $raw )[0] );
			if ( false !== filter_var( $first, FILTER_VALIDATE_IP ) ) {
				$ip = $first;
				break;
			}
		}
	}

	if ( '' === $ip ) {
		$ip = 'unknown';
	}

	/**
	 * 过滤用于阅读防刷限流的访客 IP。
	 *
	 * @param string          $ip      客户端 IP。
	 * @param WP_REST_Request $request REST 请求。
	 */
	return (string) apply_filters( 'rackora_client_ip', $ip, $request );
}

/**
 * 返回无外部对象缓存时的限流分片 Transient 键名（16 分片）。
 *
 * @param string $hash 访客与文章的 MD5 哈希。
 * @return string
 */
function rackora_view_rl_shard_key( $hash ) {
	return 'rackora_view_rl_' . substr( (string) $hash, 0, 1 );
}

/**
 * 清理全部阅读计数限流分片 Transient（含旧版单键）。
 */
function rackora_flush_view_rate_limit_cache() {
	delete_transient( 'rackora_view_rl' );
	foreach ( str_split( '0123456789abcdef' ) as $shard ) {
		delete_transient( 'rackora_view_rl_' . $shard );
	}
}

/**
 * 同一访客对同一篇文章的服务端限流（按 IP，一小时内只计一次）。
 *
 * 启用持久化对象缓存时按单键 transient 存储；未启用时按哈希首字符收敛到 16 个有界分片
 * transient（每片上限 64 条，全站最多 1024 条），降低 wp_options 写放大与锁竞争，
 * 同时避免大量过期记录堆积。
 *
 * @param int             $post_id 文章 ID。
 * @param WP_REST_Request $request 请求。
 * @return bool 为 true 表示应跳过计数。
 */
function rackora_view_rate_limited( $post_id, $request ) {
	$ip   = rackora_client_ip( $request );
	$hash = md5( $ip . '|' . (int) $post_id );

	if ( function_exists( 'wp_using_ext_object_cache' ) && wp_using_ext_object_cache() ) {
		$key = 'rackora_vr_' . $hash;
		if ( get_transient( $key ) ) {
			return true;
		}

		set_transient( $key, 1, HOUR_IN_SECONDS );
		return false;
	}

	$now       = time();
	$shard_key = rackora_view_rl_shard_key( $hash );
	$bucket    = get_transient( $shard_key );
	$bucket    = is_array( $bucket ) ? $bucket : array();

	if ( isset( $bucket[ $hash ] ) && (int) $bucket[ $hash ] > $now ) {
		return true;
	}

	foreach ( $bucket as $entry_hash => $expires ) {
		if ( (int) $expires <= $now ) {
			unset( $bucket[ $entry_hash ] );
		}
	}

	$bucket[ $hash ] = $now + HOUR_IN_SECONDS;
	if ( count( $bucket ) > 64 ) {
		asort( $bucket, SORT_NUMERIC );
		$bucket = array_slice( $bucket, -64, null, true );
	}

	set_transient( $shard_key, $bucket, HOUR_IN_SECONDS );
	return false;
}

/**
 * 注册计数接口：POST /wp-json/rackora/v1/views/{id}。
 */
function rackora_register_views_route() {
	register_rest_route(
		'rackora/v1',
		'/views/(?P<id>\d+)',
		array(
			'methods'             => WP_REST_Server::CREATABLE,
			'callback'            => 'rackora_rest_count_view',
			'permission_callback' => '__return_true',
			'args'                => array(
				'id' => array(
					'type'     => 'integer',
					'required' => true,
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'rackora_register_views_route' );

/**
 * 计数接口回调。原子递增，避免并发请求互相覆盖。
 *
 * @param WP_REST_Request $request 请求。
 * @return WP_REST_Response|WP_Error
 */
function rackora_rest_count_view( $request ) {
	$post = get_post( (int) $request['id'] );

	if ( ! $post || ! rackora_views_trackable( $post->ID ) ) {
		return new WP_Error( 'rackora_views_unavailable', __( 'Views are not counted for this content.', 'rackora' ), array( 'status' => 404 ) );
	}

	if ( ! rackora_should_count_view( $post, $request ) ) {
		return rest_ensure_response(
			array(
				'counted' => false,
				'views'   => rackora_get_views( $post->ID ),
			)
		);
	}

	if ( rackora_view_rate_limited( $post->ID, $request ) ) {
		return rest_ensure_response(
			array(
				'counted' => false,
				'views'   => rackora_get_views( $post->ID ),
			)
		);
	}

	global $wpdb;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- 查最小 meta_id 按主键单行原子递增，兼容 MySQL 与 SQLite。
	$meta_id = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT MIN(meta_id) FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s",
			$post->ID,
			'_rackora_views'
		)
	);
	if ( $meta_id > 0 ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- 按主键原子递增单行计数，随后清理元数据缓存。
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->postmeta} SET meta_value = CAST(meta_value AS UNSIGNED) + 1 WHERE meta_id = %d",
				$meta_id
			)
		);
	} else {
		$added = add_post_meta( $post->ID, '_rackora_views', 1, true );
		if ( ! $added ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$meta_id = (int) $wpdb->get_var(
				$wpdb->prepare(
					"SELECT MIN(meta_id) FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s",
					$post->ID,
					'_rackora_views'
				)
			);
			if ( $meta_id > 0 ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE {$wpdb->postmeta} SET meta_value = CAST(meta_value AS UNSIGNED) + 1 WHERE meta_id = %d",
						$meta_id
					)
				);
			}
		} else {
			// 并发首访窗口内若出现重复写入，立即清理 meta_id 更大的冗余行，避免后续总计双倍累计。
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->query(
				$wpdb->prepare(
					"DELETE FROM {$wpdb->postmeta} WHERE post_id = %d AND meta_key = %s AND meta_id > %d",
					$post->ID,
					'_rackora_views',
					(int) $added
				)
			);
		}
	}
	wp_cache_delete( $post->ID, 'post_meta' );

	rackora_bump_total_views_cache();

	return rest_ensure_response(
		array(
			'counted' => true,
			'views'   => rackora_get_views( $post->ID ),
		)
	);
}

/**
 * 在后台文章/页面列表中追加「访问」列。
 *
 * @param array<string, string> $columns 现有列。
 * @return array<string, string>
 */
function rackora_admin_views_column( $columns ) {
	$columns['rackora_views'] = __( 'Visits', 'rackora' );
	return $columns;
}

/**
 * 渲染后台列表中的阅读数单元格。
 *
 * @param string $column  列名。
 * @param int    $post_id 内容 ID。
 */
function rackora_admin_views_column_value( $column, $post_id ) {
	if ( 'rackora_views' !== $column ) {
		return;
	}
	echo esc_html( number_format_i18n( rackora_get_views( $post_id ) ) );
}

/**
 * 将「访问」列声明为可排序列。
 *
 * @param array<string, string> $columns 可排序列。
 * @return array<string, string>
 */
function rackora_admin_views_sortable_column( $columns ) {
	$columns['rackora_views'] = 'rackora_views';
	return $columns;
}

/**
 * 按阅读数排序后台列表，同时保留尚无阅读记录（0 访问）的内容。
 *
 * @param WP_Query $query 主查询。
 */
function rackora_admin_views_orderby( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || 'rackora_views' !== $query->get( 'orderby' ) ) {
		return;
	}

	$existing = $query->get( 'meta_query' );
	$clauses  = is_array( $existing ) ? $existing : array();
	$clauses['rackora_views_order'] = array(
		'relation'          => 'OR',
		'rackora_views_val' => array(
			'key'     => '_rackora_views',
			'compare' => 'EXISTS',
			'type'    => 'NUMERIC',
		),
		array(
			'key'     => '_rackora_views',
			'compare' => 'NOT EXISTS',
		),
	);

	$query->set( 'meta_query', $clauses );
	$query->set( 'orderby', 'rackora_views_val' );
}

/**
 * 注册后台阅读数列与排序钩子。
 */
function rackora_register_admin_views_columns() {
	if ( ! is_admin() || ! rackora_option( 'views_enabled' ) ) {
		return;
	}

	add_filter( 'manage_post_posts_columns', 'rackora_admin_views_column' );
	add_action( 'manage_post_posts_custom_column', 'rackora_admin_views_column_value', 10, 2 );
	add_filter( 'manage_edit-post_sortable_columns', 'rackora_admin_views_sortable_column' );

	if ( ! rackora_option( 'views_posts_only' ) ) {
		add_filter( 'manage_page_posts_columns', 'rackora_admin_views_column' );
		add_action( 'manage_page_posts_custom_column', 'rackora_admin_views_column_value', 10, 2 );
		add_filter( 'manage_edit-page_sortable_columns', 'rackora_admin_views_sortable_column' );
	}

	add_action( 'pre_get_posts', 'rackora_admin_views_orderby' );
}
add_action( 'admin_init', 'rackora_register_admin_views_columns' );
