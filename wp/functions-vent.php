<?php
/**
 * functions-vent.php ─ 換気扇のご案内ページ（トイレ・洗面所／浴室・脱衣所／部屋の換気扇）
 * 置き場所： wp-content/themes/ymkrf/inc/functions-vent.php
 *
 * （2026/12/10 ユーザー「換気扇・レンジフード、各商品ページの下に3つのリンクバナー作ってほしい」
 *   「トイレの換気扇／お風呂の浴室換気暖房機／部屋用の換気扇　この3つに特化したページを別で作って紹介したい」
 *   「でも値段は、見積もりしないとわからない」→「ちょっと作ってみて」）
 *
 * ■ ページ（固定ページ。ダッシュボード ＞ 固定ページ で本文を直せます）
 *   /products/ventilation/toilet-fan/  トイレ・洗面所の換気扇交換
 *   /products/ventilation/bath-dryer/  浴室・脱衣所の暖房機（浴室換気暖房乾燥機）の交換
 *   /products/ventilation/room-fan/    部屋の換気扇・24時間換気扇の交換
 *   ・本文（困りごと・交換の目安・よくある質問など）は固定ページの本文。直せます
 *   ・自動で出るもの：参考価格（当社の施工事例の金額から）・施工事例・ほかの換気扇のバナー・ご相談ボタン
 *
 * ■ 参考価格
 *   施工事例の「換気扇・レンジフード」の中から、題名・工事の内容・使った商品にその言葉があるものを集め、
 *   工事費の幅（安いほうから2割〜8割のあいだ）と、まん中の金額を出します（5件未満なら「お見積りいたします」）。決まった価格ではないので
 *   「参考」とし、現地調査・お見積り（無料）で確かめていただく書き方にしています。
 *   施工事例を登録・直すと、12時間以内に（保存したときにすぐ）数えなおします。
 *
 *   /products/ventilation/range-hood/  キッチンのレンジフード交換（2026/12/11 追加）
 *
 * ■ バナー
 *   ymkrf_vent_banners() … 3つのページへのカード。レンジフードの商品ページの下と、この3ページに出します。
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** 3つのページの決まり */
function ymkrf_vent_defs() {
	return array(
		'toilet' => array(
			'slug'  => 'toilet-fan',
			/* 浴室の換気扇（暖房なし）も同じ天井の小さな換気扇なので、ここに入れます（2026/12/10。施工事例の数が少なく、目安が出せないため） */
			'title' => 'トイレ・お風呂・洗面所の換気扇交換',
			'short' => 'トイレの換気扇',
			'lead'  => '音が大きい・回らない・においや湿気がこもる。トイレ・お風呂・洗面所の天井の換気扇の交換を、取り外しから処分・取り付けまで承ります。',
			'card'  => '匂いがこもる・異音がする',
			're'    => '/トイレ|便所|洗面所|浴室|風呂/u',
			'not'   => '/レンジフード|シロッコ|台所|キッチン|暖房|乾燥機|バス乾|カワック|便器|便座|ウォシュレット|ユニットバス|浴槽/u',
		),
		'bath' => array(
			'slug'  => 'bath-dryer',
			'title' => '浴室・脱衣所の暖房機の交換',
			'short' => '浴室・脱衣所の換気扇・暖房機',
			'lead'  => '冬の寒いお風呂・脱衣所をあたたかく。浴室換気暖房乾燥機・脱衣所の暖房機の交換を承ります。雨の日の洗濯物干しにも。',
			'card'  => 'カラっとさせたい・寒くて億劫なバスタイムを解決！',
			're'    => '/暖房|乾燥機|カワック|ドライファン|三乾王|バス乾/u',
			'not'   => '/レンジフード|シロッコ|台所|キッチン|ユニットバス|浴槽/u',
		),
		/* キッチンのレンジフード（2026/12/11 ユーザー「キッチンの詳しく見るも、お見積もりします から入ってよ」→ 案内ページを作る）。
		   バナーでは、ほかの3つとちがい「自分のカードの場所に入れる」形で出します（ymkrf_vent_kitchen_card） */
		'kitchen' => array(
			'slug'  => 'range-hood',
			'title' => 'キッチンのレンジフード交換',
			'short' => 'キッチンの換気扇',
			'lead'  => '油汚れが落ちない・音が大きい・吸い込みが弱い。キッチンのレンジフード（換気扇）の交換を、取り外しから処分・取り付けまで承ります。',
			'card'  => '最新のレンジフード',
			're'    => '/レンジフード|シロッコ|プロペラファン|台所の換気扇|キッチンの換気扇/u',
			'not'   => '/システムキッチン|キッチン本体|キッチン交換|キッチンリフォーム|ユニットバス|浴室|トイレ|便器|洗面/u',
		),
		'room' => array(
			'slug'  => 'room-fan',
			'title' => '部屋の換気扇・24時間換気扇の交換',
			'short' => '部屋の換気扇・24時間換気',
			'lead'  => 'お部屋の換気扇や、止めずに使う24時間換気の換気扇の交換を承ります。音やにおい、湿気が気になったらご相談ください。',
			'card'  => '24時間換気の音・不調に',
			're'    => '/部屋|居間|リビング|和室|洋室|寝室|居室|24時間|２４時間|パイプファン|有圧|壁付/u',
			'not'   => '/レンジフード|シロッコ|台所|キッチン|暖房|乾燥機/u',
		),
	);
}

/** 固定ページの ID（無ければ 0） */
function ymkrf_vent_page_id( $key ) {
	$ids = get_posts( array( 'post_type' => 'page', 'post_status' => array( 'publish', 'draft', 'private' ), 'posts_per_page' => 1, 'fields' => 'ids',
	                         'meta_key' => '_ymkrf_vent_key', 'meta_value' => $key ) );
	return $ids ? (int) $ids[0] : 0;
}

/** いま見ているページのキー（toilet / bath / room。ちがえば ''） */
function ymkrf_vent_current_key() {
	if ( ! is_page() ) return '';
	return (string) get_post_meta( get_queried_object_id(), '_ymkrf_vent_key', true );
}

/* ============================================================
   1. URL：/products/ventilation/toilet-fan/ など（換気扇・レンジフードの中のページに見えるように）
   ============================================================ */
add_action( 'init', function () {
	$slugs = implode( '|', wp_list_pluck( ymkrf_vent_defs(), 'slug' ) );
	add_rewrite_rule( '^products/ventilation/(' . $slugs . ')/?$', 'index.php?pagename=$matches[1]', 'top' );
}, 0 );   /* 商品のURLのルール（/products/分類/商品/）より先に入れる（あとだと商品として探して404になる） */
/* ルールの作り直しは、ほかのルールがぜんぶそろってから（wp_loaded）1回だけ */
add_action( 'wp_loaded', function () {
	if ( get_option( 'ymkrf_vent_rewrite_v4' ) === '1' ) return;
	flush_rewrite_rules( false );
	update_option( 'ymkrf_vent_rewrite_v4', '1', false );
} );

add_filter( 'page_link', function ( $link, $post_id ) {
	$key = (string) get_post_meta( $post_id, '_ymkrf_vent_key', true );
	if ( $key === '' ) return $link;
	$d = ymkrf_vent_defs();
	if ( ! isset( $d[ $key ] ) || get_post_status( $post_id ) !== 'publish' ) return $link;
	return home_url( '/products/ventilation/' . $d[ $key ]['slug'] . '/' );
}, 10, 2 );

/* /toilet-fan/ のように直接来たときは、新しいURLへ */
add_action( 'template_redirect', function () {
	$key = ymkrf_vent_current_key();
	if ( $key === '' ) return;
	$want = get_permalink( get_queried_object_id() );
	$now  = ( is_ssl() ? 'https://' : 'http://' ) . ( $_SERVER['HTTP_HOST'] ?? '' ) . strtok( (string) ( $_SERVER['REQUEST_URI'] ?? '' ), '?' );   /* phpcs:ignore */
	if ( $want && untrailingslashit( $now ) !== untrailingslashit( $want ) && ! is_preview() ) {
		wp_safe_redirect( $want, 301 );
		exit;
	}
} );

/* 見た目のファイルは ymkrf-vent.php、CSS は施工事例のカードを使うので works.css も読みます */
add_filter( 'template_include', function ( $t ) {
	if ( ymkrf_vent_current_key() === '' ) return $t;
	$f = get_stylesheet_directory() . '/ymkrf-vent.php';
	return file_exists( $f ) ? $f : $t;
}, 99 );
add_action( 'wp_enqueue_scripts', function () {
	if ( ymkrf_vent_current_key() === '' ) return;
	$dir = get_stylesheet_directory_uri();
	$ver = defined( 'YMKRF_VER' ) ? YMKRF_VER : null;
	wp_enqueue_style( 'ymkrf-page', $dir . '/assets/css/page.css', array( 'ymkrf-common' ), $ver );
	wp_enqueue_style( 'ymkrf-works', $dir . '/assets/css/works.css', array( 'ymkrf-page' ), $ver );
}, 30 );

/* ブラウザのタブ・検索結果の題名：「トイレ・洗面所の換気扇交換｜参考価格・施工事例｜石川・福井」 */
function ymkrf_vent_doc_title() {
	$key = ymkrf_vent_current_key();
	if ( $key === '' ) return '';
	$d = ymkrf_vent_defs();
	return $d[ $key ]['title'] . '｜参考価格・施工事例｜石川・福井 | ' . get_bloginfo( 'name' );
}
add_filter( 'pre_get_document_title', function ( $t ) { $n = ymkrf_vent_doc_title(); return $n !== '' ? $n : $t; }, 99 );
add_filter( 'ssp_output_title',       function ( $t ) { $n = ymkrf_vent_doc_title(); return $n !== '' ? $n : $t; }, 99 );
add_filter( 'ssp_output_og_title',    function ( $t ) { $n = ymkrf_vent_doc_title(); return $n !== '' ? $n : $t; }, 99 );
add_action( 'wp_head', function () {
	$key = ymkrf_vent_current_key();
	if ( $key === '' ) return;
	$d = ymkrf_vent_defs();
	echo '<meta name="description" content="' . esc_attr( $d[ $key ]['lead'] . ' 石川・福井のリフォームヤマキシ。現地調査・お見積りは無料です。' ) . '">' . "\n";
}, 2 );

/* ============================================================
   2. 施工事例から集める・参考価格
   ============================================================ */

/** 「51万円」「約3.5万円」「35,000円」「12万8千円」→ 円（読めなければ 0） */
function ymkrf_vent_yen( $s ) {
	$s = mb_convert_kana( (string) $s, 'n', 'UTF-8' );
	$s = str_replace( array( ',', '，', ' ', '　' ), '', $s );
	if ( preg_match( '/([0-9]+(?:\.[0-9]+)?)万(?:([0-9]+)千)?/u', $s, $m ) ) {
		return (int) round( (float) $m[1] * 10000 + ( isset( $m[2] ) ? (int) $m[2] * 1000 : 0 ) );
	}
	if ( preg_match( '/([0-9]{4,})/', $s, $m ) ) return (int) $m[1];
	return 0;
}

/** そのページに当てはまる施工事例（公開・下書きとも）。array( array( id, status, yen ) … ) */
function ymkrf_vent_works( $key ) {
	$d = ymkrf_vent_defs();
	if ( ! isset( $d[ $key ] ) ) return array();
	$tk = 'ymkrf_vent_works_' . $key;
	$c  = get_transient( $tk );
	if ( is_array( $c ) ) return $c;
	$ids = get_posts( array( 'post_type' => 'ymkrf_works', 'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
	                         'posts_per_page' => -1, 'fields' => 'ids',
	                         'tax_query' => array( array( 'taxonomy' => 'ymkrf_works_cat', 'field' => 'slug', 'terms' => 'ventilation' ) ) ) );
	$out = array();
	foreach ( $ids as $id ) {
		/* 題名は「換気扇・レンジフード交換の事例…」と自動で付くので見ない。工事の内容・使った商品・本文・担当者コメントで見分ける */
		$txt = wp_strip_all_tags( (string) get_post_field( 'post_content', $id ) ) . "\n"
		     . get_post_meta( $id, '_ymkrf_work_items', true ) . "\n" . get_post_meta( $id, '_ymkrf_product_text', true ) . "\n"
		     . get_post_meta( $id, '_ymkrf_works_comment', true );
		if ( ! preg_match( $d[ $key ]['re'], $txt ) ) continue;
		if ( ! empty( $d[ $key ]['not'] ) && preg_match( $d[ $key ]['not'], $txt ) ) continue;   /* キッチンなどとまとめた工事は、金額がまざるので外す */
		$out[] = array( (int) $id, get_post_status( $id ), ymkrf_vent_yen( get_post_meta( $id, '_ymkrf_price', true ) ) );
	}
	set_transient( $tk, $out, 12 * HOUR_IN_SECONDS );
	return $out;
}
add_action( 'save_post_ymkrf_works', function () {
	foreach ( array_keys( ymkrf_vent_defs() ) as $k ) delete_transient( 'ymkrf_vent_works_' . $k );
} );

/** 参考価格：array( n, low, high, mid )（金額のある施工事例が3件未満なら null） */
function ymkrf_vent_price( $key ) {
	$y = array();
	foreach ( ymkrf_vent_works( $key ) as $r ) if ( $r[2] > 0 ) $y[] = $r[2];
	if ( count( $y ) < 5 ) return null;   /* 件数が少ないと目安にならないので出さない（「お見積りいたします」） */
	sort( $y );
	$n   = count( $y );
	$at  = function ( $p ) use ( $y, $n ) { return $y[ (int) floor( ( $n - 1 ) * $p ) ]; };
	/* 多くの工事が入る幅（安いほうから2割〜8割）。とびぬけた工事（ほかの工事とまとめたもの）に引っぱられないように */
	return array( 'n' => $n, 'low' => $at( 0.2 ), 'high' => $at( 0.8 ), 'mid' => $at( 0.5 ) );
}

/** 「約2.3万円」 */
function ymkrf_vent_man( $yen ) {
	$m = round( $yen / 10000, 1 );
	return '約' . ( floor( $m ) == $m ? (int) $m : $m ) . '万円';
}

/** 公開している施工事例（新しい案件番号の順）の ID */
function ymkrf_vent_public_works( $key, $limit = 6 ) {
	$ids = array();
	foreach ( ymkrf_vent_works( $key ) as $r ) if ( $r[1] === 'publish' ) $ids[] = $r[0];
	usort( $ids, function ( $a, $b ) {
		return strcmp( (string) get_post_meta( $b, '_ymkrf_case_no', true ), (string) get_post_meta( $a, '_ymkrf_case_no', true ) );
	} );
	return array_slice( $ids, 0, $limit );
}

/* ============================================================
   3. バナー（3つのページへのカード）
   ============================================================ */
/**
 * 商品が「浴室・脱衣所の暖房機（乾燥機）」なら 'bath'、ちがえば ''
 * （題名・商品名で見分けます。レンジフードは ''）
 */
function ymkrf_vent_product_key( $pid ) {
	/* 登録画面で「種類」を選んであれば、それを使います（2026/12/11） */
	$ty = (string) get_post_meta( $pid, '_ymkrf_vent_type', true );
	if ( $ty === 'kitchen' ) return '';
	if ( $ty === 'bath' || $ty === 'dress' ) return 'bath';
	$txt = get_the_title( $pid ) . ' ' . (string) get_post_meta( $pid, '_ymkrf_name', true );
	$d   = ymkrf_vent_defs();
	if ( preg_match( $d['bath']['re'], $txt ) && ! preg_match( $d['bath']['not'], $txt ) ) return 'bath';
	return '';
}

/**
 * 一覧で分けるまとまり：kitchen（キッチンのレンジフード）／bath（浴室暖房機）／dress（脱衣所冷風暖房機）
 * （2026/12/11 ユーザー「浴室専用でした。浴室暖房機にして。その下にいまから脱衣所冷風暖房機2機入れます」）
 * 商品名に「脱衣所」か「冷風」があれば脱衣所のまとまりです。
 */
function ymkrf_vent_product_group( $pid ) {
	$ty = (string) get_post_meta( $pid, '_ymkrf_vent_type', true );
	if ( isset( ymkrf_vent_group_labels()[ $ty ] ) ) return $ty;   /* 登録画面で選んだ種類 */
	if ( ymkrf_vent_product_key( $pid ) !== 'bath' ) return 'kitchen';
	$txt = get_the_title( $pid ) . ' ' . (string) get_post_meta( $pid, '_ymkrf_name', true );
	return preg_match( '/脱衣所|冷風/u', $txt ) ? 'dress' : 'bath';
}

/** まとまりの見出し（ダッシュボードの一覧・ホームページの一覧で同じ言葉） */
function ymkrf_vent_group_labels() {
	return array(
		'kitchen' => 'キッチンのレンジフード',
		'bath'    => '浴室暖房機',
		'dress'   => '脱衣所冷風暖房機',
	);
}

/**
 * レンジフードのカード（キッチンの換気扇）
 * 2026/12/10 ユーザー「浴室・脱衣所の乾燥機の各商品ページには、浴室・脱衣所の乾燥機の箇所はレンジフードを入れて」
 */
function ymkrf_vent_kitchen_card() {
	$vt  = get_term_by( 'slug', 'ventilation', 'ymkrf_product_cat' );
	$url = ( $vt && ! is_wp_error( $vt ) ) ? get_term_link( $vt ) : home_url( '/products/' );
	$img = '';
	/* 飛び先は「キッチンのレンジフード交換」の案内ページ（公開していれば）。写真はそのページのアイキャッチ画像 */
	$kp = ymkrf_vent_page_id( 'kitchen' );
	if ( $kp && get_post_status( $kp ) === 'publish' ) {
		$url = get_permalink( $kp );
		if ( has_post_thumbnail( $kp ) ) {
			return array( 'url' => $url, 'title' => 'キッチンの換気扇', 'card' => '最新のレンジフード', 'img' => get_the_post_thumbnail_url( $kp, 'medium_large' ), 'price' => '', 'key' => 'kitchen', 'photo' => 1 );
		}
	}
	/* 写真：決めた写真（オプション ymkrf_vent_kitchen_img ＝メディアのID）。2026/12/10 ユーザーが選んだ写真 20413 */
	$aid = (int) get_option( 'ymkrf_vent_kitchen_img', 20413 );
	if ( $aid && wp_attachment_is_image( $aid ) ) {
		return array( 'url' => $url, 'title' => 'キッチンの換気扇', 'card' => '最新のレンジフード', 'img' => wp_get_attachment_image_url( $aid, 'medium_large' ), 'price' => '', 'key' => 'kitchen', 'photo' => 1 );
	}
	/* 無いときは、公開しているレンジフードの商品写真（新しいもの）から */
	$ids = get_posts( array( 'post_type' => 'ymkrf_product', 'post_status' => 'publish', 'posts_per_page' => 20, 'fields' => 'ids',
	                         'tax_query' => array( array( 'taxonomy' => 'ymkrf_product_cat', 'field' => 'slug', 'terms' => 'ventilation' ) ) ) );
	foreach ( $ids as $id ) {
		if ( ymkrf_vent_product_key( $id ) !== '' || ! has_post_thumbnail( $id ) ) continue;
		$img = get_the_post_thumbnail_url( $id, 'medium_large' );
		break;
	}
	return array( 'url' => $url, 'title' => 'キッチンの換気扇', 'card' => '最新のレンジフード', 'img' => $img, 'price' => '', 'key' => 'kitchen' );
}

function ymkrf_vent_banners( $skip = '', $heading = '' ) {
	$d       = ymkrf_vent_defs();
	$cards   = array();
	$kitchen = false;
	/* 浴室・脱衣所の暖房機の商品ページでは、そのカードの場所にレンジフードを入れます */
	if ( $skip === '' && is_singular( 'ymkrf_product' ) ) {
		$skip    = ymkrf_vent_product_key( get_queried_object_id() );
		$kitchen = ( $skip !== '' );
	}
	/* 3つの案内ページ（トイレ・浴室・部屋）でも、自分のカードの場所にレンジフードを入れます
	   （2026/12/11 ユーザー「ほかの換気扇の交換も承りますの箇所にキッチンの詳しく見るがない」） */
	if ( $skip !== '' && $skip !== 'kitchen' && ymkrf_vent_current_key() === $skip ) $kitchen = true;
	foreach ( $d as $k => $v ) {
		if ( $k === 'kitchen' ) continue;   /* キッチンは下の「入れかえ」のときだけ出します */
		if ( $k === $skip ) {
			if ( $kitchen ) $cards[] = ymkrf_vent_kitchen_card();
			continue;
		}
		$pid = ymkrf_vent_page_id( $k );
		if ( ! $pid || get_post_status( $pid ) !== 'publish' ) continue;
		$img = '';
		$fit = 0;
		if ( has_post_thumbnail( $pid ) ) {
			$img = get_the_post_thumbnail_url( $pid, 'medium_large' );
			/* 小さい写真（幅400px未満）は、引きで全体を見せる（引きのばしてぼけないように）。2026/12/10 ユーザー「部屋の写真がぼけているな。もっと引きで」 */
			$mt  = wp_get_attachment_metadata( get_post_thumbnail_id( $pid ) );
			$fit = ( ! empty( $mt['width'] ) && (int) $mt['width'] < 400 ) ? 1 : 0;
		} else {
			foreach ( ymkrf_vent_public_works( $k, 6 ) as $wid ) {
				if ( has_post_thumbnail( $wid ) ) { $img = get_the_post_thumbnail_url( $wid, 'medium_large' ); break; }
			}
		}
		$pr = ymkrf_vent_price( $k );
		$cards[] = array( 'url' => get_permalink( $pid ), 'title' => $v['short'], 'card' => $v['card'], 'img' => $img,
		                  'price' => $pr ? '参考 ' . ymkrf_vent_man( $pr['low'] ) . '〜' : '', 'key' => $k, 'fit' => $fit );
	}
	if ( ! $cards ) return;
	if ( $heading === '' ) $heading = 'こちらの換気扇の交換もおまかせください';
	?>
	<section class="l-section p-vent-bn">
	  <div class="l-wrap">
	    <h2 class="p-vent-bn__ttl"><?php echo esc_html( $heading ); ?></h2>
	    <div class="p-vent-bn__grid p-vent-bn__grid--<?php echo count( $cards ); ?>">
	      <?php foreach ( $cards as $c ) : ?>
	        <a class="p-vent-bn__card p-vent-bn__card--<?php echo esc_attr( $c['key'] ); ?>" href="<?php echo esc_url( $c['url'] ); ?>">
	          <span class="p-vent-bn__ph<?php echo $c['key'] === 'kitchen' && $c['img'] && empty( $c['photo'] ) ? ' p-vent-bn__ph--prd' : ''; echo ! empty( $c['fit'] ) ? ' p-vent-bn__ph--fit' : ''; ?>"><?php if ( $c['img'] ) : ?><?php if ( ! empty( $c['fit'] ) ) : ?><img class="p-vent-bn__bg" src="<?php echo esc_url( $c['img'] ); ?>" alt="" aria-hidden="true" loading="lazy"><?php endif; ?><img src="<?php echo esc_url( $c['img'] ); ?>" alt="<?php echo esc_attr( $c['key'] === 'kitchen' ? 'レンジフード' : $c['title'] . 'の交換' ); ?>" loading="lazy"><?php else :
	            /* 写真がまだ無いときは、換気扇のマーク（固定ページのアイキャッチ画像を入れると、そちらが出ます） */ ?>
	            <svg class="p-vent-bn__ico" viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="32" r="29" fill="#fff" stroke="currentColor" stroke-width="3"/>
	              <g fill="currentColor"><path d="M32 32c-2-9 1-17 8-19 4 6 1 14-8 19z"/><path d="M32 32c9-2 17 1 19 8-6 4-14 1-19-8z"/><path d="M32 32c2 9-1 17-8 19-4-6-1-14 8-19z"/><path d="M32 32c-9 2-17-1-19-8 6-4 14-1 19 8z"/></g>
	              <circle cx="32" cy="32" r="4" fill="#fff" stroke="currentColor" stroke-width="2"/></svg>
	          <?php endif; ?></span>
	          <span class="p-vent-bn__body">
	            <span class="p-vent-bn__sub"><?php echo esc_html( $c['card'] ); ?></span>
	            <span class="p-vent-bn__name"><?php echo esc_html( $c['title'] ); ?></span>
	            <?php if ( $c['price'] ) : ?><span class="p-vent-bn__price"><?php echo esc_html( $c['price'] ); ?></span><?php endif; ?>
	            <span class="p-vent-bn__more">くわしく見る ›</span>
	          </span>
	        </a>
	      <?php endforeach; ?>
	    </div>
	  </div>
	</section>
	<style>
	  .p-vent-bn__ttl{margin:0 0 18px;text-align:center;font-size:clamp(19px,2.4vw,24px);font-weight:900}
	  .p-vent-bn__grid{display:grid;gap:16px;grid-template-columns:repeat(3,minmax(0,1fr))}
	  .p-vent-bn__grid--2{grid-template-columns:repeat(2,minmax(0,1fr));max-width:760px;margin:0 auto}
	  .p-vent-bn__grid--1{grid-template-columns:minmax(0,1fr);max-width:380px;margin:0 auto}
	  .p-vent-bn__card{display:flex;flex-direction:column;background:#fff;border:2px solid #fed7aa;border-radius:16px;overflow:hidden;text-decoration:none;color:inherit;transition:transform .18s,box-shadow .18s}
	  .p-vent-bn__card:hover{transform:translateY(-3px);box-shadow:0 10px 22px rgba(0,0,0,.1);border-color:var(--brand,#fe3301)}
	  .p-vent-bn__ph{display:block;aspect-ratio:16/9;background:linear-gradient(135deg,#fff6f2,#ffe1d4)}
	  .p-vent-bn__ph{position:relative;overflow:hidden}
  .p-vent-bn__ph img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;display:block}
  .p-vent-bn__ph--fit img{object-fit:contain;padding:12px 0;box-sizing:border-box}
  .p-vent-bn__ph--fit img.p-vent-bn__bg{object-fit:cover;padding:0;filter:blur(18px);transform:scale(1.2);opacity:.9}
  .p-vent-bn__ph--prd{background:#fff;position:relative}
  .p-vent-bn__ph--prd img{position:absolute;inset:0;object-fit:contain;padding:10px;box-sizing:border-box}
	  .p-vent-bn__ph{display:grid;place-items:center;color:var(--brand,#fe3301)}
	  .p-vent-bn__ico{width:34%;max-width:96px;height:auto;opacity:.85}
	  .p-vent-bn__body{display:flex;flex-direction:column;gap:4px;flex:1 1 auto;padding:14px 16px 16px}
	  .p-vent-bn__sub{font-size:13px;font-weight:800;color:var(--brand-dark,#c2410c)}
	  .p-vent-bn__name{font-size:18px;font-weight:900;line-height:1.4}
	  .p-vent-bn__price{font-size:14px;font-weight:800;color:#3a2a22}
	  .p-vent-bn__more{margin-top:auto;padding-top:4px;font-size:13.5px;font-weight:800;color:var(--brand-dark,#c2410c)}
	  @media (max-width:760px){
	    .p-vent-bn__grid,.p-vent-bn__grid--2{grid-template-columns:minmax(0,1fr)}
	    .p-vent-bn__card{flex-direction:row}
	    .p-vent-bn__ph{flex:0 0 38%;aspect-ratio:auto;min-height:110px}
	    .p-vent-bn__name{font-size:16px}
	  }
	</style>
	<?php
}

/* ============================================================
   4. ページを作る（1回だけ）。本文は固定ページで直せます
   ============================================================ */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_vent_pages_v1' ) === '1' ) return;
	$body = ymkrf_vent_default_bodies();
	foreach ( ymkrf_vent_defs() as $k => $v ) {
		if ( ymkrf_vent_page_id( $k ) ) continue;
		$id = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $v['title'],
			'post_name'    => $v['slug'],
			'post_content' => isset( $body[ $k ] ) ? $body[ $k ] : '',
		) );
		if ( $id && ! is_wp_error( $id ) ) update_post_meta( $id, '_ymkrf_vent_key', $k );
	}
	update_option( 'ymkrf_vent_pages_v1', '1', false );
} );
/* 2026/12/10 トイレのページを「トイレ・お風呂・洗面所」に広げたので、題名を1回だけ合わせます（本文はさわりません） */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_vent_pages_v2' ) === '1' ) return;
	$pid = ymkrf_vent_page_id( 'toilet' );
	if ( $pid && get_post_field( 'post_title', $pid ) === 'トイレ・洗面所の換気扇交換' ) {
		wp_update_post( array( 'ID' => $pid, 'post_title' => 'トイレ・お風呂・洗面所の換気扇交換' ) );
	}
	update_option( 'ymkrf_vent_pages_v2', '1', false );
}, 20 );

/* 2026/12/11 キッチンのレンジフード交換のページを1回だけ作ります（アイキャッチはバナーと同じレンジフードの写真） */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_vent_pages_v3' ) === '1' ) return;
	update_option( 'ymkrf_vent_pages_v3', '1', false );
	if ( ymkrf_vent_page_id( 'kitchen' ) ) return;
	$d    = ymkrf_vent_defs();
	$body = ymkrf_vent_default_bodies();
	$id = wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => $d['kitchen']['title'],
		'post_name'    => $d['kitchen']['slug'],
		'post_content' => $body['kitchen'],
	) );
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_ymkrf_vent_key', 'kitchen' );
		$aid = (int) get_option( 'ymkrf_vent_kitchen_img', 20413 );
		if ( $aid && wp_attachment_is_image( $aid ) ) set_post_thumbnail( $id, $aid );
	}
}, 21 );

/** はじめに入れる本文（固定ページの本文。あとから自由に直せます） */
function ymkrf_vent_default_bodies() {
	$faq = function ( $rows ) {
		$h = '<h2>よくあるご質問</h2><dl class="p-vent__faq">';
		foreach ( $rows as $q => $a ) $h .= '<dt>' . $q . '</dt><dd>' . $a . '</dd>';
		return $h . '</dl>';
	};
	$common_q = array(
		'見積りだけでもお願いできますか？' => 'はい。現地調査・お見積りは無料です。相見積もりもお気軽にどうぞ。',
		'工事はどのくらいかかりますか？'   => '取り付けの状況によって変わります。現地調査のときに、工事の時間もあわせてお伝えします。',
	);
	return array(
		'toilet' =>
			'<h2>こんなお困りごとはありませんか？</h2>'
			. '<ul><li>換気扇の音が大きくなった・カラカラと異音がする</li><li>スイッチを入れても回らない、回りが弱い</li>'
			. '<li>においや湿気がこもる</li><li>カバーやファンの汚れがとれない</li></ul>'
			. '<h2>交換の目安</h2>'
			. '<p>換気扇は、使いはじめてから10〜15年ほどが交換の目安といわれています。異音や回らないなどの症状は、モーターが弱ってきたサインです。止まったままにすると、においや湿気、カビの原因にもなります。</p>'
			. '<h2>ヤマキシの換気扇交換</h2>'
			. '<ul><li>いまの換気扇の大きさ・取り付け方を見て、合う機種をご提案します</li>'
			. '<li>取り外し・処分・取り付けまで、まとめて承ります</li>'
			. '<li>トイレのリフォームとあわせての交換もご相談ください</li></ul>'
			. $faq( $common_q ),
		'bath' =>
			'<h2>こんなお困りごとはありませんか？</h2>'
			. '<ul><li>冬のお風呂・脱衣所が寒い</li><li>浴室暖房乾燥機が動かない・あたたまらない</li>'
			. '<li>雨の日や花粉の季節に、洗濯物を干す場所がない</li><li>浴室のカビ・湿気が気になる</li></ul>'
			. '<h2>あたたかいお風呂・脱衣所で、冬も安心</h2>'
			. '<p>寒い脱衣所から熱いお湯へ。急な温度の変化は、体に大きな負担がかかります。入る前に浴室・脱衣所をあたためておくと、冬のお風呂が快適になります。</p>'
			. '<h2>ヤマキシの暖房機交換</h2>'
			. '<ul><li>いまの機種・天井の大きさ・電気の配線を見て、合う機種をご提案します</li>'
			. '<li>取り外し・処分・取り付けまで、まとめて承ります</li>'
			. '<li>ユニットバスの入れ替えとあわせてのご相談も承ります</li></ul>'
			. $faq( $common_q ),
		'kitchen' =>
			'<h2>こんなお困りごとはありませんか？</h2>'
			. '<ul><li>油汚れがこびりついて、掃除しても落ちない</li><li>音が大きくなった・ガタガタと異音がする</li>'
			. '<li>吸い込みが弱く、においや煙が部屋に広がる</li><li>古いプロペラ式の換気扇から、新しいレンジフードにしたい</li></ul>'
			. '<h2>交換の目安</h2>'
			. '<p>レンジフードは、使いはじめてから10〜15年ほどが交換の目安といわれています。最近のレンジフードは、フィルターがなくお手入れがかんたんなものや、コンロと連動して自動で動くものもあります。</p>'
			. '<h2>ヤマキシのレンジフード交換</h2>'
			. '<ul><li>いまのレンジフードの大きさ・取り付け方・吊り戸棚を見て、合う機種をご提案します</li>'
			. '<li>取り外し・処分・取り付けまで、まとめて承ります</li>'
			. '<li>コンロやキッチンのリフォームとあわせてのご相談も承ります</li></ul>'
			. $faq( $common_q ),
		'room' =>
			'<h2>こんなお困りごとはありませんか？</h2>'
			. '<ul><li>24時間換気の換気扇がうるさい・止まっている</li><li>部屋の換気扇が回らない</li>'
			. '<li>結露・湿気・においが気になる</li><li>古い換気扇のすき間から、冬は冷たい風が入る</li></ul>'
			. '<h2>24時間換気について</h2>'
			. '<p>2003年7月以降に建てられた住宅には、24時間換気の設備が付いています。家の空気を少しずつ入れかえるためのもので、止めずに使うのが基本です。音が大きくなった、止まってしまったなどのときは、交換をご検討ください。</p>'
			. '<h2>ヤマキシの換気扇交換</h2>'
			. '<ul><li>いまの換気扇の大きさ・取り付け方を見て、合う機種をご提案します</li>'
			. '<li>取り外し・処分・取り付けまで、まとめて承ります</li>'
			. '<li>お部屋のリフォームとあわせての交換もご相談ください</li></ul>'
			. $faq( $common_q ),
	);
}

/* ============================================================
   5. 確かめる用（見るだけ）：参考価格と、集まった施工事例の題名
   ============================================================ */
add_action( 'wp_ajax_ymkrf_vent_debug', function () {
	if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'no' );
	$out = array();
	foreach ( array_keys( ymkrf_vent_defs() ) as $k ) {
		delete_transient( 'ymkrf_vent_works_' . $k );
		$w = ymkrf_vent_works( $k );
		$pub = 0; $titles = array();
		foreach ( $w as $r ) {
			if ( $r[1] === 'publish' ) $pub++;
			if ( count( $titles ) < 30 ) $titles[] = $r[0] . '｜' . $r[1] . '｜' . $r[2] . '｜' . mb_substr( str_replace( "\n", ' / ', (string) get_post_meta( $r[0], '_ymkrf_work_items', true ) . ' // ' . get_post_meta( $r[0], '_ymkrf_product_text', true ) ), 0, 70 );
		}
		$out[ $k ] = array( 'all' => count( $w ), 'publish' => $pub, 'price' => ymkrf_vent_price( $k ), 'page' => ymkrf_vent_page_id( $k ), 'sample' => $titles );
	}
	wp_send_json_success( $out );
} );


/* ============================================================
   ダッシュボードの商品一覧（換気扇・レンジフード）を、
   「キッチンのレンジフード」と「浴室・脱衣所の暖房機」に分けて見せます。
   ページは1つのまま、見出しの行を入れて分けるだけです。
   並び順は、まとまりの中で行をつかんで動かせます（functions-product-sort.php）。
   （2026/12/10 ユーザー「換気扇一覧のダッシュボードのぺージで、キッチンのレンジフードとわけてほしい。ページは同じで良いんだが」「順序も」）
   ============================================================ */
function ymkrf_vent_admin_list_now() {
	if ( ! is_admin() || ! function_exists( 'get_current_screen' ) ) return false;
	$sc = get_current_screen();
	if ( ! $sc || $sc->base !== 'edit' || $sc->post_type !== 'ymkrf_product' ) return false;
	return isset( $_GET['ymkrf_product_cat'] ) && sanitize_title( wp_unslash( $_GET['ymkrf_product_cat'] ) ) === 'ventilation';
}

/** 一覧の行に、どちらのまとまりかの目じるし */
add_filter( 'post_class', function ( $classes, $class, $post_id ) {
	if ( get_post_type( $post_id ) !== 'ymkrf_product' || ! ymkrf_vent_admin_list_now() ) return $classes;
	$classes[] = 'ymkrf-vgrp-' . ymkrf_vent_product_group( $post_id );
	return $classes;
}, 10, 3 );

add_action( 'admin_footer-edit.php', function () {
	if ( ! ymkrf_vent_admin_list_now() ) return;
	?>
	<style>
	  #the-list tr.ymkrf-vgrp-head > th{padding:12px 10px 8px;background:#fff4f0;border-left:4px solid #fe3301;font-size:14px;font-weight:700;color:#1d2327}
	  #the-list tr.ymkrf-vgrp-head > th small{margin-left:8px;font-weight:400;color:#646970}
	  #the-list tr.ymkrf-vgrp-head.is-empty > th{background:#fff;border-left-color:#dcdcde;font-weight:400;color:#8c8f94;padding:8px 10px 10px 14px}
	  table.ymkrf-sortable #the-list > tr.ymkrf-vgrp-head{cursor:default}
	</style>
	<script>
	(function () {
	  var list = document.getElementById('the-list');
	  if (!list) return;
	  var groups = [];
	  <?php foreach ( ymkrf_vent_group_labels() as $gk => $gl ) : ?>
	  groups.push({ key: <?php echo wp_json_encode( $gk ); ?>, ttl: <?php echo wp_json_encode( $gl ); ?> });
	  <?php endforeach; ?>
	  function cols() {
	    var h = document.querySelector('.wp-list-table thead tr');
	    if (!h) return 8;
	    var n = 0;
	    Array.prototype.forEach.call(h.children, function (c) { if (c.offsetParent !== null || c.style.display !== 'none') n++; });
	    return n || 8;
	  }
	  function head(txt, sub, empty) {
	    var tr = document.createElement('tr');
	    tr.className = 'ymkrf-vgrp-head' + (empty ? ' is-empty' : '');
	    var th = document.createElement('th');
	    th.colSpan = cols();
	    th.textContent = txt;
	    if (sub) { var s = document.createElement('small'); s.textContent = sub; th.appendChild(s); }
	    tr.appendChild(th);
	    return tr;
	  }
	  window.ymkrfVentRegroup = function () {
	    Array.prototype.slice.call(list.querySelectorAll(':scope > tr.ymkrf-vgrp-head')).forEach(function (r) { r.remove(); });
	    var rows = Array.prototype.slice.call(list.querySelectorAll(':scope > tr'));
	    if (rows.length === 1 && rows[0].classList.contains('no-items')) return;
	    groups.forEach(function (g) {
	      var mine = rows.filter(function (r) {
	        return r.classList.contains('ymkrf-vgrp-' + g.key) || (g.key === 'kitchen' && !/ymkrf-vgrp-/.test(r.className));
	      });
	      list.appendChild(head(g.ttl, mine.length ? mine.length + '件' : '', false));
	      if (!mine.length) list.appendChild(head('まだ登録がありません', '', true));
	      mine.forEach(function (r) { list.appendChild(r); });
	    });
	  };
	  window.ymkrfVentRegroup();
	})();
	</script>
	<?php
} );


/* ============================================================
   商品の登録画面（換気扇・レンジフード）で「種類」を選べるようにします。
   ダッシュボードの一覧の分け方・並び順の区分に使います。ホームページには出しません。
   選んでいないときは、商品名から自動で決めます（「脱衣所」「冷風」→脱衣所、「暖房」「乾燥機」など→浴室、ほか→キッチン）。
   （2026/12/11 ユーザー「換気扇の登録ぺージに3種類はいっているので、登録する際に選べるようにして。オープンには見せなくてOK」）
   ============================================================ */
add_action( 'add_meta_boxes_ymkrf_product', function ( $post ) {
	$cat = function_exists( 'ymkrf_product_current_cat' ) ? ymkrf_product_current_cat( $post->ID ) : '';
	if ( $cat !== 'ventilation' ) return;
	add_meta_box( 'ymkrf_vent_type_box', '換気扇の種類（ダッシュボードの分け方。ホームページには出ません）', function ( $post ) {
		$now = (string) get_post_meta( $post->ID, '_ymkrf_vent_type', true );
		if ( ! isset( ymkrf_vent_group_labels()[ $now ] ) ) {
			$now = ( $post->post_status === 'auto-draft' ) ? '' : ymkrf_vent_product_group( $post->ID );
		}
		wp_nonce_field( 'ymkrf_vent_type', 'ymkrf_vent_type_nonce' );
		echo '<div class="ymkrf-vtype">';
		foreach ( ymkrf_vent_group_labels() as $k => $label ) {
			echo '<label class="ymkrf-vtype__opt"><input type="radio" name="ymkrf_vent_type" value="' . esc_attr( $k ) . '"' . checked( $now, $k, false ) . '> ' . esc_html( $label ) . '</label>';
		}
		echo '</div>';
		echo '<p class="description" style="margin:8px 0 0">選ばないときは、商品名から自動で決めます。</p>';
		echo '<style>
		  .ymkrf-vtype{display:flex;flex-wrap:wrap;gap:8px}
		  .ymkrf-vtype__opt{display:inline-flex;align-items:center;gap:6px;padding:10px 14px;border:1px solid #c3c4c7;border-radius:8px;background:#fff;font-size:15px;font-weight:600;cursor:pointer}
		  .ymkrf-vtype__opt:has(input:checked){border-color:#fe3301;background:#fff4f0;color:#c2410c}
		  @media (max-width:782px){.ymkrf-vtype__opt{flex:1 1 100%}}
		</style>';
	}, 'ymkrf_product', 'normal', 'high' );
} );

/* 保存（並び順の「区分のいちばん上に入れる」より先に保存したいので、早めの順番で） */
add_action( 'save_post_ymkrf_product', function ( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! isset( $_POST['ymkrf_vent_type_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ymkrf_vent_type_nonce'] ) ), 'ymkrf_vent_type' ) ) return;
	if ( ! current_user_can( 'edit_post', $post_id ) ) return;
	$v = isset( $_POST['ymkrf_vent_type'] ) ? sanitize_key( wp_unslash( $_POST['ymkrf_vent_type'] ) ) : '';
	if ( isset( ymkrf_vent_group_labels()[ $v ] ) ) update_post_meta( $post_id, '_ymkrf_vent_type', $v );
	else delete_post_meta( $post_id, '_ymkrf_vent_type' );
}, 5 );
