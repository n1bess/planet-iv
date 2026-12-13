<?php
/** @var array<string, mixed> $sector */
/** @var array<string, float|int> $rates */
echo $view->partial('game/buildings/mining', ['resource' => 'stahl', 'unit' => 'kg', 'sector' => $sector, 'rates' => $rates]);
