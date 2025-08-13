<?php
require_once __DIR__ . '/../model/estoque.php';
require_once __DIR__ . '/../config/configuration.php';

header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

$method = $_SERVER['REQUEST_METHOD'];

function checkAuth() {
    $token = null;

    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $token = trim($_SERVER['HTTP_AUTHORIZATION']);
    } elseif (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        foreach ($headers as $key => $value) {
            if (strtolower($key) === 'authorization') {
                $token = trim($value);
                break;
            }
        }
    }

    if (!$token || $token !== API_TOKEN) {
        http_response_code(401);
        echo json_encode(["error" => "Token inválido ou não fornecido"]);
        exit;
    }
}

switch ($method) {
    case "GET":
        if (isset($_GET['id'])) {
            echo json_encode(buscarLivroPorId($_GET['id']));
        } else {
            $search = $_GET['search'] ?? null;
            $page = $_GET['page'] ?? 1;
            $limit = $_GET['limit'] ?? 5;
            echo json_encode(listarLivros($search, $page, $limit));
        }
        break;

    case "POST":
        checkAuth();
        $data = json_decode(file_get_contents("php://input"), true);
        if (adicionarLivro($data['titulo'], $data['autor'], $data['ano'], $data['quantidade'])) {
            echo json_encode(["message" => "Livro adicionado com sucesso"]);
        } else {
            echo json_encode(["error" => "Falha ao adicionar livro"]);
        }
        break;

    case "PUT":
        checkAuth();
        if (!isset($_GET['id'])) { echo json_encode(["error" => "ID não informado"]); exit; }
        $data = json_decode(file_get_contents("php://input"), true);
        if (atualizarLivro($_GET['id'], $data['titulo'], $data['autor'], $data['ano'], $data['quantidade'])) {
            echo json_encode(["message" => "Livro atualizado com sucesso"]);
        } else {
            echo json_encode(["error" => "Falha ao atualizar livro"]);
        }
        break;

    case "DELETE":
        checkAuth();
        if (!isset($_GET['id'])) { echo json_encode(["error" => "ID não informado"]); exit; }
        if (excluirLivro($_GET['id'])) {
            echo json_encode(["message" => "Livro removido com sucesso"]);
        } else {
            echo json_encode(["error" => "Falha ao remover livro"]);
        }
        break;

    default:
        echo json_encode(["error" => "Método não suportado"]);
}
