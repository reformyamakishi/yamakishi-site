<?php
/**
 * functions-slug.php ─ 商品の題名とURLを自動でととのえます
 * 置き場所： wp-content/themes/ymkrf/inc/functions-slug.php
 *
 * （2026/09/22 ユーザー指示
 *   「タイトル自体不要な気がする」
 *   「タイトルは自動で、SEOに強く、英数字でってできる？」
 *   「はい、ではお願いします。全商品」）
 *
 * ■ 決めたこと
 *
 *   題名 … 「商品名」の欄からそのまま（保存のときに自動でそろえます）。
 *           ※題名はダッシュボードの一覧・検索・施工事例の「使った商品」に出ます。
 *             お客様のページに出るのは「商品名」の欄のほうです。
 *
 *   URL  … 分類 ＋ 商品名（英数字）　例： /products/kitchen-rakuera/
 *           コンロ・IHだけは、あいだに「ガスかIHか」が入ります
 *           換気扇・レンジフードは、あいだにメーカー名、うしろに品番（2026/12/09）
 *           　　例： /products/ventilation-panasonic-fy-6hzc4-s/
 *           　　例： /products/cooktop-gas-n3wv6m/　/products/cooktop-ih-kz-k33xst/
 *           ・商品名に英字があれば、それを使います（V-style → v-style）
 *           ・無ければカタカナをローマ字にします（オフローラ → ofurora）
 *             このときは「要確認」の赤い印を出します。正しい綴りに直してください
 *           ・型番が入っているときは、型番をそのまま使います（N3WV6M → n3wv6m）
 *
 *   ★ URLは、一度公開すると変えられません（変えると前のURLが404になります）。
 *      本番公開の前にそろえてください。
 *
 * ■ 自分で入れたURLは、二度と勝手に変えません
 *   URLの欄を手で直すと _ymkrf_slug_auto が 0 になり、以後は自動でさわりません。
 *
 * ■ すでに登録ずみの商品
 *   商品 ＞ URLの見なおし　で、まとめて新しい形にできます。
 */
if ( ! defined( 'ABSPATH' ) ) exit;


/* ============================================================
   1. カタカナ・ひらがな → ローマ字
   ============================================================ */

/** ローマ字の対応表（拗音は2文字のものを先に見ます） */
function ymkrf_roman_map() {
	return array(
		'キャ'=>'kya','キュ'=>'kyu','キョ'=>'kyo','シャ'=>'sha','シュ'=>'shu','ショ'=>'sho',
		'チャ'=>'cha','チュ'=>'chu','チョ'=>'cho','ニャ'=>'nya','ニュ'=>'nyu','ニョ'=>'nyo',
		'ヒャ'=>'hya','ヒュ'=>'hyu','ヒョ'=>'hyo','ミャ'=>'mya','ミュ'=>'myu','ミョ'=>'myo',
		'リャ'=>'rya','リュ'=>'ryu','リョ'=>'ryo','ギャ'=>'gya','ギュ'=>'gyu','ギョ'=>'gyo',
		'ジャ'=>'ja','ジュ'=>'ju','ジョ'=>'jo','ビャ'=>'bya','ビュ'=>'byu','ビョ'=>'byo',
		'ピャ'=>'pya','ピュ'=>'pyu','ピョ'=>'pyo',
		'ヴァ'=>'va','ヴィ'=>'vi','ヴェ'=>'ve','ヴォ'=>'vo',
		'ファ'=>'fa','フィ'=>'fi','フェ'=>'fe','フォ'=>'fo',
		'ティ'=>'ti','ディ'=>'di','デュ'=>'du','トゥ'=>'tu',
		'ウィ'=>'wi','ウェ'=>'we','ウォ'=>'wo','シェ'=>'she','ジェ'=>'je','チェ'=>'che',
		'ア'=>'a','イ'=>'i','ウ'=>'u','エ'=>'e','オ'=>'o',
		'カ'=>'ka','キ'=>'ki','ク'=>'ku','ケ'=>'ke','コ'=>'ko',
		'サ'=>'sa','シ'=>'shi','ス'=>'su','セ'=>'se','ソ'=>'so',
		'タ'=>'ta','チ'=>'chi','ツ'=>'tsu','テ'=>'te','ト'=>'to',
		'ナ'=>'na','ニ'=>'ni','ヌ'=>'nu','ネ'=>'ne','ノ'=>'no',
		'ハ'=>'ha','ヒ'=>'hi','フ'=>'fu','ヘ'=>'he','ホ'=>'ho',
		'マ'=>'ma','ミ'=>'mi','ム'=>'mu','メ'=>'me','モ'=>'mo',
		'ヤ'=>'ya','ユ'=>'yu','ヨ'=>'yo',
		'ラ'=>'ra','リ'=>'ri','ル'=>'ru','レ'=>'re','ロ'=>'ro',
		'ワ'=>'wa','ヲ'=>'o','ン'=>'n',
		'ガ'=>'ga','ギ'=>'gi','グ'=>'gu','ゲ'=>'ge','ゴ'=>'go',
		'ザ'=>'za','ジ'=>'ji','ズ'=>'zu','ゼ'=>'ze','ゾ'=>'zo',
		'ダ'=>'da','ヂ'=>'ji','ヅ'=>'zu','デ'=>'de','ド'=>'do',
		'バ'=>'ba','ビ'=>'bi','ブ'=>'bu','ベ'=>'be','ボ'=>'bo',
		'パ'=>'pa','ピ'=>'pi','プ'=>'pu','ペ'=>'pe','ポ'=>'po',
		'ヴ'=>'vu','ァ'=>'a','ィ'=>'i','ゥ'=>'u','ェ'=>'e','ォ'=>'o',
		'ャ'=>'ya','ュ'=>'yu','ョ'=>'yo',
	);
}

/**
 * カタカナ・ひらがなの文字列をローマ字にします。
 * 漢字など、読めない文字が入っていたら '' を返します。
 */
function ymkrf_roman( $text ) {

	$text = trim( (string) $text );
	if ( $text === '' ) return '';

	/* よく出る言葉は、先に英語に置きかえます
	   （内装・改装の「畳 → フローリング（6帖パック）」などのため。2026/09/22） */
	$words = array(
		'→' => '-to-', '＞' => '-to-',
		'畳' => 'tatami', '和室' => 'washitsu', '洋室' => 'yoshitsu',
		'帖' => 'jo', '室' => '', '間' => '',
		'リフォーム' => '', 'リフレッシュ' => 'refresh', 'パック' => 'pack',
		'張替' => 'harikae', '張り替え' => 'harikae', '重ね貼り' => 'kasanebari',
		'クロス' => 'cross', '天井' => 'tenjo', '床' => 'yuka', '壁' => 'kabe',
		'フローリング' => 'flooring', 'カウンター' => 'counter',

		/* ここから下は、もともと英語の商品名です。
		   そのままローマ字にすると nesuto のようになってしまうので、
		   英語のつづりに置きかえます
		   （2026/09/23 ユーザー指示「ネストですが、nestなので、
		     URLがnesutoになっていたら変更して」）。
		   ほかにも出てきたら、この下に1行ずつ足してください。 */
		'ネスト' => 'nest',
	);

	/* メーカーの名前は、登録してあるメーカーのスラッグを使います
	   （ノーリツ → noritsu ではなく noritz。
	     2026/09/23 ユーザー指示「ノーリツも、noritzね」）。
	   商品 ＞ メーカーの設定 で直せば、ここも自動でついてきます。 */
	if ( taxonomy_exists( 'ymkrf_maker' ) ) {
		$mk = get_terms( array( 'taxonomy' => 'ymkrf_maker', 'hide_empty' => false ) );
		if ( ! is_wp_error( $mk ) ) {
			foreach ( (array) $mk as $t ) {
				$n = trim( (string) $t->name );
				if ( (string) $t->slug === '' ) continue;
				if ( mb_strlen( $n, 'UTF-8' ) >= 2 ) $words[ $n ] = $t->slug;
				if ( preg_match( '/[（(]([^）)]+)[）)]/u', $n, $m2 ) ) {
					$in = trim( $m2[1] );
					if ( mb_strlen( $in, 'UTF-8' ) >= 2 ) $words[ $in ] = $t->slug;
				}
			}
		}
	}

	$text = strtr( $text, $words );

	/* ひらがな → カタカナ */
	if ( function_exists( 'mb_convert_kana' ) ) {
		$text = mb_convert_kana( $text, 'KVC', 'UTF-8' );
	}

	$map  = ymkrf_roman_map();
	$out  = '';
	$len  = mb_strlen( $text, 'UTF-8' );
	$i    = 0;
	$sokuon = false;   /* 「ッ」のあと、つぎの子音を重ねます */

	while ( $i < $len ) {

		$two = ( $i + 1 < $len ) ? mb_substr( $text, $i, 2, 'UTF-8' ) : '';
		$one = mb_substr( $text, $i, 1, 'UTF-8' );

		/* 長音「ー」だけ落とします。英字のハイフンは区切りとして残します */
		if ( $one === 'ー' || $one === '―' ) { $i++; continue; }
		if ( $one === '-' ) { $out .= '-'; $i++; continue; }

		/* 促音「ッ」 */
		if ( $one === 'ッ' ) { $sokuon = true; $i++; continue; }

		$r = '';
		if ( $two !== '' && isset( $map[ $two ] ) ) { $r = $map[ $two ]; $i += 2; }
		elseif ( isset( $map[ $one ] ) )            { $r = $map[ $one ]; $i += 1; }
		elseif ( preg_match( '/^[0-9A-Za-z]$/', $one ) ) { $r = strtolower( $one ); $i += 1; }
		/* 空白や記号は、区切りの「-」にします（言葉がくっつかないように） */
		elseif ( preg_match( '/^[\s　・（）\(\)【】\[\]\/／,、。]$/u', $one ) ) { $out .= '-'; $i += 1; continue; }
		else {
			/* 漢字などは読めません */
			return '';
		}

		if ( $sokuon ) { $out .= substr( $r, 0, 1 ); $sokuon = false; }
		$out .= $r;
	}

	return $out;
}


/* ============================================================
   2. URLの候補を作ります
   ============================================================ */

/**
 * URLの候補。
 * 戻り値： array( 'slug' => 'kitchen-rakuera', 'check' => true/false )
 *   check … ローマ字に直したので、綴りを見てほしいとき true
 */
function ymkrf_slug_guess( $post_id ) {

	$cat  = function_exists( 'ymkrf_product_current_cat' ) ? ymkrf_product_current_cat( $post_id ) : '';
	$name = trim( (string) get_post_meta( $post_id, '_ymkrf_name', true ) );
	if ( $name === '' ) $name = trim( (string) get_post_field( 'post_title', $post_id ) );

	$check = false;
	$base  = '';

	/* ⓪ 水まわり4点セットのプランは、名前が日本語なのでローマ字にできません。
	     並び順の番号を使って plan1〜plan4 にします（2026/09/22） */
	if ( $cat === 'pack4' ) {
		$no = (int) get_post_field( 'menu_order', $post_id );
		if ( $no < 1 ) $no = 1;
		/* URLは /products/pack4/plan1/ です。分類の pack4 が前に付くので、
		   スラッグには pack4 を入れません
		   （2026/09/23 ユーザー指摘「pack4/pack4-plan1 ➡ pack4/plan1 でよくない？」） */
		return array( 'slug' => 'plan' . $no, 'check' => false );
	}

	/* ① 型番があれば、それがいちばん確かです
	     （IH・コンロやフェンスのように、商品名がブランド名になっていないもの）
	     2026/09/22 ユーザー指摘「商品名が無いものは型番っていってなかった？」 */
	$mo = trim( (string) get_post_meta( $post_id, '_ymkrf_model', true ) );
	if ( $mo !== '' ) $base = $mo;

	/* ② いま付いているURLが英数字なら、それを活かします
	     （2026/09/22 ユーザー確認。alauno-vs5 や gga1-counter など、
	       手で付けたURLがよくできているため。頭に分類を足すだけにします） */
	if ( $base === '' ) {
		$now = (string) get_post_field( 'post_name', $post_id );
		$now = strtolower( rawurldecode( $now ) );
		if ( $now !== ''
		  && preg_match( '/^[a-z0-9\-]+$/', $now )     /* 日本語や％が入っていない */
		  && ! preg_match( '/^[0-9\-]+$/', $now ) ) {  /* 番号だけでもない */
			/* すでに分類が頭に付いているときは、二重にしません */
			$base = ( $cat !== '' && strpos( $now, $cat . '-' ) === 0 )
				? substr( $now, strlen( $cat ) + 1 ) : $now;
		}
	}

	/* ③ 商品名の中の英字（V-style（Vスタイル） → v-style）。
	     ただし「NewアラウーノV」の New のように、名前のごく一部でしかないときは使いません */
	if ( $base === '' && preg_match_all( '/[0-9A-Za-z][0-9A-Za-z\-\. ]*/', $name, $m ) ) {
		$cand = '';
		foreach ( $m[0] as $one ) {
			$one = trim( $one );
			if ( mb_strlen( $one, 'UTF-8' ) > mb_strlen( $cand, 'UTF-8' ) ) $cand = $one;
		}
		/* 記号や空白をのぞいた文字数でくらべます */
		$bare = preg_replace( '/[\s　（）\(\)【】\[\]・,、。\/／]/u', '', $name );
		$ok   = ( mb_strlen( $cand, 'UTF-8' ) * 2 >= mb_strlen( (string) $bare, 'UTF-8' ) );
		if ( preg_match( '/[A-Za-z0-9]/', $cand ) && $ok ) $base = $cand;
	}

	/* ④ カタカナをローマ字に */
	if ( $base === '' ) {
		$r = ymkrf_roman( $name );
		if ( $r !== '' ) {
			$base = $r;
			/* かなが入っていたときだけ「要確認」にします（D7 などは確認不要） */
			$check = (bool) preg_match( '/[ぁ-んァ-ヶ]/u', $name );
		}
	}

	/* ⑤ それでもだめなら、番号で置いておきます */
	if ( $base === '' ) { $base = 'item-' . (int) $post_id; $check = true; }

	$base = strtolower( $base );
	$base = preg_replace( '/[^a-z0-9]+/', '-', $base );
	$base = trim( (string) $base, '-' );
	if ( $base === '' ) { $base = 'item-' . (int) $post_id; $check = true; }

	/* コンロ・IHは、分類と型番のあいだに「ガスかIHか」を入れます
	   （2026/09/22 ユーザー指示。/products/cooktop-gas-n3wv6m/ の形） */
	$mid = '';
	if ( $cat === 'cooktop' ) {
		$kind = (string) get_post_meta( $post_id, '_ymkrf_ihtype', true );
		if ( strpos( $kind, 'ガス' ) !== false )      $mid = 'gas';
		elseif ( strpos( $kind, 'IH' ) !== false )    $mid = 'ih';
	}

	/* 換気扇・レンジフードは、分類と品番のあいだにメーカー名（英字）を入れます
	   （2026/12/09 ユーザー「URL ventilation-メーカー名-品番 にして」。例：/products/ventilation-panasonic-fy-6hzc4-s/）。
	   品番は「品番」の欄（_ymkrf_model）。無いときは上のきまり（商品名）で作ります */
	if ( $cat === 'ventilation' ) {
		$mk = wp_get_object_terms( $post_id, 'ymkrf_maker', array( 'fields' => 'slugs' ) );
		if ( ! is_wp_error( $mk ) && $mk ) {
			$mid = preg_replace( '/[^a-z0-9]+/', '-', strtolower( (string) $mk[0] ) );
			$mid = trim( (string) $mid, '-' );
			if ( $mid !== '' && strpos( $base, $mid . '-' ) === 0 ) $base = substr( $base, strlen( $mid ) + 1 );   /* 二重にしない */
		}
	}

	$slug = ( $cat !== '' ? $cat . '-' : '' ) . ( $mid !== '' ? $mid . '-' : '' ) . $base;

	return array( 'slug' => $slug, 'check' => $check );
}


/** 換気扇・レンジフードは、題名（ダッシュボードの一覧などに出る名前）を「商品名 品番」に
 *  （2026/12/10 ユーザー「登録ページのタイトルは何故かえないの？」。幅75cm・90cm が同じ名前で並んで見分けにくいため） */
function ymkrf_slug_title_with_model( $post_id, $name ) {
	$cat = function_exists( 'ymkrf_product_current_cat' ) ? ymkrf_product_current_cat( $post_id ) : '';
	if ( $cat !== 'ventilation' ) return $name;
	return ymkrf_vent_name_maker_model( $post_id, $name );
}

/** 換気扇のメーカー名（メーカーの分類の名前。無ければ ''） */
function ymkrf_vent_maker_name( $post_id ) {
	$ts = get_the_terms( $post_id, 'ymkrf_maker' );
	return ( $ts && ! is_wp_error( $ts ) ) ? trim( (string) $ts[0]->name ) : '';
}

/**
 * 「商品名 メーカー名 品番」
 * （2026/12/10 ユーザー「タイトル品番の前にメーカー名入れて」。題名・ページの見出し・検索の題名で同じ形にします）
 */
function ymkrf_vent_name_maker_model( $post_id, $name ) {
	$name = trim( (string) $name );
	$mo   = trim( (string) get_post_meta( $post_id, '_ymkrf_model', true ) );
	$mk   = ymkrf_vent_maker_name( $post_id );
	$tail = array();
	if ( $mk !== '' && mb_stripos( $name, $mk ) === false ) $tail[] = $mk;
	if ( $mo !== '' && stripos( $name, $mo ) === false ) $tail[] = $mo;
	return $tail ? $name . ' ' . implode( ' ', $tail ) : $name;
}

/* すでに登録ずみのレンジフードの題名も、1回だけ「商品名 品番」にそろえます（2026/12/10） */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_vent_title_v1' ) === '1' ) return;
	if ( ! post_type_exists( 'ymkrf_product' ) ) return;
	$ids = get_posts( array( 'post_type' => 'ymkrf_product', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids',
	                         'tax_query' => array( array( 'taxonomy' => 'ymkrf_product_cat', 'field' => 'slug', 'terms' => 'ventilation' ) ) ) );
	foreach ( (array) $ids as $id ) {
		$name = trim( (string) get_post_meta( $id, '_ymkrf_name', true ) );
		if ( $name === '' ) continue;
		$t = ymkrf_slug_title_with_model( $id, $name );
		if ( $t !== get_post_field( 'post_title', $id ) ) {
			global $wpdb;   /* URLや保存のしくみを動かさないよう、題名だけを直接直します */
			$wpdb->update( $wpdb->posts, array( 'post_title' => $t ), array( 'ID' => (int) $id ) );
			clean_post_cache( (int) $id );
		}
	}
	update_option( 'ymkrf_vent_title_v1', '1', false );
} );

/* 題名に、品番の前のメーカー名を1回だけ足します（2026/12/10 ユーザー「タイトル品番の前にメーカー名入れて」）。
   下書きもふくみます。URLや更新日時は動かしません */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_vent_title_v2' ) === '1' ) return;
	if ( ! post_type_exists( 'ymkrf_product' ) ) return;
	update_option( 'ymkrf_vent_title_v2', '1', false );
	$ids = get_posts( array( 'post_type' => 'ymkrf_product', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids',
	                         'tax_query' => array( array( 'taxonomy' => 'ymkrf_product_cat', 'field' => 'slug', 'terms' => 'ventilation' ) ) ) );
	global $wpdb;
	foreach ( (array) $ids as $id ) {
		$name = trim( (string) get_post_meta( $id, '_ymkrf_name', true ) );
		if ( $name === '' ) continue;
		$t = ymkrf_vent_name_maker_model( $id, $name );
		if ( $t !== get_post_field( 'post_title', $id ) ) {
			$wpdb->update( $wpdb->posts, array( 'post_title' => $t ), array( 'ID' => (int) $id ) );
			clean_post_cache( (int) $id );
		}
	}
} );

/* 換気扇・レンジフードのURLを、1回だけ自動（ventilation-メーカー-品番）にそろえます
   （2026/12/10 ユーザー「はい」。4件とも手で入れた状態で、ventilation- が無い・ハイフンが抜けているものがあったため）。
   前のURLは WordPress が覚えていて、新しいURLへ自動で移ります */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_vent_slug_v1' ) === '1' ) return;
	if ( ! post_type_exists( 'ymkrf_product' ) ) return;
	update_option( 'ymkrf_vent_slug_v1', '1', false );
	$ids = get_posts( array( 'post_type' => 'ymkrf_product', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids',
	                         'tax_query' => array( array( 'taxonomy' => 'ymkrf_product_cat', 'field' => 'slug', 'terms' => 'ventilation' ) ) ) );
	foreach ( (array) $ids as $id ) {
		if ( trim( (string) get_post_meta( $id, '_ymkrf_model', true ) ) === '' ) continue;   /* 品番が無いものはさわらない */
		update_post_meta( $id, '_ymkrf_slug_auto', '1' );
		$g = ymkrf_slug_guess( $id );
		if ( $g['slug'] !== '' && $g['slug'] !== get_post_field( 'post_name', $id ) ) {
			wp_update_post( array( 'ID' => (int) $id, 'post_name' => $g['slug'] ) );
		}
	}
} );

/* ============================================================
   3. 保存のとき（題名とURL）
   ============================================================ */

add_action( 'save_post_ymkrf_product', function ( $post_id ) {

	static $busy = false;          /* 無限ループよけ。__FUNCTION__ は使いません */
	if ( $busy ) return;

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( wp_is_post_revision( $post_id ) ) return;
	if ( get_post_status( $post_id ) === 'auto-draft' ) return;

	/* ---- 手で入れたURL ---- */
	if ( isset( $_POST['ymkrf_slug_nonce'] ) &&
	     wp_verify_nonce( $_POST['ymkrf_slug_nonce'], 'ymkrf_slug' ) ) {

		$typed = isset( $_POST['ymkrf_slug'] ) ? sanitize_title( wp_unslash( $_POST['ymkrf_slug'] ) ) : '';
		$auto  = ! empty( $_POST['ymkrf_slug_auto'] );

		/* URLの欄を手で書きかえたときは、「自動でつくる」にチェックが残っていても、
		   書きかえたほうを使います（2026/10/13 ユーザー
		   「シエラSの -s を削除して更新しても戻ってしまいます」）。
		   これまでは、チェックが入っていると書きかえが無視され、
		   自動のURL（kitchen-sierra-s）にもどっていました。 */
		$before = (string) get_post_field( 'post_name', $post_id );
		if ( $typed !== '' && $typed !== rawurldecode( $before ) ) $auto = false;

		if ( ! $auto && $typed !== '' ) {
			update_post_meta( $post_id, '_ymkrf_slug_auto', '0' );
			delete_post_meta( $post_id, '_ymkrf_slug_check' );
			$busy = true;
			wp_update_post( array( 'ID' => $post_id, 'post_name' => $typed ) );
			$busy = false;
		} else {
			update_post_meta( $post_id, '_ymkrf_slug_auto', '1' );
		}
	}

	/* ---- 題名を「商品名」にそろえます ---- */
	$name = trim( (string) get_post_meta( $post_id, '_ymkrf_name', true ) );
	if ( $name !== '' ) $name = ymkrf_slug_title_with_model( $post_id, $name );
	if ( $name !== '' && $name !== get_post_field( 'post_title', $post_id ) ) {
		$busy = true;
		wp_update_post( array( 'ID' => $post_id, 'post_title' => $name ) );
		$busy = false;
	}

	/* ---- URLを自動でそろえます ---- */
	if ( get_post_meta( $post_id, '_ymkrf_slug_auto', true ) === '0' ) return;

	$g   = ymkrf_slug_guess( $post_id );
	$now = (string) get_post_field( 'post_name', $post_id );

	if ( $g['check'] ) update_post_meta( $post_id, '_ymkrf_slug_check', '1' );
	else               delete_post_meta( $post_id, '_ymkrf_slug_check' );

	if ( $now !== $g['slug'] ) {
		$busy = true;
		wp_update_post( array( 'ID' => $post_id, 'post_name' => $g['slug'] ) );
		$busy = false;
	}
}, 25 );


/* ============================================================
   4. 入力画面（題名の欄を隠して、URLの欄を出します）
   ============================================================ */

add_action( 'admin_head', function () {

	$s = get_current_screen();
	if ( ! $s || $s->post_type !== 'ymkrf_product' ) return;
	if ( ! in_array( $s->base, array( 'post' ), true ) ) return;

	/* 題名の欄は出したままにします
	   （2026/09/22 ユーザー指示「タイトルは商品詳細ページから見えていても問題ありません」）。
	   中身は保存のときに「商品名」の欄からそろえます。
	   WordPressのURL編集だけは、下の「URL（英数字）」の箱と二重になるので隠します。 */
	echo '<style>#edit-slug-box{display:none !important}</style>';
} );

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'ymkrf_product_url', 'URL（英数字）', 'ymkrf_slug_box',
		'ymkrf_product', 'normal', 'high' );
}, 5 );

/* URLの箱は、題名のすぐ下に置きます
   （2026/09/23 ユーザー指示「URLはタイトル下に置いて」）。
   ワードプレスのつくり上、箱は「商品データ（基本）」より下に出てしまうので、
   画面ができあがったあとに、題名の欄のすぐ下へ移しています。 */
add_action( 'admin_footer', function () {

	$sc = get_current_screen();
	if ( ! $sc || $sc->base !== 'post' || $sc->post_type !== 'ymkrf_product' ) return;
	?>
	<style>
	  /* 題名のすぐ下にくるので、少し小さめの見た目にします */
	  #ymkrf_product_url{ margin:10px 0 16px; }
	  #ymkrf_product_url .hndle{ font-size:13px; padding:8px 12px; }
	  #ymkrf_product_url .inside{ margin-top:0; }
	</style>
	<script>
	jQuery(function ($) {
	  var $box = $('#ymkrf_product_url');
	  var $ttl = $('#titlediv');
	  if (!$box.length || !$ttl.length) return;
	  /* 題名の欄のすぐ下へ動かします（中身はそのままなので、保存に影響はありません） */
	  $ttl.after($box);

	  /* URLを書きかえたら、「自動でつくる」のチェックを自動で外します
	     （2026/10/13。チェックを外し忘れて、書きかえが戻ってしまうのを防ぎます） */
	  $box.on('input', 'input[name="ymkrf_slug"]', function(){
	    $box.find('input[name="ymkrf_slug_auto"]').prop('checked', false);
	  });
	});
	</script>
	<?php
} );

function ymkrf_slug_box( $post ) {

	wp_nonce_field( 'ymkrf_slug', 'ymkrf_slug_nonce' );

	$auto  = get_post_meta( $post->ID, '_ymkrf_slug_auto', true ) !== '0';
	$check = get_post_meta( $post->ID, '_ymkrf_slug_check', true ) === '1';
	$now   = (string) $post->post_name;
	$g     = ymkrf_slug_guess( $post->ID );
	$base  = trailingslashit( home_url( '/products' ) );
	?>
	<p style="margin:0 0 10px;display:flex;align-items:center;gap:8px;flex-wrap:wrap">
	  <span style="color:#6b615c;font-size:13px"><?php echo esc_html( $base ); ?></span>
	  <input type="text" name="ymkrf_slug" value="<?php echo esc_attr( $now !== '' ? $now : $g['slug'] ); ?>"
	         style="width:320px;font-size:15px;font-weight:700" placeholder="<?php echo esc_attr( $g['slug'] ); ?>">
	  <span style="color:#6b615c;font-size:13px">/</span>
	  <?php if ( $check && $auto ) : ?>
	    <span style="background:#fff1ec;color:#b32d2e;border-radius:999px;padding:3px 10px;
	                 font-size:12px;font-weight:800">要確認</span>
	  <?php endif; ?>
	</p>

	<?php /* 4点セットは、URLが plan1 のように決まっているので、
	         「自動でつくる」のチェックと注意書きは出しません。
	         （2026/09/23 ユーザー指示「削除」） */
	$is_p4 = function_exists( 'ymkrf_p4_is' ) && ymkrf_p4_is( $post->ID );
	if ( ! $is_p4 ) : ?>

	  <p style="margin:0 0 8px">
	    <label style="font-size:13.5px">
	      <input type="checkbox" name="ymkrf_slug_auto" value="1" <?php checked( $auto ); ?>>
	      <?php /* 分類ごとのURLのきまりを書く（2026/12/09 ユーザー「分類＋メーカー名＋品番です」） */
	      $ymkrf_rule = '分類＋商品名の英数字';
	      $ymkrf_c    = function_exists( 'ymkrf_product_current_cat' ) ? ymkrf_product_current_cat( $post->ID ) : '';
	      if ( $ymkrf_c === 'ventilation' ) $ymkrf_rule = '分類＋メーカー名＋品番';
	      elseif ( $ymkrf_c === 'cooktop' ) $ymkrf_rule = '分類＋ガスかIH＋型番'; ?>
	      自動でつくる（<?php echo esc_html( $ymkrf_rule ); ?>）
	    </label>
	  </p>

	  <p class="description" style="margin:0;line-height:1.85">
	    <?php if ( $check && $auto ) : ?>
	      <b style="color:#b32d2e">カタカナをローマ字に直したので、綴りをご確認ください。</b>
	      直すときは、上のチェックを外してから書きかえてください。<br>
	    <?php endif; ?>
	    ★<b>公開したあとにURLを変えると、前のURLは開けなくなります（404）。</b>
	    本番公開の前にそろえてください。
	  </p>

	<?php else : ?>
	  <input type="hidden" name="ymkrf_slug_auto" value="1">
	<?php endif; ?>
	<?php
}


/* ============================================================
   5. まとめて直す画面（商品 ＞ URLの見なおし）
   ============================================================ */

add_action( 'admin_menu', function () {
	add_submenu_page(
		'edit.php?post_type=ymkrf_product',
		'URLの見なおし', 'URLの見なおし',
		'manage_options', 'ymkrf-slugs', 'ymkrf_slug_page'
	);
}, 44 );

function ymkrf_slug_page() {

	if ( ! current_user_can( 'manage_options' ) ) return;

	$msg = '';

	if ( isset( $_POST['ymkrf_slugs_nonce'] ) &&
	     wp_verify_nonce( $_POST['ymkrf_slugs_nonce'], 'ymkrf_slugs' ) ) {

		$ids = ( isset( $_POST['ids'] ) && is_array( $_POST['ids'] ) )
			? array_map( 'intval', $_POST['ids'] ) : array();

		$n = 0;
		foreach ( $ids as $id ) {
			if ( get_post_type( $id ) !== 'ymkrf_product' ) continue;
			$g = ymkrf_slug_guess( $id );
			if ( (string) get_post_field( 'post_name', $id ) === $g['slug'] ) continue;
			wp_update_post( array( 'ID' => $id, 'post_name' => $g['slug'] ) );
			update_post_meta( $id, '_ymkrf_slug_auto', '1' );
			if ( $g['check'] ) update_post_meta( $id, '_ymkrf_slug_check', '1' );
			else               delete_post_meta( $id, '_ymkrf_slug_check' );
			$n++;
		}
		$msg = $n . '件のURLを新しい形にしました。';
	}

	$q = new WP_Query( array(
		'post_type'      => 'ymkrf_product',
		'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
		'posts_per_page' => -1,
		'orderby'        => 'title',
		'order'          => 'ASC',
		'no_found_rows'  => true,
	) );
	?>
	<div class="wrap">
	  <h1>URLの見なおし</h1>

	  <?php if ( $msg ) : ?>
	    <div class="notice notice-success"><p><?php echo esc_html( $msg ); ?></p></div>
	  <?php endif; ?>

	  <p style="max-width:900px;line-height:1.9">
	    商品のURLを <b>分類＋商品名（英数字）</b> の形にそろえます。<br>
	    <b style="color:#b32d2e">★公開したあとにURLを変えると、前のURLは開けなくなります（404）。</b>
	    本番公開の前におこなってください。
	  </p>

	  <form method="post">
	    <?php wp_nonce_field( 'ymkrf_slugs', 'ymkrf_slugs_nonce' ); ?>
	    <table class="wp-list-table widefat striped">
	      <thead><tr>
	        <td class="check-column"><input type="checkbox" id="ymkrf-all"></td>
	        <th>商品</th><th>いまのURL</th><th>新しいURL</th><th style="width:90px">状態</th>
	      </tr></thead>
	      <tbody>
	      <?php foreach ( $q->posts as $p ) :
	        $g    = ymkrf_slug_guess( $p->ID );
	        $same = ( $g['slug'] === $p->post_name );
	        $lock = get_post_meta( $p->ID, '_ymkrf_slug_auto', true ) === '0';
	      ?>
	        <tr>
	          <th class="check-column">
	            <?php if ( ! $same && ! $lock ) : ?>
	              <input type="checkbox" name="ids[]" value="<?php echo (int) $p->ID; ?>" checked>
	            <?php endif; ?>
	          </th>
	          <td><a href="<?php echo esc_url( (string) get_edit_post_link( $p->ID ) ); ?>"><?php
	            echo esc_html( get_the_title( $p->ID ) ); ?></a></td>
	          <td><code><?php echo esc_html( $p->post_name ); ?></code></td>
	          <td><code style="<?php echo $same ? '' : 'background:#fff6f3'; ?>"><?php
	            echo esc_html( $g['slug'] ); ?></code></td>
	          <td>
	            <?php if ( $lock ) : ?><span style="color:#2b5f86">手で設定</span>
	            <?php elseif ( $same ) : ?><span style="color:#6b615c">そのまま</span>
	            <?php elseif ( $g['check'] ) : ?><span style="color:#b32d2e;font-weight:700">要確認</span>
	            <?php else : ?><span style="color:#0a6b2d">変更</span><?php endif; ?>
	          </td>
	        </tr>
	      <?php endforeach; wp_reset_postdata(); ?>
	      </tbody>
	    </table>

	    <?php submit_button( 'チェックした商品のURLを新しい形にする' ); ?>
	  </form>

	  <script>
	  document.getElementById('ymkrf-all').addEventListener('change', function(){
	    document.querySelectorAll('input[name="ids[]"]').forEach(function(c){ c.checked = this.checked; }, this);
	  });
	  </script>
	</div>
	<?php
}
