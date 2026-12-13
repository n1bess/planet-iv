<?php
/** @var string $csrf */
/** @var array<string, mixed> $player */
/** @var array<string, mixed> $user angemeldeter Admin */
/** @var int $now */
$id = (int) $player['id'];
$roles = [1 => t('Spieler'), 2 => t('Moderator'), 3 => t('Administrator')];
$banned = \MarsBattle\Service\AdminService::isBanned($player, $now);
$self = $id === (int) $user['id'];
$token = '<input type="hidden" name="_token" value="' . e($csrf) . '">';
$playerField = '<input type="hidden" name="player" value="' . $id . '">';
?>
<?= $view->partial('game/admin/nav', ['currentPath' => '/game/admin/players/' . $id]) ?>

<h2 class="section"><?= e($player['name']) ?>
    <?php if ($banned): ?><span class="chip chip-danger"><?= e(t('gesperrt')) ?></span><?php endif; ?></h2>
<?php if ($banned): ?>
    <div class="flash flash-error">
        <?= e($player['banned_until'] === null ? t('Dauerhaft gesperrt.') : t('Gesperrt bis {date}.', ['date' => datetime((int) $player['banned_until'])])) ?>
        <?= e(t('Grund: {reason}', ['reason' => (string) $player['ban_reason']])) ?>
    </div>
<?php endif; ?>

<div class="columns">
    <table class="list wide">
        <tr><td><?= e(t('E-Mail')) ?></td><td><?= e($player['email']) ?></td></tr>
        <tr><td><?= e(t('Rolle')) ?></td><td><?= e($roles[(int) $player['role']] ?? '') ?></td></tr>
        <tr><td><?= e(t('Registriert')) ?></td><td><?= e(datetime((int) $player['created_at'])) ?><?= $player['activated_at'] === null ? ' · ' . e(t('nicht freigeschaltet')) : '' ?></td></tr>
        <tr><td><?= e(t('Zuletzt aktiv')) ?></td><td><?= (int) $player['last_active_at'] > 0 ? e(datetime((int) $player['last_active_at'])) : '–' ?></td></tr>
        <tr><td><?= e(t('Letzte IP-Adresse')) ?></td><td><?= e($player['last_ip'] !== '' ? $player['last_ip'] : '–') ?> <span class="small muted"><?= e(mb_substr((string) $player['last_user_agent'], 0, 80)) ?></span></td></tr>
        <tr><td><?= e(t('Punkte')) ?></td><td><?= e(fmt((int) $player['points'])) ?></td></tr>
        <tr><td><?= e(t('Allianz')) ?></td><td><?= $player['alliance_tag'] !== null ? e('[' . $player['alliance_tag'] . '] ' . $player['alliance_name']) : '–' ?></td></tr>
        <tr><td><?= e(t('Status')) ?></td><td><?= e((int) $player['vacation_mode'] === 1 ? t('Urlaub') : ($player['deletion_requested_at'] !== null ? t('Löschung beantragt') : '–')) ?></td></tr>
        <tr><td><?= e(t('Öffentliches Profil')) ?></td><td><a class="link" href="/player/<?= e(rawurlencode((string) $player['name'])) ?>">/player/<?= e($player['name']) ?></a></td></tr>
    </table>
</div>

<h2 class="section"><?= e(t('Verbundene Accounts')) ?></h2>
<p>
    <strong><?= e(t('Gleiche IP-Adresse:')) ?></strong>
    <?php foreach ($player['same_ip'] as $other): ?><a class="chip chip-danger" href="/game/admin/players/<?= (int) $other['id'] ?>"><?= e($other['name']) ?></a> <?php endforeach; ?>
    <?= $player['same_ip'] === [] ? e(t('keine')) : '' ?><br>
    <strong><?= e(t('Eingetragene Netzwerke:')) ?></strong>
    <?php foreach ($player['networks'] as $other): ?><a class="chip" href="/game/admin/players/<?= (int) $other['id'] ?>"><?= e($other['name']) ?></a> <?php endforeach; ?>
    <?= $player['networks'] === [] ? e(t('keine')) : '' ?>
</p>

<div class="columns">
    <div class="wide">
        <h3><?= e(t('Credit-Überweisungen')) ?></h3>
        <table class="list small">
            <?php if ($player['transfers'] === []): ?><tr><td class="muted"><?= e(t('keine')) ?></td></tr><?php endif; ?>
            <?php foreach ($player['transfers'] as $tr): ?>
                <tr><td><?= e(date_only((int) $tr['created_at'])) ?></td>
                    <td><?= e(($tr['sender_name'] ?? '?') . ' → ' . ($tr['recipient_name'] ?? '?')) ?></td>
                    <td class="right"><?= e(fmt((int) $tr['amount'])) ?> ₡</td></tr>
            <?php endforeach; ?>
        </table>
    </div>
    <div class="wide">
        <h3><?= e(t('Rohstofflieferungen')) ?></h3>
        <table class="list small">
            <?php if ($player['deliveries'] === []): ?><tr><td class="muted"><?= e(t('keine')) ?></td></tr><?php endif; ?>
            <?php foreach ($player['deliveries'] as $d): ?>
                <tr><td><?= e(date_only((int) $d['created_at'])) ?></td>
                    <td><?= e(($d['sender_name'] ?? '?') . ' → ' . ($d['recipient_name'] ?? '?')) ?></td>
                    <td class="right"><?= e(t('{steel} kg Stahl, {water} l Wasser, {uranium} kg Uran', ['steel' => (float) $d['stahl'], 'water' => (float) $d['wasser'], 'uranium' => (float) $d['uran']])) ?></td></tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<h2 class="section"><?= e(t('Maßnahmen')) ?></h2>
<?php if ($self): ?>
    <p class="muted"><?= e(t('Das ist dein eigenes Konto – Verwarnen, Sperren und Rollenwechsel sind hier nicht möglich.')) ?></p>
<?php else: ?>
    <div class="admin-actions">
        <form method="post" action="/game/admin/players/<?= $id ?>/warn" class="box">
            <?= $token ?>
            <strong><?= e(t('Verwarnen')) ?></strong>
            <textarea name="text" rows="3" maxlength="2000" required placeholder="<?= e(t('Grund der Verwarnung (geht als Systemnachricht an den Spieler)')) ?>"></textarea>
            <button type="submit"><?= e(t('Verwarnung schicken')) ?></button>
        </form>

        <?php if ($banned): ?>
            <form method="post" action="/game/admin/players/<?= $id ?>/unban" class="box" data-confirm="<?= e(t('Sperre wirklich aufheben?')) ?>">
                <?= $token ?>
                <strong><?= e(t('Sperre aufheben')) ?></strong>
                <button type="submit"><?= e(t('Entsperren')) ?></button>
            </form>
        <?php else: ?>
            <form method="post" action="/game/admin/players/<?= $id ?>/ban" class="box" data-confirm="<?= e(t('Spieler wirklich sperren?')) ?>">
                <?= $token ?>
                <strong><?= e(t('Sperren')) ?></strong>
                <label><input type="radio" name="duration" value="befristet" checked> <?= e(t('für')) ?>
                    <input type="number" class="tiny" name="days" value="3" min="1" max="365"> <?= e(t('Tage')) ?></label>
                <label><input type="radio" name="duration" value="dauerhaft"> <?= e(t('dauerhaft')) ?></label>
                <input type="text" name="reason" maxlength="255" required placeholder="<?= e(t('Grund (sieht der Spieler beim Login)')) ?>">
                <button type="submit"><?= e(t('Sperren')) ?></button>
            </form>
        <?php endif; ?>

        <form method="post" action="/game/admin/players/<?= $id ?>/role" class="box">
            <?= $token ?>
            <strong><?= e(t('Rolle')) ?></strong>
            <select name="role"><?php foreach ($roles as $value => $label): ?><option value="<?= $value ?>"<?= (int) $player['role'] === $value ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select>
            <button type="submit"><?= e(t('Ändern')) ?></button>
        </form>

        <form method="post" action="/game/admin/players/<?= $id ?>/password" class="box" data-confirm="<?= e(t('Link zum Zurücksetzen des Passworts an {email} schicken?', ['email' => (string) $player['email']])) ?>">
            <?= $token ?>
            <strong><?= e(t('Passwort')) ?></strong>
            <span class="small muted"><?= e(t('Schickt dem Spieler einen Link, mit dem er selbst ein neues Passwort festlegt.')) ?></span>
            <button type="submit"><?= e(t('Link verschicken')) ?></button>
        </form>
    </div>
<?php endif; ?>

<h2 class="section"><?= e(t('Namen ändern')) ?></h2>
<div class="admin-actions">
    <form method="post" action="/game/admin/players/<?= $id ?>/rename" class="box">
        <?= $token ?>
        <strong><?= e(t('Spielername')) ?></strong>
        <input type="text" name="name" value="<?= e($player['name']) ?>" maxlength="20" required>
        <button type="submit"><?= e(t('Umbenennen')) ?></button>
    </form>
    <?php foreach ($player['sectors'] as $sector): ?>
        <form method="post" action="/game/admin/sectors/<?= (int) $sector['id'] ?>/rename" class="box">
            <?= $token . $playerField ?>
            <strong><?= e(t('Sektor ({x}|{y})', ['x' => (string) (int) $sector['x'], 'y' => (string) (int) $sector['y']])) ?></strong>
            <input type="text" name="name" value="<?= e($sector['name']) ?>" maxlength="25" required>
            <button type="submit"><?= e(t('Umbenennen')) ?></button>
        </form>
    <?php endforeach; ?>
    <?php if ($player['alliance_id'] !== null): ?>
        <form method="post" action="/game/admin/alliances/<?= (int) $player['alliance_id'] ?>/rename" class="box">
            <?= $token . $playerField ?>
            <strong><?= e(t('Allianz')) ?></strong>
            <input type="text" class="short" name="tag" value="<?= e($player['alliance_tag']) ?>" maxlength="5" required aria-label="<?= e(t('Tag')) ?>">
            <input type="text" name="name" value="<?= e($player['alliance_name']) ?>" maxlength="50" required aria-label="<?= e(t('Name')) ?>">
            <button type="submit"><?= e(t('Umbenennen')) ?></button>
        </form>
    <?php endif; ?>
</div>

<h2 class="section"><?= e(t('Protokoll zu diesem Spieler')) ?></h2>
<?= $view->partial('game/admin/log_table', ['entries' => $player['log']]) ?>
