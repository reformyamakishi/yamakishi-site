<?php
/**
 * 商品詳細ページ ─ リフォームヤマキシ
 *
 * 置き場所： wp-content/themes/ymkrf-child/single-ymkrf_product.php
 *
 * 管理画面「商品」で入力した内容が、ここに流し込まれます。
 * 見た目・並び順・構造化データはすべてこのファイルが決めるので、
 * 入力する人はデザインを気にする必要がありません。
 *
 * 入力が空の項目は、見出しごと自動で消えます。
 * （例：お風呂やトイレで「取っ手」を使わない場合、その欄は出ません）
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/** 写真を出す小さな道具。IDが空なら何も出しません */
if ( ! function_exists( 'ymkrf_img' ) ) :
function ymkrf_img( $id, $size = 'large', $alt = '', $attr = array() ) {
	$id = (int) $id;
	if ( ! $id ) return '';
	if ( $alt !== '' ) $attr['alt'] = $alt;
	if ( ! isset( $attr['loading'] ) ) $attr['loading'] = 'lazy';
	return wp_get_attachment_image( $id, $size, false, $attr );
}
endif;

/**
 * 画像の説明（ALT）の頭に付ける言葉。
 * （2026/09/18 ユーザー指示
 *   「ALTは、メーカー名・アイテム名（キッチンなど）・商品名、
 *     アイテム名（ハンドル取っ手）・型番 に自動でできる？」）
 *
 * 例： パナソニック キッチン V-style（Vスタイル）
 * このうしろに、その写真そのものの名前（色の名前・品名・型番）を足します。
 */
if ( ! function_exists( 'ymkrf_alt_base' ) ) :
function ymkrf_alt_base( $d ) {

	$out = array();

	if ( ! empty( $d['makers'] ) && ! is_wp_error( $d['makers'] ) ) {
		$out[] = $d['makers'][0]->name;          /* メーカー名 */
	}
	if ( ! empty( $d['cats'] ) && ! is_wp_error( $d['cats'] ) ) {
		$out[] = $d['cats'][0]->name;            /* キッチン・お風呂など */
	}
	if ( ! empty( $d['name'] ) ) {
		$out[] = $d['name'];                     /* 商品名 */
	}
	return implode( ' ', array_filter( $out ) );
}
endif;

/** 上の言葉に、その写真の名前をつなげます */
if ( ! function_exists( 'ymkrf_alt' ) ) :
function ymkrf_alt( $base, $one ) {
	$one = trim( (string) $one );
	return trim( $base . ( $one !== '' ? ' ' . $one : '' ) );
}
endif;

get_header();

while ( have_posts() ) : the_post();

$d     = ymkrf_product_data();
$altb  = ymkrf_alt_base( $d );   /* 画像の説明の頭に付ける言葉 */
$sib   = ymkrf_product_siblings();
/* 施工事例は、この商品詳細ページには出しません。
   商品一覧ページ（/products/<分類>/）とトップページに出しています。 */
$cat   = ! empty( $d['cats'] ) ? $d['cats'][0] : null;
$maker = ! empty( $d['makers'] ) ? $d['makers'][0] : null;

/* 商品のページで見せるカテゴリの呼び名（お風呂 → ユニットバス）。
   売っているのはユニットバスなので、商品まわりはこの呼び方にそろえます
   （2026/09/25 ユーザー指示）。
   施工事例・お客様の声は「お風呂」のままです。 */
$catname = $cat
	? ( function_exists( 'ymkrf_cat_label' ) ? ymkrf_cat_label( $cat->slug, $cat->name ) : $cat->name )
	: '';

/* 水まわり4点セットのプランは、中身がまったくちがうので専用のページにします
   （2026/09/22 ユーザー指示「選択した4点の情報を引っ張ってきて構成して」）。
   ファイルは ymkrf-pack4-plan.php です。 */
if ( $cat && $cat->slug === 'pack4' ) {
	include get_stylesheet_directory() . '/ymkrf-pack4-plan.php';
	continue;
}

?>

<!-- =========== パンくず =========== -->
<nav class="p-breadcrumb" aria-label="パンくずリスト">
  <ol class="p-breadcrumb__list">
    <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">ホーム</a></li>
    <li><a href="<?php echo esc_url( ymkrf_products_url() ); ?>">商品・価格</a></li>
    <?php if ( $cat ) : ?>
      <li><a href="<?php echo esc_url( get_term_link( $cat ) ); ?>"><?php echo esc_html( $catname ); ?></a></li>
    <?php endif; ?>
    <li><?php echo esc_html( ( $d['grade'] ? '【' . $d['grade'] . '】' : '' ) . $d['name'] ); ?></li>
  </ol>
</nav>

<main id="main">

<!-- =========== 商品ヘッダー =========== -->
<div class="p-prd__head">
  <div class="l-wrap">
    <?php if ( $d['catch'] ) : ?>
      <p class="p-prd__catch"><?php echo esc_html( $d['catch'] ); ?></p>
    <?php endif; ?>

    <?php /* 種類（ガスコンロ／IHクッキングヒーター）を、商品名の上に小さく出します
             （2026/09/24 ユーザー指示「種類を商品名の上に小さく載せて」） */ ?>
    <?php
    $cat_now1 = ( ! empty( $d['cats'] ) && ! is_wp_error( $d['cats'] ) ) ? $d['cats'][0]->slug : '';
    if ( $cat_now1 === 'cooktop' && ! empty( $d['ihtype'] ) ) : ?>
      <p class="p-prd__kind"><?php echo esc_html( $d['ihtype'] ); ?></p>
    <?php endif; ?>

    <h1 class="p-prd__title">
      <?php if ( $d['grade'] ) : ?><span class="p-prd__grade">【<?php echo esc_html( $d['grade'] ); ?>】</span><?php endif; ?>
      <?php echo esc_html( $d['name'] ); ?>
      <?php /* 換気扇・レンジフードは、商品名のうしろに品番（2026/12/10 ユーザー「タイトルの後に型番ね」） */
      if ( ! empty( $d['model'] ) && function_exists( 'ymkrf_product_current_cat' ) && ymkrf_product_current_cat( get_the_ID() ) === 'ventilation'
           && stripos( (string) $d['name'], (string) $d['model'] ) === false ) : ?>
        <span class="p-prd__namemodel"><?php
          /* 品番の前にメーカー名（2026/12/10 ユーザー「タイトル品番の前にメーカー名入れて」） */
          $ymkrf_mk = function_exists( 'ymkrf_vent_maker_name' ) ? ymkrf_vent_maker_name( get_the_ID() ) : '';
          if ( $ymkrf_mk !== '' && mb_stripos( (string) $d['name'], $ymkrf_mk ) === false ) echo esc_html( $ymkrf_mk ) . ' ';
          echo esc_html( $d['model'] ); ?></span>
      <?php endif; ?>
      <?php if ( $d['sub'] ) : ?><span class="p-prd__namesub"><?php echo esc_html( $d['sub'] ); ?></span><?php endif; ?>
    </h1>
    <style>.p-prd__namemodel{display:inline-block;margin-left:.35em;font-size:.72em;font-weight:800;letter-spacing:.02em;color:var(--ink-sub,#6b615c);vertical-align:.08em}</style>

    <div class="p-prd__meta">
      <?php
      /* メーカーロゴは、商品写真の左上に重ねて出します
         （2026/09/23 ユーザー指示「ロゴマークは、写真の左上に重ねて」）。
         写真が入っていない商品では、これまでどおりここに出します。 */
      if ( $maker && ! has_post_thumbnail() ) echo ymkrf_maker_logo( $maker, 'p-prd__makerlogo', true ); /* phpcs:ignore */
      ?>
      <?php if ( $d['size'] ) : ?><span class="p-prd__size"><?php echo esc_html( $d['size'] ); ?></span><?php endif; ?>
      <?php if ( $d['daystext'] || $d['days'] ) : ?>
        <span class="p-prd__days">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
          <span class="lbl">工期</span>
          <?php if ( $d['daystext'] ) : /* 「半日」など、日数で書けないとき */ ?>
            <span class="num"><?php echo esc_html( $d['daystext'] ); ?></span>
          <?php else : ?>
            <span class="num"><?php echo esc_html( $d['days'] ); ?></span><span class="unit">日</span>
          <?php endif; ?>
        </span>
      <?php endif; ?>
    </div>

    <?php if ( $d['points'] ) : ?>
      <ul class="p-prd__points">
        <?php
        /* 特徴のアイコン。
           もとは 円マーク／収納／キラキラ の3種類でしたが、
           書かれている内容と合わないことが多いので、ぜんぶキラキラにしました
           （2026/09/23 ユーザー指示「内容と合っていないから、全て3番目の✨にして」）。 */
        $star = '<path d="M12 3l1.6 4.4L18 9l-4.4 1.6L12 15l-1.6-4.4L6 9l4.4-1.6z"/>'
              . '<path d="M18.5 15.5l.7 1.9 1.9.7-1.9.7-.7 1.9-.7-1.9-1.9-.7 1.9-.7z'
              . 'M5.5 15.5l.6 1.5 1.5.6-1.5.6-.6 1.5-.6-1.5L3.4 18l1.5-.6z"/>';
        $icons = array( $star, $star, $star );

        /* IH・コンロは、中身に合ったアイコンにします
           （2026/09/22 ユーザー指示
             「\ のアイコンを火のマークにして」
             「60cmのアイコンは横だけの長さなので、それを表示するマークにして」）
             1つめ＝炎（焼き方）／2つめ＝横はば／3つめ＝口の数 */
        $catslug = ( ! empty( $d['cats'] ) && ! is_wp_error( $d['cats'] ) ) ? $d['cats'][0]->slug : '';
        if ( $catslug === 'cooktop' ) {
          $icons = array(
            /* 炎 */
            '<path d="M12 2.6c2.6 3.2 5.5 5.3 5.5 9a5.5 5.5 0 0 1-11 0c0-2 1-3.5 2.2-4.7'
            . '.3 1.2 1 2 1.9 2.4C10.2 7.2 11 4.8 12 2.6z"/>',
            /* 横はば（左右の壁と、その間の矢印） */
            '<path d="M4 5.5v13M20 5.5v13"/><path d="M7 12h10"/>'
            . '<path d="M7 12l2.6-2.6M7 12l2.6 2.6M17 12l-2.6-2.6M17 12l-2.6 2.6"/>',
            /* 口の数（上に1つ、下に2つの三角ならび）
               2026/09/22 ユーザー指示「3口は3つの点（上1つ、下2つ）のトライアングルの形にして」 */
            '<circle cx="12" cy="7.2" r="3"/><circle cx="7.4" cy="16.4" r="3"/><circle cx="16.6" cy="16.4" r="3"/>',
          );
        }
        foreach ( $d['points'] as $i => $pt ) : ?>
          <li>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?php echo $icons[ $i % 3 ]; ?></svg>
            <?php echo esc_html( $pt ); ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>

    <?php /* 書き出しの一文（2026/09/22 ユーザー承認）。
             「コンロ 交換 金沢」のように、人が打つ言葉をページの中に入れます。
             文は inc/functions-product-seo.php で自動で組み立てています。 */ ?>
    <?php /* 2026/10/13 ユーザー指示「この文章のある個所の左がわに、とんとこトンほしいな」 */ ?>
    <?php if ( function_exists( 'ymkrf_seo_lead' ) ) : ?>
      <div class="p-prd__leadrow">
        <img class="p-prd__leadton"
             src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/img/character/char-hello.webp' ); ?>"
             width="120" height="120" alt="とんとこトン" loading="lazy" decoding="async">
        <p class="p-prd__lead"><?php
          /* 文ごとにまとめて折り返します（「石／川県」のように言葉の途中で切れないように）
             （2026/12/11 ユーザー「上の方のテキストの改行の場所がおかしい」） */
          foreach ( preg_split( '/(?<=。)/u', ymkrf_seo_lead(), -1, PREG_SPLIT_NO_EMPTY ) as $ymkrf_ls ) {
            echo '<span class="p-prd__leadsen">' . esc_html( $ymkrf_ls ) . '</span>';
          } ?></p>
        <style>.p-prd__lead{word-break:auto-phrase}.p-prd__leadsen{display:inline-block}</style>
      </div>
    <?php endif; ?>

  </div>
</div>

<!-- =========== 価格・写真 =========== -->
<section class="l-section">
  <div class="l-wrap">
    <?php
    /* エコキュートは「本体価格（材のみ）＋設置費用」の式で見せます（2026/12/18） */
    $ymkrf_is_eco = has_term( 'ecocute', 'ymkrf_product_cat', get_the_ID() ) && $d['work'] && $d['item'];
    /* 物置などで「定価の○％OFF」をえらんだ商品は、金額のかわりに割引率を大きく出します（2026/12/24） */
    $ymkrf_off = function_exists( 'ymkrf_product_off_rate' ) ? ymkrf_product_off_rate( get_the_ID() ) : 0;
    if ( $ymkrf_off ) : ?>
      <div class="p-prd__pricebox">
        <div class="p-prd__pricemain">
          <span class="p-prd__pricelabel">メーカー定価から</span>
          <span class="p-prd__priceline">
            <span class="p-prd__price"><?php echo esc_html( rtrim( rtrim( number_format( $ymkrf_off, 1 ), '0' ), '.' ) ); ?><span class="yen">％OFF</span></span>
          </span>
        </div>
      </div>
    <?php endif;
    if ( ! $ymkrf_off && $d['total'] ) : ?>
      <div class="p-prd__pricebox">
        <div class="p-prd__pricemain">
          <span class="p-prd__pricelabel"><?php echo $ymkrf_is_eco ? '工事費込み価格' : 'セット価格'; ?></span>
          <span class="p-prd__priceline">
            <span class="p-prd__price"><?php echo esc_html( number_format( $d['total'] ) ); ?><span class="yen">円</span></span>
            <span class="p-prd__tax">（税込）</span>
          </span>
        </div>
        <?php if ( $ymkrf_is_eco ) : ?>
          <div class="p-prd__ecobd">
          <div class="p-prd__breakdown p-prd__breakdown--eco">
            <span><em>本体価格（材のみ）</em><?php echo esc_html( number_format( $d['item'] ) ); ?>円</span>
            <span aria-hidden="true">＋</span>
            <span><em>設置費用</em><?php echo esc_html( number_format( $d['work'] ) ); ?>円</span>
          </div>
          <p class="p-prd__econote"><?php echo esc_html( function_exists( 'ymkrf_eco_setup_note' ) ? ymkrf_eco_setup_note() : '' ); ?></p>
          </div>
          <style>.p-prd__ecobd{min-width:0}.p-prd__breakdown--eco{flex-wrap:wrap;row-gap:4px}.p-prd__econote{margin:8px 0 0;font-size:12.5px;color:#6b5a50;line-height:1.6;text-align:center}</style>
        <?php elseif ( $d['work'] && $d['item'] ) : ?>
          <div class="p-prd__breakdown">
            <span><em>標準工事費</em><?php echo esc_html( number_format( $d['work'] ) ); ?>円</span>
            <span aria-hidden="true">＋</span>
            <span><em>商品代</em><?php echo esc_html( number_format( $d['item'] ) ); ?>円</span>
          </div>
        <?php endif; ?>
      </div>

      <?php
      /* IH・コンロは、価格の下に小さくおことわりを出します
         （2026/09/23 ユーザー指示
           「価格の下に小さく、電気配線工事が必要な場合は別途かかります。
             をいれて。IH・コンロの商品は全て自動で」）。
         金額のことに触れるので、お見積りの一文もそえています。 */
      $cat1 = ( ! empty( $d['cats'] ) && ! is_wp_error( $d['cats'] ) ) ? $d['cats'][0]->slug : '';
      if ( $cat1 === 'cooktop' ) : ?>
        <p class="p-prd__pricenote">※ 電気配線工事が必要な場合は、別途かかります。着工前にかならずお見積りをお出しします。</p>
      <?php endif; ?>
    <?php endif; ?>

    <?php if ( has_post_thumbnail() ) : ?>
      <div class="p-prd__photo">
        <?php
        /* 写真の左上に、メーカーロゴを重ねます
           （2026/09/23 ユーザー指示「ロゴマークは、写真の左上に重ねて」）。
           メーカー名の文字も、いっしょに出しています（検索のため）。 */
        if ( $maker ) echo ymkrf_maker_logo( $maker, 'p-prd__makerlogo', true ); /* phpcs:ignore */
        ?>
        <?php the_post_thumbnail( 'large', array(
          'alt'           => esc_attr( trim( ( $maker ? $maker->name . ' ' : '' ) . $d['name'] . ' ' . $d['size'] ) ),
          'fetchpriority' => 'high',
        ) ); ?>
        <?php
        /* 「※写真はイメージです。…」は、写真の枠の中、写真のすぐ下（左はし）に出します
           （2026/10/16 ユーザー指示「一番上のイメージ画像の直下（左端）に※写真はイメージです。を移動」
             「写真枠に入れて」） */
        if ( $d['caution'] ) : ?>
          <p class="p-prd__caution p-prd__caution--in"><?php echo esc_html( $d['caution'] ); ?></p>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if ( $d['shops'] ) : ?>
      <p class="p-prd__shops"><b>展示店舗</b>：<?php
        $links = array();
        foreach ( $d['shops'] as $s ) {
          $links[] = '<a href="' . esc_url( get_term_link( $s ) ) . '">' . esc_html( $s->name ) . '</a>';
        }
        echo implode( '・', $links );
      ?></p>
    <?php endif; ?>

    <?php /* 写真がないときだけ、ここに出します（写真があるときは、上の写真の枠の中） */ ?>
    <?php if ( $d['caution'] && ! has_post_thumbnail() ) : ?>
      <p class="p-prd__caution"><?php echo esc_html( $d['caution'] ); ?></p>
    <?php endif; ?>

    <?php /* ---------- 商品説明（手書き） ----------
             サイズ・質量など、お客様に伝えたいことを書く場所です。
             商品名のすぐ下の一文（自動）とは別ものです
             （2026/09/24 ユーザー指示
               「商品説明ですが、こちらで入力したい。
                 自動で作られるものは、つくってほしい」
               「例えば、サイズや質量などの説明を入れたい」）。 */ ?>
    <?php if ( ! empty( $d['desc'] ) ) : ?>
      <section class="p-prd__about" aria-labelledby="p-prd-about">
        <h2 class="p-prd__about__ttl" id="p-prd-about">この商品について</h2>
        <p class="p-prd__about__text"><?php echo nl2br( esc_html( $d['desc'] ) ); ?></p>
      </section>
    <?php endif; ?>

    <?php
    /* ---------- 特徴カード（2026/09/23 ユーザー指示
         「商品説明の下に、3つの特徴をカード型でおいて　画像と説明入れたい」
         「カードの中身は画像（とalt）と、見出しと説明の3つだけで良いです」） ----------

       写真・見出し・説明の3つだけの、かんたんなカードです。
       買う前に知っておいてほしいことを、正直に書く場所として使っています。

       置き場所は、商品写真のすぐ下です
       （2026/09/23 ユーザー指示「この商品の特徴は、商品写真下に持ってきて」）。 */
    $nv = function ( $row, $k ) {
      return isset( $row[ $k ] ) ? trim( (string) $row[ $k ] ) : '';
    };
    $notes = array();
    foreach ( (array) $d['notes'] as $nrow ) {
      $nrow = (array) $nrow;
      if ( $nv( $nrow, 'ttl' ) !== '' || $nv( $nrow, 'text' ) !== '' ) $notes[] = $nrow;
    }
    ?>
    <?php if ( $notes ) : ?>
      <section class="p-prd__fcards" aria-labelledby="p-prd-fcards">
        <h2 class="p-prd__fcards__ttl" id="p-prd-fcards">
          この商品の特徴
          <?php
          /* 写真が1枚でも入っているときだけ、おことわりを出します
             （2026/09/23 ユーザー指示
               「この商品の特徴　の横に、※画像はイメージです　と
                 小さくグレー文字で表示して」） */
          $haspic = false;
          foreach ( $notes as $nrow ) { if ( $nv( $nrow, 'img' ) !== '' ) { $haspic = true; break; } }
          if ( $haspic ) : ?>
            <span class="p-prd__fcards__note">※画像はイメージです</span>
          <?php endif; ?>
        </h2>
        <ul class="p-prd__fcards__list">
          <?php foreach ( $notes as $nrow ) : ?>
            <li class="p-prd__fcard">
              <?php if ( $nv( $nrow, 'img' ) !== '' ) : ?>
                <div class="p-prd__fcard__pic"><?php
                  /* ALT は、書いてあればそれを。空なら見出しから作ります */
                  $nalt = $nv( $nrow, 'alt' );
                  if ( $nalt === '' ) $nalt = ymkrf_alt( $altb, $nv( $nrow, 'ttl' ) );
                  echo ymkrf_img( (int) $nrow['img'], 'medium_large', $nalt ); /* phpcs:ignore */
                ?></div>
              <?php endif; ?>
              <div class="p-prd__fcard__body">
                <?php if ( $nv( $nrow, 'ttl' ) !== '' ) : ?>
                  <h3 class="p-prd__fcard__ttl"><?php echo esc_html( $nv( $nrow, 'ttl' ) ); ?></h3>
                <?php endif; ?>
                <?php if ( $nv( $nrow, 'text' ) !== '' ) : ?>
                  <p class="p-prd__fcard__text"><?php echo nl2br( esc_html( $nv( $nrow, 'text' ) ) ); ?></p>
                <?php endif; ?>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php endif; ?>

    <?php /* 上のボタン3つは、ページの下にも同じものが出るので消しました（2026/09/10 ユーザー指示）。
             もどすときは、下の行の // を外してください。
             // ymkrf_product_cta( 'product' ); */ ?>
  </div>
</section>

<?php
$csets = function_exists( 'ymkrf_colorsets' ) ? ymkrf_colorsets( $d ) : array();
/* 「組み合わせイメージ写真」は使わないことになりました（2026/09/18 ユーザー指示）。
   カラーバリエーションは、色見本と取っ手だけを出します。 */
if ( $csets || ! empty( $d['handles'] ) ) :
?>
<!-- =========== カラーバリエーション =========== -->
<section class="l-section l-section--soft">
  <div class="l-wrap">
    <h2 class="p-prd__bar">カラーバリエーション</h2>



    <?php foreach ( $csets as $i => $cs ) : ?>
      <p class="p-prd__sub"<?php if ( $i ) echo ' style="margin-top:26px"'; ?>>
        <?php echo esc_html( $cs['label'] ); ?>（全<?php echo count( $cs['rows'] ); ?>色）
        <?php if ( $cs['note'] ) : ?><small class="p-prd__note"><?php echo esc_html( $cs['note'] ); ?></small><?php endif; ?>
      </p>
      <?php
      /* トイレの色は「便座・便器の写真」なので、切りとらずに全体を見せます
         （2026/10/21 ユーザー指摘「アメージュZの便座カラーの写真が見切れている」）。
         ほかの分類は色の見本（模様の切れはし）なので、これまでどおり枠いっぱいです */
      $ymkrf_sw_whole = $cat && $cat->slug === 'toilet';
      ?>
      <div class="p-prd__colors<?php echo $ymkrf_sw_whole ? ' p-prd__colors--whole' : '';
        /* 登録画面でえらんだ「写真の大きさ」（大・中・小。2026/10/21） */
        echo ! empty( $cs['size'] ) && in_array( $cs['size'], array( 'lg', 'md', 'sm' ), true ) ? ' p-prd__colors--' . $cs['size'] : ''; ?>">
        <?php foreach ( $cs['rows'] as $r ) : ?>
          <figure>
            <div class="p-prd__swatch<?php echo $ymkrf_sw_whole ? ' is-whole' : ''; ?>"><?php echo ymkrf_img( $r['img'], 'medium',
              ymkrf_alt( $altb, $cs['label'] . ' ' . $r['name'] ) ); ?></div>
            <figcaption><?php echo esc_html( $r['name'] ); ?></figcaption>
          </figure>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>

    <?php if ( $d['handles'] ) : ?>
      <?php
      /* 見出しは登録画面で書きかえられます。空なら「取っ手」（2026/10/14）。
         「（全3種）」はここで自動で付けるので、入力に入っていたら外します */
      $ymkrf_hlbl = trim( (string) get_post_meta( get_the_ID(), '_ymkrf_lbl_handles', true ) );
      $ymkrf_hlbl = preg_replace( '/[（(]\s*全?\s*[0-9０-９]+\s*種\s*[）)]\s*$/u', '', $ymkrf_hlbl );
      if ( $ymkrf_hlbl === '' ) $ymkrf_hlbl = '取っ手';
      ?>
      <?php
      /* 見出しの下の注意書き（登録画面で入れたときだけ。カラーと同じ出し方。2026/10/14） */
      $ymkrf_hnote = trim( (string) get_post_meta( get_the_ID(), '_ymkrf_note_handles', true ) );
      if ( $ymkrf_hnote === 'none' ) $ymkrf_hnote = '';
      ?>
      <p class="p-prd__sub" style="margin-top:26px">
        <?php echo esc_html( $ymkrf_hlbl ); ?>（全<?php echo count( $d['handles'] ); ?>種）
        <?php if ( $ymkrf_hnote !== '' ) : ?><small class="p-prd__note"><?php echo esc_html( $ymkrf_hnote ); ?></small><?php endif; ?>
      </p>
      <div class="p-prd__handles">
        <?php foreach ( $d['handles'] as $r ) : ?>
          <figure>
            <div class="ph"><?php echo ymkrf_img( $r['img'], 'medium',
              ymkrf_alt( $altb, $r['name'] . ' ' . $r['code'] ) ); ?></div>
            <figcaption><?php echo esc_html( $r['name'] ); ?><?php
              if ( $r['code'] ) echo '<span class="p-prd__code">' . esc_html( $r['code'] ) . '</span>';
            ?></figcaption>
          </figure>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php
/* 給湯器・エコキュートの基本仕様（入っている項目だけ出ます） */
$basic = function_exists( 'ymkrf_product_basicspec' ) ? ymkrf_product_basicspec( $d ) : array();
if ( $d['specs'] || $d['speclist'] || $basic ) : ?>
<!-- =========== 標準仕様 ===========
     写真つきの一覧（キッチン・お風呂）と、
     文字だけの一覧（トイレなど）の両方に対応しています。
     給湯器は、いちばん上に基本仕様の表が出ます。 -->
<section class="l-section">
  <div class="l-wrap">
    <h2 class="p-prd__bar">標準仕様</h2>

    <?php if ( $basic ) : ?>
      <table class="p-prd__basic">
        <tbody>
          <?php foreach ( $basic as $b ) : ?>
            <tr>
              <th><?php echo esc_html( $b[0] ); ?></th>
              <?php /* 改行を入れた項目（タンク容量の人数、付属品）はそこで折り返します */ ?>
              <td><?php echo nl2br( esc_html( $b[1] ) ); ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    <?php endif; ?>

    <?php if ( $d['specs'] ) : ?>
      <div class="p-prd__specs">
        <?php foreach ( $d['specs'] as $r ) :
          /* 写真の荒さ対策（2026/10/19 ユーザー指示）
             ・大きい写真を入れたときは、大きい版（よこ768px）をつかいます
               （前は よこ300px に縮めた版を出していたので、スマホなどの細かい画面でぼやけていました）
             ・元が小さい写真（よこ400px 未満）は、枠いっぱいに引き伸ばさず、
               白い背景の中に元の大きさで出します（引き伸ばすと、余計にぼやけるため） */
          /* 小さい写真も、ぜんぶ枠いっぱいに出します
             （2026/10/19 ユーザー指示「枠めいっぱい画像の方がかっこいい」→「全部 枠いっぱい」）。
             白い枠の中に小さく出す仕組み（is-small）は、使うときのために残してあります */
          $sm = false;

          /* 正方形やたて長の写真（シャワー・スライドバーなど）は、枠いっぱいにすると上下が大きく切れるので、
             自動で「全体を見せる」にします（2026/10/19 ユーザー「コンフォートウエーブシャワー（メタル調）がみきれている」）。
             よこ÷たて が 1.25 未満（＝4:3 より縦に近い）なら全体表示。登録画面のチェックがあれば、そちらも効きます */
          $whole = ! empty( $r['whole'] );
          if ( ! $whole && ! empty( $r['img'] ) ) {
            $wm = wp_get_attachment_metadata( (int) $r['img'] );
            if ( ! empty( $wm['width'] ) && ! empty( $wm['height'] ) && ( $wm['width'] / $wm['height'] ) < 1.25 ) $whole = true;   /* 1.15→1.25（2026/10/19「シャワーハンガーはもっと小さく」） */
          }
          ?>
          <?php /* 登録画面で「写真を切りとらず全体を見せる」にチェックした写真（2026/10/19） */ ?>
          <figure class="p-prd__spec<?php echo $sm ? ' is-small' : ''; echo $whole ? ' is-whole' : ''; ?>">
            <div class="ph"><?php echo ymkrf_img( $r['img'], 'medium_large',
              ymkrf_alt( $altb, $r['name'] ),
              array( 'sizes' => '(min-width: 768px) 340px, 50vw' ) ); ?></div>
            <figcaption><?php echo esc_html( $r['name'] );
              if ( $r['model'] ) echo '<small>' . esc_html( $r['model'] ) . '</small>';
            ?></figcaption>
          </figure>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ( $d['speclist'] ) : ?>
      <div class="p-prd__speclist">
        <?php foreach ( $d['speclist'] as $r ) :
          /* 「機能」の欄は1行に1つ書きます。頭の「・」は付いていても外します。 */
          $items = array();
          foreach ( preg_split( '/\r\n|\r|\n/', (string) $r['body'] ) as $line ) {
            /* 頭の「・」や「-」を外します。
               ltrim() は文字ではなくバイト単位で削るため、
               「パ」「ソ」などの日本語を壊してしまいます。
               ここは必ず /u 付きの正規表現で外してください。 */
            $line = preg_replace( '/^[\s・･\-–—]+/u', '', trim( $line ) );
            $line = trim( (string) $line );
            if ( $line !== '' ) $items[] = $line;
          }
          if ( ! $items ) continue;
        ?>
          <div class="p-prd__specgrp">
            <?php if ( $r['ttl'] ) : ?>
              <h3 class="p-prd__specttl"><?php echo esc_html( $r['ttl'] ); ?></h3>
            <?php endif; ?>
            <ul class="p-prd__speclis">
              <?php foreach ( $items as $it ) : ?>
                <li><?php echo esc_html( $it ); ?></li>
              <?php endforeach; ?>
            </ul>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  </div>
</section>
<?php endif; ?>

<?php
/* =========== リモコン（エコキュート） ===========
   標準仕様のすぐ下。写真・名前（品番）・説明のカード（2026/12/18 ユーザー「標準仕様の下にリモコンじょうほういれるところつくって。写真つきで」） */
$ymkrf_rms = array();
foreach ( (array) ( $d['remotes'] ?? array() ) as $ymkrf_r ) {
  $ymkrf_r = (array) $ymkrf_r;
  if ( trim( (string) ( $ymkrf_r['ttl'] ?? '' ) ) !== '' || trim( (string) ( $ymkrf_r['text'] ?? '' ) ) !== '' || (int) ( $ymkrf_r['img'] ?? 0 ) ) $ymkrf_rms[] = $ymkrf_r;
}
if ( $ymkrf_rms ) : ?>
<section class="l-section">
  <div class="l-wrap">
    <h2 class="p-prd__bar">リモコン</h2>
    <ul class="p-prd__remotes">
      <?php foreach ( $ymkrf_rms as $ymkrf_r ) :
        $ymkrf_rt  = trim( (string) ( $ymkrf_r['ttl'] ?? '' ) );
        $ymkrf_rx  = trim( (string) ( $ymkrf_r['text'] ?? '' ) );
        $ymkrf_ra  = trim( (string) ( $ymkrf_r['alt'] ?? '' ) );
        if ( $ymkrf_ra === '' ) $ymkrf_ra = trim( get_the_title() . ' ' . $ymkrf_rt ); ?>
        <li class="p-prd__remote">
          <?php if ( (int) ( $ymkrf_r['img'] ?? 0 ) ) : ?>
            <div class="p-prd__remote__pic"><?php echo ymkrf_img( (int) $ymkrf_r['img'], 'medium_large', $ymkrf_ra ); /* phpcs:ignore */ ?></div>
          <?php endif; ?>
          <div class="p-prd__remote__body">
            <?php if ( $ymkrf_rt !== '' ) : ?><h3 class="p-prd__remote__ttl"><?php echo esc_html( $ymkrf_rt ); ?></h3><?php endif; ?>
            <?php if ( $ymkrf_rx !== '' ) : ?><p class="p-prd__remote__text"><?php echo nl2br( esc_html( $ymkrf_rx ) ); ?></p><?php endif; ?>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>
<style>
  .p-prd__remotes{list-style:none;margin:0;padding:0;display:grid;gap:16px;grid-template-columns:minmax(0,1fr)}
  @media (min-width:768px){.p-prd__remotes{grid-template-columns:repeat(2,minmax(0,1fr))}}
  /* 写真は上に大きく、名前・説明はその下（2026/12/18 ユーザー「リモコンの写真小さいよ」。
     台所・浴室のリモコンを1枚に並べた横長の写真でも、大きく見えるように） */
  .p-prd__remote{display:flex;flex-direction:column;gap:14px;background:#fff;border:1px solid #eee3dc;border-radius:14px;padding:18px}
  .p-prd__remote__pic{width:100%;background:#fff;border-radius:10px;overflow:hidden;display:flex;justify-content:center;align-items:center}
  .p-prd__remote__pic img{width:100%;height:auto;max-height:300px;object-fit:contain;display:block}
  .p-prd__remote__ttl{margin:0 0 4px;font-size:16px;font-weight:900;line-height:1.5}
  .p-prd__remote__text{margin:0;font-size:14px;line-height:1.8;color:var(--ink-sub,#5b504b)}
</style>
<?php endif; ?>

<?php
/* =========== 保証（エコキュート） ===========
   リモコンのすぐ下。登録画面の「保証」に書いた文章をそのまま（改行も）出します（2026/12/18 ユーザー「保証のこと入れる箇所作って」） */
$ymkrf_wr = trim( (string) ( $d['warranty'] ?? '' ) );
if ( $ymkrf_wr !== '' ) : ?>
<section class="l-section">
  <div class="l-wrap">
    <h2 class="p-prd__bar">保証</h2>
    <div class="p-prd__warranty"><?php echo nl2br( esc_html( $ymkrf_wr ) ); ?></div>
  </div>
</section>
<style>
  .p-prd__warranty{background:#fff;border:1px solid #eee3dc;border-left:5px solid var(--brand,#fe3301);border-radius:12px;padding:18px 22px;font-size:15px;line-height:1.9;color:#3a2a22}
</style>
<?php endif; ?>

<?php if ( $d['features'] ) : ?>
<!-- =========== おすすめポイント =========== -->
<section class="l-section l-section--soft">
  <div class="l-wrap">
    <h2 class="p-prd__bar">おすすめポイント</h2>
    <?php
    $open = false; $no = 0;
    foreach ( $d['features'] as $r ) :
      $new_group = ( $r['gsub'] !== '' || $r['gttl'] !== '' );
      if ( $new_group ) :
        if ( $open ) echo '</div>' . "\n";
        $no = 0; $open = true;
        ?>
        <div class="p-prd__feature">
          <div class="p-prd__flabel">
            <img src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/img/character/char-anshin.webp' ); ?>"
                 width="503" height="640" alt="" loading="lazy">
            <div>
              <?php if ( $r['gsub'] ) : ?><span><?php echo esc_html( $r['gsub'] ); ?></span><?php endif; ?>
              <strong><?php echo esc_html( $r['gttl'] ); ?></strong>
            </div>
          </div>
      <?php endif; ?>

      <?php $no++; ?>
      <div class="p-prd__point">
        <span class="p-prd__pno">Point <?php echo (int) $no; ?></span><h3 class="p-prd__ptitle"><?php echo esc_html( $r['ttl'] ); ?></h3>
        <?php if ( $r['text'] ) : ?><p class="p-prd__ptext"><?php echo nl2br( esc_html( $r['text'] ) ); ?></p><?php endif; ?>
        <?php if ( $r['note'] ) : ?><p class="p-prd__pnote"><?php echo esc_html( $r['note'] ); ?></p><?php endif; ?>
        <?php
        /* 写真は何枚でも入れられます（2026/09/18 ユーザー指示）。
           前に「写真1・写真2」で入れたものも、そのまま出します。 */
        $pics = ( isset( $r['imgs'] ) && is_array( $r['imgs'] ) ) ? array_filter( array_map( 'intval', $r['imgs'] ) ) : array();
        if ( ! $pics ) {
          foreach ( array( 'img', 'img2' ) as $pk ) {
            if ( ! empty( $r[ $pk ] ) ) $pics[] = (int) $r[ $pk ];
          }
        }
        $pics = array_values( $pics );
        ?>
        <?php if ( $pics ) : ?>
          <?php
          $stack = ( count( $pics ) > 1 ) ? ' p-prd__pfig--stack' : '';
          /* 「白い枠をつける」にチェックを入れた図版だけ、白い下じきと細い枠を付けます。
             グラフや説明図（もともと白地）のときに使ってください。
             ふつうの写真は、枠なしのほうがきれいに見えます。 */
          $frame = ( isset( $r['frame'] ) && $r['frame'] !== '' ) ? ' p-prd__pfig--frame' : '';
          ?>
          <div class="p-prd__pfig p-prd__pfig--img<?php echo $stack . $frame; ?>">
            <?php
            /* 画像の説明（ALT）
               ① 登録画面で写真ごとに書いた説明があれば、それを使います
               ② 空のときは、そのポイントの見出しから作ります
                  （2枚以上あるときは「（2枚目）」を付けて、同じ文にしません） */
            $palts = ( isset( $r['alts'] ) && is_array( $r['alts'] ) ) ? array_values( $r['alts'] ) : array();
            $pcaps = ( isset( $r['caps'] ) && is_array( $r['caps'] ) ) ? array_values( $r['caps'] ) : array();
            foreach ( $pics as $pi => $pid ) :
              $palt = isset( $palts[ $pi ] ) ? trim( (string) $palts[ $pi ] ) : '';
              /* 登録画面で自動で入る ALT は「見出し（2枚目）」だけなので、
                 商品名が入っていないときは、頭にメーカー名・カテゴリ・商品名を付けます（2026/10/16） */
              if ( $palt !== '' && $d['name'] !== '' && mb_strpos( $palt, (string) $d['name'] ) === false ) {
                $palt = ymkrf_alt( $altb, $palt );
              }
              if ( $palt === '' ) {
                $palt = $r['ttl'];
                if ( $palt !== '' && count( $pics ) > 1 ) $palt .= '（' . ( $pi + 1 ) . '枚目）';
                $palt = ymkrf_alt( $altb, $palt );
              }
              $pcap = isset( $pcaps[ $pi ] ) ? trim( (string) $pcaps[ $pi ] ) : '';

              /* キャプションを入れた写真だけ、下に小さな文字を付けます */
              if ( $pcap !== '' ) {
                echo '<figure class="p-prd__pcap">' . ymkrf_img( $pid, 'large', $palt )
                   . '<figcaption>' . esc_html( $pcap ) . '</figcaption></figure>';
              } else {
                echo ymkrf_img( $pid, 'large', $palt );
              }
            endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    <?php if ( $open ) echo '</div>'; ?>
  </div>
</section>
<?php endif; ?>


<?php /* 2026/10/14 ユーザー指示「オススメオプションをリフォームヤマキシの
         標準工事費にふくまれる工事の前に持ってきて」。
         並び：おすすめポイント → おすすめオプション → 標準工事費込み → カタログ → 他のグレード */ ?>
<?php if ( $d['options'] ) : ?>
<!-- =========== おすすめオプション =========== -->
<section class="l-section">
  <div class="l-wrap">
    <h2 class="p-prd__bar">おすすめオプション</h2>
    <p class="p-prd__packnote">※現時点での参考価格となります。</p>
    <div class="p-prd__opts">
      <?php foreach ( $d['options'] as $r ) : ?>
        <article class="p-prd__opt">
          <div class="ph"><?php echo ymkrf_img( $r['img'], 'medium',
            ymkrf_alt( $altb, ( ! empty( $r['alt'] ) ? $r['alt'] : $r['name'] ) ) ); ?></div>
          <div>
            <h3><?php echo esc_html( $r['name'] ); ?></h3>
            <?php if ( $r['text'] ) : ?><p><?php echo nl2br( esc_html( $r['text'] ) ); ?></p><?php endif; ?>
            <?php if ( $r['price'] ) : ?>
              <?php /* マイナスの金額（値引き）も入れられるようにしています */
                $op = (int) $r['price']; ?>
              <p class="p-prd__optprice"><?php echo $op < 0 ? '−' : '+'; ?><?php echo esc_html( number_format( abs( $op ) ) ); ?>円<small>（税込）</small><?php
                if ( $r['note'] ) echo '<em>' . esc_html( $r['note'] ) . '</em>';
              ?></p>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>


<!-- =========== 標準工事費込み ===========
     一覧ページと同じ「標準工事費にふくまれる工事」のカードを出します。
     中身は inc/functions-product.php の ymkrf_pointnote() にあるので、
     直すときはそこ1か所を直せば一覧ページにも同じように効きます。 -->
<?php
$pn = $cat ? ymkrf_pointnote( $cat->slug ) : array();
if ( ! empty( $pn['items'] ) ) :
	$cname = $catname;
	if ( empty( $pn['note'] ) )     $pn['note']     = $cname . 'の標準工事費は、どの機種も一律同価格です。';
	if ( empty( $pn['itemsttl'] ) ) $pn['itemsttl'] = 'リフォームヤマキシの|標準工事費にふくまれる工事';
?>
<section class="l-section l-section--soft">
  <div class="l-wrap">
    <div class="p-cat__calc p-cat__calc--steps">
      <p class="p-cat__stepsttl"><span><?php
        /* 「|」を、スマホだけで効く改行に置きかえます */
        echo str_replace( '|', '<br class="xs-only">', esc_html( $pn['itemsttl'] ) );
      ?></span></p>
      <ol class="p-cat__steps">
        <?php foreach ( $pn['items'] as $i => $w ) : ?>
          <li class="p-cat__step">
            <span class="p-cat__stepnum"><?php echo (int) ( $i + 1 ); ?></span>
            <span class="p-cat__stepicon"><?php echo ymkrf_work_icon( $w['icon'] ); /* phpcs:ignore */ ?></span>
            <span class="p-cat__stepname"><?php echo esc_html( $w['name'] ); ?></span>
            <?php if ( ! empty( $w['sub'] ) ) : ?>
              <span class="p-cat__stepsub"><?php echo esc_html( $w['sub'] ); ?></span>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ol>

      <?php if ( ! empty( $pn['note'] ) ) : ?>
        <p class="p-cat__calcnote"><?php echo ymkrf_brk( $pn['note'] ) /* phpcs:ignore */; ?></p>
      <?php endif; ?>
      <?php if ( ! empty( $pn['note2'] ) ) : ?>
        <p class="p-cat__calcnote2"><?php echo ymkrf_brk( $pn['note2'] ) /* phpcs:ignore */; ?></p>
      <?php endif; ?>
    </div>

  </div>
</section>
<?php endif; ?>

<?php
/* メーカーのデジタルカタログ（2026/10/13）。URLが入っている商品だけ出ます。
   他のグレードのすぐ上に置きます（2026/10/14 ユーザー指示
   「メーカーのデジタルカタログをキッチンマルシェ（他のグレード）の上にもってきて」）。
   ※前は「他のグレードがあるとき」の中に入っていて、他のグレードが無い商品では
     カタログもオプションも出ていませんでした。いまはいつも出ます。 */
if ( function_exists( 'ymkrf_catalog_card' ) ) {
	$ymkrf_mk = $maker ? ( is_object( $maker ) && isset( $maker->name ) ? $maker->name : (string) $maker ) : '';
	ymkrf_catalog_card( get_the_ID(), $ymkrf_mk, get_the_title() );
}
?>

<?php if ( $sib['prev'] || $sib['next'] ) : ?>
<!-- =========== 前後の商品（グレード） =========== -->
<section class="l-section">
  <div class="l-wrap">
    <h2 class="p-prd__bar"><?php echo esc_html( ymkrf_cat_brand( $cat ) ); ?></h2>
    <?php
    /* 左右2枠。上（または下）のグレードが無い商品では、
       枠が片方だけになって寂しいので、代わりに一覧への案内を入れます。 */
    /* グレードがあるのはパック商品（キッチン・お風呂・トイレ・洗面化粧台）だけ。
       レンジフードなどは「グレードを戻す／グレードUP」ではなく「前の商品／次の商品」（2026/12/09 ユーザー
       「グレードを戻す っていうのはちょっとちがうな」） */
    $ymkrf_grade_nav = ! ( $cat && ! is_wp_error( $cat ) && function_exists( 'ymkrf_product_is_pack_cat' ) )
      || ymkrf_product_is_pack_cat( $cat->slug );
    $ymkrf_lbl_prev = $ymkrf_grade_nav ? '← グレードを戻す' : '← 前の商品';
    $ymkrf_lbl_next = $ymkrf_grade_nav ? 'グレードUP →' : '次の商品 →';
    $ymkrf_lbl_list = $ymkrf_grade_nav ? '他のグレードの' . $catname . 'を見る' : 'ほかの' . $catname . 'を見る';
    $slots = array();
    if ( $sib['prev'] ) $slots[] = array( 'id' => $sib['prev'], 'label' => $ymkrf_lbl_prev );
    if ( $sib['next'] ) $slots[] = array( 'id' => $sib['next'], 'label' => $ymkrf_lbl_next );

    if ( count( $slots ) < 2 && $cat ) {
      if ( ! $sib['prev'] ) {
        /* いちばん安い商品。下のグレードが無いので、左の枠に一覧への案内を入れます */
        array_unshift( $slots, array(
          'id'    => 0,
          'label' => '',
          'name'  => $ymkrf_lbl_list,
          'url'   => get_term_link( $cat ),
        ) );
      } else {
        /* いちばん高い商品。上が無いので「グレードUP →」は付けません。
           上のグレードが増えれば、自動でその商品に置き換わります */
        $slots[] = array(
          'id'    => 0,
          'label' => '',
          'name'  => $ymkrf_lbl_list,
          'url'   => get_term_link( $cat ),
        );
      }
    }
    ?>
    <div class="p-prd__nav<?php echo ( count( $slots ) < 2 ) ? ' p-prd__nav--one' : ''; ?>">
      <?php foreach ( $slots as $s ) :
        $id  = $s['id'];
        $sd  = $id ? ymkrf_product_data( $id ) : null;
        $url = $id ? get_permalink( $id ) : $s['url'];
      ?>
        <a class="p-prd__navcard<?php echo $id ? '' : ' p-prd__navcard--list'; ?>" href="<?php echo esc_url( $url ); ?>">
          <div class="ph"><?php echo ( $id && has_post_thumbnail( $id ) ) ? get_the_post_thumbnail( $id, 'thumbnail' ) : ''; ?></div>
          <div>
            <?php if ( $s['label'] !== '' ) : ?>
              <span class="p-prd__navlabel"><?php echo esc_html( $s['label'] ); ?></span>
            <?php endif; ?>
            <span class="p-prd__navname"><?php
              echo esc_html( $sd
                ? ( $sd['grade'] ? '【' . $sd['grade'] . '】' : '' ) . $sd['name']
                : $s['name'] );
            ?></span>
            <?php if ( $sd && $sd['total'] ) : ?>
              <span class="p-prd__navprice"><?php echo esc_html( number_format( $sd['total'] ) ); ?>円（税込）</span>
            <?php endif; ?>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php /* 換気扇・レンジフードの商品ページの下に、ほかの換気扇のページへのバナー3つ（2026/12/10 ユーザー指示。inc/functions-vent.php） */
if ( function_exists( 'ymkrf_vent_banners' ) && function_exists( 'ymkrf_product_current_cat' ) && ymkrf_product_current_cat( get_the_ID() ) === 'ventilation' ) {
	ymkrf_vent_banners();
} ?>

<!-- =========== 施工事例 ===========
     その商品の施工事例を3件出します。
     「使った商品」でえらばれているもの → 商品名・型番が文字で入っているもの
     → 同じ部位のもの、の順にならびます
     （2026/09/24 ユーザー指示
       「まず商品名や型番が一致するものを上位にみせるようにできない？」）
-->
<?php
$wk_ids = function_exists( 'ymkrf_works_for_product' )
	? ymkrf_works_for_product( get_the_ID(), 3 ) : array();
if ( $wk_ids ) :
	$wk_cat  = ( ! empty( $d['cats'] ) && ! is_wp_error( $d['cats'] ) ) ? $d['cats'][0] : null;
	$wk_term = $wk_cat ? get_term_by( 'slug', $wk_cat->slug, 'ymkrf_works_cat' ) : null;
	$wk_more = ( $wk_term && ! is_wp_error( $wk_term ) )
		? get_term_link( $wk_term ) : get_post_type_archive_link( 'ymkrf_works' );
	if ( is_wp_error( $wk_more ) ) $wk_more = get_post_type_archive_link( 'ymkrf_works' );
?>
<section class="l-section" id="works">
  <div class="l-wrap">
    <div class="c-head">
      <span class="c-head__en">WORKS</span>
      <h2 class="c-head__title"><?php echo esc_html( $d['name'] ); ?>の施工事例</h2>
      <p class="c-head__lead">石川・福井の実際のお宅で、どう変わったか。金額も公開しています。</p>
    </div>
    <div class="p-works__grid">
      <?php foreach ( $wk_ids as $wid ) :
        $GLOBALS['post'] = get_post( $wid ); setup_postdata( $GLOBALS['post'] );
        if ( function_exists( 'ymkrf_works_card' ) ) ymkrf_works_card();
      endforeach; wp_reset_postdata(); ?>
    </div>
    <?php if ( $wk_more ) : ?>
      <a class="c-more" href="<?php echo esc_url( $wk_more ); ?>">施工事例をもっと見る</a>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<!-- =========== お役立ち情報（コラム） ===========
     この商品に紐づけたコラムを出します。
     紐づけが無いときは、同じ分類のコラムでうめます
     （2026/09/24 ユーザー指示
       「コラム登録ぺージに商品や場所を選択できるものが必要じゃないかな？」）
-->
<?php
$col_ids = function_exists( 'ymkrf_columns_for_product' )
	? ymkrf_columns_for_product( get_the_ID(), 3 ) : array();
if ( $col_ids ) :
	$col_name = ( ! empty( $d['cats'] ) && ! is_wp_error( $d['cats'] ) ) ? $d['cats'][0]->name : '';
?>
<section class="l-section l-section--soft" id="column">
  <div class="l-wrap">
    <div class="c-head">
      <span class="c-head__en">COLUMN</span>
      <h2 class="c-head__title"><?php
        echo esc_html( $col_name !== '' ? $col_name . 'を選ぶ前に' : 'リフォームお役立ち情報' ); ?></h2>
    </div>
    <div class="p-col__cards">
      <?php foreach ( $col_ids as $cid ) :
        $GLOBALS['post'] = get_post( $cid ); setup_postdata( $GLOBALS['post'] );
        if ( function_exists( 'ymkrf_column_card' ) ) ymkrf_column_card();
      endforeach; wp_reset_postdata(); ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- =========== 最後のご案内 =========== -->
<section class="l-section">
  <div class="l-wrap">
    <div class="p-pagecta">
      <img class="p-pagecta__chara" src="<?php echo esc_url( get_stylesheet_directory_uri() . '/assets/img/character/char-search-fly.webp' ); ?>"
           width="480" height="480" alt="" loading="lazy">
      <h2 class="p-pagecta__title"><span class="marker">まずは、現物を見に<br class="xs-only">いらしてください</span></h2>
      <p class="p-pagecta__text">
        ショールームには北陸最大級の<br class="xs-only">住宅設備を展示しています。<br>
        見積り・現地調査は無料。<br class="xs-only">しつこい営業はいたしません。
      </p>
      <?php ymkrf_product_cta( 'product-bottom', true ); ?>
    </div>
  </div>
</section>

</main>

<?php
/* ---- 構造化データ（Googleの検索結果に価格などが出ることがあります） ---- */
$ld = array(
	'@context' => 'https://schema.org',
	'@type'    => 'Product',
	'name'     => ( $d['grade'] ? '【' . $d['grade'] . '】' : '' ) . $d['name'] . ( $d['size'] ? ' ' . $d['size'] : '' ),
	'category' => $catname !== '' ? $catname . 'リフォーム' : 'リフォーム',
	'url'      => get_permalink(),
);
if ( $maker )            $ld['brand'] = array( '@type' => 'Brand', 'name' => $maker->name );
if ( has_post_thumbnail() ) $ld['image'] = get_the_post_thumbnail_url( null, 'large' );
if ( $d['total'] ) {
	$ld['offers'] = array(
		'@type'         => 'Offer',
		'price'         => (string) $d['total'],
		'priceCurrency' => 'JPY',
		'availability'  => 'https://schema.org/InStock',
		'url'           => get_permalink(),
		'seller'        => array(
			'@type'      => 'HomeAndConstructionBusiness',
			'name'       => 'リフォームヤマキシ（株式会社山岸）',
			'telephone'  => '0800-777-3331',
			'areaServed' => array( '石川県', '福井県' ),
		),
	);
}
echo '<script type="application/ld+json">' . wp_json_encode( $ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";

$crumbs = array(
	array( 'ホーム', home_url( '/' ) ),
	array( '商品・価格', ymkrf_products_url() ),
);
if ( $cat ) $crumbs[] = array( $catname, get_term_link( $cat ) );
$crumbs[] = array( ( $d['grade'] ? '【' . $d['grade'] . '】' : '' ) . $d['name'], get_permalink() );

$items = array();
foreach ( $crumbs as $i => $c ) {
	$items[] = array( '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1] );
}
echo '<script type="application/ld+json">' . wp_json_encode( array(
	'@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $items,
), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";

endwhile;

get_footer();
