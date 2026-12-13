<?php

declare(strict_types=1);

namespace MarsBattle;

use MarsBattle\Core\Clock;
use MarsBattle\Core\Config;
use MarsBattle\Core\Database;
use MarsBattle\Core\Imprint;
use MarsBattle\Core\Mailer;
use MarsBattle\Core\Maintenance;
use MarsBattle\Game\AchievementService;
use MarsBattle\Game\Catalog;
use MarsBattle\Game\CombatService;
use MarsBattle\Game\Economy;
use MarsBattle\Game\FinanceService;
use MarsBattle\Game\GameEngine;
use MarsBattle\Game\MarketService;
use MarsBattle\Game\Messenger;
use MarsBattle\Game\MovementService;
use MarsBattle\Game\OrderService;
use MarsBattle\Game\PointsService;
use MarsBattle\Game\QuestService;
use MarsBattle\Game\ResearchService;
use MarsBattle\Game\SectorService;
use MarsBattle\Game\UnitService;
use MarsBattle\Game\WorldService;
use MarsBattle\Http\Session;
use MarsBattle\Service\AccountService;
use MarsBattle\Service\AdminService;
use MarsBattle\Service\AllianceService;
use MarsBattle\Service\AuthService;
use MarsBattle\Service\ContractService;
use MarsBattle\Service\ForumService;
use MarsBattle\Service\ImageUploader;
use MarsBattle\Service\ServerStatus;
use MarsBattle\Service\SupportService;
use MarsBattle\View\View;

/**
 * Einfacher Service-Container: erzeugt jeden Dienst bei Bedarf genau einmal.
 * Bewusst ohne Framework – die Abhängigkeiten sind hier vollständig sichtbar.
 */
final class App
{
    /** @var array<string, object> */
    private array $instances = [];

    public function __construct(
        public readonly Config $config,
        public readonly Database $db,
        public readonly Session $session,
        public readonly Clock $clock = new Clock(),
        private readonly ?Mailer $mailerOverride = null,
        private readonly ?ImageUploader $uploaderOverride = null,
    ) {}

    /**
     * @template T of object
     * @param class-string<T> $id
     * @param callable(): T $factory
     * @return T
     */
    private function shared(string $id, callable $factory): object
    {
        $instance = $this->instances[$id] ??= $factory();
        assert($instance instanceof $id);

        return $instance;
    }

    public function projectRoot(): string
    {
        return $this->config->projectRoot();
    }

    public function catalog(): Catalog
    {
        return $this->shared(Catalog::class, fn(): Catalog => Catalog::load($this->projectRoot() . '/config/game.php'));
    }

    public function maintenance(): Maintenance
    {
        return $this->shared(Maintenance::class, fn(): Maintenance => Maintenance::fromConfig($this->config));
    }

    public function view(): View
    {
        return $this->shared(View::class, function (): View {
            $view = new View($this->projectRoot() . '/templates');
            $view->share('imprint', Imprint::fromConfig($this->config));
            $view->share('sourceUrl', $this->config->httpsUrl('SOURCE_URL'));

            return $view;
        });
    }

    public function mailer(): Mailer
    {
        return $this->mailerOverride ?? $this->shared(Mailer::class, fn(): Mailer => new Mailer(
            $this->config->get('MAIL_DRIVER', 'log'),
            $this->config->get('MAIL_FROM', 'system@planetiv.de'),
            $this->projectRoot() . '/storage/logs/mail.log',
        ));
    }

    public function uploader(): ImageUploader
    {
        return $this->uploaderOverride ?? $this->shared(ImageUploader::class, fn(): ImageUploader => new ImageUploader($this->projectRoot() . '/public'));
    }

    public function economy(): Economy
    {
        return $this->shared(Economy::class, fn(): Economy => new Economy($this->db, $this->catalog()));
    }

    public function messenger(): Messenger
    {
        return $this->shared(Messenger::class, fn(): Messenger => new Messenger($this->db, $this->clock));
    }

    public function engine(): GameEngine
    {
        return $this->shared(GameEngine::class, fn(): GameEngine => new GameEngine($this->db, $this->economy(), $this->messenger(), $this->combat(), $this->points(), $this->units()));
    }

    public function combat(): CombatService
    {
        return $this->shared(CombatService::class, fn(): CombatService => new CombatService(
            $this->db,
            $this->catalog(),
            $this->economy(),
            $this->sectors(),
            $this->messenger(),
            $this->clock,
            $this->achievements(),
        ));
    }

    public function achievements(): AchievementService
    {
        return $this->shared(AchievementService::class, fn(): AchievementService => new AchievementService($this->db, $this->catalog(), $this->messenger(), $this->clock));
    }

    public function points(): PointsService
    {
        return $this->shared(PointsService::class, fn(): PointsService => new PointsService($this->db, $this->catalog()));
    }

    public function sectors(): SectorService
    {
        return $this->shared(SectorService::class, fn(): SectorService => new SectorService($this->db, $this->catalog(), $this->economy(), $this->clock, $this->points()));
    }

    public function units(): UnitService
    {
        return $this->shared(UnitService::class, fn(): UnitService => new UnitService($this->db, $this->catalog(), $this->economy(), $this->sectors(), $this->clock));
    }

    public function quests(): QuestService
    {
        return $this->shared(QuestService::class, fn(): QuestService => new QuestService($this->db, $this->catalog(), $this->economy(), $this->sectors(), $this->clock));
    }

    public function research(): ResearchService
    {
        return $this->shared(ResearchService::class, fn(): ResearchService => new ResearchService($this->db, $this->catalog(), $this->economy(), $this->sectors(), $this->clock));
    }

    public function orders(): OrderService
    {
        return $this->shared(OrderService::class, fn(): OrderService => new OrderService($this->db));
    }

    public function finance(): FinanceService
    {
        return $this->shared(FinanceService::class, fn(): FinanceService => new FinanceService(
            $this->db,
            $this->catalog(),
            $this->economy(),
            $this->sectors(),
            $this->messenger(),
            $this->clock,
        ));
    }

    public function world(): WorldService
    {
        return $this->shared(WorldService::class, fn(): WorldService => new WorldService($this->db, $this->catalog(), $this->clock));
    }

    public function movements(): MovementService
    {
        return $this->shared(MovementService::class, fn(): MovementService => new MovementService(
            $this->db,
            $this->catalog(),
            $this->economy(),
            $this->sectors(),
            $this->units(),
            $this->world(),
            $this->engine(),
            $this->combat(),
            $this->clock,
        ));
    }

    public function market(): MarketService
    {
        return $this->shared(MarketService::class, fn(): MarketService => new MarketService(
            $this->db,
            $this->economy(),
            $this->sectors(),
            $this->messenger(),
            $this->clock,
            $this->achievements(),
        ));
    }

    public function auth(): AuthService
    {
        return $this->shared(AuthService::class, fn(): AuthService => new AuthService(
            $this->db,
            $this->sectors(),
            $this->economy(),
            $this->mailer(),
            $this->clock,
            rtrim($this->config->get('APP_URL', 'http://localhost:8080'), '/'),
            $this->combat()->protectionSeconds(),
        ));
    }

    public function account(): AccountService
    {
        return $this->shared(AccountService::class, fn(): AccountService => new AccountService(
            $this->db,
            $this->auth(),
            $this->economy(),
            $this->uploader(),
            $this->mailer(),
            $this->clock,
        ));
    }

    public function alliances(): AllianceService
    {
        return $this->shared(AllianceService::class, fn(): AllianceService => new AllianceService(
            $this->db,
            $this->catalog(),
            $this->uploader(),
            $this->clock,
        ));
    }

    public function contracts(): ContractService
    {
        return $this->shared(ContractService::class, fn(): ContractService => new ContractService($this->db, $this->catalog(), $this->messenger(), $this->clock));
    }

    public function forum(): ForumService
    {
        return $this->shared(ForumService::class, fn(): ForumService => new ForumService($this->db, $this->messenger(), $this->clock));
    }

    public function admin(): AdminService
    {
        return $this->shared(AdminService::class, fn(): AdminService => new AdminService(
            $this->db,
            $this->messenger(),
            $this->auth(),
            $this->clock,
            $this->catalog()->worldInt('size'),
            $this->catalog()->worldInt('online_threshold'),
        ));
    }

    public function serverStatus(): ServerStatus
    {
        return $this->shared(ServerStatus::class, function (): ServerStatus {
            $file = $this->config->get('SERVER_STATS_FILE', 'storage/server-stats.json');
            if (!str_starts_with($file, '/') && preg_match('/^[A-Za-z]:[\\\\\/]/', $file) !== 1) {
                $file = $this->projectRoot() . '/' . $file;
            }

            return new ServerStatus($this->db, $this->projectRoot(), $file);
        });
    }

    public function support(): SupportService
    {
        return $this->shared(SupportService::class, fn(): SupportService => new SupportService(
            $this->db,
            $this->mailer(),
            $this->clock,
            $this->contactAddress(),
        ));
    }

    /**
     * Geheimer Schlüssel für Hashes (z. B. der IP im Kontaktformular): APP_SECRET aus der .env, sonst eine
     * beim ersten Bedarf zufällig erzeugte Datei storage/app.key. Nie ins Repository.
     */
    public function secret(): string
    {
        $configured = trim($this->config->get('APP_SECRET'));
        if ($configured !== '') {
            return $configured;
        }
        $file = $this->projectRoot() . '/storage/app.key';
        if (!is_file($file)) {
            $handle = @fopen($file, 'x'); // „x“: eine parallele Anfrage überschreibt keinen fertigen Schlüssel
            if ($handle !== false) {
                fwrite($handle, bin2hex(random_bytes(32)));
                fclose($handle);
                @chmod($file, 0o600);
            }
        }
        $key = trim((string) @file_get_contents($file));
        if (strlen($key) < 32) {
            throw new \RuntimeException('Schlüsseldatei storage/app.key fehlt oder ist unvollständig.');
        }

        return $key;
    }

    /** Empfänger des Kontaktformulars: MAIL_CONTACT, sonst die Impressum-Adresse, sonst der Absender. */
    private function contactAddress(): string
    {
        foreach (['MAIL_CONTACT', 'IMPRINT_EMAIL', 'MAIL_FROM'] as $key) {
            $address = trim($this->config->get($key));
            if ($address !== '') {
                return $address;
            }
        }

        return 'system@planetiv.de';
    }
}
