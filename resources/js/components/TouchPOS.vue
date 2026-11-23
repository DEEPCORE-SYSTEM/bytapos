<template>
  <div class="touch-pos">
    <!-- Header del POS -->
    <div class="pos-header">
      <div class="pos-info">
        <h2><i class="fas fa-cash-register"></i> POS Táctil</h2>
        <div class="location-info">
          <i class="fas fa-map-marker-alt"></i>
          {{ currentLocation.name }}
        </div>
      </div>
      <div class="pos-controls">
        <button @click="toggleScanner" class="btn-control">
          <i class="fas fa-qrcode"></i>
        </button>
        <button @click="toggleKeyboard" class="btn-control">
          <i class="fas fa-keyboard"></i>
        </button>
        <button @click="toggleFullscreen" class="btn-control">
          <i class="fas fa-expand"></i>
        </button>
      </div>
    </div>

    <div class="pos-content">
      <!-- Panel de Productos con Gestos -->
      <TouchGestures
        @swipe-left="nextCategory"
        @swipe-right="previousCategory"
        @pinch-start="handlePinchStart"
        @pinch-move="handlePinchMove"
        @pinch-end="handlePinchEnd"
        class="products-panel"
      >
        <!-- Categorías con navegación táctil -->
        <div class="categories-container" ref="categoriesContainer">
          <div 
            v-for="category in categories" 
            :key="category.id"
            class="category-item"
            :class="{ active: selectedCategory === category.id }"
            @click="selectCategory(category.id)"
          >
            <i :class="category.icon"></i>
            <span>{{ category.name }}</span>
          </div>
        </div>

        <!-- Grid de Productos con zoom -->
        <div 
          class="products-grid" 
          ref="productsGrid"
          :style="{ transform: `scale(${zoomLevel})` }"
        >
          <div 
            v-for="product in filteredProducts" 
            :key="product.id"
            class="product-card"
            @click="addToCart(product)"
            @touchstart="handleProductTouchStart"
            @touchend="handleProductTouchEnd"
          >
            <div class="product-image">
              <img :src="product.image_url" :alt="product.name" v-if="product.image_url">
              <div class="no-image" v-else>
                <i class="fas fa-image"></i>
              </div>
              <div class="product-overlay" v-if="product.stock <= 10">
                <i class="fas fa-exclamation-triangle"></i>
                <span>Stock Bajo</span>
              </div>
            </div>
            <div class="product-info">
              <h4 class="product-name">{{ product.name }}</h4>
              <div class="product-price">{{ formatCurrency(product.selling_price) }}</div>
              <div class="product-stock" v-if="product.stock !== null">
                Stock: {{ product.stock }}
              </div>
            </div>
            <div class="product-actions">
              <button @click.stop="showProductDetails(product)" class="btn-details">
                <i class="fas fa-info-circle"></i>
              </button>
              <button @click.stop="quickAdd(product)" class="btn-quick-add">
                <i class="fas fa-plus"></i>
              </button>
            </div>
          </div>
        </div>
      </TouchGestures>

      <!-- Panel del Carrito -->
      <div class="cart-panel">
        <div class="cart-header">
          <h3><i class="fas fa-shopping-cart"></i> Carrito</h3>
          <div class="cart-controls">
            <button @click="clearCart" class="btn-clear" v-if="cartItems.length > 0">
              <i class="fas fa-trash"></i>
            </button>
            <button @click="holdTransaction" class="btn-hold">
              <i class="fas fa-pause"></i>
            </button>
          </div>
        </div>

        <div class="cart-items" ref="cartItems">
          <div 
            v-for="item in cartItems" 
            :key="item.id"
            class="cart-item"
          >
            <div class="item-info">
              <h4>{{ item.name }}</h4>
              <div class="item-price">{{ formatCurrency(item.price) }}</div>
            </div>
            <div class="item-controls">
              <button @click="decreaseQuantity(item)" class="btn-qty">
                <i class="fas fa-minus"></i>
              </button>
              <span class="quantity">{{ item.quantity }}</span>
              <button @click="increaseQuantity(item)" class="btn-qty">
                <i class="fas fa-plus"></i>
              </button>
            </div>
            <div class="item-total">{{ formatCurrency(item.total) }}</div>
            <button @click="removeFromCart(item)" class="btn-remove">
              <i class="fas fa-times"></i>
            </button>
          </div>
        </div>

        <!-- Resumen del Carrito -->
        <div class="cart-summary">
          <div class="summary-row">
            <span>Subtotal:</span>
            <span>{{ formatCurrency(cartSubtotal) }}</span>
          </div>
          <div class="summary-row">
            <span>Impuestos:</span>
            <span>{{ formatCurrency(cartTax) }}</span>
          </div>
          <div class="summary-row total">
            <span>Total:</span>
            <span>{{ formatCurrency(cartTotal) }}</span>
          </div>
        </div>

        <!-- Acciones del Carrito -->
        <div class="cart-actions">
          <button @click="processPayment" class="btn-pay" :disabled="cartItems.length === 0">
            <i class="fas fa-credit-card"></i>
            Procesar Pago
          </button>
        </div>
      </div>
    </div>

    <!-- Componentes auxiliares -->
    <BarcodeScanner
      :visible="showScanner"
      @scan="handleBarcodeScan"
      @close="showScanner = false"
      @error="handleScannerError"
    />

    <VirtualKeyboard
      :visible="showKeyboard"
      v-model="keyboardValue"
      :placeholder="keyboardPlaceholder"
      @confirm="handleKeyboardConfirm"
      @close="showKeyboard = false"
    />

    <!-- Modal de Detalles del Producto -->
    <div v-if="selectedProduct" class="modal-overlay" @click="closeProductModal">
      <div class="modal-content" @click.stop>
        <div class="modal-header">
          <h3>{{ selectedProduct.name }}</h3>
          <button @click="closeProductModal" class="btn-close">
            <i class="fas fa-times"></i>
          </button>
        </div>
        <div class="modal-body">
          <div class="product-details">
            <div class="product-image-large">
              <img :src="selectedProduct.image_url" :alt="selectedProduct.name" v-if="selectedProduct.image_url">
              <div class="no-image-large" v-else>
                <i class="fas fa-image"></i>
              </div>
            </div>
            <div class="product-info-details">
              <p><strong>Precio:</strong> {{ formatCurrency(selectedProduct.selling_price) }}</p>
              <p><strong>Stock:</strong> {{ selectedProduct.stock || 'Sin límite' }}</p>
              <p><strong>SKU:</strong> {{ selectedProduct.sku || 'N/A' }}</p>
              <p v-if="selectedProduct.description"><strong>Descripción:</strong> {{ selectedProduct.description }}</p>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button @click="addToCart(selectedProduct)" class="btn-add-to-cart">
            <i class="fas fa-plus"></i>
            Agregar al Carrito
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import TouchGestures from './TouchGestures.vue'
import BarcodeScanner from './BarcodeScanner.vue'
import VirtualKeyboard from './VirtualKeyboard.vue'

export default {
  name: 'TouchPOS',
  components: {
    TouchGestures,
    BarcodeScanner,
    VirtualKeyboard
  },
  setup() {
    const showScanner = ref(false)
    const showKeyboard = ref(false)
    const keyboardValue = ref('')
    const keyboardPlaceholder = ref('Buscar producto...')
    const selectedProduct = ref(null)
    const zoomLevel = ref(1)
    const selectedCategory = ref(null)
    const currentLocation = ref({ name: 'Tienda Principal' })
    
    // Variables para gestos
    let initialPinchDistance = 0
    let initialZoom = 1
    
    // Datos de ejemplo
    const categories = ref([
      { id: 1, name: 'Bebidas', icon: 'fas fa-coffee' },
      { id: 2, name: 'Comida', icon: 'fas fa-utensils' },
      { id: 3, name: 'Snacks', icon: 'fas fa-cookie-bite' },
      { id: 4, name: 'Dulces', icon: 'fas fa-candy-cane' }
    ])
    
    const products = ref([
      {
        id: 1,
        name: 'Café Americano',
        price: 2.50,
        selling_price: 2.50,
        category_id: 1,
        stock: 50,
        sku: 'CAF001',
        image_url: null,
        description: 'Café americano caliente'
      },
      {
        id: 2,
        name: 'Sandwich de Pollo',
        price: 5.99,
        selling_price: 5.99,
        category_id: 2,
        stock: 5,
        sku: 'SAN001',
        image_url: null,
        description: 'Sandwich de pollo con vegetales'
      }
    ])
    
    const cartItems = ref([])
    
    const filteredProducts = computed(() => {
      if (!selectedCategory.value) return products.value
      return products.value.filter(p => p.category_id === selectedCategory.value)
    })
    
    const cartSubtotal = computed(() => {
      return cartItems.value.reduce((sum, item) => sum + item.total, 0)
    })
    
    const cartTax = computed(() => {
      return cartSubtotal.value * 0.16 // 16% de impuesto
    })
    
    const cartTotal = computed(() => {
      return cartSubtotal.value + cartTax.value
    })
    
    const formatCurrency = (amount) => {
      return new Intl.NumberFormat('es-ES', {
        style: 'currency',
        currency: 'EUR'
      }).format(amount)
    }
    
    // Gestos táctiles
    const handlePinchStart = (event) => {
      initialPinchDistance = event.distance
      initialZoom = zoomLevel.value
    }
    
    const handlePinchMove = (event) => {
      const scale = event.scale
      const newZoom = Math.max(0.5, Math.min(2, initialZoom * scale))
      zoomLevel.value = newZoom
    }
    
    const handlePinchEnd = (event) => {
      // Ajustar zoom a niveles discretos
      if (zoomLevel.value < 0.75) {
        zoomLevel.value = 0.5
      } else if (zoomLevel.value < 1.25) {
        zoomLevel.value = 1
      } else if (zoomLevel.value < 1.75) {
        zoomLevel.value = 1.5
      } else {
        zoomLevel.value = 2
      }
    }
    
    const nextCategory = () => {
      const currentIndex = categories.value.findIndex(c => c.id === selectedCategory.value)
      if (currentIndex < categories.value.length - 1) {
        selectedCategory.value = categories.value[currentIndex + 1].id
      }
    }
    
    const previousCategory = () => {
      const currentIndex = categories.value.findIndex(c => c.id === selectedCategory.value)
      if (currentIndex > 0) {
        selectedCategory.value = categories.value[currentIndex - 1].id
      }
    }
    
    // Funciones del POS
    const selectCategory = (categoryId) => {
      selectedCategory.value = categoryId
    }
    
    const addToCart = (product) => {
      const existingItem = cartItems.value.find(item => item.id === product.id)
      
      if (existingItem) {
        existingItem.quantity++
        existingItem.total = existingItem.quantity * existingItem.price
      } else {
        cartItems.value.push({
          id: product.id,
          name: product.name,
          price: product.selling_price,
          quantity: 1,
          total: product.selling_price
        })
      }
    }
    
    const quickAdd = (product) => {
      addToCart(product)
      // Efecto visual de confirmación
      showQuickAddFeedback(product)
    }
    
    const showQuickAddFeedback = (product) => {
      // Crear elemento de feedback visual
      const feedback = document.createElement('div')
      feedback.className = 'quick-add-feedback'
      feedback.textContent = `+1 ${product.name}`
      feedback.style.cssText = `
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        background: #28a745;
        color: white;
        padding: 1rem 2rem;
        border-radius: 8px;
        font-weight: 600;
        z-index: 1000;
        animation: quickAddAnimation 1s ease-out forwards;
      `
      
      document.body.appendChild(feedback)
      
      setTimeout(() => {
        document.body.removeChild(feedback)
      }, 1000)
    }
    
    const removeFromCart = (item) => {
      const index = cartItems.value.findIndex(cartItem => cartItem.id === item.id)
      if (index > -1) {
        cartItems.value.splice(index, 1)
      }
    }
    
    const increaseQuantity = (item) => {
      item.quantity++
      item.total = item.quantity * item.price
    }
    
    const decreaseQuantity = (item) => {
      if (item.quantity > 1) {
        item.quantity--
        item.total = item.quantity * item.price
      } else {
        removeFromCart(item)
      }
    }
    
    const clearCart = () => {
      cartItems.value = []
    }
    
    const holdTransaction = () => {
      // Implementar lógica para suspender transacción
      console.log('Suspender transacción')
    }
    
    const processPayment = () => {
      // Implementar lógica de pago
      console.log('Procesar pago')
    }
    
    const showProductDetails = (product) => {
      selectedProduct.value = product
    }
    
    const closeProductModal = () => {
      selectedProduct.value = null
    }
    
    // Funciones de controles
    const toggleScanner = () => {
      showScanner.value = !showScanner.value
    }
    
    const toggleKeyboard = () => {
      showKeyboard.value = !showKeyboard.value
      keyboardPlaceholder.value = 'Buscar producto...'
    }
    
    const toggleFullscreen = () => {
      if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen()
      } else {
        document.exitFullscreen()
      }
    }
    
    // Manejar escaneo de código de barras
    const handleBarcodeScan = (result) => {
      console.log('Código escaneado:', result)
      // Buscar producto por código de barras
      const product = products.value.find(p => p.sku === result.text)
      if (product) {
        addToCart(product)
        showQuickAddFeedback(product)
      }
    }
    
    const handleScannerError = (error) => {
      console.error('Error del escáner:', error)
    }
    
    // Manejar confirmación del teclado
    const handleKeyboardConfirm = (value) => {
      console.log('Búsqueda:', value)
      // Implementar búsqueda de productos
    }
    
    // Gestos de productos
    const handleProductTouchStart = (event) => {
      // Preparar para gestos en productos individuales
    }
    
    const handleProductTouchEnd = (event) => {
      // Manejar gestos de productos
    }
    
    // Inicialización
    onMounted(() => {
      // Seleccionar primera categoría por defecto
      if (categories.value.length > 0) {
        selectedCategory.value = categories.value[0].id
      }
      
      // Agregar estilos CSS para animaciones
      const style = document.createElement('style')
      style.textContent = `
        @keyframes quickAddAnimation {
          0% {
            opacity: 0;
            transform: translate(-50%, -50%) scale(0.5);
          }
          50% {
            opacity: 1;
            transform: translate(-50%, -50%) scale(1.1);
          }
          100% {
            opacity: 0;
            transform: translate(-50%, -50%) scale(1);
          }
        }
      `
      document.head.appendChild(style)
    })
    
    onUnmounted(() => {
      // Limpiar estilos
      const styles = document.querySelectorAll('style')
      styles.forEach(style => {
        if (style.textContent.includes('quickAddAnimation')) {
          document.head.removeChild(style)
        }
      })
    })
    
    return {
      showScanner,
      showKeyboard,
      keyboardValue,
      keyboardPlaceholder,
      selectedProduct,
      zoomLevel,
      selectedCategory,
      currentLocation,
      categories,
      products,
      cartItems,
      filteredProducts,
      cartSubtotal,
      cartTax,
      cartTotal,
      formatCurrency,
      handlePinchStart,
      handlePinchMove,
      handlePinchEnd,
      nextCategory,
      previousCategory,
      selectCategory,
      addToCart,
      quickAdd,
      removeFromCart,
      increaseQuantity,
      decreaseQuantity,
      clearCart,
      holdTransaction,
      processPayment,
      showProductDetails,
      closeProductModal,
      toggleScanner,
      toggleKeyboard,
      toggleFullscreen,
      handleBarcodeScan,
      handleScannerError,
      handleKeyboardConfirm,
      handleProductTouchStart,
      handleProductTouchEnd
    }
  }
}
</script>

<style scoped>
.touch-pos {
  display: flex;
  flex-direction: column;
  height: 100vh;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
  touch-action: manipulation;
}

.pos-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem 2rem;
  background: rgba(255, 255, 255, 0.1);
  backdrop-filter: blur(10px);
  border-bottom: 1px solid rgba(255, 255, 255, 0.2);
}

.pos-info h2 {
  margin: 0;
  font-size: 1.5rem;
  font-weight: 600;
}

.pos-info h2 i {
  margin-right: 0.5rem;
  color: #ffd700;
}

.location-info {
  font-size: 0.875rem;
  opacity: 0.8;
  margin-top: 0.25rem;
}

.pos-controls {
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
  transform: scale(1.1);
}

.pos-content {
  display: flex;
  flex: 1;
  overflow: hidden;
}

.products-panel {
  flex: 2;
  display: flex;
  flex-direction: column;
  background: rgba(255, 255, 255, 0.95);
  margin: 1rem;
  border-radius: 16px;
  overflow: hidden;
  position: relative;
}

.categories-container {
  display: flex;
  padding: 1rem;
  gap: 0.5rem;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
  overflow-x: auto;
  scroll-behavior: smooth;
}

.category-item {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.25rem;
  padding: 0.75rem 1rem;
  background: white;
  border-radius: 12px;
  cursor: pointer;
  transition: all 0.3s ease;
  min-width: 80px;
  border: 2px solid transparent;
  touch-action: manipulation;
}

.category-item:hover {
  background: #f1f5f9;
  transform: translateY(-2px);
}

.category-item:active {
  transform: scale(0.95);
}

.category-item.active {
  background: linear-gradient(135deg, #667eea, #764ba2);
  color: white;
  border-color: #4f46e5;
}

.category-item i {
  font-size: 1.25rem;
}

.category-item span {
  font-size: 0.75rem;
  font-weight: 500;
}

.products-grid {
  flex: 1;
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
  gap: 1rem;
  padding: 1rem;
  overflow-y: auto;
  transform-origin: center;
  transition: transform 0.3s ease;
}

.product-card {
  background: white;
  border-radius: 12px;
  padding: 1rem;
  cursor: pointer;
  transition: all 0.3s ease;
  border: 2px solid transparent;
  position: relative;
  overflow: hidden;
  touch-action: manipulation;
}

.product-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
  border-color: #667eea;
}

.product-card:active {
  transform: scale(0.98);
}

.product-image {
  width: 100%;
  height: 120px;
  border-radius: 8px;
  overflow: hidden;
  margin-bottom: 0.75rem;
  background: #f8fafc;
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
}

.product-image img {
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.no-image {
  color: #94a3b8;
  font-size: 2rem;
}

.product-overlay {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(239, 68, 68, 0.9);
  color: white;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  font-size: 0.75rem;
  font-weight: 600;
}

.product-overlay i {
  font-size: 1.5rem;
  margin-bottom: 0.25rem;
}

.product-info {
  text-align: center;
}

.product-name {
  font-size: 0.875rem;
  font-weight: 600;
  color: #1f2937;
  margin: 0 0 0.5rem 0;
  line-height: 1.2;
}

.product-price {
  font-size: 1rem;
  font-weight: 700;
  color: #059669;
  margin-bottom: 0.25rem;
}

.product-stock {
  font-size: 0.75rem;
  color: #6b7280;
}

.product-actions {
  position: absolute;
  top: 0.5rem;
  right: 0.5rem;
  display: flex;
  gap: 0.25rem;
  opacity: 0;
  transition: opacity 0.3s ease;
}

.product-card:hover .product-actions {
  opacity: 1;
}

.btn-details,
.btn-quick-add {
  background: rgba(0, 0, 0, 0.5);
  border: none;
  color: white;
  padding: 0.25rem;
  border-radius: 4px;
  cursor: pointer;
  transition: all 0.2s ease;
  width: 28px;
  height: 28px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.btn-details:hover {
  background: rgba(59, 130, 246, 0.8);
}

.btn-quick-add:hover {
  background: rgba(34, 197, 94, 0.8);
}

.cart-panel {
  flex: 1;
  display: flex;
  flex-direction: column;
  background: rgba(255, 255, 255, 0.95);
  margin: 1rem;
  margin-left: 0;
  border-radius: 16px;
  overflow: hidden;
}

.cart-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 1rem;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
}

.cart-header h3 {
  margin: 0;
  font-size: 1.125rem;
  font-weight: 600;
  color: #1f2937;
}

.cart-controls {
  display: flex;
  gap: 0.5rem;
}

.btn-clear,
.btn-hold {
  background: #ef4444;
  border: none;
  color: white;
  padding: 0.5rem;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-clear:hover {
  background: #dc2626;
}

.btn-hold {
  background: #f59e0b;
}

.btn-hold:hover {
  background: #d97706;
}

.cart-items {
  flex: 1;
  overflow-y: auto;
  padding: 1rem;
}

.cart-item {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 1rem;
  background: #f8fafc;
  border-radius: 12px;
  margin-bottom: 0.75rem;
  touch-action: manipulation;
}

.item-info {
  flex: 1;
}

.item-info h4 {
  margin: 0 0 0.25rem 0;
  font-size: 0.875rem;
  font-weight: 600;
  color: #1f2937;
}

.item-price {
  font-size: 0.75rem;
  color: #6b7280;
}

.item-controls {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.btn-qty {
  background: #667eea;
  border: none;
  color: white;
  width: 32px;
  height: 32px;
  border-radius: 6px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
  justify-content: center;
}

.btn-qty:hover {
  background: #5a67d8;
}

.btn-qty:active {
  transform: scale(0.95);
}

.quantity {
  font-weight: 600;
  color: #1f2937;
  min-width: 20px;
  text-align: center;
}

.item-total {
  font-weight: 700;
  color: #059669;
  min-width: 60px;
  text-align: right;
}

.btn-remove {
  background: #ef4444;
  border: none;
  color: white;
  padding: 0.25rem;
  border-radius: 4px;
  cursor: pointer;
  transition: all 0.3s ease;
  width: 28px;
  height: 28px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.btn-remove:hover {
  background: #dc2626;
}

.cart-summary {
  padding: 1rem;
  background: #f8fafc;
  border-top: 1px solid #e2e8f0;
}

.summary-row {
  display: flex;
  justify-content: space-between;
  margin-bottom: 0.5rem;
  color: #374151;
}

.summary-row.total {
  font-weight: 700;
  font-size: 1.125rem;
  color: #1f2937;
  border-top: 1px solid #d1d5db;
  padding-top: 0.5rem;
  margin-top: 0.5rem;
}

.cart-actions {
  padding: 1rem;
}

.btn-pay {
  width: 100%;
  background: linear-gradient(135deg, #667eea, #764ba2);
  border: none;
  color: white;
  padding: 1rem;
  border-radius: 12px;
  cursor: pointer;
  font-weight: 600;
  font-size: 1.125rem;
  transition: all 0.3s ease;
  touch-action: manipulation;
}

.btn-pay:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
}

.btn-pay:active {
  transform: translateY(0);
}

.btn-pay:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/* Modales */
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
  z-index: 1000;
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

.modal-footer {
  padding: 1.5rem;
  border-top: 1px solid #e2e8f0;
}

.btn-add-to-cart {
  width: 100%;
  background: linear-gradient(135deg, #667eea, #764ba2);
  border: none;
  color: white;
  padding: 0.75rem;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
}

.btn-add-to-cart:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
}

/* Responsive */
@media (max-width: 768px) {
  .pos-content {
    flex-direction: column;
  }
  
  .products-panel {
    margin: 0.5rem;
    margin-bottom: 0;
  }
  
  .cart-panel {
    margin: 0.5rem;
    margin-top: 0;
    max-height: 50vh;
  }
  
  .products-grid {
    grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
  }
  
  .pos-header {
    padding: 0.75rem 1rem;
  }
  
  .pos-info h2 {
    font-size: 1.25rem;
  }
}

@media (max-width: 480px) {
  .products-grid {
    grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
    gap: 0.5rem;
    padding: 0.5rem;
  }
  
  .product-card {
    padding: 0.75rem;
  }
  
  .product-image {
    height: 80px;
  }
  
  .category-item {
    min-width: 60px;
    padding: 0.5rem 0.75rem;
  }
  
  .category-item i {
    font-size: 1rem;
  }
  
  .category-item span {
    font-size: 0.625rem;
  }
}
</style>
