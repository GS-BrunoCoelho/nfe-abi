<?php

declare(strict_types=1);

use NFeABI\Http\Controllers\NFeABIController;
use NFeABI\Http\Controllers\StatusController;
use Slim\App;

return function (App $app): void {
    $app->get('/status', [StatusController::class, 'sefaz']);

    $app->group('/nfe-abi', function ($group) {
        $group->post('/autorizar', [NFeABIController::class, 'autorizar']);
        $group->get('/consultar/{chave}', [NFeABIController::class, 'consultar']);
        $group->post('/cancelar', [NFeABIController::class, 'cancelar']);
    });
};
