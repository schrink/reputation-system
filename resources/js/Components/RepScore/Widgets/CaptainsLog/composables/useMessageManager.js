import { ref, computed } from 'vue';
import axios from 'axios';

export function useMessageManager(
  messageFilter,
  user,
  selectedUser,
  calculateStardate,
  getPriorityFromType,
  formatMessageLocation,
  isMessageGarbled,
  scrollToBottom,
  maybeScrollToBottom,
  preserveScrollOnPrepend,
  simulateTyping,
  currentTypingMessage
) {
  // Message handling state
  const logEntries = ref([]);
  const newLogEntry = ref('');
  const replyTo = ref(null);
  
  // Pagination
  const currentPage = ref(1);
  const lastPage = ref(1);
  const isLoadingMore = ref(false);

  // Filtered log entries based on message type
  const filteredLogEntries = computed(() => {
    const currentUserId = user.value?.id;
    const selectedUserId = selectedUser.value?.id;

    if (messageFilter.value === 'direct' && selectedUserId && currentUserId) {
      // Show only direct messages between the current user and the selected user
      return logEntries.value.filter(entry =>
        entry.type === 'direct' &&
        (
          (entry.sender?.id === currentUserId && entry.receiver?.id === selectedUserId) ||
          (entry.sender?.id === selectedUserId && entry.receiver?.id === currentUserId)
        )
      );
    } else if (messageFilter.value !== 'all') {
      // Filter by selected type (broadcast, hal8)
      return logEntries.value.filter(entry => entry.type === messageFilter.value);
    } else {
      // Fallback for 'all' (though we removed the tab, keep for potential future use or safety)
      return logEntries.value;
    }
  });

  // Load messages
  const loadMessages = async (page = 1, append = false) => {
    try {
      isLoadingMore.value = true;
      
      // Store the current scroll height before loading more messages
      const beforeHeight = document.querySelector('.log-entries')?.scrollHeight || 0;
      
      const response = await axios.get('/api/space-messages', {
        params: { page }
      });

      if (!response || !response.data || !response.data.data) {
        console.error('Invalid response from API');
        return;
      }

      // Process messages to filter out empty ones
      const validMessages = response.data.data.filter(message =>
        message && message.translated_content && message.translated_content.trim() !== ''
      );

      if (append) {
        // Prepend older messages to the beginning
        logEntries.value = [...validMessages, ...logEntries.value];
        // Preserve scroll position
        if (preserveScrollOnPrepend) preserveScrollOnPrepend(beforeHeight);
      } else {
        // Sort messages in ascending order by ID to ensure newest are at bottom
        logEntries.value = validMessages.sort((a, b) => a.id - b.id);
      }

      if (response.data.current_page) currentPage.value = response.data.current_page;
      if (response.data.last_page) lastPage.value = response.data.last_page;

      // Find the last HAL8 message for typing effect
      let lastHal8Message = null;
      if (page === 1) {
        for (let i = validMessages.length - 1; i >= 0; i--) {
          if (validMessages[i] && validMessages[i].type === 'hal8') {
            lastHal8Message = validMessages[i];
            break;
          }
        }
      }

      // Reset entries array to ensure proper order
      if (!append) {
        logEntries.value = [];
      }

      // Add messages oldest to newest (already sorted from backend)
      validMessages.forEach(message => {
        // Skip empty messages
        if (!message || !message.translated_content || message.translated_content.trim() === '') {
          return;
        }

        const newMessage = {
          id: message.id,
          timestamp: `STARDATE ${calculateStardate()}`,
          location: message.type === 'direct' ? `PRIVATE CHANNEL - ${message.sender?.name || 'Unknown'}` :
                   message.type === 'hal8' ? 'HAL8 COMPUTER' :
                   message.type === 'broadcast' ? `FLEET BROADCAST - ${message.sender?.name || 'Unknown'}` :
                   'SYSTEM MESSAGE',
          content: message.translated_content,
          priority: getPriorityFromType ? getPriorityFromType(message.type) : 'low',
          type: message.type,
          sender: message.sender || null,
          receiver: message.receiver || null,
          reply_to: message.reply_to ? {...message.reply_to, type: message.reply_to.type || null} : null,
          reply_to_id: message.reply_to_id
        };

        if (!append) {
          logEntries.value.push(newMessage);
        }

        // Start typing effect for the last HAL8 message
        if (message.type === 'hal8' && message.id === lastHal8Message?.id && simulateTyping) {
          simulateTyping(message.id, message.translated_content, (typedContent) => {
            if (currentTypingMessage && currentTypingMessage.value && currentTypingMessage.value.id === message.id) {
              const index = logEntries.value.findIndex(item => item && item.id === message.id);
              if (index !== -1) {
                logEntries.value[index].typedContent = typedContent;
                if (maybeScrollToBottom) maybeScrollToBottom();
              }
            }
          });
        }
      });

      // Always scroll to bottom on initial load (if page 1)
      if (page === 1 && scrollToBottom) {
        scrollToBottom();
      }
    } catch (error) {
      console.error('Error loading messages:', error);
    } finally {
      isLoadingMore.value = false;
    }
  };

  // Send a message
  const sendMessage = async (playButtonSound) => {
    if (!newLogEntry.value.trim()) return;

    const originalContent = newLogEntry.value; // Store original content before clearing
    let type = 'broadcast'; // Default to broadcast

    if (messageFilter.value === 'hal8') {
      type = 'hal8';
    } else if (messageFilter.value === 'direct') {
      if (!selectedUser.value) {
        console.warn('Cannot send direct message: No user selected.');
        return;
      }
      type = 'direct';
    } else {
      // Explicitly handle broadcast type and perform garbled check
      type = 'broadcast';
      if (isMessageGarbled(originalContent)) {
        // Message is garbled, show local system message instead of sending
        const garbledMessage = {
          id: `local-${Date.now()}`, // Unique local ID
          timestamp: `STARDATE ${calculateStardate()}`,
          location: 'SYSTEM CONTROL',
          content: `Transmission Error: Your outgoing fleet broadcast appears garbled or lacks clarity. Please refine and resend. (Original: "${originalContent.substring(0, 50)}${originalContent.length > 50 ? '...' : ''}")`,
          priority: 'high',
          type: 'system',
          sender: { id: user.value?.id || 0, name: 'System' },
          receiver: null,
          isLocal: true // Flag for local-only messages
        };
        logEntries.value.push(garbledMessage);
        newLogEntry.value = ''; // Clear input
        replyTo.value = null;
        scrollToBottom();
        return; // Stop execution
      }
    }

    playButtonSound();

    const payload = {
      content: originalContent, // Use original content
      type: type,
      reply_to_id: replyTo.value ? replyTo.value.id : null
    };

    if (type === 'direct' && selectedUser.value) {
      payload.receiver_id = selectedUser.value.id;
    }

    try {
      // Reset input *after* payload is built
      newLogEntry.value = '';
      replyTo.value = null;

      const response = await axios.post('/api/space-messages', payload);

      // Existing logic for handling response (mostly for direct messages now)
      if (type === 'direct') {
        if (!logEntries.value.some(entry => entry.id === response.data.id)) {
          const newMessage = {
            id: response.data.id,
            timestamp: `STARDATE ${calculateStardate()}`,
            location: 'DIRECT MESSAGE',
            content: response.data.translated_content,
            priority: 'high',
            type: 'direct',
            sender: response.data.sender,
            receiver: response.data.receiver,
            reply_to: response.data.reply_to,
          };
          logEntries.value.push(newMessage);
          scrollToBottom(); // Explicitly scroll after adding local direct message
        }
      } // Broadcast messages are added via Echo listener

    } catch (error) {
      console.error('Error sending message:', error);
      // Restore the entry if failed
      newLogEntry.value = originalContent;
    }
  };

  // Add new incoming message (called from WebSocket listener)
  const addNewMessage = (message) => {
    if (!message) return;
    
    // Add the message to logEntries if not already present
    if (!logEntries.value.some(entry => entry.id === message.id)) {
      // Create a default location if formatMessageLocation is undefined
      const messageLocation = formatMessageLocation ? 
        formatMessageLocation(message.type, message.sender) : 
        message.type === 'direct' ? `PRIVATE CHANNEL - ${message.sender?.name || 'Unknown'}` :
        message.type === 'hal8' ? 'HAL8 COMPUTER' :
        message.type === 'broadcast' ? `FLEET BROADCAST - ${message.sender?.name || 'Unknown'}` :
        'SYSTEM MESSAGE';
        
      const newMessage = {
        id: message.id,
        timestamp: `STARDATE ${calculateStardate()}`,
        location: messageLocation,
        content: message.translated_content,
        priority: getPriorityFromType(message.type),
        type: message.type,
        sender: message.sender,
        receiver: message.receiver,
        reply_to: message.reply_to
      };
      
      // Apply typing effect for HAL8 messages
      if (message.type === 'hal8') {
        newMessage.typedContent = '';
        if (simulateTyping && currentTypingMessage) {
          simulateTyping(message.id, message.translated_content, (text) => {
            if (!logEntries.value) return;
            
            const index = logEntries.value.findIndex(item => item && item.id === message.id);
            if (index !== -1) {
              logEntries.value[index].typedContent = text;
              if (maybeScrollToBottom) maybeScrollToBottom();
            }
          });
        }
      }
      
      logEntries.value.push(newMessage);
      if (maybeScrollToBottom) maybeScrollToBottom();
    }
  };

  // Toggle reply mode
  const toggleReply = (entry) => {
    if (replyTo.value && replyTo.value.id === entry.id) {
      replyTo.value = null;
    } else {
      replyTo.value = entry;
    }
    return replyTo.value;
  };

  // Cancel reply mode
  const cancelReply = () => {
    replyTo.value = null;
  };

  // Check scroll position for infinite loading
  const handleScroll = (e) => {
    const element = e.target;

    // Load more messages when scrolled to top
    if (element.scrollTop === 0 && !isLoadingMore.value && currentPage.value < lastPage.value) {
      currentPage.value++;
      loadMessages(currentPage.value, true);
    }
  };

  return {
    logEntries,
    newLogEntry,
    replyTo,
    currentPage,
    lastPage,
    isLoadingMore,
    filteredLogEntries,
    loadMessages,
    sendMessage,
    addNewMessage,
    toggleReply,
    cancelReply,
    handleScroll
  };
} 