<?php
require_once __DIR__ . DIRECTORY_SEPARATOR . 'clsConstanciaJsonHelper.php';

class clsConstanciaAlumno extends clsConstanciaJsonHelper {
    private $rutaNumeroCuenta;
    private $rutaNombreAlumno;

    public function __construct() {
        $directorioDatos = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'data' . DIRECTORY_SEPARATOR;
        $this->rutaNumeroCuenta = $directorioDatos . 'vta_siae_numero_cuenta.json';
        $this->rutaNombreAlumno = $directorioDatos . 'vta_siae_nombre_alumno.json';
    }

    public function consultarNumeroCuenta($texto = '') {
        $cuentas = $this->leer($this->rutaNumeroCuenta);
        $alumnos = $this->leer($this->rutaNombreAlumno);

        $texto = $this->normalizar($texto);

        // Índice: NumeroCuenta (normalizado) => lista de alumnos
        $alumnosPorCuenta = array();
        foreach ($alumnos as $alumno) {
            $num = isset($alumno['NumeroCuenta']) ? $this->normalizar($alumno['NumeroCuenta']) : '';
            if ($num === '') {
                continue;
            }
            if (!isset($alumnosPorCuenta[$num])) {
                $alumnosPorCuenta[$num] = array();
            }
            $alumnosPorCuenta[$num][] = $alumno;
        }

        $resultado = array();
        $limite = 50;

        foreach ($cuentas as $cuenta) {
            if (count($resultado) >= $limite) {
                break;
            }

            $numeroCuenta = isset($cuenta['NumeroCuenta'])
                ? $this->normalizar($cuenta['NumeroCuenta'])
                : '';

            if ($numeroCuenta === '') {
                continue;
            }

            if ($texto !== '' && strpos($numeroCuenta, $texto) === false) {
                continue;
            }

            if (isset($alumnosPorCuenta[$numeroCuenta])) {
                foreach ($alumnosPorCuenta[$numeroCuenta] as $alumno) {
                    $registro = array_merge($cuenta, $alumno);
                    if (empty($registro['NombreCompleto'])) {
                        $registro['NombreCompleto'] = trim(
                            (isset($registro['Nombre']) ? $registro['Nombre'] : '') . ' ' .
                            (isset($registro['ApellidoPaterno']) ? $registro['ApellidoPaterno'] : '') . ' ' .
                            (isset($registro['ApellidoMaterno']) ? $registro['ApellidoMaterno'] : '')
                        );
                    }
                    $resultado[] = $registro;
                    if (count($resultado) >= $limite) {
                        break;
                    }
                }
            } else {
                $registro = $cuenta;
                if (empty($registro['NombreCompleto'])) {
                    $registro['NombreCompleto'] = trim(
                        (isset($registro['Nombre']) ? $registro['Nombre'] : '') . ' ' .
                        (isset($registro['ApellidoPaterno']) ? $registro['ApellidoPaterno'] : '') . ' ' .
                        (isset($registro['ApellidoMaterno']) ? $registro['ApellidoMaterno'] : '')
                    );
                }
                $resultado[] = $registro;
            }
        }

        return $resultado;
    }

    public function consultarAlumno($numeroCuenta) {
        $numeroCuenta = $this->normalizar($numeroCuenta);
        if ($numeroCuenta === '') {
            return null;
        }

        $cuentas = $this->leer($this->rutaNumeroCuenta);
        $nombres = $this->leer($this->rutaNombreAlumno);
        $alumno  = array();

        foreach ($cuentas as $registro) {
            $cuenta = isset($registro['NumeroCuenta']) ? $this->normalizar($registro['NumeroCuenta']) : '';
            if ($cuenta === $numeroCuenta) {
                $alumno = $registro;
                break;
            }
        }

        foreach ($nombres as $registro) {
            $cuenta = isset($registro['NumeroCuenta']) ? $this->normalizar($registro['NumeroCuenta']) : '';
            if ($cuenta === $numeroCuenta) {
                foreach ($registro as $campo => $valor) {
                    $alumno[$campo] = $valor;
                }
                break;
            }
        }

        return empty($alumno) ? null : $alumno;
    }

    public function consultarAlumnoPorKardex($IdKardex) {
        $IdKardex = $this->normalizar($IdKardex);
        if ($IdKardex === '') {
            return null;
        }

        $alumnos = $this->leer($this->rutaNombreAlumno);

        foreach ($alumnos as $alumno) {
            $kardex = isset($alumno['IdKardex']) ? $this->normalizar($alumno['IdKardex']) : '';
            if ($kardex !== '' && $kardex === $IdKardex) {
                return $alumno;
            }
        }

        return null;
    }

}