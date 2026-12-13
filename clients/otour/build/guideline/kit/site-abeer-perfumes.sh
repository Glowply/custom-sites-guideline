PFX=abr; NAME="عبير"
ABOUT="عطور رجالي وحريمي وللجنسين، بتركيبات تناسب كل ذوق وكل مناسبة."
SECTIONS=( "hero default الواجهة" "band inverse شريط_العائلات" "cats default الأقسام" "newest default وصل_حديثا" "promo inverse محتار_تختار" "featured alt اخترنالك" )
sec_hero() { cat <<'EOF'
<div class="QQ-sec QQ-hero"><div class="QQ-wrap QQ-hero-in">
<div class="QQ-hero-text">
<span class="QQ-eyebrow">عطور لكل يوم</span>
<h1 class="QQ-hero-title">عطر يشبهك <span class="QQ-hero-mark">ويفضل معاك طول اليوم</span></h1>
<p class="QQ-hero-lead">من الزهري الناعم للخشبي الدافي، اكتشف عطور بتركيبات مختلفة واختار اللي يعبّر عنك.</p>
<div class="QQ-hero-actions"><a class="QQ-btn" href="{{SHOP}}">تسوّق دلوقتي</a></div>
</div>
<div class="QQ-hero-media">
<span class="QQ-hero-blob" aria-hidden="true"></span>
<img class="QQ-hero-img QQ-hero-img1" src="{{IMGURL:01}}" alt="زجاجة عطر على خلفية وردية مع زهور">
<img class="QQ-hero-img QQ-hero-img2" src="{{IMGURL:02}}" alt="زجاجة عطر وردية على قماش ساتان">
</div>
</div></div>
EOF
}
sec_band() { cat <<'EOF'
<div class="QQ-band"><div class="QQ-wrap QQ-band-in">
<span class="QQ-band-word">منعش</span><span class="QQ-band-sep" aria-hidden="true">•</span><span class="QQ-band-word">خشبي</span><span class="QQ-band-sep" aria-hidden="true">•</span><span class="QQ-band-word">زهري</span><span class="QQ-band-sep" aria-hidden="true">•</span><span class="QQ-band-word">عنبري</span><span class="QQ-band-sep" aria-hidden="true">•</span><span class="QQ-band-word">حمضي</span><span class="QQ-band-sep" aria-hidden="true">•</span><span class="QQ-band-word">مسكي</span><span class="QQ-band-sep" aria-hidden="true">•</span><span class="QQ-band-word">شرقي</span>
</div></div>
EOF
}
sec_cats() { part_cats "الأقسام" "تسوّق حسب ذوقك" "عبير: قسم في شبكة الأقسام"; }
sec_newest() { part_row "جديدنا" "وصل حديثًا"; }
sec_promo() { cat <<'EOF'
<div class="QQ-sec"><div class="QQ-wrap QQ-promo">
<div class="QQ-promo-text">
<span class="QQ-eyebrow">لو محتار</span>
<h2 class="QQ-title">مش عارف تختار عطرك؟</h2>
<p class="QQ-promo-lead">ابدأ بعائلتك العطرية المفضلة: زهري أو خشبي أو شرقي أو منعش، وتصفّح العطور اللي تناسب ذوقك.</p>
<div class="QQ-promo-actions"><a class="QQ-btn" href="{{SHOP}}">تصفّح العطور</a></div>
</div>
<div class="QQ-promo-media"><img class="QQ-promo-img" src="{{IMGURL:12}}" alt="يد تجرّب عطرًا من زجاجة صغيرة"></div>
</div></div>
EOF
}
sec_featured() { part_row "مختاراتنا" "اخترنالك"; }
site_css() { cat <<'EOF'
.QQ-hero-in { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); align-items: center; gap: 56px; }
.QQ-hero-title { margin: 0; font-size: var(--store-title-xl); line-height: var(--store-leading-heading); }
.QQ-hero-mark { color: var(--store-brand-text); }
.QQ-hero-lead { margin-block: 20px 0; margin-inline: 0; max-width: 480px; color: var(--store-text-muted); font-size: var(--store-text-lg); line-height: var(--store-leading-body); }
.QQ-hero-actions { display: flex; flex-wrap: wrap; gap: 12px; margin-block-start: 32px; }
.QQ-hero-media { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); grid-template-rows: repeat(12, minmax(0, 1fr)); aspect-ratio: 1 / 1; }
.QQ-hero-blob { grid-area: 1 / 1 / 11 / 11; border-radius: 50%; background-color: var(--store-x-deco); }
.QQ-hero-img { display: block; width: 100%; height: 100%; object-fit: cover; background-color: var(--store-surface); border-radius: var(--store-radius); box-shadow: 0 18px 40px var(--store-shadow); }
.QQ-hero-img1 { grid-area: 2 / 2 / 11 / 9; }
.QQ-hero-img2 { grid-area: 7 / 8 / 13 / 13; }
.QQ-band { width: 100%; padding-block: 18px; }
.QQ-band-in { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 8px 22px; }
.QQ-band-word { font-family: var(--store-font-heading); font-size: var(--store-title-sm); font-weight: var(--store-font-heading-weight); line-height: var(--store-leading-heading); }
.QQ-band-sep { color: var(--store-text-muted); font-size: var(--store-text-base); line-height: var(--store-leading-ui); }
.QQ-promo { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); align-items: center; gap: 56px; }
.QQ-promo-lead { margin-block: 16px 0; margin-inline: 0; max-width: 460px; color: var(--store-text-muted); font-size: var(--store-text-lg); line-height: var(--store-leading-body); }
.QQ-promo-actions { display: flex; margin-block-start: 28px; }
.QQ-promo-media { min-width: 0; }
.QQ-promo-img { display: block; width: 100%; aspect-ratio: 1 / 1; object-fit: cover; background-color: var(--store-surface); border-radius: var(--store-radius); }
@media (max-width: 1023px) {
  .QQ-hero-in { grid-template-columns: minmax(0, 1fr); gap: 36px; }
  .QQ-hero-media { max-width: 520px; }
  .QQ-promo { grid-template-columns: minmax(0, 1fr); gap: 32px; }
}
EOF
}
