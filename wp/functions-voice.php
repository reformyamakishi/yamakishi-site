<?php
/**
 * functions-voice.php ─ お客様の声（アンケート「仕事の通信簿」）
 * リフォームヤマキシ
 *
 * 置き場所： wp-content/themes/ymkrf/inc/functions-voice.php
 *
 * ■ 使いかた
 *   1. 管理画面の「お客様の声」→「新規追加」
 *   2. 「アンケート画像を選ぶ」でスキャン画像を選ぶ
 *      （ファイル名は案件番号のままで大丈夫です。案件番号は非公開で控えます）
 *   3. 自動でチェック項目が入ります。手書きの感想と点数だけ、
 *      すぐ下に出る切り抜き画像を見ながら打ち込んでください
 *   4. 公開すると、一覧・詳細ページに出ます
 *
 * ■ 個人情報について
 *   ・公開用の画像は「ご紹介（　様）」の欄を白く塗りつぶして作ります
 *   ・ファイル名は案件番号ではなく、通し番号に付け替えます
 *   ・原本（塗りつぶす前）はメディアに残りますが、ページには出しません
 *
 * ■ 読み取りの仕組み
 *   assets/js/voice-admin.js を参照。ブラウザの中だけで処理しますので、
 *   画像が外部に送られることはありません。
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/* ============================================================
   1. 項目の定義
   ============================================================ */

function ymkrf_voice_parts_list() {

	/* 施工事例の「部位」と、いつも同じ顔ぶれ・同じ順番にします。
	   もとは inc/functions-works.php の ymkrf_works_parts_master() です。
	   （トップページの「リフォームメニュー」とも同じ並びです）
	   片方だけ増やしてずれる、ということが起きないように、
	   一覧はあちらから借りてきます。
	   （2026/09/08 ユーザー指示「これらをお客様の声、施工事例同じにして」） */
	if ( function_exists( 'ymkrf_works_parts_names' ) ) {
		return array_values( ymkrf_works_parts_names() );
	}

	/* 念のための控え（ふだんは使いません） */
	return array(
		'キッチン','お風呂','トイレ','洗面化粧台',
		'給湯器','オイルタンク','エコキュート','IH・ガスコンロ','換気扇・レンジフード',
		'クロス・床','内装・改装','窓・断熱','ドア',
		'エクステリア','カーポート','物置','フェンス・門まわり','外壁・屋根',
		'修理・小工事','解体','その他',
	);
}

/**
 * むかしの言い方 => いまの言い方。
 *
 * 取り込んだ古いお客様の声には、むかしの言い方が入っています。
 * 表示のときにここで読みかえるので、記録はそのまま残しておけます。
 */
function ymkrf_voice_parts_alias() {
	return array(
		'浴室'         => 'お風呂',
		'ユニットバス' => 'お風呂',
		'バスルーム'   => 'お風呂',
		'お風呂・浴室' => 'お風呂',
		'洗面室'     => '洗面化粧台',
		'改装・内装' => '内装・改装',
		'窓・サッシ' => '窓・断熱',
		'玄関ドア'   => 'ドア',
		'内装・クロス・床' => 'クロス・床',
		'外壁'       => '外壁・屋根',
		'屋根'       => '外壁・屋根',
		/* 「レンジフード」は「換気扇」に言い方をそろえました（2026/09/08） */
		'レンジフード' => '換気扇・レンジフード',
		'換気扇'       => '換気扇・レンジフード',
		/* 蓄電池・太陽光発電は、別のサイトでご案内しています（2026/09/08） */
		'蓄電池'     => 'その他',
		'太陽光発電' => 'その他',
	);
}

/**
 * むかしの言い方を、いまの言い方にそろえます。
 *
 * 上の一覧にも読みかえ表にも無いものは、「その他」にします。
 * 施工事例の「部位」と、いつも同じ顔ぶれにしておくためです。
 * （2026/09/08 ユーザー指示「もしその他の箇所の登録があれば
 *   その他にしておいて」）
 */
function ymkrf_voice_parts_fix( $parts ) {

	$map  = ymkrf_voice_parts_alias();
	$list = ymkrf_voice_parts_list();
	$out  = array();

	foreach ( (array) $parts as $p ) {
		$p = trim( (string) $p );
		if ( $p === '' ) continue;
		if ( isset( $map[ $p ] ) ) $p = $map[ $p ];
		if ( ! in_array( $p, $list, true ) ) $p = 'その他';
		if ( ! in_array( $p, $out, true ) ) $out[] = $p;
	}

	/* 決めた順（キッチン → お風呂 → …）に並べなおします */
	usort( $out, function ( $a, $b ) use ( $list ) {
		$ia = array_search( $a, $list, true ); if ( $ia === false ) $ia = 900;
		$ib = array_search( $b, $list, true ); if ( $ib === false ) $ib = 900;
		if ( $ia === $ib ) return 0;
		return ( $ia < $ib ) ? -1 : 1;
	} );

	return $out;
}
/**
 * 登録画面の①に並べる順（アンケート「仕事の通信簿」と同じ並び）
 * 2026/12/04 ユーザー「チェック項目なんですが、アンケートと同じ並びにできない？」
 *
 * 名前は施工事例と同じ分け方のまま（お風呂・洗面化粧台など）。
 * アンケートの言い方がちがうものは、小さく書きそえます。
 * 蓄電池・太陽光発電は、アンケートにはありますが「その他」に入れます。
 * ページや題名での並び順（ymkrf_voice_parts_list）は変えていません。
 *
 * @return array [ 'sheet' => [名前 => アンケートの言い方], 'extra' => [名前...] ]
 */
function ymkrf_voice_parts_admin_layout() {
	$sheet = array(
		'キッチン'             => '',
		'お風呂'               => '浴室',
		'トイレ'               => '',
		'洗面化粧台'           => '洗面室',
		'エコキュート'         => '',
		'給湯器'               => '',
		'オイルタンク'         => '',
		'エクステリア'         => '',
		'カーポート'           => '',
		'外壁・屋根'           => '外壁／屋根',
		'窓・断熱'             => '窓・サッシ',
		'換気扇・レンジフード' => 'レンジフード',
		'ドア'                 => '',
		'修理・小工事'         => '',
		'内装・改装'           => '改装・内装',
		'その他'               => '',
	);
	$list = ymkrf_voice_parts_list();
	foreach ( array_keys( $sheet ) as $k ) {
		if ( ! in_array( $k, $list, true ) ) unset( $sheet[ $k ] );
	}
	$extra = array_values( array_diff( $list, array_keys( $sheet ) ) );
	return array( 'sheet' => $sheet, 'extra' => $extra );
}

/**
 * ページに出す「選んでいただいた理由」。
 * 「その他」の横に中身（例：ガス契約中）が書いてあれば、「その他」のかわりにその言葉を出します。
 * （2026/12/04 ユーザー「フロントで、ヤマキシをお選びいただいた理由その他の場合、その理由も反映して」）
 * 「ご紹介（　様）」のお名前は、ここでは使いません（ページには出さない）。
 */
function ymkrf_voice_reasons_front( $post_id ) {
	$reasons = ymkrf_voice_meta_array( $post_id, '_ymkrf_reasons' );
	$other   = trim( (string) get_post_meta( $post_id, '_ymkrf_reasons_other', true ) );
	if ( $other === '' ) return $reasons;
	$out = array();
	foreach ( (array) $reasons as $r ) {
		$r = ( $r === 'その他' ) ? $other : $r;
		if ( ! in_array( $r, $out, true ) ) $out[] = $r;
	}
	return $out;
}

function ymkrf_voice_reasons_list() {
	return array(
		'プラン内容','評判','家から近かったから',
		'営業担当の対応','専門性','以前工事を選んだ会社だから',
		'サービス内容','価格','その他','ご紹介',
	);
}
/* ③〜⑧の設問。キー => 表示名 */
function ymkrf_voice_rating_fields() {
	return array(
		'_ymkrf_r_sales'   => '営業担当の「対応」',
		'_ymkrf_r_plan'    => 'ご提案した「プラン内容」',
		'_ymkrf_r_worker'  => '職人の「対応」',
		'_ymkrf_r_process' => '「工事の進め方」',
		'_ymkrf_r_site'    => '現場の「管理状況」',
		'_ymkrf_r_finish'  => '「工事の仕上がり」',
	);
}
/* 管理画面の入力欄だけ、用紙と同じ番号を頭に付けます。
   （公開ページには番号を出さないので、上の関数は番号なしのままにしてあります） */
function ymkrf_voice_rating_fields_admin() {
	$no = array(
		'_ymkrf_r_sales'   => '③',
		'_ymkrf_r_plan'    => '④',
		'_ymkrf_r_worker'  => '⑤',
		'_ymkrf_r_process' => '⑥',
		'_ymkrf_r_site'    => '⑦',
		'_ymkrf_r_finish'  => '⑧',
	);
	$out = array();
	foreach ( ymkrf_voice_rating_fields() as $k => $label ) {
		$out[ $k ] = ( isset( $no[ $k ] ) ? $no[ $k ] . ' ' : '' ) . $label;
	}
	return $out;
}
/* 4 = 大変良かった … 1 = よくなかった */
function ymkrf_voice_rating_labels() {
	return array( 4 => '大変良かった', 3 => '満足', 2 => '普通', 1 => 'よくなかった' );
}
function ymkrf_voice_recommend_labels() {
	return array( 4 => '勧める', 3 => '勧めても良い', 2 => 'わからない', 1 => '勧められない' );
}

/* このページで扱うメタの一覧（保存時にまとめて使います） */
function ymkrf_voice_meta_keys() {
	return array_merge(
		array(
			'_ymkrf_case_no', '_ymkrf_survey_id', '_ymkrf_survey_pub_id',
			'_ymkrf_parts', '_ymkrf_reasons', '_ymkrf_recommend', '_ymkrf_score',
			'_ymkrf_trouble', '_ymkrf_after', '_ymkrf_comment',
			'_ymkrf_summary', /* 手で直したまとめの文（2026/12/04） */
			'_ymkrf_customer', '_ymkrf_area', '_ymkrf_read_info',
			'_ymkrf_city', '_ymkrf_initial', '_ymkrf_shop', '_ymkrf_illust',
			/* ①工事した箇所で「その他」に✓が入ったときの、中身の言葉
			   （2026/09/22 ユーザー指示「その他の横に入力欄をもう1つ置いて」） */
			'_ymkrf_parts_other',
			/* ②選んでいただいた理由の「その他」「ご紹介（　様）」の中身（2026/12/04 ユーザー指示）
			   ご紹介のお名前は、ページには出しません（管理画面だけ）。文字起こしはしません（ユーザー「3カ所の文字起こしは不要」） */
			'_ymkrf_reasons_other', '_ymkrf_reasons_intro',
		),
		array_keys( ymkrf_voice_rating_fields() )
	);
}


/* ============================================================
   1-2. お客様イメージのイラスト

   assets/img/voice/ に置いたファイルが、そのまま選べるようになります。
   ファイルを足したり消したりすれば一覧も変わります（書き換え不要）。
   ============================================================ */

function ymkrf_voice_illust_dir() {
	return get_stylesheet_directory() . '/assets/img/voice';
}
function ymkrf_voice_illust_url() {
	return get_stylesheet_directory_uri() . '/assets/img/voice';
}

/** フォルダにあるイラストの一覧（ファイル名だけ） */
function ymkrf_voice_illusts() {
	$dir = ymkrf_voice_illust_dir();
	if ( ! is_dir( $dir ) ) return array();
	$out = array();
	foreach ( (array) scandir( $dir ) as $f ) {
		if ( $f === '.' || $f === '..' ) continue;
		if ( ! preg_match( '/\.(png|jpe?g|webp)$/i', $f ) ) continue;
		$out[] = $f;
	}
	natcasesort( $out );
	return array_values( $out );
}

/** お客様の表示名。「金沢市／K様」の形にします。 */
function ymkrf_voice_customer_label( $post_id ) {
	$city = trim( (string) get_post_meta( $post_id, '_ymkrf_city', true ) );
	$ini  = trim( (string) get_post_meta( $post_id, '_ymkrf_initial', true ) );
	if ( $city !== '' || $ini !== '' ) {
		$s = $city;
		if ( $ini !== '' ) $s .= ( $s !== '' ? '　' : '' ) . $ini . '様';
		return $s;
	}
	return trim( (string) get_post_meta( $post_id, '_ymkrf_customer', true ) );
}


/* ============================================================
   2. 管理画面
   ============================================================ */

/* お客様の声は、入力欄がすべて決まった形なので、
   ブロックエディターではなく昔ながらの編集画面にします。
   （ブロックエディターだと、アンケートの欄が画面下の引き出しに入ってしまいます） */
add_filter( 'use_block_editor_for_post_type', function ( $use, $type ) {
	return ( $type === 'ymkrf_voice' ) ? false : $use;
}, 10, 2 );

add_action( 'add_meta_boxes', function () {
	add_meta_box( 'ymkrf_voice_survey', 'お客様アンケート（仕事の通信簿）',
		'ymkrf_voice_metabox', 'ymkrf_voice', 'normal', 'high' );

	/* 古い「お客様情報」欄（評価1〜5）は、満足度の点数に置きかわったので消します */
	remove_meta_box( 'ymkrf_voice_box', 'ymkrf_voice', 'side' );
}, 20 );

function ymkrf_voice_metabox( $post ) {
	wp_nonce_field( 'ymkrf_voice_save', 'ymkrf_voice_nonce' );

	$get   = function ( $k, $d = '' ) use ( $post ) {
		$v = get_post_meta( $post->ID, $k, true );
		return ( $v === '' || $v === null ) ? $d : $v;
	};
	/* むかしの言い方（浴室・洗面室など）でも、いまのチェックに入るようにします
	   （2026/09/16 ユーザー指摘「浴室に✓ついているのに other になる」） */
	$parts   = ymkrf_voice_meta_array( $post->ID, '_ymkrf_parts' );
	$reasons = array_filter( array_map( 'trim', explode( ',', (string) $get( '_ymkrf_reasons' ) ) ) );
	$sid     = (int) $get( '_ymkrf_survey_id', 0 );
	$pid     = (int) $get( '_ymkrf_survey_pub_id', 0 );
	?>
	<div class="ymkrf-voice">

	  <p class="ymkrf-voice__lead">
	    アンケートのスキャン画像を選ぶと、<b>①〜⑨のチェックが自動で入ります。</b>
	    手書きの感想と点数だけ、下に出る切り抜きを見ながら打ち込んでください。<br>
	    <span class="description">
	      チェック欄の読み取りは、このパソコンの中だけで行います。<br>
	      <?php if ( get_option( YMKRF_VISION_OPT, '' ) ) : ?>
	        手書きの文字起こしは Google の文字認識を使います。
	        <b style="color:#b26a00">自動で入った文字は、かならず切り抜き画像と見くらべてください。</b><br>
	        <?php $vleft = ymkrf_vision_left(); ?>
	        文字起こしは<b>「Cloud Visionで文字起こしする」を押したときだけ</b>動きます。<br>
	        <?php if ( $vleft < 3 ) : ?>
	          <b style="color:#b26a00">今月の上限に達したため、文字起こしは止まっています。</b>
	          手で打ち込んでください。
	          （<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=ymkrf_voice&page=ymkrf-voice-ocr' ) ); ?>">設定</a>）
	        <?php else : ?>
	          今月ののこり <b><?php echo (int) floor( $vleft / 3 ); ?></b> 件ぶん
	          （<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=ymkrf_voice&page=ymkrf-voice-ocr' ) ); ?>">設定</a>）
	        <?php endif; ?>
	      <?php else : ?>
	        手書きの部分は、下に出る切り抜きを見ながら打ち込んでください。
	        （<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=ymkrf_voice&page=ymkrf-voice-ocr' ) ); ?>">自動で文字起こしする設定</a>もあります）
	      <?php endif; ?>
	    </span>
	  </p>

	  <?php /* 案件番号は、いちばん上で入力します
	           （2026/09/21 ユーザー指示「案件番号が一番上に入力にして」） */ ?>
	  <p class="ymkrf-voice__caseno"
	     style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin:14px 0 6px">
	    <label style="display:flex;align-items:center;gap:8px;font-size:15px"><b>案件番号</b>
	      <input type="text" name="_ymkrf_case_no" class="regular-text"
	             value="<?php echo esc_attr( $get( '_ymkrf_case_no' ) ); ?>"
	             placeholder="例：2604-0180"></label>
	    <span class="description">
	      画像のファイル名から自動で入ります。同じ番号の施工事例を登録すると、自動でリンクします。<br>
	      <?php /* 2026/09/29 ユーザー指示 */ ?>
	      1枚のアンケートに工事が2つ以上あるときは、<b>カンマで区切って</b>入れてください
	      （例：2604-0365,2605-0083）。どちらの施工事例にもつながります。
	    </span>
	  </p>

	  <p>
	    <button type="button" class="button button-primary" id="ymkrf-pick">アンケート画像を選ぶ</button>
	    <button type="button" class="button" id="ymkrf-reread" <?php disabled( ! $sid ); ?>>もう一度読み取る</button>
	    <?php if ( get_option( YMKRF_VISION_OPT, '' ) ) : ?>
	      <?php /* 手書きの文字起こしは、このボタンを押したときだけ動きます（自動では動きません） */ ?>
	      <button type="button" class="button" id="ymkrf-ocr" <?php disabled( ! $sid ); ?>>Cloud Visionで文字起こしする</button>
	    <?php endif; ?>
	    <span id="ymkrf-status" class="ymkrf-voice__status"></span>
	  </p>

	  <input type="hidden" name="_ymkrf_survey_id"     id="ymkrf-survey-id"  value="<?php echo esc_attr( $sid ); ?>">
	  <input type="hidden" name="_ymkrf_survey_pub_id" id="ymkrf-pub-id"     value="<?php echo esc_attr( $pid ); ?>">
	  <input type="hidden" name="_ymkrf_read_info"     id="ymkrf-read-info"  value="<?php echo esc_attr( $get( '_ymkrf_read_info' ) ); ?>">

	  <?php
	  /* 画面に出すのは「公開用（お名前を塗りつぶしたもの）」です。
	     まだ作られていないときだけ、選んだ画像そのものを出します。 */
	  $show_id = $pid ? $pid : $sid;
	  ?>
	  <div id="ymkrf-preview" class="ymkrf-voice__preview">
	    <?php if ( $show_id ) : ?>
	      <img src="<?php echo esc_url( (string) wp_get_attachment_image_url( $show_id, 'large' ) ); ?>"
	           data-full="<?php echo esc_url( (string) wp_get_attachment_url( $show_id ) ); ?>"
	           data-orig="<?php echo esc_url( $sid ? (string) wp_get_attachment_url( $sid ) : '' ); ?>" alt="">
	    <?php endif; ?>
	  </div>
	  <p class="description ymkrf-voice__previewnote" id="ymkrf-previewnote"
	     <?php if ( ! $show_id ) echo 'style="display:none"'; ?>>
	    画像を押すと大きくなります。ページに出るのは、この画像です。<br>
	    「ご紹介（　様）」の欄は、念のため自動で白く塗りつぶしています。
	  </p>

	  <table class="form-table ymkrf-voice__table">
	    <tr>
	      <th>① 工事した箇所 <span style="color:#d63638;font-size:12px">※必須</span></th>
	      <td class="ymkrf-voice__checks" id="ymkrf-parts">
	        <?php /* ①は必須（2026/12/04 ユーザー「工事した箇所にチェックがない場合、登録の際必須でこちらで手動で入れる仕組みにして」）
	                 「公開」「更新」を押したとき、1つも✓が無ければ止めて、ここに知らせを出します。
	                 下書き保存は止めません。 */ ?>
	        <p class="ymkrf-voice__partsneed" id="ymkrf-partsneed">① 工事した箇所に、1つ以上✓を入れてください。（アンケートに✓が無いときも、工事の内容から選んでください）</p>
	        <?php /* アンケートと同じ並び（2026/12/04）。4つずつ横に並べます。
	                 「その他」のすぐ横に、中身を書く欄をいつも出します（2026/09/22・12/04 ユーザー指示）。
	                 欄に書きこむと、「その他」に自動で✓が入ります。
	                 この欄（①その他・②その他・②ご紹介）は手で入力します。文字起こしはしません（2026/12/04 ユーザー指示）。 */
	        $ymkrf_pl = ymkrf_voice_parts_admin_layout(); ?>
	        <div class="ymkrf-voice__grid ymkrf-voice__grid--4">
	        <?php foreach ( $ymkrf_pl['sheet'] as $v => $sheet_word ) : ?>
	          <label<?php if ( $v === 'その他' ) echo ' class="ymkrf-voice__otherlab"'; ?>><input type="checkbox" name="_ymkrf_parts[]" value="<?php echo esc_attr( $v ); ?>"
	            <?php checked( in_array( $v, $parts, true ) ); ?>> <?php echo esc_html( $v ); ?><?php
	            if ( $sheet_word !== '' ) echo ' <small class="ymkrf-voice__sheetword">' . esc_html( $sheet_word ) . '</small>'; ?><?php
	          if ( $v === 'その他' ) :
	            $other = (string) $get( '_ymkrf_parts_other' ); ?>
	            <input type="text" name="_ymkrf_parts_other" id="ymkrf-parts-other" class="ymkrf-voice__othertxt"
	                   data-for="その他" value="<?php echo esc_attr( $other ); ?>"
	                   placeholder="例：屋根の雪止め／蓄電池">
	          <?php endif; ?></label>
	        <?php endforeach; ?>
	        </div>
	        <?php if ( $ymkrf_pl['extra'] ) : ?>
	          <p class="ymkrf-voice__extrattl">アンケートにない箇所（施工事例と同じ分け方）</p>
	          <div class="ymkrf-voice__grid ymkrf-voice__grid--4">
	          <?php foreach ( $ymkrf_pl['extra'] as $v ) : ?>
	            <label><input type="checkbox" name="_ymkrf_parts[]" value="<?php echo esc_attr( $v ); ?>"
	              <?php checked( in_array( $v, $parts, true ) ); ?>> <?php echo esc_html( $v ); ?></label>
	          <?php endforeach; ?>
	          </div>
	        <?php endif; ?>
	        <script>
	        jQuery(function($){
	          /* ①が空のまま「公開」「更新」を押したら止めます（確認の窓は出さず、ここに知らせを出す） */
	          var ymkrfPartsBtn = '';
	          $('#post').on('click', 'input[type=submit], button[type=submit]', function(){ ymkrfPartsBtn = this.id || this.name || ''; });
	          $('#post').on('submit', function(e){
	            if ( ymkrfPartsBtn === 'save-post' || ymkrfPartsBtn === 'save' ) return; /* 下書き保存はOK */
	            if ( $('#ymkrf-parts input[type=checkbox]:checked').length ) return;
	            e.preventDefault(); e.stopImmediatePropagation();
	            $('#ymkrf-partsneed').addClass('is-on');
	            $('#ymkrf-parts').addClass('is-need');
	            $('#publish').removeClass('button-primary-disabled disabled'); $('#publishing-action .spinner').removeClass('is-active');
	            $('html,body').animate({ scrollTop: $('#ymkrf-parts').closest('tr').offset().top - 80 }, 200);
	            return false;
	          });
	          $('#ymkrf-parts').on('change', 'input[type=checkbox]', function(){
	            if ( $('#ymkrf-parts input[type=checkbox]:checked').length ) { $('#ymkrf-partsneed').removeClass('is-on'); $('#ymkrf-parts').removeClass('is-need'); }
	          });
	          /* 横の欄に書きこんだら、その項目（その他・ご紹介）に✓を入れます */
	          $(document).on('input', '#ymkrf-parts .ymkrf-voice__othertxt, #ymkrf-reasons .ymkrf-voice__othertxt', function(){
	            if ( $.trim( this.value ) !== '' ) {
	              $(this).closest('td').find('input[type=checkbox][value="' + $(this).data('for') + '"]').prop('checked', true).trigger('change');
	            }
	          });
	        });
	        </script>
	      </td>
	    </tr>
	    <tr>
	      <th>② 選んでいただいた理由</th>
	      <td class="ymkrf-voice__checks" id="ymkrf-reasons">
	        <?php /* アンケートと同じ3つずつの並び。「その他（　）」「ご紹介（　様）」に中身を書く欄
	                 （2026/12/04 ユーザー「選んで頂いた理由のその他とご紹介の箇所にも入力欄があると思うので作って」）
	                 ご紹介のお名前は、管理画面だけで使います。ページには出しません。 */ ?>
	        <div class="ymkrf-voice__grid ymkrf-voice__grid--3">
	        <?php foreach ( ymkrf_voice_reasons_list() as $v ) :
	          $cls = ( $v === 'その他' ) ? ' class="ymkrf-voice__otherlab"' : ( ( $v === 'ご紹介' ) ? ' class="ymkrf-voice__otherlab ymkrf-voice__full"' : '' ); ?>
	          <label<?php echo $cls; ?>><input type="checkbox" name="_ymkrf_reasons[]" value="<?php echo esc_attr( $v ); ?>"
	            <?php checked( in_array( $v, $reasons, true ) ); ?>> <?php echo esc_html( $v ); ?><?php
	          if ( $v === 'その他' ) : ?>
	            <input type="text" name="_ymkrf_reasons_other" id="ymkrf-reasons-other" class="ymkrf-voice__othertxt"
	                   data-for="その他" value="<?php echo esc_attr( (string) $get( '_ymkrf_reasons_other' ) ); ?>"
	                   placeholder="例：ガス契約中">
	          <?php elseif ( $v === 'ご紹介' ) : ?>
	            （<input type="text" name="_ymkrf_reasons_intro" id="ymkrf-reasons-intro" class="ymkrf-voice__othertxt"
	                   data-for="ご紹介" value="<?php echo esc_attr( (string) $get( '_ymkrf_reasons_intro' ) ); ?>"
	                   placeholder="ご紹介くださった方">様）
	            <small class="ymkrf-voice__sheetword">お名前はページには出ません</small>
	          <?php endif; ?></label>
	        <?php endforeach; ?>
	        </div>
	      </td>
	    </tr>

	    <?php foreach ( ymkrf_voice_rating_fields_admin() as $key => $label ) :
	      $cur = (int) $get( $key, 0 ); ?>
	    <tr>
	      <th><?php echo esc_html( $label ); ?></th>
	      <td class="ymkrf-voice__radios" data-field="<?php echo esc_attr( $key ); ?>">
	        <?php foreach ( ymkrf_voice_rating_labels() as $n => $lb ) : ?>
	          <label><input type="radio" name="<?php echo esc_attr( $key ); ?>" value="<?php echo $n; ?>"
	            <?php checked( $cur, $n ); ?>> <?php echo esc_html( $lb ); ?></label>
	        <?php endforeach; ?>
	        <label><input type="radio" name="<?php echo esc_attr( $key ); ?>" value="0" <?php checked( $cur, 0 ); ?>> 未記入</label>
	      </td>
	    </tr>
	    <?php endforeach; ?>

	    <tr>
	      <th>⑨ お知り合いへのおすすめ</th>
	      <td class="ymkrf-voice__radios" data-field="_ymkrf_recommend">
	        <?php $cur = (int) $get( '_ymkrf_recommend', 0 );
	        foreach ( ymkrf_voice_recommend_labels() as $n => $lb ) : ?>
	          <label><input type="radio" name="_ymkrf_recommend" value="<?php echo $n; ?>"
	            <?php checked( $cur, $n ); ?>> <?php echo esc_html( $lb ); ?></label>
	        <?php endforeach; ?>
	        <label><input type="radio" name="_ymkrf_recommend" value="0" <?php checked( $cur, 0 ); ?>> 未記入</label>
	      </td>
	    </tr>

	    <tr>
	      <th>満足度（100点満点）<br><span class="description">★の色と数に連動します</span></th>
	      <td>
	        <input type="number" name="_ymkrf_score" id="ymkrf-score" min="0" max="100"
	               value="<?php echo esc_attr( $get( '_ymkrf_score' ) ); ?>" class="small-text"> 点
	        <p class="ymkrf-voice__need" id="ymkrf-scoreneed">
	          ↓ この切り抜きに点数が書かれていたら、<b>かならず上の欄に入力してください</b>。<br>
	          空のままだと、③〜⑧の評価から計算した点数になります。
	        </p>
	        <div class="ymkrf-voice__crop" id="ymkrf-crop-score"></div>
	        <p class="description">
	          <b>アンケートに書かれた点数をそのまま入れてください。</b>ここが最優先で使われます。<br>
	          点数の記入がないアンケートのときだけ空にしてください。空のときは、上の
	          「営業担当の対応」などの評価から自動で計算します
	          （大変良かった=100／満足=85／普通=70／よくなかった=40 の平均）。</p>
	      </td>
	    </tr>
	    <tr>
	      <th>リフォーム前のお悩み</th>
	      <td><textarea name="_ymkrf_trouble" rows="2" class="large-text"><?php echo esc_textarea( $get( '_ymkrf_trouble' ) ); ?></textarea>
	          <div class="ymkrf-voice__crop" id="ymkrf-crop-trouble"></div></td>
	    </tr>
	    <tr>
	      <th>リフォームしていかがでしたか</th>
	      <td><textarea name="_ymkrf_after" rows="2" class="large-text"><?php echo esc_textarea( $get( '_ymkrf_after' ) ); ?></textarea>
	          <div class="ymkrf-voice__crop" id="ymkrf-crop-after"></div></td>
	    </tr>
	    <tr>
	      <th>スタッフへのメッセージ</th>
	      <td><textarea name="_ymkrf_comment" rows="3" class="large-text"><?php echo esc_textarea( $get( '_ymkrf_comment' ) ); ?></textarea>
	          <div class="ymkrf-voice__crop" id="ymkrf-crop-comment"></div></td>
	    </tr>
	    <?php /* まとめの文（ページの「いただいた評価」の下に出る文）を手で直せる欄（2026/12/04 ユーザー指示）
	             空のままなら、チェック内容から自動で作った文が出ます（うすい字で見本を出しています）。 */
	    $ymkrf_sum_auto = ( $post->ID && function_exists( 'ymkrf_voice_summary_auto' ) ) ? ymkrf_voice_summary_auto( $post->ID ) : ''; ?>
	    <tr>
	      <th>まとめの文</th>
	      <td><textarea name="_ymkrf_summary" id="ymkrf-summary" rows="4" class="large-text"
	                    placeholder="<?php echo esc_attr( $ymkrf_sum_auto !== '' ? $ymkrf_sum_auto : '保存すると、チェック内容から自動で作った文がここに見本として出ます' ); ?>"><?php echo esc_textarea( $get( '_ymkrf_summary' ) ); ?></textarea>
	          <p><button type="button" class="button" id="ymkrf-summary-fill" data-auto="<?php echo esc_attr( $ymkrf_sum_auto ); ?>"
	                     <?php disabled( $ymkrf_sum_auto === '' ); ?>>自動の文を入れて直す</button></p>
	          <p class="description">空のままなら、チェック内容から自動で作った文（うすい字）がページに出ます。<br>
	            直したいときは「自動の文を入れて直す」を押してから書きかえて、保存してください。もとに戻すときは、欄を空にして保存します。</p>
	          <script>
	          jQuery(function($){
	            $('#ymkrf-summary-fill').on('click', function(){
	              var $t = $('#ymkrf-summary');
	              if ( $.trim( $t.val() ) === '' ) $t.val( $(this).data('auto') );
	              $t.trigger('focus');
	            });
	          });
	          </script></td>
	    </tr>
	    <tr>
	      <th>お客様（市・町）</th>
	      <td><input type="text" name="_ymkrf_city" value="<?php echo esc_attr( $get( '_ymkrf_city' ) ); ?>" class="regular-text"
	                 placeholder="例：金沢市">
	          <p class="description">お住まいの市や町だけ。番地は入れないでください。</p></td>
	    </tr>
	    <tr>
	      <th>お客様（名字の頭文字）</th>
	      <td><input type="text" name="_ymkrf_initial" value="<?php echo esc_attr( $get( '_ymkrf_initial' ) ); ?>"
	                 maxlength="2" style="width:80px" placeholder="例：K">
	          <p class="description">アルファベット1文字。「様」は自動で付きます。
	            <b>いまの表示：</b><?php
	              $lbl = ymkrf_voice_customer_label( $post->ID );
	              echo esc_html( $lbl !== '' ? $lbl : '（未入力）' ); ?></p></td>
	    </tr>
	    <tr>
	      <th>施工した店舗</th>
	      <td>
	        <?php $cur_shop = (string) $get( '_ymkrf_shop' );
	        $shops = get_terms( array( 'taxonomy' => 'ymkrf_shop', 'hide_empty' => false ) ); ?>
	        <select name="_ymkrf_shop" id="ymkrf-vshop-sel">
	          <option value="">（えらんでください）</option>
	          <?php if ( ! is_wp_error( $shops ) ) foreach ( (array) $shops as $sh ) : ?>
	            <option value="<?php echo esc_attr( $sh->slug ); ?>" <?php selected( $cur_shop, $sh->slug ); ?>>
	              <?php echo esc_html( $sh->name ); ?></option>
	          <?php endforeach; ?>
	        </select>
	        <p class="description">工事を担当した店舗です。ページに出ます。</p>
	      </td>
	    </tr>
	    <tr>
	      <th>担当スタッフ</th>
	      <td>
	        <?php
	        /* 施工事例の登録ページと同じえらび方です。
	           上の「施工した店舗」をえらぶと、その店舗の人だけが出ます。 */
	        $vstaffs   = function_exists( 'ymkrf_staff_sales_list' ) ? ymkrf_staff_sales_list() : array();
	        $vstaffcur = (int) $get( '_ymkrf_staff' );
	        /* すでにえらばれている人が一覧に無いとき（あとから外した人など）は、
	           消えてしまわないように足しておきます */
	        if ( $vstaffcur ) {
	          $has = false;
	          foreach ( $vstaffs as $st ) { if ( (int) $st->ID === $vstaffcur ) { $has = true; break; } }
	          if ( ! $has ) {
	            $sp = get_post( $vstaffcur );
	            if ( $sp && $sp->post_type === 'ymkrf_staff' ) $vstaffs[] = $sp;
	          }
	        }
	        ?>
	        <?php
	        /* 並び順：店舗の順 → その店舗の中で、お客様の声の登録が多い順（開くたびに数えなおし）→ 役職 → よみがな
	           （2026/12/17 ユーザー「担当スタッフの順番が気になる」「各店の中で登録の多い順に」「常に多い順に更新」） */
	        if ( $vstaffs && function_exists( 'ymkrf_staff_sort_by_count' ) ) {
	          $vstaffs = ymkrf_staff_sort_by_count( $vstaffs, 'ymkrf_voice' );
	        }
	        ?>
	        <?php if ( $vstaffs ) : ?>
	          <?php
	          $vsdata = array();
	          foreach ( $vstaffs as $st ) {
	            $vsdata[] = array(
	              'id'    => (int) $st->ID,
	              'name'  => (string) get_the_title( $st ),
	              'shop'  => (string) get_post_meta( $st->ID, '_ymkrf_staff_shop', true ),
	              /* 兼任の店舗もふくめた所属店舗ぜんぶ（2026/12/03 ユーザー「金沢田上店のスタッフを登録したのに、お客様の声で選択できない」） */
	              'shops' => function_exists( 'ymkrf_staff_get_shops' ) ? ymkrf_staff_get_shops( $st->ID ) : array(),
	              'sname' => function_exists( 'ymkrf_staff_shop_name' ) ? (string) ymkrf_staff_shop_name( $st->ID ) : '',
	              'role'  => (string) get_post_meta( $st->ID, '_ymkrf_staff_role', true ),
	            );
	          }
	          ?>
	          <div class="ymkrf-pick" id="ymkrf-vstaff-pick">
	            <input type="hidden" name="_ymkrf_staff" id="ymkrf-vstaff-val" value="<?php echo (int) $vstaffcur; ?>">
	            <button type="button" class="button ymkrf-pick__btn" id="ymkrf-vstaff-btn">（えらんでください）</button>
	            <div class="ymkrf-pick__menu" id="ymkrf-vstaff-menu" hidden></div>
	            <button type="button" class="button-link ymkrf-pick__clear" id="ymkrf-vstaff-clear">えらび直す（空にする）</button>
	          </div>
	          <script>
	            window.ymkrfVStaffList  = <?php echo wp_json_encode( $vsdata ); ?>;
	            window.ymkrfVStaffOrder = <?php echo wp_json_encode( function_exists( 'ymkrf_staff_shops' ) ? array_keys( ymkrf_staff_shops() ) : array() ); ?>;
	          </script>
	          <p class="description">
	            上の「施工した店舗」をえらぶと、<b>その店舗の人だけ</b>が出ます。<br>
	            ほかの店舗や本部・工事部の人にするときは、いちばん下の
	            <b>「その他」にマウスを乗せる</b>と、横に全員の名前が出ます。<br>
	            名前と顔写真は「スタッフ」で登録してください。空のままでもかまいません。
	          </p>
	        <?php else : ?>
	          <p class="description">スタッフがまだ登録されていません。</p>
	        <?php endif; ?>
	      </td>
	    </tr>
	    <tr>
	      <th>お客様イメージのイラスト</th>
	      <td>
	        <?php $cur_ill = (string) $get( '_ymkrf_illust' ); $ills = ymkrf_voice_illusts(); ?>
	        <?php if ( ! $ills ) : ?>
	          <p class="description">
	            イラストがまだありません。テーマの <code>assets/img/voice/</code> に
	            画像（png / jpg / webp）を置くと、ここに一覧が出ます。</p>
	        <?php else : ?>
	          <div class="ymkrf-voice__ills">
	            <?php /* ランダム（2026/09/17 ユーザー指示「なしの前にランダムを」） */ ?>
	            <label class="ymkrf-voice__ill <?php echo $cur_ill === 'random' ? 'is-on' : ''; ?>">
	              <input type="radio" name="_ymkrf_illust" value="random" <?php checked( $cur_ill, 'random' ); ?>>
	              <span class="ymkrf-voice__illnone">ランダム</span>
	            </label>
	            <label class="ymkrf-voice__ill <?php echo $cur_ill === '' ? 'is-on' : ''; ?>">
	              <input type="radio" name="_ymkrf_illust" value="" <?php checked( $cur_ill, '' ); ?>>
	              <span class="ymkrf-voice__illnone">なし</span>
	            </label>
	            <?php foreach ( $ills as $f ) : ?>
	              <label class="ymkrf-voice__ill <?php echo $cur_ill === $f ? 'is-on' : ''; ?>">
	                <input type="radio" name="_ymkrf_illust" value="<?php echo esc_attr( $f ); ?>" <?php checked( $cur_ill, $f ); ?>>
	                <img src="<?php echo esc_url( ymkrf_voice_illust_url() . '/' . $f ); ?>" alt="<?php echo esc_attr( $f ); ?>">
	              </label>
	            <?php endforeach; ?>
	          </div>
	          <p class="description">
	            工事の内容やお客様の雰囲気に合うものをえらんでください（<?php echo count( $ills ); ?>点）。<br>
	            <b>ランダム</b>…アンケートの<b>中身を読んで</b>、合いそうなイラストをえらびます。<br>
	            　ご主人・奥さまの話が出てくればご夫婦、お子さんやお孫さんの話があれば親子、
	            　手すりや介護の話があればご年配の絵、というふうに選びます。<br>
	            　手がかりがないときは、いちばん使われていないものをえらびます。
	            　一覧ページで同じ絵がとなり合わないように、自動でずらします。
	            <?php $pk = (string) $get( '_ymkrf_illust_pick' );
	                  if ( $cur_ill === 'random' && $pk !== '' ) : ?>
	              <br>いまえらばれているのは
	              <img src="<?php echo esc_url( ymkrf_voice_illust_url() . '/' . $pk ); ?>"
	                   style="width:28px;height:28px;object-fit:contain;vertical-align:-9px" alt="">
	              <code><?php echo esc_html( $pk ); ?></code> です。
	            <?php endif; ?>
	          </p>
	        <?php endif; ?>
	      </td>
	    </tr>
	  </table>
	</div>
	<?php
}

/* 管理画面で使うファイルの読み込み */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) return;
	$screen = get_current_screen();
	if ( ! $screen || $screen->post_type !== 'ymkrf_voice' ) return;

	$dir = get_stylesheet_directory_uri();
	wp_enqueue_media();
	wp_enqueue_script( 'ymkrf-voice-admin', $dir . '/assets/js/voice-admin.js',
		array( 'jquery' ), defined( 'YMKRF_VER' ) ? YMKRF_VER : '1.0', true );
	wp_localize_script( 'ymkrf-voice-admin', 'YMKRF_VOICE', array(
		'ajax'  => admin_url( 'admin-ajax.php' ),
		'nonce' => wp_create_nonce( 'ymkrf_voice_img' ),
		'parts'   => ymkrf_voice_parts_list(),
		'reasons' => ymkrf_voice_reasons_list(),
		/* 手書きの文字起こしが使えるかどうか（APIキーが入っていればtrue） */
		'ocr'     => (bool) get_option( YMKRF_VISION_OPT, '' ),
	) );
	wp_add_inline_script( 'jquery', "jQuery(function($){"
		. "$(document).on('change','.ymkrf-voice__ill input',function(){"
		. "$('.ymkrf-voice__ill').removeClass('is-on');"
		. "$(this).closest('.ymkrf-voice__ill').addClass('is-on');});});" );
	wp_add_inline_style( 'wp-admin', '
	  .ymkrf-voice__lead{margin:4px 0 14px}
	  .ymkrf-voice__status{margin-left:12px;font-weight:700}
	  .ymkrf-voice__status.is-ok{color:#118a3d}
	  .ymkrf-voice__status.is-ng{color:#c00}
	  .ymkrf-voice__status.is-warn{color:#b26a00}
	  /* 自動で文字起こしした欄は、色を変えて「確認してね」と分かるようにします */
	  .ymkrf-voice textarea.is-ocr, .ymkrf-voice input.is-ocr{
	    background:#fffbe6; border-color:#e0b000; box-shadow:0 0 0 1px #e0b000 inset }
	  .ymkrf-voice__preview img{max-width:420px;height:auto;border:1px solid #dcdcde;margin:6px 0 4px;
	    cursor:zoom-in}
	  .ymkrf-voice__previewnote{margin:0 0 14px}
	  /* 押したときに出る、大きい画像 */
	  .ymkrf-voice__zoom{position:fixed;inset:0;z-index:100100;display:flex;align-items:center;
	    justify-content:center;background:rgba(0,0,0,.8);cursor:zoom-out;padding:20px}
	  .ymkrf-voice__zoom img{max-width:96vw;max-height:92vh;background:#fff;box-shadow:0 10px 40px rgba(0,0,0,.5)}
	  .ymkrf-voice__checks label{display:inline-block;min-width:190px;margin:0 10px 8px 0}
	  /* ①が空のときの知らせ（2026/12/04） */
	  .ymkrf-voice__partsneed{display:none;margin:0 0 10px;padding:9px 12px;border-radius:6px;
	    background:#fcf0f1;border:1px solid #d63638;color:#8a1f1f;font-size:13px;font-weight:700;line-height:1.7}
	  .ymkrf-voice__partsneed.is-on{display:block}
	  #ymkrf-parts.is-need .ymkrf-voice__grid{outline:2px solid #d63638;outline-offset:6px;border-radius:4px}
	  /* アンケートと同じ並び（2026/12/04） */
	  /* 2026/12/04 ユーザー「チェック項目自体、詰めれば？」「工事した箇所とおなじくらいに」
	     → 列の幅を中身の長さに合わせて詰め、①も②も同じすき間（横22px）にそろえました。
	       「その他」の入力欄も枠の中におさまります。 */
	  .ymkrf-voice__grid{display:grid;gap:4px 22px;max-width:100%;width:max-content}
	  .ymkrf-voice__grid--4{grid-template-columns:repeat(4,max-content)}
	  .ymkrf-voice__grid--3{grid-template-columns:repeat(3,max-content)}
	  .ymkrf-voice__grid label{display:block;min-width:0;margin:0 0 4px;white-space:nowrap}
	  .ymkrf-voice__otherlab{overflow:visible}
	  .ymkrf-voice__full{grid-column:1 / -1}
	  .ymkrf-voice__othertxt{width:220px;max-width:100%;margin-left:4px}
	  .ymkrf-voice__sheetword{color:#8c8f94;font-size:11.5px;margin-left:2px}
	  .ymkrf-voice__extrattl{margin:10px 0 4px;color:#646970;font-size:12px;border-top:1px dashed #dcdcde;padding-top:8px}
	  @media (max-width:900px){ .ymkrf-voice__grid{width:auto} .ymkrf-voice__grid--4,.ymkrf-voice__grid--3{grid-template-columns:repeat(2,minmax(0,1fr))} }
	  .ymkrf-voice__radios label{display:inline-block;margin:0 16px 6px 0}
	  .ymkrf-voice__crop{margin-top:8px}
	  /* 満足度が空のときに出す注意 */
	  .ymkrf-voice__need{display:none;margin:8px 0 0;padding:9px 12px;border-radius:6px;
	    background:#fff4e5;border:1px solid #e0b000;color:#7a4a00;font-size:13px;line-height:1.8}
	  .ymkrf-voice__need.is-on{display:block}
	  #ymkrf-score.is-need{background:#fffbe6;border-color:#e0b000;box-shadow:0 0 0 2px #e0b000 inset}
	  .ymkrf-voice__crop img{max-width:100%;border:1px solid #dcdcde;background:#fff}
	  .ymkrf-voice__table th{width:220px}
	  .ymkrf-voice__ills{display:flex;flex-wrap:wrap;gap:8px;max-width:900px}
	  .ymkrf-voice__ill{display:block;cursor:pointer;border:3px solid #dcdcde;border-radius:10px;
	    background:#fff;padding:2px;line-height:0}
	  .ymkrf-voice__ill.is-on{border-color:#fe3301;box-shadow:0 0 0 2px rgba(254,51,1,.18)}
	  .ymkrf-voice__ill input{position:absolute;opacity:0;width:0;height:0}
	  .ymkrf-voice__ill img{width:76px;height:76px;object-fit:contain;display:block}
	  .ymkrf-voice__illnone{display:flex;width:76px;height:76px;align-items:center;justify-content:center;
	    font-size:12px;color:#666;line-height:1.4}
	' );
} );

/* ①工事した箇所が空のまま「公開」されたら、下書きにもどします（画面のチェックをすり抜けたときの念のため）
   登録画面から保存したときだけ（取り込みなどには関係しません）。2026/12/04 ユーザー指示 */
add_filter( 'wp_insert_post_data', function ( $data, $postarr ) {
	if ( ( $data['post_type'] ?? '' ) !== 'ymkrf_voice' ) return $data;
	if ( ! in_array( $data['post_status'] ?? '', array( 'publish', 'future' ), true ) ) return $data;
	if ( ! isset( $_POST['ymkrf_voice_nonce'] ) || ! wp_verify_nonce( $_POST['ymkrf_voice_nonce'], 'ymkrf_voice_save' ) ) return $data;
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return $data;
	$parts = isset( $_POST['_ymkrf_parts'] ) ? array_filter( (array) $_POST['_ymkrf_parts'] ) : array();
	if ( $parts ) return $data;
	$data['post_status'] = 'draft';
	$GLOBALS['ymkrf_voice_need_parts'] = true;
	return $data;
}, 10, 2 );
add_filter( 'redirect_post_location', function ( $loc ) {
	return ! empty( $GLOBALS['ymkrf_voice_need_parts'] ) ? add_query_arg( 'ymkrf_need_parts', 1, remove_query_arg( 'message', $loc ) ) : $loc;
} );
add_action( 'admin_notices', function () {
	if ( empty( $_GET['ymkrf_need_parts'] ) ) return;
	echo '<div class="notice notice-error"><p><b>① 工事した箇所に✓が無かったので、公開せずに下書きで保存しました。</b>✓を入れてから「公開」してください。</p></div>';
} );

/* 保存 */
add_action( 'save_post_ymkrf_voice', function ( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( ! isset( $_POST['ymkrf_voice_nonce'] ) ||
	     ! wp_verify_nonce( $_POST['ymkrf_voice_nonce'], 'ymkrf_voice_save' ) ) return;
	if ( ! current_user_can( 'edit_post', $post_id ) ) return;

	foreach ( array( '_ymkrf_parts', '_ymkrf_reasons' ) as $k ) {
		$v = isset( $_POST[ $k ] ) ? (array) $_POST[ $k ] : array();
		$v = array_map( 'sanitize_text_field', $v );
		update_post_meta( $post_id, $k, implode( ',', $v ) );
	}
	foreach ( array_keys( ymkrf_voice_rating_fields() ) as $k ) {
		update_post_meta( $post_id, $k, isset( $_POST[ $k ] ) ? max( 0, min( 4, (int) $_POST[ $k ] ) ) : 0 );
	}
	update_post_meta( $post_id, '_ymkrf_recommend',
		isset( $_POST['_ymkrf_recommend'] ) ? max( 0, min( 4, (int) $_POST['_ymkrf_recommend'] ) ) : 0 );
	update_post_meta( $post_id, '_ymkrf_score',
		isset( $_POST['_ymkrf_score'] ) && $_POST['_ymkrf_score'] !== ''
			? max( 0, min( 100, (int) $_POST['_ymkrf_score'] ) ) : '' );

	foreach ( array( '_ymkrf_trouble', '_ymkrf_after', '_ymkrf_comment', '_ymkrf_summary' ) as $k ) {
		update_post_meta( $post_id, $k, isset( $_POST[ $k ] ) ? sanitize_textarea_field( $_POST[ $k ] ) : '' );
	}
	/* ①「その他」の横の欄も保存します（2026/12/03 ユーザー「その他のところに洗濯機カラン交換といれて保存しても、保存されない」
	   → 保存する一覧に入っていなかったのが原因） */
	foreach ( array( '_ymkrf_case_no', '_ymkrf_customer', '_ymkrf_read_info',
	                 '_ymkrf_city', '_ymkrf_initial', '_ymkrf_shop', '_ymkrf_illust', '_ymkrf_parts_other',
	                 '_ymkrf_reasons_other', '_ymkrf_reasons_intro' ) as $k ) {
		update_post_meta( $post_id, $k, isset( $_POST[ $k ] ) ? sanitize_text_field( $_POST[ $k ] ) : '' );
	}

	/* イラストの「ランダム」（2026/09/17 ユーザー指示）
	   ランダムにしたときは1枚えらんで覚えておき、
	   ランダムをやめたときは、覚えていたものを消します。 */
	if ( get_post_meta( $post_id, '_ymkrf_illust', true ) === 'random' ) {
		if ( trim( (string) get_post_meta( $post_id, '_ymkrf_illust_pick', true ) ) === '' ) {
			$pick = ymkrf_voice_illust_choose( $post_id );
			if ( $pick !== '' ) update_post_meta( $post_id, '_ymkrf_illust_pick', $pick );
		}
	} else {
		delete_post_meta( $post_id, '_ymkrf_illust_pick' );
	}

	foreach ( array( '_ymkrf_survey_id', '_ymkrf_survey_pub_id' ) as $k ) {
		update_post_meta( $post_id, $k, isset( $_POST[ $k ] ) ? (int) $_POST[ $k ] : 0 );
	}

	/* 担当スタッフ（スタッフの投稿ID。0なら未設定） */
	if ( isset( $_POST['_ymkrf_staff'] ) ) {
		update_post_meta( $post_id, '_ymkrf_staff', (int) $_POST['_ymkrf_staff'] );
	}

	/* 題名が空なら、内容から自動でつけます
	   ★ここは無名の関数なので __FUNCTION__ が使えません（2026/09/16 不具合を修正）。
	     かわりに $busy で、自分がもう一度呼ばれるのを止めます。 */
	static $busy_title = false;
	$p = get_post( $post_id );
	if ( ! $busy_title && $p && trim( $p->post_title ) === '' ) {
		$parts = ymkrf_voice_meta_array( $post_id, '_ymkrf_parts' );
		$cust  = get_post_meta( $post_id, '_ymkrf_customer', true );
		$t = ( $parts ? implode( '・', array_slice( $parts, 0, 2 ) ) . 'のリフォーム' : 'お客様の声' );
		if ( $cust ) $t = $cust . '　' . $t;
		$busy_title = true;
		wp_update_post( array( 'ID' => $post_id, 'post_title' => $t ) );
		$busy_title = false;
	}
} );

/* 公開用の画像（塗りつぶし済み）を受け取ってメディアに入れます */
add_action( 'wp_ajax_ymkrf_voice_pub_image', function () {
	check_ajax_referer( 'ymkrf_voice_img', 'nonce' );
	if ( ! current_user_can( 'upload_files' ) ) wp_send_json_error( '権限がありません' );

	$data = isset( $_POST['data'] ) ? (string) $_POST['data'] : '';
	if ( strpos( $data, 'data:image/jpeg;base64,' ) !== 0 ) wp_send_json_error( '画像を受け取れませんでした' );
	$bin = base64_decode( substr( $data, strlen( 'data:image/jpeg;base64,' ) ) );
	if ( ! $bin ) wp_send_json_error( '画像を読み取れませんでした' );

	/* ファイル名は案件番号にそろえます
	   （2026/10/12 ユーザー指示「統一してほしいな。案件番号でよくない？
	     それによってお客様が特定できるわけじゃないし」）。

	   お客様の声のページの住所じたいが /voice/toilet/2609-0296/ なので、
	   もともと案件番号は外から見えています。画像だけ通し番号にしても
	   かくしたことにならず、どの画像がどの工事のものか分からなくなる
	   ぶんだけ、さがすのが大変でした。

	   原本と同じ名前にはできないので、うしろに -voice を付けます。
	     原本     … 2609-0296.jpg
	     公開用   … 2609-0296-voice.jpg
	   案件番号が入っていないときだけ、これまでどおり通し番号にします。 */
	$case = isset( $_POST['caseno'] ) ? (string) wp_unslash( $_POST['caseno'] ) : '';
	$case = function_exists( 'ymkrf_case_no_split' ) ? implode( '_', ymkrf_case_no_split( $case ) ) : '';
	$case = preg_replace( '/[^0-9A-Za-z_-]/', '', $case );

	if ( $case !== '' ) {
		$name  = $case . '-voice.jpg';
		$title = 'お客様アンケート ' . $case;
	} else {
		$seq = (int) get_option( 'ymkrf_voice_seq', 0 ) + 1;
		update_option( 'ymkrf_voice_seq', $seq );
		$name  = sprintf( 'voice-%04d.jpg', $seq );
		$title = 'お客様アンケート ' . sprintf( '%04d', $seq );
	}

	$up = wp_upload_bits( $name, null, $bin );
	if ( ! empty( $up['error'] ) ) wp_send_json_error( $up['error'] );

	$att = array(
		'post_mime_type' => 'image/jpeg',
		'post_title'     => $title,
		'post_content'   => '',
		'post_status'    => 'inherit',
	);
	$id = wp_insert_attachment( $att, $up['file'] );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
	update_post_meta( $id, '_ymkrf_is_survey_public', '1' );

	wp_send_json_success( array( 'id' => $id, 'url' => wp_get_attachment_url( $id ) ) );
} );


/* ============================================================
   3. 表示に使う関数
   ============================================================ */

function ymkrf_voice_meta_array( $post_id, $key ) {
	$v   = (string) get_post_meta( $post_id, $key, true );
	$out = array_values( array_filter( array_map( 'trim', explode( ',', $v ) ) ) );

	/* 工事箇所だけは、むかしの言い方をいまの言い方にそろえて返します */
	if ( $key === '_ymkrf_parts' ) $out = ymkrf_voice_parts_fix( $out );

	return $out;
}

/**
 * 満足度の点数。
 *
 *   1. お客様がアンケートに書かれた点数（「満足度は何点ですか？」の欄）を最優先
 *   2. その記入がないときだけ、③〜⑧の評価から計算
 *
 * 管理画面の「満足度」欄が空のときだけ 2 になります。
 */
function ymkrf_voice_score( $post_id ) {

	/* 旧型（A4たて）のアンケートには点数欄がありません。
	   いま入っている数字は旧サイトから引き継いだものなので、★も点数も出しません。
	   （2026/10/12 ユーザー指示「旧型では★を出さない」） */
	if ( function_exists( 'ymkrf_is_oldform' ) && ymkrf_is_oldform( $post_id ) ) return 0;

	$s = get_post_meta( $post_id, '_ymkrf_score', true );
	if ( $s !== '' && $s !== null ) return (int) $s;
	$r = array();
	foreach ( array_keys( ymkrf_voice_rating_fields() ) as $k ) {
		$v = (int) get_post_meta( $post_id, $k, true );
		if ( $v ) $r[] = $v;
	}
	return function_exists( 'ymkrf_score_from_ratings' ) ? ymkrf_score_from_ratings( $r ) : 0;
}

/**
 * チェックの内容から、紹介文を組み立てます。
 *
 * 同じ言い回しばかりになると、Googleに「同じページ」と見なされます。
 * 案件番号をもとに言い回しを選び、ページごとに違う文になるようにしています。
 * （番号が同じなら毎回同じ文になるので、表示がころころ変わることはありません）
 */
function ymkrf_voice_summary( $post_id ) {
	/* 登録画面の「まとめの文」に手で書いてあれば、そちらを出します。
	   空のときは、チェック内容から自動で作ります（2026/12/04 ユーザー「まとめてある文章、登録後、登録画面で手入力でも編集できるようにして」） */
	$m = trim( (string) get_post_meta( $post_id, '_ymkrf_summary', true ) );
	if ( $m !== '' ) return $m;
	return ymkrf_voice_summary_auto( $post_id );
}

/** チェック内容から自動で作るまとめの文（上の ymkrf_voice_summary から呼びます） */
function ymkrf_voice_summary_auto( $post_id ) {
	$parts   = ymkrf_voice_meta_array( $post_id, '_ymkrf_parts' );
	$reasons = ymkrf_voice_reasons_front( $post_id ); /* 「その他」は中身の言葉に（2026/12/04） */
	$shop    = ymkrf_voice_shop_name( $post_id );
	$out     = array();

	/* 言い回しの選び方。案件番号の数字を種にします */
	$seed = (int) preg_replace( '/[^0-9]/', '', (string) get_post_meta( $post_id, '_ymkrf_case_no', true ) );
	if ( ! $seed ) $seed = (int) $post_id;
	$pick = function ( $list ) use ( $seed ) { return $list[ $seed % count( $list ) ]; };

	if ( $parts ) {
		$pl = implode( '・', $parts );
		/* お客様のイニシャル（◯◯市 Y様）は、ここには入れません。
		   ページの上のほうにもう出ていますし、紹介文に重ねて出す必要はありません。
		   （2026/10/12 ユーザー指示「お客様のイニシャルはそこは不要です」） */
		$out[] = $pick( array(
			$pl . 'の工事をご用命いただきました。',
			$pl . 'のリフォームをお手伝いさせていただきました。',
			( $shop ? $shop . 'が担当し、' : '' ) . $pl . 'の工事をさせていただきました。',
		) );
	}
	if ( $reasons ) {
		$rl = implode( '」「', $reasons );
		$out[] = $pick( array(
			'ヤマキシをお選びいただいた理由は「' . $rl . '」でした。',
			'「' . $rl . '」を決め手にお選びいただきました。',
			'お選びいただいた理由としては「' . $rl . '」を挙げていただいています。',
		) );
	}

	$good = array();
	foreach ( ymkrf_voice_rating_fields() as $k => $label ) {
		/* ★ここは trim( $label, '「」' ) ではいけません（2026/10/12 不具合を修正）★
		   trim の第2引数は「文字」ではなく「バイト」で消します。
		   「 は E3 80 8C、」 は E3 80 8D なので、E3・80・8C・8D の4バイトが
		   消す対象になり、「ご提案した「プラン内容」」の先頭「ご」(E3 81 94) の
		   E3 まで削られて、こわれた文字になっていました。
		   こわれた文字が混じると esc_html() が文字列ごと空にするので、
		   アンケート画像の下の紹介文が、まるごと出ていませんでした。 */
		if ( (int) get_post_meta( $post_id, $k, true ) >= 3 ) {
			$good[] = str_replace( array( '「', '」' ), '', $label );
		}
	}
	if ( $good ) {
		$gl = implode( '・', $good );
		$out[] = $pick( array(
			$gl . 'について、良い評価をいただきました。',
			$gl . 'は、ご満足いただけたとのことです。',
			'とくに' . $gl . 'をご評価いただいています。',
		) );
	}

	$rec = (int) get_post_meta( $post_id, '_ymkrf_recommend', true );
	if ( $rec >= 3 ) {
		$rl = ymkrf_voice_recommend_labels();
		$out[] = 'お知り合いへのご紹介についても「' . $rl[ $rec ] . '」とお答えいただいています。';
	}
	$score = ymkrf_voice_score( $post_id );
	if ( $score ) {
		$out[] = $pick( array(
			'満足度は100点満点中' . $score . '点でした。',
			'いただいた満足度は' . $score . '点です。',
			'満足度の欄には' . $score . '点とご記入いただきました。',
		) );
	}
	return implode( '', $out );
}

/* 一覧・詳細で使う、アンケート画像のタグ。
   クリックで拡大しますが、<a href> で包んであるので
   検索エンジンからもふつうの画像リンクとして読まれます。 */
function ymkrf_voice_survey_figure( $post_id ) {
	$pid = (int) get_post_meta( $post_id, '_ymkrf_survey_pub_id', true );
	if ( ! $pid ) return '';

	/* 縮小されたサイズを使うとにじむので、いつでも原寸（幅1600px）を出します */
	$full = wp_get_attachment_url( $pid );
	if ( ! $full ) return '';
	$meta = wp_get_attachment_metadata( $pid );
	$w    = ! empty( $meta['width'] )  ? (int) $meta['width']  : 1600;
	$hgt  = ! empty( $meta['height'] ) ? (int) $meta['height'] : 1132;

	/* 画像の説明（ALT）は、そのお客様の声の中身から自動で作ります
	   （2026/09/17 ユーザー「画像と内容からALTを自動で作ってもらえない？」） */
	$alt  = function_exists( 'ymkrf_voice_alt' )
		? ymkrf_voice_alt( $post_id, 'sheet' )
		: 'お客様アンケート「仕事の通信簿」の実物';
	$case = trim( (string) get_post_meta( $post_id, '_ymkrf_case_no', true ) );

	$h  = '<figure class="p-voice__sheet">';
	$h .= '<a class="js-lightbox" href="' . esc_url( $full ) . '" data-caption="' . esc_attr( $alt ) . '">';
	$h .= '<img src="' . esc_url( $full ) . '" width="' . $w . '" height="' . $hgt . '"'
	    . ' alt="' . esc_attr( $alt ) . '" loading="lazy" decoding="async">';
	$h .= '<span class="p-voice__zoom">クリックで拡大</span>';
	$h .= '</a>';
	/* 案件番号は、画像の下の右はしに小さく */
	if ( $case !== '' ) $h .= '<figcaption class="p-voice__case">' . esc_html( $case ) . '</figcaption>';
	$h .= '</figure>';
	return $h;
}

/**
 * イラスト60点を、どんな人物かで分けた表です。
 * （2026/09/17 ユーザー指示「字とか内容重視して選んでね」）
 *
 * 1点ずつ絵を見て分けました。絵を足したときは、ここにも足してください。
 * ここに書いていないものは「そのほか」あつかいで、どのアンケートにも使われます。
 */
function ymkrf_voice_illust_groups() {
	return array(
		/* 女性 */
		'f_young' => array( 10, 21, 23, 59 ),                       /* 若い女性 */
		'f_mid'   => array( 1, 6, 15, 18, 20, 22, 24, 25, 26, 29,
		                    30, 31, 33, 51, 54, 55, 56 ),            /* 中年の女性 */
		'f_old'   => array( 3, 4, 8, 12, 19, 28, 32, 34, 35, 45 ),   /* 年配の女性 */
		/* 男性 */
		'm_young' => array( 27, 41, 42, 44, 52 ),                    /* 若い男性 */
		'm_mid'   => array( 2, 11, 17, 46, 48, 50, 53 ),             /* 中年の男性 */
		'm_old'   => array( 5, 7, 9, 13, 14, 43, 47, 49, 57, 58, 60 ),/* 年配の男性 */
		/* ふたり以上 */
		'couple'     => array( 36, 37 ),                             /* ご夫婦 */
		'couple_old' => array( 38, 40 ),                             /* 年配のご夫婦 */
		'family'     => array( 16, 39 ),                             /* 親子・お孫さん */
	);
}

/** グループの名前から、ファイル名の一覧を作ります */
function ymkrf_voice_illust_group_files( $key ) {
	$g = ymkrf_voice_illust_groups();
	if ( empty( $g[ $key ] ) ) return array();

	$all = ymkrf_voice_illusts();
	$out = array();
	foreach ( $g[ $key ] as $n ) {
		$f = sprintf( 'voice-%02d.png', (int) $n );
		if ( in_array( $f, $all, true ) ) $out[] = $f;
	}
	return $out;
}

/**
 * アンケートの中身を読んで、どのグループから選ぶかを決めます。
 * 近いものから順に、いくつか返します。
 *
 * ※ 手書きの文字づかいから年代や性別を読み取ることは、こちらではできません。
 *   ご感想の文章に出てくる言葉（ご主人・お孫さん など）から判断しています。
 */
function ymkrf_voice_illust_want( $post_id ) {

	$t = array( (string) get_the_title( $post_id ),
	            (string) get_post_field( 'post_content', $post_id ) );
	foreach ( array( '_ymkrf_trouble', '_ymkrf_after', '_ymkrf_comment', '_ymkrf_recommend' ) as $k ) {
		$t[] = (string) get_post_meta( $post_id, $k, true );
	}
	$txt = implode( "\n", $t );

	$has = function ( $words ) use ( $txt ) {
		foreach ( (array) $words as $w ) {
			if ( $w !== '' && mb_strpos( $txt, $w ) !== false ) return true;
		}
		return false;
	};

	/* お子さん・お孫さんの話が出てくる */
	$kids = $has( array( '子ども', '子供', 'こども', '息子', '娘', '孫', 'まご',
	                     '赤ちゃん', '育児', '子育て' ) );

	/* ご年配らしい言葉 */
	$old  = $has( array( '孫', '介護', '手すり', 'バリアフリー', '高齢', '年寄',
	                     '母が', '父が', '義母', '義父', '足腰', '転倒' ) );

	/* 書いた方の手がかり */
	$wife_writes = $has( array( '主人', '夫が', '夫と', 'だんな', '旦那' ) );  /* 女性が書いた */
	$husb_writes = $has( array( '妻が', '妻と', '家内', 'かみさん' ) );        /* 男性が書いた */
	$couple      = $wife_writes || $husb_writes
	             || $has( array( '夫婦', 'ふたり暮らし', '二人暮らし' ) );

	$want = array();

	if ( $kids )                 $want[] = 'family';
	if ( $couple && $old )       $want[] = 'couple_old';
	if ( $couple )               $want[] = 'couple';

	if ( $wife_writes ) {
		$want[] = $old ? 'f_old' : 'f_mid';
	} elseif ( $husb_writes ) {
		$want[] = $old ? 'm_old' : 'm_mid';
	} elseif ( $old ) {
		$want[] = 'f_old';
		$want[] = 'm_old';
	}

	return array_values( array_unique( $want ) );
}

/**
 * 「ランダム」をえらんだときに、どのイラストにするかを決めます。
 * （2026/09/17 ユーザー指示）
 *
 *  ① アンケートの中身から、ふさわしいグループをさがします
 *  ② そのグループの中で、いちばん使われていないものをえらびます
 *  ③ 手がかりがなければ、60点すべての中から、いちばん使われていないものを
 *
 * いちど決めたら覚えておくので、ひらくたびに絵が変わることはありません。
 */
function ymkrf_voice_illust_choose( $post_id ) {

	global $wpdb;

	$all = ymkrf_voice_illusts();
	if ( ! $all ) return '';

	/* いま何回使われているか */
	$rows = $wpdb->get_col(
		"SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_ymkrf_illust_pick'" );
	$cnt = array_fill_keys( $all, 0 );
	foreach ( (array) $rows as $u ) {
		if ( isset( $cnt[ $u ] ) ) $cnt[ $u ]++;
	}

	/* 中身に合うグループから順に見ていきます */
	$pool = array();
	foreach ( ymkrf_voice_illust_want( $post_id ) as $key ) {
		$files = ymkrf_voice_illust_group_files( $key );
		if ( $files ) { $pool = $files; break; }
	}
	if ( ! $pool ) $pool = $all;                    /* 手がかりなし＝ぜんぶから */

	$sub = array_intersect_key( $cnt, array_flip( $pool ) );
	if ( ! $sub ) $sub = $cnt;

	$least = array_keys( $sub, min( $sub ) );
	sort( $least );

	return $least[ (int) $post_id % count( $least ) ];
}

/** このお客様の声に出すイラストのファイル名（なければ空） */
function ymkrf_voice_illust_file( $post_id ) {

	$f = trim( (string) get_post_meta( $post_id, '_ymkrf_illust', true ) );
	if ( $f === '' ) return '';

	if ( $f !== 'random' ) {
		return file_exists( ymkrf_voice_illust_dir() . '/' . $f ) ? $f : '';
	}

	/* ランダムのときは、いちど決めたものを覚えておきます */
	$pick = trim( (string) get_post_meta( $post_id, '_ymkrf_illust_pick', true ) );
	if ( $pick === '' || ! file_exists( ymkrf_voice_illust_dir() . '/' . $pick ) ) {
		$pick = ymkrf_voice_illust_choose( $post_id );
		if ( $pick !== '' ) update_post_meta( $post_id, '_ymkrf_illust_pick', $pick );
	}
	return $pick;
}

/**
 * 同じページの中で、同じイラストが2回出ないようにずらします。
 * 手でえらんだものは、そのままにします（ランダムのものだけ動かします）。
 */
function ymkrf_voice_illust_unique( $file ) {

	static $used = array();

	$all = ymkrf_voice_illusts();
	if ( ! $all || $file === '' ) return $file;

	if ( ! in_array( $file, $used, true ) ) {
		$used[] = $file;
		return $file;
	}

	$i = array_search( $file, $all, true );
	if ( $i === false ) $i = 0;
	$n = count( $all );

	for ( $k = 1; $k <= $n; $k++ ) {
		$cand = $all[ ( $i + $k ) % $n ];
		if ( ! in_array( $cand, $used, true ) ) {
			$used[] = $cand;
			return $cand;
		}
	}
	return $file;                                   /* ぜんぶ使いきったときは、そのまま */
}

/* お客様イメージのイラスト（無ければ空） */
/**
 * イラストを、えらんでいないお客様にも出します。
 *
 * （2026/09/28 ユーザー指示
 *   「フロントで同じような工事の、ほかのお客様の声 で4つ出ていますが、
 *     お客様のイラストを左端に入れて」）
 *
 * 古いお客様の声（取り込んだぶん）は、イラストをえらんでいません。
 * そのままだと、カードの左はしがぽっかり空いてしまいます。
 * ここでは、工事の中身に合うものを1つ選んで、そのお客様に覚えさせます。
 * 一度決まれば、次からも同じ絵になります。
 */
function ymkrf_voice_illust_img_any( $post_id, $size = 96 ) {

	$html = ymkrf_voice_illust_img( $post_id, $size );
	if ( $html !== '' ) return $html;

	$dir  = ymkrf_voice_illust_dir();
	$pick = trim( (string) get_post_meta( $post_id, '_ymkrf_illust_pick', true ) );

	if ( $pick === '' || ! file_exists( $dir . '/' . $pick ) ) {
		$pick = ymkrf_voice_illust_choose( $post_id );
		if ( $pick !== '' ) update_post_meta( $post_id, '_ymkrf_illust_pick', $pick );
	}
	if ( $pick === '' || ! file_exists( $dir . '/' . $pick ) ) return '';

	/* 同じページの中で同じ絵が並ばないように、少しずらします */
	$pick = ymkrf_voice_illust_unique( $pick );

	return '<img class="p-voice__illust" src="' . esc_url( ymkrf_voice_illust_url() . '/' . $pick ) . '"'
	     . ' width="' . (int) $size . '" height="' . (int) $size . '"'
	     . ' alt="" loading="lazy" decoding="async">';
}

function ymkrf_voice_illust_img( $post_id, $size = 96 ) {

	$f = ymkrf_voice_illust_file( $post_id );
	if ( $f === '' ) return '';

	/* ランダムのものだけ、同じページで重ならないようにずらします */
	if ( get_post_meta( $post_id, '_ymkrf_illust', true ) === 'random' ) {
		$f = ymkrf_voice_illust_unique( $f );
	}

	if ( ! file_exists( ymkrf_voice_illust_dir() . '/' . $f ) ) return '';

	return '<img class="p-voice__illust" src="' . esc_url( ymkrf_voice_illust_url() . '/' . $f ) . '"'
	     . ' width="' . (int) $size . '" height="' . (int) $size . '"'
	     . ' alt="" loading="lazy" decoding="async">';
}

/* 施工した店舗の名前 */
function ymkrf_voice_shop_name( $post_id ) {
	$slug = trim( (string) get_post_meta( $post_id, '_ymkrf_shop', true ) );
	if ( $slug === '' ) return '';
	$t = get_term_by( 'slug', $slug, 'ymkrf_shop' );
	return ( $t && ! is_wp_error( $t ) ) ? $t->name : '';
}

/**
 * 案件番号でつながる施工事例をさがします。
 * 施工事例の側にも同じ「案件番号」を入れておくと、自動でリンクが出ます。
 * （施工事例はこれから登録していく予定とのことなので、
 *   見つからないときは何も出しません）
 */
function ymkrf_voice_linked_works( $post_id ) {

	/* カンマ区切りで2つ以上の案件番号が入っていても、
	   1つでも重なっている施工事例をぜんぶ出します
	   （2026/09/29 ユーザー指示） */
	if ( function_exists( 'ymkrf_case_linked' ) ) {
		$ids = ymkrf_case_linked( $post_id, 'ymkrf_works', 5 );
		if ( ! $ids ) return array();
		return get_posts( array(
			'post_type'      => 'ymkrf_works',
			'post__in'       => $ids,
			'orderby'        => 'post__in',
			'posts_per_page' => 5,
			'post_status'    => 'publish',
		) );
	}

	$no = trim( (string) get_post_meta( $post_id, '_ymkrf_case_no', true ) );
	if ( $no === '' ) return array();
	return get_posts( array(
		'post_type'      => 'ymkrf_works',
		'posts_per_page' => 5,
		'post_status'    => 'publish',
		'meta_query'     => array( array( 'key' => '_ymkrf_case_no', 'value' => $no ) ),
	) );
}

/* 一覧に出す、短いご感想 */
function ymkrf_voice_excerpt( $post_id, $len = 90 ) {
	$c = trim( (string) get_post_meta( $post_id, '_ymkrf_comment', true ) );
	if ( $c === '' ) $c = trim( (string) get_post_meta( $post_id, '_ymkrf_after', true ) );
	if ( $c === '' ) $c = ymkrf_voice_summary( $post_id );
	return mb_strimwidth( $c, 0, $len * 2, '…', 'UTF-8' );
}


/* 抜粋（＝検索結果に出る説明文）が空のときは、
   ご感想から自動で入れておきます。1,590件を手で書くのは無理なので、
   空欄のまま検索結果に何も出ない、ということが起きないようにします。
   （2026/09/08） */
add_action( 'save_post_ymkrf_voice', function ( $post_id ) {

	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( wp_is_post_revision( $post_id ) ) return;

	$p = get_post( $post_id );
	if ( ! $p || trim( (string) $p->post_excerpt ) !== '' ) return;

	$x = trim( ymkrf_voice_excerpt( $post_id, 90 ) );
	if ( $x === '' ) return;

	/* ★無名の関数なので __FUNCTION__ が使えません（2026/09/16 不具合を修正） */
	static $busy = false;
	if ( $busy ) return;
	$busy = true;
	wp_update_post( array( 'ID' => $post_id, 'post_excerpt' => $x ) );
	$busy = false;
}, 40 );


/* ============================================================
   4. 管理画面の一覧に出す列
      一覧の主役は「案件番号」です。
      題名（オイルタンクのリフォーム など）は同じものが並んでしまい
      見分けがつかないので、一覧では出しません。
      かわりに、いちばん左の列に案件番号を出して、
      そこから編集画面へ入っていただきます。
   ============================================================ */
/**
 * 案件番号でつながっている投稿をさがします。
 * お客様の声と施工事例に、同じ案件番号を入れておくと、たがいにつながります。
 * 下書きのものも数えます（一覧で「もう入れたかどうか」を見たいので）。
 */
function ymkrf_linked_by_case_no( $case_no, $post_type ) {
	/* カンマ区切りで2つ以上入っていても、1つでも重なればつながります
	   （2026/09/29 ユーザー指示。中身は inc/functions-case-no.php） */
	if ( function_exists( 'ymkrf_case_find' ) ) {
		return ymkrf_case_find( $case_no, $post_type, 5 );
	}
	$no = trim( (string) $case_no );
	if ( $no === '' ) return array();
	return get_posts( array(
		'post_type'      => $post_type,
		'posts_per_page' => 5,
		'post_status'    => array( 'publish', 'draft', 'pending', 'future', 'private' ),
		'fields'         => 'ids',
		'meta_query'     => array( array( 'key' => '_ymkrf_case_no', 'value' => $no ) ),
	) );
}

/**
 * 一覧の「つながっているか」の欄。
 *   ● 済 …… 同じ案件番号のものがあります（クリックでその編集画面へ）
 *   未 ……… まだありません
 *   —  ……… 案件番号が入っていないので、つなげられません
 */
function ymkrf_case_link_cell( $post_id, $target_type ) {
	$no = function_exists( 'ymkrf_case_no_list' )
		? implode( ',', ymkrf_case_no_list( $post_id ) )
		: trim( (string) get_post_meta( $post_id, '_ymkrf_case_no', true ) );
	if ( $no === '' ) {
		return '<span style="color:#a7aaad" title="案件番号が入っていないので、つなげられません">—</span>';
	}

	$ids = ymkrf_linked_by_case_no( $no, $target_type );
	if ( ! $ids ) {
		$label = ( $target_type === 'ymkrf_works' ) ? '施工事例' : 'お客様の声';
		return '<span style="color:#b26a00" title="同じ案件番号の' . esc_attr( $label ) . 'は、まだありません">未</span>';
	}

	/* 「● 済」だけを出します。押すと、つながっている相手の編集画面へ移ります。
	   （題名まで出すと一覧が読みにくくなるため） */
	$label = ( $target_type === 'ymkrf_works' ) ? '施工事例' : 'お客様の声';
	$url   = (string) get_edit_post_link( (int) $ids[0] );
	$title = trim( (string) get_post_field( 'post_title', (int) $ids[0] ) );

	return '<a href="' . esc_url( $url ) . '" style="color:#118a3d;font-weight:700;text-decoration:none"'
	     . ' title="' . esc_attr( $label . '「' . $title . '」をひらく' ) . '">● 済</a>';
}

/* ============================================================
   担当スタッフのえらび方（施工事例の登録ページと同じ見た目・同じ動きです）
   ============================================================ */
add_action( 'admin_head', function () {
	$sc = get_current_screen();
	if ( ! $sc || $sc->post_type !== 'ymkrf_voice' ) return;
	if ( ! in_array( $sc->base, array( 'post' ), true ) ) return;
	echo '<style>
	  .ymkrf-pick{position:relative;display:inline-block}
	  .ymkrf-pick__btn{min-width:260px;text-align:left}
	  .ymkrf-pick__btn--set{font-weight:700}
	  .ymkrf-pick__btn::after{content:" \25be";float:right;color:#787c82}
	  .ymkrf-pick__clear{margin-left:10px;font-size:12px;color:#787c82;text-decoration:underline;cursor:pointer}
	  .ymkrf-pick__menu{
	    position:absolute;z-index:100;top:100%;left:0;margin-top:2px;
	    min-width:260px;background:#fff;border:1px solid #c3c4c7;border-radius:6px;
	    box-shadow:0 6px 20px rgba(0,0,0,.14);padding:4px}
	  .ymkrf-pick__scroll{max-height:300px;overflow:auto}
	  .ymkrf-pick__item{
	    display:block;width:100%;text-align:left;border:0;background:none;cursor:pointer;
	    padding:6px 10px;border-radius:4px;font-size:13.5px;line-height:1.5}
	  .ymkrf-pick__item:hover{background:#fff2ee}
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

add_action( 'admin_footer', function () {
	$sc = get_current_screen();
	if ( ! $sc || $sc->post_type !== 'ymkrf_voice' ) return;
	if ( ! in_array( $sc->base, array( 'post' ), true ) ) return;
	?>
	<script>
	jQuery(function ($) {
		var $pick = $('#ymkrf-vstaff-pick');
		if (!$pick.length || !window.ymkrfVStaffList) return;

		var LIST  = window.ymkrfVStaffList;
		/* メインの店舗でも、兼任の店舗でも「その店舗の人」とみなします（2026/12/03） */
		function inShop(p, sh) { return p.shop === sh || (p.shops && p.shops.indexOf(sh) >= 0); }
		var ORDER = window.ymkrfVStaffOrder || [];
		var $val  = $('#ymkrf-vstaff-val'), $btn = $('#ymkrf-vstaff-btn'), $menu = $('#ymkrf-vstaff-menu');
		var $shopSel = $('#ymkrf-vshop-sel');

		function byId(id) {
			for (var i = 0; i < LIST.length; i++) if (LIST[i].id === +id) return LIST[i];
			return null;
		}
		function label(p) { return p.name + (p.sname ? '（' + p.sname + '）' : ''); }

		function drawBtn() {
			var p = byId($val.val());
			$btn.text(p ? label(p) : '（えらんでください）')
				.toggleClass('ymkrf-pick__btn--set', !!p);
			$('#ymkrf-vstaff-clear').toggle(!!p);
		}
		function row(p) {
			return $('<button type="button" class="ymkrf-pick__item">')
				.attr('data-id', p.id)
				.append($('<span class="ymkrf-pick__nm">').text(p.name))
				.append(p.role ? $('<span class="ymkrf-pick__ro">').text(p.role) : null);
		}
		/* 全員を店舗ごとにまとめた枠 */
		function allPanel() {
			var $sub = $('<div class="ymkrf-pick__sub">'), seen = {};
			var order = ORDER.slice();
			LIST.forEach(function (p) { if (order.indexOf(p.shop) < 0) order.push(p.shop); });
			order.forEach(function (sh) {
				var mem = LIST.filter(function (p) { return p.shop === sh; });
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
			var $scroll = $('<div class="ymkrf-pick__scroll">');
			var mem = sh ? LIST.filter(function (p) { return inShop(p, sh); }) : LIST;
			mem.forEach(function (p) { $scroll.append(row(p)); });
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
		$('#ymkrf-vstaff-clear').on('click', function (e) {
			e.preventDefault();
			$val.val(0); drawBtn(); close();
		});
		/* 店舗を変えたら、えらんでいた人がその店舗にいなければ外します */
		$shopSel.on('change', function () {
			var p = byId($val.val()), sh = $shopSel.val();
			if (p && sh && !inShop(p, sh)) { $val.val(0); drawBtn(); }
			if (!$menu.prop('hidden')) build();
		});
		$(document).on('click', function (e) {
			if (!$(e.target).closest('#ymkrf-vstaff-pick').length) close();
		});
		$(document).on('keydown', function (e) { if (e.key === 'Escape') close(); });

		drawBtn();
	});
	</script>
	<?php
} );

add_filter( 'manage_ymkrf_voice_posts_columns', function ( $cols ) {
	$new = array();
	foreach ( $cols as $k => $v ) {
		if ( $k === 'title' ) {
			$new['title'] = '案件番号';        /* 見出しだけ差しかえます */
			$new['ymkrf_shop']  = '施工店舗';
			$new['ymkrf_vstaff'] = '担当';
			$new['ymkrf_cust']  = 'お客様';
			$new['ymkrf_score'] = '満足度';
			$new['ymkrf_parts'] = '工事箇所';
			$new['ymkrf_works'] = '施工事例';
			continue;
		}
		$new[ $k ] = $v;
	}
	return $new;
} );

/* 一覧のリンク文字を、題名ではなく案件番号にします。
   （編集・クイック編集・ゴミ箱のリンクはそのまま使えます） */
add_filter( 'the_title', function ( $title, $post_id = 0 ) {
	if ( ! is_admin() ) return $title;
	if ( ! isset( $GLOBALS['pagenow'] ) || $GLOBALS['pagenow'] !== 'edit.php' ) return $title;
	if ( get_post_type( $post_id ) !== 'ymkrf_voice' ) return $title;

	$no = trim( (string) get_post_meta( $post_id, '_ymkrf_case_no', true ) );
	return $no !== '' ? $no : '（案件番号なし）';
}, 10, 2 );

add_action( 'manage_ymkrf_voice_posts_custom_column', function ( $col, $post_id ) {
	switch ( $col ) {
		case 'ymkrf_shop':
			$v = ymkrf_voice_shop_name( $post_id );
			echo $v ? esc_html( $v ) : '<span style="color:#a7aaad">—</span>';
			break;
		case 'ymkrf_vstaff':
			/* 顔写真は出しません（2026/09/29 ユーザー指示） */
			echo ymkrf_staff_admin_cell( (int) get_post_meta( $post_id, '_ymkrf_staff', true ), false );
			break;
		case 'ymkrf_cust':
			$v = ymkrf_voice_customer_label( $post_id );
			$ill = ymkrf_voice_illust_file( $post_id );
			if ( $ill && file_exists( ymkrf_voice_illust_dir() . '/' . $ill ) ) {
				echo '<img src="' . esc_url( ymkrf_voice_illust_url() . '/' . $ill ) . '"'
				   . ' style="width:30px;height:30px;object-fit:contain;vertical-align:-9px;margin-right:6px" alt="">';
			}
			echo $v ? esc_html( $v ) : '<span style="color:#a7aaad">—</span>';
			break;
		case 'ymkrf_score':
			$s   = ymkrf_voice_score( $post_id );
			$raw = get_post_meta( $post_id, '_ymkrf_score', true );
			if ( ! $s ) {
				echo '<span style="color:#a7aaad">—</span>';
			} elseif ( $raw === '' || $raw === null ) {
				/* お客様が書かれた点数ではなく、③〜⑧から計算した点数です */
				echo esc_html( $s ) . '点<br><span style="color:#b26a00;font-size:11px"'
				   . ' title="アンケートに点数の記入が入力されていません。③〜⑧の評価から計算しています">自動計算</span>';
			} else {
				echo esc_html( $s ) . '点';
			}
			break;
		case 'ymkrf_parts':
			$p = ymkrf_voice_meta_array( $post_id, '_ymkrf_parts' );
			echo $p ? esc_html( implode( '／', $p ) ) : '<span style="color:#a7aaad">—</span>';
			break;
		case 'ymkrf_works':
			echo ymkrf_case_link_cell( $post_id, 'ymkrf_works' );
			break;
	}
}, 10, 2 );

/* 見出しをクリックで並べ替えできる列。
   ふだんは登録順（日付順）です。見出しを押したときだけ並びかわります。
     案件番号 …… 番号順
     施工店舗 …… 店舗ごとにまとまります
     工事箇所 …… 箇所ごとにまとまります
     施工事例 …… 済／未でまとまります
   満足度は並べ替えできません（点数で順位をつけたくないため）。 */
add_filter( 'manage_edit-ymkrf_voice_sortable_columns', function ( $cols ) {
	unset( $cols['ymkrf_score'] );
	$cols['title']       = 'ymkrf_case';   /* いちばん左＝案件番号 */
	$cols['ymkrf_shop']  = 'ymkrf_shop';
	$cols['ymkrf_parts'] = 'ymkrf_parts';
	$cols['ymkrf_works'] = 'ymkrf_link';
	return $cols;
} );
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() ) return;
	if ( $q->get( 'post_type' ) !== 'ymkrf_voice' ) return;

	$map = array(
		'ymkrf_case'  => '_ymkrf_case_no',
		'ymkrf_shop'  => '_ymkrf_shop',
		'ymkrf_parts' => '_ymkrf_parts',
	);
	$by = $q->get( 'orderby' );
	if ( isset( $map[ $by ] ) ) {
		$q->set( 'meta_key', $map[ $by ] );
		$q->set( 'orderby', 'meta_value' );
	}
} );

/* ------------------------------------------------------------
   はじめから「案件番号の大きい順」でならべます
   （2026/09/16 ユーザー指示）

   案件番号は 2502-0029 の形です。
     はじめの4桁 … 西暦の下2桁 ＋ 受け付けた月（25年2月）
     あとの4桁 …… 受け付けた順番
   どちらも桁がそろっているので、数字の大きい順＝新しい順になります。

   ★ meta_key を使うと、案件番号が入っていないものが一覧から
     消えてしまうので、LEFT JOIN でつなぎ、番号なしはうしろにまわします。
   ------------------------------------------------------------ */
add_filter( 'posts_clauses', function ( $c, $q ) {

	if ( ! is_admin() || ! $q->is_main_query() ) return $c;
	if ( $q->get( 'post_type' ) !== 'ymkrf_voice' ) return $c;

	/* 見出しを押して並べ替えたときは、そちらを優先します */
	if ( ! empty( $_GET['orderby'] ) ) return $c;

	global $wpdb;

	if ( strpos( $c['join'], 'ymkcase' ) === false ) {
		$c['join'] .= " LEFT JOIN {$wpdb->postmeta} ymkcase
		                       ON ymkcase.post_id = {$wpdb->posts}.ID
		                      AND ymkcase.meta_key = '_ymkrf_case_no' ";
	}
	if ( strpos( $c['join'], 'ymkscan' ) === false ) {
		$c['join'] .= " LEFT JOIN {$wpdb->postmeta} ymkscan
		                       ON ymkscan.post_id = {$wpdb->posts}.ID
		                      AND ymkscan.meta_key = '_ymkrf_scan_date' ";
	}

	/* 取り込んだぶんかどうかの印（_ymkrf_old_voice）。
	   これから手で登録するぶんには、この印が付きません。 */
	if ( strpos( $c['join'], 'ymkold' ) === false ) {
		$c['join'] .= " LEFT JOIN {$wpdb->postmeta} ymkold
		                       ON ymkold.post_id = {$wpdb->posts}.ID
		                      AND ymkold.meta_key = '_ymkrf_old_voice' ";
	}

	/* 3つの段に分けます。
	     1段目 … 案件番号が 2502-0029 の形（8桁）　→ 大きい順
	     2段目 … 0029 のような4桁だけ　　　　　　　→ 大きい順
	     3段目 … 案件番号なし　　　　　　　　　　　→ スキャン日の新しい順 */
	$tier = "CASE
	           WHEN ymkcase.meta_value REGEXP '^[0-9]{4}-[0-9]{4}$' THEN 0
	           WHEN COALESCE( ymkcase.meta_value, '' ) <> ''        THEN 1
	           ELSE 2
	         END";

	/* ★これから手で登録したぶんは、いちばん上に出します
	     （2026/09/29 ユーザー指示「新規登録したら自動で一番上に来るようにして。
	       編集の場合は順列変更しなくてOK」）。

	     並びのもとは「登録した日時」なので、あとから直して「更新」を
	     押しても、順番は動きません。

	     取り込んだ 1,600件ぶんは、これまでどおり案件番号の大きい順です。
	     新しく登録したものが、古い番号でも上に出ます。 */
	$isnew = "CASE WHEN COALESCE( ymkold.meta_value, '' ) = '1' THEN 1 ELSE 0 END";

	$c['orderby'] = "{$isnew} ASC,
	                 {$wpdb->posts}.post_date DESC,
	                 {$tier} ASC,
	                 ymkcase.meta_value DESC,
	                 ymkscan.meta_value DESC";

	return $c;
}, 20, 2 );


/* ------------------------------------------------------------
   すでに登録してあるお客様の声の「工事箇所」を、
   いまの言い方に1回だけそろえ直します（2026/09/16 ユーザー指示）。

     浴室・ユニットバス → お風呂
     洗面室 → 洗面化粧台
     外壁・屋根 → 外壁・屋根　…など

   そろうと、編集画面のチェックも、ページのURLも正しくなります。
   管理画面を開くたびに200件ずつ進み、終わったら止まります。
   ------------------------------------------------------------ */
add_action( 'admin_init', function () {

	if ( get_option( 'ymkrf_voice_parts_ver' ) === '2' ) return;

	$ids = get_posts( array(
		'post_type'      => 'ymkrf_voice',
		'post_status'    => 'any',
		'posts_per_page' => 200,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'meta_query'     => array( array( 'key' => '_ymkrf_parts_ver', 'compare' => 'NOT EXISTS' ) ),
	) );

	if ( ! $ids ) { update_option( 'ymkrf_voice_parts_ver', '2', false ); return; }

	foreach ( $ids as $id ) {

		$raw = (string) get_post_meta( $id, '_ymkrf_parts', true );
		$now = array_values( array_filter( array_map( 'trim', explode( ',', $raw ) ) ) );
		$fix = ymkrf_voice_parts_fix( $now );

		if ( $fix !== $now ) update_post_meta( $id, '_ymkrf_parts', implode( ',', $fix ) );
		update_post_meta( $id, '_ymkrf_parts_ver', '2' );
	}
}, 31 );


/* ------------------------------------------------------------
   スキャン日（アンケート画像に入っている日時）を、
   お客様の声じたいに持たせておきます。
   一覧の並べ替えに使うので、そのつど画像を見にいかずにすみます。
   ------------------------------------------------------------ */
if ( ! function_exists( 'ymkrf_voice_scan_date' ) ) :
function ymkrf_voice_scan_date( $post_id ) {

	$att = (int) get_post_meta( $post_id, '_ymkrf_survey_pub_id', true );
	if ( ! $att ) $att = (int) get_post_meta( $post_id, '_ymkrf_survey_id', true );
	if ( ! $att ) return '';

	$m = wp_get_attachment_metadata( $att );
	if ( ! empty( $m['image_meta']['created_timestamp'] ) ) {
		$t = (int) $m['image_meta']['created_timestamp'];
		if ( $t > 0 ) return wp_date( 'Ymd', $t );
	}

	/* 画像に日時が無いときは、メディアに入れた日を使います */
	$d = get_post_field( 'post_date', $att );
	return $d ? gmdate( 'Ymd', strtotime( $d ) ) : '';
}
endif;

add_action( 'save_post_ymkrf_voice', function ( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) return;
	$d = ymkrf_voice_scan_date( $post_id );
	if ( $d !== '' ) update_post_meta( $post_id, '_ymkrf_scan_date', $d );
	else             delete_post_meta( $post_id, '_ymkrf_scan_date' );
}, 55 );

/* すでにあるぶんにも、1回だけ入れておきます（200件ずつ進みます） */
add_action( 'admin_init', function () {

	if ( get_option( 'ymkrf_voice_scandate_done' ) === '1' ) return;

	$ids = get_posts( array(
		'post_type'      => 'ymkrf_voice',
		'post_status'    => 'any',
		'posts_per_page' => 200,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'meta_query'     => array( array( 'key' => '_ymkrf_scan_date', 'compare' => 'NOT EXISTS' ) ),
	) );

	if ( ! $ids ) { update_option( 'ymkrf_voice_scandate_done', '1', false ); return; }

	foreach ( $ids as $id ) {
		$d = ymkrf_voice_scan_date( $id );
		update_post_meta( $id, '_ymkrf_scan_date', $d !== '' ? $d : '0' );
	}
}, 30 );


/**
 * 「施工事例（済／未）」での並べ替え。
 * 同じ案件番号のものが相手側にあるかどうかを、その場で数えて並べます。
 * （印を持たせずに毎回数えるので、ずれることがありません）
 */
add_filter( 'posts_clauses', function ( $c, $q ) {
	if ( ! is_admin() || ! $q->is_main_query() ) return $c;
	if ( $q->get( 'orderby' ) !== 'ymkrf_link' ) return $c;

	$type = $q->get( 'post_type' );
	if ( $type === 'ymkrf_voice' )      $other = 'ymkrf_works';
	elseif ( $type === 'ymkrf_works' )  $other = 'ymkrf_voice';
	else return $c;

	global $wpdb;
	$c['join'] .= " LEFT JOIN {$wpdb->postmeta} ymkrf_cn"
	            . " ON ymkrf_cn.post_id = {$wpdb->posts}.ID"
	            . " AND ymkrf_cn.meta_key = '_ymkrf_case_no' ";

	$has = $wpdb->prepare(
		"( SELECT COUNT(*) FROM {$wpdb->postmeta} ymkrf_m2"
		. " INNER JOIN {$wpdb->posts} ymkrf_p2 ON ymkrf_p2.ID = ymkrf_m2.post_id"
		. " WHERE ymkrf_p2.post_type = %s AND ymkrf_p2.post_status <> 'trash'"
		. " AND ymkrf_m2.meta_key = '_ymkrf_case_no'"
		. " AND ymkrf_m2.meta_value = ymkrf_cn.meta_value"
		. " AND ymkrf_cn.meta_value <> '' )",
		$other
	);

	$order = ( strtoupper( (string) $q->get( 'order' ) ) === 'ASC' ) ? 'ASC' : 'DESC';
	$c['orderby'] = "( {$has} > 0 ) {$order}, {$wpdb->posts}.post_date DESC";
	return $c;
}, 10, 2 );

/* 列の幅 */
add_action( 'admin_head', function () {
	$s = get_current_screen();
	if ( ! $s ) return;
	if ( $s->id === 'edit-ymkrf_voice' ) {
		echo '<style>
		  .column-title{width:130px}
		  .column-ymkrf_shop{width:110px}
		  .column-ymkrf_vstaff{width:130px}
		  .column-ymkrf_cust{width:170px}
		  .column-ymkrf_score{width:80px}
		  .column-ymkrf_parts{width:170px}
		  .column-ymkrf_works{width:170px}
		</style>';
	} elseif ( $s->id === 'edit-ymkrf_works' ) {
		echo '<style>
		  .column-ymkrf_case{width:110px}
		  .column-ymkrf_voice{width:170px}
		</style>';
	}
} );


/* ============================================================
   4-2. 施工事例の一覧にも、つながりを出します
        お客様の声と同じ「案件番号」を入れておくと、
        たがいに ● 済 と出て、クリックで行き来できます。
   ============================================================ */
add_filter( 'manage_ymkrf_works_posts_columns', function ( $cols ) {
	/* 案件番号は、いちばん左の欄（題名の欄）に出しています。
	   ここでは「お客様の声（済／未）」だけ足します。 */
	$new = array();
	foreach ( $cols as $k => $v ) {
		$new[ $k ] = $v;
		if ( $k === 'title' ) $new['ymkrf_voice'] = 'お客様の声';
	}
	return $new;
} );

add_action( 'manage_ymkrf_works_posts_custom_column', function ( $col, $post_id ) {
	if ( $col === 'ymkrf_case' ) {
		$v = trim( (string) get_post_meta( $post_id, '_ymkrf_case_no', true ) );
		echo $v ? esc_html( $v ) : '<span style="color:#a7aaad">—</span>';
	} elseif ( $col === 'ymkrf_voice' ) {
		echo ymkrf_case_link_cell( $post_id, 'ymkrf_voice' );
	}
}, 10, 2 );

/* 案件番号・お客様の声（済／未）で並べ替えできます。
   案件番号は、いちばん左（題名の欄を借りている列）です。 */
add_filter( 'manage_edit-ymkrf_works_sortable_columns', function ( $cols ) {
	$cols['title']       = 'ymkrf_case';
	$cols['ymkrf_voice'] = 'ymkrf_link';
	unset( $cols['ymkrf_case'] );
	return $cols;
}, 20 );
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() ) return;
	if ( $q->get( 'post_type' ) !== 'ymkrf_works' ) return;
	if ( $q->get( 'orderby' ) === 'ymkrf_case' ) {
		$q->set( 'meta_key', '_ymkrf_case_no' );
		$q->set( 'orderby', 'meta_value' );
	}
} );


/* ============================================================
   5. 検索エンジン対策
      お客様の声は、どうしてもページの形が似ます。
      アンケート用紙が同じで、見出しも同じだからです。
      そのままだと Google に「同じページ」と見なされ、
      サーチコンソールに「重複したコンテンツ」の指摘が出ます。

      対策は3つです。
        (1) URLを内容の分かる英字にして、重複させない
        (2) 題名・説明文をページごとに変える
        (3) ページごとに違う関連リンクを持たせる
   ============================================================ */

/* --- (1) URL --------------------------------------------------
   「修理・小工事のリフォーム」のような題名は何件も出てくるので、
   URLは「工事箇所 ／ 案件番号」の英字にします。

     1件のページ … /voice/oiltank/2607-0389/
     箇所ごとの一覧 … /voice/oiltank/
     ぜんぶの一覧 …… /voice/

   前半（oiltank）が工事箇所、後半（2607-0389）が案件番号です。
   案件番号は重ならないので、URLも絶対に重複しません。
   工事箇所だけのURLを開くと、その箇所のお客様の声だけが並びます。
   ------------------------------------------------------------- */

/** 石川・福井の市町 → ローマ字 */
function ymkrf_voice_city_roman() {
	return array(
		'金沢市'=>'kanazawa','小松市'=>'komatsu','白山市'=>'hakusan','野々市市'=>'nonoichi',
		'加賀市'=>'kaga','能美市'=>'nomi','川北町'=>'kawakita','津幡町'=>'tsubata',
		'内灘町'=>'uchinada','かほく市'=>'kahoku','羽咋市'=>'hakui','七尾市'=>'nanao',
		'志賀町'=>'shika','宝達志水町'=>'hodatsushimizu','中能登町'=>'nakanoto',
		'輪島市'=>'wajima','珠洲市'=>'suzu','穴水町'=>'anamizu','能登町'=>'noto',
		'福井市'=>'fukui','あわら市'=>'awara','坂井市'=>'sakai','勝山市'=>'katsuyama',
		'大野市'=>'ono','永平寺町'=>'eiheiji','鯖江市'=>'sabae','越前市'=>'echizen',
		'敦賀市'=>'tsuruga','小浜市'=>'obama','越前町'=>'echizencho','池田町'=>'ikeda',
	);
}

/**
 * 工事箇所 → ローマ字
 *
 * ★施工事例の部位の表（ymkrf_works_parts_master）から借りてきます。
 *   （2026/09/16 不具合を修正）
 *   9/8に名前を「浴室 → お風呂」などとそろえたとき、
 *   ここだけ古い名前のままだったので、URLが other になっていました。
 *   片方だけ直してずれる、ということがもう起きないようにします。
 */
function ymkrf_voice_part_roman() {

	$out = array();

	if ( function_exists( 'ymkrf_works_parts_master' ) ) {
		foreach ( ymkrf_works_parts_master() as $slug => $v ) {
			if ( ! empty( $v[0] ) ) $out[ $v[0] ] = $slug;
		}
	}

	/* 念のための控え（ふだんは使いません） */
	if ( ! $out ) {
		$out = array(
			'キッチン'=>'kitchen','お風呂'=>'bathroom','トイレ'=>'toilet',
			'洗面化粧台'=>'lavatory','給湯器'=>'boiler','オイルタンク'=>'oiltank',
			'エコキュート'=>'ecocute','その他'=>'other',
		);
	}

	/* むかしの言い方でも引けるようにしておきます
	   （取り込んだ古いデータには「浴室」などが入っているため） */
	if ( function_exists( 'ymkrf_voice_parts_alias' ) ) {
		foreach ( ymkrf_voice_parts_alias() as $old => $now ) {
			if ( isset( $out[ $now ] ) && ! isset( $out[ $old ] ) ) $out[ $old ] = $out[ $now ];
		}
	}

	return $out;
}

/** ローマ字 → 工事箇所（例：bathroom → お風呂） */
function ymkrf_voice_part_from_roman( $roman ) {

	$roman = strtolower( (string) $roman );

	/* いまの名前だけを返します（むかしの言い方は返しません） */
	if ( function_exists( 'ymkrf_works_parts_master' ) ) {
		$m = ymkrf_works_parts_master();
		return isset( $m[ $roman ][0] ) ? $m[ $roman ][0] : '';
	}

	$map = array_flip( ymkrf_voice_part_roman() );
	return isset( $map[ $roman ] ) ? $map[ $roman ] : '';
}

/**
 * この投稿の「工事箇所」の英字。URLの前半（/voice/ここ/番号/）に入ります。
 * 工事箇所が複数あるときは、いちばん上のものを使います。
 * 何も選ばれていないときは other になります。
 */
function ymkrf_voice_part_slug( $post_id ) {
	$pmap = ymkrf_voice_part_roman();
	foreach ( ymkrf_voice_meta_array( $post_id, '_ymkrf_parts' ) as $p ) {
		if ( isset( $pmap[ $p ] ) ) return $pmap[ $p ];
	}
	return 'other';
}

/** URLの中の %ymkrf_vpart% を、その投稿の工事箇所に置きかえます */
add_filter( 'post_type_link', function ( $link, $post ) {
	if ( ! $post || $post->post_type !== 'ymkrf_voice' ) return $link;
	return str_replace( '%ymkrf_vpart%', ymkrf_voice_part_slug( $post->ID ), $link );
}, 10, 2 );

/** この投稿にふさわしいURLの後半（＝案件番号） */
function ymkrf_voice_make_slug( $post_id ) {

	/* 案件番号が2つ以上あるとき（「2606-0457,2609-0227」）は、
	   いちばん最初のものだけをURLに使います。
	   これまでは記号を消すだけだったので、
	   /voice/bathroom/2606-04572609-0227/ という読めないURLになっていました。
	   （2026/10/12 修正。施工事例のほうは、もともと最初の1つを使っています） */
	$list = function_exists( 'ymkrf_case_no_list' ) ? ymkrf_case_no_list( $post_id ) : array();
	$raw  = $list ? $list[0] : (string) get_post_meta( $post_id, '_ymkrf_case_no', true );

	$no = strtolower( preg_replace( '/[^0-9A-Za-z-]/', '', (string) $raw ) );
	if ( $no !== '' ) return $no;

	/* 案件番号が無いものは、通し番号（001、002 …）を使います。
	   そのままにすると、URLが日本語のままになってしまうためです。
	   （2026/09/16 ユーザー指摘
	     「/voice/toilet/トイレリフォームのお客様の声-7/ とかあるけど」） */
	$seq = (string) get_post_meta( $post_id, '_ymkrf_noseq', true );
	return ( $seq !== '' ) ? $seq : '';
}

/**
 * 案件番号が無いお客様の声に、通し番号（001、002 …）を振ります。
 * 写真のファイル名（voice/001.jpg）と同じ番号になるよう、
 * スキャン日の古い順に付けます。
 */
if ( ! function_exists( 'ymkrf_voice_next_noseq' ) ) :
function ymkrf_voice_next_noseq() {
	global $wpdb;
	$max = (int) $wpdb->get_var(
		"SELECT MAX( CAST( meta_value AS UNSIGNED ) )
		   FROM {$wpdb->postmeta} WHERE meta_key = '_ymkrf_noseq'"
	);
	return sprintf( '%03d', $max + 1 );
}
endif;

/* あたらしく登録したときにも、番号が無ければ振ります */
add_action( 'save_post_ymkrf_voice', function ( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) return;

	$case = trim( (string) get_post_meta( $post_id, '_ymkrf_case_no', true ) );
	$seq  = trim( (string) get_post_meta( $post_id, '_ymkrf_noseq', true ) );

	if ( $case !== '' ) {
		/* あとから案件番号を入れたら、通し番号は外します */
		if ( $seq !== '' ) delete_post_meta( $post_id, '_ymkrf_noseq' );
		return;
	}
	if ( $seq === '' ) update_post_meta( $post_id, '_ymkrf_noseq', ymkrf_voice_next_noseq() );
}, 28 );

/* すでにあるぶんに、スキャン日の古い順で1回だけ振ります
   （スキャン日をそろえ終わってから走ります） */
add_action( 'admin_init', function () {

	if ( get_option( 'ymkrf_voice_noseq_done' ) === '1' ) return;
	if ( get_option( 'ymkrf_voice_scandate_done' ) !== '1' ) return;   /* 先にスキャン日 */

	global $wpdb;

	$rows = $wpdb->get_results(
		"SELECT p.ID AS id, COALESCE( sd.meta_value, '99999999' ) AS d
		   FROM {$wpdb->posts} p
		   LEFT JOIN {$wpdb->postmeta} cn
		          ON cn.post_id = p.ID AND cn.meta_key = '_ymkrf_case_no'
		   LEFT JOIN {$wpdb->postmeta} sd
		          ON sd.post_id = p.ID AND sd.meta_key = '_ymkrf_scan_date'
		   LEFT JOIN {$wpdb->postmeta} ns
		          ON ns.post_id = p.ID AND ns.meta_key = '_ymkrf_noseq'
		  WHERE p.post_type = 'ymkrf_voice'
		    AND p.post_status <> 'trash'
		    AND COALESCE( cn.meta_value, '' ) = ''
		    AND ns.meta_id IS NULL
		  ORDER BY d ASC, p.ID ASC"
	);

	if ( ! $rows ) { update_option( 'ymkrf_voice_noseq_done', '1', false ); return; }

	$n = 0;
	foreach ( $rows as $r ) {
		$n++;
		update_post_meta( (int) $r->id, '_ymkrf_noseq', sprintf( '%03d', $n ) );

		/* URLも、その場でそろえておきます */
		$p = get_post( (int) $r->id );
		if ( $p ) {
			wp_update_post( array(
				'ID'        => (int) $r->id,
				'post_name' => wp_unique_post_slug( sprintf( '%03d', $n ), (int) $r->id,
				                                    $p->post_status, $p->post_type, 0 ),
			) );
		}
	}

	update_option( 'ymkrf_voice_noseq_done', '1', false );
}, 32 );

/**
 * 保存のたびにURLの後半を、案件番号にそろえます。
 * （案件番号が入っていないあいだは、触りません）
 */
add_action( 'save_post_ymkrf_voice', function ( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( wp_is_post_revision( $post_id ) ) return;

	$want = ymkrf_voice_make_slug( $post_id );
	if ( $want === '' ) return;

	$p = get_post( $post_id );
	if ( ! $p ) return;
	$now = rawurldecode( (string) $p->post_name );

	/* すでに案件番号だけのURLになっていれば、そのままにします
	   （2607-0389 や、重なったときの 2607-0389-2 を含みます） */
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


/* --- (1-1) 投稿の題名 --------------------------------------------
   ワードプレスの題名欄と、ページに出る大見出しを同じにします。

     金沢市｜オイルタンクのリフォーム
     └市・町┘ └ 工事の内容 ─────┘

   保存するたびに、いまの「お客様（市・町）」に合わせて組み立て直します。
   工事の内容の部分（｜より右）は、手で書きかえていただけます。
   ------------------------------------------------------------- */

/**
 * 工事箇所から、題名の「工事の内容」の部分を作ります。
 *   例）キッチン・その他 → キッチンリフォームのお客様の声
 * 「その他」は検索されない言葉なので、題名には使いません。
 */
function ymkrf_voice_title_from_parts( $post_id, $use_other = true ) {
	$ps = ymkrf_voice_meta_array( $post_id, '_ymkrf_parts' );

	/* 「その他」に中身の言葉（例：洗濯機カラン交換）が入っていれば、それを題名に使います
	   （2026/12/03 ユーザー「タイトルも変更にならない」）。空なら、これまでどおり外します。 */
	$other = $use_other ? trim( (string) get_post_meta( $post_id, '_ymkrf_parts_other', true ) ) : '';
	$out = array();
	foreach ( $ps as $p ) {
		if ( $p === 'その他' ) { if ( $other !== '' ) $out[] = $other; continue; }
		$out[] = $p;
	}
	$ps = array_values( array_unique( $out ) );
	if ( ! $ps ) return 'リフォームのお客様の声';

	$name = implode( '・', array_slice( $ps, 0, 2 ) );

	/* 「修理・小工事」「改装・内装」と、その他に書いた言葉は、それだけで意味が通るので
	   うしろに「リフォーム」を足しません */
	$asis = array( '修理・小工事', '改装・内装' );
	if ( in_array( $ps[0], $asis, true ) || ( $other !== '' && $ps[0] === $other ) ) return $name . 'のお客様の声';

	return $name . 'リフォームのお客様の声';
}

/** 題名から「工事の内容」の部分だけを取り出します */
function ymkrf_voice_title_body( $title ) {
	$t = (string) $title;
	$t = preg_replace( '/^お客様の声[\s　]*/u', '', $t );
	if ( strpos( $t, '｜' ) !== false ) {
		$p = explode( '｜', $t, 2 );
		$t = $p[1];
	}
	return trim( $t );
}

/** 一覧や関連リンクで使う、短い題名（例：オイルタンクのリフォーム） */
function ymkrf_voice_short_title( $post_id ) {
	return ymkrf_voice_title_body( get_post_field( 'post_title', $post_id ) );
}

add_action( 'save_post_ymkrf_voice', function ( $post_id ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
	if ( wp_is_post_revision( $post_id ) ) return;

	$p = get_post( $post_id );
	if ( ! $p ) return;
	$now = (string) $p->post_title;

	$body = ymkrf_voice_title_body( $now );
	$auto = ymkrf_voice_title_from_parts( $post_id );

	/* 題名がまだ自動で付けたままなら、工事箇所（その他の言葉もふくむ）に合わせて付け直します。
	   手で書きかえた題名は、そのまま残します（2026/12/03）。
	   「自動のまま」かどうかは、前に自動で付けた言葉（_ymkrf_title_auto）と同じかで見ます。
	   まだ控えがないものは、「…のお客様の声」で終わっていれば自動とみなします。 */
	$prev = (string) get_post_meta( $post_id, '_ymkrf_title_auto', true );
	$is_auto = ( $body === '' )
		|| ( $prev !== '' && $body === $prev )
		|| ( $prev === '' && preg_match( '/のお客様の声$/u', $body ) )
		|| $body === ymkrf_voice_title_from_parts( $post_id, false );
	if ( $is_auto ) {
		$body = $auto;
		update_post_meta( $post_id, '_ymkrf_title_auto', $auto );
	}

	$city = trim( (string) get_post_meta( $post_id, '_ymkrf_city', true ) );
	$want = ( $city !== '' ? $city . '｜' : '' ) . $body;
	if ( $want === $now ) return;

	/* ★無名の関数なので __FUNCTION__ が使えません（2026/09/16 不具合を修正） */
	static $busy = false;
	if ( $busy ) return;
	$busy = true;
	wp_update_post( array( 'ID' => $post_id, 'post_title' => $want ) );
	$busy = false;
}, 25 );



/* すでに登録ずみの題名も、1回だけそろえます
   （数字を上げると、もう一度だけ実行されます） */
add_action( 'admin_init', function () {
	if ( get_option( 'ymkrf_voice_title_ver' ) === '3' ) return;

	$ids = get_posts( array(
		'post_type' => 'ymkrf_voice', 'posts_per_page' => -1,
		'fields' => 'ids', 'post_status' => 'any',
	) );
	foreach ( (array) $ids as $id ) {
		$p = get_post( $id );
		if ( ! $p ) continue;
		/* 今回は工事箇所から作り直します（「その他」を題名から外すため） */
		$body = ymkrf_voice_title_from_parts( $id );
		$city = trim( (string) get_post_meta( $id, '_ymkrf_city', true ) );
		$want = ( $city !== '' ? $city . '｜' : '' ) . $body;
		if ( $want !== $p->post_title ) {
			wp_update_post( array( 'ID' => $id, 'post_title' => $want ) );
		}
	}
	update_option( 'ymkrf_voice_title_ver', '3' );
}, 21 );

/**
 * すでに登録ずみのお客様の声のURLを、1回だけ新しい形にそろえます。
 * 前のURLは自動で控えが残るので、古いリンクで来られた方も
 * 新しいページへご案内できます。
 * （数字を上げると、もう一度だけ実行されます）
 */
add_action( 'admin_init', function () {
	/* '2' → '3'（2026/10/12）
	   案件番号を2つ入れたページのURLが
	   /voice/bathroom/2606-04572609-0227/ のようにつながっていたので、
	   もう一度だけ付け直します。前のURLは控えが残り、
	   古いリンクからでも新しいページへご案内できます。 */
	if ( get_option( 'ymkrf_voice_url_ver' ) === '3' ) return;

	$ids = get_posts( array(
		'post_type' => 'ymkrf_voice', 'posts_per_page' => -1,
		'fields' => 'ids', 'post_status' => 'any',
	) );
	foreach ( (array) $ids as $id ) {
		$want = ymkrf_voice_make_slug( $id );
		if ( $want === '' ) continue;
		$p = get_post( $id );
		if ( ! $p ) continue;
		$now = rawurldecode( (string) $p->post_name );
		if ( preg_match( '/^' . preg_quote( $want, '/' ) . '(-[0-9]+)?$/', $now ) ) continue;
		wp_update_post( array(
			'ID'        => $id,
			'post_name' => wp_unique_post_slug( $want, $id, $p->post_status, $p->post_type, 0 ),
		) );
	}
	update_option( 'ymkrf_voice_url_ver', '3' );
}, 20 );


/* --- (1-2) 工事箇所ごとの一覧（/voice/oiltank/） ----------------
   /voice/oiltank/ というURLのルールは、ワードプレスが
   「1件のページ」のルールを作るときに、いっしょに作ってくれます。
   ただ、そのままだと「どの投稿タイプの一覧か」が伝わらないので、
   ここで「お客様の声の一覧です」と足しています。
   ------------------------------------------------------------- */

add_filter( 'request', function ( $qv ) {
	if ( ! isset( $qv['ymkrf_vpart'] ) || $qv['ymkrf_vpart'] === '' ) return $qv;

	/* 1件のページ（/voice/oiltank/2607-0389/）のときは、そのままにします */
	if ( isset( $qv['ymkrf_voice'] ) || isset( $qv['name'] ) || isset( $qv['attachment'] ) ) return $qv;

	$qv['post_type'] = 'ymkrf_voice';
	return $qv;
} );

/* --- (1-3) 地域ごとの一覧（/voice/area/kanazawa/） ----------------
   「金沢市 リフォーム 口コミ」のような検索の受け皿になるページです。
   1件ごとのページのURLに市の名前を入れるより、
   こうしてまとまったページを作るほうが検索に強くなります。
   ------------------------------------------------------------- */

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'ymkrf_varea';
	return $vars;
} );

add_action( 'init', function () {
	/* 2ページ目から先 */
	add_rewrite_rule(
		'^voice/area/([a-z0-9-]+)/page/([0-9]+)/?$',
		'index.php?post_type=ymkrf_voice&ymkrf_varea=$matches[1]&paged=$matches[2]',
		'top'
	);
	/* 1ページ目（1件ページのルールより先に見てほしいので top） */
	add_rewrite_rule(
		'^voice/area/([a-z0-9-]+)/?$',
		'index.php?post_type=ymkrf_voice&ymkrf_varea=$matches[1]',
		'top'
	);
	/* 工事箇所ごとの一覧の2ページ目から先（/voice/toilet/page/2/）。
	   2026/11/03 点検で 404 になっていたので足しました
	   （「page」が1件のページの名前とまちがえられていた） */
	add_rewrite_rule(
		'^voice/([a-z0-9-]+)/page/([0-9]+)/?$',
		'index.php?post_type=ymkrf_voice&ymkrf_vpart=$matches[1]&paged=$matches[2]',
		'top'
	);
}, 5 );

/* 上のURLを WordPress に覚えさせます（1回だけ） */
add_action( 'init', function () {
	if ( get_option( 'ymkrf_voice_page_rule_v1' ) === '1' ) return;
	flush_rewrite_rules( false );
	update_option( 'ymkrf_voice_page_rule_v1', '1', false );
}, 120 );

/** ローマ字 → 市町（例：kanazawa → 金沢市） */
function ymkrf_voice_city_from_roman( $roman ) {
	$map = array_flip( ymkrf_voice_city_roman() );
	$roman = strtolower( (string) $roman );
	return isset( $map[ $roman ] ) ? $map[ $roman ] : '';
}

/* ==========================================================
   工事箇所と地域を「両方いっぺんに」しぼり込むための部品
   ==========================================================
   URLの形
     /voice/                        … ぜんぶ
     /voice/kitchen/                … 工事箇所だけ
     /voice/area/kanazawa/          … 地域だけ
     /voice/kitchen/?area=kanazawa  … 両方
   工事箇所と地域の両方をえらんだときは、工事箇所をURLの道に、
   地域を ?area= に置きます（どちらか一方だけのURLは今までどおりです）。
   ========================================================== */

/** いまえらばれている工事箇所（英字）。無ければ空 */
function ymkrf_voice_sel_part() {
	$r = (string) get_query_var( 'ymkrf_vpart' );
	if ( $r === '' && isset( $_GET['part'] ) ) $r = sanitize_key( wp_unslash( $_GET['part'] ) );
	return ( $r !== '' && ymkrf_voice_part_from_roman( $r ) !== '' ) ? $r : '';
}

/** いまえらばれている地域（英字）。無ければ空 */
function ymkrf_voice_sel_area() {
	$r = (string) get_query_var( 'ymkrf_varea' );
	if ( $r === '' && isset( $_GET['area'] ) ) $r = sanitize_key( wp_unslash( $_GET['area'] ) );
	return ( $r !== '' && ymkrf_voice_city_from_roman( $r ) !== '' ) ? $r : '';
}

/** 工事箇所と地域の組み合わせから、一覧のURLを作ります */
function ymkrf_voice_url( $part_roman = '', $area_roman = '' ) {
	$part = (string) $part_roman;
	$area = (string) $area_roman;
	if ( $part !== '' && $area !== '' ) {
		return add_query_arg( 'area', rawurlencode( $area ),
			home_url( '/voice/' . rawurlencode( $part ) . '/' ) );
	}
	if ( $part !== '' ) return home_url( '/voice/' . rawurlencode( $part ) . '/' );
	if ( $area !== '' ) return home_url( '/voice/area/' . rawurlencode( $area ) . '/' );
	return home_url( '/voice/' );
}

/** しぼり込みに当てはまる記事の番号。$part / $city は日本語で渡します */
function ymkrf_voice_filter_ids( $part = '', $city = '' ) {
	$args = array(
		'post_type'      => 'ymkrf_voice',
		'post_status'    => 'publish',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	);
	$mq = array( 'relation' => 'AND' );
	if ( $part !== '' ) $mq[] = array( 'key' => '_ymkrf_parts', 'value' => $part, 'compare' => 'LIKE' );
	if ( $city !== '' ) $mq[] = array( 'key' => '_ymkrf_city',  'value' => $city, 'compare' => '=' );
	if ( count( $mq ) > 1 ) $args['meta_query'] = $mq;
	return get_posts( $args );
}


/** いま見ている一覧の市町（日本語）。ふつうの一覧のときは空です */
function ymkrf_voice_current_city() {
	$r = ymkrf_voice_sel_area();
	return $r ? ymkrf_voice_city_from_roman( $r ) : '';
}

/** 地域ごとの一覧のURL（例：/voice/area/kanazawa/） */
function ymkrf_voice_area_url( $roman ) {
	return home_url( '/voice/area/' . rawurlencode( $roman ) . '/' );
}

/**
 * 市町ごとの件数。
 * 返るのは array( '金沢市' => array( 'roman' => 'kanazawa', 'count' => 3 ), … )
 */
function ymkrf_voice_area_counts( $part = '' ) {
	$ids = ymkrf_voice_filter_ids( $part, '' );
	$cmap = ymkrf_voice_city_roman();
	$out  = array();
	foreach ( (array) $ids as $id ) {
		$c = trim( (string) get_post_meta( $id, '_ymkrf_city', true ) );
		if ( $c === '' || ! isset( $cmap[ $c ] ) ) continue;
		if ( ! isset( $out[ $c ] ) ) $out[ $c ] = array( 'roman' => $cmap[ $c ], 'count' => 0 );
		$out[ $c ]['count']++;
	}
	uasort( $out, function ( $a, $b ) { return $b['count'] - $a['count']; } );
	return $out;
}

/** いま見ている一覧の工事箇所（日本語）。ふつうの一覧のときは空です */
function ymkrf_voice_current_part() {
	$roman = ymkrf_voice_sel_part();
	if ( ! $roman ) return '';
	return ymkrf_voice_part_from_roman( $roman );
}

/* 一覧を、その工事箇所のものだけにしぼります */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) return;
	if ( ! $q->is_post_type_archive( 'ymkrf_voice' ) ) return;

	/* 1ページに出す件数。3列ならびに合わせて12件ずつにします。
	   13件目からは自動で2ページ目になります（下に「前へ／次へ」が出ます）。 */
	$q->set( 'posts_per_page', 12 );

	/* 工事箇所と地域を、両方いっぺんにしぼり込めます。
	   道の部分（/voice/kitchen/ や /voice/area/kanazawa/）と
	   ?part= ?area= の両方を見ます。 */
	$part = ymkrf_voice_part_from_roman( ymkrf_voice_sel_part() );
	$city = ymkrf_voice_city_from_roman( ymkrf_voice_sel_area() );

	$mq = array( 'relation' => 'AND' );
	if ( $part !== '' ) $mq[] = array( 'key' => '_ymkrf_parts', 'value' => $part, 'compare' => 'LIKE' );
	if ( $city !== '' ) $mq[] = array( 'key' => '_ymkrf_city',  'value' => $city, 'compare' => '=' );
	if ( count( $mq ) > 1 ) $q->set( 'meta_query', $mq );
} );

/* サイトのお客様の声の一覧は、案件番号の新しい順にします（施工事例と同じ決まり）
   （2026/12/21 ユーザー「お客様にも直近順と分かるように」→ 一覧に「直近のお客様の声はこちら」を入れるため、
     登録日の順から案件番号の順に変えました）
   ・案件番号のはじめの4けた＝西暦の下2けた＋月（例 2612-0057 ＝ 2026年12月）。大きい順＝新しい順
   ・正しい形（4けた-4けた・月が01〜12）でないもの、番号がないものは、いちばんうしろ
   ・同じ並びの中は、登録日の新しい順
   ※ダッシュボードの一覧の並び（上の posts_clauses）は変えていません */
add_filter( 'posts_clauses', function ( $c, $q ) {
	if ( is_admin() || ! $q->is_main_query() ) return $c;
	if ( ! $q->is_post_type_archive( 'ymkrf_voice' ) ) return $c;
	global $wpdb;
	if ( strpos( $c['join'], 'yvcase' ) === false ) {
		$c['join'] .= " LEFT JOIN {$wpdb->postmeta} AS yvcase ON ( yvcase.post_id = {$wpdb->posts}.ID AND yvcase.meta_key = '_ymkrf_case_no' ) ";
	}
	$ok = "( COALESCE( yvcase.meta_value, '' ) REGEXP '^[0-9]{2}(0[1-9]|1[0-2])-[0-9]{4}([^0-9-]|$)' )";
	$c['orderby'] = "{$ok} DESC, LEFT( COALESCE( yvcase.meta_value, '' ), 9 ) DESC, {$wpdb->posts}.post_date DESC";
	return $c;
}, 30, 2 );

/* 知らない市町のURLは、見つかりませんでした（404）にします */
add_action( 'template_redirect', function () {
	if ( ! is_post_type_archive( 'ymkrf_voice' ) ) return;
	$r = (string) get_query_var( 'ymkrf_varea' );
	if ( $r === '' ) return;
	if ( ymkrf_voice_city_from_roman( $r ) !== '' ) return;

	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
} );

/**
 * 前のURL（/voice/kanazawa-oiltank-2607-0389/ など）で来られた方を、
 * 新しいURLへご案内します（301＝ずっとこちら、という合図）。
 * 知らない工事箇所のURLは、見つかりませんでした（404）にします。
 */
add_action( 'template_redirect', function () {
	if ( ! is_post_type_archive( 'ymkrf_voice' ) ) return;

	$roman = (string) get_query_var( 'ymkrf_vpart' );
	if ( $roman === '' ) return;                                  /* ふつうの一覧 */
	if ( ymkrf_voice_part_from_roman( $roman ) !== '' ) return;   /* 正しい工事箇所 */

	$id = 0;

	/* いまのURL／前のURLで、そのままさがします */
	foreach ( array(
		array( 'name'       => $roman ),
		array( 'meta_key'   => '_wp_old_slug', 'meta_value' => $roman ),
	) as $args ) {
		if ( $id ) break;
		$hit = get_posts( array_merge( $args, array(
			'post_type' => 'ymkrf_voice', 'posts_per_page' => 1, 'fields' => 'ids',
		) ) );
		if ( $hit ) $id = (int) $hit[0];
	}

	/* それでも見つからなければ、末尾の案件番号でさがします
	   （kanazawa-oiltank-2607-0389 → 2607-0389） */
	if ( ! $id && preg_match( '/(\d{4})-?(\d{4})$/', $roman, $m ) ) {
		foreach ( array( $m[1] . '-' . $m[2], $m[1] . $m[2] ) as $no ) {
			if ( $id ) break;
			$hit = get_posts( array(
				'post_type' => 'ymkrf_voice', 'posts_per_page' => 1, 'fields' => 'ids',
				'meta_key'  => '_ymkrf_case_no', 'meta_value' => $no,
			) );
			if ( $hit ) $id = (int) $hit[0];
		}
	}

	if ( $id ) {
		wp_safe_redirect( get_permalink( $id ), 301 );
		exit;
	}

	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
} );

/**
 * 工事箇所ごとの件数。
 * 一覧ページの「箇所でさがす」ボタンに使います。
 * 返るのは array( 'オイルタンク' => array( 'roman' => 'oiltank', 'count' => 3 ), … )
 */
function ymkrf_voice_part_counts( $city = '' ) {
	$ids = ymkrf_voice_filter_ids( '', $city );
	$pmap = ymkrf_voice_part_roman();
	$out  = array();
	foreach ( (array) $ids as $id ) {
		foreach ( ymkrf_voice_meta_array( $id, '_ymkrf_parts' ) as $p ) {
			if ( ! isset( $pmap[ $p ] ) ) continue;
			if ( ! isset( $out[ $p ] ) ) $out[ $p ] = array( 'roman' => $pmap[ $p ], 'count' => 0 );
			$out[ $p ]['count']++;
		}
	}
	/* 多い順に */
	uasort( $out, function ( $a, $b ) { return $b['count'] - $a['count']; } );
	return $out;
}

/** 工事箇所ごとの一覧のURL（例：/voice/oiltank/） */
function ymkrf_voice_part_url( $roman ) {
	return home_url( '/voice/' . rawurlencode( $roman ) . '/' );
}


/* --- (2) 題名・説明文 ------------------------------------------
   ページごとに違う文にします。
   ------------------------------------------------------------- */

/* 工事箇所ごと・地域ごとの一覧の題名 */
add_filter( 'document_title_parts', function ( $parts ) {
	if ( ! is_post_type_archive( 'ymkrf_voice' ) ) return $parts;

	$city = ymkrf_voice_current_city();
	if ( $city !== '' ) {
		$parts['title'] = $city . 'のリフォーム｜お客様の声・口コミ';
		return $parts;
	}

	$part = ymkrf_voice_current_part();
	if ( $part === '' ) return $parts;
	$parts['title'] = $part . 'リフォームのお客様の声・口コミ';
	return $parts;
}, 20 );

/* ブラウザのタブと検索結果に出る題名 */
add_filter( 'document_title_parts', function ( $parts ) {
	if ( ! is_singular( 'ymkrf_voice' ) ) return $parts;
	$id = get_the_ID();

	$p    = ymkrf_voice_meta_array( $id, '_ymkrf_parts' );
	$p    = array_values( array_filter( $p, function ( $v ) { return $v !== 'その他'; } ) );
	$cust = ymkrf_voice_customer_label( $id );
	$shop = ymkrf_voice_shop_name( $id );
	$sc   = ymkrf_voice_score( $id );

	$t = ( $p ? implode( '・', array_slice( $p, 0, 2 ) ) . 'のリフォーム' : 'リフォーム' );
	if ( $cust ) $t .= '｜' . $cust . 'の口コミ';
	if ( $sc )   $t .= '（満足度' . $sc . '点）';
	if ( $shop ) $t .= '｜' . $shop;

	$parts['title'] = $t;
	return $parts;
}, 20 );

/* 検索結果の説明文（お客様のことばを先頭に置きます） */
add_action( 'wp_head', function () {
	if ( ! is_singular( 'ymkrf_voice' ) ) return;
	$id = get_the_ID();

	$c = trim( (string) get_post_meta( $id, '_ymkrf_comment', true ) );
	if ( $c === '' ) $c = trim( (string) get_post_meta( $id, '_ymkrf_after', true ) );
	if ( $c === '' ) $c = trim( (string) get_post_meta( $id, '_ymkrf_trouble', true ) );

	$head = array();
	$cust = ymkrf_voice_customer_label( $id );
	$p    = ymkrf_voice_meta_array( $id, '_ymkrf_parts' );
	if ( $cust ) $head[] = $cust;
	if ( $p )    $head[] = implode( '・', $p ) . 'のリフォーム';
	$sc = ymkrf_voice_score( $id );
	if ( $sc ) $head[] = '満足度' . $sc . '点';

	$desc = implode( '／', $head );
	if ( $c !== '' ) $desc .= '。「' . $c . '」';
	$desc .= '　工事後にいただいたアンケート「仕事の通信簿」の実物も掲載しています。';

	echo '<meta name="description" content="' . esc_attr( mb_strimwidth( $desc, 0, 240, '…', 'UTF-8' ) ) . '">' . "\n";

	/* お客様の声であることを、検索エンジンにも伝えます。
	   ※自社サイトに載せた自社へのレビューには、Googleは星マークを出しません。
	     それでも「1件ずつ違うページ」だと伝わるので入れています。 */
	$data = array(
		'@context' => 'https://schema.org',
		'@type'    => 'Review',
		'itemReviewed' => array(
			'@type' => 'LocalBusiness',
			'name'  => 'リフォームヤマキシ（株式会社山岸）' . ( ymkrf_voice_shop_name( $id ) ? '　' . ymkrf_voice_shop_name( $id ) : '' ),
		),
		'author'   => array( '@type' => 'Person', 'name' => ( $cust ? $cust : 'お客様' ) ),
		'datePublished' => get_the_date( 'Y-m-d', $id ),
	);
	if ( $sc ) $data['reviewRating'] = array(
		'@type' => 'Rating', 'ratingValue' => round( $sc / 20, 1 ), 'bestRating' => 5, 'worstRating' => 1,
	);
	if ( $c !== '' ) $data['reviewBody'] = $c;
	echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
}, 5 );


/* --- (3) ページごとに違う関連リンク ----------------------------
   同じ工事箇所の声・同じ店舗の声を出します。
   ページごとに中身が変わるので、似たページになりにくくなります。
   ------------------------------------------------------------- */
function ymkrf_voice_related( $post_id, $num = 4 ) {
	$parts = ymkrf_voice_meta_array( $post_id, '_ymkrf_parts' );
	$shop  = (string) get_post_meta( $post_id, '_ymkrf_shop', true );

	$args = array(
		'post_type'      => 'ymkrf_voice',
		'posts_per_page' => $num,
		'post__not_in'   => array( $post_id ),
		'orderby'        => 'rand',
	);
	$out = array();

	/* ★満足度が入っているお客様を、先にさがします
	   （2026/09/29 ユーザー指示「★の評価表示できない？」）

	   古い取り込みぶんには、満足度が1つも入っていない方がいます。
	   その方を出すと、カードに★が出せません。
	   まず満足度のある方からさがし、足りないぶんだけ、
	   これまでどおりのさがし方でおぎないます。 */
	$scored = array( 'key' => '_ymkrf_score', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC' );

	if ( $parts ) {
		$a = $args;
		$a['meta_query'] = array(
			'relation' => 'AND',
			array( 'key' => '_ymkrf_parts', 'value' => $parts[0], 'compare' => 'LIKE' ),
			$scored,
		);
		$out = get_posts( $a );
	}

	/* 満足度のある方だけでは足りないときは、これまでどおり */
	if ( $parts && count( $out ) < $num ) {
		$a = $args;
		$a['posts_per_page'] = $num - count( $out );
		$a['post__not_in']   = array_merge( array( $post_id ), wp_list_pluck( $out, 'ID' ) );
		$a['meta_query'] = array( array( 'key' => '_ymkrf_parts', 'value' => $parts[0], 'compare' => 'LIKE' ) );
		$out = array_merge( $out, get_posts( $a ) );
	}
	if ( count( $out ) < $num && $shop !== '' ) {
		$a = $args;
		$a['posts_per_page'] = $num - count( $out );
		$a['post__not_in']   = array_merge( array( $post_id ), wp_list_pluck( $out, 'ID' ) );
		$a['meta_query']     = array( array( 'key' => '_ymkrf_shop', 'value' => $shop ) );
		$out = array_merge( $out, get_posts( $a ) );
	}
	if ( count( $out ) < $num ) {
		$a = $args;
		$a['posts_per_page'] = $num - count( $out );
		$a['post__not_in']   = array_merge( array( $post_id ), wp_list_pluck( $out, 'ID' ) );
		$out = array_merge( $out, get_posts( $a ) );
	}
	return $out;
}


/* ============================================================
   6. 手書きの文字起こし（Google Cloud Vision）

   アンケートの手書き部分を、自動で文字にします。
   チェック欄の読み取りとちがい、こちらは外部のサービスを使います。

   ■ 使うために必要なこと
     1. Google Cloud で「Cloud Vision API」を有効にする
     2. APIキーを作る
     3. 管理画面「お客様の声 → 文字起こしの設定」にそのキーを貼る

   ■ 費用の目安
     1枚あたり1回ぶんとして数えられます。1件のアンケートで3〜4枚使います。
     月1000枚までは無料枠、それ以降は1000枚あたり数百円程度です。
     （正確な金額はGoogleの料金表をご確認ください）

   ■ 安全のために
     APIキーはサーバーの中だけで使います。ブラウザには送りません。
     画像は文字起こしのためだけにGoogleへ送られ、こちらには保存されません。

   ■ 大事なこと
     手書きの読み取りは、かならず間違いが混ざります。
     切り抜き画像を横に出していますので、**保存前に必ず目で確かめてください。**
   ============================================================ */

define( 'YMKRF_VISION_OPT',     'ymkrf_vision_key' );   /* APIキー */
define( 'YMKRF_VISION_CAP_OPT', 'ymkrf_vision_cap' );   /* 1か月の上限（枚） */
define( 'YMKRF_VISION_USE_OPT', 'ymkrf_vision_use' );   /* 今月の枚数 */

/* ------------------------------------------------------------------
   お金がかからないようにする安全装置

   Google は「1か月に1000枚まで無料」です。
   ここでは、その手前（はじめは950枚）で自動的に止めます。
   上限に達したら、それ以上は Google に送りません。
   翌月になると、枚数は自動で0に戻ります。
   ------------------------------------------------------------------ */

/** 1か月の上限（枚）。0にすると自動の文字起こしを完全に止めます */
function ymkrf_vision_cap() {
	$v = get_option( YMKRF_VISION_CAP_OPT, '' );
	if ( $v === '' ) return 950;
	return max( 0, (int) $v );
}

/** いまの年月（サイトの時計） */
function ymkrf_vision_month() {
	return function_exists( 'wp_date' ) ? wp_date( 'Y-m' ) : date_i18n( 'Y-m' );
}

/** 今月すでに送った枚数 */
function ymkrf_vision_used() {
	$u = get_option( YMKRF_VISION_USE_OPT, array() );
	if ( ! is_array( $u ) || ! isset( $u['ym'] ) || $u['ym'] !== ymkrf_vision_month() ) return 0;
	return (int) $u['n'];
}

/** 今月ののこり枚数 */
function ymkrf_vision_left() {
	return max( 0, ymkrf_vision_cap() - ymkrf_vision_used() );
}

/** 送った枚数を足します */
function ymkrf_vision_add( $n ) {
	update_option( YMKRF_VISION_USE_OPT, array(
		'ym' => ymkrf_vision_month(),
		'n'  => ymkrf_vision_used() + max( 0, (int) $n ),
	), false );
}

/* --- 設定ページ --- */
add_action( 'admin_menu', function () {
	add_submenu_page(
		'edit.php?post_type=ymkrf_voice',
		'文字起こしの設定', '文字起こしの設定',
		'manage_options', 'ymkrf-voice-ocr', 'ymkrf_voice_ocr_page'
	);
} );

function ymkrf_voice_ocr_page() {
	if ( ! current_user_can( 'manage_options' ) ) return;

	if ( isset( $_POST['ymkrf_vision_nonce'] ) && wp_verify_nonce( $_POST['ymkrf_vision_nonce'], 'ymkrf_vision' ) ) {

		/* 上限（枚／月） */
		if ( isset( $_POST['ymkrf_vision_cap'] ) ) {
			update_option( YMKRF_VISION_CAP_OPT, max( 0, (int) $_POST['ymkrf_vision_cap'] ) );
		}

		/* 今月の枚数を0に戻す */
		if ( isset( $_POST['ymkrf_vision_reset'] ) ) {
			delete_option( YMKRF_VISION_USE_OPT );
			echo '<div class="notice notice-success"><p>今月の枚数を0に戻しました。</p></div>';
		}

		/* キーを消す */
		if ( isset( $_POST['ymkrf_vision_clear'] ) ) {
			delete_option( YMKRF_VISION_OPT );
			echo '<div class="notice notice-success"><p>キーを消しました。自動の文字起こしは止まっています。</p></div>';

		} elseif ( isset( $_POST['ymkrf_vision_key'] ) ) {
			$key = trim( sanitize_text_field( $_POST['ymkrf_vision_key'] ) );
			if ( $key === '' ) {
				/* 空のときは、いまのキーをそのまま残します */
				echo '<div class="notice notice-success"><p>保存しました。</p></div>';
			} elseif ( preg_match( '/^[A-Za-z0-9_\-]{20,}$/', $key ) ) {
				update_option( YMKRF_VISION_OPT, $key );
				echo '<div class="notice notice-success"><p>保存しました。</p></div>';
			} else {
				echo '<div class="notice notice-error"><p>キーの形が正しくないようです。もう一度ご確認ください。</p></div>';
			}
		}
	}
	$cur  = (string) get_option( YMKRF_VISION_OPT, '' );
	$mask = $cur === '' ? '' : substr( $cur, 0, 4 ) . str_repeat( '•', max( 8, strlen( $cur ) - 8 ) ) . substr( $cur, -4 );
	$cap  = ymkrf_vision_cap();
	$used = ymkrf_vision_used();
	$left = ymkrf_vision_left();
	?>
	<div class="wrap">
	  <h1>手書きの文字起こしの設定</h1>

	  <p>アンケートの手書き部分を、自動で文字にする機能です。<br>
	     設定しなくても、これまでどおり手で打ち込めます。<b>使いたいときだけ設定してください。</b></p>

	  <?php if ( $cur !== '' ) : ?>
	    <p><span class="dashicons dashicons-yes" style="color:#118a3d"></span>
	       <b>設定ずみです。</b>いまのキー：<code><?php echo esc_html( $mask ); ?></code></p>
	  <?php else : ?>
	    <p><span class="dashicons dashicons-info" style="color:#b26a00"></span>
	       まだ設定されていません。いまは手で打ち込む形になっています。</p>
	  <?php endif; ?>

	  <form method="post">
	    <?php wp_nonce_field( 'ymkrf_vision', 'ymkrf_vision_nonce' ); ?>
	    <table class="form-table">
	      <tr>
	        <th><label for="ymkrf_vision_key">APIキー</label></th>
	        <td>
	          <input type="password" id="ymkrf_vision_key" name="ymkrf_vision_key" value=""
	                 class="regular-text" autocomplete="off" placeholder="<?php echo $cur !== '' ? '変更するときだけ入力してください' : 'ここに貼りつけます'; ?>">
	          <p class="description">
	            空のまま保存すると、いまのキーはそのまま残ります。<br>
	            機能を止めたいときは、下の「キーを消す」を押してください。
	          </p>
	        </td>
	      </tr>
	      <tr>
	        <th><label for="ymkrf_vision_cap">1か月の上限（枚）</label></th>
	        <td>
	          <input type="number" id="ymkrf_vision_cap" name="ymkrf_vision_cap" min="0" step="10"
	                 value="<?php echo esc_attr( $cap ); ?>" class="small-text"> 枚 ／ 月
	          <p class="description">
	            <b>お金がかからないようにするための安全装置です。</b><br>
	            Googleは「1か月1000枚まで無料」なので、その手前の <b>950枚</b> をおすすめします。<br>
	            この枚数に達すると、それ以上は<b>自動でGoogleに送らなくなります</b>（手入力に切りかわります）。<br>
	            <b>0</b> にすると、自動の文字起こしを完全に止められます。<br>
	            枚数は毎月1日に自動で0に戻ります。
	          </p>
	        </td>
	      </tr>
	      <tr>
	        <th>今月の枚数</th>
	        <td>
	          <p style="font-size:16px;margin:0">
	            <b><?php echo (int) $used; ?></b> 枚 使用　／　のこり <b><?php echo (int) $left; ?></b> 枚
	            <?php if ( $left === 0 ) : ?>
	              <span style="color:#b26a00;font-weight:700">（上限に達しています。いまは止まっています）</span>
	            <?php endif; ?>
	          </p>
	          <p class="description">
	            アンケート1件につき最大3枚（お悩み・いかがでしたか・メッセージ）を送ります。<br>
	            すでに文字が入っている欄は送らないので、実際はもっと少なくなります。<br>
	            <?php echo (int) floor( $left / 3 ); ?>件ぶんの余裕があります。
	          </p>
	        </td>
	      </tr>
	    </table>
	    <?php submit_button( '保存する' ); ?>
	  </form>

	  <form method="post" style="display:inline-block;margin-right:10px"
	        onsubmit="return confirm('今月の枚数を0に戻します。Google側の実際の枚数は戻りませんのでご注意ください。よろしいですか？');">
	    <?php wp_nonce_field( 'ymkrf_vision', 'ymkrf_vision_nonce' ); ?>
	    <input type="hidden" name="ymkrf_vision_reset" value="1">
	    <?php submit_button( '今月の枚数を0に戻す', 'secondary', 'submit', false ); ?>
	  </form>

	  <?php if ( $cur !== '' ) : ?>
	  <form method="post" style="display:inline-block"
	        onsubmit="return confirm('キーを消すと、自動の文字起こしは止まります。よろしいですか？');">
	    <?php wp_nonce_field( 'ymkrf_vision', 'ymkrf_vision_nonce' ); ?>
	    <input type="hidden" name="ymkrf_vision_clear" value="1">
	    <?php submit_button( 'キーを消す', 'delete', 'submit', false ); ?>
	  </form>
	  <?php endif; ?>

	  <hr>
	  <h2>キーの取りかた</h2>
	  <ol style="max-width:760px;line-height:2">
	    <li>Google Cloud のコンソールで、プロジェクトを選ぶ（なければ作る）</li>
	    <li>「APIとサービス」→「ライブラリ」で <b>Cloud Vision API</b> を有効にする</li>
	    <li>「APIとサービス」→「認証情報」→「認証情報を作成」→「APIキー」</li>
	    <li>できたキーを、<b>Cloud Vision API だけに使えるよう制限</b>しておく（安全のため）</li>
	    <li>そのキーを上の欄に貼って保存</li>
	  </ol>

	  <h2>費用の目安</h2>
	  <p style="max-width:760px;line-height:2">
	    1枚の画像につき1回ぶんとして数えられます。アンケート1件で3〜4枚使います。<br>
	    月1000枚までは無料枠があり、それを超えると1000枚あたり数百円程度です。<br>
	    月100件のアンケートなら、400枚ほどなので<b>無料枠に収まります。</b><br>
	    正確な金額は Google の料金表をご確認ください。
	  </p>

	  <h2 style="color:#b26a00">注意していただきたいこと</h2>
	  <ul style="max-width:760px;line-height:2;list-style:disc;padding-left:1.4em">
	    <li><b>手書きの読み取りは、かならず間違いが混ざります。</b>
	        くずし字や薄い鉛筆は特に苦手です。</li>
	    <li>編集画面には、切り抜いた手書き画像を横に出しています。
	        <b>保存する前に、かならず目で見くらべてください。</b></li>
	    <li>アンケートの画像は、文字起こしのために Google へ送られます。
	        お名前が写っている場合はご注意ください。</li>
	    <li>APIキーはサーバーの中だけで使います。ブラウザには送りません。</li>
	  </ul>
	</div>
	<?php
}

/* --- 文字起こしの実行（サーバー側でGoogleに問い合わせます） --- */
add_action( 'wp_ajax_ymkrf_voice_ocr', function () {
	check_ajax_referer( 'ymkrf_voice_img', 'nonce' );
	if ( ! current_user_can( 'edit_posts' ) ) wp_send_json_error( '権限がありません' );

	$key = (string) get_option( YMKRF_VISION_OPT, '' );
	if ( $key === '' ) wp_send_json_error( 'APIキーが設定されていません' );

	$imgs = isset( $_POST['images'] ) ? (array) $_POST['images'] : array();
	if ( ! $imgs ) wp_send_json_error( '画像がありません' );

	$keys = array(); $reqs = array();
	foreach ( $imgs as $k => $data ) {
		$k = sanitize_key( $k );
		$data = (string) $data;
		if ( strpos( $data, 'data:image/jpeg;base64,' ) !== 0 ) continue;
		$keys[] = $k;
		$reqs[] = array(
			'image'    => array( 'content' => substr( $data, strlen( 'data:image/jpeg;base64,' ) ) ),
			'features' => array( array( 'type' => 'DOCUMENT_TEXT_DETECTION' ) ),
			'imageContext' => array( 'languageHints' => array( 'ja' ) ),
		);
	}
	if ( ! $reqs ) wp_send_json_error( '画像を読み取れませんでした' );

	/* ★安全装置★ 今月の上限をこえるときは、Googleに送りません */
	$cap  = ymkrf_vision_cap();
	$left = ymkrf_vision_left();
	if ( $cap === 0 ) {
		wp_send_json_error( '自動の文字起こしは止めてあります（上限が0枚に設定されています）。手で入力してください。' );
	}
	if ( $left < count( $reqs ) ) {
		wp_send_json_error( sprintf(
			'今月の上限（%d枚）に達したので、自動で止めました。'
			. '使用 %d枚／のこり %d枚。'
			. 'お金がかからないようにするための安全装置です。手で入力してください。',
			$cap, ymkrf_vision_used(), $left
		) );
	}

	$res = wp_remote_post(
		'https://vision.googleapis.com/v1/images:annotate?key=' . rawurlencode( $key ),
		array(
			'timeout' => 45,
			'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
			'body'    => wp_json_encode( array( 'requests' => $reqs ) ),
		)
	);
	if ( is_wp_error( $res ) ) wp_send_json_error( '通信できませんでした：' . $res->get_error_message() );

	$code = wp_remote_retrieve_response_code( $res );
	$body = json_decode( wp_remote_retrieve_body( $res ), true );

	/* Googleが受け取った枚数を数えます（これが料金のもとになります） */
	if ( $code === 200 ) ymkrf_vision_add( count( $reqs ) );

	if ( $code !== 200 ) {
		$msg = isset( $body['error']['message'] ) ? $body['error']['message'] : ( 'エラー ' . $code );
		/* 原因（reason）も出して、何を直せばよいか日本語で添えます（2026/12/03 文字起こしが止まった件） */
		$why = array();
		foreach ( (array) ( isset( $body['error']['details'] ) ? $body['error']['details'] : array() ) as $d ) {
			if ( ! empty( $d['reason'] ) ) $why[] = (string) $d['reason'];
		}
		if ( ! empty( $body['error']['status'] ) ) $why[] = (string) $body['error']['status'];
		$why  = array_values( array_unique( $why ) );
		$hint = '';
		$all  = implode( ' ', $why ) . ' ' . $msg;
		if ( strpos( $all, 'BILLING' ) !== false || stripos( $msg, 'billing' ) !== false ) {
			$hint = 'Google Cloud の「お支払い（請求先アカウント）」が無効になっています。Google Cloud の画面で、このプロジェクトに請求先アカウントがつながっているか確かめてください。';
		} elseif ( strpos( $all, 'SERVICE_DISABLED' ) !== false ) {
			$hint = 'Google Cloud で Cloud Vision API が「無効」になっています。「APIとサービス」→「ライブラリ」→ Cloud Vision API で「有効にする」を押してください。';
		} elseif ( strpos( $all, 'API_KEY_SERVICE_BLOCKED' ) !== false || strpos( $all, 'API_KEY_HTTP_REFERRER_BLOCKED' ) !== false || strpos( $all, 'API_KEY_IP_ADDRESS_BLOCKED' ) !== false ) {
			$hint = 'APIキーの制限で、Cloud Vision API が許可されていません。「APIとサービス」→「認証情報」→ このキー →「APIの制限」で Cloud Vision API にチェックがあるか確かめてください。';
		} elseif ( strpos( $all, 'API_KEY_INVALID' ) !== false || stripos( $msg, 'API key not valid' ) !== false ) {
			$hint = 'APIキーが無効です（消された・作りなおした など）。新しいキーを「文字起こしの設定」に入れてください。';
		} elseif ( strpos( $all, 'PERMISSION_DENIED' ) !== false ) {
			$hint = 'Google Cloud 側で使えない状態です。①Cloud Vision API が有効か ②請求先アカウントがつながっているか ③APIキーの制限 を確かめてください。';
		}
		wp_send_json_error( 'Googleからの返事：' . $msg . ( $why ? '（' . implode( ' / ', $why ) . '）' : '' ) . ( $hint !== '' ? ' ' . $hint : '' ) );
	}

	$out = array();
	foreach ( (array) ( isset( $body['responses'] ) ? $body['responses'] : array() ) as $i => $r ) {
		$k = isset( $keys[ $i ] ) ? $keys[ $i ] : (string) $i;
		$t = isset( $r['fullTextAnnotation']['text'] ) ? $r['fullTextAnnotation']['text'] : '';
		$out[ $k ] = ymkrf_voice_tidy_ocr( $t, $k );
	}
	wp_send_json_success( $out );
} );

/**
 * 読み取った文字を整えます。
 * 用紙の印刷文字がまざったり、改行がこまかく入ったりするので取り除きます。
 */
/**
 * 「用紙に印刷されている文」を見つけるための、ゆるい検索のしかたを作ります。
 * 文字認識は、字と字のあいだに改行や空白を入れてくることがあります。
 * また「？」と「?」のような全角・半角のちがいも出ます。
 * どちらでも消えるようにしています。
 */
function ymkrf_voice_drop_regex( $phrase ) {
	$pairs = array(
		'？' => '[？?]', '?' => '[？?]',
		'（' => '[（(]', '(' => '[（(]',
		'）' => '[）)]', ')' => '[）)]',
		'、' => '[、,]',  '。' => '[。.]',
	);
	$out = array();
	foreach ( preg_split( '//u', $phrase, -1, PREG_SPLIT_NO_EMPTY ) as $c ) {
		if ( $c === ' ' || $c === '　' ) continue;
		$out[] = isset( $pairs[ $c ] ) ? $pairs[ $c ] : preg_quote( $c, '/' );
	}
	return '/' . implode( '[\s]*', $out ) . '[\s]*[。.？?！!]?/u';
}

function ymkrf_voice_tidy_ocr( $text, $kind = '' ) {
	$t = (string) $text;
	if ( $t === '' ) return '';

	/* -----------------------------------------------------------------
	   用紙にもともと印刷されている文を取り除きます。

	   お客様が書かれた文章ではないので、ページに出してはいけません。
	   アンケート用紙を作り直したときは、この一覧に文を足してください。
	   （文字認識は改行や空白がまざるので、多少ずれても消えるようにしています）
	   ----------------------------------------------------------------- */
	$drop = array(
		/* 見出し */
		'今回リフォームする前は、どのような事でお悩み（お困り）でしたか',
		'今回リフォームしていかがでしたでしょうか',
		'今回の工事について感じたことや、スタッフへのメッセージなどをお願いします',
		'満足度は何点ですか',
		'以下のアンケートにご協力お願いいたします',
		'今回弊社で工事した箇所にチェックを入れて下さい',
		'弊社を選んで頂いた理由を教えて下さい',
		'仕事の通信簿',

		/* とんとこトンのふきだし */
		'今後の参考にさせて頂くトン',
		'今後の参考にさせて頂きます',

		/* 用紙の下のあいさつ文 */
		'最後までご記入いただき、ありがとうございました',
		'最後までご記入いただきありがとうございました',
		'お客様からいただきましたアンケートにつきましては',
		'今後のサービス向上のための貴重な参考資料として',
		'大切に活用させていただきます',

		/* 用紙の上のあいさつ文 */
		'この度は、リフォームヤマキシに工事をご用命頂き誠にありがとうございました',
		'今後のサービス向上のため、弊社の工事内容について率直な評価をお聞かせください',
		'感じたままのご意見をご記入後、同封の返信用封筒にてご返送下さい',
		'お手数をおかけしますが、よろしくお願い申し上げます',
		'副社長山岸直貴',
		'副社長 山岸直貴',
	);
	foreach ( $drop as $d ) {
		$t = preg_replace( ymkrf_voice_drop_regex( $d ), '', $t );
	}

	if ( $kind === 'score' ) {
		/* 「80 / 100」のような書き方から、点数だけ取り出します */
		if ( preg_match_all( '/\d{1,3}/u', $t, $m ) ) {
			foreach ( $m[0] as $n ) {
				$n = (int) $n;
				if ( $n !== 100 && $n >= 0 && $n <= 100 ) return (string) $n;
			}
			return '';
		}
		return '';
	}

	/* 行の途中で切れた改行をつなげます（罫線ごとに改行が入るため） */
	$lines = preg_split( '/\R/u', $t );
	$lines = array_values( array_filter( array_map( 'trim', $lines ), function ( $s ) { return $s !== ''; } ) );
	$t = implode( '', $lines );

	$t = preg_replace( '/[ \t\x{3000}]+/u', '', $t );
	$t = trim( $t );

	/* 記号や短い切れはしだけが残ったときは、無かったことにします */
	if ( preg_replace( '/[\p{P}\p{S}\s]/u', '', $t ) === '' ) return '';

	return $t;
}

/* 工事箇所＋地域の組み合わせページは、検索エンジンに登録させません。
   組み合わせの数だけ似たページができてしまい、SEO上よくないためです。
   （/voice/kitchen/ や /voice/area/kanazawa/ の1つだけのページは、今までどおり登録されます） */
add_action( 'wp_head', function () {
	if ( ! is_post_type_archive( 'ymkrf_voice' ) ) return;
	if ( empty( $_GET['area'] ) && empty( $_GET['part'] ) ) return;
	echo '<meta name="robots" content="noindex,follow">' . "\n";
}, 1 );

/* 組み合わせているときは、ページの題名にも両方を出します */
add_filter( 'document_title_parts', function ( $parts ) {
	if ( ! is_post_type_archive( 'ymkrf_voice' ) ) return $parts;
	if ( empty( $_GET['area'] ) && empty( $_GET['part'] ) ) return $parts;

	$part = ymkrf_voice_current_part();
	$city = ymkrf_voice_current_city();
	$label = trim( $city . ( $city !== '' && $part !== '' ? 'の' : '' ) . $part );
	if ( $label !== '' ) $parts['title'] = $label . 'のお客様の声・口コミ';
	return $parts;
}, 20 );


/* ============================================================
   公開用のアンケート画像の名前を、案件番号にそろえます（1回だけ）
   ------------------------------------------------------------
   （2026/10/12 ユーザー指示「統一してほしいな。案件番号でよくない？」）

     これまで … voice-0066.jpg（通し番号）
     これから … 2609-0454-voice.jpg（案件番号）

   原本（2609-0454.jpg）とは名前がぶつかるので、うしろに -voice を
   付けています。原本のほうは、さわりません。

   管理画面を開くたびに20件ずつ進み、終わったら止まります。
   まだ公開していないので、住所が変わっても影響はありません。
   ============================================================ */
add_action( 'admin_init', function () {

	if ( get_option( 'ymkrf_voice_pubname_ver' ) === '1' ) return;
	if ( ! current_user_can( 'upload_files' ) ) return;

	$ids = get_posts( array(
		'post_type'      => 'ymkrf_voice',
		'post_status'    => 'any',
		'posts_per_page' => 20,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'meta_query'     => array(
			array( 'key' => '_ymkrf_survey_pub_id', 'compare' => 'EXISTS' ),
			array( 'key' => '_ymkrf_pubname_done',  'compare' => 'NOT EXISTS' ),
		),
	) );

	if ( ! $ids ) { update_option( 'ymkrf_voice_pubname_ver', '1', false ); return; }

	require_once ABSPATH . 'wp-admin/includes/image.php';

	foreach ( $ids as $vid ) {

		update_post_meta( $vid, '_ymkrf_pubname_done', '1' );   /* 失敗しても、くり返しません */

		$att = (int) get_post_meta( $vid, '_ymkrf_survey_pub_id', true );
		if ( ! $att || get_post_type( $att ) !== 'attachment' ) continue;

		$nos = function_exists( 'ymkrf_case_no_list' ) ? ymkrf_case_no_list( $vid ) : array();
		if ( ! $nos ) continue;                                  /* 案件番号なしは、そのまま */

		$base = preg_replace( '/[^0-9A-Za-z_-]/', '', implode( '_', $nos ) );
		if ( $base === '' ) continue;

		$old = get_attached_file( $att );
		if ( ! $old || ! file_exists( $old ) ) continue;

		$dir = dirname( $old );
		$ext = pathinfo( $old, PATHINFO_EXTENSION );
		$want = $base . '-voice.' . $ext;

		if ( basename( $old ) === $want ) continue;              /* もう直っています */

		$want = wp_unique_filename( $dir, $want );
		$new  = $dir . '/' . $want;

		/* 古い寸法ちがいの画像（-1024x726 など）は、先に片づけます */
		$meta = wp_get_attachment_metadata( $att );
		if ( ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
			foreach ( $meta['sizes'] as $sz ) {
				if ( empty( $sz['file'] ) ) continue;
				$f = $dir . '/' . $sz['file'];
				if ( file_exists( $f ) ) @unlink( $f );
			}
		}

		if ( ! @rename( $old, $new ) ) continue;

		update_attached_file( $att, $new );
		wp_update_post( array(
			'ID'   => $att,
			'guid' => trailingslashit( dirname( wp_get_attachment_url( $att ) ) ) . $want,
		) );
		wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $new ) );

		/* メディアの題名も、案件番号にそろえます */
		wp_update_post( array( 'ID' => $att, 'post_title' => 'お客様アンケート ' . implode( '／', $nos ) ) );
	}
}, 35 );


/* ============================================================
   アンケート画像は「公開用」の1枚だけにします
   ------------------------------------------------------------
   （2026/10/12 ユーザー指示
     「ファイル名、すべてお客様アンケート＋案件番号にして」
     「URLも別にscaledじゃなくて全てvoiceでよくない？」
     → えらんだ答え：原本はいらない（voice 1枚だけ））

   これまでは1件につき2枚ありました。
     原本    … 2609-0454-scaled.jpg（ページには出ません）
     公開用  … 2609-0454-voice.jpg （ページに出ます）

   公開用は 2400px で文字が読めるので、あとで読み取り直すときも
   こちらで足ります。原本はゴミ箱に移して、1件1枚にそろえます。

   ★消してはいません。ゴミ箱に移すだけです。
     もどしたいときは「お客様の声 ＞ 原本をもどす」から戻せます。
   ============================================================ */

/** その原本を、ほかのお客様の声も使っていないか */
function ymkrf_voice_org_used_elsewhere( $att_id, $except_vid ) {

	global $wpdb;
	$n = (int) $wpdb->get_var( $wpdb->prepare(
		"SELECT COUNT(*) FROM {$wpdb->postmeta}
		  WHERE meta_key IN ( '_ymkrf_survey_id', '_ymkrf_survey_pub_id' )
		    AND meta_value = %s AND post_id <> %d",
		(string) (int) $att_id, (int) $except_vid
	) );
	return $n > 0;
}

/**
 * 1件ぶんの原本を、ゴミ箱に移します。
 * 公開用が無いとき・原本と公開用が同じときは、何もしません。
 */
function ymkrf_voice_drop_original( $vid ) {

	$pub = (int) get_post_meta( $vid, '_ymkrf_survey_pub_id', true );
	$org = (int) get_post_meta( $vid, '_ymkrf_survey_id', true );

	if ( ! $pub || ! $org || $pub === $org ) return false;
	if ( get_post_type( $org ) !== 'attachment' ) return false;
	if ( get_post_status( $org ) === 'trash' )    return false;
	if ( ymkrf_voice_org_used_elsewhere( $org, $vid ) ) return false;

	/* 読み取り用の行き先も、公開用に向けかえます */
	update_post_meta( $vid, '_ymkrf_survey_id', $pub );

	/* もどせるように、どのお客様の声のものかを控えてからゴミ箱へ */
	update_post_meta( $org, '_ymkrf_was_voice_org', (int) $vid );
	wp_update_post( array( 'ID' => $org, 'post_status' => 'trash' ) );

	return true;
}

/** 保存のたびに、1件1枚にそろえます */
add_action( 'save_post_ymkrf_voice', function ( $post_id ) {
	if ( wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) return;
	ymkrf_voice_drop_original( $post_id );
}, 60 );

/** いまある分も、1回だけそろえます（50件ずつ進みます） */
add_action( 'admin_init', function () {

	if ( get_option( 'ymkrf_voice_onefile_ver' ) === '1' ) return;
	if ( ! current_user_can( 'upload_files' ) ) return;

	$ids = get_posts( array(
		'post_type'      => 'ymkrf_voice',
		'post_status'    => 'any',
		'posts_per_page' => 50,
		'fields'         => 'ids',
		'no_found_rows'  => true,
		'meta_query'     => array(
			array( 'key' => '_ymkrf_survey_pub_id', 'compare' => 'EXISTS' ),
			array( 'key' => '_ymkrf_onefile_done',  'compare' => 'NOT EXISTS' ),
		),
	) );

	if ( ! $ids ) { update_option( 'ymkrf_voice_onefile_ver', '1', false ); return; }

	$n = (int) get_transient( 'ymkrf_voice_onefile_n' );
	foreach ( $ids as $vid ) {
		update_post_meta( $vid, '_ymkrf_onefile_done', '1' );
		if ( ymkrf_voice_drop_original( $vid ) ) $n++;
	}
	if ( $n ) set_transient( 'ymkrf_voice_onefile_n', $n, DAY_IN_SECONDS );
}, 36 );

add_action( 'admin_notices', function () {

	if ( get_option( 'ymkrf_voice_onefile_ver' ) !== '1' ) return;
	$n = (int) get_transient( 'ymkrf_voice_onefile_n' );
	if ( ! $n ) return;
	delete_transient( 'ymkrf_voice_onefile_n' );

	echo '<div class="notice notice-success is-dismissible"><p>'
	   . 'アンケート画像を1件1枚にそろえました。原本 ' . number_format( $n ) . ' 枚をゴミ箱に移しています。'
	   . '<br>消してはいません。もどしたいときは'
	   . ' <a href="' . esc_url( admin_url( 'edit.php?post_type=ymkrf_voice&page=ymkrf-voice-org' ) ) . '">'
	   . 'お客様の声 ＞ 原本をもどす</a> から戻せます。'
	   . '</p></div>';
} );


/* ------------------------------------------------------------
   ゴミ箱に移した原本を、もどすための画面
   ------------------------------------------------------------ */
add_action( 'admin_menu', function () {
	add_submenu_page(
		'edit.php?post_type=ymkrf_voice',
		'原本をもどす', '原本をもどす', 'upload_files',
		'ymkrf-voice-org', 'ymkrf_voice_org_page'
	);
}, 40 );

function ymkrf_voice_org_page() {

	if ( ! current_user_can( 'upload_files' ) ) return;

	global $wpdb;

	if ( isset( $_POST['ymkrf_org_back'] ) && check_admin_referer( 'ymkrf_org_back' ) ) {

		$ids = $wpdb->get_col(
			"SELECT p.ID FROM {$wpdb->posts} p
			   INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_ymkrf_was_voice_org'
			  WHERE p.post_type = 'attachment' AND p.post_status = 'trash'" );

		foreach ( $ids as $att ) {
			$vid = (int) get_post_meta( (int) $att, '_ymkrf_was_voice_org', true );
			wp_update_post( array( 'ID' => (int) $att, 'post_status' => 'inherit' ) );
			delete_post_meta( (int) $att, '_ymkrf_was_voice_org' );
			if ( $vid ) update_post_meta( $vid, '_ymkrf_survey_id', (int) $att );
		}

		/* もう一度そろえ直さないように、印をはずします */
		$wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key = '_ymkrf_onefile_done'" );
		update_option( 'ymkrf_voice_onefile_ver', 'off', false );

		echo '<div class="notice notice-success"><p>'
		   . number_format( count( $ids ) ) . ' 枚の原本をもどしました。</p></div>';
	}

	$n = (int) $wpdb->get_var(
		"SELECT COUNT(*) FROM {$wpdb->posts} p
		   INNER JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_ymkrf_was_voice_org'
		  WHERE p.post_type = 'attachment' AND p.post_status = 'trash'" );
	?>
	<div class="wrap">
		<h1>原本をもどす</h1>
		<p style="max-width:46em;line-height:1.9">
			アンケート画像は、1件につき「原本」と「公開用」の2枚ありました。
			いまは<b>公開用の1枚だけ</b>にそろえ、原本はゴミ箱に移しています。
			<br>公開用は 2400px で文字が読めるので、あとで読み取り直すときも、こちらで足ります。
		</p>
		<p style="font-size:15px">
			ゴミ箱にある原本：<b><?php echo number_format( $n ); ?></b> 枚
		</p>
		<?php if ( $n ) : ?>
			<form method="post" onsubmit="return confirm('原本をぜんぶもどします。よろしいですか？');">
				<?php wp_nonce_field( 'ymkrf_org_back' ); ?>
				<button type="submit" name="ymkrf_org_back" value="1" class="button button-primary">
					原本をぜんぶもどす
				</button>
			</form>
			<p class="description" style="margin-top:10px">
				もどすと、1件につき2枚にもどります。そろえ直しも止めます。
			</p>
		<?php else : ?>
			<p style="color:#50575e">もどせる原本はありません。</p>
		<?php endif; ?>
	</div>
	<?php
}
