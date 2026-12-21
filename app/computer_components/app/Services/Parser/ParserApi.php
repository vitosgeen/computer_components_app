<?php

namespace App\Services\Parser;

use Generator;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Reads the parser's API: tables of parts and of links between them, page by page. */
class ParserApi
{
    public const PAGE = 1000; // the most the API gives at once

    private ?string $token = null;

    /**
     * Pages of a table, each a list of rows. Throws if the table changed while it was being read,
     * because rows could then have been skipped.
     */
    public function pages(string $table): Generator
    {
        $total = null;
        $read = 0;
        do {
            $page = $this->client()->get($table, ['limit' => self::PAGE, 'offset' => $read])->throw()->json();
            if (! is_array($page['data'] ?? null) || ! is_int($page['total'] ?? null)) {
                throw new RuntimeException("Unexpected answer of the parser's API for $table");
            }
            $total ??= $page['total'];
            $read += count($page['data']);
            if ($page['total'] !== $total || $read > $total || ($read < $total && $page['data'] === [])) {
                throw new RuntimeException("The parser's table $table changed during the import, run it again");
            }
            yield $page['data'];
        } while ($read < $total);
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl($this->url())->acceptJson()->timeout(120)
            ->retry(3, 1000)->withToken($this->token ??= $this->login());
    }

    private function login(): string
    {
        $token = Http::baseUrl($this->url())->acceptJson()->timeout(30)->post('login', [
            'username' => config('services.parser.username'),
            'password' => config('services.parser.password'),
        ])->throw()->json('access_token');

        return $token ?: throw new RuntimeException("The parser's API gave no access token");
    }

    private function url(): string
    {
        return config('services.parser.url') ?: throw new RuntimeException('MOTHERBOARDS_API_URL is not set');
    }
}
