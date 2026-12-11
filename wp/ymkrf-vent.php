<?php
/**
 * ymkrf-vent.php ─ 換気扇のご案内ページ（トイレ・洗面所／浴室・脱衣所／部屋の換気扇）
 * 置き場所： wp-content/themes/ymkrf/ymkrf-vent.php
 * しくみ・決まりは inc/functions-vent.php に書いてあります（2026/12/10）。
 */
if ( ! defined( 'ABSPATH' ) ) exit;
$asset = get_stylesheet_directory_uri();
get_header();

while ( have_posts() ) : the_post();
	$key  = ymkrf_vent_current_key();
	$defs = ymkrf_vent_defs();
	$v    = $defs[ $key ];
	$vt   = get_term_by( 'slug', 'ventilation', 'ymkrf_product_cat' );
	$vurl = ( $vt && ! is_wp_error( $vt ) ) ? get_term_link( $vt ) : home_url( '/products/' );
	$pr   = ymkrf_vent_price( $key );
	$wk   = ymkrf_vent_public_works( $key, 6 );
?>
<main id="main">

<nav class="p-breadcrumb" aria-label="パンくずリスト">
  <ol class="p-breadcrumb__list">
    <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>">ホーム</a></li>
    <li><a href="<?php echo esc_url( home_url( '/products/' ) ); ?>">商品・価格</a></li>
    <li><a href="<?php echo esc_url( $vurl ); ?>">換気扇・レンジフード</a></li>
    <li><?php echo esc_html( get_the_title() ); ?></li>
  </ol>
</nav>
<?php
if ( function_exists( 'ymkrf_crumb_ld' ) ) {
	ymkrf_crumb_ld( array(
		array( 'ホーム', home_url( '/' ) ),
		array( '商品・価格', home_url( '/products/' ) ),
		array( '換気扇・レンジフード', $vurl ),
		array( get_the_title(), get_permalink() ),
	) );
}
?>

<section class="p-pagehead">
  <div class="l-wrap p-pagehead__inner">
    <span class="p-pagehead__en">VENTILATION</span>
    <h1 class="p-pagehead__title"><?php the_title(); ?></h1>
    <p class="p-pagehead__lead"><?php echo esc_html( $v['lead'] ); ?></p>
  </div>
</section>

<section class="l-section">
  <div class="l-wrap p-vent">

    <?php /* 参考価格（当社の施工事例の金額から自動で出します） */ ?>
    <div class="p-vent__price">
      <p class="p-vent__price-lbl">参考価格（工事費込み・税込）</p>
      <?php if ( $pr ) : ?>
        <p class="p-vent__price-num"><?php echo esc_html( ymkrf_vent_man( $pr['low'] ) ); ?><span>〜</span><?php echo esc_html( ymkrf_vent_man( $pr['high'] ) ); ?></p>
        <p class="p-vent__price-note">
          当社の施工事例 <?php echo (int) $pr['n']; ?> 件の工事費から出した目安です（まん中は <?php echo esc_html( ymkrf_vent_man( $pr['mid'] ) ); ?>）。<br>
          機種や取り付けの状況で変わりますので、<b>現地調査・お見積り（無料）</b>でご確認ください。
        </p>
      <?php else : ?>
        <p class="p-vent__price-num p-vent__price-num--ask">お見積りいたします</p>
        <p class="p-vent__price-note">機種や取り付けの状況で変わりますので、<b>現地調査・お見積り（無料）</b>でご確認ください。</p>
      <?php endif; ?>
    </div>

    <?php if ( $key === 'kitchen' ) : /* キッチン：商品と工事費込みの価格は、一覧ページへ */ ?>
    <p class="p-vent__go"><a class="p-vent__back" href="<?php echo esc_url( $vurl ); ?>">レンジフードの商品・価格を見る ›</a></p>
    <?php endif; ?>

    <div class="p-vent__body">
      <?php the_content(); ?>
    </div>

  </div>
</section>

<?php if ( $wk ) : ?>
<section class="l-section l-section--gray">
  <div class="l-wrap">
    <h2 class="p-work__h2 p-work__h2--c"><?php echo esc_html( $v['short'] ); ?>の施工事例</h2>
    <div class="p-works__grid">
      <?php foreach ( $wk as $wid ) :
        $rarea = ymkrf_works_term_names( $wid, 'ymkrf_works_area' );
        $rpr   = trim( (string) get_post_meta( $wid, '_ymkrf_price', true ) ); ?>
      <article class="p-work">
        <div class="p-work__thumb"><?php echo ymkrf_works_compare( $wid ); /* phpcs:ignore */ ?></div>
        <div class="p-work__body">
          <p class="p-work__meta">
            <?php foreach ( array_slice( $rarea, 0, 1 ) as $t ) : ?><span><?php echo esc_html( $t ); ?></span><?php endforeach; ?>
          </p>
          <h3 class="p-work__title"><a href="<?php echo esc_url( get_permalink( $wid ) ); ?>"><?php echo esc_html( get_the_title( $wid ) ); ?></a></h3>
          <?php if ( $rpr ) : ?><p class="p-work__data"><span><?php echo esc_html( $rpr ); ?></span></p><?php endif; ?>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<?php ymkrf_vent_banners( $key, 'ほかの換気扇の交換も承ります' ); ?>

<section class="l-section" style="padding-top:0">
  <div class="l-wrap" style="text-align:center">
    <a class="p-vent__back" href="<?php echo esc_url( $vurl ); ?>"><?php echo $key === 'kitchen' ? 'レンジフードの商品・価格を見る ›' : 'キッチンのレンジフードを見る ›'; ?></a>
  </div>
</section>

<section class="l-section">
  <div class="l-wrap">
    <div class="p-pagecta">
      <img class="p-pagecta__chara" src="<?php echo esc_url( $asset . '/assets/img/character/char-search-fly.webp' ); ?>" width="480" height="480" alt="" loading="lazy">
      <h2 class="p-pagecta__title"><span class="marker">換気扇のこと、<br class="xs-only">お気軽にご相談ください</span></h2>
      <p class="p-pagecta__text">見積り・現地調査は無料。<br class="xs-only">しつこい営業はいたしません。</p>
      <?php if ( function_exists( 'ymkrf_product_cta' ) ) ymkrf_product_cta( 'vent-' . $key, true ); ?>
    </div>
  </div>
</section>

</main>

<style>
  .p-vent{max-width:860px}
  .p-vent__price{margin:0 0 34px;padding:22px 24px;text-align:center;background:#fff8f5;border:2px solid #fed7aa;border-radius:18px}
  .p-vent__price-lbl{margin:0;font-size:14px;font-weight:800;color:var(--brand-dark,#c2410c)}
  .p-vent__price-num{margin:6px 0 8px;font-size:clamp(28px,5vw,40px);font-weight:900;color:var(--brand,#fe3301);line-height:1.2}
  .p-vent__price-num span{margin:0 .2em;font-size:.7em;color:#3a2a22}
  .p-vent__go{margin:18px 0 0;text-align:center}
  .p-vent__price-num--ask{font-size:clamp(22px,4vw,30px)}
  .p-vent__price-note{margin:0;font-size:13.5px;line-height:1.8;color:#5b4c45}
  .p-vent__body h2{margin:34px 0 12px;padding-left:12px;border-left:5px solid var(--brand,#fe3301);font-size:clamp(19px,2.6vw,23px);font-weight:900;line-height:1.5}
  .p-vent__body p{line-height:1.95}
  .p-vent__body ul{margin:0;padding:0;list-style:none;display:grid;gap:8px}
  .p-vent__body ul li{position:relative;padding:10px 14px 10px 40px;background:#fff;border:1px solid #f0e2da;border-radius:12px;font-weight:700;line-height:1.7}
  .p-vent__body ul li::before{content:"✓";position:absolute;left:14px;top:10px;color:var(--brand,#fe3301);font-weight:900}
  .p-vent__faq{margin:0}
  .p-vent__faq dt{margin-top:14px;padding:12px 14px 4px 40px;position:relative;font-weight:900}
  .p-vent__faq dt::before{content:"Q";position:absolute;left:14px;color:var(--brand,#fe3301)}
  .p-vent__faq dd{margin:0;padding:4px 14px 12px 40px;position:relative;line-height:1.85;border-bottom:1px dashed #ead8ce}
  .p-vent__faq dd::before{content:"A";position:absolute;left:14px;color:#3a2a22;font-weight:900}
  .p-vent__back{display:inline-block;padding:12px 26px;border:2px solid var(--brand,#fe3301);border-radius:999px;font-weight:900;color:var(--brand-dark,#c2410c);text-decoration:none}
</style>

<?php endwhile; ?>
<?php get_footer();
