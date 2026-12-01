<?php

class Autenticacao {
    private PDO $conexao;

    public function __construct() {
        $this->conexao = Conexao::getConnection();
    }

    public function buscarFuncionario(string $email) {
        $sql = "SELECT id_usuario, nome, senha_hash
                FROM usuario
                WHERE email = ? AND id_perfil = ?";
        $stmt = $this->conexao->prepare($sql);
        $stmt->execute([$email, PERFIL_FUNCIONARIO]);
        return $stmt->fetch();
    }

    public function gerarToken(int $idUsuario): array {
        $token = bin2hex(random_bytes(32));
        $expiraEm = date('Y-m-d H:i:s', time() + 2 * 60 * 60);

        $sql = "INSERT INTO tokens (id_usuario, token, expira_em) VALUES (?, ?, ?)";
        $stmt = $this->conexao->prepare($sql);
        $stmt->execute([$idUsuario, $token, $expiraEm]);

        return ['token' => $token, 'expira_em' => $expiraEm];
    }

    public function buscarTokenValido(string $token) {
        $sql = "SELECT id_usuario, expira_em
                FROM tokens
                WHERE token = ? AND expira_em > ?";
        $stmt = $this->conexao->prepare($sql);
        $stmt->execute([$token, date('Y-m-d H:i:s')]);
        return $stmt->fetch();
    }

    public function excluirToken(string $token): void {
        $sql = "DELETE FROM tokens WHERE token = ?";
        $stmt = $this->conexao->prepare($sql);
        $stmt->execute([$token]);
    }

}
