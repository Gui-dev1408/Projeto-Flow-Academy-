<?php
// Service de notas: concentra regras de lancamento e calculo usadas por outras partes do sistema.
class NotaService
{
    public function lancarNota($matricula, $disciplina, $valores)
    {
        // Monta um objeto Nota com ids da matricula e da UC recebidas.
        $nota = new Nota([
            'id_matricula' => $matricula->getIdMatricula(),
            'id_disciplina' => $disciplina->getIdDisciplina(),
            'prova_1' => $valores['prova_1'],
            'prova_2' => $valores['prova_2'],
            'trabalho' => $valores['trabalho'],
            'comportamental' => $valores['comportamental'],
        ]);

        $nota->lancar();
        // Retorna o objeto para quem chamou poder continuar usando os dados.
        return $nota;
    }

    public function editarNota($nota, $valores)
    {
        // Atualiza o objeto com novos valores e reutiliza o metodo editar da classe Nota.
        preencherObjeto($nota, $valores);
        $nota->editar();
    }

    public function calcularMedia($prova_1, $prova_2, $trabalho, $comportamental)
    {
        // Mesma formula usada no banco: 30% + 30% + 30% + 10%.
        return ($prova_1 * 0.30) + ($prova_2 * 0.30) + ($trabalho * 0.30) + ($comportamental * 0.10);
    }

    public function verificarAprovacaoGeral($matricula)
    {
        global $pdo;

        // Chama a function SQL que verifica se o aluno foi aprovado em todas as UCs.
        $stmt = $pdo->prepare('SELECT fn_verificar_aprovacao_geral(:id_matricula) AS resultado');
        $stmt->execute([':id_matricula' => $matricula->getIdMatricula()]);
        $dados = $stmt->fetch();

        return $dados['resultado'];
    }
}
