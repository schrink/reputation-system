import { ref, computed } from 'vue';

export function useTypingEffect() {
  // Store info about currently typing messages
  const typingMessages = ref({});
  
  // Computed property to get the current typing message
  const currentTypingMessage = computed(() => {
    const activeMessages = Object.entries(typingMessages.value);
    return activeMessages.length > 0 ? activeMessages[0][1] : null;
  });
  
  // Track performance issues - if we detect slowdowns, we'll adapt
  const performanceIssues = ref(false);
  let lastPerformanceCheck = Date.now();
  let pendingTimeouts = [];
  
  /**
   * Simulate typing effect for a given message
   * @param {string|number} messageId - Unique identifier for the message
   * @param {string} fullText - The complete text to be displayed
   * @param {Function} callback - Callback function that receives the current text
   * @param {Object} options - Configuration options { speed, initialDelay, completeDelay, onComplete }
   */
  const simulateTyping = (messageId, fullText, callback, options = {}) => {
    // Default options
    const defaults = {
      speed: 15, // Default typing speed (ms per character)
      initialDelay: 300, // Default initial delay (ms)
      completeDelay: 500, // Default delay after completion (ms)
      onComplete: null // Callback to trigger when typing is complete
    };
    
    // Merge provided options with defaults
    const config = { ...defaults, ...options };
    
    // Adjust speed if performance issues detected
    if (performanceIssues.value) {
      // Reduce speed (higher number = slower typing) for better performance
      config.speed = Math.min(config.speed, 5);
      
      // If text is very long, use an even faster speed
      if (fullText.length > 500) {
        config.speed = 2;
      }
    }
    
    // If a message with the same ID is already typing, cancel it first
    if (typingMessages.value[messageId]) {
      cancelTyping(messageId);
    }

    // Basic check for empty content
    if (!fullText || fullText.trim() === '') {
      callback(''); // Ensure callback is called even with empty text
      if (config.onComplete) config.onComplete(); // Call onComplete callback if provided
      return;
    }

    // Create typing state for this message
    typingMessages.value[messageId] = {
      id: messageId,
      fullText,
      displayedContent: '',
      index: 0,
      interval: null,
      complete: false,
      onComplete: config.onComplete, // Store the onComplete callback
      lastUpdateTime: Date.now()
    };
    
    // Improved performance-oriented typing function
    const executeTyping = () => {
      const typingState = typingMessages.value[messageId];
      if (!typingState) return;

      // Check if we need to batch characters for better performance
      const now = Date.now();
      const timeSinceLastCheck = now - lastPerformanceCheck;
      
      // Check for performance issues (if typing is taking too long)
      if (timeSinceLastCheck > 1000) { // Once per second
        const timeSinceLastUpdate = now - typingState.lastUpdateTime;
        
        // If updates are taking too long, we have performance issues
        if (timeSinceLastUpdate > 50) {
          performanceIssues.value = true;
        }
        
        lastPerformanceCheck = now;
      }
      
      // Determine number of characters to add in this update
      let charsToAdd = 1;
      
      // If performance issues or long text, batch more characters at once
      if (performanceIssues.value) {
        charsToAdd = 2;
        
        if (fullText.length > 500) {
          charsToAdd = 5;
        }
        
        if (fullText.length > 1000) {
          charsToAdd = 10;
        }
      }
      
      // Add characters
      const remainingChars = fullText.length - typingState.index;
      const actualCharsToAdd = Math.min(charsToAdd, remainingChars);
      
      // Update displayed content
      if (actualCharsToAdd > 0) {
        typingState.index += actualCharsToAdd;
        typingState.displayedContent = fullText.substring(0, typingState.index);
        typingState.lastUpdateTime = now;
        
        // Execute callback with current displayed content
        callback(typingState.displayedContent);
      }
      
      // Continue or complete
      if (typingState.index < fullText.length) {
        // Schedule next update
        const timeout = setTimeout(executeTyping, config.speed);
        pendingTimeouts.push(timeout);
      } else {
        // Mark as complete and clear interval
        typingState.complete = true;
        
        // Execute onComplete callback if provided
        if (typingState.onComplete && typeof typingState.onComplete === 'function') {
          typingState.onComplete();
        }
        
        // Brief pause at the end before clearing typing state
        const timeout = setTimeout(() => {
          if (typingMessages.value[messageId]) {
            delete typingMessages.value[messageId];
          }
        }, config.completeDelay);
        
        pendingTimeouts.push(timeout);
      }
    };
    
    // Add initial delay before typing starts
    const startTimeout = setTimeout(() => {
      // Ensure the state still exists after the delay
      if (!typingMessages.value[messageId]) return;
      executeTyping();
    }, config.initialDelay);
    
    pendingTimeouts.push(startTimeout);
  };
  
  /**
   * Cancel typing animation for a specific message
   * @param {string|number} messageId - ID of the message to cancel
   */
  const cancelTyping = (messageId) => {
    const typingState = typingMessages.value[messageId];
    if (typingState) {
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
      callback(typingState.fullText);
      delete typingMessages.value[messageId];
    }
  };
  
  /**
   * Cancel all active typing animations
   */
  const cancelAllTyping = () => {
    Object.keys(typingMessages.value).forEach(messageId => {
      delete typingMessages.value[messageId];
    });
    
    // Clear all pending timeouts
    pendingTimeouts.forEach(timeoutId => {
      clearTimeout(timeoutId);
    });
    pendingTimeouts = [];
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