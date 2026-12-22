<?php
/**
 * functions-admin-groups.php ─ ダッシュボードの商品一覧を、見出しの行で分けて見やすくします
 * 置き場所： wp-content/themes/ymkrf/inc/functions-admin-groups.php
 *
 * 給湯器（ガス給湯器／石油給湯器）、エコキュート（メーカーごと）。
 * （2026/12/18 ユーザー「ダッシュボード、商品登録ぺージの給湯器の一覧のところですが、ガス給湯器、石油給湯器、で見やすく分けてほしい」）
 *
 * ・分け方は、ホームページの給湯器の一覧と同じ（キャッチコピーに「石油」「エコフィール」→ 石油、「ガス」「エコジョーズ」→ ガス）
 * ・ページは1つのまま、見出しの行を入れるだけ。まとまりの中の並びは、いまの一覧の並び（込み価格の順など）のまま
 * ・ホームページには何も出しません
 * ・換気扇・レンジフードの分け方は inc/functions-vent.php にあります
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** 給湯器の燃料：gas ／ oil ／ ''（わからない） */
function ymkrf_boiler_fuel( $post_id ) {
	$c = (string) get_post_meta( $post_id, '_ymkrf_catch', true ) . ' ' . get_the_title( $post_id );
	if ( preg_match( '/エコフィール|石油|灯油/u', $c ) ) return 'oil';
	if ( preg_match( '/エコジョーズ|ガス/u', $c ) )      return 'gas';
	return '';
}

/** 商品のメーカー（スラッグ。無ければ ''） */
function ymkrf_product_maker_slug( $post_id ) {
	$ts = get_the_terms( $post_id, 'ymkrf_maker' );
	return ( $ts && ! is_wp_error( $ts ) ) ? (string) $ts[0]->slug : '';
}

/** 分ける分類と、見出し */
function ymkrf_admin_groups_defs() {
	static $defs = null;
	if ( $defs !== null ) return $defs;

	/* エコキュート：メーカーで分ける（ホームページと同じ 三菱電機 → Panasonic の順。ほかのメーカーはそのうしろ）
	   （2026/12/18 ユーザー「エコキュートも、同じようにメーカー名でわけて」） */
	$eco   = array();
	$order = array( 'mitsubishi', 'panasonic' );
	$terms = get_terms( array( 'taxonomy' => 'ymkrf_maker', 'hide_empty' => false ) );
	$names = array();
	if ( ! is_wp_error( $terms ) ) foreach ( $terms as $t ) $names[ $t->slug ] = $t->name;
	foreach ( $order as $sl ) if ( isset( $names[ $sl ] ) ) $eco[ $sl ] = $names[ $sl ];
	foreach ( $names as $sl => $nm ) if ( ! isset( $eco[ $sl ] ) ) $eco[ $sl ] = $nm;
	$eco[''] = 'メーカーが入っていないもの';

	$defs = array(
		'boiler' => array(
			'of'     => 'ymkrf_boiler_fuel',
			'groups' => array( 'gas' => 'ガス給湯器', 'oil' => '石油給湯器', '' => 'ガス・石油が分からないもの（キャッチコピーに「ガス」か「石油」を入れてください）' ),
		),
		'ecocute' => array(
			'of'     => 'ymkrf_product_maker_slug',
			'groups' => $eco,
		),
	);
	return $defs;
}

/** いまの画面が分ける一覧なら、その分類のスラッグ */
function ymkrf_admin_groups_now() {
	if ( ! is_admin() || ! function_exists( 'get_current_screen' ) ) return '';
	$sc = get_current_screen();
	if ( ! $sc || $sc->base !== 'edit' || $sc->post_type !== 'ymkrf_product' ) return '';
	$cat = isset( $_GET['ymkrf_product_cat'] ) ? sanitize_title( wp_unslash( $_GET['ymkrf_product_cat'] ) ) : '';
	return isset( ymkrf_admin_groups_defs()[ $cat ] ) ? $cat : '';
}

/* 一覧の行に、どのまとまりかの目じるし */
add_filter( 'post_class', function ( $classes, $class, $post_id ) {
	$cat = ymkrf_admin_groups_now();
	if ( $cat === '' || get_post_type( $post_id ) !== 'ymkrf_product' ) return $classes;
	$d = ymkrf_admin_groups_defs()[ $cat ];
	$k = (string) call_user_func( $d['of'], $post_id );
	$classes[] = 'ymkrf-agrp-' . ( $k === '' ? 'none' : $k );
	return $classes;
}, 10, 3 );

/* 見出しの行を入れる */
add_action( 'admin_footer-edit.php', function () {
	$cat = ymkrf_admin_groups_now();
	if ( $cat === '' ) return;
	$gs = array();
	foreach ( ymkrf_admin_groups_defs()[ $cat ]['groups'] as $k => $ttl ) $gs[] = array( 'key' => ( $k === '' ? 'none' : $k ), 'ttl' => $ttl );
	?>
	<style>
	  #the-list tr.ymkrf-agrp-head > th{padding:12px 10px 8px;background:#fff4f0;border-left:4px solid #fe3301;font-size:14px;font-weight:700;color:#1d2327}
	  #the-list tr.ymkrf-agrp-head > th small{margin-left:8px;font-weight:400;color:#646970}
	  #the-list tr.ymkrf-agrp-head.is-none > th{background:#f6f7f7;border-left-color:#dcdcde}
	</style>
	<script>
	(function () {
	  var list = document.getElementById('the-list');
	  if (!list) return;
	  var groups = <?php echo wp_json_encode( $gs ); ?>;
	  var rows = Array.prototype.slice.call(list.querySelectorAll(':scope > tr'));
	  if (rows.length === 1 && rows[0].classList.contains('no-items')) return;
	  var head = document.querySelector('.wp-list-table thead tr');
	  var cols = head ? head.children.length : 8;
	  groups.forEach(function (g) {
	    var mine = rows.filter(function (r) { return r.classList.contains('ymkrf-agrp-' + g.key); });
	    if (!mine.length) return;   /* 1件も無いまとまりは、見出しも出さない */
	    var tr = document.createElement('tr');
	    tr.className = 'ymkrf-agrp-head' + (g.key === 'none' ? ' is-none' : '');
	    var th = document.createElement('th');
	    th.colSpan = cols;
	    th.textContent = g.ttl;
	    var s = document.createElement('small'); s.textContent = mine.length + '件'; th.appendChild(s);
	    tr.appendChild(th);
	    list.appendChild(tr);
	    mine.forEach(function (r) { list.appendChild(r); });
	  });
	})();
	</script>
	<?php
} );

/* エコキュート・給湯器の一覧では「順序」の列（フルオート・オートなどが出ていた）を出しません
   （2026/12/18 ユーザー「一覧に、フルオートとかは出さなくて良いわ」）。
   給湯器の「ふろ機能」の列はそのまま。並びかえの決まりも変わりません */
add_filter( 'manage_ymkrf_product_posts_columns', function ( $cols ) {
	$cat = isset( $_GET['ymkrf_product_cat'] ) ? sanitize_title( wp_unslash( $_GET['ymkrf_product_cat'] ) ) : '';
	if ( in_array( $cat, array( 'ecocute', 'boiler' ), true ) ) unset( $cols['ymkrf_order'] );
	/* エコキュートはメーカーの見出しで分けているので、メーカーの列も出さない（2026/12/18 ユーザー「メーカーも上の付いたから個別一覧から外して」） */
	if ( $cat === 'ecocute' ) unset( $cols['taxonomy-ymkrf_maker'] );
	/* エコキュートの列の順：型番 → 込み価格 → 在庫数 → 在庫店舗 → 補助金 → 日付
	   （2026/12/18 ユーザー「型番の後に、込み価格、補助金を日付の前に移動して」） */
	if ( $cat === 'ecocute' ) {
		$want = array( 'cb', 'title', 'ymkrf_price', 'ymkrf_stock', 'ymkrf_stockshop', 'ymkrf_hojo_k', 'date' );
		$new  = array();
		foreach ( $want as $k ) if ( isset( $cols[ $k ] ) ) $new[ $k ] = $cols[ $k ];
		foreach ( $cols as $k => $v ) if ( ! isset( $new[ $k ] ) ) {   /* 表にない列は、日付の前に */
			$d = isset( $new['date'] ) ? $new['date'] : null;
			unset( $new['date'] );
			$new[ $k ] = $v;
			if ( $d !== null ) $new['date'] = $d;
		}
		$cols = $new;
	}
	return $cols;
}, 99 );

/* エコキュートの一覧の見た目をそろえます（列の幅・文字のそろえ方）
   （2026/12/18 ユーザー「一覧、なんか補助金が左よりじゃない?全体的に整理して」）
   ・込み価格：右ぞろえ（けたがそろう）
   ・在庫数・補助金：まん中
   ・在庫店舗：いちばん広く
   ・スマホの幅（782px以下）では WordPress のふつうの見た目のまま */
add_action( 'admin_head-edit.php', function () {
	if ( ymkrf_admin_groups_now() !== 'ecocute' ) return;
	echo '<style>
	@media (min-width:783px){
	  .post-type-ymkrf_product .wp-list-table{table-layout:fixed}
	  .post-type-ymkrf_product .wp-list-table .column-title{width:16%;min-width:0}   /* 型番と込み価格の間があきすぎないよう、型番の幅を決めました（2026/12/18 ユーザー「込み価格と型番の間あきすぎじゃない？」） */
	  .post-type-ymkrf_product .wp-list-table .column-ymkrf_price{width:13%;text-align:right;padding-right:28px}
	  .post-type-ymkrf_product .wp-list-table th.column-ymkrf_price a{justify-content:flex-end;display:flex}
	  .post-type-ymkrf_product .wp-list-table .column-ymkrf_stock{width:14%;text-align:center}
	  .post-type-ymkrf_product .wp-list-table .column-ymkrf_stockshop{width:24%}   /* コンパクトに（2026/12/18 ユーザー「在庫店舗のところはもっとコンパクトでさっきみたいなのでよいわ」） */
	  .post-type-ymkrf_product .wp-list-table .column-ymkrf_hojo_k{width:12%;text-align:center}
	  .post-type-ymkrf_product .wp-list-table .column-date{width:15%}   /* 列の間がまんべんなくあくように、幅を割りふりました（2026/12/18 ユーザー「まんべんなくあけて」） */
	  .post-type-ymkrf_product .wp-list-table td.column-ymkrf_price{font-size:14px;font-weight:600;color:#1d2327;font-variant-numeric:tabular-nums}
	}
	</style>';
} );

/* 設定 → 一般 の「日付形式」「時刻形式」のカスタム欄が狭くて、年月日が見えなかったので広げます
   （2026/12/22 ユーザー「カスタムのところ、幅が狭くて年月日が見にくい」） */
add_action( 'admin_head-options-general.php', function () {
	echo '<style>#date_format_custom,#time_format_custom{width:160px !important}</style>';
} );

/* 左メニューの「設定」を、いちばん上の「ダッシュボード」のすぐ下へ
   （2026/12/22 ユーザー「設定は、一番上のダッシュボードと書いてある下にして」。
     設定の中に、来店予約の特典・お知らせ帯・補助金が入っているため） */
add_filter( 'custom_menu_order', '__return_true' );
add_filter( 'menu_order', function ( $order ) {
	if ( ! is_array( $order ) ) return $order;
	$set  = array_search( 'options-general.php', $order, true );
	$dash = array_search( 'index.php', $order, true );
	if ( $set === false || $dash === false ) return $order;
	unset( $order[ $set ] );
	$order = array_values( $order );
	$dash  = array_search( 'index.php', $order, true );
	array_splice( $order, $dash + 1, 0, array( 'options-general.php' ) );
	return $order;
}, 100 );

/* クロス・床（interior）など、パック料金の分類の一覧も、工事ごとに見出しで分けます
   （2026/12/22 ユーザー「クッションフロア → クッションフロア、畳→フローリングなどカテゴリで一覧分けて見やすくして」）
   ・見出し＝「まとまり（床リフォーム・クロスリフォームなど）」（6帖・8帖は1つの商品にまとめたため。2026/12/22）
   ・見出しの順は、いまの一覧で先に出てくる順。まとまりの中の並びも、いまの一覧の並びのまま
   ・ホームページの「6帖・8帖を1枚のカードにまとめる」のと同じ分け方です */
add_action( 'admin_footer-edit.php', function () {
	if ( ! function_exists( 'get_current_screen' ) ) return;
	$sc = get_current_screen();
	if ( ! $sc || $sc->post_type !== 'ymkrf_product' ) return;
	$cat = isset( $_GET['ymkrf_product_cat'] ) ? sanitize_title( wp_unslash( $_GET['ymkrf_product_cat'] ) ) : '';
	if ( ! function_exists( 'ymkrf_pack_cats' ) || ! in_array( $cat, ymkrf_pack_cats(), true ) ) return;
	?>
	<style>
	  #the-list tr.ymkrf-pgrp-head > th{padding:12px 10px 8px;background:#fff4f0;border-left:4px solid #fe3301;font-size:14px;font-weight:700;color:#1d2327}
	  #the-list tr.ymkrf-pgrp-head > th small{margin-left:8px;font-weight:400;color:#646970}
	  #the-list tr.ymkrf-pgrp-head > th .grp{display:inline-block;margin-right:8px;padding:1px 8px;border-radius:9px;background:#fe3301;color:#fff;font-size:11px;font-weight:700;vertical-align:1px}
	</style>
	<script>
	(function () {
	  var list = document.getElementById('the-list');
	  if (!list) return;
	  var rows = Array.prototype.slice.call(list.querySelectorAll(':scope > tr'));
	  if (!rows.length || (rows.length === 1 && rows[0].classList.contains('no-items'))) return;
	  var head = document.querySelector('.wp-list-table thead tr');
	  var cols = head ? head.children.length : 8;
	  function base(t) { return t.replace(/\s*[（(][^（）()]*[）)]\s*$/, '').trim(); }
	  var order = [], map = {};
	  rows.forEach(function (r) {
	    var a = r.querySelector('.row-title');
	    var g = r.querySelector('td.column-ymkrf_pk_group');
	    var name = base(a ? a.textContent : '');
	    var grp  = g ? g.textContent.replace(/\s+/g, ' ').trim() : '';
	    if (grp === '—') grp = '';
	    /* 2026/12/22 6帖・8帖を1つの商品にまとめたので、見出しは「まとまり（床リフォーム など）」で分けます */
	    var key = grp;
	    name = grp;
	    if (!map[key]) { map[key] = { grp: grp, name: name, rows: [] }; order.push(key); }
	    map[key].rows.push(r);
	  });
	  order.forEach(function (k) {
	    var g = map[k];
	    var tr = document.createElement('tr');
	    tr.className = 'ymkrf-pgrp-head';
	    var th = document.createElement('th');
	    th.colSpan = cols;
	    th.appendChild(document.createTextNode(g.grp || 'まとまり（見出し）が入っていないもの'));
	    var s = document.createElement('small'); s.textContent = g.rows.length + '件'; th.appendChild(s);
	    tr.appendChild(th);
	    list.appendChild(tr);
	    g.rows.forEach(function (r) { list.appendChild(r); });
	  });
	})();
	</script>
	<?php
} );
