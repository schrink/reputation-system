import { ref, computed, nextTick } from 'vue';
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
  currentTypingMessage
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

        // For debugging
        console.log('Message created_at:', message.created_at);
        
        const newMessage = {
          id: message.id,
          timestamp: dateToStardate(message.created_at),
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
          reply_to_id: message.reply_to_id,
          created_at: message.created_at // Store the original created_at for reference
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
  
  // Send message to HAL8
  const sendHal8Message = async (callback = null) => {
    if (!messageText.value.trim()) return;
    
    try {
      const response = await axios.post('/api/space-messages', {
        content: messageText.value,
        type: 'hal8'
      });
      
      // Create a local log entry for the sent message
      addNewMessage({
        ...response.data,
        is_self: true,
        timestamp: dateToStardate(response.data.created_at),
        location: 'HAL8 COMPUTER'
      });
      
      messageText.value = '';
      
      if (callback) callback();
    } catch (error) {
      console.error('Error sending message to HAL8:', error);
    }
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
    console.log('Message created_at:', message.created_at);
    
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