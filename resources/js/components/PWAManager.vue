<template>
  <div class="pwa-manager">
    <!-- Banner de instalación -->
    <div v-if="showInstallBanner" class="install-banner">
      <div class="banner-content">
        <div class="banner-icon">
          <i class="fas fa-download"></i>
        </div>
        <div class="banner-text">
          <h4>Instalar CorePOS</h4>
          <p>Instala la app para una mejor experiencia</p>
        </div>
        <div class="banner-actions">
          <button @click="installApp" class="btn-install">
            Instalar
          </button>
          <button @click="dismissInstallBanner" class="btn-dismiss">
            <i class="fas fa-times"></i>
          </button>
        </div>
      </div>
    </div>

    <!-- Notificación de actualización -->
    <div v-if="showUpdateNotification" class="update-notification">
      <div class="notification-content">
        <div class="notification-icon">
          <i class="fas fa-sync-alt"></i>
        </div>
        <div class="notification-text">
          <h4>Nueva versión disponible</h4>
          <p>Actualiza para obtener las últimas funciones</p>
        </div>
        <div class="notification-actions">
          <button @click="updateApp" class="btn-update">
            Actualizar
          </button>
          <button @click="dismissUpdateNotification" class="btn-dismiss">
            <i class="fas fa-times"></i>
          </button>
        </div>
      </div>
    </div>

    <!-- Indicador de estado offline -->
    <div v-if="!isOnline" class="offline-indicator">
      <div class="offline-content">
        <i class="fas fa-wifi"></i>
        <span>Sin conexión - Modo offline</span>
      </div>
    </div>

    <!-- Modal de configuración PWA -->
    <div v-if="showPWAModal" class="modal-overlay" @click="closePWAModal">
      <div class="modal-content pwa-modal" @click.stop>
        <div class="modal-header">
          <h3>Configuración de la App</h3>
          <button @click="closePWAModal" class="btn-close">
            <i class="fas fa-times"></i>
          </button>
        </div>
        <div class="modal-body">
          <div class="pwa-settings">
            <div class="setting-item">
              <div class="setting-info">
                <h4>Notificaciones Push</h4>
                <p>Recibe alertas sobre ventas, stock bajo y más</p>
              </div>
              <div class="setting-control">
                <label class="switch">
                  <input 
                    type="checkbox" 
                    v-model="pushNotificationsEnabled"
                    @change="togglePushNotifications"
                  >
                  <span class="slider"></span>
                </label>
              </div>
            </div>

            <div class="setting-item">
              <div class="setting-info">
                <h4>Sincronización en Segundo Plano</h4>
                <p>Sincroniza datos automáticamente cuando la app está cerrada</p>
              </div>
              <div class="setting-control">
                <label class="switch">
                  <input 
                    type="checkbox" 
                    v-model="backgroundSyncEnabled"
                    @change="toggleBackgroundSync"
                  >
                  <span class="slider"></span>
                </label>
              </div>
            </div>

            <div class="setting-item">
              <div class="setting-info">
                <h4>Modo Offline</h4>
                <p>Permite usar la app sin conexión a internet</p>
              </div>
              <div class="setting-control">
                <label class="switch">
                  <input 
                    type="checkbox" 
                    v-model="offlineModeEnabled"
                    @change="toggleOfflineMode"
                  >
                  <span class="slider"></span>
                </label>
              </div>
            </div>

            <div class="setting-item">
              <div class="setting-info">
                <h4>Actualizaciones Automáticas</h4>
                <p>Descarga actualizaciones automáticamente</p>
              </div>
              <div class="setting-control">
                <label class="switch">
                  <input 
                    type="checkbox" 
                    v-model="autoUpdateEnabled"
                    @change="toggleAutoUpdate"
                  >
                  <span class="slider"></span>
                </label>
              </div>
            </div>
          </div>

          <div class="pwa-info">
            <h4>Información de la App</h4>
            <div class="info-grid">
              <div class="info-item">
                <span class="info-label">Versión:</span>
                <span class="info-value">{{ appVersion }}</span>
              </div>
              <div class="info-item">
                <span class="info-label">Tamaño del caché:</span>
                <span class="info-value">{{ cacheSize }}</span>
              </div>
              <div class="info-item">
                <span class="info-label">Última actualización:</span>
                <span class="info-value">{{ lastUpdate }}</span>
              </div>
              <div class="info-item">
                <span class="info-label">Estado de conexión:</span>
                <span class="info-value" :class="{ online: isOnline, offline: !isOnline }">
                  {{ isOnline ? 'En línea' : 'Sin conexión' }}
                </span>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button @click="clearCache" class="btn-clear-cache">
            <i class="fas fa-trash"></i>
            Limpiar Caché
          </button>
          <button @click="checkForUpdates" class="btn-check-updates">
            <i class="fas fa-sync-alt"></i>
            Buscar Actualizaciones
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, onMounted, onUnmounted } from 'vue'

export default {
  name: 'PWAManager',
  setup() {
    const showInstallBanner = ref(false)
    const showUpdateNotification = ref(false)
    const showPWAModal = ref(false)
    const isOnline = ref(navigator.onLine)
    const pushNotificationsEnabled = ref(false)
    const backgroundSyncEnabled = ref(true)
    const offlineModeEnabled = ref(true)
    const autoUpdateEnabled = ref(true)
    const appVersion = ref('1.0.0')
    const cacheSize = ref('0 MB')
    const lastUpdate = ref('Nunca')
    
    let deferredPrompt = null
    let registration = null

    // Verificar si la app puede ser instalada
    const checkInstallability = () => {
      // Verificar si ya está instalada
      if (window.matchMedia('(display-mode: standalone)').matches || 
          window.navigator.standalone === true) {
        return false
      }
      
      // Verificar si el navegador soporta instalación
      return 'serviceWorker' in navigator && 'PushManager' in window
    }

    // Registrar Service Worker
    const registerServiceWorker = async () => {
      if ('serviceWorker' in navigator) {
        try {
          registration = await navigator.serviceWorker.register('/sw.js')
          console.log('Service Worker registrado:', registration)
          
          // Verificar actualizaciones
          registration.addEventListener('updatefound', () => {
            const newWorker = registration.installing
            newWorker.addEventListener('statechange', () => {
              if (newWorker.state === 'installed' && navigator.serviceWorker.controller) {
                showUpdateNotification.value = true
              }
            })
          })
          
          return registration
        } catch (error) {
          console.error('Error registrando Service Worker:', error)
        }
      }
    }

    // Instalar la app
    const installApp = async () => {
      if (deferredPrompt) {
        deferredPrompt.prompt()
        const { outcome } = await deferredPrompt.userChoice
        
        if (outcome === 'accepted') {
          console.log('App instalada por el usuario')
        }
        
        deferredPrompt = null
        showInstallBanner.value = false
      }
    }

    // Actualizar la app
    const updateApp = () => {
      if (registration && registration.waiting) {
        registration.waiting.postMessage({ type: 'SKIP_WAITING' })
        window.location.reload()
      }
    }

    // Obtener permisos de notificaciones
    const requestNotificationPermission = async () => {
      if ('Notification' in window) {
        const permission = await Notification.requestPermission()
        return permission === 'granted'
      }
      return false
    }

    // Suscribirse a notificaciones push
    const subscribeToPush = async () => {
      if (!registration) return false
      
      try {
        const subscription = await registration.pushManager.subscribe({
          userVisibleOnly: true,
          applicationServerKey: 'BEl62iUYgUivxIkv69yViEuiBIa40HI8p8K4VgVvA5x5v5nQz70vcoQ8jySXXo6Y8Xx1LrszrbjyrfBN5rVQjg'
        })
        
        // Enviar suscripción al servidor
        await fetch('/api/push-subscription', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'Authorization': `Bearer ${localStorage.getItem('token')}`
          },
          body: JSON.stringify(subscription)
        })
        
        return true
      } catch (error) {
        console.error('Error suscribiéndose a push:', error)
        return false
      }
    }

    // Toggle notificaciones push
    const togglePushNotifications = async () => {
      if (pushNotificationsEnabled.value) {
        const hasPermission = await requestNotificationPermission()
        if (hasPermission) {
          await subscribeToPush()
        } else {
          pushNotificationsEnabled.value = false
        }
      }
    }

    // Toggle sincronización en segundo plano
    const toggleBackgroundSync = () => {
      if (backgroundSyncEnabled.value && 'serviceWorker' in navigator) {
        navigator.serviceWorker.ready.then(registration => {
          return registration.sync.register('background-sync')
        })
      }
    }

    // Toggle modo offline
    const toggleOfflineMode = () => {
      // El modo offline se maneja automáticamente por el Service Worker
      console.log('Modo offline:', offlineModeEnabled.value ? 'habilitado' : 'deshabilitado')
    }

    // Toggle actualizaciones automáticas
    const toggleAutoUpdate = () => {
      // Las actualizaciones automáticas se manejan por el Service Worker
      console.log('Actualizaciones automáticas:', autoUpdateEnabled.value ? 'habilitadas' : 'deshabilitadas')
    }

    // Limpiar caché
    const clearCache = async () => {
      if ('caches' in window) {
        const cacheNames = await caches.keys()
        await Promise.all(
          cacheNames.map(cacheName => caches.delete(cacheName))
        )
        
        // Recargar la página
        window.location.reload()
      }
    }

    // Buscar actualizaciones
    const checkForUpdates = async () => {
      if (registration) {
        await registration.update()
      }
    }

    // Obtener información del caché
    const getCacheInfo = async () => {
      if ('caches' in window) {
        const cacheNames = await caches.keys()
        let totalSize = 0
        
        for (const cacheName of cacheNames) {
          const cache = await caches.open(cacheName)
          const keys = await cache.keys()
          totalSize += keys.length * 1024 // Estimación aproximada
        }
        
        cacheSize.value = `${(totalSize / 1024 / 1024).toFixed(2)} MB`
      }
    }

    // Event listeners
    const handleOnline = () => {
      isOnline.value = true
    }

    const handleOffline = () => {
      isOnline.value = false
    }

    const handleBeforeInstallPrompt = (e) => {
      e.preventDefault()
      deferredPrompt = e
      if (checkInstallability()) {
        showInstallBanner.value = true
      }
    }

    const handleAppInstalled = () => {
      console.log('App instalada')
      showInstallBanner.value = false
      deferredPrompt = null
    }

    // Métodos de UI
    const dismissInstallBanner = () => {
      showInstallBanner.value = false
      localStorage.setItem('installBannerDismissed', 'true')
    }

    const dismissUpdateNotification = () => {
      showUpdateNotification.value = false
    }

    const closePWAModal = () => {
      showPWAModal.value = false
    }

    // Inicialización
    onMounted(async () => {
      // Registrar Service Worker
      await registerServiceWorker()
      
      // Verificar si el banner de instalación fue descartado
      const bannerDismissed = localStorage.getItem('installBannerDismissed')
      if (!bannerDismissed && checkInstallability()) {
        showInstallBanner.value = true
      }
      
      // Obtener información del caché
      await getCacheInfo()
      
      // Configurar event listeners
      window.addEventListener('online', handleOnline)
      window.addEventListener('offline', handleOffline)
      window.addEventListener('beforeinstallprompt', handleBeforeInstallPrompt)
      window.addEventListener('appinstalled', handleAppInstalled)
      
      // Verificar estado de notificaciones
      if ('Notification' in window) {
        pushNotificationsEnabled.value = Notification.permission === 'granted'
      }
    })

    onUnmounted(() => {
      window.removeEventListener('online', handleOnline)
      window.removeEventListener('offline', handleOffline)
      window.removeEventListener('beforeinstallprompt', handleBeforeInstallPrompt)
      window.removeEventListener('appinstalled', handleAppInstalled)
    })

    return {
      showInstallBanner,
      showUpdateNotification,
      showPWAModal,
      isOnline,
      pushNotificationsEnabled,
      backgroundSyncEnabled,
      offlineModeEnabled,
      autoUpdateEnabled,
      appVersion,
      cacheSize,
      lastUpdate,
      installApp,
      updateApp,
      togglePushNotifications,
      toggleBackgroundSync,
      toggleOfflineMode,
      toggleAutoUpdate,
      clearCache,
      checkForUpdates,
      dismissInstallBanner,
      dismissUpdateNotification,
      closePWAModal
    }
  }
}
</script>

<style scoped>
.pwa-manager {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  z-index: 1000;
}

.install-banner {
  background: linear-gradient(135deg, #667eea, #764ba2);
  color: white;
  padding: 1rem;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.banner-content {
  display: flex;
  align-items: center;
  gap: 1rem;
  max-width: 1200px;
  margin: 0 auto;
}

.banner-icon {
  font-size: 1.5rem;
}

.banner-text {
  flex: 1;
}

.banner-text h4 {
  margin: 0 0 0.25rem 0;
  font-size: 1.1rem;
  font-weight: 600;
}

.banner-text p {
  margin: 0;
  font-size: 0.9rem;
  opacity: 0.9;
}

.banner-actions {
  display: flex;
  gap: 0.5rem;
  align-items: center;
}

.btn-install {
  background: rgba(255, 255, 255, 0.2);
  border: 1px solid rgba(255, 255, 255, 0.3);
  color: white;
  padding: 0.5rem 1rem;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
}

.btn-install:hover {
  background: rgba(255, 255, 255, 0.3);
}

.btn-dismiss {
  background: none;
  border: none;
  color: white;
  padding: 0.5rem;
  cursor: pointer;
  border-radius: 4px;
  transition: background 0.3s ease;
}

.btn-dismiss:hover {
  background: rgba(255, 255, 255, 0.2);
}

.update-notification {
  background: #f59e0b;
  color: white;
  padding: 1rem;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.notification-content {
  display: flex;
  align-items: center;
  gap: 1rem;
  max-width: 1200px;
  margin: 0 auto;
}

.notification-icon {
  font-size: 1.5rem;
}

.notification-text {
  flex: 1;
}

.notification-text h4 {
  margin: 0 0 0.25rem 0;
  font-size: 1.1rem;
  font-weight: 600;
}

.notification-text p {
  margin: 0;
  font-size: 0.9rem;
  opacity: 0.9;
}

.notification-actions {
  display: flex;
  gap: 0.5rem;
  align-items: center;
}

.btn-update {
  background: rgba(255, 255, 255, 0.2);
  border: 1px solid rgba(255, 255, 255, 0.3);
  color: white;
  padding: 0.5rem 1rem;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
}

.btn-update:hover {
  background: rgba(255, 255, 255, 0.3);
}

.offline-indicator {
  background: #ef4444;
  color: white;
  padding: 0.5rem 1rem;
  text-align: center;
  font-size: 0.9rem;
  font-weight: 500;
}

.offline-content {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
}

.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 2000;
}

.modal-content {
  background: white;
  border-radius: 16px;
  max-width: 500px;
  width: 90%;
  max-height: 80vh;
  overflow-y: auto;
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1.5rem;
  border-bottom: 1px solid #e2e8f0;
}

.modal-header h3 {
  margin: 0;
  color: #1f2937;
}

.btn-close {
  background: none;
  border: none;
  color: #6b7280;
  cursor: pointer;
  padding: 0.25rem;
  border-radius: 4px;
  transition: all 0.3s ease;
}

.btn-close:hover {
  background: #f3f4f6;
  color: #374151;
}

.modal-body {
  padding: 1.5rem;
}

.pwa-settings {
  margin-bottom: 2rem;
}

.setting-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem 0;
  border-bottom: 1px solid #f3f4f6;
}

.setting-item:last-child {
  border-bottom: none;
}

.setting-info h4 {
  margin: 0 0 0.25rem 0;
  font-size: 1rem;
  font-weight: 600;
  color: #1f2937;
}

.setting-info p {
  margin: 0;
  font-size: 0.875rem;
  color: #6b7280;
}

.switch {
  position: relative;
  display: inline-block;
  width: 50px;
  height: 24px;
}

.switch input {
  opacity: 0;
  width: 0;
  height: 0;
}

.slider {
  position: absolute;
  cursor: pointer;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: #ccc;
  transition: 0.4s;
  border-radius: 24px;
}

.slider:before {
  position: absolute;
  content: "";
  height: 18px;
  width: 18px;
  left: 3px;
  bottom: 3px;
  background-color: white;
  transition: 0.4s;
  border-radius: 50%;
}

input:checked + .slider {
  background-color: #667eea;
}

input:checked + .slider:before {
  transform: translateX(26px);
}

.pwa-info h4 {
  margin: 0 0 1rem 0;
  font-size: 1.125rem;
  font-weight: 600;
  color: #1f2937;
}

.info-grid {
  display: grid;
  gap: 0.75rem;
}

.info-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.5rem 0;
}

.info-label {
  font-weight: 500;
  color: #374151;
}

.info-value {
  color: #6b7280;
}

.info-value.online {
  color: #059669;
}

.info-value.offline {
  color: #dc2626;
}

.modal-footer {
  padding: 1.5rem;
  border-top: 1px solid #e2e8f0;
  display: flex;
  gap: 0.75rem;
}

.btn-clear-cache {
  flex: 1;
  background: #ef4444;
  border: none;
  color: white;
  padding: 0.75rem;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
}

.btn-clear-cache:hover {
  background: #dc2626;
}

.btn-check-updates {
  flex: 1;
  background: #3b82f6;
  border: none;
  color: white;
  padding: 0.75rem;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
}

.btn-check-updates:hover {
  background: #2563eb;
}

@media (max-width: 768px) {
  .banner-content,
  .notification-content {
    flex-direction: column;
    text-align: center;
    gap: 0.75rem;
  }
  
  .banner-actions,
  .notification-actions {
    width: 100%;
    justify-content: center;
  }
  
  .modal-content {
    margin: 1rem;
    width: calc(100% - 2rem);
  }
}
</style>
