<?php
require_once __DIR__ . '/BaseModel.php';

/**
 * Model da tabela usuario.
 *
 * Correções baseadas no relatório de testes da API (02/12/2026):
 * - BUG-003: o INSERT não exige mais a chave primária (IDUSUARIO é gerada pelo
 *   AUTO_INCREMENT do banco) e aceita os nomes de campo do contrato publicado
 *   no Swagger (nome/email/senha/nivel), além dos nomes das colunas.
 * - BUG-002: o UPDATE aceita os mesmos nomes de campo e valida o corpo.
 * - BUG-005: o UPDATE checa a existência do registro antes de executar.
 */
class User extends BaseModel {
    protected $table = 'usuario';

    /**
     * Alias aceitos no corpo da requisição -> coluna real da tabela usuario.
     * O contrato documentado no Swagger (nome, email, senha, nivel) é a forma
     * canônica; os nomes das colunas continuam aceitos para não quebrar os
     * artefatos de teste existentes (testarEndpoint.http).
     */
    private static $fieldAliases = [
        'NOMEUSUARIO'  => ['nome', 'name', 'nmUsuario', 'NOMEUSUARIO'],
        'LOGINUSUARIO' => ['email', 'login', 'dsEmail', 'LOGINUSUARIO'],
        'SENHAUSUARIO' => ['senha', 'password', 'dsSenha', 'SENHAUSUARIO'],
        'NIVELUSUARIO' => ['nivel', 'NIVELUSUARIO'],
    ];

    public function getUsers() {
        return $this->read($this->table);
    }

    public function getUserByEmail($email) {
        $conditions = ['loginusuario' => $email];
        return $this->read($this->table, $conditions);
    }

    public function getUserById($id) {
        $conditions = ['idusuario' => $id];
        return $this->read($this->table, $conditions);
    }

    public function deleteUserById($id) {
        $conditions = ['idusuario' => $id];
        return $this->delete($this->table, $conditions); // retorno inclui 'affected'
    }

    /**
     * Mapeia os nomes de campo da requisição para as colunas da tabela.
     */
    private function mapearCampos($data) {
        $campos = [];
        foreach (self::$fieldAliases as $coluna => $aliases) {
            foreach ($aliases as $alias) {
                if (isset($data[$alias]) && $data[$alias] !== '') {
                    $campos[$coluna] = $data[$alias];
                    break;
                }
            }
        }
        return $campos;
    }

    public function createUser($data) {
        $campos = $this->mapearCampos($data);

        // BUG-008: validação por campo, com mensagem específica — o antigo
        // código exigia as cinco colunas (inclusive IDUSUARIO, a chave
        // primária!) e devolvia tudo como erro genérico.
        $erros = [];
        if (empty($campos['NOMEUSUARIO'])) {
            $erros[] = 'nome é obrigatório';
        } elseif (mb_strlen($campos['NOMEUSUARIO'], 'UTF-8') > 50) {
            $erros[] = 'nome deve ter no máximo 50 caracteres';
        }
        if (empty($campos['LOGINUSUARIO'])) {
            $erros[] = 'email é obrigatório';
        } elseif (!filter_var($campos['LOGINUSUARIO'], FILTER_VALIDATE_EMAIL)) {
            $erros[] = 'email em formato inválido';
        } elseif (mb_strlen($campos['LOGINUSUARIO'], 'UTF-8') > 50) {
            $erros[] = 'email deve ter no máximo 50 caracteres';
        }
        if (empty($campos['SENHAUSUARIO'])) {
            $erros[] = 'senha é obrigatória';
        } elseif (mb_strlen($campos['SENHAUSUARIO'], 'UTF-8') > 8) {
            // limite do VARCHAR(8) do esquema atual
            $erros[] = 'senha deve ter no máximo 8 caracteres (limite do esquema)';
        }
        $nivel = 1; // nível padrão quando não informado
        if (isset($campos['NIVELUSUARIO'])) {
            if (!is_numeric($campos['NIVELUSUARIO'])) {
                $erros[] = 'nivel deve ser numérico';
            } else {
                $nivel = (int)$campos['NIVELUSUARIO'];
            }
        }
        if (!empty($erros)) {
            return ['validation' => implode('; ', $erros)];
        }

        // BUG-003: INSERT sem a chave primária — o ID é gerado pelo
        // AUTO_INCREMENT do banco (ver db/migracao_usuario_autoincrement.sql)
        $fields = [
            'NOMEUSUARIO' => $campos['NOMEUSUARIO'],
            'LOGINUSUARIO' => $campos['LOGINUSUARIO'],
            'SENHAUSUARIO' => $campos['SENHAUSUARIO'],
            'NIVELUSUARIO' => $nivel,
        ];
       $result = $this->create($this->table, $fields);
if (isset($result['error'])) {
    return $result;
}

// 1) Captura o ID ANTES de rodar qualquer outra query
 $newId = (int) $this->conn->insert_id;
if ($newId <= 0) {
    return ['error' => 'Usuário criado, mas não foi possível obter o ID gerado'];
}

// 2) Só agora relê o registro persistido
 $novo = $this->getUserById($newId);
if (isset($novo['error'])) {
    return $novo;
}
if (empty($novo)) {
    return ['error' => 'Usuário criado (ID ' . $newId . '), mas não foi possível reler o registro'];
}
return $novo[0];
    }

    public function updateUserById($data, $id) {
        $campos = $this->mapearCampos($data);

        // BUG-008: validação dos valores informados
        $erros = [];
        if (isset($campos['NOMEUSUARIO']) && mb_strlen($campos['NOMEUSUARIO'], 'UTF-8') > 50) {
            $erros[] = 'nome deve ter no máximo 50 caracteres';
        }
        if (isset($campos['LOGINUSUARIO'])) {
            if (!filter_var($campos['LOGINUSUARIO'], FILTER_VALIDATE_EMAIL)) {
                $erros[] = 'email em formato inválido';
            } elseif (mb_strlen($campos['LOGINUSUARIO'], 'UTF-8') > 50) {
                $erros[] = 'email deve ter no máximo 50 caracteres';
            }
        }
        if (isset($campos['SENHAUSUARIO']) && mb_strlen($campos['SENHAUSUARIO'], 'UTF-8') > 8) {
            $erros[] = 'senha deve ter no máximo 8 caracteres (limite do esquema)';
        }
        if (isset($campos['NIVELUSUARIO']) && !is_numeric($campos['NIVELUSUARIO'])) {
            $erros[] = 'nivel deve ser numérico';
        }
        if (!empty($erros)) {
            return ['validation' => implode('; ', $erros)];
        }

        $fields = $campos;
        if (isset($fields['NIVELUSUARIO'])) {
            $fields['NIVELUSUARIO'] = (int)$fields['NIVELUSUARIO'];
        }
        if (empty($fields)) {
            // BUG-002: antes, payload sem os nomes de coluna exatos caía em
            // 'No fields to update' -> 500 genérico
            return ['validation' => 'Nenhum campo válido para atualizar. Campos aceitos: nome, email, senha, nivel'];
        }

        // BUG-005: checa existência antes de atualizar (404, não {"data":[]})
        $existente = $this->getUserById($id);
        if (isset($existente['error'])) {
            return $existente;
        }
        if (empty($existente)) {
            return ['not_found' => true];
        }

        $result = $this->update($this->table, $fields, ['idusuario' => $id]);
        if (isset($result['error'])) {
            return $result;
        }

        // Retorna o registro atualizado (não uma lista vazia)
        $atualizado = $this->getUserById($id);
        if (isset($atualizado['error'])) {
            return $atualizado;
        }
        return $atualizado[0];
    }
}
