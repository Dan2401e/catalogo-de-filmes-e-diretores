<?php
declare(strict_types=1);

namespace CineCatalog\Repositories;

use PDO;

final class FavoriteRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function add(int $userId, int $movieId, string $title, string $poster, ?int $year, float $rating, string $genres): bool
    {
        $statement = $this->pdo->prepare(
            'INSERT IGNORE INTO favoritos (usuario_id, tmdb_movie_id, titulo, poster_path, ano, nota, generos)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([$userId, $movieId, $title, $poster, $year, $rating, $genres]);

        return $statement->rowCount() > 0;
    }

    public function remove(int $userId, int $movieId): void
    {
        $statement = $this->pdo->prepare('DELETE FROM favoritos WHERE usuario_id = ? AND tmdb_movie_id = ?');
        $statement->execute([$userId, $movieId]);
    }

    public function exists(int $userId, int $movieId): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM favoritos WHERE usuario_id = ? AND tmdb_movie_id = ? LIMIT 1');
        $statement->execute([$userId, $movieId]);

        return $statement->fetchColumn() !== false;
    }

    /** @return list<array<string, mixed>> */
    public function findForUser(int $userId, string $search = '', string $order = 'recentes'): array
    {
        $orderBy = [
            'recentes' => 'f.criado_em DESC',
            'nota' => 'f.nota DESC, f.criado_em DESC',
            'ano' => 'f.ano DESC, f.criado_em DESC',
            'titulo' => 'f.titulo ASC',
        ][$order] ?? 'f.criado_em DESC';

        $statement = $this->pdo->prepare(
            'SELECT f.tmdb_movie_id, f.titulo, f.poster_path, f.ano, f.nota, f.generos
             FROM favoritos f
             WHERE f.usuario_id = ? AND f.titulo LIKE ?
             ORDER BY ' . $orderBy
        );
        $statement->execute([$userId, '%' . $search . '%']);

        return $statement->fetchAll();
    }
}
