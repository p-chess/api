<?php

declare(strict_types=1);

namespace PChess\Api;

interface ChessApiClientInterface
{
    /**
     * Get the best move for a position.
     *
     * @param string        $fen          The FEN position (includes side to move)
     * @param array<string> $allowedMoves Array of allowed moves in UCI format (e.g., ['e2e4', 'd2d4'])
     * @param int|null      $depth        Search depth (1-18, higher = stronger but slower)
     *
     * @return string The best move in SAN format (e.g., 'e4')
     *
     * @throws ChessApiException When the API returns an error or the response is invalid
     */
    public function getBestMove(string $fen, array $allowedMoves = [], ?int $depth = null): string;
}
