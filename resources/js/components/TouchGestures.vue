<template>
  <div 
    class="touch-gestures"
    @touchstart="handleTouchStart"
    @touchmove="handleTouchMove"
    @touchend="handleTouchEnd"
    @touchcancel="handleTouchCancel"
  >
    <slot></slot>
  </div>
</template>

<script>
import { ref, onMounted, onUnmounted } from 'vue'

export default {
  name: 'TouchGestures',
  props: {
    enableSwipe: {
      type: Boolean,
      default: true
    },
    enablePinch: {
      type: Boolean,
      default: true
    },
    enableRotate: {
      type: Boolean,
      default: true
    },
    swipeThreshold: {
      type: Number,
      default: 50
    },
    pinchThreshold: {
      type: Number,
      default: 0.1
    },
    rotateThreshold: {
      type: Number,
      default: 15
    }
  },
  emits: [
    'swipe-left',
    'swipe-right',
    'swipe-up',
    'swipe-down',
    'pinch-start',
    'pinch-move',
    'pinch-end',
    'rotate-start',
    'rotate-move',
    'rotate-end',
    'tap',
    'double-tap',
    'long-press',
    'gesture-start',
    'gesture-end'
  ],
  setup(props, { emit }) {
    // Estado de gestos
    const touchState = ref({
      startX: 0,
      startY: 0,
      currentX: 0,
      currentY: 0,
      startTime: 0,
      touches: [],
      isGesture: false,
      gestureType: null,
      startDistance: 0,
      startAngle: 0,
      lastTapTime: 0,
      longPressTimer: null
    })

    // Manejar inicio de toque
    const handleTouchStart = (event) => {
      const touches = Array.from(event.touches)
      touchState.value.touches = touches
      touchState.value.startTime = Date.now()
      touchState.value.isGesture = false
      touchState.value.gestureType = null

      if (touches.length === 1) {
        // Toque simple
        const touch = touches[0]
        touchState.value.startX = touch.clientX
        touchState.value.startY = touch.clientY
        touchState.value.currentX = touch.clientX
        touchState.value.currentY = touch.clientY

        // Configurar long press
        touchState.value.longPressTimer = setTimeout(() => {
          emit('long-press', {
            x: touch.clientX,
            y: touch.clientY,
            duration: Date.now() - touchState.value.startTime
          })
        }, 500)

      } else if (touches.length === 2) {
        // Toque doble (pinch/rotate)
        const touch1 = touches[0]
        const touch2 = touches[1]
        
        touchState.value.startDistance = getDistance(touch1, touch2)
        touchState.value.startAngle = getAngle(touch1, touch2)
        
        touchState.value.isGesture = true
        touchState.value.gestureType = 'pinch'
        
        emit('gesture-start', {
          type: 'pinch',
          touches: touches.length
        })
      }

      emit('gesture-start', {
        type: touches.length === 1 ? 'single' : 'multi',
        touches: touches.length
      })
    }

    // Manejar movimiento de toque
    const handleTouchMove = (event) => {
      event.preventDefault()
      
      const touches = Array.from(event.touches)
      touchState.value.touches = touches

      if (touches.length === 1) {
        // Movimiento de toque simple
        const touch = touches[0]
        touchState.value.currentX = touch.clientX
        touchState.value.currentY = touch.clientY

        const deltaX = touch.clientX - touchState.value.startX
        const deltaY = touch.clientY - touchState.value.startY
        const distance = Math.sqrt(deltaX * deltaX + deltaY * deltaY)

        if (distance > props.swipeThreshold && !touchState.value.isGesture) {
          touchState.value.isGesture = true
          touchState.value.gestureType = 'swipe'
          
          // Cancelar long press si hay movimiento
          if (touchState.value.longPressTimer) {
            clearTimeout(touchState.value.longPressTimer)
            touchState.value.longPressTimer = null
          }
        }

      } else if (touches.length === 2 && touchState.value.isGesture) {
        // Movimiento de toque doble
        const touch1 = touches[0]
        const touch2 = touches[1]
        
        const currentDistance = getDistance(touch1, touch2)
        const currentAngle = getAngle(touch1, touch2)
        
        const distanceChange = currentDistance - touchState.value.startDistance
        const angleChange = currentAngle - touchState.value.startAngle

        // Determinar tipo de gesto
        if (Math.abs(distanceChange) > props.pinchThreshold * touchState.value.startDistance) {
          if (touchState.value.gestureType !== 'pinch') {
            touchState.value.gestureType = 'pinch'
            emit('pinch-start', {
              distance: touchState.value.startDistance,
              center: getCenter(touch1, touch2)
            })
          }
          
          emit('pinch-move', {
            distance: currentDistance,
            scale: currentDistance / touchState.value.startDistance,
            center: getCenter(touch1, touch2)
          })
        }

        if (Math.abs(angleChange) > props.rotateThreshold) {
          if (touchState.value.gestureType !== 'rotate') {
            touchState.value.gestureType = 'rotate'
            emit('rotate-start', {
              angle: touchState.value.startAngle,
              center: getCenter(touch1, touch2)
            })
          }
          
          emit('rotate-move', {
            angle: currentAngle,
            rotation: angleChange,
            center: getCenter(touch1, touch2)
          })
        }
      }
    }

    // Manejar fin de toque
    const handleTouchEnd = (event) => {
      const touches = Array.from(event.touches)
      const duration = Date.now() - touchState.value.startTime

      // Limpiar timer de long press
      if (touchState.value.longPressTimer) {
        clearTimeout(touchState.value.longPressTimer)
        touchState.value.longPressTimer = null
      }

      if (touches.length === 0) {
        // Todos los toques terminaron
        if (touchState.value.isGesture) {
          // Gestos complejos
          if (touchState.value.gestureType === 'pinch') {
            emit('pinch-end', {
              duration: duration,
              finalScale: touchState.value.touches.length >= 2 ? 
                getDistance(touchState.value.touches[0], touchState.value.touches[1]) / touchState.value.startDistance : 1
            })
          } else if (touchState.value.gestureType === 'rotate') {
            emit('rotate-end', {
              duration: duration,
              finalRotation: touchState.value.touches.length >= 2 ? 
                getAngle(touchState.value.touches[0], touchState.value.touches[1]) - touchState.value.startAngle : 0
            })
          } else if (touchState.value.gestureType === 'swipe') {
            // Detectar dirección del swipe
            const deltaX = touchState.value.currentX - touchState.value.startX
            const deltaY = touchState.value.currentY - touchState.value.startY
            const absDeltaX = Math.abs(deltaX)
            const absDeltaY = Math.abs(deltaY)

            if (absDeltaX > absDeltaY) {
              // Swipe horizontal
              if (deltaX > 0) {
                emit('swipe-right', {
                  distance: absDeltaX,
                  duration: duration,
                  velocity: absDeltaX / duration
                })
              } else {
                emit('swipe-left', {
                  distance: absDeltaX,
                  duration: duration,
                  velocity: absDeltaX / duration
                })
              }
            } else {
              // Swipe vertical
              if (deltaY > 0) {
                emit('swipe-down', {
                  distance: absDeltaY,
                  duration: duration,
                  velocity: absDeltaY / duration
                })
              } else {
                emit('swipe-up', {
                  distance: absDeltaY,
                  duration: duration,
                  velocity: absDeltaY / duration
                })
              }
            }
          }
        } else {
          // Tap simple
          const deltaX = touchState.value.currentX - touchState.value.startX
          const deltaY = touchState.value.currentY - touchState.value.startY
          const distance = Math.sqrt(deltaX * deltaX + deltaY * deltaY)

          if (distance < 10 && duration < 300) {
            // Verificar double tap
            const timeSinceLastTap = Date.now() - touchState.value.lastTapTime
            if (timeSinceLastTap < 300) {
              emit('double-tap', {
                x: touchState.value.currentX,
                y: touchState.value.currentY
              })
            } else {
              emit('tap', {
                x: touchState.value.currentX,
                y: touchState.value.currentY
              })
            }
            touchState.value.lastTapTime = Date.now()
          }
        }

        emit('gesture-end', {
          type: touchState.value.gestureType || 'tap',
          duration: duration
        })

        // Resetear estado
        touchState.value.isGesture = false
        touchState.value.gestureType = null
      }
    }

    // Manejar cancelación de toque
    const handleTouchCancel = (event) => {
      if (touchState.value.longPressTimer) {
        clearTimeout(touchState.value.longPressTimer)
        touchState.value.longPressTimer = null
      }

      touchState.value.isGesture = false
      touchState.value.gestureType = null

      emit('gesture-end', {
        type: 'cancel',
        duration: Date.now() - touchState.value.startTime
      })
    }

    // Funciones auxiliares
    const getDistance = (touch1, touch2) => {
      const dx = touch1.clientX - touch2.clientX
      const dy = touch1.clientY - touch2.clientY
      return Math.sqrt(dx * dx + dy * dy)
    }

    const getAngle = (touch1, touch2) => {
      const dx = touch2.clientX - touch1.clientX
      const dy = touch2.clientY - touch1.clientY
      return Math.atan2(dy, dx) * 180 / Math.PI
    }

    const getCenter = (touch1, touch2) => {
      return {
        x: (touch1.clientX + touch2.clientX) / 2,
        y: (touch1.clientY + touch2.clientY) / 2
      }
    }

    // Limpiar al desmontar
    onUnmounted(() => {
      if (touchState.value.longPressTimer) {
        clearTimeout(touchState.value.longPressTimer)
      }
    })

    return {
      touchState,
      handleTouchStart,
      handleTouchMove,
      handleTouchEnd,
      handleTouchCancel
    }
  }
}
</script>

<style scoped>
.touch-gestures {
  touch-action: none;
  user-select: none;
  -webkit-user-select: none;
  -moz-user-select: none;
  -ms-user-select: none;
}
</style>
