{{-- Va dentro de data-bs-content='...': no usar comillas simples aquí. --}}
<div id="calculator">
<form name="calc" class="calc-grid">
<input type="text" class="screen text-end" name="result" readonly aria-label="Resultado">
<button id="allClear" type="button" class="btn btn-sm btn-danger" onclick="clearScreen()">AC</button>
<button id="clear" type="button" class="btn btn-sm btn-warning" onclick="clearScreen()">CE</button>
<button id="%" type="button" class="btn btn-sm calc-op" onclick="calEnterVal(this.id)">%</button>
<button id="/" type="button" class="btn btn-sm calc-op" onclick="calEnterVal(this.id)">÷</button>
<button id="7" type="button" class="btn btn-sm" onclick="calEnterVal(this.id)">7</button>
<button id="8" type="button" class="btn btn-sm" onclick="calEnterVal(this.id)">8</button>
<button id="9" type="button" class="btn btn-sm" onclick="calEnterVal(this.id)">9</button>
<button id="*" type="button" class="btn btn-sm calc-op" onclick="calEnterVal(this.id)">×</button>
<button id="4" type="button" class="btn btn-sm" onclick="calEnterVal(this.id)">4</button>
<button id="5" type="button" class="btn btn-sm" onclick="calEnterVal(this.id)">5</button>
<button id="6" type="button" class="btn btn-sm" onclick="calEnterVal(this.id)">6</button>
<button id="-" type="button" class="btn btn-sm calc-op" onclick="calEnterVal(this.id)">−</button>
<button id="1" type="button" class="btn btn-sm" onclick="calEnterVal(this.id)">1</button>
<button id="2" type="button" class="btn btn-sm" onclick="calEnterVal(this.id)">2</button>
<button id="3" type="button" class="btn btn-sm" onclick="calEnterVal(this.id)">3</button>
<button id="+" type="button" class="btn btn-sm calc-op" onclick="calEnterVal(this.id)">+</button>
<button id="0" type="button" class="btn btn-sm calc-zero" onclick="calEnterVal(this.id)">0</button>
<button id="." type="button" class="btn btn-sm" onclick="calEnterVal(this.id)">.</button>
<button id="equals" type="button" class="btn btn-sm btn-success" onclick="calculate()">=</button>
</form>
</div>
