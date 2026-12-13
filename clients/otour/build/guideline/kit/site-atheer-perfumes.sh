PFX=ath; NAME="أثير"
ABOUT="عطور فاخرة بتركيزات مختلفة، من الإكستريه للأو دو بارفان، لكل مناسبة تستاهل."
SECTIONS=( "hero inverse الواجهة" "cats default الأقسام" "newest default أحدث_العطور" "feature inverse طبقات_العطر" "featured alt اخترنالك" )
sec_hero() { cat <<'EOF'
<div class="QQ-sec QQ-hero"><div class="QQ-wrap QQ-hero-in">
<div class="QQ-hero-text">
<span class="QQ-eyebrow QQ-rule">عطور فاخرة</span>
<h1 class="QQ-hero-title">فخامة تحسّها من أول رشّة</h1>
<p class="QQ-hero-lead">تركيبات مختارة بعناية، من الإكستريه للأو دو بارفان، لكل مناسبة تستاهل.</p>
<div class="QQ-hero-actions"><a class="QQ-btn" href="{{SHOP}}">اكتشف المجموعة</a></div>
</div>
<div class="QQ-hero-media"><img class="QQ-hero-img" src="{{IMGURL:01}}" alt="زجاجة عطر كهرمانية على جلد داكن"></div>
</div></div>
EOF
}
sec_cats() { cat <<'EOF'
<div class="QQ-sec"><div class="QQ-wrap">
<div class="QQ-head"><div><span class="QQ-eyebrow QQ-rule">الأقسام</span><h2 class="QQ-title">اختار عالمك العطري</h2></div><a class="QQ-more" href="{{SHOP}}">كل المنتجات</a></div>
<ul class="QQ-tiles" bd-loop="terms" bd-taxonomy="product_cat" bd-loop-name="أثير: قسم في شبكة الأقسام"><li class="QQ-tile-item"><a class="QQ-tile store-scheme-media" bd-href="term_permalink"><img class="QQ-tile-img" bd-src="woocommerce_category_image" bd-alt="term_name"><span class="QQ-tile-scrim" aria-hidden="true"></span><span class="QQ-tile-name" bd-bind="term_name"></span></a></li></ul>
</div></div>
EOF
}
sec_newest() { part_row "جديدنا" "أحدث العطور" | sed 's/class="QQ-eyebrow"/class="QQ-eyebrow QQ-rule"/'; }
sec_feature() { cat <<'EOF'
<div class="QQ-sec"><div class="QQ-wrap QQ-feat">
<div class="QQ-feat-media"><img class="QQ-feat-img" src="{{IMGURL:10}}" alt="فتح علبة عطر فاخرة"></div>
<div class="QQ-feat-text">
<span class="QQ-eyebrow QQ-rule">تركيبة العطر</span>
<h2 class="QQ-title">كل عطر حكاية من تلات طبقات</h2>
<div class="QQ-notes">
<div class="QQ-note"><span class="QQ-note-name">المقدمة</span><p class="QQ-note-text">أول ما تحسّه بعد الرشّة، خفيفة وبتختفي في دقايق.</p></div>
<div class="QQ-note"><span class="QQ-note-name">القلب</span><p class="QQ-note-text">روح العطر، بتظهر بعد شوية وبتفضل معاك ساعات.</p></div>
<div class="QQ-note"><span class="QQ-note-name">القاعدة</span><p class="QQ-note-text">آخر ما يفضل على الجلد، دافية وثابتة.</p></div>
</div>
<div class="QQ-feat-actions"><a class="QQ-btn" href="{{SHOP}}">اكتشف المجموعة</a></div>
</div>
</div></div>
EOF
}
sec_featured() { part_row "مختاراتنا" "اخترنالك" | sed 's/class="QQ-eyebrow"/class="QQ-eyebrow QQ-rule"/'; }
site_css() { cat <<'EOF'
.QQ-rule { display: flex; align-items: center; gap: 12px; }
.QQ-rule::before { content: ""; display: block; width: 32px; height: 1px; background-color: var(--store-x-deco); }
.QQ-hero-in { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); align-items: center; gap: 64px; min-height: 520px; }
.QQ-hero-title { margin: 0; font-size: var(--store-title-xl); line-height: var(--store-leading-heading); }
.QQ-hero-lead { margin-block: 20px 0; margin-inline: 0; max-width: 460px; color: var(--store-text-muted); font-size: var(--store-text-lg); line-height: var(--store-leading-body); }
.QQ-hero-actions { display: flex; flex-wrap: wrap; gap: 12px; margin-block-start: 36px; }
.QQ-hero-media { min-width: 0; }
.QQ-hero-img { display: block; width: 100%; aspect-ratio: 4 / 5; object-fit: cover; background-color: var(--store-surface); border-radius: var(--store-radius); }
.QQ-tiles { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 16px; margin: 0; padding: 0; list-style: none; }
.QQ-tile-item { margin: 0; }
.QQ-tile { position: relative; display: flex; align-items: flex-end; aspect-ratio: 4 / 5; padding: 24px; color: var(--store-text); text-decoration: none; box-sizing: border-box; }
.QQ-tile-img { position: absolute; inset: 0; display: block; width: 100%; height: 100%; object-fit: cover; background-color: var(--store-surface); border-radius: var(--store-radius); }
.QQ-tile-scrim { position: absolute; inset: 0; border-radius: var(--store-radius); background-color: var(--store-scrim); }
.QQ-tile-name { position: relative; font-family: var(--store-font-heading); font-size: var(--store-title-sm); font-weight: var(--store-font-heading-weight); line-height: var(--store-leading-heading); }
.QQ-feat { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); align-items: center; gap: 64px; }
.QQ-feat-media { min-width: 0; }
.QQ-feat-img { display: block; width: 100%; aspect-ratio: 4 / 5; object-fit: cover; background-color: var(--store-surface); border-radius: 999px 999px var(--store-radius) var(--store-radius); }
.QQ-notes { display: flex; flex-direction: column; margin-block-start: 28px; border-block-start: 1px solid var(--store-border); }
.QQ-note { display: grid; grid-template-columns: 120px minmax(0, 1fr); gap: 16px; padding-block: 16px; border-block-end: 1px solid var(--store-border); }
.QQ-note-name { color: var(--store-brand-text); font-size: var(--store-text-base); font-weight: var(--store-font-body-strong); line-height: var(--store-leading-ui); }
.QQ-note-text { margin: 0; color: var(--store-text-muted); font-size: var(--store-text-base); line-height: var(--store-leading-body); }
.QQ-feat-actions { display: flex; margin-block-start: 32px; }
@media (max-width: 1023px) {
  .QQ-hero-in { grid-template-columns: minmax(0, 1fr); gap: 36px; min-height: 0; }
  .QQ-hero-media { max-width: 520px; }
  .QQ-feat { grid-template-columns: minmax(0, 1fr); gap: 36px; }
  .QQ-feat-media { max-width: 440px; }
}
@media (max-width: 767px) {
  .QQ-tiles { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
  .QQ-tile { padding: 14px; }
  .QQ-note { grid-template-columns: minmax(0, 1fr); gap: 4px; }
}
EOF
}
