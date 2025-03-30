<template>
  <div class="radar-container" ref="radarContainer">
    <div id="info-panel">
      <h3 id="blip-name">Blip Info</h3>
      <div id="blip-details">Click on a blip for more information</div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref, onBeforeUnmount } from 'vue';
import * as THREE from 'three';

const radarContainer = ref(null);
let radar = null;

// Add audio context and sound setup
const createBipSound = () => {
  const audioContext = new (window.AudioContext || window.webkitAudioContext)();
  const oscillator = audioContext.createOscillator();
  const gainNode = audioContext.createGain();
  
  oscillator.type = 'sine';
  oscillator.frequency.setValueAtTime(880, audioContext.currentTime); // Higher pitch
  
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
      },
      vertexShader: this.getVertexShader(),
      fragmentShader: this.getFragmentShader(),
    });
    
    const geometry = new THREE.PlaneGeometry(this.containerWidth, this.containerHeight);
    this.radarPlane = new THREE.Mesh(geometry, radarMaterial);
    this.scene.add(this.radarPlane);
    
    this.setupBlips();
    
    this.container.addEventListener('resize', this.onWindowResize.bind(this));
    this.container.addEventListener('click', this.onClick.bind(this));
    this.container.addEventListener('mousemove', this.onMouseMove.bind(this));
    window.addEventListener('keydown', this.onKeyDown.bind(this));
    
    this.animate();
  }
  
  setupBlips() {
    const blip1 = {
      id: 'blip1',
      numId: 1,
      color: 0xffffff,
      size: 15,
      data: { 
        name: "Allied Scout", 
        type: "Friendly", 
        distance: "127 km",
        speed: "680 km/h",
        heading: "Northeast",
        threat: "None"
      }
    };
    
    const blip2 = {
      id: 'blip2',
      numId: 2,
      color: 0xffffff,
      size: 15,
      data: { 
        name: "Unknown Contact", 
        type: "Unidentified", 
        distance: "185 km",
        speed: "320 km/h",
        heading: "Southwest",
        threat: "Unknown"
      }
    };
    
    const blip3 = {
      id: 'blip3',
      numId: 3,
      color: 0xffffff,
      size: 20,
      data: { 
        name: "Hostile Fighter", 
        type: "Enemy", 
        distance: "62 km",
        speed: "1240 km/h",
        heading: "Northwest",
        threat: "High"
      }
    };
    
    [blip1, blip2, blip3].forEach(blipData => {
      const blipGeometry = new THREE.CircleGeometry(blipData.size, 32);
      const blipMaterial = new THREE.MeshBasicMaterial({ 
        color: blipData.color,
        transparent: true,
        opacity: this.debugMode ? 0.3 : 0.0
      });
      
      blipMaterial.userData = { isHitArea: true };
      
      const blipMesh = new THREE.Mesh(blipGeometry, blipMaterial);
      blipMesh.userData = blipData.data;
      blipMesh.name = blipData.id;
      blipMesh.userData.numId = blipData.numId;
      if (this.debugMode) blipMesh.material.userData.isHitArea = true;
      
      this.scene.add(blipMesh);
      
      this.blips.push({
        mesh: blipMesh,
        ...blipData
      });
    });
  }
  
  MOV(a, b, c, d, t) {
    return new THREE.Vector2(
      a * Math.cos(t) + b * Math.cos(0.1 * t),
      c * Math.sin(t) + d * Math.cos(0.1 * t)
    );
  }
  
  getBlipShaderPosition(blipId, time) {
    const center = { 
      x: this.containerWidth / 2, 
      y: this.containerHeight / 2 
    };
    
    let t = 0;
    let x = 0;
    let y = 0;
    let scale = 1.0;
    
    if (blipId === 'blip1') {
      t = 3.0 + 0.1 * time;
      scale = 65.0;
      x = 1.3 * Math.cos(t) + 1.0 * Math.cos(0.1 * t);
      y = 1.0 * Math.sin(t) + 1.4 * Math.cos(0.1 * t);
    } else if (blipId === 'blip2') {
      t = -2.0 + Math.sin(0.1 * time) + 0.15 * time;
      scale = 65.0;
      x = 0.9 * Math.cos(t) - 1.1 * Math.cos(0.1 * t);
      y = 1.7 * Math.sin(t) + 0.8 * Math.cos(0.1 * t);
    } else if (blipId === 'blip3') {
      t = Math.sin(0.1 * time + 7.0) + 0.2 * time;
      scale = 25.0;
      x = 1.54 * Math.cos(t) + 1.7 * Math.cos(0.1 * t);
      y = 1.37 * Math.sin(t) + 1.8 * Math.cos(0.1 * t);
    }
    
    return {
      x: center.x + x * scale,
      y: center.y + y * scale
    };
  }
  
  updateBlipPositions(time) {
    this.blips.forEach(blip => {
      const position = this.getBlipShaderPosition(blip.id, time);
      
      const x = position.x - this.containerWidth/2;
      const y = position.y - this.containerHeight/2;
      
      blip.mesh.position.set(x, y, 0);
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
      
      if (this.selectedBlip === clickedBlip) {
        this.selectedBlip = null;
        this.radarPlane.material.uniforms.selectedBlipId.value = -1;
        this.hideBlipInfo();
      } else {
        this.selectedBlip = clickedBlip;
        this.radarPlane.material.uniforms.selectedBlipId.value = clickedBlip.userData.numId;
        this.showBlipInfo(clickedBlip.userData);
        // Play bip sound when selecting a blip
        createBipSound();
      }
    } else {
      this.selectedBlip = null;
      this.radarPlane.material.uniforms.selectedBlipId.value = -1;
      this.hideBlipInfo();
    }
  }
  
  onKeyDown(event) {
    if (event.key === 'd' || event.key === 'D') {
      this.debugMode = !this.debugMode;
      
      if (this.debugMode) {
        document.body.classList.add('debug-mode');
      } else {
        document.body.classList.remove('debug-mode');
      }
      
      this.blips.forEach(blip => {
        blip.mesh.material.opacity = this.debugMode ? 0.3 : 0.0;
      });
    }
  }
  
  showBlipInfo(blipData) {
    this.blipName.textContent = blipData.name;
    
    let detailsHTML = '';
    for (const [key, value] of Object.entries(blipData)) {
      if (key !== 'name') {
        detailsHTML += `<strong>${key}:</strong> ${value}<br>`;
      }
    }
    
    this.blipDetails.innerHTML = detailsHTML;
    this.infoPanel.style.display = 'block';
    
    if (blipData.type === 'Enemy') {
      this.infoPanel.style.borderColor = '#ff3b3b';
      this.infoPanel.style.boxShadow = '0 0 10px rgba(255, 59, 59, 0.5)';
    } else if (blipData.type === 'Friendly') {
      this.infoPanel.style.borderColor = '#35c2d3';
      this.infoPanel.style.boxShadow = '0 0 10px rgba(53, 194, 211, 0.5)';
    } else {
      this.infoPanel.style.borderColor = '#ffcc00';
      this.infoPanel.style.boxShadow = '0 0 10px rgba(255, 204, 0, 0.5)';
    }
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
    return `
      uniform float iTime;
      uniform vec2 iResolution;
      uniform int selectedBlipId;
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
      #define bg    vec3(0.080, 0.080, 0.080) // #0a0a0a in normalized RGB
      
      #define MOV(a,b,c,d,t) (vec2(a*cos(t)+b*cos(0.1*(t)), c*sin(t)+d*cos(0.1*(t))))
      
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
      
      float dots(vec2 uv, vec2 center, float radius)
      {
          vec2 d = uv - center;
          float r = sqrt( dot( d, d ) );
          if( r <= 2.5 )
              return 1.0;
          if( ( r<= radius) && ( (abs(d.y+0.5)<=1.0) && ( mod(d.x+1.0, 50.0) < 2.0 ) ) )
              return 1.0;
          else if ( (abs(d.y+0.5)<=1.0) && ( r >= 50.0 ) && ( r < 115.0 ) )
              return 0.5;
          else
              return 0.0;
      }
      
      float bip1(vec2 uv, vec2 center, int blipId)
      {
          if (selectedBlipId == blipId) return 0.0;
          return SMOOTH(length(uv - center), 3.0);
      }
      
      float bip2(vec2 uv, vec2 center, int blipId)
      {
          if (selectedBlipId == blipId) {
              float r = length(uv - center);
              float R = 8.0+mod(60.0*iTime, 30.0);
              return (0.5-0.5*cos(10.0*iTime)) * SMOOTH(r,5.0)
                  + SMOOTH(6.0,r)-SMOOTH(8.0,r)
                  + smoothstep(max(8.0,R-15.0),R,r)-SMOOTH(R,r);
          }
          return 0.0;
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
          
          if (length(uv-c) < radarSize) {
              vec2 p1 = 65.0*MOV(1.3,1.0,1.0,1.4,3.0+0.1*iTime);
              vec3 blip1Color = (selectedBlipId == 1) ? red : vec3(1,1,1);
              finalColor += bip1(uv, c+p1, 1) * blip1Color;
              finalColor += bip2(uv, c+p1, 1) * red;
              
              vec2 p2 = 65.0*MOV(0.9,-1.1,1.7,0.8,-2.0+sin(0.1*iTime)+0.15*iTime);
              vec3 blip2Color = (selectedBlipId == 2) ? red : vec3(1,1,1);
              finalColor += bip1(uv, c+p2, 2) * blip2Color;
              finalColor += bip2(uv, c+p2, 2) * red;
              
              vec2 p3 = 25.0*MOV(1.54,1.7,1.37,1.8,sin(0.1*iTime+7.0)+0.2*iTime);
              vec3 blip3Color = (selectedBlipId == 3) ? red : vec3(1,1,1);
              finalColor += bip1(uv, c+p3, 3) * blip3Color;
              finalColor += bip2(uv, c+p3, 3) * red;
          }
          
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
  }
});

onBeforeUnmount(() => {
  if (radar) {
    radar.destroy();
  }
});
</script>

<style scoped>
.radar-container {
  width: 350px;
  height: 350px;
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