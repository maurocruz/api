<?php

use Plinct\Api\Http\Controller\Config\ConfigController;
use Slim\Routing\RouteCollectorProxy;

return function (RouteCollectorProxy $route)
{
	$route->group('config', function (RouteCollectorProxy $route) {

		// CONFIG
		$route->get('', [ConfigController::class,'config'])->setName('config.config');

		// INSTALL MODULE
		$route->post('/installModule', [ConfigController::class,'installModule'])->setName('config.installModule');

		// UPDATE
		$route->get('/update', [ConfigController::class,'update'])->setName('config.update');

		// INSTALL DATABASE
		$route->post('/installDatabase', [ConfigController::class,'installDatabase'])->setName('config.installDatabase');
	});
};
