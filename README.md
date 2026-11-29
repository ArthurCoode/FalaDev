<div align="center">

# FalaDev

**Simulador de entrevistas técnicas em inglês, por voz e com IA, para devs brasileiros.**

[![tests](https://github.com/ArthurCoode/FalaDev/actions/workflows/tests.yml/badge.svg)](https://github.com/ArthurCoode/FalaDev/actions/workflows/tests.yml)

PHP 8.3+ · Laravel 13 · Inertia 3 · Vue 3 · TypeScript · Tailwind 4 · PostgreSQL 17 · Claude (Anthropic) · Docker

<img src="docs/images/landing.png" alt="Página inicial do FalaDev: título 'Simulador de entrevista em inglês para devs' ao lado de uma prévia da tela de resposta, em grafite e verde-limão" width="900">

</div>

---

## Sumário

1. [O que é o FalaDev](#1-o-que-é-o-faladev)
2. [Destaques](#2-destaques)
3. [Telas](#3-telas)
4. [Funcionalidades](#4-funcionalidades)
5. [Arquitetura](#5-arquitetura)
6. [Como uma entrevista acontece](#6-como-uma-entrevista-acontece)
7. [IA: entrevistador e avaliador](#7-ia-entrevistador-e-avaliador)
8. [Voz e transcrição](#8-voz-e-transcrição)
9. [Desafios de código em contêineres](#9-desafios-de-código-em-contêineres)
10. [Privacidade, segurança e custo](#10-privacidade-segurança-e-custo)
11. [Stack](#11-stack)
12. [Como rodar](#12-como-rodar)
13. [Comandos do projeto](#13-comandos-do-projeto)
14. [Testes](#14-testes)
15. [CI](#15-ci)
16. [Variáveis de ambiente](#16-variáveis-de-ambiente)
17. [Estrutura do repositório](#17-estrutura-do-repositório)
18. [Limitações conhecidas](#18-limitações-conhecidas)
19. [Histórico do projeto](#19-histórico-do-projeto)

---

## 1. O que é o FalaDev

Muitos devs brasileiros sabem resolver o problema técnico, mas travam na hora de **explicar o raciocínio em inglês**.
O FalaDev simula uma entrevista técnica: um entrevistador de IA faz uma pergunta por vez, em inglês, a pessoa responde
**falando**, revisa a transcrição e envia. No fim, recebe um relatório com notas separadas para conteúdo técnico,
estrutura do raciocínio, comunicação e inglês, sempre com trechos da própria resposta como evidência.

Em volta da entrevista há uma **trilha de estudos** de inglês para entrevistas (no estilo Duolingo, com revisão
espaçada) e **desafios de código** em 7 linguagens, corrigidos no servidor dentro de contêineres isolados.

> [!IMPORTANT]
> **Projeto de estudo e portfólio.** O FalaDev não está publicado em nenhum servidor: é para clonar e rodar.
> Por padrão, ele funciona **sem nenhuma chave de API paga**: o entrevistador segue um roteiro fixo, a transcrição
> é simulada e o relatório é marcado como simulado. Com uma chave da Anthropic, o entrevistador e o avaliador passam
> a ser o Claude.

## 2. Destaques

|                                         |                                                                                                                                                                                                                                                 |
| --------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Entrevistador e avaliador separados** | Dois papéis de IA que nunca se misturam: um conduz a conversa e não dá nota; o outro lê a transcrição inteira depois e não participa da conversa.                                                                                               |
| **A IA decide, o código manda**         | O Claude escolhe entre aprofundar a resposta ou seguir, mas só entre as ações que o código permite naquele momento (enviadas como `enum` no schema da resposta). Quantidade de perguntas e de aprofundamentos é regra do código, não do prompt. |
| **Evidência conferida**                 | Todo ponto forte, melhoria e correção de inglês cita um trecho da resposta. O servidor confere se o trecho existe mesmo naquela resposta; citação inventada é descartada antes de chegar à tela.                                                |
| **Nada de nota parcial**                | Relatório malformado (dimensão faltando, nota fora de 1 a 5) é recusado inteiro. A transcrição fica salva e a pessoa pode tentar de novo.                                                                                                       |
| **Sem resposta duplicada**              | Cada ação trava a linha da sessão (`SELECT … FOR UPDATE`). Clique duplo, reenvio após queda de rede ou recarregar a página nunca gravam duas respostas.                                                                                         |
| **Falha que não perde nada**            | Se a IA falhar ao escolher a próxima pergunta, a etapa inteira é desfeita: a resposta não é salva, a cota não é gasta, e o texto continua na tela para enviar de novo.                                                                          |
| **Código de terceiros isolado**         | Cada "Rodar testes" cria um contêiner novo, sem rede, só leitura, com memória, CPU, processos e tempo limitados. Os valores esperados nunca entram no contêiner: quem compara é o servidor.                                                     |
| **Custo sob controle**                  | Limite mensal por conta, teto diário para o site inteiro, limite de requisições na dica e na transcrição, e custo estimado por entrevista numa página de métricas.                                                                              |
| **Roda sem chave paga**                 | Toda integração externa fica atrás de uma interface com uma versão falsa (`fake`). Clonou, rodou, funciona.                                                                                                                                     |
| **Entrar sem cadastro**                 | Um clique cria uma conta de demonstração, já verificada, apagada com todos os dados depois de 7 dias.                                                                                                                                           |

## 3. Telas

<table>
  <tr>
    <td width="50%"><img src="docs/images/entrevista.png" alt="Entrevista em andamento: pergunta de algoritmos em inglês, botão 'Falando…' e uma dica pedida pelo candidato"></td>
    <td width="50%"><img src="docs/images/relatorio.png" alt="Relatório com nota geral, notas por dimensão, pontos fortes e melhorias com trechos da resposta"></td>
  </tr>
  <tr>
    <td><img src="docs/images/desafio.png" alt="Desafio Fizz Buzz com enunciado em inglês, glossário de termos e editor de código"></td>
    <td><img src="docs/images/estudos.png" alt="Trilha de estudos com unidades, lições, sequência de dias e XP"></td>
  </tr>
  <tr>
    <td><img src="docs/images/inicio.png" alt="Tela inicial da conta de demonstração com atalhos para entrevista, estudos e desafios"></td>
    <td align="center"><img src="docs/images/celular.png" alt="Entrevista concluída no celular, sem rolagem horizontal" width="220"></td>
  </tr>
</table>

> [!NOTE]
> As capturas foram feitas com os drivers `fake` (sem chave de API). Por isso o relatório aparece como **simulado**:
> as notas são fixas e os trechos citados são as respostas reais da sessão.

## 4. Funcionalidades

**Entrevista**

- Três categorias (**Algoritmos**, **System design** e **Comportamental**), três níveis (Júnior, Pleno e Sênior) e
  duas durações (15 ou 30 minutos, com 3 ou 4 perguntas principais).
- Antes de começar: teste de microfone (roda só no navegador, nada é enviado), frase de teste do entrevistador e
  aviso de quais dados vão para quais serviços.
- Pergunta em texto e em voz, gravação de até 3 minutos, transcrição **revisável** antes de enviar, "Gravar de novo",
  "Repetir pergunta" (não penaliza) e **"Pedir dica"** (pista curta, sem entregar a resposta; o relatório leva em conta).
- Tempo restante na tela; se o tempo acaba durante uma resposta, ela ainda conta.
- Recarregar ou fechar a página retoma na mesma pergunta. Uma entrevista em andamento por vez.

**Relatório**

- Nota geral e notas por dimensão de **1 a 5**, com a escala sempre visível (1 = insuficiente, 3 = adequado com
  lacunas, 5 = forte para o nível).
- Pontos fortes e oportunidades de melhoria com o trecho da resposta e uma ação prática.
- Feedback de inglês: o que você disse, a sugestão e o porquê, em português. Não avalia pronúncia nem sotaque.
- Próximos exercícios, transcrição completa, "Refazer entrevista", "Apagar entrevista" e "Este feedback foi útil?".
- Gerado em segundo plano (fila); a página mostra "Preparando seu feedback" e, se falhar, "Tentar novamente".

**Estudo**

- **Trilha:** 3 unidades, 10 lições e 60 exercícios (escolha, lacuna, montar a frase) sobre frases de entrevista,
  falsos cognatos e vocabulário técnico.
- **Revisão espaçada:** frase errada volta em 1, 3, 7, 14 e 30 dias. **Sequência** diária com proteção e **XP**.
- **Desafios de código:** 42 problemas clássicos de entrevista (6 por linguagem) em JavaScript, TypeScript, Python,
  Java, C#, Go e PHP, com enunciado em inglês e tradução dos termos ao passar o mouse.
- **Tutorial** com o inglês mínimo para a entrevista (frases do entrevistador, como ler Big O).

**Plataforma**

- Cadastro, login, recuperação de senha, verificação de e-mail, 2FA e passkeys (Laravel Fortify).
- **Entrar sem cadastro** (conta de demonstração temporária).
- Histórico de entrevistas e exclusão com todos os dados.
- Página de métricas (`/pilot/metrics`, só para administradores): funil, falhas, microfone, utilidade dos
  relatórios e **custo de IA por entrevista**.
- Página inicial em Blade, renderizada no servidor, com SEO (Open Graph, dados estruturados, sitemap).

## 5. Arquitetura

### Visão geral

```mermaid
flowchart LR
    subgraph Navegador
        V["Vue 3 + Inertia<br/>gravação, revisão, voz do navegador"]
    end

    subgraph Laravel["Laravel (monólito modular)"]
        H[Controllers]
        F["InterviewFlow<br/>regras e estados"]
        Q["Fila<br/>EvaluateInterview"]
        J["ChallengeJudge"]
    end

    DB[(PostgreSQL)]
    STT["Transcrição<br/>(fake · Whisper · Deepgram · Scribe)"]
    LLM["Claude<br/>entrevistador"]
    EV["Claude<br/>avaliador"]
    D["Docker<br/>1 contêiner por execução"]

    V -- "áudio da resposta (temporário)" --> H
    H --> STT
    H --> F --> LLM
    F --> DB
    F -- "ao terminar" --> Q --> EV
    Q --> DB
    H --> J --> D
```

- **Um único projeto** Laravel + Inertia + Vue: sem API separada, autenticação por sessão, telas como componentes Vue
  que recebem os dados direto do controller.
- **Toda integração externa fica atrás de uma interface** com versão falsa, escolhida por variável de ambiente:

| Interface         | Implementações                                                                         | Variável                     |
| ----------------- | -------------------------------------------------------------------------------------- | ---------------------------- |
| `Interviewer`     | `ClaudeInterviewer`, `FakeInterviewer`                                                 | `FALADEV_INTERVIEWER_DRIVER` |
| `Evaluator`       | `ClaudeEvaluator`, `FakeEvaluator`                                                     | `FALADEV_EVALUATOR_DRIVER`   |
| `SpeechToText`    | OpenAI (Whisper, `gpt-4o-transcribe`), Deepgram, ElevenLabs Scribe, `FakeSpeechToText` | `FALADEV_STT_DRIVER`         |
| `TextToSpeech`    | `ElevenLabsTextToSpeech`, `FakeTextToSpeech`                                           | `FALADEV_TTS_DRIVER`         |
| `CodeRunner`      | `DockerCodeRunner`, `DisabledCodeRunner`                                               | `FALADEV_CODE_RUNNER`        |
| `StructuredModel` | `AnthropicStructuredModel` (e `FakeStructuredModel` nos testes)                        | —                            |

### Módulos

| Pasta            | Responsabilidade                                                  |
| ---------------- | ----------------------------------------------------------------- |
| `app/Interview`  | Fluxo da entrevista (`InterviewFlow`), entrevistadores, dica      |
| `app/Evaluation` | Rubrica, avaliadores, validação do relatório (`EvaluationResult`) |
| `app/Ai`         | Chamada ao Claude com saída estruturada (`StructuredModel`)       |
| `app/Speech`     | Transcrição, voz e frases pré-gravadas                            |
| `app/Study`      | Currículo, correção, revisão espaçada, sequência e XP             |
| `app/Challenges` | Catálogo, geração do código por linguagem, execução e correção    |
| `app/Services`   | Uso e limites (`InterviewUsage`), métricas (`PilotMetrics`)       |
| `app/Jobs`       | `EvaluateInterview` (relatório na fila)                           |

## 6. Como uma entrevista acontece

### Estados da sessão

```mermaid
stateDiagram-v2
    [*] --> draft: configuração salva
    draft --> ready: testes de áudio concluídos
    ready --> draft: configuração alterada
    ready --> asking: entrevista iniciada
    asking --> completed: última pergunta, tempo esgotado ou "Encerrar"
    completed --> evaluating: há respostas
    evaluating --> report_ready: relatório válido
    evaluating --> failed_retryable: falha
    failed_retryable --> evaluating: "Tentar novamente"
    report_ready --> [*]
```

- `InterviewSession::transitionTo()` é o **único** jeito de mudar o status; transição inválida lança exceção.
- Gravar, transcrever e revisar são estados **do navegador**: nada é salvo até a pessoa enviar.

### Uma resposta, do microfone à próxima pergunta

```mermaid
sequenceDiagram
    autonumber
    actor P as Pessoa
    participant N as Navegador
    participant L as Laravel
    participant S as Transcrição
    participant C as Claude (entrevistador)
    participant DB as PostgreSQL

    P->>N: grava a resposta
    N->>L: POST /transcribe (áudio temporário)
    L->>S: transcrição literal
    S-->>L: texto
    L-->>N: texto para revisar (nada é salvo)
    P->>N: corrige e envia
    N->>L: POST /answer
    L->>DB: BEGIN; trava a sessão (FOR UPDATE)
    L->>DB: grava a resposta
    L->>C: histórico + ações permitidas
    C-->>L: { action, question }
    L->>DB: nova pergunta; COMMIT
    L-->>N: próxima pergunta (texto + voz)
    Note over L,C: Se o Claude falhar, ROLLBACK:<br/>a resposta não é salva e a pessoa reenvia.
```

## 7. IA: entrevistador e avaliador

As duas classes dependem só de `StructuredModel`, uma chamada ao Claude com **saída estruturada** (JSON schema)
pelo SDK oficial `anthropic-ai/sdk`. A resposta sempre decodifica no formato pedido; recusa, resposta cortada ou JSON
inválido viram uma exceção tratada.

**Entrevistador (`ClaudeInterviewer`)**

- Modelo `claude-opus-5-5` com esforço `low`, para a pessoa esperar pouco entre as perguntas.
- O prompt descreve o papel (educado, objetivo, uma pergunta por vez, nunca dar a solução, aceitar "I don't know"),
  o roteiro da categoria e o que se espera do nível.
- O código calcula o que é permitido agora (`new_question`, `follow_up`, `end`): 3 ou 4 principais e no máximo
  2 aprofundamentos seguidos. Essas opções vão como `enum` no schema, e a escolha é conferida de novo no servidor.
- A dica usa o mesmo papel, com a instrução de apontar um caminho sem entregar a resposta. Pedir de novo devolve a
  mesma dica, sem nova chamada.

**Avaliador (`ClaudeEvaluator`)**

- Modelo `claude-opus-5-5` com esforço `high`, rodando na fila.
- Recebe a rubrica (a dimensão técnica muda com a categoria), o nível e a transcrição, incluindo quais perguntas
  tiveram dica ou foram repetidas.
- Os rótulos das dimensões vêm da `Rubric`, nunca do modelo. Faltar uma dimensão ou dar nota fora de 1 a 5 reprova o
  relatório inteiro.
- **Cada citação é conferida** contra a resposta indicada (ignorando maiúsculas, espaços e aspas). O que não bate é
  descartado e contado em `metadata.dropped_quotes`.

**Proteções em comum**

- As respostas vão entre tags `<answer>`, e o prompt manda tratá-las só como material de entrevista, nunca como
  instrução.
- Fallback do servidor ligado (`fallbacks: "default"`): se um modelo recusar o pedido, a API tenta outro na mesma
  chamada.
- Tokens e latência de cada chamada ficam nos metadados (nunca o texto), para o custo por entrevista.

## 8. Voz e transcrição

**Voz do entrevistador.** As frases fixas (abertura, encerramento, frase de teste e o roteiro do modo `fake`) foram
gravadas uma vez com a ElevenLabs e ficam como MP3 estáticos em `public/audio/interviewer/`. O nome do arquivo é um
hash do texto e da voz, então mudar uma frase aponta para um arquivo novo. As perguntas escritas pelo Claude são lidas
pela **voz do próprio navegador** (Web Speech API), sem custo. Sem áudio, a pergunta continua em texto.

**Transcrição.** O feedback de inglês só funciona se a transcrição for **literal**: "It are O of n" não pode virar
"It is O of n". Todos os adaptadores pedem isso (prompt no estilo literal para a OpenAI, `filler_words` no Deepgram,
`no_verbatim=false` no Scribe). Para escolher o provedor com dados, há um comando de comparação:

```powershell
# Coloque gravações em storage/app/stt-samples, cada uma com um .txt do que foi dito de fato
php artisan faladev:compare-stt
php artisan faladev:compare-stt --only=whisper --only=deepgram
```

Ele manda as mesmas gravações para cada provedor com chave configurada e mostra o texto, o tempo e o **WER** (taxa de
erro por palavra) contra o `.txt`, salvando um relatório em Markdown.

## 9. Desafios de código em contêineres

```mermaid
flowchart LR
    E[Editor CodeMirror] -- código --> C[ChallengeController]
    C --> G["Programa de teste gerado<br/>para a linguagem"]
    G -- "tar via stdin" --> K["docker run --rm<br/>--network none --read-only<br/>512 MB · 1 CPU · 128 processos<br/>usuário nobody · 10 s"]
    K -- "saída com marcador aleatório" --> J[ChallengeJudge]
    J -- "compara com o esperado" --> R[Resultado + XP]
```

- Uma imagem por runtime (`docker/runners`): Node (JavaScript e TypeScript), Python, PHP, Go, Java e .NET.
- O código entra pela entrada padrão, sem pasta compartilhada. O contêiner não tem rede, tem sistema de arquivos só
  de leitura (só um `/tmp` pequeno), não tem _capabilities_ e é apagado no fim.
- O programa de teste imprime cada resultado com um **marcador aleatório por execução**; os valores esperados nunca
  entram no contêiner. Quem decide se passou é o servidor, então o "resolvido" e o XP são confiáveis.
- No máximo 4 execuções ao mesmo tempo; quem passar disso espera um pouco e depois recebe "ocupado".
- `php artisan challenges:verify` prova que a solução de referência de cada um dos 42 desafios passa e que o código
  inicial não passa.

## 10. Privacidade, segurança e custo

**Dados**

- O microfone só é pedido no clique, e o teste de microfone não envia nada ao servidor.
- O áudio da resposta é um upload temporário, usado só para transcrever, e **nunca é guardado**.
- Transcrições e relatórios ficam no histórico; apagar a entrevista apaga tudo (as tabelas apagam em cascata).
- Eventos técnicos (falha de microfone, de transcrição, de relatório) nunca guardam áudio nem texto.
- O aviso antes da primeira entrevista diz o que vai para o serviço de transcrição e para o Claude.

**Acesso**

- Sessões, turnos e relatórios de outra pessoa respondem `404`, sem revelar que existem.
- Chaves de API só no servidor, nunca no navegador.
- Limite de requisições na transcrição (20 por minuto), na dica (10 por minuto) e na entrada de demonstração
  (5 por minuto).

**Custo**

- Limite mensal de entrevistas por conta (`FALADEV_MONTHLY_SESSION_LIMIT`). Só conta a entrevista **iniciada**, e
  apagar a entrevista não devolve a cota.
- Teto diário para todas as contas juntas (`FALADEV_DAILY_SITE_LIMIT`), pensado para uma demo aberta.
- Contas de demonstração são apagadas sozinhas (`model:prune`, agendado diariamente).

## 11. Stack

| Camada             | Tecnologias                                                                                                        |
| ------------------ | ------------------------------------------------------------------------------------------------------------------ |
| Backend            | PHP 8.3+, Laravel 13, Laravel Fortify (autenticação, 2FA, passkeys), filas do Laravel                              |
| Frontend           | Inertia 3, Vue 3, TypeScript, Tailwind 4, componentes shadcn-vue, CodeMirror 6, Wayfinder (rotas tipadas), Vite+   |
| Banco              | PostgreSQL 17 (16 migrations); SQLite em memória nos testes                                                        |
| IA e voz           | Claude (`anthropic-ai/sdk`), ElevenLabs (frases gravadas, Scribe), OpenAI e Deepgram (transcrição), Web Speech API |
| Execução de código | Docker, uma imagem por runtime                                                                                     |
| Qualidade          | Pest, PHPStan, Pint, Vite+ (`vp check`: formatação e lint do frontend), `vue-tsc`                                  |
| Página inicial     | Blade + CSS/JS puros (sem build), SEO com dados estruturados                                                       |

## 12. Como rodar

### Pré-requisitos

- **PHP 8.3+** com as extensões `pdo_pgsql` e `pgsql`, **Composer** e **Node.js 22+**.
- **Docker Desktop**: PostgreSQL e os contêineres dos desafios de código.
- No Windows, o PHP precisa de um pacote de certificados para HTTPS: configure `curl.cainfo` e `openssl.cafile` no
  `php.ini` apontando para um `cacert.pem` (sem isso, as chamadas às APIs falham com "cURL error 60").

### Subindo

```powershell
git clone https://github.com/ArthurCoode/FalaDev.git
cd FalaDev
copy .env.example .env                      # Linux/macOS: cp .env.example .env

docker compose up -d --wait                 # PostgreSQL em 127.0.0.1:5433
composer setup                              # dependências, chave, migrations e build do frontend
php artisan challenges:runners --build      # imagens dos desafios (alguns minutos na primeira vez)

composer run dev                            # servidor, fila, logs e Vite juntos
```

Acesse http://127.0.0.1:8000 e clique em **Entrar sem cadastro**.

> [!TIP]
> Para ter um usuário fixo: `php artisan db:seed` cria `dev@faladev.test` / `password`.

### Ligando a IA (opcional)

No `.env`:

```dotenv
ANTHROPIC_API_KEY=sk-ant-...
FALADEV_INTERVIEWER_DRIVER=claude
FALADEV_EVALUATOR_DRIVER=claude
```

Para a transcrição real, escolha o provedor (`whisper`, `gpt-4o-transcribe`, `deepgram`, `scribe`) em
`FALADEV_STT_DRIVER` e preencha a chave dele. Rode `php artisan config:clear` depois de mudar o `.env`.

## 13. Comandos do projeto

| Comando                                          | O que faz                                                    |
| ------------------------------------------------ | ------------------------------------------------------------ |
| `composer run dev`                               | Servidor, fila, logs e Vite                                  |
| `composer test`                                  | Pint, PHPStan e a suíte de testes                            |
| `npm run check` / `npm run types:check`          | Formatação e lint do frontend / checagem de tipos            |
| `php artisan challenges:runners [--build]`       | Mostra (ou constrói) as imagens dos desafios                 |
| `php artisan challenges:verify`                  | Roda a solução de referência dos 42 desafios nos contêineres |
| `php artisan faladev:compare-stt`                | Compara provedores de transcrição com as suas gravações      |
| `php artisan faladev:record-phrases [--dry-run]` | Grava as frases fixas do entrevistador (ElevenLabs)          |
| `php artisan model:prune`                        | Apaga contas de demonstração vencidas (agendado diariamente) |

## 14. Testes

| Área        | O que cobre                                                                                                                                                                        |
| ----------- | ---------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Entrevista  | Estados, idempotência (clique duplo, reenvio), uma entrevista por vez, tempo esgotado, limites mensal e diário, isolamento entre usuários                                          |
| IA          | Limites de perguntas e aprofundamentos, ações permitidas, rollback quando o Claude falha, dica, citações inventadas descartadas, relatório malformado recusado, custo nas métricas |
| Transcrição | Formato das requisições a OpenAI, Deepgram e Scribe, erros, troca de driver, cálculo do WER, comando de comparação                                                                 |
| Estudo      | Validação do currículo, correção no servidor, revisão espaçada, sequência no fuso de São Paulo, XP                                                                                 |
| Desafios    | Catálogo das 7 linguagens, geração do código, correção, concorrência e, com Docker, uma solução real por linguagem                                                                 |
| Plataforma  | Autenticação do Fortify, demonstração e limpeza das contas, páginas públicas, métricas                                                                                             |

```powershell
php artisan test                                                   # SQLite em memória
$env:DB_CONNECTION="pgsql"; $env:DB_DATABASE="faladev_testing"; php artisan test   # PostgreSQL
$env:FALADEV_TEST_DOCKER="1"; php artisan test --filter=DockerRunner               # contêineres reais
```

São mais de 300 testes. **Nenhum chama um provedor real**: `Http::preventStrayRequests()` bloqueia qualquer HTTP não
simulado, os drivers ficam `fake` no `phpunit.xml`, e os testes do Claude usam `FakeStructuredModel`, que devolve
respostas preparadas e registra o que foi pedido. Para rodar no Postgres, crie o banco uma vez:
`docker exec faladev-pgsql psql -U faladev -d faladev -c "CREATE DATABASE faladev_testing"`.

Além disso, os fluxos principais foram percorridos num Chrome automatizado com microfone simulado (entrar sem
cadastro, entrevista com dica até o relatório, trilha, desafio), conferindo console sem erros e sem rolagem horizontal
em 390 px.

## 15. CI

O workflow `tests.yml` roda a cada push na `main` e em pull requests:

1. Sobe um PostgreSQL 17 como serviço, igual ao do `compose.yaml`.
2. `composer setup` (dependências, migrations e build).
3. `composer ci:check`: formatação e lint do frontend, `vue-tsc`, Pint, PHPStan e a suíte no SQLite.
4. A suíte de novo, no PostgreSQL.

As Actions são fixadas pelo hash do commit e o workflow tem só permissão de leitura.

## 16. Variáveis de ambiente

| Variável                                                     | Padrão              | Para quê                                                                                 |
| ------------------------------------------------------------ | ------------------- | ---------------------------------------------------------------------------------------- |
| `FALADEV_INTERVIEWER_DRIVER`                                 | `fake`              | `claude` ou `fake`                                                                       |
| `FALADEV_EVALUATOR_DRIVER`                                   | `fake`              | `claude` ou `fake`                                                                       |
| `ANTHROPIC_API_KEY`                                          | —                   | Chave do Claude                                                                          |
| `FALADEV_INTERVIEWER_MODEL` / `FALADEV_EVALUATOR_MODEL`      | `claude-opus-5-5`   | Modelos de cada papel                                                                    |
| `FALADEV_STT_DRIVER`                                         | `fake`              | `whisper`, `gpt-4o-transcribe`, `gpt-4o-mini-transcribe`, `deepgram`, `scribe` ou `fake` |
| `OPENAI_API_KEY` / `DEEPGRAM_API_KEY` / `ELEVENLABS_API_KEY` | —                   | Chaves dos provedores de voz                                                             |
| `FALADEV_TTS_DRIVER`                                         | `fake`              | `elevenlabs` só para gravar as frases fixas                                              |
| `FALADEV_MONTHLY_SESSION_LIMIT`                              | `10`                | Entrevistas por conta por mês                                                            |
| `FALADEV_DAILY_SITE_LIMIT`                                   | `0`                 | Entrevistas por dia somando todas as contas (0 = sem teto)                               |
| `FALADEV_DEMO_ENABLED` / `FALADEV_DEMO_LIFETIME_DAYS`        | `true` / `7`        | "Entrar sem cadastro" e quanto dura a conta                                              |
| `FALADEV_PILOT_ADMINS`                                       | —                   | E-mails que veem `/pilot/metrics`                                                        |
| `FALADEV_CODE_RUNNER`                                        | `docker`            | `docker` ou `disabled`                                                                   |
| `FALADEV_CODE_TIME_LIMIT` / `FALADEV_CODE_MAX_CONCURRENT`    | `10` / `4`          | Segundos por execução / execuções simultâneas                                            |
| `FALADEV_STUDY_TIMEZONE`                                     | `America/Sao_Paulo` | Fuso do "dia de estudo"                                                                  |
| `DB_QUEUE_RETRY_AFTER`                                       | `330`               | Precisa ser maior que o limite do job do relatório (300 s)                               |

As regras ficam centralizadas em `config/faladev.php`, comentadas.

## 17. Estrutura do repositório

```text
FalaDev/
├── app/
│   ├── Ai/              ← chamada ao Claude com saída estruturada
│   ├── Interview/       ← InterviewFlow, entrevistadores, dica
│   ├── Evaluation/      ← rubrica, avaliadores, validação do relatório
│   ├── Speech/          ← transcrição, voz, frases gravadas
│   ├── Study/           ← trilha, revisão espaçada, sequência
│   ├── Challenges/      ← catálogo, linguagens, execução e correção
│   ├── Http/            ← controllers, requests, middleware
│   ├── Jobs/  Models/  Enums/  Services/  Console/
├── resources/
│   ├── js/pages/        ← telas Vue (interviews, study, challenges, pilot…)
│   ├── js/components/   ← componentes do FalaDev e da UI
│   ├── study/           ← conteúdo da trilha
│   ├── challenges/      ← os 42 desafios, um arquivo por linguagem
│   └── views/           ← página inicial e privacidade (Blade)
├── docker/runners/      ← uma imagem por runtime dos desafios
├── public/audio/        ← frases do entrevistador gravadas
├── database/            ← migrations, factories, seeder
├── tests/               ← Feature, Unit e Support (FakeStructuredModel)
├── docs/images/         ← imagens deste README
├── compose.yaml         ← PostgreSQL local
└── .env.example         ← modelo do .env (roda sem chave paga)
```

## 18. Limitações conhecidas

- **A transcrição real ainda não foi escolhida.** Os adaptadores estão prontos, mas o padrão é a transcrição simulada
  (a pessoa digita ou corrige a resposta). A escolha depende da comparação com gravações reais.
- **O Claude foi testado com modelo simulado.** A integração tem testes automatizados que conferem prompts, limites e
  validações, mas a qualidade das perguntas e dos relatórios precisa de entrevistas reais com a chave ligada.
- **A voz das perguntas geradas varia** de um navegador para outro (Web Speech API) e pode não existir em alguns.
- **Sem avaliação de pronúncia.** O feedback de inglês se baseia no texto; sotaque e pronúncia não dá para julgar
  com segurança a partir da transcrição.
- **Desafios: a correção confia na saída do contêiner.** Com esforço, alguém pode forjar um resultado; o que está em
  jogo é só o XP. Para código de terceiros em produção, o ideal seria um runtime como o gVisor.
- Testado no Chrome; Firefox, Safari e celulares reais não foram verificados.

## 19. Histórico do projeto

| Fase                     | Entregas                                                                                                      |
| ------------------------ | ------------------------------------------------------------------------------------------------------------- |
| 1. Base                  | Laravel + Inertia + Vue, PostgreSQL, autenticação em português, identidade visual                             |
| 2. Entrevista por turnos | Configuração, testes de áudio, gravação, transcrição revisável, estados, retomada sem duplicar                |
| 3. Relatório             | Avaliação na fila, rubrica de 1 a 5, evidências, histórico, exclusão, nova tentativa                          |
| 4. Piloto                | Métricas, eventos técnicos, "Este feedback foi útil?", teste no celular                                       |
| 5. Estudo                | Trilha com revisão espaçada, tutorial, 42 desafios em 7 linguagens com execução em Docker                     |
| 6. IA                    | Entrevistador e avaliador com Claude, dica, voz do navegador, custo por entrevista, comparação de transcrição |
| 7. Portfólio             | Entrar sem cadastro, limites de custo, CI com PostgreSQL, este README                                         |
