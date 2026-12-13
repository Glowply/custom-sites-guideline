PFX=skn; NAME="سكينة"
ABOUT="شموع معطّرة وفوّاحات ومعطرات جو بروائح هادية، لكل ركن في البيت."
SECTIONS=( "hero default الواجهة" "cats default الأقسام" "newest default وصل_حديثا" "rooms alt حسب_الأوضة" "featured default اخترنالك" )
sec_hero() { cat <<'EOF'
<div class="QQ-sec QQ-hero"><div class="QQ-wrap QQ-hero-in">
<div class="QQ-hero-text">
<span class="QQ-eyebrow">عطور للبيت</span>
<h1 class="QQ-hero-title">خلّي بيتك أهدى <span class="QQ-hero-mark">بريحة بتحبها</span></h1>
<p class="QQ-hero-lead">شموع معطّرة وفوّاحات ومعطرات جو بروائح هادية، تملا المكان من غير ما تزعج.</p>
<div class="QQ-hero-actions"><a class="QQ-btn" href="{{SHOP}}">تسوّق دلوقتي</a></div>
</div>
<div class="QQ-hero-media"><img class="QQ-hero-img" src="{{IMGURL:01}}" alt="فوّاحة كهرمانية بأعواد على قماش طبيعي"></div>
</div></div>
EOF
}
sec_cats() { part_cats "الأقسام" "تسوّق حسب النوع" "سكينة: قسم في شبكة الأقسام"; }
sec_newest() { part_row "جديدنا" "وصل حديثًا"; }
room() { echo "<a class=\"QQ-room store-scheme-media\" href=\"{{SHOP}}\"><img class=\"QQ-room-img\" src=\"{{IMGURL:$1}}\" alt=\"$2\"><span class=\"QQ-room-scrim\" aria-hidden=\"true\"></span><span class=\"QQ-room-body\"><span class=\"QQ-room-name\">$2</span><span class=\"QQ-room-text\">$3</span></span></a>"; }
sec_rooms() { cat <<'EOF'
<div class="QQ-sec"><div class="QQ-wrap">
<div class="QQ-head"><div><span class="QQ-eyebrow">حسب الأوضة</span><h2 class="QQ-title">ريحة لكل ركن في بيتك</h2><p class="QQ-sub">لكل مساحة مزاجها، وفيه روايح تناسب كل واحدة.</p></div></div>
<div class="QQ-rooms">
EOF
room 11 "الصالة" "روايح دافية من العود والفانيليا تستقبل ضيوفك."
room 12 "أوضة النوم" "لافندر ومسك ناعم يساعدوك تسترخي."
room 13 "الحمّام" "روايح منعشة ونضيفة من الحمضيات والنعناع."
room 14 "المدخل" "أول انطباع من خشب الأرز والياسمين."
echo '</div>'; echo '</div></div>'; }
sec_featured() { part_row "مختاراتنا" "اخترنالك"; }
site_css() { cat <<'EOF'
.QQ-hero-in { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); align-items: center; gap: 56px; }
.QQ-hero-title { margin: 0; font-size: var(--store-title-xl); line-height: var(--store-leading-heading); }
.QQ-hero-mark { color: var(--store-brand-text); }
.QQ-hero-lead { margin-block: 20px 0; margin-inline: 0; max-width: 460px; color: var(--store-text-muted); font-size: var(--store-text-lg); line-height: var(--store-leading-body); }
.QQ-hero-actions { display: flex; flex-wrap: wrap; gap: 12px; margin-block-start: 32px; }
.QQ-hero-media { min-width: 0; }
.QQ-hero-img { display: block; width: 100%; aspect-ratio: 1 / 1; object-fit: cover; background-color: var(--store-surface); border-radius: calc(var(--store-radius) * 2); }
.QQ-rooms { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 16px; }
.QQ-room { position: relative; display: flex; align-items: flex-end; aspect-ratio: 3 / 4; padding: 20px; color: var(--store-text); text-decoration: none; box-sizing: border-box; }
.QQ-room-img { position: absolute; inset: 0; display: block; width: 100%; height: 100%; object-fit: cover; background-color: var(--store-surface); border-radius: var(--store-radius); }
.QQ-room-scrim { position: absolute; inset: 0; border-radius: var(--store-radius); background-color: var(--store-scrim); }
.QQ-room-body { position: relative; display: flex; flex-direction: column; gap: 6px; }
.QQ-room-name { font-family: var(--store-font-heading); font-size: var(--store-title-sm); font-weight: var(--store-font-heading-weight); line-height: var(--store-leading-heading); }
.QQ-room-text { color: var(--store-text-muted); font-size: var(--store-text-sm); line-height: var(--store-leading-body); }
@media (max-width: 1023px) {
  .QQ-hero-in { grid-template-columns: minmax(0, 1fr); gap: 36px; }
  .QQ-rooms { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 479px) {
  .QQ-rooms { grid-template-columns: minmax(0, 1fr); }
  .QQ-room { aspect-ratio: 4 / 3; }
}
EOF
}
