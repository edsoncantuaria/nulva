<?php

namespace Tests\Feature;

use App\Models\Charge;
use App\Models\PaymentEvent;
use App\Models\User;
use App\Services\ChargeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class StatementImportTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    private function makeCharge(int $cents, string $payer, string $due, string $status = Charge::OPEN): Charge
    {
        $charge = app(ChargeService::class)->create($this->user, [
            'amount_cents' => $cents,
            'description' => 'Serviço',
            'payer_name' => $payer,
            'due_on' => $due,
        ]);
        if ($status === Charge::EXPIRED) {
            $charge->forceFill(['status' => Charge::EXPIRED])->save();
        }
        if ($status === Charge::PAID) {
            $charge->markPaid($cents, 'simulação');
        }

        return $charge;
    }

    private function ofx(string $body): string
    {
        return "OFXHEADER:100\nDATA:OFXSGML\nVERSION:102\nCHARSET:1252\n\n<OFX><BANKMSGSRSV1><STMTTRNRS><STMTRS><BANKTRANLIST>".$body.'</BANKTRANLIST></STMTRS></STMTTRNRS></BANKMSGSRSV1></OFX>';
    }

    private function stmt(string $type, string $date, string $amount, string $fitid, string $memo): string
    {
        return "<STMTTRN><TRNTYPE>{$type}<DTPOSTED>{$date}<TRNAMT>{$amount}<FITID>{$fitid}<MEMO>{$memo}</STMTTRN>";
    }

    public function test_preview_matches_open_charges_and_apply_marks_paid(): void
    {
        $charge = $this->makeCharge(2500, 'Marina Costa', now()->addDay()->toDateString());
        $content = $this->ofx($this->stmt('CREDIT', '20260401', '25.00', 'F1', 'PIX MARINA COSTA'));

        $this->actingAs($this->user)
            ->post(route('statement.preview'), ['statement' => UploadedFile::fake()->createWithContent('extrato.ofx', $content)])
            ->assertRedirect(route('statement.show'));

        $preview = session('statement_preview');
        $this->assertNotNull($preview);
        $this->assertCount(1, $preview['lines']);
        $this->assertSame('forte', $preview['lines'][0]['confidence']);
        $this->assertSame($charge->id, $preview['lines'][0]['charge']['id']);

        $this->actingAs($this->user)
            ->post(route('statement.apply'), ['lines' => [0]])
            ->assertRedirect(route('reconciliation.index'))
            ->assertSessionHas('toast');

        $charge->refresh();
        $this->assertSame(Charge::PAID, $charge->status);
        $this->assertSame('extrato', $charge->paid_via);
        $this->assertSame(2500, $charge->paid_amount_cents);
        $this->assertDatabaseHas('payment_events', [
            'user_id' => $this->user->id,
            'event_id' => 'stmt:F1',
            'txid' => $charge->txid,
            'source' => 'extrato',
            'result' => 'casou',
        ]);
    }

    public function test_csv_import_works(): void
    {
        $charge = $this->makeCharge(65000, 'Bruno Tavares', now()->addDay()->toDateString());
        $csv = "Data;Histórico;Valor\n02/04/2026;PIX BRUNO;650,00\n";

        $this->actingAs($this->user)
            ->post(route('statement.preview'), ['statement' => UploadedFile::fake()->createWithContent('extrato.csv', $csv)])
            ->assertRedirect(route('statement.show'));

        $this->actingAs($this->user)->post(route('statement.apply'), ['lines' => [0]])->assertRedirect();
        $this->assertSame(Charge::PAID, $charge->fresh()->status);
    }

    public function test_reimporting_same_file_does_not_duplicate_or_remark(): void
    {
        $this->makeCharge(2500, 'Marina Costa', now()->addDay()->toDateString());
        $content = $this->ofx($this->stmt('CREDIT', '20260401', '25.00', 'DUP1', 'PIX MARINA'));

        $this->actingAs($this->user)->post(route('statement.preview'), ['statement' => UploadedFile::fake()->createWithContent('a.ofx', $content)]);
        $this->actingAs($this->user)->post(route('statement.apply'), ['lines' => [0]]);

        $this->actingAs($this->user)->post(route('statement.preview'), ['statement' => UploadedFile::fake()->createWithContent('a.ofx', $content)]);
        $preview = session('statement_preview');
        $this->assertSame('ja_importado', $preview['lines'][0]['confidence']);

        $this->actingAs($this->user)->post(route('statement.apply'), ['lines' => [0]])->assertRedirect(route('reconciliation.index'));
        $this->assertSame(1, PaymentEvent::where('event_id', 'stmt:DUP1')->count());
    }

    public function test_ambiguous_line_requires_choice(): void
    {
        $c1 = $this->makeCharge(18000, 'Diego Freitas', now()->addDays(7)->toDateString());
        $c2 = $this->makeCharge(18000, 'Helena Prado', now()->addDays(10)->toDateString());
        $content = $this->ofx($this->stmt('CREDIT', '20260401', '180.00', 'AMB1', 'PIX RECEBIDO'));

        $this->actingAs($this->user)->post(route('statement.preview'), ['statement' => UploadedFile::fake()->createWithContent('a.ofx', $content)]);
        $preview = session('statement_preview');
        $this->assertSame('ambiguo', $preview['lines'][0]['confidence']);
        $this->assertCount(2, $preview['lines'][0]['candidates']);

        // sem escolha: não aplica
        $this->actingAs($this->user)->post(route('statement.apply'), ['lines' => [0]]);
        $this->assertSame(Charge::OPEN, $c1->fresh()->status);
        $this->assertSame(Charge::OPEN, $c2->fresh()->status);

        // com escolha
        $this->actingAs($this->user)->post(route('statement.preview'), ['statement' => UploadedFile::fake()->createWithContent('a.ofx', $content)]);
        $this->actingAs($this->user)->post(route('statement.apply'), ['lines' => [0], 'choice' => [0 => $c2->id]]);
        $this->assertSame(Charge::OPEN, $c1->fresh()->status);
        $this->assertSame(Charge::PAID, $c2->fresh()->status);
    }

    public function test_idor_user_cannot_apply_to_other_users_charge(): void
    {
        $other = User::factory()->create();
        $otherCharge = app(ChargeService::class)->create($other, [
            'amount_cents' => 5000, 'description' => 'x', 'payer_name' => 'Outro', 'due_on' => now()->addDay()->toDateString(),
        ]);
        $mineA = $this->makeCharge(5000, 'Minha A', now()->addDays(5)->toDateString());
        $mineB = $this->makeCharge(5000, 'Minha B', now()->addDays(6)->toDateString());
        $content = $this->ofx($this->stmt('CREDIT', '20260401', '50.00', 'IDOR1', 'PIX'));

        $this->actingAs($this->user)->post(route('statement.preview'), ['statement' => UploadedFile::fake()->createWithContent('a.ofx', $content)]);
        $preview = session('statement_preview');
        $this->assertSame('ambiguo', $preview['lines'][0]['confidence']);
        $candidateIds = array_column($preview['lines'][0]['candidates'], 'id');
        $this->assertContains($mineA->id, $candidateIds);
        $this->assertContains($mineB->id, $candidateIds);
        $this->assertNotContains($otherCharge->id, $candidateIds);

        // tenta forçar o charge do outro
        $this->actingAs($this->user)->post(route('statement.apply'), ['lines' => [0], 'choice' => [0 => $otherCharge->id]]);

        $this->assertSame(Charge::OPEN, $otherCharge->fresh()->status);
        $this->assertSame(Charge::OPEN, $mineA->fresh()->status);
        $this->assertSame(Charge::OPEN, $mineB->fresh()->status);
        $this->assertDatabaseMissing('payment_events', ['user_id' => $this->user->id, 'event_id' => 'stmt:IDOR1']);
    }

    public function test_invalid_file_shows_clear_error(): void
    {
        $this->actingAs($this->user)
            ->post(route('statement.preview'), ['statement' => UploadedFile::fake()->createWithContent('lixo.ofx', 'isso não é nada válido')])
            ->assertSessionHasErrors('statement');
    }

    public function test_empty_file_shows_clear_error(): void
    {
        $this->actingAs($this->user)
            ->post(route('statement.preview'), ['statement' => UploadedFile::fake()->createWithContent('vazio.csv', '')])
            ->assertSessionHasErrors('statement');
    }

    public function test_over_limit_lines_is_rejected(): void
    {
        $lines = "Data;Histórico;Valor\n";
        for ($i = 0; $i < 2001; $i++) {
            $lines .= "01/04/2026;PIX {$i};10,00\n";
        }

        $this->actingAs($this->user)
            ->post(route('statement.preview'), ['statement' => UploadedFile::fake()->createWithContent('grande.csv', $lines)])
            ->assertSessionHasErrors('statement');
    }

    public function test_unauthenticated_user_cannot_access_statement_routes(): void
    {
        $this->get(route('statement.form'))->assertRedirect(route('login'));
        $this->post(route('statement.preview'))->assertRedirect(route('login'));
        $this->get(route('statement.show'))->assertRedirect(route('login'));
        $this->post(route('statement.apply'))->assertRedirect(route('login'));
    }

    public function test_txid_match_with_different_amount_goes_to_difference_flow(): void
    {
        $charge = $this->makeCharge(2500, 'Marina Costa', now()->addDay()->toDateString());
        $content = $this->ofx($this->stmt('CREDIT', '20260401', '20.00', 'DIF1', 'PIX '.$charge->txid));

        $this->actingAs($this->user)->post(route('statement.preview'), ['statement' => UploadedFile::fake()->createWithContent('a.ofx', $content)]);
        $preview = session('statement_preview');
        $this->assertSame('forte', $preview['lines'][0]['confidence']);

        $this->actingAs($this->user)->post(route('statement.apply'), ['lines' => [0]]);

        $charge->refresh();
        $this->assertSame(Charge::OPEN, $charge->status);
        $this->assertDatabaseHas('payment_events', [
            'event_id' => 'stmt:DIF1',
            'result' => 'valor_diferente',
            'source' => 'extrato',
        ]);
    }

    public function test_example_files_are_downloadable(): void
    {
        $this->actingAs($this->user)->get(route('statement.example', 'exemplo.ofx'))->assertOk();
        $this->actingAs($this->user)->get(route('statement.example', 'exemplo.csv'))->assertOk();
        $this->actingAs($this->user)->get(route('statement.example', 'nope.txt'))->assertNotFound();
    }

    public function test_expired_and_paid_charges_are_not_suggested(): void
    {
        $this->makeCharge(2500, 'Marina', now()->subDay()->toDateString(), Charge::EXPIRED);
        $this->makeCharge(2500, 'Joana', now()->addDay()->toDateString(), Charge::PAID);
        $content = $this->ofx($this->stmt('CREDIT', '20260401', '25.00', 'NOP1', 'PIX'));

        $this->actingAs($this->user)->post(route('statement.preview'), ['statement' => UploadedFile::fake()->createWithContent('a.ofx', $content)]);
        $preview = session('statement_preview');
        $this->assertSame('sem_cobranca', $preview['lines'][0]['confidence']);
    }

    public function test_report_shows_bank_only_sales_only_and_difference_and_exports_csv(): void
    {
        $matched = $this->makeCharge(2500, 'Marina Costa', now()->addDay()->toDateString());
        $salesOnly = $this->makeCharge(7000, 'Sem Lancamento', now()->addDays(3)->toDateString());
        $content = $this->ofx(
            $this->stmt('CREDIT', '20260401', '25.00', 'R1', 'PIX MARINA COSTA')
            .$this->stmt('CREDIT', '20260402', '99.00', 'R2', 'PIX CLIENTE AVULSO')
        );

        $this->actingAs($this->user)
            ->post(route('statement.preview'), ['statement' => UploadedFile::fake()->createWithContent('extrato.ofx', $content)])
            ->assertRedirect(route('statement.show'));

        $report = session('statement_preview')['report'];
        $this->assertSame(1, $report['matched_count']);
        $this->assertSame(1, $report['bank_only_count']);
        $this->assertSame(9900, $report['bank_only_total_cents']);
        $this->assertSame(1, $report['sales_only_count']);
        $this->assertSame($salesOnly->id, $report['sales_only'][0]['id']);
        $this->assertSame(12400 - 9500, $report['difference_cents']);

        $this->actingAs($this->user)->get(route('statement.show'))
            ->assertOk()
            ->assertSee('Relatório da conciliação')
            ->assertSee('Só no banco')
            ->assertSee('Só nas vendas')
            ->assertSee('Diferença total');

        $csv = $this->actingAs($this->user)->get(route('statement.report'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Só no banco', $csv);
        $this->assertStringContainsString('Só nas vendas', $csv);
        $this->assertStringContainsString('Diferença total', $csv);
        $this->assertSame(Charge::OPEN, $matched->fresh()->status);
    }

    public function test_not_a_sale_marking_skips_line_on_apply(): void
    {
        $charge = $this->makeCharge(2500, 'Marina Costa', now()->addDay()->toDateString());
        $content = $this->ofx($this->stmt('CREDIT', '20260401', '25.00', 'NS1', 'PIX MARINA COSTA'));

        $this->actingAs($this->user)->post(route('statement.preview'), ['statement' => UploadedFile::fake()->createWithContent('a.ofx', $content)]);
        $this->actingAs($this->user)
            ->post(route('statement.apply'), ['lines' => [0], 'mark' => [0 => 'nao_e_venda']])
            ->assertRedirect(route('reconciliation.index'));

        $this->assertSame(Charge::OPEN, $charge->fresh()->status);
        $this->assertDatabaseMissing('payment_events', ['event_id' => 'stmt:NS1']);
    }

    public function test_split_credit_between_two_charges_when_sum_matches(): void
    {
        $a = $this->makeCharge(2500, 'Marina Costa', now()->addDay()->toDateString());
        $b = $this->makeCharge(7500, 'Bruno Tavares', now()->addDays(2)->toDateString());
        $content = $this->ofx($this->stmt('CREDIT', '20260401', '100.00', 'SP1', 'PIX PAGAMENTO CONJUNTO'));

        $this->actingAs($this->user)->post(route('statement.preview'), ['statement' => UploadedFile::fake()->createWithContent('a.ofx', $content)]);
        $this->assertSame('sem_cobranca', session('statement_preview')['lines'][0]['confidence']);

        $this->actingAs($this->user)
            ->post(route('statement.apply'), ['lines' => [0], 'split' => [0 => [$a->id, $b->id]]])
            ->assertRedirect(route('reconciliation.index'));

        $this->assertSame(Charge::PAID, $a->fresh()->status);
        $this->assertSame(Charge::PAID, $b->fresh()->status);
        $this->assertDatabaseHas('payment_events', ['event_id' => 'stmt:SP1:'.$a->id, 'result' => 'casou']);
        $this->assertDatabaseHas('payment_events', ['event_id' => 'stmt:SP1:'.$b->id, 'result' => 'casou']);
    }

    public function test_split_with_wrong_sum_applies_nothing(): void
    {
        $a = $this->makeCharge(2500, 'Marina Costa', now()->addDay()->toDateString());
        $b = $this->makeCharge(7500, 'Bruno Tavares', now()->addDays(2)->toDateString());
        $content = $this->ofx($this->stmt('CREDIT', '20260401', '90.00', 'SP2', 'PIX PAGAMENTO CONJUNTO'));

        $this->actingAs($this->user)->post(route('statement.preview'), ['statement' => UploadedFile::fake()->createWithContent('a.ofx', $content)]);
        $this->actingAs($this->user)->post(route('statement.apply'), ['lines' => [0], 'split' => [0 => [$a->id, $b->id]]]);

        $this->assertSame(Charge::OPEN, $a->fresh()->status);
        $this->assertSame(Charge::OPEN, $b->fresh()->status);
        $this->assertSame(0, PaymentEvent::where('event_id', 'like', 'stmt:SP2%')->count());
    }

    public function test_tolerance_fields_suggest_near_amount_charge(): void
    {
        $charge = $this->makeCharge(2500, 'Marina Costa', now()->addDays(2)->toDateString());
        $content = $this->ofx($this->stmt('CREDIT', now()->format('Ymd'), '24.90', 'TOL1', 'PIX MARINA'));

        $this->actingAs($this->user)->post(route('statement.preview'), [
            'statement' => UploadedFile::fake()->createWithContent('a.ofx', $content),
            'tolerance_days' => 5,
            'tolerance_amount' => '0,50',
        ])->assertRedirect(route('statement.show'));

        $preview = session('statement_preview');
        $this->assertSame('provavel', $preview['lines'][0]['confidence']);
        $this->assertSame($charge->id, $preview['lines'][0]['charge']['id']);
        $this->assertSame(50, $preview['report']['tolerance_cents']);
    }
}
