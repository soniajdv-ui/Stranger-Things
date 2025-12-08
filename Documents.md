# 📄 Documentación del Proyecto

---

## 💻 PanelController.php

**Descripción General**
[cite_start]Controlador de Laravel encargado de gestionar la lógica principal del juego de adivinanzas[cite: 3, 4]. [cite_start]Maneja las sesiones de jugadores, la ruleta, el temporizador y la verificación de letras[cite: 5].

* [cite_start]**Ubicación**: `App\Http\Controllers\PanelController` [cite: 6, 7]
* [cite_start]**Dependencias**: `App\Models\Phrase`, `App\Models\Player`, `App\Models\Timer`, `Illuminate\Http\Request`, `Illuminate\Support\Facades\Session` [cite: 8, 9, 10, 11, 12, 13]

### Métodos

1.  [cite_start]**index()** [cite: 15]
    * [cite_start]**Descripción**: Inicializa el panel del juego y carga una frase aleatoria[cite: 16].
    * [cite_start]**Lógica**: Verifica la sesión del jugador, obtiene una frase aleatoria (o por defecto "CICLO SIN FIN" si no hay), inicializa variables de sesión, crea un temporizador de 180 segundos si no existe, y retorna la vista `panel.index`[cite: 18, 19, 20, 21, 22, 23].
    * [cite_start]**Retorna**: Vista HTML o redirección a la página de bienvenida[cite: 25].

2.  [cite_start]**temporizador()** [cite: 26]
    * [cite_start]**Descripción**: Retorna el tiempo restante del temporizador actual[cite: 27].
    * [cite_start]**Lógica**: Verifica la sesión, busca el temporizador o crea uno nuevo con 180 segundos si no existe[cite: 29, 30, 31].
    * [cite_start]**Retorna**: JSON con `segundos_restantes` o error 401 si no hay sesión[cite: 32, 34].

3.  [cite_start]**girar(Request $request)** [cite: 35]
    * [cite_start]**Descripción**: Procesa el giro de la ruleta y aplica sus efectos[cite: 36].
    * [cite_start]**Parámetros**: `$request->opcion` (Opción seleccionada de la ruleta)[cite: 37, 38].
    * [cite_start]**Efectos**: **DEMOPERRO** (-5s) [cite: 40][cite_start], **DEMOGORGON** (-10s) [cite: 41][cite_start], **VECNA** (-15s) [cite: 42][cite_start], **ELEVEN** (+20s) [cite: 43][cite_start], **VOCAL** (limita a vocales) [cite: 44][cite_start], **CONSONANTE** (limita a consonantes)[cite: 45].
    * [cite_start]**Lógica**: Valida la sesión, aplica el efecto (tiempo no puede ser negativo), guarda la restricción en sesión (`VOCAL`/`CONSONANTE`) y actualiza el temporizador[cite: 47, 48, 49, 50, 51, 52].
    * [cite_start]**Retorna**: JSON con `segundos_restantes` y `opcion_actual`[cite: 53].

4.  [cite_start]**letra(Request $request)** [cite: 54]
    * [cite_start]**Descripción**: Verifica si una letra existe en la frase y aplica restricciones de la ruleta[cite: 55].
    * [cite_start]**Parámetros**: `$request->letra` (Letra a verificar)[cite: 56, 57].
    * [cite_start]**Lógica**: Convierte a mayúscula, verifica existencia en la frase, y si existe y no ha sido adivinada, la agrega a `letras_adivinadas`[cite: 62, 63, 64].
    * [cite_start]**Retorna**: JSON con `success`, `letra` y `letras_adivinadas`[cite: 66].

5.  [cite_start]**checkLetter(Request $request)** [cite: 67]
    * [cite_start]**Descripción**: Búsqueda avanzada que retorna todas las posiciones de una letra en la frase[cite: 68].
    * [cite_start]**Lógica**: Itera sobre la frase, registra todas las posiciones de la letra[cite: 72, 73, 74].
    * [cite_start]**Retorna**: JSON con `existe`, `posiciones` (array de índices) y `letra`[cite: 76].

6.  [cite_start]**reset()** [cite: 77]
    * [cite_start]**Descripción**: Reinicia el juego limpiando la sesión y el temporizador[cite: 78].
    * [cite_start]**Lógica**: Olvida variables de sesión del juego, restablece el temporizador a 180 segundos y redirige a `/panel`[cite: 80, 81, 82].
    * [cite_start]**Retorna**: Redirección a `/panel`[cite: 84].

### [cite_start]Variables de Sesión Utilizadas [cite: 85]

| Variable | Tipo | Descripción |
| :--- | :--- | :--- |
| **player_id** | Integer | [cite_start]ID único del jugador [cite: 86] |
| **player_name** | String | [cite_start]Nombre del jugador [cite: 86] |
| **frase_actual** | String | [cite_start]Frase a adivinar [cite: 86] |
| **movie_actual** | String | [cite_start]Película de la que proviene la frase [cite: 86] |
| **letras_adivinadas** | Array | [cite_start]Letras que ha adivinado el jugador [cite: 86] |
| **opcion_ruleta_actual** | String | [cite_start]Restricción actual (VOCAL/CONSONANTE) [cite: 86] |

### [cite_start]Flujo del Juego [cite: 87]
1.  [cite_start]Usuario accede a `/panel` → Se ejecuta `index()`[cite: 88].
2.  [cite_start]Se carga una frase aleatoria y se inicia un temporizador de 3 minutos[cite: 89].
3.  [cite_start]Usuario gira la ruleta → Se ejecuta `girar()`[cite: 90].
4.  [cite_start]Se aplican efectos de tiempo o restricciones según el resultado[cite: 91].
5.  [cite_start]Usuario selecciona una letra → Se ejecuta `letra()`[cite: 92].
6.  [cite_start]Se verifica si existe y se actualiza la lista de adivinadas[cite: 93].
7.  [cite_start]Se usa `checkLetter()` para mostrar las posiciones de la letra[cite: 94].
8.  [cite_start]Cuando termina la partida → Se ejecuta `reset()` para jugar de nuevo[cite: 95].

---

## 🧑 PlayerController.php

**Descripción General**
Gestiona el registro, inicio de sesión y cierre de sesión de los jugadores. [cite_start]Es el punto de entrada principal para acceder al sistema[cite: 104, 105].

* [cite_start]**Ubicación**: `app/Http/Controllers/PlayerController.php` [cite: 103, 180]
* [cite_start]**Modelos utilizados**: `Player`, `Score`, `Timer`[cite: 109, 110, 111, 112, 187, 188, 189].

### Métodos

1.  [cite_start]**welcome()** [cite: 114, 191]
    * [cite_start]**Propósito**: Muestra la página de bienvenida o redirige al panel si el usuario ya inició sesión[cite: 115, 192].
    * [cite_start]**Funcionamiento**: Verifica si existe `player_id` en la sesión[cite: 117, 194]. [cite_start]Si existe, redirige al panel; si no, muestra la vista `welcome`[cite: 117, 118, 194, 195].

2.  [cite_start]**login(Request $request)** [cite: 122, 199]
    * [cite_start]**Propósito**: Permite a un jugador existente iniciar sesión con su nombre[cite: 123, 200].
    * [cite_start]**Parámetros**: `name` (obligatorio, máximo 255 caracteres)[cite: 124, 125, 201, 202].
    * [cite_start]**Proceso**: Valida el nombre, busca al jugador[cite: 127, 128, 204, 205]. [cite_start]Si existe, guarda `player_id` y `player_name` en la sesión y redirige al panel[cite: 130, 131, 132, 133, 207, 208, 209, 210]. [cite_start]Si no existe, devuelve error[cite: 129, 206].

3.  [cite_start]**register(Request $request)** [cite: 137, 214]
    * [cite_start]**Propósito**: Crea una nueva cuenta de jugador con configuración inicial[cite: 138, 215].
    * [cite_start]**Parámetros**: `name` (obligatorio, único) e `idavatar`[cite: 139, 140, 141, 216, 217, 218].
    * [cite_start]**Proceso**: Valida nombre único[cite: 143, 220]. [cite_start]Crea el jugador, un registro de puntuación inicial con **0 puntos** [cite: 144, 145, 221, 222][cite_start], y un temporizador inicial con **180 segundos**[cite: 146, 223]. [cite_start]Guarda `player_id` y `player_name` en la sesión y redirige al panel[cite: 147, 148, 149, 150, 224, 225, 226, 227].

4.  [cite_start]**logout()** [cite: 157, 234]
    * [cite_start]**Propósito**: Cierra la sesión del jugador actual[cite: 158, 235].
    * [cite_start]**Funcionamiento**: Elimina `player_id` y `player_name` de la sesión[cite: 160, 161, 162, 237, 238, 239]. [cite_start]Redirige a la página de inicio (`/`)[cite: 163, 165, 240, 242].

### [cite_start]Flujo de Uso Típico [cite: 166, 243]
1.  [cite_start]Usuario visita la página → `welcome()`[cite: 167, 244].
2.  [cite_start]Usuario se registra → `register()` → Panel **O** Usuario inicia sesión → `login()` → Panel[cite: 167, 244].
3.  [cite_start]Usuario cierra sesión → `logout()` → Página de inicio[cite: 168, 245].

---

## 🥇 RankingController.php

**Descripción General**
Gestiona el ranking de jugadores. [cite_start]Obtiene y muestra los **10 mejores jugadores** ordenados por su puntuación[cite: 346, 347].

* [cite_start]**Ubicación**: `app/Http/Controllers/RankingController.php` [cite: 344]
* [cite_start]**Dependencias**: `Illuminate\Support\Facades\DB` [cite: 354]

### Métodos

1.  [cite_start]**index()** [cite: 356]
    * [cite_start]**Propósito**: Obtiene los 10 jugadores con las puntuaciones más altas y los envía a la vista[cite: 357].
    * **Funcionamiento**:
        * [cite_start]Consulta a la base de datos: Hace un `JOIN` entre las tablas `players` y `scores`[cite: 361, 362, 363].
        * [cite_start]Ordenamiento: Ordena por la columna `score` de forma **descendente** (`DESC`)[cite: 365, 366, 367].
        * [cite_start]Limitación: Usa `take(10)` para obtener solo los 10 primeros resultados[cite: 368, 369].
    * [cite_start]**Retorna**: La vista `ranking` con la variable `$topPlayers`[cite: 359, 373, 374].

---

## 🎰 RouletteController.php

**Descripción General**
[cite_start]Gestiona la ruleta del juego: gira para obtener opciones aleatorias (`VOCAL`, `CONSONANTE`, o personajes) y aplica sus efectos sobre el temporizador[cite: 393].

* [cite_start]**Ubicación**: `app/Http/Controllers/RouletteController.php` [cite: 391]
* [cite_start]**Modelos utilizados**: `Player`, `Timer`[cite: 397, 398].

### Métodos

1.  [cite_start]**spin(Request $request)** [cite: 402]
    * [cite_start]**Propósito**: Gira la ruleta y devuelve una opción aleatoria[cite: 403].
    * [cite_start]**Opciones disponibles (8 en total)**: VOCAL (30%), CONSONANTE (30%), VECNA (10%), DEMOGORGON (10%), DEMOPERRO (10%), ELEVEN (10%)[cite: 405, 448, 449, 450, 451].
    * [cite_start]**Funcionamiento**: Define un array con todas las opciones y selecciona una al azar usando `array_rand()`[cite: 407, 408].
    * [cite_start]**Retorna**: JSON con la opción seleccionada (e.g., `{'option': 'VOCAL'}`)[cite: 410, 411].

2.  [cite_start]**apply(Request $request)** [cite: 412]
    * [cite_start]**Propósito**: Aplica los efectos de la opción seleccionada sobre el temporizador del jugador[cite: 413].
    * [cite_start]**Parámetros**: `option` (la opción obtenida en la ruleta)[cite: 414, 415].
    * **Efectos sobre el tiempo**:

| Opción | Efecto | Descripción |
| :--- | :--- | :--- |
| **VECNA** | -15 segundos | [cite_start]Resta 15 segundos (mínimo 0) [cite: 424] |
| **DEMOGORGON** | -10 segundos | [cite_start]Resta 10 segundos (mínimo 0) [cite: 424] |
| **DEMOPERRO** | -5 segundos | [cite_start]Resta 5 segundos (mínimo 0) [cite: 424] |
| **ELEVEN** | +20 segundos | [cite_start]Suma 20 segundos [cite: 424] |
| **VOCAL** | Sin efecto | [cite_start]Solo permite elegir letra [cite: 424] |
| **CONSONANTE** | Sin efecto | [cite_start]Solo permite elegir letra [cite: 424] |

    * [cite_start]**Lógica**: Valida la sesión [cite: 416, 417][cite_start], obtiene el temporizador (creándolo si es necesario con 180 segundos) [cite: 421, 422][cite_start], aplica el efecto (protección con `max(0, ...)` para no ser negativo) [cite: 425, 426][cite_start], guarda los cambios y devuelve la respuesta JSON con la acción a realizar (`pickletter` o `time`)[cite: 433, 435, 437, 439].

---

## 💯 ScoreController.php

**Descripción General**
Gestiona el sistema de puntuación. [cite_start]Permite adivinar letras o resolver frases completas, actualizando la puntuación según los aciertos/errores[cite: 482].

* [cite_start]**Ubicación**: `app/Http/Controllers/ScoreController.php` [cite: 480]
* [cite_start]**Modelos utilizados**: `Player`, `Panel`, `Score`[cite: 486, 487, 488].

### Métodos

1.  [cite_start]**letter(Request $request)** [cite: 490]
    * [cite_start]**Propósito**: Procesa la letra elegida y verifica si aparece en las frases del panel[cite: 491].
    * [cite_start]**Parámetros**: `letter`, `panel_id`, `player_id`[cite: 492, 493, 494, 495].
    * [cite_start]**Puntuación**: **+10 puntos** por cada aparición de la letra[cite: 506, 513].
    * [cite_start]**Lógica**: Recorre cada frase, busca la letra y registra todas las posiciones de coincidencia[cite: 501, 502, 503, 504]. [cite_start]Suma los puntos y actualiza el score[cite: 508, 512].
    * [cite_start]**Penalización por fallo**: **0 puntos** (no resta puntos si no encuentra la letra)[cite: 560].
    * [cite_start]**Retorna**: JSON con las frases, las posiciones de la letra en cada una y la puntuación actualizada[cite: 515, 517].

2.  [cite_start]**guess(Request $request)** [cite: 518]
    * [cite_start]**Propósito**: Procesa un intento de resolver una frase completa[cite: 519].
    * [cite_start]**Parámetros**: `guess` (frase propuesta), `panel_id`, `player_id`[cite: 520, 521, 522, 523].
    * **Puntuación**:
        * [cite_start]**Acierto**: **+100 puntos**[cite: 534, 541].
        * [cite_start]**Fallo**: **-10 puntos** (mínimo 0)[cite: 535, 541].
    * [cite_start]**Lógica**: Compara la propuesta (convertida a mayúsculas y sin espacios al inicio/final) con las frases del panel[cite: 526, 530, 531]. [cite_start]Actualiza la puntuación (usando `max(0, ...)` para evitar negativos)[cite: 536, 543].
    * [cite_start]**Retorna**: JSON con el resultado (`correct` o `wrong`) y la puntuación actualizada[cite: 545, 547].

### [cite_start]Resumen de Puntuación [cite: 555, 556]
| Acción | Puntos |
| :--- | :--- |
| Letra correcta (cada una) | +10 |
| Frase completa correcta | +100 |
| Frase completa incorrecta | -10 |
| Mínimo posible | 0 |

---

## ⏱️ TimerController.php

**Descripción General**
[cite_start]Controlador minimalista enfocado en una única responsabilidad: consultar el tiempo restante de un jugador[cite: 597, 701]. [cite_start]No modifica ni crea datos[cite: 647, 650, 665].

* [cite_start]**Ubicación**: No especificada, pero asociado a una ruta `/api/timer/{player_id}`[cite: 609, 630].
* [cite_start]**Modelo utilizado**: `Player` (con relación `timer`)[cite: 603, 605].

### Métodos

1.  [cite_start]**get($player_id)** [cite: 607]
    * [cite_start]**Propósito**: Obtiene el tiempo restante en segundos del temporizador de un jugador específico[cite: 608].
    * [cite_start]**Parámetros**: `$player_id` (ID del jugador en la URL)[cite: 609, 610].
    * [cite_start]**Funcionamiento**: Busca al jugador por ID usando `findOrFail()`[cite: 613]. [cite_start]Accede al temporizador mediante la relación `player->timer` y obtiene los `seconds`[cite: 616, 617].
    * [cite_start]**Retorna**: JSON con el tiempo restante (e.g., `{"seconds": 165}`)[cite: 619, 621]. [cite_start]Devuelve error **404** si el jugador no existe[cite: 614, 624, 627].

---

## 🔒 CheckPlayerSession Middleware

**Descripción General**
[cite_start]Middleware de seguridad que verifica si el usuario tiene una sesión activa (buscando `player_id` en la sesión) antes de permitir el acceso a rutas protegidas[cite: 705, 706, 775].

* [cite_start]**Ubicación**: `app/Http/Middleware/CheckPlayerSession.php`[cite: 709, 773].

### [cite_start]Método handle() [cite: 715]

* [cite_start]**Propósito**: Verificar que existe un jugador con sesión activa[cite: 716].
* **Funcionamiento**:
    * [cite_start]Verificación: `if (!session()->has('player_id'))`[cite: 725, 788].
    * [cite_start]Si **NO** hay sesión: Redirige a la página principal (`/`)[cite: 729, 791].
    * [cite_start]Si **SÍ** hay sesión: Permite continuar la petición (`return $next($request)`)[cite: 733, 794].

---

## ⚙️ Modelos y Estructura de Datos

### Panel Model
* [cite_start]**Relación**: `phrases()` -> **Uno a muchos** (`hasMany`) con `Phrase`[cite: 839, 840, 841].

### Phrase Model
* [cite_start]**Tabla**: `phrases`[cite: 855].
* [cite_start]**Atributos**: `movie`, `phrase`, `panel_id`[cite: 858].
* [cite_start]**Relación**: `panel()` -> **Muchos a uno** (`belongsTo`) con `Panel`[cite: 869, 870].

### Player Model
* [cite_start]**Atributos**: `name`, `idavatar`[cite: 885].
* **Relaciones**:
    * [cite_start]`score()` -> **Uno a uno** (`hasOne`) con `Score`[cite: 890, 891].
    * [cite_start]`timer()` -> **Uno a uno** (`hasOne`) con `Timer`[cite: 897, 899].

### Score Model
* [cite_start]**Atributos**: `player_id`, `score`[cite: 928].
* [cite_start]**Relación**: `player()` -> **Muchos a uno** (`belongsTo`) con `Player`[cite: 933, 935].

### Timer Model
* [cite_start]**Atributos**: `player_id`, `seconds`[cite: 949].
* [cite_start]**Relación**: `player()` -> **Muchos a uno** (`belongsTo`) con `Player`[cite: 954, 956].

### [cite_start]📊 Diagrama de Relaciones [cite: 1301]
* `users` └── `sessions` (`user_id`)
* [cite_start]`panels` └── `phrases` (`panel_id`) **[CASCADE DELETE]** [cite: 1223]
* `players` ├── `scores` (`player_id`) └── `timers` (`player_id`)
* `roulette`, `cache`, `cache_locks` (tablas independientes)

---

## 🔩 Migraciones de Base de Datos

| Tabla | Columna Clave | Descripción |
| :--- | :--- | :--- |
| **users** | `id`, `email` (unique) | [cite_start]Usuarios del sistema de autenticación de Laravel[cite: 1175, 1177]. |
| **panels** | `id` | [cite_start]Almacena los paneles[cite: 1201, 1203]. |
| **phrases** | `id`, `panel_id` (foreign key) | [cite_start]Frases de películas asociadas a paneles[cite: 1218, 1220]. |
| **players** | `id` | [cite_start]Información de los jugadores[cite: 1238, 1240]. |
| **roulette** | `id` | [cite_start]Opciones disponibles en la ruleta[cite: 1255, 1257]. |
| **scores** | `id`, `player_id` (foreign key) | [cite_start]Puntuaciones de los jugadores[cite: 1272, 1274]. |
| **timers** | `id`, `player_id` (foreign key) | [cite_start]Temporizadores asociados a jugadores[cite: 1289, 1291]. |

---

## 🗺️ Rutas Web (routes/web.php)

| Ruta | Método | Controlador@Método | Nombre | Descripción |
| :--- | :--- | :--- | :--- | :--- |
| `/` | GET | `PlayerController@welcome` | `welcome` | [cite_start]Página de bienvenida[cite: 1311]. |
| `/login` | POST | `PlayerController@login` | `player.login` | [cite_start]Inicio de sesión[cite: 1316, 1318]. |
| `/register` | POST | `PlayerController@register` | `player.register` | [cite_start]Registro de jugador[cite: 1319, 1321]. |
| `/logout` | GET | `PlayerController@logout` | `player.logout` | [cite_start]Cierre de sesión[cite: 1322, 1324]. |
| `/ranking` | GET | `RankingController@index` | `ranking.index` | [cite_start]Visualización del ranking[cite: 1326, 1328]. |
| `/panel` | GET | `PanelController@index` | `panel.index` | [cite_start]Página principal del juego[cite: 1331, 1333]. |
| `/panel/girar` | POST | `PanelController@girar` | `panel.girar` | [cite_start]Acción de girar la ruleta[cite: 1337, 1339]. |
| `/panel/letra` | POST | `PanelController@letra` | `panel.letra` | [cite_start]Envío de letra[cite: 1340, 1342]. |
| `/ruleta/girar` | POST | `RouletteController@spin` | `ruleta.spin` | [cite_start]Girar la ruleta (API)[cite: 1350, 1352]. |
| `/ruleta/aplicar` | POST | `RouletteController@apply` | `ruleta.apply` | [cite_start]Aplicar resultado (API)[cite: 1353, 1355]. |
| `/puntuacion/letra` | POST | `ScoreController@letter` | `puntuacion.letra` | [cite_start]Puntuación por letra (API)[cite: 1357, 1359]. |
| `/puntuacion/adivinar` | POST | `ScoreController@guess` | `puntuacion.guess` | [cite_start]Puntuación por adivinanza (API)[cite: 1360, 1362]. |

---

## 🎨 Frontend y Experiencia de Usuario

### [cite_start]🎬 Página de Bienvenida: `welcome.blade.php` [cite: 1383]

* [cite_start]**Estructura**: Usa un contenedor principal (`.scene-container`) con dos capas superpuestas: el **Mundo Real** (`#mundo-real`) [cite: 1394] [cite_start]y el **Upside Down** (`#upside-down`)[cite: 1399].
* [cite_start]**Efecto Visual**: La **Grieta** (`#crack`) [cite: 1406, 1485] [cite_start]se abre animando la propiedad **`clip-path: polygon(...)`** [cite: 1408, 1501] [cite_start]con CSS cuando se añade la clase `.open`[cite: 1413, 1506].
* [cite_start]**Avatar Selector**: Usa Javascript para cambiar la posición vertical (`translateY`) de una lista de imágenes de avatar y actualiza un campo oculto con el `idavatar`[cite: 1416, 1417, 1418].
* [cite_start]**Tipografía**: El texto usa efectos CSS de **`-webkit-text-stroke`** (contorno) y **`text-shadow`** (efecto neón)[cite: 1519, 1521].

### [cite_start]🕹️ Panel de Juego: `panel/index.blade.php` [cite: 1419]

* [cite_start]**Diseño**: Usa **CSS Grid** [cite: 1423] [cite_start]con `grid-template-columns: 200px 1fr 200px` [cite: 1545] para dividir la pantalla en 3 zonas:
    1.  [cite_start]**Zona Izquierda**: Teclado virtual (botones generados con `@foreach`)[cite: 1424, 1425].
    2.  [cite_start]**Zona Central**: Panel de frases (cajitas `<div>` reveladas por Javascript) y la Ruleta[cite: 1428, 1429].
    3.  [cite_start]**Zona Derecha**: Temporizador y botones de control[cite: 1431, 1432].
* [cite_start]**Comunicación**: Usa **AJAX** (tecnología `fetch`) para comunicarse con el servidor sin recargar la página[cite: 1436, 1437].
* **Física de la Ruleta**:
    * [cite_start]El giro es una animación **CSS `transform: rotate(...)`**[cite: 1430].
    * [cite_start]Utiliza una función de aceleración **`cubic-bezier`** [cite: 1581] [cite_start]para simular un arranque rápido y una desaceleración suave por fricción[cite: 1582, 1583, 1584].
* **Feedback Visual**:
    * [cite_start]**Teclas Sugeridas**: La animación CSS `@keyframes smoothPulseGold` [cite: 1588] [cite_start]hace que las teclas elegibles brillen[cite: 1595, 1597].
    * [cite_start]**Temporizador en Peligro**: Se activa la clase `.danger` con la animación `@keyframes blink` [cite: 1601] [cite_start]para parpadear en rojo y generar urgencia[cite: 1603, 1605].
    * [cite_start]**Revelación de Letra**: Se cambia el color de `transparent` a `#fff` y se aplica un `transform: scale(1.05)` (efecto "Pop") al revelar una letra[cite: 1613, 1616, 1619, 1623].
