import { ref } from 'vue';

export function useDataStream() {
  // Data stream lines
  const dataStreamLines = ref([
    { width: '80%', opacity: 0.7 },
    { width: '60%', opacity: 0.5 },
    { width: '40%', opacity: 0.3 }
  ]);

  // Animation frame ID for cleanup
  let animationFrameId = null;

  // Animate data stream lines
  const animateDataStream = () => {
    const animate = () => {
      // Update line widths to create a flowing effect
      dataStreamLines.value = dataStreamLines.value.map(line => {
        // Randomly adjust width to simulate data flow
        const randomChange = Math.random() * 10 - 5; // Between -5 and 5
        let newWidth = parseInt(line.width) + randomChange;
        
        // Keep within reasonable bounds
        newWidth = Math.max(20, Math.min(95, newWidth));
        
        // Adjust opacity based on width
        const newOpacity = (newWidth / 100) * 0.7 + 0.1;
        
        return {
          width: `${newWidth}%`,
          opacity: newOpacity
        };
      });
      
      // Continue animation loop
      animationFrameId = requestAnimationFrame(animate);
    };
    
    // Start animation
    animate();
  };
  
  // Clean up animation
  const cleanupAnimation = () => {
    if (animationFrameId) {
      cancelAnimationFrame(animationFrameId);
      animationFrameId = null;
    }
  };

  return {
    dataStreamLines,
    animateDataStream,
    cleanupAnimation
  };
} 