import { ref, computed } from 'vue';

export function useTypingEffect() {
  // Store info about currently typing messages
  const typingMessages = ref({});
  
  // Computed property to get the current typing message
  const currentTypingMessage = computed(() => {
    const activeMessages = Object.entries(typingMessages.value);
    return activeMessages.length > 0 ? activeMessages[0][1] : null;
  });
  
  /**
   * Simulate typing effect for a given message
   * @param {string|number} messageId - Unique identifier for the message
   * @param {string} fullText - The complete text to be displayed
   * @param {Function} callback - Callback function that receives the current text
   * @param {Object} options - Configuration options
   */
  const simulateTyping = (messageId, fullText, callback, options = {}) => {
    const {
      speed = 50, // ms per character (slower = more realistic typing)
      initialDelay = 300, // delay before typing starts
      completeDelay = 500 // delay after typing completes before clearing typing state
    } = options;
    
    // Create typing state for this message
    typingMessages.value[messageId] = {
      fullText,
      displayedContent: '',
      index: 0,
      interval: null,
      complete: false
    };
    
    // Add initial delay before typing starts
    setTimeout(() => {
      // Set up interval for typing animation
      const typingInterval = setInterval(() => {
        const typingState = typingMessages.value[messageId];
        
        // Stop if message state no longer exists
        if (!typingState) {
          clearInterval(typingInterval);
          return;
        }
        
        // Continue typing if not at the end of text
        if (typingState.index < fullText.length) {
          typingState.displayedContent = fullText.substring(0, typingState.index + 1);
          typingState.index++;
          
          // Execute callback with current displayed content
          callback(typingState.displayedContent);
        } else {
          // Mark as complete and clear interval
          clearInterval(typingInterval);
          typingState.complete = true;
          
          // Brief pause at the end before clearing typing state
          setTimeout(() => {
            if (typingMessages.value[messageId]) {
              delete typingMessages.value[messageId];
            }
          }, completeDelay);
        }
      }, speed);
      
      // Store interval reference for cleanup
      typingMessages.value[messageId].interval = typingInterval;
    }, initialDelay);
  };
  
  /**
   * Cancel typing animation for a specific message
   * @param {string|number} messageId - ID of the message to cancel
   */
  const cancelTyping = (messageId) => {
    const typingState = typingMessages.value[messageId];
    if (typingState && typingState.interval) {
      clearInterval(typingState.interval);
      delete typingMessages.value[messageId];
    }
  };
  
  /**
   * Check if a message is currently being typed
   * @param {string|number} messageId - ID of the message to check
   * @returns {boolean} True if the message is being typed
   */
  const isTyping = (messageId) => {
    return !!typingMessages.value[messageId];
  };
  
  /**
   * Complete the typing animation immediately for a message
   * @param {string|number} messageId - ID of the message to complete
   * @param {Function} callback - Callback to execute with the complete text
   */
  const completeTyping = (messageId, callback) => {
    const typingState = typingMessages.value[messageId];
    if (typingState) {
      clearInterval(typingState.interval);
      callback(typingState.fullText);
      delete typingMessages.value[messageId];
    }
  };
  
  /**
   * Cancel all active typing animations
   */
  const cancelAllTyping = () => {
    Object.entries(typingMessages.value).forEach(([messageId, state]) => {
      if (state.interval) {
        clearInterval(state.interval);
      }
    });
    typingMessages.value = {};
  };
  
  return {
    typingMessages,
    currentTypingMessage,
    simulateTyping,
    cancelTyping,
    isTyping,
    completeTyping,
    cancelAllTyping
  };
} 