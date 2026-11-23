<template>
  <div class="modern-pos" ref="posContainer">
    <!-- Header del POS -->
    <div class="pos-header">
      <div class="pos-info">
        <h2><i class="fas fa-cash-register"></i> Punto de Venta</h2>
        <div class="location-info">
          <i class="fas fa-map-marker-alt"></i>
          {{ currentLocation.name }}
        </div>
      </div>
      <div class="pos-controls">
        <button @click="toggleFullscreen" class="btn-control">
          <i class="fas fa-expand"></i>
        </button>
        <button @click="showSettings" class="btn-control">
          <i class="fas fa-cog"></i>
        </button>
      </div>
    </div>

    <div class="pos-content">
      <!-- Panel de Productos -->
      <div class="products-panel">
        <!-- Categorías con Swipe -->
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

        <!-- Grid de Productos -->
        <div class="products-grid" ref="productsGrid">
          <div 
            v-for="product in filteredProducts" 
            :key="product.id"
            class="product-card"
            @click="addToCart(product)"
            @touchstart="handleTouchStart"
            @touchend="handleTouchEnd"
          >
            <div class="product-image">
              <img :src="product.image_url" :alt="product.name" v-if="product.image_url">
              <div class="no-image" v-else>
                <i class="fas fa-image"></i>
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
            </div>
          </div>
        </div>
      </div>

      <!-- Panel del Carrito -->
      <div class="cart-panel">
        <div class="cart-header">
          <h3><i class="fas fa-shopping-cart"></i> Carrito</h3>
          <button @click="clearCart" class="btn-clear" v-if="cartItems.length > 0">
            <i class="fas fa-trash"></i>
          </button>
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
              <button @click="decreaseQuantity(item)" class="btn-qty">-</button>
              <span class="quantity">{{ item.quantity }}</span>
              <button @click="increaseQuantity(item)" class="btn-qty">+</button>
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
          <button @click="holdTransaction" class="btn-hold" v-if="cartItems.length > 0">
            <i class="fas fa-pause"></i>
            Suspender
          </button>
          <button @click="processPayment" class="btn-pay" :disabled="cartItems.length === 0">
            <i class="fas fa-credit-card"></i>
            Procesar Pago
          </button>
        </div>
      </div>
    </div>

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

    <!-- Modal de Pago -->
    <div v-if="showPaymentModal" class="modal-overlay" @click="closePaymentModal">
      <div class="modal-content payment-modal" @click.stop>
        <div class="modal-header">
          <h3>Procesar Pago</h3>
          <button @click="closePaymentModal" class="btn-close">
            <i class="fas fa-times"></i>
          </button>
        </div>
        <div class="modal-body">
          <div class="payment-summary">
            <div class="total-amount">
              Total a Pagar: {{ formatCurrency(cartTotal) }}
            </div>
          </div>
          <div class="payment-methods">
            <button 
              v-for="method in paymentMethods" 
              :key="method.id"
              @click="selectPaymentMethod(method)"
              class="payment-method"
              :class="{ active: selectedPaymentMethod === method.id }"
            >
              <i :class="method.icon"></i>
              <span>{{ method.name }}</span>
            </button>
          </div>
          <div class="payment-amount" v-if="selectedPaymentMethod">
            <label>Monto:</label>
            <input 
              type="number" 
              v-model="paymentAmount" 
              :max="cartTotal"
              step="0.01"
              class="amount-input"
            >
          </div>
        </div>
        <div class="modal-footer">
          <button @click="processPayment" class="btn-process-payment" :disabled="!selectedPaymentMethod">
            <i class="fas fa-check"></i>
            Procesar Pago
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, computed, onMounted, onUnmounted } from 'vue'

export default {
  name: 'ModernPOS',
  setup() {
    const posContainer = ref(null)
    const categoriesContainer = ref(null)
    const productsGrid = ref(null)
    const cartItems = ref(null)
    
    const selectedCategory = ref(null)
    const selectedProduct = ref(null)
    const showPaymentModal = ref(false)
    const selectedPaymentMethod = ref(null)
    const paymentAmount = ref(0)
    
    const currentLocation = ref({ name: 'Tienda Principal' })
    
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
        stock: 25,
        sku: 'SAN001',
        image_url: null,
        description: 'Sandwich de pollo con vegetales'
      }
    ])
    
    const paymentMethods = ref([
      { id: 'cash', name: 'Efectivo', icon: 'fas fa-money-bill-wave' },
      { id: 'card', name: 'Tarjeta', icon: 'fas fa-credit-card' },
      { id: 'mobile', name: 'Móvil', icon: 'fas fa-mobile-alt' }
    ])
    
    // Variables para gestos táctiles
    let touchStartX = 0
    let touchStartY = 0
    let touchEndX = 0
    let touchEndY = 0
    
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
    
    const showProductDetails = (product) => {
      selectedProduct.value = product
    }
    
    const closeProductModal = () => {
      selectedProduct.value = null
    }
    
    const processPayment = () => {
      showPaymentModal.value = true
      paymentAmount.value = cartTotal.value
    }
    
    const closePaymentModal = () => {
      showPaymentModal.value = false
      selectedPaymentMethod.value = null
      paymentAmount.value = 0
    }
    
    const selectPaymentMethod = (method) => {
      selectedPaymentMethod.value = method.id
    }
    
    const holdTransaction = () => {
      // Implementar lógica para suspender transacción
      console.log('Suspender transacción')
    }
    
    const toggleFullscreen = () => {
      if (!document.fullscreenElement) {
        posContainer.value.requestFullscreen()
      } else {
        document.exitFullscreen()
      }
    }
    
    const showSettings = () => {
      // Implementar configuración del POS
      console.log('Mostrar configuración')
    }
    
    // Gestos táctiles
    const handleTouchStart = (e) => {
      touchStartX = e.touches[0].clientX
      touchStartY = e.touches[0].clientY
    }
    
    const handleTouchEnd = (e) => {
      touchEndX = e.changedTouches[0].clientX
      touchEndY = e.changedTouches[0].clientY
      handleSwipe()
    }
    
    const handleSwipe = () => {
      const deltaX = touchEndX - touchStartX
      const deltaY = touchEndY - touchStartY
      
      // Determinar si es un swipe horizontal
      if (Math.abs(deltaX) > Math.abs(deltaY) && Math.abs(deltaX) > 50) {
        if (deltaX > 0) {
          // Swipe derecha - categoría anterior
          previousCategory()
        } else {
          // Swipe izquierda - categoría siguiente
          nextCategory()
        }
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
    
    // Atajos de teclado
    const handleKeydown = (e) => {
      if (e.ctrlKey) {
        switch(e.key) {
          case 's':
            e.preventDefault()
            processPayment()
            break
          case 'c':
            e.preventDefault()
            clearCart()
            break
          case 'p':
            e.preventDefault()
            showSettings()
            break
        }
      }
    }
    
    onMounted(() => {
      // Seleccionar primera categoría por defecto
      if (categories.value.length > 0) {
        selectedCategory.value = categories.value[0].id
      }
      
      // Agregar listener de teclado
      document.addEventListener('keydown', handleKeydown)
    })
    
    onUnmounted(() => {
      document.removeEventListener('keydown', handleKeydown)
    })
    
    return {
      posContainer,
      categoriesContainer,
      productsGrid,
      cartItems,
      selectedCategory,
      selectedProduct,
      showPaymentModal,
      selectedPaymentMethod,
      paymentAmount,
      currentLocation,
      categories,
      products,
      paymentMethods,
      filteredProducts,
      cartSubtotal,
      cartTax,
      cartTotal,
      formatCurrency,
      selectCategory,
      addToCart,
      removeFromCart,
      increaseQuantity,
      decreaseQuantity,
      clearCart,
      showProductDetails,
      closeProductModal,
      processPayment,
      closePaymentModal,
      selectPaymentMethod,
      holdTransaction,
      toggleFullscreen,
      showSettings,
      handleTouchStart,
      handleTouchEnd
    }
  }
}
</script>

<style scoped>
.modern-pos {
  display: flex;
  flex-direction: column;
  height: 100vh;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  color: white;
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
  padding: 0.5rem;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-control:hover {
  background: rgba(255, 255, 255, 0.3);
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
}

.categories-container {
  display: flex;
  padding: 1rem;
  gap: 0.5rem;
  background: #f8fafc;
  border-bottom: 1px solid #e2e8f0;
  overflow-x: auto;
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
}

.category-item:hover {
  background: #f1f5f9;
  transform: translateY(-2px);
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
}

.btn-details {
  background: rgba(0, 0, 0, 0.5);
  border: none;
  color: white;
  padding: 0.25rem;
  border-radius: 4px;
  cursor: pointer;
  opacity: 0;
  transition: opacity 0.3s ease;
}

.product-card:hover .btn-details {
  opacity: 1;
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

.btn-clear {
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
}

.btn-qty:hover {
  background: #5a67d8;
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
  display: flex;
  gap: 0.75rem;
}

.btn-hold {
  flex: 1;
  background: #f59e0b;
  border: none;
  color: white;
  padding: 0.75rem;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
}

.btn-hold:hover {
  background: #d97706;
}

.btn-pay {
  flex: 2;
  background: linear-gradient(135deg, #667eea, #764ba2);
  border: none;
  color: white;
  padding: 0.75rem;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
}

.btn-pay:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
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
  display: flex;
  gap: 0.75rem;
}

.btn-add-to-cart {
  flex: 1;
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

/* Modal de Pago */
.payment-modal {
  max-width: 400px;
}

.payment-summary {
  text-align: center;
  margin-bottom: 1.5rem;
}

.total-amount {
  font-size: 1.5rem;
  font-weight: 700;
  color: #1f2937;
}

.payment-methods {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 0.75rem;
  margin-bottom: 1.5rem;
}

.payment-method {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.5rem;
  padding: 1rem;
  background: #f8fafc;
  border: 2px solid transparent;
  border-radius: 12px;
  cursor: pointer;
  transition: all 0.3s ease;
}

.payment-method:hover {
  background: #f1f5f9;
}

.payment-method.active {
  background: #dbeafe;
  border-color: #3b82f6;
  color: #1e40af;
}

.payment-method i {
  font-size: 1.5rem;
}

.payment-method span {
  font-size: 0.75rem;
  font-weight: 500;
}

.payment-amount {
  margin-bottom: 1.5rem;
}

.payment-amount label {
  display: block;
  margin-bottom: 0.5rem;
  font-weight: 600;
  color: #374151;
}

.amount-input {
  width: 100%;
  padding: 0.75rem;
  border: 2px solid #d1d5db;
  border-radius: 8px;
  font-size: 1rem;
  transition: border-color 0.3s ease;
}

.amount-input:focus {
  outline: none;
  border-color: #667eea;
}

.btn-process-payment {
  flex: 1;
  background: linear-gradient(135deg, #10b981, #059669);
  border: none;
  color: white;
  padding: 0.75rem;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 600;
  transition: all 0.3s ease;
}

.btn-process-payment:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 4px 15px rgba(16, 185, 129, 0.4);
}

.btn-process-payment:disabled {
  opacity: 0.5;
  cursor: not-allowed;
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
  
  .payment-methods {
    grid-template-columns: 1fr;
  }
}
</style>
