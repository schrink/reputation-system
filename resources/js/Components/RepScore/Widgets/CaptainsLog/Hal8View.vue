<template>
  <div class="hal8-view">
    <div ref="logContainer" class="log-entries" @scroll="handleScroll">
      <!-- Loading indicator -->
      <div v-if="isLoadingMore" class="loading-indicator">
        <div class="loading-spinner"></div>
        <span>Loading previous interactions...</span>
      </div>
      
      <!-- Display HAL8 interactions (each entry represents one Q&A pair) -->
      <div v-for="entry in filteredEntries" :key="entry.id" class="interaction-entry">

        <!-- User's question to HAL8 (Always show this part if original_content exists) -->
        <div v-if="entry.original_content" class="log-entry user-message" :class="{ 'is-sending': entry.isSending, 'has-error': entry.error }">
          <div class="log-entry-header">
            <div class="timestamp">{{ entry.timestamp }}</div>
            <div class="location">
              USER QUERY
              <span v-if="entry.isSending" class="sending-indicator">(Sending...)</span>
              <span v-if="entry.error" class="error-indicator">({{ entry.error || 'Failed' }})</span>
            </div>
          </div>
          <div class="log-content">{{ entry.original_content }}</div>
        </div>
        
        <!-- HAL8 response (Show if translated_content exists AND it's not still in the sending state) -->
        <div v-if="entry.translated_content && !entry.isSending" class="log-entry hal8-message">
          <div class="log-entry-header">
             <div class="timestamp">{{ entry.timestamp }}</div> <!-- Or a separate response timestamp if available -->
            <div class="location">HAL8 COMPUTER</div>
          </div>
          
          <!-- HAL8 response with typing effect -->
          <div class="hal8-response-content">
            <!-- If currently typing this message -->
            <div v-if="isCurrentlyTyping(entry.id)" class="log-content typing-effect" v-html="currentTypingMessage.displayedContent">
            </div>
            <!-- If has typed content (completed typing) -->
            <div v-else-if="entry.typedContent" class="log-content hal8-response" v-html="formattedContent(entry.typedContent)">
            </div>
            <!-- Fallback to final translated content -->
            <div v-else class="log-content hal8-response" v-html="formattedContent(entry.translated_content)">
            </div>
            <!-- Active typing cursor -->
            <div v-if="isCurrentlyTyping(entry.id)" class="cursor"></div>
          </div>
          
          <!-- Action buttons -->
          <div class="log-entry-actions">
            <button @click="$emit('toggle-reply', entry)" class="reply-button">
              <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="15 17 20 12 15 7"></polyline>
                <path d="M4 18v-2a4 4 0 0 1 4-4h12"></path>
              </svg>
              FOLLOW UP
            </button>
          </div>
        </div>
        
        <!-- Placeholder/Indicator while waiting for HAL8 response -->
        <div v-if="entry.isSending && !entry.error" class="log-entry hal8-message waiting-response">
           <div class="log-entry-header">
             <div class="timestamp">{{ entry.timestamp }}</div>
             <div class="location">HAL8 COMPUTER</div>
           </div>
           <div class="waiting-indicator">
             <div class="loading-spinner small"></div>
             <span>Processing query...</span>
           </div>
        </div>

      </div>
      
      <!-- Empty state message -->
      <div v-if="filteredEntries.length === 0 && !isLoadingMore" class="empty-state">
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
import { ref, computed, onMounted, toRefs, nextTick, watch } from 'vue';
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
  // We need all HAL8 conversation messages including responses
  const filtered = entries.value.filter(entry => entry.type === 'hal8');
  console.log('Filtered HAL8 entries:', filtered); // Debug log
  return filtered;
});

// Check if a message is currently being typed
const isCurrentlyTyping = (messageId) => {
  return currentTypingMessage.value && currentTypingMessage.value.id === messageId;
};

// Format HAL8 messages with markdown
const formattedContent = (content) => {
  if (!content) return '';
  try {
    // Make sure to properly process the full markdown content
    return marked.parse(content);
  } catch (error) {
    console.error('Error parsing markdown:', error);
    return content; // Fallback to raw content if parsing fails
  }
};

const { scrollToBottom } = useChatScroll(logContainer);

// Handle scroll for infinite loading
const handleScroll = (e) => {
  // Emit scroll event so parent can handle infinite loading
  emit('log-scroll', e);
};

// Emit events for parent handling
const emit = defineEmits(['toggle-reply', 'log-scroll']);

// Add a mounted hook to force scroll to bottom on initial load
onMounted(() => {
  // Make sure to scroll to bottom on initial mount
  nextTick(() => {
    scrollToBottom();
  });
  
  console.log('All entries:', entries.value); // Debug log all entries
  
  // Check if entries have translated_content
  entries.value.forEach(entry => {
    if (entry.type === 'hal8') {
      console.log(`HAL8 message #${entry.id}:`, {
        original_content: entry.original_content,
        translated_content: entry.translated_content,
        content: entry.content
      });
    }
  });
});

// Add a watcher for filtered entries to ensure scrolling when entries change or tab is switched
watch(() => props.entries, () => {
  nextTick(() => {
    scrollToBottom();
  });
}, { deep: true });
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
  padding: 10px 15px;
  margin-right: -5px;
  scrollbar-width: thin;
  scrollbar-color: #444 #121212;
  display: flex;
  flex-direction: column;
  gap: 16px;
  background: linear-gradient(rgba(18, 18, 24, 0.9), rgba(12, 12, 20, 0.95));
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
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
  width: 94%; /* Increased width */
  align-self: flex-start;
  transition: all 0.3s ease;
}

.log-entry:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.4);
}

/* User messages - right aligned */
.log-entry.user-message {
  background: linear-gradient(to right, rgba(30, 45, 60, 0.85), rgba(25, 35, 55, 0.95));
  border-left: none;
  border-right: 3px solid #2a9d8f;
  border-bottom: 1px solid rgba(42, 157, 143, 0.3);
  align-self: flex-end;
  margin-bottom: 4px;
  box-shadow: 0 3px 10px rgba(0, 0, 0, 0.3);
  display: flex;
  flex-direction: column;
  width: 92%;
  position: relative;
  overflow: hidden;
}

/* Add subtle pulse effect to the user message */
.log-entry.user-message::after {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: radial-gradient(circle at bottom right, rgba(42, 157, 143, 0.1), transparent 70%);
  opacity: 0;
  animation: pulse 4s infinite;
}

@keyframes pulse {
  0%, 100% { opacity: 0; }
  50% { opacity: 1; }
}

.user-message .log-content {
  background-color: rgba(25, 35, 45, 0.5);
  padding: 10px;
  border-radius: 4px;
  font-family: 'Arial', sans-serif;
  font-weight: 400;
  color: #eee;
  letter-spacing: 0.2px;
  line-height: 1.5;
  box-shadow: inset 0 0 10px rgba(0, 0, 0, 0.2);
}

.user-message .timestamp {
  color: #2a9d8f;
  text-shadow: 0 0 5px rgba(42, 157, 143, 0.5);
}

/* HAL8 messages - left aligned */
.log-entry.hal8-message {
  background: linear-gradient(to right, rgba(25, 25, 30, 0.9), rgba(15, 15, 20, 0.8));
  border-left: 3px solid #e63946;
  border-bottom: 1px solid rgba(230, 57, 70, 0.3);
  border-right: none;
  align-self: flex-start;
  margin-top: 0;
  margin-bottom: 20px;
  box-shadow: 0 3px 10px rgba(0, 0, 0, 0.3);
  width: 92%;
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
  background-color: rgba(0, 20, 0, 0.3);
  padding: 10px;
  border-radius: 5px;
  position: relative;
  box-shadow: inset 0 0 15px rgba(0, 60, 0, 0.2);
  border: 1px solid rgba(63, 255, 63, 0.2);
}

/* Style the HAL8 prefix */
.hal8-response :deep(p:first-of-type)::first-line {
  color: #ff5151;
  font-weight: bold;
  text-shadow: 0 0 5px rgba(255, 50, 50, 0.5);
}

/* Add subtle scanlines to HAL8 responses */
.hal8-response::before {
  content: "";
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: linear-gradient(
    to bottom,
    rgba(0, 255, 51, 0.03) 50%,
    rgba(0, 0, 0, 0.03) 50%
  );
  background-size: 100% 4px;
  pointer-events: none;
  opacity: 0.4;
  border-radius: 4px;
}

/* Handle markdown formatting inside HAL8 responses */
.hal8-response :deep(strong) {
  color: #5f5;
  text-shadow: 0 0 3px rgba(85, 255, 85, 0.5);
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
  background-color: rgba(0, 20, 0, 0.3);
  padding: 10px;
  border-radius: 5px;
  position: relative;
  box-shadow: inset 0 0 15px rgba(0, 60, 0, 0.2);
  border: 1px solid rgba(63, 255, 63, 0.2);
}

.cursor {
  display: inline-block;
  width: 10px;
  height: 18px;
  background-color: #3f3;
  animation: blink 1s step-end infinite;
  vertical-align: middle;
  box-shadow: 0 0 8px rgba(63, 255, 63, 0.8);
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
  background: rgba(30, 30, 35, 0.6);
  border: 1px solid rgba(230, 57, 70, 0.3);
  color: #999;
  font-size: 10px;
  cursor: pointer;
  padding: 4px 8px;
  border-radius: 3px;
  transition: all 0.2s;
  font-family: 'Orbitron', sans-serif;
  letter-spacing: 0.5px;
}

.reply-button:hover {
  color: #fff;
  background-color: rgba(230, 57, 70, 0.2);
  border-color: rgba(230, 57, 70, 0.6);
  box-shadow: 0 0 10px rgba(230, 57, 70, 0.3);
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

.hal8-message .log-entry-header {
  border-bottom: 1px solid rgba(230, 57, 70, 0.3);
}

.hal8-message .timestamp {
  color: #e63946;
  text-shadow: 0 0 5px rgba(230, 57, 70, 0.5);
}

.log-entry.user-message.is-sending {
  opacity: 0.8;
  border-right-color: #f4a261;
}

.sending-indicator {
  display: inline-block;
  margin-left: 8px;
}

.log-entry.user-message.has-error {
  border-right-color: #e63946;
  background: linear-gradient(to right, rgba(60, 30, 30, 0.85), rgba(55, 25, 25, 0.95));
  opacity: 0.9;
}

.error-indicator {
  display: inline-block;
  margin-left: 8px;
}

.waiting-response {
  background: rgba(20, 20, 25, 0.5);
  border-left: 3px solid #f4a261;
  min-height: 60px;
  display: flex;
  flex-direction: column;
}

.waiting-indicator {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 15px 0;
  color: #f4a261;
  font-size: 13px;
  font-style: italic;
  flex-grow: 1;
}

.loading-spinner.small {
  width: 14px;
  height: 14px;
  border-width: 2px;
  border-top-color: #f4a261;
}
</style> 