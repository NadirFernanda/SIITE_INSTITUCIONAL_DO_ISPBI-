# Contexto para retomar a negociação com o engenheiro Ketu

**Registo:** 17 de Dezembro de 2026  
**Ponto de retoma:** respostas do engenheiro Ketu às duas perguntas da secção 5.  
**Estado:** negociação em curso; a proposta de incorporação no Múltiplo ainda não tem desenho técnico nem acordo formal.

## 1. Situação de partida

O sistema institucional de gestão de candidaturas já executa o percurso de candidatura e a primeira matrícula até à decisão interna do DAAC. O Múltiplo é o sistema de gestão académica e conserva os dados dos estudantes actuais. O Portal de Pagamentos do SIGFE é separado dos dois sistemas: a Secretaria consulta lá o pagamento pelo BI e regista a confirmação administrativa neste sistema. Essa conferência **não é responsabilidade do Múltiplo**.

A ficha da candidatura é preenchida **no site público**. Os dados introduzidos pelo candidato são reutilizados ao longo do processo; não se cria outra ficha para a primeira matrícula. A assinatura do DAAC na candidatura, a decisão de admissão depois da prova e a aprovação da primeira matrícula são três decisões distintas.

## 2. Os três percursos discutidos

### 2.1 Candidatura ao ensino superior — implementado

1. O candidato preenche a ficha pública de candidatura, ligada à edição de admissão activa, e recebe um número de ficha/comprovativo.
2. A Secretaria confere no SIGFE o pagamento da **candidatura** e regista a confirmação neste sistema.
3. O DAAC confere e assina ou rejeita a candidatura. A assinatura valida essa etapa administrativa; não significa admissão.
4. As provas são realizadas e corrigidas fora do sistema; as notas são lançadas no módulo.
5. Nota igual ou superior a **10** significa aprovação na prova. A admissão depende também da **nota de corte e das vagas** aplicáveis. Existem regras de quotas especiais e empates na nota de corte.
6. A Administração ou a Presidência calcula, confere e **publica explicitamente** os resultados finais no site. O candidato consulta o resultado publicado com número de ficha e BI.

### 2.2 Primeira matrícula de admitidos — fluxo interno implementado; integração externa pendente de acordo

1. Os **admitidos com resultado publicado** entram automaticamente na aba «Candidatos admitidos» da Secretaria. Nome, BI, contacto, curso, período e demais dados vêm da candidatura já existente.
2. A Secretaria confere no SIGFE o pagamento da **primeira matrícula** e confirma-o neste sistema, separadamente do pagamento da candidatura.
3. O DAAC recebe o processo e os dados já existentes, confere a primeira matrícula e aprova-a com ano lectivo e assinatura própria, ou rejeita-a com motivo.
4. Após a aprovação, existe no código uma tarefa de envio dos dados ao Múltiplo, com referência estável, tentativas e estados de sincronização. A ligação real **ainda depende** de acertar endpoint, autenticação, campos e resposta com a equipa do Múltiplo. Não se deve apresentar a sincronização como operacional antes desse acordo.

### 2.3 Inscrição anual dos estudantes actuais — proposta funcional, ainda não implementada

1. O Múltiplo, que possui os dados pessoais e académicos, enviaria os estudantes elegíveis por ano lectivo ao sistema institucional; não haveria nova ficha pública.
2. A Secretaria veria os dados de identificação e contacto necessários e confirmaria o pagamento no SIGFE, registando-o neste sistema.
3. O DAAC receberia os dados académicos relevantes, em especial disciplinas aprovadas/reprovadas, e conferiria ou decidiria a inscrição e a progressão.
4. As alterações aprovadas pelo DAAC seriam devolvidas ao Múltiplo, que confirmaria o processamento e actualizaria o registo académico do estudante.

Este percurso necessita de definição conjunta das regras académicas, dos dados enviados, das alterações permitidas pelo DAAC e das confirmações devolvidas pelo Múltiplo.

## 3. Proposta inicial e contraproposta do engenheiro

A proposta inicial era manter os sistemas separados e integrá-los: o sistema de candidaturas geriria o percurso administrativo, os pagamentos e as decisões do DAAC; o Múltiplo forneceria os dados académicos dos estudantes actuais e receberia as matrículas e inscrições aprovadas.

O engenheiro Ketu apresentou uma **contraproposta**: colocar o sistema de gestão de candidaturas como um **módulo do Múltiplo**, mantendo o utilizador responsável pela sua gestão e integrando-o na equipa de desenvolvimento do Múltiplo. O engenheiro perguntou qual tecnologia foi usada no sistema. A interpretação actual do utilizador é que Ketu poderá querer incorporar **código e base de dados**, mas **isso ainda não foi confirmado por ele**.

Não foram definidos, até esta data, o modelo de incorporação, a arquitectura comum, as condições de participação na equipa, a autonomia de gestão, a propriedade do código ou a governação das alterações. A conversa está em fase de negociação.

## 4. Estado factual da aplicação e documentação de apoio

- O sistema foi desenvolvido em **Laravel 11 / PHP 8.2+**, com vistas Blade, Tailwind/Vite, base de dados relacional, filas para tarefas assíncronas, geração de PDF e exportações. A produção usa PostgreSQL. Esta descrição técnica deve ser validada com a equipa antes de decidir pela incorporação.
- Estão implementados no código: ficha pública, gestão de candidaturas, confirmações de pagamento pela Secretaria, conferência/assinatura do DAAC, salas e exames, lançamento de notas, cálculo e publicação dos resultados, aba de admitidos, primeira matrícula interna e tarefa preparada para envio ao Múltiplo.
- A inscrição anual dos estudantes actuais a partir dos dados do Múltiplo **não está implementada**.
- O contrato HTTP actualmente preparado para a primeira matrícula está descrito em [`integracao-multiplo-primeira-matricula.md`](integracao-multiplo-primeira-matricula.md). É provisório e precisa de validação pela equipa do Múltiplo.
- Documentos Word entregues ao utilizador em `C:\Users\Administrator\Downloads`:
  - `Especificacao_Funcional_Processos_Academicos_SIGFE_Multiplo_v6.docx` — especificação dos três percursos, incluindo partes ainda propostas;
  - `Inventario_Funcional_Modulo_Candidaturas.docx` — levantamento das funcionalidades existentes e seus limites, preparado para o engenheiro.

## 5. As duas perguntas a retomar com Ketu

> A formulação abaixo regista o **sentido** das perguntas a partir da conversa. A redação literal enviada ao engenheiro ainda deve ser confirmada pelo utilizador.

1. **O que significa, tecnicamente, transformar o sistema em módulo do Múltiplo?** Ketu pretende incorporar o código e a base de dados na aplicação e infraestrutura do Múltiplo, ou manter a aplicação autónoma com acesso e aparência integrados por API/SSO? Que partes seriam migradas, partilhadas ou apenas ligadas?
2. **Como ficariam o papel do responsável pelo módulo e a governação do trabalho?** Qual seria a sua responsabilidade na equipa, que autonomia manteria para gerir e desenvolver o módulo, quem aprovaria alterações e quais seriam as condições formais dessa participação?

**Primeira acção amanhã:** ler as respostas de Ketu a estas duas perguntas, distinguir o que foi expressamente acordado do que continua a ser hipótese e, só então, avaliar a proposta técnica e as condições de colaboração.

## 6. Pontos para analisar depois das respostas

Se Ketu confirmar incorporação de código e base de dados, será preciso detalhar: compatibilidade de tecnologias; migração dos dados existentes e identificadores; autenticação e perfis; separação dos três pagamentos; continuidade do site público e da consulta de resultados; responsabilidades entre Secretaria, DAAC, Presidência e Múltiplo; auditoria; testes, implantação e suporte. Estes são **pontos de análise**, não decisões já tomadas nem perguntas adicionais já enviadas.
