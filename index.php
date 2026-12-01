<?php

const PERFIL_FUNCIONARIO = 1;
const PERFIL_TUTOR = 2;

date_default_timezone_set('America/Sao_Paulo');

require 'funcoes.php';
require 'Conexao.php';
require 'Tutor.php';
require 'Pet.php';
require 'Autenticacao.php';

$metodo = $_SERVER['REQUEST_METHOD'];
$caminho = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

$base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
if ($base !== '' && str_starts_with($caminho, $base)) {
    $caminho = substr($caminho, strlen($base)) ?: '/';
}

$tutor = new Tutor();
$pet = new Pet();
$autenticacao = new Autenticacao();

if ($metodo === 'GET' && $caminho === '/') {
    responder([
        'mensagem' => 'Bem-vindos à API PetCare!',
        'rotas' => ['/login', '/logout', '/tutores', '/tutores/{id}', '/tutores/{id}/pets', '/pets', '/pets/{id}'],
    ]);
}

if ($metodo === 'POST' && $caminho === '/login') {
    $dados = lerJson();
    $erros = validarLogin($dados);
    if ($erros) {
        responder(['detail' => $erros], 422);
    }

    $usuario = $autenticacao->buscarFuncionario(trim($dados['email']));

    if (!$usuario || !password_verify($dados['senha'], $usuario['senha_hash'])) {
        responder(['detail' => 'E-mail ou senha inválidos'], 401);
    }

    $novoToken = $autenticacao->gerarToken($usuario['id_usuario']);
    responder([
        'token' => $novoToken['token'],
        'tipo' => 'Bearer',
        'expira_em' => $novoToken['expira_em'],
    ]);
}

if ($metodo === 'POST' && $caminho === '/logout') {
    $token = exigirToken();
    $autenticacao->excluirToken($token);
    http_response_code(204);
    exit;
}

if ($metodo === 'GET' && $caminho === '/tutores') {
    $tutores = $tutor->listar();
    responder([
        'total' => count($tutores),
        'tutores' => $tutores,
    ]);
}

if ($metodo === 'GET' && preg_match('#^/tutores/(\d+)$#', $caminho, $partes)) {
    $encontrado = $tutor->buscarPorId((int) $partes[1]);
    if (!$encontrado) {
        responder(['detail' => 'Tutor não encontrado'], 404);
    }
    responder($encontrado);
}

if ($metodo === 'GET' && preg_match('#^/tutores/(\d+)/pets$#', $caminho, $partes)) {
    $id = (int) $partes[1];
    $encontrado = $tutor->buscarPorId($id);
    if (!$encontrado) {
        responder(['detail' => 'Tutor não encontrado'], 404);
    }
    $pets = $tutor->listarPets($id);
    responder([
        'tutor' => $encontrado,
        'total' => count($pets),
        'pets' => $pets,
    ]);
}

if ($metodo === 'POST' && $caminho === '/tutores') {
    exigirToken();
    $dados = lerJson();
    $erros = validarTutor($dados);
    if ($erros) {
        responder(['detail' => $erros], 422);
    }

    $novo = montarTutor($dados);
    try {
        $id = $tutor->gravar($novo);
    } catch (PDOException $e) {
        if ($e->errorInfo[1] == 1062) {
            responder(['detail' => 'Já existe um cadastro com este e-mail'], 409);
        }
        throw $e;
    }

    responder(['id' => $id] + $novo, 201);
}

if ($metodo === 'PUT' && preg_match('#^/tutores/(\d+)$#', $caminho, $partes)) {
    exigirToken();
    $id = (int) $partes[1];
    if (!$tutor->buscarPorId($id)) {
        responder(['detail' => 'Tutor não encontrado'], 404);
    }

    $dados = lerJson();
    $erros = validarTutor($dados);
    if ($erros) {
        responder(['detail' => $erros], 422);
    }

    try {
        $tutor->atualizar($id, montarTutor($dados));
    } catch (PDOException $e) {
        if ($e->errorInfo[1] == 1062) {
            responder(['detail' => 'Já existe um cadastro com este e-mail'], 409);
        }
        throw $e;
    }

    responder($tutor->buscarPorId($id));
}

if ($metodo === 'DELETE' && preg_match('#^/tutores/(\d+)$#', $caminho, $partes)) {
    exigirToken();
    $id = (int) $partes[1];
    if (!$tutor->buscarPorId($id)) {
        responder(['detail' => 'Tutor não encontrado'], 404);
    }
    if ($tutor->contarPets($id) > 0) {
        responder(['detail' => 'Tutor possui pets cadastrados. Exclua ou transfira os pets antes.'], 409);
    }

    $tutor->excluir($id);
    http_response_code(204);
    exit;
}

if ($metodo === 'GET' && $caminho === '/pets') {
    $especie = $_GET['especie'] ?? '';
    if (!is_string($especie) || trim($especie) === '') {
        $especie = null;
    }
    $pets = $pet->listar($especie);
    responder([
        'total' => count($pets),
        'pets' => $pets,
    ]);
}

if ($metodo === 'GET' && preg_match('#^/pets/(\d+)$#', $caminho, $partes)) {
    $encontrado = $pet->buscarPorId((int) $partes[1]);
    if (!$encontrado) {
        responder(['detail' => 'Pet não encontrado'], 404);
    }
    responder($encontrado);
}

if ($metodo === 'POST' && $caminho === '/pets') {
    exigirToken();
    $dados = lerJson();
    $erros = validarPet($dados, $tutor);
    if ($erros) {
        responder(['detail' => $erros], 422);
    }

    try {
        $id = $pet->gravar(montarPet($dados));
    } catch (PDOException $e) {
        if ($e->errorInfo[1] == 1452) {
            responder(['detail' => ['tutor_id não corresponde a nenhum tutor cadastrado']], 422);
        }
        throw $e;
    }

    responder($pet->buscarPorId($id), 201);
}

if ($metodo === 'PUT' && preg_match('#^/pets/(\d+)$#', $caminho, $partes)) {
    exigirToken();
    $id = (int) $partes[1];
    if (!$pet->buscarPorId($id)) {
        responder(['detail' => 'Pet não encontrado'], 404);
    }

    $dados = lerJson();
    $erros = validarPet($dados, $tutor);
    if ($erros) {
        responder(['detail' => $erros], 422);
    }

    try {
        $pet->atualizar($id, montarPet($dados));
    } catch (PDOException $e) {
        if ($e->errorInfo[1] == 1452) {
            responder(['detail' => ['tutor_id não corresponde a nenhum tutor cadastrado']], 422);
        }
        throw $e;
    }

    responder($pet->buscarPorId($id));
}

if ($metodo === 'DELETE' && preg_match('#^/pets/(\d+)$#', $caminho, $partes)) {
    exigirToken();
    $id = (int) $partes[1];
    if (!$pet->buscarPorId($id)) {
        responder(['detail' => 'Pet não encontrado'], 404);
    }

    $pet->excluir($id);
    http_response_code(204);
    exit;
}

responder(['detail' => 'Rota não encontrada'], 404);
