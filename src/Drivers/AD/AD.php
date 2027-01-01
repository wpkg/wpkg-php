<?php namespace WPKG\Drivers\AD;

use LdapRecord\Connection;
use SensitiveParameter;

trait AD
{
    private ?Connection $connection = null;

    private function connect(): Connection
    {
        $config = $this->getConfig();
        $username = $config['username'] ?? $config['admin_username'] ?? '';
        if ($username !== '' && !strpbrk($username, '@\\=') && isset($config['account_suffix'])) {
            $username .= $config['account_suffix'];
        }

        // Adldap2 called implicit TLS "SSL" and STARTTLS "TLS".
        $useTls = $config['use_ssl'] ?? false;
        $useStartTls = $config['use_starttls'] ?? $config['use_tls'] ?? false;
        $options = [
            'hosts' => $config['hosts'] ?? $config['domain_controllers'] ?? [],
            'base_dn' => $config['base_dn'] ?? '',
            'port' => (int) ($config['port'] ?? $config['ad_port'] ?? ($useTls ? 636 : 389)),
            'username' => $username,
            'password' => $config['password'] ?? $config['admin_password'] ?? '',
            'timeout' => (int) ($config['timeout'] ?? 5),
            'use_tls' => $useTls,
            'use_starttls' => $useStartTls,
            'follow_referrals' => $config['follow_referrals'] ?? false,
            'options' => $config['options'] ?? [],
        ];
        return $this->createConnection($options);
    }

    /** @internal Allows a local test double in place of a directory connection. */
    protected function createConnection(#[SensitiveParameter] array $options): Connection
    {
        return new Connection($options);
    }
}
