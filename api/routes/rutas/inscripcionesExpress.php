<?php
	$router->post('inscripcionesExpress/mostrar', ['uses' => 'InscripcionesExpressController@mostrar']);
	$router->post('inscripcionesExpress/nuevo', ['uses' => 'InscripcionesExpressController@nuevo']);
	$router->post('inscripcionesExpress/agregarPago', ['uses' => 'InscripcionesExpressController@agregarPago']);
	$router->post('inscripcionesExpress/eliminar', ['uses' => 'InscripcionesExpressController@eliminar']);
?>
