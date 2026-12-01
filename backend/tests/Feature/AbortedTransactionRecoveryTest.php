<?php

namespace Tests\Feature;

use App\Models\Collection as ProductCollection;
use App\Models\Product;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class AbortedTransactionRecoveryTest extends TestCase
{
    use DatabaseMigrations;

    public function test_order_recovers_a_postgres_connection_with_an_aborted_transaction(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('This recovery behavior is specific to PostgreSQL.');
        }

        $collection = ProductCollection::query()->create([
            'name' => 'Test collection',
            'slug' => 'test-collection',
        ]);
        $product = Product::query()->create([
            'collection_id' => $collection->id,
            'name' => 'Test product',
            'slug' => 'test-product',
            'price' => '10.00',
            'is_active' => true,
        ]);

        $connection = DB::connection();
        $connection->beginTransaction();

        try {
            $connection->statement('select 1 / 0');
            $this->fail('The statement should fail and abort the PostgreSQL transaction.');
        } catch (QueryException $exception) {
            $this->assertSame('22012', $exception->errorInfo[0] ?? null);
        }

        $this->assertSame(1, $connection->transactionLevel());

        $this->postJson('/api/orders', [
            'name' => 'Test Client',
            'phone' => '0600000000',
            'city' => 'Casablanca',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 1,
            ]],
        ])
            ->assertCreated()
            ->assertJsonPath('data.total_price', '10.00');
    }

    public function test_order_retries_once_when_its_connection_becomes_aborted_during_product_hydration(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('This recovery behavior is specific to PostgreSQL.');
        }

        $collection = ProductCollection::query()->create([
            'name' => 'Test collection',
            'slug' => 'test-collection',
        ]);
        $product = Product::query()->create([
            'collection_id' => $collection->id,
            'name' => 'Test product',
            'slug' => 'test-product',
            'price' => '10.00',
            'is_active' => true,
        ]);

        Log::spy();
        $abortConnectionOnce = true;
        Product::retrieved(function () use (&$abortConnectionOnce): void {
            if (!$abortConnectionOnce) {
                return;
            }

            $abortConnectionOnce = false;
            DB::beginTransaction();
            try {
                DB::statement('select 1 / 0');
                $this->fail('The statement should abort the PostgreSQL transaction.');
            } catch (QueryException $exception) {
                $this->assertSame('22012', $exception->errorInfo[0] ?? null);
            }
        });

        $this->postJson('/api/orders', [
            'name' => 'Test Client',
            'phone' => '0600000000',
            'city' => 'Casablanca',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 1,
            ]],
        ])
            ->assertCreated()
            ->assertJsonPath('data.total_price', '10.00');

        Log::shouldHaveReceived('warning')->once()->withArgs(
            fn (string $message, array $context): bool => $message === 'Retrying order persistence on a fresh database connection.'
                && $context['sql_state'] === '25P02'
                && str_contains(strtolower($context['sql_template'] ?? ''), 'jsonb_to_recordset')
                && !str_contains($context['sql_template'] ?? '', 'Test Client'),
        );
    }
}
