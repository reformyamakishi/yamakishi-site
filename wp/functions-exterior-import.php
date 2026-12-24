<?php
/**
 * 旧サイトの「エクステリア」ページ（https://yamakishi-reform.jp/products/exterior/）の商品16件を、
 * 新しいサイトの商品に登録します。1回だけ動きます（option ymkrf_ext_import_v1）。
 * （2026/12/24 ユーザー「このページの商品を新しいサイトに登録してほしい」）
 *
 * ・下書きで入れます。中身を見て「公開」してください。
 * ・写真は旧サイトの写真をもらってきて、アイキャッチに入れます。
 * ・同じ題名の商品がすでにあれば、作りません。
 * ・終わったら、このファイルと functions.php の読み込み行は消してかまいません。
 *
 * @package ymkrf
 */

if ( ! defined( 'ABSPATH' ) ) exit;

function ymkrf_ext_import_rows() {
	$img  = '※画像はイメージです。';
	$cp   = "※数値は目安であり商品保証値ではありません。\n※標準工事費込み。\n（土間コンクリート工事は含まず。）\n※サイドパネルは別売りで取付可能。\n※画像はイメージです。";
	$tg   = "風除室としての使用はもちろん、エントランスルームとしての機能をさらに高めながら、デザイン性とプラスアルファの機能性を高めたツインガードⅢ。エントランスを美しく機能的に演出します。\n\n風の強い環境でもレールでしっかり障子を支えるレール付引戸。シンプルなデザインの障子も新たにご用意しました。";
	$box  = "\n\nーカラーバリエーションー\n鋳鉄ブラック／ステンシルバー／漆喰ホワイト／エイジングブラウン";
	return array(
		/* カーポート */
		array( 'cat' => 'carport', 'title' => 'カーポート【1台用】耐積雪100㎝', 'maker' => '', 'model' => '', 'price' => 399000,
		       'desc' => "幅3×奥行5.5×高2.3m\n4本柱\n\n耐積雪：100ｃｍ相当\n\n" . $cp, 'img' => '24puPKgLAA', 'file' => 'carport-1car-snow-100cm', 'order' => 10 ),
		array( 'cat' => 'carport', 'title' => 'カーポート【2台用】耐積雪100㎝', 'maker' => '', 'model' => '', 'price' => 498000,
		       'desc' => "幅5.5×奥行5.5×高2.3m\n4本柱\n\n耐積雪：100ｃｍ相当\n\n" . $cp, 'img' => '24p5PMQLAA', 'file' => 'carport-2car-snow-100cm', 'order' => 20 ),
		array( 'cat' => 'carport', 'title' => 'カーポート【2台用】耐積雪150㎝', 'maker' => '', 'model' => '', 'price' => 648000,
		       'desc' => "幅5.5×奥行5.5×高2.3m\n4本柱または6本柱\n\n耐積雪：150ｃｍ相当\n\n※柱はメーカーにより本数が異なりますのでお見積りの際にご確認ください。\n" . $cp, 'img' => 'BZHzg43QLAA', 'file' => 'carport-2car-snow-150cm', 'order' => 30 ),
		array( 'cat' => 'carport', 'title' => 'カーポート【3台用】耐積雪150㎝', 'maker' => '', 'model' => '', 'price' => 998000,
		       'desc' => "幅8.5×奥行5.5×高2.3m\n9本柱\n\n耐積雪：150ｃｍ相当\n\n" . $cp . "\n※メーカーについてはお見積りの際にお尋ねください。", 'img' => '7_WvpCgLAA', 'file' => 'carport-3car-snow-150cm', 'order' => 40 ),
		/* サンルーム・テラス */
		array( 'cat' => 'exterior', 'title' => 'サニージュＦ型', 'maker' => 'lixil', 'model' => '3000タイプ', 'price' => 495000,
		       'desc' => "積雪100cm 間口:1.5間 奥行4尺\n正面：テラス4枚戸\n側面：高窓2枚 物干し付\n屋根材:ポリカーボネイト\n※別途料金で網戸設置可能。", 'img' => 'C1PaiAAAA', 'file' => 'lixil-sunnyge-f-sunroom-3000', 'order' => 10 ),
		array( 'cat' => 'exterior', 'title' => '風除室 ツインガードⅢ I型', 'maker' => 'lixil', 'model' => '', 'price' => 187000,
		       'desc' => $tg . "\n\n納まり：I型\n開口部設定：引き戸\nサイズ：巾1800×高2400\n\n※標準工事費込み\n※写真はイメージになります", 'img' => '24_tzKwLAA', 'file' => 'lixil-twinguard3-windbreak-room-i', 'order' => 20 ),
		array( 'cat' => 'exterior', 'title' => '風除室 ツインガードⅢ L型', 'maker' => 'lixil', 'model' => '', 'price' => 297000,
		       'desc' => $tg . "\n\n納まり：L型\n開口部設定：引き戸\nサイズ：巾1800×側面1200×高2400\n\n※標準工事費込み\n※写真はイメージになります", 'img' => '24_27kgLAA', 'file' => 'lixil-twinguard3-windbreak-room-l', 'order' => 30 ),
		/* 宅配ボックス */
		array( 'cat' => 'exterior', 'title' => '宅配BOX コンパクトタイプ', 'maker' => 'panasonic', 'model' => 'CTNR4040RWS', 'price' => 64300,
		       'desc' => "【戸建住宅用宅配ボックス COMBO（コンボ）】\nコンパクトタイプ（FF右開き）\n本体サイズ（単位：mm）／ 幅：390 奥行き：150 高さ：450\n受取りできる最大サイズ（単位：mm）／ 幅：340 奥行き：80 高さ：360\n受取りできる重さ／5kgまで\n\n取付費別途：13,200円～" . $box . "\n\nコンパクトなので、壁掛け（門扉・住宅壁などに）最適です。", 'img' => '24xY_8wLAA', 'file' => 'panasonic-combo-delivery-box-ctnr4040rws', 'order' => 40 ),
		array( 'cat' => 'exterior', 'title' => '宅配BOX ミドルタイプ', 'maker' => 'panasonic', 'model' => 'CTNR4020RMA', 'price' => 83500,
		       'desc' => "【戸建住宅用宅配ボックス COMBO（コンボ）】\nミドルタイプ（FF右開き）\n本体サイズ（単位：mm）／ 幅：390 奥行き：450 高さ：590\n受取りできる最大サイズ（単位：mm）／ 幅：340 奥行き：350 高さ：500\n受取りできる重さ／20kgまで" . $box . "\n\n取付費別途22,000円～\n\nミドルタイプですので、据え置き設置・ポール取付がおすすめです。", 'img' => '24x3SUgLAA', 'file' => 'panasonic-combo-delivery-box-ctnr4020rma', 'order' => 50 ),
		/* 物置 */
		array( 'cat' => 'storage', 'title' => '物置／収納庫', 'maker' => '', 'model' => '', 'price' => 0,
		       'desc' => "メーカー：イナバ・ヨド・タクボ\n\n組立費別途必要\n価格は全商品、定価の30%OFF!!", 'img' => 'CxQb1wAAA', 'file' => 'storage-shed-inaba-yodo-takubo', 'order' => 10 ),
		/* ガス衣類乾燥機（旧サイトでは物置の欄。新しいサイトでは「その他」） */
		array( 'cat' => 'other', 'title' => 'ガス衣類乾燥機 乾太くん', 'maker' => 'rinnai', 'model' => 'RDT-54S-SV', 'price' => 158000,
		       'desc' => "ガスで衣類を乾燥するのでふわふわに仕上がります。\n※新規にガスをお取り付けの際には別途工事費がかかります。\n※お家の形状により、ガスを排出する際の工事が必要な場合があります。", 'img' => 'BZHzwgegLAA', 'file' => 'rinnai-kantakun-gas-dryer-rdt-54s-sv', 'order' => 10 ),
		/* 玄関ドア */
		array( 'cat' => 'door', 'title' => 'リシェントⅢドア 片開き', 'maker' => 'lixil', 'model' => 'C12N', 'price' => 275000,
		       'desc' => "アルミ色使用 ランマなし\n幅714～977㎜ 高さ1738～2438㎜で対応\n\nその他各種取り揃えておりますので、\n詳しくはお問い合わせください。", 'img' => 'CxQbogAAA', 'file' => 'lixil-richent3-entrance-door-c12n', 'order' => 10 ),
		array( 'cat' => 'door', 'title' => 'リシェントⅢ 玄関引き戸', 'maker' => 'lixil', 'model' => '60型', 'price' => 385000,
		       'desc' => "アルミ色 ランマなし\nシングルガラス\n幅1195～1692㎜ 高さ1584～2300㎜で対応\n\nその他各種取り揃えておりますので、\n詳しくはお問い合わせください。", 'img' => 'CxQbpwAAA', 'file' => 'lixil-richent3-entrance-sliding-door-60', 'order' => 20 ),
		array( 'cat' => 'door', 'title' => '採風のできるリフォームドア', 'maker' => 'lixil', 'model' => 'G82型採風タイプ', 'price' => 495000,
		       'desc' => "断熱仕様（K4)\n※見本は親子ドアです。\n※表示の価格は片開きのものになります。\n※オプション：タッチキーは70,000円（税別）で承ります。", 'img' => 'CxQcVgAAA', 'file' => 'lixil-ventilation-reform-door-g82', 'order' => 30 ),
		/* オイルタンク */
		array( 'cat' => 'oiltank', 'title' => 'オイルタンク 標準90型', 'maker' => '', 'model' => '', 'price' => 36300,
		       'desc' => "※容量：90L\n※標準工事費込み（撤去・処分・設置工事）", 'img' => 'CxQbwAAAA', 'file' => 'oil-tank-standard-90l', 'order' => 10 ),
		array( 'cat' => 'oiltank', 'title' => 'オイルタンク 壁ピタ200型', 'maker' => '', 'model' => '', 'price' => 82060,
		       'desc' => "※容量：200L\n※標準工事費込み（撤去・処分・設置工事）", 'img' => 'CxQbwwAAA', 'file' => 'oil-tank-wall-200l', 'order' => 20 ),
	);
}

/** メーカーの分類（スラッグか名前でさがします） */
function ymkrf_ext_import_maker( $key ) {
	if ( $key === '' ) return 0;
	$t = get_term_by( 'slug', $key, 'ymkrf_maker' );
	if ( $t ) return (int) $t->term_id;
	$names = array( 'lixil' => 'LIXIL', 'panasonic' => 'Panasonic', 'rinnai' => 'Rinnai' );
	foreach ( get_terms( array( 'taxonomy' => 'ymkrf_maker', 'hide_empty' => false ) ) as $t ) {
		$n = mb_strtolower( $t->name . ' ' . $t->slug );
		if ( mb_strpos( $n, mb_strtolower( isset( $names[ $key ] ) ? $names[ $key ] : $key ) ) !== false ) return (int) $t->term_id;
		if ( $key === 'panasonic' && mb_strpos( $t->name, 'パナソニック' ) !== false ) return (int) $t->term_id;
		if ( $key === 'rinnai' && mb_strpos( $t->name, 'リンナイ' ) !== false ) return (int) $t->term_id;
	}
	return 0;
}

/** 旧サイトの写真をもらってきて、メディアに入れます */
function ymkrf_ext_import_photo( $uid, $file, $post_id, $alt ) {
	$found = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids',
		'meta_query' => array( array( 'key' => '_ymkrf_imp_key', 'value' => $uid ) ) ) );
	if ( $found ) return (int) $found[0];

	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';

	$tmp = download_url( 'https://yamakishi-reform.jp/uploads/raw/' . rawurlencode( $uid ), 60 );
	if ( is_wp_error( $tmp ) ) return 0;
	$mime = function_exists( 'mime_content_type' ) ? (string) @mime_content_type( $tmp ) : '';
	$ext  = ( strpos( $mime, 'png' ) !== false ) ? '.png' : ( ( strpos( $mime, 'webp' ) !== false ) ? '.webp' : '.jpg' );
	$id = media_handle_sideload( array( 'name' => $file . $ext, 'tmp_name' => $tmp ), $post_id, $alt );
	if ( is_wp_error( $id ) ) { if ( file_exists( $tmp ) ) @unlink( $tmp ); return 0; }
	update_post_meta( $id, '_ymkrf_imp_key', $uid );
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	return (int) $id;
}

add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_ext_import_v1' ) ) return;
	if ( ! current_user_can( 'manage_options' ) ) return;
	if ( get_transient( 'ymkrf_ext_import_lock' ) ) return;
	set_transient( 'ymkrf_ext_import_lock', 1, 300 );
	@set_time_limit( 300 );

	$made = array(); $skip = array(); $nophoto = array();
	foreach ( ymkrf_ext_import_rows() as $r ) {
		$term = get_term_by( 'slug', $r['cat'], 'ymkrf_product_cat' );
		if ( ! $term ) { $skip[] = $r['title'] . '（分類なし）'; continue; }

		$dup = get_posts( array( 'post_type' => 'ymkrf_product', 'post_status' => 'any', 'title' => $r['title'],
			'posts_per_page' => 1, 'fields' => 'ids' ) );
		if ( $dup ) { $skip[] = $r['title'] . '（すでにあります）'; continue; }

		$id = wp_insert_post( array(
			'post_type'   => 'ymkrf_product',
			'post_title'  => $r['title'],
			'post_status' => 'draft',
			'menu_order'  => (int) $r['order'],
		) );
		if ( is_wp_error( $id ) || ! $id ) { $skip[] = $r['title'] . '（作れませんでした）'; continue; }

		wp_set_object_terms( $id, array( (int) $term->term_id ), 'ymkrf_product_cat' );
		$mk = ymkrf_ext_import_maker( $r['maker'] );
		if ( $mk ) wp_set_object_terms( $id, array( $mk ), 'ymkrf_maker' );

		update_post_meta( $id, '_ymkrf_name', $r['title'] );
		if ( $r['model'] !== '' ) update_post_meta( $id, '_ymkrf_model', $r['model'] );
		update_post_meta( $id, '_ymkrf_desc', $r['desc'] );
		/* 込み価格は「商品代」に入れます（込み価格＝標準工事費＋商品代 の決まり） */
		update_post_meta( $id, '_ymkrf_work', '' );
		update_post_meta( $id, '_ymkrf_item', $r['price'] ? (int) $r['price'] : '' );
		update_post_meta( $id, '_ymkrf_total', $r['price'] ? (int) $r['price'] : '' );
		update_post_meta( $id, '_ymkrf_order', (int) $r['order'] );
		update_post_meta( $id, '_ymkrf_caution', '※写真はイメージです。' );
		update_post_meta( $id, '_ymkrf_from_old', 'https://yamakishi-reform.jp/products/exterior/' );

		$att = ymkrf_ext_import_photo( $r['img'], $r['file'], $id, $r['title'] );
		if ( $att ) set_post_thumbnail( $id, $att ); else $nophoto[] = $r['title'];

		$made[] = $id;
	}

	update_option( 'ymkrf_ext_import_v1', array( 'made' => $made, 'skip' => $skip, 'nophoto' => $nophoto, 'at' => current_time( 'mysql' ) ), false );
	delete_transient( 'ymkrf_ext_import_lock' );
}, 30 );

add_action( 'admin_notices', function () {
	$r = get_option( 'ymkrf_ext_import_v1' );
	if ( ! is_array( $r ) || get_option( 'ymkrf_ext_import_seen' ) ) return;
	update_option( 'ymkrf_ext_import_seen', 1, false );
	echo '<div class="notice notice-success is-dismissible"><p>旧サイトのエクステリアの商品を <b>' . count( $r['made'] ) . '件</b> 下書きで登録しました。'
	   . ( $r['skip'] ? '<br>作らなかったもの：' . esc_html( implode( '、', $r['skip'] ) ) : '' )
	   . ( $r['nophoto'] ? '<br>写真が入らなかったもの：' . esc_html( implode( '、', $r['nophoto'] ) ) : '' )
	   . '</p></div>';
} );

/* 1回だけ（2026/12/24）：取り込んだ16件のURLを、番号（item-21249 など）から中身がわかる英字に。
   （ユーザー「カーポートのURLもっとSEO的に強いやつない？」→「台数＋耐積雪」「ほかの商品もいっしょに直す」）
   分類のURL（/products/carport/ など）は前につくので、ここは商品の部分だけです。 */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_ext_slug_v1' ) || ! current_user_can( 'manage_options' ) ) return;
	if ( ! get_option( 'ymkrf_ext_import_v1' ) ) return;   /* 取り込みが先 */
	$map = array(
		'カーポート【1台用】耐積雪100㎝' => '1car-snow-100cm',
		'カーポート【2台用】耐積雪100㎝' => '2car-snow-100cm',
		'カーポート【2台用】耐積雪150㎝' => '2car-snow-150cm',
		'カーポート【3台用】耐積雪150㎝' => '3car-snow-150cm',
		'サニージュＦ型'                 => 'lixil-sunnyge-f',
		'風除室 ツインガードⅢ I型'       => 'lixil-twinguard3-i',
		'風除室 ツインガードⅢ L型'       => 'lixil-twinguard3-l',
		'宅配BOX コンパクトタイプ'       => 'panasonic-combo-compact-ctnr4040rws',
		'宅配BOX ミドルタイプ'           => 'panasonic-combo-middle-ctnr4020rma',
		'物置／収納庫'                   => 'inaba-yodo-takubo',
		'ガス衣類乾燥機 乾太くん'         => 'rinnai-kantakun-rdt-54s-sv',
		'リシェントⅢドア 片開き'          => 'lixil-richent3-door-c12n',
		'リシェントⅢ 玄関引き戸'          => 'lixil-richent3-sliding-door',
		'採風のできるリフォームドア'       => 'lixil-saifu-door-g82',
		'オイルタンク 標準90型'           => 'standard-90l',
		'オイルタンク 壁ピタ200型'        => 'wall-200l',
	);
	$log = array();
	foreach ( $map as $title => $slug ) {
		$ids = get_posts( array( 'post_type' => 'ymkrf_product', 'post_status' => 'any', 'title' => $title,
			'posts_per_page' => 1, 'fields' => 'ids', 'meta_query' => array( array( 'key' => '_ymkrf_from_old', 'compare' => 'EXISTS' ) ) ) );
		if ( ! $ids ) { $log[] = $title . '：見つかりません'; continue; }
		$id = (int) $ids[0];
		$p  = get_post( $id );
		update_post_meta( $id, '_ymkrf_slug_auto', '0' );   /* 手で決めたURLとして、以後は自動でさわらない */
		delete_post_meta( $id, '_ymkrf_slug_check' );
		$old = $p->post_name;
		if ( $old === $slug ) continue;
		wp_update_post( array( 'ID' => $id, 'post_name' => wp_unique_post_slug( $slug, $id, 'publish', 'ymkrf_product', 0 ) ) );
		$log[] = $id . ' ' . $old . ' → ' . get_post_field( 'post_name', $id );
	}
	update_option( 'ymkrf_ext_slug_v1', array( 'at' => current_time( 'mysql' ), 'log' => $log ), false );
}, 40 );

/* 1回だけ（2026/12/24）：宅配BOX 2件を「エクステリア」から「その他」へ（ユーザー「宅配ボックスはその他にして」） */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_ext_box_other_v1' ) || ! current_user_can( 'manage_options' ) ) return;
	if ( ! get_option( 'ymkrf_ext_import_v1' ) ) return;
	$other = get_term_by( 'slug', 'other', 'ymkrf_product_cat' );
	if ( ! $other ) return;
	$done = array();
	foreach ( array( '宅配BOX コンパクトタイプ', '宅配BOX ミドルタイプ' ) as $title ) {
		$ids = get_posts( array( 'post_type' => 'ymkrf_product', 'post_status' => 'any', 'title' => $title,
			'posts_per_page' => 1, 'fields' => 'ids' ) );
		if ( ! $ids ) continue;
		wp_set_object_terms( (int) $ids[0], array( (int) $other->term_id ), 'ymkrf_product_cat' );
		$done[] = (int) $ids[0];
	}
	update_option( 'ymkrf_ext_box_other_v1', $done, false );
}, 41 );


/* 1回だけ（2026/12/24）：物置／収納庫は「定価の30％OFF」で出します（旧サイトと同じ） */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_ext_storage_off_v1' ) || ! current_user_can( 'manage_options' ) ) return;
	if ( ! get_option( 'ymkrf_ext_import_v1' ) ) return;
	$ids = get_posts( array( 'post_type' => 'ymkrf_product', 'post_status' => 'any', 'title' => '物置／収納庫',
		'posts_per_page' => 1, 'fields' => 'ids' ) );
	if ( $ids && get_post_meta( $ids[0], '_ymkrf_pricetype', true ) === '' ) {
		update_post_meta( $ids[0], '_ymkrf_pricetype', '％OFF' );
		update_post_meta( $ids[0], '_ymkrf_offrate', '30' );
	}
	update_option( 'ymkrf_ext_storage_off_v1', $ids ? (int) $ids[0] : 0, false );
}, 42 );

/* 1回だけ（2026/12/24）：物置を、メーカーごとの3つの商品に分けます（ユーザー「URLをメーカーごとにして。イナバとヨドとタクボそれぞれ」）
     /products/storage/inaba/ … イナバ物置（いまの「物置／収納庫」をこれにします）
     /products/storage/yodo/  … ヨド物置（新しく作ります。中身はイナバと同じ）
     /products/storage/takubo/ … タクボ物置（同じ）
   写真は今の1枚を3つとも使います。メーカーの写真に差しかえる場合は、アイキャッチを変えてください。 */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_ext_storage_split_v1' ) || ! current_user_can( 'manage_options' ) ) return;
	if ( ! get_option( 'ymkrf_ext_import_v1' ) ) return;
	$src = get_posts( array( 'post_type' => 'ymkrf_product', 'post_status' => 'any', 'title' => '物置／収納庫',
		'posts_per_page' => 1, 'fields' => 'ids' ) );
	if ( ! $src ) { update_option( 'ymkrf_ext_storage_split_v1', 'nosrc', false ); return; }
	$src  = (int) $src[0];
	$sp   = get_post( $src );
	$term = get_term_by( 'slug', 'storage', 'ymkrf_product_cat' );
	$makers = array(
		'inaba'  => array( 'イナバ', 'イナバ物置', 10 ),
		'yodo'   => array( 'ヨド',   'ヨド物置',   20 ),
		'takubo' => array( 'タクボ', 'タクボ物置', 30 ),
	);
	$keys = array( '_ymkrf_model', '_ymkrf_work', '_ymkrf_item', '_ymkrf_total', '_ymkrf_caution', '_ymkrf_pricetype', '_ymkrf_offrate', '_ymkrf_days', '_ymkrf_pt1', '_ymkrf_pt2', '_ymkrf_pt3' );
	$thumb = (int) get_post_thumbnail_id( $src );
	$log = array();
	foreach ( $makers as $slug => $m ) {
		list( $mname, $title, $order ) = $m;
		/* メーカーの分類（なければ作ります） */
		$mt = get_term_by( 'slug', $slug, 'ymkrf_maker' );
		if ( ! $mt ) { $r = wp_insert_term( $mname, 'ymkrf_maker', array( 'slug' => $slug ) ); $mid = is_wp_error( $r ) ? 0 : (int) $r['term_id']; }
		else $mid = (int) $mt->term_id;

		if ( $slug === 'inaba' ) {
			$id = $src;   /* いまの商品をイナバにします */
			wp_update_post( array( 'ID' => $id, 'post_title' => $title, 'menu_order' => $order ) );
		} else {
			$dup = get_posts( array( 'post_type' => 'ymkrf_product', 'post_status' => 'any', 'title' => $title, 'posts_per_page' => 1, 'fields' => 'ids' ) );
			if ( $dup ) { $id = (int) $dup[0]; }
			else {
				$id = wp_insert_post( array( 'post_type' => 'ymkrf_product', 'post_title' => $title, 'post_status' => $sp->post_status, 'menu_order' => $order ) );
				if ( is_wp_error( $id ) || ! $id ) continue;
				foreach ( $keys as $k ) {
					$v = get_post_meta( $src, $k, true );
					if ( $v !== '' ) update_post_meta( $id, $k, $v );
				}
				if ( $term ) wp_set_object_terms( $id, array( (int) $term->term_id ), 'ymkrf_product_cat' );
				if ( $thumb ) set_post_thumbnail( $id, $thumb );
				update_post_meta( $id, '_ymkrf_from_old', 'https://yamakishi-reform.jp/products/exterior/' );
			}
		}
		if ( $mid ) wp_set_object_terms( $id, array( $mid ), 'ymkrf_maker' );
		update_post_meta( $id, '_ymkrf_name', $title );
		update_post_meta( $id, '_ymkrf_order', $order );
		update_post_meta( $id, '_ymkrf_desc', $mname . "の物置・収納庫\n\n組立費別途必要\n価格は全商品、メーカー定価の30%OFF!!" );
		update_post_meta( $id, '_ymkrf_slug_auto', '0' );
		$now = get_post_field( 'post_name', $id );
		if ( $now !== $slug ) wp_update_post( array( 'ID' => $id, 'post_name' => wp_unique_post_slug( $slug, $id, 'publish', 'ymkrf_product', 0 ) ) );
		$log[] = $id . ' ' . $title . ' → ' . get_post_field( 'post_name', $id );
	}
	update_option( 'ymkrf_ext_storage_split_v1', $log, false );
}, 43 );
