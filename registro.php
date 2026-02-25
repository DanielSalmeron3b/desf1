<?php
// ==========================================
// SECCIÓN DE FUNCIONES (Lógica de Negocio)
// ==========================================

// Limpiar datos para evitar inyecciones (XSS)
function limpiar_dato($dato) {
    return htmlspecialchars(stripslashes(trim($dato)));
}

// Funciones de validación usando preg_match
function validar_nombre($nombre) {
    // Solo letras (incluyendo acentos y ñ) y espacios. Mínimo 3 caracteres.
    return preg_match("/^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]{3,60}$/", $nombre);
}

function validar_correo($correo) {
    // Estructura estándar de correo electrónico
    return preg_match("/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/", $correo);
}

function validar_telefono($telefono) {
    // Solo números, entre 8 y 15 dígitos (acepta formato local e internacional básico)
    return preg_match("/^[0-9]{8,15}$/", $telefono);
}

function validar_fecha($fecha) {
    // Formato YYYY-MM-DD
    return preg_match("/^\d{4}-\d{2}-\d{2}$/", $fecha);
}

// Generar tabla HTML dinámicamente usando un bucle
function generar_tabla_resultados($datos) {
    $html = "<h3>✅ Registro Exitoso. Detalles de su cita:</h3>";
    $html .= "<table>";
    $html .= "<tr><th>Campo</th><th>Información Registrada</th></tr>";
    
    foreach ($datos as $campo => $valor) {
        // Formatear la clave para que se vea bonita (ej: 'fecha_nacimiento' -> 'Fecha Nacimiento')
        $etiqueta = ucwords(str_replace('_', ' ', $campo));
        
        // Si el valor está vacío (como los comentarios), mostrar un texto por defecto
        $valor_mostrar = empty($valor) ? "<em>Ninguno</em>" : $valor;
        
        $html .= "<tr>";
        $html .= "<td><strong>{$etiqueta}</strong></td>";
        $html .= "<td>{$valor_mostrar}</td>";
        $html .= "</tr>";
    }
    
    $html .= "</table>";
    return $html;
}

// ==========================================
// PROCESAMIENTO DEL FORMULARIO
// ==========================================

// Inicializar variables
$datos_paciente = [
    'nombre_completo' => '',
    'correo_electronico' => '',
    'telefono' => '',
    'fecha_nacimiento' => '',
    'especialidad' => '',
    'comentarios' => ''
];
$errores = [];
$registro_exitoso = false;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Recibir y limpiar datos
    $datos_paciente['nombre_completo'] = limpiar_dato($_POST["nombre"]);
    $datos_paciente['correo_electronico'] = limpiar_dato($_POST["correo"]);
    $datos_paciente['telefono'] = limpiar_dato($_POST["telefono"]);
    $datos_paciente['fecha_nacimiento'] = limpiar_dato($_POST["fecha"]);
    $datos_paciente['especialidad'] = limpiar_dato($_POST["especialidad"]);
    $datos_paciente['comentarios'] = limpiar_dato($_POST["comentarios"]);

    // Validaciones
    if (empty($datos_paciente['nombre_completo']) || !validar_nombre($datos_paciente['nombre_completo'])) {
        $errores['nombre'] = "Ingrese un nombre válido (solo letras, mín. 3 caracteres).";
    }

    if (empty($datos_paciente['correo_electronico']) || !validar_correo($datos_paciente['correo_electronico'])) {
        $errores['correo'] = "Ingrese un correo electrónico válido (ej. usuario@dominio.com).";
    }

    if (empty($datos_paciente['telefono']) || !validar_telefono($datos_paciente['telefono'])) {
        $errores['telefono'] = "Ingrese un número de teléfono válido (solo números, 8-15 dígitos).";
    }

    if (empty($datos_paciente['fecha_nacimiento']) || !validar_fecha($datos_paciente['fecha_nacimiento'])) {
        $errores['fecha'] = "Seleccione una fecha de nacimiento válida.";
    }

    if (empty($datos_paciente['especialidad'])) {
        $errores['especialidad'] = "Debe seleccionar una especialidad médica.";
    }

    // Si no hay errores en el array, el registro es exitoso
    if (empty($errores)) {
        $registro_exitoso = true;
    }
}

// ==========================================
// RENDERIZADO DE LA VISTA (HTML)
// ==========================================
include('header.php');

if ($registro_exitoso) {
    // Si todo salió bien, imprimimos la tabla generada por la función
    echo generar_tabla_resultados($datos_paciente);
} else {
    // Si es la primera vez que entra o hay errores, mostramos el formulario
?>
    <h2>Solicitud de Cita</h2>
    <p>Por favor, complete el siguiente formulario para agendar su cita médica.</p>

    <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
        
        <div class="form-group">
            <label for="nombre">Nombre Completo *</label>
            <input type="text" id="nombre" name="nombre" value="<?php echo $datos_paciente['nombre_completo']; ?>">
            <?php if(isset($errores['nombre'])) echo "<span class='error'>{$errores['nombre']}</span>"; ?>
        </div>

        <div class="form-group">
            <label for="correo">Correo Electrónico *</label>
            <input type="email" id="correo" name="correo" value="<?php echo $datos_paciente['correo_electronico']; ?>">
            <?php if(isset($errores['correo'])) echo "<span class='error'>{$errores['correo']}</span>"; ?>
        </div>

        <div class="form-group">
            <label for="telefono">Teléfono *</label>
            <input type="text" id="telefono" name="telefono" value="<?php echo $datos_paciente['telefono']; ?>">
            <?php if(isset($errores['telefono'])) echo "<span class='error'>{$errores['telefono']}</span>"; ?>
        </div>

        <div class="form-group">
            <label for="fecha">Fecha de Nacimiento *</label>
            <input type="date" id="fecha" name="fecha" value="<?php echo $datos_paciente['fecha_nacimiento']; ?>">
            <?php if(isset($errores['fecha'])) echo "<span class='error'>{$errores['fecha']}</span>"; ?>
        </div>

        <div class="form-group">
            <label for="especialidad">Especialidad Médica *</label>
            <select id="especialidad" name="especialidad">
                <option value="">-- Seleccione una especialidad --</option>
                <option value="Medicina General" <?php if($datos_paciente['especialidad'] == 'Medicina General') echo 'selected'; ?>>Medicina General</option>
                <option value="Pediatría" <?php if($datos_paciente['especialidad'] == 'Pediatría') echo 'selected'; ?>>Pediatría</option>
                <option value="Cardiología" <?php if($datos_paciente['especialidad'] == 'Cardiología') echo 'selected'; ?>>Cardiología</option>
                <option value="Dermatología" <?php if($datos_paciente['especialidad'] == 'Dermatología') echo 'selected'; ?>>Dermatología</option>
            </select>
            <?php if(isset($errores['especialidad'])) echo "<span class='error'>{$errores['especialidad']}</span>"; ?>
        </div>

        <div class="form-group">
            <label for="comentarios">Comentarios (Opcional)</label>
            <textarea id="comentarios" name="comentarios" rows="4"><?php echo $datos_paciente['comentarios']; ?></textarea>
        </div>

        <button type="submit" class="btn">Registrar Cita</button>
    </form>

<?php
} // Fin del bloque else

include('footer.php');
?>