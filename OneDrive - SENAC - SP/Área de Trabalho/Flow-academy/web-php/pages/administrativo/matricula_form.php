<?php

require_once __DIR__ . '/../../includes/layout.php';

exigirPerfil(['coordenacao', 'admin', 'administrativo'], '../../');

// Tela de matricula: liga um aluno regular a uma turma ativa.
$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // A matricula liga um aluno a uma turma.
    $idAluno = (int) post('id_aluno');
    $idTurma = (int) post('id_turma');

    // Evita que o mesmo aluno seja matriculado duas vezes na mesma turma.
    $duplicada = buscarUm(
        'SELECT COUNT(*) AS total FROM matriculas WHERE id_aluno = :id_aluno AND id_turma = :id_turma',
        [':id_aluno' => $idAluno, ':id_turma' => $idTurma]
    );

    if ($idAluno <= 0 || $idTurma <= 0) {
        $erro = 'Selecione aluno e turma.';
    } elseif ((int) ($duplicada['total'] ?? 0) > 0) {
        $erro = 'Este aluno ja possui matricula nesta turma.';
    } else {
        try {
            // A procedure do banco tambem valida a capacidade maxima da turma.
            $stmt = $pdo->prepare('CALL sp_realizar_matricula(:id_aluno, :id_turma)');
            $stmt->execute([':id_aluno' => $idAluno, ':id_turma' => $idTurma]);
            $resultado = $stmt->fetch();
            $stmt->closeCursor();
            registrarLogSistema('Realizou matricula');
            $sucesso = $resultado['mensagem'] ?? 'Matricula realizada com sucesso.';
        } catch (Throwable $erroBanco) {
            $erro = 'Erro ao matricular: ' . $erroBanco->getMessage();
        }
    }
}

// Lista apenas alunos regulares para o cadastro de matricula.
$alunos = buscarTodos(
    'SELECT a.id_aluno, a.matricula, u.nome
     FROM alunos a
     JOIN usuarios u ON u.id_usuario = a.id_usuario
     WHERE a.status_academico = "regular"
     ORDER BY u.nome'
);

// Mostra a lotacao atual da turma usando COUNT nas matriculas ativas.
$turmas = buscarTodos(
    'SELECT t.id_turma, t.codigo_turma, c.nome AS curso, t.capacidade_maxima,
            COUNT(m.id_matricula) AS matriculados
     FROM turmas t
     JOIN cursos c ON c.id_curso = t.id_curso
     LEFT JOIN matriculas m ON m.id_turma = t.id_turma AND m.status = "ativa"
     WHERE t.status = "ativa"
     GROUP BY t.id_turma
     ORDER BY c.nome, t.codigo_turma'
);

appInicio('Matricula', 'administrativo', 'matricula', '../../');
pageHeading('Matricula', 'Nova Matricula', 'Matricula o aluno em uma turma ativa, respeitando duplicidade e capacidade.');
?>
    <?php if ($erro): ?><?php alerta('danger', 'Nao foi possivel matricular', $erro); ?><?php endif; ?>
    <?php if ($sucesso): ?><?php alerta('success', 'Matricula realizada', $sucesso); ?><?php endif; ?>

    <!-- Formulario com selects de aluno e turma disponiveis. -->
    <section class="panel">
      <div class="panel-header"><h2>Dados da matricula</h2></div>
      <div class="panel-body">
        <form class="form-grid" method="post">
          <label class="field">
            <span>Aluno</span>
            <select class="select" name="id_aluno" required>
              <option value="">Selecione</option>
              <?php foreach ($alunos as $aluno): ?>
                <option value="<?= e($aluno['id_aluno']) ?>"><?= e($aluno['nome'] . ' - ' . $aluno['matricula']) ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="field">
            <span>Turma</span>
            <select class="select" name="id_turma" required>
              <option value="">Selecione</option>
              <?php foreach ($turmas as $turma): ?>
                <option value="<?= e($turma['id_turma']) ?>"><?= e($turma['curso'] . ' - ' . $turma['codigo_turma'] . ' (' . $turma['matriculados'] . '/' . $turma['capacidade_maxima'] . ')') ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <div class="actions span-2" style="justify-content:flex-start"><button class="btn primary" type="submit">Realizar matricula</button></div>
        </form>
      </div>
    </section>
<?php appFim('../../'); ?>
