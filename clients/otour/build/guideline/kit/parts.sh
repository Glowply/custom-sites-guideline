#!/bin/bash
# Shared parts. Each function prints html-to-page markup with the class prefix QQ (replaced per site).
# {{SHOP}} {{ACCOUNT}} {{CART}} {{IMGURL:nn}} are filled on the server.
ACCT_SVG='<svg class="QQ-hdr-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg>'
part_header() { # $1 loop name
cat <<EOF
<header class="QQ-hdr">
<div class="QQ-wrap QQ-hdr-bar">
<div class="QQ-hdr-logo"></div>
<nav class="QQ-hdr-nav" aria-label="القائمة الرئيسية">
<ul class="QQ-hdr-loop" bd-loop="terms" bd-taxonomy="product_cat" bd-loop-name="$1"><li class="QQ-hdr-item"><a class="QQ-hdr-link" bd-href="term_permalink" bd-bind="term_name"></a></li></ul>
<a class="QQ-hdr-link" href="{{SHOP}}">كل المنتجات</a>
</nav>
<div class="QQ-hdr-icons">
<div class="QQ-hdr-ico" bd-woo="search"></div>
<a class="QQ-hdr-ico" href="{{ACCOUNT}}" aria-label="حسابي">$ACCT_SVG</a>
<div class="QQ-hdr-ico" bd-woo="mini-cart"></div>
</div>
</div>
</header>
EOF
}
part_footer() { # $1 about text, $2 loop name
cat <<EOF
<footer class="QQ-ftr">
<div class="QQ-wrap QQ-ftr-grid">
<div class="QQ-ftr-col"><p class="QQ-ftr-about">$1</p><div class="QQ-ftr-social"></div></div>
<div class="QQ-ftr-col"><h2 class="QQ-ftr-h">تسوّق</h2><div class="QQ-ftr-list"><a class="QQ-ftr-link" href="{{SHOP}}">كل المنتجات</a><ul class="QQ-ftr-loop" bd-loop="terms" bd-taxonomy="product_cat" bd-loop-name="$2"><li class="QQ-ftr-item"><a class="QQ-ftr-link" bd-href="term_permalink" bd-bind="term_name"></a></li></ul></div></div>
<div class="QQ-ftr-col"><h2 class="QQ-ftr-h">حسابك</h2><div class="QQ-ftr-list"><a class="QQ-ftr-link" href="{{CART}}">السلة</a><a class="QQ-ftr-link" href="{{ACCOUNT}}">حسابي</a></div></div>
<div class="QQ-ftr-col QQ-ftr-policies"></div>
</div>
<div class="QQ-ftr-bottom"><div class="QQ-wrap"><p class="QQ-ftr-copy">جميع الحقوق محفوظة</p></div></div>
</footer>
EOF
}
part_cats() { # $1 eyebrow $2 title $3 loop name
cat <<EOF
<div class="QQ-sec"><div class="QQ-wrap">
<div class="QQ-head"><div><span class="QQ-eyebrow">$1</span><h2 class="QQ-title">$2</h2></div><a class="QQ-more" href="{{SHOP}}">كل المنتجات</a></div>
<ul class="QQ-cats" bd-loop="terms" bd-taxonomy="product_cat" bd-loop-name="$3"><li class="QQ-cat"><a class="QQ-cat-link" bd-href="term_permalink"><span class="QQ-cat-media"><img class="QQ-cat-img" bd-src="woocommerce_category_image" bd-alt="term_name"></span><span class="QQ-cat-name" bd-bind="term_name"></span></a></li></ul>
</div></div>
EOF
}
part_row() { # $1 eyebrow $2 title
cat <<EOF
<div class="QQ-sec"><div class="QQ-wrap">
<div class="QQ-head"><div><span class="QQ-eyebrow">$1</span><h2 class="QQ-title">$2</h2></div><a class="QQ-more" href="{{SHOP}}">عرض الكل</a></div>
<div class="QQ-products" bd-woo="products"></div>
</div></div>
EOF
}
part_shop() {
cat <<'EOF'
<div class="QQ-sec QQ-shop"><div class="QQ-wrap">
<nav class="QQ-crumbs" bd-woo="breadcrumbs"></nav>
<h1 class="QQ-title QQ-shop-title" bd-bind="archive_title" bd-params='{"disable_prefix":"1"}'></h1>
<div class="QQ-products" bd-woo="shop"></div>
</div></div>
EOF
}
part_product() {
cat <<'EOF'
<div class="QQ-sec"><div class="QQ-wrap">
<div class="QQ-pdp" bd-woo="product">
<nav class="QQ-crumbs" bd-woo="breadcrumbs"></nav>
<div class="QQ-pdp-top">
<div class="QQ-pdp-media"><div class="QQ-pdp-gallery" bd-woo="gallery"></div><div class="QQ-pdp-thumbs" bd-woo="gallery-thumbs"></div></div>
<div class="QQ-pdp-buy"><h1 class="QQ-pdp-title" bd-woo="title"></h1><div class="QQ-pdp-price" bd-woo="price"></div><div class="QQ-pdp-excerpt" bd-woo="excerpt"></div><div class="QQ-pdp-cta" bd-woo="add-to-cart"></div></div>
</div>
<div class="QQ-pdp-tabs" bd-woo="tabs"></div>
<div class="QQ-pdp-related" bd-woo="related-products"></div>
</div>
</div></div>
EOF
}
part_page() {
cat <<'EOF'
<div class="QQ-sec QQ-page"><div class="QQ-wrap">
<h1 class="QQ-title QQ-page-title" bd-bind="post_title"></h1>
<div class="QQ-page-body"></div>
</div></div>
EOF
}
part_empty() { # the product rows' empty state (a Global Block), one line
cat <<'EOF2'
<p class="QQ-empty">لسه مفيش منتجات هنا، زورنا تاني قريب.</p>
EOF2
}
