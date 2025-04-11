<template>
  <div class="fleet-view">
    <div ref="logContainer" class="log-entries" @scroll="handleScroll">
      <!-- Loading indicator -->
      <div v-if="isLoadingMore" class="loading-indicator">
        <div class="loading-spinner"></div>
        <span>Loading previous messages...</span>
      </div>
      
      <!-- Display filtered broadcast messages -->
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

        <!-- Message content -->
        <div class="log-content">{{ entry.content }}</div>
        
        <!-- Action buttons -->
        <div class="log-entry-actions">
          <button v-if="entry.sender?.id !== user.id" @click="$emit('toggle-reply', entry)" class="reply-button">
            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="15 17 20 12 15 7"></polyline>
              <path d="M4 18v-2a4 4 0 0 1 4-4h12"></path>
            </svg>
            REPLY
          </button>
        </div>
      </div>
      
      <!-- Empty state message -->
      <div v-if="filteredEntries.length === 0" class="empty-state">
        <div class="empty-icon">
          <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="22" y1="2" x2="11" y2="13"></line>
            <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
          </svg>
        </div>
        <div class="empty-message">No fleet broadcasts found.</div>
        <div class="empty-action">Send a message to the fleet below.</div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, toRefs, watch } from 'vue';
import { useChatScroll } from '../../../../Composables/RepScore/useChatScroll';

const props = defineProps({
  entries: {
    type: Array,
    required: true
  },
  user: {
    type: Object,
    required: true
  },
  isLoadingMore: {
    type: Boolean,
    default: false
  }
});

const { entries, user, isLoadingMore } = toRefs(props);
const logContainer = ref(null);

const filteredEntries = computed(() => {
  return entries.value.filter(entry => entry.type === 'broadcast');
});

const { scrollToBottom } = useChatScroll(logContainer);

// Handle scroll for infinite loading
const handleScroll = (e) => {
  // Emit scroll event so parent can handle infinite loading
  emit('log-scroll', e);
};

// Emit events for parent handling
const emit = defineEmits(['toggle-reply', 'log-scroll']);

// Watch for changes in filtered entries to scroll to bottom
watch(filteredEntries, () => {
  scrollToBottom();
}, { deep: true });

onMounted(() => {
  scrollToBottom();
});
</script>

<style scoped>
/* Fleet view specific styles */
.fleet-view {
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

.replied-message {
  margin: 6px 0 10px;
  padding: 8px 10px;
  background-color: rgba(10, 10, 10, 0.5);
  border-left: 2px solid #666;
  border-radius: 4px;
  font-size: 12px;
  max-height: 80px;
  overflow-y: auto;
}

.replied-header {
  display: flex;
  align-items: center;
  gap: 4px;
  color: #bbb;
  font-size: 11px;
  margin-bottom: 6px;
  font-weight: bold;
}

.replied-content {
  color: #aaa;
  font-style: italic;
  line-height: 1.4;
  overflow: hidden;
  max-height: 60px;
}

.loading-indicator {
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 10px;
  color: #999;
  font-size: 12px;
  gap: 8px;
}

.loading-spinner {
  width: 16px;
  height: 16px;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-radius: 50%;
  border-top-color: #e63946;
  animation: spin 1s ease-in-out infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  height: 100%;
  color: #666;
  padding: 20px;
  text-align: center;
}

.empty-icon {
  margin-bottom: 15px;
  color: #444;
}

.empty-message {
  font-size: 16px;
  margin-bottom: 8px;
  font-family: 'Orbitron', sans-serif;
  color: #999;
}

.empty-action {
  font-size: 14px;
  color: #666;
}
</style> 