<?php
declare(strict_types=1);

require_once __DIR__ . '/funcoes.php';

class TmdbClient
{
    private const API_BASE = 'https://api.themoviedb.org/3';
    private const IMAGE_BASE = 'https://image.tmdb.org/t/p/';
    private string $token;
    private string $caBundle;

    public function __construct(string $token, string $caBundle = '')
    {
        $this->token = trim($token);
        $this->caBundle = trim($caBundle);
    }

    public function configurado(): bool
    {
        return $this->token !== '';
    }

    public function get(string $endpoint, array $params = []): ?array
    {
        if (!$this->configurado()) return null;
        ksort($params);
        $cacheKey = 'tmdb:' . hash('sha256', $endpoint . '?' . http_build_query($params));
        $cacheAntigo = null;
        // A indisponibilidade do cache não deve impedir o acesso à API.
        try {
            $stmt = $GLOBALS['conexao']->prepare('SELECT conteudo, expira_em FROM tmdb_cache WHERE cache_key = ? LIMIT 1');
            $stmt->execute([$cacheKey]);
            $cache = $stmt->fetch();
            if ($cache) {
                $cacheAntigo = json_decode((string) $cache['conteudo'], true);
            }
            if (is_array($cacheAntigo) && strtotime((string) $cache['expira_em'] . ' UTC') > time()) {
                return $cacheAntigo;
            }
            if (!is_array($cacheAntigo)) {
                $cacheAntigo = null;
            }
        } catch (Throwable $e) {
            error_log('[CineCatalog] Cache TMDB indisponível: ' . $e->getMessage());
        }

        $query = array_merge(['language' => 'pt-BR', 'include_adult' => 'false'], $params);
        $url = self::API_BASE . '/' . ltrim($endpoint, '/') . '?' . http_build_query($query);
        if (!function_exists('curl_init')) return $cacheAntigo;
        if ($this->caBundle !== '' && !is_file($this->caBundle)) {
            error_log('[CineCatalog] O arquivo de certificados CA configurado não foi encontrado.');
            return $cacheAntigo;
        }
        $ch = curl_init($url);
        $opcoesCurl = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_HTTPHEADER => ['Accept: application/json', 'Authorization: Bearer ' . $this->token],
        ];
        $caBundle = $this->caBundle !== '' ? $this->caBundle : (string) ini_get('curl.cainfo');
        if ($caBundle !== '' && is_file($caBundle)) {
            $opcoesCurl[CURLOPT_CAINFO] = $caBundle;
        }
        curl_setopt_array($ch, $opcoesCurl);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);
        if (!is_string($body) || $status < 200 || $status >= 300) {
            error_log('[CineCatalog] Falha TMDB (HTTP ' . $status . '): ' . $curlError);
            return $cacheAntigo;
        }
        $data = json_decode($body, true);
        if (!is_array($data)) return $cacheAntigo;

        $ttl = preg_match('~^(search/|discover/)~', $endpoint) ? 3600 : 21600;
        $expires = gmdate('Y-m-d H:i:s', time() + $ttl);
        $json = json_encode($data, JSON_UNESCAPED_UNICODE);
        try {
            $stmt = $GLOBALS['conexao']->prepare(
                'INSERT INTO tmdb_cache (cache_key, conteudo, expira_em) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE conteudo = VALUES(conteudo), expira_em = VALUES(expira_em)'
            );
            $stmt->execute([$cacheKey, $json, $expires]);
            // Limpeza eventual para evitar crescimento permanente da tabela.
            if (random_int(1, 100) === 1) {
                $GLOBALS['conexao']->exec('DELETE FROM tmdb_cache WHERE expira_em < UTC_TIMESTAMP() LIMIT 500');
            }
        } catch (Throwable $e) {
            error_log('[CineCatalog] Não foi possível atualizar o cache TMDB: ' . $e->getMessage());
        }
        return $data;
    }

    public static function poster(?string $path, string $size = 'w500'): string
    {
        if (!is_string($path) || !preg_match('~\A/[A-Za-z0-9._-]+\z~', $path)) return url('assets/img/sem-imagem.svg');
        return self::IMAGE_BASE . $size . $path;
    }

    public static function backdrop(?string $path, string $size = 'w1280'): string
    {
        if (!is_string($path) || !preg_match('~\A/[A-Za-z0-9._-]+\z~', $path)) return '';
        return self::IMAGE_BASE . $size . $path;
    }
}
