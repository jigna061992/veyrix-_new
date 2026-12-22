<?php

namespace App\Services\Veyrix\Chain;

use GuzzleHttp\Client;
use RuntimeException;

/**
 * Minimal read-only JSON-RPC client (eth_call, eth_getLogs, ...).
 * Several node addresses can be given: when one is down, slow or refuses a
 * request, the next one is used (and kept for the rest of the request).
 * Laravel never signs or sends a transaction: members and the admin do
 * that from their own wallet (MetaMask).
 */
class ChainRpc
{
    protected ?Client $http = null;

    protected int $id = 0;

    /** @var string[] */
    protected array $urls;

    protected int $current = 0;

    /** @param string|string[] $urls first = preferred, the others are backups */
    public function __construct(string|array $urls)
    {
        $this->urls = array_values(array_unique(array_filter(array_map('trim', (array) $urls))));
    }

    public function call(string $method, array $params = [])
    {
        $last = null;
        $n = count($this->urls);

        for ($i = 0; $i < $n; $i++) {
            $k = ($this->current + $i) % $n;
            try {
                $result = $this->ask($this->urls[$k], $method, $params);
                // A node that is behind answers "no logs" / "no such block" for
                // blocks it has not seen yet. Never take that for the truth.
                if ($method === 'eth_getLogs' && $n > 1) {
                    $have = (int) hexdec((string) $this->ask($this->urls[$k], 'eth_blockNumber', []));
                    if ($have < (int) hexdec((string) ($params[0]['toBlock'] ?? '0x0'))) {
                        throw new RuntimeException('Blockchain node is behind.');
                    }
                }
                if ($method === 'eth_getBlockByNumber' && $result === null && $i < $n - 1) {
                    throw new RuntimeException('Blockchain node does not have this block.');
                }
                $this->current = $k;

                return $result;
            } catch (RuntimeException $e) {
                // the contract itself said no: another node would say the same
                if (stripos($e->getMessage(), 'revert') !== false) {
                    throw $e;
                }
                $last = $e;
            }
        }

        throw $last ?? new RuntimeException('No blockchain node address is set.');
    }

    /** One request to one node. */
    protected function ask(string $url, string $method, array $params)
    {
        $this->http ??= new Client(['timeout' => 8, 'connect_timeout' => 4]);

        try {
            $res = $this->http->post($url, [
                'json' => ['jsonrpc' => '2.0', 'id' => ++$this->id, 'method' => $method, 'params' => $params],
            ]);
        } catch (\Throwable $e) {
            throw new RuntimeException('Blockchain node not reachable ('.$url.'). Is it running?', 0, $e);
        }

        $body = json_decode((string) $res->getBody(), true);
        if (!is_array($body)) {
            throw new RuntimeException('Bad response from blockchain node.');
        }
        if (isset($body['error'])) {
            throw new RuntimeException('RPC '.$method.': '.($body['error']['message'] ?? 'error'));
        }

        return $body['result'] ?? null;
    }

    public function blockNumber(): int
    {
        return (int) hexdec((string) $this->call('eth_blockNumber'));
    }

    public function chainId(): int
    {
        return (int) hexdec((string) $this->call('eth_chainId'));
    }

    public function getBlock(int $number): ?array
    {
        $b = $this->call('eth_getBlockByNumber', ['0x'.dechex($number), false]);

        return is_array($b) ? $b : null;
    }

    public function ethCall(string $to, string $data): string
    {
        return (string) $this->call('eth_call', [['to' => $to, 'data' => $data], 'latest']);
    }

    public function getLogs(array $filter): array
    {
        return (array) $this->call('eth_getLogs', [$filter]);
    }

    public function getTransactionReceipt(string $hash): ?array
    {
        $r = $this->call('eth_getTransactionReceipt', [$hash]);

        return is_array($r) ? $r : null;
    }

    public function getCode(string $address): string
    {
        return (string) $this->call('eth_getCode', [$address, 'latest']);
    }
}
