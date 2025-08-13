<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require "db.php";

$method = $_SERVER['REQUEST_METHOD'];

function getRequestData() {
    return json_decode(file_get_contents("php://input"), true);
}

function checkAuth($conn) {
    $token = null;

    // Primeiro tenta pegar diretamente do $_SERVER
    if (isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $token = trim($_SERVER['HTTP_AUTHORIZATION']);
    }
    // Caso não venha, tenta via apache_request_headers()
    elseif (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
        // Corrige diferença de capitalização
        foreach ($headers as $key => $value) {
            if (strtolower($key) === 'authorization') {
                $token = trim($value);
                break;
            }
        }
    }

    // Se mesmo assim não encontrar, retorna erro
    if (!$token) {
        http_response_code(401);
        echo json_encode(["error" => "Token não fornecido"]);
        exit;
    }

    // Valida token no banco
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        http_response_code(403);
        echo json_encode(["error" => "Token inválido"]);
        exit;
    }
}

// CRUD
switch ($method) {
    case "GET":
        // Busca
        $search = isset($_GET['search']) ? "%{$_GET['search']}%" : null;

        // Paginação
        $page = isset($_GET['page']) ? intval($_GET['page']) : 1;
        $limit = isset($_GET['limit']) ? intval($_GET['limit']) : 5;
        $offset = ($page - 1) * $limit;

        if (isset($_GET['id'])) {
            $stmt = $conn->prepare("SELECT * FROM livros WHERE id = ?");
            $stmt->bind_param("i", $_GET['id']);
            $stmt->execute();
            $result = $stmt->get_result();
            echo json_encode($result->fetch_assoc());
        } else {
            if ($search) {
                $stmt = $conn->prepare("SELECT * FROM livros WHERE titulo LIKE ? OR autor LIKE ? LIMIT ?, ?");
                $stmt->bind_param("ssii", $search, $search, $offset, $limit);
            } else {
                $stmt = $conn->prepare("SELECT * FROM livros LIMIT ?, ?");
                $stmt->bind_param("ii", $offset, $limit);
            }
            $stmt->execute();
            $result = $stmt->get_result();
            $livros = [];
            while ($row = $result->fetch_assoc()) {
                $livros[] = $row;
            }
            echo json_encode($livros);
        }
        break;

    case "POST":
        checkAuth($conn);
        $data = getRequestData();
        $stmt = $conn->prepare("INSERT INTO livros (titulo, autor, ano, quantidade) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssii", $data['titulo'], $data['autor'], $data['ano'], $data['quantidade']);
        if ($stmt->execute()) {
            echo json_encode(["message" => "Livro adicionado"]);
        } else {
            echo json_encode(["error" => $stmt->error]);
        }
        break;

    case "PUT":
        checkAuth($conn);
        if (!isset($_GET['id'])) {
            echo json_encode(["error" => "ID não informado"]);
            exit;
        }
        $data = getRequestData();
        $stmt = $conn->prepare("UPDATE livros SET titulo=?, autor=?, ano=?, quantidade=? WHERE id=?");
        $stmt->bind_param("ssiii", $data['titulo'], $data['autor'], $data['ano'], $data['quantidade'], $_GET['id']);
        if ($stmt->execute()) {
            echo json_encode(["message" => "Livro atualizado"]);
        } else {
            echo json_encode(["error" => $stmt->error]);
        }
        break;

    case "DELETE":
        checkAuth($conn);
        if (!isset($_GET['id'])) {
            echo json_encode(["error" => "ID não informado"]);
            exit;
        }
        $stmt = $conn->prepare("DELETE FROM livros WHERE id = ?");
        $stmt->bind_param("i", $_GET['id']);
        if ($stmt->execute()) {
            echo json_encode(["message" => "Livro removido"]);
        } else {
            echo json_encode(["error" => $stmt->error]);
        }
        break;

    default:
        echo json_encode(["error" => "Método não suportado"]);
}
?>
<?php