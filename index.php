<?php
require __DIR__ . '/blog/lib.php';

$contactState = contact_process('/?sent=1#contact');

$ahsan = author('ahsan');
$siam = author('siam');

$allCs = live_case_studies();
$ahsanCs = array_values(array_filter($allCs, function ($c) { return ($c['lead_specialist'] ?? 'ahsan') !== 'siam'; }));
$siamCs = array_values(array_filter($allCs, function ($c) { return ($c['lead_specialist'] ?? 'ahsan') === 'siam'; }));

$pickHome = function (array $list, int $limit = 4): array {
    $feat = array_values(array_filter($list, function ($c) { return !empty($c['is_homepage_featured']); }));
    return array_slice($feat ?: $list, 0, $limit);
};

$ahsanHome = $pickHome($ahsanCs, 4);
$siamHome = $pickHome($siamCs, 4);

// Build a balanced agency showcase (top 2 from Ahsan + top 2 from Siam first for All Featured,
// plus up to 4 per specialist available cleanly when filtered via the specialist tabs).
$interleaved = [];
$maxLen = max(count($ahsanHome), count($siamHome));
for ($i = 0; $i < $maxLen; $i++) {
    if (isset($ahsanHome[$i])) $interleaved[] = $ahsanHome[$i];
    if (isset($siamHome[$i])) $interleaved[] = $siamHome[$i];
}
$selectedIds = [];
$showcaseCs = [];
foreach ($interleaved as $cs) {
    $cid = (int)$cs['id'];
    if (isset($selectedIds[$cid])) continue;
    $selectedIds[$cid] = true;
    $showcaseCs[] = $cs;
}

// Mark which 4 cards lead the default "All Featured" single-row view (balanced 2 Ahsan + 2 Siam where available)
$defaultIds = [];
$ahsanDefault = array_slice($ahsanHome, 0, 2);
$siamDefault = array_slice($siamHome, 0, 2);
foreach (array_merge($ahsanDefault, $siamDefault) as $dcs) {
    $defaultIds[(int)$dcs['id']] = true;
}
if (count($defaultIds) < 4) {
    foreach ($showcaseCs as $dcs) {
        if (count($defaultIds) >= 4) break;
        $defaultIds[(int)$dcs['id']] = true;
    }
}

$latestPosts = array_slice(live(), 0, 3);

$homeCsList = [];
foreach ($showcaseCs as $i => $cs) {
    $homeCsList[] = [
        '@type' => 'ListItem',
        'position' => $i + 1,
        'url' => SITE . '/case-studies/' . $cs['slug'],
        'name' => $cs['title'],
    ];
}

$head = '<meta property="og:type" content="website">'
    . '<meta property="og:image" content="' . h(SITE . '/assets/img/og-image.png') . '">'
    . '<meta property="og:image:width" content="1200">'
    . '<meta property="og:image:height" content="630">'
    . '<meta name="twitter:card" content="summary_large_image">'
    . schema_script([
        schema_website_node(),
        schema_org_node(),
        schema_person_node('ahsan', true),
        schema_person_node('siam', true),
        [
            '@type' => 'WebPage',
            '@id' => SITE . '/#webpage',
            'url' => SITE . '/',
            'name' => 'Averpeak — Digital Growth Consultancy | SEO, AEO, GEO & Paid Ads',
            'description' => 'Averpeak is a data-driven digital growth consultancy focused on SEO, AEO, GEO, Technical SEO and Paid Ads to help brands compound visibility and revenue.',
            'isPartOf' => ['@id' => SITE . '/#website'],
            'about' => ['@id' => SITE . '/#org'],
            'inLanguage' => 'en',
            'mainEntity' => $homeCsList ? ['@type' => 'ItemList', 'itemListElement' => $homeCsList] : null,
        ],
    ]);

page_top(
    'Averpeak | Digital Growth Consultancy',
    'Averpeak is a digital growth consultancy led by Ahsan Jannat and Siam Samin. Evidence-led SEO, AEO, GEO and paid media built on strategy and real growth.',
    SITE . '/',
    $head,
    'home'
);

$renderCaseVisual = function (array $cs): string {
    $imgSrc = $cs['card_image'] ?: $cs['hero_image'];
    $imgAlt = $cs['card_image'] ? $cs['card_image_alt'] : $cs['hero_image_alt'];
    if ($imgSrc) {
        return '<figure class="cs-home-media">' . img($imgSrc, (string)$imgAlt, 'loading="lazy"') . '</figure>';
    }
    $cat = strtolower((string)($cs['category_slug'] ?? $cs['category_name'] ?? 'seo'));
    if (strpos($cat, 'local') !== false) {
        return '<div class="cs-home-viz cs-home-viz--map" aria-hidden="true">'
            . '<svg viewBox="0 0 280 120" fill="none">'
            . '<rect width="280" height="120" rx="4" fill="currentColor" fill-opacity=".04"/>'
            . '<path d="M0 36h280M0 78h280M68 0v120M155 0v120M224 0v120" stroke="currentColor" stroke-opacity=".1" stroke-width="1"/>'
            . '<path d="M18 96c45-12 68-42 122-46 46-4 76 16 122-26" stroke="#286f64" stroke-opacity=".45" stroke-width="2" stroke-dasharray="4 4"/>'
            . '<path d="M140 24c-11 0-20 9-20 20 0 15 20 35 20 35s20-20 20-35c0-11-9-20-20-20z" fill="#286f64"/>'
            . '<circle cx="140" cy="44" r="7" fill="#f6f4ee"/>'
            . '<rect x="16" y="14" width="84" height="22" rx="11" fill="#ffffff" stroke="currentColor" stroke-opacity=".12"/>'
            . '<text x="58" y="29" text-anchor="middle" font-size="10" font-weight="600" fill="#286f64">Top 3 Pack</text>'
            . '</svg></div>';
    }
    if (strpos($cat, 'aeo') !== false || strpos($cat, 'geo') !== false) {
        return '<div class="cs-home-viz cs-home-viz--aeo" aria-hidden="true">'
            . '<svg viewBox="0 0 280 120" fill="none">'
            . '<rect width="280" height="120" rx="4" fill="currentColor" fill-opacity=".04"/>'
            . '<rect x="18" y="16" width="244" height="88" rx="6" fill="#ffffff" stroke="currentColor" stroke-opacity=".14"/>'
            . '<rect x="30" y="28" width="74" height="14" rx="7" fill="#286f64" fill-opacity=".14"/>'
            . '<text x="67" y="38" text-anchor="middle" font-size="8.5" font-weight="700" fill="#286f64">AI ANSWER</text>'
            . '<rect x="30" y="51" width="196" height="8" rx="4" fill="currentColor" fill-opacity=".18"/>'
            . '<rect x="30" y="65" width="170" height="8" rx="4" fill="currentColor" fill-opacity=".11"/>'
            . '<rect x="30" y="79" width="128" height="8" rx="4" fill="currentColor" fill-opacity=".08"/>'
            . '<path d="M236 26l2.5 5.5L244 34l-5.5 2.5L236 42l-2.5-5.5L228 34l5.5-2.5z" fill="#286f64"/>'
            . '</svg></div>';
    }
    if (strpos($cat, 'meta') !== false || strpos($cat, 'ads') !== false) {
        return '<div class="cs-home-viz cs-home-viz--bars" aria-hidden="true">'
            . '<svg viewBox="0 0 280 120" fill="none">'
            . '<rect width="280" height="120" rx="4" fill="currentColor" fill-opacity=".04"/>'
            . '<line x1="20" y1="98" x2="260" y2="98" stroke="currentColor" stroke-opacity=".12"/>'
            . '<rect x="32" y="72" width="24" height="26" rx="3" fill="#286f64" fill-opacity=".28"/>'
            . '<rect x="68" y="60" width="24" height="38" rx="3" fill="#286f64" fill-opacity=".42"/>'
            . '<rect x="104" y="48" width="24" height="50" rx="3" fill="#286f64" fill-opacity=".56"/>'
            . '<rect x="140" y="34" width="24" height="64" rx="3" fill="#286f64" fill-opacity=".72"/>'
            . '<rect x="176" y="24" width="24" height="74" rx="3" fill="#286f64" fill-opacity=".86"/>'
            . '<rect x="212" y="14" width="24" height="84" rx="3" fill="#286f64"/>'
            . '</svg></div>';
    }
    return '<div class="cs-home-viz cs-home-viz--line" aria-hidden="true">'
        . '<svg viewBox="0 0 280 120" fill="none">'
        . '<rect width="280" height="120" rx="4" fill="currentColor" fill-opacity=".04"/>'
        . '<path d="M18 32h244M18 62h244M18 92h244" stroke="currentColor" stroke-opacity=".08" stroke-dasharray="3 3"/>'
        . '<path d="M22 94C64 88 94 74 134 62s72-18 122-42v76H22z" fill="#286f64" fill-opacity=".14"/>'
        . '<path d="M22 94C64 88 94 74 134 62s72-18 122-42" stroke="#286f64" stroke-width="2.5" stroke-linecap="round"/>'
        . '<circle cx="134" cy="62" r="4" fill="#286f64"/>'
        . '<circle cx="256" cy="20" r="5" fill="#286f64" stroke="#ffffff" stroke-width="2"/>'
        . '</svg></div>';
};
?>

<section class="hero-agency">
  <svg class="hero-orbital" viewBox="0 0 600 600" fill="none" aria-hidden="true">
    <circle cx="340" cy="280" r="240" stroke="currentColor" stroke-width="1"/>
    <circle cx="340" cy="280" r="168" stroke="currentColor" stroke-width="1" stroke-dasharray="4 6"/>
  </svg>
  <div class="wrap hero-agency-grid">
    <div class="hero-agency-copy">
      <p class="eyebrow">Digital Growth Consultancy</p>
      <h1>Strategies, experiments and <em>real growth.</em></h1>
      <p class="lead">A digital growth consultancy focused on SEO, AEO, GEO, Technical SEO and Paid Ads to help ambitious brands scale visibility and revenue sustainably.</p>
      <div class="hero-actions">
        <a class="btn btn-primary" href="/case-studies/">Explore Our Work <span aria-hidden="true">→</span></a>
        <a class="hero-approach-link" href="/services">
          <span>Learn About Our Approach</span>
          <span class="hero-approach-ico" aria-hidden="true">
            <svg viewBox="0 0 16 16" width="11" height="11"><path fill="currentColor" d="M5 3.5l7 4.5-7 4.5z"/></svg>
          </span>
        </a>
      </div>
    </div>

    <div class="hero-agency-visual">
      <div class="hero-art-card">
        <svg class="hero-art-svg hero-seo-anim" viewBox="0 0 540 380" fill="none" role="img" aria-label="Animated SEO, AEO, GEO and Digital Marketing growth visualization">
          <defs>
            <linearGradient id="heroBgGrad" x1="0" y1="0" x2="540" y2="380" gradientUnits="userSpaceOnUse">
              <stop offset="0%" style="stop-color:var(--soft-blue)"/>
              <stop offset="100%" style="stop-color:var(--porcelain)"/>
            </linearGradient>
            <linearGradient id="heroCurveFill" x1="250" y1="150" x2="250" y2="320" gradientUnits="userSpaceOnUse">
              <stop offset="0%" style="stop-color:var(--mint);stop-opacity:.32"/>
              <stop offset="100%" style="stop-color:var(--mint);stop-opacity:.02"/>
            </linearGradient>
            <linearGradient id="heroPanelDark" x1="24" y1="64" x2="250" y2="320" gradientUnits="userSpaceOnUse">
              <stop offset="0%" style="stop-color:var(--ink-navy)"/>
              <stop offset="100%" style="stop-color:#0d1e29"/>
            </linearGradient>
            <filter id="heroCardShadow" x="-15%" y="-15%" width="130%" height="135%">
              <feDropShadow dx="0" dy="12" stdDeviation="10" flood-color="#142B3A" flood-opacity=".16"/>
            </filter>
          </defs>

          <!-- Backdrop canvas & subtle grid -->
          <rect width="540" height="380" rx="12" fill="url(#heroBgGrad)"/>
          <g stroke="#024950" stroke-opacity=".09" stroke-width="1">
            <line x1="0" y1="95" x2="540" y2="95"/>
            <line x1="0" y1="190" x2="540" y2="190"/>
            <line x1="0" y1="285" x2="540" y2="285"/>
            <line x1="135" y1="0" x2="135" y2="380"/>
            <line x1="270" y1="0" x2="270" y2="380"/>
            <line x1="405" y1="0" x2="405" y2="380"/>
          </g>
          <circle class="hseo-orbit" cx="270" cy="195" r="158" stroke="#024950" stroke-opacity=".18" stroke-width="1.2" stroke-dasharray="5 7"/>

          <!-- Main Analytics & SERP Window -->
          <g filter="url(#heroCardShadow)">
            <rect x="24" y="26" width="492" height="316" rx="12" fill="#142B3A" stroke="#024950" stroke-width="1.2"/>
          </g>
          <!-- Window top bar -->
          <rect x="24" y="26" width="492" height="36" rx="12" fill="#0F212D"/>
          <rect x="24" y="50" width="492" height="12" fill="#0F212D"/>
          <line x1="24" y1="62" x2="516" y2="62" stroke="#DCE8EF" stroke-opacity=".16" stroke-width="1"/>
          <circle cx="44" cy="44" r="4.5" fill="#DCE8EF" fill-opacity=".35"/>
          <circle cx="59" cy="44" r="4.5" fill="#D99B50" fill-opacity=".85"/>
          <circle cx="74" cy="44" r="4.5" fill="#53D6B0" fill-opacity=".95"/>

          <!-- Animated Search Query Pill -->
          <rect x="96" y="34" width="232" height="20" rx="10" fill="#142B3A" stroke="#53D6B0" stroke-opacity=".35" stroke-width="1"/>
          <circle cx="110" cy="44" r="4.2" stroke="#53D6B0" stroke-width="1.5"/>
          <line x1="113" y1="47" x2="116" y2="50" stroke="#53D6B0" stroke-width="1.5" stroke-linecap="round"/>
          <rect x="124" y="41.5" width="118" height="5" rx="2.5" fill="#DCE8EF" fill-opacity=".22"/>
          <rect class="hseo-scan-bar" x="124" y="41.5" width="42" height="5" rx="2.5" fill="#53D6B0" fill-opacity=".85"/>

          <!-- Left Column: SERP + AEO + GEO Citations Card -->
          <rect x="40" y="78" width="212" height="244" rx="10" fill="url(#heroPanelDark)" stroke="#DCE8EF" stroke-opacity=".14"/>
          <!-- Rank #1 row -->
          <g class="hseo-serp-row hseo-serp-1">
            <rect x="54" y="94" width="184" height="56" rx="8" fill="#ffffff" fill-opacity=".06" stroke="#53D6B0" stroke-opacity=".32"/>
            <rect x="64" y="104" width="40" height="16" rx="8" fill="#53D6B0"/>
            <text x="84" y="115" text-anchor="middle" font-family="Inter, sans-serif" font-size="8.2" font-weight="700" fill="#142B3A">#1 SERP</text>
            <rect x="110" y="107" width="84" height="6" rx="3" fill="#FFFFFF" fill-opacity=".88"/>
            <rect x="64" y="128" width="152" height="4.5" rx="2.2" fill="#DCE8EF" fill-opacity=".48"/>
            <rect x="64" y="137" width="118" height="4.5" rx="2.2" fill="#DCE8EF" fill-opacity=".32"/>
          </g>

          <!-- AEO Featured Snippet Card -->
          <g class="hseo-serp-row hseo-serp-2">
            <rect x="54" y="162" width="184" height="66" rx="8" fill="#ffffff" fill-opacity=".05" stroke="#DCE8EF" stroke-opacity=".2"/>
            <rect x="64" y="172" width="54" height="15" rx="7.5" fill="#024950"/>
            <text x="91" y="182.5" text-anchor="middle" font-family="Inter, sans-serif" font-size="8" font-weight="700" fill="#FFFFFF">AEO ANSWER</text>
            <rect x="124" y="176" width="96" height="5" rx="2.5" fill="#FFFFFF" fill-opacity=".75"/>
            <rect x="64" y="196" width="158" height="4.5" rx="2.2" fill="#DCE8EF" fill-opacity=".48"/>
            <rect x="64" y="206" width="140" height="4.5" rx="2.2" fill="#DCE8EF" fill-opacity=".34"/>
            <rect x="64" y="216" width="96" height="4.5" rx="2.2" fill="#53D6B0"/>
          </g>

          <!-- GEO / AI Citations Strip -->
          <g class="hseo-serp-row hseo-serp-3">
            <rect x="54" y="240" width="184" height="66" rx="8" fill="#ffffff" fill-opacity=".05" stroke="#DCE8EF" stroke-opacity=".18"/>
            <circle cx="70" cy="256" r="5" fill="#53D6B0"/>
            <circle class="hseo-pulse-ring" cx="70" cy="256" r="5" stroke="#53D6B0" stroke-width="1.5"/>
            <text x="82" y="259" font-family="Inter, sans-serif" font-size="8.5" font-weight="600" fill="#FFFFFF">GEO AI Citations</text>
            <rect x="64" y="272" width="50" height="18" rx="5" fill="#ffffff" fill-opacity=".1"/>
            <text x="89" y="284" text-anchor="middle" font-family="Inter, sans-serif" font-size="7.5" font-weight="600" fill="#DCE8EF">Gemini</text>
            <rect x="120" y="272" width="54" height="18" rx="5" fill="#ffffff" fill-opacity=".1"/>
            <text x="147" y="284" text-anchor="middle" font-family="Inter, sans-serif" font-size="7.5" font-weight="600" fill="#DCE8EF">ChatGPT</text>
            <rect x="180" y="272" width="48" height="18" rx="5" fill="#D99B50"/>
            <text x="204" y="284" text-anchor="middle" font-family="Inter, sans-serif" font-size="7.5" font-weight="700" fill="#142B3A">AIO ✓</text>
          </g>

          <!-- Right Column: Growth Curve & Channel Bars -->
          <rect x="268" y="78" width="232" height="154" rx="10" fill="#0F212D" stroke="#DCE8EF" stroke-opacity=".16" stroke-width="1"/>
          <text x="284" y="99" font-family="Inter, sans-serif" font-size="9" font-weight="700" fill="#DCE8EF" letter-spacing=".06em">ORGANIC &amp; PAID VELOCITY</text>
          <!-- Chart baseline grid -->
          <line x1="284" y1="126" x2="484" y2="126" stroke="#DCE8EF" stroke-opacity=".16" stroke-width="1" stroke-dasharray="3 3"/>
          <line x1="284" y1="158" x2="484" y2="158" stroke="#DCE8EF" stroke-opacity=".16" stroke-width="1" stroke-dasharray="3 3"/>
          <line x1="284" y1="190" x2="484" y2="190" stroke="#DCE8EF" stroke-opacity=".16" stroke-width="1" stroke-dasharray="3 3"/>
          <!-- Area under curve -->
          <path class="hseo-area" d="M284 208 C316 202, 336 184, 362 174 C388 164, 412 146, 438 130 C456 119, 470 112, 484 106 L484 214 L284 214 Z" fill="url(#heroCurveFill)"/>
          <!-- Animated growth spline -->
          <path class="hseo-curve" d="M284 208 C316 202, 336 184, 362 174 C388 164, 412 146, 438 130 C456 119, 470 112, 484 106" stroke="#53D6B0" stroke-width="3" stroke-linecap="round"/>
          <!-- Secondary attribution dashed spline (Amber) -->
          <path class="hseo-curve-sec" d="M284 212 C320 208, 352 198, 384 188 C416 178, 450 162, 484 148" stroke="#D99B50" stroke-width="1.8" stroke-dasharray="4 4" stroke-linecap="round"/>
          <!-- Glowing peak node -->
          <circle class="hseo-peak-glow" cx="484" cy="106" r="9" fill="#53D6B0" fill-opacity=".28"/>
          <circle cx="484" cy="106" r="4.5" fill="#53D6B0" stroke="#142B3A" stroke-width="1.8"/>

          <!-- Bottom Right: Channel Mix Animated Bars -->
          <rect x="268" y="244" width="232" height="78" rx="10" fill="#0F212D" stroke="#DCE8EF" stroke-opacity=".16" stroke-width="1"/>
          <text x="284" y="263" font-family="Inter, sans-serif" font-size="8.5" font-weight="700" fill="#DCE8EF" letter-spacing=".06em">CHANNEL ATTRIBUTION</text>
          <g class="hseo-bars">
            <text x="284" y="281" font-family="Inter, sans-serif" font-size="8" font-weight="600" fill="#FFFFFF">SEO</text>
            <rect x="318" y="274" width="142" height="7" rx="3.5" fill="#DCE8EF" fill-opacity=".16"/>
            <rect class="hseo-bar hseo-bar-1" x="318" y="274" width="124" height="7" rx="3.5" fill="#53D6B0"/>

            <text x="284" y="296" font-family="Inter, sans-serif" font-size="8" font-weight="600" fill="#FFFFFF">AEO</text>
            <rect x="318" y="289" width="142" height="7" rx="3.5" fill="#DCE8EF" fill-opacity=".16"/>
            <rect class="hseo-bar hseo-bar-2" x="318" y="289" width="102" height="7" rx="3.5" fill="#024950"/>

            <text x="284" y="311" font-family="Inter, sans-serif" font-size="8" font-weight="600" fill="#FFFFFF">ADS</text>
            <rect x="318" y="304" width="142" height="7" rx="3.5" fill="#DCE8EF" fill-opacity=".16"/>
            <rect class="hseo-bar hseo-bar-3" x="318" y="304" width="90" height="7" rx="3.5" fill="#D99B50"/>
          </g>
        </svg>

        <div class="hero-kpi-card">
          <span class="hero-kpi-ico" aria-hidden="true">
            <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor">
              <rect class="hseo-mini-bar hseo-mb-1" x="3" y="13" width="4" height="8" rx="1" opacity=".45"/>
              <rect class="hseo-mini-bar hseo-mb-2" x="10" y="9" width="4" height="12" rx="1" opacity=".72"/>
              <rect class="hseo-mini-bar hseo-mb-3" x="17" y="4" width="4" height="17" rx="1"/>
            </svg>
          </span>
          <div>
            <strong>+230%</strong>
            <span>Organic Traffic in 90 Days</span>
          </div>
        </div>

        <div class="hero-kpi-sub">
          <span class="hero-kpi-dot" aria-hidden="true"></span>
          <span><strong>76%</strong> Page-1 Rankings · <strong>4.2x</strong> Paid ROAS</span>
        </div>
        <p class="hero-viz-note">Illustrative growth model · verified outcomes in case studies below</p>
      </div>
    </div>
  </div>
</section>

<section class="cap-strip" aria-label="Core capabilities">
  <div class="wrap cap-strip-grid">
    <p class="cap-strip-lead">Core disciplines</p>
    <div class="cap-items">
      <a class="cap-item" href="/services#seo">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5" stroke-linecap="round"/></svg>
        <span>SEO</span>
      </a>
      <a class="cap-item" href="/services#aeo">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M4 6h16v10H8l-4 4V6z" stroke-linejoin="round"/><path d="M9 10h6M9 13h4" stroke-linecap="round"/></svg>
        <span>AEO</span>
      </a>
      <a class="cap-item" href="/services#geo">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3.5 12h17M12 3c2.8 3.1 2.8 14.9 0 18M12 3c-2.8 3.1-2.8 14.9 0 18"/></svg>
        <span>GEO</span>
      </a>
      <a class="cap-item" href="/services#technical">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M4 19h16M6 15v-4M12 15V7M18 15v-6" stroke-linecap="round"/></svg>
        <span>Technical SEO</span>
      </a>
      <a class="cap-item" href="/services#meta">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M4 14h3l8 4V6L7 10H4v4zM18 9.5a4 4 0 010 5" stroke-linejoin="round" stroke-linecap="round"/></svg>
        <span>Meta Ads</span>
      </a>
    </div>
  </div>
</section>

<section class="section-band expertise-band" aria-labelledby="expertise-heading">
  <div class="wrap expertise-grid">
    <div class="expertise-intro">
      <p class="eyebrow">Our Expertise</p>
      <h2 id="expertise-heading">A dedicated growth consultancy.</h2>
      <p>Combining technical engineering, search strategy and performance marketing to deliver measurable, compounding results across Google and AI search.</p>
      <a class="btn btn-primary" href="/services">Explore Services <span aria-hidden="true">→</span></a>
    </div>

    <div class="expertise-cards">
      <article class="expertise-card">
        <div class="expertise-card-head">
          <div>
            <h3>SEO &amp; Beyond</h3>
            <p>From Technical SEO and Local Maps to AEO and GEO, we help brands get discovered and cited across every search surface.</p>
          </div>
          <a class="expertise-arrow" href="/services#seo-ai" aria-label="Explore SEO, AEO and GEO services">↗</a>
        </div>
        <div class="expertise-chart" aria-hidden="true">
          <svg viewBox="0 0 320 116" fill="none">
            <defs>
              <linearGradient id="expArea" x1="0" y1="0" x2="0" y2="116" gradientUnits="userSpaceOnUse">
                <stop offset="0%" style="stop-color:var(--mint);stop-opacity:.35"/>
                <stop offset="100%" style="stop-color:var(--mint);stop-opacity:0"/>
              </linearGradient>
            </defs>
            <path d="M10 24h300M10 54h300M10 84h300" stroke="currentColor" stroke-opacity=".14" stroke-dasharray="3 3"/>
            <path d="M16 96L62 84L108 86L154 68L200 72L248 44L304 18V108H16z" fill="url(#expArea)"/>
            <polyline class="exp-spark" points="16,96 62,84 108,86 154,68 200,72 248,44 304,18" style="stroke:var(--deep-teal)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="62" cy="84" r="3.5" style="fill:var(--mint)"/>
            <circle cx="154" cy="68" r="3.5" style="fill:var(--amber)"/>
            <circle cx="248" cy="44" r="3.5" style="fill:var(--mint)"/>
            <circle cx="304" cy="18" r="4.5" style="fill:var(--mint);stroke:var(--ink-navy)" stroke-width="2"/>
          </svg>
        </div>
      </article>

      <article class="expertise-card">
        <div class="expertise-card-head">
          <div>
            <h3>Paid Performance</h3>
            <p>Targeted campaigns on Meta and Google Ads backed by Conversions API deduplication to scale qualified leads and ROAS.</p>
          </div>
          <a class="expertise-arrow" href="/services#paid-social" aria-label="Explore Paid Performance services">↗</a>
        </div>
        <div class="expertise-chart" aria-hidden="true">
          <div class="exp-bars">
            <i style="--h:24%"></i>
            <i style="--h:32%"></i>
            <i style="--h:30%"></i>
            <i style="--h:42%"></i>
            <i style="--h:48%"></i>
            <i style="--h:45%"></i>
            <i style="--h:58%"></i>
            <i style="--h:66%"></i>
            <i style="--h:74%"></i>
            <i style="--h:82%"></i>
            <i style="--h:92%"></i>
            <i style="--h:100%"></i>
          </div>
        </div>
      </article>
    </div>
  </div>
</section>

<section class="section-band" aria-labelledby="selected-work-heading">
  <div class="wrap">
    <div class="section-head-row cs-home-head">
      <div>
        <p class="eyebrow">Selected Case Studies</p>
        <h2 id="selected-work-heading" class="section-title-serif">Measurable results backed by analytics.</h2>
      </div>
      <div class="cs-home-actions">
        <?php if ($showcaseCs): ?>
          <div class="cs-home-tabs" role="group" aria-label="Filter case studies by specialist">
            <button type="button" class="pill" data-cs-filter="all" aria-pressed="true">Featured</button>
            <button type="button" class="pill" data-cs-filter="ahsan" aria-pressed="false"><?= h($ahsan['name']) ?></button>
            <button type="button" class="pill" data-cs-filter="siam" aria-pressed="false"><?= h($siam['name']) ?></button>
          </div>
        <?php endif; ?>
        <a class="text-link" href="/case-studies/">View all case studies (<?= count($allCs) ?>) →</a>
      </div>
    </div>

    <?php if ($showcaseCs):
      $heroCs = null;
      foreach ($showcaseCs as $c) {
          if (!empty($c['is_featured'])) { $heroCs = $c; break; }
      }
      if (!$heroCs) $heroCs = $showcaseCs[0];
      $heroMetrics = cs_metrics($heroCs);
      $heroMetric = null;
      foreach ($heroMetrics as $hm) { if ($hm['show_on_card']) { $heroMetric = $hm; break; } }
      if (!$heroMetric && $heroMetrics) $heroMetric = $heroMetrics[0];
      $heroLeadKey = ($heroCs['lead_specialist'] ?? 'ahsan') === 'siam' ? 'siam' : 'ahsan';
      $heroLead = author($heroLeadKey);
      $heroImg = $heroCs['hero_image'] ?: ($heroCs['card_image'] ?? '');
      $heroAlt = $heroCs['hero_image_alt'] ?: ($heroCs['card_image_alt'] ?: $heroCs['title']);
      $supportingCs = array_values(array_filter($showcaseCs, function ($c) use ($heroCs) { return (int)$c['id'] !== (int)$heroCs['id']; }));
    ?>
      <article class="cs-home-featured" data-specialist="<?= h($heroLeadKey) ?>" data-default="1">
        <div class="cs-home-featured-copy">
          <div class="cs-featured-badges">
            <span class="pill cs-badge-feat">Featured Case Study</span>
            <span class="pill"><?= h($heroCs['category_name'] ?? 'SEO') ?></span>
            <a class="cs-showcase-owner" href="<?= h($heroLead['page']) ?>"><?= h($heroLead['name']) ?></a>
          </div>
          <h3><a href="/case-studies/<?= h($heroCs['slug']) ?>"><?= h($heroCs['title']) ?></a></h3>
          <?php if (!empty($heroCs['summary'])): ?>
            <p class="cs-home-featured-desc"><?= h($heroCs['summary']) ?></p>
          <?php endif; ?>
          <div class="cs-home-featured-meta">
            <?php if ($heroMetric): ?>
              <div class="cs-home-featured-stat">
                <strong><?= h($heroMetric['value']) ?></strong>
                <span><?= h($heroMetric['label']) ?><?= !empty($heroMetric['period']) ? ' · ' . h($heroMetric['period']) : '' ?></span>
              </div>
            <?php endif; ?>
            <?php if (!empty($heroCs['duration'])): ?>
              <span class="cs-home-featured-period"><?= h($heroCs['duration']) ?></span>
            <?php endif; ?>
          </div>
          <a class="btn btn-primary" href="/case-studies/<?= h($heroCs['slug']) ?>">Read Full Case Study <span aria-hidden="true">→</span></a>
        </div>
        <div class="cs-home-featured-media">
          <?php if ($heroImg): ?>
            <?= img($heroImg, $heroAlt, 'loading="lazy"') ?>
          <?php else: ?>
            <?= $renderCaseVisual($heroCs) ?>
          <?php endif; ?>
        </div>
      </article>

      <div class="cs-home-grid" id="home-cs-grid">
        <?php foreach ($supportingCs as $cs):
          $metrics = cs_metrics($cs);
          $cardMetric = null;
          foreach ($metrics as $m) {
              if ($m['show_on_card']) { $cardMetric = $m; break; }
          }
          if (!$cardMetric && $metrics) $cardMetric = $metrics[0];
          $leadKey = ($cs['lead_specialist'] ?? 'ahsan') === 'siam' ? 'siam' : 'ahsan';
          $lead = author($leadKey);
          $catName = $cs['category_name'] ?? 'Case Study';
          $isDefault = isset($defaultIds[(int)$cs['id']]);
        ?>
          <article class="cs-showcase-card cs-showcase-card--<?= h($leadKey) ?>" data-specialist="<?= h($leadKey) ?>" data-default="<?= $isDefault ? '1' : '0' ?>"<?= $isDefault ? '' : ' hidden' ?>>
            <div class="cs-showcase-top">
              <span class="pill cs-showcase-cat"><?= h($catName) ?></span>
              <a class="cs-showcase-owner" href="<?= h($lead['page']) ?>" title="Led by <?= h($lead['name']) ?>"><?= h($lead['name']) ?></a>
            </div>
            <h3><a href="/case-studies/<?= h($cs['slug']) ?>"><?= h($cs['title']) ?></a></h3>
            <?php if (!empty($cs['summary'])): ?>
              <p class="cs-showcase-summary"><?= h($cs['summary']) ?></p>
            <?php endif; ?>
            <?= $renderCaseVisual($cs) ?>
            <div class="cs-showcase-foot">
              <?php if ($cardMetric): ?>
                <div class="cs-showcase-stat">
                  <strong><?= h($cardMetric['value']) ?></strong>
                  <span><?= h($cardMetric['label']) ?><?= !empty($cardMetric['period']) ? ' · ' . h($cardMetric['period']) : '' ?></span>
                </div>
              <?php endif; ?>
              <span class="cs-showcase-cta">View Case Study <span aria-hidden="true">→</span></span>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-panel">
        <h3>Selected case studies are on the way.</h3>
        <p>Verified client engagements and outcomes will appear here once published in the Case Study CMS.</p>
        <a class="btn btn-secondary" href="/blog/">Explore the Blog →</a>
      </div>
    <?php endif; ?>
  </div>
</section>

<?php $promoReels = []; foreach (active_videos() as $v) $promoReels[] = [$v['youtube_id'], $v['tag'], $v['title']]; if ($promoReels): ?>
<section class="section-band reels-band" id="reels" aria-labelledby="reels-heading">
  <div class="wrap">
    <div class="section-head-split">
      <div>
        <p class="eyebrow">Growth Reels</p>
        <h2 id="reels-heading">Strategy &amp; execution in under 60 seconds.</h2>
      </div>
      <p class="section-head-note">Quick breakdowns on search visibility, AI answers, and campaign performance. Click any reel to open the player.</p>
    </div>

    <div class="reels-grid">
      <?php foreach ($promoReels as $idx => [$ytId, $reelTag, $reelTitle]): ?>
        <article class="reel-card" data-yt-id="<?= h($ytId) ?>">
          <div class="reel-stage">
            <img class="reel-thumb" src="https://i.ytimg.com/vi/<?= h($ytId) ?>/hq720.jpg" data-yt-id="<?= h($ytId) ?>" alt="<?= h($reelTitle) ?>" loading="lazy" decoding="async">
            <div class="reel-scrim" aria-hidden="true"></div>
            <span class="reel-pill"><?= h($reelTag) ?></span>
            <span class="reel-dur">Short</span>
            <button type="button" class="reel-trigger" aria-label="Open <?= h($reelTitle) ?> video player" data-reel-title="<?= h($reelTitle) ?>" data-reel-tag="<?= h($reelTag) ?>">
              <span class="reel-play-btn" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M8 5.5v13l11-6.5z"/></svg>
              </span>
              <span class="reel-hover-hint">Watch reel</span>
            </button>
          </div>
          <div class="reel-meta">
            <span class="reel-num">0<?= $idx + 1 ?></span>
            <h3><?= h($reelTitle) ?></h3>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="reel-modal" id="reel-modal" role="dialog" aria-modal="true" aria-labelledby="reel-modal-title" hidden>
    <div class="reel-modal-backdrop" data-reel-close></div>
    <div class="reel-modal-dialog">
      <div class="reel-modal-head">
        <div>
          <span class="reel-modal-tag" id="reel-modal-tag"></span>
          <h3 id="reel-modal-title"></h3>
        </div>
        <button type="button" class="reel-modal-close" id="reel-modal-close" aria-label="Close video player">&times;</button>
      </div>
      <div class="reel-modal-frame" id="reel-modal-frame"></div>
    </div>
  </div>
</section>
<?php endif; ?>

<script>
(function () {
  var cards = document.querySelectorAll('.reel-card[data-yt-id]');
  if (!cards.length) return;

  cards.forEach(function (card) {
    var img = card.querySelector('.reel-thumb');
    if (!img) return;
    var id = img.getAttribute('data-yt-id');
    img.addEventListener('load', function () {
      if (img.naturalWidth <= 120 && img.src.indexOf('hq720.jpg') !== -1) {
        img.src = 'https://i.ytimg.com/vi/' + id + '/hqdefault.jpg';
      }
    });
    img.addEventListener('error', function () {
      if (img.src.indexOf('hqdefault.jpg') === -1) {
        img.src = 'https://i.ytimg.com/vi/' + id + '/hqdefault.jpg';
      }
    });
  });

  var modal = document.getElementById('reel-modal');
  var frameWrap = document.getElementById('reel-modal-frame');
  var modalTitle = document.getElementById('reel-modal-title');
  var modalTag = document.getElementById('reel-modal-tag');
  var closeBtn = document.getElementById('reel-modal-close');
  var lastTrigger = null;

  function closeModal() {
    if (!modal) return;
    modal.hidden = true;
    document.body.style.overflow = '';
    if (frameWrap) frameWrap.textContent = '';
    if (lastTrigger && typeof lastTrigger.focus === 'function') lastTrigger.focus();
  }

  function openModal(id, title, tag, triggerEl) {
    if (!modal || !frameWrap) return;
    lastTrigger = triggerEl || null;
    if (modalTitle) modalTitle.textContent = title || 'Growth Reel';
    if (modalTag) modalTag.textContent = tag || 'Averpeak';
    var iframe = document.createElement('iframe');
    iframe.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(id) + '?autoplay=1&mute=0&playsinline=1&rel=0&modestbranding=1&cc_load_policy=1';
    iframe.title = title || 'Averpeak reel';
    iframe.setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share');
    iframe.setAttribute('allowfullscreen', '');
    frameWrap.textContent = '';
    frameWrap.appendChild(iframe);
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
    if (closeBtn) closeBtn.focus();
  }

  cards.forEach(function (card) {
    var trigger = card.querySelector('.reel-trigger');
    if (!trigger) return;
    trigger.addEventListener('click', function () {
      openModal(
        card.getAttribute('data-yt-id'),
        trigger.getAttribute('data-reel-title') || '',
        trigger.getAttribute('data-reel-tag') || '',
        trigger
      );
    });
  });

  if (modal) {
    modal.addEventListener('click', function (e) {
      if (e.target && e.target.hasAttribute('data-reel-close')) closeModal();
    });
  }
  if (closeBtn) closeBtn.addEventListener('click', closeModal);
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && modal && !modal.hidden) closeModal();
  });
})();
</script>

<section class="section-band process-cta-band process-dark-band" aria-labelledby="process-heading">
  <div class="wrap process-cta-grid">
    <div class="process-panel">
      <p class="eyebrow">Our Process</p>
      <h2 id="process-heading">A strategic process for sustainable growth.</h2>
      <div class="process-track">
        <?php foreach ([
          ['01', 'Discover', 'Audit crawl health, analytics, search intent, and competitor gaps.'],
          ['02', 'Strategize', 'Build a prioritized growth roadmap across SEO, AEO, GEO, and Paid Ads.'],
          ['03', 'Execute', 'Ship technical fixes, structured schema, content, and full-funnel ads cleanly.'],
          ['04', 'Grow', 'Measure leads and revenue in GSC & GA4, then double down on winners.'],
        ] as [$num, $title, $copy]): ?>
          <article class="process-step">
            <span class="process-step-num"><?= h($num) ?></span>
            <h3><?= h($title) ?></h3>
            <p><?= h($copy) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </div>

    <aside class="process-cta-card" aria-label="Project enquiry call to action">
      <span class="process-cta-ico" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="currentColor">
          <rect x="3" y="13" width="4" height="8" rx="1" opacity=".5"/>
          <rect x="10" y="9" width="4" height="12" rx="1" opacity=".75"/>
          <rect x="17" y="4" width="4" height="17" rx="1"/>
        </svg>
      </span>
      <h3>Let&rsquo;s grow together</h3>
      <p>Start a project or request a focused audit across your website and campaigns.</p>
      <a class="btn process-cta-btn" href="#contact">Get in Touch <span aria-hidden="true">→</span></a>
    </aside>
  </div>
</section>

<section class="section-band about-agency-band" id="about" aria-labelledby="about-heading">
  <div class="wrap about-agency-grid">
    <div class="about-agency-copy">
      <p class="eyebrow">About Averpeak</p>
      <h2 id="about-heading">An independent consultancy led by search specialists.</h2>
      <p>Averpeak pairs Computer Science technical discipline with practical search and performance marketing. Partnering with businesses across Bangladesh, the UK, Australia, and North America, every recommendation is backed by primary data from Google Search Console, GA4, Google Business Profile, and Meta Ads Manager.</p>
      <div class="about-agency-actions">
        <a class="btn btn-secondary" href="/about">About Averpeak →</a>
        <a class="text-link" href="/editorial-policy">Editorial Policy</a>
      </div>
    </div>

    <div class="about-team-grid">
      <?php foreach ([
        [$ahsan, 'AJ', 'ahsan', count($ahsanCs), 'Co-Lead · Technical SEO, AEO, GEO & Meta Ads'],
        [$siam, 'SS', 'siam', count($siamCs), 'Co-Lead · AI SEO, AEO, GEO & Local Search'],
      ] as [$sp, $init, $spKey, $spCount, $roleLabel]): ?>
        <article class="person-card about-team-card">
          <?php if ($sp['photo']): ?>
            <img class="person-avatar" src="<?= h($sp['photo']) ?>" alt="<?= h($sp['name']) ?>" loading="lazy">
          <?php else: ?>
            <div class="person-avatar" aria-hidden="true"><?= h($init) ?></div>
          <?php endif; ?>
          <div class="about-team-info">
            <h3><?= h($sp['name']) ?></h3>
            <p class="expertise"><?= h($roleLabel) ?></p>
            <?php if (!empty($sp['bio'])): ?>
              <p class="about-team-bio"><?= h($sp['bio']) ?></p>
            <?php endif; ?>
            <div class="person-links">
              <a href="<?= h($sp['page']) ?>">Profile</a>
              <a href="/case-studies/?specialist=<?= h($spKey) ?>">Case Studies (<?= $spCount ?>)</a>
              <?php if ($sp['url']): ?>
                <a href="<?= h($sp['url']) ?>" target="_blank" rel="noopener">Portfolio ↗</a>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section-band home-insights-band" aria-labelledby="blog-invite-heading">
  <div class="wrap">
    <div class="blog-invite blog-invite--compact">
      <h2 id="blog-invite-heading">Insights beyond case studies.</h2>
      <p>Field notes on Technical SEO, Google AI Overviews, GEO citations, Meta Conversions API, and website security.</p>
      <a class="btn btn-primary" href="/blog/">Read the Blog <span aria-hidden="true">→</span></a>
    </div>

    <?php if ($latestPosts): ?>
      <div class="home-insights-grid">
        <?php foreach ($latestPosts as $post):
          $pAuthor = author($post['author'] ?? 'ahsan');
          $pDate = !empty($post['published_at']) ? date('M j, Y', strtotime($post['published_at'])) : '';
        ?>
          <article class="home-insight-card">
            <?php if (!empty($post['image'])): ?>
              <figure class="home-insight-media">
                <?= img($post['image'], (string)($post['image_alt'] ?? $post['title']), 'loading="lazy"') ?>
              </figure>
            <?php endif; ?>
            <div class="home-insight-meta">
              <?php if (!empty($post['category'])): ?>
                <span class="pill"><?= h($post['category']) ?></span>
              <?php endif; ?>
              <span><?= minutes($post['body']) ?> min read</span>
            </div>
            <h3><a href="/blog/<?= h($post['slug']) ?>"><?= h($post['title']) ?></a></h3>
            <p><?= h($post['excerpt']) ?></p>
            <div class="home-insight-foot">
              <span><?= h($pAuthor['name']) ?><?= $pDate ? ' · ' . h($pDate) : '' ?></span>
              <span class="cs-showcase-cta">Read article <span aria-hidden="true">→</span></span>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<?= render_enquiry_section($contactState, '/#contact', [
    'eyebrow' => 'Project Enquiry',
    'heading_id' => 'home-contact-heading',
    'lead' => 'Share your website URL, search or paid acquisition goals, and timeline. We review your setup personally and reply with clear next steps.',
]) ?>

<?php page_end(true); ?>
