@extends('layouts.app')
@section('title', __('Facturación Electrónica - Ajustes'))

@section('content')
<section class="app-content-header">
    <h1 class="mb-0 fs-3">Facturación Electrónica <small class="d-block fs-6 fw-normal text-body-secondary">Ajustes SUNAT</small></h1>
</section>

<section class="app-content">
    @if(session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="card card-primary card-outline mb-3">
        <div class="card-header">
            <h3 class="card-title fs-6 fw-semibold mb-0">Configuración SUNAT</h3>
        </div>

        <form action="{{ route('facturacion.settings.save') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="card-body">
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if(! ($canEmisor && $canSeries && $canCredentials))
                    <div class="alert alert-info py-2 small">
                        <i class="fa fa-lock"></i> Las secciones bloqueadas son de solo lectura para su rol. Al guardar se conservan sus valores actuales.
                    </div>
                @endif

                <div class="row">
                    <div class="col-md-6">
                        <fieldset @disabled(! $canEmisor)>
                        <h4 class="h5 mb-3">Datos del Emisor</h4>

                        <div class="mb-3">
                            <label class="form-label" for="ruc">RUC Empresa <span class="text-danger">*</span></label>
                            <input type="text"  id="ruc" name="ruc" class="form-control form-control-sm"
                                   value="{{ old('ruc', $settings['ruc'] ?? '') }}"
                                   placeholder="20123456789" maxlength="11" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="razon_social">Razón Social <span class="text-danger">*</span></label>
                            <input type="text"  id="razon_social" name="razon_social" class="form-control form-control-sm"
                                   value="{{ old('razon_social', $settings['razon_social'] ?? '') }}"
                                   placeholder="EMPRESA SAC" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="nombre_comercial">Nombre Comercial</label>
                            <input type="text"  id="nombre_comercial" name="nombre_comercial" class="form-control form-control-sm"
                                   value="{{ old('nombre_comercial', $settings['nombre_comercial'] ?? '') }}"
                                   placeholder="EMPRESA">
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="direccion">Dirección fiscal <span class="text-danger">*</span></label>
                            <input type="text"  id="direccion" name="direccion" class="form-control form-control-sm"
                                   value="{{ old('direccion', $settings['direccion'] ?? '') }}"
                                   placeholder="Av. Ejemplo 123" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                <label class="form-label" for="ubigeo">Ubigeo <span class="text-danger">*</span></label>
                                <input type="text"  id="ubigeo" name="ubigeo" class="form-control form-control-sm"
                                           value="{{ old('ubigeo', $settings['ubigeo'] ?? '150101') }}"
                                           maxlength="6" pattern="\d{6}" placeholder="150101" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                <label class="form-label" for="departamento">Departamento <span class="text-danger">*</span></label>
                                <input type="text"  id="departamento" name="departamento" class="form-control form-control-sm"
                                           value="{{ old('departamento', $settings['departamento'] ?? 'LIMA') }}" required>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                <label class="form-label" for="provincia">Provincia <span class="text-danger">*</span></label>
                                <input type="text"  id="provincia" name="provincia" class="form-control form-control-sm"
                                           value="{{ old('provincia', $settings['provincia'] ?? 'LIMA') }}" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                <label class="form-label" for="distrito">Distrito <span class="text-danger">*</span></label>
                                <input type="text"  id="distrito" name="distrito" class="form-control form-control-sm"
                                           value="{{ old('distrito', $settings['distrito'] ?? 'LIMA') }}" required>
                                </div>
                            </div>
                        </div>
                        </fieldset>
                    </div>

                    <div class="col-md-6">
                        <fieldset @disabled(! $canCredentials)>
                        <h4 class="h5 mb-3">Credenciales SOL</h4>

                        <div class="mb-3">
                            <label class="form-label" for="usuario_sol">Usuario SOL <span class="text-danger">*</span></label>
                            <input type="text"  id="usuario_sol" name="usuario_sol" class="form-control form-control-sm"
                                   value="{{ old('usuario_sol', $settings['usuario_sol'] ?? '') }}"
                                   placeholder="MODDATOS" required>
                            <small class="text-muted">Beta SUNAT: RUC 20000000001, usuario MODDATOS y clave moddatos. Producción requiere las credenciales SOL de tu empresa.</small>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="clave_sol">Clave SOL <span class="text-danger">*</span></label>
                            <input type="password"  id="clave_sol" name="clave_sol" class="form-control form-control-sm"
                                   placeholder="{{ !empty($settings['clave_sol']) ? '(guardada)' : 'moddatos' }}"
                                   {{ !empty($settings['clave_sol']) ? '' : 'required' }}>
                            @if(!empty($settings['clave_sol']))
                                <small class="text-muted">Dejar en blanco para no cambiarla.</small>
                            @endif
                        </div>
                        </fieldset>

                        <fieldset @disabled(! $canSeries)>
                        <h4 class="fs-6 fw-semibold">Series</h4>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label" for="serie_factura">Serie Factura <span class="text-danger">*</span></label>
                                    <input type="text"  id="serie_factura" name="serie_factura" class="form-control form-control-sm"
                                           value="{{ old('serie_factura', $settings['serie_factura'] ?? 'F001') }}"
                                           placeholder="F001" pattern="F[A-Za-z0-9]{3}" required>
                                    <small class="text-muted">F seguida de 3 caracteres alfanuméricos (por ejemplo F001 o FA01).</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label" for="serie_boleta">Serie Boleta <span class="text-danger">*</span></label>
                                    <input type="text"  id="serie_boleta" name="serie_boleta" class="form-control form-control-sm"
                                           value="{{ old('serie_boleta', $settings['serie_boleta'] ?? 'B001') }}"
                                           placeholder="B001" pattern="B[A-Za-z0-9]{3}" required>
                                    <small class="text-muted">B seguida de 3 caracteres alfanuméricos.</small>
                                </div>
                            </div>
                        </div>

                        <h4 class="fs-6 fw-semibold">Tratamiento tributario predeterminado</h4>
                        <div class="row">
                            <div class="col-md-7">
                                <div class="mb-3">
                                    <label class="form-label" for="afectacion_igv_default">Afectación IGV (Catálogo 07)</label>
                                    <select  id="afectacion_igv_default" name="afectacion_igv_default" class="form-select form-select-sm" required>
                                        @php($afectacion = old('afectacion_igv_default', $settings['afectacion_igv_default'] ?? '10'))
                                        <option value="10" {{ $afectacion === '10' ? 'selected' : '' }}>10 — Gravada, IGV 18 %</option>
                                        <option value="20" {{ $afectacion === '20' ? 'selected' : '' }}>20 — Exonerada</option>
                                        <option value="30" {{ $afectacion === '30' ? 'selected' : '' }}>30 — Inafecta</option>
                                    </select>
                                    <small class="text-muted">Exonerada/inafecta se usa en líneas sin impuesto. Para código 10, cada línea debe tener IGV 18 % configurado en el POS.</small>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <div class="mb-3">
                                    <label class="form-label" for="ambiente">Unidad SUNAT (Catálogo 03)</label>
                                    @php($unidadSunat = old('unidad_sunat_default', $settings['unidad_sunat_default'] ?? 'ZZ'))
                                    <select name="unidad_sunat_default" class="form-select form-select-sm" required>
                                        @foreach($unidadesSunat as $codigo => $descripcion)
                                            <option value="{{ $codigo }}" {{ $unidadSunat === $codigo ? 'selected' : '' }}>
                                                {{ $codigo }} — {{ $descripcion }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted">Para lavado y otros servicios normalmente corresponde ZZ.</small>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="campo_placa">Campo que contiene la placa (opcional)</label>
                            @php($campoPlaca = old('campo_placa', $settings['campo_placa'] ?? ''))
                            <select name="campo_placa" id="campo_placa" class="form-select form-select-sm">
                                <option value="">No enviar placa</option>
                                <option value="repair_serial_no" {{ $campoPlaca === 'repair_serial_no' ? 'selected' : '' }}>N.º de serie de Reparaciones</option>
                                <option value="custom_field_1" {{ $campoPlaca === 'custom_field_1' ? 'selected' : '' }}>Campo personalizado 1</option>
                                <option value="custom_field_2" {{ $campoPlaca === 'custom_field_2' ? 'selected' : '' }}>Campo personalizado 2</option>
                                <option value="custom_field_3" {{ $campoPlaca === 'custom_field_3' ? 'selected' : '' }}>Campo personalizado 3</option>
                                <option value="custom_field_4" {{ $campoPlaca === 'custom_field_4' ? 'selected' : '' }}>Campo personalizado 4</option>
                            </select>
                            <p class="form-text">No es obligatoria para todas las ventas. Solo se añade al XML cuando usted selecciona un campo y la venta tiene un valor.</p>
                        </div>
                        </fieldset>

                        <fieldset @disabled(! $canCredentials)>
                        <h4 class="fs-6 fw-semibold">Ambiente</h4>
                        <div class="mb-3">
                            <label class="form-label" for="ambiente">Ambiente SUNAT <span class="text-danger">*</span></label>
                            <select  id="ambiente" name="ambiente" class="form-select form-select-sm">
                                <option value="beta" {{ ($settings['ambiente'] ?? 'beta') === 'beta' ? 'selected' : '' }}>
                                    Beta (Pruebas)
                                </option>
                                <option value="produccion" {{ ($settings['ambiente'] ?? '') === 'produccion' ? 'selected' : '' }}>
                                    Producción
                                </option>
                            </select>
                        </div>

                        <h4 class="fs-6 fw-semibold">Certificado Digital</h4>
                        <div class="mb-3">
                            <label class="form-label" for="certificate">Archivo de Certificado (.pem, .pfx, .p12)</label>
                            <input type="file"  id="certificate" name="certificate" class="form-control form-control-sm" accept=".pem,.pfx,.p12">
                            @if(!empty($settings['certificate_path']))
                                <small class="text-success">
                                    <i class="fa fa-check"></i> Certificado cargado.
                                    Subir uno nuevo para reemplazarlo.
                                </small>
                            @else
                                <small class="text-danger">Sin certificado. Requerido para enviar a SUNAT.</small>
                            @endif
                        </div>

                        <div class="mb-3" id="cert-password-group" style="{{ empty($settings['certificate_path']) ? '' : 'display:none' }}">
                            <label class="form-label" for="certificate_password">Contraseña del certificado (.pfx/.p12)</label>
                            <input type="password"  id="certificate_password" name="certificate_password" class="form-control form-control-sm"
                                   placeholder="Dejar en blanco si es .pem">
                        </div>
                        </fieldset>
                    </div>
                </div>
            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="fa fa-save"></i> Guardar Configuración
                </button>
                @if($canViewComprobantes)
                <a href="{{ route('facturacion.index') }}" class="btn btn-sm btn-outline-secondary">
                    Ver Comprobantes
                </a>
                @endif
            </div>
        </form>
    </div>
</section>

@endsection

@section('javascript')
<script>
    // Mostrar campo de contraseña solo si se selecciona un archivo
    document.querySelector('input[name="certificate"]').addEventListener('change', function() {
        document.getElementById('cert-password-group').style.display = this.files.length ? '' : 'none';
    });
</script>
@endsection
