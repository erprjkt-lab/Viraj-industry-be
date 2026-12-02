<?php

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';

// Bootstrap the framework
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    /** @var \App\Services\PartyService $service */
    $service = $app->make(\App\Services\PartyService::class);

    echo "Creating customer...\n";
    $cust = $service->createParty([
        'party_name' => 'AutoTest Customer',
        'mobile' => '9000000001',
    ], 'customer');
    echo "Customer created: " . ($cust->party_code ?? 'no-code') . "\n";

    echo "Creating vendor...\n";
    $vend = $service->createParty([
        'party_name' => 'AutoTest Vendor',
    ], 'vendor');
    echo "Vendor created: " . ($vend->party_code ?? 'no-code') . "\n";

    echo "Creating supplier...\n";
    $sup = $service->createParty([
        'party_name' => 'AutoTest Supplier',
    ], 'supplier');
    echo "Supplier created: " . ($sup->party_code ?? 'no-code') . "\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo $e->getTraceAsString();
}

// Allow graceful shutdown
$kernel->terminate(new Symfony\Component\Console\Input\ArgvInput(), new Symfony\Component\Console\Output\ConsoleOutput());
