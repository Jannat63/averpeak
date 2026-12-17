<?php
require __DIR__ . '/blog/lib.php';

$ahsan = author('ahsan');
$siam = author('siam');

$allCs = live_case_studies();
$featuredHome = array_values(array_filter($allCs, function ($c) { return !empty($c['is_homepage_featured']); }));
$otherCs = array_values(array_filter($allCs, function ($c) { return empty($c['is_homepage_featured']); }));
$selectedCs = array_slice(array_merge($featuredHome, $otherCs), 0, 7);

$personSchema = function ($a, $initials = '') {
    return array_filter([
        '@type' => 'Person',
        'name' => $a['name'],
        'url' => $a['url'] ?: (SITE . $a['page']),
        'jobTitle' => $a['expertise_line'],
        'sameAs' => array_values(array_filter([$a['url'], $a['linkedin']])),
        'worksFor' => ['@id' => SITE . '/#org'],
    ]);
};

$ld = [
    '@context' => 'https://schema.org',
    '@graph' => [
        [
            '@type' => 'WebSite',
            '@id' => SITE . '/#website',
            'url' => SITE . '/',
            'name' => 'Averpeak',
            'publisher' => ['@id' => SITE . '/#org'],
        ],
        [
            '@type' => 'ProfessionalService',
            '@id' => SITE . '/#org',
            'name' => 'Averpeak',
            'url' => SITE . '/',
            'description' => 'A shared portfolio and insights platform by Ahsan Jannat and Siam across SEO, AEO, GEO and Meta Ads.',
            'member' => [
                $personSchema($ahsan),
                $personSchema($siam),
            ],
        ],
    ],
];

$head = '<meta property="og:type" content="website">'
    . '<meta property="og:image" content="' . h(SITE . '/assets/img/og-image.png') . '">'
    . '<meta property="og:image:width" content="1200">'
    . '<meta property="og:image:height" content="630">'
    . '<meta name="twitter:card" content="summary_large_image">'
    . '<script type="application/ld+json">' . json_encode($ld, JSON_HEX_TAG | JSON_HEX_AMP) . '</script>';

page_top(
    'Averpeak | Search & Digital Growth Portfolio by Ahsan Jannat and Siam',
    'A shared portfolio by Ahsan Jannat and Siam — working across SEO, AEO, GEO and Meta Ads.',
    SITE . '/',
    $head,
    'home'
);
?>

<section class="hero-ed">
  <div class="wrap hero-ed-grid">
    <div>
      <h1>Strategies, experiments and <em>real growth.</em></h1>
      <p class="lead">A shared portfolio by Ahsan Jannat and Siam — working across SEO, AEO, GEO and Meta Ads.</p>
      <div class="hero-actions">
        <a class="btn btn-primary" href="/case-studies/">Explore Case Studies ↗</a>
        <a class="text-link" href="/blog/">Read the Blog ↗</a>
      </div>
    </div>

    <aside class="hero-panel" aria-label="Core areas of practice">
      <p class="eyebrow">Practice Focus</p>
      <strong>Evidence-led search &amp; acquisition</strong>
      <ul class="hero-panel-list">
        <li><strong>SEO</strong><span>Technical, local &amp; organic architecture</span></li>
        <li><strong>AEO</strong><span>Answer engine &amp; snippet visibility</span></li>
        <li><strong>GEO</strong><span>Generative search citations &amp; entities</span></li>
        <li><strong>Meta Ads</strong><span>Paid acquisition &amp; conversion scaling</span></li>
      </ul>
    </aside>
  </div>
</section>

<section class="section-band" aria-labelledby="specialists-heading">
  <div class="wrap specialists-wrap">
    <h2 id="specialists-heading" class="eyebrow" style="margin-top:.35rem">The Specialists</h2>
    <div class="specialists-grid">
      <?php foreach ([[$ahsan, 'AJ'], [$siam, 'S']] as [$sp, $init]): ?>
        <article class="person-card">
          <?php if ($sp['photo']): ?>
            <img class="person-avatar" src="<?= h($sp['photo']) ?>" alt="<?= h($sp['name']) ?>" loading="lazy">
          <?php else: ?>
            <div class="person-avatar" aria-hidden="true"><?= h($init) ?></div>
          <?php endif; ?>
          <div>
            <h3><?= h($sp['name']) ?></h3>
            <p class="expertise"><?= h($sp['expertise_line']) ?></p>
            <div class="person-links">
              <?php if ($sp['url']): ?>
                <a href="<?= h($sp['url']) ?>" target="_blank" rel="noopener">Portfolio ↗</a>
              <?php else: ?>
                <a href="<?= h($sp['page']) ?>">Profile</a>
              <?php endif; ?>
              <?php if ($sp['linkedin']): ?>
                <a href="<?= h($sp['linkedin']) ?>" target="_blank" rel="noopener">LinkedIn ↗</a>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section-band" aria-labelledby="selected-work-heading">
  <div class="wrap">
    <div class="section-head-row">
      <h2 id="selected-work-heading" class="eyebrow" style="margin:0">Selected Case Studies</h2>
      <a class="text-link" href="/case-studies/">View all case studies ↗</a>
    </div>

    <?php if ($selectedCs): ?>
      <div class="cs-asym">
        <?php foreach ($selectedCs as $i => $cs): ?>
          <?php
          $variant = $i === 0 ? 'lead' : ($i >= 3 ? 'compact' : 'default');
          echo render_cs_card($cs, $variant, $i + 1);
          ?>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-panel">
        <h3>Selected case studies are on the way.</h3>
        <p>Verified client engagements and outcomes will appear here once published in the Case Study CMS. In the meantime, explore our guides on SEO, AEO, GEO and Meta Ads.</p>
        <a class="btn btn-secondary" href="/blog/">Explore the Blog ↗</a>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="wrap blog-invite" aria-labelledby="blog-invite-heading">
  <h2 id="blog-invite-heading">Insights beyond case studies.</h2>
  <p>Actionable articles on SEO, AEO, GEO, Meta Ads and digital growth.</p>
  <a class="btn btn-primary" href="/blog/">Read the Blog ↗</a>
</section>

<?php page_end(true); ?>
