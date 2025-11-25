# 🚀 Configuração WebSocket - Notificações em Tempo Real

## 📋 Visão Geral

O sistema agora possui WebSockets para notificações em tempo real, permitindo que:
- **Status online/offline** seja atualizado instantaneamente
- **Novos avisos** sejam notificados imediatamente quando o líder criar
- **Novos eventos** sejam notificados quando publicados
- **Notificações** apareçam em tempo real sem recarregar a página

## 🔧 Instalação

### 1. Instalar Dependências

```bash
docker exec cold_blood_app composer install
```

Isso instalará o `cboden/ratchet` necessário para o servidor WebSocket.

### 2. Configurar Variáveis de Ambiente

Adicione ao `.env`:

```env
WEBSOCKET_HOST=0.0.0.0
WEBSOCKET_PORT=8080
WEBSOCKET_URL=ws://localhost:8080
```

### 3. Iniciar Servidor WebSocket

O servidor WebSocket já está configurado no Supervisor para iniciar automaticamente.

Para iniciar manualmente:

```bash
docker exec cold_blood_app php /var/www/html/websocket-server.php
```

## 🏗️ Arquitetura

### Componentes

1. **WebSocketServer** (`app/Services/WebSocketServer.php`)
   - Gerencia conexões WebSocket
   - Processa autenticação de usuários
   - Envia mensagens para guildas/usuários
   - Processa fila de mensagens

2. **WebSocketClient** (`app/Services/WebSocketClient.php`)
   - Cliente PHP para enviar mensagens ao servidor
   - Usa sistema de fila baseado em arquivo JSON
   - Métodos: `notifyGuild()`, `notifyUser()`, `updateUserStatus()`

3. **websocket-client.js** (`public/js/websocket-client.js`)
   - Cliente JavaScript para conectar ao WebSocket
   - Gerencia reconexão automática
   - Exibe notificações toast
   - Atualiza interface em tempo real

### Fluxo de Notificação

1. **Admin cria aviso/evento** → `AdminController` chama `WebSocketClient::notifyGuild()`
2. **WebSocketClient** escreve mensagem na fila (`storage/websocket_queue.json`)
3. **WebSocketServer** lê a fila a cada 1 segundo
4. **WebSocketServer** envia mensagem para todos os membros conectados da guilda
5. **Cliente JavaScript** recebe mensagem e atualiza interface

## 📡 Eventos Suportados

### Notificações
- `notification` - Nova notificação (avisos, eventos, etc)
- `user_status` - Mudança de status online/offline

### Tipos de Notificação
- `info` - Informação geral
- `event` - Novo evento publicado
- `warning` - Aviso importante
- `success` - Sucesso
- `error` - Erro

## 🔄 Status Online/Offline

O sistema rastreia automaticamente:
- **Online**: Quando usuário conecta ao WebSocket
- **Offline**: Quando usuário desconecta ou fecha a página

## 🚢 Deploy em Produção

### 1. Configurar Nginx

O nginx já está configurado com proxy para WebSocket em `/ws`.

### 2. Configurar Supervisor

O supervisor já está configurado para rodar o servidor WebSocket automaticamente.

### 3. Variáveis de Ambiente em Produção

```env
WEBSOCKET_HOST=0.0.0.0
WEBSOCKET_PORT=8080
WEBSOCKET_URL=wss://seu-dominio.com  # Use wss:// para HTTPS
```

### 4. Firewall

Certifique-se de que a porta 8080 está aberta (ou a porta configurada).

### 5. SSL/HTTPS

Para produção com HTTPS, use `wss://` (WebSocket Secure) e configure certificado SSL.

## 🐛 Troubleshooting

### Servidor WebSocket não inicia
- Verifique logs: `docker exec cold_blood_app tail -f /var/log/websocket.out.log`
- Verifique se a porta 8080 está disponível
- Verifique permissões do arquivo `websocket-server.php`

### Cliente não conecta
- Verifique console do navegador (F12)
- Verifique se o servidor está rodando
- Verifique URL do WebSocket no JavaScript

### Notificações não chegam
- Verifique se `storage/websocket_queue.json` está sendo criado
- Verifique permissões de escrita em `storage/`
- Verifique logs do servidor WebSocket

## 📝 Notas

- O sistema usa fila baseada em arquivo para comunicação assíncrona
- Em produção, considere usar Redis pub/sub para melhor performance
- O servidor WebSocket processa a fila a cada 1 segundo
- Mensagens antigas (>60s) são ignoradas automaticamente

