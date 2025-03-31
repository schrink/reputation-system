<script setup>
import { ref, onMounted, onUnmounted } from 'vue';

// Power state
const isPowered = ref(true);

// Recording state
const isRecording = ref(false);

// Stardate
const calculateStardate = () => {
  const now = new Date();
  const epochHours = Math.floor(now.getTime() / (1000 * 60 * 60)); // Total hours since epoch
  const epochNumber = Math.floor(epochHours / (24 * 5)); // New epoch every 5 days
  const hoursInEpoch = epochHours % (24 * 5); // Hours within current epoch (0-119)
  return `8.${epochNumber}.${Math.floor(hoursInEpoch)}`;
};

const stardate = ref(calculateStardate());
let stardateInterval;

// Alert status
const alertStatus = ref('YELLOW');
const alertOptions = ['GREEN', 'YELLOW', 'RED'];

// Ship status
const shields = ref(85);
const power = ref(80);
const warpSpeed = ref(5.2);

// Captain's Log
const logContainer = ref(null);
const logEntries = ref([
  {
    timestamp: 'STARDATE 4729.4',
    location: 'ALPHA-9 SECTOR',
    content: 'We have entered the Alpha-9 sector on a routine survey mission. Long-range scanners have detected unusual energy signatures from a nearby nebula.',
    priority: 'medium'
  },
  {
    timestamp: 'STARDATE 4729.5',
    location: 'NEBULA PERIMETER',
    content: 'Science Officer T\'Lar reports the nebula contains high concentrations of metreon particles. This could explain the unusual readings.',
    priority: 'low'
  },
  {
    timestamp: 'STARDATE 4729.6',
    location: 'NEBULA INTERIOR',
    content: 'We\'ve detected what appears to be an artificial structure within the nebula. It\'s unlike anything in our database. Shields raised as a precaution.',
    priority: 'high'
  }
]);

const newLogEntry = ref('');
const logPriority = ref('medium');
const logLocation = ref('CURRENT POSITION');

// Keep track of animation frames
let animationFrameId = null;

// Data stream lines with persistent state
const dataStreamLines = ref([
  { width: '80%', opacity: 0.7 },
  { width: '60%', opacity: 0.5 },
  { width: '40%', opacity: 0.3 }
]);

const addLogEntry = () => {
  if (newLogEntry.value.trim()) {
    // Show recording animation
    isRecording.value = true;
    
    setTimeout(() => {
      logEntries.value.push({
        timestamp: `STARDATE ${stardate.value}`,
        location: logLocation.value || 'CURRENT POSITION',
        content: newLogEntry.value.trim(),
        priority: logPriority.value
      });
      
      newLogEntry.value = '';
      isRecording.value = false;
      
      // Scroll to bottom
      if (logContainer.value) {
        logContainer.value.scrollTop = logContainer.value.scrollHeight;
      }
    }, 800);
  }
};

// Smooth update functions
const updateStardate = () => {
  stardateInterval = setInterval(() => {
    stardate.value = calculateStardate();
  }, 3600000); // Update every hour (3600000 ms)
};

const updateStatus = () => {
  let lastUpdate = performance.now();
  
  const animate = (currentTime) => {
    const deltaTime = currentTime - lastUpdate;
    
    // Only update every 2 seconds
    if (deltaTime >= 2000) {
      // Update shields with smoother transitions (70-100 range)
      const shieldDelta = (Math.random() - 0.5) * 4;
      shields.value = Math.round(Math.max(70, Math.min(100, shields.value + shieldDelta)));
      
      // Update power with smoother transitions (70-100 range)
      const powerDelta = (Math.random() - 0.5) * 4;
      power.value = Math.round(Math.max(70, Math.min(100, power.value + powerDelta)));
      
      // Update warp speed with smoother transitions
      const warpDelta = (Math.random() - 0.5) * 0.1;
      warpSpeed.value = Math.max(1, Math.min(9.9, warpSpeed.value + warpDelta));
      
      // Randomly change alert status (less frequently)
      if (Math.random() > 0.95) {
        alertStatus.value = alertOptions[Math.floor(Math.random() * alertOptions.length)];
      }
      
      lastUpdate = currentTime;
    }
    
    animationFrameId = requestAnimationFrame(animate);
  };
  
  animate(performance.now());
};

// Lifecycle hooks
onMounted(() => {
  updateStardate();
  updateStatus();
});

onUnmounted(() => {
  clearInterval(stardateInterval);
  if (animationFrameId) {
    cancelAnimationFrame(animationFrameId);
  }
});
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
          <div class="status-indicator" :class="alertStatus.toLowerCase()">
            {{ alertStatus }}
          </div>
        </div>
        
        <!-- Main content -->
        <div class="content-section">
          <!-- Log entries -->
          <div class="log-entries" ref="logContainer">
            <div v-for="(entry, index) in logEntries" :key="index" 
                class="log-entry" :class="entry.priority">
              <div class="log-entry-header">
                <span class="timestamp">{{ entry.timestamp }}</span>
                <span class="location">{{ entry.location }}</span>
              </div>
              <div class="log-content">{{ entry.content }}</div>
            </div>
          </div>
          
          <!-- Ship status -->
          <div class="ship-status">
            <div class="status-bar">
              <span class="status-label">
                <svg class="status-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M12 3L4 9V21H20V9L12 3Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                SHIELDS
              </span>
              <div class="status-bar-bg">
                <div class="status-bar-fill shields" :style="{ width: `${shields}%` }"></div>
              </div>
              <span class="status-value">{{ shields }}%</span>
            </div>
            
            <div class="status-bar">
              <span class="status-label">
                <svg class="status-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M13 2L3 14H12L11 22L21 10H12L13 2Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                POWER
              </span>
              <div class="status-bar-bg">
                <div class="status-bar-fill power" :style="{ width: `${power}%` }"></div>
              </div>
              <span class="status-value">{{ power }}%</span>
            </div>
            
            <div class="warp-indicator">
              <span class="warp-label">
                <svg class="status-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path d="M22 12H18L15 21L9 3L6 12H2" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                WARP
              </span>
              <div class="warp-value">{{ warpSpeed.toFixed(1) }}</div>
            </div>
          </div>
        </div>
        
        <!-- Input controls -->
        <div class="input-controls">
          <div class="input-row">
            <select v-model="logPriority" class="priority-select">
              <option value="low">LOW</option>
              <option value="medium">MEDIUM</option>
              <option value="high">HIGH</option>
            </select>
            <input v-model="logLocation" placeholder="LOCATION" class="location-input" />
          </div>
          
          <div class="input-row">
            <textarea 
              v-model="newLogEntry" 
              class="log-input"
              placeholder="Enter new log entry..."
              @keydown.enter.prevent="addLogEntry"></textarea>
            <button 
              @click="addLogEntry"
              class="record-button">
              <span class="record-icon" :class="{ 'recording': isRecording }"></span>
              RECORD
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
  align-items: center;
  margin-bottom: 15px;
  border-bottom: 1px solid #333;
  padding-bottom: 10px;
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
  font-family: 'Orbitron', sans-serif;
  font-size: 12px;
  font-weight: bold;
  padding: 4px 8px;
  border-radius: 3px;
  background-color: #333;
  letter-spacing: 0.5px;
}

.status-indicator.green {
  background-color: #2a9d8f;
  color: #121212;
  box-shadow: 0 0 10px rgba(42, 157, 143, 0.7);
}

.status-indicator.yellow {
  background-color: #f4a261;
  color: #121212;
  box-shadow: 0 0 10px rgba(244, 162, 97, 0.7);
}

.status-indicator.red {
  background-color: #e63946;
  color: #121212;
  box-shadow: 0 0 10px rgba(230, 57, 70, 0.7);
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.7; }
}

/* Content section */
.content-section {
  display: grid;
  grid-template-columns: 1fr;
  gap: 15px;
  margin-bottom: 15px;
}

/* Log entries */
.log-entries {
  height: 288px;
  overflow-y: auto;
  padding-right: 5px;
  scrollbar-width: thin;
  scrollbar-color: #333 #121212;
}

.log-entries::-webkit-scrollbar {
  width: 6px;
}

.log-entries::-webkit-scrollbar-track {
  background: #121212;
}

.log-entries::-webkit-scrollbar-thumb {
  background-color: #333;
  border-radius: 3px;
}

.log-entry {
  margin-bottom: 10px;
  padding: 8px;
  border-radius: 4px;
  background-color: #1a1a1a;
  border-left: 3px solid #666;
}

.log-entry.high {
  border-left-color: #e63946;
  box-shadow: 0 0 5px rgba(230, 57, 70, 0.3);
}

.log-entry.medium {
  border-left-color: #f4a261;
  box-shadow: 0 0 5px rgba(244, 162, 97, 0.3);
}

.log-entry.low {
  border-left-color: #2a9d8f;
  box-shadow: 0 0 5px rgba(42, 157, 143, 0.3);
}

.log-entry-header {
  display: flex;
  justify-content: space-between;
  margin-bottom: 5px;
  font-size: 11px;
}

.timestamp {
  color: #e63946;
  font-weight: bold;
  text-shadow: 0 0 5px rgba(230, 57, 70, 0.5);
  font-family: 'Orbitron', sans-serif;
}

.location {
  color: #666;
  font-family: 'Orbitron', sans-serif;
}

.log-content {
  font-size: 13px;
  color: #ccc;
  line-height: 1.4;
}

/* Ship status */
.ship-status {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin-top: 15px;
}

.status-bar {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 10px;
}

.status-label {
  width: 70px;
  color: #999;
  display: flex;
  align-items: center;
  gap: 4px;
  font-family: 'Orbitron', sans-serif;
}

.status-icon {
  width: 12px;
  height: 12px;
  color: currentColor;
}

.status-bar-bg {
  flex-grow: 1;
  height: 6px;
  background-color: #1a1a1a;
  border-radius: 3px;
  overflow: hidden;
  box-shadow: inset 0 0 5px rgba(0, 0, 0, 0.5);
}

.status-bar-fill {
  height: 100%;
  transition: width 0.5s;
}

.status-bar-fill.shields {
  background-color: #e63946;
  box-shadow: 0 0 8px #e63946;
  animation: shieldGlow 2s infinite;
}

.status-bar-fill.power {
  background-color: rgb(245, 132, 31);
  box-shadow: 0 0 8px rgb(245, 132, 31);
  animation: powerGlow 2s infinite;
}

@keyframes shieldGlow {
  0%, 100% { 
    box-shadow: 0 0 8px #e63946;
    filter: brightness(1);
  }
  50% { 
    box-shadow: 0 0 15px #e63946;
    filter: brightness(1.2);
  }
}

@keyframes powerGlow {
  0%, 100% { 
    box-shadow: 0 0 8px rgb(245, 132, 31);
    filter: brightness(1);
  }
  50% { 
    box-shadow: 0 0 15px rgb(245, 132, 31);
    filter: brightness(1.2);
  }
}

.status-value {
  width: 30px;
  text-align: right;
  color: #ccc;
  font-family: 'Orbitron', sans-serif;
}

.warp-indicator {
  display: flex;
  align-items: center;
  margin-top: 5px;
}

.warp-label {
  width: 70px;
  font-size: 10px;
  color: #999;
  display: flex;
  align-items: center;
  gap: 4px;
  font-family: 'Orbitron', sans-serif;
}

.warp-value {
  font-size: 18px;
  font-weight: bold;
  color: #2a9d8f;
  text-shadow: 0 0 10px rgba(42, 157, 143, 0.7);
  animation: warp-pulse 2s infinite;
  font-family: 'Orbitron', sans-serif;
}

@keyframes warp-pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.8; }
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

.priority-select, .location-input, .log-input {
  background-color: #1a1a1a;
  border: 1px solid #333;
  color: #ccc;
  padding: 6px 8px;
  font-size: 12px;
  border-radius: 3px;
}

.priority-select {
  width: 100px;
  font-family: 'Orbitron', sans-serif;
}

.location-input {
  flex-grow: 1;
  font-family: 'Orbitron', sans-serif;
}

.log-input {
  flex-grow: 1;
  resize: none;
  height: 60px;
}

.priority-select:focus, .location-input:focus, .log-input:focus {
  outline: none;
  border-color: #e63946;
  box-shadow: 0 0 8px rgba(230, 57, 70, 0.5);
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
</style> 