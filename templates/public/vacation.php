<?php
/** @var string $csrf */
/** @var array<string, mixed> $user */
?>
<h1><?= e(t('Urlaubsmodus')) ?> <img src="/image/ui/vacation.svg" alt=""></h1>
<p><?= e(t('Dein Account befindet sich seit {date} im Urlaubsmodus. Während des Urlaubs ruht die Produktion deiner Sektoren.', ['date' => datetime((int) $user['vacation_since'])])) ?></p>
<form method="post" action="/vacation/end">
    <input type="hidden" name="_token" value="<?= e($csrf) ?>">
    <button type="submit"><?= e(t('Urlaubsmodus beenden')) ?></button>
</form>
