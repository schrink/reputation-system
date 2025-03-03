import { ref, onMounted, onUnmounted } from 'vue';

const useDimension = (throttleTime = 100) => {
  const width = ref(window.innerWidth);
  const height = ref(window.innerHeight);
  let lastExecutionTime = 0;

  const handleResize = () => {
    const now = Date.now();
    if (now - lastExecutionTime >= throttleTime) {
      lastExecutionTime = now;
      width.value = window.innerWidth;
      height.value = window.innerHeight;
    }
  };

  onMounted(() => window.addEventListener('resize', handleResize));
  onUnmounted(() => window.removeEventListener('resize', handleResize));

  return { width, height };
};

export default useDimension;
