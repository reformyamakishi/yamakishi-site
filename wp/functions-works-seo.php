<?php
/**
 * 施工事例ページ：見出し・題名・説明文を「SEOに強い形」にする（テスト中）
 *
 * 2026/12/04 ユーザー「こちらの施工事例に担当した店舗書いてあるし、白山市、エコキュートと色々テキストが被るな」
 *   →「見出しを短く、詳しくは表で」／「SEOに強いページにしてほしい」
 *   （「K様」は検索されない言葉なので、題名・見出しに入れません）
 *
 * テスト中の施工事例（ymkrf_works_seo_tests() の案件番号）だけ、次のようにします。
 *   ・ページの見出し（h1）……「白山市のエコキュート交換」（どこで＋なにを）
 *       上の小さな札（箇所・市）と「施工店舗：○○店」は出さない（下の「こちらの施工事例」の表にあるため）
 *   ・パンくずの最後 ………… 見出しと同じ言葉
 *   ・ページの見出し（h1）……［施工事例］の札＋「白山市｜エコキュート交換｜約51万円・工期半日」（12/04 変更）
 *   ・ページの題名（title）…「施工事例｜白山市｜エコキュート交換｜約51万円・工期半日」（12/04 変更）
 *   ・説明文（description）…「白山市でエコキュート交換をした施工事例です（工事費約51万円・工期半日／担当：川北店）。」＋工事の内容
 * よければ ymkrf_works_seo_tests() を空の配列にせず、ymkrf_works_seo_on() が いつも true を返すようにすれば全部の施工事例になります。
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** テスト中の案件番号 */
function ymkrf_works_seo_tests() {
	return array( '2607-0371' );
}

/** この施工事例で新しい形を使うか */
function ymkrf_works_seo_on( $post_id ) {
	/* 2026/12/04 ユーザー「いったんここまでの施工事例全ページを修正して」→ 全部の施工事例でこの形に */
	return get_post_type( $post_id ) === 'ymkrf_works';
}

/* 点検（見るだけ）：同じ題名になってしまう施工事例の組を返します */
add_action( 'wp_ajax_ymkrf_works_seo_dupes', function () {
	if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'no' );
	check_ajax_referer( 'ymkrf_works_recat', 'nonce' );
	$ids = get_posts( array( 'post_type' => 'ymkrf_works', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ), 'posts_per_page' => -1, 'fields' => 'ids' ) );
	$map = array();
	foreach ( $ids as $id ) $map[ ymkrf_works_seo_doc_title( $id ) ][] = $id;
	$d = array_filter( $map, function ( $v ) { return count( $v ) > 1; } );
	uasort( $d, function ( $a, $b ) { return count( $b ) - count( $a ); } );
	wp_send_json_success( array( 'total' => count( $ids ), 'groups' => count( $d ), 'posts' => array_sum( array_map( 'count', $d ) ), 'top' => array_slice( array_map( 'count', $d ), 0, 15, true ), 'ex' => array_slice( $d, 0, 3, true ) ) );
} );

/** 「エコキュート交換」「キッチンリフォーム」「お風呂・洗面化粧台のリフォーム」など、なにをした工事か */
function ymkrf_works_seo_work( $post_id ) {
	$cats = ymkrf_works_term_names( $post_id, 'ymkrf_works_cat' );
	$cats = array_values( array_filter( $cats, function ( $v ) { return $v !== 'その他'; } ) );
	if ( ! $cats ) return 'リフォーム';
	if ( count( $cats ) === 1 ) {
		/* 「エコキュート交換の事例」→「エコキュート交換」、「キッチンリフォーム事例」→「キッチンリフォーム」 */
		return preg_replace( '/の?事例$/u', '', ymkrf_works_part_title_word( $cats[0] ) );
	}
	return implode( '・', array_slice( $cats, 0, 2 ) ) . ( count( $cats ) > 2 ? 'など' : '' ) . 'のリフォーム';
}

/** 見出し：「白山市のエコキュート交換」 */
function ymkrf_works_seo_h1( $post_id ) {
	$area = ymkrf_works_area_name( $post_id );
	$work = ymkrf_works_seo_work( $post_id );
	return ( $area !== '' ? $area . 'の' : '' ) . $work;
}

/** 題名と見出し：「白山市のエコキュート交換事例｜約51万円・工期半日」
 *  （2026/12/04 ユーザー「白山市のエコキュート交換事例｜約51万円・工期半日 ってタイトルで」→ ページの見出しも題名と同じに） */
function ymkrf_works_seo_title( $post_id ) {
	$tail = ymkrf_works_seo_tail( $post_id );
	return ymkrf_works_seo_h1( $post_id ) . '事例' . ( $tail !== '' ? '｜' . $tail : '' );
}

/** 見出し（h1）の文字：「白山市｜エコキュート交換｜約51万円・工期半日」
 *  （2026/12/04 ユーザー「施工事例　白山市｜エコキュート交換｜約51万円・工期半日 で施工事例を来店予約みたいにオレンジで囲って」
 *    → 見出しの頭に「施工事例」のオレンジの札。札は single-ymkrf_works.php で付けます） */
function ymkrf_works_seo_heading( $post_id ) {
	$area = ymkrf_works_area_name( $post_id );
	return implode( '｜', array_values( array_filter( array(
		$area, ymkrf_works_seo_work( $post_id ), ymkrf_works_seo_tail( $post_id ),
	), function ( $v ) { return $v !== ''; } ) ) );
}

/** 見出し（h1）のHTML：区切り「｜」ごとに改行してよい場所にする（スマホで「エコキュー／ト交換」のように切れないように。2026/12/07） */
function ymkrf_works_seo_heading_html( $post_id ) {
	$area = ymkrf_works_area_name( $post_id );
	$segs = array_values( array_filter( array( $area, ymkrf_works_seo_work( $post_id ), ymkrf_works_seo_tail( $post_id ) ),
		function ( $v ) { return $v !== ''; } ) );
	$out = array();
	foreach ( $segs as $sg ) $out[] = '<span class="p-work__seg">' . esc_html( $sg ) . '</span>';
	return implode( '<span class="p-work__sep">｜</span>', $out );
}

/** ページの題名（title）：「施工事例｜白山市｜エコキュート交換｜約51万円・工期半日」（見出しと同じ言葉） */
function ymkrf_works_seo_doc_title( $post_id ) {
	return '施工事例｜' . ymkrf_works_seo_heading( $post_id );
}

/** 金額・工期（「約51万円・工期半日」） */
function ymkrf_works_seo_tail( $post_id ) {
	$price = ymkrf_works_price_short( $post_id );
	$peri  = trim( (string) get_post_meta( $post_id, '_ymkrf_period', true ) );
	return implode( '・', array_values( array_filter( array( $price, $peri !== '' ? '工期' . $peri : '' ) ) ) );
}

/* ページの題名（title） */
add_filter( 'document_title_parts', function ( $parts ) {
	if ( ! is_singular( 'ymkrf_works' ) ) return $parts;
	$id = get_queried_object_id();
	if ( ! $id || ! ymkrf_works_seo_on( $id ) ) return $parts;
	$parts['title'] = ymkrf_works_seo_doc_title( $id );
	return $parts;
}, 30 );

/* SEO SIMPLE PACK が題名を出しているときは、そちらにも同じ題名を渡します（og:title も同じ） */
function ymkrf_works_seo_full_title() {
	if ( ! is_singular( 'ymkrf_works' ) ) return '';
	$id = get_queried_object_id();
	if ( ! $id || ! ymkrf_works_seo_on( $id ) ) return '';
	return ymkrf_works_seo_doc_title( $id ) . ' | ' . get_bloginfo( 'name' );
}
add_filter( 'pre_get_document_title', function ( $t ) { $n = ymkrf_works_seo_full_title(); return $n !== '' ? $n : $t; }, 99 );
add_filter( 'ssp_output_title',       function ( $t ) { $n = ymkrf_works_seo_full_title(); return $n !== '' ? $n : $t; }, 99 );
add_filter( 'ssp_output_og_title',    function ( $t ) { $n = ymkrf_works_seo_full_title(); return $n !== '' ? $n : $t; }, 99 );

/* 説明文（description）。inc/functions-works.php の説明文に、フィルターで差しこみます */
add_filter( 'ymkrf_works_meta_desc', function ( $desc, $id ) {
	if ( ! ymkrf_works_seo_on( $id ) ) return $desc;
	$area = ymkrf_works_area_name( $id );
	$work = ymkrf_works_seo_work( $id );
	$info = array();
	$pr   = ymkrf_works_price_short( $id );
	if ( $pr ) $info[] = '工事費' . $pr;
	$peri = trim( (string) get_post_meta( $id, '_ymkrf_period', true ) );
	if ( $peri !== '' ) $info[] = '工期' . $peri;
	$shop = function_exists( 'ymkrf_works_shop_name' ) ? ymkrf_works_shop_name( $id ) : '';
	$head = ( $area !== '' ? $area . 'で' : '' ) . $work . 'をした施工事例です'
	      . ( $info || $shop ? '（' . implode( '・', $info ) . ( $shop ? ( $info ? '／' : '' ) . '担当：' . $shop : '' ) . '）' : '' ) . '。';
	$body = trim( wp_strip_all_tags( (string) get_post_field( 'post_excerpt', $id ) ) );
	if ( $body === '' ) $body = trim( wp_strip_all_tags( (string) get_post_field( 'post_content', $id ) ) );
	if ( $body === '' && function_exists( 'ymkrf_works_items' ) ) $body = implode( '／', ymkrf_works_items( $id ) );
	return trim( preg_replace( '/\s+/u', ' ', $head . $body ) );
}, 10, 2 );
