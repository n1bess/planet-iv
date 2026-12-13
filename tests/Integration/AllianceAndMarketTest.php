<?php

declare(strict_types=1);

namespace MarsBattle\Tests\Integration;

use MarsBattle\Game\GameException;
use MarsBattle\Tests\TestCase;

final class AllianceAndMarketTest extends TestCase
{
    public function testAllianceLifecycle(): void
    {
        ['user' => $founder] = $this->player('Gruender');
        ['user' => $member] = $this->player('Mitglied');

        $allianceId = $this->app->alliances()->found($founder, 'MB', 'Mars Brigade', 'passwort');

        try {
            $this->app->alliances()->join($member, $allianceId, 'falsch');
            self::fail('Falsches Passwort');
        } catch (GameException) {
        }
        $this->app->alliances()->join($member, $allianceId, 'passwort');
        self::assertCount(2, $this->app->alliances()->members($allianceId));

        // Nur Admins dürfen Mitglieder verwalten.
        try {
            $this->app->alliances()->manageMember($member, $founder, 'kick');
            self::fail('Mitglied darf nicht kicken');
        } catch (GameException) {
        }

        $this->app->alliances()->manageMember($founder, $member, 'kick');
        self::assertCount(1, $this->app->alliances()->members($allianceId));
        self::assertNotEmpty($this->app->alliances()->logEntries($allianceId, 'kick'));

        $this->app->alliances()->leave($founder);
        self::assertNull($this->app->alliances()->find($allianceId), 'Leere Allianz wird aufgelöst');
    }

    public function testAllianceNamesAreUnique(): void
    {
        ['user' => $a] = $this->player('Erster');
        ['user' => $b] = $this->player('Zweiter');
        $this->app->alliances()->found($a, 'TAG', 'Name', 'passwort');

        $this->expectExceptionMessage('vergeben');
        $this->app->alliances()->found($b, 'tag', 'Anders', 'passwort');
    }

    public function testMarketOfferAndPurchaseWithDelivery(): void
    {
        ['user' => $seller, 'sector' => $sellerSector] = $this->player('Haendler');
        ['user' => $buyer, 'sector' => $buyerSector] = $this->player('Kaeufer');
        $this->setBuilding($sellerSector, 'raumhafen', 1, 4);
        $this->setBuilding($buyerSector, 'raumhafen', 1, 4);
        // Unterhalb der Lagerkapazität bleiben, sonst verfällt die Lieferung.
        $this->setResources($buyerSector, geld: 1_000_000, stahl: 1000);
        $this->setResources($sellerSector, geld: 1_000_000, stahl: 5000);
        $sellerStahl = $this->stock($sellerSector)['stahl'];
        $buyerStahl = $this->stock($buyerSector)['stahl'];
        $sellerGeld = $this->stock($sellerSector)['geld'];

        $this->app->market()->createOffer($seller, $sellerSector, 1, 'stahl', 1000, 2.5);
        self::assertEqualsWithDelta($sellerStahl - 1000, $this->stock($sellerSector)['stahl'], 0.01);

        $offer = $this->app->market()->offers(1)[0];
        $this->app->market()->buy($buyer, $buyerSector, (int) $offer['id'], 400);

        self::assertEqualsWithDelta($sellerGeld + 1000, $this->stock($sellerSector)['geld'], 0.01);
        self::assertSame(600, (int) $this->app->market()->offers(1)[0]['quantity']);

        $delivery = $this->app->db->fetch("SELECT arrives_at FROM movements WHERE kind = 'delivery'");
        self::assertNotNull($delivery);
        $this->travel((int) $delivery['arrives_at'] - $this->clock->now());
        self::assertEqualsWithDelta($buyerStahl + 400, $this->stock($buyerSector)['stahl'], 0.01);

        $this->app->market()->withdraw($seller, (int) $offer['id']);
        self::assertEqualsWithDelta($sellerStahl - 400, $this->stock($sellerSector)['stahl'], 0.01);
    }
}
