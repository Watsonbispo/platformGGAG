/**
 * Cliente WebSocket para notificações em tempo real
 */
class WebSocketClient {
    constructor() {
        this.ws = null;
        this.reconnectAttempts = 0;
        this.maxReconnectAttempts = 10;
        this.reconnectDelay = 3000;
        this.isAuthenticated = false;
        this.listeners = {};
        this.userId = null;
        this.guildId = null;
    }

    connect(userId, guildId, token) {
        if (this.ws && this.ws.readyState === WebSocket.OPEN) {
            return; // Já conectado
        }

        this.userId = userId;
        this.guildId = guildId;

        // Determina a URL do WebSocket baseada na URL atual
        const wsProtocol = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
        const wsHost = window.location.hostname;
        const wsPort = window.location.port ? `:${window.location.port === '8000' ? '8080' : window.location.port}` : '';
        const wsUrl = `${wsProtocol}//${wsHost}${wsPort}/ws`;

        try {
            this.ws = new WebSocket(wsUrl);

            this.ws.onopen = () => {
                console.log('WebSocket conectado');
                this.reconnectAttempts = 0;
                this.authenticate(userId, guildId, token);
            };

            this.ws.onmessage = (event) => {
                try {
                    const data = JSON.parse(event.data);
                    this.handleMessage(data);
                } catch (e) {
                    console.error('Erro ao processar mensagem WebSocket:', e);
                }
            };

            this.ws.onerror = (error) => {
                console.error('Erro WebSocket:', error);
            };

            this.ws.onclose = () => {
                console.log('WebSocket desconectado');
                this.isAuthenticated = false;
                this.attemptReconnect(userId, guildId, token);
            };
        } catch (e) {
            console.error('Erro ao conectar WebSocket:', e);
            this.attemptReconnect(userId, guildId, token);
        }
    }

    authenticate(userId, guildId, token) {
        if (this.ws && this.ws.readyState === WebSocket.OPEN) {
            this.ws.send(JSON.stringify({
                type: 'auth',
                user_id: userId,
                guild_id: guildId,
                token: token || 'session_token' // Em produção, usar token real
            }));
        }
    }

    handleMessage(data) {
        switch (data.type) {
            case 'auth_success':
                this.isAuthenticated = true;
                console.log('Autenticado no WebSocket');
                this.startPing(); // Inicia ping periódico
                this.emit('authenticated', data);
                break;

            case 'auth_error':
                console.error('Erro de autenticação WebSocket:', data.message);
                this.emit('auth_error', data);
                break;

            case 'notification':
                this.emit('notification', data.data);
                this.handleNotification(data.data);
                break;

            case 'user_status':
                this.emit('user_status', data);
                this.handleUserStatus(data);
                break;

            case 'pong':
                // Resposta ao ping
                break;

            default:
                console.log('Mensagem WebSocket desconhecida:', data);
        }
    }

    handleNotification(notification) {
        // Atualiza contador de notificações
        this.updateNotificationCount();
        
        // Mostra notificação toast
        this.showNotificationToast(notification);
        
        // Atualiza lista de notificações se estiver na página
        if (window.location.pathname.includes('/notifications')) {
            this.refreshNotificationsList();
        }
        
        // Se for um novo aviso, atualiza o quadro de avisos
        if (notification.announcement_id) {
            this.refreshAnnouncements();
        }
        
        // Se for um novo evento, atualiza a lista de eventos
        if (notification.event_id) {
            this.refreshEvents();
        }
    }
    
    refreshAnnouncements() {
        // Dispara evento customizado para atualizar avisos
        window.dispatchEvent(new CustomEvent('announcement-updated'));
    }
    
    refreshEvents() {
        // Dispara evento customizado para atualizar eventos
        window.dispatchEvent(new CustomEvent('event-updated'));
    }

    handleUserStatus(data) {
        // Atualiza status do usuário na interface
        const statusElement = document.querySelector(`[data-user-id="${data.user_id}"] .user-status`);
        if (statusElement) {
            statusElement.className = `user-status ${data.status}`;
            statusElement.textContent = data.status === 'online' ? '🟢 Online' : '⚫ Offline';
        }
    }

    updateNotificationCount() {
        const countElements = document.querySelectorAll('.notification-count, [data-notification-count]');
        countElements.forEach(el => {
            const current = parseInt(el.textContent) || 0;
            el.textContent = current + 1;
            el.style.display = 'block';
        });
    }

    showNotificationToast(notification) {
        // Cria toast notification
        const toast = document.createElement('div');
        toast.className = 'fixed top-4 right-4 bg-gray-800 border border-gray-700 rounded-lg p-4 shadow-xl z-50 max-w-md animate-slide-in';
        toast.style.animation = 'slideIn 0.3s ease-out';
        
        const typeColors = {
            'success': 'bg-green-900 text-green-200',
            'error': 'bg-red-900 text-red-200',
            'warning': 'bg-yellow-900 text-yellow-200',
            'event': 'bg-purple-900 text-purple-200',
            'info': 'bg-blue-900 text-blue-200'
        };

        toast.innerHTML = `
            <div class="flex items-start gap-3">
                <div class="flex-1">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="px-2 py-1 rounded text-xs font-semibold ${typeColors[notification.type] || typeColors.info}">
                            ${notification.type || 'Info'}
                        </span>
                        <span class="text-xs text-gray-400">Agora</span>
                    </div>
                    <h4 class="font-semibold text-white mb-1">${notification.title || 'Nova notificação'}</h4>
                    <p class="text-sm text-gray-300">${notification.message || ''}</p>
                </div>
                <button onclick="this.parentElement.parentElement.remove()" class="text-gray-400 hover:text-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
        `;

        document.body.appendChild(toast);

        // Remove após 5 segundos
        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease-out';
            setTimeout(() => toast.remove(), 300);
        }, 5000);
    }

    refreshNotificationsList() {
        // Recarrega a lista de notificações
        if (window.location.pathname.includes('/notifications')) {
            window.location.reload();
        }
    }

    on(event, callback) {
        if (!this.listeners[event]) {
            this.listeners[event] = [];
        }
        this.listeners[event].push(callback);
    }

    emit(event, data) {
        if (this.listeners[event]) {
            this.listeners[event].forEach(callback => callback(data));
        }
    }

    attemptReconnect(userId, guildId, token) {
        if (this.reconnectAttempts < this.maxReconnectAttempts) {
            this.reconnectAttempts++;
            setTimeout(() => {
                console.log(`Tentando reconectar WebSocket (${this.reconnectAttempts}/${this.maxReconnectAttempts})...`);
                this.connect(userId, guildId, token);
            }, this.reconnectDelay);
        } else {
            console.error('Máximo de tentativas de reconexão atingido');
        }
    }

    disconnect() {
        this.stopPing();
        if (this.ws) {
            this.ws.close();
            this.ws = null;
        }
        this.isAuthenticated = false;
    }

    send(data) {
        if (this.ws && this.ws.readyState === WebSocket.OPEN && this.isAuthenticated) {
            this.ws.send(JSON.stringify(data));
            return true;
        }
        return false;
    }
    
    // Envia ping periódico para manter conexão viva
    startPing() {
        if (this.pingInterval) {
            clearInterval(this.pingInterval);
        }
        this.pingInterval = setInterval(() => {
            if (this.ws && this.ws.readyState === WebSocket.OPEN) {
                this.send({ type: 'ping' });
            }
        }, 30000); // A cada 30 segundos
    }
    
    stopPing() {
        if (this.pingInterval) {
            clearInterval(this.pingInterval);
            this.pingInterval = null;
        }
    }
}

// Instância global
window.wsClient = new WebSocketClient();

// Adiciona estilos para animação
if (!document.getElementById('websocket-styles')) {
    const style = document.createElement('style');
    style.id = 'websocket-styles';
    style.textContent = `
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
    `;
    document.head.appendChild(style);
}

