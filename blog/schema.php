<?php
/**
 * Unified SEO, AEO & GEO JSON-LD Schema builders for Averpeak.
 * Every page emits a single interconnected @graph referencing stable @id entities:
 *   - https://averpeak.com/#org      (ProfessionalService / Organization)
 *   - https://averpeak.com/#website  (WebSite + SearchAction)
 *   - https://averpeak.com/#ahsan    (Person: Ahsan Jannat)
 *   - https://averpeak.com/#siam     (Person: Siam Samin)
 */

function schema_person_id(string $who): string {
    return SITE . ($who === 'siam' ? '/#siam' : '/#ahsan');
}

function schema_person_node(string $who, bool $full = false): array {
    $key = $who === 'siam' ? 'siam' : 'ahsan';
    $pre = $key === 'ahsan' ? 'ahsan_' : 'author_';
    $a = author($key);
    $sameAs = array_values(array_unique(array_filter([
        $a['url'] ?? '',
        $a['linkedin'] ?? '',
        cfg($pre . 'facebook'),
        cfg($pre . 'x'),
    ])));
    $skills = array_values(array_filter(array_map('trim', explode(',', (string)cfg($pre . 'expertise')))));

    $node = [
        '@type' => 'Person',
        '@id' => schema_person_id($key),
        'name' => $a['name'],
        'url' => SITE . $a['page'],
        'jobTitle' => $a['job'],
        'worksFor' => ['@id' => SITE . '/#org'],
    ];
    if (!empty($a['bio'])) {
        $node['description'] = $a['bio'];
    }
    if (!empty($a['photo'])) {
        $photoUrl = absolute($a['photo']);
        $node['image'] = [
            '@type' => 'ImageObject',
            'url' => $photoUrl,
            'contentUrl' => $photoUrl,
            'caption' => $a['name'] . ' — ' . $a['job'],
        ];
    }
    if ($sameAs) {
        $node['sameAs'] = $sameAs;
    }
    if ($skills) {
        $node['knowsAbout'] = $skills;
    }
    if ($full && $key === 'ahsan') {
        $node['alumniOf'] = [
            '@type' => 'CollegeOrUniversity',
            'name' => 'Northern University of Business & Technology, Khulna',
        ];
        $node['hasCredential'] = [
            '@type' => 'EducationalOccupationalCredential',
            'credentialCategory' => 'degree',
            'name' => 'B.Sc. in Computer Science & Engineering',
            'recognizedBy' => [
                '@type' => 'CollegeOrUniversity',
                'name' => 'Northern University of Business & Technology, Khulna',
            ],
        ];
        $node['address'] = [
            '@type' => 'PostalAddress',
            'addressLocality' => 'Dhaka',
            'addressCountry' => 'BD',
        ];
    } elseif ($full && $key === 'siam') {
        $node['address'] = [
            '@type' => 'PostalAddress',
            'addressLocality' => 'Satkhira',
            'addressCountry' => 'BD',
        ];
    }
    return $node;
}

function schema_org_node(): array {
    $ahsan = author('ahsan');
    $siam = author('siam');
    $sameAs = array_values(array_unique(array_filter([
        $ahsan['url'] ?? '',
        $ahsan['linkedin'] ?? '',
        $siam['url'] ?? '',
        $siam['linkedin'] ?? '',
    ])));
    $node = [
        '@type' => 'ProfessionalService',
        '@id' => SITE . '/#org',
        'name' => 'Averpeak',
        'url' => SITE . '/',
        'description' => 'Digital growth consultancy specializing in SEO, Answer Engine Optimization (AEO), Generative Engine Optimization (GEO), Technical SEO, Local SEO, and Paid Ads — led by Ahsan Jannat and Siam Samin.',
        'logo' => schema_logo_image(),
        'image' => SITE . '/assets/img/og-image.png',
        'areaServed' => [
            ['@type' => 'Country', 'name' => 'Bangladesh'],
            'Worldwide',
        ],
        'knowsAbout' => [
            'Search Engine Optimization (SEO)',
            'Technical SEO',
            'Answer Engine Optimization (AEO)',
            'Generative Engine Optimization (GEO)',
            'Local SEO & Google Business Profile',
            'Meta Ads & Conversions API',
            'Security-Aware SEO',
        ],
        'member' => [
            ['@id' => SITE . '/#ahsan'],
            ['@id' => SITE . '/#siam'],
        ],
        'address' => [
            '@type' => 'PostalAddress',
            'addressLocality' => 'Dhaka & Satkhira',
            'addressCountry' => 'BD',
        ],
        'contactPoint' => [
            [
                '@type' => 'ContactPoint',
                'contactType' => 'sales',
                'email' => public_email(),
                'telephone' => cfg('contact_phone') ?: '+880 1643-644550',
                'url' => SITE . '/contact',
                'availableLanguage' => ['English', 'Bengali'],
                'areaServed' => [
                    ['@type' => 'Country', 'name' => 'Bangladesh'],
                    'Worldwide',
                ],
            ],
            [
                '@type' => 'ContactPoint',
                'contactType' => 'customer support',
                'name' => $ahsan['name'],
                'email' => public_email(),
                'telephone' => '+880 1643-644550',
                'availableLanguage' => ['English', 'Bengali'],
            ],
            [
                '@type' => 'ContactPoint',
                'contactType' => 'customer support',
                'name' => $siam['name'],
                'email' => public_email(),
                'telephone' => '+880 1701-336464',
                'availableLanguage' => ['English', 'Bengali'],
            ],
        ],
    ];
    if ($email = public_email()) {
        $node['email'] = $email;
    }
    if ($phone = cfg('contact_phone')) {
        $node['telephone'] = $phone;
    }
    if ($sameAs) {
        $node['sameAs'] = $sameAs;
    }
    return $node;
}

function schema_website_node(): array {
    return [
        '@type' => 'WebSite',
        '@id' => SITE . '/#website',
        'url' => SITE . '/',
        'name' => 'Averpeak',
        'description' => 'Strategies, experiments and real growth across SEO, AEO, GEO and Meta Ads.',
        'inLanguage' => 'en',
        'publisher' => ['@id' => SITE . '/#org'],
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => [
                '@type' => 'EntryPoint',
                'urlTemplate' => SITE . '/blog/?q={search_term_string}',
            ],
            'query-input' => 'required name=search_term_string',
        ],
    ];
}

function schema_breadcrumbs(array $items, string $pageUrl): array {
    $els = [];
    foreach (array_values($items) as $i => $it) {
        $entry = [
            '@type' => 'ListItem',
            'position' => $i + 1,
            'name' => $it['name'],
        ];
        if (!empty($it['item'])) {
            $entry['item'] = $it['item'];
        }
        $els[] = $entry;
    }
    return [
        '@type' => 'BreadcrumbList',
        '@id' => rtrim($pageUrl, '/') . '/#breadcrumb',
        'itemListElement' => $els,
    ];
}

function schema_faq_node(array $pairs, string $idUrl): ?array {
    $entities = [];
    foreach ($pairs as $qa) {
        $q = trim((string)($qa['q'] ?? $qa[0] ?? ''));
        $a = trim((string)($qa['a'] ?? $qa[1] ?? ''));
        if ($q === '' || $a === '') continue;
        $entities[] = [
            '@type' => 'Question',
            'name' => $q,
            'acceptedAnswer' => [
                '@type' => 'Answer',
                'text' => $a,
            ],
        ];
    }
    if (!$entities) return null;
    return [
        '@type' => 'FAQPage',
        '@id' => $idUrl,
        'mainEntity' => $entities,
    ];
}

function schema_extract_html_faqs(string $html): array {
    $pairs = [];
    if (preg_match_all('~<h2[^>]*>(.*?)</h2>\s*<p[^>]*>(.*?)</p>~is', $html, $matches, PREG_SET_ORDER)) {
        foreach ($matches as $m) {
            $q = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES, 'UTF-8'));
            $a = trim(preg_replace('~\s+~', ' ', html_entity_decode(strip_tags($m[2]), ENT_QUOTES, 'UTF-8')));
            if ($q !== '' && $a !== '') {
                $pairs[] = [$q, $a];
            }
        }
    }
    return $pairs;
}

function schema_services_faqs(): array {
    return [
        ['How do we choose the right service?', "Start with your immediate goal: SEO and Local SEO to rank on Google and Maps, AEO and GEO to earn citations in snippets and AI tools, Meta Ads for fast paid leads, and Technical or Security-Aware SEO to fix or protect your website. If you're unsure, share your URL via the contact page and we'll diagnose where the biggest gap is."],
        ['How long before we see results?', 'Technical crawl fixes and indexing cleanups often show movement within 2–6 weeks. Meaningful organic keyword and traffic growth typically takes 3–6 months depending on competition, while AEO featured snippets can move in 4–8 weeks and Meta Ads generate measurable data within days.'],
        ['How is pricing structured?', 'SEO, AEO, and GEO packages are priced transparently as full packages starting from $299 (Starter), $599 (Growth), and $999 (Authority) over 3 or 6 months. Meta Ads management starts from $299/$599/$999 plus ad spend paid directly to Meta. One-time technical audits start from $299, and IT support is custom quoted.'],
        ['What is the difference between AEO and GEO?', 'AEO (Answer Engine Optimization) focuses on direct-answer extraction inside Google Search (featured snippets, People Also Ask, voice results). GEO (Generative Engine Optimization) optimizes entity clarity, structured proof, and citable content so ChatGPT, Gemini, Perplexity, and AI Overviews cite your brand.'],
        ['Can you run SEO and Meta Ads together?', 'Yes — running them as one connected system avoids duplicated effort. Paid campaigns validate winning offers and buyer angles quickly, while organic traffic builds long-term authority and feeds warm retargeting audiences.'],
        ['Do you work with international clients outside Bangladesh?', 'Yes. We work remotely with businesses across Bangladesh, the United Kingdom, Australia, North America, and the Middle East, adapting call windows and reporting to your timezone.'],
    ];
}

function schema_services_catalog_node(): array {
    $catalog = [
        ['SEO Service', 'Search Engine Optimization', 'Technical SEO, keyword strategy, content architecture, and local search run as one connected program.', '299'],
        ['AEO Service', 'Answer Engine Optimization', 'Win featured snippets, People Also Ask placements, and voice search answers with answer-first structure and schema.', '599'],
        ['GEO Service', 'Generative Engine Optimization', 'Entity clarity, citable original proof, and llms.txt setup so ChatGPT, Gemini, Perplexity, and AI Overviews cite your brand.', '999'],
        ['Local SEO & GBP', 'Local SEO', 'Google Business Profile optimization, NAP citation cleanup, and LocalBusiness schema for Google Map Pack visibility.', '299'],
        ['Meta Ads Management', 'Paid Social Advertising', 'Cold, Warm, and Hot Facebook and Instagram funnels, creative testing, Pixel and Conversions API deduplication.', '299'],
        ['Technical SEO', 'Technical SEO Audit & Fixes', 'Screaming Frog crawl audits, Core Web Vitals optimization, JSON-LD schema, redirects, and canonical discipline.', '299'],
        ['Security-Aware SEO', 'Website Security & SEO Protection', 'SSL/HTTPS, HSTS and CSP headers, malware/spam checks, and CMS hardening to protect organic rankings.', null],
        ['IT Support & Systems', 'IT Support and Systems Administration', 'Network, DNS, hosting, backups, and troubleshooting support from a technical partner.', null],
    ];
    $items = [];
    foreach ($catalog as $i => [$name, $type, $desc, $price]) {
        $svc = [
            '@type' => 'Service',
            'name' => $name,
            'serviceType' => $type,
            'description' => $desc,
            'url' => SITE . '/services',
            'provider' => ['@id' => SITE . '/#org'],
            'areaServed' => [
                ['@type' => 'Country', 'name' => 'Bangladesh'],
                'Worldwide',
            ],
        ];
        if ($price !== null) {
            $svc['offers'] = [
                '@type' => 'Offer',
                'priceCurrency' => 'USD',
                'price' => $price,
                'url' => SITE . '/contact?service=' . rawurlencode($name),
            ];
        }
        $items[] = [
            '@type' => 'ListItem',
            'position' => $i + 1,
            'item' => $svc,
        ];
    }
    return [
        '@type' => 'ItemList',
        '@id' => SITE . '/services#catalog',
        'name' => 'Averpeak SEO, AEO, GEO & Meta Ads Services',
        'itemListElement' => $items,
    ];
}

function schema_contact_faq_pairs(array $accItems): array {
    $pairs = [];
    foreach ($accItems as $it) {
        $q = trim((string)($it['q'] ?? ''));
        $rawA = trim((string)($it['a'] ?? ''));
        if ($q === '' || $rawA === '') continue;
        $aHtml = function_exists('render') ? render($rawA) : $rawA;
        $a = trim(preg_replace('~\s+~', ' ', html_entity_decode(strip_tags($aHtml), ENT_QUOTES, 'UTF-8')));
        if ($a !== '') {
            $pairs[] = [$q, $a];
        }
    }
    return $pairs;
}

function schema_script(array $graph): string {
    $payload = [
        '@context' => 'https://schema.org',
        '@graph' => array_values(array_filter($graph)),
    ];
    return '<script type="application/ld+json">' . json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) . '</script>';
}

function schema_logo_image() {
    $l = cfg('site_logo');
    if ($l && preg_match('~^/blog/uploads/[\w.-]+$~', $l) && is_file(dirname(__DIR__) . $l) && ($i = @getimagesize(dirname(__DIR__) . $l))) return ['@type' => 'ImageObject', 'url' => SITE . $l, 'width' => $i[0], 'height' => $i[1]];
    return ['@type' => 'ImageObject', 'url' => SITE . '/assets/img/apple-touch-icon.png', 'width' => 180, 'height' => 180];
}
