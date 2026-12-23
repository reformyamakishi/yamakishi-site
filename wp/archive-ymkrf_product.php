<?php
/**
 * archive-ymkrf_product.php ─ 商品・価格一覧（/products/）
 *
 * 置き場所： wp-content/themes/ymkrf/archive-ymkrf_product.php
 *
 * このページは「リンクの受け皿」です。
 * トップページやメニューには、まだ商品を入れていない分類
 * （エコキュート・IH・玄関ドア…）のボタンも並んでいます。
 * それらは inc/functions-product.php の ymkrf_cat_url() を通して
 * かならずこのページに来るようにしてあります。
 * ですので、ここは「どの分類があるか」がひと目で分かる形にしています。
 *
 * カードの金額は、その分類に入っている商品のいちばん安いセット価格を
 * その場で数えて出しています。商品を足せば自動で変わります。
 */

if ( ! defined( 'ABSPATH' ) ) exit;

$asset = get_stylesheet_directory_uri();

/* 出す順番と、カードに使う写真・ひとこと説明。
   写真は トップページのパック価格と同じものを使っています。 */
$cards = array(
	'kitchen'    => array( 'ttl' => 'キッチン',            'photo' => 'price-kitchen',    'desc' => 'クリナップ・LIXIL・TOTOなど主要メーカーを、標準工事費込みで。' ),
	/* 売っているのはユニットバスなので、商品側は「ユニットバス」で呼びます
	   （2026/09/25 ユーザー指示）。説明文に「お風呂」を残しています。 */
	'bathroom'   => array( 'ttl' => 'ユニットバス',         'photo' => 'price-bath',      'desc' => 'お風呂まるごと交換。断熱浴槽で冬もあたたか。工期は3〜5日が目安です。' ),
	'toilet'     => array( 'ttl' => 'トイレ',              'photo' => 'price-toilet',     'desc' => '最短半日で交換完了。お掃除がラクな最新モデルにも対応します。' ),
	'lavatory'   => array( 'ttl' => '洗面化粧台',           'photo' => 'price-washstand',  'desc' => '朝の身支度がしやすく。収納が増えて、掃除もラクになります。' ),
	/* 給湯器は、背景をぬいた画像（PNG）を使います。'cut' => true が目じるしです */
	'boiler'     => array( 'ttl' => '給湯器',              'photo' => 'price-boiler-cut', 'cut' => true,
	                       'desc' => 'お湯が出ない、というときもすぐお伺いします。在庫のある機種なら工期は半日。' ),
	'ecocute'    => array( 'ttl' => 'エコキュート',         'photo' => 'price-ecocute',    'desc' => '電気でお湯をつくるので、光熱費をおさえられます。補助金の対象です。' ),
	/* 外壁・屋根は、商品からは外しました
	   （2026/09/17 ユーザー指示「商品に、外壁・屋根は削除」）
	   外壁は専門サイトでご案内しているためです。 */
	/* 名前は、商品の大分類（ダッシュボード）と同じ「窓・断熱」に（2026/11/05 ユーザー「中で合わせて」） */
	'window'     => array( 'ttl' => '窓・断熱',            'photo' => '',                 'desc' => '内窓をつけるだけでも、寒さと結露がぐんと減ります。補助金の対象です。' ),
	/* 内装・改装は、商品ではなくパック料金でご案内します
	   （2026/09/17 ユーザー指示。いただいたチラシの内容）
	   商品が0件でも「準備中」に落とさず、そのまま一覧に出します。 */
	/* 内装・改装のページ（/products/renovation/）につなぎます（2026/11/05 ユーザー「もうこのページで詳細見せて」。前はクロス・床につながっていた） */
	/* 2026/12/22 床は「壁・床・天井」に分けたので、説明から床を外し、価格は内装・改装の商品から自動で出します */
	/* 2026/12/22 内装・改装は「お部屋リフォーム（interior）」にまとめたので、カードは出しません（下の自動のカードに入ります） */
	/* （内装・改装のカードは外しました） */
);

/* それぞれの分類に商品が何件あるか、いちばん安いセット価格はいくらか */
$ready = array();   // 商品が入っている分類
$soon  = array();   // まだ準備中の分類

foreach ( $cards as $slug => $c ) {

	/* 商品を登録しない分類（内装・改装など）は、数えずにそのまま並べます */
	if ( ! empty( $c['always'] ) ) {
		$c['slug']  = $slug;
		$c['count'] = 0;
		$ready[]    = $c;
		continue;
	}

	$term = get_term_by( 'slug', $slug, 'ymkrf_product_cat' );
	if ( ! $term || is_wp_error( $term ) || ! $term->count ) {
		$soon[] = $c['ttl'];
		continue;
	}

	$ids = get_posts( array(
		'post_type'      => 'ymkrf_product',
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'post_status'    => 'publish',
		'tax_query'      => array( array(
			'taxonomy' => 'ymkrf_product_cat', 'field' => 'term_id', 'terms' => $term->term_id,
		) ),
	) );

	$min = 0;
	foreach ( (array) $ids as $pid ) {
		$v = (int) get_post_meta( $pid, '_ymkrf_total', true );
		if ( ! $v ) $v = (int) get_post_meta( $pid, '_ymkrf_work', true )
		                + (int) get_post_meta( $pid, '_ymkrf_item', true );
		if ( $v && ( ! $min || $v < $min ) ) $min = $v;
	}

	$c['slug']  = $slug;
	/* count はいま画面には出していません（2026/09/01 ユーザー指示）。
	   また出したくなったときのために、数だけは取っておきます。 */
	$c['count'] = count( (array) $ids );
	$c['min']   = $min;
	$ready[]    = $c;
}

/* ------------------------------------------------------------
   上の表にない分類も、公開中の商品が1件でもあれば自動でカードを出します
   （2026/12/11 ユーザー「このぺージってふえるよね？」「ここにいれないでどこで見せるの？」）
   ・置き場所：エコキュートのあと、窓・断熱の前
   ・説明の一行：ダッシュボードの「商品カテゴリ」の説明（空なら下の文）
   ・写真：換気扇・レンジフードは、キッチンのレンジフードの写真。ほかは、その分類の新しい商品写真
   ・出さない分類：外壁・屋根（専門サイト）、クロス・床（「内装・改装」にまとめている）、水まわり4点セット（上の大きなカード）
   ------------------------------------------------------------ */
$auto_skip  = array( 'outer-wall', 'pack4' );   /* 2026/12/22 壁・床・天井（interior）もカードを出すように（内装・改装と分けたため） */
$auto_desc  = array(
	'ventilation' => 'キッチンのレンジフードから、浴室・脱衣所の暖房機まで。取り外し・処分・取り付けまで込みです。',
	'cooktop'     => 'IHクッキングヒーター・ガスコンロの入れ替えを、工事費込みの価格で。',
	'interior'    => '壁紙（クロス）・床・天井の張り替えを、材料費・工事費込みのパック料金で。',
);
$auto_cards = array();
$all_terms  = get_terms( array( 'taxonomy' => 'ymkrf_product_cat', 'hide_empty' => true ) );
foreach ( is_wp_error( $all_terms ) ? array() : $all_terms as $t ) {
	if ( isset( $cards[ $t->slug ] ) || in_array( $t->slug, $auto_skip, true ) ) continue;
	$ids = get_posts( array(
		'post_type' => 'ymkrf_product', 'posts_per_page' => -1, 'fields' => 'ids', 'post_status' => 'publish',
		'orderby' => 'date', 'order' => 'DESC',
		'tax_query' => array( array( 'taxonomy' => 'ymkrf_product_cat', 'field' => 'term_id', 'terms' => $t->term_id ) ),
	) );
	if ( ! $ids ) continue;
	$min = 0;
	$img = '';
	foreach ( $ids as $pid ) {
		$v = (int) get_post_meta( $pid, '_ymkrf_total', true );
		if ( ! $v ) $v = (int) get_post_meta( $pid, '_ymkrf_work', true ) + (int) get_post_meta( $pid, '_ymkrf_item', true );
		if ( $v && ( ! $min || $v < $min ) ) $min = $v;
		if ( $img === '' && has_post_thumbnail( $pid ) ) $img = get_the_post_thumbnail_url( $pid, 'medium_large' );
	}
	$cut = true;   /* 商品写真は切らずに全体を見せる（白い背景） */
	if ( $t->slug === 'ventilation' ) {
		$aid = (int) get_option( 'ymkrf_vent_kitchen_img', 20413 );
		if ( $aid && wp_attachment_is_image( $aid ) ) { $img = wp_get_attachment_image_url( $aid, 'medium_large' ); $cut = false; }
	}
	$desc = trim( wp_strip_all_tags( (string) $t->description ) );
	if ( $desc === '' ) $desc = isset( $auto_desc[ $t->slug ] ) ? $auto_desc[ $t->slug ] : $t->name . 'の交換を、取り外し・処分・取り付けまで込みの価格でご案内します。';
	$auto_cards[] = array( 'ttl' => $t->name, 'photo' => '', 'img_url' => $img, 'cut' => $cut && $img !== '', 'desc' => $desc,
	                       'slug' => $t->slug, 'count' => count( $ids ), 'min' => $min );
}
if ( $auto_cards ) {
	$at = count( $ready );
	foreach ( $ready as $i => $c ) { if ( $c['slug'] === 'window' ) { $at = $i; break; } }
	array_splice( $ready, $at, 0, $auto_cards );
}

/* リフォームメニューの見た目（トップページの home.css から、メニューの分だけ menu.css に分けました。2026/12/22） */
wp_enqueue_style( 'ymkrf-menu', get_stylesheet_directory_uri() . '/assets/css/menu.css', array( 'ymkrf-common' ), defined( 'YMKRF_VER' ) ? YMKRF_VER : null );

get_header();
?>

<!-- =========== パンくず =========== -->
<nav class="p-breadcrumb" aria-label="パンくずリスト">
  <ol class="p-breadcrumb__list">
    <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">ホーム</a></li>
    <li>商品・価格一覧</li>
  </ol>
</nav>

<main id="main">

<!-- =========== ページ見出し =========== -->
<div class="p-pagehead">
  <div class="l-wrap p-pagehead__inner">
    <span class="p-pagehead__en">PRODUCTS</span>
    <h1 class="p-pagehead__title">商品・価格一覧</h1>
    <p class="p-pagehead__lead">
      本体・標準工事費・古い設備の撤去・処分費・保証まで<br class="xs-only">すべて込みの安心パック価格！<br>
      追加の工事が必要なときは、着工前にかならずお見積りをお出しします。
    </p>
  </div>
</div>

<section class="l-section">
  <div class="l-wrap">

    <?php if ( $ready ) : ?>
      <div class="p-price__grid">

        <!-- 水まわり4点パックは分類ではなく専用ページなので、ここだけ手書きです -->
        <div class="p-price__card p-price__card--feature" data-reveal>
          <p class="p-price__badge">WEB限定・いちばん人気</p>
          <div class="p-price__photo">
            <picture>
              <source srcset="<?php echo $asset; ?>/assets/img/top/price-pack4.webp" type="image/webp">
              <img src="<?php echo $asset; ?>/assets/img/top/price-pack4.jpg" width="1200" height="900"
                   alt="水まわり4点パック（キッチン・お風呂・洗面化粧台・トイレ）" loading="lazy" decoding="async">
            </picture>
          </div>
          <div class="p-price__body">
            <h2 class="p-price__name">水まわり4点パック</h2>
            <p class="p-price__desc">キッチン・お風呂・洗面化粧台・トイレをまとめて。別々に頼むよりぐんとおトクです。</p>
            <p class="p-price__yen"><span class="above above--all"><i class="fuki">工事費も<br>処分費も</i><b>全部コミコミ!!</b></span><span class="p-price__amount"><span class="num">162<span class="dec">.8</span></span><span class="unit">万円〜<small class="tax">（税込）</small></span></span></p>
            <a class="p-price__link" href="<?php echo esc_url( ymkrf_cat_url( 'pack4' ) ); ?>">4つのプランを見る</a>
          </div>
        </div>

        <?php foreach ( $ready as $i => $c ) : ?>
          <div class="p-price__card" data-reveal<?php echo $i % 3 ? ' data-reveal-delay="' . ( ( $i % 3 ) * 80 ) . '"' : ''; ?>>

            <?php $cut = ! empty( $c['cut'] ); ?>
            <div class="p-price__photo<?php echo $cut ? ' p-price__photo--cut' : ''; ?>">
              <?php if ( ! empty( $c['img_url'] ) ) : /* 自動で足したカード（メディアの写真） */ ?>
                <img class="<?php echo $cut ? 'p-price__img--cut' : ''; ?>" src="<?php echo esc_url( $c['img_url'] ); ?>"
                     alt="<?php echo esc_attr( $c['ttl'] ); ?>のリフォーム" loading="lazy" decoding="async">
              <?php elseif ( $c['photo'] ) : ?>
                <picture>
                  <source srcset="<?php echo esc_url( $asset . '/assets/img/top/' . $c['photo'] . '.webp' ); ?>" type="image/webp">
                  <img class="<?php echo $cut ? 'p-price__img--cut' : ''; ?>"
                       src="<?php echo esc_url( $asset . '/assets/img/top/' . $c['photo'] . ( $cut ? '.png' : '.jpg' ) ); ?>"
                       <?php if ( ! $cut ) : ?>width="1200" height="900"<?php endif; ?>
                       alt="<?php echo esc_attr( $c['ttl'] ); ?>のリフォーム" loading="lazy" decoding="async">
                </picture>
              <?php else : ?>
                ［写真］<?php echo esc_html( $c['ttl'] ); ?>
              <?php endif; ?>
            </div>

            <div class="p-price__body">
              <h2 class="p-price__name"><?php echo esc_html( $c['ttl'] ); ?></h2>
              <p class="p-price__desc"><?php echo esc_html( $c['desc'] ); ?></p>

              <?php if ( $c['min'] ) : ?>
                <?php
                /* 円 → 「◯◯.◯万円」。トップページと同じ見た目にそろえます。
                   10000で割り切れるときは小数点以下を出しません。 */
                $man  = $c['min'] / 10000;
                $intp = (int) floor( $man );
                $dec  = rtrim( rtrim( number_format( $man - $intp, 2, '.', '' ), '0' ), '.' );
                $dec  = ( $dec === '0' || $dec === '' ) ? '' : substr( $dec, 1 );  // 「.8」の形
                ?>
                <?php
                /* 吹き出しの文言。カテゴリごとに変えたいときは
                   上の $cards に 'fuki' => '材料費も<br>工事費も' を足してください。 */
                $fuki = ! empty( $c['fuki'] ) ? $c['fuki'] : '工事費も<br>処分費も';
                ?>
                <p class="p-price__yen">
                  <span class="above above--all"><i class="fuki"><?php
                    echo $fuki; /* phpcs:ignore ─ <br> だけ入ります */
                  ?></i><b>全部コミコミ!!</b></span>
                  <span class="p-price__amount">
                    <span class="num"><?php echo esc_html( $intp ); ?><?php
                      if ( $dec ) echo '<span class="dec">' . esc_html( $dec ) . '</span>'; ?></span>
                    <span class="unit">万円〜<small class="tax">（税込）</small></span>
                  </span>
                </p>
              <?php endif; ?>

              <?php /* 「（○機種）」は出しません（2026/09/01 ユーザー指示）。
                       機種の数はお客様が選ぶ材料にならず、
                       数が少ないカテゴリほど品ぞろえが悪く見えてしまうためです。 */ ?>
              <a class="p-price__link" href="<?php echo esc_url( ymkrf_cat_url( $c['slug'] ) ); ?>">
                <?php echo esc_html( ! empty( $c['link'] ) ? $c['link'] : $c['ttl'] . 'の商品を見る' ); ?>
              </a>
            </div>

          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ( $soon ) : ?>
      <div class="p-cat__group" style="margin-top:48px">
        <h2 class="p-cat__groupttl">ただいま準備中</h2>
        <p class="p-cat__groupsub">
          <?php echo esc_html( implode( '／', $soon ) ); ?> は、ページを準備しています。<br>
          お急ぎの方は、LINEかお電話でお気軽にお問い合わせください。すぐにお見積りいたします。
        </p>
      </div>
    <?php endif; ?>

  </div>
</section>

<!-- =========== リフォームメニュー（トップページと同じ。2026/12/22 ユーザー「商品・価格ぺージのところに、リフォームメニューがありません」） =========== -->
<?php get_template_part( 'ymkrf-part-menu', null, array( 'soft' => false ) ); ?>

<!-- =========== 最後のご案内 =========== -->
<section class="l-section l-section--soft">
  <div class="l-wrap">
    <div class="p-pagecta">
      <img class="p-pagecta__chara"
           src="<?php echo esc_url( $asset . '/assets/img/character/char-search-fly.webp' ); ?>"
           width="480" height="480" alt="" loading="lazy">
      <h2 class="p-pagecta__title"><span class="marker">まずは、現物を見に<br class="xs-only">いらしてください</span></h2>
      <p class="p-pagecta__text">
        ショールームには北陸最大級の<br class="xs-only">住宅設備を展示しています。<br>
        見積り・現地調査は無料。<br class="xs-only">しつこい営業はいたしません。
      </p>
      <?php ymkrf_product_cta( 'products-archive', true ); ?>
    </div>
  </div>
</section>

</main>

<?php get_footer();
