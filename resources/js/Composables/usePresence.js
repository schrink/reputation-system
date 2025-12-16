import { ref, onMounted, onUnmounted, reactive, toRef } from 'vue';
import { usePage } from '@inertiajs/vue3';

/**
 * Create a quieter radar blip detection sound
 */
const createDetectionSound = () => {
  try {
    const audioContext = new (window.AudioContext || window.webkitAudioContext)();
    const oscillator = audioContext.createOscillator();
    const gainNode = audioContext.createGain();
    
    oscillator.type = 'sine';
    oscillator.frequency.setValueAtTime(650, audioContext.currentTime);
    
    gainNode.gain.setValueAtTime(0, audioContext.currentTime);
    gainNode.gain.linearRampToValueAtTime(0.2, audioContext.currentTime + 0.01);
    gainNode.gain.linearRampToValueAtTime(0, audioContext.currentTime + 0.1);
    
    oscillator.connect(gainNode);
    gainNode.connect(audioContext.destination);
    
    oscillator.start();
    oscillator.stop(audioContext.currentTime + 0.1);
  } catch (error) {
    console.error('Failed to play detection sound:', error);
  }
};

// Create singleton state that persists across component instances
const sharedState = reactive({
  activeUsers: [],
  previousUserIds: new Set(),
  isConnected: false,
  presenceChannel: null,
  initialLoadComplete: false, // Flag to track initial load vs. subsequent joins
  lastRefresh: 0 // Track the timestamp of the last refresh
});

/**
 * A composable to handle user presence across all authenticated pages
 * 
 * @returns {Object} - Presence state and methods
 */
export function usePresence() {
  // Use toRef to create a reactive reference to the activeUsers property in sharedState
  const activeUsers = toRef(sharedState, 'activeUsers');
  const isConnected = toRef(sharedState, 'isConnected');

  /**
   * Check if current domain is REP_DOMAIN
   */
  const isOnRepDomain = (page) => {
    if (typeof window === 'undefined') return false;
    const repDomain = page.props.rep_domain;
    if (!repDomain) return false;
    return window.location.hostname === repDomain;
  };

  /**
   * Initialize presence channel connection
   */
  const connectToPresence = (forceReconnect = false) => {
    const page = usePage();

    // Check if we're on REP_DOMAIN - only connect on reputation domain
    if (!isOnRepDomain(page)) {
      // Disconnect if we were previously connected (e.g., user navigated away from REP_DOMAIN)
      if (sharedState.presenceChannel) {
        disconnectFromPresence();
      }
      sharedState.isConnected = false;
      return;
    }

    // Check if user is authenticated
    if (!page.props.auth.user) {
       // console.log('User not authenticated. Skipping presence connection.');
        sharedState.isConnected = false; // Ensure isConnected reflects the state
        return;
    }

    if (!window.Echo) {
      console.error('Echo is not available. Presence functionality disabled.');
      return;
    }

    // If already connected and not forcing reconnection, don't reconnect
    if (sharedState.presenceChannel && !forceReconnect) {
      console.log('Already connected to radar presence channel');
      return;
    }
    
    // If we were already connected, disconnect first
    if (sharedState.presenceChannel) {
      disconnectFromPresence();
    }
    
    console.log('Connecting to radar presence channel...');
    sharedState.lastRefresh = Date.now();
    
    // Connect to presence channel
    sharedState.presenceChannel = window.Echo.join('radar')
      .here((users) => {
        console.log('Initial users in radar channel:', users.length);
        
        // Store initial user IDs without playing sound, this is a page load not a new join
        const userIds = new Set(users.map(user => user.id));
        userIds.forEach(id => sharedState.previousUserIds.add(id));
        
        // Update the shared state directly
        sharedState.activeUsers = [...users]; // Create a new array to ensure reactivity
        sharedState.isConnected = true;
        sharedState.initialLoadComplete = true; // Mark initial load as complete
        
        console.log('Updated activeUsers with', sharedState.activeUsers.length, 'users');
      })
      .joining((user) => {
        console.log('User joining radar:', user.name);
        
        // Only play sound if:
        // 1. Initial load is complete (not during page refresh)
        // 2. This is truly a new user we haven't seen before
        if (sharedState.initialLoadComplete && !sharedState.previousUserIds.has(user.id)) {
          console.log('New user detected, playing sound');
          createDetectionSound();
        }
        
        // Add user to known users set
        sharedState.previousUserIds.add(user.id);
        
        // Find and remove the user if they already exist (to avoid duplicates)
        const existingUserIndex = sharedState.activeUsers.findIndex(u => u.id === user.id);
        if (existingUserIndex !== -1) {
          sharedState.activeUsers.splice(existingUserIndex, 1);
        }
        
        // Add the user to the active users array and ensure reactivity
        sharedState.activeUsers = [...sharedState.activeUsers, user];
        sharedState.isConnected = true;
      })
      .leaving((user) => {
        console.log('User leaving radar:', user.name);
        
        // Remove the user from active users
        sharedState.activeUsers = sharedState.activeUsers.filter(u => u.id !== user.id);
        
        // Note: We don't remove from previousUserIds on purpose
        // This prevents playing the sound again if a user rejoins after briefly disconnecting
      })
      .error((error) => {
        console.error('Echo presence connection error:', error);
        sharedState.isConnected = false;
        
        // Attempt to reconnect after a delay
        setTimeout(() => {
          connectToPresence(true);
        }, 5000);
      });
  };

  /**
   * Disconnect from presence channel
   */
  const disconnectFromPresence = () => {
    if (sharedState.presenceChannel && window.Echo) {
      console.log('Leaving radar presence channel');
      window.Echo.leave('radar');
      sharedState.presenceChannel = null;
      sharedState.isConnected = false;
    }
  };

  /**
   * Force refresh of user list from server
   */
  const refreshUserList = () => {
    // Prevent rapid refreshes (max once per second)
    const now = Date.now();
    if (now - sharedState.lastRefresh < 1000) {
      console.log('Refresh throttled. Try again in a moment.');
      return;
    }
    
    console.log('Refreshing user list');
    connectToPresence(true);
  };

  // Connect on mount if not already connected or if it's been more than 30 seconds since last refresh
  onMounted(() => {
    const now = Date.now();
    const page = usePage();

    // Only connect if on REP_DOMAIN
    if (!isOnRepDomain(page)) {
      console.log('Skipping presence connection.');
      // Disconnect if we were previously connected
      if (sharedState.presenceChannel) {
        disconnectFromPresence();
      }
      sharedState.isConnected = false;
      return;
    }

    // Connect only if authenticated and not already connected or if it's been a while
    if (page.props.auth.user && (!sharedState.isConnected || now - sharedState.lastRefresh > 30000)) {
      connectToPresence();
    } else if (!page.props.auth.user) {
        console.log('User not authenticated on mount. Skipping presence connection.');
        sharedState.isConnected = false; // Ensure isConnected reflects the state
    } else {
      console.log('Using existing presence connection with', sharedState.activeUsers.length, 'users');
    }
  });

  // We don't disconnect on unmount to maintain presence across page navigation
  onUnmounted(() => {
    // Only disconnect on user logout or when explicitly called
  });

  return {
    isConnected,
    activeUsers,
    connectToPresence,
    disconnectFromPresence,
    refreshUserList
  };
} 