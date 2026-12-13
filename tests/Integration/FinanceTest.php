<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Game\GameException;
use MarsBattle\Tests\TestCase;

final class FinanceTest extends TestCase
{
    public function testInvestmentPaysInterestAfterMaturity(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Banker');
        $this->setBuilding($sector, 'datenkern', 1, 4);
        $before = $this->stock($sector)['geld'];

        $this->app->finance()->invest($user, $sector, 2, 100000); // 5 Tage, 5 % pro Tag
        self::assertEqualsWithDelta($before - 100000, $this->stock($sector)['geld'], 0.01);
        $investment = $this->app->finance()->investments($user)[0];
        self::assertSame(125000, (int) $investment['payout']);

        try {
            $this->app->finance()->payout($user, (int) $investment['id'], $sector);
            self::fail('Vorzeitige Auszahlung darf nicht gehen.');
        } catch (GameException) {
        }

        $this->clock->advance(5 * 86400);
        $beforePayout = $this->stock($sector)['geld'];
        self::assertSame(125000, $this->app->finance()->payout($user, (int) $investment['id'], $sector));
        self::assertEqualsWithDelta($beforePayout + 125000, $this->stock($sector)['geld'], 0.01);
        self::assertSame([], $this->app->finance()->investments($user));
    }

    public function testTransferMovesMoneyAndNotifiesRecipient(): void
    {
        ['user' => $sender, 'sector' => $sector] = $this->player('Spender');
        ['user' => $recipient, 'sector' => $recipientSector] = $this->player('Glueckspilz', rich: false);
        $this->setResources($recipientSector);
        $this->setBuilding($sector, 'datenkern', 1, 4);

        $this->app->finance()->transfer($sender, $sector, 'Glueckspilz', 5000);

        self::assertEqualsWithDelta(5000.0, $this->stock($recipientSector)['geld'], 0.01);
        $report = $this->app->messenger()->box($recipient, 'berichte', 1)['messages'][0];
        self::assertSame('Überweisung', $report['subject']);
    }

    public function testHackOutcomesDependOnRoll(): void
    {
        ['user' => $hacker, 'sector' => $sector] = $this->player('Hacker');
        ['user' => $victim, 'sector' => $victimSector] = $this->player('Opfer');
        $this->setBuilding($sector, 'datenkern', 1, 4);
        $target = $this->app->sectors()->find($victimSector);
        self::assertNotNull($target);
        [$x, $y] = [(int) $target['x'], (int) $target['y']];

        $traced = $this->app->finance()->hack($hacker, $sector, $x, $y, 'lager', roll: 10);
        self::assertSame('enttarnt', $traced['result']);
        $trace = $this->app->messenger()->box($victim, 'berichte', 1)['messages'][0];
        self::assertStringContainsString('Hacker', (string) $trace['body']);

        $success = $this->app->finance()->hack($hacker, $sector, $x, $y, 'gebaeude', roll: 99);
        self::assertSame('erfolg', $success['result']);
        $report = $this->app->finance()->hackReport($hacker, (int) $success['report_id']);
        self::assertNotNull($report);
        self::assertSame('zentrale', $report['data'][0]['type']);
    }

    public function testTunnelScoutsImproveHacking(): void
    {
        ['user' => $hacker, 'sector' => $sector] = $this->player('Datendieb');
        ['sector' => $victimSector] = $this->player('Datenquelle');
        $this->setBuilding($sector, 'datenkern', 1, 4);
        $target = $this->app->sectors()->find($victimSector);
        self::assertNotNull($target);
        [$x, $y] = [(int) $target['x'], (int) $target['y']];

        // Wurf 64 + Stufe 1 = 65: unter der Erfolgsschwelle von 75.
        self::assertNotSame('erfolg', $this->app->finance()->hack($hacker, $sector, $x, $y, 'lager', roll: 64)['result']);

        $this->setUnits($sector, 'tunnelspaeher', 5);
        self::assertSame(10, $this->app->finance()->hackBonus($sector));
        self::assertSame('erfolg', $this->app->finance()->hack($hacker, $sector, $x, $y, 'lager', roll: 64)['result']);

        $this->setUnits($sector, 'tunnelspaeher', 50);
        self::assertSame(20, $this->app->finance()->hackBonus($sector), 'Bonus ist gedeckelt');

        // Cyberkriegsführung: +2 je Stufe
        $this->setUnits($sector, 'tunnelspaeher', 0);
        $this->app->db->insert('research', ['user_id' => $hacker, 'type' => 'cyberkrieg', 'level' => 5]);
        self::assertSame('erfolg', $this->app->finance()->hack($hacker, $sector, $x, $y, 'lager', roll: 64)['result']);
    }

    public function testCreditsCanBeTransferredToOwnSector(): void
    {
        ['user' => $user, 'sector' => $home] = $this->player('Siedlerin');
        $this->setBuilding($home, 'datenkern', 1, 4);
        $this->app->db->execute('UPDATE users SET expansion_points = 100, expansion_updated_at = ? WHERE id = ?', [$this->clock->now(), $user]);
        $x = 1;
        while (!$this->app->sectors()->isFree($x, 40)) {
            ++$x;
        }
        $colony = $this->app->sectors()->found($user, $x, 40, 'Kolonie');
        $this->setResources($colony);
        $before = $this->stock($home)['geld'];

        $this->app->finance()->transferToSector($user, $home, $x, 40, 25000);

        self::assertEqualsWithDelta(25000.0, $this->stock($colony)['geld'], 0.01);
        self::assertEqualsWithDelta($before - 25000, $this->stock($home)['geld'], 0.01);
        self::assertSame([], $this->app->messenger()->box($user, 'berichte', 1)['messages'], 'Eigene Umbuchungen erzeugen keinen Bericht.');

        $this->expectExceptionMessage('identisch');
        $sector = $this->app->sectors()->find($home);
        self::assertNotNull($sector);
        $this->app->finance()->transferToSector($user, $home, (int) $sector['x'], (int) $sector['y'], 1);
    }

    public function testCreditsCanBeTransferredToForeignSectorByCoordinates(): void
    {
        ['user' => $sender, 'sector' => $home] = $this->player('Goenner');
        ['user' => $recipient, 'sector' => $target] = $this->player('Empfaengerin', rich: false);
        $this->setBuilding($home, 'datenkern', 1, 4);
        $this->setResources($target);
        $sector = $this->app->sectors()->find($target);
        self::assertNotNull($sector);

        $this->app->finance()->transferToSector($sender, $home, (int) $sector['x'], (int) $sector['y'], 5000);

        self::assertEqualsWithDelta(5000.0, $this->stock($target)['geld'], 0.01);
        $report = $this->app->messenger()->box($recipient, 'berichte', 1)['messages'][0];
        self::assertStringContainsString('Goenner', (string) $report['body']);
    }

    public function testTransferFormListsOwnSectorsAndBooksTransfer(): void
    {
        ['user' => $user, 'sector' => $home] = $this->player('Formularin');
        $this->setBuilding($home, 'datenkern', 1, 4);
        $this->app->db->execute('UPDATE users SET expansion_points = 100, expansion_updated_at = ? WHERE id = ?', [$this->clock->now(), $user]);
        $colony = $this->app->sectors()->found($user, 2, 44, 'Aussenposten');
        $this->setResources($colony);
        $this->loginAs($user);

        $page = $this->get('/game/buildings/datenkern?tab=ueberweisung');
        self::assertStringContainsString('Eigener Sektor: Aussenposten (2|44)', $page->body);
        self::assertStringContainsString('Anderer Spieler (Startsektor)', $page->body);

        $this->post('/game/finance/transfer', ['target' => 'sektor:' . $colony, 'amount' => 7000]);
        self::assertSame(['Die Überweisung wurde ausgeführt.'], $this->flashes('success'));
        self::assertEqualsWithDelta(7000.0, $this->stock($colony)['geld'], 0.01);
    }

    public function testFinanceFunctionsRequireTheBuilding(): void
    {
        ['user' => $user, 'sector' => $sector] = $this->player('Ohnebank');

        $this->expectExceptionMessage('Datenkern');
        $this->app->finance()->invest($user, $sector, 1, 100);
    }
}
