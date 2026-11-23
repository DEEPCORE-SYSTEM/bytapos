<template>
  <div class="barcode-scanner" v-if="visible">
    <div class="scanner-overlay" @click="closeScanner"></div>
    <div class="scanner-container">
      <!-- Header del escáner -->
      <div class="scanner-header">
        <div class="scanner-title">
          <i class="fas fa-qrcode"></i>
          Escáner de Códigos
        </div>
        <div class="scanner-controls">
          <button @click="toggleFlash" class="btn-control" :class="{ active: flashEnabled }">
            <i class="fas fa-flashlight"></i>
          </button>
          <button @click="switchCamera" class="btn-control">
            <i class="fas fa-camera-rotate"></i>
          </button>
          <button @click="closeScanner" class="btn-control">
            <i class="fas fa-times"></i>
          </button>
        </div>
      </div>

      <!-- Área de escaneo -->
      <div class="scanner-content">
        <div class="scanner-viewport" ref="scannerViewport">
          <video 
            ref="videoElement"
            class="scanner-video"
            :class="{ 'scanner-video-flipped': isFlipped }"
            autoplay
            playsinline
            muted
          ></video>
          
          <!-- Overlay de escaneo -->
          <div class="scanner-overlay-ui">
            <div class="scanner-frame">
              <div class="scanner-corner top-left"></div>
              <div class="scanner-corner top-right"></div>
              <div class="scanner-corner bottom-left"></div>
              <div class="scanner-corner bottom-right"></div>
            </div>
            
            <!-- Línea de escaneo animada -->
            <div class="scanner-line"></div>
            
            <!-- Instrucciones -->
            <div class="scanner-instructions">
              <p>Apunta la cámara al código de barras o QR</p>
            </div>
          </div>
        </div>

        <!-- Resultados del escaneo -->
        <div class="scanner-results" v-if="scanResults.length > 0">
          <div class="results-header">
            <h4>Resultados del Escaneo</h4>
            <button @click="clearResults" class="btn-clear">
              <i class="fas fa-trash"></i>
            </button>
          </div>
          
          <div class="results-list">
            <div 
              v-for="(result, index) in scanResults" 
              :key="index"
              class="result-item"
              @click="selectResult(result)"
            >
              <div class="result-type">
                <i :class="getResultIcon(result.format)"></i>
                {{ result.format }}
              </div>
              <div class="result-text">{{ result.text }}</div>
              <div class="result-time">{{ formatTime(result.timestamp) }}</div>
            </div>
          </div>
        </div>

        <!-- Controles del escáner -->
        <div class="scanner-controls-bottom">
          <button @click="toggleScanner" class="btn-scanner" :class="{ active: isScanning }">
            <i :class="isScanning ? 'fas fa-pause' : 'fas fa-play'"></i>
            {{ isScanning ? 'Pausar' : 'Escanear' }}
          </button>
          
          <button @click="captureImage" class="btn-capture">
            <i class="fas fa-camera"></i>
            Capturar
          </button>
          
          <button @click="toggleManualInput" class="btn-manual">
            <i class="fas fa-keyboard"></i>
            Manual
          </button>
        </div>
      </div>
    </div>

    <!-- Input manual -->
    <div class="manual-input" v-if="showManualInput">
      <div class="manual-input-header">
        <h4>Ingreso Manual</h4>
        <button @click="toggleManualInput" class="btn-close">
          <i class="fas fa-times"></i>
        </button>
      </div>
      
      <div class="manual-input-content">
        <input 
          type="text" 
          v-model="manualCode"
          placeholder="Ingresa el código manualmente"
          class="manual-input-field"
          @keyup.enter="submitManualCode"
        >
        
        <div class="manual-input-actions">
          <button @click="submitManualCode" class="btn-submit">
            <i class="fas fa-check"></i>
            Agregar
          </button>
          <button @click="toggleManualInput" class="btn-cancel">
            <i class="fas fa-times"></i>
            Cancelar
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, onMounted, onUnmounted, nextTick } from 'vue'

export default {
  name: 'BarcodeScanner',
  props: {
    visible: {
      type: Boolean,
      default: false
    },
    formats: {
      type: Array,
      default: () => ['qr_code', 'code_128', 'code_39', 'ean_13', 'ean_8', 'upc_a', 'upc_e']
    },
    continuous: {
      type: Boolean,
      default: true
    }
  },
  emits: ['scan', 'close', 'error'],
  setup(props, { emit }) {
    const videoElement = ref(null)
    const scannerViewport = ref(null)
    const isScanning = ref(false)
    const flashEnabled = ref(false)
    const isFlipped = ref(false)
    const scanResults = ref([])
    const showManualInput = ref(false)
    const manualCode = ref('')
    
    let stream = null
    let codeReader = null
    let scanInterval = null

    // Inicializar escáner
    const initializeScanner = async () => {
      try {
        // Verificar soporte de cámara
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
          throw new Error('Cámara no soportada en este dispositivo')
        }

        // Obtener stream de cámara
        stream = await navigator.mediaDevices.getUserMedia({
          video: {
            facingMode: 'environment', // Cámara trasera
            width: { ideal: 1280 },
            height: { ideal: 720 }
          }
        })

        if (videoElement.value) {
          videoElement.value.srcObject = stream
        }

        // Inicializar lector de códigos (simulado)
        codeReader = {
          decodeFromVideoElement: (video, callback) => {
            // Simular detección de códigos
            if (isScanning.value) {
              // En una implementación real, usarías una librería como ZXing o QuaggaJS
              setTimeout(() => {
                if (Math.random() > 0.95) { // 5% de probabilidad de detectar código
                  const mockResult = {
                    text: 'MOCK_CODE_' + Date.now(),
                    format: 'code_128',
                    timestamp: new Date()
                  }
                  callback(mockResult)
                }
              }, 1000)
            }
          }
        }

        return true
      } catch (error) {
        console.error('Error initializing scanner:', error)
        emit('error', error.message)
        return false
      }
    }

    // Iniciar escaneo
    const startScanning = async () => {
      if (!codeReader || !videoElement.value) {
        return
      }

      isScanning.value = true

      const scanCallback = (result) => {
        if (result && result.text) {
          handleScanResult(result)
        }
      }

      // Iniciar escaneo continuo
      if (props.continuous) {
        scanInterval = setInterval(() => {
          if (isScanning.value) {
            codeReader.decodeFromVideoElement(videoElement.value, scanCallback)
          }
        }, 1000)
      } else {
        codeReader.decodeFromVideoElement(videoElement.value, scanCallback)
      }
    }

    // Detener escaneo
    const stopScanning = () => {
      isScanning.value = false
      if (scanInterval) {
        clearInterval(scanInterval)
        scanInterval = null
      }
    }

    // Manejar resultado del escaneo
    const handleScanResult = (result) => {
      const scanResult = {
        text: result.text,
        format: result.format || 'unknown',
        timestamp: new Date()
      }

      // Agregar a resultados
      scanResults.value.unshift(scanResult)

      // Emitir evento
      emit('scan', scanResult)

      // Si no es continuo, detener después del primer escaneo
      if (!props.continuous) {
        stopScanning()
      }
    }

    // Toggle escáner
    const toggleScanner = () => {
      if (isScanning.value) {
        stopScanning()
      } else {
        startScanning()
      }
    }

    // Cerrar escáner
    const closeScanner = () => {
      stopScanning()
      if (stream) {
        stream.getTracks().forEach(track => track.stop())
        stream = null
      }
      emit('close')
    }

    // Toggle flash
    const toggleFlash = async () => {
      try {
        if (stream) {
          const videoTrack = stream.getVideoTracks()[0]
          if (videoTrack && videoTrack.getCapabilities) {
            const capabilities = videoTrack.getCapabilities()
            if (capabilities.torch) {
              await videoTrack.applyConstraints({
                advanced: [{ torch: !flashEnabled.value }]
              })
              flashEnabled.value = !flashEnabled.value
            }
          }
        }
      } catch (error) {
        console.error('Error toggling flash:', error)
      }
    }

    // Cambiar cámara
    const switchCamera = async () => {
      try {
        stopScanning()
        
        if (stream) {
          stream.getTracks().forEach(track => track.stop())
        }

        const facingMode = isFlipped.value ? 'environment' : 'user'
        isFlipped.value = !isFlipped.value

        stream = await navigator.mediaDevices.getUserMedia({
          video: {
            facingMode: facingMode,
            width: { ideal: 1280 },
            height: { ideal: 720 }
          }
        })

        if (videoElement.value) {
          videoElement.value.srcObject = stream
        }

        if (isScanning.value) {
          startScanning()
        }
      } catch (error) {
        console.error('Error switching camera:', error)
        emit('error', 'Error al cambiar cámara')
      }
    }

    // Capturar imagen
    const captureImage = () => {
      if (videoElement.value) {
        const canvas = document.createElement('canvas')
        const context = canvas.getContext('2d')
        
        canvas.width = videoElement.value.videoWidth
        canvas.height = videoElement.value.videoHeight
        
        context.drawImage(videoElement.value, 0, 0)
        
        const imageData = canvas.toDataURL('image/jpeg')
        
        // Emitir imagen capturada
        emit('scan', {
          text: 'CAPTURED_IMAGE',
          format: 'image',
          timestamp: new Date(),
          imageData: imageData
        })
      }
    }

    // Toggle input manual
    const toggleManualInput = () => {
      showManualInput.value = !showManualInput.value
      if (showManualInput.value) {
        manualCode.value = ''
      }
    }

    // Enviar código manual
    const submitManualCode = () => {
      if (manualCode.value.trim()) {
        const result = {
          text: manualCode.value.trim(),
          format: 'manual',
          timestamp: new Date()
        }
        
        scanResults.value.unshift(result)
        emit('scan', result)
        toggleManualInput()
      }
    }

    // Limpiar resultados
    const clearResults = () => {
      scanResults.value = []
    }

    // Seleccionar resultado
    const selectResult = (result) => {
      emit('scan', result)
    }

    // Obtener icono del formato
    const getResultIcon = (format) => {
      const icons = {
        'qr_code': 'fas fa-qrcode',
        'code_128': 'fas fa-barcode',
        'code_39': 'fas fa-barcode',
        'ean_13': 'fas fa-barcode',
        'ean_8': 'fas fa-barcode',
        'upc_a': 'fas fa-barcode',
        'upc_e': 'fas fa-barcode',
        'manual': 'fas fa-keyboard',
        'image': 'fas fa-camera'
      }
      return icons[format] || 'fas fa-barcode'
    }

    // Formatear tiempo
    const formatTime = (timestamp) => {
      return new Date(timestamp).toLocaleTimeString()
    }

    // Watch para visibilidad
    const handleVisibilityChange = async () => {
      if (props.visible) {
        await nextTick()
        const initialized = await initializeScanner()
        if (initialized) {
          startScanning()
        }
      } else {
        stopScanning()
        if (stream) {
          stream.getTracks().forEach(track => track.stop())
          stream = null
        }
      }
    }

    // Lifecycle
    onMounted(() => {
      if (props.visible) {
        handleVisibilityChange()
      }
    })

    onUnmounted(() => {
      stopScanning()
      if (stream) {
        stream.getTracks().forEach(track => track.stop())
      }
    })

    return {
      videoElement,
      scannerViewport,
      isScanning,
      flashEnabled,
      isFlipped,
      scanResults,
      showManualInput,
      manualCode,
      toggleScanner,
      closeScanner,
      toggleFlash,
      switchCamera,
      captureImage,
      toggleManualInput,
      submitManualCode,
      clearResults,
      selectResult,
      getResultIcon,
      formatTime
    }
  }
}
</script>

<style scoped>
.barcode-scanner {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  z-index: 1000;
  background: black;
}

.scanner-overlay {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.8);
}

.scanner-container {
  position: relative;
  width: 100%;
  height: 100%;
  display: flex;
  flex-direction: column;
}

.scanner-header {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  z-index: 10;
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem;
  background: linear-gradient(to bottom, rgba(0, 0, 0, 0.7), transparent);
  color: white;
}

.scanner-title {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-weight: 600;
  font-size: 1.125rem;
}

.scanner-controls {
  display: flex;
  gap: 0.5rem;
}

.btn-control {
  background: rgba(255, 255, 255, 0.2);
  border: 1px solid rgba(255, 255, 255, 0.3);
  color: white;
  padding: 0.75rem;
  border-radius: 50%;
  cursor: pointer;
  transition: all 0.3s ease;
  width: 44px;
  height: 44px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.btn-control:hover {
  background: rgba(255, 255, 255, 0.3);
}

.btn-control.active {
  background: #007bff;
  border-color: #007bff;
}

.scanner-content {
  flex: 1;
  display: flex;
  flex-direction: column;
  position: relative;
}

.scanner-viewport {
  flex: 1;
  position: relative;
  overflow: hidden;
}

.scanner-video {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.scanner-video-flipped {
  transform: scaleX(-1);
}

.scanner-overlay-ui {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
}

.scanner-frame {
  position: relative;
  width: 250px;
  height: 250px;
  border: 2px solid transparent;
}

.scanner-corner {
  position: absolute;
  width: 30px;
  height: 30px;
  border: 3px solid #00ff00;
}

.scanner-corner.top-left {
  top: 0;
  left: 0;
  border-right: none;
  border-bottom: none;
}

.scanner-corner.top-right {
  top: 0;
  right: 0;
  border-left: none;
  border-bottom: none;
}

.scanner-corner.bottom-left {
  bottom: 0;
  left: 0;
  border-right: none;
  border-top: none;
}

.scanner-corner.bottom-right {
  bottom: 0;
  right: 0;
  border-left: none;
  border-top: none;
}

.scanner-line {
  position: absolute;
  top: 50%;
  left: 50%;
  width: 200px;
  height: 2px;
  background: linear-gradient(90deg, transparent, #00ff00, transparent);
  transform: translate(-50%, -50%);
  animation: scanLine 2s linear infinite;
}

@keyframes scanLine {
  0% {
    transform: translate(-50%, -200px);
  }
  100% {
    transform: translate(-50%, 200px);
  }
}

.scanner-instructions {
  position: absolute;
  bottom: 2rem;
  left: 50%;
  transform: translateX(-50%);
  text-align: center;
  color: white;
  background: rgba(0, 0, 0, 0.7);
  padding: 1rem 2rem;
  border-radius: 8px;
}

.scanner-results {
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  background: white;
  max-height: 300px;
  overflow-y: auto;
  border-radius: 16px 16px 0 0;
  animation: slideUp 0.3s ease-out;
}

.results-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem;
  border-bottom: 1px solid #e9ecef;
}

.results-header h4 {
  margin: 0;
  color: #495057;
}

.btn-clear {
  background: none;
  border: none;
  color: #6c757d;
  cursor: pointer;
  padding: 0.5rem;
  border-radius: 4px;
  transition: all 0.2s ease;
}

.btn-clear:hover {
  background: #f8f9fa;
  color: #495057;
}

.results-list {
  padding: 0.5rem;
}

.result-item {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 0.75rem;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.2s ease;
  border-bottom: 1px solid #f8f9fa;
}

.result-item:hover {
  background: #f8f9fa;
}

.result-type {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  color: #6c757d;
  font-size: 0.875rem;
  min-width: 80px;
}

.result-text {
  flex: 1;
  font-weight: 500;
  color: #495057;
  word-break: break-all;
}

.result-time {
  color: #6c757d;
  font-size: 0.75rem;
}

.scanner-controls-bottom {
  position: absolute;
  bottom: 1rem;
  left: 50%;
  transform: translateX(-50%);
  display: flex;
  gap: 1rem;
  z-index: 10;
}

.btn-scanner,
.btn-capture,
.btn-manual {
  background: rgba(255, 255, 255, 0.9);
  border: none;
  color: #495057;
  padding: 0.75rem 1.5rem;
  border-radius: 25px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.btn-scanner:hover,
.btn-capture:hover,
.btn-manual:hover {
  background: white;
  transform: translateY(-2px);
}

.btn-scanner.active {
  background: #28a745;
  color: white;
}

.manual-input {
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  background: white;
  border-radius: 16px 16px 0 0;
  animation: slideUp 0.3s ease-out;
  z-index: 20;
}

.manual-input-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem;
  border-bottom: 1px solid #e9ecef;
}

.manual-input-header h4 {
  margin: 0;
  color: #495057;
}

.btn-close {
  background: none;
  border: none;
  color: #6c757d;
  cursor: pointer;
  padding: 0.5rem;
  border-radius: 4px;
  transition: all 0.2s ease;
}

.btn-close:hover {
  background: #f8f9fa;
  color: #495057;
}

.manual-input-content {
  padding: 1rem;
}

.manual-input-field {
  width: 100%;
  padding: 0.75rem;
  border: 2px solid #e9ecef;
  border-radius: 8px;
  font-size: 1rem;
  margin-bottom: 1rem;
  outline: none;
  transition: border-color 0.2s ease;
}

.manual-input-field:focus {
  border-color: #007bff;
}

.manual-input-actions {
  display: flex;
  gap: 0.75rem;
}

.btn-submit,
.btn-cancel {
  flex: 1;
  padding: 0.75rem;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.2s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
}

.btn-submit {
  background: #28a745;
  color: white;
}

.btn-submit:hover {
  background: #218838;
}

.btn-cancel {
  background: #6c757d;
  color: white;
}

.btn-cancel:hover {
  background: #5a6268;
}

@keyframes slideUp {
  from {
    transform: translateY(100%);
  }
  to {
    transform: translateY(0);
  }
}

/* Responsive */
@media (max-width: 768px) {
  .scanner-frame {
    width: 200px;
    height: 200px;
  }
  
  .scanner-line {
    width: 150px;
  }
  
  .scanner-controls-bottom {
    flex-direction: column;
    gap: 0.5rem;
  }
  
  .btn-scanner,
  .btn-capture,
  .btn-manual {
    padding: 0.5rem 1rem;
    font-size: 0.875rem;
  }
}
</style>
