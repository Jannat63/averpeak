<?php
/**
 * Idempotent content seeder for Averpeak (MySQL & SQLite compatible).
 * Populates verified author profiles, core site pages, and case studies
 * without overwriting edits made through /admin.
 */

function seed_set_if_empty(PDO $db, string $key, string $value): void {
    $st = $db->prepare('SELECT v FROM settings WHERE k=?');
    $st->execute([$key]);
    $cur = $st->fetchColumn();
    if ($cur === false) {
        $ins = $db->prepare('INSERT INTO settings (k, v) VALUES (?, ?)');
        $ins->execute([$key, $value]);
    } elseif (trim((string)$cur) === '') {
        $upd = $db->prepare('UPDATE settings SET v=? WHERE k=?');
        $upd->execute([$value, $key]);
    }
}

function seed_cat_map(PDO $db): array {
    $map = [];
    foreach ($db->query('SELECT id, slug FROM case_study_categories')->fetchAll() as $row) {
        $map[(string)$row['slug']] = (int)$row['id'];
    }
    return $map;
}

function seed_averpeak_content(PDO $db): void {
    static $done = false;
    if ($done) return;
    $done = true;

    // One-time upgrade of official domain contact email from personal email to hello@averpeak.com
    if ((int)$db->query("SELECT COUNT(*) FROM settings WHERE k='seed_email_v2'")->fetchColumn() === 0) {
        $db->exec("UPDATE settings SET v='hello@averpeak.com' WHERE k='contact_email' AND v='ajbmix63@gmail.com'");
        $db->prepare('REPLACE INTO settings (k, v) VALUES (?, ?)')->execute(['seed_email_v2', date('Y-m-d H:i')]);
    }

    $flags = $db->query("SELECT COUNT(*) FROM settings WHERE k IN ('seed_cs_v1','seed_posts_v1','seed_pages_v1')")->fetchColumn();
    if ((int)$flags >= 3) return; // everything seeded: skip the work on normal requests
    $pagesSeeded = $db->query("SELECT COUNT(*) FROM settings WHERE k='seed_pages_v1'")->fetchColumn() > 0;

    $now = date('Y-m-d H:i');

    /* 1. Author profiles & site contact settings (only filled when empty) */
    $ahsanAbout = <<<'HTML'
<p>I don't just optimise websites — I engineer digital visibility across every layer of modern search. After earning a <strong>B.Sc. in Computer Science &amp; Engineering</strong> at Northern University of Business &amp; Technology, Khulna (2019–2023), I focused on why some websites consistently earn visibility while others stay buried.</p>
<p>Combining a Computer Science foundation with 3+ years of hands-on digital growth work, I handle technical SEO at the server and code level, Answer Engine Optimization (AEO), Generative Engine Optimization (GEO), Meta Ads conversion funnels, and Security-Aware SEO.</p>

<h2>Work Experience</h2>
<ul>
  <li><strong>Officer – Digital Marketing Team, HATIL Complex Ltd</strong> (Sep 2025 – Present · Dhaka, Bangladesh) — Managing on-page SEO, technical SEO, content strategy, AEO/GEO, and Meta Ads campaigns for Bangladesh's largest furniture manufacturer and exporter.</li>
  <li><strong>Lead Web Strategist, Final Touch</strong> (Feb 2025 – Jul 2025 · Dhaka, Bangladesh) — Led 10+ web projects for national and international clients; managed domains, hosting, server architecture, pre-launch technical SEO audits, and Meta Ads.</li>
  <li><strong>Assistant IT Officer, Bangla City PLC</strong> (Nov 2024 – May 2025 · Dhaka, Bangladesh) — Managed LAN/WAN networks, cybersecurity protocols, system troubleshooting, and vendor procurement.</li>
</ul>

<h2>Education &amp; Certifications</h2>
<ul>
  <li><strong>B.Sc. in Computer Science &amp; Engineering</strong> — Northern University of Business &amp; Technology, Khulna (2023, CGPA 3.094 / 4.00)</li>
  <li><strong>Google Analytics Certification</strong> — Google (2024)</li>
  <li><strong>SEMrush SEO Fundamentals</strong> — SEMrush Academy (2023)</li>
  <li><strong>HSC (Science)</strong> — Kaligonj Government College, Satkhira (2018, GPA 4.50 / 5.00)</li>
  <li><strong>SSC (Science)</strong> — Kaligonj Pilot Model High School, Satkhira (2016, GPA 5.00 / 5.00)</li>
</ul>

<h2>Open-Source Tools &amp; Claude Skills</h2>
<ul>
  <li><strong>AI Skills (Zero API Keys):</strong> AI-Ready Audit (SEO/GEO/AEO), Sheet-as-CMS Toolkit, and Motion Audit Toolkit.</li>
  <li><strong>Software:</strong> TabDeck (Chrome workspace dashboard), WebP Converter Pro (offline batch image converter), and WorkLog OS (time tracking and invoicing).</li>
</ul>

<h2>Core Toolset</h2>
<p>Google Search Console, Google Analytics 4, Ahrefs, SEMrush, Screaming Frog, Google Tag Manager, Schema.org JSON-LD, Meta Ads Manager &amp; Conversions API, WordPress, and ChatGPT / Gemini / Perplexity GEO testing.</p>
HTML;

    $siamAbout = <<<'HTML'
<p>I'm <strong>Siam Samin</strong> — an AI SEO, AEO, GEO, and digital growth consultant based in Bangladesh with 3+ years of hands-on experience in technical SEO, local search, Meta marketing, and web strategy.</p>
<p>I believe successful SEO starts with understanding the business behind the website — not chasing vanity metrics. Before executing any campaign, I analyze business goals, audience search behavior, competitors, and site health to prioritize the actions that drive qualified traffic, calls, and bookings.</p>

<h2>Approach &amp; Focus</h2>
<ul>
  <li><strong>Strategy Before Execution:</strong> Research-backed roadmaps aligned with buyer intent and commercial priorities.</li>
  <li><strong>Beyond Traditional SEO:</strong> Combining technical and local SEO foundations with Answer Engine Optimization (AEO) and Generative Engine Optimization (GEO) for AI assistants.</li>
  <li><strong>Transparent Reporting:</strong> Clear tracking across Google Search Console, GA4, and Google Business Profile tied directly to leads and enquiries.</li>
</ul>

<h2>Core Areas of Practice</h2>
<ul>
  <li>SEO Strategy &amp; Consulting, Technical SEO Audits, and On-Page Optimization</li>
  <li>Local SEO &amp; Google Business Profile (Google Maps Pack growth)</li>
  <li>Answer Engine Optimization (AEO) and Generative Engine Optimization (GEO)</li>
  <li>Ecommerce SEO, Keyword Research, and Content Strategy</li>
</ul>
HTML;

    $settings = [
        'banner_title' => 'SEO, AEO, GEO & Meta Ads Insights',
        'banner_text' => 'Evidence-led guides and case studies to help your business get found across Google and AI search.',
        'contact_email' => 'hello@averpeak.com',
        'contact_phone' => '+880 1643-644550 / +880 1751-946662',
        'contact_location' => 'Dhaka & Satkhira, Bangladesh (Working Globally)',

        'ahsan_name' => 'Ahsan Jannat',
        'ahsan_job' => 'SEO · AEO · GEO · Meta Ads',
        'ahsan_bio' => 'Officer of Digital Marketing at HATIL Complex Ltd and B.Sc. CSE graduate with 3+ years of hands-on experience in Technical SEO, AEO, GEO, Meta Ads, and Security-Aware SEO.',
        'ahsan_url' => 'https://ahsan-jannat.netlify.app/',
        'ahsan_linkedin' => 'https://www.linkedin.com/in/ahsan-jannat/',
        'ahsan_facebook' => 'https://web.facebook.com/ahsan.jnat.2024/',
        'ahsan_photo' => '/assets/img/ahsan-jannat.webp',
        'ahsan_expertise' => 'Technical SEO, Answer Engine Optimization (AEO), Generative Engine Optimization (GEO), Local SEO & GBP, Meta Ads & Conversions API, Security-Aware SEO, Schema.org & JSON-LD, Core Web Vitals',
        'ahsan_seo_title' => 'Ahsan Jannat — SEO, AEO, GEO & Meta Ads Specialist | Averpeak',
        'ahsan_meta' => 'Ahsan Jannat is a Dhaka-based SEO, AEO, GEO & Meta Ads specialist with a B.Sc. in Computer Science & Engineering and verified growth case studies.',
        'ahsan_about' => $ahsanAbout,

        'author_name' => 'Siam Samin',
        'author_job' => 'SEO · AEO · GEO · Digital Growth',
        'author_bio' => 'AI SEO, AEO, and GEO consultant based in Bangladesh with 3+ years of experience helping local and international businesses grow search visibility, Map Pack presence, and qualified leads.',
        'author_url' => 'https://siamsamin.com/',
        'author_linkedin' => 'https://www.linkedin.com/in/siamsamin',
        'author_facebook' => 'https://www.facebook.com/siamsamin.me/',
        'author_photo' => '/assets/img/siam-samin.webp',
        'author_expertise' => 'SEO Strategy & Consulting, Answer Engine Optimization (AEO), Generative Engine Optimization (GEO), Technical SEO Audits, On-Page SEO, Local SEO & Google Business Profile, Ecommerce SEO',
        'author_seo_title' => 'Siam Samin — SEO, AEO & GEO Consultant | Averpeak',
        'author_meta' => 'Siam Samin is an AI SEO, AEO & GEO consultant in Bangladesh helping businesses rank on Google, Google Maps, and AI-powered search platforms.',
        'author_about' => $siamAbout,
    ];
    foreach ($settings as $k => $v) {
        seed_set_if_empty($db, $k, $v);
    }

    /* 2. Core site pages (only upgrade untouched draft placeholders) */
    $pagesContent = [
        'about' => [
            'title' => 'About Averpeak',
            'intro' => 'A shared search, AI visibility, and digital acquisition portfolio by Ahsan Jannat and Siam Samin.',
            'seo_title' => 'About Averpeak | Ahsan Jannat & Siam Samin',
            'meta_description' => 'Averpeak brings together Ahsan Jannat and Siam Samin across Technical SEO, AEO, GEO, Local SEO, and Meta Ads.',
            'in_menu' => 1,
            'in_footer' => 1,
            'body' => '<h2>Who we are</h2>'
                . '<p><strong>Averpeak</strong> is the shared portfolio, case-study library, and editorial platform of <strong>Ahsan Jannat</strong> and <strong>Siam Samin</strong>. We work with businesses in Bangladesh and internationally across the full modern search and acquisition stack: Technical SEO, Local SEO, Answer Engine Optimization (AEO), Generative Engine Optimization (GEO), and Meta Ads.</p>'
                . '<h2>How we work together</h2>'
                . '<p>Search no longer ends at ten blue links. Buyers discover brands through Google Search, Google Maps, featured snippets, AI Overviews, ChatGPT, Gemini, Perplexity, and paid social feeds. Rather than treating each channel in isolation, we combine engineering-grade technical SEO (crawlability, Core Web Vitals, JSON-LD schema, site security) with answer-first editorial strategy and measurable paid acquisition.</p>'
                . '<h2>Evidence-led reporting</h2>'
                . '<p>Every case study and guide published on Averpeak is grounded in primary analytics — Google Search Console, Google Analytics 4, Google Business Profile insights, and Meta Ads Manager. Where engagements are newly launched, we state their stage honestly instead of inflating early numbers.</p>'
                . '<div class="stats-row"><div><strong>3+ yrs</strong><br>Hands-on search &amp; growth experience</div><div><strong>SEO · AEO · GEO</strong><br>Google + AI answer visibility</div><div><strong>Primary Data</strong><br>GSC, GA4, GBP &amp; Meta Ads verified</div></div>',
        ],
        'services' => [
            'title' => 'Services',
            'intro' => 'Evidence-led SEO, Answer Engine Optimization, Generative Engine Optimization, Local SEO, and Meta Ads.',
            'seo_title' => 'SEO, AEO, GEO & Meta Ads Services | Averpeak',
            'meta_description' => 'Explore Averpeak services by Ahsan Jannat and Siam Samin: Technical SEO, AEO, GEO, Local SEO, Meta Ads, and Security-Aware SEO.',
            'in_menu' => 1,
            'in_footer' => 1,
            'body' => '<h2>Search Engine Optimization (SEO &amp; Technical SEO)</h2>'
                . '<p>Full technical crawl and indexation audits, Core Web Vitals optimization (LCP, INP, CLS), redirect architecture, internal linking, keyword-to-intent mapping, and product/category page rewrites built for compounding organic growth.</p>'
                . '<h2>Answer Engine Optimization (AEO)</h2>'
                . '<p>Restructuring key pages into clear, direct-answer formats backed by People Also Ask research, FAQPage and HowTo JSON-LD schema, and snippet-ready definitions to capture featured snippets and voice results.</p>'
                . '<h2>Generative Engine Optimization (GEO)</h2>'
                . '<p>Entity clarity, consistent brand signals, citable original data, crawler accessibility, and <code>llms.txt</code> implementation so AI search engines such as ChatGPT, Gemini, Perplexity, and Google AI Overviews understand and cite your business accurately.</p>'
                . '<h2>Local SEO &amp; Google Business Profile</h2>'
                . '<p>Google Business Profile optimization, NAP citation cleanup, location landing pages, LocalBusiness schema, and sustainable review systems to win top-3 Google Map Pack placements and local calls.</p>'
                . '<h2>Meta Ads &amp; Conversion Tracking</h2>'
                . '<p>Full-funnel Facebook and Instagram campaigns (Cold, Warm, Hot), Custom and Lookalike Audiences, creative A/B testing, and Meta Pixel + Conversions API server-side attribution built around cost per lead and ROAS.</p>'
                . '<h2>Security-Aware SEO &amp; Web Infrastructure</h2>'
                . '<p>SSL/HTTPS hygiene, CSP and security headers, malware cleanup, and crawl-safe server configuration so security issues never erase hard-earned organic rankings.</p>'
                . '<h2>How to start</h2>'
                . '<ol class="steps"><li><strong>Discovery &amp; Audit:</strong> Share your website URL and business goals via our <a href="/contact">contact page</a>.</li><li><strong>Prioritised Roadmap:</strong> Receive a technical, content, and AI-visibility action plan ranked by effort and payoff.</li><li><strong>Execution &amp; Reporting:</strong> Implement changes cleanly and measure outcomes in GSC, GA4, and Ads Manager.</li></ol>',
        ],
        'contact' => [
            'title' => 'Contact',
            'intro' => 'Tell us about your website, search goals, or growth campaign.',
            'seo_title' => 'Contact Averpeak | Ahsan Jannat & Siam Samin',
            'meta_description' => 'Get in touch with Ahsan Jannat and Siam Samin at Averpeak for SEO, AEO, GEO, Local SEO, or Meta Ads consulting.',
            'in_menu' => 1,
            'in_footer' => 1,
            'body' => '<p>Use the form below to share your website address, current challenges and target timeline.</p>',
        ],
        'faq' => [
            'title' => 'Frequently Asked Questions',
            'intro' => 'Direct answers on SEO, AEO, GEO, Local SEO, Meta Ads, timelines, and working with Averpeak.',
            'seo_title' => 'FAQ — SEO, AEO, GEO & Meta Ads | Averpeak',
            'meta_description' => 'Answers to common questions about working with Ahsan Jannat and Siam Samin on SEO, AEO, GEO, and Meta Ads.',
            'in_menu' => 0,
            'in_footer' => 1,
            'body' => '<h2>What is the difference between SEO, AEO, and GEO?</h2>'
                . '<p><strong>SEO</strong> helps your pages rank in traditional search engine results. <strong>AEO (Answer Engine Optimization)</strong> formats your content and schema so Google can extract direct answers for featured snippets and People Also Ask boxes. <strong>GEO (Generative Engine Optimization)</strong> strengthens entity clarity, trust signals, and citable proof so AI assistants like ChatGPT, Gemini, Perplexity, and Google AI Overviews cite and recommend your brand.</p>'
                . '<h2>How long does SEO take to show measurable results?</h2>'
                . '<p>Technical crawl and indexing fixes typically begin moving impressions within 2–6 weeks after Google re-crawls the site. Compounding organic traffic and revenue gains generally take 3–6 months, depending on competition, site health, and implementation speed.</p>'
                . '<h2>Do you guarantee #1 Google rankings or ChatGPT citations?</h2>'
                . '<p>No. No ethical specialist controls Google or LLM algorithms. What we guarantee is a transparent, prioritized roadmap, clean technical implementation, and honest reporting tied to Search Console, GA4, and enquiry metrics.</p>'
                . '<h2>Can you combine SEO and Meta Ads?</h2>'
                . '<p>Yes. Meta Ads generate fast creative and conversion feedback within days, while SEO compounds organically over months. Running both together lets high-converting paid angles inform SEO priorities while organic traffic feeds warm retargeting pools.</p>'
                . '<h2>Do you work with international clients outside Bangladesh?</h2>'
                . '<p>Yes. We work remotely with clients in the United Kingdom, Australia, North America, the Middle East, and across Bangladesh.</p>'
                . '<h2>How do we start a project?</h2>'
                . '<p>Send your website URL and goals through the <a href="/contact">Contact page</a>. We review your current crawl health, search footprint, and AI visibility before recommending next steps.</p>',
        ],
        'editorial-policy' => [
            'title' => 'Editorial Policy',
            'intro' => 'How Averpeak researches, verifies, and updates case studies and search guides.',
            'seo_title' => 'Editorial Policy | Averpeak',
            'meta_description' => 'Averpeak editorial standards: primary-source verification, honest stage disclosure, and regular updates.',
            'in_menu' => 0,
            'in_footer' => 1,
            'body' => '<h2>How we write</h2>'
                . '<p>Every article and case study on Averpeak is written around practical execution rather than recycled generic advice. We focus on specific technical mechanisms, measurable search intent, and real implementation sequences.</p>'
                . '<h2>Fact checking &amp; primary sources</h2>'
                . '<p>All performance metrics published in our case studies come directly from primary analytics tools — Google Search Console, Google Analytics 4, Google Business Profile, or Meta Ads Manager — with time periods and scopes stated clearly. When an engagement is active and still early, we explicitly note that final outcomes are pending.</p>'
                . '<h2>Updates and corrections</h2>'
                . '<p>Search algorithms, schema specifications, and ad attribution standards evolve continuously. We review published guides when major platform changes land and correct any outdated guidance promptly.</p>',
        ],
        'privacy-policy' => [
            'title' => 'Privacy Policy',
            'intro' => 'How Averpeak collects, uses, and protects information submitted on this website.',
            'seo_title' => 'Privacy Policy | Averpeak',
            'meta_description' => 'Privacy information for visitors and enquiries on Averpeak.',
            'in_menu' => 0,
            'in_footer' => 1,
            'body' => '<h2>What we collect</h2>'
                . '<p>If you submit the contact form, we store your name, email address, subject, and message, along with a one-way cryptographic hash of your IP address used solely for spam and rate-limit protection. We use this information only to respond to your enquiry.</p>'
                . '<h2>Cookies and third parties</h2>'
                . '<p>Public visitors receive no third-party advertising trackers. Search and category filters run locally against site content. The private admin area uses a single essential session cookie. Typefaces load from Google Fonts, and the hosting server maintains standard operational access logs.</p>'
                . '<h2>Retention &amp; your choices</h2>'
                . '<p>Contact messages are retained only as long as needed for active correspondence or project records. Email <a href="mailto:hello@averpeak.com">hello@averpeak.com</a> at any time to request access to or deletion of any message you submitted.</p>',
        ],
        'terms' => [
            'title' => 'Terms and Disclaimer',
            'intro' => 'Terms of use for Averpeak content and standard consulting disclaimers.',
            'seo_title' => 'Terms and Disclaimer | Averpeak',
            'meta_description' => 'Terms of use and results disclaimer for Averpeak.',
            'in_menu' => 0,
            'in_footer' => 1,
            'body' => '<h2>Using this website</h2>'
                . '<p>All articles, technical checklists, and case study write-ups on Averpeak are provided for informational and educational purposes. You may reference or link to our work with proper attribution.</p>'
                . '<h2>Results disclaimer</h2>'
                . '<p>Case studies reflect real historical or in-progress engagements under specific market, budget, and competitive conditions. Search rankings, AI citations, traffic, and advertising ROAS depend on many factors outside any consultant\'s sole control and cannot be guaranteed identically for every business.</p>',
        ],
    ];

    $selPage = $db->prepare('SELECT id, status, body FROM pages WHERE slug=?');
    $insPage = $db->prepare('INSERT INTO pages (slug, title, intro, body, seo_title, meta_description, status, in_menu, in_footer, sort_order, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    $updPage = $db->prepare('UPDATE pages SET title=?, intro=?, body=?, seo_title=?, meta_description=?, status=?, in_menu=?, in_footer=?, updated_at=? WHERE id=?');

    $order = 1;
    foreach ($pagesContent as $slug => $p) {
        $selPage->execute([$slug]);
        $row = $selPage->fetch();
        if (!$row) {
            if ($pagesSeeded) { $order++; continue; } // deleted on purpose: stay deleted
            $insPage->execute([$slug, $p['title'], $p['intro'], $p['body'], $p['seo_title'], $p['meta_description'], 'published', $p['in_menu'], $p['in_footer'], $order, $now]);
        } else {
            $bodyStr = (string)($row['body'] ?? '');
            $isPlaceholder = ($row['status'] === 'draft') && (
                strpos($bodyStr, '[Add your') !== false ||
                ($slug === 'contact' && trim($bodyStr) === '')
            );
            if ($isPlaceholder) {
                $updPage->execute([$p['title'], $p['intro'], $p['body'], $p['seo_title'], $p['meta_description'], 'published', $p['in_menu'], $p['in_footer'], $now, $row['id']]);
            }
        }
        $order++;
    }

    if (!$pagesSeeded) $db->prepare('INSERT INTO settings (k, v) VALUES (?, ?)')->execute(['seed_pages_v1', '1']);
    seed_averpeak_posts($db);

    /* 3. Seed verified Case Studies once (never re-inserts if admin already curated/deleted after seed_cs_v1) */
    $flagSt = $db->prepare('SELECT v FROM settings WHERE k=?');
    $flagSt->execute(['seed_cs_v1']);
    if ($flagSt->fetchColumn() === '1') {
        return;
    }

    $cats = seed_cat_map($db);
    $catId = function (string $slug) use ($cats): ?int {
        return $cats[$slug] ?? ($cats['seo'] ?? null);
    };

    $cases = [
        [
            'title' => 'In-House SEO for a Furniture & Home Goods Brand: 76% Page-1 Rankings',
            'slug' => 'furniture-ecommerce-in-house-seo',
            'summary' => 'In-house technical SEO, on-page rewrites, a dedicated blog content engine, and Meta Ads restructuring took a Bangladesh furniture e-commerce brand to 76% of 372 tracked keywords on page 1 and 253K 3-month organic clicks.',
            'category_slug' => 'seo',
            'lead_specialist' => 'ahsan',
            'collaborators' => '',
            'industry' => 'Furniture & Home Goods E-commerce',
            'duration' => 'Ongoing (Feb – Jun 2026 checkpoint)',
            'project_date' => 'Feb 2026 – Present',
            'services' => 'In-House SEO, Technical SEO, Content Strategy, Meta Ads',
            'hero_image' => '/assets/img/case-studies/hatil-search-overview.webp',
            'hero_image_alt' => 'Google Search Console site-wide performance showing 253K organic clicks and 4.73M impressions over 3 months',
            'card_image' => '/assets/img/case-studies/hatil-search-overview.webp',
            'card_image_alt' => 'Google Search Console 3-month overview showing 253K clicks and 4.73M impressions',
            'metrics' => [
                ['label' => 'Page-1 Rankings', 'value' => '76%', 'context' => 'Of 372 tracked keywords', 'period' => 'Feb–Jun 2026', 'source' => 'Rank Tracker', 'show_on_card' => true],
                ['label' => 'Organic Clicks', 'value' => '253K', 'context' => '4.73M impressions · 5.4% CTR', 'period' => 'Trailing 3 months', 'source' => 'Google Search Console', 'show_on_card' => false],
                ['label' => 'Keywords at #1', 'value' => '82', 'context' => '46% in Top 3 positions', 'period' => 'Jun 29, 2026', 'source' => 'Rank Tracker', 'show_on_card' => false],
                ['label' => 'Meta Post Engagements', 'value' => '162,711', 'context' => '$0.004 cost / engagement ($573.15 spend)', 'period' => '30d rolling', 'source' => 'Meta Ads Manager', 'show_on_card' => false],
            ],
            'challenge' => "When baseline tracking started in February 2026, the brand had strong offline recognition in Bangladesh but an underperforming search footprint.\n\n- Most of the 372 tracked keywords were either \"Not in Top 100\" or stuck on page 2+.\n- High-intent product queries such as \"computer table design\" and \"modular kitchen cabinet\" had zero page-1 visibility.\n- The blog/content section was not yet structured as an independent acquisition channel.\n- Meta Ads lacked structured audience segmentation and creative testing discipline.",
            'objectives' => "- Establish an honest, full-catalog keyword baseline across 372 commercial and product terms.\n- Fix technical and on-page foundations on product and category pages before scaling content.\n- Build the blog into a self-sustaining organic traffic engine.\n- Restructure Meta Ads to pair warm organic audiences with disciplined creative testing.",
            'strategy' => "The program was deliberately sequenced so each layer compounded the next:\n\n- **Feb 15, 2026:** Baseline tracking established across 372 target keywords.\n- **Feb 28 – Mar 15:** Technical and on-page fixes landed across core category and product templates.\n- **Apr 15:** Blog content program scaled as a dedicated acquisition channel.\n- **Jun 3:** Meta Ads restructured around audience and creative testing discipline.\n- **Jun 29:** Checkpoint reporting across all 372 keywords, wins and misses included.",
            'implementation' => "Technical and on-page fixes were executed first because thin, unstructured product pages cannot be rescued by publishing volume alone. Once Google had clean crawlable templates and internal linking, the blog engine was scaled to capture informational and comparison demand (contributing 15.5K clicks and 1.29M impressions in 3 months). Meta Ads were restructured last so paid campaigns could retarget warm site visitors and product viewers rather than starting completely cold.",
            'results' => "Across all 372 tracked keywords (including ~21 \"interior design\" variations that did not crack the top 100 and a small set that declined), **76% reached page 1**, **46% reached the top 3**, and **82 ranked #1** by June 29, 2026.\n\nSite-wide Google Search Console performance over the trailing 3 months recorded **253K organic clicks**, **4.73M impressions**, **5.4% average CTR**, and **5.2 average position**.",
            'takeaways' => "- Fix product and category page structure before scaling a blog content program.\n- Track the full keyword universe (372 terms) rather than cherry-picking 5 wins.\n- Pair organic growth with paid social so organic traffic lowers retargeting costs.",
            'blocks' => [
                [
                    'id' => 'blk_table_kw',
                    'type' => 'table',
                    'payload' => [
                        'caption' => 'Sample keyword ranking progression (Baseline Feb 15 -> Jun 29, 2026)',
                        'headers' => ['Keyword', 'Before', 'After (Jun 29, 2026)'],
                        'rows' => [
                            ['computer table design', 'Not in Top 100', '#1'],
                            ['modular kitchen cabinet', 'Not in Top 100', '#1'],
                            ['Modern mini cabinet design', 'Not in Top 10', '#1'],
                            ['almirah design bd', 'Not in Top 10', '#3'],
                            ['chair price', 'Not in Top 10', '#3'],
                            ['steel almirah design in bangladesh', 'Not in Top 100', '#3'],
                            ['bed mattress', 'Not in Top 100', '#4'],
                            ['bookshelf design', 'Not in Top 100', '#5'],
                            ['modern chair design', 'Not in Top 100', '#5'],
                            ['mattress price', 'Not in Top 100', '#8'],
                        ],
                    ],
                ],
                [
                    'id' => 'blk_gallery_proof',
                    'type' => 'gallery',
                    'payload' => [
                        'items' => [
                            ['src' => '/assets/img/case-studies/hatil-search-overview.webp', 'alt' => 'Google Search Console site-wide 3-month performance', 'caption' => 'Search Console — Site-Wide (253K clicks, 4.73M impressions)'],
                            ['src' => '/assets/img/case-studies/hatil-blog-performance.webp', 'alt' => 'Google Search Console blog section performance', 'caption' => 'Search Console — Blog Section (15.5K clicks, 1.29M impressions)'],
                            ['src' => '/assets/img/case-studies/hatil-meta-ads-performance.webp', 'alt' => 'Meta Ads Manager performance showing 162,711 engagements', 'caption' => 'Meta Ads Manager — 162,711 Post Engagements at $0.004'],
                        ],
                    ],
                ],
            ],
            'is_featured' => 1,
            'is_homepage_featured' => 1,
            'display_order' => 1,
            'seo_title' => 'In-House SEO Case Study: 76% Page-1 Rankings | Averpeak',
            'meta_description' => 'In-house SEO for a Bangladesh furniture e-commerce brand: 76% of 372 keywords on page 1 and 253K 3-month organic clicks verified in Search Console.',
        ],
        [
            'title' => 'E-Commerce Technical SEO: +230% Organic Traffic in 90 Days',
            'slug' => 'ecommerce-technical-seo',
            'summary' => 'Eliminating 400+ crawl errors, cutting LCP from 6.2s to 2.1s, and implementing Product, Breadcrumb, and FAQ schema lifted average position from #42 to #11 and grew organic traffic by 230% in 90 days.',
            'category_slug' => 'technical-seo',
            'lead_specialist' => 'ahsan',
            'collaborators' => '',
            'industry' => 'E-commerce (Bangladesh)',
            'duration' => '90 Days',
            'project_date' => '90-Day Sprint',
            'services' => 'Technical SEO, Core Web Vitals, On-Page SEO, Schema Markup',
            'hero_image' => '',
            'hero_image_alt' => '',
            'card_image' => '',
            'card_image_alt' => '',
            'metrics' => [
                ['label' => 'Organic Traffic Growth', 'value' => '+230%', 'context' => 'From near-zero baseline', 'period' => '90 Days', 'source' => 'GA4 / GSC', 'show_on_card' => true],
                ['label' => 'New Top-10 Keywords', 'value' => '180+', 'context' => 'Up from ~0', 'period' => '90 Days', 'source' => 'Rank Tracking', 'show_on_card' => false],
                ['label' => 'Average Position', 'value' => '#42 → #11', 'context' => 'Site-wide search average', 'period' => '90 Days', 'source' => 'Search Console', 'show_on_card' => false],
                ['label' => 'Largest Contentful Paint', 'value' => '6.2s → 2.1s', 'context' => '400+ crawl errors resolved', 'period' => '90 Days', 'source' => 'Core Web Vitals', 'show_on_card' => false],
            ],
            'challenge' => "- Severe technical debt with 400+ crawl errors and broken redirect chains blocking Googlebot.\n- Slow mobile loading speeds (6.2s LCP), scoring poorly under Core Web Vitals.\n- Almost all organic visits came from branded queries due to thin product descriptions and zero structured data.",
            'objectives' => "- Restore 100% clean crawlability across indexable product and category URLs.\n- Bring Largest Contentful Paint (LCP) below Google's 2.5s \"Good\" threshold.\n- Map commercial keywords to category and product pages and deploy valid rich-result schema.",
            'strategy' => "Crawl errors and redirect chains were resolved first so Googlebot could consistently reach every commercial URL. Core Web Vitals optimization came second to eliminate page-experience friction, followed by product/category keyword mapping, internal link restructuring across 200+ pages, and structured data.",
            'implementation' => "- Ran full Screaming Frog crawl and fixed all 4xx errors and multi-hop redirect chains.\n- Reduced LCP from 6.2s to 2.1s via asset optimization and critical rendering fixes.\n- Rewrote product and category copy around buyer search intent.\n- Implemented Product, BreadcrumbList, and FAQPage JSON-LD schema.\n- Rebuilt internal linking across 200+ pages to distribute authority to revenue pages.",
            'results' => "Within 90 days, organic traffic increased by **230%**, average search position improved from **#42 to #11**, crawl errors dropped from **400+ to 0**, and **180+ keywords** entered the top 10.",
            'takeaways' => "- Fix crawlability and redirect chains before investing in new content.\n- Treat Core Web Vitals as a competitive ranking and conversion requirement.\n- Layer schema markup and internal linking onto a clean technical base.",
            'blocks' => [
                [
                    'id' => 'blk_comp_lcp',
                    'type' => 'comparison',
                    'payload' => [
                        'before_label' => 'Before (Baseline)',
                        'before_value' => '6.2s LCP · 400+ Errors',
                        'after_label' => 'After (90 Days)',
                        'after_value' => '2.1s LCP · 0 Errors',
                        'explanation' => 'Restoring crawl access and bringing LCP under 2.5s unlocked rankings across 180+ commercial terms.',
                    ],
                ],
                [
                    'id' => 'blk_tbl_tech',
                    'type' => 'table',
                    'payload' => [
                        'caption' => '90-Day Technical SEO Before & After',
                        'headers' => ['Metric', 'Before', 'After'],
                        'rows' => [
                            ['Avg. Search Position', '42', '11'],
                            ['Crawl Errors', '400+', '0'],
                            ['LCP (Largest Contentful Paint)', '6.2s', '2.1s'],
                            ['Keywords in Top 10', '~0', '180+'],
                        ],
                    ],
                ],
            ],
            'is_featured' => 0,
            'is_homepage_featured' => 1,
            'display_order' => 2,
            'seo_title' => 'E-Commerce Technical SEO Case Study: +230% Traffic | Averpeak',
            'meta_description' => 'How fixing 400+ crawl errors, cutting LCP from 6.2s to 2.1s, and schema markup drove +230% organic traffic in 90 days.',
        ],
        [
            'title' => 'Local SEO: #1 Google Map Pack Ranking in 60 Days',
            'slug' => 'local-seo-map-pack',
            'summary' => 'Google Business Profile optimization, NAP citation cleanup across 40+ directories, and a structured review engine took a Dhaka local service business from invisible to #1 in the Google Map Pack with +150% local leads.',
            'category_slug' => 'local-seo',
            'lead_specialist' => 'ahsan',
            'collaborators' => '',
            'industry' => 'Local Service Business (Dhaka)',
            'duration' => '60 Days',
            'project_date' => '60-Day Campaign',
            'services' => 'Local SEO, Google Business Profile, Citation Cleanup, Review Strategy',
            'hero_image' => '',
            'hero_image_alt' => '',
            'card_image' => '',
            'card_image_alt' => '',
            'metrics' => [
                ['label' => 'Map Pack Ranking', 'value' => '#1', 'context' => 'Core local service keywords', 'period' => '60 Days', 'source' => 'Google Maps', 'show_on_card' => true],
                ['label' => 'Local Lead Increase', 'value' => '+150%', 'context' => 'Calls & local enquiries', 'period' => '60 Days', 'source' => 'GBP Insights', 'show_on_card' => false],
                ['label' => 'GBP Profile Views', 'value' => '+320%', 'context' => 'Discovery & Maps views', 'period' => '60 Days', 'source' => 'GBP Insights', 'show_on_card' => false],
                ['label' => 'Verified Reviews', 'value' => '47 (4.8★)', 'context' => 'Up from 3 reviews', 'period' => '60 Days', 'source' => 'Google Business Profile', 'show_on_card' => false],
            ],
            'challenge' => "- No optimized Google Business Profile presence for high-intent Dhaka local queries.\n- Conflicting Name, Address, and Phone (NAP) listings across online directories.\n- Only 3 total customer reviews and no ongoing review workflow.",
            'objectives' => "- Break into the Google Map Pack top 3 — and capture #1 — for primary local service keywords.\n- Eliminate conflicting directory citations undermining location trust.\n- Build a steady, compliant flow of recent customer reviews.",
            'strategy' => "Google Business Profile optimization came first as the highest-leverage driver for the 3-pack. Directory NAP cleanup followed immediately to remove conflicting location signals, paired with local service landing pages, LocalBusiness schema, and a consistent post-service review workflow.",
            'implementation' => "- Rebuilt GBP categories, services, descriptions, geotagged photos, and weekly posts.\n- Audited and standardized NAP citations across 40+ local and industry directories.\n- Implemented a repeatable review request workflow growing reviews from 3 to 47 (4.8★).\n- Added LocalBusiness JSON-LD with accurate geo-coordinates and local keyword targeting.",
            'results' => "Within 60 days, the business reached **#1 in the Google Map Pack** for core local queries, lifted **local leads by 150%**, increased **GBP profile views by 320%**, and grew reviews from **3 to 47 (4.8★)**.",
            'takeaways' => "- GBP completeness and category precision move Map Pack visibility fastest.\n- NAP cleanup removes silent trust penalties across directories.\n- Review recency and steady velocity outperform one-time review bursts.",
            'blocks' => [
                [
                    'id' => 'blk_tbl_local',
                    'type' => 'table',
                    'payload' => [
                        'caption' => '60-Day Local SEO & Google Business Profile Progression',
                        'headers' => ['Metric', 'Before', 'After (60 Days)'],
                        'rows' => [
                            ['Map Pack Ranking', 'Not Ranked', '#1'],
                            ['Customer Reviews', '3', '47 (4.8★)'],
                            ['GBP Profile Views', 'Baseline', '+320%'],
                            ['Local Leads', 'Baseline', '+150%'],
                        ],
                    ],
                ],
            ],
            'is_featured' => 0,
            'is_homepage_featured' => 1,
            'display_order' => 3,
            'seo_title' => 'Local SEO Case Study: #1 Google Map Pack in 60 Days | Averpeak',
            'meta_description' => 'How GBP optimization, 40+ citation cleanups, and a review system drove #1 Map Pack rankings and +150% local leads in 60 days.',
        ],
        [
            'title' => 'AEO Optimization: 8 Featured Snippets Captured in 45 Days',
            'slug' => 'aeo-featured-snippets',
            'summary' => 'Restructuring 20 existing articles into direct-answer formats with People Also Ask mapping and FAQPage schema won 8 featured snippets, 30+ PAA placements, and +120% search visibility in 45 days.',
            'category_slug' => 'aeo',
            'lead_specialist' => 'ahsan',
            'collaborators' => '',
            'industry' => 'News & Content Publisher',
            'duration' => '45 Days',
            'project_date' => '45-Day Sprint',
            'services' => 'Answer Engine Optimization (AEO), Featured Snippets, FAQ Schema',
            'hero_image' => '',
            'hero_image_alt' => '',
            'card_image' => '',
            'card_image_alt' => '',
            'metrics' => [
                ['label' => 'Featured Snippets Won', 'value' => '8', 'context' => 'Up from 0', 'period' => '45 Days', 'source' => 'Ahrefs / SERP Tracking', 'show_on_card' => true],
                ['label' => 'Search Visibility', 'value' => '+120%', 'context' => 'Without additional link building', 'period' => '45 Days', 'source' => 'GSC / Ahrefs', 'show_on_card' => false],
                ['label' => 'PAA Placements', 'value' => '30+', 'context' => 'People Also Ask boxes', 'period' => '45 Days', 'source' => 'SERP Tracking', 'show_on_card' => false],
                ['label' => 'CTR Improvement', 'value' => '+45%', 'context' => 'Across restructured articles', 'period' => '45 Days', 'source' => 'Google Search Console', 'show_on_card' => false],
            ],
            'challenge' => "- Strong editorial content with zero featured snippet ownership.\n- Direct answers were buried mid-paragraph instead of structured for extraction.\n- Missing FAQPage / Q&A schema and unaligned conversational headings.",
            'objectives' => "- Identify pages already ranking in positions 1–10 where snippet capture was achievable.\n- Restructure answers into concise 40–60 word self-contained blocks.\n- Expand visibility into People Also Ask (PAA) boxes and improve organic CTR.",
            'strategy' => "Because Google extracts featured snippets primarily from pages already ranking top 5–10, opportunity analysis came first. Twenty high-potential articles were rewritten with answer-first intros, matched to exact PAA question phrasing, and reinforced with FAQPage and HowTo schema.",
            'implementation' => "- Conducted featured snippet gap analysis in Ahrefs across top-10 ranking URLs.\n- Rewrote 20 articles to place a crisp 40–60 word direct answer immediately under question headings.\n- Mapped topic-cluster PAA questions and added structured FAQ sections.\n- Deployed validated FAQPage and Q&A JSON-LD schema.",
            'results' => "Within 45 days, the publisher captured **8 featured snippets**, earned **30+ People Also Ask placements**, lifted **search visibility by 120%**, and improved **CTR by 45%** without adding new backlinks.",
            'takeaways' => "- Prioritize pages already ranking in the top 5–10 for fast snippet wins.\n- Lead every answer section with a self-contained 40–60 word definition or step list.\n- Schema supports clean answer structure — it does not replace it.",
            'blocks' => [
                [
                    'id' => 'blk_tbl_aeo',
                    'type' => 'table',
                    'payload' => [
                        'caption' => '45-Day Answer Engine Optimization Outcomes',
                        'headers' => ['Metric', 'Before', 'After (45 Days)'],
                        'rows' => [
                            ['Featured Snippets', '0', '8'],
                            ['PAA Placements', '0', '30+'],
                            ['Search Visibility', 'Baseline', '+120%'],
                            ['Click-Through Rate (CTR)', 'Baseline', '+45%'],
                        ],
                    ],
                ],
            ],
            'is_featured' => 0,
            'is_homepage_featured' => 1,
            'display_order' => 4,
            'seo_title' => 'AEO Case Study: 8 Featured Snippets in 45 Days | Averpeak',
            'meta_description' => 'How direct-answer content restructuring, PAA mapping, and FAQ schema captured 8 featured snippets and +120% visibility in 45 days.',
        ],
        [
            'title' => 'Meta Ads Campaign: 4.2x ROAS (Up From 1.1x) in 60 Days',
            'slug' => 'meta-ads-roas',
            'summary' => 'Rebuilding a single-campaign fashion e-commerce ad account into a Cold/Warm/Hot funnel with Conversions API and 12 tested creative variants lifted ROAS from 1.1x to 4.2x and cut CPA by 38% in 60 days.',
            'category_slug' => 'meta-ads',
            'lead_specialist' => 'ahsan',
            'collaborators' => '',
            'industry' => 'Fashion E-commerce',
            'duration' => '60 Days',
            'project_date' => '60-Day Campaign',
            'services' => 'Meta Ads, Funnel Architecture, Conversions API, Creative Testing',
            'hero_image' => '',
            'hero_image_alt' => '',
            'card_image' => '',
            'card_image_alt' => '',
            'metrics' => [
                ['label' => 'Blended ROAS', 'value' => '4.2x', 'context' => 'Up from 1.1x break-even', 'period' => '60 Days', 'source' => 'Meta Ads Manager', 'show_on_card' => true],
                ['label' => 'Retargeting ROAS', 'value' => '7.8x', 'context' => 'Warm visitors & past engagers', 'period' => '60 Days', 'source' => 'Meta Ads Manager', 'show_on_card' => false],
                ['label' => 'Cost per Purchase', 'value' => '-38%', 'context' => 'Efficiency improvement', 'period' => '60 Days', 'source' => 'Meta Ads Manager', 'show_on_card' => false],
                ['label' => 'Paid Social Revenue', 'value' => '+180%', 'context' => 'Attributed sales growth', 'period' => '60 Days', 'source' => 'Meta Ads Manager', 'show_on_card' => false],
            ],
            'challenge' => "- Single undifferentiated campaign targeting all users at 1.1x ROAS (break-even).\n- Zero retargeting structure, losing warm site visitors and product viewers.\n- One untested creative format and browser-only Pixel attribution missing iOS/ad-blocker conversions.",
            'objectives' => "- Separate cold prospecting from warm and hot retargeting budgets.\n- Restore accurate server-side conversion tracking via Meta Conversions API.\n- Test distinct creative angles to lower cost per purchase and scale profitable revenue.",
            'strategy' => "Funnel architecture came first because cold and warm audiences convert at completely different rates. Custom and Lookalike Audiences gave each stage clean pools, Conversions API eliminated signal loss, and 12 distinct creative variants gave the algorithm meaningful options to optimize.",
            'implementation' => "- Rebuilt account into Cold Awareness → Warm Engagement → Hot Conversion stages.\n- Created Custom Audiences (site visitors, video viewers, past buyers) and top-5% purchaser Lookalikes.\n- A/B tested 12 creative variants across video, carousel, and single-image hooks.\n- Deployed Meta Conversions API alongside the Pixel for server-side attribution.",
            'results' => "Within 60 days, blended ROAS climbed from **1.1x to 4.2x**, retargeting achieved **7.8x ROAS**, cost per purchase dropped **38%**, and paid social revenue increased **180%**.",
            'takeaways' => "- Segment campaigns by funnel temperature before increasing ad spend.\n- Always pair browser Pixel with server-side Conversions API.\n- Test genuinely different creative hooks rather than minor variations.",
            'blocks' => [
                [
                    'id' => 'blk_comp_roas',
                    'type' => 'comparison',
                    'payload' => [
                        'before_label' => 'Before Restructure',
                        'before_value' => '1.1x Blended ROAS',
                        'after_label' => 'After 60 Days',
                        'after_value' => '4.2x Blended · 7.8x Retargeting',
                        'explanation' => 'Cold/Warm/Hot funnel separation, Conversions API, and 12 creative tests cut CPA by 38%.',
                    ],
                ],
                [
                    'id' => 'blk_tbl_meta',
                    'type' => 'table',
                    'payload' => [
                        'caption' => '60-Day Meta Ads Performance Summary',
                        'headers' => ['Metric', 'Before', 'After (60 Days)'],
                        'rows' => [
                            ['Blended ROAS', '1.1x', '4.2x'],
                            ['Retargeting ROAS', '—', '7.8x'],
                            ['Cost per Purchase', 'Baseline', '-38%'],
                            ['Paid Social Revenue', 'Baseline', '+180%'],
                        ],
                    ],
                ],
            ],
            'is_featured' => 0,
            'is_homepage_featured' => 1,
            'display_order' => 5,
            'seo_title' => 'Meta Ads Case Study: 4.2x ROAS in 60 Days | Averpeak',
            'meta_description' => 'How funnel restructuring, Conversions API, and 12 creative tests took a fashion e-commerce brand from 1.1x to 4.2x Meta Ads ROAS.',
        ],
        [
            'title' => 'Migration & Education: 5.08K Clicks & 205K Impressions',
            'slug' => 'migration-education-agency-organic-seo',
            'summary' => 'A 9-month integrated SEO engagement (May 2025 – Feb 2026) for an Australian migration and education consultancy: 5.08K organic clicks, 205K impressions, 343 organic positions, 94% Semrush site health, and passed desktop Core Web Vitals.',
            'category_slug' => 'seo',
            'lead_specialist' => 'siam',
            'collaborators' => '',
            'industry' => 'Migration & Education Consulting (Sydney / Parramatta)',
            'duration' => '9 Months (May 2025 – Feb 2026)',
            'project_date' => 'May 2025 – February 2026',
            'services' => 'Demand & Strategy, Technical SEO, On-Page SEO, Content Development, Website Design & Build, Local SEO',
            'hero_image' => '/assets/img/case-studies/siam-migration-gsc.jpg',
            'hero_image_alt' => 'Google Search Console 3-month performance showing 5.08K clicks, 205K impressions, 2.5% CTR, and 9.6 average position',
            'card_image' => '/assets/img/case-studies/siam-migration-gsc.jpg',
            'card_image_alt' => 'Google Search Console performance screenshot for Siam Samin Migration & Education SEO case study',
            'metrics' => [
                ['label' => 'Organic Search Clicks', 'value' => '5.08K', 'context' => 'Google Search Console (Sep–Nov 2025)', 'period' => '3-Month Checkpoint', 'source' => 'Google Search Console', 'show_on_card' => true],
                ['label' => 'Search Impressions', 'value' => '205K', 'context' => '2.5% Avg CTR · 9.6 Avg Position', 'period' => 'Sep–Nov 2025', 'source' => 'Google Search Console', 'show_on_card' => false],
                ['label' => 'Organic Search Positions', 'value' => '343', 'context' => 'Non-brand Sydney & Parramatta service queries', 'period' => 'Semrush Snapshot', 'source' => 'Semrush Organic Research', 'show_on_card' => false],
                ['label' => 'Site Health Score', 'value' => '94%', 'context' => '0 Errors · 97% AI Search Health (66 pages crawled)', 'period' => '13 Jan 2026 Audit', 'source' => 'Semrush Site Audit', 'show_on_card' => false],
            ],
            'challenge' => "The migration and education consultancy needed stronger organic visibility across high-intent Sydney and Parramatta service queries without relying solely on paid acquisition. Key gaps included thin service pages, limited internal linking, and unaddressed technical crawl warnings.",
            'objectives' => "- Build page-1 Google Search visibility for core Australian education consultant and migration agent queries.\n- Strengthen technical crawlability, HTTPS, structured markup, and desktop Core Web Vitals.\n- Align service pages and local authority signals with prospective student and visa applicant intent.",
            'strategy' => "A nine-month integrated SEO engagement (May 2025 – February 2026) combining demand & keyword-intent mapping, technical audit remediation, service-page redesign, content development, and Google Business Profile / local authority signals.",
            'implementation' => "- **Demand & Strategy:** Mapped high-intent commercial keywords across Sydney and Parramatta education and migration services.\n- **Technical & On-Page SEO:** Audited 66 pages in Semrush (reaching 94% Site Health with 0 errors and 97% AI Search Health), fixed titles, headings, and internal links.\n- **Content & UX Build:** Rebuilt service-page layouts and content architecture for clarity and conversion.\n- **Authority & Local SEO:** Strengthened off-page citations and Google Business Profile discovery.",
            'results' => "At the Sep–Nov 2025 Google Search Console checkpoint, the site recorded **5.08K organic clicks** and **205K search impressions** (2.5% CTR, 9.6 average position). Semrush tracked **343 organic search positions** including page-1 ranks for `education consultant sydney` (#4), `education consultancy` (#5), `migration agent in parramatta` (#5), and `free migration consultation` (#8). Semrush Site Audit scored **94% Site Health** (0 errors, 100% HTTPS, 100% Markup, 98% Crawlability) and desktop Core Web Vitals **Passed** (LCP 1.9 s, INP 63 ms, CLS 0.05).",
            'takeaways' => "- Pair technical health (0 crawl errors, 100% markup & HTTPS) with city-specific commercial service pages to win page-1 positions.\n- Watch field metrics alongside tool scores: desktop Core Web Vitals passed while TTFB (1.2 s) flagged an amber server-response optimization opportunity.\n- Use a 90-day Diagnose -> Build -> Evaluate cadence to compound rankings and qualified enquiries.",
            'blocks' => [
                [
                    'id' => 'blk_tbl_siam_mig_kw',
                    'type' => 'table',
                    'payload' => [
                        'caption' => 'Page-1 Non-Brand Service Queries (Semrush Organic Research)',
                        'headers' => ['Search Query', 'Position'],
                        'rows' => [
                            ['education consultant sydney', '#4'],
                            ['education consultancy', '#5'],
                            ['migration agent in parramatta', '#5'],
                            ['education consultants', '#5'],
                            ['education consultant in sydney', '#6'],
                            ['free migration consultation', '#8'],
                            ['migration agent sydney free consultation', '#9'],
                            ['migration agent parramatta', '#9'],
                        ],
                    ],
                ],
                [
                    'id' => 'blk_img_siam_audit',
                    'type' => 'image',
                    'payload' => [
                        'src' => '/assets/img/case-studies/siam-migration-semrush-audit.jpg',
                        'alt' => 'Semrush Site Audit showing 94% Site Health, 0 Errors, 97% AI Search Health, and 66 crawled pages',
                        'caption' => 'Semrush mobile crawl (13 Jan 2026): 94% Site Health, 0 Errors, and 97% AI Search Health (ChatGPT-User, OAI-SearchBot, Googlebot all green).',
                        'credit' => 'Semrush Site Audit',
                    ],
                ],
                [
                    'id' => 'blk_gal_siam_tech',
                    'type' => 'gallery',
                    'payload' => [
                        'items' => [
                            [
                                'src' => '/assets/img/case-studies/siam-migration-thematic.jpg',
                                'alt' => 'Semrush Thematic Reports: Crawlability 98%, HTTPS 100%, Site Performance 100%, Internal Linking 90%, Markup 100%',
                                'caption' => 'Semrush Thematic Reports: Crawlability 98%, HTTPS 100%, Performance 100%, Internal Linking 90%, Markup 100%.',
                            ],
                            [
                                'src' => '/assets/img/case-studies/siam-migration-cwv.jpg',
                                'alt' => 'Google PageSpeed Insights Chrome UX Report showing Core Web Vitals Passed: LCP 1.9 s, INP 63 ms, CLS 0.05',
                                'caption' => 'Desktop Core Web Vitals Passed (28-day CrUX): LCP 1.9 s, INP 63 ms, CLS 0.05 (TTFB 1.2 s flagged amber).',
                            ],
                        ],
                    ],
                ],
            ],
            'is_featured' => 1,
            'is_homepage_featured' => 1,
            'display_order' => 2,
            'seo_title' => 'Migration & Education SEO Case Study: 5.08K Clicks & 205K Impressions | Averpeak',
            'meta_description' => 'How Siam Samin grew organic visibility for a Sydney/Parramatta migration & education consultancy: 5.08K clicks, 205K impressions, 343 keywords, and 94% site health.',
        ],
        [
            'title' => 'Aesthetic Clinic: +180% Local Traffic & Top 3 Map Pack',
            'slug' => 'aesthetic-clinic-local-seo',
            'summary' => 'Google Business Profile optimization, local SEO, and dedicated treatment pages drove +180% local traffic growth, Top 3 Local Pack rankings, and 170+ consultation calls.',
            'category_slug' => 'local-seo',
            'lead_specialist' => 'siam',
            'collaborators' => '',
            'industry' => 'Healthcare / Aesthetic Clinic',
            'duration' => 'Local Growth Campaign',
            'project_date' => 'Verified Case Study',
            'services' => 'Local SEO, Google Business Profile, Treatment Page Optimization',
            'hero_image' => '',
            'hero_image_alt' => '',
            'card_image' => '',
            'card_image_alt' => '',
            'metrics' => [
                ['label' => 'Local Traffic Growth', 'value' => '+180%', 'context' => 'High-intent local treatment searches', 'period' => 'Campaign', 'source' => 'siamsamin.com case study', 'show_on_card' => true],
                ['label' => 'Consultation Calls', 'value' => '170+', 'context' => 'Direct patient enquiries', 'period' => 'Campaign', 'source' => 'siamsamin.com case study', 'show_on_card' => false],
                ['label' => 'Google Maps Visibility', 'value' => 'Top 3', 'context' => 'Local Pack placements', 'period' => 'Campaign', 'source' => 'siamsamin.com case study', 'show_on_card' => false],
            ],
            'challenge' => "Prospective patients searching for specific aesthetic treatments nearby were discovering competing clinics first in Google Search and Google Maps.",
            'objectives' => "- Break into the Google Maps Top 3 Local Pack for high-intent aesthetic treatments.\n- Optimize location and treatment landing pages to increase phone consultations.",
            'strategy' => "Focused on Google Business Profile completeness and category relevance alongside treatment-specific on-page SEO for local patient intent.",
            'implementation' => "- Optimized Google Business Profile services, categories, imagery, and local signals.\n- Built and refined treatment and location pages targeting consultation-ready keywords.",
            'results' => "The clinic achieved **+180% local traffic growth**, **Top 3 Local Pack visibility**, and **170+ consultation calls**.",
            'takeaways' => "- Dedicated treatment + location pages reinforce Google Maps relevance for clinics.\n- Tracking phone consultations ensures local SEO effort ties directly to bookings.",
            'blocks' => [],
            'is_featured' => 0,
            'is_homepage_featured' => 1,
            'display_order' => 7,
            'seo_title' => 'Aesthetic Clinic Local SEO Case Study: +180% Traffic | Averpeak',
            'meta_description' => 'Local SEO and Google Business Profile optimization by Siam Samin: +180% local traffic, Top 3 Local Pack, and 170+ consultation calls.',
        ],
        [
            'title' => 'International Active GEO & AEO Engagements (London & Global)',
            'slug' => 'international-geo-aeo-active-engagements',
            'summary' => 'Live, in-progress SEO, AEO & GEO programs launched in September 2026 for City Clinics (Harley Street, London) and GlobalSkillAssess — documented transparently before results land.',
            'category_slug' => 'geo',
            'lead_specialist' => 'ahsan',
            'collaborators' => '',
            'industry' => 'Healthcare (UK) & EdTech (Global)',
            'duration' => 'In Progress (Started Sep 2026)',
            'project_date' => 'September 2026 – Present',
            'services' => 'GEO, AEO, Technical SEO, Schema Markup, llms.txt',
            'hero_image' => '',
            'hero_image_alt' => '',
            'card_image' => '',
            'card_image_alt' => '',
            'metrics' => [
                ['label' => 'Active Programs', 'value' => '2 Live', 'context' => 'City Clinics (UK) & GlobalSkillAssess', 'period' => 'Started Sep 2026', 'source' => 'Live Engagements', 'show_on_card' => true],
                ['label' => 'Reporting Policy', 'value' => '100% Honest', 'context' => 'No premature metrics claimed', 'period' => '15-day / weekly cycle', 'source' => 'Averpeak Standard', 'show_on_card' => false],
            ],
            'challenge' => "**City Clinics (Harley Street, London):** Clinical authority was split across the main domain and a separate booking subdomain, with missing MedicalClinic/Physician schema and inconsistent entity signals.\n\n**GlobalSkillAssess (Global EdTech):** Initial crawl surfaced duplicate title tags, unindexed URLs, missing canonical tags, incomplete HTTP-to-HTTPS redirects, missing H1s, and missing HSTS security headers.",
            'objectives' => "- Consolidate canonical authority and structured entity signals (`MedicalClinic`, `Physician`, `FAQPage`, `llms.txt`).\n- Execute a 13-week parallel SEO, AEO, and GEO roadmap for GlobalSkillAssess.\n- Report verified ranking and AI citation checkpoints only as they occur.",
            'strategy' => "Both engagements integrate Technical SEO, Answer Engine Optimization (question hubs for high-consideration queries), and Generative Engine Optimization (explicit structured entity data and clean crawler access) rather than treating classic search and AI visibility separately.",
            'implementation' => "- Completed full GSC, crawl, CWV, and content baseline audits for both properties.\n- Implementing canonical consolidation, rebuilt XML sitemaps, `llms.txt`, and JSON-LD schema.\n- Tracking rankings on 15-day (City Clinics) and weekly (GlobalSkillAssess) reporting cycles.",
            'results' => "Both programs launched in September 2026 and are currently in foundational implementation. Tracking and keyword-to-page maps are live; verified outcome checkpoints will be added here as each scheduled milestone completes.",
            'takeaways' => "- High-consideration healthcare and certification buyers increasingly query AI assistants before clicking.\n- Publishing live methodology before results exist keeps portfolio reporting credible.",
            'blocks' => [],
            'is_featured' => 0,
            'is_homepage_featured' => 0,
            'display_order' => 8,
            'seo_title' => 'Active International GEO & AEO Engagements | Averpeak',
            'meta_description' => 'Live international SEO, AEO & GEO engagements for City Clinics (London) and GlobalSkillAssess — full audit findings and methodology.',
        ],
        [
            'title' => 'Automotive Repair Shop: Local SEO & Google Business Profile',
            'slug' => 'automotive-repair-local-seo-gbp',
            'summary' => 'Google Business Profile optimization and local search alignment generated 520+ Business Profile views, 170+ direction requests, and 250+ call-button clicks for a local automotive repair shop.',
            'category_slug' => 'local-seo',
            'lead_specialist' => 'siam',
            'collaborators' => '',
            'industry' => 'Automotive Repair & Service',
            'duration' => 'Local GBP Campaign',
            'project_date' => 'Verified Case Study',
            'services' => 'Local SEO, Google Business Profile Optimization',
            'hero_image' => '',
            'hero_image_alt' => '',
            'card_image' => '',
            'card_image_alt' => '',
            'metrics' => [
                ['label' => 'Business Profile Views', 'value' => '520+', 'context' => 'Local discovery & Maps impressions', 'period' => 'Campaign', 'source' => 'siamsamin.com case study', 'show_on_card' => true],
                ['label' => 'Call-Button Clicks', 'value' => '250+', 'context' => 'Direct customer calls from GBP', 'period' => 'Campaign', 'source' => 'siamsamin.com case study', 'show_on_card' => false],
                ['label' => 'Direction Requests', 'value' => '170+', 'context' => 'In-person shop visits driven', 'period' => 'Campaign', 'source' => 'siamsamin.com case study', 'show_on_card' => false],
            ],
            'challenge' => "Nearby drivers searching for repair services were discovering competing workshops first on Google Maps due to an under-optimized Business Profile.",
            'objectives' => "- Increase Google Business Profile visibility for nearby repair searches.\n- Convert Maps discovery directly into phone calls and workshop direction requests.",
            'strategy' => "Focused on Google Business Profile optimization, accurate service categorization, and local relevance signals.",
            'implementation' => "- Updated primary and secondary GBP categories, service descriptions, and location consistency.\n- Strengthened local search signals so nearby drivers found the shop first.",
            'results' => "The campaign generated **520+ Business Profile views**, **170+ direction requests**, and **250+ call-button clicks**.",
            'takeaways' => "- For service workshops, Maps direction requests and call clicks are the truest measure of local SEO ROI.",
            'blocks' => [],
            'is_featured' => 0,
            'is_homepage_featured' => 0,
            'display_order' => 9,
            'seo_title' => 'Automotive Repair Local SEO Case Study | Averpeak',
            'meta_description' => 'Google Business Profile optimization by Siam Samin driving 520+ profile views, 170+ direction requests, and 250+ call clicks.',
        ],
        [
            'title' => 'Dental Clinic: Local SEO for Patient Discovery',
            'slug' => 'dental-clinic-local-seo',
            'summary' => 'Strengthening local search visibility and Google Business Profile signals drove 350+ Business Profile views, 200+ website clicks, and 280+ call-button clicks for a dental clinic.',
            'category_slug' => 'local-seo',
            'lead_specialist' => 'siam',
            'collaborators' => '',
            'industry' => 'Healthcare / Dental Clinic',
            'duration' => 'Local SEO Campaign',
            'project_date' => 'Verified Case Study',
            'services' => 'Local SEO, Google Business Profile, Patient Discovery',
            'hero_image' => '',
            'hero_image_alt' => '',
            'card_image' => '',
            'card_image_alt' => '',
            'metrics' => [
                ['label' => 'Call-Button Clicks', 'value' => '280+', 'context' => 'Direct patient enquiries from Maps', 'period' => 'Campaign', 'source' => 'siamsamin.com case study', 'show_on_card' => true],
                ['label' => 'Business Profile Views', 'value' => '350+', 'context' => 'Local patient discovery', 'period' => 'Campaign', 'source' => 'siamsamin.com case study', 'show_on_card' => false],
                ['label' => 'Website Clicks', 'value' => '200+', 'context' => 'Visits from GBP listing', 'period' => 'Campaign', 'source' => 'siamsamin.com case study', 'show_on_card' => false],
            ],
            'challenge' => "Prospective patients searching for dental care nearby needed clearer local visibility to find and contact the clinic over competing practices.",
            'objectives' => "- Improve Google Business Profile visibility for local dental care searches.\n- Drive measurable website clicks and direct patient phone calls.",
            'strategy' => "Local search presence optimization centered on Google Business Profile completeness, service alignment, and local search relevance.",
            'implementation' => "- Optimized the clinic's Google Business Profile services, contact accuracy, and local cues.\n- Improved patient discovery pathways between Maps and the clinic website.",
            'results' => "The clinic recorded **350+ Business Profile views**, **200+ website clicks**, and **280+ call-button clicks**.",
            'takeaways' => "- Consistent GBP maintenance turns high-intent local healthcare searches directly into patient calls.",
            'blocks' => [],
            'is_featured' => 0,
            'is_homepage_featured' => 0,
            'display_order' => 10,
            'seo_title' => 'Dental Clinic Local SEO Case Study | Averpeak',
            'meta_description' => 'Local SEO for a dental clinic by Siam Samin generating 350+ Business Profile views, 200+ website clicks, and 280+ call clicks.',
        ],
    ];

    $chkCs = $db->prepare('SELECT id FROM case_studies WHERE slug=?');
    $insCs = $db->prepare('INSERT INTO case_studies (title, slug, summary, category_id, lead_specialist, collaborators, industry, duration, project_date, services, hero_image, hero_image_alt, card_image, card_image_alt, metrics_json, challenge, objectives, strategy, implementation, results, takeaways, content_blocks_json, related_case_study_ids, related_post_ids, seo_title, meta_description, og_image, canonical_url, noindex, is_featured, is_homepage_featured, display_order, status, old_slugs, published_at, updated_at, created_by, updated_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');

    foreach ($cases as $c) {
        $chkCs->execute([$c['slug']]);
        if ($chkCs->fetch()) continue;
        $insCs->execute([
            $c['title'],
            $c['slug'],
            $c['summary'],
            $catId($c['category_slug']),
            $c['lead_specialist'],
            $c['collaborators'],
            $c['industry'],
            $c['duration'],
            $c['project_date'],
            $c['services'],
            $c['hero_image'],
            $c['hero_image_alt'],
            $c['card_image'],
            $c['card_image_alt'],
            json_encode($c['metrics'], JSON_UNESCAPED_UNICODE),
            $c['challenge'],
            $c['objectives'],
            $c['strategy'],
            $c['implementation'],
            $c['results'],
            $c['takeaways'],
            json_encode($c['blocks'], JSON_UNESCAPED_UNICODE),
            '',
            '',
            $c['seo_title'],
            $c['meta_description'],
            $c['hero_image'] ?: '/assets/img/og-image.png',
            '',
            0,
            $c['is_featured'],
            $c['is_homepage_featured'],
            $c['display_order'],
            'published',
            '',
            $now,
            $now,
            'seed',
            'seed',
        ]);
    }

    /* Mark initial case study seed complete so admin deletions aren't undone */
    $chkFlag = $db->prepare('SELECT k FROM settings WHERE k=?');
    $chkFlag->execute(['seed_cs_v1']);
    if ($chkFlag->fetch()) {
        $db->prepare('UPDATE settings SET v=? WHERE k=?')->execute(['1', 'seed_cs_v1']);
    } else {
        $db->prepare('INSERT INTO settings (k, v) VALUES (?, ?)')->execute(['seed_cs_v1', '1']);
    }
}

function seed_averpeak_posts(PDO $db): void {
    $flagSt = $db->prepare('SELECT v FROM settings WHERE k=?');
    $flagSt->execute(['seed_posts_v1']);
    if ($flagSt->fetchColumn() === '1') {
        return;
    }

    $now = date('Y-m-d H:i');
    $posts = [
        [
            'title' => 'The Modern Search Visibility Stack: How SEO, AEO, and GEO Work Together',
            'slug' => 'search-visibility-stack-seo-aeo-geo',
            'excerpt' => 'Google rankings alone no longer capture the full buyer journey. Here is how traditional SEO, Answer Engine Optimization (AEO), and Generative Engine Optimization (GEO) fit together in one practical roadmap.',
            'seo_title' => 'The Modern Search Visibility Stack: SEO, AEO & GEO | Averpeak',
            'meta_description' => 'Learn how SEO, Answer Engine Optimization (AEO), and Generative Engine Optimization (GEO) complement each other — and how to sequence them for real business growth.',
            'keyword' => 'SEO AEO GEO strategy',
            'category' => 'GEO',
            'tags' => 'SEO, AEO, GEO, AI Search',
            'image' => '/assets/img/blog/seo-vs-aeo-vs-geo.webp',
            'image_alt' => 'Diagram comparing SEO, Answer Engine Optimization (AEO), and Generative Engine Optimization (GEO)',
            'author' => 'ahsan',
            'featured' => 1,
            'published_at' => '2026-11-28 10:00',
            'body' => <<<'HTML'
<p>Buyer discovery is no longer a single linear path through ten blue links. Prospects compare vendors across classic Google search results, Google AI Overviews, ChatGPT, Gemini, and Perplexity before ever clicking onto a website. Treating search as only keyword rankings leaves visibility on the table across every stage where customers evaluate options.</p>
<p>In my consulting practice—documented in full on <a href="https://ahsan-jannat.netlify.app/" target="_blank" rel="noopener">Ahsan Jannat's portfolio</a> and in my deeper guide on <a href="https://ahsan-jannat.netlify.app/blog/seo-vs-aeo-vs-geo" target="_blank" rel="noopener">SEO vs AEO vs GEO</a>—I organize modern organic visibility into three compounding layers rather than three competing silos.</p>

<h2>1. SEO: The Technical &amp; Commercial Foundation</h2>
<p>Search Engine Optimization remains the prerequisite for everything else. If crawlers cannot reliably discover, render, and index your commercial pages, neither answer boxes nor generative models have clean material to cite.</p>
<ul>
  <li><strong>Technical health:</strong> Clean XML sitemaps, canonical discipline, fast mobile Core Web Vitals, and zero crawl traps.</li>
  <li><strong>Search intent mapping:</strong> Matching each product, category, and service page to a distinct commercial query without internal keyword cannibalization.</li>
  <li><strong>Authority &amp; local trust:</strong> High-relevance backlinks, consistent business citations, and verified Google Business Profile signals.</li>
</ul>
<p>As shown in our <a href="/case-studies/ecommerce-technical-seo">e-commerce technical SEO case study</a>, resolving crawl errors and page-speed bottlenecks first unlocks immediate ranking momentum that content alone cannot fix.</p>

<h2>2. AEO: Structuring Direct Answers for Extraction</h2>
<p>Answer Engine Optimization focuses on winning zero-click and high-intent extraction placements: featured snippets, People Also Ask (PAA) boxes, and voice assistant responses. Google's AI features and snippet extractors favor pages that place a crisp, self-contained answer directly beneath a clear question heading.</p>
<ul>
  <li>Lead key sections with a 40–60 word direct definition or step summary instead of burying the answer after long background prose.</li>
  <li>Format comparisons in clean HTML tables and ordered lists so answer engines can parse attributes accurately.</li>
  <li>Match subheadings to real follow-up questions buyers ask before booking or purchasing—an approach that won <a href="/case-studies/aeo-featured-snippets">8 featured snippets in 45 days</a>.</li>
</ul>

<h2>3. GEO: Entity Clarity &amp; Citation Readiness for AI Tools</h2>
<p>Generative Engine Optimization ensures AI assistants—such as ChatGPT, Gemini, and Perplexity—understand who your brand is, what problems you solve, and why your claims are credible enough to quote. According to Google's own guidance on AI search features, fundamental SEO still governs inclusion, while external LLMs also weigh consistent entity signals across authoritative web sources.</p>
<ul>
  <li><strong>Consistent entity footprint:</strong> Align your brand name, core services, geography, and leadership across your site, LinkedIn, GitHub, and industry profiles.</li>
  <li><strong>Original proof over generic summaries:</strong> Publish verified metrics, primary-source documentation, and transparent methodology (like our <a href="/case-studies/international-geo-aeo-active-engagements">active international GEO engagements</a>).</li>
  <li><strong>Machine-readable clarity:</strong> Implement accurate <code>Person</code>, <code>Organization</code>, and <code>Service</code> JSON-LD alongside clean crawler access.</li>
</ul>

<h2>How to Sequence All Three in 90 Days</h2>
<table>
  <thead><tr><th scope="col">Phase</th><th scope="col">Primary Layer</th><th scope="col">Core Deliverable</th></tr></thead>
  <tbody>
    <tr><td>Days 1–30</td><td>Technical SEO</td><td>Fix crawl/indexation errors, canonicals, and Core Web Vitals</td></tr>
    <tr><td>Days 31–60</td><td>AEO</td><td>Restructure high-intent pages with answer-first sections and PAA coverage</td></tr>
    <tr><td>Days 61–90</td><td>GEO</td><td>Strengthen entity schema, original proof assets, and third-party brand mentions</td></tr>
  </tbody>
</table>

<h2>Further Reading</h2>
<p>Want the extended framework, business-type priority matrix, and measurement metrics? Read the full companion piece on <a href="https://ahsan-jannat.netlify.app/blog/seo-vs-aeo-vs-geo" target="_blank" rel="noopener">Ahsan Jannat's SEO vs AEO vs GEO guide</a>, or explore more work on <a href="/about/ahsan-jannat">Ahsan Jannat's Averpeak profile</a>.</p>
HTML
        ],
        [
            'title' => "Diagnosing 'Not Indexed' Pages in Google Search Console Without Panic",
            'slug' => 'search-console-not-indexed-diagnosis-guide',
            'excerpt' => "Seeing 'Crawled - currently not indexed' or 'Discovered - currently not indexed' in Search Console does not always mean your site is broken. Here is a calm, documentation-backed triage workflow.",
            'seo_title' => "Google Search Console 'Not Indexed' Diagnosis Guide | Averpeak",
            'meta_description' => "Understand what 'Crawled - currently not indexed' and 'Discovered - currently not indexed' actually mean in Google Search Console and when to take action.",
            'keyword' => 'Google Search Console not indexed',
            'category' => 'Technical SEO',
            'tags' => 'Technical SEO, Search Console, Indexing, Crawl Budget',
            'image' => '/assets/img/blog/google-search-console-page-indexing-report-explained.webp',
            'image_alt' => 'Google Search Console Page Indexing report status categories and triage workflow',
            'author' => 'ahsan',
            'featured' => 0,
            'published_at' => '2026-11-24 10:00',
            'body' => <<<'HTML'
<p>One of the most common audit requests I receive starts with panic over a rising gray bar in Google Search Console's Page Indexing report. Site owners often assume every URL marked <em>Not indexed</em> is a technical penalty. In reality, Google's own Search Console documentation states that Google never guarantees 100% indexation—the real goal is ensuring the <strong>canonical version of every commercially important page</strong> is indexed.</p>
<p>This diagnostic playbook adapts the field checks I use during <a href="https://ahsan-jannat.netlify.app/technical-seo-service-in-bangladesh" target="_blank" rel="noopener">technical SEO audits</a> and expands on the complete reference published on <a href="https://ahsan-jannat.netlify.app/blog/google-search-console-page-indexing-report-explained" target="_blank" rel="noopener">my portfolio's Search Console Indexing Guide</a>.</p>

<h2>Step 1: Separate Expected Exclusions from Real Leaks</h2>
<p>Before changing templates or submitting recrawl requests, filter your report to separate intentional exclusions from pages that should actually drive traffic:</p>
<ul>
  <li><strong>Expected "Not Indexed" URLs:</strong> Parameterized URLs, redirected legacy slugs, intentional <code>noindex</code> admin/login pages, and alternate canonical versions.</li>
  <li><strong>Actual Visibility Leaks:</strong> Core service pages, high-margin product URLs, or pillar guides missing from search results.</li>
</ul>

<h2>Step 2: Decoding the Two Most Misunderstood Statuses</h2>
<h3>"Crawled - currently not indexed"</h3>
<p>Googlebot downloaded the page, parsed its rendered output, and decided not to store it in the active index right now. This usually points to <strong>content redundancy, thin differentiation, or weak internal linking</strong> rather than a server failure.</p>
<ul>
  <li>Compare the URL against competing pages on your own site: are two pages targeting the exact same search intent?</li>
  <li>Add unique value—original data, clear specifications, real examples—and point descriptive internal links to the page from relevant hubs.</li>
</ul>

<h3>"Discovered - currently not indexed"</h3>
<p>Google found the URL (typically via your XML sitemap or an internal link) but postponed crawling it, often to avoid overloading your server or because crawl priority is low.</p>
<ul>
  <li>Check server response times (TTFB) and eliminate redirect chains or soft-404 clutter wasting crawl budget.</li>
  <li>Ensure the page is linked directly from navigation or topic hubs rather than orphaned inside a sitemap alone.</li>
</ul>

<h2>Step 3: A 15-Minute Search Console Triage Routine</h2>
<ol>
  <li>Run <code>site:yourdomain.com/important-slug</code> or inspect your highest-value revenue URLs directly in the <strong>URL Inspection</strong> tool.</li>
  <li>Verify your XML sitemap contains <em>only</em> clean <code>200 OK</code> canonical URLs (no redirects, no <code>noindex</code> pages).</li>
  <li>Never block a page in <code>robots.txt</code> if you are relying on a <code>noindex</code> meta tag—Googlebot must crawl the page to read <code>noindex</code>.</li>
  <li>Avoid spamming "Request Indexing" on minor edits; strengthen internal links and allow Google to re-evaluate naturally.</li>
</ol>

<h2>Related Resources</h2>
<p>You can read the full documentation-backed status table in <a href="https://ahsan-jannat.netlify.app/blog/google-search-console-page-indexing-report-explained" target="_blank" rel="noopener">Ahsan Jannat's Page Indexing Report Breakdown</a>, view <a href="/case-studies/furniture-ecommerce-in-house-seo">real Search Console growth results</a>, or check <a href="/about/ahsan-jannat">Ahsan's Averpeak profile</a>.</p>
HTML
        ],
        [
            'title' => 'Earning Citations in Google AI Overviews: Structure, Fan-Out, and E-E-A-T',
            'slug' => 'earning-citations-google-ai-overviews',
            'excerpt' => 'How Google builds AI Overviews using query fan-out — and how to structure answers, follow-up coverage, and author authority so your pages earn supporting citations.',
            'seo_title' => 'Earning Citations in Google AI Overviews | Averpeak',
            'meta_description' => 'Practical framework for winning supporting links in Google AI Overviews through query fan-out coverage, answer-first structure, and verifiable E-E-A-T signals.',
            'keyword' => 'rank in Google AI Overviews',
            'category' => 'AEO',
            'tags' => 'AEO, AI Overviews, E-E-A-T, Featured Snippets',
            'image' => '/assets/img/blog/how-to-rank-in-ai-overviews.webp',
            'image_alt' => 'Structure and E-E-A-T framework for earning citations in Google AI Overviews',
            'author' => 'ahsan',
            'featured' => 0,
            'published_at' => '2026-11-18 10:00',
            'body' => <<<'HTML'
<p>Google AI Overviews synthesize a multi-part answer above traditional organic listings and attach supporting source cards for readers who want depth. While informational clicks have become more selective, visitors who click through from an AI Overview citation arrive pre-qualified and convert at higher intent.</p>
<p>Building on our <a href="https://ahsan-jannat.netlify.app/aeo-service-in-bangladesh" target="_blank" rel="noopener">Answer Engine Optimization framework</a> and the full tactical guide on <a href="https://ahsan-jannat.netlify.app/blog/how-to-rank-in-ai-overviews" target="_blank" rel="noopener">Ahsan Jannat's portfolio blog</a>, here is what actually moves the needle for AI Overview inclusion.</p>

<h2>What Google's Guidance Actually Confirms</h2>
<p>There is no secret meta tag or special file that forces Google AI Overviews to cite a page. Google's search documentation confirms that standard search eligibility applies: your page must be indexed, eligible to display a snippet, and written cleanly for people. Crucially, Google uses <strong>query fan-out</strong>—breaking one broad question into several sub-queries behind the scenes—which explains why pages outside the #1 organic spot still earn citations when they nail a specific sub-question.</p>

<h2>Design Pages Around Follow-Up Questions</h2>
<p>A thin page that answers only the headline query gives an AI synthesizer very little to work with. High-performing AEO pages anticipate and answer the surrounding decision questions under explicit subheadings:</p>
<ul>
  <li><strong>Definition &amp; Scope:</strong> What is it, and who does it apply to?</li>
  <li><strong>Mechanism &amp; Process:</strong> What are the concrete steps in order?</li>
  <li><strong>Constraints &amp; Trade-offs:</strong> What does it cost, how long does it take, and when does it fail?</li>
  <li><strong>Comparison:</strong> How does this option differ from the main alternative?</li>
</ul>

<h2>Answer-First Formatting Without Fluff</h2>
<p>Place a plain-language summary directly beneath each question heading before expanding into nuances. In our <a href="/case-studies/aeo-featured-snippets">45-day AEO sprint</a>, rewriting 20 existing articles with direct-answer openings and structured Q&amp;A blocks captured 8 featured snippets and 30+ People Also Ask placements without building a single new backlink.</p>

<h2>Reinforce E-E-A-T at the Page Level</h2>
<ul>
  <li><strong>First-hand evidence:</strong> Reference real implementation constraints, screenshots, or primary documentation instead of generic claims.</li>
  <li><strong>Named authorship:</strong> Connect every guide to a real specialist profile with verifiable credentials—such as <a href="/about/ahsan-jannat">Ahsan Jannat's author page</a> and <a href="https://ahsan-jannat.netlify.app/" target="_blank" rel="noopener">personal portfolio</a>.</li>
  <li><strong>Clean schema:</strong> Use valid <code>Article</code>, <code>Person</code>, and <code>Organization</code> structured data that accurately mirrors visible page facts.</li>
</ul>

<h2>Read the Full Step-by-Step Guide</h2>
<p>For the complete eligibility checklist and Search Console monitoring notes, read <a href="https://ahsan-jannat.netlify.app/blog/how-to-rank-in-ai-overviews" target="_blank" rel="noopener">How to Rank in Google's AI Overviews &amp; SGE</a> on my portfolio blog.</p>
HTML
        ],
        [
            'title' => 'Meta Pixel + Conversions API: Fixing Ad Attribution Before You Scale Spend',
            'slug' => 'meta-pixel-conversions-api-attribution-guide',
            'excerpt' => 'Browser-only tracking misses conversions across iOS privacy controls and ad blockers. Learn how Meta Pixel, Conversions API, deduplication IDs, and Event Match Quality work together.',
            'seo_title' => 'Meta Pixel + Conversions API Attribution Guide | Averpeak',
            'meta_description' => 'How to pair Meta Pixel with Conversions API using matching eventID/event_id deduplication and Event Match Quality checks before scaling ad budgets.',
            'keyword' => 'Meta Pixel and Conversions API setup',
            'category' => 'Meta Ads',
            'tags' => 'Meta Ads, Conversions API, Meta Pixel, Attribution, ROAS',
            'image' => '/assets/img/blog/meta-pixel-and-conversions-api-setup-2026.webp',
            'image_alt' => 'Meta Pixel browser tracking and Conversions API server-side deduplication architecture',
            'author' => 'ahsan',
            'featured' => 0,
            'published_at' => '2026-11-12 10:00',
            'body' => <<<'HTML'
<p>Most underperforming Meta Ads accounts do not have a creative problem first—they have a <strong>signal problem</strong>. When iOS privacy restrictions, Safari ITP, and browser ad blockers strip out browser-side Pixel fires, Meta's delivery algorithm optimizes on partial conversion data. You end up paying more per purchase because the system cannot reliably see who actually bought.</p>
<p>This implementation checklist summarizes the tracking foundation behind our <a href="/case-studies/meta-ads-roas">4.2x ROAS fashion e-commerce restructure</a> and pairs with the complete developer-doc breakdown on <a href="https://ahsan-jannat.netlify.app/blog/meta-pixel-and-conversions-api-setup-2026" target="_blank" rel="noopener">Ahsan Jannat's Meta Pixel &amp; Conversions API guide</a>.</p>

<h2>Browser Pixel vs. Server-Side Conversions API</h2>
<table>
  <thead><tr><th scope="col">Channel</th><th scope="col">Where Events Fire</th><th scope="col">Strength</th></tr></thead>
  <tbody>
    <tr><td>Meta Pixel</td><td>Visitor's web browser</td><td>Captures immediate on-page interactions and standard web events</td></tr>
    <tr><td>Conversions API (CAPI)</td><td>Your server endpoint</td><td>Resistant to browser blockers; supports deeper lower-funnel and CRM/offline events</td></tr>
  </tbody>
</table>
<p>Meta recommends a <strong>redundant setup</strong>: send the same conversion events (<code>ViewContent</code>, <code>AddToCart</code>, <code>InitiateCheckout</code>, <code>Purchase</code>, <code>Lead</code>) from both the browser Pixel and your server CAPI endpoint to the same Pixel ID.</p>

<h2>Deduplication: Preventing Double-Counted Revenue</h2>
<p>Sending both browser and server events without deduplication inflates conversion numbers and distorts ROAS reporting. Meta deduplicates overlapping events cleanly only when two conditions match:</p>
<ol>
  <li>The <strong>event name</strong> is identical on both browser and server (e.g., both send <code>Purchase</code>).</li>
  <li>The browser Pixel's <code>eventID</code> matches the Conversions API's <code>event_id</code> for that exact transaction, arriving within the deduplication window.</li>
</ol>

<h2>Event Match Quality (EMQ) Before You Launch</h2>
<p>Inside Meta Events Manager, inspect your <strong>Event Match Quality</strong> score (0–10) for server events. Legitimately hashing and passing customer parameters such as email, phone, <code>fbp</code>, <code>fbc</code>, and external ID helps Meta match server conversions back to real user journeys without sacrificing privacy compliance.</p>

<h2>Pre-Spend Verification Checklist</h2>
<ul>
  <li>Test a real checkout or lead submission in Events Manager <strong>Test Events</strong> and confirm both Browser and Server events register with a "Deduplicated" status.</li>
  <li>Verify currency and value fields match your actual order subtotal (excluding failed/cancelled checkouts).</li>
  <li>Only scale Cold and Retargeting campaigns once purchase/lead attribution stabilizes—explored further in our <a href="https://ahsan-jannat.netlify.app/meta-ads-service-in-bangladesh" target="_blank" rel="noopener">Meta Ads management framework</a> and on <a href="/about/ahsan-jannat">Ahsan Jannat's Averpeak profile</a>.</li>
</ul>
HTML
        ],
        [
            'title' => 'Security-Aware SEO: How SSL, Malware Hygiene, and Headers Protect Rankings',
            'slug' => 'website-security-ranking-protection-seo',
            'excerpt' => 'One compromised plugin or misconfigured SSL redirect can erase months of organic growth. Here is how technical security hygiene directly safeguards crawl trust and rankings.',
            'seo_title' => 'Security-Aware SEO: Protecting Search Rankings | Averpeak',
            'meta_description' => 'Understand why HTTPS, malware prevention, security headers, and CMS hardening are critical SEO factors — and follow a practical protection checklist.',
            'keyword' => 'website security SEO factor',
            'category' => 'Security',
            'tags' => 'Security-Aware SEO, HTTPS, WordPress Security, Technical SEO',
            'image' => '/assets/img/blog/website-security-seo-factor.webp',
            'image_alt' => 'Security-Aware SEO shield connecting HTTPS, malware protection, and search rankings',
            'author' => 'ahsan',
            'featured' => 0,
            'published_at' => '2026-11-05 10:00',
            'body' => <<<'HTML'
<p>Many marketing teams treat website security as an IT-only concern until organic traffic drops off a cliff overnight. Working at the intersection of Computer Science, server infrastructure, and search (<a href="/about/ahsan-jannat">view my background</a>), I treat security as a core pillar of technical SEO: you cannot compound rankings on an asset that crawlers or browsers mark unsafe.</p>
<p>This guide distills the defensive practices behind our <a href="https://ahsan-jannat.netlify.app/security-aware-seo-service-in-bangladesh" target="_blank" rel="noopener">Security-Aware SEO service</a> and links to the extended deep-dive on <a href="https://ahsan-jannat.netlify.app/blog/website-security-seo-factor" target="_blank" rel="noopener">Ahsan Jannat's portfolio blog</a>.</p>

<h2>1. HTTPS Discipline Beyond Just Installing SSL</h2>
<p>HTTPS is a baseline ranking signal, but partial setups still leak trust and crawl equity:</p>
<ul>
  <li>Enforce single-hop <code>301</code> redirects from all <code>http://</code> and alternate hostname variants to your canonical <code>https://</code> origin.</li>
  <li>Eliminate mixed-content assets (images, scripts, or fonts loaded over HTTP on HTTPS pages).</li>
  <li>Configure an <code>HSTS</code> (HTTP Strict Transport Security) header once HTTPS is verified across subdomains.</li>
</ul>

<h2>2. How a Hack Destroys Search Equity</h2>
<p>When attackers inject pharma/gambling doorway pages or malicious redirects into a CMS such as WordPress, the damage cascades rapidly:</p>
<ol>
  <li><strong>Crawler detection:</strong> Googlebot spots spam URLs or cloaked payloads, triggering Search Console <em>Security Issues</em> alerts.</li>
  <li><strong>Safe Browsing blocks:</strong> Chrome displays full-screen danger warnings that collapse click-through rates.</li>
  <li><strong>Index pollution &amp; slow recovery:</strong> Even after cleanup and a reconsideration request, regaining crawl trust and lost rankings often takes months.</li>
</ol>

<h2>3. Practical Security-Aware SEO Checklist</h2>
<ul>
  <li>Keep CMS core, themes, and third-party plugins minimal and patched; remove abandoned plugins immediately.</li>
  <li>Enforce 2FA and strong unique passwords on all admin and hosting accounts; restrict login endpoints.</li>
  <li>Verify file permissions (<code>755</code> directories, <code>644</code> files) and confirm sensitive files (<code>.env</code>, <code>wp-config.php</code>, SQLite/DB files) return 403/404 publicly.</li>
  <li>Add HTTP defensive headers: <code>X-Content-Type-Options: nosniff</code>, <code>X-Frame-Options: SAMEORIGIN</code>, and <code>Referrer-Policy</code>.</li>
  <li>Monitor Google Search Console's <strong>Security Issues</strong> and <strong>Indexing</strong> reports weekly to catch unexpected Japanese/pharma keyword spam early.</li>
</ul>

<h2>Continue Reading</h2>
<p>Read the full 30-day security action plan in <a href="https://ahsan-jannat.netlify.app/blog/website-security-seo-factor" target="_blank" rel="noopener">Why Website Security Is an SEO Factor</a> on <a href="https://ahsan-jannat.netlify.app/" target="_blank" rel="noopener">Ahsan Jannat's portfolio</a>.</p>
HTML
        ],
    ];

    $chk = $db->prepare('SELECT id, author FROM posts WHERE slug=?');
    $updAuthor = $db->prepare("UPDATE posts SET author='ahsan' WHERE id=?");
    $ins = $db->prepare('INSERT INTO posts (title, slug, excerpt, body, seo_title, meta_description, keyword, category, tags, old_slugs, canonical, image, image_alt, author, noindex, featured, status, published_at, updated_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');

    foreach ($posts as $p) {
        $chk->execute([$p['slug']]);
        if ($existing = $chk->fetch()) {
            if (($existing['author'] ?? '') !== 'ahsan') {
                $updAuthor->execute([$existing['id']]);
            }
            continue;
        }
        $ins->execute([
            $p['title'],
            $p['slug'],
            $p['excerpt'],
            $p['body'],
            $p['seo_title'],
            $p['meta_description'],
            $p['keyword'],
            $p['category'],
            $p['tags'],
            '',
            '',
            $p['image'],
            $p['image_alt'],
            $p['author'],
            0,
            $p['featured'],
            'published',
            $p['published_at'],
            $now,
        ]);
    }

    $chkFlag = $db->prepare('SELECT k FROM settings WHERE k=?');
    $chkFlag->execute(['seed_posts_v1']);
    if ($chkFlag->fetch()) {
        $db->prepare('UPDATE settings SET v=? WHERE k=?')->execute(['1', 'seed_posts_v1']);
    } else {
        $db->prepare('INSERT INTO settings (k, v) VALUES (?, ?)')->execute(['seed_posts_v1', '1']);
    }
}
