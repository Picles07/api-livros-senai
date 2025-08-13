<?php
require_once 'connection.php';

function listarLivros($search = null, $page = 1, $limit = 5) {
    $conn = getConnection();
    $offset = ($page - 1) * $limit;

    if ($search) {
        $stmt = $conn->prepare("SELECT * FROM livros WHERE titulo LIKE ? OR autor LIKE ? LIMIT ?, ?");
        $searchTerm = "%$search%";
        $stmt->bind_param("ssii", $searchTerm, $searchTerm, $offset, $limit);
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
    return $livros;
}

function buscarLivroPorId($id) {
    $conn = getConnection();
    $stmt = $conn->prepare("SELECT * FROM livros WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    return $stmt->get_result()->fetch_assoc();
}

function adicionarLivro($titulo, $autor, $ano, $quantidade) {
    $conn = getConnection();
    $stmt = $conn->prepare("INSERT INTO livros (titulo, autor, ano, quantidade) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssii", $titulo, $autor, $ano, $quantidade);
    return $stmt->execute();
}

function atualizarLivro($id, $titulo, $autor, $ano, $quantidade) {
    $conn = getConnection();
    $stmt = $conn->prepare("UPDATE livros SET titulo = ?, autor = ?, ano = ?, quantidade = ? WHERE id = ?");
    $stmt->bind_param("ssiii", $titulo, $autor, $ano, $quantidade, $id);
    return $stmt->execute();
}

function excluirLivro($id) {
    $conn = getConnection();
    $stmt = $conn->prepare("DELETE FROM livros WHERE id = ?");
    $stmt->bind_param("i", $id);
    return $stmt->execute();
}
