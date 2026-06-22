<?php

require_once __DIR__ . '/../../includes/layout.php';

exigirPerfil(['coordenacao', 'admin'], '../../');

// Formulario usado para cadastrar novo curso ou editar curso existente.
$erro = '';
$sucesso = '';
$idCurso = (int) getValor('id', 0);
$modoEdicao = $idCurso > 0;
$curso = null;
$unidadesCadastradas = [];

// Se veio id pela URL, a mesma tela funciona como edicao.
if ($modoEdicao) {
    $curso = buscarUm('SELECT * FROM cursos WHERE id_curso = :id_curso', [
        ':id_curso' => $idCurso,
    ]);

    if (!$curso) {
        flash('danger', 'Curso nao encontrado.');
        redirecionar('cursos.php');
    }

    $unidadesCadastradas = buscarTodos(
        // Mostra UCs que ja pertencem ao curso em modo edicao.
        'SELECT * FROM disciplinas WHERE id_curso = :id_curso ORDER BY nome',
        [':id_curso' => $idCurso]
    );
}

$valores = [
    // Mantem os valores no formulario apos validacao ou carregamento do banco.
    'nome' => $curso['nome'] ?? '',
    'descricao' => $curso['descricao'] ?? '',
    'carga_horaria' => $curso['carga_horaria'] ?? '',
    'status' => $curso['status'] ?? 'ativo',
    'unidades' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Dados digitados pelo usuario no formulario.
    $nome = post('nome');
    $descricao = post('descricao');
    $cargaHoraria = (int) post('carga_horaria');
    $status = post('status', 'ativo');
    $unidades = trim((string) ($_POST['unidades'] ?? ''));

    $valores = [
        'nome' => $nome,
        'descricao' => $descricao,
        'carga_horaria' => $cargaHoraria,
        'status' => $status,
        'unidades' => $unidades,
    ];

    if ($nome === '') {
        $erro = 'Informe o nome do curso.';
    } elseif ($cargaHoraria <= 0) {
        $erro = 'A carga horaria deve ser maior que zero.';
    } elseif (!in_array($status, ['ativo', 'inativo'], true)) {
        $erro = 'Status invalido.';
    } else {
        // Transacao garante que curso e UCs sejam salvos juntos.
        // Se der erro no meio, o rollback desfaz tudo.
        $pdo->beginTransaction();
        try {
            if ($modoEdicao) {
                executar(
                    'UPDATE cursos
                     SET nome = :nome, descricao = :descricao, carga_horaria = :carga_horaria, status = :status
                     WHERE id_curso = :id_curso',
                    [
                        ':nome' => $nome,
                        ':descricao' => $descricao,
                        ':carga_horaria' => $cargaHoraria,
                        ':status' => $status,
                        ':id_curso' => $idCurso,
                    ]
                );
            } else {
                executar(
                    'INSERT INTO cursos (nome, descricao, carga_horaria, status)
                     VALUES (:nome, :descricao, :carga_horaria, :status)',
                    [
                        ':nome' => $nome,
                        ':descricao' => $descricao,
                        ':carga_horaria' => $cargaHoraria,
                        ':status' => $status,
                    ]
                );

                $idCurso = $pdo->lastInsertId();
            }

            $linhas = preg_split('/\r\n|\r|\n/', $unidades);

            // Cada linha segue o formato "Nome da UC|Carga horaria".
            foreach ($linhas as $linha) {
                $linha = trim($linha);
                if ($linha === '') {
                    continue;
                }

                [$nomeUc, $cargaUc] = array_pad(array_map('trim', explode('|', $linha, 2)), 2, 60);
                $cargaUc = (int) $cargaUc;

                if ($nomeUc !== '' && $cargaUc > 0) {
                    // Cada linha valida vira um INSERT na tabela disciplinas.
                    executar(
                        'INSERT INTO disciplinas (id_curso, nome, carga_horaria)
                         VALUES (:id_curso, :nome, :carga_horaria)',
                        [
                            ':id_curso' => $idCurso,
                            ':nome' => $nomeUc,
                            ':carga_horaria' => $cargaUc,
                        ]
                    );
                }
            }

            $pdo->commit();
            registrarLogSistema($modoEdicao ? 'Editou curso' : 'Cadastrou curso');
            $sucesso = $modoEdicao ? 'Curso atualizado com sucesso.' : 'Curso cadastrado com sucesso.';
            $valores['unidades'] = '';

            if ($modoEdicao) {
                $curso = buscarUm('SELECT * FROM cursos WHERE id_curso = :id_curso', [
                    ':id_curso' => $idCurso,
                ]);
                $unidadesCadastradas = buscarTodos(
                    'SELECT * FROM disciplinas WHERE id_curso = :id_curso ORDER BY nome',
                    [':id_curso' => $idCurso]
                );
                $valores['nome'] = $curso['nome'];
                $valores['descricao'] = $curso['descricao'];
                $valores['carga_horaria'] = $curso['carga_horaria'];
                $valores['status'] = $curso['status'];
            }
        } catch (Throwable $erroBanco) {
            // Em caso de erro, nada fica salvo pela metade.
            $pdo->rollBack();
            $erro = 'Erro ao salvar curso: ' . $erroBanco->getMessage();
        }
    }
}

$tituloPagina = $modoEdicao ? 'Editar Curso' : 'Novo Curso';
$textoPagina = $modoEdicao ? 'Atualize os dados principais do curso selecionado.' : 'Cadastre o curso e, se quiser, as unidades curriculares.';

appInicio($tituloPagina, 'coordenacao', 'curso_form', '../../');
pageHeading('Cadastro', $tituloPagina, $textoPagina);
?>
    <?php if ($erro): ?><?php alerta('danger', 'Nao foi possivel salvar', $erro); ?><?php endif; ?>
    <?php if ($sucesso): ?><?php alerta('success', 'Curso salvo', $sucesso); ?><?php endif; ?>

    <!-- Formulario principal do curso e das UCs digitadas em texto. -->
    <section class="panel">
      <div class="panel-header"><h2>Dados do curso</h2></div>
      <div class="panel-body">
        <form class="form-grid" method="post">
          <label class="field span-2"><span>Nome</span><input class="control" name="nome" value="<?= e($valores['nome']) ?>" required></label>
          <label class="field"><span>Carga horaria</span><input class="control" name="carga_horaria" type="number" min="1" value="<?= e($valores['carga_horaria']) ?>" required></label>
          <label class="field">
            <span>Status</span>
            <select class="select" name="status">
              <option value="ativo" <?= $valores['status'] === 'ativo' ? 'selected' : '' ?>>Ativo</option>
              <option value="inativo" <?= $valores['status'] === 'inativo' ? 'selected' : '' ?>>Inativo</option>
            </select>
          </label>
          <label class="field span-2"><span>Descricao</span><textarea class="textarea" name="descricao"><?= e($valores['descricao']) ?></textarea></label>
          <label class="field span-2">
            <span><?= $modoEdicao ? 'Adicionar novas unidades curriculares' : 'Unidades curriculares' ?></span>
            <textarea class="textarea" name="unidades" placeholder="Exemplo: Logica de programacao|60&#10;Banco de dados|80"><?= e($valores['unidades']) ?></textarea>
          </label>
          <div class="actions span-2" style="justify-content:flex-start">
            <button class="btn primary" type="submit"><?= $modoEdicao ? 'Atualizar curso' : 'Salvar curso' ?></button>
            <a class="btn ghost" href="cursos.php">Voltar</a>
          </div>
        </form>
      </div>
    </section>

    <?php if ($modoEdicao): ?>
      <!-- Lista de UCs ja salvas para facilitar conferencia durante a edicao. -->
      <section class="panel">
        <div class="panel-header"><h2>Unidades curriculares cadastradas</h2></div>
        <div class="panel-body">
          <div class="table-wrap">
            <table>
              <thead><tr><th>UC</th><th>Carga horaria</th></tr></thead>
              <tbody>
                <?php foreach ($unidadesCadastradas as $unidade): ?>
                  <tr><td><strong><?= e($unidade['nome']) ?></strong></td><td><?= e($unidade['carga_horaria']) ?>h</td></tr>
                <?php endforeach; ?>
                <?php if (!$unidadesCadastradas): ?>
                  <tr><td colspan="2">Nenhuma UC cadastrada.</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </section>
    <?php endif; ?>
<?php appFim('../../'); ?>
