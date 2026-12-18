<?php
/**
 * Structured About Averpeak template for /about.
 * Combines agency-first consultancy positioning, side-by-side specialist cards,
 * full-stack capability strip, 4-step workflow, verified headline metrics, and backend enquiry form.
 */
function render_about_page(array $pageRow, ?array $contactState = null): void {
    $ahsan = author('ahsan');
    $siam = author('siam');
    $allCs = live_case_studies();
    $ahsanCount = count(array_filter($allCs, function ($c) { return ($c['lead_specialist'] ?? 'ahsan') !== 'siam'; }));
    $siamCount = count($allCs) - $ahsanCount;
    ?>
<section class="about-hero">
  <svg class="hero-orbital" viewBox="0 0 600 600" fill="none" aria-hidden="true">
    <circle cx="340" cy="280" r="240" stroke="currentColor" stroke-width="1"/>
    <circle cx="340" cy="280" r="168" stroke="currentColor" stroke-width="1" stroke-dasharray="4 6"/>
  </svg>
  <div class="wrap">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a> / <span aria-current="page">About</span></nav>
    <div class="about-hero-grid">
      <div class="about-hero-copy">
        <p class="eyebrow">About Averpeak</p>
        <h1>A digital growth consultancy focused on <em>real results.</em></h1>
        <p class="lead"><?= h($pageRow['intro'] ?: 'Averpeak is the shared digital growth consultancy, case-study library, and editorial platform of Ahsan Jannat and Siam Samin — helping ambitious businesses grow sustainably across SEO, AEO, GEO, and Paid Ads.') ?></p>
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

      <div class="about-founders-grid">
        <?php foreach ([
          [$ahsan, 'AJ', 'ahsan', $ahsanCount, 'Engineering search visibility, technical architecture & paid social acquisition that compound.'],
          [$siam, 'SS', 'siam', $siamCount, 'Turning organic search, Map Pack visibility & AI discovery into measurable enquiries.'],
        ] as [$sp, $init, $spKey, $spCount, $tagLine]): ?>
          <article class="about-founder-card">
            <div class="about-founder-portrait<?= ($sp['photo'] ?? '') === '/assets/img/ahsan-jannat.webp' ? ' is-cutout' : '' ?>">
              <?php if (!empty($sp['photo'])): ?>
                <?= img($sp['photo'], $sp['name'], 'loading="eager"') ?>
              <?php else: ?>
                <span class="about-founder-init" aria-hidden="true"><?= h($init) ?></span>
              <?php endif; ?>
            </div>
            <div class="about-founder-body">
              <h2><a href="<?= h($sp['page']) ?>"><?= h($sp['name']) ?></a></h2>
              <p class="about-founder-role"><?= h($sp['expertise_line']) ?></p>
              <p class="about-founder-desc"><?= h($tagLine) ?></p>
              <div class="about-founder-links">
                <a class="text-link" href="<?= h($sp['page']) ?>">View Profile <span aria-hidden="true">→</span></a>
                <a href="/case-studies/?specialist=<?= h($spKey) ?>">Case Studies (<?= (int)$spCount ?>)</a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<section class="cap-strip" aria-label="Areas of expertise">
  <div class="wrap about-cap-grid">
    <div>
      <p class="eyebrow">Our Expertise</p>
      <p class="cap-strip-lead" style="font-family:var(--serif);font-size:1.45rem;font-weight:500;">A full-stack growth partner for modern brands.</p>
    </div>
    <div class="cap-items">
      <a class="cap-item" href="/services#seo-ai">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5" stroke-linecap="round"/></svg>
        <span>SEO &amp; AEO</span>
      </a>
      <a class="cap-item" href="/services#seo-ai">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3.5 12h17M12 3c2.8 3.1 2.8 14.9 0 18M12 3c-2.8 3.1-2.8 14.9 0 18"/></svg>
        <span>GEO &amp; Local SEO</span>
      </a>
      <a class="cap-item" href="/services#tech-sec">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M4 19h16M6 15v-4M12 15V7M18 15v-6" stroke-linecap="round"/></svg>
        <span>Technical SEO</span>
      </a>
      <a class="cap-item" href="/services#paid-social">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M4 14h3l8 4V6L7 10H4v4zM18 9.5a4 4 0 010 5" stroke-linejoin="round" stroke-linecap="round"/></svg>
        <span>Meta &amp; Google Ads</span>
      </a>
      <a class="cap-item" href="/services#seo-ai">
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M7 4h7l4 4v12H7V4z"/><path d="M14 4v4h4M10 12h5M10 16h5" stroke-linecap="round"/></svg>
        <span>Content Strategy</span>
      </a>
    </div>
  </div>
</section>

<section class="section-band" aria-labelledby="about-process-heading">
  <div class="wrap">
    <div class="about-work-grid">
      <div class="about-work-intro">
        <p class="eyebrow">How We Work Together</p>
        <h2 id="about-process-heading">A strategic, data-driven approach.</h2>
        <p>Search no longer stops at ten blue links. We combine engineering-grade technical audits, structured data, answer-first editorial architecture, and full-funnel attribution — reporting honestly from primary analytics.</p>
        <a class="btn btn-primary" href="/services">Our Services <span aria-hidden="true">→</span></a>
      </div>

      <div class="process-track">
        <?php foreach ([
          ['01', 'Discover', 'Understand your business goals, technical health, and competitor gaps.'],
          ['02', 'Strategize', 'Plan a data-backed roadmap across SEO, AEO, GEO, and Paid Ads.'],
          ['03', 'Execute', 'Implement schema, technical fixes, content, and ad funnels cleanly.'],
          ['04', 'Grow', 'Track enquiries and revenue in GSC & GA4 and scale winning channels.'],
        ] as [$num, $title, $copy]): ?>
          <article class="process-step">
            <span class="process-step-num"><?= h($num) ?></span>
            <h3><?= h($title) ?></h3>
            <p><?= h($copy) ?></p>
          </article>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="about-evidence-card">
      <div class="about-evidence-lead">
        <h2>Evidence-led <em>results.</em></h2>
        <p>Real work. Primary analytics.</p>
      </div>
      <div class="about-evidence-stat">
        <strong>↗ +230%</strong>
        <span>Organic Traffic Growth in 90 Days</span>
      </div>
      <div class="about-evidence-stat">
        <strong>↗ 76%</strong>
        <span>Tracked Keywords on Page 1 · HATIL</span>
      </div>
      <div class="about-evidence-stat">
        <strong># 1</strong>
        <span>Google Map Pack Visibility</span>
      </div>
    </div>
  </div>
</section>

<section class="home-contact-band" id="contact" aria-labelledby="about-contact-heading">
  <div class="wrap home-contact-grid">
    <div class="home-contact-intro">
      <p class="eyebrow">Let&rsquo;s Grow Together</p>
      <h2 id="about-contact-heading">Start a project or request an audit.</h2>
      <p class="lead">Have a website, SEO challenge, or paid growth goal in mind? Send your details directly — we review every enquiry ourselves.</p>
      <div class="home-contact-cards">
        <div class="home-contact-card">
          <strong><?= h($ahsan['name']) ?></strong>
          <span><?= h($ahsan['expertise_line']) ?></span>
          <a href="mailto:ajbmix63@gmail.com">ajbmix63@gmail.com</a>
          <small>Dhaka, Bangladesh &middot; +880 1643-644550</small>
        </div>
        <div class="home-contact-card">
          <strong><?= h($siam['name']) ?></strong>
          <span><?= h($siam['expertise_line']) ?></span>
          <a href="mailto:siam@siamsamin.com">siam@siamsamin.com</a>
          <small>Satkhira, Bangladesh &middot; +880 1751-946662</small>
        </div>
      </div>
    </div>
    <div class="home-contact-form-card">
      <?= contact_form_html($contactState ?: ['note' => '', 'sent' => false, 'in' => ['name' => '', 'email' => '', 'subject' => '', 'message' => '']], '/about#contact') ?>
    </div>
  </div>
</section>
<?php
}
