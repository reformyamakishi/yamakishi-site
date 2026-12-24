<?php
/**
 * functions-works.php ─ 施工事例
 * 置き場所： wp-content/themes/ymkrf/inc/functions-works.php
 *
 *  1.   入力欄（施工データ）
 *  2.   URL（/works/kitchen/2604-0180/）
 *  3.   表示に使う関数
 *  4.   管理画面の一覧
 *
 * ── 名前について ──────────────────────────────
 * 投稿タイプ … ymkrf_works
 * 分類 ……… ymkrf_works_cat（部位）／ymkrf_works_area（エリア）
 * 入力欄 …… _ymkrf_price 工事費／_ymkrf_period 工期／_ymkrf_done 完工時期
 *             _ymkrf_shop 担当店舗／_ymkrf_products 使った商品
 *             _ymkrf_before_img Before写真／_ymkrf_case_no 案件番号
 * ─────────────────────────────────────────
 */
if ( ! defined( 'ABSPATH' ) ) exit;


/* ============================================================
   1. 入力欄（施工データ）
   ============================================================ */

/** 部位（ymkrf_works_cat）→ URLに使う英字 */
function ymkrf_works_cat_slug( $post_id ) {
	$ts = get_the_terms( $post_id, 'ymkrf_works_cat' );
	if ( ! $ts || is_wp_error( $ts ) ) return 'other';

	/* いくつも選べるので、決めた順（キッチン → お風呂 → …）でいちばん上のものを使います */
	$order = array_keys( ymkrf_works_parts_master() );
	$best  = null;
	$rank  = 9999;
	foreach ( $ts as $t ) {
		$i = array_search( $t->slug, $order, true );
		if ( $i === false ) $i = 900;
		if ( $i < $rank ) { $rank = $i; $best = $t; }
	}
	return ( $best && $best->slug ) ? $best->slug : 'other';
}

/** この施工事例で使った商品（投稿ID の配列） */
function ymkrf_works_products( $post_id ) {
	$v = (string) get_post_meta( $post_id, '_ymkrf_products', true );
	$ids = array_filter( array_map( 'intval', explode( ',', $v ) ) );
	$out = array();
	foreach ( $ids as $id ) {
		$p = get_post( $id );
		if ( $p && $p->post_type === 'ymkrf_product' && $p->post_status === 'publish' ) $out[] = $p;
	}
	return $out;
}

/** この工事の営業担当（スタッフの投稿ID）。いなければ0 */
function ymkrf_works_staff_id( $post_id ) {
	$id = (int) get_post_meta( $post_id, '_ymkrf_staff', true );
	if ( ! $id ) return 0;
	$p = get_post( $id );
	return ( $p && $p->post_type === 'ymkrf_staff' && $p->post_status === 'publish' ) ? $id : 0;
}

/** 「金沢野々市店　山岸 太郎」のように、店舗と名前をつなげたもの */
function ymkrf_works_staff_label( $post_id, $with_shop = true ) {
	$sid = ymkrf_works_staff_id( $post_id );
	if ( ! $sid ) return '';

	$name = trim( (string) get_the_title( $sid ) );
	if ( $name === '' ) return '';

	if ( ! $with_shop ) return $name;

	$shop = function_exists( 'ymkrf_staff_shop_name' ) ? ymkrf_staff_shop_name( $sid ) : '';
	if ( $shop === '' ) $shop = ymkrf_works_shop_name( $post_id );

	return trim( $shop . ( $shop !== '' ? '　' : '' ) . $name );
}

/** 担当店舗の名前 */
function ymkrf_works_shop_name( $post_id ) {
	$slug = trim( (string) get_post_meta( $post_id, '_ymkrf_shop', true ) );
	if ( $slug === '' ) return '';
	$t = get_term_by( 'slug', $slug, 'ymkrf_shop' );
	return ( $t && ! is_wp_error( $t ) ) ? $t->name : '';
}

/* 施工事例は、営業の方が写真と金額を入れるだけの画面です。
   ブロックエディターだと「施工データ」が画面下の引き出しに入ってしまい
   気づきにくいので、昔ながらの編集画面にします。 */
add_filter( 'use_block_editor_for_post_type', function ( $use, $type ) {
	return ( $type === 'ymkrf_works' ) ? false : $use;
}, 10, 2 );

/* ------------------------------------------------------------
   1-a. リフォームした箇所（ymkrf_works_cat）の項目
        商品カテゴリと同じ英字にそろえてあります。
        ページがまだ無いものも、さきに用意しておきます。
   ------------------------------------------------------------ */
function ymkrf_works_parts_master() {
	/* 英字 => array( 画面に出す名前, 題名に使う言い方 )
	   トップページの「リフォームメニュー」と、名前も順番もそろえてあります。 */
	return array(
		'kitchen'    => array( 'キッチン',            'キッチンリフォーム事例' ),
		'bathroom'   => array( 'お風呂',              'お風呂リフォーム事例' ),
		'toilet'     => array( 'トイレ',              'トイレリフォーム事例' ),
		'lavatory'   => array( '洗面化粧台',          '洗面化粧台リフォーム事例' ),
		'boiler'     => array( '給湯器',              '給湯器交換の事例' ),
		'oiltank'    => array( 'オイルタンク',        'オイルタンク工事の事例' ),
		'ecocute'    => array( 'エコキュート',        'エコキュート交換の事例' ),
		/* 商品カテゴリと同じ英字（cooktop）にそろえました。
		   そろえると、商品と施工事例が自動でつながります
		   （2026/09/24 ユーザー指示「cooktopに統一してほしい」） */
		'cooktop'    => array( 'IH・ガスコンロ',       'IH・ガスコンロ交換の事例' ),
		/* もとは「レンジフード」でしたが、言い方を「換気扇」にそろえました
		   （2026/09/08 ユーザー指示） */
		'ventilation'=> array( '換気扇・レンジフード','換気扇・レンジフード交換の事例' ),
		'interior'   => array( 'クロス・床',          'クロス・床リフォーム事例' ),
		'renovation' => array( '内装・改装',          '内装・改装の事例' ),
		'window'     => array( '窓・断熱',            '窓・断熱リフォーム事例' ),
		'door'       => array( 'ドア',                'ドア交換の事例' ),
		/* ベランダ・サンルーム・風除室・テラスは、同じ仲間なので
		   「エクステリア」にまとめました（2026/09/08 ユーザー指示） */
		'exterior'   => array( 'エクステリア',        'エクステリア工事の事例' ),
		'carport'    => array( 'カーポート',          'カーポート設置の事例' ),
		'storage'    => array( '物置',                '物置設置の事例' ),
		'fence'      => array( 'フェンス・門まわり',  'フェンス工事の事例' ),
		'outer-wall' => array( '外壁・屋根',          '外壁・屋根リフォーム事例' ),
		'repair'     => array( '修理・小工事',        '修理・小工事の事例' ),
		'demolition' => array( '解体',                '解体工事の事例' ),
		'other'      => array( 'その他',              'リフォーム事例' ),
	);
}

/** 英字 => 名前 だけの一覧 */
function ymkrf_works_parts_names() {
	$out = array();
	foreach ( ymkrf_works_parts_master() as $slug => $v ) $out[ $slug ] = $v[0];
	return $out;
}

/** 名前 => 題名に使う言い方 */
function ymkrf_works_part_title_word( $name ) {
	foreach ( ymkrf_works_parts_master() as $v ) {
		if ( $v[0] === $name ) return $v[1];
	}
	return $name . 'リフォーム事例';
}

/* 足りない項目を作り、名前が変わったものは付けかえます
   （数字を上げると、もう一度だけ走ります） */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_works_cat_ver' ) === '10' ) return;
	if ( ! taxonomy_exists( 'ymkrf_works_cat' ) ) return;

	foreach ( ymkrf_works_parts_names() as $slug => $name ) {
		$t = get_term_by( 'slug', $slug, 'ymkrf_works_cat' );
		if ( ! $t || is_wp_error( $t ) ) {
			wp_insert_term( $name, 'ymkrf_works_cat', array( 'slug' => $slug ) );
		} elseif ( $t->name !== $name ) {
			wp_update_term( $t->term_id, 'ymkrf_works_cat', array( 'name' => $name ) );
		}
	}

	/* ベランダ・サンルーム／風除室／テラス は「エクステリア」にまとめました。
	   すでに付いている事例を、こちらへ移してから片づけます。（2026/09/08） */
	$to = get_term_by( 'slug', 'exterior', 'ymkrf_works_cat' );
	if ( $to && ! is_wp_error( $to ) ) {
		foreach ( array( 'veranda', 'windbreak', 'terrace' ) as $slug ) {
			$from = get_term_by( 'slug', $slug, 'ymkrf_works_cat' );
			if ( ! $from || is_wp_error( $from ) ) continue;

			$ids = get_posts( array(
				'post_type'      => 'ymkrf_works',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'tax_query'      => array( array(
					'taxonomy' => 'ymkrf_works_cat',
					'field'    => 'term_id',
					'terms'    => $from->term_id,
				) ),
			) );
			foreach ( $ids as $pid ) {
				wp_set_object_terms( $pid, (int) $to->term_id, 'ymkrf_works_cat', true );
				wp_remove_object_terms( $pid, (int) $from->term_id, 'ymkrf_works_cat' );
			}
			wp_delete_term( $from->term_id, 'ymkrf_works_cat' );
		}
	}

	/* リフォームメニューに無い項目は、使われていなければ片づけます */
	$all = get_terms( array( 'taxonomy' => 'ymkrf_works_cat', 'hide_empty' => false ) );
	if ( ! is_wp_error( $all ) ) {
		$keep = array_keys( ymkrf_works_parts_names() );
		foreach ( $all as $t ) {
			if ( ! in_array( $t->slug, $keep, true ) && (int) $t->count === 0 ) {
				wp_delete_term( $t->term_id, 'ymkrf_works_cat' );
			}
		}
	}

	update_option( 'ymkrf_works_cat_ver', '10' );
} );

/** 箇所の項目を、決めた順に並べて返します */
function ymkrf_works_part_terms() {
	$ts = get_terms( array( 'taxonomy' => 'ymkrf_works_cat', 'hide_empty' => false ) );
	if ( is_wp_error( $ts ) || ! $ts ) return array();
	$order = array_keys( ymkrf_works_parts_master() );
	usort( $ts, function ( $a, $b ) use ( $order ) {
		$ia = array_search( $a->slug, $order, true ); if ( $ia === false ) $ia = 900;
		$ib = array_search( $b->slug, $order, true ); if ( $ib === false ) $ib = 900;
		if ( $ia === $ib ) return strcmp( $a->name, $b->name );
		return ( $ia < $ib ) ? -1 : 1;
	} );
	return $ts;
}

/* ------------------------------------------------------------
   1-b. 使った商品のチェック欄を、まとまりに分けます
        キッチン → お風呂 → トイレ → 手洗い付きカウンタートイレ
        → 洗面化粧台 → … の順に出します。
        商品がまだ1つも無いまとまりも、見出しだけ出しておきます。
   ------------------------------------------------------------ */
function ymkrf_works_prod_groups_master() {
	/* トップページの「リフォームメニュー」と、名前も順番もそろえてあります。
	   （2026/09/08 ユーザー指示「すべてこのサイト内、リフォームメニューに
	     合わせてほしい」）
	   「手洗い付きカウンタートイレ」だけは、トイレの中の分けかたです。 */
	return array(
		'kitchen'        => 'キッチン',
		'bathroom'       => 'お風呂',
		'toilet'         => 'トイレ',
		'toilet-counter' => '手洗い付きカウンタートイレ',
		'lavatory'       => '洗面化粧台',
		'boiler'         => '給湯器',
		'oiltank'        => 'オイルタンク',
		'ecocute'        => 'エコキュート',
		'cooktop'        => 'IH・ガスコンロ',
		'ventilation'    => '換気扇・レンジフード',
		'interior'       => 'クロス・床',
		'renovation'     => '内装・改装',
		'window'         => '窓・断熱',
		'door'           => 'ドア',
		'exterior'       => 'エクステリア',
		'carport'        => 'カーポート',
		'storage'        => '物置',
		'fence'          => 'フェンス・門まわり',
		/* 外壁・屋根／修理・小工事／解体 は、使った商品としてはえらびません
		   （2026/09/21 ユーザー指示「使った商品の外壁塗装、修理小工事、解体は削除して」）。
		   工事の種類のほうでえらんでください。 */
		'other'          => 'その他',
	);
}

/* ------------------------------------------------------------
   1-c. 品番をえらばないまとまり

   給湯器・エコキュート・外壁・屋根・窓・玄関ドア・内装・改装は、
   品番が年ごとに変わったり、そもそも品番で選ぶものではありません。
   施工事例では「これを使いました」だけをえらび、
   お客様のページでは、その一覧ページへのリンクを出します。
   （2026/09/08 ユーザー指示「エコキュートと給湯器、品番不要！
     エコキュートのみ選択、給湯器のみ、選択！」
     「外壁・屋根、窓、ドア、内装改装もね」）
   ------------------------------------------------------------ */
function ymkrf_works_catlink_groups() {
	/* 商品ページをえらぶのは、キッチン・お風呂・トイレ・洗面化粧台だけ。
	   のこりは「この工事に入っています」のチェック1つです。 */
	$pick = array( 'kitchen', 'bathroom', 'toilet', 'toilet-counter', 'lavatory', 'other' );
	$out  = array();
	foreach ( array_keys( ymkrf_works_prod_groups_master() ) as $g ) {
		if ( ! in_array( $g, $pick, true ) ) $out[] = $g;
	}
	return $out;
}

/**
 * 「この工事に◯◯が入っています」のカードの行き先。
 *
 * チェックを入れたものは、どれも<b>商品ページ</b>へお送りします。
 * その箇所の商品ページがまだ無いときは、商品・価格のトップに着きます。
 * 商品ページができたら、自動でそちらへ切りかわります。
 * （2026/09/08 ユーザー指示「チェック入れた項目は全て商品ページをみる にして」）
 */
function ymkrf_works_catlink_link( $slug ) {
	return array(
		'url'   => function_exists( 'ymkrf_cat_url' ) ? ymkrf_cat_url( $slug ) : home_url( '/' ),
		'label' => '商品ページを見る',
	);
}

/** この施工事例でえらばれている、一覧ページへのリンク（英字の配列） */
function ymkrf_works_catlinks( $post_id ) {
	$v   = (string) get_post_meta( $post_id, '_ymkrf_catlink', true );
	$out = array();
	foreach ( explode( ',', $v ) as $g ) {
		$g = trim( $g );
		if ( $g !== '' && in_array( $g, ymkrf_works_catlink_groups(), true ) ) $out[] = $g;
	}
	return $out;
}

/** 商品を、上のまとまりごとに振り分けて返します */
function ymkrf_works_prod_groups() {

	$groups = array();
	foreach ( ymkrf_works_prod_groups_master() as $k => $label ) {
		$groups[ $k ] = array( 'label' => $label, 'items' => array() );
	}

	/* 商品ページと同じ並び順（グレード順 → 込み価格の安い順）で取ります */
	$q = new WP_Query( array(
		'post_type'      => 'ymkrf_product',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'no_found_rows'  => true,
		'ymkrf_sort'     => 'price',
	) );
	$prods = $q->posts;
	wp_reset_postdata();

	foreach ( (array) $prods as $pr ) {

		$slugs = wp_get_object_terms( $pr->ID, 'ymkrf_product_cat', array( 'fields' => 'slugs' ) );
		if ( is_wp_error( $slugs ) ) $slugs = array();

		/* 水まわり4点セットのプランは、使った商品にはならべません
		   （2026/09/21 ユーザー指示「その他の お財布に優しいプラン…
		     主婦が憧れるプレミアムプラン 削除して」）。
		   キッチン・お風呂・トイレ・洗面化粧台を、それぞれえらんでください。 */
		if ( in_array( 'pack4', (array) $slugs, true ) ) continue;

		$key = 'other';
		foreach ( array_keys( ymkrf_works_prod_groups_master() ) as $k ) {
			if ( in_array( $k, (array) $slugs, true ) ) { $key = $k; break; }
		}

		/* トイレのうち、手洗いカウンターが付いているものは分けます */
		if ( $key === 'toilet'
		  && preg_match( '/手洗い?\s*カウンター/u', (string) $pr->post_title ) ) {
			$key = 'toilet-counter';
		}

		$groups[ $key ]['items'][] = $pr;
	}

	return $groups;
}

/* ------------------------------------------------------------
   1-b2. 施工エリア（市町）のえらびかた
         （2026/09/23 ユーザー指示
           「施工エリアを全エリアから選択できるようにして。
             一番下に、その他のエリアをつくっておいて
             エリア登録するように促して」）

   ・並びは、お客様の声で使っている市町の表（ymkrf_voice_city_roman）
     と同じにします。これで施工事例・お客様の声・対応エリアページの
     3つが、いつも同じ市町名でそろいます。
   ・すでに入っているけれど表に無いもの（矢田町・吉田郡など）は
     「そのほか（登録ずみ）」にまとめて出します。直すときの手がかりです。
   ------------------------------------------------------------ */

/** 県の名前（親になるもの） */
function ymkrf_works_area_prefs() {
	return array( '石川県' => 'ishikawa', '福井県' => 'fukui-ken' );
}

/**
 * 県の分類（親）を用意します。無ければ作ります。
 * （2026/09/23 ユーザー指示「エリアの親カテゴリに、福井県、石川県を設定」）
 */
function ymkrf_works_area_pref_term( $pref ) {

	$prefs = ymkrf_works_area_prefs();
	if ( ! isset( $prefs[ $pref ] ) ) return 0;

	$t = get_term_by( 'name', $pref, 'ymkrf_works_area' );
	if ( $t && ! is_wp_error( $t ) ) return (int) $t->term_id;

	/* URL用の名前。市町とぶつかるときは、うしろに -pref を付けます */
	$slug = $prefs[ $pref ];
	if ( get_term_by( 'slug', $slug, 'ymkrf_works_area' ) ) $slug .= '-pref';

	$new = wp_insert_term( $pref, 'ymkrf_works_area', array( 'slug' => $slug, 'parent' => 0 ) );
	if ( is_wp_error( $new ) ) {
		$e = term_exists( $pref, 'ymkrf_works_area' );
		return $e ? (int) $e['term_id'] : 0;
	}
	return (int) $new['term_id'];
}

/* ------------------------------------------------------------
   エリアの整理（2026/09/23 ユーザー指示
     「不要であれば削除して、親カテゴリを各市町に設定しておいて
       名前は市町郡だけでOK」）

   取り込んだデータには、住所の書きかたのちがいがそのまま残っています。

     石川県七尾市 ／ 七尾市 ／ 石川県鹿島郡中能登町 ／ 野々市 ／ 金津 …

   これを、次の形にそろえます。

     石川県
       ├ 金沢市
       ├ 七尾市
       …
     福井県
       ├ 福井市
       …

   ・名前は市町郡だけ（県名・郡名は付けません）
   ・同じ市町が2つあるときは、記事を1つにまとめてから、空のほうを消します
   ・スラッグ（URLの英字）も、地域ページ /area/nanao/ とそろえます
   ------------------------------------------------------------ */

/** 郡（ぐん）の県と、URL用の英字 */
function ymkrf_area_gun() {
	return array(
		'羽咋郡' => array( '石川県', 'hakui-gun' ),
		'鹿島郡' => array( '石川県', 'kashima-gun' ),
		'河北郡' => array( '石川県', 'kahoku-gun' ),
		'能美郡' => array( '石川県', 'nomi-gun' ),
		'鳳珠郡' => array( '石川県', 'fugeshi-gun' ),
		'吉田郡' => array( '福井県', 'yoshida-gun' ),
		'丹生郡' => array( '福井県', 'nyu-gun' ),
		'今立郡' => array( '福井県', 'imadate-gun' ),
		'南条郡' => array( '福井県', 'nanjo-gun' ),
		'三方郡' => array( '福井県', 'mikata-gun' ),
		'大飯郡' => array( '福井県', 'oi-gun' ),
	);
}

/**
 * 分類の名前を、正しい市町郡の名前になおします。
 *
 *   石川県七尾市           → 七尾市
 *   石川県鹿島郡中能登町   → 中能登町
 *   野々市                 → 野々市市
 *   金津                   → あわら市（むかしの町名）
 */
function ymkrf_area_fix_name( $name ) {

	$n = trim( (string) $name );

	/* 県名を取ります */
	$n = preg_replace( '/^(石川県|福井県|富山県)/u', '', $n );
	$n = trim( $n );

	/* 「◯◯郡△△町」は、町のほうにします */
	if ( preg_match( '/^.+?郡(.+?[町村])$/u', $n, $m ) ) $n = $m[1];

	/* 書きかたのちがい・むかしの名前 */
	$alias = array(
		'野々市'   => '野々市市',
		'金津'     => 'あわら市',
		'松任'     => '白山市',
		'美川'     => '白山市',
		'鶴来'     => '白山市',
		'根上'     => '能美市',
		'寺井'     => '能美市',
		'辰口'     => '能美市',
		'田鶴浜'   => '七尾市',
		'中島'     => '七尾市',
		'富来'     => '志賀町',
		'押水'     => '宝達志水町',
		'志雄'     => '宝達志水町',
		'鹿島'     => '中能登町',
		'鳥屋'     => '中能登町',
		'鹿西'     => '中能登町',
		'三国'     => '坂井市',
		'丸岡'     => '坂井市',
		'春江'     => '坂井市',
		'坂井'     => '坂井市',
		'武生'     => '越前市',
		'今立'     => '越前市',
		'松岡'     => '永平寺町',
		'上志比'   => '永平寺町',
		'永平寺'   => '永平寺町',
	);
	if ( isset( $alias[ $n ] ) ) $n = $alias[ $n ];

	return $n;
}

/**
 * その町がどの郡に入っているか。
 * 市には郡がないので、空を返します。
 *
 * （2026/09/23 ユーザー指示「越前市は別であります。越前町は、丹生郡なんです」）
 *
 * ページは町ごとに1つのままにして、郡は「町の持ちもの」として
 * ここに置きます。正式な住所を書くときに使います。
 *   例）福井県丹生郡越前町
 */
function ymkrf_area_gun_of( $city ) {

	$city = trim( (string) $city );
	if ( $city === '' ) return '';

	/* 手で入れた郡名があれば、そちらを先に使います
	   （2026/09/23 ユーザー指示「エリア名の横に郡名を入れられる欄作っておいて」） */
	$t = get_term_by( 'name', $city, 'ymkrf_works_area' );
	if ( $t && ! is_wp_error( $t ) ) {
		$own = trim( (string) get_term_meta( $t->term_id, '_ymkrf_gun', true ) );
		if ( $own !== '' ) return $own;
	}

	$map = array(
		/* 石川県 */
		'川北町'     => '能美郡',
		'津幡町'     => '河北郡',
		'内灘町'     => '河北郡',
		'志賀町'     => '羽咋郡',
		'宝達志水町' => '羽咋郡',
		'中能登町'   => '鹿島郡',
		'穴水町'     => '鳳珠郡',
		'能登町'     => '鳳珠郡',
		/* 福井県 */
		'永平寺町'   => '吉田郡',
		'越前町'     => '丹生郡',
		'池田町'     => '今立郡',
	);

	return isset( $map[ $city ] ) ? $map[ $city ] : '';
}

/**
 * 正式な住所の書きかた（県 ＋ 郡 ＋ 市町）
 *   越前町 → 福井県丹生郡越前町
 *   福井市 → 福井県福井市
 */
function ymkrf_area_full_name( $city ) {

	$city = trim( (string) $city );
	if ( $city === '' ) return '';

	$pref = function_exists( 'ymkrf_area_pref' ) ? ymkrf_area_pref( $city ) : '';
	$gun  = ymkrf_area_gun_of( $city );

	return $pref . $gun . $city;
}

/**
 * 地図の北から南へ、市町をならべた表。
 * （2026/09/23 ユーザー指示
 *   「地図の北からの順にして。石川県なら田鶴浜エリアから、
 *     福井県なら金津エリアから」）
 *
 * 担当しているお店の受け持ちが、自然にまとまる順でもあります。
 *   石川県 … 田鶴浜店 → 羽咋店 → 金沢の3店 → 川北店 → 小松店 → 新加賀店
 *   福井県 … 金津店 → 開発店 → 朝日店
 */
function ymkrf_area_northsouth() {
	return array(
		/* --- 石川県（北 → 南） --- */
		'珠洲市', '輪島市', '能登町', '穴水町',
		'七尾市', '中能登町', '志賀町', '羽咋市', '宝達志水町',
		'かほく市', '津幡町', '内灘町',
		'金沢市', '野々市市', '白山市', '川北町', '能美市', '小松市', '加賀市',

		/* --- 福井県（北 → 南） --- */
		'あわら市', '坂井市', '福井市', '永平寺町',
		'鯖江市', '越前町', '越前市', '池田町',
		'大野市', '勝山市', '敦賀市', '小浜市',
	);
}

/**
 * 市町郡の並び（近いところどうしが、となりに来る順）と、URL用の英字。
 * 市町の表（南から北へ）のあとに、郡をつづけます。
 */
function ymkrf_area_order() {

	static $out = null;
	if ( $out !== null ) return $out;

	$out = function_exists( 'ymkrf_voice_city_roman' ) ? ymkrf_voice_city_roman() : array();
	foreach ( ymkrf_area_gun() as $name => $v ) {
		if ( ! isset( $out[ $name ] ) ) $out[ $name ] = $v[1];
	}
	return $out;
}

/** その名前の県と、URL用の英字 */
function ymkrf_area_fix_bits( $name ) {

	$gun = ymkrf_area_gun();
	if ( isset( $gun[ $name ] ) ) {
		return array( $gun[ $name ][0], $gun[ $name ][1] );
	}

	$map  = function_exists( 'ymkrf_voice_city_roman' ) ? ymkrf_voice_city_roman() : array();
	$slug = isset( $map[ $name ] ) ? $map[ $name ] : '';
	$pref = function_exists( 'ymkrf_area_pref' ) ? ymkrf_area_pref( $name ) : '石川県';

	return array( $pref, $slug );
}


/**
 * エリアの整理を1回だけおこないます。
 * 数字を上げると、もう一度だけ走ります。
 */
add_action( 'admin_init', function () {

	if ( get_option( 'ymkrf_area_tree_ver' ) === '3' ) return;
	if ( ! taxonomy_exists( 'ymkrf_works_area' ) ) return;
	if ( ! current_user_can( 'manage_options' ) ) return;

	$log = array( 'moved' => array(), 'renamed' => array(), 'deleted' => array(), 'kept' => array() );

	/* ① 県（親）を作ります */
	$pids = array();
	foreach ( ymkrf_works_area_prefs() as $pref => $slug ) {
		$pids[ $pref ] = ymkrf_works_area_pref_term( $pref );
	}

	$terms = get_terms( array( 'taxonomy' => 'ymkrf_works_area', 'hide_empty' => false ) );
	if ( ! $terms || is_wp_error( $terms ) ) { update_option( 'ymkrf_area_tree_ver', '3' ); return; }

	/* 記事の多いものを先に見ます（残すほうを先に決めるためです） */
	usort( $terms, function ( $a, $b ) { return $b->count - $a->count; } );

	/* ② 正しい名前ごとに、残す分類を1つ決めます */
	$keep = array();   /* 正しい名前 => term_id */
	$jobs = array();   /* あとで消す分類 */

	foreach ( $terms as $t ) {

		if ( in_array( (int) $t->term_id, $pids, true ) ) continue;   /* 県そのもの */

		$right = ymkrf_area_fix_name( $t->name );
		if ( $right === '' ) continue;

		if ( ! isset( $keep[ $right ] ) ) {
			$keep[ $right ] = (int) $t->term_id;
		} else {
			$jobs[] = array( (int) $t->term_id, $t->name, $keep[ $right ], $right );
		}
	}

	/* ③ 重なっている分類の記事を、残すほうに移してから消します */
	$retitle = array();
	foreach ( $jobs as $j ) {
		list( $from, $fromname, $to, $toname ) = $j;

		$posts = get_objects_in_term( $from, 'ymkrf_works_area' );
		if ( $posts && ! is_wp_error( $posts ) ) {
			foreach ( $posts as $pid ) {
				wp_remove_object_terms( (int) $pid, $from, 'ymkrf_works_area' );
				wp_add_object_terms( (int) $pid, $to, 'ymkrf_works_area' );
				$retitle[] = (int) $pid;
			}
			if ( $posts ) $log['moved'][] = $fromname . ' → ' . $toname . '（' . count( $posts ) . '件）';
		}

		wp_delete_term( $from, 'ymkrf_works_area' );
		$log['deleted'][] = $fromname;
	}

	/* ④ 残した分類の、名前・スラッグ・親をそろえます */
	foreach ( $keep as $right => $tid ) {

		$t = get_term( $tid, 'ymkrf_works_area' );
		if ( ! $t || is_wp_error( $t ) ) continue;

		list( $pref, $slug ) = ymkrf_area_fix_bits( $right );

		$args = array();
		if ( $t->name !== $right ) $args['name'] = $right;

		if ( $slug !== '' && $t->slug !== $slug ) {
			$other = get_term_by( 'slug', $slug, 'ymkrf_works_area' );
			if ( ! $other || (int) $other->term_id === (int) $tid ) $args['slug'] = $slug;
		}

		$pid = isset( $pids[ $pref ] ) ? $pids[ $pref ] : 0;
		if ( $pid && (int) $t->parent !== $pid ) $args['parent'] = $pid;

		if ( $args ) {
			$r = wp_update_term( $tid, 'ymkrf_works_area', $args );
			if ( ! is_wp_error( $r ) && isset( $args['name'] ) ) {
				$log['renamed'][] = $t->name . ' → ' . $right;
				$ps = get_objects_in_term( $tid, 'ymkrf_works_area' );
				if ( $ps && ! is_wp_error( $ps ) ) foreach ( $ps as $pid2 ) $retitle[] = (int) $pid2;
			}
		}

		if ( $slug === '' ) $log['kept'][] = $right;
	}

	/* ⑤ 名前が変わった事例の題名を作りなおします */
	foreach ( array_unique( $retitle ) as $pid ) {
		if ( ! function_exists( 'ymkrf_works_auto_title' ) ) break;
		$auto = ymkrf_works_auto_title( $pid );
		update_post_meta( $pid, '_ymkrf_auto_title', $auto );
		if ( $auto !== '' && $auto !== get_post_field( 'post_title', $pid ) ) {
			wp_update_post( array( 'ID' => $pid, 'post_title' => $auto ) );
		}
	}

	/* ⑥ 覚えていた件数を捨てます */
	global $wpdb;
	$wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient%ymkrf_area_cnt_%'" );

	update_option( 'ymkrf_area_tidy_log', $log );
	update_option( 'ymkrf_area_tree_ver', '3' );
} );

/* 整理のけっかを、エリアの画面に1回だけ出します */
add_action( 'admin_notices', function () {

	$s = get_current_screen();
	if ( ! $s || $s->taxonomy !== 'ymkrf_works_area' ) return;

	$log = get_option( 'ymkrf_area_tidy_log' );
	if ( ! is_array( $log ) ) return;
	?>
	<div class="notice notice-success is-dismissible">
	  <p><b>エリアの整理がおわりました</b></p>
	  <?php foreach ( array(
	      'moved'   => '記事を移した分',
	      'renamed' => '名前をなおした分',
	      'deleted' => '消した分類',
	      'kept'    => 'ローマ字の表に無いので、スラッグはそのままにした分',
	  ) as $k => $ttl ) :
	    if ( empty( $log[ $k ] ) ) continue; ?>
	    <p><b><?php echo esc_html( $ttl ); ?>（<?php echo count( $log[ $k ] ); ?>）</b><br>
	       <?php echo esc_html( implode( '　/　', $log[ $k ] ) ); ?></p>
	  <?php endforeach; ?>
	</div>
	<?php
	delete_option( 'ymkrf_area_tidy_log' );
} );


/** えらべる市町の一覧（県ごと） */
function ymkrf_works_area_choices() {

	$out = array(
		'石川県'             => array(),
		'福井県'             => array(),
		'そのほか（登録ずみ）' => array(),
	);

	$map = function_exists( 'ymkrf_voice_city_roman' ) ? ymkrf_voice_city_roman() : array();

	$terms  = get_terms( array( 'taxonomy' => 'ymkrf_works_area', 'hide_empty' => false ) );
	$byname = array();
	if ( ! is_wp_error( $terms ) ) {
		foreach ( (array) $terms as $t ) $byname[ $t->name ] = $t;
	}

	foreach ( array_keys( $map ) as $city ) {
		$pref = function_exists( 'ymkrf_area_pref' ) ? ymkrf_area_pref( $city ) : '石川県';
		if ( ! isset( $out[ $pref ] ) ) $pref = '石川県';
		$out[ $pref ][] = $city;
	}

	/* 表に無いのに使われている名前（あとで直していただくぶん）。
	   県そのもの（石川県・福井県）は、えらぶものではないので出しません。 */
	$prefs = ymkrf_works_area_prefs();
	foreach ( $byname as $name => $t ) {
		if ( isset( $map[ $name ] ) )   continue;
		if ( isset( $prefs[ $name ] ) ) continue;
		$out['そのほか（登録ずみ）'][] = $name;
	}

	foreach ( $out as $k => $v ) if ( ! $v ) unset( $out[ $k ] );
	return $out;
}

/**
 * 市町の名前から「エリア」の分類を用意します（無ければ新しく作ります）。
 * 戻り値は分類のID。作れなかったときは 0。
 */
function ymkrf_works_area_term( $city ) {

	$city = function_exists( 'ymkrf_area_clean' ) ? ymkrf_area_clean( $city ) : trim( (string) $city );
	if ( $city === '' ) return 0;

	$t = get_term_by( 'name', $city, 'ymkrf_works_area' );
	if ( $t && ! is_wp_error( $t ) ) return (int) $t->term_id;

	/* ローマ字の表にある市町は、URL用の名前もそろえて作ります */
	$args = array();
	$slug = function_exists( 'ymkrf_area_roman' ) ? ymkrf_area_roman( $city ) : '';
	if ( $slug !== '' && ! get_term_by( 'slug', $slug, 'ymkrf_works_area' ) ) {
		$args['slug'] = $slug;
	}

	/* 県（親）の下に入れます */
	$pref = function_exists( 'ymkrf_area_pref' ) ? ymkrf_area_pref( $city ) : '';
	$pid  = $pref ? ymkrf_works_area_pref_term( $pref ) : 0;
	if ( $pid ) $args['parent'] = $pid;

	$new = wp_insert_term( $city, 'ymkrf_works_area', $args );
	if ( is_wp_error( $new ) ) {
		$exists = term_exists( $city, 'ymkrf_works_area' );
		return $exists ? (int) $exists['term_id'] : 0;
	}
	return (int) $new['term_id'];
}


/* ------------------------------------------------------------
   エリアに「担当店舗」をえらぶ欄を付けます
   （2026/09/23 ユーザー指示
     「担当店舗もえらべるようにして。登録のところも、編集ページでも」）

   ・1つの市町を何店かで担当することがあるので、えらべる形にしています
     （金沢市＝東金沢店・金沢野々市店・金沢田上店）
   ・何もえらばないうちは、店舗側の「担当エリア」の設定をそのまま使います。
     えらんだら、そちらが優先されます。
   ------------------------------------------------------------ */
define( 'YMKRF_AREA_SHOPS', '_ymkrf_shops' );

/** お店の一覧（県ごと） */
function ymkrf_area_shop_list() {

	$out = array( '石川県' => array(), '福井県' => array() );
	if ( ! function_exists( 'ymkrf_shops' ) ) return $out;

	foreach ( ymkrf_shops() as $s ) {
		if ( empty( $s['slug'] ) ) continue;
		$p = ( isset( $s['pref'] ) && isset( $out[ $s['pref'] ] ) ) ? $s['pref'] : '石川県';
		$out[ $p ][] = $s;
	}
	return $out;
}

/** そのエリアの担当店舗（えらんであればそれ、無ければ店舗側の設定） */
function ymkrf_area_shops_of( $name, $term_id = 0 ) {

	if ( $term_id ) {
		$saved = (string) get_term_meta( $term_id, YMKRF_AREA_SHOPS, true );

		/* 「担当店舗なし」をえらんだとき（2026/09/23 ユーザー指示） */
		if ( $saved === '_none' ) return array();

		if ( $saved !== '' ) {

			$want = array_filter( array_map( 'trim', explode( ',', $saved ) ) );
			$out  = array();

			if ( function_exists( 'ymkrf_shops' ) ) {
				foreach ( ymkrf_shops() as $s ) {
					if ( empty( $s['slug'] ) ) continue;
					if ( in_array( $s['slug'], $want, true ) ) {
						$out[] = array( 'slug' => $s['slug'], 'name' => $s['name'] );
					}
				}
			}
			return $out;
		}
	}

	$map = ymkrf_area_shopmap();
	return isset( $map[ $name ] ) ? $map[ $name ] : array();
}

/**
 * お店のならべかた（パソコンのときの列分け）
 * （2026/09/23 ユーザー指示「石川県店舗、PCの時、3列に下記のように分けて」）
 * 北から南へ、地図のまとまりで3列にしています。
 */
function ymkrf_area_shop_cols() {
	return array(
		'石川県' => array(
			/* 2026/10/28 ユーザー「全てに置いてですが、店舗の順番ですが…」で、列の中もお店の並び順に */
			array( 'nonoichi', 'tagami', 'higashikanazawa' ),
			array( 'hakui', 'komathu', 'tazuruhama' ),
			array( 'kawakita', 'shinkaga' ),
		),
		'福井県' => array(
			array( 'kanadu', 'kahahothu', 'asahi' ),
		),
	);
}

/** えらぶ欄の中身 */
function ymkrf_area_shops_field( $checked = array(), $cell = false ) {

	$checked = (array) $checked;

	/* slug → お店 */
	$by = array();
	if ( function_exists( 'ymkrf_shops' ) ) {
		foreach ( ymkrf_shops() as $sh ) {
			if ( ! empty( $sh['slug'] ) ) $by[ $sh['slug'] ] = $sh;
		}
	}

	$cols = ymkrf_area_shop_cols();

	/* 表に無いお店（あとから増えたぶん）は、その県の最後の列に足します */
	$used = array();
	foreach ( $cols as $list ) foreach ( $list as $c ) foreach ( $c as $sl ) $used[] = $sl;

	foreach ( ymkrf_area_shop_list() as $pref => $list ) {
		foreach ( $list as $sh ) {
			if ( in_array( $sh['slug'], $used, true ) ) continue;
			if ( ! isset( $cols[ $pref ] ) ) $cols[ $pref ] = array( array() );
			$last = count( $cols[ $pref ] ) - 1;
			$cols[ $pref ][ $last ][] = $sh['slug'];
		}
	}
	?>
	<?php $none = in_array( '_none', $checked, true ); ?>
	<p class="ymkrf-shopnone">
	  <label class="ymkrf-shoppick__item<?php echo $none ? ' is-on' : ''; ?>">
	    <input type="checkbox" name="ymkrf_area_shops[]" value="_none" id="ymkrf-shopnone"
	           <?php checked( $none ); ?>>
	    <span>担当店舗なし</span>
	  </label>
	</p>

	<div class="ymkrf-shoppick">
	  <?php foreach ( $cols as $pref => $group ) :
	    /* そもそもお店が無い県は出しません */
	    $any = false;
	    foreach ( $group as $c ) foreach ( $c as $sl ) if ( isset( $by[ $sl ] ) ) $any = true;
	    if ( ! $any ) continue;
	  ?>
	    <div class="ymkrf-shoppick__pref">
	      <div class="ymkrf-shoppick__ttl"><?php echo esc_html( $pref ); ?></div>
	      <div class="ymkrf-shoppick__cols" style="--n:<?php echo (int) count( $group ); ?>">
	        <?php foreach ( $group as $c ) : ?>
	          <div class="ymkrf-shoppick__col">
	            <?php foreach ( $c as $sl ) :
	              if ( ! isset( $by[ $sl ] ) ) continue;
	              $on = in_array( $sl, $checked, true ); ?>
	              <label class="ymkrf-shoppick__item<?php echo $on ? ' is-on' : ''; ?>">
	                <input type="checkbox" name="ymkrf_area_shops[]" value="<?php echo esc_attr( $sl ); ?>"
	                       <?php checked( $on ); ?>>
	                <span><?php echo esc_html( $by[ $sl ]['name'] ); ?></span>
	              </label>
	            <?php endforeach; ?>
	          </div>
	        <?php endforeach; ?>
	      </div>
	    </div>
	  <?php endforeach; ?>
	</div>
	<style>
	  /* 担当店舗のえらび欄（2026/09/23 ユーザー指示「もうちょい見やすくして」） */
	  .ymkrf-shoppick{display:flex;flex-wrap:wrap;gap:16px;align-items:flex-start;margin:4px 0 2px}
	  .ymkrf-shoppick__pref{
	    background:#fff;border:1px solid #c3c4c7;border-radius:5px;overflow:hidden}
	  .ymkrf-shoppick__ttl{
	    padding:6px 12px;border-bottom:2px solid #fe3301;background:#fdece6;
	    font-size:12px;font-weight:700;color:#9c2f0b}
	  .ymkrf-shoppick__cols{
	    display:grid;grid-template-columns:repeat(var(--n,1), minmax(150px, max-content));
	    gap:0;padding:8px}
	  .ymkrf-shoppick__col + .ymkrf-shoppick__col{
	    border-left:1px dashed #e0e0e2;padding-left:8px;margin-left:8px}
	  .ymkrf-shoppick__item{
	    display:flex;align-items:center;gap:7px;
	    padding:6px 10px;border-radius:4px;
	    font-size:13.5px;line-height:1.4;white-space:nowrap;cursor:pointer}
	  .ymkrf-shoppick__item:hover{background:#f6f7f7}
	  .ymkrf-shoppick__item input{margin:0;flex:0 0 auto}
	  /* えらんだお店は、色を付けて太字に */
	  .ymkrf-shoppick__item.is-on,
	  .ymkrf-shoppick__item:has(input:checked){background:#fff2ee;color:#9c2f0b;font-weight:700}

	  /* 編集ページは入力欄の幅が800pxで足りず、県の枠が縦に折れていました。
	     広げて、石川県と福井県が横に並ぶようにします。
	     （2026/09/23 ユーザー指示「エリアを編集ページ、担当店舗、
	       PCの場合、石川県と福井県、横並びにして」） */
	  body.term-php.taxonomy-ymkrf_works_area #edittag,
	  body.term-php.taxonomy-ymkrf_works_cat  #edittag{max-width:1060px}
	  @media screen and (min-width:1100px){
	    body.term-php .ymkrf-shoppick{flex-wrap:nowrap}
	  }

	  /* 「担当店舗なし」（2026/09/23 ユーザー指示） */
	  .ymkrf-shopnone{margin:4px 0 8px}
	  .ymkrf-shopnone .ymkrf-shoppick__item{
	    display:inline-flex;border:1px solid #c3c4c7;border-radius:4px;background:#fff}
	  .ymkrf-shopnone .ymkrf-shoppick__item.is-on{
	    border-color:#d63638;background:#fcf0f1;color:#b32d2e}

	  /* 携帯・タブレットのときは1列に（2026/09/23 ユーザー指示） */
	  @media screen and (max-width:782px){
	    .ymkrf-shoppick{display:block}
	    .ymkrf-shoppick__pref{margin-bottom:12px}
	    .ymkrf-shoppick__cols{grid-template-columns:1fr}
	    .ymkrf-shoppick__col + .ymkrf-shoppick__col{
	      border-left:0;border-top:1px dashed #e0e0e2;padding-left:0;margin-left:0;
	      padding-top:4px;margin-top:4px}
	    .ymkrf-shoppick__item{padding:9px 10px}
	  }
	</style>
	<script>
	jQuery(function ($) {
	  /* えらんだところに色を付けます（:has が効かないブラウザのため） */
	  $(document).on('change', '.ymkrf-shoppick__item input', function () {
	    $(this).closest('.ymkrf-shoppick__item').toggleClass('is-on', this.checked);
	  });

	  /* 「担当店舗なし」とお店は、いっしょにはえらべません（2026/09/23） */
	  $(document).on('change', '#ymkrf-shopnone', function () {
	    if (!this.checked) return;
	    $('.ymkrf-shoppick input[type=checkbox]').prop('checked', false)
	      .closest('.ymkrf-shoppick__item').removeClass('is-on');
	  });
	  $(document).on('change', '.ymkrf-shoppick input[type=checkbox]', function () {
	    if (!this.checked) return;
	    $('#ymkrf-shopnone').prop('checked', false)
	      .closest('.ymkrf-shoppick__item').removeClass('is-on');
	  });
	});
	</script>
	<?php
}

/* 追加のフォーム */
add_action( 'ymkrf_works_area_add_form_fields', function () {
	?>
	<div class="form-field term-ymkrfgun-wrap">
	  <label for="ymkrf-gun">郡名</label>
	  <input type="text" name="ymkrf_area_gun" id="ymkrf-gun" value="" placeholder="例：丹生郡">
	  <p class="description">町の名前の方が強い場合は入力</p>
	</div>

	<div class="form-field term-ymkrfshops-wrap">
	  <label>担当店舗</label>
	  <?php ymkrf_area_shops_field( array() ); ?>
	  <p class="description">
	    何店かで担当していれば、いくつでもえらべます。<br>
	    えらばないときは、店舗の設定にある「担当エリア」がそのまま使われます。
	  </p>
	</div>
	<?php
} );

/* 編集のページ */
add_action( 'ymkrf_works_area_edit_form_fields', function ( $term ) {

	$saved = (string) get_term_meta( $term->term_id, YMKRF_AREA_SHOPS, true );
	$now   = array();

	if ( $saved !== '' ) {
		$now = array_filter( array_map( 'trim', explode( ',', $saved ) ) );   /* '_none' もそのまま */
	} else {
		/* まだえらんでいないときは、店舗側の設定を最初から入れておきます */
		foreach ( ymkrf_area_shops_of( $term->name ) as $one ) $now[] = $one['slug'];
	}
	?>
	<tr class="form-field term-ymkrfgun-wrap">
	  <th scope="row"><label for="ymkrf-gun">郡名</label></th>
	  <td>
	    <input type="text" name="ymkrf_area_gun" id="ymkrf-gun"
	           value="<?php echo esc_attr( (string) get_term_meta( $term->term_id, '_ymkrf_gun', true ) ); ?>"
	           placeholder="例：丹生郡">
	    <p class="description">町の名前の方が強い場合は入力</p>
	  </td>
	</tr>

	<tr class="form-field term-ymkrfshops-wrap">
	  <th scope="row"><label>担当店舗</label></th>
	  <td>
	    <?php ymkrf_area_shops_field( $now, true ); ?>
	    <p class="description">
	      何店かで担当していれば、いくつでもえらべます。<br>
	      ひとつもえらばずに更新すると、店舗の設定にある「担当エリア」にもどります。
	    </p>
	  </td>
	</tr>
	<?php
} );

/* しまう */
function ymkrf_area_shops_save( $term_id ) {

	if ( ! isset( $_POST['ymkrf_area_shops'] ) ) {
		/* 編集ページで全部はずしたときは、店舗側の設定にもどします */
		if ( isset( $_POST['action'] ) && $_POST['action'] === 'editedtag' ) {
			delete_term_meta( $term_id, YMKRF_AREA_SHOPS );
		}
		return;
	}

	$ok = array();
	if ( function_exists( 'ymkrf_shops' ) ) {
		foreach ( ymkrf_shops() as $s ) if ( ! empty( $s['slug'] ) ) $ok[] = $s['slug'];
	}

	$in = array_map( 'sanitize_key', (array) $_POST['ymkrf_area_shops'] );

	/* 「担当店舗なし」をえらんだとき（2026/09/23 ユーザー指示）。
	   店舗側の設定にもどさず、はっきり「なし」としてしまいます。 */
	if ( in_array( '_none', $in, true ) ) {
		update_term_meta( $term_id, YMKRF_AREA_SHOPS, '_none' );
		return;
	}

	$in = array_values( array_intersect( $ok, $in ) );   /* 店舗の並び順にそろえます */

	if ( $in ) update_term_meta( $term_id, YMKRF_AREA_SHOPS, implode( ',', $in ) );
	else       delete_term_meta( $term_id, YMKRF_AREA_SHOPS );
}
add_action( 'created_ymkrf_works_area', 'ymkrf_area_shops_save' );
add_action( 'edited_ymkrf_works_area',  'ymkrf_area_shops_save' );

/** 郡名をしまいます */
function ymkrf_area_gun_save( $term_id ) {
	if ( ! isset( $_POST['ymkrf_area_gun'] ) ) return;
	$v = trim( sanitize_text_field( wp_unslash( $_POST['ymkrf_area_gun'] ) ) );
	if ( $v !== '' ) update_term_meta( $term_id, '_ymkrf_gun', $v );
	else             delete_term_meta( $term_id, '_ymkrf_gun' );
}
add_action( 'created_ymkrf_works_area', 'ymkrf_area_gun_save' );
add_action( 'edited_ymkrf_works_area',  'ymkrf_area_gun_save' );


/**
 * 県（親）を自動で決めます。
 * （2026/09/23 ユーザー指示「店舗を選ぶことで親エリアは不要になりました」）
 *
 *   ① えらんだ担当店舗の県
 *   ② 店舗をえらんでいなければ、市町の名前から
 */
function ymkrf_area_fix_parent( $term_id ) {

	static $busy = false;
	if ( $busy ) return;

	$t = get_term( $term_id, 'ymkrf_works_area' );
	if ( ! $t || is_wp_error( $t ) ) return;

	$prefs = ymkrf_works_area_prefs();
	if ( isset( $prefs[ $t->name ] ) ) return;   /* 県そのもの */

	/* ① お店から */
	$pref = '';
	$by   = array();
	if ( function_exists( 'ymkrf_shops' ) ) {
		foreach ( ymkrf_shops() as $sh ) {
			if ( ! empty( $sh['slug'] ) ) $by[ $sh['slug'] ] = isset( $sh['pref'] ) ? $sh['pref'] : '';
		}
	}
	foreach ( ymkrf_area_shops_of( $t->name, $t->term_id ) as $one ) {
		if ( ! empty( $by[ $one['slug'] ] ) && isset( $prefs[ $by[ $one['slug'] ] ] ) ) {
			$pref = $by[ $one['slug'] ];
			break;
		}
	}

	/* ② 名前から */
	if ( $pref === '' ) {
		$gun  = ymkrf_area_gun();
		$pref = isset( $gun[ $t->name ] ) ? $gun[ $t->name ][0] : ymkrf_area_pref( $t->name );
	}
	if ( ! isset( $prefs[ $pref ] ) ) return;

	$pid = ymkrf_works_area_pref_term( $pref );
	if ( ! $pid || (int) $t->parent === (int) $pid ) return;

	$busy = true;
	wp_update_term( $term_id, 'ymkrf_works_area', array( 'parent' => $pid ) );
	$busy = false;
}
add_action( 'created_ymkrf_works_area', 'ymkrf_area_fix_parent', 20 );
add_action( 'edited_ymkrf_works_area',  'ymkrf_area_fix_parent', 20 );


/** 一覧を入れなおすとき（「登録したエリアを読みこむ」のボタン） */
add_action( 'wp_ajax_ymkrf_area_reload', function () {

	check_ajax_referer( 'ymkrf_area_reload' );
	if ( ! current_user_can( 'edit_ymkrf_works' ) && ! current_user_can( 'edit_posts' ) ) {
		wp_send_json_error();
	}

	$out = array();
	foreach ( ymkrf_works_area_choices() as $pref => $cities ) {
		$list = array();
		foreach ( $cities as $city ) $list[] = array( 'v' => $city, 't' => $city );
		$out[ $pref ] = $list;
	}
	wp_send_json_success( array( 'groups' => $out ) );
} );


/* ------------------------------------------------------------
   エリアの一覧を見やすくします
   （2026/09/23 ユーザー指示
     「エリアの一覧、説明も不要。対応店舗だけ一覧で欲しいかも。
       並び順、店舗ごとだと見やすいが」）

   ・「説明」の列と入力欄は出しません
   ・かわりに「対応店舗」の列を出します（店舗の担当エリアから引いています）
   ・上に店舗のボタンを並べて、その店の担当エリアだけを見られるようにします
     （並べかえにしないのは、石川県・福井県の親子の並びをくずさないためです）
   ------------------------------------------------------------ */

/** 市町 → 担当しているお店の名前 */
function ymkrf_area_shopmap() {

	static $out = null;
	if ( $out !== null ) return $out;

	$out = array();
	if ( ! function_exists( 'ymkrf_shops' ) ) return $out;

	foreach ( ymkrf_shops() as $s ) {
		$name = isset( $s['name'] ) ? $s['name'] : '';
		foreach ( (array) ( isset( $s['areas'] ) ? $s['areas'] : array() ) as $a ) {

			/* 「志賀町（一部）」のような書きかたも受けます */
			$part = ( strpos( $a, '（一部）' ) !== false );
			$city = trim( str_replace( '（一部）', '', $a ) );
			if ( function_exists( 'ymkrf_area_clean' ) ) $city = ymkrf_area_clean( $city );
			if ( $city === '' ) continue;

			if ( ! isset( $out[ $city ] ) ) $out[ $city ] = array();
			$out[ $city ][] = array(
				'slug' => isset( $s['slug'] ) ? $s['slug'] : '',
				'name' => $name . ( $part ? '（一部）' : '' ),
			);
		}
	}
	return $out;
}

/* 列の出し入れ */
add_filter( 'manage_edit-ymkrf_works_area_columns', function ( $cols ) {
	unset( $cols['description'] );
	$new = array();
	foreach ( $cols as $k => $v ) {
		$new[ $k ] = $v;
		if ( $k === 'name' ) $new['ymkrf_shop'] = '対応店舗';
	}
	if ( ! isset( $new['ymkrf_shop'] ) ) $new['ymkrf_shop'] = '対応店舗';
	return $new;
} );

add_filter( 'manage_ymkrf_works_area_custom_column', function ( $out, $col, $term_id ) {

	if ( $col !== 'ymkrf_shop' ) return $out;

	$t = get_term( $term_id, 'ymkrf_works_area' );
	if ( ! $t || is_wp_error( $t ) ) return $out;

	/* 県（親）には出しません */
	$prefs = ymkrf_works_area_prefs();
	if ( isset( $prefs[ $t->name ] ) ) return '—';

	$map = ymkrf_area_shopmap();
	if ( empty( $map[ $t->name ] ) ) {
		return '<span style="color:#b32d2e">店舗の担当エリアに未登録</span>';
	}

	$names = array();
	foreach ( $map[ $t->name ] as $s ) $names[] = esc_html( $s['name'] );
	return implode( '<br>', $names );
}, 10, 3 );

/* しぼり込みの中身 */
add_filter( 'get_terms_args', function ( $args, $taxonomies ) {

	if ( ! is_admin() ) return $args;
	if ( empty( $_GET['ymkrf_shop'] ) ) return $args;
	if ( ! isset( $args['page'] ) ) return $args;                 /* 一覧の読み込みだけ */
	if ( (array) $taxonomies !== array( 'ymkrf_works_area' ) ) return $args;

	$want = sanitize_key( $_GET['ymkrf_shop'] );
	$map  = ymkrf_area_shopmap();

	$cities = array();
	foreach ( $map as $city => $shops ) {
		foreach ( $shops as $one ) {
			if ( $one['slug'] === $want ) { $cities[] = $city; break; }
		}
	}

	$ids = array();
	foreach ( ymkrf_works_area_prefs() as $pref => $x ) {
		$pt = get_term_by( 'name', $pref, 'ymkrf_works_area' );
		if ( $pt && ! is_wp_error( $pt ) ) $ids[] = (int) $pt->term_id;
	}

	if ( $want === '_none' ) {
		/* どの店舗の担当にも入っていないエリア */
		$all = get_terms( array( 'taxonomy' => 'ymkrf_works_area', 'hide_empty' => false ) );
		if ( $all && ! is_wp_error( $all ) ) {
			$prefs = ymkrf_works_area_prefs();
			foreach ( $all as $t ) {
				if ( isset( $prefs[ $t->name ] ) ) continue;
				if ( empty( $map[ $t->name ] ) ) $ids[] = (int) $t->term_id;
			}
		}
	} else {
		foreach ( $cities as $city ) {
			$t = get_term_by( 'name', $city, 'ymkrf_works_area' );
			if ( $t && ! is_wp_error( $t ) ) $ids[] = (int) $t->term_id;
		}
	}

	$args['include'] = $ids ? array_values( array_unique( $ids ) ) : array( 0 );
	return $args;
}, 10, 2 );


/**
 * エリアと部位、どちらの一覧でも使う見た目です。
 * （2026/09/23 部位の画面もエリアと同じ作りにしたので、1か所にまとめました）
 */
function ymkrf_panel_css() {
	static $done = false;
	if ( $done ) return;
	$done = true;
	?>
	<style>
	  .ymkrf-areas{display:flex;flex-wrap:wrap;gap:12px;margin-top:6px}
	  .ymkrf-areas__col{flex:1 1 340px}
	  .ymkrf-areas__box{
	    background:#fff;border:1px solid #c3c4c7;border-radius:4px;overflow:hidden}
	  /* 見出しは枠の外（2026/09/23 ユーザー指示
	     「石川県18件とかは、この枠から出して枠の上に持ってきて」） */
	  .ymkrf-areas__ttl{
	    margin:0 0 6px;padding:0;font-size:15px;font-weight:700}
	  .ymkrf-areas__ttl span{color:#787c82;font-weight:400;font-size:12px;margin-left:8px}
	  .ymkrf-areas table{width:100%;border-collapse:collapse}
	  .ymkrf-areas td{padding:7px 12px;border-top:1px solid #f0f0f1;font-size:13px;vertical-align:top}
	  .ymkrf-areas tr:hover td{background:#fafafa}
	  /* 見出しの一行に色を付けます（2026/09/23 ユーザー指示） */
	  .ymkrf-areas__head th{
	    padding:6px 12px;border-bottom:2px solid #fe3301;background:#fdece6;
	    font-size:12px;color:#9c2f0b;font-weight:700;text-align:left}
	  .ymkrf-areas__head th.ymkrf-areas__num{text-align:right}
	  .ymkrf-areas__head + tr td{border-top:0}
	  .ymkrf-areas__name{font-weight:600;white-space:nowrap}
	  .ymkrf-areas__name small{display:block;font-weight:400;color:#787c82}
	  /* 郡は、町の前に小さく出します（2026/09/23） */
	  .ymkrf-areas__gun{font-weight:400;font-size:11.5px;color:#787c82;margin-right:2px}
	  .ymkrf-areas__shop{color:#3c434a}
	  .ymkrf-areas__none{color:#b32d2e}
	  .ymkrf-areas__num{white-space:nowrap;color:#787c82;text-align:right}
	  .ymkrf-areas__ops{white-space:nowrap;text-align:right}
	  .ymkrf-areas__ops a{text-decoration:none;font-size:12px;margin-left:8px}
	  .ymkrf-areas__del{color:#b32d2e}
	  .ymkrf-areas__empty{padding:12px;color:#787c82}

	  /* 見やすくするための手だて（2026/09/23 ユーザー
	     「ページは分けてほしくない。ただ、管理者として見にくい」） */
	  .ymkrf-areas tbody tr:nth-child(odd) td{background:#fcfcfc}
	  .ymkrf-areas tbody tr:hover td{background:#fff6f3}
	  .ymkrf-areas__gunrow{
	    display:inline-block;margin-right:4px;padding:1px 6px;border-radius:9px;
	    background:#eef1f4;color:#50575e;font-size:11px;font-weight:600;vertical-align:1px}
	  .ymkrf-areas__flag{
	    display:inline-block;margin-left:6px;padding:1px 6px;border-radius:3px;
	    background:#fcf0f1;color:#b32d2e;font-size:11px;font-weight:600}
	  .ymkrf-find{margin:14px 0 4px}
	  .ymkrf-find input{width:280px;max-width:60%}
	  .ymkrf-find .ymkrf-find__hit{margin-left:10px;color:#787c82;font-size:12px}
	  /* 登録のときのご注意（2026/09/23 ユーザー指示「赤字で注意書き」） */
	  .ymkrf-warn{
	    max-width:600px;margin:12px 0;padding:9px 12px;border-left:4px solid #d63638;
	    background:#fcf0f1;color:#b32d2e;font-size:13px;line-height:1.7}

	  /* エリア名と郡名を横にならべます（2026/09/23 ユーザー指示
	     「エリア名の横に郡名」「エリア名のランもっと短くてOK」） */
	  .ymkrf-namerow{display:flex;flex-wrap:wrap;gap:0 18px;align-items:flex-start}
	  .ymkrf-namerow .form-field{margin:0 0 12px}
	  .ymkrf-namerow #tag-name{width:260px}
	  .ymkrf-namerow #ymkrf-gun{width:150px}
	  .ymkrf-namerow .description{max-width:280px}
	  #ymkrf-gun{width:150px}
	</style>
	<?php
}


/* ------------------------------------------------------------
   エリアの一覧を、石川県・福井県の2つの枠に分けて出します
   （2026/09/23 ユーザー指示「石川県と福井県に枠を分けて」）

   ワードプレスのもとの一覧は1つの表で、20件ずつに切れてしまうので、
   こちらで作りなおしています（もとの表はかくします）。
   ------------------------------------------------------------ */
add_action( 'after-ymkrf_works_area-table', function () {

	$prefs = ymkrf_works_area_prefs();
	$map   = ymkrf_area_shopmap();
	$now   = isset( $_GET['ymkrf_shop'] ) ? sanitize_key( $_GET['ymkrf_shop'] ) : '';

	$all = get_terms( array(
		'taxonomy'   => 'ymkrf_works_area',
		'hide_empty' => false,
		'orderby'    => 'name',
		'order'      => 'ASC',
	) );
	if ( is_wp_error( $all ) ) return;

	/* 地図の北から南へならべます
	   （2026/09/23 ユーザー指示
	     「石川県なら田鶴浜エリアから、福井県なら金津エリアから」）

	   担当のお店が無いところ（輪島市・穴水町や、郡だけのもの）は、
	   いちばん下にまとめます。そうすると石川県は七尾市（田鶴浜店）から、
	   福井県はあわら市（金津店）から始まります。 */
	$order = ymkrf_area_northsouth();
	$all   = (array) $all;
	usort( $all, function ( $a, $b ) use ( $order, $map ) {

		$ha = empty( $map[ $a->name ] ) ? 1 : 0;
		$hb = empty( $map[ $b->name ] ) ? 1 : 0;
		if ( $ha !== $hb ) return ( $ha < $hb ) ? -1 : 1;

		$ia = array_search( $a->name, $order, true );
		$ib = array_search( $b->name, $order, true );
		if ( $ia === false ) $ia = 900;
		if ( $ib === false ) $ib = 900;
		if ( $ia === $ib ) return strcmp( $a->name, $b->name );
		return ( $ia < $ib ) ? -1 : 1;
	} );

	/* 県ごとに分けます。
	   親の分類があればそれを、無ければ市町の名前から判定します。
	   （親を使わない運びかたにされても、そのまま動くようにしてあります） */
	$boxes = array();
	foreach ( array_keys( $prefs ) as $p ) $boxes[ $p ] = array();

	$pid2name = array();
	foreach ( (array) $all as $t ) {
		if ( isset( $prefs[ $t->name ] ) ) $pid2name[ (int) $t->term_id ] = $t->name;
	}

	foreach ( (array) $all as $t ) {

		if ( isset( $prefs[ $t->name ] ) ) continue;   /* 県そのもの */

		/* 店舗でしぼっているとき */
		if ( $now === '_none' ) {
			if ( ! empty( $map[ $t->name ] ) ) continue;
		} elseif ( $now !== '' ) {
			$hit = false;
			foreach ( (array) ( isset( $map[ $t->name ] ) ? $map[ $t->name ] : array() ) as $one ) {
				if ( $one['slug'] === $now ) { $hit = true; break; }
			}
			if ( ! $hit ) continue;
		}

		if ( isset( $pid2name[ (int) $t->parent ] ) ) {
			$p = $pid2name[ (int) $t->parent ];
		} else {
			$gun = ymkrf_area_gun();
			if ( isset( $gun[ $t->name ] ) ) {
				$p = $gun[ $t->name ][0];
			} else {
				$p = function_exists( 'ymkrf_area_pref' ) ? ymkrf_area_pref( $t->name ) : '石川県';
			}
		}
		if ( ! isset( $boxes[ $p ] ) ) $p = '石川県';
		$boxes[ $p ][] = $t;
	}

	$edit = admin_url( 'edit-tags.php?taxonomy=ymkrf_works_area&post_type=ymkrf_works' );
	?>
	<style>
	  /* もとの表と、そのページ送りはかくします */
	  .taxonomy-ymkrf_works_area .wp-list-table.tags,
	  .taxonomy-ymkrf_works_area .tablenav{display:none}
	  /* 「説明」の入力欄は使いません */
	  .term-description-wrap{display:none}

	  /* 「エリアを追加」の下に、2つの枠をならべます
	     （2026/09/23 ユーザー指示「2枠は、追加の下にもってきて」） */
	  .taxonomy-ymkrf_works_area #col-container{display:block}
	  .taxonomy-ymkrf_works_area #col-left,
	  .taxonomy-ymkrf_works_area #col-right{width:100%;float:none;padding:0}
	  .taxonomy-ymkrf_works_area #col-left{margin-bottom:20px}
	  .taxonomy-ymkrf_works_area #col-left .form-wrap{max-width:720px}

	</style>
	<?php ymkrf_panel_css(); ?>

	<p class="ymkrf-find">
	  <label for="ymkrf-find"><b>エリアをさがす</b></label>
	  <input type="search" id="ymkrf-find" placeholder="市町名・英字・店舗名のどれでも（例：越前／echizen／朝日店）">
	  <span class="ymkrf-find__hit"></span>
	</p>

	<div class="ymkrf-areas">
	  <?php foreach ( $boxes as $pref => $list ) : ?>
	    <div class="ymkrf-areas__col">

	      <?php /* 見出しは枠の外、枠の上に出します（2026/09/23 ユーザー指示） */ ?>
	      <h2 class="ymkrf-areas__ttl">
	        <?php echo esc_html( $pref ); ?><span><?php echo count( $list ); ?>件</span>
	      </h2>

	      <div class="ymkrf-areas__box">
	      <?php if ( ! $list ) : ?>
	        <p class="ymkrf-areas__empty">あてはまるエリアはありません。</p>
	      <?php else : ?>
	        <table>
	          <?php /* 見出しの一行（2026/09/23 ユーザー指示
	                   「石川県の下に一行欄作って、エリア名、担当店舗、登録件数を表示」） */ ?>
	          <thead>
	          <tr class="ymkrf-areas__head">
	            <th class="ymkrf-areas__name">エリア名</th>
	            <th class="ymkrf-areas__shop">担当店舗</th>
	            <th class="ymkrf-areas__num">登録件数</th>
	            <th class="ymkrf-areas__ops"></th>
	          </tr>
	          </thead>
	          <tbody>
	          <?php foreach ( $list as $t ) :
	            $shops = ymkrf_area_shops_of( $t->name, $t->term_id );

	            $find = $t->name . ' ' . $t->slug . ' ' . ymkrf_area_gun_of( $t->name );
	            foreach ( $shops as $one ) $find .= ' ' . $one['name'];
	            ?>
	            <tr data-find="<?php echo esc_attr( $find ); ?>">
	              <td class="ymkrf-areas__name">
	                <?php
	                $gun  = ymkrf_area_gun_of( $t->name );
	                /* 郡だけの分類（丹生郡など）は、ページを作らないので目印を付けます */
	                $only = ( substr( $t->name, -3 ) === '郡' );
	                ?>
	                <?php if ( $gun ) : ?><span class="ymkrf-areas__gunrow"><?php echo esc_html( $gun ); ?></span><?php endif; ?>
	                <?php echo esc_html( $t->name ); ?>
	                <?php if ( $only ) : ?><span class="ymkrf-areas__flag">郡だけ／不要</span><?php endif; ?>
	                <small><?php echo esc_html( $t->slug ); ?></small>
	              </td>
	              <td class="ymkrf-areas__shop">
	                <?php if ( $shops ) {
	                  $n = array();
	                  foreach ( $shops as $one ) $n[] = esc_html( $one['name'] );
	                  echo implode( '<br>', $n );
	                } else { ?>
	                  <span class="ymkrf-areas__none">担当店舗なし</span>
	                <?php } ?>
	              </td>
	              <td class="ymkrf-areas__num"><?php echo (int) $t->count; ?>件</td>
	              <?php /* 削除は編集ページでおこないます（2026/09/23 ユーザー指示） */ ?>
	              <td class="ymkrf-areas__ops">
	                <a href="<?php echo esc_url( add_query_arg( array( 'action' => 'edit', 'tag_ID' => $t->term_id ), $edit ) ); ?>">編集</a>
	              </td>
	            </tr>
	          <?php endforeach; ?>
	          </tbody>
	        </table>
	      <?php endif; ?>
	      </div>

	    </div>
	  <?php endforeach; ?>
	</div>

	<p class="description" style="margin-top:10px">
	  「件数」は<b>公開ずみ</b>の施工事例の数です。下書きはふくみません。
	</p>

	<script>
	/* エリアをさがす ── 打つそばから、あてはまる行だけ残します
	   （2026/09/23 ユーザー「管理者として見にくいから、なんかよい方法ない？」） */
	jQuery(function ($) {

		var $in  = $('#ymkrf-find');
		var $hit = $('.ymkrf-find__hit');
		if (!$in.length) return;

		$in.on('input', function () {

			var q = $.trim($(this).val()).toLowerCase();
			var n = 0;

			$('.ymkrf-areas tbody tr').each(function () {
				var ok = (q === '') || ($(this).data('find') || '').toString().toLowerCase().indexOf(q) !== -1;
				$(this).toggle(ok);
				if (ok) n++;
			});

			/* 中身が無くなった枠は、うすくします */
			$('.ymkrf-areas__col').each(function () {
				var has = $(this).find('tbody tr:visible').length > 0;
				$(this).css('opacity', has ? 1 : 0.35);
			});

			$hit.text(q === '' ? '' : n + '件');
		});
	});
	</script>
	<?php
} );

/* ------------------------------------------------------------
   「親エリア」は石川県・福井県だけから
   （2026/09/23 ユーザー指示
     「親カテゴリーは石川県、福井県から選択、スラッグの前にもってきて」）
   ------------------------------------------------------------ */
add_filter( 'wp_dropdown_cats', function ( $out, $args ) {

	if ( ! is_admin() ) return $out;

	$tax = isset( $args['taxonomy'] ) ? (array) $args['taxonomy'] : array();
	if ( ! in_array( 'ymkrf_works_area', $tax, true ) ) return $out;
	if ( ! isset( $args['name'] ) || $args['name'] !== 'parent' ) return $out;

	$sel = isset( $args['selected'] ) ? (int) $args['selected'] : 0;

	$html  = '<select name="parent" id="parent" class="postform">';
	$html .= '<option value="-1">（えらんでください）</option>';

	foreach ( array_keys( ymkrf_works_area_prefs() ) as $pref ) {
		$tid = ymkrf_works_area_pref_term( $pref );
		if ( ! $tid ) continue;
		$html .= '<option value="' . (int) $tid . '"' . selected( $sel, $tid, false ) . '>'
		       . esc_html( $pref ) . '</option>';
	}
	$html .= '</select>';

	return $html;
}, 10, 2 );


/* ------------------------------------------------------------
   エリアを追加する画面の手直し

   ・「名前」→「エリア名」
   ・「親エリア」を「スラッグ」の上へ
   ・エリア名を入れると、スラッグ（英字）を自動で入れます
     できあがったURLをその場に出すので、目で見て確かめてから登録できます
   （2026/09/23 ユーザー指示）
   ------------------------------------------------------------ */
add_action( 'admin_footer', function () {

	$s = get_current_screen();
	if ( ! $s || $s->taxonomy !== 'ymkrf_works_area' ) return;

	/* 市町郡 → 英字 の表 */
	$roman = ymkrf_area_order();

	/* 県 → 分類のID（自動でえらぶために使います） */
	$pref = array();
	foreach ( array_keys( ymkrf_works_area_prefs() ) as $p ) {
		$pref[ $p ] = ymkrf_works_area_pref_term( $p );
	}

	/* 市町 → 県 */
	$city2pref = array();
	foreach ( array_keys( $roman ) as $city ) {
		$gun = ymkrf_area_gun();
		$city2pref[ $city ] = isset( $gun[ $city ] ) ? $gun[ $city ][0] : ymkrf_area_pref( $city );
	}
	?>
	<script>
	jQuery(function ($) {

		var ROMAN = <?php echo wp_json_encode( $roman ); ?>;
		var PREF  = <?php echo wp_json_encode( $pref ); ?>;
		var C2P   = <?php echo wp_json_encode( $city2pref ); ?>;

		/* ① 言いかえ */
		$('label[for="tag-name"], label[for="name"]').each(function () {
			if ($.trim($(this).text()) === '名前') $(this).text('エリア名');
		});
		$('.term-name-wrap p').each(function () {
			if ($(this).text().indexOf('サイト上に表示される名前') === 0) {
				/* 2026/09/23 ユーザー指示「県名や町名・字は入れません。削除」 */
				$(this).text('ページに出る市・町の名前です（例：中能登町）。');
			}
		});

		/* ★エリア名の欄は短くして、その横に郡名を置きます
		   （2026/09/23 ユーザー指示） */
		var $nw = $('.term-name-wrap'), $gw = $('.term-ymkrfgun-wrap');
		if ($nw.length && $gw.length) {
			if ($('#tag-name').length) {
				/* 追加の画面は、横にならべます */
				var $row = $('<div class="ymkrf-namerow"></div>').insertBefore($nw);
				$row.append($nw).append($gw);
			} else {
				/* 編集のページは表なので、エリア名のすぐ下に置きます */
				$gw.insertAfter($nw);
			}
		}

		/* ② ならびを　エリア名 → 担当店舗 → スラッグ　に
		   「親エリア」は、えらんだ担当店舗から自動で決まるので出しません。
		   （2026/09/23 ユーザー指示「店舗を選ぶことで親エリアは不要になりました」） */
		var $s = $('.term-slug-wrap');
		$('.term-parent-wrap').hide();

		var $sh = $('.term-ymkrfshops-wrap');
		if ($sh.length && $s.length) $sh.insertBefore($s);

		/* ③ エリア名 → スラッグを自動で */
		var $name = $('#tag-name'), $slug = $('#tag-slug'), $par = $('#parent');
		if (!$name.length || !$slug.length) return;

		var $note = $('<p class="description ymkrf-slugnote"></p>');
		if ($s.length) { $s.append($note); } else { $note.insertAfter($slug); }
		var touched = false;
		$slug.on('input', function () { touched = true; draw(); });

		function draw() {
			var v = $.trim($slug.val());
			if (v === '') { $note.html(''); return; }
			$note.html('登録後のURL： <b>/area/' + $('<div>').text(v).html() + '/</b>');
		}

		/* ------------------------------------------------------------
		   2つの段にします（2026/09/23 ユーザー指示）

		     ① エリア名と担当店舗を入れて ［スラッグを自動生成］
		        → スラッグとURLが出ます
		     ② それでよければ ［エリアを登録］ → できあがり
		   ------------------------------------------------------------ */

		/* ワードプレスの送信ボタンは「エリアを登録」にして、スラッグの下へ
		   （2026/09/23 ユーザー指示） */
		var $sub = $('#addtag p.submit');
		$('#submit').val('エリアを登録');
		$sub.insertAfter($s);

		/* 「スラッグを自動生成」は、スラッグの上に */
		var $make = $(
			'<p class="ymkrf-make" style="margin:1em 0">'
			+ '<button type="button" class="button button-primary" id="ymkrf-make">スラッグを自動生成</button>'
			+ '</p>'
		).insertBefore($s);

		/* 赤字のご注意を、［エリアを登録］の上に */
		$('<p class="ymkrf-warn">'
			+ '※ <b>スラッグを確認してから</b>、エリアを登録してください。<br>'
			+ 'エリアのURL（/area/◯◯/）になります。登録したあとに変えると、'
			+ 'それまでのURLが見られなくなります。'
			+ '</p>').insertBefore($sub);

		/* ★スラッグと［登録］は、はじめから見えるようにしておきます。
		   かくすと「スラッグが確認できない」ことになるためです。
		   （2026/09/23 ユーザー「スラッグ確認できないよ？」） */

		$('#ymkrf-make').on('click', function () {

			var n = $.trim($name.val());
			if (n === '') {
				window.alert('エリア名を入れてください。');
				$name.trigger('focus');
				return;
			}

			/* ボタンを押したときは、かならず作りなおします */
			$slug.val(ROMAN[n] ? ROMAN[n] : $.trim($slug.val()));
			touched = false;
			draw();

			if ($.trim($slug.val()) === '') {
				$note.html('<b style="color:#b32d2e">「' + $('<div>').text(n).html()
					+ '」は表にありません。スラッグを英字で入れてください（例：nakanoto）</b>');
				$slug.trigger('focus');
			}
		});

		/* エリア名を打つそばから、スラッグとURLを出します */
		$name.on('input', function () {
			var n = $.trim($name.val());
			if (!touched) $slug.val(ROMAN[n] ? ROMAN[n] : '');
			draw();
		});

		/* ［登録］のあとは、一覧に出るよう画面を読みなおします */
		$('#submit').on('click', function () {
			if ($.trim($slug.val()) === '') {
				window.alert('スラッグ（URLに使う英字）を入れてください。');
				$slug.trigger('focus');
				return false;
			}
			$(document).one('ajaxComplete', function () {
				setTimeout(function () { location.reload(); }, 400);
			});
		});
	});
	</script>
	<?php
} );


/* ============================================================
   部位の画面を、エリアと同じ作りにします
   （2026/09/23 ユーザー指示「施工事例の部位も同じような仕組みにして」）

   ・画面の言葉を「カテゴリー」から「部位」に
   ・「説明」と「親」の欄は出しません
   ・部位名を入れると、スラッグ（英字）を自動で作ります
   ・一覧は「水まわり」「家まわり・外まわり」の2つの枠に分けます
   ・削除は編集ページでおこないます
   ============================================================ */

/** 一覧の枠分け（左：水まわり ／ 右：家まわり・外まわり） */
function ymkrf_works_cat_groups() {
	return array(
		'水まわり' => array(
			'kitchen', 'bathroom', 'toilet', 'lavatory',
			'boiler', 'oiltank', 'ecocute', 'cooktop', 'ventilation',
		),
		'家まわり・外まわり' => array(
			'interior', 'renovation', 'window', 'door',
			'exterior', 'carport', 'storage', 'fence',
			'outer-wall', 'repair', 'demolition', 'other',
		),
	);
}

/** 名前 → 英字（部位の表から） */
function ymkrf_works_cat_roman() {
	$out = array();
	foreach ( ymkrf_works_parts_master() as $slug => $v ) {
		if ( ! empty( $v[0] ) ) $out[ $v[0] ] = $slug;
	}
	return $out;
}


/* ------------------------------------------------------------
   一覧を2つの枠で出します（もとの表はかくします）
   ------------------------------------------------------------ */
add_action( 'after-ymkrf_works_cat-table', function () {

	$all = get_terms( array(
		'taxonomy'   => 'ymkrf_works_cat',
		'hide_empty' => false,
	) );
	if ( is_wp_error( $all ) || ! $all ) return;

	$cnt    = function_exists( 'ymkrf_works_cat_counts' ) ? ymkrf_works_cat_counts() : array();
	$groups = ymkrf_works_cat_groups();
	$master = ymkrf_works_parts_master();

	/* 枠ごとに分けます。表に無い部位は、右の枠のいちばん下へ */
	$boxes = array();
	foreach ( array_keys( $groups ) as $g ) $boxes[ $g ] = array();

	foreach ( (array) $all as $t ) {
		$in = '家まわり・外まわり';
		foreach ( $groups as $g => $slugs ) {
			if ( in_array( $t->slug, $slugs, true ) ) { $in = $g; break; }
		}
		$boxes[ $in ][] = $t;
	}

	/* 決めた順（トップページのメニューと同じ順）にならべます */
	foreach ( $boxes as $g => $list ) {
		$order = isset( $groups[ $g ] ) ? $groups[ $g ] : array();
		usort( $list, function ( $a, $b ) use ( $order ) {
			$ia = array_search( $a->slug, $order, true );
			$ib = array_search( $b->slug, $order, true );
			if ( $ia === false ) $ia = 900;
			if ( $ib === false ) $ib = 900;
			if ( $ia === $ib ) return strcmp( $a->name, $b->name );
			return ( $ia < $ib ) ? -1 : 1;
		} );
		$boxes[ $g ] = $list;
	}

	$edit = admin_url( 'edit-tags.php?taxonomy=ymkrf_works_cat&post_type=ymkrf_works' );
	?>
	<style>
	  .taxonomy-ymkrf_works_cat .wp-list-table.tags,
	  .taxonomy-ymkrf_works_cat .tablenav{display:none}
	  .taxonomy-ymkrf_works_cat .term-description-wrap{display:none}

	  .taxonomy-ymkrf_works_cat #col-container{display:block}
	  .taxonomy-ymkrf_works_cat #col-left,
	  .taxonomy-ymkrf_works_cat #col-right{width:100%;float:none;padding:0}
	  .taxonomy-ymkrf_works_cat #col-left{margin-bottom:20px}
	  .taxonomy-ymkrf_works_cat #col-left .form-wrap{max-width:720px}
	</style>
	<?php ymkrf_panel_css(); ?>

	<p class="ymkrf-find">
	  <label for="ymkrf-findcat"><b>部位をさがす</b></label>
	  <input type="search" id="ymkrf-findcat" placeholder="部位名・英字のどちらでも（例：風呂／bathroom）">
	  <span class="ymkrf-find__hit"></span>
	</p>

	<div class="ymkrf-areas">
	  <?php foreach ( $boxes as $g => $list ) : ?>
	    <div class="ymkrf-areas__col">

	      <h2 class="ymkrf-areas__ttl">
	        <?php echo esc_html( $g ); ?><span><?php echo count( $list ); ?>件</span>
	      </h2>

	      <div class="ymkrf-areas__box">
	      <?php if ( ! $list ) : ?>
	        <p class="ymkrf-areas__empty">あてはまる部位はありません。</p>
	      <?php else : ?>
	        <table>
	          <thead>
	          <tr class="ymkrf-areas__head">
	            <th class="ymkrf-areas__name">部位名</th>
	            <th class="ymkrf-areas__num">公開</th>
	            <th class="ymkrf-areas__num">下書き</th>
	            <th class="ymkrf-areas__ops"></th>
	          </tr>
	          </thead>
	          <tbody>
	          <?php foreach ( $list as $t ) :
	            $c    = isset( $cnt[ $t->term_id ] ) ? $cnt[ $t->term_id ] : array( 'pub' => 0, 'other' => 0 );
	            $find = $t->name . ' ' . $t->slug;
	            $new  = ! isset( $master[ $t->slug ] );
	          ?>
	            <tr data-find="<?php echo esc_attr( $find ); ?>">
	              <td class="ymkrf-areas__name">
	                <?php echo esc_html( $t->name ); ?>
	                <?php if ( $new ) : ?><span class="ymkrf-areas__flag">表に無い部位</span><?php endif; ?>
	                <small><?php echo esc_html( $t->slug ); ?></small>
	              </td>
	              <td class="ymkrf-areas__num"><b><?php echo number_format( (int) $c['pub'] ); ?></b></td>
	              <td class="ymkrf-areas__num"><?php echo number_format( (int) $c['other'] ); ?></td>
	              <td class="ymkrf-areas__ops">
	                <a href="<?php echo esc_url( add_query_arg( array( 'action' => 'edit', 'tag_ID' => $t->term_id ), $edit ) ); ?>">編集</a>
	              </td>
	            </tr>
	          <?php endforeach; ?>
	          </tbody>
	        </table>
	      <?php endif; ?>
	      </div>

	    </div>
	  <?php endforeach; ?>
	</div>

	<p class="description" style="margin-top:10px">
	  「公開」「下書き」は、その部位が付いている施工事例の数です。
	</p>

	<script>
	jQuery(function ($) {
		var $in = $('#ymkrf-findcat'), $hit = $('.ymkrf-find__hit');
		if (!$in.length) return;
		$in.on('input', function () {
			var q = $.trim($(this).val()).toLowerCase(), n = 0;
			$('.ymkrf-areas tbody tr').each(function () {
				var ok = (q === '') || ($(this).data('find') || '').toString().toLowerCase().indexOf(q) !== -1;
				$(this).toggle(ok);
				if (ok) n++;
			});
			$('.ymkrf-areas__col').each(function () {
				$(this).css('opacity', $(this).find('tbody tr:visible').length ? 1 : 0.35);
			});
			$hit.text(q === '' ? '' : n + '件');
		});
	});
	</script>
	<?php
} );


/* ------------------------------------------------------------
   部位を追加する画面の手直し（エリアと同じ流れにします）
   ------------------------------------------------------------ */
add_action( 'admin_footer', function () {

	$s = get_current_screen();
	if ( ! $s || $s->taxonomy !== 'ymkrf_works_cat' ) return;

	$roman = ymkrf_works_cat_roman();
	?>
	<script>
	jQuery(function ($) {

		var ROMAN = <?php echo wp_json_encode( $roman ); ?>;

		/* ① 言いかえ */
		$('label[for="tag-name"], label[for="name"]').each(function () {
			if ($.trim($(this).text()) === '名前') $(this).text('部位名');
		});
		$('.term-name-wrap p').each(function () {
			if ($(this).text().indexOf('サイト上に表示される名前') === 0) {
				$(this).text('ページに出る部位の名前です（例：キッチン）。');
			}
		});

		/* ② 「親」は使いません */
		var $s = $('.term-slug-wrap');
		$('.term-parent-wrap').hide();

		var $name = $('#tag-name'), $slug = $('#tag-slug');
		if (!$name.length || !$slug.length) return;

		var $note = $('<p class="description ymkrf-slugnote"></p>');
		if ($s.length) { $s.append($note); } else { $note.insertAfter($slug); }
		var touched = false;
		$slug.on('input', function () { touched = true; draw(); });

		function draw() {
			var v = $.trim($slug.val());
			if (v === '') { $note.html(''); return; }
			$note.html('登録後のURL： <b>/works/' + $('<div>').text(v).html() + '/</b>');
		}

		/* ③ ボタン */
		var $sub = $('#addtag p.submit');
		$('#submit').val('部位を登録');
		$sub.insertAfter($s);

		$('<p class="ymkrf-make" style="margin:1em 0">'
			+ '<button type="button" class="button button-primary" id="ymkrf-makecat">スラッグを自動生成</button>'
			+ '</p>').insertBefore($s);

		$('<p class="ymkrf-warn">'
			+ '※ <b>スラッグを確認してから</b>、部位を登録してください。<br>'
			+ '部位のURL（/works/◯◯/）になります。登録したあとに変えると、'
			+ 'それまでのURLが見られなくなります。'
			+ '</p>').insertBefore($sub);

		$('#ymkrf-makecat').on('click', function () {
			var n = $.trim($name.val());
			if (n === '') { window.alert('部位名を入れてください。'); $name.trigger('focus'); return; }
			$slug.val(ROMAN[n] ? ROMAN[n] : $.trim($slug.val()));
			touched = false;
			draw();
			if ($.trim($slug.val()) === '') {
				$note.html('<b style="color:#b32d2e">「' + $('<div>').text(n).html()
					+ '」は表にありません。スラッグを英字で入れてください（例：kitchen）</b>');
				$slug.trigger('focus');
			}
		});

		$name.on('input', function () {
			var n = $.trim($name.val());
			if (!touched) $slug.val(ROMAN[n] ? ROMAN[n] : '');
			draw();
		});

		$('#submit').on('click', function () {
			if ($.trim($slug.val()) === '') {
				window.alert('スラッグ（URLに使う英字）を入れてください。');
				$slug.trigger('focus');
				return false;
			}
			$(document).one('ajaxComplete', function () {
				setTimeout(function () { location.reload(); }, 400);
			});
		});
	});
	</script>
	<?php
} );


add_action( 'add_meta_boxes', function () {
	/* もとの簡単な入力欄は使いません（この下の詳しいものに差しかえます） */
	remove_meta_box( 'ymkrf_works_box', 'ymkrf_works', 'side' );

	/* 「部位」は施工データの中に入れましたので、右側の同じ箱は消します */
	remove_meta_box( 'ymkrf_works_catdiv', 'ymkrf_works', 'side' );

	/* 「エリア」も施工データの中に入れました（2026/09/23 ユーザー指示
	   「施工エリアをお客様の前に、全エリアから選択できるように」）。
	   右側の箱を残すと二重に入って、矢田町のような町名が混ざるもとになります。 */
	remove_meta_box( 'ymkrf_works_areadiv', 'ymkrf_works', 'side' );

	/* アイキャッチ画像（＝After写真）も、Before写真と横に並べて入れられるようにしたので
	   右側の箱は消します。まちがえて別々の写真が入るのを防ぐためです。 */
	remove_meta_box( 'postimagediv', 'ymkrf_works', 'side' );

	add_meta_box( 'ymkrf_works_data', '施工データ', 'ymkrf_works_metabox', 'ymkrf_works', 'normal', 'high' );
}, 20 );

/* ------------------------------------------------------------
   1-c. 写真（Before・施工中・After）
        それぞれ5枚まで入れられます。
        1枚目が代表の写真で、Before1枚目とAfter1枚目で
        「左右に動かして見くらべる」表示を作ります。
   ------------------------------------------------------------ */
define( 'YMKRF_PHOTO_MAX', 5 );

/** 写真のまとまり。before / during / after */
function ymkrf_works_photo_keys() {
	return array(
		'before' => array( '_ymkrf_before_imgs', 'Before（施工前）' ),
		'during' => array( '_ymkrf_during_imgs', '施工中' ),
		'after'  => array( '_ymkrf_after_imgs',  'After（施工後）' ),
	);
}

/** 写真のID（配列）。むかしの1枚だけの入れかたも読みます */
function ymkrf_works_photos( $post_id, $which ) {
	$keys = ymkrf_works_photo_keys();
	if ( ! isset( $keys[ $which ] ) ) return array();

	$v   = (string) get_post_meta( $post_id, $keys[ $which ][0], true );
	$ids = array_values( array_filter( array_map( 'intval', explode( ',', $v ) ) ) );

	/* まだ新しい入れかたにしていない記事のために */
	if ( ! $ids ) {
		if ( $which === 'before' ) {
			$one = (int) get_post_meta( $post_id, '_ymkrf_before_img', true );
			if ( $one ) $ids = array( $one );
		} elseif ( $which === 'after' ) {
			$one = (int) get_post_thumbnail_id( $post_id );
			if ( $one ) $ids = array( $one );
		}
	}

	/* 消された写真は出しません */
	$out = array();
	foreach ( $ids as $id ) {
		if ( get_post_type( $id ) === 'attachment' ) $out[] = $id;
	}
	return array_slice( array_values( array_unique( $out ) ), 0, YMKRF_PHOTO_MAX );
}

/** 写真をしまいます。1枚目はBefore写真／アイキャッチにも入れます */
function ymkrf_works_photos_save( $post_id, $which, $ids ) {
	$keys = ymkrf_works_photo_keys();
	if ( ! isset( $keys[ $which ] ) ) return;

	$ids = array_slice( array_values( array_unique( array_filter( array_map( 'intval', (array) $ids ) ) ) ),
	                    0, YMKRF_PHOTO_MAX );
	update_post_meta( $post_id, $keys[ $which ][0], implode( ',', $ids ) );

	if ( $which === 'before' ) {
		update_post_meta( $post_id, '_ymkrf_before_img', $ids ? (int) $ids[0] : 0 );
	} elseif ( $which === 'after' ) {
		if ( $ids ) set_post_thumbnail( $post_id, (int) $ids[0] );
		else        delete_post_thumbnail( $post_id );
	}
}

/**
 * 写真をえらぶ欄（5枚まで）
 * $which … before / during / after
 */
function ymkrf_works_photo_field( $which, $label, $note, $post_id ) {

	$keys = ymkrf_works_photo_keys();
	$name = $keys[ $which ][0];
	$ids  = ymkrf_works_photos( $post_id, $which );
	$dom  = 'ymkrf-ph-' . $which;

	$data = array();
	foreach ( $ids as $i ) {
		$u = wp_get_attachment_image_url( $i, 'medium' );
		if ( $u ) $data[] = array( 'id' => (int) $i, 'url' => $u );
	}
	?>
	<div class="ymkrf-photo" data-which="<?php echo esc_attr( $which ); ?>">
	  <p class="ymkrf-photo__ttl">
	    <?php echo esc_html( $label ); ?>
	    <span class="ymkrf-photo__count" id="<?php echo esc_attr( $dom ); ?>-count"></span>
	  </p>
	  <div class="ymkrf-photo__list" id="<?php echo esc_attr( $dom ); ?>-list"></div>
	  <input type="hidden" id="<?php echo esc_attr( $dom ); ?>" name="<?php echo esc_attr( $name ); ?>"
	         value="<?php echo esc_attr( implode( ',', $ids ) ); ?>">
	  <p class="ymkrf-photo__btns">
	    <button type="button" class="button button-primary ymkrf-photo__pick"
	            data-target="<?php echo esc_attr( $dom ); ?>"
	            data-title="<?php echo esc_attr( $label . 'の写真を登録' ); ?>">写真を登録</button><?php /* 「写真をえらぶ」→「写真を登録」（2026/12/07 ユーザー「写真をえらぶではなく、ここでは登録になります」） */ ?>
	  </p>
	  <p class="description"><?php echo wp_kses_post( $note ); ?></p>
	  <script>
	    window.ymkrfPhotos = window.ymkrfPhotos || {};
	    window.ymkrfPhotos['<?php echo esc_js( $dom ); ?>'] = <?php echo wp_json_encode( $data ); ?>;
	  </script>
	</div>
	<?php
}

function ymkrf_works_metabox( $post ) {
	wp_nonce_field( 'ymkrf_works_save', 'ymkrf_works_nonce' );
	$get = function ( $k, $d = '' ) use ( $post ) {
		$v = get_post_meta( $post->ID, $k, true );
		return ( $v === '' || $v === null ) ? $d : $v;
	};
	$shops = get_terms( array( 'taxonomy' => 'ymkrf_shop', 'hide_empty' => false ) );
	$sel   = array_map( 'intval', array_filter( explode( ',', (string) $get( '_ymkrf_products' ) ) ) );
	$selcl = ymkrf_works_catlinks( $post->ID );


	$parts    = ymkrf_works_part_terms();
	$partsel  = wp_get_object_terms( $post->ID, 'ymkrf_works_cat', array( 'fields' => 'ids' ) );
	if ( is_wp_error( $partsel ) ) $partsel = array();
	$partsel  = array_map( 'intval', (array) $partsel );

	$pgroups  = ymkrf_works_prod_groups();

	/* 営業をしない人（本部の事務など）は、ここには出しません */
	$staffs   = function_exists( 'ymkrf_staff_sales_list' ) ? ymkrf_staff_sales_list() : array();
	/* 営業担当。数字ならスタッフの記事、「shop-tazuruhama」ならお店そのものです */
	$staffraw = trim( (string) $get( '_ymkrf_staff' ) );
	$staffcur = ( strpos( $staffraw, 'shop-' ) === 0 ) ? 0 : (int) $staffraw;
	$items    = ymkrf_works_items_text( $post->ID );
	?>
	<div class="ymkrf-works">
	  <table class="form-table ymkrf-works__table">

	    <tr>
	      <th>案件番号 <span class="ymkrf-need">必須</span></th>
	      <td>
	        <input type="text" name="_ymkrf_case_no" value="<?php echo esc_attr( $get( '_ymkrf_case_no' ) ); ?>" class="regular-text"
	               placeholder="例：2604-0180（2つ以上はカンマで区切る）">
	        <?php /* 説明文は消してシンプルに（2026/12/07 ユーザー「URLの後半になります…お客様の声と同じ番号を…などは削除してシンプルにして」）。
	                 しくみは同じ：URLの後半になる／お客様の声と同じ番号で相互リンク／2つ以上はカンマ区切りで、URLは最初の番号 */ ?>
	      </td>
	    </tr>

	    <tr>
	      <th>工事費 <span class="ymkrf-need">必須</span></th>
	      <td>
	        <input type="text" name="_ymkrf_price" value="<?php echo esc_attr( $get( '_ymkrf_price' ) ); ?>" class="regular-text"
	               placeholder="例：128万円（工事費込み・税込）">
	      </td>
	    </tr>

	    <tr>
	      <th>工期 <span class="ymkrf-need">必須</span></th>
	      <td><input type="text" name="_ymkrf_period" value="<?php echo esc_attr( $get( '_ymkrf_period' ) ); ?>" class="regular-text"
	                 placeholder="例：3日"></td>
	    </tr>

	    <tr>
	      <th>完工時期 <span class="ymkrf-need">必須</span></th>
	      <td>
	        <input type="text" name="_ymkrf_done" value="<?php echo esc_attr( $get( '_ymkrf_done' ) ); ?>" class="regular-text"
	               placeholder="例：2026年7月">
	        <p class="description">日にちまでは出しません。年月だけにしておくと、お客様が特定されにくくなります。</p>
	      </td>
	    </tr>

	    <?php /* 施工エリア（2026/09/23 追加）。
	             ここでえらんだ市町が、そのまま題名とURLの地域になります。 */ ?>
	    <tr>
	      <th>施工エリア <span class="ymkrf-need">必須</span></th>
	      <td>
	        <?php $areacur = ymkrf_works_area_name( $post->ID ); ?>
	        <select name="_ymkrf_areapick" id="ymkrf-area-sel">
	          <option value="">（えらんでください）</option>
	          <?php
	          $hit = ( $areacur === '' );
	          foreach ( ymkrf_works_area_choices() as $pref => $cities ) : ?>
	            <optgroup label="<?php echo esc_attr( $pref ); ?>">
	              <?php foreach ( $cities as $city ) :
	                /* ★ここは $sel という名前を使わないでください（2026/10/13 不具合を修正）★
	                   $sel は上で「えらんである商品の一覧（配列）」として使っています。
	                   ここで true/false を入れて上書きしていたため、下の商品の欄で
	                   in_array() がこわれ、施工事例 2201-0321 などの編集画面が
	                   「重大なエラー」で開けなくなっていました。 */
	                $area_on = ( $city === $areacur );
	                if ( $area_on ) $hit = true; ?>
	                <option value="<?php echo esc_attr( $city ); ?>" <?php selected( $area_on ); ?>>
	                  <?php echo esc_html( $city ); ?></option>
	              <?php endforeach; ?>
	            </optgroup>
	          <?php endforeach; ?>
	          <option value="__other__" <?php selected( ! $hit ); ?>>その他のエリア（一覧にないとき）</option>
	        </select>

	        <button type="button" class="button" id="ymkrf-area-load">登録したエリアを読みこむ</button>
	        <span id="ymkrf-area-done" class="ymkrf-area__done" style="display:none"></span>

	        <p class="description">
	          お客様のお住まいの<b>市・町</b>をえらんでください。<br>
	          題名（○○市 Y様）と、地域ごとのページ（/area/○○/）は、ここから作られます。
	        </p>
	        <p class="description ymkrf-area__note" id="ymkrf-area-note"
	           style="<?php echo $hit ? 'display:none' : ''; ?>">
	          <b>「その他のエリア」をえらぶと、エリアの登録画面が別の画面で開きます。</b><br>
	          そちらで市町を登録したら、この画面にもどって
	          <b>［登録したエリアを読みこむ］</b>を押してください。
	          いま入力中の内容はそのままで、一覧に追加されます。<br>
	          町名・字（あざ）ではなく、かならず<b>市・町の名前</b>で登録してください。
	          （例：○ 七尾市　／　× 矢田町）<br>
	          <a href="<?php echo esc_url( admin_url( 'edit-tags.php?taxonomy=ymkrf_works_area&post_type=ymkrf_works' ) ); ?>"
	             target="_blank" rel="noopener" id="ymkrf-area-open">エリアの登録画面をひらく</a>
	        </p>
	      </td>
	    </tr>

	    <tr>
	      <th>お客様 <span class="ymkrf-need">必須</span></th>
	      <td>
	        <input type="text" name="_ymkrf_initial" value="<?php echo esc_attr( $get( '_ymkrf_initial' ) ); ?>"
	               class="small-text" style="width:6em" maxlength="2" placeholder="例：Y"> 様<?php /* 例の文字が切れないよう少し広く（2026/12/07） */ ?>
	      </td>
	    </tr>

	    <tr>
	      <th>担当した店舗 <span class="ymkrf-need">必須</span></th>
	      <td>
	        <?php $cur = (string) $get( '_ymkrf_shop' );
	        /* 「すべて」の人でなければ、自分の所属店舗だけえらべます（2026/10/29 ユーザー「その人が所属している店舗のみの
	           修正もしくは新規のみに限定」）。ほかのお店をえらぶと、保存したあと直せなくなるためです */
	        $ymkrf_mine = null;
	        if ( ! current_user_can( 'manage_options' ) && function_exists( 'ymkrf_staff_get_shops' ) ) {
	          $ymkrf_sid  = (int) get_user_meta( get_current_user_id(), 'ymkrf_staff_post', true );
	          $ymkrf_mine = $ymkrf_sid ? (array) ymkrf_staff_get_shops( $ymkrf_sid ) : array();
	          if ( in_array( 'kouji', $ymkrf_mine, true ) ) $ymkrf_mine = null;   /* 工事部は全店（2026/11/03） */
	        } ?>
	        <select name="_ymkrf_shop" id="ymkrf-shop-sel">
	          <option value="">（えらんでください）</option>
	          <?php if ( ! is_wp_error( $shops ) ) foreach ( (array) $shops as $sh ) :
	            if ( is_array( $ymkrf_mine ) && ! in_array( $sh->slug, $ymkrf_mine, true ) && $sh->slug !== $cur ) continue; ?>
	            <option value="<?php echo esc_attr( $sh->slug ); ?>" <?php selected( $cur, $sh->slug ); ?>>
	              <?php echo esc_html( $sh->name ); ?></option>
	          <?php endforeach; ?>
	        </select>
	      </td>
	    </tr>

	    <tr>
	      <th>営業担当 <span class="ymkrf-need">必須</span></th>
	      <td>
	        <?php if ( $staffs ) : ?>
	          <?php
	          /* 画面に出すための一覧をつくります（JavaScriptで組み立てます） */
	          $slist = $staffs;
	          /* すでにえらばれている人が一覧に無いとき（あとから外した人など）は、
	             消えてしまわないように足しておきます */
	          if ( $staffcur ) {
	            $has = false;
	            foreach ( $slist as $st ) { if ( (int) $st->ID === $staffcur ) { $has = true; break; } }
	            if ( ! $has ) {
	              $sp = get_post( $staffcur );
	              if ( $sp && $sp->post_type === 'ymkrf_staff' ) $slist[] = $sp;
	            }
	          }
	          /* 並び順：店舗の順 → その店舗の中で、施工事例の登録が多い順（開くたびに数えなおし）→ 役職 → よみがな（2026/12/17） */
	          if ( function_exists( 'ymkrf_staff_sort_by_count' ) ) $slist = ymkrf_staff_sort_by_count( $slist, 'ymkrf_works' );
	          $sdata = array();

	          /* いちばん上に「お店が担当」をならべます。
	             担当された方が退職されて、お名前をえらべないときに使います。
	             お客様のページには「田鶴浜店が担当しました」と出ます。
	             （2026/09/07 ユーザー要望） */
	          foreach ( ymkrf_staff_shops() as $ssl => $snm ) {
	            $sdata[] = array(
	              'id'     => 'shop-' . $ssl,
	              'name'   => $snm,
	              'shop'   => $ssl,
	              'sname'  => '',
	              'role'   => 'お店が担当',
	              'isshop' => 1,
	            );
	          }

	          foreach ( $slist as $st ) {
	            $sdata[] = array(
	              'id'     => (int) $st->ID,
	              'name'   => (string) get_the_title( $st ),
	              'shop'   => (string) get_post_meta( $st->ID, '_ymkrf_staff_shop', true ),
	              /* 兼任の店舗もふくめた所属店舗ぜんぶ（2026/12/03 金沢田上店の兼任スタッフが出なかった件） */
	              'shops'  => function_exists( 'ymkrf_staff_get_shops' ) ? ymkrf_staff_get_shops( $st->ID ) : array(),
	              'sname'  => (string) ymkrf_staff_shop_name( $st->ID ),
	              'role'   => (string) get_post_meta( $st->ID, '_ymkrf_staff_role', true ),
	              'isshop' => 0,
	            );
	          }
	          ?>
	          <div class="ymkrf-pick" id="ymkrf-staff-pick">
	            <input type="hidden" name="_ymkrf_staff" id="ymkrf-staff-val" value="<?php echo esc_attr( $staffraw ); ?>">
	            <button type="button" class="button ymkrf-pick__btn" id="ymkrf-staff-btn">（えらんでください）</button>
	            <div class="ymkrf-pick__menu" id="ymkrf-staff-menu" hidden></div>
	          </div>
	          <script>
	            window.ymkrfStaffList  = <?php echo wp_json_encode( $sdata ); ?>;
	            window.ymkrfStaffOrder = <?php echo wp_json_encode( array_keys( ymkrf_staff_shops() ) ); ?>;
	          </script>
	        <?php endif; ?>
	      </td>
	    </tr>

	    <tr>
	      <th>担当者コメント <span class="ymkrf-need">必須</span></th>
	      <td>
	        <textarea name="_ymkrf_works_comment" rows="4" class="large-text"
	                  placeholder="例：使いやすさを第一に、ご主人の背の高さに合わせて高さを決めました。&#10;工事中もお気づかいいただき、ありがとうございました。"><?php
	          echo esc_textarea( (string) $get( '_ymkrf_works_comment' ) ); ?></textarea>
	        <p class="description">
	          この工事について、担当者からのひとことです。ページの下のほうに、
	          <b>顔写真といっしょに</b>出ます。
	        </p>
	      </td>
	    </tr>

	    <tr>
	      <th>リフォーム<br>箇所 <span class="ymkrf-need">必須</span></th>
	      <td>
	        <?php if ( $parts ) : ?>
	          <div class="ymkrf-works__parts">
	            <?php foreach ( $parts as $pt ) : ?>
	              <?php if ( $pt->slug === 'other' ) :
	                /* 2026/12/07 ユーザー「その他のリフォーム箇所の箇所不要、リフォームした箇所のその他にチェック欄ではなく入力欄作って」
	                   → 「その他」はチェックの代わりに入力欄。書いた中身は今までどおり _ymkrf_work_items（ページの「工事の内容」の ✓）。
	                   ・2つ以上は「、」で区切る。長くなると欄が横に伸びる（札の幅をこえたら2マス・3マス…と広がる）
	                   ・書くと「その他」の箇所に自動でチェックが入り、空にするとはずれる（チェックは見えない）
	                   ・★さわらずに保存したときは、今の中身もチェックも変えません（入力したときだけ name が付いて送られる） */
	                $oth_on   = in_array( (int) $pt->term_id, $partsel, true );
	                $oth_list = array_values( array_filter( array_map( 'trim', preg_split( '/\R/u', (string) $items ) ), 'strlen' ) ); ?>
	                <label class="ymkrf-works__parts-other" id="ymkrf-other-tile">
	                  <input type="checkbox" name="ymkrf_works_cat[]" value="<?php echo (int) $pt->term_id; ?>"
	                         id="ymkrf-other-chk" style="display:none" <?php checked( $oth_on ); ?>>
	                  <span><?php echo esc_html( $pt->name ); ?></span>
	                  <input type="text" id="ymkrf-other-in" class="ymkrf-works__other-in"
	                         value="<?php echo esc_attr( implode( '、', $oth_list ) ); ?>" placeholder="例：網戸の張りかえ">
	                </label>
	              <?php else : ?>
	              <label>
	                <input type="checkbox" name="ymkrf_works_cat[]" value="<?php echo (int) $pt->term_id; ?>"
	                  <?php checked( in_array( (int) $pt->term_id, $partsel, true ) ); ?>>
	                <span><?php echo esc_html( $pt->name ); ?></span>
	              </label>
	              <?php endif; ?>
	            <?php endforeach; ?>
	          </div>
	          <p class="description">
	            いくつでもえらべます。「その他」は書くだけでOK（2つ以上は「、」で区切る）。<?php /* 「いちばん上でチェックした箇所が、URLになります（例…）」は、ややこしいので消した（2026/12/07 ユーザー指示）。しくみは同じ */ ?>
	          </p>
	        <?php else : ?>
	          <p class="description">項目がまだ作られていません。</p>
	        <?php endif; ?>
	      </td>
	    </tr>

	    <?php /* 「その他のリフォーム箇所」の行は消した（2026/12/07 ユーザー「その他のリフォーム箇所の箇所不要」）。
	             上の「リフォームした箇所」の「その他」の入力欄に入れる */ ?>
	    <script>
	    jQuery(function ($) {
	      var $tile = $('#ymkrf-other-tile'), $in = $('#ymkrf-other-in'), $chk = $('#ymkrf-other-chk');
	      if (!$in.length) return;
	      var $grid = $tile.parent();
	      var $m = $('<span>').css({ position: 'absolute', visibility: 'hidden', whiteSpace: 'pre', left: -9999, top: 0 }).appendTo('body');
	      function fit() {   /* 書いた長さに合わせて、札を2マス・3マス…と広げる */
	        $m.css('font', $in.css('font')).text($in.val() || $in.attr('placeholder') || '');
	        var need = Math.ceil($m.width()) + 30;              /* 入力欄に要る幅 */
	        var cols = $grid.css('grid-template-columns').split(' ').length || 1;
	        var colw = ($grid.width() - 14 * (cols - 1)) / cols;
	        var lab  = $tile.find('span').outerWidth(true) + 40; /* 「その他」の文字と余白 */
	        var span = Math.min(cols, Math.max(1, Math.ceil((need + lab) / colw)));
	        $tile.css('grid-column', span >= cols ? '1 / -1' : 'span ' + span);
	      }
	      $in.on('input', function () {
	        $in.attr('name', '_ymkrf_work_items_one');          /* さわったときだけ送る */
	        $chk.prop('checked', $.trim($in.val()) !== '');
	        fit();
	      });
	      $in.on('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });  /* Enter で保存されないように */
	      $tile.on('click', function (e) { if (e.target !== $in[0]) { e.preventDefault(); $in.trigger('focus'); } });
	      fit(); $(window).on('resize', fit);
	    });
	    </script>

	    <tr>
	      <th>写真 <span class="ymkrf-need">必須</span><br><small style="font-weight:400;color:#646970">BeforeとAfter</small></th>
	      <td>
	        <div class="ymkrf-photos">
	          <?php
	          ymkrf_works_photo_field( 'before', 'Before（施工前）',
	            '工事にとりかかる前の写真です。', $post->ID );
	          ymkrf_works_photo_field( 'during', '施工中',
	            '工事のとちゅうの様子です。無くてもかまいません。', $post->ID );
	          ymkrf_works_photo_field( 'after', 'After（施工後）',
	            '仕上がりの写真です。', $post->ID );
	          ?>
	        </div>
	        <p class="description">
	          それぞれ<b>5枚まで</b>登録できます。まとめて登録できます。<br>
	          <b>1枚目がいちばん大事な写真</b>です。BeforeとAfterの1枚目を
	          ページのいちばん上に出し、<b>Afterの1枚目が一覧に出ます</b>。<br>
	          写真の上の <b>◀ ▶</b> で順番を入れかえ、<b>×</b> ではずせます。
	        </p>
	        <?php $ymkrf_bav = (string) get_post_meta( $post->ID, '_ymkrf_ba_view', true );
	              if ( ! in_array( $ymkrf_bav, array( 'stack', 'slider' ), true ) ) $ymkrf_bav = 'pair'; ?>
	        <fieldset style="margin-top:10px;padding:10px 12px;border:1px solid #dcdcde;border-radius:6px;background:#fff">
	          <b>BeforeとAfterの見せかた</b>
	          <span style="color:#646970">（ならべるときは、写真を切らずに全体を出します）</span><br>
	          <label style="display:inline-block;margin:6px 18px 0 0">
	            <input type="radio" name="_ymkrf_ba_view" value="pair" <?php checked( $ymkrf_bav, 'pair' ); ?>>
	            横にならべる（Before → After）</label>
	          <label style="display:inline-block;margin:6px 18px 0 0">
	            <input type="radio" name="_ymkrf_ba_view" value="stack" <?php checked( $ymkrf_bav, 'stack' ); ?>>
	            縦にならべる（上がBefore・下がAfter。写真が大きく出ます）</label>
	          <label style="display:inline-block;margin:6px 0 0">
	            <input type="radio" name="_ymkrf_ba_view" value="slider" <?php checked( $ymkrf_bav, 'slider' ); ?>>
	            スライダー（左右に動かして見くらべる）</label>
	          <p class="description" style="margin:6px 0 0">
	            スライダーは、左半分がBefore・右半分がAfterです。<b>同じ場所・同じ向きで撮った写真</b>のときに向いています。
	            新しい商品が写真の左のほうにあると、かくれてしまいます。</p>
	        </fieldset>
	        <?php
	        /* 一覧のカードの写真を、自分で動かす・大きくする（2026/12/24 ユーザー「自分でズームしたり位置を変えたり、調整したい」）
	           見本の写真をドラッグすると位置が、つまみで大きさが変わります。「更新」で一覧に反映されます。 */
	        $ymkrf_prev = ymkrf_works_compare( $post->ID );
	        $ymkrf_cv   = array( 'b' => ymkrf_works_cardview( $post->ID, 'before' ), 'a' => ymkrf_works_cardview( $post->ID, 'after' ) );
	        $ymkrf_bs   = ymkrf_works_photos( $post->ID, 'before' );
	        $ymkrf_as   = ymkrf_works_photos( $post->ID, 'after' );
	        $ymkrf_att  = array( 'b' => $ymkrf_bs ? (int) $ymkrf_bs[0] : 0,
	                             'a' => $ymkrf_as ? (int) $ymkrf_as[0] : (int) get_post_thumbnail_id( $post->ID ) );
	        $ymkrf_zmin = array( 'b' => ymkrf_works_card_zmin( $ymkrf_att['b'] ), 'a' => ymkrf_works_card_zmin( $ymkrf_att['a'] ) );
	        $ymkrf_rr   = array( 'b' => ymkrf_works_card_r( $ymkrf_att['b'] ), 'a' => ymkrf_works_card_r( $ymkrf_att['a'] ) );
	        ?>
	        <fieldset class="ymkrf-cardedit" style="margin-top:10px;padding:10px 12px;border:1px solid #dcdcde;border-radius:6px;background:#fff">
	          <b>見出しの写真</b>
	          <span style="color:#646970">（一覧ページなどの小さいカードは、左半分にBefore・右半分にAfterが出ます）</span>
	          <?php foreach ( array( 'b', 'a' ) as $ymkrf_k ) : ?>
	            <input type="hidden" name="_ymkrf_card_<?php echo esc_attr( $ymkrf_k ); ?>"
	                   value="<?php echo esc_attr( implode( ',', $ymkrf_cv[ $ymkrf_k ] ) ); ?>">
	          <?php endforeach; ?>
	          <?php if ( $ymkrf_prev && strpos( $ymkrf_prev, 'p-compare--split' ) !== false ) : ?>
	            <?php
	            /* 写真が横長（カードの半分より横に長い）か。横長は1倍のとき上下に動く余地がありません */
	            $ymkrf_wide = array();
	            foreach ( $ymkrf_att as $ymkrf_kk => $ymkrf_aid ) {
	              $ymkrf_wide[ $ymkrf_kk ] = ( $ymkrf_aid ? (float) ymkrf_works_photo_ar( $ymkrf_aid ) : 1.5 ) > ( 2 / 3 ) ? 1 : 0;
	            } ?>
	            <div class="ymkrf-cardprev" data-rb="<?php echo esc_attr( round( $ymkrf_rr['b'], 4 ) ); ?>" data-ra="<?php echo esc_attr( round( $ymkrf_rr['a'], 4 ) ); ?>"
	                 data-wb="<?php echo (int) $ymkrf_wide['b']; ?>" data-wa="<?php echo (int) $ymkrf_wide['a']; ?>"><?php echo $ymkrf_prev; /* phpcs:ignore */ ?></div>
	            <div class="ymkrf-cardctl">
	              <?php foreach ( array( 'b' => 'Before', 'a' => 'After' ) as $ymkrf_k => $ymkrf_l ) : ?>
	                <div class="ymkrf-cardctl__row" data-k="<?php echo esc_attr( $ymkrf_k ); ?>">
	                  <b><?php echo esc_html( $ymkrf_l ); ?></b>
	                  <label>左右
	                    <span class="ymkrf-cardctl__end">左</span>
	                    <input type="range" min="0" max="100" step="1" value="<?php echo esc_attr( $ymkrf_cv[ $ymkrf_k ][0] ); ?>" class="ymkrf-cardctl__x">
	                    <span class="ymkrf-cardctl__end">右</span></label>
	                  <label>上下
	                    <span class="ymkrf-cardctl__end">上</span>
	                    <input type="range" min="0" max="100" step="1" value="<?php echo esc_attr( $ymkrf_cv[ $ymkrf_k ][1] ); ?>" class="ymkrf-cardctl__y">
	                    <span class="ymkrf-cardctl__end">下</span></label>
	                  <label>大きさ
	                    <span class="ymkrf-cardctl__end">引き</span>
	                    <input type="range" min="<?php echo esc_attr( $ymkrf_zmin[ $ymkrf_k ] ); ?>" max="3" step="0.01" value="<?php echo esc_attr( $ymkrf_cv[ $ymkrf_k ][2] ); ?>" class="ymkrf-cardctl__zoom">
	                    <span class="ymkrf-cardctl__end">ズーム</span>
	                    <span class="ymkrf-cardctl__zv"></span></label>
	                  <button type="button" class="button button-small ymkrf-cardctl__reset">もとにもどす</button>
	                  <span class="ymkrf-cardctl__auto" hidden style="color:#b32d2e">動かせるように、大きさを1.2倍にしました</span>
	                </div>
	              <?php endforeach; ?>
	              <p class="description" style="margin:6px 0 0">
	                <b>左右・上下</b>のつまみで、見える位置を動かせます。見本の<b>写真をドラッグ</b>しても動きます。<br>
	                <b>大きさ</b>のつまみで、ズームできます。庭や空が大きいときは、大きくしてから「上下」「左右」で家のほうへ動かしてください。<br>
	                <b>引き</b>へ動かすと、写真の全体が見えるところまで小さくできます（まわりにうすいベージュの余白が出ます）。<br>
	                ※ 1倍のときに、はみ出していない向き（横長の写真の上下など）へ動かすと、自動で1.2倍になって動くようになります。<br>
	                終わったら「<b>更新</b>」を押すと、一覧に反映されます。</p>
	            </div>
	            <style>
	              .ymkrf-cardprev{ width:351px; max-width:100%; margin-top:8px; border:2px solid #e6ded9; border-radius:10px; overflow:hidden; }
	              .ymkrf-cardprev .p-compare{ position:relative; aspect-ratio:4/3; overflow:hidden; user-select:none; touch-action:none; }
	              .ymkrf-cardprev .p-compare__layer{ position:absolute; top:0; bottom:0; overflow:hidden; cursor:grab; }
	              .ymkrf-cardprev .p-compare__layer.is-drag{ cursor:grabbing; }
	              .ymkrf-cardprev .p-compare__layer--before{ left:0; width:var(--pos,50%); background:#f4f1ec; }
	              .ymkrf-cardprev .p-compare__layer--after{ right:0; width:calc(100% - var(--pos,50%)); background:#f4f1ec; }
	              .ymkrf-cardprev .p-compare__layer img{ width:100%; height:100%; display:block; pointer-events:none; -webkit-user-drag:none; }
	              .ymkrf-cardprev .p-compare__layer--before img{ object-fit:var(--fit-b,cover); object-position:var(--fx-b,50%) var(--fy-b,50%);
	                transform:scale(var(--zs-b,1)); transform-origin:var(--fx-b,50%) var(--fy-b,50%); }
	              .ymkrf-cardprev .p-compare__layer--after img{ object-fit:var(--fit-a,cover); object-position:var(--fx-a,50%) var(--fy-a,50%);
	                transform:scale(var(--zs-a,1)); transform-origin:var(--fx-a,50%) var(--fy-a,50%); }
	              .ymkrf-cardprev .p-compare__tag{ position:absolute; top:10px; z-index:3; background:rgba(43,35,32,.82); color:#fff;
	                font-size:11px; font-weight:900; padding:3px 10px; border-radius:999px; pointer-events:none; }
	              .ymkrf-cardprev .p-compare__tag--before{ left:10px; }
	              .ymkrf-cardprev .p-compare__tag--after{ right:10px; background:#fe3301; }
	              .ymkrf-cardprev .p-compare__handle{ position:absolute; top:0; bottom:0; left:var(--pos,50%); width:3px; background:#fff; z-index:4; pointer-events:none; }
	              .ymkrf-cardprev .p-compare__hint{ display:none; }
	              .ymkrf-cardctl__row{ display:flex; align-items:center; gap:14px; margin-top:8px; flex-wrap:wrap; }
	              .ymkrf-cardctl__row > b{ width:4.5em; }
	              .ymkrf-cardctl__row label{ display:flex; align-items:center; gap:6px; }
	              .ymkrf-cardctl__zoom{ width:140px; }
	              .ymkrf-cardctl__x, .ymkrf-cardctl__y{ width:120px; }
	              .ymkrf-cardctl__end{ color:#8c8f94; font-size:12px; }
	              .ymkrf-cardctl__zv{ display:inline-block; width:3.2em; color:#646970; }
	            </style>
	            <script>
	            ( function () {
	              var box = document.querySelector( '.ymkrf-cardprev .p-compare' );
	              if ( ! box ) return;
	              box.removeAttribute( 'data-compare' );
	              box.style.setProperty( '--pos', '50%' );
	              var st = {};
	              function inp( k ) { return document.querySelector( 'input[name="_ymkrf_card_' + k + '"]' ); }
	              function load( k ) {
	                var v = ( inp( k ).value || '50,50,1' ).split( ',' ).map( parseFloat );
	                st[ k ] = { x: isNaN( v[0] ) ? 50 : v[0], y: isNaN( v[1] ) ? 50 : v[1], z: isNaN( v[2] ) ? 1 : v[2] };
	              }
	              function show( k ) {
	                var s = st[ k ];
	                box.style.setProperty( '--fx-' + k, s.x + '%' );
	                box.style.setProperty( '--fy-' + k, s.y + '%' );
	                box.style.setProperty( '--zm-' + k, s.z );
	                var rr = parseFloat( box.parentNode.getAttribute( 'data-r' + k ) ) || 1;
	                box.style.setProperty( '--fit-' + k, s.z >= 1 ? 'cover' : 'contain' );
	                box.style.setProperty( '--zs-' + k, s.z >= 1 ? s.z : Math.max( 1, s.z * rr ) );
	                inp( k ).value = Math.round( s.x ) + ',' + Math.round( s.y ) + ',' + ( Math.round( s.z * 100 ) / 100 );
	                var row = document.querySelector( '.ymkrf-cardctl__row[data-k="' + k + '"]' );
	                if ( row ) {
	                  row.querySelector( '.ymkrf-cardctl__zoom' ).value = s.z;
	                  row.querySelector( '.ymkrf-cardctl__x' ).value = s.x;
	                  row.querySelector( '.ymkrf-cardctl__y' ).value = s.y;
	                  row.querySelector( '.ymkrf-cardctl__zv' ).textContent = ( Math.round( s.z * 10 ) / 10 ) + '倍';
	                }
	              }
	              [ 'b', 'a' ].forEach( function ( k ) { load( k ); show( k ); } );

	              /* 1倍ちょうどだと、横長の写真は上下に、たて長の写真は左右に動く余地がありません。
	                 その向きに動かしたときは、少しだけ（1.2倍に）大きくして動くようにします（2026/12/24 ユーザー「上下、動かない」） */
	              function room( k, axis ) {
	                var wide = box.parentNode.getAttribute( 'data-w' + k ) === '1';
	                var stuck = ( axis === 'y' && wide ) || ( axis === 'x' && ! wide );
	                if ( stuck && st[ k ].z >= 1 && st[ k ].z < 1.2 ) {
	                  st[ k ].z = 1.2;
	                  var row = document.querySelector( '.ymkrf-cardctl__row[data-k="' + k + '"]' );
	                  var n = row && row.querySelector( '.ymkrf-cardctl__auto' );
	                  if ( n ) { n.hidden = false; setTimeout( function () { n.hidden = true; }, 4000 ); }
	                }
	              }

	              /* ドラッグで位置を動かす */
	              [ [ 'b', '.p-compare__layer--before' ], [ 'a', '.p-compare__layer--after' ] ].forEach( function ( pr ) {
	                var k = pr[0], el = box.querySelector( pr[1] );
	                if ( ! el ) return;
	                var sx, sy, s0;
	                el.addEventListener( 'pointerdown', function ( e ) {
	                  e.preventDefault();
	                  el.setPointerCapture( e.pointerId );
	                  el.classList.add( 'is-drag' );
	                  sx = e.clientX; sy = e.clientY; s0 = { x: st[ k ].x, y: st[ k ].y };
	                } );
	                el.addEventListener( 'pointermove', function ( e ) {
	                  if ( ! el.classList.contains( 'is-drag' ) ) return;
	                  if ( Math.abs( e.clientY - sy ) > 4 ) room( k, 'y' );
	                  if ( Math.abs( e.clientX - sx ) > 4 ) room( k, 'x' );
	                  var r = el.getBoundingClientRect(), z = Math.max( 1, st[ k ].z );
	                  /* 写真をつかんで動かす感じ：右へドラッグ → 写真の左のほうが見える */
	                  st[ k ].x = Math.max( 0, Math.min( 100, s0.x - ( e.clientX - sx ) / r.width  * 100 / z ) );
	                  st[ k ].y = Math.max( 0, Math.min( 100, s0.y - ( e.clientY - sy ) / r.height * 100 / z ) );
	                  show( k );
	                } );
	                [ 'pointerup', 'pointercancel' ].forEach( function ( ev ) {
	                  el.addEventListener( ev, function () { el.classList.remove( 'is-drag' ); } );
	                } );
	              } );

	              /* 大きさ・もとにもどす */
	              document.querySelectorAll( '.ymkrf-cardctl__row' ).forEach( function ( row ) {
	                var k = row.getAttribute( 'data-k' );
	                row.querySelector( '.ymkrf-cardctl__zoom' ).addEventListener( 'input', function () {
	                  st[ k ].z = parseFloat( this.value ) || 1; show( k );
	                } );
	                row.querySelector( '.ymkrf-cardctl__x' ).addEventListener( 'input', function () {
	                  room( k, 'x' ); st[ k ].x = parseFloat( this.value ); show( k );
	                } );
	                row.querySelector( '.ymkrf-cardctl__y' ).addEventListener( 'input', function () {
	                  room( k, 'y' ); st[ k ].y = parseFloat( this.value ); show( k );
	                } );
	                row.querySelector( '.ymkrf-cardctl__reset' ).addEventListener( 'click', function () {
	                  st[ k ] = { x: 50, y: 50, z: 1 }; show( k );
	                } );
	              } );
	            } )();
	            </script>
	          <?php else : ?>
	            <p class="description" style="margin-top:8px">※ BeforeとAfterの写真を両方入れて「更新」すると、ここで一覧のカードの写真を調整できるようになります。</p>
	          <?php endif; ?>
	        </fieldset>
	      </td>
	    </tr>

	    <tr>
	      <th>施工した<br>関連商品 <span class="ymkrf-need">必須</span></th><?php /* 「使った商品」から変更（2026/12/07 ユーザー指示） */ ?>
	      <td>
	        <div class="ymkrf-works__pgroups">
	          <?php foreach ( $pgroups as $gk => $g ) : ?>
            <?php $iscl0 = in_array( $gk, ymkrf_works_catlink_groups(), true ); ?>
	            <div class="ymkrf-works__pgroup<?php echo $iscl0 ? ' ymkrf-works__pgroup--one' : ''; ?>">
	              <?php $iscl = in_array( $gk, ymkrf_works_catlink_groups(), true ); ?>
	              <p class="ymkrf-works__pttl">
	                <?php if ( $iscl ) : ?>
	                  <?php /* 品番はえらばないので、見出しの左にチェックを置きます
	                           （2026/09/08 ユーザー指示） */ ?>
	                  <label class="ymkrf-works__pttlchk">
	                    <input type="checkbox" name="_ymkrf_catlink[]"
	                           value="<?php echo esc_attr( $gk ); ?>"
	                      <?php checked( in_array( $gk, $selcl, true ) ); ?>>
	                    <span><?php echo esc_html( $g['label'] ); ?></span>
	                  </label>
	                <?php else : ?>
	                  <?php echo esc_html( $gk === 'other' ? 'その他関連商品' : $g['label'] ); /* 2026/12/07「その他」→「その他関連商品」 */ ?>
	                  <?php if ( $gk !== 'other' ) : ?>
	                    <span class="ymkrf-works__pnum"><?php echo count( $g['items'] ); ?></span>
	                  <?php endif; ?>
	                <?php endif; ?>
	              </p>

	              <?php if ( $iscl ) : ?>
	                <?php /* もし前に品番をえらんであったら、そのまま残します */ ?>
	                <?php foreach ( $g['items'] as $pr ) :
	                  if ( ! in_array( (int) $pr->ID, $sel, true ) ) continue; ?>
	                  <input type="hidden" name="_ymkrf_products[]" value="<?php echo (int) $pr->ID; ?>">
	                <?php endforeach; ?>
	              <?php elseif ( $g['items'] ) : ?>
	                <div class="ymkrf-works__prods">
	                  <?php foreach ( $g['items'] as $pr ) : ?>
	                    <label>
	                      <input type="checkbox" name="_ymkrf_products[]" value="<?php echo (int) $pr->ID; ?>"
	                        <?php checked( in_array( (int) $pr->ID, $sel, true ) ); ?>>
	                      <span><?php
	                        /* 「手洗い付きカウンタートイレ」のまとまりでは、
	                           商品名のうしろの【手洗いカウンター付】は出しません。
	                           見出しに書いてあるので、二重になるためです。
	                           （2026/09/08 ユーザー指示）
	                           ※商品そのものの名前は変えていません。商品ページでは、
	                             手洗いカウンターの有り無しを見分けるのに使っています。 */
	                        $plabel = (string) get_the_title( $pr );
	                        if ( $gk === 'toilet-counter' ) {
	                          $plabel = trim( preg_replace( '/【[^】]*(手洗い|カウンター)[^】]*】/u', '', $plabel ) );
	                        }
	                        echo esc_html( $plabel );
	                      ?></span>
	                    </label>
	                  <?php endforeach; ?>
	                </div>
	              <?php elseif ( $gk !== 'other' ) : ?>
	                <p class="ymkrf-works__pempty">商品ページができたら、ここに出ます。<br>
	                  それまでは、いちばん下の「その他関連商品」に商品名を書いてください。</p>
	              <?php endif; ?>

	              <?php if ( $gk === 'other' ) : ?>
	                <?php
	                /* 2026/12/07 ユーザー「関連ページが無い商品・旧パック・関連ページのURL…この辺りは削除して、その他関連商品 の欄1つだけにして」
	                   → 欄は1つ（1行に1商品。長くなると下に伸びる）。
	                   ★これまでに入れた「旧パック」の印と「関連ページのURL」は消さずに残します（保存のとき、同じ商品名なら引きつぐ。下の保存の処理）。
	                     ページにもこれまでどおり出ます（例：2607-0371 の HE-S37LQS のリンク）。 */
	                $ptall = implode( "\n", array_values( array_filter( array_map( 'trim',
	                  preg_split( '/\R/u', (string) $get( '_ymkrf_product_text' ) ) ),
	                  function ( $v ) { return $v !== ''; } ) ) );
	                ?>
	                <div class="ymkrf-works__ptext">
	                  <textarea name="_ymkrf_ptext_all" id="ymkrf-ptext-all" rows="1" class="ymkrf-works__ptall"
	                            placeholder="例：雨樋修理（2つ以上あるときは改行）"><?php echo esc_textarea( $ptall ); ?></textarea>
	                  <script>
	                  jQuery(function ($) {   /* 書いた行の数に合わせて下に伸ばす */
	                    var t = document.getElementById('ymkrf-ptext-all');
	                    if (!t) return;
	                    function grow() { t.style.height = 'auto'; t.style.height = (t.scrollHeight + 2) + 'px'; }
	                    $(t).on('input', grow); grow();
	                  });
	                  </script>
	                </div>
	              <?php endif; ?>
	            </div>
	          <?php endforeach; ?>
	        </div>
	        <p class="description">チェックすると、ページの下に商品ページへのリンクが出ます（いくつでも可）。</p>
	      </td>
	    </tr>

	  </table>
	</div>
	<?php
}

/* ============================================================
   必須の欄の確かめ（2026/12/07 ユーザー「基本、自動で入れる箇所以外は全て必須にして」）
   必須：案件番号・工事費・工期・完工時期・施工エリア・お客様の頭文字・担当した店舗・営業担当・
         営業担当からのひとこと・リフォームした箇所（1つ以上／「その他」に書くのでも可）・写真の Before と After
   必須でない：タイトル・ディスクリプション（自動）、施工中の写真、施工した関連商品（修理などで無いことがあるため）
   ・「公開」「更新」を押したときだけ確かめます。「下書き保存」は書きかけを残せるように通します。
   ・足りないと、その欄を赤くして、いちばん上に何が足りないかを出します（ポップアップは出しません）。
   ・ブラウザのしかけが動かなかったときの控え：保存のときにも確かめ、まだ公開していない記事は「下書き」にもどして知らせます。
     （すでに公開中の記事は、公開のまま知らせだけ出します。一覧の一括操作・クイック編集は対象外＝取り込んだ施工事例の公開判断をじゃましない）
   ============================================================ */
function ymkrf_works_missing( $post_id ) {
	$miss = array();
	$m = function ( $k ) use ( $post_id ) { return trim( (string) get_post_meta( $post_id, $k, true ) ); };
	if ( $m( '_ymkrf_case_no' ) === '' )        $miss[] = '案件番号';
	if ( $m( '_ymkrf_price' ) === '' )          $miss[] = '工事費';
	if ( $m( '_ymkrf_period' ) === '' )         $miss[] = '工期';
	if ( $m( '_ymkrf_done' ) === '' )           $miss[] = '完工時期';
	if ( ymkrf_works_area_name( $post_id ) === '' ) $miss[] = '施工エリア';
	if ( $m( '_ymkrf_initial' ) === '' )        $miss[] = 'お客様';
	if ( $m( '_ymkrf_shop' ) === '' )           $miss[] = '担当した店舗';
	if ( $m( '_ymkrf_staff' ) === '' )          $miss[] = '営業担当';
	if ( $m( '_ymkrf_works_comment' ) === '' )  $miss[] = '担当者コメント';
	$cats = wp_get_object_terms( $post_id, 'ymkrf_works_cat', array( 'fields' => 'ids' ) );
	if ( is_wp_error( $cats ) || ! $cats )      $miss[] = 'リフォーム箇所';
	/* 施工した関連商品：商品・給湯器などのチェック・その他関連商品のどれか1つ（2026/12/07 ユーザー「施工した関連商品にも必須マーク付けて」） */
	if ( $m( '_ymkrf_products' ) === '' && $m( '_ymkrf_catlink' ) === '' && $m( '_ymkrf_product_text' ) === '' ) $miss[] = '施工した関連商品';
	if ( ! ymkrf_works_photos( $post_id, 'before' ) ) $miss[] = '写真（Before）';
	if ( ! ymkrf_works_photos( $post_id, 'after' ) )  $miss[] = '写真（After）';
	return $miss;
}

/* 公開する前の状態を控えておく（公開中の記事かどうかの見分け） */
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( $post->post_type !== 'ymkrf_works' ) return;
	$GLOBALS['ymkrf_works_prev_status'][ $post->ID ] = $old;
}, 10, 3 );

add_action( 'save_post_ymkrf_works', function ( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( wp_is_post_revision( $post_id ) ) return;
	if ( ! isset( $_POST['ymkrf_works_nonce'] ) ) return;          /* 編集画面から送られたときだけ */
	if ( get_post_status( $post_id ) !== 'publish' ) return;
	$miss = ymkrf_works_missing( $post_id );
	if ( ! $miss ) return;
	$prev = isset( $GLOBALS['ymkrf_works_prev_status'][ $post_id ] ) ? $GLOBALS['ymkrf_works_prev_status'][ $post_id ] : '';
	$GLOBALS['ymkrf_works_need'] = array( 'miss' => $miss, 'draft' => ( $prev !== 'publish' ) );
	if ( $prev === 'publish' ) return;                             /* 公開中のものは、そのまま（知らせだけ） */
	static $busy = false;
	if ( $busy ) return;
	$busy = true;
	wp_update_post( array( 'ID' => $post_id, 'post_status' => 'draft' ) );
	$busy = false;
}, 99 );

add_filter( 'redirect_post_location', function ( $loc, $post_id ) {
	if ( empty( $GLOBALS['ymkrf_works_need'] ) || get_post_type( $post_id ) !== 'ymkrf_works' ) return $loc;
	$n = $GLOBALS['ymkrf_works_need'];
	$loc = add_query_arg( array( 'ymkrf_works_need' => rawurlencode( implode( '／', $n['miss'] ) ), 'ymkrf_works_nd' => $n['draft'] ? 1 : 0 ), $loc );
	if ( $n['draft'] ) $loc = add_query_arg( 'message', 10, $loc );   /* 「下書きを更新しました」 */
	return $loc;
}, 10, 2 );

add_action( 'admin_notices', function () {
	$s = get_current_screen();
	if ( ! $s || $s->post_type !== 'ymkrf_works' || empty( $_GET['ymkrf_works_need'] ) ) return;
	$list = sanitize_text_field( rawurldecode( wp_unslash( $_GET['ymkrf_works_need'] ) ) );
	$dr   = ! empty( $_GET['ymkrf_works_nd'] );
	echo '<div class="notice notice-error"><p><b>' . ( $dr ? 'まだ公開していません（下書きで保存しました）。' : '保存しましたが、入っていない必須の欄があります。' )
	   . '</b><br>入れてください：' . esc_html( $list ) . '</p></div>';
} );

/* 画面の確かめ（公開・更新を押したとき） */
$ymkrf_works_req_js = function () {
	$s = get_current_screen();
	if ( ! $s || $s->post_type !== 'ymkrf_works' ) return;
	?>
	<style>
	  .ymkrf-works__table tr.is-missing th{color:#d63638}
	  .ymkrf-works__table tr.is-missing td input[type=text],
	  .ymkrf-works__table tr.is-missing td textarea,
	  .ymkrf-works__table tr.is-missing td select,
	  .ymkrf-works__table tr.is-missing .ymkrf-pick__btn,
	  .ymkrf-works__table tr.is-missing .ymkrf-works__parts,
	  .ymkrf-works__table tr.is-missing .ymkrf-works__pgroups,
	  .ymkrf-works__table tr.is-missing .ymkrf-photos{outline:2px solid #d63638;outline-offset:2px}
	  #ymkrf-req-box{margin:0 0 12px;padding:10px 14px;border-left:4px solid #d63638;background:#fcf0f1;font-size:13px;line-height:1.8}
	</style>
	<script>
	jQuery(function ($) {
	  var $tbl = $('.ymkrf-works__table');
	  if (!$tbl.length) return;
	  function row(sel) { return $(sel).first().closest('tr'); }
	  function val(sel) { return $.trim(String($(sel).first().val() || '')); }
	  function check() {
	    var miss = [];
	    function need(ok, label, $tr) { if (!ok) { miss.push(label); $tr.addClass('is-missing'); } else { $tr.removeClass('is-missing'); } }
	    $tbl.find('tr').removeClass('is-missing');
	    need(val('[name=_ymkrf_case_no]') !== '', '案件番号', row('[name=_ymkrf_case_no]'));
	    need(val('[name=_ymkrf_price]') !== '', '工事費', row('[name=_ymkrf_price]'));
	    need(val('[name=_ymkrf_period]') !== '', '工期', row('[name=_ymkrf_period]'));
	    need(val('[name=_ymkrf_done]') !== '', '完工時期', row('[name=_ymkrf_done]'));
	    var a = val('#ymkrf-area-sel');
	    need(a !== '', '施工エリア', row('#ymkrf-area-sel'));   /* 「その他のエリア」は、保存のときの確かめにまかせる */
	    need(val('[name=_ymkrf_initial]') !== '', 'お客様', row('[name=_ymkrf_initial]'));
	    need(val('#ymkrf-shop-sel') !== '', '担当した店舗', row('#ymkrf-shop-sel'));
	    need(val('#ymkrf-staff-val') !== '', '営業担当', row('#ymkrf-staff-val'));
	    need(val('[name=_ymkrf_works_comment]') !== '', '担当者コメント', row('[name=_ymkrf_works_comment]'));
	    need($('[name="ymkrf_works_cat[]"]:checked').length > 0 || val('#ymkrf-other-in') !== '', 'リフォーム箇所', row('[name="ymkrf_works_cat[]"]'));
	    need($('[name="_ymkrf_products[]"]:checked').length > 0 || $('[name="_ymkrf_catlink[]"]:checked').length > 0 || val('#ymkrf-ptext-all') !== '',
	         '施工した関連商品', row('.ymkrf-works__pgroups'));
	    var $ph = row('.ymkrf-photos');
	    var bOk = val('[name=_ymkrf_before_imgs]') !== '', aOk = val('[name=_ymkrf_after_imgs]') !== '';
	    if (!bOk) miss.push('写真（Before）');
	    if (!aOk) miss.push('写真（After）');
	    $ph.toggleClass('is-missing', !(bOk && aOk));
	    return miss;
	  }
	  $('#publish').on('click', function (e) {
	    var miss = check();
	    $('#ymkrf-req-box').remove();
	    if (!miss.length) return;
	    e.preventDefault();
	    e.stopImmediatePropagation();
	    $tbl.before('<div id="ymkrf-req-box"><b>まだ公開できません。赤い欄を入れてください。</b><br>' +
	      $('<div>').text(miss.join('／')).html() + '<br><span style="color:#646970">書きかけは「下書きとして保存」で残せます。</span></div>');
	    var $first = $tbl.find('tr.is-missing').first();
	    $('html, body').animate({ scrollTop: ($first.length ? $first : $('#ymkrf-req-box')).offset().top - 120 }, 200);
	  });
	  /* 入れたら赤をはずす */
	  $tbl.on('input change', 'input, textarea, select', function () { if ($('#ymkrf-req-box').length) check(); });
	});
	</script>
	<?php
};
add_action( 'admin_footer-post.php', $ymkrf_works_req_js );
add_action( 'admin_footer-post-new.php', $ymkrf_works_req_js );

/* 写真をえらぶ窓のしぼり込み（施工事例の画面から開いたときだけ。2026/12/07）
   出すのは「この施工事例から入れた写真」と「この施工事例の写真の欄にすでに入っている写真」だけ。
   ほかの写真（商品・お客様の声など）は見えないので、まちがって触ることがありません。
   WordPress は知らない項目を先に捨てるため、$_REQUEST['query'] から読みます */
add_filter( 'ajax_query_attachments_args', function ( $q ) {
	$ctx = isset( $_REQUEST['query']['ymkrf_works_ctx'] ) ? (int) $_REQUEST['query']['ymkrf_works_ctx'] : 0;   /* phpcs:ignore */
	if ( $ctx <= 0 || get_post_type( $ctx ) !== 'ymkrf_works' || ! current_user_can( 'edit_post', $ctx ) ) return $q;
	$ids = get_posts( array( 'post_type' => 'attachment', 'post_status' => 'inherit', 'post_parent' => $ctx,
		'posts_per_page' => -1, 'fields' => 'ids' ) );
	foreach ( array_keys( ymkrf_works_photo_keys() ) as $w ) $ids = array_merge( $ids, (array) ymkrf_works_photos( $ctx, $w ) );
	$th = (int) get_post_thumbnail_id( $ctx );
	if ( $th ) $ids[] = $th;
	$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
	$q['post__in'] = $ids ? $ids : array( 0 );
	unset( $q['post_parent'] );
	return $q;
}, 20 );

/* ディスクリプションの枠は、はじめは閉じておく（2026/12/07 ユーザー「ディスクリプションはデフォルトで閉じておいて」）。
   自動で入るので、ふだんは開かなくてよい。見出しを押せば開いて直せます（開くたびの状態は覚えず、次に開いた画面ではまた閉じた形） */
add_filter( 'postbox_classes_ymkrf_works_postexcerpt', function ( $classes ) {
	if ( ! in_array( 'closed', (array) $classes, true ) ) $classes[] = 'closed';
	return $classes;
} );

/* いちばん下に「公開する（更新する）」「下書きとして保存」のボタン（2026/12/09 ユーザー
   「公開ボタンを一番下に置いた方が施工事例を登録する専任者がわかりやすいと思う」）
   ・押すと右の「公開」の枠のボタンを押したのと同じ（必須の確かめもそのまま効く）。右の枠もそのまま残す
   ・スマホ（850px以下）でも出す（2026/12/09 ユーザー「モバイルでもそうしてほしい」）。
     右の枠（公開・編集した人の記録）も下に来るので、ボタンはそれよりさらに下＝本当のいちばん下に置く（PCも同じ。12/09） */
$ymkrf_works_bottom_btns = function () {
	$s = get_current_screen();
	if ( ! $s || $s->post_type !== 'ymkrf_works' ) return;
	?>
	<style>
	  #ymkrf-bottom-act{display:flex;flex-wrap:wrap;align-items:center;justify-content:flex-end;gap:12px;
	    margin:4px 0 24px;padding:16px 20px;background:#fff;border:1px solid #c3c4c7;border-radius:8px}
	  #ymkrf-bottom-act .ymkrf-bottom-act__note{margin-right:auto;font-size:13px;color:#50575e}
	  #ymkrf-bottom-act .button{min-height:44px;padding:0 22px;font-size:15px}
	  #ymkrf-bottom-act .button-primary{min-width:200px;font-weight:700}
	  #post-body.columns-2 > #ymkrf-bottom-act{order:4;margin:12px 0 24px}
	  @media (max-width:850px){
	    #ymkrf-bottom-act{justify-content:stretch;padding:14px}
	    #ymkrf-bottom-act .ymkrf-bottom-act__note{width:100%;margin:0}
	    #ymkrf-bottom-act .button{flex:1 1 100%;width:100%;min-height:48px;font-size:16px}
	  }
	</style>
	<script>
	jQuery(function ($) {
	  var $pub = $('#publish'), $draft = $('#save-post');
	  if (!$pub.length || !$('#postbox-container-2').length) return;
	  var $bar = $('<div id="ymkrf-bottom-act">' +
	    '<span class="ymkrf-bottom-act__note">入力が終わったら、ここから保存できます。</span></div>');
	  if ($draft.length && $draft.is(':visible')) {
	    $('<button type="button" class="button">').text($draft.val() || '下書きとして保存')
	      .on('click', function () { $draft.trigger('click'); }).appendTo($bar);
	  }
	  $('<button type="button" class="button button-primary">').text(($pub.val() || '公開') === '公開' ? '公開する' : $pub.val())
	    .on('click', function () { $pub.trigger('click'); }).appendTo($bar);
	  /* PCもスマホも、右の枠（公開など）よりも下＝いちばん下 */
	  $('#post-body').append($bar);
	});
	</script>
	<?php
};
/* 2026/12/09 ユーザー「公開の箇所自体を下に持ってこれない？」→ 「公開」の枠そのものをいちばん下に移したので、このボタンは出さない（2つ並ぶため） */
// add_action( 'admin_footer-post.php', $ymkrf_works_bottom_btns );
// add_action( 'admin_footer-post-new.php', $ymkrf_works_bottom_btns );

/* 入力画面をスマホ・PCどちらでも見やすく（2026/12/07 ユーザー「モバイルからもPCからも見えやすくレスポンシブにならない？」）
   ・PC：左の見出しの幅を決めて、右の欄がはみ出さないように（見出しが1文字ずつ縦に折れていたのを直す）
   ・スマホ（782px以下）：見出しを欄の上に。欄は横いっぱい。箇所の札は2列で押しやすく。文字は16px（iPhoneで勝手に拡大しない） */
add_action( 'admin_head', function () {
	$s = get_current_screen();
	if ( ! $s || $s->post_type !== 'ymkrf_works' || $s->base !== 'post' ) return;
	echo '<style>
	  .ymkrf-works__table{table-layout:fixed;width:100%}
	  .ymkrf-works__table th{width:150px;overflow-wrap:anywhere}
	  .ymkrf-works__table td{min-width:0}
	  .ymkrf-works__table td .regular-text,
	  .ymkrf-works__table td select{max-width:100%}
	  .ymkrf-works__parts{grid-template-columns:repeat(auto-fill,minmax(170px,1fr))}
	  @media (max-width:782px){
	    .ymkrf-works__table,.ymkrf-works__table tbody,.ymkrf-works__table tr,
	    .ymkrf-works__table th,.ymkrf-works__table td{display:block;width:auto}
	    .ymkrf-works__table th{padding:16px 0 6px;font-size:14px}
	    .ymkrf-works__table td{padding:0 0 10px}
	    .ymkrf-works__table td input[type=text]:not(.small-text):not(.ymkrf-works__other-in),
	    .ymkrf-works__table td textarea,
	    .ymkrf-works__table td select{width:100%;max-width:100%;font-size:16px}
	    .ymkrf-works__table td input.small-text{font-size:16px}
	    .ymkrf-works__parts{grid-template-columns:repeat(2,minmax(0,1fr));gap:6px 8px}
	    .ymkrf-works__parts label{padding:10px 8px;font-size:14px;grid-template-columns:30px minmax(0,1fr)}
	    .ymkrf-works__prods label{grid-template-columns:30px minmax(0,1fr)}
	    .ymkrf-works__parts label.ymkrf-works__parts-other{grid-column:1 / -1 !important}
	    .ymkrf-works__parts .ymkrf-works__other-in{height:32px;font-size:16px}
	    .ymkrf-works__pgroup{padding:10px}
	    .ymkrf-works__pgroup--one{padding:6px 10px}
	    .ymkrf-pick,.ymkrf-pick__btn{display:block;width:100%;min-width:0}
	    .ymkrf-photos{gap:12px}
	    #ymkrf-title-auto{font-size:12px}
	  }
	  /* 写真をえらぶ窓（施工事例の画面だけ）：保存先の欄・右側の設定・削除や編集のリンクを出さない（2026/12/07） */
	  .post-type-ymkrf_works .media-modal .ymkrf-dest-bar,
	  .post-type-ymkrf_works .media-modal .compat-field-ymkrf_dest,
	  .post-type-ymkrf_works .media-modal .attachment-details .settings,
	  .post-type-ymkrf_works .media-modal .attachment-details .attachment-compat,
	  .post-type-ymkrf_works .media-modal .attachment-details .delete-attachment,
	  .post-type-ymkrf_works .media-modal .attachment-details .trash-attachment,
	  .post-type-ymkrf_works .media-modal .attachment-details .edit-attachment,
	  .post-type-ymkrf_works .media-modal .attachment-details .view-attachment,
	  .post-type-ymkrf_works .media-modal .attachment-details .copy-to-clipboard-container,
	  .post-type-ymkrf_works .media-modal .attachment-details .attachment-info + .setting,
	  .post-type-ymkrf_works .media-modal .media-frame-menu-heading,
	  .post-type-ymkrf_works .media-modal .media-frame-menu{display:none !important}
	  .post-type-ymkrf_works .media-modal .media-frame-title,
	  .post-type-ymkrf_works .media-modal .media-frame-router,
	  .post-type-ymkrf_works .media-modal .media-frame-content,
	  .post-type-ymkrf_works .media-modal .media-frame-toolbar{left:0}
	  /* スマホ：窓を画面いっぱいに。右の詳しい欄は出さず、写真を広く */
	  @media (max-width:782px){
	    .post-type-ymkrf_works .media-modal{top:0;left:0;right:0;bottom:0}
	    /* 右の欄は、アップロード中・エラーの知らせだけを下に小さく出す（くわしい欄は出さない） */
	    .post-type-ymkrf_works .media-modal .media-sidebar{top:auto !important;bottom:64px !important;left:0 !important;right:0 !important;width:auto !important;
	      max-height:30%;padding:8px 12px !important;border-top:1px solid #dcdcde;box-shadow:0 -2px 6px rgba(0,0,0,.06)}
	    .post-type-ymkrf_works .media-modal .media-sidebar .attachment-details{display:none !important}
	    .post-type-ymkrf_works .media-modal .media-sidebar:not(:has(.media-uploader-status:not([style*="display: none"]))):not(:has(.upload-errors li)){display:none !important}
	    .post-type-ymkrf_works .media-modal .attachments-browser .attachments,
	    .post-type-ymkrf_works .media-modal .attachments-browser .uploader-inline,
	    .post-type-ymkrf_works .media-modal .attachments-browser .media-toolbar{right:0 !important}
	    .post-type-ymkrf_works .media-modal .media-toolbar-primary .button{width:100%;height:44px;font-size:16px}
	    .post-type-ymkrf_works .media-modal .media-toolbar-primary{float:none;width:100%}
	    .post-type-ymkrf_works .media-modal .media-toolbar-secondary{display:none}
	    .post-type-ymkrf_works .ymkrf-photo__btns .button{width:100%;height:44px;font-size:15px}
	  }

	  /* 「公開」「編集した人の記録」など右の列を、いちばん下へ（2026/12/07 ユーザー指示）。
	     2026/12/09 ユーザー「PCもモバイルもすべてのもの、施工事例登録の状態は同じにして」→ PCでも同じ1列の並びに：
	     タイトル → ディスクリプション → 施工データ → 公開・編集した人の記録 → いちばん下のボタン */
	  /* （WordPressは画面の幅で columns-1／columns-2 を切りかえるので、どちらでも効くように #post-body に付ける） */
	  #post-body.metabox-holder{display:flex;flex-direction:column;margin-right:0 !important}
	  #post-body.metabox-holder #post-body-content{order:1;float:none;width:100%}
	  #post-body.metabox-holder #postbox-container-2{order:2;float:none;width:100%}
	  #post-body.metabox-holder #postbox-container-1{order:3;float:none;width:100% !important;margin:8px 0 0 !important}
	  #post-body.metabox-holder > br.clear{display:none}
	  /* 「公開」の枠そのものを、いちばん下に（2026/12/09 ユーザー「公開の箇所自体を下に持ってこれない？」）。
	     右の列の中でも「編集した人の記録」などより下に並べる */
	  #post-body.metabox-holder #side-sortables{display:flex;flex-direction:column;min-height:0;width:auto}
	  #post-body.metabox-holder #side-sortables > .postbox{order:1}
	  #post-body.metabox-holder #side-sortables > #submitdiv{order:99;margin-bottom:24px}
	  #submitdiv #publish{min-height:44px;padding:0 28px;font-size:15px;font-weight:700}
	</style>';
}, 20 );

/* 入力画面の見た目 */
add_action( 'admin_head', function () {
	$s = get_current_screen();
	if ( ! $s || $s->post_type !== 'ymkrf_works' ) return;
	echo '<style>
	  .ymkrf-works__table th{width:190px}
	  .ymkrf-works__oldpacknote{margin:6px 0 0;font-size:12px;color:#787c82;line-height:1.7}
	  .ymkrf-works__ptall{width:100%;max-width:520px;min-height:34px;padding:6px 10px;line-height:20px;font-size:14px;resize:vertical;overflow:hidden;box-sizing:border-box}

	  /* リフォームした箇所 */
	  .ymkrf-works__parts{
	    display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));
	    gap:6px 14px;max-width:940px}
	  .ymkrf-works__parts label{
	    display:grid;grid-template-columns:22px 1fr;align-items:center;
	    padding:6px 10px;border:1px solid #dcdcde;border-radius:6px;background:#fff}
	  .ymkrf-works__parts label:hover{border-color:#fe3301}
	  .ymkrf-works__parts input{margin:0}
	  /* リフォームした箇所の「その他」（チェックの代わりに入力欄。2026/12/07） */
	  .ymkrf-works__parts label.ymkrf-works__parts-other{grid-template-columns:auto minmax(0,1fr);gap:8px;cursor:text}
	  .ymkrf-works__parts .ymkrf-works__other-in{width:100%;min-width:0;margin:0;padding:0 6px;height:24px;line-height:22px;font-size:13px;border:1px solid #dcdcde;border-radius:4px}
	  .ymkrf-works__parts .ymkrf-works__other-in:focus{border-color:#fe3301;box-shadow:0 0 0 1px #fe3301;outline:0}
	  /* その他のリフォーム箇所（上の箇所の札と同じくらいの大きさ。長く書くと横に伸びる）（2026/12/07）※いまは使っていない */
	  .ymkrf-works__others{display:flex;flex-wrap:wrap;gap:6px 14px;max-width:940px}
	  .ymkrf-works__others .ymkrf-works__other{
	    width:210px;min-width:210px;max-width:100%;box-sizing:border-box;margin:0;
	    padding:6px 10px;border:1px solid #dcdcde;border-radius:6px;background:#fff;
	    font-size:14px;line-height:20px;min-height:34px}
	  .ymkrf-works__others .ymkrf-works__other:hover{border-color:#fe3301}
	  .ymkrf-works__others .ymkrf-works__other:focus{border-color:#fe3301;box-shadow:0 0 0 1px #fe3301;outline:0}

	  /* 使った商品 */
	  /* 中で縦にスクロールさせず、そのまま全部出します（2026/09/08 ユーザー指示） */
	  .ymkrf-works__pgroups{
	    max-width:1240px;border:1px solid #dcdcde;border-radius:8px;background:#fff}
	  .ymkrf-works__pgroup{border-bottom:1px solid #f0f0f1;padding:10px 14px 14px}
	  .ymkrf-works__pgroup:last-child{border-bottom:0}
	  .ymkrf-works__pttl{
	    margin:0 0 8px;font-size:13px;font-weight:700;color:#1d2327;
	    display:flex;align-items:center;gap:8px}
	  /* 品番をえらばないまとまりは、チェック1つだけなので、
	     枠を付けず、高さもつめます（2026/09/08 ユーザー指示） */
	  .ymkrf-works__pgroup--one{padding:3px 14px;border-bottom:0}
	  .ymkrf-works__pgroup--one .ymkrf-works__pttl{margin:0}
	  .ymkrf-works__pgroup--one + .ymkrf-works__pgroup:not(.ymkrf-works__pgroup--one){
	    border-top:1px solid #f0f0f1;padding-top:12px}
	  .ymkrf-works__pttlchk{
	    display:inline-flex;align-items:center;gap:8px;margin:0;cursor:pointer}
	  .ymkrf-works__pttlchk input{margin:0}
	  .ymkrf-works__pttlchk span{font-size:13px;font-weight:700;color:#1d2327}
	  .ymkrf-works__pttlchk:hover span{color:#fe3301}
	  .ymkrf-works__pnum{
	    font-size:11px;font-weight:700;color:#646970;background:#f0f0f1;
	    border-radius:999px;padding:1px 8px}
	  /* チェックを探しやすいように、広い画面では4列に並べます
	     （2026/09/08 ユーザー指摘「手洗い付きカウンタートイレは
	       4列並んでた方が見やすい」） */
	  .ymkrf-works__prods{
	    display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:4px 14px}
	  @media (max-width:1280px){ .ymkrf-works__prods{grid-template-columns:repeat(3,minmax(0,1fr))} }
	  @media (max-width:980px){  .ymkrf-works__prods{grid-template-columns:repeat(2,minmax(0,1fr))} }
	  @media (max-width:700px){  .ymkrf-works__prods{grid-template-columns:1fr} }
	  /* チェックと商品名は、かならず横に並べます。
	     名前が長いときは、名前のほうだけで折り返します。 */
	  .ymkrf-works__prods label{
	    display:grid;grid-template-columns:22px minmax(0,1fr);align-items:start;
	    line-height:1.5;padding:2px 0}
	  .ymkrf-works__prods label > span{min-width:0;word-break:break-word}
	  .ymkrf-works__prods input{margin:2px 0 0}

	  /* ページが無い商品の入力欄（1行＝旧パック／商品名／関連ページのURL） */
	  .ymkrf-works__pempty{margin:0;font-size:12px;color:#8c8f94;line-height:1.7}
	  .ymkrf-works__ptextttl{margin:0 0 8px;font-size:12px;font-weight:700;color:#1d2327}
	  .ymkrf-works__ptextttl span{display:inline-block;margin-left:8px;font-weight:400;color:#646970}
	  .ymkrf-works__ptrows{display:grid;gap:6px;max-width:840px}
	  .ymkrf-works__pthead,
	  .ymkrf-works__ptrow{
	    display:grid;grid-template-columns:66px minmax(0,1fr) minmax(0,1fr);
	    gap:8px;align-items:center}
	  .ymkrf-works__pthead{font-size:11px;font-weight:700;color:#646970;line-height:1.4}
	  .ymkrf-works__pthead span:first-child{text-align:center}
	  .ymkrf-works__ptrow input[type=text]{width:100%;margin:0;height:30px}
	  /* 枠は付けず、商品名の欄と同じ高さのまん中にチェックを置きます
	     （2026/09/08 ユーザー指示） */
	  .ymkrf-works__ptchk{
	    display:flex !important;align-items:center;justify-content:center;margin:0 !important;
	    height:30px}
	  .ymkrf-works__ptchk input{margin:0}
	  .ymkrf-works__oldpacknote{
	    margin:10px 0 0;font-size:12px;color:#646970;line-height:1.8}
	  .ymkrf-works__oldpacknote code{font-size:12px}
	  .ymkrf-works__oldpack{
	    display:grid !important;grid-template-columns:22px 1fr;align-items:center;
	    margin:10px 0 0 !important;padding:6px 10px;max-width:840px;
	    border:1px solid #dcdcde;border-radius:6px;background:#fff;
	    font-size:13px !important;color:#1d2327 !important;line-height:1.5}
	  .ymkrf-works__oldpack input{margin:0}
	  @media (max-width:860px){
	    .ymkrf-works__pthead{display:none}
	    .ymkrf-works__ptrow{grid-template-columns:66px minmax(0,1fr)}
	    .ymkrf-works__ptrow input[type=text]:last-child{grid-column:2}
	  }

	  /* 写真（Before・施工中・After）を横に並べます */
	  .ymkrf-photos{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;max-width:1100px}
	  @media (max-width:1100px){ .ymkrf-photos{grid-template-columns:1fr} }
	  .ymkrf-photo{border:1px solid #dcdcde;border-radius:8px;background:#fff;padding:12px}
	  .ymkrf-photo__ttl{
	    margin:0 0 8px;font-size:13px;font-weight:700;color:#1d2327;
	    display:flex;align-items:center;gap:8px}
	  /* Before・After の見出しは青（2026/12/07 ユーザー「Before（施工前）とAfter（施工後）の字を青くして」） */
	  .ymkrf-photo[data-which="before"] .ymkrf-photo__ttl,
	  .ymkrf-photo[data-which="after"] .ymkrf-photo__ttl{color:#2271b1}
	  .ymkrf-photo__count{
	    font-size:11px;font-weight:700;color:#646970;background:#f0f0f1;
	    border-radius:999px;padding:1px 8px}
	  .ymkrf-photo__count.is-full{background:#fe3301;color:#fff}
	  .ymkrf-photo__list{
	    display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin-bottom:10px}
	  .ymkrf-photo__item{
	    position:relative;aspect-ratio:4/3;background:#f0f0f1;border-radius:6px;overflow:hidden}
	  .ymkrf-photo__item img{width:100%;height:100%;object-fit:cover;display:block}
	  .ymkrf-photo__item--1{grid-column:1 / -1;aspect-ratio:16/10}
	  .ymkrf-photo__no{
	    position:absolute;left:4px;bottom:4px;z-index:2;
	    background:rgba(0,0,0,.6);color:#fff;font-size:10px;font-weight:700;
	    border-radius:4px;padding:1px 6px;line-height:1.6}
	  .ymkrf-photo__item--1 .ymkrf-photo__no{background:#fe3301}
	  .ymkrf-photo__ops{
	    position:absolute;top:4px;right:4px;z-index:2;display:flex;gap:3px}
	  .ymkrf-photo__op{
	    width:22px;height:22px;line-height:20px;text-align:center;padding:0;
	    border:0;border-radius:4px;cursor:pointer;font-size:12px;font-weight:700;
	    background:rgba(0,0,0,.6);color:#fff}
	  .ymkrf-photo__op:hover{background:#000}
	  .ymkrf-photo__op--del:hover{background:#c00}
	  .ymkrf-photo__op[disabled]{opacity:.3;cursor:default}
	  .ymkrf-photo__empty{
	    grid-column:1 / -1;display:flex;align-items:center;justify-content:center;
	    aspect-ratio:16/10;background:#f6f7f7;border:1px dashed #c3c4c7;border-radius:6px;
	    font-size:12px;color:#a7aaad}
	  .ymkrf-photo__btns{margin:0 0 6px}

	  /* おこなった工事 */
	  .ymkrf-works__items{max-width:940px;font-size:14px;line-height:1.9}

	  /* 営業担当のえらび方 */
	  .ymkrf-pick{position:relative;display:inline-block}
	  .ymkrf-pick__btn{min-width:260px;text-align:left}
	  .ymkrf-pick__btn--set{font-weight:700}
	  .ymkrf-pick__btn--need{border-color:#d63638;color:#d63638}
	  .ymkrf-need{
	    display:inline-block;margin-left:6px;padding:1px 6px;border-radius:3px;
	    background:#d63638;color:#fff;font-size:10.5px;font-weight:700;vertical-align:2px}
	  .ymkrf-area__done{
	    display:inline-block;margin-left:8px;padding:2px 8px;border-radius:3px;
	    background:#e6f4ea;color:#1e7b34;font-size:12px;font-weight:700}
	  .ymkrf-area__note{
	    margin-top:8px;padding:10px 12px;border-left:4px solid #fe3301;
	    background:#fff6f3;border-radius:0 4px 4px 0}
	  .ymkrf-pick__btn::after{content:" \25be";float:right;color:#787c82}
	  .ymkrf-pick__menu{
	    position:absolute;z-index:100;top:100%;left:0;margin-top:2px;
	    min-width:260px;
	    background:#fff;border:1px solid #c3c4c7;border-radius:6px;
	    box-shadow:0 6px 20px rgba(0,0,0,.14);padding:4px}
	  .ymkrf-pick__scroll{max-height:300px;overflow:auto}
	  .ymkrf-pick__item{
	    display:block;width:100%;text-align:left;border:0;background:none;cursor:pointer;
	    padding:6px 10px;border-radius:4px;font-size:13.5px;line-height:1.5}
	  .ymkrf-pick__item:hover{background:#fff2ee}
	  .ymkrf-pick__item--none{color:#787c82}
	  .ymkrf-pick__nm{font-weight:700}
	  .ymkrf-pick__ro{margin-left:8px;font-size:11.5px;color:#787c82}
	  .ymkrf-pick__empty{margin:6px 10px;font-size:12px;color:#a7aaad}
	  .ymkrf-pick__more{
	    position:relative;margin-top:4px;padding:7px 10px;border-top:1px solid #f0f0f1;
	    font-size:13.5px;font-weight:700;color:#2271b1;cursor:default}
	  .ymkrf-pick__more>span::after{content:" \25b8"}
	  .ymkrf-pick__more:hover{background:#f6f7f7}
	  .ymkrf-pick__sub{
	    display:none;position:absolute;left:100%;top:-4px;margin-left:2px;
	    width:520px;max-height:420px;overflow:auto;
	    background:#fff;border:1px solid #c3c4c7;border-radius:6px;
	    box-shadow:0 6px 20px rgba(0,0,0,.14);padding:8px}
	  .ymkrf-pick__more:hover .ymkrf-pick__sub{display:block}
	  .ymkrf-pick__gttl{
	    margin:8px 0 4px;padding:0 6px;font-size:11.5px;font-weight:700;color:#646970;
	    border-left:3px solid #fe3301;line-height:1.4}
	  .ymkrf-pick__gttl:first-child{margin-top:0}
	  .ymkrf-pick__grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 8px}
	</style>';
} );

/* 「抜粋」の欄に、この現場ならではの説明を出します。
   WordPressのそのままの文だと、何を書く欄か分かりにくいためです。
   （2026/09/08 ユーザー「抜粋って何を入れるの？」） */
/* 2026/12/07 ユーザー「営業担当がめんどくさくない設定に」「ディスクリプションの横に（自動）という言葉を追加してグレーにして、
   新規入力しなくてよいと分かるようにして。でも後から修正できるようにして」
   → 見出しに灰色の（自動）。入力しなくてよいことを説明。保存すると自動で入り（下の save_post_ymkrf_works）、あとから書きかえられます */
$ymkrf_works_excerpt_help = function () {
	$s = get_current_screen();
	if ( ! $s || $s->post_type !== 'ymkrf_works' ) return;
	?>
	<style>.ymkrf-auto{color:#8c8f94;font-weight:400;margin-left:4px}</style>
	<script>
	jQuery(function ($) {
		var $box = $('#postexcerpt');
		if (!$box.length) return;
		var $h = $box.find('.hndle, h2').first();
		/* 見出しは左右に広がる並びなので、文字と（自動）を1つにまとめて、すぐ横に出します */
		if ($h.length && !$h.find('.ymkrf-auto').length) {
			$h.html($('<span>').text($.trim($h.text())).append('<span class="ymkrf-auto">（自動）</span>'));
		}
		$box.find('.inside p').html(
			'<b>入力しなくて大丈夫です。</b>保存すると、工事の内容などから自動で入ります。<br>' +
			'直したいときだけ、ここを書きかえてください（書きかえた文はそのまま使われます）。<br>' +
			'<span style="color:#8c8f94">Googleの検索結果で、青いリンクの下に出る説明文です。</span>'
		);
		$box.find('#excerpt').attr('placeholder', '空のままでOK（保存すると自動で入ります）');

		/* 題名も同じく自動（2026/12/07 ユーザー「タイトルも、ディスクリプションと同じく自動で入りますと入れて」）
		   保存すると、箇所・エリア・お客様・金額・工期から自動で付きます（下の save_post_ymkrf_works）。手で書きかえた題名はそのまま */
		$('#title-prompt-text').text('空のままでOK（自動で入ります）')   /* 文字が大きくはみ出していたので短く・小さく（2026/12/07） */
			.css({ fontSize: '15px', lineHeight: '1.4', padding: '10px', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis', maxWidth: 'calc(100% - 20px)', boxSizing: 'border-box' });
		if (!$('#ymkrf-title-auto').length) {
			$('#titlewrap').after(
				'<p id="ymkrf-title-auto" class="description" style="margin:6px 2px 0">' +
				'<span class="ymkrf-auto" style="margin-left:0">タイトル（自動）</span>　' +
				'<b>入力しなくて大丈夫です。</b>保存すると自動で入ります。直したいときだけ書きかえてください（書きかえた題名はそのまま使われます）。</p>'
			);
		}
	});
	</script>
	<?php
};
add_action( 'admin_footer-post.php', $ymkrf_works_excerpt_help );
add_action( 'admin_footer-post-new.php', $ymkrf_works_excerpt_help );


/* 写真えらび／営業担当のしぼり込み */
add_action( 'admin_footer', function () {
	$s = get_current_screen();
	if ( ! $s || $s->post_type !== 'ymkrf_works' ) return;
	if ( ! in_array( $s->base, array( 'post' ), true ) ) return;
	?>
	<script>
	jQuery(function ($) {

		/* 施工エリア ─ 「その他のエリア」をえらんだときだけ、入力欄を出します
		   （2026/09/23 追加） */
		var $areaSel = $('#ymkrf-area-sel');
		if ($areaSel.length) {

			var areaWin  = null;
			var areaBack = $areaSel.val();   /* 「その他」の前にえらんでいたもの */
			var areaUrl  = $('#ymkrf-area-open').attr('href');

			/* 「その他のエリア」→ 登録画面を別の画面で開きます
			   （2026/09/23 ユーザー指示） */
			$areaSel.on('change', function () {
				var other = ($(this).val() === '__other__');
				$('#ymkrf-area-note').toggle(other);
				if (!other) { areaBack = $(this).val(); return; }

				try { areaWin = window.open(areaUrl, 'ymkrfArea'); } catch (e) { areaWin = null; }
				if (areaWin) { try { areaWin.focus(); } catch (e) {} }
				else {
					window.alert('別の画面が開けませんでした。'
						+ '下の「エリアの登録画面をひらく」を押してください。');
				}
			});

			/* 登録画面で足した市町を、この画面の一覧に入れなおします。
			   入力中の内容は、そのまま残ります。 */
			$('#ymkrf-area-load').on('click', function () {

				var $b = $(this).prop('disabled', true).text('読みこみ中…');
				var before = [];
				$areaSel.find('option').each(function () { before.push(this.value); });

				$.post(ajaxurl, {
					action: 'ymkrf_area_reload',
					_wpnonce: <?php echo wp_json_encode( wp_create_nonce( 'ymkrf_area_reload' ) ); ?>
				}).done(function (res) {

					if (!res || !res.success) { window.alert('読みこめませんでした。'); return; }

					var keep = $areaSel.val();
					var html = '<option value="">（えらんでください）</option>';
					var added = null;
					var esc = function (s) { return $('<div>').text(String(s)).html(); };

					$.each(res.data.groups, function (pref, cities) {
						html += '<optgroup label="' + esc(pref) + '">';
						$.each(cities, function (i, c) {
							html += '<option value="' + esc(c.v) + '">' + esc(c.t) + '</option>';
							if (before.indexOf(c.v) === -1) added = c.v;
						});
						html += '</optgroup>';
					});
					html += '<option value="__other__">その他のエリア（一覧にないとき）</option>';

					$areaSel.html(html);

					/* 新しく増えた市町があれば、それをえらんでおきます */
					var pick = added || (keep === '__other__' ? areaBack : keep) || '';
					$areaSel.val(pick);
					if ($areaSel.val() !== pick) $areaSel.val('');

					$('#ymkrf-area-note').toggle($areaSel.val() === '__other__');
					$('#ymkrf-area-done')
						.text(added ? '「' + added + '」をえらびました' : '一覧を新しくしました')
						.show().delay(4000).fadeOut();

				}).fail(function () {
					window.alert('読みこめませんでした。');
				}).always(function () {
					$b.prop('disabled', false).text('登録したエリアを読みこむ');
				});
			});
		}

		/* 写真（5枚まで） */
		var MAX = <?php echo (int) YMKRF_PHOTO_MAX; ?>;
		var frames = {};

		function draw(dom) {
			var list = window.ymkrfPhotos[dom] || [];
			var $box = $('#' + dom + '-list').empty();

			$('#' + dom).val(list.map(function (p) { return p.id; }).join(','));
			$('#' + dom + '-count').text(list.length + ' / ' + MAX)
				.toggleClass('is-full', list.length >= MAX);

			if (!list.length) {
				$box.append('<div class="ymkrf-photo__empty">写真がまだありません</div>');
				return;
			}

			list.forEach(function (p, i) {
				var $it = $('<div class="ymkrf-photo__item' + (i === 0 ? ' ymkrf-photo__item--1' : '') + '">');
				$it.append($('<img>').attr('src', p.url));
				$it.append('<span class="ymkrf-photo__no">' + (i === 0 ? '代表' : (i + 1) + '枚目') + '</span>');

				var $ops = $('<span class="ymkrf-photo__ops">');
				$ops.append($('<button type="button" class="ymkrf-photo__op" title="前へ">◀</button>')
					.prop('disabled', i === 0)
					.on('click', function () { move(dom, i, -1); }));
				$ops.append($('<button type="button" class="ymkrf-photo__op" title="うしろへ">▶</button>')
					.prop('disabled', i === list.length - 1)
					.on('click', function () { move(dom, i, 1); }));
				$ops.append($('<button type="button" class="ymkrf-photo__op ymkrf-photo__op--del" title="はずす">×</button>')
					.on('click', function () {
						window.ymkrfPhotos[dom].splice(i, 1);
						draw(dom);
					}));
				$it.append($ops);
				$box.append($it);
			});
		}

		function move(dom, i, d) {
			var a = window.ymkrfPhotos[dom];
			var j = i + d;
			if (j < 0 || j >= a.length) return;
			var t = a[i]; a[i] = a[j]; a[j] = t;
			draw(dom);
		}

		$(document).on('click', '.ymkrf-photo__pick', function (e) {
			e.preventDefault();
			var dom = $(this).data('target'), ttl = $(this).data('title');
			var left = MAX - (window.ymkrfPhotos[dom] || []).length;
			if (left <= 0) {
				window.alert('写真は' + MAX + '枚までです。はずしてから、えらびなおしてください。');
				return;
			}
			if (!frames[dom]) {
				/* 2026/12/07 ユーザー「施工事例からメディア登録する際は必須で保存先は施工事例なので、他は見えないようにできない？
				   色々触られると壊れそうで怖い」→ この窓では「この施工事例の写真」だけを出し、保存先は施工事例に固定。
				   右側の「保存先」「完全に削除する」「編集」などの欄・リンクも出さない（下の CSS） */
				var PID = (wp.media.view.settings.post && wp.media.view.settings.post.id) || 0;
				frames[dom] = wp.media({ title: ttl, library: { type: 'image', ymkrf_works_ctx: PID },
					multiple: 'add', button: { text: 'この写真を登録する' } });
				frames[dom].on('open', function () {
					window.ymkrfDest = 'works';                       /* 保存先は施工事例に固定 */
					$('select[name="ymkrf_dest_pick"]').val('works');
					/* 「登録」なので、はじめは「ファイルをアップロード」の画面で開く（2026/12/07）。
					   入れ終わると、入れた写真がえらばれた状態の一覧に切りかわる → 「この写真を登録する」 */
					try { frames[dom].content.mode('upload'); } catch (e) {}
					/* ★入れた写真が一覧に出ない（「項目は見つかりませんでした」）を直す（2026/12/07）
					   一覧を「この施工事例の写真」にしぼる独自の条件を付けたため、WordPress が
					   アップロードした写真を一覧へ足すしくみ（wp.Uploader.queue の見はり）を止めていた → 自分で見はる */
					var lib = frames[dom].state().get('library');
					if (lib && !lib._ymkrfObs && wp.Uploader && wp.Uploader.queue) { lib.observe(wp.Uploader.queue); lib._ymkrfObs = true; }
				});
				frames[dom].on('select', function () {
					var got = frames[dom].state().get('selection').toJSON();
					var a   = window.ymkrfPhotos[dom];
					got.forEach(function (m) {
						if (a.length >= MAX) return;
						if (a.some(function (p) { return p.id === m.id; })) return;
						a.push({ id: m.id, url: (m.sizes && m.sizes.medium) ? m.sizes.medium.url : m.url });
					});
					if (got.length > left) {
						window.alert('写真は' + MAX + '枚までです。はじめの' + left + '枚だけ入れました。');
					}
					draw(dom);
				});
			}
			frames[dom].open();
		});

		Object.keys(window.ymkrfPhotos || {}).forEach(draw);

		/* ------------------------------------------------------------
		   営業担当のえらび方

		   ふだんは「担当した店舗」の人だけを出します。
		   いちばん下の「その他」にマウスを乗せると、横に全員が出ます。
		   ------------------------------------------------------------ */
		var $pick = $('#ymkrf-staff-pick');
		if ($pick.length && window.ymkrfStaffList) {

			var LIST  = window.ymkrfStaffList;
			/* メインの店舗でも、兼任の店舗でも「その店舗の人」とみなします（2026/12/03） */
			function inShop(p, sh) { return p.shop === sh || (!p.isshop && p.shops && p.shops.indexOf(sh) >= 0); }
			var ORDER = window.ymkrfStaffOrder || [];
			var $val  = $('#ymkrf-staff-val'), $btn = $('#ymkrf-staff-btn'), $menu = $('#ymkrf-staff-menu');
			var $shopSel = $('#ymkrf-shop-sel');

			/* id は、スタッフなら数字、お店なら「shop-tazuruhama」という文字です */
			function byId(id) {
				id = String(id);
				for (var i = 0; i < LIST.length; i++) if (String(LIST[i].id) === id) return LIST[i];
				return null;
			}

			function label(p) {
				if (p.isshop) return p.name + 'が担当';
				return p.name + (p.sname ? '（' + p.sname + '）' : '');
			}

			function drawBtn() {
				var p = byId($val.val());
				$btn.text(p ? label(p) : '（えらんでください）')
					.toggleClass('ymkrf-pick__btn--set', !!p)
					.toggleClass('ymkrf-pick__btn--need', !p);
			}

			function row(p) {
				return $('<button type="button" class="ymkrf-pick__item">')
					.attr('data-id', p.id)
					.append($('<span class="ymkrf-pick__nm">').text(p.name))
					.append(p.role ? $('<span class="ymkrf-pick__ro">').text(p.role) : null);
			}

			/* 全員を店舗ごとにまとめた枠 */
			function allPanel() {
				var $sub = $('<div class="ymkrf-pick__sub">');
				var seen = {};
				var people = LIST.filter(function (p) { return !p.isshop; });
				var order = ORDER.slice();
				people.forEach(function (p) { if (order.indexOf(p.shop) < 0) order.push(p.shop); });

				order.forEach(function (sh) {
					var mem = people.filter(function (p) { return p.shop === sh; });
					if (!mem.length || seen[sh]) return;
					seen[sh] = 1;
					$sub.append($('<p class="ymkrf-pick__gttl">').text(mem[0].sname || 'そのほか'));
					var $g = $('<div class="ymkrf-pick__grid">');
					mem.forEach(function (p) { $g.append(row(p)); });
					$sub.append($g);
				});
				return $sub;
			}

			function build() {
				var sh = $shopSel.length ? $shopSel.val() : '';
				$menu.empty();

				/* 名前のところだけスクロールさせます。
				   「その他」を外に出しておかないと、横に開く枠が切れてしまいます。 */
				var $scroll = $('<div class="ymkrf-pick__scroll">');

				var all = LIST.filter(function (p) { return !p.isshop; });
				var mem = sh ? all.filter(function (p) { return inShop(p, sh); }) : all;
				mem.forEach(function (p) { $scroll.append(row(p)); });

				/* いちばん下に「お店が担当」。担当された方が退職されたときに使います。
				   店舗をえらんでいれば、その店舗だけ。えらんでいなければ全店を出します。 */
				var shops = LIST.filter(function (p) {
					return p.isshop && (!sh || p.shop === sh);
				});
				if (shops.length) {
					$scroll.append($('<p class="ymkrf-pick__gttl">')
						.text('お店が担当（担当された方が退職された場合など）'));
					shops.forEach(function (p) { $scroll.append(row(p)); });
				}

				if (sh && !mem.length) {
					$scroll.append($('<p class="ymkrf-pick__empty">').text('この店舗のスタッフはまだ登録されていません。'));
				}
				$menu.append($scroll);

				if (sh) {
					$menu.append($('<div class="ymkrf-pick__more">')
						.append($('<span>').text('その他（全員から選ぶ）'))
						.append(allPanel()));
				}
			}

			function open()  { build(); $menu.prop('hidden', false); }
			function close() { $menu.prop('hidden', true); }

			$btn.on('click', function (e) {
				e.preventDefault();
				if ($menu.prop('hidden')) open(); else close();
			});

			$menu.on('click', '.ymkrf-pick__item', function (e) {
				e.preventDefault();
				$val.val($(this).attr('data-id'));
				drawBtn();
				close();
			});

			/* 店舗を変えたら、選んでいた人（またはお店）がその店舗でなければ外します */
			$shopSel.on('change', function () {
				var p = byId($val.val()), sh = $shopSel.val();
				if (p && sh && !inShop(p, sh)) { $val.val(''); drawBtn(); }
				if (!$menu.prop('hidden')) build();
			});

			$(document).on('click', function (e) {
				if (!$(e.target).closest('#ymkrf-staff-pick').length) close();
			});
			$(document).on('keydown', function (e) {
				if (e.key === 'Escape') close();
			});

			drawBtn();

			/* 営業担当は必須です。えらんでいないと公開できません。
			   （下書き保存は、書きかけを残せるように通します）
			   退職された方のぶんは「お店が担当」をえらべば通ります。 */
			/* ★2026/12/07 から、必須の確かめは下の「必須の欄の確かめ」にまとめました（営業担当もふくむ） */
		}
	});
	</script>
	<?php
} );

add_action( 'save_post_ymkrf_works', function ( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! isset( $_POST['ymkrf_works_nonce'] ) ||
	     ! wp_verify_nonce( $_POST['ymkrf_works_nonce'], 'ymkrf_works_save' ) ) return;
	if ( ! current_user_can( 'edit_post', $post_id ) ) return;

	foreach ( array( '_ymkrf_case_no', '_ymkrf_price', '_ymkrf_period',
	                 '_ymkrf_done', '_ymkrf_shop', '_ymkrf_initial' ) as $k ) {
		update_post_meta( $post_id, $k, isset( $_POST[ $k ] ) ? sanitize_text_field( $_POST[ $k ] ) : '' );
	}

	/* 一覧のカードの写真（自分で動かした値）。まん中・そのまま（50,50,1）なら消します（2026/12/24） */
	foreach ( array( 'b', 'a' ) as $k ) {
		if ( ! isset( $_POST[ '_ymkrf_card_' . $k ] ) ) continue;
		$v = (string) wp_unslash( $_POST[ '_ymkrf_card_' . $k ] );
		if ( ! preg_match( '/^(\d{1,3}(?:\.\d+)?),(\d{1,3}(?:\.\d+)?),(\d(?:\.\d+)?)$/', $v, $m ) ) continue;
		$x = max( 0, min( 100, round( (float) $m[1] ) ) );
		$y = max( 0, min( 100, round( (float) $m[2] ) ) );
		$z = max( 0.2, min( 3, round( (float) $m[3], 2 ) ) );
		/* 前のボタン式の値は、この値におきかえます */
		delete_post_meta( $post_id, '_ymkrf_cardpos_' . $k );
		delete_post_meta( $post_id, '_ymkrf_cardposv_' . $k );
		delete_post_meta( $post_id, '_ymkrf_cardzoom_' . $k );
		if ( $x == 50 && $y == 50 && $z == 1 ) delete_post_meta( $post_id, '_ymkrf_card_' . $k );
		else update_post_meta( $post_id, '_ymkrf_card_' . $k, $x . ',' . $y . ',' . $z );
	}

	/* 一覧のカードで見せる位置・大きさ（2026/12/24）。まん中・そのまま＝空 */
	$ymkrf_cp = array(
		'_ymkrf_cardpos_'  => array( 'left', 'right' ),
		'_ymkrf_cardposv_' => array( 'top', 'bottom' ),
		'_ymkrf_cardzoom_' => array( '1.5', '2' ),
	);
	foreach ( $ymkrf_cp as $key => $ok ) {
		foreach ( array( 'b', 'a' ) as $k ) {
			if ( ! isset( $_POST[ $key . $k ] ) ) continue;
			$v = (string) wp_unslash( $_POST[ $key . $k ] );
			if ( in_array( $v, $ok, true ) ) update_post_meta( $post_id, $key . $k, $v );
			else delete_post_meta( $post_id, $key . $k );
		}
	}

	/* Before／Afterの見せかた（2026/12/23）。横にならべる＝空、縦にならべる＝stack、スライダー＝slider */
	if ( isset( $_POST['_ymkrf_ba_view'] ) ) {
		$bav = sanitize_key( wp_unslash( $_POST['_ymkrf_ba_view'] ) );
		if ( in_array( $bav, array( 'stack', 'slider' ), true ) ) update_post_meta( $post_id, '_ymkrf_ba_view', $bav );
		else delete_post_meta( $post_id, '_ymkrf_ba_view' );
	}

	/* 写真（Before・施工中・After）。それぞれ5枚まで。
	   Beforeの1枚目は _ymkrf_before_img に、Afterの1枚目はアイキャッチ画像に入ります。 */
	foreach ( ymkrf_works_photo_keys() as $which => $conf ) {
		if ( ! isset( $_POST[ $conf[0] ] ) ) continue;
		$list = explode( ',', (string) wp_unslash( $_POST[ $conf[0] ] ) );
		ymkrf_works_photos_save( $post_id, $which, $list );
	}

	/* おこなった工事（1行に1つ） */
	/* リフォームした箇所の「その他」の入力欄（2026/12/07）。「、」区切り → 1行1項目でしまう */
	if ( isset( $_POST['_ymkrf_work_items_one'] ) ) {
		$one = preg_split( '/[、,，\r\n]+/u', (string) wp_unslash( $_POST['_ymkrf_work_items_one'] ) );
		update_post_meta( $post_id, '_ymkrf_work_items', ymkrf_works_items_clean( implode( "\n", (array) $one ) ) );
	}
	if ( ! isset( $_POST['_ymkrf_work_items_one'] ) && isset( $_POST['_ymkrf_work_items'] ) ) {
		update_post_meta( $post_id, '_ymkrf_work_items',
			ymkrf_works_items_clean( wp_unslash( $_POST['_ymkrf_work_items'] ) ) );
	}

	/* 営業担当と、そのひとこと。
	   スタッフをえらんだときは数字、お店をえらんだときは
	   「shop-tazuruhama」という文字が入ります。 */
	if ( isset( $_POST['_ymkrf_staff'] ) ) {
		$sv = trim( (string) wp_unslash( $_POST['_ymkrf_staff'] ) );
		if ( strpos( $sv, 'shop-' ) === 0 ) {
			$slug  = sanitize_title( substr( $sv, 5 ) );
			$shops = ymkrf_staff_shops();
			$sv = isset( $shops[ $slug ] ) ? 'shop-' . $slug : '';
		} else {
			$sv = (string) (int) $sv;
			if ( $sv === '0' ) $sv = '';
		}
		update_post_meta( $post_id, '_ymkrf_staff', $sv );
	}
	if ( isset( $_POST['_ymkrf_works_comment'] ) ) {
		update_post_meta( $post_id, '_ymkrf_works_comment',
			sanitize_textarea_field( wp_unslash( $_POST['_ymkrf_works_comment'] ) ) );
	}

	/* その他関連商品（欄1つ・1行に1商品。2026/12/07）。
	   旧パックの印・関連ページのURLは画面から外したので、同じ商品名のものは今の値を引きつぎます（消しません） */
	if ( isset( $_POST['_ymkrf_ptext_all'] ) ) {
		$oldpack = array_values( array_filter( array_map( 'trim', preg_split( '/\R/u', (string) get_post_meta( $post_id, '_ymkrf_ptext_pack', true ) ) ), 'strlen' ) );
		$oldurl  = array();
		foreach ( preg_split( '/\R/u', (string) get_post_meta( $post_id, '_ymkrf_ptext_url', true ) ) as $u ) {
			$u = trim( $u );
			if ( $u === '' || strpos( $u, '|' ) === false ) continue;
			list( $un, $uu ) = array_map( 'trim', explode( '|', $u, 2 ) );
			if ( $un !== '' && $uu !== '' ) $oldurl[ $un ] = $uu;
		}
		$lines = array(); $packs = array(); $urls = array();
		foreach ( preg_split( '/\R/u', (string) wp_unslash( $_POST['_ymkrf_ptext_all'] ) ) as $v ) {
			$v = trim( sanitize_text_field( $v ) );
			if ( $v === '' || in_array( $v, $lines, true ) ) continue;
			$lines[] = $v;
			if ( in_array( $v, $oldpack, true ) ) $packs[] = $v;
			if ( isset( $oldurl[ $v ] ) )         $urls[]  = $v . '|' . $oldurl[ $v ];
		}
		update_post_meta( $post_id, '_ymkrf_product_text', implode( "\n", $lines ) );
		if ( $packs ) update_post_meta( $post_id, '_ymkrf_ptext_pack', implode( "\n", $packs ) );
		else          delete_post_meta( $post_id, '_ymkrf_ptext_pack' );
		if ( $urls )  update_post_meta( $post_id, '_ymkrf_ptext_url', implode( "\n", $urls ) );
		else          delete_post_meta( $post_id, '_ymkrf_ptext_url' );
	}

	/* ページが無い商品（1行に1商品）と、旧パックの印、関連ページのURL。
	   空の行はとばして、上から詰めて入れなおします。（2026/09/08）
	   ※いまの画面には無い欄（上の _ymkrf_ptext_all になった）。取り込みなど、ほかから送られたとき用に残しています */
	if ( ! isset( $_POST['_ymkrf_ptext_all'] ) && isset( $_POST['_ymkrf_ptext'] ) ) {
		$ptin  = (array) wp_unslash( $_POST['_ymkrf_ptext'] );
		$ptck  = isset( $_POST['_ymkrf_ptext_pack'] ) ? (array) $_POST['_ymkrf_ptext_pack'] : array();
		$ptu   = isset( $_POST['_ymkrf_ptext_url'] ) ? (array) wp_unslash( $_POST['_ymkrf_ptext_url'] ) : array();
		$lines = array();
		$packs = array();
		$urls  = array();
		foreach ( $ptin as $i => $v ) {
			$v = trim( sanitize_text_field( $v ) );
			if ( $v === '' ) continue;
			if ( in_array( $v, $lines, true ) ) continue;
			$lines[] = $v;
			if ( ! empty( $ptck[ $i ] ) ) $packs[] = $v;

			$u = isset( $ptu[ $i ] ) ? trim( (string) $ptu[ $i ] ) : '';
			if ( $u !== '' ) {
				/* 「/products/ecocute/」のような、サイトの中の書きかたも受けます */
				if ( strpos( $u, '/' ) !== 0 ) $u = esc_url_raw( $u );
				if ( $u !== '' ) $urls[] = $v . '|' . $u;
			}
		}
		update_post_meta( $post_id, '_ymkrf_product_text', implode( "\n", $lines ) );
		if ( $packs ) update_post_meta( $post_id, '_ymkrf_ptext_pack', implode( "\n", $packs ) );
		else          delete_post_meta( $post_id, '_ymkrf_ptext_pack' );
		if ( $urls )  update_post_meta( $post_id, '_ymkrf_ptext_url', implode( "\n", $urls ) );
		else          delete_post_meta( $post_id, '_ymkrf_ptext_url' );
	}

	/* えらんだ商品ページ（キッチン・お風呂・トイレ・洗面化粧台） */
	$ids = isset( $_POST['_ymkrf_products'] ) ? (array) $_POST['_ymkrf_products'] : array();
	$ids = array_values( array_unique( array_filter( array_map( 'intval', $ids ) ) ) );
	update_post_meta( $post_id, '_ymkrf_products', implode( ',', $ids ) );

	/* 品番をえらばないまとまり（給湯器・エコキュートほか）。
	   ページでは一覧ページへのリンクになります。（2026/09/08） */
	$cl = isset( $_POST['_ymkrf_catlink'] ) ? (array) wp_unslash( $_POST['_ymkrf_catlink'] ) : array();
	$cl = array_values( array_intersect( ymkrf_works_catlink_groups(),
	        array_map( 'sanitize_text_field', $cl ) ) );
	if ( $cl ) update_post_meta( $post_id, '_ymkrf_catlink', implode( ',', $cl ) );
	else       delete_post_meta( $post_id, '_ymkrf_catlink' );

	/* リフォームした箇所。右側の「部位」の箱は消してあるので、ここで入れます。
	   URLに使うのは、この中でいちばん上にある箇所です。 */
	if ( current_user_can( 'assign_terms', 'ymkrf_works_cat' )
	  || current_user_can( 'edit_ymkrf_works' ) ) {
		$pt = isset( $_POST['ymkrf_works_cat'] ) ? (array) $_POST['ymkrf_works_cat'] : array();
		$pt = array_values( array_unique( array_filter( array_map( 'intval', $pt ) ) ) );

		/* 決めた順（キッチン → お風呂 → …）に並べなおしてから入れます */
		$order = array_keys( ymkrf_works_parts_master() );
		usort( $pt, function ( $a, $b ) use ( $order ) {
			$sa = get_term( $a, 'ymkrf_works_cat' );
			$sb = get_term( $b, 'ymkrf_works_cat' );
			$ia = ( $sa && ! is_wp_error( $sa ) ) ? array_search( $sa->slug, $order, true ) : false;
			$ib = ( $sb && ! is_wp_error( $sb ) ) ? array_search( $sb->slug, $order, true ) : false;
			if ( $ia === false ) $ia = 900;
			if ( $ib === false ) $ib = 900;
			if ( $ia === $ib ) return 0;
			return ( $ia < $ib ) ? -1 : 1;
		} );

		wp_set_object_terms( $post_id, $pt, 'ymkrf_works_cat', false );
	}

	/* 施工エリア（市町）。右側の箱は消してあるので、ここで入れます。
	   「その他のエリア」をえらんだときは、打っていただいた市町名を
	   「エリア」に新しく登録してから結びつけます。
	   （2026/09/23 ユーザー指示） */
	if ( isset( $_POST['_ymkrf_areapick'] )
	  && ( current_user_can( 'assign_terms', 'ymkrf_works_area' )
	    || current_user_can( 'edit_ymkrf_works' ) ) ) {

		$pick = sanitize_text_field( wp_unslash( $_POST['_ymkrf_areapick'] ) );

		/* 「その他のエリア」のまま保存されたときは、いまのエリアをそのままにします
		   （登録画面を開いただけで消えてしまわないように） */
		if ( $pick === '__other__' ) $pick = ymkrf_works_area_name( $post_id );

		if ( $pick === '' ) {
			wp_set_object_terms( $post_id, array(), 'ymkrf_works_area', false );
		} else {
			$tid = ymkrf_works_area_term( $pick );
			if ( $tid ) wp_set_object_terms( $post_id, array( $tid ), 'ymkrf_works_area', false );
		}
	}
}, 10 );


/* ============================================================
   2. URL

     1件のページ … /works/kitchen/2604-0180/
     部位ごと …… /works/kitchen/
     ぜんぶ …… /works/

   前半（kitchen）が部位、後半（2604-0180）が案件番号です。
   ============================================================ */

/** URLの中の %ymkrf_wpart% を、その事例の部位に置きかえます */
add_filter( 'post_type_link', function ( $link, $post ) {
	if ( ! $post || $post->post_type !== 'ymkrf_works' ) return $link;
	return str_replace( '%ymkrf_wpart%', ymkrf_works_cat_slug( $post->ID ), $link );
}, 10, 2 );

/**
 * 1つだけの階層（/works/kitchen/）は「部位ごとの一覧」として扱います。
 * ワードプレスが作るルールは、そのままでは投稿タイプが伝わらないので、
 * ここで部位の一覧に読みかえます。
 */
add_filter( 'request', function ( $qv ) {
	if ( empty( $qv['ymkrf_wpart'] ) ) return $qv;
	if ( isset( $qv['ymkrf_works'] ) || isset( $qv['name'] ) || isset( $qv['attachment'] ) ) return $qv;

	$slug = sanitize_title( $qv['ymkrf_wpart'] );
	$new  = array( 'ymkrf_works_cat' => $slug );
	if ( isset( $qv['paged'] ) ) $new['paged'] = $qv['paged'];
	if ( isset( $qv['feed'] ) )  $new['feed']  = $qv['feed'];
	return $new;
} );

/* --- 2-2. 題名 --------------------------------------------------
   ワードプレスの題名欄と、ページの大見出しを同じにします。

     野々市市｜キッチンリフォームの施工事例（Y様）
     └エリア┘ └ 工事の内容 ────────────┘

   保存するたびに、エリアに合わせて組み立て直します。
   ｜より右は、手で書きかえていただけます。
   ------------------------------------------------------------- */

/** エリアの名前（ひとつめ） */
function ymkrf_works_area_name( $post_id ) {
	$ts = get_the_terms( $post_id, 'ymkrf_works_area' );
	if ( $ts && ! is_wp_error( $ts ) ) {

		/* 県（石川県・福井県）は親なので、題名には使いません。
		   市町のほうを先に探します。（2026/09/23） */
		$prefs = function_exists( 'ymkrf_works_area_prefs' ) ? ymkrf_works_area_prefs() : array();
		foreach ( $ts as $t ) {
			if ( isset( $prefs[ $t->name ] ) ) continue;
			return $t->name;
		}

		$t = reset( $ts );
		if ( $t ) return $t->name;
	}
	return '';
}

/**
 * 題名を自動で作ります。
 *
 *   キッチンリフォーム事例｜野々市市 Y様｜約100万円・工期2日
 *
 * ・頭に工事の種類を出します（検索する言葉と、頭をそろえるためです）
 * ・金額と工期は、あるときだけ出します
 * ・検索結果で切れないよう、長いときは 工期 → 金額 の順にはずします
 */

/* ------------------------------------------------------------
   「この工事で使った商品」の文字を、1つずつに分けます。

   1行に1商品で入れてありますが、むかしに取り込んだものは
   「リクシル リシェル この商品の情報を見る ミーレ 食洗器 …」の
   ように数珠つなぎになっています。どちらの形でも、
   1商品ずつに切り分けて返します。
   ------------------------------------------------------------ */
function ymkrf_works_ptext_lines( $raw ) {

	$t = (string) $raw;
	if ( trim( $t ) === '' ) return array();

	/* いまのサイトのリンクの文字は、切れ目の目印にします */
	$t = preg_replace( '/(この商品(の情報)?を(見る|みる)|商品ページを見る|くわしく見る)/u', "\n", $t );
	$t = str_replace( array( "\r\n", "\r", '　' ), array( "\n", "\n", ' ' ), $t );

	$out = array();
	foreach ( preg_split( '/\n/u', $t ) as $line ) {
		$line = trim( preg_replace( '/[ \t]+/u', ' ', $line ) );
		/* 前後の「・」「／」などを取ります。
		   trim( $line, '・…' ) はバイト単位で削ってしまい、
		   日本語が壊れるので使いません。 */
		$line = preg_replace( '/^[・\/／、,\s]+|[・\/／、,\s]+$/u', '', $line );
		if ( $line === '' ) continue;
		if ( in_array( $line, $out, true ) ) continue;
		$out[] = $line;
	}
	return $out;
}

/**
 * 商品名を、つき合わせ用の形にそろえます。
 *
 * ymkrf_works_ptext_lines() は、全角スペースを半角にするなど
 * 見た目をととのえてから返します。旧パックの印や関連ページのURLは
 * 「書いたままの商品名」で控えてあるので、そのままでは一致しません。
 * 両方をこの関数に通してから見くらべます。
 * （2026/09/08 ユーザー「URL入れましたがリンクされない？」）
 */
function ymkrf_works_ptext_key( $s ) {
	$s = str_replace( array( "\r\n", "\r", '　' ), array( "\n", "\n", ' ' ), (string) $s );
	$s = trim( preg_replace( '/[ \t]+/u', ' ', $s ) );
	return preg_replace( '/^[・\/／、,\s]+|[・\/／、,\s]+$/u', '', $s );
}

/**
 * 商品名の頭にあるメーカー名を取り出します。
 * 見つからないときは空を返します（そのときは全部を商品名にします）。
 */
function ymkrf_works_ptext_maker( $line ) {

	$makers = array(
		'クリナップ', 'LIXIL', 'リクシル', 'TOTO', 'タカラスタンダード', 'タカラ',
		'パナソニック', 'Panasonic', 'トクラス', 'ノーリツ', 'リンナイ',
		'三菱', 'ダイキン', 'コロナ', '日立', '東芝', 'サンウェーブ',
		'YKK AP', 'YKKAP', 'YKK', '三協アルミ', '三協立山', 'LIXILリフォーム',
		'ウッドワン', 'WOODONE', 'ミーレ', 'Miele', 'サンゲツ', 'リリカラ',
		'イナバ', 'ヨドコウ', 'ヨド', 'タクボ', 'サンワカンパニー', 'トステム',
		'ハウステック', 'ジャニス', 'アサヒ衛陶', 'キャニオン',
	);

	$t = trim( (string) $line );
	foreach ( $makers as $m ) {
		/* 「クリナップ社製」「LIXIL製」なども拾います */
		if ( preg_match( '/^' . preg_quote( $m, '/' ) . '(社製|製)?/u', $t, $hit ) ) {
			return $hit[0];
		}
	}
	return '';
}


/** 題名に出す金額。かっこ書きは省き、「約」を付けます */
function ymkrf_works_price_short( $post_id ) {
	$v = trim( (string) get_post_meta( $post_id, '_ymkrf_price', true ) );
	if ( $v === '' ) return '';

	/* 「128万円（工事費込み・税込）」→「128万円」 */
	$v = preg_split( '/[（(]/u', $v );
	$v = trim( (string) $v[0] );
	if ( $v === '' ) return '';

	/* すでに「約」「およそ」「〜」が付いていれば、そのまま */
	if ( preg_match( '/^(約|およそ|〜|~)/u', $v ) ) return $v;
	return '約' . $v;
}

/** 工事の種類（部位）の部分。1個所・2個所・3個所以上で書き分けます */
function ymkrf_works_title_head( $post_id, $short = false ) {

	$cats = ymkrf_works_term_names( $post_id, 'ymkrf_works_cat' );
	$cats = array_values( array_filter( $cats, function ( $v ) { return $v !== 'その他'; } ) );

	if ( ! $cats ) return $short ? '' : 'リフォーム事例';

	/* 2個所は両方、3個所以上は「など」でまとめます（題名が長くなりすぎるため） */
	$name = implode( '・', array_slice( $cats, 0, 2 ) );
	$name .= ( count( $cats ) > 2 ) ? 'など' : '';

	/* ページの見出しでは「リフォーム事例」を付けません。
	   パンくずにも「施工事例」と出ているので、二重になるためです。
	   （2026/09/08 ユーザー「フロントではリフォーム事例はいらんくない？」） */
	if ( $short ) return $name;

	/* 1個所のときは、その箇所に合った言い方を使います
	   （例：解体 →「解体工事の事例」、給湯器 →「給湯器交換の事例」） */
	if ( count( $cats ) === 1 ) return ymkrf_works_part_title_word( $cats[0] );

	/* 「お風呂・洗面化粧台などリフォーム事例」だと言葉のつながりが悪いので、
	   あいだに「の」を入れます。（2026/09/08 ユーザー指摘） */
	return $name . 'のリフォーム事例';
}

/**
 * ページの大見出し（H1）。
 *
 * ブラウザのタブとGoogleの検索結果には「◯◯リフォーム事例｜…」を使い、
 * ページの中の見出しからは「リフォーム事例」を外します。
 * 例）お風呂・洗面化粧台など｜能美市 S様｜約255万円・工期1週間
 */
function ymkrf_works_h1( $post_id ) {

	$head = ymkrf_works_title_head( $post_id, true );

	$area = ymkrf_works_area_name( $post_id );
	$ini  = trim( (string) get_post_meta( $post_id, '_ymkrf_initial', true ) );
	$who  = trim( $area . ( $ini !== '' ? ' ' . $ini . '様' : '' ) );

	$price = ymkrf_works_price_short( $post_id );
	$peri  = trim( (string) get_post_meta( $post_id, '_ymkrf_period', true ) );
	$peri  = ( $peri !== '' ) ? '工期' . $peri : '';

	$parts = array_values( array_filter( array( $head, $who ) ) );
	$t     = implode( '｜', $parts );

	$tail = array_values( array_filter( array( $price, $peri ) ) );
	if ( $tail ) $t .= ( $t !== '' ? '｜' : '' ) . implode( '・', $tail );

	return $t !== '' ? $t : get_the_title( $post_id );
}

/** 題名ぜんぶ */
function ymkrf_works_auto_title( $post_id ) {

	$head = ymkrf_works_title_head( $post_id );

	$area = ymkrf_works_area_name( $post_id );
	$ini  = trim( (string) get_post_meta( $post_id, '_ymkrf_initial', true ) );
	$who  = trim( $area . ( $ini !== '' ? ' ' . $ini . '様' : '' ) );

	$price = ymkrf_works_price_short( $post_id );
	$peri  = trim( (string) get_post_meta( $post_id, '_ymkrf_period', true ) );
	$peri  = ( $peri !== '' ) ? '工期' . $peri : '';

	$make = function ( $pr, $pe ) use ( $head, $who ) {
		$t = $head;
		if ( $who !== '' ) $t .= '｜' . $who;
		$tail = array_values( array_filter( array( $pr, $pe ) ) );
		if ( $tail ) $t .= '｜' . implode( '・', $tail );
		return $t;
	};

	/* Googleの検索結果は全角30字くらいで切れます。少し余裕をみて34字までにします */
	$t = $make( $price, $peri );
	if ( mb_strlen( $t ) > 34 ) $t = $make( $price, '' );
	if ( mb_strlen( $t ) > 34 ) $t = $make( '', '' );
	return $t;
}

/* むかしの関数名でも動くようにしておきます（取り込み画面から呼ばれます） */
function ymkrf_works_title_from_terms( $post_id ) {
	return ymkrf_works_auto_title( $post_id );
}

add_action( 'save_post_ymkrf_works', function ( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( wp_is_post_revision( $post_id ) ) return;

	$p = get_post( $post_id );
	if ( ! $p || $p->post_status === 'auto-draft' ) return;

	$auto = ymkrf_works_auto_title( $post_id );
	$prev = (string) get_post_meta( $post_id, '_ymkrf_auto_title', true );
	$now  = (string) $p->post_title;

	/* 手で書きかえた題名は、そのままにします。
	   （前に自動で入れた題名と、いまの題名がちがう＝手直しされた、と見ます） */
	$hand = ( $now !== '' && $prev !== '' && $now !== $prev );

	/* まだ一度も自動で入れていない記事のうち、
	   取り込んだ直後の題名や、前の書き方のものは作り直します */
	if ( $prev === '' && $now !== '' && ! preg_match( '/様[（(]|の施工事例/u', $now ) ) {
		$hand = true;
	}

	update_post_meta( $post_id, '_ymkrf_auto_title', $auto );

	if ( $hand || $now === $auto ) return;

	/* ★無名の関数なので __FUNCTION__ が使えません（2026/09/16 不具合を修正） */
	static $busy = false;
	if ( $busy ) return;
	$busy = true;
	wp_update_post( array( 'ID' => $post_id, 'post_title' => $auto ) );
	$busy = false;
}, 25 );

/* すでにある施工事例の題名を、新しい書き方に1回だけそろえます
   （数字を上げると、もう一度だけ走ります） */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_works_title_ver' ) === '3' ) return;
	if ( ! post_type_exists( 'ymkrf_works' ) ) return;

	$ids = get_posts( array(
		'post_type' => 'ymkrf_works', 'posts_per_page' => -1,
		'fields' => 'ids', 'post_status' => 'any',
	) );

	foreach ( (array) $ids as $id ) {
		$now = (string) get_post_field( 'post_title', $id );
		/* 手で書いた題名は、さわりません */
		if ( $now !== '' && ! preg_match( '/様[（(]|の施工事例/u', $now ) ) continue;

		$auto = ymkrf_works_auto_title( $id );
		update_post_meta( $id, '_ymkrf_auto_title', $auto );
		if ( $auto !== $now ) wp_update_post( array( 'ID' => $id, 'post_title' => $auto ) );
	}

	update_option( 'ymkrf_works_title_ver', '3' );
} );


/** URLの後半（＝案件番号）。番号が無いときは w-123 のようにします */
function ymkrf_works_make_slug( $post_id ) {

	/* 番号が2つ以上（カンマ区切り）のときは、いちばん最初の番号を使います。
	   URLは1つに決まっていないと、あとから変えられなくなるためです
	   （2026/09/29 ユーザー指示） */
	$nos = function_exists( 'ymkrf_case_no_list' ) ? ymkrf_case_no_list( $post_id ) : array();
	$raw = $nos ? $nos[0] : (string) get_post_meta( $post_id, '_ymkrf_case_no', true );

	$no = strtolower( preg_replace( '/[^0-9A-Za-z-]/', '', $raw ) );
	return $no !== '' ? $no : 'w-' . (int) $post_id;
}

/** 保存のたびに、URLの後半を案件番号にそろえます */
add_action( 'save_post_ymkrf_works', function ( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( wp_is_post_revision( $post_id ) ) return;

	$p = get_post( $post_id );
	if ( ! $p || $p->post_status === 'auto-draft' ) return;

	$want = ymkrf_works_make_slug( $post_id );
	$now  = rawurldecode( (string) $p->post_name );
	if ( preg_match( '/^' . preg_quote( $want, '/' ) . '(-[0-9]+)?$/', $now ) ) return;

	/* ★無名の関数なので __FUNCTION__ が使えません（2026/09/16 不具合を修正） */
	static $busy = false;
	if ( $busy ) return;
	$busy = true;
	wp_update_post( array(
		'ID'        => $post_id,
		'post_name' => wp_unique_post_slug( $want, $post_id, $p->post_status, $p->post_type, 0 ),
	) );
	$busy = false;
}, 30 );

/* 一覧に出す件数（3列ならびに合わせて12件ずつ） */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) return;
	if ( ! $q->is_post_type_archive( 'ymkrf_works' )
	  && ! $q->is_tax( array( 'ymkrf_works_cat', 'ymkrf_works_area' ) ) ) return;
	$q->set( 'posts_per_page', 12 );
} );

/* 部位・エリアの一覧も、施工事例の一覧と同じ見た目にします */
add_filter( 'template_include', function ( $tpl ) {
	if ( ! is_tax( array( 'ymkrf_works_cat', 'ymkrf_works_area' ) ) ) return $tpl;
	$found = locate_template( 'archive-ymkrf_works.php' );
	return $found ? $found : $tpl;
}, 20 );


/* ============================================================
   3. 表示に使う関数
   ============================================================ */

/* ------------------------------------------------------------
   3-a. 写真の白い余白を切り落とす

   お客様から届く写真には、左右（または上下）に白い帯が
   焼き込まれているものがあります。そのままだと見くらべスライダーに
   白い帯が出てしまうので、表示用に切り落としたものを作ります。

   ・元の写真はさわりません（-trim を付けた別ファイルを作ります）
   ・1回作ったら、その写真の情報として覚えておきます
   ・切る量がわずか（3%未満）なら、何もしません
   ------------------------------------------------------------ */

/** 切り落とし後のURL。作れないときは、もとのURLを返します */
function ymkrf_works_trim_url( $att_id, $size = 'large' ) {

	$att_id = (int) $att_id;
	$src    = wp_get_attachment_image_url( $att_id, $size );
	if ( ! $src ) return '';

	$done = get_post_meta( $att_id, '_ymkrf_trim', true );

	/* 'no' ＝ 切るところが無かった写真。もう調べません */
	if ( $done === 'no' ) return $src;
	if ( is_string( $done ) && $done !== '' && $done !== 'no' ) {
		$up = wp_get_upload_dir();
		if ( file_exists( trailingslashit( $up['basedir'] ) . $done ) ) {
			return trailingslashit( $up['baseurl'] ) . $done;
		}
	}

	$made = ymkrf_works_make_trim( $att_id );
	if ( $made === '' ) return $src;

	$up = wp_get_upload_dir();
	return trailingslashit( $up['baseurl'] ) . $made;
}

/** 実際に切り落としたファイルを作ります。作れたら uploads からの相対パスを返します */
function ymkrf_works_make_trim( $att_id ) {

	if ( ! function_exists( 'imagecreatefromjpeg' ) ) {
		update_post_meta( $att_id, '_ymkrf_trim', 'no' );
		return '';
	}

	$file = get_attached_file( $att_id );
	if ( ! $file || ! file_exists( $file ) ) return '';

	/* 原寸だとファイルが大きすぎるので、large の写真を切ります */
	$meta = wp_get_attachment_metadata( $att_id );
	if ( ! empty( $meta['sizes']['large']['file'] ) ) {
		$try = trailingslashit( dirname( $file ) ) . $meta['sizes']['large']['file'];
		if ( file_exists( $try ) ) $file = $try;
	}

	$info = @getimagesize( $file );
	if ( ! $info ) { update_post_meta( $att_id, '_ymkrf_trim', 'no' ); return ''; }

	switch ( $info[2] ) {
		case IMAGETYPE_JPEG: $im = @imagecreatefromjpeg( $file ); break;
		case IMAGETYPE_PNG:  $im = @imagecreatefrompng( $file );  break;
		case IMAGETYPE_WEBP: $im = function_exists( 'imagecreatefromwebp' ) ? @imagecreatefromwebp( $file ) : null; break;
		default: $im = null;
	}
	if ( ! $im ) { update_post_meta( $att_id, '_ymkrf_trim', 'no' ); return ''; }

	$w = imagesx( $im );
	$h = imagesy( $im );

	/* 白いかどうかの目安。まっ白でなくても、うすい色なら余白とみなします */
	$is_white = function ( $c ) {
		return ( $c >> 16 & 0xFF ) > 243 && ( $c >> 8 & 0xFF ) > 243 && ( $c & 0xFF ) > 243;
	};

	/* 1本の縦線・横線が、ぜんぶ白かどうかを見ます（間引いて速くしています） */
	$step_y = max( 1, (int) floor( $h / 60 ) );
	$step_x = max( 1, (int) floor( $w / 60 ) );

	$col_white = function ( $x ) use ( $im, $h, $step_y, $is_white ) {
		for ( $y = 0; $y < $h; $y += $step_y ) {
			if ( ! $is_white( imagecolorat( $im, $x, $y ) ) ) return false;
		}
		return true;
	};
	$row_white = function ( $y ) use ( $im, $w, $step_x, $is_white ) {
		for ( $x = 0; $x < $w; $x += $step_x ) {
			if ( ! $is_white( imagecolorat( $im, $x, $y ) ) ) return false;
		}
		return true;
	};

	$l = 0;        while ( $l < $w - 1 && $col_white( $l ) )      $l++;
	$r = $w - 1;   while ( $r > $l     && $col_white( $r ) )      $r--;
	$t = 0;        while ( $t < $h - 1 && $row_white( $t ) )      $t++;
	$b = $h - 1;   while ( $b > $t     && $row_white( $b ) )      $b--;

	$nw = $r - $l + 1;
	$nh = $b - $t + 1;

	/* 切る量がわずかなとき・切りすぎのときは、何もしません */
	if ( ( $nw >= $w * 0.97 && $nh >= $h * 0.97 )
	  || $nw < $w * 0.2 || $nh < $h * 0.2 ) {
		imagedestroy( $im );
		update_post_meta( $att_id, '_ymkrf_trim', 'no' );
		update_post_meta( $att_id, '_ymkrf_trim_wh', $w . ',' . $h );
		return '';
	}

	$new = imagecreatetruecolor( $nw, $nh );
	imagecopy( $new, $im, 0, 0, $l, $t, $nw, $nh );
	imagedestroy( $im );

	$up   = wp_get_upload_dir();
	$rel  = _wp_relative_upload_path( $file );
	$dir  = dirname( $rel );
	$base = pathinfo( $rel, PATHINFO_FILENAME );
	$out  = ( $dir === '.' ? '' : $dir . '/' ) . $base . '-ymkrftrim.jpg';
	$path = trailingslashit( $up['basedir'] ) . $out;

	wp_mkdir_p( dirname( $path ) );
	$ok = imagejpeg( $new, $path, 88 );
	imagedestroy( $new );

	if ( ! $ok ) { update_post_meta( $att_id, '_ymkrf_trim', 'no' ); return ''; }

	update_post_meta( $att_id, '_ymkrf_trim', $out );
	update_post_meta( $att_id, '_ymkrf_trim_wh', $nw . ',' . $nh );
	return $out;
}

/** 切り落としたあとの、たて・よこの比（よこ÷たて） */
function ymkrf_works_photo_ar( $att_id ) {
	ymkrf_works_trim_url( $att_id, 'large' );   /* まだなら、ここで作られます */

	$wh = (string) get_post_meta( $att_id, '_ymkrf_trim_wh', true );

	/* まだ覚えていないときは、切り落としたファイルから測って覚えます */
	if ( $wh === '' ) {
		$done = (string) get_post_meta( $att_id, '_ymkrf_trim', true );
		if ( $done !== '' && $done !== 'no' ) {
			$up = wp_get_upload_dir();
			$sz = @getimagesize( trailingslashit( $up['basedir'] ) . $done );
			if ( $sz && $sz[0] > 0 && $sz[1] > 0 ) {
				$wh = $sz[0] . ',' . $sz[1];
				update_post_meta( $att_id, '_ymkrf_trim_wh', $wh );
			}
		}
	}

	if ( $wh !== '' && strpos( $wh, ',' ) !== false ) {
		list( $w, $h ) = array_map( 'intval', explode( ',', $wh ) );
		if ( $w > 0 && $h > 0 ) return $w / $h;
	}

	$m = wp_get_attachment_metadata( $att_id );
	if ( ! empty( $m['width'] ) && ! empty( $m['height'] ) ) {
		return (float) $m['width'] / (float) $m['height'];
	}
	return 1.6;
}

/** 見くらべスライダーに出す1枚 */
function ymkrf_works_compare_img( $att_id, $which, $load, $post_id = 0 ) {
	$url = ymkrf_works_trim_url( $att_id, 'large' );
	if ( $url === '' ) return '';

	/* 画像の説明（ALT）は、その施工事例の中身から自動で作ります
	   （2026/09/17 ユーザー「お客様の声、施工事例とも自動でつけてください」） */
	if ( $post_id && function_exists( 'ymkrf_works_alt' ) ) {
		$alt = ymkrf_works_alt( $post_id, $which );
	} else {
		$alt = ( $which === 'before' ) ? '施工前' : '施工後';
	}

	return '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '"'
	     . ' loading="' . esc_attr( $load ) . '" decoding="async">';
}

/** Before / After の見くらべ。Before写真が無いときは、写真1枚だけ出します */
/**
 * 一覧のカードで、After写真1枚だけを出す事例か。
 * （2026/12/24 ユーザー「おすすめで1例やってみて」→ まず白山市のエコキュート 2607-0371 だけ）
 * よければ、ここを true にすると全部の事例がそうなります。
 */
function ymkrf_works_card_after_on( $post_id ) {
	/* 2026/12/24 ユーザー「一覧はスライドでよいよ」→ 使わないことに。しくみだけ残します */
	return false;
}

/**
 * 一覧のカードのスライダーで、写真のどこを見せるか（左・まん中・右）。
 * カードでは、Before・Afterのそれぞれが自分の半分の幅に収まるので、
 * えらんだ位置が、かならずその半分のまん中に来ます。
 * 登録画面の「一覧のカードで見せる位置」でえらびます。ふつうは「まん中」。
 * （2026/12/24 ユーザー「写真もうちょっと位置えらんでほしい」）
 */
function ymkrf_works_cardpos_choices() {
	return array( 'left' => '左', 'center' => 'まん中', 'right' => '右' );
}
function ymkrf_works_cardpos( $post_id, $which ) {
	$v = (string) get_post_meta( $post_id, '_ymkrf_cardpos_' . ( $which === 'before' ? 'b' : 'a' ), true );
	$map = array( 'left' => '12%', 'center' => '50%', 'right' => '88%' );
	return isset( $map[ $v ] ) ? $map[ $v ] : '50%';
}
/** 上下の位置（上・まん中・下）と、大きさ（そのまま・1.5倍・2倍）。ズームするときに効きます（2026/12/24） */
function ymkrf_works_cardpos_v_choices() {
	return array( 'top' => '上', 'center' => 'まん中', 'bottom' => '下' );
}
function ymkrf_works_cardzoom_choices() {
	return array( '1' => 'そのまま', '1.5' => '1.5倍', '2' => '2倍' );
}
function ymkrf_works_cardpos_v( $post_id, $which ) {
	$v = (string) get_post_meta( $post_id, '_ymkrf_cardposv_' . ( $which === 'before' ? 'b' : 'a' ), true );
	$map = array( 'top' => '15%', 'center' => '50%', 'bottom' => '85%' );
	return isset( $map[ $v ] ) ? $map[ $v ] : '50%';
}
/** カードの style に足す文字（;--fx-b:..;--fy-b:..;--zm-b:.. など） */
function ymkrf_works_cardview_css( $post_id, $before_id = 0, $after_id = 0 ) {
	$o = '';
	foreach ( array( 'before' => array( 'b', $before_id ), 'after' => array( 'a', $after_id ) ) as $w => $kv ) {
		list( $k, $att ) = $kv;
		list( $x, $y, $z ) = ymkrf_works_cardview( $post_id, $w );
		list( $fit, $zs ) = ymkrf_works_card_fit( $att, (float) $z );
		$o .= ';--fx-' . $k . ':' . (float) $x . '%;--fy-' . $k . ':' . (float) $y . '%;--zm-' . $k . ':' . (float) $z
		    . ';--fit-' . $k . ':' . $fit . ';--zs-' . $k . ':' . $zs;
	}
	return $o;
}

/**
 * 「引き」（1倍より小さく）のしくみ。
 * 1倍＝カードの半分いっぱい（はみ出すぶんは切れる）。いちばん小さく＝写真ぜんぶが入る大きさ。
 * そのあいだは、写真ぜんぶが入る形（contain）を r 倍まで大きくして、なめらかにつなぎます。
 * r ＝ いっぱいの大きさ ÷ ぜんぶ入る大きさ（カードの半分はたて2：よこ… 4:3の半分＝よこ÷たて 0.667）
 */
function ymkrf_works_card_r( $att_id ) {
	$a = $att_id ? (float) ymkrf_works_photo_ar( $att_id ) : 1.5;
	$b = 2 / 3;
	if ( $a <= 0 ) $a = 1.5;
	return max( $a / $b, $b / $a );
}
function ymkrf_works_card_zmin( $att_id ) {
	return round( 1 / ymkrf_works_card_r( $att_id ), 2 );
}
/** array( object-fit, 実際の拡大率 ) */
function ymkrf_works_card_fit( $att_id, $z ) {
	if ( $z >= 1 ) return array( 'cover', round( $z, 3 ) );
	$r = ymkrf_works_card_r( $att_id );
	return array( 'contain', round( max( 1, $z * $r ), 3 ) );
}

/**
 * 一覧のカードで使う「横の位置・縦の位置・大きさ」。array( x(0-100), y(0-100), zoom(引き〜3) )
 * 登録画面で自分で動かした値（_ymkrf_card_b / _ymkrf_card_a）があれば、それを使います。
 * 無ければ、前のボタン式の値（左・まん中・右など）から作ります。（2026/12/24）
 */
function ymkrf_works_cardview( $post_id, $which ) {
	$k = ( $which === 'before' ) ? 'b' : 'a';
	$v = (string) get_post_meta( $post_id, '_ymkrf_card_' . $k, true );
	if ( preg_match( '/^(\d{1,3}(?:\.\d+)?),(\d{1,3}(?:\.\d+)?),(\d(?:\.\d+)?)$/', $v, $m ) ) {
		return array( (string) min( 100, (float) $m[1] ), (string) min( 100, (float) $m[2] ), (string) max( 0.2, min( 3, (float) $m[3] ) ) );
	}
	return array(
		rtrim( ymkrf_works_cardpos( $post_id, $which ), '%' ),
		rtrim( ymkrf_works_cardpos_v( $post_id, $which ), '%' ),
		ymkrf_works_cardzoom( $post_id, $which ),
	);
}

function ymkrf_works_cardzoom( $post_id, $which ) {
	$v = (string) get_post_meta( $post_id, '_ymkrf_cardzoom_' . ( $which === 'before' ? 'b' : 'a' ), true );
	return in_array( $v, array( '1.5', '2' ), true ) ? $v : '1';
}

/** 一覧のカード用：After写真を切らずに1枚だけ */
function ymkrf_works_card_after( $post_id, $load ) {
	$as = ymkrf_works_photos( $post_id, 'after' );
	$id = $as ? (int) $as[0] : (int) get_post_thumbnail_id( $post_id );
	if ( ! $id ) return '';
	$url = ymkrf_works_trim_url( $id, 'large' );
	if ( $url === '' ) return '';
	$alt = function_exists( 'ymkrf_works_alt' ) ? ymkrf_works_alt( $post_id, 'after' ) : '施工後';
	return '<div class="p-work__cardafter"><img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '"'
	     . ' loading="' . esc_attr( $load ) . '" decoding="async">'
	     . '<span class="p-compare__tag p-compare__tag--after">AFTER</span></div>';
}

function ymkrf_works_compare( $post_id, $eager = false, $mode = 'card' ) {
	$bs = ymkrf_works_photos( $post_id, 'before' );
	$as = ymkrf_works_photos( $post_id, 'after' );
	$before_id = $bs ? (int) $bs[0] : 0;
	$after_id  = $as ? (int) $as[0] : (int) get_post_thumbnail_id( $post_id );
	$load      = $eager ? 'eager' : 'lazy';

	if ( ! $after_id && ! $before_id ) return '';

	/* 一覧のカード（事例ページの上の大きい写真ではないとき） */
	if ( $mode !== 'hero' && $after_id && ymkrf_works_card_after_on( $post_id ) ) {
		$card = ymkrf_works_card_after( $post_id, $load );
		if ( $card !== '' ) return $card;
	}

	/* 片方しか無いときは、ふつうの写真として出します */
	if ( ! $after_id || ! $before_id ) {
		$id  = $after_id ? $after_id : $before_id;
		$url = ymkrf_works_trim_url( $id, 'large' );
		$one = function_exists( 'ymkrf_works_alt' )
			? ymkrf_works_alt( $post_id, $after_id ? 'after' : 'before' ) : '';
		return '<div class="p-work__solo"><img src="' . esc_url( $url ) . '"'
		     . ' alt="' . esc_attr( $one ) . '"'
		     . ' loading="' . esc_attr( $load ) . '" decoding="async"></div>';
	}

	/* 枠の形は、2枚の写真の平均に合わせます。
	   こうすると、切り取られて大きく写りすぎるのを防げます。 */
	$ar = ( ymkrf_works_photo_ar( $before_id ) + ymkrf_works_photo_ar( $after_id ) ) / 2;
	$ar = max( 0.8, min( 1.9, $ar ) );

	/* 一覧のカードは「それぞれの半分に収める」形。見せる位置は事例ごとにえらべます（2026/12/24） */
	$split = ( $mode !== 'hero' );
	$h  = '<div class="p-compare' . ( $split ? ' p-compare--split' : '' ) . '" data-compare style="--pos:50%;--cmp-ar:' . esc_attr( round( $ar, 3 ) )
	    . ( $split ? ymkrf_works_cardview_css( $post_id, $before_id, $after_id ) : '' ) . '">';
	$h .= '<div class="p-compare__layer p-compare__layer--before">'
	    . ymkrf_works_compare_img( $before_id, 'before', $load, $post_id ) . '</div>';
	$h .= '<div class="p-compare__layer p-compare__layer--after">'
	    . ymkrf_works_compare_img( $after_id, 'after', $load, $post_id ) . '</div>';
	$h .= '<span class="p-compare__tag p-compare__tag--before">BEFORE</span>';
	$h .= '<span class="p-compare__tag p-compare__tag--after">AFTER</span>';
	$h .= '<span class="p-compare__handle"></span>';
	$h .= '<span class="p-compare__hint">← 左右に動かして見くらべる →</span>';
	$h .= '</div>';
	return $h;
}

/**
 * 施工事例のページで、Before と After を2枚ならべて出します。
 * 写真を切らずに全体を見せるので、新しい商品がかならず写ります。
 * 押すと大きく開きます。
 * （2026/12/23 ユーザー「写真のいれかたがいまいち…ほぼ商品うつってない」→「2枚ならべる」）
 * 片方しか無いときは '' を返します（そのときは ymkrf_works_compare() の1枚表示を使います）。
 */
function ymkrf_works_pair( $post_id, $stack = false ) {
	$bs = ymkrf_works_photos( $post_id, 'before' );
	$as = ymkrf_works_photos( $post_id, 'after' );
	$before_id = $bs ? (int) $bs[0] : 0;
	$after_id  = $as ? (int) $as[0] : (int) get_post_thumbnail_id( $post_id );
	if ( ! $before_id || ! $after_id ) return '';

	/* 2枚の枠の形は同じにします（写真の平均）。写真は切らずに枠の中に収めます */
	$ar = ( ymkrf_works_photo_ar( $before_id ) + ymkrf_works_photo_ar( $after_id ) ) / 2;
	$ar = max( 0.75, min( 1.8, $ar ) );

	$one = function ( $id, $which, $tag ) use ( $post_id ) {
		$url  = ymkrf_works_trim_url( $id, 'large' );
		$full = wp_get_attachment_image_url( $id, 'full' );
		if ( $url === '' ) return '';
		$alt = function_exists( 'ymkrf_works_alt' ) ? ymkrf_works_alt( $post_id, $which ) : $tag;
		return '<figure class="p-workpair__item p-workpair__item--' . $which . '">'
		     . '<a class="p-workpair__link js-lightbox" href="' . esc_url( $full ? $full : $url ) . '"'
		     . ' data-caption="' . esc_attr( $alt !== '' ? $alt : $tag ) . '"'
		     . ' aria-label="' . esc_attr( $tag . 'の写真を大きく見る' ) . '">'
		     . '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt ) . '" loading="eager" decoding="async">'
		     . '</a>'
		     . '<figcaption class="p-workpair__tag">' . esc_html( $tag ) . '</figcaption>'
		     . '</figure>';
	};

	$b = $one( $before_id, 'before', 'BEFORE' );
	$a = $one( $after_id, 'after', 'AFTER' );
	if ( $b === '' || $a === '' ) return '';

	/* 余白が出ないように、それぞれの写真の形のまま、高さをそろえて横にならべます。
	   （写真の横の長さの比で幅を分けるので、高さが同じになり、切れも余白もありません）（2026/12/24 ユーザー「余白があるの…ダサい」） */
	$arb = max( 0.4, min( 2.5, (float) ymkrf_works_photo_ar( $before_id ) ) );
	$ara = max( 0.4, min( 2.5, (float) ymkrf_works_photo_ar( $after_id ) ) );
	return '<div class="p-workpair' . ( $stack ? ' p-workpair--stack' : '' ) . '" style="--pair-ar:' . esc_attr( round( $ar, 3 ) )
	     . ';--ar-b:' . esc_attr( round( $arb, 4 ) ) . ';--ar-a:' . esc_attr( round( $ara, 4 ) ) . '">'
	     . $b . '<span class="p-workpair__arrow" aria-hidden="true"></span>' . $a . '</div>';
}

/** 部位・エリアの名前を配列で返します */
function ymkrf_works_term_names( $post_id, $tax ) {
	$ts = get_the_terms( $post_id, $tax );
	if ( ! $ts || is_wp_error( $ts ) ) return array();

	/* 部位は、決めた順（キッチン → お風呂 → …）にそろえます */
	if ( $tax === 'ymkrf_works_cat' ) {
		$order = array_keys( ymkrf_works_parts_master() );
		usort( $ts, function ( $a, $b ) use ( $order ) {
			$ia = array_search( $a->slug, $order, true ); if ( $ia === false ) $ia = 900;
			$ib = array_search( $b->slug, $order, true ); if ( $ib === false ) $ib = 900;
			if ( $ia === $ib ) return strcmp( $a->name, $b->name );
			return ( $ia < $ib ) ? -1 : 1;
		} );
	}

	return wp_list_pluck( $ts, 'name' );
}

/**
 * 見くらべに使った1枚目より後ろの写真を、小さく並べます。
 * 見くらべスライダーのすぐ下に置きます。押すと大きく開きます。
 * 並びは Before2枚目以降 → 施工中 → After2枚目以降 です。
 */
function ymkrf_works_gallery( $post_id ) {

	$sets = array(
		array( 'before', 'BEFORE', '前', 'before', 1 ),
		array( 'during', '施工中',  '中', 'during', 0 ),
		array( 'after',  'AFTER',  '後', 'after',  1 ),
	);

	$items = array();
	foreach ( $sets as $set ) {
		list( $which, $cap, $mark, $mod, $skip ) = $set;
		$ids = array_slice( ymkrf_works_photos( $post_id, $which ), $skip );
		/* 何枚目かも持っておきます（ALTを「（2枚目）」と分けるため） */
		foreach ( $ids as $k => $id ) $items[] = array( $id, $cap, $mark, $mod, $which, $skip + $k + 1 );
	}
	if ( ! $items ) return '';

	$h = '<div class="p-work__thumbs">';
	foreach ( $items as $it ) {
		list( $id, $cap, $mark, $mod, $which, $no ) = $it;
		$full = wp_get_attachment_image_url( $id, 'full' );

		/* 画像の説明（ALT）は、その施工事例の中身から自動で作ります（2026/09/17） */
		$galt = function_exists( 'ymkrf_works_alt' ) ? ymkrf_works_alt( $post_id, $which, $no ) : '';

		$h .= '<a class="p-work__thumb2 js-lightbox" href="' . esc_url( (string) $full ) . '"'
		    . ' data-caption="' . esc_attr( $galt !== '' ? $galt : $cap . 'の写真' ) . '"'
		    . ' aria-label="' . esc_attr( $cap . 'の写真を大きく見る' ) . '">'
		    . wp_get_attachment_image( $id, 'thumbnail', false, array(
		        'loading' => 'lazy', 'decoding' => 'async', 'alt' => $galt ) )
		    . '<span class="p-work__tmark p-work__tmark--' . esc_attr( $mod ) . '">' . esc_html( $mark ) . '</span>'
		    . '</a>';
	}
	return $h . '</div>';
}

/* ------------------------------------------------------------
   3-b. おこなった工事（1行に1つ）
        以前は本文の箇条書きで作っていましたが、
        営業の方が入れやすいように、専用の入力欄にしました。
   ------------------------------------------------------------ */

/** 入力された文字を、1行1つに整えます */
function ymkrf_works_items_clean( $text ) {
	$t = str_replace( array( "\r\n", "\r" ), "\n", (string) $text );
	$out = array();
	foreach ( explode( "\n", $t ) as $line ) {
		/* 行頭の ・ ※ - * 1. などは、あってもなくても良いようにします */
		$line = preg_replace( '/^[\s\x{3000}]*[・･\-\*※•◦o○●]?[\s\x{3000}]*/u', '', $line );
		$line = preg_replace( '/^[0-9０-９]+[\.．、)）]\s*/u', '', $line );
		$line = trim( sanitize_text_field( $line ) );
		if ( $line !== '' ) $out[] = $line;
	}
	return implode( "\n", $out );
}

/** おこなった工事（配列） */
function ymkrf_works_items( $post_id ) {
	$v = (string) get_post_meta( $post_id, '_ymkrf_work_items', true );
	if ( trim( $v ) === '' ) return array();
	return array_values( array_filter( array_map( 'trim', explode( "\n", $v ) ) ) );
}

/** 入力欄に出す文字。まだ入れていない記事は、本文の箇条書きから拾います */
function ymkrf_works_items_text( $post_id ) {
	$v = (string) get_post_meta( $post_id, '_ymkrf_work_items', true );
	if ( trim( $v ) !== '' ) return $v;

	$body = (string) get_post_field( 'post_content', $post_id );
	return implode( "\n", ymkrf_works_items_from_html( $body ) );
}

/** 本文のHTMLから <li> を取り出します（引っ越し用） */
function ymkrf_works_items_from_html( $html ) {
	$out = array();
	if ( preg_match_all( '#<li[^>]*>(.*?)</li>#isu', (string) $html, $m ) ) {
		foreach ( $m[1] as $li ) {
			$t = trim( wp_strip_all_tags( $li ) );
			$t = trim( preg_replace( '/\s+/u', ' ', $t ) );
			if ( $t !== '' ) $out[] = $t;
		}
	}
	return $out;
}

/** ページに出す箇条書き */
function ymkrf_works_items_html( $post_id ) {
	$items = ymkrf_works_items( $post_id );
	if ( ! $items ) return '';
	$h = '<ul class="p-work__list">';
	foreach ( $items as $it ) $h .= '<li>' . esc_html( $it ) . '</li>';
	return $h . '</ul>';
}

/* すでにある記事の本文の箇条書きを、入力欄のほうへ1回だけ引っ越します
   （数字を上げると、もう一度だけ走ります） */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_works_items_ver' ) === '2' ) return;
	if ( ! post_type_exists( 'ymkrf_works' ) ) return;

	$ids = get_posts( array(
		'post_type' => 'ymkrf_works', 'posts_per_page' => -1,
		'fields' => 'ids', 'post_status' => 'any',
	) );

	foreach ( (array) $ids as $id ) {

		$body = (string) get_post_field( 'post_content', $id );

		if ( trim( (string) get_post_meta( $id, '_ymkrf_work_items', true ) ) === '' ) {
			$items = ymkrf_works_items_from_html( $body );
			if ( $items ) update_post_meta( $id, '_ymkrf_work_items', implode( "\n", $items ) );
		}

		/* 本文からは箇条書きだけを取りのぞきます（写真や文章は残します） */
		$rest = preg_replace( '#<(ul|ol)[^>]*>.*?</\1>#isu', '', $body );
		/* ブロックエディターの目じるし（<!-- wp:list --> など）も消します */
		$rest = preg_replace( '#<!--\s*/?wp:list[^>]*-->#isu', '', (string) $rest );
		$rest = trim( preg_replace( '/(\R\s*){3,}/u', "\n\n", (string) $rest ) );

		if ( $rest !== $body ) {
			wp_update_post( array( 'ID' => $id, 'post_content' => $rest ) );
		}
	}

	update_option( 'ymkrf_works_items_ver', '2' );
} );


/** 一覧に出す短い説明 */
function ymkrf_works_excerpt( $post_id, $len = 80 ) {
	$p = get_post( $post_id );
	if ( ! $p ) return '';
	$t = $p->post_excerpt !== '' ? $p->post_excerpt : wp_strip_all_tags( $p->post_content );
	if ( trim( $t ) === '' ) $t = implode( '／', ymkrf_works_items( $post_id ) );
	$t = trim( preg_replace( '/\s+/u', ' ', $t ) );
	return mb_strimwidth( $t, 0, $len * 2, '…', 'UTF-8' );
}

/* 抜粋（＝検索結果に出る説明文）が空のときは、
   本文やおこなった工事から自動で入れておきます。（2026/09/08） */
add_action( 'save_post_ymkrf_works', function ( $post_id ) {

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( wp_is_post_revision( $post_id ) ) return;

	$p = get_post( $post_id );
	if ( ! $p || trim( (string) $p->post_excerpt ) !== '' ) return;

	$x = trim( ymkrf_works_excerpt( $post_id, 90 ) );
	if ( $x === '' || $x === '…' ) return;

	/* ★無名の関数なので __FUNCTION__ が使えません（2026/09/16 不具合を修正） */
	static $busy = false;
	if ( $busy ) return;
	$busy = true;
	wp_update_post( array( 'ID' => $post_id, 'post_excerpt' => $x ) );
	$busy = false;
}, 40 );


/* 検索結果の説明文。
   SEO SIMPLE PACK の「%_page_contents_%」は本文しか見ないため、
   本文が空の取り込みぶんでは説明文が出ませんでした。
   抜粋 → 備考 → 使った商品 の順に組み立てて、こちらで出します。
   （2026/09/09） */
add_action( 'wp_head', function () {

	if ( ! is_singular( 'ymkrf_works' ) ) return;
	$id = get_the_ID();

	$d = trim( (string) get_post_field( 'post_excerpt', $id ) );
	if ( $d === '' ) $d = trim( wp_strip_all_tags( (string) get_post_field( 'post_content', $id ) ) );
	if ( $d === '' ) $d = implode( '／', ymkrf_works_items( $id ) );

	/* 「どこの・だれの・いくら」を頭に付けて、1件ずつ違う文にします */
	$head = array();
	$area = ymkrf_works_area_name( $id );
	$cats = ymkrf_works_term_names( $id, 'ymkrf_works_cat' );
	if ( $area ) $head[] = $area;
	if ( $cats ) $head[] = implode( '・', array_slice( $cats, 0, 3 ) ) . 'のリフォーム';
	$pr = ymkrf_works_price_short( $id );
	if ( $pr ) $head[] = $pr;

	$desc = implode( '／', $head );
	if ( $d !== '' ) $desc .= ( $desc !== '' ? '。' : '' ) . $d;
	$desc = trim( preg_replace( '/\s+/u', ' ', $desc ) );
	if ( $desc === '' ) return;

	/* SEOテスト（inc/functions-works-seo.php）で中身を差しかえられるようにしています（2026/12/04） */
	$desc = (string) apply_filters( 'ymkrf_works_meta_desc', $desc, $id );
	echo '<meta name="description" content="'
	   . esc_attr( mb_strimwidth( $desc, 0, 240, '…', 'UTF-8' ) ) . '">' . "\n";
}, 1 );


/** 同じ案件番号のお客様の声（公開ぶんだけ） */
function ymkrf_works_linked_voices( $post_id ) {

	/* カンマ区切りで2つ以上の案件番号が入っていても、
	   1つでも重なっているお客様の声をぜんぶ出します
	   （2026/09/29 ユーザー指示。中身は inc/functions-case-no.php） */
	if ( function_exists( 'ymkrf_case_linked' ) ) {
		$ids = ymkrf_case_linked( $post_id, 'ymkrf_voice', 5 );
		if ( ! $ids ) return array();
		return get_posts( array(
			'post_type'      => 'ymkrf_voice',
			'post__in'       => $ids,
			'orderby'        => 'post__in',
			'posts_per_page' => 5,
			'post_status'    => 'publish',
		) );
	}

	$no = trim( (string) get_post_meta( $post_id, '_ymkrf_case_no', true ) );
	if ( $no === '' ) return array();
	return get_posts( array(
		'post_type'      => 'ymkrf_voice',
		'posts_per_page' => 5,
		'post_status'    => 'publish',
		'meta_query'     => array( array( 'key' => '_ymkrf_case_no', 'value' => $no ) ),
	) );
}

/** ほかの施工事例（同じ部位 → 同じ店舗 → 新しい順） */
function ymkrf_works_related( $post_id, $num = 3 ) {
	$cats = wp_get_post_terms( $post_id, 'ymkrf_works_cat', array( 'fields' => 'ids' ) );
	$base = array(
		'post_type'      => 'ymkrf_works',
		'posts_per_page' => $num,
		'post_status'    => 'publish',
		'post__not_in'   => array( $post_id ),
		'orderby'        => 'date',
	);

	$out = array();
	if ( $cats && ! is_wp_error( $cats ) ) {
		$out = get_posts( $base + array( 'tax_query' => array( array(
			'taxonomy' => 'ymkrf_works_cat', 'field' => 'term_id', 'terms' => $cats,
		) ) ) );
	}
	if ( count( $out ) < $num ) {
		$skip = array_merge( array( $post_id ), wp_list_pluck( $out, 'ID' ) );
		$add  = get_posts( array(
			'post_type' => 'ymkrf_works', 'posts_per_page' => $num - count( $out ),
			'post_status' => 'publish', 'post__not_in' => $skip, 'orderby' => 'date',
		) );
		$out = array_merge( $out, $add );
	}
	return $out;
}


/* ============================================================
   4. 管理画面の一覧

   「お客様の声」の一覧と同じ並びにそろえています。

     タイトル／案件番号／施工店舗／お客様／リフォーム箇所／お客様の声／日付

   上のしぼり込みは、日付のかわりに
   「リフォーム箇所」と「施工店舗」を出しています。
   ============================================================ */

/* 列の並び。
   inc/functions-voice.php で 案件番号 と お客様の声 が足されたあとに
   組み立て直すので、順番は 20（あと）にしています。 */
/* 一覧の列。案件番号を主役にして、題名の列は出しません。
   （題名は長くて、探すときの手がかりになりにくいためです）
   案件番号の欄が、そのまま編集をひらくリンクになります。 */
add_filter( 'manage_ymkrf_works_posts_columns', function ( $cols ) {
	$new = array();
	if ( isset( $cols['cb'] ) ) $new['cb'] = $cols['cb'];

	/* WordPressの「題名」の列をそのまま借りて、名前だけ案件番号にします。
	   こうすると、編集・ゴミ箱などのリンクもこの欄に出ます。 */
	$new['title'] = '案件番号';

	$new['ymkrf_wshop']  = '施工店舗';
	$new['ymkrf_wstaff'] = '担当者';
	$new['ymkrf_wpart']  = 'リフォーム箇所';
	$new['ymkrf_voice']  = isset( $cols['ymkrf_voice'] ) ? $cols['ymkrf_voice'] : 'お客様の声';

	/* 残り（日付など）は、そのうしろに置きます */
	foreach ( $cols as $k => $v ) {
		if ( $k === 'title' ) continue;
		if ( ! isset( $new[ $k ] ) ) $new[ $k ] = $v;
	}
	return $new;
}, 20 );

/* 題名の欄に出す文字を、案件番号に差し替えます。
   案件番号がまだ入っていない記事は、題名のままにします
   （まっ白だと、どれを直せばよいか分からなくなるためです）。 */
add_filter( 'the_title', function ( $title, $post_id = 0 ) {
	if ( ! is_admin() ) return $title;
	$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $s || $s->id !== 'edit-ymkrf_works' ) return $title;
	if ( get_post_type( $post_id ) !== 'ymkrf_works' ) return $title;

	$no = trim( (string) get_post_meta( $post_id, '_ymkrf_case_no', true ) );
	return ( $no !== '' ) ? $no : '（案件番号なし）' . $title;
}, 10, 2 );

/* 案件番号の形がおかしいものを、一覧で赤字にします。

   ただしい形は「4けた－4けた」（例：2601-0395）です。
   取り込んだぶんに、いくつかおかしいものがまざっています。
     ・2026年3月           … 完工時期が入ってしまっている
     ・2410-00732410-0073  … 同じ番号が2回
     ・1910-020            … けたが足りない

   一覧の1列目は、WordPressの「題名」の欄を借りているので、
   こちらから色の指定（HTML）を入れられません。
   そこで、画面が出たあとに色を付けています。
   施工事例と、お客様の声の両方に効きます。
   （2026/09/08 ユーザー依頼「おかしい物は案件番号を赤字にしておいて」） */
add_action( 'admin_footer-edit.php', function () {

	$s = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $s ) return;
	if ( ! in_array( $s->id, array( 'edit-ymkrf_works', 'edit-ymkrf_voice' ), true ) ) return;
	?>
	<style>
	  .ymkrf-caseng{color:#d63638!important;font-weight:700}
	  .ymkrf-caseng-note{color:#d63638;font-size:11px;margin-left:6px;white-space:nowrap}
	</style>
	<script>
	(function () {
	  /* カンマ区切りで2つ以上の番号が入っていてもよいことにしました
	     （2026/09/29 ユーザー指示。例：2604-0365,2605-0083） */
	  var ok = /^[0-9]{4}-[0-9]{4}(,[0-9]{4}-[0-9]{4})*$/;
	  var rows = document.querySelectorAll('#the-list .row-title');
	  for (var i = 0; i < rows.length; i++) {
	    var el = rows[i];
	    var t  = (el.textContent || '').trim();
	    if (t === '') continue;
	    if (t.indexOf('（案件番号なし）') === 0) continue;   /* 未入力はそのまま */
	    if (ok.test(t)) continue;                            /* 正しい形 */
	    el.classList.add('ymkrf-caseng');
	    var n = document.createElement('span');
	    n.className = 'ymkrf-caseng-note';
	    n.textContent = '要確認';
	    el.parentNode.insertBefore(n, el.nextSibling);
	  }
	})();
	</script>
	<?php
} );

add_action( 'manage_ymkrf_works_posts_custom_column', function ( $col, $post_id ) {
	$none = '<span style="color:#a7aaad">—</span>';

	switch ( $col ) {
		case 'ymkrf_wshop':
			$v = ymkrf_works_shop_name( $post_id );
			echo $v ? esc_html( $v ) : $none;
			break;
		case 'ymkrf_wstaff':
			$sv = trim( (string) get_post_meta( $post_id, '_ymkrf_staff', true ) );
			echo ymkrf_staff_admin_cell( strpos( $sv, 'shop-' ) === 0 ? $sv : (int) $sv );
			break;

		case 'ymkrf_wpart':
			$ts = get_the_terms( $post_id, 'ymkrf_works_cat' );
			if ( ! $ts || is_wp_error( $ts ) ) { echo $none; break; }
			$out = array();
			foreach ( $ts as $t ) {
				$out[] = '<a href="' . esc_url( add_query_arg( array(
					'post_type'      => 'ymkrf_works',
					'ymkrf_works_cat' => $t->slug,
				), admin_url( 'edit.php' ) ) ) . '">' . esc_html( $t->name ) . '</a>';
			}
			echo implode( '／', $out );
			break;
	}
}, 10, 2 );

/* 見出しを押すと並べかえできる列（施工店舗） */
add_filter( 'manage_edit-ymkrf_works_sortable_columns', function ( $cols ) {
	$cols['ymkrf_wshop'] = 'ymkrf_wshop';
	return $cols;
}, 20 );

add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() ) return;
	if ( $q->get( 'post_type' ) !== 'ymkrf_works' ) return;

	if ( $q->get( 'orderby' ) === 'ymkrf_wshop' ) {
		$q->set( 'meta_key', '_ymkrf_shop' );
		$q->set( 'orderby', 'meta_value' );
	}
} );

/* 「すべての日付」のプルダウンは使わないので消します
   （かわりに リフォーム箇所 と 施工店舗 を出します） */
add_filter( 'disable_months_dropdown', function ( $disable, $post_type ) {
	return ( $post_type === 'ymkrf_works' ) ? true : $disable;
}, 10, 2 );

add_action( 'restrict_manage_posts', function ( $post_type ) {
	if ( $post_type !== 'ymkrf_works' ) return;

	/* リフォーム箇所（トップページのリフォームメニューの順に出します） */
	$now   = isset( $_GET['ymkrf_works_cat'] ) ? sanitize_title( wp_unslash( $_GET['ymkrf_works_cat'] ) ) : '';
	$terms = get_terms( array( 'taxonomy' => 'ymkrf_works_cat', 'hide_empty' => false ) );
	if ( $terms && ! is_wp_error( $terms ) ) {
		$by = array();
		foreach ( $terms as $t ) $by[ $t->slug ] = $t;

		$sorted = array();
		foreach ( array_keys( ymkrf_works_parts_master() ) as $slug ) {
			if ( isset( $by[ $slug ] ) ) { $sorted[] = $by[ $slug ]; unset( $by[ $slug ] ); }
		}
		foreach ( $by as $t ) $sorted[] = $t;

		echo '<select name="ymkrf_works_cat"><option value="">すべてのリフォーム箇所</option>';
		foreach ( $sorted as $t ) {
			echo '<option value="' . esc_attr( $t->slug ) . '" ' . selected( $now, $t->slug, false ) . '>'
			   . esc_html( $t->name ) . '（' . (int) $t->count . '）</option>';
		}
		echo '</select>';
	}

	/* 施工店舗 */
	$snow  = isset( $_GET['ymkrf_shop_filter'] ) ? sanitize_title( wp_unslash( $_GET['ymkrf_shop_filter'] ) ) : '';
	$shops = get_terms( array( 'taxonomy' => 'ymkrf_shop', 'hide_empty' => false ) );
	if ( $shops && ! is_wp_error( $shops ) ) {
		echo '<select name="ymkrf_shop_filter"><option value="">すべての施工店舗</option>';
		foreach ( $shops as $sh ) {
			echo '<option value="' . esc_attr( $sh->slug ) . '" ' . selected( $snow, $sh->slug, false ) . '>'
			   . esc_html( $sh->name ) . '</option>';
		}
		echo '</select>';
	}
} );

/* 施工店舗のしぼり込み（リフォーム箇所は分類なので、WordPressがそのまま効かせます） */
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() ) return;
	if ( $q->get( 'post_type' ) !== 'ymkrf_works' ) return;
	if ( empty( $_GET['ymkrf_shop_filter'] ) ) return;

	$q->set( 'meta_query', array( array(
		'key'   => '_ymkrf_shop',
		'value' => sanitize_title( wp_unslash( $_GET['ymkrf_shop_filter'] ) ),
	) ) );
} );

add_action( 'admin_head', function () {
	$s = get_current_screen();
	if ( ! $s || $s->id !== 'edit-ymkrf_works' ) return;
	echo '<style>
	  .column-title{width:130px}
	  .column-ymkrf_wshop{width:110px}
	  .column-ymkrf_wstaff{width:130px}
	  .column-ymkrf_wpart{width:180px}
	  .column-ymkrf_voice{width:110px}
	  .column-date{width:130px}
	</style>';
} );


/* ============================================================
   4-b. 左メニューを「部位ごと」に分けます
        （2026/09/07 ユーザー指示「見にくいし探しにくいので
          施工箇所により分けたい／商品登録のように」）

        施工事例
        　キッチン（79）
        　お風呂（87）
        　トイレ（495）
        　…（部位の数だけ）

        商品の登録画面とまったく同じ作りです。
        いちばん上には、見えない「施工事例（すべて）」が残っています。
        WordPress は「施工事例」を押したとき、いちばん上の項目を開く
        しくみなので、消すと押しただけでキッチンが開いてしまいます。
        そのため、置いたまま画面上だけ隠しています。
   ============================================================ */

/* ------------------------------------------------------------
   左メニューの「部位ごとの入口」は出しません
   （2026/09/16 ユーザー指示「商品と同じようにしてほしい」）

   部位は「施工事例」を押したときの画面（下の ymkrf_works_cats_page）で
   カードからえらびます。左メニューに同じものを並べると二重になるため、
   やめました。
   ------------------------------------------------------------ */

/** 部位をえらぶ画面（「施工事例」を押すと、これが出ます） */
if ( ! function_exists( 'ymkrf_works_cats_page' ) ) :
function ymkrf_works_cats_page() {

	$terms = get_terms( array(
		'taxonomy'   => 'ymkrf_works_cat',
		'hide_empty' => false,
		'parent'     => 0,
	) );
	if ( is_wp_error( $terms ) ) $terms = array();

	/* 並べる順は、施工事例の部位の決めごと（1-a）と同じにします。 */
	$order = array_keys( ymkrf_works_parts_master() );
	usort( $terms, function ( $a, $b ) use ( $order ) {
		$ia = array_search( $a->slug, $order, true );
		$ib = array_search( $b->slug, $order, true );
		if ( $ia === false ) $ia = 900;
		if ( $ib === false ) $ib = 900;
		if ( $ia === $ib ) return strcmp( $a->slug, $b->slug );
		return $ia - $ib;
	} );

	$counts = ymkrf_works_cat_counts();

	/* ぜんぶの件数（カードの「すべての施工事例」に使います） */
	$n   = wp_count_posts( 'ymkrf_works' );
	$all = array(
		'pub'   => (int) $n->publish,
		'other' => (int) $n->draft + (int) $n->pending + (int) $n->future + (int) $n->private,
	);

	$url = function ( $slug ) {
		return admin_url( 'edit.php?post_type=ymkrf_works'
			. ( $slug ? '&ymkrf_works_cat=' . rawurlencode( $slug ) : '' ) );
	};

	/* カードまるごとがリンクです。押すと、その部位の一覧が開きます。 */
	$card = function ( $name, $slug, $c, $note = '' ) use ( $url ) {
		?>
		<a class="ymkrf-wc__card<?php echo $slug ? ' ymkrf-wc__card--cat' : ' ymkrf-wc__card--all'; ?>"
		   href="<?php echo esc_url( $url( $slug ) ); ?>">
		  <span class="ymkrf-wc__name"><?php echo esc_html( $name ); ?></span>
		  <?php if ( $note ) : ?><span class="ymkrf-wc__note"><?php echo esc_html( $note ); ?></span><?php endif; ?>
		  <span class="ymkrf-wc__cnt">
		    <?php if ( $c['pub'] ) : ?>
		      <span class="ymkrf-wc__pub">公開中 <?php echo (int) $c['pub']; ?>件</span>
		    <?php else : ?>
		      <span class="ymkrf-wc__zero">公開中の事例なし</span>
		    <?php endif; ?>
		    <?php if ( $c['other'] ) : ?>
		      <span class="ymkrf-wc__other">ほか <?php echo (int) $c['other']; ?>件（下書き・非公開）</span>
		    <?php endif; ?>
		  </span>
		</a>
		<?php
	};
	?>
	<div class="wrap ymkrf-wc">
	  <h1>施工事例</h1>

	  <h2 class="ymkrf-wc__h2">部位からえらぶ</h2>
	  <div class="ymkrf-wc__grid">
	    <?php foreach ( $terms as $t ) {
	      $c = isset( $counts[ $t->term_id ] ) ? $counts[ $t->term_id ]
	                                           : array( 'pub' => 0, 'other' => 0 );
	      $card( $t->name, $t->slug, $c );
	    } ?>
	  </div>

	  <h2 class="ymkrf-wc__h2">まとめて見る</h2>
	  <div class="ymkrf-wc__grid">
	    <?php $card( 'すべての施工事例', '', $all, '部位を分けずに、ぜんぶ見ます。' ); ?>
	  </div>
	</div>

	<style>
	  .ymkrf-wc__h2{margin:26px 0 10px;padding-left:9px;font-size:15px;
	    border-left:4px solid #fe3301;line-height:1.5}
	  .ymkrf-wc__grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(268px,1fr));gap:12px}
	  .ymkrf-wc__card{display:block;padding:13px 16px;background:#fff;border:1px solid #dcdcde;
	    border-radius:6px;text-decoration:none;color:inherit;transition:border-color .15s,box-shadow .15s}
	  .ymkrf-wc__card:hover{box-shadow:0 1px 6px rgba(0,0,0,.08)}
	  /* 「すべての施工事例」はオレンジ、部位はグリーンで囲みます */
	  .ymkrf-wc__card--all{border-color:#fe3301;background:#fff8f5}
	  .ymkrf-wc__card--all:hover{border-color:#fe3301}
	  .ymkrf-wc__card--cat{border-color:#00782a;background:#eff8f2}
	  .ymkrf-wc__card--cat:hover{border-color:#005a1f;background:#e4f3ea}
	  .ymkrf-wc__name{display:block;font-size:15px;font-weight:700;line-height:1.4}
	  .ymkrf-wc__note{display:block;margin-top:3px;font-size:11.5px;color:#787878;line-height:1.5}
	  .ymkrf-wc__cnt{display:block;margin-top:7px;font-size:12.5px;line-height:1.6}
	  .ymkrf-wc__cnt span{display:block}
	  .ymkrf-wc__pub{color:#00782a;font-weight:700}
	  .ymkrf-wc__zero{color:#a7aaad}
	  .ymkrf-wc__other{color:#787878}
	</style>
	<?php
}
endif;

/* ★いちばん上に置くと、「施工事例」を押したときにこの画面が開きます。
     並べかえは、下の「並べかた」でしています。 */
add_action( 'admin_menu', function () {
	add_submenu_page(
		'edit.php?post_type=ymkrf_works',
		'部位からえらぶ', '部位からえらぶ',
		'edit_posts', 'ymkrf-works-cats', 'ymkrf_works_cats_page'
	);
}, 996 );

/**
 * 部位ごとの件数（下書き・公開の両方）。
 * 1回のSQLで数えて、5分だけ覚えておきます。
 * （2,000件をこえるので、毎回数えると管理画面が重くなります）
 */
function ymkrf_works_cat_counts() {

	/* 公開ぶんと、それ以外（下書きなど）を分けて返します。
	   むかしの形（数字だけ）を覚えていたときは、数えなおします。 */
	$hit = get_transient( 'ymkrf_works_cat_counts' );
	if ( is_array( $hit ) && ( ! $hit || is_array( reset( $hit ) ) ) ) return $hit;

	global $wpdb;
	$rows = $wpdb->get_results(
		"SELECT tt.term_id AS tid,
		        SUM( p.post_status = 'publish' ) AS pub,
		        SUM( p.post_status <> 'publish' ) AS other
		   FROM {$wpdb->term_relationships} tr
		   JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
		   JOIN {$wpdb->posts} p          ON p.ID = tr.object_id
		  WHERE tt.taxonomy = 'ymkrf_works_cat'
		    AND p.post_type = 'ymkrf_works'
		    AND p.post_status IN ('publish','draft','pending','future','private')
		  GROUP BY tt.term_id"
	);

	$out = array();
	foreach ( (array) $rows as $r ) {
		$out[ (int) $r->tid ] = array(
			'pub'   => (int) $r->pub,
			'other' => (int) $r->other,
		);
	}

	set_transient( 'ymkrf_works_cat_counts', $out, 5 * MINUTE_IN_SECONDS );
	return $out;
}

/* 施工事例を足したり消したりしたら、覚えていた件数を捨てます */
add_action( 'save_post_ymkrf_works', function () { delete_transient( 'ymkrf_works_cat_counts' ); } );
add_action( 'deleted_post',          function () { delete_transient( 'ymkrf_works_cat_counts' ); } );

/* 並べかた ── すべて（かくれています） → 部位 → そのほか */
add_action( 'admin_menu', function () {
	global $submenu;
	$key = 'edit.php?post_type=ymkrf_works';
	if ( empty( $submenu[ $key ] ) ) return;

	$top = array(); $all = array(); $cats = array(); $sets = array();
	foreach ( $submenu[ $key ] as $row ) {
		if ( ! isset( $row[2] ) ) continue;
		if ( $row[2] === 'ymkrf-works-cats' ) { $top[] = $row; continue; }
		if ( $row[2] === $key ) {
			/* ★消してはいけません（消すと「施工事例」を押しただけで
			     キッチンが開いてしまいます）。下で隠しています。 */
			$all[] = $row;
		} elseif ( strpos( $row[2], 'ymkrf_works_cat=' ) !== false ) {
			$cats[] = $row;
		} else {
			$sets[] = $row;
		}
	}
	$submenu[ $key ] = array_merge( $top, $all, $cats, $sets );
}, 999 );

/* いまえらんでいる部位に、色を付けます。
   WordPress は URL のうしろ（?ymkrf_works_cat=kitchen）に気づかないので教えます。 */
add_filter( 'submenu_file', function ( $file, $parent_file ) {

	if ( $parent_file !== 'edit.php?post_type=ymkrf_works' ) return $file;

	$slug = '';

	/* ① 一覧を部位でしぼっているとき */
	if ( ! empty( $_GET['ymkrf_works_cat'] ) ) {
		$slug = sanitize_title( wp_unslash( $_GET['ymkrf_works_cat'] ) );
	}

	/* ② 事例を1つ開いているとき */
	if ( $slug === '' && isset( $GLOBALS['pagenow'] )
		&& in_array( $GLOBALS['pagenow'], array( 'post.php', 'post-new.php' ), true )
		&& ! empty( $GLOBALS['post'] ) && $GLOBALS['post']->post_type === 'ymkrf_works' ) {

		$ts = get_the_terms( $GLOBALS['post']->ID, 'ymkrf_works_cat' );
		if ( $ts && ! is_wp_error( $ts ) ) $slug = $ts[0]->slug;
	}

	if ( $slug === '' ) return $file;
	return 'edit.php?post_type=ymkrf_works&ymkrf_works_cat=' . $slug;
}, 10, 2 );

add_action( 'admin_head', function () {
	?>
	<style>
	#menu-posts-ymkrf_works .wp-submenu li.current a,
	#menu-posts-ymkrf_works .wp-submenu a.current{
		background:#a7d8f5; color:#0a2540; border-radius:3px; font-weight:700;
	}
	</style>
	<?php
} );

/* 「施工事例（すべて）」の入口は、画面上だけ隠します */
add_action( 'admin_footer', function () {
	?>
	<script>
	(function () {
		var ul = document.querySelector('#menu-posts-ymkrf_works .wp-submenu');
		if (!ul) return;
		var hide = [
			'a[href$="edit.php?post_type=ymkrf_works"]',
			/* 「部位からえらぶ」は、左の「施工事例」を押せば開くので出しません */
			'a[href*="page=ymkrf-works-cats"]'
		];
		hide.forEach(function (sel) {
			var a  = ul.querySelector(sel);
			var li = a && a.closest ? a.closest('li') : null;
			if (li && !li.classList.contains('wp-submenu-head')) li.style.display = 'none';
		});
	})();
	</script>
	<?php
} );


/* ============================================================
   5. 権限（だれが施工事例をさわれるか）

   「施工事例スタッフ」という役割を作ります。
   この役割の人にできるのは、次のことだけです。

     ・施工事例の追加・編集・公開
     ・写真のアップロード
     ・自分の profile の変更

   商品・お客様の声・コラム・固定ページ・設定・プラグインなど、
   ほかのものは画面にも出ません。

   ── 使いかた ─────────────────────────────
   ユーザー → 新規追加 → 権限グループで「施工事例スタッフ」をえらぶ。
   すでにいる人は、ユーザー一覧から権限グループを変えられます。
   ─────────────────────────────────────
   ============================================================ */

/** 施工事例まわりの権限の一覧 */
function ymkrf_works_caps() {
	return array(
		'edit_ymkrf_work',
		'read_ymkrf_work',
		'delete_ymkrf_work',
		'create_ymkrf_works',
		'edit_ymkrf_works',
		'edit_others_ymkrf_works',
		'edit_published_ymkrf_works',
		'edit_private_ymkrf_works',
		'publish_ymkrf_works',
		'read_private_ymkrf_works',
		'delete_ymkrf_works',
		'delete_others_ymkrf_works',
		'delete_published_ymkrf_works',
		'delete_private_ymkrf_works',
		'manage_ymkrf_works_terms',
	);
}

/* 役割を1回だけ作ります（数字を上げると作り直します） */
add_action( 'init', function () {
	if ( get_option( 'ymkrf_works_role_ver' ) === '2' ) return;

	remove_role( 'ymkrf_works_staff' );
	add_role( 'ymkrf_works_staff', '施工事例スタッフ', array(
		'read'                       => true,
		'upload_files'               => true,
		'edit_ymkrf_works'           => true,
		'edit_others_ymkrf_works'    => true,
		'edit_published_ymkrf_works' => true,
		'publish_ymkrf_works'        => true,
		'read_private_ymkrf_works'   => true,
		'delete_ymkrf_works'         => true,
		'delete_published_ymkrf_works' => true,
		'create_ymkrf_works'         => true,
		/* 部位・エリアは「えらぶ」だけ。新しく作ったり消したりはできません。
		   ほかの人が作った事例を「消す」こともできません（直すのはOK）。 */
	) );

	update_option( 'ymkrf_works_role_ver', '2' );
}, 30 );

/**
 * 管理者（サイト全体をさわれる人）には、施工事例の権限をすべて渡します。
 * 役割の登録し忘れで、管理者が施工事例を編集できなくなるのを防ぐためです。
 */
add_filter( 'user_has_cap', function ( $allcaps ) {
	if ( empty( $allcaps['manage_options'] ) ) return $allcaps;
	foreach ( ymkrf_works_caps() as $c ) $allcaps[ $c ] = true;
	return $allcaps;
}, 10, 1 );

/* 施工事例スタッフには、管理バーの余計な項目を出しません */
add_action( 'admin_bar_menu', function ( $bar ) {
	if ( ! is_user_logged_in() ) return;
	$u = wp_get_current_user();
	if ( ! in_array( 'ymkrf_works_staff', (array) $u->roles, true ) ) return;
	$bar->remove_node( 'comments' );
	$bar->remove_node( 'new-content' );
	$bar->remove_node( 'wp-logo' );
}, 999 );

/* ログインしたら、施工事例の一覧を最初に出します */
add_filter( 'login_redirect', function ( $to, $req, $user ) {
	if ( is_wp_error( $user ) || ! isset( $user->roles ) ) return $to;
	if ( ! in_array( 'ymkrf_works_staff', (array) $user->roles, true ) ) return $to;
	return admin_url( 'edit.php?post_type=ymkrf_works' );
}, 10, 3 );


/* ============================================================
   部位とエリアを「両方いっぺんに」しぼり込む
   ============================================================
   URLの形
     /works/                         … ぜんぶ
     /works/kitchen/                 … 部位だけ
     /works-area/kanazawa/           … エリアだけ
     /works/kitchen/?area=kanazawa   … 両方
   両方えらんだときは、部位をURLの道に、エリアを ?area= に置きます。
   （どちらか一方だけのURLは、今までどおりです）
   ============================================================ */

/** いまえらばれている部位（英字）。無ければ空 */
if ( ! function_exists( 'ymkrf_works_sel_cat' ) ) :
function ymkrf_works_sel_cat() {
	if ( is_tax( 'ymkrf_works_cat' ) ) {
		$t = get_queried_object();
		if ( $t && ! is_wp_error( $t ) ) return $t->slug;
	}
	if ( isset( $_GET['cat'] ) ) {
		$s = sanitize_title( wp_unslash( $_GET['cat'] ) );
		if ( $s !== '' && term_exists( $s, 'ymkrf_works_cat' ) ) return $s;
	}
	return '';
}
endif;

/** いまえらばれているエリア（英字）。無ければ空 */
if ( ! function_exists( 'ymkrf_works_sel_area' ) ) :
function ymkrf_works_sel_area() {
	if ( is_tax( 'ymkrf_works_area' ) ) {
		$t = get_queried_object();
		if ( $t && ! is_wp_error( $t ) ) return $t->slug;
	}
	if ( isset( $_GET['area'] ) ) {
		$s = sanitize_title( wp_unslash( $_GET['area'] ) );
		if ( $s !== '' && term_exists( $s, 'ymkrf_works_area' ) ) return $s;
	}
	return '';
}
endif;

/** 部位とエリアの組み合わせから、一覧のURLを作ります */
if ( ! function_exists( 'ymkrf_works_url' ) ) :
function ymkrf_works_url( $cat = '', $area = '' ) {
	$cat  = (string) $cat;
	$area = (string) $area;

	if ( $cat !== '' ) {
		$t = get_term_by( 'slug', $cat, 'ymkrf_works_cat' );
		$u = ( $t && ! is_wp_error( $t ) ) ? get_term_link( $t ) : get_post_type_archive_link( 'ymkrf_works' );
		if ( is_wp_error( $u ) ) $u = get_post_type_archive_link( 'ymkrf_works' );
		return $area !== '' ? add_query_arg( 'area', $area, $u ) : $u;
	}
	if ( $area !== '' ) {
		$t = get_term_by( 'slug', $area, 'ymkrf_works_area' );
		$u = ( $t && ! is_wp_error( $t ) ) ? get_term_link( $t ) : get_post_type_archive_link( 'ymkrf_works' );
		if ( is_wp_error( $u ) ) $u = get_post_type_archive_link( 'ymkrf_works' );
		return $u;
	}
	return get_post_type_archive_link( 'ymkrf_works' );
}
endif;

/** しぼり込みに当てはまる記事の番号 */
if ( ! function_exists( 'ymkrf_works_filter_ids' ) ) :
function ymkrf_works_filter_ids( $cat = '', $area = '' ) {
	$args = array(
		'post_type'      => 'ymkrf_works',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	);
	$tq = array( 'relation' => 'AND' );
	if ( $cat  !== '' ) $tq[] = array( 'taxonomy' => 'ymkrf_works_cat',  'field' => 'slug', 'terms' => $cat );
	if ( $area !== '' ) $tq[] = array( 'taxonomy' => 'ymkrf_works_area', 'field' => 'slug', 'terms' => $area );
	if ( count( $tq ) > 1 ) $args['tax_query'] = $tq;
	return get_posts( $args );
}
endif;

/** ボタンに出す件数。もう一方のしぼり込みを効かせた数を返します
 *  返るのは array( スラッグ => 件数 ) */
if ( ! function_exists( 'ymkrf_works_term_counts' ) ) :
function ymkrf_works_term_counts( $taxonomy, $cat = '', $area = '' ) {
	$ids = ymkrf_works_filter_ids( $cat, $area );
	$out = array();
	if ( ! $ids ) return $out;
	$terms = wp_get_object_terms( $ids, $taxonomy, array( 'fields' => 'all_with_object_id' ) );
	if ( is_wp_error( $terms ) ) return $out;
	foreach ( $terms as $t ) {
		if ( ! isset( $out[ $t->slug ] ) ) $out[ $t->slug ] = 0;
		$out[ $t->slug ]++;
	}
	return $out;
}
endif;

/* 一覧のしぼり込みに、もう一方の条件を足します */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) return;
	if ( ! ( $q->is_post_type_archive( 'ymkrf_works' )
	      || $q->is_tax( 'ymkrf_works_cat' ) || $q->is_tax( 'ymkrf_works_area' ) ) ) return;

	$cat  = isset( $_GET['cat'] )  ? sanitize_title( wp_unslash( $_GET['cat'] ) )  : '';
	$area = isset( $_GET['area'] ) ? sanitize_title( wp_unslash( $_GET['area'] ) ) : '';

	$add = array();
	if ( $cat !== '' && ! $q->is_tax( 'ymkrf_works_cat' ) && term_exists( $cat, 'ymkrf_works_cat' ) ) {
		$add[] = array( 'taxonomy' => 'ymkrf_works_cat', 'field' => 'slug', 'terms' => $cat );
	}
	if ( $area !== '' && ! $q->is_tax( 'ymkrf_works_area' ) && term_exists( $area, 'ymkrf_works_area' ) ) {
		$add[] = array( 'taxonomy' => 'ymkrf_works_area', 'field' => 'slug', 'terms' => $area );
	}
	if ( ! $add ) return;

	$tq = (array) $q->get( 'tax_query' );
	$tq = array_merge( $tq, $add );
	$tq['relation'] = 'AND';
	$q->set( 'tax_query', $tq );
}, 20 );

/* 部位＋エリアの組み合わせページは、検索エンジンに登録させません。
   組み合わせの数だけ似たページができてしまい、SEO上よくないためです。
   （/works/kitchen/ や /works-area/kanazawa/ の1つだけのページは、今までどおり登録されます） */
add_action( 'wp_head', function () {
	if ( ! ( is_post_type_archive( 'ymkrf_works' ) || is_tax( array( 'ymkrf_works_cat', 'ymkrf_works_area' ) ) ) ) return;
	if ( empty( $_GET['area'] ) && empty( $_GET['cat'] ) ) return;
	echo '<meta name="robots" content="noindex,follow">' . "\n";
}, 1 );

/* 組み合わせているときは、ページの題名にも両方を出します */
add_filter( 'document_title_parts', function ( $parts ) {
	if ( ! ( is_post_type_archive( 'ymkrf_works' ) || is_tax( array( 'ymkrf_works_cat', 'ymkrf_works_area' ) ) ) ) return $parts;
	if ( empty( $_GET['area'] ) && empty( $_GET['cat'] ) ) return $parts;

	$cat  = function_exists( 'ymkrf_works_sel_cat' )  ? ymkrf_works_sel_cat()  : '';
	$area = function_exists( 'ymkrf_works_sel_area' ) ? ymkrf_works_sel_area() : '';
	$ct = $cat  !== '' ? get_term_by( 'slug', $cat,  'ymkrf_works_cat' )  : null;
	$at = $area !== '' ? get_term_by( 'slug', $area, 'ymkrf_works_area' ) : null;
	$cn = ( $ct && ! is_wp_error( $ct ) ) ? $ct->name : '';
	$an = ( $at && ! is_wp_error( $at ) ) ? $at->name : '';
	$label = trim( $an . ( $an !== '' && $cn !== '' ? 'の' : '' ) . $cn );
	if ( $label !== '' ) $parts['title'] = $label . 'の施工事例';
	return $parts;
}, 20 );


/* ============================================================
   取り扱いが終わった商品は、自動で「旧パック商品」にします
   ============================================================
   商品ページを非表示（下書き・ゴミ箱）にすると、その商品を使った
   施工事例からは、商品ページへのリンクが出なくなります。
   そのままだと「何を入れた工事なのか」が分からなくなるので、
   ※こちらはヤマキシ旧パック商品となります に自動でチェックを入れます。

   ★下書きの施工事例は、何もしません。
     登録の途中で、まだ商品をえらんでいないだけのことがあるためです。
   ★いちどチェックが入ったら、自動で外すことはしません。
     手で外した意図を消してしまわないようにするためです。
   ============================================================ */

/** この施工事例に、取り扱いの終わった商品が入っていれば true */
if ( ! function_exists( 'ymkrf_works_has_gone_product' ) ) :
function ymkrf_works_has_gone_product( $post_id ) {
	$v   = (string) get_post_meta( $post_id, '_ymkrf_products', true );
	$ids = array_filter( array_map( 'intval', explode( ',', $v ) ) );
	if ( ! $ids ) return false;
	foreach ( $ids as $id ) {
		$p = get_post( $id );
		if ( ! $p || $p->post_type !== 'ymkrf_product' || $p->post_status !== 'publish' ) return true;
	}
	return false;
}
endif;

/** 公開中の施工事例1件を見て、必要なら旧パックのチェックを入れます */
if ( ! function_exists( 'ymkrf_works_sync_oldpack' ) ) :
function ymkrf_works_sync_oldpack( $post_id ) {
	$post_id = (int) $post_id;
	$p = get_post( $post_id );
	if ( ! $p || $p->post_type !== 'ymkrf_works' ) return;

	/* 下書き・レビュー待ち・ゴミ箱は、そのままにします */
	if ( $p->post_status !== 'publish' ) return;

	if ( get_post_meta( $post_id, '_ymkrf_oldpack', true ) === '1' ) return;   /* すでに入っている */
	if ( ! ymkrf_works_has_gone_product( $post_id ) ) return;

	update_post_meta( $post_id, '_ymkrf_oldpack', '1' );
}
endif;

/* 施工事例を保存したとき */
add_action( 'save_post_ymkrf_works', function ( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	ymkrf_works_sync_oldpack( $post_id );
}, 30 );

/* 施工事例を「公開」にしたとき（下書きのあいだに商品が終わっていた場合） */
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( ! $post || $post->post_type !== 'ymkrf_works' ) return;
	if ( $new !== 'publish' || $old === 'publish' ) return;
	ymkrf_works_sync_oldpack( $post->ID );
}, 10, 3 );

/* 商品を非表示にしたとき、その商品を使っている公開中の施工事例をまとめて直します */
add_action( 'transition_post_status', function ( $new, $old, $post ) {
	if ( ! $post || $post->post_type !== 'ymkrf_product' ) return;
	if ( $old !== 'publish' || $new === 'publish' ) return;   /* 公開 → 非公開 のときだけ */

	$id = (int) $post->ID;
	/* _ymkrf_products は「12,34,56」の形なので、番号が入っていそうなものを広めに拾って、
	   そのあと1件ずつきちんと確かめます */
	$works = get_posts( array(
		'post_type'      => 'ymkrf_works',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'meta_query'     => array( array(
			'key' => '_ymkrf_products', 'value' => (string) $id, 'compare' => 'LIKE',
		) ),
	) );
	foreach ( (array) $works as $w ) {
		$v   = (string) get_post_meta( $w, '_ymkrf_products', true );
		$ids = array_filter( array_map( 'intval', explode( ',', $v ) ) );
		if ( ! in_array( $id, $ids, true ) ) continue;   /* 「1」と「12」の取りちがえを防ぎます */
		ymkrf_works_sync_oldpack( $w );
	}
}, 10, 3 );


/* ============================================================
   部位「IH・ガスコンロ」の英字を ih → cooktop にそろえます（1回だけ）
   ------------------------------------------------------------
   （2026/09/24 ユーザー指示「cooktopに統一してほしい」）

   商品カテゴリ（cooktop）と英字がちがっていたため、
   コンロ・IHの商品ページ／一覧に施工事例がつながっていませんでした。
   本番に出したあとは、この節ごと消してかまいません。
   ============================================================ */
add_action( 'init', function () {

	if ( get_option( 'ymkrf_works_cooktop_slug_ver' ) === '1' ) return;
	if ( ! taxonomy_exists( 'ymkrf_works_cat' ) ) return;

	$old = get_term_by( 'slug', 'ih', 'ymkrf_works_cat' );
	if ( $old && ! is_wp_error( $old ) ) {

		$new = get_term_by( 'slug', 'cooktop', 'ymkrf_works_cat' );

		if ( $new && ! is_wp_error( $new ) && (int) $new->term_id !== (int) $old->term_id ) {
			/* すでに cooktop があるときは、中身を移してから古いほうを消します */
			$ids = get_posts( array(
				'post_type'      => 'ymkrf_works',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'tax_query'      => array( array(
					'taxonomy' => 'ymkrf_works_cat', 'field' => 'term_id', 'terms' => $old->term_id,
				) ),
			) );
			foreach ( (array) $ids as $one ) {
				wp_set_object_terms( $one, array( (int) $new->term_id ), 'ymkrf_works_cat', true );
				wp_remove_object_terms( $one, array( (int) $old->term_id ), 'ymkrf_works_cat' );
			}
			wp_delete_term( (int) $old->term_id, 'ymkrf_works_cat' );
		} else {
			wp_update_term( (int) $old->term_id, 'ymkrf_works_cat', array( 'slug' => 'cooktop' ) );
		}
	}

	update_option( 'ymkrf_works_cooktop_slug_ver', '1', false );
}, 25 );

/* ============================================================
   部位ごとの一覧の2ページ目から先（/works/kitchen/page/2/）
   2026/11/03 点検で、1件のページのルール（/works/部位/案件）に先に当たって
   404 になることがわかったので、先に見るルールを足しました。
   （お客様の声の /voice/toilet/page/2/ と同じ直し方です）
   ============================================================ */
add_action( 'init', function () {
	add_rewrite_rule(
		'^works/([a-z0-9-]+)/page/([0-9]+)/?$',
		'index.php?ymkrf_works_cat=$matches[1]&paged=$matches[2]',
		'top'
	);
}, 25 );
add_action( 'init', function () {
	if ( get_option( 'ymkrf_works_page_rule_v1' ) === '1' ) return;
	flush_rewrite_rules( false );
	update_option( 'ymkrf_works_page_rule_v1', '1', false );
}, 120 );


/* 1回だけ（2026/12/24）：白山市のエコキュート 2607-0371（5438）は、新しい室外機が写真の左にあるので
   一覧のカードの After を「左」にします */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_cardpos_v1' ) ) return;
	update_option( 'ymkrf_cardpos_v1', 1, false );
	if ( get_post_type( 5438 ) === 'ymkrf_works' && ! get_post_meta( 5438, '_ymkrf_cardpos_a', true ) ) {
		update_post_meta( 5438, '_ymkrf_cardpos_a', 'left' );
	}
} );


/* 1回だけ（2026/12/24）：加賀市の外壁 2512-0294 は、Afterの写真で庭が大きいので
   一覧のカードの After を「1.5倍・上」にします（ユーザー「もっと家をズームに」） */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_cardpos_v2' ) ) return;
	update_option( 'ymkrf_cardpos_v2', 1, false );
	$ids = get_posts( array( 'post_type' => 'ymkrf_works', 'post_status' => 'any', 'posts_per_page' => 5, 'fields' => 'ids',
		'meta_query' => array( array( 'key' => '_ymkrf_case_no', 'value' => '2512-0294' ) ) ) );
	foreach ( $ids as $id ) {
		update_post_meta( $id, '_ymkrf_cardzoom_a', '1.5' );
		update_post_meta( $id, '_ymkrf_cardposv_a', 'top' );
	}
} );
