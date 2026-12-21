<?php
// Longer, keyword-focused sections for posts and case studies (v1). Added once; existing text and all figures stay unchanged.
// In posts, the part before <!--SPLIT--> goes after the introduction; the rest goes before the closing links.
function ext_posts_v1() {
    return [
        'search-visibility-stack-seo-aeo-geo' => <<<'EOT'
<h2>SEO vs AEO vs GEO: What Is the Difference?</h2>
<p>These three terms describe different places where a buyer can find you, not three separate marketing departments. The table below shows how I separate them when I plan a project.</p>
<table>
<thead><tr><th>Layer</th><th>Main goal</th><th>Where it shows up</th><th>What you optimize</th><th>How to measure it</th></tr></thead>
<tbody>
<tr><td><strong>SEO</strong></td><td>Rank pages and earn clicks</td><td>Classic Google and Bing results, Maps, Shopping</td><td>Crawlability, indexation, page experience, content, links, local signals</td><td>Impressions, clicks, rankings, conversions from organic</td></tr>
<tr><td><strong>AEO</strong></td><td>Be the extracted answer</td><td>Featured snippets, People Also Ask, voice answers, AI answer boxes</td><td>Question headings, answer-first paragraphs, lists, tables, FAQ and HowTo structure</td><td>Snippet ownership, PAA placements, click-through rate</td></tr>
<tr><td><strong>GEO</strong></td><td>Be cited and recommended</td><td>ChatGPT, Gemini, Perplexity, Google AI Overviews and AI Mode</td><td>Entity clarity, consistent facts, original data, authorship, crawler access</td><td>Citations in test prompts, branded demand, referral traffic from AI tools</td></tr>
</tbody>
</table>
<p>The important point is that the layers share the same foundation. A page that cannot be crawled or indexed cannot be extracted as an answer, and a page that is not trusted is unlikely to be cited by a generative model.</p>

<h2>What Is Generative Engine Optimization (GEO)?</h2>
<p>Generative engine optimization is the practice of making your brand, pages and facts easy for AI systems to find, understand and cite when they generate an answer. Where classic SEO asks "how do I rank for this query," GEO asks "when someone asks an AI assistant about my category, is my business named, described correctly and linked?"</p>
<p>In practice GEO is less mysterious than it sounds. It rewards the same fundamentals that good search marketing always rewarded, applied with more discipline:</p>
<ul>
<li><strong>One clear identity.</strong> Your business name, services, location, founders and credentials should read the same on your website, Google Business Profile, LinkedIn and directory listings.</li>
<li><strong>Self-contained, quotable passages.</strong> A model can only cite what it can lift cleanly. Short, specific, factual paragraphs beat long narrative.</li>
<li><strong>Original evidence.</strong> First-party data, documented case studies and named authors give a model something it cannot get anywhere else.</li>
<li><strong>Open crawler access.</strong> If your robots.txt or firewall blocks the crawlers that power an AI search product, that product cannot show you.</li>
</ul>

<!--SPLIT-->
<h2>Do You Still Need SEO If AI Answers Keep Growing?</h2>
<p>Yes. AI answer features draw on pages that search systems can already crawl, index and understand, and Google states that its AI features follow the same fundamentals as Search. Buyers also still verify claims by clicking through to a source before they contact a vendor. I treat SEO as the foundation that makes AEO and GEO possible, not as a rival strategy. Sites that skip the foundation usually find that no amount of answer formatting rescues pages that are not indexed.</p>

<h2>How to Rank in AI Search: A Practical Checklist</h2>
<ol>
<li><strong>Confirm indexation first.</strong> Check the Page Indexing report in Google Search Console for your commercial pages. Our guide on <a href="/blog/search-console-not-indexed-diagnosis-guide">diagnosing "Not indexed" pages</a> walks through this step by step.</li>
<li><strong>Review crawler rules.</strong> Look at robots.txt and any firewall or CDN bot rules. Blocking crawlers such as OAI-SearchBot or PerplexityBot prevents those products from retrieving your pages. Note that Google-Extended controls some Google AI uses but does not change how you appear in Google Search.</li>
<li><strong>Write answer-first sections.</strong> Put a direct 40 to 60 word answer under each question-style heading, then expand with nuance, steps and examples.</li>
<li><strong>Add structured data that matches the page.</strong> Use Organization, Person, Article, FAQPage or Product markup only where the content is visible on the page. Mismatched markup helps nobody.</li>
<li><strong>Publish proof.</strong> Link every claim to a case study, a dataset or a named expert. Our <a href="/case-studies/aeo-featured-snippets">AEO featured snippets case study</a> shows the before and after of this approach.</li>
<li><strong>Test real prompts.</strong> Keep a fixed list of 20 to 30 questions your buyers ask, run them monthly in the main AI tools, and record whether you are cited, mentioned or absent.</li>
</ol>

<h2>About llms.txt: Useful Convention, Not a Ranking Factor</h2>
<p>An llms.txt file is a proposed convention for giving language models a clean, text-only summary of a site. I publish one because it is cheap and harmless, but no major search engine has confirmed that it affects rankings or citations. Treat it as an optional extra after crawlability, content quality and entity consistency are solid, never as a substitute for them.</p>

<h2>How to Measure SEO, AEO and GEO Together</h2>
<ul>
<li><strong>Search Console:</strong> impressions, clicks and average position for commercial queries, plus the Page Indexing report.</li>
<li><strong>Snippet and PAA tracking:</strong> a rank tracker that reports featured snippet and People Also Ask ownership per keyword.</li>
<li><strong>Analytics referrals:</strong> sessions whose source is an AI product such as chatgpt.com or perplexity.ai. Volumes are small today, but the trend and the conversion rate are informative.</li>
<li><strong>Prompt testing:</strong> a fixed prompt list, logged monthly. Results vary between runs, so look for trends across many prompts rather than a single answer.</li>
<li><strong>Brand demand:</strong> growth in branded searches and direct visits often follows stronger AI and search visibility.</li>
</ul>

<h2>Common Mistakes When Adding AEO and GEO</h2>
<ul>
<li>Publishing large volumes of thin, generic AI-written pages that say nothing a competitor has not said.</li>
<li>Adding FAQ schema to pages that have no visible FAQ.</li>
<li>Treating one experiment, such as an llms.txt file, as the whole strategy.</li>
<li>Ignoring local and entity signals, so assistants describe the business with the wrong name, address or services.</li>
<li>Measuring only rankings and missing the zero-click value of being named in an answer.</li>
</ul>

<h2>Which Layer Should You Prioritize?</h2>
<ul>
<li><strong>Local service businesses:</strong> start with Google Business Profile, reviews and local pages, then add answer-first FAQs. See our <a href="/case-studies/local-seo-map-pack">Map Pack case study</a>.</li>
<li><strong>E-commerce stores:</strong> fix crawl, speed and product structure first, as in our <a href="/case-studies/ecommerce-technical-seo">technical SEO case study</a>, then build comparison and buying-guide content.</li>
<li><strong>Publishers and content sites:</strong> run a snippet gap analysis and restructure your best-ranking articles for extraction.</li>
<li><strong>B2B and consultancies:</strong> focus on entity clarity, named expertise, documented case studies and clear service pages.</li>
</ul>

<h2>Frequently Asked Questions</h2>
<h3>Is AEO replacing SEO?</h3>
<p>No. AEO is a layer on top of SEO. It changes how a page is written and structured so that an answer can be extracted, but the page still has to be crawled, indexed and trusted before that can happen.</p>
<h3>What is GEO in SEO?</h3>
<p>GEO stands for generative engine optimization. It means improving the chance that AI assistants and AI search features cite and correctly describe your business when they generate an answer.</p>
<h3>How long do SEO, AEO and GEO take to work?</h3>
<p>Technical fixes can show results within weeks once pages are recrawled, while authority, content and citations usually build over several months. The timeline depends on competition, site health and how much evidence you can publish. I do not promise fixed dates, and neither should anyone else.</p>
<h3>Do I need schema markup for AI search?</h3>
<p>Structured data is not a guarantee of citation, but accurate markup helps machines confirm who you are and what a page covers. Use it where it reflects visible content.</p>
<h3>Can a small business compete in AI search?</h3>
<p>Yes, particularly in specific niches and locations. Clear expertise, consistent business information and original proof matter more than size. If you would like help prioritizing, see our <a href="/services">services</a> or <a href="/contact">contact us</a>.</p>
EOT
        ,
        'search-console-not-indexed-diagnosis-guide' => <<<'EOT'
<h2>What Does "Not Indexed" Mean in Google Search Console?</h2>
<p>The Page Indexing report lists the URLs Google knows about and whether each one is stored in the Google index. "Not indexed" means a URL is not currently eligible to appear in search results. That is sometimes exactly what you want, such as for a login page, and sometimes a real visibility leak. The skill is telling the two apart quickly.</p>

<h2>Common Not Indexed Reasons and What to Do</h2>
<table>
<thead><tr><th>Status in Search Console</th><th>What it usually means</th><th>Typical action</th></tr></thead>
<tbody>
<tr><td>Crawled - currently not indexed</td><td>Google fetched the page but chose not to index it yet</td><td>Improve uniqueness and internal links, then wait</td></tr>
<tr><td>Discovered - currently not indexed</td><td>Google knows the URL but has not crawled it yet</td><td>Strengthen internal links, check server speed and sitemap quality</td></tr>
<tr><td>Duplicate without user-selected canonical</td><td>Several similar pages and no clear preferred version</td><td>Set a self-referencing canonical on the page you want indexed</td></tr>
<tr><td>Duplicate, Google chose different canonical than user</td><td>Google disagrees with your canonical hint</td><td>Make the pages genuinely different or consolidate them</td></tr>
<tr><td>Alternate page with proper canonical tag</td><td>The page points to another canonical URL</td><td>Usually fine; confirm the canonical target is indexed</td></tr>
<tr><td>Excluded by "noindex" tag</td><td>The page tells Google not to index it</td><td>Remove noindex only if the page should rank</td></tr>
<tr><td>Blocked by robots.txt</td><td>Googlebot is not allowed to crawl the URL</td><td>Fix the rule if the page should be crawled</td></tr>
<tr><td>Page with redirect</td><td>The URL redirects elsewhere</td><td>Expected for old URLs; keep chains to a single hop</td></tr>
<tr><td>Soft 404</td><td>The page looks empty or like an error but returns 200</td><td>Add real content or return a true 404 or 410</td></tr>
<tr><td>Not found (404)</td><td>The URL no longer exists</td><td>Fine for removed pages; redirect if it had value</td></tr>
</tbody>
</table>

<!--SPLIT-->
<h2>How to Fix "Crawled - Currently Not Indexed"</h2>
<p>This is the status that causes the most worry because Google has already seen the page. Waiting is sometimes the right answer for new URLs, but if a commercially important page stays here, work through these checks:</p>
<ol>
<li><strong>Test for intent overlap.</strong> Search your own site for the page's main topic. If two or three pages target the same query, merge them or differentiate them clearly.</li>
<li><strong>Add information a competitor does not have.</strong> Original photos, specifications, pricing context, data or first-hand experience give Google a reason to keep the page.</li>
<li><strong>Link to it from relevant hubs.</strong> Use descriptive anchor text from category pages, related articles and your main navigation or footer where it makes sense.</li>
<li><strong>Check rendering.</strong> Use the URL Inspection tool and compare the rendered HTML with what a visitor sees. Important content loaded only after user interaction may be missed.</li>
<li><strong>Remove or noindex true filler.</strong> If a template creates hundreds of near-empty pages, noindex or consolidate them so Google spends attention on your best URLs.</li>
</ol>

<h2>How to Fix "Discovered - Currently Not Indexed"</h2>
<p>When Google has discovered a URL but not crawled it, the bottleneck is usually priority or capacity rather than a penalty. Improve the signals that tell Google a URL is worth crawling soon: a clean XML sitemap that lists only indexable canonical URLs, strong internal links from pages that already get crawled often, fast server responses, and fewer low-value URLs competing for attention, such as endless parameter combinations.</p>

<h2>Does "Request Indexing" Work?</h2>
<p>The Request Indexing button in the URL Inspection tool asks Google to prioritize a crawl of one URL. It is useful for a new or updated important page, but it does not guarantee indexing, it has usage limits, and repeated clicks do not help. If a page keeps landing in a Not indexed status, the fix is on the page and in your site structure, not in the button.</p>

<h2>How to Validate a Fix</h2>
<ol>
<li>Make the change on the live page, such as adding unique content, correcting a canonical or removing an accidental noindex.</li>
<li>Run the URL Inspection tool and use the live test to confirm Google can fetch and render the page.</li>
<li>In the Page Indexing report, open the issue and select Validate Fix so Google rechecks the affected URLs.</li>
<li>Monitor the report over the following days and weeks. Validation can take time, so do not repeat the same change repeatedly.</li>
</ol>

<h2>Sitemaps and Indexing: What Matters</h2>
<ul>
<li>List only canonical, indexable URLs that return a 200 status.</li>
<li>Keep lastmod values honest and updated only when content truly changes.</li>
<li>Do not include redirected, noindexed or parameter URLs.</li>
<li>Submit the sitemap in Search Console and review the Sitemaps report for errors.</li>
</ul>

<h2>When Not Indexed Is Perfectly Fine</h2>
<p>A healthy site will always show some excluded URLs: internal search results, cart and checkout pages, tag archives you intentionally noindex, and redirected legacy URLs. A rising count is not an emergency by itself. Compare it against the number of pages that actually matter to revenue, and investigate only when important URLs are missing or when the count changes sharply after a release, migration or plugin update.</p>

<h2>Frequently Asked Questions</h2>
<h3>How long does it take for Google to index a new page?</h3>
<p>It varies from hours to several weeks depending on site authority, internal linking and crawl demand. New pages linked from frequently crawled sections usually get discovered faster.</p>
<h3>Why are my pages crawled but not indexed?</h3>
<p>Google crawled the page and decided it did not add enough unique value to include right now. Common causes are duplicate or near-duplicate content, thin pages and weak internal links.</p>
<h3>Should I resubmit my sitemap to fix Not indexed pages?</h3>
<p>Resubmitting rarely helps by itself. A sitemap only reports URLs; it does not make them worth indexing. Improve the pages and links first.</p>
<h3>Can too many Not indexed pages hurt my rankings?</h3>
<p>Not directly. The concern is when important pages are among them, or when low-value URLs waste crawl attention. Focus on the pages that drive leads and sales.</p>
<h3>Do I need a technical SEO audit?</h3>
<p>If key pages stay excluded after these checks, a structured audit of crawlability, canonicals, rendering and internal linking will find the cause. You can see an example in our <a href="/case-studies/ecommerce-technical-seo">e-commerce technical SEO case study</a>, or <a href="/contact">contact us</a> to discuss your site.</p>
EOT
        ,
        'earning-citations-google-ai-overviews' => <<<'EOT'
<h2>What Are Google AI Overviews?</h2>
<p>AI Overviews are generated summaries that Google shows for some searches, usually above the traditional results, with links to the sources that support the answer. A related experience, AI Mode, lets people ask longer, multi-step questions in a conversational format. In both, Google selects supporting web pages and displays them as links, which is why earning a citation matters for visibility even when the answer is shown on the results page.</p>

<h2>How to Get Cited in Google AI Overviews</h2>
<p>There is no special markup or file that guarantees inclusion. Google says that the same fundamentals that apply to Search apply to its AI features, so the work is about being a clearly useful, trustworthy source for the specific question being answered. This is the sequence I follow:</p>
<ol>
<li><strong>Make sure the page is indexed and snippet-eligible.</strong> If Google cannot index a page, it cannot be a source. Do not use nosnippet or restrictive snippet controls on pages you want cited.</li>
<li><strong>Choose questions you can answer better than anyone.</strong> Pick topics where you have first-hand experience, data or a documented process.</li>
<li><strong>Map the related sub-questions.</strong> Break the topic into the definitions, steps, costs, risks and comparisons a person would ask next.</li>
<li><strong>Write each section so it stands on its own.</strong> A reader, or a system, should be able to understand the section without the rest of the page.</li>
<li><strong>Show who wrote it and why they are credible.</strong> Name the author, link to their profile and cite the evidence behind claims.</li>
<li><strong>Keep the page current.</strong> Update statistics, screenshots and recommendations when the facts change.</li>
</ol>

<!--SPLIT-->
<h2>What Is Query Fan-Out?</h2>
<p>Query fan-out is the technique Google describes for answering complex questions: instead of running one search, the system issues several related searches across subtopics and sources, then combines the results. For you, this has a practical consequence. A page can be cited because it answers one sub-question extremely well, even if it is not the top result for the broad headline query. That is why a thorough page with clearly labelled sections often earns more AI visibility than a short page aimed at a single keyword.</p>

<h2>A Content Template for Citation-Ready Pages</h2>
<p>When I plan an article that should be useful to people and to AI systems, I use this structure:</p>
<ul>
<li><strong>Direct answer:</strong> two or three sentences under the main heading that fully answer the core question.</li>
<li><strong>Definition and scope:</strong> what the thing is and who it applies to.</li>
<li><strong>Process:</strong> numbered steps in the order they happen.</li>
<li><strong>Options and comparison:</strong> a table that compares the main alternatives on cost, time and fit.</li>
<li><strong>Risks and limits:</strong> when the approach fails or does not apply.</li>
<li><strong>Evidence:</strong> a case study, dataset or documented example.</li>
<li><strong>FAQ:</strong> short answers to the follow-up questions that real customers ask.</li>
</ul>

<h2>Does Structured Data Help AI Overviews?</h2>
<p>Structured data helps machines understand a page, and Google asks that markup match the visible content. It is not a switch that creates AI Overview citations. Use Article, Organization, Person, BreadcrumbList and, where genuinely appropriate, FAQPage or Product markup, and validate it. Our <a href="/case-studies/aeo-featured-snippets">AEO case study</a> shows how FAQ markup worked alongside rewritten, answer-first copy, not instead of it.</p>

<h2>E-E-A-T in Practice</h2>
<p>E-E-A-T stands for experience, expertise, authoritativeness and trustworthiness. It is a framework Google uses to describe quality, not a single score you can edit. Practical signals include:</p>
<ul>
<li><strong>Experience:</strong> first-hand detail such as your own screenshots, measurements and results.</li>
<li><strong>Expertise:</strong> named authors with a visible background and links to <a href="/about/ahsan-jannat">their profile</a>.</li>
<li><strong>Authoritativeness:</strong> mentions, links and citations from other reputable sources.</li>
<li><strong>Trust:</strong> accurate contact details, clear policies, transparent corrections and a secure site.</li>
</ul>

<h2>How to Track AI Overview Visibility</h2>
<p>AI visibility is harder to measure than rankings, so combine several signals instead of trusting one tool:</p>
<ul>
<li>Search Console performance data for the queries you target, watching impressions and click-through rate trends.</li>
<li>A saved list of target questions that you check manually each month and log as cited, mentioned or absent.</li>
<li>Third-party rank trackers that report AI Overview presence, treated as directional rather than exact.</li>
<li>Landing page conversion rates for visitors who arrive from informational queries.</li>
</ul>

<h2>Common Mistakes That Keep Pages Out of AI Answers</h2>
<ul>
<li>Writing around a keyword without answering the actual question.</li>
<li>Burying the answer after long introductions.</li>
<li>Publishing the same generic advice as every other site, with no original experience.</li>
<li>Blocking the page with noindex or snippet restrictions by accident.</li>
<li>Leaving outdated figures on a page about a fast-changing topic.</li>
</ul>

<h2>Frequently Asked Questions</h2>
<h3>How do I get my website into Google AI Overviews?</h3>
<p>Make sure the page is indexed and eligible for snippets, answer the question and its related sub-questions clearly, and support your answers with real expertise and evidence. There is no shortcut or special tag.</p>
<h3>Do I need to rank number one to be cited?</h3>
<p>No. Because of query fan-out, pages that answer a specific sub-question well can be cited even when they are not the top result for the broad query.</p>
<h3>Do AI Overviews reduce clicks?</h3>
<p>For some informational queries, people read the answer without clicking. Visitors who do click a cited source are often further along in their decision. Measure your own data in Search Console and analytics to see the effect on your site.</p>
<h3>Is AEO different from SEO?</h3>
<p>AEO builds on SEO. It focuses on writing and structuring pages so a direct answer can be extracted. You can read how the layers fit together in <a href="/blog/search-visibility-stack-seo-aeo-geo">the modern search visibility stack</a>.</p>
<h3>Can you help me plan AI search content?</h3>
<p>Yes. See our <a href="/services">services</a> or <a href="/contact">send a message</a> with your website address and goals.</p>
EOT
        ,
        'meta-pixel-conversions-api-attribution-guide' => <<<'EOT'
<h2>What Is the Meta Conversions API?</h2>
<p>The Conversions API, often shortened to CAPI, lets your server send conversion events to Meta directly, instead of relying only on code running in a visitor's browser. Because the event travels from your server, it is less exposed to the things that break browser tracking: ad blockers, strict browser privacy settings, shortened cookie lifetimes and failed script loads. Meta recommends running the Pixel and the Conversions API together so each can cover the gaps in the other.</p>

<h2>Why Meta Ads Attribution Breaks</h2>
<ul>
<li><strong>Browser privacy controls:</strong> Safari and other browsers limit cookie lifetimes and tracking scripts.</li>
<li><strong>iOS privacy changes:</strong> App tracking choices reduce the signals available from many iPhone users.</li>
<li><strong>Ad blockers:</strong> Some extensions stop the Pixel from firing at all.</li>
<li><strong>Implementation errors:</strong> duplicate events, missing values and wrong currencies quietly corrupt the data.</li>
<li><strong>Slow or blocked pages:</strong> a Pixel that loads late may miss fast checkouts.</li>
</ul>
<p>When Meta receives fewer, noisier conversion signals, its delivery system has less to learn from. The campaign can then look weaker than it really is, and money goes to the wrong audiences.</p>

<!--SPLIT-->
<h2>Required and Recommended Server Event Fields</h2>
<table>
<thead><tr><th>Field</th><th>Why it matters</th></tr></thead>
<tbody>
<tr><td>event_name</td><td>Must match the browser event name, such as Purchase or Lead</td></tr>
<tr><td>event_time</td><td>Unix timestamp of when the action happened; keep it accurate and recent</td></tr>
<tr><td>event_id</td><td>The key for deduplication; must match the browser eventID for the same action</td></tr>
<tr><td>action_source</td><td>Tells Meta where the event came from, for example website</td></tr>
<tr><td>event_source_url</td><td>The page where the action happened</td></tr>
<tr><td>user_data</td><td>Hashed email and phone, plus fbp, fbc, IP address and user agent, to improve matching</td></tr>
<tr><td>custom_data</td><td>Value, currency and content details for purchase and lead events</td></tr>
</tbody>
</table>

<h2>How to Set Up Pixel and Conversions API Step by Step</h2>
<ol>
<li><strong>Audit the current Pixel.</strong> Use Meta Pixel Helper and Events Manager to see which events fire and with what parameters.</li>
<li><strong>Define the events that matter.</strong> For e-commerce this is usually ViewContent, AddToCart, InitiateCheckout and Purchase. For lead generation it is Lead or a qualified-lead event.</li>
<li><strong>Choose an integration method.</strong> Many platforms offer a native or partner integration. Custom builds can send events from a server endpoint or a server-side tag container.</li>
<li><strong>Generate one event_id per action.</strong> Create it when the action happens and pass the same value to both the browser Pixel and the server call.</li>
<li><strong>Send the same event names from both channels.</strong> Mismatched names break deduplication.</li>
<li><strong>Hash and pass user data correctly.</strong> Normalize values first, then hash with SHA-256 as Meta specifies, and send the fbp and fbc identifiers when available.</li>
<li><strong>Validate in Test Events.</strong> Use the Test Events tool in Events Manager to confirm that browser and server events arrive and are marked as deduplicated.</li>
<li><strong>Monitor after launch.</strong> Check event volumes, match quality and any diagnostics warnings every week for the first month.</li>
</ol>

<h2>How to Tell If Deduplication Is Working</h2>
<p>In Events Manager, look at the overview for each event. A healthy redundant setup shows the same event received from both browser and server, with matching counts of unique events rather than double the true number of purchases. A common warning sign is conversions that suddenly double after enabling the Conversions API, which almost always means event_id values are missing or mismatched. Fix the IDs before you judge campaign performance.</p>

<h2>How to Improve Event Match Quality</h2>
<ul>
<li>Capture email and phone at checkout or on lead forms and send them hashed with every relevant event.</li>
<li>Pass the fbp cookie and the fbc value when a click ID is present.</li>
<li>Send the real client IP address and user agent from the visitor's request, not your server's.</li>
<li>Include a stable external_id, such as a customer or lead identifier.</li>
<li>Normalize data before hashing: trim spaces, lowercase emails and format phone numbers consistently.</li>
</ul>

<h2>Common Conversions API Mistakes</h2>
<ul>
<li>Sending events without an event_id, so duplicates inflate results.</li>
<li>Using different event names on the browser and the server.</li>
<li>Sending events late or with a wrong timestamp.</li>
<li>Forgetting value and currency on purchase events, which weakens optimization and ROAS reporting.</li>
<li>Hashing data twice, or sending unhashed personal data where hashing is required.</li>
<li>Collecting personal data without the consent your visitors and local law require.</li>
</ul>

<h2>Does Better Tracking Improve ROAS?</h2>
<p>Better tracking does not create demand, but it gives the delivery system more complete data and gives you more trustworthy reporting, which makes every other decision easier. In our fashion e-commerce restructure, tracking repair sat alongside funnel structure and creative testing, as described in the <a href="/case-studies/meta-ads-roas">Meta Ads ROAS case study</a>, where blended ROAS moved from 1.1x to 4.2x. I would never credit the Conversions API alone, because the result came from the combination.</p>

<h2>Frequently Asked Questions</h2>
<h3>Do I still need the Meta Pixel if I use the Conversions API?</h3>
<p>Meta recommends using both. The Pixel captures browser-side behavior, the Conversions API adds server-side reliability, and deduplication keeps the numbers accurate.</p>
<h3>What is Event Match Quality?</h3>
<p>Event Match Quality is a score in Events Manager that indicates how well the customer information you send can be matched to Meta accounts. Higher scores generally support better attribution and optimization.</p>
<h3>Why are my Meta Ads conversions lower than my store orders?</h3>
<p>Differences can come from privacy restrictions, attribution windows, blocked scripts or missing events. Meta reports conversions it can attribute, so some gap is normal, but a large unexplained one is a sign to audit your setup.</p>
<h3>How long does it take to set up the Conversions API?</h3>
<p>Platform integrations can be quick. Custom implementations take longer because they need development, testing and monitoring. Plan for validation time before you scale spend.</p>
<h3>Can you audit my Meta tracking?</h3>
<p>Yes. Read about our <a href="/services">Meta Ads services</a> or <a href="/contact">contact us</a> to request an audit.</p>
EOT
        ,
        'website-security-ranking-protection-seo' => <<<'EOT'
<h2>Does Website Security Affect SEO?</h2>
<p>Security affects SEO in two ways. First, HTTPS is a lightweight ranking signal and a basic trust requirement for browsers. Second, and far more costly, a compromised site can lose rankings, traffic and customer trust all at once when Google or browsers flag it as unsafe. For that reason I treat security as part of technical SEO, not as a separate IT topic.</p>

<h2>Is HTTPS a Google Ranking Factor?</h2>
<p>Yes, Google has confirmed that HTTPS is used as a ranking signal, although it is a small one. The larger benefits are indirect: browsers warn users about insecure pages, form submissions are protected, and referral data is preserved. Treat a correct HTTPS setup as a minimum requirement, not a competitive advantage.</p>

<!--SPLIT-->
<h2>HTTPS Migration Checklist</h2>
<ol>
<li>Install a valid certificate that covers every hostname you use, including www and non-www.</li>
<li>Redirect every HTTP URL to its HTTPS equivalent with a single 301 redirect.</li>
<li>Update internal links, canonical tags, hreflang and sitemap URLs to HTTPS.</li>
<li>Fix mixed content so no image, script, font or stylesheet loads over HTTP.</li>
<li>Add the HTTPS property in Google Search Console and submit the updated sitemap.</li>
<li>Enable HSTS only after you have confirmed that every subdomain works over HTTPS.</li>
<li>Monitor crawl errors and index coverage for several weeks after the change.</li>
</ol>

<h2>Security Headers That Protect Visitors</h2>
<table>
<thead><tr><th>Header</th><th>What it does</th></tr></thead>
<tbody>
<tr><td>Strict-Transport-Security (HSTS)</td><td>Tells browsers to use HTTPS only for your domain</td></tr>
<tr><td>Content-Security-Policy</td><td>Limits which scripts, styles and frames can load, reducing injection risk</td></tr>
<tr><td>X-Content-Type-Options</td><td>Stops browsers from guessing file types</td></tr>
<tr><td>X-Frame-Options or frame-ancestors</td><td>Controls whether your pages can be embedded in other sites</td></tr>
<tr><td>Referrer-Policy</td><td>Controls how much referrer information is shared</td></tr>
<tr><td>Permissions-Policy</td><td>Restricts browser features such as camera and location</td></tr>
</tbody>
</table>
<p>Security headers are not direct ranking factors, but they reduce the chance of the incidents that do damage rankings. Test changes carefully, because a strict Content-Security-Policy can break legitimate scripts if it is not configured with care.</p>

<h2>How a Hacked Website Loses Search Traffic</h2>
<p>Attackers who gain access often inject spam pages, hidden links or redirects. Google may then show security warnings, remove affected pages or apply a manual action for hacked content. Visitors who see a browser danger warning rarely continue. Even after a cleanup, trust returns slowly because crawlers need to recheck the site and reassess it. Prevention is much cheaper than recovery.</p>

<h2>Signs Your Website May Be Hacked</h2>
<ul>
<li>Search results show unfamiliar pages or titles about unrelated products on your domain.</li>
<li>Search Console reports Security issues or a manual action.</li>
<li>Visitors are redirected to other sites, particularly from mobile search results.</li>
<li>New admin users or unknown files appear in your CMS or hosting account.</li>
<li>Traffic or impressions drop suddenly without any change you made.</li>
</ul>

<h2>What to Do If Your Site Is Hacked</h2>
<ol>
<li><strong>Contain it.</strong> Change all passwords, revoke unknown users and, if needed, put the site in maintenance mode.</li>
<li><strong>Take a backup of the infected state</strong> for investigation, then restore from a clean backup if one exists.</li>
<li><strong>Remove malicious files, users and database entries,</strong> and update the CMS, themes and plugins.</li>
<li><strong>Find the entry point</strong> so you do not get reinfected, such as an outdated plugin or a leaked credential.</li>
<li><strong>Clean the index.</strong> Return a 404 or 410 for spam URLs, update your sitemap and use Search Console to request a review if you have a security issue or manual action.</li>
<li><strong>Monitor</strong> logs, file changes and Search Console closely for several weeks.</li>
</ol>

<h2>Security Habits That Protect Your SEO</h2>
<ul>
<li>Use strong, unique passwords and two-factor authentication on hosting, CMS and email accounts.</li>
<li>Keep core software, themes and plugins updated, and remove ones you do not use.</li>
<li>Keep automatic off-site backups and test that you can restore them.</li>
<li>Limit login attempts and restrict admin areas where you can.</li>
<li>Use a web application firewall or your host's security tools.</li>
<li>Monitor uptime, file integrity and Search Console security reports.</li>
</ul>
<p>Our own technical work applies the same principles, and our <a href="/case-studies/ecommerce-technical-seo">technical SEO case study</a> shows how a clean, crawlable foundation supports growth.</p>

<h2>Frequently Asked Questions</h2>
<h3>Can a hacked website lose its Google rankings?</h3>
<p>Yes. Spam injection, malware and redirects can cause warnings, removed pages and manual actions, and recovery can take weeks or months after cleanup.</p>
<h3>Does an SSL certificate improve SEO?</h3>
<p>HTTPS is a small ranking signal, but it is also required for user trust and for many modern browser features, so it is effectively mandatory.</p>
<h3>How do I know if Google has flagged my site as unsafe?</h3>
<p>Check the Security issues and Manual actions reports in Google Search Console, and look for browser warnings when you visit your own site.</p>
<h3>Should I use a security plugin on WordPress?</h3>
<p>A reputable security plugin or host-level firewall can help, but it does not replace updates, strong passwords, backups and removing unused plugins.</p>
<h3>Can you check my site's technical and security health?</h3>
<p>Yes. See our <a href="/services">services</a> or <a href="/contact">contact us</a> for a technical SEO and security review.</p>
EOT
        ,
    ];
}
function ext_cases_v1() {
    return [
        'furniture-ecommerce-in-house-seo' => [
            'challenge' => <<<'EOT'
### Why Search Visibility Matters for Furniture and Home Goods E-commerce

Furniture is a considered purchase. Buyers search by product type ("computer table design"), compare styles and prices, and often browse several stores before deciding. A brand that is well known offline can still lose these early searches to competitors that rank on page one, so strong offline recognition does not automatically translate into online sales.
EOT
            ,
            'strategy' => <<<'EOT'
### Why Tracking 372 Keywords Changes the Quality of Decisions

Tracking a large keyword set from a fixed baseline turns SEO from guesswork into measurement. Grouping keywords by intent, for example product searches, informational guides and comparison queries, shows which templates and content types deserve effort first, and it keeps the team honest about what actually moved.
EOT
            ,
            'implementation' => <<<'EOT'
### What In-House SEO Means in Practice

In-house SEO means the work is embedded in the brand's own day-to-day operation: product pages, category templates, content planning and campaign data sit under one plan. The benefit is speed and context. Product knowledge, stock changes and promotions can feed SEO decisions directly instead of waiting in an agency queue.
EOT
            ,
            'results' => <<<'EOT'
### How to Read These Ranking Numbers


- **Page 1** is where nearly all organic clicks happen, so the 76% page-1 share is the headline indicator of visibility.
- **Top 3** positions earn a disproportionate share of those clicks, which is why the 46% top-3 share matters.
- **82 keywords at #1** show where the brand now owns the result.
- Results are measured across the full tracked set, including keywords that did not reach the top 100, so the figures are not cherry-picked.
EOT
            ,
            'takeaways' => <<<'EOT'
### What Other E-commerce Brands Can Apply


- Fix templates and internal linking before scaling content volume.
- Track a large baseline keyword set and report it honestly, including misses.
- Use blog content to capture informational and comparison demand once the commercial pages are sound.
- Review Search Console data with sales data so ranking gains are tied to revenue.

### Frequently Asked Questions

**How long does e-commerce SEO take?** It depends on site health, competition and publishing speed. Technical and template fixes can be seen within weeks, while content and authority usually take several months. This project was measured over a February to June 2026 checkpoint and continues.

**What is the difference between in-house SEO and agency SEO?** In-house SEO is managed inside the brand's own team and processes, while agency SEO is delivered as an external service. Both can work. The deciding factor is how quickly decisions and changes reach the website.

**Can SEO and Meta Ads work together?** Yes. Paid campaigns can test messages and offers quickly, and search data shows which topics buyers actually look for. Read more about our approach on the [services page](/services).
EOT
            ,
        ],
        'ecommerce-technical-seo' => [
            'challenge' => <<<'EOT'
### What Is Technical SEO and Why Did It Matter Here?

Technical SEO is the work that lets search engines crawl, render and index a website reliably. When Googlebot hits broken redirect chains and hundreds of errors, it cannot consistently reach the pages that make money. Slow mobile loading adds a second penalty because it hurts both user experience and Core Web Vitals.
EOT
            ,
            'strategy' => <<<'EOT'
### Why Crawl Fixes Came Before Content

New product copy cannot rank if Google struggles to reach the page. The order of work matters: make every commercial URL reachable, make pages fast, then improve relevance with intent-based copy, internal links and structured data. Reversing that order wastes content investment.
EOT
            ,
            'implementation' => <<<'EOT'
### What a Technical SEO Audit Covers


- **Crawlability:** status codes, redirect chains, robots rules, sitemaps and orphan pages.
- **Indexation:** canonicals, duplicate content, thin pages and parameter handling.
- **Performance:** Core Web Vitals such as Largest Contentful Paint (LCP), images, scripts and rendering.
- **Structure and markup:** internal links, headings and JSON-LD for products, breadcrumbs and FAQs.
EOT
            ,
            'results' => <<<'EOT'
### How to Read the Results


- **LCP from 6.2s to 2.1s** moves the key mobile loading metric from poor into the range Google considers good, which is 2.5 seconds or less.
- **Crawl errors from 400+ to 0** means Googlebot can reach the site without hitting broken paths.
- **Average position from #42 to #11** shows the whole keyword set rising toward the first page, while **180+ new top-10 keywords** show where that became visible traffic.
EOT
            ,
            'takeaways' => <<<'EOT'
### E-commerce Technical SEO Checklist


- Crawl the whole site and fix 4xx errors and redirect chains.
- Measure Core Web Vitals on real mobile devices and fix the largest bottleneck first.
- Rewrite product and category copy around buyer search intent.
- Add Product, BreadcrumbList and FAQ structured data that matches visible content.
- Restructure internal links so important pages are not buried.

### Frequently Asked Questions

**How long does a technical SEO fix take to show results?** Crawl and speed fixes can influence rankings within weeks once Google recrawls the pages. This project reached its results within 90 days.

**What is a good LCP score?** Google recommends an LCP of 2.5 seconds or less for a good experience.

**Do I need a technical SEO audit?** If your site has crawl errors, slow mobile pages or pages missing from Google, an audit is the fastest way to find the cause. Learn how we work on the [services page](/services) or [contact us](/contact).
EOT
            ,
        ],
        'local-seo-map-pack' => [
            'challenge' => <<<'EOT'
### How the Google Map Pack Works

The Map Pack is the set of three local business listings that appears with a map for searches with local intent. Google describes local ranking as a combination of relevance, distance and prominence. A business can improve relevance and prominence, but it cannot change how far a searcher is, so profile quality, consistent information and reviews carry most of the controllable weight.
EOT
            ,
            'strategy' => <<<'EOT'
### Why Google Business Profile Came First

A complete, accurate Google Business Profile is the single most direct input for Map Pack visibility. Citation cleanup then protects it: when the business name, address and phone number match everywhere, search engines trust the listing more. A review workflow keeps that prominence growing after the first push.
EOT
            ,
            'implementation' => <<<'EOT'
### What Local SEO Work Covers


- **Profile:** the right primary and secondary categories, services, description, photos and regular posts.
- **Citations:** one consistent name, address and phone format across directories.
- **Reviews:** a simple, repeatable request process after each service, and polite replies to every review.
- **Website:** local service pages and LocalBusiness structured data that matches the profile.
EOT
            ,
            'results' => <<<'EOT'
### Reading the Local Results


- **#1 in the Map Pack** for core local queries is the visibility result.
- **GBP profile views +320%** shows more people finding the business on Google.
- **Local leads +150%** connects the visibility gain to enquiries.
- **Reviews from 3 to 47 (4.8 stars)** strengthens both ranking prominence and customer trust.
EOT
            ,
            'takeaways' => <<<'EOT'
### Local SEO Checklist for Service Businesses


- Claim and verify your profile, then choose categories carefully.
- Keep your name, address and phone number identical everywhere.
- Ask every satisfied customer for a review and respond to them all.
- Add location and service pages that match how people search.

### Frequently Asked Questions

**How do I rank in the Google Map Pack?** Improve profile completeness, keep business information consistent, earn genuine reviews and build relevant local pages.

**How many reviews do I need?** There is no fixed number. Steady, genuine reviews and strong ratings matter more than a target count.

**How long does local SEO take?** Some improvements are visible within weeks. This project reached #1 within 60 days, but results vary by competition. See our [services](/services) or [get in touch](/contact).
EOT
            ,
        ],
        'aeo-featured-snippets' => [
            'challenge' => <<<'EOT'
### What Are Featured Snippets and People Also Ask?

A featured snippet is the highlighted answer Google shows at the top of some results, taken from a web page. People Also Ask (PAA) is a related set of expandable questions. Both reward pages that answer a question directly and clearly. Many publishers have strong articles that never earn these placements because the answer is buried inside long paragraphs.
EOT
            ,
            'strategy' => <<<'EOT'
### Why Existing Rankings Were the Starting Point

Google generally extracts snippets from pages that already rank on or near the first page. That makes the opportunity analysis straightforward: find the URLs already in the top ten and restructure the answer, instead of writing new content and waiting for it to rank.
EOT
            ,
            'implementation' => <<<'EOT'
### What Answer Engine Optimization Involves


- **Answer-first writing:** a clear 40 to 60 word answer directly under a question heading.
- **Format to match the question:** paragraphs for definitions, lists for steps and tables for comparisons.
- **Question mapping:** using PAA data to match the exact wording people use.
- **Structured data:** FAQPage and HowTo markup only where the page really contains those formats.
EOT
            ,
            'results' => <<<'EOT'
### Reading the Results


- **8 featured snippets** and **30+ PAA placements** show direct answer ownership.
- **Search visibility +120%** reflects the wider gain in how often the publisher appeared.
- **CTR +45%** shows that better presentation earned more clicks without adding new backlinks.
EOT
            ,
            'takeaways' => <<<'EOT'
### How to Apply This to Your Content


- Start with pages that already rank in the top ten.
- Put the answer first, then the explanation.
- Match headings to real search questions.
- Track snippet ownership per keyword each month.

### Frequently Asked Questions

**What is Answer Engine Optimization?** It is the practice of structuring content so search engines and AI systems can extract a clear answer from it.

**How do I win a featured snippet?** Rank on or near page one, answer the question directly, and use the format that fits the query.

**Do snippets reduce clicks?** Sometimes, but in this project better answers still increased click-through rate. See how AEO fits with other layers in [our visibility stack guide](/blog/search-visibility-stack-seo-aeo-geo).
EOT
            ,
        ],
        'meta-ads-roas' => [
            'challenge' => <<<'EOT'
### What Is ROAS and Why Was 1.1x a Problem?

Return on ad spend (ROAS) is revenue divided by advertising spend. A ROAS of 1.1x means the account earned only slightly more revenue than it spent, which usually leaves no room for product cost, shipping and overhead. A single campaign serving every audience the same way also wastes budget on people at very different stages of buying.
EOT
            ,
            'strategy' => <<<'EOT'
### Why Funnel Structure Comes Before Creative

Cold audiences who have never heard of a brand behave differently from visitors who viewed a product or added it to a cart. Separating them lets each stage use the right message and budget, and it lets you read results clearly. Creative testing then improves each stage instead of guessing across all of them.
EOT
            ,
            'implementation' => <<<'EOT'
### What the Rebuild Involved in Practice


- **Cold awareness, warm engagement and hot conversion stages** so budgets match intent.
- **Custom Audiences** from site visitors, video viewers and past buyers.
- **Lookalike Audiences** modeled on the top purchasers.
- **Creative testing** across video, carousel and single-image formats.
- **Conversions API** alongside the Pixel to recover signals lost to browser privacy limits. Our guide to [Pixel and Conversions API attribution](/blog/meta-pixel-conversions-api-attribution-guide) explains the setup.
EOT
            ,
            'results' => <<<'EOT'
### Reading the Results


- **Blended ROAS 1.1x to 4.2x** is the whole-account improvement.
- **Retargeting ROAS 7.8x** shows how efficient warm audiences are when they are structured separately.
- **Cost per purchase -38%** and **paid social revenue +180%** show efficiency and growth moving together.
EOT
            ,
            'takeaways' => <<<'EOT'
### What to Take From This


- Separate funnel stages before scaling spend.
- Fix tracking so the algorithm sees real conversions.
- Test creative in a controlled way and keep the winners.

### Frequently Asked Questions

**What is a good ROAS for Meta Ads?** It depends on your margins. Your break-even ROAS is one divided by your profit margin, so a business with a 40% margin breaks even at 2.5x.

**Why is my Meta Ads ROAS low?** Common causes are weak tracking, no funnel structure, untested creative or targeting that is too broad.

**How many creatives should I test?** Enough to compare different hooks and formats meaningfully. This account used 12 variants. Explore our [Meta Ads services](/services) or [contact us](/contact).
EOT
            ,
        ],
        'migration-education-agency-organic-seo' => [
            'challenge' => <<<'EOT'
### Why Search Is Different for Migration and Education Services

People researching visas, study options and consulting services search carefully, compare providers and look for signs of trust. Because these decisions affect a person's future, search engines favor accurate, clearly sourced and experienced content. An agency that depends on non-organic channels alone misses the earlier research stage where many of these buyers first look.
EOT
            ,
            'strategy' => <<<'EOT'
### How Keyword Mapping Supports High-Consideration Services

Mapping each service and pathway to a specific page keeps the site organized: one page per intent, clear headings and no pages competing with each other. Supporting guides then answer the questions that applicants ask before they are ready to enquire.
EOT
            ,
            'implementation' => <<<'EOT'
### What the Work Involved


- **Competitor and search-intent research** to understand what people look for at each stage.
- **On-page restructuring** of service pages with clear headings, internal links and calls to action.
- **Supporting informational content** written for student and applicant questions, with sources where facts or requirements are stated.
EOT
            ,
            'results' => <<<'EOT'
### Reading the Results


- **+220% organic click growth** shows a large rise in qualified search visitors.
- **30+ priority keywords in the top 10** shows where the page structure worked.
- **200+ qualified enquiries** links the traffic to business results, which is the number that matters most.
EOT
            ,
            'takeaways' => <<<'EOT'
### Lessons for Consultancies and Service Agencies


- Build one strong page per service pathway.
- Publish accurate, current guidance and update it when requirements change.
- Measure enquiries, not only traffic.

### Frequently Asked Questions

**Can SEO help a migration or education consultancy?** Yes. It reaches people while they are researching and comparing options, before they contact an agency.

**How long does SEO take for a service agency?** This programme ran for 12 or more months. Many service businesses see early movement sooner, but compounding results take time.

**Is content accuracy important?** Very. For topics that affect important life decisions, accuracy and trust signals matter. See how we work on the [services page](/services).
EOT
            ,
        ],
        'aesthetic-clinic-local-seo' => [
            'challenge' => <<<'EOT'
### Why Local Search Matters for Aesthetic Clinics

People often search for a specific treatment together with a location, and they look at several clinics before booking a consultation. The clinics that appear first in Google Search and Google Maps usually receive the first calls, so visibility at this moment is valuable.
EOT
            ,
            'strategy' => <<<'EOT'
### Why Profile and Treatment Pages Work Together

The Google Business Profile helps the clinic appear in Maps and local results, while treatment pages on the website explain what is offered and answer questions. Together they connect a search to a consultation request.
EOT
            ,
            'implementation' => <<<'EOT'
### What Local SEO for Clinics Typically Covers


- **Profile accuracy:** categories, services, opening hours, photos and contact details.
- **Treatment pages:** one clear page per treatment, with relevant details and a booking path.
- **Local signals:** consistent business information and genuine patient reviews.
- **Responsible content:** claims about treatments should be accurate and follow the rules of your country and profession.
EOT
            ,
            'results' => <<<'EOT'
### Reading the Results


- **+180% local traffic growth** shows more people finding the clinic through local search.
- **Top 3 Local Pack visibility** places the clinic in the most clicked local positions.
- **170+ consultation calls** connects visibility to enquiries.
EOT
            ,
            'takeaways' => <<<'EOT'
### Frequently Asked Questions

**How can an aesthetic clinic get more consultation calls from Google?** Complete the Business Profile, build clear treatment pages and encourage genuine reviews.

**Do I need a page for every treatment?** Usually yes, because each treatment is searched for separately.

**How long does local SEO take for clinics?** Improvements can begin within weeks, though results depend on competition. Learn more on the [services page](/services) or [contact us](/contact).
EOT
            ,
        ],
        'international-geo-aeo-active-engagements' => [
            'challenge' => <<<'EOT'
### Why Entity Clarity Matters for Healthcare and EdTech

Search engines and AI assistants build an understanding of who a business is from many signals. When authority is split across domains, structured data is missing or titles are duplicated, those systems may describe an organisation incompletely or not at all. High-consideration categories such as clinics and education platforms depend heavily on trust.
EOT
            ,
            'strategy' => <<<'EOT'
### How GEO, AEO and Technical SEO Fit Together

Technical SEO makes pages crawlable and indexable. Answer Engine Optimization structures useful answers. Generative Engine Optimization makes the entity and its facts explicit and machine-readable. Treating them as one plan avoids fixing the same page three times.
EOT
            ,
            'implementation' => <<<'EOT'
### What These Engagements Include


- **Baseline audits:** Google Search Console, crawl, Core Web Vitals and content.
- **Canonical consolidation and clean sitemaps** so authority is not split.
- **Structured data** such as organisation and healthcare-specific markup where it applies.
- **An optional llms.txt file.** This is a proposed convention rather than a confirmed ranking factor, so it is treated as a low-priority extra.
- **Regular reporting** on a schedule that matches each programme.
EOT
            ,
            'results' => <<<'EOT'
### Our Reporting Policy

These programmes are in progress, so we only report verified milestones. Foundational work is live, and results will be added here as each scheduled checkpoint is completed. We would rather publish a smaller honest result than a large unproven one.
EOT
            ,
            'takeaways' => <<<'EOT'
### Frequently Asked Questions

**What is GEO for a clinic or education company?** It is the work of making the organisation, its services and its expertise clear to AI systems so they can describe and cite it accurately.

**Do you guarantee results?** No. We report measured outcomes after they are verified.

**Where can I learn more?** Read [our visibility stack guide](/blog/search-visibility-stack-seo-aeo-geo) or [contact us](/contact).
EOT
            ,
        ],
        'automotive-repair-local-seo-gbp' => [
            'challenge' => <<<'EOT'
### Why "Car Repair Near Me" Searches Are Valuable

Drivers who search for a repair shop are often ready to act, sometimes urgently. They tend to pick from the first few results on Google Maps. A workshop with an incomplete or inaccurate profile loses these high-intent customers to competitors that are easier to find and contact.
EOT
            ,
            'strategy' => <<<'EOT'
### Why Categories and Accuracy Come First

Google uses the profile categories, services and location data to decide which searches a business is relevant for. Getting those right is the quickest way to match what drivers search for. Consistent details then support trust.
EOT
            ,
            'implementation' => <<<'EOT'
### What Google Business Profile Optimization Covers for Repair Shops


- **Primary and secondary categories** that match the services offered.
- **Service lists and descriptions** in plain language.
- **Location and contact accuracy** across the profile and the website.
- **Photos and updates** that show the workshop and the work.
EOT
            ,
            'results' => <<<'EOT'
### Reading the Results


- **520+ Business Profile views** show greater discovery on Google.
- **170+ direction requests** show people planning a visit.
- **250+ call-button clicks** show customers ready to book or ask for help.

These are the actions that turn visibility into customers.
EOT
            ,
            'takeaways' => <<<'EOT'
### Frequently Asked Questions

**How do I get my auto repair shop to appear on Google Maps?** Verify your Business Profile, choose accurate categories and keep your details consistent.

**Which metrics should a local shop track?** Profile views, calls, direction requests and website clicks.

**Can you help my workshop?** See our [services](/services) or [contact us](/contact).
EOT
            ,
        ],
        'dental-clinic-local-seo' => [
            'challenge' => <<<'EOT'
### Why Local Visibility Matters for Dental Practices

People searching for a dentist usually search near where they live or work, and they choose among a small number of clinics shown on Google. Clear local visibility, accurate contact details and an easy path from Maps to the website make it easier for patients to choose and contact a practice.
EOT
            ,
            'strategy' => <<<'EOT'
### Why a Complete Business Profile Is the Foundation

A complete profile with accurate services and contact information tells Google what the clinic offers and where. Alignment between the profile and the website helps the right patients find the right information.
EOT
            ,
            'implementation' => <<<'EOT'
### What Dental Local SEO Typically Covers


- **Accurate services, hours and contact details** on the profile.
- **Consistent local signals** across the website and listings.
- **A clear path** from the Maps listing to the website and to booking by phone.
- **Responsible content** that is accurate and follows the rules for health information in your country.
EOT
            ,
            'results' => <<<'EOT'
### Reading the Results


- **350+ Business Profile views** show more patients finding the clinic.
- **200+ website clicks** show interest in learning more.
- **280+ call-button clicks** show patients ready to book or ask a question.
EOT
            ,
            'takeaways' => <<<'EOT'
### Frequently Asked Questions

**How does a dental clinic show up in "dentist near me" searches?** By having a complete, accurate Business Profile, consistent local information and genuine reviews.

**What should a dental clinic track?** Profile views, website clicks, call clicks and direction requests.

**Do you work with clinics?** Yes. See our [case studies](/case-studies/) and [contact us](/contact).
EOT
            ,
        ],
    ];
}
function apply_content_ext_v1(PDO $db) {
    $flag = $db->prepare('SELECT COUNT(*) FROM settings WHERE k=?'); $mark = $db->prepare('REPLACE INTO settings (k, v) VALUES (?, ?)');
    foreach (ext_posts_v1() as $slug => $add) {
        $key = 'ext_v1_post_' . $slug; $flag->execute([$key]); if ((int)$flag->fetchColumn()) continue;
        $st = $db->prepare('SELECT body FROM posts WHERE slug=?'); $st->execute([$slug]); $body = $st->fetchColumn(); if ($body === false) continue;
        $body = (string)$body; [$front, $back] = array_pad(explode('<!--SPLIT-->', $add, 2), 2, '');
        $first = stripos($body, '<h2'); $last = strripos($body, '<h2');
        if ($first === false) $new = $body . "\n" . $front . $back;
        elseif ($first === $last) $new = substr($body, 0, $first) . $front . $back . "\n" . substr($body, $first);
        else $new = substr($body, 0, $first) . $front . "\n" . substr($body, $first, $last - $first) . $back . "\n" . substr($body, $last);
        $db->prepare('UPDATE posts SET body=? WHERE slug=?')->execute([$new, $slug]); $mark->execute([$key, '1']);
    }
    foreach (ext_cases_v1() as $slug => $fields) {
        $key = 'ext_v1_cs_' . $slug; $flag->execute([$key]); if ((int)$flag->fetchColumn()) continue;
        $st = $db->prepare('SELECT * FROM case_studies WHERE slug=?'); $st->execute([$slug]); $row = $st->fetch(PDO::FETCH_ASSOC); if (!$row) continue;
        foreach ($fields as $col => $add) {
            if (!array_key_exists($col, $row)) continue;
            $db->prepare("UPDATE case_studies SET $col=? WHERE slug=?")->execute([trim((string)$row[$col]) === '' ? $add : rtrim((string)$row[$col]) . "\n\n" . $add, $slug]);
        }
        $mark->execute([$key, '1']);
    }
}
