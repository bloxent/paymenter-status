<?php

namespace Paymenter\Extensions\Others\BloxentStatus;

use Socket;

/** Asks many machines at once whether they are there, without rights of an administrator. */
class Ping
{
    private const float SECONDS = 4.5;

    /** Some machines allow it to nobody. Then a silence would say nothing about the others. */
    public static function may(): bool
    {
        return function_exists('socket_create') && @socket_create(AF_INET, SOCK_DGRAM, 1) !== false;
    }

    /**
     * @param array<int, string> $hosts
     * @return array<int, array{bool, ?int, ?string}>
     */
    public static function ask(array $hosts): array
    {
        $out = $lines = $sent = [];
        foreach ($hosts as $id => $host) {
            $host = trim($host, '[]');
            $address = filter_var($host, FILTER_VALIDATE_IP) ?: (filter_var($first = gethostbyname($host), FILTER_VALIDATE_IP) ?: (@dns_get_record($host, DNS_AAAA)[0]['ipv6'] ?? null));
            if (! $address) {
                $out[$id] = [false, null, 'Not found'];

                continue;
            }
            $six = str_contains($address, ':');
            $line = @socket_create($six ? AF_INET6 : AF_INET, SOCK_DGRAM, $six ? 58 : 1);
            if (! $line || ! @socket_connect($line, $address, 0)) {
                $out[$id] = [false, null, 'No way there'];

                continue;
            }
            socket_set_nonblock($line);
            $lines[$id] = $line;
            $sent[$id] = [];
        }
        $start = hrtime(true);
        $round = 0;
        while ($lines && ($gone = (hrtime(true) - $start) / 1e9) < self::SECONDS) {
            // One of them may get lost on the way: three are sent, one second apart.
            if ($round < 3 && $gone >= $round) {
                $round++;
                foreach ($lines as $id => $line) {
                    $sent[$id][$round] = hrtime(true);
                    @socket_write($line, self::letter($round, self::six($line)));
                }
            }
            [$read, $write, $wrong] = [$lines, null, null];
            if (! @socket_select($read, $write, $wrong, 0, 100000)) {
                continue;
            }
            foreach ($read as $id => $line) {
                $answer = @socket_read($line, 1500);
                $now = hrtime(true);
                if ($answer === false || strlen($answer) < 8) {
                    continue;
                }
                $is = unpack('Ckind/Ccode/nsum/nid/nround', $answer);
                if ($is['kind'] === (self::six($line) ? 129 : 0) && isset($sent[$id][$is['round']])) {
                    $out[$id] = [true, max(1, (int) round(($now - $sent[$id][$is['round']]) / 1e6)), null];
                    socket_close($line);
                    unset($lines[$id]);
                }
            }
        }
        foreach ($lines as $id => $line) {
            socket_close($line);
            $out[$id] = [false, null, 'No answer'];
        }

        return $out;
    }

    private static function six(Socket $line): bool
    {
        return socket_get_option($line, SOL_SOCKET, SO_TYPE) !== false && socket_getsockname($line, $here) && str_contains($here, ':');
    }

    private static function letter(int $round, bool $six): string
    {
        $text = 'Bloxent Status..';
        $with = fn (int $sum): string => pack('CCnnn', $six ? 128 : 8, 0, $sum, 1, $round).$text;
        $sum = array_sum(unpack('n*', $with(0)));
        $sum = ($sum >> 16) + ($sum & 0xFFFF);

        return $with(~($sum + ($sum >> 16)) & 0xFFFF);
    }
}
