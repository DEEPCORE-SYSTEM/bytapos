/******/ (() => { // webpackBootstrap
/*!***************************************************!*\
  !*** ./Modules/Repair/Resources/assets/js/app.js ***!
  \***************************************************/
// Repair Module JavaScript
console.log('Repair module loaded');

// Funciones específicas del módulo Repair
$(document).ready(function () {
  console.log('Repair module initialized');

  // Inicializar componentes específicos del módulo Repair
  if (typeof initRepairComponents === 'function') {
    initRepairComponents();
  }
});
/******/ })()
;