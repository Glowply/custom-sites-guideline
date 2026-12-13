PFX=dar; NAME="دار العود"
BASE_SED='s#^\(\.QQ-cat-media {.*\)border-radius: var(--store-radius);#\1border-radius: 999px 999px var(--store-radius) var(--store-radius);#'
ABOUT="دهن عود وبخور ومسك وعطور شرقية، لمحبي الروائح الأصيلة."
SECTIONS=( "hero inverse الواجهة" "band highlight شريط_الروائح" "cats default الأقسام" "newest default وصل_حديثا" "gift alt هدية_شرقية" "featured default اخترنالك" )
sec_hero() { cat <<'EOF'
<div class="QQ-sec QQ-hero"><div class="QQ-wrap QQ-hero-in">
<div class="QQ-hero-text">
<span class="QQ-eyebrow">عود وبخور ومسك</span>
<h1 class="QQ-hero-title">أصالة العطر الشرقي في كل تفصيلة</h1>
<p class="QQ-hero-lead">دهن عود وبخور ومسك وعطور شرقية، مختارة لمحبي الروائح الأصيلة.</p>
<div class="QQ-hero-actions"><a class="QQ-btn" href="{{SHOP}}">تسوّق العود</a></div>
</div>
<div class="QQ-hero-media"><div class="QQ-arch"><img class="QQ-arch-img" src="{{IMGURL:01}}" alt="مبخرة نحاسية يتصاعد منها دخان البخور"></div></div>
</div></div>
EOF
}
sec_band() { cat <<'EOF'
<div class="QQ-band"><div class="QQ-wrap QQ-band-in">
<span class="QQ-band-word">دهن عود</span><span class="QQ-band-sep" aria-hidden="true">•</span><span class="QQ-band-word">بخور</span><span class="QQ-band-sep" aria-hidden="true">•</span><span class="QQ-band-word">مسك</span><span class="QQ-band-sep" aria-hidden="true">•</span><span class="QQ-band-word">عنبر</span><span class="QQ-band-sep" aria-hidden="true">•</span><span class="QQ-band-word">عطور شرقية</span><span class="QQ-band-sep" aria-hidden="true">•</span><span class="QQ-band-word">مباخر</span>
</div></div>
EOF
}
sec_cats() { part_cats "الأقسام" "كل ما يحتاجه عشاق العطر الشرقي" "دار العود: قسم في شبكة الأقسام"; }
sec_newest() { part_row "جديدنا" "وصل حديثًا"; }
sec_gift() { cat <<'EOF'
<div class="QQ-sec"><div class="QQ-wrap QQ-gift">
<div class="QQ-gift-media"><div class="QQ-arch"><img class="QQ-arch-img" src="{{IMGURL:12}}" alt="تجربة عطر من علبة هدية"></div></div>
<div class="QQ-gift-text">
<span class="QQ-eyebrow">للهدايا</span>
<h2 class="QQ-title">هدية بطابع شرقي</h2>
<p class="QQ-gift-lead">اختار من دهن العود والبخور والمسك هدية تليق باللي بتحبه، لكل مناسبة.</p>
<div class="QQ-gift-actions"><a class="QQ-btn" href="{{SHOP}}">اختار هديتك</a></div>
</div>
</div></div>
EOF
}
sec_featured() { part_row "مختاراتنا" "اخترنالك"; }
site_css() { cat <<'EOF'
.QQ-hero-in { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); align-items: center; gap: 64px; }
.QQ-hero-title { margin: 0; font-size: var(--store-title-xl); line-height: var(--store-leading-heading); }
.QQ-hero-lead { margin-block: 20px 0; margin-inline: 0; max-width: 460px; color: var(--store-text-muted); font-size: var(--store-text-lg); line-height: var(--store-leading-body); }
.QQ-hero-actions { display: flex; flex-wrap: wrap; gap: 12px; margin-block-start: 32px; }
.QQ-hero-media { display: flex; justify-content: center; min-width: 0; }
.QQ-arch { width: 100%; max-width: 460px; padding: 12px; border: 1px solid var(--store-x-deco); border-radius: 999px 999px var(--store-radius) var(--store-radius); box-sizing: border-box; }
.QQ-arch-img { display: block; width: 100%; aspect-ratio: 4 / 5; object-fit: cover; background-color: var(--store-surface); border-radius: 999px 999px var(--store-radius) var(--store-radius); }
.QQ-band { width: 100%; padding-block: 16px; }
.QQ-band-in { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 8px 22px; }
.QQ-band-word { font-family: var(--store-font-heading); font-size: var(--store-title-sm); font-weight: var(--store-font-heading-weight); line-height: var(--store-leading-heading); }
.QQ-band-sep { color: var(--store-text); font-size: var(--store-text-base); line-height: var(--store-leading-ui); }
.QQ-gift { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); align-items: center; gap: 64px; }
.QQ-gift-media { display: flex; justify-content: center; min-width: 0; }
.QQ-gift-lead { margin-block: 16px 0; margin-inline: 0; max-width: 440px; color: var(--store-text-muted); font-size: var(--store-text-lg); line-height: var(--store-leading-body); }
.QQ-gift-actions { display: flex; margin-block-start: 28px; }
@media (max-width: 1023px) {
  .QQ-hero-in { grid-template-columns: minmax(0, 1fr); gap: 36px; }
  .QQ-gift { grid-template-columns: minmax(0, 1fr); gap: 36px; }
}
@media (max-width: 767px) {
  .QQ-arch { max-width: 340px; }
}
EOF
}
