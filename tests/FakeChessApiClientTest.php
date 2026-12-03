<?php

declare(strict_types=1);

namespace PChess\Api\Tests;

use PChess\Api\ChessApiException;
use PChess\Api\FakeChessApiClient;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class FakeChessApiClientTest extends TestCase
{
    private const START = 'rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1';

    #[Test]
    public function itAnswersWithALegalMoveByDefault(): void
    {
        $move = (new FakeChessApiClient())->getBestMove(self::START);

        self::assertNotEmpty($move);
    }

    #[Test]
    public function itRespectsAllowedMoves(): void
    {
        self::assertSame('Nf3', (new FakeChessApiClient())->getBestMove(self::START, ['g1f3']));
    }

    #[Test]
    public function itHonoursPromotionInAllowedMoves(): void
    {
        $move = (new FakeChessApiClient())->getBestMove('k7/4P3/8/8/8/8/8/4K3 w - - 0 1', ['e7e8n']);

        self::assertSame('e8=N', $move);
    }

    #[Test]
    public function itFailsWhenNoMoveIsAvailable(): void
    {
        $this->expectException(ChessApiException::class);

        // white is checkmated (fool's mate)
        (new FakeChessApiClient())->getBestMove('rnb1kbnr/pppp1ppp/8/4p3/6Pq/5P2/PPPPP2P/RNBQKBNR w KQkq - 1 3');
    }

    #[Test]
    public function itRecordsCalls(): void
    {
        $client = FakeChessApiClient::answering('e4');
        $client->getBestMove(self::START, ['e2e4'], 5);

        self::assertSame([['fen' => self::START, 'allowedMoves' => ['e2e4'], 'depth' => 5]], $client->calls);
    }

    #[Test]
    public function itCanAnswerWithAFixedMove(): void
    {
        self::assertSame('Ke2', FakeChessApiClient::answering('Ke2')->getBestMove(self::START));
    }

    #[Test]
    public function itCanFail(): void
    {
        $this->expectException(ChessApiException::class);
        $this->expectExceptionMessage('down');

        FakeChessApiClient::failing('down')->getBestMove(self::START);
    }

    #[Test]
    public function itAcceptsACustomResolver(): void
    {
        $client = new FakeChessApiClient(static fn (string $fen, array $allowed): string => \count($allowed).'moves');

        self::assertSame('2moves', $client->getBestMove(self::START, ['e2e4', 'd2d4']));
    }
}
