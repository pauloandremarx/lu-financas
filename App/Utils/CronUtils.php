<?php

namespace App\Utils;

class CronUtils
{
    public static function traduzirCron(string $cronExpression): string
    {
        $cronExpression = trim($cronExpression);
        $parts = preg_split('/\s+/', $cronExpression);

        if (count($parts) !== 5) {
            return 'Expressão cron inválida';
        }

        list($minute, $hour, $day, $month, $dayOfWeek) = $parts;

        $translations = [
            '* * * * *' => 'A cada minuto',
            '*/5 * * * *' => 'A cada 5 minutos',
            '*/10 * * * *' => 'A cada 10 minutos',
            '*/15 * * * *' => 'A cada 15 minutos',
            '*/30 * * * *' => 'A cada 30 minutos',
            '0 * * * *' => 'A cada 1 hora',
            '0 */2 * * *' => 'A cada 2 horas',
            '0 */3 * * *' => 'A cada 3 horas',
            '0 */4 * * *' => 'A cada 4 horas',
            '0 */6 * * *' => 'A cada 6 horas',
            '0 */12 * * *' => 'A cada 12 horas',
            '0 0 * * *' => 'Todo dia à meia-noite',
            '0 0 */2 * *' => 'A cada 2 dias à meia-noite',
            '0 0 * * 0' => 'Todo domingo à meia-noite',
            '0 0 * * 1' => 'Toda segunda-feira à meia-noite',
            '0 0 1 * *' => 'Todo dia 1 do mês à meia-noite',
            '0 0 1 1 *' => 'Todo ano no dia 1 de janeiro',
            '0 9 * * *' => 'Todo dia às 9h',
            '0 9 * * 1-5' => 'Segunda a sexta às 9h',
            '0 9 * * 1' => 'Toda segunda-feira às 9h',
            '30 8 * * 1-5' => 'Segunda a sexta às 8h30',
            '0 */24 * * *' => 'A cada 24 horas',
        ];

        if (isset($translations[$cronExpression])) {
            return $translations[$cronExpression];
        }

        $result = [];

        if ($minute === '*' && $hour === '*' && $day === '*' && $month === '*' && $dayOfWeek === '*') {
            return 'A cada minuto';
        }

        if (preg_match('/^\*\/(\d+)$/', $minute, $matches)) {
            $interval = $matches[1];
            $result[] = "A cada {$interval} minutos";
        } elseif ($minute === '0') {
        } elseif (is_numeric($minute)) {
            $result[] = "aos {$minute} minutos";
        }

        if (preg_match('/^\*\/(\d+)$/', $hour, $matches)) {
            $interval = $matches[1];
            if (empty($result)) {
                $result[] = "A cada {$interval} horas";
            } else {
                $result[] = "de {$interval} em {$interval} horas";
            }
        } elseif (is_numeric($hour)) {
            $result[] = "às {$hour}h";
        }

        if (preg_match('/^\*\/(\d+)$/', $day, $matches)) {
            $interval = $matches[1];
            $result[] = "a cada {$interval} dias";
        } elseif (is_numeric($day)) {
            $result[] = "no dia {$day}";
        }

        if (is_numeric($month)) {
            $meses = [
                1 => 'janeiro',
                2 => 'fevereiro',
                3 => 'março',
                4 => 'abril',
                5 => 'maio',
                6 => 'junho',
                7 => 'julho',
                8 => 'agosto',
                9 => 'setembro',
                10 => 'outubro',
                11 => 'novembro',
                12 => 'dezembro'
            ];
            $result[] = "em " . ($meses[$month] ?? "mês {$month}");
        }

        if (is_numeric($dayOfWeek)) {
            $diasSemana = [
                0 => 'domingo',
                1 => 'segunda-feira',
                2 => 'terça-feira',
                3 => 'quarta-feira',
                4 => 'quinta-feira',
                5 => 'sexta-feira',
                6 => 'sábado'
            ];
            $result[] = ($diasSemana[$dayOfWeek] ?? "dia da semana {$dayOfWeek}");
        } elseif ($dayOfWeek === '1-5') {
            $result[] = 'de segunda a sexta-feira';
        } elseif ($dayOfWeek === '6-0' || $dayOfWeek === '0,6') {
            $result[] = 'nos fins de semana';
        }

        if ($hour === '*' && $day === '*' && $month === '*' && $dayOfWeek === '*') {
            if (preg_match('/^\*\/(\d+)$/', $minute, $matches)) {
                return "A cada {$matches[1]} minutos";
            }
        }

        if ($day === '*' && $month === '*' && $dayOfWeek === '*') {
            if (preg_match('/^\*\/(\d+)$/', $hour, $matches) && $minute === '0') {
                return "A cada {$matches[1]} horas";
            }
        }

        if (empty($result)) {
            return 'Agendamento personalizado';
        }

        if (count($result) === 1) {
            $translation = ucfirst($result[0]);
        } else {
            $translation = ucfirst(implode(' ', $result));
        }

        $translation = str_replace(['A cada às ', 'às A cada'], 'A cada ', $translation);
        $translation = preg_replace('/\s+/', ' ', $translation);

        return $translation;
    }
}
