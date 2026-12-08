<?php

namespace Tests\Unit;

use App\Enums\League;
use App\Models\User;
use PHPUnit\Framework\TestCase;

class LeagueTest extends TestCase
{
    public function test_elo_tiers_match_the_ticket(): void
    {
        $this->assertSame(League::Bronze, League::fromElo(0));
        $this->assertSame(League::Bronze, League::fromElo(999));
        $this->assertSame(League::Silver, League::fromElo(1000));
        $this->assertSame(League::Silver, League::fromElo(1399));
        $this->assertSame(League::Gold, League::fromElo(1400));
        $this->assertSame(League::Gold, League::fromElo(1799));
        $this->assertSame(League::Platinum, League::fromElo(1800));
        $this->assertSame(League::Platinum, League::fromElo(2199));
        $this->assertSame(League::Master, League::fromElo(2200));
        $this->assertSame(League::Master, League::fromElo(3000));
    }

    public function test_user_get_league(): void
    {
        $user = new User(['elo' => 1450]);

        $this->assertSame(League::Gold, $user->getLeague());
    }

    public function test_is_higher_than(): void
    {
        $this->assertTrue(League::Gold->isHigherThan(League::Silver));
        $this->assertFalse(League::Silver->isHigherThan(League::Gold));
        $this->assertFalse(League::Gold->isHigherThan(League::Gold));
    }
}
