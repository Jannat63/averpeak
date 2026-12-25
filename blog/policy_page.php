<?php
/**
 * Shared editorial Policy & Legal hub template for:
 *   - /privacy-policy   (Privacy Policy — 12 sections)
 *   - /editorial-policy (Editorial Policy — 9 sections)
 *   - /terms            (Terms & Disclaimer — 13 sections)
 */

function policy_svg_icon(string $name): string {
    $icons = [
        'users' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><circle cx="9" cy="8.5" r="3"/><path d="M3.5 19c0-2.8 2.4-4.5 5.5-4.5s5.5 1.7 5.5 4.5" stroke-linecap="round"/><circle cx="16.5" cy="9.5" r="2.2"/><path d="M16.5 14c2.1.4 3.8 1.8 4 4.5" stroke-linecap="round"/></svg>',
        'cookie' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M12 3a9 9 0 109 9 3.5 3.5 0 01-3.5-3.5A3.5 3.5 0 0114 5a2 2 0 01-2-2z"/><circle cx="9" cy="10" r="1" fill="currentColor"/><circle cx="14.5" cy="14" r="1" fill="currentColor"/><circle cx="9.5" cy="15.5" r="1" fill="currentColor"/></svg>',
        'mail' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6" stroke-linecap="round"/></svg>',
        'shield' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M12 3l7 3v6c0 4.5-3 7.8-7 9-4-1.2-7-4.5-7-9V6l7-3z"/><path d="M9.5 12l1.8 1.8 3.7-3.8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        'book' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 016.5 3H12v18H6.5A2.5 2.5 0 014 18.5v-13zM20 5.5A2.5 2.5 0 0017.5 3H12v18h5.5A2.5 2.5 0 0020 18.5v-13z"/></svg>',
        'search' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5" stroke-linecap="round"/></svg>',
        'chart' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M4 19h16M7 15v-4M12 15V7M17 15v-6" stroke-linecap="round"/></svg>',
        'edit' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 013 3L7 19l-4 1 1-4L16.5 3.5z" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        'scale' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M12 3v18M5 7h14M7 7l-3 7h6l-3-7zM17 7l-3 7h6l-3-7zM8 21h8" stroke-linecap="round" stroke-linejoin="round"/></svg>',
        'image' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8.5" cy="10" r="1.5"/><path d="M4 17l5-4 4 3 3-2.5 4 3.5" stroke-linejoin="round"/></svg>',
        'clock' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2" stroke-linecap="round"/></svg>',
        'globe' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M3.5 12h17M12 3c2.8 3.1 2.8 14.9 0 18M12 3c-2.8 3.1-2.8 14.9 0 18"/></svg>',
        'lock' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 018 0v3" stroke-linecap="round"/></svg>',
        'file' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M7 4h7l4 4v12H7V4z"/><path d="M14 4v4h4M10 13h5M10 17h4" stroke-linecap="round"/></svg>',
        'link' => '<svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><path d="M10 13a5 5 0 007.5.5l2.5-2.5a5 5 0 00-7-7L11.5 5.5" stroke-linecap="round"/><path d="M14 11a5 5 0 00-7.5-.5L4 13a5 5 0 007 7l1.5-1.5" stroke-linecap="round"/></svg>',
    ];
    return $icons[$name] ?? $icons['file'];
}

function policy_hero_artwork(string $slug): string {
    $defs = '<defs>'
        . '<linearGradient id="polGradDark" x1="120" y1="30" x2="290" y2="230" gradientUnits="userSpaceOnUse">'
        . '<stop offset="0%" style="stop-color:var(--deep-teal)"/><stop offset="100%" style="stop-color:var(--ink-navy)"/>'
        . '</linearGradient>'
        . '<filter id="polShadow" x="-25%" y="-25%" width="150%" height="150%"><feDropShadow dx="0" dy="14" stdDeviation="12" flood-color="#142B3A" flood-opacity="0.24"/></filter>'
        . '</defs>';

    $orbit = '<circle cx="220" cy="135" r="115" style="fill:var(--soft-blue)" fill-opacity=".65"/>'
        . '<ellipse cx="220" cy="142" rx="135" ry="44" transform="rotate(-14 220 142)" stroke="#ffffff" stroke-opacity=".75" stroke-width="1.8"/>'
        . '<ellipse cx="220" cy="142" rx="112" ry="34" transform="rotate(-14 220 142)" style="stroke:var(--deep-teal)" stroke-opacity=".28" stroke-width="1.2"/>'
        . '<ellipse cx="86" cy="108" rx="18" ry="8" transform="rotate(-25 86 108)" style="fill:var(--mint)" fill-opacity=".75"/>'
        . '<ellipse cx="348" cy="82" rx="22" ry="9" transform="rotate(28 348 82)" style="fill:var(--deep-teal)" fill-opacity=".75"/>'
        . '<ellipse cx="332" cy="186" rx="20" ry="8.5" transform="rotate(-22 332 186)" style="fill:var(--amber)" fill-opacity=".75"/>';

    if ($slug === 'editorial-policy') {
        $center = '<g filter="url(#polShadow)">'
            . '<rect x="148" y="42" width="144" height="176" rx="20" fill="url(#polGradDark)"/>'
            . '<rect x="174" y="82" width="92" height="10" rx="5" fill="#FFFFFF" fill-opacity=".88"/>'
            . '<rect x="174" y="106" width="76" height="8" rx="4" fill="#53D6B0" fill-opacity=".82"/>'
            . '<rect x="174" y="128" width="62" height="8" rx="4" fill="#DCE8EF" fill-opacity=".6"/>'
            . '<circle cx="264" cy="184" r="24" fill="#53D6B0"/>'
            . '<path d="M254 184l6.5 6.5 13-13" stroke="#142B3A" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>'
            . '</g>';
    } elseif ($slug === 'terms') {
        $center = '<g filter="url(#polShadow)">'
            . '<path d="M220 34l76 28v58c0 54-33 93-76 110-43-17-76-56-76-110V62l76-28z" fill="url(#polGradDark)"/>'
            . '<path d="M220 48l62 23v48c0 44-27 77-62 92-35-15-62-48-62-92V71l62-23z" fill="#ffffff" fill-opacity=".08"/>'
            . '<path d="M220 84v74M188 104h64M196 104l-13 30h26l-13-30zM244 104l-13 30h26l-13-30zM200 158h40" stroke="#53D6B0" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"/>'
            . '</g>';
    } else {
        $center = '<g filter="url(#polShadow)">'
            . '<path d="M220 34l76 28v58c0 54-33 93-76 110-43-17-76-56-76-110V62l76-28z" fill="url(#polGradDark)"/>'
            . '<path d="M220 48l62 23v48c0 44-27 77-62 92-35-15-62-48-62-92V71l62-23z" fill="#ffffff" fill-opacity=".08"/>'
            . '<rect x="192" y="116" width="56" height="44" rx="8" fill="#FFFFFF"/>'
            . '<path d="M204 116v-12a16 16 0 0132 0v12" stroke="#FFFFFF" stroke-width="6.5" stroke-linecap="round"/>'
            . '<circle cx="220" cy="135" r="5" fill="#142B3A"/>'
            . '<path d="M220 138v9" stroke="#142B3A" stroke-width="4" stroke-linecap="round"/>'
            . '</g>';
    }

    return '<svg viewBox="0 0 440 265" fill="none">' . $defs . $orbit . $center . '</svg>';
}

function policy_document_data(string $slug): array {
    if ($slug === 'editorial-policy') {
        return [
            'eyebrow' => 'Editorial Standards',
            'title' => 'Editorial Policy',
            'subtitle' => 'How Averpeak researches, writes, reviews and updates its content.',
            'effective' => '18 December 2026',
            'lead' => 'Averpeak publishes practical content about search visibility, digital acquisition and the technologies that shape how people discover businesses. Our aim is to make complex topics understandable, useful and grounded in evidence — not to publish content simply to attract clicks.',
            'sections' => [
                [
                    'icon' => 'book',
                    'title' => '1. Our purpose',
                    'html' => '<p>Our articles, guides, resources and case studies cover search engine optimisation (SEO), Answer Engine Optimisation (AEO), Generative Engine Optimisation (GEO), Local SEO, technical website performance, content strategy, analytics, paid media and related areas of digital growth. We write for business owners, marketing teams and practitioners who need clear explanations and actionable context.</p>',
                ],
                [
                    'icon' => 'search',
                    'title' => '2. Research and sourcing',
                    'html' => '<p>We prioritise primary and authoritative sources wherever practical, including official search-engine documentation, platform help centres, product documentation, public datasets, legislation, original analytics and first-hand project records. When a statement depends on a third-party source, we aim to link to that source so readers can check the context for themselves.</p>'
                        . '<p>We distinguish observed facts from interpretation, recommendations, estimates and opinion. Where a topic changes frequently — such as search features, advertising platforms or AI products — we aim to state the relevant date or context and revisit the content when a material change is identified.</p>',
                ],
                [
                    'icon' => 'chart',
                    'title' => '3. Case studies and performance claims',
                    'html' => '<p>Case studies are intended to describe real work and learning. We aim to explain the project context, the work performed, the measurement period, the metrics used and relevant limitations. Results may be affected by seasonality, competition, client implementation, budget, platform changes and other factors.</p>'
                        . '<p>A result shown in one case study is not a promise that another business will achieve the same result. We do not intentionally fabricate clients, rankings, traffic, leads, revenue, screenshots, testimonials or campaign outcomes. Where figures are rounded, estimated, anonymised or limited by confidentiality, we aim to make that clear.</p>',
                ],
                [
                    'icon' => 'edit',
                    'title' => '4. Writing, editing and AI-assisted tools',
                    'html' => '<p>Content is prepared and reviewed by the people responsible for the relevant subject matter. We may use research, spelling, editing, transcription, analytics or AI-assisted tools to support parts of the workflow. Those tools do not replace editorial responsibility: a human editor remains responsible for checking accuracy, relevance, originality and the final published version.</p>'
                        . '<p>We do not knowingly publish unverified AI-generated claims, invented quotations, fabricated sources or synthetic case-study evidence. When AI assistance is material to a piece in a way that readers would reasonably need to understand, we may disclose it in the article.</p>',
                ],
                [
                    'icon' => 'scale',
                    'title' => '5. Independence, commercial relationships and advertising',
                    'html' => '<p>Our editorial content is intended to inform readers. If a piece is sponsored, contains a material commercial relationship, or includes an affiliate link, we will aim to label that relationship clearly. A commercial relationship should not be presented as independent research or an unbiased recommendation.</p>'
                        . '<p>Averpeak provides digital marketing services. That commercial activity does not mean that every article is a sales page. Service descriptions and calls to action will be distinguishable from educational editorial content.</p>',
                ],
                [
                    'icon' => 'image',
                    'title' => '6. Images, graphics and intellectual property',
                    'html' => '<p>We aim to use original visuals, properly licensed assets, permitted platform materials or images used with appropriate authorisation. We do not knowingly use another party\'s copyrighted material without a lawful basis or permission. Captions, credits and attribution are included where required or appropriate.</p>'
                        . '<p>If you believe material on this website infringes your rights, contact us with the page URL, a description of the material, evidence of your rights and the action you are requesting. We will review credible notices and take appropriate action where warranted.</p>',
                ],
                [
                    'icon' => 'clock',
                    'title' => '7. Corrections and updates',
                    'html' => '<p>We welcome specific corrections. If you identify an error, outdated statement, broken source or misleading description, contact us and include the relevant URL and supporting information. We review reported issues and may correct, clarify, update or remove material. Substantive updates may be reflected in the article\'s updated date or an editor\'s note.</p>',
                ],
                [
                    'icon' => 'mail',
                    'title' => '8. Reader contributions and contact',
                    'html' => '<p>Messages, suggestions and feedback may be sent through the website <a href="/contact">contact form</a>. Please do not submit confidential, sensitive or legally privileged information unless we have expressly agreed to receive it. We may choose not to publish unsolicited submissions and may edit or decline material that is unlawful, abusive, misleading, promotional or unrelated to our editorial scope.</p>'
                        . '<p>Editorial enquiries and correction requests: <a href="mailto:hello@averpeak.com">hello@averpeak.com</a></p>',
                ],
                [
                    'icon' => 'file',
                    'title' => '9. Policy changes',
                    'html' => '<p>We may update this policy as our publishing practices, services or website change. The effective date at the top of this page indicates when the current version was last reviewed.</p>',
                ],
            ],
        ];
    }

    if ($slug === 'terms') {
        return [
            'eyebrow' => 'Legal Information',
            'title' => 'Terms & Disclaimer',
            'subtitle' => 'The terms that apply when you access Averpeak and use information published on this website.',
            'effective' => '18 December 2026',
            'lead' => 'By accessing or using the Averpeak website, you agree to these Terms & Disclaimer. If you do not agree, please do not use the website. These terms apply to website visitors and readers. Any paid project or consultancy engagement may also be governed by a separate proposal, statement of work or written agreement.',
            'sections' => [
                [
                    'icon' => 'users',
                    'title' => '1. About Averpeak',
                    'html' => '<p>Averpeak is a shared portfolio, case-study library and editorial platform operated by Ahsan Jannat and Siam Samin. The website provides information about digital growth services, including technical SEO, on-page SEO, Local SEO, Answer Engine Optimisation (AEO), Generative Engine Optimisation (GEO), content strategy, analytics and paid campaign support such as Meta Ads.</p>',
                ],
                [
                    'icon' => 'book',
                    'title' => '2. Website information is general',
                    'html' => '<p>Articles, guides, service descriptions, examples and other materials are provided for general information and educational purposes. They are not legal, financial, tax, accounting, cybersecurity or other regulated professional advice. You should assess your own circumstances and obtain qualified advice where appropriate.</p>',
                ],
                [
                    'icon' => 'chart',
                    'title' => '3. No guaranteed rankings, citations or campaign results',
                    'html' => '<p>Search engines, AI answer systems, social networks and advertising platforms are operated by third parties and may change their systems, policies, interfaces and eligibility requirements without notice. Averpeak does not control those systems and cannot guarantee specific search rankings, featured snippets, AI citations, map-pack positions, traffic levels, leads, sales, return on ad spend or other business outcomes.</p>'
                        . '<p>Any timelines, forecasts, examples, projections or historical results are illustrative and depend on factors including competition, website condition, content quality, budget, market demand, client approvals, technical implementation and third-party platform changes. Past performance is not a guarantee of future results.</p>',
                ],
                [
                    'icon' => 'file',
                    'title' => '4. Services and project engagements',
                    'html' => '<p>Information on the website does not by itself create a client relationship or constitute a binding offer. The scope, deliverables, fees, payment schedule, access requirements, responsibilities, timelines and termination terms for a project should be agreed in writing before work begins.</p>'
                        . '<p>Unless a written agreement states otherwise, clients remain responsible for the accuracy and legality of materials they provide, timely approvals, access permissions, product and service claims, privacy notices, advertising disclosures, and compliance with laws and platform policies applicable to their business.</p>',
                ],
                [
                    'icon' => 'globe',
                    'title' => '5. Advertising platforms and third-party services',
                    'html' => '<p>Paid media services may rely on third-party platforms such as Meta and other advertising, analytics or publishing tools. Platform approval, account access, delivery, targeting options, reporting, billing and performance are subject to each provider\'s terms, policies, technical availability and decisions. Platform spend, taxes and third-party fees are separate from Averpeak\'s service fees unless a written agreement expressly says otherwise.</p>'
                        . '<p>We are not responsible for a third-party platform\'s outages, policy decisions, account restrictions, algorithm changes, data discrepancies or service discontinuation.</p>',
                ],
                [
                    'icon' => 'image',
                    'title' => '6. Intellectual property and permitted use',
                    'html' => '<p>Unless otherwise stated, the website\'s original text, graphics, branding, layouts and other materials are owned by or licensed to Averpeak and are protected by applicable intellectual property laws. You may view, download or print reasonable portions for personal, non-commercial reference, provided you do not remove attribution or notices.</p>'
                        . '<p>You must not reproduce, republish, distribute, modify, sell or commercially exploit website materials without prior written permission, except where permitted by law. Third-party names, logos, screenshots and platform marks remain the property of their respective owners and are used for identification or commentary where appropriate.</p>',
                ],
                [
                    'icon' => 'shield',
                    'title' => '7. Acceptable use',
                    'html' => '<p>You agree not to:</p>'
                        . '<ul>'
                        . '<li>Use the website in a way that violates applicable law or another person\'s rights.</li>'
                        . '<li>Attempt unauthorised access to the admin area, hosting environment, accounts or other systems.</li>'
                        . '<li>Upload or transmit malware, harmful code, spam or deceptive material through the website.</li>'
                        . '<li>Interfere with website operation, security, availability or other visitors\' use.</li>'
                        . '<li>Misrepresent your identity or submit information you are not authorised to provide.</li>'
                        . '</ul>',
                ],
                [
                    'icon' => 'link',
                    'title' => '8. External links and third-party content',
                    'html' => '<p>The website may link to external resources for convenience or reference. A link does not necessarily mean that Averpeak endorses the external website, its operator, products or views. We do not control and are not responsible for third-party content, availability, terms or privacy practices.</p>',
                ],
                [
                    'icon' => 'scale',
                    'title' => '9. Disclaimers and limitation of liability',
                    'html' => '<p>The website and its content are provided on an "as is" and "as available" basis, to the extent permitted by law. We make reasonable efforts to keep information useful and current, but do not warrant that all content is complete, accurate, uninterrupted, error-free or suitable for every purpose.</p>'
                        . '<p>To the maximum extent permitted by applicable law, Averpeak and the people associated with it will not be liable for indirect, incidental, special or consequential loss, loss of profits, revenue, data, goodwill or business opportunity arising from use of, or inability to use, this website or reliance on general website content. Nothing in these terms excludes or limits liability that cannot lawfully be excluded or limited.</p>'
                        . '<p>Any liability arising from a paid engagement will be addressed in the separate written agreement for that engagement, subject to applicable law.</p>',
                ],
                [
                    'icon' => 'lock',
                    'title' => '10. Indemnity',
                    'html' => '<p>To the extent permitted by law, you agree to be responsible for claims, losses or expenses arising from your unlawful use of the website, your breach of these terms, or your infringement of another person\'s rights.</p>',
                ],
                [
                    'icon' => 'edit',
                    'title' => '11. Changes, availability and termination',
                    'html' => '<p>We may update, suspend, restrict or remove website content or functionality at any time, including to maintain security, improve the service or reflect changes in our work. We may update these terms by posting a revised version on this page. Continued use after an update means you accept the revised terms, to the extent permitted by law.</p>',
                ],
                [
                    'icon' => 'clock',
                    'title' => '12. Governing law',
                    'html' => '<p>These terms are governed by and interpreted under the laws of Bangladesh, subject to any mandatory consumer or statutory protections that apply in your place of residence.</p>',
                ],
                [
                    'icon' => 'mail',
                    'title' => '13. Contact',
                    'html' => '<p>Questions about these terms or a website-related concern: <a href="mailto:hello@averpeak.com">hello@averpeak.com</a></p>',
                ],
            ],
        ];
    }

    return [
        'eyebrow' => 'Legal Information',
        'title' => 'Privacy Policy',
        'subtitle' => 'How Averpeak collects, uses, stores and protects information submitted through this website.',
        'effective' => '18 December 2026',
        'lead' => 'This Privacy Policy explains how Averpeak handles personal information when you visit our website, submit an enquiry or interact with our public content. We aim to collect only the information needed to operate the website and respond to legitimate enquiries.',
        'sections' => [
            [
                'icon' => 'users',
                'title' => '1. Who operates this website',
                'html' => '<p>Averpeak is the shared portfolio, case-study library and editorial platform operated by Ahsan Jannat and Siam Samin. For privacy questions or requests about information submitted through this website, contact us at <a href="mailto:hello@averpeak.com">hello@averpeak.com</a>.</p>',
            ],
            [
                'icon' => 'file',
                'title' => '2. Information we collect',
                'html' => '<p>Depending on how you use the website, we may process the following information:</p>'
                    . '<ul>'
                    . '<li><strong>Contact form information:</strong> your name, email address, subject or website URL, and the message you submit.</li>'
                    . '<li><strong>Security and technical information:</strong> a one-way cryptographic hash derived from your IP address for spam prevention and rate-limit protection, together with standard server access logs such as request details, timestamps and technical diagnostics.</li>'
                    . '<li><strong>Essential session information:</strong> the admin area uses an essential session cookie needed to authenticate and maintain an authorised administrator session.</li>'
                    . '<li><strong>Information you choose to send:</strong> any additional details you voluntarily include in correspondence.</li>'
                    . '</ul>'
                    . '<p>Please do not include passwords, payment-card details, health information or other sensitive personal information in a general enquiry.</p>',
            ],
            [
                'icon' => 'chart',
                'title' => '3. How we use information',
                'html' => '<p>We use information for limited, practical purposes, including to:</p>'
                    . '<ul>'
                    . '<li>Read and respond to project enquiries, questions and requests.</li>'
                    . '<li>Assess whether an enquiry relates to our services and communicate relevant next steps.</li>'
                    . '<li>Protect the website and contact form against spam, abuse, suspicious activity and excessive requests.</li>'
                    . '<li>Maintain website functionality, diagnose errors and support the security of the admin area.</li>'
                    . '<li>Keep correspondence or project records where reasonably necessary for follow-up, administration or legitimate business records.</li>'
                    . '</ul>'
                    . '<p>We do not sell personal information submitted through the contact form. We do not use enquiry details for unrelated marketing campaigns unless you separately agree or another lawful basis permits it.</p>',
            ],
            [
                'icon' => 'cookie',
                'title' => '4. Cookies and similar technologies',
                'html' => '<p>The private admin area uses an essential session cookie to support administrator authentication, and browsers store your selected light or dark theme preference locally. With your permission, we use Google Tag Manager and Google Analytics to understand how the website is used (pages viewed, approximate location, device type and referral source). These analytics cookies are only enabled if you select Accept in the cookie notice; if you decline, they are not set. You can change your choice at any time through Cookie settings in the footer. Public search, category filters and FAQ filtering run locally against site content. Typefaces load from Google Fonts, and the hosting environment may process standard technical connection information needed to deliver pages securely.</p>'
                    . '<p>The public website does not use advertising trackers. Embedded videos load from YouTube only after you choose to play them. Should other non-essential cookies be added in the future, this policy will be updated accordingly.</p>',
            ],
            [
                'icon' => 'link',
                'title' => '5. Service providers and sharing',
                'html' => '<p>We rely on hosting, infrastructure and email service providers to run, secure and deliver website communications. Such providers process only the technical information necessary to perform their services and are not authorised to use enquiry data for unrelated marketing.</p>'
                    . '<p>We may disclose information where required by applicable law, to respond to valid legal process, to protect the website or the rights and safety of users, or in connection with a genuine business reorganisation. We do not otherwise disclose enquiry content to unrelated third parties.</p>',
            ],
            [
                'icon' => 'globe',
                'title' => '6. International processing',
                'html' => '<p>Website hosting, email or technical service providers may process information in countries other than the country from which you access the website. Where this occurs, we use reputable providers and take reasonable steps to protect information in accordance with applicable requirements.</p>',
            ],
            [
                'icon' => 'clock',
                'title' => '7. How long we keep information',
                'html' => '<p>We retain contact messages for as long as reasonably needed to respond to the enquiry, maintain relevant project or business correspondence, resolve disputes or meet applicable legal obligations. Security hashes, spam-protection counters and server logs are retained only for their security and operational period, and records no longer required are deleted or anonymised.</p>',
            ],
            [
                'icon' => 'lock',
                'title' => '8. Security',
                'html' => '<p>We use reasonable technical and organisational measures intended to protect information against accidental loss, unauthorised access, alteration or disclosure. Because no website, transmission method or storage system can be guaranteed completely secure, please avoid sending confidential credentials or sensitive records through a general contact form.</p>',
            ],
            [
                'icon' => 'mail',
                'title' => '9. Your choices and privacy requests',
                'html' => '<p>Depending on the laws that apply to you, you may have rights to request access to, correction of or deletion of personal information, or to object to or restrict certain processing. You may also ask questions about how your information is used. We may need to verify your identity before acting on a request and may retain limited information where we have a lawful reason to do so.</p>'
                    . '<p>To make a privacy request, email <a href="mailto:hello@averpeak.com">hello@averpeak.com</a> at any time and describe your request.</p>',
            ],
            [
                'icon' => 'users',
                'title' => '10. Children',
                'html' => '<p>This website and its services are intended for businesses and adult professionals, not for children. We do not knowingly seek to collect personal information from children; if you believe a child has submitted personal information, contact us so we can review and remove it.</p>',
            ],
            [
                'icon' => 'search',
                'title' => '11. Third-party websites',
                'html' => '<p>Our pages may link to external websites, portfolios, documentation or platforms. Those external sites operate under their own privacy notices and security practices, and we are not responsible for their content or data handling.</p>',
            ],
            [
                'icon' => 'shield',
                'title' => '12. Changes to this policy',
                'html' => '<p>We may revise this Privacy Policy when our website, tools, service providers or legal obligations change. The latest version will always be published on this page with its updated effective date.</p>',
            ],
        ],
    ];
}

function render_policy_page(string $slug, array $pageRow): void {
    $doc = policy_document_data($slug);
    $title = trim((string)($pageRow['title'] ?? '')) ?: $doc['title'];
    $subtitle = trim((string)($pageRow['intro'] ?? '')) ?: $doc['subtitle'];
    $siblings = [
        'editorial-policy' => ['Editorial Policy', 'Research, sourcing & evidence standards'],
        'privacy-policy' => ['Privacy Policy', 'Data collection, cookies & your rights'],
        'terms' => ['Terms & Disclaimer', 'Service boundaries, IP & liability terms'],
    ];
    ?>
<section class="policy-hero">
  <svg class="hero-orbital" viewBox="0 0 600 600" fill="none" aria-hidden="true">
    <circle cx="420" cy="210" r="240" stroke="currentColor" stroke-width="1"/>
    <circle cx="420" cy="210" r="165" stroke="currentColor" stroke-width="1" stroke-dasharray="4 6"/>
  </svg>
  <div class="wrap">
    <nav class="crumbs" aria-label="Breadcrumb"><a href="/">Home</a> / <span aria-current="page"><?= h($title) ?></span></nav>
    <div class="policy-hero-grid">
      <div class="policy-hero-copy">
        <div class="enquiry-eyebrow-row">
          <span class="enquiry-eyebrow-line" aria-hidden="true"></span>
          <p class="eyebrow"><?= h($doc['eyebrow']) ?></p>
        </div>
        <h1><?= h($title) ?></h1>
        <p class="lead"><?= h($subtitle) ?></p>
        <div class="policy-hero-meta">
          <span class="policy-hero-rule" aria-hidden="true"></span>
          <span class="pill">Effective: <?= h($doc['effective']) ?></span>
        </div>
      </div>

      <div class="policy-hero-art" aria-hidden="true">
        <?= policy_hero_artwork($slug) ?>
      </div>
    </div>
  </div>
</section>

<section class="wrap policy-body-wrap">
  <?php if (!empty($doc['lead'])): ?>
    <p class="policy-lead-note"><?= h($doc['lead']) ?></p>
  <?php endif; ?>

  <div class="policy-cards">
    <?php foreach ($doc['sections'] as $sec): ?>
      <article class="policy-card">
        <span class="policy-card-ico"><?= policy_svg_icon($sec['icon']) ?></span>
        <div class="policy-card-body">
          <h2><?= h($sec['title']) ?></h2>
          <?= $sec['html'] ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

  <div class="policy-switcher">
    <div class="policy-switcher-head">
      <p class="eyebrow">Averpeak Standards &amp; Policies</p>
      <a class="text-link" href="/contact">Questions? Contact Us →</a>
    </div>
    <div class="policy-switcher-grid">
      <?php foreach ($siblings as $sSlug => [$sName, $sDesc]): ?>
        <a class="policy-switch-card<?= $sSlug === $slug ? ' is-current' : '' ?>" href="/<?= h($sSlug) ?>"<?= $sSlug === $slug ? ' aria-current="page"' : '' ?>>
          <strong><?= h($sName) ?></strong>
          <span><?= h($sDesc) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php
}
