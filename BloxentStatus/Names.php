<?php

namespace Paymenter\Extensions\Others\BloxentStatus;

use Illuminate\Support\Carbon;
use Paymenter\Extensions\Others\BloxentStatus\Models\Part;

/** Names of addresses and their certificates. */
class Names
{
    public const array RECORDS = ['A' => 'A, an IPv4 address', 'AAAA' => 'AAAA, an IPv6 address', 'CNAME' => 'CNAME, another name', 'MX' => 'MX, for mail', 'NS' => 'NS, the name servers', 'TXT' => 'TXT, a text'];

    /** @return array{bool, ?int, ?string} */
    public static function name(Part $part): array
    {
        $kind = $part->record ?: 'A';
        $start = hrtime(true);
        $rows = @dns_get_record($part->target.'.', constant("DNS_$kind"));
        $ms = (int) round((hrtime(true) - $start) / 1e6);
        $is = array_column($rows ?: [], ['A' => 'ip', 'AAAA' => 'ipv6', 'TXT' => 'txt'][$kind] ?? 'target');
        if (! $is) {
            return [false, $ms, 'Nothing found'];
        }

        return self::fits($kind, $is, (string) $part->word) ? [true, $ms, null] : [false, $ms, mb_substr('Says '.implode(', ', $is), 0, 200)];
    }

    /** @param list<string> $is */
    public static function fits(string $kind, array $is, string $want): bool
    {
        $same = fn (string $one): string => match ($kind) {
            'TXT' => $one,
            'AAAA' => bin2hex((string) @inet_pton($one)),
            default => mb_strtolower(rtrim(trim($one), '.')),
        };

        // Each one that is given has to be there.
        return array_diff(array_map($same, $kind === 'TXT' ? array_filter([trim($want)]) : preg_split('/[\s,]+/', $want, -1, PREG_SPLIT_NO_EMPTY)), array_map($same, $is)) === [];
    }

    /** @return array{bool, ?int, ?string, ?Carbon} */
    public static function certificate(Part $part): array
    {
        [$host, $port] = self::split((string) $part->target);
        $open = function (bool $strict) use ($host, $port): array {
            $with = stream_context_create(['ssl' => ['capture_peer_cert' => true, 'peer_name' => trim($host, '[]'), 'verify_peer' => $strict, 'verify_peer_name' => $strict, 'SNI_enabled' => true]]);
            $start = hrtime(true);
            $line = @stream_socket_client("ssl://$host:$port", $code, $text, 5, STREAM_CLIENT_CONNECT, $with);
            $ms = (int) round((hrtime(true) - $start) / 1e6);
            $paper = stream_context_get_params($with)['options']['ssl']['peer_certificate'] ?? null;
            $line && fclose($line);

            return [(bool) $line, $ms, $paper ? openssl_x509_parse($paper) : null];
        };
        [$fine, $ms, $paper] = $open(true);
        $fine || [$there, , $paper] = $open(false);
        if (! $fine && ! $there) {
            return [false, null, 'No answer', null];
        }
        $till = isset($paper['validTo_time_t']) ? Carbon::createFromTimestamp($paper['validTo_time_t'], config('app.timezone')) : null;

        return [$fine, $ms, match (true) {
            $till?->isPast() => 'The certificate is over',
            ! $fine => 'The certificate does not fit this name, or nobody known signed it',
            $till && now()->diffInDays($till) < $part->warn_days => 'The certificate ends in '.(int) now()->diffInDays($till).' days',
            default => null,
        }, $till];
    }

    /** @return array{string, int} */
    public static function split(string $target): array
    {
        return preg_match('/^(.+):(\d{1,5})$/', $target, $is) && (! str_contains($is[1], ':') || str_ends_with($is[1], ']')) ? [$is[1], (int) $is[2]] : [$target, 443];
    }
}
