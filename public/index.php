<?php
// OMS Application Entry Point
use think\App;

require __DIR__ . '/../vendor/autoload.php';

// Pass explicit root path — vendor junction would otherwise resolve to tp8
$app = new App(dirname(__DIR__));
$http = $app->http;
$response = $http->run();
$response->send();
$http->end($response);
