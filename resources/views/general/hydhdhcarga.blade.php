@extends('layouts.app')

@section('title', 'Carga General')

@section('page-title', 'Carga General')

@section('content')

<div class="max-w-6xl mx-auto px-4 py-6">

    <!-- ENCABEZADO -->
    <div class="mb-8">

        <h1 class="text-2xl font-bold text-gray-800">
            Carga de cartera GENERAL
        </h1>

        <p class="mt-2 text-sm text-gray-600">
            Sube el archivo TXT GENERAL para analizarlo,
            higienizarlo y reemplazar la cartera actual.
        </p>

    </div>


    <!-- CONTENEDOR PRINCIPAL -->
    <div
        id="appCarga"
        class="bg-white rounded-xl shadow-sm border border-gray-200 p-6"
    >

        <!-- PASO 1 -->
        <div id="pasoArchivo">

            <div class="mb-6">

                <h2 class="text-lg font-semibold text-gray-800">
                    1. Seleccionar archivo
                </h2>

                <p class="text-sm text-gray-500 mt-1">
                    Selecciona el TXT de cartera GENERAL.
                </p>

            </div>


            <form
                id="formCarga"
                enctype="multipart/form-data"
            >

                @csrf

                <div
                    class="border-2 border-dashed border-gray-300 rounded-xl p-8 text-center hover:border-gray-400 transition"
                >

                    <input
                        type="file"
                        id="archivo"
                        name="archivo"
                        accept=".txt"
                        class="block w-full text-sm text-gray-600"
                        required
                    >

                    <p class="text-xs text-gray-500 mt-3">
                        Archivo permitido: TXT · máximo 50 MB
                    </p>

                </div>


                <div class="mt-6 flex justify-end">

                    <button
                        type="submit"
                        id="btnAnalizar"
                        class="px-6 py-3 rounded-lg bg-blue-600 text-white font-medium hover:bg-blue-700 transition"
                    >
                        Analizar archivo
                    </button>

                </div>

            </form>

        </div>


        <!-- PASO 2 -->
        <div
            id="pasoAnalisis"
            class="hidden"
        >

            <div class="mb-6">

                <h2 class="text-lg font-semibold text-gray-800">
                    2. Análisis del archivo
                </h2>

                <p
                    id="nombreArchivo"
                    class="text-sm text-gray-500 mt-1"
                ></p>

            </div>


            <!-- RESUMEN -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">

                <div class="bg-gray-50 rounded-xl p-5">

                    <p class="text-sm text-gray-500">
                        Registros detectados
                    </p>

                    <p
                        id="totalRegistros"
                        class="text-2xl font-bold text-gray-800 mt-1"
                    >
                        0
                    </p>

                </div>


                <div class="bg-gray-50 rounded-xl p-5">

                    <p class="text-sm text-gray-500">
                        Subcarteras
                    </p>

                    <p
                        id="totalSubcarteras"
                        class="text-2xl font-bold text-gray-800 mt-1"
                    >
                        0
                    </p>

                </div>


                <div class="bg-yellow-50 rounded-xl p-5">

                    <p class="text-sm text-yellow-700">
                        Acción
                    </p>

                    <p class="text-lg font-bold text-yellow-800 mt-1">
                        Reemplazar cartera
                    </p>

                </div>

            </div>


            <!-- SUBCARTERAS -->
            <div class="mb-8">

                <h3 class="font-semibold text-gray-800 mb-3">
                    Distribución por subcartera
                </h3>

                <div
                    id="listaSubcarteras"
                    class="space-y-2"
                ></div>

            </div>


            <!-- ADVERTENCIA -->
            <div
                class="bg-red-50 border border-red-200 rounded-xl p-5 mb-8"
            >

                <div class="flex gap-3">

                    <div class="text-red-600 text-xl">
                        ⚠
                    </div>

                    <div>

                        <h3 class="font-semibold text-red-800">
                            Importante
                        </h3>

                        <p class="text-sm text-red-700 mt-1">

                            Al confirmar esta carga, la tabla
                            <strong>subcreditos_general</strong>
                            será truncada y posteriormente se
                            insertarán los registros higienizados
                            del archivo TXT.

                        </p>

                        <p class="text-sm text-red-700 mt-2 font-medium">

                            La información actual de la tabla será
                            reemplazada por la información del TXT.

                        </p>

                    </div>

                </div>

            </div>


            <!-- BOTONES -->
            <div
                class="flex flex-col sm:flex-row justify-between gap-3"
            >

                <button
                    type="button"
                    id="btnCancelar"
                    class="px-6 py-3 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50 transition"
                >
                    Cancelar
                </button>


                <button
                    type="button"
                    id="btnConfirmar"
                    class="px-6 py-3 rounded-lg bg-green-600 text-white font-medium hover:bg-green-700 transition"
                >
                    Confirmar carga
                </button>

            </div>

        </div>


        <!-- PASO 3 -->
        <div
            id="pasoProgreso"
            class="hidden"
        >

            <div class="mb-6">

                <h2 class="text-lg font-semibold text-gray-800">
                    3. Procesando carga
                </h2>

                <p
                    id="mensajeEstado"
                    class="text-sm text-gray-500 mt-1"
                >
                    Preparando...
                </p>

            </div>


            <!-- PROGRESO -->
            <div class="mb-6">

                <div
                    class="flex justify-between text-sm mb-2"
                >

                    <span class="text-gray-600">
                        Progreso
                    </span>

                    <span
                        id="porcentaje"
                        class="font-semibold text-gray-800"
                    >
                        0%
                    </span>

                </div>


                <div
                    class="w-full bg-gray-200 rounded-full h-4 overflow-hidden"
                >

                    <div
                        id="barraProgreso"
                        class="bg-blue-600 h-4 rounded-full transition-all duration-300"
                        style="width: 0%"
                    ></div>

                </div>

            </div>


            <!-- ESTADÍSTICAS -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

                <div class="bg-gray-50 rounded-xl p-5">

                    <p class="text-sm text-gray-500">
                        Procesados
                    </p>

                    <p
                        id="procesados"
                        class="text-2xl font-bold text-gray-800 mt-1"
                    >
                        0
                    </p>

                </div>


                <div class="bg-gray-50 rounded-xl p-5">

                    <p class="text-sm text-gray-500">
                        Insertados
                    </p>

                    <p
                        id="insertados"
                        class="text-2xl font-bold text-gray-800 mt-1"
                    >
                        0
                    </p>

                </div>


                <div class="bg-gray-50 rounded-xl p-5">

                    <p class="text-sm text-gray-500">
                        Bloques
                    </p>

                    <p
                        id="bloques"
                        class="text-2xl font-bold text-gray-800 mt-1"
                    >
                        0 / 0
                    </p>

                </div>

            </div>


            <!-- ERROR -->
            <div
                id="mensajeError"
                class="hidden mt-6 bg-red-50 border border-red-200 text-red-700 rounded-xl p-4"
            ></div>


            <!-- COMPLETADO -->
            <div
                id="mensajeCompletado"
                class="hidden mt-6 bg-green-50 border border-green-200 text-green-700 rounded-xl p-5"
            >

                <h3 class="font-semibold text-green-800">
                    ✓ Carga completada
                </h3>

                <p
                    id="detalleCompletado"
                    class="text-sm mt-1"
                ></p>

            </div>

        </div>

    </div>

</div>


<script>

document.addEventListener('DOMContentLoaded', function () {

    const formCarga =
        document.getElementById('formCarga');

    const archivo =
        document.getElementById('archivo');

    const btnAnalizar =
        document.getElementById('btnAnalizar');

    const btnConfirmar =
        document.getElementById('btnConfirmar');

    const btnCancelar =
        document.getElementById('btnCancelar');


    const pasoArchivo =
        document.getElementById('pasoArchivo');

    const pasoAnalisis =
        document.getElementById('pasoAnalisis');

    const pasoProgreso =
        document.getElementById('pasoProgreso');


    const nombreArchivo =
        document.getElementById('nombreArchivo');

    const totalRegistros =
        document.getElementById('totalRegistros');

    const totalSubcarteras =
        document.getElementById('totalSubcarteras');

    const listaSubcarteras =
        document.getElementById('listaSubcarteras');


    const mensajeEstado =
        document.getElementById('mensajeEstado');

    const barraProgreso =
        document.getElementById('barraProgreso');

    const porcentaje =
        document.getElementById('porcentaje');

    const procesados =
        document.getElementById('procesados');

    const insertados =
        document.getElementById('insertados');

    const bloques =
        document.getElementById('bloques');

    const mensajeError =
        document.getElementById('mensajeError');

    const mensajeCompletado =
        document.getElementById('mensajeCompletado');

    const detalleCompletado =
        document.getElementById('detalleCompletado');


    let loteId = null;

    let totalArchivo = 0;

    let intervaloEstado = null;


    /*
    |--------------------------------------------------------------------------
    | CSRF
    |--------------------------------------------------------------------------
    */

    const csrfToken =
        document
            .querySelector('meta[name="csrf-token"]')
            .getAttribute('content');


    /*
    |--------------------------------------------------------------------------
    | ANALIZAR ARCHIVO
    |--------------------------------------------------------------------------
    */

    formCarga.addEventListener(
        'submit',
        async function (event) {

            event.preventDefault();

            if (!archivo.files.length) {

                alert(
                    'Selecciona un archivo TXT.'
                );

                return;
            }


            btnAnalizar.disabled = true;

            btnAnalizar.textContent =
                'Analizando...';


            const formData =
                new FormData();

            formData.append(
                'archivo',
                archivo.files[0]
            );


            try {

                const response =
                    await fetch(
                        '{{ route("sistemas.general.preview") }}',
                        {
                            method: 'POST',

                            headers: {
                                'X-CSRF-TOKEN':
                                    csrfToken,

                                'Accept':
                                    'application/json'
                            },

                            body:
                                formData
                        }
                    );


                const data =
                    await response.json();


                if (!response.ok || !data.ok) {

                    throw new Error(
                        data.error ||
                        'No se pudo analizar el archivo.'
                    );
                }


                /*
                |--------------------------------------------------------------------------
                | Guardar información
                |--------------------------------------------------------------------------
                */

                loteId =
                    data.lote_id;

                totalArchivo =
                    Number(
                        data.registros_detectados || 0
                    );


                /*
                |--------------------------------------------------------------------------
                | Mostrar datos
                |--------------------------------------------------------------------------
                */

                nombreArchivo.textContent =
                    data.archivo || 'Archivo TXT';


                totalRegistros.textContent =
                    Number(
                        data.registros_detectados || 0
                    ).toLocaleString();


                const subcarteras =
                    data.subcarteras || {};


                totalSubcarteras.textContent =
                    Object.keys(
                        subcarteras
                    ).length;


                listaSubcarteras.innerHTML =
                    '';


                Object.entries(
                    subcarteras
                ).forEach(
                    ([nombre, cantidad]) => {

                        const elemento =
                            document.createElement(
                                'div'
                            );

                        elemento.className =
                            'flex justify-between items-center bg-gray-50 rounded-lg px-4 py-3';

                        elemento.innerHTML = `
                            <span class="text-sm text-gray-700">
                                ${escapeHtml(nombre)}
                            </span>

                            <span class="font-semibold text-gray-800">
                                ${Number(cantidad).toLocaleString()}
                            </span>
                        `;

                        listaSubcarteras.appendChild(
                            elemento
                        );
                    }
                );


                /*
                |--------------------------------------------------------------------------
                | Mostrar paso 2
                |--------------------------------------------------------------------------
                */

                pasoArchivo.classList.add(
                    'hidden'
                );

                pasoAnalisis.classList.remove(
                    'hidden'
                );


            } catch (error) {

                alert(
                    error.message
                );

            } finally {

                btnAnalizar.disabled =
                    false;

                btnAnalizar.textContent =
                    'Analizar archivo';
            }

        }
    );


    /*
    |--------------------------------------------------------------------------
    | CANCELAR
    |--------------------------------------------------------------------------
    */

    btnCancelar.addEventListener(
        'click',
        function () {

            loteId = null;

            totalArchivo = 0;

            archivo.value = '';

            pasoAnalisis.classList.add(
                'hidden'
            );

            pasoArchivo.classList.remove(
                'hidden'
            );
        }
    );


    /*
    |--------------------------------------------------------------------------
    | CONFIRMAR CARGA
    |--------------------------------------------------------------------------
    */

    btnConfirmar.addEventListener(
        'click',
        async function () {

            if (!loteId) {

                alert(
                    'No existe un lote válido para procesar.'
                );

                return;
            }


            const confirmar =
                window.confirm(
                    '¿Estás seguro de reemplazar la cartera GENERAL actual con los registros de este TXT?'
                );


            if (!confirmar) {
                return;
            }


            btnConfirmar.disabled =
                true;

            btnConfirmar.textContent =
                'Enviando...';


            try {

                const response =
                    await fetch(
                        '{{ route("sistemas.general.confirmar") }}',
                        {
                            method: 'POST',

                            headers: {
                                'Content-Type':
                                    'application/json',

                                'X-CSRF-TOKEN':
                                    csrfToken,

                                'Accept':
                                    'application/json'
                            },

                            body:
                                JSON.stringify({
                                    lote_id:
                                        loteId,

                                    total_registros:
                                        totalArchivo
                                })
                        }
                    );
    

                const data =
                    await response.json();


                if (!response.ok || !data.ok) {

                    throw new Error(
                        data.error ||
                        'No se pudo confirmar la carga.'
                    );
                }


                /*
                |--------------------------------------------------------------------------
                | IMPORTANTE
                |--------------------------------------------------------------------------
                |
                | Si llegamos aquí significa que Controller
                | recibió correctamente la confirmación.
                |
                | Ahora el trabajo lo realiza el Queue Job.
                |
                */

                pasoAnalisis.classList.add(
                    'hidden'
                );

                pasoProgreso.classList.remove(
                    'hidden'
                );


                mensajeEstado.textContent =
                    'Carga enviada. Esperando al proceso...';


                iniciarConsultaEstado(
                    data.lote_id
                );


            } catch (error) {

                alert(
                    error.message
                );

                btnConfirmar.disabled =
                    false;

                btnConfirmar.textContent =
                    'Confirmar carga';
            }

        }
    );


    /*
    |--------------------------------------------------------------------------
    | CONSULTAR ESTADO
    |--------------------------------------------------------------------------
    */

    function iniciarConsultaEstado(
        id
    ) {

        if (intervaloEstado) {

            clearInterval(
                intervaloEstado
            );
        }


        consultarEstado(id);


        intervaloEstado =
            setInterval(
                function () {

                    consultarEstado(id);

                },
                1500
            );
    }


    /*
    |--------------------------------------------------------------------------
    | ESTADO
    |--------------------------------------------------------------------------
    */

    async function consultarEstado(
        id
    ) {

        try {

                const response =
                await fetch(
                    '{{ url("/sistemas/cargas/general/estado") }}/' +
                    encodeURIComponent(id),
    
                    {
                        method: 'GET',

                        headers: {
                            'Accept':
                                'application/json'
                        },

                        cache:
                            'no-store'
                    }
                );


            const data =
                await response.json();


            if (!response.ok || !data.ok) {

                return;
            }


            actualizarInterfaz(
                data
            );


            if (
                data.estado ===
                'completado'
            ) {

                clearInterval(
                    intervaloEstado
                );

                intervaloEstado =
                    null;

                mostrarCompletado(
                    data
                );

                return;
            }


            if (
                data.estado ===
                'error'
            ) {

                clearInterval(
                    intervaloEstado
                );

                intervaloEstado =
                    null;

                mostrarError(
                    data.error ||
                    data.mensaje ||
                    'La carga terminó con error.'
                );
            }


        } catch (error) {

            console.error(
                'Error consultando estado:',
                error
            );
        }
    }


    /*
    |--------------------------------------------------------------------------
    | ACTUALIZAR INTERFAZ
    |--------------------------------------------------------------------------
    */

    function actualizarInterfaz(
        data
    ) {

        mensajeEstado.textContent =
            data.mensaje ||
            traducirEstado(
                data.estado
            );


        const total =
            Number(
                data.total || totalArchivo || 0
            );

        const hechos =
            Number(
                data.procesados || 0
            );


        let avance = 0;


        if (total > 0) {

            avance =
                Math.round(
                    (hechos / total) * 100
                );
        }


        if (avance > 100) {
            avance = 100;
        }


        porcentaje.textContent =
            avance + '%';


        barraProgreso.style.width =
            avance + '%';


        procesados.textContent =
            hechos.toLocaleString();


        insertados.textContent =
            Number(
                data.insertados || 0
            ).toLocaleString();


        bloques.textContent =
            Number(
                data.bloque_actual || 0
            ) +
            ' / ' +
            Number(
                data.bloques_totales || 0
            );
    }


    /*
    |--------------------------------------------------------------------------
    | COMPLETADO
    |--------------------------------------------------------------------------
    */

    function mostrarCompletado(
        data
    ) {

        mensajeEstado.textContent =
            'Carga finalizada correctamente.';


        porcentaje.textContent =
            '100%';


        barraProgreso.style.width =
            '100%';


        mensajeCompletado.classList.remove(
            'hidden'
        );


        detalleCompletado.textContent =
            'Se insertaron ' +
            Number(
                data.insertados || 0
            ).toLocaleString() +
            ' registros en subcreditos_general.';
    }


    /*
    |--------------------------------------------------------------------------
    | ERROR
    |--------------------------------------------------------------------------
    */

    function mostrarError(
        mensaje
    ) {

        mensajeError.textContent =
            mensaje;


        mensajeError.classList.remove(
            'hidden'
        );


        mensajeEstado.textContent =
            'La carga terminó con error.';
    }


    /*
    |--------------------------------------------------------------------------
    | TRADUCIR ESTADOS
    |--------------------------------------------------------------------------
    */

    function traducirEstado(
        estado
    ) {

        const estados = {

            'en_cola':
                'Esperando procesamiento...',

            'preparando':
                'Preparando archivo...',

            'limpiando_bd':
                'Limpiando la cartera anterior...',

            'higienizando':
                'Higienizando registros...',

            'insertando':
                'Insertando registros...',

            'validando':
                'Validando la carga...',

            'completado':
                'Carga completada.',

            'error':
                'Error durante la carga.'
        };


        return estados[estado] ||
            'Procesando...';
    }


    /*
    |--------------------------------------------------------------------------
    | ESCAPAR HTML
    |--------------------------------------------------------------------------
    */

    function escapeHtml(
        texto
    ) {

        const div =
            document.createElement(
                'div'
            );

        div.textContent =
            texto;

        return div.innerHTML;
    }

});

</script>

@endsection