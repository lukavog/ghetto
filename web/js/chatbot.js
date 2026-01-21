/**
 * ChatBot Client-Side Implementation
 * Handles UI interactions, messaging, and SSE streaming
 */
class ChatBotClient {
    constructor(config) {
        this.config = config;
        this.messages = [];
        this.sessionId = config.sessionId || this.generateSessionId();
        this.isOpen = false;
        this.isLoading = false;
        this.widgetElement = null;

        this.init();
    }

    /**
     * Initialize the chatbot client
     */
    init() {
        // Find widget element
        this.widgetElement = document.getElementById('chatbot-widget-' + this.config.id);
        if (!this.widgetElement) {
            console.warn('ChatBot widget element not found');
            return;
        }

        this.bindEvents();

        // Show welcome message if configured
        if (this.config.welcomeMessage) {
            setTimeout(() => {
                this.addMessage('assistant', this.config.welcomeMessage);
            }, 500);
        }

        // Auto-open for embedded and fullpage modes
        if (this.config.displayType === 'embedded' || this.config.displayType === 'fullpage') {
            this.isOpen = true;
        }
    }

    /**
     * Bind event listeners
     */
    bindEvents() {
        // Toggle button (floating mode)
        const toggleBtn = this.widgetElement.querySelector('.chatbot-toggle');
        if (toggleBtn) {
            toggleBtn.addEventListener('click', () => this.toggle());
        }

        // Close button
        const closeBtn = this.widgetElement.querySelector('.chatbot-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', () => this.close());
        }

        // Send button
        const sendBtn = this.widgetElement.querySelector('.chatbot-send');
        if (sendBtn) {
            sendBtn.addEventListener('click', () => this.sendMessage());
        }

        // Reset button
        const resetBtn = this.widgetElement.querySelector('.chatbot-reset');
        if (resetBtn) {
            resetBtn.addEventListener('click', () => this.reset());
        }

        // Input field - Enter key
        const input = this.widgetElement.querySelector('.chatbot-input');
        if (input) {
            input.addEventListener('keydown', (e) => {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    this.sendMessage();
                }
            });

            // Auto-resize textarea
            input.addEventListener('input', () => {
                input.style.height = 'auto';
                input.style.height = Math.min(input.scrollHeight, 120) + 'px';
            });
        }
    }

    /**
     * Toggle chat open/closed
     */
    toggle() {
        this.isOpen = !this.isOpen;
        const container = this.widgetElement.querySelector('.chatbot-container');
        if (container) {
            container.classList.toggle('open', this.isOpen);
        }
        this.widgetElement.classList.toggle('open', this.isOpen);

        // Focus input when opened
        if (this.isOpen) {
            const input = this.widgetElement.querySelector('.chatbot-input');
            if (input) {
                setTimeout(() => input.focus(), 300);
            }
        }
    }

    /**
     * Close chat
     */
    close() {
        this.isOpen = false;
        const container = this.widgetElement.querySelector('.chatbot-container');
        if (container) {
            container.classList.remove('open');
        }
        this.widgetElement.classList.remove('open');
    }

    /**
     * Reset conversation
     */
    reset() {
        this.messages = [];
        const messagesContainer = this.widgetElement.querySelector('.chatbot-messages');
        if (messagesContainer) {
            messagesContainer.innerHTML = '';
        }

        // Show welcome message again
        if (this.config.welcomeMessage) {
            this.addMessage('assistant', this.config.welcomeMessage);
        }
    }

    /**
     * Send a message
     */
    async sendMessage() {
        const input = this.widgetElement.querySelector('.chatbot-input');
        if (!input) return;

        const message = input.value.trim();
        if (!message || this.isLoading) return;

        // Add user message to UI
        this.addMessage('user', message);
        input.value = '';
        input.style.height = 'auto';

        // Show loading state
        this.isLoading = true;
        this.showLoading();

        // Build conversation history (last 10 messages)
        const history = this.messages.slice(-10).map(m => ({
            role: m.role,
            content: m.content
        }));

        // Send message
        if (this.config.streaming) {
            await this.sendStreaming(message, history);
        } else {
            await this.sendNonStreaming(message, history);
        }

        this.isLoading = false;
        this.hideLoading();
    }

    /**
     * Send message with non-streaming response
     */
    async sendNonStreaming(message, history) {
        try {
            const response = await fetch(this.config.endpoints.send, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    chatbot_id: this.config.id,
                    message: message,
                    history: history,
                    session_id: this.sessionId
                })
            });

            const data = await response.json();

            if (data.error) {
                this.addMessage('assistant', 'Error: ' + data.error, true);
            } else if (data.content) {
                this.addMessage('assistant', data.content);
            }
        } catch (error) {
            console.error('ChatBot send error:', error);
            this.addMessage('assistant', 'Sorry, something went wrong. Please try again.', true);
        }
    }

    /**
     * Send message with streaming response (SSE)
     */
    async sendStreaming(message, history) {
        try {
            const url = new URL(this.config.endpoints.stream, window.location.origin);
            url.searchParams.set('chatbot_id', this.config.id);
            url.searchParams.set('message', message);
            url.searchParams.set('history', JSON.stringify(history));
            url.searchParams.set('session_id', this.sessionId);

            const eventSource = new EventSource(url);
            let fullContent = '';
            const messageId = this.addMessage('assistant', '', false, true);

            eventSource.onmessage = (event) => {
                if (event.data === '[DONE]') {
                    eventSource.close();
                    // Finalize the message
                    const messageEl = this.widgetElement.querySelector('[data-message-id="' + messageId + '"]');
                    if (messageEl) {
                        messageEl.classList.remove('streaming');
                    }
                    return;
                }

                try {
                    const data = JSON.parse(event.data);

                    if (data.error) {
                        this.updateMessage(messageId, 'Error: ' + data.error);
                        eventSource.close();
                        return;
                    }

                    if (data.content) {
                        fullContent += data.content;
                        this.updateMessage(messageId, fullContent);
                    }
                } catch (e) {
                    console.warn('Error parsing SSE data:', e);
                }
            };

            eventSource.onerror = () => {
                eventSource.close();
                if (!fullContent) {
                    this.updateMessage(messageId, 'Sorry, something went wrong. Please try again.');
                }
            };
        } catch (error) {
            console.error('ChatBot streaming error:', error);
            this.addMessage('assistant', 'Sorry, something went wrong. Please try again.', true);
        }
    }

    /**
     * Add a message to the chat
     */
    addMessage(role, content, isError = false, isStreaming = false) {
        const id = Date.now() + '-' + Math.random().toString(36).substr(2, 9);

        // Store in messages array
        this.messages.push({ id, role, content });

        // Create message element
        const messagesContainer = this.widgetElement.querySelector('.chatbot-messages');
        if (!messagesContainer) return id;

        const messageEl = document.createElement('div');
        messageEl.className = 'chatbot-message chatbot-message-' + role;
        messageEl.dataset.messageId = id;

        if (isError) {
            messageEl.classList.add('error');
        }
        if (isStreaming) {
            messageEl.classList.add('streaming');
        }

        const contentEl = document.createElement('div');
        contentEl.className = 'chatbot-message-content';
        contentEl.textContent = content;

        messageEl.appendChild(contentEl);
        messagesContainer.appendChild(messageEl);

        // Scroll to bottom
        this.scrollToBottom();

        return id;
    }

    /**
     * Update a message by ID
     */
    updateMessage(id, content) {
        // Update in array
        const msg = this.messages.find(m => m.id === id);
        if (msg) {
            msg.content = content;
        }

        // Update in DOM
        const messageEl = this.widgetElement.querySelector('[data-message-id="' + id + '"]');
        if (messageEl) {
            const contentEl = messageEl.querySelector('.chatbot-message-content');
            if (contentEl) {
                contentEl.textContent = content;
            }
        }

        // Scroll to bottom
        this.scrollToBottom();
    }

    /**
     * Show loading indicator
     */
    showLoading() {
        const loading = this.widgetElement.querySelector('.chatbot-loading');
        if (loading) {
            loading.classList.add('show');
        }

        const sendBtn = this.widgetElement.querySelector('.chatbot-send');
        if (sendBtn) {
            sendBtn.disabled = true;
        }
    }

    /**
     * Hide loading indicator
     */
    hideLoading() {
        const loading = this.widgetElement.querySelector('.chatbot-loading');
        if (loading) {
            loading.classList.remove('show');
        }

        const sendBtn = this.widgetElement.querySelector('.chatbot-send');
        if (sendBtn) {
            sendBtn.disabled = false;
        }
    }

    /**
     * Scroll messages to bottom
     */
    scrollToBottom() {
        const messagesContainer = this.widgetElement.querySelector('.chatbot-messages');
        if (messagesContainer) {
            messagesContainer.scrollTop = messagesContainer.scrollHeight;
        }
    }

    /**
     * Generate session ID
     */
    generateSessionId() {
        return 'cb_' + Math.random().toString(36).substr(2, 9) + '_' + Date.now();
    }

    /**
     * Escape HTML to prevent XSS
     */
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}

// Export for use
if (typeof module !== 'undefined' && module.exports) {
    module.exports = ChatBotClient;
}
