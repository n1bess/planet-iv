<?php /** @var \MarsBattle\Core\Imprint $imprint */ ?>
<h1>Impressum <img src="/image/ui/imprint.svg" alt=""></h1>
<p>Angaben gemäß § 5 DDG:</p>
<?= $view->partial('partials/imprint_operator', ['country' => '']) ?>

<h2>Kontakt</h2>
<?php if ($imprint->email !== ''): ?>
<p>E-Mail: <span class="reversed"><?= e(\MarsBattle\Core\Imprint::reversed($imprint->email)) ?></span> – oder über das <a class="link" href="/contact">Kontaktformular</a>.</p>
<?php else: ?>
<p>Über das <a class="link" href="/contact">Kontaktformular</a>.</p>
<?php endif; ?>

<h2>Haftungsausschluss</h2>
<p><strong>Haftung für Inhalte</strong></p>
<p>Die Inhalte unserer Seiten wurden mit größter Sorgfalt erstellt. Für die Richtigkeit, Vollständigkeit und Aktualität
    der Inhalte können wir jedoch keine Gewähr übernehmen. Als Diensteanbieter sind wir für eigene Inhalte auf diesen
    Seiten nach den allgemeinen Gesetzen verantwortlich. Wir sind jedoch nicht verpflichtet, übermittelte oder
    gespeicherte fremde Informationen zu überwachen oder nach Umständen zu forschen, die auf eine rechtswidrige
    Tätigkeit hinweisen. Bei Bekanntwerden von entsprechenden Rechtsverletzungen werden wir diese Inhalte umgehend entfernen.</p>
<p><strong>Haftung für Links</strong></p>
<p>Unser Angebot enthält Links zu externen Webseiten Dritter, auf deren Inhalte wir keinen Einfluss haben. Für die
    Inhalte der verlinkten Seiten ist stets der jeweilige Anbieter oder Betreiber verantwortlich. Bei Bekanntwerden von
    Rechtsverletzungen werden wir derartige Links umgehend entfernen.</p>
<p><strong>Urheberrecht</strong></p>
<p>Die durch die Seitenbetreiber erstellten Inhalte und Werke auf diesen Seiten unterliegen dem deutschen Urheberrecht.
    Alle Grafiken des Spiels sind eigene Werke von Planet IV.</p>

<h2>Datenschutz</h2>
<p>Für die Teilnahme am Spiel speichern wir Spielername, E-Mail-Adresse, ein sicher gehashtes Passwort sowie zur
    Missbrauchserkennung die zuletzt verwendete IP-Adresse und den Browser. Diese Daten werden nicht an Dritte
    weitergegeben und mit der Löschung des Accounts entfernt. Es werden nur technisch notwendige Cookies (Sitzung) verwendet. Die gewählte Sprache wird in deinem Account gespeichert.</p>
<p>Gemäß Art. 21 DSGVO widerspreche ich jeder kommerziellen Verwendung und Weitergabe meiner Daten.</p>
