<?php

class clsConstanciaCasoEspecial
{
    private $rutaNumeroCuenta;
    private $rutaEstatus;
    private $rutaConfiguraciones;

    public function __construct()
    {
        $directorioDatos = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR;
        $this->rutaNumeroCuenta     = $directorioDatos . 'vta_siae_numero_cuenta.json';
        $this->rutaEstatus          = $directorioDatos . 'vta_estatus.json';
        $this->rutaConfiguraciones  = $directorioDatos . 'constancia_lista_negra.json';
    }

    // ==========================================
    // MÉTODOS DE CONSULTA
    // ==========================================

    public function consultarNumeroCuenta($texto = '')
    {
        $texto = $this->normalizar($texto);

        // Si no hay texto, no devolvemos NADA (evita que salga todo el catálogo)
        if ($texto === '') {
            return [];
        }

        $registrosLocales = $this->leer($this->rutaConfiguraciones);
        $numeroCuentaSiae = $this->leer($this->rutaNumeroCuenta);
        
        // Usaremos un arreglo asociativo para evitar duplicados
        $resultadoUnico = [];

        // Buscar en la Lista Negra local
        foreach ($registrosLocales as $item) {
            $cuenta = (is_array($item) && isset($item['NumeroCuenta'])) ? $item['NumeroCuenta'] : '';
            if ($cuenta !== '' && strpos($this->normalizar($cuenta), $texto) !== false) {
                $resultadoUnico[$cuenta] = $item; 
            }
        }

        // Buscar en el SIAE
        foreach ($numeroCuentaSiae as $item) {
            $cuenta = (is_array($item) && isset($item['NumeroCuenta'])) ? $item['NumeroCuenta'] : '';
            if ($cuenta !== '' && strpos($this->normalizar($cuenta), $texto) !== false) {
                // Si ya lo encontramos en locales, no lo volvemos a agregar
                if (!isset($resultadoUnico[$cuenta])) {
                    $resultadoUnico[$cuenta] = $item;
                }
            }
        }

        // Convertimos a arreglo normal y limitamos a 10 resultados
        return array_slice(array_values($resultadoUnico), 0, 10);
    }

    public function listar()
    {
        return $this->leer($this->rutaConfiguraciones);
    }

    public function validarCuenta($numeroCuenta)
    {
        $numeroCuenta = trim($numeroCuenta);
        if ($numeroCuenta === '') {
            throw new Exception('El número de cuenta es obligatorio');
        }
        
        $registrosLocales = $this->leer($this->rutaConfiguraciones);
        foreach ($registrosLocales as $registro) {
            if (isset($registro['NumeroCuenta']) && $this->normalizar($registro['NumeroCuenta']) === $this->normalizar($numeroCuenta)) {
                return ['enLocal' => true, 'enSIAE' => true, 'registro' => $registro];
            }
        }
        
        $registrosSIAE = $this->leer($this->rutaNumeroCuenta);
        foreach ($registrosSIAE as $itemSIAE) {
            $cuentaSIAE = isset($itemSIAE['NumeroCuenta']) ? $itemSIAE['NumeroCuenta'] : '';
            if ($this->normalizar($cuentaSIAE) === $this->normalizar($numeroCuenta)) {
                return ['enLocal' => false, 'enSIAE' => true, 'registro' => null];
            }
        }
        
        return ['enLocal' => false, 'enSIAE' => false, 'registro' => null];
    }

    public function consultarEstatus($texto)
    {
        $estatusLista = $this->leer($this->rutaEstatus);
        $textoNormalizado = $this->normalizar($texto);
        $resultado = [];

        foreach ($estatusLista as $datoEstatus) {
            $nombre = is_array($datoEstatus) ? ($datoEstatus['nombre'] ?? '') : $datoEstatus;
            if (strpos($this->normalizar($nombre), $textoNormalizado) !== false) {
                $resultado[] = $datoEstatus;
            }
        }

        return $resultado;
    }

    // ==========================================
    // MÉTODOS DE ACCIÓN (GUARDAR / ACTUALIZAR)
    // ==========================================

    public function guardar($datos)
    {
        $numeroCuenta = isset($datos['NumeroCuenta']) ? trim($datos['NumeroCuenta']) : '';
        $estatus = isset($datos['Estatus']) ? strtoupper(trim($datos['Estatus'])) : '';

        if (empty($numeroCuenta)) {
            throw new Exception('El número de cuenta es obligatorio.');
        }

        if ($estatus !== 'S' && $estatus !== 'N') {
            throw new Exception('El estatus solamente puede ser S o N.');
        }

        $registros = $this->leer($this->rutaConfiguraciones);
        $encontrado = false;

        // Si ya existe, lo actualizamos en lugar de marcar error
        foreach ($registros as $i => $registro) {
            if (isset($registro['NumeroCuenta']) && $this->normalizar($registro['NumeroCuenta']) === $this->normalizar($numeroCuenta)) {
                $registros[$i]['Estatus'] = $estatus;
                $encontrado = true;
                break;
            }
        }

        if ($encontrado) {
            $this->escribir($this->rutaConfiguraciones, $registros);
            return array(
                'NumeroCuenta' => $numeroCuenta,
                'Estatus'      => $estatus,
                'actualizado'  => true
            );
        } else {
            $nuevo = array(
                'NumeroCuenta' => $numeroCuenta,
                'Estatus'      => $estatus,
                'actualizado'  => false
            );
            $registros[] = $nuevo;
            $this->escribir($this->rutaConfiguraciones, $registros);
            return $nuevo;
        }
    }

    public function actualizar($datos)
    {
        $numeroCuenta = isset($datos['NumeroCuenta']) ? trim($datos['NumeroCuenta']) : '';
        $estatus = isset($datos['Estatus']) ? strtoupper(trim($datos['Estatus'])) : '';

        if (empty($numeroCuenta)) {
            throw new Exception('El número de cuenta es obligatorio.');
        }

        if ($estatus !== 'S' && $estatus !== 'N') {
            throw new Exception('El estatus solamente puede ser S o N.');
        }

        $registros = $this->leer($this->rutaConfiguraciones);
        $encontrado = false;

        foreach ($registros as &$registro) {
            if (isset($registro['NumeroCuenta']) && $this->normalizar($registro['NumeroCuenta']) === $this->normalizar($numeroCuenta)) {
                $registro['Estatus'] = $estatus;
                $encontrado = true;
                break;
            }
        }
        unset($registro);

        if (!$encontrado) {
            throw new Exception('El número de cuenta no se encuentra registrado.');
        }

        $this->escribir($this->rutaConfiguraciones, $registros);

        return true;
    }

    // ==========================================
    // UTILIDADES PRIVADAS
    // ==========================================

    private function leer($ruta)
    {
        if (!file_exists($ruta)) {
            return [];
        }
        $contenido = file_get_contents($ruta);
        $datos = json_decode($contenido, true);
        return is_array($datos) ? $datos : [];
    }

    private function escribir($ruta, $datos)
    {
        file_put_contents($ruta, json_encode($datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    private function normalizar($texto)
    {
        return mb_strtolower(trim($texto), 'UTF-8');
    }
}