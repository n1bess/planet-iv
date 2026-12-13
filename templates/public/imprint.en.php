<?php /** @var \MarsBattle\Core\Imprint $imprint */ ?>
<h1>Imprint <img src="/image/ui/imprint.svg" alt=""></h1>
<p class="small muted">This is a courtesy translation. Only the <a class="link" href="/language/de?zurueck=/imprint">German version</a> is legally binding.</p>
<p>Information pursuant to § 5 DDG (German Digital Services Act):</p>
<?= $view->partial('partials/imprint_operator', ['country' => 'Germany']) ?>

<h2>Contact</h2>
<?php if ($imprint->email !== ''): ?>
<p>Email: <span class="reversed"><?= e(\MarsBattle\Core\Imprint::reversed($imprint->email)) ?></span> – or via the <a class="link" href="/contact">contact form</a>.</p>
<?php else: ?>
<p>Via the <a class="link" href="/contact">contact form</a>.</p>
<?php endif; ?>

<h2>Disclaimer</h2>
<p><strong>Liability for content</strong></p>
<p>The content of our pages has been created with the utmost care. However, we cannot guarantee that the content is correct,
    complete or up to date. As a service provider we are responsible for our own content on these pages in accordance with
    general law. We are, however, not obliged to monitor transmitted or stored third-party information or to investigate
    circumstances that indicate illegal activity. As soon as we become aware of any infringement, we will remove such content immediately.</p>
<p><strong>Liability for links</strong></p>
<p>Our website contains links to external third-party websites over whose content we have no influence. The respective
    provider or operator is always responsible for the content of linked pages. As soon as we become aware of any
    infringement, we will remove such links immediately.</p>
<p><strong>Copyright</strong></p>
<p>The content and works created by the site operators on these pages are subject to German copyright law.
    All graphics in the game are original works of Planet IV.</p>

<h2>Privacy</h2>
<p>To take part in the game we store your player name, email address and a securely hashed password, and – to detect
    abuse – the most recently used IP address and browser. This data is not passed on to third parties and is removed
    when the account is deleted. Only technically necessary cookies (session) are used. Your chosen language is stored
    in your account.</p>
<p>In accordance with Art. 21 GDPR, I object to any commercial use and disclosure of my data.</p>
