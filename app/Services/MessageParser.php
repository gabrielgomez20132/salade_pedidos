<?php

namespace App\Services;

/**
 * Extrae del texto libre del cliente: nombre, retiro/envío y horario.
 * Es una ayuda: el personal siempre puede corregir los datos en el panel.
 */
class MessageParser
{
    public function parse(string $text): array
    {
        return [
            'name' => $this->name($text),
            'delivery_type' => $this->delivery($text),
            'time' => $this->time($text),
        ];
    }

    public function delivery(string $text): ?string
    {
        $retiro = preg_match('/\b(retiro|retirar|retirarlo|retiramos|retira|paso a buscar|paso por|buscar|busco|buscamos)\b/iu', $text) === 1;
        $envio = preg_match('/\b(env[ií]o|enviar|env[ií]en|delivery|domicilio|traer|tr[aá]iganlo|mandar|llevar)\b/iu', $text) === 1;

        if ($retiro && ! $envio) {
            return 'retiro';
        }
        if ($envio && ! $retiro) {
            return 'envio';
        }

        return null; // sin dato o ambiguo
    }

    public function time(string $text): ?string
    {
        $t = mb_strtolower($text);
        $pm = preg_match('/\b(pm|de la tarde|de la noche)\b/u', $t) === 1;

        if (preg_match('/\bmediod[ií]a\b/u', $t)) {
            return '12:00';
        }

        $h = null;
        $min = '00';
        if (preg_match('/\b([01]?\d|2[0-3]):([0-5]\d)\b/u', $t, $m)) {
            [$h, $min] = [(int) $m[1], $m[2]];
        } elseif (preg_match('/\b([01]?\d|2[0-3])\s*[.h]\s*([0-5]\d)\s*(?:hs|hrs|h)\b/u', $t, $m)) {
            [$h, $min] = [(int) $m[1], $m[2]];
        } elseif (preg_match('/\b(?:a las|para las|desde las|las)\s*([01]?\d|2[0-3])\b(?!\s*[:.]\d)/u', $t, $m)) {
            $h = (int) $m[1];
        } elseif (preg_match('/\b([01]?\d|2[0-3])\s*(?:hs|hrs|horas)\b/u', $t, $m)) {
            $h = (int) $m[1];
        }

        if ($h === null) {
            return null;
        }
        if ($pm && $h < 12) {
            $h += 12;
        }

        return sprintf('%02d:%s', $h, $min);
    }

    public function name(string $text): ?string
    {
        $candidate = null;

        // Línea tipo "Nombre: Juan Pérez" / "A nombre de: Juan"
        if (preg_match('/^\s*(?:nombre|a nombre)[^:\n]{0,25}[:\-]\s*(.+)$/imu', $text, $m)) {
            $candidate = $m[1];
        } elseif (preg_match('/\b(?:a nombre de|me llamo|soy)\s+([^\n,.;]+)/iu', $text, $m)) {
            $candidate = $m[1];
        }

        if ($candidate === null) {
            return null;
        }

        $stop = ['para', 'retiro', 'retirar', 'con', 'envio', 'envío', 'a', 'las', 'el', 'la', 'y', 'quiero', 'necesito', 'pedido', 'hs'];
        $words = [];
        foreach (preg_split('/\s+/u', trim($candidate)) as $w) {
            $w = trim($w, " \t.,;:!¡?¿");
            if ($w === '' || in_array(mb_strtolower($w), $stop, true) || preg_match('/\d/', $w)) {
                break;
            }
            $words[] = $w;
            if (count($words) === 3) {
                break;
            }
        }

        return $words ? mb_convert_case(implode(' ', $words), MB_CASE_TITLE, 'UTF-8') : null;
    }
}
