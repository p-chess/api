<?php

declare(strict_types=1);

namespace PChess\Api;

use PChess\Chess\Chess;

/**
 * Test double that never touches the network.
 * By default it answers with the first legal move (requires p-chess/chess).
 */
final class FakeChessApiClient implements ChessApiClientInterface
{
    /**
     * Every call received, in order.
     *
     * @var list<array{fen: string, allowedMoves: array<string>, depth: int|null}>
     */
    public array $calls = [];

    /** @var \Closure(string, array<string>, int|null): string */
    private readonly \Closure $resolver;

    /**
     * @param (\Closure(string, array<string>, int|null): string)|null $resolver
     */
    public function __construct(?\Closure $resolver = null)
    {
        $this->resolver = $resolver ?? self::firstLegalMove(...);
    }

    /**
     * Always fails, like an unreachable API.
     */
    public static function failing(string $message = 'Fake API failure'): self
    {
        return new self(static fn (): never => throw new ChessApiException($message));
    }

    /**
     * Always answers with the given move, legal or not.
     */
    public static function answering(string $san): self
    {
        return new self(static fn (): string => $san);
    }

    public function getBestMove(string $fen, array $allowedMoves = [], ?int $depth = null): string
    {
        $this->calls[] = ['fen' => $fen, 'allowedMoves' => $allowedMoves, 'depth' => $depth];

        return ($this->resolver)($fen, $allowedMoves, $depth);
    }

    /**
     * @param array<string> $allowedMoves
     */
    private static function firstLegalMove(string $fen, array $allowedMoves): string
    {
        if (!\class_exists(Chess::class)) {
            throw new \LogicException('The default resolver needs p-chess/chess. Install it, or pass your own resolver.');
        }

        foreach ((new Chess($fen))->moves() as $move) {
            $uci = $move->from.$move->to.($move->promotion ?? '');
            if (null !== $move->san && ([] === $allowedMoves || \in_array($uci, $allowedMoves, true))) {
                return $move->san;
            }
        }

        throw new ChessApiException('No legal move available');
    }
}
