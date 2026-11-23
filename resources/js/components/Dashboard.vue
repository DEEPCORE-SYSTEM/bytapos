<template>
  <div class="dashboard-container">
    <!-- Header del Dashboard -->
    <div class="dashboard-header">
      <h1 class="dashboard-title">
        <i class="fas fa-tachometer-alt"></i>
        Dashboard Ejecutivo
      </h1>
      <div class="dashboard-controls">
        <button @click="refreshData" class="btn-refresh" :disabled="loading">
          <i class="fas fa-sync-alt" :class="{ 'fa-spin': loading }"></i>
          Actualizar
        </button>
        <select v-model="selectedPeriod" @change="updatePeriod" class="period-selector">
          <option value="today">Hoy</option>
          <option value="week">Esta Semana</option>
          <option value="month">Este Mes</option>
          <option value="year">Este Año</option>
        </select>
      </div>
    </div>

    <!-- Métricas Principales -->
    <div class="metrics-grid">
      <div 
        v-for="metric in metrics" 
        :key="metric.id" 
        class="metric-card"
        :class="metric.trend"
        @click="showMetricDetails(metric)"
      >
        <div class="metric-icon">
          <i :class="metric.icon"></i>
        </div>
        <div class="metric-content">
          <div class="metric-value">{{ formatValue(metric.value, metric.type) }}</div>
          <div class="metric-label">{{ metric.label }}</div>
          <div class="metric-change" :class="metric.trend">
            <i :class="getTrendIcon(metric.trend)"></i>
            {{ Math.abs(metric.change) }}%
          </div>
        </div>
        <div class="metric-chart">
          <canvas :id="'chart-' + metric.id" width="60" height="30"></canvas>
        </div>
      </div>
    </div>

    <!-- Gráficos Principales -->
    <div class="charts-grid">
      <div class="chart-container">
        <h3>Ventas por Día</h3>
        <canvas id="salesChart" ref="salesChart"></canvas>
      </div>
      <div class="chart-container">
        <h3>Productos Más Vendidos</h3>
        <canvas id="productsChart" ref="productsChart"></canvas>
      </div>
    </div>

    <!-- Tabla de Actividad Reciente -->
    <div class="recent-activity">
      <h3>Actividad Reciente</h3>
      <div class="activity-list">
        <div 
          v-for="activity in recentActivities" 
          :key="activity.id" 
          class="activity-item"
        >
          <div class="activity-icon" :class="activity.type">
            <i :class="activity.icon"></i>
          </div>
          <div class="activity-content">
            <div class="activity-description">{{ activity.description }}</div>
            <div class="activity-time">{{ formatTime(activity.created_at) }}</div>
          </div>
          <div class="activity-amount" v-if="activity.amount">
            {{ formatCurrency(activity.amount) }}
          </div>
        </div>
      </div>
    </div>

    <!-- Alertas y Notificaciones -->
    <div class="alerts-section" v-if="alerts.length > 0">
      <h3>Alertas Importantes</h3>
      <div class="alerts-list">
        <div 
          v-for="alert in alerts" 
          :key="alert.id" 
          class="alert-item"
          :class="alert.severity"
        >
          <i :class="alert.icon"></i>
          <span>{{ alert.message }}</span>
          <button @click="dismissAlert(alert.id)" class="alert-dismiss">
            <i class="fas fa-times"></i>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, onMounted, nextTick } from 'vue'
import Chart from 'chart.js/auto'

export default {
  name: 'Dashboard',
  setup() {
    const loading = ref(false)
    const selectedPeriod = ref('today')
    const metrics = ref([])
    const recentActivities = ref([])
    const alerts = ref([])
    const salesChart = ref(null)
    const productsChart = ref(null)

    // Métricas de ejemplo
    const initializeMetrics = () => {
      metrics.value = [
        {
          id: 1,
          label: 'Ventas Hoy',
          value: 15420.50,
          type: 'currency',
          trend: 'up',
          change: 12.5,
          icon: 'fas fa-dollar-sign'
        },
        {
          id: 2,
          label: 'Transacciones',
          value: 89,
          type: 'number',
          trend: 'up',
          change: 8.2,
          icon: 'fas fa-receipt'
        },
        {
          id: 3,
          label: 'Clientes Nuevos',
          value: 23,
          type: 'number',
          trend: 'up',
          change: 15.3,
          icon: 'fas fa-user-plus'
        },
        {
          id: 4,
          label: 'Productos Vendidos',
          value: 156,
          type: 'number',
          trend: 'down',
          change: -3.1,
          icon: 'fas fa-box'
        }
      ]
    }

    const initializeActivities = () => {
      recentActivities.value = [
        {
          id: 1,
          type: 'sale',
          icon: 'fas fa-shopping-cart',
          description: 'Nueva venta #001234',
          amount: 125.50,
          created_at: new Date(Date.now() - 5 * 60 * 1000)
        },
        {
          id: 2,
          type: 'customer',
          icon: 'fas fa-user',
          description: 'Cliente registrado: Juan Pérez',
          amount: null,
          created_at: new Date(Date.now() - 15 * 60 * 1000)
        },
        {
          id: 3,
          type: 'product',
          icon: 'fas fa-box',
          description: 'Stock bajo: Producto ABC',
          amount: null,
          created_at: new Date(Date.now() - 30 * 60 * 1000)
        }
      ]
    }

    const initializeAlerts = () => {
      alerts.value = [
        {
          id: 1,
          severity: 'warning',
          icon: 'fas fa-exclamation-triangle',
          message: '5 productos con stock bajo'
        },
        {
          id: 2,
          severity: 'info',
          icon: 'fas fa-info-circle',
          message: 'Backup programado para las 2:00 AM'
        }
      ]
    }

    const formatValue = (value, type) => {
      if (type === 'currency') {
        return new Intl.NumberFormat('es-ES', {
          style: 'currency',
          currency: 'EUR'
        }).format(value)
      }
      return new Intl.NumberFormat('es-ES').format(value)
    }

    const formatCurrency = (amount) => {
      return new Intl.NumberFormat('es-ES', {
        style: 'currency',
        currency: 'EUR'
      }).format(amount)
    }

    const formatTime = (date) => {
      const now = new Date()
      const diff = now - date
      const minutes = Math.floor(diff / 60000)
      
      if (minutes < 1) return 'Ahora mismo'
      if (minutes < 60) return `Hace ${minutes} min`
      
      const hours = Math.floor(minutes / 60)
      if (hours < 24) return `Hace ${hours}h`
      
      const days = Math.floor(hours / 24)
      return `Hace ${days} días`
    }

    const getTrendIcon = (trend) => {
      return trend === 'up' ? 'fas fa-arrow-up' : 'fas fa-arrow-down'
    }

    const showMetricDetails = (metric) => {
      // Implementar modal con detalles de la métrica
      console.log('Mostrar detalles de:', metric.label)
    }

    const refreshData = async () => {
      loading.value = true
      try {
        // Simular carga de datos
        await new Promise(resolve => setTimeout(resolve, 1000))
        initializeMetrics()
        initializeActivities()
        initializeAlerts()
      } finally {
        loading.value = false
      }
    }

    const updatePeriod = () => {
      refreshData()
    }

    const dismissAlert = (alertId) => {
      alerts.value = alerts.value.filter(alert => alert.id !== alertId)
    }

    const initializeCharts = () => {
      nextTick(() => {
        // Gráfico de ventas
        const salesCtx = document.getElementById('salesChart')
        if (salesCtx) {
          new Chart(salesCtx, {
            type: 'line',
            data: {
              labels: ['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'],
              datasets: [{
                label: 'Ventas',
                data: [1200, 1900, 3000, 5000, 2000, 3000, 4500],
                borderColor: 'rgb(75, 192, 192)',
                backgroundColor: 'rgba(75, 192, 192, 0.1)',
                tension: 0.4
              }]
            },
            options: {
              responsive: true,
              plugins: {
                legend: {
                  display: false
                }
              },
              scales: {
                y: {
                  beginAtZero: true
                }
              }
            }
          })
        }

        // Gráfico de productos
        const productsCtx = document.getElementById('productsChart')
        if (productsCtx) {
          new Chart(productsCtx, {
            type: 'doughnut',
            data: {
              labels: ['Producto A', 'Producto B', 'Producto C', 'Producto D'],
              datasets: [{
                data: [30, 25, 20, 25],
                backgroundColor: [
                  '#FF6384',
                  '#36A2EB',
                  '#FFCE56',
                  '#4BC0C0'
                ]
              }]
            },
            options: {
              responsive: true,
              plugins: {
                legend: {
                  position: 'bottom'
                }
              }
            }
          })
        }
      })
    }

    onMounted(() => {
      initializeMetrics()
      initializeActivities()
      initializeAlerts()
      initializeCharts()
    })

    return {
      loading,
      selectedPeriod,
      metrics,
      recentActivities,
      alerts,
      salesChart,
      productsChart,
      formatValue,
      formatCurrency,
      formatTime,
      getTrendIcon,
      showMetricDetails,
      refreshData,
      updatePeriod,
      dismissAlert
    }
  }
}
</script>

<style scoped>
.dashboard-container {
  padding: 2rem;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
  min-height: 100vh;
}

.dashboard-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 2rem;
  color: white;
}

.dashboard-title {
  font-size: 2rem;
  font-weight: 600;
  margin: 0;
}

.dashboard-title i {
  margin-right: 0.5rem;
  color: #ffd700;
}

.dashboard-controls {
  display: flex;
  gap: 1rem;
  align-items: center;
}

.btn-refresh {
  background: rgba(255, 255, 255, 0.2);
  border: 1px solid rgba(255, 255, 255, 0.3);
  color: white;
  padding: 0.5rem 1rem;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.3s ease;
}

.btn-refresh:hover {
  background: rgba(255, 255, 255, 0.3);
}

.btn-refresh:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.period-selector {
  background: rgba(255, 255, 255, 0.2);
  border: 1px solid rgba(255, 255, 255, 0.3);
  color: white;
  padding: 0.5rem;
  border-radius: 8px;
}

.metrics-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
  gap: 1.5rem;
  margin-bottom: 2rem;
}

.metric-card {
  background: rgba(255, 255, 255, 0.95);
  border-radius: 16px;
  padding: 1.5rem;
  display: flex;
  align-items: center;
  gap: 1rem;
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
  backdrop-filter: blur(10px);
  cursor: pointer;
  transition: all 0.3s ease;
  position: relative;
  overflow: hidden;
}

.metric-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 12px 40px rgba(0, 0, 0, 0.15);
}

.metric-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 4px;
  background: linear-gradient(90deg, #667eea, #764ba2);
}

.metric-card.up::before {
  background: linear-gradient(90deg, #4ade80, #22c55e);
}

.metric-card.down::before {
  background: linear-gradient(90deg, #f87171, #ef4444);
}

.metric-icon {
  width: 60px;
  height: 60px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
  color: white;
  background: linear-gradient(135deg, #667eea, #764ba2);
}

.metric-card.up .metric-icon {
  background: linear-gradient(135deg, #4ade80, #22c55e);
}

.metric-card.down .metric-icon {
  background: linear-gradient(135deg, #f87171, #ef4444);
}

.metric-content {
  flex: 1;
}

.metric-value {
  font-size: 1.8rem;
  font-weight: 700;
  color: #1f2937;
  margin-bottom: 0.25rem;
}

.metric-label {
  font-size: 0.875rem;
  color: #6b7280;
  margin-bottom: 0.5rem;
}

.metric-change {
  display: flex;
  align-items: center;
  gap: 0.25rem;
  font-size: 0.75rem;
  font-weight: 600;
}

.metric-change.up {
  color: #059669;
}

.metric-change.down {
  color: #dc2626;
}

.metric-chart {
  width: 60px;
  height: 30px;
}

.charts-grid {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 2rem;
  margin-bottom: 2rem;
}

.chart-container {
  background: rgba(255, 255, 255, 0.95);
  border-radius: 16px;
  padding: 1.5rem;
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
  backdrop-filter: blur(10px);
}

.chart-container h3 {
  margin: 0 0 1rem 0;
  color: #1f2937;
  font-size: 1.125rem;
  font-weight: 600;
}

.recent-activity {
  background: rgba(255, 255, 255, 0.95);
  border-radius: 16px;
  padding: 1.5rem;
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
  backdrop-filter: blur(10px);
  margin-bottom: 2rem;
}

.recent-activity h3 {
  margin: 0 0 1rem 0;
  color: #1f2937;
  font-size: 1.125rem;
  font-weight: 600;
}

.activity-list {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.activity-item {
  display: flex;
  align-items: center;
  gap: 1rem;
  padding: 1rem;
  background: #f9fafb;
  border-radius: 12px;
  transition: all 0.3s ease;
}

.activity-item:hover {
  background: #f3f4f6;
}

.activity-icon {
  width: 40px;
  height: 40px;
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-size: 1rem;
}

.activity-icon.sale {
  background: linear-gradient(135deg, #4ade80, #22c55e);
}

.activity-icon.customer {
  background: linear-gradient(135deg, #3b82f6, #1d4ed8);
}

.activity-icon.product {
  background: linear-gradient(135deg, #f59e0b, #d97706);
}

.activity-content {
  flex: 1;
}

.activity-description {
  font-weight: 500;
  color: #1f2937;
  margin-bottom: 0.25rem;
}

.activity-time {
  font-size: 0.75rem;
  color: #6b7280;
}

.activity-amount {
  font-weight: 600;
  color: #059669;
}

.alerts-section {
  background: rgba(255, 255, 255, 0.95);
  border-radius: 16px;
  padding: 1.5rem;
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
  backdrop-filter: blur(10px);
}

.alerts-section h3 {
  margin: 0 0 1rem 0;
  color: #1f2937;
  font-size: 1.125rem;
  font-weight: 600;
}

.alerts-list {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.alert-item {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 1rem;
  border-radius: 12px;
  border-left: 4px solid;
}

.alert-item.warning {
  background: #fef3c7;
  border-left-color: #f59e0b;
  color: #92400e;
}

.alert-item.info {
  background: #dbeafe;
  border-left-color: #3b82f6;
  color: #1e40af;
}

.alert-dismiss {
  background: none;
  border: none;
  color: inherit;
  cursor: pointer;
  padding: 0.25rem;
  border-radius: 4px;
  transition: background 0.2s ease;
}

.alert-dismiss:hover {
  background: rgba(0, 0, 0, 0.1);
}

@media (max-width: 768px) {
  .dashboard-container {
    padding: 1rem;
  }
  
  .dashboard-header {
    flex-direction: column;
    gap: 1rem;
    align-items: flex-start;
  }
  
  .charts-grid {
    grid-template-columns: 1fr;
  }
  
  .metrics-grid {
    grid-template-columns: 1fr;
  }
}
</style>
