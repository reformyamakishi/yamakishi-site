<?php
/**
 * 商品（ymkrf_product）─ リフォームヤマキシ
 *
 * functions.php から読み込んでください。
 *   require_once get_stylesheet_directory() . '/inc/functions-product.php';
 *
 * ── これで何ができるようになるか ────────────────────────
 * 管理画面に「商品」というメニューが増えます。
 * プログラムの知識がなくても、欄を埋めるだけで商品ページが1枚できます。
 * デザイン・レイアウト・構造化データはテンプレート側で自動なので、
 * 入力する人が気にする必要はありません。
 *
 * キッチン／お風呂／トイレ／洗面化粧台 …は「商品カテゴリ」で分けます。
 * どのカテゴリでも同じ入力画面・同じテンプレートが使えます。
 *
 * ── 追加費用はかかりません ─────────────────────────────
 * 有料プラグイン（ACF Proなど）は使っていません。
 * 繰り返し入力する欄（カラー・取っ手・仕様など）も自前です。
 *
 * ── 項目を増やしたくなったら ────────────────────────────
 * 下の「2. 入力欄の定義」だけを直せば入力画面が変わります。
 * （表示にも出したい場合は single-ymkrf_product.php にも追記が必要です）
 *
 * ── 名前について ───────────────────────────────────
 * サーバーに他サイトが同居しているため、すべて ymkrf 接頭辞付きです。
 * ───────────────────────────────────────────────
 */

if ( ! defined( 'ABSPATH' ) ) exit;


/* ============================================================
   1. 商品という入れ物と、分類をつくる
   ============================================================ */
add_action( 'init', function () {

	register_post_type( 'ymkrf_product', array(
		'label'         => '商品',
		'labels'        => array(
			'name'          => '商品',
			'singular_name' => '商品',
			'add_new'       => '新しい商品',
			'add_new_item'  => '商品を追加',
			'edit_item'     => '商品を編集',
			'search_items'  => '商品を検索',
			'not_found'     => '商品がありません',
		),
		'public'        => true,
		'has_archive'   => true,
		'menu_icon'     => 'dashicons-cart',
		'menu_position' => 4,
		'rewrite'       => array( 'slug' => 'products', 'with_front' => false ),
		'supports'      => array( 'title', 'thumbnail', 'page-attributes' ),
	) );

	/* 商品カテゴリ（キッチン／お風呂／トイレ／洗面化粧台 …）
	   → /products/kitchen/ のような一覧ページが自動でできます */
	register_taxonomy( 'ymkrf_product_cat', 'ymkrf_product', array(
		'label'             => '商品カテゴリ',
		'hierarchical'      => true,
		'rewrite'           => array( 'slug' => 'products', 'with_front' => false ),
		'show_admin_column' => true,
	) );

	/* メーカー（Panasonic／LIXIL／TOTO／クリナップ …） */
	register_taxonomy( 'ymkrf_maker', 'ymkrf_product', array(
		'label'             => 'メーカー',
		'hierarchical'      => true,
		'rewrite'           => array( 'slug' => 'maker', 'with_front' => false ),
		'show_admin_column' => true,
	) );

	/* 展示店舗（金沢野々市店／小松店 …）
	   →「この商品を見られるお店」の表示と、店舗ページからの逆引きに使います */
	register_taxonomy( 'ymkrf_shop', 'ymkrf_product', array(
		'label'             => '展示店舗',
		'hierarchical'      => true,
		'rewrite'           => array( 'slug' => 'shop-display', 'with_front' => false ),
		'show_admin_column' => true,
	) );
} );


/* ------------------------------------------------------------
   1-b. URLの形

     分類　　： /products/kitchen/
     商品　　： /products/kitchen/v-style/
     商品全部： /products/

   今の本番サイト（/products/kitchen/130/）と同じ形です。
   分類を1段はさむので、分類ページと商品ページのURLがぶつかりません。

   むかしの /products/v-style/ でも開けるようにしてあります
   （WordPressが元から作るルールが残るため）。
   ------------------------------------------------------------ */

/* 商品のURLに、その商品の分類を1段はさみます */
add_filter( 'post_type_link', function ( $link, $post ) {
	if ( get_post_type( $post ) !== 'ymkrf_product' ) return $link;

	$terms = get_the_terms( $post, 'ymkrf_product_cat' );
	if ( ! $terms || is_wp_error( $terms ) ) return $link;   // 分類が未設定なら今までどおり

	$cat = $terms[0]->slug;
	return preg_replace( '#/products/([^/]+)/?$#', '/products/' . $cat . '/$1/', $link );
}, 10, 2 );

add_action( 'init', function () {

	$slugs = get_terms( array(
		'taxonomy'   => 'ymkrf_product_cat',
		'hide_empty' => false,
		'fields'     => 'slugs',
	) );

	/* /products/<分類>/ … 分類ページ（1段だけのとき） */
	if ( ! is_wp_error( $slugs ) && $slugs ) {
		$re = implode( '|', array_map( 'preg_quote', $slugs ) );
		add_rewrite_rule( '^products/(' . $re . ')/page/([0-9]{1,})/?$',
			'index.php?ymkrf_product_cat=$matches[1]&paged=$matches[2]', 'top' );
		add_rewrite_rule( '^products/(' . $re . ')/?$',
			'index.php?ymkrf_product_cat=$matches[1]', 'top' );
	}

	/* 水まわり4点パック。分類でも商品でもない専用ページなので、
	   ほかのルールより先に置いています */
	add_rewrite_rule( '^products/pack4/?$', 'index.php?ymkrf_pack4=1', 'top' );

	/* /products/<分類>/<商品>/ … 商品ページ（2段のとき）
	   分類の部分は見ていないので、あとから商品の分類を変えても開けます */
	add_rewrite_rule( '^products/[^/]+/([^/]+)/?$',
		'index.php?ymkrf_product=$matches[1]', 'top' );
}, 20 );

/* 上のルールで使う目印をWordPressに教えます */
add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'ymkrf_pack4';
	return $vars;
} );

/* 目印があったら、4点パックのテンプレートで表示します */
add_filter( 'template_include', function ( $tpl ) {
	if ( ! get_query_var( 'ymkrf_pack4' ) ) return $tpl;
	$found = locate_template( 'ymkrf-pack4.php' );
	return $found ? $found : $tpl;
} );

/* 4点パックのページは「見つかりません」ではありません。

   ★ここが抜けていたため、CSSが当たらない不具合が出ていました。
     このURLはWordPressから見ると「何も指定のないページ」なので、
     そのままだとトップページ（is_front_page）と判定されてしまい、
     下層ページ用の page.css が読み込まれませんでした。
     下で「トップでもなければ一覧でもない」とはっきりさせています。 */
add_action( 'wp', function () {
	if ( ! get_query_var( 'ymkrf_pack4' ) ) return;
	global $wp_query;
	$wp_query->is_404        = false;
	$wp_query->is_home       = false;
	$wp_query->is_front_page = false;
	$wp_query->is_page       = false;
	$wp_query->is_singular   = false;
	$wp_query->is_archive    = false;
	$wp_query->is_post_type_archive = false;
	status_header( 200 );
} );

/* ブラウザのタブに出る題名。ふつうのページと同じ形にそろえます。 */
add_filter( 'document_title_parts', function ( $parts ) {
	if ( get_query_var( 'ymkrf_pack4' ) ) {
		$parts['title'] = 'Web限定 水まわり4点パック';
		unset( $parts['tagline'] );
	}
	return $parts;
} );

/* 4点パックのページかどうか。CSSの読み分けなどで使います。 */
if ( ! function_exists( 'ymkrf_is_pack4' ) ) :
function ymkrf_is_pack4() {
	return (bool) get_query_var( 'ymkrf_pack4' );
}
endif;

/**
 * 念のための保険。
 * URLのルールの順番によっては、/products/kitchen/ が
 * 「kitchen という名前の商品」として読まれてしまうことがあります。
 * そのときは分類ページとして開き直します。
 */
add_filter( 'request', function ( $qv ) {
	if ( empty( $qv['ymkrf_product'] ) ) return $qv;
	if ( ! taxonomy_exists( 'ymkrf_product_cat' ) ) return $qv;

	$slug = $qv['ymkrf_product'];
	if ( get_page_by_path( $slug, OBJECT, 'ymkrf_product' ) ) return $qv;  // 同名の商品があるなら商品を優先

	$term = get_term_by( 'slug', $slug, 'ymkrf_product_cat' );
	if ( ! $term || is_wp_error( $term ) ) return $qv;

	$new = array( 'ymkrf_product_cat' => $term->slug );
	if ( isset( $qv['paged'] ) ) $new['paged'] = $qv['paged'];
	return $new;
} );

/* メーカーを足したいときは、ここに書き足してください。
   いちど登録されたものは、そのままにします。
   （数字を1つ上げると、次の表示のときに1回だけ登録し直します） */
add_action( 'init', function () {
	if ( get_option( 'ymkrf_maker_ver' ) === '3' ) return;

	$makers = array(
		'ykkap'       => 'YKK AP',
		'woodone'     => 'WOODONE（ウッドワン）',
		'nichiha'     => 'ニチハ',
		'sankyoalumi' => '三協アルミ',
		/* 給湯器・エコキュートのメーカー。施工事例の「メーカーだけ選ぶ」欄にも
		   ここの名前がそのまま並びます。（2026/09/08） */
		'paloma'      => 'パロマ',
		'purpose'     => 'パーパス',
		'corona'      => 'コロナ',
		'chofu'       => '長府製作所',
		'sunpot'      => 'サンポット',
		'toshiba'     => '東芝',
	);
	foreach ( $makers as $slug => $name ) {
		if ( term_exists( $slug, 'ymkrf_maker' ) ) continue;
		wp_insert_term( $name, 'ymkrf_maker', array( 'slug' => $slug ) );
	}
	update_option( 'ymkrf_maker_ver', '3' );
}, 25 );

/* 分類を足す・変える・消したときは、URLのルールを作り直します */
foreach ( array( 'created', 'edited', 'delete' ) as $when ) {
	add_action( $when . '_ymkrf_product_cat', function () {
		delete_option( 'ymkrf_rewrite_ver' );
	} );
}

/* 上のルールを1回だけ反映させます（数字を変えると、もう一度だけ反映されます） */
add_action( 'init', function () {
	/* 数字を1つ上げると、次の表示のときに1回だけURLのルールを作り直します。
	   8 … こだわりページ（/about/）を追加したため
	   9 … お客様の声のURLを /voice/工事箇所/案件番号/ に変えたため
	   10 … 工事箇所ごとの一覧（/voice/oiltank/）の作りを直したため
	   11 … 地域ごとの一覧（/voice/area/kanazawa/）を足したため
	   12 … 施工事例のURLを /works/部位/案件番号/ に変えたため
	   13 … スタッフ（/staff/）を足したため
	   14 … 代表挨拶ページ（/message/）を足したため
	   15 … 会社概要ページ（/company/）を足したため
	   20 … プライバシーポリシー（/privacy/）を足したため
	   21 … お知らせ（/news/）を足したため
	   22 … 給湯器・エコキュートの選び方（/products/boiler-guide/）を足したため
	   23 … エラーコード一覧（/troubleshooting/）を足したため
	   24 … お見積り・お問い合わせ（/inquiry/）を足したため
	   25 … ネット来店予約（/inquiry/webrsv/）を足したため
	   26 … イベント・チラシ（/flyer/）を足したため */
	if ( get_option( 'ymkrf_rewrite_ver' ) === '26' ) return;
	flush_rewrite_rules( false );
	update_option( 'ymkrf_rewrite_ver', '26' );
}, 99 );


/* ============================================================
   2. 入力欄の定義　★項目を増やすときはここ
   ============================================================ */

/** 「パック料金」型の分類（内装・改装と同じ作り。2026/11/03 トップページのリフォームメニューに合わせて3つに分けた）
 *  interior＝クロス・床／renovation＝内装・改装／window＝窓・断熱 */
if ( ! function_exists( 'ymkrf_pack_cats' ) ) :
function ymkrf_pack_cats() {
	return array( 'interior', 'renovation', 'window' );
}

/**
 * 外まわり・その他の「1つずつの商品」の分類（カーポート・エクステリア・物置・ドア・オイルタンク・その他 など）。
 * 登録画面には、使う欄だけを出します（2026/12/24 ユーザー「登録ページの中の使用していないカテゴリは削除して。例えばカタログとか」）
 *   出す：メーカー／商品名／品番／特徴／工期／写真の注意書き／商品説明／価格（工事費込み）／管理者メモ
 *   出さない：型・サイズ・キャッチコピー・商品名の横の言葉／標準仕様／おすすめポイント／おすすめオプション／特徴カード／メーカーのカタログ
 *   ※出さないだけで、入っている値は消しません。中身が入っている箱は、消えないように出します
 */
function ymkrf_simple_item_cats() {
	return array( 'carport', 'exterior', 'storage', 'door', 'oiltank', 'other', 'fence', 'repair', 'demolition' );
}

/** 「定価の○％OFF」で出す商品なら、その数字（％）。金額で出す商品は 0（2026/12/24 物置） */
function ymkrf_product_off_rate( $post_id ) {
	if ( (string) get_post_meta( $post_id, '_ymkrf_pricetype', true ) !== '％OFF' ) return 0;
	$r = (float) get_post_meta( $post_id, '_ymkrf_offrate', true );
	return $r > 0 ? $r : 0;
}
endif;

/** 1つだけ入力する欄 */
function ymkrf_product_fields() {
	return array(
		//  キー           => array( 見出し, 種類, 入力例, 補足説明 )
		'_ymkrf_catch'   => array( 'キャッチコピー',   'text',   '例：キレイと快適が毎日つづく快適キッチン！', '商品名の上に、小さな赤い文字で出ます' ),
		'_ymkrf_grade'   => array( 'グレード',         'short',  '例：F',
			'「グレード」の文字は自動で付きます。「F」「SS」のように、記号だけ入れてください。'
			. '「プレミアム」など、そのまま出したい言葉はそのまま入れてください。空欄でもかまいません' ),
		'_ymkrf_order'   => array( '並び順',           'number', '例：85',
			'空欄のままで大丈夫です。グレードから自動で決まります（J=10／I=20／H=30／G=40／F=50／E=60／D=70／C=80／B=90／A=100／S=110／SS=120／SSS=125／プレミアム=130）。順番を変えたいときだけ、入れたい位置の数字を書いてください。数字が小さいほど先に出ます。' ),
		/* メーカーは、右の箱ではなくここでえらびます
		   （2026/09/18 ユーザー指示「グレードの下に、メーカー選択。
		     右の商品カテゴリ、メーカーは不要です」） */
		'_ymkrf_makerpick' => array( 'メーカー', 'maker', '', '' ),
		'_ymkrf_name'    => array( '商品名',           'text',   '例：V-style（Vスタイル）', '空欄なら上のタイトルを使います' ),
		/* 「型（サイズ）」を「型」と「サイズ」の2つの欄に分けました（2026/12/09 ユーザー「サイズも入れる欄欲しい」）。
		   ページでは「型 サイズ」と続けて、メーカーロゴのとなりに出ます（これまで1つの欄に入れたものは、そのまま「型」に残っています） */
		'_ymkrf_size'    => array( '型',               'text',   '例：I型／深型／スリム型', 'メーカーロゴのとなりに出ます' ),
		'_ymkrf_size2'   => array( 'サイズ',           'text',   '例：2550／幅75cm', '型のすぐうしろに続けて出ます' ),
		'_ymkrf_sub'     => array( '商品名の横の言葉', 'text',   '例：ハイパーキラミック', '商品名のすぐ横に、小さく出ます（トイレの陶器の種類など）' ),
		'_ymkrf_work'    => array( '標準工事費', 'yen', '例：240,000', '★税込の金額を入れてください。カンマは自動で付きます' ),
		'_ymkrf_item'    => array( '商品代',     'yen', '例：358,000', '★税込の金額を入れてください。カンマは自動で付きます' ),
		/* 数字でも「半日」でも、この欄ひとつで入れられます
		   （2026/09/18 ユーザー指示「半日も入れられるようにしておいて。
		     その下の工期の書き方は不要」） */
		'_ymkrf_days'    => array( '工期', 'days', '例：4／半日',
			'数字だけ入れると「4日」のように「日」が自動で付きます。'
			. '「半日」など、日数で書けないときは、その言葉をそのまま入れてください' ),
		'_ymkrf_daystext'=> array( '', 'hidden' ),
		/* 特徴は3つを横にならべて、ひとつの欄として見せます
		   （2026/09/18 ユーザー指示「特徴1〜3ってつけず、特徴だけにして、
		     横に3つの入力欄並ばせて」）
		   保存さきは、これまでどおり _ymkrf_pt1 / _ymkrf_pt2 / _ymkrf_pt3 です */
		'_ymkrf_pts'     => array( '特徴', 'pt3', '', '商品名の下に、丸い札で3つまで出ます' ),
		'_ymkrf_pt1'     => array( '特徴 1',           'text',   '例：お手頃価格', '' ),
		'_ymkrf_pt2'     => array( '特徴 2',           'text',   '例：収納抜群', '' ),
		'_ymkrf_pt3'     => array( '特徴 3',           'text',   '例：おそうじ楽々', '' ),
		/* 長くなることもあるので、たてに広げられる欄にしています
		   （2026/09/18 ユーザー指示「文字数多くなることも予想して、広げられる欄にしておいて」） */
		'_ymkrf_caution' => array( '写真の注意書き',   'area',   '例：※写真はイメージです。',
			'商品写真の下に小さく出ます。右下をドラッグすると、欄をたてに広げられます' ),

		/* ---- ここから下は給湯器・エコキュートだけで使う欄です（2026/09/01 追加） ----
		   5つめの欄は「えらぶ言葉」、6つめは「この分類だけに出す」という意味です。 */
		'_ymkrf_exterior'   => array( '外装', 'select', '', '',
			array( '', '塗装鋼板', 'ステンレス' ),
			array( 'boiler' ) ),
		'_ymkrf_dim'        => array( '寸法（mm）', 'text', '例：高さ600×幅480×奥行200',
			'空欄のときは、商品ページにこの項目が出ません',
			array(), array( 'boiler', 'ecocute' ) ),
		/* エコキュートは2つの機械（貯湯ユニット・ヒートポンプユニット）があるので、寸法の欄を2つに（2026/12/18 ユーザー「寸法…ながくなる」） */
		/* 保証（エコキュートだけ）。自由に文章で書きます。商品ページの「リモコン」の下に「保証」として出ます
		   （2026/12/18 ユーザー「保証のこと入れる箇所作って」→ エコキュートだけ・文章で自由に） */
		'_ymkrf_warranty'   => array( '保証', 'area', "例：\nメーカー保証：本体○年・タンク○年\nリフォームヤマキシの工事保証：○年",
			'改行もそのままページに出ます。空欄のときは、商品ページにこの項目が出ません',
			array(), array( 'ecocute' ) ),
		'_ymkrf_dim2'       => array( '寸法：ヒートポンプユニット（mm）', 'text', '例：高さ720×幅884×奥行299',
			'空欄のときは、商品ページにこの項目が出ません',
			array(), array( 'ecocute' ) ),
		'_ymkrf_weight'     => array( '質量（kg）', 'number', '例：19',
			'数字だけ。空欄のときは、商品ページにこの項目が出ません',
			array(), array( 'boiler', 'ecocute' ) ),
		'_ymkrf_pressure'   => array( '給湯圧力', 'select', '', '',
			array( '', '水道直圧式', '貯湯式', '高圧力型貯湯式' ),
			array( 'boiler', 'ecocute' ) ),
		'_ymkrf_power'      => array( '給湯能力', 'numunit', '例：20',
			'数字だけ入れてください。「号」ならそのまま（20 →「20号」）、'
			. '「万kcal/h」なら万の単位で（4 →「4万kcal/h」）',
			array( '号', '万kcal/h' ),
			array( 'boiler' ) ),
		/* ↑の単位。上の欄といっしょに出るので、単独では出しません */
		'_ymkrf_power_unit' => array( '', 'unit', '', '', array(), array( 'boiler' ) ),

		/* ---- ここから下はエコキュートだけで使う欄です（2026/09/01 追加） ---- */
		'_ymkrf_tank'      => array( 'タンク容量（L）', 'number', '例：370',
			'数字だけ。空欄のときは、商品ページにこの項目が出ません',
			array(), array( 'ecocute' ) ),
		'_ymkrf_people'    => array( '対象人数', 'text', '例：3〜4人向け',
			'タンク容量のすぐ下に出ます。一覧の分け方にも使われます',
			array(), array( 'ecocute' ) ),
		'_ymkrf_accessory' => array( '付属品', 'text', '例：脚部カバー／ベーシックリモコン',
			'いくつかあるときは「／」で区切ってください',
			array(), array( 'ecocute' ) ),
		/* 国の補助金は、ネットワーク対応リモコンが付いている場合だけ対象になります。
		   そのため「補助金対応リモコン」として出しています。
		   （在庫確認シートの「補助金対応 リモコン品番」の欄と同じものです） */
		'_ymkrf_remote'    => array( '補助金対応リモコン品番', 'text', '例：RMCB-F7SE',
			'標準仕様の表に「補助金対応リモコン」として出ます。空欄のときは、この項目が出ません',
			array(), array( 'ecocute' ) ),
		/* 国の補助金は年度で中身が変わるので、金額は入れず「対象かどうか」だけ持ちます。
		   在庫確認シートの「2026 国 補助金対象」の〇×に合わせてください。 */
		'_ymkrf_hojo'      => array( '補助金', 'select', '',
			'「対象」をえらぶと、商品ページに「補助金適用」と出ます',
			array( '', '対象', '対象外' ), array( 'ecocute' ) ),

		/* ---- ここから下は社内用です。お客様のページには出ません ----
		   Gドライブの「住設機器　在庫確認＆発注確認」を見て入れています。
		   シートは日々変わるので、たまに入れ直してください。 */
		/* ── IH・コンロ（2026/09/22 ユーザー指示「こんろね」） ── */
		'_ymkrf_ihtype'  => array( '種類', 'select', '', '一覧ページの「ガスコンロ／IH」の切り替えに使います',
			array( 'ガスコンロ', 'IHクッキングヒーター' ), array( 'cooktop' ) ),
		'_ymkrf_gas'     => array( 'ガス種', 'select', '', 'IHのときは「—」のままでかまいません',
			array( '—', 'LPガス用', '都市ガス用' ), array( 'cooktop' ) ),
		'_ymkrf_model'   => array( '型番', 'text', '例：N3WV6M', '商品名の下に小さく出ます',
			array(), array( 'cooktop', 'fence', 'ventilation', 'carport', 'exterior', 'storage', 'door', 'oiltank', 'other', 'repair', 'demolition' ) ),   /* レンジフードにも（2026/12/09 URLに品番を使うため）。外まわり・その他にも（2026/12/24） */
		/* 商品説明（2026/09/23 ユーザー指示
		   「注意書きの下に、商品説明の欄を作って」）。
		   空のままなら、これまでどおり自動の一文が出ます。 */
		/* 2026/09/24 ユーザー指示
		   「商品説明ですが、こちらで入力したい。自動で作られるものは、つくってほしい」
		   「例えば、サイズや質量などの説明を入れたい」
		   → 自動の一文（商品名のすぐ下）とは別ものになりました。 */
		'_ymkrf_desc'    => array( '商品説明', 'area', '',
			'サイズ・質量など、お客様に伝えたいことを自由に書いてください。'
			. '商品写真の下に出ます。空のままなら、見出しごと出ません。'
			. '※商品名のすぐ下の一文は、これとは別に自動で作られます',
			array(), array( 'cooktop', 'interior', 'renovation', 'window', 'ventilation', 'carport', 'exterior', 'storage', 'door', 'oiltank', 'other', 'fence', 'repair', 'demolition' ) ),   /* パック料金の分類でも使います（2026/11/03）。レンジフードは「商品詳細」として（2026/12/09） */
		/* 物置は「金額」か「定価の○％OFF」をえらべます（2026/12/24 ユーザー「物置は、価格は％OFF という文字を入力する箇所を設定して、を選べるようにしてほしい」） */
		'_ymkrf_pricetype' => array( '価格の出し方', 'select', '',
			'「％OFF」をえらぶと、金額のかわりに「メーカー定価の○％OFF」と出ます',
			array( '金額', '％OFF' ), array( 'storage' ) ),
		'_ymkrf_offrate'   => array( '割引率（％）', 'number', '例：30',
			'「価格の出し方」で「％OFF」をえらんだときに使います。数字だけ入れてください（30 なら「定価の30％OFF」）',
			array(), array( 'storage' ) ),
		'_ymkrf_list'    => array( 'メーカー定価', 'yen', '例：249,370',
			'入れると「定価249,370円の品」と出ます。無ければ空のままでOK',
			array(), array( 'cooktop' ) ),

		'_ymkrf_stock'      => array( '在庫数（社内用）', 'number', '例：12',
			'★お客様のページには出ません。ダッシュボードの一覧にだけ出ます',
			array(), array( 'ecocute' ) ),
		'_ymkrf_stockshop'  => array( '在庫店舗（社内用）', 'text',
			'例：小松3台／野々市2台／羽咋7台',
			'★お客様のページには出ません。「／」で区切って書いてください',
			array(), array( 'ecocute' ) ),
		'_ymkrf_stockdate'  => array( '在庫の確認日（社内用）', 'text', '例：2026/09/01',
			'★お客様のページには出ません。在庫数をいつ写したかの目印です',
			array(), array( 'ecocute' ) ),
	);
}


/* ------------------------------------------------------------
   2-b. 分類ごとに、入力欄の名前・種類・並び順を変えます
        （2026/09/01 ユーザー指示）

        給湯器では
          キャッチコピー → 「給湯器カテゴリ」（4つからえらぶ）
          商品名        → 「型式」
        にします。中に入るデータ（メタ）は同じなので、
        すでに登録ずみの商品もそのまま使えます。
   ------------------------------------------------------------ */
if ( ! function_exists( 'ymkrf_product_field_overrides' ) ) :
function ymkrf_product_field_overrides() {
	return array(
		/* IH・コンロ（2026/09/22 追加）。
		   工事費と商品代に分けず、「入替工事込の価格」の1つだけにします。 */
		'cooktop' => array(
			'_ymkrf_name'  => array( '商品名', 'text', '例：LPガス用 スタンダードタイプ',
				'空欄なら上のタイトルを使います' ),
			'_ymkrf_item'  => array( '入替工事込の価格', 'yen', '例：109,800',
				'★税込の金額を入れてください。カンマは自動で付きます。'
				. '取り外し・処分・取り付けまで込みの金額です' ),
			'_ymkrf_pts'   => array( '特徴', 'pt3', '',
				'商品名の下に、丸い札で3つまで出ます' ),
			'_ymkrf_model' => array( '型番', 'short', '例：N3WV6M',
				'商品名の下に小さく出ます' ),
			'_ymkrf_catch' => array( 'キャッチコピー', 'text', '例：数量限定！',
				'商品名の上に、小さな赤い文字で出ます' ),
			'_ymkrf_caution' => array( '注意書き', 'area', '例：※写真はイメージです。',
				'商品写真の下に小さく出ます' ),
		),
		/* 換気扇・レンジフード（2026/12/09 ユーザー「URL ventilation-メーカー名-品番 にして」） */
		'ventilation' => array(
			'_ymkrf_model' => array( '品番', 'text', '例：FY-6HZC4-S',
				'URL（ventilation-メーカー名-品番）にも使います。商品名の下に小さく出ます' ),
		),
		'boiler' => array(
			'_ymkrf_catch' => array( '給湯器カテゴリ', 'select', '',
				'商品ページで、型式の上に小さく出ます。一覧の分け方にも使われます',
				array( '', 'ガス給湯器', 'エコジョーズ（高効率ガス給湯器）',
				       '石油給湯器', 'エコフィール（高効率石油給湯器）' ) ),
			'_ymkrf_name'  => array( '型式', 'text', '例：GT-2070SAW BL',
				'空欄なら上のタイトルを使います' ),
			'_ymkrf_size'  => array( '設置方法', 'text', '例：壁掛設置',
				'メーカーロゴのとなりと、標準仕様の表に出ます' ),
			'_ymkrf_caution' => array( '注意書き', 'text', '例：※写真はイメージです。',
				'商品写真の下に小さく出ます' ),
			'_ymkrf_grade' => array( 'ふろ機能', 'select', '',
				'商品写真の上の帯に出ます',
				array( '', 'オート', 'フルオート' ) ),
			/* グレード（J・I・H…）は給湯器では使わないので、説明も書きかえます */
			'_ymkrf_order' => array( '並び順', 'number', '例：50',
				'数字が小さいほど先に出ます。同じまとまりの中では、安い順に並びます。'
				. '空欄のままでもかまいません' ),
		),

		/* エコキュートは、給湯器とよく似た並びですが
		     キャッチコピー → 「おすすめ表示」（赤い文字のふだ）
		     グレード       → 「タイプ」（フルオート・高圧・高効率）
		   になります。 */
		'ecocute' => array(
			'_ymkrf_catch' => array( 'おすすめ表示', 'text',
				'例：補助金対象商品！',
				'商品写真の下に、赤い文字で出ます。'
				. '「数量限定！早い者勝ち！」「処分アイテム！在庫残り2台！」なども入れられます。空欄でもかまいません' ),
			'_ymkrf_name'  => array( '型番', 'text', '例：SRT-S377U',
				'空欄なら上のタイトルを使います' ),
			'_ymkrf_size'  => array( '設置方法', 'text', '例：屋外設置',
				'メーカーロゴのとなりと、標準仕様の表に出ます。空欄でもかまいません' ),
			'_ymkrf_grade' => array( 'タイプ', 'select', '',
				'商品写真の上の帯に出ます',
				array( '', 'フルオート', 'フルオート・高圧', 'フルオート・高圧・高効率',
				       'オート', 'オート・高圧', '給湯専用' ) ),
			'_ymkrf_caution' => array( '注意書き', 'text',
				'例：※電気温水器またはエコキュートからの交換限定価格',
				'商品写真の下に小さく出ます' ),
			'_ymkrf_order' => array( '並び順', 'number', '例：50',
				'数字が小さいほど先に出ます。同じまとまりの中では、安い順に並びます。'
				. '空欄のままでもかまいません' ),
		),
	);
}
endif;

/** 分類ごとの並び順（ここに書いていない欄は、うしろに元の順で付きます） */
if ( ! function_exists( 'ymkrf_product_field_order' ) ) :
function ymkrf_product_field_order() {
	return array(
		/* 「並び順」は使うことが少ないので、いちばん下にします */
		'boiler' => array(
			'_ymkrf_catch', '_ymkrf_name', '_ymkrf_size', '_ymkrf_exterior',
			'_ymkrf_dim', '_ymkrf_weight', '_ymkrf_pressure', '_ymkrf_power',
			'_ymkrf_grade',
			'_ymkrf_work', '_ymkrf_item',
			'_ymkrf_days', '_ymkrf_daystext',
			'_ymkrf_pt1', '_ymkrf_pt2', '_ymkrf_pt3',
			'_ymkrf_caution',
			'_ymkrf_order',
		),
		/* IH・コンロ（2026/09/22 ユーザー指示「こんろね」）。
		   グレードは使いません。工事費込みの一本価格です。 */
		'cooktop' => array(
			'_ymkrf_makerpick', '_ymkrf_ihtype',
			/* 特徴は型番のすぐ下です
			   （2026/09/22 ユーザー指示「特徴を型番の下に移動して」） */
			'_ymkrf_name', '_ymkrf_model', '_ymkrf_pts', '_ymkrf_caution', '_ymkrf_desc',
			'_ymkrf_list', '_ymkrf_item',
			'_ymkrf_days',
		),
		'ecocute' => array(
			'_ymkrf_name', '_ymkrf_tank', '_ymkrf_people', '_ymkrf_grade',
			'_ymkrf_hojo', '_ymkrf_accessory', '_ymkrf_remote',
			'_ymkrf_size',
			'_ymkrf_dim', '_ymkrf_dim2', '_ymkrf_weight', '_ymkrf_pressure',
			'_ymkrf_work', '_ymkrf_item',
			'_ymkrf_days', '_ymkrf_daystext',
			'_ymkrf_catch',
			'_ymkrf_pt1', '_ymkrf_pt2', '_ymkrf_pt3',
			'_ymkrf_caution',
			'_ymkrf_warranty',
			'_ymkrf_order',
			/* 社内用（お客様のページには出ません） */
			'_ymkrf_stock', '_ymkrf_stockshop', '_ymkrf_stockdate',
		),
	);
}
endif;

/** いま開いている商品の分類（新規作成のときはURLから） */
if ( ! function_exists( 'ymkrf_product_current_cat' ) ) :
function ymkrf_product_current_cat( $post_id = 0 ) {
	if ( isset( $_GET['ymkrf_cat'] ) ) return sanitize_title( wp_unslash( $_GET['ymkrf_cat'] ) );
	$ts = $post_id ? get_the_terms( $post_id, 'ymkrf_product_cat' ) : null;
	return ( $ts && ! is_wp_error( $ts ) ) ? $ts[0]->slug : '';
}
endif;


/* ------------------------------------------------------------
   見出しの行（← ／ 商品を編集 ／ URL ／ 商品を追加）を、
   1本のならびとして組み直します。
   （2026/09/23 ユーザー「なんかがたついてみえるんだよね」）

   ワードプレスのもとの並びは、見出しもボタンも高さがばらばらで、
   中心をそろえても線が通って見えません。
   ひとつの入れものに入れて、高さをそろえます。
   ------------------------------------------------------------ */
add_action( 'admin_footer', function () {

	$sc = get_current_screen();
	if ( ! $sc || $sc->base !== 'post' || $sc->post_type !== 'ymkrf_product' ) return;
	?>
	<style>
	  /* 題名の入力欄のすぐ上に来るように、下に寄せます
	     （2026/09/23 ユーザー指示「もっと下に下げて、
	       お財布にやさしいプランに沿わせるように」） */
	  .ymkrf-titlerow{
	    display:flex;align-items:center;flex-wrap:wrap;gap:12px;
	    margin:14px 0 0;padding:0}
	  .post-type-ymkrf_product #poststuff{padding-top:6px}
	  .post-type-ymkrf_product .wrap > .wp-header-end{margin:0}
	  .post-type-ymkrf_product #titlediv{margin-top:0}
	  .ymkrf-titlerow .wp-heading-inline{margin:0;padding:0;line-height:1.3}
	  .ymkrf-titlerow .page-title-action{
	    margin:0;top:0;
	    display:inline-flex;align-items:center;height:32px;
	    padding:0 14px;line-height:1}
	  .ymkrf-titlerow .ymkrf-p4url{
	    margin:0;height:32px;padding:0 14px;box-sizing:border-box}
	  .ymkrf-titlerow .ymkrf-back{margin:0}
	</style>
	<script>
	jQuery(function ($) {
	  /* ほかの手当てが終わってから組みます */
	  window.setTimeout(function () {

	    var $h = $('.wrap > .wp-heading-inline').first();
	    if (!$h.length || $h.parent().hasClass('ymkrf-titlerow')) return;

	    var $row = $('<div class="ymkrf-titlerow"></div>').insertBefore($h);

	    $row.append($('.ymkrf-back').first());
	    $row.append($h);
	    $row.append($('.ymkrf-p4url').first());
	    $row.append($('.wrap > .page-title-action').first());

	  }, 0);
	});
	</script>
	<?php
} );


/* ------------------------------------------------------------
   商品の編集画面の見出しの左に、もどる ← を出します
   （2026/09/23 ユーザー指示
     「戻るとき使いにくいな、商品全て、戻るでカテゴリの一覧にもどれない？」
      「商品を編集の左横に←　あれば」）

   ワードプレスには、編集中の記事から「その分類の一覧」へもどる道が
   ありません。毎回ひだりのメニューから入りなおすことになるので、
   見出しの左の ← でその分類の一覧へもどれるようにしています。

   ※ 見出しの下に出していたバー（◯◯の一覧へ／前の商品／次の商品）は、
      ユーザー指示（2026/09/23）により取りやめました。
   ------------------------------------------------------------ */
add_action( 'admin_footer', function () {

	$sc = get_current_screen();
	if ( ! $sc || $sc->base !== 'post' || $sc->post_type !== 'ymkrf_product' ) return;

	$id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;
	if ( ! $id ) return;

	/* 4点セットは、専用のバーを出しているのでここでは出しません */
	if ( function_exists( 'ymkrf_p4_is' ) && ymkrf_p4_is( $id ) ) return;

	$cat = ymkrf_product_current_cat( $id );
	if ( $cat === '' ) return;

	$t = get_term_by( 'slug', $cat, 'ymkrf_product_cat' );
	if ( ! $t || is_wp_error( $t ) ) return;

	$all = admin_url( 'edit.php?post_type=ymkrf_product&ymkrf_product_cat=' . rawurlencode( $cat ) );

	$data = array(
		'all'   => $all,
		'label' => $t->name,
	);
	?>
	<style>
	  /* 「商品を編集」の左の ← （2026/09/23 ユーザー指示） */
	  /* もどる ← （2026/09/23 ユーザー指示「矢印もっと太くして 背景は濃いグレーで」） */
	  /* もどる ←（2026/09/23 ユーザー指示「矢印サークルの中央にして」
	     文字の「←」だと字の下地のぶん中心がずれるので、絵（SVG）にしました） */
	  .ymkrf-back{
	    display:inline-flex;align-items:center;justify-content:center;
	    width:36px;height:36px;margin-right:12px;border-radius:50%;
	    background:#3c434a;color:#fff;text-decoration:none;
	    vertical-align:middle;line-height:0}
	  /* 「商品を編集」の文字と、高さをそろえます
	     （2026/09/23 ユーザー指示「商品を編集の文字と同じ高さにして、並べて」） */
	  .wp-heading-inline{vertical-align:middle}
	  .post-type-ymkrf_product .page-title-action{
	    vertical-align:middle;margin-left:12px;top:0}
	  .ymkrf-back svg{display:block}
	  .ymkrf-back:hover{background:#1d2327;color:#fff}
	</style>
	<script>
	jQuery(function ($) {

	  var D = <?php echo wp_json_encode( $data ); ?>;
	  if (!$('.wp-heading-inline').length) return;

	  /* 見出しの左に ← を置きます */
	  $('.wp-heading-inline').first().before(
	    $('<a class="ymkrf-back"></a>').html('<svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M19 12H6"/><path d="M11 5 4 12l7 7"/></svg>')
	      .attr('href', D.all)
	      .attr('title', D.label + 'の一覧へもどる')
	      .attr('aria-label', D.label + 'の一覧へもどる')
	  );
	});
	</script>
	<?php
} );


/* レンジフードの登録画面では「メーカーのカタログ」の箱を出さない（2026/12/09 ユーザー指示）。
   すでにカタログを入れてある商品では、消えないように出したまま */
add_action( 'add_meta_boxes_ymkrf_product', function ( $post ) {
	/* エコキュート・給湯器も出さない（2026/12/18） */
	/* クロス・床／内装・改装／窓・断熱も出さない（2026/12/22 ユーザー「カタログ入れる場所は削除して」） */
	/* 外まわり・その他の商品も出さない（2026/12/24 ユーザー「例えばカタログとか」） */
	if ( ! function_exists( 'ymkrf_product_current_cat' ) || ! in_array( ymkrf_product_current_cat( $post->ID ), array_merge( array( 'ventilation', 'ecocute', 'boiler', 'interior', 'renovation', 'window' ), ymkrf_simple_item_cats() ), true ) ) return;
	if ( (string) get_post_meta( $post->ID, '_ymkrf_cat_url', true ) !== '' || (int) get_post_meta( $post->ID, '_ymkrf_cat_img', true ) ) return;
	remove_meta_box( 'ymkrf_product_catalog', 'ymkrf_product', 'normal' );
}, 99 );

/* ============================================================
   商品写真（アイキャッチ）を「商品データ（基本）」の中で入れる欄（2026/12/09）
   ユーザー「写真の注意書きの上に写真を入れられるようにして」（レンジフードの登録画面）
   ・中身は、いままでと同じアイキャッチ画像（_thumbnail_id）。ページでいちばん大きく出る写真
   ・右の「アイキャッチ画像」の箱は、二重にならないよう出さない（レンジフードだけ）
   ============================================================ */
function ymkrf_product_mainimg_row( $post ) {
	$tid = (int) get_post_thumbnail_id( $post->ID );
	$src = $tid ? wp_get_attachment_image_url( $tid, 'medium' ) : '';
	ob_start(); ?>
	<tr class="ymkrf-mainimg-row"><th><label>商品写真</label></th><td>
	  <div id="ymkrf-mainimg" style="display:flex;align-items:flex-start;gap:12px;flex-wrap:wrap">
	    <span id="ymkrf-mainimg-prev" style="display:<?php echo $src ? 'block' : 'none'; ?>;width:200px;aspect-ratio:1;background:#f6f7f7;border:1px solid #dcdcde;border-radius:6px;overflow:hidden">
	      <img src="<?php echo esc_url( $src ); ?>" alt="" style="width:100%;height:100%;object-fit:contain;display:block">
	    </span>
	    <span>
	      <button type="button" class="button button-primary" id="ymkrf-mainimg-pick"><?php echo $src ? '写真を変える' : '写真を登録'; ?></button>
	      <button type="button" class="button" id="ymkrf-mainimg-del" style="display:<?php echo $src ? 'inline-block' : 'none'; ?>">はずす</button>
	    </span>
	  </div>
	  <input type="hidden" name="ymkrf_mainimg" id="ymkrf-mainimg-val" value="<?php echo (int) $tid; ?>">
	  <span class="ymkrf-note">ページでいちばん大きく出る写真です（アイキャッチ画像）。正方形に近い写真がおすすめです。</span>
	  <script>
	  jQuery(function ($) {
	    var frame, $v = $('#ymkrf-mainimg-val'), $p = $('#ymkrf-mainimg-prev'), $b = $('#ymkrf-mainimg-pick'), $d = $('#ymkrf-mainimg-del');
	    $b.on('click', function (e) {
	      e.preventDefault();
	      if (!frame) {
	        frame = wp.media({ title: '商品写真を登録', library: { type: 'image' }, multiple: false, button: { text: 'この写真を使う' } });
	        frame.on('select', function () {
	          var a = frame.state().get('selection').first().toJSON();
	          $v.val(a.id);
	          $p.show().find('img').attr('src', (a.sizes && a.sizes.medium) ? a.sizes.medium.url : a.url);
	          $b.text('写真を変える'); $d.show();
	        });
	      }
	      frame.open();
	    });
	    $d.on('click', function (e) { e.preventDefault(); $v.val('0'); $p.hide(); $b.text('写真を登録'); $d.hide(); });
	  });
	  </script>
	</td></tr>
	<?php
	return ob_get_clean();
}
add_action( 'save_post_ymkrf_product', function ( $post_id ) {
	if ( ! isset( $_POST['ymkrf_mainimg'], $_POST['ymkrf_product_nonce'] ) ) return;
	if ( ! wp_verify_nonce( sanitize_key( $_POST['ymkrf_product_nonce'] ), 'ymkrf_product_save' ) ) return;
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! current_user_can( 'edit_post', $post_id ) ) return;
	$id = (int) $_POST['ymkrf_mainimg'];
	if ( $id > 0 && get_post_type( $id ) === 'attachment' ) set_post_thumbnail( $post_id, $id );
	elseif ( $id === 0 ) delete_post_thumbnail( $post_id );
}, 15 );
add_action( 'add_meta_boxes_ymkrf_product', function ( $post ) {
	if ( function_exists( 'ymkrf_product_current_cat' ) && ymkrf_product_current_cat( $post->ID ) === 'ventilation' ) {
		remove_meta_box( 'postimagediv', 'ymkrf_product', 'side' );
	}
}, 99 );

/* レンジフードの登録画面の見出しの行・写真の欄の見た目（2026/12/09） */
add_action( 'admin_head', function () {
	$s = get_current_screen();
	if ( ! $s || $s->post_type !== 'ymkrf_product' || $s->base !== 'post' ) return;
	echo '<style>
	  .ymkrf-tbl tr.ymkrf-sec > th{padding:18px 10px 8px !important;font-size:14px;font-weight:700;color:#fff;background:none;border:0}
	  .ymkrf-tbl tr.ymkrf-sec > th{color:#c2410c;border-bottom:2px solid #fed7aa !important}
	  .ymkrf-tbl tr.ymkrf-sec:first-child > th{padding-top:4px !important}
	  .ymkrf-tbl tr.ymkrf-mainimg-row #ymkrf-mainimg-prev{width:160px !important}
	</style>';
} );

/* ------------------------------------------------------------
   エコキュートの価格＝本体価格（材のみ）＋設置費用（2026/12/18 ユーザー指示
   「材のみの価格の欄と、エコキュート設置費用128000円（※エコキュート・電気温水器からの交換工事費に限る）を足す感じにしてほしい」）
   ・本体価格 … 商品代の欄（_ymkrf_item）
   ・設置費用 … 標準工事費の欄（_ymkrf_work）。ふつうは 128,000円
   ・合計     … _ymkrf_total（今までどおり自動。一覧・並べかえ・SEOはこの合計を使います）
   ------------------------------------------------------------ */
if ( ! function_exists( 'ymkrf_eco_setup_fee' ) ) :
function ymkrf_eco_setup_fee() { return 128000; }
endif;
if ( ! function_exists( 'ymkrf_eco_setup_note' ) ) :
function ymkrf_eco_setup_note() { return '※エコキュート・電気温水器からの交換工事費に限ります'; }
endif;

/* 保存のとき：前の形の画面（設置費用の欄がない）から保存されたら、
   価格の欄は「工事費込み」なので、本体価格と設置費用に分けて入れなおします。
   設置費用の欄が空なら、決まりの金額を入れます */
add_action( 'save_post_ymkrf_product', function ( $post_id ) {
	if ( ! isset( $_POST['ymkrf_product_nonce'], $_POST['_ymkrf_item'] ) ) return;
	if ( ! wp_verify_nonce( sanitize_key( $_POST['ymkrf_product_nonce'] ), 'ymkrf_product_save' ) ) return;
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! has_term( 'ecocute', 'ymkrf_product_cat', $post_id ) ) return;
	$fee = ymkrf_eco_setup_fee();
	if ( ! isset( $_POST['_ymkrf_work'] ) ) {
		$all = (int) preg_replace( '/[^0-9]/', '', (string) wp_unslash( $_POST['_ymkrf_item'] ) );
		if ( $all > $fee ) {
			$_POST['_ymkrf_item'] = (string) ( $all - $fee );
			$_POST['_ymkrf_work'] = (string) $fee;
		}
	} elseif ( preg_replace( '/[^0-9]/', '', (string) wp_unslash( $_POST['_ymkrf_item'] ) ) === '' ) {
		/* 本体価格が空（価格未定）のときは、設置費用も入れません（「工事費込み128,000円」と出てしまうため） */
		$_POST['_ymkrf_work'] = '';
	} elseif ( trim( (string) wp_unslash( $_POST['_ymkrf_work'] ) ) === '' ) {
		$_POST['_ymkrf_work'] = (string) $fee;
	}
}, 9 );

/* 今入っているエコキュートの価格（工事費込み）を、1回だけ
   「本体価格＝込み価格−128,000円」「設置費用＝128,000円」に分けます。合計は変わりません */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_eco_price_split_v1' ) ) return;
	if ( ! current_user_can( 'edit_posts' ) ) return;
	$fee = ymkrf_eco_setup_fee();
	$ids = get_posts( array(
		'post_type' => 'ymkrf_product', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids',
		'tax_query' => array( array( 'taxonomy' => 'ymkrf_product_cat', 'field' => 'slug', 'terms' => 'ecocute' ) ),
	) );
	$log = array();
	foreach ( $ids as $id ) {
		if ( (int) get_post_meta( $id, '_ymkrf_work', true ) > 0 ) continue;
		$all = (int) get_post_meta( $id, '_ymkrf_item', true );
		if ( $all <= $fee ) continue;
		update_post_meta( $id, '_ymkrf_item', $all - $fee );
		update_post_meta( $id, '_ymkrf_work', $fee );
		update_post_meta( $id, '_ymkrf_total', $all );
		$log[ $id ] = $all;
	}
	update_option( 'ymkrf_eco_price_split_v1', array( 'at' => current_time( 'mysql' ), 'before' => $log ), false );
} );

/** クロス・床の3つの種類（えらぶ欄の中身・ページの見出し・並び順）。2026/12/22 ユーザー「壁・床・天井」 */
if ( ! function_exists( 'ymkrf_interior_groups' ) ) :
function ymkrf_interior_groups() {
	return array( '壁リフォーム', '床リフォーム', '天井リフォーム', 'お部屋まとめてリフレッシュ' );   /* 2026/12/22 内装・改装をここにまとめた（4つめ） */   /* 2026/12/22「お部屋の壁リフォーム→壁リフォーム」 */
}
endif;

/** パック商品（標準工事費＋商品代で見せる分類）か（2026/12/09） */
if ( ! function_exists( 'ymkrf_product_is_pack_cat' ) ) :
function ymkrf_product_is_pack_cat( $cat ) {
	return in_array( (string) $cat, array( 'kitchen', 'bathroom', 'toilet', 'lavatory', 'pack4' ), true );
}
endif;

/** その分類で出す入力欄（名前・種類・並び順を入れかえたもの） */
if ( ! function_exists( 'ymkrf_product_fields_for' ) ) :
function ymkrf_product_fields_for( $cat = '' ) {

	$all = ymkrf_product_fields();

	/* 並び順は、画面右の「ページ属性 ＞ 順序」を使います。
	   まん中の欄には出しません（2026/09/18 ユーザー指示
	   「並び順は右にあるから商品データ（基本）からは削除」） */
	unset( $all['_ymkrf_order'] );

	/* 「工期の書き方」は、上の「工期」の欄にまとめました（2026/09/18 ユーザー指示） */
	unset( $all['_ymkrf_daystext'] );

	/* 特徴1〜3は、ひとつの「特徴」の欄にまとめて出します（2026/09/18 ユーザー指示） */
	unset( $all['_ymkrf_pt1'], $all['_ymkrf_pt2'], $all['_ymkrf_pt3'] );

	/* グレードは、パック商品（キッチン・お風呂・トイレ・洗面化粧台）だけ。ほかの分類では欄を出さない
	   （2026/12/09 ユーザー「基本、パック商品（キッチン、バス、トイレ、洗面台）以外はグレードはないので、グレードの欄は削除して」）。
	   ※欄を出さないだけで、すでに入っている値は消しません（保存は送られた欄だけ） */
	if ( ! in_array( $cat, array( 'kitchen', 'bathroom', 'toilet', 'lavatory' ), true ) ) unset( $all['_ymkrf_grade'] );

	/* その分類で使わない欄を外します */
	$out = array();
	foreach ( $all as $k => $f ) {
		$only = isset( $f[5] ) ? (array) $f[5] : array();
		if ( $only && ! in_array( $cat, $only, true ) ) continue;
		$out[ $k ] = $f;
	}

	/* 外まわり・その他の商品は、使わない欄を出しません（2026/12/24） */
	if ( in_array( $cat, ymkrf_simple_item_cats(), true ) ) {
		unset( $out['_ymkrf_size'], $out['_ymkrf_size2'], $out['_ymkrf_catch'], $out['_ymkrf_sub'] );
		if ( isset( $out['_ymkrf_model'] ) ) $out['_ymkrf_model'][0] = '品番';
	}

	/* 内装・改装は、使う欄がとても少ないので、ここでしぼります
	   （2026/09/17 ユーザー指示
	     「グレード／商品名／商品名の横の言葉／標準工事費／特徴1〜3」） */
	if ( in_array( $cat, ymkrf_pack_cats(), true ) ) {
		/* 2026/11/03 工期・説明を足しました（ユーザー「旧サイトから読み取って完成させて」。
		   旧サイトの工期・説明文をダッシュボードで直せるように） */
		/* 2026/12/22 価格の欄（_ymkrf_work）は出さず、「広さと価格」の枠（inc/functions-pack-sizes.php）で入れます
		   （ユーザー「６畳と８畳など、大きさによって値段がちがいますがやることは同じです、登録ページ改修して」） */
		$keep = array( '_ymkrf_grade', '_ymkrf_name', '_ymkrf_catch', '_ymkrf_sub',
		               '_ymkrf_pts', '_ymkrf_days', '_ymkrf_desc' );
		if ( ! function_exists( 'ymkrf_pack_sizes' ) ) $keep[] = '_ymkrf_work';
		$only = array();
		foreach ( $keep as $k ) {
			if ( isset( $out[ $k ] ) ) $only[ $k ] = $out[ $k ];
		}
		/* 内装・改装での意味に合わせて、見出しと説明を変えます */
		if ( isset( $only['_ymkrf_catch'] ) ) {
			$only['_ymkrf_catch'][0] = 'まとまり（見出し）';
			$only['_ymkrf_catch'][2] = '例：床リフォーム';
			$only['_ymkrf_catch'][3] = 'ページの見出しになります。同じ言葉の商品が1つのまとまりに入ります（壁リフォーム／床リフォーム／部屋リフォーム／窓リフォーム／断熱リフォーム）';
			/* クロス・床は「壁・床・天井」の3つからえらぶ形に（2026/12/22 ユーザー「クロス・床の商品を、大きく３つのカテゴリに分けて一覧で。壁・床・天井 登録の際いずれか選択して登録」）。
			   えらんだ言葉が、そのままページの見出しになります。並びは 壁 → 床 → 天井（ymkrf_interior_groups()） */
			if ( $cat === 'interior' && function_exists( 'ymkrf_interior_groups' ) ) {
				$only['_ymkrf_catch'][0] = '種類（壁・床・天井・お部屋まとめて）';
				$only['_ymkrf_catch'][1] = 'select';
				$only['_ymkrf_catch'][3] = 'えらんだ種類ごとに、ページの見出し（' . implode( '／', ymkrf_interior_groups() ) . '）に分かれて並びます';
				$only['_ymkrf_catch'][4] = array_merge( array( '' ), ymkrf_interior_groups() );
			}
		}
		if ( isset( $only['_ymkrf_work'] ) ) {
			$only['_ymkrf_work'][0] = '価格（材料費・工事費込み）';
			$only['_ymkrf_work'][3] = '★税込の金額を入れてください。空のときは「お見積りいたします」と出ます。'
				. '商品名のうしろの（6帖）などだけがちがう商品は、ページでは1枚のカードの料金表にまとまります';
		}
		if ( isset( $only['_ymkrf_desc'] ) ) {
			$only['_ymkrf_desc'][0] = '説明';
			$only['_ymkrf_desc'][3] = 'カードの商品名の下に出ます。6帖・8帖など同じカードにまとまる商品は、どれか1つに入れれば出ます';
		}
		return $only;
	}

	/* IH・コンロは、使う欄だけにしぼります
	   （2026/09/22 ユーザー指示「グレード 削除」） */
	if ( $cat === 'cooktop' ) {
		/* キャッチコピーはやめて、特徴に一本化しました
		   （2026/09/22 ユーザー指示「キャッチコピーを特徴にして」） */
		/* ガス種は使わないことになりました
		   （2026/09/22 ユーザー指示「ガス種は不要です」） */
		$keep = array(
			'_ymkrf_makerpick', '_ymkrf_ihtype',
			'_ymkrf_name', '_ymkrf_model', '_ymkrf_pts', '_ymkrf_caution', '_ymkrf_desc',
			'_ymkrf_list', '_ymkrf_item', '_ymkrf_days',
		);
		foreach ( array_keys( $out ) as $k ) {
			if ( ! in_array( $k, $keep, true ) ) unset( $out[ $k ] );
		}
	}

	/* 給湯器・エコキュートでは「商品名の横の言葉」は使いません。
	   塗装鋼板・ステンレスは「外装」の欄に入れます（2026/09/01 ユーザー指示） */
	/* エコキュートの「補助金対応リモコン品番」の欄は出さない（2026/12/18 ユーザー「補助金対応リモコン品番を削除して」）。
	   下の「リモコン（写真つき）」に入れます。入っていた品番は消さずに残しています */
	if ( $cat === 'ecocute' ) unset( $out['_ymkrf_remote'] );
	/* エコキュートの寸法は「貯湯ユニット」と「ヒートポンプユニット」の2つ（2026/12/18） */
	if ( $cat === 'ecocute' && isset( $out['_ymkrf_dim'] ) ) {
		$out['_ymkrf_dim'][0] = '寸法：貯湯ユニット（mm）';
		$out['_ymkrf_dim'][2] = '例：高さ1,860×幅630×奥行730';
	}
	if ( in_array( $cat, array( 'boiler', 'ecocute' ), true ) ) {
		unset( $out['_ymkrf_sub'] );
		unset( $out['_ymkrf_size2'] );   /* 給湯器・エコキュートは「寸法」の欄があるので、サイズの欄は出さない（2026/12/09） */
	}

	/* 名前・種類の入れかえ */
	$ov = ymkrf_product_field_overrides();
	if ( isset( $ov[ $cat ] ) ) {
		foreach ( $ov[ $cat ] as $k => $f ) {
			if ( isset( $out[ $k ] ) ) $out[ $k ] = $f;
		}
	}

	/* 価格は、パック商品（キッチン・お風呂・トイレ・洗面化粧台・水まわり4点セット）だけ「標準工事費＋商品代」。
	   ほかは「価格（工事費込み）」の欄1つだけ（2026/12/09 ユーザー「パック商品以外工事費込の価格の欄だけにして」）。
	   これまでの給湯器・エコキュート・IHも、金額は「商品代」の欄（_ymkrf_item）に工事費込みで入っているので、そのまま使えます。
	   （内装・改装などのパック料金型は、上で「価格（材料費・工事費込み）」1つにしてあります） */
	/* エコキュートは「本体価格（材のみ）＋設置費用」で入れます（2026/12/18 ユーザー
	   「材のみの価格の欄と、エコキュート設置費用128000円を足す感じにしてほしい」）。
	   本体価格は商品代の欄（_ymkrf_item）、設置費用は標準工事費の欄（_ymkrf_work）を使うので、
	   合計（_ymkrf_total）は今までどおり自動で出ます */
	if ( $cat === 'ecocute' && isset( $out['_ymkrf_item'] ) ) {
		$out['_ymkrf_item'][0] = '本体価格（材のみ）';
		$out['_ymkrf_item'][2] = '例：300,000';
		$out['_ymkrf_item'][3] = '★税込・材料のみの金額を入れてください。下の設置費用と足した合計がページに出ます';
		if ( isset( $out['_ymkrf_work'] ) ) {
			$out['_ymkrf_work'][0] = '設置費用';
			$out['_ymkrf_work'][2] = '例：' . number_format( ymkrf_eco_setup_fee() );
			$out['_ymkrf_work'][3] = '★税込。ふつうは ' . number_format( ymkrf_eco_setup_fee() ) . ' のままで大丈夫です（' . ymkrf_eco_setup_note() . '）';
		}
	} elseif ( ! ymkrf_product_is_pack_cat( $cat ) && ! in_array( $cat, ymkrf_pack_cats(), true ) ) {
		unset( $out['_ymkrf_work'] );
		if ( isset( $out['_ymkrf_item'] ) && $cat !== 'cooktop' ) {   /* IHは「入替工事込の価格」のまま */
			$out['_ymkrf_item'][0] = '価格（工事費込み）';
			$out['_ymkrf_item'][2] = '例：128,000';
			$out['_ymkrf_item'][3] = '★税込・工事費込みの金額を入れてください。カンマは自動で付きます';
		}
	}

	/* 金額の欄は、いちばん下（「総額」のすぐ上）に置きます
	   （2026/09/18 ユーザー指示「標準工事費と商品代は総額の上に移動して」） */
	$money = array();
	if ( $cat !== 'cooktop' ) {   /* IH・コンロは金額も上の並び順のままにします */
		/* エコキュートは「本体価格 → 設置費用」の順（ページの式と同じ順） */
		$ymkrf_mk = $cat === 'ecocute' ? array( '_ymkrf_item', '_ymkrf_work' ) : array( '_ymkrf_work', '_ymkrf_item' );
		foreach ( $ymkrf_mk as $k ) {
			if ( isset( $out[ $k ] ) ) { $money[ $k ] = $out[ $k ]; unset( $out[ $k ] ); }
		}
	}

	/* 並び順 */
	$or = ymkrf_product_field_order();
	if ( isset( $or[ $cat ] ) ) {
		$sorted = array();
		foreach ( $or[ $cat ] as $k ) {
			if ( isset( $out[ $k ] ) ) { $sorted[ $k ] = $out[ $k ]; unset( $out[ $k ] ); }
		}
		$out = array_merge( $sorted, $out );
	}

	/* 上のほうは、この順にそろえます
	   （2026/09/18 ユーザー指示「キャッチコピーは商品名の下に、その下に特徴1〜3を」）
	     グレード → 商品名 → キャッチコピー → 特徴1・2・3 → （のこり） */
	$head = array();
	if ( $cat !== 'cooktop' ) {   /* IH・コンロは上の並び順をそのまま使います */
		/* 型（サイズ）は商品名のすぐ下（2026/12/09 ユーザー「型（サイズ）を商品名の下の方が入力しやすい」） */
		foreach ( array( '_ymkrf_grade', '_ymkrf_makerpick', '_ymkrf_name', '_ymkrf_model', '_ymkrf_size', '_ymkrf_size2',
		                 '_ymkrf_catch', '_ymkrf_pts' ) as $k ) {
			if ( isset( $out[ $k ] ) ) { $head[ $k ] = $out[ $k ]; unset( $out[ $k ] ); }
		}
	}
	if ( $head ) $out = array_merge( $head, $out );

	/* 物置の「価格の出し方」「割引率」は、価格の欄のすぐ上に（2026/12/24） */
	$ymkrf_pm = array();
	foreach ( array( '_ymkrf_pricetype', '_ymkrf_offrate' ) as $k ) {
		if ( isset( $out[ $k ] ) ) { $ymkrf_pm[ $k ] = $out[ $k ]; unset( $out[ $k ] ); }
	}
	if ( $ymkrf_pm ) $money = array_merge( $ymkrf_pm, $money );

	/* 金額の欄を、いちばん下にもどします */
	if ( $money ) $out = array_merge( $out, $money );

	/* レンジフード（換気扇・レンジフード）は、登録しやすい並びに組みなおします
	   （2026/12/09 ユーザー「なんか登録しにくいな　直してみて　写真もここ？って感じで分かりにくい」）
	   ① 商品写真（＋写真の注意書き） → ② 商品のこと（メーカー・品番・商品名・型・サイズ）
	   → ③ 価格・工期 → ④ ページに出る言葉（ポイント・キャッチコピー）。
	   見出しの行は ymkrf_product_box_basic() の中で出します。「商品名の横の言葉」はトイレ用なので出さない */
	if ( $cat === 'ventilation' ) {
		$want = array( '_ymkrf_caution',
		               '_ymkrf_makerpick', '_ymkrf_model', '_ymkrf_name', '_ymkrf_size', '_ymkrf_size2', '_ymkrf_desc',
		               '_ymkrf_item', '_ymkrf_days',
		               '_ymkrf_pts', '_ymkrf_catch' );
		$re = array();
		foreach ( $want as $k ) if ( isset( $out[ $k ] ) ) $re[ $k ] = $out[ $k ];
		if ( isset( $re['_ymkrf_model'] ) ) { $re['_ymkrf_model'][2] = '例：VUS-755AD'; $re['_ymkrf_model'][3] = 'カタログの品番をそのまま（大文字でOK）。URLにも使います'; }
		if ( isset( $re['_ymkrf_name'] ) )  { $re['_ymkrf_name'][2]  = '例：ブーツ型シロッコファン'; $re['_ymkrf_name'][3] = 'ページの見出しになる名前です'; }
		if ( isset( $re['_ymkrf_size'] ) )  { $re['_ymkrf_size'][2]  = '例：ブーツ型／スリム型／深型'; $re['_ymkrf_size'][3] = 'レンジフードの形です（品番ではありません）'; }
		if ( isset( $re['_ymkrf_size2'] ) ) { $re['_ymkrf_size2'][2] = '例：幅75cm'; $re['_ymkrf_size2'][3] = ''; }
		/* サイズの下に「商品詳細」（2026/12/09 ユーザー「サイズの下に商品詳細を作って」）。中身は「商品説明」と同じ欄（_ymkrf_desc） */
		if ( isset( $re['_ymkrf_desc'] ) )  { $re['_ymkrf_desc'][0]  = '商品詳細'; $re['_ymkrf_desc'][2] = "例：本体色：シルバー\n排気方式：前方排気\n照明：LED"; $re['_ymkrf_desc'][3] = '色・機能・寸法など、お客様に伝えたいことを自由に書いてください。ページの「この商品について」に出ます。空なら出ません'; }
		if ( isset( $re['_ymkrf_pts'] ) )   { $re['_ymkrf_pts'][0]   = 'ポイント（丸い札）'; $re['_ymkrf_pts'][3] = '商品名の下に、丸い札で3つまで出ます（例：お手入れ簡単／静音／省エネ）'; }
		if ( isset( $re['_ymkrf_catch'] ) ) { $re['_ymkrf_catch'][2] = '例：フィルターのお掃除がラクラク！'; }
		if ( isset( $re['_ymkrf_caution'] ) ) { $re['_ymkrf_caution'][0] = '注意書き'; $re['_ymkrf_caution'][3] = '写真の下に小さく出ます。空でもかまいません'; }   /* 「写真の注意書き」→「注意書き」（2026/12/09） */
		return $re;
	}

	return $out;
}
endif;

/** 何行でも増やせる欄 */
function ymkrf_product_repeaters() {
	return array(
		'_ymkrf_images' => array(
			'label' => '組み合わせイメージ写真',
			'note'  => 'カラーバリエーションのいちばん上に、横一列で並びます。3〜4枚が目安です。無ければ空のままでOK。',
			'cols'  => array(
				'img' => array( '写真', 'image' ),
				'alt' => array( '写真の説明', 'text', '例：木目調の扉に、黒いハンドル取手を合わせた例' ),
			),
		),
		'_ymkrf_colors' => array(
			'color' => true,
			'label' => '扉カラー',
			'size'  => '色見本は 600×400px くらい（よこ3：たて2）',
			'note'  => '色見本の写真と、色の名前を入れてください。',
			'cols'  => array(
				'img'  => array( '色見本', 'image' ),
				'name' => array( '色の名前', 'text', '例：ホワイト' ),
			),
		),
		'_ymkrf_tops' => array(
			'color' => true,
			'label' => '天板カラー',
			'size'  => '色見本は 600×400px くらい（よこ3：たて2）',
			'note'  => 'ワークトップの色見本です。無ければ空のままでOK。見出しごと出なくなります。',
			'cols'  => array(
				'img'  => array( '色見本', 'image' ),
				'name' => array( '色の名前', 'text', '例：シャインベージュ' ),
			),
		),
		'_ymkrf_sinks' => array(
			'color' => true,
			'label' => 'シンクカラー',
			'size'  => '色見本は 600×400px くらい（よこ3：たて2）',
			'note'  => 'シンクの色見本です。無ければ空のままでOK。見出しごと出なくなります。',
			'cols'  => array(
				'img'  => array( '色見本', 'image' ),
				'name' => array( '色の名前', 'text', '例：グラニュールホワイト' ),
			),
		),
		'_ymkrf_c4' => array(
			'color' => true,
			'spare' => true,   /* 中身が無いときは出しません（2026/09/18 ユーザー指示） */
			'label' => 'カラー枠4',
			'size'  => '色見本は 600×400px くらい（よこ3：たて2）',
			'note'  => 'お風呂など、色の分類が多い商品で使う予備の枠です。'
			         . '上の「この枠の見出し」に入れた言葉が、ページの見出しになります。',
			'cols'  => array(
				'img'  => array( '色見本', 'image' ),
				'name' => array( '色の名前', 'text' ),
			),
		),
		'_ymkrf_c5' => array(
			'color' => true,
			'spare' => true,
			'label' => 'カラー枠5',
			'size'  => '色見本は 600×400px くらい（よこ3：たて2）',
			'note'  => '同上。無ければ空のままでOK。',
			'cols'  => array(
				'img'  => array( '色見本', 'image' ),
				'name' => array( '色の名前', 'text' ),
			),
		),
		'_ymkrf_c6' => array(
			'color' => true,
			'spare' => true,
			'label' => 'カラー枠6',
			'size'  => '色見本は 600×400px くらい（よこ3：たて2）',
			'note'  => '同上。無ければ空のままでOK。',
			'cols'  => array(
				'img'  => array( '色見本', 'image' ),
				'name' => array( '色の名前', 'text' ),
			),
		),
		/* 足りなくならないように、予備をもう2つ持たせています
		   （2026/09/18 ユーザー指示「増やしていったり削除したりできるようにして」）。
		   使っていない枠は画面に出ないので、多くても邪魔になりません。 */
		'_ymkrf_c7' => array(
			'color' => true,
			'spare' => true,
			'label' => 'カラー枠7',
			'size'  => '色見本は 600×400px くらい（よこ3：たて2）',
			'note'  => '同上。無ければ空のままでOK。',
			'cols'  => array(
				'img'  => array( '色見本', 'image' ),
				'name' => array( '色の名前', 'text' ),
			),
		),
		'_ymkrf_c8' => array(
			'color' => true,
			'spare' => true,
			'label' => 'カラー枠8',
			'size'  => '色見本は 600×400px くらい（よこ3：たて2）',
			'note'  => '同上。無ければ空のままでOK。',
			'cols'  => array(
				'img'  => array( '色見本', 'image' ),
				'name' => array( '色の名前', 'text' ),
			),
		),
		'_ymkrf_c9' => array(
			'color' => true,
			'spare' => true,
			'label' => 'カラー枠9',
			'size'  => '色見本は 600×400px くらい（よこ3：たて2）',
			'note'  => '同上。無ければ空のままでOK。',
			'cols'  => array(
				'img'  => array( '色見本', 'image' ),
				'name' => array( '色の名前', 'text' ),
			),
		),
		'_ymkrf_c10' => array(
			'color' => true,
			'spare' => true,
			'label' => 'カラー枠10',
			'size'  => '色見本は 600×400px くらい（よこ3：たて2）',
			'note'  => '同上。無ければ空のままでOK。',
			'cols'  => array(
				'img'  => array( '色見本', 'image' ),
				'name' => array( '色の名前', 'text' ),
			),
		),
		'_ymkrf_c11' => array(
			'color' => true,
			'spare' => true,
			'label' => 'カラー枠11',
			'size'  => '色見本は 600×400px くらい（よこ3：たて2）',
			'note'  => '同上。無ければ空のままでOK。',
			'cols'  => array(
				'img'  => array( '色見本', 'image' ),
				'name' => array( '色の名前', 'text' ),
			),
		),
		'_ymkrf_c12' => array(
			'color' => true,
			'spare' => true,
			'label' => 'カラー枠12',
			'size'  => '色見本は 600×400px くらい（よこ3：たて2）',
			'note'  => '同上。無ければ空のままでOK。',
			'cols'  => array(
				'img'  => array( '色見本', 'image' ),
				'name' => array( '色の名前', 'text' ),
			),
		),
		'_ymkrf_handles' => array(
			/* 色見本とならべて入力できるよう、「カラー」の箱の中に入れます
			   （2026/09/18 ユーザー指示「カラーの中にハンドル取手も入れて」） */
			'incolor' => true,
			'label' => '取っ手',
			'size'  => '写真は 960×400px くらい（よこ長・2.4：1）',
			'note'  => '',   /* 説明文は消しました（2026/10/14 ユーザー指示） */
			'cols'  => array(
				'img'  => array( '写真', 'image' ),
				'name' => array( '名称', 'text', '例：ハンドル取手' ),
				'code' => array( '型番', 'text', '例：HAN' ),
			),
		),
		'_ymkrf_specs' => array(
			'label' => '標準仕様',
			/* 写真のおすすめの大きさ。見出しのよこに出ます
			   （2026/09/18 ユーザー指示「標準仕様の写真の推奨サイズを、
			     標準仕様の横に記載して」）。
			   ページでは1枚 よこ300px ほどで出るので、くっきり見せるにはその2倍あれば十分です
			   （2026/10/19 ユーザー「WEBからだと800×600pxだと解像度が荒くなりがち」→ 目安を見直し） */
			/* 2026/10/19 ユーザー「600pxでもでかいわ」→ 目安は 400×300px に。
			   ページでは1枚 よこ300〜350px ほどなので、これで足ります */
			'size'  => '写真は 400×300px 以上（よこ4：たて3）',
			'note'  => '標準で付いてくる設備を並べます。',
			/* トイレは「文字だけの一覧」を使うので、写真の標準仕様は出しません。
			   中身が入っている商品では、消えないように出します
			   （2026/10/21 ユーザー指示「登録ぺージトイレの標準仕様 不要かな。とりあえずけしておいて」「空のやつね」） */
			'not'   => array( 'toilet' ),
			/* 欄が4つになってもカードで横にならべます */
			'card'  => 1,
			'cols'  => array(
				'img'   => array( '写真', 'image' ),
				'name'  => array( '品名', 'text', '例：ホーロー3口トップコンロ' ),
				'model' => array( '型番など', 'text', '例：LEEG32T1V' ),
				/* 水栓のように、はしが切れると困る写真は、切りとらずに全体を見せます
				   （2026/10/19 ユーザー指示「水栓とかは全体写してほしいな」） */
				'whole' => array( '写真を切りとらず全体を見せる', 'check' ),
			),
		),
		'_ymkrf_speclist' => array(
			'label' => '標準仕様（文字だけの一覧）',
			/* キッチン・お風呂・トイレ・洗面化粧台は、上の「標準仕様」に
			   写真つきで入れます（2026/09/18 ユーザー指示
			   「キッチン、お風呂、トイレ、化粧台も同じ様式にして。
			     トイレも文字だけじゃなく、同じ形式にします」）。
			   すでに文字で入れてある商品では、消えないように引きつづき出します
			   （下の add_meta_boxes のところで見ています）。 */
			/* トイレは、こちら（文字だけ）を使います（2026/10/21 ユーザー「トイレは基本、文字だけの一覧です」） */
			'not'   => array( 'kitchen', 'bathroom', 'lavatory' ),
			'note'  => '給湯器・エコキュートのように、写真ではなく機能名を並べる商品で使います。'
			         . '「分類」に 快適機能 などを入れ、「機能」に1行ずつ書いてください。'
			         . '上の「標準仕様」に写真を入れている商品は、こちらは空のままでOKです。',
			'cols'  => array(
				'ttl'  => array( '分類',   'text', '例：快適機能' ),
				'body' => array( '機能',   'textarea', "例：\n暖房便座\nスローダウン便座" ),
			),
		),
		/* リモコン（写真つき）。エコキュートだけ。商品ページの「標準仕様」のすぐ下に出ます
		   （2026/12/18 ユーザー「補助金対応リモコン品番を削除して、標準仕様の下にリモコンじょうほういれるところつくって。写真つきで。エコキュートのぺージ全部に」） */
		'_ymkrf_remotes' => array(
			'label' => 'リモコン（写真つき）',
			'only'  => array( 'ecocute' ),
			'size'  => '写真は 600×600px くらい（正方形）',
			'card'  => 2,
			'slots' => 2,
			'note'  => '台所リモコン・浴室リモコンなどを1つずつ入れます。使わない枠は空のままでOKです。',
			'cols'  => array(
				'img'  => array( '写真', 'image' ),
				'alt'  => array( 'ALT（写真の説明）', 'text', '例：三菱電機 浴室リモコン' ),
				'ttl'  => array( '名前・品番', 'text', '例：補助金対応リモコン RMCB-F7SE' ),
				'text' => array( '説明', 'textarea', '例：スマホからお湯はりができます。国の補助金の対象になるリモコンです。' ),
			),
		),
		'_ymkrf_features' => array(
			'label' => 'おすすめポイント',
			'kind'  => 'point',   /* 専用の見た目で出します（2026/09/18 ユーザー指示） */
			'size'  => '写真は 800×600px くらい（よこ4：たて3）',
			/* 入れ子の画面にしたので、説明は要らなくなりました
			   （2026/09/18 ユーザー指示） */
			'note'  => '',
			'cols'  => array(
				'gsub' => array( 'グループ小見出し', 'text', '例：収納力抜群' ),
				'gttl' => array( 'グループ見出し',   'text', '例：「フロアストッカー」' ),
				'ttl'  => array( '見出し',           'text', '例：大割のスライド収納' ),
				'text' => array( '説明',             'textarea', '' ),
				'note' => array( '注記',             'text', '例：※地質、建物の構造などにより…' ),
				/* 写真は何枚でも足せます（2026/09/18 ユーザー指示
				   「写真を追加したり減らしたり自由にしてほしい」）。
				   img / img2 は、前に入れたぶんを読むために残しています */
				'imgs' => array( '写真',             'imagelist' ),
				/* 写真1枚ごとの説明（ALT）。空なら見出しから自動で作ります
				   （2026/09/18 ユーザー「まさかの同じaltなの？」） */
				'alts' => array( 'ALT',              'textlist' ),
				/* 写真の下に見える説明（2026/09/18 ユーザー指示
				   「写真下に、altのランとキャプションのラン作って」） */
				'caps' => array( 'キャプション',     'textlist' ),
				'img'  => array( '',                 'image' ),
				'img2' => array( '',                 'image' ),
				'frame'=> array( '白い枠をつける',    'text', '説明図・グラフのときだけ 1' ),
			),
		),
		/* 気をつけたいこと（2026/09/23 ユーザー指示
		   「商品説明の下に、3つの特徴をカード型でおいて　画像と説明入れたい」）。
		   デメリットをかくすより、正直に書いたほうが問い合わせは増えます。
		   気になる方には、その場で上の機種をご案内できるようにしてあります。 */
		'_ymkrf_notes' => array(
			'label' => '特徴カード',
			'size'  => '写真は 800×600px くらい（よこ4：たて3）',
			/* 3列2段（＝6枚）で出します（2026/09/23 ユーザー指示
			   「ダッシュボードで特徴カードを3列に2段並べて」）。
			   枚数を変えたいときは、下の 'slots' の数字を直してください。 */
			'card'  => 3,
			'slots' => 6,
			/* キッチン・お風呂・トイレ・洗面化粧台と、水まわり4点セットでは使いません
			   （2026/09/23 ユーザー指示「特徴カードはパック商品
			     （キッチン、風呂、トイレ、洗面台）は不要です。
			      すでに、説明しっかりありますので」）。
			   これらは「おすすめポイント」で、しっかり説明を入れています。
			   すでに中身を入れてある商品では、消えないように出しつづけます。 */
			'not'   => array( 'kitchen', 'bathroom', 'toilet', 'lavatory', 'pack4' ),
			'note'  => '写真・見出し・説明の3つだけです。使わない枠は、空のままでかまいません。',
			'cols'  => array(
				'img'  => array( '写真', 'image' ),
				'alt'  => array( 'ALT（写真の説明）', 'text', '例：グリルの中のようす' ),
				'ttl'  => array( '見出し', 'text', '例：グリルは片面焼きです' ),
				'text' => array( '説明', 'textarea',
					'例：魚は、途中でひっくり返してください。両面焼きにくらべると、焼き上がりまで少し時間がかかります。' ),
			),
		),
		'_ymkrf_options' => array(
			'label' => 'おすすめオプション',
			'kind'  => 'option',   /* 専用の見た目で出します（2026/09/18 ユーザー指示） */
			/* はじめから4つの空き枠を出しておきます。5つ目からは「＋ オプションを1つ足す」で
			   （2026/10/14 ユーザー指示「オプションは基本４つです。４つだけデフォルトで出して、
			     あとは追加という形にしてください」）。空のままの枠は保存されません */
			'slots' => 4,
			/* ページでは小さな正方形で出るので、大きな写真は要りません
			   （2026/09/18 ユーザー指示「たぶん200px正方形かと」） */
			'size'  => '写真は 200×200px くらい（正方形）',
			'note'  => '標準の仕様に足せるものを、1つずつ書きます。金額は、そのオプションぶんの追加額です。',
			'cols'  => array(
				'img'   => array( '写真', 'image' ),
				/* 写真の説明（2026/09/18 ユーザー指示
				   「オススメオプションにもalt欄つけて」） */
				'alt'   => array( 'ALT', 'text' ),
				'name'  => array( '品名', 'text', '例：W450mmプルオープン 食器洗い乾燥機' ),
				'text'  => array( '説明', 'textarea', '' ),
				'price' => array( '追加金額（円）', 'number', '例：176000' ),
				'note'  => array( '補足', 'text', '例：※工事費込み' ),
			),
		),
		/* 内装・改装だけで使います（2026/09/17 ユーザー指示
		   「施工事例みたいに、BeforeとAfterにするので、写真入れる箇所作って」） */
		'_ymkrf_ba' => array(
			'label' => 'Before / After の写真',
			'size'  => '写真は 1200×900px くらい（よこ4：たて3）',
			'note'  => '1行につき、施工前と施工後の写真を1枚ずつ入れてください。'
			         . '何組でも足せます。説明は空でもかまいません。',
			'only'  => array( 'interior', 'renovation', 'window' ),
			'cols'  => array(
				'before' => array( 'Before（施工前）', 'image' ),
				'after'  => array( 'After（施工後）',  'image' ),
				'text'   => array( '説明', 'text', '例：6帖の和室をフローリングに' ),
			),
		),
		'_ymkrf_works' => array(
			'label' => 'ヤマキシ標準工事内容',
			'note'  => '同じカテゴリの商品は、だいたい同じ内容になります。'
			         . '商品一覧の「複製して新規作成」から作れば、ここを入力し直さずに済みます。',
			'cols'  => array(
				'name' => array( '工事名', 'text', '例：撤去工事' ),
				'text' => array( '説明',   'text', '例：古いキッチンの撤去にかかる工事です。' ),
			),
		),
	);
}


/* ============================================================
   3. 入力画面
   ============================================================ */
add_action( 'add_meta_boxes', function () {
	add_meta_box( 'ymkrf_product_basic', '商品データ（基本）', 'ymkrf_product_box_basic', 'ymkrf_product', 'normal', 'high' );

	$ymkrf_has_color = false;    /* 色見本の枠が1つでもあるか */

	foreach ( ymkrf_product_repeaters() as $key => $r ) {

		/* 「ヤマキシ標準工事内容」は、商品ごとではなくカテゴリごとに決めます。
		   （2026/09/17 ユーザー指示「商品登録ぺージには必要ないわ。
		     ここは登録するだけのぺージにして」）
		   直す場所は 商品 ＞ 標準工事内容の設定 です。 */
		if ( $key === '_ymkrf_works' ) continue;

		/* 「組み合わせイメージ写真」は使わないことになりました
		   （2026/09/18 ユーザー指示「これは不要です　削除して」）
		   すでに入っている写真は消していません。
		   また使いたくなったら、この2行を消してください。 */
		if ( $key === '_ymkrf_images' ) continue;

		/* 分類をしぼっている欄（only）は、その分類のときだけ出します */
		$cat_now = function_exists( 'ymkrf_product_current_cat' )
			? ymkrf_product_current_cat( get_the_ID() ) : '';
		if ( ! empty( $r['only'] ) && ! in_array( $cat_now, (array) $r['only'], true ) ) continue;

		/* 反対に、この分類では出さない（not）。
		   ただし、もう中身が入っている商品では、消えないように出します */
		if ( ! empty( $r['not'] ) && in_array( $cat_now, (array) $r['not'], true ) ) {
			$ymkrf_have = get_post_meta( get_the_ID(), $key, true );
			/* 空の行しかないときは「中身なし」とみなします（2026/10/21） */
			if ( ! ymkrf_product_meta_filled( $ymkrf_have ) ) continue;
		}

		/* 内装・改装では、Before/After だけを出します
		   （2026/09/17 ユーザー指示。標準仕様や扉カラーなどは使いません） */
		if ( in_array( $cat_now, ymkrf_pack_cats(), true ) && ! in_array( $key, array( '_ymkrf_speclist' ), true ) ) continue;   /* Before/After の枠はやめて、写真はアイキャッチ1枚に（2026/12/22 ユーザー「イメージ写真ですが、アイキャッチに１枚だけ置く形にします。Before＆Afterは削除して」）。入っていた値は消していません */

		/* IH・コンロは、いまのところ「商品データ（基本）」だけです
		   （2026/09/22 ユーザー指示「これらの商品は、とりあえず基本情報だけでよいわ」）。
		   おすすめポイントなどを使いたくなったら、下の array に欄の名前を足してください。
		   例：array( '_ymkrf_features', '_ymkrf_options' )
		   2026/09/23 「気をつけたいこと」を足しました。 */
		if ( $cat_now === 'cooktop'
			&& ! in_array( $key, array( '_ymkrf_notes' ), true ) ) continue;

		/* 換気扇・レンジフードなど（パック商品・給湯器・エコキュート・IH・内装以外）は、
		   カラーバリエーションを出さず、標準仕様は「写真」のほうだけ（2026/12/09 ユーザー「カラーバリエーション不要、標準仕様を写真にして」）。
		   ※すでに中身が入っている商品では、消えないように出します */
		$ymkrf_simple = ! ymkrf_product_is_pack_cat( $cat_now ) && ! in_array( $cat_now, ymkrf_pack_cats(), true )
			&& ! in_array( $cat_now, array( 'boiler', 'ecocute', 'cooktop', '' ), true );
		/* レンジフード（換気扇・レンジフード）は、標準仕様・おすすめオプションも出さない
		   （2026/12/09 ユーザー「商品仕様、おすすめオプション、メーカーのカタログを削除して　レンジフードのページね」。
		    「商品仕様」＝標準仕様の箱と受けとった。メーカーのカタログは下の remove_meta_box） */
		/* 2026/12/09 ユーザー「オススメポイント削除」→ おすすめポイント（_ymkrf_features）もレンジフードでは出さない */
		if ( $cat_now === 'ventilation' && in_array( $key, array( '_ymkrf_specs', '_ymkrf_options', '_ymkrf_features' ), true )
			&& ! ymkrf_product_meta_filled( get_post_meta( get_the_ID(), $key, true ) ) ) continue;
		/* エコキュート・給湯器は、商品ページで使っていない箱（カラーバリエーション・おすすめポイント・おすすめオプション・特徴カード）を出さない。
		   標準仕様（写真・文字だけの一覧）の2つは、そのまま出す。すでに中身が入っている商品では、消えないように出します
		   （2026/12/18 ユーザー「エコキュートの登録ぺージおかしくない？」→「そう」「標準仕様はそのままにしておいて」） */
		if ( in_array( $cat_now, array( 'ecocute', 'boiler' ), true )
			&& ( ! empty( $r['color'] ) || ! empty( $r['incolor'] ) || in_array( $key, array( '_ymkrf_features', '_ymkrf_options', '_ymkrf_notes' ), true ) )
			&& ! ymkrf_product_meta_filled( get_post_meta( get_the_ID(), $key, true ) ) ) continue;
		/* エコキュートは「標準仕様（写真つき）」も出さない。14機種とも空で、商品ページは「標準仕様（文字だけの一覧）」を使っているため
		   （2026/12/18 ユーザー「上にある標準仕様、他のエコキュート商品に入っていない様であれば削除して」）。中身がある商品では出します */
		if ( $cat_now === 'ecocute' && $key === '_ymkrf_specs'
			&& ! ymkrf_product_meta_filled( get_post_meta( get_the_ID(), $key, true ) ) ) continue;
		/* 外まわり・その他の商品は、標準仕様・おすすめポイント・おすすめオプション・特徴カードを出さない（2026/12/24）。中身がある商品では出します */
		if ( in_array( $cat_now, ymkrf_simple_item_cats(), true )
			&& in_array( $key, array( '_ymkrf_specs', '_ymkrf_features', '_ymkrf_options', '_ymkrf_notes' ), true )
			&& ! ymkrf_product_meta_filled( get_post_meta( get_the_ID(), $key, true ) ) ) continue;
		if ( $ymkrf_simple && ( ! empty( $r['color'] ) || ! empty( $r['incolor'] ) || $key === '_ymkrf_speclist' ) ) {
			if ( ! ymkrf_product_meta_filled( get_post_meta( get_the_ID(), $key, true ) ) ) continue;
		}

		/* 色見本の枠は、ぜんぶまとめて1つの箱に入れます
		   （2026/09/18 ユーザー指示「自由に増やしたり消したりできるように」）。
		   下の「カラー（色見本）」の箱で作ります。 */
		if ( ! empty( $r['color'] ) || ! empty( $r['incolor'] ) ) { $ymkrf_has_color = true; continue; }

		$box_ttl = $r['label'];
		/* レンジフードでは「特徴カード」を「特徴」に（2026/12/09 ユーザー「特徴カードを特徴に変更し、3つだけにして」） */
		if ( $cat_now === 'ventilation' && $key === '_ymkrf_notes' ) $box_ttl = '⑤ 特徴（写真つき・3つまで）';
		/* 内装・改装では「工事の中身」として使います（2026/11/03） */
		if ( in_array( $cat_now, ymkrf_pack_cats(), true ) && $key === '_ymkrf_speclist' ) $box_ttl = '工事の中身';

		/* 写真のおすすめの大きさは、見出しのよこに小さく出します
		   （2026/09/18 ユーザー指示「オススメポイントの横に小さく入れて」） */
		if ( ! empty( $r['size'] ) ) {
			$box_ttl .= ' <span class="ymkrf-boxsize" style="font-weight:400;font-size:12px;color:#787c82">'
			          . esc_html( $r['size'] ) . '</span>';
		}

		/* オプションは、登録ページのいちばん下に置きます
		   （2026/10/13 ユーザー指示「登録ぺージですが、オプションを入力する箇所は一番下にして」）。
		   advanced の箱は normal の箱より後ろに出ます。 */
		/* 2026/10/14 から、商品ページと同じ順番（おすすめポイントの次）に並べます */
		$ymkrf_ctx = 'normal';

		add_meta_box(
			'ymkrf_box' . $key, $box_ttl,
			function ( $post ) use ( $key ) { ymkrf_product_box_repeater( $post, $key ); },
			'ymkrf_product', $ymkrf_ctx, 'default'
		);
	}

	/* 色見本の枠は、この1つの箱の中で、自由に足したり消したりします */
	if ( $ymkrf_has_color ) {
		add_meta_box(
			'ymkrf_product_colors',
			'カラーバリエーション',   /* 商品ページの見出しとそろえました（2026/10/16 ユーザー指示） */
			'ymkrf_product_box_colors', 'ymkrf_product', 'normal', 'default'
		);
	}
} );


/**
 * カラー（色見本）の箱。
 * （2026/09/18 ユーザー「自由に増やしたり消したりできないのね」）
 *
 * 扉カラー・天板カラー・シンクカラー＋予備の枠を、ぜんぶこの中に入れました。
 * ・「＋ カラーの枠を足す」で、その場で枠が増えます（保存前に増やせます）
 * ・枠の右上の「× この枠を消す」で、その場で消えます
 * ・枠の見出しは、枠の上の赤い欄にそのまま書きます
 *
 * ※ 保存さきは、これまでと同じ（_ymkrf_colors／_ymkrf_tops／_ymkrf_sinks／_ymkrf_c4…）です。
 *    画面に出ていない枠には、消す印（ymkrf_delbox）を付けて送っています。
 */
/**
 * カラー・取っ手の枠の「見出しの下の注意書き」の入力欄
 * （2026/10/14 ユーザー指示「扉カラ－（全10色 Class5シリーズ）の下に
 *   ※下記カラー以外選択の場合はオプションとなります。のようなテキストを入れられる箇所を作って」
 *   「カラー・取っ手の箇所全て」）
 *
 * 保存先は _ymkrf_note_<枠>（例：_ymkrf_note_colors）。ページの見出しのすぐ下に小さい字で出ます。
 * 扉カラーだけは、何も入れていない商品でも決まりの一文が出ていたので、その一文を最初から入れておきます。
 * 欄を空にして保存すると、その枠には何も出なくなります。
 */
function ymkrf_product_cnote_input( $post_id, $short ) {
	$v = (string) get_post_meta( $post_id, '_ymkrf_note_' . $short, true );
	if ( $v === 'none' ) {
		$v = '';
	} elseif ( $v === '' && $short === 'colors' ) {
		$v = ymkrf_product_cnote_default();
	}
	return sprintf(
		/* 「見出しの下の注意書き」は、欄の中のうすい字（プレースホルダー）で見せます
		   （2026/10/14 ユーザー指示「入力欄にプレイスホルダー的な感じでグレー文字でいれて」） */
		'<p class="ymkrf-cnote"><label>'
		. '<input type="text" name="ymkrf_cnote[%s]" value="%s" placeholder="見出しの下の注意書き（例：※下記カラー以外選択の場合はオプションとなります）"'
		. ' aria-label="見出しの下の注意書き"></label>'
		. '<span class="ymkrf-note" style="display:inline">ページの見出しのすぐ下に小さい字で出ます。いらなければ空のままでOK</span></p>',
		esc_attr( $short ), esc_attr( $v )
	);
}
/**
 * カラー・取っ手の「枠ごと非表示」
 * （2026/10/16 ユーザー指示「例えば、浴槽カラーごと非表示にもできるよう追加して」）
 * 保存先は _ymkrf_fhide_<枠>（例：_ymkrf_fhide_colors）。中身は残したまま、ページに出しません。
 */
function ymkrf_product_fhide_toggle( $post_id, $short ) {
	$on = ( get_post_meta( $post_id, '_ymkrf_fhide_' . $short, true ) === '1' );
	return sprintf(
		'<label class="ymkrf-fhide" title="チェックすると、この枠（見出しと色ぜんぶ）を、中身は残したまま商品ページに出しません">'
		. '<input type="hidden" name="ymkrf_fhide[%1$s]" value="0">'
		. '<input type="checkbox" name="ymkrf_fhide[%1$s]" value="1"%2$s> 非表示</label>',
		esc_attr( $short ), $on ? ' checked' : ''
	);
}

/**
 * カラーの枠の言葉を、分類に合わせます
 * （2026/10/21 ユーザー指摘「カラーバリエーション追加してみたけど、プレイスホルダーのテキストが入れの内容と合っていない」
 *   → トイレで「＋」を押すと「天板カラー」「ワークトップの色見本です」「例：シャインベージュ」などキッチンの言葉が出ていた）
 * キッチンは、これまでどおり（扉カラー・天板カラー・シンクカラー）。
 */
function ymkrf_color_words( $cat ) {
	$ex = array(
		'toilet'   => array( 'head' => '便座カラー', 'name' => 'ピュアホワイト', 'size' => '写真は 600×450px くらい（よこ4：たて3）' ),
		'bathroom' => array( 'head' => '浴槽カラー', 'name' => 'ホワイト',       'size' => '色見本は 600×400px くらい（よこ3：たて2）' ),
		'lavatory' => array( 'head' => 'ボウルカラー', 'name' => 'ホワイト',     'size' => '色見本は 600×400px くらい（よこ3：たて2）' ),
	);
	return isset( $ex[ $cat ] ) ? $ex[ $cat ]
		: array( 'head' => 'パネルカラー', 'name' => 'ホワイト', 'size' => '色見本は 600×400px くらい（よこ3：たて2）' );
}
/** 見出しを空のままにしたとき、ページに出る見出し（ymkrf_colorsets と同じ決まり） */
function ymkrf_color_fallback( $short, $cat ) {
	if ( $cat === 'kitchen' ) {
		$k = array( 'colors' => '扉カラー', 'tops' => '天板カラー', 'sinks' => 'シンクカラー' );
		return isset( $k[ $short ] ) ? $k[ $short ] : 'カラー';
	}
	if ( $short === 'colors' ) return $cat === 'toilet' ? '便器カラー' : '扉カラー';
	return 'カラー';
}

/**
 * カラーの枠ごとの「写真の大きさ」（ページで、パソコンのとき）
 * （2026/10/21 ユーザー指示「ここ、大きさをえらべるようにしてほしい
 *   大：先ほどの3つのトイレ位／中：いま修正してもらったサイズ／小：中より一回り小さいサイズ」）
 * 保存先は _ymkrf_csize_<枠>（lg／md／sm）。空なら「おまかせ」（これまでどおりの自動）。
 */
function ymkrf_csize_choices() {
	return array( '' => 'おまかせ', 'lg' => '大（よこ3つ）', 'md' => '中（よこ4つ）', 'sm' => '小（よこ5つ）' );
}
function ymkrf_product_csize_select( $post_id, $short ) {
	$now = (string) get_post_meta( $post_id, '_ymkrf_csize_' . $short, true );
	$out = '<label class="ymkrf-csize" title="商品ページ（パソコン）での写真の大きさ。スマホでは 大・中は よこ2つ、小は よこ3つ">'
	     . '<span>写真の大きさ</span><select name="ymkrf_csize[' . esc_attr( $short ) . ']">';
	foreach ( ymkrf_csize_choices() as $v => $l ) {
		$out .= '<option value="' . esc_attr( $v ) . '"' . selected( $now, $v, false ) . '>' . esc_html( $l ) . '</option>';
	}
	return $out . '</select></label>';
}

function ymkrf_product_cnote_default() {
	return '※下記カラー以外選択の場合はオプションとなります';
}

function ymkrf_product_box_colors( $post ) {

	$reps = ymkrf_product_repeaters();
	echo '<div class="ymkrf-cwrap">';

	/* はじめから出しておく枠の数
	   （2026/09/18 ユーザー指示「デフォルトで天板カラー、シンクカラーはあって良い。
	     5つ目以降はこちらで＋したら出てくるようにして」） */
	$open_num = 4;
	$no       = 0;
	$after    = array();   /* 色見本のあとに出すもの（取っ手） */

	/* キッチンは、扉カラー・天板カラー・シンクカラーの3つだけをいつも出します（空でも出します）。
	   4つ目からの枠は、見出しか中身が入っているときだけ出します。足すときは「＋」で
	   （2026/10/14 ユーザー指示「取っ手の前にあるカテゴリが空白…空白であれば削除」
	     「キッチンに関しては、基本不要です。追加があれば手動で追加します」
	     「シンクカラーは残しておいて 空白でも」） */
	$is_kitchen = has_term( 'kitchen', 'ymkrf_product_cat', $post )
		|| ( isset( $_GET['ymkrf_product_cat'] ) && sanitize_title( wp_unslash( $_GET['ymkrf_product_cat'] ) ) === 'kitchen' );
	if ( $is_kitchen ) $open_num = 3;

	/* トイレは、中身か見出しが入っている枠だけを出します（取っ手もふくめて）。
	   どれも空のときだけ、空の枠を1つ残します。足すときは「＋」で
	   （2026/10/21 ユーザー指示「トイレの登録ぺージですが、天板カラー、シンクカラー、パネルカラー、
	     取っ手などの空欄はデフォルトでださなくてOK。必要であれば自分で追加しますので
	     1つだけからのものを残しておいて」） */
	$cat_now2  = function_exists( 'ymkrf_product_current_cat' ) ? ymkrf_product_current_cat( $post->ID ) : '';
	if ( $is_kitchen ) $cat_now2 = 'kitchen';
	$cw        = ymkrf_color_words( $cat_now2 );
	$is_toilet = $cat_now2 === 'toilet' || has_term( 'toilet', 'ymkrf_product_cat', $post )
		|| ( isset( $_GET['ymkrf_product_cat'] ) && sanitize_title( wp_unslash( $_GET['ymkrf_product_cat'] ) ) === 'toilet' );
	$filled = function ( $key ) use ( $post ) {
		$short = substr( $key, 7 );
		if ( trim( (string) get_post_meta( $post->ID, '_ymkrf_lbl_' . $short, true ) ) !== '' ) return true;
		$rows = get_post_meta( $post->ID, $key, true );
		return is_array( $rows ) && ymkrf_product_meta_filled( $rows );
	};
	$toilet_any = false;
	if ( $is_toilet ) {
		foreach ( $reps as $k => $df ) {
			if ( ( ! empty( $df['color'] ) || ! empty( $df['incolor'] ) ) && $filled( $k ) ) { $toilet_any = true; break; }
		}
	}
	$toilet_spare = false;   /* 空の枠を1つ出したかどうか */

	foreach ( $reps as $key => $def ) {

		if ( empty( $def['color'] ) && empty( $def['incolor'] ) ) continue;
		if ( ! empty( $def['color'] ) ) $no++;

		$short = substr( $key, 7 );                       /* _ymkrf_c4 → c4 */
		$rows  = get_post_meta( $post->ID, $key, true );
		$rows  = is_array( $rows ) ? $rows : array();
		$lbl   = ! empty( $def['color'] )
			? (string) get_post_meta( $post->ID, '_ymkrf_lbl_' . $short, true ) : '';

		/* 取っ手は、いつも出します（消したり足したりはしません）。
		   場所は「＋ カラーの枠を足す」より下なので、あとでまとめて出します */
		if ( ! empty( $def['incolor'] ) ) { $after[ $key ] = $def; continue; }

		/* はじめの4つはいつも出します。5つ目からは、
		   中身か見出しが入っているものだけ出します（あとは「＋」で出てきます） */
		$open = ( $no <= $open_num || $rows || $lbl !== '' );
		if ( $is_toilet ) {
			$open = $filled( $key );
			if ( ! $open && ! $toilet_any && ! $toilet_spare ) { $open = true; $toilet_spare = true; }
		}

		printf(
			'<div class="ymkrf-cframe%s" data-key="%s"%s>',
			$open ? '' : ' is-off',
			esc_attr( $key ),
			$open ? '' : ' style="display:none"'
		);

		/* 出していない枠には「消す」印を付けておきます */
		printf(
			'<input type="hidden" class="ymkrf-cframe__del" name="ymkrf_delbox[%s]" value="%s">',
			esc_attr( $key ), $open ? '0' : '1'
		);

		echo '<div class="ymkrf-cframe__head">';
		/* キッチン以外は、分類に合った言葉にします（2026/10/21） */
		if ( $cat_now2 === 'kitchen' ) {
			$ph   = ! empty( $def['spare'] ) ? '見出しを入れてください（例：パネルカラー）' : $def['label'];
			$size = '色見本は 600×400px くらい（よこ3：たて2）';
		} else {
			$ph   = '見出しを入れてください（例：' . $cw['head'] . '）';
			$size = $cw['size'];
		}
		printf(
			'<span class="ymkrf-hlbl"><input type="text" name="ymkrf_lbl[%s]" value="%s" placeholder="%s"></span>',
			esc_attr( $short ), esc_attr( $lbl ), esc_attr( $ph )
		);
		/* キッチン以外は「空のままなら…」を出しません（2026/10/21 ユーザー指示
		   「。切りとらずに全体が出ます。空のままなら「便器カラー」と出ます のテキスト削除」） */
		echo '<span class="ymkrf-note" style="display:inline">'
		   . esc_html( $size )
		   . ( $cat_now2 === 'kitchen'
		       ? '。空のままなら「' . esc_html( ymkrf_color_fallback( $short, $cat_now2 ) ) . '」と出ます' : '' )
		   . '</span>';
		echo ymkrf_product_csize_select( $post->ID, $short );   /* 写真の大きさ（2026/10/21） */
		echo ymkrf_product_fhide_toggle( $post->ID, $short );   /* 枠ごと非表示（2026/10/16） */
		echo '<button type="button" class="ymkrf-cframe__x" title="この枠を消す（中身も消えます）">×</button>';
		echo '</div>';
		echo ymkrf_product_cnote_input( $post->ID, $short );   /* 見出しの下の注意書き（2026/10/14） */

		ymkrf_product_box_repeater( $post, $key );

		echo '</div>';
	}

	/* 取っ手（2026/09/18 ユーザー指示「カラーの中にハンドル取手も入れて」） */
	foreach ( $after as $key => $def ) {
		/* トイレで取っ手が空なら、はじめは出しません（「＋」で出てきます。2026/10/21） */
		$open = ! $is_toilet || $filled( $key );
		printf(
			'<div class="ymkrf-cframe%s" data-key="%s"%s>',
			$open ? '' : ' is-off', esc_attr( $key ), $open ? '' : ' style="display:none"'
		);
		printf(
			'<input type="hidden" class="ymkrf-cframe__del" name="ymkrf_delbox[%s]" value="%s">',
			esc_attr( $key ), $open ? '0' : '1'
		);
		echo '<div class="ymkrf-cframe__head">';
		/* 見出しは書きかえられます。空のままなら「取っ手」と出ます
		   （2026/10/14 ユーザー指示「キッチンの取ってだけ、タイトルが変更できないので、
		     一応変更できる仕様にしてほしい」） */
		$short = substr( $key, 7 );                       /* _ymkrf_handles → handles */
		printf(
			'<span class="ymkrf-hlbl"><input type="text" name="ymkrf_lbl[%s]" value="%s" placeholder="%s"></span>',
			esc_attr( $short ),
			esc_attr( (string) get_post_meta( $post->ID, '_ymkrf_lbl_' . $short, true ) ),
			esc_attr( $def['label'] )
		);
		if ( ! empty( $def['size'] ) ) {
			echo '<span class="ymkrf-note" style="display:inline">' . esc_html( $def['size'] ) . '。'
			   . '空のままなら「' . esc_html( $def['label'] ) . '」と出ます</span>';
		}
		echo ymkrf_product_fhide_toggle( $post->ID, $short );   /* 枠ごと非表示（2026/10/16） */
		echo '<button type="button" class="ymkrf-cframe__x" title="この枠を消す（中身も消えます）">×</button>';
		echo '</div>';
		echo ymkrf_product_cnote_input( $post->ID, $short );   /* 見出しの下の注意書き（2026/10/14） */
		ymkrf_product_box_repeater( $post, $key );
		echo '</div>';
	}

	/* 枠を足すボタン。いちばん下に、「＋」だけで置きます
	   （2026/09/18 ユーザー指示「取手の下に（というか一番下に）」「＋だけでわかる」） */
	echo '<button type="button" class="ymkrf-cadd" title="カラーの枠を1つ足す">＋</button>';

	echo '</div>';
}

/* ============================================================
   3-b. 分類ごとに、入力する欄をしぼります
        （2026/09/01 ユーザー指示。「すべての商品で入力欄が同じだと登録しにくい」）

        キッチンには「扉カラー」「天板カラー」「取っ手」がありますが、
        給湯器には要りません。逆に給湯器には「標準仕様（文字だけの一覧）」を使います。
        そこで、その分類で実際に使われている欄だけを出すようにしました。

        ★どの欄を使うかは、手で決めるのではなく、
          その分類にすでに登録されている商品から自動で調べています。
          あとから商品を足しても、勝手についてきます。

        ★安全のために、次の場合は隠しません。
          ・いま開いている商品に、すでに何か入っている欄
          ・まだ商品が1つも無い分類（どの欄を使うか分からないため）

        ★隠れた欄は、上の「使わない欄も表示する」で出せます。
          （表示・非表示だけの話で、入っているデータは消えません）
   ============================================================ */
/**
 * くり返し欄に「中身」が入っているか（空の行や、非表示などのチェックだけの行は数えません）
 * （2026/10/21 トイレの登録画面で、空の欄が出てしまっていたため。ユーザー「トイレは基本、文字だけの一覧です」）
 */
if ( ! function_exists( 'ymkrf_product_meta_filled' ) ) :
function ymkrf_product_meta_filled( $v ) {
	if ( ! is_array( $v ) ) return trim( (string) $v ) !== '';
	foreach ( $v as $k => $x ) {
		if ( in_array( (string) $k, array( 'hide', 'ghide', 'whole' ), true ) ) continue;
		if ( is_array( $x ) ) { if ( ymkrf_product_meta_filled( $x ) ) return true; continue; }
		if ( is_scalar( $x ) && trim( (string) $x ) !== '' && (string) $x !== '0' ) return true;
	}
	return false;
}
endif;

if ( ! function_exists( 'ymkrf_product_usedmap' ) ) :
function ymkrf_product_usedmap() {

	$keys = array_keys( ymkrf_product_repeaters() );
	$map  = array();

	$terms = get_terms( array(
		'taxonomy'   => 'ymkrf_product_cat',
		'hide_empty' => false,
	) );
	if ( is_wp_error( $terms ) || ! $terms ) return $map;

	foreach ( $terms as $t ) {

		$ids = get_posts( array(
			'post_type'      => 'ymkrf_product',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'tax_query'      => array( array(
				'taxonomy' => 'ymkrf_product_cat',
				'field'    => 'term_id',
				'terms'    => $t->term_id,
			) ),
		) );

		/* まだ商品が無い分類は、ぜんぶ出します */
		if ( ! $ids ) { $map[ (string) $t->term_id ] = null; continue; }

		$use = array();
		foreach ( $keys as $k ) {
			foreach ( $ids as $pid ) {
				$v = get_post_meta( $pid, $k, true );
				if ( ymkrf_product_meta_filled( $v ) ) { $use[] = $k; break; }
			}
		}
		$map[ (string) $t->term_id ] = $use;
	}
	return $map;
}
endif;

add_action( 'admin_footer', function () {

	$s = get_current_screen();
	if ( ! $s || $s->post_type !== 'ymkrf_product' ) return;
	if ( ! in_array( $s->base, array( 'post' ), true ) ) return;

	$post_id = isset( $GLOBALS['post'] ) ? (int) $GLOBALS['post']->ID : 0;

	/* いま開いている商品に、すでに何か入っている欄 */
	$has = array();
	foreach ( array_keys( ymkrf_product_repeaters() ) as $k ) {
		$v = $post_id ? get_post_meta( $post_id, $k, true ) : '';
		if ( ymkrf_product_meta_filled( $v ) ) $has[] = $k;
	}
	?>
	<script>
	(function () {
		var MAP  = <?php echo wp_json_encode( ymkrf_product_usedmap() ); ?>;
		var HAS  = <?php echo wp_json_encode( $has ); ?>;
		var KEYS = <?php echo wp_json_encode( array_keys( ymkrf_product_repeaters() ) ); ?>;

		var list = document.getElementById('ymkrf_product_catchecklist');
		if (!list) return;

		/* 「使わない欄も表示する」のスイッチ */
		var first = document.getElementById('ymkrf_box' + KEYS[0]);
		if (!first) return;

		var bar = document.createElement('div');
		bar.className = 'postbox';
		bar.style.cssText = 'padding:11px 14px;background:#f6f7f7;border-color:#dcdcde';
		bar.innerHTML = '<label style="font-weight:600;cursor:pointer">'
		  + '<input type="checkbox" id="ymkrf-showall"> 使わない欄も表示する</label>'
		  + '<span id="ymkrf-hidnum" style="margin-left:12px;color:#787c82;font-size:12px"></span>';
		first.parentNode.insertBefore(bar, first);

		var showall = document.getElementById('ymkrf-showall');
		var numTxt  = document.getElementById('ymkrf-hidnum');
		try { showall.checked = (localStorage.getItem('ymkrfShowAllBoxes') === '1'); } catch (e) {}

		function apply() {
			var checked = [].slice.call(list.querySelectorAll('input[type=checkbox]:checked'));

			/* えらばれている分類の「使う欄」をぜんぶ足します。
			   ひとつでも「ぜんぶ出す」分類があれば、しぼりません。 */
			var use = null;
			if (checked.length) {
				use = [];
				for (var i = 0; i < checked.length; i++) {
					var m = MAP[String(checked[i].value)];
					if (m === null || m === undefined) { use = null; break; }
					use = use.concat(m);
				}
			}

			var hidden = 0;
			KEYS.forEach(function (k) {
				var box = document.getElementById('ymkrf_box' + k);
				if (!box) return;
				var keep = showall.checked
				        || use === null
				        || use.indexOf(k) > -1
				        || HAS.indexOf(k) > -1;
				box.style.display = keep ? '' : 'none';
				if (!keep) hidden++;
			});
			numTxt.textContent = hidden ? ('この分類で使わない ' + hidden + ' 項目を隠しています') : '';
		}

		list.addEventListener('change', apply);
		showall.addEventListener('change', function () {
			try { localStorage.setItem('ymkrfShowAllBoxes', showall.checked ? '1' : '0'); } catch (e) {}
			apply();
		});
		apply();
	})();
	</script>
	<?php
} );

/** 写真を選ぶ機能のために、WordPressのメディア画面と並べ替え機能を読み込む */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	global $post_type;
	if ( $post_type === 'ymkrf_product' && in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		wp_enqueue_media();
		wp_enqueue_script( 'jquery-ui-sortable' );
	}
} );

function ymkrf_product_box_basic( $post ) {
	wp_nonce_field( 'ymkrf_product_save', 'ymkrf_product_nonce' );
	echo ymkrf_product_admin_assets();

	$cat = ymkrf_product_current_cat( $post->ID );

	/* 右の「商品カテゴリ」の箱は出しません
	   （2026/09/18 ユーザー指示「キッチンの商品カテゴリから入って登録しているので、
	     キッチンって分かっていると思います。だから右の商品カテゴリは不要です」）

	   ★消すのは見た目だけです。中身はそのまま残してあるので、
	     保存したときの分類は、これまでどおり付きます。 */
	$catname = '';
	if ( $cat !== '' ) {
		$t = get_term_by( 'slug', $cat, 'ymkrf_product_cat' );
		if ( $t && ! is_wp_error( $t ) ) $catname = $t->name;
	}
	echo '<style>#ymkrf_product_catdiv,#ymkrf_makerdiv{display:none !important}</style>';
	if ( $catname !== '' ) {
		echo '<p style="margin:0 0 12px;font-size:14px;font-weight:700">分類：'
		   . esc_html( $catname ) . '</p>';
	}

	echo '<table class="ymkrf-tbl">';
	foreach ( ymkrf_product_fields_for( $cat ) as $key => $f ) {

		/* 単位の欄は、ひとつ上の「給湯能力」といっしょに出しています */
		if ( $f[1] === 'unit' ) continue;

		/* レンジフードは、まとまりごとに見出しの行を出し、商品写真をいちばん上に（2026/12/09 ユーザー指示） */
		if ( $cat === 'ventilation' ) {
			$ymkrf_sec = array( '_ymkrf_caution' => '① 商品写真', '_ymkrf_makerpick' => '② 商品のこと',
			                    '_ymkrf_item' => '③ 価格・工期', '_ymkrf_pts' => '④ ページに出る言葉' );
			if ( isset( $ymkrf_sec[ $key ] ) ) {
				echo '<tr class="ymkrf-sec"><th colspan="2">' . esc_html( $ymkrf_sec[ $key ] ) . '</th></tr>';
			}
			if ( $key === '_ymkrf_caution' ) echo ymkrf_product_mainimg_row( $post ); /* phpcs:ignore */
		}

		$val  = (string) get_post_meta( $post->ID, $key, true );
		$note = ! empty( $f[3] ) ? '<span class="ymkrf-note">' . esc_html( $f[3] ) . '</span>' : '';

		echo '<tr><th><label for="' . esc_attr( $key ) . '">' . esc_html( $f[0] ) . '</label></th><td>';

		if ( $f[1] === 'select' ) {

			/* えらぶ欄。いま入っている言葉が一覧に無いときは、消えないように足します */
			$opts = isset( $f[4] ) ? (array) $f[4] : array();
			if ( $val !== '' && ! in_array( $val, $opts, true ) ) $opts[] = $val;

			echo '<select id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '">';
			foreach ( $opts as $o ) {
				printf(
					'<option value="%s"%s>%s</option>',
					esc_attr( $o ),
					selected( $val, $o, false ),
					$o === '' ? '（えらんでください）' : esc_html( $o )
				);
			}
			echo '</select>';

		} elseif ( $f[1] === 'numunit' ) {

			/* 数字＋単位。単位は「<キー>_unit」に入ります */
			$ukey = $key . '_unit';
			$uval = (string) get_post_meta( $post->ID, $ukey, true );
			$uopt = isset( $f[4] ) ? (array) $f[4] : array();
			if ( $uval === '' && $uopt ) $uval = $uopt[0];

			printf(
				'<input type="number" step="any" id="%1$s" name="%1$s" value="%2$s" placeholder="%3$s" style="width:110px">',
				esc_attr( $key ), esc_attr( $val ), esc_attr( $f[2] )
			);
			echo ' <select name="' . esc_attr( $ukey ) . '" style="width:auto">';
			foreach ( $uopt as $o ) {
				printf( '<option value="%s"%s>%s</option>',
					esc_attr( $o ), selected( $uval, $o, false ), esc_html( $o ) );
			}
			echo '</select>';

		} elseif ( $f[1] === 'short' ) {

			/* 数文字しか入れない欄。長い枠だと、かえって分かりにくくなります */
			printf(
				'<input type="text" id="%1$s" name="%1$s" value="%2$s" placeholder="%3$s" style="width:140px">',
				esc_attr( $key ), esc_attr( $val ), esc_attr( $f[2] )
			);

		} elseif ( $f[1] === 'area' ) {

			printf(
				'<textarea id="%1$s" name="%1$s" rows="3" placeholder="%3$s"'
				. ' style="width:100%%;max-width:760px;resize:vertical">%2$s</textarea>',
				esc_attr( $key ), esc_textarea( $val ), esc_attr( $f[2] )
			);

		} elseif ( $f[1] === 'pt1' ) {

			/* 特徴を1つだけ入れる欄（2026/09/22 ユーザー指示「特徴1つで」）。
			   保存さきは特徴1と同じ _ymkrf_pt1 です。 */
			printf(
				'<input type="text" id="%1$s" name="%1$s" value="%2$s" placeholder="%3$s"'
				. ' style="width:100%%;max-width:420px">',
				'_ymkrf_pt1',
				esc_attr( (string) get_post_meta( $post->ID, '_ymkrf_pt1', true ) ),
				esc_attr( $f[2] !== '' ? $f[2] : '例：水無し両面焼き' )
			);

		} elseif ( $f[1] === 'pt3' ) {

			/* 特徴を3つ、横にならべます */
			echo '<span style="display:flex;gap:8px;flex-wrap:wrap;max-width:760px">';
			foreach ( array( '_ymkrf_pt1', '_ymkrf_pt2', '_ymkrf_pt3' ) as $n => $pk ) {
				printf(
					'<input type="text" id="%1$s" name="%1$s" value="%2$s" placeholder="%3$s"'
					. ' style="flex:1 1 180px;min-width:0;width:auto">',
					esc_attr( $pk ),
					esc_attr( (string) get_post_meta( $post->ID, $pk, true ) ),
					esc_attr( $cat === 'cooktop'
						? array( '例：水無し両面焼き', '例：60cm', '例：3口' )[ $n ]
						: array( '例：お手頃価格', '例：収納抜群', '例：おそうじ楽々' )[ $n ] )
				);
			}
			echo '</span>';

		} elseif ( $f[1] === 'maker' ) {

			/* メーカーをえらぶ欄。右の「メーカー」の箱は出しません */
			$now_mk = 0;
			$mks = wp_get_object_terms( $post->ID, 'ymkrf_maker', array( 'fields' => 'ids' ) );
			if ( $mks && ! is_wp_error( $mks ) ) $now_mk = (int) $mks[0];

			$all_mk = get_terms( array( 'taxonomy' => 'ymkrf_maker', 'hide_empty' => false ) );
			if ( is_wp_error( $all_mk ) ) $all_mk = array();

			/* その分類でよく使うメーカーを、上にまとめます */
			/* どのメーカーを出すかは「商品 ＞ メーカーの設定」で決めます。
			   決めていないときは、その分類の商品から自動で調べます。 */
			$used = function_exists( 'ymkrf_maker_choices' ) ? ymkrf_maker_choices( $cat ) : array();

			/* その分類で使われているメーカーだけを出します
			   （2026/09/18 ユーザー指示「メーカー選択はキッチンであるもののみを表示」）
			   まだ1件も商品が無い分類のときは、どれを使うか分からないので、ぜんぶ出します。
			   いま選ばれているメーカーは、一覧から外れないようにしています。 */
			$show = $all_mk;
			if ( $used ) {
				$used = array_map( 'intval', $used );
				if ( $now_mk && ! in_array( $now_mk, $used, true ) ) $used[] = $now_mk;
				$show = array();
				foreach ( $all_mk as $t ) {
					if ( in_array( (int) $t->term_id, $used, true ) ) $show[] = $t;
				}
			}

			echo '<select id="ymkrf_makerpick" name="ymkrf_makerpick" style="max-width:420px">';
			echo '<option value="">（えらんでください）</option>';
			foreach ( $show as $t ) {
				printf( '<option value="%d"%s>%s</option>',
					(int) $t->term_id, selected( $now_mk, $t->term_id, false ), esc_html( $t->name ) );
			}
			echo '</select>';
			if ( function_exists( 'ymkrf_maker_admin_url' ) ) {
				echo ' <a href="' . esc_url( ymkrf_maker_admin_url( $cat ) ) . '" target="_blank" rel="noopener"'
				   . ' style="margin-left:8px;font-size:12px">メーカーを追加する</a>';
			}

		} elseif ( $f[1] === 'days' ) {

			/* 数字でも「半日」でも受けます。
			   保存するときに、数字なら _ymkrf_days、言葉なら _ymkrf_daystext に振り分けます */
			$dtext = (string) get_post_meta( $post->ID, '_ymkrf_daystext', true );
			printf(
				'<input type="text" id="%1$s" name="%1$s" value="%2$s" placeholder="%3$s" style="width:140px">',
				esc_attr( $key ),
				esc_attr( $dtext !== '' ? $dtext : $val ),
				esc_attr( $f[2] )
			);

		} elseif ( $f[1] === 'yen' ) {

			/* 金額。打ちながら3けたごとに「,」が入ります
			   （2026/09/18 ユーザー指示「価格はカンマが自動でつくようにして」） */
			printf(
				'<input type="text" inputmode="numeric" class="ymkrf-yen" id="%1$s" name="%1$s"'
				. ' value="%2$s" placeholder="%3$s" style="max-width:220px"> <span>円（税込）</span>',
				esc_attr( $key ),
				esc_attr( $val !== '' ? number_format( (int) $val ) : '' ),
				esc_attr( $f[2] )
			);

		} else {

			printf(
				'<input type="%1$s" id="%2$s" name="%2$s" value="%3$s" placeholder="%4$s">',
				esc_attr( $f[1] ), esc_attr( $key ), esc_attr( $val ), esc_attr( $f[2] )
			);
		}

		echo $note . '</td></tr>'; /* phpcs:ignore */

		/* 「写真の注意書き」のすぐ下に、管理者メモ（お客様には見えません。2026/10/22） */
		if ( $key === '_ymkrf_caution' && $cat !== 'ventilation' && function_exists( 'ymkrf_product_memo_admin_row' ) ) {   /* レンジフードはメモをいちばん下に */
			echo ymkrf_product_memo_admin_row( $post ); /* phpcs:ignore */
			$ymkrf_memo_done = true;
		}
	}
	/* 注意書きの欄が無い分類では、表のいちばん下に */
	if ( empty( $ymkrf_memo_done ) && function_exists( 'ymkrf_product_memo_admin_row' ) ) {
		echo ymkrf_product_memo_admin_row( $post ); /* phpcs:ignore */
	}
	echo '</table>';

	$total = (int) get_post_meta( $post->ID, '_ymkrf_work', true ) + (int) get_post_meta( $post->ID, '_ymkrf_item', true );
	/* 「総額」は、標準工事費＋商品代に分けるパック商品だけ（ほかは価格の欄1つなので出さない。2026/12/09） */
	if ( ymkrf_product_is_pack_cat( $cat ) ) {
	printf(
		'<p class="ymkrf-total">総額　<b id="ymkrf-total">%s</b> 円（税込）
		 <span class="ymkrf-note">標準工事費 ＋ 商品代 の合計です。入力の必要はありません。</span></p>',
		number_format( $total )
	);
	} elseif ( $cat === 'ecocute' ) {
		/* エコキュート：設置費用が空なら、決まりの金額を入れておきます（2026/12/18） */
		$ymkrf_fee = ymkrf_eco_setup_fee();
		if ( get_post_meta( $post->ID, '_ymkrf_work', true ) === '' && (int) get_post_meta( $post->ID, '_ymkrf_item', true ) ) $total += $ymkrf_fee;
		printf(
			'<p class="ymkrf-total">合計（工事費込み）　<b id="ymkrf-total">%s</b> 円（税込）
			 <span class="ymkrf-note">本体価格（材のみ）＋ 設置費用 の合計です。入力の必要はありません。ページと一覧にはこの金額が大きく出ます。</span></p>
			 <script>(function(){var w=document.getElementById("_ymkrf_work");if(w&&String(w.value).trim()===""){w.value="%s";}})();</script>',
			number_format( $total ), esc_js( number_format( $ymkrf_fee ) )
		);
	}
	?>
	<script>
	(function(){
	  function num(el){ return el ? (parseInt(String(el.value).replace(/[^0-9]/g,''),10) || 0) : 0; }
	  function comma(n){ return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, ','); }

	  /* 金額の欄は、打ちながら3けたごとに「,」を入れます。
	     ★前は、ページを開いた時点で上にある欄にしか効いておらず、
	       下の「おすすめオプション」の追加金額や、あとから「＋」で足した欄では
	       「,」が付きませんでした（2026/10/16 ユーザー「価格のみ、千円単位に,を自動で入力中も点けてほしい」）。
	       いまは画面全体で見張っているので、どこの金額欄でも、あとから足した欄でも付きます。
	     ・全角の数字で打っても半角になおします
	     ・途中の数字を直しても、カーソルが末尾に飛ばないようにしています */
	  document.addEventListener('input', function(e){
	    var el = e.target;
	    if (!el || !el.classList || !el.classList.contains('ymkrf-yen')) return;
	    if (e.isComposing) return;                     /* 日本語入力の変換中は待ちます */
	    ymkrfYen(el);
	  });
	  /* 日本語入力（全角）で打ったときは、確定したところで付けます */
	  document.addEventListener('compositionend', function(e){
	    var el = e.target;
	    if (el && el.classList && el.classList.contains('ymkrf-yen')) ymkrfYen(el);
	  });
	  function ymkrfYen(el){
	    var raw   = String(el.value).replace(/[０-９]/g, function(c){ return String.fromCharCode(c.charCodeAt(0) - 0xFEE0); });
	    var pos   = (typeof el.selectionStart === 'number') ? el.selectionStart : raw.length;
	    /* カーソルより左にある数字の数を数えておきます */
	    var left  = raw.slice(0, pos).replace(/[^0-9]/g,'').length;
	    var n     = raw.replace(/[^0-9]/g,'').replace(/^0+(?=\d)/, '');
	    /* オプションの追加金額だけは、頭のマイナス（値引き）を残します（2026/10/27） */
	    var neg   = el.classList.contains('ymkrf-yen--signed') && /^\s*[-−－‐ー]/.test(raw);
	    var out   = (neg ? '-' : '') + (n ? comma(n) : '');
	    el.value  = out;
	    /* 数字の数が同じところにカーソルを戻します */
	    var p = neg ? 1 : 0, cnt = 0;
	    while (p < out.length && cnt < left) { if (/[0-9]/.test(out.charAt(p))) cnt++; p++; }
	    try { el.setSelectionRange(p, p); } catch (err) {}
	    calc();
	  }

	  var w = document.getElementById('_ymkrf_work'),
	      i = document.getElementById('_ymkrf_item'),
	      t = document.getElementById('ymkrf-total');
	  function calc(){ if (t) t.textContent = comma(num(w) + num(i)); }
	  calc();
	})();
	</script>
	<p class="ymkrf-note" style="margin-top:14px">
	  ※ 展示店舗は、画面右側の欄からチェックを入れてください。<br>
	  ※ 商品写真（いちばん大きく出るもの）は、右側の「アイキャッチ画像」に設定してください。<br>
	  ※ 「グレードUP／グレードを戻す」と「施工事例」は自動で出ます。入力は不要です。
	</p>
	<?php
}

/** 何行でも増やせる欄の画面 */
function ymkrf_product_box_repeater( $post, $key ) {
	$reps = ymkrf_product_repeaters();
	$def  = $reps[ $key ];
	/* カラーの枠は、キッチン以外では、キッチンの言葉（ワークトップ・シャインベージュ…）を出しません（2026/10/21） */
	if ( ! empty( $def['color'] ) && function_exists( 'ymkrf_product_current_cat' ) ) {
		$ymkrf_c = ymkrf_product_current_cat( $post->ID );
		if ( $ymkrf_c !== 'kitchen' ) {
			$ymkrf_w = ymkrf_color_words( $ymkrf_c );
			$def['note'] = $ymkrf_c === 'toilet'
				? '便座・便器の写真と、色の名前を入れてください。'
				: '色見本の写真と、色の名前を入れてください。';
			if ( isset( $def['cols']['name'] ) ) $def['cols']['name'][2] = '例：' . $ymkrf_w['name'];
		}
	}
	/* 内装・改装の「工事の中身」（2026/11/03） */
	if ( $key === '_ymkrf_speclist' && function_exists( 'ymkrf_product_current_cat' )
	  && in_array( ymkrf_product_current_cat( $post->ID ), ymkrf_pack_cats(), true ) ) {
		$def['note'] = '「見出し」に 工事の中身 などを入れ、「中身」に1行ずつ書いてください。'
		             . '6帖・8帖など同じカードにまとまる商品は、どれか1つに入れれば出ます。';
		$def['cols']['ttl'][0]  = '見出し';
		$def['cols']['ttl'][2]  = '例：工事の中身';
		$def['cols']['body'][0] = '中身';
		$def['cols']['body'][2] = "例：\n既存壁紙はがし\n下地処理";
	}
	$rows = get_post_meta( $post->ID, $key, true );
	if ( ! is_array( $rows ) ) $rows = array();

	if ( $def['note'] ) echo '<p class="ymkrf-note">' . esc_html( $def['note'] ) . '</p>';

	/* 写真がいちばん上にあって、欄が少ないものは「カード」にして横にならべます
	   （2026/09/18 ユーザー指示「写真をもう少し大きく、クリックで写真を選ぶようにして。
	     写真を選ぶ のテキスト不要。その下に入力する欄をもってて。その塊を横並びにして」） */
	$kind  = isset( $def['kind'] ) ? $def['kind'] : '';

	/* おすすめポイントは、まとまり＋ポイントの形で出します */
	if ( $kind === 'point' ) { ymkrf_product_box_point( $post, $key, $def ); return; }
	$first = current( $def['cols'] );
	$card  = ( $kind === '' && isset( $first[1] ) && $first[1] === 'image' && count( $def['cols'] ) <= 3 );

	/* 'card' を書いてある欄は、欄の数にかかわらずカードにします。
	   数字を書くと、その列数でならべます（2026/09/23 ユーザー指示
	   「ダッシュボードで特徴カードを3列に2段並べて」） */
	$cols3 = 0;
	if ( $kind === '' && ! empty( $def['card'] ) ) {
		$card  = true;
		$cols3 = (int) $def['card'];
	}

	/* 枠の数を決めているとき（slots）は、空の枠を先に出しておきます。
	   空のままの枠は保存されないので、使わない枠はそのままで大丈夫です。 */
	$slots = isset( $def['slots'] ) ? (int) $def['slots'] : 0;
	/* レンジフードの「特徴」は3つだけ（2026/12/09） */
	if ( $key === '_ymkrf_notes' && function_exists( 'ymkrf_product_current_cat' ) && ymkrf_product_current_cat( $post->ID ) === 'ventilation' ) $slots = 3;

	$cls = 'ymkrf-rep';
	if ( $card )                                            $cls .= ' ymkrf-rep--card';
	if ( $cols3 > 1 )                                       $cls .= ' ymkrf-rep--card' . $cols3;
	if ( $kind === 'point' || $kind === 'option' )          $cls .= ' ymkrf-rep--point';
	if ( $key === '_ymkrf_speclist' )                       $cls .= ' ymkrf-rep--sl';

	echo '<div class="' . esc_attr( $cls ) . '" data-key="' . esc_attr( $key ) . '">';
	echo '<div class="ymkrf-rep__rows">';

	$list = $rows ? $rows : array();
	/* 空き枠（slots）は、まだ何も入っていない商品のときだけ出します。
	   1つでも入っている商品では、入っている分だけ出します（足すときは「＋ オプションを1つ足す」）。
	   （2026/10/21 ユーザー指摘「空のやつ消そうと思ったが削除できない」→ 消しても空き枠がもどってこないように） */
	if ( $slots && ymkrf_product_meta_filled( $rows ) ) $slots = 0;
	/* トイレのおすすめオプションは、空き枠1つだけ（2026/10/21 ユーザー指示
	   「オススメオプション、トイレだけ1つだけ空でおいておいて。あとの3つはデフォルトで不要」） */
	if ( $slots && $key === '_ymkrf_options' && function_exists( 'ymkrf_product_current_cat' )
	     && ymkrf_product_current_cat( $post->ID ) === 'toilet' ) $slots = 1;
	if ( $slots ) {
		for ( $ymkrf_i = count( $list ); $ymkrf_i < $slots; $ymkrf_i++ ) $list[ $ymkrf_i ] = array();
	}
	if ( ! $list ) $list = array( 0 => array() );
	foreach ( $list as $n => $row ) {
		if ( $kind === 'point' )       ymkrf_product_row_point( $key, $n, (array) $row );
		elseif ( $kind === 'option' )  ymkrf_product_row_option( $key, $n, (array) $row );
		else                           ymkrf_product_row_html( $key, $def['cols'], $n, $row, $card );
	}

	/* カードのときは、いちばん最後に「＋」の空き枠を置きます。
	   下の「＋ 行を追加」のボタンは出しません
	   （2026/09/18 ユーザー指示「＋行を追加 を削除して、追加する場合は
	     その最後の要素に空の枠を作って ＋ などの表示して」） */
	/* 枠の数を決めている欄（slots）では、「＋」は出しません。
	   増やしたいときは ymkrf_product_repeaters() の 'slots' を直してください。 */
	if ( $card && ! $slots ) {
		echo '<button type="button" class="ymkrf-rep__addcard" title="押すと1つ増やせます">＋</button>';
	}
	echo '</div>';

	if ( $kind === 'point' ) {
		echo '<p><button type="button" class="button button-primary ymkrf-rep__add">＋ ポイントを1つ足す</button></p>';
	} elseif ( $kind === 'option' ) {
		echo '<p><button type="button" class="button button-primary ymkrf-rep__add">＋ オプションを1つ足す</button></p>';
	} elseif ( $key === '_ymkrf_speclist' ) {
		echo '<p><button type="button" class="button button-primary ymkrf-rep__add">＋ 分類を1つ足す</button></p>';
	} elseif ( ! $card ) {
		echo '<p><button type="button" class="button ymkrf-rep__add">＋ 行を追加</button></p>';
	}
	echo '</div>';

	/* 「行を追加」で使うひな型 */
	echo '<script type="text/html" class="ymkrf-tpl-' . esc_attr( $key ) . '">';
	if ( $kind === 'point' )       ymkrf_product_row_point( $key, '__i__', array() );
	elseif ( $kind === 'option' )  ymkrf_product_row_option( $key, '__i__', array() );
	else                           ymkrf_product_row_html( $key, $def['cols'], '__i__', array(), $card );
	echo '</script>';
}


/**
 * おすすめオプションの1つぶん。
 * （2026/09/18 ユーザー「おすすめオプションも同様に見やすくして」）
 * 左に写真、右に品名・説明・追加金額・補足をならべます。
 */
function ymkrf_product_row_option( $key, $n, $row ) {

	$v = function ( $k ) use ( $row ) {
		return isset( $row[ $k ] ) ? (string) $row[ $k ] : '';
	};
	$name = function ( $k ) use ( $key, $n ) {
		return sprintf( '%s[%s][%s]', $key, $n, $k );
	};

	$img_val = $v( 'img' );
	$img_src = $img_val ? wp_get_attachment_image_url( (int) $img_val, 'medium' ) : '';
	$price   = $v( 'price' );
	?>
	<div class="ymkrf-row ymkrf-point ymkrf-opt">
		<?php echo ymkrf_product_row_move(); ?>
		<button type="button" class="button-link ymkrf-row__del" title="このオプションを消す">×</button>
		<?php echo ymkrf_product_hide_toggle( $key, $n, $row ); /* phpcs:ignore */ ?>

		<div class="ymkrf-point__body">
			<div class="ymkrf-point__pics ymkrf-opt__pics">
				<span class="ymkrf-img ymkrf-pic">
					<span class="ymkrf-img__prev ymkrf-img__pick" title="押すと写真をえらべます"><?php
						if ( $img_src ) echo '<img src="' . esc_url( $img_src ) . '" alt="">';
					?></span>
					<input type="hidden" name="<?php echo esc_attr( $name( 'img' ) ); ?>"
					       value="<?php echo esc_attr( $img_val ); ?>">
					<?php
					/* いまメディアに入っているALTを、うすい字で見せます
					   （2026/09/18 ユーザー指示「自動でメディアに入っているものを表示しといて」） */
					$now = $img_val ? (string) get_post_meta( (int) $img_val, '_wp_attachment_image_alt', true ) : '';
					$aph = trim( $now ) !== '' ? $now : 'alt';
					?>
					<textarea class="ymkrf-pic__alt" rows="1"
					          name="<?php echo esc_attr( $name( 'alt' ) ); ?>"
					          placeholder="<?php echo esc_attr( $aph ); ?>"
					          title="ページには出ません。目の見えない方の読み上げと、検索エンジンのための説明です。空のままなら、うすい字の言葉が使われます"><?php
						echo esc_textarea( $v( 'alt' ) ); ?></textarea>
				</span>
			</div>

			<div class="ymkrf-point__txt ymkrf-opt__txt">
				<label class="ymkrf-f"><span>品名</span>
					<input type="text" name="<?php echo esc_attr( $name( 'name' ) ); ?>"
					       value="<?php echo esc_attr( $v( 'name' ) ); ?>"
					       placeholder="例：W450mmプルオープン 食器洗い乾燥機"></label>
				<label class="ymkrf-f"><span>説明</span>
					<textarea name="<?php echo esc_attr( $name( 'text' ) ); ?>" rows="2"><?php
						echo esc_textarea( $v( 'text' ) ); ?></textarea></label>
				<label class="ymkrf-f"><span>追加金額</span>
					<span style="display:flex;align-items:center;gap:6px">
						<input type="text" class="ymkrf-yen ymkrf-yen--signed"
						       name="<?php echo esc_attr( $name( 'price' ) ); ?>"
						       value="<?php echo esc_attr( $price !== '' ? number_format( (int) $price ) : '' ); ?>"
						       placeholder="例：176,000" style="max-width:180px">
						<span style="font-size:12.5px">円（税込）</span>
						<span style="font-size:11.5px;color:#787878">値引きは頭に「-」（例：-5,500）</span>
					</span></label>
				<label class="ymkrf-f"><span>補足（小さい字。いらなければ空のまま）</span>
					<input type="text" name="<?php echo esc_attr( $name( 'note' ) ); ?>"
					       value="<?php echo esc_attr( $v( 'note' ) ); ?>" placeholder="例：※工事費込み"></label>
			</div>
		</div>
	</div>
	<?php
}


/**
 * おすすめポイント（まとまり＋その中のポイント）
 * （2026/09/18 ユーザー指示
 *   「フロントと同じ順番にしてほしい。ちょっと何がどれか分からない」
 *   「ポイントから下の塊を増やせるように」）
 *
 * ページでは、こういう形で出ています。
 *
 *   ［まとまり］ 小見出し：収納抜群！ ／ 見出し：「フロアストッカー」
 *     ├ Point 1  ポイント：大割のスライド収納／説明／注記／写真
 *     ├ Point 2  …
 *     └ Point 3  …
 *
 * 画面もこの形にそろえました。
 * 保存のしかたは前と同じ（1ポイント＝1行）なので、
 * すでに入れてある中身は、そのまま読めます。
 */
function ymkrf_product_box_point( $post, $key, $def ) {

	$rows = get_post_meta( $post->ID, $key, true );
	if ( ! is_array( $rows ) ) $rows = array();

	/* 行を「まとまり」にまとめます。
	   小見出し・見出しのどちらかが入っている行から、新しいまとまりが始まります。 */
	$groups = array();
	foreach ( $rows as $n => $row ) {
		$row  = (array) $row;
		$head = ( trim( (string) ( $row['gsub'] ?? '' ) ) !== ''
		       || trim( (string) ( $row['gttl'] ?? '' ) ) !== '' );
		if ( ! $groups || $head ) {
			$groups[] = array(
				'gsub'   => (string) ( $row['gsub'] ?? '' ),
				'gttl'   => (string) ( $row['gttl'] ?? '' ),
				'ghide'  => ! empty( $row['ghide'] ),
				'points' => array(),
			);
		}
		$groups[ count( $groups ) - 1 ]['points'][] = array( 'idx' => $n, 'row' => $row );
	}
	if ( ! $groups ) {
		$groups[] = array( 'gsub' => '', 'gttl' => '',
		                   'points' => array( array( 'idx' => 0, 'row' => array() ) ) );
	}

	echo '<div class="ymkrf-rep ymkrf-rep--point" data-key="' . esc_attr( $key ) . '">';
	echo '<div class="ymkrf-grps">';
	foreach ( $groups as $gi => $g ) ymkrf_product_group_html( $key, $g, $gi + 1 );
	echo '</div>';
	echo '<p><button type="button" class="button button-primary ymkrf-grp__add">'
	   . '＋ まとまりを足す</button></p>';
	echo '</div>';

	/* 足すときに使うひな型 */
	echo '<script type="text/html" class="ymkrf-tpl-grp">';
	ymkrf_product_group_html( $key, array( 'gsub' => '', 'gttl' => '',
		'points' => array( array( 'idx' => '__i__', 'row' => array() ) ) ), 1 );
	echo '</script>';

	echo '<script type="text/html" class="ymkrf-tpl-pt">';
	ymkrf_product_point_html( $key, '__i__', array(), 1, false );
	echo '</script>';
}


/** まとまり1つぶん */
function ymkrf_product_group_html( $key, $g, $gno = 1 ) {

	$first = $g['points'][0]['idx'];
	?>
	<div class="ymkrf-grp">
		<p class="ymkrf-grp__ttl">オススメ<span class="ymkrf-grp__num"><?php echo (int) $gno; ?></span></p>
		<?php /* まとまりごと隠す（2026/10/16 ユーザー指示「オススメポイントは、まとまりごとでも非表示する機能も追加して」）。
		         非表示のチェックは、どこも「×」のすぐ左にそろえます（2026/10/16 ユーザー指示） */ ?>
		<div class="ymkrf-grp__tools">
			<label class="ymkrf-ghide" title="チェックすると、このまとまり（見出しとポイントぜんぶ）を、中身は残したまま商品ページに出しません">
				<input type="checkbox" class="ymkrf-grp__ghide" value="1"
				       name="<?php echo esc_attr( sprintf( '%s[%s][ghide]', $key, $first ) ); ?>"
				       <?php checked( ! empty( $g['ghide'] ) ); ?>> 非表示</label>
			<button type="button" class="ymkrf-grp__del" title="このまとまりをぜんぶ消す（中身も消えます）">×</button>
		</div>

		<?php
		/* 商品ページの見た目（とんとこトン＋オレンジの帯）に近い形で入力します
		   （2026/10/16 ユーザー指示「おすすめポイント入力のところ、フロントに近い感じで入力したい。
		     画像を入れる箇所が小さいのかな？何か目視でイメージできるよう改善を」） */
		?>
		<div class="ymkrf-grp__head ymkrf-pv-flabel">
			<img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/img/character/char-anshin.webp' ); ?>" alt="" width="60">
			<div class="ymkrf-pv-flabel__txt">
				<input type="text" class="ymkrf-grp__gsub ymkrf-pv-gsub"
				       name="<?php echo esc_attr( sprintf( '%s[%s][gsub]', $key, $first ) ); ?>"
				       value="<?php echo esc_attr( $g['gsub'] ); ?>"
				       placeholder="小見出し（例：収納抜群！）" aria-label="小見出し">
				<input type="text" class="ymkrf-grp__gttl ymkrf-pv-gttl"
				       name="<?php echo esc_attr( sprintf( '%s[%s][gttl]', $key, $first ) ); ?>"
				       value="<?php echo esc_attr( $g['gttl'] ); ?>"
				       placeholder="見出し（例：「フロアストッカー」）" aria-label="見出し">
			</div>
		</div>

		<div class="ymkrf-grp__points">
			<?php foreach ( $g['points'] as $i => $pt )
				ymkrf_product_point_html( $key, $pt['idx'], $pt['row'], $i + 1, ( $i === 0 ) ); ?>
		</div>

		<p><button type="button" class="button ymkrf-pt__add">＋ ポイントを足す</button></p>
	</div>
	<?php
}


/** ポイント1つぶん */
function ymkrf_product_point_html( $key, $n, $row, $no = 1, $is_first = false ) {

	$v = function ( $k ) use ( $row ) {
		return isset( $row[ $k ] ) ? (string) $row[ $k ] : '';
	};
	$name = function ( $k ) use ( $key, $n ) {
		return sprintf( '%s[%s][%s]', $key, $n, $k );
	};

	/* いま入っている写真。前に「写真1・写真2」で入れたものも読みます */
	$pics = isset( $row['imgs'] ) && is_array( $row['imgs'] ) ? array_map( 'intval', $row['imgs'] ) : array();
	if ( ! $pics ) {
		foreach ( array( 'img', 'img2' ) as $k ) {
			$one = (int) $v( $k );
			if ( $one ) $pics[] = $one;
		}
	}
	$alts = isset( $row['alts'] ) && is_array( $row['alts'] ) ? array_values( $row['alts'] ) : array();
	$caps = isset( $row['caps'] ) && is_array( $row['caps'] ) ? array_values( $row['caps'] ) : array();

	$pic = function ( $id, $alt, $cap ) use ( $name ) {
		/* 大きく見せるので、少し大きめの画像を使います（2026/10/16） */
		$src = $id ? wp_get_attachment_image_url( (int) $id, 'medium_large' ) : '';

		/* いまメディアに入っているALTを、うすい字で見せます
		   （2026/09/18 ユーザー指示「自動で入っているalt、ダッシュボードにも表示して」）。
		   ここに書けば、その言葉が優先されます。 */
		$now = $id ? (string) get_post_meta( (int) $id, '_wp_attachment_image_alt', true ) : '';
		$aph = trim( $now ) !== '' ? $now : 'alt';

		return sprintf(
			'<span class="ymkrf-img ymkrf-pic">
			   <span class="ymkrf-img__prev ymkrf-img__pick" title="押すと写真をえらべます">%s</span>
			   <input type="hidden" name="%s[]" value="%s">
			   <button type="button" class="ymkrf-pic__del" title="この写真を消す">×</button>
			   <textarea class="ymkrf-pic__alt" name="%s[]" rows="1"
			          placeholder="%s"
			          title="ページには出ません。目の見えない方の読み上げと、検索エンジンのための説明です。空のままなら、ポイントの見出しから自動で作ります。右下をつまむと広げられます">%s</textarea>
			   <textarea class="ymkrf-pic__cap" name="%s[]" rows="1"
			          placeholder="キャプション"
			          title="写真のすぐ下に、小さな文字で出ます。いらなければ空のままでかまいません。右下をつまむと広げられます">%s</textarea>
			 </span>',
			$src ? '<img src="' . esc_url( $src ) . '" alt="">' : '',
			esc_attr( $name( 'imgs' ) ), esc_attr( $id ),
			esc_attr( $name( 'alts' ) ), esc_attr( $aph ), esc_textarea( $alt ),
			esc_attr( $name( 'caps' ) ), esc_textarea( $cap )
		);
	};
	?>
	<div class="ymkrf-row ymkrf-point" data-idx="<?php echo esc_attr( $n ); ?>">
		<?php echo ymkrf_product_row_move(); ?>
		<button type="button" class="button-link ymkrf-row__del" title="このポイントを消す">×</button>
		<?php echo ymkrf_product_hide_toggle( $key, $n, $row ); /* phpcs:ignore */ ?>

		<?php /* 商品ページと同じ並び（Point＋見出し → 説明 → 注記 → 写真）で、
		         同じくらいの字の大きさで入力します（2026/10/16） */ ?>
		<div class="ymkrf-point__txt ymkrf-pv-txt">
			<div class="ymkrf-pv-head">
				<span class="ymkrf-point__no">Point <?php echo (int) $no; ?></span>
				<input type="text" class="ymkrf-pv-ttl" name="<?php echo esc_attr( $name( 'ttl' ) ); ?>"
				       value="<?php echo esc_attr( $v( 'ttl' ) ); ?>"
				       placeholder="ポイントの見出し（例：大割のスライド収納）" aria-label="ポイントの見出し">
			</div>
			<textarea class="ymkrf-pv-text" name="<?php echo esc_attr( $name( 'text' ) ); ?>" rows="3"
			          placeholder="説明（見出しのすぐ下に出ます）" aria-label="説明"><?php
				echo esc_textarea( $v( 'text' ) ); ?></textarea>
			<input type="text" class="ymkrf-pv-note" name="<?php echo esc_attr( $name( 'note' ) ); ?>"
			       value="<?php echo esc_attr( $v( 'note' ) ); ?>"
			       placeholder="注記（小さい字。いらなければ空のまま）例：※地質、建物の構造などにより…" aria-label="注記">
		</div>

		<div class="ymkrf-point__pics">
			<?php foreach ( $pics as $pi => $one )
				echo $pic( $one,
					isset( $alts[ $pi ] ) ? $alts[ $pi ] : '',
					isset( $caps[ $pi ] ) ? $caps[ $pi ] : '' ); /* phpcs:ignore */ ?>
			<button type="button" class="ymkrf-pic__add" title="写真を1枚足す">＋</button>
		</div>

		<label class="ymkrf-point__frame">
			<input type="checkbox" name="<?php echo esc_attr( $name( 'frame' ) ); ?>" value="1"
			       <?php checked( $v( 'frame' ), '1' ); ?>>
			説明図・グラフなので、白い枠をつける
		</label>
	</div>
	<?php
}

/**
 * 並べ替えの持ち手（≡）と、ひとつ上・ひとつ下に動かすボタン。
 *
 * 2026/10/13 ユーザー
 *   「カラー・取っ手の中でも色の順番を変えたい。取っ手も中で順番を変えたい。
 *     商品ぺージ全体をそういう風に順番換えられるようにして」
 *
 * ドラッグ（≡）はもともと使えましたが、見つけにくく、
 * 色見本のように横にならぶものは、つかみ直すのも大変でした。
 * そこで「↑ ↓」のボタンを足しました。押すだけで、ひとつずつ入れかわります。
 * 商品ページの入力欄は、どれも同じ「行」でできているので、
 * カラーも取っ手も、仕様もポイントも、これひとつで全部に付きます。
 *
 * ★並び順は、画面の見た目のとおりに保存されます
 *   （保存のときは、送られてきた順にそのまま入れ直しています）。
 */
function ymkrf_product_row_move() {
	return '<span class="ymkrf-row__move">'
	     . '<span class="ymkrf-row__handle" title="ドラッグで並べ替え">≡</span>'
	     . '<button type="button" class="ymkrf-row__up" title="ひとつ前に動かす">↑</button>'
	     . '<button type="button" class="ymkrf-row__dn" title="ひとつ後ろに動かす">↓</button>'
	     . '</span>';
}

/**
 * 1つずつ「非表示」にできる欄
 * （2026/10/16 ユーザー指示「標準仕様、おすすめポイント、オプションの要素１つ１つに、
 *   非表示機能を付けてほしい。例えば、オフローラのオプション下2つはまだ価格を確認していないので、
 *   消すのがもったいない」）
 * チェックを入れた行は、入力した中身はそのまま残し、商品ページにだけ出しません。
 * 保存さきは、その行の 'hide' => '1' です。
 */
function ymkrf_hideable_keys() {
	$keys = array( '_ymkrf_specs', '_ymkrf_features', '_ymkrf_options' );
	/* カラー・取っ手・組み合わせイメージ写真も、1つずつ隠せます
	   （2026/10/16 ユーザー指示「カラー・取っ手の箇所とかも同じ非表示の機能つけて」） */
	foreach ( ymkrf_product_repeaters() as $k => $def ) {
		if ( ! empty( $def['color'] ) || ! empty( $def['incolor'] ) || $k === '_ymkrf_images' ) $keys[] = $k;
	}
	return $keys;
}
function ymkrf_product_hide_toggle( $key, $n, $row ) {
	$on = ( is_array( $row ) && ! empty( $row['hide'] ) );
	return sprintf(
		'<label class="ymkrf-hide" title="チェックすると、入力した中身は残したまま、商品ページには出しません">'
		. '<input type="checkbox" name="%s" value="1"%s> 非表示</label>',
		esc_attr( sprintf( '%s[%s][hide]', $key, $n ) ),
		$on ? ' checked' : ''
	);
}

function ymkrf_product_row_html( $key, $cols, $n, $row, $card = false ) {
	if ( $key === '_ymkrf_speclist' ) { ymkrf_product_row_speclist( $key, $n, (array) $row ); return; }
	echo '<div class="ymkrf-row">';
	echo ymkrf_product_row_move();
	echo '<div class="ymkrf-row__body">';
	foreach ( $cols as $ck => $c ) {
		$name = sprintf( '%s[%s][%s]', $key, $n, $ck );
		$val  = isset( $row[ $ck ] ) ? $row[ $ck ] : '';
		$hide_label = ( $card && $c[1] === 'image' ) || $c[1] === 'check';
		echo '<label class="ymkrf-f">'
		   . ( $hide_label ? '' : '<span>' . esc_html( $c[0] ) . '</span>' );
		if ( $c[1] === 'image' && $card ) {

			/* 写真そのものを押すと、えらぶ画面がひらきます（ボタンは出しません） */
			$src = $val ? wp_get_attachment_image_url( (int) $val, 'medium' ) : '';
			/* 「写真を消す」は出しません。右上の × で行ごと消せます
			   （2026/09/18 ユーザー指示「写真を消すの文字は削除。×あるから分かる」） */
			printf(
				'<span class="ymkrf-img">
				   <span class="ymkrf-img__prev ymkrf-img__pick" title="押すと写真をえらべます">%s</span>
				   <input type="hidden" name="%s" value="%s">
				 </span>',
				$src ? '<img src="' . esc_url( $src ) . '" alt="">' : '',
				esc_attr( $name ), esc_attr( $val )
			);

		} elseif ( $c[1] === 'image' ) {
			$src = $val ? wp_get_attachment_image_url( (int) $val, 'thumbnail' ) : '';
			printf(
				'<span class="ymkrf-img">
				   <span class="ymkrf-img__prev">%s</span>
				   <input type="hidden" name="%s" value="%s">
				   <span class="ymkrf-img__btns">
				     <button type="button" class="button ymkrf-img__pick">写真を選ぶ</button>
				     <button type="button" class="button-link ymkrf-img__clear">消す</button>
				   </span>
				 </span>',
				$src ? '<img src="' . esc_url( $src ) . '" alt="">' : '',
				esc_attr( $name ), esc_attr( $val )
			);
		} elseif ( $c[1] === 'check' ) {
			/* チェックの欄（2026/10/19）。見出しの文字は、チェックのとなりに出します */
			printf( '<input type="checkbox" name="%s" value="1"%s> <span>%s</span>',
				esc_attr( $name ), checked( (string) $val, '1', false ), esc_html( $c[0] ) );
		} elseif ( $c[1] === 'textarea' ) {
			printf( '<textarea name="%s" rows="2" placeholder="%s">%s</textarea>',
				esc_attr( $name ), esc_attr( isset( $c[2] ) ? $c[2] : '' ), esc_textarea( $val ) );
		} else {
			printf( '<input type="%s" name="%s" value="%s" placeholder="%s">',
				esc_attr( $c[1] ), esc_attr( $name ), esc_attr( $val ),
				esc_attr( isset( $c[2] ) ? $c[2] : '' ) );
		}
		echo '</label>';
	}
	echo '</div>';
	if ( in_array( $key, ymkrf_hideable_keys(), true ) ) echo ymkrf_product_hide_toggle( $key, $n, $row ); /* phpcs:ignore */
	echo '<button type="button" class="button-link ymkrf-row__del" title="この行を消す">×</button>';
	echo '</div>';
}


/**
 * 標準仕様（文字だけの一覧）の1つぶん。商品ページと同じ形で、そのまま入力します
 * （2026/10/21 ユーザー指示「引き延ばさなくても全部見えるようにして」
 *   「フロントと近い状態で入力できるようなデザインにして」
 *   「ぺージでの見え方みたいに入力したらだめ？」）
 *
 * ・上：分類（オレンジの字・下線）　例：快適機能
 * ・下：機能は、ページと同じ ✓つきの丸い札。
 *     　札の字を押すとその場で直せます／× で消せます／✓ をつかむと並べかえ
 *     　最後の「＋ 機能を入力して Enter」で1つ足せます（何行か貼りつけると、まとめて足せます）
 * 保存の形（ttl／body＝1行に1つ）はこれまでと同じです。札の中身を、かくれた欄（body）に写して送ります。
 */
function ymkrf_product_row_speclist( $key, $n, $row ) {
	$ttl  = isset( $row['ttl'] ) ? (string) $row['ttl'] : '';
	$body = isset( $row['body'] ) ? (string) $row['body'] : '';
	$name = function ( $k ) use ( $key, $n ) { return sprintf( '%s[%s][%s]', $key, $n, $k ); };
	$items = array();
	foreach ( preg_split( '/\r\n|\r|\n/', $body ) as $line ) {
		$line = trim( (string) preg_replace( '/^[\s・･\-–—]+/u', '', trim( $line ) ) );
		if ( $line !== '' ) $items[] = $line;
	}
	?>
	<div class="ymkrf-row ymkrf-sl">
		<?php echo ymkrf_product_row_move(); ?>
		<?php if ( in_array( $key, ymkrf_hideable_keys(), true ) ) echo ymkrf_product_hide_toggle( $key, $n, $row ); /* phpcs:ignore */ ?>
		<button type="button" class="button-link ymkrf-row__del" title="この分類を消す">×</button>
		<input type="text" class="ymkrf-sl__ttl" name="<?php echo esc_attr( $name( 'ttl' ) ); ?>"
		       value="<?php echo esc_attr( $ttl ); ?>" placeholder="分類（例：快適機能）" aria-label="分類">
		<textarea class="ymkrf-sl__body" name="<?php echo esc_attr( $name( 'body' ) ); ?>" hidden
		          aria-hidden="true"><?php echo esc_textarea( implode( "\n", $items ) ); ?></textarea>
		<ul class="ymkrf-sl__chips">
			<?php foreach ( $items as $it ) : ?>
				<li class="ymkrf-sl__chip"><span class="ymkrf-sl__grip" title="つかんで並べかえ">✓</span><span class="ymkrf-sl__t" contenteditable="plaintext-only" spellcheck="false"><?php echo esc_html( $it ); ?></span><button type="button" class="ymkrf-sl__x" title="この機能を消す">×</button></li>
			<?php endforeach; ?>
			<li class="ymkrf-sl__new"><input type="text" class="ymkrf-sl__in" placeholder="＋ 機能を入力して Enter" aria-label="機能を足す"></li>
		</ul>
	</div>
	<?php
}

/* 「非表示」と「×」を小さなアイコンにする見た目（2026/10/21 お試し） */
add_action( 'admin_footer', function () {
	$s = get_current_screen();
	if ( ! $s || $s->post_type !== 'ymkrf_product' || $s->base !== 'post' ) return;
	?>
	<style id="ymkrf-icons">
	/* ===== 「非表示」と「×」を、小さなアイコンに（2026/10/21 ユーザー「もっと格好よくシンプルで邪魔にならない方法ない？」→ 試してみる）
	   ・ふだんは出さず、カード（枠）にマウスをのせたときだけ出します
	   ・目のマーク＝ページに出さない（押すと切りかわる）／ごみ箱＝消す
	   ・非表示にしたものは、目のマークがオレンジのまま出たまま＋「ページに出しません」
	   もとにもどすときは、この <style id="ymkrf-icons"> を消せば、前の「☐ 非表示 ×」にもどります ===== */
	:root{--ymkrf-eye:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z'/%3E%3Ccircle cx='12' cy='12' r='3'/%3E%3C/svg%3E");--ymkrf-off:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M3 3l18 18M10.6 5.1A10 10 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.1M6.6 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7a9.6 9.6 0 0 0 5.4-1.6M9.9 9.9a3 3 0 0 0 4.2 4.2'/%3E%3C/svg%3E");--ymkrf-trash:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='black' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6'/%3E%3C/svg%3E")}
	/* 丸いアイコンの形（共通） */
	.ymkrf-hide,.ymkrf-fhide,.ymkrf-ghide,
	.ymkrf-row__del,.ymkrf-cframe__x,.ymkrf-grp__tools .ymkrf-grp__del{
	  position:relative;display:inline-grid!important;place-items:center;box-sizing:border-box;
	  width:28px!important;height:28px!important;min-height:0!important;padding:0!important;margin:0!important;
	  border:1px solid #e3e3e3!important;border-radius:50%!important;background:#fff!important;
	  box-shadow:0 1px 3px rgba(0,0,0,.08);font-size:0!important;line-height:0!important;color:transparent!important;
	  cursor:pointer;transition:opacity .15s,background-color .15s,border-color .15s;text-decoration:none!important;
	}
	.ymkrf-hide::before,.ymkrf-fhide::before,.ymkrf-ghide::before,
	.ymkrf-row__del::before,.ymkrf-cframe__x::before,.ymkrf-grp__tools .ymkrf-grp__del::before{
	  content:"";width:16px;height:16px;background:#646970;
	  -webkit-mask:var(--ymkrf-eye) center/contain no-repeat;mask:var(--ymkrf-eye) center/contain no-repeat;
	}
	.ymkrf-row__del::before,.ymkrf-cframe__x::before,.ymkrf-grp__tools .ymkrf-grp__del::before{
	  -webkit-mask-image:var(--ymkrf-trash);mask-image:var(--ymkrf-trash);
	}
	.ymkrf-hide:hover,.ymkrf-fhide:hover,.ymkrf-ghide:hover{border-color:#fe3301!important}
	.ymkrf-hide:hover::before,.ymkrf-fhide:hover::before,.ymkrf-ghide:hover::before{background:#fe3301}
	.ymkrf-row__del:hover,.ymkrf-cframe__x:hover,.ymkrf-grp__tools .ymkrf-grp__del:hover{border-color:#b32d2e!important;background:#fcf0f1!important}
	.ymkrf-row__del:hover::before,.ymkrf-cframe__x:hover::before,.ymkrf-grp__tools .ymkrf-grp__del:hover::before{background:#b32d2e}
	/* チェックは見えなくして、丸ぜんぶを押せるように */
	.ymkrf-hide input[type=checkbox],.ymkrf-fhide input[type=checkbox],.ymkrf-ghide input[type=checkbox]{
	  position:absolute!important;inset:0;width:100%!important;height:100%!important;margin:0!important;opacity:0;cursor:pointer;
	}
	.ymkrf-hide::after,.ymkrf-fhide::after,.ymkrf-ghide::after{content:none!important}
	/* 非表示にしたとき：オレンジ＋斜め線の目 */
	.ymkrf-hide:has(input:checked),.ymkrf-fhide:has(input:checked),.ymkrf-ghide:has(input:checked){
	  background:#fe3301!important;border-color:#fe3301!important;opacity:1!important;
	}
	.ymkrf-hide:has(input:checked)::before,.ymkrf-fhide:has(input:checked)::before,.ymkrf-ghide:has(input:checked)::before{
	  background:#fff;-webkit-mask-image:var(--ymkrf-off);mask-image:var(--ymkrf-off);
	}

	/* ふだんは隠して、マウスをのせたときだけ（キーボードで選んだときも） */
	.ymkrf-row > .ymkrf-hide,.ymkrf-row > .ymkrf-row__del,
	.ymkrf-cframe__head .ymkrf-fhide,.ymkrf-cframe__head .ymkrf-cframe__x,
	.ymkrf-grp__tools .ymkrf-ghide,.ymkrf-grp__tools .ymkrf-grp__del,
	#ymkrf_product_catalog .ymkrf-fhide{opacity:0}
	.ymkrf-row:hover > .ymkrf-hide,.ymkrf-row:hover > .ymkrf-row__del,
	.ymkrf-row:focus-within > .ymkrf-hide,.ymkrf-row:focus-within > .ymkrf-row__del,
	.ymkrf-cframe:hover > .ymkrf-cframe__head .ymkrf-fhide,.ymkrf-cframe:hover > .ymkrf-cframe__head .ymkrf-cframe__x,
	.ymkrf-grp:hover > .ymkrf-grp__tools .ymkrf-ghide,.ymkrf-grp:hover > .ymkrf-grp__tools .ymkrf-grp__del,
	#ymkrf_product_catalog:hover .ymkrf-fhide{opacity:1}

	/* 置き場所：カード・ポイント・オプション・標準仕様（文字）は右上に「目・ごみ箱」の順 */
	.ymkrf-rep--card .ymkrf-row > .ymkrf-row__del,.ymkrf-point > .ymkrf-row__del,.ymkrf-sl > .ymkrf-row__del{
	  position:absolute!important;top:6px!important;right:6px!important;z-index:4;
	}
	.ymkrf-rep--card .ymkrf-row > .ymkrf-hide,.ymkrf-point > .ymkrf-hide,.ymkrf-sl > .ymkrf-hide{
	  position:absolute!important;top:6px!important;right:38px!important;z-index:4;
	}
	.ymkrf-rep--card .ymkrf-row{padding-top:40px!important}
	.ymkrf-rep--card .ymkrf-row > .ymkrf-row__move{position:absolute!important;top:7px;left:8px;margin:0!important;min-height:26px!important;align-items:center}
	.ymkrf-cframe__head .ymkrf-cframe__x,.ymkrf-cframe__head .ymkrf-fhide{margin-left:4px!important}
	.ymkrf-grp__tools{gap:4px!important}

	/* 並べかえの ↑↓ も、マウスをのせたときだけ */
	.ymkrf-rep--card .ymkrf-row__up,.ymkrf-rep--card .ymkrf-row__dn,
	.ymkrf-point .ymkrf-row__up,.ymkrf-point .ymkrf-row__dn,.ymkrf-sl .ymkrf-row__up,.ymkrf-sl .ymkrf-row__dn{opacity:0;transition:opacity .15s}
	.ymkrf-row:hover .ymkrf-row__up,.ymkrf-row:hover .ymkrf-row__dn{opacity:1}

	/* 非表示にした行・枠：しま模様＋うすく＋「ページに出しません」 */
	.ymkrf-row:has(> .ymkrf-hide input:checked){opacity:1!important}
	.ymkrf-row:has(> .ymkrf-hide input:checked) > :not(.ymkrf-hide):not(.ymkrf-row__del):not(.ymkrf-row__move){opacity:.35}
	.ymkrf-row:has(> .ymkrf-hide input:checked)::after,
	.ymkrf-cframe:has(> .ymkrf-cframe__head .ymkrf-fhide input:checked) > .ymkrf-cframe__head::after,
	.ymkrf-grp:has(> .ymkrf-grp__tools .ymkrf-ghide input:checked) > .ymkrf-grp__tools::before{
	  content:"ページに出しません";white-space:nowrap;pointer-events:none;
	  background:#1d2327;color:#fff;font-size:11px;font-weight:700;line-height:1;padding:5px 10px;border-radius:999px;
	}
	.ymkrf-row:has(> .ymkrf-hide input:checked)::after{position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);z-index:5}
	.ymkrf-cframe:has(> .ymkrf-cframe__head .ymkrf-fhide input:checked) > .ymkrf-cframe__head::after{order:-1}
	#ymkrf_product_catalog:has(.ymkrf-cat-hide:checked) .ymkrf-fhide{opacity:1}
	</style>
	<?php
}, 99 );

/* 標準仕様（文字だけの一覧）の見た目と動き（2026/10/21） */
add_action( 'admin_footer', function () {
	$s = get_current_screen();
	if ( ! $s || $s->post_type !== 'ymkrf_product' || $s->base !== 'post' ) return;
	?>
	<style>
	.ymkrf-rep--sl .ymkrf-rep__rows{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;align-items:start}
	@media (max-width:1100px){.ymkrf-rep--sl .ymkrf-rep__rows{grid-template-columns:1fr}}
	.ymkrf-sl.ymkrf-row{display:block;position:relative;margin:0;background:#fff;border:2px solid #e6e1de;border-radius:14px;padding:34px 18px 18px}
	.ymkrf-sl .ymkrf-row__del{position:absolute;top:6px;right:10px}
	.ymkrf-sl > .ymkrf-row__move{position:absolute;top:6px;left:10px}
	.ymkrf-sl .ymkrf-sl__ttl{display:block;width:auto;min-width:10em;max-width:100%;margin:0 0 12px;padding:2px 2px 4px;
	  border:0;border-bottom:3px solid #ffd9cc;border-radius:0;background:transparent;box-shadow:none;
	  font-size:16px;font-weight:900;color:#fe3301;field-sizing:content}
	.ymkrf-sl .ymkrf-sl__ttl:focus{border-bottom-color:#fe3301;outline:none;box-shadow:none}
	.ymkrf-sl .ymkrf-sl__ttl::placeholder{color:#f3a58f;font-weight:700}
	/* 札（ページと同じ見た目） */
	.ymkrf-sl__chips{list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;gap:8px;align-items:center}
	.ymkrf-sl__chip{margin:0;display:inline-flex;align-items:center;background:#f4f2f1;border-radius:999px;
	  padding:5px 6px 5px 12px;font-size:13px;font-weight:700;line-height:1.5;cursor:grab;user-select:none;touch-action:none;transition:background .15s}
	.ymkrf-sl__chip:hover{background:#ffe9e1}
	.ymkrf-sl__chip.is-drag{position:relative;z-index:5;cursor:grabbing;background:#fff;outline:2px solid #fe3301;box-shadow:0 6px 16px rgba(0,0,0,.18)}
	body.ymkrf-sl-dragging,body.ymkrf-sl-dragging *{cursor:grabbing!important;user-select:none!important}
	.ymkrf-sl__grip{color:#fe3301;margin-right:5px;font-weight:900;cursor:grab}
	.ymkrf-sl__t{outline:none;min-width:1em;padding:0 1px;border-radius:3px;cursor:grab}
	.ymkrf-sl__t:focus{cursor:text;user-select:text}
	.ymkrf-sl__t:focus{background:#fff;box-shadow:0 0 0 2px #fe3301}
	.ymkrf-sl__x{border:0;background:none;color:#a7aaad;font-size:15px;line-height:1;padding:0 4px;margin-left:2px;cursor:pointer}
	.ymkrf-sl__x:hover{color:#b32d2e}
	.ymkrf-sl__new{margin:0}
	.ymkrf-sl .ymkrf-sl__in{width:auto;min-width:13em;field-sizing:content;border:2px dashed #dcdcde;border-radius:999px;
	  padding:3px 12px;font-size:13px;font-weight:700;background:#fff;box-shadow:none;line-height:1.5;min-height:31px}
	.ymkrf-sl .ymkrf-sl__in:focus{border-color:#fe3301;border-style:solid;outline:none;box-shadow:none}
	</style>
	<script>
	jQuery(function ($) {
		function clean(t) { return String(t).replace(/^[\s・･\-–—]+/, '').replace(/\s+$/, ''); }
		/* 札の中身を、かくれた欄に1行ずつ写します（保存されるのはこちら） */
		function sync($ul) {
			var lines = [];
			$ul.find('.ymkrf-sl__chip .ymkrf-sl__t').each(function () {
				var t = clean($(this).text()); if (t) lines.push(t);
			});
			$ul.closest('.ymkrf-sl').find('.ymkrf-sl__body').val(lines.join('\n'));
		}
		function chip(t) {
			var $li = $('<li class="ymkrf-sl__chip"><span class="ymkrf-sl__grip" title="つかんで並べかえ">✓</span>'
				+ '<span class="ymkrf-sl__t" contenteditable="plaintext-only" spellcheck="false"></span>'
				+ '<button type="button" class="ymkrf-sl__x" title="この機能を消す">×</button></li>');
			$li.find('.ymkrf-sl__t').text(t);
			return $li;
		}
		function addFrom($in, raw) {
			var $ul = $in.closest('.ymkrf-sl__chips'), $new = $ul.find('.ymkrf-sl__new');
			String(raw !== undefined ? raw : $in.val()).split(/\r\n|\r|\n/).forEach(function (t) { t = clean(t); if (t) $new.before(chip(t)); });
			$in.val(''); sync($ul);
		}
		/* 札の上のどこを押しても、分類のカードごとは動かないようにします */
		function prep($ul) {
			if ($ul.data('ymkrfSl')) return;
			$ul.data('ymkrfSl', 1);
			$ul.on('mousedown', function (e) { e.stopPropagation(); });
		}

		/* 札の並べかえ（2026/10/23 ユーザー「✓の内容、順番換えたいので、スライドして順番換えられるようにして」）
		   札のどこをつかんでも、すべらせて動かせます。動かさずに字を押したときは、そのまま字を直せます。
		   （横に並んで折り返す札は、WordPress の並べかえ部品だとうまく入れかわらないので、ここで動かします） */
		var drag = null;
		$(document).on('pointerdown', '.ymkrf-sl__chip', function (e) {
			if (e.button !== 0 || $(e.target).closest('.ymkrf-sl__x, .ymkrf-sl__t:focus').length) return;
			drag = { li: this, ul: this.parentNode, x: e.clientX, y: e.clientY, on: false, id: e.pointerId };
		});
		$(document).on('pointermove', function (e) {
			if (!drag || e.pointerId !== drag.id) return;
			var dx = e.clientX - drag.x, dy = e.clientY - drag.y;
			if (!drag.on) {
				if (Math.abs(dx) + Math.abs(dy) < 5) return;
				drag.on = true; drag.li.classList.add('is-drag'); document.body.classList.add('ymkrf-sl-dragging');
				if (document.activeElement && document.activeElement.blur) document.activeElement.blur();
			}
			e.preventDefault();
			drag.li.style.transform = 'translate(' + dx + 'px,' + dy + 'px)';
			/* 指の下の行の、いちばん近い札の前か後ろへ入れます */
			var best = null, bd = 1e9;
			$(drag.ul).children('.ymkrf-sl__chip').not(drag.li).each(function () {
				var r = this.getBoundingClientRect(), cx = r.left + r.width / 2, cy = r.top + r.height / 2;
				var d = (e.clientY >= r.top - 4 && e.clientY <= r.bottom + 4) ? Math.abs(e.clientX - cx)
					: 1e5 + Math.abs(e.clientY - cy) * 3 + Math.abs(e.clientX - cx);
				if (d < bd) { bd = d; best = this; }
			});
			if (!best) return;
			var br = best.getBoundingClientRect(), after = e.clientX > br.left + br.width / 2;
			if ((after && best.nextSibling === drag.li) || (!after && best.previousSibling === drag.li)) return;
			var b4 = drag.li.getBoundingClientRect(), t4 = drag.li.style.transform;
			drag.li.style.transform = '';
			b4 = drag.li.getBoundingClientRect();
			drag.ul.insertBefore(drag.li, after ? best.nextSibling : best);
			/* 入れかえたあとも、札が指の下に残るように */
			var now = drag.li.getBoundingClientRect();
			drag.x += now.left - b4.left; drag.y += now.top - b4.top;
			drag.li.style.transform = 'translate(' + (e.clientX - drag.x) + 'px,' + (e.clientY - drag.y) + 'px)';
		});
		$(document).on('pointerup pointercancel', function (e) {
			if (!drag || e.pointerId !== drag.id) return;
			var d = drag; drag = null;
			if (!d.on) return;
			d.li.classList.remove('is-drag'); d.li.style.transform = ''; document.body.classList.remove('ymkrf-sl-dragging');
			d.li.setAttribute('data-justdragged', '1');
			window.setTimeout(function () { d.li.removeAttribute('data-justdragged'); }, 50);
			sync($(d.ul));
		});
		function init() { $('.ymkrf-rep--sl .ymkrf-sl__chips').each(function () { prep($(this)); }); }

		/* 足す：Enter（日本語の変換中の Enter は数えません）・貼りつけ・欄から出たとき */
		$(document).on('keydown', '.ymkrf-sl__in', function (e) {
			var ime = (e.originalEvent && e.originalEvent.isComposing) || e.keyCode === 229;
			if (e.key === 'Enter' && !ime) { e.preventDefault(); addFrom($(this)); }
			if (e.key === 'Backspace' && this.value === '') {
				var $last = $(this).closest('.ymkrf-sl__chips').find('.ymkrf-sl__chip').last();
				if ($last.length) { e.preventDefault(); $last.find('.ymkrf-sl__t').trigger('focus'); }
			}
		});
		/* 何行かまとめて貼りつけたら、1行ずつ札にします（1行の欄は改行を消してしまうので、貼る前に読みます） */
		$(document).on('paste', '.ymkrf-sl__in', function (e) {
			var cd = e.originalEvent && e.originalEvent.clipboardData, txt = cd ? cd.getData('text') : '';
			if (!/\r|\n/.test(txt)) return;
			e.preventDefault();
			var $i = $(this); addFrom($i, $i.val() + '\n' + txt);
		});
		$(document).on('blur', '.ymkrf-sl__in', function () { if (clean(this.value)) addFrom($(this)); });

		/* 直す：札の字を押してそのまま。Enter で確定、空にすると消えます */
		$(document).on('keydown', '.ymkrf-sl__t', function (e) {
			var ime = (e.originalEvent && e.originalEvent.isComposing) || e.keyCode === 229;
			if (e.key === 'Enter' && !ime) {
				e.preventDefault(); $(this).closest('.ymkrf-sl__chips').find('.ymkrf-sl__in').trigger('focus');
			}
		});
		/* 札は「つかむ」動きを優先するので、押しただけのときは、ここで字の入力にうつします */
		$(document).on('click', '.ymkrf-sl__chip', function (e) {
			if ($(e.target).closest('.ymkrf-sl__x').length || this.hasAttribute('data-justdragged')) return;
			var t = $(this).find('.ymkrf-sl__t')[0]; if (!t || document.activeElement === t) return;
			t.focus();
			var r = document.createRange(), sel = window.getSelection();
			if (document.caretRangeFromPoint && $(e.target).closest('.ymkrf-sl__t').length) {
				var c = document.caretRangeFromPoint(e.clientX, e.clientY); if (c) r = c;
			} else { r.selectNodeContents(t); r.collapse(false); }
			sel.removeAllRanges(); sel.addRange(r);
		});
		$(document).on('input', '.ymkrf-sl__t', function () { sync($(this).closest('.ymkrf-sl__chips')); });
		$(document).on('blur', '.ymkrf-sl__t', function () {
			var $ul = $(this).closest('.ymkrf-sl__chips');
			if (!clean($(this).text())) $(this).closest('.ymkrf-sl__chip').remove();
			sync($ul);
		});
		/* 消す */
		$(document).on('click', '.ymkrf-sl__x', function () {
			var $ul = $(this).closest('.ymkrf-sl__chips'); $(this).closest('.ymkrf-sl__chip').remove(); sync($ul);
		});
		/* 分類を足したときも使えるように */
		$(document).on('click', '.ymkrf-rep--sl .ymkrf-rep__add', function () { window.setTimeout(init, 40); });
		init();
	});
	</script>
	<?php
} );


/* ============================================================
   4. 保存
   ============================================================ */
add_action( 'save_post_ymkrf_product', function ( $post_id ) {
	if ( ! isset( $_POST['ymkrf_product_nonce'] ) ||
	     ! wp_verify_nonce( sanitize_key( $_POST['ymkrf_product_nonce'] ), 'ymkrf_product_save' ) ) return;
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! current_user_can( 'edit_post', $post_id ) ) return;

	$defs = ymkrf_product_fields();
	foreach ( $defs as $key => $f ) {
		if ( ! isset( $_POST[ $key ] ) ) continue;
		$v = wp_unslash( $_POST[ $key ] );
		/* 金額は「,」を外して、数字だけで保存します */
		if ( isset( $f[1] ) && $f[1] === 'yen' ) $v = preg_replace( '/[^0-9]/', '', (string) $v );
		/* 何行かに分けて書ける欄は、改行を残して保存します */
		if ( isset( $f[1] ) && $f[1] === 'area' ) {
			update_post_meta( $post_id, $key, sanitize_textarea_field( $v ) );
			continue;
		}
		update_post_meta( $post_id, $key, sanitize_text_field( $v ) );
	}

	/* 並び順は、画面右の「ページ属性 ＞ 順序」を使います。
	   並べかえに使っている _ymkrf_order に、その数字を写します */
	if ( isset( $_POST['menu_order'] ) ) {
		$mo = (int) $_POST['menu_order'];
		update_post_meta( $post_id, '_ymkrf_order', $mo ? $mo : '' );
	}

	/* カラーの枠の見出し */
	if ( isset( $_POST['ymkrf_lbl'] ) && is_array( $_POST['ymkrf_lbl'] ) ) {
		foreach ( wp_unslash( $_POST['ymkrf_lbl'] ) as $k => $v ) {
			$k = preg_replace( '/[^a-z0-9_]/', '', (string) $k );
			if ( $k === '' ) continue;
			update_post_meta( $post_id, '_ymkrf_lbl_' . $k, sanitize_text_field( $v ) );
		}
	}

	/* カラー・取っ手の枠の注意書き（2026/10/14）。
	   扉カラーは空にすると決まりの一文も出さないよう「none」で残します */
	if ( isset( $_POST['ymkrf_cnote'] ) && is_array( $_POST['ymkrf_cnote'] ) ) {
		foreach ( wp_unslash( $_POST['ymkrf_cnote'] ) as $k => $v ) {
			$k = preg_replace( '/[^a-z0-9_]/', '', (string) $k );
			if ( $k === '' ) continue;
			$v = trim( sanitize_text_field( $v ) );
			if ( $v === '' ) {
				if ( $k === 'colors' ) update_post_meta( $post_id, '_ymkrf_note_' . $k, 'none' );
				else                   delete_post_meta( $post_id, '_ymkrf_note_' . $k );
			} else {
				update_post_meta( $post_id, '_ymkrf_note_' . $k, $v );
			}
		}
	}

	/* カラー・取っ手の「枠ごと非表示」（2026/10/16） */
	if ( isset( $_POST['ymkrf_fhide'] ) && is_array( $_POST['ymkrf_fhide'] ) ) {
		foreach ( wp_unslash( $_POST['ymkrf_fhide'] ) as $k => $v ) {
			$k = preg_replace( '/[^a-z0-9_]/', '', (string) $k );
			if ( $k === '' ) continue;
			if ( (string) $v === '1' ) update_post_meta( $post_id, '_ymkrf_fhide_' . $k, '1' );
			else                       delete_post_meta( $post_id, '_ymkrf_fhide_' . $k );
		}
	}

	/* カラーの枠ごとの「写真の大きさ」（2026/10/21） */
	if ( isset( $_POST['ymkrf_csize'] ) && is_array( $_POST['ymkrf_csize'] ) ) {
		foreach ( wp_unslash( $_POST['ymkrf_csize'] ) as $k => $v ) {
			$k = preg_replace( '/[^a-z0-9_]/', '', (string) $k );
			if ( $k === '' ) continue;
			$v = (string) $v;
			if ( in_array( $v, array( 'lg', 'md', 'sm' ), true ) ) update_post_meta( $post_id, '_ymkrf_csize_' . $k, $v );
			else                                                  delete_post_meta( $post_id, '_ymkrf_csize_' . $k );
		}
	}

	/* メーカー。ここでえらんだものだけにします */
	if ( isset( $_POST['ymkrf_makerpick'] ) ) {
		$mk = (int) $_POST['ymkrf_makerpick'];
		wp_set_object_terms( $post_id, $mk ? array( $mk ) : array(), 'ymkrf_maker' );
	}

	/* 工期。数字なら「日数」、そうでなければ「言葉」として保存します */
	if ( isset( $_POST['_ymkrf_days'] ) ) {
		$dv = trim( sanitize_text_field( wp_unslash( $_POST['_ymkrf_days'] ) ) );
		if ( $dv === '' ) {
			update_post_meta( $post_id, '_ymkrf_days', '' );
			update_post_meta( $post_id, '_ymkrf_daystext', '' );
		} elseif ( preg_match( '/^[0-9]+$/', $dv ) ) {
			update_post_meta( $post_id, '_ymkrf_days', (int) $dv );
			update_post_meta( $post_id, '_ymkrf_daystext', '' );
		} else {
			update_post_meta( $post_id, '_ymkrf_days', '' );
			update_post_meta( $post_id, '_ymkrf_daystext', $dv );
		}
	}


	foreach ( ymkrf_product_repeaters() as $key => $def ) {
		$rows  = ( isset( $_POST[ $key ] ) && is_array( $_POST[ $key ] ) ) ? wp_unslash( $_POST[ $key ] ) : array();
		$clean = array();
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) ) continue;
			$r = array();
			foreach ( $def['cols'] as $ck => $c ) {
				$v = isset( $row[ $ck ] ) ? $row[ $ck ] : '';
				if ( $c[1] === 'textlist' ) {
					$txt = array();
					foreach ( (array) $v as $one ) $txt[] = sanitize_text_field( $one );
					$r[ $ck ] = $txt;
				} elseif ( $c[1] === 'imagelist' ) {
					/* 写真のIDの一覧 */
					$ids = array();
					foreach ( (array) $v as $one ) {
						$one = (int) $one;
						if ( $one ) $ids[] = $one;
					}
					$r[ $ck ] = $ids;
				} elseif ( $c[1] === 'check' ) {
					$r[ $ck ] = ( (string) $v === '1' ) ? '1' : '';
				} elseif ( $c[1] === 'textarea' ) {
					$r[ $ck ] = sanitize_textarea_field( $v );
				} elseif ( $c[1] === 'number' ) {
					/* 金額などは「,」を外して、数字だけで保存します。
					   頭にマイナスがあれば残します（2026/10/27 ユーザー「オプションのところ、金額マイナスがはいらない」） */
					$neg = (bool) preg_match( '/^\s*[-−－‐ー]/u', (string) $v );
					$dg  = preg_replace( '/[^0-9]/', '', mb_convert_kana( (string) $v, 'n', 'UTF-8' ) );
					$r[ $ck ] = ( $neg && $dg !== '' && (int) $dg !== 0 ) ? '-' . ltrim( $dg, '0' ) : $dg;
				} else {
					$r[ $ck ] = sanitize_text_field( $v );
				}
			}
			/* すべて空の行は保存しない（写真の一覧は、中身の数で見ます） */
			$flat = '';
			foreach ( $r as $one ) $flat .= is_array( $one ) ? implode( '', $one ) : (string) $one;
			if ( strlen( trim( $flat ) ) ) {
				/* 「非表示」のチェック（2026/10/16）。中身のある行だけ残します */
				if ( ! empty( $row['hide'] ) && in_array( $key, ymkrf_hideable_keys(), true ) ) $r['hide'] = '1';
				/* おすすめポイントの「まとまりを非表示」は、まとまりの1つめの行に入れます */
				if ( ! empty( $row['ghide'] ) && $key === '_ymkrf_features' ) $r['ghide'] = '1';
				$clean[] = $r;
			}
		}
		update_post_meta( $post_id, $key, $clean );
	}

	/* 「この枠を消す」にチェックが入ったカラー枠を、まるごと消します
	   （2026/09/18 ユーザー指示「増やしていったり削除したりできるようにして」） */
	if ( isset( $_POST['ymkrf_delbox'] ) && is_array( $_POST['ymkrf_delbox'] ) ) {
		$ymkrf_reps = ymkrf_product_repeaters();
		foreach ( wp_unslash( $_POST['ymkrf_delbox'] ) as $ymkrf_dk => $ymkrf_dv ) {
			if ( (string) $ymkrf_dv !== '1' ) continue;      /* 出ている枠は 0 で送られます */
			$ymkrf_dk = preg_replace( '/[^a-z0-9_]/', '', (string) $ymkrf_dk );
			if ( ! isset( $ymkrf_reps[ $ymkrf_dk ] ) ) continue;
			if ( empty( $ymkrf_reps[ $ymkrf_dk ]['color'] )
			  && empty( $ymkrf_reps[ $ymkrf_dk ]['incolor'] ) ) continue;
			delete_post_meta( $post_id, $ymkrf_dk );
			delete_post_meta( $post_id, '_ymkrf_lbl_' . substr( $ymkrf_dk, 7 ) );
			delete_post_meta( $post_id, '_ymkrf_note_' . substr( $ymkrf_dk, 7 ) );
			delete_post_meta( $post_id, '_ymkrf_fhide_' . substr( $ymkrf_dk, 7 ) );
		}
	}

	/* 込み価格を保存（並べ替えや絞り込みに使うため） */
	update_post_meta( $post_id, '_ymkrf_total',
		(int) get_post_meta( $post_id, '_ymkrf_work', true ) + (int) get_post_meta( $post_id, '_ymkrf_item', true ) );
} );


/* ============================================================
   4-b. メディアの「代替テキスト（ALT）」を自動で入れる
        （2026/09/18 ユーザー指示
          「メディアについているaltは自動で入れておいてほしい。
            なんか違うなと思ったら自分で変更します」）

        商品を保存したときに、その商品で使っている写真のうち
        ALTが空のものだけに、自動で言葉を入れます。
        すでに入っているALTは、さわりません。

        入る言葉： メーカー名 ＋ 分類 ＋ 商品名 ＋ その写真の名前
        例： パナソニック キッチン V-style（Vスタイル） 扉カラー ホワイト
   ============================================================ */

/** 頭に付ける言葉（メーカー名 ＋ 分類 ＋ 商品名） */
function ymkrf_alt_base_of( $post_id ) {

	$out = array();

	$mk = get_the_terms( $post_id, 'ymkrf_maker' );
	if ( $mk && ! is_wp_error( $mk ) ) $out[] = $mk[0]->name;

	$ct = get_the_terms( $post_id, 'ymkrf_product_cat' );
	if ( $ct && ! is_wp_error( $ct ) ) $out[] = $ct[0]->name;

	$nm = (string) get_post_meta( $post_id, '_ymkrf_name', true );
	if ( $nm === '' ) $nm = get_the_title( $post_id );
	if ( $nm !== '' ) $out[] = $nm;

	return trim( implode( ' ', array_filter( $out ) ) );
}

/** 空のALTにだけ入れます */
function ymkrf_alt_put( $att_id, $text ) {

	$att_id = (int) $att_id;
	$text   = trim( preg_replace( '/\s+/u', ' ', (string) $text ) );
	if ( ! $att_id || $text === '' ) return;
	if ( get_post_type( $att_id ) !== 'attachment' ) return;

	$now = get_post_meta( $att_id, '_wp_attachment_image_alt', true );
	if ( trim( (string) $now ) !== '' ) return;   /* 入っているものは、さわりません */

	update_post_meta( $att_id, '_wp_attachment_image_alt', $text );
}

/** その商品で使っている写真の、空のALTをうめます */
function ymkrf_alt_fill_product( $post_id ) {

	if ( get_post_type( $post_id ) !== 'ymkrf_product' ) return;

	$base = ymkrf_alt_base_of( $post_id );
	if ( $base === '' ) return;

	/* アイキャッチ */
	ymkrf_alt_put( get_post_thumbnail_id( $post_id ), $base );

	/* 写真の名前に使う欄 */
	$use = array( 'name', 'code', 'model', 'ttl' );

	foreach ( ymkrf_product_repeaters() as $key => $def ) {

		$rows = get_post_meta( $post_id, $key, true );
		if ( ! is_array( $rows ) || ! $rows ) continue;

		/* 色見本・取っ手は、枠の名前も入れます（例：扉カラー ホワイト） */
		$lbl = '';
		if ( ! empty( $def['color'] ) ) {
			$lbl = (string) get_post_meta( $post_id, '_ymkrf_lbl_' . substr( $key, 7 ), true );
			if ( $lbl === '' ) $lbl = $def['label'];
		} elseif ( ! empty( $def['incolor'] ) ) {
			/* 取っ手は、見出しを書きかえたときだけ ALT に足します（2026/10/14） */
			$lbl = (string) get_post_meta( $post_id, '_ymkrf_lbl_' . substr( $key, 7 ), true );
		}

		foreach ( $rows as $row ) {

			if ( ! is_array( $row ) ) continue;

			$words = array();
			$own   = isset( $row['alt'] ) && ! is_array( $row['alt'] ) ? trim( (string) $row['alt'] ) : '';
			if ( $own !== '' ) {
				/* 自分で書いたALTがあれば、それを使います */
				$words[] = $own;
			} else {
				if ( $lbl !== '' ) $words[] = $lbl;
				foreach ( $use as $ck ) {
					if ( isset( $row[ $ck ] ) && ! is_array( $row[ $ck ] ) && $row[ $ck ] !== '' ) {
						$words[] = (string) $row[ $ck ];
					}
				}
			}
			$one = trim( $base . ' ' . implode( ' ', $words ) );

			foreach ( $def['cols'] as $ck => $c ) {

				if ( $c[1] === 'image' ) {
					ymkrf_alt_put( isset( $row[ $ck ] ) ? $row[ $ck ] : 0, $one );

				} elseif ( $c[1] === 'imagelist' ) {
					$ids  = isset( $row[ $ck ] ) && is_array( $row[ $ck ] ) ? $row[ $ck ] : array();
					$alts = isset( $row['alts'] ) && is_array( $row['alts'] ) ? array_values( $row['alts'] ) : array();
					foreach ( array_values( $ids ) as $i => $id ) {
						$own = isset( $alts[ $i ] ) ? trim( (string) $alts[ $i ] ) : '';
						/* 自分で書いた ALT に商品名が入っていれば、頭に付けません（2026/10/16） */
						$nm    = (string) get_post_meta( $post_id, '_ymkrf_name', true );
						if ( $nm === '' ) $nm = (string) get_the_title( $post_id );
						$nm_in = ( $own !== '' && $nm !== '' && mb_strpos( $own, $nm ) !== false );
						ymkrf_alt_put( $id, $own !== '' ? ( $nm_in ? $own : trim( $base . ' ' . $own ) ) : $one );
					}
				}
			}
		}
	}
}

add_action( 'save_post_ymkrf_product', function ( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( wp_is_post_revision( $post_id ) ) return;
	ymkrf_alt_fill_product( $post_id );
}, 30 );


/* 前に登録した商品の写真にも、ALTを入れておきます。
   管理画面を開くたびに、少しずつ（1回100件）すすめます。
   ぜんぶ終わったら、なにもしません。 */
add_action( 'admin_init', function () {

	if ( ! current_user_can( 'edit_posts' ) ) return;
	if ( get_option( 'ymkrf_alt_fill_done' ) === 'yes' ) return;

	$done = (array) get_option( 'ymkrf_alt_fill_ids', array() );

	$ids = get_posts( array(
		'post_type'      => 'ymkrf_product',
		'post_status'    => 'any',
		'posts_per_page' => 100,
		'fields'         => 'ids',
		'exclude'        => $done,
		'orderby'        => 'ID',
		'order'          => 'ASC',
	) );

	if ( ! $ids ) { update_option( 'ymkrf_alt_fill_done', 'yes' ); return; }

	foreach ( $ids as $id ) {
		ymkrf_alt_fill_product( $id );
		$done[] = (int) $id;
	}
	update_option( 'ymkrf_alt_fill_ids', array_slice( $done, -5000 ) );
}, 99 );


/* ============================================================
   5. 商品を複製する
      標準工事内容や標準仕様は商品ごとにほぼ同じなので、
      複製して直す方が、毎回入力するよりずっと早くなります。
      商品一覧で商品名にマウスを乗せると「複製して新規作成」が出ます。
   ============================================================ */
add_filter( 'post_row_actions', function ( $actions, $post ) {
	if ( $post->post_type === 'ymkrf_product' && current_user_can( 'edit_posts' ) ) {
		$url = wp_nonce_url(
			admin_url( 'admin.php?action=ymkrf_duplicate&post=' . $post->ID ), 'ymkrf_dup_' . $post->ID );
		$actions['ymkrf_dup'] = '<a href="' . esc_url( $url ) . '">複製して新規作成</a>';
	}
	return $actions;
}, 10, 2 );

add_action( 'admin_action_ymkrf_duplicate', function () {
	$id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;
	if ( ! $id || ! current_user_can( 'edit_posts' ) ) wp_die( '権限がありません。' );
	check_admin_referer( 'ymkrf_dup_' . $id );

	$src = get_post( $id );
	if ( ! $src || $src->post_type !== 'ymkrf_product' ) wp_die( '商品が見つかりません。' );

	$new = wp_insert_post( array(
		'post_type'   => 'ymkrf_product',
		'post_title'  => $src->post_title . '（複製）',
		'post_status' => 'draft',
		'menu_order'  => $src->menu_order,
	) );
	if ( is_wp_error( $new ) ) wp_die( '複製できませんでした。' );

	foreach ( array( 'ymkrf_product_cat', 'ymkrf_maker', 'ymkrf_shop' ) as $tax ) {
		$ids = wp_get_object_terms( $id, $tax, array( 'fields' => 'ids' ) );
		if ( ! is_wp_error( $ids ) ) wp_set_object_terms( $new, $ids, $tax );
	}
	foreach ( get_post_meta( $id ) as $k => $v ) {
		if ( in_array( $k, array( '_edit_lock', '_edit_last' ), true ) ) continue;
		update_post_meta( $new, $k, maybe_unserialize( $v[0] ) );
	}
	wp_safe_redirect( admin_url( 'post.php?action=edit&post=' . $new ) );
	exit;
} );


/* ============================================================
   6. 一覧を見やすくする（管理画面）
   ============================================================ */
add_filter( 'manage_ymkrf_product_posts_columns', function ( $cols ) {

	/* いま分類でしぼっているかどうか（2026/09/01 ユーザー指示） */
	$cat = isset( $_GET['ymkrf_product_cat'] )
		? sanitize_title( wp_unslash( $_GET['ymkrf_product_cat'] ) ) : '';

	$new = array();
	foreach ( $cols as $k => $v ) {

		/* 分類でしぼっているときは「商品カテゴリ」の列は要りません。
		   給湯器だけを見ているのに「給湯器」と並ぶだけだからです。 */
		if ( $cat !== '' && $k === 'taxonomy-ymkrf_product_cat' ) continue;

		/* 給湯器・エコキュートは展示品ではないので「展示店舗」の列も出しません */
		if ( in_array( $cat, array( 'boiler', 'ecocute' ), true )
			&& $k === 'taxonomy-ymkrf_shop' ) continue;

		$new[ $k ] = $v;

		if ( $k === 'title' ) {

			/* 給湯器は、商品名ではなく型番が並ぶので見出しも変えます */
			if ( in_array( $cat, array( 'boiler', 'ecocute' ), true ) ) {
				$new['title'] = '型番';
			}

			/* エコキュートは列が多くなるので、写真は出しません
			   （2026/09/01 ユーザー指示） */
			if ( $cat !== 'ecocute' ) $new['ymkrf_thumb'] = '写真';

			/* 給湯器は4つの種類（ガス給湯器・エコジョーズ…）を出します */
			if ( $cat === 'boiler' ) $new['ymkrf_kind'] = '種類';

			/* エコキュートは、タンク容量とタイプのかわりに
			   補助金（国・福井県・石川県）と在庫を出します。
			   どれも社内で見るための欄で、お客様のページには出ません。 */
			if ( $cat === 'ecocute' ) {
				$new['ymkrf_hojo_k']    = '補助金';
				$new['ymkrf_stock']     = '在庫数';
				$new['ymkrf_stockshop'] = '在庫店舗';
			}

			if ( $cat === 'boiler' )                            $new['ymkrf_grade'] = 'ふろ機能';
			/* グレードはパック商品だけ。レンジフードなどはグレードのかわりにサイズ（2026/12/09 ユーザー
			   「ダッシュボードレンジフード一覧のグレードを削除　代わりにサイズを表示して」）。分類をえらばない一覧は今までどおり */
			elseif ( ! in_array( $cat, array( 'ecocute', 'cooktop' ), true ) )
				$new['ymkrf_grade'] = ( $cat === '' || ymkrf_product_is_pack_cat( $cat ) || in_array( $cat, ymkrf_pack_cats(), true ) ) ? 'グレード' : 'サイズ';
			$new['ymkrf_price'] = '込み価格';
		}
	}

	/* IH・コンロの一覧（2026/09/22 ユーザー指示
	   「グレードは不要。商品名、写真、メーカー、価格、公開か未公開か、展示店舗、日付の順に」） */
	if ( $cat === 'cooktop' ) {

		$out = array();
		if ( isset( $new['cb'] ) ) $out['cb'] = $new['cb'];

		$out['title']                 = '商品名';
		$out['ymkrf_model']           = '型番';
		$out['ymkrf_thumb']           = '写真';
		$out['taxonomy-ymkrf_maker']  = 'メーカー';
		/* 見出しは「価格」だけにしました（2026/09/24 ユーザー指示
		   「入替工事込の価格 を価格に」）。中身はこれまでどおり込み価格です。 */
		$out['ymkrf_price']           = '価格';
		$out['ymkrf_state']           = '公開';
		$out['taxonomy-ymkrf_shop']   = '展示店舗';
		$out['date']                  = '日付';

		return $out;
	}

	/* 水まわり4点セットの一覧（2026/09/25 ユーザー指示
	   「グレードとメーカー、展示店舗不要。キッチン、バス、トイレ、洗面台の
	     それぞれの商品名出して。あと総額と、値引き値段と、パックにした値段だして」）

	   プラン1件＝4点の組み合わせなので、ふつうの商品の列では中身が見えません。
	   えらんである4つの商品名と、3つの金額を並べます。 */
	if ( $cat === YMKRF_P4_CAT ) {

		$out = array();
		if ( isset( $new['cb'] ) ) $out['cb'] = $new['cb'];

		$out['title'] = 'プラン名';
		foreach ( ymkrf_p4_parts() as $part => $p ) {
			$out[ 'ymkrf_p4_' . $part ] = $p[0];
		}
		$out['ymkrf_p4_was'] = '総額';
		$out['ymkrf_p4_off'] = '値引き';
		$out['ymkrf_p4_now'] = 'パック価格';
		$out['ymkrf_state']  = '公開';
		$out['date']         = '日付';

		return $out;
	}

	return $new;
} );

/* 商品一覧の左から「順序 → グレード → 商品名」の順にします
   （2026/10/14 ユーザー指示「タイトルの前にグレードを。グレードの前に、順序番号追加して」）。
   順序は、ドラッグで並べかえたときの番号（menu_order）です。
   上の列づくりが終わったあとで、並びだけを入れかえています。 */
add_filter( 'manage_ymkrf_product_posts_columns', function ( $cols ) {

	$out = array();
	if ( isset( $cols['cb'] ) ) $out['cb'] = $cols['cb'];
	$out['ymkrf_order'] = '順序';

	/* 並び：順序 → 商品名 → 写真 → メーカー → グレード → …
	   （2026/10/14 ユーザー指示「タイトルの次にメーカー」「タイトルをグレードの前に」
	     「写真をタイトルの後ろに」） */
	foreach ( $cols as $k => $v ) {
		if ( $k === 'cb' || $k === 'ymkrf_grade' || $k === 'taxonomy-ymkrf_maker' || $k === 'ymkrf_thumb' ) continue;
		$out[ $k ] = $v;

		if ( $k === 'title' ) {
			if ( isset( $cols['ymkrf_thumb'] ) )          $out['ymkrf_thumb']          = $cols['ymkrf_thumb'];
			if ( isset( $cols['taxonomy-ymkrf_maker'] ) ) $out['taxonomy-ymkrf_maker'] = $cols['taxonomy-ymkrf_maker'];
			if ( isset( $cols['ymkrf_grade'] ) )          $out['ymkrf_grade']          = $cols['ymkrf_grade'];
		}
	}
	/* 商品名の列がないとき（念のため）はグレードを最後に */
	foreach ( array( 'ymkrf_thumb', 'taxonomy-ymkrf_maker', 'ymkrf_grade' ) as $k ) {
		if ( isset( $cols[ $k ] ) && ! isset( $out[ $k ] ) ) $out[ $k ] = $cols[ $k ];
	}
	return $out;
}, 50 );

/* 「順序」の見出しを押すと、順序の番号で並べかえられるようにします
   （2026/10/14 ユーザー指示「順序も順番換えられるようにして」） */
add_filter( 'manage_edit-ymkrf_product_sortable_columns', function ( $cols ) {
	$cols['ymkrf_order'] = array( 'ymkrf_order', false );   /* はじめは小さい順 */
	return $cols;
}, 50 );

/* 一覧の上に「メーカーでしぼる」選択を出します
   （2026/10/14 ユーザー指示「メーカーで選択できるようにして」） */
add_action( 'restrict_manage_posts', function ( $post_type ) {
	if ( $post_type !== 'ymkrf_product' ) return;
	if ( ! taxonomy_exists( 'ymkrf_maker' ) ) return;
	$now = isset( $_GET['ymkrf_maker'] ) ? sanitize_title( wp_unslash( $_GET['ymkrf_maker'] ) ) : '';
	wp_dropdown_categories( array(
		'taxonomy'        => 'ymkrf_maker',
		'name'            => 'ymkrf_maker',
		'value_field'     => 'slug',
		'selected'        => $now,
		'show_option_all' => 'すべてのメーカー',
		'hide_empty'      => true,
		'hierarchical'    => true,
		'orderby'         => 'name',
	) );
}, 20 );

/* キッチンの全商品の「取っ手」の見出しに、「取っ手」と入れておきます（1回だけ）
   （2026/10/14 ユーザー指示「キッチン、取っ手の箇所、空白になっているので、
     全てのキッチンの商品、取っ手と入れて」）
   ・すでに何か入っている商品は、そのままにします
   ・下書き・非公開の商品にも入れます */
add_action( 'init', function () {
	if ( get_option( 'ymkrf_hlbl_ver' ) === '1' ) return;
	if ( ! taxonomy_exists( 'ymkrf_product_cat' ) ) return;

	$ids = get_posts( array(
		'post_type'      => 'ymkrf_product',
		'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'tax_query'      => array( array(
			'taxonomy' => 'ymkrf_product_cat',
			'field'    => 'slug',
			'terms'    => 'kitchen',
		) ),
	) );
	$n = 0;
	foreach ( (array) $ids as $id ) {
		if ( trim( (string) get_post_meta( $id, '_ymkrf_lbl_handles', true ) ) !== '' ) continue;
		update_post_meta( $id, '_ymkrf_lbl_handles', '取っ手' );
		$n++;
	}
	update_option( 'ymkrf_hlbl_ver', '1', false );
	update_option( 'ymkrf_hlbl_n', count( (array) $ids ) . '件中 ' . $n . '件に入れました', false );
}, 30 );

/* 2026/10/14 の調べもので書き出した一時ファイルを消します（1回だけ） */
add_action( 'init', function () {
	if ( get_option( 'ymkrf_kcolor_report' ) === '2' ) return;
	$f = WP_CONTENT_DIR . '/ymkrf-kitchen-colors.json';
	if ( file_exists( $f ) ) @unlink( $f );
	update_option( 'ymkrf_kcolor_report', '2', false );
}, 31 );

/* 登録ずみの標準仕様のうち、名前に「水栓」が入っているものは
   「写真を切りとらず全体を見せる」にチェックを入れておきます（1回だけ。2026/10/19 ユーザー指示「水栓とかは全体写してほしい」）。
   ほかの写真は、登録画面で必要なものだけチェックしてください */
add_action( 'init', function () {
	if ( get_option( 'ymkrf_spec_whole_ver' ) === '1' ) return;
	if ( ! post_type_exists( 'ymkrf_product' ) ) return;
	$ids = get_posts( array( 'post_type' => 'ymkrf_product', 'post_status' => 'any', 'posts_per_page' => -1,
	                         'fields' => 'ids', 'no_found_rows' => true ) );
	$n = 0;
	foreach ( (array) $ids as $id ) {
		$rows = get_post_meta( $id, '_ymkrf_specs', true );
		if ( ! is_array( $rows ) || ! $rows ) continue;
		$ch = false;
		foreach ( $rows as $i => $r ) {
			if ( ! is_array( $r ) ) continue;
			if ( mb_strpos( (string) ( $r['name'] ?? '' ), '水栓' ) !== false && empty( $r['whole'] ) ) {
				$rows[ $i ]['whole'] = '1'; $ch = true; $n++;
			}
		}
		if ( $ch ) update_post_meta( $id, '_ymkrf_specs', $rows );
	}
	update_option( 'ymkrf_spec_whole_ver', '1', false );
	update_option( 'ymkrf_spec_whole_n', $n, false );
}, 31 );

/* 一覧の検索で、メーカー名・グレードでも見つかるようにします
   （2026/10/14 ユーザー指示「商品を検索の場所、メーカー名やグレードでも検索できるようにしておいて」）

   ・言葉をスペースで区切ると、すべてに当てはまるものだけが出ます
     （例：「LIXIL Fグレード」「パナソニック S」）
   ・言葉ごとに、商品名（題名）・本文・メーカー名・グレード・商品名の欄 のどれかに入っていれば当たりです
   ・メーカーはカタカナでも英字でも見つかります（パナソニック／Panasonic など）
   ・グレードは「F」「Fグレード」「ｆ」どれでも同じです（このときはグレードだけを見ます）。
     1文字・記号だけのときは、ぴったり同じものだけにします（S で SS が出ないように） */
function ymkrf_product_search_maker_alias() {
	return array(
		'パナソニック' => 'panasonic', 'ぱなそにっく' => 'panasonic',
		'リクシル'     => 'lixil',     'りくしる'     => 'lixil',
		'トートー'     => 'toto',      'とーとー'     => 'toto', 'トート' => 'toto',
		'クリナップ'   => 'cleanup',   'くりなっぷ'   => 'cleanup',
		'タカラ'       => 'takara',    'たから'       => 'takara',
		'ノーリツ'     => 'noritz',    'のーりつ'     => 'noritz',
		'リンナイ'     => 'rinnai',    'りんない'     => 'rinnai',
		'三菱'         => 'mitsubishi', 'みつびし'    => 'mitsubishi', 'ミツビシ' => 'mitsubishi',
		'トクラス'     => 'toclas',    'ハウステック' => 'housetec',
		'イトーキ'     => 'itoki',     'ダイキン'     => 'daikin', '日立' => 'hitachi',
	);
}

add_filter( 'posts_search', function ( $search, $q ) {

	if ( ! is_admin() || ! $q->is_main_query() ) return $search;
	if ( $search === '' || $q->get( 'post_type' ) !== 'ymkrf_product' ) return $search;

	$s = trim( (string) $q->get( 's' ) );
	if ( $s === '' ) return $search;

	global $wpdb;

	/* メーカーの一覧（名前とスラッグ）を先に取っておきます */
	$makers = get_terms( array( 'taxonomy' => 'ymkrf_maker', 'hide_empty' => false ) );
	if ( is_wp_error( $makers ) ) $makers = array();
	$alias  = ymkrf_product_search_maker_alias();

	$words = preg_split( '/[\s　]+/u', $s, -1, PREG_SPLIT_NO_EMPTY );
	$and   = array();

	foreach ( $words as $w ) {

		$like = '%' . $wpdb->esc_like( $w ) . '%';
		$or   = array();

		/* 題名・本文・抜粋・商品名の欄（型番が題名の分類があるため） */
		$or[] = $wpdb->prepare(
			"{$wpdb->posts}.post_title LIKE %s OR {$wpdb->posts}.post_content LIKE %s OR {$wpdb->posts}.post_excerpt LIKE %s
			 OR EXISTS ( SELECT 1 FROM {$wpdb->postmeta} ymkps WHERE ymkps.post_id = {$wpdb->posts}.ID
			             AND ymkps.meta_key = '_ymkrf_name' AND ymkps.meta_value LIKE %s )",
			$like, $like, $like, $like );

		/* メーカー名（大文字・小文字、全角・半角、カタカナ読みをそろえて見ます） */
		$wn  = function_exists( 'mb_convert_kana' ) ? mb_convert_kana( $w, 'as', 'UTF-8' ) : $w;
		$wl  = mb_strtolower( $wn, 'UTF-8' );
		$tts = array();
		foreach ( $makers as $t ) {
			$hit = ( mb_stripos( $t->name, $wn, 0, 'UTF-8' ) !== false )
			    || ( stripos( $t->slug, $wl ) !== false );
			if ( ! $hit ) {
				foreach ( $alias as $kana => $slug ) {
					if ( mb_strpos( $kana, $wn, 0, 'UTF-8' ) === 0 && mb_strlen( $wn, 'UTF-8' ) >= 2
					     && stripos( $t->slug, $slug ) !== false ) { $hit = true; break; }
				}
			}
			if ( $hit ) $tts[] = (int) $t->term_taxonomy_id;
		}
		if ( $tts ) {
			$or[] = "EXISTS ( SELECT 1 FROM {$wpdb->term_relationships} ymkpt
			                  WHERE ymkpt.object_id = {$wpdb->posts}.ID
			                    AND ymkpt.term_taxonomy_id IN ( " . implode( ',', $tts ) . " ) )";
		}

		/* グレード */
		$g = preg_replace( '/(グレード|ぐれーど|タイプ)$/u', '', $wn );
		$g = trim( $g );
		if ( $g !== '' ) {
			if ( preg_match( '/^(SSS|SS|S|A|B|C|D|E|F|G|H|I|J)$/i', $g ) ) {
				$G = strtoupper( $g );
				/* 「F」「SS」だけのときはグレードとしてだけ見ます
				   （題名の英字に当たって、関係ない商品がたくさん出てしまうため） */
				$or = array();
				$or[] = $wpdb->prepare(
					"EXISTS ( SELECT 1 FROM {$wpdb->postmeta} ymkpg WHERE ymkpg.post_id = {$wpdb->posts}.ID
					          AND ymkpg.meta_key = '_ymkrf_grade'
					          AND UPPER( TRIM( ymkpg.meta_value ) ) IN ( %s, %s ) )",
					$G, $G . 'グレード' );
			} else {
				$or[] = $wpdb->prepare(
					"EXISTS ( SELECT 1 FROM {$wpdb->postmeta} ymkpg WHERE ymkpg.post_id = {$wpdb->posts}.ID
					          AND ymkpg.meta_key = '_ymkrf_grade' AND ymkpg.meta_value LIKE %s )",
					'%' . $wpdb->esc_like( $g ) . '%' );
			}
		}

		$and[] = '( ' . implode( ' OR ', $or ) . ' )';
	}

	if ( ! $and ) return $search;

	/* 下書き・非公開も一覧の検索では出すのが WordPress のふつうなので、状態の条件はそのままです */
	return ' AND ( ' . implode( ' AND ', $and ) . ' ) ';
}, 20, 2 );

/* 選択欄の「すべてのメーカー」は値が 0 になるので、そのときはしぼりません */
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() ) return;
	if ( $q->get( 'post_type' ) !== 'ymkrf_product' ) return;
	if ( isset( $_GET['ymkrf_maker'] ) && (string) $_GET['ymkrf_maker'] === '0' ) {
		$q->set( 'ymkrf_maker', '' );
	}
} );

add_action( 'manage_ymkrf_product_posts_custom_column', function ( $col, $post_id ) {
	if ( $col !== 'ymkrf_order' ) return;
	/* 「順序」にはグレードのアルファベットを出します（2026/10/27 ユーザー「ダッシュボードの一覧、順序にグレードのアルファベットにして」）。
	   グレードの無い商品（コンロ・IH など）は、これまでどおり番号です */
	$g = trim( (string) get_post_meta( $post_id, '_ymkrf_grade', true ) );
	if ( $g !== '' ) {
		if ( preg_match( '/premium|プレミアム/iu', $g ) ) {
			echo '<b style="font-size:11px">プレミアム</b>';
		} else {
			echo '<b>' . esc_html( preg_replace( '/\s*グレード$/u', '', $g ) ) . '</b>';
		}
		return;
	}
	$n = (int) get_post_field( 'menu_order', $post_id );
	echo $n ? '<b>' . (int) $n . '</b>' : '<span style="color:#a7aaad">—</span>';
}, 10, 2 );

add_action( 'admin_head-edit.php', function () {
	$s = get_current_screen();
	if ( ! $s || $s->post_type !== 'ymkrf_product' ) return;
	echo '<style>
	  .wp-list-table .column-ymkrf_order{width:4.6em;text-align:center}
	  .wp-list-table td.column-ymkrf_order{font-size:14px}
	  .wp-list-table .column-ymkrf_grade{width:7em}
	</style>';
} );

add_action( 'manage_ymkrf_product_posts_custom_column', function ( $col, $post_id ) {
	/* 型番（2026/09/22 追加）。IH・コンロの一覧で使います */
	if ( $col === 'ymkrf_model' ) {
		$mo = (string) get_post_meta( $post_id, '_ymkrf_model', true );
		echo $mo !== '' ? esc_html( $mo ) : '<span style="color:#a7aaad">—</span>';
	}
	/* 公開か未公開か（2026/09/22 追加）。IH・コンロの一覧で使います */
	if ( $col === 'ymkrf_state' ) {
		$st = get_post_status( $post_id );
		$d  = array(
			'publish' => array( '公開',   '#0a6b2d' ),
			'draft'   => array( '下書き', '#b26a00' ),
			'pending' => array( '確認待ち', '#b26a00' ),
			'private' => array( '非公開', '#b32d2e' ),
			'future'  => array( '予約',   '#2b5f86' ),
		);
		$one = isset( $d[ $st ] ) ? $d[ $st ] : array( $st, '#6b615c' );
		printf( '<span style="color:%s;font-weight:700">%s</span>',
			esc_attr( $one[1] ), esc_html( $one[0] ) );
	}
	if ( $col === 'ymkrf_thumb' ) {
		echo has_post_thumbnail( $post_id )
			? get_the_post_thumbnail( $post_id, array( 70, 70 ) )
			: '<span style="color:#c00">未設定</span>';
	}
	if ( $col === 'ymkrf_kind' ) {
		/* 給湯器の種類（キャッチコピーの欄に入っています） */
		$k = get_post_meta( $post_id, '_ymkrf_catch', true );
		echo $k ? esc_html( $k ) : '<span style="color:#c00">未設定</span>';
	}
	/* 補助金（国の補助金）。〇か—だけの、せまい列です。
	   対象にすると、商品ページに「補助金適用」と出ます。

	   ※福井県・石川県の補助金の列もいちど作りましたが、
	     ユーザー指示（2026/09/01）で外しました。 */
	if ( $col === 'ymkrf_hojo_k' ) {
		$v = get_post_meta( $post_id, '_ymkrf_hojo', true );
		if ( $v === '対象' ) {
			echo '<span style="color:#0a6b2d;font-size:17px;font-weight:700" title="補助金適用">〇</span>';
		} elseif ( $v === '対象外' ) {
			echo '<span style="color:#c7c7c7" title="対象外">—</span>';
		} else {
			echo '<span style="color:#c00;font-size:11px" title="まだ入っていません">未</span>';
		}
	}

	/* 在庫（社内用）。Gドライブの在庫確認シートを写したものです */
	if ( $col === 'ymkrf_stock' ) {
		$v = get_post_meta( $post_id, '_ymkrf_stock', true );
		$d = get_post_meta( $post_id, '_ymkrf_stockdate', true );
		if ( $v === '' || $v === null ) {
			echo '<span style="color:#a7aaad">—</span>';
		} else {
			$n = (int) $v;
			$c = $n >= 4 ? '#0a6b2d' : '#c00';
			echo '<strong style="color:' . $c . '">' . esc_html( number_format( $n ) ) . '台</strong>';
			if ( $d ) echo '<br><small style="color:#a7aaad">' . esc_html( $d ) . '現在</small>';
		}
	}
	if ( $col === 'ymkrf_stockshop' ) {
		$v = get_post_meta( $post_id, '_ymkrf_stockshop', true );
		echo $v
			? '<small>' . esc_html( str_replace( '／', ' / ', $v ) ) . '</small>'
			: '<span style="color:#a7aaad">—</span>';
	}
	if ( $col === 'ymkrf_grade' ) {
		/* 分類でしぼった一覧で、グレードの無い分類（レンジフードなど）は「サイズ」を出す（2026/12/09） */
		$ymkrf_lc = isset( $_GET['ymkrf_product_cat'] ) ? sanitize_title( wp_unslash( $_GET['ymkrf_product_cat'] ) ) : '';   /* phpcs:ignore */
		if ( $ymkrf_lc !== '' && $ymkrf_lc !== 'boiler' && ! ymkrf_product_is_pack_cat( $ymkrf_lc ) && ! in_array( $ymkrf_lc, ymkrf_pack_cats(), true ) ) {
			$sz = trim( (string) get_post_meta( $post_id, '_ymkrf_size2', true ) );
			echo $sz !== '' ? esc_html( $sz ) : '<span style="color:#a7aaad">—</span>';
		} else {
		$g = get_post_meta( $post_id, '_ymkrf_grade', true );
		echo $g ? esc_html( $g ) : '<span style="color:#c00">未設定</span>';
		}
	}
	if ( $col === 'ymkrf_price' ) {
		$t = (int) get_post_meta( $post_id, '_ymkrf_total', true );
		echo $t ? esc_html( number_format( $t ) ) . ' 円' : '—';
	}

	/* ---- 水まわり4点セット（2026/09/25 ユーザー指示）---- */
	if ( strpos( $col, 'ymkrf_p4_' ) === 0 ) {

		$key = substr( $col, 9 );   /* kitchen / bathroom / toilet / lavatory / was / off / now */

		/* 3つの金額 */
		if ( in_array( $key, array( 'was', 'off', 'now' ), true ) ) {

			/* 通常価格は、そのつど4点の合計から出します
			   （2026/09/25 ユーザー指示。商品の価格を直したら、すぐ効くように） */
			$was = function_exists( 'ymkrf_p4_sum' ) ? (int) ymkrf_p4_sum( $post_id ) : 0;
			if ( ! $was ) $was = (int) get_post_meta( $post_id, '_ymkrf_p4was', true );
			$now = (int) get_post_meta( $post_id, '_ymkrf_p4now', true );

			if ( $key === 'was' ) {
				if ( ! $was ) {
					echo '<span style="color:#a7aaad">—</span>';
					return;
				}
				echo '<span style="color:#50575e">' . esc_html( number_format( $was ) ) . ' 円</span>';
				echo '<span style="display:block;color:#8c8f94;font-size:11.5px">4点の合計</span>';
				return;
			}

			if ( $key === 'now' ) {
				echo $now
					? '<b style="color:#b32d2e;font-size:14px">' . esc_html( number_format( $now ) ) . ' 円</b>'
					: '<span style="color:#a7aaad">—</span>';
				return;
			}

			/* 値引き＝総額 − パック価格 */
			if ( $was && $now && $was < $now ) {
				echo '<b style="color:#b32d2e">要確認</b>'
				   . '<span style="display:block;color:#b32d2e;font-size:11.5px">'
				   . 'パック価格のほうが ' . esc_html( number_format( $now - $was ) )
				   . ' 円 高いです</span>';
				return;
			}
			if ( ! $was || ! $now || $was === $now ) {
				echo '<span style="color:#a7aaad">—</span>';
				return;
			}
			$off = $was - $now;
			echo '<b style="color:#0a6b2d">&minus;' . esc_html( number_format( $off ) ) . ' 円</b>';
			echo '<span style="display:block;color:#50575e;font-size:11.5px">'
			   /* 小数第1位まで出します（2026/09/25 ユーザー指示）。
			      整数だと 1% と 1.4% の差が分からなかったためです。 */
			   . esc_html( number_format( $off / $was * 100, 1 ) ) . '% お得</span>';
			return;
		}

		/* 4点それぞれの商品名 */
		$pid = (int) get_post_meta( $post_id, ymkrf_p4_key( $key ), true );
		if ( ! $pid || get_post_status( $pid ) === false ) {
			echo '<span style="color:#a7aaad">—</span>';
			return;
		}

		$name = trim( (string) get_post_meta( $pid, '_ymkrf_name', true ) );
		if ( $name === '' ) $name = get_the_title( $pid );

		$edit = get_edit_post_link( $pid );
		echo $edit
			? '<a href="' . esc_url( $edit ) . '">' . esc_html( $name ) . '</a>'
			: esc_html( $name );

		$total = (int) get_post_meta( $pid, '_ymkrf_total', true );
		if ( $total ) {
			echo '<span style="display:block;color:#50575e;font-size:11.5px">'
			   . esc_html( number_format( $total ) ) . ' 円</span>';
		}
		return;
	}
}, 10, 2 );

/* ------------------------------------------------------------
   グレードの序列

   「Jグレード」「Cグレード」「SSグレード」…という文字のままでは
   正しい順に並びません（文字の順だと C が E より先、SS が S より先に
   なってしまいます）。そこで数字に置きかえて持っておきます。
   数字が大きいほど上位のグレードです。

   同じ価格の商品が並んだとき、この数字で順番を決めます。
   （洗面化粧台の「Eグレード リジャスト」と「Cグレード K1」は
     どちらも179,800円のため、ここが無いと順番が入れかわります）
   ------------------------------------------------------------ */
if ( ! function_exists( 'ymkrf_grade_rank' ) ) :
function ymkrf_grade_rank( $text ) {
	$t = trim( (string) $text );
	if ( $t === '' ) return 999;
	if ( preg_match( '/premium|プレミアム/iu', $t ) ) return 130;
	/* 「Fグレード」でも「F」だけでも読み取れるようにしています */
	if ( preg_match( '/^(SSS|SS|S|A|B|C|D|E|F|G|H|I|J)\s*(グレード)?$/iu', $t, $m )
	     || preg_match( '/(SSS|SS|S|A|B|C|D|E|F|G|H|I|J)\s*グレード/u', $t, $m ) ) {
		$m[1] = strtoupper( $m[1] );
		$map = array( 'J' => 10, 'I' => 20, 'H' => 30, 'G' => 40, 'F' => 50, 'E' => 60,
		              'D' => 70, 'C' => 80, 'B' => 90, 'A' => 100,
		              'S' => 110, 'SS' => 120, 'SSS' => 125 );
		return isset( $map[ $m[1] ] ) ? $map[ $m[1] ] : 999;
	}
	return 999;
}
endif;

/* グレードの数字を保存しなおします（商品を保存したときに自動で走ります） */
if ( ! function_exists( 'ymkrf_update_grade_sort' ) ) :
function ymkrf_update_grade_sort( $post_id ) {
	update_post_meta( $post_id, '_ymkrf_gsort',
		ymkrf_grade_rank( get_post_meta( $post_id, '_ymkrf_grade', true ) ) );
}
endif;
add_action( 'save_post_ymkrf_product', 'ymkrf_update_grade_sort', 20 );

/* 既にある商品にも1回だけ入れます（数字を上げると、もう一度だけ走ります） */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_gsort_ver' ) === '2' ) return;
	$ids = get_posts( array(
		'post_type' => 'ymkrf_product', 'posts_per_page' => -1,
		'fields' => 'ids', 'post_status' => 'any',
	) );
	foreach ( (array) $ids as $id ) ymkrf_update_grade_sort( $id );
	update_option( 'ymkrf_gsort_ver', '2' );
} );


/* 「グレード」「込み価格」の見出しをクリックで並べ替えられるようにします */
add_filter( 'manage_edit-ymkrf_product_sortable_columns', function ( $cols ) {
	$cols['ymkrf_grade'] = 'ymkrf_grade';
	$cols['ymkrf_price'] = 'ymkrf_price';
	/* 「サイズ」を出している一覧（レンジフードなど）では、グレード順の並べかえは出さない（2026/12/09） */
	$lc = isset( $_GET['ymkrf_product_cat'] ) ? sanitize_title( wp_unslash( $_GET['ymkrf_product_cat'] ) ) : '';   /* phpcs:ignore */
	if ( $lc !== '' && ! in_array( $lc, array( 'boiler', 'ecocute', 'cooktop' ), true ) && ! ymkrf_product_is_pack_cat( $lc ) && ! in_array( $lc, ymkrf_pack_cats(), true ) ) unset( $cols['ymkrf_grade'] );
	return $cols;
} );

/**
 * 一覧の並び順。
 * ・見出しをクリックしていないときは「グレード順」
 *     J → I → H → G → F → E → D → C → B → A → S → SS → SSS → プレミアム
 *     同じグレードが2つ以上あるときは、込み価格の安い順です。
 * ・「グレード」「込み価格」の見出しをクリックしたら、その順
 * ・商品の編集画面で「並び順」に数字を入れると、その数字が優先されます
 *
 * meta_key で並べると価格が未入力の商品が一覧から消えてしまうため、
 * LEFT JOIN を自前で足しています（未入力の商品も必ず出ます）。
 */
add_filter( 'posts_clauses', function ( $clauses, $q ) {

	global $wpdb;

	/* 表示ページ側（分類ページ）からも同じ並び順を使えるようにしています。
	   'ymkrf_sort' => 'price' を付けた WP_Query が対象です。 */
	$front = ( $q->get( 'ymkrf_sort' ) === 'price' );

	if ( ! $front ) {
		if ( ! is_admin() || ! $q->is_main_query() ) return $clauses;
		if ( $q->get( 'post_type' ) !== 'ymkrf_product' ) return $clauses;
	}

	$by    = $q->get( 'orderby' );
	$order = ( strtoupper( (string) $q->get( 'order' ) ) === 'DESC' ) ? 'DESC' : 'ASC';

	if ( $front ) {
		$by = 'ymkrf_grade';   // 表示ページはいつもグレード順
		$order = 'ASC';
	} elseif ( ! $by ) {
		$by = 'ymkrf_grade';   // 見出しを押していないときの既定
		$order = 'ASC';
	} elseif ( ! in_array( $by, array( 'ymkrf_price', 'ymkrf_grade', 'ymkrf_order' ), true ) ) {
		return $clauses;       // 日付順・タイトル順などは、そのまま
	}

	/* グレードの序列（数字）と込み価格、どちらも使います */
	$clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} AS ymkrf_gs"
	                  . " ON ( ymkrf_gs.post_id = {$wpdb->posts}.ID AND ymkrf_gs.meta_key = '_ymkrf_gsort' )";
	$clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} AS ymkrf_od"
	                  . " ON ( ymkrf_od.post_id = {$wpdb->posts}.ID AND ymkrf_od.meta_key = '_ymkrf_order' )";
	$clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} AS ymkrf_ot"
	                  . " ON ( ymkrf_ot.post_id = {$wpdb->posts}.ID AND ymkrf_ot.meta_key = '_ymkrf_total' )";

	/* 並び順に数字が入っていればそれを、無ければグレードの序列を使います。

	   ★「順序」は、画面右の［投稿の属性 ＞ 順序］の数字そのもの
	     （wp_posts の menu_order）を見ます
	     （2026/09/23 ユーザー指示「順番、反映していない。
	       ダッシュボードもフロント（コンロの一覧ぺージ）も」）。
	     前は _ymkrf_order という控えのほうを見ていましたが、
	     クイック編集や一括編集で「順序」を直したときは控えが
	     書きかわらないため、順番が変わらないことがありました。
	     いまは順序そのものを見るので、どこで直しても効きます。
	     0 は「決めていない」あつかいです（前からある控えも、いちおう見ます）。 */
	$gs = "CAST( COALESCE( NULLIF( {$wpdb->posts}.menu_order, 0 ),"
	    . " NULLIF( ymkrf_od.meta_value, '' ), ymkrf_gs.meta_value, 999 ) AS SIGNED )";

	/* キッチン・お風呂・トイレ・洗面化粧台は、番号を見ずにグレード順（同じなら価格の安い順）。
	   トイレの【手洗いカウンター付】は、ひとまとまりで下に置きます（2026/09/25 の指示はそのまま）。
	   （2026/10/27 ユーザー「番号設定なしにして、ZからA最後プレミアムの順（価格が安い順）にして」） */
	$gcats = function_exists( 'ymkrf_grade_sorted_cats' ) ? ymkrf_grade_sorted_cats() : array( 'kitchen', 'bathroom', 'toilet', 'lavatory' );
	$gin   = "'" . implode( "','", array_map( 'esc_sql', $gcats ) ) . "'";
	$isg   = "EXISTS ( SELECT 1 FROM {$wpdb->term_relationships} ymkrf_gtr"
	       . " JOIN {$wpdb->term_taxonomy} ymkrf_gtt ON ymkrf_gtt.term_taxonomy_id = ymkrf_gtr.term_taxonomy_id AND ymkrf_gtt.taxonomy = 'ymkrf_product_cat'"
	       . " JOIN {$wpdb->terms} ymkrf_gt ON ymkrf_gt.term_id = ymkrf_gtt.term_id"
	       . " WHERE ymkrf_gtr.object_id = {$wpdb->posts}.ID AND ymkrf_gt.slug IN ( {$gin} ) )";
	$gs = "( CASE WHEN {$isg} THEN CAST( COALESCE( ymkrf_gs.meta_value, 999 ) AS SIGNED )"
	    . " + ( CASE WHEN {$wpdb->posts}.post_title LIKE '%手洗いカウンター付%' THEN 1000 ELSE 0 END )"
	    . " ELSE {$gs} END )";
	$pr = "CAST( COALESCE( NULLIF( ymkrf_ot.meta_value, '' ), 0 ) AS SIGNED )";

	/* エコキュートの一覧は「メーカーごと → その中は価格の安い順」にします。
	   （2026/09/01 ユーザー指示。ダッシュボードの一覧だけです）

	   ・メーカーは、エコキュートのページと同じ 三菱電機 → Panasonic の順
	     （2026/09/17 ユーザー指示。日立・ダイキンは載せないことになりました）
	   ・価格が空の商品（下書き）は、そのメーカーのいちばん下に置きます
	   ・見出しを押したときは、これまでどおりその見出しの順になります */
	$eco_list = ( ! $front && ! $q->get( 'orderby' )
		&& isset( $_GET['ymkrf_product_cat'] )
		&& sanitize_title( wp_unslash( $_GET['ymkrf_product_cat'] ) ) === 'ecocute' );

	if ( $eco_list ) {

		$mk_order = array( 'mitsubishi', 'panasonic' );
		$cases    = '';
		foreach ( $mk_order as $n => $mk ) {
			$t = get_term_by( 'slug', $mk, 'ymkrf_maker' );
			if ( $t && ! is_wp_error( $t ) ) {
				$cases .= $wpdb->prepare( ' WHEN %d THEN %d ', $t->term_id, $n );
			}
		}
		/* 表にないメーカーは、うしろにまわします。

		   ★MIN( ) で囲んでいるのが大事なところです。
		     1つの商品に「商品カテゴリ」「メーカー」「展示店舗」の行が
		     ぶらさがっているので、そのまま並べるとメーカー以外の行
		     （＝空っぽ）を見てしまい、ぜんぶ「99」になってしまいます。
		     いちばん小さい値を取れば、かならずメーカーの行が選ばれます。 */
		$mkexp = $cases ? "MIN( CASE ymkrf_mk.term_id {$cases} ELSE 99 END )" : '99';

		$clauses['join'] .= " LEFT JOIN {$wpdb->term_relationships} AS ymkrf_tr"
		                  . " ON ( ymkrf_tr.object_id = {$wpdb->posts}.ID )"
		                  . " LEFT JOIN {$wpdb->term_taxonomy} AS ymkrf_mk"
		                  . " ON ( ymkrf_mk.term_taxonomy_id = ymkrf_tr.term_taxonomy_id"
		                  . " AND ymkrf_mk.taxonomy = 'ymkrf_maker' )";

		/* 価格が空（＝0）の商品は、そのメーカーのいちばん下へ */
		$noprice = "CASE WHEN {$pr} > 0 THEN 0 ELSE 1 END";

		$clauses['groupby'] = "{$wpdb->posts}.ID";
		$clauses['orderby'] = "{$mkexp} ASC, {$noprice} ASC, {$pr} ASC, {$wpdb->posts}.post_title ASC";

		return $clauses;
	}

	if ( $by === 'ymkrf_order' ) {
		/* 「順序」の見出しを押したとき（2026/10/14）。
		   番号の入っていない商品（0）は、どちらの向きでもいちばん下にします */
		$mo = "{$wpdb->posts}.menu_order";
		$clauses['orderby'] = "CASE WHEN {$mo} = 0 THEN 1 ELSE 0 END ASC, {$mo} {$order}, {$gs} ASC, {$pr} ASC, {$wpdb->posts}.post_title ASC";
	} elseif ( $by === 'ymkrf_price' ) {
		/* 「込み価格」の見出しを押したとき */
		$clauses['orderby'] = "{$pr} {$order}, {$gs} ASC, {$wpdb->posts}.post_title ASC";
	} else {
		/* 既定＝グレード順。同じグレードが並んだら、込み価格の安い順。
		   （文字のままだと C が E より先、SS が S より先になってしまうので数字で並べます） */
		$clauses['orderby'] = "{$gs} {$order}, {$pr} ASC, {$wpdb->posts}.post_title ASC";
	}

	return $clauses;
}, 10, 2 );


/* ------------------------------------------------------------
   6-b. 左メニューの「カテゴリ別の入口」は出しません
        （2026/09/16 ユーザー指示「左側のプルダウンで出てくるカテゴリはなくす」）

        カテゴリは「商品」を押したときの画面（6-b1）でカードからえらびます。
        左メニューに同じものを並べると二重になるため、やめました。
   ------------------------------------------------------------ */


/* ============================================================
   6-b1. 「商品」を押したときの、カテゴリをえらぶ画面
   ------------------------------------------------------------
   （2026/09/16 ユーザー指示「イベント・チラシみたいにカテゴリに分けて」）

   「商品」を押すと、まずキッチン・お風呂…とカードがならびます。
   カードを押すと、そのカテゴリの商品だけが一覧で出ます。
   イベント・チラシの「お店をえらぶ画面」と同じ作りです。
   ============================================================ */

/** 商品カテゴリを、ならべたい順にそろえます */
if ( ! function_exists( 'ymkrf_product_cat_sort' ) ) :
function ymkrf_product_cat_sort( $terms ) {
	/* 商品一覧ページ（/products/）のカードと同じ順にします。
	   ここに無い分類は、うしろに付きます。 */
	/* 外壁・屋根は商品から外しました（2026/09/17 ユーザー指示） */
	/* 2026/11/03 トップページのリフォームメニューと同じ順に（ユーザー「商品の大分類は、トップページのリフォームメニューと同じにして」） */
	/* 2026/11/03 ユーザー「4点セットはキッチンの前に。その他は最後」 */
	$order = array( 'pack4', 'kitchen', 'bathroom', 'toilet', 'lavatory', 'boiler', 'oiltank', 'ecocute', 'cooktop',
	                'ventilation', 'interior', 'renovation', 'window', 'door', 'exterior', 'carport', 'storage',
	                'fence', 'outer-wall', 'repair', 'demolition', 'other' );
	usort( $terms, function ( $a, $b ) use ( $order ) {
		$ia = array_search( $a->slug, $order, true );
		$ib = array_search( $b->slug, $order, true );
		if ( $ia === false ) $ia = 900;
		if ( $ib === false ) $ib = 900;
		if ( $ia === $ib ) return strcmp( $a->slug, $b->slug );
		return $ia - $ib;
	} );
	return $terms;
}
endif;

/** カテゴリごとの件数（公開・下書きなど）を数えます */
if ( ! function_exists( 'ymkrf_product_cat_counts' ) ) :
function ymkrf_product_cat_counts() {

	$out = array( '' => array( 'pub' => 0, 'other' => 0 ) );   /* '' は「すべて」 */

	$ids = get_posts( array(
		'post_type'      => 'ymkrf_product',
		'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private' ),
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	) );
	if ( ! $ids ) return $out;

	/* どの商品がどの分類か、1回でまとめて引きます */
	$map  = array();
	$rows = wp_get_object_terms( $ids, 'ymkrf_product_cat',
		array( 'fields' => 'all_with_object_id' ) );
	if ( ! is_wp_error( $rows ) ) {
		foreach ( $rows as $r ) $map[ $r->object_id ][] = $r->slug;
	}

	foreach ( $ids as $id ) {
		$k = ( get_post_status( $id ) === 'publish' ) ? 'pub' : 'other';
		$out[''][ $k ]++;
		if ( empty( $map[ $id ] ) ) continue;
		foreach ( $map[ $id ] as $slug ) {
			if ( ! isset( $out[ $slug ] ) ) $out[ $slug ] = array( 'pub' => 0, 'other' => 0 );
			$out[ $slug ][ $k ]++;
		}
	}
	return $out;
}
endif;

/** カテゴリをえらぶ画面 */
if ( ! function_exists( 'ymkrf_product_cats_page' ) ) :
function ymkrf_product_cats_page() {

	$terms = get_terms( array(
		'taxonomy'   => 'ymkrf_product_cat',
		'hide_empty' => false,
		'parent'     => 0,
	) );
	if ( is_wp_error( $terms ) ) $terms = array();
	$terms = ymkrf_product_cat_sort( $terms );

	$count = ymkrf_product_cat_counts();

	$url = function ( $slug ) {
		return admin_url( 'edit.php?post_type=ymkrf_product'
			. ( $slug ? '&ymkrf_product_cat=' . rawurlencode( $slug ) : '' ) );
	};

	/* カードまるごとがリンクです。押すと、その分類の商品一覧が開きます。 */
	$card = function ( $name, $slug, $note = '' ) use ( $url, $count ) {
		$c = isset( $count[ $slug ] ) ? $count[ $slug ] : array( 'pub' => 0, 'other' => 0 );
		?>
		<a class="ymkrf-pc__card<?php echo $slug ? ' ymkrf-pc__card--cat' : ' ymkrf-pc__card--all'; ?>"
		   href="<?php echo esc_url( $url( $slug ) ); ?>">
		  <span class="ymkrf-pc__name"><?php echo esc_html( $name ); ?></span>
		  <?php if ( $note ) : ?><span class="ymkrf-pc__note"><?php echo esc_html( $note ); ?></span><?php endif; ?>
		  <span class="ymkrf-pc__cnt">
		    <?php if ( $c['pub'] ) : ?>
		      <span class="ymkrf-pc__pub">公開中 <?php echo (int) $c['pub']; ?>件</span>
		    <?php else : ?>
		      <span class="ymkrf-pc__zero">公開中の商品なし</span>
		    <?php endif; ?>
		    <?php if ( $c['other'] ) : ?>
		      <span class="ymkrf-pc__other">ほか <?php echo (int) $c['other']; ?>件（下書き・非公開）</span>
		    <?php endif; ?>
		  </span>
		</a>
		<?php
	};
	?>
	<div class="wrap ymkrf-pc">
	  <h1>商品</h1>

	  <h2 class="ymkrf-pc__h2">カテゴリからえらぶ</h2>
	  <div class="ymkrf-pc__grid">
	    <?php foreach ( $terms as $t ) $card( $t->name, $t->slug ); ?>
	  </div>

	  <h2 class="ymkrf-pc__h2">まとめて見る</h2>
	  <div class="ymkrf-pc__grid">
	    <?php $card( 'すべての商品', '', 'カテゴリを分けずに、ぜんぶ見ます。' ); ?>
	  </div>

	  <p class="ymkrf-pc__foot">
	    カテゴリそのものを作る・直すときは
	    <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=ymkrf_product&page=ymkrf-product-settings' ) ); ?>">その他設定</a>
	    からどうぞ。
	  </p>
	</div>

	<style>
	  .ymkrf-pc__h2{margin:26px 0 10px;padding-left:9px;font-size:15px;
	    border-left:4px solid #fe3301;line-height:1.5}
	  .ymkrf-pc__grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(268px,1fr));gap:12px}
	  .ymkrf-pc__card{display:block;padding:13px 16px;background:#fff;border:1px solid #dcdcde;
	    border-radius:6px;text-decoration:none;color:inherit;transition:border-color .15s,box-shadow .15s}
	  .ymkrf-pc__card:hover{box-shadow:0 1px 6px rgba(0,0,0,.08)}
	  /* 「すべての商品」はオレンジ、カテゴリはグリーンで囲みます */
	  .ymkrf-pc__card--all{border-color:#fe3301;background:#fff8f5}
	  .ymkrf-pc__card--all:hover{border-color:#fe3301}
	  .ymkrf-pc__card--cat{border-color:#00782a;background:#eff8f2}
	  .ymkrf-pc__card--cat:hover{border-color:#005a1f;background:#e4f3ea}
	  .ymkrf-pc__name{display:block;font-size:15px;font-weight:700;line-height:1.4}
	  .ymkrf-pc__note{display:block;margin-top:3px;font-size:11.5px;color:#787878;line-height:1.5}
	  .ymkrf-pc__cnt{display:block;margin-top:7px;font-size:12.5px;line-height:1.6}
	  .ymkrf-pc__cnt span{display:block}
	  .ymkrf-pc__pub{color:#00782a;font-weight:700}
	  .ymkrf-pc__zero{color:#a7aaad}
	  .ymkrf-pc__other{color:#787878}
	  .ymkrf-pc__foot{margin-top:22px;font-size:13px;color:#50575e}
	</style>
	<?php
}
endif;

/* 小メニューに登録します。
   ★いちばん上に置くと、「商品」を押したときにこの画面が開きます
     （WordPress は、いちばん上の小メニューを行き先にするしくみです）。
     並べかえは 6-b2 でしています。 */
add_action( 'admin_menu', function () {
	add_submenu_page(
		'edit.php?post_type=ymkrf_product',
		'カテゴリからえらぶ', 'カテゴリからえらぶ',
		'edit_posts', 'ymkrf-product-cats', 'ymkrf_product_cats_page'
	);
}, 996 );


/* ------------------------------------------------------------
   6-b2. 左メニューの並べかた（2026/09/01 ユーザー指示）

        商品
        　キッチン（10）
        　お風呂（9）
        　…（分類の数だけ）
        　その他設定        … 商品カテゴリ／メーカー／展示店舗をまとめた画面

        ・分類は「商品」のすぐ下に並べます。商品を押してから、
          左側で登録したい分類をえらべます。
        ・いちばん上には、見えない「商品（一覧）」が残っています。
          WordPress は「商品」を押したとき、いちばん上の項目を開くしくみなので、
          消すと「商品」を押しただけでキッチンが開いてしまいます。
          そのため、配列には残したまま画面上だけ隠しています（6-b5）。
        ・ふだん触らない3つは「その他設定」にまとめました
        ・分類が増えたときのために、商品一覧の上にも切り替えを出しています（6-c2）
   ------------------------------------------------------------ */

/* 「その他設定」の画面 */
if ( ! function_exists( 'ymkrf_product_settings_page' ) ) :
function ymkrf_product_settings_page() {

	$items = array(
		array(
			'name' => '商品カテゴリ',
			'url'  => 'edit-tags.php?taxonomy=ymkrf_product_cat&post_type=ymkrf_product',
			'text' => '「キッチン」「給湯器」といった分け方そのものを作る・直す画面です。'
			        . 'ここで作った分類は、商品一覧の上の切り替えにも自動で並びます。',
		),
		array(
			'name' => 'メーカー',
			'url'  => 'edit-tags.php?taxonomy=ymkrf_maker&post_type=ymkrf_product',
			'text' => '「ノーリツ」「LIXIL」などのメーカー名を作る・直す画面です。'
			        . '「説明」に書いた文章は、商品一覧のページに出ます。',
		),
		array(
			'name' => '展示店舗',
			'url'  => 'edit-tags.php?taxonomy=ymkrf_shop&post_type=ymkrf_product',
			'text' => '「金沢野々市店」など、展示のあるお店の選択肢を作る画面です。'
			        . 'どの商品をどのお店に置いているかは、商品ごとにチェックします。',
		),
	);
	?>
	<div class="wrap">
		<h1>その他設定</h1>
		<p class="description" style="margin:6px 0 18px;font-size:13px">
			商品を登録するときに使う「えらぶ項目」を用意しておく画面です。ふだんは触りません。
		</p>
		<div style="display:grid;gap:12px;max-width:760px">
			<?php foreach ( $items as $it ) : ?>
				<div class="postbox" style="padding:16px 18px">
					<h2 style="margin:0 0 6px;font-size:15px">
						<a href="<?php echo esc_url( admin_url( $it['url'] ) ); ?>"><?php
							echo esc_html( $it['name'] ); ?></a>
					</h2>
					<p style="margin:0;color:#50575e;font-size:13px;line-height:1.8"><?php
						echo esc_html( $it['text'] ); ?></p>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
	<?php
}
endif;

add_action( 'admin_menu', function () {
	add_submenu_page(
		'edit.php?post_type=ymkrf_product',
		'その他設定',
		'その他設定',
		'manage_categories',
		'ymkrf-product-settings',
		'ymkrf_product_settings_page'
	);
}, 997 );

add_action( 'admin_menu', function () {

	global $submenu;
	$key = 'edit.php?post_type=ymkrf_product';
	if ( empty( $submenu[ $key ] ) ) return;

	$top  = array();   // カテゴリをえらぶ画面（「商品」を押したときの行き先）
	$all  = array();   // すべての商品
	$cats = array();   // カテゴリ別の入口
	$sets = array();   // その他設定
	foreach ( $submenu[ $key ] as $row ) {
		if ( ! isset( $row[2] ) ) continue;
		if ( $row[2] === 'ymkrf-product-cats' ) { $top[] = $row; continue; }
		/* 分類をつくる3つの画面は「その他設定」にまとめたので出しません */
		if ( strpos( $row[2], 'edit-tags.php' ) === 0 ) continue;
		/* 新規追加は、分類から入る形にしたので出しません */
		if ( strpos( $row[2], 'post-new.php' ) === 0 ) continue;

		if ( $row[2] === $key ) {
			/* ★この項目は消してはいけません。
			     WordPress は「商品」を押したとき、いちばん上の項目を開くしくみなので、
			     これが無いと「商品」を押しただけでキッチンが開いてしまいます。
			     見た目には要らないので、下の「6-b5」で隠しています。 */
			$all[] = $row;
		} elseif ( strpos( $row[2], 'ymkrf_product_cat=' ) !== false ) {
			$cats[] = $row;
		} else {
			$sets[] = $row;
		}
	}
	$submenu[ $key ] = array_merge( $top, $all, $cats, $sets );
}, 999 );


/* ------------------------------------------------------------
   6-b4b. 分類をえらんだとき、左メニューのその分類に色を付けます
          （2026/09/01 ユーザー指摘「給湯器をえらんでも見た目が変わらない」）

          WordPress は、URL にうしろの文字（?ymkrf_product_cat=boiler）が
          付いていると「いまここ」だと気づいてくれないので、教えてあげます。
   ------------------------------------------------------------ */
add_filter( 'submenu_file', function ( $file, $parent_file ) {

	if ( $parent_file !== 'edit.php?post_type=ymkrf_product' ) return $file;

	$slug = '';

	/* ① 一覧を分類でしぼっているとき */
	if ( ! empty( $_GET['ymkrf_product_cat'] ) ) {
		$slug = sanitize_title( wp_unslash( $_GET['ymkrf_product_cat'] ) );
	}

	/* ② 商品を1つ開いているとき（新規作成もふくむ） */
	if ( $slug === '' && isset( $GLOBALS['pagenow'] )
		&& in_array( $GLOBALS['pagenow'], array( 'post.php', 'post-new.php' ), true ) ) {

		if ( ! empty( $_GET['ymkrf_cat'] ) ) {
			$slug = sanitize_title( wp_unslash( $_GET['ymkrf_cat'] ) );
		} elseif ( ! empty( $GLOBALS['post'] ) && $GLOBALS['post']->post_type === 'ymkrf_product' ) {
			$ts = get_the_terms( $GLOBALS['post']->ID, 'ymkrf_product_cat' );
			if ( $ts && ! is_wp_error( $ts ) ) $slug = $ts[0]->slug;
		}
	}

	if ( $slug === '' ) return $file;
	return 'edit.php?post_type=ymkrf_product&ymkrf_product_cat=' . $slug;
}, 10, 2 );

/* 「いまここ」がひと目で分かるように、水色の帯を付けます */
add_action( 'admin_head', function () {
	?>
	<style>
	#menu-posts-ymkrf_product .wp-submenu li.current a,
	#menu-posts-ymkrf_product .wp-submenu a.current{
		background:#a7d8f5; color:#0a2540; border-radius:3px; font-weight:700;
	}
	#menu-posts-ymkrf_product .wp-submenu li.current a:hover,
	#menu-posts-ymkrf_product .wp-submenu a.current:hover{
		background:#8ccbf2; color:#0a2540;
	}
	</style>
	<?php
} );


/* ------------------------------------------------------------
   6-b5. 左メニューの「商品」（一覧への入口）は、画面上だけ隠します
        （2026/09/01 ユーザー指示「左のすべては不要」）

        消してしまうと「商品」を押したときにキッチンが開いてしまうので、
        中身は残したまま、見た目だけ隠しています。
   ------------------------------------------------------------ */
add_action( 'admin_footer', function () {
	?>
	<script>
	(function () {
		var ul = document.querySelector('#menu-posts-ymkrf_product .wp-submenu');
		if (!ul) return;
		var hide = [
			'a[href$="edit.php?post_type=ymkrf_product"]',
			/* 「カテゴリからえらぶ」は、左の「商品」を押せば開くので出しません */
			'a[href*="page=ymkrf-product-cats"]'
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


/* ------------------------------------------------------------
   6-b3. 商品の追加は「分類から」に統一します（2026/09/01 ユーザー指示）

        左メニューの「商品を追加」をなくし、
        キッチン・給湯器などの分類を開いてから追加する形にしました。
        分類から入ると、その分類が最初からチェックされた状態で始まるので、
        入力する欄も最初からその分類のものだけになります。
   ------------------------------------------------------------ */
add_action( 'admin_menu', function () {
	remove_submenu_page( 'edit.php?post_type=ymkrf_product', 'post-new.php?post_type=ymkrf_product' );
}, 998 );

add_action( 'admin_footer', function () {

	$s = get_current_screen();
	if ( ! $s || $s->post_type !== 'ymkrf_product' ) return;

	/* ---- 商品一覧の「新規追加」ボタン ---- */
	if ( $s->base === 'edit' ) {

		$slug = isset( $_GET['ymkrf_product_cat'] )
			? sanitize_title( wp_unslash( $_GET['ymkrf_product_cat'] ) ) : '';
		$name = '';
		if ( $slug ) {
			$t = get_term_by( 'slug', $slug, 'ymkrf_product_cat' );
			if ( $t && ! is_wp_error( $t ) ) $name = $t->name;
		}
		?>
		<script>
		(function () {
			var btn = document.querySelector('.wrap .page-title-action');
			if (!btn) return;
			var slug = <?php echo wp_json_encode( $slug ); ?>;
			var name = <?php echo wp_json_encode( $name ); ?>;

			if (slug && name) {
				btn.href = 'post-new.php?post_type=ymkrf_product&ymkrf_cat=' + encodeURIComponent(slug);
				btn.textContent = name + 'に商品を追加';
			} else {
				/* 分類を選んでいないときは、追加ボタンを出しません */
				btn.style.display = 'none';
				var p = document.createElement('p');
				p.className = 'description';
				p.style.cssText = 'margin:8px 0 0;font-size:13px';
				p.textContent = '商品を追加するときは、上の「分類」からキッチン・給湯器などをえらんでから'
				              + '「○○に商品を追加」を押してください。分類が最初から入った状態ではじめられます。';
				btn.parentNode.insertBefore(p, btn.nextSibling);
			}
		})();
		</script>
		<?php
		return;
	}

	/* ---- 新規作成のとき、分類を最初からチェックしておく ---- */
	if ( $s->base === 'post' && $s->action === 'add' ) {
		$slug = isset( $_GET['ymkrf_cat'] ) ? sanitize_title( wp_unslash( $_GET['ymkrf_cat'] ) ) : '';
		if ( ! $slug ) return;
		$t = get_term_by( 'slug', $slug, 'ymkrf_product_cat' );
		if ( ! $t || is_wp_error( $t ) ) return;
		?>
		<script>
		(function () {
			var id  = <?php echo (int) $t->term_id; ?>;
			var box = document.getElementById('ymkrf_product_catchecklist');
			if (!box) return;
			var cb = box.querySelector('input[value="' + id + '"]');
			if (!cb || cb.checked) return;
			cb.checked = true;
			/* 入力欄のしぼり込みにも知らせます */
			box.dispatchEvent(new Event('change', { bubbles: true }));
		})();
		</script>
		<?php
	}
} );



/* ------------------------------------------------------------
   6-b4. 画面上の「＋新規 → 商品」も、分類を選んでから（2026/09/01 ユーザー指示）

        黒い帯の「＋新規」から商品を作ると、分類が入らないまま
        始まってしまいます。そこで「商品」にマウスを乗せると
        キッチン・給湯器…と分類が出るようにしました。
        えらんだ分類は、最初からチェックされた状態ではじまります。
   ------------------------------------------------------------ */
add_action( 'admin_bar_menu', function ( $bar ) {

	if ( ! $bar->get_node( 'new-ymkrf_product' ) ) return;
	if ( ! current_user_can( 'edit_posts' ) ) return;

	$terms = get_terms( array(
		'taxonomy'   => 'ymkrf_product_cat',
		'hide_empty' => false,
	) );
	if ( is_wp_error( $terms ) || ! $terms ) return;

	/* 並べる順は、左メニューや商品一覧ページと同じにします */
	/* 外壁・屋根は商品から外しました（2026/09/17 ユーザー指示） */
	/* 2026/11/03 トップページのリフォームメニューと同じ順に（ユーザー「商品の大分類は、トップページのリフォームメニューと同じにして」） */
	/* 2026/11/03 ユーザー「4点セットはキッチンの前に。その他は最後」 */
	$order = array( 'pack4', 'kitchen', 'bathroom', 'toilet', 'lavatory', 'boiler', 'oiltank', 'ecocute', 'cooktop',
	                'ventilation', 'interior', 'renovation', 'window', 'door', 'exterior', 'carport', 'storage',
	                'fence', 'outer-wall', 'repair', 'demolition', 'other' );
	usort( $terms, function ( $a, $b ) use ( $order ) {
		$ia = array_search( $a->slug, $order, true );
		$ib = array_search( $b->slug, $order, true );
		if ( $ia === false ) $ia = 900;
		if ( $ib === false ) $ib = 900;
		if ( $ia === $ib ) return strcmp( $a->slug, $b->slug );
		return $ia - $ib;
	} );

	/* 「商品」そのものは、押しても進まないようにします（分類を選んでもらうため） */
	$bar->add_node( array(
		'id'     => 'new-ymkrf_product',
		'parent' => 'new-content',
		'title'  => '商品',
		'href'   => false,
		'meta'   => array( 'title' => '分類をえらんでください' ),
	) );

	foreach ( $terms as $t ) {
		$bar->add_node( array(
			'id'     => 'new-ymkrf_product-' . $t->slug,
			'parent' => 'new-ymkrf_product',
			'title'  => $t->name,
			'href'   => admin_url( 'post-new.php?post_type=ymkrf_product&ymkrf_cat=' . $t->slug ),
		) );
	}
}, 99 );



/* ------------------------------------------------------------
   6-c2. 商品一覧の上に「分類」の切り替えを出す（2026/09/01 ユーザー指示）

        左メニューに分類を並べると、分類が増えるたびに縦に長くなります。
        そこで、WordPress の「すべて｜公開済み｜ゴミ箱」と同じ行に、
        分類も横並びで出すようにしました。

        商品が1件も無い分類は出しません。
   ------------------------------------------------------------ */
add_filter( 'views_edit-ymkrf_product', function ( $views ) {

	$terms = get_terms( array(
		'taxonomy'   => 'ymkrf_product_cat',
		'hide_empty' => true,
	) );
	if ( is_wp_error( $terms ) || ! $terms ) return $views;

	/* 並べる順は、商品一覧ページ（/products/）のカードと同じ */
	/* 外壁・屋根は商品から外しました（2026/09/17 ユーザー指示） */
	/* 2026/11/03 トップページのリフォームメニューと同じ順に（ユーザー「商品の大分類は、トップページのリフォームメニューと同じにして」） */
	/* 2026/11/03 ユーザー「4点セットはキッチンの前に。その他は最後」 */
	$order = array( 'pack4', 'kitchen', 'bathroom', 'toilet', 'lavatory', 'boiler', 'oiltank', 'ecocute', 'cooktop',
	                'ventilation', 'interior', 'renovation', 'window', 'door', 'exterior', 'carport', 'storage',
	                'fence', 'outer-wall', 'repair', 'demolition', 'other' );
	usort( $terms, function ( $a, $b ) use ( $order ) {
		$ia = array_search( $a->slug, $order, true );
		$ib = array_search( $b->slug, $order, true );
		if ( $ia === false ) $ia = 900;
		if ( $ib === false ) $ib = 900;
		if ( $ia === $ib ) return strcmp( $a->slug, $b->slug );
		return $ia - $ib;
	} );

	/* 「所有」（自分が登録したもの）は、まぎらわしいので出しません。
	   一括登録で入れた商品は作った人が別扱いになり、数字に意味がないためです。
	   （2026/09/01 ユーザー指示） */
	unset( $views['mine'] );

	/* WordPress は0件の状態を出しません。
	   「下書き」「ゴミ箱」は、0件のときも出しておきます。
	   （2026/09/01 ユーザー指示。いつも同じ場所にあるほうが分かりやすいため） */
	$cnt  = wp_count_posts( 'ymkrf_product' );
	$stat = isset( $_GET['post_status'] ) ? sanitize_key( wp_unslash( $_GET['post_status'] ) ) : '';
	$plain = admin_url( 'edit.php?post_type=ymkrf_product' );

	foreach ( array( 'draft' => '下書き', 'trash' => 'ゴミ箱' ) as $k => $label ) {
		if ( ! empty( $views[ $k ] ) ) continue;
		$views[ $k ] = sprintf(
			'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
			esc_url( add_query_arg( 'post_status', $k, $plain ) ),
			$stat === $k ? ' class="current" aria-current="page"' : '',
			esc_html( $label ),
			isset( $cnt->$k ) ? (int) $cnt->$k : 0
		);
	}

	/* 並べる順をそろえます：すべて → 公開済み → 下書き → ゴミ箱 */
	$sorted = array();
	foreach ( array( 'all', 'publish', 'draft', 'trash' ) as $k ) {
		if ( isset( $views[ $k ] ) ) { $sorted[ $k ] = $views[ $k ]; unset( $views[ $k ] ); }
	}
	$views = array_merge( $sorted, $views );

	$cur  = isset( $_GET['ymkrf_product_cat'] )
		? sanitize_title( wp_unslash( $_GET['ymkrf_product_cat'] ) ) : '';
	$base = admin_url( 'edit.php?post_type=ymkrf_product' );

	/* 分類でしぼっているときは、WordPress側の「すべて」を太字にしません */
	if ( $cur !== '' ) {
		foreach ( $views as $k => $v ) {
			$views[ $k ] = str_replace( ' class="current" aria-current="page"', '', $v );
		}
	}

	$views['ymkrf-catlabel'] = '<b style="color:#1d2327">分類</b>';

	foreach ( $terms as $t ) {
		$views[ 'ymkrf-cat-' . $t->slug ] = sprintf(
			'<a href="%s"%s>%s <span class="count">(%d)</span></a>',
			esc_url( add_query_arg( 'ymkrf_product_cat', $t->slug, $base ) ),
			$cur === $t->slug ? ' class="current" aria-current="page"' : '',
			esc_html( $t->name ),
			(int) $t->count
		);
	}

	return $views;
} );


/* ------------------------------------------------------------
   6-c. 商品一覧の上に「カテゴリで絞り込む」プルダウンを出す
   ------------------------------------------------------------ */
add_action( 'restrict_manage_posts', function ( $post_type ) {
	if ( $post_type !== 'ymkrf_product' ) return;

	$tax = 'ymkrf_product_cat';
	$cur = isset( $_GET[ $tax ] ) ? sanitize_text_field( wp_unslash( $_GET[ $tax ] ) ) : '';

	wp_dropdown_categories( array(
		'taxonomy'        => $tax,
		'name'            => $tax,
		'value_field'     => 'slug',      // URLにスラッグを渡す（IDではなく）
		'show_option_all' => 'すべてのカテゴリ',
		'selected'        => $cur,
		'hierarchical'    => true,
		'hide_empty'      => false,
		'orderby'         => 'name',
		'show_count'      => true,
	) );
} );


/* ============================================================
   7. テンプレートから呼び出すための関数
   ============================================================ */
if ( ! function_exists( 'ymkrf_product_data' ) ) :
function ymkrf_product_data( $post_id = null ) {
	$post_id = $post_id ?: get_the_ID();
	$m   = function ( $k ) use ( $post_id ) { return get_post_meta( $post_id, $k, true ); };
	/* 何行でも増やせる欄。
	   古い商品や、あとから列が増えた欄でも「Undefined array key」が出ないよう、
	   定義にある列をすべて空文字で埋めてから返します。 */
	$defs = function_exists( 'ymkrf_product_repeaters' ) ? ymkrf_product_repeaters() : array();
	$rep = function ( $k ) use ( $post_id, $defs ) {
		/* カラー・取っ手の枠を「枠ごと非表示」にしたときは、ページに出しません（2026/10/16） */
		if ( get_post_meta( $post_id, '_ymkrf_fhide_' . substr( $k, 7 ), true ) === '1' ) return array();
		$v = get_post_meta( $post_id, $k, true );
		if ( ! is_array( $v ) ) return array();
		$cols = isset( $defs[ $k ]['cols'] ) ? array_keys( $defs[ $k ]['cols'] ) : array();
		if ( ! $cols ) return $v;
		$blank = array_fill_keys( $cols, '' );
		$out   = array();
		/* 「非表示」にした行は、商品ページには出しません（2026/10/16）。
		   おすすめポイントで、まとまりの見出しを持った行を隠したときは、
		   見出しをすぐ下のポイントにゆずって、まとまりごと消えないようにします */
		$carry = null;
		$ghide = false;   /* 「まとまりを非表示」の中にいるあいだは true */
		foreach ( $v as $row ) {
			if ( ! is_array( $row ) ) continue;
			$has_head = ( trim( (string) ( $row['gsub'] ?? '' ) ) !== '' || trim( (string) ( $row['gttl'] ?? '' ) ) !== '' );
			/* まとまりごと隠す：その行から、次のまとまりの見出しまでを出しません */
			if ( ! empty( $row['ghide'] ) ) { $ghide = true; $carry = null; continue; }
			if ( $ghide ) {
				if ( ! $has_head ) continue;
				$ghide = false;
			}
			if ( ! empty( $row['hide'] ) ) {
				if ( $has_head ) $carry = array( 'gsub' => (string) ( $row['gsub'] ?? '' ), 'gttl' => (string) ( $row['gttl'] ?? '' ) );
				continue;
			}
			if ( $carry ) {
				if ( ! $has_head ) $row = array_merge( $row, $carry );
				$carry = null;
			}
			$out[] = array_merge( $blank, $row );
		}
		return $out;
	};
	$terms = function ( $tax ) use ( $post_id ) {
		$t = get_the_terms( $post_id, $tax );
		return ( $t && ! is_wp_error( $t ) ) ? $t : array();
	};

	$work = (int) $m( '_ymkrf_work' );
	$item = (int) $m( '_ymkrf_item' );

	/* 「タイプ」を付けるかどうかは分類で変わるので、先に分類を出しておきます */
	$cats = $terms( 'ymkrf_product_cat' );
	$cat1 = $cats ? $cats[0]->slug : '';

	return array(
		'catch'    => $m( '_ymkrf_catch' ),
		'grade'    => ymkrf_grade_label( $m( '_ymkrf_grade' ), $cat1 ),
		'name'     => $m( '_ymkrf_name' ) ?: get_the_title( $post_id ),
		/* 型＋サイズ（2026/12/09 サイズの欄を足した） */
		'size'     => trim( $m( '_ymkrf_size' ) . ( $m( '_ymkrf_size2' ) !== '' ? ' ' . $m( '_ymkrf_size2' ) : '' ) ),
		/* IH・コンロで使います（2026/09/22 追加） */
		'model'    => $m( '_ymkrf_model' ),
		/* 種類（ガスコンロ／IHクッキングヒーター）。
		   商品名の上に小さく出します（2026/09/24 ユーザー指示
		   「種類を商品名の上に小さく載せて」） */
		'ihtype'   => $m( '_ymkrf_ihtype' ),
		/* 手で書く商品説明（サイズ・質量など）。商品写真の下に出ます
		   （2026/09/24 ユーザー指示） */
		'desc'     => $m( '_ymkrf_desc' ),
		'list'     => (int) $m( '_ymkrf_list' ),
		'sub'      => $m( '_ymkrf_sub' ),
		'work'     => $work,
		'item'     => $item,
		'total'    => $work + $item,
		'days'     => $m( '_ymkrf_days' ),
		'daystext' => $m( '_ymkrf_daystext' ),
		'points'   => array_values( array_filter( array( $m('_ymkrf_pt1'), $m('_ymkrf_pt2'), $m('_ymkrf_pt3') ) ) ),
		'caution'  => $m( '_ymkrf_caution' ),
		'warranty' => $m( '_ymkrf_warranty' ),   /* エコキュートの保証（2026/12/18） */
		/* 給湯器・エコキュートの基本仕様（2026/09/01 追加） */
		'dim'      => $m( '_ymkrf_dim' ),
		'dim2'     => $m( '_ymkrf_dim2' ),   /* エコキュートのヒートポンプユニット（2026/12/18） */
		'weight'   => $m( '_ymkrf_weight' ),
		'exterior' => $m( '_ymkrf_exterior' ),
		'pressure' => $m( '_ymkrf_pressure' ),
		'power'    => $m( '_ymkrf_power' ),
		'powerunit'=> $m( '_ymkrf_power_unit' ),
		/* エコキュートの基本仕様（2026/09/01 追加） */
		'tank'      => $m( '_ymkrf_tank' ),
		'people'    => $m( '_ymkrf_people' ),
		'accessory' => $m( '_ymkrf_accessory' ),
		'remote'    => $m( '_ymkrf_remote' ),
		'hojo'      => $m( '_ymkrf_hojo' ),
		'images'   => $rep( '_ymkrf_images' ),
		'colors'   => $rep( '_ymkrf_colors' ),
		'tops'     => $rep( '_ymkrf_tops' ),
		'sinks'    => $rep( '_ymkrf_sinks' ),
		'c4'       => $rep( '_ymkrf_c4' ),
		'c5'       => $rep( '_ymkrf_c5' ),
		'c6'       => $rep( '_ymkrf_c6' ),
		/* 7〜12枠目も、ページに出るようにしました（2026/10/14） */
		'c7'       => $rep( '_ymkrf_c7' ),
		'c8'       => $rep( '_ymkrf_c8' ),
		'c9'       => $rep( '_ymkrf_c9' ),
		'c10'      => $rep( '_ymkrf_c10' ),
		'c11'      => $rep( '_ymkrf_c11' ),
		'c12'      => $rep( '_ymkrf_c12' ),
		'handles'  => $rep( '_ymkrf_handles' ),
		'specs'    => $rep( '_ymkrf_specs' ),
		'speclist' => $rep( '_ymkrf_speclist' ),
		'features' => $rep( '_ymkrf_features' ),
		/* 気をつけたいこと（2026/09/23 追加） */
		'notes'    => $rep( '_ymkrf_notes' ),
		'remotes'  => $rep( '_ymkrf_remotes' ),   /* エコキュートのリモコン（2026/12/18） */
		'options'  => $rep( '_ymkrf_options' ),
		'works'    => $rep( '_ymkrf_works' ),
		'makers'   => $terms( 'ymkrf_maker' ),
		'cats'     => $cats,
		'shops'    => $terms( 'ymkrf_shop' ),
	);
}
endif;

/**
 * 商品代＋標準工事費の内訳（カテゴリごと）。
 *
 * 一覧ページ（taxonomy-ymkrf_product_cat.php）と
 * 商品ページ（single-ymkrf_product.php）の両方から使うので、
 * ここ1か所にまとめています。直すときはここだけ直せば両方に効きます。
 *
 *   label    … 標準工事費の見出し
 *   price    … 標準工事費（円）
 *   note     … 下に出す説明
 *   note2    … さらに小さい但し書き
 *   itemsttl … 工事の一覧の見出し（| はスマホでの改行位置）
 *   items    … name … 工事名／sub … 説明（省略可）／icon … ymkrf_work_icon() の名前
 */
if ( ! function_exists( 'ymkrf_pointnote' ) ) :
function ymkrf_pointnote( $slug ) {
	$d = array(
		'kitchen' => array(
				'label' => 'キッチンの標準工事費',
				'price' => 240000,
				'note'  => 'キッチンの標準工事費は、どの機種も一律同価格です。',
				/* note の下に、さらに小さく出す但し書き */
				'note2' => '※お家の形状により追加がかかる場合は、お見積りの際に詳細をお伝えさせていただきます。',
				/* | は「スマホではここで改行」の目印です */
				'itemsttl' => 'リフォームヤマキシの|標準工事費にふくまれる工事',
				/* name … 工事名／sub … 説明（省略可）／icon … 下の ymkrf_work_icon() の名前 */
				'items' => array(
					array( 'name' => '既存流し台解体撤去工事', 'icon' => 'hammer',
					       'sub'  => '古いキッチンの撤去にかかる工事' ),
					array( 'name' => '養生工事',             'icon' => 'sheet',
					       'sub'  => '床・壁・下地を保護します' ),
					array( 'name' => '産業廃棄物処理運輸工事', 'icon' => 'truck',
					       'sub'  => '撤去した古いキッチンを廃棄処分するためにかかる費用' ),
					array( 'name' => '水道工事',             'icon' => 'water',
					       'sub'  => '給水・給湯・排水' ),
					array( 'name' => '電気工事',             'icon' => 'bolt',
					       'sub'  => '設備機器の配線接続等' ),
					array( 'name' => 'ガス配管変更工事',     'icon' => 'flame',
					       'sub'  => 'ガスコンロを使うための配管工事' ),
					array( 'name' => 'キッチンパネル設置工事', 'icon' => 'grid',
					       'sub'  => 'キッチンパネル部材費込み施工いたします' ),
					array( 'name' => '下地工事',             'icon' => 'wall',
					       'sub'  => '大工工事。キッチンパネル設置面の補修、補強' ),
					array( 'name' => 'システムキッチン取付設置', 'icon' => 'kitchen',
					       'sub'  => '新しいシステムキッチンの取り付け・設置' ),
					array( 'name' => 'シロッコファン取付工事', 'icon' => 'fan',
					       'sub'  => 'シロッコファンの取付工事' ),
				),
		),
		'bathroom' => array(
				'label' => 'お風呂の標準工事費',
				'price' => 370000,
				'note'  => 'お風呂の標準工事費は、どの機種も一律同価格です。',
				'note2' => '※お家の形状により追加がかかる場合は、お見積りの際に詳細をお伝えさせていただきます。',
				'itemsttl' => 'リフォームヤマキシの|標準工事費にふくまれる工事',
				'items' => array(
					array( 'name' => '既存ユニットバス解体撤去工事', 'icon' => 'hammer',
					       'sub'  => '古い浴槽の撤去にかかる工事' ),
					array( 'name' => '産業廃棄物処理運搬工事', 'icon' => 'truck',
					       'sub'  => '撤去した浴槽などを廃棄処分するためにかかる費用' ),
					array( 'name' => '水道工事',       'icon' => 'water',
					       'sub'  => '給水・給湯・排水' ),
					array( 'name' => '電気工事',       'icon' => 'bolt',
					       'sub'  => '配線' ),
					array( 'name' => '木工事',         'icon' => 'saw',
					       'sub'  => '脱衣所の壁下地をつくる工事' ),
					array( 'name' => 'ユニットバス組立設置', 'icon' => 'bath',
					       'sub'  => '' ),
					array( 'name' => '浴室壁面造作・内装工事', 'icon' => 'wall',
					       'sub'  => '脱衣場側の壁面の造作と、クロス・サニタリーボードなどの内装' ),
					array( 'name' => '換気扇取付工事', 'icon' => 'fan',
					       'sub'  => '換気扇の取り付け工事' ),
					array( 'name' => '浴室ドア枠造作工事', 'icon' => 'door',
					       'sub'  => '浴室のドア枠を造作します' ),
				),
		),
		'toilet' => array(
				'label' => 'トイレの標準工事費',
				'price' => 38000,
				'note'  => 'トイレの標準工事費は38,000円（税込）です。手洗いカウンター付きは53,000円（税込）になります。',
				'note2' => '※お家の形状により追加がかかる場合は、お見積りの際に詳細をお伝えさせていただきます。',
				'itemsttl' => 'リフォームヤマキシの|標準工事費にふくまれる工事',
				'items' => array(
					array( 'name' => '既存トイレ解体撤去工事', 'icon' => 'hammer',
					       'sub'  => '古い便器・便座の取り外しと撤去にかかる工事' ),
					array( 'name' => '水道工事',   'icon' => 'water',
					       'sub'  => '給水・排水' ),
					array( 'name' => 'トイレ設置工事', 'icon' => 'toilet',
					       'sub'  => '新しい便器・便座の取り付け' ),
				),
		),
		/* 給湯器は「工事費・リモコン込」の一本価格でご案内しているので、
		   標準工事費の金額（price）は入れていません。
		   price が空のときは、金額のカードを出さずに
		   「ふくまれる工事」の一覧だけを出します。 */
		'boiler' => array(
				'label' => '給湯器の標準工事費',
				'price' => 0,
				/* nocalc … 金額のカード（商品代＋標準工事費）を出しません */
				'nocalc' => true,
				'note'  => '給湯器の価格は、本体・標準工事費・リモコン・古い給湯器の撤去処分まで込みの価格です。',
				'note2' => '※お住まいの形や、配管・電気・ガスの状態によっては、追加の工事が必要になることがあります。'
				         . 'その場合も着工前にかならずお見積りをお出しし、ご了承をいただいてから進めます。',
				'itemsttl' => 'リフォームヤマキシの|標準工事費にふくまれる工事',
				'items' => array(
					array( 'name' => '既存給湯器 解体撤去工事', 'icon' => 'hammer',
					       'sub'  => '古い給湯器の取り外しにかかる工事' ),
					array( 'name' => '撤去・処分',             'icon' => 'truck',
					       'sub'  => '取り外した古い給湯器を廃棄処分するための費用' ),
					array( 'name' => '給湯器設置工事',         'icon' => 'flame',
					       'sub'  => '新しい給湯器の取り付け工事' ),
					array( 'name' => '配管工事',               'icon' => 'water',
					       'sub'  => '給水・給湯・追い焚きなどの配管の接続' ),
				),
		),
		/* エコキュートも給湯器と同じく、工事費込みの一本価格でご案内しています。
		   PDF（本番サイトの /products/ecocute/）の
		   【ヤマキシのエコキュート標準工事に含まれる工事】4項目です。 */
		'ecocute' => array(
				'label' => 'エコキュートの標準工事費',
				'price' => 0,
				/* nocalc … 金額のカード（商品代＋標準工事費）を出しません */
				'nocalc' => true,
				'note'  => 'エコキュートの価格は、本体・標準工事費・リモコン・古い機器の撤去処分まで込みの価格です。'
				         . '北陸電力への申請作業もふくまれています。',
				'note2' => '※価格は、電気温水器またはエコキュートからのお取り替えの場合です。'
				         . 'それ以外の給湯器からのお取り替えは、別途お見積りをお出しします。'
				         . '※お住まいの形や、配管・電気の状態によっては、追加の工事が必要になることがあります。'
				         . 'その場合も着工前にかならずお見積りをお出しし、ご了承をいただいてから進めます。',
				'itemsttl' => 'リフォームヤマキシの|標準工事費にふくまれる工事',
				'items' => array(
					array( 'name' => '既存給湯器 解体撤去工事', 'icon' => 'hammer',
					       'sub'  => '古い電気温水器・エコキュートの取り外しと処分にかかる工事' ),
					array( 'name' => '水道工事',               'icon' => 'water',
					       'sub'  => '給水・給湯・排水' ),
					array( 'name' => '電気工事',               'icon' => 'bolt',
					       'sub'  => '配線。北陸電力への申請作業もふくみます' ),
					array( 'name' => 'エコキュート設置工事',   'icon' => 'flame',
					       'sub'  => '新しいエコキュート本体とヒートポンプの取り付け工事' ),
				),
		),
		/* IH・コンロ（2026/09/22 追加）。
		   チラシと同じく「入替工事込」の一本価格でご案内します。 */
		'cooktop' => array(
				'label' => 'IH・コンロの標準工事費',
				'price' => 0,
				'nocalc' => true,
				'note'  => '表示している価格は、いまお使いの機器の取り外し・処分から、'
				         . '新しい機器の取り付けまで込みの価格です。',
				'note2' => '※電気配線の工事が必要なときは、別途お見積りをお出しします。'
				         . '※お家の形や、ガス・電気の状態によっては、追加の工事が必要になることがあります。'
				         . 'その場合も着工前にかならずお見積りをお出しし、ご了承をいただいてから進めます。',
				'itemsttl' => 'リフォームヤマキシの|入替工事にふくまれる工事',
				'items' => array(
					array( 'name' => '既存機器の取り外し', 'icon' => 'hammer',
					       'sub'  => 'いまお使いのコンロ・IHの取り外し' ),
					array( 'name' => '処分・運搬',         'icon' => 'truck',
					       'sub'  => '取り外した機器の処分にかかる費用' ),
					array( 'name' => '取り付け・設置工事', 'icon' => 'flame',
					       'sub'  => '新しいコンロ・IHの取り付けと動作の確認' ),
				),
		),
		'lavatory' => array(
				'label' => '洗面化粧台の標準工事費',
				'price' => 24200,
				'note'  => '洗面化粧台の標準工事費は24,200円（税込）です。',
				'note2' => '※お家の形状により追加がかかる場合は、お見積りの際に詳細をお伝えさせていただきます。',
				'itemsttl' => 'リフォームヤマキシの|標準工事費にふくまれる工事',
				'items' => array(
					array( 'name' => '既存洗面化粧台解体撤去工事', 'icon' => 'hammer',
					       'sub'  => '古い洗面化粧台の取り外しと撤去にかかる工事' ),
					array( 'name' => '水道工事',   'icon' => 'water',
					       'sub'  => '給水・排水' ),
					array( 'name' => '洗面設置工事', 'icon' => 'sink',
					       'sub'  => '新しい洗面化粧台の取り付け・設置' ),
				),
		),
	);
	$out = isset( $d[ $slug ] ) ? $d[ $slug ] : array();

	/* 設定画面（商品 ＞ 標準工事内容の設定）で直したものがあれば、それを使います
	   （2026/09/17 ユーザー指示「ここ変更する時、その他設定でできないかな？」） */
	if ( function_exists( 'ymkrf_koji_over' ) ) $out = ymkrf_koji_over( $slug, $out );

	return $out;
}
endif;

/* 工事費内訳のアイコン。線画（stroke）で描いています */
if ( ! function_exists( 'ymkrf_work_icon' ) ) {
	function ymkrf_work_icon( $key ) {
		$d = array(
			'hammer' => '<path d="M14 3l7 7-3 3-7-7z"/><path d="M11 6L3 14l4 4 8-8"/>',
			'trash'  => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/><path d="M10 11v6M14 11v6"/>',
			'water'  => '<path d="M12 3s6 6.6 6 10.5A6 6 0 0 1 6 13.5C6 9.6 12 3 12 3z"/>',
			'bolt'   => '<path d="M13 2L4 14h7l-1 8 9-12h-7z"/>',
			'wrench' => '<path d="M21 4a5.5 5.5 0 0 1-7.4 7.4L5 20l-1-1 8.6-8.6A5.5 5.5 0 0 1 20 3z"/>',
			'saw'    => '<path d="M3 8h13l5 5-5 5H3z"/><path d="M3 8l2 3 2-3 2 3 2-3 2 3 2-3"/>',
			'box'    => '<path d="M21 8l-9-5-9 5 9 5 9-5z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/>',
			'grid'   => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 12h18M9 4v16"/>',
			'sheet'  => '<path d="M12 3l9 5-9 5-9-5z"/><path d="M3 13l9 5 9-5"/>',
			'truck'  => '<path d="M3 6h11v10H3z"/><path d="M14 9.5h4l3 3.2V16h-7z"/>'
			          . '<circle cx="7.2" cy="18" r="2"/><circle cx="17.3" cy="18" r="2"/>',
			'wall'   => '<rect x="3" y="5" width="18" height="14" rx="1.5"/>'
			          . '<path d="M3 9.7h18M3 14.3h18M10 5v4.7M6.5 9.7v4.6M14 9.7v4.6M10 14.3V19"/>',
			'kitchen'=> '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 10h18"/>'
			          . '<circle cx="8.5" cy="15" r="1.7"/><circle cx="15.5" cy="15" r="1.7"/>',
			'flame'  => '<path d="M12 2.6c2.6 3.2 5.5 5.3 5.5 9a5.5 5.5 0 0 1-11 0c0-2 1-3.5 2.2-4.7'
			          . '.3 1.2 1 2 1.9 2.4C10.2 7.2 11 4.8 12 2.6z"/>',
			'fan'    => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="2.2"/>'
			          . '<path d="M12 9.8c1.6-2.6 4.4-3.6 5.4-2.6s0 3.8-2.6 5.4"/>'
			          . '<path d="M12 14.2c-1.6 2.6-4.4 3.6-5.4 2.6s0-3.8 2.6-5.4"/>',
			'bath'   => '<path d="M4 11h17v3.5a4.5 4.5 0 0 1-4.5 4.5h-8A4.5 4.5 0 0 1 4 14.5z"/>'
			          . '<path d="M4 11V6.2A2.2 2.2 0 0 1 6.2 4c1 0 1.8.6 2.1 1.5"/>'
			          . '<path d="M6.5 19l-1 2M18 19l1 2"/>',
			'door'   => '<rect x="5" y="3" width="14" height="18" rx="1.5"/>'
			          . '<path d="M3 21h18"/><circle cx="15.4" cy="12" r="1"/>',
			'toilet' => '<path d="M5 4h4v5h9v3.2a6.8 6.8 0 0 1-6.8 6.8H11A6 6 0 0 1 5 13z"/>'
			          . '<path d="M9 19l-1 2M15.5 19l1 2"/><path d="M5 9h4"/>',
			/* 洗面化粧台。上が鏡、下が洗面ボウルとキャビネットです */
			'sink'   => '<rect x="7" y="2.6" width="10" height="6.4" rx="1"/>'
			          . '<path d="M12 9v2.6"/><path d="M4 12h16"/>'
			          . '<path d="M5.4 12v4.2A3.2 3.2 0 0 0 8.6 19.4h6.8A3.2 3.2 0 0 0 18.6 16.2V12"/>'
			          . '<path d="M7.5 19.4V21.4M16.5 19.4V21.4"/>',
		);
		if ( empty( $d[ $key ] ) ) return '';
		return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" '
		     . 'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d[ $key ] . '</svg>';
	}
}

/* ============================================================
   商品カテゴリへのリンク先

   ★ここが「リンクが外れる」問題の対策です。

   トップページやメニューには、まだ商品を入れていない分類
   （エコキュート・IH・玄関ドア…）へのボタンも並んでいます。
   これまでは /products/<分類>/ を直接書いていたので、
   その分類がまだ無いとき・中身が空のときに
   「ページが見つかりません」（404）になっていました。

   この関数を通すと、
     ・その分類があって、商品も入っている → その一覧ページへ
     ・まだ無い／中身が空                  → 商品一覧（/products/）へ
   と、かならずどこかに着地します。リンクが切れることはありません。

   使い方： <a href="<?php echo esc_url( ymkrf_cat_url( 'kitchen' ) ); ?>">
   ============================================================ */
if ( ! function_exists( 'ymkrf_products_url' ) ) :
function ymkrf_products_url() {
	$url = get_post_type_archive_link( 'ymkrf_product' );
	return $url ? $url : home_url( '/products/' );
}
endif;

/**
 * 商品ページへのリンク。まだその商品が無いときは商品一覧に着地します。
 * 4点パックのページから各商品へ飛ぶときに使っています。
 */
if ( ! function_exists( 'ymkrf_prd_url' ) ) :
function ymkrf_prd_url( $slug ) {
	$p = $slug ? get_page_by_path( $slug, OBJECT, 'ymkrf_product' ) : null;
	if ( ! $p ) return ymkrf_products_url();
	$url = get_permalink( $p );
	return $url ? $url : ymkrf_products_url();
}
endif;

if ( ! function_exists( 'ymkrf_cat_url' ) ) :
function ymkrf_cat_url( $slug ) {

	$slug = trim( (string) $slug );
	if ( $slug === '' ) return ymkrf_products_url();

	/* 水まわり4点パックだけは、分類ではなく専用ページです */
	if ( $slug === 'pack4' ) return home_url( '/products/pack4/' );

	/* 内装・改装のページはなくして、お部屋リフォーム（/products/interior/）の「お部屋まとめてリフレッシュ」へ（2026/12/22） */
	if ( $slug === 'renovation' && function_exists( 'ymkrf_room_refresh_url' ) ) return ymkrf_room_refresh_url();

	$term = get_term_by( 'slug', $slug, 'ymkrf_product_cat' );

	/* 分類そのものが無い（＝これまで404になっていたところ） */
	if ( ! $term || is_wp_error( $term ) ) return ymkrf_products_url();

	/* 外壁・屋根は、商品を1つも登録しません。
	   専用のページ（taxonomy-ymkrf_product_cat-outer-wall.php）を用意してあるので、
	   商品が0件でも、そちらへお送りします。 */
	if ( $slug === 'outer-wall' ) {
		$u = get_term_link( $term );
		return is_wp_error( $u ) ? ymkrf_products_url() : $u;
	}

	/* 分類はあるが、商品がまだ1つも入っていない
	   （子分類に入れている場合もあるので、子の数もたします） */
	$count = (int) $term->count;
	if ( ! $count ) {
		$kids = get_terms( array(
			'taxonomy'   => 'ymkrf_product_cat',
			'child_of'   => $term->term_id,
			'hide_empty' => true,
			'fields'     => 'ids',
		) );
		if ( is_wp_error( $kids ) || ! $kids ) return ymkrf_products_url();
	}

	$url = get_term_link( $term );
	return is_wp_error( $url ) ? ymkrf_products_url() : $url;
}
endif;

/* ------------------------------------------------------------
   カテゴリのいちばん安い価格（トップページの「◯◯万円〜」に使います）

   （2026/09/25 ユーザー指摘「4点セットの値段が旧価格のまま」
     「商品自体はすでに更新済です」）

   前はトップページに数字を直接書いていたので、商品の価格を直しても
   古いままでした。いまは登録してある商品から、そのつど拾います。
   商品を保存すると、控え（1時間）を捨てて数え直します。
   ------------------------------------------------------------ */
if ( ! function_exists( 'ymkrf_cat_min_price' ) ) :
function ymkrf_cat_min_price( $slug ) {

	$slug = sanitize_title( $slug );
	if ( $slug === '' ) return 0;

	$cache = 'ymkrf_minprice_' . $slug;
	$hit   = get_transient( $cache );
	if ( $hit !== false ) return (int) $hit;

	$term = get_term_by( 'slug', $slug, 'ymkrf_product_cat' );
	if ( ! $term || is_wp_error( $term ) ) return 0;

	/* 4点セットは「セット価格」、ほかの商品は「込み価格」を見ます */
	$key = ( $slug === 'pack4' ) ? '_ymkrf_p4now' : '_ymkrf_total';

	global $wpdb;
	$min = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT MIN( CAST( pm.meta_value AS SIGNED ) )
		   FROM {$wpdb->postmeta} AS pm
		   INNER JOIN {$wpdb->posts} AS p ON p.ID = pm.post_id
		   INNER JOIN {$wpdb->term_relationships} AS tr ON tr.object_id = p.ID
		  WHERE pm.meta_key = %s
		    AND pm.meta_value <> ''
		    AND CAST( pm.meta_value AS SIGNED ) > 0
		    AND p.post_type = 'ymkrf_product'
		    AND p.post_status = 'publish'
		    AND tr.term_taxonomy_id = %d",
		$key, $term->term_taxonomy_id
	) );

	set_transient( $cache, $min, HOUR_IN_SECONDS );
	return $min;
}
endif;

/** 商品を保存したら、控えを捨てて数え直させます */
add_action( 'save_post_ymkrf_product', function ( $post_id ) {

	$terms = wp_get_object_terms( $post_id, 'ymkrf_product_cat', array( 'fields' => 'slugs' ) );
	if ( is_wp_error( $terms ) ) return;
	foreach ( $terms as $s ) delete_transient( 'ymkrf_minprice_' . $s );

	/* 4点セットは中身の商品が変わっても金額が動くので、いつも捨てます */
	delete_transient( 'ymkrf_minprice_pack4' );
}, 30 );

/**
 * 「◯◯.◯万円〜」の数字を出します（トップページのカード用）。
 *
 * 10万円以上は小数第1位まで、それより下は第2位まで。
 * 切り上げると実際より高く見えてしまうので、切り捨てにしています。
 *
 * $fallback … 商品がまだ登録されていないときに出す数字（例 '59.8'）
 */
if ( ! function_exists( 'ymkrf_price_man' ) ) :
function ymkrf_price_man( $slug, $fallback = '' ) {

	$yen = ymkrf_cat_min_price( $slug );
	if ( ! $yen ) return $fallback;

	$man = $yen / 10000;
	$dp  = ( $man >= 10 ) ? 1 : 2;
	$cut = floor( $man * pow( 10, $dp ) ) / pow( 10, $dp );

	/* うしろの 0 は消します（62.80 → 62.8、85.00 → 85） */
	return rtrim( rtrim( number_format( $cut, $dp, '.', '' ), '0' ), '.' );
}
endif;

/** 上の数字を、整数のところと小数のところに分けて出します */
if ( ! function_exists( 'ymkrf_price_man_html' ) ) :
function ymkrf_price_man_html( $slug, $fallback = '' ) {

	$s = ymkrf_price_man( $slug, $fallback );
	if ( $s === '' ) return;

	$p = explode( '.', $s );
	echo '<span class="num">' . esc_html( $p[0] );
	if ( isset( $p[1] ) ) echo '<span class="dec">.' . esc_html( $p[1] ) . '</span>';
	echo '</span>';
}
endif;

/**
 * カテゴリの呼び名。コラム・施工事例の見出しなどに使います。
 * 「お風呂」だと硬いので、ページ上では「ユニットバス」と呼びます。
 */
if ( ! function_exists( 'ymkrf_cat_label' ) ) :
function ymkrf_cat_label( $slug, $fallback = '' ) {
	$map = array(
		'kitchen'  => 'キッチン',
		'bathroom' => 'ユニットバス',
		'toilet'   => 'トイレ',
		'lavatory' => '洗面化粧台',
		'boiler'   => '給湯器',
		'ecocute'  => 'エコキュート',
		/* 2026/09/22 追加 */
		'cooktop'       => 'IH・ガスコンロ',   /* 2026/11/03 トップページのメニューと同じ名前に */
		'exterior' => 'エクステリア',
		'window'   => '窓・断熱',             /* 2026/11/03 同上（もとは「窓リフォーム」） */
	);
	return isset( $map[ $slug ] ) ? $map[ $slug ] : $fallback;
}
endif;

/**
 * 商品一覧の見出し。カテゴリごとに呼び方を変えます。
 */
if ( ! function_exists( 'ymkrf_cat_listtitle' ) ) :
function ymkrf_cat_listtitle( $slug, $fallback = '商品' ) {
	$map = array(
		'kitchen'  => 'キッチンマルシェの商品一覧',
		'bathroom' => 'ユニットバス商品一覧',
		'toilet'   => 'トイレ商品一覧',
		'lavatory' => '洗面化粧台商品一覧',
		'cooktop'       => 'IH・ガスコンロ 商品一覧',
	);
	return isset( $map[ $slug ] ) ? $map[ $slug ] : $fallback . 'の商品一覧';
}
endif;

/**
 * カテゴリごとのブランド名。「グレードUP」の見出しなどに使います。
 * ここに書いていないカテゴリは「〇〇マルシェ」になります。
 */
if ( ! function_exists( 'ymkrf_cat_brand' ) ) :
function ymkrf_cat_brand( $cat ) {
	if ( ! $cat || is_wp_error( $cat ) ) return '商品';
	$map = array(
		'kitchen'  => 'キッチンマルシェ',
		'bathroom' => 'ユニットバスリフォームパック',
		'toilet'   => 'トイレリフォームパック',
		'lavatory' => '洗面化粧台リフォームパック',
		'boiler'   => 'ヤマキシ給湯センター',
		'ecocute'  => 'ヤマキシ給湯センター',
		'cooktop'       => 'IH・ガスコンロ',
		'exterior' => 'エクステリア',
		'window'   => '窓リフォーム',
	);
	/* 表にない分類は、分類の名前そのまま（2026/12/09 ユーザー「換気扇・レンジフードマルシェになっているので、換気扇・レンジフードにして」。
	   前は「○○マルシェ」と付けていたが、マルシェはキッチンだけの呼び名） */
	return isset( $map[ $cat->slug ] ) ? $map[ $cat->slug ] : $cat->name;
}
endif;

/**
 * 同じカテゴリの中で、ひとつ下（安い）・ひとつ上（高い）のグレードを返します。
 * 「グレードを戻す／グレードUP」の表示に使います。入力は不要です。
 */
if ( ! function_exists( 'ymkrf_product_siblings' ) ) :
function ymkrf_product_siblings( $post_id = null ) {
	$post_id = $post_id ?: get_the_ID();
	$cats = wp_get_object_terms( $post_id, 'ymkrf_product_cat', array( 'fields' => 'ids' ) );
	if ( empty( $cats ) || is_wp_error( $cats ) ) return array( 'prev' => null, 'next' => null );

	$all = get_posts( array(
		'post_type'      => 'ymkrf_product',
		'posts_per_page' => -1,
		'meta_key'       => '_ymkrf_total',
		'orderby'        => 'meta_value_num',
		'order'          => 'ASC',
		'fields'         => 'ids',
		'tax_query'      => array( array(
			'taxonomy' => 'ymkrf_product_cat', 'field' => 'term_id', 'terms' => $cats,
		) ),
	) );
	$i = array_search( $post_id, $all, true );
	if ( $i === false ) return array( 'prev' => null, 'next' => null );

	return array(
		'prev' => $i > 0 ? $all[ $i - 1 ] : null,
		'next' => isset( $all[ $i + 1 ] ) ? $all[ $i + 1 ] : null,
	);
}
endif;

/**
 * この商品と同じ部位の施工事例を取り出します（自動）。
 * 施工事例側の「部位」（ymkrf_works_cat）に、商品カテゴリと同じ名前の項目を作っておいてください。
 */
if ( ! function_exists( 'ymkrf_product_works' ) ) :
function ymkrf_product_works( $post_id = null, $num = 3 ) {
	$post_id = $post_id ?: get_the_ID();
	$cats = get_the_terms( $post_id, 'ymkrf_product_cat' );
	if ( ! $cats || is_wp_error( $cats ) ) return array();

	$slugs = wp_list_pluck( $cats, 'slug' );
	$args  = array(
		'post_type'      => 'ymkrf_works',
		'posts_per_page' => $num,
		'fields'         => 'ids',
		'tax_query'      => array( array(
			'taxonomy' => 'ymkrf_works_cat', 'field' => 'slug', 'terms' => $slugs,
		) ),
	);
	$ids = get_posts( $args );
	return is_array( $ids ) ? $ids : array();
}
endif;


/**
 * 商品ページ専用のCSSを読み込みます。
 * common.css → page.css → product.css の順です。
 */
add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_singular( 'ymkrf_product' )
	  && ! is_tax( 'ymkrf_product_cat' )
	  && ! is_post_type_archive( 'ymkrf_product' )
	  && ! ymkrf_is_pack4() ) return;   // ← 商品一覧・4点パックでも使います
	wp_enqueue_style( 'ymkrf-product',
		get_stylesheet_directory_uri() . '/assets/css/product.css',
		array( 'ymkrf-common', 'ymkrf-page' ), defined( 'YMKRF_VER' ) ? YMKRF_VER : null );
}, 20 );


/**
 * お問い合わせボタン。文言を1か所で管理するため関数にしています。
 * 変えたいときはここだけ直せば、全ページに反映されます。
 */
if ( ! function_exists( 'ymkrf_product_cta' ) ) :
function ymkrf_product_cta( $place = 'product', $with_tel = false ) {
	$rsv  = esc_url( home_url( '/inquiry/webrsv/' ) );
	$inq  = esc_url( home_url( '/inquiry/' ) );
	$line = 'https://line.me/R/ti/p/@233okcdx';
	/* お客様の声のページ（とんとこトンのアニメーションのあるところ）だけ、言葉を変えています（2026/12/09 ユーザー指示） */
	$ymkrf_v = ( strpos( (string) $place, 'voice' ) === 0 );
	?>
	<div class="p-pagecta__btns" style="margin-top:26px">

	  <a class="c-cta c-cta--rsv" href="<?php echo $rsv; ?>" data-cta="<?php echo esc_attr( $place ); ?>">
	    <span class="c-cta__ico" aria-hidden="true">
	      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
	           stroke-linecap="round" stroke-linejoin="round">
	        <path d="M3 9.5 4.6 4.6A1 1 0 0 1 5.6 4h12.8a1 1 0 0 1 1 .6L21 9.5"/>
	        <path d="M3 9.5a2.2 2.2 0 0 0 4.5 0 2.2 2.2 0 0 0 4.5 0 2.2 2.2 0 0 0 4.5 0 2.2 2.2 0 0 0 4.5 0"/>
	        <path d="M4.6 12.2V20h14.8v-7.8"/><path d="M9.4 20v-5h5.2v5"/>
	      </svg>
	    </span>
	    <?php if ( $ymkrf_v ) : /* 「来店して現物を見る」→「来店予約」＋お買物券（2026/12/09） */ ?>
	    <span class="c-cta__name">来店予約</span>
	    <span class="c-cta__sub">初回の方限定でお買物券プレゼント！</span>
	    <?php else : ?>
	    <span class="c-cta__name">来店して現物を見る</span>
	    <?php endif; ?>
	  </a>

	  <a class="c-cta c-cta--line" href="<?php echo esc_url( $line ); ?>" rel="noopener" data-cta="<?php echo esc_attr( $place ); ?>">
	    <span class="c-cta__ico" aria-hidden="true">
	      <svg viewBox="0 0 24 24" fill="currentColor">
	        <path d="M12 2C6.5 2 2 5.6 2 10.1c0 4 3.6 7.4 8.4 8 .3.1.6.2.7.4.1.2.1.6 0 .8l-.1.8c0 .2-.2.8.7.4.9-.4 4.8-2.8 6.5-4.8C21.4 13.5 22 11.9 22 10.1 22 5.6 17.5 2 12 2z"/>
	      </svg>
	    </span>
	    <span class="c-cta__name">LINEで相談する</span>
	    <span class="c-cta__sub">24時間受付</span>
	  </a>

	  <?php /* LINEをお使いでない方・夜のうちに送っておきたい方の受け口です。
	           /inquiry/ のフォームへ送ります。 */ ?>
	  <a class="c-cta c-cta--mail" href="<?php echo $inq; ?>" data-cta="<?php echo esc_attr( $place ); ?>">
	    <span class="c-cta__ico" aria-hidden="true">
	      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
	           stroke-linecap="round" stroke-linejoin="round">
	        <rect x="2.8" y="4.8" width="18.4" height="14.4" rx="2.4"/>
	        <path d="m3.6 6.6 8.4 6 8.4-6"/>
	      </svg>
	    </span>
	    <?php if ( $ymkrf_v ) : /* 「無料の現地調査・お見積り」→「無料相談・お見積り」＋相見積もり（2026/12/09） */ ?>
	    <span class="c-cta__name">無料相談・お見積り</span>
	    <span class="c-cta__sub">相見積もりもOK！</span>
	    <?php else : ?>
	    <span class="c-cta__name">無料の現地調査・お見積り</span>
	    <?php endif; ?>
	  </a>

	  <?php if ( $with_tel ) : ?>
	  <a class="c-cta c-cta--tel" href="tel:0800-777-3331" data-cta="<?php echo esc_attr( $place ); ?>">
	    <span class="c-cta__ico" aria-hidden="true">
	      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
	           stroke-linecap="round" stroke-linejoin="round">
	        <path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>
	      </svg>
	    </span>
	    <span class="c-cta__name">0800-777-3331</span>
	    <?php /* お客様の声のページだけ、受付時間を出さずにボタンを低くしています（2026/12/04 ユーザー「電話の受付時間は削除して少し高さを低くして」） */ ?>
	    <span class="c-cta__sub"><?php echo ( strpos( (string) $place, 'voice' ) === 0 ) ? '通話無料' : '通話無料<br>受付 9:00〜17:00'; ?></span>
	  </a>
	  <?php endif; ?>

	</div>
	<?php
}
endif;


/* ============================================================
   8. 入力画面の見た目と動き
   ============================================================ */
function ymkrf_product_admin_assets() {
	ob_start(); ?>
<style>
/* 入力欄にうすく出ている見本の文（プレースホルダー）を、もっと薄くします。
   自分で書いた文字と見まちがえないためです
   （2026/09/23 ユーザー指示「グレーの文字もっと薄くして」
     →「入力する箇所に入っている文字」）。
   opacity:1 は、ブラウザによって勝手に薄くならないようにするためのものです。 */
#poststuff input::placeholder,
#poststuff textarea::placeholder{color:#c0c4c8;opacity:1}
#poststuff input::-webkit-input-placeholder,
#poststuff textarea::-webkit-input-placeholder{color:#c0c4c8}
.ymkrf-tbl{width:100%;border-collapse:collapse}
.ymkrf-tbl th{width:180px;text-align:left;padding:12px 10px;vertical-align:top;font-weight:700}
.ymkrf-tbl td{padding:10px}
.ymkrf-tbl tr+tr{border-top:1px solid #eee}
/* 文字の欄は長めに。「写真の注意書き」などが途中で切れて見えないようにします
   （2026/09/18 ユーザー「写真の注意書き　入力欄を長くして、文章が見切れておる」）
   金額・工期の欄は、それぞれの欄で短く決めています */
.ymkrf-tbl input{width:100%;max-width:760px}
.ymkrf-note{display:block;margin-top:4px;color:#777;font-size:12px;line-height:1.7}
/* 写真のおすすめの大きさ。欄のいちばん上に出します */
.ymkrf-size{
  margin:0 0 8px;padding:6px 11px;display:inline-block;
  background:#f0f6fb;border:1px solid #d5e5f2;border-radius:5px;
  font-size:12.5px;font-weight:700;color:#2b5f86;
}
.ymkrf-total{background:#fff4f0;border:2px solid #fe3301;border-radius:8px;padding:14px 16px;margin-top:16px;font-weight:700}
.ymkrf-total b{font-size:24px;color:#fe3301}

.ymkrf-row{display:flex;align-items:flex-start;gap:8px;background:#fafafa;border:1px solid #e0e0e0;
           border-radius:6px;padding:12px;margin-bottom:8px}
.ymkrf-row__handle{cursor:grab;color:#999;font-size:18px;line-height:1;padding:6px 2px;user-select:none}
/* 枠のどこをつかんでも動かせます（2026/10/13）。
   入力欄の上では、ふつうの文字カーソルにもどします。 */
.ymkrf-rep__rows > .ymkrf-row{cursor:grab}
.ymkrf-rep__rows > .ymkrf-row:active{cursor:grabbing}
.ymkrf-row input,.ymkrf-row textarea,.ymkrf-row select,.ymkrf-row button,.ymkrf-row a{cursor:auto}
.ymkrf-row button,.ymkrf-row a,.ymkrf-row .ymkrf-img__prev{cursor:pointer}
/* 並べ替え（2026/10/13）。ドラッグが苦手でも「↑ ↓」で入れかえられます */
.ymkrf-row__move{display:flex;align-items:center;gap:2px;flex:0 0 auto}
.ymkrf-row__up,.ymkrf-row__dn{
  cursor:pointer;border:1px solid #c9c9c9;background:#fff;color:#555;border-radius:4px;
  width:22px;height:22px;line-height:1;font-size:13px;padding:0;
}
.ymkrf-row__up:hover,.ymkrf-row__dn:hover{border-color:#fe3301;color:#fe3301;background:#fff6f3}
.ymkrf-row__up:disabled,.ymkrf-row__dn:disabled{opacity:.3;cursor:default;border-color:#e0e0e0}
.ymkrf-rep--card .ymkrf-row__move{justify-content:center;margin-bottom:4px}
.ymkrf-row__body{flex:1;display:grid;gap:10px;grid-template-columns:repeat(auto-fit,minmax(210px,1fr))}
.ymkrf-row__del{color:#b32d2e;font-size:18px;line-height:1;padding:4px 6px;text-decoration:none}
.ymkrf-f{display:block;font-size:12px}
.ymkrf-f>span{display:block;margin-bottom:3px;color:#555;font-weight:700}
.ymkrf-f input,.ymkrf-f textarea{width:100%}
.ymkrf-img{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.ymkrf-img__prev{width:56px;height:56px;flex:none;background:#fff;border:1px solid #ddd;border-radius:4px;
                 display:grid;place-items:center;overflow:hidden}
.ymkrf-img__prev img{max-width:100%;max-height:100%;display:block}
.ymkrf-img__btns{display:flex;flex-direction:column;gap:2px;align-items:flex-start}
.ymkrf-rep__add{margin-top:4px}

/* 写真がメインの欄（扉カラー・取っ手など）は、カードにして横にならべます */
.ymkrf-rep--card .ymkrf-rep__rows{
  display:grid;gap:12px;grid-template-columns:repeat(auto-fill,minmax(190px,1fr));
}
.ymkrf-rep--card .ymkrf-row{position:relative;flex-direction:column;gap:6px;padding:10px}
.ymkrf-rep--card .ymkrf-row__handle{align-self:center;padding:0 0 2px}
.ymkrf-rep--card .ymkrf-row__body{width:100%;grid-template-columns:1fr;gap:6px}
.ymkrf-rep--card .ymkrf-row__del{position:absolute;top:2px;right:4px}
.ymkrf-rep--card .ymkrf-img{display:block}
/* 写真そのものが「えらぶボタン」です */
.ymkrf-rep--card .ymkrf-img__prev{
  width:100%;height:auto;aspect-ratio:1/1;cursor:pointer;border-radius:6px;
  background:#fff;border:1px dashed #c3c4c7;
}
.ymkrf-rep--card .ymkrf-img__prev:hover{border-color:#fe3301;border-style:solid}
/* 取っ手は、写真が枠いっぱいだと窮屈なので、内側に余白をとって中央に置きます
   （2026/10/13 ユーザー指示「商品が背景目いっぱいなのなんかださい。少しパディングして中央に配置して」） */
.ymkrf-rep[data-key="_ymkrf_handles"] .ymkrf-img__prev{box-sizing:border-box;padding:14%}
.ymkrf-rep[data-key="_ymkrf_handles"] .ymkrf-img__prev img{width:100%;height:100%;object-fit:contain}
.ymkrf-rep--card .ymkrf-img__prev img{max-width:100%;max-height:100%;object-fit:contain}
.ymkrf-rep--card .ymkrf-img__prev:empty::before{
  content:"＋ 写真";color:#a7aaad;font-size:13px;font-weight:700;
}
/* いちばん最後の「＋」の空き枠。押すと1つ増えます */
.ymkrf-rep--card .ymkrf-rep__addcard{
  display:grid;place-items:center;min-height:150px;
  background:#fafafa;border:2px dashed #c3c4c7;border-radius:6px;
  color:#a7aaad;font-size:34px;font-weight:700;line-height:1;cursor:pointer;
}
.ymkrf-rep--card .ymkrf-rep__addcard:hover{
  border-color:#fe3301;color:#fe3301;background:#fff6f3;
}
/* 特徴カードは、3列にきっちりならべます（2026/09/23 ユーザー指示
   「ダッシュボードで特徴カードを3列に2段並べて」）。
   6枠なので、3列2段になります。 */
.ymkrf-rep--card3 .ymkrf-rep__rows{grid-template-columns:repeat(3,1fr);gap:14px}
.ymkrf-rep--card3 .ymkrf-row{padding:12px}
/* 写真は、ページに出るのと同じ よこ4：たて3 で見せます */
.ymkrf-rep--card3 .ymkrf-img__prev{aspect-ratio:4/3}
.ymkrf-rep--card3 .ymkrf-f span{font-size:11.5px;color:#646970}
/* 説明の欄は、書いた文の量にあわせて下にのびます
   （2026/09/23 ユーザー指示「特徴カードのテキストが一部見切れている」）。
   のばす高さは、下のほうの JavaScript で入れています。 */
.ymkrf-rep--card3 textarea{
  min-height:82px;line-height:1.7;overflow:hidden;resize:vertical;
}
@media (max-width:1100px){
  .ymkrf-rep--card3 .ymkrf-rep__rows{grid-template-columns:repeat(2,1fr)}
}
@media (max-width:782px){
  .ymkrf-rep--card3 .ymkrf-rep__rows{grid-template-columns:1fr}
}

/* おすすめポイント。1つぶんを「まとまりの見出し」「写真」「文章」に分けます */
.ymkrf-point{position:relative;display:block;padding:14px 34px 14px 30px}
.ymkrf-point .ymkrf-row__handle{position:absolute;left:8px;top:12px}
.ymkrf-point .ymkrf-row__del{position:absolute;right:8px;top:8px}
/* まとまり（おすすめポイント） */
.ymkrf-grp{
  position:relative;border:2px solid #fe3301;border-radius:0 8px 8px 8px;
  padding:14px 14px 6px;margin:38px 0 18px;background:#fffaf8;
}
/* 「オススメ1」は、ルーズリーフの見出しタブ（インデックス）のように、
   枠の上ぶちにくっつけて出します
   （2026/09/18 ユーザー指示「ふせんというより、ルーズリーフにあるやつ」）。
   背景はオレンジ、字は白。 */
.ymkrf-grp__ttl{
  position:absolute;left:-2px;top:-29px;z-index:2;margin:0;
  background:#fe3301;color:#fff;
  padding:5px 20px;border-radius:8px 8px 0 0;
  font-size:16px;font-weight:700;line-height:1.5;letter-spacing:.03em;
}
.ymkrf-grp__del{
  position:absolute;top:8px;right:10px;
  background:none;border:0;color:#b32d2e;font-size:12px;font-weight:700;cursor:pointer;
}
/* ページと同じ順に、たてに積みます
   （2026/09/18 ユーザー指示「まとまりの名前を、ひとことの下に持ってきて」） */
.ymkrf-grp__head{
  display:grid;gap:8px;grid-template-columns:1fr;max-width:520px;
  margin:0 90px 12px 0;
}
/* 「オススメ1 小見出し」「オススメ1」の欄は、赤い枠にして目立たせます
   （2026/09/18 ユーザー指示「小見出しとオススメの枠、赤くして」） */
.ymkrf-grp__head input{
  border:2px solid #fe3301;border-radius:5px;
}
.ymkrf-grp__head input:focus{
  border-color:#c92800;box-shadow:0 0 0 1px #c92800;
}
/* 「オススメ1」の文字は大きく。どのまとまりを触っているかが分かります */
.ymkrf-grp__head .ymkrf-f>span{
  color:#c92800;font-weight:700;font-size:16px;margin-bottom:5px;letter-spacing:.02em;
}
.ymkrf-grp__head .ymkrf-grp__lblsub{font-size:13.5px}
/* 入力する字も、少し大きくします */
.ymkrf-grp__head input{font-size:15px;padding:7px 10px;height:auto}
.ymkrf-grp__points{display:grid;gap:10px}
.ymkrf-point__no{
  display:inline-block;background:#fe3301;color:#fff;border-radius:999px;
  padding:2px 12px;font-size:12px;font-weight:700;margin-bottom:8px;
}
.ymkrf-point{background:#fff;border:1px solid #e0e0e0;border-radius:6px;padding:12px 34px 12px 30px}
.ymkrf-point .ymkrf-point__txt{display:grid;gap:8px;margin-bottom:10px}
.ymkrf-point__grp{
  background:#f0f6fb;border:1px solid #d5e5f2;border-radius:6px;
  padding:9px 12px 11px;margin-bottom:12px;
  display:grid;gap:8px;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));
}
.ymkrf-point__grpttl{
  grid-column:1/-1;margin:0;font-size:12px;font-weight:700;color:#2b5f86;
}
.ymkrf-point__grpttl span{font-weight:400;color:#5c7b93}
.ymkrf-point__body{display:flex;gap:14px;align-items:flex-start;flex-wrap:wrap}
.ymkrf-point__pics{display:flex;gap:8px;flex:0 0 auto;flex-wrap:wrap;max-width:420px}
.ymkrf-pic{position:relative;width:130px}
.ymkrf-pic__alt,
.ymkrf-pic__cap{
  display:block;width:100%;margin-top:4px;
  font-size:11.5px;padding:3px 6px;line-height:1.5;
  /* 長い文でも見られるよう、右下をつまんで広げられます
     （2026/09/18 ユーザー指示「alt、キャプションの欄、広げられるようにして」） */
  min-height:26px;height:26px;resize:vertical;overflow:auto;
  border:1px solid #8c8f94;border-radius:4px;background:#fff;
}
.ymkrf-pic__alt:focus,
.ymkrf-pic__cap:focus{border-color:#fe3301;box-shadow:0 0 0 1px #fe3301;outline:0}
.ymkrf-pic__cap{border-color:#b9cfa9;background:#fbfff8}
.ymkrf-pic__del{
  position:absolute;top:-6px;right:-6px;z-index:2;
  width:20px;height:20px;line-height:18px;text-align:center;
  border:1px solid #dcdcde;border-radius:50%;background:#fff;
  color:#b32d2e;font-size:13px;font-weight:700;cursor:pointer;padding:0;
}
.ymkrf-pic__del:hover{background:#b32d2e;color:#fff;border-color:#b32d2e}
.ymkrf-pic__add{
  width:56px;align-self:flex-start;min-height:98px;
  background:#fafafa;border:2px dashed #c3c4c7;border-radius:6px;
  color:#a7aaad;font-size:22px;font-weight:700;cursor:pointer;
}
.ymkrf-pic__add:hover{border-color:#fe3301;color:#fe3301;background:#fff6f3}
.ymkrf-point__pics .ymkrf-img{display:block}
.ymkrf-point__pics .ymkrf-img__prev{
  width:100%;height:auto;aspect-ratio:4/3;cursor:pointer;border-radius:6px;
  background:#fff;border:1px dashed #c3c4c7;
}
.ymkrf-point__pics .ymkrf-img__prev:hover{border-color:#fe3301;border-style:solid}
.ymkrf-point__pics .ymkrf-img__prev img{max-width:100%;max-height:100%;object-fit:contain}

/* ─────────────────────────────────────────────
   おすすめオプション
   （2026/09/18 ユーザー指示
     「情報量は少ないので、テキストの入力部分はこんなに要りません。
       田2列にして良いかも。写真も小さくてよい」）
   ・写真 … ページでも小さな正方形なので、正方形の小さい枠に
   ・入力 … 品名／説明／追加金額／補足 を 2列（田の字）に
   ───────────────────────────────────────────── */
.ymkrf-opt{padding-top:10px;padding-bottom:10px}
/* 箱の見出しのところに置いた「枠の見出し」の入力欄
   （2026/09/18 ユーザー指示「ここに枠の見出しを入れたい」） */
/* 箱の見出しでは入力欄を、「表示項目」の一覧では文字だけを出します */
.postbox .hndle .ymkrf-hname{display:none}
#adv-settings .ymkrf-hlbl,
#adv-settings .ymkrf-boxsize{display:none}
.ymkrf-hlbl{display:inline-block;vertical-align:middle}
.ymkrf-hlbl input{
  width:320px;max-width:52vw;margin:-4px 0;padding:4px 9px;
  font-size:14px;font-weight:700;line-height:1.5;color:#1d2327;
  border:2px solid #fe3301;border-radius:5px;background:#fff;
}
.ymkrf-hlbl input::placeholder{color:#9aa0a6;font-weight:600}
.ymkrf-hlbl input:focus{border-color:#c92800;box-shadow:0 0 0 1px #c92800;outline:0}
/* カラー（色見本）の枠。自由に足したり消したりできます */
.ymkrf-cframe{
  position:relative;background:#fff;border:1px solid #e0e0e0;border-radius:8px;
  padding:14px 16px 10px;margin-bottom:14px;
}
.ymkrf-cframe__head{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:10px}
/* 見出しの下の注意書き（2026/10/14） */
.ymkrf-cnote{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:-2px 0 12px}
.ymkrf-cnote label{display:flex;align-items:center;gap:8px;flex:1 1 420px}
.ymkrf-cnote label span{font-size:12px;font-weight:700;color:#50575e;white-space:nowrap}
.ymkrf-cnote input{flex:1;min-width:240px;font-size:13px;padding:3px 8px}
.ymkrf-cnote input::placeholder{color:#9aa0a6;opacity:1}
.ymkrf-cframe__name{font-size:15px;font-weight:700;color:#1d2327}
.ymkrf-csize{display:inline-flex;align-items:center;gap:6px;font-size:12.5px;color:#50575e;margin-left:auto}
.ymkrf-csize select{min-height:28px;font-size:12.5px;padding:0 24px 0 8px}
.ymkrf-cframe__x{
  margin-left:auto;background:none;border:0;cursor:pointer;
  color:#b32d2e;font-size:12px;font-weight:700;padding:2px 4px;
}
.ymkrf-cframe__x:hover{text-decoration:underline}
.ymkrf-cadd{
  display:block;width:100%;padding:12px 0;
  background:#fafafa;border:2px dashed #c3c4c7;border-radius:8px;
  color:#a7aaad;font-size:22px;font-weight:700;line-height:1;cursor:pointer;
}
.ymkrf-cadd:hover{border-color:#fe3301;color:#fe3301;background:#fff6f3}

.ymkrf-opt .ymkrf-opt__pics{max-width:96px;flex:0 0 96px}
.ymkrf-opt .ymkrf-opt__pics .ymkrf-img{width:96px}
.ymkrf-opt .ymkrf-opt__pics .ymkrf-img__prev{aspect-ratio:1/1}
.ymkrf-point.ymkrf-opt .ymkrf-point__txt{
  display:grid;gap:8px 14px;grid-template-columns:repeat(2,minmax(0,1fr));
  flex:1 1 380px;min-width:300px;margin-bottom:0;
}
.ymkrf-point.ymkrf-opt .ymkrf-point__txt textarea{min-height:52px}
.ymkrf-point__pics .ymkrf-img__prev:empty::before{
  content:"＋ 写真";color:#a7aaad;font-size:12px;font-weight:700;
}
.ymkrf-point__txt{flex:1 1 320px;min-width:0;display:grid;gap:8px}
.ymkrf-point__frame{font-size:12.5px;font-weight:700;color:#555;display:flex;align-items:center;gap:6px}

/* ─────────────────────────────────────────────
   おすすめポイントを、商品ページに近い見た目で入力します
   （2026/10/16 ユーザー指示「フロントに近い感じで入力したい。
     画像を入れる箇所が小さいのかな？何か目視でイメージできるよう改善を」）
   ・まとまりの見出し … とんとこトン＋オレンジの帯（ページと同じ）
   ・Point の見出し・説明 … ページと同じくらいの字の大きさ
   ・写真 … ページと同じように大きく。1枚なら広く、2枚なら半分ずつ
   ───────────────────────────────────────────── */
.ymkrf-grp{background:#fff8f5}
.ymkrf-pv-flabel{
  display:flex;align-items:center;gap:14px;max-width:none;
  margin:30px 0 16px 0;   /* 右上の「まとまりを非表示 ／ × まとまりを消す」と重ならないよう、その下から始めます */padding:12px 18px 12px 14px;
  background:linear-gradient(100deg,#ffece5 0%,#fff 72%);
  border:2px solid #ffd9cc;border-left:7px solid #fe3301;border-radius:14px;
  box-shadow:0 3px 14px rgba(254,51,1,.09);
}
.ymkrf-pv-flabel img{width:60px;height:auto;flex:none}
.ymkrf-pv-flabel__txt{flex:1;display:grid;gap:6px;min-width:0}
.ymkrf-grp__head.ymkrf-pv-flabel input.ymkrf-pv-gsub{
  justify-self:start;width:auto;min-width:220px;max-width:100%;
  background:#fe3301;color:#fff;border:0;border-radius:999px;
  font-size:13px;font-weight:700;padding:4px 16px;letter-spacing:.04em;
  /* 長い小見出しでも見切れないよう、文字の長さに合わせて横にのばします
     （2026/10/16 ユーザー「オフローラ…オレンジの部分ですが、文字が見切れています」）。
     高さも WordPress の決まり（30px）に押しこまれないようにします */
  field-sizing:content; height:auto; min-height:0; line-height:1.6; box-sizing:border-box;
}
.ymkrf-grp__head.ymkrf-pv-flabel input.ymkrf-pv-gsub::placeholder{color:rgba(255,255,255,.75)}
.ymkrf-grp__head.ymkrf-pv-flabel input.ymkrf-pv-gttl{
  width:100%;background:transparent;border:0;border-bottom:2px dashed #ffb59d;border-radius:0;
  font-size:24px;font-weight:800;color:#c92800;line-height:1.35;padding:2px 2px 4px;box-shadow:none;
}
.ymkrf-grp__head.ymkrf-pv-flabel input:focus{box-shadow:0 0 0 2px #c92800;outline:0}
.ymkrf-grp__head.ymkrf-pv-flabel input.ymkrf-pv-gttl::placeholder{color:#e8a58f;font-weight:700}

.ymkrf-grp .ymkrf-point{padding:16px 40px 16px 34px;border-color:#eadfda}
.ymkrf-pv-txt{display:grid;gap:8px;margin-bottom:12px}
.ymkrf-pv-head{display:flex;align-items:center;gap:10px}
.ymkrf-grp .ymkrf-pv-head .ymkrf-point__no{flex:none;margin:0;padding:4px 14px;font-size:12.5px}
.ymkrf-pv-txt input.ymkrf-pv-ttl{
  flex:1;min-width:0;font-size:19px;font-weight:800;color:#1d2327;padding:4px 8px;
  border:0;border-bottom:2px dashed #d8cfcb;border-radius:0;background:transparent;box-shadow:none;
}
.ymkrf-pv-txt textarea.ymkrf-pv-text{
  font-size:15px;line-height:1.9;color:#3c434a;
  padding:8px 10px;min-height:90px;resize:vertical;overflow:hidden;
  border:1px dashed #d8cfcb;border-radius:6px;background:#fff;
}
.ymkrf-pv-txt input.ymkrf-pv-note{
  font-size:12.5px;color:#646970;padding:3px 8px;
  border:1px dashed #d8cfcb;border-radius:4px;background:#fff;
}
.ymkrf-pv-txt input:focus,.ymkrf-pv-txt textarea:focus{border-color:#fe3301;border-style:solid;box-shadow:0 0 0 1px #fe3301;outline:0}

/* 写真：ページと同じように、中央に大きく。1枚なら広く、2枚以上なら半分ずつ */
.ymkrf-grp .ymkrf-point__pics{
  display:flex;flex-wrap:wrap;justify-content:center;align-items:flex-start;gap:14px;
  max-width:none;width:100%;padding:14px;border-radius:8px;background:#f6f7f7;
}
.ymkrf-grp .ymkrf-point__pics .ymkrf-pic{width:calc(50% - 50px);max-width:420px}
.ymkrf-grp .ymkrf-point__pics .ymkrf-pic:only-of-type{width:min(100% - 80px, 560px);max-width:560px}
.ymkrf-grp .ymkrf-point__pics .ymkrf-img__prev{
  aspect-ratio:auto;min-height:180px;height:auto;display:flex;align-items:center;justify-content:center;
  background:#fff;border:2px dashed #c3c4c7;border-radius:8px;overflow:hidden;
}
.ymkrf-grp .ymkrf-point__pics .ymkrf-img__prev:has(img){border:0;min-height:0;background:none}
.ymkrf-grp .ymkrf-point__pics .ymkrf-img__prev img{display:block;width:100%;height:auto;max-height:400px;object-fit:contain;border-radius:8px}
.ymkrf-grp .ymkrf-point__pics .ymkrf-img__prev:empty::before{content:"＋ 写真をえらぶ";font-size:14px}
.ymkrf-grp .ymkrf-pic__add{width:64px;min-height:180px;align-self:stretch}
/* 「白い枠をつける」にチェックすると、ページと同じく白い下じきと細い枠で見せます */
.ymkrf-grp .ymkrf-point:has(.ymkrf-point__frame input:checked) .ymkrf-point__pics{background:#fff;border:1px solid #dcdcde}
.ymkrf-grp .ymkrf-point__frame{margin-top:8px}

/* 「非表示」のチェック（2026/10/16）。× のとなりに小さく置きます */
.ymkrf-row{position:relative}
.ymkrf-hide{
  position:absolute;top:7px;right:30px;z-index:3;
  display:inline-flex;align-items:center;gap:4px;
  font-size:11.5px;font-weight:700;color:#50575e;background:#fff;
  border:1px solid #dcdcde;border-radius:999px;padding:1px 9px 1px 6px;cursor:pointer;line-height:1.8;
}
.ymkrf-hide input{margin:0!important;width:14px;height:14px;min-height:0}
.ymkrf-hide:hover{border-color:#8c8f94}
/* 非表示にした行は、うすく・しま模様にして、ひと目でわかるようにします */
.ymkrf-row:has(> .ymkrf-hide input:checked){
  opacity:.55;
  background-image:repeating-linear-gradient(135deg,rgba(0,0,0,.035) 0 10px,transparent 10px 20px)!important;
}
.ymkrf-row:has(> .ymkrf-hide input:checked) > .ymkrf-hide{
  opacity:1;background:#50575e;color:#fff;border-color:#50575e;
}
.ymkrf-row:has(> .ymkrf-hide input:checked) > .ymkrf-hide::after{content:"中";font-weight:400}
/* カラーなどのカードも、ほかと同じく「×」のすぐ左に置きます（2026/10/16 ユーザー指示「×に左横すべて統一」）。
   ならべかえのつまみ（≡ ↑ ↓）は、ぶつからないよう左はしへ寄せます */
.ymkrf-rep--card .ymkrf-hide{top:3px;right:24px;padding:0 7px 0 5px;font-size:11px}
.ymkrf-rep--card .ymkrf-row:has(> .ymkrf-hide) > .ymkrf-row__move{justify-content:flex-start;align-self:flex-start;min-height:22px}
/* カラー・取っ手の「枠ごと非表示」 */
.ymkrf-fhide{
  display:inline-flex;align-items:center;gap:5px;margin-left:auto;
  font-size:12px;font-weight:700;color:#50575e;background:#fff;
  border:1px solid #dcdcde;border-radius:999px;padding:2px 10px 2px 7px;cursor:pointer;line-height:1.8;
}
.ymkrf-fhide + .ymkrf-cframe__x{margin-left:6px}
.ymkrf-fhide input{margin:0!important;width:14px;height:14px;min-height:0}
.ymkrf-cframe:has(.ymkrf-fhide input:checked){
  border-color:#8c8f94;
  background-image:repeating-linear-gradient(135deg,rgba(0,0,0,.04) 0 12px,transparent 12px 24px)!important;
}
.ymkrf-cframe:has(.ymkrf-fhide input:checked) > :not(.ymkrf-cframe__head){opacity:.5}
.ymkrf-cframe:has(.ymkrf-fhide input:checked) .ymkrf-fhide{background:#50575e;color:#fff;border-color:#50575e}
.ymkrf-cframe:has(.ymkrf-fhide input:checked) .ymkrf-fhide::after{content:"中";font-weight:400}

/* まとまりごと非表示（おすすめポイント） */
.ymkrf-grp__tools{
  position:absolute;top:6px;right:8px;z-index:3;display:flex;align-items:center;gap:6px;
}
.ymkrf-grp__tools .ymkrf-grp__del{position:static}
/* チェックの欄（標準仕様の「写真を切りとらず全体を見せる」など。2026/10/19） */
.ymkrf-f:has(> input[type=checkbox]){display:flex!important;align-items:center;gap:6px;font-size:12px;color:#50575e;cursor:pointer}
.ymkrf-f:has(> input[type=checkbox]) > span{margin:0!important;font-weight:400!important}
/* 「URL」「商品データ（基本）」の箱は、並べかえの▲▼を出さず、つかめる手の形にもしません（2026/10/16） */
#ymkrf_product_basic .handle-order-higher,#ymkrf_product_basic .handle-order-lower,
#ymkrf_product_url .handle-order-higher,#ymkrf_product_url .handle-order-lower{display:none!important}
#ymkrf_product_basic .hndle,#ymkrf_product_url .hndle{cursor:default!important}
/* 「× この枠を消す」「× まとまりを消す」は、ほかと同じ「×」だけにしました（2026/10/16 ユーザー指示） */
.ymkrf-cframe__x,.ymkrf-grp__tools .ymkrf-grp__del{font-size:17px;line-height:1;padding:2px 4px;font-weight:700}
.ymkrf-ghide{
  display:inline-flex;align-items:center;gap:5px;
  font-size:12px;font-weight:700;color:#50575e;background:#fff;
  border:1px solid #dcdcde;border-radius:999px;padding:2px 10px 2px 7px;cursor:pointer;line-height:1.8;
}
.ymkrf-ghide input{margin:0!important;width:14px;height:14px;min-height:0}
.ymkrf-grp:has(> .ymkrf-grp__tools .ymkrf-ghide input:checked){
  border-color:#8c8f94;
  background-image:repeating-linear-gradient(135deg,rgba(0,0,0,.04) 0 12px,transparent 12px 24px)!important;
}
.ymkrf-grp:has(> .ymkrf-grp__tools .ymkrf-ghide input:checked) > :not(.ymkrf-grp__tools):not(.ymkrf-grp__ttl){opacity:.5}
.ymkrf-grp:has(> .ymkrf-grp__tools .ymkrf-ghide input:checked) > .ymkrf-grp__ttl{background:#8c8f94}
.ymkrf-grp:has(> .ymkrf-grp__tools .ymkrf-ghide input:checked) .ymkrf-ghide{background:#50575e;color:#fff;border-color:#50575e}
.ymkrf-grp:has(> .ymkrf-grp__tools .ymkrf-ghide input:checked) .ymkrf-ghide::after{content:"中";font-weight:400}
/* 右上のチェックと、見出し・入力欄が重ならないように */
.ymkrf-grp .ymkrf-pv-head{padding-right:84px}
.ymkrf-point.ymkrf-opt{padding-top:34px}
/* 写真の「← →」と、ドラッグ中の置き場所（2026/10/19） */
.ymkrf-grp .ymkrf-pic{cursor:grab}
.ymkrf-pic__mv{position:absolute;top:6px;left:6px;z-index:3;display:flex;gap:3px}
.ymkrf-pic__mv button{
  width:26px;height:24px;padding:0;line-height:22px;font-size:13px;font-weight:700;cursor:pointer;
  background:rgba(255,255,255,.95);border:1px solid #c3c4c7;border-radius:4px;color:#1d2327;
}
.ymkrf-pic__mv button:hover:not(:disabled){border-color:#fe3301;color:#fe3301}
.ymkrf-pic__mv button:disabled{opacity:.35;cursor:default}
.ymkrf-pic--ph{border:2px dashed #fe3301;border-radius:8px;background:#fff6f3;visibility:visible!important}
/* 自動で入れた ALT は、少しうすい字で見せます（2026/10/16） */
.ymkrf-grp .ymkrf-pic__alt.is-auto{color:#787c82;background:#f6f7f7}

</style>
<script>
jQuery(function($){

  /* 箱の見出しにある入力欄をさわっても、箱が閉じないようにします
     （2026/09/18 ユーザー指示「ここに枠の見出しを入れたい」） */
  $('.ymkrf-hlbl input').on('click mousedown keydown', function(e){ e.stopPropagation(); });

  /* 特徴カードの「説明」は、書いた文の量にあわせて欄をのばします
     （2026/09/23 ユーザー指示「特徴カードのテキストが一部見切れている」）。
     欄の高さが足りないと、文の下のほうが切れて見えなくなるためです。 */
  function ymkrfGrow(el){
    if ( ! el ) return;
    el.style.height = 'auto';
    el.style.height = (el.scrollHeight + 2) + 'px';
  }
  function ymkrfGrowAll(){
    $('.ymkrf-rep--card3 textarea').each(function(){ ymkrfGrow(this); });
  }
  ymkrfGrowAll();
  /* 箱を開いたとき・画面の幅が変わったときも、高さを合わせなおします */
  $(document).on('input', '.ymkrf-rep--card3 textarea', function(){ ymkrfGrow(this); });
  $(document).on('click', '#ymkrf_box_ymkrf_notes .handlediv, #ymkrf_box_ymkrf_notes .hndle', function(){
    window.setTimeout(ymkrfGrowAll, 30);
  });
  $(window).on('resize', function(){ window.setTimeout(ymkrfGrowAll, 60); });

  /* カラーの枠を足す（次のあき枠を出します） */
  $(document).on('click', '.ymkrf-cadd', function(){
    var $off = $('.ymkrf-cframe.is-off').first();
    if ( ! $off.length ) { window.alert('カラーの枠は、これ以上ふやせません。'); return; }
    $off.removeClass('is-off').show();
    $off.find('.ymkrf-cframe__del').val('0');
    $off.find('.ymkrf-hlbl input').trigger('focus');
  });

  /* カラーの枠を消す */
  $(document).on('click', '.ymkrf-cframe__x', function(){
    var $f = $(this).closest('.ymkrf-cframe');
    if ( $('.ymkrf-cframe:not(.is-off)').has('.ymkrf-cframe__del').length <= 1 ) {
      window.alert('カラーの枠は、少なくとも1つ残してください。');
      return;
    }
    /* 「削除しますか？」は、下の「消す前に確かめる」でまとめて聞いています（2026/10/27） */
    $f.addClass('is-off').hide();
    $f.find('.ymkrf-cframe__del').val('1');
  });

  /* 行を追加（下のボタン、またはいちばん最後の「＋」の枠） */
  $(document).on('click', '.ymkrf-rep__add, .ymkrf-rep__addcard', function(){
    var $rep = $(this).closest('.ymkrf-rep'), key = $rep.data('key');
    var uid  = 'n' + Date.now() + Math.floor(Math.random() * 1000);
    var html = $('.ymkrf-tpl-' + key).html().replace(/__i__/g, uid);
    var $rows = $rep.find('.ymkrf-rep__rows');
    var $add  = $rows.find('.ymkrf-rep__addcard');
    if ($add.length) { $add.before(html); } else { $rows.append(html); }
  });

  /* 行を消す（最後の1行は中身だけ空にする） */
  $(document).on('click', '.ymkrf-row:not(.ymkrf-point) .ymkrf-row__del', function(){
    var $rows = $(this).closest('.ymkrf-rep__rows');
    if ($rows.find('.ymkrf-row').length <= 1) {
      var $r = $(this).closest('.ymkrf-row');
      $r.find('input,textarea').val('');
      $r.find('.ymkrf-img__prev').empty();
      return;
    }
    $(this).closest('.ymkrf-row').remove();
  });

  /* ── おすすめポイント ─────────────────────────── */

  function uid(){ return 'n' + Date.now() + Math.floor(Math.random()*1000); }

  /* Point 1・2・3… の番号を振りなおし、まとまりの見出しの名前もそろえます */
  function ptSync($rep){
    var key = $rep.data('key');
    $rep.find('.ymkrf-grp').each(function(i){
      var $g = $(this);
      $g.find('.ymkrf-grp__num').text(i + 1);
      $g.find('.ymkrf-grp__lblsub').text('オススメ' + (i + 1) + '　小見出し');
      $g.find('.ymkrf-grp__lbl').text('オススメ' + (i + 1));
      $g.find('.ymkrf-point').each(function(i){
        $(this).find('.ymkrf-point__no').text('Point ' + (i + 1));
      });
      /* 見出しは、そのまとまりの1つめのポイントの名前で送ります */
      var first = $g.find('.ymkrf-point').first().attr('data-idx');
      if (!first) return;
      $g.find('.ymkrf-grp__gsub').attr('name', key + '[' + first + '][gsub]');
      $g.find('.ymkrf-grp__gttl').attr('name', key + '[' + first + '][gttl]');
      $g.find('.ymkrf-grp__ghide').attr('name', key + '[' + first + '][ghide]');
    });
  }

  /* まとまりを足す */
  $(document).on('click', '.ymkrf-grp__add', function(){
    var $rep = $(this).closest('.ymkrf-rep');
    $rep.find('.ymkrf-grps').append($('.ymkrf-tpl-grp').html().replace(/__i__/g, uid()));
    ptSync($rep);
  });

  /* まとまりを消す */
  $(document).on('click', '.ymkrf-grp__del', function(){
    var $rep = $(this).closest('.ymkrf-rep');
    if ($rep.find('.ymkrf-grp').length <= 1) {
      $(this).closest('.ymkrf-grp').find('input[type=text],textarea').val('');
      $(this).closest('.ymkrf-grp').find('.ymkrf-pic').remove();
      return;
    }
    $(this).closest('.ymkrf-grp').remove();
    ptSync($rep);
  });

  /* ポイントを足す */
  $(document).on('click', '.ymkrf-pt__add', function(){
    var $rep = $(this).closest('.ymkrf-rep');
    var $g   = $(this).closest('.ymkrf-grp');
    $g.find('.ymkrf-grp__points').append($('.ymkrf-tpl-pt').html().replace(/__i__/g, uid()));
    ptSync($rep);
  });

  /* ポイントを消す */
  $(document).on('click', '.ymkrf-point .ymkrf-row__del', function(e){
    e.stopPropagation();
    var $rep = $(this).closest('.ymkrf-rep');
    var $g   = $(this).closest('.ymkrf-grp');
    /* おすすめオプションは、まとまり（.ymkrf-grp）が無いので、ここで消します
       （2026/10/21 ユーザー指摘「オススメオプション、空のやつ消そうと思ったが削除できない」）。
       最後の1つだけは、中身を空にします */
    if ($(this).closest('.ymkrf-opt').length) {
      var $o = $(this).closest('.ymkrf-opt');
      if ($rep.find('.ymkrf-opt').length <= 1) {
        $o.find('input[type=text],textarea').val('');
        $o.find('input[type=hidden]').not('[name$="[hide]"]').val('');
        $o.find('.ymkrf-img__prev').empty();
        $o.find('input[type=checkbox]').prop('checked', false);
        return;
      }
      $o.remove();
      return;
    }
    if ($g.find('.ymkrf-point').length <= 1) {
      var $r = $(this).closest('.ymkrf-point');
      $r.find('input[type=text],textarea').val('');
      $r.find('.ymkrf-pic').remove();
      return;
    }
    $(this).closest('.ymkrf-point').remove();
    ptSync($rep);
  });

  /* ポイントの写真を1枚足す */
  /* 説明の欄は、書いた分だけ高さがのびます（ページで見る長さに近づけます。2026/10/16） */
  function ymkrfGrow(el){ el.style.height = 'auto'; el.style.height = (el.scrollHeight + 4) + 'px'; }
  $('.ymkrf-pv-text').each(function(){ ymkrfGrow(this); });
  $(document).on('input', '.ymkrf-pv-text', function(){ ymkrfGrow(this); });

  /* おすすめポイントの写真の ALT を、ポイントの見出しから自動で入れます
     （2026/10/16 ユーザー指示「オススメポイントのALT、自動で入力できない？」）
     ・見出し＋（2枚以上のときは「（2枚目）」）を入れます。
       ページでは、頭にメーカー名・カテゴリ・商品名が自動で付きます
       （例：Panasonic キッチン V-style 大割のスライド収納（2枚目））
     ・見出しを書きかえると、自動で入れた ALT もいっしょに変わります
     ・自分で書きかえた ALT は、そのまま残します（自動では変わりません）
     ・空にすると、また自動にもどります */
  function ymkrfAltAuto(ttl, i, n){
    ttl = $.trim(ttl || '');
    if (ttl === '') return '';
    return n > 1 ? ttl + '（' + (i + 1) + '枚目）' : ttl;
  }
  function ymkrfAltSync($pt, first){
    var ttl  = $pt.find('.ymkrf-pv-ttl').val();
    var $alt = $pt.find('.ymkrf-point__pics .ymkrf-pic__alt');
    var n    = $alt.length;
    $alt.each(function(i){
      var auto = ymkrfAltAuto(ttl, i, n);
      var v    = $.trim(this.value);
      if (first) {
        /* ひらいたとき：空か、自動の文と同じなら「自動」あつかい */
        var was = [ymkrfAltAuto(ttl, i, n), ymkrfAltAuto(ttl, 0, 1)];
        this.dataset.auto = (v === '' || was.indexOf(v) >= 0) ? '1' : '0';
      }
      if (this.dataset.auto === '1') this.value = auto;
      this.title = (this.dataset.auto === '1')
        ? '見出しから自動で入れています。書きかえると、その文が優先されます（空にすると自動にもどります）'
        : '自分で書いた ALT です。空にすると、見出しから自動で入るようにもどります';
      $(this).toggleClass('is-auto', this.dataset.auto === '1');
    });
  }
  $('.ymkrf-grp .ymkrf-point').each(function(){ ymkrfAltSync($(this), true); });

  /* オレンジの小見出し欄は、文字の長さに合わせて横にのばします（2026/10/16）。
     （field-sizing が効かない古いブラウザ向けの予備） */
  function ymkrfGsubFit(el){
    if (window.CSS && CSS.supports && CSS.supports('field-sizing', 'content')) return;
    var len = Math.max((el.value || el.placeholder || '').length, 14);
    el.style.width = 'calc(' + len + 'em + 34px)';
  }
  $('.ymkrf-pv-gsub').each(function(){ ymkrfGsubFit(this); });
  $(document).on('input', '.ymkrf-pv-gsub', function(){ ymkrfGsubFit(this); });
  $(document).on('input', '.ymkrf-grp .ymkrf-pv-ttl', function(){ ymkrfAltSync($(this).closest('.ymkrf-point')); });
  $(document).on('input', '.ymkrf-grp .ymkrf-pic__alt', function(){
    var v = $.trim(this.value);
    this.dataset.auto = (v === '') ? '1' : '0';
    if (v !== '') $(this).removeClass('is-auto');
  });
  $(document).on('blur', '.ymkrf-grp .ymkrf-pic__alt', function(){
    if ($.trim(this.value) === '') ymkrfAltSync($(this).closest('.ymkrf-point'));
  });
  /* 写真を足したり消したりしたら、「何枚目」をつけなおします */
  $(document).on('click', '.ymkrf-grp .ymkrf-pic__add', function(){
    var $pt = $(this).closest('.ymkrf-point');
    setTimeout(function(){
      $pt.find('.ymkrf-pic__alt').each(function(){ if (!this.dataset.auto) this.dataset.auto = '1'; });
      ymkrfAltSync($pt);
    }, 0);
  });
  $(document).on('click', '.ymkrf-grp .ymkrf-pic__del', function(){
    var $pt = $(this).closest('.ymkrf-point');
    setTimeout(function(){ ymkrfAltSync($pt); }, 0);
  });

  $(document).on('click', '.ymkrf-pic__add', function(){
    var $pics = $(this).closest('.ymkrf-point__pics');
    var nm    = $pics.find('input[type=hidden]').first().attr('name');
    if (nm) nm = nm.replace(/\[alts\]/, '[imgs]');
    if (!nm) {
      /* まだ1枚も無いときは、この行の名前を作ります */
      var key = $(this).closest('.ymkrf-rep').data('key');
      var idx = $(this).closest('.ymkrf-rep__rows').find('.ymkrf-row').index($(this).closest('.ymkrf-row'));
      var di = $(this).closest('.ymkrf-row').attr('data-idx');
      nm = key + '[' + (di !== undefined ? di : idx) + '][imgs][]';
    }
    var am = nm.replace('[imgs][]', '[alts][]');
    $(this).before(
      '<span class="ymkrf-img ymkrf-pic">'
      + '<span class="ymkrf-img__prev ymkrf-img__pick" title="押すと写真をえらべます"></span>'
      + '<input type="hidden" name="' + nm + '" value="">'
      + '<button type="button" class="ymkrf-pic__del" title="この写真を消す">×</button>'
      + '<textarea class="ymkrf-pic__alt" rows="1" name="' + am + '" placeholder="alt"></textarea>'
      + '<textarea class="ymkrf-pic__cap" rows="1" name="' + nm.replace('[imgs][]', '[caps][]') + '" placeholder="キャプション"></textarea>'
      + '</span>'
    );
  });

  /* ポイントの写真を1枚消す */
  $(document).on('click', '.ymkrf-pic__del', function(){
    $(this).closest('.ymkrf-pic').remove();
  });

  /* 写真を選ぶ */
  $(document).on('click', '.ymkrf-img__pick', function(){
    var $box  = $(this).closest('.ymkrf-img');
    var frame = wp.media({ title:'写真を選ぶ', button:{ text:'この写真にする' }, multiple:false });
    frame.on('select', function(){
      var a   = frame.state().get('selection').first().toJSON();
      var url = (a.sizes && a.sizes.thumbnail) ? a.sizes.thumbnail.url : a.url;
      /* おすすめポイントは大きく見せるので、切り抜かれていない大きめの画像を使います（2026/10/16） */
      if ($box.closest('.ymkrf-grp').length && a.sizes) {
        var big = a.sizes.medium_large || a.sizes.large || a.sizes.medium;
        if (big) url = big.url;
      }
      $box.find('input[type=hidden]').val(a.id);
      $box.find('.ymkrf-img__prev').html('<img src="' + url + '" alt="">');
      /* メディアに入っているALTを、うすい字で見せます
         （2026/09/18 ユーザー指示「自動で入っているalt、ダッシュボードにも表示して」） */
      $box.find('.ymkrf-pic__alt').attr('placeholder', (a.alt && a.alt !== '') ? a.alt : 'alt');
    });
    frame.open();
  });
  $(document).on('click', '.ymkrf-img__clear', function(){
    var $box = $(this).closest('.ymkrf-img');
    $box.find('input[type=hidden]').val('');
    $box.find('.ymkrf-img__prev').empty();
  });

  /* 「URL」と「商品データ（基本）」の箱は、いまの場所で固定します。
     つかんで動かしたり、▲▼で並べかえたりはできないようにします
     （2026/10/16 ユーザー指示「URLと商品データ（基本）はデフォルトでこの位置でよいので、順番換える機能は不要です」） */
  $(window).on('load', function(){
    var fixed = '#ymkrf_product_basic .postbox-header, #ymkrf_product_basic .hndle,'
              + ' #ymkrf_product_url .postbox-header, #ymkrf_product_url .hndle';
    $('.meta-box-sortables').each(function(){
      var $s = $(this);
      if (!$s.data('ui-sortable')) return;
      var c = $s.sortable('option', 'cancel') || '';
      $s.sortable('option', 'cancel', (c ? c + ',' : '') + fixed);
    });
  });

  /* 箱の並びを、商品ページ（フロント）と同じ順番にそろえます
     （2026/10/14 ユーザー指示「登録ぺージも同じフロントと同じ順番でとうろくできるようにして」）
       組み合わせイメージ → カラー・取っ手 → 標準仕様 → おすすめポイント
       → おすすめオプション → メーカーのカタログ
     ※「標準工事費にふくまれる工事」はカテゴリごとの設定なので、ここには箱がありません。
     以前に箱をドラッグして並べかえたことがあると、WordPress はその順番を
     覚えているので、画面をひらいたときにいつもこの順番に並べなおします。
     ここに書いていない箱（基本・SEO など）は、もとの場所のままです。 */
  (function(){
    var ids = ['ymkrf_box_ymkrf_images', 'ymkrf_product_colors',
               'ymkrf_box_ymkrf_specs', 'ymkrf_box_ymkrf_speclist',
               'ymkrf_box_ymkrf_features', 'ymkrf_box_ymkrf_options',
               'ymkrf_product_catalog'];
    var $boxes = [];
    $.each(ids, function(i, id){ var $b = $('#' + id); if ($b.length) $boxes.push($b); });
    if (!$boxes.length) return;
    /* いちばん上にある箱の場所を起点に、順番に並べます */
    var $first = null;
    $.each($boxes, function(i, $b){
      if ($b.closest('#normal-sortables').length && (!$first || $b.index() < $first.index())) $first = $b;
    });
    var $anchor = $('<div></div>');
    if ($first) $anchor.insertBefore($first); else $anchor.appendTo('#normal-sortables');
    $.each($boxes, function(i, $b){ $b.insertBefore($anchor); });
    $anchor.remove();
  })();

  /* 「↑ ↓」で、ひとつずつ入れかえます（2026/10/13 ユーザー指示）。
     送られる順＝画面の順なので、保存すればそのままの並びになります。 */
  function ymkrfMove($row, dir){
    var $rows = $row.parent().children('.ymkrf-row');
    var i = $rows.index($row);
    if (dir < 0 && i > 0)                 $row.insertBefore($rows.eq(i - 1));
    if (dir > 0 && i < $rows.length - 1)  $row.insertAfter($rows.eq(i + 1));
    ymkrfMoveBtns($row.parent());
    $row.css('background', '#fff6f3');
    setTimeout(function(){ $row.css('background', ''); }, 400);
  }
  function ymkrfMoveBtns($wrap){
    var $rows = $wrap.children('.ymkrf-row');
    $rows.each(function(i){
      $(this).find('> .ymkrf-row__move .ymkrf-row__up').prop('disabled', i === 0);
      $(this).find('> .ymkrf-row__move .ymkrf-row__dn').prop('disabled', i === $rows.length - 1);
    });
  }
  $(document).on('click', '.ymkrf-row__up', function(){ ymkrfMove($(this).closest('.ymkrf-row'), -1); });
  $(document).on('click', '.ymkrf-row__dn', function(){ ymkrfMove($(this).closest('.ymkrf-row'),  1); });
  $('.ymkrf-rep__rows').each(function(){ ymkrfMoveBtns($(this)); });

  /* ドラッグで並べ替え。
     ≡ の持ち手だけでなく、<b>枠のどこをつかんでも動かせます</b>
     （2026/10/13 ユーザー「要素をクリックしてスライドさせれば移動できなかった?」）。

     ・入力欄・ボタン・リンクの上では始まりません（文字を選べなくなるため）。
     ・6px動かしてはじめてドラッグ開始。写真を「ただ押しただけ」のときは、
       これまでどおり写真をえらぶ画面がひらきます。 */
  var YMKRF_NODRAG = 'input,textarea,select,option,button,a,label span';

  /* おすすめポイントの写真の順番を、同じ Point の中で入れかえます
     （2026/10/19 ユーザー指示「おすすめポイントの写真を移動させたい」→「同じPointの中で順番を入れかえ」）
     ・写真の左上の「← →」で、ひとつずつ入れかわります
     ・写真をつかんで（6px 以上動かして）ドラッグしても入れかえられます
       （ただ押しただけなら、これまでどおり写真をえらぶ画面がひらきます）
     ・ALT・キャプションも、写真といっしょに動きます。自動の ALT の「（○枚目）」は、つけなおします
     ・送られる順＝画面の順なので、「更新」を押せばそのままの並びで保存されます */
  function ymkrfPicBtns($box){
    var $pics = $box.children('.ymkrf-pic');
    $pics.each(function(i){
      var $p = $(this);
      if (!$p.children('.ymkrf-pic__mv').length) {
        $p.prepend('<span class="ymkrf-pic__mv">'
          + '<button type="button" class="ymkrf-pic__l" title="ひとつ左へ">←</button>'
          + '<button type="button" class="ymkrf-pic__r" title="ひとつ右へ">→</button></span>');
      }
      $p.find('> .ymkrf-pic__mv .ymkrf-pic__l').prop('disabled', i === 0);
      $p.find('> .ymkrf-pic__mv .ymkrf-pic__r').prop('disabled', i === $pics.length - 1);
      $p.find('> .ymkrf-pic__mv').toggle($pics.length > 1);
    });
  }
  function ymkrfPicAfter($box){
    ymkrfPicBtns($box);
    var $pt = $box.closest('.ymkrf-point');
    if ($pt.length && typeof ymkrfAltSync === 'function') ymkrfAltSync($pt);
  }
  function ymkrfPicSortable($box){
    if (!$.fn.sortable || $box.data('ymkrfPicSort')) return;
    $box.data('ymkrfPicSort', 1).sortable({
      items:'> .ymkrf-pic', cursor:'grabbing', distance:6, tolerance:'pointer',
      cancel:'input,textarea,button', placeholder:'ymkrf-pic ymkrf-pic--ph',
      start:function(e, ui){ ui.placeholder.height(ui.item.outerHeight()).width(ui.item.outerWidth()); },
      stop:function(){ ymkrfPicAfter($(this)); }
    });
  }
  $('.ymkrf-grp .ymkrf-point__pics').each(function(){ ymkrfPicBtns($(this)); ymkrfPicSortable($(this)); });
  /* あとから足したポイント・写真にも効くように */
  $(document).on('mouseenter', '.ymkrf-grp .ymkrf-point__pics', function(){
    ymkrfPicBtns($(this)); ymkrfPicSortable($(this));
  });
  $(document).on('click', '.ymkrf-pic__l, .ymkrf-pic__r', function(e){
    e.preventDefault(); e.stopPropagation();
    var $p = $(this).closest('.ymkrf-pic'), $box = $p.parent();
    if ($(this).hasClass('ymkrf-pic__l')) { var $pv = $p.prevAll('.ymkrf-pic').first(); if ($pv.length) $p.insertBefore($pv); }
    else                                  { var $nx = $p.nextAll('.ymkrf-pic').first(); if ($nx.length) $p.insertAfter($nx); }
    $p.css('outline', '2px solid #fe3301'); setTimeout(function(){ $p.css('outline', ''); }, 400);
    ymkrfPicAfter($box);
  });
  $(document).on('click', '.ymkrf-grp .ymkrf-pic__add, .ymkrf-grp .ymkrf-pic__del', function(){
    var $box = $(this).closest('.ymkrf-point__pics');
    setTimeout(function(){ ymkrfPicBtns($box); }, 10);
  });

  if ($.fn.sortable) {
    $('.ymkrf-rep__rows').not('.ymkrf-rep--card .ymkrf-rep__rows')
      .sortable({ axis:'y', cursor:'grabbing', items:'.ymkrf-row',
                  distance:6, cancel:YMKRF_NODRAG, tolerance:'pointer',
                  stop:function(){ ymkrfMoveBtns($(this)); } });
    /* カードは横にもならぶので、たて方向だけに固定しません */
    $('.ymkrf-rep--card .ymkrf-rep__rows')
      .sortable({ cursor:'grabbing', items:'.ymkrf-row',
                  distance:6, cancel:YMKRF_NODRAG, tolerance:'pointer',
                  stop:function(){ ymkrfMoveBtns($(this)); } });
  }
});
</script>
	<?php
	return ob_get_clean();
}


/* ============================================================
   カテゴリページの下に出す「施工事例」ブロック

   施工事例は「部位（ymkrf_works_cat）」で分類します。
   商品カテゴリ（キッチン／お風呂 …）と同じ名前・スラッグの部位を
   自動で作っておくので、記事側は部位を選ぶだけで対応します。
   ============================================================ */

/* 商品カテゴリと同じ「部位」を用意します（無いものだけ作ります） */
add_action( 'init', function () {
	if ( get_option( 'ymkrf_works_cat_sync' ) === '1' ) return;
	if ( ! taxonomy_exists( 'ymkrf_product_cat' ) || ! taxonomy_exists( 'ymkrf_works_cat' ) ) return;

	$cats = get_terms( array( 'taxonomy' => 'ymkrf_product_cat', 'hide_empty' => false ) );
	if ( is_wp_error( $cats ) || ! $cats ) return;

	foreach ( $cats as $t ) {
		if ( ! term_exists( $t->slug, 'ymkrf_works_cat' ) ) {
			wp_insert_term( $t->name, 'ymkrf_works_cat', array( 'slug' => $t->slug ) );
		}
	}
	update_option( 'ymkrf_works_cat_sync', '1' );
}, 30 );


if ( ! function_exists( 'ymkrf_works_query' ) ) :
function ymkrf_works_query( $slug = '', $number = 3 ) {
	$args = array(
		'post_type'           => 'ymkrf_works',
		'posts_per_page'      => (int) $number,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);
	if ( $slug ) {
		$args['tax_query'] = array( array(
			'taxonomy' => 'ymkrf_works_cat',
			'field'    => 'slug',
			'terms'    => $slug,
		) );
	}
	return new WP_Query( $args );
}
endif;


/* 施工事例のカード1枚分

   ★トップページの施工事例とまったく同じ形（Before / After 比較スライダー）です。
     見た目の指定は common.css の「施工事例」、
     左右に動かす動きは common.js の initCompare が受け持ちます。

   ・Before写真 … 施工事例の編集画面（右側「施工データ」）の
                  「Before画像」で選びます。
   ・After写真  … アイキャッチ画像をそのまま使います。
   ・Before写真が未登録のときは、スライダーではなく
     アイキャッチ画像だけを同じ枠で出します（形はそろいます）。
*/
if ( ! function_exists( 'ymkrf_works_card' ) ) :
function ymkrf_works_card() {

	$id     = get_the_ID();
	$area   = get_the_terms( $id, 'ymkrf_works_area' );
	$area   = ( $area && ! is_wp_error( $area ) ) ? $area[0]->name : '';
	$part   = get_the_terms( $id, 'ymkrf_works_cat' );
	$part   = ( $part && ! is_wp_error( $part ) ) ? $part[0]->name : '';
	$price  = get_post_meta( $id, '_ymkrf_price', true );
	$period = get_post_meta( $id, '_ymkrf_period', true );

	$before = (int) get_post_meta( $id, '_ymkrf_before_img', true );
	$bimg   = $before ? wp_get_attachment_image( $before, 'medium_large', false, array( 'loading' => 'lazy', 'alt' => '施工前' ) ) : '';
	$aimg   = has_post_thumbnail( $id ) ? get_the_post_thumbnail( $id, 'medium_large', array( 'loading' => 'lazy', 'alt' => '施工後' ) ) : '';
	$link   = get_permalink( $id );
	?>
	<article class="p-work">

		<?php if ( $aimg || $bimg ) : ?>
			<?php /* トップページとまったく同じ、左右に動かして見くらべる形です。
			         Before写真がまだ入っていない事例は、トップページと同じように
			         「BEFORE 写真」の下じきを出します。
			         施工事例の編集画面 右「施工データ」→「Before写真（施工前）」を
			         入れると、その事例から本物の写真に変わります。 */ ?>
			<div class="p-compare" data-compare style="--pos:50%">
				<div class="p-compare__layer p-compare__layer--before">
					<?php if ( $bimg ) : echo $bimg; /* phpcs:ignore */ else : ?>
						<p class="p-compare__ph">BEFORE 写真</p>
					<?php endif; ?>
				</div>
				<div class="p-compare__layer p-compare__layer--after">
					<?php if ( $aimg ) : echo $aimg; /* phpcs:ignore */ else : ?>
						<p class="p-compare__ph">AFTER 写真</p>
					<?php endif; ?>
				</div>
				<span class="p-compare__tag p-compare__tag--before">BEFORE</span>
				<span class="p-compare__tag p-compare__tag--after">AFTER</span>
				<span class="p-compare__handle"></span>
				<span class="p-compare__hint">← 左右に動かして見くらべる →</span>
			</div>
		<?php endif; ?>

		<div class="p-work__body">
			<?php if ( $part || $area ) : ?>
				<p class="p-work__meta">
					<?php if ( $part ) : ?><span><?php echo esc_html( $part ); ?></span><?php endif; ?>
					<?php if ( $area ) : ?><span><?php echo esc_html( $area ); ?></span><?php endif; ?>
				</p>
			<?php endif; ?>
			<h3 class="p-work__title"><a href="<?php echo esc_url( $link ); ?>"><?php the_title(); ?></a></h3>
			<?php if ( $price || $period ) : ?>
				<p class="p-work__data">
					<?php if ( $price ) : ?><span>工事費込み <?php echo esc_html( $price ); ?></span><?php endif; ?>
					<?php if ( $period ) : ?><span>工期 <?php echo esc_html( $period ); ?></span><?php endif; ?>
				</p>
			<?php endif; ?>
		</div>

	</article>
	<?php
}
endif;


if ( ! function_exists( 'ymkrf_works_section' ) ) :
function ymkrf_works_section( $slug, $catname, $number = 3 ) {

	$q = ymkrf_works_query( $slug, $number );

	/* まだ1件も無いとき。お客様には出さず、ログイン中のスタッフにだけ案内します。 */
	if ( ! $q->have_posts() ) {
		wp_reset_postdata();
		if ( ! current_user_can( 'edit_posts' ) ) return;
		?>
		<section class="l-section" id="works">
			<div class="l-wrap">
				<div class="c-head">
					<span class="c-head__en">WORKS</span>
					<h2 class="c-head__title"><?php echo esc_html( $catname ); ?>の施工事例</h2>
				</div>
				<div class="p-col__placeholder">
					<p><b>この場所に、施工事例が新しい順で<?php echo (int) $number; ?>件並びます。</b></p>
					<p>
						ダッシュボードの「施工事例」から追加し、
						<b>部位で「<?php echo esc_html( $catname ); ?>」にチェック</b>してください。<br>
						アイキャッチ画像・エリア・工事費・工期を入れると、カードにそのまま出ます。
					</p>
					<p class="p-col__placeholder__note">
						※このご案内は、ログイン中のスタッフにだけ見えています。お客様には表示されません。
					</p>
					<p>
						<a class="p-col__all" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=ymkrf_works' ) ); ?>">
							施工事例を追加する
						</a>
					</p>
				</div>
			</div>
		</section>
		<?php
		return;
	}

	$term = $slug ? get_term_by( 'slug', $slug, 'ymkrf_works_cat' ) : null;
	$more = ( $term && ! is_wp_error( $term ) )
		? get_term_link( $term )
		: get_post_type_archive_link( 'ymkrf_works' );
	if ( is_wp_error( $more ) ) $more = get_post_type_archive_link( 'ymkrf_works' );
	?>
	<!-- 見出し・カード・ボタンとも、トップページの施工事例とそろえています。
	     背景だけは、ひとつ上の「お役立ち情報」が薄い色なので、
	     交互になるように白にしています。 -->
	<section class="l-section" id="works">
		<div class="l-wrap">
			<div class="c-head">
				<span class="c-head__en">WORKS</span>
				<h2 class="c-head__title"><?php echo esc_html( $catname ); ?>の施工事例</h2>
				<p class="c-head__lead">石川・福井の実際のお宅で、どう変わったか。金額も公開しています。</p>
			</div>
			<div class="p-works__grid">
				<?php while ( $q->have_posts() ) : $q->the_post(); ymkrf_works_card(); endwhile; ?>
			</div>
			<?php if ( $more ) : ?>
				<?php /* すぐ上の見出しに分類名が出ているので、ボタンは短くしています。
				         「洗面化粧台の…」のように長い分類だと2行になってしまうためです。 */ ?>
				<a class="c-more" href="<?php echo esc_url( $more ); ?>">施工事例をもっと見る</a>
			<?php endif; ?>
		</div>
	</section>
	<?php
	wp_reset_postdata();
}
endif;


/* ============================================================
   メーカーのロゴ

   画像は themes/ymkrf/assets/img/logo/maker/<スラッグ>.png に置きます。
   すべて 560×140 の同じ大きさで書き出してあるので、
   どのメーカーでも同じ枠におさまります。
   ロゴが無いメーカーは、これまでどおり文字で出します。
   ============================================================ */
if ( ! function_exists( 'ymkrf_maker_logo' ) ) :
function ymkrf_maker_logo( $term, $class = 'p-maker', $withname = false ) {

	if ( ! $term || is_wp_error( $term ) ) return '';
	$name = $term->name;
	$slug = $term->slug;

	$rel  = '/assets/img/logo/maker/' . $slug;
	$path = get_stylesheet_directory() . $rel;

	/* ロゴが無いときは文字にもどします */
	if ( ! file_exists( $path . '.png' ) ) {
		return '<span class="' . esc_attr( $class ) . ' ' . esc_attr( $class ) . '--text">'
		     . esc_html( $name ) . '</span>';
	}

	$uri  = get_stylesheet_directory_uri() . $rel;
	$webp = file_exists( $path . '.webp' )
		? '<source srcset="' . esc_url( $uri . '.webp' ) . '" type="image/webp">' : '';

	/* ロゴは高さだけそろえ、幅はロゴなりです。
	   読み込み中に高さが変わらないよう、実寸を width / height に入れます。 */
	$size = @getimagesize( $path . '.png' );
	$wh   = $size ? ' width="' . (int) $size[0] . '" height="' . (int) $size[1] . '"' : '';

	/* ロゴの横に、メーカー名を文字でも出します
	   （2026/09/22 ユーザー指示「SEOに強くなるようメーカー名も表示お願い」）。
	   画像のALTは補助でしかないので、文字でも書いておきます。 */
	$txt = $withname
		? '<span class="' . esc_attr( $class ) . '__name">' . esc_html( $name ) . '</span>' : '';

	/* メーカーごとの目印を付けます（例：p-maker--mitsubishi）。
	   ロゴの形はメーカーによってまちまちで、高さをそろえても
	   大きさがそろって見えないものがあります。
	   そういうメーカーだけ、CSSで大きさを直せるようにしています
	   （2026/09/24 ユーザー指示「三菱のマークだけ少し小さく見える」）。 */
	$mod = ' ' . esc_attr( $class . '--' . $slug );

	return '<span class="' . esc_attr( $class ) . $mod . '"><picture>' . $webp
	     . '<img class="' . esc_attr( $class ) . '__img" src="' . esc_url( $uri . '.png' ) . '"'
	     . $wh
	     . ' alt="' . esc_attr( $name ) . '"'
	     . ' title="' . esc_attr( $name . 'の製品です' ) . '"'
	     . ' loading="lazy" decoding="async"></picture>' . $txt . '</span>';
}
endif;


/* ============================================================
   グレードの見せかた（2026/09/01 ユーザー指示）

   給湯器の「ふろ機能」は、管理画面では「オート」「フルオート」と
   短くえらべるようにしています。
   ただ、お客様に見えるページでは「オートタイプ」のほうが分かりやすいので、
   表示するときだけ「タイプ」を付けます。
   ============================================================ */
if ( ! function_exists( 'ymkrf_grade_label' ) ) :
function ymkrf_grade_label( $g, $cat = '' ) {
	$g = trim( (string) $g );

	/* エコキュートは「フルオート」「フルオート・高圧」「フルオート・高圧・高効率」と
	   長さがまちまちなので、「タイプ」は付けません。
	   片方だけ「フルオートタイプ」になって、ちぐはぐに見えるためです。
	   （PDF・本番サイトの書き方にもそろえています） */
	if ( $cat === 'ecocute' ) return $g;

	if ( $g === 'オート' || $g === 'フルオート' ) return $g . 'タイプ';

	/* 「F」「SS」のように記号だけ入っているときは、「グレード」を付けて出します
	   （2026/09/18 ユーザー指示「グレードという文字は自動でつけて」） */
	if ( preg_match( '/^(SSS|SS|S|A|B|C|D|E|F|G|H|I|J)$/i', $g ) ) {
		return strtoupper( $g ) . 'グレード';
	}
	return $g;
}
endif;


/* ============================================================
   基本仕様の表（給湯器・エコキュート）

   入っている項目だけを返します。空の項目は出しません。
   （2026/09/01 ユーザー指示「無記入の場合はこの項目は非表示」）
   ============================================================ */
if ( ! function_exists( 'ymkrf_product_basicspec' ) ) :
function ymkrf_product_basicspec( $d ) {

	/* この表を出すのは給湯器・エコキュートだけです。
	   （ほかの分類では「設置方法」が「型（サイズ）」の意味になるため） */
	$ok = false;
	foreach ( (array) $d['cats'] as $c ) {
		if ( in_array( $c->slug, array( 'boiler', 'ecocute' ), true ) ) { $ok = true; break; }
	}
	if ( ! $ok ) return array();

	$rows = array();

	/* エコキュートは、タンクの大きさがいちばん大事なので先に出します */
	if ( ! empty( $d['tank'] ) ) {
		$v = $d['tank'] . 'L';
		if ( ! empty( $d['people'] ) ) $v .= "\n" . $d['people'];
		$rows[] = array( 'タンク容量', $v );
	} elseif ( ! empty( $d['people'] ) ) {
		$rows[] = array( '対象人数', $d['people'] );
	}

	if ( ! empty( $d['size'] ) )     $rows[] = array( '設置方法', $d['size'] );
	if ( ! empty( $d['exterior'] ) ) $rows[] = array( '外装',     $d['exterior'] );
	if ( ! empty( $d['pressure'] ) ) $rows[] = array( '給湯圧力', $d['pressure'] );

	if ( $d['power'] !== '' && $d['power'] !== null ) {
		$u = $d['powerunit'] !== '' ? $d['powerunit'] : '号';
		$rows[] = array( '給湯能力', $d['power'] . $u );
	}

	if ( ! empty( $d['dim2'] ) ) {
		/* エコキュート：2つの機械の寸法を、1行ずつ（2026/12/18） */
		$v = array();
		if ( ! empty( $d['dim'] ) ) $v[] = '貯湯ユニット：' . $d['dim'] . '（mm）';
		$v[] = 'ヒートポンプユニット：' . $d['dim2'] . '（mm）';
		$rows[] = array( '寸法', implode( "\n", $v ) );
	} elseif ( ! empty( $d['dim'] ) ) {
		$rows[] = array( '寸法', $d['dim'] . '（mm）' );
	}
	if ( ! empty( $d['weight'] ) ) $rows[] = array( '質量', $d['weight'] . 'kg' );

	/* 付属品・リモコン品番・補助金はエコキュートだけ。いちばん下に出します */
	if ( ! empty( $d['accessory'] ) ) {
		$rows[] = array( '付属品', str_replace( array( '／', '/' ), "\n", $d['accessory'] ) );
	}
	/* 補助金対応リモコンの行は出さない。「リモコン（写真つき）」のところに出します（2026/12/18） */
	if ( ! empty( $d['hojo'] ) && $d['hojo'] === '対象' ) {
		$rows[] = array( '補助金', '補助金適用の対象機種です' );
	}

	return $rows;
}
endif;


/* ============================================================
   「。」のところで改行する（2026/09/01 ユーザー指示）

   日本語は文の途中でも折り返してしまうので、
   「そ／の場合も」のような読みにくい切れ方になることがあります。
   句点のうしろで必ず改行するようにして、文のかたまりで読めるようにします。
   （文の最後の「。」では改行しません）
   ============================================================ */
if ( ! function_exists( 'ymkrf_brk' ) ) :
function ymkrf_brk( $text ) {

	$t = esc_html( trim( (string) $text ) );

	/* ① 「。」のうしろで改行します。
	     閉じカッコが続くときは、そこまでをひとかたまりにします。
	     いちばん最後の「。」では改行しません。 */
	$t = preg_replace( '/。((?:&[a-z]+;|[」』）\)])*)(?!$)/u', '。$1<br>', $t );

	/* ② 「エコジョーズ」のようなカギカッコの中の言葉が
	     途中で切れないようにします。
	     長すぎる言葉は、切れないと画面からはみ出すので、そのままにします。 */
	$t = preg_replace_callback(
		'/「[^「」]{1,14}」/u',
		function ( $m ) { return '<span class="ymkrf-nb">' . $m[0] . '</span>'; },
		$t
	);

	return $t;
}
endif;


/* ============================================================
   カラーの見出し

   キッチンは「扉カラー／天板カラー／シンクカラー」ですが、
   お風呂は「浴槽／エプロン／壁パネル …」と呼び方が変わります。
   商品ごとに `_ymkrf_lbl_<枠>` を入れておけば、その名前で出ます。
   入れなければキッチンの呼び方のままです。
   ============================================================ */
if ( ! function_exists( 'ymkrf_colorsets' ) ) :
function ymkrf_colorsets( $d, $post_id = 0 ) {

	if ( ! $post_id ) $post_id = get_the_ID();

	$def = array(
		'colors' => '扉カラー',
		'tops'   => '天板カラー',
		'sinks'  => 'シンクカラー',
		'c4'     => '',
		'c5'     => '',
		'c6'     => '',
		'c7'     => '',
		'c8'     => '',
		'c9'     => '',
		'c10'    => '',
		'c11'    => '',
		'c12'    => '',
	);

	$out = array();
	foreach ( $def as $key => $label ) {
		if ( empty( $d[ $key ] ) ) continue;
		$custom = get_post_meta( $post_id, '_ymkrf_lbl_' . $key, true );
		/* 見出しが空のときの言葉は、分類に合わせます（キッチン以外で「天板カラー」などと出さない。2026/10/21） */
		if ( ! $custom && function_exists( 'ymkrf_color_fallback' ) ) {
			$ymkrf_pc = function_exists( 'ymkrf_product_current_cat' ) ? ymkrf_product_current_cat( $post_id ) : '';
			if ( $ymkrf_pc !== '' ) $label = ymkrf_color_fallback( $key, $ymkrf_pc );
		}
		$name   = $custom ? $custom : $label;
		if ( ! $name ) $name = 'カラー';
		/* 見出しのうしろの「（全4色）」はテンプレート側が自動で付けます。
		   入力に同じものが入っていると二重になるので、ここで外します。 */
		$name = preg_replace( '/[（(]\s*全?\s*[0-9０-９]+\s*色\s*[）)]\s*$/u', '', $name );

		/* 但し書き。商品ごとに入れたいときは _ymkrf_note_<枠> に入れます。
		   「none」と入れると、既定の但し書きも出さなくなります。 */
		$cnote = get_post_meta( $post_id, '_ymkrf_note_' . $key, true );
		if ( $cnote === 'none' ) {
			$cnote = '';
		} elseif ( $cnote === '' && $key === 'colors' ) {
			/* 1つめの枠にだけ、オプション扱いの但し書きを出します */
			$cnote = ymkrf_product_cnote_default();
		}

		$out[] = array(
			'key'   => $key,
			'label' => $name,
			'rows'  => $d[ $key ],
			'note'  => $cnote,
			'size'  => (string) get_post_meta( $post_id, '_ymkrf_csize_' . $key, true ),   /* lg／md／sm／空（2026/10/21） */
		);
	}
	return $out;
}
endif;


/* ============================================================
   キッチンの「ヤマキシ標準工事内容」をそろえます

   ここに置いているのは、mu-plugin（ymkrf-setup.php）の中に入れると
   写真の取り込みなど重い処理と同じ流れに乗ってしまい、
   途中で止まったときに実行されないことがあるためです。
   このファイルはどのページを開いても必ず読み込まれます。

   内容を変えたいときは、下の配列と `ymkrf_works_ver` の番号を
   ひとつ上げてください。次にページを開いたとき1度だけ走ります。
   ============================================================ */
add_action( 'init', function () {

	$ver = '2026-08-11b';
	if ( get_option( 'ymkrf_works_ver' ) === $ver ) return;
	if ( ! post_type_exists( 'ymkrf_product' ) ) return;
	if ( ! taxonomy_exists( 'ymkrf_product_cat' ) ) return;

	$sets = array(
		'kitchen' => array(
			array( '既存流し台解体撤去工事', '古いキッチンの撤去にかかる工事です。' ),
			array( '養生工事',               '床・壁・下地を保護します。' ),
			array( '産業廃棄物処理運輸工事', '撤去した古いキッチンを廃棄処分するためにかかる費用です。' ),
			array( '水道工事',               '給水・給湯・排水の工事です。' ),
			array( '電気工事',               '設備機器の配線接続等の工事です。' ),
			array( 'ガス配管変更工事',       'ガスコンロを使うための配管工事です。' ),
			array( 'キッチンパネル設置工事', 'キッチンパネル部材費込み施工いたします。' ),
			array( '下地工事',               '大工工事です。キッチンパネル設置面の補修、補強を行います。' ),
			array( 'システムキッチン取付設置', '新しいシステムキッチンの取り付け・設置工事です。' ),
			array( 'シロッコファン取付工事', 'シロッコファンの取付工事です。' ),
		),
		'bathroom' => array(
			array( '既存ユニットバス解体撤去工事', '古い浴槽の撤去にかかる工事です。' ),
			array( '産業廃棄物処理運搬工事',       '撤去した浴槽（ユニットバス）などを廃棄処分するためにかかる費用です。' ),
			array( '水道工事',                     '給水・給湯・排水の工事です。' ),
			array( '電気工事',                     '配線の工事です。' ),
			array( '木工事',                       '脱衣所の壁下地をつくる工事です。' ),
			array( 'ユニットバス組立設置',         '新しいユニットバスの組立・設置工事です。' ),
			array( '浴室壁面造作・内装工事',       '脱衣場側の壁面を、造作する工事です。その壁面のクロスやサニタリーボードなどの内装も含みます。' ),
			array( '換気扇取付工事',               '換気扇の取り付け工事です。' ),
			array( '浴室ドア枠造作工事',           '浴室のドア枠を造作します。' ),
		),
	);

	$done = 0;
	foreach ( $sets as $catslug => $list ) {

		$term = get_term_by( 'slug', $catslug, 'ymkrf_product_cat' );
		if ( ! $term || is_wp_error( $term ) ) continue;

		$rows = array();
		foreach ( $list as $r ) $rows[] = array( 'name' => $r[0], 'text' => $r[1] );

		$ids = get_posts( array(
			'post_type'      => 'ymkrf_product',
			'posts_per_page' => -1,
			'post_status'    => 'any',
			'fields'         => 'ids',
			'tax_query'      => array( array(
				'taxonomy' => 'ymkrf_product_cat', 'field' => 'term_id', 'terms' => $term->term_id,
			) ),
		) );
		foreach ( (array) $ids as $id ) {
			update_post_meta( $id, '_ymkrf_works', $rows );
			$done++;
		}
	}

	update_option( 'ymkrf_works_ver', $ver );
	update_option( 'ymkrf_works_ver_log', sprintf( '%s に %d 件を更新', current_time( 'Y-m-d H:i' ), $done ) );
}, 20 );


/* 管理画面の上に、上の更新結果を1度だけ出します（確認用） */
add_action( 'admin_notices', function () {
	$log = get_option( 'ymkrf_works_ver_log' );
	if ( ! $log ) return;
	delete_option( 'ymkrf_works_ver_log' );
	echo '<div class="notice notice-success is-dismissible"><p>ヤマキシ標準工事内容：' . esc_html( $log ) . '</p></div>';
} );


/* ============================================================
   メーカーの選択肢を、そのカテゴリで使うものだけにします
   ------------------------------------------------------------
   （2026/09/17 ユーザー指示
     「登録画面で出てくるメーカーは、既存の登録してあるメーカーのみに
       しておいて。たくさんあって選択しにくい。例えばウッドワンなんか、
       洗面化粧台にしかないはずなのに、キッチンやエコキュートにあるのうざい」）

   いま登録してある商品を見て、「このカテゴリでは、このメーカーが使われている」
   という表を作ります。商品の登録画面では、えらんだカテゴリに関係のない
   メーカーを隠します。

   ★消すのではなく、隠すだけです。
     新しいメーカーを足したいときは「ぜんぶ出す」を押してください。
   ============================================================ */

/** カテゴリ（term_id）→ そのカテゴリで使われているメーカー（term_id）の表 */
function ymkrf_maker_map( $force = false ) {

	$hit = get_transient( 'ymkrf_maker_map' );
	if ( ! $force && is_array( $hit ) ) return $hit;

	$map = array();

	$ids = get_posts( array(
		'post_type'      => 'ymkrf_product',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	) );

	foreach ( (array) $ids as $pid ) {

		$cats = wp_get_object_terms( $pid, 'ymkrf_product_cat', array( 'fields' => 'ids' ) );
		$mks  = wp_get_object_terms( $pid, 'ymkrf_maker',       array( 'fields' => 'ids' ) );
		if ( is_wp_error( $cats ) || is_wp_error( $mks ) ) continue;
		if ( ! $cats || ! $mks ) continue;

		foreach ( $cats as $c ) {
			if ( ! isset( $map[ $c ] ) ) $map[ $c ] = array();
			foreach ( $mks as $m ) {
				if ( ! in_array( $m, $map[ $c ], true ) ) $map[ $c ][] = (int) $m;
			}
		}
	}

	set_transient( 'ymkrf_maker_map', $map, DAY_IN_SECONDS );
	return $map;
}

/** 商品を保存したら、表を作りなおします */
add_action( 'save_post_ymkrf_product', function () {
	delete_transient( 'ymkrf_maker_map' );
}, 99 );

/** 商品の登録画面で、関係のないメーカーを隠します */
add_action( 'admin_footer', function () {

	$s = get_current_screen();
	if ( ! $s || $s->post_type !== 'ymkrf_product' || $s->base !== 'post' ) return;

	$map = ymkrf_maker_map();
	if ( ! $map ) return;
	?>
	<script>
	jQuery(function ($) {

	  var MAP = <?php echo wp_json_encode( $map ); ?>;
	  var $mk = $('#ymkrf_makerchecklist');
	  if (!$mk.length) return;

	  var all = false;

	  function refresh() {

	    if (all) { $mk.find('li').show(); return; }

	    /* いまチェックされている商品カテゴリ */
	    var cats = [];
	    $('#ymkrf_product_catchecklist input:checked').each(function () {
	      cats.push(String($(this).val()));
	    });

	    /* そのカテゴリで使われているメーカー */
	    var ok = {};
	    cats.forEach(function (c) {
	      (MAP[c] || []).forEach(function (m) { ok[String(m)] = true; });
	    });

	    /* カテゴリ未選択なら、ぜんぶ出します */
	    if (!cats.length) { $mk.find('li').show(); return; }

	    $mk.find('li').each(function () {
	      var $li = $(this), $in = $li.find('input').first();
	      if (!$in.length) return;
	      /* すでにチェックが入っているものは、かならず出します */
	      $li.toggle( ok[String($in.val())] === true || $in.is(':checked') );
	    });
	  }

	  /* 「ぜんぶ出す」の切りかえ */
	  $mk.closest('.inside').append(
	    '<p style="margin:8px 0 0"><a href="#" id="ymkrf-mk-all" class="button button-small">'
	    + 'ぜんぶのメーカーを出す</a>'
	    + '<span class="description" style="display:block;margin-top:4px">'
	    + 'いまは、このカテゴリで使っているメーカーだけを出しています。</span></p>'
	  );

	  $(document).on('click', '#ymkrf-mk-all', function (e) {
	    e.preventDefault();
	    all = !all;
	    $(this).text(all ? 'このカテゴリのメーカーだけにする' : 'ぜんぶのメーカーを出す');
	    refresh();
	  });

	  $(document).on('change', '#ymkrf_product_catchecklist input', refresh);
	  refresh();
	});
	</script>
	<?php
} );


/* 分類の欄の「すべて／よく使うもの」のタブは使わないので消します
   （2026/09/17 ユーザー指示「よく使うもの　ってテキスト削除して」）
   タブが無くても「すべて」の一覧がそのまま出ます。 */
add_action( 'admin_head', function () {

	$s = get_current_screen();
	if ( ! $s || $s->base !== 'post' ) return;
	if ( strpos( (string) $s->post_type, 'ymkrf_' ) !== 0 ) return;

	echo '<style>.category-tabs{display:none !important}</style>';
} );


/* ============================================================
   足りない商品カテゴリを作ります
   ------------------------------------------------------------
   （2026/09/17 ユーザー「内装・改装が商品一覧ぺージに無いけど」）

   はじめの取り込みのあとに増やしたカテゴリは、
   ダッシュボードの「商品」に出てきません。
   ここで、足りないものだけを作ります。
   すでにあるカテゴリは、いっさいさわりません。
   ============================================================ */
add_action( 'admin_init', function () {

	$ver = '2026-09-17';
	if ( get_option( 'ymkrf_product_cat_fill' ) === $ver ) return;
	if ( ! current_user_can( 'manage_options' ) ) return;
	if ( ! taxonomy_exists( 'ymkrf_product_cat' ) ) return;

	$want = array(
		'kitchen'    => 'キッチン',
		'bathroom'   => 'お風呂',
		'toilet'     => 'トイレ',
		'lavatory'   => '洗面化粧台',
		'boiler'     => '給湯器',
		'ecocute'    => 'エコキュート',
		'window'     => '窓・断熱',     /* 2026/11/03 トップページのメニューに合わせて名前を変えました */
		'interior'   => 'クロス・床',
		/* 外壁・屋根は商品から外しましたが、専用ページがあるので消しません */
		'outer-wall' => '外壁・屋根',
	);

	$made = array();
	foreach ( $want as $slug => $name ) {
		if ( term_exists( $slug, 'ymkrf_product_cat' ) ) continue;
		$r = wp_insert_term( $name, 'ymkrf_product_cat', array( 'slug' => $slug ) );
		if ( ! is_wp_error( $r ) ) $made[] = $name;
	}

	update_option( 'ymkrf_product_cat_fill', $ver, false );
	if ( $made ) set_transient( 'ymkrf_product_cat_made', $made, 120 );
}, 8 );

/* 作ったことを1度だけお知らせします */
add_action( 'admin_notices', function () {
	$made = get_transient( 'ymkrf_product_cat_made' );
	if ( ! $made ) return;
	delete_transient( 'ymkrf_product_cat_made' );
	echo '<div class="notice notice-success is-dismissible"><p>'
	   . '足りなかった商品カテゴリを作りました：<b>' . esc_html( implode( '、', (array) $made ) ) . '</b>'
	   . '</p></div>';
} );


/* ============================================================
   内装・改装のパック料金を、商品として登録します
   ------------------------------------------------------------
   （2026/09/17 ユーザー指示
     「商品のところにカテゴリ分けして商品ページ作った方が見やすくない?」
     「どこにぺージがあるかわからないよ、それでは」）

   ページの中に直接書いていると、従業員の方が直す場所を見つけられません。
   ほかのカテゴリと同じように「商品」として登録して、
   ダッシュボードから直せるようにします。

   ★1回だけ走ります。すでに同じ名前の商品があれば、作りません。
     金額や文章を直したあとで、もういちど走って上書きすることはありません。
   ============================================================ */
add_action( 'admin_init', function () {

	$ver = '2026-09-17a';
	if ( get_option( 'ymkrf_interior_packs' ) === $ver ) return;
	if ( ! current_user_can( 'manage_options' ) ) return;

	$term = get_term_by( 'slug', 'interior', 'ymkrf_product_cat' );
	if ( ! $term || is_wp_error( $term ) ) return;      /* カテゴリができてから */

	/* name  … 商品名
	   price … 込み価格（円・税込）
	   catch … 商品名の上に出る小さな赤い文字
	   feat  … 特徴（1行ずつ）
	   order … 並び順（小さいほど上） */
	$packs = array(
		array(
			'name'  => '畳 → フローリング（6帖パック）',
			'price' => 198000,
			'catch' => '床リフォーム',
			'feat'  => array(
				array( 'ttl' => '工事の中身', 'body' => "重ね張りではなく、新規に下地を作ります。" ),
			),
			'order' => 10,
		),
		array(
			'name'  => '畳 → フローリング（8帖パック）',
			'price' => 238000,
			'catch' => '床リフォーム',
			'feat'  => array(
				array( 'ttl' => '工事の中身', 'body' => "重ね張りではなく、新規に下地を作ります。" ),
			),
			'order' => 20,
		),
		array(
			'name'  => 'フローリング → フローリング（6帖パック）',
			'price' => 158000,
			'catch' => '床リフォーム',
			'feat'  => array(
				array( 'ttl' => '工事の中身', 'body' => "既存のフローリングに重ね貼りします。\n既存の床の点検補強も行います。" ),
			),
			'order' => 30,
		),
		array(
			'name'  => 'フローリング → フローリング（8帖パック）',
			'price' => 188000,
			'catch' => '床リフォーム',
			'feat'  => array(
				array( 'ttl' => '工事の中身', 'body' => "既存のフローリングに重ね貼りします。\n既存の床の点検補強も行います。" ),
			),
			'order' => 40,
		),
		array(
			'name'  => '和室 → 洋室リフォーム（6帖）',
			'price' => 468000,
			'catch' => '部屋リフォーム',
			'feat'  => array(
				array( 'ttl' => '工事の中身', 'body' => "畳 → フローリング\n天井：クロス貼り\n壁：耐火ボード貼り＋クロス貼り" ),
			),
			'order' => 50,
		),
		array(
			'name'  => '洋室リフレッシュ（6帖）',
			'price' => 268000,
			'catch' => '部屋リフォーム',
			'feat'  => array(
				array( 'ttl' => '工事の中身', 'body' => "フローリング重ね貼り\n天井：クロス貼り\n壁：クロス貼り" ),
			),
			'order' => 60,
		),
	);

	$made = 0;
	foreach ( $packs as $p ) {

		/* 同じ名前の商品がすでにあれば、作りません */
		$dup = get_posts( array(
			'post_type'      => 'ymkrf_product',
			'post_status'    => 'any',
			'title'          => $p['name'],
			'posts_per_page' => 1,
			'fields'         => 'ids',
		) );
		if ( $dup ) continue;

		$id = wp_insert_post( array(
			'post_type'   => 'ymkrf_product',
			'post_title'  => $p['name'],
			'post_status' => 'publish',
		) );
		if ( is_wp_error( $id ) || ! $id ) continue;

		wp_set_object_terms( $id, array( (int) $term->term_id ), 'ymkrf_product_cat' );

		/* 込み価格は「商品代」に入れます。標準工事費は空です
		   （込み価格＝標準工事費＋商品代 で計算される決まりのため） */
		update_post_meta( $id, '_ymkrf_work',  '' );
		update_post_meta( $id, '_ymkrf_item',  (int) $p['price'] );
		update_post_meta( $id, '_ymkrf_total', (int) $p['price'] );
		update_post_meta( $id, '_ymkrf_catch', $p['catch'] );
		update_post_meta( $id, '_ymkrf_order', (int) $p['order'] );
		update_post_meta( $id, '_ymkrf_speclist', $p['feat'] );

		$made++;
	}

	update_option( 'ymkrf_interior_packs', $ver, false );
	if ( $made ) set_transient( 'ymkrf_interior_made', $made, 120 );
}, 9 );

add_action( 'admin_notices', function () {
	$n = get_transient( 'ymkrf_interior_made' );
	if ( ! $n ) return;
	delete_transient( 'ymkrf_interior_made' );
	echo '<div class="notice notice-success is-dismissible"><p>'
	   . '内装・改装のパック料金を <b>' . (int) $n . '件</b> 商品として登録しました。'
	   . '金額や文章は <b>商品 ＞ 内装・改装</b> から直せます。'
	   . '</p></div>';
} );


/* ============================================================
   内装・改装の登録画面から、使わない箱を消します
   ------------------------------------------------------------
   （2026/09/17 ユーザー指示
     「並び順は右にあるのでセンターにあるやつは削除
       展示店舗も削除　メーカーも削除　カテゴリも不要」）

   ★カテゴリの箱を消しても、商品はカテゴリに入ったままです。
     内装・改装の商品は、はじめから内装・改装に入っているためです。
     保存のときに外れないよう、下でもういちど付けなおしています。
   ============================================================ */
add_action( 'add_meta_boxes', function () {

	if ( ! function_exists( 'ymkrf_product_current_cat' ) ) return;
	if ( ! in_array( ymkrf_product_current_cat( get_the_ID() ), ymkrf_pack_cats(), true ) ) return;

	remove_meta_box( 'ymkrf_product_catdiv', 'ymkrf_product', 'side' );   /* 商品カテゴリ */
	remove_meta_box( 'ymkrf_makerdiv',       'ymkrf_product', 'side' );   /* メーカー */
	remove_meta_box( 'ymkrf_shopdiv',        'ymkrf_product', 'side' );   /* 展示店舗 */
}, 100 );

/* 内装・改装の商品は、保存のときにカテゴリが外れないようにします */
add_action( 'save_post_ymkrf_product', function ( $post_id ) {

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( wp_is_post_revision( $post_id ) ) return;

	/* 画面にカテゴリの箱が無かったときだけ、付けなおします */
	if ( ! isset( $_POST['ymkrf_interior_keep'] ) ) return;

	/* 画面をひらいたときの分類（クロス・床／内装・改装／窓・断熱）に付けなおします（2026/11/03） */
	$keep_slug = sanitize_title( wp_unslash( $_POST['ymkrf_interior_keep'] ) );
	if ( ! in_array( $keep_slug, ymkrf_pack_cats(), true ) ) $keep_slug = 'interior';
	$term = get_term_by( 'slug', $keep_slug, 'ymkrf_product_cat' );
	if ( $term && ! is_wp_error( $term ) ) {
		wp_set_object_terms( $post_id, array( (int) $term->term_id ), 'ymkrf_product_cat' );
	}
}, 5 );

/* カテゴリの箱を消した画面に、目じるしを1つ置いておきます */
add_action( 'edit_form_after_title', function ( $post ) {
	if ( ! $post || $post->post_type !== 'ymkrf_product' ) return;
	if ( ! function_exists( 'ymkrf_product_current_cat' ) ) return;
	$keep_now = ymkrf_product_current_cat( $post->ID );
	if ( ! in_array( $keep_now, ymkrf_pack_cats(), true ) ) return;
	echo '<input type="hidden" name="ymkrf_interior_keep" value="' . esc_attr( $keep_now ) . '">';
} );

/* 「並び順」は、まん中の入力欄には出しません（右の「公開」の下にあります）。
   上の ymkrf_product_fields_for() の $keep に入れていないので、自動で出ません。
   （2026/09/17 ユーザー指示「並び順は右にあるのでセンターにあるやつは削除」） */


/* ============================================================
   Before / After の見くらべスライダー（商品）
   （2026/09/17 ユーザー指示「施工事例みたいに写真をスライドさせてほしい」）

   施工事例と同じ形（.p-compare）で出します。
   動かす仕組みは assets/js/common.js の [data-compare] が
   サイト全体で共通に受けもっているので、ここでは形を作るだけです。

   写真を入れるのは 商品 ＞ 内装・改装 ＞「Before / After の写真」です。
   ============================================================ */

/** 写真のよこ／たての比（わからないときは 1.33） */
function ymkrf_product_ba_ar( $att_id ) {
	$m = wp_get_attachment_metadata( (int) $att_id );
	if ( is_array( $m ) && ! empty( $m['width'] ) && ! empty( $m['height'] ) ) {
		return (float) $m['width'] / (float) $m['height'];
	}
	return 1.33;
}

/**
 * 写真の左右に白い帯があるとき、写真の部分がどこからどこまでか（左端・右端の割合 0〜1）。
 * たて長の写真を、白い帯をつけて横長にした画像（施工事例 2112-0074 の After など）のためです。
 * 小さいサイズの画像で1回だけ調べて、写真のメディア情報（_ymkrf_side_bounds）に覚えておきます。
 * （2026/11/05 ユーザー「洋室リフレッシュの写真、Afterの写真、スペースの左端にもってきて」）
 */
function ymkrf_product_ba_bounds( $att_id ) {
	$att_id = (int) $att_id;
	$file   = (string) get_attached_file( $att_id );
	if ( $file === '' || ! is_file( $file ) ) return array( 0.0, 1.0 );
	$mt = (string) filemtime( $file );
	$c  = get_post_meta( $att_id, '_ymkrf_side_bounds', true );
	if ( is_array( $c ) && isset( $c['mt'], $c['l'], $c['r'] ) && $c['mt'] === $mt ) return array( (float) $c['l'], (float) $c['r'] );

	$l = 0.0; $r = 1.0;
	if ( function_exists( 'imagecreatefromstring' ) ) {
		$path = $file;
		$m = wp_get_attachment_metadata( $att_id );
		if ( is_array( $m ) && ! empty( $m['sizes']['medium']['file'] ) ) {
			$small = trailingslashit( dirname( $file ) ) . $m['sizes']['medium']['file'];
			if ( is_file( $small ) ) $path = $small;
		}
		$im = @imagecreatefromstring( (string) file_get_contents( $path ) );
		if ( $im ) {
			$w = imagesx( $im ); $h = imagesy( $im );
			$white = function ( $x ) use ( $im, $h ) {
				$n = 0; $all = 0;
				for ( $y = 0; $y < $h; $y += 4 ) {
					$all++;
					$rgb = imagecolorat( $im, $x, $y );
					if ( ( ( $rgb >> 16 ) & 255 ) > 240 && ( ( $rgb >> 8 ) & 255 ) > 240 && ( $rgb & 255 ) > 240 ) $n++;
				}
				return $all && $n / $all > 0.97;
			};
			$a = 0;      while ( $a < $w && $white( $a ) ) $a++;
			$b = $w - 1; while ( $b > $a && $white( $b ) ) $b--;
			if ( $w > 0 && $b > $a ) { $l = $a / $w; $r = ( $b + 1 ) / $w; }
			imagedestroy( $im );
		}
	}
	update_post_meta( $att_id, '_ymkrf_side_bounds', array( 'mt' => $mt, 'l' => round( $l, 4 ), 'r' => round( $r, 4 ) ) );
	return array( $l, $r );
}

/**
 * Before / After を、左右に動かして見くらべる形にします。
 * 片方しか無いときは、ふつうの写真1枚として出します。
 *
 * @param int    $before_id 施工前の写真
 * @param int    $after_id  施工後の写真
 * @param string $name      商品名（画像の説明に使います）
 */
function ymkrf_product_compare( $before_id, $after_id, $name = '' ) {

	$before_id = (int) $before_id;
	$after_id  = (int) $after_id;
	if ( ! $before_id && ! $after_id ) return '';

	$alt = function ( $which ) use ( $name ) {
		$jp = ( $which === 'before' ) ? '施工前' : '施工後';
		return trim( $name ) !== '' ? $name . 'の' . $jp . 'のようす' : $jp . 'のようす';
	};

	$img = function ( $id, $which, $style = '' ) use ( $alt ) {
		$url = wp_get_attachment_image_url( (int) $id, 'large' );
		if ( ! $url ) return '';
		return '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $alt( $which ) ) . '"'
		     . ( $style !== '' ? ' style="' . esc_attr( $style ) . '"' : '' )
		     . ' loading="lazy" decoding="async">';
	};

	/* 片方だけのとき */
	if ( ! $before_id || ! $after_id ) {
		$which = $after_id ? 'after' : 'before';
		$one   = $img( $after_id ? $after_id : $before_id, $which );
		if ( $one === '' ) return '';
		return '<div class="p-pack__solo">' . $one . '</div>';
	}

	/* 枠の形は、2枚の写真の平均に合わせます */
	$ar = ( ymkrf_product_ba_ar( $before_id ) + ymkrf_product_ba_ar( $after_id ) ) / 2;
	$ar = max( 0.8, min( 1.9, $ar ) );

	$h  = '<div class="p-compare" data-compare style="--pos:50%;--cmp-ar:' . esc_attr( round( $ar, 3 ) ) . '">';
	$h .= '<div class="p-compare__layer p-compare__layer--before">' . $img( $before_id, 'before' ) . '</div>';
	/* After の写真の左右に白い帯があるときは、写真の部分を、まん中（スライダーのつまみの位置）から右へ寄せます。
	   はじめに見たとき、右半分に After の写真がまるごと見えるようにするためです（2026/11/05） */
	$ashift = '';
	list( $al, $arr ) = ymkrf_product_ba_bounds( $after_id );
	if ( $al > 0.08 && $arr < 0.92 ) {
		$mv = min( 0.5 - $al, 1 - $arr );
		if ( $mv > 0.01 ) $ashift = 'transform:translateX(' . round( $mv * 100, 1 ) . '%)';
	}
	$h .= '<div class="p-compare__layer p-compare__layer--after"' . ( $ashift !== '' ? ' style="background:#fff"' : '' ) . '>'
	    . $img( $after_id,  'after', $ashift ) . '</div>';
	$h .= '<span class="p-compare__tag p-compare__tag--before">BEFORE</span>';
	$h .= '<span class="p-compare__tag p-compare__tag--after">AFTER</span>';
	$h .= '<span class="p-compare__handle"></span>';
	$h .= '<span class="p-compare__hint">← 左右に動かして見くらべる →</span>';
	$h .= '</div>';
	return $h;
}


/* ============================================================
   商品一覧の、使わない絞りこみを出しません
   ------------------------------------------------------------
   （2026/09/18 ユーザー「すべて／公開済み／下書き／ゴミ箱／非公開、
     分類のリンク、日付で絞り込む　これらは不要です」）

   ★もし、またゴミ箱や下書きを見たくなったら、
     下の .subsubsub の行を消してください。
     （URLの後ろに &post_status=trash を付けても開けます）
   ============================================================ */
add_filter( 'disable_months_dropdown', function ( $off, $type ) {
	return ( $type === 'ymkrf_product' ) ? true : $off;
}, 10, 2 );

add_action( 'admin_head-edit.php', function () {
	$s = get_current_screen();
	if ( ! $s || $s->post_type !== 'ymkrf_product' ) return;
	echo '<style>.post-type-ymkrf_product .subsubsub{display:none !important}</style>' . "\n";

	/* 水まわり4点セットの一覧は、列のはばをそろえます
	   （2026/09/25 ユーザー指示で列を入れかえたため） */
	$cat = isset( $_GET['ymkrf_product_cat'] )
		? sanitize_title( wp_unslash( $_GET['ymkrf_product_cat'] ) ) : '';
	if ( $cat !== YMKRF_P4_CAT ) return;

	echo '<style>
	/* プラン名がせまいと、下の「編集｜クイック編集…」がたてに折り返して
	   行がむだに高くなるので、ここは広めに取ります */
	.post-type-ymkrf_product .column-title{width:auto;min-width:15em}
	.column-ymkrf_p4_kitchen,.column-ymkrf_p4_bathroom,
	.column-ymkrf_p4_toilet,.column-ymkrf_p4_lavatory{width:10.5em}
	.column-ymkrf_p4_was,.column-ymkrf_p4_off,.column-ymkrf_p4_now{width:7.5em}
	.column-ymkrf_state{width:5em}
	.column-date{width:8.5em}
	</style>' . "\n";
} );


/* ============================================================
   キッチンの工期を、ぜんぶ4日にします（1度だけ）
   ------------------------------------------------------------
   （2026/09/18 ユーザー指示
     「キッチンの施工日数は3日から、全てキッチンは4日にして」）

   ★もう一度走らせたいときは、下の日付（版）を新しくしてください。
   ============================================================ */
add_action( 'admin_init', function () {

	$ver = '2026-09-18-kitchen4';
	if ( get_option( 'ymkrf_days_fix' ) === $ver ) return;
	if ( ! current_user_can( 'manage_options' ) ) return;
	if ( ! taxonomy_exists( 'ymkrf_product_cat' ) ) return;

	$ids = get_posts( array(
		'post_type'      => 'ymkrf_product',
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'tax_query'      => array( array(
			'taxonomy' => 'ymkrf_product_cat',
			'field'    => 'slug',
			'terms'    => 'kitchen',
		) ),
	) );

	$n = 0;
	foreach ( (array) $ids as $id ) {
		if ( (int) get_post_meta( $id, '_ymkrf_days', true ) === 4 ) continue;
		update_post_meta( $id, '_ymkrf_days', 4 );
		$n++;
	}

	update_option( 'ymkrf_days_fix', $ver, false );
	if ( $n ) set_transient( 'ymkrf_days_fixed', $n, 120 );
} );

add_action( 'admin_notices', function () {
	$n = get_transient( 'ymkrf_days_fixed' );
	if ( ! $n ) return;
	delete_transient( 'ymkrf_days_fixed' );
	echo '<div class="notice notice-success is-dismissible"><p>'
	   . 'キッチンの工期を <b>' . (int) $n . '件</b> 4日に直しました。'
	   . '</p></div>';
} );


/* ============================================================
   「商品データ（基本）」は、かならずいちばん上に
   ------------------------------------------------------------
   （2026/09/18 ユーザー指示「商品データ（基本）は必ず一番上に」）

   WordPressは、箱をドラッグして並べかえた順番を人ごとに覚えています。
   そのため、うっかり下げてしまうと、次に開いたときも下のままになります。
   ここで、いつも先頭に来るようにそろえます。
   ============================================================ */
add_filter( 'get_user_option_meta-box-order_ymkrf_product', function ( $order ) {

	if ( ! is_array( $order ) ) return $order;

	$me = 'ymkrf_product_basic';

	/* ほかの列に入っていたら、そこからは外します */
	foreach ( array( 'side', 'advanced' ) as $col ) {
		if ( empty( $order[ $col ] ) ) continue;
		$ids = array_values( array_diff( array_filter( explode( ',', $order[ $col ] ) ), array( $me ) ) );
		$order[ $col ] = implode( ',', $ids );
	}

	$ids = ! empty( $order['normal'] ) ? array_filter( explode( ',', $order['normal'] ) ) : array();
	$ids = array_values( array_diff( $ids, array( $me ) ) );
	array_unshift( $ids, $me );
	$order['normal'] = implode( ',', $ids );

	return $order;
} );


/* ============================================================
   ダッシュボードの商品一覧で、商品名の上に「種類」を出します
   （2026/09/24 ユーザー指示
     「ダッシュボードの一覧の商品名の上にガスコンロかIHを表示してほしい」）

   ワードプレスの一覧の「商品名」は、そのままでは前に何も足せないので、
   画面ができあがったあとに、商品名の上へ1行差しこんでいます。
   ============================================================ */
add_action( 'admin_footer', function () {

	$sc = get_current_screen();
	if ( ! $sc || $sc->id !== 'edit-ymkrf_product' ) return;

	global $wp_query;
	$map = array();
	foreach ( (array) $wp_query->posts as $p ) {
		$k = trim( (string) get_post_meta( $p->ID, '_ymkrf_ihtype', true ) );
		if ( $k !== '' ) $map[ (int) $p->ID ] = $k;
	}
	if ( ! $map ) return;
	?>
	<style>
	  .ymkrf-kindline{
	    display:block; margin:0 0 1px;
	    font-size:11px; font-weight:700; color:#787c82; letter-spacing:.02em;
	  }
	</style>
	<script>
	jQuery(function ($) {
	  var K = <?php echo wp_json_encode( $map ); ?>;
	  $.each(K, function (id, name) {
	    var $ttl = $('#post-' + id).find('.row-title').first();
	    if (!$ttl.length) return;
	    var $box = $ttl.closest('strong');
	    if (!$box.length) $box = $ttl;
	    if ($box.prev('.ymkrf-kindline').length) return;   /* 二重に出しません */
	    $('<span class="ymkrf-kindline"></span>').text(name).insertBefore($box);
	  });
	});
	</script>
	<?php
} );


/* ============================================================
   その商品の施工事例（商品名・型番が合うものを上位に）
   ------------------------------------------------------------
   （2026/09/24 ユーザー指示
     「キッチン、バスルーム、トイレ、洗面化粧台、エコキュートに関しては、
       まず商品名や型番が一致するものを上位にみせるようにできない？」
     「4点セットは該当する商品名のものが上位に来るように」）

   つぎの順に集めます。ダブったものは、先に見つかったほうを残します。

     ① 施工事例の「使った商品」に、その商品がえらばれているもの（いちばん確か）
     ② 施工事例の題名・本文・「商品名（文字）」に、商品名か型番が入っているもの
     ③ 同じ部位の施工事例（新しい順）

   ★①②で足りればそこで止まります。③はうめ合わせです。
   ============================================================ */
if ( ! function_exists( 'ymkrf_works_for_product' ) ) :
function ymkrf_works_for_product( $product_id, $n = 3 ) {

	$product_id = (int) $product_id;
	if ( ! $product_id ) return array();

	$out = array();
	$add = function ( $ids ) use ( &$out, $n ) {
		foreach ( (array) $ids as $one ) {
			$one = (int) $one;
			if ( $one && ! in_array( $one, $out, true ) ) $out[] = $one;
			if ( count( $out ) >= $n ) return;
		}
	};

	/* ---- ① 「使った商品」でえらばれているもの ---- */
	$byid = get_posts( array(
		'post_type'      => 'ymkrf_works',
		'post_status'    => 'publish',
		'posts_per_page' => (int) $n * 3,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'meta_query'     => array( array(
			'key' => '_ymkrf_products', 'value' => (string) $product_id, 'compare' => 'LIKE',
		) ),
	) );
	/* 「1」と「12」を取りちがえないよう、1件ずつ確かめます */
	$ok = array();
	foreach ( (array) $byid as $w ) {
		$v = (string) get_post_meta( $w, '_ymkrf_products', true );
		$list = array_filter( array_map( 'intval', explode( ',', $v ) ) );
		if ( in_array( $product_id, $list, true ) ) $ok[] = $w;
	}
	$add( $ok );
	if ( count( $out ) >= $n ) return $out;

	/* ---- ② 商品名・型番が文字として入っているもの ---- */
	$words = array();
	$nm = trim( (string) get_post_meta( $product_id, '_ymkrf_name', true ) );
	if ( $nm === '' ) $nm = (string) get_the_title( $product_id );
	$mo = trim( (string) get_post_meta( $product_id, '_ymkrf_model', true ) );

	/* みじかい言葉は、関係ない事例まで当たってしまうので使いません */
	if ( mb_strlen( $nm, 'UTF-8' ) >= 3 ) $words[] = $nm;
	if ( strlen( $mo ) >= 4 )             $words[] = $mo;

	if ( $words ) {
		global $wpdb;
		$like = array();
		$vals = array();
		foreach ( $words as $w ) {
			$l = '%' . $wpdb->esc_like( $w ) . '%';
			$like[] = "( p.post_title LIKE %s OR p.post_content LIKE %s OR m.meta_value LIKE %s )";
			$vals[] = $l; $vals[] = $l; $vals[] = $l;
		}
		$sql = "SELECT DISTINCT p.ID FROM {$wpdb->posts} p
		          LEFT JOIN {$wpdb->postmeta} m
		            ON ( m.post_id = p.ID AND m.meta_key = '_ymkrf_product_text' )
		         WHERE p.post_type = 'ymkrf_works' AND p.post_status = 'publish'
		           AND ( " . implode( ' OR ', $like ) . " )
		         ORDER BY p.post_date DESC LIMIT " . ( (int) $n * 3 );

		$hit = $wpdb->get_col( $wpdb->prepare( $sql, $vals ) );   /* phpcs:ignore */
		$add( $hit );
		if ( count( $out ) >= $n ) return $out;
	}

	/* ---- ③ 同じ部位の施工事例でうめます ---- */
	$cat = function_exists( 'ymkrf_product_current_cat' ) ? ymkrf_product_current_cat( $product_id ) : '';
	if ( $cat === '' ) return $out;

	$more = get_posts( array(
		'post_type'      => 'ymkrf_works',
		'post_status'    => 'publish',
		'posts_per_page' => (int) $n - count( $out ),
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'post__not_in'   => $out ? $out : array( 0 ),
		'tax_query'      => array( array(
			'taxonomy' => 'ymkrf_works_cat', 'field' => 'slug', 'terms' => $cat,
		) ),
	) );
	$add( $more );

	return $out;
}
endif;


/* ------------------------------------------------------------
   1回だけ：アメージュZ 高機能モデルのURLを変えます
   /products/toilet/toilet-amage-z-premium/ → /products/toilet/toilet-amage-z-high/
   （2026/10/21 ユーザー指示「プレミアムはちがうような。ハイスペックな機能がある」→「toilet-amage-z-highにするわ」）
   ・WordPress が前のURLを「_wp_old_slug」に覚えるので、前のURLで来ても新しいURLへ自動で移ります。
   ・終わったら、オプション ymkrf_slug_amagez_high_v1 に結果を残します。
   ------------------------------------------------------------ */
add_action( 'init', function () {
	if ( get_option( 'ymkrf_slug_amagez_high_v1' ) ) return;
	$old = get_posts( array(
		'post_type' => 'ymkrf_product', 'name' => 'toilet-amage-z-premium',
		'post_status' => 'any', 'posts_per_page' => 1,
	) );
	$taken = get_posts( array(
		'post_type' => 'ymkrf_product', 'name' => 'toilet-amage-z-high',
		'post_status' => 'any', 'posts_per_page' => 1, 'fields' => 'ids',
	) );
	if ( ! $old ) { update_option( 'ymkrf_slug_amagez_high_v1', 'skip:not-found', false ); return; }
	if ( $taken ) { update_option( 'ymkrf_slug_amagez_high_v1', 'skip:taken', false ); return; }
	$r = wp_update_post( array( 'ID' => $old[0]->ID, 'post_name' => 'toilet-amage-z-high' ), true );
	update_option( 'ymkrf_slug_amagez_high_v1', is_wp_error( $r ) ? 'error:' . $r->get_error_message() : 'done:' . $old[0]->ID, false );
}, 99 );


/* ------------------------------------------------------------
   ごみ箱マークを押したら「削除しますか？」と聞きます
   （2026/10/27 ユーザー指示「ゴミ箱マーククリックした後、削除しますか?と聞いてほしい。
     間違ってクリックする場合もあるし」）

   ・ブラウザの確認の窓ではなく、押したマークのすぐ横に小さな吹き出しを出します。
   ・「やめる」・吹き出しの外を押す・Esc で、何もしません。
   ・「削除する」を押したときだけ、これまでどおり消えます（「更新」を押すまでサイトには出ません）。
   ・対象：行のごみ箱／カラーの枠のごみ箱／おすすめポイントのまとまりのごみ箱／カタログの ×
   ------------------------------------------------------------ */
add_action( 'admin_footer', function () {
	$sc = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $sc || $sc->base !== 'post' || $sc->post_type !== 'ymkrf_product' ) return;
	?>
	<style>
	  .ymkrf-ask{position:absolute;z-index:100050;background:#fff;border:2px solid #b32d2e;border-radius:12px;
	    box-shadow:0 10px 30px rgba(0,0,0,.18);padding:12px 14px;width:260px;font-size:13px;line-height:1.6}
	  .ymkrf-ask b{display:block;font-size:14px;color:#b32d2e;margin-bottom:2px}
	  .ymkrf-ask small{display:block;color:#787878;font-size:11.5px}
	  .ymkrf-ask__btns{display:flex;gap:8px;margin-top:10px}
	  .ymkrf-ask__btns button{flex:1;border-radius:8px;padding:6px 8px;font-weight:700;cursor:pointer;font-size:13px}
	  .ymkrf-ask__yes{background:#b32d2e;border:1px solid #b32d2e;color:#fff}
	  .ymkrf-ask__yes:hover{background:#8a2424}
	  .ymkrf-ask__no{background:#fff;border:1px solid #c3c4c7;color:#1d2327}
	  .ymkrf-ask::before{content:"";position:absolute;top:-9px;right:var(--ymkrf-ask-tip,18px);width:14px;height:14px;
	    background:#fff;border-left:2px solid #b32d2e;border-top:2px solid #b32d2e;transform:rotate(45deg)}
	  .is-ymkrf-asking{outline:3px solid rgba(179,45,46,.35);outline-offset:2px;border-radius:12px}
	</style>
	<script>
	(function () {
	  var SEL = '.ymkrf-row__del, .ymkrf-cframe__x, .ymkrf-grp__del, .ymkrf-cat__x';
	  var pop = null, target = null;

	  function what(b) {
	    if (b.matches('.ymkrf-cat__x'))   return ['カタログの内容を消しますか？', 'URL・ページのメモ・画像が空になります。'];
	    if (b.matches('.ymkrf-cframe__x')) return ['このカラーの枠を削除しますか？', '見出しと色見本がぜんぶ消えます。'];
	    if (b.matches('.ymkrf-grp__del'))  return ['このまとまりを削除しますか？', '見出し・説明・写真がぜんぶ消えます。'];
	    return ['この項目を削除しますか？', ''];
	  }
	  function boxOf(b) {
	    return b.closest('.ymkrf-cframe, .ymkrf-grp, .ymkrf-row, .postbox');
	  }
	  function close() {
	    if (pop) { pop.remove(); pop = null; }
	    if (target) { var bx = boxOf(target); if (bx) bx.classList.remove('is-ymkrf-asking'); target = null; }
	    document.removeEventListener('keydown', onKey, true);
	  }
	  function onKey(e) { if (e.key === 'Escape') { e.preventDefault(); close(); } }

	  function ask(b) {
	    close();
	    target = b;
	    var t = what(b);
	    pop = document.createElement('div');
	    pop.className = 'ymkrf-ask';
	    pop.setAttribute('role', 'alertdialog');
	    pop.innerHTML = '<b></b><small></small><small>「更新」を押すまで、サイトには反映されません。</small>'
	      + '<div class="ymkrf-ask__btns"><button type="button" class="ymkrf-ask__no">やめる</button>'
	      + '<button type="button" class="ymkrf-ask__yes">削除する</button></div>';
	    pop.querySelector('b').textContent = t[0];
	    var sm = pop.querySelectorAll('small')[0];
	    if (t[1]) sm.textContent = t[1]; else sm.remove();
	    document.body.appendChild(pop);
	    /* 押したマークの下に出します（画面の右にはみ出さないように） */
	    var r = b.getBoundingClientRect(), w = pop.offsetWidth;
	    var left = Math.min(Math.max(8, r.right - w + 6), document.documentElement.clientWidth - w - 8);
	    pop.style.left = (left + window.scrollX) + 'px';
	    pop.style.top  = (r.bottom + window.scrollY + 10) + 'px';
	    pop.style.setProperty('--ymkrf-ask-tip', Math.max(10, Math.min(w - 24, left + w - (r.left + r.width / 2) - 7)) + 'px');
	    var bx = boxOf(b); if (bx) bx.classList.add('is-ymkrf-asking');
	    pop.querySelector('.ymkrf-ask__no').addEventListener('click', close);
	    pop.querySelector('.ymkrf-ask__yes').addEventListener('click', function () {
	      var btn = target; close();
	      btn._ymkrfOk = true;
	      btn.click();   /* ここから、これまでどおりの「消す」が動きます */
	    });
	    pop.querySelector('.ymkrf-ask__no').focus({ preventScroll: true });
	    document.addEventListener('keydown', onKey, true);
	  }

	  /* ほかの「消す」の動きより先に受けとめます */
	  window.addEventListener('click', function (e) {
	    var b = e.target.closest ? e.target.closest(SEL) : null;
	    if (!b) { if (pop && !pop.contains(e.target)) close(); return; }
	    if (b._ymkrfOk) { b._ymkrfOk = false; return; }
	    /* カラーの枠が最後の1つのときは、これまでどおり「1つは残してください」を出します */
	    if (b.matches('.ymkrf-cframe__x:not(.ymkrf-cat__x)')
	        && document.querySelectorAll('.ymkrf-cframe:not(.is-off) .ymkrf-cframe__del').length <= 1) return;
	    e.preventDefault();
	    e.stopImmediatePropagation();
	    ask(b);
	  }, true);
	})();
	</script>
	<?php
}, 120 );


/* キッチン・お風呂・トイレ・洗面化粧台の登録画面では、右の「順序」の番号を出さず、
   「グレード順（同じなら価格の安い順）で自動で並びます」と出します（2026/10/27） */
add_action( 'admin_footer', function () {
	$sc = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
	if ( ! $sc || $sc->base !== 'post' || $sc->post_type !== 'ymkrf_product' ) return;
	global $post;
	$cat = function_exists( 'ymkrf_product_current_cat' ) ? ymkrf_product_current_cat( $post ? $post->ID : 0 ) : '';
	$gc  = function_exists( 'ymkrf_grade_sorted_cats' ) ? ymkrf_grade_sorted_cats() : array();
	if ( ! in_array( $cat, $gc, true ) ) return;
	?>
	<script>
	(function () {
	  var mo = document.getElementById('menu_order');
	  if (!mo) return;
	  mo.style.display = 'none';
	  var lab = document.querySelector('label[for="menu_order"]');
	  var p = mo.closest('p') || mo.parentNode;
	  var note = document.createElement('p');
	  note.style.cssText = 'margin:6px 0 0;font-size:12.5px;color:#50575e;line-height:1.7';
	  note.textContent = '並び順は、グレード順（同じグレードなら価格の安い順）で自動で決まります。番号を入れる必要はありません。';
	  p.parentNode.insertBefore(note, p.nextSibling);
	  if (lab) lab.closest('p') ? lab.closest('p').style.display = 'none' : lab.style.display = 'none';
	})();
	</script>
	<?php
}, 130 );


/* エコキュート：これまで「補助金対応リモコン品番」に入っていた品番を、1回だけ「リモコン（写真つき）」の1つめに写します。
   写真・説明はあとから入れてください。もとの品番の欄の中身は消しません（2026/12/18） */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_eco_remotes_v1' ) === '1' ) return;
	update_option( 'ymkrf_eco_remotes_v1', '1', false );
	$ids = get_posts( array( 'post_type' => 'ymkrf_product', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids',
	                         'tax_query' => array( array( 'taxonomy' => 'ymkrf_product_cat', 'field' => 'slug', 'terms' => 'ecocute' ) ) ) );
	foreach ( (array) $ids as $id ) {
		$rm = trim( (string) get_post_meta( $id, '_ymkrf_remote', true ) );
		if ( $rm === '' ) continue;
		$have = get_post_meta( $id, '_ymkrf_remotes', true );
		if ( is_array( $have ) && $have ) continue;
		update_post_meta( $id, '_ymkrf_remotes', array( array( 'img' => '', 'alt' => '', 'ttl' => '補助金対応リモコン ' . $rm, 'text' => '' ) ) );
	}
} );

/* 「リモコン（写真つき）」の登録欄を広く・入れやすく（2026/12/18 ユーザー「リモコン登録のところ、もっと」）。
   よこ2つ並び。1つの枠の中は、左に写真・右に名前と説明。説明の欄は高め */
add_action( 'admin_head-post.php',     'ymkrf_remotes_admin_css' );
add_action( 'admin_head-post-new.php', 'ymkrf_remotes_admin_css' );
function ymkrf_remotes_admin_css() {
	$s = get_current_screen();
	if ( ! $s || $s->post_type !== 'ymkrf_product' ) return;
	echo '<style>
	.ymkrf-rep[data-key="_ymkrf_remotes"] .ymkrf-rep__rows{grid-template-columns:repeat(2,minmax(0,1fr))!important;gap:14px}
	.ymkrf-rep[data-key="_ymkrf_remotes"] .ymkrf-row{padding:44px 14px 14px!important}
	.ymkrf-rep[data-key="_ymkrf_remotes"] .ymkrf-row__body{display:grid!important;grid-template-columns:170px minmax(0,1fr)!important;grid-template-rows:auto auto auto;column-gap:14px;row-gap:8px;align-items:start}
	.ymkrf-rep[data-key="_ymkrf_remotes"] .ymkrf-row__body > :first-child{grid-row:1 / span 3}
	.ymkrf-rep[data-key="_ymkrf_remotes"] .ymkrf-img__prev{aspect-ratio:1/1;width:170px!important;box-sizing:border-box;padding:8%}
	.ymkrf-rep[data-key="_ymkrf_remotes"] input[type=text]{width:100%;font-size:14px}
	.ymkrf-rep[data-key="_ymkrf_remotes"] textarea{width:100%;min-height:96px;font-size:14px;line-height:1.6}
	.ymkrf-rep[data-key="_ymkrf_remotes"] .ymkrf-rep__addcard{min-height:200px}
	@media (max-width:1100px){
	  .ymkrf-rep[data-key="_ymkrf_remotes"] .ymkrf-rep__rows{grid-template-columns:minmax(0,1fr)!important}
	}
	@media (max-width:600px){
	  .ymkrf-rep[data-key="_ymkrf_remotes"] .ymkrf-row__body{grid-template-columns:minmax(0,1fr)!important}
	  .ymkrf-rep[data-key="_ymkrf_remotes"] .ymkrf-row__body > :first-child{grid-row:auto}
	  .ymkrf-rep[data-key="_ymkrf_remotes"] .ymkrf-img__prev{width:100%!important;max-width:220px}
	}
	</style>';
}
