<template>
  <div class="radar-widget">
    <!-- Hardware frame with bolts and metallic texture -->
    <div class="hardware-frame">
      <div class="bolt top-left"></div>
      <div class="bolt top-right"></div>
      <div class="bolt bottom-left"></div>
      <div class="bolt bottom-right"></div>
      
      <!-- Status lights -->
      <div class="status-lights">
        <div class="status-light blink-slow"></div>
        <div class="status-light blink-medium"></div>
        <div class="status-light blink-fast"></div>
      </div>
      
      <!-- Screen bezel with power indicator -->
      <div class="screen-bezel">
        <div class="power-indicator active"></div>
        <div class="model-number">RADAR-1701-D</div>
      </div>
      
      <div class="radar-container" ref="radarContainer">
        <div id="info-panel">
          <h3 id="blip-name">User Info</h3>
          <div id="blip-details">Click on a blip for more information</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref, onBeforeUnmount } from 'vue';
import * as THREE from 'three';
import { usePage } from '@inertiajs/vue3';

const radarContainer = ref(null);
let radar = null;
const activeUsers = ref([]);
const page = usePage();
const previousUserIds = ref(new Set());

const emit = defineEmits(['userSelected']);

// Create a radar ping sound - lower frequency than the bip
const createPingSound = () => {
  const audioContext = new (window.AudioContext || window.webkitAudioContext)();
  const oscillator = audioContext.createOscillator();
  const gainNode = audioContext.createGain();
  
  oscillator.type = 'sine';
  oscillator.frequency.setValueAtTime(450, audioContext.currentTime);
  
  gainNode.gain.setValueAtTime(0, audioContext.currentTime);
  gainNode.gain.linearRampToValueAtTime(0.5, audioContext.currentTime + 0.01);
  gainNode.gain.linearRampToValueAtTime(0, audioContext.currentTime + 0.3);
  
  oscillator.connect(gainNode);
  gainNode.connect(audioContext.destination);
  
  oscillator.start();
  oscillator.stop(audioContext.currentTime + 0.3);
};

// Create a quieter radar blip detection sound
const createDetectionSound = () => {
  const audioContext = new (window.AudioContext || window.webkitAudioContext)();
  const oscillator = audioContext.createOscillator();
  const gainNode = audioContext.createGain();
  
  oscillator.type = 'sine';
  oscillator.frequency.setValueAtTime(650, audioContext.currentTime);
  
  gainNode.gain.setValueAtTime(0, audioContext.currentTime);
  gainNode.gain.linearRampToValueAtTime(0.2, audioContext.currentTime + 0.01);
  gainNode.gain.linearRampToValueAtTime(0, audioContext.currentTime + 0.1);
  
  oscillator.connect(gainNode);
  gainNode.connect(audioContext.destination);
  
  oscillator.start();
  oscillator.stop(audioContext.currentTime + 0.1);
};

// Add audio context and sound setup
const createBipSound = () => {
  const audioContext = new (window.AudioContext || window.webkitAudioContext)();
  const oscillator = audioContext.createOscillator();
  const gainNode = audioContext.createGain();
  
  oscillator.type = 'sine';
  oscillator.frequency.setValueAtTime(880, audioContext.currentTime);
  
  gainNode.gain.setValueAtTime(0, audioContext.currentTime);
  gainNode.gain.linearRampToValueAtTime(0.6, audioContext.currentTime + 0.01);
  gainNode.gain.linearRampToValueAtTime(0, audioContext.currentTime + 0.15);
  
  oscillator.connect(gainNode);
  gainNode.connect(audioContext.destination);
  
  oscillator.start();
  oscillator.stop(audioContext.currentTime + 0.15);
};

class ClickableRadar {
  constructor(container) {
    this.container = container;
    this.blips = [];
    this.radarRadius = 145.0;
    this.mouseX = 0;
    this.mouseY = 0;
    this.debugMode = false;
    this.containerWidth = container.clientWidth - 10;
    this.containerHeight = container.clientHeight - 10;
    this.selectedBlip = null;
    this.MAX_BLIPS = 15; // New constant for maximum blips
    
    this.infoPanel = document.getElementById('info-panel');
    this.blipName = document.getElementById('blip-name');
    this.blipDetails = document.getElementById('blip-details');
    
    this.init();
  }
  
  init() {
    this.scene = new THREE.Scene();
    this.camera = new THREE.OrthographicCamera(
    -this.containerWidth/2, this.containerWidth/2, 
    this.containerHeight/2, -this.containerHeight/2, 
    0.1, 1000
    );
    this.camera.position.z = 5;
    
    this.renderer = new THREE.WebGLRenderer({ antialias: true });
    this.renderer.setSize(this.containerWidth, this.containerHeight);
    this.container.appendChild(this.renderer.domElement);
    
    this.raycaster = new THREE.Raycaster();
    this.mouse = new THREE.Vector2();
    
    const radarMaterial = new THREE.ShaderMaterial({
      uniforms: {
        iTime: { value: 0 },
        iResolution: { value: new THREE.Vector2(this.containerWidth, this.containerHeight) },
        selectedBlipId: { value: -1 },
        blipPos1: { value: new THREE.Vector2() },
        blipPos2: { value: new THREE.Vector2() },
        blipPos3: { value: new THREE.Vector2() },
        blipPos4: { value: new THREE.Vector2() },
        blipPos5: { value: new THREE.Vector2() },
        numBlips: { value: 0 }
      },
      vertexShader: this.getVertexShader(),
      fragmentShader: this.getFragmentShader(),
    });
    
    const geometry = new THREE.PlaneGeometry(this.containerWidth, this.containerHeight);
    this.radarPlane = new THREE.Mesh(geometry, radarMaterial);
    this.scene.add(this.radarPlane);
    
    this.container.addEventListener('resize', this.onWindowResize.bind(this));
    this.container.addEventListener('click', this.onClick.bind(this));
    this.container.addEventListener('mousemove', this.onMouseMove.bind(this));
    window.addEventListener('keydown', this.onKeyDown.bind(this));
    
    this.animate();
  }
  
  updateBlips(users) {
    // console.log('Updating blips with users:', users);
    
    // Remove existing blips
    this.blips.forEach(blip => {
      this.scene.remove(blip.group);
    });
    this.blips = [];
    
    // Filter and sort users
    const currentUserId = page.props.auth.user.id;
    let filteredUsers = users.filter(user => user.id !== currentUserId);
    
    // Separate allies and non-allies
    const allies = filteredUsers.filter(user => {
      const followingsIds = user.followingsIds || [];
      return followingsIds.includes(currentUserId);
    });
    
    const nonAllies = filteredUsers.filter(user => {
      const followingsIds = user.followingsIds || [];
      return !followingsIds.includes(currentUserId);
    });
    
    // Sort non-allies by total score
    nonAllies.sort((a, b) => b.totalScore - a.totalScore);
    
    // Combine arrays: allies first, then top scoring non-allies
    filteredUsers = [...allies, ...nonAllies].slice(0, this.MAX_BLIPS);
    
    // Add new blips for filtered users
    let blipCount = 0;
    filteredUsers.forEach((user) => {
      // Convert hex color to RGB
      const color = user.categoryColor;
      const r = parseInt(color.slice(1, 3), 16) / 255;
      const g = parseInt(color.slice(3, 5), 16) / 255;
      const b = parseInt(color.slice(5, 7), 16) / 255;
      
      // Check if current user follows this user
      const followingsIds = user.followingsIds || [];
      const isAlly = followingsIds.includes(page.props.auth.user.id);
      
      // Set color based on ally status
      let finalColor;
      if (isAlly) {
        const lightness = 1;
        finalColor = new THREE.Color(
        Math.min(r * lightness, 1),
        Math.min(g * lightness, 1),
        Math.min(b * lightness, 1)
        );
      } else {
        finalColor = new THREE.Color(1, 1, 1); // White color for non-allies
      }
      
      const blipGeometry = new THREE.CircleGeometry(5, 32);
      const blipMaterial = new THREE.MeshBasicMaterial({ 
        color: this.selectedBlip && this.selectedBlip.userData.numId === blipCount + 1 ? 0xff0000 : finalColor,
        transparent: true,
        opacity: this.debugMode ? 0.8 : 0.8
      });
      
      const glowGeometry = new THREE.CircleGeometry(8, 32);
      const glowMaterial = new THREE.MeshBasicMaterial({
        color: this.selectedBlip && this.selectedBlip.userData.numId === blipCount + 1 ? 0xff0000 : finalColor,
        transparent: true,
        opacity: this.debugMode ? 0.5 : 0.3
      });
      
      const hitAreaGeometry = new THREE.CircleGeometry(15, 32);
      const hitAreaMaterial = new THREE.MeshBasicMaterial({
        color: 0xff0000,
        transparent: true,
        opacity: this.debugMode ? 0.3 : 0.0,
        wireframe: this.debugMode
      });
      
      const blipMesh = new THREE.Mesh(blipGeometry, blipMaterial);
      const glowMesh = new THREE.Mesh(glowGeometry, glowMaterial);
      const hitAreaMesh = new THREE.Mesh(hitAreaGeometry, hitAreaMaterial);
      
      blipMesh.userData = {
        name: user.name,
        type: "Other User",
        lastActive: user.last_active,
        category: user.category,
        categoryColor: user.categoryColor,
        totalScore: user.totalScore,
        numId: blipCount + 1,
        isAlly: isAlly,
        userId: user.id
      };
      blipMesh.name = `blip${blipCount + 1}`;
      blipMesh.userData.numId = blipCount + 1;
      
      // Group blip, glow and hit area together
      const group = new THREE.Group();
      group.add(hitAreaMesh);
      group.add(glowMesh);
      group.add(blipMesh);
      
      this.scene.add(group);
      
      this.blips.push({
        mesh: hitAreaMesh,
        group: group,
        id: `blip${blipCount + 1}`,
        numId: blipCount + 1,
        userId: user.id,
        blipMesh: blipMesh,
        glowMesh: glowMesh,
        color: finalColor.clone() // Important: clone the color
      });
      
      blipCount++;
    });
    
    // Update the number of blips in the shader
    this.radarPlane.material.uniforms.numBlips.value = blipCount;
  }
  
  updateBlipPositions(time) {
    const center = { 
      x: this.containerWidth / 2, 
      y: this.containerHeight / 2 
    };
    
    const radius = 120; // Radius within which blips will move
    
    this.blips.forEach((blip, index) => {
      // Calculate position based on index and time, but slow down the movement by dividing time by 4
      const angle = (index / this.blips.length) * Math.PI * 2 + time * 0.125; // Reduced from 0.5 to 0.125
      const distance = radius * (0.5 + 0.5 * Math.sin(time * 0.075 + index)); // Reduced from 0.3 to 0.075
      
      const x = center.x + Math.cos(angle) * distance - this.containerWidth/2;
      const y = center.y + Math.sin(angle) * distance - this.containerHeight/2;
      
      blip.group.position.set(x, y, 0);
      
      // Update uniforms for blip positions
      if (!this.radarPlane.material.uniforms[`blipPos${index + 1}`]) {
        this.radarPlane.material.uniforms[`blipPos${index + 1}`] = { value: new THREE.Vector2() };
      }
      this.radarPlane.material.uniforms[`blipPos${index + 1}`].value.set(x + this.containerWidth/2, y + this.containerHeight/2);
      
      // Pulse effect (also slowed down)
      const scale = 1 + 0.2 * Math.sin(time * 0.5 + index * Math.PI); // Reduced from 2 to 0.5
      blip.group.scale.set(scale, scale, 1);
    });
  }
  
  onMouseMove(event) {
    const rect = this.container.getBoundingClientRect();
    this.mouseX = event.clientX - rect.left;
    this.mouseY = event.clientY - rect.top;
    
    this.mouse.x = (this.mouseX / this.containerWidth) * 2 - 1;
    this.mouse.y = -(this.mouseY / this.containerHeight) * 2 + 1;
    
    this.raycaster.setFromCamera(this.mouse, this.camera);
    
    const blipMeshes = this.blips.map(b => b.mesh);
    const intersects = this.raycaster.intersectObjects(blipMeshes);
    
    if (intersects.length > 0) {
      document.body.style.cursor = 'pointer';
    } else {
      document.body.style.cursor = 'default';
    }
  }
  
  onClick(event) {
    const rect = this.container.getBoundingClientRect();
    const x = event.clientX - rect.left;
    const y = event.clientY - rect.top;
    
    this.mouse.x = (x / this.containerWidth) * 2 - 1;
    this.mouse.y = -(y / this.containerHeight) * 2 + 1;
    
    this.raycaster.setFromCamera(this.mouse, this.camera);
    
    const blipMeshes = this.blips.map(b => b.mesh);
    const intersects = this.raycaster.intersectObjects(blipMeshes);
    
    if (intersects.length > 0) {
      const clickedBlip = intersects[0].object;
      const blipData = this.blips.find(b => b.mesh === clickedBlip);
      
      if (this.selectedBlip === clickedBlip) {
        this.selectedBlip = null;
        this.radarPlane.material.uniforms.selectedBlipId.value = -1;
        this.hideBlipInfo();
        
        // Reset color of previously selected blip to its original color
        blipData.blipMesh.material.color.copy(blipData.color);
        blipData.glowMesh.material.color.copy(blipData.color);
        
        // Emit null to indicate no user selected
        emit('userSelected', null);
      } else {
        // Reset color of previously selected blip if exists
        if (this.selectedBlip) {
          const prevBlipData = this.blips.find(b => b.mesh === this.selectedBlip);
          if (prevBlipData) {
            prevBlipData.blipMesh.material.color.copy(prevBlipData.color);
            prevBlipData.glowMesh.material.color.copy(prevBlipData.color);
          }
        }
        
        this.selectedBlip = clickedBlip;
        this.radarPlane.material.uniforms.selectedBlipId.value = blipData.numId;
        this.showBlipInfo(blipData.blipMesh.userData);
        
        // Set color of newly selected blip to red
        blipData.blipMesh.material.color.setHex(0xff0000);
        blipData.glowMesh.material.color.setHex(0xff0000);
        
        // Play bip sound when selecting a blip
        createBipSound();
        
        // Emit the selected user data
        const userData = blipData.blipMesh.userData;
        emit('userSelected', {
          id: userData.userId,
          name: userData.name,
          avatar: userData.avatar,
          category: userData.category
        });
      }
    } else {
      if (this.selectedBlip) {
        const prevBlipData = this.blips.find(b => b.mesh === this.selectedBlip);
        if (prevBlipData) {
          prevBlipData.blipMesh.material.color.copy(prevBlipData.color);
          prevBlipData.glowMesh.material.color.copy(prevBlipData.color);
        }
      }
      this.selectedBlip = null;
      this.radarPlane.material.uniforms.selectedBlipId.value = -1;
      this.hideBlipInfo();
      
      // Emit null to indicate no user selected
      emit('userSelected', null);
    }
  }
  
  onKeyDown(event) {
    if ((event.key === 'd' || event.key === 'D') && event.ctrlKey) {
      this.debugMode = !this.debugMode;
      console.log('Debug mode:', this.debugMode); // Debug log
      
      if (this.debugMode) {
        document.body.classList.add('debug-mode');
      } else {
        document.body.classList.remove('debug-mode');
      }
      
      // Update all blips with new debug state
      this.updateBlips(activeUsers.value);
    }
  }
  
  showBlipInfo(blipData) {
    this.blipName.textContent = blipData.name;
    this.blipName.style.color = blipData.categoryColor;
    
    let detailsHTML = `
      <strong>Verification:</strong> ${blipData.isAlly ? 'Ally Vessel' : 'Unknown'}<br>
      <strong>Category:</strong> ${blipData.category}<br>
      <strong>Total Score:</strong> ${Math.round(blipData.totalScore * 10) / 10}
    `;
    
    this.blipDetails.innerHTML = detailsHTML;
    this.infoPanel.style.display = 'block';
    
    // Set border color based on category color
    this.infoPanel.style.borderColor = blipData.categoryColor;
    this.infoPanel.style.boxShadow = `0 0 10px ${blipData.categoryColor}80`; // 80 adds 50% transparency
  }
  
  hideBlipInfo() {
    this.infoPanel.style.display = 'none';
  }
  
  onWindowResize() {
    this.renderer.setSize(this.containerWidth, this.containerHeight);
    this.radarPlane.material.uniforms.iResolution.value.set(this.containerWidth, this.containerHeight);
  }
  
  animate() {
    requestAnimationFrame(this.animate.bind(this));
    
    const time = performance.now() * 0.001;
    
    this.radarPlane.material.uniforms.iTime.value = time;
    
    this.updateBlipPositions(time);
    
    this.renderer.render(this.scene, this.camera);
  }
  
  getVertexShader() {
    return `
      varying vec2 vUv;
      
      void main() {
        vUv = uv;
        gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.0);
      }
    `;
  }
  
  getFragmentShader() {
    // Generate uniform declarations for all possible blip positions
    let uniformDeclarations = '';
    let blipLogic = '';
    
    for (let i = 1; i <= this.MAX_BLIPS; i++) {
      uniformDeclarations += `uniform vec2 blipPos${i};\n`;
      blipLogic += `
          if (numBlips >= ${i}) {
            vec3 blipColor = (selectedBlipId == ${i}) ? red : vec3(1.0);
            finalColor += bip1(uv, blipPos${i}, ${i}) * blipColor;
            finalColor += bip2(uv, blipPos${i}, ${i}) * red;
          }
      `;
    }
    
    return `
      uniform float iTime;
      uniform vec2 iResolution;
      uniform int selectedBlipId;
      ${uniformDeclarations}
      uniform int numBlips;
      varying vec2 vUv;
      
      #define SMOOTH(r,R) (1.0-smoothstep(R-1.0,R+1.0, r))
      #define RANGE(a,b,x) ( step(a,x)*(1.0-step(b,x)) )
      #define RS(a,b,x) ( smoothstep(a-1.0,a+1.0,x)*(1.0-smoothstep(b-1.0,b+1.0,x)) )
      #define M_PI 3.1415926535897932384626433832795
      
      #define blue1 vec3(0.74,0.95,1.00)
      #define blue2 vec3(0.87,0.98,1.00)
      #define blue3 vec3(0.35,0.76,0.83)
      #define blue4 vec3(0.953,0.969,0.89)
      #define red   vec3(1.00,0.38,0.227)
      #define bg    vec3(0.080, 0.080, 0.080)

      float bip1(vec2 uv, vec2 center, int blipId) {
        if (selectedBlipId == blipId) return 0.0;
        return SMOOTH(length(uv - center), 3.0);
      }

      float bip2(vec2 uv, vec2 center, int blipId) {
        if (selectedBlipId == blipId) {
          float r = length(uv - center);
          float R = 8.0 + mod(60.0 * iTime, 30.0);
          return (0.5-0.5*cos(10.0*iTime)) * SMOOTH(r,5.0)
              + SMOOTH(6.0,r)-SMOOTH(8.0,r)
              + smoothstep(max(8.0,R-15.0),R,r)-SMOOTH(R,r);
        }
        return 0.0;
      }
      
      float movingLine(vec2 uv, vec2 center, float radius)
      {
          float theta0 = 90.0 * iTime;
          vec2 d = uv - center;
          float r = sqrt( dot( d, d ) );
          if(r<radius)
          {
              vec2 p = radius*vec2(cos(theta0*M_PI/180.0),
                                  -sin(theta0*M_PI/180.0));
              float l = length( d - p*clamp( dot(d,p)/dot(p,p), 0.0, 1.0) );
              d = normalize(d);
              float theta = mod(180.0*atan(d.y,d.x)/M_PI+theta0,360.0);
              float gradient = clamp(1.0-theta/90.0,0.0,1.0);
              return SMOOTH(l,1.0)+0.5*gradient;
          }
          else return 0.0;
      }
      
      float circle(vec2 uv, vec2 center, float radius, float width)
      {
          float r = length(uv - center);
          return SMOOTH(r-width/2.0,radius)-SMOOTH(r+width/2.0,radius);
      }
      
      float circle2(vec2 uv, vec2 center, float radius, float width, float opening)
      {
          vec2 d = uv - center;
          float r = sqrt( dot( d, d ) );
          d = normalize(d);
          if( abs(d.y) > opening )
              return SMOOTH(r-width/2.0,radius)-SMOOTH(r+width/2.0,radius);
          else
              return 0.0;
      }
      
      float circle3(vec2 uv, vec2 center, float radius, float width)
      {
          vec2 d = uv - center;
          float r = sqrt( dot( d, d ) );
          d = normalize(d);
          float theta = 180.0*(atan(d.y,d.x)/M_PI);
          return smoothstep(2.0, 2.1, abs(mod(theta+2.0,45.0)-2.0)) *
              mix( 0.5, 1.0, step(45.0, abs(mod(theta, 180.0)-90.0)) ) *
              (SMOOTH(r-width/2.0,radius)-SMOOTH(r+width/2.0,radius));
      }
      
      float triangles(vec2 uv, vec2 center, float radius)
      {
          vec2 d = uv - center;
          return RS(-8.0, 0.0, d.x-radius) * (1.0-smoothstep( 7.0+d.x-radius,9.0+d.x-radius, abs(d.y)))
               + RS( 0.0, 8.0, d.x+radius) * (1.0-smoothstep( 7.0-d.x-radius,9.0-d.x-radius, abs(d.y)))
               + RS(-8.0, 0.0, d.y-radius) * (1.0-smoothstep( 7.0+d.y-radius,9.0+d.y-radius, abs(d.x)))
               + RS( 0.0, 8.0, d.y+radius) * (1.0-smoothstep( 7.0-d.y-radius,9.0-d.y-radius, abs(d.x)));
      }
      
      float _cross(vec2 uv, vec2 center, float radius)
      {
          vec2 d = uv - center;
          int x = int(d.x);
          int y = int(d.y);
          float r = sqrt( dot( d, d ) );
          if( (r<radius) && ( (x==y) || (x==-y) ) )
              return 1.0;
          else return 0.0;
      }
      
      void main() {
          vec2 uv = vUv * iResolution;
          vec3 finalColor = bg;
          vec2 c = iResolution.xy/2.0;
          
          float scale = 340.0/800.0;
          float radarSize = 150.0;
          
          finalColor += vec3( 0.3*_cross(uv, c, radarSize) );
          finalColor += ( circle(uv, c, 55.0, 1.0)
                        + circle(uv, c, 95.0, 1.0) ) * blue1;
          finalColor += (circle(uv, c, radarSize, 2.0) );
          finalColor += circle3(uv, c, 165.0, 3.0) * blue1;
          finalColor += triangles(uv, c, 160.0 + 20.0*sin(iTime)) * blue2;
          finalColor += movingLine(uv, c, radarSize) * blue3;
          finalColor += circle(uv, c, 8.0, 1.0) * blue3;
          finalColor += 0.7 * circle2(uv, c, 135.0, 1.0, 0.5+0.2*cos(iTime)) * blue3;

          ${blipLogic}
          
          gl_FragColor = vec4(finalColor, 1.0);
      }
    `;
  }
  
  destroy() {
    this.container.removeEventListener('resize', this.onWindowResize.bind(this));
    this.container.removeEventListener('click', this.onClick.bind(this));
    this.container.removeEventListener('mousemove', this.onMouseMove.bind(this));
    window.removeEventListener('keydown', this.onKeyDown.bind(this));
    
    this.renderer.dispose();
    this.scene.traverse((object) => {
      if (object.geometry) object.geometry.dispose();
      if (object.material) {
        if (object.material.length) {
          for (let i = 0; i < object.material.length; ++i) {
            object.material[i].dispose();
          }
        } else {
          object.material.dispose();
        }
      }
    });
  }
}

onMounted(() => {
  if (radarContainer.value) {
    radar = new ClickableRadar(radarContainer.value);
    
    // console.log('Connecting to Echo presence channel...');
    
    // Subscribe to presence channel
    Echo.join(`radar`)
    .here((users) => {
      //   console.log('Initial users in channel:', users);
      activeUsers.value = users;
      
      // Store initial user IDs
      previousUserIds.value = new Set(users.map(user => user.id));
      
      radar.updateBlips(users);
    })
    .joining((user) => {
      //    console.log('User joining:', user);
      // Check if this is truly a new user
      if (!previousUserIds.value.has(user.id)) {
        // Play sound for new user detection
        createDetectionSound();
        
        // Add user to known users set
        previousUserIds.value.add(user.id);
      }
      
      activeUsers.value.push(user);
      radar.updateBlips(activeUsers.value);
    })
    .leaving((user) => {
      //   console.log('User leaving:', user);
      activeUsers.value = activeUsers.value.filter(u => u.id !== user.id);
      
      // Remove from previous users set
      previousUserIds.value.delete(user.id);
      
      radar.updateBlips(activeUsers.value);
    })
    .error((error) => {
      console.error('Echo connection error:', error);
    });
  }
});

onBeforeUnmount(() => {
  if (radar) {
    console.log('Cleaning up radar and leaving Echo channel');
    radar.destroy();
    Echo.leave('presence-online-users');
  }
});
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;700&display=swap');

.radar-widget {
  width: 100%;
  height: 350px;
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
  height: 100%;
  display: flex;
  flex-direction: column;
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

.radar-container {
  width: 100%;
  flex: 1;
  position: relative;
  background-color: #0a0a0a;
  overflow: hidden;
  margin: 0 auto;
  padding: 5px;
  box-shadow: 
  inset 0 0 4px rgba(211, 200, 53, 0.2),
  inset 0 0 8px rgba(0, 0, 0, 0.5),
  inset 0 0 12px rgba(0, 0, 0, 0.8),
  0 0 5px rgba(211, 200, 53, 0.1);
  border: 1px solid rgba(211, 200, 53, 0.1);
}

#info-panel {
  position: absolute;
  bottom: 10px;
  left: 10px;
  background-color: rgba(0, 0, 0, 0.8);
  color: #35c2d3;
  padding: 10px;
  border-radius: 5px;
  display: none;
  border: 1px solid #35c2d3;
  box-shadow: 0 0 10px rgba(53, 194, 211, 0.5);
  z-index: 1000;
  max-width: 180px;
  font-size: 12px;
}

#info-panel h3 {
  margin-top: 0;
  margin-bottom: 8px;
  color: white;
  font-size: 14px;
}

@media (max-width: 400px) {
  #info-panel {
    max-width: 150px;
    font-size: 10px;
  }
  
  #info-panel h3 {
    font-size: 12px;
  }
}
</style> 