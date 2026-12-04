<?php
/**
 * 施工事例の並び順：案件番号の新しい順
 *
 * 2026/12/04 ユーザー「取り込み順ではなく、できれば新しい順にして。
 *   案件番号がちょっと変わっているもの・番号がない物は一番後ろにもってきて」
 *   （案件番号のはじめの4けたは「西暦の下2けた＋施工月」。例：2205-0348 ＝ 2022年5月）
 *
 * ・管理画面の施工事例の一覧（見出しで並べかえていないとき）
 * ・サイトの施工事例の一覧／箇所ごと・エリアごとの一覧
 * を、案件番号の大きい順（＝新しい順）に並べます。
 * 「4けた-4けた」でないもの（2621、2205-0348-07、0000-0000 など）と、番号が無いものは一番うしろ。
 * 同じ並びの中は、登録日の新しい順です。
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'pre_get_posts', function ( $q ) {
	if ( ! $q->is_main_query() ) return;
	if ( is_admin() ) {
		if ( $q->get( 'post_type' ) !== 'ymkrf_works' ) return;
		if ( ! empty( $_GET['orderby'] ) ) return; /* 見出しで並べかえたときは、そちらを優先 */
	} else {
		if ( ! ( $q->is_post_type_archive( 'ymkrf_works' )
		      || $q->is_tax( array( 'ymkrf_works_cat', 'ymkrf_works_area' ) ) ) ) return;
	}
	$q->set( 'ymkrf_case_order', 1 );
}, 30 );

add_filter( 'posts_clauses', function ( $c, $q ) {
	if ( ! $q->get( 'ymkrf_case_order' ) ) return $c;
	global $wpdb;
	$c['join'] .= " LEFT JOIN {$wpdb->postmeta} AS ycase ON ( ycase.post_id = {$wpdb->posts}.ID AND ycase.meta_key = '_ymkrf_case_no' ) ";
	/* 正しい形（西暦の下2けた＋施工月（01〜12）-4けた。例 2205-0348。カンマで2つ入っているものは1つ目で判断）なら 1、
	   ちがう・無いなら 0（9999-9999・0000-0000 のような仮の番号も、月が合わないので 0 になります） */
	$ok = "( COALESCE( ycase.meta_value, '' ) REGEXP '^[0-9]{2}(0[1-9]|1[0-2])-[0-9]{4}([^0-9-]|$)' )";
	$c['orderby'] = "{$ok} DESC, LEFT( COALESCE( ycase.meta_value, '' ), 9 ) DESC, {$wpdb->posts}.post_date DESC";
	return $c;
}, 10, 2 );
