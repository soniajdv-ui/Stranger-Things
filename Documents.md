# Documentación del Proyecto
## PanelController.php
### Descripción General
Controlador de Laravel encargado de gestionar la lógica principal del juego de adivinanzas. Maneja las sesiones de jugadores, la ruleta, el temporizador y la verificación de letras.
### Ubicación
`App\Http\Controllers\PanelController`
### Dependencias
- `App\Models\Phrase` - Modelo para las frases del juego
- `App\Models\Player` - Modelo para los jugadores
- `App\Models\Timer` - Modelo para gestionar temporizadores
- `Illuminate\Http\Request` - Manejo de peticiones HTTP
- `Illuminate\Support\Facades\Session` - Gestión de sesiones

## Métodos
### 1. `index()`
**Descripción:** Inicializa el panel del juego y carga una frase aleatoria.
**Lógica:**
- Verifica que el jugador haya iniciado sesión
- Obtiene una frase aleatoria de la base de datos
- Si no hay frases, utiliza una frase por defecto ("CICLO SIN FIN" de "EL REY LEÓN")
- Inicializa la sesión del juego con las variables necesarias
- Crea un temporizador de 180 segundos (3 minutos) si no existe
- Retorna la vista `panel.index` con los datos de la frase
**Parámetros:** Ninguno
**Retorna:** Vista HTML o redirección a la página de bienvenida

### 2. `temporizador()`
**Descripción:** Retorna el tiempo restante del temporizador actual.
**Lógica:**
- Verifica que exista una sesión de jugador
- Busca el temporizador asociado al jugador
- Si no existe, crea uno nuevo con 180 segundos
- Retorna los segundos restantes en formato JSON
**Parámetros:** Ninguno
**Retorna:** JSON con `segundos_restantes` o error 401 si no hay sesión

### 3. `girar(Request $request)`
**Descripción:** Procesa el giro de la ruleta y aplica sus efectos.
**Parámetros:**
- `$request->opcion` - Opción seleccionada de la ruleta
**Efectos de la ruleta:**
- `DEMOPERRO` - Resta 5 segundos
- `DEMOGORGON` - Resta 10 segundos
- `VECNA` - Resta 15 segundos
- `ELEVEN` - Suma 20 segundos
- `VOCAL` - Limita las letras a vocales únicamente
- `CONSONANTE` - Limita las letras a consonantes únicamente
**Lógica:**
- Valida la sesión del jugador
- Obtiene o crea el temporizador
- Aplica los efectos según la opción seleccionada
- El tiempo no puede ser negativo (mínimo 0)
- Guarda la opción actual en la sesión si es VOCAL o CONSONANTE
- Actualiza el temporizador en la base de datos
**Retorna:** JSON con `segundos_restantes` y `opcion_actual`

### 4. `letra(Request $request)`
**Descripción:** Verifica si una letra existe en la frase y aplica restricciones de la ruleta.
**Parámetros:**
- `$request->letra` - Letra a verificar
**Validaciones:**
- Si la ruleta está en modo VOCAL, solo acepta vocales (A, E, I, O, U)
- Si la ruleta está en modo CONSONANTE, rechaza vocales
**Lógica:**
- Convierte la letra a mayúscula
- Verifica si existe en la frase actual
- Si existe y no ha sido adivinada, se agrega a la lista de letras adivinadas
- Retorna el resultado en JSON
**Retorna:** JSON con `success`, `letra` y `letras_adivinadas`

### 5. `checkLetter(Request $request)`
**Descripción:** Búsqueda avanzada que retorna todas las posiciones de una letra en la frase.
**Parámetros:**
- `$request->letra` - Letra a buscar
**Lógica:**
- Convierte la letra y frase a mayúscula
- Itera sobre cada carácter de la frase
- Registra todas las posiciones donde aparece la letra
- Retorna un array con las posiciones encontradas
**Retorna:** JSON con `existe`, `posiciones` (array de índices) y `letra`

### 6. `reset()`
**Descripción:** Reinicia el juego limpiando la sesión y el temporizador.
**Lógica:**
- Olvida todas las variables de sesión del juego
- Restablece el temporizador a 180 segundos
- Redirige a `/panel` para comenzar una nueva partida
**Parámetros:** Ninguno
**Retorna:** Redirección a `/panel`

## Variables de Sesión Utilizadas
| Variable | Tipo | Descripción |
|----------|------|-------------|
| `player_id` | Integer | ID único del jugador |
| `player_name` | String | Nombre del jugador |
| `frase_actual` | String | Frase a adivinar |
| `movie_actual` | String | Película de la que proviene la frase |
| `letras_adivinadas` | Array | Letras que ha adivinado el jugador |
| `opcion_ruleta_actual` | String | Restricción actual (VOCAL/CONSONANTE) |
## Flujo del Juego
1. Usuario accede a `/panel` → Se ejecuta `index()`
2. Se carga una frase aleatoria y se inicia un temporizador de 3 minutos
3. Usuario gira la ruleta → Se ejecuta `girar()`
4. Según el resultado, se aplican efectos de tiempo o restricciones
5. Usuario selecciona una letra → Se ejecuta `letra()`
6. Se verifica si existe y se actualiza la lista de adivinadas
7. Se usa `checkLetter()` para mostrar las posiciones de la letra
8. Cuando termina la partida → Se ejecuta `reset()` para jugar de nuevo

## Notas Técnicas
- El temporizador se decrementa automáticamente en el frontend
- Las frases se almacenan en la base de datos (tabla `phrases`)
- Cada jugador tiene su propia sesión independiente
- El tiempo mínimo es 0 segundos (no puede ser negativo)
- La validación de vocales/consonantes es case-insensitive (se convierte a mayúscula)

# Documentación del PlayerController
**ubicación del archivo:** app/Http/Controllers/PlayerController.php

## Descripción General
Este controlador gestiona todo lo relacionado con los jugadores en la aplicación: registro, inicio de sesión y cierre de sesión. Es el punto de entrada principal para que los usuarios accedan al sistema.

## Estructura del Archivo
**Namespace:** `App\Http\Controllers`

**Modelos utilizados:**
- `Player` - Representa a los jugadores
- `Score` - Gestiona las puntuaciones
- `Timer` - Controla el temporizador de cada jugador

## Métodos del Controlador
### 1. `welcome()`
**Propósito:** Muestra la página de bienvenida o redirige al panel si el usuario ya inició sesión.

**Funcionamiento:**
1. Verifica si existe 'player_id' en la sesión
2. Si existe → redirige al panel del jugador
3. Si no existe → muestra la vista de bienvenida

**Retorna:**
- Redirección a `panel.index` (si hay sesión activa)
- Vista `welcome` (si no hay sesión)

### 2. `login(Request $request)`
**Propósito:** Permite a un jugador existente iniciar sesión con su nombre.

**Parámetros requeridos:**
- `name` (texto, máximo 255 caracteres, obligatorio)

**Proceso paso a paso:**
1. Valida que el nombre sea correcto
2. Busca al jugador en la base de datos por su nombre
3. Si no existe, devuelve error "Jugador no encontrado"
4. Si existe, guarda en la sesión:
   - `player_id` - ID del jugador
   - `player_name` - Nombre del jugador
5. Redirige al panel del jugador

**Retorna:**
- Redirección al panel (si login exitoso)
- Mensaje de error (si el jugador no existe)

### 3. `register(Request $request)`
**Propósito:** Crea una nueva cuenta de jugador con configuración inicial.

**Parámetros requeridos:**
- `name` (texto, máximo 255 caracteres, único, obligatorio)
- `idavatar` (ID del avatar seleccionado)

**Proceso paso a paso:**
1. Valida que el nombre sea único (no puede repetirse)
2. Crea el jugador en la tabla `players`
3. Crea un registro de puntuación inicial con **0 puntos**
4. Crea un temporizador inicial con **180 segundos** (3 minutos)
5. Guarda la información en la sesión:
   - `player_id`
   - `player_name`
6. Redirige al panel del jugador

**Configuración inicial automática:**
- Puntuación: `0`
- Tiempo: `180 segundos`

**Retorna:**
- Redirección al panel (registro exitoso)
- Error de validación (si el nombre ya existe)

### 4. `logout()`
**Propósito:** Cierra la sesión del jugador actual.

**Funcionamiento:**
1. Elimina de la sesión:
   - `player_id`
   - `player_name`
2. Redirige a la página de inicio

**Retorna:**
- Redirección a la raíz del sitio (`/`)

## Flujo de Uso Típico
1. Usuario visita la página → `welcome()`
2. Usuario se registra → `register()` → Panel O Usuario inicia sesión → `login()` → Panel
3. Usuario cierra sesión → `logout()` → Página de inicio

## Notas Importantes
- **Seguridad:** El sistema usa sesiones de Laravel para mantener al usuario autenticado
- **Sin contraseña:** El login solo requiere el nombre (considera agregar seguridad adicional para producción)
- **Registro único:** Cada nombre de jugador debe ser único en el sistema
- **Inicialización automática:** Al registrarse, se crean automáticamente el score y el timer

## Dependencias
Este controlador depende de:
- Sistema de sesiones de Laravel
- Migraciones de las tablas: `players`, `scores`, `timers`
- Vistas: `welcome` y rutas hacia `panel.index`
# Documentación del PlayerController
**ubicación del archivo:** app/Http/Controllers/PlayerController.php

## Descripción General
Este controlador gestiona todo lo relacionado con los jugadores en la aplicación: registro, inicio de sesión y cierre de sesión. Es el punto de entrada principal para que los usuarios accedan al sistema.

## Estructura del Archivo
**Namespace:** `App\Http\Controllers`

**Modelos utilizados:**
- `Player` - Representa a los jugadores
- `Score` - Gestiona las puntuaciones
- `Timer` - Controla el temporizador de cada jugador

## Métodos del Controlador
### 1. `welcome()`
**Propósito:** Muestra la página de bienvenida o redirige al panel si el usuario ya inició sesión.

**Funcionamiento:**
1. Verifica si existe 'player_id' en la sesión
2. Si existe → redirige al panel del jugador
3. Si no existe → muestra la vista de bienvenida

**Retorna:**
- Redirección a `panel.index` (si hay sesión activa)
- Vista `welcome` (si no hay sesión)

### 2. `login(Request $request)`
**Propósito:** Permite a un jugador existente iniciar sesión con su nombre.

**Parámetros requeridos:**
- `name` (texto, máximo 255 caracteres, obligatorio)

**Proceso paso a paso:**
1. Valida que el nombre sea correcto
2. Busca al jugador en la base de datos por su nombre
3. Si no existe, devuelve error "Jugador no encontrado"
4. Si existe, guarda en la sesión:
   - `player_id` - ID del jugador
   - `player_name` - Nombre del jugador
5. Redirige al panel del jugador

**Retorna:**
- Redirección al panel (si login exitoso)
- Mensaje de error (si el jugador no existe)

### 3. `register(Request $request)`
**Propósito:** Crea una nueva cuenta de jugador con configuración inicial.

**Parámetros requeridos:**
- `name` (texto, máximo 255 caracteres, único, obligatorio)
- `idavatar` (ID del avatar seleccionado)

**Proceso paso a paso:**
1. Valida que el nombre sea único (no puede repetirse)
2. Crea el jugador en la tabla `players`
3. Crea un registro de puntuación inicial con **0 puntos**
4. Crea un temporizador inicial con **180 segundos** (3 minutos)
5. Guarda la información en la sesión:
   - `player_id`
   - `player_name`
6. Redirige al panel del jugador

**Configuración inicial automática:**
- Puntuación: `0`
- Tiempo: `180 segundos`

**Retorna:**
- Redirección al panel (registro exitoso)
- Error de validación (si el nombre ya existe)

### 4. `logout()`
**Propósito:** Cierra la sesión del jugador actual.

**Funcionamiento:**
1. Elimina de la sesión:
   - `player_id`
   - `player_name`
2. Redirige a la página de inicio

**Retorna:**
- Redirección a la raíz del sitio (`/`)

## Flujo de Uso Típico
1. Usuario visita la página → `welcome()`
2. Usuario se registra → `register()` → Panel O Usuario inicia sesión → `login()` → Panel
3. Usuario cierra sesión → `logout()` → Página de inicio

## Notas Importantes
- **Seguridad:** El sistema usa sesiones de Laravel para mantener al usuario autenticado
- **Sin contraseña:** El login solo requiere el nombre (considera agregar seguridad adicional para producción)
- **Registro único:** Cada nombre de jugador debe ser único en el sistema
- **Inicialización automática:** Al registrarse, se crean automáticamente el score y el timer
  ## Dependencias
Este controlador depende de:
- Sistema de sesiones de Laravel
- Migraciones de las tablas: `players`, `scores`, `timers`
- Vistas: `welcome` y rutas hacia `panel.index`

# Documentación del ProfileController
**ubicación del archivo:** app/Http/Controllers/ProfileController.php

## Descripción General
Este controlador gestiona el perfil de usuario: permite ver, editar y eliminar la cuenta del usuario autenticado. Es parte del sistema de autenticación estándar de Laravel.

## Estructura del Archivo
**Namespace:** `App\Http\Controllers`

**Clases y servicios utilizados:**
- `ProfileUpdateRequest` - Validación personalizada para actualizar el perfil
- `Auth` - Facade para gestionar la autenticación
- `Redirect` - Facade para redirecciones

## Métodos del Controlador
### 1. `edit(Request $request): View`
**Propósito:** Muestra el formulario de edición del perfil del usuario.

**Funcionamiento:**
1. Obtiene el usuario autenticado desde la petición
2. Pasa los datos del usuario a la vista
3. Muestra el formulario de edición

**Parámetros enviados a la vista:**
- `user` - Objeto del usuario autenticado actual

**Retorna:**
- Vista `profile.edit` con los datos del usuario

### 2. `update(ProfileUpdateRequest $request): RedirectResponse`
**Propósito:** Actualiza la información del perfil del usuario.

**Validación:**
- Utiliza `ProfileUpdateRequest` para validar los datos automáticamente

**Proceso paso a paso:**
1. Toma los datos validados y los asigna al usuario
2. **Verificación de email:**
   - Si el email cambió → marca `email_verified_at` como `null`
   - Esto requiere que el usuario verifique el nuevo email
3. Guarda los cambios en la base de datos
4. Redirige al formulario de edición con mensaje de éxito

**Comportamiento especial:**
- `isDirty('email')` detecta si el email fue modificado
- Al cambiar el email, se invalida la verificación anterior

**Retorna:**
- Redirección a `profile.edit` con status `profile-updated`

### 3. `destroy(Request $request): RedirectResponse`
**Propósito:** Elimina permanentemente la cuenta del usuario.

**Validación requerida:**
- `password` - Contraseña actual (obligatoria para confirmar la acción)
- Usa el bag `userDeletion` para agrupar los errores

**Proceso paso a paso:**
1. Valida que la contraseña sea correcta
2. Guarda referencia al usuario actual
3. Cierra la sesión del usuario (`Auth::logout()`)
4. Elimina el usuario de la base de datos
5. Invalida la sesión actual (seguridad)
6. Regenera el token CSRF (previene ataques)
7. Redirige a la página de inicio

**Medidas de seguridad:**
- Requiere contraseña para confirmar
- Cierra sesión antes de eliminar
- Invalida sesión completa
- Regenera token CSRF

**Retorna:**
- Redirección a la raíz del sitio (`/`)

## Flujo de Uso Típico
1. Usuario accede a su perfil → `edit()`
2. Usuario modifica sus datos → `update()` → Confirmación de actualización
3. Usuario decide eliminar cuenta → `destroy()` → Página de inicio

## Notas Importantes
### Seguridad
- **Verificación de email:** Al cambiar el email, se requiere nueva verificación
- **Confirmación por contraseña:** Eliminar cuenta requiere contraseña actual
- **Invalidación de sesión:** Al eliminar cuenta, se destruye toda la sesión

### Gestión de Email
- Si cambias el email, pierdes la verificación
- Debes volver a verificar el nuevo email
- Esto previene cambios no autorizados de email

### Eliminación de Cuenta
- Es una acción **irreversible**
- Cierra automáticamente la sesión
- Elimina todos los datos del usuario
- Usa `validateWithBag('userDeletion')` para agrupar errores específicos

## Dependencias
Este controlador depende de:
- Sistema de autenticación de Laravel (`Auth`)
- Tabla `users` en la base de datos
- `ProfileUpdateRequest` para validación personalizada
- Vistas: `profile.edit`
- Middleware de autenticación (debe estar aplicado en las rutas)

## Diferencias con PlayerController
**PlayerController:**
- Usa sesiones manuales
- - No requiere contraseña
- Login por nombre únicamente

**ProfileController:**
- Usa sistema de autenticación completo de Laravel
- Requiere contraseña para acciones críticas
- Gestión completa de usuarios con email verificado

# Documentación del RankingController
**ubicación del archivo:** app/Http/Controllers/RankingController.php

## Descripción General
Este controlador se encarga de gestionar el ranking de jugadores en la aplicación. Su función principal es obtener y mostrar los 10 mejores jugadores ordenados por su puntuación.

## Namespace y Dependencias
namespace App\Http\Controllers;
- El controlador está ubicado en el namespace estándar de controladores de Laravel.

### Clases Importadas
- `Illuminate\Http\Request`: Para manejar las peticiones HTTP (aunque no se usa en este controlador actualmente)
- `App\Http\Controllers\Controller`: Clase base de los controladores
- `Illuminate\Support\Facades\DB`: Fachada para realizar consultas a la base de datos

## Clase RankingController
### Método: `index()`
**Propósito:** Obtiene los 10 jugadores con las puntuaciones más altas y los envía a la vista.

**Ruta sugerida:** Típicamente se accede mediante una ruta GET como `/ranking`

**Retorno:** Devuelve una vista llamada `ranking` con los datos de los mejores jugadores.

#### Funcionamiento Paso a Paso
1. **Consulta a la base de datos:**
   - Se conecta a la tabla `players` (jugadores)
   - Hace un JOIN con la tabla `scores` (puntuaciones) usando el campo `player_id`
   - Selecciona tres campos: `id` del jugador, `name` (nombre) y `score` (puntuación)
2. **Ordenamiento:**
   - Ordena los resultados por la columna `score` de forma descendente (de mayor a menor)
   - `DESC` significa que las puntuaciones más altas aparecen primero
3. **Limitación:**
   - Usa `take(10)` para obtener solo los 10 primeros resultados
4. **Ejecución:**
   - `get()` ejecuta la consulta y devuelve los resultados
5. **Retorno de vista:**
   - Envía los datos a la vista `ranking.blade.php`
   - La variable `$topPlayers` estará disponible en la vista con los 10 mejores jugadores

#### Estructura de Datos Retornada
La variable `$topPlayers` contiene una colección con esta estructura:

```json
[
    {
        "id": 1,
        "name": "Juan Pérez",
        "score": 9500
    },
    {
        "id": 2,
        "name": "María García",
        "score": 8750
    },
    ...
]
## Tablas de Base de Datos Involucradas
### Tabla `players`
- `id`: Identificador único del jugador
- `name`: Nombre del jugador

### Tabla `scores`
- `player_id`: Relación con el jugador
- `score`: Puntuación del jugador

## Ejemplo de Uso
En tu archivo de rutas (`web.php`):
```php
Route::get('/ranking', [RankingController::class, 'index']);
En la vista ranking.blade.php:
@foreach($topPlayers as $player)
    <li>{{ $player->name }}: {{ $player->score }} puntos</li>
@endforeach
Documentación del RouletteController
ubicación del archivo: app/Http/Controllers/RouletteController.php

Descripción General
Este controlador gestiona la ruleta del juego, que permite a los jugadores girar una ruleta para obtener opciones aleatorias (vocales, consonantes o personajes especiales) y aplicar sus efectos sobre el temporizador del jugador.

Estructura del Archivo
Namespace: App\Http\Controllers

Modelos utilizados:

Player - Representa a los jugadores

Timer - Gestiona el temporizador de cada jugador

Servicios utilizados:

Session - Para acceder a la sesión del jugador

Métodos del Controlador
1. spin(Request $request)
Propósito: Gira la ruleta y devuelve una opción aleatoria.

Opciones disponibles en la ruleta:

VOCAL (3 veces - 30% probabilidad)

CONSONANTE (3 veces - 30% probabilidad)

VECNA (1 vez - 10% probabilidad)

DEMOGORGON (1 vez - 10% probabilidad)

DEMOPERRO (1 vez - 10% probabilidad)

ELEVEN (1 vez - 10% probabilidad)

Funcionamiento:

Define un array con todas las opciones posibles

Selecciona una opción al azar usando array_rand()

Devuelve la opción seleccionada en formato JSON

Retorna:

JSON: {'option': 'VOCAL'} (o cualquier otra opción)

2. apply(Request $request)
Propósito: Aplica los efectos de la opción seleccionada en la ruleta sobre el temporizador del jugador.

Parámetros requeridos:

option - La opción obtenida en la ruleta (en el body de la petición)

Validaciones iniciales:

Verifica que exista player_id en la sesión

Si no existe → Error 401: "No hay sesión"

Busca al jugador en la base de datos

Si no existe → Error 404: "Jugador no encontrado"

Verifica si el jugador tiene un timer

Si no existe → Crea uno nuevo con 180 segundos

Efectos sobre el tiempo según la opción:

Opción	Efecto	Descripción
VECNA	-15 segundos	Resta 15 segundos (mínimo 0)
DEMOGORGON	-10 segundos	Resta 10 segundos (mínimo 0)
DEMOPERRO	-5 segundos	Resta 5 segundos (mínimo 0)
ELEVEN	+20 segundos	Suma 20 segundos
VOCAL	Sin efecto	Solo permite elegir letra
CONSONANTE	Sin efecto	Solo permite elegir letra
Protección contra tiempo negativo:

La función max(0, $timer->seconds - X) asegura que el tiempo nunca sea menor a 0

Proceso paso a paso:

Obtiene el ID del jugador desde la sesión

Valida que el jugador existe

Obtiene o crea el temporizador

Convierte la opción a mayúsculas

Aplica el efecto correspondiente según el switch

Guarda los cambios en la base de datos

Devuelve respuesta JSON con la acción a realizar

Respuesta JSON:
{
  "action": "pickletter",  // o "time"
  "type": "VOCAL",         // o la opción que salió
  "seconds": 165           // tiempo actualizado
}
Tipos de acción:

pickletter - Si salió VOCAL o CONSONANTE (el jugador debe elegir una letra)

time - Si salió un personaje (solo afecta el tiempo)
**Retorna:**
- JSON con: acción, tipo de opción y segundos actuales
- Error 401 si no hay sesión
- Error 404 si el jugador no existe

## Flujo de Uso Típico
1. Usuario gira la ruleta → `spin()` → Devuelve opción aleatoria
2. Frontend envía la opción → `apply()` → Aplica efectos
3. Si es VOCAL/CONSONANTE → Jugador elige letra
4. Si es personaje → Solo se modifica el tiempo

## Notas Importantes
### Probabilidades de la Ruleta
- **60%** - Opciones positivas (VOCAL o CONSONANTE para elegir letras)
- **30%** - Opciones negativas (VECNA, DEMOGORGON, DEMOPERRO)
- **10%** - Opción muy positiva (ELEVEN - suma tiempo)

### Gestión del Tiempo
- **Mínimo:** 0 segundos (nunca puede ser negativo)
- **Tiempo inicial:** 180 segundos (3 minutos)
- **Sin máximo:** ELEVEN puede sumar tiempo indefinidamente

### Seguridad
- Requiere sesión activa del jugador
- Verifica la existencia del jugador en cada operación
- Crea automáticamente el timer si no existe

### Personajes de Stranger Things
Los nombres hacen referencia a la serie:
- **VECNA** - Villano principal (efecto muy negativo)
- **DEMOGORGON** - Monstruo (efecto negativo medio)
- **DEMOPERRO** - Criatura menor (efecto negativo leve)
- **ELEVEN** - Heroína (efecto positivo)

## Dependencias
Este controlador depende de:
- Sistema de sesiones de Laravel
- Tabla `players` en la base de datos
- Tabla `timers` en la base de datos
- Relación `player->timer` definida en el modelo Player
- Peticiones AJAX desde el frontend

## Posibles Mejoras
1. **Validar el parámetro `option`** en el método `apply()`
2. **Registrar historial** de giros para estadísticas
3. **Límite de giros** por partida o por tiempo
4. **Efectos combinados** si salen varias opciones seguidas
5. **Animaciones** coordinadas entre frontend y backend

# Documentación del ScoreController
**ubicación del archivo:** app/Http/Controllers/ScoreController.php

## Descripción General
Este controlador gestiona el sistema de puntuación del juego. Permite a los jugadores adivinar letras individuales o intentar resolver frases completas, actualizando su puntuación según los aciertos o errores.

## Estructura del Archivo
**Namespace:** `App\Http\Controllers`

**Modelos utilizados:**
- `Player` - Representa a los jugadores
- `Panel` - Contiene los paneles del juego
- `Score` - Gestiona la puntuación de cada jugador (accedido a través de la relación `player->score`)

## Métodos del Controlador
### 1. `letter(Request $request)`
**Propósito:** Procesa la letra elegida por el jugador y verifica si aparece en alguna de las frases del panel.

**Parámetros requeridos:**
- `letter` - Letra seleccionada por el jugador
- `panel_id` - ID del panel actual
- `player_id` - ID del jugador

**Funcionamiento paso a paso:**
1. **Preparación:**
   - Convierte la letra a mayúsculas
   - Carga el panel con todas sus frases relacionadas
   - Busca al jugador en la base de datos
2. **Búsqueda de coincidencias:**
   - Recorre cada frase del panel
   - Busca la letra en cada posición de la frase
   - Guarda todas las posiciones donde aparece
3. **Cálculo de puntuación:**
   - Por cada letra encontrada: **+10 puntos**
   - Ejemplo: Si la letra 'A' aparece 3 veces → +30 puntos
   - Solo suma puntos si encuentra al menos una coincidencia
4. **Construcción de respuesta:**
   - Crea un array con cada frase y sus posiciones de coincidencia
   - Incluye la puntuación actualizada

**Sistema de puntuación:**
Letra encontrada = +10 puntos por cada aparición
Ejemplo:
- "HOLA MUNDO" con letra 'O' → 2 apariciones → +20 puntos
- "STRANGER THINGS" con letra 'N' → 2 apariciones → +20 puntos

**Estructura de respuesta JSON:**
```json
{
  "found": [
    {
      "phrase": "HOLA MUNDO",
      "positions": [1, 6]
    },
    {
      "phrase": "SEGUNDA FRASE",
      "positions": []
    }
  ],
  "score": 150
}
Retorna:

JSON con todas las frases, posiciones encontradas y puntuación total
### 2. `guess(Request $request)`
**Propósito:** Procesa un intento de resolver una frase completa y actualiza la puntuación según sea correcto o incorrecto.

**Parámetros requeridos:**
- `guess` - Frase completa propuesta por el jugador
- `panel_id` - ID del panel actual
- `player_id` - ID del jugador

**Funcionamiento paso a paso:**
1. **Preparación:**
   - Convierte la frase propuesta a mayúsculas
   - Carga el panel con todas sus frases
   - Busca al jugador
2. **Verificación:**
   - Recorre todas las frases del panel
   - Compara la propuesta con cada frase (usando `trim()` para eliminar espacios)
   - Si encuentra coincidencia exacta, marca como correcto
3. **Actualización de puntuación:**
   - **Si es correcto:** +100 puntos
   - **Si es incorrecto:** -10 puntos (mínimo 0)
   - Usa `max(0, ...)` para evitar puntuaciones negativas
4. **Guardado y respuesta:**
   - Guarda la puntuación actualizada
   - Devuelve el resultado y la puntuación actual

**Sistema de puntuación:**
Acierto completo = +100 puntos
Fallo = -10 puntos (nunca baja de 0)

**Protección contra puntuación negativa:**
- `max(0, $player->score->score - 10)` asegura que nunca sea menor a 0

**Estructura de respuesta JSON:**
```json
{
  "result": "correct",  // o "wrong"
  "score": 250
}
**Retorna:**
- JSON con el resultado ('correct' o 'wrong') y puntuación actualizada

## Comparación de Métodos
| Aspecto | `letter()` | `guess()` |
|---------|------------|-----------|
| **Acción** | Adivinar letra | Resolver frase completa |
| **Puntos por acierto** | +10 por letra | +100 por frase |
| **Puntos por fallo** | 0 (sin penalización) | -10 |
| **Búsqueda** | Posición por posición | Comparación exacta |
| **Respuesta** | Array de posiciones | Correcto/Incorrecto |

## Flujo de Uso Típico
**ESCENARIO 1: Adivinar letra**
1. Jugador selecciona letra 'A' → `letter()`
2. Sistema busca 'A' en todas las frases
3. Encuentra 3 apariciones → +30 puntos
4. Devuelve posiciones y puntuación

**ESCENARIO 2: Resolver frase**
1. Jugador propone "STRANGER THINGS" → `guess()`
2. Sistema compara con frases del panel
3. Si coincide → +100 puntos
4. Si falla → -10 puntos
5. Devuelve resultado y puntuación

## Notas Importantes
### Sistema de Puntuación Completo
Acción | Puntos
------|-------
Letra correcta (cada una) | +10
Frase completa correcta | +100
Frase completa incorrecta | -10
Mínimo posible | 0

### Búsqueda de Letras
- **Case-insensitive:** Convierte todo a mayúsculas
- **Posicional:** Guarda la posición exacta de cada letra
- **Sin penalización:** No resta puntos si no encuentra la letra

### Resolución de Frases
- **Coincidencia exacta:** Debe ser idéntica (sin contar espacios al inicio/final)
- **Penalización por fallo:** Resta puntos para desincentivar intentos aleatorios
- **Gran recompensa:** +100 puntos incentiva resolver la frase

### Protecciones
- **Puntuación mínima:** Nunca baja de 0 puntos
- **Relaciones cargadas:** Usa `with('phrases')` para optimizar consultas
- **FindOrFail:** Lanza error 404 si no encuentra panel o jugador

## Dependencias
Este controlador depende de:
- Tabla `players` con relación `score`
- Tabla `panels` con relación `phrases`
- Tabla `scores` vinculada a jugadores
- Tabla `phrases` vinculada a paneles
- Relaciones definidas en los modelos:
  - `Player->score`
  - `Panel->phrases`

## Estrategia de Juego
**Jugador conservador:**
- Adivina letras frecuentes (+10 puntos sin riesgo)
- Acumula puntos gradualmente

**Jugador arriesgado:**
- Intenta resolver frases temprano
- +100 si acierta, pero -10 si falla

**Óptimo:**
- Adivina letras clave primero
- Resuelve la frase cuando esté seguro

## Posibles Mejoras
1. **Validación de entrada:** Verificar que `letter` sea una sola letra
2. **Límite de intentos:** Restringir cantidad de intentos fallidos
3. **Multiplicadores:** Bonos por rachas de aciertos
4. **Histórico:** Registrar letras ya usadas
5. **Penalización dinámica:** Mayor penalización por múltiples fallos consecutivos
6. **Puntos por tiempo:** Bonus por resolver rápido

# Documentación del TimerController
## Descripción General
Este controlador gestiona la consulta del temporizador de un jugador. Permite obtener el tiempo restante en segundos para un jugador específico. Es un controlador simple y directo con un único propósito: devolver el estado actual del temporizador.

## Estructura del Archivo
**Namespace:** `App\Http\Controllers`

**Modelos utilizados:**
- `Player` - Representa a los jugadores (con relación al Timer)

**Relaciones necesarias:**
- `Player->timer` - Relación definida en el modelo Player para acceder al temporizador

## Métodos del Controlador
### 1. `get($player_id)`
**Propósito:** Obtiene el tiempo restante en segundos del temporizador de un jugador específico.

**Parámetros requeridos:**
- `$player_id` - ID del jugador (pasado en la URL como parámetro de ruta)

**Funcionamiento paso a paso:**
1. **Búsqueda del jugador:**
   - Busca al jugador por su ID usando `findOrFail()`
   - Si no existe → Lanza automáticamente error 404
2. **Acceso al temporizador:**
   - Accede al temporizador mediante la relación `player->timer`
   - Obtiene el valor de `seconds`
3. **Respuesta:**
   - Devuelve un JSON con los segundos restantes

**Estructura de respuesta JSON:**
```json
{
  "seconds": 165
}
**Posibles respuestas:**
- **Éxito (200):** JSON con los segundos actuales
- **Error (404):** Jugador no encontrado

**Retorna:**
- JSON con el tiempo restante en segundos
- Error 404 si el jugador no existe

## Ejemplo de Uso
### Petición HTTP

### Respuesta Exitosa
```json
{
  "seconds": 180
}
Respuesta de Error (Jugador no existe)
{
  "message": "No query results for model [App\\Models\\Player] 5"
}
Integración con Otros Controladores
Este controlador trabaja en conjunto con:

RouletteController:

RouletteController->apply() modifica el tiempo

TimerController->get() consulta el tiempo actual

Flujo típico:

Frontend solicita tiempo actual → TimerController->get()

Usuario gira ruleta → RouletteController->spin()

Se aplica efecto → RouletteController->apply() (modifica tiempo)

Frontend actualiza display → TimerController->get() (consulta nuevo tiempo)

Características Técnicas
Simplicidad
Un solo método: Controlador minimalista y enfocado

Sin lógica de negocio: Solo consulta y devuelve datos

Stateless: No modifica ningún dato, solo lee

Seguridad
FindOrFail: Protección automática contra IDs inexistentes

Solo lectura: No puede modificar datos, menor riesgo

Sin validación compleja: ID es validado implícitamente por la ruta

Rendimiento
Consulta simple: Una sola query a la base de datos

Relación eager loading: Puede optimizarse con with('timer') si es necesario

Respuesta ligera: JSON minimalista

Uso en el Frontend
JavaScript/AJAX
// Consultar tiempo del jugador
fetch(`/api/timer/${playerId}`)
  .then(response => response.json())
  .then(data => {
    console.log(`Tiempo restante: ${data.seconds} segundos`);
    updateTimerDisplay(data.seconds);
  });
Actualización periódica// Actualizar cada segundo
setInterval(() => {
  fetch(`/api/timer/${playerId}`)
    .then(response => response.json())
    .then(data => {
      updateTimerDisplay(data.seconds);
    });
}, 1000);
Notas Importantes
Relación con Timer
Dependencia crítica: Requiere que la relación Player->timer esté definida

Timer obligatorio: Asume que todo jugador tiene un timer asociado
- **Sin creación:** No crea timer si no existe (a diferencia de RouletteController)

### Gestión de Errores
- **404 automático:** `findOrFail()` maneja jugadores inexistentes
- **Sin timer:** Si el jugador no tiene timer, puede causar error
  - **Solución:** Asegurar que todo player tenga timer al crearse

### Frecuencia de Consulta
- **Polling vs WebSockets:** Este endpoint usa polling (consultas repetidas)
- **Carga del servidor:** Consultas frecuentes pueden generar mucho tráfico
- **Optimización:** Considerar WebSockets o Server-Sent Events para tiempo real

## Dependencias
Este controlador depende de:
- Tabla `players` en la base de datos
- Tabla `timers` en la base de datos
- Relación `Player->timer` definida en el modelo Player
- Ruta configurada para recibir `player_id` como parámetro

**Ejemplo de ruta necesaria:**
```php
Route::get('/timer/{player_id}', [TimerController::class, 'get']);
## Comparación con RouletteController
| Aspecto | TimerController | RouletteController |
|---------|-----------------|--------------------|
| **Operación** | Solo lectura | Lectura y escritura |
| **Modifica timer** | No | Sí |
| **Crea timer** | No | Sí (si no existe) |
| **Complejidad** | Mínima | Media |
| **Validaciones** | Solo ID | ID y opción |

## Posibles Mejoras
1. **Crear timer si no existe:**
```php
if (!$player->timer) {
    $player->timer()->create(['seconds' => 180]);
}
Incluir información adicional:
return response()->json([
    'seconds' => $player->timer->seconds,
    'formatted' => gmdate('i:s', $player->timer->seconds), // "03:00"
    'status' => $player->timer->seconds > 0 ? 'active' : 'expired'
]);
Caché para reducir consultas:
$seconds = Cache::remember(
    "player_{$player_id}_timer", 
    5, // 5 segundos
    fn() => Player::findOrFail($player_id)->timer->seconds
);
Validación de parámetro:
public function get(Request $request, $player_id)
{
    $request->validate(['player_id' => 'integer|exists:players,id']);
    // ...
}
WebSocket para tiempo real:
// Usar Laravel Broadcasting en lugar de polling
broadcast(new TimerUpdated($player_id, $seconds));
Caso de Uso Real
Juego de la Ruleta de la Fortuna:

Jugador inicia partida (180 segundos)

Frontend consulta tiempo cada segundo → get()

Jugador gira ruleta y sale VECNA

Se aplican -15 segundos → RouletteController->apply()

Frontend consulta nuevo tiempo → get() (165 segundos)

Display se actualiza mostrando 2:45

Proceso se repite hasta llegar a 0 segundos

Resumen
TimerController es un controlador minimalista enfocado en una única responsabilidad: consultar el tiempo restante de un jugador. Su simplicidad lo hace fácil de mantener y entender, pero también presenta oportunidades de optimización para aplicaciones de alta frecuencia de actualización.

Documentación del Middleware CheckPlayerSession
Descripción General
Este middleware actúa como un guardián de seguridad para tu aplicación. Se encarga de verificar que el usuario tenga una sesión activa antes de permitirle acceder a ciertas páginas. Si no está autenticado, lo redirige a la página principal.

Namespace y Dependencias
namespace App\Http\Middleware;
- El middleware está ubicado en el namespace estándar de middlewares de Laravel.

### Clases Importadas
- `Closure`: Representa la siguiente acción en la cadena de middlewares
- `Illuminate\Http\Request`: Contiene la información de la petición HTTP actual

## Clase CheckPlayerSession
### Método: `handle()`
**Propósito:** Verificar que existe un jugador con sesión activa antes de permitir el acceso a una ruta protegida.

**Parámetros:**
- `$request`: La petición HTTP que está intentando acceder a la ruta
- `$next`: La siguiente acción a ejecutar si el middleware permite continuar

**Retorno:**
- Si la verificación falla: Redirige a la página principal (`/`)
- Si la verificación es exitosa: Permite continuar con la petición normal

#### Funcionamiento Paso a Paso
1. **Verificación de sesión:**
   ```php
   if (!session()->has('player_id'))
Comprueba si existe una variable llamada player_id en la sesión

El símbolo ! significa "NO existe"

Acción si NO hay sesión:
return redirect('/');
Si no encuentra player_id en la sesión, redirige al usuario a la página principal

Esto impide el acceso a la ruta protegida

Acción si SÍ hay sesión:
return $next($request);
Si encuentra player_id, permite que la petición continúe normalmente

El usuario puede acceder a la ruta solicitada

¿Qué es un Middleware?
Un middleware es como un filtro o punto de control que se ejecuta antes de que la petición llegue al controlador. Piensa en ello como la seguridad de un edificio que verifica tu identificación antes de dejarte entrar.

Cómo Registrar este Middleware
1. En app/Http/Kernel.php
Añádelo a los middlewares de ruta:
protected $routeMiddleware = [
    // ... otros middlewares
    'player.session' => \App\Http\Middleware\CheckPlayerSession::class,
];
2. Aplicarlo a Rutas Específicas
Opción A - Ruta individual:
Route::get('/jugar', [GameController::class, 'index'])
    ->middleware('player.session');
Opción B - Grupo de rutas:
Route::middleware(['player.session'])->group(function () {
    Route::get('/jugar', [GameController::class, 'index']);
    Route::get('/perfil', [ProfileController::class, 'show']);
    Route::get('/ranking', [RankingController::class, 'index']);
});
Opción C - En el constructor del controlador:
class GameController extends Controller
{
    public function __construct()
    {
        $this->middleware('player.session');
    }
}
Ejemplo de Flujo Completo
Usuario CON sesión activa:
Usuario intenta acceder a /jugar

Middleware verifica sesión → ✓ Existe player_id

Permite el acceso → Usuario ve la página de juego

Usuario SIN sesión activa:
Usuario intenta acceder a /jugar

Middleware verifica sesión → ✗ NO existe player_id

Redirige a / → Usuario ve la página principal

Variable de Sesión Requerida
Este middleware espera encontrar en la sesión:
session()->put('player_id', 123); // Se establece al hacer login
Ejemplo de dónde se podría establecer esta variable:
// En un LoginController o similar
public function login(Request $request)
{
    // ... validar credenciales ...
    session()->put('player_id', $player->id);
    
    return redirect('/jugar');
}
Posibles Mejoras
Añadir un mensaje flash informando por qué fue redirigido

Guardar la URL intentada para redirigir después del login

Verificar también que el jugador existe en la base de datos

Añadir logs para rastrear intentos de acceso no autorizados

Ejemplo con Mensaje Flash:
public function handle(Request $request, Closure $next)
{
    if (!session()->has('player_id')) {
        return redirect('/')
            ->with('error', 'Debes iniciar sesión para acceder a esta página');
    }
    return $next($request);
}
Documentación del Middleware CheckPlayerSession
ubicación del archivo: app/Http/Middleware/CheckPlayerSession.php

Descripción
Middleware que verifica si existe una sesión activa de jugador antes de permitir el acceso a una ruta. Si no existe sesión, redirige a la página principal.

Namespace
namespace App\Http\Middleware;

Dependencias
Closure: Representa la siguiente acción en la cadena de middlewares

Illuminate\Http\Request: Contiene la información de la petición HTTP

Método handle()
Parámetros
$request (Request): La petición HTTP actual

$next (Closure): La siguiente operación a ejecutar

Funcionamiento
Verifica la sesión:
if (!session()->has('player_id'))
Comprueba si existe la variable player_id en la sesión
2. **Sin sesión:**
   ```php
   return redirect('/');

Redirige a la página principal si no hay sesión

Con sesión:

php
return $next($request);
Permite continuar con la petición si existe sesión

Retorna
Redirección a / si no hay sesión activa

Continuación de la petición si hay sesión activa

Variable de Sesión Requerida
player_id: Identificador del jugador en sesión

Documentación de ProfileUpdateRequest
Descripción
Clase de validación para actualizar el perfil de usuario. Define las reglas que deben cumplir los datos del formulario.

Namespace
namespace App\Http\Requests;

Dependencias
App\Models\User: Modelo de usuario

Illuminate\Foundation\Http\FormRequest: Clase base para validación de formularios

Illuminate\Validation\Rule: Generador de reglas de validación

Método rules()
Retorna
Array con las reglas de validación para los campos del formulario

Reglas de Validación
Campo name:

required: Obligatorio

string: Debe ser texto

max:255: Máximo 255 caracteres

Campo email:

required: Obligatorio

string: Debe ser texto

lowercase: Convertido a minúsculas

email: Formato de email válido

max:255: Máximo 255 caracteres

Rule::unique(User::class)->ignore($this->user()->id): Debe ser único en la tabla de usuarios, excepto el email del usuario actual

Documentación del Modelo Panel
ubicación del archivo:

Descripción
Modelo que representa un panel en la base de datos. Un panel puede contener múltiples frases.

Namespace
namespace App\Models;

Dependencias
Illuminate\Database\Eloquent\Model: Clase base de Eloquent ORM

Propiedades
$fillable
protected $fillable = ['title'];
Campos que se pueden asignar masivamente:

title: Título del panel

Relaciones
phrases()
public function phrases()
{
    return $this->hasMany(Phrase::class);
}
Tipo: Uno a muchos (hasMany)

Descripción: Un panel tiene muchas frases

Retorna: Colección de objetos Phrase asociados al panel

Uso:
$panel = Panel::find(1);
$frases = $panel->phrases; // Obtiene todas las frases del panel
# Documentación del Modelo Phrase
## Descripción
Modelo que representa una frase en la base de datos. Cada frase pertenece a un panel específico.
## Namespace
namespace App\Models;
## Dependencias
- `Illuminate\Database\Eloquent\Model`: Clase base de Eloquent ORM
## Propiedades
### `$table`
```php
protected $table = 'phrases';
Nombre de la tabla en la base de datos: phrases

$fillable
protected $fillable = ['movie', 'phrase', 'panel_id'];
Campos que se pueden asignar masivamente:

movie: Nombre de la película

phrase: Texto de la frase

panel_id: ID del panel al que pertenece

$dates
protected $dates = ['created_at', 'updated_at'];
Campos que se tratarán como fechas (Carbon):

created_at: Fecha de creación

updated_at: Fecha de última actualización

Relaciones
panel()
public function panel()
{
    return $this->belongsTo(Panel::class);
}
Tipo: Muchos a uno (belongsTo)
Descripción: Una frase pertenece a un panel
Retorna: Objeto Panel al que pertenece la frase
Uso:
$phrase = Phrase::find(1);
$panel = $phrase->panel; // Obtiene el panel de la frase
Documentación del Modelo Player
Descripción
Modelo que representa un jugador en la base de datos. Cada jugador tiene asociado un score y un timer.

Namespace
namespace App\Models;

Dependencias
Illuminate\Database\Eloquent\Model: Clase base de Eloquent ORM

Propiedades
$fillable
protected $fillable = ['name', 'idavatar'];
Campos que se pueden asignar masivamente:

name: Nombre del jugador

idavatar: ID del avatar del jugador

Relaciones
score()
public function score()
{
    return $this->hasOne(Score::class);
}
Tipo: Uno a uno (hasOne)
Descripción: Un jugador tiene una puntuación
Retorna: Objeto Score asociado al jugador
Uso:
$player = Player::find(1);
$puntuacion = $player->score; // Obtiene el score del jugador
timer()
public function timer()
{
    return $this->hasOne(Timer::class);
}
Tipo: Uno a uno (hasOne)
Descripción: Un jugador tiene un temporizador
Retorna: Objeto Timer asociado al jugador
**Uso:**
```php
$player = Player::find(1);
$tiempo = $player->timer; // Obtiene el timer del jugador
Documentación del Modelo Roulette
Descripción
Modelo que representa una opción de la ruleta en la base de datos.

Namespace
namespace App\Models;

Dependencias
Illuminate\Database\Eloquent\Model: Clase base de Eloquent ORM

Propiedades
$table
protected $table = 'roulette';
Nombre de la tabla en la base de datos: roulette

$fillable
protected $fillable = ['option'];
Campos que se pueden asignar masivamente:

option: Opción o valor de la ruleta

Documentación del Modelo Score
Descripción
Modelo que representa la puntuación de un jugador en la base de datos. Cada puntuación pertenece a un jugador específico.

Namespace
namespace App\Models;

Dependencias
Illuminate\Database\Eloquent\Model: Clase base de Eloquent ORM

Propiedades
$fillable
protected $fillable = ['player_id', 'score'];
Campos que se pueden asignar masivamente:

player_id: ID del jugador

score: Puntuación del jugador

Relaciones
player()
public function player()
{
    return $this->belongsTo(Player::class);
}
Tipo: Muchos a uno (belongsTo)
Descripción: Una puntuación pertenece a un jugador
Retorna: Objeto Player al que pertenece la puntuación
Uso:
$score = Score::find(1);
$jugador = $score->player; // Obtiene el jugador de la puntuación
Documentación del Modelo Timer
Descripción
Modelo que representa el temporizador de un jugador en la base de datos. Cada temporizador pertenece a un jugador específico.

Namespace
namespace App\Models;

Dependencias
Illuminate\Database\Eloquent\Model: Clase base de Eloquent ORM

Propiedades
$fillable
protected $fillable = ['player_id', 'seconds'];
Campos que se pueden asignar masivamente:

player_id: ID del jugador

seconds: Segundos del temporizador
Relaciones
player()
public function player()
{
    return $this->belongsTo(Player::class);
}
Tipo: Muchos a uno (belongsTo)
Descripción: Un temporizador pertenece a un jugador
Retorna: Objeto Player al que pertenece el temporizador
**Uso:**
```php
$timer = Timer::find(1);
$jugador = $timer->player; // Obtiene el jugador del temporizador
Documentación del Modelo User
Descripción
Modelo que representa un usuario autenticable en la base de datos. Hereda de Authenticatable para gestionar la autenticación.

Namespace
namespace App\Models;

Dependencias
Illuminate\Database\Eloquent\Factories\HasFactory: Trait para crear factories

Illuminate\Foundation\Auth\User as Authenticatable: Clase base para usuarios autenticables

Illuminate\Notifications\Notifiable: Trait para enviar notificaciones

Traits Utilizados
HasFactory: Permite crear instancias de prueba del modelo

Notifiable: Permite enviar notificaciones al usuario

Propiedades
$fillable
protected $fillable = ['name', 'email', 'password'];
Campos que se pueden asignar masivamente:

name: Nombre del usuario

email: Correo electrónico del usuario

password: Contraseña del usuario

$hidden
protected $hidden = ['password', 'remember_token'];
Campos que se ocultan al serializar (JSON/arrays):

password: Contraseña encriptada

remember_token: Token de "recordar sesión"

Métodos
casts()
protected function casts(): array
{
    return [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];
}
Descripción: Define cómo se convierten los atributos al acceder a ellos

Conversiones:

email_verified_at: Se convierte a objeto DateTime/Carbon

password: Se encripta automáticamente al asignarlo

Documentación del DatabaseSeeder
Descripción General
Este archivo define el seeder principal de la base de datos en una aplicación Laravel. Es el punto de entrada para poblar la base de datos con datos iniciales o de prueba.

Línea 1: <?php - Tag de apertura de PHP

Línea 2: namespace Database\Seeders; - Define el namespace donde se ubica esta clase seeder. Todos los seeders en Laravel se organizan bajo Database\Seeders

Línea 3: use App\Models\User; - Importa el modelo User (no utilizado en el código actual, puede ser removido o fue dejado para uso futuro)

Línea 4: use Illuminate\Database\Console\Seeds\WithoutModelEvents; - Importa el trait WithoutModelEvents que desactiva eventos de modelo durante el seeding para mejorar el rendimiento

Línea 5: use Illuminate\Database\Seeder; - Importa la clase base Seeder de Laravel de la que heredará DatabaseSeeder. Es la clase abstracta que proporciona funcionalidad base a todos los seeders

Línea 6: use Database\Seeders\PanelSeeder; - Importa el PanelSeeder personalizado que será llamado desde este seeder para poblar datos relacionados con paneles

Línea 7: use Illuminate\Support\Facades\Hash; - Importa la facade Hash para encriptar contraseñas (no utilizada en el código actual, puede ser removida o fue dejada para uso futuro)

Línea 8: class DatabaseSeeder extends Seeder - Declara la clase DatabaseSeeder que extiende de la clase base Seeder. Esta es la clase principal que Laravel ejecuta automáticamente al correr el comando php artisan db:seed

Línea 9: { - Apertura del cuerpo de la clase

Línea 10: use WithoutModelEvents; - Incorpora el trait WithoutModelEvents en la clase. Esto evita que se disparen eventos de modelo como creating, created, updating, updated, deleting, deleted durante el proceso de seeding, mejorando significativamente el rendimiento y evitando efectos secundarios no deseados

Líneas 11-13: Bloque de documentación PHPDoc que describe el propósito del método run(). Este comentario es útil para IDEs y herramientas de documentación automática
**Línea 14:** `public function run(): void` - Define el método público run() que Laravel ejecuta automáticamente. No recibe parámetros y no retorna ningún valor (: void). Este método contiene la lógica principal para ejecutar todos los seeders de la aplicación

**Línea 15:** `{` - Apertura del cuerpo del método run()

**Línea 16:** `$this->call([` - Invoca el método call() heredado de la clase base Seeder. Este método acepta un array de clases seeder y las ejecuta secuencialmente en el orden especificado

**Línea 17:** `PanelSeeder::class, // Línea para llamar al seeder de Panel` - Especifica que se ejecute el PanelSeeder usando la sintaxis de clase (::class). Este seeder se encarga de poblar datos relacionados con paneles en la base de datos. El comentario aclara su propósito

**Línea 18:** `]);` - Cierra el array de seeders y la llamada al método call()

**Línea 19:** `}` - Cierre del cuerpo del método run()

**Línea 20:** `}` - Cierre del cuerpo de la clase DatabaseSeeder

## Flujo de Ejecución
1. Se ejecuta el comando `php artisan db:seed` en la terminal
2. Laravel busca automáticamente la clase DatabaseSeeder en el directorio `database/seeders/`
3. Laravel instancia la clase DatabaseSeeder y invoca su método run()
4. El método call() procesa el array de seeders proporcionado
5. Se instancia la clase PanelSeeder y se ejecuta su método run()
6. PanelSeeder pobla la tabla de paneles con los datos definidos
7. El proceso finaliza y retorna el control a la consola

## Análisis de Componentes
### Namespace (Línea 2)
El namespace `Database\Seeders` es la convención estándar de Laravel para organizar todos los seeders de la aplicación en un mismo espacio de nombres lógico.

### Imports no Utilizados (Líneas 3 y 7)
Las clases User y Hash están importadas pero no se utilizan en el código actual. Esto puede indicar código legacy, preparación para funcionalidad futura, o simplemente imports olvidados que pueden ser eliminados de forma segura.

### Trait WithoutModelEvents (Línea 10)
Este trait es crucial para el rendimiento del seeding. Sin él, cada operación de creación/actualización dispararía eventos de Eloquent, observers, y potencialmente jobs en cola, lo que ralentizaría significativamente el proceso de seeding y podría causar efectos secundarios no deseados en desarrollo.

### Método call() (Línea 16)
El método call() es proporcionado por la clase base Seeder y ofrece las siguientes ventajas:
- Ejecuta múltiples seeders en un orden específico
- Maneja automáticamente la instanciación de cada seeder
- Proporciona feedback en consola sobre qué seeder se está ejecutando
- Permite encadenar múltiples seeders con dependencias entre ellos

### PanelSeeder (Línea 17)
La sintaxis `PanelSeeder::class` utiliza la resolución de nombres de clase de PHP, lo que proporciona autocompletado en IDEs y detección de errores en tiempo de compilación si la clase no existe.

## Notas Importantes
### Extensibilidad
Para agregar más seeders, simplemente añádelos al array en el método call():

```php
$this->call([
    PanelSeeder::class,
    UserSeeder::class,
    RoleSeeder::class,
    PermissionSeeder::class,
]);
Documentación del PanelSeeder
Descripción General
Este seeder se encarga de poblar la base de datos con un panel principal y una colección de 123 frases célebres de películas y series. Todas las frases se asocian al mismo panel, creando una estructura de datos relacionada.

Estructura del Archivo
Namespace e Imports
El archivo pertenece al namespace Database\Seeders, siguiendo la convención estándar de Laravel para seeders. Se importan varias clases y facades:

WithoutModelEvents: Trait que desactiva los eventos de modelo durante el seeding, mejorando el rendimiento

Seeder: Clase base de Laravel que proporciona la funcionalidad fundamental para todos los seeders

DB, Hash, Str: Facades importadas pero no utilizadas en el código actual

Phrase y Panel: Modelos Eloquent que representan las tablas de frases y paneles respectivamente
### Declaración de la Clase
La clase `PanelSeeder` extiende de `Seeder` y no incluye el trait `WithoutModelEvents` en su implementación, a pesar de haberlo importado.

## Método run()
### Verificación y Creación del Panel
El método comienza buscando el primer panel existente en la base de datos mediante `Panel::first()`. Si no existe ningún panel (retorna `null`), se crea uno nuevo con el título "Panel Principal". Esta lógica asegura que siempre exista al menos un panel antes de insertar las frases, evitando errores de clave foránea.

```php
$panel = Panel::first();
if (!$panel) {
    $panel = Panel::create(['title' => 'Panel Principal']);
}
Definición del Array de Frases
Se define un array llamado $phrases que contiene 123 elementos. Cada elemento es un array asociativo con dos claves:

movie: Nombre de la película o serie en mayúsculas

phrase: Texto de la frase célebre en mayúsculas

El array está organizado en tres secciones diferenciadas por comentarios:

Frases Originales (23 frases) Incluye películas clásicas y populares como 300, Matrix, Terminator, Gladiator, Star Wars, y otras producciones icónicas del cine.

Nuevas Frases Añadidas (100 frases) Sección ampliada que incorpora series modernas como Breaking Bad, Juego de Tronos, Dark, Stranger Things, y animes populares como Naruto, Dragon Ball, One Piece, entre muchas otras.

Extras Subsección dentro de las nuevas frases que incluye películas de superhéroes, animación y fantasía para completar las 100 frases adicionales.

Inserción de Datos
El seeder utiliza un bucle foreach para iterar sobre cada elemento del array de frases. En cada iteración:

Se accede al array $phraseData que contiene los datos de una frase específica

Se llama al método estático create() del modelo Phrase

Se pasan tres campos al método create:

movie: Extraído de $phraseData['movie']

phrase: Extraído de $phraseData['phrase']

panel_id: ID del panel creado o encontrado previamente
foreach ($phrases as $phraseData) {
    Phrase::create([
        'movie' => $phraseData['movie'],
        'phrase' => $phraseData['phrase'],
        'panel_id' => $panel->id,
    ]);
}
Documentación del RouletteSeeder
Ubicación del Archivo database/seeders/RouletteSeeder.php

Descripción General
Este seeder pobla la base de datos con las opciones disponibles para una ruleta. Inserta 8 opciones que incluyen elementos del juego (vocales y consonantes) y personajes de la serie Stranger Things, creando una mecánica de juego temática.

Estructura del Archivo
Namespace e Imports
El archivo pertenece al namespace Database\Seeders. Se importan únicamente dos clases:

Seeder: Clase base de Laravel que proporciona la funcionalidad fundamental para los seeders

Roulette: Modelo Eloquent que representa la tabla de opciones de ruleta en la base de datos

La implementación es minimalista, sin imports innecesarios o facades no utilizadas.

Declaración de la Clase
La clase RouletteSeeder extiende de Seeder sin implementar traits adicionales. Es una implementación directa y simple enfocada exclusivamente en poblar la tabla de ruleta.

Método run()
Definición del Array de Opciones
El método comienza definiendo un array llamado $options que contiene 8 elementos de tipo string. Estas opciones representan los posibles resultados al girar la ruleta:
$options = [
    'VOCAL',
    'VOCAL',
    'CONSONANTE',
    'CONSONANTE',
    'VECNA',
    'DEMOGORGON',
    'DEMOPERRO',
    'ELEVEN'
];
Composición del array:

2 opciones de VOCAL: Permiten al jugador elegir una vocal duplicando la probabilidad de este resultado

2 opciones de CONSONANTE: Permiten al jugador elegir una consonante con doble probabilidad
- **4 opciones de personajes:** Vecna, Demogorgon, Demoperro y Eleven, personajes de Stranger Things que probablemente activan eventos especiales en el juego

La duplicación de VOCAL y CONSONANTE ajusta las probabilidades de la ruleta, dándoles un 25% de probabilidad cada uno, mientras que cada personaje tiene un 12.5% de probabilidad individual.

### Inserción de Datos
Se utiliza un bucle `foreach` simple que itera sobre cada elemento del array de opciones:

```php
foreach ($options as $opt) {
    Roulette::create([
        'option' => $opt
    ]);
}
En cada iteración:

Se toma la opción actual almacenada en la variable $opt

Se invoca el método estático create() del modelo Roulette

Se crea un registro con un único campo option que contiene el valor de la opción

Este proceso genera 8 registros individuales en la tabla de ruleta, uno por cada opción definida.

Flujo de Ejecución Completo
Inicialización: Se invoca el método run() del seeder

Definición de Opciones: Se prepara el array con las 8 opciones de la ruleta

Iteración: Se recorre cada opción del array secuencialmente

Inserción: Se crea un registro en la tabla roulette por cada opción

Finalización: El proceso termina tras insertar las 8 opciones

Estructura de Datos Resultante
Tabla Roulette
Se crean 8 registros, cada uno con:

id: Identificador único autogenerado por la base de datos

option: Texto de la opción (string en mayúsculas)

timestamps: created_at y updated_at (si están habilitados en el modelo)

Distribución y Mecánica
El seeder configura una ruleta con:

25% de probabilidad: Obtener VOCAL (2 de 8 opciones)

25% de probabilidad: Obtener CONSONANTE (2 de 8 opciones)

12.5% de probabilidad por cada personaje: Vecna, Demogorgon, Demoperro, Eleven (4 opciones únicas)

Temática del juego: La ruleta combina mecánicas tradicionales de juegos de palabras (como La Ruleta de la Fortuna) con elementos de la serie Stranger Things, sugiriendo que:

VOCAL y CONSONANTE permiten al jugador avanzar en resolver palabras o frases

Los personajes probablemente activan eventos especiales, penalizaciones o bonificaciones temáticas de la serie

Documentación de Migraciones de Base de Datos
Tabla de Contenidos
Migración de Cache

Migración de Users

Migración de Panels

Migración de Phrases

Migración de Players

Migración de Roulette

Migración de Scores

Migración de Timers

Migración de Cache
Ruta: database/migrations/0001_01_01_000001_create_cache_table.php

Descripción General
Migración anónima de Laravel que crea dos tablas para el sistema de caché y bloqueos de caché.

Estructura de Tablas
Tabla: cache
Almacena los elementos del sistema de caché.

Columna	Tipo	Descripción
key	string	Clave identificadora del elemento de caché (clave primaria)
value	mediumText	Valor almacenado en caché
expiration	integer	Timestamp de expiración del elemento
Tabla: cache_locks
Gestiona los bloqueos del sistema de caché.

Columna	Tipo	Descripción
key	string	Clave identificadora del bloqueo (clave primaria)
owner	string	Propietario del bloqueo
expiration	integer	Timestamp de expiración del bloqueo
## Métodos
### `up()`
Ejecuta las migraciones creando las dos tablas en la base de datos.

### `down()`
Revierte las migraciones eliminando las dos tablas de la base de datos en el siguiente orden:
1. `cache`
2. `cache_locks`

## Tecnología
- **Framework:** Laravel
- **Tipo:** Migration
- **Namespace:** `Illuminate\Database\Migrations`

## Migración de Users
**Ruta:** `database/migrations/0001_01_01_000000_create_users_table.php`

### Descripción General
Migración anónima de Laravel que crea tres tablas principales para el sistema de autenticación y gestión de sesiones.

### Estructura de Tablas
#### Tabla: `users`
Almacena la información de los usuarios del sistema.

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `id` | bigInteger | Identificador único autoincremental (clave primaria) |
| `name` | string | Nombre del usuario |
| `email` | string | Correo electrónico (único) |
| `email_verified_at` | timestamp | Fecha de verificación del correo (nullable) |
| `password` | string | Contraseña encriptada |
| `remember_token` | string | Token para la funcionalidad "recordarme" |
| `created_at` | timestamp | Fecha de creación del registro |
| `updated_at` | timestamp | Fecha de última actualización del registro |

#### Tabla: `password_reset_tokens`
Gestiona los tokens para el restablecimiento de contraseñas.

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `email` | string | Correo electrónico (clave primaria) |
| `token` | string | Token de restablecimiento |
| `created_at` | timestamp | Fecha de creación del token (nullable) |

#### Tabla: `sessions`
Almacena las sesiones activas de los usuarios.

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `id` | string | Identificador de sesión (clave primaria) |
| `user_id` | bigInteger | Identificador del usuario (foreign key, nullable, indexada) |
| `ip_address` | string(45) | Dirección IP del usuario (nullable) |
| `user_agent` | text | Información del navegador/cliente (nullable) |
| `payload` | longText | Datos de la sesión |
| `last_activity` | integer | Timestamp de última actividad (indexada) |

## Métodos
### `up()`
Ejecuta las migraciones creando las tres tablas en la base de datos.

### `down()`
Revierte las migraciones eliminando las tres tablas de la base de datos en el siguiente orden:
1. `users`
2. `password_reset_tokens`
3. `sessions`

## Tecnología
- **Framework:** Laravel
- **Tipo:** Migration
- **Namespace:** `Illuminate\Database\Migrations`
## Migración de Panels
**Ruta:** `database/migrations/2025_11_17_090740_create_panels_table.php`

### Descripción General
Migración anónima de Laravel que crea la tabla para el sistema de panels.

### Estructura de Tablas
#### Tabla: `panels`
Almacena los panels del sistema.

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `id` | bigInteger | Identificador único autoincremental (clave primaria) |
| `title` | string | Título del panel (nullable) |
| `created_at` | timestamp | Fecha de creación del registro |
| `updated_at` | timestamp | Fecha de última actualización del registro |

## Métodos
### `up()`
Ejecuta la migración creando la tabla en la base de datos.

### `down()`
Revierte la migración eliminando la tabla `panels` de la base de datos.

## Tecnología
- **Framework:** Laravel
- **Tipo:** Migration
- **Namespace:** `Illuminate\Database\Migrations`

## Migración de Phrases
**Ruta:** `database/migrations/2025_11_21_090334_create_phrases_table.php`

### Descripción General
Migración anónima de Laravel que crea la tabla para el sistema de frases de películas.

### Estructura de Tablas
#### Tabla: `phrases`
Almacena frases de películas asociadas a panels.

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `id` | bigInteger | Identificador único autoincremental (clave primaria) |
| `movie` | string | Nombre de la película |
| `phrase` | text | Frase de la película |
| `panel_id` | bigInteger | Identificador del panel (foreign key, nullable) |
| `created_at` | timestamp | Fecha de creación del registro |
| `updated_at` | timestamp | Fecha de última actualización del registro |

### Restricciones
- `panel_id` tiene una relación de clave foránea con la tabla `panels`
- **Eliminación en cascada:** cuando se elimina un panel, se eliminan todas sus frases asociadas

## Métodos
### `up()`
Ejecuta la migración creando la tabla en la base de datos.

### `down()`
Revierte la migración eliminando la tabla `phrases` de la base de datos.

## Tecnología
- **Framework:** Laravel
- **Tipo:** Migration
- **Namespace:** `Illuminate\Database\Migrations`

## Migración de Players
**Ruta:** `database/migrations/2025_11_17_090811_create_players_table.php`

### Descripción General
Migración anónima de Laravel que crea la tabla para el sistema de jugadores.

### Estructura de Tablas
#### Tabla: `players`
Almacena la información de los jugadores.

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `id` | bigInteger | Identificador único autoincremental (clave primaria) |
| `name` | string | Nombre del jugador (nullable) |
| `idavatar` | integer | Identificador del avatar |
| `created_at` | timestamp | Fecha de creación del registro |
| `updated_at` | timestamp | Fecha de última actualización del registro |
## Métodos
### `up()`
Ejecuta la migración creando la tabla en la base de datos.

### `down()`
Revierte la migración eliminando la tabla `players` de la base de datos.

## Tecnología
- **Framework:** Laravel
- **Tipo:** Migration
- **Namespace:** `Illuminate\Database\Migrations`

## Migración de Roulette
**Ruta:** `database/migrations/2025_11_17_090715_create_roulettes_table.php`

### Descripción General
Migración anónima de Laravel que crea la tabla para el sistema de ruleta.

### Estructura de Tablas
#### Tabla: `roulette`
Almacena las opciones disponibles en la ruleta.

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `id` | bigInteger | Identificador único autoincremental (clave primaria) |
| `option` | string | Opción de la ruleta |
| `created_at` | timestamp | Fecha de creación del registro |
| `updated_at` | timestamp | Fecha de última actualización del registro |

## Métodos
### `up()`
Ejecuta la migración creando la tabla en la base de datos.

### `down()`
Revierte la migración eliminando la tabla `roulette` de la base de datos.

## Tecnología
- **Framework:** Laravel
- **Tipo:** Migration
- **Namespace:** `Illuminate\Database\Migrations`

## Migración de Scores
**Ruta:** `database/migrations/2025_11_17_090819_create_scores_table.php`

### Descripción General
Migración anónima de Laravel que crea la tabla para el sistema de puntuaciones.

### Estructura de Tablas
#### Tabla: `scores`
Almacena las puntuaciones de los jugadores.

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `id` | bigInteger | Identificador único autoincremental (clave primaria) |
| `player_id` | bigInteger | Identificador del jugador (foreign key) |
| `score` | integer | Puntuación del jugador (valor por defecto: 0) |
| `created_at` | timestamp | Fecha de creación del registro |
| `updated_at` | timestamp | Fecha de última actualización del registro |

## Métodos
### `up()`
Ejecuta la migración creando la tabla en la base de datos.

### `down()`
Revierte la migración eliminando la tabla `scores` de la base de datos.

## Tecnología
- **Framework:** Laravel
- **Tipo:** Migration
- **Namespace:** `Illuminate\Database\Migrations`

## Migración de Timers
**Ruta:** `database/migrations/2025_11_17_090649_create_timers_table.php`

### Descripción General
Migración anónima de Laravel que crea la tabla para el sistema de temporizadores.
### Estructura de Tablas
#### Tabla: `timers`
Almacena los temporizadores asociados a jugadores.

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `id` | bigInteger | Identificador único autoincremental (clave primaria) |
| `player_id` | bigInteger | Identificador del jugador (foreign key, nullable) |
| `seconds` | integer | Duración en segundos del temporizador (valor por defecto: 120) |
| `created_at` | timestamp | Fecha de creación del registro |
| `updated_at` | timestamp | Fecha de última actualización del registro |

## Métodos
### `up()`
Ejecuta la migración creando la tabla en la base de datos.

### `down()`
Revierte la migración eliminando la tabla `timers` de la base de datos.

## Tecnología
- **Framework:** Laravel
- **Tipo:** Migration
- **Namespace:** `Illuminate\Database\Migrations`

## Diagrama de Relaciones
users
└── sessions (user_id)

panels
└── phrases (panel_id) [CASCADE DELETE]

players
├── scores (player_id)
└── timers (player_id)

roulette (tabla independiente)

cache (tabla independiente)
cache_locks (tabla independiente)

# Documentación de Rutas Web
**Ruta:** `routes/web.php`

## Descripción General
Archivo de configuración de rutas web de Laravel para el sistema de juego con ruleta y paneles.

## Controladores Utilizados
| Controlador | Descripción |
|-------------|-------------|
| `PanelController` | Gestión del panel de juego |
| `PlayerController` | Gestión de jugadores |
| `RouletteController` | Gestión de la ruleta |
| `ScoreController` | Gestión de puntuaciones |
| `RankingController` | Gestión del ranking |

## Rutas Definidas
### Ruta Principal
#### `GET /` - Página de bienvenida
- **Nombre:** `welcome`
- **Vista:** `welcome`
- **Descripción:** Página principal del sistema

### Rutas de Autenticación
#### `POST /login` - Inicio de sesión de jugador
- **Nombre:** `player.login`
- **Controlador:** `PlayerController@login`

#### `POST /register` - Registro de jugador
- **Nombre:** `player.register`
- **Controlador:** `PlayerController@register`

#### `GET /logout` - Cierre de sesión
- **Nombre:** `player.logout`
- **Controlador:** `PlayerController@logout`
### Ruta de Ranking
#### `GET /ranking` - Visualización del ranking
- **Nombre:** `ranking.index`
- **Controlador:** `RankingController@index`

### Rutas del Panel de Juego
*Grupo de rutas con middleware `web`*

#### `GET /panel` - Página principal del panel
- **Nombre:** `panel.index`
- **Controlador:** `PanelController@index`

#### `GET /panel/temporizador` - Temporizador del panel
- **Nombre:** `panel.temporizador`
- **Controlador:** `PanelController@temporizador`

#### `POST /panel/girar` - Acción de girar la ruleta
- **Nombre:** `panel.girar`
- **Controlador:** `PanelController@girar`

#### `POST /panel/letra` - Envío de letra
- **Nombre:** `panel.letra`
- **Controlador:** `PanelController@letra`

#### `POST /panel/check` - Verificación de letra
- **Nombre:** `panel.check`
- **Controlador:** `PanelController@checkLetter`

#### `GET /panel/reset` - Reinicio del panel
- **Nombre:** `panel.reset`
- **Controlador:** `PanelController@reset`

### Rutas de la Ruleta
#### `POST /ruleta/girar` - Girar la ruleta
- **Nombre:** `ruleta.spin`
- **Controlador:** `RouletteController@spin`

#### `POST /ruleta/aplicar` - Aplicar resultado de la ruleta
- **Nombre:** `ruleta.apply`
- **Controlador:** `RouletteController@apply`

### Rutas de Puntuación
#### `POST /puntuacion/letra` - Puntuación por letra
- **Nombre:** `puntuacion.letra`
- **Controlador:** `ScoreController@letter`

#### `POST /puntuacion/adivinar` - Puntuación por adivinanza
- **Nombre:** `puntuacion.guess`
- **Controlador:** `ScoreController@guess`

## Middleware
| Middleware | Aplicado a |
|------------|------------|
| `web` | Grupo de rutas del panel de juego |

## Resumen de Rutas por Método HTTP
### GET
- `/` - Página de bienvenida
- `/logout` - Cierre de sesión
- `/ranking` - Visualización del ranking
- `/panel` - Página principal del panel
- `/panel/temporizador` - Temporizador del panel
- `/panel/reset` - Reinicio del panel

### POST
- `/login` - Inicio de sesión
- `/register` - Registro de jugador
- `/panel/girar` - Girar la ruleta desde el panel
- `/panel/letra` - Envío de letra
- `/panel/check` - Verificación de letra
- `/ruleta/girar` - Girar la ruleta
- `/ruleta/aplicar` - Aplicar resultado
- `/puntuacion/letra` - Puntuación por letra
- `/puntuacion/adivinar` - Puntuación por adivinanza

**Ubicación:** resources/views/welcome.blade.php

Esta es la primera pantalla que ve el usuario. No es una página web normal; es un **escenario interactivo** con dos caras: el "Mundo Real" y el "Mundo del Revés" (Upside Down).

**🧩 Estructura Visual (HTML)**

1. **El Contenedor Maestro (.scene-container):**
   - Imagina que es una caja que ocupa toda la pantalla. Todo lo que ocurre, ocurre aquí dentro.
   - Su función principal es mantener las capas alineadas y controlar cuándo se "rompe" la pantalla para mostrar el login.

2. **Música de Fondo (\<audio\>):**
   - Cargamos intro.mp3 para crear ambiente.
   - **Problema:** Los navegadores (Chrome, Firefox) **prohíben** que el sonido suene solo al entrar a una web (para no molestar).
   - **Solución:** Ponemos el audio en silencio (muted) y usamos un truco en Javascript para encenderlo en cuanto el usuario hace el primer clic en cualquier sitio .

3. **Capa 1: El Mundo Real (#mundo-real):**
   - Es la imagen "bonita" y limpia. Contiene:
     - **Título:** "WHEELFIRE CLUB" con la fuente de Stranger Things.
     - **Botones:** "INICIAR SESIÓN" y "REGISTRARSE".
   - Cuando el jugador pulsa un botón, esta capa **desaparece** suavemente gracias al CSS.

4. **Capa 2: El Upside Down (#upside-down):**
   - Es la imagen oscura y tenebrosa que está **debajo** de la primera capa. Al principio es invisible (opacity: 0).
   - Contiene lo importante:
     - **Selector de Avatar:** Un carrusel para elegir si quieres ser Eleven, Mike, Dustin, etc.
     - **Formularios:** Las cajas para escribir tu nombre.
     - **Demogorgon:** Una imagen decorativa que "abraza" el formulario.

5. **La Grieta (#crack):**
   - Es un elemento vacío que se coloca **encima de todo**.
   - Usa magia CSS (clip-path) para actuar como una máscara o ventana. Al principio está cerrada, y luego se abre rasgando la pantalla.

**🧠 El Cerebro (Javascript)**

Al final del archivo hay un bloque \<script\> que da vida a todo esto:

- **El efecto de apertura:**
  - Cuando haces clic en "JUGAR", el código busca la caja principal (.scene-container) y le pega una etiqueta llamada .open.
  - El CSS detecta esa etiqueta .open y dice: "¡Ah! Tengo que animar la grieta para que se abra y ocultar el Mundo Real".

- **Selector de Personaje:**
  - No es un \<select\> feo de HTML estándar. Es una lista de imágenes una encima de otra.
  - Cuando haces clic en el avatar, el código cambia la posición vertical (translateY) de la lista para mostrar la siguiente foto .
  - **Importante:** A la vez que cambia la foto, actualiza un campo oculto (\<input type="hidden"\>) con el número del avatar (1, 2, 3...) para enviarlo al servidor .

## 2. El Tablero de Juego: panel/index.blade.php
**Ubicación:** resources/views/panel/index.blade.php

Aquí es donde ocurre la acción real. Es como una aplicación dentro de la web.

**🧩 Estructura Visual (HTML)**

El diseño usa una técnica llamada **Grid** (rejilla) para dividir la pantalla en 3 zonas claras:

1. **Zona Izquierda (Teclado):**
   - En lugar de escribir letras A-Z a mano, usamos un bucle de PHP (@foreach) que genera automáticamente un botón para cada letra del abecedario .
   - Cada botón es inteligente: sabe qué letra es y tiene una imagen normal y una versión "tachada" para cuando ya la has usado .

2. **Zona Central (Mesa de Juego):**
   - **El Panel de Frases:** Al principio está vacío. Javascript lo rellena creando cajitas (\<div\>) para cada letra de la frase oculta.
   - **La Ruleta:** Es una imagen (ruleta.png) dentro de un contenedor. Para girarla, no usamos un vídeo, sino que rotamos la imagen con código CSS .

3. **Zona Derecha (Control):**
   - **Temporizador:** Un reloj grande que parpadea en rojo cuando queda poco tiempo.
- **Botones:** "Adivinar Frase", "Reiniciar" y "Salir" .

**🧠 El Cerebro (Javascript - El Motor del Juego)**

El script de esta página es muy extenso porque gestiona todas las reglas del juego en tiempo real:

- **Comunicación con el Servidor (AJAX):**
  - El juego no recarga la página cada vez que haces clic. Usa una tecnología llamada `fetch`.
  - Cuando eliges una letra, `fetch` envía un mensaje silencioso al servidor: *"Oye, ¿la letra 'A' está en la frase?"*. El servidor responde *"Sí, 3 veces"* o *"No"*, y Javascript actualiza la pantalla al instante.

- **Física de la Ruleta:**
  - La función `girarRuleta()` calcula un número aleatorio de grados (por ejemplo, 5 vueltas completas + un número al azar).
  - Luego le dice al CSS: *"Rota la imagen hasta esos grados"*. Esto crea el efecto visual de giro.
  - Al terminar, calcula matemáticamente en qué "quesito" ha caído la flecha y aplica el efecto (sumar puntos, restar tiempo, etc.) .

- **Temporizador:**
  - Usa `setInterval` para restar 1 segundo al reloj cada 1000 milisegundos.
  - Si llega a 0, lanza la función `terminarJuego()` que bloquea todos los botones y muestra el mensaje de "GAME OVER" .

## 1. Estilos de la Portada (public/css/view1.css)
Este archivo gestiona la **Landing Page** (welcome.blade.php). Su objetivo es crear una experiencia inmersiva de "cine", eliminando la sensación de estar en una página web tradicional.

**📐 1. Configuración de Escena y Resets**
```css
html, body {
    margin: 0;
    padding: 0;
    width: 100vw;
    height: 100vh;
    overflow: hidden; 
}
body { background-color: black; }
width: 100vw; height: 100vh;: Obliga al cuerpo del documento a ocupar exactamente el 100% del ancho y alto de la ventana del navegador.

overflow: hidden;: Propiedad Crítica. Corta cualquier contenido que se salga de los bordes. Esto elimina las barras de desplazamiento (scrollbars), haciendo que la web parezca una aplicación nativa o un videojuego de pantalla completa.

background-color: black;: Asegura que, si una imagen tarda en cargar, el usuario vea un fondo negro en lugar del blanco brillante por defecto.
 2. Contenedor y Capas de Mundo
.scene-container {
    position: fixed; 
    width: 100%; height: 100%;
    top: 0; left: 0;
    transform: translateZ(0); 
    will-change: transform;
}
.world {
    position: absolute;
    width: 100%; height: 100%;
    background-size: cover;
    background-position: center;
    transition: opacity 1s ease;
}
.scene-container: Usa position: fixed para anclarse a la ventana.

transform: translateZ(0): Este es un "truco" de rendimiento. Fuerza al navegador a usar la tarjeta gráfica (GPU) para renderizar este elemento, preparando el terreno para animaciones suaves.

.world: Define las capas de fondo (#mundo-real, #upside-down).

background-size: cover: Escala la imagen de fondo para que cubra todo el espacio sin deformarse, recortando lo que sobre.

transition: opacity 1s ease: Prepara el terreno para el desvanecimiento suave cuando cambiamos de mundo.

3. La Animación de la Grieta (#crack)
Este es el efecto visual más complejo del proyecto.
#crack {
    /* ...posicionamiento absoluto... */
    pointer-events: none;
    z-index: 5;
    clip-path: polygon(
        calc(50% - 2%) 0%,   /* Punto A: Arriba Izquierda */
        calc(50% + 2%) 0%,   /* Punto B: Arriba Derecha */
        calc(50% + 2%) 100%, /* Punto C: Abajo Derecha */
        calc(50% - 2%) 100%  /* Punto D: Abajo Izquierda */
    );
    transition: clip-path 1.5s ease-in-out;
}
pointer-events: none: Hace que el elemento sea "invisible" al ratón. Los clics atraviesan la grieta y llegan a los botones de abajo.

clip-path: polygon(...): Define una máscara de recorte. Solo se ve la imagen que está dentro de los puntos definidos.

Estado Inicial: Los cálculos calc(50% - 2%) crean una franja vertical muy estrecha en el centro de la pantalla.

transition: Indica que si la forma del polígono cambia, debe animarse durante 1.5 segundos con un ritmo de "entrada y salida suave".

El Estado "Abierto" (.open):
.scene-container.open #crack {
    clip-path: polygon(0 0, 100% 0, 100% 100%, 0 100%);
}
Cuando JS añade la clase .open, el CSS reordena los puntos del polígono a las 4 esquinas de la pantalla (0 0, 100% 0, etc.). Visualmente, la franja estrecha se expande hasta llenar la pantalla, creando el efecto de "apertura de telón" o grieta dimensional.
4. Tipografía Stranger Things
.stranger-things-text {
    font-family: 'ITC Benguiat', serif; /* Fuente original de la serie */
    color: #e20000; 
}
.centered-title .stranger-things-text {
    color: black; /* Relleno negro/transparente */
    -webkit-text-stroke-width: 0.01em; 
    -webkit-text-stroke-color: #ce0000; /* Borde rojo */
    text-shadow: 
        0 0 5px #ff0000,    /* Brillo interno intenso */
        0 0 15px #ff0000;   /* Resplandor externo difuso */
}
-webkit-text-stroke: Una propiedad avanzada que dibuja solo el contorno de las letras. Al combinarlo con color: black sobre un fondo oscuro, se logra el estilo "hueco" del logo.

text-shadow: La clave del efecto neón. Se aplican múltiples sombras del mismo color rojo pero con diferentes desenfoques (5px, 15px) para simular luz real radiando desde el texto.

5. Elementos Interactivos (Botones y Formularios)
.centered-button, .centered-button2, .avatar-selector {
    position: absolute;
    top: 50%; left: 30%; /* Coordenadas base */
    transform: translate(-50%, -50%); /* Centrado perfecto */
    /* ...estilos visuales... */
}
Centrado Absoluto: La técnica top: 50%; left: 50%; transform: translate(-50%, -50%); es el estándar de oro para centrar elementos posicionados de forma absoluta. Mueve el elemento a la mitad de su propio ancho y alto hacia atrás, garantizando que el centro geométrico del botón coincida con las coordenadas dadas.

2. Estilos del Panel de Juego (public/css/main.css)
Este archivo gestiona la interfaz compleja de panel/index.blade.php. Su prioridad es la organización espacial (Grid) y el feedback visual del estado del juego.
 1. Arquitectura Grid (El Tablero)
.layout-container {
    display: grid;
    grid-template-columns: 200px 1fr 200px; 
    grid-template-rows: 70px 1fr; 
    grid-template-areas: 
        "header   header header"
        "alphabet center right";
    /* ... */
}
grid-template-columns: 200px 1fr 200px:

200px (Izquierda/Derecha): Paneles laterales de ancho fijo. Esto evita que los controles se deformen o se muevan.

1fr (Centro): "Una fracción". El panel central es elástico y ocupará todo el espacio que sobre. Esto hace que el juego se adapte a monitores anchos sin dejar espacios vacíos.

grid-template-areas: Asigna nombres semánticos ("header", "alphabet") a las celdas de la rejilla. Luego, en los elementos hijos, solo hay que decir grid-area: header para colocarlos, lo que hace el CSS muy legible.
2. El Teclado Virtual (.key-container)
.key-container {
    aspect-ratio: 1; 
    background: linear-gradient(145deg, #1a1a1a, #2a2a2a); 
    /* ... */
}
.key-image {
    mix-blend-mode: multiply; 
    filter: contrast(1.2);
}
aspect-ratio: 1: Obliga al elemento a ser siempre un cuadrado perfecto (ancho = alto), independientemente de cuánto espacio tenga en la columna. Vital para mantener la consistencia visual de las teclas.

linear-gradient: Crea un falso efecto 3D o relieve en la tecla (luz arriba a la izquierda, sombra abajo a la derecha).

mix-blend-mode: multiply: Funciona como en Photoshop. "Fusiona" la imagen de la letra (que tiene fondo blanco o transparente) con el color oscuro de la tecla, eliminando bordes blancos feos y haciendo que parezca impreso sobre el botón.

3. La Ruleta y su Física
#ruleta { 
    transition: transform 4s cubic-bezier(0.1, 0.7, 0.1, 1); 
    pointer-events: none; 
}
transition: transform: Indica que cualquier cambio en la rotación debe animarse.

4s: Duración del giro.

cubic-bezier(0.1, 0.7, 0.1, 1): Curva de aceleración personalizada.

Los valores 0.1, 0.7 iniciales provocan una aceleración explosiva ("arranque rápido").

Los valores finales 0.1, 1 crean una desaceleración muy larga y suave. Esto simula la fricción mecánica real de una rueda pesada perdiendo inercia.

4. Feedback Visual y Animaciones
Teclas Sugeridas (Pista Visual):
@keyframes smoothPulseGold { 
    0% { box-shadow: 0 0 5px ...; transform: scale(1); } 
    50% { box-shadow: 0 0 20px ...; transform: scale(1.05); } 
    100% { box-shadow: 0 0 5px ...; transform: scale(1); } 
}
.key-container.vocal-active { 
    animation: smoothPulseGold 1.5s infinite ease-in-out; 
}
Cuando la ruleta cae en VOCAL, JS añade la clase .vocal-active.

La animación hace que las teclas elegibles "respiren" (aumenten ligeramente de tamaño) y brillen. Esto guía al usuario subconscientemente hacia la acción correcta sin necesidad de leer instrucciones.

Temporizador en Peligro (.danger):
@keyframes blink { 50% { opacity: 0.5; } }
#temporizador.danger { 
    color: #ff0000; 
    text-shadow: 0 0 15px #ff0000; 
    animation: blink 0.5s infinite; 
}
Se activa cuando quedan menos de 30 segundos.

Cambia el color a rojo agresivo, aumenta el resplandor (text-shadow) y parpadea rápidamente (0.5s) para generar tensión y urgencia en el jugador.
.letra {
    /* ... */
    color: transparent; 
    transition: all 0.4s ease;
}
.letra.revelada {
    color: #fff;
    text-shadow: 0 0 10px #ff0000;
    transform: scale(1.05);
}
Ocultación (color: transparent): El texto de la letra siempre está en el HTML (por accesibilidad y simplicidad), pero es invisible porque su color es transparente.

Revelación: Al añadir .revelada, el color cambia a blanco.

Efecto "Pop": transform: scale(1.05) hace que la letra crezca un poco al aparecer, dando una sensación táctil de "acierto" satisfactorio.
