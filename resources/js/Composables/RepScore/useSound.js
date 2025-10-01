import { ref } from 'vue';

export function useSound() {
  const soundEnabled = ref(true);
  const messageSoundLoaded = ref(false);
  const messageSound = ref(null);
  
  /**
   * Toggle sound on/off
   */
  const toggleSound = () => {
    soundEnabled.value = !soundEnabled.value;
  };
  
  /**
   * Create a message sent sound (higher pitch)
   */
  const createMessageSentSound = () => {
    if (!soundEnabled.value) return;
    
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

  /**
   * Create a message received sound (lower pitch)
   */
  const createMessageReceivedSound = () => {
    if (!soundEnabled.value) return;
    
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

  /**
   * Load message sound from file
   */
  const loadMessageSound = () => {
    if (messageSoundLoaded.value) return;

    try {
      messageSound.value = new Audio();
      
      // fetch('/audio/message-click.mp3')
      //   .then(response => {
      //     if (response.ok) return response.blob();
      //     throw new Error('Sound file not found');
      //   })
      //   .then(blob => {
      //     messageSound.value.src = URL.createObjectURL(blob);
      //     messageSoundLoaded.value = true;
      //   })
      //   .catch(err => {
      //     console.log('Using synthesized sound instead');
      //     messageSoundLoaded.value = true; // Mark as loaded even if it failed
      //   });
    } catch (e) {
      console.error('Error loading message sound:', e);
      messageSoundLoaded.value = true; // Mark as loaded to prevent repeated attempts
    }
  };

  /**
   * Play alert sound effect
   */
  const playAlertSound = () => {
    if (!soundEnabled.value) return;
    
    try {
      const context = new (window.AudioContext || window.webkitAudioContext)();
      const gainNode = context.createGain();
      gainNode.gain.value = 0.2; // Low volume

      // Create an oscillator for a warning sound
      const oscillator = context.createOscillator();
      oscillator.type = 'sine';
      oscillator.frequency.setValueAtTime(1000, context.currentTime);
      oscillator.frequency.linearRampToValueAtTime(500, context.currentTime + 0.2);
      oscillator.connect(gainNode);

      gainNode.connect(context.destination);

      oscillator.start();
      oscillator.stop(context.currentTime + 0.2);
      
      // Repeat the sound after a short delay
      setTimeout(() => {
        const osc2 = context.createOscillator();
        osc2.type = 'sine';
        osc2.frequency.setValueAtTime(1000, context.currentTime);
        osc2.frequency.linearRampToValueAtTime(500, context.currentTime + 0.2);
        osc2.connect(gainNode);
        osc2.start();
        osc2.stop(context.currentTime + 0.2);
      }, 300);
    } catch (e) {
      console.error('Error playing alert sound:', e);
    }
  };

  /**
   * Play button click sound effect
   */
  const playButtonSound = () => {
    if (!soundEnabled.value) return;
    
    try {
      const context = new (window.AudioContext || window.webkitAudioContext)();
      const gainNode = context.createGain();
      gainNode.gain.value = 0.1; // Very low volume

      const oscillator = context.createOscillator();
      oscillator.type = 'sine';
      oscillator.frequency.setValueAtTime(2000, context.currentTime);
      oscillator.connect(gainNode);

      gainNode.connect(context.destination);

      oscillator.start();
      oscillator.stop(context.currentTime + 0.05);
    } catch (e) {
      console.error('Error playing button sound:', e);
    }
  };

  // Function to fetch and play a sound
  const playSound = (sound) => {
    // new Audio(sound).play();
  };

  return {
    soundEnabled,
    toggleSound,
    createMessageSentSound,
    createMessageReceivedSound,
    loadMessageSound,
    playAlertSound,
    playButtonSound,
    playSound
  };
} 