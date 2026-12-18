<?php
/**
 * functions-staff.php ─ スタッフ（営業担当）
 * 置き場所： wp-content/themes/ymkrf/inc/functions-staff.php
 *
 *  1. 投稿タイプ「スタッフ」
 *  2. 入力欄（所属店舗・よみがな・役職・資格・ひとこと）
 *  3. 表示に使う関数
 *  4. 管理画面の一覧
 *
 * ── 名前について ──────────────────────────────
 * 投稿タイプ … ymkrf_staff
 * 入力欄 …… _ymkrf_staff_shop 所属店舗（店舗の英字）
 *             _ymkrf_staff_kana よみがな／_ymkrf_staff_role 役職
 *             _ymkrf_staff_charge 担当／_ymkrf_staff_lic 資格／_ymkrf_staff_hobby 趣味
 *             _ymkrf_staff_word ひとこと
 *             _ymkrf_staff_mail メールアドレス（社内用。ページには出しません）
 * 顔写真 …… アイキャッチ画像
 * URL ……… /staff/（一覧）／/staff/yamagishi/（1人）
 * ─────────────────────────────────────────
 */
if ( ! defined( 'ABSPATH' ) ) exit;


/* ============================================================
   1. 投稿タイプ
   ============================================================ */
add_action( 'init', function () {

	register_post_type( 'ymkrf_staff', array(
		'label'         => 'スタッフ',
		'public'        => true,
		'has_archive'   => 'staff',
		'menu_icon'     => 'dashicons-groups',
		'menu_position' => 6,
		'rewrite'       => array( 'slug' => 'staff', 'with_front' => false ),
		'supports'      => array( 'title', 'thumbnail', 'page-attributes' ),
		'show_in_rest'  => false,
		'labels'        => array(
			'name'          => 'スタッフ',
			'singular_name' => 'スタッフ',
			'add_new'       => '新規追加',
			'add_new_item'  => 'スタッフを追加',
			'edit_item'     => 'スタッフを編集',
			'search_items'  => 'スタッフを検索',
			'not_found'     => 'まだ登録がありません',
		),
	) );
}, 11 );


/** 店舗ではない所属さき（本部・工事部）。
 *  店舗分類（ymkrf_shop）には作りません。商品の展示店舗に出てしまうためです。
 *  ここの人は、施工事例でどの店舗をえらんでも営業担当にえらべます。 */
function ymkrf_staff_extra_shops() {
	return array(
		'honbu' => '本部',
		'kouji' => '工事部',
	);
}

/** 所属を出す順番（本部 → 工事部 → お店の並び順） */
function ymkrf_staff_shop_order() {
	/* 本部・工事部をいちばん上に。そのあとはお店の並び順（functions-shops.php の ymkrf_shop_order）と同じです
	   （2026/10/28 ユーザー「本部は一番上」「工事部は本部の下でOK」） */
	$shops = function_exists( 'ymkrf_shop_order' ) ? ymkrf_shop_order() : array();
	return array_merge( array( 'honbu', 'kouji' ), $shops );
}

/** 所属さきの一覧。店舗のほかに「本部」を足しています
 *  （本部は店舗分類には作りません。商品の展示店舗に出てしまうためです） */
function ymkrf_staff_shops() {

	$names = array();
	$terms = get_terms( array( 'taxonomy' => 'ymkrf_shop', 'hide_empty' => false ) );
	if ( ! is_wp_error( $terms ) ) {
		foreach ( (array) $terms as $t ) $names[ $t->slug ] = $t->name;
	}

	/* 決めた順に並べます */
	$extra = ymkrf_staff_extra_shops();
	$out   = array();
	foreach ( ymkrf_staff_shop_order() as $slug ) {
		if ( isset( $extra[ $slug ] ) )     $out[ $slug ] = $extra[ $slug ];
		elseif ( isset( $names[ $slug ] ) ) $out[ $slug ] = $names[ $slug ];
	}
	/* 決めた順に無い店舗は、うしろに足します */
	foreach ( $names as $slug => $name ) {
		if ( ! isset( $out[ $slug ] ) ) $out[ $slug ] = $name;
	}
	return $out;
}


/* ------------------------------------------------------------
   所属店舗は「いくつでも」（兼任）
   （2026/10/28 ユーザー「店舗を登録したり削除したりできるようにして。あと、スタッフも選べるように。
     金沢田上店は金沢野々市店と兼任したりするので」）

   ・_ymkrf_staff_shop  … メインの店舗（1つ。これまでと同じ。並び順・名前の表示に使います）
   ・_ymkrf_staff_shops … 所属する店舗ぜんぶ（メインもふくむ。1店舗＝1行）
   ------------------------------------------------------------ */

/** 所属する店舗（メインがいちばん前） */
function ymkrf_staff_get_shops( $post_id ) {
	$main = trim( (string) get_post_meta( $post_id, '_ymkrf_staff_shop', true ) );
	$all  = array_map( 'strval', (array) get_post_meta( $post_id, '_ymkrf_staff_shops', false ) );
	$out  = array();
	if ( $main !== '' ) $out[] = $main;
	foreach ( $all as $s ) if ( $s !== '' && ! in_array( $s, $out, true ) ) $out[] = $s;
	return $out;
}

/** 所属する店舗を保存（1つめがメイン） */
function ymkrf_staff_set_shops( $post_id, $slugs ) {
	$ok   = array_keys( ymkrf_staff_shops() );
	$list = array();
	foreach ( (array) $slugs as $s ) {
		$s = sanitize_key( (string) $s );
		if ( $s !== '' && in_array( $s, $ok, true ) && ! in_array( $s, $list, true ) ) $list[] = $s;
	}
	update_post_meta( $post_id, '_ymkrf_staff_shop', $list ? $list[0] : '' );
	delete_post_meta( $post_id, '_ymkrf_staff_shops' );
	foreach ( $list as $s ) add_post_meta( $post_id, '_ymkrf_staff_shops', $s );
	if ( function_exists( 'ymkrf_staff_update_shop_rank' ) ) ymkrf_staff_update_shop_rank( $post_id );
	/* 店舗ページの「スタッフ○人」の数を数えなおします */
	foreach ( array_keys( ymkrf_staff_shops() ) as $k ) delete_transient( 'ymkrf_store_cnt_' . $k );
	return $list;
}

/** 所属店舗の名前（兼任もふくめて「金沢田上店・金沢野々市店」） */
function ymkrf_staff_shop_names( $post_id, $sep = '・' ) {
	$names = ymkrf_staff_shops();
	$out   = array();
	foreach ( ymkrf_staff_get_shops( $post_id ) as $s ) if ( isset( $names[ $s ] ) ) $out[] = $names[ $s ];
	return implode( $sep, $out );
}

/** その店舗のスタッフをさがす条件（メインでも兼任でも） */
function ymkrf_staff_shop_meta_query( $slug ) {
	return array(
		'relation' => 'OR',
		array( 'key' => '_ymkrf_staff_shop',  'value' => $slug ),
		array( 'key' => '_ymkrf_staff_shops', 'value' => $slug ),
	);
}


/* ============================================================
   2. 入力欄
   ============================================================ */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'ymkrf_staff_data', 'スタッフの情報', 'ymkrf_staff_metabox', 'ymkrf_staff', 'normal', 'high' );
}, 20 );

function ymkrf_staff_metabox( $post ) {
	wp_nonce_field( 'ymkrf_staff_save', 'ymkrf_staff_nonce' );
	$get = function ( $k ) use ( $post ) {
		return (string) get_post_meta( $post->ID, $k, true );
	};
	$shops = ymkrf_staff_shops();
	$mine  = ymkrf_staff_get_shops( $post->ID );
	?>
	<table class="form-table ymkrf-staff__table">

	  <tr>
	    <th>所属店舗</th>
	    <td>
	      <?php /* 店舗はいくつでも（兼任）。1つめがメインです（2026/10/28） */ ?>
	      <input type="hidden" name="ymkrf_staff_shops_sent" value="1">
	      <ul class="ymkrf-sshops">
	        <?php foreach ( $mine as $i => $slug ) : if ( ! isset( $shops[ $slug ] ) ) continue; ?>
	          <li data-slug="<?php echo esc_attr( $slug ); ?>">
	            <input type="hidden" name="ymkrf_staff_shops[]" value="<?php echo esc_attr( $slug ); ?>">
	            <span class="ymkrf-sshops__name"><?php echo esc_html( $shops[ $slug ] ); ?></span>
	            <span class="ymkrf-sshops__main">メイン</span>
	            <button type="button" class="button-link ymkrf-sshops__tomain">メインにする</button>
	            <button type="button" class="ymkrf-sshops__x" title="この店舗を外す">×</button>
	          </li>
	        <?php endforeach; ?>
	      </ul>
	      <select class="ymkrf-sshops__add">
	        <option value="">＋ 店舗を追加する</option>
	        <?php foreach ( $shops as $slug => $name ) : ?>
	          <option value="<?php echo esc_attr( $slug ); ?>"<?php echo in_array( $slug, $mine, true ) ? ' disabled' : ''; ?>><?php echo esc_html( $name ); ?></option>
	        <?php endforeach; ?>
	      </select>
	      <p class="description" style="margin-bottom:8px">
	        <b>兼任のときは、店舗をいくつでも足せます</b>（例：金沢田上店 ＋ 金沢野々市店）。いちばん上が<b>メイン</b>です。<br>
	        どの店舗のページ・スタッフ紹介にも出ます。「スタッフ ＞ 店舗ページ」の各お店からも、えらんだり外したりできます。
	      </p>
	      <p class="description">
	        施工事例の「担当した店舗」でこの店舗をえらぶと、
	        <b>営業担当のところにこの人が出てくる</b>ようになります。<br>
	        <b>本部・工事部</b>の人は、どの店舗をえらんでも出てきます。
	      </p>
	    </td>
	  </tr>

	  <tr>
	    <th>営業担当の名前に出す？</th>
	    <td>
	      <label class="ymkrf-staff__nosales">
	        <input type="checkbox" name="_ymkrf_staff_nosales" value="1"
	          <?php checked( (string) $get( '_ymkrf_staff_nosales' ), '1' ); ?>>
	        <span>営業はしないので、施工事例の「営業担当」にはえらべなくする</span>
	      </label>
	      <p class="description">
	        チェックを入れると、施工事例の入力画面の<b>営業担当の一覧に出てこなくなります</b>。<br>
	        スタッフ紹介のページには、これまでどおり出ます。
	      </p>
	    </td>
	  </tr>

	  <tr>
	    <th>よみがな</th>
	    <td><input type="text" name="_ymkrf_staff_kana" value="<?php echo esc_attr( $get( '_ymkrf_staff_kana' ) ); ?>"
	               class="regular-text" placeholder="例：やまぎし たろう"></td>
	  </tr>

	  <tr>
	    <th>役職</th>
	    <td><input type="text" name="_ymkrf_staff_role" value="<?php echo esc_attr( $get( '_ymkrf_staff_role' ) ); ?>"
	               class="regular-text" placeholder="例：店長／リフォームアドバイザー"></td>
	  </tr>

	  <tr>
	    <th>担当</th>
	    <td>
	      <input type="text" name="_ymkrf_staff_charge" value="<?php echo esc_attr( $get( '_ymkrf_staff_charge' ) ); ?>"
	             class="regular-text" placeholder="例：リフォーム宣伝／キッチン・お風呂">
	    </td>
	  </tr>

	  <tr>
	    <th>資格</th>
	    <td>
	      <input type="text" name="_ymkrf_staff_lic" value="<?php echo esc_attr( $get( '_ymkrf_staff_lic' ) ); ?>"
	             class="large-text" placeholder="例：増改築相談員／福祉住環境コーディネーター2級">
	      <p class="description">いくつかあるときは「／」で区切ってください。</p>
	    </td>
	  </tr>

	  <tr>
	    <th>趣味</th>
	    <td>
	      <input type="text" name="_ymkrf_staff_hobby" value="<?php echo esc_attr( $get( '_ymkrf_staff_hobby' ) ); ?>"
	             class="regular-text" placeholder="例：DIY">
	      <p class="description">人がらが伝わると、お問い合わせのきっかけになります。</p>
	    </td>
	  </tr>

	  <tr>
	    <th>ひとこと</th>
	    <td>
	      <textarea name="_ymkrf_staff_word" rows="4" class="large-text"
	                placeholder="例：キッチンひとすじ30年。使いやすさを第一に考えてご提案します。"><?php
	        echo esc_textarea( $get( '_ymkrf_staff_word' ) ); ?></textarea>
	    </td>
	  </tr>

	  <tr>
	    <th>メールアドレス（社内）</th>
	    <td>
	      <input type="email" name="_ymkrf_staff_mail" value="<?php echo esc_attr( $get( '_ymkrf_staff_mail' ) ); ?>"
	             class="regular-text" placeholder="例：t-yamagishi@yamakishi.co.jp">
	      <p class="description">
	        <b style="color:#b32d00">ホームページには出ません。</b>社内へのお知らせメールにだけ使います。<br>
	        お客様アンケートが登録されたとき、この人あてにお知らせメールがとどきます。
	      </p>
	    </td>
	  </tr>

	  <tr>
	    <th>URLの文字（英字）</th>
	    <td>
	      <?php $sslug = $post->post_name; ?>
	      <code>/staff/</code>
	      <input type="text" name="ymkrf_staff_slug" value="<?php echo esc_attr( urldecode( $sslug ) ); ?>"
	             class="regular-text" placeholder="例：tontokoton">
	      <code>/</code>
	      <p class="description">
	        名前をローマ字にしたものを入れてください（小文字と - だけ）。<br>
	        空のままだと <code>staff-番号</code> になります。日本語のままだとURLが読めない文字になります。
	      </p>
	    </td>
	  </tr>

	  <tr>
	    <th>顔写真</th>
	    <td>
	      <p class="description">
	        右の<b>「アイキャッチ画像」</b>に入れてください。<br>
	        正方形に近い写真だと、まるく切り取ったときにきれいに出ます。
	      </p>
	    </td>
	  </tr>

	</table>
	<style>
	  .ymkrf-sshops{list-style:none;margin:0 0 8px;padding:0;display:flex;flex-wrap:wrap;gap:8px}
	  .ymkrf-sshops li{display:inline-flex;align-items:center;gap:8px;margin:0;padding:6px 8px 6px 14px;border:2px solid #dcdcde;border-radius:999px;background:#fff;font-weight:700}
	  .ymkrf-sshops li:first-child{border-color:#fe3301;background:#fff6f3}
	  .ymkrf-sshops__main{display:none;font-size:11px;background:#fe3301;color:#fff;border-radius:999px;padding:1px 8px}
	  .ymkrf-sshops li:first-child .ymkrf-sshops__main{display:inline-block}
	  .ymkrf-sshops li:first-child .ymkrf-sshops__tomain{display:none}
	  .ymkrf-sshops__tomain{font-size:11.5px}
	  .ymkrf-sshops__x{border:0;background:#f0f0f1;border-radius:50%;width:22px;height:22px;line-height:1;cursor:pointer;color:#50575e}
	  .ymkrf-sshops__x:hover{background:#b32d2e;color:#fff}
	</style>
	<script>
	jQuery(function ($) {
	  var $ul = $('.ymkrf-sshops'), $add = $('.ymkrf-sshops__add');
	  function sync() {
	    var on = $ul.children('li').map(function () { return $(this).data('slug'); }).get();
	    $add.find('option').each(function () { if (this.value) this.disabled = on.indexOf(this.value) >= 0; });
	  }
	  $add.on('change', function () {
	    var v = this.value, t = $(this).find('option:selected').text();
	    if (!v) return;
	    var $li = $('<li>').attr('data-slug', v).data('slug', v)
	      .append($('<input type="hidden" name="ymkrf_staff_shops[]">').val(v))
	      .append($('<span class="ymkrf-sshops__name">').text(t))
	      .append('<span class="ymkrf-sshops__main">メイン</span>')
	      .append('<button type="button" class="button-link ymkrf-sshops__tomain">メインにする</button>')
	      .append('<button type="button" class="ymkrf-sshops__x" title="この店舗を外す">×</button>');
	    $ul.append($li); this.value = ''; sync();
	  });
	  $ul.on('click', '.ymkrf-sshops__x', function () { $(this).closest('li').remove(); sync(); });
	  $ul.on('click', '.ymkrf-sshops__tomain', function () { $ul.prepend($(this).closest('li')); });
	});
	</script>
	<?php
}

add_action( 'save_post_ymkrf_staff', function ( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! isset( $_POST['ymkrf_staff_nonce'] ) ||
	     ! wp_verify_nonce( $_POST['ymkrf_staff_nonce'], 'ymkrf_staff_save' ) ) return;
	if ( ! current_user_can( 'edit_post', $post_id ) ) return;

	/* 所属店舗（いくつでも。1つめがメイン） */
	if ( isset( $_POST['ymkrf_staff_shops_sent'] ) ) {
		ymkrf_staff_set_shops( $post_id, isset( $_POST['ymkrf_staff_shops'] ) ? (array) wp_unslash( $_POST['ymkrf_staff_shops'] ) : array() );
	} elseif ( isset( $_POST['_ymkrf_staff_shop'] ) ) {
		ymkrf_staff_set_shops( $post_id, array( wp_unslash( $_POST['_ymkrf_staff_shop'] ) ) );
	}

	foreach ( array( '_ymkrf_staff_kana',
	                 '_ymkrf_staff_role', '_ymkrf_staff_lic',
	                 '_ymkrf_staff_hobby', '_ymkrf_staff_charge' ) as $k ) {
		update_post_meta( $post_id, $k, isset( $_POST[ $k ] ) ? sanitize_text_field( $_POST[ $k ] ) : '' );
	}
	/* メールアドレス（社内用。ホームページには出しません） */
	update_post_meta( $post_id, '_ymkrf_staff_mail',
		isset( $_POST['_ymkrf_staff_mail'] )
			? sanitize_email( wp_unslash( $_POST['_ymkrf_staff_mail'] ) ) : '' );
	update_post_meta( $post_id, '_ymkrf_staff_word',
		isset( $_POST['_ymkrf_staff_word'] )
			? sanitize_textarea_field( wp_unslash( $_POST['_ymkrf_staff_word'] ) ) : '' );

	/* 施工事例の「営業担当」にえらべなくするかどうか */
	update_post_meta( $post_id, '_ymkrf_staff_nosales',
		empty( $_POST['_ymkrf_staff_nosales'] ) ? '' : '1' );
}, 10 );

/* URLの文字を英字にそろえます。
   日本語のままだと %E3%81%A8… のような読めないURLになるためです。 */
add_action( 'save_post_ymkrf_staff', function ( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( wp_is_post_revision( $post_id ) ) return;

	$p = get_post( $post_id );
	if ( ! $p || $p->post_status === 'auto-draft' ) return;

	$want = '';
	if ( isset( $_POST['ymkrf_staff_slug'] ) ) {
		$want = strtolower( preg_replace( '/[^a-zA-Z0-9\-]/', '', (string) wp_unslash( $_POST['ymkrf_staff_slug'] ) ) );
	}

	$now = rawurldecode( (string) $p->post_name );
	if ( $want === '' ) {
		/* 何も入れていないとき、日本語のままなら staff-番号 にします */
		if ( preg_match( '/^[a-z0-9\-]+$/', $now ) ) return;
		$want = 'staff-' . (int) $post_id;
	}
	if ( $want === $now ) return;

	/* ★無名の関数なので __FUNCTION__ が使えません（2026/09/16 不具合を修正） */
	static $busy = false;
	if ( $busy ) return;
	$busy = true;
	wp_update_post( array(
		'ID'        => $post_id,
		'post_name' => wp_unique_post_slug( $want, $post_id, $p->post_status, $p->post_type, 0 ),
	) );
	$busy = false;
}, 20 );


/* ============================================================
   3. 表示に使う関数
   ============================================================ */

/** 所属店舗の名前 */
function ymkrf_staff_shop_name( $post_id ) {
	$slug = trim( (string) get_post_meta( $post_id, '_ymkrf_staff_shop', true ) );
	if ( $slug === '' ) return '';

	$extra = ymkrf_staff_extra_shops();
	if ( isset( $extra[ $slug ] ) ) return $extra[ $slug ];

	$t = get_term_by( 'slug', $slug, 'ymkrf_shop' );
	return ( $t && ! is_wp_error( $t ) ) ? $t->name : '';
}

/** スタッフを取り出します。店舗の英字を渡すと、その店舗だけ */
function ymkrf_staff_list( $shop_slug = '' ) {
	$args = array(
		'post_type'      => 'ymkrf_staff',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		'no_found_rows'  => true,
	);
	if ( $shop_slug !== '' ) {
		/* メインの店舗でも、兼任の店舗でも出します（2026/10/28） */
		$args['meta_query'] = ymkrf_staff_shop_meta_query( $shop_slug );
	}
	$q = new WP_Query( $args );
	$out = $q->posts;
	wp_reset_postdata();
	return $out;
}

/**
 * 担当スタッフの並べかえ（お客様の声・施工事例の登録画面）
 * 店舗の順 → その店舗の中で、登録の多い順 → 役職の順 → よみがな。
 * 件数は画面を開くたびに数えなおすので、いつも「いまの多い順」です。
 * （2026/12/17 ユーザー「お客様の声、施工事例は、各店の中で登録の多い順にして下さい」「常に多い順に更新お願いします」）
 *
 * @param WP_Post[] $staffs    スタッフの記事
 * @param string    $post_type 数える側（ymkrf_voice ／ ymkrf_works）
 */
function ymkrf_staff_sort_by_count( $staffs, $post_type ) {
	if ( ! $staffs ) return $staffs;
	global $wpdb;
	$rows = $wpdb->get_results( $wpdb->prepare(
		"SELECT pm.meta_value AS sid, COUNT(*) AS n FROM {$wpdb->postmeta} pm
		 JOIN {$wpdb->posts} p ON p.ID = pm.post_id
		 WHERE pm.meta_key = '_ymkrf_staff' AND p.post_type = %s AND p.post_status NOT IN ('trash','auto-draft','inherit')
		 GROUP BY pm.meta_value", $post_type ) );
	$cnt = array();
	foreach ( (array) $rows as $r ) $cnt[ (string) $r->sid ] = (int) $r->n;
	$key = array();
	foreach ( $staffs as $st ) {
		$key[ $st->ID ] = array(
			ymkrf_staff_shop_rank( get_post_meta( $st->ID, '_ymkrf_staff_shop', true ) ),
			- ( $cnt[ (string) $st->ID ] ?? 0 ),
			ymkrf_staff_role_rank( get_post_meta( $st->ID, '_ymkrf_staff_role', true ) ),
			(string) get_post_meta( $st->ID, '_ymkrf_staff_kana', true ) . get_the_title( $st ),
		);
	}
	usort( $staffs, function ( $a, $b ) use ( $key ) { return $key[ $a->ID ] <=> $key[ $b->ID ]; } );
	return $staffs;
}

/** 施工事例の「営業担当」にえらべる人だけを取り出します */
function ymkrf_staff_sales_list( $shop_slug = '' ) {
	$out = array();
	foreach ( ymkrf_staff_list( $shop_slug ) as $st ) {
		if ( get_post_meta( $st->ID, '_ymkrf_staff_nosales', true ) === '1' ) continue;
		$out[] = $st;
	}
	return $out;
}

/* 本部の中川さん・山田さんは営業をしないので、はじめから外しておきます。
   （あとから、スタッフの入力画面でいつでも変えられます） */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_staff_nosales_ver' ) === '1' ) return;
	if ( ! post_type_exists( 'ymkrf_staff' ) ) return;

	foreach ( ymkrf_staff_list( 'honbu' ) as $st ) {
		$name = (string) get_the_title( $st );
		if ( mb_strpos( $name, '中川' ) === 0 || mb_strpos( $name, '山田' ) === 0 ) {
			update_post_meta( $st->ID, '_ymkrf_staff_nosales', '1' );
		}
	}
	update_option( 'ymkrf_staff_nosales_ver', '1' );
}, 21 );

/** 顔写真。無いときは、とんとこトンの絵を出します */
function ymkrf_staff_face( $post_id, $size = 'thumbnail' ) {
	$post_id = (int) $post_id;

	/* 0 を渡すと「いま表示中の記事」の写真が出てしまうので、先に分けます */
	$img = $post_id ? get_the_post_thumbnail( $post_id, $size, array( 'loading' => 'lazy', 'alt' => '' ) ) : '';
	if ( $img ) return $img;
	$asset = get_stylesheet_directory_uri();
	/* とんとこトンの絵は、写真より余白が少ないので、少し内側に入れて出します */
	return '<img class="is-chara" src="' . esc_url( $asset . '/assets/img/character/char-icon.png' ) . '"'
	     . ' width="117" height="117" alt="" loading="lazy">';
}

/**
 * 「田鶴浜店が担当しました」の札。
 *
 * 担当された方が退職されて、お名前をえらべないときに使います。
 * お名前と顔写真は出さず、お店の名前だけを出します。
 * お店のページ（店舗・対応エリア）へのリンクも付けます。
 */
function ymkrf_staff_shop_card( $slug, $comment = '' ) {

	$slug  = sanitize_title( (string) $slug );
	$shops = ymkrf_staff_shops();
	if ( ! isset( $shops[ $slug ] ) ) return '';

	$name    = $shops[ $slug ];
	$comment = trim( (string) $comment );
	$asset   = get_stylesheet_directory_uri();

	$h  = '<div class="p-staffcard p-staffcard--shop">';
	$h .= '<span class="p-staffcard__face">'
	    . '<img class="is-chara" src="' . esc_url( $asset . '/assets/img/character/char-icon.png' ) . '"'
	    . ' width="117" height="117" alt="" loading="lazy"></span>';
	$h .= '<span class="p-staffcard__txt">';
	$h .= '<span class="p-staffcard__meta">リフォームヤマキシ</span>';
	$h .= '<span class="p-staffcard__name">' . esc_html( $name ) . 'が担当しました</span>';

	if ( $comment !== '' ) {
		$h .= '<span class="p-staffcard__word">' . nl2br( esc_html( $comment ) ) . '</span>';
	}

	/* お店のページへ（/shops/#tazuruhama） */
	$h .= '<a class="p-staffcard__more" href="'
	    . esc_url( function_exists( 'ymkrf_shop_url' ) ? ymkrf_shop_url( $slug ) : home_url( '/shops/' ) . '#' . $slug ) . '">'
	    . esc_html( $name ) . 'のご案内を見る</a>';

	$h .= '</span></div>';
	return $h;
}

/** 施工事例のページに出す「担当しました」の札
 *  $comment … その工事についてのひとこと（空なら、スタッフの決まったひとこと）
 */
function ymkrf_staff_card( $staff_id, $comment = '', $opts = array() ) {

	/* $opts['arrow'] = true のときは「この担当者のページを見る」を出さず、
	   ひとことの一番うしろに「＞＞」だけ付けて、そこを本人のページへのリンクにします。
	   （2026/12/04 ユーザー「この担当者のページを見るのテキストを削除して、紹介文の一番後ろに＞＞だけつけて　リンクってわかるように」
	     いまはお客様の声のページだけ。施工事例はこれまでどおり） */
	$arrow = ! empty( $opts['arrow'] );
	/* $opts['cardlink'] = true のときは、札ぜんたいを本人のページへのリンクにして、右はしに「›」を置きます
	   （2026/12/04 ユーザー「＞＞削除して。なんか良い方法ない?」→「札ぜんたいをリンクに」） */
	$cardlink = ! empty( $opts['cardlink'] );

	/* 「shop-tazuruhama」のときは、お店そのものが担当したという意味です。
	   担当された方が退職されて、お名前をえらべないときに使います。
	   （2026/09/07 ユーザー要望「田鶴浜店が担当しました　みたいな感じに」） */
	if ( is_string( $staff_id ) && strpos( $staff_id, 'shop-' ) === 0 ) {
		return ymkrf_staff_shop_card( substr( $staff_id, 5 ), $comment );
	}

	$staff_id = (int) $staff_id;
	$comment  = trim( (string) $comment );

	$p = $staff_id ? get_post( $staff_id ) : null;
	$is_staff = ( $p && $p->post_type === 'ymkrf_staff' );
	$ok       = ( $is_staff && $p->post_status === 'publish' );

	/* 退職などで「非公開」にした人は、名前と顔写真は出さず「○○店スタッフ」とします。
	   工事そのものは残るので、ひとことはそのまま載せます。
	   （在職中の方だけ、名前・顔写真・ご本人のページへのリンクを出します）

	   スタッフの記事を「削除」した場合も同じ扱いです。
	   ただしお店が分からなくなるので「リフォームヤマキシスタッフ」と出ます。

	   ★「下書き」は登録の途中という意味なので、ここでは何も出しません。
	     退職された方は「非公開」にしてください。 */
	$deleted = ( $staff_id > 0 && ! $p );
	$gone    = ( $is_staff && $p->post_status === 'private' ) || $deleted;

	/* 担当者もひとことも無ければ、何も出しません */
	if ( ! $ok && ! $gone && $comment === '' ) return '';

	$shop = ( $ok || $gone ) ? ymkrf_staff_shop_name( $staff_id ) : '';
	$role = $ok ? trim( (string) get_post_meta( $staff_id, '_ymkrf_staff_role', true ) ) : '';
	$name = $ok ? get_the_title( $staff_id ) : '';

	if ( $comment === '' && ( $ok || $gone ) ) {
		$comment = trim( (string) get_post_meta( $staff_id, '_ymkrf_staff_word', true ) );
	}

	/* 退職された方は「○○店スタッフ」とだけ出します */
	if ( $gone ) {
		$name = ( $shop !== '' ? $shop : 'リフォームヤマキシ' ) . 'スタッフ';
		$shop = '';
	}

	/* 在職中でない方は、ひとことが無ければ札そのものを出しません */
	if ( ! $ok && $comment === '' ) return '';

	$face = $ok ? ymkrf_staff_face( $staff_id, 'medium' ) : ymkrf_staff_face( 0, 'medium' );

	$ymkrf_link = ( $cardlink && $ok );
	if ( $ymkrf_link ) $arrow = false;
	$h  = $ymkrf_link
		? '<a class="p-staffcard p-staffcard--link" href="' . esc_url( get_permalink( $staff_id ) ) . '">'
		: '<div class="p-staffcard">';
	/* 2026/12/04 ユーザー「この担当者のページを見る のテキストは不要。名前や顔写真をクリックするとリンクするようにして」
	   → ふつうの札（施工事例など）は、顔写真と名前を本人のページへのリンクにします */
	$ymkrf_namelink = ( $ok && ! $arrow && ! $ymkrf_link );
	$ymkrf_url      = $ok ? esc_url( get_permalink( $staff_id ) ) : '';
	$h .= $ymkrf_namelink
		? '<a class="p-staffcard__face p-staffcard__face--link" href="' . $ymkrf_url . '" aria-label="' . esc_attr( $name . 'のページを見る' ) . '">' . $face . '</a>'
		: '<span class="p-staffcard__face">' . $face . '</span>';
	$h .= '<span class="p-staffcard__txt">';

	if ( $shop || $role ) {
		$h .= '<span class="p-staffcard__meta">'
		    . esc_html( trim( $shop . ( $shop && $role ? '　' : '' ) . $role ) ) . '</span>';
	}
	if ( $name !== '' ) {
		$h .= $ymkrf_namelink
			? '<a class="p-staffcard__name p-staffcard__name--link" href="' . $ymkrf_url . '">' . esc_html( $name ) . '</a>'
			: '<span class="p-staffcard__name">' . esc_html( $name ) . '</span>';
	}
	$ymkrf_arrow_a = ( $arrow && $ok )
		? '<a class="p-staffcard__arrow" href="' . esc_url( get_permalink( $staff_id ) ) . '" aria-label="'
		  . esc_attr( $name . 'のページを見る' ) . '">＞＞</a>'
		: '';
	if ( $comment !== '' || $ymkrf_arrow_a !== '' ) {
		$h .= '<span class="p-staffcard__word">' . nl2br( esc_html( $comment ) )
		    . ( $ymkrf_arrow_a !== '' ? ( $comment !== '' ? ' ' : '' ) . $ymkrf_arrow_a : '' ) . '</span>';
	}
	/* 「この担当者のページを見る」は出さない（2026/12/04。顔写真・名前がリンク） */

	if ( $ymkrf_link ) {
		$h .= '</span><span class="p-staffcard__go" aria-hidden="true">›</span></a>';
		return $h;
	}
	$h .= '</span></div>';
	return $h;
}

/* ------------------------------------------------------------
   3-b. 役職の序列

   「役職」は文字なので、そのまま並べても意味のある順になりません。
   （あいうえお順だと 課長 → 主任 → 店長 …）
   そこで数字に置きかえて _ymkrf_staff_rank に保存し、その数字で並べます。
   ------------------------------------------------------------ */
function ymkrf_staff_role_rank( $role ) {
	$t = trim( (string) $role );
	if ( $t === '' ) return 900;

	/* 上から順に見ます。「副店長」は「店長」より先に見る必要があります */
	$table = array(
		array( '/会長/u',              1 ),
		array( '/代表取締役社長|^社長/u', 5 ),
		array( '/副社長/u',           10 ),
		array( '/専務/u',             15 ),
		array( '/常務/u',             20 ),
		array( '/取締役/u',           25 ),
		array( '/部長/u',             30 ),
		array( '/次長/u',             35 ),
		array( '/副店長/u',           45 ),
		array( '/店長/u',             40 ),
		array( '/課長/u',             50 ),
		array( '/係長/u',             55 ),
		array( '/主任/u',             60 ),
		array( '/サブチーフ/u',        80 ),
		array( '/チーフ/u',           70 ),
		array( '/リーダー/u',          75 ),
	);
	foreach ( $table as $r ) {
		if ( preg_match( $r[0], $t ) ) return $r[1];
	}
	return 900;
}

/** 役職の数字を保存しなおします（保存のたびに自動で走ります） */
function ymkrf_staff_update_rank( $post_id ) {
	update_post_meta( $post_id, '_ymkrf_staff_rank',
		ymkrf_staff_role_rank( get_post_meta( $post_id, '_ymkrf_staff_role', true ) ) );
}
add_action( 'save_post_ymkrf_staff', 'ymkrf_staff_update_rank', 30 );

/** 所属店舗の並び順（本部 → 各店舗）の何番目か */
function ymkrf_staff_shop_rank( $slug ) {
	$i = array_search( (string) $slug, array_keys( ymkrf_staff_shops() ), true );
	return ( $i === false ) ? 900 : (int) $i;
}

/** 店舗の数字を保存しなおします */
function ymkrf_staff_update_shop_rank( $post_id ) {
	update_post_meta( $post_id, '_ymkrf_staff_shoprank',
		ymkrf_staff_shop_rank( get_post_meta( $post_id, '_ymkrf_staff_shop', true ) ) );
}
add_action( 'save_post_ymkrf_staff', 'ymkrf_staff_update_shop_rank', 31 );

/* すでに登録ずみの人にも1回だけ入れます（数字を上げると、もう一度だけ走ります） */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_staff_rank_ver' ) === '5' ) return;   /* 5＝お店の並び順をサイト全体で変えたので数えなおし（2026/10/28） */
	if ( ! post_type_exists( 'ymkrf_staff' ) ) return;

	$ids = get_posts( array(
		'post_type' => 'ymkrf_staff', 'posts_per_page' => -1,
		'fields' => 'ids', 'post_status' => 'any',
	) );
	foreach ( (array) $ids as $id ) {
		ymkrf_staff_update_rank( $id );
		ymkrf_staff_update_shop_rank( $id );
	}
	update_option( 'ymkrf_staff_rank_ver', '5' );
}, 20 );


/* ============================================================
   4. 管理画面の一覧
   ============================================================ */
add_filter( 'manage_ymkrf_staff_posts_columns', function ( $cols ) {
	unset( $cols['date'] );   /* 日付は使いません */
	$new = array();
	foreach ( $cols as $k => $v ) {
		if ( $k === 'title' ) $new['ymkrf_face'] = '顔写真';
		$new[ $k ] = ( $k === 'title' ) ? '名前' : $v;
		if ( $k === 'title' ) {
			$new['ymkrf_sshop'] = '所属店舗';
			$new['ymkrf_srole'] = '役職';
		}
	}
	return $new;
} );

add_action( 'manage_ymkrf_staff_posts_custom_column', function ( $col, $post_id ) {
	if ( $col === 'ymkrf_face' ) {
		echo '<span style="display:inline-block;width:48px;height:48px;border-radius:50%;overflow:hidden;background:#f0f0f1">';
		$img = get_the_post_thumbnail( $post_id, array( 96, 96 ), array( 'style' => 'width:100%;height:100%;object-fit:cover' ) );
		echo $img ? $img : '';
		echo '</span>';
	} elseif ( $col === 'ymkrf_sshop' ) {
		$v = ymkrf_staff_shop_name( $post_id );
		/* 店舗ごとのまとまりを作るため、店舗の英字と名前を持たせておきます（2026/10/21） */
		printf( '<span class="ymkrf-sshop" data-slug="%s" data-name="%s" data-also="%s">%s</span>',
			esc_attr( (string) get_post_meta( $post_id, '_ymkrf_staff_shop', true ) ),
			esc_attr( $v ? $v : '所属なし' ),
			esc_attr( wp_json_encode( array_values( array_slice( ymkrf_staff_get_shops( $post_id ), 1 ) ) ) ),
			$v ? esc_html( $v ) : '<span style="color:#a7aaad">—</span>' );
		/* 兼任している店舗は、その店舗の欄にも同じ人が出ます（下の並べかえの JavaScript）。
		   ここには、その欄の店名だけを出します（2026/10/28 ユーザー「兼任・メインは…という表現は良くない」→「その欄の店名だけ」） */
	} elseif ( $col === 'ymkrf_srole' ) {
		$v = trim( (string) get_post_meta( $post_id, '_ymkrf_staff_role', true ) );
		echo $v ? esc_html( $v ) : '<span style="color:#a7aaad">—</span>';
	}
}, 10, 2 );

add_action( 'admin_head', function () {
	$s = get_current_screen();
	if ( ! $s || $s->post_type !== 'ymkrf_staff' ) return;
	echo '<style>
	  /* 名前と所属店舗が離れすぎないよう、幅を決めて左に寄せます。
	     あまった幅は、いちばん右（施工事例のログイン）が受け持ちます
	     （2026/10/28 ユーザー「やたら真ん中あいてない？」→ 役職の幅を決めました） */
	  .column-ymkrf_face{width:64px}
	  .column-title{width:180px}
	  .column-ymkrf_sshop{width:130px}
	  .column-ymkrf_srole{width:210px}
	  .wp-list-table.posts .column-title .row-actions{white-space:nowrap}
	  .ymkrf-staff__table th{width:150px}
	  .ymkrf-staff__nosales{
	    display:grid;grid-template-columns:22px 1fr;align-items:center;
	    padding:6px 10px;border:1px solid #dcdcde;border-radius:6px;background:#fff;
	    font-size:13px;line-height:1.5;max-width:520px}
	  .ymkrf-staff__nosales input{margin:0}
	</style>';
} );


/* ------------------------------------------------------------
   4-b. 「所属店舗」「役職」の見出しをクリックで並べ替え

   ふだんは 店舗の順（本部 → 田鶴浜店 → …）→ 役職の高い順 に並びます。
   ------------------------------------------------------------ */
add_filter( 'manage_edit-ymkrf_staff_sortable_columns', function ( $cols ) {
	$cols['ymkrf_sshop'] = 'ymkrf_sshop';
	$cols['ymkrf_srole'] = 'ymkrf_srole';
	return $cols;
} );

add_filter( 'posts_clauses', function ( $clauses, $q ) {

	if ( ! is_admin() || ! $q->is_main_query() ) return $clauses;
	if ( $q->get( 'post_type' ) !== 'ymkrf_staff' ) return $clauses;

	global $wpdb;

	$by    = (string) $q->get( 'orderby' );
	$order = ( strtoupper( (string) $q->get( 'order' ) ) === 'DESC' ) ? 'DESC' : 'ASC';

	/* 日付順・名前順などを選んでいるときは、さわりません */
	if ( $by !== '' && ! in_array( $by, array( 'ymkrf_sshop', 'ymkrf_srole' ), true ) ) {
		return $clauses;
	}
	if ( $by === '' ) $order = 'ASC';   /* 見出しを押していないときの既定 */

	$clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} AS ymkrf_sr"
	                  . " ON ( ymkrf_sr.post_id = {$wpdb->posts}.ID AND ymkrf_sr.meta_key = '_ymkrf_staff_rank' )";
	$clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} AS ymkrf_sp"
	                  . " ON ( ymkrf_sp.post_id = {$wpdb->posts}.ID AND ymkrf_sp.meta_key = '_ymkrf_staff_shoprank' )";

	$shop = "CAST( COALESCE( NULLIF( ymkrf_sp.meta_value, '' ), 900 ) AS SIGNED )";
	$rank = "CAST( COALESCE( NULLIF( ymkrf_sr.meta_value, '' ), 900 ) AS SIGNED )";

	if ( $by === 'ymkrf_srole' ) {
		/* 役職の見出しを押したとき。同じ役職なら店舗の順 */
		$clauses['orderby'] = "{$rank} {$order}, {$shop} ASC, {$wpdb->posts}.menu_order ASC, {$wpdb->posts}.post_title ASC";
	} else {
		/* 既定＝店舗の順。同じ店舗なら役職の高い順 */
		$clauses['orderby'] = "{$shop} {$order}, {$rank} ASC, {$wpdb->posts}.menu_order ASC, {$wpdb->posts}.post_title ASC";
	}

	return $clauses;
}, 10, 2 );

/* 「すべての日付」のプルダウンは使わないので消します（かわりに店舗を出します） */
add_filter( 'disable_months_dropdown', function ( $disable, $post_type ) {
	return ( $post_type === 'ymkrf_staff' ) ? true : $disable;
}, 10, 2 );

/* 店舗でしぼり込むプルダウン */
add_action( 'restrict_manage_posts', function ( $post_type ) {
	if ( $post_type !== 'ymkrf_staff' ) return;
	$now = isset( $_GET['ymkrf_shop_filter'] ) ? sanitize_key( $_GET['ymkrf_shop_filter'] ) : '';
	echo '<select name="ymkrf_shop_filter"><option value="">すべての店舗</option>';
	foreach ( ymkrf_staff_shops() as $slug => $name ) {
		echo '<option value="' . esc_attr( $slug ) . '" ' . selected( $now, $slug, false ) . '>'
		   . esc_html( $name ) . '</option>';
	}
	echo '</select>';
} );

add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() ) return;
	if ( $q->get( 'post_type' ) !== 'ymkrf_staff' ) return;
	if ( empty( $_GET['ymkrf_shop_filter'] ) ) return;

	$q->set( 'meta_query', ymkrf_staff_shop_meta_query( sanitize_key( $_GET['ymkrf_shop_filter'] ) ) );
} );


/* ============================================================
   管理画面の一覧に出す「担当」のマス
   施工事例・お客様の声の一覧で使います。

   $photo に false を渡すと、顔写真を出しません
   （2026/09/29 ユーザー指示「お客様の声の一覧の担当者のところ、
     顔写真は不要です」）。
   ============================================================ */
if ( ! function_exists( 'ymkrf_staff_admin_cell' ) ) :
function ymkrf_staff_admin_cell( $staff_id, $photo = true ) {
	$none = '<span style="color:#a7aaad">—</span>';

	/* お店そのものが担当のとき */
	if ( is_string( $staff_id ) && strpos( $staff_id, 'shop-' ) === 0 ) {
		$shops = ymkrf_staff_shops();
		$slug  = sanitize_title( substr( $staff_id, 5 ) );
		if ( ! isset( $shops[ $slug ] ) ) return $none;
		return '<span style="color:#2271b1;font-weight:600">'
		     . esc_html( $shops[ $slug ] ) . '</span>'
		     . '<br><span style="color:#787878;font-size:11px">お店が担当</span>';
	}

	$staff_id = (int) $staff_id;
	if ( ! $staff_id ) return $none;

	$p = get_post( $staff_id );

	/* 記事ごと消された方（フロントでは「リフォームヤマキシスタッフ」と出ます） */
	if ( ! $p ) return '<span style="color:#a7aaad">（削除されたスタッフ）</span>';

	if ( $p->post_type !== 'ymkrf_staff' ) return $none;

	$name = trim( (string) get_the_title( $p ) );
	if ( $name === '' ) return $none;

	$out = '';
	$thumb = $photo ? get_the_post_thumbnail_url( $staff_id, 'thumbnail' ) : '';
	if ( $thumb ) {
		$out .= '<img src="' . esc_url( $thumb ) . '" alt=""'
		     . ' style="width:26px;height:26px;border-radius:50%;object-fit:cover;'
		     . 'vertical-align:-8px;margin-right:6px">';
	}
	$out .= '<a href="' . esc_url( (string) get_edit_post_link( $staff_id ) ) . '"'
	     . ' style="text-decoration:none">' . esc_html( $name ) . '</a>';

	$shop = function_exists( 'ymkrf_staff_shop_name' ) ? (string) ymkrf_staff_shop_name( $staff_id ) : '';
	if ( $shop !== '' ) {
		$out .= '<br><span style="font-size:11px;color:#787c82">' . esc_html( $shop ) . '</span>';
	}
	return $out;
}
endif;


/* ============================================================
   スタッフを消すときの案内
   ============================================================
   施工事例やお客様の声から、スタッフの記事を番号でつないでいます。
   記事を消すと、そのつながりは切れますが、
   「この工事を担当しました」のひとことは消えません。
   お名前と顔写真のかわりに「リフォームヤマキシスタッフ」と出ます。

   退職された方は、消すよりも「非公開」にするのがおすすめです。
     非公開 … スタッフ一覧とご本人のページからは消えます。
              施工事例では「○○店スタッフ」と出て、ひとことは残ります。
              ダッシュボードには残るので、あとから戻せます。
     下書き … まだ登録の途中、という意味です。施工事例には何も出ません。
     削除   … ダッシュボードからも消えます。お店の名前も分からなくなるので、
              施工事例では「リフォームヤマキシスタッフ」と出ます。
   ============================================================ */

/* 編集画面に、消したときにどうなるかを書いておきます */
add_action( 'admin_notices', function () {
	$s = get_current_screen();
	if ( ! $s || $s->post_type !== 'ymkrf_staff' ) return;
	if ( ! in_array( $s->base, array( 'post', 'edit' ), true ) ) return;
	echo '<div class="notice notice-info"><p>'
	   . '<b>退職された方は「非公開」がおすすめです。</b>'
	   . 'スタッフ一覧とご本人のページからは消えますが、'
	   . '施工事例の「この工事を担当しました」は<b>「○○店スタッフ」</b>という表示になり、'
	   . 'ひとことはそのまま残ります。ダッシュボードにも残るので、あとから戻せます。<br>'
	   . '<b>削除</b>すると、ダッシュボードからも消えます。'
	   . 'そのときは施工事例では<b>「リフォームヤマキシスタッフ」</b>と出ます（ひとことは残ります）。<br>'
	   . '<b>「下書き」は登録の途中という意味です。</b>下書きの人は、施工事例には何も出ません。'
	   . '</p></div>';
} );


/* ------------------------------------------------------------
   4-c. スタッフ一覧を、店舗ごとのまとまりにします
   （2026/10/21 ユーザー指示「ダッシュボードのスタッフ一覧が見にくい 店舗毎に塊にできないかな？」）

   ・店舗の順（本部 → 工事部 → 田鶴浜店 → …）に並んでいるとき、店舗が変わるところに
     「田鶴浜店　5人」の見出しの帯を入れます
   ・一覧の上に、店舗の名前の札をならべます。押すと、その店舗の帯まで移ります
   ・全員が1ページに入るようにします（20人ずつだと、店舗の途中でページが切れるため）
   ・「役職」の見出しで並べかえたときは、帯は出しません（店舗がまざるため）
   ------------------------------------------------------------ */
add_filter( 'edit_ymkrf_staff_per_page', function () { return 300; } );

add_action( 'admin_footer-edit.php', function () {
	global $typenow;
	if ( $typenow !== 'ymkrf_staff' ) return;
	$by = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( $_GET['orderby'] ) ) : '';
	if ( $by !== '' && $by !== 'ymkrf_sshop' ) return;
	?>
	<style>
	#the-list tr.ymkrf-sgrp td{padding:0!important;border:0!important;background:none!important}
	.ymkrf-sgrp__bar{display:flex;align-items:baseline;gap:10px;margin:18px 0 0;padding:9px 14px;
	  background:#fff4ef;border-left:5px solid #fe3301;border-radius:6px 6px 0 0;scroll-margin-top:60px}
	#the-list tr.ymkrf-sgrp:first-child .ymkrf-sgrp__bar{margin-top:0}
	.ymkrf-sgrp__name{font-size:15px;font-weight:700;color:#1d2327}
	.ymkrf-sgrp__cnt{font-size:12px;color:#8c3a1f;font-weight:700}
	/* 帯で店舗がわかるので、「所属店舗」の列はうすく */
	.wp-list-table .column-ymkrf_sshop{color:#a7aaad}

	.ymkrf-snav{display:flex;flex-wrap:wrap;gap:6px;margin:12px 0 4px}
	.ymkrf-snav a{display:inline-flex;align-items:baseline;gap:4px;padding:4px 12px;border:1px solid #dcdcde;border-radius:999px;
	  background:#fff;text-decoration:none;color:#1d2327;font-weight:600;font-size:13px}
	.ymkrf-snav a small{color:#8c8f94;font-weight:400;font-size:11px}
	.ymkrf-snav a:hover{border-color:#fe3301;color:#c92800}
	</style>
	<script>
	jQuery(function ($) {
		var $rows = $('#the-list > tr').not('.no-items');
		if (!$rows.length) return;
		var cols = $('.wp-list-table thead tr').first().children(':visible').length || 5;
		/* 兼任の人は、兼任している店舗のまとまりにも出します（2026/10/28 ユーザー「金沢田上店の欄をつくって」）。
		   その行は見るだけ（チェック・クイック編集なし）。名前を押せば、ふつうに編集できます */
		var ORDER = <?php echo wp_json_encode( array_keys( ymkrf_staff_shops() ) ); ?>;
		var NAMES = <?php echo wp_json_encode( ymkrf_staff_shops(), JSON_UNESCAPED_UNICODE ); ?>;
		var by = {}, order = [];
		function push(slug, name, $r) {
			if (!by[slug]) { by[slug] = { slug: slug, name: name, rows: [] }; order.push(slug); }
			by[slug].rows.push($r);
		}
		$rows.each(function () {
			var $s = $(this).find('.ymkrf-sshop').first();
			var slug = String($s.data('slug') || '_none'), name = String($s.data('name') || '所属なし');
			push(slug, name, $(this));
			var also = $s.data('also') || [];
			var main = name;
			also.forEach(function (a) {
				var $c = $(this).clone();
				$c.removeAttr('id').addClass('ymkrf-also');
				$c.find('.check-column').empty();
				$c.find('div.hidden[id^="inline_"]').remove();
				$c.find('.row-actions .inline, .row-actions .trash').remove();
				$c.find('.column-ymkrf_sshop').text(NAMES[a] || a);   /* その欄の店名だけ */
				push(String(a), NAMES[a] || String(a), $c);
			}, this);
		});
		var desc = /[?&]order=desc/i.test(location.search);
		var idx = function (sl) { var i = ORDER.indexOf(sl); return i < 0 ? 900 : i; };
		order.sort(function (a, b) { return desc ? idx(b) - idx(a) : idx(a) - idx(b); });
		if (order.length < 2) return;
		var $tb = $('#the-list');
		var $nav = $('<div class="ymkrf-snav" aria-label="店舗へ移る"></div>');
		order.forEach(function (sl) {
			var g = by[sl], id = 'ymkrf-sg-' + g.slug;
			var $h = $('<tr class="ymkrf-sgrp"><td colspan="' + cols + '"><div class="ymkrf-sgrp__bar" id="' + id + '">'
				+ '<span class="ymkrf-sgrp__name"></span><span class="ymkrf-sgrp__cnt">' + g.rows.length + '人</span></div></td></tr>');
			$h.find('.ymkrf-sgrp__name').text(g.name);
			$tb.append($h);
			g.rows.forEach(function ($r) { $tb.append($r); });
			$nav.append($('<a>', { href: '#' + id }).text(g.name).append($('<small>').text(g.rows.length)));
		});
		$('.wp-list-table').first().before($nav);
	});
	</script>
	<?php
} );

