import { ref, computed, nextTick, watch } from 'vue';
import axios from 'axios';
import { useMessageUtils } from '../../../../../Composables/RepScore/useMessageUtils';
import useEpoch from '../../../../../Composables/useEpoch';

export function useMessageManager(
  messageFilter,
  user,
  selectedUser,
  getPriorityFromType,
  formatMessageLocation,
  isMessageGarbled,
  scrollToBottom,
  maybeScrollToBottom,
  preserveScrollOnPrepend,
  simulateTyping,
  currentTypingMessage,
  containerRef = null
) {
  const { stardate, epochInfo } = useEpoch(); // Get stardate from epoch composable
  
  const isLoading = ref(false);
  const logEntries = ref([]);
  const messageText = ref('');
  const replyTo = ref(null);
  const directMessages = ref([]);
  
  // Pagination
  const currentPage = ref(1);
  const lastPage = ref(1);
  const isLoadingMore = ref(false);

  // Function to convert a date to stardate format
  const dateToStardate = (utcString) => {
    if (!utcString) return `STARDATE ${stardate.value}`;
  
    try {
      // Parse UTC date
      const utcDate = new Date(utcString);
      if (isNaN(utcDate)) return `STARDATE ${stardate.value}`;
  
      // Force conversion to Europe/Belgrade using Intl.DateTimeFormat
      const localDateParts = new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Europe/Belgrade',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hourCycle: 'h23'
      }).formatToParts(utcDate);
  
      const extract = (type) => localDateParts.find(p => p.type === type)?.value;
      const year = extract('year');
      const month = extract('month');
      const day = extract('day');
      const hour = extract('hour');
      const minute = extract('minute');
      const second = extract('second');
  
      const localDate = new Date(`${year}-${month}-${day}T${hour}:${minute}:${second}`);
  
      // Find epoch start
      const epochStart = new Date(localDate);
      epochStart.setHours(17, 40, 0, 0);
      while (epochStart > localDate) {
        epochStart.setDate(epochStart.getDate() - 5);
      }
  
      const elapsedMs = localDate - epochStart;
      const elapsedSec = Math.floor(elapsedMs / 1000);
      const secondsPerDay = 86400;
  
      const dayNum = Math.floor(elapsedSec / secondsPerDay) + 1;
      const remainder = elapsedSec % secondsPerDay;
      const hourNum = Math.floor(remainder / 3600);
      const minuteNum = Math.floor((remainder % 3600) / 60);
  
      // Fixed epoch 66 started 2025-04-08 at 17:40 local
      const baseEpochStart = new Date('2025-04-08T15:40:00Z'); // UTC
      const baseEpochLocal = new Date(new Intl.DateTimeFormat('en-GB', {
        timeZone: 'Europe/Belgrade',
        year: 'numeric', month: '2-digit', day: '2-digit',
        hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23'
      }).format(baseEpochStart).replace(',', ''));
  
      baseEpochLocal.setFullYear(2025, 3, 8);
      baseEpochLocal.setHours(17, 40, 0, 0);
  
      const epochDiff = Math.floor((epochStart - baseEpochLocal) / (5 * 86400 * 1000));
      const epoch = 66 + epochDiff;
  
      return `STARDATE 8.${epoch}.${dayNum} ${hourNum}:${String(minuteNum).padStart(2, '0')}`;
    } catch (err) {
      console.error('💥 Stardate conversion error:', err);
      return `STARDATE ${stardate.value}`;
    }
  };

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
        message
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
        // Skip invalid messages
        if (!message || !message.id) {
          console.warn('Skipping invalid message object:', message);
          return;
        }

        // Special handling for HAL8 messages to ensure both parts are represented
        if (message.type === 'hal8') {
          if (!message.original_content && !message.translated_content) {
             console.warn('Skipping HAL8 message with no content:', message.id);
             return; // Skip if both contents are missing
          }
        } else if (!message.translated_content || message.translated_content.trim() === '') {
            // Skip non-HAL8 messages if translated content is empty
            // You might want different logic depending on message type
            // console.warn('Skipping message with empty content:', message.id, message.type);
            // return; 
            // For now, let's keep them to see if they appear
        }
        
        const newMessage = {
          id: message.id,
          timestamp: dateToStardate(message.created_at),
          location: message.type === 'hal8' ? 'HAL8 INTERACTION' :
                   message.type === 'direct' ? `PRIVATE CHANNEL - ${message.sender?.name || 'Unknown'}` :
                   message.type === 'broadcast' ? `FLEET BROADCAST - ${message.sender?.name || 'Unknown'}` :
                   'SYSTEM MESSAGE',
          content: message.translated_content, // Keep for potential backward compatibility
          original_content: message.original_content,
          translated_content: message.translated_content,
          priority: getPriorityFromType ? getPriorityFromType(message.type) : 'low',
          type: message.type,
          sender: message.sender || null,
          receiver: message.receiver || null,
          reply_to: message.reply_to ? {...message.reply_to, type: message.reply_to.type || null} : null,
          reply_to_id: message.reply_to_id,
          created_at: message.created_at,
          typedContent: '', // Reset for typing effect on load if needed
          isSending: false, // Messages loaded from DB are not sending
          error: null
        };

        logEntries.value.push(newMessage);

        // Start typing effect for the last HAL8 message *response*
        if (message.type === 'hal8' && message.id === lastHal8Message?.id && simulateTyping && newMessage.translated_content) {
          simulateTyping(message.id, newMessage.translated_content, (typedContent) => {
            const index = logEntries.value.findIndex(item => item && item.id === message.id);
            if (index !== -1) {
              logEntries.value[index].typedContent = typedContent;
              // Always scroll to bottom after each typing update for initial messages
              scrollToBottom();
            }
          }, { speed: 5, initialDelay: 100 });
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

  // Prepare message payload for sending
  const prepareMessagePayload = (receiver = null) => {
    const payload = {
      content: messageText.value,
      type: receiver ? 'direct' : messageFilter.value
    };
    
    if (receiver) {
      payload.receiver_id = receiver.id;
    }
    
    if (replyTo.value) {
      payload.reply_to_id = replyTo.value.id;
    }
    
    return payload;
  };
  
  // Create a more forceful scrolling function that ensures scrolling works
  const forceScrollToBottom = () => {
    // Call the provided scrollToBottom function
    if (scrollToBottom) {
      scrollToBottom();
      
      // Add a delayed second scroll for more reliability
      setTimeout(() => {
        scrollToBottom();
      }, 50);
    }
  };

  // Send message to HAL8
  const sendHal8Message = async (callback = null) => {
    const userQuery = messageText.value.trim();
    if (!userQuery) return;

    // --- Immediate Actions ---
    const tempId = `temp-hal8-${Date.now()}`; // Use a more specific prefix
    console.log(`[sendHal8Message] Creating temp message with ID: ${tempId}`);
    messageText.value = '';
    const tempUserMessage = {
      id: tempId,
      timestamp: dateToStardate(new Date().toISOString()),
      location: 'USER QUERY', // Display location consistent with user query
      content: userQuery, // Keep original query accessible
      original_content: userQuery,
      translated_content: null, // Initially no HAL8 response
      priority: 'low',
      type: 'hal8',
      sender: user.value,
      receiver: user.value,
      isSending: true,
      error: null,
      typedContent: ''
    };
    logEntries.value.push(tempUserMessage);
    if (replyTo.value) cancelReply();
    
    // Force scroll with delay to ensure DOM is updated
    setTimeout(() => {
      console.log('[sendHal8Message] Delayed scrolling to bottom after adding temp message');
      forceScrollToBottom();
    }, 100);
    // --- End Immediate Actions ---

    const payload = {
      content: userQuery,
      type: 'hal8',
      reply_to_id: replyTo.value ? replyTo.value.id : null
    };
    // No need to set payload.reply_to_id again if already done above
    // if (replyTo.value) payload.reply_to_id = replyTo.value.id;

    try {
      console.log(`[sendHal8Message] Sending API request for temp ID: ${tempId}`);
      const response = await axios.post('/api/space-messages', payload);
      const confirmedMessage = response.data;
      console.log(`[sendHal8Message] Received API response for temp ID: ${tempId}, Confirmed ID: ${confirmedMessage.id}`);
      
      // Force scroll to bottom immediately after response is received
      scrollToBottom();

      // --- Update the message entry --- Find the temporary message
      console.log('[sendHal8Message] Searching for temp message with ID:', tempId);
      const tempIndex = logEntries.value.findIndex(m => m.id === tempId);
      console.log(`[sendHal8Message] Found temp message at index: ${tempIndex}`);

      if (tempIndex !== -1) {
        // Get a reference to the existing temporary message object
        const entryToUpdate = logEntries.value[tempIndex];
        
        console.log(`[sendHal8Message] Updating entry at index ${tempIndex} (ID: ${entryToUpdate.id}) with confirmed data (ID: ${confirmedMessage.id})`);

        // Update the *properties* of the existing object
        entryToUpdate.isSending = false;
        entryToUpdate.error = null;
        entryToUpdate.timestamp = dateToStardate(confirmedMessage.created_at); // Update timestamp to actual creation time
        entryToUpdate.translated_content = confirmedMessage.translated_content;
        entryToUpdate.reply_to = confirmedMessage.reply_to ? {...confirmedMessage.reply_to, type: confirmedMessage.reply_to.type || null} : null;
        entryToUpdate.reply_to_id = confirmedMessage.reply_to_id;
        entryToUpdate.created_at = confirmedMessage.created_at; // Store actual creation time
        // IMPORTANT: We are NOT changing entryToUpdate.id - it remains tempId
        // We also keep the original_content which was set initially.
        entryToUpdate.typedContent = ''; // Reset for typing effect

        console.log(`[sendHal8Message] Entry after update:`, entryToUpdate);
        
        // Trigger faster typing effect only if there's translated content
        if (simulateTyping && entryToUpdate.translated_content) {
          console.log(`[sendHal8Message] Starting typing effect for ID: ${entryToUpdate.id}`); // Should still be tempId
          simulateTyping(entryToUpdate.id, entryToUpdate.translated_content, (typedContent) => {
            // Find the entry *again* by its persistent tempId
            const currentEntryIndex = logEntries.value.findIndex(item => item && item.id === tempId);
            if (currentEntryIndex !== -1) {
              logEntries.value[currentEntryIndex].typedContent = typedContent;
              // Always scroll to bottom after each typing update for HAL8 messages
              forceScrollToBottom();
            }
          }, { 
            speed: 5, 
            initialDelay: 100,
            // Add onComplete callback to ensure scrolling after typing finishes
            onComplete: () => {
              console.log('[sendHal8Message] Typing effect completed, forcing scroll to bottom');
              setTimeout(() => forceScrollToBottom(), 50);
            }
          });
        }
      } else {
        // This block should ideally not be reached if temp ID logic is correct
        console.error(`[sendHal8Message] CRITICAL: Temporary HAL8 message not found for update! Temp ID: ${tempId}. Confirmed Message:`, confirmedMessage);
        // Fallback: Add the confirmed message as a new entry to avoid losing it
         logEntries.value.push({
             id: confirmedMessage.id, // Use confirmed ID for fallback entry
             ...confirmedMessage, 
             timestamp: dateToStardate(confirmedMessage.created_at),
             location: 'HAL8 INTERACTION (Fallback)',
             typedContent: '', 
             isSending: false, 
             error: null
         });
         if (scrollToBottom) scrollToBottom();
      }
      // --- End Update ---
      
      if (callback) callback();

    } catch (error) {
      console.error(`[sendHal8Message] Error sending HAL8 message for temp ID ${tempId}:`, error);
      const tempIndex = logEntries.value.findIndex(m => m.id === tempId);
      if (tempIndex !== -1) {
        logEntries.value[tempIndex].isSending = false;
        logEntries.value[tempIndex].error = 'Failed';
        console.log(`[sendHal8Message] Marked message at index ${tempIndex} as failed.`);
      }
    } 
    // Removed finally block as we're not using global isLoading
  };
  
  // Send a direct message to a selected user
  const sendDirectMessage = async (receiver, callback = null) => {
    if (!messageText.value.trim() || !receiver) return;
    
    try {
      const payload = prepareMessagePayload(receiver);
      const response = await axios.post('/api/space-messages', payload);
      
      // Create a local log entry for the sent message
      addNewMessage({
        ...response.data,
        is_self: true,
        timestamp: dateToStardate(response.data.created_at),
        location: formatMessageLocation(response.data.type, receiver)
      });
      
      messageText.value = '';
      
      if (replyTo.value) {
        replyTo.value = null;
      }
      
      // Always force scroll to bottom after sending
      scrollToBottom();
      
      if (callback) callback();
    } catch (error) {
      console.error('Error sending direct message:', error);
    }
  };
  
  // Send broadcast message
  const sendBroadcastMessage = async (callback = null) => {
    if (!messageText.value.trim()) return;
    
    try {
      const payload = prepareMessagePayload();
      const response = await axios.post('/api/space-messages', payload);
      
      // Create a local log entry for the sent message
      addNewMessage({
        ...response.data,
        is_self: true,
        timestamp: dateToStardate(response.data.created_at),
        location: 'FLEET BROADCAST'
      });
      
      messageText.value = '';
      
      if (replyTo.value) {
        replyTo.value = null;
      }
      
      // Always force scroll to bottom after sending
      scrollToBottom();
      
      if (callback) callback();
    } catch (error) {
      console.error('Error sending broadcast message:', error);
    }
  };
  
  // Send a test HAL8 message
  const sendTestHal8Message = async () => {
    try {
      const response = await axios.get('/api/space-messages/test-hal8');
      return response.data;
    } catch (error) {
      console.error('Error sending test HAL8 message:', error);
      return null;
    }
  };

  // Add new incoming message (called from WebSocket listener)
  const addNewMessage = (message) => {
    if (!message) return;
    
    // For debugging
    console.log('New message received:', message);
    
    // Skip HAL8 messages sent by the current user - these are already handled by sendHal8Message
    if (message.type === 'hal8' && message.sender?.id === user.value?.id) {
      console.log('Skipping HAL8 message from WebSocket as it was already handled locally:', message.id);
      return;
    }
    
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
        timestamp: dateToStardate(message.created_at),
        location: messageLocation,
        original_content: message.original_content,
        content: message.translated_content,
        priority: getPriorityFromType(message.type),
        type: message.type,
        sender: message.sender,
        receiver: message.receiver,
        reply_to: message.reply_to,
        created_at: message.created_at // Store the original created_at for reference
      };
      
      // Apply typing effect for HAL8 messages
      if (message.type === 'hal8') {
        
        if (simulateTyping && currentTypingMessage) {
          simulateTyping(message.id, message.translated_content, (text) => {
            if (!logEntries.value) return;
            
            const index = logEntries.value.findIndex(item => item && item.id === message.id);
            if (index !== -1) {
              logEntries.value[index].typedContent = text;
              // Always scroll to bottom for HAL8 messages
              scrollToBottom();
            }
          }, { speed: 5, initialDelay: 100 });
        }
      }
      
      logEntries.value.push(newMessage);
      // Always force scroll to bottom for new messages
      scrollToBottom();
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

    // Load more messages when scrolled to top (with some tolerance)
    if (element.scrollTop <= 10 && !isLoadingMore.value && currentPage.value < lastPage.value) {
      currentPage.value++;
      loadMessages(currentPage.value, true);
    }
  };

  // Watch for new messages (WebSockets) to apply typing effect (keep existing logic)
  watch(logEntries, (newEntries, oldEntries) => {
    // Find newly added *incoming* HAL8 messages (not the one we just added manually)
    const incomingHal8Messages = newEntries.filter(entry =>
      entry &&
      entry.type === 'hal8' &&
      entry.sender?.id !== user.value?.id && // Make sure it's not the user's own message representation
      entry.id !== currentTypingMessage.value?.id && // Not currently being typed
      (!oldEntries || !oldEntries.some(oldEntry => oldEntry && oldEntry.id === entry.id)) // Is actually new
    );

    incomingHal8Messages.forEach(entry => {
      if (!entry || !entry.content) return;
      
      // Apply default speed typing effect for incoming messages
      if (simulateTyping) {
         simulateTyping(entry.id, entry.content, (text) => {
           const index = logEntries.value.findIndex(item => item && item.id === entry.id);
           if (index !== -1) {
             logEntries.value[index].typedContent = text;
             // Always scroll to bottom for HAL8 messages
             scrollToBottom();
           }
         }, { speed: 5, initialDelay: 100 }); // Faster typing with less delay
      }
    });
  }, { deep: true });

  return {
    logEntries,
    messageText,
    replyTo,
    currentPage,
    lastPage,
    isLoadingMore,
    filteredLogEntries,
    loadMessages,
    sendHal8Message,
    sendDirectMessage,
    sendBroadcastMessage,
    sendTestHal8Message,
    addNewMessage,
    toggleReply,
    cancelReply,
    handleScroll
  };
} 