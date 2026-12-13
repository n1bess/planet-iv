<?php
/** @var string $csrf */
/** @var \MarsBattle\Game\Catalog $catalog */
?>
<section class="hero">
    <div class="hero-inner">
        <div>
            <span class="eyebrow"><?= e(t('Kostenloses Strategie-Browserspiel')) ?></span>
            <h1><?= t('Erobere den <em>roten Planeten</em>') ?></h1>
            <p class="hero-lead">
                <?= e(t('Die Erde ist unbewohnbar, der Mars die neue Heimat – und heiß umkämpft. Baue deine Kolonie auf, erforsche neue Technologien, schmiede Allianzen und verteidige deine Sektoren gegen rivalisierende Fraktionen.')) ?>
            </p>
            <div class="hero-actions">
                <a class="btn" href="/register"><?= e(t('Kostenlos mitspielen')) ?></a>
                <a class="btn btn-ghost" href="#features"><?= e(t('Mehr erfahren')) ?></a>
            </div>
            <div class="hero-stats">
                <div><strong><?= e(count($catalog->buildingTypes())) ?></strong><span><?= e(t('Gebäude')) ?></span></div>
                <div><strong>18</strong><span><?= t('Einheiten &amp; Anlagen') ?></span></div>
                <div><strong>9</strong><span><?= e(t('Technologien')) ?></span></div>
                <div><strong>0 €</strong><span><?= e(t('werbefrei')) ?></span></div>
            </div>
        </div>

        <div class="card login-card" id="login">
            <div class="card-body">
                <h2><?= e(t('Willkommen zurück')) ?></h2>
                <form method="post" action="/login">
                    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
                    <div class="field">
                        <label for="login-name"><?= e(t('Spielername')) ?></label>
                        <input class="input" id="login-name" name="name" type="text" autocomplete="username" required>
                    </div>
                    <div class="field">
                        <label for="login-password"><?= e(t('Passwort')) ?></label>
                        <input class="input" id="login-password" name="password" type="password" autocomplete="current-password" required>
                    </div>
                    <button class="btn-block" type="submit"><?= e(t('Spiel starten')) ?></button>
                    <div class="meta">
                        <a href="/forgot-password"><?= e(t('Passwort vergessen?')) ?></a>
                        <a href="/register"><?= e(t('Neu hier?')) ?></a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<section class="landing-section" id="features">
    <div class="section-title">
        <h2><?= e(t('Warum Planet IV?')) ?></h2>
        <p><?= e(t('Ein klassisches Aufbau- und Strategiespiel im Browser – ohne Download, ohne Werbung, ohne Bezahlvorteile.')) ?></p>
    </div>
    <div class="feature-grid">
        <article class="card feature">
            <div class="feature-icon"><img src="/image/buildings/colony-hub.svg" alt=""></div>
            <h3><?= e(t('Spielspaß')) ?></h3>
            <p><?= e(t('Strategie-Browsergame in der nahen Zukunft: der Besiedlung des Mars.')) ?></p>
        </article>
        <article class="card feature">
            <div class="feature-icon"><img src="/image/resources/credits.svg" alt=""></div>
            <h3><?= e(t('Kostenlos')) ?></h3>
            <p><?= e(t('Rein privat finanziert – es wird keine Werbung eingeblendet.')) ?></p>
        </article>
        <article class="card feature">
            <div class="feature-icon"><img src="/image/buildings/orbital-relay.svg" alt=""></div>
            <h3><?= e(t('Einfach')) ?></h3>
            <p><?= e(t('Durchdachte Oberfläche, die auf Desktop und Smartphone leicht zu verstehen ist.')) ?></p>
        </article>
        <article class="card feature">
            <div class="feature-icon"><img src="/image/units/colonial-militia.svg" alt=""></div>
            <h3><?= e(t('Fair')) ?></h3>
            <p><?= e(t('Anfängerschutz, kein Angriff auf Spieler im Urlaub, keine käuflichen Vorteile.')) ?></p>
        </article>
        <article class="card feature">
            <div class="feature-icon"><img src="/image/research/basic-research.svg" alt=""></div>
            <h3><?= e(t('Vielfältig')) ?></h3>
            <p><?= e(t('{buildings} Gebäude, 18 Einheiten und Anlagen, 9 Technologien, Handel und Allianzen.', ['buildings' => count($catalog->buildingTypes())])) ?></p>
        </article>
    </div>
</section>

<section class="landing-section">
    <div class="section-title">
        <h2><?= e(t('In drei Schritten zur Herrschaft')) ?></h2>
        <p><?= e(t('Vom ersten Bauplatz bis zum eroberten Nachbarsektor.')) ?></p>
    </div>
    <div class="steps">
        <article class="card step">
            <img src="/image/buildings/regolith-smelter.svg" alt="">
            <h3><?= e(t('Sektor aufbauen')) ?></h3>
            <p><?= e(t('Errichte Regolith-Schmelze, Eisbohrer und Kernreaktor auf 13 Bauplätzen und sichere dir Rohstoffe.')) ?></p>
        </article>
        <article class="card step">
            <img src="/image/units/dust-runner.svg" alt="">
            <h3><?= e(t('Armee ausbilden')) ?></h3>
            <p><?= e(t('Garnison, Rover-Werk und Waffenwerk liefern Truppen und Verteidigungsanlagen.')) ?></p>
        </article>
        <article class="card step">
            <img src="/image/ui/flag-red.svg" alt="">
            <h3><?= e(t('Mars erobern')) ?></h3>
            <p><?= e(t('Greife fremde Sektoren an und übernimm sie – oder schließe Frieden und handle.')) ?></p>
        </article>
    </div>
</section>

<section class="landing-section">
    <div class="story">
        <div>
            <span class="eyebrow"><?= e(t('Die Geschichte')) ?></span>
            <h2><?= e(t('Das Zeitalter des Kolonialismus hat begonnen')) ?></h2>
            <p class="muted"><?= e(t('Unser erdnächster Planet bietet nicht nur eine neue Heimat, sondern ist reich an Rohstoffen. Diese Erkenntnis ließ die Menschheit in viele kleine militante Gruppen zersplittern.')) ?></p>
            <a class="btn btn-ghost" href="/rules"><?= e(t('Spielregeln lesen')) ?></a>
        </div>
        <blockquote>
            <?= e(t('„Zu Beginn des 21. Jahrhunderts wurde unsere Heimat, die Erde, unbewohnbar. Noch heute kämpfen die Fraktionen um die Herrschaft über den Mars.“')) ?>
        </blockquote>
    </div>
</section>
