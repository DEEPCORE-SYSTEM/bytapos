<template>
  <div class="virtual-keyboard" v-if="visible">
    <div class="keyboard-overlay" @click="closeKeyboard"></div>
    <div class="keyboard-container" :class="{ 'keyboard-fullscreen': fullscreen }">
      <!-- Header del teclado -->
      <div class="keyboard-header">
        <div class="keyboard-title">
          <i class="fas fa-keyboard"></i>
          Teclado Virtual
        </div>
        <div class="keyboard-controls">
          <button @click="toggleFullscreen" class="btn-control">
            <i :class="fullscreen ? 'fas fa-compress' : 'fas fa-expand'"></i>
          </button>
          <button @click="closeKeyboard" class="btn-control">
            <i class="fas fa-times"></i>
          </button>
        </div>
      </div>

      <!-- Contenido del teclado -->
      <div class="keyboard-content">
        <!-- Input display -->
        <div class="input-display">
          <input 
            ref="inputField"
            type="text" 
            v-model="inputValue" 
            :placeholder="placeholder"
            @focus="handleInputFocus"
            @blur="handleInputBlur"
            class="keyboard-input"
          >
          <div class="input-actions">
            <button @click="clearInput" class="btn-clear">
              <i class="fas fa-eraser"></i>
            </button>
            <button @click="pasteFromClipboard" class="btn-paste">
              <i class="fas fa-paste"></i>
            </button>
          </div>
        </div>

        <!-- Teclas del teclado -->
        <div class="keyboard-keys">
          <!-- Fila de números -->
          <div class="keyboard-row">
            <button 
              v-for="num in numbers" 
              :key="num"
              @click="addCharacter(num)"
              class="key key-number"
            >
              {{ num }}
            </button>
            <button @click="deleteCharacter" class="key key-delete">
              <i class="fas fa-backspace"></i>
            </button>
          </div>

          <!-- Primera fila de letras -->
          <div class="keyboard-row">
            <button 
              v-for="letter in firstRow" 
              :key="letter"
              @click="addCharacter(letter)"
              class="key key-letter"
            >
              {{ letter }}
            </button>
          </div>

          <!-- Segunda fila de letras -->
          <div class="keyboard-row">
            <button 
              v-for="letter in secondRow" 
              :key="letter"
              @click="addCharacter(letter)"
              class="key key-letter"
            >
              {{ letter }}
            </button>
          </div>

          <!-- Tercera fila de letras -->
          <div class="keyboard-row">
            <button 
              v-for="letter in thirdRow" 
              :key="letter"
              @click="addCharacter(letter)"
              class="key key-letter"
            >
              {{ letter }}
            </button>
          </div>

          <!-- Fila de funciones -->
          <div class="keyboard-row keyboard-row-functions">
            <button @click="toggleShift" class="key key-function" :class="{ active: isShift }">
              <i class="fas fa-arrow-up"></i>
            </button>
            <button @click="addCharacter(' ')" class="key key-space">
              <i class="fas fa-minus"></i>
            </button>
            <button @click="addCharacter('.')" class="key key-function">
              .
            </button>
            <button @click="addCharacter(',')" class="key key-function">
              ,
            </button>
            <button @click="confirmInput" class="key key-enter">
              <i class="fas fa-check"></i>
            </button>
          </div>
        </div>

        <!-- Teclas especiales -->
        <div class="keyboard-special" v-if="showSpecialKeys">
          <div class="special-row">
            <button @click="addCharacter('@')" class="key key-special">@</button>
            <button @click="addCharacter('#')" class="key key-special">#</button>
            <button @click="addCharacter('$')" class="key key-special">$</button>
            <button @click="addCharacter('%')" class="key key-special">%</button>
            <button @click="addCharacter('&')" class="key key-special">&</button>
            <button @click="addCharacter('*')" class="key key-special">*</button>
            <button @click="addCharacter('+')" class="key key-special">+</button>
            <button @click="addCharacter('-')" class="key key-special">-</button>
            <button @click="addCharacter('=')" class="key key-special">=</button>
            <button @click="addCharacter('(')" class="key key-special">(</button>
            <button @click="addCharacter(')')" class="key key-special">)</button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, computed, watch, nextTick } from 'vue'

export default {
  name: 'VirtualKeyboard',
  props: {
    visible: {
      type: Boolean,
      default: false
    },
    value: {
      type: String,
      default: ''
    },
    placeholder: {
      type: String,
      default: 'Escribir...'
    },
    type: {
      type: String,
      default: 'text', // text, number, email, etc.
      validator: (value) => ['text', 'number', 'email', 'password'].includes(value)
    },
    maxLength: {
      type: Number,
      default: null
    }
  },
  emits: ['update:value', 'confirm', 'close'],
  setup(props, { emit }) {
    const inputValue = ref(props.value)
    const isShift = ref(false)
    const fullscreen = ref(false)
    const showSpecialKeys = ref(false)
    const inputField = ref(null)

    // Configuración del teclado
    const numbers = ['1', '2', '3', '4', '5', '6', '7', '8', '9', '0']
    const firstRow = ['q', 'w', 'e', 'r', 't', 'y', 'u', 'i', 'o', 'p']
    const secondRow = ['a', 's', 'd', 'f', 'g', 'h', 'j', 'k', 'l']
    const thirdRow = ['z', 'x', 'c', 'v', 'b', 'n', 'm']

    // Computed para letras con shift
    const getLetters = (letters) => {
      return isShift.value ? letters.map(letter => letter.toUpperCase()) : letters
    }

    // Agregar carácter
    const addCharacter = (char) => {
      if (props.maxLength && inputValue.value.length >= props.maxLength) {
        return
      }

      let character = char
      
      // Aplicar shift si está activo
      if (isShift.value && /[a-z]/.test(char)) {
        character = char.toUpperCase()
        isShift.value = false // Auto-disable shift después de usar
      }

      inputValue.value += character
      emit('update:value', inputValue.value)
    }

    // Eliminar carácter
    const deleteCharacter = () => {
      if (inputValue.value.length > 0) {
        inputValue.value = inputValue.value.slice(0, -1)
        emit('update:value', inputValue.value)
      }
    }

    // Limpiar input
    const clearInput = () => {
      inputValue.value = ''
      emit('update:value', inputValue.value)
    }

    // Toggle shift
    const toggleShift = () => {
      isShift.value = !isShift.value
    }

    // Confirmar input
    const confirmInput = () => {
      emit('confirm', inputValue.value)
      closeKeyboard()
    }

    // Cerrar teclado
    const closeKeyboard = () => {
      emit('close')
    }

    // Toggle pantalla completa
    const toggleFullscreen = () => {
      fullscreen.value = !fullscreen.value
    }

    // Pegar desde portapapeles
    const pasteFromClipboard = async () => {
      try {
        const text = await navigator.clipboard.readText()
        if (props.maxLength) {
          const remainingLength = props.maxLength - inputValue.value.length
          inputValue.value += text.slice(0, remainingLength)
        } else {
          inputValue.value += text
        }
        emit('update:value', inputValue.value)
      } catch (error) {
        console.error('Error reading clipboard:', error)
      }
    }

    // Manejar focus del input
    const handleInputFocus = () => {
      // Enfocar el input cuando se abre el teclado
    }

    const handleInputBlur = () => {
      // No hacer nada, mantener el teclado abierto
    }

    // Watch para sincronizar con props
    watch(() => props.value, (newValue) => {
      inputValue.value = newValue
    })

    watch(() => props.visible, (newVisible) => {
      if (newVisible) {
        nextTick(() => {
          if (inputField.value) {
            inputField.value.focus()
          }
        })
      }
    })

    // Configurar teclado según tipo
    const configureKeyboard = () => {
      switch (props.type) {
        case 'number':
          showSpecialKeys.value = false
          break
        case 'email':
          showSpecialKeys.value = true
          break
        default:
          showSpecialKeys.value = false
      }
    }

    // Configurar al montar
    configureKeyboard()

    return {
      inputValue,
      isShift,
      fullscreen,
      showSpecialKeys,
      inputField,
      numbers,
      firstRow: computed(() => getLetters(firstRow)),
      secondRow: computed(() => getLetters(secondRow)),
      thirdRow: computed(() => getLetters(thirdRow)),
      addCharacter,
      deleteCharacter,
      clearInput,
      toggleShift,
      confirmInput,
      closeKeyboard,
      toggleFullscreen,
      pasteFromClipboard,
      handleInputFocus,
      handleInputBlur
    }
  }
}
</script>

<style scoped>
.virtual-keyboard {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  z-index: 1000;
  display: flex;
  align-items: flex-end;
}

.keyboard-overlay {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.5);
}

.keyboard-container {
  position: relative;
  width: 100%;
  max-width: 800px;
  margin: 0 auto;
  background: white;
  border-radius: 16px 16px 0 0;
  box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.15);
  animation: slideUp 0.3s ease-out;
}

.keyboard-fullscreen {
  max-width: 100%;
  height: 100%;
  border-radius: 0;
  display: flex;
  flex-direction: column;
}

@keyframes slideUp {
  from {
    transform: translateY(100%);
  }
  to {
    transform: translateY(0);
  }
}

.keyboard-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem;
  background: #f8f9fa;
  border-bottom: 1px solid #e9ecef;
  border-radius: 16px 16px 0 0;
}

.keyboard-title {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  font-weight: 600;
  color: #495057;
}

.keyboard-controls {
  display: flex;
  gap: 0.5rem;
}

.btn-control {
  background: none;
  border: none;
  color: #6c757d;
  padding: 0.5rem;
  border-radius: 6px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-control:hover {
  background: #e9ecef;
  color: #495057;
}

.keyboard-content {
  padding: 1rem;
}

.input-display {
  display: flex;
  gap: 0.5rem;
  margin-bottom: 1rem;
}

.keyboard-input {
  flex: 1;
  padding: 0.75rem;
  border: 2px solid #e9ecef;
  border-radius: 8px;
  font-size: 1rem;
  outline: none;
  transition: border-color 0.2s ease;
}

.keyboard-input:focus {
  border-color: #007bff;
}

.input-actions {
  display: flex;
  gap: 0.5rem;
}

.btn-clear,
.btn-paste {
  background: #f8f9fa;
  border: 1px solid #e9ecef;
  color: #6c757d;
  padding: 0.75rem;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.2s ease;
}

.btn-clear:hover,
.btn-paste:hover {
  background: #e9ecef;
  color: #495057;
}

.keyboard-keys {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.keyboard-row {
  display: flex;
  gap: 0.25rem;
  justify-content: center;
}

.keyboard-row-functions {
  justify-content: space-between;
}

.key {
  background: #f8f9fa;
  border: 1px solid #e9ecef;
  color: #495057;
  padding: 0.75rem;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.2s ease;
  font-size: 1rem;
  font-weight: 500;
  min-width: 44px;
  min-height: 44px;
  display: flex;
  align-items: center;
  justify-content: center;
  user-select: none;
  -webkit-user-select: none;
  -moz-user-select: none;
  -ms-user-select: none;
}

.key:hover {
  background: #e9ecef;
  transform: translateY(-1px);
}

.key:active {
  transform: translateY(0);
  background: #dee2e6;
}

.key-number {
  background: #e3f2fd;
  border-color: #bbdefb;
  color: #1976d2;
}

.key-number:hover {
  background: #bbdefb;
}

.key-letter {
  flex: 1;
  max-width: 60px;
}

.key-space {
  flex: 2;
  max-width: 120px;
}

.key-delete {
  background: #ffebee;
  border-color: #ffcdd2;
  color: #d32f2f;
}

.key-delete:hover {
  background: #ffcdd2;
}

.key-enter {
  background: #e8f5e8;
  border-color: #c8e6c9;
  color: #388e3c;
}

.key-enter:hover {
  background: #c8e6c9;
}

.key-function {
  background: #fff3e0;
  border-color: #ffcc02;
  color: #f57c00;
}

.key-function:hover {
  background: #ffcc02;
}

.key-function.active {
  background: #ff9800;
  color: white;
}

.key-special {
  background: #f3e5f5;
  border-color: #e1bee7;
  color: #7b1fa2;
  font-size: 0.875rem;
  padding: 0.5rem;
  min-width: 36px;
  min-height: 36px;
}

.key-special:hover {
  background: #e1bee7;
}

.keyboard-special {
  margin-top: 1rem;
  padding-top: 1rem;
  border-top: 1px solid #e9ecef;
}

.special-row {
  display: flex;
  gap: 0.25rem;
  justify-content: center;
  flex-wrap: wrap;
}

/* Responsive */
@media (max-width: 768px) {
  .keyboard-container {
    max-width: 100%;
  }
  
  .key {
    min-width: 40px;
    min-height: 40px;
    padding: 0.5rem;
    font-size: 0.875rem;
  }
  
  .key-letter {
    max-width: 50px;
  }
  
  .keyboard-header {
    padding: 0.75rem;
  }
  
  .keyboard-content {
    padding: 0.75rem;
  }
}

@media (max-width: 480px) {
  .key {
    min-width: 36px;
    min-height: 36px;
    padding: 0.375rem;
    font-size: 0.75rem;
  }
  
  .key-letter {
    max-width: 45px;
  }
  
  .keyboard-row {
    gap: 0.125rem;
  }
  
  .special-row {
    gap: 0.125rem;
  }
}

/* Modo pantalla completa */
.keyboard-fullscreen .keyboard-content {
  flex: 1;
  display: flex;
  flex-direction: column;
  justify-content: center;
}

.keyboard-fullscreen .keyboard-keys {
  flex: 1;
  justify-content: center;
}

.keyboard-fullscreen .key {
  min-width: 60px;
  min-height: 60px;
  font-size: 1.25rem;
}

.keyboard-fullscreen .key-letter {
  max-width: 80px;
}

.keyboard-fullscreen .key-space {
  max-width: 200px;
}
</style>
