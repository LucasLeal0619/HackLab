> [!CAUTION]
> # ⚠️ ATENÇÃO, EQUIPE HACKLAB!
>
> ## ANTES DE COMEÇAR A PROGRAMAR, FAÇA GIT PULL E CONFIRA SE SUA BRANCH ESTÁ ATUALIZADA!
>
> ## NÃO TRABALHE EM UMA BRANCH DESATUALIZADA!
>
> ## NÃO FAÇA PUSH DIRETO NA MAIN!
>
> ## SINCRONIZE SUA BRANCH COM A DEV ANTES DE ABRIR UM PULL REQUEST!
>
> ## NUNCA RESOLVA CONFLITOS SOBRESCREVENDO ARQUIVOS SEM ANALISAR!
>
> Veja como fazer em [Antes de programar](#antes-de-programar). Sua pasta ainda tem o protótipo antigo? Leia [Quando fazer um clone novo](#quando-fazer-um-clone-novo).

# HackLab

Sistema interno de gestão dos Hackathons do Senac: equipes, jurados, avaliações, votação, resultados e relatórios. As inscrições e a presença vêm da Even3.

| Parte | Tecnologia |
|---|---|
| Frontend (`front/`) | Vue 3 e Vite, publicado no Netlify |
| Backend (`back/`) | Laravel 12 com Sanctum, API em `/api/v1`, publicado no Render |
| Banco de produção | PostgreSQL (Supabase) |
| Banco de desenvolvimento | MySQL 8 na sua máquina |

## Pré-requisitos

- Git
- PHP 8.2 ou maior, com a extensão `pdo_mysql`
- Composer 2
- Node.js 20 ou maior (recomendado 22)
- MySQL Server 8.0.19 ou maior e MySQL Workbench (já instalados no Senac, com o seu usuário e senha)

## Instalação

**1. Clonar a branch `dev`**, no **Prompt de Comando (CMD)**:

```bat
cd /d %USERPROFILE%\Documents
git clone -b dev https://github.com/LucasLeal0619/HackLab.git HackLab
```

**2. Criar os bancos.** No MySQL Workbench, abra a sua conexão e uma nova aba de consulta, cole o SQL e execute (⚡):

```sql
CREATE DATABASE IF NOT EXISTS hacklab_dev  CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs;
CREATE DATABASE IF NOT EXISTS hacklab_test CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_as_cs;
```

**3. Instalar o backend e criar o `.env`**

```bat
cd /d %USERPROFILE%\Documents\HackLab\back
composer install
copy .env.example .env
notepad .env
```

No `.env`, preencha com os dados da sua conexão no Workbench (botão direito na conexão → **Edit Connection**). Mantenha a senha entre aspas simples e salve:

```dotenv
DB_HOST=127.0.0.1
DB_PORT=3306
DB_USERNAME=seu_usuario
DB_PASSWORD='sua senha'
```

**4. Criar as tabelas e iniciar o Laravel**, no mesmo CMD:

```bat
php artisan key:generate
php artisan hacklab:db-check
php artisan migrate --seed
php artisan serve
```

O `db-check` deve terminar em **Conexão OK**. Deixe esta janela aberta.

**5. Iniciar o Vue**, num **novo** CMD:

```bat
cd /d %USERPROFILE%\Documents\HackLab\front
npm install
npm run dev
```

Deu erro? O [guia detalhado de instalação](hacklab_docs/docs/instalacao-senac.md) traz as verificações de cada passo, a solução de problemas e quando chamar a TI.

## Acesso

- Endereço: **http://localhost:5174** (use `localhost`, não `127.0.0.1`)
- Login: `admin@hacklab.local`, senha `hacklab123`
- Contas de Gestor, Editor, Jurado e Votantes: no [guia detalhado](hacklab_docs/docs/instalacao-senac.md#contas-de-desenvolvimento)

## Testes

```bat
cd /d %USERPROFILE%\Documents\HackLab\back
composer test:mysql
vendor\bin\pint --test
cd ..\front
npm run test
npm run build
```

## Branches

| Branch | Para que serve |
|---|---|
| `main` | Produção. Só recebe Pull Request vindo da `dev`, com o CI verde. |
| `dev` | Integração da equipe. Recebe as branches por Pull Request, com o CI verde. Toda branch nova sai daqui. |
| `feature/nome-curto`, `fix/nome-curto` | Uma por tarefa. É onde você trabalha. |
| `Lucas`, `Pedro`, `stephanny` | Branches pessoais. Só o dono atualiza. |

## Antes de programar

Rode dentro da **sua pasta do HackLab**, na branch em que vai trabalhar. Não copie estes comandos para outros projetos: cada repositório tem as próprias regras.

```bash
git status
git fetch origin --prune
git pull --ff-only
```

- `git status` mostra a branch atual e se há alterações não salvas.
- `git fetch` baixa as novidades sem mexer nos seus arquivos.
- `git pull --ff-only` atualiza a branch só quando não há nada a misturar. Se recusar, nada foi alterado: leia a mensagem e siga os casos abaixo.

Se aparecer `There is no tracking information`, sua branch ainda não foi enviada ao GitHub. Vá direto para [Atualizar sua branch com a dev](#atualizar-sua-branch-com-a-dev).

### Se houver alterações locais

Salve antes de atualizar, com um commit na sua branch:

```bash
git add .
git status
git commit -m "wip: o que estou fazendo"
```

Se ainda não quer fazer commit, guarde com `git stash -u` e devolva depois com `git stash pop`.

### Atualizar sua branch com a dev

Com tudo salvo, estando na sua branch:

```bash
git fetch origin --prune
git merge origin/dev
```

Sem conflito, rode os testes e envie com `git push`.

### Se aparecer conflito

1. Rode `git status` para ver os arquivos em conflito.
2. Abra cada um e procure `<<<<<<<`, `=======` e `>>>>>>>`. A parte de cima é a sua; a de baixo veio da `dev`.
3. Entenda os dois lados e monte o resultado certo, que muitas vezes junta os dois. **Não aceite "todos os meus" ou "todos os deles" de uma vez.**
4. Rode os testes, depois `git add` nos arquivos resolvidos e `git commit`.

Não sabe qual lado vale? Rode `git merge --abort`, que desfaz só o merge, e pergunte a quem escreveu o outro lado.

**O `git pull` não substitui essa revisão.** O Git junta linhas, mas não sabe se o resultado funciona. Em 14/12/2026, um merge resolvido sem análise trocou o sistema inteiro pelo protótipo antigo, e ele foi ao ar.

### Quando fazer um clone novo

Primeiro atualize normalmente. Depois confira se sua pasta ainda tem o protótipo antigo:

```bash
git ls-files front/src/store.js
```

Se não aparecer nada, sua branch está na versão real. Se aparecer `front/src/store.js` mesmo depois de atualizar, ou se o Git disser `refusing to merge unrelated histories`, faça um clone novo:

1. **Não apague a pasta antiga** e não faça push a partir dela. Renomeie para `HackLab-antigo`.
2. Clone de novo, como em [Instalação](#instalação).
3. Copie o `back/.env` da pasta antiga.
4. Se havia trabalho não enviado, avise o responsável antes de copiar arquivos por cima.

Nunca use `--allow-unrelated-histories`: foi assim que o protótipo voltou.

### Cuidado com `git reset --hard`

Ele apaga, sem perguntar, tudo o que você não salvou em commit. Também pode tirar da sua branch commits que ainda não foram enviados. Para desistir de um merge, use `git merge --abort`; para guardar alterações, use `git stash -u`.

## Como enviar alterações

```bat
cd /d %USERPROFILE%\Documents\HackLab
git switch dev
git fetch origin --prune
git pull --ff-only
git switch -c feature/nome-curto
```

Desenvolva, [atualize com a `dev`](#atualizar-sua-branch-com-a-dev) e rode os testes. Depois, envie a branch:

```bat
git add .
git status
git commit -m "feat: descrição curta"
git push -u origin feature/nome-curto
```

No `git status`, confira que nenhum `.env` aparece.

### Levar para a dev

1. No GitHub, abra um Pull Request da sua branch para a `dev`.
2. Espere os três checks do CI. Se algum falhar, corrija na sua branch e envie de novo.
3. Com tudo verde, clique em **Create a merge commit**. Você mesmo pode fazer o merge: não precisa da aprovação de ninguém.

Não quer esperar? Clique em **Enable auto-merge**, e o GitHub faz o merge quando o CI passar.

## Como publicar

Qualquer integrante com acesso de escrita pode publicar:

1. Veja se há mudança no banco:
   ```bash
   git fetch origin
   git diff --name-only origin/main origin/dev -- back/database/migrations
   ```
   **Se aparecer algum arquivo, pare** e siga [Publicar com migration](hacklab_docs/docs/infraestrutura.md#publicar-com-migration) antes do merge. Sem isso, o sistema pode ficar fora do ar.
2. Abra um Pull Request da `dev` para a `main`.
3. Com os três checks verdes, faça o merge com **Create a merge commit**, nunca squash.
4. Espere o deploy e teste em https://hacklab-senac.netlify.app: entre com a sua conta e abra as telas que mudaram.

Deu problema? Veja [Publicação e recuperação](hacklab_docs/docs/infraestrutura.md#71-publicação-e-recuperação).

> Em 15/12/2026, a publicação automática do Netlify e do Render está desligada. Até ser religada, o merge na `main` não muda o site.

## Documentação

- [Instalação detalhada no Senac](hacklab_docs/docs/instalacao-senac.md): verificações, permissões do MySQL, TI, solução de problemas
- [Instalação alternativa](hacklab_docs/docs/instalacao-alternativa.md): computador sem o MySQL do Senac
- [CLAUDE.md](CLAUDE.md): regras do projeto, branches e integração
- [Documentação técnica](hacklab_docs/README.md): arquitetura, regras de negócio, banco, Even3, infraestrutura e plano
