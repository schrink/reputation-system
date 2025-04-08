<template>
  <div class="private-view">
    <div class="content-container">
      <!-- Contact search area (only shown when no user is selected) -->
      <template v-if="!selectedUser">
        <div class="contact-search-area">
          <input
            v-model="contactSearchTerm"
            type="text"
            class="contact-search-input"
            placeholder="Search contacts..."
            @focus="showContactDropdown = true"
            @blur="onSearchBlur"
          />
          
          <div v-if="showContactDropdown && contactSearchTerm" class="contact-search-dropdown">
            <div v-if="filteredContacts.length > 0">
              <div
                v-for="contact in filteredContacts"
                :key="contact.id"
                class="contact-item"
                @mousedown="selectContact(contact)"
              >
                {{ contact.name }}
                <span v-if="contact.category" class="contact-category">({{ contact.category }})</span>
              </div>
            </div>
            <div v-else class="no-search-results">
              No matching contacts found.
            </div>
          </div>
          
          <div v-if="contacts.length > 0" class="recent-contacts">
            <div class="recent-contacts-header">Recent Contacts</div>
            <div class="recent-contacts-list">
              <div
                v-for="contact in contacts.slice(0, 5)"
                :key="contact.id"
                class="recent-contact-item"
                @click="selectContact(contact)"
              >
                <div class="contact-avatar" v-if="contact.avatar">
                  <img :src="contact.avatar" alt="Avatar" />
                </div>
                <div class="contact-avatar placeholder" v-else>
                  {{ contact.name.charAt(0).toUpperCase() }}
                </div>
                <div class="contact-info">
                  <div class="contact-name">{{ contact.name }}</div>
                  <div class="contact-category">{{ contact.category || 'Unknown Vessel' }}</div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </template>
      
      <!-- Messages area (only shown when user is selected) -->
      <template v-else>
        <div class="chat-container">
          <!-- Selected user banner -->
          <div class="selected-user-banner">
            <div class="user-info">
              <div class="user-avatar" v-if="selectedUser.avatar">
                <img :src="selectedUser.avatar" alt="Avatar" />
              </div>
              <div class="user-icon" v-else>
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                  <circle cx="12" cy="7" r="4"></circle>
                </svg>
              </div>
              <div class="user-details">
                <div class="user-name">{{ selectedUser.name }}</div>
                <div class="user-category">{{ selectedUser.category || 'Unknown Vessel' }}</div>
              </div>
            </div>
            <button @click="clearSelectedUser" class="clear-user">
              <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
              </svg>
            </button>
          </div>
          
          <!-- Messages list -->
          <div ref="logContainer" class="log-entries" @scroll="handleScroll">
            <!-- Loading indicator -->
            <div v-if="isLoadingMore" class="loading-indicator">
              <div class="loading-spinner"></div>
              <span>Loading previous messages...</span>
            </div>
            
            <!-- Display direct messages with selected user -->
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
                  <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
              </div>
              <div class="empty-message">No messages with {{ selectedUser.name }}</div>
              <div class="empty-action">Send a private message below to start a conversation.</div>
            </div>
          </div>
        </div>
      </template>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, toRefs, watch } from 'vue';
import { useChatScroll } from '../../../../Composables/RepScore/useChatScroll';
import { useContactSearch } from './composables/useContactSearch';

const props = defineProps({
  entries: {
    type: Array,
    required: true
  },
  user: {
    type: Object,
    required: true
  },
  contacts: {
    type: Array,
    required: true
  },
  selectedUser: {
    type: Object,
    default: null
  },
  isLoadingMore: {
    type: Boolean,
    default: false
  }
});

const { entries, user, contacts, selectedUser, isLoadingMore } = toRefs(props);
const logContainer = ref(null);

// Use the contactSearch composable
const { 
  contactSearchTerm,
  showContactDropdown,
  filteredContacts,
  onSearchBlur,
  clearSearchTerm
} = useContactSearch(contacts, selectedUser);

// Filter entries to show only direct messages with the selected user
const filteredEntries = computed(() => {
  if (!selectedUser.value || !user.value) return [];
  
  return entries.value.filter(entry => 
    entry.type === 'direct' && (
      (entry.sender?.id === user.value.id && entry.receiver?.id === selectedUser.value.id) || 
      (entry.sender?.id === selectedUser.value.id && entry.receiver?.id === user.value.id)
    )
  );
});

const selectContact = (contact) => {
  emit('select-user', contact);
  contactSearchTerm.value = '';
  showContactDropdown.value = false;
};

const clearSelectedUser = () => {
  emit('clear-user');
};

// Handle scroll for infinite loading
const handleScroll = (e) => {
  // Emit scroll event so parent can handle infinite loading
  emit('log-scroll', e);
};

const { scrollToBottom } = useChatScroll(logContainer);

// Emit events for parent handling
const emit = defineEmits(['toggle-reply', 'select-user', 'clear-user', 'log-scroll']);

// Scroll to bottom when new messages arrive or when selected user changes
watch(filteredEntries, () => {
  scrollToBottom();
}, { deep: true });

watch(selectedUser, () => {
  scrollToBottom();
});

onMounted(() => {
  if (selectedUser.value) {
    scrollToBottom();
  }
});
</script>

<style scoped>
/* Private view specific styles */
.private-view {
  position: relative;
  height: 100%;
  display: flex;
  flex-direction: column;
}

.content-container {
  height: 400px;
  overflow: hidden;
}

/* Chat container styles */
.chat-container {
  display: flex;
  flex-direction: column;
  height: 100%;
}

.log-entries {
  flex: 1;
  overflow-y: auto;
  padding-right: 8px;
  margin-right: -5px;
  scrollbar-width: thin;
  scrollbar-color: #444 #121212;
  display: flex;
  flex-direction: column;
  gap: 10px;
  min-height: 0; /* Important for Firefox flex overflow handling */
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

/* Selected user banner styles */
.selected-user-banner {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 8px 10px;
  background-color: rgba(30, 30, 30, 0.8);
  border-radius: 6px 6px 0 0;
  margin-bottom: 1px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
  flex: 0 0 auto;
}

.user-info {
  display: flex;
  align-items: center;
  gap: 10px;
}

.user-avatar {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  overflow: hidden;
  background-color: #333;
}

.user-avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.user-icon {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background-color: #333;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #999;
}

.user-details {
  display: flex;
  flex-direction: column;
}

.user-name {
  font-weight: bold;
  color: #fff;
  font-size: 14px;
}

.user-category {
  color: #999;
  font-size: 12px;
  margin-top: 2px;
}

.clear-user {
  background-color: transparent;
  border: none;
  color: #999;
  cursor: pointer;
  padding: 5px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  transition: all 0.2s;
}

.clear-user:hover {
  color: #e63946;
  background-color: rgba(230, 57, 70, 0.1);
}

/* Contact search styles */
.contact-search-area {
  height: 100%;
  padding: 10px;
  background-color: rgba(20, 20, 20, 0.8);
  border-radius: 6px;
  box-shadow: 0 2px 8px rgba(230, 57, 70, 0.25);
  overflow-y: auto;
  display: flex;
  flex-direction: column;
}

.contact-search-input {
  width: 100%;
  background-color: rgba(30, 30, 30, 0.7);
  border: 1px solid #333;
  color: #ddd;
  padding: 10px 12px;
  border-radius: 6px;
  font-size: 13px;
  transition: all 0.2s;
}

.contact-search-input:focus {
  outline: none;
  border-color: #4361ee;
  box-shadow: 0 0 0 2px rgba(67, 97, 238, 0.2);
}

.contact-search-dropdown {
  position: absolute;
  top: 50px; /* Adjusted to position below the input */
  left: 10px;
  right: 10px;
  background-color: #2a2a2a;
  border: 1px solid #444;
  border-radius: 6px;
  box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
  max-height: 200px;
  overflow-y: auto;
  z-index: 10;
}

.contact-item {
  padding: 10px 12px;
  cursor: pointer;
  transition: all 0.2s;
  border-bottom: 1px solid rgba(255, 255, 255, 0.05);
}

.contact-item:last-child {
  border-bottom: none;
}

.contact-item:hover {
  background-color: #333;
}

.contact-category {
  color: #999;
  font-size: 12px;
  margin-left: 5px;
}

.no-search-results {
  padding: 15px;
  text-align: center;
  color: #999;
  font-style: italic;
}

/* Recent contacts styles */
.recent-contacts {
  margin-top: 15px;
  flex: 1;
  overflow-y: auto;
}

.recent-contacts-header {
  font-size: 14px;
  color: #999;
  margin-bottom: 10px;
  font-family: 'Orbitron', sans-serif;
  letter-spacing: 0.5px;
}

.recent-contacts-list {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
  gap: 10px;
}

.recent-contact-item {
  display: flex;
  align-items: center;
  gap: 10px;
  background-color: rgba(30, 30, 30, 0.7);
  border-radius: 6px;
  padding: 10px;
  cursor: pointer;
  transition: all 0.2s;
  border: 1px solid transparent;
}

.recent-contact-item:hover {
  background-color: rgba(40, 45, 55, 0.8);
  border-color: #4361ee;
}

.contact-avatar {
  width: 32px;
  height: 32px;
  border-radius: 50%;
  overflow: hidden;
  background-color: #333;
  flex-shrink: 0;
}

.contact-avatar img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.contact-avatar.placeholder {
  display: flex;
  align-items: center;
  justify-content: center;
  color: #ddd;
  font-weight: bold;
  background-color: #4361ee;
}

.contact-info {
  overflow: hidden;
  flex: 1;
}

.contact-name {
  color: #ddd;
  font-size: 13px;
  font-weight: bold;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.contact-category {
  color: #999;
  font-size: 11px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
</style> 