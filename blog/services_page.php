<?php
/**
 * Structured Services Hub template for /services, matching the design architecture
 * of Ahsan Jannat's services.html adapted for Averpeak (Ahsan Jannat & Siam Samin).
 */
function render_services_page(array $pageRow, ?array $contactState = null): void {
    $svgCheck = '<svg viewBox="0 0 16 16" width="15" height="15" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M3.2 8.4l3.1 3.1L12.8 4.8"/></svg>';
    $svgArrow = '<span aria-hidden="true">→</span>';
    $ahsan = author('ahsan');
    $siam = author('siam');
    ?>
<section class="svc-hero">
  <div class="wrap">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a> / <span aria-current="page">Services</span></nav>
    <p class="eyebrow">Services · SEO, AEO, GEO &amp; Paid Social</p>
    <div class="svc-hero-grid">
      <div>
        <h1>SEO, AEO, GEO &amp; <em>Meta Ads Services</em></h1>
        <p class="svc-hero-lead"><?= h($pageRow['intro'] ?: 'Data-driven SEO, AI search optimization, and paid social — plus technical audits, security-aware SEO, and systems support — built around measurable traffic, enquiries, and revenue.') ?></p>
        <div class="svc-hero-actions">
          <a class="btn btn-primary" href="#contact">Start a Project <span aria-hidden="true">↓</span></a>
          <a class="btn btn-secondary" href="#pricing">View Pricing &amp; Packages</a>
        </div>
        <div class="svc-stat-row">
          <div class="svc-stat-card"><strong>+230%</strong><span>Organic Traffic Growth</span></div>
          <div class="svc-stat-card"><strong>200+</strong><span>Keywords Ranked Top 10</span></div>
          <div class="svc-stat-card"><strong>4.2x</strong><span>Meta Ads ROAS</span></div>
          <div class="svc-stat-card"><strong>8</strong><span>Featured Snippets Won</span></div>
        </div>
      </div>

      <aside class="svc-dash-card" aria-label="Growth discipline overview">
        <div class="svc-dash-head">
          <span>Growth Architecture</span>
          <span class="pill">4 Core Pillars</span>
        </div>
        <div class="svc-dash-row">
          <div class="svc-dash-lbl"><span>Organic Search &amp; Technical SEO</span><b class="up">Compound</b></div>
          <svg viewBox="0 0 200 44" class="svc-dash-spark" preserveAspectRatio="none" aria-hidden="true">
            <polyline points="0,38 30,32 60,34 90,22 120,24 150,10 200,4"/>
          </svg>
        </div>
        <div class="svc-dash-row">
          <div class="svc-dash-lbl"><span>Answer &amp; Generative Engines (AEO · GEO)</span><b class="up">Citations</b></div>
          <div class="svc-dash-bars" aria-hidden="true">
            <i style="height:40%"></i><i style="height:55%"></i><i style="height:48%"></i><i style="height:72%"></i><i style="height:92%"></i>
          </div>
        </div>
        <div class="svc-dash-row">
          <div class="svc-dash-lbl"><span>Paid Social &amp; Attribution (Meta Ads)</span><b class="up up--amber">ROAS</b></div>
          <svg viewBox="0 0 200 44" class="svc-dash-spark svc-dash-spark--amber" preserveAspectRatio="none" aria-hidden="true">
            <polyline points="0,32 30,27 60,30 90,19 120,21 150,9 200,6"/>
          </svg>
        </div>
        <div class="svc-dash-foot">
          <span>Led by <a href="<?= h($ahsan['page']) ?>"><?= h($ahsan['name']) ?></a> &amp; <a href="<?= h($siam['page']) ?>"><?= h($siam['name']) ?></a></span>
          <a class="text-link" href="#proof">Verified Proof ↓</a>
        </div>
      </aside>
    </div>
  </div>
</section>

<section class="section-band" id="choose">
  <div class="wrap">
    <div class="svc-head">
      <p class="eyebrow">Core Pillars</p>
      <h2>Four primary growth disciplines</h2>
      <p class="svc-sub">Start with the core channel you need most. Each pillar connects directly to deliverables, pricing, and verified case studies.</p>
    </div>
    <div class="hub-choose-grid hub-choose-grid--4">
      <div class="hub-choose">
        <span class="hub-choose-ico" aria-hidden="true">01</span>
        <a class="hub-choose-main" href="#seo">SEO — Search Engine Optimization</a>
        <p>Rank higher for commercial keywords and turn organic search into compounding revenue.</p>
        <div class="hub-choose-more"><a href="#seo">Explore SEO →</a></div>
      </div>
      <div class="hub-choose">
        <span class="hub-choose-ico" aria-hidden="true">02</span>
        <a class="hub-choose-main" href="#aeo">AEO — Answer Engine Optimization</a>
        <p>Win featured snippets, People Also Ask boxes, and direct-answer placements.</p>
        <div class="hub-choose-more"><a href="#aeo">Explore AEO →</a></div>
      </div>
      <div class="hub-choose">
        <span class="hub-choose-ico" aria-hidden="true">03</span>
        <a class="hub-choose-main" href="#geo">GEO — Generative Engine Optimization</a>
        <p>Build entity authority and structured citations so AI assistants recommend your brand.</p>
        <div class="hub-choose-more"><a href="#geo">Explore GEO →</a></div>
      </div>
      <div class="hub-choose">
        <span class="hub-choose-ico hub-choose-ico--alt" aria-hidden="true">04</span>
        <a class="hub-choose-main" href="#meta">Meta Ads — Paid Social</a>
        <p>Profitable Facebook &amp; Instagram acquisition with CAPI tracking and creative testing.</p>
        <div class="hub-choose-more"><a href="#meta">Explore Meta Ads →</a></div>
      </div>
    </div>
    <div class="hub-choose-support" aria-label="Supporting specialist services">
      <span class="hub-choose-support-lbl">Supporting Services:</span>
      <a href="#technical">Technical SEO</a>
      <a href="#local">Local SEO</a>
      <a href="#cyber">Security-Aware SEO</a>
      <a href="#it">IT Systems &amp; Support</a>
    </div>
  </div>
</section>

<section class="section-band svc-alt" id="services-detail">
  <div class="wrap">
    <div class="svc-head">
      <p class="eyebrow">All Services</p>
      <h2>Eight services, organised by what you want to achieve</h2>
      <p class="svc-sub">Starting prices are published openly below; final scope is shaped around your site, market, and goals on a discovery call.</p>
    </div>

    <div class="hub-fam" id="fam-found">
      <div class="hub-fam-head">
        <span class="hub-fam-badge">01</span>
        <div><h3>Get found</h3><p>Search &amp; AI visibility</p></div>
      </div>
      <div class="hub-svc-grid">
        <article class="hub-svc" id="seo">
          <div class="hub-svc-top"><span class="pill">Core Search</span><h3><a href="/contact?service=SEO">SEO Service</a></h3></div>
          <p class="hub-outcome">Technical SEO, keyword strategy, content architecture, and local search run as one connected program — not disconnected tasks.</p>
          <ul class="hub-bullets">
            <li><?= $svgCheck ?>Technical audit &amp; implementation fixes</li>
            <li><?= $svgCheck ?>Keyword intent mapping &amp; on-page rewrites</li>
            <li><?= $svgCheck ?>Content strategy &amp; monthly GSC reporting</li>
          </ul>
          <div class="hub-svc-foot"><span class="hub-price">From <strong>$299</strong> · full package</span><a class="text-link" href="/contact?service=SEO">Request scope <?= $svgArrow ?></a></div>
        </article>

        <article class="hub-svc" id="aeo">
          <div class="hub-svc-top"><span class="pill">Answer Engines</span><h3><a href="/contact?service=AEO">AEO Service</a></h3></div>
          <p class="hub-outcome">Win featured snippets, People Also Ask placements, and voice search answers — bridging traditional SEO and AI search.</p>
          <ul class="hub-bullets">
            <li><?= $svgCheck ?>Featured snippets &amp; PAA box targeting</li>
            <li><?= $svgCheck ?>Answer-first content restructuring</li>
            <li><?= $svgCheck ?>FAQPage &amp; HowTo structured data</li>
          </ul>
          <div class="hub-svc-foot"><span class="hub-price">In Growth package · from <strong>$599</strong></span><a class="text-link" href="/contact?service=AEO">Request scope <?= $svgArrow ?></a></div>
        </article>

        <article class="hub-svc" id="geo">
          <div class="hub-svc-top"><span class="pill">AI Search</span><h3><a href="/contact?service=GEO">GEO Service</a></h3></div>
          <p class="hub-outcome">Ensure ChatGPT, Gemini, Perplexity, and Google AI Overviews accurately understand, trust, and cite your brand.</p>
          <ul class="hub-bullets">
            <li><?= $svgCheck ?>LLM visibility &amp; citation gap audit</li>
            <li><?= $svgCheck ?>Entity clarity &amp; <code>llms.txt</code> setup</li>
            <li><?= $svgCheck ?>Citable original proof &amp; authority building</li>
          </ul>
          <div class="hub-svc-foot"><span class="hub-price">In Authority package · from <strong>$999</strong></span><a class="text-link" href="/contact?service=GEO">Request scope <?= $svgArrow ?></a></div>
        </article>

        <article class="hub-svc" id="local">
          <div class="hub-svc-top"><span class="pill">Maps &amp; Local</span><h3><a href="/contact?service=Local+SEO">Local SEO &amp; GBP</a></h3></div>
          <p class="hub-outcome">Show up in the Google Map Pack when nearby customers search for clinics, workshops, showrooms, or local services.</p>
          <ul class="hub-bullets">
            <li><?= $svgCheck ?>Google Business Profile optimization</li>
            <li><?= $svgCheck ?>Citation &amp; NAP consistency cleanup</li>
            <li><?= $svgCheck ?>Review workflow &amp; LocalBusiness schema</li>
          </ul>
          <div class="hub-svc-foot"><span class="hub-price">In SEO packages · from <strong>$299</strong></span><a class="text-link" href="/contact?service=Local+SEO">Request scope <?= $svgArrow ?></a></div>
        </article>
      </div>
    </div>

    <div class="hub-fam" id="fam-leads">
      <div class="hub-fam-head">
        <span class="hub-fam-badge hub-fam-badge--alt">02</span>
        <div><h3>Get leads</h3><p>Paid social on Facebook &amp; Instagram</p></div>
      </div>
      <div class="hub-svc-grid hub-svc-grid--two">
        <article class="hub-svc" id="meta">
          <div class="hub-svc-top"><span class="pill">Paid Social</span><h3><a href="/contact?service=Meta+Ads">Meta Ads Management</a></h3></div>
          <p class="hub-outcome">Facebook &amp; Instagram campaigns structured by funnel stage (Cold, Warm, Hot), tested creatively, and measured against revenue.</p>
          <ul class="hub-bullets">
            <li><?= $svgCheck ?>Meta Pixel &amp; Conversions API deduplication</li>
            <li><?= $svgCheck ?>Custom, Lookalike &amp; retargeting funnels</li>
            <li><?= $svgCheck ?>Creative A/B testing &amp; ROAS reporting</li>
          </ul>
          <div class="hub-svc-foot"><span class="hub-price">From <strong>$299</strong> + ad spend</span><a class="text-link" href="/contact?service=Meta+Ads">Request scope <?= $svgArrow ?></a></div>
        </article>

        <article class="hub-svc">
          <div class="hub-svc-top"><span class="pill">Combined System</span><h3><a href="#together">SEO + Meta Ads Together</a></h3></div>
          <p class="hub-outcome">Paid gives you conversion data in days; SEO compounds over months. Run as one system, each channel sharpens the other.</p>
          <ul class="hub-bullets">
            <li><?= $svgCheck ?>One unified strategy, one attribution view</li>
            <li><?= $svgCheck ?>Winning ad hooks inform SEO landing pages</li>
            <li><?= $svgCheck ?>Organic traffic feeds warm retargeting pools</li>
          </ul>
          <div class="hub-svc-foot"><span class="hub-price">Combined <strong>custom combo</strong></span><a class="text-link" href="#together">How it works <?= $svgArrow ?></a></div>
        </article>
      </div>
    </div>

    <div class="hub-fam" id="fam-fix">
      <div class="hub-fam-head">
        <span class="hub-fam-badge">03</span>
        <div><h3>Fix, protect &amp; run</h3><p>Technical health, security, and systems</p></div>
      </div>
      <div class="hub-svc-grid hub-svc-grid--three">
        <article class="hub-svc" id="technical">
          <div class="hub-svc-top"><span class="pill">Engineering SEO</span><h3><a href="/contact?service=Technical+SEO">Technical SEO</a></h3></div>
          <p class="hub-outcome">Crawl, speed, and indexation bottlenecks found and actually implemented — from redirect chains to Core Web Vitals.</p>
          <ul class="hub-bullets">
            <li><?= $svgCheck ?>Full Screaming Frog crawl &amp; index audit</li>
            <li><?= $svgCheck ?>Core Web Vitals (LCP, INP, CLS) fixes</li>
            <li><?= $svgCheck ?>JSON-LD schema, redirects &amp; canonicals</li>
          </ul>
          <div class="hub-svc-foot"><span class="hub-price">Audit from <strong>$299</strong> one-time</span><a class="text-link" href="/contact?service=Technical+SEO">Request audit <?= $svgArrow ?></a></div>
        </article>

        <article class="hub-svc" id="cyber">
          <div class="hub-svc-top"><span class="pill">Hardening</span><h3><a href="/contact?service=Security-Aware+SEO">Security-Aware SEO</a></h3></div>
          <p class="hub-outcome">Catch the security lapses that silently destroy organic rankings — before malware injections or Safe Browsing warnings hit.</p>
          <ul class="hub-bullets">
            <li><?= $svgCheck ?>SSL/HTTPS, HSTS &amp; CSP header checks</li>
            <li><?= $svgCheck ?>Malware, spam-injection &amp; blacklist scans</li>
            <li><?= $svgCheck ?>CMS hardening &amp; login hygiene</li>
          </ul>
          <div class="hub-svc-foot"><span class="hub-price">Add-on · in <strong>Authority</strong> package</span><a class="text-link" href="/contact?service=Security-Aware+SEO">Request check <?= $svgArrow ?></a></div>
        </article>

        <article class="hub-svc" id="it">
          <div class="hub-svc-top"><span class="pill">Infrastructure</span><h3><a href="/contact?service=IT+Support">IT Support &amp; Systems</a></h3></div>
          <p class="hub-outcome">Reliable network, server, and troubleshooting support from a technical partner who also understands your web stack.</p>
          <ul class="hub-bullets">
            <li><?= $svgCheck ?>Network, DNS &amp; hosting setup</li>
            <li><?= $svgCheck ?>Troubleshooting, backup &amp; recovery</li>
            <li><?= $svgCheck ?>Vendor &amp; deployment coordination</li>
          </ul>
          <div class="hub-svc-foot"><span class="hub-price"><strong>Custom quote</strong> · project or monthly</span><a class="text-link" href="/contact?service=IT+Support">Discuss needs <?= $svgArrow ?></a></div>
        </article>
      </div>
    </div>
  </div>
</section>

<section class="section-band" id="together">
  <div class="wrap">
    <div class="svc-head">
      <p class="eyebrow">Better Together</p>
      <h2>SEO and Meta Ads, working as one system</h2>
      <p class="svc-sub">Paid and organic run on different clocks. Run separately, they duplicate effort. Run together, every dollar of ad data improves organic targeting and organic visitors lower retargeting CPA.</p>
    </div>
    <div class="hub-together">
      <div class="hub-together-card">
        <span class="hub-step-tag">01 · Signal Sharing</span>
        <h3>Ads teach SEO</h3>
        <p>Which offers, hooks, and landing angles convert fastest in paid campaigns become the priority brief for SEO content and commercial pages.</p>
      </div>
      <div class="hub-together-card">
        <span class="hub-step-tag">02 · Lower CPA</span>
        <h3>SEO feeds retargeting</h3>
        <p>High-intent organic visitors become warm Custom Audiences, giving retargeting campaigns qualified traffic without paying twice for cold clicks.</p>
      </div>
      <div class="hub-together-card">
        <span class="hub-step-tag">03 · AI Durability</span>
        <h3>AEO &amp; GEO keep you findable</h3>
        <p>As buyers ask AI assistants instead of clicking ten blue links, structured answers and clear entity signals keep your brand cited in the answer.</p>
      </div>
    </div>
    <div class="svc-center-cta">
      <a class="btn btn-primary" href="/contact?service=SEO+%2B+Meta+Ads+Combo">Ask About the Combined Package ↗</a>
    </div>
  </div>
</section>

<section class="section-band svc-alt" id="proof">
  <div class="wrap">
    <div class="svc-head">
      <p class="eyebrow">Proof</p>
      <h2>Results, service by service</h2>
      <p class="svc-sub">Every figure below links to a documented Averpeak case study showing the baseline, sequence of work, and source data.</p>
    </div>
    <?php
    $svcCases = function_exists('live_case_studies') ? live_case_studies() : [];
    $svcFeat = null;
    foreach ($svcCases as $sc) {
        if (!empty($sc['is_featured'])) { $svcFeat = $sc; break; }
    }
    if (!$svcFeat && $svcCases) $svcFeat = $svcCases[0];
    if ($svcFeat):
        $svcFeatMetrics = function_exists('cs_metrics') ? cs_metrics($svcFeat) : [];
        $svcFeatMetric = $svcFeatMetrics[0] ?? null;
        $svcFeatLeadKey = ($svcFeat['lead_specialist'] ?? 'ahsan') === 'siam' ? 'siam' : 'ahsan';
        $svcFeatLead = author($svcFeatLeadKey);
        $svcFeatImg = $svcFeat['hero_image'] ?: ($svcFeat['card_image'] ?? '');
        $svcFeatAlt = $svcFeat['hero_image_alt'] ?: ($svcFeat['card_image_alt'] ?: $svcFeat['title']);
    ?>
      <article class="svc-featured-cs">
        <div class="svc-featured-cs-copy">
          <div class="cs-featured-badges">
            <span class="pill cs-badge-feat">Featured Case Study</span>
            <span class="pill"><?= h($svcFeat['category_name'] ?? 'SEO') ?></span>
            <a class="cs-showcase-owner" href="<?= h($svcFeatLead['page']) ?>"><?= h($svcFeatLead['name']) ?></a>
          </div>
          <h3><a href="/case-studies/<?= h($svcFeat['slug']) ?>"><?= h($svcFeat['title']) ?></a></h3>
          <?php if ($svcFeatMetric): ?>
            <div class="cs-featured-stat">
              <strong><?= h($svcFeatMetric['value']) ?></strong>
              <span><?= h($svcFeatMetric['label']) ?><?php if (!empty($svcFeat['duration_label'])): ?> · <?= h($svcFeat['duration_label']) ?><?php endif; ?></span>
            </div>
          <?php endif; ?>
          <p><?= h($svcFeat['summary']) ?></p>
          <a class="btn btn-primary" href="/case-studies/<?= h($svcFeat['slug']) ?>">Read Full Case Study →</a>
        </div>
        <?php if ($svcFeatImg): ?>
          <a class="svc-featured-cs-media" href="/case-studies/<?= h($svcFeat['slug']) ?>" aria-label="View <?= h($svcFeat['title']) ?>">
            <img src="<?= h($svcFeatImg) ?>" alt="<?= h($svcFeatAlt) ?>" loading="lazy">
          </a>
        <?php endif; ?>
      </article>
    <?php endif; ?>
    <div class="svc-proof-grid">
      <article class="svc-proof">
        <span class="svc-proof-tag">Technical SEO · <?= h($ahsan['name']) ?></span>
        <strong class="svc-proof-head">+230% organic traffic in 90 days</strong>
        <div class="svc-proof-metrics"><span><b>#42 → #11</b> avg. position</span><span><b>400+ → 0</b> crawl errors</span><span><b>6.2s → 2.1s</b> LCP</span></div>
        <p class="svc-proof-note">A Bangladesh e-commerce site starting near zero organic visibility. Crawl fixes, Core Web Vitals, keyword mapping, and schema.</p>
        <a class="text-link" href="/case-studies/ecommerce-technical-seo">Read the full case study <?= $svgArrow ?></a>
      </article>

      <article class="svc-proof">
        <span class="svc-proof-tag">Meta Ads · <?= h($ahsan['name']) ?></span>
        <strong class="svc-proof-head">1.1x → 4.2x ROAS in 60 days</strong>
        <div class="svc-proof-metrics"><span><b>−38%</b> cost per purchase</span><span><b>+180%</b> paid social revenue</span><span><b>7.8x</b> retargeting ROAS</span></div>
        <p class="svc-proof-note">Fashion e-commerce account rebuilt with a Cold/Warm/Hot funnel, 12 tested creative variants, and Conversions API.</p>
        <a class="text-link" href="/case-studies/meta-ads-roas">Read the full case study <?= $svgArrow ?></a>
      </article>

      <article class="svc-proof">
        <span class="svc-proof-tag">Local SEO · <?= h($ahsan['name']) ?></span>
        <strong class="svc-proof-head">#1 in the Google Map Pack in 60 days</strong>
        <div class="svc-proof-metrics"><span><b>3 → 47</b> reviews</span><span><b>4.8★</b> rating</span><span><b>+320%</b> GBP views</span></div>
        <p class="svc-proof-note">Dhaka local service business taken from no optimized Business Profile to #1 Map Pack and +150% local leads.</p>
        <a class="text-link" href="/case-studies/local-seo-map-pack">Read the full case study <?= $svgArrow ?></a>
      </article>

      <article class="svc-proof">
        <span class="svc-proof-tag">AEO · <?= h($ahsan['name']) ?></span>
        <strong class="svc-proof-head">8 featured snippets in 45 days</strong>
        <div class="svc-proof-metrics"><span><b>30+</b> PAA placements</span><span><b>+120%</b> visibility</span><span><b>+45%</b> CTR</span></div>
        <p class="svc-proof-note">Restructured 20 articles into direct-answer, conversational Q&amp;A formats with FAQPage schema.</p>
        <a class="text-link" href="/case-studies/aeo-featured-snippets">Read the full case study <?= $svgArrow ?></a>
      </article>

      <article class="svc-proof">
        <span class="svc-proof-tag">In-House SEO · <?= h($ahsan['name']) ?></span>
        <strong class="svc-proof-head">76% of 372 tracked keywords on page 1</strong>
        <div class="svc-proof-metrics"><span><b>253K</b> 3-mo GSC clicks</span><span><b>82</b> keywords at #1</span><span><b>46%</b> Top 3</span></div>
        <p class="svc-proof-note">Ongoing in-house SEO &amp; Meta Ads for a Bangladesh furniture e-commerce brand, verified in Google Search Console.</p>
        <a class="text-link" href="/case-studies/furniture-ecommerce-in-house-seo">Read the full case study <?= $svgArrow ?></a>
      </article>

      <article class="svc-proof">
        <span class="svc-proof-tag">Organic SEO · <?= h($siam['name']) ?></span>
        <strong class="svc-proof-head">+220% organic clicks &amp; 200+ enquiries</strong>
        <div class="svc-proof-metrics"><span><b>+220%</b> click growth</span><span><b>30+</b> Top-10 keywords</span><span><b>+180%</b> clinic traffic</span></div>
        <p class="svc-proof-note">Sustained organic and local search programs across migration, education, and aesthetic clinic clients.</p>
        <a class="text-link" href="/case-studies/?specialist=siam">See Siam's case studies <?= $svgArrow ?></a>
      </article>
    </div>

    <div class="svc-center-cta"><a class="text-link" href="/case-studies/">Explore all 10 verified case studies <?= $svgArrow ?></a></div>

    <div class="hub-trust">
      <div><strong>Computer Science foundation</strong><span>Technical crawl, server, and schema fixes implemented directly — not just handed off in a slide deck.</span></div>
      <div><strong>In-house &amp; agency depth</strong><span>Experience across HATIL Complex Ltd, Final Touch, Bangla City PLC, and international client accounts.</span></div>
      <div><strong>Open methodology</strong><span>Published guides, open-source Claude Skills (SEO/GEO/AEO), and clear Search Console attribution.</span></div>
      <div><strong>Honest stage reporting</strong><span>Active engagements like City Clinics (London) &amp; GlobalSkillAssess are documented openly before results land.</span></div>
    </div>
  </div>
</section>

<section class="section-band" id="process">
  <div class="wrap">
    <div class="svc-head svc-head--center">
      <p class="eyebrow">Workflow</p>
      <h2>How we work</h2>
    </div>
    <div class="process-steps">
      <div class="step"><div class="step-num">01</div><h3>Discovery Call</h3><p>We align on business goals, current search/ad health, competitors, and what measurable success looks like.</p></div>
      <div class="step"><div class="step-num">02</div><h3>Audit &amp; Research</h3><p>Full technical crawl, keyword intent gap analysis, AI visibility review, and Pixel/CAPI attribution check.</p></div>
      <div class="step"><div class="step-num">03</div><h3>Strategy &amp; Roadmap</h3><p>A prioritized action plan ordered by effort and impact so quick wins land first while authority compounds.</p></div>
      <div class="step"><div class="step-num">04</div><h3>Execution</h3><p>Technical fixes, schema, answer-first content, GBP optimization, and structured Meta Ads creative testing.</p></div>
      <div class="step"><div class="step-num">05</div><h3>Report &amp; Scale</h3><p>Clear monthly reporting tied to Search Console, GA4, and ROAS/CPA — adjusting priorities as data comes in.</p></div>
    </div>
    <p class="svc-process-note">Security audits and IT systems engagements follow the same transparent cadence — discovery first, then clear scope, execution, and handover.</p>
  </div>
</section>

<section class="section-band svc-alt" id="pricing">
  <div class="wrap">
    <div class="svc-head svc-head--center">
      <p class="eyebrow">Investment</p>
      <h2>Flexible, transparent pricing</h2>
      <p class="svc-sub">Work on a defined project package or month-to-month. All published figures are <strong>starting points, not rigid quotes</strong> — scope and pricing are tailored to your business size, niche, and budget. <a class="text-link" href="/contact">Tell us your goals</a> and we'll shape what fits.</p>
    </div>

    <div class="hub-modes">
      <div class="hub-mode">
        <div class="hub-mode-head"><span class="hub-mode-ico">01</span><div><h3>Project-based</h3><span>One full-package price</span></div></div>
        <p>A defined scope with a clear start and finish. Most SEO, AEO, and GEO packages run 3 or 6 months so you know the total commitment upfront.</p>
        <ul class="hub-bullets">
          <li><?= $svgCheck ?>Clear deliverables and fixed total budget</li>
          <li><?= $svgCheck ?>Focused first phase before scaling</li>
          <li><?= $svgCheck ?>3-month and 6-month structured terms</li>
        </ul>
      </div>
      <div class="hub-mode alt">
        <div class="hub-mode-head"><span class="hub-mode-ico">02</span><div><h3>Monthly retainer</h3><span>Ongoing, billed monthly</span></div></div>
        <p>Continuous optimization with regular reporting and flexibility to shift priorities across SEO, AI search, and Meta Ads as results come in.</p>
        <ul class="hub-bullets">
          <li><?= $svgCheck ?>Steady, compounding organic progress</li>
          <li><?= $svgCheck ?>Room to adapt as markets shift</li>
          <li><?= $svgCheck ?>Long-term growth partnership</li>
        </ul>
      </div>
    </div>
    <p class="hub-modes-note">Whichever model fits, scope and price are agreed clearly in writing before work begins.</p>

    <div class="hub-fit-head"><h3>Which fits you?</h3><p>Common starting points — every scope is adjustable.</p></div>
    <div class="hub-fit">
      <div class="hub-fit-card"><strong>Small business or first-time SEO</strong><span>You want technical and on-page fundamentals done cleanly without overcommitting.</span><em>Start with Starter ($299), or a one-time <a href="#technical">technical audit</a>.</em></div>
      <div class="hub-fit-card"><strong>Growing e-commerce or local brand</strong><span>You're past the basics and want rankings, snippets, and local leads to compound.</span><em>Start with Growth ($599), <a href="#local">Local SEO</a>, or <a href="#together">SEO + Meta Ads</a>.</em></div>
      <div class="hub-fit-card"><strong>Established brand or competitive niche</strong><span>You need full-stack SEO, AI search visibility (GEO), and security depth across a larger site.</span><em>Start with Authority ($999) or a custom scope.</em></div>
      <div class="hub-fit-card"><strong>Agency, international, or custom request</strong><span>You need white-label execution, multi-market strategy, or timezone-aligned reporting.</span><em>Start with a <a href="/contact">short conversation</a> — everything is scoped transparently.</em></div>
    </div>

    <div class="price-tabs" role="tablist" aria-label="Pricing tracks">
      <button type="button" class="pill price-tab" role="tab" id="tabSeo" aria-selected="true" aria-pressed="true" onclick="switchPricing('seo')">SEO / AEO / GEO</button>
      <button type="button" class="pill price-tab" role="tab" id="tabMeta" aria-selected="false" aria-pressed="false" onclick="switchPricing('meta')">Meta Ads</button>
    </div>

    <?php
    $recSeo = function_exists('cfg') ? (cfg('recommended_seo_plan') ?: 'seo-growth') : 'seo-growth';
    $recMeta = function_exists('cfg') ? (cfg('recommended_meta_plan') ?: 'meta-scale') : 'meta-scale';
    ?>
    <div id="priceSeo" class="pricing-grid" role="tabpanel" aria-labelledby="tabSeo">
      <div class="price-card<?= $recSeo === 'seo-starter' ? ' popular' : '' ?>">
        <?php if ($recSeo === 'seo-starter'): ?><div class="price-popular-badge">Recommended</div><?php endif; ?>
        <div class="price-name">Starter</div>
        <div class="price-amount"><span class="price-from">from</span><sup>$</sup>299</div>
        <div class="price-period">full package · typically 3 or 6 months</div>
        <div class="price-for">Small businesses &amp; first-time SEO</div>
        <p class="price-desc">Fixes foundational crawl issues and gets your core commercial pages targeting the right buyer keywords.</p>
        <ul class="price-features">
          <li><?= $svgCheck ?>Technical SEO audit &amp; priority fixes</li>
          <li><?= $svgCheck ?>5 pages optimized / month</li>
          <li><?= $svgCheck ?>Keyword research &amp; intent map</li>
          <li><?= $svgCheck ?>Schema markup basics</li>
          <li><?= $svgCheck ?>Monthly Search Console report</li>
        </ul>
        <a href="/services?service=SEO&amp;plan=Starter#contact" class="btn btn-primary price-cta">Get Started</a>
      </div>

      <div class="price-card<?= $recSeo === 'seo-growth' ? ' popular' : '' ?>">
        <?php if ($recSeo === 'seo-growth'): ?><div class="price-popular-badge">Recommended</div><?php endif; ?>
        <div class="price-name">Growth</div>
        <div class="price-amount"><span class="price-from">from</span><sup>$</sup>599</div>
        <div class="price-period">full package · typically 3 or 6 months</div>
        <div class="price-for">Growing e-commerce &amp; local brands</div>
        <p class="price-desc">Adds Answer Engine Optimization (AEO), featured snippet targeting, full schema, and bi-monthly strategy calls.</p>
        <ul class="price-features">
          <li><?= $svgCheck ?>Everything in Starter</li>
          <li><?= $svgCheck ?>AEO &amp; featured snippet targeting</li>
          <li><?= $svgCheck ?>10 pages optimized / month</li>
          <li><?= $svgCheck ?>Full JSON-LD schema implementation</li>
          <li><?= $svgCheck ?>Competitor gap analysis</li>
          <li><?= $svgCheck ?>2x monthly strategy calls</li>
        </ul>
        <a href="/services?service=SEO&amp;plan=Growth#contact" class="btn btn-primary price-cta">Get Started</a>
      </div>

      <div class="price-card<?= $recSeo === 'seo-authority' ? ' popular' : '' ?>">
        <?php if ($recSeo === 'seo-authority'): ?><div class="price-popular-badge">Recommended</div><?php endif; ?>
        <div class="price-name">Authority</div>
        <div class="price-amount"><span class="price-from">from</span><sup>$</sup>999</div>
        <div class="price-period">full package · typically 3 or 6 months</div>
        <div class="price-for">Established brands &amp; competitive niches</div>
        <p class="price-desc">Full-stack organic search, AI Overviews &amp; ChatGPT/Gemini GEO visibility, and Security-Aware SEO protection.</p>
        <ul class="price-features">
          <li><?= $svgCheck ?>Everything in Growth</li>
          <li><?= $svgCheck ?>GEO / LLM visibility strategy</li>
          <li><?= $svgCheck ?>Full catalog / site-wide optimization</li>
          <li><?= $svgCheck ?>Security-Aware SEO audit included</li>
          <li><?= $svgCheck ?>Weekly progress calls &amp; priority support</li>
        </ul>
        <a href="/services?service=SEO&amp;plan=Authority#contact" class="btn btn-primary price-cta">Get Started</a>
      </div>
    </div>

    <div id="priceMeta" class="pricing-grid" role="tabpanel" aria-labelledby="tabMeta" hidden>
      <div class="price-card<?= $recMeta === 'meta-launch' ? ' popular' : '' ?>">
        <?php if ($recMeta === 'meta-launch'): ?><div class="price-popular-badge">Recommended</div><?php endif; ?>
        <div class="price-name">Launch</div>
        <div class="price-amount"><span class="price-from">from</span><sup>$</sup>299</div>
        <div class="price-period">management fee · ad spend separate</div>
        <div class="price-for">New to paid social, or testing offers</div>
        <p class="price-desc">Clean account &amp; Pixel setup, audience targeting, and initial creative testing to validate what converts.</p>
        <ul class="price-features">
          <li><?= $svgCheck ?>Business Manager &amp; Pixel setup</li>
          <li><?= $svgCheck ?>1 core acquisition campaign</li>
          <li><?= $svgCheck ?>Audience research &amp; targeting</li>
          <li><?= $svgCheck ?>3 ad copy &amp; creative variants</li>
          <li><?= $svgCheck ?>Bi-weekly performance report</li>
        </ul>
        <a href="/services?service=Meta+Ads&amp;plan=Launch#contact" class="btn btn-primary price-cta">Get Started</a>
      </div>

      <div class="price-card<?= $recMeta === 'meta-scale' ? ' popular' : '' ?>">
        <?php if ($recMeta === 'meta-scale'): ?><div class="price-popular-badge">Recommended</div><?php endif; ?>
        <div class="price-name">Scale</div>
        <div class="price-amount"><span class="price-from">from</span><sup>$</sup>599</div>
        <div class="price-period">management fee · ad spend separate</div>
        <div class="price-for">Proven offers ready to scale profitably</div>
        <p class="price-desc">Full Cold / Warm / Hot funnel, Lookalikes, server-side Conversions API, and weekly optimization.</p>
        <ul class="price-features">
          <li><?= $svgCheck ?>Everything in Launch</li>
          <li><?= $svgCheck ?>Multi-stage funnel (3 campaigns)</li>
          <li><?= $svgCheck ?>Retargeting &amp; Lookalike audiences</li>
          <li><?= $svgCheck ?>Conversions API deduplication setup</li>
          <li><?= $svgCheck ?>6 creative &amp; copy test variants</li>
          <li><?= $svgCheck ?>Weekly reporting &amp; monthly call</li>
        </ul>
        <a href="/services?service=Meta+Ads&amp;plan=Scale#contact" class="btn btn-primary price-cta">Get Started</a>
      </div>

      <div class="price-card<?= $recMeta === 'meta-dominate' ? ' popular' : '' ?>">
        <?php if ($recMeta === 'meta-dominate'): ?><div class="price-popular-badge">Recommended</div><?php endif; ?>
        <div class="price-name">Dominate</div>
        <div class="price-amount"><span class="price-from">from</span><sup>$</sup>999</div>
        <div class="price-period">management fee · ad spend separate</div>
        <div class="price-for">Teams running paid &amp; organic together</div>
        <p class="price-desc">Unlimited funnel campaigns, structured creative testing, CRM integration, and SEO + Meta Ads synergy.</p>
        <ul class="price-features">
          <li><?= $svgCheck ?>Everything in Scale</li>
          <li><?= $svgCheck ?>Unlimited funnel campaigns</li>
          <li><?= $svgCheck ?>Full creative testing framework</li>
          <li><?= $svgCheck ?>CRM / lead-sync attribution support</li>
          <li><?= $svgCheck ?>Weekly strategy calls &amp; SEO combo option</li>
        </ul>
        <a href="/services?service=Meta+Ads&amp;plan=Dominate#contact" class="btn btn-primary price-cta">Get Started</a>
      </div>
    </div>

    <div class="hub-custom">
      <div>
        <h3>Don't see your exact situation here?</h3>
        <p>Whether you have a tighter starting budget, multiple domains, or need a single one-time technical audit, share your goals and we'll shape a practical package around them.</p>
      </div>
      <a href="/services?service=Custom+Package#contact" class="btn btn-primary">Tell Us Your Budget <span aria-hidden="true">↓</span></a>
    </div>

    <div class="hub-from">
      <h3>Just need one specific service?</h3>
      <p>Starting points by discipline — all transparent and adaptable.</p>
      <div class="hub-from-grid">
        <div class="hub-from-row"><a href="/services?service=SEO#contact">SEO Service</a><span>from $299 · full package (Starter)</span></div>
        <div class="hub-from-row"><a href="/services?service=AEO#contact">AEO Service</a><span>in Growth package · from $599</span></div>
        <div class="hub-from-row"><a href="/services?service=GEO#contact">GEO Service</a><span>in Authority package · from $999</span></div>
        <div class="hub-from-row"><a href="/services?service=Local+SEO#contact">Local SEO &amp; GBP</a><span>in SEO packages · standalone scoped on request</span></div>
        <div class="hub-from-row"><a href="/services?service=Technical+SEO#contact">Technical SEO Audit</a><span>from $299 · one-time project</span></div>
        <div class="hub-from-row"><a href="/services?service=Meta+Ads#contact">Meta Ads Management</a><span>from $299 + ad spend · full package</span></div>
        <div class="hub-from-row"><a href="/services?service=Security-Aware+SEO#contact">Security-Aware SEO</a><span>add-on · in Authority package</span></div>
        <div class="hub-from-row"><a href="/services?service=IT+Support#contact">IT Support &amp; Systems</a><span>custom quote · project or monthly</span></div>
      </div>
    </div>
  </div>
</section>

<?= render_enquiry_section($contactState ?: ['note' => '', 'sent' => false, 'in' => ['name' => '', 'email' => '', 'subject' => '', 'plan_choice' => '', 'message' => '']], '/services#contact', [
    'eyebrow' => 'Project Enquiry',
    'heading_id' => 'svc-contact-heading',
    'lead' => 'Tell us which service or package fits your goals — SEO, AEO, GEO, Technical SEO, or Meta Ads. We review your website personally and reply with an actionable roadmap.',
]) ?>

<section class="section-band svc-alt" id="faq">
  <div class="wrap">
    <div class="svc-head svc-head--center">
      <p class="eyebrow">FAQ</p>
      <h2>Frequently asked questions</h2>
    </div>
    <div class="svc-faq-list">
      <?php
      $faqs = schema_services_faqs();
      foreach ($faqs as $idx => [$q, $a]): ?>
        <details class="svc-faq-item"<?= $idx === 0 ? ' open' : '' ?>>
          <summary><?= h($q) ?></summary>
          <p><?= h($a) ?></p>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<script>
function switchPricing(mode) {
  var seoPanel = document.getElementById('priceSeo');
  var metaPanel = document.getElementById('priceMeta');
  var tabSeo = document.getElementById('tabSeo');
  var tabMeta = document.getElementById('tabMeta');
  var isSeo = mode !== 'meta';
  seoPanel.hidden = !isSeo;
  metaPanel.hidden = isSeo;
  tabSeo.setAttribute('aria-selected', isSeo ? 'true' : 'false');
  tabSeo.setAttribute('aria-pressed', isSeo ? 'true' : 'false');
  tabMeta.setAttribute('aria-selected', isSeo ? 'false' : 'true');
  tabMeta.setAttribute('aria-pressed', isSeo ? 'false' : 'true');
}

(function () {
  var planMap = {
    'starter': 'seo-starter',
    'growth': 'seo-growth',
    'authority': 'seo-authority',
    'launch': 'meta-launch',
    'scale': 'meta-scale',
    'dominate': 'meta-dominate',
    'aeo': 'aeo',
    'geo': 'geo',
    'local seo': 'local-seo',
    'technical seo': 'technical-seo',
    'security seo': 'security-seo',
    'it support': 'it-support',
    'custom': 'custom'
  };
  var select = document.querySelector('[data-plan-select]');
  var contactEl = document.getElementById('contact');
  if (!select || !contactEl) return;

  document.querySelectorAll('a[href*="#contact"]').forEach(function (link) {
    link.addEventListener('click', function (e) {
      var href = link.getAttribute('href') || '';
      var qIndex = href.indexOf('?');
      if (qIndex === -1) return;
      var qStr = href.slice(qIndex + 1).split('#')[0];
      var params = new URLSearchParams(qStr);
      var rawPlan = (params.get('plan') || '').trim().toLowerCase();
      var rawSvc = (params.get('service') || '').trim().toLowerCase();
      var resolved = planMap[rawPlan] || planMap[rawSvc] || '';
      if (resolved) {
        e.preventDefault();
        select.value = resolved;
        select.dispatchEvent(new Event('change', { bubbles: true }));
        var subj = contactEl.querySelector('input[name="subject"]');
        if (subj && !subj.value.trim()) {
          var chosenText = select.options[select.selectedIndex] ? select.options[select.selectedIndex].text : '';
          if (chosenText) subj.value = 'Enquiry: ' + chosenText;
        }
        contactEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
        setTimeout(function () {
          var nameInput = contactEl.querySelector('input[name="name"]');
          if (nameInput) nameInput.focus({ preventScroll: true });
        }, 350);
      }
    });
  });
})();
</script>
<?php
}
