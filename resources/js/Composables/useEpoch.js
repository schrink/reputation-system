import { ref, onMounted, onBeforeUnmount } from 'vue';
import axios from 'axios';

export default function useEpoch() {
  const EPOCH_DURATION_DAYS = 5;
  const EPOCH_START_HOUR = 17;
  const EPOCH_START_MINUTE = 40;

  const epochInfo = ref({
    epoch: 66,
    day: 1,
    hour: 0,
    minute: 0,
    second: 0
  });

  const currentEpoch = ref(66); // Updated from API
  const stardate = ref('8.66.1 0:00');
  const isLoading = ref(true);
  const error = ref(null);

  let intervalId = null;
  let fetchIntervalId = null;

  const updateStardate = () => {
    stardate.value = `8.${epochInfo.value.epoch}.${epochInfo.value.day} ${epochInfo.value.hour}:${String(epochInfo.value.minute).padStart(2, '0')}`;
  };

  const updateFromNow = () => {
    const now = new Date();

    // Calculate the epoch start datetime
    let epochStart = new Date(now);
    epochStart.setHours(EPOCH_START_HOUR, EPOCH_START_MINUTE, 0, 0);

    // Rewind until we find the latest epoch start in the past
    while (epochStart > now) {
      epochStart.setDate(epochStart.getDate() - EPOCH_DURATION_DAYS);
    }

    const elapsedMs = now - epochStart;
    const elapsedSeconds = Math.floor(elapsedMs / 1000);

    const secondsPerDay = 86400;
    const day = Math.floor(elapsedSeconds / secondsPerDay) + 1;
    const remainder = elapsedSeconds % secondsPerDay;

    const hour = Math.floor(remainder / 3600);
    const minute = Math.floor((remainder % 3600) / 60);
    const second = remainder % 60;

    epochInfo.value = {
      epoch: currentEpoch.value,
      day,
      hour,
      minute,
      second
    };

    updateStardate();
  };

  const fetchEpochInfo = async () => {
    try {
      isLoading.value = true;
      error.value = null;

      console.log('Fetching epoch info from API...');
      const response = await axios.get('/api/epoch-info');

      if (response.data && response.data.epoch) {
        console.log('Epoch data received:', response.data);
        currentEpoch.value = response.data.epoch;
        updateFromNow();
      } else {
        console.error('Invalid epoch data received:', response.data);
        error.value = 'Invalid epoch data format';
      }

      isLoading.value = false;
    } catch (err) {
      console.error('Error fetching epoch information:', err);
      error.value = 'Failed to fetch epoch information';
      isLoading.value = false;
    }
  };

  const startPolling = () => {
    fetchEpochInfo();

    fetchIntervalId = setInterval(() => {
      fetchEpochInfo();
    }, 30000); // Every 30 seconds

    intervalId = setInterval(() => {
      updateFromNow();
    }, 1000); // Every second
  };

  onMounted(() => {
    updateFromNow();
    startPolling();
  });

  onBeforeUnmount(() => {
    if (intervalId) {
      clearInterval(intervalId);
    }
    if (fetchIntervalId) {
      clearInterval(fetchIntervalId);
    }
  });

  return {
    epochInfo,
    stardate,
    isLoading,
    error,
    fetchEpochInfo
  };
}