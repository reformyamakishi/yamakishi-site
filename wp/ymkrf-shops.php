<?php
/**
 * ymkrf-shops.php ─ 店舗・対応エリア（/shops/）
 *
 * 置き場所： wp-content/themes/ymkrf/ymkrf-shops.php
 *
 * もとの資料：ユーザーからいただいたPDF2つ
 *   「店舗・ショールーム｜リフォームヤマキシ」（本番サイト /shops/）
 *   「店舗のご案内｜株式会社 ヤマキシ」（コーポレートサイト）
 *
 * ★地図について
 *   Googleマップは「貼り込み（埋め込み）」ではなく、ただのリンクにしています。
 *   埋め込みだとGoogle Cloudの課金対象になることがあるためです。
 *   リンクなら費用はかかりません。ここは変えないでください。
 *
 * ★内容を直すとき
 *   店舗の情報は、下の $shops を直せば、画面と検索エンジン用のデータの両方が変わります。
 *
 * ※「追加請求はありません」といった言い切りは書かないでください。
 */

if ( ! defined( 'ABSPATH' ) ) exit;

$asset = get_stylesheet_directory_uri();

/* 店舗の情報は inc/functions-shops.php にまとめてあります。
   直すときはそちらを直してください。お問い合わせページにも反映されます。 */
$shops = ymkrf_shops();

/* 市町から担当のお店を引く表（inc/functions-shops.php にまとめています。
   /flyer/ でも同じ表を使っています） */
$cities = ymkrf_shop_cities();

/* お店ごとの「担当エリア」と、そのエリアの件数。
   ③の地図の案内と、④のカードの数字に使います。
   （2026/09/23 ユーザー承認「①〜④ 全部やってみましょう」） */
$shopareas = array();
foreach ( $shops as $s0 ) {
	if ( empty( $s0['slug'] ) ) continue;

	$rows = array(); $w = 0; $v = 0;
	foreach ( (array) ( isset( $s0['areas'] ) ? $s0['areas'] : array() ) as $a0 ) {

		$part = ( strpos( $a0, '（一部）' ) !== false );
		$cty  = trim( str_replace( '（一部）', '', $a0 ) );
		if ( function_exists( 'ymkrf_area_clean' ) ) $cty = ymkrf_area_clean( $cty );
		if ( $cty === '' ) continue;

		$rm = function_exists( 'ymkrf_area_roman' ) ? ymkrf_area_roman( $cty ) : '';
		$cn = function_exists( 'ymkrf_area_counts' ) ? ymkrf_area_counts( $cty ) : array( 'works' => 0, 'voices' => 0 );

		$w += (int) $cn['works'];
		$v += (int) $cn['voices'];

		$rows[] = array(
			/* 「金沢市（北・東エリア）」のかっこ書きは、そのまま見せます（2026/10/27） */
			'name' => trim( (string) preg_replace( '/^(石川県|福井県|富山県)/u', '', trim( $a0 ) ) ),
			'url'  => ( $rm !== '' && function_exists( 'ymkrf_area_url' ) ) ? ymkrf_area_url( $rm ) : '',
		);
	}
	$shopareas[ $s0['slug'] ] = array(
		'name'   => $s0['name'],
		'areas'  => $rows,
		'works'  => $w,
		'voices' => $v,
	);
}

/* 名前を引くための表 */
$byslug = array();
foreach ( $shops as $s ) $byslug[ $s['slug'] ] = $s['name'];

/* Googleマップは「貼り込み」ではなく、ただのリンクにします（費用がかからないため） */
function ymkrf_map_url( $addr ) {
	return 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode( 'ヤマキシ ' . $addr );
}

/* 検索エンジン用のデータ（お店ごと） */
$ld = array();
foreach ( $shops as $s ) {
	if ( ! empty( $s['soon'] ) ) continue;   /* まだ開いていないお店は出しません */
	$one = array(
		'@context'    => 'https://schema.org',
		'@type'       => 'HomeAndConstructionBusiness',
		'name'        => 'リフォームヤマキシ ' . $s['name'],
		'parentOrganization' => array( '@type' => 'Organization', 'name' => '株式会社山岸' ),
		'telephone'   => $s['tel'],   /* 空のときは、下で外します */
		'address'     => array(
			'@type'           => 'PostalAddress',
			'addressCountry'  => 'JP',
			'addressRegion'   => $s['pref'],
			'streetAddress'   => str_replace( $s['pref'], '', $s['addr'] ),
		),
		'openingHours' => $s['ld'],
		'areaServed'   => array_map( function ( $c ) { return array( '@type' => 'City', 'name' => $c ); },
		                             array_map( function ( $a ) { return trim( (string) preg_replace( '/（[^）]*）$/u', '', trim( $a ) ) ); }, $s['areas'] ) ),
		'url'          => ymkrf_shop_url( $s['slug'] ),
		'image'        => get_stylesheet_directory_uri() . '/assets/img/shops/' . $s['slug'] . '.jpg',
	);
	/* 電話番号がまだ決まっていないお店は、空のまま出すと
	   検索エンジンに「番号なし」と伝わってしまうので、項目ごと外します。 */
	if ( $one['telephone'] === '' ) unset( $one['telephone'] );
	$ld[] = $one;
}

get_header();
?>

<nav class="p-breadcrumb" aria-label="パンくずリスト">
  <ol class="p-breadcrumb__list">
    <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">ホーム</a></li>
    <li>店舗・対応エリア</li>
  </ol>
</nav>

<main id="main">

<div class="p-pagehead">
  <div class="l-wrap p-pagehead__inner">
    <img class="p-pagehead__chara c-chara--float" src="<?php echo $asset; ?>/assets/img/character/char-truck.webp"
         width="640" height="359" alt="" loading="lazy" decoding="async">
    <span class="p-pagehead__en">SHOPS</span>
    <h1 class="p-pagehead__title">店舗・対応エリア</h1>
    <p class="p-pagehead__lead">
      石川県・福井県に<b>11店舗</b>。<br class="xs-only">
      お近くのお店から<b>およそ30分以内</b>でお伺いします。
    </p>
  </div>
</div>

<?php /* 見出しの強調は、背景の色をやめて、ロゴと同じ色の文字に（2026/12/21 ユーザー指示） */ ?>
<style>.p-shops__brandtxt{color:var(--brand,#fe3301)}
  .p-shopwhy{align-items:stretch}.p-shopwhy__card{box-sizing:border-box;height:100%}   /* 3つのカードの高さをそろえる（2026/12/22） */</style>
<!-- =========== 地図からえらぶ =========== -->
<?php /* 石川・福井の地図（チラシページと同じものです）。
         押すと、そのお店のところへ移動します。
         （2026/09/23 ユーザー指示「対応エリアの地図がなくなってない？」） */ ?>
<?php if ( function_exists( 'ymkrf_flyer_map' ) ) : ?>
<section class="l-section">
  <div class="l-wrap">
    <div class="c-head">
      <h2 class="c-head__title"><span class="p-shops__brandtxt">地図</span>からえらぶ</h2>
      <p class="c-head__lead">お店の名前を押すと、そのお店のご案内へ移動します。</p>
    </div>
    <?php ymkrf_flyer_map( $shops, '', '', 'shop' ); ?>

  </div>
</section>
<?php endif; ?>

<!-- =========== お住まいの市町から探す =========== -->
<section class="l-section l-section--soft">
  <div class="l-wrap l-wrap--narrow">
    <div class="c-head">
      <h2 class="c-head__title">お住まいの<span class="p-shops__brandtxt">市や町</span>から探す</h2>
      <p class="c-head__lead">お住まいの地域を押すと、その市や町のリフォームのご案内へ移動します。</p>
    </div>

    <?php foreach ( $cities as $pref => $list ) : ?>
      <div class="p-city" data-reveal>
        <p class="p-city__pref"><?php echo esc_html( $pref ); ?></p>
        <ul class="p-city__list">
          <?php foreach ( $list as $city => $slugs ) :
            /* カードまるごとが、その市町のページ（/area/kanazawa/）への
               リンクです。よけいな文字は置きません。
               （2026/09/23 ユーザー「特にことばいらなくない？
                 なんかごちゃごちゃして見える」）
               担当店舗は、行った先のページのいちばん上に出ます。 */
            $aslug = function_exists( 'ymkrf_area_roman' ) ? ymkrf_area_roman( $city ) : '';
            $ahref = ( $aslug !== '' ) ? ymkrf_area_url( $aslug ) : '#' . $slugs[0];
          ?>
            <li>
              <a class="p-city__go" href="<?php echo esc_url( $ahref ); ?>" data-shop="<?php echo esc_attr( $slugs[0] ); ?>">
                <span class="p-city__name"><?php echo esc_html( $city ); ?></span>
                <span class="p-city__shop"><?php
                  $ns = array();
                  foreach ( $slugs as $sg ) $ns[] = '<span class="p-shop__area">' . esc_html( $byslug[ $sg ] ) . '</span>';
                  echo implode( '<span class="p-shop__sep">／</span>', $ns );
                ?></span>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endforeach; ?>

    <p class="p-city__note" data-reveal>
      上に載っていない市町にお住まいの方も、まずはご相談ください。
      工事の内容・距離・規模によって、お伺いできるかどうかをご案内します。
    </p>
  </div>
</section>

<!-- =========== 店舗一覧 =========== -->
<?php
$pref_now = '';
foreach ( $shops as $s ) :
	if ( $s['pref'] !== $pref_now ) :
		if ( $pref_now !== '' ) echo "    </div>\n  </div>\n</section>\n";
		$pref_now = $s['pref'];
		$soft = ( $pref_now === '石川県' ) ? ' l-section--soft' : '';
?>
<section class="l-section<?php echo $soft; ?>" id="pref-<?php echo ( $pref_now === '石川県' ) ? 'ishikawa' : 'fukui'; ?>">
  <div class="l-wrap">
    <div class="c-head">
      <h2 class="c-head__title"><span class="p-shops__brandtxt"><?php echo esc_html( $pref_now ); ?></span>のお店</h2>
    </div>
    <div class="p-shoplist">
<?php endif; ?>

    <div class="p-shop<?php echo ! empty( $s['soon'] ) ? ' p-shop--soon' : ''; ?>" id="<?php echo esc_attr( $s['slug'] ); ?>" data-reveal>

      <div class="p-shop__head">
        <h3 class="p-shop__name"><a href="<?php echo esc_url( ymkrf_shop_url( $s['slug'] ) ); ?>"><?php echo esc_html( $s['name'] ); ?></a></h3>
        <?php if ( $s['sr'] ) : ?>
          <span class="p-shop__badge">ショールームあります</span>
        <?php endif; ?>
      </div>

      <div class="p-shop__body">

      <div class="p-shop__media">
      <?php if ( empty( $s['nophoto'] ) ) : ?>
        <figure class="p-shop__photo p-shop__photo--main">
          <picture>
            <source srcset="<?php echo $asset; ?>/assets/img/shops/<?php echo esc_attr( $s['slug'] ); ?>.webp" type="image/webp">
            <img src="<?php echo $asset; ?>/assets/img/shops/<?php echo esc_attr( $s['slug'] ); ?>.jpg"
                 width="680" height="400"<?php if ( ! empty( $s['pos'] ) ) : ?> style="object-position:<?php echo esc_attr( $s['pos'] ); ?>"<?php endif; ?>
                 alt="リフォームヤマキシ <?php echo esc_attr( $s['name'] ); ?>（<?php echo esc_attr( $s['addr'] ); ?>）の外観"
                 loading="lazy" decoding="async">
          </picture>
        </figure>
        <?php /* 案内図は、画像を assets/img/shops/<slug>-map.jpg|webp に置いて $shops に 'mapimg' => true を足してください */ ?>
        <?php if ( ! empty( $s['mapimg'] ) ) : ?>
          <a class="p-shop__photo p-shop__photo--map"
             href="<?php echo esc_url( ymkrf_map_url( $s['addr'] ) ); ?>" target="_blank" rel="noopener">
            <picture>
              <source srcset="<?php echo $asset; ?>/assets/img/shops/<?php echo esc_attr( $s['slug'] ); ?>-map.webp" type="image/webp">
              <img src="<?php echo $asset; ?>/assets/img/shops/<?php echo esc_attr( $s['slug'] ); ?>-map.jpg"
                   alt="リフォームヤマキシ <?php echo esc_attr( $s['name'] ); ?>（<?php echo esc_attr( $s['addr'] ); ?>）への案内図"
                   loading="lazy" decoding="async">
            </picture>
            <span>Googleマップで見る</span>
          </a>
        <?php endif; ?>
      <?php else : ?>
        <div class="p-shop__noimg">
          <img src="<?php echo $asset; ?>/assets/img/character/char-plan.webp" width="640" height="595"
               alt="" loading="lazy" decoding="async">
          <span>オープンに向けて準備中です</span>
        </div>
      <?php endif; ?>

      <?php
		/* お知らせは、外観写真の上に「吹き出し」でふわふわ浮かせます。
		   こうすると、お知らせのあるお店とないお店で、カードの高さがそろいます。 */
		/* 'soon'（まだ開いていないお店）と 'open'（オープンの予定）は「OPEN」、
		   そのほかのお知らせは「NEWS」の吹き出しにします。 */
		$bubble = '';
		$isopen = false;
		if ( ! empty( $s['soon'] ) )       { $bubble = $s['soon'];  $isopen = true; }
		elseif ( ! empty( $s['open'] ) )   { $bubble = $s['open'];  $isopen = true; }
		elseif ( ! empty( $s['topic'] ) )  { $bubble = $s['topic']; }
		?>
      <?php if ( $bubble !== '' ) : ?>
        <p class="p-shop__bubble<?php echo $isopen ? ' is-soon' : ''; ?>">
          <i><?php echo $isopen ? 'OPEN' : 'NEWS'; ?></i><span><?php echo esc_html( $bubble ); ?></span>
        </p>
      <?php endif; ?>
      </div>

      <div class="p-shop__info">

      <?php /* このお店ならではのこと。管理画面（スタッフ ＞ 店舗の内容）で直せます */ ?>
      <?php if ( ! empty( $s['feature'] ) ) : ?>
        <p class="p-shop__feature"><?php echo esc_html( $s['feature'] ); ?></p>
      <?php endif; ?>

      <table class="p-shop__table">
        <tbody>
          <tr>
            <th>所在地</th>
            <td>
              <?php echo esc_html( $s['addr'] ); ?>
              <?php if ( ! empty( $s['soon'] ) ) : ?>
                <span class="p-shop__todo">※番地は確認中です</span>
              <?php elseif ( empty( $s['mapimg'] ) ) : ?>
                <?php /* 案内図がないお店だけ、文字のリンクを出します */ ?>
                <a class="p-shop__map" href="<?php echo esc_url( ymkrf_map_url( $s['addr'] ) ); ?>"
                   target="_blank" rel="noopener">地図を見る</a>
              <?php endif; ?>
            </td>
          </tr>
          <tr>
            <th>電話番号</th>
            <td>
              <?php if ( $s['tel'] === '' ) : ?>
                <span class="p-shop__todo">※準備中です。お急ぎの方は 0800-777-3331 へどうぞ</span>
              <?php else : ?>
                <a class="p-shop__tel" href="tel:<?php echo esc_attr( $s['tel'] ); ?>" data-cta="shop-tel"><?php echo esc_html( $s['tel'] ); ?></a>
              <?php endif; ?>
            </td>
          </tr>
          <tr>
            <th>営業時間</th>
            <td>
              <?php if ( $s['hours'] === '' ) : ?>
                <span class="p-shop__todo">※準備中です</span>
              <?php else : ?>
                <?php echo esc_html( $s['hours'] ); ?>
                <?php if ( $s['hnote'] !== '' ) : ?>
                  <span class="p-shop__hnote">※<?php echo esc_html( $s['hnote'] ); ?></span>
                <?php endif; ?>
              <?php endif; ?>
            </td>
          </tr>
          <?php if ( $s['closed'] !== '' ) : ?>
            <tr><th>定休日</th><td><?php echo esc_html( $s['closed'] ); ?></td></tr>
          <?php endif; ?>
          <tr>
            <th>エリア</th>
            <td><?php
              /* 市町の名前の途中で改行されないよう、1つずつ nowrap の枠に入れます。
                 「／」は枠の外に置いてあるので、そこでだけ折り返します。 */
              $parts = array();
              foreach ( $s['areas'] as $a ) $parts[] = '<span class="p-shop__area">' . esc_html( $a ) . '</span>';
              echo implode( '<span class="p-shop__sep">／</span>', $parts );
            ?></td>
          </tr>
        </tbody>
      </table>

      <?php /* ④ そのお店が担当しているエリアの実績（2026/09/23 ユーザー承認） */ ?>
      <?php $sa = isset( $shopareas[ $s['slug'] ] ) ? $shopareas[ $s['slug'] ] : null; ?>
      <?php if ( $sa && ( $sa['works'] || $sa['voices'] ) ) : ?>
        <p class="p-shop__stat">
          <?php if ( $sa['works'] ) : ?>
            <span><b><?php echo number_format( $sa['works'] ); ?></b>件の施工事例</span>
          <?php endif; ?>
          <?php if ( $sa['voices'] ) : ?>
            <span><b><?php echo number_format( $sa['voices'] ); ?></b>件のお客様の声</span>
          <?php endif; ?>
          <small>担当エリアぜんぶの数です</small>
        </p>
      <?php endif; ?>

      <?php if ( $s['srnote'] !== '' ) : ?>
        <p class="p-shop__srnote">※<?php echo esc_html( $s['srnote'] ); ?></p>
      <?php endif; ?>

      <?php if ( empty( $s['soon'] ) ) : ?>
        <?php
		/* お店ごとのリンク。アイコンは画像ではなくSVGで書いているので、
		   色や大きさをCSSだけで変えられます（余分なファイルも増えません）。 */
		$shop_links = array(
			/* 店舗ごとのページ（2026/10/27）。いちばん目立つように、横いっぱいの1行目に出します */
			array(
				'url'   => ymkrf_shop_url( $s['slug'] ),
				'label' => $s['name'] . 'のページを見る',
				'mod'   => ' is-store',
				'icon'  => '<path d="M3 9.5 4.6 4.6A1 1 0 0 1 5.6 4h12.8a1 1 0 0 1 1 .6L21 9.5"/><path d="M4.6 12.2V20h14.8v-7.8"/><path d="M9.4 20v-5h5.2v5"/>',
			),
			array(
				'url'   => add_query_arg( 'shop', $s['slug'], home_url( '/flyer/' ) ),
				'label' => 'チラシ',
				'mod'   => ' is-flyer',
				'icon'  => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
			),
			array(
				'url'   => add_query_arg( 'shop', $s['slug'], home_url( '/staff/' ) ),
				'label' => 'スタッフ',
				'mod'   => '',
				'icon'  => '<circle cx="12" cy="8" r="3.4"/><path d="M4.8 20c0-3.6 3.2-5.6 7.2-5.6s7.2 2 7.2 5.6"/>',
			),
			array(
				'url'   => home_url( '/works/' ),
				'label' => '施工事例',
				'mod'   => '',
				'icon'  => '<path d="M3.5 11 12 4l8.5 7"/><path d="M6 10.2V20h12v-9.8"/><path d="M10 20v-5h4v5"/>',
			),
			array(
				'url'   => home_url( '/voice/' ),
				'label' => 'お客様の声',
				'mod'   => '',
				'icon'  => '<path d="M20 14.5c0 1.4-1.1 2.5-2.5 2.5H9l-4 3v-3H6.5C5.1 17 4 15.9 4 14.5v-8C4 5.1 5.1 4 6.5 4h11C18.9 4 20 5.1 20 6.5z"/>',
			),
		);
		?>
        <ul class="p-shop__links">
          <?php foreach ( $shop_links as $lk ) : ?>
          <li>
            <a class="p-shop__link<?php echo $lk['mod']; ?>" href="<?php echo esc_url( $lk['url'] ); ?>">
              <svg class="p-shop__linkicon" viewBox="0 0 24 24" width="17" height="17"
                   fill="none" stroke="currentColor" stroke-width="1.8"
                   stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"
                   focusable="false"><?php echo $lk['icon']; ?></svg>
              <span><?php echo esc_html( $lk['label'] ); ?></span>
            </a>
          </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      </div><!-- /.p-shop__info -->
      </div><!-- /.p-shop__body -->

    </div>

<?php endforeach; ?>
    </div>
  </div>
</section>

<!-- =========== エリアについて =========== -->
<?php /* カードの見出しが1行に入るよう、ここだけ幅を広げました（2026/12/22 ユーザー「1列にしてほしい」） */ ?>
<section class="l-section l-section--soft">
  <div class="l-wrap">
    <div class="c-head">
      <img class="p-lpchara c-chara--float" src="<?php echo $asset; ?>/assets/img/character/char-truck.webp"
           width="640" height="359" alt="" loading="lazy" decoding="async">
      <h2 class="c-head__title">お店が近いと、こんなに<span class="p-shops__brandtxt">便利</span></h2>
    </div>

    <div class="p-shopwhy" data-reveal>
      <div class="p-shopwhy__card">
        <p class="p-shopwhy__n"><b>30</b><span>分</span></p>
        <p class="p-shopwhy__t">いざというときに、すぐ来られます</p>
        <p>お伺いするエリアを、お店から30分でかけつけられる市町村に限っています。「お湯が出ない」というときも、素早く動けます。</p>
      </div>
      <div class="p-shopwhy__card">
        <p class="p-shopwhy__n"><b>11</b><span>店舗</span></p>
        <p class="p-shopwhy__t">工事のあとも、窓口はすぐ近く</p>
        <p>気になることがあったとき、お近くのお店がそのまま窓口です。「どこに言えばいいか分からない」ということがありません。</p>
      </div>
      <div class="p-shopwhy__card">
        <p class="p-shopwhy__n"><b>24</b><span>時間</span></p>
        <p class="p-shopwhy__t">年中無休でトラブルに対応</p>
        <p>深夜に給湯器が故障して「お湯が出ない！」「水漏れしている」などのトラブルも、当社の従業員が対応します。</p>
      </div>
    </div>

    <p class="p-city__note" data-reveal>
      担当のお店は、できるだけ早くお伺いできるよう、基本的にお近くの店舗になります。
      特別なご事情でほかのお店をご希望のときは、まずはご相談ください。
    </p>
  </div>
</section>

<!-- =========== 関連ページ =========== -->
<section class="l-section">
  <div class="l-wrap l-wrap--narrow">
    <h2 class="p-lprel__h2">あわせてご覧ください</h2>
    <ul class="p-lprel">
      <li><a href="<?php echo esc_url( home_url( '/staff/' ) ); ?>">スタッフ紹介</a><span>各店の営業担当の顔ぶれ</span></li>
      <li><a href="<?php echo esc_url( home_url( '/works/' ) ); ?>">施工事例</a><span>Before・Afterと、かかった費用</span></li>
      <li><a href="<?php echo esc_url( home_url( '/voice/' ) ); ?>">お客様の声</a><span>アンケート「仕事の通信簿」</span></li>
      <li><a href="<?php echo esc_url( home_url( '/products/' ) ); ?>">商品・価格</a><span>工事費込みのパック価格</span></li>
      <li><a href="<?php echo esc_url( home_url( '/flow/' ) ); ?>">リフォームの流れ</a><span>ご相談からアフターサポートまで</span></li>
      <li><a href="<?php echo esc_url( home_url( '/faq/' ) ); ?>">よくあるご質問</a><span>お見積り・追加費用・保証のこと</span></li>
    </ul>
  </div>
</section>

<!-- =========== CTA =========== -->
<section class="l-section l-section--soft">
  <div class="l-wrap l-wrap--narrow">
    <div class="p-lpcta">
      <img class="p-lpcta__chara" src="<?php echo $asset; ?>/assets/img/character/char-stand.webp" width="503" height="640"
           alt="" loading="lazy" decoding="async">
      <h2 class="p-lpcta__title"><span class="p-shops__brandtxt">お近くのお店</span>から、うかがいます</h2>
      <p class="p-lpcta__text">
        見積り・現地調査は無料です。しつこい営業は一切いたしません。<br>
        どのお店が担当か分からないときも、そのままご連絡ください。
      </p>
      <div class="p-lpcta__btns">
        <a class="c-btn c-btn--line c-btn--block" href="https://line.me/R/ti/p/@233okcdx" rel="noopener" data-cta="shops-cta">
          <span class="c-btn__label">LINEで相談する<span class="c-btn__sub">写真を送るだけでもOK・24時間受付</span></span>
        </a>
        <a class="c-btn c-btn--block" href="<?php echo esc_url( home_url( '/inquiry/webrsv/' ) ); ?>" data-cta="shops-cta">
          <span class="c-btn__label">ショールーム来店予約<span class="c-btn__sub">初回特典<?php echo esc_html( ymkrf_coupon_fmt() ); ?>円ヤマキシお買物券<br>※展示のない店舗もあります</span></span>
        </a>
        <a class="c-btn c-btn--ghost c-btn--block" href="tel:0800-777-3331" data-cta="shops-cta">
          <span class="c-btn__label">0800-777-3331<span class="c-btn__sub">通話無料・受付 9:00〜17:00</span></span>
        </a>
      </div>
    </div>
  </div>
</section>

<?php /* ②③ 地図とお店のカードをつなぎます（2026/09/23 ユーザー承認） */ ?>
<script>
(function () {

  /* ── ② 押したお店のカードを、少し光らせます ── */
  function flash(slug) {
    var card = document.getElementById(slug);
    if (!card) return;
    card.classList.remove('is-hit');
    void card.offsetWidth;          /* いったん切って、もう一度あてます */
    card.classList.add('is-hit');
    window.setTimeout(function () { card.classList.remove('is-hit'); }, 2200);

    document.querySelectorAll('.p-fmap__pin').forEach(function (p) {
      p.classList.toggle('is-on', p.getAttribute('data-shop') === slug);
    });
  }

  document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('.p-fmap__pin, .p-city__go') : null;
    if (!a) return;
    var slug = a.getAttribute('data-shop');
    if (!slug) return;
    window.setTimeout(function () { flash(slug); }, 400);
  });

  /* URLのうしろに #tazuruhama が付いて来たときも光らせます */
  if (location.hash.length > 1) {
    window.setTimeout(function () { flash(location.hash.slice(1)); }, 500);
  }
})();
</script>

<?php foreach ( $ld as $one ) : ?>
<script type="application/ld+json"><?php echo wp_json_encode( $one, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); ?></script>
<?php endforeach; ?>

</main>

<?php get_footer();
