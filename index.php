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
$siamHome = $pickHome($siamCs, 3);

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
      <?php foreach ([[$ahsan, 'AJ', 'ahsan', count($ahsanCs)], [$siam, 'SS', 'siam', count($siamCs)]] as [$sp, $init, $spKey, $spCount]): ?>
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
              <a href="/case-studies/?specialist=<?= h($spKey) ?>">Case Studies (<?= $spCount ?>)</a>
              <a href="<?= h($sp['page']) ?>">Profile</a>
              <?php if ($sp['url']): ?>
                <a href="<?= h($sp['url']) ?>" target="_blank" rel="noopener">Portfolio ↗</a>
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

    <?php if ($ahsanHome || $siamHome): ?>
      <?php foreach ([
        ['key' => 'ahsan', 'items' => $ahsanHome, 'total' => count($ahsanCs)],
        ['key' => 'siam', 'items' => $siamHome, 'total' => count($siamCs)],
      ] as $group): ?>
        <?php if ($group['items']): ?>
          <div class="cs-specialist-group">
            <?= render_cs_owner_banner($group['key'], $group['total']) ?>
            <div class="grid">
              <?php foreach ($group['items'] as $i => $cs): ?>
                <?= render_cs_card($cs, 'hub', $i + 1) ?>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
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

<section class="home-contact-band" id="contact" aria-labelledby="home-contact-heading">
  <div class="wrap home-contact-grid">
    <div class="home-contact-intro">
      <p class="eyebrow">Get in Touch</p>
      <h2 id="home-contact-heading">Start a project or request an audit.</h2>
      <p class="lead">Share your website URL, current search or paid-social goals, and timeline. We review your setup directly and reply with honest, practical next steps.</p>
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
      <?= contact_form_html($contactState, '/#contact') ?>
    </div>
  </div>
</section>

<?php page_end(true); ?>
