<template>
  <div class="hal8-chat">
    <!-- Chat container -->
    <div class="chat-container">
      <!-- Loading state -->
      <div v-if="isLoading" class="loading-indicator">
        <div class="loading-spinner"></div>
        <div class="loading-text">Initializing HAL8 interface...</div>
      </div>
      
      <!-- Chat messages -->
      <div ref="messagesContainer" class="messages">
        <div v-for="message in messages" :key="message.id" 
             class="message" :class="{ 'user-message': message.isUser, 'hal8-message': !message.isUser }">
          <div class="message-header">
            <div class="timestamp">{{ message.timestamp }}</div>
            <div class="location">{{ message.location }}</div>
          </div>
          
          <div class="message-content">
            <!-- User message -->
            <div v-if="message.isUser" class="content user-content">
              {{ message.content }}
            </div>
            
            <!-- HAL8 response -->
            <div v-else class="content hal8-content">
              <!-- If message is currently typing -->
              <div v-if="isCurrentlyTyping(message.id)" v-html="formatHal8Content(currentTypingMessage.displayedContent)"></div>
              <!-- If typing has finished -->
              <div v-else-if="message.typedContent" v-html="formatHal8Content(message.typedContent)"></div>
              <!-- Fallback -->
              <div v-else v-html="formatHal8Content(message.content)"></div>
              
              <!-- Typing cursor -->
              <span v-if="isCurrentlyTyping(message.id)" class="cursor"></span>
            </div>
          </div>
        </div>
        
        <!-- Empty state -->
        <div v-if="messages.length === 0 && !isLoading" class="empty-state">
          <div class="empty-icon">
            <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"></circle>
              <line x1="12" y1="16" x2="12" y2="12"></line>
              <line x1="12" y1="8" x2="12.01" y2="8"></line>
            </svg>
          </div>
          <div class="empty-title">HAL8 Online</div>
          <div class="empty-text">Ask HAL8 anything about Apex Fusion...</div>
        </div>
      </div>
      
      <!-- Input area -->
      <div class="input-area">
        <textarea 
          v-model="messageText" 
          class="message-input" 
          placeholder="Ask HAL8 a question..."
          @keydown.enter.prevent="sendMessage"
        ></textarea>
        <button @click="sendMessage" class="send-button" :disabled="!messageText.trim() || isLoading">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="22" y1="2" x2="11" y2="13"></line>
            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
          </svg>
        </button>
      </div>
      
      <!-- Error message -->
      <div v-if="error" class="error-message">
        {{ error }}
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted, watch, nextTick } from 'vue';
import { marked } from 'marked';
import useHal8 from '../../Composables/useHal8';

// Initialize composable
const { 
  messages, 
  messageText, 
  isLoading, 
  error, 
  currentTypingMessage,
  sendMessage: sendHal8Message,
  loadConversation,
  cleanup
} = useHal8();

// Reference to messages container for scrolling
const messagesContainer = ref(null);

// Check if a message is currently being typed
const isCurrentlyTyping = (messageId) => {
  return currentTypingMessage.value && currentTypingMessage.value.id === messageId;
};

// Format HAL8 content with markdown
const formatHal8Content = (content) => {
  if (!content) return '';
  return marked.parse(content);
};

// Handle sending a message
const sendMessage = async () => {
  await sendHal8Message();
  scrollToBottom();
};

// Scroll to the bottom of the chat
const scrollToBottom = () => {
  nextTick(() => {
    if (messagesContainer.value) {
      messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight;
    }
  });
};

// Watch for new messages to scroll to bottom
watch(messages, () => {
  scrollToBottom();
}, { deep: true });

// Setup on mount
onMounted(() => {
  loadConversation();
});

// Cleanup on unmount
onUnmounted(() => {
  cleanup();
});
</script>

<style scoped>
.hal8-chat {
  width: 100%;
  height: 100%;
  display: flex;
  flex-direction: column;
  background-color: #121212;
  border-radius: 8px;
  overflow: hidden;
  font-family: 'Arial', sans-serif;
}

.chat-container {
  display: flex;
  flex-direction: column;
  flex: 1;
  position: relative;
  padding: 20px;
  overflow: hidden;
}

.messages {
  flex: 1;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 15px;
  padding-right: 10px;
  margin-bottom: 15px;
  max-height: 500px;
}

.message {
  padding: 12px;
  border-radius: 8px;
  max-width: 85%;
  animation: fadeIn 0.3s ease-in-out;
}

.user-message {
  align-self: flex-end;
  background-color: rgba(40, 45, 55, 0.8);
  border-right: 3px solid #2a9d8f;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
}

.hal8-message {
  align-self: flex-start;
  background-color: rgba(30, 30, 30, 0.8);
  border-left: 3px solid #e63946;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
}

.message-header {
  display: flex;
  justify-content: space-between;
  margin-bottom: 8px;
  font-size: 12px;
  padding-bottom: 5px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.timestamp {
  color: #e63946;
  font-weight: bold;
  text-shadow: 0 0 5px rgba(230, 57, 70, 0.5);
  font-family: 'Orbitron', sans-serif;
}

.location {
  color: #999;
  font-family: 'Orbitron', sans-serif;
}

.message-content {
  font-size: 14px;
  line-height: 1.5;
  word-wrap: break-word;
}

.content {
  color: #ddd;
  white-space: pre-wrap;
}

.hal8-content {
  color: #3f3;
  font-family: 'Courier New', monospace;
  background-color: rgba(0, 0, 0, 0.3);
  padding: 8px;
  border-radius: 4px;
  box-shadow: inset 0 0 10px rgba(0, 0, 0, 0.5);
  border: 1px solid rgba(63, 255, 63, 0.2);
}

/* Styling for markdown content in HAL8 messages */
.hal8-content :deep(strong) {
  color: #5f5;
  font-weight: bold;
}

.hal8-content :deep(code) {
  background-color: rgba(0, 0, 0, 0.3);
  padding: 2px 4px;
  border-radius: 3px;
  font-family: monospace;
}

.hal8-content :deep(pre) {
  background-color: rgba(0, 0, 0, 0.3);
  padding: 10px;
  border-radius: 5px;
  overflow-x: auto;
  margin: 10px 0;
}

.hal8-content :deep(ul), .hal8-content :deep(ol) {
  padding-left: 20px;
}

.hal8-content :deep(h1), .hal8-content :deep(h2), .hal8-content :deep(h3) {
  color: #2a9d8f;
  margin-top: 10px;
  margin-bottom: 5px;
}

.hal8-content :deep(a) {
  color: #e63946;
  text-decoration: underline;
}

.input-area {
  display: flex;
  gap: 10px;
  padding: 10px 0;
  background-color: #121212;
  width: 100%;
}

.message-input {
  flex: 1;
  min-height: 60px;
  padding: 10px;
  background-color: #1a1a1a;
  border: 1px solid #333;
  border-radius: 5px;
  color: #ddd;
  font-size: 14px;
  resize: none;
}

.send-button {
  width: 60px;
  height: 60px;
  background-color: #e63946;
  border: none;
  border-radius: 5px;
  color: white;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: background-color 0.2s;
}

.send-button:hover {
  background-color: #c1121f;
}

.send-button:disabled {
  background-color: #555;
  cursor: not-allowed;
}

.loading-indicator {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  height: 100%;
  gap: 15px;
}

.loading-spinner {
  width: 40px;
  height: 40px;
  border: 3px solid rgba(230, 57, 70, 0.3);
  border-radius: 50%;
  border-top-color: #e63946;
  animation: spin 1s linear infinite;
}

.loading-text {
  color: #999;
  font-style: italic;
}

.error-message {
  background-color: rgba(230, 57, 70, 0.2);
  color: #e63946;
  padding: 10px;
  border-radius: 5px;
  margin-top: 10px;
  font-size: 14px;
  text-align: center;
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  height: 100%;
  color: #555;
  text-align: center;
  padding: 40px 0;
}

.empty-icon {
  margin-bottom: 15px;
  opacity: 0.5;
}

.empty-title {
  font-size: 18px;
  font-weight: bold;
  color: #e63946;
  margin-bottom: 10px;
}

.empty-text {
  font-size: 14px;
  max-width: 300px;
}

/* Terminal cursor animation */
@keyframes blink {
  0%, 100% { opacity: 1; }
  50% { opacity: 0; }
}

.cursor {
  display: inline-block;
  width: 8px;
  height: 16px;
  background-color: #3f3;
  margin-left: 4px;
  animation: blink 1s step-end infinite;
  vertical-align: middle;
}

@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: translateY(0); }
}

/* Scrollbar styling */
.messages::-webkit-scrollbar {
  width: 8px;
}

.messages::-webkit-scrollbar-track {
  background: #121212;
  border-radius: 4px;
}

.messages::-webkit-scrollbar-thumb {
  background-color: #444;
  border-radius: 4px;
  border: 2px solid #121212;
}

/* For keyboard accessibility */
.message-input:focus, .send-button:focus {
  outline: none;
  box-shadow: 0 0 0 2px rgba(230, 57, 70, 0.5);
}

.user-content {
  color: #ddd;
  white-space: pre-wrap;
  font-family: 'Arial', sans-serif;
  font-weight: 500;
  background-color: rgba(25, 35, 45, 0.3);
  padding: 8px;
  border-radius: 4px;
}
</style> 