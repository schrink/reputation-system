<script setup>
import { ref, onMounted, onUnmounted, watch, computed, nextTick } from 'vue';
import { usePage } from '@inertiajs/vue3';
import axios from 'axios';
import MarkdownIt from 'markdown-it';
import { marked } from 'marked';
// Import Lucide icons
import { Shield, Zap, Gauge, Battery, Stars, Ship, Cpu, Mail, Reply, X, BookUser } from 'lucide-vue-next';

const md = new MarkdownIt({
  html: false,
  linkify: true,
  typographer: true,
  breaks: true
});

// Typing effect for HAL8 messages
const typingSpeed = 50; // ms per character - slower for more terminal-like effect
const typingMessages = ref(new Map()); // Store messages being typed

// Function to simulate typing effect
const simulateTyping = (messageId, fullText, callback) => {
  typingMessages.value.set(messageId, { fullText, displayedContent: '', index: 0 });

  const typingInterval = setInterval(() => {
    const typingInfo = typingMessages.value.get(messageId);
    if (typingInfo.index < typingInfo.fullText.length) {
      typingInfo.displayedContent = typingInfo.fullText.substring(0, typingInfo.index + 1);
      typingInfo.index++;
      callback(typingInfo.displayedContent);
    } else {
      clearInterval(typingInterval);

      // Brief pause at the end to indicate completion
      setTimeout(() => {
        typingMessages.value.delete(messageId);
      }, 500);
    }
  }, 50); // Slowed down for a more terminal-like effect
};

// Add sound for new messages
const messageSound = new Audio();
messageSound.src = 'data:audio/wav;base64,UklGRiQAAABXQVZFZm10IBAAAAABAAEARKwAAIhYAQACABAAZGF0YQAAAAA='; // Empty audio to initialize
let messageSoundLoaded = false;

// Create a message sent sound (higher pitch)
const createMessageSentSound = () => {
  try {
    const context = new (window.AudioContext || window.webkitAudioContext)();
    const gainNode = context.createGain();
    gainNode.gain.value = 0.2; // Low volume

    const oscillator = context.createOscillator();
    oscillator.type = 'sine';
    oscillator.frequency.setValueAtTime(1800, context.currentTime);
    oscillator.connect(gainNode);

    gainNode.connect(context.destination);

    oscillator.start();
    oscillator.stop(context.currentTime + 0.1);

    // Add a higher beep for sent messages
    setTimeout(() => {
      const osc2 = context.createOscillator();
      const gain2 = context.createGain();
      gain2.gain.value = 0.15;
      osc2.type = 'sine';
      osc2.frequency.setValueAtTime(2200, context.currentTime);
      osc2.connect(gain2);
      gain2.connect(context.destination);
      osc2.start();
      osc2.stop(context.currentTime + 0.05);
    }, 120);
  } catch (e) {
    console.error('Error playing sent sound:', e);
  }
};

// Create a message received sound (lower pitch)
const createMessageReceivedSound = () => {
  try {
    const context = new (window.AudioContext || window.webkitAudioContext)();
    const gainNode = context.createGain();
    gainNode.gain.value = 0.2; // Low volume

    const oscillator = context.createOscillator();
    oscillator.type = 'sine';
    oscillator.frequency.setValueAtTime(980, context.currentTime);
    oscillator.connect(gainNode);

    gainNode.connect(context.destination);

    oscillator.start();
    oscillator.stop(context.currentTime + 0.1);

    // Add a second lower tone
    setTimeout(() => {
      const osc2 = context.createOscillator();
      const gain2 = context.createGain();
      gain2.gain.value = 0.15;
      osc2.type = 'sine';
      osc2.frequency.setValueAtTime(1200, context.currentTime);
      osc2.connect(gain2);
      gain2.connect(context.destination);
      osc2.start();
      osc2.stop(context.currentTime + 0.05);
    }, 120);
  } catch (e) {
    console.error('Error playing received sound:', e);
  }
};

// Load message sound
const loadMessageSound = () => {
  if (messageSoundLoaded) return;

  fetch('/audio/message-click.mp3')
    .then(response => {
      if (response.ok) return response.blob();
      throw new Error('Sound file not found');
    })
    .then(blob => {
      messageSound.src = URL.createObjectURL(blob);
      messageSoundLoaded = true;
    })
    .catch(err => {
      console.log('Using synthesized sound instead');
      messageSoundLoaded = true; // Mark as loaded even if it failed
    });
};

const playMessageSound = () => {
  if (messageSoundLoaded && messageSound.src) {
    messageSound.currentTime = 0;
    messageSound.play().catch(e => {
      // Fallback to synthesized sound if audio playback fails
      createMessageSentSound();
    });
  } else {
    createMessageSentSound();
  }
};

const page = usePage();
const user = computed(() => page.props.auth.user);

// Power state
const isPowered = ref(true);

// Recording state
const isRecording = ref(false);

// Selected user for direct messaging (exposed to parent)
const selectedUser = ref(null);
defineExpose({ selectedUser });

// Stardate
const calculateStardate = () => {
  const now = new Date();
  const epochHours = Math.floor(now.getTime() / (1000 * 60 * 60));
  const epochNumber = Math.floor(epochHours / (24 * 5));
  const hoursInEpoch = epochHours % (24 * 5);
  return `8.${epochNumber}.${Math.floor(hoursInEpoch)}`;
};

const stardate = ref(calculateStardate());
let stardateInterval;

// Alert status
const alertStatus = ref('GREEN');
const alertOptions = ['GREEN', 'YELLOW', 'RED'];

// Ship status
const shields = ref(85);
const power = ref(62);
const warp = ref(73);
const energy = ref(41);

// Number of animated bars to show per system
const numShieldBars = ref(10);
const numPowerBars = ref(10);
const numWarpBars = ref(10);
const numEnergyBars = ref(10);

// Create arrays for the animated bars
const shieldBars = computed(() => Array.from({ length: numShieldBars.value }, (_, i) => i));
const powerBars = computed(() => Array.from({ length: numPowerBars.value }, (_, i) => i));
const warpBars = computed(() => Array.from({ length: numWarpBars.value }, (_, i) => i));
const energyBars = computed(() => Array.from({ length: numEnergyBars.value }, (_, i) => i));

// Calculate active bars based on current system values
const activeShieldBars = computed(() => Math.floor(shields.value / 10));
const activePowerBars = computed(() => Math.floor(power.value / 10));
const activeWarpBars = computed(() => Math.floor(warp.value / 10));
const activeEnergyBars = computed(() => Math.floor(energy.value / 10));

// For signal quality animation
const signalQuality = ref('green');
const activeSignalBars = ref(5);

// Captain's Log (Messages)
const logContainer = ref(null);
const logEntries = ref([]);
const newLogEntry = ref('');
const replyTo = ref(null); // For storing the message being replied to

// Pagination
const currentPage = ref(1);
const lastPage = ref(1);
const isLoadingMore = ref(false);

// Contacts state
const chatContacts = ref([]);

// Keep track of animation frames
let animationFrameId = null;

// Data stream lines
const dataStreamLines = ref([
  { width: '80%', opacity: 0.7 },
  { width: '60%', opacity: 0.5 },
  { width: '40%', opacity: 0.3 }
]);

// Add message type filter
const messageFilter = ref('broadcast'); // Default to FLEET

// Filtered log entries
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

// Computed property to disable send button
const isSendDisabled = computed(() => {
  return messageFilter.value === 'direct' && !selectedUser.value;
});

// Computed property for placeholder text
const inputPlaceholder = computed(() => {
  if (messageFilter.value === 'hal8') {
    return 'Ask HAL8 ...';
  }
  if (messageFilter.value === 'direct') {
    return selectedUser.value
      ? `Direct message to ${selectedUser.value.category || 'Unknown Craft'} ${selectedUser.value.name}...`
      : 'Select a contact from radar or search below...'; // Updated placeholder
  }
  return 'Enter fleet broadcast message...';
});

// Watch for changes in selectedUser
watch(selectedUser, (newUser, oldUser) => {
  // If a new user is selected (likely from Radar) and we are NOT currently in direct mode, switch to direct mode.
  if (newUser && messageFilter.value !== 'direct') {
    messageFilter.value = 'direct';
    contactSearchTerm.value = ''; // Clear any search term
  }
  // No automatic switching away from direct when newUser is null (deselected from radar)
});

// Helper function to check for potentially garbled messages
const isMessageGarbled = (text) => {
  const cleanedText = text.trim();
  // Don't flag very short messages as garbled
  if (cleanedText.length < 5) return false;

  const totalChars = cleanedText.length;
  let nonAlphaNumericCount = 0;
  let hasVowel = false;

  for (let i = 0; i < totalChars; i++) {
    const char = cleanedText[i].toLowerCase();
    // Check for non-alphanumeric (excluding space)
    if (!((char >= 'a' && char <= 'z') || (char >= '0' && char <= '9') || char === ' ')) {
      nonAlphaNumericCount++;
    }
    // Check for vowel
    if ('aeiou'.includes(char)) {
      hasVowel = true;
    }
  }

  // Calculate ratio of non-alphanumeric characters
  const nonAlphaNumericRatio = totalChars > 0 ? nonAlphaNumericCount / totalChars : 0;

  // Conditions for garbled: High non-alphanumeric ratio (e.g., > 40%) OR no vowels
  const garbled = nonAlphaNumericRatio > 0.4 || !hasVowel;

  if (garbled) {
    console.log(`[Garbled Check] Ratio: ${nonAlphaNumericRatio.toFixed(2)}, Has Vowel: ${hasVowel} -> Garbled`);
  }

  return garbled;
};

// Load messages
const loadMessages = async (page = 1, append = false) => {
  try {
    isLoadingMore.value = true;
    const response = await axios.get('/api/space-messages', {
      params: { page }
    });

    // Process messages to filter out empty ones
    const validMessages = response.data.data.filter(message =>
      message.translated_content && message.translated_content.trim() !== ''
    );

    if (append) {
      // Prepend older messages to the beginning
      logEntries.value = [...validMessages, ...logEntries.value];
    } else {
      // Sort messages in ascending order by ID to ensure newest are at bottom
      logEntries.value = validMessages.sort((a, b) => a.id - b.id);
    }

    currentPage.value = response.data.current_page;
    lastPage.value = response.data.last_page;

    // Find the last HAL8 message for typing effect
    let lastHal8Message = null;
    if (page === 1) {
      for (let i = validMessages.length - 1; i >= 0; i--) {
        if (validMessages[i].type === 'hal8') {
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
      if (!message.translated_content || message.translated_content.trim() === '') {
        return;
      }

      const newMessage = {
        id: message.id,
        timestamp: `STARDATE ${calculateStardate()}`,
        location: message.type === 'direct' ? `PRIVATE CHANNEL - ${message.sender.name}` :
                 message.type === 'hal8' ? 'HAL8 COMPUTER' :
                 message.type === 'broadcast' ? `FLEET BROADCAST - ${message.sender?.name || 'Unknown'}` :
                 'SYSTEM MESSAGE',
        content: message.translated_content,
        priority: getPriorityFromType(message.type),
        type: message.type,
        sender: message.sender,
        receiver: message.receiver,
        reply_to: message.reply_to ? {...message.reply_to, type: message.reply_to.type || null} : null,
        reply_to_id: message.reply_to_id
      };

      // Apply typing effect only to the latest HAL8 message
      // if (message.type === 'hal8' && message.id === lastHal8Message?.id) {
      //   newMessage.content = ''; // Start with empty content for typing effect
      // }

      if (!append) {
        logEntries.value.push(newMessage);
      }

      // Start typing effect for the last HAL8 message
      if (message.type === 'hal8' && message.id === lastHal8Message?.id) {
        simulateTyping(message.id, message.translated_content, (typedContent) => {
          if (typingMessages.value.has(message.id)) {
            typingMessages.value.get(message.id).displayedContent = typedContent;
            scrollToBottom();
          }
        });
      }
    });

    // Always scroll to bottom on initial load
    if (page === 1) {
      scrollToBottom();
    }
  } catch (error) {
    console.error('Error loading messages:', error);
  } finally {
    isLoadingMore.value = false;
  }
};

const getPriorityFromType = (type) => {
  switch (type) {
    case 'system':
      return 'high';
    case 'achievement':
      return 'medium';
    case 'direct':
      return 'high';
    case 'hal8':
      return 'high';
    default:
      return 'low';
  }
};

// Send a message
const sendMessage = async () => {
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
      // Optionally play an error sound
      // playErrorSound();
      return; // Stop execution
    }
  }

  // --- Proceed with sending if not garbled or not broadcast ---

  playMessageSound();

  const payload = {
    content: originalContent, // Use original content
    type: type,
    reply_to_id: replyTo.value ? replyTo.value.id : null
  };

  if (type === 'direct' && selectedUser.value) {
    // console.log('[CaptainsLog] Preparing direct message. Selected User:', selectedUser.value);
    // console.log('[CaptainsLog] Selected User ID:', selectedUser.value ? selectedUser.value.id : 'undefined');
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

// Toggle reply mode
const toggleReply = (entry) => {
  if (replyTo.value && replyTo.value.id === entry.id) {
    replyTo.value = null;
  } else {
    replyTo.value = entry;

    // Set appropriate message filter based on who we're replying to
    if (entry.type === 'hal8') {
      messageFilter.value = 'hal8';
    } else if (entry.type === 'direct' || (entry.sender && entry.sender.id !== user.value?.id)) {
      messageFilter.value = 'direct';
      selectedUser.value = entry.sender;
    }

    // Focus input after setting reply
    nextTick(() => {
      const input = document.querySelector('.log-input');
      if (input) input.focus();
    });
  }
};

// Scroll to bottom of log entries
const scrollToBottom = () => {
  nextTick(() => { // Wait for DOM update
    if (logContainer.value) {
      logContainer.value.scrollTo({
        top: logContainer.value.scrollHeight, // Scroll to the very bottom
        behavior: 'smooth'
      });
    }
  });
};

// Watch for new messages and scroll/apply typing effect
watch(logEntries, (newEntries, oldEntries) => {
  if (newEntries.length > oldEntries.length) {
    // Find new HAL8 messages
    const newHal8Messages = newEntries.filter(entry =>
      entry.type === 'hal8' &&
      !oldEntries.some(oldEntry => oldEntry.id === entry.id) &&
      !typingMessages.value.has(entry.id)
    );

    newHal8Messages.forEach(entry => {
      simulateTyping(entry.id, entry.content, (text) => {
        const index = logEntries.value.findIndex(item => item.id === entry.id);
        if (index !== -1) {
          logEntries.value[index].typedContent = text;
        }
      });
    });

    // Always scroll to bottom when new messages are added
    scrollToBottom();
  }
}, { deep: true });

// Check scroll position for infinite loading
const handleScroll = (e) => {
  const element = e.target;

  // Load more messages when scrolled to top
  if (element.scrollTop === 0 && !isLoadingMore.value && currentPage.value < lastPage.value) {
    // Keep track of the scroll height before loading more
    const oldScrollHeight = element.scrollHeight;

    currentPage.value++;
    loadMessages(currentPage.value, true).then(() => {
      // After loading, restore scroll position relative to the previous top
      nextTick(() => {
        element.scrollTop = element.scrollHeight - oldScrollHeight;
      });
    });
  }
};

// Play received message sound
const playReceivedMessageSound = () => {
  createMessageReceivedSound();
};

// Setup WebSocket listeners for real-time updates
const setupWebSocketListeners = () => {
  // Listen for public messages on the space.chat.public channel
  window.Echo.channel('space.chat.public')
    .listen('.NewSpaceMessage', (e) => {
      // Ignore direct messages (handled by private listener) and duplicates
      if (e.type === 'direct' || logEntries.value.some(entry => entry.id === e.id)) {
        return;
      }

      // Add the non-direct message
      const newMessage = {
        id: e.id,
        timestamp: `STARDATE ${calculateStardate()}`,
        location: e.type === 'hal8' ? 'HAL8 COMPUTER' :
                  e.type === 'broadcast' ? `FLEET BROADCAST - ${e.sender?.name || 'Unknown'}` :
                  e.type === 'system' ? 'SYSTEM CONTROL' :
                  e.type === 'achievement' ? `ACHIEVEMENT - ${e.sender?.name || 'System'}` :
                  'UNKNOWN SOURCE',
        content: e.translated_content,
        priority: getPriorityFromType(e.type),
        type: e.type,
        sender: e.sender,
        receiver: e.receiver,
        reply_to: e.reply_to
      };

      if (e.type === 'hal8') {
        newMessage.typedContent = '';
        simulateTyping(e.id, e.translated_content, (text) => {
          newMessage.typedContent = text;
          scrollToBottom();
        });
      }

      logEntries.value.push(newMessage);
      scrollToBottom();

      // Perform actions only for the receiver
      if (e.receiver && user.value && e.receiver.id === user.value.id) {
        scrollToBottom(); // Scroll only for the receiver
        playReceivedMessageSound();
      }
    });

  // Listen for direct messages on the user's private channel
  if (user.value) {
    window.Echo.private(`space.chat.${user.value.id}`)
      .listen('.NewSpaceMessage', (e) => {
        // Only add if it's a direct message intended for this user or sent by this user
        // and not already present
        if (e.type === 'direct' && !logEntries.value.some(entry => entry.id === e.id)) {
          const newMessage = {
            id: e.id,
            timestamp: `STARDATE ${calculateStardate()}`,
            location: `PRIVATE CHANNEL - ${e.sender.name}`,
            content: e.translated_content,
            priority: 'high',
            type: 'direct',
            sender: e.sender,
            receiver: e.receiver,
            reply_to: e.reply_to
          };

          logEntries.value.push(newMessage);
          // Play sound only if the user is the receiver
          if (e.receiver && e.receiver.id === user.value.id) {
            scrollToBottom();
            playReceivedMessageSound();
          }
        }
      });
  }
};

// Variable to store the current simulation interval
let systemUpdateInterval;

// Function to set the simulation interval based on system status
function setSimulationInterval() {
  // Clear existing interval if it exists
  if (systemUpdateInterval) {
    clearInterval(systemUpdateInterval);
  }

  // Determine interval timing based on alert status
  let intervalTime = 2000; // Default interval

  if (alertStatus.value === 'RED') {
    intervalTime = 1000; // Faster updates during critical conditions
  } else if (alertStatus.value === 'YELLOW') {
    intervalTime = 1500; // Moderately fast updates during cautionary conditions
  }

  // Set new interval
  systemUpdateInterval = setInterval(() => {
    simulateSystemUpdates();
    // Dynamically adjust interval based on new system status
    if ((alertStatus.value === 'RED' && intervalTime !== 1000) ||
        (alertStatus.value === 'YELLOW' && intervalTime !== 1500) ||
        (alertStatus.value === 'GREEN' && intervalTime !== 2000)) {
      setSimulationInterval();
    }
  }, intervalTime);
}

// Fetch chat contacts
const fetchChatContacts = async () => {
  try {
    const response = await axios.get('/api/chat-contacts');
    chatContacts.value = response.data;
  } catch (error) {
    console.error('Error fetching chat contacts:', error);
  }
};

// Handle selecting a contact from the dropdown
const selectContact = (contact) => {
  selectedUser.value = contact;
  contactSearchTerm.value = ''; // Clear search term after selection
  // Filter is already 'direct', no need to change it
};

// Setup on mount
onMounted(() => {
  loadMessageSound();
  loadMessages();
  fetchChatContacts(); // Fetch contacts on mount
  setupWebSocketListeners();

  // Update stardate every hour
  stardateInterval = setInterval(() => {
    stardate.value = calculateStardate();
  }, 60 * 60 * 1000);

  // Add scroll listener for infinite loading
  const container = document.querySelector('.log-entries');
  if (container) {
    container.addEventListener('scroll', handleScroll);
  }

  // Initialize the system simulation
  simulateSystemUpdates();
  setSimulationInterval();
});

// Cleanup on unmount
onUnmounted(() => {
  clearInterval(stardateInterval);

  // Remove scroll listener
  const container = document.querySelector('.log-entries');
  if (container) {
    container.removeEventListener('scroll', handleScroll);
  }

  // Clean up WebSocket listeners
  if (window.Echo) {
    window.Echo.leaveChannel('space.chat.public');
    if (user.value) {
      window.Echo.leaveChannel(`space.chat.${user.value.id}`);
    }
  }
});

// Random data simulation - just for the demo
function simulateSystemUpdates() {
  // Create more dynamic fluctuations for ship systems
  const shieldDelta = Math.random() * 10 - 5;
  const powerDelta = Math.random() * 8 - 4;
  const warpDelta = Math.random() * 12 - 6;
  const energyDelta = Math.random() * 6 - 3;

  // Occasionally add more dramatic shifts
  if (Math.random() < 0.1) {
    // Dramatic event (10% chance)
    const eventType = Math.floor(Math.random() * 4);
    switch(eventType) {
      case 0: // Shield fluctuation
        shields.value = Math.max(0, Math.min(100, shields.value + (Math.random() > 0.5 ? 15 : -15)));
        break;
      case 1: // Power surge
        power.value = Math.max(0, Math.min(100, power.value + (Math.random() > 0.5 ? 12 : -12)));
        break;
      case 2: // Warp instability
        warp.value = Math.max(0, Math.min(100, warp.value + (Math.random() > 0.5 ? 18 : -18)));
        break;
      case 3: // Energy fluctuation
        energy.value = Math.max(0, Math.min(100, energy.value + (Math.random() > 0.5 ? 10 : -10)));
        break;
    }
  } else {
    // Normal fluctuations
    shields.value = Math.max(0, Math.min(100, shields.value + shieldDelta));
    power.value = Math.max(0, Math.min(100, power.value + powerDelta));
    warp.value = Math.max(0, Math.min(100, warp.value + warpDelta));
    energy.value = Math.max(0, Math.min(100, energy.value + energyDelta));
  }

  // Update alert status based on system values
  if (shields.value < 30 || power.value < 20 || warp.value < 25 || energy.value < 15) {
    alertStatus.value = 'RED';
  } else if (shields.value < 60 || power.value < 40 || warp.value < 50 || energy.value < 30) {
    alertStatus.value = 'YELLOW';
  } else {
    alertStatus.value = 'GREEN';
  }

  // Update signal quality occasionally
  if (Math.random() < 0.1) {
    const signalStrength = Math.floor(Math.random() * 5) + 1;
    activeSignalBars.value = signalStrength;

    if (signalStrength > 3) {
      signalQuality.value = 'green';
    } else if (signalStrength > 1) {
      signalQuality.value = 'yellow';
    } else {
      signalQuality.value = 'red';
    }
  }
}

// Cancel reply mode
const cancelReply = () => {
  replyTo.value = null;
};

// Filter function
const setFilter = (filter) => {
  messageFilter.value = filter;
  contactSearchTerm.value = ''; // Clear search when switching filters
  if (filter !== 'direct') {
    selectedUser.value = null; // Clear selection when leaving direct
  }
};

// Computed property for filtered chat contacts
const filteredChatContacts = computed(() => {
  if (!contactSearchTerm.value) {
    return []; // Don't show dropdown if search is empty
  }
  const searchTerm = contactSearchTerm.value.toLowerCase();
  return chatContacts.value.filter(contact =>
    contact.name.toLowerCase().includes(searchTerm) ||
    (contact.category && contact.category.toLowerCase().includes(searchTerm))
  );
});

// Ref for contact search term
const contactSearchTerm = ref('');
</script>

<template>
  <div class="captain-log-widget">
    <!-- Hardware frame with bolts and metallic texture -->
    <div class="hardware-frame">
      <div class="bolt top-left"></div>
      <div class="bolt top-right"></div>
      <div class="bolt bottom-left"></div>
      <div class="bolt bottom-right"></div>

      <!-- Status lights -->
      <div class="status-lights">
        <div class="status-light" :class="{ 'blink-slow': isPowered }"></div>
        <div class="status-light" :class="{ 'blink-medium': alertStatus === 'YELLOW' || alertStatus === 'RED' }"></div>
        <div class="status-light" :class="{ 'blink-fast': alertStatus === 'RED' }"></div>
      </div>

      <!-- Screen bezel with power indicator -->
      <div class="screen-bezel">
        <div class="power-indicator" :class="{ 'active': isPowered }"></div>
        <div class="model-number">SCC-1701-D</div>
      </div>

      <!-- Screen with glare effect -->
      <div class="screen" :class="{ 'power-off': !isPowered }">
        <div class="screen-glare"></div>

        <!-- Widget header -->
        <div class="widget-header">
          <div class="title-section">
            <h2 class="widget-title">MISSION COMMAND</h2>
            <div class="stardate">STARDATE <span class="glow-text">{{ stardate }}</span></div>
          </div>

          <!-- Ship systems status - redesigned as spacecraft instrument cluster -->
          <div class="instrument-cluster">
            <!-- Signal quality indicator integrated with cluster -->
            <div class="signal-quality" :class="alertStatus.toLowerCase()">
              <div class="signal-led"></div>
              <div class="signal-bars">
                <div class="signal-bar" :class="{'active': alertStatus === 'GREEN' || alertStatus === 'YELLOW' || alertStatus === 'RED'}"></div>
                <div class="signal-bar" :class="{'active': alertStatus === 'GREEN' || alertStatus === 'YELLOW'}"></div>
              </div>
            </div>

            <div class="system-instruments">
              <div class="instrument-row">
                <!-- Shields -->
                <div class="ship-system">
                  <div class="system-header">
                    <div class="system-icon shield-icon">
                      <Shield :size="14" />
                    </div>
                    <div class="system-label">SHIELDS</div>
                    <div class="system-value">{{ shields.toFixed(0) }}%</div>
                  </div>
                  <div class="system-bar-container">
                    <div class="system-bar-background">
                      <div class="system-bar shields" :style="{ width: `${shields}%` }"></div>
                    </div>
                    <!-- Animated bars -->
                    <div class="animated-bars shields">
                      <div
                        v-for="(bar, index) in shieldBars"
                        :key="'shield-'+index"
                        class="animated-bar"
                        :class="{ active: index < activeShieldBars }"
                      ></div>
                    </div>
                  </div>
                </div>

                <!-- Power -->
                <div class="ship-system">
                  <div class="system-header">
                    <div class="system-icon power-icon">
                      <Zap :size="14" />
                    </div>
                    <div class="system-label">POWER</div>
                    <div class="system-value">{{ power.toFixed(0) }}%</div>
                  </div>
                  <div class="system-bar-container">
                    <div class="system-bar-background">
                      <div class="system-bar power" :style="{ width: `${power}%` }"></div>
                    </div>
                    <!-- Animated bars -->
                    <div class="animated-bars power">
                      <div
                        v-for="(bar, index) in powerBars"
                        :key="'power-'+index"
                        class="animated-bar"
                        :class="{ active: index < activePowerBars }"
                      ></div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="instrument-row">
                <!-- Warp -->
                <div class="ship-system">
                  <div class="system-header">
                    <div class="system-icon warp-icon">
                      <Gauge :size="14" />
                    </div>
                    <div class="system-label">WARP</div>
                    <div class="system-value">{{ warp.toFixed(1) }}</div>
                  </div>
                  <div class="system-bar-container">
                    <div class="system-bar-background">
                      <div class="system-bar warp" :style="{ width: `${warp}%` }"></div>
                    </div>
                    <!-- Animated bars -->
                    <div class="animated-bars warp">
                      <div
                        v-for="(bar, index) in warpBars"
                        :key="'warp-'+index"
                        class="animated-bar"
                        :class="{ active: index < activeWarpBars }"
                      ></div>
                    </div>
                  </div>
                </div>

                <!-- Energy usage (dummy indicator for visual balance) -->
                <div class="ship-system">
                  <div class="system-header">
                    <div class="system-icon energy-icon">
                      <svg viewBox="0 0 24 24" width="14" height="14" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M7 2V22M17 2V22M2 12H22M2 7H7M2 17H7M17 7H22M17 17H22" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                      </svg>
                    </div>
                    <div class="system-label">ENERGY</div>
                    <div class="system-value">{{ energy.toFixed(0) }}%</div>
                  </div>
                  <div class="system-bar-container">
                    <div class="system-bar-background">
                      <div class="system-bar energy" :style="{ width: `${energy}%` }"></div>
                    </div>
                    <!-- Animated bars -->
                    <div class="animated-bars energy">
                      <div
                        v-for="(bar, index) in energyBars"
                        :key="'energy-'+index"
                        class="animated-bar"
                        :class="{ active: index < activeEnergyBars }"
                      ></div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div class="status-indicator" :class="alertStatus.toLowerCase()">
            {{ alertStatus }}
          </div>
        </div>

        <!-- Message filter tabs -->
        <div class="message-filter-tabs">
          <button
            @click="setFilter('broadcast')"
            :class="{ active: messageFilter === 'broadcast' }"
            class="filter-tab">
            <Ship :size="14" />
            FLEET
          </button>
          <button
            @click="setFilter('hal8')"
            :class="{ active: messageFilter === 'hal8' }"
            class="filter-tab">
            <Cpu :size="14" />
            HAL8
          </button>
          <button
            @click="setFilter('direct')"
            :class="{ active: messageFilter === 'direct' }"
            class="filter-tab"
          >
            <Mail :size="14" />
            PRIVATE
          </button>
        </div>

        <!-- Contact Search Area (only for PRIVATE) -->
        <div v-if="messageFilter === 'direct'" class="contact-search-area">
          <input
            type="text"
            v-model="contactSearchTerm"
            placeholder="Search contacts or select from radar..."
            class="contact-search-input"
          />
          <div v-if="contactSearchTerm && filteredChatContacts.length > 0" class="contact-search-dropdown">
             <div
                v-for="contact in filteredChatContacts"
                :key="contact.id"
                class="contact-item"
                @click="selectContact(contact)"
              >
                {{ contact.name }} <span class="contact-category">({{ contact.category || 'Unknown' }})</span>
              </div>
          </div>
           <div v-else-if="contactSearchTerm && filteredChatContacts.length === 0" class="no-search-results">
              No matching contacts found.
            </div>
        </div>

        <!-- Main content -->
        <div class="content-section">
          <!-- Log entries -->
          <div class="log-entries" ref="logContainer" :style="{ 'flex-direction': 'column', 'display': 'flex', 'overflow-y': 'auto', 'max-height': '100%' }">
            <div v-for="(entry, index) in filteredLogEntries" :key="index"
                class="log-entry"
                :class="[entry.priority, { 'message-sent': entry.sender && user && entry.sender.id === user.id }]" >
              <div class="log-entry-header">
                <span class="timestamp">{{ entry.timestamp }}</span>
                <span class="location">{{ entry.location }}</span>
              </div>

              <!-- Replied to message -->
              <div v-if="entry.reply_to" class="replied-message">
                <div class="replied-header">
                  <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="9 17 4 12 9 7"></polyline>
                    <path d="M20 18v-2a4 4 0 0 0-4-4H4"></path>
                  </svg>
                  <span>Reply to {{ entry.reply_to.sender && entry.reply_to.sender.name ? entry.reply_to.sender.name : 'Unknown' }}</span>
                </div>
                <div v-if="entry.reply_to && entry.reply_to.type === 'hal8'" class="replied-content" v-html="md.render(entry.reply_to.translated_content || 'No content available')"></div>
                <div v-else class="replied-content">{{ entry.reply_to.translated_content || 'No content available' }}</div>
              </div>

              <!-- Message content with typing effect for HAL8 -->
              <div v-if="entry.type === 'hal8'" class="hal8-message">
                <div class="typing-effect" v-html="entry.typedContent ? marked.parse(entry.typedContent) : ''"></div>
                <span class="cursor" v-if="typingMessages.has(entry.id)">_</span>
              </div>
              <div v-else class="log-content">{{ entry.content }}</div>

              <div class="log-entry-actions">
                <button @click="toggleReply(entry)" class="reply-button">
                  <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="9 17 4 12 9 7"></polyline>
                    <path d="M20 18v-2a4 4 0 0 0-4-4H4"></path>
                  </svg>
                  REPLY
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Input controls -->
        <div class="input-controls">
          <!-- Reply context -->
          <div v-if="replyTo" class="reply-context">
            <div class="reply-header">
              <span class="reply-label">REPLYING TO:</span>
              <button @click="cancelReply" class="cancel-reply">
                <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <line x1="18" y1="6" x2="6" y2="18"></line>
                  <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
              </button>
            </div>
            <div v-if="replyTo.type === 'hal8'" class="reply-content" v-html="md.render(replyTo.content)"></div>
            <div v-else class="reply-content">{{ replyTo.content }}</div>
          </div>

          <div class="input-row">
            <textarea
              v-model="newLogEntry"
              class="log-input"
              :placeholder="inputPlaceholder"
              @keydown.enter.prevent="sendMessage"
              :disabled="messageFilter === 'direct' && !selectedUser"
            ></textarea>
            <button
              @click="sendMessage"
              class="record-button"
              :disabled="messageFilter === 'direct' && !selectedUser"
            >
              <span class="record-icon" :class="{ 'recording': isRecording }"></span>
              {{ messageFilter === 'hal8' ? 'ASK' : 'SEND' }}
            </button>
          </div>
        </div>

        <!-- Data stream animation -->
        <div class="data-stream">
          <div v-for="(line, index) in dataStreamLines" :key="index" class="data-line" :style="{ width: line.width, opacity: line.opacity }"></div>
        </div>

        <!-- Interface scanlines effect -->
        <div class="scanlines"></div>
      </div>
    </div>
  </div>
</template>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;700&display=swap');

.captain-log-widget {
  width: 100%;
  margin: 0 auto;
  font-family: 'Arial', sans-serif;
}

.hardware-frame {
  background: linear-gradient(145deg, #2a2a2a, #1a1a1a);
  border-radius: 8px;
  padding: 12px;
  box-shadow: 0 10px 20px rgba(0, 0, 0, 0.5), 0 0 30px rgba(230, 57, 70, 0.2);
  position: relative;
  border: 1px solid #333;
}

/* Bolts in corners */
.bolt {
  position: absolute;
  width: 12px;
  height: 12px;
  background: radial-gradient(circle at center, #666, #444);
  border-radius: 50%;
  box-shadow: inset 0 0 2px rgba(0, 0, 0, 0.8);
  z-index: 10;
}

.bolt::after {
  content: '';
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  width: 6px;
  height: 1px;
  background-color: #222;
  box-shadow: 0 0 1px rgba(255, 255, 255, 0.3);
}

.top-left {
  top: 6px;
  left: 6px;
}

.top-right {
  top: 6px;
  right: 6px;
}

.bottom-left {
  bottom: 6px;
  left: 6px;
}

.bottom-right {
  bottom: 6px;
  right: 6px;
}

/* Status lights */
.status-lights {
  position: absolute;
  top: 12px;
  left: 50%;
  transform: translateX(-50%);
  display: flex;
  gap: 8px;
}

.status-light {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background-color: #333;
  box-shadow: 0 0 2px rgba(0, 0, 0, 0.5);
}

.status-light.blink-slow {
  background-color: #2a9d8f;
  box-shadow: 0 0 8px #2a9d8f;
  animation: blink 3s infinite;
}

.status-light.blink-medium {
  background-color: #f4a261;
  box-shadow: 0 0 8px #f4a261;
  animation: blink 1.5s infinite;
}

.status-light.blink-fast {
  background-color: #e63946;
  box-shadow: 0 0 8px #e63946;
  animation: blink 0.7s infinite;
}

@keyframes blink {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.3; }
}

.screen-bezel {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0 10px 5px;
  border-bottom: 2px solid #333;
  margin-bottom: 8px;
}

.power-indicator {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background-color: #333;
  box-shadow: 0 0 2px rgba(0, 0, 0, 0.5);
  transition: all 0.3s;
}

.power-indicator.active {
  background-color: #e63946;
  box-shadow: 0 0 8px #e63946;
}

.model-number {
  font-size: 10px;
  color: #666;
  font-family: 'Orbitron', monospace;
}

.screen {
  background-color: #121212;
  border-radius: 4px;
  padding: 15px;
  position: relative;
  overflow: hidden;
  border: 1px solid #333;
  box-shadow: inset 0 0 10px rgba(0, 0, 0, 0.8);
  transition: all 0.2s;
}

.screen.power-off {
  background-color: #0a0a0a;
  box-shadow: inset 0 0 5px rgba(0, 0, 0, 0.9);
}

.screen.power-off * {
  opacity: 0;
}

.screen-glare {
  position: absolute;
  top: -50%;
  left: -50%;
  width: 200%;
  height: 200%;
  background: radial-gradient(ellipse at center, rgba(255, 255, 255, 0.05) 0%, rgba(255, 255, 255, 0) 70%);
  pointer-events: none;
  z-index: 5;
}

.widget-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 15px;
  border-bottom: 1px solid #333;
  padding-bottom: 12px;
  background: linear-gradient(180deg, rgba(30,30,30,1) 0%, rgba(18,18,18,1) 100%);
  border-radius: 5px 5px 0 0;
  padding: 12px;
  box-shadow: inset 0 0 10px rgba(0, 0, 0, 0.3);
  position: relative;
  overflow: hidden;
  gap: 10px;
}

.widget-header::before {
  content: '';
  position: absolute;
  left: 0;
  top: 0;
  right: 0;
  height: 2px;
  background: linear-gradient(90deg, transparent, rgba(230, 57, 70, 0.7), transparent);
  animation: scan-line 4s infinite linear;
}

@keyframes scan-line {
  0% { transform: translateX(-100%); }
  100% { transform: translateX(100%); }
}

.title-section {
  display: flex;
  flex-direction: column;
}

.widget-title {
  font-family: 'Orbitron', sans-serif;
  font-size: 20px;
  font-weight: 700;
  color: #e63946;
  margin: 0;
  text-shadow: 0 0 10px rgba(230, 57, 70, 0.7);
  letter-spacing: 1px;
}

.stardate {
  font-size: 12px;
  color: #999;
  margin-top: 2px;
  font-family: 'Orbitron', sans-serif;
  letter-spacing: 0.5px;
}

.glow-text {
  color: #f4a261;
  text-shadow: 0 0 5px rgba(244, 162, 97, 0.7);
}

.status-indicator {
  display: none; /* Hide this since we integrated it into the instrument cluster */
}

@keyframes blink-slow {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.3; }
}

@keyframes blink-medium {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.3; }
}

@keyframes blink-fast {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.4; }
}

/* Content section */
.content-section {
  display: grid;
  grid-template-columns: 1fr;
  gap: 20px;
  margin-bottom: 20px;
}

/* Log entries */
.log-entries {
  height: 400px;
  overflow-y: auto;
  padding-right: 8px;
  margin-right: -5px;
  scrollbar-width: thin;
  scrollbar-color: #444 #121212;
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
  max-width: 90%; /* Limit max width */
  align-self: flex-start; /* Default alignment for received messages */
}

/* Styles for messages sent by the current user */
.log-entry.message-sent {
  background-color: rgba(40, 45, 55, 0.7); /* Slightly different background */
  border-left: none;
  border-right: 3px solid #2a9d8f; /* Different border side and color */
  align-self: flex-end; /* Align sent messages to the right */
}

.log-entry.high {
  border-left-color: #e63946;
  border-right-color: #e63946; /* Keep priority color on the right border for sent */
}

.log-entry.medium.message-sent {
  border-right-color: #f4a261;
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

/* Typing effect */
.typing-effect {
  font-family: 'JetBrains Mono', monospace;
  color: #3f3;
  white-space: pre-wrap;
}
.typing-effect :deep(p) {
  margin-bottom: 0.5rem;
}
.typing-effect :deep(code) {
  background-color: rgba(0, 0, 0, 0.3);
  padding: 2px 4px;
  border-radius: 3px;
}
.cursor {
  display: inline-block;
  width: 0.6em;
  height: 1em;
  background-color: #3f3;
  animation: blink 1s step-end infinite;
  vertical-align: text-bottom;
}

/* Markdown styles */
.log-content a {
  color: #e63946;
  text-decoration: underline;
}

.log-content code {
  background-color: rgba(30, 30, 30, 0.6);
  padding: 2px 4px;
  border-radius: 3px;
  font-family: monospace;
  color: #2a9d8f;
}

.log-content pre {
  background-color: rgba(30, 30, 30, 0.6);
  border-radius: 3px;
  padding: 8px;
  margin: 8px 0;
  overflow-x: auto;
}

.log-content pre code {
  background-color: transparent;
  padding: 0;
}

.log-content ul, .log-content ol {
  padding-left: 20px;
  margin: 8px 0;
}

.log-content li {
  margin-bottom: 4px;
}

.log-content p {
  margin-bottom: 8px;
}

.log-content strong, .log-content b {
  color: #f4a261;
}

.log-content em, .log-content i {
  font-style: italic;
  opacity: 0.8;
}

.log-content h1, .log-content h2, .log-content h3, .log-content h4 {
  color: #e63946;
  margin: 12px 0 8px;
  font-family: 'Orbitron', sans-serif;
}

.log-content h1 {
  font-size: 18px;
}

.log-content h2 {
  font-size: 16px;
}

.log-content h3 {
  font-size: 14px;
}

/* Input controls */
.input-controls {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin-top: 15px;
}

.input-row {
  display: flex;
  gap: 8px;
}

.message-type-selector {
  display: flex;
  width: 100%;
  margin-bottom: 10px;
}

.message-type-toggle {
  display: flex;
  flex-direction: row;
  justify-content: space-between;
  width: 100%;
  gap: 8px;
}

.message-type-toggle label {
  flex: 1;
  position: relative;
  cursor: pointer;
  border: 1px solid #333;
  border-radius: 4px;
  padding: 6px;
  color: #999;
  font-size: 10px;
  background-color: #1a1a1a;
  transition: all 0.3s ease;
  text-align: center;
  display: flex;
  align-items: center;
  justify-content: center;
  max-width: 33%;
}

.toggle-label {
  display: flex;
  align-items: center;
  gap: 4px;
  font-family: 'Orbitron', sans-serif;
  letter-spacing: 0.5px;
}

/* Add back the missing styles */
.message-type-toggle label.active {
  border-color: #e63946;
  color: #fff;
  background-color: rgba(230, 57, 70, 0.2);
  box-shadow: 0 0 8px rgba(230, 57, 70, 0.3);
}

.message-type-toggle label.disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.message-type-toggle input {
  position: absolute;
  opacity: 0;
  cursor: pointer;
  height: 0;
  width: 0;
}

.toggle-label svg {
  flex-shrink: 0;
}

.toggle-label {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.log-input {
  background-color: #1a1a1a;
  border: 1px solid #333;
  color: #ccc;
  padding: 6px 8px;
  font-size: 12px;
  border-radius: 3px;
  flex-grow: 1;
  resize: none;
  height: 60px;
}

.record-button {
  background-color: #e63946;
  color: #fff;
  border: none;
  border-radius: 3px;
  padding: 0 15px;
  font-size: 12px;
  font-weight: bold;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 5px;
  transition: all 0.2s;
  font-family: 'Orbitron', sans-serif;
  box-shadow: 0 0 10px rgba(230, 57, 70, 0.5);
}

.record-button:hover {
  background-color: #c1121f;
  box-shadow: 0 0 15px rgba(230, 57, 70, 0.7);
}

.record-icon {
  width: 8px;
  height: 8px;
  background-color: #fff;
  border-radius: 50%;
  box-shadow: 0 0 5px rgba(255, 255, 255, 0.5);
}

.record-icon.recording {
  animation: recording-pulse 0.8s infinite;
}

@keyframes recording-pulse {
  0%, 100% { transform: scale(1); background-color: #fff; }
  50% { transform: scale(1.3); background-color: #ff8080; box-shadow: 0 0 10px rgba(255, 255, 255, 0.8); }
}

/* Data stream animation */
.data-stream {
  height: 20px;
  margin-top: 15px;
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.data-line {
  height: 2px;
  background-color: #2a9d8f;
  border-radius: 1px;
  transition: all 0.5s;
  box-shadow: 0 0 5px rgba(42, 157, 143, 0.5);
}

/* Scanlines effect */
.scanlines {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: linear-gradient(
    to bottom,
    rgba(255, 255, 255, 0.03) 50%,
    rgba(0, 0, 0, 0.03) 50%
  );
  background-size: 100% 4px;
  pointer-events: none;
  z-index: 2;
  opacity: 0.3;
}

/* CRT flicker effect */
@keyframes flicker {
  0% { opacity: 0.60; }
  5% { opacity: 0.95; }
  10% { opacity: 0.97; }
  15% { opacity: 0.95; }
  20% { opacity: 0.97; }
  25% { opacity: 0.95; }
  30% { opacity: 0.97; }
  35% { opacity: 0.95; }
  40% { opacity: 0.97; }
  45% { opacity: 0.95; }
  50% { opacity: 0.97; }
  55% { opacity: 0.95; }
  60% { opacity: 0.97; }
  65% { opacity: 0.95; }
  70% { opacity: 0.97; }
  75% { opacity: 0.95; }
  80% { opacity: 0.97; }
  85% { opacity: 0.95; }
  90% { opacity: 0.97; }
  95% { opacity: 0.95; }
  100% { opacity: 0.97; }
}

.screen::before {
  content: "";
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(18, 18, 18, 0.03);
  z-index: 3;
  pointer-events: none;
  animation: flicker 0.3s infinite;
}

/* Responsive adjustments */
@media (max-width: 500px) {
  .content-section {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 768px) {
  .message-type-toggle {
    flex-direction: row;
  }

  .message-type-toggle label {
    width: auto;
  }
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

.reply-context {
  background-color: rgba(20, 20, 20, 0.8);
  border-left: 3px solid #e63946;
  padding: 10px;
  margin-bottom: 12px;
  border-radius: 6px;
  box-shadow: 0 2px 8px rgba(230, 57, 70, 0.25);
}

.reply-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 6px;
  padding-bottom: 4px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.reply-label {
  font-size: 11px;
  color: #e63946;
  font-family: 'Orbitron', sans-serif;
  font-weight: bold;
}

.cancel-reply {
  background: transparent;
  border: none;
  color: #888;
  padding: 3px;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 3px;
  transition: all 0.2s;
}

.cancel-reply:hover {
  color: #e63946;
  background-color: rgba(230, 57, 70, 0.1);
}

.reply-content {
  color: #aaa;
  font-size: 12px;
  line-height: 1.4;
  max-height: 60px;
  overflow-y: auto;
  padding-right: 5px;
  word-break: break-word;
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

/* Message filter tabs */
.message-filter-tabs {
  display: flex;
  gap: 5px;
  margin-bottom: 10px;
  border-bottom: 1px solid #333;
  padding-bottom: 8px;
}

.filter-tab {
  background-color: #1a1a1a;
  border: 1px solid #333;
  border-radius: 4px;
  color: #999;
  font-family: 'Orbitron', sans-serif;
  font-size: 11px;
  padding: 4px 8px;
  cursor: pointer;
  transition: all 0.2s;
  letter-spacing: 0.5px;
  flex: 1;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 4px;
  height: 24px;
}

.filter-tab svg {
  width: 14px;
  height: 14px;
}

.filter-tab:hover {
  background-color: #252525;
  color: #ccc;
}

.filter-tab.active {
  background-color: rgba(230, 57, 70, 0.2);
  color: #fff;
  border-color: #e63946;
  box-shadow: 0 0 8px rgba(230, 57, 70, 0.3);
  position: relative;
}

.filter-tab.active::after {
  content: '';
  position: absolute;
  bottom: -8px; /* Adjust to sit below the border */
  left: 50%;
  transform: translateX(-50%);
  width: 0;
  height: 0;
  border-left: 5px solid transparent;
  border-right: 5px solid transparent;
  border-top: 5px solid #e63946;
}

.filter-tab:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  background-color: #151515; /* Darker background when disabled */
  color: #666;
  box-shadow: none;
}

.filter-tab:disabled:hover {
  background-color: #151515; /* Keep background same on hover when disabled */
  color: #666;
}

.filter-tab:disabled::after {
  content: none; /* Remove the active indicator arrow when disabled */
}

.scroll-to-bottom {
  position: absolute;
  bottom: 120px;
  right: 20px;
  width: 40px;
  height: 40px;
  background: rgba(15, 25, 40, 0.8);
  border: 1px solid var(--accent-color);
  border-radius: 50%;
  color: var(--accent-color);
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  z-index: 10;
  box-shadow: 0 0 10px rgba(33, 209, 255, 0.3);
  transition: all 0.2s ease;
}

.scroll-to-bottom:hover {
  background: rgba(33, 209, 255, 0.2);
  transform: scale(1.1);
}

/* Ship systems in header */
.instrument-cluster {
  display: flex;
  flex-direction: column;
  gap: 10px;
  background: linear-gradient(to bottom, #1a1a1a, #0d0d0d);
  border: 1px solid #333;
  border-radius: 5px;
  padding: 8px;
  box-shadow: inset 0 0 10px rgba(0, 0, 0, 0.5);
  position: relative;
}

.system-instruments {
  display: flex;
  gap: 15px;
  align-items: center;
}

.instrument-row {
  display: flex;
  justify-content: space-between;
  margin-bottom: 12px;
  gap: 10px;
}

.ship-system {
  position: relative;
  flex: 1;
  background: linear-gradient(180deg, rgba(30, 30, 30, 0.8) 0%, rgba(20, 20, 20, 0.9) 100%);
  border-radius: 4px;
  padding: 8px;
  border: 1px solid rgba(100, 100, 100, 0.2);
  box-shadow: inset 0 0 5px rgba(0, 0, 0, 0.5);
}

.system-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
  padding-bottom: 4px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.1);
}

.system-icon {
  width: 14px;
  height: 14px;
  margin-right: 4px;
}

.system-label {
  font-family: 'Orbitron', monospace;
  font-size: 10px;
  color: #999;
  margin-top: 3px;
  letter-spacing: 0.5px;
}

.system-value {
  font-family: 'Orbitron', monospace;
  font-size: 12px;
  font-weight: bold;
  color: #fff;
  min-width: 40px;
  text-align: right;
}

.system-bar-container {
  height: 10px;
  background-color: rgba(0, 0, 0, 0.3);
  border-radius: 2px;
  overflow: hidden;
}

.system-bar-background {
  height: 100%;
  background-color: rgba(255, 255, 255, 0.1);
  border-radius: 2px;
  overflow: hidden;
}

.system-bar {
  height: 100%;
  border-radius: 2px;
  transition: width 0.5s;
}

.system-bar.shields {
  background: linear-gradient(90deg, #481d1d 0%, #e63946 100%);
  box-shadow: 0 0 8px rgba(230, 57, 70, 0.7);
}

.system-bar.power {
  background: linear-gradient(90deg, #54370e 0%, #f5841f 100%);
  box-shadow: 0 0 8px rgba(245, 132, 31, 0.7);
}

.system-bar.warp {
  background: linear-gradient(90deg, #163832 0%, #2a9d8f 100%);
  box-shadow: 0 0 8px rgba(42, 157, 143, 0.7);
}

.system-bar.energy {
  background: linear-gradient(90deg, #26295c 0%, #4361ee 100%);
  box-shadow: 0 0 8px rgba(67, 97, 238, 0.7);
}

.tick-marks {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  display: flex;
  justify-content: space-between;
}

.tick {
  width: 1px;
  height: 100%;
  background-color: rgba(255, 255, 255, 0.5);
}

.animated-bars {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  display: flex;
  gap: 8px;
  padding: 0 1px;
}

.animated-bar {
  flex: 1;
  height: 10px;
  background-color: rgba(255, 255, 255, 0.7);
  border-radius: 1px;
  animation: blink-fast 1.5s infinite;
}

.animated-bars.shields .animated-bar {
  background-color: rgba(230, 57, 70, 0.7);
}

.animated-bars.power .animated-bar {
  background-color: rgba(245, 132, 31, 0.7);
  animation-delay: 0.2s;
}

.animated-bars.warp .animated-bar {
  background-color: rgba(42, 157, 143, 0.7);
  animation-delay: 0.3s;
}

.animated-bars.energy .animated-bar {
  background-color: rgba(67, 97, 238, 0.7);
  animation-delay: 0.1s;
}

.animated-bar:nth-child(even) {
  animation-delay: 0.5s;
}

.animated-bar:nth-child(3n) {
  animation-delay: 0.7s;
}

.animated-bar:nth-child(4n) {
  animation-delay: 0.9s;
}

.shield-icon {
  color: #e63946;
}

.power-icon {
  color: #f5841f;
}

.warp-icon {
  color: #2a9d8f;
}

.energy-icon {
  color: #4361ee;
}

/* Grouping for private tab and contacts toggle */
.private-tab-group {
  position: relative; /* Needed for dropdown positioning */
  display: flex; /* Layout buttons side-by-side */
  flex: 1; /* Allow group to take space */
}

.filter-tab.private-main {
  flex-grow: 1; /* Allow main tab to take more space */
  border-top-right-radius: 0;
  border-bottom-right-radius: 0;
  border-right: none; /* Remove border between main and toggle */
}

.filter-tab.contacts-toggle {
  width: 30px; /* Fixed width for the toggle */
  padding: 4px; /* Adjust padding */
  border-top-left-radius: 0;
  border-bottom-left-radius: 0;
  flex-shrink: 0; /* Prevent shrinking */
}

/* Ensure active state doesn't add arrow to toggle */
.filter-tab.contacts-toggle.active::after,
.filter-tab.contacts-toggle:active::after {
  content: none;
}

.filter-tab:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  background-color: #151515; /* Darker background when disabled */
  color: #666;
  box-shadow: none;
}

.filter-tab:disabled:hover {
  background-color: #151515; /* Keep background same on hover when disabled */
  color: #666;
}

.filter-tab:disabled::after {
  content: none; /* Remove the active indicator arrow when disabled */
}

/* Contacts Dropdown Styles */
.contacts-dropdown {
  position: absolute;
  top: 100%; /* Position below the button group */
  right: 0; /* Align to the right of the group */
  background-color: #1f1f1f;
  border: 1px solid #444;
  border-radius: 4px;
  box-shadow: 0 4px 15px rgba(0, 0, 0, 0.5);
  z-index: 100;
  min-width: 180px;
  max-height: 200px;
  overflow-y: auto;
  margin-top: 4px; /* Small space between button and dropdown */
}

.contact-item {
  padding: 8px 12px;
  color: #ccc;
  font-size: 13px;
  cursor: pointer;
  transition: background-color 0.2s;
  white-space: nowrap;
}

.contact-item:hover {
  background-color: #333;
  color: #fff;
}

.contact-category {
  font-size: 11px;
  color: #888;
  margin-left: 5px;
}

.no-contacts {
  padding: 10px;
  color: #888;
  font-style: italic;
  font-size: 12px;
}

/* Contact Search Area Styles */
.contact-search-area {
  margin-top: 10px;
  padding: 10px;
  background-color: rgba(20, 20, 20, 0.8);
  border-radius: 6px;
  box-shadow: 0 2px 8px rgba(230, 57, 70, 0.25);
}

.contact-search-input {
  width: 100%;
  padding: 8px;
  margin-bottom: 10px;
  background-color: #1a1a1a;
  border: 1px solid #333;
  color: #ccc;
  border-radius: 3px;
}

.contact-search-dropdown {
  max-height: 150px;
  overflow-y: auto;
  background-color: #252525;
  border-radius: 4px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.5);
}

.contact-item {
  padding: 8px 12px;
  color: #ccc;
  font-size: 13px;
  cursor: pointer;
  transition: background-color 0.2s;
  white-space: nowrap;
}

.contact-item:hover {
  background-color: #333;
  color: #fff;
}

.contact-category {
  font-size: 11px;
  color: #888;
  margin-left: 5px;
}

.no-search-results {
  padding: 10px;
  color: #888;
  font-style: italic;
  font-size: 12px;
}
</style>
