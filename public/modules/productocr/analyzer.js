(function () {
    'use strict';
    const root = document.getElementById('product-ocr');
    if (!root) return;
    const button = document.getElementById('product-ocr-button');
    const status = document.getElementById('product-ocr-status');
    const fileInput = document.getElementById('upload_image');
    const cleanButton = document.getElementById('product-ocr-clean');
    const preview = document.getElementById('product-ocr-preview');
    let sourceFile = null;
    let cleanedFile = null;
    const field = id => document.getElementById(id);

    async function barcode(file) {
        if ('BarcodeDetector' in window) {
            const bitmap = await createImageBitmap(file);
            try {
                const detector = new BarcodeDetector({ formats: ['ean_13', 'ean_8', 'code_128', 'code_39', 'upc_a', 'upc_e'] });
                const results = await detector.detect(bitmap);
                if (results[0]) return results[0].rawValue;
            } catch (_) {} finally { bitmap.close(); }
        }
        try {
            if (!window.Html5Qrcode) {
                const source = document.getElementById('global_qr_scanner_modal')?.dataset.fallbackSrc;
                if (!source) return '';
                await new Promise((resolve, reject) => {
                    const script = document.createElement('script');
                    script.src = source;
                    script.onload = resolve;
                    script.onerror = reject;
                    document.head.appendChild(script);
                });
            }
            const reader = document.createElement('div');
            reader.id = 'product-ocr-reader';
            reader.style.display = 'none';
            document.body.appendChild(reader);
            try { return await new Html5Qrcode(reader.id).scanFile(file, false); }
            finally { reader.remove(); }
        } catch (_) { return ''; }
    }

    function set(id, value) {
        const input = field(id);
        if (!input || value === null || value === undefined || value === '') return;
        input.value = value;
        input.dispatchEvent(new Event('input', { bubbles: true }));
        input.dispatchEvent(new Event('change', { bubbles: true }));
        input.dispatchEvent(new Event('keyup', { bubbles: true }));
    }

    button.addEventListener('click', async function () {
        const file = fileInput.files[0];
        if (!file) { status.textContent = 'Primero toma o selecciona una foto del producto.'; return; }
        button.disabled = true;
        status.textContent = 'Analizando la etiqueta…';
        try {
            const body = new FormData();
            body.append('image', file);
            body.append('barcode', await barcode(file));
            const token = document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('input[name="_token"]')?.value;
            const response = await fetch(root.dataset.url, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }, body });
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'No se pudo analizar la foto.');
            if (data.existing) { status.textContent = 'El SKU ya existe: ' + data.existing.name + '. Revisa el producto antes de continuar.'; return; }
            set('name', data.name);
            set('sku', data.sku);
            set('brand_id', data.brand_id);
            set('unit_id', data.unit_id);
            set('category_id', data.category_id);
            set('single_dsp', data.price);
            status.textContent = 'Datos propuestos. Revisa marca, categoría, unidad y precio antes de guardar. La foto sigue en Imagen del producto.';
        } catch (error) { status.textContent = error.message; }
        finally { button.disabled = false; }
    });

    fileInput.addEventListener('change', function () {
        if (fileInput.files[0] !== cleanedFile) sourceFile = fileInput.files[0] || null;
        preview.classList.add('d-none');
        cleanedFile = null;
    });

    cleanButton.addEventListener('click', async function () {
        const file = sourceFile || fileInput.files[0];
        if (!file) { status.textContent = 'Primero toma o selecciona una foto.'; return; }
        cleanButton.disabled = true;
        status.textContent = 'Preparando imagen sin etiqueta…';
        try {
            const body = new FormData();
            body.append('image', file);
            const token = document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('input[name="_token"]')?.value;
            const response = await fetch(root.dataset.cleanUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' }, body });
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'No se pudo editar la imagen.');
            if (!/^image\/(png|jpeg|webp)$/.test(data.mime)) throw new Error('Formato de imagen no válido.');
            const binary = atob(data.data);
            const bytes = Uint8Array.from(binary, character => character.charCodeAt(0));
            cleanedFile = new File([bytes], 'producto-sin-etiqueta.' + data.mime.split('/')[1], { type: data.mime });
            preview.querySelector('img').src = URL.createObjectURL(cleanedFile);
            preview.classList.remove('d-none');
            status.textContent = 'Revisa la vista previa y elige si quieres guardar esta imagen.';
        } catch (error) { status.textContent = error.message; }
        finally { cleanButton.disabled = false; }
    });

    document.getElementById('product-ocr-use').addEventListener('click', function () {
        if (!cleanedFile) return;
        const transfer = new DataTransfer();
        transfer.items.add(cleanedFile);
        fileInput.files = transfer.files;
        fileInput.dispatchEvent(new Event('change', { bubbles: true }));
        status.textContent = 'Imagen sin etiqueta seleccionada. Se guardará al registrar el producto.';
    });
})();
