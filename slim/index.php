<?php

use App\Database;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;

require __DIR__ . '/vendor/autoload.php';
require_once __DIR__ .'/src/Middleware/AuthMiddleware.php';
require_once __DIR__ .'/src/Middleware/OptionalAuthMiddleware.php';
require_once __DIR__ .'/src/Http/ResponseFactory.php';
require_once __DIR__ .'/src/Helpers/RequestValidator.php';

require_once __DIR__ . '/src/Controllers/UsuarioController.php';
require_once __DIR__ . '/src/Services/UsuarioService.php';
require_once __DIR__ . '/src/Repository/UsuarioRepository.php';

require_once __DIR__ . '/src/Controllers/ChatController.php';
require_once __DIR__ . '/src/Services/ChatService.php';
require_once __DIR__ . '/src/Repository/ChatRepository.php';

require_once __DIR__ . '/src/Controllers/MensajeController.php';
require_once __DIR__ . '/src/Services/MensajeService.php';
require_once __DIR__ . '/src/Repository/MensajeRepository.php';

require_once __DIR__ . '/src/Database.php';

$app = AppFactory::create();

$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();
$app->addErrorMiddleware(true, true, true);

/* $app->add( function ($request, $handler) {
    $response = $handler->handle($request);
    
    return $response
    ->withHeader('Access-Control-Allow-Origin', '*')
    ->withHeader('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, Accept, Origin, Authorization')
    ->withHeader('Access-Control-Allow-Methods', 'OPTIONS, GET, POST, PUT, PATCH, DELETE')
    ->withHeader('Content-Type', 'application/json')
    ;
    }); */
$app->add(function (Request $request, $handler) use ($app): Response {
    if ($request->getMethod() === 'OPTIONS') {
        $response = $app->getResponseFactory()->createResponse(200);
    } else {
        $response = $handler->handle($request);
    }

    return $response
        ->withHeader('Access-Control-Allow-Origin', '*')
        ->withHeader('Access-Control-Allow-Headers', 'X-Requested-With, Content-Type, Accept, Origin, Authorization')
        ->withHeader('Access-Control-Allow-Methods', 'OPTIONS, GET, POST, PUT, PATCH, DELETE');
});
    

$pdo = Database::connect();

$responseFactory = new ResponseFactory();
$requestValidator = new RequestValidator();

$usuarioRepository = new UsuarioRepository($pdo);
$usuarioService = new UsuarioService($usuarioRepository);
$usuarioController = new UsuarioController($usuarioService, $responseFactory, $requestValidator);

$chatRepository = new ChatRepository($pdo);
$chatService = new ChatService($chatRepository, $usuarioRepository, $pdo);
$chatController = new ChatController($chatService, $responseFactory, $requestValidator);

$mensajeRepository = new MensajeRepository($pdo);
$mensajeService = new MensajeService($mensajeRepository, $usuarioRepository);
$mensajeController = new MensajeController($mensajeService, $responseFactory);


$authMiddleware = new AuthMiddleware($usuarioRepository, $app->getResponseFactory());
$optionalAuthMiddleware = new OptionalAuthMiddleware($usuarioRepository);

// Rutas publicas
$app->post('/auth/register', [$usuarioController, 'registrar']);
$app->post('/auth/login', [$usuarioController, 'login']);
$app->get('/usuarios', [$usuarioController, 'listar'])->addMiddleware($optionalAuthMiddleware);

// Rutas protegidas
$app->get('/usuarios/{user_id}', [$usuarioController, 'obtenerPerfil'])->add($authMiddleware);
$app->put('/usuarios/{user_id}', [$usuarioController, 'editar'])->add($authMiddleware);
$app->delete('/usuarios/{user_id}', [$usuarioController, 'eliminar'])->addMiddleware($authMiddleware);

$app->post('/chats/{user_id}', [$chatController, 'crear'])->add($authMiddleware);
$app->get('/chats', [$chatController, 'listar'])->add($authMiddleware);
$app->put('/chats/{user_id}', [$chatController, 'actualizar'])->add($authMiddleware);
$app->get('/chats/{user_id}/historia', [$chatController, 'historia'])->add($authMiddleware);
$app->get('/chats/{user_id}/historia/{quantity}', [$chatController, 'historia'])->add($authMiddleware);

$app->delete('/mensajes/{message_id}', [$mensajeController, 'eliminar'])->add($authMiddleware);

$app->run();
