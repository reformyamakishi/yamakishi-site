<?php
/**
 * single-ymkrf_works.php ─ 施工事例 詳細
 * 置き場所： wp-content/themes/ymkrf/single-ymkrf_works.php
 */
if ( ! defined( 'ABSPATH' ) ) exit;
$asset = get_stylesheet_directory_uri();
get_header();

while ( have_posts() ) : the_post();
  $id     = get_the_ID();
  $wcat   = ymkrf_works_term_names( $id, 'ymkrf_works_cat' );
  $warea  = ymkrf_works_term_names( $id, 'ymkrf_works_area' );
  $wprice = trim( (string) get_post_meta( $id, '_ymkrf_price', true ) );
  $wperi  = trim( (string) get_post_meta( $id, '_ymkrf_period', true ) );
  $wdone  = trim( (string) get_post_meta( $id, '_ymkrf_done', true ) );
  $wshop  = ymkrf_works_shop_name( $id );
  $wcase  = trim( (string) get_post_meta( $id, '_ymkrf_case_no', true ) );
  /* テストで新しい見せ方をためす施工事例（2026/12/04 ユーザー「まずはテストで全て2607-0371だけ修正して」）
     ・この工事で使った商品を1枚の札にまとめる
     （Before／After の写真を全体で見せるのもためしたが、ユーザー「写真はさっきのほうがよいわ、元に戻して」で元にもどした）
     よければ、この配列を空にして下の条件の $ymkrf_wtest をはずせば全部の施工事例になります。 */
  $ymkrf_wtest_list = array( '2607-0371' );
  $ymkrf_wtest      = true; /* 2026/12/04 ユーザー「いったんここまでの施工事例全ページを修正して」→ 全部の施工事例に */
  /* 見出し・題名・説明文を SEO に強い形にするテスト（inc/functions-works-seo.php。2026/12/04） */
  $ymkrf_wseo = function_exists( 'ymkrf_works_seo_on' ) && ymkrf_works_seo_on( $id );
  $wprods = ymkrf_works_products( $id );
  $wptext = trim( (string) get_post_meta( $id, '_ymkrf_product_text', true ) );
  $wopack = get_post_meta( $id, '_ymkrf_oldpack', true ) === '1';
  $wvoice = ymkrf_works_linked_voices( $id );
  $wrel   = ymkrf_works_related( $id, 3 );
  $witems = ymkrf_works_items_html( $id );
  $wgal   = ymkrf_works_gallery( $id );
  /* 営業担当。数字ならスタッフ、「shop-tazuruhama」ならお店そのものです */
  $wstaff = trim( (string) get_post_meta( $id, '_ymkrf_staff', true ) );
  if ( strpos( $wstaff, 'shop-' ) !== 0 ) $wstaff = (int) $wstaff;
  $wscom  = trim( (string) get_post_meta( $id, '_ymkrf_works_comment', true ) );
?>

<nav class="p-breadcrumb" aria-label="パンくずリスト">
  <ol class="p-breadcrumb__list">
    <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">ホーム</a></li>
    <li><a href="<?php echo esc_url( get_post_type_archive_link( 'ymkrf_works' ) ); ?>">施工事例</a></li>
    <?php $wct = get_the_terms( $id, 'ymkrf_works_cat' ); if ( $wct && ! is_wp_error( $wct ) ) :
      $wc1 = reset( $wct ); ?>
      <li><a href="<?php echo esc_url( get_term_link( $wc1 ) ); ?>"><?php echo esc_html( $wc1->name ); ?></a></li>
    <?php endif; ?>
    <?php /* パンくずは短く。箇所とお客様だけにします */ ?>
    <li><?php
      $wcrumb = trim( ymkrf_works_title_head( $id, true ) );
      $wwho   = trim( ymkrf_works_area_name( $id ) . ' '
                    . ( get_post_meta( $id, '_ymkrf_initial', true ) ? get_post_meta( $id, '_ymkrf_initial', true ) . '様' : '' ) );
      echo esc_html( $ymkrf_wseo ? ymkrf_works_seo_h1( $id ) : trim( $wcrumb . ( $wwho !== '' ? '｜' . $wwho : '' ), '｜' ) );
    ?></li>
  </ol>
</nav>
<?php
/* 画面のパンくずと同じ中身を、Googleにも伝えます（2026/09/22 追加） */
if ( function_exists( 'ymkrf_crumb_ld' ) ) {
	$ldc = array(
		array( 'ホーム',   home_url( '/' ) ),
		array( '施工事例', get_post_type_archive_link( 'ymkrf_works' ) ),
	);
	$wct2 = get_the_terms( $id, 'ymkrf_works_cat' );
	if ( $wct2 && ! is_wp_error( $wct2 ) ) {
		$wc2 = reset( $wct2 );
		$ldc[] = array( $wc2->name, get_term_link( $wc2 ) );
	}
	$ldc[] = array( $ymkrf_wseo ? ymkrf_works_seo_h1( $id ) : trim( $wcrumb . ( $wwho !== '' ? '｜' . $wwho : '' ), '｜' ), get_permalink( $id ) );
	ymkrf_crumb_ld( $ldc );
}
?>

<main id="main">

<div class="p-pagehead">
  <div class="l-wrap p-pagehead__inner">
    <span class="p-pagehead__en">WORKS</span>
    <?php /* SEOテスト中は、上の小さな札（箇所・市）は出しません。見出しと下の表に同じ言葉があるため */ ?>
    <?php if ( ! $ymkrf_wseo && ( $wcat || $warea ) ) : ?>
      <p class="p-work__badges">
        <?php foreach ( $wcat as $t ) : ?><span class="p-work__badge"><?php echo esc_html( $t ); ?></span><?php endforeach; ?>
        <?php foreach ( $warea as $t ) : ?><span class="p-work__badge p-work__badge--a"><?php echo esc_html( $t ); ?></span><?php endforeach; ?>
      </p>
    <?php endif; ?>
    <?php if ( $ymkrf_wseo ) : /* 頭に「施工事例」のオレンジの札（2026/12/04） */ ?>
    <h1 class="p-pagehead__title"><span class="p-work__kind">施工事例</span><?php echo ymkrf_works_seo_heading_html( $id ); /* 中で esc_html 済み */ ?></h1>
    <?php else : ?>
    <h1 class="p-pagehead__title"><?php echo esc_html( ymkrf_works_h1( $id ) ); ?></h1>
    <?php endif; ?>
    <?php
    /* お客様の声とひもづいているときだけ、そのお客様のイラストを出します。
       同じお客様だと、ひと目で分かるようにするためです。
       ひもづいていない事例には、何も出しません。 */
    $will = '';
    if ( $wvoice && function_exists( 'ymkrf_voice_illust_img' ) ) {
      $will = ymkrf_voice_illust_img( $wvoice[0]->ID, 104 );
    }
    ?>
    <?php if ( $will ) : ?>
      <p class="p-work__headill"><?php echo $will; ?></p>
    <?php endif; ?>
    <?php if ( $wshop && ! $ymkrf_wseo ) : /* SEOテスト中は出さない（下の表の「担当した店舗」にあるため） */ ?>
      <p class="p-work__headshop">施工店舗：<?php echo esc_html( $wshop ); ?></p>
    <?php endif; ?>
  </div>
</div>

<section class="l-section">
  <div class="l-wrap l-wrap--narrow">

    <?php /* Before / After。両方あるときは、切らずに2枚ならべます（押すと大きく開きます）。
             片方だけのときは1枚で出します。
             （2026/12/23 スライダーだと商品がかくれるため、2枚ならべる形に） */ ?>
    <?php /* 登録画面の「BeforeとAfterの見せかた」：横にならべる（ふつう）／縦にならべる／スライダー */ ?>
    <?php $wbav = (string) get_post_meta( $id, '_ymkrf_ba_view', true );
          $pair = ( function_exists( 'ymkrf_works_pair' ) && $wbav !== 'slider' )
                  ? ymkrf_works_pair( $id, $wbav === 'stack' ) : ''; ?>
    <?php if ( $pair ) : ?>
      <?php echo $pair; ?>
      <p class="p-work__thumbnote p-workpair__note">写真をおすと、大きく見られます。</p>
    <?php else : ?>
      <?php $cmp = ymkrf_works_compare( $id, true, 'hero' ); ?>
      <?php if ( $cmp ) : ?>
        <div class="p-work__hero"><?php echo $cmp; ?></div>
      <?php endif; ?>
    <?php endif; ?>

    <?php /* そのほかの写真。小さく並べて、押すと大きく開きます */ ?>
    <?php if ( $wgal ) : ?>
      <?php echo $wgal; ?>
      <?php /* パソコンは「乗せるだけ」、スマホは「おす」。出し分けはCSSでしています */ ?>
      <p class="p-work__thumbnote">
        <span class="p-work__thumbnote--hover">写真にマウスを乗せると、大きく見られます。</span>
        <span class="p-work__thumbnote--tap">写真をおすと、大きく見られます。</span>
      </p>
    <?php endif; ?>

    <?php /* 工事のデータ */ ?>
    <?php if ( $wprice || $wperi || $wdone || $wshop || $wcat || $warea ) : ?>
      <h2 class="p-work__h2">こちらの施工事例</h2>
      <table class="p-work__spec">
        <tbody>
          <?php if ( $wcat ) : ?>
            <tr><th>工事した箇所</th><td><?php echo esc_html( implode( '／', $wcat ) ); ?></td></tr>
          <?php endif; ?>
          <?php if ( $wprice ) : ?>
            <tr><th>工事費</th><td class="p-work__price"><?php echo esc_html( $wprice ); ?></td></tr>
          <?php endif; ?>
          <?php if ( $wperi ) : ?>
            <tr><th>工期</th><td><?php echo esc_html( $wperi ); ?></td></tr>
          <?php endif; ?>
          <?php if ( $wdone ) : ?>
            <tr><th>完工時期</th><td><?php echo esc_html( $wdone ); ?></td></tr>
          <?php endif; ?>
          <?php if ( $warea ) : ?>
            <tr><th>施工エリア</th><td><?php
              /* 市町のページ（/area/○○/）へのリンク（2026/12/04 ユーザー「施工エリアも」リンクして） */
              $warea_terms = get_the_terms( $id, 'ymkrf_works_area' );
              $warea_out   = array();
              if ( $warea_terms && ! is_wp_error( $warea_terms ) ) {
                foreach ( $warea_terms as $wat ) {
                  $wal = get_term_link( $wat );
                  $warea_out[] = is_wp_error( $wal )
                    ? esc_html( $wat->name )
                    : '<a class="p-work__speclink" href="' . esc_url( $wal ) . '">' . esc_html( $wat->name ) . '</a>';
                }
              }
              echo $warea_out ? implode( '／', $warea_out ) : esc_html( implode( '／', $warea ) );
            ?></td></tr>
          <?php endif; ?>
          <?php if ( $wshop ) : ?>
            <tr><th>担当した店舗</th><td><?php
              /* 店舗ページ（/shops/○○/）へのリンク（2026/12/04 ユーザー「川北店の文字、リンクして」） */
              $wshop_slug = trim( (string) get_post_meta( $id, '_ymkrf_shop', true ) );
              if ( $wshop_slug !== '' && function_exists( 'ymkrf_shop_url' ) ) {
                echo '<a class="p-work__speclink" href="' . esc_url( ymkrf_shop_url( $wshop_slug ) ) . '">' . esc_html( $wshop ) . '</a>';
              } else {
                echo esc_html( $wshop );
              }
            ?></td></tr>
          <?php endif; ?>
          <?php /* 営業担当は、下の「この工事を担当しました」で顔写真といっしょに出します */ ?>
        </tbody>
      </table>
      <?php if ( $wprice ) : ?>
        <p class="p-work__note">
          金額は工事当時のものです。お住まいの形や条件によって変わりますので、
          くわしくは無料のお見積りでご確認ください。
        </p>
      <?php endif; ?>
    <?php endif; ?>

    <?php /* 工事の内容（おこなった工事＋本文） */ ?>
    <?php $wbody = trim( get_the_content() ); ?>
    <?php if ( $witems || $wbody !== '' ) : ?>
      <h2 class="p-work__h2">工事の内容</h2>
      <div class="p-work__body">
        <?php echo $witems; ?>
        <?php if ( $wbody !== '' ) the_content(); ?>
      </div>
    <?php endif; ?>

    <?php /* 使った商品 */ ?>
    <?php $wcatlink0 = function_exists( 'ymkrf_works_catlinks' ) ? ymkrf_works_catlinks( $id ) : array(); ?>
    <?php if ( $wprods || $wptext || $wcatlink0 ) : ?>
      <h2 class="p-work__h2">この工事で使った商品</h2>
      <?php
      /* 商品名は1行に1つ入れてあります。1つずつカードにして並べます。
         メーカー名がわかるものは、メーカー名だけ小さく上に出します。 */
      $wplines = function_exists( 'ymkrf_works_ptext_lines' )
                 ? ymkrf_works_ptext_lines( $wptext ) : array();

      /* 旧パック商品にチェックが入っている商品名（1行に1つ） */
      $wppack = array();
      foreach ( preg_split( '/\R/u', (string) get_post_meta( $id, '_ymkrf_ptext_pack', true ) ) as $v ) {
        $v = ymkrf_works_ptext_key( $v );
        if ( $v !== '' ) $wppack[] = $v;
      }

      /* 商品名 => 関連ページのURL（「商品名|URL」の形でしまってあります） */
      $wpurl = array();
      foreach ( preg_split( '/\R/u', (string) get_post_meta( $id, '_ymkrf_ptext_url', true ) ) as $u ) {
        $u = trim( $u );
        if ( $u === '' || strpos( $u, '|' ) === false ) continue;
        list( $un, $uu ) = array_map( 'trim', explode( '|', $u, 2 ) );
        $un = ymkrf_works_ptext_key( $un );
        if ( $un !== '' && $uu !== '' ) $wpurl[ $un ] = ( strpos( $uu, '/' ) === 0 ) ? home_url( $uu ) : $uu;
      }
      ?>
      <?php
      /* 関連ページのある商品を先に、無いものはその下に控えめに出します。
         幅は商品ページのカードとそろえます。
         （2026/09/08 ユーザー指示「かんれんURLのない商品は下にして
           もっと控えめに。長さもそろえて」） */
      $wcatlink = function_exists( 'ymkrf_works_catlinks' ) ? ymkrf_works_catlinks( $id ) : array();
      $wgnames  = function_exists( 'ymkrf_works_prod_groups_master' ) ? ymkrf_works_prod_groups_master() : array();

      $wlink  = array();
      $wplain = array();
      foreach ( $wplines as $line ) {
        $t = ymkrf_works_ptext_key( $line );
        if ( isset( $wpurl[ $t ] ) && $wpurl[ $t ] !== '' ) $wlink[] = $line;
        else                                                $wplain[] = $line;
      }

      /* 品番をえらばない商品（給湯器・エコキュートなど）が1つで、関連ページのない商品名（型番）があるときは、
         1枚の札にまとめます：上に箇所の小さな札、まん中に型番を大きく、下に「○○の商品・価格を見る」
         （2026/12/04 ユーザー「この工事で使った商品の箇所がいまいちだな」→「1枚の札にまとめる」） */
      $wmerge = array();
      if ( $ymkrf_wtest && count( $wcatlink ) === 1 && $wplain ) { $wmerge = $wplain; $wplain = array(); }
      ?>

      <?php if ( $wprods || $wlink || $wcatlink ) : ?>
        <div class="p-work__prods">
          <?php /* 品番をえらばないもの（給湯器・エコキュートなど）。
                   その一覧ページへお送りします。 */ ?>
          <?php foreach ( $wcatlink as $cl ) :
            $clname = isset( $wgnames[ $cl ] ) ? $wgnames[ $cl ] : $cl;
            $cllink = ymkrf_works_catlink_link( $cl ); ?>
            <a class="p-work__prod p-work__prod--txt p-work__prod--cat" href="<?php echo esc_url( $cllink['url'] ); ?>">
              <span class="p-work__prodtxt">
                <?php if ( $wmerge ) : ?>
                  <span class="p-work__ptag"><?php echo esc_html( $clname ); ?></span>
                  <?php foreach ( $wmerge as $line ) :
                    $maker = ymkrf_works_ptext_maker( $line );
                    $mname = ( $maker !== '' ) ? trim( mb_substr( $line, mb_strlen( $maker ) ) ) : $line; ?>
                    <span class="p-work__pmodel"><?php if ( $maker !== '' ) : ?><small><?php echo esc_html( $maker ); ?></small><?php endif; ?><?php echo esc_html( $mname ); ?></span>
                    <?php if ( in_array( ymkrf_works_ptext_key( $line ), $wppack, true ) ) : ?>
                      <span class="p-work__ppack">※ヤマキシ旧パック商品</span>
                    <?php endif; ?>
                  <?php endforeach; ?>
                <?php else : ?>
                  <span class="p-work__prodname"><?php echo esc_html( $clname ); ?></span>
                <?php endif; ?>
                <span class="p-work__prodmore"><?php echo esc_html( $clname ); ?>の商品・価格を見る</span>
              </span>
            </a>
          <?php endforeach; ?>

          <?php foreach ( $wprods as $pr ) :
            $pimg = get_the_post_thumbnail( $pr->ID, 'medium', array( 'loading' => 'lazy', 'alt' => '' ) ); ?>
            <a class="p-work__prod" href="<?php echo esc_url( get_permalink( $pr ) ); ?>">
              <?php if ( $pimg ) : ?><span class="p-work__prodimg"><?php echo $pimg; ?></span><?php endif; ?>
              <span class="p-work__prodtxt">
                <span class="p-work__prodname"><?php echo esc_html( get_the_title( $pr ) ); ?></span>
                <span class="p-work__prodmore">商品ページを見る</span>
              </span>
            </a>
          <?php endforeach; ?>

          <?php foreach ( $wlink as $line ) :
            $maker = ymkrf_works_ptext_maker( $line );
            $name  = ( $maker !== '' ) ? trim( mb_substr( $line, mb_strlen( $maker ) ) ) : $line; ?>
            <a class="p-work__prod p-work__prod--txt" href="<?php echo esc_url( $wpurl[ ymkrf_works_ptext_key( $line ) ] ); ?>">
              <span class="p-work__prodtxt">
                <?php if ( $maker !== '' ) : ?>
                  <span class="p-work__pmaker"><?php echo esc_html( $maker ); ?></span>
                <?php endif; ?>
                <span class="p-work__prodname"><?php echo esc_html( $name ); ?></span>
                <?php if ( in_array( ymkrf_works_ptext_key( $line ), $wppack, true ) ) : ?>
                  <span class="p-work__ppack">※ヤマキシ旧パック商品</span>
                <?php endif; ?>
                <span class="p-work__prodmore">関連ページを見る</span>
              </span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?php if ( $wplain ) : ?>
        <ul class="p-work__ptexts p-work__ptexts--sub">
          <?php foreach ( $wplain as $line ) :
            $maker = ymkrf_works_ptext_maker( $line );
            $name  = ( $maker !== '' ) ? trim( mb_substr( $line, mb_strlen( $maker ) ) ) : $line; ?>
            <li class="p-work__ptext">
              <?php if ( $maker !== '' ) : ?>
                <span class="p-work__pmaker"><?php echo esc_html( $maker ); ?></span>
              <?php endif; ?>
              <span class="p-work__pname"><?php echo esc_html( $name ); ?></span>
              <?php if ( in_array( ymkrf_works_ptext_key( $line ), $wppack, true ) ) : ?>
                <span class="p-work__ppack">※ヤマキシ旧パック商品</span>
              <?php endif; ?>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <?php if ( $wopack ) : ?>
        <p class="p-work__oldpack">※こちらはヤマキシ旧パック商品となります</p>
      <?php endif; ?>
    <?php endif; ?>

    <?php /* この工事を担当した営業 */ ?>
    <?php $wcard = function_exists( 'ymkrf_staff_card' ) ? ymkrf_staff_card( $wstaff, $wscom ) : ''; ?>
    <?php if ( $wcard ) : ?>
      <h2 class="p-work__h2">この工事を担当しました</h2>
      <?php echo $wcard; ?>
    <?php endif; ?>

    <?php /* 同じ案件番号のお客様の声 */ ?>
    <?php if ( $wvoice ) : ?>
      <h2 class="p-work__h2">このお客様からいただいた声</h2>
      <div class="p-work__voices">
        <?php foreach ( $wvoice as $v ) :
          $vsc   = ymkrf_voice_score( $v->ID );
          $vcust = ymkrf_voice_customer_label( $v->ID );
          $vill  = ymkrf_voice_illust_img( $v->ID, 96 );
        ?>
        <a class="p-work__voice" href="<?php echo esc_url( get_permalink( $v ) ); ?>">
          <?php if ( $vill ) : ?><span class="p-work__voiceill"><?php echo $vill; ?></span><?php endif; ?>
          <span class="p-work__voicetxt">
            <span class="p-work__voicetop"><?php echo ymkrf_stars( $vsc ); ?></span>
            <span class="p-work__voicequote"><?php echo esc_html( ymkrf_voice_excerpt( $v->ID, 70 ) ); ?></span>
            <?php if ( $vcust ) : ?><span class="p-work__voicewho"><?php echo esc_html( $vcust ); ?></span><?php endif; ?>
            <span class="p-work__voicemore">このお客様の声を読む</span>
          </span>
        </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ( $wcase ) : ?>
      <p class="p-work__case"><?php echo esc_html( $wcase ); ?></p>
    <?php endif; ?>

  </div>
</section>

<?php if ( $wrel ) : ?>
<section class="l-section l-section--gray">
  <div class="l-wrap">
    <h2 class="p-work__h2 p-work__h2--c">ほかの施工事例</h2>
    <div class="p-works__grid">
      <?php foreach ( $wrel as $r ) :
        $rcat  = ymkrf_works_term_names( $r->ID, 'ymkrf_works_cat' );
        $rarea = ymkrf_works_term_names( $r->ID, 'ymkrf_works_area' );
        $rpr   = trim( (string) get_post_meta( $r->ID, '_ymkrf_price', true ) );
      ?>
      <article class="p-work">
        <div class="p-work__thumb"><?php echo ymkrf_works_compare( $r->ID ); ?></div>
        <div class="p-work__body">
          <p class="p-work__meta">
            <?php foreach ( array_slice( $rcat, 0, 2 ) as $t ) : ?><span><?php echo esc_html( $t ); ?></span><?php endforeach; ?>
            <?php foreach ( array_slice( $rarea, 0, 1 ) as $t ) : ?><span><?php echo esc_html( $t ); ?></span><?php endforeach; ?>
          </p>
          <h3 class="p-work__title">
            <a href="<?php echo esc_url( get_permalink( $r ) ); ?>"><?php echo esc_html( get_the_title( $r ) ); ?></a>
          </h3>
          <?php if ( $rpr ) : ?><p class="p-work__data"><span><?php echo esc_html( $rpr ); ?></span></p><?php endif; ?>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php
/* 参考になる読みもの（2026/09/25 ユーザー指示
     「施工事例にも『参考コラム』をつくったほうがよいよね？」）。
   使った商品にひもづくコラム → 同じ部位のコラム、の順に3本。
   1つも無いときは、見出しごと出ません。 */
if ( function_exists( 'ymkrf_works_column_section' ) ) ymkrf_works_column_section( get_the_ID(), 3 );
?>

<section class="l-section">
  <div class="l-wrap">
    <div class="p-pagecta">
      <img class="p-pagecta__chara" src="<?php echo esc_url( $asset . '/assets/img/character/char-search-fly.webp' ); ?>"
           width="480" height="480" alt="" loading="lazy">
      <h2 class="p-pagecta__title"><span class="marker">同じような工事も、<br class="xs-only">ご相談ください</span></h2>
      <p class="p-pagecta__text">
        見積り・現地調査は無料。<br class="xs-only">しつこい営業はいたしません。
      </p>
      <?php if ( function_exists( 'ymkrf_product_cta' ) ) ymkrf_product_cta( 'works-single', true ); ?>
    </div>
  </div>
</section>

</main>

<?php endwhile; get_footer();
