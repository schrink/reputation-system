export function useMessageUtils() {
  /**
   * Calculate stardate based on current time
   * @returns {string} Formatted stardate string
   */
  const calculateStardate = () => {
    const now = new Date();
    const epochHours = Math.floor(now.getTime() / (1000 * 60 * 60));
    const epochNumber = Math.floor(epochHours / (24 * 5));
    const hoursInEpoch = epochHours % (24 * 5);
    return `8.${epochNumber}.${Math.floor(hoursInEpoch)}`;
  };
  
  /**
   * Get message priority based on type
   * @param {string} type - Message type
   * @returns {string} Priority level (high, medium, low)
   */
  const getPriorityFromType = (type) => {
    const priorities = {
      system: 'high',
      direct: 'high',
      hal8: 'high',
      achievement: 'medium'
    };
    return priorities[type] || 'low';
  };
  
  /**
   * Determine if message text might be garbled or contain inappropriate content
   * @param {string} text - Message content to check
   * @returns {boolean} True if message appears garbled
   */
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
    return nonAlphaNumericRatio > 0.4 || !hasVowel;
  };
  
  /**
   * Format message location based on type and sender
   * @param {string} type - Message type
   * @param {object} sender - Sender information
   * @returns {string} Formatted message location
   */
  const formatMessageLocation = (type, sender) => {
    switch(type) {
      case 'direct':
        return `PRIVATE CHANNEL - ${sender?.name || 'Unknown'}`;
      case 'hal8':
        return 'HAL8 COMPUTER';
      case 'broadcast':
        return `FLEET BROADCAST - ${sender?.name || 'Unknown'}`;
      case 'system':
        return 'SYSTEM CONTROL';
      case 'achievement':
        return `ACHIEVEMENT - ${sender?.name || 'Unknown'}`;
      default:
        return 'UNKNOWN SOURCE';
    }
  };
  
  /**
   * Helper function to constrain a value between min and max
   * @param {number} value - Value to constrain
   * @param {number} min - Minimum allowed value
   * @param {number} max - Maximum allowed value
   * @returns {number} Constrained value
   */
  const clamp = (value, min, max) => Math.max(min, Math.min(max, value));

  return {
    calculateStardate,
    getPriorityFromType,
    isMessageGarbled,
    formatMessageLocation,
    clamp
  };
} 