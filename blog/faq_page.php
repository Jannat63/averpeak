<?php
/**
 * Structured Complete FAQ Library template for /faq.
 * Matches the 7-category Averpeak Complete FAQ Library with live search,
 * category filtering, synchronized FAQPage JSON-LD, and the "Let's Talk" CTA band.
 */

function faq_library_groups(): array {
    return [
        [
            'id' => 'about',
            'label' => 'About Averpeak',
            'short' => 'About Averpeak',
            'ico' => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 16v-4M12 8h.01" stroke-linecap="round"/></svg>',
            'items' => [
                [
                    'What is Averpeak?',
                    'Averpeak is a digital growth consultancy focused on improving how businesses are discovered, understood and chosen online. Its work brings together search optimization, AI-search visibility, local search and paid social acquisition.',
                ],
                [
                    'What services does Averpeak provide?',
                    'Averpeak works across Search Engine Optimization (SEO), Answer Engine Optimization (AEO), Generative Engine Optimization (GEO), Technical SEO, Local SEO, content strategy and Meta Ads campaign management. The service mix is shaped around each business\'s goals and current digital presence.',
                ],
                [
                    'Who does Averpeak work with?',
                    'Averpeak can support businesses that want to improve online visibility, attract relevant audiences or strengthen digital customer acquisition. The approach is adapted to the client\'s industry, target market, competition and available resources.',
                ],
                [
                    'Does Averpeak work with businesses outside Bangladesh?',
                    'Averpeak can work remotely with businesses in Bangladesh and international markets. Project scope and communication are aligned with the client\'s location, audience and business requirements.',
                ],
                [
                    'What makes Averpeak\'s approach different?',
                    'Averpeak connects technical foundations, useful content, search visibility and paid acquisition rather than treating each channel as an isolated activity. Recommendations are based on the website, audience, competition and measurable project objectives.',
                ],
            ],
        ],
        [
            'id' => 'seo',
            'label' => 'Search Engine Optimization (SEO)',
            'short' => 'SEO',
            'ico' => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5" stroke-linecap="round"/></svg>',
            'items' => [
                [
                    'What is SEO and how can it help my business?',
                    'SEO is the process of improving a website\'s visibility in unpaid search results. It can help potential customers discover relevant products, services and information when they search online. Effective SEO combines technical health, useful content, search intent and website authority.',
                ],
                [
                    'What is included in an SEO service?',
                    'Depending on the project, SEO may include website audits, keyword and search-intent research, technical fixes, on-page optimization, content planning, internal linking, structured data recommendations, performance monitoring and reporting.',
                ],
                [
                    'What is Technical SEO?',
                    'Technical SEO focuses on the elements that help search engines access, crawl, understand and index a website. This can include site architecture, crawl errors, indexing directives, canonical tags, redirects, page speed, Core Web Vitals, mobile usability and structured data.',
                ],
                [
                    'What is Local SEO?',
                    'Local SEO improves a business\'s visibility for searches with local intent, including Google Maps results. It can involve Google Business Profile optimization, location pages, business information consistency, local content, review strategy and local authority signals.',
                ],
                [
                    'How long does SEO take to show results?',
                    'There is no universal timeline. Results depend on competition, website condition, content quality, authority, implementation speed and the resources invested. Some technical improvements can be reflected earlier, while sustainable organic growth generally requires ongoing work over several months.',
                ],
                [
                    'Can SEO guarantee the number one position on Google?',
                    'No. Search rankings are determined by systems outside any consultant\'s control and change over time. A responsible SEO process focuses on improving technical quality, relevance, usability and measurable search performance without guaranteeing a specific ranking.',
                ],
            ],
        ],
        [
            'id' => 'aeo',
            'label' => 'Answer Engine Optimization (AEO)',
            'short' => 'AEO',
            'ico' => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 6h16v10H8l-4 4V6z" stroke-linejoin="round"/><path d="M9 10h6M9 13h4" stroke-linecap="round"/></svg>',
            'items' => [
                [
                    'What is Answer Engine Optimization (AEO)?',
                    'AEO is the practice of making a website\'s information clear, useful and well-structured so answer-focused search experiences can identify relevant responses to users\' questions. It includes question-led content, concise explanations, clear headings and supporting evidence.',
                ],
                [
                    'How is AEO different from SEO?',
                    'SEO broadly improves visibility in search engines, while AEO places additional emphasis on answering specific questions clearly and making information easy to interpret in answer-led experiences. AEO supports a wider search strategy; it does not replace SEO.',
                ],
                [
                    'How can AEO help my business?',
                    'AEO can help a business communicate its expertise and services in formats that respond directly to customer questions. It can strengthen the usefulness and clarity of website content across search experiences, although visibility in any particular answer feature is not guaranteed.',
                ],
                [
                    'What content should a business create for AEO?',
                    'Useful formats include service explanations, FAQs, comparison guides, process descriptions, expert insights, troubleshooting articles and clear answers to common customer questions. Content should be accurate, genuinely helpful and supported by relevant experience or evidence.',
                ],
            ],
        ],
        [
            'id' => 'geo',
            'label' => 'Generative Engine Optimization (GEO)',
            'short' => 'GEO',
            'ico' => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3.5 12h17M12 3c2.8 3.1 2.8 14.9 0 18M12 3c-2.8 3.1-2.8 14.9 0 18"/></svg>',
            'items' => [
                [
                    'What is Generative Engine Optimization (GEO)?',
                    'GEO focuses on improving how a business, its expertise and its information may be understood and represented in AI-generated discovery and answer experiences. It includes clear entity information, credible supporting sources, useful content and a technically accessible website.',
                ],
                [
                    'How can my brand become more visible in AI search tools?',
                    'Build a clear and consistent digital presence. Publish accurate information about your business and services, demonstrate real expertise, maintain accessible website content, strengthen credible references and keep important business details consistent. No strategy can guarantee that an AI platform will mention or cite a brand.',
                ],
                [
                    'Is GEO the same as AEO?',
                    'They overlap but are not identical. AEO focuses on providing clear answers to specific questions, while GEO focuses more broadly on how a brand and its information are interpreted and surfaced in generative AI experiences. Both benefit from useful content, clear entities and trustworthy information.',
                ],
                [
                    'Does GEO mean my business will appear in ChatGPT or Google AI Overviews?',
                    'No. GEO work can improve the clarity, accessibility and credibility of a brand\'s information, but AI-generated results depend on platform-specific systems and change over time. No provider can guarantee inclusion, citations or recommendations.',
                ],
            ],
        ],
        [
            'id' => 'meta-ads',
            'label' => 'Meta Ads & Paid Campaigns',
            'short' => 'Meta Ads',
            'ico' => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 14h3l8 4V6L7 10H4v4zM18 9.5a4 4 0 010 5" stroke-linejoin="round" stroke-linecap="round"/></svg>',
            'items' => [
                [
                    'What are Meta Ads?',
                    'Meta Ads are paid advertising campaigns delivered across Meta platforms and placements, which may include Facebook and Instagram. Businesses can use them to reach selected audiences, promote offers, generate enquiries, drive website visits or support sales.',
                ],
                [
                    'What types of Meta Ads campaigns can Averpeak manage?',
                    'Campaign structure depends on the business objective and available assets. Potential campaign types include awareness, reach, traffic, engagement, lead generation, sales and retargeting. The campaign objective, audience, creative and measurement setup should match the intended outcome.',
                ],
                [
                    'How do you choose the right audience for a Meta campaign?',
                    'Audience planning considers the product or service, customer profile, geographic coverage, campaign objective and available first-party data. Depending on the campaign, targeting may use location, interests, custom audiences, lookalikes or broader audience strategies.',
                ],
                [
                    'What budget should I allocate to Meta Ads?',
                    'The right budget depends on the market, audience size, campaign objective, competition, creative volume and desired results. A practical plan should define a test budget, monitor performance and adjust spending based on reliable data rather than promising a fixed result.',
                ],
                [
                    'How do you measure Meta Ads performance?',
                    'Measurement can include reach, impressions, frequency, link clicks, landing-page views, leads, purchases, cost per result and return on ad spend where reliable conversion tracking is available. The most important metrics depend on the campaign objective.',
                ],
                [
                    'Do Meta Ads guarantee leads or sales?',
                    'No. Paid campaigns can increase exposure and create opportunities to generate enquiries or sales, but results depend on the offer, audience, creative, budget, landing page, follow-up process and market conditions.',
                ],
            ],
        ],
        [
            'id' => 'content-measurement',
            'label' => 'Content, Strategy & Measurement',
            'short' => 'Content & Analytics',
            'ico' => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 19h16M7 15v-4M12 15V7M17 15v-6" stroke-linecap="round"/></svg>',
            'items' => [
                [
                    'Why does content quality matter for digital growth?',
                    'Useful content helps people understand a business, evaluate its services and make informed decisions. It also gives search systems clear information about the topics, products and expertise a website covers. Content should serve real user needs rather than exist only to target keywords.',
                ],
                [
                    'Does Averpeak create content or only optimize websites?',
                    'Content support can include content strategy, topic and keyword research, page structure, service-page recommendations, FAQ planning and optimization guidance. The exact writing and production responsibilities should be confirmed in the project scope.',
                ],
                [
                    'Which tools are used to measure SEO performance?',
                    'Measurement may use Google Search Console, Google Analytics 4, Google Business Profile insights and specialist crawling or SEO tools. Tool selection depends on the website, access available and the questions the project needs to answer.',
                ],
                [
                    'How will I know whether the work is successful?',
                    'Success measures should be agreed at the beginning. Depending on the project, they may include organic visibility, qualified traffic, local discovery, enquiries, conversions, campaign efficiency and improvements to technical health. Reports should explain both progress and limitations.',
                ],
            ],
        ],
        [
            'id' => 'working-together',
            'label' => 'Working With Averpeak',
            'short' => 'Working Together',
            'ico' => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3l1.5 4.5L18 9l-4.5 1.5L12 15l-1.5-4.5L6 9l4.5-1.5L12 3z" stroke-linejoin="round"/></svg>',
            'items' => [
                [
                    'How does the project process work?',
                    'A typical engagement begins with understanding the business and its goals, reviewing the existing digital presence, identifying priorities and agreeing on a scope. Work is then implemented in stages, monitored and refined using relevant performance data.',
                ],
                [
                    'What information should I provide before starting a project?',
                    'Useful starting information includes the website URL, business and service details, target locations, ideal customers, primary goals, current marketing activity and any relevant analytics or advertising access. Access should be shared securely and only when required.',
                ],
                [
                    'Can Averpeak work with my existing marketing or development team?',
                    'Project collaboration can be arranged with in-house marketers, content teams, designers and developers. Responsibilities, communication channels and approval processes should be agreed before implementation.',
                ],
                [
                    'How do I request a consultation or project audit?',
                    'Use the project enquiry form to share your website URL, business goals, target market and the support you are looking for. Averpeak can review the information and discuss suitable next steps.',
                ],
                [
                    'How much do Averpeak\'s services cost?',
                    'Pricing depends on the scope, website size, competition, target market, deliverables and level of ongoing support. Share your requirements to receive a scope and pricing proposal relevant to the project.',
                ],
                [
                    'Can I hire Averpeak for one service instead of a full digital growth strategy?',
                    'Yes. A project can focus on a specific need, such as a technical SEO audit, Local SEO, AEO content planning, GEO visibility or a Meta Ads campaign. Recommendations may also identify related opportunities where they are relevant.',
                ],
            ],
        ],
    ];
}

function faq_library_pairs(): array {
    $pairs = [];
    foreach (faq_library_groups() as $group) {
        foreach ($group['items'] as $qa) {
            $pairs[] = $qa;
        }
    }
    return $pairs;
}

function render_faq_page(array $pageRow): void {
    $groups = faq_library_groups();
    $totalCount = 0;
    foreach ($groups as $g) $totalCount += count($g['items']);
    ?>
<section class="faq-hero">
  <svg class="hero-orbital" viewBox="0 0 600 600" fill="none" aria-hidden="true">
    <circle cx="380" cy="240" r="240" stroke="currentColor" stroke-width="1"/>
    <circle cx="380" cy="240" r="165" stroke="currentColor" stroke-width="1" stroke-dasharray="4 6"/>
  </svg>
  <div class="wrap">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a> / <span aria-current="page">FAQ</span></nav>
    <div class="faq-hero-grid">
      <div class="faq-hero-copy">
        <p class="eyebrow">Help &amp; Support</p>
        <h1>Frequently<br><em>Asked Questions</em></h1>
        <p class="lead"><?= h($pageRow['intro'] ?: 'Find practical answers on SEO, AEO, GEO, Meta Ads, analytics reporting, project scopes, and working with Averpeak.') ?></p>
        <span class="faq-hero-rule" aria-hidden="true"></span>
      </div>

      <div class="faq-hero-art" aria-hidden="true">
        <svg viewBox="0 0 420 260" fill="none">
          <defs>
            <linearGradient id="faqGreenBubble" x1="110" y1="36" x2="290" y2="176" gradientUnits="userSpaceOnUse">
              <stop offset="0%" style="stop-color:var(--deep-teal)"/>
              <stop offset="100%" style="stop-color:var(--ink-navy)"/>
            </linearGradient>
            <linearGradient id="faqLightBubble" x1="250" y1="100" x2="386" y2="215" gradientUnits="userSpaceOnUse">
              <stop offset="0%" style="stop-color:var(--white)"/>
              <stop offset="100%" style="stop-color:var(--soft-blue)"/>
            </linearGradient>
            <filter id="faqShadow" x="-20%" y="-20%" width="140%" height="140%">
              <feDropShadow dx="0" dy="12" stdDeviation="10" flood-color="#142B3A" flood-opacity="0.2"/>
            </filter>
          </defs>
          <circle cx="280" cy="130" r="122" style="fill:var(--soft-blue)" fill-opacity=".7"/>
          <!-- Spark strokes -->
          <g style="stroke:var(--mint)" stroke-width="2.5" stroke-linecap="round">
            <line x1="308" y1="42" x2="322" y2="22"/>
            <line x1="330" y1="58" x2="352" y2="48"/>
            <line x1="338" y1="80" x2="358" y2="80"/>
          </g>
          <!-- Primary Ink Navy / Deep Teal Question Bubble -->
          <g filter="url(#faqShadow)">
            <rect x="116" y="42" width="166" height="118" rx="30" fill="url(#faqGreenBubble)"/>
            <path d="M148 156l-10 30 34-22z" style="fill:var(--ink-navy)"/>
          </g>
          <text x="199" y="124" text-anchor="middle" font-family="Newsreader, Georgia, serif" font-weight="600" font-size="68" fill="#53D6B0">?</text>
          <!-- Secondary White / Soft Blue Reply Bubble -->
          <rect x="242" y="114" width="136" height="92" rx="26" fill="url(#faqLightBubble)" style="stroke:var(--line-strong)" stroke-width="1.5"/>
          <path d="M332 202l16 20-34-16z" style="fill:var(--soft-blue);stroke:var(--line-strong)" stroke-width="1.2"/>
          <line x1="276" y1="150" x2="344" y2="150" style="stroke:var(--deep-teal)" stroke-width="4" stroke-linecap="round"/>
          <line x1="276" y1="170" x2="324" y2="170" style="stroke:var(--amber)" stroke-width="4" stroke-linecap="round"/>
        </svg>
      </div>
    </div>
  </div>
</section>

<section class="wrap faq-hub-wrap">
  <div class="faq-hub-card">
    <div class="faq-controls">
      <div class="faq-search-box">
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M16.5 16.5L21 21" stroke-linecap="round"/></svg>
        <input type="search" id="faq-search-input" placeholder="Search your question..." aria-label="Search questions">
        <span class="faq-count-tag" id="faq-count-tag"><?= (int)$totalCount ?> questions</span>
      </div>

      <div class="faq-tabs" role="group" aria-label="Filter FAQ by topic">
        <button type="button" class="pill" data-faq-cat="all" aria-pressed="true">All (<?= (int)$totalCount ?>)</button>
        <?php foreach ($groups as $g): ?>
          <button type="button" class="pill" data-faq-cat="<?= h($g['id']) ?>" aria-pressed="false"><?= h($g['short']) ?> (<?= count($g['items']) ?>)</button>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="faq-groups" id="faq-groups">
      <?php
      $firstItem = true;
      foreach ($groups as $g): ?>
        <div class="faq-group" data-faq-group="<?= h($g['id']) ?>">
          <h2 class="faq-group-title"><?= h($g['label']) ?></h2>
          <div class="faq-list">
            <?php foreach ($g['items'] as [$q, $a]): ?>
              <details class="faq-row" data-faq-text="<?= h(strtolower($g['label'] . ' ' . $q . ' ' . $a)) ?>"<?= $firstItem ? ' open' : '' ?>>
                <summary>
                  <span class="faq-row-ico"><?= $g['ico'] ?></span>
                  <span class="faq-row-q"><?= h($q) ?></span>
                  <span class="faq-row-chev" aria-hidden="true">
                    <svg viewBox="0 0 16 16" width="16" height="16"><path fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" d="M4 6l4 4 4-4"/></svg>
                  </span>
                </summary>
                <div class="faq-row-a">
                  <p><?= h($a) ?></p>
                </div>
              </details>
            <?php
            $firstItem = false;
            endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="faq-empty" id="faq-empty" hidden>
      <p>No questions matched your search. Try another keyword or browse all topics.</p>
      <button type="button" class="btn btn-secondary" id="faq-reset-btn">Show all questions</button>
    </div>
  </div>
</section>

<section class="wrap faq-cta-wrap">
  <div class="faq-cta-band">
    <div class="faq-cta-copy">
      <p class="eyebrow">Still Have Questions?</p>
      <h2>Let&rsquo;s Talk</h2>
      <p>Our team is here to help. Reach out to us for any questions, website audits, or a tailored growth strategy.</p>
      <div class="faq-cta-actions">
        <a class="btn faq-cta-btn" href="/contact">Contact Us <span aria-hidden="true">↗</span></a>
        <a class="faq-cta-link" href="/services">Explore Services →</a>
      </div>
    </div>

    <div class="faq-cta-visual" aria-hidden="true">
      <svg viewBox="0 0 380 200" fill="none">
        <circle cx="120" cy="140" r="150" fill="#024950" fill-opacity=".35"/>
        <!-- Minimal studio desk surface -->
        <rect x="0" y="156" width="380" height="44" fill="#DCE8EF" fill-opacity=".16"/>
        <!-- Sleek Laptop -->
        <polygon points="48,144 196,144 182,158 34,158" fill="#DCE8EF"/>
        <rect x="78" y="155" width="76" height="3" rx="1.5" fill="#53D6B0"/>
        <!-- Ceramic Mug with Averpeak A -->
        <rect x="238" y="96" width="56" height="62" rx="8" fill="#142B3A" stroke="#53D6B0" stroke-opacity=".45" stroke-width="1.5"/>
        <path d="M294 110c14 0 18 10 18 18s-4 18-18 18" stroke="#024950" stroke-width="6" stroke-linecap="round"/>
        <ellipse cx="266" cy="96" rx="28" ry="6" fill="#024950"/>
        <path d="M259 135l7-14 7 14h-4.2l-2.8-5.5-2.8 5.5z" fill="#F6F4EF"/>
        <circle cx="266" cy="133" r="1.6" fill="#53D6B0"/>
        <!-- Accents -->
        <ellipse cx="326" cy="54" rx="24" ry="12" transform="rotate(-35 326 54)" fill="#53D6B0" fill-opacity=".45"/>
        <ellipse cx="352" cy="72" rx="26" ry="11" transform="rotate(-15 352 72)" fill="#024950" fill-opacity=".75"/>
        <ellipse cx="316" cy="84" rx="20" ry="10" transform="rotate(-55 316 84)" fill="#D99B50" fill-opacity=".5"/>
      </svg>
    </div>
  </div>
</section>

<script>
(function () {
  var inp = document.getElementById('faq-search-input');
  var tabs = document.querySelectorAll('[data-faq-cat]');
  var groups = document.querySelectorAll('[data-faq-group]');
  var rows = document.querySelectorAll('.faq-row');
  var empty = document.getElementById('faq-empty');
  var countEl = document.getElementById('faq-count-tag');
  var resetBtn = document.getElementById('faq-reset-btn');
  var activeCat = 'all';

  function applyFilter() {
    var q = (inp ? inp.value : '').trim().toLowerCase();
    var shownCount = 0;

    groups.forEach(function (grp) {
      var gid = grp.getAttribute('data-faq-group');
      var catMatch = activeCat === 'all' || activeCat === gid;
      var grpRows = grp.querySelectorAll('.faq-row');
      var grpVisible = 0;

      grpRows.forEach(function (row) {
        var text = row.getAttribute('data-faq-text') || '';
        var show = catMatch && (!q || text.indexOf(q) !== -1);
        row.hidden = !show;
        if (show) {
          grpVisible++;
          shownCount++;
          if (q) row.open = true;
        }
      });
      grp.hidden = grpVisible === 0;
    });

    if (empty) empty.hidden = shownCount > 0;
    if (countEl) countEl.textContent = shownCount + (shownCount === 1 ? ' question' : ' questions');
  }

  tabs.forEach(function (btn) {
    btn.addEventListener('click', function () {
      activeCat = btn.getAttribute('data-faq-cat') || 'all';
      tabs.forEach(function (b) { b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'); });
      applyFilter();
    });
  });

  if (inp) inp.addEventListener('input', applyFilter);
  if (resetBtn) {
    resetBtn.addEventListener('click', function () {
      if (inp) inp.value = '';
      activeCat = 'all';
      tabs.forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-faq-cat') === 'all' ? 'true' : 'false'); });
      applyFilter();
    });
  }
})();
</script>
<?php
}
