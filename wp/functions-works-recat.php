<?php
/**
 * 施工事例「修理・小工事」の振り分けなおし（1回だけ使う道具）
 *
 * 2026/12/04 ユーザー「施工事例のページですが、修理・小工事の箇所に、IHやビルトインコンロがあったりしている。これ、自動修正して」
 *            「キチンと分別して振り分けて」
 *
 * 「工事の内容」を読んで、機器の交換・取付（IH・コンロ、レンジフード、オイルタンク など）は
 * その箇所へ移します。水栓・鍵・部品の交換、修理・補修は「修理・小工事」のまま残します。
 *
 * ・振り分けの表は、Claude が「工事の内容」を1件ずつ確かめて作り、ここへ送ります（wp_ajax_ymkrf_works_recat）。
 * ・前の箇所は、オプション ymkrf_works_recat_log に残します。「元に戻す」（wp_ajax_ymkrf_works_recat_undo）で戻せます。
 * ・箇所が変わると、題名（手で直していないもの）とURLも保存のときに自動で付け直されます。
 *
 * 終わったら、このファイルと functions.php の読み込み行を消してかまいません。
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* 送るときに使う合言葉（nonce）を出すだけの画面：ツール → 施工事例の振り分け */
add_action( 'admin_menu', function () {
	add_management_page( '施工事例の振り分け', '施工事例の振り分け', 'manage_options', 'ymkrf-works-recat', function () {
		$log = get_option( 'ymkrf_works_recat_log' );
		echo '<div class="wrap"><h1>施工事例「修理・小工事」の振り分け</h1>';
		echo '<p id="ymkrf-recat" data-nonce="' . esc_attr( wp_create_nonce( 'ymkrf_works_recat' ) ) . '">この画面は作業用です。</p>';
		if ( is_array( $log ) && $log ) {
			echo '<p>' . count( $log ) . ' 件を振り分けました（' . esc_html( (string) get_option( 'ymkrf_works_recat_date' ) ) . '）。</p>';
		}
		echo '</div>';
	} );
} );

add_action( 'wp_ajax_ymkrf_works_recat', function () {
	if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'no' );
	check_ajax_referer( 'ymkrf_works_recat', 'nonce' );
	$map = json_decode( wp_unslash( (string) ( $_POST['map'] ?? '' ) ), true );
	if ( ! is_array( $map ) ) wp_send_json_error( 'map' );

	$order = array_keys( ymkrf_works_parts_master() );
	$log   = get_option( 'ymkrf_works_recat_log' );
	if ( ! is_array( $log ) ) $log = array();
	$done = array(); $skip = array();

	foreach ( $map as $id => $slugs ) {
		$id = (int) $id;
		$p  = get_post( $id );
		if ( ! $p || $p->post_type !== 'ymkrf_works' ) { $skip[] = $id; continue; }
		$now = wp_get_object_terms( $id, 'ymkrf_works_cat', array( 'fields' => 'slugs' ) );
		if ( is_wp_error( $now ) || ! in_array( 'repair', $now, true ) ) { $skip[] = $id; continue; } /* 修理・小工事でないものはさわりません */

		$slugs = array_values( array_unique( array_filter( (array) $slugs, function ( $s ) use ( $order ) {
			return in_array( $s, $order, true );
		} ) ) );
		if ( ! $slugs ) { $skip[] = $id; continue; }
		/* 修理・小工事以外にもともと付いていた箇所は残します */
		foreach ( $now as $s ) if ( $s !== 'repair' && ! in_array( $s, $slugs, true ) ) $slugs[] = $s;
		usort( $slugs, function ( $a, $b ) use ( $order ) { return array_search( $a, $order, true ) - array_search( $b, $order, true ); } );

		$ids = array();
		foreach ( $slugs as $s ) { $t = get_term_by( 'slug', $s, 'ymkrf_works_cat' ); if ( $t ) $ids[] = (int) $t->term_id; }
		if ( ! $ids ) { $skip[] = $id; continue; }

		if ( ! isset( $log[ $id ] ) ) $log[ $id ] = $now;  /* 前の箇所を控えておきます */
		wp_set_object_terms( $id, $ids, 'ymkrf_works_cat', false );
		clean_post_cache( $id );
		/* 題名・URLを新しい箇所で付け直します（手で直した題名はそのまま） */
		wp_update_post( array( 'ID' => $id ) );
		$done[] = $id;
	}
	update_option( 'ymkrf_works_recat_log', $log, false );
	update_option( 'ymkrf_works_recat_date', current_time( 'Y-m-d H:i' ), false );
	delete_transient( 'ymkrf_works_cat_counts' );
	wp_send_json_success( array( 'done' => count( $done ), 'skip' => $skip ) );
} );

/* 元に戻す */
add_action( 'wp_ajax_ymkrf_works_recat_undo', function () {
	if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'no' );
	check_ajax_referer( 'ymkrf_works_recat', 'nonce' );
	$log = get_option( 'ymkrf_works_recat_log' );
	if ( ! is_array( $log ) ) wp_send_json_error( 'nolog' );
	$n = 0;
	foreach ( $log as $id => $slugs ) {
		$ids = array();
		foreach ( (array) $slugs as $s ) { $t = get_term_by( 'slug', $s, 'ymkrf_works_cat' ); if ( $t ) $ids[] = (int) $t->term_id; }
		wp_set_object_terms( (int) $id, $ids, 'ymkrf_works_cat', false );
		clean_post_cache( (int) $id );
		wp_update_post( array( 'ID' => (int) $id ) );
		$n++;
	}
	delete_option( 'ymkrf_works_recat_log' );
	delete_transient( 'ymkrf_works_cat_counts' );
	wp_send_json_success( array( 'undone' => $n ) );
} );

/* 案件番号の点検（見るだけ）：案件番号が空・形がちがう施工事例の一覧を返します（2026/12/04 ユーザー「案件番号のない物は3つだけ？」） */
add_action( 'wp_ajax_ymkrf_works_nocase', function () {
	if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'no' );
	check_ajax_referer( 'ymkrf_works_recat', 'nonce' );
	$ids = get_posts( array( 'post_type' => 'ymkrf_works', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids' ) );
	$out = array( 'total' => count( $ids ), 'empty' => array(), 'odd' => array() );
	foreach ( $ids as $id ) {
		$no = trim( (string) get_post_meta( $id, '_ymkrf_case_no', true ) );
		$ts = wp_get_object_terms( $id, 'ymkrf_works_cat', array( 'fields' => 'names' ) );
		$row = array( 'id' => $id, 'no' => $no, 'status' => get_post_status( $id ), 'title' => get_the_title( $id ), 'part' => is_wp_error( $ts ) ? '' : implode( '・', $ts ) );
		if ( $no === '' ) { $out['empty'][] = $row; continue; }
		foreach ( preg_split( '/[,、，\s]+/u', $no ) as $one ) {
			if ( $one === '' ) continue;
			if ( ! preg_match( '/^\d{4}-\d{4}$/', $one ) || $one === '0000-0000' ) { $out['odd'][] = $row; break; }
		}
	}
	wp_send_json_success( $out );
} );
