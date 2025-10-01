import { ref, computed, onUnmounted } from 'vue';

// Helper function to constrain a value between min and max
const clamp = (value, min, max) => Math.max(min, Math.min(max, value));

export function useSystemSimulation() {
  // Ship status
  const shields = ref(85);
  const power = ref(62);
  const warp = ref(73);
  const energy = ref(41);
  const alertStatus = ref('GREEN');

  // For signal quality animation
  const signalQuality = ref('green');
  const activeSignalBars = ref(5);

  // Calculate active bars based on current system values
  const activeShieldBars = computed(() => Math.floor(shields.value / 10));
  const activePowerBars = computed(() => Math.floor(power.value / 10));
  const activeWarpBars = computed(() => Math.floor(warp.value / 10));
  const activeEnergyBars = computed(() => Math.floor(energy.value / 10));

  // Data stream lines for animation
  const dataStreamLines = ref([
    { width: '80%', opacity: 0.7 },
    { width: '60%', opacity: 0.5 },
    { width: '40%', opacity: 0.3 }
  ]);

  // Variable to store the current simulation interval
  let systemUpdateInterval = null;

  // Random data simulation
  const simulateSystemUpdates = () => {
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
          shields.value = clamp(shields.value + (Math.random() > 0.5 ? 15 : -15), 0, 100);
          break;
        case 1: // Power surge
          power.value = clamp(power.value + (Math.random() > 0.5 ? 12 : -12), 0, 100);
          break;
        case 2: // Warp instability
          warp.value = clamp(warp.value + (Math.random() > 0.5 ? 18 : -18), 0, 100);
          break;
        case 3: // Energy fluctuation
          energy.value = clamp(energy.value + (Math.random() > 0.5 ? 10 : -10), 0, 100);
          break;
      }
    } else {
      // Normal fluctuations
      shields.value = clamp(shields.value + shieldDelta, 0, 100);
      power.value = clamp(power.value + powerDelta, 0, 100);
      warp.value = clamp(warp.value + warpDelta, 0, 100);
      energy.value = clamp(energy.value + energyDelta, 0, 100);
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
  };

  // Function to set the simulation interval based on system status
  const setSimulationInterval = () => {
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
  };

  // Initialize simulation
  const initializeSimulation = () => {
    simulateSystemUpdates();
    setSimulationInterval();
  };

  // Cleanup on component unmount
  const cleanupSimulation = () => {
    if (systemUpdateInterval) {
      clearInterval(systemUpdateInterval);
      systemUpdateInterval = null;
    }
  };

  onUnmounted(() => {
    cleanupSimulation();
  });

  return {
    shields,
    power,
    warp,
    energy,
    alertStatus,
    signalQuality,
    activeSignalBars,
    activeShieldBars,
    activePowerBars,
    activeWarpBars,
    activeEnergyBars,
    dataStreamLines,
    initializeSimulation,
    cleanupSimulation,
    simulateSystemUpdates
  };
} 