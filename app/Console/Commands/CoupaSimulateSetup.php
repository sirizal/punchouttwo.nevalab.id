<?php

namespace App\Console\Commands;

use App\Models\PunchoutConnection;
use App\Services\Coupa\CoupaConnectionResolver;
use App\Support\Cxml\XmlWriter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

final class CoupaSimulateSetup extends Command
{
    protected $signature = 'coupa:simulate-setup
        {--operation=create : create|inspect|edit}
        {--sku= : Optional selected product SKU}
        {--dry-run : Print the cXML payload instead of posting it}';

    protected $description = 'Simulasikan PunchOutSetupRequest dari Coupa ke endpoint lokal';

    public function handle(CoupaConnectionResolver $resolver): int
    {
        $connection = $resolver->resolveOrFail();

        $payload = $this->payload($connection, (string) $this->option('operation'), $this->option('sku'));

        if ($this->option('dry-run')) {
            $this->line($payload);

            return self::SUCCESS;
        }

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'text/xml; charset=UTF-8',
                'Accept' => 'text/xml, application/xml',
            ])->withBody($payload, 'text/xml')->post(route('punchout.setup'));
        } catch (Throwable $exception) {
            $this->error('Gagal memanggil endpoint lokal: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->line('HTTP '.$response->status());
        $this->line($response->body());

        if (preg_match('/<URL>(.*?)<\/URL>/', $response->body(), $matches) === 1) {
            $this->newLine();
            $this->info('StartPage: '.html_entity_decode($matches[1]));
        }

        return $response->successful() ? self::SUCCESS : self::FAILURE;
    }

    private function payload(PunchoutConnection $connection, string $operation, ?string $sku): string
    {
        $writer = XmlWriter::cxml((string) config('coupa.dtd.punchout_setup'));

        $writer->open('Header')
            ->open('From')
            ->open('Credential', ['domain' => $connection->buyer_domain])
            ->element('Identity', $connection->buyer_identity)
            ->close()
            ->close()
            ->open('To')
            ->open('Credential', ['domain' => $connection->supplier_domain])
            ->element('Identity', $connection->supplier_identity)
            ->close()
            ->close()
            ->open('Sender')
            ->open('Credential', ['domain' => $connection->buyer_domain])
            ->element('Identity', $connection->buyer_identity)
            ->element('SharedSecret', $connection->shared_secret)
            ->close()
            ->element('UserAgent', 'Coupa Simulation 1.0')
            ->close()
            ->close();

        $writer->open('Request', ['deploymentMode' => $connection->environment->value])
            ->open('PunchOutSetupRequest', ['operation' => $operation])
            ->raw('<BuyerCookie>'.Str::uuid().'</BuyerCookie>')
            ->open('BrowserFormPost')
            ->element('URL', 'https://test.coupahost.com/cxml/punchout/return')
            ->close()
            ->element('Extrinsic', 'simulator@issworld.com', ['name' => 'UserEmail'])
            ->element('Extrinsic', 'Simulator ISS', ['name' => 'User'])
            ->element('Extrinsic', 'ISS Indonesia', ['name' => 'BusinessUnit']);

        if (filled($sku)) {
            $writer->open('SelectedItem')
                ->open('ItemID')
                ->element('SupplierPartID', (string) $sku)
                ->close()
                ->close();
        }

        $writer->close()
            ->close();

        return $writer->toXml();
    }
}
