<?php
/**
 * functions-pack-sizes.php ─ クロス・床／内装・改装／窓・断熱 の「広さと価格」
 *
 * 2026/12/22 ユーザー「６畳と８畳など、大きさによって値段がちがいますがやることは同じです、登録ページ改修して」
 *   → 1つの工事（例：畳 → フローリング）に、広さと価格を何行でも入れられる形にしました。
 *     写真・工事の中身・説明は1回入れるだけ。
 *
 * ・保存先：_ymkrf_sizes ＝ array( array( 'size' => '6帖パック', 'price' => 198000 ), ... )
 * ・いちばん安い価格を _ymkrf_work と _ymkrf_total に入れます（一覧の並び・「〜万円から」などは今までどおり動きます）
 * ・価格が空の行は、ホームページに出ません（全部空なら、そのカードに価格は出ません）
 * ・前の形（6帖・8帖をべつべつに登録）は、1回だけ自動で1つにまとめます（option ymkrf_pack_sizes_v1）
 *     まとめた残り（8帖など）は消さずに「下書き」にして、_ymkrf_merged_into にまとめ先のIDを残します
 * ・ホームページの料金表（taxonomy-ymkrf_product_cat.php）は ymkrf_pack_sizes() を読みます
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** 工事名の（　）の前と中 */
function ymkrf_pack_base( $t ) { return trim( preg_replace( '/\s*[（(][^（）()]*[）)]\s*$/u', '', (string) $t ) ); }
function ymkrf_pack_paren( $t ) { return preg_match( '/[（(]([^（）()]*)[）)]\s*$/u', (string) $t, $m ) ? trim( $m[1] ) : ''; }

/**
 * その商品の「広さと価格」の行。
 * 行が入っていない商品（前の形のまま）は、商品名の（　）の中と込み価格で1行にします。
 */
function ymkrf_pack_sizes( $post_id ) {
	$rows = get_post_meta( $post_id, '_ymkrf_sizes', true );
	$out  = array();
	if ( is_array( $rows ) ) {
		foreach ( $rows as $r ) {
			if ( ! is_array( $r ) ) continue;
			$s = isset( $r['size'] ) ? trim( (string) $r['size'] ) : '';
			$p = isset( $r['price'] ) ? (int) $r['price'] : 0;
			if ( $s === '' && ! $p ) continue;
			$out[] = array( 'size' => $s, 'price' => $p );
		}
	}
	if ( $out ) return $out;
	$v = (int) get_post_meta( $post_id, '_ymkrf_total', true );
	if ( ! $v ) $v = (int) get_post_meta( $post_id, '_ymkrf_work', true ) + (int) get_post_meta( $post_id, '_ymkrf_item', true );
	return array( array( 'size' => ymkrf_pack_paren( get_the_title( $post_id ) ), 'price' => $v ) );
}

/** いま編集している商品が、パック料金の分類（クロス・床など）か */
function ymkrf_pack_sizes_is_pack( $post_id ) {
	$cat = function_exists( 'ymkrf_product_current_cat' ) ? ymkrf_product_current_cat( $post_id ) : '';
	return function_exists( 'ymkrf_pack_cats' ) && in_array( $cat, ymkrf_pack_cats(), true );
}


/* ============================================================
   1. 登録画面の「広さと価格」の枠
   ============================================================ */
add_action( 'add_meta_boxes_ymkrf_product', function ( $post ) {
	if ( ! ymkrf_pack_sizes_is_pack( $post->ID ) ) return;
	add_meta_box( 'ymkrf_pack_sizes', '広さと価格', 'ymkrf_pack_sizes_box', 'ymkrf_product', 'normal', 'high' );
}, 30 );

function ymkrf_pack_sizes_box( $post ) {
	$rows = get_post_meta( $post->ID, '_ymkrf_sizes', true );
	if ( ! is_array( $rows ) || ! $rows ) {
		/* まだ行が無いとき：前の形の価格があれば1行目に入れておきます */
		$rows = ( $post->post_status === 'auto-draft' ) ? array( array( 'size' => '6帖', 'price' => '' ), array( 'size' => '8帖', 'price' => '' ) ) : ymkrf_pack_sizes( $post->ID );
	}
	wp_nonce_field( 'ymkrf_pack_sizes', 'ymkrf_pack_sizes_nonce' );
	?>
	<p class="ymkrf-psz__lead">
		6帖・8帖のように、<b>広さで値段だけがちがうとき</b>は、ここに行を足してください。写真・工事の中身・説明は、この商品に1回入れるだけでOKです。<br>
		価格は<b>税込・材料費と工事費込み</b>で入れます。<b>価格が空の行は、ホームページに出ません。</b>
	</p>
	<table class="ymkrf-psz">
		<thead><tr><th>広さ・大きさ</th><th>価格（税込・工事費込み）</th><th></th></tr></thead>
		<tbody id="ymkrf-psz-body">
		<?php foreach ( array_values( $rows ) as $i => $r ) : ?>
			<tr>
				<td><input type="text" name="ymkrf_sizes[<?php echo (int) $i; ?>][size]" value="<?php echo esc_attr( isset( $r['size'] ) ? $r['size'] : '' ); ?>" placeholder="例：6帖パック"></td>
				<td><input type="text" inputmode="numeric" class="ymkrf-yen" name="ymkrf_sizes[<?php echo (int) $i; ?>][price]" value="<?php echo esc_attr( ! empty( $r['price'] ) ? number_format( (int) $r['price'] ) : '' ); ?>" placeholder="例：198,000"> 円</td>
				<td><button type="button" class="button-link ymkrf-psz__del" aria-label="この行を消す">×</button></td>
			</tr>
		<?php endforeach; ?>
		</tbody>
	</table>
	<p><button type="button" class="button" id="ymkrf-psz-add">＋ 広さを足す</button></p>
	<style>
	  .ymkrf-psz__lead{margin:4px 0 12px;color:#50575e}
	  .ymkrf-psz{border-collapse:collapse;width:100%;max-width:640px}
	  .ymkrf-psz th{text-align:left;font-weight:600;padding:4px 8px 6px 0;color:#1d2327}
	  .ymkrf-psz td{padding:4px 8px 4px 0;vertical-align:middle}
	  .ymkrf-psz td:first-child input{width:100%}
	  .ymkrf-psz td:nth-child(2){white-space:nowrap}
	  .ymkrf-psz td:nth-child(2) input{width:150px;text-align:right;font-weight:600}
	  .ymkrf-psz__del{color:#b32d2e;font-size:18px;text-decoration:none;padding:0 6px}
	  #ymkrf_pack_sizes .inside{padding-bottom:8px}
	</style>
	<script>
	(function () {
	  var body = document.getElementById('ymkrf-psz-body');
	  var add  = document.getElementById('ymkrf-psz-add');
	  if (!body || !add) return;
	  function renumber() {
	    Array.prototype.forEach.call(body.rows, function (tr, i) {
	      Array.prototype.forEach.call(tr.querySelectorAll('input'), function (el) {
	        el.name = el.name.replace(/ymkrf_sizes\[\d+\]/, 'ymkrf_sizes[' + i + ']');
	      });
	    });
	  }
	  add.addEventListener('click', function () {
	    var tr = document.createElement('tr');
	    tr.innerHTML = '<td><input type="text" name="ymkrf_sizes[0][size]" placeholder="例：8帖パック"></td>'
	      + '<td><input type="text" inputmode="numeric" class="ymkrf-yen" name="ymkrf_sizes[0][price]" placeholder="例：238,000"> 円</td>'
	      + '<td><button type="button" class="button-link ymkrf-psz__del" aria-label="この行を消す">×</button></td>';
	    body.appendChild(tr);
	    renumber();
	    tr.querySelector('input').focus();
	  });
	  body.addEventListener('click', function (e) {
	    var b = e.target.closest('.ymkrf-psz__del');
	    if (!b) return;
	    var tr = b.closest('tr');
	    if (body.rows.length <= 1) { Array.prototype.forEach.call(tr.querySelectorAll('input'), function (el) { el.value = ''; }); return; }
	    tr.parentNode.removeChild(tr);
	    renumber();
	  });
	})();
	</script>
	<?php
}

/* 保存：行を入れて、いちばん安い価格を _ymkrf_work と _ymkrf_total に
   （メインの保存（優先度10）のあとに動かして、込み価格を上書きします） */
add_action( 'save_post_ymkrf_product', function ( $post_id ) {
	if ( ! isset( $_POST['ymkrf_pack_sizes_nonce'] ) ) return;
	if ( ! wp_verify_nonce( sanitize_key( $_POST['ymkrf_pack_sizes_nonce'] ), 'ymkrf_pack_sizes' ) ) return;
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! current_user_can( 'edit_post', $post_id ) ) return;

	$in   = isset( $_POST['ymkrf_sizes'] ) && is_array( $_POST['ymkrf_sizes'] ) ? wp_unslash( $_POST['ymkrf_sizes'] ) : array();
	$rows = array();
	foreach ( $in as $r ) {
		if ( ! is_array( $r ) ) continue;
		$s = isset( $r['size'] ) ? sanitize_text_field( $r['size'] ) : '';
		$p = isset( $r['price'] ) ? (int) preg_replace( '/[^0-9]/', '', (string) $r['price'] ) : 0;
		if ( $s === '' && ! $p ) continue;
		$rows[] = array( 'size' => $s, 'price' => $p );
	}
	update_post_meta( $post_id, '_ymkrf_sizes', $rows );
	ymkrf_pack_sizes_sync_price( $post_id, $rows );
}, 15 );

/** 行のうち、いちばん安い価格を、込み価格の欄に写します */
function ymkrf_pack_sizes_sync_price( $post_id, $rows ) {
	$min = 0;
	foreach ( $rows as $r ) { if ( $r['price'] && ( ! $min || $r['price'] < $min ) ) $min = (int) $r['price']; }
	update_post_meta( $post_id, '_ymkrf_work', $min ? $min : '' );
	update_post_meta( $post_id, '_ymkrf_item', '' );
	update_post_meta( $post_id, '_ymkrf_total', $min );
}


/* ============================================================
   2. 前の形（6帖・8帖をべつべつに登録）を、1回だけ1つにまとめます
   ============================================================ */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_pack_sizes_v1' ) || ! current_user_can( 'manage_options' ) ) return;
	if ( ! function_exists( 'ymkrf_pack_cats' ) ) return;
	global $wpdb;
	$log = array();

	foreach ( ymkrf_pack_cats() as $cat ) {
		$t = get_term_by( 'slug', $cat, 'ymkrf_product_cat' );
		if ( ! $t || is_wp_error( $t ) ) continue;
		$posts = get_posts( array(
			'post_type' => 'ymkrf_product', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'numberposts' => -1, 'orderby' => array( 'menu_order' => 'ASC', 'ID' => 'ASC' ),
			'tax_query' => array( array( 'taxonomy' => 'ymkrf_product_cat', 'field' => 'term_id', 'terms' => (int) $t->term_id, 'include_children' => false ) ),
		) );
		/* まとまり＋工事名（（　）の前）で集めます */
		$sets = array();
		foreach ( $posts as $p ) {
			if ( is_array( get_post_meta( $p->ID, '_ymkrf_sizes', true ) ) && get_post_meta( $p->ID, '_ymkrf_sizes', true ) ) continue;   /* もう新しい形 */
			$k = trim( (string) get_post_meta( $p->ID, '_ymkrf_catch', true ) ) . '｜' . ymkrf_pack_base( $p->post_title );
			$sets[ $k ][] = $p;
		}
		foreach ( $sets as $k => $set ) {
			/* まとめ先：公開中のもの → 先に並ぶもの */
			usort( $set, function ( $a, $b ) {
				$pa = $a->post_status === 'publish' ? 0 : 1; $pb = $b->post_status === 'publish' ? 0 : 1;
				if ( $pa !== $pb ) return $pa - $pb;
				if ( $a->menu_order !== $b->menu_order ) return $a->menu_order - $b->menu_order;
				return $a->ID - $b->ID;
			} );
			$main = $set[0];

			/* 行：先に並ぶ順（6帖 → 8帖）。公開中の行と、下書きの行をどちらも入れます（価格が空の行はページに出ません） */
			$byorder = $set;
			usort( $byorder, function ( $a, $b ) { return $a->menu_order !== $b->menu_order ? $a->menu_order - $b->menu_order : $a->ID - $b->ID; } );
			$rows = array();
			foreach ( $byorder as $p ) {
				$v = (int) get_post_meta( $p->ID, '_ymkrf_total', true );
				if ( ! $v ) $v = (int) get_post_meta( $p->ID, '_ymkrf_work', true ) + (int) get_post_meta( $p->ID, '_ymkrf_item', true );
				/* 下書きのほうの価格は、公開中のまとめ先に入れると、そのままページに出ます。
				   下書きだったものの価格は、まとめ先も下書きのときだけ入れます（ページの見た目を変えないため） */
				if ( $p->post_status !== 'publish' && $main->post_status === 'publish' ) $v = 0;
				$rows[] = array( 'size' => ymkrf_pack_paren( $p->post_title ), 'price' => $v );
			}

			/* 写真・工事の中身・説明など、まとめ先に無いものは、ほかの広さから写します */
			foreach ( array_slice( $set, 1 ) as $p ) {
				foreach ( array( '_ymkrf_ba', '_ymkrf_speclist', '_ymkrf_desc', '_ymkrf_days', '_ymkrf_daystext', '_ymkrf_pts', '_ymkrf_sub' ) as $mk ) {
					$have = get_post_meta( $main->ID, $mk, true );
					$empty = is_array( $have ) ? ! array_filter( $have, function ( $r ) { return is_array( $r ) ? (bool) array_filter( $r ) : (bool) $r; } ) : trim( (string) $have ) === '';
					$from = get_post_meta( $p->ID, $mk, true );
					$fill = is_array( $from ) ? (bool) array_filter( $from, function ( $r ) { return is_array( $r ) ? (bool) array_filter( $r ) : (bool) $r; } ) : trim( (string) $from ) !== '';
					if ( $empty && $fill ) update_post_meta( $main->ID, $mk, $from );
				}
				if ( ! has_post_thumbnail( $main->ID ) && has_post_thumbnail( $p->ID ) ) set_post_thumbnail( $main->ID, get_post_thumbnail_id( $p->ID ) );
			}

			update_post_meta( $main->ID, '_ymkrf_sizes', $rows );
			ymkrf_pack_sizes_sync_price( $main->ID, $rows );

			/* 題名から（6帖）などを外します（URL＝スラッグは変えません。保存の仕組みを通さず、題名だけ） */
			$base = ymkrf_pack_base( $main->post_title );
			if ( $base !== '' && $base !== $main->post_title ) {
				$wpdb->update( $wpdb->posts, array( 'post_title' => $base ), array( 'ID' => $main->ID ) );
				clean_post_cache( $main->ID );
			}

			/* 残りは消さずに下書きへ */
			$merged = array();
			foreach ( array_slice( $set, 1 ) as $p ) {
				update_post_meta( $p->ID, '_ymkrf_merged_into', $main->ID );
				if ( $p->post_status !== 'draft' ) {
					$wpdb->update( $wpdb->posts, array( 'post_status' => 'draft' ), array( 'ID' => $p->ID ) );
					clean_post_cache( $p->ID );
				}
				$merged[] = $p->ID . ':' . $p->post_title . '（' . $p->post_status . '）';
			}
			$log[] = array( 'cat' => $cat, 'main' => $main->ID, 'title' => $main->post_title, 'rows' => $rows, 'merged' => $merged );
		}
	}
	update_option( 'ymkrf_pack_sizes_v1', array( 'at' => current_time( 'mysql' ), 'log' => $log ), false );
}, 30 );

/* まとめて下書きにしたほうの一覧には、まとめ先を小さく出します */
add_filter( 'display_post_states', function ( $states, $post ) {
	if ( $post->post_type !== 'ymkrf_product' ) return $states;
	$to = (int) get_post_meta( $post->ID, '_ymkrf_merged_into', true );
	if ( $to ) $states['ymkrf_merged'] = '「' . get_the_title( $to ) . '」にまとめました（使っていません）';
	return $states;
}, 10, 2 );

/* まとめて使わなくなった下書き（_ymkrf_merged_into あり）は、ダッシュボードの一覧に出しません（消してはいません） */
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() ) return;
	global $pagenow;
	if ( $pagenow !== 'edit.php' || $q->get( 'post_type' ) !== 'ymkrf_product' ) return;
	$mq   = (array) $q->get( 'meta_query' );
	$mq[] = array( 'key' => '_ymkrf_merged_into', 'compare' => 'NOT EXISTS' );
	$q->set( 'meta_query', $mq );
} );

/* アイキャッチの枠に、写真の大きさの目安を出します（クロス・床／内装・改装／窓・断熱。2026/12/22） */
add_filter( 'admin_post_thumbnail_html', function ( $html, $post_id ) {
	if ( get_post_type( $post_id ) !== 'ymkrf_product' || ! ymkrf_pack_sizes_is_pack( $post_id ) ) return $html;
	return $html . '<p class="description" style="margin-top:8px">ページの料金表の写真になります（1枚だけ）。<br><b>1200×900px くらい（よこ4：たて3）</b>。パソコンでは少し横長に切って出すので、見せたいものはまん中に。</p>';
}, 10, 2 );

/* URL（スラッグ）からも、6帖・8帖などの広さを外します（1回だけ。option ymkrf_pack_slug_v1）
   （2026/12/22 ユーザー「URLももう６畳とか８畳の専用ページが無くなったと思うので変更して」）
   例：interior-tatami-to-flooring-6jopack → interior-tatami-to-flooring
   ・まとめた商品（「広さと価格」が入っているもの）だけ。まとめて下書きにした残りは変えません
   ・wp_update_post で変えるので、前のURLで来た人は新しいURLへ自動で案内されます（WordPress の _wp_old_slug） */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_pack_slug_v1' ) || ! current_user_can( 'manage_options' ) ) return;
	if ( ! get_option( 'ymkrf_pack_sizes_v1' ) || ! function_exists( 'ymkrf_pack_cats' ) ) return;   /* まとめが済んでから */
	$log = array();
	$ids = get_posts( array(
		'post_type' => 'ymkrf_product', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
		'numberposts' => -1, 'fields' => 'ids',
		'tax_query'  => array( array( 'taxonomy' => 'ymkrf_product_cat', 'field' => 'slug', 'terms' => ymkrf_pack_cats() ) ),
		'meta_query' => array( array( 'key' => '_ymkrf_merged_into', 'compare' => 'NOT EXISTS' ) ),
	) );
	foreach ( $ids as $id ) {
		$rows = get_post_meta( $id, '_ymkrf_sizes', true );
		if ( ! is_array( $rows ) || ! $rows ) continue;
		$old = (string) get_post_field( 'post_name', $id );
		$new = preg_replace( '/-[0-9]+(jo|jopack|jyo|jyopack|tatami)$/', '', $old );
		if ( $new === $old || $new === '' ) continue;
		$new = wp_unique_post_slug( $new, $id, get_post_status( $id ), 'ymkrf_product', 0 );
		wp_update_post( array( 'ID' => $id, 'post_name' => $new ) );
		$log[ $id ] = $old . ' → ' . (string) get_post_field( 'post_name', $id );
	}
	update_option( 'ymkrf_pack_slug_v1', array( 'at' => current_time( 'mysql' ), 'log' => $log ), false );
}, 31 );

/* まとまり「クロスリフォーム」→「お部屋の壁リフォーム」（1回だけ。2026/12/22 ユーザー「クロスリフォームをお部屋の壁リフォームに変更して」） */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_pack_group_rename_v1' ) || ! current_user_can( 'manage_options' ) ) return;
	global $wpdb;
	$ids = $wpdb->get_col( $wpdb->prepare(
		"SELECT pm.post_id FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id
		 WHERE pm.meta_key = '_ymkrf_catch' AND pm.meta_value = %s AND p.post_type = 'ymkrf_product'", 'クロスリフォーム' ) );
	foreach ( $ids as $id ) update_post_meta( (int) $id, '_ymkrf_catch', 'お部屋の壁リフォーム' );
	update_option( 'ymkrf_pack_group_rename_v1', array( 'at' => current_time( 'mysql' ), 'ids' => array_map( 'intval', $ids ) ), false );
}, 32 );

/* まとまり「お部屋の壁リフォーム」「クロスリフォーム」→「壁リフォーム」（1回だけ。2026/12/22 ユーザー「お部屋の壁リフォーム→壁リフォーム に変更」） */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_pack_group_rename_v2' ) || ! current_user_can( 'manage_options' ) ) return;
	global $wpdb;
	$ids = $wpdb->get_col(
		"SELECT pm.post_id FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id
		 WHERE pm.meta_key = '_ymkrf_catch' AND pm.meta_value IN ( 'お部屋の壁リフォーム', 'クロスリフォーム' ) AND p.post_type = 'ymkrf_product'" );
	foreach ( $ids as $id ) update_post_meta( (int) $id, '_ymkrf_catch', '壁リフォーム' );
	update_option( 'ymkrf_pack_group_rename_v2', array( 'at' => current_time( 'mysql' ), 'ids' => array_map( 'intval', $ids ) ), false );
}, 33 );

/* ============================================================
   3. 詳細ページは作らない（2026/12/22 ユーザー「ページ詳細はいまのところなしでOK」）
      クロス・床／内装・改装／窓・断熱の商品のページを開いたら、
      その分類の一覧の、その商品のカードへ移します（301）。例：/products/interior/#tatami-to-flooring
      プレビュー（下書きの確認）は、そのまま開けます
   ============================================================ */
add_action( 'template_redirect', function () {
	if ( ! is_singular( 'ymkrf_product' ) || is_preview() ) return;
	$id = get_queried_object_id();
	if ( ! $id || ! function_exists( 'ymkrf_pack_cats' ) ) return;
	$terms = get_the_terms( $id, 'ymkrf_product_cat' );
	if ( ! $terms || is_wp_error( $terms ) ) return;
	foreach ( $terms as $t ) {
		if ( ! in_array( $t->slug, ymkrf_pack_cats(), true ) ) continue;
		$url = get_term_link( $t );
		if ( is_wp_error( $url ) ) return;
		wp_safe_redirect( $url . '#' . get_post_field( 'post_name', $id ), 301 );
		exit;
	}
} );

/* サイトマップ（WordPress の wp-sitemap）にも出しません（ページが無いため） */
add_filter( 'wp_sitemaps_posts_query_args', function ( $args, $post_type ) {
	if ( $post_type !== 'ymkrf_product' || ! function_exists( 'ymkrf_pack_cats' ) ) return $args;
	$tq   = isset( $args['tax_query'] ) ? (array) $args['tax_query'] : array();
	$tq[] = array( 'taxonomy' => 'ymkrf_product_cat', 'field' => 'slug', 'terms' => ymkrf_pack_cats(), 'operator' => 'NOT IN' );
	$args['tax_query'] = $tq;
	return $args;
}, 10, 2 );

/* URL（スラッグ）を、短くわかりやすい英語に（1回だけ。2026/12/22 ユーザー「でもURLもっとよいのないの？」）
   詳細ページは作らないので、このURLは一覧のカードの目じるし（#tatami-to-flooring）になります。
   「自動でつくる」をやめて、この形のまま残します（登録画面のURLの欄で、あとから手で直せます） */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_pack_slug_v2' ) || ! current_user_can( 'manage_options' ) ) return;
	$map = array(
		20149 => 'wallpaper',                  /* クロス張替え */
		20545 => 'plaster-wall',               /* 塗り壁（漆喰・珪藻土） */
		20151 => 'cushion-floor',              /* クッションフロア → クッションフロア */
		19617 => 'flooring',                   /* フローリング → フローリング */
		19615 => 'tatami-to-flooring',         /* 畳 → フローリング */
		20153 => 'tatami-to-cushion-floor',    /* 畳 → クッションフロア（下書き） */
		19620 => 'western-room-refresh',       /* 洋室リフレッシュ */
		19619 => 'japanese-to-western-room',   /* 和室 → 洋室リフォーム */
		20157 => 'inner-window',               /* 内窓インプラス（下書き） */
		20160 => 'aquafoam-insulation',        /* アクアフォーム（下書き） */
	);
	$log = array();
	foreach ( $map as $id => $slug ) {
		$p = get_post( $id );
		if ( ! $p || $p->post_type !== 'ymkrf_product' || get_post_meta( $id, '_ymkrf_merged_into', true ) ) continue;
		update_post_meta( $id, '_ymkrf_slug_auto', '0' );
		delete_post_meta( $id, '_ymkrf_slug_check' );
		$old = $p->post_name;
		if ( $old === $slug ) continue;
		wp_update_post( array( 'ID' => $id, 'post_name' => wp_unique_post_slug( $slug, $id, $p->post_status, 'ymkrf_product', 0 ) ) );
		$log[ $id ] = $old . ' → ' . get_post_field( 'post_name', $id );
	}
	update_option( 'ymkrf_pack_slug_v2', array( 'at' => current_time( 'mysql' ), 'log' => $log ), false );
}, 34 );

/* 分類の名前「クロス・床」→「壁・床・天井リフォーム」（1回だけ。URL＝/products/interior/ は変えません）
   （2026/12/22 ユーザー「壁・床・天井リフォームにして」「ホームページも全部」。トップページの手書きのメニューは触っていません） */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_interior_name_v1' ) || ! current_user_can( 'manage_options' ) ) return;
	$t = get_term_by( 'slug', 'interior', 'ymkrf_product_cat' );
	if ( $t && ! is_wp_error( $t ) && $t->name !== '壁・床・天井リフォーム' ) {
		wp_update_term( $t->term_id, 'ymkrf_product_cat', array( 'name' => '壁・床・天井リフォーム' ) );
	}
	update_option( 'ymkrf_interior_name_v1', array( 'at' => current_time( 'mysql' ), 'before' => $t ? $t->name : '' ), false );
}, 35 );

/* ============================================================
   4. 写真の見せる位置（2026/12/22 ユーザー「クロス張替えのイメージ写真、上の方うつして」）
      料金表のカードでは写真の上下（または左右）が切れるので、どこを見せるかをえらべます。
      保存先 _ymkrf_photo_pos：'top'（上）／''（まん中）／'bottom'（下）
   ============================================================ */
function ymkrf_pack_photo_pos( $post_id ) {
	$v = (string) get_post_meta( $post_id, '_ymkrf_photo_pos', true );
	return in_array( $v, array( 'top', 'bottom' ), true ) ? $v : '';
}

/* アイキャッチの枠の下に、えらぶ欄を出します */
add_filter( 'admin_post_thumbnail_html', function ( $html, $post_id ) {
	if ( get_post_type( $post_id ) !== 'ymkrf_product' || ! ymkrf_pack_sizes_is_pack( $post_id ) ) return $html;
	$v = ymkrf_pack_photo_pos( $post_id );
	$o = '';
	foreach ( array( 'top' => '上のほう', '' => 'まん中', 'bottom' => '下のほう' ) as $k => $l ) {
		$o .= '<label style="margin-right:12px;white-space:nowrap"><input type="radio" name="ymkrf_photo_pos" value="' . esc_attr( $k ) . '"' . checked( $v, $k, false ) . '> ' . esc_html( $l ) . '</label>';
	}
	/* 左右も（2026/12/22 ユーザー「クロス張替え、できるだけもっと右側うつして」） */
	$vx = ymkrf_pack_photo_posx( $post_id );
	$ox = '';
	foreach ( array( 'left' => '左のほう', '' => 'まん中', 'right' => '右のほう' ) as $k => $l ) {
		$ox .= '<label style="margin-right:12px;white-space:nowrap"><input type="radio" name="ymkrf_photo_posx" value="' . esc_attr( $k ) . '"' . checked( $vx, $k, false ) . '> ' . esc_html( $l ) . '</label>';
	}
	return $html . '<p style="margin:10px 0 4px;font-weight:600">写真の見せる位置</p><p style="margin:0">上下：' . $o . '</p><p style="margin:4px 0 0">左右：' . $ox . '</p>'
		. '<p class="description" style="margin-top:4px">ページでは写真の上下が少し切れます。見せたいところをえらんでください。</p>'
		. wp_nonce_field( 'ymkrf_photo_pos', 'ymkrf_photo_pos_nonce', true, false );
}, 11, 2 );

add_action( 'save_post_ymkrf_product', function ( $post_id ) {
	if ( ! isset( $_POST['ymkrf_photo_pos_nonce'], $_POST['ymkrf_photo_pos'] ) ) return;
	if ( ! wp_verify_nonce( sanitize_key( $_POST['ymkrf_photo_pos_nonce'] ), 'ymkrf_photo_pos' ) ) return;
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! current_user_can( 'edit_post', $post_id ) ) return;
	$v = sanitize_key( wp_unslash( $_POST['ymkrf_photo_pos'] ) );
	if ( in_array( $v, array( 'top', 'bottom' ), true ) ) update_post_meta( $post_id, '_ymkrf_photo_pos', $v );
	else delete_post_meta( $post_id, '_ymkrf_photo_pos' );
	$vx = isset( $_POST['ymkrf_photo_posx'] ) ? sanitize_key( wp_unslash( $_POST['ymkrf_photo_posx'] ) ) : '';
	if ( in_array( $vx, array( 'left', 'right' ), true ) ) update_post_meta( $post_id, '_ymkrf_photo_posx', $vx );
	else delete_post_meta( $post_id, '_ymkrf_photo_posx' );
}, 16 );

/* クロス張替え（20149）は「上のほう」に（1回だけ） */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_photo_pos_v1' ) || ! current_user_can( 'manage_options' ) ) return;
	if ( get_post_type( 20149 ) === 'ymkrf_product' ) update_post_meta( 20149, '_ymkrf_photo_pos', 'top' );
	update_option( 'ymkrf_photo_pos_v1', current_time( 'mysql' ), false );
}, 36 );

/** 写真の左右の位置：'left'／''（まん中）／'right' */
function ymkrf_pack_photo_posx( $post_id ) {
	$v = (string) get_post_meta( $post_id, '_ymkrf_photo_posx', true );
	return in_array( $v, array( 'left', 'right' ), true ) ? $v : '';
}

/* クロス張替え（20149）は「右のほう」に（1回だけ。2026/12/22 ユーザー「できるだけもっと右側うつして」） */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_photo_posx_v1' ) || ! current_user_can( 'manage_options' ) ) return;
	if ( get_post_type( 20149 ) === 'ymkrf_product' ) update_post_meta( 20149, '_ymkrf_photo_posx', 'right' );
	update_option( 'ymkrf_photo_posx_v1', current_time( 'mysql' ), false );
}, 37 );

/* ============================================================
   5. 「お部屋リフォーム」にまとめる（2026/12/22）
      ユーザー「interior のページを、壁・床・天井リフォームではなく、お部屋リフォームでまとめては？」
             「トップのリフォームメニューまとめず、リンク先を同じにするだけにして。ただし、内装・改装のリンク先はお部屋リフレッシュのところまでもってきて」
             「登録ページは同じで」
      ・ホームページでだけ、分類 interior の名前を「お部屋リフォーム」にします（ダッシュボードの名前は「壁・床・天井リフォーム」のまま）
      ・内装・改装のページ（/products/renovation/）はなくして、/products/interior/#room-refresh へ（301）
      ・内装・改装へのリンク（ymkrf_cat_url・ymkrf_menu_cat_link）も、そこへ
   ============================================================ */
function ymkrf_room_refresh_url() {
	$t = get_term_by( 'slug', 'interior', 'ymkrf_product_cat' );
	$u = ( $t && ! is_wp_error( $t ) ) ? get_term_link( $t ) : '';
	if ( ! $u || is_wp_error( $u ) ) $u = home_url( '/products/interior/' );
	return $u . '#room-refresh';
}

add_filter( 'get_ymkrf_product_cat', function ( $term ) {
	if ( is_admin() || ! is_object( $term ) || $term->slug !== 'interior' ) return $term;
	$term->name = 'お部屋リフォーム';
	return $term;
} );

add_action( 'template_redirect', function () {
	if ( ! is_tax( 'ymkrf_product_cat', 'renovation' ) ) return;
	wp_safe_redirect( ymkrf_room_refresh_url(), 301 );
	exit;
} );

/* ============================================================
   6. ダッシュボードも1つに（2026/12/22 ユーザー「ダッシュボードの登録も同ページにしてほしい」
      「ymkrf-product-cats のページは場所を変えたくない。壁・床・天井・お部屋リフレッシュ にして、2つつなげて位置は変えずに」）
      ・内装・改装の商品を、壁・床・天井（interior）に移して、種類を「お部屋まとめてリフレッシュ」に（1回だけ）
      ・分類 interior のダッシュボードでの名前を「壁・床・天井・お部屋リフレッシュ」に（ホームページでは「お部屋リフォーム」）
      ・空になった「内装・改装」は消さずに、ダッシュボードの一覧・えらぶ画面から隠します（前のURLの案内に使うため）
   ============================================================ */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_room_merge_v1' ) || ! current_user_can( 'manage_options' ) ) return;
	$to = get_term_by( 'slug', 'interior', 'ymkrf_product_cat' );
	$fr = get_term_by( 'slug', 'renovation', 'ymkrf_product_cat' );
	$log = array();
	if ( $to && $fr && ! is_wp_error( $to ) && ! is_wp_error( $fr ) ) {
		$ids = get_posts( array(
			'post_type' => 'ymkrf_product', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids',
			'tax_query' => array( array( 'taxonomy' => 'ymkrf_product_cat', 'field' => 'term_id', 'terms' => (int) $fr->term_id ) ),
		) );
		foreach ( $ids as $id ) {
			wp_set_object_terms( $id, array( (int) $to->term_id ), 'ymkrf_product_cat', false );
			update_post_meta( $id, '_ymkrf_catch', 'お部屋まとめてリフレッシュ' );
			$log[] = $id;
		}
		wp_update_term( $to->term_id, 'ymkrf_product_cat', array( 'name' => '壁・床・天井・お部屋リフレッシュ' ) );
	}
	update_option( 'ymkrf_room_merge_v1', array( 'at' => current_time( 'mysql' ), 'moved' => $log ), false );
}, 38 );

/* ダッシュボードでは、空の「内装・改装」を出しません（カテゴリからえらぶ・新規追加・絞り込みなど） */
add_filter( 'get_terms', function ( $terms, $taxonomies, $args ) {
	if ( ! is_admin() || ! in_array( 'ymkrf_product_cat', (array) $taxonomies, true ) || ! is_array( $terms ) ) return $terms;
	foreach ( $terms as $k => $t ) {
		if ( is_object( $t ) && isset( $t->slug ) && $t->slug === 'renovation' && ! (int) $t->count ) unset( $terms[ $k ] );
	}
	return array_values( $terms );
}, 10, 3 );
