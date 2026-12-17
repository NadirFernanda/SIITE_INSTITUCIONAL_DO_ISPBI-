# Integração da primeira matrícula com o Múltiplo

Após a confirmação do pagamento pela secretaria e a aprovação do DAAC, a aplicação envia um pedido HTTP ao endpoint configurado em `MULTIPLO_MATRICULA_URL`, usando `MULTIPLO_API_TOKEN` como Bearer token.

O pedido contém `referencia_externa` (`primeira-matricula-{id}`), `candidatura_id`, `estudante` com os dados pessoais e contactos, e `matricula` com curso, período, ano lectivo, nota final, confirmação do pagamento e código/data de aprovação do DAAC. O cabeçalho `Idempotency-Key` contém a mesma referência externa. O Múltiplo deve devolver **HTTP 200 ou 201** com JSON contendo `student_id` estável. A aplicação só marca a matrícula como sincronizada após essa resposta.

Se a configuração faltar, o estado fica `aguarda_configuracao`. Em caso de erro, o estado fica `falhou`; a tarefa pode ser repetida pelo DAAC e usa a mesma chave de idempotência. A instituição deve configurar um trabalhador de filas para o envio automático assíncrono.

Este contrato é o esperado por esta implementação. É necessário confirmar com a equipa do Múltiplo o endpoint, a autenticação, os nomes dos campos, a resposta e o tratamento de pedidos repetidos antes de activar a ligação real.
