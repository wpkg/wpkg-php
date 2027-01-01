<?php namespace WPKG;

use InvalidArgumentException;
use LdapRecord\Configuration\ConfigurationException;
use LdapRecord\Connection;
use LdapRecord\Query\Builder;
use PHPUnit\Framework\TestCase;
use WPKG\Drivers\AD\Hosts as ADHosts;
use WPKG\Drivers\ADImport;

final class ADTest extends TestCase
{
    public function testAdQueriesComputersAndAdaptsLegacyConfigurationWithoutNetwork(): void
    {
        $config = [
            'domain_controllers' => ['directory.invalid'], 'base_dn' => 'DC=example,DC=invalid',
            'admin_username' => 'reader', 'admin_password' => 'fixture', 'account_suffix' => '@example.invalid',
            'ad_port' => '1389', 'use_tls' => true, 'timeout' => 8,
        ];
        $query = $this->createMock(Builder::class);
        $query->expects(self::once())->method('whereEquals')->with('objectClass', 'computer')->willReturnSelf();
        $query->expects(self::once())->method('select')->with(['dNSHostName'])->willReturnSelf();
        $query->expects(self::once())->method('paginate')->willReturn([
            ['dnshostname' => ['desktop.example.invalid']], ['dnshostname' => ['']], [],
            ['dnshostname' => ['laptop.example.invalid']],
        ]);
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::once())->method('query')->willReturn($query);
        $ad = $this->withConnection($config, $connection);
        self::assertSame($ad, $ad->import());
        self::assertSame([
            'hosts' => ['directory.invalid'], 'base_dn' => 'DC=example,DC=invalid', 'port' => 1389,
            'username' => 'reader@example.invalid', 'password' => 'fixture', 'timeout' => 8,
            'use_tls' => false, 'use_starttls' => true, 'follow_referrals' => false, 'options' => [],
        ], $ad->options);
        self::assertSame(['host' => [
            ['name' => 'desktop.example.invalid', 'profile-id' => 'default'],
            ['name' => 'laptop.example.invalid', 'profile-id' => 'default'],
        ]], $ad->getHost());
    }

    public function testLdapsUsesDefaultPortAndDoesNotRewriteQualifiedAccountNames(): void
    {
        $query = $this->createStub(Builder::class);
        $query->method('whereEquals')->willReturnSelf();
        $query->method('select')->willReturnSelf();
        $query->method('paginate')->willReturn([]);
        $connection = $this->createStub(Connection::class);
        $connection->method('query')->willReturn($query);
        $ad = $this->withConnection([], $connection);
        $options = [
            'hosts' => ['directory.invalid'], 'domain_controllers' => ['ignored.invalid'],
            'username' => 'EXAMPLE\\reader', 'admin_username' => 'ignored', 'account_suffix' => '@example.invalid',
            'password' => 'fixture', 'admin_password' => 'ignored', 'use_ssl' => true, 'follow_referrals' => true,
        ];
        $ad->setConfig($options);
        self::assertSame([], $ad->import()->getHost());
        self::assertSame([
            'hosts' => ['directory.invalid'], 'base_dn' => '', 'port' => 636,
            'username' => 'EXAMPLE\\reader', 'password' => 'fixture', 'timeout' => 5,
            'use_tls' => true, 'use_starttls' => false, 'follow_referrals' => true, 'options' => [],
        ], $ad->options);
    }

    public function testInvalidLdapConfigurationIsAnExceptionNotProcessExit(): void
    {
        $import = new ADImport(['domain_controllers' => 'not-a-list']);
        self::assertSame(['domain_controllers' => 'not-a-list'], $import->getConfig());
        self::assertSame('not-a-list', $import->getConfig('domain_controllers'));
        self::assertNull($import->getConfig('missing'));
        $this->expectException(ConfigurationException::class);
        $import->import('HOSTS');
    }

    public function testUnknownImportModeFailsBeforeConnecting(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new ADImport())->import('Config');
    }
    private function withConnection(array $config, Connection $connection): ADHosts
    {
        return new class ($config, $connection) extends ADHosts {
            public array $options;

            public function __construct(array $config, private Connection $fake)
            {
                parent::__construct($config);
            }

            protected function createConnection(array $options): Connection
            {
                $this->options = $options;
                return $this->fake;
            }
        };
    }
}
