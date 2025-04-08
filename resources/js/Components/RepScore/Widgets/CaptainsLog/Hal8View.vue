<template>
  <div class="hal8-view">
    <div ref="logContainer" class="log-entries" @scroll="handleScroll">
      <!-- Loading indicator -->
      <div v-if="isLoadingMore" class="loading-indicator">
        <div class="loading-spinner"></div>
        <span>Loading previous messages...</span>
      </div>
      
      <!-- Display HAL8 messages -->
      <div v-for="entry in filteredEntries" :key="entry.id" class="log-entry" :class="[entry.priority, entry.sender?.id === user.id ? 'message-sent' : '']">
        <div class="log-entry-header">
          <div class="timestamp">{{ entry.timestamp }}</div>
          <div class="location">{{ entry.location }}</div>
        </div>

        <!-- Display replied to message if exists -->
        <div v-if="entry.reply_to" class="replied-message">
          <div class="replied-header">
            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="9 17 4 12 9 7"></polyline>
              <path d="M20 18v-2a4 4 0 0 0-4-4H4"></path>
            </svg>
            <span>{{ entry.reply_to.sender?.name || 'Unknown' }}</span>
          </div>
          <div class="replied-content">{{ entry.reply_to.translated_content || entry.reply_to.content }}</div>
        </div>

        <!-- User's question to HAL8 -->
        <div v-if="entry.sender?.id === user.id" class="log-content">{{ entry.content }}</div>
        
        <!-- HAL8 response with typing effect -->
        <div v-else>
          <!-- If currently typing this message -->
          <div v-if="isCurrentlyTyping(entry.id)" class="log-content typing-effect" v-html="currentTypingMessage.displayedContent">
          </div>
          <!-- If has typed content (completed typing) -->
          <div v-else-if="entry.typedContent" class="log-content hal8-response" v-html="entry.typedContent">
          </div>
          <!-- Fallback to regular content -->
          <div v-else class="log-content hal8-response" v-html="formattedContent(entry.content)">
          </div>
          <!-- Active typing cursor -->
          <div v-if="isCurrentlyTyping(entry.id)" class="cursor"></div>
        </div>
        
        <!-- Action buttons -->
        <div class="log-entry-actions">
          <button v-if="entry.sender?.id !== user.id" @click="$emit('toggle-reply', entry)" class="reply-button">
            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="15 17 20 12 15 7"></polyline>
              <path d="M4 18v-2a4 4 0 0 1 4-4h12"></path>
            </svg>
            FOLLOW UP
          </button>
        </div>
      </div>
      
      <!-- Empty state message -->
      <div v-if="filteredEntries.length === 0" class="empty-state">
        <div class="empty-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="10"></circle>
            <line x1="12" y1="16" x2="12" y2="12"></line>
            <line x1="12" y1="8" x2="12.01" y2="8"></line>
          </svg>
        </div>
        <div class="empty-message">No HAL8 interactions found.</div>
        <div class="empty-action">Ask HAL8 a question below.</div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, toRefs } from 'vue';
import { useChatScroll } from '../../../../Composables/RepScore/useChatScroll';
import { marked } from 'marked';

const props = defineProps({
  entries: {
    type: Array,
    required: true
  },
  user: {
    type: Object,
    required: true
  },
  currentTypingMessage: {
    type: Object,
    default: null
  },
  isLoadingMore: {
    type: Boolean,
    default: false
  }
});

const { entries, user, currentTypingMessage, isLoadingMore } = toRefs(props);
const logContainer = ref(null);

const filteredEntries = computed(() => {
  return entries.value.filter(entry => entry.type === 'hal8');
});

// Check if a message is currently being typed
const isCurrentlyTyping = (messageId) => {
  return currentTypingMessage.value && currentTypingMessage.value.id === messageId;
};

// Format HAL8 messages with markdown
const formattedContent = (content) => {
  if (!content) return '';
  return marked.parse(content);
};

const { scrollToBottom } = useChatScroll(logContainer);

// Handle scroll for infinite loading
const handleScroll = (e) => {
  // Emit scroll event so parent can handle infinite loading
  emit('log-scroll', e);
};

// Emit events for parent handling
const emit = defineEmits(['toggle-reply', 'log-scroll']);

onMounted(() => {
  scrollToBottom();
});
</script>

<style scoped>
/* HAL8 view specific styles */
.hal8-view {
  position: relative;
  height: 100%;
}

.log-entries {
  height: 400px;
  overflow-y: auto;
  padding-right: 8px;
  margin-right: -5px;
  scrollbar-width: thin;
  scrollbar-color: #444 #121212;
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.log-entries::-webkit-scrollbar {
  width: 8px;
}

.log-entries::-webkit-scrollbar-track {
  background: #121212;
  border-radius: 4px;
}

.log-entries::-webkit-scrollbar-thumb {
  background-color: #444;
  border-radius: 4px;
  border: 2px solid #121212;
}

.log-entry {
  margin-bottom: 15px;
  padding: 12px;
  border-radius: 6px;
  background-color: rgba(30, 30, 30, 0.7);
  border-left: 3px solid #666;
  box-shadow: none;
  max-width: 90%;
  align-self: flex-start;
}

.log-entry.message-sent {
  background-color: rgba(40, 45, 55, 0.7);
  border-left: none;
  border-right: 3px solid #2a9d8f;
  align-self: flex-end;
}

.log-entry.high {
  border-left-color: #e63946;
}

.log-entry.high.message-sent {
  border-right-color: #e63946;
}

.log-entry.medium {
  border-left-color: #f4a261;
}

.log-entry.medium.message-sent {
  border-right-color: #f4a261;
}

.log-entry.low {
  border-left-color: #2a9d8f;
}

.log-entry.low.message-sent {
  border-right-color: #2a9d8f;
}

.log-entry-header {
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

.log-content {
  font-size: 14px;
  color: #ddd;
  line-height: 1.5;
  letter-spacing: 0.3px;
  word-wrap: break-word;
}

.hal8-response {
  color: #3f3;
  font-family: 'Courier New', monospace;
}

/* Handle markdown formatting inside HAL8 responses */
.hal8-response :deep(strong) {
  color: #5f5;
}

.hal8-response :deep(code) {
  background-color: rgba(0, 0, 0, 0.3);
  padding: 2px 4px;
  border-radius: 3px;
  color: #ff5;
}

.hal8-response :deep(pre) {
  background-color: rgba(0, 0, 0, 0.3);
  padding: 8px;
  margin: 8px 0;
  overflow-x: auto;
  border-radius: 3px;
}

.hal8-response :deep(blockquote) {
  border-left: 3px solid #3f3;
  padding-left: 10px;
  margin: 10px 0;
  color: #8f8;
}

.hal8-response :deep(a) {
  color: #5ff;
  text-decoration: underline;
}

.typing-effect {
  font-family: 'Courier New', monospace;
  color: #3f3;
  white-space: pre-wrap;
}

.cursor {
  display: inline-block;
  width: 0.6em;
  height: 1em;
  background-color: #3f3;
  animation: blink 1s step-end infinite;
  vertical-align: text-bottom;
}

@keyframes blink {
  0%, 100% { opacity: 1; }
  50% { opacity: 0; }
}

.log-entry-actions {
  display: flex;
  justify-content: flex-end;
  margin-top: 6px;
}

.reply-button {
  display: flex;
  align-items: center;
  gap: 4px;
  background: transparent;
  border: none;
  color: #666;
  font-size: 10px;
  cursor: pointer;
  padding: 2px 4px;
  border-radius: 3px;
  transition: all 0.2s;
}

.reply-button:hover {
  color: #e63946;
  background-color: rgba(230, 57, 70, 0.1);
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 40px 20px;
  text-align: center;
  color: #666;
}

.empty-icon {
  margin-bottom: 16px;
  color: #444;
}

.empty-message {
  font-size: 16px;
  margin-bottom: 8px;
  font-family: 'Orbitron', sans-serif;
}

.empty-action {
  font-size: 14px;
  font-style: italic;
}

.loading-indicator {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  padding: 10px;
  background-color: rgba(20, 20, 20, 0.8);
  border-radius: 5px;
  margin-bottom: 10px;
  color: #999;
  font-size: 12px;
}

.loading-spinner {
  width: 16px;
  height: 16px;
  border: 2px solid #333;
  border-top-color: #e63946;
  border-radius: 50%;
  animation: spinner 0.8s linear infinite;
}

@keyframes spinner {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}
</style> 