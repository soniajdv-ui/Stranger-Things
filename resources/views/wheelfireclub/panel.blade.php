<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wheel Fire Club - Panel & Ruleta</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['resources/css/wheelfireclub.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/main.css') }}">
    <style>
        body {
            margin: 0;
            padding: 0;
            overflow: hidden; /* Evita el scroll */
            background-color: #111;
            color: #fff;
            font-family: sans-serif;
        }
        .layout-container {
            display: flex;
            flex-direction: row;
            justify-content: space-around;
            align-items: center;
            height: 100vh;
            width: 100vw;
            box-sizing: border-box;
            padding: 20px;
        }
        .panel-section {
            flex: 1.5;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }
        .ruleta-section {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            transform: scale(0.85); /* Escala la ruleta para que quepa bien */
            transform-origin: center center;
        }
    </style>
</head>
<body>
    <div class="layout-container">
        <!-- Izquierda: Panel de letras -->
        <main class="panel-section">
            <div class="cabecera">
                <h1 class="titulo-panel" style="margin-bottom: 20px;">{{$title ?? 'Stranger Things'}}</h1>
            </div>

            <div class="panel-container">
                @if(isset($phraseSeleccionada))
                    @foreach(explode(' ', $phraseSeleccionada) as $indice => $palabra)
                    <span class="palabra">
                        @foreach(str_split($palabra) as $letra)
                        <span class="letra oculta" data-letra="{{ strtoupper($letra) }}">
                            <img src="{{ Vite::asset('resources/img/postit.png') }}" class="postit">
                            <div class="letra-texto">{{ $letra }}</div>
                        </span>
                        @endforeach
                    </span>
                    @if($indice < count(explode(' ', $phraseSeleccionada)) - 1)
                    <span class="espacio">&nbsp;&nbsp;&nbsp;</span>
                    @endif
                    @endforeach
                @endif
            </div>
        </main>

        <!-- Derecha: Ruleta -->
        <div class="ruleta-section contenedor-juego">
            <h1 style="text-align:center; margin-top:0; margin-bottom: 15px;">WheelFireClub</h1>
            
            <div class="marco-ruleta">
                <div id="flecha">⬆</div>
                <div id="ruleta">
                    <img src="{{ asset('img/ruleta.png') }}" alt="ruleta" style="max-width: 100%;">
                </div>
            </div>

            <div style="text-align:center; margin-top: 20px;">
                <button id="btnGirar" style="padding: 10px 20px; font-size: 1.2rem; cursor: pointer;">GIRAR</button>
                <a href="{{ route('panel.reset') }}" style="margin-left: 10px;">
                    <button style="padding: 10px 20px; font-size: 1.2rem; cursor: pointer;">Reiniciar Ruleta</button>
                </a>
            </div>  

            <p id="resultado" style="text-align:center; margin-top:15px; font-size:1.2rem;">...</p>
            <p id="temporizador" style="text-align:center; font-weight:700; margin-top:10px; font-size:1.5rem;">Tiempo restante: 02:00</p>
            <div id="efecto-temporizador" class="efecto-temporizador"></div>
        </div>
    </div>

    <script>
    // --- LÓGICA DEL PANEL DE LETRAS ---
    window.manejarLetraSeleccionada = function(letra) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]');
        if (!csrfToken) return;
        
        fetch("/panel/letra", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken.getAttribute('content')
            },
            body: JSON.stringify({ letra: letra })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                revelarLetrasConFlip(letra);
            } else {
                alert('La letra "' + letra + '" no está en la frase.');
            }
        })
        .catch(error => console.error('Error:', error));
    };

    function revelarLetrasConFlip(letra) {
        const letras = document.querySelectorAll(`.letra.oculta[data-letra="${letra.toUpperCase()}"]`);
        letras.forEach((letraElement, index) => {
            setTimeout(() => {
                letraElement.classList.remove('oculta');
                letraElement.classList.add('revelada');
            }, index * 200);
        });
    }

    // --- LÓGICA DE LA RULETA ---
    const ruleta = document.getElementById('ruleta');
    const btnGirar = document.getElementById('btnGirar');
    const displayResultado = document.getElementById('resultado');
    const temporizadorHTML = document.getElementById("temporizador");
    const efectoHTML = document.getElementById("efecto-temporizador");
    const csrf = document.querySelector('meta[name="csrf-token"]').content;

    const TOTAL_SECTORES = 8;
    const GRADOS_POR_SECTOR = 360 / TOTAL_SECTORES;
    let anguloActual = 0;
    let estaGirando = false;

    const opcionesPorSector = [
        "Demogorgon", "Consonante", "Eleven", "Vocal",
        "Vecna", "Consonante", "Demoperro", "Vocal"
    ];

    const efectoMap = {
        "Vocal": 0, "Consonante": 0, "Demoperro": -5, 
        "Demogorgon": -10, "Vecna": -20, "Eleven": 20
    };

    let tiempoActual = 120;
    let temporizadorInterval = null;

    function formatoTiempo(seg){ 
        const m = Math.floor(seg/60); 
        const s = seg%60; 
        return `${m.toString().padStart(2,'0')}:${s.toString().padStart(2,'0')}`; 
    }
    
    temporizadorHTML.textContent = `Tiempo restante: ${formatoTiempo(tiempoActual)}`;

    function iniciarTemporizador(){
        if(!temporizadorInterval){
            temporizadorInterval = setInterval(()=>{
                if(tiempoActual > 0){
                    tiempoActual--;
                    temporizadorHTML.textContent = `Tiempo restante: ${formatoTiempo(tiempoActual)}`;
                }
            }, 1000);
        }
    }

    // Sincronización inicial
    fetch("{{ route('panel.index') }}")
        .then(r => r.json())
        .then(d => {
            if(d.segundos_restantes !== undefined){
                tiempoActual = parseInt(d.segundos_restantes, 10);
                temporizadorHTML.textContent = `Tiempo restante: ${formatoTiempo(tiempoActual)}`;
            }
        })
        .catch(e => console.log("Modo offline o error de red inicial"));

    btnGirar.addEventListener('click', () => {
        if (estaGirando) return;
        estaGirando = true;
        btnGirar.disabled = true;
        displayResultado.textContent = "Girando...";

        iniciarTemporizador();

        const vueltasMinimas = 5;
        const gradosAleatorios = Math.floor(Math.random() * 360);
        const giroTotal = (vueltasMinimas * 360) + gradosAleatorios;

        anguloActual += giroTotal;
        ruleta.style.transform = `rotate(${anguloActual}deg)`;
    });

    ruleta.addEventListener('transitionend', () => {
        estaGirando = false;
        const gradosNorm = anguloActual % 360;
        const posicionFlecha = 180; 
        
        let gradosResult = (360 - gradosNorm + posicionFlecha) % 360;
        const indiceGanador = Math.floor(gradosResult / GRADOS_POR_SECTOR);
        const indiceSeguro = indiceGanador >= 0 ? indiceGanador : 0;

        const opcion = opcionesPorSector[indiceSeguro];
        displayResultado.textContent = `La ruleta ha caído en: ${opcion}`;

        const efectoLocal = efectoMap[opcion] || 0;
        if(efectoLocal !== 0){
            efectoHTML.textContent = efectoLocal > 0 ? `¡${efectoLocal} segundos extras!` : `${efectoLocal} segundos`;
            efectoHTML.className = 'efecto-temporizador';
            
            if(efectoLocal > 0) efectoHTML.classList.add('positivo');
            else {
                if(opcion === 'Vecna') efectoHTML.classList.add('rojo-intenso');
                else if(opcion === 'Demogorgon') efectoHTML.classList.add('rojo-medio');
                else efectoHTML.classList.add('rojo-claro');
            }
            
            setTimeout(()=> { 
                efectoHTML.textContent=''; 
                efectoHTML.className='efecto-temporizador'; 
            }, 2500);
        }

        fetch("{{ route('panel.girar') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf
            },
            body: JSON.stringify({ opcion: opcion })
        })
        .then(resp => resp.ok ? resp.json() : Promise.reject(resp))
        .then(json => {
            if(json.segundos_restantes !== undefined){
                tiempoActual = parseInt(json.segundos_restantes, 10);
                temporizadorHTML.textContent = `Tiempo restante: ${formatoTiempo(tiempoActual)}`;
            }
        })
        .catch(err => console.error('Error:', err))
        .finally(() => {
            btnGirar.disabled = false;
        });
    });
    </script>
</body>
</html>
