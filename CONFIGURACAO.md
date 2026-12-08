# Configuração — chloeyscience.cc.cd

Este repositório é um servidor privado do tipo VoidRev (PHP). Abaixo está o que foi
configurado e o que ainda precisa ser feito no servidor para colocar o site no ar em
`https://chloeyscience.cc.cd/`.

## 1. Domínio

Todo o código foi apontado para um único domínio:

- `*.voidrev.us` (www, assetdelivery, auth, games, thumbnails, …) → `https://chloeyscience.cc.cd`
- cookies de sessão (`.ROBLOSECURITY`, `password`, etc.) → domínio `.chloeyscience.cc.cd`
- URLs dentro dos settings do RCC/client (`application.php`, `rcc.php`, `studio.php`, `SOAP.php`)
  → `chloeyscience.cc.cd`

Os antigos subdomínios foram dobrados no domínio principal (não é preciso DNS wildcard nem
certificado wildcard). Os serviços continuam respondendo pelos mesmos caminhos que já existem
no repositório: `/v1/...`, `/apis/...`, `/games/...`, `/catalog/...`, `/thumbnails/...`, etc.

Para conferir que não sobrou nada:

```bash
grep -rn "voidrev.us" . --exclude-dir=.git
```

## 2. AssetDelivery (renderização de assets)

O endpoint de asset delivery estava incompleto: `/v1/asset/`, `/asset/` e o
`Roblox.EnvironmentUrls.assetDeliveryApi` apontavam para `Asset/index.php`, que **não existia**
no repositório. Isso foi criado:

- `Asset/index.php` — renderer: procura o arquivo em `asset/assets/<id>` e `Asset/assets/<id>`;
  se não achar, consulta a tabela `library` (`realfileid`/`fileid`); devolve o blob com
  `Content-Type` correto (png, jpeg, mp3, wav, ogg, xml/rbxmx, octet-stream), `ETag`,
  `Cache-Control` de 1 ano, `304` para `If-None-Match` e `404` para id inexistente.
- `asset/index.php` — alias de `/asset/` (usado pelas páginas em `/asset/?id=...`).
- `v1/asset/index.php` — já existia e agora resolve de verdade (usa o mesmo renderer).
- `.htaccess` na raiz — caminhos bonitos `/asset/<id>`, `/v1/asset/<id>`, hashes de thumbnail
  na raiz e HTTPS forçado.
- `asset/assets/.htaccess` — impede download direto dos blobs (igual ao `Asset/assets`).

O RCC também passa a buscar assets em `https://chloeyscience.cc.cd/asset/?id=<id>`
(veja `SOAP.php`), então thumbnails e jogos carregam pelo mesmo servidor.

Testes que você pode rodar depois de subir:

```bash
curl -I "https://chloeyscience.cc.cd/asset/?id=1002"
curl -I "https://chloeyscience.cc.cd/v1/asset/?id=1002"
curl -I "https://chloeyscience.cc.cd/asset/1002"
```

O esperado é `200` com `Content-Type: audio/mpeg` (o arquivo 1002 do repositório é um MP3).

## 3. Caminhos Windows removidos

O código original rodava em WAMP (`C:\wamp64\www`). Trocado por caminhos relativos/automáticos:

- `config/database.php` — `DOCUMENT_ROOT` é detectado (não é mais `C:/wamp64/www/`).
- `config/main.php` — chamadas de `execInBackground` usam `DOCUMENT_ROOT`.
- `model-thumbnails.php`, `place-thumbnails.php` — usam `dirname(__FILE__)`.

Ainda dependem de Windows (RCC/`exec`, `netstat | find`) as rotinas de geração de thumbnail em
`SOAP.php`; elas só funcionam onde o RCCService.exe estiver instalado.

## 4. Banco de dados

`config/database.php` agora lê variáveis de ambiente (com fallback):

| Variável      | Padrão      |
| ------------- | ----------- |
| `DB_HOST`     | `127.0.0.1` |
| `DB_USER`     | `root`      |
| `DB_PASSWORD` | vazio       |
| `DB_NAME`     | `limbodb`   |

O schema (`users`, `library`, `games`, `jobs`, `owneditems`, `chats`, …) **não está neste
repositório**. Sem importar o dump do banco, o site responde
`uh oh database problems`. Exporte o banco da instalação original e importe com:

```bash
mysql -u USUARIO -p limbodb < limbodb.sql
```

## 5. Requisitos do servidor

- PHP 8.1+ com `pdo_mysql`, `curl`, `soap`, `gd`, `mbstring`
- Apache com `mod_rewrite` e `AllowOverride All` (para os `.htaccess`)
- MySQL/MariaDB
- HTTPS válido para `chloeyscience.cc.cd` (o `global.php` e o `.htaccess` forçam https)

Se usar nginx em vez de Apache, os `.htaccess` são ignorados; nesse caso replique as regras:
`/asset/<id>` → `/asset/?id=<id>`, `/v1/asset/<id>` → `/v1/asset/?id=<id>`,
bloqueio de `asset/assets` e `Asset/assets`, e `index.php` como índice.

## Arquivos grandes que não vão para o GitHub

Esta exportação não inclui os pacotes do cliente e mídias pesadas
(`*.zip`, `*.exe`, `*.mp4`, `*.mp3`, `*.7z`, `*.rar`, `*.dll`, `*.phar`, ~793 MB),
porque passam do limite prático do GitHub. Eles continuam no servidor de origem e
precisam ser copiados para o host separadamente (FTP/SSH/painel), nos mesmos
caminhos: `version-*/`, `setup.voidrev.us/`, `Tape.mp4`, `xpmusic.mp3`, `composer.phar`.

Sem esses arquivos o site abre e o AssetDelivery funciona, mas o download do
cliente (`/setup.voidrev.us/...`, `version-*.zip`) retorna 404.
