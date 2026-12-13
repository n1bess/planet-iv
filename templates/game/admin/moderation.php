<?php
/** @var string $csrf */
/** @var list<array<string, mixed>> $tickets */
/** @var list<array<string, mixed>> $reports */
?>
<?= $view->partial('game/admin/nav', ['currentPath' => '/game/admin/moderation']) ?>

<h2 class="section"><?= e(t('Offene Support-Tickets')) ?></h2>
<table class="row">
    <?php if ($tickets === []): ?><tr><td><?= e(t('Keine offenen Tickets.')) ?></td></tr><?php endif; ?>
    <?php foreach ($tickets as $ticket): ?>
        <tr>
            <td><?php if ($ticket['user_id'] !== null): ?><a class="link" href="/game/admin/players/<?= (int) $ticket['user_id'] ?>"><?= e($ticket['user_name'] ?? t('Gelöschter Spieler')) ?></a><?php else: ?><?= e(t('Gelöschter Spieler')) ?><?php endif; ?>
                <br><span class="small muted"><?= e(datetime((int) $ticket['created_at'])) ?></span></td>
            <td><?= e(t(\MarsBattle\Service\SupportService::CATEGORIES[(string) $ticket['category']] ?? (string) $ticket['category'])) ?></td>
            <td class="left"><?= nl2br(e($ticket['body'])) ?></td>
            <td><form method="post" action="/game/admin/tickets/<?= (int) $ticket['id'] ?>/close">
                <input type="hidden" name="_token" value="<?= e($csrf) ?>"><button type="submit" class="link-button"><?= e(t('Erledigt')) ?></button></form></td>
        </tr>
    <?php endforeach; ?>
</table>

<h2 class="section"><?= e(t('Gemeldete Forenbeiträge')) ?></h2>
<table class="row">
    <?php if ($reports === []): ?><tr><td><?= e(t('Keine Meldungen.')) ?></td></tr><?php endif; ?>
    <?php foreach ($reports as $report): ?>
        <tr>
            <td><a class="link" href="/game/forum/thread/<?= (int) $report['thread_id'] ?>#beitrag-<?= (int) $report['post_id'] ?>"><?= e($report['title']) ?></a> (<?= e(t('Beitrag {id}', ['id' => (string) (int) $report['post_id']])) ?>)</td>
            <td><?= e(t('gemeldet von {player}', ['player' => $report['reporter_name']])) ?></td>
            <td><form method="post" action="/game/admin/reports/<?= (int) $report['id'] ?>/resolve">
                <input type="hidden" name="_token" value="<?= e($csrf) ?>"><button type="submit" class="link-button"><?= e(t('Erledigt')) ?></button></form></td>
        </tr>
    <?php endforeach; ?>
</table>

<h2 class="section"><?= e(t('Rundmail an alle Spieler')) ?></h2>
<form method="post" action="/game/admin/broadcast" data-confirm="<?= e(t('Rundmail wirklich an alle Spieler senden?')) ?>">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <table class="form">
        <tr><td><?= e(t('Betreff')) ?></td><td><input type="text" name="subject" maxlength="100" required></td></tr>
        <tr><td><?= e(t('Text')) ?></td><td><textarea name="body" rows="6" required></textarea></td></tr>
        <tr><td></td><td><button type="submit"><?= e(t('Versenden')) ?></button></td></tr>
    </table>
</form>
<p class="small muted"><?= e(t('Die Rundmail erscheint als Systemnachricht und wird nicht übersetzt – bei Bedarf deutsch und englisch schreiben.')) ?></p>
