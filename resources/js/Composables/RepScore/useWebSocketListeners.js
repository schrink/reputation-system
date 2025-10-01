import { ref, onUnmounted } from 'vue';
import { useSound } from './useSound';

export function useWebSocketListeners(userId, messageHandler) {
  const { createMessageReceivedSound } = useSound();
  const isConnected = ref(false);
  let publicChannelListener = null;
  let privateChannelListener = null;
  
  /**
   * Initialize WebSocket listeners for real-time chat
   */
  const setupWebSocketListeners = () => {
    if (!window.Echo) {
      console.error('Echo is not available. WebSocket functionality disabled.');
      return;
    }
    
    // Clean up any existing listeners first
    cleanupWebSocketListeners();
    
    // Listen for public messages on the space.chat.public channel
    publicChannelListener = window.Echo.channel('space.chat.public')
      .listen('.NewSpaceMessage', (e) => {
        // Ignore direct messages (handled by private listener) and duplicates
        if (e.type === 'direct') return;
        
        // Add the message via callback if it's not a direct message
        if (messageHandler && typeof messageHandler === 'function') {
          messageHandler(e);
        }
        
        isConnected.value = true;
      });
    
    // Listen for direct messages on the user's private channel
    if (userId) {
      privateChannelListener = window.Echo.private(`space.chat.${userId}`)
        .listen('.NewSpaceMessage', (e) => {
          // Handle direct messages via callback
          if (messageHandler && typeof messageHandler === 'function') {
            messageHandler(e);
            
            // Play sound only if the user is the receiver
            if (e.receiver && e.receiver.id === userId) {
              createMessageReceivedSound();
            }
          }
          
          isConnected.value = true;
        });
    }
  };
  
  /**
   * Remove all WebSocket listeners
   */
  const cleanupWebSocketListeners = () => {
    if (!window.Echo) return;
    
    if (publicChannelListener) {
      window.Echo.leave('space.chat.public');
      publicChannelListener = null;
    }
    
    if (privateChannelListener && userId) {
      window.Echo.leave(`space.chat.${userId}`);
      privateChannelListener = null;
    }
    
    isConnected.value = false;
  };
  
  /**
   * Reconnect WebSocket listeners if they've been disconnected
   */
  const reconnectWebSocketListeners = () => {
    cleanupWebSocketListeners();
    setupWebSocketListeners();
  };
  
  // Clean up listeners when component unmounts
  onUnmounted(() => {
    cleanupWebSocketListeners();
  });
  
  return {
    isConnected,
    setupWebSocketListeners,
    cleanupWebSocketListeners,
    reconnectWebSocketListeners
  };
} 