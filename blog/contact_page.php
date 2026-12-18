<?php
/**
 * Redesigned Contact page template (/contact).
 * Split-card editorial layout: Message form on left, Our Specialists & location on right,
 * and a 2-column "Quick Answers" accordion below (driven by Admin > Pages > Contact).
 */

function contact_page_qa_items(): array {
    if (!function_exists('contact_acc_items')) return [];
    return array_values(array_filter(contact_acc_items(), function ($it) {
        return trim((string)($it['q'] ?? '')) !== '' && trim((string)($it['a'] ?? '')) !== '';
    }));
}

function contact_hero_artwork(): string {
    return '<svg viewBox="0 0 420 250" fill="none" aria-hidden="true">'
        . '<defs>'
        . '<linearGradient id="cpPlaneTop" x1="185" y1="36" x2="368" y2="112" gradientUnits="userSpaceOnUse">'
        . '<stop offset="0%" stop-color="#4d8f7e"/><stop offset="100%" stop-color="#286f64"/>'
        . '</linearGradient>'
        . '<linearGradient id="cpPlaneSide" x1="210" y1="86" x2="362" y2="164" gradientUnits="userSpaceOnUse">'
        . '<stop offset="0%" stop-color="#225b50"/><stop offset="100%" stop-color="#14352d"/>'
        . '</linearGradient>'
        . '<filter id="cpShadow" x="-20%" y="-20%" width="145%" height="145%">'
        . '<feDropShadow dx="0" dy="16" stdDeviation="12" flood-color="#14352d" flood-opacity="0.22"/>'
        . '</filter>'
        . '</defs>'
        . '<circle cx="290" cy="120" r="115" fill="#286f64" fill-opacity=".07"/>'
        . '<path d="M58 188C118 188 158 152 206 126" stroke="#286f64" stroke-opacity=".45" stroke-width="2" stroke-dasharray="5 6" stroke-linecap="round"/>'
        . '<g filter="url(#cpShadow)">'
        . '<polygon points="184,96 368,46 254,132" fill="url(#cpPlaneTop)"/>'
        . '<polygon points="254,132 368,46 312,172" fill="#3a7d6d"/>'
        . '<polygon points="254,132 312,172 246,162" fill="#173a32"/>'
        . '<polygon points="254,132 246,162 232,126" fill="url(#cpPlaneSide)"/>'
        . '</g>'
        . '</svg>';
}

function render_contact_page(array $pageRow, array $contactState): void {
    $ahsan = author('ahsan');
    $siam = author('siam');
    $officialEmail = cfg('contact_email') ?: 'hello@averpeak.com';
    $location = cfg('contact_location') ?: 'Dhaka & Satkhira, Bangladesh (Working Globally)';
    $phone = cfg('contact_phone');
    $qaItems = contact_page_qa_items();

    $customAccHeading = trim((string)cfg('contact_acc_heading'));
    if ($customAccHeading !== '' && strcasecmp($customAccHeading, 'Before you get in touch') !== 0) {
        $qaEyebrow = 'Before you get in touch';
        $qaHeading = $customAccHeading;
    } else {
        $qaEyebrow = 'Before you get in touch';
        $qaHeading = 'Quick Answers';
    }
    $openFirst = cfg('contact_acc_open') === '1';

    $mailIco = '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6" stroke-linecap="round"/></svg>';
    $phoneIco = '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 005 5L15 13l5 2v4a2 2 0 01-2 2C9.8 20.5 3.5 14.2 3 6a2 2 0 012-2z" stroke-linejoin="round"/></svg>';
    $pinIco = '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 21s7-5.7 7-11a7 7 0 10-14 0c0 5.3 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>';
    $chatIco = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 6h16v10H8l-4 4V6z" stroke-linejoin="round"/></svg>';
    $teamIco = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="8.5" r="3"/><path d="M3.5 19c0-2.8 2.4-4.5 5.5-4.5s5.5 1.7 5.5 4.5" stroke-linecap="round"/><circle cx="16.5" cy="9.5" r="2.2"/><path d="M16.5 14c2.1.4 3.8 1.8 4 4.5" stroke-linecap="round"/></svg>';

    $specialists = [
        [$ahsan, 'ajbmix63@gmail.com', '+880 1643-644550'],
        [$siam, 'siam@averpeak.com', '+880 1751-946662'],
    ];
    ?>
<section class="contact-hero">
  <svg class="hero-orbital" viewBox="0 0 600 600" fill="none" aria-hidden="true">
    <circle cx="390" cy="230" r="245" stroke="currentColor" stroke-width="1"/>
    <circle cx="390" cy="230" r="170" stroke="currentColor" stroke-width="1" stroke-dasharray="4 6"/>
  </svg>
  <div class="wrap">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a> / <span aria-current="page">Contact</span></nav>
    <div class="contact-hero-grid">
      <div class="contact-hero-copy">
        <div class="enquiry-eyebrow-row"><span class="enquiry-eyebrow-line" aria-hidden="true"></span><p class="eyebrow">Get in Touch</p></div>
        <h1><?= h($pageRow['title'] ?: 'Contact') ?></h1>
        <p class="lead"><?= h($pageRow['intro'] ?: "Tell us about your website, search goals, or growth campaign. We're here to help you grow.") ?></p>
      </div>
      <div class="contact-hero-art">
        <?= contact_hero_artwork() ?>
      </div>
    </div>
  </div>
</section>

<section class="wrap contact-hub-wrap">
  <div class="contact-hub-card">
    <div class="contact-hub-form-col">
      <div class="contact-col-head">
        <span class="contact-col-badge" aria-hidden="true"><?= $chatIco ?></span>
        <div>
          <h2>Send a Message</h2>
        </div>
      </div>
      <?php if (!empty($pageRow['body'])): ?>
        <div class="contact-col-lead"><?= render($pageRow['body']) ?></div>
      <?php else: ?>
        <p class="contact-col-lead">Use the form below to share your website address, current challenges and target timeline.</p>
      <?php endif; ?>
      <?= contact_form_html($contactState, '/contact', false) ?>
    </div>

    <aside class="contact-hub-info-col" aria-label="Our Specialists and contact details">
      <svg class="contact-info-deco" viewBox="0 0 360 220" fill="none" aria-hidden="true">
        <circle cx="290" cy="190" r="140" fill="#286f64" fill-opacity=".07"/>
        <ellipse cx="315" cy="175" rx="44" ry="15" transform="rotate(-24 315 175)" fill="#286f64" fill-opacity=".1"/>
        <ellipse cx="268" cy="198" rx="34" ry="12" transform="rotate(-12 268 198)" fill="#286f64" fill-opacity=".08"/>
      </svg>
      <div class="contact-info-head">
        <span class="contact-info-ico" aria-hidden="true"><?= $teamIco ?></span>
        <div>
          <h2>Our Specialists</h2>
          <p>Get in touch directly with our team.</p>
        </div>
      </div>

      <div class="contact-spec-list">
        <?php foreach ($specialists as [$sp, $email, $spPhone]):
            $isCutout = ($sp['photo'] ?? '') === '/assets/img/ahsan-jannat.webp';
            $avatar = !empty($sp['photo'])
                ? '<span class="contact-spec-avatar' . ($isCutout ? ' is-cutout' : '') . '">' . img($sp['photo'], $sp['name'], 'loading="lazy"') . '</span>'
                : '<span class="contact-spec-avatar contact-spec-avatar--init" aria-hidden="true">' . h($sp['key'] === 'ahsan' ? 'AJ' : 'SS') . '</span>';
            ?>
          <div class="contact-spec-card">
            <?= $avatar ?>
            <div class="contact-spec-body">
              <h3><a href="<?= h($sp['page']) ?>"><?= h($sp['name']) ?></a></h3>
              <p class="contact-spec-role"><?= h($sp['expertise_line']) ?></p>
              <a class="contact-spec-link" href="mailto:<?= h($email) ?>"><?= $mailIco ?><span><?= h($email) ?></span></a>
              <p class="contact-spec-meta"><?= $phoneIco ?><span><?= h($spPhone) ?></span></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="contact-desk-meta">
        <div class="contact-desk-row">
          <span class="contact-desk-ico" aria-hidden="true"><?= $pinIco ?></span>
          <div>
            <strong><?= h($location) ?></strong>
            <span>Working Globally</span>
          </div>
        </div>
        <div class="contact-desk-row">
          <span class="contact-desk-ico" aria-hidden="true"><?= $mailIco ?></span>
          <div>
            <a href="mailto:<?= h($officialEmail) ?>"><?= h($officialEmail) ?></a>
            <span>Official Consultancy Desk</span>
          </div>
        </div>
        <?php if ($phone && strpos($phone, '1643') === false): ?>
          <div class="contact-desk-row">
            <span class="contact-desk-ico" aria-hidden="true"><?= $phoneIco ?></span>
            <div><strong><?= h($phone) ?></strong></div>
          </div>
        <?php endif; ?>
      </div>
    </aside>
  </div>
</section>

<?php if ($qaItems): ?>
<section class="wrap contact-qa-section" aria-labelledby="contact-qa-heading">
  <div class="contact-qa-grid">
    <div class="contact-qa-intro">
      <div class="enquiry-eyebrow-row"><span class="enquiry-eyebrow-line" aria-hidden="true"></span><p class="eyebrow"><?= h($qaEyebrow) ?></p></div>
      <h2 id="contact-qa-heading"><?= h($qaHeading) ?></h2>
      <p>Find answers to common questions before reaching out.</p>
    </div>
    <div class="contact-qa-list">
      <?php foreach ($qaItems as $idx => $it): ?>
        <details class="contact-faq-card"<?= ($idx === 0 && $openFirst) ? ' open' : '' ?>>
          <summary>
            <span><?= h($it['q']) ?></span>
            <span class="contact-faq-plus" aria-hidden="true"></span>
          </summary>
          <div class="contact-faq-body"><?= render($it['a']) ?></div>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
<?php
}
