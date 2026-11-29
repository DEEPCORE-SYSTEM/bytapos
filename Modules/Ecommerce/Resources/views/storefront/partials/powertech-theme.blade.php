<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
body.powertech-store { --font-sans:'Plus Jakarta Sans',sans-serif; --gold-300:#06b6d4; --gold-400:#0284c7; --gold-500:#0284c7; --gold-600:#0369a1; --sky-400:#f97316; --sky-500:#ea580c; background:#f1f5f9; font-family:var(--font-sans); -webkit-text-size-adjust:100%; text-size-adjust:100%; }
.pt-wrap { max-width:1280px; margin:auto; padding:24px 16px; }
.pt-hero-grid { display:grid; grid-template-columns:2fr 1fr; gap:20px; }
.pt-banner { position:relative; overflow:hidden; background:radial-gradient(ellipse at top right,#075985,transparent 65%),#0b1329; border-radius:24px; padding:48px; min-height:380px; display:flex; flex-direction:column; justify-content:center; }
.pt-banner h1 { color:white; font-size:clamp(28px,4vw,48px); line-height:1.12; max-width:640px; margin:16px 0; font-weight:800; }
.pt-banner p { color:#cbd5e1; max-width:560px; line-height:1.7; }
.pt-eyebrow { color:#67e8f9; font-size:11px; font-weight:800; letter-spacing:.12em; text-transform:uppercase; }
.pt-cta { display:inline-flex; align-items:center; gap:10px; background:#0284c7; color:white!important; padding:13px 22px; border-radius:12px; font-weight:800; margin-top:24px; align-self:flex-start; }
.pt-cta:hover { background:#0369a1; }
.pt-promos { display:grid; gap:14px; }
.pt-promo { padding:24px; border-radius:18px; background:#e0f2fe; border:1px solid #bae6fd; display:flex; flex-direction:column; justify-content:center; color:#0369a1; }
.pt-promo:nth-child(2) { background:#fff7ed; border-color:#fed7aa; color:#c2410c; }
.pt-promo:nth-child(3) { background:#0f172a; border-color:#1e293b; color:#67e8f9; }
.pt-promo h3 { color:inherit; font-weight:800; margin:5px 0; font-size:18px; }
.pt-promo span { font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.06em; }
.pt-promo small { color:inherit; opacity:.8; }
@media(max-width:767px) {
    .pt-hero-grid { grid-template-columns:1fr; }
    .pt-banner { padding:28px; min-height:340px; }
    .pt-promos { grid-template-columns:repeat(3,minmax(0,1fr)); gap:8px; }
    .pt-promo { padding:14px 10px; }
    .pt-promo h3 { font-size:13px; }
    .pt-promo small { display:none; }
    .store-products-eyebrow { font-size:10px!important; }
    .store-products-title { font-size:27.6px!important; }
    .store-products-view-all { font-size:11.12px!important; }
    .store-product-card .store-product-badge { font-size:8.88px!important; }
    .store-product-card .store-product-category { font-size:9.52px!important; }
    .store-product-card .store-product-name { font-size:13.2px!important; }
    /* Tarjeta de producto compacta en celular */
    .store-product-card .store-product-media { min-height:0!important; height:130px; padding:8px!important; }
    .store-product-card .store-product-media img { max-height:114px!important; }
    .store-product-card .store-product-info { padding:8px 10px 2px!important; }
    .store-product-card .store-product-name { min-height:2.5em!important; line-height:1.25!important; }
    .store-product-card .store-product-footer { padding:0 10px 10px!important; margin-top:4px!important; }
    .store-product-card .store-product-pricebox { background:transparent!important; border:0!important; padding:0!important; margin-bottom:8px!important; }
    .store-product-card .store-product-price,
    #catalog-grid .store-product-card .store-product-price { font-size:16px!important; white-space:nowrap; }
    .store-product-card .store-product-price-note,
    .store-product-card .store-product-logistics,
    .store-product-card .store-product-detail { display:none!important; }
    .store-product-card .store-product-action { font-size:10px!important; padding:6px 8px!important; min-height:32px; gap:4px!important; letter-spacing:0.02em!important; border-radius:10px!important; }
    .store-product-card .store-product-action svg,
    .store-product-card .store-product-action i { width:13px!important; height:13px!important; }
}
</style>
