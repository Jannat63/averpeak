<?php
require __DIR__ . '/lib.php';
$reqPath = (string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (strpos($reqPath, '/blog/author') === 0) { // old address: /blog/author and /blog/author?who=ahsan
    header('Location: ' . author(($_GET['who'] ?? '') === 'ahsan' ? 'ahsan' : 'siam')['page'], true, 301); exit;
}
$slug = strtolower((string)($_GET['slug'] ?? ''));
$who = null;
foreach (['ahsan' => 'ahsan_', 'siam' => 'author_'] as $k => $p) {
    if (author($k)['slug'] === $slug) { $who = $k; break; }
    if (in_array($slug, preg_split('~\s+~', trim((string)cfg($p . 'old_slugs'))), true)) { header('Location: ' . author($k)['page'], true, 301); exit; }
}
if ($who === null) { $_GET['slug'] = '__not-found__'; require dirname(__DIR__) . '/page.php'; exit; } // shows the normal 404 page
if (substr($reqPath, -1) === '/') { header('Location: ' . author($who)['page'], true, 301); exit; }
$otherWho = $who === 'ahsan' ? 'siam' : 'ahsan';
$a = author($who);
$other = author($otherWho);
$pre = $who === 'ahsan' ? 'ahsan_' : 'author_';
$name = $a['name'];
$url = SITE . $a['page'];
$photo = $a['photo'];

$head = '<meta property="og:type" content="profile">'
    . ($photo ? '<meta property="og:image" content="' . h(absolute($photo)) . '">' : '')
    . '<meta name="twitter:card" content="summary_large_image">'
    . schema_script([
        schema_website_node(),
        schema_org_node(),
        schema_person_node($who, true),
        [
            '@type' => 'ProfilePage',
            '@id' => $url . '#webpage',
            'url' => $url,
            'name' => cfg($pre . 'seo_title') ?: "$name | Averpeak",
            'isPartOf' => ['@id' => SITE . '/#website'],
            'mainEntity' => ['@id' => schema_person_id($who)],
        ],
        schema_breadcrumbs([
            ['name' => 'Home', 'item' => SITE . '/'],
            ['name' => 'About', 'item' => SITE . '/about'],
            ['name' => $name],
        ], $url),
    ]);

page_top(cfg($pre . 'seo_title') ?: "$name | Averpeak", cfg($pre . 'meta') ?: $a['bio'], $url, $head, 'author');

$skills = array_values(array_filter(array_map('trim', explode(',', (string)cfg($pre . 'expertise')))));
$cases = array_values(array_filter(live_case_studies(), function ($c) use ($who) {
    return (($c['lead_specialist'] ?? 'ahsan') === 'siam' ? 'siam' : 'ahsan') === $who;
}));
$posts = array_values(array_filter(live(), function ($p) use ($who) {
    return (($p['author'] ?? '') === 'ahsan' ? 'ahsan' : 'siam') === $who;
}));
$socialLinks = array_filter([
    'LinkedIn' => $a['linkedin'] ?? '',
    'Facebook' => cfg($pre . 'facebook'),
    'X' => cfg($pre . 'x'),
], function ($v) {
    return preg_match('~^https?://~', (string)$v);
});

if ($who === 'ahsan') {
    $quote = 'I focus on turning technical search architecture and paid attribution into measurable business growth.';
    $expTitle = 'Work Experience';
    $timeline = [
        ['Officer – Digital Marketing, HATIL Complex Ltd', 'Sep 2025 – Present', 'Managing on-page SEO, technical SEO, content strategy, AEO/GEO, and Meta Ads campaigns for Bangladesh\'s largest furniture manufacturer and exporter.'],
        ['Lead Web Strategist, Final Touch', 'Feb 2025 – Jul 2025', 'Led 10+ web projects for national and international clients; managed hosting, server architecture, pre-launch technical SEO audits, and Meta Ads.'],
        ['Assistant IT Officer, Bangla City PLC', 'Nov 2024 – May 2025', 'Directed LAN/WAN network infrastructure, cybersecurity protocols, system troubleshooting, and vendor procurement.'],
        ['International GEO & AEO Specialist', '2026 · Advisory', 'Answer Engine & Generative Engine Optimization initiatives for City Clinics (Harley Street, London) and GlobalSkillAssess.'],
    ];
    $eduTitle = 'Education & Certifications';
    $credentials = [
        ['B.Sc. in Computer Science & Engineering', 'Northern University of Business & Technology, Khulna (2019–2023 · CGPA 3.094 / 4.00)'],
        ['Google Analytics & SEMrush SEO Fundamentals', 'Google Analytics Certification (2024) · SEMrush Academy (2023)'],
        ['HSC & SSC (Science)', 'Kaligonj Govt. College (2018) · Kaligonj Pilot Model High School (2016)'],
    ];
    $skillBars = [
        ['Technical SEO & Search Strategy', 95],
        ['AEO & Generative Engine Optimization (GEO)', 92],
        ['Meta Ads & Conversions API', 90],
        ['Analytics & Schema.org JSON-LD', 88],
        ['Security-Aware SEO & Infrastructure', 87],
    ];
} else {
    $quote = 'Successful SEO starts with understanding the business behind the website — turning search visibility into qualified demand.';
    $expTitle = 'Experience & Focus';
    $timeline = [
        ['AI SEO, AEO & GEO Consultant (Independent Practice)', '3+ Years · Present', 'Strategy-first technical SEO, answer formatting, and AI search optimization for local service businesses and international niches.'],
        ['Migration & Education Agency SEO Lead', '12+ Months', 'Structured commercial intent mapping and content architecture (+220% organic clicks, 30+ top-10 keywords, 200+ qualified enquiries).'],
        ['Local SEO & Google Business Profile Partner', 'Ongoing', 'Scaling Google Map Pack rankings, profile views, direction requests, and call clicks across medical, dental, and automotive clinics.'],
        ['Ecommerce & Growth Strategy Advisory', 'Cross-Market', 'Keyword gap analysis, collection/category hierarchy, and GSC/GA4 reporting built around enquiries and revenue.'],
    ];
    $eduTitle = 'Methodology & Standards';
    $credentials = [
        ['Strategy Before Execution', 'Every engagement starts with business goals, buyer search intent, and competitor gap analysis before implementation.'],
        ['Beyond Traditional Blue Links', 'Integrating Google Map Pack, Featured Snippets (AEO), and ChatGPT/Gemini/Perplexity (GEO) entity visibility.'],
        ['Transparent Primary Analytics', 'Monthly reporting tied directly to Google Search Console, GA4, and Google Business Profile enquiry actions.'],
    ];
    $skillBars = [
        ['SEO Strategy & Consulting', 95],
        ['Local SEO & Google Business Profile', 94],
        ['Answer & Generative Search (AEO / GEO)', 90],
        ['Technical SEO Audits & On-Page', 89],
        ['E-Commerce & Content Strategy', 86],
    ];
}
?>

<section class="author-hero">
  <svg class="hero-orbital" viewBox="0 0 600 600" fill="none" aria-hidden="true">
    <circle cx="340" cy="280" r="240" stroke="currentColor" stroke-width="1"/>
    <circle cx="340" cy="280" r="168" stroke="currentColor" stroke-width="1" stroke-dasharray="4 6"/>
  </svg>
  <div class="wrap">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a> / <a href="/about">About</a> / <span aria-current="page"><?= h($name) ?></span></nav>
    <div class="author-hero-grid">
      <div class="author-hero-copy">
        <div class="author-kicker-row">
          <p class="eyebrow">Our Specialist</p>
          <a class="author-switch-link" href="<?= h($other['page']) ?>">View <?= h($other['name']) ?> →</a>
        </div>
        <h1><?= h($name) ?></h1>
        <p class="author-role"><?= h($a['job']) ?></p>
        <p class="author-bio"><?= h($a['bio']) ?></p>
        <blockquote class="author-quote">&ldquo;<?= h($quote) ?>&rdquo;</blockquote>
        <div class="author-hero-actions">
          <?php if (!empty($a['url'])): ?>
            <a class="btn btn-primary" href="<?= h($a['url']) ?>" target="_blank" rel="noopener me">View Portfolio <span aria-hidden="true">→</span></a>
          <?php endif; ?>
          <?php foreach ($socialLinks as $label => $link): ?>
            <a class="author-social-link" href="<?= h($link) ?>" target="_blank" rel="noopener me">Connect on <?= h($label) ?></a>
          <?php endforeach; ?>
          <?php if ($cases): ?>
            <a class="text-link" href="/case-studies/?specialist=<?= h($who) ?>">Case Studies (<?= count($cases) ?>)</a>
          <?php endif; ?>
        </div>
      </div>

      <div class="author-portrait-wrap">
        <?php if ($photo): ?>
          <figure class="author-portrait-frame<?= $photo === '/assets/img/ahsan-jannat.webp' ? ' is-cutout' : '' ?>">
            <?= img($photo, $name, 'loading="eager"') ?>
          </figure>
        <?php else: ?>
          <div class="author-portrait-frame author-portrait-init"><?= h($who === 'ahsan' ? 'AJ' : 'SS') ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<section class="section-band">
  <div class="wrap author-cred-grid">
    <div class="author-col">
      <div class="author-section-head">
        <h2><?= h($expTitle) ?></h2>
      </div>
      <ol class="author-timeline">
        <?php foreach ($timeline as [$role, $period, $detail]): ?>
          <li>
            <div class="author-timeline-top">
              <strong><?= h($role) ?></strong>
              <span><?= h($period) ?></span>
            </div>
            <p><?= h($detail) ?></p>
          </li>
        <?php endforeach; ?>
      </ol>
    </div>

    <div class="author-col">
      <div class="author-section-head">
        <h2><?= h($eduTitle) ?></h2>
      </div>
      <ul class="author-edu-list">
        <?php foreach ($credentials as [$title, $sub]): ?>
          <li>
            <span class="author-edu-ico" aria-hidden="true">
              <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3L2 8l10 5 10-5-10-5z"/><path d="M6 10.5v5c0 1.8 2.7 3 6 3s6-1.2 6-3v-5" stroke-linecap="round"/></svg>
            </span>
            <div>
              <strong><?= h($title) ?></strong>
              <span><?= h($sub) ?></span>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>

      <?php if ($skills): ?>
        <div class="author-expertise-wrap">
          <h3>Core Expertise</h3>
          <div class="author-skill-pills">
            <?php foreach ($skills as $sk): ?>
              <span class="pill"><?= h($sk) ?></span>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="section-band">
  <div class="wrap author-work-grid">
    <div class="author-skills-col">
      <div class="author-section-head">
        <h2>Skills &amp; Tools</h2>
      </div>
      <div class="author-bars">
        <?php foreach ($skillBars as [$label, $pct]): ?>
          <div class="author-bar-row">
            <div class="author-bar-top">
              <span><?= h($label) ?></span>
              <strong><?= (int)$pct ?>%</strong>
            </div>
            <div class="author-bar-track"><i style="--w:<?= (int)$pct ?>%"></i></div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="author-cases-col">
      <div class="author-section-head">
        <h2>Case Studies by <?= h($name) ?></h2>
        <a class="text-link" href="/case-studies/?specialist=<?= h($who) ?>">View all case studies →</a>
      </div>
      <?php if ($cases): ?>
        <div class="author-cs-mini-grid">
          <?php foreach (array_slice($cases, 0, 3) as $cs):
            $m = cs_metrics($cs);
            $topM = null;
            foreach ($m as $mi) { if (!empty($mi['show_on_card'])) { $topM = $mi; break; } }
            if (!$topM && $m) $topM = $m[0];
            $thumb = $cs['card_image'] ?: $cs['hero_image'];
            $alt = $cs['card_image'] ? $cs['card_image_alt'] : $cs['hero_image_alt'];
          ?>
            <article class="author-cs-mini">
              <?php if ($thumb): ?>
                <figure><?= img($thumb, (string)$alt, 'loading="lazy"') ?></figure>
              <?php else: ?>
                <div class="author-cs-mini-badge"><?= h($cs['category_name'] ?: 'Case Study') ?></div>
              <?php endif; ?>
              <h3><a href="/case-studies/<?= h($cs['slug']) ?>"><?= h($cs['title']) ?></a></h3>
              <?php if ($topM): ?>
                <p class="author-cs-mini-stat"><strong><?= h($topM['value']) ?></strong> <?= h($topM['label']) ?></p>
              <?php endif; ?>
              <span class="cs-showcase-cta">View Case Study →</span>
            </article>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p style="color:var(--muted)">Published case studies led by <?= h($name) ?> will appear here.</p>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="section-band">
  <div class="wrap author-bottom-grid">
    <div class="author-articles-col">
      <div class="author-section-head">
        <h2>Articles by <?= h($name) ?></h2>
        <a class="text-link" href="/blog/">View all articles →</a>
      </div>
      <?php if ($posts): ?>
        <ul class="author-article-list">
          <?php foreach (array_slice($posts, 0, 5) as $p): ?>
            <li>
              <a href="/blog/<?= h($p['slug']) ?>">
                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 4h7l4 4v12H7V4z"/><path d="M14 4v4h4M10 13h5M10 17h4" stroke-linecap="round"/></svg>
                <span><?= h($p['title']) ?></span>
              </a>
              <small><?= minutes($p['body']) ?> min read</small>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p style="color:var(--muted)">Articles authored by <?= h($name) ?> are published in the <a class="text-link" href="/blog/">Averpeak Blog</a>.</p>
      <?php endif; ?>
    </div>

    <aside class="author-cta-box">
      <span class="author-cta-ico" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="24" height="24" fill="currentColor">
          <rect x="3" y="13" width="4" height="8" rx="1" opacity=".45"/>
          <rect x="10" y="9" width="4" height="12" rx="1" opacity=".75"/>
          <rect x="17" y="4" width="4" height="17" rx="1"/>
        </svg>
      </span>
      <div>
        <h2>Let&rsquo;s Grow Together</h2>
        <p>Have a project in mind? Share your website URL and growth goals to collaborate with <?= h($name) ?> &amp; the Averpeak consultancy.</p>
        <a class="btn btn-primary" href="/contact">Start a Project <span aria-hidden="true">→</span></a>
      </div>
    </aside>
  </div>
</section>

<?php page_end(); ?>
