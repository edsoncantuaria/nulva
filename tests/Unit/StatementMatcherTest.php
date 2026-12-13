<?php

namespace Tests\Unit;

use App\Services\Statement\Matcher;
use App\Services\Statement\MatchResult;
use App\Services\Statement\StatementLine;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class StatementMatcherTest extends TestCase
{
    /** @return array{id:int,seq:int,amount_cents:int,payer_name:string,due_on:string,txid:string,status:string} */
    private function charge(int $id, int $seq, int $cents, string $payer, string $due, string $txid = 'TX'): array
    {
        return ['id' => $id, 'seq' => $seq, 'amount_cents' => $cents, 'payer_name' => $payer, 'due_on' => $due, 'txid' => $txid, 'status' => 'aberta'];
    }

    private function line(int $cents, string $memo, string $date = '2026-04-01', ?string $id = null): StatementLine
    {
        return new StatementLine(CarbonImmutable::parse($date), $cents, $memo, $id ?? 'id-'.md5($memo.$cents.$date));
    }

    public function test_txid_in_memo_is_strong_match(): void
    {
        $matches = (new Matcher)->match(
            [$this->line(2500, 'PIX NULVAABC123 ok', '2026-04-01', 'e1')],
            [$this->charge(1, 1, 2500, 'Marina', '2026-04-10', 'NULVAABC123')],
        );

        $this->assertSame(MatchResult::STRONG, $matches[0]['match']->confidence);
        $this->assertSame(1, $matches[0]['match']->charge['id']);
    }

    public function test_single_exact_amount_is_probable(): void
    {
        $matches = (new Matcher)->match(
            [$this->line(65000, 'PIX RECEBIDO', '2026-04-01', 'e1')],
            [$this->charge(2, 2, 65000, 'Bruno Tavares', '2026-04-10', 'TX2')],
        );

        $this->assertSame(MatchResult::PROBABLE, $matches[0]['match']->confidence);
        $this->assertSame(2, $matches[0]['match']->charge['id']);
    }

    public function test_single_exact_amount_with_name_token_becomes_strong(): void
    {
        $matches = (new Matcher)->match(
            [$this->line(65000, 'PIX RECEBIDO BRUNO TAVARES', '2026-04-01', 'e1')],
            [$this->charge(2, 2, 65000, 'Bruno Tavares', '2026-04-10', 'TX2')],
        );

        $this->assertSame(MatchResult::STRONG, $matches[0]['match']->confidence);
    }

    public function test_ambiguous_when_multiple_charges_share_amount(): void
    {
        $matches = (new Matcher)->match(
            [$this->line(18000, 'PIX RECEBIDO', '2026-04-01', 'e1')],
            [
                $this->charge(7, 7, 18000, 'Diego Freitas', '2026-04-10', 'TX7'),
                $this->charge(8, 8, 18000, 'Helena Prado', '2026-04-15', 'TX8'),
            ],
        );

        $this->assertSame(MatchResult::AMBIGUOUS, $matches[0]['match']->confidence);
        $this->assertNull($matches[0]['match']->charge);
        $this->assertCount(2, $matches[0]['match']->candidates);
    }

    public function test_ambiguous_candidates_prefer_name_affinity_then_due_date(): void
    {
        $matches = (new Matcher)->match(
            [$this->line(18000, 'PIX HELENA PRADO', '2026-04-01', 'e1')],
            [
                $this->charge(7, 7, 18000, 'Diego Freitas', '2026-04-10', 'TX7'),
                $this->charge(8, 8, 18000, 'Helena Prado', '2026-04-15', 'TX8'),
            ],
        );

        $this->assertSame(8, $matches[0]['match']->candidates[0]['id']);
    }

    public function test_no_match_when_amount_not_found(): void
    {
        $matches = (new Matcher)->match(
            [$this->line(9900, 'PIX CLIENTE', '2026-04-01', 'e1')],
            [$this->charge(1, 1, 2500, 'Marina', '2026-04-10', 'TX1')],
        );

        $this->assertSame(MatchResult::NONE, $matches[0]['match']->confidence);
    }

    public function test_already_imported_external_id_is_flagged(): void
    {
        $matches = (new Matcher)->match(
            [$this->line(2500, 'PIX MARINA', '2026-04-01', 'ja-visto')],
            [$this->charge(1, 1, 2500, 'Marina', '2026-04-10', 'TX1')],
            ['ja-visto'],
        );

        $this->assertSame(MatchResult::ALREADY_IMPORTED, $matches[0]['match']->confidence);
        $this->assertNull($matches[0]['match']->charge);
    }

    public function test_same_charge_cannot_be_matched_twice_in_same_import(): void
    {
        $matches = (new Matcher)->match(
            [
                $this->line(2500, 'PIX A', '2026-04-02', 'e2'),
                $this->line(2500, 'PIX B', '2026-04-01', 'e1'),
            ],
            [$this->charge(1, 1, 2500, 'Marina Costa', '2026-04-10', 'TX1')],
        );

        $confidences = array_map(fn ($m) => $m['match']->confidence, $matches);
        $this->assertContains(MatchResult::PROBABLE, $confidences);
        $this->assertContains(MatchResult::AMBIGUOUS, $confidences);

        // O de maior confiança/mais antigo leva: ambos mesma confiança, e1 é mais antigo.
        $this->assertSame(MatchResult::AMBIGUOUS, $matches[0]['match']->confidence); // e2 (mais novo) perde
        $this->assertSame(MatchResult::PROBABLE, $matches[1]['match']->confidence); // e1 (mais antigo) ganha
    }

    public function test_higher_confidence_wins_when_charge_is_disputed(): void
    {
        $matches = (new Matcher)->match(
            [
                $this->line(2500, 'PIX QUALQUER', '2026-04-01', 'e1'),
                $this->line(2500, 'PIX COM TX1 NA MEMO', '2026-04-02', 'e2'),
            ],
            [$this->charge(1, 1, 2500, 'Marina', '2026-04-10', 'TX1')],
        );

        $this->assertSame(MatchResult::STRONG, $matches[1]['match']->confidence);
        $this->assertSame(1, $matches[1]['match']->charge['id']);
        $this->assertNotSame(MatchResult::STRONG, $matches[0]['match']->confidence);
    }

    public function test_near_amount_within_tolerances_is_probable(): void
    {
        $matches = (new Matcher)->match(
            [$this->line(2490, 'PIX MARINA', '2026-04-08', 'e1')],
            [$this->charge(1, 1, 2500, 'Marina', '2026-04-10', 'TX1')],
            [],
            toleranceDays: 5,
            toleranceCents: 50,
        );

        $this->assertSame(MatchResult::PROBABLE, $matches[0]['match']->confidence);
        $this->assertSame(10, $matches[0]['match']->charge['amount_diff_cents']);
        $this->assertSame(2, $matches[0]['match']->charge['date_diff_days']);
    }

    public function test_near_amount_outside_date_tolerance_is_not_suggested(): void
    {
        $matches = (new Matcher)->match(
            [$this->line(2490, 'PIX MARINA', '2026-03-01', 'e1')],
            [$this->charge(1, 1, 2500, 'Marina', '2026-04-10', 'TX1')],
            [],
            toleranceDays: 5,
            toleranceCents: 50,
        );

        $this->assertSame(MatchResult::NONE, $matches[0]['match']->confidence);
    }

    public function test_near_amount_without_amount_tolerance_is_not_suggested(): void
    {
        $matches = (new Matcher)->match(
            [$this->line(2490, 'PIX MARINA', '2026-04-09', 'e1')],
            [$this->charge(1, 1, 2500, 'Marina', '2026-04-10', 'TX1')],
        );

        $this->assertSame(MatchResult::NONE, $matches[0]['match']->confidence);
    }
}
