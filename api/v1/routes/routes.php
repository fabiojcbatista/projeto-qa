<?php
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/UserController.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_once __DIR__ . '/../controllers/AccountController.php';
require_once __DIR__ . '/../controllers/AccountTransactionController.php';
require_once __DIR__ . '/../controllers/PlayerController.php';
require_once __DIR__ . '/../controllers/TeamController.php';
require_once __DIR__ . '/../controllers/RoundScoreController.php';
require_once __DIR__ . '/../controllers/LeagueController.php';
require_once __DIR__ . '/../controllers/AwardController.php';
require_once __DIR__ . '/../controllers/TeamLeagueController.php';

// CORS (BUG-010): centralizado exclusivamente no .htaccess — antes era enviado
// aqui E no Apache, duplicando headers com valores divergentes.
// O .htaccess permanece como único ponto de configuração de CORS.

// REMOVIDO
//header("Access-Control-Allow-Origin: *");
//header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
//header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

// Suporte para requisições OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

function handleRequest($db) {
    $requestUri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    $requestMethod = $_SERVER['REQUEST_METHOD'];

     // BUG-010: normaliza barra final (/users/ deve casar com /users)
    if ($requestUri !== '/') {
        $requestUri = rtrim($requestUri, '/');
    }
        
     // Corpo da requisição (BUG-008): JSON validado e form-urlencoded suportados.
    // JSON malformado responde 400 em vez de chegar ao handler como null (que
    // gerava 500). Os ramos antigos de XML/texto foram removidos: chamavam a
    // função inexistente xml_decode() e causavam erro fatal.
    $input = [];
    if ($requestMethod === 'GET' || $requestMethod === 'POST') {
        $input = $_POST + $_GET; // mantém compatibilidade com formulários
    }

    $contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
    $requiresBody = in_array($requestMethod, ['POST', 'PUT'], true);

    
    if (stripos($contentType, 'application/json') !== false) {
        $rawBody = file_get_contents('php://input');
        if ($rawBody === false) {
            $rawBody = '';
        }
        if (trim($rawBody) === '') {
            if ($requiresBody) {
                http_response_code(400);
                echo json_encode(['error' => 'Corpo da requisição obrigatório para ' . $requestMethod . ' com Content-Type application/json'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $decoded = [];
        } else {
            $decoded = json_decode($rawBody, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                http_response_code(400);
                echo json_encode(['error' => 'JSON inválido no corpo da requisição: ' . json_last_error_msg()], JSON_UNESCAPED_UNICODE);
                exit;
            }
            if (!is_array($decoded)) {
                http_response_code(400);
                echo json_encode(['error' => 'O corpo JSON deve ser um objeto ou uma lista'], JSON_UNESCAPED_UNICODE);
                exit;
            }
        }
        $input = $decoded;
    } elseif ($requestMethod === 'PUT' && stripos($contentType, 'application/x-www-form-urlencoded') !== false) {
        // PHP não popula $_POST em PUT — precisa decodificar manualmente
        parse_str(file_get_contents('php://input'), $input);
    }

    $authController = new AuthController($db);
    $userController = new UserController($db);
    $productController = new ProductController($db);
    $accountController = new AccountController($db);
    $accountTransactionController = new AccountTransactionController($db);
    $playerController = new PlayerController($db);
    $teamController = new TeamController($db);
    $roundScoreController = new RoundScoreController($db);
    $leagueController = new LeagueController($db);
    $awardController = new AwardController($db);
    $teamLeagueController = new TeamLeagueController($db);
    $routes = [
        'POST' => [
            '/projeto-qa/api/v1/login' => function() use ($authController, $input) {
                return $authController->login($input);
            },
            '/projeto-qa/api/v1/users' => function() use ($userController, $input) {
                return $userController->createUser($input);
            },
            '/projeto-qa/api/v1/products' => function() use ($productController, $input) {
                return $productController->createProduct($input);
            },
            '/projeto-qa/api/v1/accounts' => function() use ($accountController, $input) {
                return $accountController->createAccount($input);
            },
            '/projeto-qa/api/v1/accountTransactions' => function() use ($accountTransactionController, $input) {
                return $accountTransactionController->createAccountTransaction($input);
            },
            '/projeto-qa/api/v1/players' => function() use ($playerController, $input) {
                return $playerController->createPlayer($input);
            },
            '/projeto-qa/api/v1/teams' => function() use ($teamController, $input) {
                return $teamController->createTeam($input);
            },
            '/projeto-qa/api/v1/roundScores' => function() use ($roundScoreController, $input) {
                return $roundScoreController->createRoundScore($input);
            },
            '/projeto-qa/api/v1/leagues' => function() use ($leagueController, $input) {
                return $leagueController->createLeague($input);
            },
            '/projeto-qa/api/v1/awards' => function() use ($awardController, $input) {
                return $awardController->createAward($input);
            },
            '/projeto-qa/api/v1/teamLeagues' => function() use ($teamLeagueController, $input) {
                return $teamLeagueController->createTeamLeague($input);
            },
        ],
        'GET' => [
            // BUG-010: a rota base agora documenta os endpoints disponíveis
            '/projeto-qa/api/v1' => function () {
                http_response_code(200);
                echo json_encode(['data' => [
                    'nome' => 'projeto-qa API v1',
                    'endpoints' => [
                        'GET /users', 'GET /users/{id}', 'POST /users', 'PUT /users/{id}', 'DELETE /users/{id}',
                        'GET /products', 'GET /products/{id}', 'POST /products', 'PUT /products/{id}', 'DELETE /products/{id}',
                        'GET /accounts', 'GET /accounts/{id}', 'POST /accounts', 'PUT /accounts/{id}', 'DELETE /accounts/{id}',
                        'POST /login',
                    ],
                    'documentacao' => '../../api/docs/index.html',
                ]]);
                exit;
            },
            '/projeto-qa/api/v1/users' => function() use ($userController, $input) {
                return $userController->getUsers();
            },
            '/projeto-qa/api/v1/users/:userId' => function($userId) use ($userController, $input) {
                return $userController->getUserById($userId);
            },
            '/projeto-qa/api/v1/products' => function() use ($productController, $input) {
                return $productController->getProducts();
            },
            '/projeto-qa/api/v1/products/:productId' => function($productId) use ($productController, $input) {
                return $productController->getProductById($productId);
            },
            '/projeto-qa/api/v1/accounts' => function() use ($accountController, $input) {
                return $accountController->getAccounts();
            },
            '/projeto-qa/api/v1/accounts/:accountId' => function($accountId) use ($accountController, $input) {
                return $accountController->getAccountById($accountId);
            },
            '/projeto-qa/api/v1/accountTransactions' => function() use ($accountTransactionController, $input) {
                return $accountTransactionController->getAccountTransactions();
            },
            '/projeto-qa/api/v1/accountTransactions/:accountTransactionId' => function($accountTransactionId) use ($accountTransactionController, $input) {
                return $accountTransactionController->getAccountTransactionById($accountTransactionId);
            },
            '/projeto-qa/api/v1/players' => function() use ($playerController, $input) {
                return $playerController->getPlayers();
            },
            '/projeto-qa/api/v1/players/:playerId' => function($playerId) use ($playerController, $input) {
                return $playerController->getPlayerById($playerId);
            },
            '/projeto-qa/api/v1/teams' => function() use ($teamController, $input) {
                return $teamController->getTeams();
            },
            '/projeto-qa/api/v1/teams/:teamId' => function($teamId) use ($teamController, $input) {
                return $teamController->getTeamById($teamId);
            },
            '/projeto-qa/api/v1/roundScores' => function() use ($roundScoreController, $input) {
                return $roundScoreController->getRoundScores();
            },
            '/projeto-qa/api/v1/roundScores/:roundScoreId' => function($roundScoreId) use ($roundScoreController, $input) {
                return $roundScoreController->getRoundScoreById($roundScoreId);
            },
            '/projeto-qa/api/v1/leagues' => function() use ($leagueController, $input) {
                return $leagueController->getLeagues();
            },
            '/projeto-qa/api/v1/leagues/:leagueId' => function($leagueId) use ($leagueController, $input) {
                return $leagueController->getLeagueById($leagueId);
            },
            '/projeto-qa/api/v1/awards' => function() use ($awardController, $input) {
                return $awardController->getAwards();
            },
            '/projeto-qa/api/v1/awards/:awardId' => function($awardId) use ($awardController, $input) {
                return $awardController->getAwardById($awardId);
            },
            '/projeto-qa/api/v1/teamLeagues' => function() use ($teamLeagueController, $input) {
                return $teamLeagueController->getTeamLeagues();
            },
        ],
        'PUT' => [
            '/projeto-qa/api/v1/users/:userId' => function($userId) use ($userController, $input) {
                return $userController->UpdateUserById($userId,$input);
            },
            '/projeto-qa/api/v1/products/:productId' => function($productId) use ($productController, $input) {
                return $productController->UpdateProductById($productId,$input);
            },
            '/projeto-qa/api/v1/accounts/:accountId' => function($accountId) use ($accountController, $input) {
                return $accountController->UpdateAccountById($accountId,$input);
            },
            '/projeto-qa/api/v1/accountTransactions/:accountTransactionId' => function($accountTransactionId) use ($accountTransactionController, $input) {
                return $accountTransactionController->UpdateAccountTransactionById($accountTransactionId,$input);
            },
            '/projeto-qa/api/v1/players/:playerId' => function($playerId) use ($playerController, $input) {
                return $playerController->UpdatePlayerById($playerId,$input);
            },
            '/projeto-qa/api/v1/teams/:teamId' => function($teamId) use ($teamController, $input) {
                return $teamController->UpdateTeamById($teamId,$input);
            },
            '/projeto-qa/api/v1/roundScores/:roundScoreId' => function($roundScoreId) use ($roundScoreController, $input) {
                return $roundScoreController->updateRoundScoreById($roundScoreId,$input);
            },
            '/projeto-qa/api/v1/leagues/:leagueId' => function($leagueId) use ($leagueController, $input) {
                return $leagueController->updateLeagueById($leagueId,$input);
            },
            '/projeto-qa/api/v1/awards/:awardId' => function($awardId) use ($awardController, $input) {
                return $awardController->updateAwardById($awardId,$input);
            },
        ],
        'DELETE' => [
           '/projeto-qa/api/v1/users/:userId' => function($userId) use ($userController, $input) {
                return $userController->deleteUserById($userId);
            },
            '/projeto-qa/api/v1/products/:productId' => function($productId) use ($productController, $input) {
                return $productController->deleteProductById($productId);
            },
            '/projeto-qa/api/v1/accounts/:accountId' => function($accountId) use ($accountController, $input) {
                return $accountController->deleteAccountById($accountId);
            },
            '/projeto-qa/api/v1/accountTransactions/:accountTransactionId' => function($accountTransactionId) use ($accountTransactionController, $input) {
                return $accountTransactionController->deleteAccountTransactionById($accountTransactionId);
            },
            '/projeto-qa/api/v1/players/:playerId' => function($playerId) use ($playerController, $input) {
                return $playerController->deletePlayerById($playerId);
            },
            '/projeto-qa/api/v1/teams/:teamId' => function($teamId) use ($teamController, $input) {
                return $teamController->deleteTeamById($teamId);
            },
            '/projeto-qa/api/v1/roundScores/:roundScoreId' => function($roundScoreId) use ($roundScoreController, $input) {
                return $roundScoreController->deleteRoundScoreById($roundScoreId);
            },
            '/projeto-qa/api/v1/leagues/:leagueId' => function($leagueId) use ($leagueController, $input) {
                return $leagueController->deleteLeagueById($leagueId);
            },
            '/projeto-qa/api/v1/awards/:awardId' => function($awardId) use ($awardController, $input) {
                return $awardController->deleteAwardById($awardId);
            },
            '/projeto-qa/api/v1/teamLeagues' => function() use ($teamLeagueController, $input) {
                return $teamLeagueController->deleteTeamLeague($input);
            },
        ]
    ];

    // BUG-009: antes, um método não registrado (ex.: PATCH) fazia
    // foreach ($routes[$requestMethod]) sobre null, emitindo PHP Warning com o
    // caminho absoluto do servidor. Agora: 405 com header Allow quando a rota
    // existe para outros métodos; 404 quando o caminho não existe.
    $metodosCompativeis = [];
    foreach (array_keys($routes) as $metodo) {
        foreach ($routes[$metodo] as $route => $handler) {
            $routePattern = preg_replace('/:\w+/', '([^/]+)', $route);
            if (!preg_match("#^$routePattern$#", $requestUri)) {
                continue;
            }
            if ($metodo === $requestMethod) {
                $matches = [];
                preg_match("#^$routePattern$#", $requestUri, $matches);
                array_shift($matches);
                // Os handlers fazem echo/exit por conta própria (ResponseHelper)
                call_user_func_array($handler, $matches);
                exit;
            }
            $metodosCompativeis[] = $metodo;
        }
    }

    if (!empty($metodosCompativeis)) {
        header('Allow: ' . implode(', ', array_unique($metodosCompativeis)));
        http_response_code(405);
        echo json_encode(['error' => 'Método ' . $requestMethod . ' não permitido para esta rota'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(404);
    echo json_encode(['error' => 'Route not found']);
}
?>