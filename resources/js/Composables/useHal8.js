import { ref, computed } from 'vue';
import axios from 'axios';
import { useTypingEffect } from './RepScore/useTypingEffect';
import useEpoch from './useEpoch';

export default function useHal8() {
  const messages = ref([]);
  const messageText = ref('');
  const isLoading = ref(false);
  const error = ref(null);
  
  // Get epoch helpers
  const { stardate } = useEpoch();
  
  // Initialize typing effect
  const { 
    simulateTyping, 
    currentTypingMessage, 
    cancelAllTyping 
  } = useTypingEffect();

  // Convert date to stardate format
  const dateToStardate = (utcString) => {
    if (!utcString) return stardate.value;
    
    try {
      const date = new Date(utcString);
      if (isNaN(date)) return stardate.value;
      
      // Format to stardate
      return stardate.value;
    } catch (err) {
      console.error('Stardate conversion error:', err);
      return stardate.value;
    }
  };

  // Send a message to HAL8
  const sendMessage = async () => {
    if (!messageText.value.trim()) return;
    
    try {
      isLoading.value = true;
      error.value = null;
      
      // Create a temporary message for user's query
      const tempUserMessage = {
        id: 'temp-' + Date.now(),
        timestamp: stardate.value,
        content: messageText.value,
        isUser: true,
        location: 'USER QUERY'
      };
      
      // Add user message to the chat
      messages.value.push(tempUserMessage);
      
      // Store the message text and clear the input
      const messageContent = messageText.value;
      messageText.value = '';
      
      // Send the message to the server
      const response = await axios.post('/api/space-messages', {
        content: messageContent,
        type: 'hal8'
      });
      
      // Debug: Log the full response to see what we're getting back
      console.log('HAL8 API Response:', response.data);
      
      // Remove the temporary message
      const tempIndex = messages.value.findIndex(m => m.id === tempUserMessage.id);
      if (tempIndex !== -1) {
        messages.value.splice(tempIndex, 1);
      }
      
      // Create a pair of messages from the response - one for user question, one for HAL8 answer
      const timestamp = dateToStardate(response.data.created_at);
      
      // User's question
      const userMessage = {
        id: `user-${response.data.id}`,
        timestamp: timestamp,
        content: response.data.original_content || messageContent, // Fallback to the original content if API doesn't return it
        isUser: true,
        location: 'USER QUERY',
        created_at: response.data.created_at
      };
      
      // HAL8's response
      const hal8Message = {
        id: `hal8-${response.data.id}`,
        timestamp: timestamp,
        content: response.data.translated_content,
        isUser: false,
        typedContent: '',
        location: 'HAL8 COMPUTER',
        created_at: response.data.created_at
      };
      
      // Add both messages to the chat
      messages.value.push(userMessage);
      messages.value.push(hal8Message);
      
      // Apply typing effect to HAL8 response
      simulateTyping(hal8Message.id, hal8Message.content, (typedContent) => {
        const index = messages.value.findIndex(m => m.id === hal8Message.id);
        if (index !== -1) {
          messages.value[index].typedContent = typedContent;
        }
      });
      
      isLoading.value = false;
    } catch (err) {
      console.error('Error sending message to HAL8:', err);
      error.value = 'Failed to communicate with HAL8';
      isLoading.value = false;
    }
  };

  // Load previous HAL8 conversations
  const loadConversation = async () => {
    try {
      isLoading.value = true;
      error.value = null;
      
      // Fetch all messages
      const response = await axios.get('/api/space-messages');
      
      if (!response.data || !response.data.data) {
        console.error('Invalid response from API');
        isLoading.value = false;
        return;
      }
      
      // Debug: Log the API response 
      console.log('HAL8 Conversation API Response:', response.data.data.slice(0, 2)); // Log just the first two items to keep the console clean
      
      // Filter messages to only include HAL8 messages and sort by creation time
      const hal8Messages = response.data.data
        .filter(message => message.type === 'hal8')
        .sort((a, b) => new Date(a.created_at) - new Date(b.created_at));
      
      // Process messages to create pairs of user questions and HAL8 responses
      const processedMessages = [];
      
      hal8Messages.forEach(message => {
        const timestamp = dateToStardate(message.created_at);
        
        // Add user question (sender's message)
        processedMessages.push({
          id: `user-${message.id}`,
          timestamp: timestamp,
          content: message.original_content || "Unknown question", // Display original content
          original_content: message.original_content,
          isUser: true,
          location: 'USER QUERY',
          created_at: message.created_at,
          sender: message.sender,
          type: 'hal8'
        });
        
        // Add HAL8 response (received message)
        processedMessages.push({
          id: `hal8-${message.id}`,
          timestamp: timestamp,
          content: message.translated_content,
          isUser: false,
          typedContent: message.translated_content, // For loaded messages, typing is already complete
          location: 'HAL8 COMPUTER',
          created_at: message.created_at,
          type: 'hal8'
        });
      });
      
      messages.value = processedMessages;
      isLoading.value = false;
    } catch (err) {
      console.error('Error loading HAL8 conversation:', err);
      error.value = 'Failed to load conversation history';
      isLoading.value = false;
    }
  };

  // Clean up resources
  const cleanup = () => {
    cancelAllTyping();
  };

  return {
    messages,
    messageText,
    isLoading,
    error,
    currentTypingMessage,
    sendMessage,
    loadConversation,
    cleanup
  };
} 