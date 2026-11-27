<?php

declare(strict_types=1);

namespace App\Http\Outbound;

use Closure;
use InvalidArgumentException;

/**
 * Decides whether the server may call a user-supplied URL, and on which IP.
 * Sketch: adapt the exception type, allowed ports and blocked lists to your app.
 */
final class PublicUrlGuard
{
    private const LOCAL_SUFFIXES = ['.localhost', '.local', '.localdomain', '.internal', '.lan', '.home.arpa', '.corp', '.test', '.invalid', '.example', '.onion', '.arpa'];

    private const BLOCKED_V4 = ['0.0.0.0/8', '10.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8', '169.254.0.0/16', '172.16.0.0/12', '192.0.0.0/24', '192.0.2.0/24', '192.168.0.0/16', '198.18.0.0/15', '198.51.100.0/24', '203.0.113.0/24', '224.0.0.0/4', '240.0.0.0/4'];

    private const BLOCKED_V6_INSIDE_2000 = ['2001::/23', '2001:db8::/32', '2002::/16', '3fff::/20'];

    /**
     * @param  list<string>  $extraBlocked  your own servers' public IPs / CIDRs
     * @param  (Closure(string): list<string>)|null  $resolver  host => IPs; tests inject one
     */
    public function __construct(private array $extraBlocked = [], private ?Closure $resolver = null) {}

    /** @return array{url: string, host: string, port: int, ip: string} */
    public function resolve(string $url): array
    {
        $parts = parse_url($url);

        if (($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass'])) {
            throw new InvalidArgumentException('Only https URLs without credentials are allowed.');
        }

        $port = $parts['port'] ?? 443;
        $host = strtolower(rtrim($parts['host'] ?? '', '.'));

        if ($port !== 443 || $host === '' || ! str_contains($host, '.') || filter_var(trim($host, '[]'), FILTER_VALIDATE_IP)
            || preg_match('/^[0-9x.]+$/', $host) || $this->hasLocalSuffix($host)) {
            throw new InvalidArgumentException('Use a public host name on port 443.');
        }

        $ips = $this->resolver ? ($this->resolver)($host) : $this->systemResolve($host);

        if ($ips === []) {
            throw new InvalidArgumentException('The host does not resolve.');
        }

        foreach ($ips as $ip) {
            if (! $this->isPublic($ip)) {
                throw new InvalidArgumentException('The host resolves to a private address.');
            }
        }

        // Connect to this exact IP: Http::withOptions(['curl' => [CURLOPT_RESOLVE => ["{$host}:{$port}:{$ip}"]], 'allow_redirects' => false])
        return ['url' => $url, 'host' => $host, 'port' => $port, 'ip' => $ips[0]];
    }

    public function isPublic(string $ip): bool
    {
        if (str_starts_with(strtolower($ip), '::ffff:') && filter_var(substr($ip, 7), FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $ip = substr($ip, 7);
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return ! $this->inAny($ip, [...self::BLOCKED_V4, ...$this->extraBlocked]);
        }

        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            return $this->inCidr($ip, '2000::/3') && ! $this->inAny($ip, [...self::BLOCKED_V6_INSIDE_2000, ...$this->extraBlocked]);
        }

        return false;
    }

    private function hasLocalSuffix(string $host): bool
    {
        foreach (self::LOCAL_SUFFIXES as $suffix) {
            if (str_ends_with($host, $suffix) || $host === ltrim($suffix, '.')) {
                return true;
            }
        }

        return false;
    }

    /** @return list<string> */
    private function systemResolve(string $host): array
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA) ?: [];

        return array_values(array_filter(array_map(fn ($r) => $r['ip'] ?? $r['ipv6'] ?? null, $records)));
    }

    /** @param list<string> $cidrs */
    private function inAny(string $ip, array $cidrs): bool
    {
        foreach ($cidrs as $cidr) {
            if ($this->inCidr($ip, str_contains($cidr, '/') ? $cidr : $cidr.(str_contains($cidr, ':') ? '/128' : '/32'))) {
                return true;
            }
        }

        return false;
    }

    private function inCidr(string $ip, string $cidr): bool
    {
        [$subnet, $bits] = explode('/', $cidr);
        $ipBin = @inet_pton($ip);
        $subnetBin = @inet_pton($subnet);

        if ($ipBin === false || $subnetBin === false || strlen($ipBin) !== strlen($subnetBin)) {
            return false;
        }

        $bytes = intdiv((int) $bits, 8);
        $rest = (int) $bits % 8;

        if (strncmp($ipBin, $subnetBin, $bytes) !== 0) {
            return false;
        }

        if ($rest === 0) {
            return true;
        }

        $mask = chr((0xFF << (8 - $rest)) & 0xFF);

        return (ord($ipBin[$bytes]) & ord($mask)) === (ord($subnetBin[$bytes]) & ord($mask));
    }
}
