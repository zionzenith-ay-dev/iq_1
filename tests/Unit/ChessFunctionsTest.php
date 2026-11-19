<?php
/**
 * IQSkool — Unit tests for includes/games/chess_functions.php: move generation against published perft counts, special moves,
 * game endings, the computer opponent and every seeded puzzle. No database needed.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ChessFunctionsTest extends TestCase
{
    private static function perft(array $s, int $depth): int
    {
        if ($depth === 0) {
            return 1;
        }
        $n = 0;
        foreach (chess_legal($s) as $m) {
            $n += self::perft(chess_make($s, $m), $depth - 1);
        }
        return $n;
    }

    /** Published perft results (chessprogramming.org): start position, "Kiwipete", positions 3, 4 and 5. */
    public function test_move_generation_matches_known_perft_counts(): void
    {
        $this->assertSame(8902, self::perft(chess_parse(CHESS_START), 3));
        $this->assertSame(2039, self::perft(chess_parse('r3k2r/p1ppqpb1/bn2pnp1/3PN3/1p2P3/2N2Q1p/PPPBBPPP/R3K2R w KQkq - 0 1'), 2));
        $this->assertSame(2812, self::perft(chess_parse('8/2p5/3p4/KP5r/1R3p1k/8/4P1P1/8 w - - 0 1'), 3));
        $this->assertSame(264, self::perft(chess_parse('r3k2r/Pppp1ppp/1b3nbN/nP6/BBP1P3/q4N2/Pp1P2PP/R2Q1RK1 w kq - 0 1'), 2));
        $this->assertSame(1486, self::perft(chess_parse('rnbq1k1r/pp1Pbppp/2p5/8/2B5/8/PPP1NnPP/RNBQK2R w KQ - 1 8'), 2));
    }

    public function test_fen_round_trip_and_squares(): void
    {
        $this->assertSame(CHESS_START, chess_fen(chess_parse(CHESS_START)));
        $this->assertSame(52, chess_sq('e2'));
        $this->assertSame('e2', chess_name(52));
        $this->assertSame(-1, chess_sq('z9'));
    }

    public function test_castling_en_passant_and_promotion(): void
    {
        $s = chess_parse('r3k2r/8/8/8/8/8/8/R3K2R w KQkq - 0 1');
        $castled = chess_make($s, chess_find_move($s, 'e1g1'));
        $this->assertSame('R', $castled['b'][chess_sq('f1')], 'the rook jumps over the king');
        $this->assertSame('kq', $castled['castle'], 'white loses both castling rights');
        $ep = chess_parse('4k3/8/8/3pP3/8/8/8/4K3 w - d6 0 1');
        $after = chess_make($ep, chess_find_move($ep, 'e5d6'));
        $this->assertSame('.', $after['b'][chess_sq('d5')], 'the captured pawn is removed');
        $promo = chess_parse('8/4P1k1/8/8/8/8/8/4K3 w - - 0 1');
        $this->assertSame('Q', chess_make($promo, chess_find_move($promo, 'e7e8'))['b'][chess_sq('e8')], 'no letter means a queen');
        $this->assertSame('N', chess_make($promo, chess_find_move($promo, 'e7e8n'))['b'][chess_sq('e8')]);
        $this->assertNull(chess_find_move(chess_parse(CHESS_START), 'e2e5'));
        $pinned = chess_parse('4k3/4r3/8/8/8/8/4B3/4K3 w - - 0 1');
        $this->assertNull(chess_find_move($pinned, 'e2d3'), 'a pinned piece cannot leave the line');
    }

    public function test_game_endings(): void
    {
        $this->assertSame('checkmate', chess_status(chess_parse('3R2k1/5ppp/8/8/8/8/5PPP/6K1 b - - 1 1')));
        $this->assertSame('stalemate', chess_status(chess_parse('7k/5Q2/6K1/8/8/8/8/8 b - - 0 1')));
        $this->assertSame('insufficient', chess_status(chess_parse('7k/8/6K1/8/8/8/8/2B5 b - - 0 1')));
        $this->assertSame('fifty_moves', chess_status(chess_parse('7k/8/6K1/8/8/8/8/2R5 b - - 100 80')));
        $this->assertSame('playing', chess_status(chess_parse(CHESS_START)));
    }

    public function test_the_computer_takes_a_mate_in_one(): void
    {
        $never = fn (int $min, int $max): int => $max === 100 ? 100 : $min;   // never the random move; first of equal moves
        foreach ([2, 3] as $level) {
            $s = chess_parse('6k1/5ppp/8/8/8/8/5PPP/3R2K1 w - - 0 1');
            $this->assertSame('d1d8', chess_move_str(chess_ai_move($s, $level, $never)), "level $level");
        }
        $this->assertNull(chess_ai_move(chess_parse('3R2k1/5ppp/8/8/8/8/5PPP/6K1 b - - 1 1'), 1));
    }

    public function test_every_seeded_puzzle_is_mate_in_one(): void
    {
        $sql = (string) file_get_contents(IQS_ROOT . '/database/seeds/reference/chess_puzzles.sql');
        preg_match_all("/VALUES \\('([a-z0-9-]+)', '([^']+)', 'mate_in_1'/", $sql, $m, PREG_SET_ORDER);
        $this->assertGreaterThanOrEqual(10, count($m));
        foreach ($m as [, $code, $fen]) {
            $s = chess_parse($fen);
            $mates = array_filter(chess_legal($s), fn ($mv) => chess_status(chess_make($s, $mv)) === 'checkmate');
            $this->assertNotEmpty($mates, "$code has a mate in one");
            $this->assertSame('playing', chess_status($s), "$code starts as a normal position");
        }
    }

    public function test_elo(): void
    {
        $this->assertSame(16.0, mg_elo_delta(1000, 1000, 1.0));
        $this->assertSame(-16.0, mg_elo_delta(1000, 1000, 0.0));
        $this->assertLessThan(16, mg_elo_delta(1400, 800, 1.0), 'beating a weaker opponent gains less');
    }
}
