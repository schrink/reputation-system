import { ref, nextTick } from 'vue';

export function useChatScroll(containerRef) {
  // Track if user has scrolled up (to stop auto-scrolling)
  const userHasScrolledUp = ref(false);
  
  // Function to scroll to bottom of container
  const scrollToBottom = async () => {
    await nextTick();
    if (!containerRef.value) return;
    
    const container = containerRef.value;
    container.scrollTop = container.scrollHeight;
    userHasScrolledUp.value = false;
  };
  
  // Check if should scroll to bottom when new messages arrive
  const maybeScrollToBottom = async () => {
    await nextTick();
    if (!containerRef.value) return;
    
    const container = containerRef.value;
    // Only auto-scroll if user is already near the bottom (within 150px)
    const isNearBottom = container.scrollHeight - container.clientHeight - container.scrollTop < 150;
    
    if (isNearBottom && !userHasScrolledUp.value) {
      scrollToBottom();
    }
  };
  
  // Track user scroll position
  const handleScroll = (event) => {
    if (!containerRef.value) return;
    
    const container = containerRef.value;
    const isScrolledUp = container.scrollHeight - container.clientHeight - container.scrollTop > 150;
    
    if (isScrolledUp) {
      userHasScrolledUp.value = true;
    } else {
      userHasScrolledUp.value = false;
    }
  };
  
  // Preserve scroll position when loading older messages
  const measureScrollPosition = () => {
    if (!containerRef.value) return { scrollHeight: 0, scrollTop: 0 };
    
    const container = containerRef.value;
    return {
      scrollHeight: container.scrollHeight,
      scrollTop: container.scrollTop
    };
  };
  
  // Restore scroll position after loading older messages
  const restoreScrollPosition = (prevPosition) => {
    if (!containerRef.value) return;
    
    const container = containerRef.value;
    nextTick(() => {
      const newScrollHeight = container.scrollHeight;
      const heightDifference = newScrollHeight - prevPosition.scrollHeight;
      container.scrollTop = prevPosition.scrollTop + heightDifference;
    });
  };
  
  // Preserve scroll position when prepending older messages (infinite scroll)
  const preserveScrollOnPrepend = (beforeHeight) => {
    if (!containerRef.value) return;
    
    const container = containerRef.value;
    nextTick(() => {
      const newScrollHeight = container.scrollHeight;
      const heightDifference = newScrollHeight - beforeHeight;
      
      // Set scroll position to the height difference to maintain visual position
      container.scrollTop = heightDifference;
      
      // Additional check to ensure we're not at the very top
      if (container.scrollTop < 0) {
        container.scrollTop = 0;
      }
    });
  };
  
  return {
    userHasScrolledUp,
    scrollToBottom,
    maybeScrollToBottom,
    handleScroll,
    measureScrollPosition,
    restoreScrollPosition,
    preserveScrollOnPrepend
  };
} 