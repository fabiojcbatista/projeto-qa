<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../dto/UserDTO.php';
require_once __DIR__ . '/../helpers/ResponseHelper.php';

/**
 * Controller do recurso /users.
 *
 * Correções baseadas no relatório de testes da API (02/12/2026):
 * - BUG-001: GET /users responde 200 com {"data":[]} quando a coleção está
 *   vazia e 500 (com log do erro original) quando o SELECT falha.
 * - BUG-002: PUT /users/{id} responde 400 para corpo inválido, 404 para ID
 *   inexistente e 200 com o registro atualizado; o erro real do banco é
 *   registrado em log.
 * - BUG-003: POST /users responde 201 com o ID gerado; validação por campo
 *   responde 400 com mensagem específica.
 * - BUG-004: DELETE responde 204 apenas quando uma linha foi removida e 404
 *   quando o ID não existe (checagem de linhas afetadas).
 * - BUG-007: ID da rota validado como inteiro (abc, -1, 1.5 -> 400).
 */
class UserController extends ResponseHelper {
    private $userModel;

    public function __construct($db) {
        $this->userModel = new User($db);
    }

    private function validarId($userId) {
        if ($userId === null || !ctype_digit((string)$userId)) {
            $this->responseFail('ID do usuário inválido: deve ser um número inteiro', 400);
        }
        return (int)$userId;
    }

    public function getUsers() {
        $users = $this->userModel->getUsers();
        if (isset($users['error'])) {
            // BUG-001: loga o erro original do banco (antes era silencioso)
            error_log('[/users] Falha no SELECT: ' . $users['error']);
            return $this->responseFail('Erro ao buscar usuários', 500);
        }

        $userDTOs = array_map(function($userData) {
            return (new UserDTO($userData))->toArray();
        }, $users);
        // Coleção vazia -> 200 com {"data":[]} (antes: corpo vazio)
        return $this->response($userDTOs, 200);
    }

    public function getUserById($userId) {
        $userId = $this->validarId($userId);
        $users = $this->userModel->getUserById($userId);
        if (isset($users['error'])) {
            error_log('[/users] Falha no SELECT por ID: ' . $users['error']);
            return $this->responseFail('Erro ao buscar o usuário', 500);
        }
        if (empty($users)) {
            return $this->responseFail('Nenhum registro encontrado', 404);
        }
        $userDTOs = array_map(function($userData) {
            return (new UserDTO($userData))->toArray();
        }, $users);
        return $this->response($userDTOs, 200);
    }

    public function createUser($data) {
        if (!is_array($data)) {
            return $this->responseFail('Corpo da requisição inválido', 400);
        }
        $user = $this->userModel->createUser($data);
        if (isset($user['validation'])) {
            // BUG-008: erro do cliente é 400 com detalhe por campo (antes: 500)
            return $this->responseFail($user['validation'], 400);
        }
        if (isset($user['error'])) {
            error_log('[/users] Falha no INSERT: ' . $user['error']);
            return $this->responseFail('Erro ao criar o usuário', 500);
        }
        // 201 com o registro criado, incluindo o ID gerado pelo banco
        return $this->response((new UserDTO($user))->toArray(), 201);
    }

    public function updateUserById($userId, $data) {
        $userId = $this->validarId($userId);
        if (!is_array($data)) {
            return $this->responseFail('Corpo da requisição inválido', 400);
        }
        $user = $this->userModel->updateUserById($data, $userId);
        if (isset($user['validation'])) {
            return $this->responseFail($user['validation'], 400);
        }
        if (isset($user['not_found'])) {
            return $this->responseFail('Usuário não encontrado', 404);
        }
        if (isset($user['error'])) {
            error_log('[/users] Falha no UPDATE: ' . $user['error']);
            return $this->responseFail('Erro ao atualizar o usuário', 500);
        }
        return $this->response((new UserDTO($user))->toArray(), 200);
    }

    public function deleteUserById($userId) {
        $userId = $this->validarId($userId);
        $result = $this->userModel->deleteUserById($userId);
        if (isset($result['error'])) {
            error_log('[/users] Falha no DELETE: ' . $result['error']);
            return $this->responseFail('Erro ao deletar o usuário', 500);
        }
        // BUG-004: 204 apenas quando uma linha foi removida de fato
        if (empty($result['affected'])) {
            return $this->responseFail('Usuário não encontrado', 404);
        }
        http_response_code(204);
        exit; // 204 não carrega corpo (RFC 9110, seção 15.3.5)
    }
}
