<?php
/**
 * 商品一覧の並べかえ（ドラッグ） ─ リフォームヤマキシ
 *
 * 置き場所： wp-content/themes/ymkrf/inc/functions-product-sort.php
 *
 * （2026/09/25 ユーザー指示
 *   「トイレのダッシュボード、【手洗いカウンター付】は下部へもってきて。
 *     ちなみに順序をこちらで変更できるようにしてほしいな、
 *     キッチン、ユニットバス、トイレ、洗面化粧台のダッシュボード一覧」）
 *
 * ■ どう使うか
 *   ダッシュボード → 商品 → 分類で「キッチン」などにしぼると、
 *   行をつかんで上下に動かせるようになります。
 *   手を放したところで、そのまま保存されます。
 *   「順序」の数字を打ち直す必要はありません。
 *
 * ■ 中で何をしているか
 *   並べたとおりに、上から 1, 2, 3 … と「順序」（wp_posts の menu_order）を
 *   ふり直しています。ホームページの商品一覧も、この順序で並びます。
 *
 * ■ 動かないとき
 *   ・分類でしぼっていないとき（ぜんぶの商品を見ているとき）
 *   ・見出し（価格など）を押して並べかえているとき
 *   ・検索しているとき、2ページ目を見ているとき
 *   は、まぎらわしいので、つかめないようにしてあります。
 */
if ( ! defined( 'ABSPATH' ) ) exit;


/** ドラッグで並べかえられる分類 */
function ymkrf_sortable_cats() {
	/* キッチン・ユニットバス・トイレ・洗面化粧台（ユーザー指示の4つ）に、
	   ふだんよく触る分類を足しています。増やしたいときは、ここに書きます。 */
	/* キッチン・お風呂・トイレ・洗面化粧台は、グレード順（価格の安い順）で自動で並ぶようにしたので外しました
	   （2026/10/27 ユーザー「パック商品となっているトイレ、キッチン、バス、洗面化粧台なんですが、
	     番号設定なしにして、ZからA最後プレミアムの順（価格が安い順）にして」） */
	/* 換気扇・レンジフードも足しました（2026/12/10 ユーザー「キッチンのレンジフードとわけてほしい」「順序も」） */
	return array( 'cooktop', 'pack4', 'ventilation' );
}

/** グレード順（J → … → A → S → SS → SSS → プレミアム、同じなら価格の安い順）で自動で並べる分類 */
function ymkrf_grade_sorted_cats() {
	return array( 'kitchen', 'bathroom', 'toilet', 'lavatory' );
}

/**
 * 同じ分類の中の「区分」。区分ごとに 1, 2, 3 … と順序をふります。
 * 換気扇・レンジフードは「キッチンのレンジフード」と「浴室・脱衣所の暖房機」で分けます。
 * ほかの分類は区分なし（''）＝分類の中で通し番号のままです。
 * （2026/12/10 ユーザー「換気扇増やす予定なので、序列は区分ごとにして。だからいま入っている高須は１になるね」）
 */
function ymkrf_sort_group_of( $post_id ) {
	if ( ! function_exists( 'ymkrf_vent_product_key' ) ) return '';
	if ( ! has_term( 'ventilation', 'ymkrf_product_cat', $post_id ) ) return '';
	if ( function_exists( 'ymkrf_vent_product_group' ) ) return 'vent-' . ymkrf_vent_product_group( $post_id );   /* キッチン／浴室／脱衣所 */
	return ymkrf_vent_product_key( $post_id ) === 'bath' ? 'vent-bath' : 'vent-kitchen';
}

/**
 * いまの画面が「ドラッグで並べかえてよい一覧」かどうか。
 * そうなら分類のスラッグを、ちがうなら '' を返します。
 */
function ymkrf_sortable_now() {

	if ( ! is_admin() ) return '';
	if ( ! current_user_can( 'edit_posts' ) ) return '';

	$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $s || $s->base !== 'edit' || $s->post_type !== 'ymkrf_product' ) return '';

	$cat = isset( $_GET['ymkrf_product_cat'] )
		? sanitize_title( wp_unslash( $_GET['ymkrf_product_cat'] ) ) : '';
	if ( ! in_array( $cat, ymkrf_sortable_cats(), true ) ) return '';

	/* 見出しで並べかえ中・検索中・2ページ目以降は、つかめないようにします */
	if ( ! empty( $_GET['orderby'] ) ) return '';
	if ( ! empty( $_GET['s'] ) ) return '';
	if ( ! empty( $_GET['paged'] ) && (int) $_GET['paged'] > 1 ) return '';
	if ( ! empty( $_GET['post_status'] ) && $_GET['post_status'] === 'trash' ) return '';

	return $cat;
}


/* ============================================================
   画面の仕掛け
   ============================================================ */
add_action( 'admin_enqueue_scripts', function () {

	$cat = ymkrf_sortable_now();
	if ( $cat === '' ) return;

	wp_enqueue_script( 'jquery-ui-sortable' );

	$nonce = wp_create_nonce( 'ymkrf_product_sort' );
	$ajax  = esc_url_raw( admin_url( 'admin-ajax.php' ) );

	$js = <<<JS
jQuery(function ($) {

  var \$list = $('#the-list');
  if (!\$list.length || \$list.find('tr').length < 2) return;

  /* 動かせることが分かるように、行の左はしに目じるしを出します */
  \$list.closest('table').addClass('ymkrf-sortable');

  var \$msg = $('<div class="ymkrf-sortmsg"></div>').insertBefore(\$list.closest('table'));

  function say(text, ok) {
    \$msg.text(text).css('color', ok ? '#0a6b2d' : '#b32d2e').show();
    if (ok) setTimeout(function () { \$msg.fadeOut(400); }, 2200);
  }

  \$list.sortable({
    items: '> tr:not(.ymkrf-vgrp-head)',   /* 換気扇のまとまりの見出し行は動かしません */
    axis: 'y',
    cursor: 'move',
    opacity: 0.8,
    placeholder: 'ymkrf-sortph',
    /* 押しても動かないもの（リンクや入力欄）は、そのまま押せるようにします */
    cancel: 'a, input, select, button, textarea, .row-actions, .inline-edit-row',
    helper: function (e, tr) {
      var \$o = tr.children();
      var \$h = tr.clone();
      \$h.children().each(function (i) { $(this).width(\$o.eq(i).width()); });
      return \$h;
    },
    start: function () { \$msg.hide(); },
    update: function () {

      /* 換気扇：ちがうまとまりに入れてしまっても、元のまとまりにもどします */
      if (window.ymkrfVentRegroup) window.ymkrfVentRegroup();

      var ids = \$list.find('> tr').map(function () {
        return (this.id || '').replace('post-', '');
      }).get().filter(function (v) { return v !== ''; });

      if (!ids.length) return;

      \$msg.text('保存しています…').css('color', '#50575e').show();

      $.post('{$ajax}', {
        action: 'ymkrf_product_sort',
        nonce: '{$nonce}',
        ids: ids
      }).done(function (res) {
        if (res && res.success) {
          say('並び順を保存しました。', true);
          /* 左の「順序」の番号も、並べかえた順に付け直します（2026/10/14） */
          /* 区分の見出し行（換気扇）があれば、そこで1から数えなおします */
          var no = 0;
          \$list.find('> tr').each(function () {
            if (\$(this).hasClass('ymkrf-vgrp-head')) { no = 0; return; }
            no++;
            \$(this).find('td.column-ymkrf_order').html('<b>' + no + '</b>');
          });
        }
        else say('保存できませんでした。画面を読み込み直してください。', false);
      }).fail(function () {
        say('保存できませんでした。画面を読み込み直してください。', false);
      });
    }
  });
});
JS;

	wp_add_inline_script( 'jquery-ui-sortable', $js );

	$css = '
	.ymkrf-sortmsg{ margin:8px 0 6px; font-weight:700; display:none; }
	.ymkrf-sorttip{
		margin:12px 0 4px; padding:9px 12px; background:#fff;
		border-left:4px solid #fe3301; box-shadow:0 1px 1px rgba(0,0,0,.04);
	}
	.ymkrf-sorttip b{ color:#1d2327; }
	table.ymkrf-sortable #the-list > tr{ cursor:move; }
	table.ymkrf-sortable #the-list > tr:hover > .check-column{ background:#fff4f0; }
	table.ymkrf-sortable #the-list > tr.ymkrf-sortph{
		height:44px; background:#fff4f0; outline:2px dashed #fe3301; outline-offset:-2px;
	}
	';
	wp_add_inline_style( 'list-tables', $css );
} );

/** 一覧の上に、使いかたを一行だけ出します */
add_action( 'admin_notices', function () {

	if ( ymkrf_sortable_now() === '' ) return;
	echo '<div class="ymkrf-sorttip"><b>行をつかんで上下に動かすと、並び順を変えられます。</b>'
	   . ' 手を放したところで、そのまま保存されます。'
	   . 'ホームページの商品一覧も、この順番になります。</div>';
} );


/* ============================================================
   保存
   ============================================================ */
add_action( 'wp_ajax_ymkrf_product_sort', function () {

	check_ajax_referer( 'ymkrf_product_sort', 'nonce' );

	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error( 'けんげんがありません' );
	}

	$ids = isset( $_POST['ids'] ) ? (array) wp_unslash( $_POST['ids'] ) : array();
	$ids = array_values( array_filter( array_map( 'intval', $ids ) ) );
	if ( ! $ids ) wp_send_json_error( 'からっぽです' );

	global $wpdb;
	$n   = 0;
	$cnt = array();   // 区分ごとの番号

	foreach ( $ids as $i => $id ) {

		$p = get_post( $id );
		if ( ! $p || $p->post_type !== 'ymkrf_product' ) continue;
		if ( ! current_user_can( 'edit_post', $id ) ) continue;

		$grp = ymkrf_sort_group_of( $id );
		$cnt[ $grp ] = isset( $cnt[ $grp ] ) ? $cnt[ $grp ] + 1 : 1;
		$order = $cnt[ $grp ];
		if ( (int) $p->menu_order === $order ) continue;

		/* wp_update_post を使わないのは、更新日時や版（リビジョン）を
		   増やしたくないためです。並べかえただけで「直した」ことには
		   したくありません。 */
		$wpdb->update( $wpdb->posts, array( 'menu_order' => $order ), array( 'ID' => $id ) );
		clean_post_cache( $id );

		/* 前から使っている控えのほうも、いっしょにそろえておきます */
		update_post_meta( $id, '_ymkrf_order', $order );

		$n++;
	}

	wp_send_json_success( array( 'changed' => $n ) );
} );


/* ============================================================
   新しく登録した商品は、一覧のいちばん上に置きます
   ------------------------------------------------------------
   （2026/09/29 ユーザー指示
     「ダッシュボードの一覧ですが、新規登録したら自動で一番上に
       来るようにして。編集の場合は順列変更しなくてOK」）

   これまでは、並び順の数字が入っていない商品はいちばん下
   （999あつかい）になっていました。登録したばかりの商品ほど
   見つけにくい、という逆さまの状態でした。

   ★動くのは「はじめて保存したとき」だけです。
     あとから直して「更新」を押しても、順番は動きません。
   ============================================================ */

/** その商品を、同じ分類のいちばん上に持っていきます */
function ymkrf_product_put_top( $post_id ) {

	$post_id = (int) $post_id;
	if ( ! $post_id ) return;

	$cats = wp_get_object_terms( $post_id, 'ymkrf_product_cat', array( 'fields' => 'ids' ) );
	if ( is_wp_error( $cats ) || ! $cats ) return;

	/* グレード順で自動で並べる分類（キッチン・お風呂・トイレ・洗面）は、番号をふりません（2026/10/27） */
	$slugs = wp_get_object_terms( $post_id, 'ymkrf_product_cat', array( 'fields' => 'slugs' ) );
	if ( ! is_wp_error( $slugs ) && array_intersect( (array) $slugs, ymkrf_grade_sorted_cats() ) ) return;

	/* 同じ分類の商品を、いまの並び順のままぜんぶ取ります */
	$ids = get_posts( array(
		'post_type'      => 'ymkrf_product',
		'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'tax_query'      => array( array(
			'taxonomy' => 'ymkrf_product_cat',
			'field'    => 'term_id',
			'terms'    => array( (int) $cats[0] ),
		) ),
	) );
	if ( ! $ids ) return;

	/* 区分があるとき（換気扇）は、同じ区分の商品だけで番号をふります */
	$my_grp = ymkrf_sort_group_of( $post_id );
	$ids    = array_values( array_filter( $ids, function ( $id ) use ( $my_grp ) {
		return ymkrf_sort_group_of( $id ) === $my_grp;
	} ) );
	if ( ! $ids ) $ids = array( $post_id );

	/* いまの並び順（商品ページと同じ決めかた）で ならべます */
	$rank = array();
	foreach ( $ids as $id ) {
		$p = get_post( $id );
		$n = $p ? (int) $p->menu_order : 0;
		if ( ! $n ) $n = (int) get_post_meta( $id, '_ymkrf_order', true );
		if ( ! $n ) $n = (int) get_post_meta( $id, '_ymkrf_gsort', true );
		if ( ! $n ) $n = 999;
		$rank[ (int) $id ] = $n;
	}
	asort( $rank );

	$order = array_keys( $rank );

	/* 新しい商品を、いちばん前に出します */
	$order = array_values( array_diff( $order, array( $post_id ) ) );
	array_unshift( $order, $post_id );

	global $wpdb;
	foreach ( $order as $i => $id ) {
		$want = $i + 1;
		$p    = get_post( $id );
		if ( ! $p || (int) $p->menu_order === $want ) continue;
		$wpdb->update( $wpdb->posts, array( 'menu_order' => $want ), array( 'ID' => (int) $id ) );
		clean_post_cache( (int) $id );
		update_post_meta( (int) $id, '_ymkrf_order', $want );
	}
}

add_action( 'save_post_ymkrf_product', function ( $post_id, $post ) {

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( wp_is_post_revision( $post_id ) ) return;
	if ( ! $post || $post->post_status === 'auto-draft' ) return;

	/* 一度でも置きどころを決めた商品は、もうさわりません
	   （＝「更新」を押しても順番は動きません） */
	if ( get_post_meta( $post_id, '_ymkrf_placed', true ) === '1' ) return;
	update_post_meta( $post_id, '_ymkrf_placed', '1' );

	ymkrf_product_put_top( $post_id );
}, 40, 2 );

/* いまある商品には「置きどころは決まっている」という印を付けておきます。
   これをしないと、古い商品を1つ直しただけで上に飛んでしまいます。
   1回だけ動きます。 */
add_action( 'admin_init', function () {

	$ver = '2026-09-29-1';
	if ( get_option( 'ymkrf_product_placed_ver' ) === $ver ) return;
	if ( ! current_user_can( 'edit_posts' ) ) return;

	$ids = get_posts( array(
		'post_type'      => 'ymkrf_product',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	) );
	foreach ( $ids as $id ) update_post_meta( (int) $id, '_ymkrf_placed', '1' );

	update_option( 'ymkrf_product_placed_ver', $ver, false );
}, 11 );


/* ============================================================
   キッチン・お風呂・トイレ・洗面化粧台の「順序」の番号を、1回だけ消します
   （2026/10/27 ユーザー「番号設定なしにして」）
   消したあとは、グレード順（同じなら価格の安い順）で自動で並びます。
   ============================================================ */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_gradesort_clear_v1' ) === '1' ) return;
	if ( ! current_user_can( 'edit_posts' ) ) return;
	global $wpdb;
	$ids = get_posts( array(
		'post_type' => 'ymkrf_product', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids',
		'tax_query' => array( array( 'taxonomy' => 'ymkrf_product_cat', 'field' => 'slug', 'terms' => ymkrf_grade_sorted_cats() ) ),
	) );
	$log = array();
	foreach ( (array) $ids as $id ) {
		$mo = (int) get_post_field( 'menu_order', $id );
		$od = (string) get_post_meta( $id, '_ymkrf_order', true );
		if ( $mo === 0 && $od === '' ) continue;
		$log[] = $id . ':' . $mo . '/' . $od;   /* もとの番号を控えておきます（もどしたいとき用） */
		$wpdb->update( $wpdb->posts, array( 'menu_order' => 0 ), array( 'ID' => $id ) );
		delete_post_meta( $id, '_ymkrf_order' );
		clean_post_cache( $id );
	}
	update_option( 'ymkrf_gradesort_clear_v1_log', implode( ',', $log ), false );
	update_option( 'ymkrf_gradesort_clear_v1', '1', false );
} );
