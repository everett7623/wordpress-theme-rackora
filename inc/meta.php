<?php
/**
 * 内容元数据：文章编辑字段（编辑器侧栏面板）、标签索引策略与分类精选文章。
 *
 * 对应 Halo 版 annotation-setting.yaml；标签简介直接使用 WordPress 原生的「描述」字段。
 *
 * @package Rackora
 */

defined( 'ABSPATH' ) || exit;

/**
 * 文章元数据定义。键名以下划线开头，不在「自定义栏目」中重复显示。
 *
 * @return array<string, array{label: string, type: string, help?: string, options?: array<string, string>, default?: string}>
 */
function rackora_post_meta_fields() {
	return array(
		'_rackora_series'             => array(
			'label' => __( 'Series', 'rackora' ),
			'type'  => 'text',
			'help'  => __( 'Use exactly the same name for every post in a series.', 'rackora' ),
		),
		'_rackora_series_order'       => array(
			'label' => __( 'Series order', 'rackora' ),
			'type'  => 'number',
			'help'  => __( 'Optional. Smaller numbers come first.', 'rackora' ),
		),
		'_rackora_affiliate_relation' => array(
			'label'   => __( 'Commercial relationship', 'rackora' ),
			'type'    => 'select',
			'default' => 'none',
			'options' => array(
				'none'             => __( 'None', 'rackora' ),
				'affiliate'        => __( 'Contains affiliate or referral links', 'rackora' ),
				'sponsored_review' => __( 'Vendor-supplied review resources', 'rackora' ),
				'self_purchased'   => __( 'Independently purchased', 'rackora' ),
			),
			'help'    => __( 'Shows a matching disclosure above the post content.', 'rackora' ),
		),
		'_rackora_verified_at'        => array(
			'label' => __( 'Content verified on', 'rackora' ),
			'type'  => 'date',
			'help'  => __( 'Shown in the post meta. Do not update a post only to change this date.', 'rackora' ),
		),
		'_rackora_review_due'         => array(
			'label' => __( 'Next review due', 'rackora' ),
			'type'  => 'date',
		),
		'_rackora_seo_title'          => array(
			'label'     => __( 'SEO title', 'rackora' ),
			'type'      => 'text',
			'postTypes' => array( 'post', 'page' ),
			'help'      => __( 'Replaces the document title and Open Graph title. Leave empty to use the post title. Ignored when an SEO plugin is active.', 'rackora' ),
		),
		'_rackora_seo_description'    => array(
			'label'     => __( 'SEO description', 'rackora' ),
			'type'      => 'textarea',
			'postTypes' => array( 'post', 'page' ),
			'help'      => __( 'Custom meta description for search engines and social cards. Leave empty to use the excerpt.', 'rackora' ),
		),
		'_rackora_primary_keyword'    => array(
			'label' => __( 'Primary keyword', 'rackora' ),
			'type'  => 'text',
			'help'  => __( 'For editorial review only; it is not output as meta keywords.', 'rackora' ),
		),
		'_rackora_search_intent'      => array(
			'label'   => __( 'Search intent', 'rackora' ),
			'type'    => 'select',
			'options' => array(
				''              => __( 'Not set', 'rackora' ),
				'informational' => __( 'Informational', 'rackora' ),
				'commercial'    => __( 'Commercial investigation', 'rackora' ),
				'transactional' => __( 'Transactional', 'rackora' ),
				'navigational'  => __( 'Navigational', 'rackora' ),
			),
		),
		'_rackora_pillar'             => array(
			'label' => __( 'Pillar', 'rackora' ),
			'type'  => 'text',
			'help'  => __( 'Only fill in an ownership that has been reviewed against your content architecture.', 'rackora' ),
		),
		'_rackora_robots'             => array(
			'label'     => __( 'Search indexing', 'rackora' ),
			'type'      => 'select',
			'postTypes' => array( 'post', 'page' ),
			'default'   => '',
			'options'   => array(
				''        => __( 'Allow indexing', 'rackora' ),
				'noindex' => __( 'Do not index this post', 'rackora' ),
			),
			'help'      => __( 'Outputs noindex,follow when search engines should skip this post.', 'rackora' ),
		),
	);
}

/**
 * 按字段类型清洗元数据值。
 *
 * @param mixed  $value    原始值。
 * @param string $meta_key 键名。
 * @return string
 */
function rackora_sanitize_post_meta( $value, $meta_key ) {
	$fields = rackora_post_meta_fields();
	$field  = isset( $fields[ $meta_key ] ) ? $fields[ $meta_key ] : array( 'type' => 'text' );

	if ( 'textarea' === $field['type'] ) {
		return sanitize_textarea_field( (string) $value );
	}

	$value = sanitize_text_field( (string) $value );

	switch ( $field['type'] ) {
		case 'select':
			return array_key_exists( $value, $field['options'] ) ? $value : (string) ( $field['default'] ?? '' );
		case 'date':
			return rackora_is_valid_ymd( $value ) ? $value : '';
		case 'number':
			return is_numeric( $value ) ? (string) (int) $value : '';
		default:
			return $value;
	}
}

/**
 * 注册文章、页面、标签与分类元数据。
 */
function rackora_register_meta() {
	foreach ( rackora_post_meta_fields() as $key => $field ) {
		$post_types = isset( $field['postTypes'] ) && is_array( $field['postTypes'] ) ? $field['postTypes'] : array( 'post' );
		foreach ( $post_types as $post_type ) {
			register_post_meta(
				$post_type,
				$key,
				array(
					'type'              => 'string',
					'single'            => true,
					'default'           => (string) ( $field['default'] ?? '' ),
					'show_in_rest'      => true,
					'sanitize_callback' => 'rackora_sanitize_post_meta',
					'auth_callback'     => static function ( $allowed, $meta_key, $post_id ) {
						return current_user_can( 'edit_post', $post_id );
					},
				)
			);
		}
	}

	$index_policy_args = array(
		'type'              => 'string',
		'single'            => true,
		'default'           => 'inherit',
		'sanitize_callback' => static function ( $value ) {
			return in_array( $value, array( 'inherit', 'index', 'noindex' ), true ) ? $value : 'inherit';
		},
	);

	register_term_meta( 'post_tag', 'rackora_index_policy', $index_policy_args );
	register_term_meta( 'category', 'rackora_index_policy', $index_policy_args );

	register_term_meta(
		'category',
		'rackora_featured_post',
		array(
			'type'              => 'integer',
			'single'            => true,
			'default'           => 0,
			'sanitize_callback' => 'absint',
		)
	);
}
add_action( 'init', 'rackora_register_meta' );

/**
 * 标签索引策略选项。
 *
 * @return array<string, string>
 */
function rackora_index_policy_options() {
	return array(
		'inherit' => __( 'Follow theme setting', 'rackora' ),
		'index'   => __( 'Allow indexing', 'rackora' ),
		'noindex' => __( 'Do not index', 'rackora' ),
	);
}

/**
 * 输出标签索引策略下拉框。
 *
 * @param string $current 当前值。
 */
function rackora_render_index_policy_select( $current ) {
	wp_nonce_field( 'rackora_term_meta', 'rackora_term_meta_nonce' );
	echo '<select name="rackora_index_policy" id="rackora-index-policy">';
	foreach ( rackora_index_policy_options() as $value => $label ) {
		printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $current, $value, false ), esc_html( $label ) );
	}
	echo '</select>';
	printf(
		'<p class="description">%s</p>',
		esc_html__( 'For tags, "Follow theme setting" uses Appearance → Rackora. For categories, inherit means allow indexing unless overridden here.', 'rackora' )
	);
}

/**
 * 新建标签与分类表单中的索引策略字段。
 */
function rackora_tag_add_fields() {
	echo '<div class="form-field"><label for="rackora-index-policy">' . esc_html__( 'Index policy', 'rackora' ) . '</label>';
	rackora_render_index_policy_select( 'inherit' );
	echo '</div>';
}
add_action( 'post_tag_add_form_fields', 'rackora_tag_add_fields' );
add_action( 'category_add_form_fields', 'rackora_tag_add_fields' );

/**
 * 编辑标签表单中的索引策略字段。
 *
 * @param WP_Term $term 当前标签。
 */
function rackora_tag_edit_fields( $term ) {
	$current = (string) get_term_meta( $term->term_id, 'rackora_index_policy', true );
	echo '<tr class="form-field"><th scope="row"><label for="rackora-index-policy">' . esc_html__( 'Index policy', 'rackora' ) . '</label></th><td>';
	rackora_render_index_policy_select( '' !== $current ? $current : 'inherit' );
	echo '</td></tr>';
}
add_action( 'post_tag_edit_form_fields', 'rackora_tag_edit_fields' );

/**
 * 编辑分类表单中的精选文章字段。
 *
 * @param WP_Term $term 当前分类。
 */
function rackora_category_edit_fields( $term ) {
	$policy  = (string) get_term_meta( $term->term_id, 'rackora_index_policy', true );
	$current = (int) get_term_meta( $term->term_id, 'rackora_featured_post', true );
	$posts   = get_posts(
		array(
			'post_type'              => 'post',
			'post_status'            => 'publish',
			'posts_per_page'         => 200,
			'cat'                    => $term->term_id,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);

	echo '<tr class="form-field"><th scope="row"><label for="rackora-index-policy">' . esc_html__( 'Index policy', 'rackora' ) . '</label></th><td>';
	rackora_render_index_policy_select( '' !== $policy ? $policy : 'inherit' );
	echo '</td></tr>';

	echo '<tr class="form-field"><th scope="row"><label for="rackora-featured-post">' . esc_html__( 'Featured post', 'rackora' ) . '</label></th><td>';
	echo '<select name="rackora_featured_post" id="rackora-featured-post"><option value="0">' . esc_html__( 'None', 'rackora' ) . '</option>';
	foreach ( $posts as $post ) {
		printf(
			'<option value="%1$d" %2$s>%3$s</option>',
			(int) $post->ID,
			selected( $current, (int) $post->ID, false ),
			esc_html( rackora_plain_text( get_the_title( $post ) ) . ' · ' . get_the_date( 'Y-m-d', $post ) )
		);
	}
	echo '</select>';
	printf( '<p class="description">%s</p>', esc_html__( 'Highlighted at the top of this category archive. Leave as None to hide the entry.', 'rackora' ) );
	echo '</td></tr>';
}
add_action( 'category_edit_form_fields', 'rackora_category_edit_fields' );

/**
 * 保存标签与分类的主题元数据。
 *
 * @param int $term_id 分类法项 ID。
 */
function rackora_save_term_meta( $term_id ) {
	if ( ! isset( $_POST['rackora_term_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['rackora_term_meta_nonce'] ), 'rackora_term_meta' ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_term', $term_id ) ) {
		return;
	}

	if ( isset( $_POST['rackora_index_policy'] ) ) {
		update_term_meta( $term_id, 'rackora_index_policy', sanitize_key( $_POST['rackora_index_policy'] ) );
	}
	if ( isset( $_POST['rackora_featured_post'] ) ) {
		update_term_meta( $term_id, 'rackora_featured_post', absint( $_POST['rackora_featured_post'] ) );
	}
}
add_action( 'created_post_tag', 'rackora_save_term_meta' );
add_action( 'edited_post_tag', 'rackora_save_term_meta' );
add_action( 'created_category', 'rackora_save_term_meta' );
add_action( 'edited_category', 'rackora_save_term_meta' );

/**
 * 判定文章复核日期的状态（overdue / due_soon / scheduled / ''）。
 *
 * 均使用 YYYY-MM-DD 字符串按字典序比较，调用方应传入站点时区的日期。
 *
 * @param string $due_date    复核日期（YYYY-MM-DD）。
 * @param string $today       站点今日日期（YYYY-MM-DD），为空时自动取站点当前日期。
 * @param string $soon_cutoff 即将到期截止日（YYYY-MM-DD），为空时默认为今日起 14 天后。
 * @return string
 */
function rackora_review_due_status( $due_date, $today = '', $soon_cutoff = '' ) {
	$due_date = trim( (string) $due_date );
	if ( ! rackora_is_valid_ymd( $due_date ) ) {
		return '';
	}

	if ( '' === $today || '' === $soon_cutoff ) {
		$now = current_datetime();
		if ( '' === $today ) {
			$today = $now->format( 'Y-m-d' );
		}
		if ( '' === $soon_cutoff ) {
			$soon_cutoff = $now->modify( '+14 days' )->format( 'Y-m-d' );
		}
	}

	if ( $due_date < $today ) {
		return 'overdue';
	}
	if ( $due_date <= $soon_cutoff ) {
		return 'due_soon';
	}
	return 'scheduled';
}

/**
 * 在后台文章列表中追加「下次复核」列。
 *
 * @param array<string, string> $columns 现有列。
 * @return array<string, string>
 */
function rackora_admin_review_column( $columns ) {
	$columns['rackora_review_due'] = __( 'Next review due', 'rackora' );
	return $columns;
}

/**
 * 渲染后台文章列表中的复核日期与状态标识。
 *
 * @param string $column  列名。
 * @param int    $post_id 文章 ID。
 */
function rackora_admin_review_column_value( $column, $post_id ) {
	if ( 'rackora_review_due' !== $column ) {
		return;
	}

	$due    = (string) get_post_meta( $post_id, '_rackora_review_due', true );
	$status = rackora_review_due_status( $due );
	if ( '' === $status ) {
		echo '<span aria-hidden="true">&mdash;</span>';
		return;
	}

	echo esc_html( $due );
	if ( 'overdue' === $status ) {
		printf( ' <span style="color:#b32d2e;font-weight:600;">(%s)</span>', esc_html__( 'Overdue', 'rackora' ) );
	} elseif ( 'due_soon' === $status ) {
		printf( ' <span style="color:#996800;font-weight:600;">(%s)</span>', esc_html__( 'Due soon', 'rackora' ) );
	}
}

/**
 * 将「下次复核」列声明为可排序列。
 *
 * @param array<string, string> $columns 可排序列。
 * @return array<string, string>
 */
function rackora_admin_review_sortable_column( $columns ) {
	$columns['rackora_review_due'] = 'rackora_review_due';
	return $columns;
}

/**
 * 在后台文章列表筛选栏添加复核状态下拉框。
 *
 * @param string $post_type 当前内容类型。
 */
function rackora_admin_review_filter_dropdown( $post_type ) {
	if ( 'post' !== $post_type ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 后台列表只读筛选参数。
	$current = isset( $_GET['rackora_review_filter'] ) ? sanitize_key( wp_unslash( $_GET['rackora_review_filter'] ) ) : '';
	$options = array(
		''          => __( 'All review statuses', 'rackora' ),
		'attention' => __( 'Needs review (overdue or due soon)', 'rackora' ),
		'overdue'   => __( 'Review overdue', 'rackora' ),
		'due_soon'  => __( 'Review due within 14 days', 'rackora' ),
		'scheduled' => __( 'Has review date', 'rackora' ),
	);

	echo '<label class="screen-reader-text" for="rackora-review-filter">' . esc_html__( 'Filter by review status', 'rackora' ) . '</label>';
	echo '<select name="rackora_review_filter" id="rackora-review-filter">';
	foreach ( $options as $value => $label ) {
		printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $value ), selected( $current, $value, false ), esc_html( $label ) );
	}
	echo '</select>';
}

/**
 * 处理后台文章列表的复核状态筛选与排序。
 *
 * @param WP_Query $query 主查询。
 */
function rackora_admin_review_query( $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || 'post' !== $query->get( 'post_type' ) ) {
		return;
	}

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- 后台列表只读筛选参数。
	$filter  = isset( $_GET['rackora_review_filter'] ) ? sanitize_key( wp_unslash( $_GET['rackora_review_filter'] ) ) : '';
	$orderby = $query->get( 'orderby' );

	if ( '' === $filter && 'rackora_review_due' !== $orderby ) {
		return;
	}

	$existing = $query->get( 'meta_query' );
	$clauses  = is_array( $existing ) ? $existing : array();
	$now      = current_datetime();
	$today    = $now->format( 'Y-m-d' );
	$cutoff   = $now->modify( '+14 days' )->format( 'Y-m-d' );

	switch ( $filter ) {
		case 'overdue':
			$clauses['rackora_review_filter'] = array(
				'relation'               => 'AND',
				'rackora_review_due_val' => array(
					'key'     => '_rackora_review_due',
					'value'   => $today,
					'compare' => '<',
				),
				array(
					'key'     => '_rackora_review_due',
					'value'   => '',
					'compare' => '!=',
				),
			);
			break;
		case 'due_soon':
			$clauses['rackora_review_due_val'] = array(
				'key'     => '_rackora_review_due',
				'value'   => array( $today, $cutoff ),
				'compare' => 'BETWEEN',
			);
			break;
		case 'attention':
			$clauses['rackora_review_filter'] = array(
				'relation'               => 'AND',
				'rackora_review_due_val' => array(
					'key'     => '_rackora_review_due',
					'value'   => $cutoff,
					'compare' => '<=',
				),
				array(
					'key'     => '_rackora_review_due',
					'value'   => '',
					'compare' => '!=',
				),
			);
			break;
		case 'scheduled':
			$clauses['rackora_review_due_val'] = array(
				'key'     => '_rackora_review_due',
				'value'   => '',
				'compare' => '!=',
			);
			break;
	}

	if ( 'rackora_review_due' === $orderby ) {
		if ( '' === $filter ) {
			$clauses['rackora_review_order'] = array(
				'relation'               => 'OR',
				'rackora_review_due_val' => array(
					'key'     => '_rackora_review_due',
					'compare' => 'EXISTS',
				),
				array(
					'key'     => '_rackora_review_due',
					'compare' => 'NOT EXISTS',
				),
			);
			$query->set( 'rackora_review_nulls_last', true );
		}
		$query->set( 'orderby', 'rackora_review_due_val' );
	}

	$query->set( 'meta_query', $clauses );
}

/**
 * 按「下次复核」排序时将未设置复核日期（NULL 或空值）的文章固定置底，
 * 避免升序排序时未设日期的文章排在已过期文章之前。
 *
 * @param string   $orderby SQL ORDER BY 子句。
 * @param WP_Query $query   当前查询。
 * @return string
 */
function rackora_admin_review_orderby_nulls_last( $orderby, $query ) {
	if ( ! $query->get( 'rackora_review_nulls_last' ) ) {
		return $orderby;
	}
	if ( preg_match( '/\b([a-zA-Z0-9_]+)\.meta_value\b/', $orderby, $match ) ) {
		$col     = $match[1] . '.meta_value';
		$orderby = "CASE WHEN {$col} IS NULL OR {$col} = '' THEN 1 ELSE 0 END ASC, " . $orderby;
	}
	return $orderby;
}

/**
 * 注册后台文章列表的复核列、筛选器与排序钩子。
 */
function rackora_register_admin_review_ui() {
	if ( ! is_admin() ) {
		return;
	}

	add_filter( 'manage_post_posts_columns', 'rackora_admin_review_column' );
	add_action( 'manage_post_posts_custom_column', 'rackora_admin_review_column_value', 10, 2 );
	add_filter( 'manage_edit-post_sortable_columns', 'rackora_admin_review_sortable_column' );
	add_action( 'restrict_manage_posts', 'rackora_admin_review_filter_dropdown' );
	add_action( 'pre_get_posts', 'rackora_admin_review_query' );
	add_filter( 'posts_orderby', 'rackora_admin_review_orderby_nulls_last', 10, 2 );
}
add_action( 'admin_init', 'rackora_register_admin_review_ui' );

/**
 * 渲染仪表盘「待复核文章」小组件。
 */
function rackora_render_review_dashboard_widget() {
	$now    = current_datetime();
	$today  = $now->format( 'Y-m-d' );
	$cutoff = $now->modify( '+14 days' )->format( 'Y-m-d' );

	$posts = get_posts(
		array(
			'post_type'              => 'post',
			'post_status'            => 'publish',
			'posts_per_page'         => 10,
			'meta_key'               => '_rackora_review_due', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'orderby'                => 'meta_value',
			'order'                  => 'ASC',
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
			'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				'relation' => 'AND',
				array(
					'key'     => '_rackora_review_due',
					'value'   => '',
					'compare' => '!=',
				),
				array(
					'key'     => '_rackora_review_due',
					'value'   => $cutoff,
					'compare' => '<=',
				),
			),
		)
	);

	if ( ! $posts ) {
		echo '<p>' . esc_html__( 'No posts are overdue or due for review within the next 14 days.', 'rackora' ) . '</p>';
		return;
	}

	echo '<ul style="margin:0;">';
	foreach ( $posts as $post ) {
		$due      = (string) get_post_meta( $post->ID, '_rackora_review_due', true );
		$status   = rackora_review_due_status( $due, $today, $cutoff );
		$title    = rackora_plain_text( get_the_title( $post ) );
		$edit_url = get_edit_post_link( $post->ID );
		$badge    = 'overdue' === $status
			? sprintf( '<span style="color:#b32d2e;font-weight:600;">%s</span>', esc_html__( 'Overdue', 'rackora' ) )
			: sprintf( '<span style="color:#996800;font-weight:600;">%s</span>', esc_html__( 'Due soon', 'rackora' ) );

		echo '<li style="display:flex;justify-content:space-between;gap:12px;align-items:baseline;padding:6px 0;border-bottom:1px solid #f0f0f1;">';
		if ( $edit_url ) {
			printf( '<a href="%1$s">%2$s</a>', esc_url( $edit_url ), esc_html( $title ) );
		} else {
			echo '<span>' . esc_html( $title ) . '</span>';
		}
		printf( '<span style="white-space:nowrap;font-size:12px;color:#50575e;">%1$s · %2$s</span>', esc_html( $due ), $badge ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $badge 已转义。
		echo '</li>';
	}
	echo '</ul>';

	$all_url = add_query_arg(
		array(
			'post_type'             => 'post',
			'rackora_review_filter' => 'attention',
		),
		admin_url( 'edit.php' )
	);
	printf(
		'<p style="margin:12px 0 0;"><a href="%1$s">%2$s</a></p>',
		esc_url( $all_url ),
		esc_html__( 'View all posts needing review', 'rackora' )
	);
}

/**
 * 为可编辑文章的后台用户注册仪表盘复核提醒小组件。
 */
function rackora_register_review_dashboard_widget() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		return;
	}

	wp_add_dashboard_widget(
		'rackora_review_due_widget',
		__( 'Posts due for review', 'rackora' ),
		'rackora_render_review_dashboard_widget'
	);
}
add_action( 'wp_dashboard_setup', 'rackora_register_review_dashboard_widget' );
