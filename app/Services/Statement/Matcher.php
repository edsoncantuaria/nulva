<?php

namespace App\Services\Statement;

use App\Models\Charge;

/**
 * Casa créditos de extrato com cobranças abertas. Puro (sem efeitos colaterais).
 */
final class Matcher
{
    /**
     * @param  list<StatementLine>  $lines
     * @param  iterable<int, Charge|array{id:int,seq:int,amount_cents:int,payer_name:string,due_on:string,txid:string,status:string}>  $openCharges
     * @param  list<string>  $alreadyImportedExternalIds  event_ids já existentes (sem prefixo "stmt:")
     * @return list<array{line: StatementLine, match: MatchResult}>
     */
    public function match(array $lines, iterable $openCharges, array $alreadyImportedExternalIds = [], int $toleranceDays = 5, int $toleranceCents = 0): array
    {
        $toleranceDays = max(0, min(60, $toleranceDays));
        $toleranceCents = max(0, $toleranceCents);
        $charges = [];
        foreach ($openCharges as $charge) {
            $charges[] = $this->normalizeCharge($charge);
        }

        $imported = array_fill_keys($alreadyImportedExternalIds, true);

        /** @var list<array{line: StatementLine, match: MatchResult, score: int, date: string}> $resolved */
        $resolved = [];
        foreach ($lines as $line) {
            $externalId = $line->externalId ?? '';
            if ($externalId !== '' && isset($imported[$externalId])) {
                $resolved[] = [
                    'line' => $line,
                    'match' => new MatchResult(MatchResult::ALREADY_IMPORTED, null, [], 'Este lançamento já foi importado antes.'),
                    'score' => -1,
                    'date' => $line->date->format('Y-m-d'),
                ];

                continue;
            }

            $resolved[] = $this->matchLine($line, $charges, $toleranceDays, $toleranceCents);
        }

        // Uma cobrança não pode ser casada com dois créditos na mesma importação.
        $this->dedupeCharges($resolved);

        return array_map(fn (array $r) => ['line' => $r['line'], 'match' => $r['match']], $resolved);
    }

    /**
     * @param  list<array{id:int, code:string, payer_name:string, amount_cents:int, due_on:string, txid:string}>  $charges
     * @return array{line: StatementLine, match: MatchResult, score: int, date: string}
     */
    private function matchLine(StatementLine $line, array $charges, int $toleranceDays, int $toleranceCents): array
    {
        $memoNorm = $this->normalizeText($line->memo);

        // (a) memo contém o txid
        foreach ($charges as $charge) {
            if ($charge['txid'] !== '' && str_contains(mb_strtoupper($line->memo), mb_strtoupper($charge['txid']))) {
                return [
                    'line' => $line,
                    'match' => new MatchResult(MatchResult::STRONG, $this->candidate($charge, $memoNorm, $line), [], 'O código da cobrança aparece no extrato.'),
                    'score' => 100,
                    'date' => $line->date->format('Y-m-d'),
                ];
            }
        }

        $sameAmount = array_values(array_filter($charges, fn (array $c) => $c['amount_cents'] === $line->amountCents));

        if (count($sameAmount) === 1) {
            $charge = $sameAmount[0];
            $candidate = $this->candidate($charge, $memoNorm, $line);
            $nameMatch = $candidate['name_score'] > 0;
            $confidence = $nameMatch ? MatchResult::STRONG : MatchResult::PROBABLE;
            $nearDate = $candidate['date_diff_days'] <= $toleranceDays;
            $reason = $nameMatch
                ? 'Valor igual e nome do pagador combina com o extrato.'
                : 'Valor igual a uma única cobrança aberta.';
            if ($nearDate) {
                $reason .= ' Data próxima do vencimento (dentro da tolerância de '.$toleranceDays.' dia(s)).';
            }

            return [
                'line' => $line,
                'match' => new MatchResult($confidence, $candidate, [], $reason),
                'score' => $nameMatch ? 90 : 70,
                'date' => $line->date->format('Y-m-d'),
            ];
        }

        if (count($sameAmount) > 1) {
            $candidates = array_map(fn (array $c) => $this->candidate($c, $memoNorm, $line), $sameAmount);
            usort($candidates, function (array $a, array $b) {
                $cmp = $b['name_score'] <=> $a['name_score'];
                if ($cmp !== 0) {
                    return $cmp;
                }

                $cmp = $a['date_diff_days'] <=> $b['date_diff_days'];
                if ($cmp !== 0) {
                    return $cmp;
                }

                return $a['due_on'] <=> $b['due_on'];
            });

            return [
                'line' => $line,
                'match' => new MatchResult(MatchResult::AMBIGUOUS, null, $candidates, 'Mais de uma cobrança aberta tem esse valor. Escolha a cobrança certa.'),
                'score' => 40,
                'date' => $line->date->format('Y-m-d'),
            ];
        }

        if ($toleranceCents > 0) {
            $near = [];
            foreach ($charges as $charge) {
                $candidate = $this->candidate($charge, $memoNorm, $line);
                if ($candidate['amount_diff_cents'] > 0
                    && $candidate['amount_diff_cents'] <= $toleranceCents
                    && $candidate['date_diff_days'] <= $toleranceDays) {
                    $near[] = $candidate;
                }
            }
            if (count($near) === 1) {
                $candidate = $near[0];

                return [
                    'line' => $line,
                    'match' => new MatchResult(MatchResult::PROBABLE, $candidate, [], 'Valor dentro da tolerância configurada e data próxima do vencimento. Ao aplicar, a diferença fica para a sua decisão.'),
                    'score' => 60,
                    'date' => $line->date->format('Y-m-d'),
                ];
            }
            if (count($near) > 1) {
                usort($near, fn (array $a, array $b) => ($a['amount_diff_cents'] <=> $b['amount_diff_cents']) ?: ($a['date_diff_days'] <=> $b['date_diff_days']));

                return [
                    'line' => $line,
                    'match' => new MatchResult(MatchResult::AMBIGUOUS, null, $near, 'Mais de uma cobrança aberta está dentro da tolerância de valor e data. Escolha a cobrança certa.'),
                    'score' => 35,
                    'date' => $line->date->format('Y-m-d'),
                ];
            }
        }

        return [
            'line' => $line,
            'match' => new MatchResult(MatchResult::NONE, null, [], 'Nenhuma cobrança aberta com esse valor.'),
            'score' => 0,
            'date' => $line->date->format('Y-m-d'),
        ];
    }

    /**
     * @param  list<array{line: StatementLine, match: MatchResult, score: int, date: string}>  $resolved
     */
    private function dedupeCharges(array &$resolved): void
    {
        // Agrupa índices por charge id casada.
        $owners = [];
        foreach ($resolved as $i => $r) {
            $charge = $r['match']->charge;
            if ($charge === null || ! $r['match']->preselected()) {
                continue;
            }
            $owners[$charge['id']][] = $i;
        }

        foreach ($owners as $indexes) {
            if (count($indexes) <= 1) {
                continue;
            }
            // vencedor: maior score; empate: mais antigo (data menor)
            usort($indexes, function (int $a, int $b) use ($resolved) {
                $cmp = $resolved[$b]['score'] <=> $resolved[$a]['score'];
                if ($cmp !== 0) {
                    return $cmp;
                }

                return $resolved[$a]['date'] <=> $resolved[$b]['date'];
            });
            $winner = array_shift($indexes);
            foreach ($indexes as $loser) {
                $loserCharge = $resolved[$loser]['match']->charge;
                $resolved[$loser] = [
                    'line' => $resolved[$loser]['line'],
                    'match' => new MatchResult(
                        MatchResult::AMBIGUOUS,
                        null,
                        $loserCharge !== null ? [$loserCharge] : [],
                        'Esta cobrança já foi casada com outro lançamento desta importação. Escolha outra ou deixe sem marcar.',
                    ),
                    'score' => 10,
                    'date' => $resolved[$loser]['date'],
                ];
            }
            // mantém o vencedor como está
            unset($winner);
        }
    }

    /**
     * @param  array{id:int, code:string, payer_name:string, amount_cents:int, due_on:string, txid:string}  $charge
     * @return array{id:int, code:string, payer_name:string, amount_cents:int, due_on:string, txid:string, name_score:int, date_diff_days:int, amount_diff_cents:int}
     */
    private function candidate(array $charge, string $memoNorm, StatementLine $line): array
    {
        $charge['name_score'] = $this->nameAffinity($charge['payer_name'], $memoNorm);
        $due = \DateTimeImmutable::createFromFormat('!Y-m-d', $charge['due_on']);
        $charge['date_diff_days'] = $due === false ? PHP_INT_MAX : abs((int) $line->date->diff($due)->format('%a'));
        $charge['amount_diff_cents'] = abs($charge['amount_cents'] - $line->amountCents);

        return $charge;
    }

    private function nameAffinity(string $payerName, string $memoNorm): int
    {
        $tokens = $this->tokens($payerName);
        $score = 0;
        foreach ($tokens as $token) {
            if (mb_strlen($token) >= 3 && str_contains($memoNorm, $token)) {
                $score++;
            }
        }

        return $score;
    }

    /**
     * @return list<string>
     */
    private function tokens(string $text): array
    {
        $norm = $this->normalizeText($text);
        $parts = preg_split('/[^a-z0-9]+/u', $norm) ?: [];

        return array_values(array_filter($parts, fn (string $p) => $p !== ''));
    }

    private function normalizeText(string $text): string
    {
        $value = mb_strtolower(trim($text));
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        $value = is_string($ascii) ? $ascii : $value;

        return $value;
    }

    /**
     * @param  Charge|array{id:int,seq:int,amount_cents:int,payer_name:string,due_on:mixed,txid:string,status?:string}  $charge
     * @return array{id:int, code:string, payer_name:string, amount_cents:int, due_on:string, txid:string}
     */
    private function normalizeCharge(Charge|array $charge): array
    {
        if ($charge instanceof Charge) {
            return [
                'id' => $charge->id,
                'code' => $charge->code(),
                'payer_name' => $charge->payer_name,
                'amount_cents' => $charge->amount_cents,
                'due_on' => $charge->due_on->toDateString(),
                'txid' => $charge->txid,
            ];
        }

        $due = $charge['due_on'];
        if ($due instanceof \DateTimeInterface) {
            $due = $due->format('Y-m-d');
        }

        return [
            'id' => (int) $charge['id'],
            'code' => 'NV-'.str_pad((string) $charge['seq'], 4, '0', STR_PAD_LEFT),
            'payer_name' => (string) $charge['payer_name'],
            'amount_cents' => (int) $charge['amount_cents'],
            'due_on' => (string) $due,
            'txid' => (string) $charge['txid'],
        ];
    }
}
