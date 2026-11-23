@php
    $accountAi = $frontendData['account'] ?? [];
    $preferences = $accountAi['preferences'] ?? [];
@endphp

<section style="display: flex; flex-direction: column; gap: 16px;">
    
    <div style="background: #ffffff; border: 1px solid #e5e7eb; border-radius: 18px; padding: 24px 28px; box-shadow: 0 4px 16px rgba(0,0,0,0.02);">
        
        <div style="display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 14px; margin-bottom: 22px; padding-bottom: 16px; border-bottom: 1px solid #f1f5f9;">
            <div>
                <span style="font-size: 0.72rem; font-weight: 800; color: #00843d; text-transform: uppercase; letter-spacing: 0.06em; display: inline-flex; align-items: center; gap: 4px;">
                    <i data-lucide="sparkles" style="width: 13px; height: 13px; color: #ff5f00;"></i>
                    Inteligencia Artificial & Privacidad
                </span>
                <h2 style="font-size: 1.35rem; font-weight: 900; color: #1a1a1a; margin: 3px 0 0; letter-spacing: -0.01em;">
                    Preferencias de tu Cuenta
                </h2>
                <p style="font-size: 0.82rem; color: #6c757d; margin: 3px 0 0;">
                    Tú tienes el control total sobre qué datos y sugerencias personalizadas deseas habilitar.
                </p>
            </div>

            <button id="delete-ai-history" type="button" data-url="{{ $accountAi['deleteHistoryUrl'] ?? '#' }}" 
                    style="background: #ffffff; border: 1.5px solid #fecaca; color: #dc2626; font-size: 0.75rem; font-weight: 800; padding: 8px 16px; border-radius: 99px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; transition: all 0.2s;"
                    onmouseover="this.style.background='#fef2f2';" onmouseout="this.style.background='#ffffff';">
                <i data-lucide="trash-2" style="width: 14px; height: 14px;"></i>
                <span>Eliminar Historial del Asistente</span>
            </button>
        </div>

        <form action="{{ $accountAi['preferencesUrl'] ?? '#' }}" method="POST">
            @csrf

            <div style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 20px;">
                @foreach([
                    ['name' => 'personalized_recommendations', 'title' => 'Recomendaciones Personalizadas', 'copy' => 'Permite que el asistente adapte sugerencias basadas en tus compras y búsquedas previas.'],
                    ['name' => 'operational_emails', 'title' => 'Notificaciones Operativas de Pedidos', 'copy' => 'Recibe confirmaciones de estado, comprobantes de pago y avisos de despacho a tu correo.'],
                    ['name' => 'marketing_emails', 'title' => 'Novedades y Ofertas Especiales', 'copy' => 'Recibe información sobre descuentos por temporada y nuevos ingresos en catálogo.'],
                ] as $option)
                    <label style="display: flex; align-items: flex-start; gap: 14px; padding: 16px; border: 1.5px solid #e2e8f0; border-radius: 14px; cursor: pointer; transition: all 0.2s;"
                           onmouseover="this.style.borderColor='#00843d'; this.style.background='#f8fafc';"
                           onmouseout="this.style.borderColor='#e2e8f0'; this.style.background='#ffffff';">
                        <input type="checkbox" name="{{ $option['name'] }}" value="1" 
                               style="width: 18px; height: 18px; margin-top: 2px; accent-color: #00843d; cursor: pointer;"
                               @checked(!empty($preferences[$option['name']]))>
                        <div>
                            <strong style="font-size: 0.9rem; color: #1e293b; display: block; margin-bottom: 2px;">
                                {{ $option['title'] }}
                            </strong>
                            <span style="font-size: 0.8rem; color: #64748b; line-height: 1.4; display: block;">
                                {{ $option['copy'] }}
                            </span>
                        </div>
                    </label>
                @endforeach
            </div>

            <div style="display: flex; justify-content: flex-end;">
                <button type="submit" 
                        style="background: #00843d; color: #ffffff; border: none; padding: 11px 26px; border-radius: 99px; font-weight: 900; font-size: 0.82rem; text-transform: uppercase; letter-spacing: 0.04em; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 12px rgba(0,132,61,0.22); transition: background 0.2s;"
                        onmouseover="this.style.background='#006d32'" onmouseout="this.style.background='#00843d'">
                    <i data-lucide="check" style="width: 16px; height: 16px;"></i>
                    <span>Guardar Preferencias</span>
                </button>
            </div>

        </form>

    </div>

</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var button = document.getElementById('delete-ai-history');
    if (!button) return;
    button.addEventListener('click', function () {
        if (!window.confirm('¿Deseas eliminar las conversaciones y la actividad usada para recomendaciones?')) return;
        fetch(button.dataset.url, {
            method: 'DELETE', credentials: 'same-origin',
            headers: {'Accept':'application/json','X-Requested-With':'XMLHttpRequest','X-CSRF-TOKEN':window.STORE_CSRF || ''}
        }).then(function (response) { if (!response.ok) throw new Error(); return response.json(); })
          .then(function (data) { 
              if (window.showToast) {
                  window.showToast(data.message || 'Historial eliminado correctamente.');
              } else {
                  alert(data.message || 'Historial eliminado correctamente.');
              }
          })
          .catch(function () { 
              if (window.showToast) {
                  window.showToast('No se pudo eliminar el historial.', true);
              } else {
                  alert('No se pudo eliminar el historial.');
              }
          });
    });
});
</script>
